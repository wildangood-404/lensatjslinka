-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 09 Des 2026 pada 08.31
-- Versi server: 10.4.28-MariaDB
-- Versi PHP: 8.2.4

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `lensa_tjsl_inka`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `bantuan_csr`
--

CREATE TABLE `bantuan_csr` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_program_bantuan` varchar(255) NOT NULL,
  `program_id` bigint(20) UNSIGNED DEFAULT NULL,
  `deskripsi_bantuan` text NOT NULL,
  `pillar_id` bigint(20) UNSIGNED DEFAULT NULL,
  `rencana_anggaran` decimal(18,2) NOT NULL DEFAULT 0.00,
  `realisasi_anggaran` decimal(18,2) NOT NULL DEFAULT 0.00,
  `status` varchar(32) NOT NULL DEFAULT 'draft',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `rejected_reason` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `fase1_reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `fase1_reviewed_at` timestamp NULL DEFAULT NULL,
  `fase1_rejected_reason` text DEFAULT NULL,
  `fase2_reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `fase2_reviewed_at` timestamp NULL DEFAULT NULL,
  `fase2_rejected_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bantuan_csr_details`
--

CREATE TABLE `bantuan_csr_details` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bantuan_csr_id` bigint(20) UNSIGNED NOT NULL,
  `rincian_kegiatan` text NOT NULL,
  `penerima_bantuan` varchar(255) NOT NULL,
  `jenis_bantuan` varchar(255) NOT NULL,
  `quality` varchar(255) NOT NULL,
  `nominal_bantuan` decimal(18,2) NOT NULL DEFAULT 0.00,
  `order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bantuan_csr_detail_photos`
--

CREATE TABLE `bantuan_csr_detail_photos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bantuan_csr_detail_id` bigint(20) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bantuan_csr_documents`
--

CREATE TABLE `bantuan_csr_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bantuan_csr_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` varchar(64) NOT NULL,
  `nama_dokumen` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bantuan_csr_photos`
--

CREATE TABLE `bantuan_csr_photos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bantuan_csr_id` bigint(20) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bantuan_csr_targets`
--

CREATE TABLE `bantuan_csr_targets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bantuan_csr_id` bigint(20) UNSIGNED NOT NULL,
  `target_text` text NOT NULL,
  `order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `bidang_prioritas`
--

CREATE TABLE `bidang_prioritas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_bidang` varchar(255) NOT NULL,
  `rencana_anggaran` decimal(15,2) DEFAULT NULL,
  `realisasi_anggaran` decimal(15,2) DEFAULT NULL,
  `penyerapan_persen` decimal(5,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `bidang_prioritas`
--

INSERT INTO `bidang_prioritas` (`id`, `nama_bidang`, `rencana_anggaran`, `realisasi_anggaran`, `penyerapan_persen`, `created_at`, `updated_at`) VALUES
(1, 'Bidang Pendidikan', NULL, NULL, 85.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(2, 'Bidang Pengembangan UMK', NULL, NULL, 52.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(3, 'Bidang Lingkungan', NULL, NULL, 31.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache`
--

CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `cache_locks`
--

CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `failed_jobs`
--

CREATE TABLE `failed_jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `jobs`
--

CREATE TABLE `jobs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) UNSIGNED NOT NULL,
  `reserved_at` int(10) UNSIGNED DEFAULT NULL,
  `available_at` int(10) UNSIGNED NOT NULL,
  `created_at` int(10) UNSIGNED NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `job_batches`
--

CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `migrations`
--

CREATE TABLE `migrations` (
  `id` int(10) UNSIGNED NOT NULL,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `migrations`
--

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '0001_01_01_000000_create_users_table', 1),
(2, '0001_01_01_000001_create_cache_table', 1),
(3, '0001_01_01_000002_create_jobs_table', 1),
(4, '2026_07_16_000000_add_admin_fields_to_users_table', 1),
(5, '2026_07_17_000001_add_profile_and_role_to_users_table', 1),
(6, '2026_07_17_000002_create_pillars_table', 1),
(7, '2026_07_17_000003_create_programs_table', 1),
(8, '2026_07_17_000004_create_program_documents_and_photos_tables', 1),
(9, '2026_07_17_000005_create_bantuan_csr_table', 1),
(10, '2026_07_17_000006_create_bantuan_csr_related_tables', 1),
(11, '2026_07_17_000007_create_notifications_table', 1),
(12, '2026_07_17_000008_create_status_logs_table', 1),
(13, '2026_07_20_000001_add_captions_to_photo_tables', 1),
(14, '2026_07_20_000001_add_is_active_to_users_table', 1),
(15, '2026_07_23_000001_create_wilayah_operasional_and_add_to_programs', 1),
(16, '2026_07_24_000001_detach_wilayah_from_programs_and_add_realisasi_anggaran', 1),
(17, '2026_07_25_000001_add_two_phase_approval_to_programs', 1),
(18, '2026_07_25_000002_rename_program_proposal_document_type', 1),
(19, '2026_07_25_000003_normalize_program_document_names_and_notifications', 1),
(20, '2026_07_26_000001_remove_phase_one_wording_from_stored_records', 1),
(21, '2026_07_26_000002_create_program_eksternal_table', 1),
(22, '2026_07_27_010000_refactor_program_eksternal_to_three_stages', 1),
(23, '2026_07_27_020000_add_jenis_kerjasama_to_programs_table', 1),
(24, '2026_07_29_000001_add_two_phase_workflow_to_bantuan_csr', 1),
(25, '2026_07_29_000002_add_pillar_and_document_codes_to_bantuan_csr', 1),
(26, '2026_07_29_000003_create_bantuan_csr_photos_table', 1),
(27, '2026_07_31_000001_create_teras_tjsl_tables', 1),
(28, '2026_08_02_000001_create_bidang_prioritas_table', 1),
(29, '2026_08_04_000001_add_dashboard_budgets_to_pillars_table', 1),
(30, '2026_08_04_000002_create_tpb_dashboard_table', 1),
(31, '2026_08_04_000003_backfill_pillar_dashboard_cache', 1),
(32, '2026_08_12_000001_create_program_tujuan_table', 1),
(33, '2026_08_21_000001_expand_users_role_for_pumk_admin', 1),
(34, '2026_08_23_000001_create_pumk_reference_and_import_tables', 1),
(35, '2026_08_23_000002_create_pumk_domain_tables', 1),
(36, '2026_08_24_120001_add_is_active_to_pumk_pinjaman_table', 1),
(37, '2026_08_30_000001_add_reschedule_collateral_and_files_to_pumk_pinjaman', 1),
(38, '2026_09_06_000001_add_receipt_and_source_baseline_to_pumk', 1),
(39, '2026_09_13_000001_create_monitoring_pumk_tables', 1),
(40, '2026_09_15_000001_create_pumk_bri_snapshot_tables', 1),
(41, '2026_09_16_000001_refine_pumk_bri_identity_and_snapshot_history', 1),
(42, '2026_09_16_000002_add_year_to_pumk_bri_ringkasan', 1),
(43, '2026_09_17_000001_finalize_pumk_bri_business_rules', 1),
(44, '2026_09_18_000001_add_reschedule_ke4_to_pumk_pinjaman', 1),
(45, '2026_09_20_000001_require_privileged_users_to_change_password', 1),
(46, '2026_09_20_000002_add_pumk_loan_completion_and_activity_log', 1),
(47, '2026_09_20_000003_add_pumk_history_coverage_and_loan_documents', 1),
(48, '2026_09_20_000004_remove_pumk_history_completion_status', 1),
(49, '2026_09_20_000005_add_payment_proof_to_pumk_angsuran', 1),
(50, '2026_09_21_000001_allow_pumk_bri_year_before_rka', 1),
(51, '2026_09_27_000001_create_pumk_internal_monitoring_positions', 1),
(52, '2026_09_28_000001_add_pumk_settlement_metadata', 1),
(53, '2026_09_28_000002_create_pumk_classification_history', 1),
(54, '2026_09_29_000001_create_pumk_loan_closures', 1),
(55, '2026_10_13_000001_create_news_items_table', 1),
(56, '2026_10_13_000002_add_manual_location_to_pumk_mitra', 1),
(57, '2026_11_17_000001_add_program_submission_workflow', 1),
(58, '2026_11_23_000001_add_program_proposal_details', 1),
(59, '2026_11_23_000002_add_program_verification_and_reporting_fields', 1),
(60, '2026_11_25_000001_add_umkm_binaan_profile_fields', 1),
(61, '2026_11_26_000001_add_service_details_to_program_verification_vendors', 1),
(62, '2026_11_26_000002_add_category_to_pumk_mitra', 1),
(63, '2026_11_26_000003_create_pumk_bri_periods_and_realizations', 1),
(64, '2026_11_26_000004_expand_news_items_for_home_showcase', 1),
(65, '2026_11_26_000005_create_umkm_monitorings_table', 1),
(66, '2026_11_27_000001_create_pumk_bri_annual_fund_summaries', 1),
(67, '2026_11_28_000001_add_bri_monthly_report_fields_to_snapshots', 1),
(68, '2026_11_29_000001_merge_pumk_admin_role_and_extend_external_proposals', 1),
(69, '2026_12_07_000001_add_program_actual_assistance_tracking', 2),
(70, '2026_12_07_000002_add_evaluation_workflow_and_analytics', 2),
(71, '2026_12_07_000003_add_used_goods_value_to_programs', 3),
(72, '2026_12_07_000004_add_tpb_dashboard_id_to_programs', 3),
(73, '2026_12_07_000005_add_historical_import_fields_to_programs', 3),
(74, '2026_12_08_000001_add_monthly_period_to_tpb_rka_budgets', 4);

-- --------------------------------------------------------

--
-- Struktur dari tabel `news_items`
--

CREATE TABLE `news_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `source` varchar(255) NOT NULL,
  `published_date` varchar(100) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'published',
  `image_path` varchar(255) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifications`
--

CREATE TABLE `notifications` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `user_id` bigint(20) UNSIGNED NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `related_type` varchar(32) NOT NULL,
  `related_id` bigint(20) UNSIGNED NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `password_reset_tokens`
--

CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pillars`
--

CREATE TABLE `pillars` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `color_hex` varchar(7) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `dashboard_rencana_anggaran` decimal(15,2) NOT NULL DEFAULT 0.00,
  `dashboard_realisasi_anggaran` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pillars`
--

INSERT INTO `pillars` (`id`, `name`, `color_hex`, `slug`, `dashboard_rencana_anggaran`, `dashboard_realisasi_anggaran`, `created_at`, `updated_at`) VALUES
(1, 'Sosial', '#2563eb', 'sosial', 0.00, 0.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(2, 'Ekonomi', '#f59e0b', 'ekonomi', 0.00, 0.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(3, 'Lingkungan', '#16a34a', 'lingkungan', 0.00, 0.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(4, 'Hukum & Tata Kelola', '#dc2626', 'hukum-tata-kelola', 0.00, 0.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `programs`
--

CREATE TABLE `programs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `slug` varchar(255) NOT NULL,
  `pillar_id` bigint(20) UNSIGNED NOT NULL,
  `kategori_program` varchar(255) DEFAULT NULL,
  `jenis_kerjasama` enum('pks','non_pks') DEFAULT NULL,
  `tipe_kerjasama` varchar(16) DEFAULT NULL,
  `jenis_pengajuan` varchar(32) DEFAULT NULL,
  `nama_mitra` varchar(255) DEFAULT NULL,
  `nama_program` varchar(255) NOT NULL,
  `deskripsi_program` text NOT NULL,
  `sasaran_program` text NOT NULL,
  `lokasi_program` text NOT NULL,
  `mitra_program` text NOT NULL,
  `rencana_anggaran` decimal(18,2) DEFAULT NULL,
  `realisasi_anggaran` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tujuan_program` text DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'draft',
  `is_archived` tinyint(1) NOT NULL DEFAULT 0,
  `rejected_reason` text DEFAULT NULL,
  `catatan_terakhir` text DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `fase1_reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `fase1_reviewed_at` timestamp NULL DEFAULT NULL,
  `fase1_rejected_reason` text DEFAULT NULL,
  `fase2_reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `fase2_reviewed_at` timestamp NULL DEFAULT NULL,
  `fase2_rejected_reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `no_surat` varchar(255) DEFAULT NULL,
  `tanggal_surat` date DEFAULT NULL,
  `tanggal_program` date DEFAULT NULL,
  `jenis_bantuan` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`jenis_bantuan`)),
  `nominal_uang_tunai` bigint(20) UNSIGNED DEFAULT NULL,
  `detail_jasa` text DEFAULT NULL,
  `pic_nama` varchar(255) DEFAULT NULL,
  `pic_telepon` varchar(255) DEFAULT NULL,
  `pilar_verifikasi` varchar(255) DEFAULT NULL,
  `kesesuaian_rka` varchar(255) DEFAULT NULL,
  `no_tpb` varchar(255) DEFAULT NULL,
  `tpb_dashboard_id` bigint(20) UNSIGNED DEFAULT NULL,
  `jenis_program_tpb` varchar(255) DEFAULT NULL,
  `sisa_anggaran` decimal(18,2) DEFAULT NULL,
  `kebutuhan_program` text DEFAULT NULL,
  `tanggal_pelaksanaan` date DEFAULT NULL,
  `keterangan_verifikasi` text DEFAULT NULL,
  `jenis_bantuan_verifikasi` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`jenis_bantuan_verifikasi`)),
  `sumber_pencairan` varchar(255) DEFAULT NULL,
  `sumber_pencairan_lainnya` varchar(255) DEFAULT NULL,
  `nama_pemilik_rekening` varchar(255) DEFAULT NULL,
  `nomor_rekening` varchar(255) DEFAULT NULL,
  `nama_bank` varchar(255) DEFAULT NULL,
  `jalur_pengadaan_barang` varchar(255) DEFAULT NULL,
  `sub_jalur_pengadaan` varchar(255) DEFAULT NULL,
  `sumber_barang` varchar(255) DEFAULT NULL,
  `deskripsi_barang` text DEFAULT NULL,
  `kategori_jasa` varchar(255) DEFAULT NULL,
  `keterangan_jasa_verifikasi` text DEFAULT NULL,
  `jalur_pengajuan` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`jalur_pengajuan`)),
  `status_operasional` varchar(255) DEFAULT NULL,
  `catatan_operasional` text DEFAULT NULL,
  `nama_program_laporan` varchar(255) DEFAULT NULL,
  `nilai_program_realisasi` decimal(18,2) DEFAULT NULL,
  `no_dokumen_laporan` varchar(255) DEFAULT NULL,
  `nama_dokumen_laporan` varchar(255) DEFAULT NULL,
  `realisasi_bantuan_uang_tunai` decimal(18,2) DEFAULT NULL,
  `is_program_prioritas` tinyint(1) NOT NULL DEFAULT 0,
  `nilai_uang_barang_bekas` decimal(18,2) DEFAULT NULL,
  `nilai_valuasi_program` decimal(18,2) DEFAULT NULL,
  `is_historical_import` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_actual_assistance_items`
--

CREATE TABLE `program_actual_assistance_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `tipe` enum('barang','jasa') NOT NULL,
  `nama_item` varchar(255) NOT NULL,
  `jumlah` varchar(255) DEFAULT NULL,
  `nominal` decimal(18,2) NOT NULL DEFAULT 0.00,
  `tanggal_keluar` date DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_assistance_items`
--

CREATE TABLE `program_assistance_items` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `tipe` enum('barang','jasa') NOT NULL,
  `nama_item` varchar(255) NOT NULL,
  `jumlah` varchar(255) DEFAULT NULL,
  `keterangan` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `nomor_kontrak` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_documents`
