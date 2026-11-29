<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Validator;
use App\Repositories\BookingRepository;
use App\Repositories\PaymentRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\TicketRepository;
use PDO;

final class PaymentService
{
    private PDO $db;
    private BookingRepository $bookings;
    private PaymentRepository $payments;
    private TicketRepository $tickets;
    private SettingsRepository $settings;
    private TicketIssuerService $issuer;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->bookings = new BookingRepository();
        $this->payments = new PaymentRepository();
        $this->tickets = new TicketRepository();
        $this->settings = new SettingsRepository();
        $this->issuer = new TicketIssuerService();
    }

    /**
     * Submit simulated payment.
     * Mode 'instant': auto-confirms simulation payment & issues QR E-Tickets immediately (if allowed).
     * Mode 'verify': sends to waiting_verification queue for Admin Dashboard verification.
     */
    public function submitSimulationPayment(string $bookingCode, int $userId, array $input, ?array $proofFile = null): array
    {
        $booking = $this->bookings->findByCode($bookingCode);
        if (!$booking || (int) $booking['user_id'] !== $userId) {
            return ['ok' => false, 'message' => 'Transaksi booking tidak ditemukan.'];
        }

        $simMode = (string) ($input['simulation_mode'] ?? 'verify');
        $channel = trim((string) ($input['sender_bank'] ?? 'Simulasi QRIS Nasional'));
        $senderName = trim((string) ($input['sender_name'] ?? $booking['user_name']));

        $validator = (new Validator())
            ->required('sender_name', $senderName, 'Nama Pengirim / Pemilik Rekening')
            ->required('sender_bank', $channel, 'Kanal Pembayaran Simulasi');

        if ($validator->fails()) {
            return ['ok' => false, 'message' => $validator->firstError() ?? 'Data simulasi pembayaran tidak valid.'];
        }

        if ($simMode === 'instant' && !$this->settings->allowInstantSimulation()) {
            $simMode = 'verify';
        }

        $proofFilename = null;
        if ($proofFile !== null && isset($proofFile['error']) && $proofFile['error'] !== UPLOAD_ERR_NO_FILE) {
            try {
                $proofFilename = store_secure_upload($proofFile, UPLOAD_PROOF_PATH, ['jpg', 'jpeg', 'png', 'pdf']);
            } catch (\RuntimeException $e) {
                return ['ok' => false, 'message' => $e->getMessage()];
            }
        }

        $this->db->beginTransaction();
        try {
            $locked = $this->bookings->findByIdForUpdate((int) $booking['id']);
            if (!$locked) {
                throw new \RuntimeException('Booking tidak ditemukan.');
            }
            if ($locked['booking_status'] !== 'pending_payment') {
                throw new \RuntimeException('Pesanan ini sudah diproses atau tidak dalam status menunggu pembayaran.');
            }
            if (strtotime((string) $locked['expires_at']) < time()) {
                $items = $this->bookings->getItems((int) $locked['id']);
                foreach ($items as $item) {
                    $this->tickets->releaseReservedQuota((int) $item['ticket_id'], (int) $item['quantity']);
                }
                $this->bookings->updateStatus((int) $locked['id'], 'expired');
                $this->db->commit();
                return ['ok' => false, 'message' => 'Batas waktu pembayaran telah berakhir. Silakan buat pemesanan baru.'];
            }

            if ($simMode === 'instant') {
                $this->payments->create([
                    'booking_id'       => (int) $locked['id'],
                    'payment_method'   => 'simulation',
                    'amount_paid'      => (float) $locked['total_amount'],
                    'sender_name'      => $senderName,
                    'sender_bank'      => $channel,
                    'proof_image_path' => $proofFilename,
                    'payment_status'   => 'verified',
                    'verified_by'      => null,
                    'verified_at'      => date('Y-m-d H:i:s'),
                    'admin_notes'      => 'Lunas via Simulasi Pembayaran Instan CONVERA.',
                ]);

                $this->bookings->updateStatus((int) $locked['id'], 'confirmed');
                $items = $this->bookings->getItems((int) $locked['id']);
                foreach ($items as $item) {
                    $this->tickets->convertReservedToSold((int) $item['ticket_id'], (int) $item['quantity']);
                }

                $this->issuer->issueForBooking($booking, $items, (string) $booking['user_name'], (string) $booking['user_email']);
                $this->db->commit();

                return ['ok' => true, 'instant' => true, 'message' => 'Simulasi pembayaran lunas! E-Ticket QR Anda sudah terbit.'];
            }

            $this->payments->create([
                'booking_id'       => (int) $locked['id'],
                'payment_method'   => 'simulation',
                'amount_paid'      => (float) $locked['total_amount'],
                'sender_name'      => $senderName,
                'sender_bank'      => $channel,
                'proof_image_path' => $proofFilename,
                'payment_status'   => 'submitted',
                'admin_notes'      => 'Konfirmasi pembayaran simulasi dikirim peserta.',
            ]);

            $this->bookings->updateStatus((int) $locked['id'], 'waiting_verification');
            $this->db->commit();

            return ['ok' => true, 'instant' => false, 'message' => 'Konfirmasi simulasi pembayaran diterima dan menunggu verifikasi Admin.'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    /**
     * Admin Verification: Approve (confirms booking & issues QR tickets) or Reject (returns to pending_payment).
     */
    public function verifyByAdmin(string $bookingCode, int $adminId, string $decision, string $notes = ''): array
    {
        $booking = $this->bookings->findByCode($bookingCode);
        if (!$booking) {
            return ['ok' => false, 'message' => 'Booking tidak ditemukan.'];
        }

        if (!in_array($decision, ['approve', 'reject'], true)) {
            return ['ok' => false, 'message' => 'Keputusan verifikasi tidak valid.'];
        }

        if ($decision === 'reject' && trim($notes) === '') {
            return ['ok' => false, 'message' => 'Harap isi alasan penolakan agar peserta dapat memperbaikinya.'];
        }

        $this->db->beginTransaction();
        try {
            $locked = $this->bookings->findByIdForUpdate((int) $booking['id']);
            if (!$locked || $locked['booking_status'] !== 'waiting_verification') {
                throw new \RuntimeException('Booking tidak berada dalam antrean verifikasi pembayaran.');
            }

            $latestPayment = $this->payments->getLatestByBooking((int) $locked['id']);
            if (!$latestPayment) {
                throw new \RuntimeException('Data pengajuan pembayaran tidak ditemukan.');
            }

            if ($decision === 'approve') {
                $this->payments->markVerified((int) $latestPayment['id'], $adminId, $notes);
                $this->bookings->updateStatus((int) $locked['id'], 'confirmed');

                $items = $this->bookings->getItems((int) $locked['id']);
                foreach ($items as $item) {
                    $this->tickets->convertReservedToSold((int) $item['ticket_id'], (int) $item['quantity']);
                }

                $issued = $this->issuer->issueForBooking($booking, $items, (string) $booking['user_name'], (string) $booking['user_email']);
                $this->db->commit();

                return [
                    'ok'      => true,
                    'message' => 'Pembayaran disetujui. ' . count($issued) . ' E-Ticket QR berhasil diterbitkan.',
                ];
            }

            $this->payments->markRejected((int) $latestPayment['id'], $adminId, $notes);
            $this->bookings->updateStatus((int) $locked['id'], 'pending_payment');

            $this->db->commit();
            return ['ok' => true, 'message' => 'Pembayaran ditolak. Pesanan dikembalikan ke peserta dengan catatan alasan.'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
