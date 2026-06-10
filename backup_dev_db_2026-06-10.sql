-- MariaDB dump 10.19  Distrib 10.4.28-MariaDB, for osx10.10 (x86_64)
--
-- Host: 127.0.0.1    Database: school_website_saas
-- ------------------------------------------------------
-- Server version	8.0.33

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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `label` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint NOT NULL DEFAULT '0',
  `status` tinyint NOT NULL DEFAULT '0',
  `unprocessed_classes` smallint unsigned NOT NULL DEFAULT '0' COMMENT 'Count of classes with students not yet promoted — set at confirmation time',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NOT NULL,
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
-- Table structure for table `access_roles`
--

DROP TABLE IF EXISTS `access_roles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `access_roles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permissions` json NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `access_roles_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `access_roles`
--

LOCK TABLES `access_roles` WRITE;
/*!40000 ALTER TABLE `access_roles` DISABLE KEYS */;
/*!40000 ALTER TABLE `access_roles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `activity_logs`
--

DROP TABLE IF EXISTS `activity_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `activity_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `user_type` tinyint DEFAULT NULL,
  `role_label` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_name` varchar(200) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'export | download | print | view_sensitive | bulk_delete | login | logout',
  `subject_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'students | employees | parents | fees | attendance | report_card | id_card | payslip',
  `subject_id` bigint unsigned DEFAULT NULL COMMENT 'nullable — bulk exports have no single record ID',
  `description` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. "Exported 142 students as Excel (filtered: Grade 10, Section B)"',
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `method` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra` json DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `al_tenant_action_date_idx` (`tenant_id`,`action`,`created_at`),
  KEY `al_tenant_user_date_idx` (`tenant_id`,`user_id`,`created_at`),
  KEY `al_tenant_subject_date_idx` (`tenant_id`,`subject_type`,`created_at`),
  KEY `activity_logs_tenant_id_index` (`tenant_id`),
  KEY `activity_logs_action_index` (`action`),
  KEY `activity_logs_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `activity_logs`
--

LOCK TABLES `activity_logs` WRITE;
/*!40000 ALTER TABLE `activity_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `activity_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `addon_catalog`
--

DROP TABLE IF EXISTS `addon_catalog`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `addon_catalog` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `features` json NOT NULL,
  `price` int unsigned NOT NULL,
  `currency` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NPR',
  `billing_interval` enum('month','year') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'month',
  `badge` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` tinyint unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `addon_catalog_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `addon_catalog`
--

LOCK TABLES `addon_catalog` WRITE;
/*!40000 ALTER TABLE `addon_catalog` DISABLE KEYS */;
/*!40000 ALTER TABLE `addon_catalog` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` enum('super_admin','support') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'super_admin',
  `last_login_at` timestamp NULL DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_of_birth` date DEFAULT NULL,
  `gender` enum('male','female','other') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `applying_for_class` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_phone` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `message` text COLLATE utf8mb4_unicode_ci,
  `status` enum('pending','reviewing','accepted','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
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
-- Table structure for table `admit_card_templates`
--

DROP TABLE IF EXISTS `admit_card_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admit_card_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `style` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'classic',
  `accent_color` varchar(16) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#0f172a',
  `page_layout` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'a4_portrait',
  `cards_per_page` tinyint unsigned NOT NULL DEFAULT '2',
  `top_space` smallint unsigned NOT NULL DEFAULT '24',
  `bottom_space` smallint unsigned NOT NULL DEFAULT '24',
  `left_space` smallint unsigned NOT NULL DEFAULT '24',
  `right_space` smallint unsigned NOT NULL DEFAULT '24',
  `show_photo` tinyint(1) NOT NULL DEFAULT '1',
  `photo_style` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'square',
  `photo_size` smallint unsigned NOT NULL DEFAULT '90',
  `show_roll_no` tinyint(1) NOT NULL DEFAULT '1',
  `show_symbol_no` tinyint(1) NOT NULL DEFAULT '1',
  `show_section` tinyint(1) NOT NULL DEFAULT '1',
  `show_room` tinyint(1) NOT NULL DEFAULT '1',
  `show_schedule` tinyint(1) NOT NULL DEFAULT '1',
  `header_content` text COLLATE utf8mb4_unicode_ci,
  `instructions` text COLLATE utf8mb4_unicode_ci,
  `signature_label` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Exam Controller',
  `logo_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `background_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `signature_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `admit_card_templates_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admit_card_templates`
--

LOCK TABLES `admit_card_templates` WRITE;
/*!40000 ALTER TABLE `admit_card_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `admit_card_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `advance_deposit_applications`
--

DROP TABLE IF EXISTS `advance_deposit_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `advance_deposit_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `advance_deposit_id` bigint unsigned NOT NULL,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `applied_amount` decimal(12,2) NOT NULL,
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `applied_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `advance_deposit_applications_advance_deposit_id_foreign` (`advance_deposit_id`),
  KEY `advance_deposit_applications_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `advance_deposit_applications_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `ada_deposit` (`tenant_id`,`advance_deposit_id`),
  CONSTRAINT `advance_deposit_applications_advance_deposit_id_foreign` FOREIGN KEY (`advance_deposit_id`) REFERENCES `advance_deposits` (`id`) ON DELETE CASCADE,
  CONSTRAINT `advance_deposit_applications_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices_v2` (`id`) ON DELETE CASCADE,
  CONSTRAINT `advance_deposit_applications_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `advance_deposit_applications`
--

LOCK TABLES `advance_deposit_applications` WRITE;
/*!40000 ALTER TABLE `advance_deposit_applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `advance_deposit_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `advance_deposits`
--

DROP TABLE IF EXISTS `advance_deposits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `advance_deposits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `deposit_amount` decimal(12,2) NOT NULL,
  `applied_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `remaining_amount` decimal(12,2) NOT NULL,
  `payment_method_key` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `bank_profile_id` bigint unsigned DEFAULT NULL,
  `reference_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('held','partially_applied','fully_applied','refunded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'held',
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `payment_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `advance_deposits_student_id_foreign` (`student_id`),
  KEY `advance_deposits_bank_profile_id_foreign` (`bank_profile_id`),
  KEY `advance_deposits_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `ad_tenant_student` (`tenant_id`,`student_id`),
  KEY `ad_tenant_status` (`tenant_id`,`status`),
  CONSTRAINT `advance_deposits_bank_profile_id_foreign` FOREIGN KEY (`bank_profile_id`) REFERENCES `bank_profiles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `advance_deposits_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `advance_deposits_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `advance_deposits`
--

LOCK TABLES `advance_deposits` WRITE;
/*!40000 ALTER TABLE `advance_deposits` DISABLE KEYS */;
/*!40000 ALTER TABLE `advance_deposits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_copilot_conversations`
--

DROP TABLE IF EXISTS `ai_copilot_conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_copilot_conversations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `title` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'New Conversation',
  `messages` longtext COLLATE utf8mb4_unicode_ci,
  `message_count` smallint unsigned NOT NULL DEFAULT '0',
  `model_preference` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'quick',
  `last_message_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_copilot_conversations_tenant_id_user_id_updated_at_index` (`tenant_id`,`user_id`,`updated_at`),
  KEY `ai_copilot_conversations_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_copilot_conversations`
--

LOCK TABLES `ai_copilot_conversations` WRITE;
/*!40000 ALTER TABLE `ai_copilot_conversations` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_copilot_conversations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_generated_drafts`
--

DROP TABLE IF EXISTS `ai_generated_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_generated_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL COMMENT 'who requested the draft',
  `feature_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'e.g. ai_notices — matches AIFeatures constant',
  `draft_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'same as feature_key for now; reserved for sub-types later',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'short human-readable label for the draft list',
  `prompt_context` json NOT NULL COMMENT 'safe context logged — no raw PII, only IDs and aggregates',
  `generated_content` longtext COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'full AI output',
  `status` enum('generating','pending','approved','rejected','published','sent','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `ai_usage_log_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_generated_drafts_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `ai_generated_drafts_tenant_id_feature_key_status_index` (`tenant_id`,`feature_key`,`status`),
  KEY `ai_generated_drafts_tenant_id_created_at_index` (`tenant_id`,`created_at`),
  KEY `ai_generated_drafts_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_generated_drafts`
--

LOCK TABLES `ai_generated_drafts` WRITE;
/*!40000 ALTER TABLE `ai_generated_drafts` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_generated_drafts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_knowledge_entries`
--

DROP TABLE IF EXISTS `ai_knowledge_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_knowledge_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ai_knowledge_entries_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `ai_knowledge_entries_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_knowledge_entries`
--

LOCK TABLES `ai_knowledge_entries` WRITE;
/*!40000 ALTER TABLE `ai_knowledge_entries` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_knowledge_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_model_policies`
--

DROP TABLE IF EXISTS `ai_model_policies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_model_policies` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `provider` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_name` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quality_tier` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'standard',
  `credit_weight` tinyint unsigned NOT NULL DEFAULT '1',
  `daily_global_limit` int unsigned DEFAULT NULL COMMENT 'Max calls across all schools per day. NULL = unlimited.',
  `enabled` tinyint(1) NOT NULL DEFAULT '1',
  `priority` tinyint unsigned NOT NULL DEFAULT '10',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ai_model_policies_provider_unique` (`provider`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_model_policies`
--

LOCK TABLES `ai_model_policies` WRITE;
/*!40000 ALTER TABLE `ai_model_policies` DISABLE KEYS */;
INSERT INTO `ai_model_policies` VALUES (1,'groq','Groq Llama 3.3-70B','llama-3.3-70b-versatile','basic',1,NULL,0,99,'2026-06-10 05:39:45','2026-06-10 05:39:45'),(2,'gemini','Gemini 2.5 Flash','gemini-2.5-flash','standard',1,NULL,1,1,'2026-06-10 05:39:45','2026-06-10 05:39:45'),(3,'openai','GPT-4o Mini','gpt-4o-mini','enhanced',3,500,1,1,'2026-06-10 05:39:45','2026-06-10 05:39:45'),(4,'claude','Claude 3.5 Haiku','claude-3-5-haiku-20241022','premium',8,200,1,1,'2026-06-10 05:39:45','2026-06-10 05:39:45');
/*!40000 ALTER TABLE `ai_model_policies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ai_usage_logs`
--

DROP TABLE IF EXISTS `ai_usage_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ai_usage_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL COMMENT 'null if triggered by a queued job',
  `feature_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'e.g. ai_notices, ai_copilot',
  `provider` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'claude, openai',
  `model` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'e.g. claude-sonnet-4-6, gpt-4o',
  `input_tokens` int unsigned NOT NULL DEFAULT '0',
  `output_tokens` int unsigned NOT NULL DEFAULT '0',
  `total_tokens` int unsigned NOT NULL DEFAULT '0',
  `estimated_cost` decimal(10,6) NOT NULL DEFAULT '0.000000' COMMENT 'USD',
  `credits_used` tinyint unsigned NOT NULL DEFAULT '0' COMMENT 'Virtual credit cost deducted from school daily budget',
  `quality_tier` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'standard | enhanced | premium — tier the school chose',
  `duration_ms` int unsigned DEFAULT NULL,
  `status` enum('success','failed','limit_exceeded') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'success',
  `error_message` text COLLATE utf8mb4_unicode_ci,
  `created_at` datetime NOT NULL COMMENT 'dateTime not timestamp — MySQL 8 strict mode rule',
  PRIMARY KEY (`id`),
  KEY `ai_usage_logs_tenant_id_created_at_index` (`tenant_id`,`created_at`),
  KEY `ai_usage_logs_tenant_id_status_created_at_index` (`tenant_id`,`status`,`created_at`),
  KEY `ai_usage_logs_feature_key_created_at_index` (`feature_key`,`created_at`),
  KEY `ai_usage_logs_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ai_usage_logs`
--

LOCK TABLES `ai_usage_logs` WRITE;
/*!40000 ALTER TABLE `ai_usage_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `ai_usage_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `approval_workflows`
--

DROP TABLE IF EXISTS `approval_workflows`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_workflows` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `workflow_key` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `steps` json NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `approval_workflows_tenant_id_workflow_key_unique` (`tenant_id`,`workflow_key`),
  KEY `approval_workflows_created_by_foreign` (`created_by`),
  KEY `approval_workflows_tenant_id_index` (`tenant_id`),
  CONSTRAINT `approval_workflows_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `approval_workflows_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_workflows`
--

LOCK TABLES `approval_workflows` WRITE;
/*!40000 ALTER TABLE `approval_workflows` DISABLE KEYS */;
/*!40000 ALTER TABLE `approval_workflows` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assign_class_teachers`
--

DROP TABLE IF EXISTS `assign_class_teachers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `assign_class_teachers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `class_id` bigint unsigned NOT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '0',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `assign_class_teachers_class_id_foreign` (`class_id`),
  KEY `assign_class_teachers_section_id_foreign` (`section_id`),
  KEY `assign_class_teachers_teacher_id_foreign` (`teacher_id`),
  KEY `assign_class_teachers_created_by_foreign` (`created_by`),
  KEY `act_tenant_teacher_idx` (`tenant_id`,`teacher_id`),
  KEY `act_tenant_class_section_idx` (`tenant_id`,`class_id`,`section_id`),
  KEY `assign_class_teachers_tenant_id_index` (`tenant_id`),
  CONSTRAINT `assign_class_teachers_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `assign_class_teachers_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assign_class_teachers_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `assign_class_teachers_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assign_class_teachers`
--

LOCK TABLES `assign_class_teachers` WRITE;
/*!40000 ALTER TABLE `assign_class_teachers` DISABLE KEYS */;
/*!40000 ALTER TABLE `assign_class_teachers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bad_debt_records`
--

DROP TABLE IF EXISTS `bad_debt_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bad_debt_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `written_off_amount` decimal(12,2) NOT NULL,
  `write_off_date` date NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `recovered_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `recovery_journal_entry_id` bigint unsigned DEFAULT NULL,
  `status` enum('written_off','partially_recovered','fully_recovered') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'written_off',
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bad_debt_records_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `bad_debt_records_student_id_foreign` (`student_id`),
  KEY `bad_debt_records_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `bad_debt_records_recovery_journal_entry_id_foreign` (`recovery_journal_entry_id`),
  KEY `bdr_tenant_student` (`tenant_id`,`student_id`),
  KEY `bdr_tenant_status` (`tenant_id`,`status`),
  CONSTRAINT `bad_debt_records_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices_v2` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `bad_debt_records_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bad_debt_records_recovery_journal_entry_id_foreign` FOREIGN KEY (`recovery_journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bad_debt_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bad_debt_records`
--

LOCK TABLES `bad_debt_records` WRITE;
/*!40000 ALTER TABLE `bad_debt_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `bad_debt_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bank_profiles`
--

DROP TABLE IF EXISTS `bank_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bank_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bank_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `office_account_id` bigint unsigned DEFAULT NULL,
  `branch` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `swift_code` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chart_account_id` bigint unsigned DEFAULT NULL,
  `qr_code_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qr_type` enum('static','dynamic') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'static',
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bank_profiles_chart_account_id_foreign` (`chart_account_id`),
  KEY `bank_profiles_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `bank_profiles_office_account_id_index` (`office_account_id`),
  CONSTRAINT `bank_profiles_chart_account_id_foreign` FOREIGN KEY (`chart_account_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_profiles`
--

LOCK TABLES `bank_profiles` WRITE;
/*!40000 ALTER TABLE `bank_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `batches`
--

DROP TABLE IF EXISTS `batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_year` smallint unsigned NOT NULL,
  `end_year` smallint unsigned DEFAULT NULL,
  `status` enum('active','completed','upcoming') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `batches_program_id_foreign` (`program_id`),
  KEY `batches_tenant_id_program_id_index` (`tenant_id`,`program_id`),
  KEY `batches_tenant_id_index` (`tenant_id`),
  CONSTRAINT `batches_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `batches`
--

LOCK TABLES `batches` WRITE;
/*!40000 ALTER TABLE `batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `book_issues`
--

DROP TABLE IF EXISTS `book_issues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `book_issues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `book_id` bigint unsigned NOT NULL,
  `member_id` bigint unsigned NOT NULL,
  `issue_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `fine_per_day` int NOT NULL DEFAULT '0',
  `fine_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fine_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'none',
  `fine_payment_method` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fine_paid_at` datetime DEFAULT NULL,
  `fine_collected_by` bigint unsigned DEFAULT NULL,
  `fine_note` text COLLATE utf8mb4_unicode_ci,
  `book_condition` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'good',
  `damage_charge` decimal(10,2) NOT NULL DEFAULT '0.00',
  `damage_note` text COLLATE utf8mb4_unicode_ci,
  `return_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'issued',
  `note` text COLLATE utf8mb4_unicode_ci,
  `renewal_count` tinyint unsigned NOT NULL DEFAULT '0' COMMENT 'Number of times this issue has been renewed',
  `last_renewed_at` datetime DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `returned_by` bigint unsigned DEFAULT NULL,
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bi_tenant_delete_idx` (`tenant_id`,`is_delete`),
  KEY `bi_tenant_member_idx` (`tenant_id`,`member_id`),
  KEY `bi_tenant_status_idx` (`tenant_id`,`status`),
  KEY `book_issues_tenant_id_index` (`tenant_id`),
  KEY `bi_tenant_status_due_idx` (`tenant_id`,`status`,`due_date`),
  KEY `bi_tenant_book_idx` (`tenant_id`,`book_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `book_issues`
--

LOCK TABLES `book_issues` WRITE;
/*!40000 ALTER TABLE `book_issues` DISABLE KEYS */;
/*!40000 ALTER TABLE `book_issues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `books`
--

DROP TABLE IF EXISTS `books`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `books` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `isbn` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accession_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publisher` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `published_location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `edition` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `publish_year` smallint DEFAULT NULL,
  `price` decimal(10,2) DEFAULT NULL,
  `pages` int DEFAULT NULL,
  `category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `language` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `series` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `country` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `rack_number` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `book_condition` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'new',
  `can_issue` tinyint NOT NULL DEFAULT '1',
  `quantity` int NOT NULL DEFAULT '1',
  `available` int NOT NULL DEFAULT '1',
  `fine_per_day` int NOT NULL DEFAULT '0',
  `description` text COLLATE utf8mb4_unicode_ci,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `books_tenant_delete_idx` (`tenant_id`,`is_delete`),
  KEY `books_tenant_id_index` (`tenant_id`),
  KEY `books_tenant_isbn_unique` (`tenant_id`,`isbn`),
  KEY `books_tenant_acc_unique` (`tenant_id`,`accession_number`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `books`
--

LOCK TABLES `books` WRITE;
/*!40000 ALTER TABLE `books` DISABLE KEYS */;
/*!40000 ALTER TABLE `books` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bus_allotments`
--

DROP TABLE IF EXISTS `bus_allotments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bus_allotments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `bus_id` bigint unsigned NOT NULL,
  `bus_route_id` bigint unsigned NOT NULL,
  `bus_stop_id` bigint unsigned DEFAULT NULL,
  `allotment_type` enum('pickup','drop','both') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'both',
  `academic_session_id` int unsigned DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bus_allotments_student_id_foreign` (`student_id`),
  KEY `bus_allotments_bus_id_foreign` (`bus_id`),
  KEY `bus_allotments_bus_route_id_foreign` (`bus_route_id`),
  KEY `bus_allotments_bus_stop_id_foreign` (`bus_stop_id`),
  KEY `bus_allotments_tenant_id_bus_id_status_index` (`tenant_id`,`bus_id`,`status`),
  KEY `bus_allotments_tenant_id_bus_route_id_status_index` (`tenant_id`,`bus_route_id`,`status`),
  KEY `bus_allotments_tenant_id_student_id_status_index` (`tenant_id`,`student_id`,`status`),
  KEY `bus_allotments_tenant_id_index` (`tenant_id`),
  CONSTRAINT `bus_allotments_bus_id_foreign` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bus_allotments_bus_route_id_foreign` FOREIGN KEY (`bus_route_id`) REFERENCES `bus_routes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bus_allotments_bus_stop_id_foreign` FOREIGN KEY (`bus_stop_id`) REFERENCES `bus_stops` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bus_allotments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bus_allotments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bus_allotments`
--

LOCK TABLES `bus_allotments` WRITE;
/*!40000 ALTER TABLE `bus_allotments` DISABLE KEYS */;
/*!40000 ALTER TABLE `bus_allotments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bus_attendances`
--

DROP TABLE IF EXISTS `bus_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bus_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `bus_id` bigint unsigned NOT NULL,
  `bus_route_id` bigint unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('present','absent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'present',
  `attendance_type` enum('pickup','drop') COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bus_att_student_date_type_uniq` (`tenant_id`,`student_id`,`attendance_date`,`attendance_type`),
  KEY `bus_attendances_student_id_foreign` (`student_id`),
  KEY `bus_attendances_bus_id_foreign` (`bus_id`),
  KEY `bus_attendances_bus_route_id_foreign` (`bus_route_id`),
  KEY `bus_attendances_created_by_foreign` (`created_by`),
  KEY `bus_attendances_tenant_id_bus_id_attendance_date_index` (`tenant_id`,`bus_id`,`attendance_date`),
  KEY `bus_attendances_tenant_id_index` (`tenant_id`),
  CONSTRAINT `bus_attendances_bus_id_foreign` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bus_attendances_bus_route_id_foreign` FOREIGN KEY (`bus_route_id`) REFERENCES `bus_routes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bus_attendances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bus_attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bus_attendances_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bus_attendances`
--

LOCK TABLES `bus_attendances` WRITE;
/*!40000 ALTER TABLE `bus_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `bus_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bus_maintenances`
--

DROP TABLE IF EXISTS `bus_maintenances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bus_maintenances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bus_id` bigint unsigned NOT NULL,
  `type` enum('service','repair','fuel','inspection','tyre','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'service',
  `date` date NOT NULL,
  `cost` decimal(10,2) NOT NULL DEFAULT '0.00',
  `estimated_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `mileage` int unsigned DEFAULT NULL,
  `done_by` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('scheduled','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'completed',
  `approval_status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` enum('cash','bank_transfer','cheque','online') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bus_maintenances_bus_id_foreign` (`bus_id`),
  KEY `bus_maintenances_tenant_id_index` (`tenant_id`),
  CONSTRAINT `bus_maintenances_bus_id_foreign` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bus_maintenances`
--

LOCK TABLES `bus_maintenances` WRITE;
/*!40000 ALTER TABLE `bus_maintenances` DISABLE KEYS */;
/*!40000 ALTER TABLE `bus_maintenances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bus_routes`
--

DROP TABLE IF EXISTS `bus_routes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bus_routes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `route_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_point` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `end_point` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `monthly_fee` decimal(8,2) NOT NULL DEFAULT '0.00',
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bus_routes_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `bus_routes_tenant_id_index` (`tenant_id`),
  CONSTRAINT `bus_routes_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bus_routes`
--

LOCK TABLES `bus_routes` WRITE;
/*!40000 ALTER TABLE `bus_routes` DISABLE KEYS */;
/*!40000 ALTER TABLE `bus_routes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bus_stops`
--

DROP TABLE IF EXISTS `bus_stops`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bus_stops` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bus_route_id` bigint unsigned NOT NULL,
  `stop_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stop_order` int unsigned NOT NULL DEFAULT '0',
  `pickup_time` time DEFAULT NULL,
  `drop_time` time DEFAULT NULL,
  `monthly_fee` decimal(8,2) DEFAULT NULL COMMENT 'Fee for students picked up from this stop. NULL = use route default.',
  `distance_km` decimal(6,2) DEFAULT NULL COMMENT 'Distance from school in km — informational',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bus_stops_bus_route_id_foreign` (`bus_route_id`),
  KEY `bus_stops_tenant_id_bus_route_id_index` (`tenant_id`,`bus_route_id`),
  KEY `bus_stops_tenant_id_index` (`tenant_id`),
  CONSTRAINT `bus_stops_bus_route_id_foreign` FOREIGN KEY (`bus_route_id`) REFERENCES `bus_routes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bus_stops_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bus_stops`
--

LOCK TABLES `bus_stops` WRITE;
/*!40000 ALTER TABLE `bus_stops` DISABLE KEYS */;
/*!40000 ALTER TABLE `bus_stops` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `buses`
--

DROP TABLE IF EXISTS `buses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `buses` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bus_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `model` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `capacity` int unsigned NOT NULL DEFAULT '0',
  `driver_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `driver_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conductor_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `conductor_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `insurance_expiry` date DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `buses_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `buses_tenant_id_index` (`tenant_id`),
  CONSTRAINT `buses_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `buses`
--

LOCK TABLES `buses` WRITE;
/*!40000 ALTER TABLE `buses` DISABLE KEYS */;
/*!40000 ALTER TABLE `buses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cache`
--

DROP TABLE IF EXISTS `cache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cache` (
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` mediumtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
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
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expiration` bigint NOT NULL,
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
-- Table structure for table `calendar_events`
--

DROP TABLE IF EXISTS `calendar_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `calendar_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `category` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'academic',
  `workspace` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sms',
  `color` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#0d9488',
  `attachment_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `start_bs_date` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `end_bs_date` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_all_day` tinyint(1) NOT NULL DEFAULT '0',
  `is_holiday` tinyint(1) NOT NULL DEFAULT '0',
  `is_recurring` tinyint(1) NOT NULL DEFAULT '0',
  `is_system_generated` tinyint(1) NOT NULL DEFAULT '0',
  `recurrence_rule` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `audience` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
  `target_role` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `cal_events_tenant_workspace_start_idx` (`tenant_id`,`workspace`,`start_date`),
  KEY `cal_events_tenant_category_start_idx` (`tenant_id`,`category`,`start_date`),
  KEY `calendar_events_tenant_id_index` (`tenant_id`),
  KEY `calendar_events_category_index` (`category`),
  KEY `calendar_events_workspace_index` (`workspace`),
  KEY `calendar_events_start_date_index` (`start_date`),
  KEY `calendar_events_end_date_index` (`end_date`),
  KEY `calendar_events_start_bs_date_index` (`start_bs_date`),
  KEY `calendar_events_end_bs_date_index` (`end_bs_date`),
  KEY `calendar_events_is_holiday_index` (`is_holiday`),
  KEY `calendar_events_is_system_generated_index` (`is_system_generated`),
  KEY `calendar_events_audience_index` (`audience`),
  KEY `calendar_events_target_role_index` (`target_role`),
  KEY `calendar_events_class_id_index` (`class_id`),
  KEY `calendar_events_section_id_index` (`section_id`),
  KEY `calendar_events_created_by_index` (`created_by`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `calendar_events`
--

LOCK TABLES `calendar_events` WRITE;
/*!40000 ALTER TABLE `calendar_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `calendar_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `canteen_charge_settings`
--

DROP TABLE IF EXISTS `canteen_charge_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `canteen_charge_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_id` bigint unsigned DEFAULT NULL COMMENT 'NULL = applies to all classes; specific class_id overrides global',
  `amount` decimal(10,2) NOT NULL COMMENT 'Fixed monthly canteen charge in NPR',
  `label` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Monthly Canteen Fee' COMMENT 'Label shown on the fee record e.g. "Canteen – Grade 10"',
  `billing_day` tinyint unsigned NOT NULL DEFAULT '1' COMMENT 'Day of month to generate the charge (1–28)',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ccs_tenant_class_unique` (`tenant_id`,`class_id`),
  KEY `canteen_charge_settings_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `canteen_charge_settings`
--

LOCK TABLES `canteen_charge_settings` WRITE;
/*!40000 ALTER TABLE `canteen_charge_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `canteen_charge_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `canteen_transactions`
--

DROP TABLE IF EXISTS `canteen_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `canteen_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `wallet_id` bigint unsigned DEFAULT NULL,
  `type` enum('load','debit','refund') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'debit',
  `amount` decimal(8,2) NOT NULL,
  `balance_after` decimal(10,2) NOT NULL DEFAULT '0.00',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transaction_date` date NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ct_tenant_student_date_idx` (`tenant_id`,`student_id`,`transaction_date`),
  KEY `canteen_transactions_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `canteen_transactions`
--

LOCK TABLES `canteen_transactions` WRITE;
/*!40000 ALTER TABLE `canteen_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `canteen_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `canteen_wallets`
--

DROP TABLE IF EXISTS `canteen_wallets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `canteen_wallets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `balance` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_loaded` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_spent` decimal(10,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cw_tenant_student_unique` (`tenant_id`,`student_id`),
  KEY `canteen_wallets_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `canteen_wallets`
--

LOCK TABLES `canteen_wallets` WRITE;
/*!40000 ALTER TABLE `canteen_wallets` DISABLE KEYS */;
/*!40000 ALTER TABLE `canteen_wallets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `certificate_templates`
--

DROP TABLE IF EXISTS `certificate_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `certificate_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applicable_user` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student',
  `page_layout` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'A4_landscape',
  `photo_style` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'square',
  `photo_size` int unsigned NOT NULL DEFAULT '100',
  `top_space` int unsigned NOT NULL DEFAULT '0',
  `bottom_space` int unsigned NOT NULL DEFAULT '0',
  `right_space` int unsigned NOT NULL DEFAULT '0',
  `left_space` int unsigned NOT NULL DEFAULT '0',
  `signature_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `background_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_style` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'classic',
  `accent_color` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#0f9f8f',
  `text_color` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#172033',
  `font_family` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'serif',
  `border_style` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'double',
  `background_opacity` tinyint unsigned NOT NULL DEFAULT '18',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `is_delete` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `certificate_templates_created_by_foreign` (`created_by`),
  KEY `certificate_templates_tenant_id_index` (`tenant_id`),
  CONSTRAINT `certificate_templates_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `certificate_templates`
--

LOCK TABLES `certificate_templates` WRITE;
/*!40000 ALTER TABLE `certificate_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `certificate_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chart_of_accounts`
--

DROP TABLE IF EXISTS `chart_of_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chart_of_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('asset','liability','equity','revenue','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `is_system` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `chart_of_accounts_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `chart_of_accounts_parent_id_foreign` (`parent_id`),
  KEY `chart_of_accounts_tenant_id_type_index` (`tenant_id`,`type`),
  KEY `chart_of_accounts_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  CONSTRAINT `chart_of_accounts_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chart_of_accounts`
--

LOCK TABLES `chart_of_accounts` WRITE;
/*!40000 ALTER TABLE `chart_of_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `chart_of_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat`
--

DROP TABLE IF EXISTS `chat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sender_id` bigint unsigned NOT NULL,
  `receiver_id` bigint unsigned NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci,
  `file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `file_original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `chat_tenant_id_index` (`tenant_id`),
  KEY `chat_sender_id_index` (`sender_id`),
  KEY `chat_receiver_id_index` (`receiver_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat`
--

LOCK TABLES `chat` WRITE;
/*!40000 ALTER TABLE `chat` DISABLE KEYS */;
/*!40000 ALTER TABLE `chat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `class_sections`
--

DROP TABLE IF EXISTS `class_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `name` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int unsigned DEFAULT NULL,
  `status` tinyint NOT NULL DEFAULT '0' COMMENT '0=Active, 1=Inactive',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `class_sections_tenant_class_name_unique` (`tenant_id`,`class_id`,`name`),
  KEY `class_sections_created_by_foreign` (`created_by`),
  KEY `class_sections_tenant_id_index` (`tenant_id`),
  KEY `class_sections_class_id_index` (`class_id`),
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
-- Table structure for table `class_subject_timetables`
--

DROP TABLE IF EXISTS `class_subject_timetables`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_subject_timetables` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `is_delete` tinyint(1) NOT NULL DEFAULT '0',
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `he_section_id` bigint unsigned DEFAULT NULL,
  `timetable_type` enum('k12','higher_ed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'k12',
  `lecture_type` enum('lecture','tutorial','lab','practical','seminar') COLLATE utf8mb4_unicode_ci DEFAULT 'lecture',
  `is_combined` tinyint(1) NOT NULL DEFAULT '0',
  `combine_label` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `combined_sections_count` tinyint unsigned NOT NULL DEFAULT '1',
  `subject_id` bigint unsigned DEFAULT NULL,
  `teacher_id` bigint unsigned DEFAULT NULL,
  `week_id` bigint unsigned NOT NULL,
  `time_slot_id` bigint unsigned DEFAULT NULL,
  `classroom_id` bigint unsigned DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `room_number` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_break` tinyint(1) NOT NULL DEFAULT '0',
  `title` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `schedule_type` enum('regular','temporary','substitute','exchange') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'regular',
  `effective_date` date DEFAULT NULL,
  `ends_at` date DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_subject_timetables_class_id_foreign` (`class_id`),
  KEY `class_subject_timetables_section_id_foreign` (`section_id`),
  KEY `class_subject_timetables_subject_id_foreign` (`subject_id`),
  KEY `class_subject_timetables_teacher_id_foreign` (`teacher_id`),
  KEY `class_subject_timetables_week_id_foreign` (`week_id`),
  KEY `cst_tenant_class_section_week_idx` (`tenant_id`,`class_id`,`section_id`,`week_id`),
  KEY `cst_tenant_teacher_week_idx` (`tenant_id`,`teacher_id`,`week_id`),
  KEY `class_subject_timetables_tenant_id_index` (`tenant_id`),
  KEY `class_subject_timetables_time_slot_id_foreign` (`time_slot_id`),
  KEY `class_subject_timetables_classroom_id_foreign` (`classroom_id`),
  KEY `cst_room_week_idx` (`tenant_id`,`classroom_id`,`week_id`),
  KEY `cst_time_slot_idx` (`tenant_id`,`time_slot_id`),
  CONSTRAINT `class_subject_timetables_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_subject_timetables_classroom_id_foreign` FOREIGN KEY (`classroom_id`) REFERENCES `classrooms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_subject_timetables_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_subject_timetables_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_subject_timetables_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_subject_timetables_time_slot_id_foreign` FOREIGN KEY (`time_slot_id`) REFERENCES `time_slots` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_subject_timetables_week_id_foreign` FOREIGN KEY (`week_id`) REFERENCES `weeks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `class_subject_timetables`
--

LOCK TABLES `class_subject_timetables` WRITE;
/*!40000 ALTER TABLE `class_subject_timetables` DISABLE KEYS */;
/*!40000 ALTER TABLE `class_subject_timetables` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `class_subjects`
--

DROP TABLE IF EXISTS `class_subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `class_subjects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `status` tinyint NOT NULL DEFAULT '0',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `class_subjects_class_id_foreign` (`class_id`),
  KEY `class_subjects_section_id_foreign` (`section_id`),
  KEY `class_subjects_subject_id_foreign` (`subject_id`),
  KEY `class_subjects_created_by_foreign` (`created_by`),
  KEY `cs_tenant_class_section_delete_idx` (`tenant_id`,`class_id`,`section_id`,`is_delete`),
  KEY `class_subjects_tenant_id_index` (`tenant_id`),
  CONSTRAINT `class_subjects_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `class_subjects_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_subjects_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `class_subjects_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `class_subjects`
--

LOCK TABLES `class_subjects` WRITE;
/*!40000 ALTER TABLE `class_subjects` DISABLE KEYS */;
/*!40000 ALTER TABLE `class_subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `classes`
--

DROP TABLE IF EXISTS `classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `classes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `home_classroom_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `is_delete` tinyint NOT NULL DEFAULT '0' COMMENT '0:No, 1:Yes',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `classes_created_by_foreign` (`created_by`),
  KEY `classes_tenant_id_index` (`tenant_id`),
  KEY `classes_home_classroom_id_foreign` (`home_classroom_id`),
  CONSTRAINT `classes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `classes_home_classroom_id_foreign` FOREIGN KEY (`home_classroom_id`) REFERENCES `classrooms` (`id`) ON DELETE SET NULL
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
-- Table structure for table `classrooms`
--

DROP TABLE IF EXISTS `classrooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `classrooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` enum('regular','lab','library','av_room','sports','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'regular',
  `capacity` int unsigned DEFAULT NULL,
  `is_shared` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `classrooms_tenant_id_name_unique` (`tenant_id`,`name`),
  KEY `classrooms_tenant_id_type_is_active_index` (`tenant_id`,`type`,`is_active`),
  KEY `classrooms_tenant_id_index` (`tenant_id`),
  CONSTRAINT `classrooms_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `classrooms`
--

LOCK TABLES `classrooms` WRITE;
/*!40000 ALTER TABLE `classrooms` DISABLE KEYS */;
/*!40000 ALTER TABLE `classrooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `clinic_visits`
--

DROP TABLE IF EXISTS `clinic_visits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `clinic_visits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `person_id` bigint unsigned NOT NULL,
  `person_type` enum('student','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student',
  `visit_date` date NOT NULL,
  `visit_time` time DEFAULT NULL,
  `complaint` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temperature` decimal(4,1) DEFAULT NULL,
  `pulse` smallint unsigned DEFAULT NULL,
  `blood_pressure` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vital_alert` tinyint(1) NOT NULL DEFAULT '0',
  `vital_alert_note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `treatment_given` text COLLATE utf8mb4_unicode_ci,
  `medicines_given` text COLLATE utf8mb4_unicode_ci,
  `rest_given` tinyint(1) NOT NULL DEFAULT '0',
  `referred` tinyint(1) NOT NULL DEFAULT '0',
  `referred_to` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `follow_up_notes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'treated',
  `examined_by` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `clinic_visits_person_id_foreign` (`person_id`),
  KEY `clinic_visits_tenant_id_person_id_visit_date_index` (`tenant_id`,`person_id`,`visit_date`),
  KEY `clinic_visits_tenant_id_visit_date_index` (`tenant_id`,`visit_date`),
  KEY `clinic_visits_tenant_id_index` (`tenant_id`),
  CONSTRAINT `clinic_visits_person_id_foreign` FOREIGN KEY (`person_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clinic_visits_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clinic_visits`
--

LOCK TABLES `clinic_visits` WRITE;
/*!40000 ALTER TABLE `clinic_visits` DISABLE KEYS */;
/*!40000 ALTER TABLE `clinic_visits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cms_features`
--

DROP TABLE IF EXISTS `cms_features`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cms_features` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `btn_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `btn_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '0',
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `category_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `thumb_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `show_on_website` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` int NOT NULL DEFAULT '0',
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gallery_id` bigint unsigned NOT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `menu_type` enum('system','custom') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'system',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `position` int NOT NULL DEFAULT '0',
  `publish` tinyint(1) NOT NULL DEFAULT '1',
  `target_new_window` tinyint(1) NOT NULL DEFAULT '0',
  `is_external` tinyint(1) NOT NULL DEFAULT '0',
  `external_link` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `route_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_slug` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `section_key` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cms_page_sections_tenant_id_page_slug_section_key_unique` (`tenant_id`,`page_slug`,`section_key`),
  KEY `cms_page_sections_tenant_id_page_slug_index` (`tenant_id`,`page_slug`),
  CONSTRAINT `cms_page_sections_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cms_page_sections_chk_1` CHECK (json_valid(`data`))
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `icon` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `sort_order` int NOT NULL DEFAULT '0',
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `btn_text_1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `btn_url_1` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `btn_text_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `btn_url_2` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `position` enum('left','right') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'left',
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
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
-- Table structure for table `coaching_fee_settings`
--

DROP TABLE IF EXISTS `coaching_fee_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coaching_fee_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `coaching_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'school_coaching' COMMENT 'school_coaching | external',
  `monthly_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `billing_day` varchar(5) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '1' COMMENT 'Day of month to generate bill (1-28)',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `notes` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `coaching_tenant_type_unique` (`tenant_id`,`coaching_type`),
  KEY `coaching_fee_settings_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `coaching_fee_settings`
--

LOCK TABLES `coaching_fee_settings` WRITE;
/*!40000 ALTER TABLE `coaching_fee_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `coaching_fee_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contacts`
--

DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contacts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subject` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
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
-- Table structure for table `course_plan_units`
--

DROP TABLE IF EXISTS `course_plan_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_plan_units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_plan_id` bigint unsigned NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '1',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `estimated_teaching_periods` smallint unsigned NOT NULL DEFAULT '1',
  `exam_weightage_marks` tinyint unsigned NOT NULL DEFAULT '0',
  `target_term_id` bigint unsigned DEFAULT NULL,
  `target_completion_date` date DEFAULT NULL,
  `learning_resources` json DEFAULT NULL,
  `board_competency_code` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sub_topics` text COLLATE utf8mb4_unicode_ci,
  `textbook_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `theme` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sensory_activities` json DEFAULT NULL,
  `behavioral_objectives` json DEFAULT NULL,
  `storybook_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actual_periods_executed` smallint unsigned NOT NULL DEFAULT '0',
  `completion_status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_started',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `course_plan_units_course_plan_id_foreign` (`course_plan_id`),
  KEY `course_plan_units_tenant_id_course_plan_id_sort_order_index` (`tenant_id`,`course_plan_id`,`sort_order`),
  KEY `course_plan_units_tenant_id_index` (`tenant_id`),
  CONSTRAINT `course_plan_units_course_plan_id_foreign` FOREIGN KEY (`course_plan_id`) REFERENCES `course_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `course_plan_units`
--

LOCK TABLES `course_plan_units` WRITE;
/*!40000 ALTER TABLE `course_plan_units` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_plan_units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `course_plans`
--

DROP TABLE IF EXISTS `course_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `course_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_session_id` bigint unsigned NOT NULL,
  `class_subject_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `level_track` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'academic',
  `title` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_year_label` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `total_planned_periods` smallint unsigned NOT NULL DEFAULT '0',
  `total_weightage_marks` tinyint unsigned NOT NULL DEFAULT '0',
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cp_unique` (`tenant_id`,`class_subject_id`,`academic_session_id`),
  KEY `course_plans_tenant_id_academic_session_id_class_id_index` (`tenant_id`,`academic_session_id`,`class_id`),
  KEY `course_plans_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `course_plans`
--

LOCK TABLES `course_plans` WRITE;
/*!40000 ALTER TABLE `course_plans` DISABLE KEYS */;
/*!40000 ALTER TABLE `course_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `custom_domains`
--

DROP TABLE IF EXISTS `custom_domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_domains` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `origin_url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `custom_domain` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `domain_type` enum('domain','subdomain') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'subdomain',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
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
-- Table structure for table `custom_form_submissions`
--

DROP TABLE IF EXISTS `custom_form_submissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_form_submissions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `custom_form_id` bigint unsigned NOT NULL,
  `submitted_by` bigint unsigned DEFAULT NULL,
  `payload` json NOT NULL,
  `submitted_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `custom_form_submissions_custom_form_id_foreign` (`custom_form_id`),
  KEY `custom_form_submissions_submitted_by_foreign` (`submitted_by`),
  KEY `custom_form_submissions_tenant_id_custom_form_id_index` (`tenant_id`,`custom_form_id`),
  KEY `custom_form_submissions_tenant_id_index` (`tenant_id`),
  CONSTRAINT `custom_form_submissions_custom_form_id_foreign` FOREIGN KEY (`custom_form_id`) REFERENCES `custom_forms` (`id`) ON DELETE CASCADE,
  CONSTRAINT `custom_form_submissions_submitted_by_foreign` FOREIGN KEY (`submitted_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `custom_form_submissions_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `custom_form_submissions`
--

LOCK TABLES `custom_form_submissions` WRITE;
/*!40000 ALTER TABLE `custom_form_submissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `custom_form_submissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `custom_forms`
--

DROP TABLE IF EXISTS `custom_forms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `custom_forms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purpose` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'general',
  `description` text COLLATE utf8mb4_unicode_ci,
  `fields` json NOT NULL,
  `settings` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `custom_forms_tenant_id_slug_unique` (`tenant_id`,`slug`),
  KEY `custom_forms_created_by_foreign` (`created_by`),
  KEY `custom_forms_tenant_id_index` (`tenant_id`),
  CONSTRAINT `custom_forms_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `custom_forms_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `custom_forms`
--

LOCK TABLES `custom_forms` WRITE;
/*!40000 ALTER TABLE `custom_forms` DISABLE KEYS */;
/*!40000 ALTER TABLE `custom_forms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `departments_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `designations`
--

DROP TABLE IF EXISTS `designations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `designations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `permissions` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `designations_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `designations`
--

LOCK TABLES `designations` WRITE;
/*!40000 ALTER TABLE `designations` DISABLE KEYS */;
/*!40000 ALTER TABLE `designations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `discount_registry`
--

DROP TABLE IF EXISTS `discount_registry`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `discount_registry` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_category` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scholarship',
  `value_type` enum('flat','percent') COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` decimal(12,2) NOT NULL,
  `scope` enum('global','fee_type_specific') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'global',
  `applicable_fee_type_ids` json DEFAULT NULL,
  `combination_rule` enum('stackable','highest_only','exclusive') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'stackable',
  `priority` smallint unsigned NOT NULL DEFAULT '0',
  `max_cap_amount` decimal(12,2) DEFAULT NULL,
  `valid_from` date DEFAULT NULL,
  `valid_until` date DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `discount_registry_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `discount_registry_tenant_id_discount_category_index` (`tenant_id`,`discount_category`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `discount_registry`
--

LOCK TABLES `discount_registry` WRITE;
/*!40000 ALTER TABLE `discount_registry` DISABLE KEYS */;
/*!40000 ALTER TABLE `discount_registry` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `document_templates`
--

DROP TABLE IF EXISTS `document_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `document_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_type` enum('invoice','receipt','statement','credit_note','debit_note') COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `layout_config` json DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `dt_tenant_type_default` (`tenant_id`,`template_type`,`is_default`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document_templates`
--

LOCK TABLES `document_templates` WRITE;
/*!40000 ALTER TABLE `document_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `document_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `domains`
--

DROP TABLE IF EXISTS `domains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `domains` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `domain` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `featured_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `venue` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `start_date` datetime NOT NULL,
  `end_date` datetime DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('upcoming','ongoing','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'upcoming',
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
-- Table structure for table `exam_halls`
--

DROP TABLE IF EXISTS `exam_halls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_halls` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hall_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `no_of_seats` int unsigned NOT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exam_halls_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exam_halls`
--

LOCK TABLES `exam_halls` WRITE;
/*!40000 ALTER TABLE `exam_halls` DISABLE KEYS */;
/*!40000 ALTER TABLE `exam_halls` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exam_mark_distributions`
--

DROP TABLE IF EXISTS `exam_mark_distributions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_mark_distributions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `full_marks` decimal(6,2) NOT NULL DEFAULT '0.00',
  `pass_marks` decimal(6,2) NOT NULL DEFAULT '0.00',
  `component` enum('theory','practical') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'practical',
  `sort_order` tinyint unsigned NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exam_mark_distributions_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exam_mark_distributions`
--

LOCK TABLES `exam_mark_distributions` WRITE;
/*!40000 ALTER TABLE `exam_mark_distributions` DISABLE KEYS */;
INSERT INTO `exam_mark_distributions` VALUES (1,NULL,'Theory/Written',75.00,26.25,'theory',1,1,NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(2,NULL,'Attendance',4.00,0.00,'practical',2,1,NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(3,NULL,'Practical/Internal',21.00,10.00,'practical',3,1,NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40');
/*!40000 ALTER TABLE `exam_mark_distributions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exam_positions`
--

DROP TABLE IF EXISTS `exam_positions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_positions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `exam_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `total_obtained` decimal(8,2) NOT NULL DEFAULT '0.00',
  `total_full_marks` decimal(8,2) NOT NULL DEFAULT '0.00',
  `percentage` decimal(6,2) NOT NULL DEFAULT '0.00',
  `gpa` decimal(4,2) DEFAULT NULL,
  `overall_grade` varchar(5) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `class_rank` smallint unsigned DEFAULT NULL,
  `section_rank` smallint unsigned DEFAULT NULL,
  `is_pass` tinyint(1) NOT NULL DEFAULT '0',
  `is_absent` tinyint(1) NOT NULL DEFAULT '0',
  `absent_subjects` smallint unsigned NOT NULL DEFAULT '0',
  `failed_subjects` smallint unsigned NOT NULL DEFAULT '0',
  `subject_results` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_positions_unique` (`tenant_id`,`exam_id`,`student_id`),
  KEY `exam_positions_tenant_id_exam_id_class_id_index` (`tenant_id`,`exam_id`,`class_id`),
  KEY `exam_positions_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exam_positions`
--

LOCK TABLES `exam_positions` WRITE;
/*!40000 ALTER TABLE `exam_positions` DISABLE KEYS */;
/*!40000 ALTER TABLE `exam_positions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exam_schedules`
--

DROP TABLE IF EXISTS `exam_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exam_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `program_level_id` bigint unsigned DEFAULT NULL,
  `batch_id` bigint unsigned DEFAULT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `exam_date` date DEFAULT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `room_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `full_mark` smallint unsigned NOT NULL DEFAULT '100',
  `passing_mark` smallint unsigned NOT NULL DEFAULT '35',
  `theory_full_marks` smallint unsigned NOT NULL DEFAULT '75',
  `theory_pass_marks` decimal(6,2) NOT NULL DEFAULT '26.25',
  `practical_full_marks` smallint unsigned NOT NULL DEFAULT '25',
  `practical_pass_marks` decimal(6,2) NOT NULL DEFAULT '10.00',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `exam_schedule_tenant_unique` (`tenant_id`,`exam_id`,`class_id`,`section_id`,`subject_id`),
  KEY `exam_schedules_exam_id_class_id_index` (`exam_id`,`class_id`),
  KEY `es_tenant_exam_class_idx` (`tenant_id`,`exam_id`,`class_id`),
  KEY `exam_schedules_tenant_id_index` (`tenant_id`),
  KEY `exam_schedules_program_level_id_index` (`program_level_id`),
  KEY `exam_schedules_batch_id_index` (`batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exam_schedules`
--

LOCK TABLES `exam_schedules` WRITE;
/*!40000 ALTER TABLE `exam_schedules` DISABLE KEYS */;
/*!40000 ALTER TABLE `exam_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exam_terms`
--

DROP TABLE IF EXISTS `exam_terms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_terms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` tinyint unsigned NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exam_terms_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exam_terms`
--

LOCK TABLES `exam_terms` WRITE;
/*!40000 ALTER TABLE `exam_terms` DISABLE KEYS */;
INSERT INTO `exam_terms` VALUES (1,NULL,'First Term',1,1,NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(2,NULL,'Second Term',2,1,NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(3,NULL,'Final Term',3,1,NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40');
/*!40000 ALTER TABLE `exam_terms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exam_weightages`
--

DROP TABLE IF EXISTS `exam_weightages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exam_weightages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `exam_id` bigint unsigned NOT NULL,
  `component_exam_id` bigint unsigned NOT NULL,
  `weightage` decimal(5,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ew_unique` (`tenant_id`,`exam_id`,`component_exam_id`),
  KEY `exam_weightages_exam_id_foreign` (`exam_id`),
  KEY `exam_weightages_component_exam_id_foreign` (`component_exam_id`),
  KEY `exam_weightages_tenant_id_index` (`tenant_id`),
  CONSTRAINT `exam_weightages_component_exam_id_foreign` FOREIGN KEY (`component_exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE,
  CONSTRAINT `exam_weightages_exam_id_foreign` FOREIGN KEY (`exam_id`) REFERENCES `exams` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exam_weightages`
--

LOCK TABLES `exam_weightages` WRITE;
/*!40000 ALTER TABLE `exam_weightages` DISABLE KEYS */;
/*!40000 ALTER TABLE `exam_weightages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `exams`
--

DROP TABLE IF EXISTS `exams`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `exams` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `program_id` bigint unsigned DEFAULT NULL,
  `program_level_id` bigint unsigned DEFAULT NULL,
  `grading_system` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'neb_marks_grade',
  `scope_type` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'k12' COMMENT 'k12|higher_ed|both',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `result_date` date DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `academic_session_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `exam_term_id` bigint unsigned DEFAULT NULL,
  `exam_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'neb_grade',
  `mark_distribution` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `is_publish` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `exams_tenant_id_index` (`tenant_id`),
  KEY `exams_academic_session_id_index` (`academic_session_id`),
  KEY `exams_program_id_foreign` (`program_id`),
  KEY `exams_program_level_id_foreign` (`program_level_id`),
  CONSTRAINT `exams_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `exams_program_level_id_foreign` FOREIGN KEY (`program_level_id`) REFERENCES `program_levels` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `exams`
--

LOCK TABLES `exams` WRITE;
/*!40000 ALTER TABLE `exams` DISABLE KEYS */;
/*!40000 ALTER TABLE `exams` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `faculties`
--

DROP TABLE IF EXISTS `faculties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `faculties` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint NOT NULL DEFAULT '1',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `faculties_tenant_id_is_delete_index` (`tenant_id`,`is_delete`),
  KEY `faculties_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `faculties`
--

LOCK TABLES `faculties` WRITE;
/*!40000 ALTER TABLE `faculties` DISABLE KEYS */;
/*!40000 ALTER TABLE `faculties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `answer` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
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
-- Table structure for table `fee_arrears_snapshots`
--

DROP TABLE IF EXISTS `fee_arrears_snapshots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_arrears_snapshots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `snapshot_date` date NOT NULL COMMENT 'The billing period this snapshot captures',
  `arrears_amount` decimal(10,2) NOT NULL DEFAULT '0.00' COMMENT 'Total unpaid balance carried from previous periods',
  `unpaid_fee_ids` json DEFAULT NULL COMMENT 'The specific student_fee IDs contributing to arrears',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fas_unique` (`tenant_id`,`student_id`,`snapshot_date`),
  KEY `fee_arrears_snapshots_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_arrears_snapshots`
--

LOCK TABLES `fee_arrears_snapshots` WRITE;
/*!40000 ALTER TABLE `fee_arrears_snapshots` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_arrears_snapshots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_configs`
--

DROP TABLE IF EXISTS `fee_configs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_configs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_configs_tenant_id_key_unique` (`tenant_id`,`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_configs`
--

LOCK TABLES `fee_configs` WRITE;
/*!40000 ALTER TABLE `fee_configs` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_configs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_credit_notes`
--

DROP TABLE IF EXISTS `fee_credit_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_credit_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credit_note_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `original_fee_id` bigint unsigned NOT NULL COMMENT 'The student_fee being reversed',
  `reversal_amount` decimal(10,2) NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reversal' COMMENT 'reversal | correction | overpayment | scholarship',
  `created_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_credit_notes_credit_note_no_unique` (`credit_note_no`),
  KEY `cn_tenant_student_idx` (`tenant_id`,`student_id`),
  KEY `fee_credit_notes_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_credit_notes`
--

LOCK TABLES `fee_credit_notes` WRITE;
/*!40000 ALTER TABLE `fee_credit_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_credit_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_credit_notes_v2`
--

DROP TABLE IF EXISTS `fee_credit_notes_v2`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_credit_notes_v2` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `credit_note_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `fee_invoice_line_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('overbilling','waiver','correction','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'correction',
  `status` enum('draft','approved','applied') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_credit_notes_v2_credit_note_no_unique` (`credit_note_no`),
  KEY `fee_credit_notes_v2_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_credit_notes_v2_student_id_foreign` (`student_id`),
  KEY `fee_credit_notes_v2_fee_invoice_line_id_foreign` (`fee_invoice_line_id`),
  KEY `fee_credit_notes_v2_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `fcn_tenant_student` (`tenant_id`,`student_id`),
  KEY `fcn_tenant_status` (`tenant_id`,`status`),
  CONSTRAINT `fee_credit_notes_v2_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices_v2` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fee_credit_notes_v2_fee_invoice_line_id_foreign` FOREIGN KEY (`fee_invoice_line_id`) REFERENCES `fee_invoice_lines` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_credit_notes_v2_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_credit_notes_v2_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_credit_notes_v2`
--

LOCK TABLES `fee_credit_notes_v2` WRITE;
/*!40000 ALTER TABLE `fee_credit_notes_v2` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_credit_notes_v2` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_debit_notes`
--

DROP TABLE IF EXISTS `fee_debit_notes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_debit_notes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `debit_note_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `fee_type_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('draft','approved','applied') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_debit_notes_debit_note_no_unique` (`debit_note_no`),
  KEY `fee_debit_notes_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_debit_notes_student_id_foreign` (`student_id`),
  KEY `fee_debit_notes_fee_type_id_foreign` (`fee_type_id`),
  KEY `fee_debit_notes_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `fdn_tenant_student` (`tenant_id`,`student_id`),
  KEY `fdn_tenant_status` (`tenant_id`,`status`),
  CONSTRAINT `fee_debit_notes_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices_v2` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fee_debit_notes_fee_type_id_foreign` FOREIGN KEY (`fee_type_id`) REFERENCES `fee_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_debit_notes_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_debit_notes_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_debit_notes`
--

LOCK TABLES `fee_debit_notes` WRITE;
/*!40000 ALTER TABLE `fee_debit_notes` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_debit_notes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_group_items`
--

DROP TABLE IF EXISTS `fee_group_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_group_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fee_group_id` bigint unsigned NOT NULL,
  `fee_type_id` bigint unsigned NOT NULL,
  `due_date` date DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fgi_group_type_unique` (`fee_group_id`,`fee_type_id`),
  KEY `fee_group_items_fee_type_id_foreign` (`fee_type_id`),
  KEY `fee_group_items_tenant_id_index` (`tenant_id`),
  CONSTRAINT `fee_group_items_fee_group_id_foreign` FOREIGN KEY (`fee_group_id`) REFERENCES `fee_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_group_items_fee_type_id_foreign` FOREIGN KEY (`fee_type_id`) REFERENCES `fee_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_group_items`
--

LOCK TABLES `fee_group_items` WRITE;
/*!40000 ALTER TABLE `fee_group_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_group_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_groups`
--

DROP TABLE IF EXISTS `fee_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_groups` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_session_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint NOT NULL DEFAULT '1',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_groups_tenant_id_is_delete_index` (`tenant_id`,`is_delete`),
  KEY `fee_groups_tenant_id_index` (`tenant_id`),
  KEY `fee_groups_academic_session_id_index` (`academic_session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_groups`
--

LOCK TABLES `fee_groups` WRITE;
/*!40000 ALTER TABLE `fee_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_groups` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_invoice_lines`
--

DROP TABLE IF EXISTS `fee_invoice_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_invoice_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `fee_type_id` bigint unsigned DEFAULT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `quantity` smallint unsigned NOT NULL DEFAULT '1',
  `unit_amount` decimal(12,2) NOT NULL,
  `discount_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_amount` decimal(12,2) NOT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `line_type` enum('regular','additional','custom','opening_balance','late_fee') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'regular',
  `payment_period_id` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_invoice_lines_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_invoice_lines_payment_period_id_foreign` (`payment_period_id`),
  KEY `fee_invoice_lines_fee_type_id_foreign` (`fee_type_id`),
  KEY `fil_tenant_invoice` (`tenant_id`,`fee_invoice_id`),
  CONSTRAINT `fee_invoice_lines_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices_v2` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_invoice_lines_fee_type_id_foreign` FOREIGN KEY (`fee_type_id`) REFERENCES `fee_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoice_lines_payment_period_id_foreign` FOREIGN KEY (`payment_period_id`) REFERENCES `payment_periods` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_invoice_lines`
--

LOCK TABLES `fee_invoice_lines` WRITE;
/*!40000 ALTER TABLE `fee_invoice_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_invoice_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_invoices`
--

DROP TABLE IF EXISTS `fee_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_invoices` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `fee_ids` json NOT NULL COMMENT 'Array of student_fee IDs included in this invoice',
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `discount_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `net_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid' COMMENT 'unpaid | partial | paid | cancelled',
  `sent_at` datetime DEFAULT NULL,
  `sent_via` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'email | sms | whatsapp',
  `created_by` bigint unsigned DEFAULT NULL,
  `due_date` datetime DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_invoices_invoice_no_unique` (`invoice_no`),
  KEY `fi_tenant_student_idx` (`tenant_id`,`student_id`),
  KEY `fee_invoices_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_invoices`
--

LOCK TABLES `fee_invoices` WRITE;
/*!40000 ALTER TABLE `fee_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_invoices` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_invoices_v2`
--

DROP TABLE IF EXISTS `fee_invoices_v2`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_invoices_v2` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `invoice_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `academic_session_id` bigint unsigned NOT NULL,
  `fiscal_year_id` bigint unsigned DEFAULT NULL,
  `payment_period_id` bigint unsigned DEFAULT NULL,
  `status` enum('draft','published','partial','paid','cancelled','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `subtotal` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount_total` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `due_date` date DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancellation_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_invoices_v2_invoice_no_unique` (`invoice_no`),
  KEY `fee_invoices_v2_fiscal_year_id_foreign` (`fiscal_year_id`),
  KEY `fee_invoices_v2_payment_period_id_foreign` (`payment_period_id`),
  KEY `fee_invoices_v2_student_id_foreign` (`student_id`),
  KEY `fee_invoices_v2_class_id_foreign` (`class_id`),
  KEY `fee_invoices_v2_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `fiv2_tenant_student` (`tenant_id`,`student_id`),
  KEY `fiv2_tenant_status` (`tenant_id`,`status`),
  KEY `fiv2_tenant_session` (`tenant_id`,`academic_session_id`),
  KEY `fiv2_tenant_due` (`tenant_id`,`due_date`),
  CONSTRAINT `fee_invoices_v2_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_invoices_v2_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoices_v2_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoices_v2_payment_period_id_foreign` FOREIGN KEY (`payment_period_id`) REFERENCES `payment_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_invoices_v2_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_invoices_v2`
--

LOCK TABLES `fee_invoices_v2` WRITE;
/*!40000 ALTER TABLE `fee_invoices_v2` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_invoices_v2` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_payment_allocations`
--

DROP TABLE IF EXISTS `fee_payment_allocations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payment_allocations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fee_payment_id` bigint unsigned NOT NULL,
  `fee_invoice_line_id` bigint unsigned NOT NULL,
  `allocated_amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_payment_allocations_fee_payment_id_foreign` (`fee_payment_id`),
  KEY `fee_payment_allocations_fee_invoice_line_id_foreign` (`fee_invoice_line_id`),
  KEY `fpa_tenant_payment` (`tenant_id`,`fee_payment_id`),
  CONSTRAINT `fee_payment_allocations_fee_invoice_line_id_foreign` FOREIGN KEY (`fee_invoice_line_id`) REFERENCES `fee_invoice_lines` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_payment_allocations_fee_payment_id_foreign` FOREIGN KEY (`fee_payment_id`) REFERENCES `fee_payments_v2` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_payment_allocations`
--

LOCK TABLES `fee_payment_allocations` WRITE;
/*!40000 ALTER TABLE `fee_payment_allocations` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_payment_allocations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_payments`
--

DROP TABLE IF EXISTS `fee_payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_fee_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_date` date NOT NULL,
  `transaction_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `idempotency_key` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Unique key per payment submission — prevents duplicate processing',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `collected_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_payments_student_fee_id_foreign` (`student_fee_id`),
  KEY `fee_payments_tenant_id_student_fee_id_index` (`tenant_id`,`student_fee_id`),
  KEY `fee_payments_tenant_id_index` (`tenant_id`),
  KEY `fee_payments_receipt_no_index` (`receipt_no`),
  KEY `fp_idempotency_idx` (`idempotency_key`),
  CONSTRAINT `fee_payments_student_fee_id_foreign` FOREIGN KEY (`student_fee_id`) REFERENCES `student_fees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_payments`
--

LOCK TABLES `fee_payments` WRITE;
/*!40000 ALTER TABLE `fee_payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_payments_v2`
--

DROP TABLE IF EXISTS `fee_payments_v2`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_payments_v2` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `receipt_no` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fee_invoice_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `payment_method_key` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `bank_profile_id` bigint unsigned DEFAULT NULL,
  `transaction_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_pidx` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_provider` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `idempotency_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `collected_by` bigint unsigned DEFAULT NULL,
  `payment_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fee_payments_v2_receipt_no_unique` (`receipt_no`),
  UNIQUE KEY `fee_payments_v2_gateway_pidx_unique` (`gateway_pidx`),
  KEY `fee_payments_v2_fee_invoice_id_foreign` (`fee_invoice_id`),
  KEY `fee_payments_v2_student_id_foreign` (`student_id`),
  KEY `fee_payments_v2_bank_profile_id_foreign` (`bank_profile_id`),
  KEY `fee_payments_v2_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `fpv2_tenant_student` (`tenant_id`,`student_id`),
  KEY `fpv2_tenant_invoice` (`tenant_id`,`fee_invoice_id`),
  KEY `fpv2_tenant_date` (`tenant_id`,`payment_date`),
  KEY `fee_payments_v2_idempotency_key_index` (`idempotency_key`),
  CONSTRAINT `fee_payments_v2_bank_profile_id_foreign` FOREIGN KEY (`bank_profile_id`) REFERENCES `bank_profiles` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_payments_v2_fee_invoice_id_foreign` FOREIGN KEY (`fee_invoice_id`) REFERENCES `fee_invoices_v2` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `fee_payments_v2_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_payments_v2_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_payments_v2`
--

LOCK TABLES `fee_payments_v2` WRITE;
/*!40000 ALTER TABLE `fee_payments_v2` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_payments_v2` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_refunds`
--

DROP TABLE IF EXISTS `fee_refunds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_refunds` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `fee_payment_id` bigint unsigned DEFAULT NULL COMMENT 'Payment that is being refunded',
  `refund_amount` decimal(10,2) NOT NULL,
  `refund_method` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'cash',
  `refunded_at` datetime NOT NULL,
  `reason` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reference_no` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `processed_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_refunds_tenant_id_student_id_index` (`tenant_id`,`student_id`),
  KEY `fee_refunds_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_refunds`
--

LOCK TABLES `fee_refunds` WRITE;
/*!40000 ALTER TABLE `fee_refunds` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_refunds` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_structure_matrix`
--

DROP TABLE IF EXISTS `fee_structure_matrix`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_structure_matrix` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fee_type_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `program_id` bigint unsigned DEFAULT NULL,
  `program_level_id` bigint unsigned DEFAULT NULL,
  `academic_session_id` bigint unsigned NOT NULL,
  `payment_period_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fsm_unique` (`tenant_id`,`fee_type_id`,`class_id`,`section_id`,`academic_session_id`,`payment_period_id`),
  KEY `fee_structure_matrix_fee_type_id_foreign` (`fee_type_id`),
  KEY `fee_structure_matrix_payment_period_id_foreign` (`payment_period_id`),
  KEY `fee_structure_matrix_class_id_foreign` (`class_id`),
  KEY `fee_structure_matrix_section_id_foreign` (`section_id`),
  KEY `fsm_tenant_session` (`tenant_id`,`academic_session_id`),
  KEY `fsm_tenant_class` (`tenant_id`,`class_id`),
  KEY `fee_structure_matrix_program_id_index` (`program_id`),
  KEY `fee_structure_matrix_program_level_id_index` (`program_level_id`),
  CONSTRAINT `fee_structure_matrix_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_structure_matrix_fee_type_id_foreign` FOREIGN KEY (`fee_type_id`) REFERENCES `fee_types` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fee_structure_matrix_payment_period_id_foreign` FOREIGN KEY (`payment_period_id`) REFERENCES `payment_periods` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_structure_matrix_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_structure_matrix`
--

LOCK TABLES `fee_structure_matrix` WRITE;
/*!40000 ALTER TABLE `fee_structure_matrix` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_structure_matrix` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fee_types`
--

DROP TABLE IF EXISTS `fee_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fee_types` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_id` bigint unsigned DEFAULT NULL,
  `program_level_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `late_fee_per_day` decimal(8,2) NOT NULL DEFAULT '0.00',
  `frequency` enum('monthly','quarterly','yearly','one_time') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'yearly',
  `is_recurring` tinyint(1) NOT NULL DEFAULT '0',
  `is_discountable` tinyint(1) NOT NULL DEFAULT '1',
  `is_advanceable` tinyint(1) NOT NULL DEFAULT '0',
  `chart_account_id` bigint unsigned DEFAULT NULL,
  `fee_category` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'academic' COMMENT 'academic|transport|hostel|library|coaching|canteen|other',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint NOT NULL DEFAULT '1',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `fee_types_tenant_id_is_delete_index` (`tenant_id`,`is_delete`),
  KEY `fee_types_tenant_id_index` (`tenant_id`),
  KEY `fee_types_program_id_foreign` (`program_id`),
  KEY `fee_types_program_level_id_foreign` (`program_level_id`),
  KEY `fee_types_chart_account_id_foreign` (`chart_account_id`),
  CONSTRAINT `fee_types_chart_account_id_foreign` FOREIGN KEY (`chart_account_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_types_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `fee_types_program_level_id_foreign` FOREIGN KEY (`program_level_id`) REFERENCES `program_levels` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fee_types`
--

LOCK TABLES `fee_types` WRITE;
/*!40000 ALTER TABLE `fee_types` DISABLE KEYS */;
/*!40000 ALTER TABLE `fee_types` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_approval_requests`
--

DROP TABLE IF EXISTS `finance_approval_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `finance_approval_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_by` bigint unsigned DEFAULT NULL,
  `reviewed_by` bigint unsigned DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `office_account_id` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `finance_approval_requests_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `finance_approval_requests_office_account_id_foreign` (`office_account_id`),
  KEY `finance_approval_requests_requested_by_foreign` (`requested_by`),
  KEY `finance_approval_requests_reviewed_by_foreign` (`reviewed_by`),
  KEY `finance_approval_queue_idx` (`tenant_id`,`status`,`request_type`),
  KEY `finance_approval_requests_tenant_id_index` (`tenant_id`),
  CONSTRAINT `finance_approval_requests_office_account_id_foreign` FOREIGN KEY (`office_account_id`) REFERENCES `office_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_approval_requests_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_approval_requests_reviewed_by_foreign` FOREIGN KEY (`reviewed_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `finance_approval_requests_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_approval_requests`
--

LOCK TABLES `finance_approval_requests` WRITE;
/*!40000 ALTER TABLE `finance_approval_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `finance_approval_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finance_audit_log`
--

DROP TABLE IF EXISTS `finance_audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `finance_audit_log` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `actor_id` bigint unsigned DEFAULT NULL,
  `actor_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `actor_role` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `action` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entity_id` bigint unsigned DEFAULT NULL,
  `entity_ref_no` varchar(60) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `old_values` json DEFAULT NULL,
  `new_values` json DEFAULT NULL,
  `amount` decimal(12,2) DEFAULT NULL,
  `student_id` bigint unsigned DEFAULT NULL,
  `student_name` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ad_timestamp` datetime NOT NULL,
  `bs_display` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `fal_entity` (`tenant_id`,`entity_type`,`entity_id`),
  KEY `fal_actor` (`tenant_id`,`actor_id`),
  KEY `fal_student` (`tenant_id`,`student_id`),
  KEY `fal_action` (`tenant_id`,`action`),
  KEY `fal_timestamp` (`tenant_id`,`ad_timestamp`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finance_audit_log`
--

LOCK TABLES `finance_audit_log` WRITE;
/*!40000 ALTER TABLE `finance_audit_log` DISABLE KEYS */;
/*!40000 ALTER TABLE `finance_audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fiscal_years`
--

DROP TABLE IF EXISTS `fiscal_years`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fiscal_years` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `bs_label` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_current` tinyint(1) NOT NULL DEFAULT '0',
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `fiscal_years_tenant_id_name_unique` (`tenant_id`,`name`),
  KEY `fiscal_years_tenant_id_is_current_index` (`tenant_id`,`is_current`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fiscal_years`
--

LOCK TABLES `fiscal_years` WRITE;
/*!40000 ALTER TABLE `fiscal_years` DISABLE KEYS */;
/*!40000 ALTER TABLE `fiscal_years` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `galleries`
--

DROP TABLE IF EXISTS `galleries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `galleries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `cover_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `gallery_id` bigint unsigned NOT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `caption` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `severity` enum('info','warning','danger') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'info',
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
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
-- Table structure for table `he_adhoc_lecture_sections`
--

DROP TABLE IF EXISTS `he_adhoc_lecture_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `he_adhoc_lecture_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `adhoc_lecture_id` bigint unsigned NOT NULL,
  `he_section_id` bigint unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `he_adhoc_lecture_sections_adhoc_lecture_id_he_section_id_unique` (`adhoc_lecture_id`,`he_section_id`),
  CONSTRAINT `he_adhoc_lecture_sections_adhoc_lecture_id_foreign` FOREIGN KEY (`adhoc_lecture_id`) REFERENCES `he_adhoc_lectures` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `he_adhoc_lecture_sections`
--

LOCK TABLES `he_adhoc_lecture_sections` WRITE;
/*!40000 ALTER TABLE `he_adhoc_lecture_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `he_adhoc_lecture_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `he_adhoc_lectures`
--

DROP TABLE IF EXISTS `he_adhoc_lectures`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `he_adhoc_lectures` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date` date NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `room_number` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `lecture_type` enum('lecture','tutorial','lab','practical','seminar','combined','substitution','extra') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'lecture',
  `reason` enum('extra_class','makeup_class','combined_sections','teacher_substitution','special_event','lab_session','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'extra_class',
  `is_combined` tinyint(1) NOT NULL DEFAULT '0',
  `combine_label` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` enum('scheduled','conducted','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `conducted_at` datetime DEFAULT NULL,
  `conducted_by` bigint unsigned DEFAULT NULL,
  `payroll_processed` tinyint(1) NOT NULL DEFAULT '0',
  `payroll_adjustment_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `he_adhoc_lectures_tenant_id_teacher_id_date_index` (`tenant_id`,`teacher_id`,`date`),
  KEY `he_adhoc_lectures_tenant_id_date_status_index` (`tenant_id`,`date`,`status`),
  KEY `he_adhoc_lectures_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `he_adhoc_lectures`
--

LOCK TABLES `he_adhoc_lectures` WRITE;
/*!40000 ALTER TABLE `he_adhoc_lectures` DISABLE KEYS */;
/*!40000 ALTER TABLE `he_adhoc_lectures` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `he_sections`
--

DROP TABLE IF EXISTS `he_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `he_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_id` bigint unsigned NOT NULL,
  `program_level_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `he_sections_tenant_id_program_id_program_level_id_batch_id_index` (`tenant_id`,`program_id`,`program_level_id`,`batch_id`),
  KEY `he_sections_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `he_sections`
--

LOCK TABLES `he_sections` WRITE;
/*!40000 ALTER TABLE `he_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `he_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `he_subject_attendances`
--

DROP TABLE IF EXISTS `he_subject_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `he_subject_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `program_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned DEFAULT NULL,
  `level_id` bigint unsigned DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `attendance_type` tinyint unsigned NOT NULL,
  `remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `he_subject_att_unique` (`tenant_id`,`student_id`,`subject_id`,`attendance_date`),
  KEY `he_subject_attendances_student_id_foreign` (`student_id`),
  KEY `he_subject_attendances_created_by_foreign` (`created_by`),
  KEY `he_subject_att_prog_idx` (`tenant_id`,`program_id`,`subject_id`,`attendance_date`),
  KEY `he_subject_attendances_tenant_id_index` (`tenant_id`),
  CONSTRAINT `he_subject_attendances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `he_subject_attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `he_subject_attendances_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `he_subject_attendances`
--

LOCK TABLES `he_subject_attendances` WRITE;
/*!40000 ALTER TABLE `he_subject_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `he_subject_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `homework_submits`
--

DROP TABLE IF EXISTS `homework_submits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `homework_submits` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `homework_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `document_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marks` decimal(8,2) DEFAULT NULL,
  `feedback` longtext COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'submitted',
  `evaluated_by` bigint unsigned DEFAULT NULL,
  `evaluated_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `homework_submits_homework_id_index` (`homework_id`),
  KEY `homework_submits_student_id_index` (`student_id`),
  KEY `homework_submits_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `homework_submits`
--

LOCK TABLES `homework_submits` WRITE;
/*!40000 ALTER TABLE `homework_submits` DISABLE KEYS */;
/*!40000 ALTER TABLE `homework_submits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `homeworks`
--

DROP TABLE IF EXISTS `homeworks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `homeworks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `task_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'homework',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `he_program_id` bigint unsigned DEFAULT NULL,
  `he_batch_id` bigint unsigned DEFAULT NULL,
  `he_level_id` bigint unsigned DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `homework_date` date DEFAULT NULL,
  `submission_date` date DEFAULT NULL,
  `max_marks` int unsigned NOT NULL DEFAULT '0',
  `weightage` decimal(5,2) NOT NULL DEFAULT '0.00',
  `grading_mode` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'binary',
  `description` longtext COLLATE utf8mb4_unicode_ci,
  `document_file` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `homeworks_tenant_id_index` (`tenant_id`),
  KEY `homeworks_task_type_index` (`task_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `homeworks`
--

LOCK TABLES `homeworks` WRITE;
/*!40000 ALTER TABLE `homeworks` DISABLE KEYS */;
/*!40000 ALTER TABLE `homeworks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_allotments`
--

DROP TABLE IF EXISTS `hostel_allotments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_allotments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `hostel_id` bigint unsigned NOT NULL,
  `hostel_room_id` bigint unsigned NOT NULL,
  `allotted_at` date NOT NULL,
  `vacated_at` date DEFAULT NULL,
  `status` enum('Active','Vacated') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Active',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hostel_allotments_student_id_foreign` (`student_id`),
  KEY `hostel_allotments_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_allotments_hostel_room_id_foreign` (`hostel_room_id`),
  KEY `hostel_allotments_tenant_id_hostel_id_status_index` (`tenant_id`,`hostel_id`,`status`),
  KEY `hostel_allotments_tenant_id_hostel_room_id_status_index` (`tenant_id`,`hostel_room_id`,`status`),
  KEY `hostel_student_status_idx` (`tenant_id`,`student_id`,`status`),
  KEY `hostel_allotments_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostel_allotments_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `hostel_allotments_hostel_room_id_foreign` FOREIGN KEY (`hostel_room_id`) REFERENCES `hostel_rooms` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `hostel_allotments_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_allotments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_allotments`
--

LOCK TABLES `hostel_allotments` WRITE;
/*!40000 ALTER TABLE `hostel_allotments` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_allotments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_attendances`
--

DROP TABLE IF EXISTS `hostel_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `hostel_id` bigint unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `status` enum('Present','Absent','On_Leave','Late_Entry') COLLATE utf8mb4_unicode_ci NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `marked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hostel_attendance_student_date_unique` (`tenant_id`,`student_id`,`attendance_date`),
  KEY `hostel_attendances_student_id_foreign` (`student_id`),
  KEY `hostel_attendances_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_attendances_marked_by_foreign` (`marked_by`),
  KEY `hostel_attendances_tenant_id_hostel_id_attendance_date_index` (`tenant_id`,`hostel_id`,`attendance_date`),
  KEY `hostel_attendances_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostel_attendances_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_attendances_marked_by_foreign` FOREIGN KEY (`marked_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_attendances_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_attendances`
--

LOCK TABLES `hostel_attendances` WRITE;
/*!40000 ALTER TABLE `hostel_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_fee_collections`
--

DROP TABLE IF EXISTS `hostel_fee_collections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_fee_collections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `hostel_id` bigint unsigned NOT NULL,
  `hostel_allotment_id` bigint unsigned DEFAULT NULL,
  `student_fee_id` bigint unsigned DEFAULT NULL,
  `recurring_billing_schedule_id` bigint unsigned DEFAULT NULL,
  `billing_month` date NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','partial','paid','waived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_date` date DEFAULT NULL,
  `payment_method` enum('cash','bank','cheque','online') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collected_by` bigint unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hostel_fee_student_month_unique` (`tenant_id`,`student_id`,`billing_month`),
  KEY `hostel_fee_collections_student_id_foreign` (`student_id`),
  KEY `hostel_fee_collections_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_fee_collections_hostel_allotment_id_foreign` (`hostel_allotment_id`),
  KEY `hostel_fee_collections_collected_by_foreign` (`collected_by`),
  KEY `hostel_fee_collections_tenant_id_billing_month_status_index` (`tenant_id`,`billing_month`,`status`),
  KEY `hostel_fee_collections_tenant_id_hostel_id_billing_month_index` (`tenant_id`,`hostel_id`,`billing_month`),
  KEY `hostel_fee_collections_tenant_id_index` (`tenant_id`),
  KEY `hostel_fee_collections_student_fee_id_foreign` (`student_fee_id`),
  KEY `hfc_recurring_schedule_fk` (`recurring_billing_schedule_id`),
  CONSTRAINT `hfc_recurring_schedule_fk` FOREIGN KEY (`recurring_billing_schedule_id`) REFERENCES `recurring_billing_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_fee_collections_collected_by_foreign` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_fee_collections_hostel_allotment_id_foreign` FOREIGN KEY (`hostel_allotment_id`) REFERENCES `hostel_allotments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_fee_collections_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_fee_collections_student_fee_id_foreign` FOREIGN KEY (`student_fee_id`) REFERENCES `student_fees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_fee_collections_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_fee_collections_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_fee_collections`
--

LOCK TABLES `hostel_fee_collections` WRITE;
/*!40000 ALTER TABLE `hostel_fee_collections` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_fee_collections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_gate_passes`
--

DROP TABLE IF EXISTS `hostel_gate_passes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_gate_passes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `hostel_id` bigint unsigned NOT NULL,
  `out_at` datetime NOT NULL,
  `expected_return_at` datetime NOT NULL,
  `returned_at` datetime DEFAULT NULL,
  `purpose` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('Outside','Returned','Cancelled','Overdue') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Outside',
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hostel_gate_passes_student_id_foreign` (`student_id`),
  KEY `hostel_gate_passes_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_gate_passes_approved_by_foreign` (`approved_by`),
  KEY `hostel_gate_passes_tenant_id_status_expected_return_at_index` (`tenant_id`,`status`,`expected_return_at`),
  KEY `hostel_gate_passes_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostel_gate_passes_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_gate_passes_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_gate_passes_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_gate_passes_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_gate_passes`
--

LOCK TABLES `hostel_gate_passes` WRITE;
/*!40000 ALTER TABLE `hostel_gate_passes` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_gate_passes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_maintenances`
--

DROP TABLE IF EXISTS `hostel_maintenances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_maintenances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hostel_id` bigint unsigned NOT NULL,
  `hostel_room_id` bigint unsigned DEFAULT NULL,
  `type` enum('plumbing','electrical','furniture','cleaning','safety','appliance','other') COLLATE utf8mb4_unicode_ci NOT NULL,
  `priority` enum('low','normal','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `requested_date` date NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estimated_cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `cost` decimal(12,2) NOT NULL DEFAULT '0.00',
  `approval_status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `status` enum('requested','approved','in_progress','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'requested',
  `requested_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `vendor_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `invoice_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `completion_note` text COLLATE utf8mb4_unicode_ci,
  `completed_at` date DEFAULT NULL,
  `rejection_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hostel_maintenances_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_maintenances_hostel_room_id_foreign` (`hostel_room_id`),
  KEY `hostel_maintenances_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostel_maintenances_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_maintenances_hostel_room_id_foreign` FOREIGN KEY (`hostel_room_id`) REFERENCES `hostel_rooms` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_maintenances`
--

LOCK TABLES `hostel_maintenances` WRITE;
/*!40000 ALTER TABLE `hostel_maintenances` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_maintenances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_rooms`
--

DROP TABLE IF EXISTS `hostel_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_rooms` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hostel_id` bigint unsigned NOT NULL,
  `room_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `capacity` int unsigned NOT NULL,
  `monthly_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `has_ac` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hostel_rooms_tenant_id_hostel_id_room_no_unique` (`tenant_id`,`hostel_id`,`room_no`),
  KEY `hostel_rooms_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_rooms_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostel_rooms_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_rooms_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_rooms`
--

LOCK TABLES `hostel_rooms` WRITE;
/*!40000 ALTER TABLE `hostel_rooms` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_rules`
--

DROP TABLE IF EXISTS `hostel_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `hostel_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `rule_description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `penalty_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hostel_rules_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_rules_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `hostel_rules_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostel_rules_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_rules_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_rules`
--

LOCK TABLES `hostel_rules` WRITE;
/*!40000 ALTER TABLE `hostel_rules` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_rules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostel_violations`
--

DROP TABLE IF EXISTS `hostel_violations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostel_violations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `hostel_id` bigint unsigned NOT NULL,
  `hostel_rule_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `fine_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `fine_status` enum('unpaid','paid','waived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `fine_payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `fine_paid_at` date DEFAULT NULL,
  `fine_collected_by` bigint unsigned DEFAULT NULL,
  `fine_note` text COLLATE utf8mb4_unicode_ci,
  `reported_at` date NOT NULL,
  `reported_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `hostel_violations_student_id_foreign` (`student_id`),
  KEY `hostel_violations_hostel_id_foreign` (`hostel_id`),
  KEY `hostel_violations_hostel_rule_id_foreign` (`hostel_rule_id`),
  KEY `hostel_violations_reported_by_foreign` (`reported_by`),
  KEY `hostel_violations_tenant_id_reported_at_index` (`tenant_id`,`reported_at`),
  KEY `hostel_violations_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostel_violations_hostel_id_foreign` FOREIGN KEY (`hostel_id`) REFERENCES `hostels` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_violations_hostel_rule_id_foreign` FOREIGN KEY (`hostel_rule_id`) REFERENCES `hostel_rules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_violations_reported_by_foreign` FOREIGN KEY (`reported_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `hostel_violations_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `hostel_violations_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostel_violations`
--

LOCK TABLES `hostel_violations` WRITE;
/*!40000 ALTER TABLE `hostel_violations` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostel_violations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `hostels`
--

DROP TABLE IF EXISTS `hostels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `hostels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('Boys','Girls','Staff','Mixed') COLLATE utf8mb4_unicode_ci NOT NULL,
  `warden_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `warden_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `hostels_tenant_id_name_unique` (`tenant_id`,`name`),
  KEY `hostels_tenant_id_index` (`tenant_id`),
  CONSTRAINT `hostels_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `hostels`
--

LOCK TABLES `hostels` WRITE;
/*!40000 ALTER TABLE `hostels` DISABLE KEYS */;
/*!40000 ALTER TABLE `hostels` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `id_card_templates`
--

DROP TABLE IF EXISTS `id_card_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `id_card_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `applicable_user` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student',
  `layout_width` decimal(8,2) NOT NULL DEFAULT '85.60',
  `layout_height` decimal(8,2) NOT NULL DEFAULT '54.00',
  `photo_style` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'circle',
  `photo_size` int unsigned NOT NULL DEFAULT '80',
  `top_space` int unsigned NOT NULL DEFAULT '10',
  `bottom_space` int unsigned NOT NULL DEFAULT '10',
  `left_space` int unsigned NOT NULL DEFAULT '10',
  `right_space` int unsigned NOT NULL DEFAULT '10',
  `signature_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `background_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accent_color` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#1a56a0',
  `text_color` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '#ffffff',
  `extra_content` text COLLATE utf8mb4_unicode_ci,
  `display_fields` json DEFAULT NULL COMMENT 'Ordered list of field keys to show on card body',
  `qr_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `qr_data_field` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'admission_number' COMMENT 'Which field value to encode in the QR code',
  `barcode_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `barcode_format` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'CODE128' COMMENT 'JsBarcode format: CODE128, EAN13, QR, etc.',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `is_delete` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `id_card_templates_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `id_card_templates`
--

LOCK TABLES `id_card_templates` WRITE;
/*!40000 ALTER TABLE `id_card_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `id_card_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impersonation_logs`
--

DROP TABLE IF EXISTS `impersonation_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impersonation_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `super_admin_id` bigint unsigned NOT NULL,
  `super_admin_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `impersonated_user_id` bigint unsigned DEFAULT NULL,
  `impersonated_user_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reason` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `started_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `ended_at` timestamp NULL DEFAULT NULL,
  `duration_seconds` int unsigned DEFAULT NULL,
  `entry_nonce` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `nonce_used` tinyint(1) NOT NULL DEFAULT '0',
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
INSERT INTO `impersonation_logs` VALUES (1,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','making student correction','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-17 10:44:47','2026-04-17 04:59:47',49,NULL,0),(2,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','to improve','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-17 14:12:35','2026-04-17 08:27:35',7,NULL,0),(3,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','issue: i have issue rerel eifdjlds fkldshflsfewrewr','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-17 14:13:39','2026-04-17 08:28:39',13,NULL,0),(4,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','Dolorum ipsum blanditiis placeat in voluptatem porro saepe tenetur quas similique aperiam neque quia sequi quibusdam mollit consequatur: Sint corrupti consequatur neque non odio','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 14:13:25','2026-04-18 08:28:25',9,NULL,0),(5,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','to change settinf','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:09:37','2026-04-18 10:24:37',7,NULL,0),(6,1,'Super Admin','af2d6564-1bc1-455c-9421-0a25d41311db','SSS',33,'Sachin','to chaneg ew','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:09:55','2026-04-18 10:24:55',11,NULL,0),(7,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdfddadfdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:10:08','2026-04-18 10:25:08',9,NULL,0),(8,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdfdsfsdfdsfdsa','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:10:59','2026-04-18 10:25:59',19,NULL,0),(9,1,'Super Admin','af2d6564-1bc1-455c-9421-0a25d41311db','SSS',33,'Sachin','asdsadsdsdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:11:16','2026-04-18 10:26:16',12,NULL,0),(10,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','asdsadasds','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:12:37','2026-04-18 10:27:37',67,NULL,0),(11,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','sdsdasddasdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:31:09',NULL,NULL,NULL,0),(12,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdasdasdsads','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:31:27',NULL,NULL,NULL,0),(13,1,'Super Admin','af2d6564-1bc1-455c-9421-0a25d41311db','SSS',33,'Sachin','sadsdsdsds','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:32:47',NULL,NULL,NULL,0),(14,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdddfdfdsfdf','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:29:51','2026-04-18 10:44:51',3,NULL,0),(15,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','dfasdfdfdsfdsfd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:30:08','2026-04-18 10:45:08',12,NULL,0),(16,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','asdsdsddsfdsf','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:30:34','2026-04-18 10:45:34',19,NULL,0),(17,1,'Super Admin','73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',14,'example','Ducimus qui et in aut qui et non dolore beatae sint eiusmod et dolorem amet laborum Assumenda aut culpa illum: Earum enim eum dolorum occaecat at aut pariatur','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 16:30:49','2026-04-18 10:45:49',3,NULL,0),(18,1,'Super Admin','d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',5,'Sachin Adhikari','sdsdsdsdsdsd','127.0.0.1','Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/129.0.0.0 Safari/537.36','2026-04-18 10:47:23',NULL,NULL,NULL,0);
/*!40000 ALTER TABLE `impersonation_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `impersonation_requests`
--

DROP TABLE IF EXISTS `impersonation_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `impersonation_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `requested_by_user_id` bigint unsigned NOT NULL,
  `requested_by_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issue_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `issue_description` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('pending','approved','rejected','completed','expired') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `handled_by_admin_id` bigint unsigned DEFAULT NULL,
  `handled_by_admin_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `rejection_note` text COLLATE utf8mb4_unicode_ci,
  `impersonation_log_id` bigint unsigned DEFAULT NULL,
  `expires_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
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
-- Table structure for table `import_batches`
--

DROP TABLE IF EXISTS `import_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `import_batches` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `filename` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` enum('queued','processing','completed','failed','cancelled','mapping') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `mode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bulk',
  `mapped_class_id` bigint unsigned DEFAULT NULL,
  `mapped_section_id` bigint unsigned DEFAULT NULL,
  `csv_class_pairs` json DEFAULT NULL,
  `class_mapping` json DEFAULT NULL,
  `column_mapping` json DEFAULT NULL,
  `ai_analysis` json DEFAULT NULL,
  `column_map_confirmed` tinyint(1) NOT NULL DEFAULT '0',
  `total_rows` int NOT NULL DEFAULT '0',
  `processed_rows` int NOT NULL DEFAULT '0',
  `failed_rows` int NOT NULL DEFAULT '0',
  `errors` json DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `import_batches_user_id_foreign` (`user_id`),
  KEY `import_batches_tenant_id_index` (`tenant_id`),
  CONSTRAINT `import_batches_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `import_batches`
--

LOCK TABLES `import_batches` WRITE;
/*!40000 ALTER TABLE `import_batches` DISABLE KEYS */;
/*!40000 ALTER TABLE `import_batches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_categories`
--

DROP TABLE IF EXISTS `inventory_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_categories_tenant_id_name_unique` (`tenant_id`,`name`),
  KEY `inventory_categories_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_categories`
--

LOCK TABLES `inventory_categories` WRITE;
/*!40000 ALTER TABLE `inventory_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_issue_items`
--

DROP TABLE IF EXISTS `inventory_issue_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_issue_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inventory_issue_id` bigint unsigned NOT NULL,
  `inventory_category_id` bigint unsigned DEFAULT NULL,
  `inventory_product_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT '1.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_issue_items_inventory_issue_id_foreign` (`inventory_issue_id`),
  KEY `inventory_issue_items_inventory_category_id_foreign` (`inventory_category_id`),
  KEY `inventory_issue_items_inventory_product_id_foreign` (`inventory_product_id`),
  CONSTRAINT `inventory_issue_items_inventory_category_id_foreign` FOREIGN KEY (`inventory_category_id`) REFERENCES `inventory_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_issue_items_inventory_issue_id_foreign` FOREIGN KEY (`inventory_issue_id`) REFERENCES `inventory_issues` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_issue_items_inventory_product_id_foreign` FOREIGN KEY (`inventory_product_id`) REFERENCES `inventory_products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_issue_items`
--

LOCK TABLES `inventory_issue_items` WRITE;
/*!40000 ALTER TABLE `inventory_issue_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_issue_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_issues`
--

DROP TABLE IF EXISTS `inventory_issues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_issues` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `issue_to_user_id` bigint unsigned DEFAULT NULL,
  `issue_date` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('pending','returned','overdue','partial_return') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `issued_by` bigint unsigned DEFAULT NULL,
  `returned_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_issues_designation_id_foreign` (`designation_id`),
  KEY `inventory_issues_issue_to_user_id_foreign` (`issue_to_user_id`),
  KEY `inventory_issues_tenant_id_index` (`tenant_id`),
  CONSTRAINT `inventory_issues_designation_id_foreign` FOREIGN KEY (`designation_id`) REFERENCES `designations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_issues_issue_to_user_id_foreign` FOREIGN KEY (`issue_to_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_issues`
--

LOCK TABLES `inventory_issues` WRITE;
/*!40000 ALTER TABLE `inventory_issues` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_issues` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_products`
--

DROP TABLE IF EXISTS `inventory_products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_products` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inventory_category_id` bigint unsigned NOT NULL,
  `purchase_unit_id` bigint unsigned DEFAULT NULL,
  `sale_unit_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `unit_ratio` decimal(12,4) NOT NULL DEFAULT '1.0000',
  `purchase_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sale_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `stock_qty` decimal(12,2) NOT NULL DEFAULT '0.00',
  `reorder_level` decimal(12,2) NOT NULL DEFAULT '5.00' COMMENT 'Alert when stock_qty falls at or below this level',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_products_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `inventory_products_inventory_category_id_foreign` (`inventory_category_id`),
  KEY `inventory_products_purchase_unit_id_foreign` (`purchase_unit_id`),
  KEY `inventory_products_sale_unit_id_foreign` (`sale_unit_id`),
  KEY `inventory_products_tenant_id_index` (`tenant_id`),
  CONSTRAINT `inventory_products_inventory_category_id_foreign` FOREIGN KEY (`inventory_category_id`) REFERENCES `inventory_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_products_purchase_unit_id_foreign` FOREIGN KEY (`purchase_unit_id`) REFERENCES `inventory_units` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_products_sale_unit_id_foreign` FOREIGN KEY (`sale_unit_id`) REFERENCES `inventory_units` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_products`
--

LOCK TABLES `inventory_products` WRITE;
/*!40000 ALTER TABLE `inventory_products` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_purchase_items`
--

DROP TABLE IF EXISTS `inventory_purchase_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_purchase_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inventory_purchase_id` bigint unsigned NOT NULL,
  `inventory_product_id` bigint unsigned NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity` decimal(12,2) NOT NULL DEFAULT '1.00',
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_purchase_items_inventory_purchase_id_foreign` (`inventory_purchase_id`),
  KEY `inventory_purchase_items_inventory_product_id_foreign` (`inventory_product_id`),
  CONSTRAINT `inventory_purchase_items_inventory_product_id_foreign` FOREIGN KEY (`inventory_product_id`) REFERENCES `inventory_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inventory_purchase_items_inventory_purchase_id_foreign` FOREIGN KEY (`inventory_purchase_id`) REFERENCES `inventory_purchases` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_purchase_items`
--

LOCK TABLES `inventory_purchase_items` WRITE;
/*!40000 ALTER TABLE `inventory_purchase_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_purchase_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_purchase_request_items`
--

DROP TABLE IF EXISTS `inventory_purchase_request_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_purchase_request_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inventory_purchase_request_id` bigint unsigned NOT NULL,
  `inventory_product_id` bigint unsigned NOT NULL,
  `quantity` decimal(12,2) NOT NULL DEFAULT '1.00',
  `estimated_unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inv_pr_item_request_fk` (`inventory_purchase_request_id`),
  KEY `inventory_purchase_request_items_inventory_product_id_foreign` (`inventory_product_id`),
  CONSTRAINT `inv_pr_item_request_fk` FOREIGN KEY (`inventory_purchase_request_id`) REFERENCES `inventory_purchase_requests` (`id`) ON DELETE CASCADE,
  CONSTRAINT `inventory_purchase_request_items_inventory_product_id_foreign` FOREIGN KEY (`inventory_product_id`) REFERENCES `inventory_products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_purchase_request_items`
--

LOCK TABLES `inventory_purchase_request_items` WRITE;
/*!40000 ALTER TABLE `inventory_purchase_request_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_purchase_request_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_purchase_requests`
--

DROP TABLE IF EXISTS `inventory_purchase_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_purchase_requests` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inventory_supplier_id` bigint unsigned DEFAULT NULL,
  `inventory_store_id` bigint unsigned DEFAULT NULL,
  `needed_by` date NOT NULL,
  `urgency` enum('normal','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `reason` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `estimated_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `approved_amount` decimal(12,2) DEFAULT NULL,
  `status` enum('pending','approved','rejected','purchased') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `requested_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_purchase_requests_inventory_supplier_id_foreign` (`inventory_supplier_id`),
  KEY `inventory_purchase_requests_inventory_store_id_foreign` (`inventory_store_id`),
  KEY `inventory_purchase_requests_tenant_id_index` (`tenant_id`),
  CONSTRAINT `inventory_purchase_requests_inventory_store_id_foreign` FOREIGN KEY (`inventory_store_id`) REFERENCES `inventory_stores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_purchase_requests_inventory_supplier_id_foreign` FOREIGN KEY (`inventory_supplier_id`) REFERENCES `inventory_suppliers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_purchase_requests`
--

LOCK TABLES `inventory_purchase_requests` WRITE;
/*!40000 ALTER TABLE `inventory_purchase_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_purchase_requests` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_purchases`
--

DROP TABLE IF EXISTS `inventory_purchases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_purchases` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inventory_purchase_request_id` bigint unsigned DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `inventory_supplier_id` bigint unsigned NOT NULL,
  `inventory_store_id` bigint unsigned DEFAULT NULL,
  `office_account_id` bigint unsigned DEFAULT NULL,
  `bill_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `purchase_status` enum('ordered','received','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'received',
  `payment_status` enum('unpaid','partial','paid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `purchase_date` date NOT NULL,
  `pay_via` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `net_payable` decimal(12,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `due_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_purchases_tenant_id_bill_no_unique` (`tenant_id`,`bill_no`),
  KEY `inventory_purchases_inventory_supplier_id_foreign` (`inventory_supplier_id`),
  KEY `inventory_purchases_inventory_store_id_foreign` (`inventory_store_id`),
  KEY `inventory_purchases_office_account_id_foreign` (`office_account_id`),
  KEY `inventory_purchases_tenant_id_index` (`tenant_id`),
  KEY `inv_purchase_request_fk` (`inventory_purchase_request_id`),
  CONSTRAINT `inv_purchase_request_fk` FOREIGN KEY (`inventory_purchase_request_id`) REFERENCES `inventory_purchase_requests` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_purchases_inventory_store_id_foreign` FOREIGN KEY (`inventory_store_id`) REFERENCES `inventory_stores` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_purchases_inventory_supplier_id_foreign` FOREIGN KEY (`inventory_supplier_id`) REFERENCES `inventory_suppliers` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inventory_purchases_office_account_id_foreign` FOREIGN KEY (`office_account_id`) REFERENCES `office_accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_purchases`
--

LOCK TABLES `inventory_purchases` WRITE;
/*!40000 ALTER TABLE `inventory_purchases` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_purchases` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_sale_items`
--

DROP TABLE IF EXISTS `inventory_sale_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_sale_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `inventory_sale_id` bigint unsigned NOT NULL,
  `inventory_category_id` bigint unsigned DEFAULT NULL,
  `inventory_product_id` bigint unsigned NOT NULL,
  `unit_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `quantity` decimal(12,2) NOT NULL DEFAULT '1.00',
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_sale_items_inventory_sale_id_foreign` (`inventory_sale_id`),
  KEY `inventory_sale_items_inventory_category_id_foreign` (`inventory_category_id`),
  KEY `inventory_sale_items_inventory_product_id_foreign` (`inventory_product_id`),
  CONSTRAINT `inventory_sale_items_inventory_category_id_foreign` FOREIGN KEY (`inventory_category_id`) REFERENCES `inventory_categories` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_sale_items_inventory_product_id_foreign` FOREIGN KEY (`inventory_product_id`) REFERENCES `inventory_products` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `inventory_sale_items_inventory_sale_id_foreign` FOREIGN KEY (`inventory_sale_id`) REFERENCES `inventory_sales` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_sale_items`
--

LOCK TABLES `inventory_sale_items` WRITE;
/*!40000 ALTER TABLE `inventory_sale_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_sale_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_sales`
--

DROP TABLE IF EXISTS `inventory_sales`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_sales` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `sale_to_user_id` bigint unsigned DEFAULT NULL,
  `office_account_id` bigint unsigned DEFAULT NULL,
  `bill_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_status` enum('unpaid','partial','paid') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `sale_date` date NOT NULL,
  `pay_via` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `net_payable` decimal(12,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `due_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_sales_tenant_id_bill_no_unique` (`tenant_id`,`bill_no`),
  KEY `inventory_sales_designation_id_foreign` (`designation_id`),
  KEY `inventory_sales_sale_to_user_id_foreign` (`sale_to_user_id`),
  KEY `inventory_sales_office_account_id_foreign` (`office_account_id`),
  KEY `inventory_sales_tenant_id_index` (`tenant_id`),
  CONSTRAINT `inventory_sales_designation_id_foreign` FOREIGN KEY (`designation_id`) REFERENCES `designations` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_sales_office_account_id_foreign` FOREIGN KEY (`office_account_id`) REFERENCES `office_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `inventory_sales_sale_to_user_id_foreign` FOREIGN KEY (`sale_to_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_sales`
--

LOCK TABLES `inventory_sales` WRITE;
/*!40000 ALTER TABLE `inventory_sales` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_sales` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_stores`
--

DROP TABLE IF EXISTS `inventory_stores`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_stores` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_stores_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `inventory_stores_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_stores`
--

LOCK TABLES `inventory_stores` WRITE;
/*!40000 ALTER TABLE `inventory_stores` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_stores` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_suppliers`
--

DROP TABLE IF EXISTS `inventory_suppliers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_suppliers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `company_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `product_list` text COLLATE utf8mb4_unicode_ci,
  `address` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `inventory_suppliers_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_suppliers`
--

LOCK TABLES `inventory_suppliers` WRITE;
/*!40000 ALTER TABLE `inventory_suppliers` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_suppliers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventory_units`
--

DROP TABLE IF EXISTS `inventory_units`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventory_units` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `inventory_units_tenant_id_name_unique` (`tenant_id`,`name`),
  KEY `inventory_units_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventory_units`
--

LOCK TABLES `inventory_units` WRITE;
/*!40000 ALTER TABLE `inventory_units` DISABLE KEYS */;
/*!40000 ALTER TABLE `inventory_units` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `job_batches`
--

DROP TABLE IF EXISTS `job_batches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `job_batches` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `total_jobs` int NOT NULL,
  `pending_jobs` int NOT NULL,
  `failed_jobs` int NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci,
  `cancelled_at` int DEFAULT NULL,
  `created_at` int NOT NULL,
  `finished_at` int DEFAULT NULL,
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `attempts` tinyint unsigned NOT NULL,
  `reserved_at` int unsigned DEFAULT NULL,
  `available_at` int unsigned NOT NULL,
  `created_at` int unsigned NOT NULL,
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
-- Table structure for table `journal_entries`
--

DROP TABLE IF EXISTS `journal_entries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journal_entries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_no` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `entry_date` date NOT NULL,
  `description` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `fiscal_year_id` bigint unsigned DEFAULT NULL,
  `academic_session_id` bigint unsigned DEFAULT NULL,
  `is_reversed` tinyint(1) NOT NULL DEFAULT '0',
  `reversed_by_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `journal_entries_tenant_id_entry_no_unique` (`tenant_id`,`entry_no`),
  KEY `journal_entries_fiscal_year_id_foreign` (`fiscal_year_id`),
  KEY `journal_entries_reversed_by_id_foreign` (`reversed_by_id`),
  KEY `journal_entries_tenant_id_entry_date_index` (`tenant_id`,`entry_date`),
  KEY `journal_entries_tenant_id_source_type_source_id_index` (`tenant_id`,`source_type`,`source_id`),
  CONSTRAINT `journal_entries_fiscal_year_id_foreign` FOREIGN KEY (`fiscal_year_id`) REFERENCES `fiscal_years` (`id`) ON DELETE SET NULL,
  CONSTRAINT `journal_entries_reversed_by_id_foreign` FOREIGN KEY (`reversed_by_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_entries`
--

LOCK TABLES `journal_entries` WRITE;
/*!40000 ALTER TABLE `journal_entries` DISABLE KEYS */;
/*!40000 ALTER TABLE `journal_entries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `journal_entry_lines`
--

DROP TABLE IF EXISTS `journal_entry_lines`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `journal_entry_lines` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `journal_entry_id` bigint unsigned NOT NULL,
  `chart_account_id` bigint unsigned NOT NULL,
  `debit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `journal_entry_lines_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `journal_entry_lines_chart_account_id_foreign` (`chart_account_id`),
  KEY `journal_entry_lines_tenant_id_chart_account_id_index` (`tenant_id`,`chart_account_id`),
  CONSTRAINT `journal_entry_lines_chart_account_id_foreign` FOREIGN KEY (`chart_account_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE RESTRICT,
  CONSTRAINT `journal_entry_lines_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `journal_entry_lines`
--

LOCK TABLES `journal_entry_lines` WRITE;
/*!40000 ALTER TABLE `journal_entry_lines` DISABLE KEYS */;
/*!40000 ALTER TABLE `journal_entry_lines` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `landing_sections`
--

DROP TABLE IF EXISTS `landing_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `landing_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `eyebrow` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtitle` text COLLATE utf8mb4_unicode_ci,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `items` json DEFAULT NULL,
  `settings` json DEFAULT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `landing_sections_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `landing_sections`
--

LOCK TABLES `landing_sections` WRITE;
/*!40000 ALTER TABLE `landing_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `landing_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lesson_plan_feedbacks`
--

DROP TABLE IF EXISTS `lesson_plan_feedbacks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lesson_plan_feedbacks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `feedbackable_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `feedbackable_id` bigint unsigned NOT NULL,
  `from_user_id` bigint unsigned NOT NULL,
  `feedback_type` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'revision',
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lesson_plan_feedbacks_feedbackable_type_feedbackable_id_index` (`feedbackable_type`,`feedbackable_id`),
  KEY `lesson_plan_feedbacks_tenant_id_from_user_id_index` (`tenant_id`,`from_user_id`),
  KEY `lesson_plan_feedbacks_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lesson_plan_feedbacks`
--

LOCK TABLES `lesson_plan_feedbacks` WRITE;
/*!40000 ALTER TABLE `lesson_plan_feedbacks` DISABLE KEYS */;
/*!40000 ALTER TABLE `lesson_plan_feedbacks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lesson_plan_logs`
--

DROP TABLE IF EXISTS `lesson_plan_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lesson_plan_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `lesson_plan_id` bigint unsigned NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `execution_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_note` text COLLATE utf8mb4_unicode_ci,
  `actual_duration_minutes` tinyint unsigned DEFAULT NULL,
  `students_present` tinyint unsigned DEFAULT NULL,
  `objectives_achieved` json DEFAULT NULL,
  `next_action` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'continue',
  `next_action_note` text COLLATE utf8mb4_unicode_ci,
  `logged_by` bigint unsigned NOT NULL,
  `logged_at` datetime NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lesson_plan_logs_lesson_plan_id_foreign` (`lesson_plan_id`),
  KEY `lesson_plan_logs_tenant_id_lesson_plan_id_index` (`tenant_id`,`lesson_plan_id`),
  KEY `lesson_plan_logs_tenant_id_index` (`tenant_id`),
  CONSTRAINT `lesson_plan_logs_lesson_plan_id_foreign` FOREIGN KEY (`lesson_plan_id`) REFERENCES `lesson_plans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lesson_plan_logs`
--

LOCK TABLES `lesson_plan_logs` WRITE;
/*!40000 ALTER TABLE `lesson_plan_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `lesson_plan_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `lesson_plans`
--

DROP TABLE IF EXISTS `lesson_plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `lesson_plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `course_plan_unit_id` bigint unsigned NOT NULL,
  `course_plan_id` bigint unsigned NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `planned_date` date NOT NULL,
  `period_number` tinyint unsigned NOT NULL DEFAULT '1',
  `duration_minutes` tinyint unsigned NOT NULL DEFAULT '45',
  `learning_objectives` json DEFAULT NULL,
  `instructional_materials` json DEFAULT NULL,
  `hook_activity` text COLLATE utf8mb4_unicode_ci,
  `hook_duration_minutes` tinyint unsigned NOT NULL DEFAULT '5',
  `teaching_steps` json DEFAULT NULL,
  `assessment_description` text COLLATE utf8mb4_unicode_ci,
  `assessment_duration_minutes` tinyint unsigned NOT NULL DEFAULT '10',
  `assessment_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'classwork',
  `homework_id` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `proxy_teacher_id` bigint unsigned DEFAULT NULL,
  `substitute_assignment_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `lesson_plans_course_plan_unit_id_foreign` (`course_plan_unit_id`),
  KEY `lesson_plans_tenant_id_teacher_id_planned_date_index` (`tenant_id`,`teacher_id`,`planned_date`),
  KEY `lesson_plans_tenant_id_class_id_planned_date_index` (`tenant_id`,`class_id`,`planned_date`),
  KEY `lesson_plans_tenant_id_index` (`tenant_id`),
  CONSTRAINT `lesson_plans_course_plan_unit_id_foreign` FOREIGN KEY (`course_plan_unit_id`) REFERENCES `course_plan_units` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `lesson_plans`
--

LOCK TABLES `lesson_plans` WRITE;
/*!40000 ALTER TABLE `lesson_plans` DISABLE KEYS */;
/*!40000 ALTER TABLE `lesson_plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `level_enrollments`
--

DROP TABLE IF EXISTS `level_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `level_enrollments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_enrollment_id` bigint unsigned NOT NULL,
  `program_level_id` bigint unsigned NOT NULL,
  `academic_session_id` bigint unsigned DEFAULT NULL,
  `symbol_number` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('enrolled','passed','back','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enrolled',
  `gpa` decimal(4,2) DEFAULT NULL,
  `cgpa` decimal(4,2) DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `result_date` date DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `level_enrollments_program_enrollment_id_foreign` (`program_enrollment_id`),
  KEY `level_enrollments_program_level_id_foreign` (`program_level_id`),
  KEY `level_enrollments_tenant_id_program_enrollment_id_index` (`tenant_id`,`program_enrollment_id`),
  KEY `level_enrollments_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `level_enrollments_tenant_id_index` (`tenant_id`),
  KEY `level_enrollments_tenant_id_symbol_number_index` (`tenant_id`,`symbol_number`),
  CONSTRAINT `level_enrollments_program_enrollment_id_foreign` FOREIGN KEY (`program_enrollment_id`) REFERENCES `program_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `level_enrollments_program_level_id_foreign` FOREIGN KEY (`program_level_id`) REFERENCES `program_levels` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `level_enrollments`
--

LOCK TABLES `level_enrollments` WRITE;
/*!40000 ALTER TABLE `level_enrollments` DISABLE KEYS */;
/*!40000 ALTER TABLE `level_enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `live_class_attendances`
--

DROP TABLE IF EXISTS `live_class_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `live_class_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `live_class_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned DEFAULT NULL,
  `participant_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `participant_user_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `joined_at` datetime DEFAULT NULL,
  `left_at` datetime DEFAULT NULL,
  `duration_seconds` int unsigned NOT NULL DEFAULT '0',
  `provider_payload` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `live_attendance_email_unique` (`tenant_id`,`live_class_id`,`participant_email`),
  KEY `live_class_attendances_live_class_id_foreign` (`live_class_id`),
  KEY `live_class_attendances_student_id_foreign` (`student_id`),
  KEY `live_class_attendances_tenant_id_index` (`tenant_id`),
  KEY `live_class_attendances_participant_email_index` (`participant_email`),
  CONSTRAINT `live_class_attendances_live_class_id_foreign` FOREIGN KEY (`live_class_id`) REFERENCES `live_classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `live_class_attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `live_class_attendances`
--

LOCK TABLES `live_class_attendances` WRITE;
/*!40000 ALTER TABLE `live_class_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `live_class_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `live_class_provider_settings`
--

DROP TABLE IF EXISTS `live_class_provider_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `live_class_provider_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `credentials` json DEFAULT NULL,
  `options` json DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `live_class_provider_settings_tenant_id_provider_unique` (`tenant_id`,`provider`),
  KEY `live_class_provider_settings_created_by_foreign` (`created_by`),
  KEY `live_class_provider_settings_updated_by_foreign` (`updated_by`),
  KEY `live_class_provider_settings_tenant_id_index` (`tenant_id`),
  CONSTRAINT `live_class_provider_settings_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `live_class_provider_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `live_class_provider_settings`
--

LOCK TABLES `live_class_provider_settings` WRITE;
/*!40000 ALTER TABLE `live_class_provider_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `live_class_provider_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `live_classes`
--

DROP TABLE IF EXISTS `live_classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `live_classes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `program_id` bigint unsigned DEFAULT NULL,
  `batch_id` bigint unsigned DEFAULT NULL,
  `he_mode` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `teacher_id` bigint unsigned DEFAULT NULL,
  `starts_at` datetime NOT NULL,
  `ends_at` datetime DEFAULT NULL,
  `duration_minutes` int unsigned NOT NULL DEFAULT '40',
  `timezone` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Asia/Kathmandu',
  `meeting_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meeting_password` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `join_url` text COLLATE utf8mb4_unicode_ci,
  `start_url` text COLLATE utf8mb4_unicode_ci,
  `calendar_event_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `provider_payload` json DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `send_notification_sms` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `live_classes_class_id_foreign` (`class_id`),
  KEY `live_classes_section_id_foreign` (`section_id`),
  KEY `live_classes_teacher_id_foreign` (`teacher_id`),
  KEY `live_classes_created_by_foreign` (`created_by`),
  KEY `live_classes_tenant_id_class_id_section_id_index` (`tenant_id`,`class_id`,`section_id`),
  KEY `live_classes_tenant_id_index` (`tenant_id`),
  KEY `live_classes_provider_index` (`provider`),
  KEY `live_classes_starts_at_index` (`starts_at`),
  KEY `live_classes_meeting_id_index` (`meeting_id`),
  KEY `live_classes_calendar_event_id_index` (`calendar_event_id`),
  KEY `live_classes_status_index` (`status`),
  CONSTRAINT `live_classes_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `live_classes_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `live_classes_section_id_foreign` FOREIGN KEY (`section_id`) REFERENCES `class_sections` (`id`) ON DELETE SET NULL,
  CONSTRAINT `live_classes_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `live_classes`
--

LOCK TABLES `live_classes` WRITE;
/*!40000 ALTER TABLE `live_classes` DISABLE KEYS */;
/*!40000 ALTER TABLE `live_classes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marks_grades`
--

DROP TABLE IF EXISTS `marks_grades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `marks_grades` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `grade_point` decimal(3,1) NOT NULL DEFAULT '0.0',
  `percent_from` decimal(5,2) NOT NULL,
  `percent_to` decimal(5,2) NOT NULL,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `marks_grades_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marks_grades`
--

LOCK TABLES `marks_grades` WRITE;
/*!40000 ALTER TABLE `marks_grades` DISABLE KEYS */;
INSERT INTO `marks_grades` VALUES (1,NULL,'A+',4.0,90.00,100.00,'Outstanding',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(2,NULL,'A',3.6,80.00,89.99,'Excellent',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(3,NULL,'B+',3.2,70.00,79.99,'Very Good',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(4,NULL,'B',2.8,60.00,69.99,'Good',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(5,NULL,'C+',2.4,50.00,59.99,'Satisfactory',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(6,NULL,'C',2.0,40.00,49.99,'Acceptable',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(7,NULL,'D',1.6,35.00,39.99,'Basic/Pass',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40'),(8,NULL,'NG',0.0,0.00,34.99,'Not Graded',NULL,'2026-06-10 05:39:40','2026-06-10 05:39:40');
/*!40000 ALTER TABLE `marks_grades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marks_registers`
--

DROP TABLE IF EXISTS `marks_registers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `marks_registers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `student_id` bigint unsigned NOT NULL,
  `exam_schedule_id` bigint unsigned NOT NULL,
  `exam_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `class_work` decimal(6,2) NOT NULL DEFAULT '0.00',
  `home_work` decimal(6,2) NOT NULL DEFAULT '0.00',
  `test_work` decimal(6,2) NOT NULL DEFAULT '0.00',
  `exam` decimal(6,2) NOT NULL DEFAULT '0.00',
  `theory_obtained` decimal(6,2) NOT NULL DEFAULT '0.00',
  `practical_obtained` decimal(6,2) NOT NULL DEFAULT '0.00',
  `is_absent` tinyint(1) NOT NULL DEFAULT '0',
  `is_locked` tinyint(1) NOT NULL DEFAULT '0',
  `locked_by` bigint unsigned DEFAULT NULL,
  `locked_at` datetime DEFAULT NULL,
  `full_mark` smallint unsigned NOT NULL DEFAULT '100',
  `credit_hours` decimal(4,2) DEFAULT NULL,
  `grade_point` decimal(3,2) DEFAULT NULL,
  `cgpa_contribution` decimal(5,2) DEFAULT NULL,
  `passing_mark` smallint unsigned NOT NULL DEFAULT '35',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `marks_registers_student_id_exam_schedule_id_unique` (`student_id`,`exam_schedule_id`),
  UNIQUE KEY `marks_reg_tenant_student_schedule_unique` (`tenant_id`,`student_id`,`exam_schedule_id`),
  KEY `marks_registers_exam_id_class_id_index` (`exam_id`,`class_id`),
  KEY `mr_tenant_exam_class_idx` (`tenant_id`,`exam_id`,`class_id`),
  KEY `marks_registers_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marks_registers`
--

LOCK TABLES `marks_registers` WRITE;
/*!40000 ALTER TABLE `marks_registers` DISABLE KEYS */;
/*!40000 ALTER TABLE `marks_registers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `marksheet_templates`
--

DROP TABLE IF EXISTS `marksheet_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `marksheet_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_layout` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'a4_portrait',
  `photo_style` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'square',
  `photo_size` smallint unsigned NOT NULL DEFAULT '120',
  `top_space` smallint unsigned NOT NULL DEFAULT '20',
  `bottom_space` smallint unsigned NOT NULL DEFAULT '20',
  `left_space` smallint unsigned NOT NULL DEFAULT '20',
  `right_space` smallint unsigned NOT NULL DEFAULT '20',
  `header_content` text COLLATE utf8mb4_unicode_ci,
  `footer_content` text COLLATE utf8mb4_unicode_ci,
  `background_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `logo_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `right_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `middle_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `left_signature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enabled_sections` json DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `marksheet_templates_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `marksheet_templates`
--

LOCK TABLES `marksheet_templates` WRITE;
/*!40000 ALTER TABLE `marksheet_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `marksheet_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menu_items`
--

DROP TABLE IF EXISTS `menu_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menu_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `menu_id` bigint unsigned NOT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target` enum('_self','_blank') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '_self',
  `parent_id` bigint unsigned DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `template_key` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'all',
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
INSERT INTO `menu_items` VALUES (28,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','About','/about','_self',NULL,0,1,'all','2026-04-13 00:44:58','2026-04-13 00:44:58'),(29,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','News','/news','_self',NULL,1,1,'all','2026-04-13 00:44:58','2026-04-13 00:44:58'),(30,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Events','/events','_self',NULL,2,1,'all','2026-04-13 00:44:58','2026-04-13 00:44:58'),(31,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Teachers','/teachers','_self',NULL,3,1,'all','2026-04-13 00:44:58','2026-04-13 00:44:58'),(32,6,'d2689d50-2bf8-4050-97bb-0d46f757699c','Contact','/contact','_self',NULL,4,1,'all','2026-04-13 00:44:58','2026-04-13 00:44:58'),(33,7,'af2d6564-1bc1-455c-9421-0a25d41311db','About','/about','_self',NULL,0,1,'all','2026-04-14 02:54:13','2026-04-14 02:54:13'),(34,7,'af2d6564-1bc1-455c-9421-0a25d41311db','News','/news','_self',NULL,1,1,'all','2026-04-14 02:54:13','2026-04-14 02:54:13'),(35,7,'af2d6564-1bc1-455c-9421-0a25d41311db','Events','/events','_self',NULL,2,1,'all','2026-04-14 02:54:13','2026-04-14 02:54:13'),(36,7,'af2d6564-1bc1-455c-9421-0a25d41311db','Teachers','/teachers','_self',NULL,3,1,'all','2026-04-14 02:54:13','2026-04-14 02:54:13'),(37,7,'af2d6564-1bc1-455c-9421-0a25d41311db','Contact','/contact','_self',NULL,4,1,'all','2026-04-14 02:54:13','2026-04-14 02:54:13'),(38,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','About','/about','_self',NULL,0,1,'all','2026-04-14 03:00:45','2026-04-14 03:00:45'),(39,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','News','/news','_self',NULL,1,1,'all','2026-04-14 03:00:45','2026-04-14 03:00:45'),(40,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','Events','/events','_self',NULL,2,1,'all','2026-04-14 03:00:45','2026-04-14 03:00:45'),(41,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','Teachers','/teachers','_self',NULL,3,1,'all','2026-04-14 03:00:45','2026-04-14 03:00:45'),(42,8,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','Contact','/contact','_self',NULL,4,1,'all','2026-04-14 03:00:45','2026-04-14 03:00:45');
/*!40000 ALTER TABLE `menu_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `menus`
--

DROP TABLE IF EXISTS `menus`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `menus` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `location` enum('header','footer','sidebar') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'header',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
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
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=236 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2019_09_15_000010_create_tenants_table',1),(5,'2019_09_15_000020_create_domains_table',1),(6,'2026_03_31_081727_create_site_settings_table',2),(7,'2026_03_31_081838_create_menus_table',2),(8,'2026_03_31_081904_create_menu_items_table',2),(9,'2026_03_31_081927_create_pages_table',2),(10,'2026_03_31_081948_create_page_blocks_table',2),(11,'2026_03_31_082008_create_tags_table',2),(12,'2026_03_31_082030_create_news_posts_table',2),(13,'2026_03_31_082054_create_events_table',2),(14,'2026_03_31_082116_create_teachers_table',2),(15,'2026_03_31_082133_create_faqs_table',2),(16,'2026_03_31_082150_create_galleries_table',2),(17,'2026_03_31_082208_create_testimonials_table',2),(18,'2026_03_31_082231_create_admissions_table',2),(19,'2026_03_31_082313_create_contacts_table',2),(20,'2026_03_31_082731_update_users_table_add_tenant_fields',3),(21,'2026_03_31_082950_add_profile_fields_to_users_table',4),(22,'2026_03_31_160101_create_plans_table',5),(23,'2026_04_01_061902_create_admins_table',6),(24,'2026_04_12_095409_add_sms_fields_to_users_table',7),(25,'2026_04_12_095436_create_tenant_features_table',7),(26,'2026_04_12_095453_add_features_to_plans_table',8),(27,'2026_04_14_094541_create_classes_table',9),(28,'2026_04_14_092809_create_academic_sessions_table',10),(29,'2026_04_14_095005_create_section_table',11),(30,'2026_04_15_052328_create_academic_sessions_table',12),(31,'2026_04_15_053216_correct_academic_session_tenent_id_unique_table',13),(32,'2026_04_16_083309_fix_tenant_scope_on_classes_and_sections',14),(33,'2026_04_16_120000_create_global_broadcasts_table',15),(34,'2026_04_16_143652_update_plans_add_subscription_fields',16),(35,'2026_04_16_143906_update_tenants_add_subscription_fields',16),(36,'2026_04_16_144004_create_subscription_transactions_table',16),(37,'2026_04_16_144043_create_custom_domains_table',16),(38,'2026_04_16_144110_create_platform_settings_table',17),(39,'2026_04_17_100000_create_cms_menus_table',18),(40,'2026_04_17_100001_create_cms_page_sections_table',18),(41,'2026_04_17_100010_create_cms_sliders_table',18),(42,'2026_04_17_100011_create_cms_features_table',18),(43,'2026_04_17_100012_create_cms_services_table',18),(44,'2026_04_17_100013_create_cms_gallery_categories_table',18),(45,'2026_04_17_100014_create_cms_galleries_table',18),(46,'2026_04_17_100015_add_cms_fields_to_pages_table',18),(47,'2026_04_17_100016_add_surname_to_testimonials_table',18),(48,'2026_04_17_100017_add_show_on_website_to_news_posts_table',18),(49,'2026_04_17_200000_create_impersonation_logs_table',19),(50,'2026_04_17_200001_create_impersonation_requests_table',20),(51,'2026_04_24_100000_create_departments_table',21),(52,'2026_04_24_100001_create_designations_table',21),(53,'2026_04_24_100002_create_student_categories_table',21),(54,'2026_04_24_100003_add_employee_fields_to_users_table',21),(55,'2026_04_24_100004_create_subjects_table',21),(56,'2026_04_24_100005_add_capacity_to_class_sections_table',21),(57,'2026_04_24_100006_add_academic_fields_to_subjects_table',21),(58,'2026_04_24_100007_create_student_parent_table',21),(59,'2026_04_24_200000_create_access_roles_table',21),(60,'2026_04_24_200001_add_access_role_id_to_users',21),(61,'2026_04_24_300000_create_academic_assignment_tables',21),(62,'2026_04_24_300001_backfill_academic_assignment_tenants',21),(63,'2026_04_25_000000_add_permissions_to_designations_table',21),(64,'2026_04_25_100000_add_nepal_address_columns_to_users_table',21),(65,'2026_04_25_100001_make_users_email_nullable',21),(66,'2026_04_25_100002_change_users_role_to_varchar',21),(67,'2026_04_25_100010_simplify_user_types',21),(68,'2026_04_25_200001_create_fee_tables',21),(69,'2026_04_25_300000_create_attendance_tables',21),(70,'2026_04_26_100000_create_class_teachers_table',21),(71,'2026_04_26_100000_create_staff_payslip_tables',21),(72,'2026_04_26_110000_create_staff_hr_payroll_tables',21),(73,'2026_04_26_110100_add_template_and_advance_to_staff_payslips',21),(74,'2026_04_26_120000_add_designation_id_to_staff_leave_categories_table',21),(75,'2026_04_26_120100_backfill_staff_leave_category_designations',21),(76,'2026_04_26_130000_create_office_accounting_tables',21),(77,'2026_04_26_200000_create_assign_class_teachers_table',21),(78,'2026_04_26_210000_create_operations_templates_tables',21),(79,'2026_04_26_220000_add_design_fields_to_certificate_templates',21),(80,'2026_04_26_300000_create_books_table',21),(81,'2026_04_26_310000_create_book_issues_table',21),(82,'2026_04_26_320000_create_chat_table',21),(83,'2026_04_28_120000_create_inventory_tables',21),(84,'2026_04_28_120000_upgrade_homework_to_academic_tasks',21),(85,'2026_04_29_000001_create_notifications_table',21),(86,'2026_04_29_000002_create_notification_preferences_table',21),(87,'2026_04_29_000003_create_notice_board_tables',21),(88,'2026_04_29_000004_fix_notification_preferences_tenant_id_type',21),(89,'2026_04_29_071900_create_user_login_logs_table',21),(90,'2026_04_29_083000_create_calendar_events_table',21),(91,'2026_04_30_000001_add_designation_to_users_table',21),(92,'2026_04_30_090000_add_pro_fields_to_calendar_events_table',21),(93,'2026_04_30_120000_create_reception_tables',21),(94,'2026_04_30_122715_create_personal_access_tokens_table',21),(95,'2026_04_30_140000_create_page_heroes_table',21),(96,'2026_04_30_200001_add_fcm_token_to_users_table',21),(97,'2026_04_30_210000_add_nonce_to_impersonation_logs_table',21),(98,'2026_04_30_230000_add_neb_exam_model_fields',21),(99,'2026_04_30_231000_add_neb_pass_marks_to_subjects',21),(100,'2026_04_30_232000_create_exam_master_neb_tables',21),(101,'2026_04_30_233000_upgrade_neb_exam_master_structure',21),(102,'2026_05_01_000001_add_tenant_id_to_exam_and_marks_tables',21),(103,'2026_05_01_000100_add_file_fields_to_marksheet_templates',21),(104,'2026_05_01_100000_add_tenant_and_session_ids_to_missing_tables',21),(105,'2026_05_06_120000_add_website_template_to_tenants_table',21),(106,'2026_05_06_120000_create_live_class_tables',21),(107,'2026_05_06_130000_prepare_page_blocks_for_template_one',21),(108,'2026_05_06_131000_add_template_controls_to_menu_items',21),(109,'2026_05_06_180000_add_template_animation_fields_to_page_heroes',21),(110,'2026_05_07_100000_make_website_template_nullable_on_tenants',21),(111,'2026_05_07_100000_normalize_menu_items_template_key_to_all',21),(112,'2026_05_07_105053_create_import_batches_table',21),(113,'2026_05_07_110202_add_template_key_to_page_blocks_table',21),(114,'2026_05_07_120000_create_student_import_logs_table',21),(115,'2026_05_07_133500_add_cancelled_to_import_batches_status',21),(116,'2026_05_07_140000_add_import_mode_to_import_batches',21),(117,'2026_05_07_160000_create_hostel_management_tables',21),(118,'2026_05_07_160100_add_hostel_feature_to_premium_plan',21),(119,'2026_05_07_162000_add_mapping_to_import_batches_status',21),(120,'2026_05_07_170000_add_import_batch_id_to_users_table',21),(121,'2026_05_08_100000_create_transportation_tables',21),(122,'2026_05_08_120000_add_service_allocation_to_users_table',21),(123,'2026_05_08_130000_create_hostel_fee_tables',21),(124,'2026_05_08_140000_create_transport_fee_tables',21),(125,'2026_05_08_200000_create_school_registrations_table',21),(126,'2026_05_11_120000_normalize_staff_user_types_to_admin_and_employee',21),(127,'2026_05_12_130000_add_personal_permissions_to_users_table',21),(128,'2026_05_12_140000_create_recurring_billing_tables',21),(129,'2026_05_12_141000_create_smart_timetable_tables',21),(130,'2026_05_12_142000_update_plan_features_for_smart_timetable',21),(131,'2026_05_13_090000_create_staff_contract_distribution_tables',21),(132,'2026_05_13_091000_add_staff_contract_feature_to_premium_plan',21),(133,'2026_05_13_092000_upgrade_staff_contract_timetable_controls',21),(134,'2026_05_16_100000_create_higher_ed_core_tables',21),(135,'2026_05_16_100001_create_higher_ed_enrollment_tables',21),(136,'2026_05_16_100002_alter_tables_for_higher_ed',21),(137,'2026_05_16_110000_add_higher_ed_to_live_classes',21),(138,'2026_05_16_200000_create_he_sections_table',21),(139,'2026_05_16_210000_add_plus_two_to_programs_degree_level',21),(140,'2026_05_17_100000_create_bus_maintenances_table',21),(141,'2026_05_17_100000_create_landing_sections_table',21),(142,'2026_05_17_200000_add_lecture_type_to_class_subject_timetables',21),(143,'2026_05_17_210000_add_approval_workflow_to_bus_maintenances',21),(144,'2026_05_17_230000_add_combined_class_to_timetables',21),(145,'2026_05_17_231000_create_he_adhoc_lectures_table',21),(146,'2026_05_17_232000_add_he_flex_fields_to_staff_contracts',21),(147,'2026_05_17_233000_create_finance_approval_requests_table',21),(148,'2026_05_17_234000_normalize_payroll_adjustments_table',21),(149,'2026_05_17_234100_expand_payroll_adjustment_lifecycle_enums',21),(150,'2026_05_17_235000_add_finance_lifecycle_to_staff_advances_and_hostel_violations',21),(151,'2026_05_17_240000_add_he_fields_to_homeworks',21),(152,'2026_05_17_240000_add_is_delete_to_class_subject_timetables',21),(153,'2026_05_17_241000_add_he_targeting_to_notice_boards',21),(154,'2026_05_17_250000_add_symbol_number_to_level_enrollments',21),(155,'2026_05_17_260000_add_advanced_attendance_features',21),(156,'2026_05_17_270000_upgrade_exams_advanced_module',21),(157,'2026_05_17_280000_fix_grading_system_column_type',21),(158,'2026_05_17_290000_add_he_columns_to_exam_schedules',21),(159,'2026_05_17_290000_create_saved_report_views_table',21),(160,'2026_05_18_100000_create_custom_forms_tables',21),(161,'2026_05_18_110000_create_builder_workflow_tables',21),(162,'2026_05_18_110141_add_push_enabled_to_notification_preferences',21),(163,'2026_05_18_120000_add_estimated_cost_to_bus_maintenances',21),(164,'2026_05_18_130000_create_inventory_purchase_requests_tables',21),(165,'2026_05_18_140000_create_hostel_maintenances_table',21),(166,'2026_05_18_150000_create_missing_tables',21),(167,'2026_05_19_100000_create_push_subscriptions_table',21),(168,'2026_05_19_110000_rename_designation_to_staff_role_in_users_table',21),(169,'2026_05_20_100000_add_tenant_id_to_homework_submits',21),(170,'2026_05_20_113058_make_class_id_nullable_for_he_timetables',21),(171,'2026_05_26_145019_fix_class_sections_unique_constraint',21),(172,'2026_05_26_200000_create_addon_catalog_table',21),(173,'2026_05_26_200001_create_tenant_addons_table',21),(174,'2026_05_26_210000_create_ai_usage_logs_table',21),(175,'2026_05_26_210001_create_ai_generated_drafts_table',21),(176,'2026_05_27_000001_create_sms_send_logs_table',21),(177,'2026_05_27_023327_create_ai_knowledge_entries_table',21),(178,'2026_05_27_073045_add_pro_max_plans',21),(179,'2026_05_27_120000_create_ai_model_policies_table',21),(180,'2026_05_27_120001_add_credits_used_to_ai_usage_logs',21),(181,'2026_05_27_143739_deactivate_ai_addons_move_to_module_access',21),(182,'2026_05_27_150633_add_admin_limit_to_plans_table',21),(183,'2026_05_27_151316_clean_up_dev_testing_ai_tenant_features',21),(184,'2026_05_27_151843_remove_communication_from_free_plan',21),(185,'2026_05_27_152827_add_shikshara_daily_limit_to_plans_table',21),(186,'2026_05_27_153403_repurpose_user_limits_to_ai_daily_limits',21),(187,'2026_05_27_154530_add_ai_max_tokens_to_plans_table',21),(188,'2026_05_27_200000_create_smart_triggers_table',21),(189,'2026_05_27_200001_create_smart_trigger_drafts_table',21),(190,'2026_05_27_200002_create_whatsapp_sessions_table',21),(191,'2026_05_27_200003_restructure_shikshara_plans',21),(192,'2026_05_28_100000_add_settings_to_tenant_addons',21),(193,'2026_05_28_100001_create_quiz_addon_tables',21),(194,'2026_05_28_100002_add_image_fields_to_quiz_questions',21),(195,'2026_05_28_100003_create_quiz_curriculum_tables',21),(196,'2026_05_29_100000_create_ai_copilot_conversations_table',21),(197,'2026_05_29_110000_add_bot_paused_to_whatsapp_sessions',21),(198,'2026_05_29_120000_add_notifications_last_read_at_to_users',21),(199,'2026_05_29_130000_create_system_settings_table',21),(200,'2026_05_30_000001_add_coaching_canteen_to_users_table',21),(201,'2026_05_30_100001_add_remarks_to_users_table',21),(202,'2026_05_30_200001_add_ai_columns_to_import_batches',21),(203,'2026_05_30_300001_fix_exam_unique_indexes_and_locked_at',21),(204,'2026_05_30_300002_create_exam_positions_table',21),(205,'2026_05_30_400001_upgrade_student_promotions_table',21),(206,'2026_05_30_500001_upgrade_library_schema',21),(207,'2026_05_30_600001_create_activity_logs_table',21),(208,'2026_05_30_700001_add_custom_fields_to_id_card_templates',21),(209,'2026_05_30_800001_upgrade_fee_system_schema',21),(210,'2026_05_31_000001_add_receipt_no_to_fee_payments',21),(211,'2026_05_31_100001_add_payment_gateway_fields',21),(212,'2026_05_31_200001_create_canteen_charge_settings_table',21),(213,'2026_05_31_300001_add_billing_guardrails',21),(214,'2026_05_31_400001_add_overdue_status_to_student_fees',21),(215,'2026_05_31_500001_add_monthly_fee_to_bus_stops',21),(216,'2026_05_31_600001_add_reception_audit_columns',21),(217,'2026_05_31_700001_inventory_health_audit_columns',22),(218,'2026_05_31_800001_create_student_previous_schools_table',22),(219,'2026_06_01_000001_create_finance_foundation_tables',22),(220,'2026_06_01_100001_add_finance_flags_to_fee_types',22),(221,'2026_06_01_100002_create_fee_structure_and_discount_tables',22),(222,'2026_06_01_200001_create_invoice_and_payment_tables',22),(223,'2026_06_01_300001_create_adjustment_tables',22),(224,'2026_06_01_400001_create_opening_balances_table',22),(225,'2026_06_01_500001_create_finance_audit_log_table',22),(226,'2026_06_03_092031_add_program_scope_to_fee_structure_matrix',22),(227,'2026_06_03_095523_bridge_office_accounting_to_general_ledger',22),(228,'2026_06_03_151027_link_bank_profiles_to_office_accounts',22),(229,'2026_06_04_025043_add_updated_by_to_attendance_tables',22),(230,'2026_06_04_031108_create_admit_card_templates_table',22),(231,'2026_06_04_032039_add_style_to_admit_card_templates',22),(232,'2026_06_05_040231_create_course_planning_tables',22),(233,'2026_06_05_120000_add_course_planning_to_shikshara_plans',22),(234,'2026_06_10_000001_fix_health_tables_schema',22),(235,'2026_06_10_100000_add_rejection_reason_to_custom_domains_table',22);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `news_post_tag`
--

DROP TABLE IF EXISTS `news_post_tag`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `news_post_tag` (
  `news_post_id` bigint unsigned NOT NULL,
  `tag_id` bigint unsigned NOT NULL,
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `excerpt` text COLLATE utf8mb4_unicode_ci,
  `body` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `featured_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `status` enum('draft','published') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `show_on_website` tinyint(1) NOT NULL DEFAULT '1',
  `published_at` timestamp NULL DEFAULT NULL,
  `news_date` date DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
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
-- Table structure for table `notice_board_messages`
--

DROP TABLE IF EXISTS `notice_board_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notice_board_messages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `notice_board_id` bigint unsigned NOT NULL,
  `message_to` tinyint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notice_board_messages_notice_board_id_message_to_unique` (`notice_board_id`,`message_to`),
  KEY `notice_board_messages_message_to_index` (`message_to`),
  CONSTRAINT `notice_board_messages_notice_board_id_foreign` FOREIGN KEY (`notice_board_id`) REFERENCES `notice_boards` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notice_board_messages`
--

LOCK TABLES `notice_board_messages` WRITE;
/*!40000 ALTER TABLE `notice_board_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `notice_board_messages` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notice_boards`
--

DROP TABLE IF EXISTS `notice_boards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notice_boards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notice_date` date DEFAULT NULL,
  `publish_date` date DEFAULT NULL,
  `message` longtext COLLATE utf8mb4_unicode_ci,
  `target_programs` json DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `is_delete` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notice_boards_created_by_foreign` (`created_by`),
  KEY `notice_boards_is_delete_index` (`is_delete`),
  KEY `notice_boards_tenant_id_index` (`tenant_id`),
  CONSTRAINT `notice_boards_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notice_boards`
--

LOCK TABLES `notice_boards` WRITE;
/*!40000 ALTER TABLE `notice_boards` DISABLE KEYS */;
/*!40000 ALTER TABLE `notice_boards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification_preferences`
--

DROP TABLE IF EXISTS `notification_preferences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification_preferences` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned NOT NULL,
  `category` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `database_enabled` tinyint(1) NOT NULL DEFAULT '1',
  `mail_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `sms_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `push_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `digest_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `notif_pref_tenant_user_category_unique` (`tenant_id`,`user_id`,`category`),
  KEY `notification_preferences_user_id_foreign` (`user_id`),
  KEY `notification_preferences_tenant_id_index` (`tenant_id`),
  CONSTRAINT `notification_preferences_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification_preferences`
--

LOCK TABLES `notification_preferences` WRITE;
/*!40000 ALTER TABLE `notification_preferences` DISABLE KEYS */;
/*!40000 ALTER TABLE `notification_preferences` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notifiable_id` bigint unsigned NOT NULL,
  `data` json NOT NULL,
  `read_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`,`notifiable_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `office_accounts`
--

DROP TABLE IF EXISTS `office_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `office_accounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chart_account_id` bigint unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `opening_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `current_balance` decimal(12,2) NOT NULL DEFAULT '0.00',
  `qr_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `office_accounts_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `office_accounts`
--

LOCK TABLES `office_accounts` WRITE;
/*!40000 ALTER TABLE `office_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `office_accounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `office_transactions`
--

DROP TABLE IF EXISTS `office_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `office_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `office_account_id` bigint unsigned NOT NULL,
  `office_voucher_head_id` bigint unsigned NOT NULL,
  `type` enum('deposit','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `ref_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `pay_via` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `debit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `credit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `balance_after` decimal(12,2) NOT NULL DEFAULT '0.00',
  `transaction_date` date NOT NULL,
  `attachment` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `office_transactions_tenant_id_type_index` (`tenant_id`,`type`),
  KEY `office_transactions_tenant_id_transaction_date_index` (`tenant_id`,`transaction_date`),
  KEY `office_transactions_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `office_transactions`
--

LOCK TABLES `office_transactions` WRITE;
/*!40000 ALTER TABLE `office_transactions` DISABLE KEYS */;
/*!40000 ALTER TABLE `office_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `office_voucher_heads`
--

DROP TABLE IF EXISTS `office_voucher_heads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `office_voucher_heads` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` enum('income','expense') COLLATE utf8mb4_unicode_ci NOT NULL,
  `chart_account_id` bigint unsigned DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `office_voucher_heads_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `office_voucher_heads`
--

LOCK TABLES `office_voucher_heads` WRITE;
/*!40000 ALTER TABLE `office_voucher_heads` DISABLE KEYS */;
/*!40000 ALTER TABLE `office_voucher_heads` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `opening_balances`
--

DROP TABLE IF EXISTS `opening_balances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `opening_balances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `academic_session_id` bigint unsigned NOT NULL,
  `opening_debit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `opening_credit` decimal(12,2) NOT NULL DEFAULT '0.00',
  `source_description` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `journal_entry_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `verified` tinyint(1) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `ob_unique_student_session` (`tenant_id`,`student_id`,`academic_session_id`),
  KEY `opening_balances_student_id_foreign` (`student_id`),
  KEY `opening_balances_journal_entry_id_foreign` (`journal_entry_id`),
  KEY `ob_tenant_session` (`tenant_id`,`academic_session_id`),
  CONSTRAINT `opening_balances_journal_entry_id_foreign` FOREIGN KEY (`journal_entry_id`) REFERENCES `journal_entries` (`id`) ON DELETE SET NULL,
  CONSTRAINT `opening_balances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `opening_balances`
--

LOCK TABLES `opening_balances` WRITE;
/*!40000 ALTER TABLE `opening_balances` DISABLE KEYS */;
/*!40000 ALTER TABLE `opening_balances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `page_blocks`
--

DROP TABLE IF EXISTS `page_blocks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `page_blocks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `page_id` bigint unsigned DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_key` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'text',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subtitle` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `button_text` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `button_url` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `extra` json DEFAULT NULL,
  `settings` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `order` int NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `page_blocks_page_id_foreign` (`page_id`),
  KEY `page_blocks_tenant_id_page_id_index` (`tenant_id`,`page_id`),
  KEY `page_blocks_template_key_index` (`template_key`),
  CONSTRAINT `page_blocks_page_id_foreign` FOREIGN KEY (`page_id`) REFERENCES `pages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `page_blocks_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `page_blocks_chk_1` CHECK (json_valid(`settings`))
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
-- Table structure for table `page_heroes`
--

DROP TABLE IF EXISTS `page_heroes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `page_heroes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `page_label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `badge_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `heading` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subheading` text COLLATE utf8mb4_unicode_ci,
  `primary_button_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `primary_button_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `secondary_button_text` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `secondary_button_url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bg_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bg_image_opacity` decimal(3,2) NOT NULL DEFAULT '0.22',
  `bg_overlay_style` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'dark',
  `badge_style` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'white',
  `template_style` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'aurora',
  `animation_style` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'reveal',
  `min_height` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT '68vh',
  `text_align` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'center',
  `show_rings` tinyint(1) NOT NULL DEFAULT '1',
  `stats` json DEFAULT NULL,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `page_heroes_tenant_id_page_slug_unique` (`tenant_id`,`page_slug`),
  KEY `page_heroes_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `page_heroes`
--

LOCK TABLES `page_heroes` WRITE;
/*!40000 ALTER TABLE `page_heroes` DISABLE KEYS */;
/*!40000 ALTER TABLE `page_heroes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pages`
--

DROP TABLE IF EXISTS `pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pages` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `menu_id` bigint unsigned DEFAULT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `url` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `content` longtext COLLATE utf8mb4_unicode_ci,
  `meta_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `meta_description` text COLLATE utf8mb4_unicode_ci,
  `meta_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT '1',
  `banner_photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `payment_method_mappings`
--

DROP TABLE IF EXISTS `payment_method_mappings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_method_mappings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `method_key` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `display_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `chart_account_id` bigint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payment_method_mappings_tenant_id_method_key_unique` (`tenant_id`,`method_key`),
  KEY `payment_method_mappings_chart_account_id_foreign` (`chart_account_id`),
  CONSTRAINT `payment_method_mappings_chart_account_id_foreign` FOREIGN KEY (`chart_account_id`) REFERENCES `chart_of_accounts` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_method_mappings`
--

LOCK TABLES `payment_method_mappings` WRITE;
/*!40000 ALTER TABLE `payment_method_mappings` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_method_mappings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payment_periods`
--

DROP TABLE IF EXISTS `payment_periods`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payment_periods` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `academic_session_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `period_type` enum('monthly','term','custom') COLLATE utf8mb4_unicode_ci NOT NULL,
  `month_number` tinyint unsigned DEFAULT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `due_date` date DEFAULT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_periods_tenant_id_academic_session_id_index` (`tenant_id`,`academic_session_id`),
  KEY `payment_periods_tenant_id_period_type_index` (`tenant_id`,`period_type`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payment_periods`
--

LOCK TABLES `payment_periods` WRITE;
/*!40000 ALTER TABLE `payment_periods` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_periods` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_adjustments`
--

DROP TABLE IF EXISTS `payroll_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_id` bigint unsigned NOT NULL,
  `staff_contract_id` bigint unsigned DEFAULT NULL,
  `type` enum('earning','deduction') COLLATE utf8mb4_unicode_ci NOT NULL,
  `source` enum('manual','timetable','attendance','festival_bonus','contract_delta','overtime','duty','leave','substitution') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'manual',
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `minutes` int NOT NULL DEFAULT '0',
  `period_start` date DEFAULT NULL,
  `period_end` date DEFAULT NULL,
  `status` enum('pending','approved','rejected','processed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `approval_status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `staff_payslip_id` bigint unsigned DEFAULT NULL,
  `source_record_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_record_id` bigint unsigned DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payroll_adjustments_source_record_type_source_record_id_index` (`source_record_type`,`source_record_id`),
  KEY `payroll_adjustments_staff_id_foreign` (`staff_id`),
  KEY `payroll_adjustments_staff_contract_id_foreign` (`staff_contract_id`),
  KEY `payroll_adjustments_staff_payslip_id_foreign` (`staff_payslip_id`),
  KEY `payroll_adjustments_created_by_foreign` (`created_by`),
  KEY `payroll_adjustments_tenant_id_staff_id_status_index` (`tenant_id`,`staff_id`,`status`),
  KEY `payroll_adjustments_tenant_id_period_start_period_end_index` (`tenant_id`,`period_start`,`period_end`),
  KEY `payroll_adjustments_tenant_id_index` (`tenant_id`),
  KEY `payroll_adjustments_approved_by_foreign` (`approved_by`),
  KEY `payroll_adjustments_approval_idx` (`tenant_id`,`approval_status`,`status`),
  CONSTRAINT `payroll_adjustments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_adjustments_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_adjustments_staff_contract_id_foreign` FOREIGN KEY (`staff_contract_id`) REFERENCES `staff_contracts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_adjustments_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `payroll_adjustments_staff_payslip_id_foreign` FOREIGN KEY (`staff_payslip_id`) REFERENCES `staff_payslips` (`id`) ON DELETE SET NULL,
  CONSTRAINT `payroll_adjustments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_adjustments`
--

LOCK TABLES `payroll_adjustments` WRITE;
/*!40000 ALTER TABLE `payroll_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_attendance_locks`
--

DROP TABLE IF EXISTS `payroll_attendance_locks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_attendance_locks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `year` smallint unsigned NOT NULL,
  `month` tinyint unsigned NOT NULL,
  `is_locked` tinyint(1) NOT NULL DEFAULT '1',
  `locked_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `payroll_attendance_locks_tenant_id_year_month_unique` (`tenant_id`,`year`,`month`),
  KEY `payroll_attendance_locks_tenant_id_index` (`tenant_id`),
  CONSTRAINT `payroll_attendance_locks_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_attendance_locks`
--

LOCK TABLES `payroll_attendance_locks` WRITE;
/*!40000 ALTER TABLE `payroll_attendance_locks` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll_attendance_locks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `payroll_tax_configs`
--

DROP TABLE IF EXISTS `payroll_tax_configs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payroll_tax_configs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fiscal_year` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` enum('Male','Female','Other','Any') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Any',
  `marital_status` enum('single','married','any') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'any',
  `slab_min` decimal(14,2) NOT NULL DEFAULT '0.00',
  `slab_max` decimal(14,2) DEFAULT NULL,
  `rate` decimal(6,4) NOT NULL DEFAULT '0.0000',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payroll_tax_configs_tenant_id_fiscal_year_is_active_index` (`tenant_id`,`fiscal_year`,`is_active`),
  KEY `payroll_tax_configs_tenant_id_index` (`tenant_id`),
  CONSTRAINT `payroll_tax_configs_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payroll_tax_configs`
--

LOCK TABLES `payroll_tax_configs` WRITE;
/*!40000 ALTER TABLE `payroll_tax_configs` DISABLE KEYS */;
/*!40000 ALTER TABLE `payroll_tax_configs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `plans`
--

DROP TABLE IF EXISTS `plans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `plans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `stripe_price_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `khalti_product_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price` decimal(8,2) NOT NULL,
  `discount` decimal(8,2) NOT NULL DEFAULT '0.00',
  `student_limit` int NOT NULL DEFAULT '0',
  `ai_max_tokens` smallint unsigned NOT NULL DEFAULT '500' COMMENT 'Max Groq response tokens for Shikshara Bot (400–2000)',
  `parents_limit` int NOT NULL DEFAULT '0',
  `staff_limit` int NOT NULL DEFAULT '0',
  `teacher_limit` int NOT NULL DEFAULT '0',
  `admin_limit` int NOT NULL DEFAULT '0',
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `currency` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NPR',
  `interval` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'month',
  `period_type` enum('days','months','years','lifetime') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'months',
  `period_value` int NOT NULL DEFAULT '1',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `is_recommended` tinyint(1) NOT NULL DEFAULT '0',
  `is_free_trial` tinyint(1) NOT NULL DEFAULT '0',
  `show_website` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `plans_slug_unique` (`slug`),
  CONSTRAINT `plans_chk_1` CHECK (json_valid(`features`))
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `plans`
--

LOCK TABLES `plans` WRITE;
/*!40000 ALTER TABLE `plans` DISABLE KEYS */;
INSERT INTO `plans` VALUES (1,'Trial','trial',NULL,NULL,0.00,0.00,0,500,0,0,0,0,NULL,'NPR','month','months',1,1,0,0,1,'2026-04-01 00:55:33','2026-04-01 00:55:33'),(2,'Basic','basic',NULL,NULL,1999.00,0.00,0,500,0,0,0,0,NULL,'NPR','month','months',1,1,0,0,1,'2026-04-01 00:55:33','2026-04-01 00:55:33'),(3,'Shikshara Pro','pro',NULL,NULL,7999.00,0.00,15,800,15,15,25,50,'[\"sms\",\"attendance\",\"fee_management\",\"examination\",\"communication\",\"homework\",\"website\",\"library\",\"live_class\",\"certificate\",\"id_cards\",\"multi_class\",\"advanced_reports\",\"smart_timetable\",\"timetable_conflicts\",\"schedule_substitution\",\"schedule_exchange\",\"workload_payroll\",\"human_resource\",\"staff_contracts\",\"office_accounting\",\"reception\",\"transport\",\"chat\",\"qr_attendance\",\"ai_notices\",\"ai_sms\",\"ai_homework\",\"ai_report_remarks\",\"ai_website_content\",\"ai_leave_application\",\"ai_attendance_insight\",\"ai_fee_insight\",\"ai_exam_insight\",\"course_planning\"]','NPR','month','months',1,1,1,0,1,'2026-04-01 00:55:33','2026-06-10 05:39:45'),(4,'Shikshara Max','max',NULL,NULL,14999.00,0.00,40,1200,40,40,75,150,'[\"sms\",\"attendance\",\"fee_management\",\"examination\",\"communication\",\"homework\",\"website\",\"library\",\"live_class\",\"certificate\",\"id_cards\",\"multi_class\",\"advanced_reports\",\"smart_timetable\",\"timetable_conflicts\",\"schedule_substitution\",\"schedule_exchange\",\"workload_payroll\",\"human_resource\",\"staff_contracts\",\"office_accounting\",\"reception\",\"transport\",\"chat\",\"qr_attendance\",\"ai_notices\",\"ai_sms\",\"ai_homework\",\"ai_report_remarks\",\"ai_website_content\",\"ai_leave_application\",\"ai_attendance_insight\",\"ai_fee_insight\",\"ai_exam_insight\",\"ai_copilot\",\"ai_risk_analysis\",\"ai_knowledge_base\",\"custom_domain\",\"bulk_sms_email\",\"course_planning\"]','NPR','month','months',1,1,0,0,1,NULL,'2026-06-10 05:39:45'),(5,'Shikshara Lite','lite',NULL,NULL,2999.00,0.00,0,500,0,0,0,0,'[\"sms\",\"attendance\",\"fee_management\",\"examination\",\"communication\",\"homework\",\"website\",\"library\",\"certificate\",\"id_cards\",\"multi_class\",\"smart_timetable\",\"human_resource\",\"reception\",\"chat\"]','NPR','month','months',1,1,0,0,1,'2026-06-10 05:39:45','2026-06-10 05:39:45');
/*!40000 ALTER TABLE `plans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `platform_settings`
--

DROP TABLE IF EXISTS `platform_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `platform_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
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
INSERT INTO `platform_settings` VALUES (1,'auto_approve_subscription','yes','2026-04-16 09:02:49','2026-04-16 09:02:49'),(2,'google_captcha_status','disable','2026-04-16 09:02:49','2026-04-16 09:02:49'),(3,'offline_payments','enabled','2026-04-16 09:02:49','2026-04-16 09:02:49'),(4,'expired_alert','yes','2026-04-16 09:02:49','2026-04-16 09:02:49'),(5,'expired_alert_days','7','2026-04-16 09:02:49','2026-04-16 09:02:49'),(6,'expired_reminder_message','Your school subscription will expire in {days} days.','2026-04-16 09:02:49','2026-04-16 09:02:49'),(7,'expired_message','Your school subscription has already expired. Please renew the subscription.','2026-04-16 09:02:49','2026-04-16 09:02:49'),(8,'site_title','Shikshara — Bridge of Education','2026-04-16 09:02:49','2026-04-16 09:02:49'),(9,'meta_keywords','School management, SaaS, School system','2026-04-16 09:02:49','2026-04-16 09:02:49'),(10,'meta_description','','2026-04-16 09:02:49','2026-04-16 09:02:49'),(11,'google_analytics','','2026-04-16 09:02:49','2026-04-16 09:02:49');
/*!40000 ALTER TABLE `platform_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_enrollments`
--

DROP TABLE IF EXISTS `program_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_enrollments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `program_id` bigint unsigned NOT NULL,
  `batch_id` bigint unsigned NOT NULL,
  `he_section_id` bigint unsigned DEFAULT NULL,
  `enrollment_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `enrollment_date` date DEFAULT NULL,
  `status` enum('active','completed','dropped','transferred') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `program_enrollments_program_id_foreign` (`program_id`),
  KEY `program_enrollments_batch_id_foreign` (`batch_id`),
  KEY `program_enrollments_tenant_id_student_id_index` (`tenant_id`,`student_id`),
  KEY `program_enrollments_tenant_id_program_id_batch_id_index` (`tenant_id`,`program_id`,`batch_id`),
  KEY `program_enrollments_tenant_id_index` (`tenant_id`),
  CONSTRAINT `program_enrollments_batch_id_foreign` FOREIGN KEY (`batch_id`) REFERENCES `batches` (`id`) ON DELETE CASCADE,
  CONSTRAINT `program_enrollments_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_enrollments`
--

LOCK TABLES `program_enrollments` WRITE;
/*!40000 ALTER TABLE `program_enrollments` DISABLE KEYS */;
/*!40000 ALTER TABLE `program_enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `program_levels`
--

DROP TABLE IF EXISTS `program_levels`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `program_levels` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_id` bigint unsigned NOT NULL,
  `level_number` tinyint unsigned NOT NULL,
  `label` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level_type` enum('semester','annual_year') COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` tinyint NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `program_levels_program_id_level_number_unique` (`program_id`,`level_number`),
  KEY `program_levels_tenant_id_program_id_index` (`tenant_id`,`program_id`),
  KEY `program_levels_tenant_id_index` (`tenant_id`),
  CONSTRAINT `program_levels_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `program_levels`
--

LOCK TABLES `program_levels` WRITE;
/*!40000 ALTER TABLE `program_levels` DISABLE KEYS */;
/*!40000 ALTER TABLE `program_levels` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `programs`
--

DROP TABLE IF EXISTS `programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `programs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `faculty_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `degree_level` enum('bachelor','master','phd','diploma','plus_two') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'bachelor',
  `duration_years` tinyint unsigned NOT NULL,
  `affiliation` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'TU',
  `academic_system` enum('semester','annual') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'semester',
  `total_levels` tinyint unsigned NOT NULL,
  `grading_system` enum('neb','percentage','gpa') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gpa',
  `description` text COLLATE utf8mb4_unicode_ci,
  `status` tinyint NOT NULL DEFAULT '1',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `programs_tenant_id_is_delete_index` (`tenant_id`,`is_delete`),
  KEY `programs_faculty_id_foreign` (`faculty_id`),
  KEY `programs_tenant_id_index` (`tenant_id`),
  CONSTRAINT `programs_faculty_id_foreign` FOREIGN KEY (`faculty_id`) REFERENCES `faculties` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `programs`
--

LOCK TABLES `programs` WRITE;
/*!40000 ALTER TABLE `programs` DISABLE KEYS */;
/*!40000 ALTER TABLE `programs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `promotion_rules`
--

DROP TABLE IF EXISTS `promotion_rules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `promotion_rules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_session_id` bigint unsigned NOT NULL,
  `to_session_id` bigint unsigned NOT NULL,
  `from_class_id` bigint unsigned NOT NULL,
  `to_class_id` bigint unsigned DEFAULT NULL,
  `is_final_class` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned NOT NULL,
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
-- Table structure for table `push_subscriptions`
--

DROP TABLE IF EXISTS `push_subscriptions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `push_subscriptions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned NOT NULL,
  `endpoint` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `endpoint_hash` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `public_key` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `auth_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_used_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `push_sub_unique` (`tenant_id`,`user_id`,`endpoint_hash`),
  KEY `push_subscriptions_tenant_id_index` (`tenant_id`),
  KEY `push_subscriptions_user_id_index` (`user_id`),
  CONSTRAINT `push_subscriptions_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `push_subscriptions`
--

LOCK TABLES `push_subscriptions` WRITE;
/*!40000 ALTER TABLE `push_subscriptions` DISABLE KEYS */;
/*!40000 ALTER TABLE `push_subscriptions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_attempt_answers`
--

DROP TABLE IF EXISTS `quiz_attempt_answers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_attempt_answers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `selected_answer_json` json DEFAULT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT '0',
  `points_awarded` decimal(8,2) NOT NULL DEFAULT '0.00',
  `time_taken` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_attempt_answers_attempt_id_question_id_unique` (`attempt_id`,`question_id`),
  KEY `quiz_attempt_answers_question_id_foreign` (`question_id`),
  CONSTRAINT `quiz_attempt_answers_attempt_id_foreign` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quiz_attempt_answers_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_attempt_answers`
--

LOCK TABLES `quiz_attempt_answers` WRITE;
/*!40000 ALTER TABLE `quiz_attempt_answers` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_attempt_answers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_attempt_questions`
--

DROP TABLE IF EXISTS `quiz_attempt_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_attempt_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `attempt_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `options_json` json NOT NULL,
  `option_order_json` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_attempt_questions_attempt_id_question_id_unique` (`attempt_id`,`question_id`),
  KEY `quiz_attempt_questions_question_id_foreign` (`question_id`),
  CONSTRAINT `quiz_attempt_questions_attempt_id_foreign` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quiz_attempt_questions_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_attempt_questions`
--

LOCK TABLES `quiz_attempt_questions` WRITE;
/*!40000 ALTER TABLE `quiz_attempt_questions` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_attempt_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_attempts`
--

DROP TABLE IF EXISTS `quiz_attempts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_attempts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `student_id` bigint unsigned NOT NULL,
  `school_id` bigint unsigned DEFAULT NULL,
  `quiz_mode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `template_id` bigint unsigned DEFAULT NULL,
  `master_set_id` bigint unsigned DEFAULT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `question_count` int unsigned NOT NULL DEFAULT '0',
  `score` decimal(10,2) NOT NULL DEFAULT '0.00',
  `max_score` decimal(10,2) NOT NULL DEFAULT '0.00',
  `accuracy` decimal(5,2) NOT NULL DEFAULT '0.00',
  `time_taken` int unsigned NOT NULL DEFAULT '0',
  `xp_earned` int unsigned NOT NULL DEFAULT '0',
  `rank` int unsigned DEFAULT NULL,
  `started_at` timestamp NULL DEFAULT NULL,
  `ended_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `is_completed` tinyint(1) NOT NULL DEFAULT '0',
  `is_flagged` tinyint(1) NOT NULL DEFAULT '0',
  `flags_json` json DEFAULT NULL,
  `ip_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_attempts_uuid_unique` (`uuid`),
  KEY `quiz_attempts_template_id_foreign` (`template_id`),
  KEY `quiz_attempts_master_set_id_foreign` (`master_set_id`),
  KEY `quiz_attempts_limit_idx` (`student_id`,`quiz_mode`,`created_at`),
  KEY `quiz_attempts_leaderboard_idx` (`quiz_mode`,`class_id`,`subject_id`,`is_completed`),
  KEY `quiz_attempts_tenant_id_index` (`tenant_id`),
  KEY `quiz_attempts_student_id_index` (`student_id`),
  KEY `quiz_attempts_school_id_index` (`school_id`),
  KEY `quiz_attempts_quiz_mode_index` (`quiz_mode`),
  KEY `quiz_attempts_class_id_index` (`class_id`),
  KEY `quiz_attempts_subject_id_index` (`subject_id`),
  KEY `quiz_attempts_is_completed_index` (`is_completed`),
  KEY `quiz_attempts_is_flagged_index` (`is_flagged`),
  CONSTRAINT `quiz_attempts_master_set_id_foreign` FOREIGN KEY (`master_set_id`) REFERENCES `quiz_master_sets` (`id`),
  CONSTRAINT `quiz_attempts_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `quiz_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_attempts`
--

LOCK TABLES `quiz_attempts` WRITE;
/*!40000 ALTER TABLE `quiz_attempts` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_attempts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_chapters`
--

DROP TABLE IF EXISTS `quiz_chapters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_chapters` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `class_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_chapters_unique` (`tenant_id`,`class_id`,`subject_id`,`slug`),
  KEY `quiz_chapters_lookup_idx` (`class_id`,`subject_id`,`status`),
  KEY `quiz_chapters_tenant_id_index` (`tenant_id`),
  KEY `quiz_chapters_class_id_index` (`class_id`),
  KEY `quiz_chapters_subject_id_index` (`subject_id`),
  KEY `quiz_chapters_status_index` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_chapters`
--

LOCK TABLES `quiz_chapters` WRITE;
/*!40000 ALTER TABLE `quiz_chapters` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_chapters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_events`
--

DROP TABLE IF EXISTS `quiz_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_events` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `attempt_id` bigint unsigned DEFAULT NULL,
  `student_id` bigint unsigned DEFAULT NULL,
  `event_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload_json` json DEFAULT NULL,
  `ip_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `quiz_events_attempt_id_foreign` (`attempt_id`),
  KEY `quiz_events_tenant_id_index` (`tenant_id`),
  KEY `quiz_events_student_id_index` (`student_id`),
  KEY `quiz_events_event_type_index` (`event_type`),
  CONSTRAINT `quiz_events_attempt_id_foreign` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_events`
--

LOCK TABLES `quiz_events` WRITE;
/*!40000 ALTER TABLE `quiz_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_leaderboards`
--

DROP TABLE IF EXISTS `quiz_leaderboards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_leaderboards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `scope` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `scope_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `period_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `attempt_id` bigint unsigned DEFAULT NULL,
  `score` decimal(10,2) NOT NULL DEFAULT '0.00',
  `accuracy` decimal(5,2) NOT NULL DEFAULT '0.00',
  `time_taken` int unsigned NOT NULL DEFAULT '0',
  `rank` int unsigned DEFAULT NULL,
  `public_snapshot_json` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_leaderboards_unique` (`scope`,`scope_id`,`period_key`,`student_id`),
  KEY `quiz_leaderboards_attempt_id_foreign` (`attempt_id`),
  KEY `quiz_leaderboards_rank_idx` (`scope`,`scope_id`,`period_key`,`score`),
  KEY `quiz_leaderboards_tenant_id_index` (`tenant_id`),
  KEY `quiz_leaderboards_scope_index` (`scope`),
  KEY `quiz_leaderboards_scope_id_index` (`scope_id`),
  KEY `quiz_leaderboards_period_key_index` (`period_key`),
  KEY `quiz_leaderboards_student_id_index` (`student_id`),
  CONSTRAINT `quiz_leaderboards_attempt_id_foreign` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_leaderboards`
--

LOCK TABLES `quiz_leaderboards` WRITE;
/*!40000 ALTER TABLE `quiz_leaderboards` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_leaderboards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_master_set_questions`
--

DROP TABLE IF EXISTS `quiz_master_set_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_master_set_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `master_set_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `position` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_master_set_questions_master_set_id_question_id_unique` (`master_set_id`,`question_id`),
  KEY `quiz_master_set_questions_question_id_foreign` (`question_id`),
  CONSTRAINT `quiz_master_set_questions_master_set_id_foreign` FOREIGN KEY (`master_set_id`) REFERENCES `quiz_master_sets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `quiz_master_set_questions_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_master_set_questions`
--

LOCK TABLES `quiz_master_set_questions` WRITE;
/*!40000 ALTER TABLE `quiz_master_set_questions` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_master_set_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_master_sets`
--

DROP TABLE IF EXISTS `quiz_master_sets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_master_sets` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `template_id` bigint unsigned NOT NULL,
  `mode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `scope` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'school',
  `scope_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `starts_at` timestamp NULL DEFAULT NULL,
  `ends_at` timestamp NULL DEFAULT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `quiz_master_sets_template_id_foreign` (`template_id`),
  KEY `quiz_master_sets_lookup_idx` (`mode`,`class_id`,`subject_id`,`status`),
  KEY `quiz_master_sets_tenant_id_index` (`tenant_id`),
  KEY `quiz_master_sets_mode_index` (`mode`),
  KEY `quiz_master_sets_class_id_index` (`class_id`),
  KEY `quiz_master_sets_subject_id_index` (`subject_id`),
  KEY `quiz_master_sets_scope_index` (`scope`),
  KEY `quiz_master_sets_scope_id_index` (`scope_id`),
  KEY `quiz_master_sets_status_index` (`status`),
  CONSTRAINT `quiz_master_sets_template_id_foreign` FOREIGN KEY (`template_id`) REFERENCES `quiz_templates` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_master_sets`
--

LOCK TABLES `quiz_master_sets` WRITE;
/*!40000 ALTER TABLE `quiz_master_sets` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_master_sets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_question_tags`
--

DROP TABLE IF EXISTS `quiz_question_tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_question_tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `question_id` bigint unsigned NOT NULL,
  `tag` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_question_tags_question_id_tag_unique` (`question_id`,`tag`),
  KEY `quiz_question_tags_tag_index` (`tag`),
  CONSTRAINT `quiz_question_tags_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_question_tags`
--

LOCK TABLES `quiz_question_tags` WRITE;
/*!40000 ALTER TABLE `quiz_question_tags` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_question_tags` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_questions`
--

DROP TABLE IF EXISTS `quiz_questions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_questions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `uuid` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `school_id` bigint unsigned DEFAULT NULL,
  `class_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `chapter_id` bigint unsigned DEFAULT NULL,
  `topic_id` bigint unsigned DEFAULT NULL,
  `difficulty_score` tinyint unsigned NOT NULL,
  `question_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'mcq',
  `question_text` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_html` longtext COLLATE utf8mb4_unicode_ci,
  `question_image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `question_image_url` varchar(2048) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `question_image_alt` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `options_json` json NOT NULL,
  `correct_answer_json` json NOT NULL,
  `explanation` text COLLATE utf8mb4_unicode_ci,
  `hint` text COLLATE utf8mb4_unicode_ci,
  `estimated_time` int unsigned NOT NULL DEFAULT '60',
  `points` int unsigned NOT NULL DEFAULT '1',
  `language` varchar(12) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'en',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'draft',
  `visibility` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'global',
  `usage_count` int unsigned NOT NULL DEFAULT '0',
  `accuracy_rate` decimal(5,2) DEFAULT NULL,
  `report_count` int unsigned NOT NULL DEFAULT '0',
  `quality_score` decimal(6,2) NOT NULL DEFAULT '50.00',
  `created_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_questions_uuid_unique` (`uuid`),
  KEY `quiz_questions_tenant_class_subject_idx` (`tenant_id`,`class_id`,`subject_id`),
  KEY `quiz_questions_pool_idx` (`class_id`,`subject_id`,`difficulty_score`),
  KEY `quiz_questions_topic_balance_idx` (`class_id`,`subject_id`,`chapter_id`,`topic_id`),
  KEY `quiz_questions_visibility_idx` (`status`,`visibility`,`difficulty_score`),
  KEY `quiz_questions_tenant_id_index` (`tenant_id`),
  KEY `quiz_questions_school_id_index` (`school_id`),
  KEY `quiz_questions_class_id_index` (`class_id`),
  KEY `quiz_questions_subject_id_index` (`subject_id`),
  KEY `quiz_questions_chapter_id_index` (`chapter_id`),
  KEY `quiz_questions_topic_id_index` (`topic_id`),
  KEY `quiz_questions_difficulty_score_index` (`difficulty_score`),
  KEY `quiz_questions_status_index` (`status`),
  KEY `quiz_questions_visibility_index` (`visibility`),
  KEY `quiz_questions_usage_count_index` (`usage_count`),
  KEY `quiz_questions_accuracy_rate_index` (`accuracy_rate`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_questions`
--

LOCK TABLES `quiz_questions` WRITE;
/*!40000 ALTER TABLE `quiz_questions` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_questions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_templates`
--

DROP TABLE IF EXISTS `quiz_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mode` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `question_count` int unsigned NOT NULL,
  `difficulty_rules_json` json NOT NULL,
  `time_limit_seconds` int unsigned DEFAULT NULL,
  `time_per_question` int unsigned DEFAULT NULL,
  `attempt_limit` int unsigned NOT NULL DEFAULT '1',
  `attempt_window` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'event',
  `leaderboard_scope` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `leaderboard_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `anti_cheat_enabled` tinyint(1) NOT NULL DEFAULT '0',
  `rules_json` json DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `quiz_templates_tenant_id_mode_is_active_index` (`tenant_id`,`mode`,`is_active`),
  KEY `quiz_templates_tenant_id_index` (`tenant_id`),
  KEY `quiz_templates_mode_index` (`mode`),
  KEY `quiz_templates_is_active_index` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_templates`
--

LOCK TABLES `quiz_templates` WRITE;
/*!40000 ALTER TABLE `quiz_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `quiz_topics`
--

DROP TABLE IF EXISTS `quiz_topics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `quiz_topics` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chapter_id` bigint unsigned DEFAULT NULL,
  `class_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `quiz_topics_unique` (`tenant_id`,`class_id`,`subject_id`,`chapter_id`,`slug`),
  KEY `quiz_topics_chapter_idx` (`chapter_id`,`status`),
  KEY `quiz_topics_lookup_idx` (`class_id`,`subject_id`,`status`),
  KEY `quiz_topics_tenant_id_index` (`tenant_id`),
  KEY `quiz_topics_class_id_index` (`class_id`),
  KEY `quiz_topics_subject_id_index` (`subject_id`),
  KEY `quiz_topics_status_index` (`status`),
  CONSTRAINT `quiz_topics_chapter_id_foreign` FOREIGN KEY (`chapter_id`) REFERENCES `quiz_chapters` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `quiz_topics`
--

LOCK TABLES `quiz_topics` WRITE;
/*!40000 ALTER TABLE `quiz_topics` DISABLE KEYS */;
/*!40000 ALTER TABLE `quiz_topics` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception_admission_enquiries`
--

DROP TABLE IF EXISTS `reception_admission_enquiries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception_admission_enquiries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gender` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `previous_school` text COLLATE utf8mb4_unicode_ci,
  `father_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mother_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mobile_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `no_of_child` tinyint unsigned DEFAULT NULL,
  `assigned_to` bigint unsigned DEFAULT NULL,
  `reference_id` bigint unsigned DEFAULT NULL,
  `response_id` bigint unsigned DEFAULT NULL,
  `response` text COLLATE utf8mb4_unicode_ci,
  `note` text COLLATE utf8mb4_unicode_ci,
  `enquiry_date` date NOT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'open',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reception_admission_enquiries_assigned_to_foreign` (`assigned_to`),
  KEY `reception_admission_enquiries_reference_id_foreign` (`reference_id`),
  KEY `reception_admission_enquiries_response_id_foreign` (`response_id`),
  KEY `reception_admission_enquiries_class_id_foreign` (`class_id`),
  KEY `reception_admission_enquiries_created_by_foreign` (`created_by`),
  KEY `reception_admission_enquiries_tenant_id_index` (`tenant_id`),
  KEY `reception_admission_enquiries_status_index` (`status`),
  CONSTRAINT `reception_admission_enquiries_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_admission_enquiries_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_admission_enquiries_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_admission_enquiries_reference_id_foreign` FOREIGN KEY (`reference_id`) REFERENCES `reception_references` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_admission_enquiries_response_id_foreign` FOREIGN KEY (`response_id`) REFERENCES `reception_references` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception_admission_enquiries`
--

LOCK TABLES `reception_admission_enquiries` WRITE;
/*!40000 ALTER TABLE `reception_admission_enquiries` DISABLE KEYS */;
/*!40000 ALTER TABLE `reception_admission_enquiries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception_call_logs`
--

DROP TABLE IF EXISTS `reception_call_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception_call_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `call_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `calling_purpose_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile_no` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `call_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `follow_up_date` date DEFAULT NULL,
  `follow_up_done_at` datetime DEFAULT NULL COMMENT 'When the follow-up call was completed',
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reception_call_logs_calling_purpose_id_foreign` (`calling_purpose_id`),
  KEY `reception_call_logs_created_by_foreign` (`created_by`),
  KEY `reception_call_logs_tenant_id_index` (`tenant_id`),
  CONSTRAINT `reception_call_logs_calling_purpose_id_foreign` FOREIGN KEY (`calling_purpose_id`) REFERENCES `reception_references` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_call_logs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception_call_logs`
--

LOCK TABLES `reception_call_logs` WRITE;
/*!40000 ALTER TABLE `reception_call_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `reception_call_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception_complaints`
--

DROP TABLE IF EXISTS `reception_complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception_complaints` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `complaint_type_id` bigint unsigned DEFAULT NULL,
  `complainant_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile_no` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `complaint_date` date NOT NULL,
  `solution_date` date DEFAULT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `assigned_to` bigint unsigned DEFAULT NULL,
  `description` text COLLATE utf8mb4_unicode_ci,
  `solution` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reception_complaints_complaint_type_id_foreign` (`complaint_type_id`),
  KEY `reception_complaints_assigned_to_foreign` (`assigned_to`),
  KEY `reception_complaints_created_by_foreign` (`created_by`),
  KEY `reception_complaints_tenant_id_index` (`tenant_id`),
  KEY `reception_complaints_status_index` (`status`),
  CONSTRAINT `reception_complaints_assigned_to_foreign` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_complaints_complaint_type_id_foreign` FOREIGN KEY (`complaint_type_id`) REFERENCES `reception_references` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_complaints_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception_complaints`
--

LOCK TABLES `reception_complaints` WRITE;
/*!40000 ALTER TABLE `reception_complaints` DISABLE KEYS */;
/*!40000 ALTER TABLE `reception_complaints` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception_postal_records`
--

DROP TABLE IF EXISTS `reception_postal_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception_postal_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sender_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `receiver_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `note` text COLLATE utf8mb4_unicode_ci,
  `record_date` date NOT NULL,
  `document_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_confidential` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reception_postal_records_created_by_foreign` (`created_by`),
  KEY `reception_postal_records_tenant_id_index` (`tenant_id`),
  CONSTRAINT `reception_postal_records_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception_postal_records`
--

LOCK TABLES `reception_postal_records` WRITE;
/*!40000 ALTER TABLE `reception_postal_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `reception_postal_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception_references`
--

DROP TABLE IF EXISTS `reception_references`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception_references` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reception_refs_tenant_type_name_unique` (`tenant_id`,`type`,`name`),
  KEY `reception_references_created_by_foreign` (`created_by`),
  KEY `reception_references_tenant_id_index` (`tenant_id`),
  KEY `reception_references_type_index` (`type`),
  CONSTRAINT `reception_references_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception_references`
--

LOCK TABLES `reception_references` WRITE;
/*!40000 ALTER TABLE `reception_references` DISABLE KEYS */;
/*!40000 ALTER TABLE `reception_references` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception_visitor_logs`
--

DROP TABLE IF EXISTS `reception_visitor_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception_visitor_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `visiting_purpose_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile_no` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `visit_date` date NOT NULL,
  `entry_time` time DEFAULT NULL,
  `exit_time` time DEFAULT NULL,
  `number_of_visitors` smallint unsigned NOT NULL DEFAULT '1',
  `id_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `token_pass` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `deleted_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `reception_visitor_logs_visiting_purpose_id_foreign` (`visiting_purpose_id`),
  KEY `reception_visitor_logs_created_by_foreign` (`created_by`),
  KEY `reception_visitor_logs_tenant_id_index` (`tenant_id`),
  CONSTRAINT `reception_visitor_logs_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `reception_visitor_logs_visiting_purpose_id_foreign` FOREIGN KEY (`visiting_purpose_id`) REFERENCES `reception_references` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception_visitor_logs`
--

LOCK TABLES `reception_visitor_logs` WRITE;
/*!40000 ALTER TABLE `reception_visitor_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `reception_visitor_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recurring_billing_runs`
--

DROP TABLE IF EXISTS `recurring_billing_runs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recurring_billing_runs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recurring_billing_schedule_id` bigint unsigned NOT NULL,
  `billing_period` date NOT NULL,
  `due_date` date DEFAULT NULL,
  `student_fee_id` bigint unsigned DEFAULT NULL,
  `staff_payslip_id` bigint unsigned DEFAULT NULL,
  `status` enum('generated','skipped','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'generated',
  `message` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `rbr_schedule_period_unique` (`tenant_id`,`recurring_billing_schedule_id`,`billing_period`),
  KEY `recurring_billing_runs_recurring_billing_schedule_id_foreign` (`recurring_billing_schedule_id`),
  KEY `recurring_billing_runs_student_fee_id_foreign` (`student_fee_id`),
  KEY `recurring_billing_runs_staff_payslip_id_foreign` (`staff_payslip_id`),
  KEY `recurring_billing_runs_tenant_id_billing_period_status_index` (`tenant_id`,`billing_period`,`status`),
  KEY `recurring_billing_runs_tenant_id_index` (`tenant_id`),
  CONSTRAINT `recurring_billing_runs_recurring_billing_schedule_id_foreign` FOREIGN KEY (`recurring_billing_schedule_id`) REFERENCES `recurring_billing_schedules` (`id`) ON DELETE CASCADE,
  CONSTRAINT `recurring_billing_runs_staff_payslip_id_foreign` FOREIGN KEY (`staff_payslip_id`) REFERENCES `staff_payslips` (`id`) ON DELETE SET NULL,
  CONSTRAINT `recurring_billing_runs_student_fee_id_foreign` FOREIGN KEY (`student_fee_id`) REFERENCES `student_fees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `recurring_billing_runs_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recurring_billing_runs`
--

LOCK TABLES `recurring_billing_runs` WRITE;
/*!40000 ALTER TABLE `recurring_billing_runs` DISABLE KEYS */;
/*!40000 ALTER TABLE `recurring_billing_runs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `recurring_billing_schedules`
--

DROP TABLE IF EXISTS `recurring_billing_schedules`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `recurring_billing_schedules` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `module` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `billable_type` enum('student','employee') COLLATE utf8mb4_unicode_ci NOT NULL,
  `billable_id` bigint unsigned NOT NULL,
  `fee_type_id` bigint unsigned DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `frequency` enum('monthly','quarterly','yearly','one_time') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'monthly',
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `due_day` tinyint unsigned NOT NULL DEFAULT '1',
  `skip_months` json DEFAULT NULL COMMENT 'Month numbers (1-12) to skip billing — e.g. [4,5] skips April and May',
  `skip_suspended_students` tinyint(1) NOT NULL DEFAULT '1' COMMENT 'If true, suspended/inactive students do not get billed for variable fees (hostel/transport/canteen)',
  `next_run_date` date DEFAULT NULL,
  `status` enum('active','paused','ended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `source_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `metadata` json DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `recurring_billing_schedules_fee_type_id_foreign` (`fee_type_id`),
  KEY `recurring_billing_schedules_tenant_id_module_status_index` (`tenant_id`,`module`,`status`),
  KEY `rbs_source_idx` (`tenant_id`,`source_type`,`source_id`),
  KEY `recurring_billing_schedules_tenant_id_index` (`tenant_id`),
  KEY `recurring_billing_schedules_module_index` (`module`),
  KEY `recurring_billing_schedules_billable_id_index` (`billable_id`),
  KEY `recurring_billing_schedules_next_run_date_index` (`next_run_date`),
  KEY `recurring_billing_schedules_status_index` (`status`),
  CONSTRAINT `recurring_billing_schedules_fee_type_id_foreign` FOREIGN KEY (`fee_type_id`) REFERENCES `fee_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `recurring_billing_schedules_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `recurring_billing_schedules`
--

LOCK TABLES `recurring_billing_schedules` WRITE;
/*!40000 ALTER TABLE `recurring_billing_schedules` DISABLE KEYS */;
/*!40000 ALTER TABLE `recurring_billing_schedules` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `saved_report_views`
--

DROP TABLE IF EXISTS `saved_report_views`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `saved_report_views` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` char(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `report_key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `filters` json DEFAULT NULL,
  `visible_columns` json DEFAULT NULL,
  `chart_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `saved_report_views_user_id_foreign` (`user_id`),
  KEY `saved_report_views_tenant_id_index` (`tenant_id`),
  CONSTRAINT `saved_report_views_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `saved_report_views`
--

LOCK TABLES `saved_report_views` WRITE;
/*!40000 ALTER TABLE `saved_report_views` DISABLE KEYS */;
/*!40000 ALTER TABLE `saved_report_views` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `scholarships`
--

DROP TABLE IF EXISTS `scholarships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `scholarships` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL COMMENT 'e.g. "Government Scholarship", "Merit 50%", "Need-based Full Waiver"',
  `discount_type` enum('percent','flat') COLLATE utf8mb4_unicode_ci NOT NULL,
  `discount_value` decimal(8,2) NOT NULL,
  `applicable_fee_types` json DEFAULT NULL COMMENT 'NULL = applies to all fee types; array of fee_type IDs = selective',
  `valid_from` date NOT NULL,
  `valid_until` date DEFAULT NULL,
  `status` enum('active','expired','suspended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `approved_by` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sc_tenant_student_idx` (`tenant_id`,`student_id`,`status`),
  KEY `scholarships_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `scholarships`
--

LOCK TABLES `scholarships` WRITE;
/*!40000 ALTER TABLE `scholarships` DISABLE KEYS */;
/*!40000 ALTER TABLE `scholarships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `school_operating_days`
--

DROP TABLE IF EXISTS `school_operating_days`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_operating_days` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `week_id` bigint unsigned NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `label` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `school_operating_days_tenant_id_week_id_unique` (`tenant_id`,`week_id`),
  KEY `school_operating_days_week_id_foreign` (`week_id`),
  KEY `school_operating_days_tenant_id_index` (`tenant_id`),
  CONSTRAINT `school_operating_days_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `school_operating_days_week_id_foreign` FOREIGN KEY (`week_id`) REFERENCES `weeks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `school_operating_days`
--

LOCK TABLES `school_operating_days` WRITE;
/*!40000 ALTER TABLE `school_operating_days` DISABLE KEYS */;
/*!40000 ALTER TABLE `school_operating_days` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `school_registrations`
--

DROP TABLE IF EXISTS `school_registrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `school_registrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `school_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `subdomain` varchar(63) COLLATE utf8mb4_unicode_ci NOT NULL,
  `admin_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `admin_email` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `admin_phone` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `school_type` enum('primary','secondary','higher_secondary','university','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'primary',
  `student_count_range` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `plan_slug` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admin_password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `request_type` enum('registration','demo') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'registration',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` datetime DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `school_registrations_approved_by_foreign` (`approved_by`),
  KEY `school_registrations_status_index` (`status`),
  KEY `school_registrations_request_type_index` (`request_type`),
  CONSTRAINT `school_registrations_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `admins` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `school_registrations`
--

LOCK TABLES `school_registrations` WRITE;
/*!40000 ALTER TABLE `school_registrations` DISABLE KEYS */;
/*!40000 ALTER TABLE `school_registrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `last_activity` int NOT NULL,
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
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` longtext COLLATE utf8mb4_unicode_ci,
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
-- Table structure for table `smart_trigger_drafts`
--

DROP TABLE IF EXISTS `smart_trigger_drafts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `smart_trigger_drafts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trigger_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `recipient_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `recipient_phone` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `drafted_message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `channel` enum('sms','email','both') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sms',
  `status` enum('pending','sent','dismissed','failed') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `trigger_data` json DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `dismissed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smart_trigger_drafts_trigger_id_foreign` (`trigger_id`),
  KEY `smart_trigger_drafts_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `smart_trigger_drafts_tenant_id_trigger_id_student_id_index` (`tenant_id`,`trigger_id`,`student_id`),
  KEY `smart_trigger_drafts_tenant_id_index` (`tenant_id`),
  CONSTRAINT `smart_trigger_drafts_trigger_id_foreign` FOREIGN KEY (`trigger_id`) REFERENCES `smart_triggers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `smart_trigger_drafts`
--

LOCK TABLES `smart_trigger_drafts` WRITE;
/*!40000 ALTER TABLE `smart_trigger_drafts` DISABLE KEYS */;
/*!40000 ALTER TABLE `smart_trigger_drafts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `smart_triggers`
--

DROP TABLE IF EXISTS `smart_triggers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `smart_triggers` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `trigger_type` enum('absence_streak','fee_overdue','attendance_low') COLLATE utf8mb4_unicode_ci NOT NULL,
  `conditions` json NOT NULL,
  `message_channel` enum('sms','email','both') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'sms',
  `message_tone` enum('gentle','formal','urgent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'gentle',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `smart_triggers_tenant_id_is_active_index` (`tenant_id`,`is_active`),
  KEY `smart_triggers_tenant_id_index` (`tenant_id`),
  CONSTRAINT `smart_triggers_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `smart_triggers`
--

LOCK TABLES `smart_triggers` WRITE;
/*!40000 ALTER TABLE `smart_triggers` DISABLE KEYS */;
/*!40000 ALTER TABLE `smart_triggers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sms_send_logs`
--

DROP TABLE IF EXISTS `sms_send_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sms_send_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sent_by` bigint unsigned DEFAULT NULL,
  `message` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `target_label` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `recipient_count` int unsigned NOT NULL DEFAULT '0',
  `driver` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'log',
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'queued',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sms_send_logs_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_send_logs`
--

LOCK TABLES `sms_send_logs` WRITE;
/*!40000 ALTER TABLE `sms_send_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_send_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_advance_salaries`
--

DROP TABLE IF EXISTS `staff_advance_salaries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_advance_salaries` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `deduct_year` smallint unsigned NOT NULL,
  `deduct_month` tinyint unsigned NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `applied_on` date NOT NULL,
  `status` enum('pending','approved','paid','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `paid_at` timestamp NULL DEFAULT NULL,
  `office_account_id` bigint unsigned DEFAULT NULL,
  `reason` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_advance_salaries_tenant_id_deduct_year_deduct_month_index` (`tenant_id`,`deduct_year`,`deduct_month`),
  KEY `staff_advance_salaries_tenant_id_index` (`tenant_id`),
  KEY `staff_advance_salaries_office_account_id_foreign` (`office_account_id`),
  CONSTRAINT `staff_advance_salaries_office_account_id_foreign` FOREIGN KEY (`office_account_id`) REFERENCES `office_accounts` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_advance_salaries`
--

LOCK TABLES `staff_advance_salaries` WRITE;
/*!40000 ALTER TABLE `staff_advance_salaries` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_advance_salaries` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_availabilities`
--

DROP TABLE IF EXISTS `staff_availabilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_availabilities` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_id` bigint unsigned NOT NULL,
  `week_id` bigint unsigned NOT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT '1',
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `max_periods_per_day` tinyint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_availability_unique` (`tenant_id`,`staff_id`,`week_id`),
  KEY `staff_availabilities_week_id_foreign` (`week_id`),
  KEY `staff_availabilities_staff_id_foreign` (`staff_id`),
  KEY `staff_availabilities_tenant_id_week_id_is_available_index` (`tenant_id`,`week_id`,`is_available`),
  KEY `staff_availabilities_tenant_id_index` (`tenant_id`),
  CONSTRAINT `staff_availabilities_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_availabilities_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_availabilities_week_id_foreign` FOREIGN KEY (`week_id`) REFERENCES `weeks` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_availabilities`
--

LOCK TABLES `staff_availabilities` WRITE;
/*!40000 ALTER TABLE `staff_availabilities` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_availabilities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_awards`
--

DROP TABLE IF EXISTS `staff_awards`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_awards` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `award_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `gift_item` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `cash_price` decimal(12,2) NOT NULL DEFAULT '0.00',
  `award_reason` text COLLATE utf8mb4_unicode_ci,
  `given_date` date NOT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_awards_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_awards`
--

LOCK TABLES `staff_awards` WRITE;
/*!40000 ALTER TABLE `staff_awards` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_awards` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_contracts`
--

DROP TABLE IF EXISTS `staff_contracts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_contracts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_id` bigint unsigned NOT NULL,
  `employment_type` enum('full_time','part_time','hourly','visiting') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'full_time',
  `is_he_faculty` tinyint(1) NOT NULL DEFAULT '0',
  `program_id` bigint unsigned DEFAULT NULL,
  `payroll_mode` enum('fixed','pro_rata','hourly') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed',
  `payment_basis` enum('fixed','hourly','per_lecture','credit_hour') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'fixed',
  `per_lecture_rate` decimal(10,2) NOT NULL DEFAULT '0.00',
  `credit_hour_rate` decimal(10,2) NOT NULL DEFAULT '0.00',
  `contract_start_date` date DEFAULT NULL,
  `contract_end_date` date DEFAULT NULL,
  `base_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `target_minutes_per_week` int unsigned NOT NULL DEFAULT '0',
  `min_minutes_per_week` int unsigned DEFAULT NULL,
  `max_minutes_per_week` int unsigned DEFAULT NULL,
  `hourly_rate` decimal(12,2) NOT NULL DEFAULT '0.00',
  `working_days_count` tinyint unsigned DEFAULT NULL,
  `overtime_multiplier` decimal(5,2) NOT NULL DEFAULT '1.00',
  `status` enum('active','paused','ended') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_contracts_staff_id_foreign` (`staff_id`),
  KEY `staff_contracts_tenant_id_staff_id_status_index` (`tenant_id`,`staff_id`,`status`),
  KEY `staff_contracts_tenant_id_employment_type_payroll_mode_index` (`tenant_id`,`employment_type`,`payroll_mode`),
  KEY `staff_contracts_tenant_id_index` (`tenant_id`),
  CONSTRAINT `staff_contracts_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_contracts_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_contracts`
--

LOCK TABLES `staff_contracts` WRITE;
/*!40000 ALTER TABLE `staff_contracts` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_contracts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_duties`
--

DROP TABLE IF EXISTS `staff_duties`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_duties` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_id` bigint unsigned DEFAULT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `duty_type` enum('gate','exam_invigilation','hostel','transport','administrative','other') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'other',
  `duty_date` date NOT NULL,
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `minutes` int unsigned NOT NULL DEFAULT '0',
  `workload_weight` decimal(5,2) NOT NULL DEFAULT '1.00',
  `payable_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('scheduled','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `assigned_by` bigint unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_duties_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `staff_duties_staff_id_foreign` (`staff_id`),
  KEY `staff_duties_assigned_by_foreign` (`assigned_by`),
  KEY `staff_duties_tenant_id_staff_id_duty_date_index` (`tenant_id`,`staff_id`,`duty_date`),
  KEY `staff_duties_tenant_id_duty_type_status_index` (`tenant_id`,`duty_type`,`status`),
  KEY `staff_duties_tenant_id_index` (`tenant_id`),
  CONSTRAINT `staff_duties_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_duties_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `staff_duties_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_duties`
--

LOCK TABLES `staff_duties` WRITE;
/*!40000 ALTER TABLE `staff_duties` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_duties` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_health_records`
--

DROP TABLE IF EXISTS `staff_health_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_health_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_id` bigint unsigned NOT NULL,
  `blood_group` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `height` decimal(6,2) DEFAULT NULL,
  `weight` decimal(6,2) DEFAULT NULL,
  `bmi` decimal(5,2) DEFAULT NULL,
  `vision_left` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vision_right` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allergies` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chronic_conditions` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `physical_disability` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_relation` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `examined_by` bigint unsigned DEFAULT NULL,
  `examined_date` date DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_health_records_tenant_id_staff_id_unique` (`tenant_id`,`staff_id`),
  KEY `staff_health_records_staff_id_foreign` (`staff_id`),
  KEY `staff_health_records_tenant_id_index` (`tenant_id`),
  CONSTRAINT `staff_health_records_staff_id_foreign` FOREIGN KEY (`staff_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_health_records_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_health_records`
--

LOCK TABLES `staff_health_records` WRITE;
/*!40000 ALTER TABLE `staff_health_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_health_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_leave_applications`
--

DROP TABLE IF EXISTS `staff_leave_applications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_leave_applications` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `staff_leave_category_id` bigint unsigned NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `days` int unsigned NOT NULL DEFAULT '1',
  `status` enum('pending','accepted','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `reason` text COLLATE utf8mb4_unicode_ci,
  `comments` text COLLATE utf8mb4_unicode_ci,
  `attachment` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_leave_applications_tenant_id_employee_id_index` (`tenant_id`,`employee_id`),
  KEY `staff_leave_applications_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_leave_applications`
--

LOCK TABLES `staff_leave_applications` WRITE;
/*!40000 ALTER TABLE `staff_leave_applications` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_leave_applications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_leave_categories`
--

DROP TABLE IF EXISTS `staff_leave_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_leave_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `role` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'Employee',
  `days` int unsigned NOT NULL DEFAULT '0',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_leave_categories_tenant_id_index` (`tenant_id`),
  KEY `staff_leave_categories_designation_id_index` (`designation_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_leave_categories`
--

LOCK TABLES `staff_leave_categories` WRITE;
/*!40000 ALTER TABLE `staff_leave_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_leave_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_loan_repayments`
--

DROP TABLE IF EXISTS `staff_loan_repayments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_loan_repayments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_loan_id` bigint unsigned NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `repayment_date` date NOT NULL,
  `remarks` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_loan_repayments_staff_loan_id_foreign` (`staff_loan_id`),
  KEY `staff_loan_repayments_tenant_id_staff_loan_id_index` (`tenant_id`,`staff_loan_id`),
  KEY `staff_loan_repayments_tenant_id_index` (`tenant_id`),
  CONSTRAINT `staff_loan_repayments_staff_loan_id_foreign` FOREIGN KEY (`staff_loan_id`) REFERENCES `staff_loans` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_loan_repayments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_loan_repayments`
--

LOCK TABLES `staff_loan_repayments` WRITE;
/*!40000 ALTER TABLE `staff_loan_repayments` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_loan_repayments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_loans`
--

DROP TABLE IF EXISTS `staff_loans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_loans` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `loan_amount` decimal(14,2) NOT NULL,
  `interest_rate` decimal(6,4) NOT NULL DEFAULT '0.0000',
  `total_amount` decimal(14,2) NOT NULL,
  `emi_amount` decimal(14,2) NOT NULL DEFAULT '0.00',
  `disbursed_date` date DEFAULT NULL,
  `purpose` text COLLATE utf8mb4_unicode_ci,
  `remaining_balance` decimal(14,2) NOT NULL DEFAULT '0.00',
  `total_paid` decimal(14,2) NOT NULL DEFAULT '0.00',
  `status` enum('active','completed','defaulted') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_loans_employee_id_foreign` (`employee_id`),
  KEY `staff_loans_tenant_id_employee_id_status_index` (`tenant_id`,`employee_id`,`status`),
  KEY `staff_loans_tenant_id_index` (`tenant_id`),
  CONSTRAINT `staff_loans_employee_id_foreign` FOREIGN KEY (`employee_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `staff_loans_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_loans`
--

LOCK TABLES `staff_loans` WRITE;
/*!40000 ALTER TABLE `staff_loans` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_loans` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_payslip_items`
--

DROP TABLE IF EXISTS `staff_payslip_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_payslip_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_payslip_id` bigint unsigned NOT NULL,
  `type` enum('earning','deduction') COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `staff_payslip_items_staff_payslip_id_foreign` (`staff_payslip_id`),
  KEY `staff_payslip_items_tenant_id_staff_payslip_id_index` (`tenant_id`,`staff_payslip_id`),
  KEY `staff_payslip_items_tenant_id_index` (`tenant_id`),
  CONSTRAINT `staff_payslip_items_staff_payslip_id_foreign` FOREIGN KEY (`staff_payslip_id`) REFERENCES `staff_payslips` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_payslip_items`
--

LOCK TABLES `staff_payslip_items` WRITE;
/*!40000 ALTER TABLE `staff_payslip_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_payslip_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_payslips`
--

DROP TABLE IF EXISTS `staff_payslips`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_payslips` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `staff_salary_template_id` bigint unsigned DEFAULT NULL,
  `payslip_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `salary_year` smallint unsigned NOT NULL,
  `salary_month` tinyint unsigned NOT NULL,
  `salary_from` date DEFAULT NULL,
  `salary_to` date DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `basic_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `overtime_hours` decimal(8,2) NOT NULL DEFAULT '0.00',
  `overtime_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_earnings` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_deductions` decimal(12,2) NOT NULL DEFAULT '0.00',
  `advance_deduction` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transaction_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` enum('draft','generated','paid','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'generated',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `paid_by` bigint unsigned DEFAULT NULL,
  `paid_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_payslips_tenant_id_payslip_no_unique` (`tenant_id`,`payslip_no`),
  UNIQUE KEY `staff_payslip_employee_period_unique` (`tenant_id`,`employee_id`,`salary_year`,`salary_month`),
  KEY `staff_payslips_tenant_id_employee_id_index` (`tenant_id`,`employee_id`),
  KEY `staff_payslips_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `staff_payslips_tenant_id_salary_year_salary_month_index` (`tenant_id`,`salary_year`,`salary_month`),
  KEY `staff_payslips_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_payslips`
--

LOCK TABLES `staff_payslips` WRITE;
/*!40000 ALTER TABLE `staff_payslips` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_payslips` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_salary_assignments`
--

DROP TABLE IF EXISTS `staff_salary_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_salary_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `employee_id` bigint unsigned NOT NULL,
  `staff_salary_template_id` bigint unsigned NOT NULL,
  `effective_from` date DEFAULT NULL,
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_salary_assignments_tenant_id_employee_id_unique` (`tenant_id`,`employee_id`),
  KEY `staff_salary_assignments_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_salary_assignments`
--

LOCK TABLES `staff_salary_assignments` WRITE;
/*!40000 ALTER TABLE `staff_salary_assignments` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_salary_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_salary_template_items`
--

DROP TABLE IF EXISTS `staff_salary_template_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_salary_template_items` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `staff_salary_template_id` bigint unsigned NOT NULL,
  `type` enum('allowance','deduction') COLLATE utf8mb4_unicode_ci NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `ssti_template_fk` (`staff_salary_template_id`),
  KEY `staff_salary_template_items_tenant_id_index` (`tenant_id`),
  CONSTRAINT `ssti_template_fk` FOREIGN KEY (`staff_salary_template_id`) REFERENCES `staff_salary_templates` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_salary_template_items`
--

LOCK TABLES `staff_salary_template_items` WRITE;
/*!40000 ALTER TABLE `staff_salary_template_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_salary_template_items` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `staff_salary_templates`
--

DROP TABLE IF EXISTS `staff_salary_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `staff_salary_templates` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `basic_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `overtime_rate` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_allowances` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_deductions` decimal(12,2) NOT NULL DEFAULT '0.00',
  `net_salary` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `staff_salary_templates_tenant_id_name_unique` (`tenant_id`,`name`),
  KEY `staff_salary_templates_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `staff_salary_templates`
--

LOCK TABLES `staff_salary_templates` WRITE;
/*!40000 ALTER TABLE `staff_salary_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `staff_salary_templates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_attendances`
--

DROP TABLE IF EXISTS `student_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `attendance_date` date NOT NULL,
  `attendance_type` tinyint unsigned NOT NULL,
  `remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_att_unique` (`tenant_id`,`student_id`,`class_id`,`attendance_date`),
  KEY `student_attendances_student_id_foreign` (`student_id`),
  KEY `student_attendances_class_id_foreign` (`class_id`),
  KEY `student_attendances_created_by_foreign` (`created_by`),
  KEY `student_att_class_date_idx` (`tenant_id`,`class_id`,`attendance_date`),
  KEY `student_att_type_date_idx` (`tenant_id`,`attendance_type`,`attendance_date`),
  KEY `student_attendances_tenant_id_index` (`tenant_id`),
  KEY `student_attendances_tenant_id_subject_id_index` (`tenant_id`,`subject_id`),
  CONSTRAINT `student_attendances_class_id_foreign` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_attendances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_attendances_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_attendances_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_attendances`
--

LOCK TABLES `student_attendances` WRITE;
/*!40000 ALTER TABLE `student_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_categories`
--

DROP TABLE IF EXISTS `student_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_categories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_categories_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_categories`
--

LOCK TABLES `student_categories` WRITE;
/*!40000 ALTER TABLE `student_categories` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_categories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_discounts`
--

DROP TABLE IF EXISTS `student_discounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_discounts` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(36) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `discount_registry_id` bigint unsigned NOT NULL,
  `assigned_by` bigint unsigned DEFAULT NULL,
  `assigned_at` datetime DEFAULT NULL,
  `revoked_at` datetime DEFAULT NULL,
  `revoked_by` bigint unsigned DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_discounts_discount_registry_id_foreign` (`discount_registry_id`),
  KEY `student_discounts_student_id_foreign` (`student_id`),
  KEY `student_discounts_tenant_id_student_id_index` (`tenant_id`,`student_id`),
  KEY `student_discounts_tenant_id_discount_registry_id_index` (`tenant_id`,`discount_registry_id`),
  CONSTRAINT `student_discounts_discount_registry_id_foreign` FOREIGN KEY (`discount_registry_id`) REFERENCES `discount_registry` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_discounts_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_discounts`
--

LOCK TABLES `student_discounts` WRITE;
/*!40000 ALTER TABLE `student_discounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_discounts` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_fees`
--

DROP TABLE IF EXISTS `student_fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_fees` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `class_id` bigint unsigned NOT NULL,
  `academic_session_id` bigint unsigned DEFAULT NULL,
  `fee_type_id` bigint unsigned NOT NULL,
  `fee_group_id` bigint unsigned DEFAULT NULL COMMENT 'Source fee group — used for mass-update propagation',
  `recurring_billing_schedule_id` bigint unsigned DEFAULT NULL,
  `source_type` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `billing_period` date DEFAULT NULL,
  `amount` decimal(12,2) NOT NULL,
  `discount_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `discount_value` decimal(10,2) NOT NULL DEFAULT '0.00',
  `late_fee_applied` decimal(8,2) NOT NULL DEFAULT '0.00',
  `discount_reason` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `final_amount` decimal(12,2) NOT NULL,
  `due_date` date DEFAULT NULL,
  `paid_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','partial','paid','overdue','void') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_date` date DEFAULT NULL,
  `invoice_sent_at` datetime DEFAULT NULL,
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `transaction_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `gateway_pidx` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Khalti pidx / eSewa ref_id',
  `gateway_provider` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'khalti | esewa | stripe',
  `gateway_paid_at` datetime DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `collected_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_fees_tenant_id_student_id_index` (`tenant_id`,`student_id`),
  KEY `student_fees_tenant_id_status_index` (`tenant_id`,`status`),
  KEY `student_fees_tenant_id_is_delete_index` (`tenant_id`,`is_delete`),
  KEY `student_fees_tenant_id_index` (`tenant_id`),
  KEY `sf_recurring_schedule_fk` (`recurring_billing_schedule_id`),
  KEY `student_fees_source_idx` (`tenant_id`,`source_type`,`source_id`),
  KEY `student_fees_billing_period_idx` (`tenant_id`,`billing_period`),
  KEY `sf_tenant_session_idx` (`tenant_id`,`academic_session_id`),
  KEY `sf_tenant_group_idx` (`tenant_id`,`fee_group_id`),
  CONSTRAINT `sf_recurring_schedule_fk` FOREIGN KEY (`recurring_billing_schedule_id`) REFERENCES `recurring_billing_schedules` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_fees`
--

LOCK TABLES `student_fees` WRITE;
/*!40000 ALTER TABLE `student_fees` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_fees` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_health_records`
--

DROP TABLE IF EXISTS `student_health_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_health_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `academic_session_id` bigint unsigned DEFAULT NULL,
  `blood_group` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `height` decimal(6,2) DEFAULT NULL,
  `weight` decimal(6,2) DEFAULT NULL,
  `bmi` decimal(5,2) DEFAULT NULL,
  `vision_left` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `vision_right` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hearing_left` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `hearing_right` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dental_status` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `allergies` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `chronic_conditions` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `physical_disability` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_name` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `emergency_contact_relation` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `examined_by` bigint unsigned DEFAULT NULL,
  `examined_date` date DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_health_records_tenant_id_student_id_unique` (`tenant_id`,`student_id`),
  KEY `student_health_records_student_id_foreign` (`student_id`),
  KEY `student_health_records_tenant_id_index` (`tenant_id`),
  CONSTRAINT `student_health_records_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_health_records_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_health_records`
--

LOCK TABLES `student_health_records` WRITE;
/*!40000 ALTER TABLE `student_health_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_health_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_import_logs`
--

DROP TABLE IF EXISTS `student_import_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_import_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `total` int unsigned NOT NULL DEFAULT '0',
  `done` int unsigned NOT NULL DEFAULT '0',
  `failed` int unsigned NOT NULL DEFAULT '0',
  `errors` json DEFAULT NULL,
  `job_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_import_logs_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_import_logs`
--

LOCK TABLES `student_import_logs` WRITE;
/*!40000 ALTER TABLE `student_import_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_import_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_parent`
--

DROP TABLE IF EXISTS `student_parent`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_parent` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `student_id` bigint unsigned NOT NULL,
  `parent_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_parent_student_id_parent_id_unique` (`student_id`,`parent_id`),
  KEY `student_parent_parent_id_foreign` (`parent_id`),
  CONSTRAINT `student_parent_parent_id_foreign` FOREIGN KEY (`parent_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_parent_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_parent`
--

LOCK TABLES `student_parent` WRITE;
/*!40000 ALTER TABLE `student_parent` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_parent` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_previous_schools`
--

DROP TABLE IF EXISTS `student_previous_schools`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_previous_schools` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `school_name` varchar(200) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. Primary, Secondary, +2',
  `board` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'e.g. CBSE, NEB, Cambridge',
  `school_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'government|private|semi_private',
  `symbol_number` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `pass_year` year DEFAULT NULL,
  `percentage` decimal(5,2) DEFAULT NULL,
  `sort_order` smallint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `sps_tenant_student_idx` (`tenant_id`,`student_id`),
  KEY `student_previous_schools_student_id_foreign` (`student_id`),
  KEY `student_previous_schools_tenant_id_index` (`tenant_id`),
  CONSTRAINT `student_previous_schools_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `student_previous_schools_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_previous_schools`
--

LOCK TABLES `student_previous_schools` WRITE;
/*!40000 ALTER TABLE `student_previous_schools` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_previous_schools` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_promotions`
--

DROP TABLE IF EXISTS `student_promotions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_promotions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `from_session_id` bigint unsigned NOT NULL,
  `to_session_id` bigint unsigned NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `new_student_id` bigint unsigned DEFAULT NULL,
  `from_class_id` bigint unsigned NOT NULL,
  `to_class_id` bigint unsigned DEFAULT NULL,
  `from_section_id` bigint unsigned DEFAULT NULL,
  `to_section_id` bigint unsigned DEFAULT NULL,
  `result` enum('promoted','failed','graduated') COLLATE utf8mb4_unicode_ci NOT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `is_confirmed` tinyint NOT NULL DEFAULT '0',
  `promoted_by` bigint unsigned NOT NULL,
  `confirmed_by` bigint unsigned DEFAULT NULL,
  `confirmed_at` datetime DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sp_tenant_student_session_unique` (`tenant_id`,`student_id`,`from_session_id`,`to_session_id`),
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
-- Table structure for table `student_question_histories`
--

DROP TABLE IF EXISTS `student_question_histories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_question_histories` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `student_id` bigint unsigned NOT NULL,
  `question_id` bigint unsigned NOT NULL,
  `attempt_id` bigint unsigned DEFAULT NULL,
  `is_correct` tinyint(1) NOT NULL DEFAULT '0',
  `attempted_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `student_question_histories_question_id_foreign` (`question_id`),
  KEY `student_question_histories_attempt_id_foreign` (`attempt_id`),
  KEY `student_question_history_recent_idx` (`student_id`,`question_id`,`attempted_at`),
  KEY `student_question_histories_tenant_id_index` (`tenant_id`),
  KEY `student_question_histories_student_id_index` (`student_id`),
  KEY `student_question_histories_attempted_at_index` (`attempted_at`),
  CONSTRAINT `student_question_histories_attempt_id_foreign` FOREIGN KEY (`attempt_id`) REFERENCES `quiz_attempts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `student_question_histories_question_id_foreign` FOREIGN KEY (`question_id`) REFERENCES `quiz_questions` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_question_histories`
--

LOCK TABLES `student_question_histories` WRITE;
/*!40000 ALTER TABLE `student_question_histories` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_question_histories` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `student_quiz_profiles`
--

DROP TABLE IF EXISTS `student_quiz_profiles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `student_quiz_profiles` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `student_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned DEFAULT NULL,
  `skill_rating` int unsigned NOT NULL DEFAULT '1200',
  `practice_streak` int unsigned NOT NULL DEFAULT '0',
  `last_practice_at` timestamp NULL DEFAULT NULL,
  `weak_topics_json` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `student_quiz_profile_unique` (`tenant_id`,`student_id`,`subject_id`),
  KEY `student_quiz_profiles_tenant_id_index` (`tenant_id`),
  KEY `student_quiz_profiles_student_id_index` (`student_id`),
  KEY `student_quiz_profiles_subject_id_index` (`subject_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `student_quiz_profiles`
--

LOCK TABLES `student_quiz_profiles` WRITE;
/*!40000 ALTER TABLE `student_quiz_profiles` DISABLE KEYS */;
/*!40000 ALTER TABLE `student_quiz_profiles` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subject_enrollments`
--

DROP TABLE IF EXISTS `subject_enrollments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subject_enrollments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `level_enrollment_id` bigint unsigned NOT NULL,
  `subject_id` bigint unsigned NOT NULL,
  `enrollment_type` enum('regular','back','repeat') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'regular',
  `status` enum('enrolled','passed','failed','absent') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'enrolled',
  `grade_point` decimal(3,2) DEFAULT NULL,
  `obtained_marks` decimal(6,2) DEFAULT NULL,
  `grade` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `subject_enrollments_level_enrollment_id_foreign` (`level_enrollment_id`),
  KEY `subject_enrollments_subject_id_foreign` (`subject_id`),
  KEY `subject_enrollments_tenant_id_level_enrollment_id_index` (`tenant_id`,`level_enrollment_id`),
  KEY `subject_enrollments_tenant_id_subject_id_index` (`tenant_id`,`subject_id`),
  KEY `subject_enrollments_tenant_id_index` (`tenant_id`),
  CONSTRAINT `subject_enrollments_level_enrollment_id_foreign` FOREIGN KEY (`level_enrollment_id`) REFERENCES `level_enrollments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subject_enrollments_subject_id_foreign` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subject_enrollments`
--

LOCK TABLES `subject_enrollments` WRITE;
/*!40000 ALTER TABLE `subject_enrollments` DISABLE KEYS */;
/*!40000 ALTER TABLE `subject_enrollments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subjects`
--

DROP TABLE IF EXISTS `subjects`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subjects` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `program_id` bigint unsigned DEFAULT NULL,
  `program_level_id` bigint unsigned DEFAULT NULL,
  `subject_type` enum('core','elective','optional') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'core',
  `name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `code` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `type` tinyint NOT NULL DEFAULT '0',
  `preferred_classroom_id` bigint unsigned DEFAULT NULL,
  `weekly_periods` smallint unsigned DEFAULT NULL,
  `credit_hour` decimal(5,2) NOT NULL DEFAULT '4.00',
  `theory_full_marks` smallint unsigned NOT NULL DEFAULT '75',
  `theory_pass_marks` decimal(6,2) NOT NULL DEFAULT '26.25',
  `practical_full_marks` smallint unsigned NOT NULL DEFAULT '25',
  `practical_pass_marks` decimal(6,2) NOT NULL DEFAULT '10.00',
  `theory_credit_hour` decimal(5,2) NOT NULL DEFAULT '0.00',
  `practical_credit_hour` decimal(5,2) NOT NULL DEFAULT '0.00',
  `calculate_marks` tinyint(1) NOT NULL DEFAULT '1',
  `status` tinyint NOT NULL DEFAULT '0',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `subjects_tenant_id_name_unique` (`tenant_id`,`name`),
  UNIQUE KEY `subjects_tenant_id_code_unique` (`tenant_id`,`code`),
  KEY `subjects_created_by_foreign` (`created_by`),
  KEY `subjects_tenant_id_status_is_delete_index` (`tenant_id`,`status`,`is_delete`),
  KEY `subjects_preferred_classroom_id_foreign` (`preferred_classroom_id`),
  KEY `subjects_program_id_foreign` (`program_id`),
  KEY `subjects_program_level_id_foreign` (`program_level_id`),
  CONSTRAINT `subjects_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subjects_preferred_classroom_id_foreign` FOREIGN KEY (`preferred_classroom_id`) REFERENCES `classrooms` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subjects_program_id_foreign` FOREIGN KEY (`program_id`) REFERENCES `programs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subjects_program_level_id_foreign` FOREIGN KEY (`program_level_id`) REFERENCES `program_levels` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subjects_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subjects`
--

LOCK TABLES `subjects` WRITE;
/*!40000 ALTER TABLE `subjects` DISABLE KEYS */;
/*!40000 ALTER TABLE `subjects` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `subscription_transactions`
--

DROP TABLE IF EXISTS `subscription_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `subscription_transactions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `reference_no` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan_id` bigint unsigned NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','approved','rejected') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_status` enum('paid','unpaid','offline') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `approved_at` timestamp NULL DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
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
-- Table structure for table `substitute_assignments`
--

DROP TABLE IF EXISTS `substitute_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `substitute_assignments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_subject_timetable_id` bigint unsigned NOT NULL,
  `absent_teacher_id` bigint unsigned DEFAULT NULL,
  `substitute_teacher_id` bigint unsigned NOT NULL,
  `assignment_date` date NOT NULL,
  `status` enum('scheduled','completed','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'scheduled',
  `pay_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `approved_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `substitute_assignments_class_subject_timetable_id_foreign` (`class_subject_timetable_id`),
  KEY `substitute_assignments_absent_teacher_id_foreign` (`absent_teacher_id`),
  KEY `substitute_assignments_substitute_teacher_id_foreign` (`substitute_teacher_id`),
  KEY `substitute_assignments_tenant_id_assignment_date_status_index` (`tenant_id`,`assignment_date`,`status`),
  KEY `substitute_assignments_tenant_id_substitute_teacher_id_index` (`tenant_id`,`substitute_teacher_id`),
  KEY `substitute_assignments_tenant_id_index` (`tenant_id`),
  KEY `substitute_assignments_approved_by_foreign` (`approved_by`),
  CONSTRAINT `substitute_assignments_absent_teacher_id_foreign` FOREIGN KEY (`absent_teacher_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `substitute_assignments_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `substitute_assignments_class_subject_timetable_id_foreign` FOREIGN KEY (`class_subject_timetable_id`) REFERENCES `class_subject_timetables` (`id`) ON DELETE CASCADE,
  CONSTRAINT `substitute_assignments_substitute_teacher_id_foreign` FOREIGN KEY (`substitute_teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `substitute_assignments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `substitute_assignments`
--

LOCK TABLES `substitute_assignments` WRITE;
/*!40000 ALTER TABLE `substitute_assignments` DISABLE KEYS */;
/*!40000 ALTER TABLE `substitute_assignments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `system_settings`
--

DROP TABLE IF EXISTS `system_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `system_settings` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `key` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `value` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `system_settings_key_unique` (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `system_settings`
--

LOCK TABLES `system_settings` WRITE;
/*!40000 ALTER TABLE `system_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `system_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tags`
--

DROP TABLE IF EXISTS `tags`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tags` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `teacher_attendances`
--

DROP TABLE IF EXISTS `teacher_attendances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_attendances` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `attendance_date` date NOT NULL,
  `attendance_type` tinyint unsigned NOT NULL,
  `remarks` varchar(500) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_by` bigint unsigned DEFAULT NULL,
  `updated_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `employee_att_unique` (`tenant_id`,`teacher_id`,`attendance_date`),
  KEY `teacher_attendances_teacher_id_foreign` (`teacher_id`),
  KEY `teacher_attendances_created_by_foreign` (`created_by`),
  KEY `employee_att_date_idx` (`tenant_id`,`attendance_date`),
  KEY `employee_att_type_date_idx` (`tenant_id`,`attendance_type`,`attendance_date`),
  KEY `teacher_attendances_tenant_id_index` (`tenant_id`),
  CONSTRAINT `teacher_attendances_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `teacher_attendances_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_attendances_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_attendances`
--

LOCK TABLES `teacher_attendances` WRITE;
/*!40000 ALTER TABLE `teacher_attendances` DISABLE KEYS */;
/*!40000 ALTER TABLE `teacher_attendances` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `teacher_websites`
--

DROP TABLE IF EXISTS `teacher_websites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_websites` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `designation` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `department` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bio` text COLLATE utf8mb4_unicode_ci,
  `photo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facebook` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `twitter` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int NOT NULL DEFAULT '0',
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
-- Table structure for table `teacher_workload_adjustments`
--

DROP TABLE IF EXISTS `teacher_workload_adjustments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `teacher_workload_adjustments` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `teacher_id` bigint unsigned NOT NULL,
  `type` enum('regular','substitute_extra','leave_deduction','manual_adjustment') COLLATE utf8mb4_unicode_ci NOT NULL,
  `work_date` date NOT NULL,
  `periods` decimal(8,2) NOT NULL DEFAULT '0.00',
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `source_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `source_id` bigint unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `teacher_workload_adjustments_source_type_source_id_index` (`source_type`,`source_id`),
  KEY `teacher_workload_adjustments_teacher_id_foreign` (`teacher_id`),
  KEY `teacher_workload_date_idx` (`tenant_id`,`teacher_id`,`work_date`),
  KEY `teacher_workload_adjustments_tenant_id_index` (`tenant_id`),
  CONSTRAINT `teacher_workload_adjustments_teacher_id_foreign` FOREIGN KEY (`teacher_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `teacher_workload_adjustments_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `teacher_workload_adjustments`
--

LOCK TABLES `teacher_workload_adjustments` WRITE;
/*!40000 ALTER TABLE `teacher_workload_adjustments` DISABLE KEYS */;
/*!40000 ALTER TABLE `teacher_workload_adjustments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenant_addons`
--

DROP TABLE IF EXISTS `tenant_addons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenant_addons` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `addon_slug` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price_paid` int unsigned NOT NULL,
  `currency` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'NPR',
  `starts_at` datetime NOT NULL,
  `expires_at` datetime DEFAULT NULL,
  `status` enum('active','expired','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `payment_method` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payment_reference` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `granted_by` bigint unsigned DEFAULT NULL,
  `note` text COLLATE utf8mb4_unicode_ci,
  `settings` json DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `tenant_addons_tenant_id_addon_slug_index` (`tenant_id`,`addon_slug`),
  KEY `tenant_addons_tenant_id_status_expires_at_index` (`tenant_id`,`status`,`expires_at`),
  KEY `tenant_addons_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenant_addons`
--

LOCK TABLES `tenant_addons` WRITE;
/*!40000 ALTER TABLE `tenant_addons` DISABLE KEYS */;
/*!40000 ALTER TABLE `tenant_addons` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tenant_features`
--

DROP TABLE IF EXISTS `tenant_features`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tenant_features` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `feature` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `granted_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `expires_at` timestamp NULL DEFAULT NULL,
  `granted_by` bigint unsigned DEFAULT NULL,
  `note` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `branch_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `mobile_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `currency` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT 'USD',
  `currency_symbol` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT '$',
  `city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `state` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` text COLLATE utf8mb4_unicode_ci,
  `system_logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `text_logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `printing_logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `report_card_logo` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subscription_start` date DEFAULT NULL,
  `subscription_expiry` date DEFAULT NULL,
  `payment_status` enum('paid','unpaid','offline') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'unpaid',
  `website_template` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `subdomain` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `plan` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'trial',
  `status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'active',
  `data` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tenants_email_unique` (`email`),
  UNIQUE KEY `tenants_subdomain_unique` (`subdomain`),
  CONSTRAINT `tenants_chk_1` CHECK (json_valid(`data`))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tenants`
--

LOCK TABLES `tenants` WRITE;
/*!40000 ALTER TABLE `tenants` DISABLE KEYS */;
INSERT INTO `tenants` VALUES ('73d81be1-c9e5-4976-bb3a-cdc8f945960b','example',NULL,'example@gmail.com',NULL,'USD','$',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'unpaid','template_1','exoamle','trial','suspended','{\"created_at\":\"2026-04-14 08:45:44\",\"updated_at\":\"2026-04-14 08:45:44\"}','2026-04-14 03:00:44','2026-04-18 10:46:00'),('af2d6564-1bc1-455c-9421-0a25d41311db','SSS',NULL,'admin1@gmail.com',NULL,'USD','$',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'unpaid','template_1','sss','trial','active','[]','2026-04-14 02:54:13','2026-04-14 02:54:13'),('d2689d50-2bf8-4050-97bb-0d46f757699c','Madane Danda',NULL,'adhikari@gmail.com',NULL,'USD','$',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'unpaid','template_1','madane','pro','active','{\"created_at\":\"2026-04-13 06:29:58\",\"updated_at\":\"2026-04-13 06:29:58\"}','2026-04-13 00:44:58','2026-04-16 09:16:30');
/*!40000 ALTER TABLE `tenants` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `testimonials`
--

DROP TABLE IF EXISTS `testimonials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `testimonials` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `surname` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `author_title` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `rating` tinyint NOT NULL DEFAULT '5',
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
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
-- Table structure for table `time_slots`
--

DROP TABLE IF EXISTS `time_slots`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `time_slots` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(80) COLLATE utf8mb4_unicode_ci NOT NULL,
  `day_type` enum('normal','friday','exam') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `is_break` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `time_slots_tenant_id_is_active_sort_order_index` (`tenant_id`,`is_active`,`sort_order`),
  KEY `time_slots_tenant_id_index` (`tenant_id`),
  KEY `time_slots_day_type_idx` (`tenant_id`,`day_type`,`is_active`),
  CONSTRAINT `time_slots_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `time_slots`
--

LOCK TABLES `time_slots` WRITE;
/*!40000 ALTER TABLE `time_slots` DISABLE KEYS */;
/*!40000 ALTER TABLE `time_slots` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `timetable_changes`
--

DROP TABLE IF EXISTS `timetable_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable_changes` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `class_subject_timetable_id` bigint unsigned DEFAULT NULL,
  `change_type` enum('temporary','exchange','permanent','substitute') COLLATE utf8mb4_unicode_ci NOT NULL,
  `starts_on` date NOT NULL,
  `ends_on` date DEFAULT NULL,
  `old_value` json DEFAULT NULL,
  `new_value` json DEFAULT NULL,
  `status` enum('pending','approved','rejected','applied','cancelled') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'applied',
  `requested_by` bigint unsigned DEFAULT NULL,
  `approved_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetable_changes_class_subject_timetable_id_foreign` (`class_subject_timetable_id`),
  KEY `timetable_changes_requested_by_foreign` (`requested_by`),
  KEY `timetable_changes_approved_by_foreign` (`approved_by`),
  KEY `timetable_changes_tenant_id_change_type_status_index` (`tenant_id`,`change_type`,`status`),
  KEY `timetable_changes_tenant_id_index` (`tenant_id`),
  CONSTRAINT `timetable_changes_approved_by_foreign` FOREIGN KEY (`approved_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetable_changes_class_subject_timetable_id_foreign` FOREIGN KEY (`class_subject_timetable_id`) REFERENCES `class_subject_timetables` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetable_changes_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetable_changes_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `timetable_changes`
--

LOCK TABLES `timetable_changes` WRITE;
/*!40000 ALTER TABLE `timetable_changes` DISABLE KEYS */;
/*!40000 ALTER TABLE `timetable_changes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `timetable_combined_sections`
--

DROP TABLE IF EXISTS `timetable_combined_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable_combined_sections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `timetable_id` bigint unsigned NOT NULL,
  `he_section_id` bigint unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `timetable_combined_sections_timetable_id_he_section_id_unique` (`timetable_id`,`he_section_id`),
  KEY `timetable_combined_sections_tenant_id_index` (`tenant_id`),
  CONSTRAINT `timetable_combined_sections_timetable_id_foreign` FOREIGN KEY (`timetable_id`) REFERENCES `class_subject_timetables` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `timetable_combined_sections`
--

LOCK TABLES `timetable_combined_sections` WRITE;
/*!40000 ALTER TABLE `timetable_combined_sections` DISABLE KEYS */;
/*!40000 ALTER TABLE `timetable_combined_sections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `timetable_patterns`
--

DROP TABLE IF EXISTS `timetable_patterns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `timetable_patterns` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `day_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'normal',
  `description` text COLLATE utf8mb4_unicode_ci,
  `slots` json NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `timetable_patterns_created_by_foreign` (`created_by`),
  KEY `timetable_patterns_tenant_id_index` (`tenant_id`),
  CONSTRAINT `timetable_patterns_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `timetable_patterns_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `timetable_patterns`
--

LOCK TABLES `timetable_patterns` WRITE;
/*!40000 ALTER TABLE `timetable_patterns` DISABLE KEYS */;
/*!40000 ALTER TABLE `timetable_patterns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `transport_fee_collections`
--

DROP TABLE IF EXISTS `transport_fee_collections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `transport_fee_collections` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `student_id` bigint unsigned NOT NULL,
  `bus_id` bigint unsigned NOT NULL,
  `bus_route_id` bigint unsigned NOT NULL,
  `bus_allotment_id` bigint unsigned DEFAULT NULL,
  `student_fee_id` bigint unsigned DEFAULT NULL,
  `recurring_billing_schedule_id` bigint unsigned DEFAULT NULL,
  `billing_month` date NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `paid_amount` decimal(10,2) NOT NULL DEFAULT '0.00',
  `status` enum('pending','partial','paid','waived') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `payment_date` date DEFAULT NULL,
  `payment_method` enum('cash','bank','cheque','online') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `receipt_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `collected_by` bigint unsigned DEFAULT NULL,
  `remarks` text COLLATE utf8mb4_unicode_ci,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transport_fee_student_month_route_unique` (`tenant_id`,`student_id`,`billing_month`,`bus_route_id`),
  KEY `transport_fee_collections_student_id_foreign` (`student_id`),
  KEY `transport_fee_collections_bus_id_foreign` (`bus_id`),
  KEY `transport_fee_collections_bus_route_id_foreign` (`bus_route_id`),
  KEY `transport_fee_collections_bus_allotment_id_foreign` (`bus_allotment_id`),
  KEY `transport_fee_collections_collected_by_foreign` (`collected_by`),
  KEY `transport_fee_collections_tenant_id_billing_month_status_index` (`tenant_id`,`billing_month`,`status`),
  KEY `transport_fee_collections_tenant_id_bus_id_billing_month_index` (`tenant_id`,`bus_id`,`billing_month`),
  KEY `transport_fee_collections_tenant_id_index` (`tenant_id`),
  KEY `transport_fee_collections_student_fee_id_foreign` (`student_fee_id`),
  KEY `tfc_recurring_schedule_fk` (`recurring_billing_schedule_id`),
  CONSTRAINT `tfc_recurring_schedule_fk` FOREIGN KEY (`recurring_billing_schedule_id`) REFERENCES `recurring_billing_schedules` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_fee_collections_bus_allotment_id_foreign` FOREIGN KEY (`bus_allotment_id`) REFERENCES `bus_allotments` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_fee_collections_bus_id_foreign` FOREIGN KEY (`bus_id`) REFERENCES `buses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transport_fee_collections_bus_route_id_foreign` FOREIGN KEY (`bus_route_id`) REFERENCES `bus_routes` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transport_fee_collections_collected_by_foreign` FOREIGN KEY (`collected_by`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_fee_collections_student_fee_id_foreign` FOREIGN KEY (`student_fee_id`) REFERENCES `student_fees` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transport_fee_collections_student_id_foreign` FOREIGN KEY (`student_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `transport_fee_collections_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transport_fee_collections`
--

LOCK TABLES `transport_fee_collections` WRITE;
/*!40000 ALTER TABLE `transport_fee_collections` DISABLE KEYS */;
/*!40000 ALTER TABLE `transport_fee_collections` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_login_logs`
--

DROP TABLE IF EXISTS `user_login_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_login_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_id` bigint unsigned DEFAULT NULL,
  `user_type` tinyint unsigned DEFAULT NULL,
  `role_label` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `browser` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `platform` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci,
  `login_at` timestamp NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `login_logs_tenant_role_date_idx` (`tenant_id`,`user_type`,`login_at`),
  KEY `user_login_logs_tenant_id_index` (`tenant_id`),
  KEY `user_login_logs_user_id_index` (`user_id`),
  KEY `user_login_logs_user_type_index` (`user_type`),
  KEY `user_login_logs_login_at_index` (`login_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_login_logs`
--

LOCK TABLES `user_login_logs` WRITE;
/*!40000 ALTER TABLE `user_login_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_login_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_type` int NOT NULL DEFAULT '0',
  `staff_role` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL COMMENT 'Employee sub-role: principal, vice_principal, teacher, librarian, accountant, receptionist, cooking_staff, other_staff',
  `access_role_id` bigint unsigned DEFAULT NULL,
  `permissions` json DEFAULT NULL,
  `fcm_token` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notifications_last_read_at` datetime DEFAULT NULL COMMENT 'Last time the user opened the notifications screen (mobile badge reset).',
  `last_api_login_at` datetime DEFAULT NULL,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `avatar` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `middle_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `admission_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `roll_number` int DEFAULT NULL,
  `class_id` bigint unsigned DEFAULT NULL,
  `section_id` bigint unsigned DEFAULT NULL,
  `session_id` bigint unsigned DEFAULT NULL,
  `promotion_status` enum('pending','promoted','failed','graduated') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `gender` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `date_of_joining` date DEFAULT NULL,
  `admission_date` date DEFAULT NULL,
  `mobile_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `blood_group` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `height` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `weight` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `religion` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `occupation` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `marital_status` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `permanent_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `qualification` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `work_experience` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `profile_pic` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` tinyint DEFAULT '1',
  `transport_mode` enum('bus','walking','dropped_by_parent','personal_vehicle','other') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `accommodation_type` enum('hostel','day_scholar','boarding','other') COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `coaching_center` enum('none','school_coaching','external') COLLATE utf8mb4_unicode_ci DEFAULT 'none' COMMENT 'Student coaching: none | school_coaching | external',
  `canteen_enrolled` tinyint(1) DEFAULT '0' COMMENT 'Whether student is enrolled in school canteen',
  `remarks` text COLLATE utf8mb4_unicode_ci COMMENT 'Admin notes / remarks about this student or employee',
  `is_delete` tinyint NOT NULL DEFAULT '0',
  `import_batch_id` bigint unsigned DEFAULT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `department_id` bigint unsigned DEFAULT NULL,
  `designation_id` bigint unsigned DEFAULT NULL,
  `total_experience` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `username` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facebook` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `twitter` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `linkedin` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `holder_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_branch` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `bank_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `ifsc_code` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `account_no` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `skip_bank_details` tinyint(1) NOT NULL DEFAULT '0',
  `category_id` bigint unsigned DEFAULT NULL,
  `joining_date` datetime DEFAULT NULL,
  `perm_province` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perm_district` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perm_municipality` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `perm_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temp_province` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temp_district` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temp_municipality` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `temp_address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_tenant_id_email_unique` (`tenant_id`,`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  KEY `users_tenant_id_index` (`tenant_id`),
  KEY `users_session_id_foreign` (`session_id`),
  KEY `users_import_batch_id_index` (`import_batch_id`),
  CONSTRAINT `users_session_id_foreign` FOREIGN KEY (`session_id`) REFERENCES `academic_sessions` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (5,1,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Sachin Adhikari','adhikari@gmail.com',NULL,'$2y$12$OL72HYOA9/9GMSMgeIOeJuCLoHwXr4Ze/o4QMCnW0oj2dhIL1.hMC',NULL,NULL,'2026-04-13 00:44:58','2026-04-13 00:44:58',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(6,1,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Sachin Adhikari','Admin@gmail.com',NULL,'$2y$12$fL2rP3dZKEeYj8KpUlz/E.ERAoft6yUUkFHV39yRwQA/K6S9u7iVe',NULL,NULL,'2026-04-13 02:43:37','2026-04-14 02:51:54',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'tenant/d2689d50-2bf8-4050-97bb-0d46f757699c/profile/sachin-adhikari-1776155814.jpeg',1,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(13,1,NULL,NULL,NULL,NULL,NULL,NULL,'af2d6564-1bc1-455c-9421-0a25d41311db','Aditya Achayrya','admin1@gmail.com',NULL,'$2y$12$oeGCrGuJ5K4wth5jYSZReu4D1JynRFUUoEULmv41dpDFUAhXCANNK',NULL,NULL,'2026-04-14 02:54:13','2026-04-14 02:54:13',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(14,1,NULL,NULL,NULL,NULL,NULL,NULL,'73d81be1-c9e5-4976-bb3a-cdc8f945960b','example','example@gmail.com',NULL,'$2y$12$7xXutc7b9uft81i3wxAXA.R7chxHZL1EfHAT/xxZjd2NV0nWNd32O',NULL,NULL,'2026-04-14 03:00:45','2026-04-14 03:00:45',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(26,2,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Anil','librarian@gmail.com',NULL,'$2y$12$qSM8Z.SmplZX6P.kW4ouReB2LnpE4SNdv6y1arcoaI2jVMf6aw3TS',NULL,NULL,'2026-04-16 01:01:37','2026-04-16 01:02:43','thapa','Magar',NULL,NULL,NULL,NULL,NULL,'pending','Male','2026-04-14','2026-04-16',NULL,'2332323223',NULL,NULL,NULL,NULL,NULL,'1','','','','',NULL,0,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(27,2,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Kafle','accountant@gmail.com',NULL,'$2y$12$JYgfC3Dv7muvYCp.piyWXeqj8ojY7R/ejx.lcaibh1e9CpMGS.1Yi',NULL,NULL,'2026-04-16 01:04:25','2026-04-16 01:04:25','','Deepen',NULL,NULL,NULL,NULL,NULL,'pending','Male','2026-04-14','2026-04-16',NULL,'2342323423',NULL,NULL,NULL,NULL,NULL,'1','','','','',NULL,0,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(28,2,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Sachin','teacher@gmail.com',NULL,'$2y$12$Vjy8AiXF8AEoZfVEen1RJOIOzKTOjImgp05MJcsJxUTpxUyfS0a8q',NULL,NULL,'2026-04-16 01:07:43','2026-04-16 01:08:32','','Adhikari',NULL,NULL,NULL,NULL,NULL,'pending','Male','2026-04-14','2026-04-16',NULL,'233232323',NULL,NULL,NULL,NULL,NULL,'0','','','','','tenant/d2689d50-2bf8-4050-97bb-0d46f757699c/profile/sachin-adhikari-1776322412.jpg',0,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(29,2,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Nina','adhikari122@gmail.com',NULL,'$2y$12$eqJLuMkklARufEeNSM/e3e0LgyqrLVTLKfCHOv2TkyL9VKK2MHHpu',NULL,NULL,'2026-04-16 01:09:09','2026-04-16 01:09:12','Jordan Spencer','Parrish',NULL,NULL,NULL,NULL,NULL,'pending','Other','2026-04-15','2026-04-16',NULL,'5282122',NULL,NULL,NULL,NULL,NULL,'0','Magna et fugiat nih','Quam mollit porro et','Quia esse est ipsa','Voluptas consectetur',NULL,0,NULL,NULL,'none',0,NULL,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(30,2,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Damon','adhikari1@gmail.com',NULL,'$2y$12$krnpyIzTAOjeP7wVOkwt/unUqeeYczmUEk3mwMUHnHM1SFY.uSdiS',NULL,NULL,'2026-04-16 01:09:50','2026-04-16 01:12:06','Meghan Sandoval','Madden',NULL,NULL,NULL,NULL,NULL,'pending','Other','2026-04-14','2026-04-16',NULL,'40912212',NULL,NULL,NULL,NULL,NULL,'0','Enim rerum expedita','Ut ut velit recusand','Non dolor corporis e','Architecto in quo bl',NULL,0,NULL,NULL,'none',0,NULL,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(31,4,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Bimala','parent@gmail.com',NULL,'$2y$12$yuDii4gbK3iITIW22tgxtumjPDt/AxMFNvYAUUaJl5mlLGquWxjqG',NULL,NULL,'2026-04-16 01:15:28','2026-04-16 01:15:28','','Adhikari',NULL,NULL,NULL,NULL,NULL,'pending','Female',NULL,NULL,NULL,'2121222122','A-',NULL,NULL,NULL,'',NULL,'',NULL,NULL,NULL,NULL,1,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(32,4,NULL,NULL,NULL,NULL,NULL,NULL,'d2689d50-2bf8-4050-97bb-0d46f757699c','Noelle','parent1@gmail.com',NULL,'$2y$12$GUkDNcryk81YP7wsk7s8VuSSZPF.UgLOlB3P5kpWoSkZnVthAK36C',NULL,NULL,'2026-04-16 01:15:42','2026-04-16 01:15:52','Josephine Guerrero','Burch',NULL,NULL,NULL,NULL,NULL,'pending','Female',NULL,NULL,NULL,'48723232332','A+',NULL,NULL,NULL,'Sit sint voluptas c',NULL,'Sit esse et vel in a',NULL,NULL,NULL,NULL,0,NULL,NULL,'none',0,NULL,1,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(33,1,NULL,NULL,NULL,NULL,NULL,NULL,'af2d6564-1bc1-455c-9421-0a25d41311db','Sachin','admin@yoursaas.com',NULL,'$2y$12$fTodHSEujs5grnrDJOAl0uyeiH806rzKwmjAYn7RM45PuJm/BiXAi',NULL,NULL,'2026-04-17 04:59:39','2026-04-17 04:59:39',NULL,NULL,NULL,NULL,NULL,NULL,NULL,'pending',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,1,NULL,NULL,'none',0,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,0,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `vaccination_records`
--

DROP TABLE IF EXISTS `vaccination_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `vaccination_records` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `person_id` bigint unsigned NOT NULL,
  `person_type` enum('student','staff') COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'student',
  `vaccine_name` varchar(150) COLLATE utf8mb4_unicode_ci NOT NULL,
  `dose_number` tinyint unsigned NOT NULL DEFAULT '1',
  `dose_label` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `administered_date` date DEFAULT NULL,
  `administered_by` varchar(150) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `batch_no` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `next_due_date` date DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `created_by` bigint unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `vaccination_records_person_id_foreign` (`person_id`),
  KEY `vaccination_records_tenant_id_person_id_index` (`tenant_id`,`person_id`),
  KEY `vaccination_records_tenant_id_status_next_due_date_index` (`tenant_id`,`status`,`next_due_date`),
  KEY `vaccination_records_tenant_id_index` (`tenant_id`),
  CONSTRAINT `vaccination_records_person_id_foreign` FOREIGN KEY (`person_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `vaccination_records_tenant_id_foreign` FOREIGN KEY (`tenant_id`) REFERENCES `tenants` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vaccination_records`
--

LOCK TABLES `vaccination_records` WRITE;
/*!40000 ALTER TABLE `vaccination_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `vaccination_records` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `weeks`
--

DROP TABLE IF EXISTS `weeks`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `weeks` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `fullcalender_day` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` tinyint unsigned NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `weeks_name_unique` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `weeks`
--

LOCK TABLES `weeks` WRITE;
/*!40000 ALTER TABLE `weeks` DISABLE KEYS */;
INSERT INTO `weeks` VALUES (1,'Sunday','sunday',1,NULL,NULL),(2,'Monday','monday',2,NULL,NULL),(3,'Tuesday','tuesday',3,NULL,NULL),(4,'Wednesday','wednesday',4,NULL,NULL),(5,'Thursday','thursday',5,NULL,NULL),(6,'Friday','friday',6,NULL,NULL),(7,'Saturday','saturday',7,NULL,NULL);
/*!40000 ALTER TABLE `weeks` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `whatsapp_sessions`
--

DROP TABLE IF EXISTS `whatsapp_sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `whatsapp_sessions` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `tenant_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `parent_id` bigint unsigned DEFAULT NULL,
  `history` json DEFAULT NULL,
  `last_message_at` datetime DEFAULT NULL,
  `bot_paused_until` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `whatsapp_sessions_tenant_id_phone_number_index` (`tenant_id`,`phone_number`),
  KEY `whatsapp_sessions_tenant_id_index` (`tenant_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `whatsapp_sessions`
--

LOCK TABLES `whatsapp_sessions` WRITE;
/*!40000 ALTER TABLE `whatsapp_sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `whatsapp_sessions` ENABLE KEYS */;
UNLOCK TABLES;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-06-10 17:16:24
