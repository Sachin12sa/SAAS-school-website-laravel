-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for osx10.10 (x86_64)
--
-- Host: localhost    Database: school_website_saas
-- ------------------------------------------------------
-- Server version	10.4.28-MariaDB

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

--
-- Table structure for table `academic_sessions`
--

DROP TABLE IF EXISTS `academic_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `academic_sessions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(20) NOT NULL,
  `label` varchar(100) DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(4) NOT NULL DEFAULT 0,
  `status` tinyint(4) NOT NULL DEFAULT 0,
  `is_delete` tinyint(4) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `academic_sessions_name_unique` (`name`),
  KEY `academic_sessions_created_by_foreign` (`created_by`),
  KEY `academic_sessions_tenant_id_index` (`tenant_id`),
  CONSTRAINT `academic_sessions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `academic_sessions`
--

LOCK TABLES `academic_sessions` WRITE;
/*!40000 ALTER TABLE `academic_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `academic_sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('super_admin','support') NOT NULL DEFAULT 'super_admin',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `admins_email_unique` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'Super Admin','admin@yoursaas.com','$2y$12$dvD80/V2l34x6LDXZeUulOO0s/izJNeGTzYcCpaz/oKwB4RCJY5vK','super_admin','2026-04-18 11:17:32','z3pySu0VdvqITlzbfDWD8xa5cFFY1Eb955wJ5qut5yoORqoIYdJ5IUHIzsHP','2026-04-01 00:55:33','2026-04-18 11:17:32');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admissions`
--

DROP TABLE IF EXISTS `admissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admissions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `student_name` varchar(255) NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT NULL,
  `applying_for_class` varchar(255) NOT NULL,
  `parent_name` varchar(255) NOT NULL,
  `parent_email` varchar(255) NOT NULL,
  `parent_phone` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `message` text DEFAULT NULL,
  `status` enum('pending','reviewing','accepted','rejected') NOT NULL DEFAULT 'pending',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admissions_tenant_id_status_index` (`tenant_id`,`status`),
  CONSTRAINT `admissions_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admissions`
--