--

CREATE TABLE `program_documents` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `document_type` varchar(64) NOT NULL,
  `kategori_tahap` varchar(32) NOT NULL DEFAULT 'proposal',
  `nama_dokumen` varchar(255) NOT NULL,
  `nama_file_asli` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) NOT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_eksternal`
--

CREATE TABLE `program_eksternal` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'draft',
  `no_reg` varchar(255) DEFAULT NULL,
  `tanggal_diterima` date DEFAULT NULL,
  `asal_proposal` varchar(255) DEFAULT NULL,
  `kategori_instansi` varchar(255) DEFAULT NULL,
  `no_surat_pengantar` varchar(255) DEFAULT NULL,
  `perihal` text DEFAULT NULL,
  `kebutuhan` text DEFAULT NULL,
  `jenis_bantuan_diminta` enum('tunai','barang_jasa') DEFAULT NULL,
  `total_kebutuhan_dana` decimal(15,2) DEFAULT NULL,
  `sifat_pengajuan` enum('urgent','biasa') DEFAULT NULL,
  `deadline_kebutuhan` date DEFAULT NULL,
  `contact_person` varchar(255) DEFAULT NULL,
  `nama_bank` varchar(255) DEFAULT NULL,
  `no_rekening` varchar(255) DEFAULT NULL,
  `kesesuaian_program_rka` enum('ada','tidak_ada') DEFAULT NULL,
  `pillar_id` bigint(20) UNSIGNED DEFAULT NULL,
  `tpb` varchar(255) DEFAULT NULL,
  `program` varchar(255) DEFAULT NULL,
  `keterangan` text DEFAULT NULL,
  `anggaran_program_tjsl` decimal(15,2) DEFAULT NULL,
  `dana_sudah_digunakan` decimal(15,2) DEFAULT NULL,
  `sisa_anggaran` decimal(15,2) DEFAULT NULL,
  `uraian_tindak_lanjut` text DEFAULT NULL,
  `survey_diperlukan` enum('iya','tidak') DEFAULT NULL,
  `deadline_tindak_lanjut` date DEFAULT NULL,
  `tahap2_reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `tahap2_reviewed_at` timestamp NULL DEFAULT NULL,
  `tahap2_tolak_reason` text DEFAULT NULL,
  `tahap3_reviewed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `tahap3_reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deskripsi_kegiatan` text DEFAULT NULL,
  `no_wa_pic` varchar(30) DEFAULT NULL,
  `proposal_file_path` varchar(255) DEFAULT NULL,
  `proposal_file_name` varchar(255) DEFAULT NULL,
  `alasan_penolakan` text DEFAULT NULL,
  `program_id` bigint(20) UNSIGNED DEFAULT NULL,
  `jenis_bantuan` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`jenis_bantuan`)),
  `nominal_uang_tunai` decimal(18,2) DEFAULT NULL,
  `nama_penerima` varchar(255) DEFAULT NULL,
  `nama_bank_penerima` varchar(255) DEFAULT NULL,
  `nomor_rekening_penerima` varchar(255) DEFAULT NULL,
  `rincian_bantuan` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`rincian_bantuan`)),
  `survei_file_path` varchar(500) DEFAULT NULL,
  `survei_file_name` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_logs`
--

CREATE TABLE `program_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(255) DEFAULT NULL,
  `to_status` varchar(255) NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `catatan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_photos`
--

CREATE TABLE `program_photos` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `is_cover` tinyint(1) NOT NULL DEFAULT 0,
  `order` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_pillar_histories`
--

