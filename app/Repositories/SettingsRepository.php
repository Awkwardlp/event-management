<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Config\Env;
use App\Core\Database;
use PDO;

final class SettingsRepository
{
    private PDO $db;

    public function __construct()
    {
        $this->db = Database::connection();
    }

    public function all(): array
    {
        $stmt = $this->db->query('SELECT setting_key, setting_value, label, updated_at FROM system_settings ORDER BY setting_key ASC');
        $rows = $stmt->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[$row['setting_key']] = $row;
        }
        return $map;
    }

    public function get(string $key, string $default = ''): string
    {
        $stmt = $this->db->prepare('SELECT setting_value FROM system_settings WHERE setting_key = ? LIMIT 1');
        $stmt->execute([$key]);
        $val = $stmt->fetchColumn();
        return $val !== false ? (string) $val : $default;
    }

    public function getPaymentExpiryMinutes(): int
    {
        $val = (int) $this->get('payment_expiry_minutes', (string) Env::int('PAYMENT_EXPIRY_MINUTES', 120));
        return max(5, min(10080, $val));
    }

    public function allowInstantSimulation(): bool
    {
        return $this->get('allow_instant_sim', '1') === '1';
    }

    public function updateMany(array $pairs): void
    {
        $stmt = $this->db->prepare(
            'INSERT INTO system_settings (setting_key, setting_value, label)
             VALUES (?, ?, ?)
             ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)'
        );
        foreach ($pairs as $key => $value) {
            $stmt->execute([(string) $key, (string) $value, (string) $key]);
        }
    }
}
