-- MariaDB dump 10.18  Distrib 10.4.17-MariaDB, for Win64 (AMD64)
--
-- Host: 127.0.0.1    Database: ev_yemen
-- ------------------------------------------------------
-- Server version	10.4.17-MariaDB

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
-- Table structure for table `admin_activity_notification_states`
--

DROP TABLE IF EXISTS `admin_activity_notification_states`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admin_activity_notification_states` (
  `admin_id` bigint(20) unsigned NOT NULL,
  `last_verification_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `last_rating_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `last_notification_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`admin_id`),
  CONSTRAINT `admin_activity_notification_states_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admin_activity_notification_states`
--

LOCK TABLES `admin_activity_notification_states` WRITE;
/*!40000 ALTER TABLE `admin_activity_notification_states` DISABLE KEYS */;
INSERT INTO `admin_activity_notification_states` VALUES (1,248,15,441);
/*!40000 ALTER TABLE `admin_activity_notification_states` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `admins`
--

DROP TABLE IF EXISTS `admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `admins` (
  `admin_id` bigint(20) unsigned NOT NULL,
  `permission_level` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`admin_id`),
  CONSTRAINT `admins_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `admins`
--

LOCK TABLES `admins` WRITE;
/*!40000 ALTER TABLE `admins` DISABLE KEYS */;
INSERT INTO `admins` VALUES (1,'Full Access');
/*!40000 ALTER TABLE `admins` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `booking_payment_otps`
--

DROP TABLE IF EXISTS `booking_payment_otps`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `booking_payment_otps` (
  `verification_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` bigint(20) unsigned NOT NULL,
  `otp_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `attempts` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `resend_count` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `last_sent_at` datetime NOT NULL,
  `verified_at` datetime DEFAULT NULL,
  `failed_at` datetime DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`verification_id`),
  UNIQUE KEY `booking_payment_otps_payment_id_unique` (`payment_id`),
  KEY `booking_payment_otps_expires_at_failed_at_index` (`expires_at`,`failed_at`),
  CONSTRAINT `booking_payment_otps_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `booking_payment_otps`
--

LOCK TABLES `booking_payment_otps` WRITE;
/*!40000 ALTER TABLE `booking_payment_otps` DISABLE KEYS */;
INSERT INTO `booking_payment_otps` VALUES (1,1,'$2y$12$b9tX/dXZyQ53v4720ywZ0eBbRxzivJnMcBoPLahsxNVcwNQYP2.sm','2026-12-17 06:50:51',0,1,'2026-12-17 06:45:51',NULL,'2026-12-17 06:46:12','2026-12-17 03:44:50','2026-12-17 03:46:12'),(2,2,'$2y$12$7bGZn0WEiu27MKE84MKX6epGsI9.4YhofZ4ojFZYHqd5oUaL.RrKe','2026-12-17 08:37:37',0,0,'2026-12-17 08:32:37',NULL,'2026-12-17 08:33:14','2026-12-17 05:32:37','2026-12-17 05:33:14'),(3,3,'$2y$12$YgfGvPEOZJMCsIPpyWMNCefef1lYIC/mCBoR4shqDwlDizOdZmsOS','2026-12-17 08:38:45',0,0,'2026-12-17 08:33:45',NULL,'2026-12-17 09:26:39','2026-12-17 05:33:45','2026-12-17 06:26:39'),(4,4,'$2y$12$tu1vszBCg9dNKXNb/ewpcuvlMknm47E.fbdISIYlrf8EWzjbALOVW','2026-12-17 08:40:23',0,0,'2026-12-17 08:35:23',NULL,'2026-12-17 09:26:39','2026-12-17 05:35:23','2026-12-17 06:26:39'),(5,5,'$2y$12$gmLGc2CTsoonz56itv2P4e/aB5/sMl1ZtSVT.2.cGYIKgdrSPYW3W','2026-12-17 09:31:42',0,0,'2026-12-17 09:26:42',NULL,'2026-12-17 09:36:27','2026-12-17 06:26:42','2026-12-17 06:36:27'),(6,6,'$2y$12$eL/8VkxA27uTlq8m./.z.OuniMWUso9CAmCz6T7mO459sp1agDgm2','2026-12-17 09:50:54',0,1,'2026-12-17 09:45:54',NULL,'2026-12-17 09:46:02','2026-12-17 06:43:12','2026-12-17 06:46:02'),(7,7,'$2y$12$njJ2qA3adtZXD6xikLuEDOL28Y1R6rqHK/ErDDSo0MrBYS1ecosIe','2026-12-17 09:55:00',0,0,'2026-12-17 09:50:00',NULL,'2026-12-17 09:50:11','2026-12-17 06:50:00','2026-12-17 06:50:11'),(8,8,'$2y$12$osIUZDGpdY0DpgBz9nC0eOU2RfZVWjsNkIQlbox99nF94wuXr2g8q','2026-12-17 09:55:23',0,0,'2026-12-17 09:50:23',NULL,'2026-12-17 10:36:40','2026-12-17 06:50:23','2026-12-17 07:36:40'),(9,9,'$2y$12$VaasTgNgwXZcAqZcHWk0y.MGiQr3HHori6Q2q2WdopeZWp.FKKwce','2026-12-17 10:41:43',0,0,'2026-12-17 10:36:43','2026-12-17 10:37:10',NULL,'2026-12-17 07:36:43','2026-12-17 07:37:10'),(10,10,'$2y$12$uKPvcQBwSDQW3TmAatbmheVT5p/16tVGfLinB6C4.LA307RImgq7K','2026-12-17 10:46:53',0,0,'2026-12-17 10:41:53','2026-12-17 10:42:29',NULL,'2026-12-17 07:41:53','2026-12-17 07:42:29');
/*!40000 ALTER TABLE `booking_payment_otps` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bookings`
--

DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `booking_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_date` date NOT NULL,
  `booking_status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `receipt_date` date NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `car_id` bigint(20) unsigned NOT NULL,
  `dealer_id` bigint(20) unsigned DEFAULT NULL,
  `deposit_amount` decimal(12,2) DEFAULT NULL,
  `booking_request_key` varchar(64) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `deposit_original_amount` decimal(14,2) DEFAULT NULL,
  `deposit_original_currency` char(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exchange_rate_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `bookings_customer_request_unique` (`customer_id`,`booking_request_key`),
  KEY `bookings_car_id_foreign` (`car_id`),
  KEY `bookings_dealer_id_index` (`dealer_id`),
  CONSTRAINT `bookings_car_id_foreign` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_dealer_id_foreign` FOREIGN KEY (`dealer_id`) REFERENCES `car_dealers` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bookings`
--

LOCK TABLES `bookings` WRITE;
/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,'2026-12-17','cancelled','2026-12-17',7,73,88,1775.70,'1797489889848000-73','2026-12-17 03:44:50','2026-12-17 03:46:12','2026-12-17 03:46:12',950000.00,'YER',1),(2,'2026-12-17','cancelled','2026-12-17',7,75,88,1588.79,'1797496355505000-75','2026-12-17 05:32:36','2026-12-17 05:33:14','2026-12-17 05:33:14',850000.00,'YER',1),(3,'2026-12-17','cancelled','2026-12-17',7,75,88,1588.79,'1797496423158000-75','2026-12-17 05:33:44','2026-12-17 06:26:39','2026-12-17 06:26:39',850000.00,'YER',1),(4,'2026-12-17','cancelled','2026-12-17',7,72,88,252.34,'1797496521046000-72','2026-12-17 05:35:22','2026-12-17 06:26:39','2026-12-17 06:26:39',135000.00,'YER',1),(5,'2026-12-17','cancelled','2026-12-17',7,75,88,1588.79,'1797499601843000-75','2026-12-17 06:26:42','2026-12-17 06:36:27','2026-12-17 06:36:27',850000.00,'YER',1),(6,'2026-12-17','cancelled','2026-12-17',7,73,88,1775.70,'1797500590376000-73','2026-12-17 06:43:11','2026-12-17 06:46:02','2026-12-17 06:46:02',950000.00,'YER',1),(7,'2026-12-17','cancelled','2026-12-17',7,73,88,1775.70,'1797500998033000-73','2026-12-17 06:49:59','2026-12-17 06:50:11','2026-12-17 06:50:11',950000.00,'YER',1),(8,'2026-12-17','cancelled','2026-12-17',7,73,88,1775.70,'1797501021783000-73','2026-12-17 06:50:23','2026-12-17 07:36:40','2026-12-17 07:36:40',950000.00,'YER',1),(9,'2026-12-17','confirmed','2026-12-17',7,73,88,1775.70,'1797503801867000-73','2026-12-17 07:36:43','2026-12-17 07:37:10',NULL,950000.00,'YER',1),(10,'2026-12-17','confirmed','2026-12-17',7,75,88,1588.79,'1797504111052000-75','2026-12-17 07:41:52','2026-12-17 07:42:29',NULL,850000.00,'YER',1);
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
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
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cache`
--

LOCK TABLES `cache` WRITE;
/*!40000 ALTER TABLE `cache` DISABLE KEYS */;
INSERT INTO `cache` VALUES ('ev_yemen_cache_5c785c036466adea360111aa28563bfd556b5fba','i:2;',1797594122),('ev_yemen_cache_5c785c036466adea360111aa28563bfd556b5fba:timer','i:1797594122;',1797594122),('ev_yemen_cache_902ba3cda1883801594b6e1b452790cc53948fda','i:2;',1797504172),('ev_yemen_cache_902ba3cda1883801594b6e1b452790cc53948fda:timer','i:1797504172;',1797504172),('ev_yemen_cache_report-event:090f5d69964b7e4745d237156cf0b60a069c9efb75c70519d14c7adc5e507132','b:1;',1797593673),('ev_yemen_cache_report-event:4b4fa074080d7dc6f9f72f3a5e64095c4e12c0e294accfd8bb1acd770c59b660','b:1;',1797593401),('ev_yemen_cache_report-event:530044d9e7a4bb44d368d8e2412011e51513d30fe0d4e40eb8159c1ffd52ed6c','b:1;',1797503860),('ev_yemen_cache_report-event:88f1fd9480de6060a3200e90a0f97cba2f3c07dd15470eab6ecca204e1ccacbc','b:1;',1797593159),('ev_yemen_cache_report-event:a24604597df394fba6f4505a51b500a2c97a8095174e7cc589b2443e480c2061','b:1;',1797593159),('ev_yemen_cache_report-event:c74964993812d8f1fedef3a65f77a74ec8e7a2d28903aca41efa120349b035b8','b:1;',1797593159),('ev_yemen_cache_report-event:cc35c4a2ec3eccb414d879f01cbf09ff3d276f85c586acde684ee7bda2b3385d','b:1;',1797593159),('ev_yemen_cache_report-event:cf3033cf26b95ddc813a6b47e52441762663a7813fd3feffe856d83fd336e12b','b:1;',1797496578),('ev_yemen_cache_report-event:cfa64ca51b2490cf1b810ef08d97f48184819e5d97a5cfb867f220510900f162','b:1;',1797593673),('ev_yemen_cache_report-event:dba96877061b89f5454b3bf1a3f4547abee7123847d8e5cf4d6c4e0a009fcf9a','b:1;',1797504167),('ev_yemen_cache_report-event:efc58efe5d0bb168b48d470b08da1d60b8ce3210c8ea05672dae8b4f7e762799','b:1;',1797593159);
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
  `expiration` int(11) NOT NULL,
  PRIMARY KEY (`key`)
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
-- Table structure for table `car_dealers`
--

DROP TABLE IF EXISTS `car_dealers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `car_dealers` (
  `user_id` bigint(20) unsigned NOT NULL,
  `notification_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`notification_preferences`)),
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `car_dealers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `verified_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `car_dealers`
--

