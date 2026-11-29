<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class TicketRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getActiveByEvent(int $eventId): array
    {
        $stmt = $this->db->prepare(
            "SELECT *, GREATEST(0, CAST(quota_total AS SIGNED) - CAST(quota_reserved AS SIGNED) - CAST(quota_sold AS SIGNED)) AS available_quota
             FROM tickets
             WHERE event_id = ? AND status != 'hidden'
             ORDER BY price ASC, id ASC"
        );
        $stmt->execute([$eventId]);
        return $stmt->fetchAll();
    }

    public function allForAdmin(): array
    {
        $sql = "SELECT t.*, e.title AS event_title,
                       GREATEST(0, CAST(t.quota_total AS SIGNED) - CAST(t.quota_reserved AS SIGNED) - CAST(t.quota_sold AS SIGNED)) AS available_quota
                FROM tickets t
                INNER JOIN events e ON e.id = t.event_id
                ORDER BY (e.event_category = 'flagship') DESC, e.event_date ASC, t.price ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            "SELECT t.*, e.title AS event_title, e.slug AS event_slug, e.status AS event_status,
                    GREATEST(0, CAST(t.quota_total AS SIGNED) - CAST(t.quota_reserved AS SIGNED) - CAST(t.quota_sold AS SIGNED)) AS available_quota
             FROM tickets t
             INNER JOIN events e ON e.id = t.event_id
             WHERE t.id = ? LIMIT 1"
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function lockForUpdateByIds(array $ticketIds): array
    {
        if ($ticketIds === []) {
            return [];
        }
        $placeholders = implode(',', array_fill(0, count($ticketIds), '?'));
        $stmt = $this->db->prepare(
            "SELECT id, event_id, name, tier_code, price, quota_total, quota_reserved, quota_sold, max_per_booking, status
             FROM tickets
             WHERE id IN ({$placeholders})
             FOR UPDATE"
        );
        $stmt->execute(array_values($ticketIds));
        $rows = $stmt->fetchAll();
        $indexed = [];
        foreach ($rows as $row) {
            $indexed[(int) $row['id']] = $row;
        }
        return $indexed;
    }

    public function reserveQuota(int $ticketId, int $qty): void
    {
        $stmt = $this->db->prepare('UPDATE tickets SET quota_reserved = quota_reserved + ? WHERE id = ?');
        $stmt->execute([$qty, $ticketId]);
    }

    public function releaseReservedQuota(int $ticketId, int $qty): void
    {
        $stmt = $this->db->prepare(
            'UPDATE tickets SET quota_reserved = GREATEST(0, CAST(quota_reserved AS SIGNED) - ?) WHERE id = ?'
        );
        $stmt->execute([$qty, $ticketId]);
    }

    public function convertReservedToSold(int $ticketId, int $qty): void
    {
        $stmt = $this->db->prepare(
            'UPDATE tickets
             SET quota_reserved = GREATEST(0, CAST(quota_reserved AS SIGNED) - ?),
                 quota_sold = quota_sold + ?
             WHERE id = ?'
        );
        $stmt->execute([$qty, $qty, $ticketId]);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO tickets (event_id, name, tier_code, description, benefits, price, quota_total, max_per_booking, status)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['event_id'],
            trim($data['name']),
            strtoupper(trim($data['tier_code'])),
            trim((string) ($data['description'] ?? '')),
            $data['benefits'] ?? '[]',
            (float) $data['price'],
            (int) $data['quota_total'],
            (int) ($data['max_per_booking'] ?? 5),
            $data['status'] ?? 'active',
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE tickets
             SET event_id = ?, name = ?, tier_code = ?, description = ?, benefits = ?,
                 price = ?, quota_total = ?, max_per_booking = ?, status = ?
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['event_id'],
            trim($data['name']),
            strtoupper(trim($data['tier_code'])),
            trim((string) ($data['description'] ?? '')),
            $data['benefits'] ?? '[]',
            (float) $data['price'],
            (int) $data['quota_total'],
            (int) ($data['max_per_booking'] ?? 5),
            $data['status'] ?? 'active',
            $id,
        ]);
    }

    public function hasBookingItems(int $ticketId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM booking_items WHERE ticket_id = ?');
        $stmt->execute([$ticketId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM tickets WHERE id = ?');
        $stmt->execute([$id]);
    }
}
