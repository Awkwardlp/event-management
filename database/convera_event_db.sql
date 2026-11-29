-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 26 Nov 2026 pada 01.06
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `convera_event_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `bookings`
--

CREATE TABLE `bookings` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_code` varchar(30) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `total_tickets` smallint(5) UNSIGNED NOT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `booking_status` enum('pending_payment','waiting_verification','confirmed','cancelled','expired') NOT NULL DEFAULT 'pending_payment',
  `expires_at` datetime NOT NULL,
  `notes` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `bookings`
--

INSERT INTO `bookings` (`id`, `booking_code`, `user_id`, `event_id`, `total_tickets`, `total_amount`, `booking_status`, `expires_at`, `notes`, `created_at`, `updated_at`) VALUES
(1, 'CNV26-DEMO-1001', 2, 1, 2, 150000.00, 'confirmed', '2026-11-26 05:20:12', 'Booking demo terkonfirmasi untuk pengujian E-Ticket & Check-In.', '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(2, 'CNV26-DEMO-1002', 3, 1, 1, 150000.00, 'waiting_verification', '2026-11-26 05:20:12', 'Simulasi pembayaran menunggu verifikasi Admin.', '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(3, 'CNV26-DEMO-1003', 3, 1, 1, 300000.00, 'confirmed', '2026-11-26 05:20:12', 'VIP Pass sudah disetujui.', '2026-11-25 20:20:12', '2026-11-25 20:20:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `booking_items`
--

CREATE TABLE `booking_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `ticket_id` int(10) UNSIGNED NOT NULL,
  `quantity` smallint(5) UNSIGNED NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `attendees_json` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `booking_items`
--

INSERT INTO `booking_items` (`id`, `booking_id`, `ticket_id`, `quantity`, `unit_price`, `subtotal`, `attendees_json`) VALUES
(1, 1, 1, 2, 75000.00, 150000.00, NULL),
(2, 2, 2, 1, 150000.00, 150000.00, NULL),
(3, 3, 3, 1, 300000.00, 300000.00, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `events`
--

CREATE TABLE `events` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(160) NOT NULL,
  `title` varchar(200) NOT NULL,
  `subtitle` varchar(255) DEFAULT NULL,
  `description` text NOT NULL,
  `event_category` enum('flagship','workshop','track','related') NOT NULL DEFAULT 'flagship',
  `event_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `venue_name` varchar(150) NOT NULL,
  `venue_address` varchar(255) NOT NULL,
  `venue_type` enum('offline','online','hybrid') NOT NULL DEFAULT 'offline',
  `banner_image` varchar(255) DEFAULT NULL,
  `status` enum('draft','published','ongoing','completed','cancelled') NOT NULL DEFAULT 'draft',
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `events`
--

INSERT INTO `events` (`id`, `slug`, `title`, `subtitle`, `description`, `event_category`, `event_date`, `start_time`, `end_time`, `venue_name`, `venue_address`, `venue_type`, `banner_image`, `status`, `is_featured`, `created_at`, `updated_at`) VALUES
(1, 'convera-2026-seminar-nasional-teknologi', 'CONVERA 2026 — Seminar Nasional Teknologi', 'Accelerating AI, Cloud & Secure Digital Infrastructure', 'CONVERA SNT 2026 mempertemukan engineering leaders, peneliti, praktisi cloud, dan mahasiswa teknologi Indonesia dalam satu forum intensif membahas arsitektur AI siap produksi, infrastruktur cloud-native, dan keamanan siber modern.', 'flagship', '2026-12-12', '08:00:00', '16:00:00', 'Auditorium Universitas Pamulang', 'Jl. Surya Kencana No. 1, Pamulang, Tangerang Selatan', 'hybrid', 'assets/images/poster-1.png', 'published', 1, '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(2, 'workshop-inovasi-teknologi-masa-depan-digital', 'Workshop: Inovasi Teknologi untuk Masa Depan Digital Indonesia', 'Hands-On Production LLM, RAG Engineering & Implementasi AI Terukur', 'Sesi praktik langsung membangun aplikasi AI modern, retrieval pipeline yang akurat, dan standar keamanan data untuk talenta digital Indonesia.', 'workshop', '2026-12-12', '08:00:00', '16:00:00', 'Auditorium Universitas Pamulang', 'Lab Inovasi TI — Kampus Universitas Pamulang, Tangerang Selatan', 'offline', 'assets/images/poster-2.png', 'published', 1, '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(3, 'summit-track-ekosistem-digital-berkelanjutan', 'Summit Track: Membangun Ekosistem Digital yang Berkelanjutan', 'Cloud Native, High-Throughput Architecture & Zero-Trust Security', 'Track mendalam seputar ketahanan infrastruktur terdistribusi, Kubernetes hardening, observability real-time, serta arsitektur Zero-Trust untuk sistem bertrafik tinggi.', 'track', '2026-12-12', '08:00:00', '16:00:00', 'Auditorium Universitas Pamulang', 'Ruang Auditorium Utama & Live Stream, Tangerang Selatan', 'hybrid', 'assets/images/poster-3.png', 'published', 1, '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(4, 'convera-teknologi-hari-ini-solusi-esok', 'Tech Showcase: Teknologi Hari Ini, Solusi untuk Esok', 'Startup Pitch, Tech Career Expo & Kolaborasi Industri Kampus', 'Rangkaian acara pendamping CONVERA SNT 2026 yang menghadirkan showcase produk teknologi, sesi portfolio review engineer, dan jejaring karier industri digital.', 'related', '2026-12-12', '08:00:00', '16:00:00', 'Auditorium Universitas Pamulang', 'Selasar Auditorium Universitas Pamulang, Tangerang Selatan', 'offline', 'assets/images/poster-4.png', 'published', 0, '2026-11-25 20:20:12', '2026-11-25 20:20:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `event_speakers`
--

CREATE TABLE `event_speakers` (
  `id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `speaker_id` int(10) UNSIGNED NOT NULL,
  `speaker_role` enum('keynote','panelist','workshop_lead','moderator') NOT NULL DEFAULT 'keynote',
  `display_order` smallint(5) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `event_speakers`
--

INSERT INTO `event_speakers` (`id`, `event_id`, `speaker_id`, `speaker_role`, `display_order`) VALUES
(1, 1, 1, 'keynote', 1),
(2, 1, 2, 'keynote', 2),
(3, 1, 3, 'panelist', 3),
(4, 1, 4, 'panelist', 4),
(5, 2, 1, 'workshop_lead', 1),
(6, 3, 2, 'keynote', 1),
(7, 3, 3, 'keynote', 2),
(8, 4, 4, 'moderator', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `participants`
--

CREATE TABLE `participants` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `phone` varchar(25) NOT NULL,
  `institution` varchar(150) DEFAULT NULL,
  `participant_type` enum('mahasiswa','akademisi','profesional','umum') NOT NULL DEFAULT 'umum',
  `city` varchar(80) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `participants`
--

INSERT INTO `participants` (`id`, `user_id`, `phone`, `institution`, `participant_type`, `city`, `created_at`, `updated_at`) VALUES
(1, 2, '081234567890', 'Universitas Pamulang', 'mahasiswa', 'Tangerang Selatan', '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(2, 3, '081298765432', 'Nusantara FinTech Labs', 'profesional', 'Jakarta', '2026-11-25 20:20:12', '2026-11-25 20:20:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `payment_method` enum('bank_transfer','ewallet_manual','simulation') NOT NULL DEFAULT 'simulation',
  `amount_paid` decimal(12,2) NOT NULL,
  `sender_name` varchar(120) NOT NULL,
  `sender_bank` varchar(80) NOT NULL,
  `proof_image_path` varchar(255) DEFAULT NULL,
  `payment_status` enum('submitted','verified','rejected') NOT NULL DEFAULT 'submitted',
  `submitted_at` datetime NOT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `admin_notes` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `booking_id`, `payment_method`, `amount_paid`, `sender_name`, `sender_bank`, `proof_image_path`, `payment_status`, `submitted_at`, `verified_by`, `verified_at`, `admin_notes`) VALUES
(1, 1, 'simulation', 150000.00, 'Dimas Aditya Putra', 'Simulasi VA BCA', NULL, 'verified', '2026-11-25 03:20:12', 1, '2026-11-25 04:20:12', 'Terverifikasi otomatis pada data demo.'),
(2, 2, 'simulation', 150000.00, 'Nadia Putri Maharani', 'Simulasi QRIS Nasional', NULL, 'submitted', '2026-11-26 03:00:12', NULL, NULL, 'Menunggu pemeriksaan admin di demo dashboard.'),
(3, 3, 'simulation', 300000.00, 'Nadia Putri Maharani', 'Simulasi VA Mandiri', NULL, 'verified', '2026-11-24 03:20:12', 1, '2026-11-24 04:20:12', 'Pembayaran VIP terkonfirmasi.');

-- --------------------------------------------------------

--
-- Struktur dari tabel `roles`
--

CREATE TABLE `roles` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `slug` varchar(30) NOT NULL,
  `name` varchar(60) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `roles`
--

INSERT INTO `roles` (`id`, `slug`, `name`, `description`) VALUES
(1, 'participant', 'Participant', 'Peserta seminar yang dapat memesan tiket dan mengelola E-Ticket.'),
(2, 'admin', 'Administrator', 'Pengelola penuh acara, tiket, jadwal, verifikasi pembayaran, dan check-in.');

-- --------------------------------------------------------

--
-- Struktur dari tabel `schedules`
--

CREATE TABLE `schedules` (
  `id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `speaker_id` int(10) UNSIGNED DEFAULT NULL,
  `session_title` varchar(200) NOT NULL,
  `track_name` varchar(80) NOT NULL,
  `session_type` enum('keynote','panel','workshop','break') NOT NULL DEFAULT 'keynote',
  `description` text DEFAULT NULL,
  `session_date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `room_location` varchar(100) NOT NULL,
  `sort_order` smallint(5) UNSIGNED NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `schedules`
--

INSERT INTO `schedules` (`id`, `event_id`, `speaker_id`, `session_title`, `track_name`, `session_type`, `description`, `session_date`, `start_time`, `end_time`, `room_location`, `sort_order`) VALUES
(1, 1, NULL, 'Registrasi Ulang, Scan QR E-Ticket & Morning Coffee', 'Main Stage', 'break', 'Penyambutan peserta, verifikasi E-Ticket di gerbang masuk Auditorium Universitas Pamulang, dan pembagian kit acara.', '2026-12-12', '08:00:00', '08:45:00', 'Foyer Auditorium UNPAM', 1),
(2, 1, 1, 'Keynote: Accelerating AI Architecture untuk Skala Enterprise Indonesia', 'AI & Data', 'keynote', 'Membahas strategi desain sistem AI yang efisien biaya, aman dari kebocoran data, dan siap melayani jutaan pengguna.', '2026-12-12', '08:45:00', '10:15:00', 'Auditorium Utama', 2),
(3, 1, 2, 'Keynote: Zero-Trust Security di Era Aplikasi Terdistribusi', 'Cloud & Security', 'keynote', 'Praktik nyata mitigasi serangan modern pada API, identitas sesi, dan klaster kontainer produksi.', '2026-12-12', '10:30:00', '11:45:00', 'Auditorium Utama', 3),
(4, 1, NULL, 'ISHOMA, Networking Lunch & Tech Showcase Visit', 'Main Stage', 'break', 'Istirahat makan siang dan kesempatan berjejaring di area pameran inovasi teknologi.', '2026-12-12', '11:45:00', '13:00:00', 'Selasar Auditorium & Expo', 4),
(5, 1, 3, 'Panel Diskusi: High-Throughput System & Observability Tanpa Downtime', 'Cloud & Security', 'panel', 'Bedah studi kasus penanganan lonjakan trafik tiket & transaksi secara atomik tanpa race condition.', '2026-12-12', '13:00:00', '14:30:00', 'Auditorium Utama', 5),
(6, 1, 4, 'Closing Session: Teknologi Hari Ini, Solusi untuk Esok', 'Product & UX', 'workshop', 'Menjembatani kecepatan iterasi engineering dengan keberlanjutan ekosistem produk digital Indonesia.', '2026-12-12', '14:30:00', '16:00:00', 'Auditorium Utama', 6),
(7, 2, 1, 'Deep Dive Workshop: Membangun RAG Pipeline & Evaluasi Akurasi', 'AI & Data', 'workshop', 'Praktek langsung implementasi vector indexing, prompt guardrails, dan metrik kualitas jawaban AI.', '2026-12-12', '09:00:00', '12:00:00', 'Lab Inovasi TI UNPAM', 1),
(8, 3, 2, 'Summit Track: Securing Kubernetes & API Gateway Production', 'Cloud & Security', 'keynote', 'Audit kerentanan klaster, manajemen secrets, dan enkripsi end-to-end antar microservice.', '2026-12-12', '13:00:00', '15:30:00', 'Ruang Seminar B', 1);

-- --------------------------------------------------------

--
-- Struktur dari tabel `speakers`
--

CREATE TABLE `speakers` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `job_title` varchar(120) NOT NULL,
  `organization` varchar(150) NOT NULL,
  `bio` text DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `accent_color` enum('gold','lilac','indigo') NOT NULL DEFAULT 'gold',
  `linkedin_url` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `speakers`
--

INSERT INTO `speakers` (`id`, `name`, `job_title`, `organization`, `bio`, `photo_path`, `accent_color`, `linkedin_url`, `created_at`, `updated_at`) VALUES
(1, 'Dr. Ardiansyah Pratama', 'VP of AI Engineering', 'Nusantara Cloud AI', 'Memimpin tim riset dan penerapan model bahasa besar berskala nasional untuk sektor layanan publik dan perbankan digital.', 'assets/images/speaker-1.png', 'gold', 'https://linkedin.com', '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(2, 'Nadia Kusumawardhani, M.Sc.', 'Principal Security Architect', 'ShieldNet Asia', 'Berpengalaman lebih dari 12 tahun dalam arsitektur Zero-Trust, penetration testing enterprise, dan tata kelola keamanan cloud.', 'assets/images/speaker-2.png', 'indigo', 'https://linkedin.com', '2026-11-25 20:20:12', '2026-11-25 21:05:49'),
(3, 'Bima Sakti Nugroho', 'Staff Infrastructure Engineer', 'PayFlow Indonesia', 'Merancang sistem transaksi berkecepatan tinggi dengan tingkat ketersediaan 99.99% menggunakan arsitektur cloud-native.', 'assets/images/speaker-3.png', 'lilac', 'https://linkedin.com', '2026-11-25 20:20:12', '2026-11-25 21:05:49'),
(4, 'Raka Mahardika', 'Head of Product & DX', 'KaryaTech Studio', 'Mengawal pengembangan produk digital berorientasi pengguna dan strategi kolaborasi lintas tim engineering-desain.', 'assets/images/speaker-4.png', 'gold', 'https://linkedin.com', '2026-11-25 20:20:12', '2026-11-25 20:20:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `system_settings`
--

CREATE TABLE `system_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `label` varchar(120) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `system_settings`
--

INSERT INTO `system_settings` (`setting_key`, `setting_value`, `label`, `updated_at`) VALUES
('allow_instant_sim', '1', 'Izinkan Tombol Simulasi Bayar Lunas Instan', '2026-11-25 20:20:12'),
('payment_expiry_minutes', '120', 'Batas Waktu Pembayaran (Menit)', '2026-11-25 20:20:12'),
('sim_qris_label', 'QRIS Simulasi Nasional CONVERA 2026', 'Label QRIS Simulasi', '2026-11-25 20:20:12'),
('sim_va_bca', '88010-2026-0001', 'Virtual Account BCA Simulasi', '2026-11-25 20:20:12'),
('sim_va_mandiri', '89020-2026-0001', 'Virtual Account Mandiri Simulasi', '2026-11-25 20:20:12'),
('site_contact_email', 'hello@convera2026.id', 'Email Resmi Panitia', '2026-11-25 20:20:12'),
('site_contact_telegram', '@convera2026_helpdesk', 'Telegram Official', '2026-11-25 20:20:12'),
('site_contact_whatsapp', '+62 811-2026-8899', 'WhatsApp Helpdesk', '2026-11-25 20:20:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tickets`
--

CREATE TABLE `tickets` (
  `id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `tier_code` varchar(30) NOT NULL,
  `description` text DEFAULT NULL,
  `benefits` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `quota_total` int(10) UNSIGNED NOT NULL,
  `quota_reserved` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `quota_sold` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `max_per_booking` tinyint(3) UNSIGNED NOT NULL DEFAULT 5,
  `sale_start_at` datetime DEFAULT NULL,
  `sale_end_at` datetime DEFAULT NULL,
  `status` enum('active','sold_out','hidden') NOT NULL DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tickets`
--

INSERT INTO `tickets` (`id`, `event_id`, `name`, `tier_code`, `description`, `benefits`, `price`, `quota_total`, `quota_reserved`, `quota_sold`, `max_per_booking`, `sale_start_at`, `sale_end_at`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Mahasiswa', 'MHS', 'Tarif khusus mahasiswa aktif D3/D4/S1/S2 dengan kartu tanda mahasiswa yang berlaku.', '[\"Akses penuh seluruh sesi seminar utama CONVERA 2026\",\"E-Sertifikat Nasional Terverifikasi\",\"Materi presentasi & akses rekaman sesi\",\"Digital Starter Kit & Networking Area\"]', 75000.00, 150, 0, 2, 4, NULL, NULL, 'active', '2026-11-25 20:20:12', '2026-11-25 20:21:23'),
(2, 1, 'Regular', 'REG', 'Tiket akses umum untuk profesional, developer, akademisi, dan penggiat teknologi.', '[\"Akses seluruh sesi Keynote, Panel & Breakout Track\",\"E-Sertifikat Nasional + Merchandise Kit CONVERA\",\"Coffee Break & Makan Siang Eksklusif\",\"Akses Rekaman Video On-Demand 30 Hari\"]', 150000.00, 250, 1, 0, 5, NULL, NULL, 'active', '2026-11-25 20:20:12', '2026-11-25 20:21:23'),
(3, 1, 'VIP', 'VIP', 'Pengalaman konferensi premium dengan akses baris depan dan sesi eksklusif bersama pembicara.', '[\"Kursi Baris Depan (VIP Front-Row Seating)\",\"Akses VIP Lounge & Speaker Networking Session\",\"Exclusive CONVERA Tech Merchandise Box\",\"Prioritas Fast-Track QR Check-In & E-Sertifikat\"]', 300000.00, 80, 0, 1, 4, NULL, NULL, 'active', '2026-11-25 20:20:12', '2026-11-25 20:21:23'),
(4, 2, 'Workshop Pass — AI & RAG', 'WKS-LLM', 'Tiket praktik penuh termasuk modul lab dan dataset studi kasus.', '[\"Full-day Hands-On Lab bersama VP of AI Engineering\",\"Akses repositori kode & sandbox latihan\",\"E-Sertifikat Workshop Khusus + Lunch\"]', 125000.00, 60, 0, 0, 3, NULL, NULL, 'active', '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(5, 3, 'Track Pass — Cloud & Security', 'TRK-SEC', 'Tiket khusus peserta Cloud Native & Zero-Trust Security Summit Track.', '[\"Akses sesi keynote & studi kasus infrastruktur\",\"Materi arsitektur & checklist keamanan produksi\",\"E-Sertifikat Track Resmi\"]', 100000.00, 100, 0, 0, 5, NULL, NULL, 'active', '2026-11-25 20:20:12', '2026-11-25 20:20:12'),
(6, 4, 'Expo Visitor Pass', 'EXP-VIS', 'Tiket kunjungan area pameran startup & Tech Career Expo.', '[\"Akses seluruh booth Startup & Tech Hiring\",\"Sesi CV & Portfolio Review terbuka\",\"Doorprize & Community Networking\"]', 50000.00, 200, 0, 0, 5, NULL, NULL, 'active', '2026-11-25 20:20:12', '2026-11-25 20:20:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tickets_issued`
--

CREATE TABLE `tickets_issued` (
  `id` int(10) UNSIGNED NOT NULL,
  `booking_id` int(10) UNSIGNED NOT NULL,
  `booking_item_id` int(10) UNSIGNED NOT NULL,
  `event_id` int(10) UNSIGNED NOT NULL,
  `ticket_id` int(10) UNSIGNED NOT NULL,
  `ticket_code` varchar(36) NOT NULL,
  `qr_token` varchar(64) NOT NULL,
  `holder_name` varchar(120) NOT NULL,
  `holder_email` varchar(150) NOT NULL,
  `ticket_status` enum('valid','checked_in','revoked') NOT NULL DEFAULT 'valid',
  `checked_in_at` datetime DEFAULT NULL,
  `checked_in_by` int(10) UNSIGNED DEFAULT NULL,
  `issued_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tickets_issued`
--

INSERT INTO `tickets_issued` (`id`, `booking_id`, `booking_item_id`, `event_id`, `ticket_id`, `ticket_code`, `qr_token`, `holder_name`, `holder_email`, `ticket_status`, `checked_in_at`, `checked_in_by`, `issued_at`) VALUES
(1, 1, 1, 1, 1, 'TKT-CNV26-MHS001', '7c2e8a4b1f9d3065c8e2a1b4d7f902134e5a6b7c8d9e0f1a2b3c4d5e6f7a8b9c', 'Dimas Aditya Putra', 'peserta@convera.id', 'valid', NULL, NULL, '2026-11-25 04:20:12'),
(2, 1, 1, 1, 1, 'TKT-CNV26-MHS002', '9a1b2c3d4e5f60718293a4b5c6d7e8f90123456789abcdef0123456789abcd01', 'Bagas Pratama Wijaya', 'bagas.wijaya@unpam.ac.id', 'valid', NULL, NULL, '2026-11-25 04:20:12'),
(3, 3, 3, 1, 3, 'TKT-CNV26-VIP001', '5f4e3d2c1b0a99887766554433221100ffeeddccbbaa99887766554433221100', 'Nadia Putri Maharani', 'nadia.putri@techmail.id', 'checked_in', '2026-11-26 01:20:12', 1, '2026-11-24 04:20:12');

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `role_id` tinyint(3) UNSIGNED NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `role_id`, `email`, `password_hash`, `full_name`, `is_active`, `last_login_at`, `created_at`, `updated_at`) VALUES
(1, 2, 'admin@convera.id', '$2y$10$Y03hvZGXT/f/ObWeKPIVEObjkngl/b8uhGa.6t4d8ZwSywfSMJF.6', 'Angga Setiawan (Admin)', 1, '2026-11-26 06:56:45', '2026-11-25 20:20:12', '2026-11-26 00:05:34'),
(2, 1, 'peserta@convera.id', '$2y$10$JlvWpHE8hOPe4CjvNj9AKugNU7WwDGDZuYi7jUib45p5R5jBwa1Q6', 'Dimas Aditya Putra', 1, '2026-11-26 06:48:19', '2026-11-25 20:20:12', '2026-11-25 23:48:19'),
(3, 1, 'nadia.putri@techmail.id', '$2y$10$JlvWpHE8hOPe4CjvNj9AKugNU7WwDGDZuYi7jUib45p5R5jBwa1Q6', 'Nadia Putri Maharani', 1, NULL, '2026-11-25 20:20:12', '2026-11-25 20:20:12');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_bookings_code` (`booking_code`),
  ADD KEY `idx_bookings_user` (`user_id`),
  ADD KEY `idx_bookings_event` (`event_id`),
  ADD KEY `idx_bookings_status_exp` (`booking_status`,`expires_at`);

--
-- Indeks untuk tabel `booking_items`
--
ALTER TABLE `booking_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_booking_items_booking` (`booking_id`),
  ADD KEY `fk_booking_items_ticket` (`ticket_id`);

--
-- Indeks untuk tabel `events`
--
ALTER TABLE `events`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_events_slug` (`slug`),
  ADD KEY `idx_events_status_date` (`status`,`event_date`),
  ADD KEY `idx_events_category_featured` (`event_category`,`is_featured`);

--
-- Indeks untuk tabel `event_speakers`
--
ALTER TABLE `event_speakers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_event_speaker` (`event_id`,`speaker_id`),
  ADD KEY `fk_event_speakers_speaker` (`speaker_id`);

--
-- Indeks untuk tabel `participants`
--
ALTER TABLE `participants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_participants_user` (`user_id`),
  ADD KEY `idx_participants_type` (`participant_type`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_payments_booking_status` (`booking_id`,`payment_status`),
  ADD KEY `fk_payments_verifier` (`verified_by`);

--
-- Indeks untuk tabel `roles`
--
ALTER TABLE `roles`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_roles_slug` (`slug`);

--
-- Indeks untuk tabel `schedules`
--
ALTER TABLE `schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_schedules_event_filter` (`event_id`,`session_date`,`session_type`,`track_name`),
  ADD KEY `fk_schedules_speaker` (`speaker_id`);

--
-- Indeks untuk tabel `speakers`
--
ALTER TABLE `speakers`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `system_settings`
--
ALTER TABLE `system_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indeks untuk tabel `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_event_tier_code` (`event_id`,`tier_code`),
  ADD KEY `idx_tickets_event_status` (`event_id`,`status`);

--
-- Indeks untuk tabel `tickets_issued`
--
ALTER TABLE `tickets_issued`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_tickets_issued_code` (`ticket_code`),
  ADD UNIQUE KEY `uq_tickets_issued_qr` (`qr_token`),
  ADD KEY `idx_tickets_issued_booking` (`booking_id`),
  ADD KEY `idx_tickets_issued_event_status` (`event_id`,`ticket_status`),
  ADD KEY `fk_tickets_issued_item` (`booking_item_id`),
  ADD KEY `fk_tickets_issued_ticket` (`ticket_id`),
  ADD KEY `fk_tickets_issued_checker` (`checked_in_by`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role_id` (`role_id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `booking_items`
--
ALTER TABLE `booking_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `events`
--
ALTER TABLE `events`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `event_speakers`
--
ALTER TABLE `event_speakers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `participants`
--
ALTER TABLE `participants`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `roles`
--
ALTER TABLE `roles`
  MODIFY `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT untuk tabel `schedules`
--
ALTER TABLE `schedules`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT untuk tabel `speakers`
--
ALTER TABLE `speakers`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `tickets`
--
ALTER TABLE `tickets`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `tickets_issued`
--
ALTER TABLE `tickets_issued`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `fk_bookings_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_bookings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `booking_items`
--
ALTER TABLE `booking_items`
  ADD CONSTRAINT `fk_booking_items_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_booking_items_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `event_speakers`
--
ALTER TABLE `event_speakers`
  ADD CONSTRAINT `fk_event_speakers_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_event_speakers_speaker` FOREIGN KEY (`speaker_id`) REFERENCES `speakers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `participants`
--
ALTER TABLE `participants`
  ADD CONSTRAINT `fk_participants_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_verifier` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `schedules`
--
ALTER TABLE `schedules`
  ADD CONSTRAINT `fk_schedules_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_schedules_speaker` FOREIGN KEY (`speaker_id`) REFERENCES `speakers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tickets`
--
ALTER TABLE `tickets`
  ADD CONSTRAINT `fk_tickets_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `tickets_issued`
--
ALTER TABLE `tickets_issued`
  ADD CONSTRAINT `fk_tickets_issued_booking` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tickets_issued_checker` FOREIGN KEY (`checked_in_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tickets_issued_event` FOREIGN KEY (`event_id`) REFERENCES `events` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tickets_issued_item` FOREIGN KEY (`booking_item_id`) REFERENCES `booking_items` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_tickets_issued_ticket` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `users`
--
ALTER TABLE `users`
  ADD CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`id`) ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