LOCK TABLES `car_dealers` WRITE;
/*!40000 ALTER TABLE `car_dealers` DISABLE KEYS */;
INSERT INTO `car_dealers` VALUES (87,NULL,1),(88,NULL,1),(248,NULL,1);
/*!40000 ALTER TABLE `car_dealers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `car_images`
--

DROP TABLE IF EXISTS `car_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `car_images` (
  `car_image_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `car_id` bigint(20) unsigned NOT NULL,
  `image_path` varchar(500) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `sort_order` smallint(5) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`car_image_id`),
  KEY `car_images_car_id_sort_order_index` (`car_id`,`sort_order`),
  CONSTRAINT `car_images_car_id_foreign` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=133 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `car_images`
--

LOCK TABLES `car_images` WRITE;
/*!40000 ALTER TABLE `car_images` DISABLE KEYS */;
INSERT INTO `car_images` VALUES (7,7,'car-images/7/c1f574b1-6a8a-4c0f-824a-4366ab0a8ba8.jpg','1796142026095.jpg',0),(65,47,'car-images/47/d643aa6d-0e5a-4ab4-b97d-c7a62ecfd2e8.jpg','1796155977884.jpg',0),(66,47,'car-images/47/6cb83bfd-53ce-4cd6-af9d-7b68fd6ecb00.jpg','1796155981384.jpg',1),(67,47,'car-images/47/94e3ef9b-b381-4cac-ad98-d43d619cc6c8.jpg','1796155988466.jpg',2),(85,7,'car-images/7/c3f75b76-4bfb-4651-a564-03be88e86fbb.jpg','1796157970676.jpg',1),(86,7,'car-images/7/23af23e9-ed8c-45d8-8525-beb7b80e7fd5.jpg','1796157972626.jpg',2),(87,7,'car-images/7/c864bd09-3f8e-4adb-b680-dee5d4bb0164.jpg','1796157965589.jpg',3),(124,72,'car-images/72/ad07465e-7ed0-43f4-947d-542a5971f745.jpg','1796324629094.jpg',0),(125,72,'car-images/72/3cb0f6f9-5bc3-4606-8381-3e4d2cf5cb26.jpg','1796324630730.jpg',1),(126,72,'car-images/72/c6c93cef-654f-49a8-9322-5af01f0c5f7e.jpg','1796324636303.jpg',2),(127,73,'car-images/73/e4c6d49c-f8bb-4829-ad4b-82edc0271560.jpg','1796329802703.jpg',0),(128,73,'car-images/73/196b7180-7f30-46a8-b363-816bc831bce2.jpg','1796329806361.jpg',1),(131,75,'car-images/75/3b1b0550-0b5a-4cd1-a4e9-1bc654f7a589.jpg','1796410620793.jpg',0),(132,75,'car-images/75/4936e883-4bd0-4190-9972-9bed3bd9bfb6.jpg','1796410622576.jpg',1);
/*!40000 ALTER TABLE `car_images` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cars`
--

DROP TABLE IF EXISTS `cars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cars` (
  `car_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `model_id` bigint(20) unsigned NOT NULL,
  `price` decimal(12,2) NOT NULL,
  `car_status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `description` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `dealer_id` bigint(20) unsigned NOT NULL,
  `showroom_id` bigint(20) unsigned DEFAULT NULL,
  `review_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `submitted_at` timestamp NULL DEFAULT NULL,
  `condition` varchar(10) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `mileage_km` int(10) unsigned DEFAULT NULL,
  `price_currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'YER',
  PRIMARY KEY (`car_id`),
  KEY `cars_model_id_foreign` (`model_id`),
  KEY `cars_showroom_id_foreign` (`showroom_id`),
  KEY `cars_dealer_id_showroom_id_index` (`dealer_id`,`showroom_id`),
  CONSTRAINT `cars_dealer_id_foreign` FOREIGN KEY (`dealer_id`) REFERENCES `car_dealers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `cars_model_id_foreign` FOREIGN KEY (`model_id`) REFERENCES `models` (`model_id`) ON DELETE CASCADE,
  CONSTRAINT `cars_showroom_id_foreign` FOREIGN KEY (`showroom_id`) REFERENCES `showrooms` (`showroom_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cars`
--

LOCK TABLES `cars` WRITE;
/*!40000 ALTER TABLE `cars` DISABLE KEYS */;
INSERT INTO `cars` VALUES (7,11,110000000.00,'available',NULL,88,NULL,'approved',NULL,'2026-12-01 17:47:19','2026-12-01 17:46:33',NULL,NULL,'YER'),(47,70,10500000.00,'available',NULL,88,NULL,'approved',NULL,'2026-12-01 17:13:55','2026-12-01 17:13:33',NULL,NULL,'YER'),(72,103,1350000.00,'available',NULL,88,4,'approved',NULL,'2026-12-03 16:04:38','2026-12-03 16:04:04',NULL,NULL,'YER'),(73,104,9500000.00,'available',NULL,88,5,'approved',NULL,'2026-12-03 17:33:53','2026-12-03 17:33:21',NULL,NULL,'YER'),(75,105,8500000.00,'available',NULL,88,5,'approved',NULL,'2026-12-04 16:24:13','2026-12-04 16:23:42',NULL,NULL,'YER');
/*!40000 ALTER TABLE `cars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chargers`
--

DROP TABLE IF EXISTS `chargers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chargers` (
  `station_id` bigint(20) unsigned NOT NULL,
  `charger_id` bigint(20) unsigned NOT NULL,
  `charger_capacity` decimal(8,2) NOT NULL,
  `charger_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `charger_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `charger_code` varchar(80) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `price_per_kwh` decimal(10,2) NOT NULL DEFAULT 0.00,
  `tariff_currency` char(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'YER',
  PRIMARY KEY (`station_id`,`charger_id`),
  UNIQUE KEY `chargers_station_id_charger_code_unique` (`station_id`,`charger_code`),
  CONSTRAINT `chargers_station_id_foreign` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chargers`
--

LOCK TABLES `chargers` WRITE;
/*!40000 ALTER TABLE `chargers` DISABLE KEYS */;
INSERT INTO `chargers` VALUES (1,1,11.00,'AC Type 2','available',NULL,0.00,'YER');
/*!40000 ALTER TABLE `chargers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `chat_rooms`
--

DROP TABLE IF EXISTS `chat_rooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `chat_rooms` (
  `room_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `sender_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `creation_date` date NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `dealer_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`room_id`),
  KEY `chat_rooms_customer_id_foreign` (`customer_id`),
  KEY `chat_rooms_dealer_id_foreign` (`dealer_id`),
  CONSTRAINT `chat_rooms_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `chat_rooms_dealer_id_foreign` FOREIGN KEY (`dealer_id`) REFERENCES `car_dealers` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `chat_rooms`
--

LOCK TABLES `chat_rooms` WRITE;
/*!40000 ALTER TABLE `chat_rooms` DISABLE KEYS */;
INSERT INTO `chat_rooms` VALUES (1,'customer','2026-12-18',7,88);
/*!40000 ALTER TABLE `chat_rooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `conversations`
--

DROP TABLE IF EXISTS `conversations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `conversations` (
  `conversation_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `date_time` datetime NOT NULL,
  `status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `sender_type` varchar(50) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `room_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`conversation_id`),
  KEY `conversations_room_id_foreign` (`room_id`),
  CONSTRAINT `conversations_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `chat_rooms` (`room_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `conversations`
--

LOCK TABLES `conversations` WRITE;
/*!40000 ALTER TABLE `conversations` DISABLE KEYS */;
INSERT INTO `conversations` VALUES (1,'2026-12-18 11:29:06','sent_by_customer',NULL,'أهلاً، أود الاستفسار عن Hyundai,Kona Electric Kona Electric 64 kWh Long Range.',1),(2,'2026-12-18 11:29:20','sent_by_customer',NULL,'هاي',1);
/*!40000 ALTER TABLE `conversations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `currency_exchange_rates`
--

DROP TABLE IF EXISTS `currency_exchange_rates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `currency_exchange_rates` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `usd_to_yer` decimal(14,6) NOT NULL,
  `sar_to_yer` decimal(14,6) NOT NULL,
  `effective_at` datetime NOT NULL,
  `updated_by` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `currency_exchange_rates_effective_at_index` (`effective_at`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `currency_exchange_rates`
--

LOCK TABLES `currency_exchange_rates` WRITE;
/*!40000 ALTER TABLE `currency_exchange_rates` DISABLE KEYS */;
INSERT INTO `currency_exchange_rates` VALUES (1,535.000000,141.000000,'2026-12-17 05:34:55',NULL,'2026-12-17 02:34:55','2026-12-17 02:34:55');
/*!40000 ALTER TABLE `currency_exchange_rates` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_cars`
--

DROP TABLE IF EXISTS `customer_cars`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_cars` (
  `customer_id` bigint(20) unsigned NOT NULL,
  `model_id` bigint(20) unsigned NOT NULL,
  PRIMARY KEY (`customer_id`,`model_id`),
  KEY `customer_cars_model_id_foreign` (`model_id`),
  CONSTRAINT `customer_cars_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `customer_cars_model_id_foreign` FOREIGN KEY (`model_id`) REFERENCES `models` (`model_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_cars`
--

LOCK TABLES `customer_cars` WRITE;
/*!40000 ALTER TABLE `customer_cars` DISABLE KEYS */;
INSERT INTO `customer_cars` VALUES (7,105);
/*!40000 ALTER TABLE `customer_cars` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customer_wallets`
--

DROP TABLE IF EXISTS `customer_wallets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customer_wallets` (
  `wallet_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `customer_id` bigint(20) unsigned NOT NULL,
  `balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `reserved_balance` decimal(14,2) NOT NULL DEFAULT 0.00,
  `currency` varchar(3) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'USD',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`wallet_id`),
  UNIQUE KEY `customer_wallets_customer_id_unique` (`customer_id`),
  CONSTRAINT `customer_wallets_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=34 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customer_wallets`
--

LOCK TABLES `customer_wallets` WRITE;
/*!40000 ALTER TABLE `customer_wallets` DISABLE KEYS */;
INSERT INTO `customer_wallets` VALUES (1,7,496635.51,0.00,'USD','2026-12-17 03:37:48','2026-12-17 07:42:29');
/*!40000 ALTER TABLE `customer_wallets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `customers`
--

DROP TABLE IF EXISTS `customers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `customers` (
  `user_id` bigint(20) unsigned NOT NULL,
  `current_location` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `current_model_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  KEY `customers_current_model_id_foreign` (`current_model_id`),
  CONSTRAINT `customers_current_model_id_foreign` FOREIGN KEY (`current_model_id`) REFERENCES `models` (`model_id`) ON DELETE SET NULL,
  CONSTRAINT `customers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `customers`
--

LOCK TABLES `customers` WRITE;
/*!40000 ALTER TABLE `customers` DISABLE KEYS */;
INSERT INTO `customers` VALUES (6,NULL,NULL),(7,NULL,105);
/*!40000 ALTER TABLE `customers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `documents`
--

DROP TABLE IF EXISTS `documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `documents` (
  `document_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_link` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `submission_date` date NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`document_id`)
) ENGINE=InnoDB AUTO_INCREMENT=41 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `documents`
--

LOCK TABLES `documents` WRITE;
/*!40000 ALTER TABLE `documents` DISABLE KEYS */;
INSERT INTO `documents` VALUES (7,'identity','provider-verification/12/S0V3pNpVBBSNc2ELTw1vsawKBpaIA87rmtALdKT7.jpg','2026-11-28',12,'S0V3pNpVBBSNc2ELTw1vsawKBpaIA87rmtALdKT7.jpg'),(8,'commercial_register','provider-verification/12/RGxw4Jbv6kMQynJU2Yb0CFx46fdwaT4Wt0hAW8UM.jpg','2026-11-28',12,'RGxw4Jbv6kMQynJU2Yb0CFx46fdwaT4Wt0hAW8UM.jpg'),(9,'activity_license','provider-verification/12/Cn5s0arNNmeK671thUlmwmderZQAdDXH7uiPKFga.jpg','2026-11-28',12,'Cn5s0arNNmeK671thUlmwmderZQAdDXH7uiPKFga.jpg'),(10,'premises_proof','provider-verification/12/0FiC2GZVakjXprOtGXWuVydu9LaScx14aSzVSpWw.jpg','2026-11-28',12,'0FiC2GZVakjXprOtGXWuVydu9LaScx14aSzVSpWw.jpg'),(11,'facility_image','provider-verification/12/3Wuh4jtVTc7ZMno7302gquHpRk7ZKSaIyCXU17cu.jpg','2026-11-28',12,'3Wuh4jtVTc7ZMno7302gquHpRk7ZKSaIyCXU17cu.jpg'),(12,'identity','provider-verification/61/CIpxMKxFaY2oo8FdaKLfhC5RTpFM0slgD5pIHacc.jpg','2026-11-30',61,'CIpxMKxFaY2oo8FdaKLfhC5RTpFM0slgD5pIHacc.jpg'),(13,'commercial_register','provider-verification/61/Hzf0tK1bQj2qJnDY0I8yTkfD3jtHp3kZtwEvs16c.jpg','2026-11-30',61,'Hzf0tK1bQj2qJnDY0I8yTkfD3jtHp3kZtwEvs16c.jpg'),(14,'activity_license','provider-verification/61/V4Rgmra157kqmFqxpp8DpdsDHrqKRQ84FawoqhpP.jpg','2026-11-30',61,'V4Rgmra157kqmFqxpp8DpdsDHrqKRQ84FawoqhpP.jpg'),(15,'premises_proof','provider-verification/61/Und1qg4ZJNsi3I4SVRMGOZQlupSw8rokqb1y8fNn.jpg','2026-11-30',61,'Und1qg4ZJNsi3I4SVRMGOZQlupSw8rokqb1y8fNn.jpg'),(16,'facility_image','provider-verification/61/ixBnX9Xj5Xjc0bi6d8ouF5CmUcrDdcgC2oyyvZBD.jpg','2026-11-30',61,'ixBnX9Xj5Xjc0bi6d8ouF5CmUcrDdcgC2oyyvZBD.jpg'),(17,'identity','provider-verification/68/HxlH9OlXytntdMMQD6dznLYPHZaBfLllNg4EbTbc.pdf','2026-11-30',68,'HxlH9OlXytntdMMQD6dznLYPHZaBfLllNg4EbTbc.pdf'),(18,'commercial_register','provider-verification/68/iUUmixyWRLclCxg5OV15KCg6CwZUMJc9Pis3pObg.pdf','2026-11-30',68,'iUUmixyWRLclCxg5OV15KCg6CwZUMJc9Pis3pObg.pdf'),(19,'activity_license','provider-verification/68/Xw43YZ0slBrSNyFyGgsYbOAYotDAO7wsHG2A0jVb.pdf','2026-11-30',68,'Xw43YZ0slBrSNyFyGgsYbOAYotDAO7wsHG2A0jVb.pdf'),(20,'premises_proof','provider-verification/68/8OUtXo6TV3tSjBOotT7xghlVmUWDWXpPal8DdQIN.pdf','2026-11-30',68,'8OUtXo6TV3tSjBOotT7xghlVmUWDWXpPal8DdQIN.pdf'),(21,'facility_image','provider-verification/68/e89TBtxNdSCk39AMgxmb11VVQDAIUrt3DCw4rsgf.jpg','2026-11-30',68,'e89TBtxNdSCk39AMgxmb11VVQDAIUrt3DCw4rsgf.jpg'),(22,'identity','provider-verification/68/K1hPYgT5AF5UAMarvn40L6z7MYKaeCFkcbVc7zvE.jpg','2026-11-30',68,'IMG-20261124-WA0009.jpg'),(23,'commercial_register','provider-verification/68/oQ2cJZFVoTwkXwf7INZL84grbR3naQvHiNs9ntTr.jpg','2026-11-30',68,'IMG-20261121-WA0001.jpg'),(24,'premises_proof','provider-verification/68/BWrTrgiGyD1HnIBc5WKWBijlcIE07SzARPPxTpa5.pdf','2026-11-30',68,'EB_Final_Exam_IS-2023-2024.pdf'),(25,'commercial_register','provider-verification/68/dxonaJjAtJQoo9O2Fdxktns51RKUxt3OxOtSlPkC.jpg','2026-11-30',68,'Screenshot_20261130_163919.jpg'),(26,'identity','dealer-verification/87/j5cZVPlAOgSjK1weFn3JHmU5SA8ADtYZTynqkMr3.jpg','2026-11-30',87,'1796065270197603_Screenshot_20261130_163919.jpg'),(27,'commercial_register','dealer-verification/87/aMm57YYbOqoswacXUKxBvnPn2sjaznl6qCrEMpWR.jpg','2026-11-30',87,'1796065268412571_Screenshot_20261130_163919.jpg'),(28,'agency_license','dealer-verification/87/J8CJGHS4Ht0VG2ILuM8NCSC0dVHtvvU3PgMGwa2A.jpg','2026-11-30',87,'1796065266773892_Screenshot_20261130_163919.jpg'),(29,'premises_proof','dealer-verification/87/1FejnHPQjhrlL0Txj5cTHInYBHyvkpWnm7PCq2ca.jpg','2026-11-30',87,'1796065265301235_Screenshot_20261130_163919.jpg'),(30,'showroom_image','dealer-verification/87/WZUSA3xzDXDTyCjagDWB28fqnFfn85e4V6AtkoHb.jpg','2026-11-30',87,'store_1796065130006720.jpg'),(31,'identity','dealer-verification/88/lcvjnpsRevkFCG6YXmYCRfvw3Ti07MqL8JJUBxhS.jpg','2026-11-30',88,'1796071537062666_Screenshot_20261130_163919.jpg'),(32,'commercial_register','dealer-verification/88/0HYEjHcebR4OjVheqzdW6m8trtZyCFfskfSmJ3HE.jpg','2026-11-30',88,'1796071549441387_Screenshot_20261130_163919.jpg'),(33,'agency_license','dealer-verification/88/cUZT5WcPUIk6ScpodqQJZaf514SeyBLZn0N8hQOx.jpg','2026-11-30',88,'1796071542302010_Screenshot_20261130_163919.jpg'),(34,'premises_proof','dealer-verification/88/QPahQIb8fxwwSK9nHvSYYt5fJQHj81rQa38VNYSl.jpg','2026-11-30',88,'1796071555763765_Screenshot_20261130_163919.jpg'),(35,'showroom_image','dealer-verification/88/TCEaxqhCAAjIKNpADL115XcNbiDmrfZn7PW6bDoJ.jpg','2026-11-30',88,'store_1796071511285223.jpg'),(36,'identity','dealer-verification/248/PSMAzoXM5bT3Lkh9nBU2VZHvcV9kNo8Bq7Q0981Y.jpg','2026-12-03',248,'1796330226541097_Screenshot_20261202_173046_Xodo.jpg'),(37,'commercial_register','dealer-verification/248/mvxckRejzix89ufiwsIIHCqpO6RMLj45e1hq4FnE.jpg','2026-12-03',248,'1796330233866607_Screenshot_20261202_173046_Xodo.jpg'),(38,'agency_license','dealer-verification/248/rMvqjyhM5CLGj6oogVrlUNGtsGsUAec8nZ6Xy3Iw.jpg','2026-12-03',248,'1796330240472519_Screenshot_20261202_173046_Xodo.jpg'),(39,'premises_proof','dealer-verification/248/d0SqwBnpdOW32zEPiCE0V4LQyZwxqBwQ4EFAp3IX.jpg','2026-12-03',248,'1796330245944947_Screenshot_20261202_173046_Xodo.jpg'),(40,'showroom_image','dealer-verification/248/bCL65k8FZjr7vgHv4XZCoBvurIHdLA0iJdwENUQT.jpg','2026-12-03',248,'store_1796330215783917.jpg');
/*!40000 ALTER TABLE `documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facilities`
--

DROP TABLE IF EXISTS `facilities`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facilities` (
  `facility_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `facility_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `facility_address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `facility_location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `review_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `facility_city` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `business_category` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commercial_registration_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facility_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `license_number` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facility_image_path` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`facility_id`),
  UNIQUE KEY `facilities_commercial_registration_number_unique` (`commercial_registration_number`),
  KEY `facilities_user_id_foreign` (`user_id`),
  CONSTRAINT `facilities_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `service_providers` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=164 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facilities`
--

LOCK TABLES `facilities` WRITE;
/*!40000 ALTER TABLE `facilities` DISABLE KEYS */;
INSERT INTO `facilities` VALUES (8,'ملاك','ماقنحرقنخرنخثحتل','12.0,12.0',12,'approved',NULL,'2026-11-29 17:38:22','تعز',NULL,'تبهصرتكصرتكصنكب','+967779116552','نحةقنبكصنرحصنبصحتي','provider-facilities/VLcYdAXtxdoJKwBj2RFJHZgNcwzdQZFa20fokczo.jpg',1),(9,'رتخثتركثتؤكصزبزم','تحثبحتثرحثبتخ','12.0,12.0',12,'approved',NULL,'2026-11-30 04:46:14','ndjfkfkfkfk',NULL,'هةيصهيةصههو','+967779116582','ةهيؤهةصءةهصؤته','provider-facilities/HmtG1kieeusspsDMr5kpG40X6E3qkLCAu8iYJ2z5.jpg',1),(67,'dbjxwhiykh','giexgixehiedkh3bdo','15.3694,44.191',61,'approved',NULL,'2026-12-01 05:07:26','hirdhiedoh3dhi3dho','bskywbkyhwkhxk','viyebeoxblexhkekbx',NULL,NULL,NULL,1),(162,'تجربة إضافة فرع','كريتر','15.39489832246,44.175893329004',68,'approved',NULL,'2026-12-02 13:32:17','عدن',NULL,'ما بعرف','+967779116544','ما بعرف','provider-facilities/qdlYIgFDGi7AFXUOocXLsVkHCZ8tbzjnOt4Z52W8.jpg',1),(163,'فرع اخر','تعز','11.987997459482,11.446724941441',68,'approved',NULL,'2026-12-03 17:19:43','تعز',NULL,'وبنبنرمرمرم','+967779113697','مبنلمفملمملمى','provider-facilities/2EnfQ1n4CMk59KcKjAZsSfQhzPGnlOwSamP1SBln.jpg',1);
/*!40000 ALTER TABLE `facilities` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facility_documents`
--

DROP TABLE IF EXISTS `facility_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facility_documents` (
  `facility_document_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `facility_id` bigint(20) unsigned NOT NULL,
  `document_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_link` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `submission_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`facility_document_id`),
  UNIQUE KEY `facility_documents_facility_id_document_type_unique` (`facility_id`,`document_type`),
  CONSTRAINT `facility_documents_facility_id_foreign` FOREIGN KEY (`facility_id`) REFERENCES `facilities` (`facility_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=633 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facility_documents`
--

LOCK TABLES `facility_documents` WRITE;
/*!40000 ALTER TABLE `facility_documents` DISABLE KEYS */;
INSERT INTO `facility_documents` VALUES (17,8,'identity','provider-facilities/Wcs53SS93O5HZpoDhaVJWdbcmUS9Y8HW7vBQbaWK.jpg','IMG-20261124-WA0009.jpg','2026-11-29','2026-11-29 15:04:11','2026-11-29 15:04:11'),(18,8,'commercial_register','provider-facilities/IVVLFu1gkv4aVRTKwL0vxtpZOHGUEXiPWQbYwmJG.jpg','IMG-20261124-WA0009.jpg','2026-11-29','2026-11-29 15:04:11','2026-11-29 15:04:11'),(19,8,'activity_license','provider-facilities/x0YBggBextOKOFsLwY3A2af2Ux5Jywzie5kNeaRb.jpg','IMG-20261124-WA0009.jpg','2026-11-29','2026-11-29 15:04:11','2026-11-29 15:04:11'),(20,8,'premises_proof','provider-facilities/p03Zfo1utwO5fW5ayIxpxLy7slgoo5NuF6aBYz64.jpg','IMG-20261124-WA0009.jpg','2026-11-29','2026-11-29 15:04:11','2026-11-29 15:04:11'),(21,9,'identity','provider-facilities/BLl6ZJBmtWjbZDfm5leWYXMyMm38U70EoN6H0T3D.pdf','EC2_Assignment_Solution-2.pdf','2026-11-30','2026-11-29 15:08:43','2026-11-30 04:44:38'),(22,9,'commercial_register','provider-facilities/mqltHIMNPKzQAW4RgqRuLGtFEmBE4aGD7D5OVMrK.jpg','Screenshot_20261129_210616.jpg','2026-11-29','2026-11-29 15:08:43','2026-11-29 15:08:43'),(23,9,'activity_license','provider-facilities/WMYplPNvJQKrHKRNFe4knpmTYiTD6FFq5JKpWsdx.jpg','Screenshot_20261129_210616.jpg','2026-11-29','2026-11-29 15:08:43','2026-11-29 15:08:43'),(24,9,'premises_proof','provider-facilities/gbnGvDbpGd0QOcLr7MiJy8lwjC6HtAA6eNBcUQlj.jpg','Screenshot_20261129_210616.jpg','2026-11-29','2026-11-29 15:08:43','2026-11-29 15:08:43'),(625,162,'identity','provider-facilities/QpMVB4jXjJHxNcEQQMi1Z6Ihn3JW7AnsWGkSUebP.jpg','Screenshot_20261202_173046_Xodo.jpg','2026-12-02','2026-12-02 13:22:48','2026-12-02 13:22:48'),(626,162,'commercial_register','provider-facilities/rrzobEJlc6fmBTb1pFHo4k7og3Q6p272RaHETuZJ.jpg','Screenshot_20261202_173046_Xodo.jpg','2026-12-02','2026-12-02 13:22:48','2026-12-02 13:22:48'),(627,162,'activity_license','provider-facilities/lTTmXONBD1SjlBlwPL5w8T93x6QS6ZJxctLUcLP0.jpg','Screenshot_20261202_173046_Xodo.jpg','2026-12-02','2026-12-02 13:22:48','2026-12-02 13:22:48'),(628,162,'premises_proof','provider-facilities/C8Bn1GQdUuzWGC6qV8S3sFUy1t6N5u8x9MpJ0bIt.jpg','Screenshot_20261202_173046_Xodo.jpg','2026-12-02','2026-12-02 13:22:48','2026-12-02 13:22:48'),(629,163,'identity','provider-facilities/wrTnF4JzIMdTLlQZ2eBEKbUT8BpS4pM78PDpOerN.jpg','Screenshot_20261202_173046_Xodo.jpg','2026-12-03','2026-12-03 17:19:11','2026-12-03 17:19:11'),(630,163,'commercial_register','provider-facilities/iReJq0TYce2AVsNApC516sHecIcZ3Qf1O9Z6TzLR.jpg','Screenshot_20261202_173046_Xodo.jpg','2026-12-03','2026-12-03 17:19:11','2026-12-03 17:19:11'),(631,163,'activity_license','provider-facilities/ehHJa3nbFawZ67nOAHXpvgETFRPxj2FYaeWz3J58.jpg','Screenshot_20261202_173046_Xodo.jpg','2026-12-03','2026-12-03 17:19:11','2026-12-03 17:19:11'),(632,163,'premises_proof','provider-facilities/yYcNVh5Lt0qO38kkL7NvIsMzZohU1dliJLzqlzUT.jpg','Screenshot_20261130_145129_Chrome.jpg','2026-12-03','2026-12-03 17:19:11','2026-12-03 17:19:11');
/*!40000 ALTER TABLE `facility_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `failed_jobs`
--

DROP TABLE IF EXISTS `failed_jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `connection` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `queue` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `exception` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `favorites`
--

DROP TABLE IF EXISTS `favorites`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `favorites` (
  `favorite_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `favorite_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `date_added` date NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `car_id` bigint(20) unsigned DEFAULT NULL,
  `station_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`favorite_id`),
  KEY `favorites_customer_id_foreign` (`customer_id`),
  KEY `favorites_car_id_foreign` (`car_id`),
  KEY `favorites_station_id_foreign` (`station_id`),
  CONSTRAINT `favorites_car_id_foreign` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `favorites_station_id_foreign` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_favorite_single_target` CHECK ((`car_id` is not null) + (`station_id` is not null) = 1)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `favorites`
--

LOCK TABLES `favorites` WRITE;
/*!40000 ALTER TABLE `favorites` DISABLE KEYS */;
/*!40000 ALTER TABLE `favorites` ENABLE KEYS */;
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
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
  `options` mediumtext COLLATE utf8mb4_unicode_ci DEFAULT NULL,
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
  `queue` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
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
-- Table structure for table `manufacturers`
--