CREATE TABLE `program_pillar_histories` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `from_pillar_id` bigint(20) UNSIGNED DEFAULT NULL,
  `to_pillar_id` bigint(20) UNSIGNED NOT NULL,
  `changed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reason` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_tpb_allocations`
--

CREATE TABLE `program_tpb_allocations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `tpb_dashboard_id` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `rencana_anggaran` decimal(18,2) NOT NULL DEFAULT 0.00,
  `realisasi_anggaran` decimal(18,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_tujuan`
--

CREATE TABLE `program_tujuan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `foto_path` varchar(255) DEFAULT NULL,
  `deskripsi` text NOT NULL,
  `urutan` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `program_verification_vendors`
--

CREATE TABLE `program_verification_vendors` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `program_id` bigint(20) UNSIGNED NOT NULL,
  `tipe` varchar(255) NOT NULL DEFAULT 'barang',
  `nama_vendor` varchar(255) NOT NULL,
  `rincian_barang` varchar(255) NOT NULL,
  `rincian_jasa` varchar(255) DEFAULT NULL,
  `harga` decimal(18,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_activity_logs`
--

CREATE TABLE `pumk_activity_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `actor_user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `actor_role` varchar(32) DEFAULT NULL,
  `action` varchar(64) NOT NULL,
  `module` varchar(32) NOT NULL,
  `entity_type` varchar(64) DEFAULT NULL,
  `entity_id` bigint(20) UNSIGNED DEFAULT NULL,
  `description_safe` varchar(500) NOT NULL,
  `metadata_safe` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`metadata_safe`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_angsuran`
--

CREATE TABLE `pumk_angsuran` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pinjaman_id` bigint(20) UNSIGNED NOT NULL,
  `periode` date NOT NULL,
  `nomor_bukti` varchar(255) DEFAULT NULL,
  `bukti_pembayaran_path` varchar(500) DEFAULT NULL,
  `bukti_pembayaran_nama_asli` varchar(255) DEFAULT NULL,
  `bukti_pembayaran_mime` varchar(100) DEFAULT NULL,
  `bukti_pembayaran_size` bigint(20) UNSIGNED DEFAULT NULL,
  `bukti_pembayaran_uploaded_at` timestamp NULL DEFAULT NULL,
  `pokok` decimal(18,2) NOT NULL DEFAULT 0.00,
  `bunga` decimal(18,2) NOT NULL DEFAULT 0.00,
  `denda` decimal(18,2) NOT NULL DEFAULT 0.00,
  `total` decimal(18,2) NOT NULL DEFAULT 0.00,
  `batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_annual_fund_summaries`
--

CREATE TABLE `pumk_bri_annual_fund_summaries` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `total_dana_ditransfer` decimal(20,0) NOT NULL DEFAULT 0,
  `angsuran_pokok` decimal(20,0) NOT NULL DEFAULT 0,
  `jasmin` decimal(20,0) NOT NULL DEFAULT 0,
  `penyaluran` decimal(20,0) NOT NULL DEFAULT 0,
  `os` decimal(20,0) NOT NULL DEFAULT 0,
  `sisa_dana_akhir` decimal(22,0) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_fasilitas`
--

CREATE TABLE `pumk_bri_fasilitas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `reference_key` char(36) NOT NULL,
  `pinjaman` decimal(18,2) DEFAULT NULL,
  `tenor_raw` varchar(255) DEFAULT NULL,
  `sektor_usaha` varchar(255) DEFAULT NULL,
  `tanggal_pencairan` date DEFAULT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'aktif',
  `first_seen_period` date DEFAULT NULL,
  `last_seen_period` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_identity_reviews`
--

CREATE TABLE `pumk_bri_identity_reviews` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `bulan` tinyint(3) UNSIGNED NOT NULL,
  `source_sheet` varchar(255) NOT NULL,
  `source_row` int(10) UNSIGNED NOT NULL,
  `source_profile` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`source_profile`)),
  `source_fingerprint` char(64) NOT NULL,
  `candidate_fasilitas_ids` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`candidate_fasilitas_ids`)),
  `reason` varchar(255) NOT NULL,
  `status` varchar(255) NOT NULL DEFAULT 'pending',
  `resolution_action` varchar(255) DEFAULT NULL,
  `resolved_fasilitas_id` bigint(20) UNSIGNED DEFAULT NULL,
  `resolved_mitra_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_kualitas`
--

CREATE TABLE `pumk_bri_kualitas` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `kategori` varchar(255) NOT NULL,
  `nilai` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_mitra`
--

CREATE TABLE `pumk_bri_mitra` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_mitra` varchar(255) NOT NULL,
  `alamat` text DEFAULT NULL,
  `wilayah` varchar(255) DEFAULT NULL,
  `sektor_usaha` varchar(255) DEFAULT NULL,
  `pinjaman` decimal(18,2) DEFAULT NULL,
  `tenor_raw` varchar(255) DEFAULT NULL,
  `tanggal_pencairan` date DEFAULT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `source_key` char(64) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_penyaluran_bulanan`
--

CREATE TABLE `pumk_bri_penyaluran_bulanan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `bulan` tinyint(3) UNSIGNED NOT NULL,
  `nominal_penyaluran` decimal(18,2) NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_periods`
--

CREATE TABLE `pumk_bri_periods` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `periode_tahun` smallint(5) UNSIGNED NOT NULL,
  `anggaran_rka` decimal(20,0) NOT NULL DEFAULT 0,
  `keterangan` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_realizations`
--

CREATE TABLE `pumk_bri_realizations` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pumk_bri_period_id` bigint(20) UNSIGNED NOT NULL,
  `uraian` text NOT NULL,
  `waktu` date NOT NULL,
  `pic` varchar(255) NOT NULL,
  `nominal` decimal(20,0) NOT NULL,
  `dokumen_path` varchar(500) DEFAULT NULL,
  `dokumen_nama` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_ringkasan`
--

CREATE TABLE `pumk_bri_ringkasan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED DEFAULT NULL,
  `rka_tahun_ini` decimal(18,2) NOT NULL DEFAULT 0.00,
  `realisasi_sd_desember` decimal(18,2) NOT NULL DEFAULT 0.00,
  `progres_kolaborasi_persen` decimal(5,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_rka_tahunan`
--

CREATE TABLE `pumk_bri_rka_tahunan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `nominal_rka` decimal(18,2) DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `updated_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_saldo_bulanan`
--

CREATE TABLE `pumk_bri_saldo_bulanan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `sektor_atau_kategori` varchar(255) NOT NULL,
  `tipe` varchar(24) NOT NULL,
  `bulan` tinyint(3) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `nilai` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_sektor`
--

CREATE TABLE `pumk_bri_sektor` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_sektor` varchar(255) NOT NULL,
  `nilai_portofolio` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_bri_snapshot_bulanan`
--

CREATE TABLE `pumk_bri_snapshot_bulanan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `fasilitas_id` bigint(20) UNSIGNED DEFAULT NULL,
  `bulan` tinyint(3) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `saldo_piutang` decimal(18,2) NOT NULL DEFAULT 0.00,
  `kolektibilitas_kode` varchar(2) DEFAULT NULL,
  `kolektibilitas_label` varchar(32) DEFAULT NULL,
  `source_sheet` varchar(255) NOT NULL,
  `source_row` int(10) UNSIGNED NOT NULL,
  `no_urut_sumber` int(10) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `nama_mitra_sumber` varchar(255) DEFAULT NULL,
  `alamat_sumber` text DEFAULT NULL,
  `wilayah_sumber` varchar(255) DEFAULT NULL,
  `sektor_usaha_sumber` varchar(255) DEFAULT NULL,
  `pinjaman_sumber` decimal(18,2) DEFAULT NULL,
  `tenor_sumber` varchar(255) DEFAULT NULL,
  `tanggal_pencairan_sumber` date DEFAULT NULL,
  `tanggal_jatuh_tempo_sumber` date DEFAULT NULL,
  `profil_sumber_terverifikasi` tinyint(1) NOT NULL DEFAULT 0,
  `source_payload` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`source_payload`)),
  `kode_unit` varchar(255) DEFAULT NULL,
  `bri_unit` varchar(255) DEFAULT NULL,
  `nama_mitra_binaan` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `provinsi` varchar(255) DEFAULT NULL,
  `kabupaten_kota` varchar(255) DEFAULT NULL,
  `sektor_ekonomi_bumn` varchar(255) DEFAULT NULL,
  `jangka_waktu` varchar(255) DEFAULT NULL,
  `tanggal_realisasi` date DEFAULT NULL,
  `tanggal_jatuh_tempo` date DEFAULT NULL,
  `jumlah_realisasi` decimal(18,2) DEFAULT NULL,
  `outstanding` decimal(18,2) DEFAULT NULL,
  `kolektibilitas_bumn` varchar(255) DEFAULT NULL,
  `tanggal_lunas` date DEFAULT NULL,
  `jenis_usaha` varchar(255) DEFAULT NULL,
  `accrued_interest` decimal(18,2) DEFAULT NULL,
  `angsuran_bunga_diterima_giro` decimal(18,2) DEFAULT NULL,
  `jumlah_reschedule` tinyint(3) UNSIGNED NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_classification_history`
--

CREATE TABLE `pumk_classification_history` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED DEFAULT NULL,
  `pinjaman_id` bigint(20) UNSIGNED DEFAULT NULL,
  `attribute` varchar(32) NOT NULL,
  `value` varchar(255) DEFAULT NULL,
  `effective_from` date NOT NULL,
  `recorded_at` datetime NOT NULL,
  `source_kind` varchar(32) NOT NULL,
  `source_ref` varchar(255) DEFAULT NULL,
  `recorded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `fingerprint` char(64) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_import_batches`
--

CREATE TABLE `pumk_import_batches` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_file` varchar(255) NOT NULL,
  `file_hash` char(64) NOT NULL,
  `tanggal_acuan` date DEFAULT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'pending',
  `total_baris` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `berhasil` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `gagal` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `imported_by` bigint(20) UNSIGNED DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `completed_at` timestamp NULL DEFAULT NULL,
  `error_summary` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_import_rows`
--

CREATE TABLE `pumk_import_rows` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `batch_id` bigint(20) UNSIGNED NOT NULL,
  `source_row_number` int(10) UNSIGNED NOT NULL,
  `row_hash` char(64) NOT NULL,
  `status` varchar(32) NOT NULL DEFAULT 'pending',
  `error_message` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_loan_closures`
--

CREATE TABLE `pumk_loan_closures` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pinjaman_id` bigint(20) UNSIGNED NOT NULL,
  `closed_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `closed_by` bigint(20) UNSIGNED DEFAULT NULL,
  `settlement_snapshot` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`settlement_snapshot`)),
  `reopened_at` timestamp NULL DEFAULT NULL,
  `reopened_by` bigint(20) UNSIGNED DEFAULT NULL,
  `reopen_note` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_mitra`
--

CREATE TABLE `pumk_mitra` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_mitra` varchar(255) NOT NULL,
  `jenis_usaha` varchar(255) DEFAULT NULL,
  `sektor_usaha_id` bigint(20) UNSIGNED DEFAULT NULL,
  `sektor_sumber` varchar(255) DEFAULT NULL,
  `wilayah_id` bigint(20) UNSIGNED DEFAULT NULL,
  `wilayah_sumber` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `nama_pemilik` varchar(255) DEFAULT NULL,
  `no_ktp_encrypted` text DEFAULT NULL,
  `no_ktp_hash` char(64) DEFAULT NULL,
  `no_telepon_encrypted` text DEFAULT NULL,
  `no_rekening_encrypted` text DEFAULT NULL,
  `source_key` char(64) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `kabupaten_kota` varchar(255) DEFAULT NULL,
  `provinsi` varchar(255) DEFAULT NULL,
  `pasfoto` varchar(500) DEFAULT NULL,
  `nik` text DEFAULT NULL,
  `jenis_kelamin` varchar(20) DEFAULT NULL,
  `tempat_lahir` varchar(150) DEFAULT NULL,
  `tanggal_lahir` date DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `alamat_ktp_provinsi` varchar(255) DEFAULT NULL,
  `alamat_ktp_kabupaten_kota` varchar(255) DEFAULT NULL,
  `alamat_ktp_kecamatan` varchar(255) DEFAULT NULL,
  `alamat_ktp_desa` varchar(255) DEFAULT NULL,
  `alamat_ktp_rt` varchar(10) DEFAULT NULL,
  `alamat_ktp_rw` varchar(10) DEFAULT NULL,
  `alamat_ktp_lengkap` text DEFAULT NULL,
  `alamat_ktp_share_lok` varchar(2048) DEFAULT NULL,
  `alamat_domisili_provinsi` varchar(255) DEFAULT NULL,
  `alamat_domisili_kabupaten_kota` varchar(255) DEFAULT NULL,
  `alamat_domisili_kecamatan` varchar(255) DEFAULT NULL,
  `alamat_domisili_desa` varchar(255) DEFAULT NULL,
  `alamat_domisili_rt` varchar(10) DEFAULT NULL,
  `alamat_domisili_rw` varchar(10) DEFAULT NULL,
  `alamat_domisili_lengkap` text DEFAULT NULL,
  `alamat_domisili_share_lok` varchar(2048) DEFAULT NULL,
  `alamat_usaha_provinsi` varchar(255) DEFAULT NULL,
  `alamat_usaha_kabupaten_kota` varchar(255) DEFAULT NULL,
  `alamat_usaha_kecamatan` varchar(255) DEFAULT NULL,
  `alamat_usaha_desa` varchar(255) DEFAULT NULL,
  `alamat_usaha_rt` varchar(10) DEFAULT NULL,
  `alamat_usaha_rw` varchar(10) DEFAULT NULL,
  `alamat_usaha_lengkap` text DEFAULT NULL,
  `alamat_usaha_share_lok` varchar(2048) DEFAULT NULL,
  `alamat_domisili_sama_ktp` tinyint(1) DEFAULT 1,
  `alamat_usaha_sama_ktp` tinyint(1) DEFAULT 1,
  `kategori_binaan` varchar(16) NOT NULL DEFAULT 'reguler'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_mitra_dokumen`
--

CREATE TABLE `pumk_mitra_dokumen` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `nama_file_asli` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` bigint(20) UNSIGNED NOT NULL,
  `uploaded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_monitoring_positions`
