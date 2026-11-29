<?php

declare(strict_types=1);

namespace App\Services;

use App\Core\Database;
use App\Core\Validator;
use App\Repositories\BookingRepository;
use App\Repositories\EventRepository;
use App\Repositories\SettingsRepository;
use App\Repositories\TicketRepository;
use PDO;

final class BookingService
{
    private PDO $db;
    private BookingRepository $bookings;
    private TicketRepository $tickets;
    private EventRepository $events;
    private SettingsRepository $settings;

    public function __construct()
    {
        $this->db = Database::connection();
        $this->bookings = new BookingRepository();
        $this->tickets = new TicketRepository();
        $this->events = new EventRepository();
        $this->settings = new SettingsRepository();
    }

    /**
     * Lazy expiration sweep: releases reserved quota from expired pending_payment bookings.
     */
    public function releaseExpiredBookings(): int
    {
        if ($this->db->inTransaction()) {
            return 0;
        }

        $this->db->beginTransaction();
        try {
            $expiredIds = $this->bookings->findExpiredPendingIds();
            if ($expiredIds === []) {
                $this->db->commit();
                return 0;
            }

            foreach ($expiredIds as $bookingId) {
                $items = $this->bookings->getItems((int) $bookingId);
                foreach ($items as $item) {
                    $this->tickets->releaseReservedQuota((int) $item['ticket_id'], (int) $item['quantity']);
                }
                $this->bookings->updateStatus((int) $bookingId, 'expired');
            }

            $this->db->commit();
            return count($expiredIds);
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            app_log('ERROR', 'releaseExpiredBookings failed: ' . $e->getMessage());
            return 0;
        }
    }