LOCK TABLES `admissions` WRITE;
/*!40000 ALTER TABLE `admissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `admissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('home_events_','O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:2:{i:0;O:16:\"App\\Models\\Event\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:6:\"events\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:13:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:19:\"2026-04-30 09:28:50\";s:8:\"end_date\";N;s:11:\"is_featured\";i:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:13:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:19:\"2026-04-30 09:28:50\";s:8:\"end_date\";N;s:11:\"is_featured\";i:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:3:{s:10:\"start_date\";s:8:\"datetime\";s:8:\"end_date\";s:8:\"datetime\";s:11:\"is_featured\";s:7:\"boolean\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:10:{i:0;s:9:\"tenant_id\";i:1;s:5:\"title\";i:2;s:4:\"slug\";i:3;s:11:\"description\";i:4;s:14:\"featured_image\";i:5;s:5:\"venue\";i:6;s:10:\"start_date\";i:7;s:8:\"end_date\";i:8;s:11:\"is_featured\";i:9;s:6:\"status\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:16:\"App\\Models\\Event\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:6:\"events\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:13:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:19:\"2026-04-30 09:28:50\";s:8:\"end_date\";N;s:11:\"is_featured\";i:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:13:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:19:\"2026-04-30 09:28:50\";s:8:\"end_date\";N;s:11:\"is_featured\";i:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:3:{s:10:\"start_date\";s:8:\"datetime\";s:8:\"end_date\";s:8:\"datetime\";s:11:\"is_featured\";s:7:\"boolean\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:10:{i:0;s:9:\"tenant_id\";i:1;s:5:\"title\";i:2;s:4:\"slug\";i:3;s:11:\"description\";i:4;s:14:\"featured_image\";i:5;s:5:\"venue\";i:6;s:10:\"start_date\";i:7;s:8:\"end_date\";i:8;s:11:\"is_featured\";i:9;s:6:\"status\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}',1774953680),('home_events_v2_','a:2:{i:0;a:13:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:27:\"2026-04-30T09:28:50.000000Z\";s:8:\"end_date\";N;s:11:\"is_featured\";b:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}i:1;a:13:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:27:\"2026-04-30T09:28:50.000000Z\";s:8:\"end_date\";N;s:11:\"is_featured\";b:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}}',1774953832),('home_events_v3_','a:2:{i:0;a:13:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:27:\"2026-04-30T09:28:50.000000Z\";s:8:\"end_date\";N;s:11:\"is_featured\";b:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}i:1;a:13:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:5:\"title\";s:15:\"Annual Day 2025\";s:4:\"slug\";s:15:\"annual-day-2025\";s:11:\"description\";s:50:\"Join us for a day of celebration and achievements.\";s:14:\"featured_image\";N;s:5:\"venue\";s:14:\"School Grounds\";s:10:\"start_date\";s:27:\"2026-04-30T09:28:50.000000Z\";s:8:\"end_date\";N;s:11:\"is_featured\";b:1;s:6:\"status\";s:8:\"upcoming\";s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}}',1774954012),('home_news_','O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:2:{i:0;O:19:\"App\\Models\\NewsPost\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:10:\"news_posts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:15:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:9:\"author_id\";N;s:5:\"title\";s:30:\"Welcome to Green Valley School\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:15:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:9:\"author_id\";N;s:5:\"title\";s:30:\"Welcome to Green Valley School\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:12:\"published_at\";s:8:\"datetime\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:1:{s:6:\"author\";N;}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:12:{i:0;s:9:\"tenant_id\";i:1;s:9:\"author_id\";i:2;s:5:\"title\";i:3;s:4:\"slug\";i:4;s:7:\"excerpt\";i:5;s:4:\"body\";i:6;s:14:\"featured_image\";i:7;s:11:\"is_featured\";i:8;s:6:\"status\";i:9;s:12:\"published_at\";i:10;s:10:\"meta_title\";i:11;s:16:\"meta_description\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:19:\"App\\Models\\NewsPost\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:10:\"news_posts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:15:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:9:\"author_id\";N;s:5:\"title\";s:26:\"Welcome to Sunrise Academy\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:15:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:9:\"author_id\";N;s:5:\"title\";s:26:\"Welcome to Sunrise Academy\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:12:\"published_at\";s:8:\"datetime\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:1:{s:6:\"author\";N;}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:12:{i:0;s:9:\"tenant_id\";i:1;s:9:\"author_id\";i:2;s:5:\"title\";i:3;s:4:\"slug\";i:4;s:7:\"excerpt\";i:5;s:4:\"body\";i:6;s:14:\"featured_image\";i:7;s:11:\"is_featured\";i:8;s:6:\"status\";i:9;s:12:\"published_at\";i:10;s:10:\"meta_title\";i:11;s:16:\"meta_description\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}',1774953680),('home_news_v2_','a:2:{i:0;a:17:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:9:\"author_id\";N;s:5:\"title\";s:30:\"Welcome to Green Valley School\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";b:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:6:\"author\";N;s:4:\"tags\";a:0:{}}i:1;a:17:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:9:\"author_id\";N;s:5:\"title\";s:26:\"Welcome to Sunrise Academy\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";b:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:6:\"author\";N;s:4:\"tags\";a:0:{}}}',1774953832),('home_news_v3_','O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:2:{i:0;O:19:\"App\\Models\\NewsPost\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:10:\"news_posts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:15:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:9:\"author_id\";N;s:5:\"title\";s:30:\"Welcome to Green Valley School\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:15:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:9:\"author_id\";N;s:5:\"title\";s:30:\"Welcome to Green Valley School\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:12:\"published_at\";s:8:\"datetime\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:2:{s:6:\"author\";N;s:4:\"tags\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:0:{}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:12:{i:0;s:9:\"tenant_id\";i:1;s:9:\"author_id\";i:2;s:5:\"title\";i:3;s:4:\"slug\";i:4;s:7:\"excerpt\";i:5;s:4:\"body\";i:6;s:14:\"featured_image\";i:7;s:11:\"is_featured\";i:8;s:6:\"status\";i:9;s:12:\"published_at\";i:10;s:10:\"meta_title\";i:11;s:16:\"meta_description\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:19:\"App\\Models\\NewsPost\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:10:\"news_posts\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:15:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:9:\"author_id\";N;s:5:\"title\";s:26:\"Welcome to Sunrise Academy\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:15:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:9:\"author_id\";N;s:5:\"title\";s:26:\"Welcome to Sunrise Academy\";s:4:\"slug\";s:21:\"welcome-to-our-school\";s:7:\"excerpt\";s:49:\"We are thrilled to launch our new school website.\";s:4:\"body\";s:26:\"Full article content here.\";s:14:\"featured_image\";N;s:11:\"is_featured\";i:0;s:6:\"status\";s:9:\"published\";s:12:\"published_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:12:\"published_at\";s:8:\"datetime\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:2:{s:6:\"author\";N;s:4:\"tags\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:0:{}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:12:{i:0;s:9:\"tenant_id\";i:1;s:9:\"author_id\";i:2;s:5:\"title\";i:3;s:4:\"slug\";i:4;s:7:\"excerpt\";i:5;s:4:\"body\";i:6;s:14:\"featured_image\";i:7;s:11:\"is_featured\";i:8;s:6:\"status\";i:9;s:12:\"published_at\";i:10;s:10:\"meta_title\";i:11;s:16:\"meta_description\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}',1774953984),('home_page_','O:15:\"App\\Models\\Page\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:5:\"pages\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:11:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:4:\"slug\";s:4:\"home\";s:5:\"title\";s:4:\"Home\";s:7:\"content\";N;s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"meta_image\";N;s:10:\"is_visible\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:27:47\";s:10:\"updated_at\";s:19:\"2026-03-31 09:27:47\";}s:11:\"\0*\0original\";a:11:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:4:\"slug\";s:4:\"home\";s:5:\"title\";s:4:\"Home\";s:7:\"content\";N;s:10:\"meta_title\";N;s:16:\"meta_description\";N;s:10:\"meta_image\";N;s:10:\"is_visible\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:27:47\";s:10:\"updated_at\";s:19:\"2026-03-31 09:27:47\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:1:{s:10:\"is_visible\";s:7:\"boolean\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:1:{s:13:\"visibleBlocks\";O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:0:{}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:8:{i:0;s:9:\"tenant_id\";i:1;s:4:\"slug\";i:2;s:5:\"title\";i:3;s:7:\"content\";i:4;s:10:\"meta_title\";i:5;s:16:\"meta_description\";i:6;s:10:\"meta_image\";i:7;s:10:\"is_visible\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}',1774953980),('home_teachers_','O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:2:{i:0;O:18:\"App\\Models\\Teacher\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"teachers\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:14:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";i:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:14:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";i:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:10:\"sort_order\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:11:{i:0;s:9:\"tenant_id\";i:1;s:4:\"name\";i:2;s:11:\"designation\";i:3;s:10:\"department\";i:4;s:3:\"bio\";i:5;s:5:\"photo\";i:6;s:5:\"email\";i:7;s:8:\"facebook\";i:8;s:7:\"twitter\";i:9;s:11:\"is_featured\";i:10;s:10:\"sort_order\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:18:\"App\\Models\\Teacher\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:8:\"teachers\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:14:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";i:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:14:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";i:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:10:\"sort_order\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:11:{i:0;s:9:\"tenant_id\";i:1;s:4:\"name\";i:2;s:11:\"designation\";i:3;s:10:\"department\";i:4;s:3:\"bio\";i:5;s:5:\"photo\";i:6;s:5:\"email\";i:7;s:8:\"facebook\";i:8;s:7:\"twitter\";i:9;s:11:\"is_featured\";i:10;s:10:\"sort_order\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}',1774953980),('home_teachers_v2_','a:2:{i:0;a:14:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";b:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}i:1;a:14:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";b:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}}',1774954132),('home_teachers_v3_','a:2:{i:0;a:14:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";b:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}i:1;a:14:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:4:\"name\";s:14:\"Dr. Jane Smith\";s:11:\"designation\";s:9:\"Principal\";s:10:\"department\";s:14:\"Administration\";s:3:\"bio\";s:59:\"Leading our school with 20 years of educational excellence.\";s:5:\"photo\";N;s:5:\"email\";N;s:8:\"facebook\";N;s:7:\"twitter\";N;s:11:\"is_featured\";b:1;s:10:\"sort_order\";i:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}}',1774954312),('home_testimonials_','O:39:\"Illuminate\\Database\\Eloquent\\Collection\":2:{s:8:\"\0*\0items\";a:2:{i:0;O:22:\"App\\Models\\Testimonial\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:12:\"testimonials\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:10:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:10:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:6:\"rating\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:7:{i:0;s:9:\"tenant_id\";i:1;s:11:\"author_name\";i:2;s:12:\"author_title\";i:3;s:6:\"avatar\";i:4;s:7:\"content\";i:5;s:6:\"rating\";i:6;s:11:\"is_featured\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}i:1;O:22:\"App\\Models\\Testimonial\":33:{s:13:\"\0*\0connection\";s:5:\"mysql\";s:8:\"\0*\0table\";s:12:\"testimonials\";s:13:\"\0*\0primaryKey\";s:2:\"id\";s:10:\"\0*\0keyType\";s:3:\"int\";s:12:\"incrementing\";b:1;s:7:\"\0*\0with\";a:0:{}s:12:\"\0*\0withCount\";a:0:{}s:19:\"preventsLazyLoading\";b:0;s:10:\"\0*\0perPage\";i:15;s:6:\"exists\";b:1;s:18:\"wasRecentlyCreated\";b:0;s:28:\"\0*\0escapeWhenCastingToString\";b:0;s:13:\"\0*\0attributes\";a:10:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:11:\"\0*\0original\";a:10:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";i:1;s:10:\"created_at\";s:19:\"2026-03-31 09:28:50\";s:10:\"updated_at\";s:19:\"2026-03-31 09:28:50\";}s:10:\"\0*\0changes\";a:0:{}s:11:\"\0*\0previous\";a:0:{}s:8:\"\0*\0casts\";a:2:{s:11:\"is_featured\";s:7:\"boolean\";s:6:\"rating\";s:7:\"integer\";}s:17:\"\0*\0classCastCache\";a:0:{}s:21:\"\0*\0attributeCastCache\";a:0:{}s:13:\"\0*\0dateFormat\";N;s:10:\"\0*\0appends\";a:0:{}s:19:\"\0*\0dispatchesEvents\";a:0:{}s:14:\"\0*\0observables\";a:0:{}s:12:\"\0*\0relations\";a:0:{}s:10:\"\0*\0touches\";a:0:{}s:27:\"\0*\0relationAutoloadCallback\";N;s:26:\"\0*\0relationAutoloadContext\";N;s:10:\"timestamps\";b:1;s:13:\"usesUniqueIds\";b:0;s:9:\"\0*\0hidden\";a:0:{}s:10:\"\0*\0visible\";a:0:{}s:11:\"\0*\0fillable\";a:7:{i:0;s:9:\"tenant_id\";i:1;s:11:\"author_name\";i:2;s:12:\"author_title\";i:3;s:6:\"avatar\";i:4;s:7:\"content\";i:5;s:6:\"rating\";i:6;s:11:\"is_featured\";}s:10:\"\0*\0guarded\";a:1:{i:0;s:1:\"*\";}}}s:28:\"\0*\0escapeWhenCastingToString\";b:0;}',1774953980),('home_testimonials_v2_','a:2:{i:0;a:10:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";b:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}i:1;a:10:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";b:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}}',1774954132),('home_testimonials_v3_','a:2:{i:0;a:10:{s:2:\"id\";i:1;s:9:\"tenant_id\";s:36:\"56b8b158-9cac-4c7c-95cb-1f1b8ebb7165\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";b:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}i:1;a:10:{s:2:\"id\";i:2;s:9:\"tenant_id\";s:36:\"b16960fc-c685-4724-b6b8-ff55d215ca07\";s:11:\"author_name\";s:14:\"A Happy Parent\";s:12:\"author_title\";s:25:\"Parent of Grade 5 student\";s:6:\"avatar\";N;s:7:\"content\";s:59:\"This school has truly made a difference in my child\'s life.\";s:6:\"rating\";i:5;s:11:\"is_featured\";b:1;s:10:\"created_at\";s:27:\"2026-03-31T09:28:50.000000Z\";s:10:\"updated_at\";s:27:\"2026-03-31T09:28:50.000000Z\";}}',1774954312);
/*!40000 ALTER TABLE `cache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache_locks`
--

DROP TABLE IF EXISTS `cache_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache_locks`
--

LOCK TABLES `cache_locks` WRITE;
/*!40000 ALTER TABLE `cache_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `cache_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `class_sections`
--

DROP TABLE IF EXISTS `class_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `class_id` bigint(20) unsigned NOT NULL,
  `name` varchar(50) NOT NULL,
  `status` tinyint(4) NOT NULL DEFAULT 0 COMMENT '0=Active, 1=Inactive',
  `is_delete` tinyint(4) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_sections_class_id_name_unique` (`class_id`,`name`),
  KEY `class_sections_created_by_foreign` (`created_by`),
  KEY `class_sections_tenant_id_index` (`tenant_id`),
  CONSTRAINT `class_sections_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_sections_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `class_sections`
--

LOCK TABLES `class_sections` WRITE;
/*!40000 ALTER TABLE `class_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `class_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `classes` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `status` tinyint(4) NOT NULL,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `is_delete` tinyint(4) NOT NULL DEFAULT 0 COMMENT '0:No, 1:Yes',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `classes_created_by_foreign` (`created_by`),
  KEY `classes_tenant_id_index` (`tenant_id`),
  CONSTRAINT `classes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `classes`
--

LOCK TABLES `classes` WRITE;
/*!40000 ALTER TABLE `classes` DISABLE KEYS */;
/*!40000 ALTER TABLE `classes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_features`
--

DROP TABLE IF EXISTS `cms_features`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_features` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `btn_text` varchar(255) DEFAULT NULL,
  `btn_url` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_features_tenant_id_index` (`tenant_id`),
  CONSTRAINT `cms_features_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_features`
--

LOCK TABLES `cms_features` WRITE;
/*!40000 ALTER TABLE `cms_features` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_features` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_galleries`
--

DROP TABLE IF EXISTS `cms_galleries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_galleries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `category_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `thumb_image` varchar(255) DEFAULT NULL,
  `show_on_website` tinyint(1) NOT NULL DEFAULT 1,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_galleries_category_id_foreign` (`category_id`),
  KEY `cms_galleries_tenant_id_index` (`tenant_id`),
  CONSTRAINT `cms_galleries_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `cms_gallery_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cms_galleries_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_galleries`
--

LOCK TABLES `cms_galleries` WRITE;
/*!40000 ALTER TABLE `cms_galleries` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_galleries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_gallery_categories`
--

DROP TABLE IF EXISTS `cms_gallery_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_gallery_categories` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_gallery_categories_tenant_id_index` (`tenant_id`),
  CONSTRAINT `cms_gallery_categories_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_gallery_categories`
--

LOCK TABLES `cms_gallery_categories` WRITE;
/*!40000 ALTER TABLE `cms_gallery_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_gallery_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_gallery_images`
--

DROP TABLE IF EXISTS `cms_gallery_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_gallery_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `gallery_id` bigint(20) unsigned NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_gallery_images_gallery_id_foreign` (`gallery_id`),
  KEY `cms_gallery_images_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `cms_gallery_images_gallery_id_foreign` FOREIGN KEY (`gallery_id`) REFERENCES `cms_galleries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cms_gallery_images_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_gallery_images`
--

LOCK TABLES `cms_gallery_images` WRITE;
/*!40000 ALTER TABLE `cms_gallery_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_gallery_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_menus`
--

DROP TABLE IF EXISTS `cms_menus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_menus` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `menu_type` enum('system','custom') NOT NULL DEFAULT 'system',
  `title` varchar(255) NOT NULL,
  `position` int(11) NOT NULL DEFAULT 0,
  `publish` tinyint(1) NOT NULL DEFAULT 1,
  `target_new_window` tinyint(1) NOT NULL DEFAULT 0,
  `is_external` tinyint(1) NOT NULL DEFAULT 0,
  `external_link` varchar(255) DEFAULT NULL,
  `route_name` varchar(255) DEFAULT NULL,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_menus_parent_id_foreign` (`parent_id`),
  KEY `cms_menus_tenant_id_position_index` (`tenant_id`,`position`),
  CONSTRAINT `cms_menus_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `cms_menus` (`id`) ON DELETE SET NULL,
  CONSTRAINT `cms_menus_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_menus`
--

LOCK TABLES `cms_menus` WRITE;
/*!40000 ALTER TABLE `cms_menus` DISABLE KEYS */;
INSERT INTO `cms_menus` VALUES (1,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Home',1,1,0,0,NULL,'home',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(2,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Teachers',2,1,0,0,NULL,'teachers',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(3,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Events',3,1,0,0,NULL,'events',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(4,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','About Us',4,1,0,0,NULL,'about',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(5,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','FAQ',5,1,0,0,NULL,'faq',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(6,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Online Admission',6,1,0,0,NULL,'admission',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(7,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Gallery',7,1,0,0,NULL,'gallery',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(8,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','News',8,1,0,0,NULL,'news',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(9,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Contact Us',13,1,0,0,NULL,'contact',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(10,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Pages',9,1,0,0,NULL,'pages',NULL,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(11,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Admit Card',0,1,0,0,NULL,'admit-card',10,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(12,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Exam Results',0,1,0,0,NULL,'exam-results',10,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(13,'d2689d50-2bf8-4050-97bb-0d46f757699c','system','Certificates',0,1,0,0,NULL,'certificates',10,'2026-04-17 03:28:55','2026-04-17 03:28:55'),(14,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Home',1,1,0,0,NULL,'home',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(15,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Teachers',2,1,0,0,NULL,'teachers',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(16,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Events',3,1,0,0,NULL,'events',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(17,'af2d6564-1bc1-455c-9421-0a25d41311db','system','About Us',4,1,0,0,NULL,'about',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(18,'af2d6564-1bc1-455c-9421-0a25d41311db','system','FAQ',5,1,0,0,NULL,'faq',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(19,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Online Admission',6,1,0,0,NULL,'admission',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(20,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Gallery',7,1,0,0,NULL,'gallery',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(21,'af2d6564-1bc1-455c-9421-0a25d41311db','system','News',8,1,0,0,NULL,'news',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(22,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Contact Us',13,1,0,0,NULL,'contact',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(23,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Pages',9,1,0,0,NULL,'pages',NULL,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(24,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Admit Card',0,1,0,0,NULL,'admit-card',23,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(25,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Exam Results',0,1,0,0,NULL,'exam-results',23,'2026-04-17 03:32:30','2026-04-17 03:32:30'),(26,'af2d6564-1bc1-455c-9421-0a25d41311db','system','Certificates',0,1,0,0,NULL,'certificates',23,'2026-04-17 03:32:30','2026-04-17 03:32:30');
/*!40000 ALTER TABLE `cms_menus` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_page_sections`
--

DROP TABLE IF EXISTS `cms_page_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_page_sections` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `page_slug` varchar(60) NOT NULL,
  `section_key` varchar(60) NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cms_page_sections_tenant_id_page_slug_section_key_unique` (`tenant_id`,`page_slug`,`section_key`),
  KEY `cms_page_sections_tenant_id_page_slug_index` (`tenant_id`,`page_slug`),
  CONSTRAINT `cms_page_sections_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_page_sections`
--

LOCK TABLES `cms_page_sections` WRITE;
/*!40000 ALTER TABLE `cms_page_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_page_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_services`
--

DROP TABLE IF EXISTS `cms_services`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_services` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `icon` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_services_tenant_id_index` (`tenant_id`),
  CONSTRAINT `cms_services_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_services`
--

LOCK TABLES `cms_services` WRITE;
/*!40000 ALTER TABLE `cms_services` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_services` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_sliders`
--

DROP TABLE IF EXISTS `cms_sliders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_sliders` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `btn_text_1` varchar(255) DEFAULT NULL,
  `btn_url_1` varchar(255) DEFAULT NULL,
  `btn_text_2` varchar(255) DEFAULT NULL,
  `btn_url_2` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `position` enum('left','right') NOT NULL DEFAULT 'left',
  `photo` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cms_sliders_tenant_id_index` (`tenant_id`),
  CONSTRAINT `cms_sliders_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cms_sliders`
--

LOCK TABLES `cms_sliders` WRITE;
/*!40000 ALTER TABLE `cms_sliders` DISABLE KEYS */;
/*!40000 ALTER TABLE `cms_sliders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contacts`
--

DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contacts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(255) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `contacts_tenant_id_is_read_index` (`tenant_id`,`is_read`),
  CONSTRAINT `contacts_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contacts`
--

LOCK TABLES `contacts` WRITE;
/*!40000 ALTER TABLE `contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `contacts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `custom_domains`
--

DROP TABLE IF EXISTS `custom_domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_domains` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `origin_url` varchar(255) NOT NULL,
  `custom_domain` varchar(255) NOT NULL,
  `domain_type` enum('domain','subdomain') NOT NULL DEFAULT 'subdomain',
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `custom_domains`
--

LOCK TABLES `custom_domains` WRITE;
/*!40000 ALTER TABLE `custom_domains` DISABLE KEYS */;
/*!40000 ALTER TABLE `custom_domains` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `domains`
--

DROP TABLE IF EXISTS `domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `domains` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `domain` varchar(255) NOT NULL,
  `tenant_id` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `domains_domain_unique` (`domain`),
  KEY `domains_tenant_id_foreign` (`tenant_id`),
  CONSTRAINT `domains_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `domains`
--

LOCK TABLES `domains` WRITE;
/*!40000 ALTER TABLE `domains` DISABLE KEYS */;
INSERT INTO `domains` VALUES (8,'madane.yoursaas.test','d2689d50-2bf8-4050-97bb-0d46f757699c','2026-04-13 00:44:58','2026-04-13 00:44:58'),(9,'sss.yoursaas.test','af2d6564-1bc1-455c-9421-0a25d41311db','2026-04-14 02:54:13','2026-04-14 02:54:13'),(10,'exoamle.yoursaas.test','73d81be1-c9e5-4976-bb3a-cdc8f945960b','2026-04-14 03:00:44','2026-04-14 03:00:44');
/*!40000 ALTER TABLE `domains` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `events` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `description` longtext DEFAULT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `venue` varchar(255) DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('upcoming','ongoing','completed','cancelled') NOT NULL DEFAULT 'upcoming',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `events_tenant_id_slug_unique` (`tenant_id`,`slug`),
  KEY `events_tenant_id_start_date_status_index` (`tenant_id`,`start_date`,`status`),
  CONSTRAINT `events_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` text NOT NULL,
  `queue` text NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `failed_jobs`
--

LOCK TABLES `failed_jobs` WRITE;
/*!40000 ALTER TABLE `failed_jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `failed_jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `faqs`
--

DROP TABLE IF EXISTS `faqs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faqs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `question` varchar(255) NOT NULL,
  `answer` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `faqs_tenant_id_sort_order_index` (`tenant_id`,`sort_order`),
  CONSTRAINT `faqs_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faqs`
--

LOCK TABLES `faqs` WRITE;
/*!40000 ALTER TABLE `faqs` DISABLE KEYS */;
/*!40000 ALTER TABLE `faqs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `galleries`
--

DROP TABLE IF EXISTS `galleries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `galleries` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `galleries_tenant_id_index` (`tenant_id`),
  CONSTRAINT `galleries_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `galleries`
--

LOCK TABLES `galleries` WRITE;
/*!40000 ALTER TABLE `galleries` DISABLE KEYS */;
/*!40000 ALTER TABLE `galleries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `gallery_images`
--

DROP TABLE IF EXISTS `gallery_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `gallery_images` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `gallery_id` bigint(20) unsigned NOT NULL,
  `tenant_id` varchar(255) NOT NULL,
  `caption` varchar(255) DEFAULT NULL,
  `image_path` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `gallery_images_tenant_id_foreign` (`tenant_id`),
  KEY `gallery_images_gallery_id_sort_order_index` (`gallery_id`,`sort_order`),
  CONSTRAINT `gallery_images_gallery_id_foreign` FOREIGN KEY (`gallery_id`) REFERENCES `galleries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `gallery_images_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `gallery_images`
--

LOCK TABLES `gallery_images` WRITE;
/*!40000 ALTER TABLE `gallery_images` DISABLE KEYS */;
/*!40000 ALTER TABLE `gallery_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `global_broadcasts`
--

DROP TABLE IF EXISTS `global_broadcasts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `global_broadcasts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `severity` enum('info','warning','danger') NOT NULL DEFAULT 'info',
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `global_broadcasts`
--

LOCK TABLES `global_broadcasts` WRITE;
/*!40000 ALTER TABLE `global_broadcasts` DISABLE KEYS */;
/*!40000 ALTER TABLE `global_broadcasts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impersonation_logs`
--

DROP TABLE IF EXISTS `impersonation_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impersonation_logs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `super_admin_id` bigint(20) unsigned NOT NULL,
  `super_admin_name` varchar(255) NOT NULL,
  `tenant_id` varchar(255) NOT NULL,
  `tenant_name` varchar(255) NOT NULL,
  `impersonated_user_id` bigint(20) unsigned DEFAULT NULL,
  `impersonated_user_name` varchar(255) DEFAULT NULL,
  `reason` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `ended_at` timestamp NULL DEFAULT NULL,
  `duration_seconds` int(10) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `impersonation_logs_super_admin_id_foreign` (`super_admin_id`),
  CONSTRAINT `impersonation_logs_super_admin_id_foreign` FOREIGN KEY (`super_admin_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `impersonation_logs`
--

LOCK TABLES `impersonation_logs` WRITE;
/*!40000 ALTER TABLE `impersonation_logs` DISABLE KEYS */;
INSERT INTO `impersonation_logs` VALUES (1,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','making student correction','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-17 10:44:47','2026-04-17 04:59:47',49),(2,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','to improve','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-17 14:12:35','2026-04-17 08:27:35',7),(3,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','issue: i have issue rerel eifdjlds fkldshflsfewrewr','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-17 14:13:39','2026-04-17 08:28:39',13),(4,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','Dolorum ipsum blanditiis placeat in voluptatem porro saepe tenetur quas similique aperiam neque quia sequi quibusdam mollit consequatur: Sint corrupti consequatur neque non odio','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 14:13:25','2026-04-18 08:28:25',9),(5,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','to change settinf','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:09:37','2026-04-18 10:24:37',7),(6,1,'Super Admin','af2d6564-1bc1-455c-9421-0a25d41311db','SSS',33,'Sachin','to chaneg ew','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:09:55','2026-04-18 10:24:55',11),(7,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdfddadfdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:10:08','2026-04-18 10:25:08',9),(8,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdfdsfsdfdsfdsa','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:10:59','2026-04-18 10:25:59',19),(9,1,'Super Admin','af2d6564-1bc1-455c-9421-0a25d41311db','SSS',33,'Sachin','asdsadsdsdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:11:16','2026-04-18 10:26:16',12),(10,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','asdsadasds','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:12:37','2026-04-18 10:27:37',67),(11,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','sdsdasddasdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:31:09',NULL,NULL),(12,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdasdasdsads','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:31:27',NULL,NULL),(13,1,'Super Admin','af2d6564-1bc1-455c-9421-0a25d41311db','SSS',33,'Sachin','sadsdsdsds','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:32:47',NULL,NULL),(14,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdddfdfdsfdf','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:29:51','2026-04-18 10:44:51',3),(15,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','dfasdfdfdsfdsfd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:30:08','2026-04-18 10:45:08',12),(16,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','asdsdsddsfdsf','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:30:34','2026-04-18 10:45:34',19),(17,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','Ducimus qui et in aut qui et non dolore beatae sint eiusmod et dolorem amet laborum Assumenda aut culpa illum: Earum enim eum dolorum occaecat at aut pariatur','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:30:49','2026-04-18 10:45:49',3),(18,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdsdsdsdsdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:47:23',NULL,NULL);
/*!40000 ALTER TABLE `impersonation_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impersonation_requests`
--

DROP TABLE IF EXISTS `impersonation_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impersonation_requests` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `tenant_name` varchar(255) NOT NULL,
  `requested_by_user_id` bigint(20) unsigned NOT NULL,
  `requested_by_name` varchar(255) NOT NULL,
  `issue_title` varchar(255) NOT NULL,
  `issue_description` text NOT NULL,
  `status` enum('pending','approved','rejected','completed','expired') NOT NULL DEFAULT 'pending',
  `handled_by_admin_id` bigint(20) unsigned DEFAULT NULL,
  `handled_by_admin_name` varchar(255) DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `rejection_note` text DEFAULT NULL,
  `impersonation_log_id` bigint(20) unsigned DEFAULT NULL,
  `expires_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `impersonation_requests`
--

LOCK TABLES `impersonation_requests` WRITE;
/*!40000 ALTER TABLE `impersonation_requests` DISABLE KEYS */;
INSERT INTO `impersonation_requests` VALUES (1,'d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','issue','i have issue rerel eifdjlds fkldshflsfewrewr','completed',1,'Super Admin','2026-04-17 08:28:26',NULL,3,'2026-04-18 08:27:55','2026-04-17 08:27:55','2026-04-17 08:28:39'),(2,'d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','Dolorum ipsum blanditiis placeat in voluptatem porro saepe tenetur quas similique aperiam neque quia sequi quibusdam mollit consequatur','Sint corrupti consequatur neque non odio','completed',1,'Super Admin','2026-04-18 08:28:16',NULL,4,'2026-04-19 08:27:57','2026-04-18 08:27:57','2026-04-18 08:28:25'),(3,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','Ducimus qui et in aut qui et non dolore beatae sint eiusmod et dolorem amet laborum Assumenda aut culpa illum','Earum enim eum dolorum occaecat at aut pariatur','completed',1,'Super Admin','2026-04-18 10:45:46',NULL,17,'2026-04-19 10:45:22','2026-04-18 10:45:22','2026-04-18 10:45:49');
/*!40000 ALTER TABLE `impersonation_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

--
-- Dumping data for table `job_batches`
--

LOCK TABLES `job_batches` WRITE;
/*!40000 ALTER TABLE `job_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menu_items`
--

DROP TABLE IF EXISTS `menu_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menu_items` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` bigint(20) unsigned NOT NULL,
  `tenant_id` varchar(255) NOT NULL,
  `title` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `target` enum('_self','_blank') NOT NULL DEFAULT '_self',
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `menu_items_menu_id_foreign` (`menu_id`),
  KEY `menu_items_parent_id_foreign` (`parent_id`),
  KEY `menu_items_tenant_id_menu_id_index` (`tenant_id`,`menu_id`),
  CONSTRAINT `menu_items_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `menus` (`id`) ON DELETE CASCADE,
  CONSTRAINT `menu_items_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `menu_items` (`id`) ON DELETE SET NULL,
  CONSTRAINT `menu_items_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=43 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menu_items`
--

LOCK TABLES `menu_items` WRITE;
/*!40000 ALTER TABLE `menu_items` DISABLE KEYS */;
INSERT INTO `menu_items` VALUES (28,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','About','/about','_self',NULL,0,'2026-04-13 00:44:58','2026-04-13 00:44:58'),(29,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','News','/news','_self',NULL,1,'2026-04-13 00:44:58','2026-04-13 00:44:58'),(30,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Events','/events','_self',NULL,2,'2026-04-13 00:44:58','2026-04-13 00:44:58'),(31,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Teachers','/teachers','_self',NULL,3,'2026-04-13 00:44:58','2026-04-13 00:44:58'),(32,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Contact','/contact','_self',NULL,4,'2026-04-13 00:44:58','2026-04-13 00:44:58'),(33,7,'af2d6564-1bc1-455c-9421-0a25d41311db','About','/about','_self',NULL,0,'2026-04-14 02:54:13','2026-04-14 02:54:13'),(34,7,'af2d6564-1bc1-455c-9421-0a25d41311db','News','/news','_self',NULL,1,'2026-04-14 02:54:13','2026-04-14 02:54:13'),(35,7,'af2d6564-1bc1-455c-9421-0a25d41311db','Events','/events','_self',NULL,2,'2026-04-14 02:54:13','2026-04-14 02:54:13'),(36,7,'af2d6564-1bc1-455c-9421-0a25d41311db','Teachers','/teachers','_self',NULL,3,'2026-04-14 02:54:13','2026-04-14 02:54:13'),(37,7,'af2d6564-1bc1-455c-9421-0a25d41311db','Contact','/contact','_self',NULL,4,'2026-04-14 02:54:13','2026-04-14 02:54:13'),(38,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','About','/about','_self',NULL,0,'2026-04-14 03:00:45','2026-04-14 03:00:45'),(39,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','News','/news','_self',NULL,1,'2026-04-14 03:00:45','2026-04-14 03:00:45'),(40,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','Events','/events','_self',NULL,2,'2026-04-14 03:00:45','2026-04-14 03:00:45'),(41,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','Teachers','/teachers','_self',NULL,3,'2026-04-14 03:00:45','2026-04-14 03:00:45'),(42,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','Contact','/contact','_self',NULL,4,'2026-04-14 03:00:45','2026-04-14 03:00:45');
/*!40000 ALTER TABLE `menu_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menus`
--

DROP TABLE IF EXISTS `menus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menus` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `location` enum('header','footer','sidebar') NOT NULL DEFAULT 'header',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `menus_tenant_id_index` (`tenant_id`),
  CONSTRAINT `menus_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `menus`
--

LOCK TABLES `menus` WRITE;
/*!40000 ALTER TABLE `menus` DISABLE KEYS */;
INSERT INTO `menus` VALUES (6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Main Menu','header',1,'2026-04-13 00:44:58','2026-04-13 00:44:58'),(7,'af2d6564-1bc1-455c-9421-0a25d41311db','Main Menu','header',1,'2026-04-14 02:54:13','2026-04-14 02:54:13'),(8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','Main Menu','header',1,'2026-04-14 03:00:45','2026-04-14 03:00:45');
/*!40000 ALTER TABLE `menus` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=51 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2019_09_15_000010_create_tenants_table',1),(5,'2019_09_15_000020_create_domains_table',1),(6,'2026_03_31_081727_create_site_settings_table',2),(7,'2026_03_31_081838_create_menus_table',2),(8,'2026_03_31_081904_create_menu_items_table',2),(9,'2026_03_31_081927_create_pages_table',2),(10,'2026_03_31_081948_create_page_blocks_table',2),(11,'2026_03_31_082008_create_tags_table',2),(12,'2026_03_31_082030_create_news_posts_table',2),(13,'2026_03_31_082054_create_events_table',2),(14,'2026_03_31_082116_create_teachers_table',2),(15,'2026_03_31_082133_create_faqs_table',2),(16,'2026_03_31_082150_create_galleries_table',2),(17,'2026_03_31_082208_create_testimonials_table',2),(18,'2026_03_31_082231_create_admissions_table',2),(19,'2026_03_31_082313_create_contacts_table',2),(20,'2026_03_31_082731_update_users_table_add_tenant_fields',3),(21,'2026_03_31_082950_add_profile_fields_to_users_table',4),(22,'2026_03_31_160101_create_plans_table',5),(23,'2026_04_01_061902_create_admins_table',6),(24,'2026_04_12_095409_add_sms_fields_to_users_table',7),(25,'2026_04_12_095436_create_tenant_features_table',7),(26,'2026_04_12_095453_add_features_to_plans_table',8),(27,'2026_04_14_094541_create_classes_table',9),(28,'2026_04_14_092809_create_academic_sessions_table',10),(29,'2026_04_14_095005_create_section_table',11),(30,'2026_04_15_052328_create_academic_sessions_table',12),(31,'2026_04_15_053216_correct_academic_session_tenent_id_unique_table',13),(32,'2026_04_16_083309_fix_tenant_scope_on_classes_and_sections',14),(33,'2026_04_16_120000_create_global_broadcasts_table',15),(34,'2026_04_16_143652_update_plans_add_subscription_fields',16),(35,'2026_04_16_143906_update_tenants_add_subscription_fields',16),(36,'2026_04_16_144004_create_subscription_transactions_table',16),(37,'2026_04_16_144043_create_custom_domains_table',16),(38,'2026_04_16_144110_create_platform_settings_table',17),(39,'2026_04_17_100000_create_cms_menus_table',18),(40,'2026_04_17_100001_create_cms_page_sections_table',18),(41,'2026_04_17_100010_create_cms_sliders_table',18),(42,'2026_04_17_100011_create_cms_features_table',18),(43,'2026_04_17_100012_create_cms_services_table',18),(44,'2026_04_17_100013_create_cms_gallery_categories_table',18),(45,'2026_04_17_100014_create_cms_galleries_table',18),(46,'2026_04_17_100015_add_cms_fields_to_pages_table',18),(47,'2026_04_17_100016_add_surname_to_testimonials_table',18),(48,'2026_04_17_100017_add_show_on_website_to_news_posts_table',18),(49,'2026_04_17_200000_create_impersonation_logs_table',19),(50,'2026_04_17_200001_create_impersonation_requests_table',20);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news_post_tag`
--

DROP TABLE IF EXISTS `news_post_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news_post_tag` (
  `news_post_id` bigint(20) unsigned NOT NULL,
  `tag_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`news_post_id`,`tag_id`),
  KEY `news_post_tag_tag_id_foreign` (`tag_id`),
  CONSTRAINT `news_post_tag_news_post_id_foreign` FOREIGN KEY (`news_post_id`) REFERENCES `news_posts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `news_post_tag_tag_id_foreign` FOREIGN KEY (`tag_id`) REFERENCES `tags` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news_post_tag`
--

LOCK TABLES `news_post_tag` WRITE;
/*!40000 ALTER TABLE `news_post_tag` DISABLE KEYS */;
/*!40000 ALTER TABLE `news_post_tag` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news_posts`
--

DROP TABLE IF EXISTS `news_posts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news_posts` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `author_id` bigint(20) unsigned DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `excerpt` text DEFAULT NULL,
  `body` longtext NOT NULL,
  `featured_image` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `status` enum('draft','published') NOT NULL DEFAULT 'draft',
  `show_on_website` tinyint(1) NOT NULL DEFAULT 1,
  `published_at` timestamp NULL DEFAULT NULL,
  `news_date` date DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `news_posts_tenant_id_slug_unique` (`tenant_id`,`slug`),
  KEY `news_posts_author_id_foreign` (`author_id`),
  KEY `news_posts_tenant_id_status_published_at_index` (`tenant_id`,`status`,`published_at`),
  CONSTRAINT `news_posts_author_id_foreign` FOREIGN KEY (`author_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `news_posts_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `news_posts`
--

LOCK TABLES `news_posts` WRITE;
/*!40000 ALTER TABLE `news_posts` DISABLE KEYS */;
/*!40000 ALTER TABLE `news_posts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `page_blocks`
--

DROP TABLE IF EXISTS `page_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `page_blocks` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `page_id` bigint(20) unsigned NOT NULL,
  `tenant_id` varchar(255) NOT NULL,
  `type` enum('hero','feature','text','gallery','cta','stats','testimonials','map') NOT NULL DEFAULT 'text',
  `title` varchar(255) DEFAULT NULL,
  `content` longtext DEFAULT NULL,
  `image_path` varchar(255) DEFAULT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`settings`)),
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `page_blocks_page_id_foreign` (`page_id`),
  KEY `page_blocks_tenant_id_page_id_index` (`tenant_id`,`page_id`),
  CONSTRAINT `page_blocks_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `page_blocks_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `page_blocks`
--

LOCK TABLES `page_blocks` WRITE;
/*!40000 ALTER TABLE `page_blocks` DISABLE KEYS */;
/*!40000 ALTER TABLE `page_blocks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pages` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `menu_id` bigint(20) unsigned DEFAULT NULL,
  `slug` varchar(255) NOT NULL,
  `url` varchar(255) DEFAULT NULL,
  `title` varchar(255) NOT NULL,
  `content` longtext DEFAULT NULL,
  `meta_title` varchar(255) DEFAULT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_image` varchar(255) DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `banner_photo` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pages_tenant_id_slug_unique` (`tenant_id`,`slug`),
  KEY `pages_tenant_id_index` (`tenant_id`),
  KEY `pages_menu_id_foreign` (`menu_id`),
  CONSTRAINT `pages_menu_id_foreign` FOREIGN KEY (`menu_id`) REFERENCES `cms_menus` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pages_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pages`
--

LOCK TABLES `pages` WRITE;
/*!40000 ALTER TABLE `pages` DISABLE KEYS */;
INSERT INTO `pages` VALUES (7,'d2689d50-2bf8-4050-97bb-0d46f757699c',NULL,'home',NULL,'Home',NULL,NULL,NULL,NULL,1,NULL,'2026-04-13 00:44:58','2026-04-13 00:44:58'),(8,'af2d6564-1bc1-455c-9421-0a25d41311db',NULL,'home',NULL,'Home',NULL,NULL,NULL,NULL,1,NULL,'2026-04-14 02:54:13','2026-04-14 02:54:13'),(9,'73d81be1-c9e5-4976-bb3a-cdc8f945960b',NULL,'home',NULL,'Home',NULL,NULL,NULL,NULL,1,NULL,'2026-04-14 03:00:45','2026-04-14 03:00:45');
/*!40000 ALTER TABLE `pages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `password_reset_tokens`
--

DROP TABLE IF EXISTS `password_reset_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `password_reset_tokens`
--

LOCK TABLES `password_reset_tokens` WRITE;
/*!40000 ALTER TABLE `password_reset_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_reset_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plans`
--

DROP TABLE IF EXISTS `plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plans` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `stripe_price_id` varchar(255) DEFAULT NULL,
  `khalti_product_id` varchar(255) DEFAULT NULL,
  `price` decimal(8,2) NOT NULL,
  `discount` decimal(8,2) NOT NULL DEFAULT 0.00,
  `student_limit` int(11) NOT NULL DEFAULT 0,
  `parents_limit` int(11) NOT NULL DEFAULT 0,
  `staff_limit` int(11) NOT NULL DEFAULT 0,
  `teacher_limit` int(11) NOT NULL DEFAULT 0,
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `currency` varchar(255) NOT NULL DEFAULT 'NPR',
  `interval` varchar(255) NOT NULL DEFAULT 'month',
  `period_type` enum('days','months','years','lifetime') NOT NULL DEFAULT 'months',
  `period_value` int(11) NOT NULL DEFAULT 1,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `is_recommended` tinyint(1) NOT NULL DEFAULT 0,
  `is_free_trial` tinyint(1) NOT NULL DEFAULT 0,
  `show_website` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_slug_unique` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plans`
--

LOCK TABLES `plans` WRITE;
/*!40000 ALTER TABLE `plans` DISABLE KEYS */;
INSERT INTO `plans` VALUES (1,'Trial','trial',NULL,NULL,0.00,0.00,0,0,0,0,NULL,'NPR','month','months',1,1,0,0,1,'2026-04-01 00:55:33','2026-04-01 00:55:33'),(2,'Basic','basic',NULL,NULL,1999.00,0.00,0,0,0,0,NULL,'NPR','month','months',1,1,0,0,1,'2026-04-01 00:55:33','2026-04-01 00:55:33'),(3,'Pro','pro',NULL,NULL,3999.00,0.00,0,0,0,0,NULL,'NPR','month','months',1,1,0,0,1,'2026-04-01 00:55:33','2026-04-01 00:55:33');
/*!40000 ALTER TABLE `plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `platform_settings`
--

DROP TABLE IF EXISTS `platform_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `platform_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) NOT NULL,
  `value` text DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `platform_settings_key_unique` (`key`)
) ENGINE=InnoDB AUTO_INCREMENT=12 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `platform_settings`
--

LOCK TABLES `platform_settings` WRITE;
/*!40000 ALTER TABLE `platform_settings` DISABLE KEYS */;
INSERT INTO `platform_settings` VALUES (1,'auto_approve_subscription','yes','2026-04-16 09:02:49','2026-04-16 09:02:49'),(2,'google_captcha_status','disable','2026-04-16 09:02:49','2026-04-16 09:02:49'),(3,'offline_payments','enabled','2026-04-16 09:02:49','2026-04-16 09:02:49'),(4,'expired_alert','yes','2026-04-16 09:02:49','2026-04-16 09:02:49'),(5,'expired_alert_days','7','2026-04-16 09:02:49','2026-04-16 09:02:49'),(6,'expired_reminder_message','Your school subscription will expire in {days} days.','2026-04-16 09:02:49','2026-04-16 09:02:49'),(7,'expired_message','Your school subscription has already expired. Please renew the subscription.','2026-04-16 09:02:49','2026-04-16 09:02:49'),(8,'site_title','VidyaSetu — Bridge of Education','2026-04-16 09:02:49','2026-04-16 09:02:49'),(9,'meta_keywords','School management, SaaS, School system','2026-04-16 09:02:49','2026-04-16 09:02:49'),(10,'meta_description','','2026-04-16 09:02:49','2026-04-16 09:02:49'),(11,'google_analytics','','2026-04-16 09:02:49','2026-04-16 09:02:49');
/*!40000 ALTER TABLE `platform_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promotion_rules`
--

DROP TABLE IF EXISTS `promotion_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `promotion_rules` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `from_session_id` bigint(20) unsigned NOT NULL,
  `to_session_id` bigint(20) unsigned NOT NULL,
  `from_class_id` bigint(20) unsigned NOT NULL,
  `to_class_id` bigint(20) unsigned DEFAULT NULL,
  `is_final_class` tinyint(4) NOT NULL DEFAULT 0,
  `created_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unique_promotion_rule` (`from_session_id`,`to_session_id`,`from_class_id`),
  KEY `promotion_rules_to_session_id_foreign` (`to_session_id`),
  KEY `promotion_rules_from_class_id_foreign` (`from_class_id`),
  KEY `promotion_rules_to_class_id_foreign` (`to_class_id`),
  KEY `promotion_rules_created_by_foreign` (`created_by`),
  KEY `promotion_rules_tenant_id_index` (`tenant_id`),
  CONSTRAINT `promotion_rules_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `promotion_rules_from_class_id_foreign` FOREIGN KEY (`from_class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `promotion_rules_from_session_id_foreign` FOREIGN KEY (`from_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `promotion_rules_to_class_id_foreign` FOREIGN KEY (`to_class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `promotion_rules_to_session_id_foreign` FOREIGN KEY (`to_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `promotion_rules`
--

LOCK TABLES `promotion_rules` WRITE;
/*!40000 ALTER TABLE `promotion_rules` DISABLE KEYS */;
/*!40000 ALTER TABLE `promotion_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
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

--
-- Dumping data for table `sessions`
--

LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `site_settings`
--

DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `site_settings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `key` varchar(255) NOT NULL,
  `value` longtext DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `site_settings_tenant_id_key_unique` (`tenant_id`,`key`),
  KEY `site_settings_tenant_id_index` (`tenant_id`),
  CONSTRAINT `site_settings_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=107 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `site_settings`
--

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
INSERT INTO `site_settings` VALUES (74,'d2689d50-2bf8-4050-97bb-0d46f757699c','school_name','Madane Danda Secondary School','2026-04-13 00:44:58','2026-04-15 23:35:35'),(75,'d2689d50-2bf8-4050-97bb-0d46f757699c','school_email','adhikari@gmail.com','2026-04-13 00:44:58','2026-04-13 00:44:58'),(76,'d2689d50-2bf8-4050-97bb-0d46f757699c','admission_open','true','2026-04-13 00:44:58','2026-04-13 00:44:58'),(77,'d2689d50-2bf8-4050-97bb-0d46f757699c','primary_color','#0d2545','2026-04-13 00:44:58','2026-04-13 00:44:58'),(78,'d2689d50-2bf8-4050-97bb-0d46f757699c','secondary_color','#c8922a','2026-04-13 00:44:58','2026-04-13 00:44:58'),(79,'af2d6564-1bc1-455c-9421-0a25d41311db','school_name','SSS','2026-04-14 02:54:13','2026-04-14 02:54:13'),(80,'af2d6564-1bc1-455c-9421-0a25d41311db','school_email','admin1@gmail.com','2026-04-14 02:54:13','2026-04-14 02:54:13'),(81,'af2d6564-1bc1-455c-9421-0a25d41311db','admission_open','true','2026-04-14 02:54:13','2026-04-14 02:54:13'),(82,'af2d6564-1bc1-455c-9421-0a25d41311db','primary_color','#0d2545','2026-04-14 02:54:13','2026-04-14 02:54:13'),(83,'af2d6564-1bc1-455c-9421-0a25d41311db','secondary_color','#c8922a','2026-04-14 02:54:13','2026-04-14 02:54:13'),(84,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','school_name','example','2026-04-14 03:00:44','2026-04-14 03:00:44'),(85,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','school_email','example@gmail.com','2026-04-14 03:00:44','2026-04-14 03:00:44'),(86,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','admission_open','true','2026-04-14 03:00:44','2026-04-14 03:00:44'),(87,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','primary_color','#0d2545','2026-04-14 03:00:44','2026-04-14 03:00:44'),(88,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','secondary_color','#c8922a','2026-04-14 03:00:44','2026-04-14 03:00:44'),(89,'d2689d50-2bf8-4050-97bb-0d46f757699c','school_tagline','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(90,'d2689d50-2bf8-4050-97bb-0d46f757699c','school_phone','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(91,'d2689d50-2bf8-4050-97bb-0d46f757699c','school_address','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(92,'d2689d50-2bf8-4050-97bb-0d46f757699c','facebook','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(93,'d2689d50-2bf8-4050-97bb-0d46f757699c','twitter','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(94,'d2689d50-2bf8-4050-97bb-0d46f757699c','instagram','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(95,'d2689d50-2bf8-4050-97bb-0d46f757699c','youtube','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(96,'d2689d50-2bf8-4050-97bb-0d46f757699c','meta_title','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(97,'d2689d50-2bf8-4050-97bb-0d46f757699c','meta_description','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(98,'d2689d50-2bf8-4050-97bb-0d46f757699c','google_analytics','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(99,'d2689d50-2bf8-4050-97bb-0d46f757699c','hero_headline','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(100,'d2689d50-2bf8-4050-97bb-0d46f757699c','hero_subtext','','2026-04-15 23:35:35','2026-04-15 23:35:35'),(101,'d2689d50-2bf8-4050-97bb-0d46f757699c','stat_students','1,200+','2026-04-15 23:35:35','2026-04-15 23:35:35'),(102,'d2689d50-2bf8-4050-97bb-0d46f757699c','stat_teachers','80+','2026-04-15 23:35:35','2026-04-15 23:35:35'),(103,'d2689d50-2bf8-4050-97bb-0d46f757699c','stat_years','30+','2026-04-15 23:35:35','2026-04-15 23:35:35'),(104,'d2689d50-2bf8-4050-97bb-0d46f757699c','stat_rate','98%','2026-04-15 23:35:35','2026-04-15 23:35:35'),(105,'d2689d50-2bf8-4050-97bb-0d46f757699c','logo','tenant/media/bXWSQHSvmrBK10wqc1cn29cw8dw3B99Q0VXF1Wg6.jpg','2026-04-15 23:35:48','2026-04-15 23:35:48'),(106,'d2689d50-2bf8-4050-97bb-0d46f757699c','favicon','tenant/media/FqUxim6I1OC6r0i7Zhpd9LMExUczG9cZiN8WtH8P.jpg','2026-04-15 23:35:55','2026-04-15 23:35:55');
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_promotions`
--

DROP TABLE IF EXISTS `student_promotions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_promotions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `from_session_id` bigint(20) unsigned NOT NULL,
  `to_session_id` bigint(20) unsigned NOT NULL,
  `student_id` bigint(20) unsigned NOT NULL,
  `new_student_id` bigint(20) unsigned DEFAULT NULL,
  `from_class_id` bigint(20) unsigned NOT NULL,
  `to_class_id` bigint(20) unsigned DEFAULT NULL,
  `from_section_id` bigint(20) unsigned DEFAULT NULL,
  `to_section_id` bigint(20) unsigned DEFAULT NULL,
  `result` enum('promoted','failed','graduated') NOT NULL,
  `remarks` text DEFAULT NULL,
  `is_confirmed` tinyint(4) NOT NULL DEFAULT 0,
  `promoted_by` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_promotions_from_session_id_foreign` (`from_session_id`),
  KEY `student_promotions_to_session_id_foreign` (`to_session_id`),
  KEY `student_promotions_student_id_foreign` (`student_id`),
  KEY `student_promotions_promoted_by_foreign` (`promoted_by`),
  KEY `student_promotions_tenant_id_index` (`tenant_id`),
  CONSTRAINT `student_promotions_from_session_id_foreign` FOREIGN KEY (`from_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_promotions_promoted_by_foreign` FOREIGN KEY (`promoted_by`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_promotions_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_promotions_to_session_id_foreign` FOREIGN KEY (`to_session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_promotions`
--

LOCK TABLES `student_promotions` WRITE;
/*!40000 ALTER TABLE `student_promotions` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_promotions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_transactions`
--

DROP TABLE IF EXISTS `subscription_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscription_transactions` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `reference_no` varchar(255) NOT NULL,
  `tenant_id` varchar(255) NOT NULL,
  `plan_id` bigint(20) unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `payment_status` enum('paid','unpaid','offline') NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(255) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subscription_transactions_reference_no_unique` (`reference_no`),
  KEY `subscription_transactions_plan_id_foreign` (`plan_id`),
  CONSTRAINT `subscription_transactions_plan_id_foreign` FOREIGN KEY (`plan_id`) REFERENCES `plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subscription_transactions`
--

LOCK TABLES `subscription_transactions` WRITE;
/*!40000 ALTER TABLE `subscription_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `subscription_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tags`
--

DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tags` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `slug` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tags_tenant_id_slug_unique` (`tenant_id`,`slug`),
  CONSTRAINT `tags_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tags`
--

LOCK TABLES `tags` WRITE;
/*!40000 ALTER TABLE `tags` DISABLE KEYS */;
/*!40000 ALTER TABLE `tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teacher_websites`
--

DROP TABLE IF EXISTS `teacher_websites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_websites` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `designation` varchar(255) NOT NULL,
  `department` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `facebook` varchar(255) DEFAULT NULL,
  `twitter` varchar(255) DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teachers_tenant_id_sort_order_index` (`tenant_id`,`sort_order`),
  CONSTRAINT `teachers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_websites`
--

LOCK TABLES `teacher_websites` WRITE;
/*!40000 ALTER TABLE `teacher_websites` DISABLE KEYS */;
/*!40000 ALTER TABLE `teacher_websites` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenant_features`
--

DROP TABLE IF EXISTS `tenant_features`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenant_features` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `feature` varchar(255) DEFAULT NULL,
  `granted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `expires_at` timestamp NULL DEFAULT NULL,
  `granted_by` bigint(20) unsigned DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenant_features_tenant_id_feature_unique` (`tenant_id`,`feature`),
  CONSTRAINT `tenant_features_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenant_features`
--

LOCK TABLES `tenant_features` WRITE;
/*!40000 ALTER TABLE `tenant_features` DISABLE KEYS */;
/*!40000 ALTER TABLE `tenant_features` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenants`
--

DROP TABLE IF EXISTS `tenants`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenants` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `branch_name` varchar(255) DEFAULT NULL,
  `email` varchar(255) NOT NULL,
  `mobile_no` varchar(255) DEFAULT NULL,
  `currency` varchar(255) DEFAULT 'USD',
  `currency_symbol` varchar(255) DEFAULT '$',
  `city` varchar(255) DEFAULT NULL,
  `state` varchar(255) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `system_logo` varchar(255) DEFAULT NULL,
  `text_logo` varchar(255) DEFAULT NULL,
  `printing_logo` varchar(255) DEFAULT NULL,
  `report_card_logo` varchar(255) DEFAULT NULL,
  `subscription_start` date DEFAULT NULL,
  `subscription_expiry` date DEFAULT NULL,
  `payment_status` enum('paid','unpaid','offline') NOT NULL DEFAULT 'unpaid',
  `subdomain` varchar(255) NOT NULL,
  `plan` varchar(255) NOT NULL DEFAULT 'trial',
  `status` varchar(255) NOT NULL DEFAULT 'active',
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`data`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_email_unique` (`email`),
  UNIQUE KEY `tenants_subdomain_unique` (`subdomain`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenants`
--

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES ('73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',NULL,'example@gmail.com',NULL,'USD','$',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'unpaid','exoamle','trial','suspended','{\"created_at\":\"2026-04-14 08:45:44\",\"updated_at\":\"2026-04-14 08:45:44\"}','2026-04-14 03:00:44','2026-04-18 10:46:00'),('af2d6564-1bc1-455c-9421-0a25d41311db','SSS',NULL,'admin1@gmail.com',NULL,'USD','$',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'unpaid','sss','trial','active','[]','2026-04-14 02:54:13','2026-04-14 02:54:13'),('d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',NULL,'adhikari@gmail.com',NULL,'USD','$',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'unpaid','madane','pro','active','{\"created_at\":\"2026-04-13 06:29:58\",\"updated_at\":\"2026-04-13 06:29:58\"}','2026-04-13 00:44:58','2026-04-16 09:16:30');
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `testimonials`
--

DROP TABLE IF EXISTS `testimonials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `testimonials` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) NOT NULL,
  `author_name` varchar(255) NOT NULL,
  `surname` varchar(255) DEFAULT NULL,
  `author_title` varchar(255) DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `content` text NOT NULL,
  `rating` tinyint(4) NOT NULL DEFAULT 5,
  `is_featured` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `testimonials_tenant_id_index` (`tenant_id`),
  CONSTRAINT `testimonials_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `testimonials`
--

LOCK TABLES `testimonials` WRITE;
/*!40000 ALTER TABLE `testimonials` DISABLE KEYS */;
/*!40000 ALTER TABLE `testimonials` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_type` int(11) NOT NULL DEFAULT 0,
  `tenant_id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','teacher','student','librarian','parent','accountant') DEFAULT NULL,
  `avatar` varchar(255) DEFAULT NULL,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `middle_name` varchar(255) DEFAULT NULL,
  `last_name` varchar(255) DEFAULT NULL,
  `admission_number` varchar(255) DEFAULT NULL,
  `roll_number` int(11) DEFAULT NULL,
  `class_id` bigint(20) unsigned DEFAULT NULL,
  `section_id` bigint(20) unsigned DEFAULT NULL,
  `session_id` bigint(20) unsigned DEFAULT NULL,
  `promotion_status` enum('pending','promoted','failed','graduated') NOT NULL DEFAULT 'pending',
  `gender` varchar(255) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `date_of_joining` date DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `mobile_number` varchar(255) DEFAULT NULL,
  `blood_group` varchar(255) DEFAULT NULL,
  `height` varchar(255) DEFAULT NULL,
  `weight` varchar(255) DEFAULT NULL,
  `religion` varchar(255) DEFAULT NULL,
  `occupation` varchar(255) DEFAULT NULL,
  `marital_status` varchar(255) DEFAULT NULL,
  `current_address` varchar(255) DEFAULT NULL,
  `permanent_address` varchar(255) DEFAULT NULL,
  `qualification` varchar(255) DEFAULT NULL,
  `work_experience` varchar(255) DEFAULT NULL,
  `profile_pic` varchar(255) DEFAULT NULL,
  `status` tinyint(4) DEFAULT 1,
  `is_delete` tinyint(4) NOT NULL DEFAULT 0,
  `parent_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_tenant_id_email_unique` (`tenant_id`,`email`),
  KEY `users_tenant_id_index` (`tenant_id`),
  KEY `users_session_id_foreign` (`session_id`),
  CONSTRAINT `users_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (5,1,'d2689d50-2bf8-4050-97bb-0d46f757699c','Sachin Adhikari','adhikari@gmail.com',NULL,'$2y$12$OL72HYOA9/9GMSMgeIOeJuCLoHwXr4Ze/o4QMCnW0oj2dhIL1.hMC','admin',NULL,NULL,'2026-04-13 00:44:58','2026-04-13 00:44:58',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,0,NULL),(6,1,'d2689d50-2bf8-4050-97bb-0d46f757699c','Sachin Adhikari','Admin@gmail.com',NULL,'$2y$12$fL2rP3dZKEeYj8KpUlz/E.ERAoft6yUUkFHV39yRwQA/K6S9u7iVe','admin',NULL,NULL,'2026-04-13 02:43:37','2026-04-14 02:51:54',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'tenant/d2689d50-2bf8-4050-97bb-0d46f757699c/profile/sachin-adhikari-1776155814.jpeg',1,0,NULL),(13,1,'af2d6564-1bc1-455c-9421-0a25d41311db','Aditya Achayrya','admin1@gmail.com',NULL,'$2y$12$oeGCrGuJ5K4wth5jYSZReu4D1JynRFUUoEULmv41dpDFUAhXCANNK','admin',NULL,NULL,'2026-04-14 02:54:13','2026-04-14 02:54:13',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,0,NULL),(14,1,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','example','example@gmail.com',NULL,'$2y$12$7xXutc7b9uft81i3wxAXA.R7chxHZL1EfHAT/xxZjd2NV0nWNd32O','admin',NULL,NULL,'2026-04-14 03:00:45','2026-04-14 03:00:45',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,0,NULL),(26,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Anil','librarian@gmail.com',NULL,'$2y$12$qSM8Z.SmplZX6P.kW4ouReB2LnpE4SNdv6y1arcoaI2jVMf6aw3TS','librarian',NULL,NULL,'2026-04-16 01:01:37','2026-04-16 01:02:43','thapa','Magar',NULL,NULL,NULL,NULL,NULL,'pending','Male','2026-04-14','2026-04-16',NULL,'2332323223',NULL,NULL,NULL,NULL,NULL,'1','','','','',NULL,0,0,NULL),(27,5,'d2689d50-2bf8-4050-97bb-0d46f757699c','Kafle','accountant@gmail.com',NULL,'$2y$12$JYgfC3Dv7muvYCp.piyWXeqj8ojY7R/ejx.lcaibh1e9CpMGS.1Yi',NULL,NULL,NULL,'2026-04-16 01:04:25','2026-04-16 01:04:25','','Deepen',NULL,NULL,NULL,NULL,NULL,'pending','Male','2026-04-14','2026-04-16',NULL,'2342323423',NULL,NULL,NULL,NULL,NULL,'1','','','','',NULL,0,0,NULL),(28,2,'d2689d50-2bf8-4050-97bb-0d46f757699c','Sachin','teacher@gmail.com',NULL,'$2y$12$Vjy8AiXF8AEoZfVEen1RJOIOzKTOjImgp05MJcsJxUTpxUyfS0a8q','teacher',NULL,NULL,'2026-04-16 01:07:43','2026-04-16 01:08:32','','Adhikari',NULL,NULL,NULL,NULL,NULL,'pending','Male','2026-04-14','2026-04-16',NULL,'233232323',NULL,NULL,NULL,NULL,NULL,'0','','','','','tenant/d2689d50-2bf8-4050-97bb-0d46f757699c/profile/sachin-adhikari-1776322412.jpg',0,0,NULL),(29,2,'d2689d50-2bf8-4050-97bb-0d46f757699c','Nina','adhikari122@gmail.com',NULL,'$2y$12$eqJLuMkklARufEeNSM/e3e0LgyqrLVTLKfCHOv2TkyL9VKK2MHHpu','teacher',NULL,NULL,'2026-04-16 01:09:09','2026-04-16 01:09:12','Jordan Spencer','Parrish',NULL,NULL,NULL,NULL,NULL,'pending','Other','2026-04-15','2026-04-16',NULL,'5282122',NULL,NULL,NULL,NULL,NULL,'0','Magna et fugiat nih','Quam mollit porro et','Quia esse est ipsa','Voluptas consectetur',NULL,0,1,NULL),(30,5,'d2689d50-2bf8-4050-97bb-0d46f757699c','Damon','adhikari1@gmail.com',NULL,'$2y$12$krnpyIzTAOjeP7wVOkwt/unUqeeYczmUEk3mwMUHnHM1SFY.uSdiS','accountant',NULL,NULL,'2026-04-16 01:09:50','2026-04-16 01:12:06','Meghan Sandoval','Madden',NULL,NULL,NULL,NULL,NULL,'pending','Other','2026-04-14','2026-04-16',NULL,'40912212',NULL,NULL,NULL,NULL,NULL,'0','Enim rerum expedita','Ut ut velit recusand','Non dolor corporis e','Architecto in quo bl',NULL,0,1,NULL),(31,4,'d2689d50-2bf8-4050-97bb-0d46f757699c','Bimala','parent@gmail.com',NULL,'$2y$12$yuDii4gbK3iITIW22tgxtumjPDt/AxMFNvYAUUaJl5mlLGquWxjqG','parent',NULL,NULL,'2026-04-16 01:15:28','2026-04-16 01:15:28','','Adhikari',NULL,NULL,NULL,NULL,NULL,'pending','Female',NULL,NULL,NULL,'2121222122','A-',NULL,NULL,NULL,'',NULL,'',NULL,NULL,NULL,NULL,1,0,NULL),(32,4,'d2689d50-2bf8-4050-97bb-0d46f757699c','Noelle','parent1@gmail.com',NULL,'$2y$12$GUkDNcryk81YP7wsk7s8VuSSZPF.UgLOlB3P5kpWoSkZnVthAK36C','parent',NULL,NULL,'2026-04-16 01:15:42','2026-04-16 01:15:52','Josephine Guerrero','Burch',NULL,NULL,NULL,NULL,NULL,'pending','Female',NULL,NULL,NULL,'48723232332','A+',NULL,NULL,NULL,'Sit sint voluptas c',NULL,'Sit esse et vel in a',NULL,NULL,NULL,NULL,0,1,NULL),(33,1,'af2d6564-1bc1-455c-9421-0a25d41311db','Sachin','admin@yoursaas.com',NULL,'$2y$12$fTodHSEujs5grnrDJOAl0uyeiH806rzKwmjAYn7RM45PuJm/BiXAi','admin',NULL,NULL,'2026-04-17 04:59:39','2026-04-17 04:59:39',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,0,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-04-19 12:49:15
