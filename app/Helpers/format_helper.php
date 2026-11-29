<?php

declare(strict_types=1);

use App\Core\Session;

function e(mixed $value): string
{
    return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function csrf_field(): string
{
    $token = Session::csrfToken();
    return '<input type="hidden" name="_csrf_token" value="' . e($token) . '">';
}

function format_rupiah(float|int|string $amount): string
{
    return 'Rp ' . number_format((float) $amount, 0, ',', '.');
}

function format_tanggal_id(string $dateStr): string
{
    $months = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember',
    ];
    $ts = strtotime($dateStr);
    if ($ts === false) {
        return $dateStr;
    }
    $day = date('d', $ts);
    $month = $months[(int) date('n', $ts)] ?? date('M', $ts);
    $year = date('Y', $ts);
    return "{$day} {$month} {$year}";
}

function format_waktu(?string $timeStr): string
{
    if (!$timeStr) {
        return '-';
    }
    $ts = strtotime($timeStr);
    return $ts === false ? $timeStr : date('H:i', $ts) . ' WIB';
}

function booking_status_meta(string $status): array
{
    return match ($status) {
        'pending_payment'      => ['label' => 'Menunggu Pembayaran', 'class' => 'badge-status-warning'],
        'waiting_verification' => ['label' => 'Menunggu Verifikasi Admin', 'class' => 'badge-status-info'],
        'confirmed'            => ['label' => 'Terkonfirmasi / Lunas', 'class' => 'badge-status-success'],
        'cancelled'            => ['label' => 'Dibatalkan', 'class' => 'badge-status-danger'],
        'expired'              => ['label' => 'Kedaluwarsa', 'class' => 'badge-status-muted'],
        default                => ['label' => ucfirst($status), 'class' => 'badge-status-muted'],
    };
}

function ticket_status_meta(string $status): array
{
    return match ($status) {
        'valid'      => ['label' => 'E-Ticket Valid', 'class' => 'badge-status-success'],
        'checked_in' => ['label' => 'Sudah Check-In', 'class' => 'badge-status-info'],
        'revoked'    => ['label' => 'Dicabut / Nonaktif', 'class' => 'badge-status-danger'],
        default      => ['label' => ucfirst($status), 'class' => 'badge-status-muted'],
    };
}

function current_script_name(): string
{
    return basename((string) ($_SERVER['SCRIPT_NAME'] ?? 'index.php'));
}

function slugify(string $text): string
{
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    return trim($text, '-') ?: 'event-' . time();
}
