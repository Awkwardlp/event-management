<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class IssuedTicketRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tickets_issued (booking_id, booking_item_id, event_id, ticket_id, ticket_code, qr_token,
                                         holder_name, holder_email, ticket_status, issued_at)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())'
        );
        $stmt->execute([
            (int) $data['booking_id'],
            (int) $data['booking_item_id'],
            (int) $data['event_id'],
            (int) $data['ticket_id'],
            $data['ticket_code'],
            $data['qr_token'],
            $data['holder_name'],
            $data['holder_email'],
            'valid',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function getByBooking(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            'SELECT ti.*, t.name AS ticket_name, t.tier_code,
                    e.title AS event_title, e.event_date, e.start_time, e.end_time, e.venue_name, e.venue_address,
                    b.booking_code
             FROM tickets_issued ti
             INNER JOIN tickets t ON t.id = ti.ticket_id
             INNER JOIN events e ON e.id = ti.event_id
             INNER JOIN bookings b ON b.id = ti.booking_id
             WHERE ti.booking_id = ?
             ORDER BY ti.id ASC'
        );
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll();
    }

    public function findByCodeOrToken(string $codeOrToken): ?array
    {
        $clean = trim($codeOrToken);
        $stmt = $this->db->prepare(
            'SELECT ti.*, t.name AS ticket_name, t.tier_code,
                    e.title AS event_title, e.event_date, e.venue_name,
                    b.booking_code, u.full_name AS checked_in_by_name
             FROM tickets_issued ti
             INNER JOIN tickets t ON t.id = ti.ticket_id
             INNER JOIN events e ON e.id = ti.event_id
             INNER JOIN bookings b ON b.id = ti.booking_id
             LEFT JOIN users u ON u.id = ti.checked_in_by
             WHERE ti.ticket_code = ? OR ti.qr_token = ?
             LIMIT 1'
        );
        $stmt->execute([$clean, $clean]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function atomicCheckIn(int $issuedTicketId, int $adminId): bool
    {
        $stmt = $this->db->prepare(
            "UPDATE tickets_issued
             SET ticket_status = 'checked_in', checked_in_at = NOW(), checked_in_by = ?
             WHERE id = ? AND ticket_status = 'valid'"
        );
        $stmt->execute([$adminId, $issuedTicketId]);
        return $stmt->rowCount() === 1;
    }

    public function recentCheckIns(int $limit = 15): array
    {
        $stmt = $this->db->prepare(
            "SELECT ti.*, t.name AS ticket_name, e.title AS event_title, b.booking_code
             FROM tickets_issued ti
             INNER JOIN tickets t ON t.id = ti.ticket_id
             INNER JOIN events e ON e.id = ti.event_id
             INNER JOIN bookings b ON b.id = ti.booking_id
             WHERE ti.ticket_status = 'checked_in'
             ORDER BY ti.checked_in_at DESC
             LIMIT ?"
        );
        $stmt->bindValue(1, $limit, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function listAllForAdmin(string $search = '', string $status = ''): array
    {
        $sql = 'SELECT ti.*, t.name AS ticket_name, t.tier_code, e.title AS event_title, b.booking_code
                FROM tickets_issued ti
                INNER JOIN tickets t ON t.id = ti.ticket_id
                INNER JOIN events e ON e.id = ti.event_id
                INNER JOIN bookings b ON b.id = ti.booking_id
                WHERE 1=1';
        $params = [];

        if ($status !== '' && $status !== 'all') {
            $sql .= ' AND ti.ticket_status = ?';
            $params[] = $status;
        }
        if ($search !== '') {
            $sql .= ' AND (ti.ticket_code LIKE ? OR ti.holder_name LIKE ? OR ti.holder_email LIKE ? OR b.booking_code LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $sql .= ' ORDER BY ti.issued_at DESC, ti.id DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
