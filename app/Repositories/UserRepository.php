<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class UserRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function findByEmail(string $email): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name,
                    p.phone, p.institution, p.participant_type, p.city
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN participants p ON p.user_id = u.id
             WHERE u.email = ? LIMIT 1'
        );
        $stmt->execute([strtolower(trim($email))]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function findById(int $id): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT u.*, r.slug AS role_slug, r.name AS role_name,
                    p.id AS participant_id, p.phone, p.institution, p.participant_type, p.city
             FROM users u
             INNER JOIN roles r ON r.id = u.role_id
             LEFT JOIN participants p ON p.user_id = u.id
             WHERE u.id = ? LIMIT 1'
        );
        $stmt->execute([$id]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function emailExists(string $email, ?int $excludeUserId = null): bool
    {
        $sql = 'SELECT COUNT(*) FROM users WHERE email = ?';
        $params = [strtolower(trim($email))];
        if ($excludeUserId !== null) {
            $sql .= ' AND id != ?';
            $params[] = $excludeUserId;
        }
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return (int) $stmt->fetchColumn() > 0;
    }

    public function createParticipant(array $data): int
    {
        $this->db->beginTransaction();
        try {
            $roleStmt = $this->db->prepare("SELECT id FROM roles WHERE slug = 'participant' LIMIT 1");
            $roleStmt->execute();
            $roleId = (int) $roleStmt->fetchColumn();
            if ($roleId <= 0) {
                throw new \RuntimeException('Role participant tidak ditemukan.');
            }

            $userStmt = $this->db->prepare(
                'INSERT INTO users (role_id, email, password_hash, full_name, is_active) VALUES (?, ?, ?, ?, 1)'
            );
            $userStmt->execute([
                $roleId,
                strtolower(trim($data['email'])),
                $data['password_hash'],
                trim($data['full_name']),
            ]);
            $userId = (int) $this->db->lastInsertId();

            $partStmt = $this->db->prepare(
                'INSERT INTO participants (user_id, phone, institution, participant_type, city) VALUES (?, ?, ?, ?, ?)'
            );
            $partStmt->execute([
                $userId,
                trim($data['phone']),
                trim((string) ($data['institution'] ?? '')),
                $data['participant_type'] ?? 'umum',
                trim((string) ($data['city'] ?? '')),
            ]);

            $this->db->commit();
            return $userId;
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updateLastLogin(int $userId): void
    {
        $stmt = $this->db->prepare('UPDATE users SET last_login_at = NOW() WHERE id = ?');
        $stmt->execute([$userId]);
    }

    public function updateProfile(int $userId, array $data): void
    {
        $this->db->beginTransaction();
        try {
            $stmt = $this->db->prepare('UPDATE users SET full_name = ? WHERE id = ?');
            $stmt->execute([trim($data['full_name']), $userId]);

            $partCheck = $this->db->prepare('SELECT id FROM participants WHERE user_id = ? LIMIT 1');
            $partCheck->execute([$userId]);
            if ($partCheck->fetchColumn()) {
                $upd = $this->db->prepare(
                    'UPDATE participants SET phone = ?, institution = ?, participant_type = ?, city = ? WHERE user_id = ?'
                );
                $upd->execute([
                    trim($data['phone']),
                    trim((string) ($data['institution'] ?? '')),
                    $data['participant_type'] ?? 'umum',
                    trim((string) ($data['city'] ?? '')),
                    $userId,
                ]);
            } else {
                $ins = $this->db->prepare(
                    'INSERT INTO participants (user_id, phone, institution, participant_type, city) VALUES (?, ?, ?, ?, ?)'
                );
                $ins->execute([
                    $userId,
                    trim($data['phone']),
                    trim((string) ($data['institution'] ?? '')),
                    $data['participant_type'] ?? 'umum',
                    trim((string) ($data['city'] ?? '')),
                ]);
            }

            $this->db->commit();
        } catch (\Throwable $e) {
            if ($this->db->inTransaction()) {
                $this->db->rollBack();
            }
            throw $e;
        }
    }

    public function updatePassword(int $userId, string $passwordHash): void
    {
        $stmt = $this->db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $stmt->execute([$passwordHash, $userId]);
    }

    public function listAllParticipants(string $search = '', string $type = ''): array
    {
        $sql = "SELECT u.id AS user_id, u.full_name, u.email, u.created_at,
                       p.phone, p.institution, p.participant_type, p.city,
                       (SELECT COUNT(*) FROM bookings b WHERE b.user_id = u.id AND b.booking_status = 'confirmed') AS confirmed_bookings,
                       (SELECT COALESCE(SUM(b.total_tickets), 0) FROM bookings b WHERE b.user_id = u.id AND b.booking_status = 'confirmed') AS total_tickets_bought
                FROM users u
                INNER JOIN roles r ON r.id = u.role_id AND r.slug = 'participant'
                LEFT JOIN participants p ON p.user_id = u.id
                WHERE 1=1";
        $params = [];

        if ($search !== '') {
            $sql .= ' AND (u.full_name LIKE ? OR u.email LIKE ? OR p.institution LIKE ? OR p.phone LIKE ?)';
            $like = '%' . $search . '%';
            array_push($params, $like, $like, $like, $like);
        }
        if ($type !== '') {
            $sql .= ' AND p.participant_type = ?';
            $params[] = $type;
        }

        $sql .= ' ORDER BY u.created_at DESC';
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll();
    }
}
