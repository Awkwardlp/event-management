<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class ScheduleRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function filter(array $filters = []): array
    {
        $sql = "SELECT sc.*, e.title AS event_title, e.slug AS event_slug,
                       sp.name AS speaker_name, sp.job_title AS speaker_job, sp.organization AS speaker_org
                FROM schedules sc
                INNER JOIN events e ON e.id = sc.event_id
                LEFT JOIN speakers sp ON sp.id = sc.speaker_id
                WHERE e.status IN ('published', 'ongoing')";
        $params = [];

        if (!empty($filters['event_id'])) {
            $sql .= ' AND sc.event_id = ?';
            $params[] = (int) $filters['event_id'];
        }
        if (!empty($filters['track']) && $filters['track'] !== 'all') {
            $sql .= ' AND sc.track_name = ?';
            $params[] = $filters['track'];
        }
        if (!empty($filters['type']) && $filters['type'] !== 'all') {
            $sql .= ' AND sc.session_type = ?';
            $params[] = $filters['type'];
        }
        if (!empty($filters['q'])) {
            $sql .= ' AND (sc.session_title LIKE ? OR sc.description LIKE ? OR sc.track_name LIKE ? OR sp.name LIKE ?)';
            $like = '%' . trim((string) $filters['q']) . '%';
            array_push($params, $like, $like, $like, $like);
        }

        $sql .= ' ORDER BY sc.session_date ASC, sc.start_time ASC, sc.sort_order ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }

    public function allForAdmin(): array
    {
        $sql = 'SELECT sc.*, e.title AS event_title, sp.name AS speaker_name
                FROM schedules sc
                INNER JOIN events e ON e.id = sc.event_id
                LEFT JOIN speakers sp ON sp.id = sc.speaker_id
                ORDER BY sc.session_date ASC, sc.start_time ASC';
        return $this->db->query($sql)->fetchAll();
    }

    public function getTracks(?int $eventId = null): array
    {
        $sql = 'SELECT DISTINCT track_name FROM schedules';
        $params = [];
        if ($eventId !== null) {
            $sql .= ' WHERE event_id = ?';
            $params[] = $eventId;
        }
        $sql .= ' ORDER BY track_name ASC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_COLUMN);
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO schedules (event_id, speaker_id, session_title, track_name, session_type, description,
                                    session_date, start_time, end_time, room_location, sort_order)
             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['event_id'],
            !empty($data['speaker_id']) ? (int) $data['speaker_id'] : null,
            trim($data['session_title']),
            trim($data['track_name']),
            $data['session_type'] ?? 'keynote',
            trim((string) ($data['description'] ?? '')),
            $data['session_date'],
            $data['start_time'],
            $data['end_time'],
            trim($data['room_location']),
            (int) ($data['sort_order'] ?? 1),
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE schedules
             SET event_id = ?, speaker_id = ?, session_title = ?, track_name = ?, session_type = ?,
                 description = ?, session_date = ?, start_time = ?, end_time = ?, room_location = ?, sort_order = ?
             WHERE id = ?'
        );
        $stmt->execute([
            (int) $data['event_id'],
            !empty($data['speaker_id']) ? (int) $data['speaker_id'] : null,
            trim($data['session_title']),
            trim($data['track_name']),
            $data['session_type'] ?? 'keynote',
            trim((string) ($data['description'] ?? '')),
            $data['session_date'],
            $data['start_time'],
            $data['end_time'],
            trim($data['room_location']),
            (int) ($data['sort_order'] ?? 1),
            $id,
        ]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM schedules WHERE id = ?');
        $stmt->execute([$id]);
    }
}