--

CREATE TABLE `pumk_monitoring_positions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `report_id` bigint(20) UNSIGNED NOT NULL,
  `pinjaman_id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `saldo_pokok` decimal(18,2) NOT NULL,
  `saldo_bunga` decimal(18,2) NOT NULL,
  `sektor` varchar(255) DEFAULT NULL,
  `wilayah` varchar(255) DEFAULT NULL,
  `kolektibilitas` varchar(32) DEFAULT NULL,
  `classification_limited` tinyint(1) NOT NULL DEFAULT 0,
  `source_kind` varchar(32) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_monitoring_reports`
--

CREATE TABLE `pumk_monitoring_reports` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `as_of_date` date NOT NULL,
  `source_updated_at` datetime DEFAULT NULL,
  `source_hash` char(64) NOT NULL,
  `revision` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `known_loans` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `unknown_loans` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `needs_reconcile` tinyint(1) NOT NULL DEFAULT 0,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_pinjaman`
--

CREATE TABLE `pumk_pinjaman` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `no_urut_sumber` int(10) UNSIGNED DEFAULT NULL,
  `spj_awal` varchar(255) DEFAULT NULL,
  `reschedule_ke1` varchar(255) DEFAULT NULL,
  `reschedule_ke2` varchar(255) DEFAULT NULL,
  `reschedule_ke3` varchar(255) DEFAULT NULL,
  `reschedule_ke4` varchar(255) DEFAULT NULL,
  `jenis_jaminan` text DEFAULT NULL,
  `jaminan_no_pol` varchar(255) DEFAULT NULL,
  `jaminan_no_bpkb` varchar(255) DEFAULT NULL,
  `jaminan_merk` varchar(255) DEFAULT NULL,
  `jaminan_type` varchar(255) DEFAULT NULL,
  `jaminan_tahun_kendaraan` varchar(255) DEFAULT NULL,
  `jaminan_no_sertifikat` varchar(255) DEFAULT NULL,
  `jaminan_luas` varchar(255) DEFAULT NULL,
  `jaminan_atas_nama` varchar(255) DEFAULT NULL,
  `jaminan_alamat` text DEFAULT NULL,
  `berkas_spj_path` varchar(255) DEFAULT NULL,
  `berkas_jaminan_path` varchar(255) DEFAULT NULL,
  `tanggal_pencairan` date DEFAULT NULL,
  `tahun_pencairan` smallint(5) UNSIGNED DEFAULT NULL,
  `mulai_angsuran` date DEFAULT NULL,
  `selesai_angsuran` date DEFAULT NULL,
  `pinjaman_pokok` decimal(18,2) DEFAULT NULL,
  `persen_bunga` decimal(8,4) DEFAULT NULL,
  `pinjaman_bunga` decimal(18,2) DEFAULT NULL,
  `total_pinjaman` decimal(18,2) DEFAULT NULL,
  `nilai_angsuran_bulanan` decimal(18,2) DEFAULT NULL,
  `bulan_tunggakan` int(11) DEFAULT NULL,
  `nilai_tunggakan` decimal(18,2) DEFAULT NULL,
  `kolektibilitas` varchar(32) DEFAULT NULL,
  `sisa_pokok` decimal(18,2) DEFAULT NULL,
  `sisa_bunga` decimal(18,2) DEFAULT NULL,
  `total_sisa` decimal(18,2) DEFAULT NULL,
  `source_key` char(64) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `status` varchar(20) NOT NULL DEFAULT 'aktif',
  `lunas_at` timestamp NULL DEFAULT NULL,
  `lunas_by` bigint(20) UNSIGNED DEFAULT NULL,
  `lunas_note` text DEFAULT NULL,
  `lunas_reason` varchar(32) DEFAULT NULL,
  `lunas_saldo_pokok` decimal(18,2) DEFAULT NULL,
  `lunas_saldo_bunga` decimal(18,2) DEFAULT NULL,
  `lunas_total_saldo` decimal(18,2) DEFAULT NULL,
  `lunas_tolerance_applied` decimal(18,2) DEFAULT NULL,
  `source_updated_at` timestamp NULL DEFAULT NULL,
  `calculated_at` timestamp NULL DEFAULT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `baseline_sumber` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`baseline_sumber`)),
  `denda` decimal(18,2) DEFAULT NULL,
  `status_pinjaman` varchar(32) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_pinjaman_dokumen`
--

CREATE TABLE `pumk_pinjaman_dokumen` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pinjaman_id` bigint(20) UNSIGNED NOT NULL,
  `jenis_dokumen` varchar(32) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `nama_file_asli` varchar(255) NOT NULL,
  `mime_type` varchar(100) NOT NULL,
  `file_size` bigint(20) UNSIGNED NOT NULL,
  `uploaded_by` bigint(20) UNSIGNED DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_reschedule_versions`
--

CREATE TABLE `pumk_reschedule_versions` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pinjaman_id` bigint(20) UNSIGNED NOT NULL,
  `version` tinyint(3) UNSIGNED NOT NULL,
  `nomor_spg` varchar(255) DEFAULT NULL,
  `surat_path` varchar(500) NOT NULL,
  `surat_nama_asli` varchar(255) NOT NULL,
  `surat_mime` varchar(100) NOT NULL,
  `surat_size` bigint(20) UNSIGNED NOT NULL,
  `tanggal_efektif` date NOT NULL,
  `mulai_angsuran` date NOT NULL,
  `selesai_angsuran` date NOT NULL,
  `nilai_angsuran_bulanan` decimal(18,2) NOT NULL,
  `created_by` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_saldo_awal`
--

CREATE TABLE `pumk_saldo_awal` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `pinjaman_id` bigint(20) UNSIGNED NOT NULL,
  `cutoff_date` date NOT NULL,
  `pokok_masuk` decimal(18,2) DEFAULT NULL,
  `bunga_masuk` decimal(18,2) DEFAULT NULL,
  `denda` decimal(18,2) DEFAULT NULL,
  `batch_id` bigint(20) UNSIGNED DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_sektor_usaha`
--

CREATE TABLE `pumk_sektor_usaha` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pumk_sektor_usaha`
--

INSERT INTO `pumk_sektor_usaha` (`id`, `nama`, `slug`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Industri - Makanan Minuman', 'industri-makanan-minuman', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(2, 'Industri - Meubel', 'industri-meubel', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(3, 'Industri - Bengkel / Pertukangan', 'industri-bengkel-pertukangan', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(4, 'Industri - Pengolahan', 'industri-pengolahan', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(5, 'Peternakan', 'peternakan', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(6, 'Industri - Kreatif', 'industri-kreatif', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(7, 'Perdagangan', 'perdagangan', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(8, 'Industri - Konveksi', 'industri-konveksi', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(9, 'Jasa', 'jasa', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(10, 'Lainnya', 'lainnya', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02'),
(11, 'Pertanian', 'pertanian', 1, '2026-11-23 08:14:02', '2026-11-23 08:14:02');

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_snapshot_bulanan`
--

CREATE TABLE `pumk_snapshot_bulanan` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `bulan` tinyint(3) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `kategori` varchar(255) NOT NULL,
  `tipe` varchar(24) NOT NULL,
  `nilai` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `pumk_wilayah`
--

CREATE TABLE `pumk_wilayah` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `pumk_wilayah`
--

INSERT INTO `pumk_wilayah` (`id`, `nama`, `slug`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Kota Madiun', 'kota-madiun', 1, '2026-11-25 03:00:17', '2026-11-25 03:00:17'),
(2, 'Kab. Madiun', 'kab-madiun', 1, '2026-11-25 03:00:17', '2026-11-25 03:00:17'),
(3, 'Kab. Magetan', 'kab-magetan', 1, '2026-11-25 03:00:17', '2026-11-25 03:00:17'),
(4, 'Kab. Ngawi', 'kab-ngawi', 1, '2026-11-25 03:00:18', '2026-11-25 03:00:18'),
(5, 'Kab. Ponorogo', 'kab-ponorogo', 1, '2026-11-25 03:00:18', '2026-11-25 03:00:18'),
(6, 'Kota Surabaya', 'kota-surabaya', 1, '2026-11-25 03:00:18', '2026-11-25 03:00:18');

-- --------------------------------------------------------

--
-- Struktur dari tabel `sessions`
--

CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) UNSIGNED DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `status_logs`
--

CREATE TABLE `status_logs` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `related_type` varchar(32) NOT NULL,
  `related_id` bigint(20) UNSIGNED NOT NULL,
  `from_status` varchar(255) DEFAULT NULL,
  `to_status` varchar(255) NOT NULL,
  `changed_by` bigint(20) UNSIGNED NOT NULL,
  `note` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `teras_paket`
--