DROP TABLE IF EXISTS `manufacturers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `manufacturers` (
  `manufacturer_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `manufacturer_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`manufacturer_id`)
) ENGINE=InnoDB AUTO_INCREMENT=75 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `manufacturers`
--

LOCK TABLES `manufacturers` WRITE;
/*!40000 ALTER TABLE `manufacturers` DISABLE KEYS */;
INSERT INTO `manufacturers` VALUES (7,'BYD'),(47,'Hyundai,Kona Electric'),(56,'djgdziduzsfjsfj'),(72,'Kia,EV6'),(73,'MG,ZS EV'),(74,'Nissan, LEAF');
/*!40000 ALTER TABLE `manufacturers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `migrations`
--

DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=60 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `migrations`
--

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'0001_01_01_000000_create_users_table',1),(2,'0001_01_01_000001_create_cache_table',1),(3,'0001_01_01_000002_create_jobs_table',1),(4,'2026_11_13_065940_add_phone_and_user_type_to_users_table',1),(5,'2026_11_13_072801_create_customers_table',1),(6,'2026_11_13_074625_create_verified_users_table',1),(7,'2026_11_13_075331_create_documents_table',1),(8,'2026_11_13_080226_complete_documents_table',1),(9,'2026_11_13_132857_create_admins_table',1),(10,'2026_11_13_143530_create_station_owners_table',1),(11,'2026_11_13_152129_create_stations_table',1),(12,'2026_11_13_153508_create_chargers_table',1),(13,'2026_11_13_160046_create_service_providers_table',1),(14,'2026_11_13_162316_create_facilities_table',1),(15,'2026_11_13_164616_create_car_dealers_table',1),(16,'2026_11_13_165950_create_showrooms_table',1),(17,'2026_11_13_173425_create_cars_table',1),(18,'2026_11_13_173754_create_models_table',1),(19,'2026_11_13_175111_create_manufacturers_table',1),(20,'2026_11_13_181003_create_customer_cars_table',1),(21,'2026_11_13_182845_create_chat_rooms_table',1),(22,'2026_11_13_183634_create_conversations_table',1),(23,'2026_11_13_184329_create_notifications_table',1),(24,'2026_11_13_185145_create_user_notifications_table',1),(25,'2026_11_13_204109_create_bookings_table',1),(26,'2026_11_14_183636_create_payments_table',1),(27,'2026_11_14_185715_create_ratings_table',1),(28,'2026_11_14_191348_create_favorites_table',1),(29,'2026_11_18_083724_create_personal_access_tokens_table',1),(30,'2026_11_23_203247_add_review_fields_to_verified_users_table',1),(31,'2026_11_23_211135_add_review_fields_to_service_content_tables',1),(32,'2026_11_26_173220_add_status_to_users_table',1),(33,'2026_11_26_221500_create_admin_activity_notification_states_table',1),(34,'2026_11_27_000001_support_platform_ratings',1),(35,'2026_11_28_230000_add_service_provider_registration_fields',1),(36,'2026_11_29_100000_add_service_provider_facility_branch_data',1),(37,'2026_11_29_170000_add_last_notification_id_to_admin_activity_notification_states',1),(38,'2026_11_30_130000_support_service_provider_platform_ratings',1),(39,'2026_11_30_160000_add_provider_settings_and_document_names',1),(40,'2026_12_01_120000_create_car_images_table',1),(41,'2026_12_01_120100_add_range_km_to_models_table',1),(42,'2026_12_01_120200_add_submitted_at_to_cars_table',1),(43,'2026_12_02_000001_add_customer_email_otp_fields_to_users_table',1),(44,'2026_12_02_000002_add_current_model_id_to_customers_table',1),(45,'2026_12_02_100000_add_sender_type_to_conversations_table',1),(46,'2026_12_02_120000_add_notification_preferences_to_car_dealers',1),(47,'2026_12_02_130000_add_availability_to_car_dealers',1),(48,'2026_12_02_140000_add_showroom_branch_details',1),(49,'2026_12_03_000001_enrich_station_owner_charging_workflow',1),(50,'2026_12_03_000002_add_city_to_stations_table',1),(51,'2026_12_03_000003_create_station_documents_table',1),(52,'2026_12_03_090000_add_showroom_context_to_dealer_cars',1),(53,'2026_12_03_170000_add_availability_to_provider_facilities',1),(54,'2026_12_04_000001_set_station_review_default_not_submitted',1),(55,'2026_12_04_000002_add_favorites_single_target_check',1),(56,'2026_12_13_000001_add_vehicle_condition_and_mileage_to_cars',1),(57,'2026_12_16_000001_create_report_events_table',1),(58,'2026_12_16_000002_create_demo_wallet_booking_payment_flow',1),(59,'2026_12_17_000001_add_multi_currency_support',2);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `models`
--

