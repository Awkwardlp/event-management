<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class EventRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getFlagshipEvent(): ?array
    {
        $stmt = $this->db->query(
            "SELECT e.*,
                    (SELECT MIN(t.price) FROM tickets t WHERE t.event_id = e.id AND t.status = 'active') AS min_price,
                    (SELECT COALESCE(SUM(GREATEST(0, t.quota_total - t.quota_reserved - t.quota_sold)), 0)
                     FROM tickets t WHERE t.event_id = e.id AND t.status = 'active') AS remaining_quota
             FROM events e
             WHERE e.status IN ('published', 'ongoing')
             ORDER BY (e.event_category = 'flagship') DESC, e.is_featured DESC, e.event_date ASC
             LIMIT 1"
        );
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getPublishedEvents(?string $category = null, ?int $excludeId = null): array
    {
        $sql = "SELECT e.*,
                       (SELECT MIN(t.price) FROM tickets t WHERE t.event_id = e.id AND t.status = 'active') AS min_price,
                       (SELECT COALESCE(SUM(GREATEST(0, t.quota_total - t.quota_reserved - t.quota_sold)), 0)
                        FROM tickets t WHERE t.event_id = e.id AND t.status = 'active') AS remaining_quota
                FROM events e
                WHERE e.status IN ('published', 'ongoing')";
        $params = [];

        if ($category !== null && $category !== '') {
            $sql .= ' AND e.event_category = ?';
            $params[] = $category;
        }
        if ($excludeId !== null) {
            $sql .= ' AND e.id != ?';
            $params[] = $excludeId;
        }

        $sql .= ' ORDER BY e.is_featured DESC, e.event_date ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function allForAdmin(): array
    {
        $sql = "SELECT e.*,
                       (SELECT COUNT(*) FROM tickets t WHERE t.event_id = e.id) AS ticket_tiers_count,
                       (SELECT COALESCE(SUM(t.quota_sold), 0) FROM tickets t WHERE t.event_id = e.id) AS total_sold,
                       (SELECT COALESCE(SUM(t.quota_total), 0) FROM tickets t WHERE t.event_id = e.id) AS total_quota
                FROM events e
                ORDER BY (e.event_category = 'flagship') DESC, e.event_date ASC, e.id DESC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM events WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findBySlug(string $slug): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM events WHERE slug = ? LIMIT 1');
        $stmt->execute([$slug]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO events (slug, title, subtitle, description, event_category, event_date, start_time, end_time,
                                 venue_name, venue_address, venue_type, banner_image, status, is_featured)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            $data['slug'],
            $data['title'],
            $data['subtitle'] ?? null,
            $data['description'],
            $data['event_category'] ?? 'workshop',
            $data['event_date'],
            $data['start_time'],
            $data['end_time'],
            $data['venue_name'],
            $data['venue_address'],
            $data['venue_type'] ?? 'offline',
            $data['banner_image'] ?? 'assets/images/poster-2.png',
            $data['status'] ?? 'published',
            !empty($data['is_featured']) ? 1 : 0,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE events
             SET title = ?, subtitle = ?, description = ?, event_category = ?, event_date = ?,
                 start_time = ?, end_time = ?, venue_name = ?, venue_address = ?, venue_type = ?,
                 status = ?, is_featured = ?
             WHERE id = ?'
        );
        $stmt->execute([
            $data['title'],
            $data['subtitle'] ?? null,
            $data['description'],
            $data['event_category'] ?? 'workshop',
            $data['event_date'],
            $data['start_time'],
            $data['end_time'],
            $data['venue_name'],
            $data['venue_address'],
            $data['venue_type'] ?? 'offline',
            $data['status'] ?? 'published',
            !empty($data['is_featured']) ? 1 : 0,
            $id,
        ]);
    }

    public function hasBookings(int $eventId): bool
    {
        $stmt = $this->db->prepare('SELECT COUNT(*) FROM bookings WHERE event_id = ?');
        $stmt->execute([$eventId]);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM events WHERE id = ?');
        $stmt->execute([$id]);
    }
}