CREATE TABLE `teras_paket` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_paket` varchar(255) NOT NULL,
  `foto_path` varchar(255) DEFAULT NULL,
  `harga` decimal(15,2) NOT NULL,
  `tipe_harga` enum('tetap','maksimal') NOT NULL DEFAULT 'tetap',
  `isi_paket` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`isi_paket`)),
  `catatan_khusus` text DEFAULT NULL,
  `urutan` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `teras_produk`
--

CREATE TABLE `teras_produk` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama_produk` varchar(255) NOT NULL,
  `nama_umkm` varchar(255) NOT NULL,
  `foto_path` varchar(255) DEFAULT NULL,
  `deskripsi` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) UNSIGNED NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `tpb_dashboard`
--

CREATE TABLE `tpb_dashboard` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nomor_tpb` varchar(255) NOT NULL,
  `nama_tpb` varchar(255) DEFAULT NULL,
  `rencana_anggaran` decimal(15,2) DEFAULT NULL,
  `realisasi_anggaran` decimal(15,2) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `tpb_dashboard`
--

INSERT INTO `tpb_dashboard` (`id`, `nomor_tpb`, `nama_tpb`, `rencana_anggaran`, `realisasi_anggaran`, `created_at`, `updated_at`) VALUES
(1, 'TPB 1', NULL, 28.00, 19.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(2, 'TPB 2', NULL, 75.00, 52.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(3, 'TPB 3', NULL, 95.00, 63.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(4, 'TPB 4', NULL, 18.00, 11.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(5, 'TPB 5', NULL, 42.00, 28.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(6, 'TPB 6', NULL, 58.00, 39.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(7, 'TPB 7', NULL, 35.00, 22.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01');

-- --------------------------------------------------------

--
-- Struktur dari tabel `tpb_rka_budgets`
--

CREATE TABLE `tpb_rka_budgets` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `tpb_dashboard_id` bigint(20) UNSIGNED NOT NULL,
  `tahun` smallint(5) UNSIGNED NOT NULL,
  `bulan` tinyint(3) UNSIGNED NOT NULL DEFAULT 12,
  `pagu_anggaran` decimal(18,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `umkm_monitorings`
--

CREATE TABLE `umkm_monitorings` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `mitra_id` bigint(20) UNSIGNED NOT NULL,
  `periode_tahun` smallint(5) UNSIGNED NOT NULL,
  `tanggal_kunjungan` date DEFAULT NULL,
  `jenis_kunjungan` varchar(120) NOT NULL,
  `tindak_lanjut` text NOT NULL,
  `keterangan` text DEFAULT NULL,
  `dokumentasi` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`dokumentasi`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(255) NOT NULL,
  `nama_depan` varchar(255) DEFAULT NULL,
  `nama_belakang` varchar(255) DEFAULT NULL,
  `username` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `no_telephone` varchar(255) DEFAULT NULL,
  `jabatan` varchar(255) DEFAULT NULL,
  `alamat` text DEFAULT NULL,
  `avatar_path` varchar(255) DEFAULT NULL,
  `role` varchar(32) NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `is_admin` tinyint(1) NOT NULL DEFAULT 0,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `nama_depan`, `nama_belakang`, `username`, `email`, `no_telephone`, `jabatan`, `alamat`, `avatar_path`, `role`, `is_active`, `email_verified_at`, `password`, `is_admin`, `must_change_password`, `remember_token`, `created_at`, `updated_at`) VALUES
(1, 'Admin TJSL INKA', 'Admin', 'TJSL INKA', 'admin', 'admin@tjslinka.local', NULL, 'Karyawan', NULL, NULL, 'admin', 1, NULL, '$2y$12$sZQzf6ZsOePCiXnD5D0NleR7L1GG.Tm9c.W8XRE7rRL/10gSnyTPC', 1, 1, NULL, '2026-11-23 08:14:02', '2026-11-23 08:14:22'),
(2, 'Super Admin', 'Super', 'Admin', 'superadmin', 'superadmin@lensatjslinka.local', NULL, 'Super Admin', NULL, NULL, 'super_admin', 1, NULL, '$2y$12$hrQNI2cWzXV.G2TlCaFaZeW0cTRv95tNUPICcTMvkhqB/ACccuCUG', 1, 0, 'y2awWr3xP1W9kWcFUL1npskgEPb0lKD7gfFQw2Up8tPjrJkVPfTuzXo1NM2r', '2026-11-23 08:14:02', '2026-11-23 08:19:46'),
(3, 'Admin PUMK INKA', 'Admin', 'PUMK INKA', 'adminpumk', 'pumk.admin@tjslinka.local', NULL, 'Admin PUMK', NULL, NULL, 'admin', 1, NULL, '$2y$12$HnQelEsXYXcZdaeVqu44.eHlzYhgxevNx3xUzqJodjnVcJ0oVQWC6', 1, 0, NULL, '2026-11-23 08:14:02', '2026-11-24 02:26:18'),
(4, 'admin tjsl', 'admin', 'tjsl', 'admintjsl', 'tjsl@gmail.com', NULL, NULL, NULL, NULL, 'admin', 1, NULL, '$2y$12$jtOZRZ4xm4ouX8GJQDc6feUhmYkTmir6/mMnAOTx0Te/tkqO6bVcW', 1, 0, 'D4jDheugaBfL97WsbSOB9kNbYfAWFXnR0wdD7x3mP4qNLbTzO3IR7JQu48em', '2026-11-23 08:23:23', '2026-11-23 08:24:05');

-- --------------------------------------------------------

--
-- Struktur dari tabel `wilayah_operasional`
--

CREATE TABLE `wilayah_operasional` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `nama` varchar(255) NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `realisasi_anggaran` decimal(15,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `wilayah_operasional`
--

INSERT INTO `wilayah_operasional` (`id`, `nama`, `latitude`, `longitude`, `realisasi_anggaran`, `created_at`, `updated_at`) VALUES
(1, 'Kota Madiun', -7.6298000, 111.5239000, 1092580101.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(2, 'Kab. Madiun', -7.5148000, 111.5361000, 751491882.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(3, 'Kab. Banyuwangi', -8.2192000, 114.3691000, 616280152.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(4, 'Kab. Ngawi', -7.4034000, 111.4464000, 52454600.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(5, 'Kab. Magetan', -7.6478000, 111.3325000, 11006500.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(6, 'Kab. Ponorogo', -7.8681000, 111.4634000, 5002500.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(7, 'Kab. Pacitan', -8.1937000, 111.1044000, 0.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01'),
(8, 'Wilayah Lainnya', -7.5000000, 111.7500000, 94845716.00, '2026-11-23 08:14:01', '2026-11-23 08:14:01');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `bantuan_csr`
--
ALTER TABLE `bantuan_csr`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_csr_program_id_foreign` (`program_id`),
  ADD KEY `bantuan_csr_created_by_foreign` (`created_by`),
  ADD KEY `bantuan_csr_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `bantuan_csr_status_index` (`status`),
  ADD KEY `bantuan_csr_is_archived_index` (`is_archived`),
  ADD KEY `bantuan_csr_fase1_reviewed_by_foreign` (`fase1_reviewed_by`),
  ADD KEY `bantuan_csr_fase2_reviewed_by_foreign` (`fase2_reviewed_by`),
  ADD KEY `bantuan_csr_pillar_id_foreign` (`pillar_id`);

--
-- Indeks untuk tabel `bantuan_csr_details`
--
ALTER TABLE `bantuan_csr_details`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_csr_details_bantuan_csr_id_foreign` (`bantuan_csr_id`);

--
-- Indeks untuk tabel `bantuan_csr_detail_photos`
--
ALTER TABLE `bantuan_csr_detail_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_csr_detail_photos_bantuan_csr_detail_id_foreign` (`bantuan_csr_detail_id`);

--
-- Indeks untuk tabel `bantuan_csr_documents`
--
ALTER TABLE `bantuan_csr_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_csr_documents_bantuan_csr_id_foreign` (`bantuan_csr_id`);

--
-- Indeks untuk tabel `bantuan_csr_photos`
--
ALTER TABLE `bantuan_csr_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_csr_photos_bantuan_csr_id_foreign` (`bantuan_csr_id`);

--
-- Indeks untuk tabel `bantuan_csr_targets`
--
ALTER TABLE `bantuan_csr_targets`
  ADD PRIMARY KEY (`id`),
  ADD KEY `bantuan_csr_targets_bantuan_csr_id_foreign` (`bantuan_csr_id`);

--
-- Indeks untuk tabel `bidang_prioritas`
--
ALTER TABLE `bidang_prioritas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `bidang_prioritas_nama_bidang_unique` (`nama_bidang`);

--
-- Indeks untuk tabel `cache`
--
ALTER TABLE `cache`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `cache_locks`
--
ALTER TABLE `cache_locks`
  ADD PRIMARY KEY (`key`),
  ADD KEY `cache_locks_expiration_index` (`expiration`);

--
-- Indeks untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  ADD KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`);

--
-- Indeks untuk tabel `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `jobs_queue_index` (`queue`);

--
-- Indeks untuk tabel `job_batches`
--
ALTER TABLE `job_batches`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `migrations`
--
ALTER TABLE `migrations`
  ADD PRIMARY KEY (`id`);

--
-- Indeks untuk tabel `news_items`
--
ALTER TABLE `news_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `news_items_created_by_foreign` (`created_by`),
  ADD KEY `news_items_status_index` (`status`);

--
-- Indeks untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `notifications_user_id_foreign` (`user_id`),
  ADD KEY `notifications_related_type_related_id_index` (`related_type`,`related_id`),
  ADD KEY `notifications_is_read_index` (`is_read`);

--
-- Indeks untuk tabel `password_reset_tokens`
--
ALTER TABLE `password_reset_tokens`
  ADD PRIMARY KEY (`email`);

--
-- Indeks untuk tabel `pillars`
--
ALTER TABLE `pillars`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pillars_slug_unique` (`slug`);

--
-- Indeks untuk tabel `programs`
--
ALTER TABLE `programs`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `programs_slug_unique` (`slug`),
  ADD KEY `programs_pillar_id_foreign` (`pillar_id`),
  ADD KEY `programs_created_by_foreign` (`created_by`),
  ADD KEY `programs_reviewed_by_foreign` (`reviewed_by`),
  ADD KEY `programs_status_index` (`status`),
  ADD KEY `programs_is_archived_index` (`is_archived`),
  ADD KEY `programs_fase1_reviewed_by_foreign` (`fase1_reviewed_by`),
  ADD KEY `programs_fase2_reviewed_by_foreign` (`fase2_reviewed_by`),
  ADD KEY `programs_is_program_prioritas_index` (`is_program_prioritas`),
  ADD KEY `programs_tpb_dashboard_id_foreign` (`tpb_dashboard_id`),
  ADD KEY `programs_is_historical_import_index` (`is_historical_import`);

--
-- Indeks untuk tabel `program_actual_assistance_items`
--
ALTER TABLE `program_actual_assistance_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_actual_assistance_items_program_id_foreign` (`program_id`);

--
-- Indeks untuk tabel `program_assistance_items`
--
ALTER TABLE `program_assistance_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_assistance_items_program_id_foreign` (`program_id`);

--
-- Indeks untuk tabel `program_documents`
--
ALTER TABLE `program_documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_documents_program_id_foreign` (`program_id`);

--
-- Indeks untuk tabel `program_eksternal`
--
ALTER TABLE `program_eksternal`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_eksternal_created_by_foreign` (`created_by`),
  ADD KEY `program_eksternal_pillar_id_foreign` (`pillar_id`),
  ADD KEY `program_eksternal_status_index` (`status`),
  ADD KEY `program_eksternal_tahap2_reviewed_by_foreign` (`tahap2_reviewed_by`),
  ADD KEY `program_eksternal_tahap3_reviewed_by_foreign` (`tahap3_reviewed_by`),
  ADD KEY `program_eksternal_program_id_foreign` (`program_id`);