DROP TABLE IF EXISTS `models`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `models` (
  `model_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `model_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `manufacturer_id` bigint(20) unsigned NOT NULL,
  `manufacturing_year` smallint(5) unsigned NOT NULL,
  `battery_capacity` decimal(8,2) NOT NULL,
  `range_km` smallint(5) unsigned DEFAULT NULL,
  `charger_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  PRIMARY KEY (`model_id`),
  KEY `models_manufacturer_id_foreign` (`manufacturer_id`),
  CONSTRAINT `models_manufacturer_id_foreign` FOREIGN KEY (`manufacturer_id`) REFERENCES `manufacturers` (`manufacturer_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=106 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `models`
--

LOCK TABLES `models` WRITE;
/*!40000 ALTER TABLE `models` DISABLE KEYS */;
INSERT INTO `models` VALUES (11,'ATTO 3',7,2023,60.48,420,'CCS2'),(36,'ATTO 3',7,2024,60.48,420,'CCS2'),(70,'Kona Electric 64 kWh Long Range',47,2022,64.00,484,'CCS2'),(82,'dhisuyfyfhyfz',56,2020,46.00,9,'CCS2'),(103,'EV6 Long Range RWD',72,2023,77.40,528,'CCS2'),(104,'ZS EV Long Range',73,2023,72.60,440,'CCS2'),(105,'LEAF e+ 62 kWh',74,2023,62.00,385,'CHAdeMO');
/*!40000 ALTER TABLE `models` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notifications` (
  `notification_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `content` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `notification_title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notification_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `notification_time` datetime NOT NULL,
  PRIMARY KEY (`notification_id`)
) ENGINE=InnoDB AUTO_INCREMENT=443 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES (1,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-24 15:35:07'),(2,'تمت الموافقة على محطة شحن التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-11-24 15:36:12'),(4,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-26 09:30:29'),(5,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-27 16:50:29'),(6,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-28 21:26:52'),(14,'مزود الخدمة: Malak ameen noman Alhazmi | الفرع: ملاك | النوع: طلب مراجعة فرع','طلب مراجعة فرع #8','branch_review','2026-11-29 18:59:19'),(15,'مزود الخدمة: Malak ameen noman Alhazmi | الفرع: رتخثتركثتؤكصزبزم | النوع: طلب مراجعة فرع','طلب مراجعة فرع #9','branch_review','2026-11-29 18:59:19'),(17,'تم رفض مرفق خدمات التي قدمتها. سبب الرفض: ما عجبني','تم رفض بياناتك','service_review','2026-11-29 19:05:26'),(18,'تمت الموافقة على مرفق خدمات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-11-29 19:05:48'),(77,'تمت الموافقة على الفرع «رتخثتركثتؤكصزبزم» (رقم الفرع 9).','تم اعتماد الفرع','facility_review_result','2026-11-29 20:37:43'),(78,'تمت الموافقة على الفرع «ملاك» (رقم الفرع 8).','تم اعتماد الفرع','facility_review_result','2026-11-29 20:38:22'),(115,'تمت الموافقة على الفرع «رتخثتركثتؤكصزبزم» (رقم الفرع 9).','تم اعتماد الفرع','facility_review_result','2026-11-30 07:46:14'),(116,'نأسف لإبلاغك بأنه تم رفض طلب التوثيق. سبب الرفض: لاتلاىىىىىى','تم رفض طلب التوثيق','verification','2026-11-30 09:58:41'),(135,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-30 12:01:39'),(172,'أعاد مزود الخدمة hiwyhowdh4ihd إرسال وثائق التحقق، والطلب بانتظار المراجعة.','إعادة إرسال وثائق مزود الخدمة #68','provider_documents_resubmission','2026-11-30 15:44:39'),(179,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-30 16:04:52'),(180,'أعاد مزود الخدمة hiwyhowdh4ihd إرسال وثائق التحقق، والطلب بانتظار المراجعة.','إعادة إرسال وثائق مزود الخدمة #68','provider_documents_resubmission','2026-11-30 16:05:25'),(181,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-30 16:06:02'),(188,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-30 20:36:42'),(189,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-11-30 22:15:27'),(190,'تمت الموافقة على الفرع «dbjxwhiykh» (رقم الفرع 67).','تم اعتماد الفرع','facility_review_result','2026-12-01 08:07:26'),(191,'تمت الموافقة على معرض سيارات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-01 09:06:45'),(266,'وكيل السيارات: gshsgdh | السيارة: BYD ATTO 3 2023 | النوع: طلب إضافة سيارة للمراجعة','طلب مراجعة سيارة #7','car_review','2026-12-01 17:15:37'),(333,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-01 19:56:46'),(344,'وكيل السيارات: gshsgdh | السيارة: Hyundai,Kona Electric Kona Electric 64 kWh Long Range 2022 | النوع: طلب إضافة سيارة للمراجعة','طلب مراجعة سيارة #47','car_review','2026-12-01 20:13:33'),(345,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-01 20:13:55'),(360,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-01 20:47:19'),(361,'وكيل السيارات: gshsgdh | السيارة: djgdziduzsfjsfj dhisuyfyfhyfz 2020 | النوع: طلب إضافة سيارة للمراجعة','طلب مراجعة سيارة #56','car_review','2026-12-01 21:08:08'),(362,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-01 21:08:28'),(407,'أرسل وكيل السيارات الراعبي فرعًا جديدًا للمراجعة: الراعبي','طلب مراجعة معرض #4','showroom_review','2026-12-02 11:31:09'),(408,'أرسل وكيل السيارات الراعبي فرعًا جديدًا للمراجعة: الحزمي','طلب مراجعة معرض #5','showroom_review','2026-12-02 11:32:25'),(409,'تمت الموافقة على معرض سيارات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-02 11:32:53'),(421,'تمت الموافقة على معرض سيارات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-02 15:33:38'),(422,'أرسل وكيل السيارات الراعبي فرعًا جديدًا للمراجعة: الحزمي','طلب مراجعة معرض #5','showroom_review','2026-12-02 15:33:59'),(423,'تمت الموافقة على معرض سيارات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-02 15:36:09'),(424,'مزود الخدمة: hiwyhowdh4ihd | الفرع: تجربة إضافة فرع | النوع: طلب مراجعة فرع','طلب مراجعة فرع #162','branch_review','2026-12-02 16:22:48'),(425,'تمت الموافقة على الفرع «تجربة إضافة فرع» (رقم الفرع 162).','تم اعتماد الفرع','facility_review_result','2026-12-02 16:32:17'),(426,'وكيل السيارات: الراعبي | الفرع: الراعبي | السيارة: Kia,EV6 EV6 Long Range RWD 2023 | النوع: طلب إضافة سيارة للمراجعة','طلب مراجعة سيارة #72','car_review','2026-12-03 19:04:04'),(427,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-03 19:04:38'),(428,'مزود الخدمة: hiwyhowdh4ihd | الفرع: فرع اخر | النوع: طلب مراجعة فرع','طلب مراجعة فرع #163','branch_review','2026-12-03 20:19:11'),(429,'تمت الموافقة على الفرع «فرع اخر» (رقم الفرع 163).','تم اعتماد الفرع','facility_review_result','2026-12-03 20:19:43'),(430,'وكيل السيارات: الراعبي | الفرع: الحزمي | السيارة: MG,ZS EV ZS EV Long Range 2023 | النوع: طلب إضافة سيارة للمراجعة','طلب مراجعة سيارة #73','car_review','2026-12-03 20:33:22'),(431,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-03 20:33:53'),(432,'تهانينا! تمت الموافقة على طلب توثيق حسابك. يمكنك متابعة استخدام الخدمات المتاحة لنوع حسابك.','تمت الموافقة على طلب التوثيق','verification','2026-12-03 20:38:47'),(433,'وكيل السيارات: الراعبي | الفرع: الحزمي | السيارة: Nissan, LEAF LEAF e+ 62 kWh 2023 | النوع: طلب إضافة سيارة للمراجعة','طلب مراجعة سيارة #74','car_review','2026-12-04 18:57:43'),(434,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-04 18:58:02'),(435,'وكيل السيارات: الراعبي | الفرع: الحزمي | السيارة: Nissan, LEAF LEAF e+ 62 kWh 2023 | النوع: طلب إضافة سيارة للمراجعة','طلب مراجعة سيارة #75','car_review','2026-12-04 18:58:06'),(436,'أرسل وكيل السيارات الراعبي فرعًا جديدًا للمراجعة: الراعبي','طلب مراجعة معرض #4','showroom_review','2026-12-04 19:04:23'),(437,'تمت الموافقة على معرض سيارات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-04 19:05:03'),(438,'تمت الموافقة على سيارة التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-04 19:24:13'),(439,'أرسل وكيل السيارات الراعبي فرعًا جديدًا للمراجعة: bixejb9xw8bucwfe','طلب مراجعة معرض #7','showroom_review','2026-12-04 19:34:14'),(440,'تمت الموافقة على معرض سيارات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-04 19:34:50'),(441,'أرسل وكيل السيارات الراعبي فرعًا جديدًا للمراجعة: الحزمي','طلب مراجعة معرض #5','showroom_review','2026-12-04 21:14:10'),(442,'تمت الموافقة على معرض سيارات التي قدمتها.','تمت الموافقة على بياناتك','service_review','2026-12-05 10:23:56');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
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
-- Table structure for table `payments`
--

DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `payment_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `paid_amount` decimal(12,2) NOT NULL,
  `payment_status` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_method` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `payment_date` date NOT NULL,
  `booking_id` bigint(20) unsigned NOT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `dealer_id` bigint(20) unsigned DEFAULT NULL,
  `reference_number` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `verified_at` timestamp NULL DEFAULT NULL,
  `commission_amount` decimal(12,2) DEFAULT NULL,
  `dealer_amount` decimal(12,2) DEFAULT NULL,
  `cancelled_at` timestamp NULL DEFAULT NULL,
  `original_amount` decimal(14,2) DEFAULT NULL,
  `original_currency` char(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exchange_rate_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`payment_id`),
  UNIQUE KEY `payments_booking_id_unique` (`booking_id`),
  UNIQUE KEY `payments_reference_number_unique` (`reference_number`),
  KEY `payments_customer_id_index` (`customer_id`),
  KEY `payments_dealer_id_index` (`dealer_id`),
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `payments_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `payments_dealer_id_foreign` FOREIGN KEY (`dealer_id`) REFERENCES `car_dealers` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `payments`
--

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1775.70,'failed','demo_wallet','2026-12-17',1,7,88,'EVY-261217-5KE4K4WQYM',NULL,NULL,NULL,'2026-12-17 03:46:12',950000.00,'YER',1),(2,1588.79,'failed','demo_wallet','2026-12-17',2,7,88,'EVY-261217-GQAO909SEV',NULL,NULL,NULL,'2026-12-17 05:33:14',850000.00,'YER',1),(3,1588.79,'expired','demo_wallet','2026-12-17',3,7,88,'EVY-261217-DFRGPADST2',NULL,NULL,NULL,'2026-12-17 06:26:39',850000.00,'YER',1),(4,252.34,'expired','demo_wallet','2026-12-17',4,7,88,'EVY-261217-VR1CIDGFO5',NULL,NULL,NULL,'2026-12-17 06:26:39',135000.00,'YER',1),(5,1588.79,'expired','demo_wallet','2026-12-17',5,7,88,'EVY-261217-JAHSWFL1HN',NULL,NULL,NULL,'2026-12-17 06:36:27',850000.00,'YER',1),(6,1775.70,'failed','demo_wallet','2026-12-17',6,7,88,'EVY-261217-H7X1I0XEPX',NULL,NULL,NULL,'2026-12-17 06:46:02',950000.00,'YER',1),(7,1775.70,'failed','demo_wallet','2026-12-17',7,7,88,'EVY-261217-IB7W49AXCD',NULL,NULL,NULL,'2026-12-17 06:50:11',950000.00,'YER',1),(8,1775.70,'expired','demo_wallet','2026-12-17',8,7,88,'EVY-261217-LWN0QEZNSB',NULL,NULL,NULL,'2026-12-17 07:36:40',950000.00,'YER',1),(9,1775.70,'paid_simulated','demo_wallet','2026-12-17',9,7,88,'EVY-261217-TJWOKA98NO','2026-12-17 07:37:10',26.64,1749.06,NULL,950000.00,'YER',1),(10,1588.79,'paid_simulated','demo_wallet','2026-12-17',10,7,88,'EVY-261217-CNMQ8PVHVM','2026-12-17 07:42:29',23.83,1564.96,NULL,850000.00,'YER',1);
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `personal_access_tokens`
--

DROP TABLE IF EXISTS `personal_access_tokens`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `personal_access_tokens` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tokenable_type` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `tokenable_id` bigint(20) unsigned NOT NULL,
  `name` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `token` varchar(64) COLLATE utf8mb4_unicode_ci NOT NULL,
  `abilities` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `last_used_at` timestamp NULL DEFAULT NULL,
  `expires_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `personal_access_tokens_token_unique` (`token`),
  KEY `personal_access_tokens_tokenable_type_tokenable_id_index` (`tokenable_type`,`tokenable_id`),
  KEY `personal_access_tokens_expires_at_index` (`expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `personal_access_tokens`
--

LOCK TABLES `personal_access_tokens` WRITE;
/*!40000 ALTER TABLE `personal_access_tokens` DISABLE KEYS */;
INSERT INTO `personal_access_tokens` VALUES (5,'App\\Models\\User',68,'flutter-service-provider','98156f785d2c7448ca4f5f4bcdd71fb83bfac7e4f9a63216ca7a9a2804d859da','[\"service-provider\"]','2026-12-18 08:41:15','2027-01-17 08:41:02','2026-12-18 08:41:02','2026-12-18 08:41:15');
/*!40000 ALTER TABLE `personal_access_tokens` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ratings`
--

DROP TABLE IF EXISTS `ratings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `ratings` (
  `rating_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rating_type` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `number_of_stars` tinyint(3) unsigned NOT NULL,
  `rating_date` date NOT NULL,
  `comment` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `customer_id` bigint(20) unsigned DEFAULT NULL,
  `reviewer_user_id` bigint(20) unsigned DEFAULT NULL,
  `car_id` bigint(20) unsigned DEFAULT NULL,
  `service_provider_id` bigint(20) unsigned DEFAULT NULL,
  `station_id` bigint(20) unsigned DEFAULT NULL,
  `owner_reply` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `replied_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`rating_id`),
  KEY `ratings_customer_id_foreign` (`customer_id`),
  KEY `ratings_car_id_foreign` (`car_id`),
  KEY `ratings_service_provider_id_foreign` (`service_provider_id`),
  KEY `ratings_station_id_foreign` (`station_id`),
  KEY `ratings_reviewer_user_id_foreign` (`reviewer_user_id`),
  CONSTRAINT `ratings_car_id_foreign` FOREIGN KEY (`car_id`) REFERENCES `cars` (`car_id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_reviewer_user_id_foreign` FOREIGN KEY (`reviewer_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_service_provider_id_foreign` FOREIGN KEY (`service_provider_id`) REFERENCES `service_providers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `ratings_station_id_foreign` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`) ON DELETE CASCADE,
  CONSTRAINT `chk_rating_single_target` CHECK (lcase(trim(`rating_type`)) in ('platform','منصة') and `car_id` is null and `service_provider_id` is null and `station_id` is null or lcase(trim(`rating_type`)) not in ('platform','منصة') and (`car_id` is not null) + (`service_provider_id` is not null) + (`station_id` is not null) = 1)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ratings`
--

LOCK TABLES `ratings` WRITE;
/*!40000 ALTER TABLE `ratings` DISABLE KEYS */;
INSERT INTO `ratings` VALUES (10,'platform',5,'2026-11-30','I love it thanks alot💗',NULL,68,NULL,NULL,NULL,NULL,NULL),(11,'platform',5,'2026-11-30','thank you for the invite',NULL,68,NULL,NULL,NULL,NULL,NULL),(12,'platform',5,'2026-11-30','me me',NULL,68,NULL,NULL,NULL,NULL,NULL),(13,'platform',5,'2026-12-02','thank you for the invite',NULL,88,NULL,NULL,NULL,NULL,NULL),(14,'platform',5,'2026-12-04','👋',NULL,88,NULL,NULL,NULL,NULL,NULL),(15,'platform',2,'2026-12-04','67',NULL,88,NULL,NULL,NULL,NULL,NULL),(16,'service_provider',5,'2026-12-18','احببته',7,NULL,NULL,12,NULL,NULL,NULL);
/*!40000 ALTER TABLE `ratings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `report_events`
--

DROP TABLE IF EXISTS `report_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `report_events` (
  `event_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `event_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `element_type` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `element_id` bigint(20) unsigned NOT NULL DEFAULT 0,
  `region` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`event_id`),
  KEY `report_events_event_type_created_at_index` (`event_type`,`created_at`),
  KEY `report_events_element_type_element_id_created_at_index` (`element_type`,`element_id`,`created_at`),
  KEY `report_events_region_created_at_index` (`region`,`created_at`)
) ENGINE=InnoDB AUTO_INCREMENT=120 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `report_events`
--

LOCK TABLES `report_events` WRITE;
/*!40000 ALTER TABLE `report_events` DISABLE KEYS */;
INSERT INTO `report_events` VALUES (1,'car_search','search',0,NULL,'2026-12-17 03:12:12','2026-12-17 03:12:12'),(2,'car_search','model',105,NULL,'2026-12-17 03:12:12','2026-12-17 03:12:12'),(3,'car_search','model',104,NULL,'2026-12-17 03:12:12','2026-12-17 03:12:12'),(4,'car_search','model',103,NULL,'2026-12-17 03:12:12','2026-12-17 03:12:12'),(5,'car_search','model',70,NULL,'2026-12-17 03:12:12','2026-12-17 03:12:12'),(6,'car_search','model',11,NULL,'2026-12-17 03:12:12','2026-12-17 03:12:12'),(7,'car_search','search',0,NULL,'2026-12-17 03:12:12','2026-12-17 03:12:12'),(8,'car_search','search',0,NULL,'2026-12-17 03:12:22','2026-12-17 03:12:22'),(9,'car_search','search',0,NULL,'2026-12-17 03:12:23','2026-12-17 03:12:23'),(10,'car_search','search',0,NULL,'2026-12-17 03:12:24','2026-12-17 03:12:24'),(11,'car_search','search',0,NULL,'2026-12-17 03:14:00','2026-12-17 03:14:00'),(12,'car_search','model',105,NULL,'2026-12-17 03:14:00','2026-12-17 03:14:00'),(13,'car_search','model',104,NULL,'2026-12-17 03:14:00','2026-12-17 03:14:00'),(14,'car_search','model',103,NULL,'2026-12-17 03:14:00','2026-12-17 03:14:00'),(15,'car_search','model',70,NULL,'2026-12-17 03:14:00','2026-12-17 03:14:00'),(16,'car_search','model',11,NULL,'2026-12-17 03:14:00','2026-12-17 03:14:00'),(17,'car_search','search',0,NULL,'2026-12-17 03:14:19','2026-12-17 03:14:19'),(18,'car_search','search',0,NULL,'2026-12-17 03:14:20','2026-12-17 03:14:20'),(19,'car_search','search',0,NULL,'2026-12-17 03:14:20','2026-12-17 03:14:20'),(20,'car_search','search',0,NULL,'2026-12-17 03:14:21','2026-12-17 03:14:21'),(21,'car_search','search',0,NULL,'2026-12-17 03:14:21','2026-12-17 03:14:21'),(22,'car_search','search',0,NULL,'2026-12-17 03:14:22','2026-12-17 03:14:22'),(23,'car_search','search',0,NULL,'2026-12-17 03:14:22','2026-12-17 03:14:22'),(24,'car_search','search',0,NULL,'2026-12-17 03:14:23','2026-12-17 03:14:23'),(25,'car_search','search',0,NULL,'2026-12-17 03:17:57','2026-12-17 03:17:57'),(26,'car_search','model',105,NULL,'2026-12-17 03:17:57','2026-12-17 03:17:57'),(27,'car_search','model',104,NULL,'2026-12-17 03:17:57','2026-12-17 03:17:57'),(28,'car_search','model',103,NULL,'2026-12-17 03:17:57','2026-12-17 03:17:57'),(29,'car_search','model',70,NULL,'2026-12-17 03:17:57','2026-12-17 03:17:57'),(30,'car_search','model',11,NULL,'2026-12-17 03:17:57','2026-12-17 03:17:57'),(31,'model_detail','model',105,NULL,'2026-12-17 03:18:13','2026-12-17 03:18:13'),(32,'model_detail','model',104,NULL,'2026-12-17 03:21:25','2026-12-17 03:21:25'),(33,'car_search','search',0,NULL,'2026-12-17 03:24:30','2026-12-17 03:24:30'),(34,'car_search','model',105,NULL,'2026-12-17 03:24:30','2026-12-17 03:24:30'),(35,'car_search','model',104,NULL,'2026-12-17 03:24:30','2026-12-17 03:24:30'),(36,'car_search','model',103,NULL,'2026-12-17 03:24:30','2026-12-17 03:24:30'),(37,'car_search','model',70,NULL,'2026-12-17 03:24:30','2026-12-17 03:24:30'),(38,'car_search','model',11,NULL,'2026-12-17 03:24:30','2026-12-17 03:24:30'),(39,'model_detail','model',105,NULL,'2026-12-17 03:24:37','2026-12-17 03:24:37'),(40,'car_search','search',0,NULL,'2026-12-17 03:36:10','2026-12-17 03:36:10'),(41,'car_search','model',105,NULL,'2026-12-17 03:36:10','2026-12-17 03:36:10'),(42,'car_search','model',104,NULL,'2026-12-17 03:36:10','2026-12-17 03:36:10'),(43,'car_search','model',103,NULL,'2026-12-17 03:36:10','2026-12-17 03:36:10'),(44,'car_search','model',70,NULL,'2026-12-17 03:36:10','2026-12-17 03:36:10'),(45,'car_search','model',11,NULL,'2026-12-17 03:36:10','2026-12-17 03:36:10'),(46,'model_detail','model',105,NULL,'2026-12-17 03:36:17','2026-12-17 03:36:17'),(47,'car_search','search',0,NULL,'2026-12-17 03:36:56','2026-12-17 03:36:56'),(48,'car_search','search',0,NULL,'2026-12-17 03:37:38','2026-12-17 03:37:38'),(49,'car_search','model',105,NULL,'2026-12-17 03:37:38','2026-12-17 03:37:38'),(50,'car_search','model',104,NULL,'2026-12-17 03:37:38','2026-12-17 03:37:38'),(51,'car_search','model',103,NULL,'2026-12-17 03:37:38','2026-12-17 03:37:38'),(52,'car_search','model',70,NULL,'2026-12-17 03:37:38','2026-12-17 03:37:38'),(53,'car_search','model',11,NULL,'2026-12-17 03:37:38','2026-12-17 03:37:38'),(54,'model_detail','model',105,NULL,'2026-12-17 03:37:44','2026-12-17 03:37:44'),(55,'car_search','search',0,NULL,'2026-12-17 03:44:40','2026-12-17 03:44:40'),(56,'car_search','model',105,NULL,'2026-12-17 03:44:40','2026-12-17 03:44:40'),(57,'car_search','model',104,NULL,'2026-12-17 03:44:40','2026-12-17 03:44:40'),(58,'car_search','model',103,NULL,'2026-12-17 03:44:40','2026-12-17 03:44:40'),(59,'car_search','model',70,NULL,'2026-12-17 03:44:40','2026-12-17 03:44:40'),(60,'car_search','model',11,NULL,'2026-12-17 03:44:40','2026-12-17 03:44:40'),(61,'model_detail','model',104,NULL,'2026-12-17 03:44:46','2026-12-17 03:44:46'),(62,'car_search','search',0,NULL,'2026-12-17 05:32:21','2026-12-17 05:32:21'),(63,'car_search','model',105,NULL,'2026-12-17 05:32:21','2026-12-17 05:32:21'),(64,'car_search','model',104,NULL,'2026-12-17 05:32:21','2026-12-17 05:32:21'),(65,'car_search','model',103,NULL,'2026-12-17 05:32:21','2026-12-17 05:32:21'),(66,'car_search','model',70,NULL,'2026-12-17 05:32:22','2026-12-17 05:32:22'),(67,'car_search','model',11,NULL,'2026-12-17 05:32:22','2026-12-17 05:32:22'),(68,'model_detail','model',105,NULL,'2026-12-17 05:32:34','2026-12-17 05:32:34'),(69,'model_detail','model',105,NULL,'2026-12-17 05:33:38','2026-12-17 05:33:38'),(70,'car_search','search',0,NULL,'2026-12-17 05:34:54','2026-12-17 05:34:54'),(71,'car_search','model',105,NULL,'2026-12-17 05:34:54','2026-12-17 05:34:54'),(72,'car_search','model',104,NULL,'2026-12-17 05:34:54','2026-12-17 05:34:54'),(73,'car_search','model',103,NULL,'2026-12-17 05:34:54','2026-12-17 05:34:54'),(74,'car_search','model',70,NULL,'2026-12-17 05:34:54','2026-12-17 05:34:54'),(75,'car_search','model',11,NULL,'2026-12-17 05:34:54','2026-12-17 05:34:54'),(76,'model_detail','model',105,NULL,'2026-12-17 05:35:01','2026-12-17 05:35:01'),(77,'model_detail','model',103,NULL,'2026-12-17 05:35:18','2026-12-17 05:35:18'),(78,'car_search','search',0,NULL,'2026-12-17 06:26:32','2026-12-17 06:26:32'),(79,'car_search','model',105,NULL,'2026-12-17 06:26:32','2026-12-17 06:26:32'),(80,'car_search','model',104,NULL,'2026-12-17 06:26:32','2026-12-17 06:26:32'),(81,'car_search','model',103,NULL,'2026-12-17 06:26:32','2026-12-17 06:26:32'),(82,'car_search','model',70,NULL,'2026-12-17 06:26:32','2026-12-17 06:26:32'),(83,'car_search','model',11,NULL,'2026-12-17 06:26:32','2026-12-17 06:26:32'),(84,'model_detail','model',105,NULL,'2026-12-17 06:26:39','2026-12-17 06:26:39'),(85,'car_search','search',0,NULL,'2026-12-17 06:42:51','2026-12-17 06:42:51'),(86,'car_search','model',105,NULL,'2026-12-17 06:42:51','2026-12-17 06:42:51'),(87,'car_search','model',104,NULL,'2026-12-17 06:42:51','2026-12-17 06:42:51'),(88,'car_search','model',103,NULL,'2026-12-17 06:42:51','2026-12-17 06:42:51'),(89,'car_search','model',70,NULL,'2026-12-17 06:42:51','2026-12-17 06:42:51'),(90,'car_search','model',11,NULL,'2026-12-17 06:42:51','2026-12-17 06:42:51'),(91,'model_detail','model',104,NULL,'2026-12-17 06:43:07','2026-12-17 06:43:07'),(92,'car_search','search',0,NULL,'2026-12-17 07:36:28','2026-12-17 07:36:28'),(93,'car_search','model',105,NULL,'2026-12-17 07:36:28','2026-12-17 07:36:28'),(94,'car_search','model',104,NULL,'2026-12-17 07:36:28','2026-12-17 07:36:28'),(95,'car_search','model',103,NULL,'2026-12-17 07:36:28','2026-12-17 07:36:28'),(96,'car_search','model',70,NULL,'2026-12-17 07:36:28','2026-12-17 07:36:28'),(97,'car_search','model',11,NULL,'2026-12-17 07:36:28','2026-12-17 07:36:28'),(98,'model_detail','model',104,NULL,'2026-12-17 07:36:40','2026-12-17 07:36:40'),(99,'model_detail','model',105,NULL,'2026-12-17 07:41:47','2026-12-17 07:41:47'),(100,'car_search','search',0,NULL,'2026-12-18 08:24:59','2026-12-18 08:24:59'),(101,'car_search','model',105,NULL,'2026-12-18 08:24:59','2026-12-18 08:24:59'),(102,'car_search','model',104,NULL,'2026-12-18 08:24:59','2026-12-18 08:24:59'),(103,'car_search','model',103,NULL,'2026-12-18 08:24:59','2026-12-18 08:24:59'),(104,'car_search','model',70,NULL,'2026-12-18 08:24:59','2026-12-18 08:24:59'),(105,'car_search','model',11,NULL,'2026-12-18 08:24:59','2026-12-18 08:24:59'),(106,'model_detail','model',70,NULL,'2026-12-18 08:29:01','2026-12-18 08:29:01'),(107,'station_recommendation','search',0,NULL,'2026-12-18 08:29:55','2026-12-18 08:29:55'),(108,'station_recommendation','search',0,NULL,'2026-12-18 08:30:27','2026-12-18 08:30:27'),(109,'station_recommendation','search',0,NULL,'2026-12-18 08:32:09','2026-12-18 08:32:09'),(110,'service_provider_search','search',0,NULL,'2026-12-18 08:32:29','2026-12-18 08:32:29'),(111,'service_provider_search','service_provider',12,NULL,'2026-12-18 08:32:29','2026-12-18 08:32:29'),(112,'service_provider_search','service_provider',68,NULL,'2026-12-18 08:32:29','2026-12-18 08:32:29'),(113,'service_provider_search','search',0,NULL,'2026-12-18 08:33:33','2026-12-18 08:33:33'),(114,'service_provider_search','service_provider',12,NULL,'2026-12-18 08:33:33','2026-12-18 08:33:33'),(115,'service_provider_search','service_provider',68,NULL,'2026-12-18 08:33:33','2026-12-18 08:33:33'),(116,'service_provider_search','search',0,'صنعاء','2026-12-18 08:33:41','2026-12-18 08:33:41'),(117,'service_provider_search','search',0,'صنعاء','2026-12-18 08:33:52','2026-12-18 08:33:52'),(118,'service_provider_search','search',0,NULL,'2026-12-18 08:33:55','2026-12-18 08:33:55'),(119,'service_provider_search','search',0,NULL,'2026-12-18 08:33:59','2026-12-18 08:33:59');
/*!40000 ALTER TABLE `report_events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `service_providers`
--

DROP TABLE IF EXISTS `service_providers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `service_providers` (
  `user_id` bigint(20) unsigned NOT NULL,
  `service_provider_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `service_type` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `provider_subtype` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `notification_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`notification_preferences`)),
  `settings_initialized` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `service_providers_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `verified_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `service_providers`
--

LOCK TABLES `service_providers` WRITE;
/*!40000 ALTER TABLE `service_providers` DISABLE KEYS */;
INSERT INTO `service_providers` VALUES (12,'active','facility','workshop_owner',1,NULL,0),(61,'inactive','facility','workshop_owner',1,NULL,0),(68,'active','facility','workshop_owner',1,'{\"reviews\":true,\"account\":true,\"offers\":true}',1);
/*!40000 ALTER TABLE `service_providers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `sessions` (
  `id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_agent` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `payload` longtext COLLATE utf8mb4_unicode_ci NOT NULL,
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
INSERT INTO `sessions` VALUES ('3szJMyrT7Ktuk6uLCsNYx6QUGaWfrPZSzRKp7Y3p',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Microsoft Windows 10.0.22631; ar-YE) PowerShell/7.7.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoicFBibHlwanZ1dUx2UjdvYjlveUxsMjlCdzB0QXJEcnMxb0ZwbGlaSCI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo2NDoiM2NjYTQxN2JlOTJkMjZlMWU2OWJhZDFhNDI4YzRlMmYyZmVmMmVkZWUxM2UzNGQwM2Q2ZGZkNmQ5MDk4ZTk4YSI7fX1zOjM6InVybCI7YToxOntzOjg6ImludGVuZGVkIjtzOjM1OiJodHRwOi8vMTI3LjAuMC4xOjgwMjEvYWRtaW4vcmVwb3J0cyI7fXM6OToiX3ByZXZpb3VzIjthOjI6e3M6MzoidXJsIjtzOjM1OiJodHRwOi8vMTI3LjAuMC4xOjgwMjEvYWRtaW4vcmVwb3J0cyI7czo1OiJyb3V0ZSI7czoxOToiYWRtaW4ucmVwb3J0cy5pbmRleCI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797436857),('AOo9k1SZOGnFFSWdaLpm8RblDpzDwJTACMqV3ruZ',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','YTo2OntzOjY6Il90b2tlbiI7czo0MDoielpEd0FOWDdkUEh4OWhPMDVVQ3dpaGRCbW9XbjUweUZyWGY2QmtnTCI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo0MDoiTFhac1pmdnNDNkVvUDVUY1FGbWc4YUpRdG5FUllUcWx0S2FWYXlicCI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czo1MDoiaHR0cDovLzEyNy4wLjAuMTo4MDIxL2FkbWluL2FjdGl2aXR5LW5vdGlmaWNhdGlvbnMiO3M6NToicm91dGUiO3M6MzQ6ImFkbWluLmFjdGl2aXR5LW5vdGlmaWNhdGlvbnMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiJjZGRhM2FmYmE0NDIzNTg4YTNjN2ViMmE2YWNjNmViMmMzOTJiZDdiZTdjYTE3ODM1OTI5OGVhYTYyYTAxMjJiIjt9',1797597472),('Au5FsfMMdDWzpe462yX1UCHgXqVJshcdbWCJvqa1',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Microsoft Windows 10.0.22631; ar-YE) PowerShell/7.7.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiZHZHOUNNYjBZcUhOVmlSdU5paXpqdTVPU1dhY2FDRTJMa0pIMndHeiI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo2NDoiOGU0YjczY2U3OWJjYjE3NTAxZThiNTUxMDUyZWJlOWM2OWY4NWJlZWQ0ZDU0MGU4ZTljYWNhMmRkMzQyYTg3MCI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czozMzoiaHR0cDovLzEyNy4wLjAuMTo4MDIxL2FkbWluL2xvZ2luIjtzOjU6InJvdXRlIjtzOjExOiJhZG1pbi5sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797436790),('GQJ1vZHpO4cbbqgB0Cg3DHBg58y7zgITb4DNb8n9',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Microsoft Windows 10.0.22631; ar-YE) PowerShell/7.7.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiaUQwbkZDYW02UklSaGNCajM1cHRGZHJaWVYwQWxTMDhvZW9hcHBsNCI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo2NDoiZDBlZGM0NDg4NTAyMDQ5NTRkYWZjOWFiZDY4ODBmZWJiMDQ5NmU4MDBmOTAyZTg0MzMzYzIxYzc3ZGE3MTNkNiI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czozMzoiaHR0cDovLzEyNy4wLjAuMTo4MDIxL2FkbWluL2xvZ2luIjtzOjU6InJvdXRlIjtzOjExOiJhZG1pbi5sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797436721),('h7J1Rql4wtL8LSR8MR3c1iWJnvIbCJhg44QBx4hc',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','YTo2OntzOjY6Il90b2tlbiI7czo0MDoiRHFDajRiS3BDRzRYR1RiMVZJa1FmMmk5M2lHRzRRUm5ZcklwMzRWNCI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo0MDoiVXY2ME1jMzdtblh1eGpZRU9hVHpTeUxaT1RHYnpOQnpkMUtBTnRSRiI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czo1MDoiaHR0cDovLzEyNy4wLjAuMTo4MDIxL2FkbWluL2FjdGl2aXR5LW5vdGlmaWNhdGlvbnMiO3M6NToicm91dGUiO3M6MzQ6ImFkbWluLmFjdGl2aXR5LW5vdGlmaWNhdGlvbnMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjUwOiJsb2dpbl93ZWJfNTliYTM2YWRkYzJiMmY5NDAxNTgwZjAxNGM3ZjU4ZWE0ZTMwOTg5ZCI7aToxO3M6MTc6InBhc3N3b3JkX2hhc2hfd2ViIjtzOjY0OiJjZGRhM2FmYmE0NDIzNTg4YTNjN2ViMmE2YWNjNmViMmMzOTJiZDdiZTdjYTE3ODM1OTI5OGVhYTYyYTAxMjJiIjt9',1797504311),('IgbJeZF1KmLCWqtZNGT5ZUJLom5ScMWwaQS78Bhh',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','YTo0OntzOjY6Il90b2tlbiI7czo0MDoiYW5vQ25KRHF3ZWtCcFZWMDJlM3BMYko3MDV4TGo3UXBDcjZCNGhZTiI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo2NDoiMzQzMGEyODljOWYxZThhODNmNjQ0NzcwYjM0NDg3MTZiYzc4NThkNGVlOTVlY2ZhNWQzMTVhMWM3M2Q2MzI4ZCI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czozMzoiaHR0cDovLzEyNy4wLjAuMTo4MDIxL2FkbWluL2xvZ2luIjtzOjU6InJvdXRlIjtzOjExOiJhZG1pbi5sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fX0=',1797594402),('m3NuDJfMLyOqvP8oxfJlV4xjmoIHni0HDb9vv2gq',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Microsoft Windows 10.0.22631; ar-YE) PowerShell/7.6.9','YTo0OntzOjY6Il90b2tlbiI7czo0MDoidjM3THJURmdmSnUyU0RhdENNdXlYaExudXEzVW9KRGpTWGFvT1ZZNiI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo2NDoiYjFjNjY3ODQ2NjM4ODliYTQzNmJiMDFkN2JjYjNiMTVlM2NlYjYyOGFlMTg3NDRhOTMwZTc1OTA3YjNjNjI4MCI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czoyMToiaHR0cDovLzEyNy4wLjAuMTo4MDIxIjtzOjU6InJvdXRlIjtOO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX19',1797487943),('w3SNgS1I6h9WjyCTQ1heDPUv5ayAjDrN5XBswRdl',NULL,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0','YTo1OntzOjY6Il90b2tlbiI7czo0MDoibVNlWnIwYVYxQnNHMkhNVUluTXMwbTFMRXNRQlhoUEkweFQwRjVzbCI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo2NDoiNzNlOWE0ODIzOTY0OTZjNmI4YjViZTc4NjRmZGE4ODJiMTVjNDI0NTBmMmFkNDY4YzNkNTY3ZjkyYTVjODNhNyI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czozMzoiaHR0cDovLzEyNy4wLjAuMTo4MDIxL2FkbWluL2xvZ2luIjtzOjU6InJvdXRlIjtzOjExOiJhZG1pbi5sb2dpbiI7fXM6NjoiX2ZsYXNoIjthOjI6e3M6Mzoib2xkIjthOjA6e31zOjM6Im5ldyI7YTowOnt9fXM6MzoidXJsIjthOjE6e3M6ODoiaW50ZW5kZWQiO3M6MzU6Imh0dHA6Ly8xMjcuMC4wLjE6ODAyMS9hZG1pbi9yZXBvcnRzIjt9fQ==',1797436556),('ZVeM7Pm0g1gIxxE5BYk4GIJvUSMNRVP7GbOLimNZ',1,'127.0.0.1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/159.0.0.0 Safari/537.36 Edg/159.0.0.0','YTo3OntzOjY6Il90b2tlbiI7czo0MDoiWFVyTWtPa2d2ZVpkVjRScko5dkRiVTNPRzhCb0tWY2R4ZmcyUkl2USI7czo4OiJmaWxhbWVudCI7YToxOntzOjEzOiJub3RpZmljYXRpb25zIjthOjE6e3M6NzoibWFpbGJveCI7czo0MDoiS1BwWVNXYUdHeTZDN2tBVnROVHkySlpzRU1aOVlndUN6dktBamI0QSI7fX1zOjk6Il9wcmV2aW91cyI7YToyOntzOjM6InVybCI7czo1MDoiaHR0cDovLzEyNy4wLjAuMTo4MDIxL2FkbWluL2FjdGl2aXR5LW5vdGlmaWNhdGlvbnMiO3M6NToicm91dGUiO3M6MzQ6ImFkbWluLmFjdGl2aXR5LW5vdGlmaWNhdGlvbnMuaW5kZXgiO31zOjY6Il9mbGFzaCI7YToyOntzOjM6Im9sZCI7YTowOnt9czozOiJuZXciO2E6MDp7fX1zOjM6InVybCI7YTowOnt9czo1MDoibG9naW5fd2ViXzU5YmEzNmFkZGMyYjJmOTQwMTU4MGYwMTRjN2Y1OGVhNGUzMDk4OWQiO2k6MTtzOjE3OiJwYXNzd29yZF9oYXNoX3dlYiI7czo2NDoiY2RkYTNhZmJhNDQyMzU4OGEzYzdlYjJhNmFjYzZlYjJjMzkyYmQ3YmU3Y2ExNzgzNTkyOThlYWE2MmEwMTIyYiI7fQ==',1797489309);
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `showroom_documents`
--

DROP TABLE IF EXISTS `showroom_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `showroom_documents` (
  `showroom_document_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `showroom_id` bigint(20) unsigned NOT NULL,
  `document_type` varchar(60) COLLATE utf8mb4_unicode_ci NOT NULL,
  `file_path` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `original_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`showroom_document_id`),
  KEY `showroom_documents_showroom_id_document_type_index` (`showroom_id`,`document_type`),
  CONSTRAINT `showroom_documents_showroom_id_foreign` FOREIGN KEY (`showroom_id`) REFERENCES `showrooms` (`showroom_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `showroom_documents`
--

LOCK TABLES `showroom_documents` WRITE;
/*!40000 ALTER TABLE `showroom_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `showroom_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `showrooms`
--

DROP TABLE IF EXISTS `showrooms`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `showrooms` (
  `showroom_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `showroom_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `showroom_location` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `commercial_registration_number` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `showroom_address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `review_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `is_available` tinyint(1) NOT NULL DEFAULT 1,
  `rejection_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `showroom_phone` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `license_number` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `image_path` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`showroom_id`),
  KEY `showrooms_user_id_foreign` (`user_id`),
  CONSTRAINT `showrooms_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `car_dealers` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `showrooms`
--

LOCK TABLES `showrooms` WRITE;
/*!40000 ALTER TABLE `showrooms` DISABLE KEYS */;
INSERT INTO `showrooms` VALUES (3,'Malak','clnexnlwnoxeno','jwbxqblxbwk','clnexnlwnoxeno',87,'pending',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL),(4,'الراعبي','gus3guueghiwhis','bueyudgebjh3di','gus3guueghiwhis',88,'approved',1,NULL,'2026-12-04 16:05:03','+967779116525',NULL,NULL,NULL,NULL),(5,'الحزمي','حارة الحضائر','نقنبميمينن','حارة الحضائر',88,'approved',1,NULL,'2026-12-05 07:23:56','+967779116525',NULL,NULL,NULL,'dealer-showrooms/5/BDd5VxGneKizwEq932eXxCZ3imjpjLq7IOZoWw2P.jpg'),(6,'جدتي','صنعاء','تصمرتصماهرصمةبتمصبت','صنعاء',248,'pending',1,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `showrooms` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `station_bookings`
--

DROP TABLE IF EXISTS `station_bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `station_bookings` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `booking_reference` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer_id` bigint(20) unsigned NOT NULL,
  `station_id` bigint(20) unsigned NOT NULL,
  `charger_id` bigint(20) unsigned NOT NULL,
  `start_time` datetime NOT NULL,
  `end_time` datetime NOT NULL,
  `duration_minutes` int(10) unsigned NOT NULL,
  `estimated_kwh` decimal(10,2) DEFAULT NULL,
  `total_amount` decimal(12,2) NOT NULL,
  `status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `cancellation_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notes` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `station_bookings_booking_reference_unique` (`booking_reference`),
  KEY `station_bookings_overlap_lookup` (`station_id`,`status`,`start_time`,`end_time`),
  KEY `station_bookings_customer_id_foreign` (`customer_id`),
  KEY `station_bookings_station_id_charger_id_foreign` (`station_id`,`charger_id`),
  CONSTRAINT `station_bookings_customer_id_foreign` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `station_bookings_station_id_charger_id_foreign` FOREIGN KEY (`station_id`, `charger_id`) REFERENCES `chargers` (`station_id`, `charger_id`) ON DELETE CASCADE,
  CONSTRAINT `station_bookings_station_id_foreign` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `station_bookings`
--

LOCK TABLES `station_bookings` WRITE;
/*!40000 ALTER TABLE `station_bookings` DISABLE KEYS */;
/*!40000 ALTER TABLE `station_bookings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `station_documents`
--

DROP TABLE IF EXISTS `station_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `station_documents` (
  `station_document_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `station_id` bigint(20) unsigned NOT NULL,
  `document_type` varchar(120) COLLATE utf8mb4_unicode_ci NOT NULL,
  `document_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `document_link` varchar(2048) COLLATE utf8mb4_unicode_ci NOT NULL,
  `review_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `submission_date` date NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`station_document_id`),
  KEY `station_documents_station_id_review_status_index` (`station_id`,`review_status`),
  CONSTRAINT `station_documents_station_id_foreign` FOREIGN KEY (`station_id`) REFERENCES `stations` (`station_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `station_documents`
--

LOCK TABLES `station_documents` WRITE;
/*!40000 ALTER TABLE `station_documents` DISABLE KEYS */;
/*!40000 ALTER TABLE `station_documents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `station_owner_branches`
--

DROP TABLE IF EXISTS `station_owner_branches`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `station_owner_branches` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `owner_id` bigint(20) unsigned NOT NULL,
  `branch_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `station_owner_branches_owner_id_foreign` (`owner_id`),
  CONSTRAINT `station_owner_branches_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `station_owners` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `station_owner_branches`
--

LOCK TABLES `station_owner_branches` WRITE;
/*!40000 ALTER TABLE `station_owner_branches` DISABLE KEYS */;
/*!40000 ALTER TABLE `station_owner_branches` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `station_owners`
--

DROP TABLE IF EXISTS `station_owners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `station_owners` (
  `user_id` bigint(20) unsigned NOT NULL,
  `facility_name` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `facility_type` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `city` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `commercial_register` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `latitude` decimal(10,7) DEFAULT NULL,
  `longitude` decimal(10,7) DEFAULT NULL,
  `facility_image` varchar(255) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `notification_preferences` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`notification_preferences`)),
  PRIMARY KEY (`user_id`),
  CONSTRAINT `station_owners_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `verified_users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `station_owners`
--

LOCK TABLES `station_owners` WRITE;
/*!40000 ALTER TABLE `station_owners` DISABLE KEYS */;
INSERT INTO `station_owners` VALUES (3,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `station_owners` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stations`
--

DROP TABLE IF EXISTS `stations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stations` (
  `station_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `station_name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `charger_count` int(10) unsigned NOT NULL,
  `station_image` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `latitude` decimal(10,7) NOT NULL,
  `longitude` decimal(10,7) NOT NULL,
  `contact_number` varchar(20) COLLATE utf8mb4_unicode_ci NOT NULL,
  `opening_time` time NOT NULL,
  `closing_time` time NOT NULL,
  `station_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL,
  `owner_id` bigint(20) unsigned NOT NULL,
  `admin_id` bigint(20) unsigned DEFAULT NULL,
  `review_status` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'not_submitted',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  `city` varchar(120) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  PRIMARY KEY (`station_id`),
  KEY `stations_owner_id_foreign` (`owner_id`),
  KEY `stations_admin_id_foreign` (`admin_id`),
  CONSTRAINT `stations_admin_id_foreign` FOREIGN KEY (`admin_id`) REFERENCES `admins` (`admin_id`) ON DELETE SET NULL,
  CONSTRAINT `stations_owner_id_foreign` FOREIGN KEY (`owner_id`) REFERENCES `station_owners` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stations`
--

LOCK TABLES `stations` WRITE;
/*!40000 ALTER TABLE `stations` DISABLE KEYS */;
INSERT INTO `stations` VALUES (1,'malak station','صنعاء - شارع الزبيري',1,'stations/malak-station-test.jpg',15.3694000,44.1910000,'770000000','06:30:00','12:48:00','active',3,NULL,'approved',NULL,NULL,NULL);
/*!40000 ALTER TABLE `stations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `user_notifications`
--

DROP TABLE IF EXISTS `user_notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `user_notifications` (
  `user_id` bigint(20) unsigned NOT NULL,
  `notification_id` bigint(20) unsigned NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`,`notification_id`),
  KEY `user_notifications_notification_id_foreign` (`notification_id`),
  CONSTRAINT `user_notifications_notification_id_foreign` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`) ON DELETE CASCADE,
  CONSTRAINT `user_notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_notifications`
--

LOCK TABLES `user_notifications` WRITE;
/*!40000 ALTER TABLE `user_notifications` DISABLE KEYS */;
INSERT INTO `user_notifications` VALUES (1,14,0,NULL),(1,15,0,NULL),(1,172,0,NULL),(1,180,0,NULL),(1,266,0,NULL),(1,344,0,NULL),(1,361,0,NULL),(1,407,0,NULL),(1,408,0,NULL),(1,422,0,NULL),(1,424,0,NULL),(1,426,0,NULL),(1,428,0,NULL),(1,430,0,NULL),(1,433,0,NULL),(1,435,0,NULL),(1,436,0,NULL),(1,439,0,NULL),(1,441,0,NULL),(12,6,0,NULL),(12,17,0,NULL),(12,18,0,NULL),(12,77,0,NULL),(12,78,0,NULL),(12,115,0,NULL),(61,116,0,NULL),(61,190,0,NULL),(68,135,0,NULL),(68,179,0,NULL),(68,181,0,NULL),(68,425,0,NULL),(68,429,0,NULL),(87,188,0,NULL),(88,189,0,NULL),(88,191,0,NULL),(88,333,0,NULL),(88,345,0,NULL),(88,360,0,NULL),(88,362,0,NULL),(88,409,0,NULL),(88,421,0,NULL),(88,423,0,NULL),(88,427,0,NULL),(88,431,0,NULL),(88,434,0,NULL),(88,437,0,NULL),(88,438,0,NULL),(88,440,0,NULL),(88,442,0,NULL),(248,432,0,NULL);
/*!40000 ALTER TABLE `user_notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `otp_code` varchar(6) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `otp_expires_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `remember_token` varchar(100) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `phone` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `user_type` varchar(30) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `status` varchar(20) COLLATE utf8mb4_unicode_ci DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  KEY `users_otp_expires_at_index` (`otp_expires_at`)
) ENGINE=InnoDB AUTO_INCREMENT=249 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Admin','admin@evyemen.com',NULL,NULL,NULL,'$2y$12$bXO3WiAbrIK0gLtNb8Cp9e7xPlpMj8bjOGTaYozvuJHCp4673nEXK',NULL,'2026-11-11 05:07:14','2026-11-20 15:27:17','+967 779 113 697','admin','active'),(3,'مالك محطة تجريبي','station.owner.test@example.com',NULL,NULL,NULL,'$2y$12$7jRmTctAYI.yC84j0t3iLuhxOs4wt/Lz1QtsCCVfhZBUhyibPdy6W',NULL,'2026-11-21 13:37:57','2026-11-26 15:18:36',NULL,'station_owner','active'),(6,'Hoor','hoor123@gmail.com',NULL,NULL,NULL,'$2y$12$gs2WyQ9FgEEBByqHNW2lnOo/y00TCfhycz5GfTY1uG.USHoz9kfiq',NULL,'2026-12-02 04:39:35','2026-12-02 04:39:35','789654123','customer','active'),(7,'Amal','amal.shehab.des@gmail.com','2026-12-02 06:19:44',NULL,NULL,'$2y$12$QL/Q5sjjYhf16LZd7j6LXeKJXlSEKKlkTBqeRdFIwFOPWVJMM/XWS',NULL,'2026-12-02 06:19:17','2026-12-02 06:19:44','780298488','customer','active'),(12,'Malak ameen noman Alhazmi','malak@gmail.com',NULL,NULL,NULL,'$2y$12$WBAyU7mlVYYUItIM.KdNy.sy1g02JG8DhmPhOQXMAtiRaGbfsz.DW',NULL,'2026-11-28 18:18:10','2026-11-28 18:18:10','+967779569217','service_provider','active'),(61,'malakrjjfkfjtkfktk','badajdkt@gmail.com',NULL,NULL,NULL,'$2y$12$hATYcJ7GOKIyWdAvcbeFwOVtSkDQW9HA8/QU.1GyQgURcH74dZoP2',NULL,'2026-11-30 06:49:10','2026-11-30 06:49:10','+967779113697','service_provider','active'),(68,'الراعبي','klawdhmar@gmail.com','2026-11-30 09:01:13',NULL,NULL,'$2y$12$XDhVbrLLo6o8N5xgCcG5A.c7hh/uu.X0QjrX4fE5849UYzbRaC0Gu',NULL,'2026-11-30 08:29:32','2026-12-18 08:43:09','+967779116544','service_provider','active'),(87,'Malak','24160003@su.edu.ye',NULL,NULL,NULL,'$2y$12$aH/Oo3dCb2CdAkZBzeIwn.l/c8ZXeKc1NaIGMyja5W8rbImlfnMiW',NULL,'2026-11-30 16:01:13','2026-11-30 16:01:13','+967778112999','car_dealer','active'),(88,'الراعبي','cardealerttkkikk@gmail.com','2026-12-01 07:40:29',NULL,NULL,'$2y$12$6KbBVSF0wxTkHn..cxE.lu4ofbUwdAB95ysCWf6zPcLoDJHnq0XSu',NULL,'2026-11-30 17:46:16','2026-12-02 08:31:09','+967779116525','car_dealer','active'),(248,'جدتي','gidaakiki@gmail.com',NULL,NULL,NULL,'$2y$12$mVnWmIVHemKjCIYVmFsGXu21w1n9ubBew52m6eLQjsUWr2u5egBTW',NULL,'2026-12-03 17:37:29','2026-12-03 17:37:29','+967782525116','car_dealer','active');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `verified_users`
--

DROP TABLE IF EXISTS `verified_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `verified_users` (
  `user_id` bigint(20) unsigned NOT NULL,
  `request_status` varchar(30) COLLATE utf8mb4_unicode_ci NOT NULL DEFAULT 'pending',
  `rejection_reason` text COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `reviewed_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `verified_users_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `verified_users`
--

LOCK TABLES `verified_users` WRITE;
/*!40000 ALTER TABLE `verified_users` DISABLE KEYS */;
INSERT INTO `verified_users` VALUES (3,'approved',NULL,NULL),(12,'approved',NULL,'2026-11-28 18:26:52'),(61,'rejected','لاتلاىىىىىى','2026-11-30 06:58:41'),(68,'approved',NULL,'2026-11-30 13:06:01'),(87,'approved',NULL,'2026-11-30 17:36:42'),(88,'approved',NULL,'2026-11-30 19:15:27'),(248,'approved',NULL,'2026-12-03 17:38:47');
/*!40000 ALTER TABLE `verified_users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `wallet_transactions`
--

DROP TABLE IF EXISTS `wallet_transactions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `wallet_transactions` (
  `transaction_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `wallet_id` bigint(20) unsigned DEFAULT NULL,
  `account_type` varchar(32) COLLATE utf8mb4_unicode_ci NOT NULL,
  `account_id` bigint(20) unsigned DEFAULT NULL,
  `booking_id` bigint(20) unsigned DEFAULT NULL,
  `payment_id` bigint(20) unsigned DEFAULT NULL,
  `transaction_type` varchar(40) COLLATE utf8mb4_unicode_ci NOT NULL,
  `amount` decimal(14,2) NOT NULL,
  `balance_before` decimal(14,2) DEFAULT NULL,
  `balance_after` decimal(14,2) DEFAULT NULL,
  `reserved_before` decimal(14,2) DEFAULT NULL,
  `reserved_after` decimal(14,2) DEFAULT NULL,
  `idempotency_key` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `reference_number` varchar(40) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `description` varchar(180) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  `original_amount` decimal(14,2) DEFAULT NULL,
  `original_currency` char(3) COLLATE utf8mb4_unicode_ci DEFAULT NULL,
  `exchange_rate_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`transaction_id`),
  UNIQUE KEY `wallet_transactions_idempotency_key_unique` (`idempotency_key`),
  KEY `wallet_transactions_wallet_id_index` (`wallet_id`),
  KEY `wallet_transactions_booking_id_index` (`booking_id`),
  KEY `wallet_transactions_payment_id_index` (`payment_id`),
  CONSTRAINT `wallet_transactions_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE SET NULL,
  CONSTRAINT `wallet_transactions_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`payment_id`) ON DELETE SET NULL,
  CONSTRAINT `wallet_transactions_wallet_id_foreign` FOREIGN KEY (`wallet_id`) REFERENCES `customer_wallets` (`wallet_id`)
) ENGINE=InnoDB AUTO_INCREMENT=26 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `wallet_transactions`
--

LOCK TABLES `wallet_transactions` WRITE;
/*!40000 ALTER TABLE `wallet_transactions` DISABLE KEYS */;
INSERT INTO `wallet_transactions` VALUES (1,1,'customer',7,NULL,NULL,'demo_topup',500000.00,0.00,500000.00,0.00,0.00,'topup:dfbfe0f9-9e8e-4401-88b5-df2047b17fcb',NULL,'شحن محفظة تجريبية','2026-12-17 03:42:36','2026-12-17 03:42:36',500000.00,'USD',NULL),(2,1,'customer',7,1,1,'reservation',1775.70,500000.00,500000.00,0.00,1775.70,'reserve:1','EVY-261217-5KE4K4WQYM','حجز مؤقت لعربون تجريبي','2026-12-17 03:44:50','2026-12-17 03:44:50',950000.00,'YER',1),(3,1,'customer',7,1,1,'reservation_failed',0.00,500000.00,500000.00,1775.70,0.00,'release:1','EVY-261217-5KE4K4WQYM','تحرير العربون التجريبي المحجوز','2026-12-17 03:46:12','2026-12-17 03:46:12',950000.00,'YER',1),(4,1,'customer',7,2,2,'reservation',1588.79,500000.00,500000.00,0.00,1588.79,'reserve:2','EVY-261217-GQAO909SEV','حجز مؤقت لعربون تجريبي','2026-12-17 05:32:36','2026-12-17 05:32:36',850000.00,'YER',1),(5,1,'customer',7,2,2,'reservation_failed',0.00,500000.00,500000.00,1588.79,0.00,'release:2','EVY-261217-GQAO909SEV','تحرير العربون التجريبي المحجوز','2026-12-17 05:33:14','2026-12-17 05:33:14',850000.00,'YER',1),(6,1,'customer',7,3,3,'reservation',1588.79,500000.00,500000.00,0.00,1588.79,'reserve:3','EVY-261217-DFRGPADST2','حجز مؤقت لعربون تجريبي','2026-12-17 05:33:44','2026-12-17 05:33:44',850000.00,'YER',1),(7,1,'customer',7,4,4,'reservation',252.34,500000.00,500000.00,1588.79,1841.13,'reserve:4','EVY-261217-VR1CIDGFO5','حجز مؤقت لعربون تجريبي','2026-12-17 05:35:22','2026-12-17 05:35:22',135000.00,'YER',1),(8,1,'customer',7,3,3,'reservation_expired',0.00,500000.00,500000.00,1841.13,252.34,'release:3','EVY-261217-DFRGPADST2','تحرير العربون التجريبي المحجوز','2026-12-17 06:26:39','2026-12-17 06:26:39',850000.00,'YER',1),(9,1,'customer',7,4,4,'reservation_expired',0.00,500000.00,500000.00,252.34,0.00,'release:4','EVY-261217-VR1CIDGFO5','تحرير العربون التجريبي المحجوز','2026-12-17 06:26:39','2026-12-17 06:26:39',135000.00,'YER',1),(10,1,'customer',7,5,5,'reservation',1588.79,500000.00,500000.00,0.00,1588.79,'reserve:5','EVY-261217-JAHSWFL1HN','حجز مؤقت لعربون تجريبي','2026-12-17 06:26:42','2026-12-17 06:26:42',850000.00,'YER',1),(11,1,'customer',7,5,5,'reservation_expired',0.00,500000.00,500000.00,1588.79,0.00,'release:5','EVY-261217-JAHSWFL1HN','تحرير العربون التجريبي المحجوز','2026-12-17 06:36:27','2026-12-17 06:36:27',850000.00,'YER',1),(12,1,'customer',7,6,6,'reservation',1775.70,500000.00,500000.00,0.00,1775.70,'reserve:6','EVY-261217-H7X1I0XEPX','حجز مؤقت لعربون تجريبي','2026-12-17 06:43:11','2026-12-17 06:43:11',950000.00,'YER',1),(13,1,'customer',7,6,6,'reservation_failed',0.00,500000.00,500000.00,1775.70,0.00,'release:6','EVY-261217-H7X1I0XEPX','تحرير العربون التجريبي المحجوز','2026-12-17 06:46:02','2026-12-17 06:46:02',950000.00,'YER',1),(14,1,'customer',7,7,7,'reservation',1775.70,500000.00,500000.00,0.00,1775.70,'reserve:7','EVY-261217-IB7W49AXCD','حجز مؤقت لعربون تجريبي','2026-12-17 06:49:59','2026-12-17 06:49:59',950000.00,'YER',1),(15,1,'customer',7,7,7,'reservation_failed',0.00,500000.00,500000.00,1775.70,0.00,'release:7','EVY-261217-IB7W49AXCD','تحرير العربون التجريبي المحجوز','2026-12-17 06:50:11','2026-12-17 06:50:11',950000.00,'YER',1),(16,1,'customer',7,8,8,'reservation',1775.70,500000.00,500000.00,0.00,1775.70,'reserve:8','EVY-261217-LWN0QEZNSB','حجز مؤقت لعربون تجريبي','2026-12-17 06:50:23','2026-12-17 06:50:23',950000.00,'YER',1),(17,1,'customer',7,8,8,'reservation_expired',0.00,500000.00,500000.00,1775.70,0.00,'release:8','EVY-261217-LWN0QEZNSB','تحرير العربون التجريبي المحجوز','2026-12-17 07:36:40','2026-12-17 07:36:40',950000.00,'YER',1),(18,1,'customer',7,9,9,'reservation',1775.70,500000.00,500000.00,0.00,1775.70,'reserve:9','EVY-261217-TJWOKA98NO','حجز مؤقت لعربون تجريبي','2026-12-17 07:36:43','2026-12-17 07:36:43',950000.00,'YER',1),(19,1,'customer',7,9,9,'booking_capture',-1775.70,500000.00,498224.30,1775.70,0.00,'capture:9','EVY-261217-TJWOKA98NO','خصم عربون تجريبي بعد التحقق','2026-12-17 07:37:10','2026-12-17 07:37:10',950000.00,'YER',1),(20,NULL,'platform',NULL,9,9,'commission_simulated',26.64,NULL,NULL,NULL,NULL,'commission:9','EVY-261217-TJWOKA98NO','عمولة تجريبية غير محصلة','2026-12-17 07:37:10','2026-12-17 07:37:10',950000.00,'YER',1),(21,NULL,'dealer_receivable',88,9,9,'dealer_receivable_simulated',1749.06,NULL,NULL,NULL,NULL,'dealer:9','EVY-261217-TJWOKA98NO','مستحق تجريبي للوكيل غير محصل','2026-12-17 07:37:10','2026-12-17 07:37:10',950000.00,'YER',1),(22,1,'customer',7,10,10,'reservation',1588.79,498224.30,498224.30,0.00,1588.79,'reserve:10','EVY-261217-CNMQ8PVHVM','حجز مؤقت لعربون تجريبي','2026-12-17 07:41:52','2026-12-17 07:41:52',850000.00,'YER',1),(23,1,'customer',7,10,10,'booking_capture',-1588.79,498224.30,496635.51,1588.79,0.00,'capture:10','EVY-261217-CNMQ8PVHVM','خصم عربون تجريبي بعد التحقق','2026-12-17 07:42:29','2026-12-17 07:42:29',850000.00,'YER',1),(24,NULL,'platform',NULL,10,10,'commission_simulated',23.83,NULL,NULL,NULL,NULL,'commission:10','EVY-261217-CNMQ8PVHVM','عمولة تجريبية غير محصلة','2026-12-17 07:42:29','2026-12-17 07:42:29',850000.00,'YER',1),(25,NULL,'dealer_receivable',88,10,10,'dealer_receivable_simulated',1564.96,NULL,NULL,NULL,NULL,'dealer:10','EVY-261217-CNMQ8PVHVM','مستحق تجريبي للوكيل غير محصل','2026-12-17 07:42:29','2026-12-17 07:42:29',850000.00,'YER',1);
/*!40000 ALTER TABLE `wallet_transactions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'ev_yemen'
--

--
-- Dumping routines for database 'ev_yemen'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-18 15:38:49
