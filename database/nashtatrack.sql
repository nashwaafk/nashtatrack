-- NashTaTrack — struktur + data demo (MySQL/MariaDB)
-- Dibuat ulang 18 Des 2026 setelah fitur Lembur dihapus (tanpa tabel overtimes & kolom salary).
-- Cara pakai: buat database 'nashtatrack' di phpMyAdmin, lalu Import file ini.
-- Alternatif yang disarankan: php artisan migrate:fresh --seed
-- Kata sandi semua akun demo: Demo123!

/*M!999999\- enable the sandbox mode */ 

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `attendance_corrections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendance_corrections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  `before_in` time DEFAULT NULL,
  `before_out` time DEFAULT NULL,
  `after_in` time NOT NULL,
  `after_out` time NOT NULL,
  `reason` text NOT NULL,
  `evidence_path` varchar(255) DEFAULT NULL,
  `status` enum('Menunggu','Disetujui','Ditolak') NOT NULL DEFAULT 'Menunggu',
  `note` text DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `attendance_corrections_user_id_foreign` (`user_id`),
  KEY `attendance_corrections_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `attendance_corrections_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `attendance_corrections_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `attendance_corrections` DISABLE KEYS */;
INSERT INTO `attendance_corrections` VALUES
(1,2,'2026-12-17',NULL,'17:06:00','08:32:00','17:06:00','Check-in gagal tersimpan saat jaringan terputus.',NULL,'Menunggu',NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `attendance_corrections` ENABLE KEYS */;
DROP TABLE IF EXISTS `attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendances` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  `check_in` time DEFAULT NULL,
  `check_out` time DEFAULT NULL,
  `location` varchar(120) DEFAULT NULL,
  `in_lat` decimal(10,7) DEFAULT NULL,
  `in_lng` decimal(10,7) DEFAULT NULL,
  `in_accuracy` int(10) unsigned DEFAULT NULL,
  `in_address` varchar(255) DEFAULT NULL,
  `out_lat` decimal(10,7) DEFAULT NULL,
  `out_lng` decimal(10,7) DEFAULT NULL,
  `out_accuracy` int(10) unsigned DEFAULT NULL,
  `out_address` varchar(255) DEFAULT NULL,
  `status` enum('Hadir','Perlu koreksi','Terkoreksi') NOT NULL DEFAULT 'Hadir',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `attendances_user_id_date_unique` (`user_id`,`date`),
  CONSTRAINT `attendances_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=31 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `attendances` DISABLE KEYS */;
INSERT INTO `attendances` VALUES
(1,2,'2026-12-18','08:20:00',NULL,'Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(2,3,'2026-12-18','08:03:00',NULL,'Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(3,5,'2026-12-18','08:14:00',NULL,'Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(4,6,'2026-12-18','08:16:00','17:25:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(5,1,'2026-12-17','08:42:00','17:10:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(6,2,'2026-12-17',NULL,'17:06:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Perlu koreksi','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(7,1,'2026-12-16','07:52:00','17:03:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(8,1,'2026-12-15','07:58:00','17:02:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(9,1,'2026-12-14','08:12:00','17:08:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(10,1,'2026-12-11','07:49:00','17:06:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(11,1,'2026-12-10','07:55:00','17:00:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(12,1,'2026-12-09','08:03:00','17:04:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(13,1,'2026-12-08','07:57:00','17:09:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(14,1,'2026-12-07','07:50:00','17:07:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(15,2,'2026-12-16','08:05:00','17:02:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(16,2,'2026-12-15','07:59:00','17:07:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(17,2,'2026-12-14','08:18:00','17:07:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(18,2,'2026-12-11','08:25:00','17:03:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(19,2,'2026-12-10','07:56:00','17:02:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(20,2,'2026-12-09','08:09:00','17:07:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(21,2,'2026-12-08','08:31:00','17:01:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(22,2,'2026-12-07','07:58:00','17:06:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(23,6,'2026-12-16','07:45:00','17:05:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(24,6,'2026-12-15','07:51:00','17:00:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(25,6,'2026-12-14','07:48:00','17:07:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(26,6,'2026-12-11','07:59:00','17:03:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(27,6,'2026-12-10','08:02:00','17:03:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(28,6,'2026-12-09','07:47:00','17:07:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(29,6,'2026-12-08','07:53:00','17:01:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(30,6,'2026-12-07','07:55:00','17:04:00','Site Pelanggan (seed)',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'Hadir','2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `attendances` ENABLE KEYS */;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
DROP TABLE IF EXISTS `clients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clients` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(10) NOT NULL,
  `name` varchar(100) NOT NULL,
  `sector` enum('Pemerintahan','BUMN','Swasta','Kesehatan','Lainnya') NOT NULL,
  `pic_name` varchar(80) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `procurement` enum('LPSE','Portal pengadaan BUMN','Quotation langsung','E-katalog') NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `clients_code_unique` (`code`),
  UNIQUE KEY `clients_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `clients` DISABLE KEYS */;
INSERT INTO `clients` VALUES
(1,'CLT-001','Klien A (simulasi)','Pemerintahan','PIC Klien A','pic.a@example.test','021-0000-0001','LPSE','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(2,'CLT-002','Klien B (simulasi)','BUMN','PIC Klien B','pic.b@example.test','021-0000-0002','Portal pengadaan BUMN','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(3,'CLT-003','Klien C (simulasi)','Swasta','PIC Klien C','pic.c@example.test','021-0000-0003','Quotation langsung','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(4,'CLT-004','Klien D (simulasi)','Kesehatan','PIC Klien D','pic.d@example.test','021-0000-0004','LPSE','2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `clients` ENABLE KEYS */;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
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
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_11_24_000001_create_clients_table',1),
(5,'2026_11_24_000002_create_projects_table',1),
(6,'2026_11_24_000003_create_tasks_table',1),
(7,'2026_11_24_000004_create_timesheets_table',1),
(8,'2026_11_24_000005_create_attendances_table',1),
(9,'2026_12_12_000001_add_gps_to_attendances_table',1),
(10,'2026_12_12_000002_switch_to_overtime_concept',1),
(11,'2026_12_18_000001_remove_overtime_feature',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
DROP TABLE IF EXISTS `projects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `projects` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(15) NOT NULL,
  `name` varchar(100) NOT NULL,
  `client_id` bigint(20) unsigned NOT NULL,
  `pm_id` bigint(20) unsigned DEFAULT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('Direncanakan','Berjalan','Ditunda','Selesai') NOT NULL DEFAULT 'Direncanakan',
  `contract_value` bigint(20) unsigned NOT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `projects_code_unique` (`code`),
  UNIQUE KEY `projects_name_unique` (`name`),
  KEY `projects_client_id_foreign` (`client_id`),
  KEY `projects_pm_id_foreign` (`pm_id`),
  CONSTRAINT `projects_client_id_foreign` FOREIGN KEY (`client_id`) REFERENCES `clients` (`id`),
  CONSTRAINT `projects_pm_id_foreign` FOREIGN KEY (`pm_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `projects` DISABLE KEYS */;
INSERT INTO `projects` VALUES
(1,'PRJ-001','Implementasi Monitoring A',1,3,'2026-10-24','2027-01-26','Berjalan',450000000,'Implementasi pemantauan infrastruktur','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(2,'PRJ-002','Integrasi Aplikasi B',2,3,'2026-11-13','2027-02-10','Berjalan',1200000000,'Integrasi aplikasi dan pengujian API','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(3,'PRJ-003','Migrasi Cloud C',3,3,'2026-11-25','2027-03-13','Berjalan',2100000000,'Migrasi environment cloud','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(4,'PRJ-004','Pemeliharaan Jaringan D',4,3,'2026-10-09','2026-12-06','Berjalan',850000000,'Managed service jaringan rumah sakit, melewati tenggat kontrak','2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `projects` ENABLE KEYS */;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
DROP TABLE IF EXISTS `tasks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tasks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `project_id` bigint(20) unsigned NOT NULL,
  `assignee_id` bigint(20) unsigned NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `due_date` date NOT NULL,
  `progress` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `status` enum('Ditugaskan','Dalam Proses','Menunggu Verifikasi','Revisi','Terverifikasi') NOT NULL DEFAULT 'Ditugaskan',
  `issue` text DEFAULT NULL,
  `urgency` enum('Rendah','Sedang','Tinggi') DEFAULT NULL,
  `evidence_path` varchar(255) DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `last_activity_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tasks_project_id_name_unique` (`project_id`,`name`),
  KEY `tasks_assignee_id_foreign` (`assignee_id`),
  CONSTRAINT `tasks_assignee_id_foreign` FOREIGN KEY (`assignee_id`) REFERENCES `users` (`id`),
  CONSTRAINT `tasks_project_id_foreign` FOREIGN KEY (`project_id`) REFERENCES `projects` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `tasks` DISABLE KEYS */;
INSERT INTO `tasks` VALUES
(1,1,1,'Konfigurasi monitoring server','Konfigurasi agen pemantauan.','2026-12-21',60,'Dalam Proses',NULL,NULL,NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(2,1,1,'Validasi konektivitas server','Konektivitas sudah dicek.','2026-12-20',100,'Menunggu Verifikasi',NULL,NULL,NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(3,2,1,'Pengujian endpoint integrasi','Uji awal berhasil.','2026-12-23',30,'Dalam Proses','Respons lambat pada endpoint.','Sedang',NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(4,1,2,'Penerapan alert layanan','Alert layanan berhasil diuji.','2026-12-22',100,'Terverifikasi',NULL,NULL,NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(5,2,2,'Pemetaan data integrasi','Mapping field utama selesai.','2026-12-25',75,'Dalam Proses',NULL,NULL,NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(6,2,6,'Uji ketahanan API','Menyiapkan skenario uji.','2026-12-26',40,'Dalam Proses','Menunggu akses environment.','Tinggi',NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(7,3,6,'Inventarisasi resource cloud','Inventaris resource sudah diperiksa.','2026-12-19',100,'Terverifikasi',NULL,NULL,NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(8,3,6,'Persiapan cutover environment','Pemeriksaan prasyarat berlangsung.','2026-12-24',15,'Dalam Proses',NULL,NULL,NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(9,4,2,'Penggantian switch core','3 dari 4 switch sudah diganti.','2026-12-04',80,'Dalam Proses','Menunggu pengiriman unit dari distributor.','Tinggi',NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(10,4,6,'Dokumentasi topologi & BAST',NULL,'2026-12-06',0,'Ditugaskan',NULL,NULL,NULL,NULL,NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `tasks` ENABLE KEYS */;
DROP TABLE IF EXISTS `timesheet_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `timesheet_lines` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `timesheet_id` bigint(20) unsigned NOT NULL,
  `task_id` bigint(20) unsigned NOT NULL,
  `activity` varchar(200) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timesheet_lines_timesheet_id_foreign` (`timesheet_id`),
  KEY `timesheet_lines_task_id_foreign` (`task_id`),
  CONSTRAINT `timesheet_lines_task_id_foreign` FOREIGN KEY (`task_id`) REFERENCES `tasks` (`id`),
  CONSTRAINT `timesheet_lines_timesheet_id_foreign` FOREIGN KEY (`timesheet_id`) REFERENCES `timesheets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `timesheet_lines` DISABLE KEYS */;
INSERT INTO `timesheet_lines` VALUES
(1,1,1,'Instalasi agen monitoring di 4 server','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(2,1,2,'Cek konektivitas awal','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(3,2,1,'Konfigurasi threshold alert','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(4,2,3,'Menyiapkan skenario uji endpoint','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(5,3,2,'Validasi koneksi antar segmen','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(6,3,3,'Uji endpoint tahap 1','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(7,4,1,'Tuning dashboard monitoring','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(8,4,3,'Analisis respons lambat endpoint','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(9,5,4,'Konfigurasi rule alert layanan','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(10,6,4,'Uji alert layanan','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(11,6,5,'Mapping field data utama','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(12,7,5,'Mapping','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(13,8,7,'Inventarisasi VM dan storage','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(14,9,6,'Menyusun skenario uji beban','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(15,9,8,'Cek prasyarat cutover','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(16,10,6,'Eksekusi uji beban tahap 1','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(17,10,8,'Checklist cutover','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(18,11,9,'Penggantian switch core lantai 2','2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `timesheet_lines` ENABLE KEYS */;
DROP TABLE IF EXISTS `timesheets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `timesheets` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(15) DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `work_date` date NOT NULL,
  `note` varchar(150) DEFAULT NULL,
  `status` enum('Draft','Diajukan','Disetujui','Ditolak') NOT NULL DEFAULT 'Draft',
  `review_note` text DEFAULT NULL,
  `reviewed_by` bigint(20) unsigned DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `timesheets_user_id_work_date_unique` (`user_id`,`work_date`),
  UNIQUE KEY `timesheets_number_unique` (`number`),
  KEY `timesheets_reviewed_by_foreign` (`reviewed_by`),
  CONSTRAINT `timesheets_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timesheets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `timesheets` DISABLE KEYS */;
INSERT INTO `timesheets` VALUES
(1,'TS-0001',1,'2026-12-14',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(2,'TS-0002',1,'2026-12-15',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(3,'TS-0003',1,'2026-12-16',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(4,'TS-0004',1,'2026-12-17',NULL,'Diajukan',NULL,NULL,'2026-12-18 03:41:13',NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(5,'TS-0005',2,'2026-12-15',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(6,'TS-0006',2,'2026-12-16',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(7,'TS-0007',2,'2026-12-17',NULL,'Ditolak','Rincian aktivitas kurang jelas, mohon dipecah per kegiatan.',3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(8,'TS-0008',6,'2026-12-14',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(9,'TS-0009',6,'2026-12-16',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13'),
(10,'TS-0010',6,'2026-12-17',NULL,'Diajukan',NULL,NULL,'2026-12-18 03:41:13',NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13'),
(11,'TS-0011',2,'2026-12-14',NULL,'Disetujui',NULL,3,'2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `timesheets` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nik` varchar(30) NOT NULL,
  `name` varchar(80) NOT NULL,
  `email` varchar(100) NOT NULL,
  `username` varchar(50) NOT NULL,
  `phone` varchar(22) DEFAULT NULL,
  `job_title` varchar(80) NOT NULL,
  `department` varchar(50) NOT NULL,
  `role` enum('engineer','pm','owner','admin') NOT NULL DEFAULT 'engineer',
  `status` enum('Aktif','Nonaktif') NOT NULL DEFAULT 'Aktif',
  `joined_at` date NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_nik_unique` (`nik`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'NST-001','Engineer Demo A','engineer@nashtatrack.demo','engineer.a','0812-0000-0001','Infrastructure Engineer','Infrastructure','engineer','Aktif','2025-01-15',NULL,'$2y$12$SnMmZKA80hE0A5AmhJD5Se1iVL0iYvPbcaljIS1JphgLc3N77m39y',NULL,'2026-12-18 03:41:12','2026-12-18 03:41:12'),
(2,'NST-002','Engineer Demo B','engineer.b@nashtatrack.demo','engineer.b','0812-0000-0002','Data Engineer','Data & AI','engineer','Aktif','2025-03-20',NULL,'$2y$12$YA10e4yLZt2tlQDcx322Bel8UiFdlgfk.DhXIYSco1px37HsvtG3O',NULL,'2026-12-18 03:41:12','2026-12-18 03:41:12'),
(3,'NST-003','PM Demo','pm@nashtatrack.demo','pm.demo','0812-0000-0003','Project Manager','PMO','pm','Aktif','2024-10-10',NULL,'$2y$12$Nap/ANYjKQ3.t/47m3fab.hheaEqu4c2840Zos5CkW.OFOIRhvb9O',NULL,'2026-12-18 03:41:12','2026-12-18 03:41:12'),
(4,'NST-004','Owner Demo','owner@nashtatrack.demo','owner.demo','0812-0000-0004','Management','Management','owner','Aktif','2024-01-10',NULL,'$2y$12$egL9G6JvyyFzYns8SSPGfeFb2md2atkMj2HvRN42ERgooUN1lJ8Yu',NULL,'2026-12-18 03:41:12','2026-12-18 03:41:12'),
(5,'NST-005','HR Admin Demo','admin.hr@nashtatrack.demo','hr.demo','0812-0000-0005','HR Administrator','Human Resources','admin','Aktif','2024-08-14',NULL,'$2y$12$G06t8qV3SlE6nYWJk48M8O7OIfQlAtapVD4ItGCcRMdCLEHKPWu4S',NULL,'2026-12-18 03:41:12','2026-12-18 03:41:12'),
(6,'NST-006','Engineer Demo C','engineer.c@nashtatrack.demo','engineer.c','0812-0000-0006','DevOps Engineer','Cloud & DevOps','engineer','Aktif','2025-06-01',NULL,'$2y$12$5PEtFF6OQhNKMGIS2H3M8uC.VGOBI3Ugow7MRu9iryEjbVazt78HW',NULL,'2026-12-18 03:41:13','2026-12-18 03:41:13');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

