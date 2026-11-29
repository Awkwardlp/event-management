<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class BookingRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO bookings (booking_code, user_id, event_id, total_tickets, total_amount, booking_status, expires_at, notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['booking_code'],
            (int) $data['user_id'],
            (int) $data['event_id'],
            (int) $data['total_tickets'],
            (float) $data['total_amount'],
            $data['booking_status'] ?? 'pending_payment',
            $data['expires_at'],
            $data['notes'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function addItem(array $item): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO booking_items (booking_id, ticket_id, quantity, unit_price, subtotal, attendees_json)
             VALUES (?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $item['booking_id'],
            (int) $item['ticket_id'],
            (int) $item['quantity'],
            (float) $item['unit_price'],
            (float) $item['subtotal'],
            $item['attendees_json'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function findByCode(string $code): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, u.full_name AS user_name, u.email AS user_email,
                    p.phone AS user_phone, p.institution AS user_institution,
                    e.title AS event_title, e.slug AS event_slug, e.event_date, e.start_time, e.end_time,
                    e.venue_name, e.venue_address, e.venue_type
             FROM bookings b
             INNER JOIN users u ON u.id = b.user_id
             LEFT JOIN participants p ON p.user_id = u.id
             INNER JOIN events e ON e.id = b.event_id
             WHERE b.booking_code = ? LIMIT 1'
        );
        $stmt->execute([$code]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findByIdForUpdate(int $bookingId): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM bookings WHERE id = ? FOR UPDATE');
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getItems(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            'SELECT bi.*, t.name AS ticket_name, t.tier_code
             FROM booking_items bi
             INNER JOIN tickets t ON t.id = bi.ticket_id
             WHERE bi.booking_id = ?
             ORDER BY bi.id ASC'
        );
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll();
    }

    public function getByUser(int $userId): array
    {
        $stmt = $this->db->prepare(
            'SELECT b.*, e.title AS event_title, e.event_date, e.venue_name,
                    (SELECT p.payment_status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_payment_status,
                    (SELECT p.admin_notes FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_admin_notes
             FROM bookings b
             INNER JOIN events e ON e.id = b.event_id
             WHERE b.user_id = ?
             ORDER BY b.created_at DESC, b.id DESC'
        );
        $stmt->execute([$userId]);
        return $stmt->fetchAll();
    }

    public function listForAdmin(string $status = '', string $search = ''): array
    {
        $sql = 'SELECT b.*, u.full_name AS user_name, u.email AS user_email, e.title AS event_title,
                       (SELECT p.payment_status FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_payment_status,
                       (SELECT p.payment_method FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_payment_method,
                       (SELECT p.submitted_at FROM payments p WHERE p.booking_id = b.id ORDER BY p.id DESC LIMIT 1) AS latest_submitted_at
                FROM bookings b
                INNER JOIN users u ON u.id = b.user_id
                INNER JOIN events e ON e.id = b.event_id
                WHERE 1=1';
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $sql .= ' AND b.booking_status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (b.booking_code LIKE ? OR u.full_name LIKE ? OR u.email LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like);
        }

        $sql .= " ORDER BY (b.booking_status = 'waiting_verification') DESC, b.created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function updateStatus(int $bookingId, string $status): void
    {
        $stmt = $this->db->prepare('UPDATE bookings SET booking_status = ? WHERE id = ?');
        $stmt->execute([$status, $bookingId]);
    }

    public function findExpiredPendingIds(): array
    {
        $stmt = $this->db->query(
            "SELECT id FROM bookings WHERE booking_status = 'pending_payment' AND expires_at < NOW() FOR UPDATE"
        );
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function getDashboardStats(): array
    {
        $revenue = (float) $this->db->query(
            "SELECT COALESCE(SUM(total_amount), 0) FROM bookings WHERE booking_status = 'confirmed'"
        )->fetchColumn();

        $sold = (int) $this->db->query(
            'SELECT COALESCE(SUM(quota_sold), 0) FROM tickets'
        )->fetchColumn();

        $waiting = (int) $this->db->query(
            "SELECT COUNT(*) FROM bookings WHERE booking_status = 'waiting_verification'"
        )->fetchColumn();

        $checkedIn = (int) $this->db->query(
            "SELECT COUNT(*) FROM tickets_issued WHERE ticket_status = 'checked_in'"
        )->fetchColumn();

        $totalIssued = (int) $this->db->query(
            "SELECT COUNT(*) FROM tickets_issued WHERE ticket_status != 'revoked'"
        )->fetchColumn();

        $totalParticipants = (int) $this->db->query(
            'SELECT COUNT(*) FROM participants'
        )->fetchColumn();

        return [
            'total_revenue'      => $revenue,
            'tickets_sold'       => $sold,
            'waiting_verify'     => $waiting,
            'checked_in_count'   => $checkedIn,
            'total_issued'       => $totalIssued,
            'total_participants' => $totalParticipants,
        ];
    }

    public function getRevenueByEventAndTier(): array
    {
        $sql = "SELECT e.title AS event_title, t.name AS ticket_name, t.tier_code, t.price,
                       t.quota_total, t.quota_reserved, t.quota_sold,
                       (t.price * t.quota_sold) AS confirmed_revenue
                FROM tickets t
                INNER JOIN events e ON e.id = t.event_id
                ORDER BY e.event_date ASC, t.price ASC";
        return $this->db->query($sql)->fetchAll();
    }
}