    /**
     * Atomic ticket booking with server-side price recalculation and InnoDB row locking.
     */
    public function createBooking(int $userId, int $eventId, array $requestedQtyByTicketId, array $attendeesByTicketId, string $notes = ''): array
    {
        $this->releaseExpiredBookings();

        $event = $this->events->findById($eventId);
        if (!$event || !in_array($event['status'], ['published', 'ongoing'], true)) {
            return ['ok' => false, 'message' => 'Event yang dipilih tidak tersedia untuk pemesanan.'];
        }

        $cleanItems = [];
        foreach ($requestedQtyByTicketId as $ticketIdRaw => $qtyRaw) {
            $ticketId = (int) $ticketIdRaw;
            $qty = (int) $qtyRaw;
            if ($ticketId > 0 && $qty > 0) {
                $cleanItems[$ticketId] = $qty;
            }
        }

        if ($cleanItems === []) {
            return ['ok' => false, 'message' => 'Pilih minimal 1 tiket sebelum melanjutkan pemesanan.'];
        }

        // Validate attendee entries per requested ticket
        $validator = new Validator();
        $sanitizedAttendees = [];
        foreach ($cleanItems as $ticketId => $qty) {
            $rows = $attendeesByTicketId[$ticketId] ?? [];
            $sanitizedAttendees[$ticketId] = [];
            for ($i = 0; $i < $qty; $i++) {
                $name = trim((string) ($rows[$i]['name'] ?? ''));
                $email = trim((string) ($rows[$i]['email'] ?? ''));
                $validator->required("attendee_{$ticketId}_{$i}_name", $name, 'Nama Pemegang Tiket #' . ($i + 1));
                $validator->required("attendee_{$ticketId}_{$i}_email", $email, 'Email Pemegang Tiket #' . ($i + 1));
                $validator->email("attendee_{$ticketId}_{$i}_email", $email, 'Email Pemegang Tiket #' . ($i + 1));
                $sanitizedAttendees[$ticketId][] = [
                    'name'  => $name,
                    'email' => $email,
                ];
            }
        }

        if ($validator->fails()) {
            return ['ok' => false, 'message' => $validator->firstError() ?? 'Data pemegang tiket belum lengkap.', 'errors' => $validator->errors()];
        }

        $expiryMinutes = $this->settings->getPaymentExpiryMinutes();
        $expiresAt = date('Y-m-d H:i:s', time() + ($expiryMinutes * 60));

        $this->db->beginTransaction();
        try {
            $lockedTickets = $this->tickets->lockForUpdateByIds(array_keys($cleanItems));

            $totalTickets = 0;
            $totalAmount = 0.0;
            $verifiedItems = [];

            foreach ($cleanItems as $ticketId => $qty) {
                if (!isset($lockedTickets[$ticketId])) {
                    throw new \RuntimeException('Kategori tiket tidak ditemukan.');
                }

                $ticket = $lockedTickets[$ticketId];
                if ((int) $ticket['event_id'] !== $eventId) {
                    throw new \RuntimeException('Kategori tiket tidak sesuai dengan acara yang dipilih.');
                }
                if ($ticket['status'] !== 'active') {
                    throw new \RuntimeException("Tiket {$ticket['name']} sedang tidak tersedia.");
                }
                if ($qty > (int) $ticket['max_per_booking']) {
                    throw new \RuntimeException("Maksimal pemesanan untuk tiket {$ticket['name']} adalah {$ticket['max_per_booking']} tiket per transaksi.");
                }

                $available = (int) $ticket['quota_total'] - (int) $ticket['quota_reserved'] - (int) $ticket['quota_sold'];
                if ($available < $qty) {
                    throw new \RuntimeException("Kuota tiket {$ticket['name']} tidak mencukupi (tersisa {$available}).");
                }

                $unitPrice = (float) $ticket['price'];
                $subtotal = $unitPrice * $qty;
                $totalTickets += $qty;
                $totalAmount += $subtotal;

                $verifiedItems[] = [
                    'ticket_id'      => $ticketId,
                    'quantity'       => $qty,
                    'unit_price'     => $unitPrice,
                    'subtotal'       => $subtotal,
                    'attendees_json' => json_encode($sanitizedAttendees[$ticketId], JSON_UNESCAPED_UNICODE),
                ];
            }

            $bookingCode = 'CNV26-' . date('md') . '-' . strtoupper(bin2hex(random_bytes(3)));
            $bookingId = $this->bookings->create([
                'booking_code'   => $bookingCode,
                'user_id'        => $userId,
                'event_id'       => $eventId,
                'total_tickets'  => $totalTickets,
                'total_amount'   => $totalAmount,
                'booking_status' => 'pending_payment',
                'expires_at'     => $expiresAt,
                'notes'          => trim($notes) !== '' ? trim($notes) : null,
            ]);

            foreach ($verifiedItems as $vItem) {
                $vItem['booking_id'] = $bookingId;
                $this->bookings->addItem($vItem);
                $this->tickets->reserveQuota((int) $vItem['ticket_id'], (int) $vItem['quantity']);
            }

            $this->db->commit();
            return ['ok' => true, 'booking_code' => $bookingCode, 'booking_id' => $bookingId];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }

    public function cancelBookingByOwner(string $bookingCode, int $userId): array
    {
        $booking = $this->bookings->findByCode($bookingCode);
        if (!$booking || (int) $booking['user_id'] !== $userId) {
            return ['ok' => false, 'message' => 'Booking tidak ditemukan.'];
        }

        $this->db->beginTransaction();
        try {
            $locked = $this->bookings->findByIdForUpdate((int) $booking['id']);
            if (!$locked || $locked['booking_status'] !== 'pending_payment') {
                throw new \RuntimeException('Hanya pesanan dengan status Menunggu Pembayaran yang dapat dibatalkan.');
            }

            $items = $this->bookings->getItems((int) $locked['id']);
            foreach ($items as $item) {
                $this->tickets->releaseReservedQuota((int) $item['ticket_id'], (int) $item['quantity']);
            }
            $this->bookings->updateStatus((int) $locked['id'], 'cancelled');

            $this->db->commit();
            return ['ok' => true, 'message' => 'Pesanan berhasil dibatalkan dan kuota tiket telah dikembalikan.'];
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            return ['ok' => false, 'message' => $e->getMessage()];
        }
    }
}