--
-- Indeks untuk tabel `program_logs`
--
ALTER TABLE `program_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_logs_changed_by_foreign` (`changed_by`),
  ADD KEY `program_logs_program_id_created_at_index` (`program_id`,`created_at`);

--
-- Indeks untuk tabel `program_photos`
--
ALTER TABLE `program_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_photos_program_id_foreign` (`program_id`);

--
-- Indeks untuk tabel `program_pillar_histories`
--
ALTER TABLE `program_pillar_histories`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_pillar_histories_from_pillar_id_foreign` (`from_pillar_id`),
  ADD KEY `program_pillar_histories_to_pillar_id_foreign` (`to_pillar_id`),
  ADD KEY `program_pillar_histories_changed_by_foreign` (`changed_by`),
  ADD KEY `program_pillar_history_program_created_index` (`program_id`,`created_at`);

--
-- Indeks untuk tabel `program_tpb_allocations`
--
ALTER TABLE `program_tpb_allocations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `program_tpb_allocations_program_tpb_year_unique` (`program_id`,`tpb_dashboard_id`,`tahun`),
  ADD KEY `program_tpb_allocations_tpb_year_index` (`tpb_dashboard_id`,`tahun`);

--
-- Indeks untuk tabel `program_tujuan`
--
ALTER TABLE `program_tujuan`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_tujuan_program_id_foreign` (`program_id`);

--
-- Indeks untuk tabel `program_verification_vendors`
--
ALTER TABLE `program_verification_vendors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `program_verification_vendors_program_id_foreign` (`program_id`);

--
-- Indeks untuk tabel `pumk_activity_logs`
--
ALTER TABLE `pumk_activity_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pumk_activity_logs_actor_user_id_foreign` (`actor_user_id`),
  ADD KEY `pumk_activity_logs_action_index` (`action`),
  ADD KEY `pumk_activity_logs_module_index` (`module`),
  ADD KEY `pumk_activity_logs_entity_id_index` (`entity_id`);

--
-- Indeks untuk tabel `pumk_angsuran`
--
ALTER TABLE `pumk_angsuran`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_angsuran_pinjaman_periode_unique` (`pinjaman_id`,`periode`),
  ADD KEY `pumk_angsuran_batch_id_foreign` (`batch_id`),
  ADD KEY `pumk_angsuran_created_by_foreign` (`created_by`),
  ADD KEY `pumk_angsuran_periode_index` (`periode`);

--
-- Indeks untuk tabel `pumk_bri_annual_fund_summaries`
--
ALTER TABLE `pumk_bri_annual_fund_summaries`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_annual_fund_summaries_tahun_unique` (`tahun`);

--
-- Indeks untuk tabel `pumk_bri_fasilitas`
--
ALTER TABLE `pumk_bri_fasilitas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_fasilitas_reference_key_unique` (`reference_key`),
  ADD KEY `pumk_bri_fasilitas_mitra_id_index` (`mitra_id`),
  ADD KEY `pumk_bri_fasilitas_status_index` (`status`);

--
-- Indeks untuk tabel `pumk_bri_identity_reviews`
--
ALTER TABLE `pumk_bri_identity_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_review_source_unique` (`tahun`,`bulan`,`source_sheet`,`source_row`),
  ADD KEY `pumk_bri_identity_reviews_resolved_fasilitas_id_foreign` (`resolved_fasilitas_id`),
  ADD KEY `pumk_bri_identity_reviews_resolved_mitra_id_foreign` (`resolved_mitra_id`);

--
-- Indeks untuk tabel `pumk_bri_kualitas`
--
ALTER TABLE `pumk_bri_kualitas`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_kualitas_kategori_unique` (`kategori`);

--
-- Indeks untuk tabel `pumk_bri_mitra`
--
ALTER TABLE `pumk_bri_mitra`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_mitra_source_key_unique` (`source_key`);

--
-- Indeks untuk tabel `pumk_bri_penyaluran_bulanan`
--
ALTER TABLE `pumk_bri_penyaluran_bulanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_penyaluran_tahun_bulan_unique` (`tahun`,`bulan`),
  ADD KEY `pumk_bri_penyaluran_bulanan_created_by_foreign` (`created_by`),
  ADD KEY `pumk_bri_penyaluran_bulanan_updated_by_foreign` (`updated_by`),
  ADD KEY `pumk_bri_penyaluran_period_index` (`tahun`,`bulan`);

--
-- Indeks untuk tabel `pumk_bri_periods`
--
ALTER TABLE `pumk_bri_periods`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_periods_periode_tahun_unique` (`periode_tahun`);

--
-- Indeks untuk tabel `pumk_bri_realizations`
--
ALTER TABLE `pumk_bri_realizations`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pumk_bri_realizations_pumk_bri_period_id_waktu_index` (`pumk_bri_period_id`,`waktu`);

--
-- Indeks untuk tabel `pumk_bri_ringkasan`
--
ALTER TABLE `pumk_bri_ringkasan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_ringkasan_tahun_unique` (`tahun`);

--
-- Indeks untuk tabel `pumk_bri_rka_tahunan`
--
ALTER TABLE `pumk_bri_rka_tahunan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_rka_tahunan_tahun_unique` (`tahun`),
  ADD KEY `pumk_bri_rka_tahunan_created_by_foreign` (`created_by`),
  ADD KEY `pumk_bri_rka_tahunan_updated_by_foreign` (`updated_by`);

--
-- Indeks untuk tabel `pumk_bri_saldo_bulanan`
--
ALTER TABLE `pumk_bri_saldo_bulanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_saldo_period_category_unique` (`sektor_atau_kategori`,`tipe`,`bulan`,`tahun`),
  ADD KEY `pumk_bri_saldo_period_type_index` (`tahun`,`bulan`,`tipe`);

--
-- Indeks untuk tabel `pumk_bri_sektor`
--
ALTER TABLE `pumk_bri_sektor`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_sektor_nama_sektor_unique` (`nama_sektor`);

--
-- Indeks untuk tabel `pumk_bri_snapshot_bulanan`
--
ALTER TABLE `pumk_bri_snapshot_bulanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_bri_snapshot_fasilitas_period_unique` (`fasilitas_id`,`bulan`,`tahun`),
  ADD KEY `pumk_bri_snapshot_period_index` (`tahun`,`bulan`),
  ADD KEY `pumk_bri_snapshot_mitra_index` (`mitra_id`);

--
-- Indeks untuk tabel `pumk_classification_history`
--
ALTER TABLE `pumk_classification_history`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_cls_fingerprint_uq` (`fingerprint`),
  ADD KEY `pumk_classification_history_recorded_by_foreign` (`recorded_by`),
  ADD KEY `pumk_cls_mitra_attr_date_idx` (`mitra_id`,`attribute`,`effective_from`),
  ADD KEY `pumk_cls_loan_attr_date_idx` (`pinjaman_id`,`attribute`,`effective_from`);

--
-- Indeks untuk tabel `pumk_import_batches`
--
ALTER TABLE `pumk_import_batches`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_import_batches_file_hash_unique` (`file_hash`),
  ADD KEY `pumk_import_batches_imported_by_foreign` (`imported_by`),
  ADD KEY `pumk_import_batches_status_index` (`status`);

--
-- Indeks untuk tabel `pumk_import_rows`
--
ALTER TABLE `pumk_import_rows`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_import_rows_batch_row_unique` (`batch_id`,`source_row_number`),
  ADD KEY `pumk_import_rows_row_hash_index` (`row_hash`),
  ADD KEY `pumk_import_rows_status_index` (`status`);

--
-- Indeks untuk tabel `pumk_loan_closures`
--
ALTER TABLE `pumk_loan_closures`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pumk_loan_closures_closed_by_foreign` (`closed_by`),
  ADD KEY `pumk_loan_closures_reopened_by_foreign` (`reopened_by`),
  ADD KEY `pumk_loan_closures_pinjaman_id_closed_at_index` (`pinjaman_id`,`closed_at`);

--
-- Indeks untuk tabel `pumk_mitra`
--
ALTER TABLE `pumk_mitra`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_mitra_source_key_unique` (`source_key`),
  ADD KEY `pumk_mitra_sektor_usaha_id_foreign` (`sektor_usaha_id`),
  ADD KEY `pumk_mitra_wilayah_id_foreign` (`wilayah_id`),
  ADD KEY `pumk_mitra_created_by_foreign` (`created_by`),
  ADD KEY `pumk_mitra_nama_mitra_index` (`nama_mitra`),
  ADD KEY `pumk_mitra_no_ktp_hash_index` (`no_ktp_hash`),
  ADD KEY `pumk_mitra_is_active_index` (`is_active`),
  ADD KEY `pumk_mitra_kategori_binaan_index` (`kategori_binaan`);

--
-- Indeks untuk tabel `pumk_mitra_dokumen`
--
ALTER TABLE `pumk_mitra_dokumen`
  ADD PRIMARY KEY (`id`),
  ADD KEY `pumk_mitra_dokumen_mitra_id_foreign` (`mitra_id`),
  ADD KEY `pumk_mitra_dokumen_uploaded_by_foreign` (`uploaded_by`);

--
-- Indeks untuk tabel `pumk_monitoring_positions`
--
ALTER TABLE `pumk_monitoring_positions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_monitoring_report_loan_unique` (`report_id`,`pinjaman_id`),
  ADD KEY `pumk_monitoring_positions_pinjaman_id_foreign` (`pinjaman_id`),
  ADD KEY `pumk_monitoring_positions_mitra_id_report_id_index` (`mitra_id`,`report_id`);

