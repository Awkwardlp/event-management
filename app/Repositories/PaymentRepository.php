<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Core\Database;
use PDO;

final class PaymentRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function create(array $data): int
    {
        $stmt = $this->db->prepare(
            'INSERT INTO payments (booking_id, payment_method, amount_paid, sender_name, sender_bank,
                                   proof_image_path, payment_status, submitted_at, verified_by, verified_at, admin_notes)
             VALUES (?, ?, ?, ?, ?, ?, ?, NOW(), ?, ?, ?)'
        );
        $stmt->execute([
            (int) $data['booking_id'],
            $data['payment_method'] ?? 'simulation',
            (float) $data['amount_paid'],
            trim($data['sender_name']),
            trim($data['sender_bank']),
            $data['proof_image_path'] ?? null,
            $data['payment_status'] ?? 'submitted',
            $data['verified_by'] ?? null,
            $data['verified_at'] ?? null,
            $data['admin_notes'] ?? null,
        ]);
        return (int) $this->db->lastInsertId();
    }

    public function getLatestByBooking(int $bookingId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.full_name AS verifier_name
             FROM payments p
             LEFT JOIN users u ON u.id = p.verified_by
             WHERE p.booking_id = ?
             ORDER BY p.id DESC LIMIT 1'
        );
        $stmt->execute([$bookingId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function getAllByBooking(int $bookingId): array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, u.full_name AS verifier_name
             FROM payments p
             LEFT JOIN users u ON u.id = p.verified_by
             WHERE p.booking_id = ?
             ORDER BY p.id DESC'
        );
        $stmt->execute([$bookingId]);
        return $stmt->fetchAll();
    }

    public function findById(int $paymentId): ?array
    {
        $stmt = $this->db->prepare(
            'SELECT p.*, b.user_id AS booking_user_id, b.booking_code
             FROM payments p
             INNER JOIN bookings b ON b.id = p.booking_id
             WHERE p.id = ? LIMIT 1'
        );
        $stmt->execute([$paymentId]);
        $row = $stmt->fetch();
        return $row ?: null;
    }

    public function markVerified(int $paymentId, int $adminId, string $notes = ''): void
    {
        $stmt = $this->db->prepare(
            "UPDATE payments
             SET payment_status = 'verified', verified_by = ?, verified_at = NOW(), admin_notes = ?
             WHERE id = ?"
        );
        $stmt->execute([$adminId, trim($notes) !== '' ? trim($notes) : 'Pembayaran diverifikasi admin.', $paymentId]);
    }

    public function markRejected(int $paymentId, int $adminId, string $notes): void
    {
        $stmt = $this->db->prepare(
            "UPDATE payments
             SET payment_status = 'rejected', verified_by = ?, verified_at = NOW(), admin_notes = ?
             WHERE id = ?"
        );
        $stmt->execute([$adminId, trim($notes), $paymentId]);
    }
}
