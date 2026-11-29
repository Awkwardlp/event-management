<?php

declare(strict_types=1);

namespace App\Services;

use App\Repositories\IssuedTicketRepository;
use Endroid\QrCode\Builder\Builder;
use Endroid\QrCode\Encoding\Encoding;
use Endroid\QrCode\ErrorCorrectionLevel;
use Endroid\QrCode\Writer\SvgWriter;

final class TicketIssuerService
{
    private IssuedTicketRepository $issuedTickets;

    public function __construct()
    {
        $this->issuedTickets = new IssuedTicketRepository();
    }

    /**
     * Expand confirmed booking items into individual E-Ticket rows + local QR SVG assets.
     */
    public function issueForBooking(array $booking, array $bookingItems, string $fallbackName, string $fallbackEmail): array
    {
        $existing = $this->issuedTickets->getByBooking((int) $booking['id']);
        if ($existing !== []) {
            return $existing;
        }

        $createdIds = [];
        foreach ($bookingItems as $item) {
            $qty = (int) $item['quantity'];
            $attendees = [];
            if (!empty($item['attendees_json'])) {
                $decoded = json_decode((string) $item['attendees_json'], true);
                if (is_array($decoded)) {
                    $attendees = $decoded;
                }
            }

            for ($i = 0; $i < $qty; $i++) {
                $holderName = trim((string) ($attendees[$i]['name'] ?? $fallbackName));
                $holderEmail = trim((string) ($attendees[$i]['email'] ?? $fallbackEmail));
                if ($holderName === '') {
                    $holderName = $fallbackName;
                }
                if ($holderEmail === '') {
                    $holderEmail = $fallbackEmail;
                }

                $ticketCode = $this->generateTicketCode((string) ($item['tier_code'] ?? 'TKT'));
                $qrToken = bin2hex(random_bytes(32));

                $id = $this->issuedTickets->create([
                    'booking_id'      => (int) $booking['id'],
                    'booking_item_id' => (int) $item['id'],
                    'event_id'        => (int) $booking['event_id'],
                    'ticket_id'       => (int) $item['ticket_id'],
                    'ticket_code'     => $ticketCode,
                    'qr_token'        => $qrToken,
                    'holder_name'     => $holderName,
                    'holder_email'    => $holderEmail,
                ]);
                $createdIds[] = $id;
                $this->ensureQrSvgFile($ticketCode, $qrToken);
            }
        }

        return $this->issuedTickets->getByBooking((int) $booking['id']);
    }

    public function ensureQrSvgFile(string $ticketCode, string $qrToken): string
    {
        if (!is_dir(QRCODE_PATH)) {
            @mkdir(QRCODE_PATH, 0755, true);
        }
        $safeName = preg_replace('/[^A-Za-z0-9\-_]/', '', $ticketCode) ?: 'ticket';
        $filePath = QRCODE_PATH . DIRECTORY_SEPARATOR . $safeName . '.svg';

        if (!is_file($filePath)) {
            $result = Builder::create()
                ->writer(new SvgWriter())
                ->data($qrToken)
                ->encoding(new Encoding('UTF-8'))
                ->errorCorrectionLevel(ErrorCorrectionLevel::Medium)
                ->size(240)
                ->margin(8)
                ->build();

            @file_put_contents($filePath, $result->getString());
            return $result->getString();
        }

        $content = @file_get_contents($filePath);
        return $content !== false ? $content : '';
    }

    public function getQrSvg(array $issuedTicket): string
    {
        return $this->ensureQrSvgFile((string) $issuedTicket['ticket_code'], (string) $issuedTicket['qr_token']);
    }

    public function checkInByCode(string $codeOrToken, int $adminId): array
    {
        $clean = trim($codeOrToken);
        if ($clean === '') {
            return ['ok' => false, 'status' => 'invalid', 'message' => 'Masukkan atau pindai Kode Tiket / QR Token terlebih dahulu.'];
        }

        $ticket = $this->issuedTickets->findByCodeOrToken($clean);
        if (!$ticket) {
            return ['ok' => false, 'status' => 'not_found', 'message' => 'Tiket tidak ditemukan dalam sistem CONVERA.'];
        }

        if ($ticket['ticket_status'] === 'revoked') {
            return ['ok' => false, 'status' => 'revoked', 'message' => 'Tiket ini telah dicabut / tidak berlaku.', 'ticket' => $ticket];
        }

        if ($ticket['ticket_status'] === 'checked_in') {
            return [
                'ok'      => false,
                'status'  => 'already_used',
                'message' => 'Tiket sudah pernah digunakan untuk Check-In pada ' . date('d M Y H:i', strtotime((string) $ticket['checked_in_at'])) . ' WIB.',
                'ticket'  => $ticket,
            ];
        }

        $updated = $this->issuedTickets->atomicCheckIn((int) $ticket['id'], $adminId);
        if (!$updated) {
            return ['ok' => false, 'status' => 'conflict', 'message' => 'Tiket baru saja digunakan di perangkat lain.', 'ticket' => $ticket];
        }

        $refreshed = $this->issuedTickets->findByCodeOrToken((string) $ticket['ticket_code']);
        return [
            'ok'      => true,
            'status'  => 'checked_in',
            'message' => 'Check-In berhasil! Selamat datang, ' . $ticket['holder_name'] . '.',
            'ticket'  => $refreshed ?? $ticket,
        ];
    }

    private function generateTicketCode(string $tierCode): string
    {
        $prefix = strtoupper(preg_replace('/[^A-Z0-9]/i', '', substr($tierCode, 0, 4)) ?: 'TKT');
        $rand = strtoupper(bin2hex(random_bytes(3)));
        return "TKT-CNV26-{$prefix}-{$rand}";
    }
}