--
-- Indeks untuk tabel `pumk_monitoring_reports`
--
ALTER TABLE `pumk_monitoring_reports`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_monitoring_reports_as_of_date_unique` (`as_of_date`);

--
-- Indeks untuk tabel `pumk_pinjaman`
--
ALTER TABLE `pumk_pinjaman`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_pinjaman_source_key_unique` (`source_key`),
  ADD KEY `pumk_pinjaman_mitra_id_foreign` (`mitra_id`),
  ADD KEY `pumk_pinjaman_created_by_foreign` (`created_by`),
  ADD KEY `pumk_pinjaman_spj_awal_index` (`spj_awal`),
  ADD KEY `pumk_pinjaman_tanggal_pencairan_index` (`tanggal_pencairan`),
  ADD KEY `pumk_pinjaman_kolektibilitas_index` (`kolektibilitas`),
  ADD KEY `pumk_pinjaman_is_active_index` (`is_active`),
  ADD KEY `pumk_pinjaman_lunas_by_foreign` (`lunas_by`),
  ADD KEY `pumk_pinjaman_status_index` (`status`),
  ADD KEY `pumk_pinjaman_lunas_at_index` (`lunas_at`);

--
-- Indeks untuk tabel `pumk_pinjaman_dokumen`
--
ALTER TABLE `pumk_pinjaman_dokumen`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_pinjaman_dokumen_pinjaman_id_jenis_dokumen_unique` (`pinjaman_id`,`jenis_dokumen`),
  ADD KEY `pumk_pinjaman_dokumen_uploaded_by_foreign` (`uploaded_by`);

--
-- Indeks untuk tabel `pumk_reschedule_versions`
--
ALTER TABLE `pumk_reschedule_versions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_reschedule_loan_version_unique` (`pinjaman_id`,`version`),
  ADD KEY `pumk_reschedule_versions_created_by_foreign` (`created_by`);

--
-- Indeks untuk tabel `pumk_saldo_awal`
--
ALTER TABLE `pumk_saldo_awal`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_saldo_awal_pinjaman_id_unique` (`pinjaman_id`),
  ADD KEY `pumk_saldo_awal_batch_id_foreign` (`batch_id`),
  ADD KEY `pumk_saldo_awal_cutoff_date_index` (`cutoff_date`);

--
-- Indeks untuk tabel `pumk_sektor_usaha`
--
ALTER TABLE `pumk_sektor_usaha`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_sektor_usaha_slug_unique` (`slug`);

--
-- Indeks untuk tabel `pumk_snapshot_bulanan`
--
ALTER TABLE `pumk_snapshot_bulanan`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_snapshot_period_category_unique` (`bulan`,`tahun`,`kategori`,`tipe`),
  ADD KEY `pumk_snapshot_period_type_index` (`tahun`,`bulan`,`tipe`);

--
-- Indeks untuk tabel `pumk_wilayah`
--
ALTER TABLE `pumk_wilayah`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `pumk_wilayah_slug_unique` (`slug`);

--
-- Indeks untuk tabel `sessions`
--
ALTER TABLE `sessions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sessions_user_id_index` (`user_id`),
  ADD KEY `sessions_last_activity_index` (`last_activity`);

--
-- Indeks untuk tabel `status_logs`
--
ALTER TABLE `status_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `status_logs_changed_by_foreign` (`changed_by`),
  ADD KEY `status_logs_related_type_related_id_index` (`related_type`,`related_id`);

--
-- Indeks untuk tabel `teras_paket`
--
ALTER TABLE `teras_paket`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teras_paket_created_by_foreign` (`created_by`);

--
-- Indeks untuk tabel `teras_produk`
--
ALTER TABLE `teras_produk`
  ADD PRIMARY KEY (`id`),
  ADD KEY `teras_produk_created_by_foreign` (`created_by`);

--
-- Indeks untuk tabel `tpb_dashboard`
--
ALTER TABLE `tpb_dashboard`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tpb_dashboard_nomor_tpb_unique` (`nomor_tpb`);

--
-- Indeks untuk tabel `tpb_rka_budgets`
--
ALTER TABLE `tpb_rka_budgets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `tpb_rka_budgets_tpb_year_month_unique` (`tpb_dashboard_id`,`tahun`,`bulan`);

