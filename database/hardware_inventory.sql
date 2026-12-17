-- ------------------------------------------------------------------
-- Computer Hardware Inventory Management System
-- Database: hardware_inventory (MySQL 8.0, utf8mb4)
--
-- Contains the full table structure and SAFE SAMPLE DATA only:
--   * 3 demo accounts (admin / staff / user @example.com)
--   * hardware categories, products, assets and product images
--   * migration history (so `php spark migrate` does not re-run)
-- No real customers, orders, payments, bank accounts or logs.
-- See database/README.md for import instructions.
-- ------------------------------------------------------------------


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!50503 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*!40111 SET @OLD_SQL_NOTES=@@SQL_NOTES, SQL_NOTES=0 */;
DROP TABLE IF EXISTS `asset_assignments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_assignments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `assigned_by` int unsigned NOT NULL,
  `assigned_date` datetime NOT NULL,
  `expected_return_date` datetime DEFAULT NULL,
  `actual_return_date` datetime DEFAULT NULL,
  `assignment_status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Assigned',
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `asset_assignments_user_id_foreign` (`user_id`),
  KEY `asset_assignments_assigned_by_foreign` (`assigned_by`),
  KEY `asset_id_assignment_status` (`asset_id`,`assignment_status`),
  CONSTRAINT `asset_assignments_asset_id_foreign` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `asset_assignments_assigned_by_foreign` FOREIGN KEY (`assigned_by`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `asset_assignments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `asset_assignments` WRITE;
/*!40000 ALTER TABLE `asset_assignments` DISABLE KEYS */;
/*!40000 ALTER TABLE `asset_assignments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `asset_images`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `asset_images` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_id` int unsigned NOT NULL,
  `path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `sort_order` int unsigned NOT NULL DEFAULT '0',
  `created_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `asset_id_sort_order` (`asset_id`,`sort_order`),
  CONSTRAINT `asset_images_asset_id_foreign` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=89 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `asset_images` WRITE;
/*!40000 ALTER TABLE `asset_images` DISABLE KEYS */;
INSERT INTO `asset_images` VALUES (23,2,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-14 14:25:45','2026-12-15 09:21:39'),(24,7,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-14 15:07:05','2026-12-14 15:17:45'),(25,8,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-14 15:10:26','2026-12-15 09:17:12'),(38,68,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(39,69,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(40,70,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(41,71,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(42,72,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(43,73,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(44,74,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(45,75,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(46,76,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(47,98,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',1,0,1,'2026-12-15 10:09:08','2026-12-15 10:09:08'),(65,106,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 10:21:41','2026-12-15 10:21:41'),(66,107,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 10:21:41','2026-12-15 10:21:41'),(67,108,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 10:21:41','2026-12-15 10:21:41'),(68,109,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 10:21:41','2026-12-15 10:21:41'),(69,110,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(70,111,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(71,112,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(72,113,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(73,114,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(74,115,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(75,116,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(76,117,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(77,118,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',1,0,1,'2026-12-15 10:22:02','2026-12-15 10:22:02'),(78,119,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp',1,0,1,'2026-12-15 10:33:56','2026-12-15 10:33:56'),(79,120,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp',1,0,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(80,121,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp',1,0,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(81,122,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp',1,0,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(82,123,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp',1,0,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(83,124,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp',1,0,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(84,125,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(85,126,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(86,127,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(87,128,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(88,129,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',1,0,1,'2026-12-15 13:42:56','2026-12-15 13:42:56');
/*!40000 ALTER TABLE `asset_images` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `assets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `assets` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `asset_tag` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `category_id` int unsigned NOT NULL,
  `product_id` int unsigned DEFAULT NULL,
  `brand` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `model` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `serial_number` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `processor` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `ram` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `storage` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `operating_system` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `purchase_date` date DEFAULT NULL,
  `purchase_cost` decimal(12,2) DEFAULT NULL,
  `sale_price` decimal(12,2) DEFAULT NULL,
  `supplier` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `warranty_expiry` date DEFAULT NULL,
  `warranty_terms` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Available',
  `assigned_to` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `location` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `condition` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'Good',
  `sale_condition` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `description` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `safety_notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `notes` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `asset_tag` (`asset_tag`),
  KEY `category_id` (`category_id`),
  KEY `status` (`status`),
  KEY `assets_product_status` (`product_id`,`status`),
  CONSTRAINT `assets_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `assets_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=130 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `assets` WRITE;
/*!40000 ALTER TABLE `assets` DISABLE KEYS */;
INSERT INTO `assets` VALUES (2,'IT-MON-001','LED Monitor',3,1,'HP','P24 G5','DEMO-MON-001',NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Sold',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png',NULL,1,1,'2026-12-11 11:27:32','2026-12-15 10:27:39'),(7,'IT-LAP-001','Laptop',2,2,'MSI','Katana','DEMO-LAP-001','Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Sold',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png',NULL,1,1,'2026-12-14 15:07:05','2026-12-15 10:27:03'),(8,'IT-LAP-002','Laptop',2,3,'APPLE','Macbook Pro','DEMO-LAP-002','M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Sold',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp',NULL,1,1,'2026-12-14 15:10:26','2026-12-15 09:17:12'),(68,'IT-LAP-002-U02','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,3,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(69,'IT-LAP-002-U03','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(70,'IT-LAP-002-U04','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(71,'IT-LAP-002-U05','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(72,'IT-LAP-002-U06','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(73,'IT-LAP-002-U07','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(74,'IT-LAP-002-U08','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(75,'IT-LAP-002-U09','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(76,'IT-LAP-002-U10','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 09:51:13','2026-12-15 09:51:13'),(98,'IT-LAP-002-U11','Laptop',2,3,'APPLE','Macbook Pro',NULL,'M2','16GB','512GB','MacOS',NULL,NULL,300000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241226_0cccdb0e037e83f920a4.webp','Added through stock management: new',1,1,'2026-12-15 10:09:08','2026-12-15 10:09:08'),(106,'IT-LAP-001-U02','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Sold',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 10:21:41','2026-12-15 10:27:03'),(107,'IT-LAP-001-U03','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Sold',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 10:21:41','2026-12-15 10:27:03'),(108,'IT-LAP-001-U04','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 10:21:41','2026-12-15 10:27:03'),(109,'IT-LAP-001-U05','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 10:21:41','2026-12-15 10:27:03'),(110,'IT-MON-001-U02','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(111,'IT-MON-001-U03','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(112,'IT-MON-001-U04','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(113,'IT-MON-001-U05','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(114,'IT-MON-001-U06','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(115,'IT-MON-001-U07','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(116,'IT-MON-001-U08','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(117,'IT-MON-001-U09','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(118,'IT-MON-001-U10','LED Monitor',3,1,'HP','P24 G5',NULL,NULL,NULL,NULL,NULL,NULL,NULL,70000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797238545_8186b5283fe27001aeea.png','Added through stock management: new',1,1,'2026-12-15 10:22:02','2026-12-15 10:27:39'),(119,'IT-DES-001','Desktop',1,21,'Dell','Razor',NULL,'Intel I7','16GB','1TB','Windows',NULL,NULL,160000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp',NULL,1,3,'2026-12-15 10:33:56','2026-12-15 10:33:56'),(120,'IT-DES-001-U02','Desktop',1,21,'Dell','Razor',NULL,'Intel I7','16GB','1TB','Windows',NULL,NULL,160000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp','Added through stock management: Adjusted from 1 to 6: new',1,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(121,'IT-DES-001-U03','Desktop',1,21,'Dell','Razor',NULL,'Intel I7','16GB','1TB','Windows',NULL,NULL,160000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp','Added through stock management: Adjusted from 1 to 6: new',1,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(122,'IT-DES-001-U04','Desktop',1,21,'Dell','Razor',NULL,'Intel I7','16GB','1TB','Windows',NULL,NULL,160000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp','Added through stock management: Adjusted from 1 to 6: new',1,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(123,'IT-DES-001-U05','Desktop',1,21,'Dell','Razor',NULL,'Intel I7','16GB','1TB','Windows',NULL,NULL,160000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp','Added through stock management: Adjusted from 1 to 6: new',1,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(124,'IT-DES-001-U06','Desktop',1,21,'Dell','Razor',NULL,'Intel I7','16GB','1TB','Windows',NULL,NULL,160000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797311036_8f207c76b6eb46afcb02.webp','Added through stock management: Adjusted from 1 to 6: new',1,1,'2026-12-15 10:34:40','2026-12-15 10:34:40'),(125,'IT-LAP-001-U06','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(126,'IT-LAP-001-U07','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(127,'IT-LAP-001-U08','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(128,'IT-LAP-001-U09','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 13:42:56','2026-12-15 13:42:56'),(129,'IT-LAP-001-U10','Laptop',2,2,'MSI','Katana',NULL,'Intel I7','16GB','512GB',NULL,NULL,NULL,250000.00,NULL,NULL,NULL,'Available',NULL,NULL,'Good',NULL,NULL,NULL,'uploads/hardware/1797241025_a4bf74835c7cffc01c94.png','Added through stock management: new',1,1,'2026-12-15 13:42:56','2026-12-15 13:42:56');
/*!40000 ALTER TABLE `assets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `audit_logs` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned DEFAULT NULL,
  `action` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `entity_type` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `entity_id` int DEFAULT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `old_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `new_values` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `ip_address` varchar(45) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_agent` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `created_at` (`created_at`),
  KEY `action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `bank_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_accounts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `bank_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `account_holder` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `account_number` varchar(40) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `branch_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `branch_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `logo` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` int unsigned DEFAULT NULL,
  `updated_by` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `bank_name_account_number` (`bank_name`,`account_number`),
  KEY `bank_accounts_created_by_foreign` (`created_by`),
  KEY `bank_accounts_updated_by_foreign` (`updated_by`),
  KEY `is_active` (`is_active`),
  CONSTRAINT `bank_accounts_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `bank_accounts_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `bank_accounts` WRITE;
/*!40000 ALTER TABLE `bank_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_accounts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cart_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cart_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `cart_id` int unsigned NOT NULL,
  `product_id` int unsigned NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `cart_id_product_id` (`cart_id`,`product_id`),
  KEY `cart_items_product_id_foreign` (`product_id`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cart_items` WRITE;
/*!40000 ALTER TABLE `cart_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `cart_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `carts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `carts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `carts` WRITE;
/*!40000 ALTER TABLE `carts` DISABLE KEYS */;
/*!40000 ALTER TABLE `carts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `categories` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `description` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `categories` WRITE;
/*!40000 ALTER TABLE `categories` DISABLE KEYS */;
INSERT INTO `categories` VALUES (1,'Desktop Computers','Desktop computers and workstations','2026-12-11 11:27:32','2026-12-14 15:29:04'),(2,'Laptop Computers','Laptops and notebooks','2026-12-11 11:27:32','2026-12-14 15:29:06'),(3,'Monitors','Computer displays','2026-12-11 11:27:32','2026-12-14 15:29:09'),(4,'Network Devices','Routers, switches and access points','2026-12-11 11:27:32','2026-12-14 15:29:11'),(5,'Peripherals','Keyboards, mice, printers and accessories','2026-12-11 11:27:32','2026-12-11 11:27:32'),(6,'Storage Devices','External drives and storage devices','2026-12-11 11:27:32','2026-12-14 15:29:13'),(10,'Keyboards','Computer keyboards','2026-12-11 12:02:25','2026-12-11 12:02:25'),(11,'Mouse','Computer mice','2026-12-11 12:02:25','2026-12-14 15:29:57'),(12,'Printers','Printers and multifunction devices','2026-12-11 12:02:25','2026-12-11 12:02:25'),(13,'Scanners','Document and image scanners','2026-12-11 12:02:25','2026-12-11 12:02:25'),(15,'Servers','Server hardware','2026-12-11 12:02:25','2026-12-11 12:02:25'),(17,'Projectors','Presentation projectors','2026-12-11 12:02:25','2026-12-11 12:02:25'),(18,'Other Accessories','Other computer accessories','2026-12-11 12:02:25','2026-12-11 12:02:25');
/*!40000 ALTER TABLE `categories` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `complaint_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaint_messages` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `complaint_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `author_type` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `message` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `status_from` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status_to` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `attachment_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `attachment_mime` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `attachment_size` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `complaint_messages_user_id_foreign` (`user_id`),
  KEY `complaint_id` (`complaint_id`),
  CONSTRAINT `complaint_messages_complaint_id_foreign` FOREIGN KEY (`complaint_id`) REFERENCES `complaints` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `complaint_messages_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `complaint_messages` WRITE;
/*!40000 ALTER TABLE `complaint_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaint_messages` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `complaints`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `complaints` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `reference` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_id` int unsigned NOT NULL,
  `order_id` int unsigned DEFAULT NULL,
  `category` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `subject` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Open',
  `resolution` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `resolved_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `complaints_user_id_foreign` (`user_id`),
  KEY `complaints_order_id_foreign` (`order_id`),
  KEY `status` (`status`),
  CONSTRAINT `complaints_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `complaints_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `complaints` WRITE;
/*!40000 ALTER TABLE `complaints` DISABLE KEYS */;
/*!40000 ALTER TABLE `complaints` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `cookie_consents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `cookie_consents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `consent_id` char(36) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `action` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `functional` tinyint(1) NOT NULL DEFAULT '0',
  `analytics` tinyint(1) NOT NULL DEFAULT '0',
  `marketing` tinyint(1) NOT NULL DEFAULT '0',
  `policy_version` int unsigned NOT NULL DEFAULT '1',
  `expires_at` datetime NOT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `cookie_consents_user_id_foreign` (`user_id`),
  KEY `consent_id` (`consent_id`),
  KEY `created_at` (`created_at`),
  CONSTRAINT `cookie_consents_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `cookie_consents` WRITE;
/*!40000 ALTER TABLE `cookie_consents` DISABLE KEYS */;
/*!40000 ALTER TABLE `cookie_consents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invoice_emails`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_emails` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int unsigned NOT NULL,
  `invoice_id` int unsigned NOT NULL,
  `type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'invoice',
  `source` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'automatic',
  `dedupe_key` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `recipient_email` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `subject` varchar(200) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `attachment_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `status` varchar(10) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Pending',
  `retry_count` int unsigned NOT NULL DEFAULT '0',
  `error_message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `requested_by` int unsigned DEFAULT NULL,
  `last_attempt_at` datetime DEFAULT NULL,
  `sent_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `dedupe_key` (`dedupe_key`),
  KEY `invoice_emails_order_id_foreign` (`order_id`),
  KEY `invoice_emails_requested_by_foreign` (`requested_by`),
  KEY `invoice_id_type` (`invoice_id`,`type`),
  KEY `status` (`status`),
  CONSTRAINT `invoice_emails_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `invoice_emails_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `invoice_emails_requested_by_foreign` FOREIGN KEY (`requested_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invoice_emails` WRITE;
/*!40000 ALTER TABLE `invoice_emails` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_emails` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `invoice_id` int unsigned NOT NULL,
  `line_no` smallint unsigned NOT NULL,
  `description` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `brand_model` varchar(210) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `category` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `unit_refs` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `image` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `quantity` int unsigned NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `line_total` decimal(12,2) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_id_line_no` (`invoice_id`,`line_no`),
  CONSTRAINT `invoice_items_invoice_id_foreign` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `invoice_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `order_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `order_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `invoice_date` datetime NOT NULL,
  `order_date` datetime NOT NULL,
  `customer_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `customer_email` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `customer_phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `billing_address` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `delivery_address` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `delivery_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `discount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `tax_amount` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL,
  `payment_method` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `payment_status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Issued',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  UNIQUE KEY `invoice_number` (`invoice_number`),
  KEY `invoices_user_id_foreign` (`user_id`),
  KEY `invoice_date` (`invoice_date`),
  KEY `payment_status` (`payment_status`),
  CONSTRAINT `invoices_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `invoices_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `legal_acceptances`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `legal_acceptances` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `order_id` int unsigned DEFAULT NULL,
  `document_id` int unsigned NOT NULL,
  `version_id` int unsigned NOT NULL,
  `version_no` int unsigned NOT NULL,
  `context` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `accepted_at` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `legal_acceptances_document_id_foreign` (`document_id`),
  KEY `legal_acceptances_version_id_foreign` (`version_id`),
  KEY `user_id` (`user_id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `legal_acceptances_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `legal_documents` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `legal_acceptances_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `legal_acceptances_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `legal_acceptances_version_id_foreign` FOREIGN KEY (`version_id`) REFERENCES `legal_document_versions` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `legal_acceptances` WRITE;
/*!40000 ALTER TABLE `legal_acceptances` DISABLE KEYS */;
/*!40000 ALTER TABLE `legal_acceptances` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `legal_document_versions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `legal_document_versions` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `document_id` int unsigned NOT NULL,
  `version_no` int unsigned NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Draft',
  `content` mediumtext CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `change_summary` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `effective_date` date DEFAULT NULL,
  `created_by` int unsigned DEFAULT NULL,
  `published_by` int unsigned DEFAULT NULL,
  `published_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `document_id_version_no` (`document_id`,`version_no`),
  KEY `legal_document_versions_created_by_foreign` (`created_by`),
  KEY `legal_document_versions_published_by_foreign` (`published_by`),
  CONSTRAINT `legal_document_versions_created_by_foreign` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `legal_document_versions_document_id_foreign` FOREIGN KEY (`document_id`) REFERENCES `legal_documents` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `legal_document_versions_published_by_foreign` FOREIGN KEY (`published_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `legal_document_versions` WRITE;
/*!40000 ALTER TABLE `legal_document_versions` DISABLE KEYS */;
INSERT INTO `legal_document_versions` VALUES (1,1,1,'Draft','These Terms & Conditions apply when you use this website and when you buy computer hardware from {{store_name}} (\"we\", \"us\"). Please read them before placing an order. Nothing in these terms limits or excludes any right you have as a consumer under the laws of Sri Lanka, including the Consumer Affairs Authority Act, No. 9 of 2003.\n\n## 1. Who we are\n{{legal_name}}, trading as {{store_name}}. Address: {{store_address}}. Email: {{store_email}}. Telephone: {{store_phone}}. Full business details are on our Contact & Business Information page.\n\n## 2. Using the website\n- You must give accurate information when you create an account or place an order.\n- Keep your password private. You are responsible for activity on your account; tell us at once if you believe someone else has used it.\n- Do not misuse the website, for example by trying to access other people\'s accounts or orders, uploading harmful files, or interfering with its operation.\n\n## 3. Product information\nWe describe each item with its name, brand, model, condition, specifications, images, stock and price. Images are of the product or its model; we aim to keep every description accurate. If you find an error, please contact us before ordering.\n\n## 4. Prices\n- Prices are shown in Sri Lankan Rupees (LKR).\n- The price shown for an item is the price you pay for it. Any delivery charge is shown separately at checkout before you confirm your order. No other charges are added.\n- [STORE TO CONFIRM: whether any taxes apply to sales and, if so, how they are shown]\n\n## 5. Availability and your cart\nAdding an item to your cart does not reserve it. Stock and prices are checked again when you place the order; if an item is no longer available we tell you before the order is placed.\n\n## 6. Placing an order\nBefore you confirm, the checkout page shows the items, quantities, unit prices, delivery charge, total payable, payment method and delivery address, together with these terms and our Return & Refund and Cancellation policies. When you place the order you receive an order number and an invoice, which you can view, download and print from My Orders. An invoice is also emailed to your registered email address; delivery of that email depends on the email service.\n\n## 7. Order acceptance\n[STORE TO CONFIRM: when an order is accepted (for example when we confirm it or when payment is verified) and what happens if we cannot accept it]\n\n## 8. Payment\nPayment methods and how they work are explained in our Payment Policy. For bank transfers, an order is processed only after we verify the payment. We never mark an order as paid until payment has actually been received and verified.\n\n## 9. Delivery\nDelivery areas, charges and estimated times are explained in our Shipping & Delivery Policy.\n\n## 10. Cancellation, returns and refunds\nSee our Cancellation Policy and Return & Refund Policy. These policies add to, and do not reduce, your statutory rights.\n\n## 11. Warranty\nSee our Warranty & Guarantee Policy. Goods are sold subject to the warranties implied by law.\n\n## 12. Intellectual property\nThe website\'s content, design and logo belong to us or our licensors. Product names and brands belong to their respective owners.\n\n## 13. Liability\n[STORE TO CONFIRM WITH LEGAL ADVICE: any limitation of liability. It must not exclude liability that cannot be excluded by law, including for goods that are unsafe or not as described.]\n\n## 14. Complaints and disputes\nPlease contact us first; our Consumer Complaints Policy explains how we handle complaints. You may also contact the Consumer Affairs Authority of Sri Lanka.\n\n## 15. Governing law\nThese terms are governed by the laws of the Democratic Socialist Republic of Sri Lanka. [STORE TO CONFIRM WITH LEGAL ADVICE: courts with jurisdiction]\n\n## 16. Changes to these terms\nWe may update these terms for future orders. Each version is numbered and dated. The version you accepted when you placed an order continues to apply to that order, and you can see which version applied on your order page.','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(2,2,1,'Draft','This Privacy Policy explains what personal data {{store_name}} collects through this website, why, and how it is protected. It describes the practices actually used by the website.\n\n## Who is responsible\n{{legal_name}}, trading as {{store_name}}, {{store_address}}. Privacy questions: {{store_email}}, {{store_phone}}.\n\n## What we collect\n- Account: your name, email address, phone number and password. Passwords are stored only as a secure one-way hash; we cannot see them.\n- Orders: the name, email, phone number and delivery address (address, city, postal code and notes) you give at checkout, the items ordered, prices, payment method and order history.\n- Bank transfer receipts: if you pay by bank transfer, the receipt image or PDF you upload.\n- Invoices: an invoice is created for each order from your order details.\n- Complaints: the details, messages and any supporting files you send us through the complaints form.\n- Cookie choices: the cookie categories you allowed and when, recorded with a random identifier (and your account, if you were signed in).\n- Security records: our system logs actions on the website, such as sign-ins, orders and changes, with the date, the IP address and the browser type, to protect accounts and investigate problems.\nWe do not collect or store card details. Online card payment is not offered at present.\n\n## Why we use it\n- To create and manage your account.\n- To process, deliver and support your orders, including issuing invoices.\n- To verify bank transfer payments.\n- To answer your questions and complaints.\n- To keep the website and your account secure and to meet our legal obligations, for example keeping transaction records.\n\n## Emails\nWe send emails only about your orders: order confirmations with your invoice, payment confirmations and replies about your orders. We do not send marketing emails. Emails are sent through our email service provider, [STORE TO CONFIRM: email provider, for example Google (Gmail)], which processes the message content and your email address to deliver them.\n\n## Payment records and receipts\nUploaded receipts are stored privately on our server. Only you and authorised store staff who verify payments can open them; they are never publicly accessible.\n\n## Invoices\nInvoices are available to you in My Orders and to authorised store staff. A PDF copy is stored privately so that it can be attached to your invoice email.\n\n## Sharing\nWe do not sell your personal data. We share it only where needed to run your order:\n- Delivery: [STORE TO CONFIRM: delivery providers used and what is shared with them, for example name, phone and delivery address]\n- Email delivery: our email service provider, as described above.\n- Where required by law or by a competent authority.\n\n## Cookies\nSee our Cookie Policy. Optional cookies are used only if you allow them, and you can change your choice at any time from Cookie Settings.\n\n## Security\nAccess to personal data is limited by role: customers see only their own orders, invoices, receipts and complaints; store staff see the information needed for their work; only administrators manage store settings. Passwords are hashed, forms are protected against forgery, and private files are kept outside the public website.\n\n## How long we keep data\n[STORE TO CONFIRM: retention periods, for example for accounts, orders and invoices (transaction records), bank receipts, complaints, security logs and cookie choices]\n\n## Your choices and rights\n- You can view and update your name, email and phone number in Account Settings, and view your orders, invoices and complaints at any time.\n- You can delete your account from Account Settings. [STORE TO CONFIRM: what is kept after deletion, for example order and invoice records needed for legal or accounting purposes]\n- You can contact us to ask about the personal data we hold about you or to correct it.\nSri Lanka\'s Personal Data Protection Act, No. 9 of 2022 is being brought into operation in stages. [STORE TO CONFIRM WITH LEGAL ADVICE: how requests under that Act will be handled once the relevant provisions are in operation]\n\n## Changes\nWe will publish any update to this policy on this page with a new version number and effective date.','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(3,3,1,'Draft','This policy explains how {{store_name}} delivers orders.\n\n## Delivery areas\n[STORE TO CONFIRM: the areas you deliver to]\n\n## Delivery charges\nAny delivery charge is shown at checkout, before you confirm your order, and on your invoice. [STORE TO CONFIRM: how delivery charges are set]\n\n## Delivery times\n[STORE TO CONFIRM: estimated delivery periods, and from when they are counted (for example from order confirmation, or from payment verification for bank transfers)]\n\n## Delivery method\n[STORE TO CONFIRM: how goods are delivered, for example your own staff or a named courier]\n\n## Tracking your order\nYou can follow the status of your order on its page in My Orders. [STORE TO CONFIRM: whether courier tracking numbers are provided]\n\n## If delivery fails\n[STORE TO CONFIRM: what happens if nobody is available to receive the order or the address is wrong, and any redelivery arrangements]\n\n## Checking your delivery\nPlease check the goods when they arrive and tell us as soon as possible if anything is missing, damaged or not what you ordered. You can do this through the complaints form or by contacting us at {{store_email}} or {{store_phone}}.','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(4,4,1,'Draft','This policy explains returns and refunds at {{store_name}}. It does not affect your rights under the laws of Sri Lanka.\n\n## Faulty, damaged or incorrect items\nIf an item is faulty, damaged on arrival, or not what you ordered, contact us and we will arrange a repair, replacement or refund as appropriate. [STORE TO CONFIRM: how soon customers should report such problems, and who pays return delivery costs (for faulty or incorrect items this should not be the customer)]\n\n## Returning an item you no longer want\n[STORE TO CONFIRM: whether change-of-mind returns are accepted, the period, and the condition items must be in]\n\n## How to request a return\nSubmit a complaint with the category \"Refund Request\", \"Product Defect\" or \"Delivery Problem\", or contact us at {{store_email}} or {{store_phone}}. Include your order number and, where possible, photos. We will reply with the next steps.\n\n## Refunds\n- Refunds are made to the original payment method where possible. For bank transfers, the refund is paid by bank transfer to the account you tell us. [STORE TO CONFIRM: refund method for cash on delivery orders]\n- [STORE TO CONFIRM: how long refunds take to process]\n- Your order page shows when a payment has been refunded.\n\n## Exceptions\n[STORE TO CONFIRM WITH LEGAL ADVICE: any items that cannot be returned, and the reasons. Exceptions cannot remove your rights for faulty or misdescribed goods.]','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(5,5,1,'Draft','This policy explains warranties for hardware bought from {{store_name}}. All goods are sold subject to the warranties implied by law, including that they are of merchantable quality and fit for their purpose. This policy adds to those rights.\n\n## Warranty period\nThe warranty that applies to an item, where there is one, is shown on its product page. [STORE TO CONFIRM: your standard store warranty, if any]\n\n## Manufacturer warranties\nWhere an item is covered by the manufacturer\'s warranty, the product page says so. [STORE TO CONFIRM: how customers make manufacturer warranty claims, and whether you handle them]\n\n## What is covered\n[STORE TO CONFIRM: what the store warranty covers]\n\n## What is not covered\n[STORE TO CONFIRM WITH LEGAL ADVICE: exclusions, for example accidental damage or unauthorised repairs]\n\n## Used and refurbished items\nThe condition of every item (new, used or refurbished) is stated on its product page. We never sell a used or refurbished item as new.\n\n## Making a claim\nSubmit a complaint with the category \"Warranty Issue\", including your order number and a description of the fault, or contact us at {{store_email}} or {{store_phone}}. We will tell you how the item will be inspected and repaired or replaced.\n\n## Product safety\nFollow the safety instructions supplied with each product. If you believe an item is unsafe, stop using it and contact us at once; we will help you resolve the problem.','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(6,6,1,'Draft','This policy explains how you can pay {{store_name}}.\n\n## Payment methods\n- Cash on delivery: you pay when the order is delivered. [STORE TO CONFIRM: accepted forms of payment on delivery]\n- Bank transfer: you transfer the total shown at checkout to the store bank account displayed there, using your order number as the reference, and upload a photo or PDF of your receipt on your order page.\n- Online card payment: not available at present.\n\n## Bank transfers\n- Your order is processed only after the store has verified that the money has been received.\n- The order page shows the payment status: Awaiting Payment, Receipt Uploaded, Under Verification, Payment Verified, Payment Rejected or Refunded.\n- If a receipt is rejected, the order page shows the reason and you can upload a new one.\n- We never mark an order as paid until payment has been verified.\n\n## Prices and charges\nThe total payable, including any delivery charge, is shown before you confirm your order and on your invoice. No other charges are added by us. [STORE TO CONFIRM: any bank charges the customer is expected to bear]\n\n## Invoices and receipts\nEvery order has an invoice with a unique number, which you can view, download as a PDF and print from My Orders. Its payment status is updated when payment is verified or refunded.\n\n## Security\nWe do not collect or store card details. Bank receipts are stored privately and can be seen only by you and authorised store staff.','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(7,7,1,'Draft','This policy explains how orders placed with {{store_name}} can be cancelled.\n\n## Cancelling online\nYou can cancel an order yourself from its page in My Orders while the order is still Pending (not yet confirmed by the store) and before you have uploaded a bank transfer receipt.\n\n## After that point\nIf the order has been confirmed, or you have already sent a payment receipt, contact us at {{store_email}} or {{store_phone}}, or submit a complaint with the category \"Refund Request\". [STORE TO CONFIRM: whether and until when confirmed orders can still be cancelled, for example before dispatch]\n\n## Refunds after cancellation\nIf you have already paid, the payment is refunded as described in our Return & Refund Policy, and your order page shows the refund.\n\n## Cancellation by the store\n[STORE TO CONFIRM: when the store may cancel an order, for example if an item turns out to be unavailable or a payment cannot be verified, and how the customer is told]','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(8,8,1,'Draft','We want to put things right if something goes wrong. This policy explains how {{store_name}} handles complaints.\n\n## How to complain\n- Signed in: use Complaints in your account to submit a complaint. Choose a category, link the order if it relates to one, describe the problem and attach photos or documents if helpful.\n- Or contact us at {{store_email}} or {{store_phone}}.\n\n## What happens next\n- Each complaint receives a reference number. You can follow its status (Open, In Progress, Awaiting Customer, Resolved, Closed) and read our replies in your account.\n- [STORE TO CONFIRM: target times to acknowledge and respond to complaints]\n- When a complaint is resolved we record and show the outcome.\n\n## If you are not satisfied\nYou can contact the Consumer Affairs Authority of Sri Lanka, which handles consumer complaints (hotline 1977, website www.caa.gov.lk). [STORE TO CONFIRM: please verify these contact details before publishing]\n\n## Product safety\nIf you think a product is unsafe, stop using it and contact us at once.','Starting draft based on how the website works. Needs review before publishing.',NULL,NULL,NULL,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17');
/*!40000 ALTER TABLE `legal_document_versions` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `legal_documents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `legal_documents` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `slug` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `title` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `sort_order` int NOT NULL DEFAULT '0',
  `requires_acceptance` tinyint(1) NOT NULL DEFAULT '0',
  `is_published` tinyint(1) NOT NULL DEFAULT '0',
  `current_version_id` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `slug` (`slug`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `legal_documents` WRITE;
/*!40000 ALTER TABLE `legal_documents` DISABLE KEYS */;
INSERT INTO `legal_documents` VALUES (1,'terms','Terms & Conditions',10,1,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(2,'privacy-policy','Privacy Policy',20,0,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(3,'shipping-delivery','Shipping & Delivery Policy',40,0,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(4,'returns-refunds','Return & Refund Policy',50,1,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(5,'warranty','Warranty & Guarantee Policy',60,0,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(6,'payment','Payment Policy',70,0,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(7,'cancellation','Cancellation Policy',80,1,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17'),(8,'complaints-policy','Consumer Complaints Policy',90,0,0,NULL,'2026-12-15 15:52:17','2026-12-15 15:52:17');
/*!40000 ALTER TABLE `legal_documents` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `migrations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `migrations` (
  `id` bigint unsigned NOT NULL AUTO_INCREMENT,
  `version` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `class` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `group` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `namespace` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `time` int NOT NULL,
  `batch` int unsigned NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `migrations` WRITE;
/*!40000 ALTER TABLE `migrations` DISABLE KEYS */;
INSERT INTO `migrations` VALUES (1,'2026-12-11-000001','App\\Database\\Migrations\\CreateUsers','default','App',1796968606,1),(2,'2026-12-11-000002','App\\Database\\Migrations\\CreateCategories','default','App',1796968606,1),(3,'2026-12-11-000003','App\\Database\\Migrations\\CreateAssets','default','App',1796968606,1),(4,'2026-12-11-000004','App\\Database\\Migrations\\CreateAuditLogs','default','App',1796968606,1),(5,'2026-12-11-000005','App\\Database\\Migrations\\EnhanceInventory','default','App',1796970569,2),(6,'2026-12-11-000006','App\\Database\\Migrations\\AddRegistrationProfileFields','default','App',1796971511,3),(7,'2026-12-11-000007','App\\Database\\Migrations\\AddStaffManagementFields','default','App',1796974003,4),(8,'2026-12-14-000008','App\\Database\\Migrations\\CreateAssetImages','default','App',1797231362,5),(9,'2026-12-15-000009','App\\Database\\Migrations\\CreateStoreOrdering','default','App',1797304749,6),(10,'2026-12-15-000010','App\\Database\\Migrations\\CreateStockManagement','default','App',1797306870,7),(11,'2026-12-15-000011','App\\Database\\Migrations\\CreateBankTransferPayments','default','App',1797318740,8),(12,'2026-12-15-000012','App\\Database\\Migrations\\CreateInvoices','default','App',1797325071,9),(13,'2026-12-15-000013','App\\Database\\Migrations\\CreateInvoiceEmails','default','App',1797326344,10),(14,'2026-12-15-000014','App\\Database\\Migrations\\CreateCookieConsent','default','App',1797328641,11),(15,'2026-12-15-000015','App\\Database\\Migrations\\CreateCompliance','default','App',1797330137,12),(16,'2026-12-16-000016','App\\Database\\Migrations\\CreatePasswordResets','default','App',1797391617,13);
/*!40000 ALTER TABLE `migrations` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `title` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `message` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `url` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `read_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id_read_at` (`user_id`,`read_at`),
  CONSTRAINT `notifications_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_events` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int unsigned NOT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `type` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `value` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `note` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_id` (`order_id`),
  CONSTRAINT `order_events_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_events` WRITE;
/*!40000 ALTER TABLE `order_events` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_events` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `order_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `order_items` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int unsigned NOT NULL,
  `asset_id` int unsigned NOT NULL,
  `name_snapshot` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `asset_tag_snapshot` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `brand_model_snapshot` varchar(210) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `category_snapshot` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `image_snapshot` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `quantity` int unsigned NOT NULL DEFAULT '1',
  `subtotal` decimal(12,2) NOT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_items_order_id_foreign` (`order_id`),
  KEY `asset_id` (`asset_id`),
  CONSTRAINT `order_items_asset_id_foreign` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT,
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `order_items` WRITE;
/*!40000 ALTER TABLE `order_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `order_items` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `orders` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `user_id` int unsigned NOT NULL,
  `customer_name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `customer_email` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `customer_phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `delivery_address` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `delivery_city` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `delivery_postal_code` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `delivery_notes` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `delivery_fee` decimal(12,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(12,2) NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `payment_method` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `payment_status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Pending',
  `payment_reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `order_status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Pending',
  `checkout_token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_number` (`order_number`),
  UNIQUE KEY `checkout_token` (`checkout_token`),
  KEY `user_id_created_at` (`user_id`,`created_at`),
  KEY `order_status` (`order_status`),
  KEY `payment_status` (`payment_status`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `password_resets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `password_resets` (
  `reset_id` int unsigned NOT NULL AUTO_INCREMENT,
  `user_id` int unsigned NOT NULL,
  `token_hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `expires_at` datetime NOT NULL,
  `used_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL,
  PRIMARY KEY (`reset_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `user_id` (`user_id`),
  KEY `expires_at` (`expires_at`),
  CONSTRAINT `password_resets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `password_resets` WRITE;
/*!40000 ALTER TABLE `password_resets` DISABLE KEYS */;
/*!40000 ALTER TABLE `password_resets` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payment_receipts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payment_receipts` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `payment_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `file_path` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `original_name` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `mime_type` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `file_size` int unsigned NOT NULL,
  `file_hash` char(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Current',
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `payment_receipts_user_id_foreign` (`user_id`),
  KEY `payment_id_status` (`payment_id`,`status`),
  CONSTRAINT `payment_receipts_payment_id_foreign` FOREIGN KEY (`payment_id`) REFERENCES `payments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `payment_receipts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payment_receipts` WRITE;
/*!40000 ALTER TABLE `payment_receipts` DISABLE KEYS */;
/*!40000 ALTER TABLE `payment_receipts` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `payments` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `order_id` int unsigned NOT NULL,
  `user_id` int unsigned NOT NULL,
  `payment_method` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `currency` varchar(3) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `reference_number` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'Awaiting Payment',
  `bank_account_id` int unsigned DEFAULT NULL,
  `transaction_reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `rejection_reason` varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `verification_reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `verified_by` int unsigned DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `order_id` (`order_id`),
  KEY `payments_user_id_foreign` (`user_id`),
  KEY `payments_bank_account_id_foreign` (`bank_account_id`),
  KEY `payments_verified_by_foreign` (`verified_by`),
  KEY `status` (`status`),
  CONSTRAINT `payments_bank_account_id_foreign` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `payments_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `payments_verified_by_foreign` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `payments` WRITE;
/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `products` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `product_key` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `brand` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `model` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `category_id` int unsigned DEFAULT NULL,
  `low_stock_threshold` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `product_key` (`product_key`),
  KEY `products_category_id_foreign` (`category_id`),
  CONSTRAINT `products_category_id_foreign` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'led monitor|hp|p24 g5|3','LED Monitor','HP','P24 G5',3,NULL,'2026-12-15 09:24:30','2026-12-15 09:24:30'),(2,'laptop|msi|katana|2','Laptop','MSI','Katana',2,NULL,'2026-12-15 09:24:30','2026-12-15 09:24:30'),(3,'laptop|apple|macbook pro|2','Laptop','APPLE','Macbook Pro',2,NULL,'2026-12-15 09:24:30','2026-12-15 09:24:30'),(21,'desktop|dell|razor|1','Desktop','Dell','Razor',1,NULL,'2026-12-15 10:33:56','2026-12-15 10:33:56');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `site_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `site_settings` (
  `setting_key` varchar(60) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `value` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `updated_by` int unsigned DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  PRIMARY KEY (`setting_key`),
  KEY `site_settings_updated_by_foreign` (`updated_by`),
  CONSTRAINT `site_settings_updated_by_foreign` FOREIGN KEY (`updated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `site_settings` WRITE;
/*!40000 ALTER TABLE `site_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `site_settings` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `stock_movements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `stock_movements` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `product_id` int unsigned NOT NULL,
  `asset_id` int unsigned DEFAULT NULL,
  `movement_type` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `previous_quantity` int NOT NULL,
  `quantity_changed` int NOT NULL,
  `new_quantity` int NOT NULL,
  `reason` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `reference` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `request_token` varchar(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_id` int unsigned DEFAULT NULL,
  `created_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `request_token` (`request_token`),
  KEY `stock_movements_asset_id_foreign` (`asset_id`),
  KEY `stock_movements_user_id_foreign` (`user_id`),
  KEY `product_id_created_at` (`product_id`,`created_at`),
  KEY `movement_type` (`movement_type`),
  CONSTRAINT `stock_movements_asset_id_foreign` FOREIGN KEY (`asset_id`) REFERENCES `assets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `stock_movements_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
  CONSTRAINT `stock_movements_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `stock_movements` WRITE;
/*!40000 ALTER TABLE `stock_movements` DISABLE KEYS */;
/*!40000 ALTER TABLE `stock_movements` ENABLE KEYS */;
UNLOCK TABLES;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!50503 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `id` int unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `email` varchar(190) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `phone` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `employee_id` varchar(30) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `department` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `job_position` varchar(120) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password_hash` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `role` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'user',
  `status` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime DEFAULT NULL,
  `updated_at` datetime DEFAULT NULL,
  `last_login_at` datetime DEFAULT NULL,
  `password_changed_at` datetime DEFAULT NULL,
  `deleted_at` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`),
  UNIQUE KEY `employee_id` (`employee_id`),
  KEY `role_status` (`role`,`status`),
  KEY `department` (`department`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'System Administrator','admin@example.com',NULL,NULL,NULL,NULL,'$2y$10$OlKUnB7QcCoVzPEUaxEjV.D2Hh3Uqdgvnk31wg8I5MDeJNV7wymO2','admin','active',1,'2026-12-11 11:27:32','2026-12-17 13:47:05',NULL,NULL,NULL),(2,'Inventory Staff','staff@example.com',NULL,'EMP-000002','IT','Inventory Staff','$2y$10$Hkk0kA3CQsIpQ3SZaKEOrO6KlrQMdPZGpUg9CL5HftM.GHcYZRwCC','staff','active',1,'2026-12-11 11:27:32','2026-12-16 09:24:53',NULL,NULL,NULL),(3,'Read Only User','user@example.com',NULL,NULL,NULL,NULL,'$2y$10$cSVzXR4DrUhjAewdLfcIbOhnAcUm7qN70BYn7Arofx6QyVMPSRJ3W','user','active',1,'2026-12-11 11:27:32','2026-12-16 15:56:50',NULL,NULL,NULL);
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

