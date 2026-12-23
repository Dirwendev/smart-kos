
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
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `user_name` varchar(100) DEFAULT NULL,
  `action` varchar(20) NOT NULL,
  `subject_type` varchar(40) NOT NULL,
  `subject_id` bigint(20) unsigned DEFAULT NULL,
  `description` varchar(191) NOT NULL,
  `changes` longtext DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `audit_logs_user_id_foreign` (`user_id`),
  KEY `audit_logs_created_at_index` (`created_at`),
  KEY `audit_logs_subject_type_subject_id_index` (`subject_type`,`subject_id`),
  CONSTRAINT `audit_logs_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache` (
  `key` varchar(191) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES
('smart_kos_cache_kos.settings','a:0:{}',2112697253);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cache_locks` (
  `key` varchar(191) NOT NULL,
  `owner` varchar(191) NOT NULL,
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cameras`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cameras` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `name` varchar(191) NOT NULL,
  `location` varchar(191) DEFAULT NULL,
  `stream_type` varchar(20) NOT NULL DEFAULT 'snapshot',
  `stream_url` text DEFAULT NULL,
  `snapshot_url` text DEFAULT NULL,
  `username` text DEFAULT NULL,
  `password` text DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  `last_seen_at` timestamp NULL DEFAULT NULL,
  `last_status` varchar(20) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `insecure_tls` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cameras_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cameras` WRITE;
/*!40000 ALTER TABLE `cameras` DISABLE KEYS */;
INSERT INTO `cameras` VALUES
(1,'pintu-depan','Pintu Depan','Gerbang utama','hls','eyJpdiI6InZPeVR5V0xtamVYODAwaS9ENXd1Nnc9PSIsInZhbHVlIjoiNzBGTVNCZlFXUXIwTHFkSnNMVTNPNk5KdWtObXl1SnIwS3o1cU56SW9SU1g1RDV6LzlibXRrYlJhOHBPVG9IaENOUnV5L00vRUgvdUMyVzFINVZ5TWc9PSIsIm1hYyI6Ijk0YjllNzQ2MTMzNDY4MTFiZWFkNTQ3ZDIyMjdhMzdhMmM0OWRmZTcxMjM2YjhjOWNmYTQxYTI0NWQ0YmFiYTgiLCJ0YWciOiIifQ==',NULL,NULL,NULL,1,1,NULL,NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',0),
(2,'lorong-lantai-1','Lorong Lantai 1','Depan kamar K-01 s/d K-03','snapshot',NULL,NULL,NULL,NULL,1,2,NULL,NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',0),
(3,'parkiran','Parkiran Motor','Samping bangunan','snapshot',NULL,NULL,NULL,NULL,1,3,NULL,NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',0);
/*!40000 ALTER TABLE `cameras` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `expenses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `expenses` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `date` date NOT NULL,
  `category` varchar(30) NOT NULL,
  `description` varchar(191) NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `room_id` bigint(20) unsigned DEFAULT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `expenses_room_id_foreign` (`room_id`),
  KEY `expenses_created_by_foreign` (`created_by`),
  KEY `expenses_date_category_index` (`date`,`category`),
  CONSTRAINT `expenses_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `expenses_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `expenses` WRITE;
/*!40000 ALTER TABLE `expenses` DISABLE KEYS */;
INSERT INTO `expenses` VALUES
(1,'2026-07-03','internet','Langganan WiFi bulanan',350000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(2,'2026-07-15','kebersihan','Upah kebersihan & sampah',250000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(3,'2026-08-03','internet','Langganan WiFi bulanan',350000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(4,'2026-08-15','kebersihan','Upah kebersihan & sampah',250000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(5,'2026-09-03','internet','Langganan WiFi bulanan',350000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(6,'2026-09-15','kebersihan','Upah kebersihan & sampah',250000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(7,'2026-10-03','internet','Langganan WiFi bulanan',350000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(8,'2026-10-15','kebersihan','Upah kebersihan & sampah',250000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(9,'2026-11-03','internet','Langganan WiFi bulanan',350000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(10,'2026-11-15','kebersihan','Upah kebersihan & sampah',250000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(11,'2026-12-03','internet','Langganan WiFi bulanan',350000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(12,'2026-12-15','kebersihan','Upah kebersihan & sampah',250000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(13,'2026-10-20','perawatan','Ganti kran & perbaikan pompa air',475000,2,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(14,'2026-08-11','keamanan','Pemasangan kamera CCTV tambahan',900000,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54');
/*!40000 ALTER TABLE `expenses` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(191) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `number` varchar(40) NOT NULL,
  `lease_id` bigint(20) unsigned NOT NULL,
  `room_id` bigint(20) unsigned NOT NULL,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `period` varchar(7) NOT NULL,
  `due_date` date NOT NULL,
  `rent_amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `utility_amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `late_fee` bigint(20) unsigned NOT NULL DEFAULT 0,
  `other_amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `other_description` varchar(191) DEFAULT NULL,
  `discount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `total` bigint(20) unsigned NOT NULL DEFAULT 0,
  `paid_amount` bigint(20) unsigned NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'unpaid',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `last_reminded_at` timestamp NULL DEFAULT NULL,
  `reminder_count` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  UNIQUE KEY `invoices_lease_id_period_unique` (`lease_id`,`period`),
  UNIQUE KEY `invoices_number_unique` (`number`),
  KEY `invoices_room_id_foreign` (`room_id`),
  KEY `invoices_tenant_id_foreign` (`tenant_id`),
  KEY `invoices_period_status_index` (`period`,`status`),
  CONSTRAINT `invoices_lease_id_foreign` FOREIGN KEY (`lease_id`) REFERENCES `leases` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoices_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `invoices_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
INSERT INTO `invoices` VALUES
(1,'INV-202607-K-01-0001',1,1,1,'2026-07','2026-07-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(2,'INV-202607-K-02-0002',2,2,2,'2026-07','2026-07-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(3,'INV-202607-K-03-0003',3,3,3,'2026-07','2026-07-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(4,'INV-202608-K-01-0001',1,1,1,'2026-08','2026-08-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(5,'INV-202608-K-02-0002',2,2,2,'2026-08','2026-08-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(6,'INV-202608-K-03-0003',3,3,3,'2026-08','2026-08-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(7,'INV-202609-K-01-0001',1,1,1,'2026-09','2026-09-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(8,'INV-202609-K-02-0002',2,2,2,'2026-09','2026-09-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(9,'INV-202609-K-03-0003',3,3,3,'2026-09','2026-09-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(10,'INV-202610-K-01-0001',1,1,1,'2026-10','2026-10-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(11,'INV-202610-K-02-0002',2,2,2,'2026-10','2026-10-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(12,'INV-202610-K-03-0003',3,3,3,'2026-10','2026-10-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(13,'INV-202610-K-04-0004',4,4,4,'2026-10','2026-10-10',900000,0,0,0,NULL,0,900000,900000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(14,'INV-202611-K-01-0001',1,1,1,'2026-11','2026-11-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(15,'INV-202611-K-02-0002',2,2,2,'2026-11','2026-11-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(16,'INV-202611-K-03-0003',3,3,3,'2026-11','2026-11-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(17,'INV-202611-K-04-0004',4,4,4,'2026-11','2026-11-10',900000,0,0,0,NULL,0,900000,900000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(18,'INV-202612-K-01-0001',1,1,1,'2026-12','2026-12-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(19,'INV-202612-K-02-0002',2,2,2,'2026-12','2026-12-10',800000,0,0,0,NULL,0,800000,0,'unpaid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(20,'INV-202612-K-03-0003',3,3,3,'2026-12','2026-12-10',800000,0,0,0,NULL,0,800000,800000,'paid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0),
(21,'INV-202612-K-04-0004',4,4,4,'2026-12','2026-12-10',900000,0,0,0,NULL,0,900000,0,'unpaid',NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54',NULL,0);
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_batches` (
  `id` varchar(191) NOT NULL,
  `name` varchar(191) NOT NULL,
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

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(191) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `leases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `leases` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `room_id` bigint(20) unsigned NOT NULL,
  `tenant_id` bigint(20) unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `monthly_rent` bigint(20) unsigned NOT NULL,
  `deposit` bigint(20) unsigned NOT NULL DEFAULT 0,
  `deposit_returned` tinyint(1) NOT NULL DEFAULT 0,
  `status` varchar(20) NOT NULL DEFAULT 'active',
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `leases_room_id_foreign` (`room_id`),
  KEY `leases_tenant_id_foreign` (`tenant_id`),
  KEY `leases_status_start_date_index` (`status`,`start_date`),
  CONSTRAINT `leases_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`id`),
  CONSTRAINT `leases_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `leases` WRITE;
/*!40000 ALTER TABLE `leases` DISABLE KEYS */;
INSERT INTO `leases` VALUES
(1,1,1,'2026-07-01','2027-01-04',800000,500000,0,'active',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(2,2,2,'2026-07-01',NULL,800000,500000,0,'active',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(3,3,3,'2026-07-01',NULL,800000,500000,0,'active',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(4,4,4,'2026-10-01',NULL,900000,500000,0,'active',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53');
/*!40000 ALTER TABLE `leases` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(191) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_01_01_000100_add_role_to_users_table',1),
(5,'2026_01_01_000200_create_kos_tables',1),
(6,'2026_12_12_000100_add_user_id_to_tenants_table',1),
(7,'2026_12_15_000100_add_must_change_password_to_users_table',1),
(8,'2026_12_15_000200_create_audit_logs_table',1),
(9,'2026_12_16_000100_add_reminders_and_tls_option',1);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(191) NOT NULL,
  `token` varchar(191) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` bigint(20) unsigned NOT NULL,
  `paid_at` date NOT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `method` varchar(20) NOT NULL DEFAULT 'tunai',
  `reference` varchar(191) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `received_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payments_invoice_id_foreign` (`invoice_id`),
  KEY `payments_received_by_foreign` (`received_by`),
  KEY `payments_paid_at_index` (`paid_at`),
  CONSTRAINT `payments_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payments_received_by_foreign` FOREIGN KEY (`received_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=20 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES
(1,1,'2026-07-06',800000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(2,2,'2026-07-11',800000,'transfer',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(3,3,'2026-07-07',800000,'qris',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(4,4,'2026-08-07',800000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(5,5,'2026-08-08',800000,'transfer',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(6,6,'2026-08-08',800000,'qris',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(7,7,'2026-09-10',800000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(8,8,'2026-09-08',800000,'transfer',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(9,9,'2026-09-07',800000,'qris',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(10,10,'2026-10-02',800000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(11,11,'2026-10-04',800000,'transfer',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(12,12,'2026-10-05',800000,'qris',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(13,13,'2026-10-12',900000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(14,14,'2026-11-06',800000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(15,15,'2026-11-06',800000,'transfer',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(16,16,'2026-11-09',800000,'qris',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(17,17,'2026-11-05',900000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(18,18,'2026-12-04',800000,'tunai',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(19,20,'2026-12-05',800000,'qris',NULL,NULL,1,'2026-12-15 12:20:54','2026-12-15 12:20:54');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `rooms` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `name` varchar(191) NOT NULL,
  `floor` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `size` varchar(30) DEFAULT NULL,
  `monthly_rent` bigint(20) unsigned NOT NULL,
  `facilities` text DEFAULT NULL,
  `under_maintenance` tinyint(1) NOT NULL DEFAULT 0,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rooms_code_unique` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `rooms` WRITE;
/*!40000 ALTER TABLE `rooms` DISABLE KEYS */;
INSERT INTO `rooms` VALUES
(1,'K-01','Kamar 1',1,'3x4 m',800000,'Kasur, lemari, meja belajar, kipas angin, kamar mandi dalam, WiFi',0,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(2,'K-02','Kamar 2',1,'3x4 m',800000,'Kasur, lemari, meja belajar, kipas angin, kamar mandi dalam, WiFi',0,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(3,'K-03','Kamar 3',1,'3x4 m',800000,'Kasur, lemari, meja belajar, kipas angin, kamar mandi dalam, WiFi',0,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(4,'K-04','Kamar 4',2,'3x4 m',900000,'Kasur, lemari, meja belajar, kipas angin, kamar mandi dalam, WiFi',0,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(5,'K-05','Kamar 5',2,'3x4 m',900000,'Kasur, lemari, meja belajar, kipas angin, kamar mandi dalam, WiFi',0,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53');
/*!40000 ALTER TABLE `rooms` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `security_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `security_events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `camera_id` bigint(20) unsigned DEFAULT NULL,
  `type` varchar(30) NOT NULL,
  `message` varchar(191) DEFAULT NULL,
  `occurred_at` timestamp NOT NULL,
  `snapshot_path` varchar(191) DEFAULT NULL,
  `payload` longtext DEFAULT NULL,
  `source` varchar(20) NOT NULL DEFAULT 'webhook',
  `acknowledged_at` timestamp NULL DEFAULT NULL,
  `acknowledged_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `security_events_camera_id_foreign` (`camera_id`),
  KEY `security_events_acknowledged_by_foreign` (`acknowledged_by`),
  KEY `security_events_occurred_at_type_index` (`occurred_at`,`type`),
  CONSTRAINT `security_events_acknowledged_by_foreign` FOREIGN KEY (`acknowledged_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `security_events_camera_id_foreign` FOREIGN KEY (`camera_id`) REFERENCES `cameras` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `security_events` WRITE;
/*!40000 ALTER TABLE `security_events` DISABLE KEYS */;
INSERT INTO `security_events` VALUES
(1,1,'motion','Gerakan di gerbang','2026-12-15 11:50:54',NULL,NULL,'webhook',NULL,NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(2,1,'person','Tamu tidak dikenal di gerbang','2026-12-15 09:20:54',NULL,NULL,'webhook',NULL,NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54'),
(3,1,'offline','Kamera parkiran tidak merespons','2026-12-14 12:20:54',NULL,NULL,'webhook',NULL,NULL,'2026-12-15 12:20:54','2026-12-15 12:20:54');
/*!40000 ALTER TABLE `security_events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `id` varchar(191) NOT NULL,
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

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(191) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tenants` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `name` varchar(191) NOT NULL,
  `nik` varchar(32) DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `email` varchar(191) DEFAULT NULL,
  `occupation` varchar(191) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `emergency_contact_name` varchar(191) DEFAULT NULL,
  `emergency_contact_phone` varchar(30) DEFAULT NULL,
  `vehicle_plate` varchar(20) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_user_id_unique` (`user_id`),
  CONSTRAINT `tenants_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES
(1,NULL,'Budi Santoso','3201000000000001','081234567801',NULL,'Mahasiswa','Kota Asal 1','Keluarga Budi Santoso','081299990000','B 1234 XYZ',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(2,NULL,'Siti Rahmawati','3201000000000002','081234567802',NULL,'Karyawan Swasta','Kota Asal 2','Keluarga Siti Rahmawati','081299990001',NULL,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(3,NULL,'Andi Pratama','3201000000000003','081234567803',NULL,'Mahasiswa','Kota Asal 3','Keluarga Andi Pratama','081299990002',NULL,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(4,NULL,'Dewi Lestari','3201000000000004','081234567804',NULL,'Perawat','Kota Asal 4','Keluarga Dewi Lestari','081299990003',NULL,NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53');
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(191) NOT NULL,
  `email` varchar(191) NOT NULL,
  `role` varchar(20) NOT NULL DEFAULT 'admin',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `must_change_password` tinyint(1) NOT NULL DEFAULT 0,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(191) NOT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Pemilik Kos','owner@smartkos.test','owner',1,1,NULL,'$2y$12$NFUuu/8G450pABC8taLKOe3LXiFjrAcuPEuZXIPLhG5Zex4X7ethK',NULL,'2026-12-15 12:20:52','2026-12-15 12:20:52'),
(2,'Admin Kos','admin@smartkos.test','admin',1,1,NULL,'$2y$12$dxRAPPot8kB2QfkMkrRkbOt44xptzDvUllakziJPAu1f8nxP3SOi2',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `utility_bills`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `utility_bills` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `type` varchar(20) NOT NULL,
  `period` varchar(7) NOT NULL,
  `meter_start` decimal(12,2) DEFAULT NULL,
  `meter_end` decimal(12,2) DEFAULT NULL,
  `amount` bigint(20) unsigned NOT NULL,
  `paid_at` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `utility_bills_type_period_unique` (`type`,`period`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `utility_bills` WRITE;
/*!40000 ALTER TABLE `utility_bills` DISABLE KEYS */;
INSERT INTO `utility_bills` VALUES
(1,'listrik','2026-06',12000.00,12454.00,656000,'2026-07-05',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(2,'air','2026-06',3400.00,3477.00,500500,'2026-07-08',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(3,'listrik','2026-07',12454.00,12973.00,750000,'2026-08-05',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(4,'air','2026-07',3477.00,3540.00,409500,'2026-08-08',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(5,'listrik','2026-08',12973.00,13512.00,779000,'2026-09-05',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(6,'air','2026-08',3540.00,3608.00,442000,'2026-09-08',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(7,'listrik','2026-09',13512.00,13951.00,634000,'2026-10-05',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(8,'air','2026-09',3608.00,3666.00,377000,'2026-10-08',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(9,'listrik','2026-10',13951.00,14509.00,806000,'2026-11-05',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(10,'air','2026-10',3666.00,3745.00,513500,'2026-11-08',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(11,'listrik','2026-11',14509.00,15016.00,732000,'2026-12-05',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53'),
(12,'air','2026-11',3745.00,3809.00,416000,'2026-12-08',NULL,'2026-12-15 12:20:53','2026-12-15 12:20:53');
/*!40000 ALTER TABLE `utility_bills` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