--
-- Indeks untuk tabel `umkm_monitorings`
--
ALTER TABLE `umkm_monitorings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `umkm_monitorings_mitra_id_periode_tahun_index` (`mitra_id`,`periode_tahun`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `users_email_unique` (`email`),
  ADD UNIQUE KEY `users_username_unique` (`username`),
  ADD KEY `users_is_active_index` (`is_active`);

--
-- Indeks untuk tabel `wilayah_operasional`
--
ALTER TABLE `wilayah_operasional`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `bantuan_csr`
--
ALTER TABLE `bantuan_csr`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bantuan_csr_details`
--
ALTER TABLE `bantuan_csr_details`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bantuan_csr_detail_photos`
--
ALTER TABLE `bantuan_csr_detail_photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bantuan_csr_documents`
--
ALTER TABLE `bantuan_csr_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bantuan_csr_photos`
--
ALTER TABLE `bantuan_csr_photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bantuan_csr_targets`
--
ALTER TABLE `bantuan_csr_targets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `bidang_prioritas`
--
ALTER TABLE `bidang_prioritas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `failed_jobs`
--
ALTER TABLE `failed_jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `jobs`
--
ALTER TABLE `jobs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `migrations`
--
ALTER TABLE `migrations`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=75;

--
-- AUTO_INCREMENT untuk tabel `news_items`
--
ALTER TABLE `news_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pillars`
--
ALTER TABLE `pillars`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `programs`
--
ALTER TABLE `programs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_actual_assistance_items`
--
ALTER TABLE `program_actual_assistance_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_assistance_items`
--
ALTER TABLE `program_assistance_items`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_documents`
--
ALTER TABLE `program_documents`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_eksternal`
--
ALTER TABLE `program_eksternal`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_logs`
--
ALTER TABLE `program_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_photos`
--
ALTER TABLE `program_photos`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_pillar_histories`
--
ALTER TABLE `program_pillar_histories`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_tpb_allocations`
--
ALTER TABLE `program_tpb_allocations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_tujuan`
--
ALTER TABLE `program_tujuan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `program_verification_vendors`
--
ALTER TABLE `program_verification_vendors`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_activity_logs`
--
ALTER TABLE `pumk_activity_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_angsuran`
--
ALTER TABLE `pumk_angsuran`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_annual_fund_summaries`
--
ALTER TABLE `pumk_bri_annual_fund_summaries`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_fasilitas`
--
ALTER TABLE `pumk_bri_fasilitas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_identity_reviews`
--
ALTER TABLE `pumk_bri_identity_reviews`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_kualitas`
--
ALTER TABLE `pumk_bri_kualitas`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_mitra`
--
ALTER TABLE `pumk_bri_mitra`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_penyaluran_bulanan`
--
ALTER TABLE `pumk_bri_penyaluran_bulanan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_periods`
--
ALTER TABLE `pumk_bri_periods`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_realizations`
--
ALTER TABLE `pumk_bri_realizations`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_ringkasan`
--
ALTER TABLE `pumk_bri_ringkasan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_rka_tahunan`
--
ALTER TABLE `pumk_bri_rka_tahunan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_saldo_bulanan`
--
ALTER TABLE `pumk_bri_saldo_bulanan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_sektor`
--
ALTER TABLE `pumk_bri_sektor`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_bri_snapshot_bulanan`
--
ALTER TABLE `pumk_bri_snapshot_bulanan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_classification_history`
--
ALTER TABLE `pumk_classification_history`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_import_batches`
--
ALTER TABLE `pumk_import_batches`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_import_rows`
--
ALTER TABLE `pumk_import_rows`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_loan_closures`
--
ALTER TABLE `pumk_loan_closures`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_mitra`
--
ALTER TABLE `pumk_mitra`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_mitra_dokumen`
--
ALTER TABLE `pumk_mitra_dokumen`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_monitoring_positions`
--
ALTER TABLE `pumk_monitoring_positions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_monitoring_reports`
--
ALTER TABLE `pumk_monitoring_reports`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_pinjaman`
--
ALTER TABLE `pumk_pinjaman`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_pinjaman_dokumen`
--
ALTER TABLE `pumk_pinjaman_dokumen`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_reschedule_versions`
--
ALTER TABLE `pumk_reschedule_versions`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_saldo_awal`
--
ALTER TABLE `pumk_saldo_awal`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_sektor_usaha`
--
ALTER TABLE `pumk_sektor_usaha`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT untuk tabel `pumk_snapshot_bulanan`
--
ALTER TABLE `pumk_snapshot_bulanan`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `pumk_wilayah`
--
ALTER TABLE `pumk_wilayah`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT untuk tabel `status_logs`
--
ALTER TABLE `status_logs`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `teras_paket`
--
ALTER TABLE `teras_paket`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `teras_produk`
--
ALTER TABLE `teras_produk`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `tpb_dashboard`
--
ALTER TABLE `tpb_dashboard`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT untuk tabel `tpb_rka_budgets`
--
ALTER TABLE `tpb_rka_budgets`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `umkm_monitorings`
--
ALTER TABLE `umkm_monitorings`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `wilayah_operasional`
--
ALTER TABLE `wilayah_operasional`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `bantuan_csr`
--
ALTER TABLE `bantuan_csr`
  ADD CONSTRAINT `bantuan_csr_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `bantuan_csr_fase1_reviewed_by_foreign` FOREIGN KEY (`fase1_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bantuan_csr_fase2_reviewed_by_foreign` FOREIGN KEY (`fase2_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bantuan_csr_pillar_id_foreign` FOREIGN KEY (`pillar_id`) REFERENCES `pillars` (`id`),
  ADD CONSTRAINT `bantuan_csr_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `bantuan_csr_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `bantuan_csr_details`
--
ALTER TABLE `bantuan_csr_details`
  ADD CONSTRAINT `bantuan_csr_details_bantuan_csr_id_foreign` FOREIGN KEY (`bantuan_csr_id`) REFERENCES `bantuan_csr` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `bantuan_csr_detail_photos`
--
ALTER TABLE `bantuan_csr_detail_photos`
  ADD CONSTRAINT `bantuan_csr_detail_photos_bantuan_csr_detail_id_foreign` FOREIGN KEY (`bantuan_csr_detail_id`) REFERENCES `bantuan_csr_details` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `bantuan_csr_documents`
--
ALTER TABLE `bantuan_csr_documents`
  ADD CONSTRAINT `bantuan_csr_documents_bantuan_csr_id_foreign` FOREIGN KEY (`bantuan_csr_id`) REFERENCES `bantuan_csr` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `bantuan_csr_photos`
--
ALTER TABLE `bantuan_csr_photos`
  ADD CONSTRAINT `bantuan_csr_photos_bantuan_csr_id_foreign` FOREIGN KEY (`bantuan_csr_id`) REFERENCES `bantuan_csr` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `bantuan_csr_targets`
--
ALTER TABLE `bantuan_csr_targets`
  ADD CONSTRAINT `bantuan_csr_targets_bantuan_csr_id_foreign` FOREIGN KEY (`bantuan_csr_id`) REFERENCES `bantuan_csr` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `news_items`
--
ALTER TABLE `news_items`
  ADD CONSTRAINT `news_items_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `programs`
--
ALTER TABLE `programs`
  ADD CONSTRAINT `programs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `programs_fase1_reviewed_by_foreign` FOREIGN KEY (`fase1_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `programs_fase2_reviewed_by_foreign` FOREIGN KEY (`fase2_reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `programs_pillar_id_foreign` FOREIGN KEY (`pillar_id`) REFERENCES `pillars` (`id`),
  ADD CONSTRAINT `programs_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `programs_tpb_dashboard_id_foreign` FOREIGN KEY (`tpb_dashboard_id`) REFERENCES `tpb_dashboard` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `program_actual_assistance_items`
--
ALTER TABLE `program_actual_assistance_items`
  ADD CONSTRAINT `program_actual_assistance_items_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `program_assistance_items`
--
ALTER TABLE `program_assistance_items`
  ADD CONSTRAINT `program_assistance_items_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `program_documents`
--
ALTER TABLE `program_documents`
  ADD CONSTRAINT `program_documents_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `program_eksternal`
--
ALTER TABLE `program_eksternal`
  ADD CONSTRAINT `program_eksternal_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `program_eksternal_pillar_id_foreign` FOREIGN KEY (`pillar_id`) REFERENCES `pillars` (`id`),
  ADD CONSTRAINT `program_eksternal_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `program_eksternal_tahap2_reviewed_by_foreign` FOREIGN KEY (`tahap2_reviewed_by`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `program_eksternal_tahap3_reviewed_by_foreign` FOREIGN KEY (`tahap3_reviewed_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `program_logs`
--
ALTER TABLE `program_logs`
  ADD CONSTRAINT `program_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `program_logs_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `program_photos`
--
ALTER TABLE `program_photos`
  ADD CONSTRAINT `program_photos_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `program_pillar_histories`
--
ALTER TABLE `program_pillar_histories`
  ADD CONSTRAINT `program_pillar_histories_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `program_pillar_histories_from_pillar_id_foreign` FOREIGN KEY (`from_pillar_id`) REFERENCES `pillars` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `program_pillar_histories_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `program_pillar_histories_to_pillar_id_foreign` FOREIGN KEY (`to_pillar_id`) REFERENCES `pillars` (`id`);

--
-- Ketidakleluasaan untuk tabel `program_tpb_allocations`
--
ALTER TABLE `program_tpb_allocations`
  ADD CONSTRAINT `program_tpb_allocations_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `program_tpb_allocations_tpb_dashboard_id_foreign` FOREIGN KEY (`tpb_dashboard_id`) REFERENCES `tpb_dashboard` (`id`);

--
-- Ketidakleluasaan untuk tabel `program_tujuan`
--
ALTER TABLE `program_tujuan`
  ADD CONSTRAINT `program_tujuan_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `program_verification_vendors`
--
ALTER TABLE `program_verification_vendors`
  ADD CONSTRAINT `program_verification_vendors_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pumk_activity_logs`
--
ALTER TABLE `pumk_activity_logs`
  ADD CONSTRAINT `pumk_activity_logs_actor_user_id_foreign` FOREIGN KEY (`actor_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_angsuran`
--
ALTER TABLE `pumk_angsuran`
  ADD CONSTRAINT `pumk_angsuran_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `pumk_import_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_angsuran_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_angsuran_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pumk_pinjaman` (`id`);

--
-- Ketidakleluasaan untuk tabel `pumk_bri_fasilitas`
--
ALTER TABLE `pumk_bri_fasilitas`
  ADD CONSTRAINT `pumk_bri_fasilitas_mitra_id_foreign` FOREIGN KEY (`mitra_id`) REFERENCES `pumk_bri_mitra` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pumk_bri_identity_reviews`
--
ALTER TABLE `pumk_bri_identity_reviews`
  ADD CONSTRAINT `pumk_bri_identity_reviews_resolved_fasilitas_id_foreign` FOREIGN KEY (`resolved_fasilitas_id`) REFERENCES `pumk_bri_fasilitas` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_bri_identity_reviews_resolved_mitra_id_foreign` FOREIGN KEY (`resolved_mitra_id`) REFERENCES `pumk_bri_mitra` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_bri_penyaluran_bulanan`
--
ALTER TABLE `pumk_bri_penyaluran_bulanan`
  ADD CONSTRAINT `pumk_bri_penyaluran_bulanan_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_bri_penyaluran_bulanan_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_bri_realizations`
--
ALTER TABLE `pumk_bri_realizations`
  ADD CONSTRAINT `pumk_bri_realizations_pumk_bri_period_id_foreign` FOREIGN KEY (`pumk_bri_period_id`) REFERENCES `pumk_bri_periods` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pumk_bri_rka_tahunan`
--
ALTER TABLE `pumk_bri_rka_tahunan`
  ADD CONSTRAINT `pumk_bri_rka_tahunan_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_bri_rka_tahunan_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_bri_snapshot_bulanan`
--
ALTER TABLE `pumk_bri_snapshot_bulanan`
  ADD CONSTRAINT `pumk_bri_snapshot_bulanan_fasilitas_id_foreign` FOREIGN KEY (`fasilitas_id`) REFERENCES `pumk_bri_fasilitas` (`id`),
  ADD CONSTRAINT `pumk_bri_snapshot_bulanan_mitra_id_foreign` FOREIGN KEY (`mitra_id`) REFERENCES `pumk_bri_mitra` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pumk_classification_history`
--
ALTER TABLE `pumk_classification_history`
  ADD CONSTRAINT `pumk_classification_history_mitra_id_foreign` FOREIGN KEY (`mitra_id`) REFERENCES `pumk_mitra` (`id`),
  ADD CONSTRAINT `pumk_classification_history_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pumk_pinjaman` (`id`),
  ADD CONSTRAINT `pumk_classification_history_recorded_by_foreign` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_import_batches`
--
ALTER TABLE `pumk_import_batches`
  ADD CONSTRAINT `pumk_import_batches_imported_by_foreign` FOREIGN KEY (`imported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_import_rows`
--
ALTER TABLE `pumk_import_rows`
  ADD CONSTRAINT `pumk_import_rows_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `pumk_import_batches` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pumk_loan_closures`
--
ALTER TABLE `pumk_loan_closures`
  ADD CONSTRAINT `pumk_loan_closures_closed_by_foreign` FOREIGN KEY (`closed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_loan_closures_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pumk_pinjaman` (`id`),
  ADD CONSTRAINT `pumk_loan_closures_reopened_by_foreign` FOREIGN KEY (`reopened_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_mitra`
--
ALTER TABLE `pumk_mitra`
  ADD CONSTRAINT `pumk_mitra_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_mitra_sektor_usaha_id_foreign` FOREIGN KEY (`sektor_usaha_id`) REFERENCES `pumk_sektor_usaha` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_mitra_wilayah_id_foreign` FOREIGN KEY (`wilayah_id`) REFERENCES `pumk_wilayah` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_mitra_dokumen`
--
ALTER TABLE `pumk_mitra_dokumen`
  ADD CONSTRAINT `pumk_mitra_dokumen_mitra_id_foreign` FOREIGN KEY (`mitra_id`) REFERENCES `pumk_mitra` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pumk_mitra_dokumen_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_monitoring_positions`
--
ALTER TABLE `pumk_monitoring_positions`
  ADD CONSTRAINT `pumk_monitoring_positions_mitra_id_foreign` FOREIGN KEY (`mitra_id`) REFERENCES `pumk_mitra` (`id`),
  ADD CONSTRAINT `pumk_monitoring_positions_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pumk_pinjaman` (`id`),
  ADD CONSTRAINT `pumk_monitoring_positions_report_id_foreign` FOREIGN KEY (`report_id`) REFERENCES `pumk_monitoring_reports` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pumk_pinjaman`
--
ALTER TABLE `pumk_pinjaman`
  ADD CONSTRAINT `pumk_pinjaman_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_pinjaman_lunas_by_foreign` FOREIGN KEY (`lunas_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_pinjaman_mitra_id_foreign` FOREIGN KEY (`mitra_id`) REFERENCES `pumk_mitra` (`id`);

--
-- Ketidakleluasaan untuk tabel `pumk_pinjaman_dokumen`
--
ALTER TABLE `pumk_pinjaman_dokumen`
  ADD CONSTRAINT `pumk_pinjaman_dokumen_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pumk_pinjaman` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `pumk_pinjaman_dokumen_uploaded_by_foreign` FOREIGN KEY (`uploaded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Ketidakleluasaan untuk tabel `pumk_reschedule_versions`
--
ALTER TABLE `pumk_reschedule_versions`
  ADD CONSTRAINT `pumk_reschedule_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_reschedule_versions_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pumk_pinjaman` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `pumk_saldo_awal`
--
ALTER TABLE `pumk_saldo_awal`
  ADD CONSTRAINT `pumk_saldo_awal_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `pumk_import_batches` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `pumk_saldo_awal_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pumk_pinjaman` (`id`);

--
-- Ketidakleluasaan untuk tabel `status_logs`
--
ALTER TABLE `status_logs`
  ADD CONSTRAINT `status_logs_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `teras_paket`
--
ALTER TABLE `teras_paket`
  ADD CONSTRAINT `teras_paket_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `teras_produk`
--
ALTER TABLE `teras_produk`
  ADD CONSTRAINT `teras_produk_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`);

--
-- Ketidakleluasaan untuk tabel `tpb_rka_budgets`
--
ALTER TABLE `tpb_rka_budgets`
  ADD CONSTRAINT `tpb_rka_budgets_tpb_dashboard_id_foreign` FOREIGN KEY (`tpb_dashboard_id`) REFERENCES `tpb_dashboard` (`id`) ON DELETE CASCADE;

--
-- Ketidakleluasaan untuk tabel `umkm_monitorings`
--
ALTER TABLE `umkm_monitorings`
  ADD CONSTRAINT `umkm_monitorings_mitra_id_foreign` FOREIGN KEY (`mitra_id`) REFERENCES `pumk_mitra` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
