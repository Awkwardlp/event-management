<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class SpeakerRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function getByEvent(int $eventId): array
    {
        $stmt = $this->db->prepare(
            'SELECT s.*, es.speaker_role, es.display_order
             FROM speakers s
             INNER JOIN event_speakers es ON es.speaker_id = s.id
             WHERE es.event_id = ?
             ORDER BY es.display_order ASC, s.id ASC'
        );
        $stmt->execute([$eventId]);
        return $stmt->fetchAll();
    }

    public function all(): array
    {
        $sql = "SELECT s.*,
                       GROUP_CONCAT(e.title ORDER BY e.event_date SEPARATOR ' | ') AS event_titles,
                       GROUP_CONCAT(es.event_id) AS event_ids
                FROM speakers s
                LEFT JOIN event_speakers es ON es.speaker_id = s.id
                LEFT JOIN events e ON e.id = es.event_id
                GROUP BY s.id
                ORDER BY s.id ASC";
        return $this->db->query($sql)->fetchAll();
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare('SELECT * FROM speakers WHERE id = ? LIMIT 1');
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function create(array $data, ?int $eventId = null, string $role = 'keynote'): int
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare(
                'INSERT INTO speakers (name, job_title, organization, bio, photo_path, accent_color, linkedin_url)
                 VALUES (?, ?, ?, ?, ?, ?, ?)'
            );
            $stmt->execute([
                trim($data['name']),
                trim($data['job_title']),
                trim($data['organization']),
                trim((string) ($data['bio'] ?? '')),
                $data['photo_path'] ?? 'assets/images/speaker-1.png',
                $data['accent_color'] ?? 'gold',
                trim((string) ($data['linkedin_url'] ?? '')),
            ]);
            $speakerId = (int) $this->db->lastInsertId();

            if ($eventId !== null && $eventId > 0) {
                $es = $this->db->prepare(
                    'INSERT INTO event_speakers (event_id, speaker_id, speaker_role, display_order) VALUES (?, ?, ?, ?)'
                );
                $es->execute([$eventId, $speakerId, $role, $speakerId]);
            }

            $this->db->commit();
            return $speakerId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function update(int $id, array $data): void
    {
        $stmt = $this->db->prepare(
            'UPDATE speakers SET name = ?, job_title = ?, organization = ?, bio = ?, accent_color = ?, linkedin_url = ? WHERE id = ?'
        );
        $stmt->execute([
            trim($data['name']),
            trim($data['job_title']),
            trim($data['organization']),
            trim((string) ($data['bio'] ?? '')),
            $data['accent_color'] ?? 'gold',
            trim((string) ($data['linkedin_url'] ?? '')),
            $id,
        ]);
    }

    public function assignToEvent(int $eventId, int $speakerId, string $role = 'keynote'): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO event_speakers (event_id, speaker_id, speaker_role, display_order)
             VALUES (?, ?, ?, 1)
             ON DUPLICATE KEY UPDATE speaker_role = VALUES(speaker_role)'
        );
        $stmt->execute([$eventId, $speakerId, $role]);
    }

    public function delete(int $id): void
    {
        $stmt = $this->db->prepare('DELETE FROM speakers WHERE id = ?');
        $stmt->execute([$id]);
    }
}
