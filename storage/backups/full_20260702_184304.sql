-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: taskita
-- ------------------------------------------------------
-- Server version	8.0.30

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
-- Table structure for table `audit_logs`
--

DROP TABLE IF EXISTS `audit_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `user_id` int DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `description` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` varchar(255) DEFAULT NULL,
  `status` enum('success','failed') NOT NULL DEFAULT 'success',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `idx_action` (`action`),
  KEY `idx_created_at` (`created_at`),
  CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_logs`
--

LOCK TABLES `audit_logs` WRITE;
/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,4,'RUN_BACKUP','Full backup: full_20260702_181509.sql','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','failed','2026-07-02 18:15:09'),(2,4,'RUN_BACKUP','Full backup: full_20260702_181525.sql','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','failed','2026-07-02 18:15:25'),(3,4,'RUN_ETL','CSRF token tidak valid saat memicu ETL','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','failed','2026-07-02 18:16:30'),(4,4,'RUN_ETL','CSRF token tidak valid saat memicu ETL','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','failed','2026-07-02 18:19:16'),(5,4,'RUN_BACKUP','Full backup: full_20260702_181948.sql','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','failed','2026-07-02 18:19:48'),(6,4,'RUN_ETL','Menjalankan ETL star schema (full reload DWH)','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/149.0.0.0 Safari/537.36','success','2026-07-02 18:42:36');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `backup_logs`
--

DROP TABLE IF EXISTS `backup_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `backup_logs` (
  `id` int NOT NULL AUTO_INCREMENT,
  `type` enum('full','incremental','differential') NOT NULL,
  `filename` varchar(255) NOT NULL,
  `checksum` varchar(64) NOT NULL,
  `size_bytes` bigint DEFAULT '0',
  `status` enum('success','failed') DEFAULT 'success',
  `triggered_by` int DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `backup_logs`
--

LOCK TABLES `backup_logs` WRITE;
/*!40000 ALTER TABLE `backup_logs` DISABLE KEYS */;
INSERT INTO `backup_logs` VALUES (1,'full','full_20260702_181509.sql','',100,'failed',4,'mysqldump gagal dieksekusi, cek konfigurasi server.','2026-07-02 18:15:09'),(2,'full','full_20260702_181525.sql','',100,'failed',4,'mysqldump gagal dieksekusi, cek konfigurasi server.','2026-07-02 18:15:25'),(3,'full','full_20260702_181948.sql','',100,'failed',4,'mysqldump gagal dieksekusi, cek konfigurasi server.','2026-07-02 18:19:48');
/*!40000 ALTER TABLE `backup_logs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `orders`
--

DROP TABLE IF EXISTS `orders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `orders` (
  `id` int NOT NULL AUTO_INCREMENT,
  `order_id` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `user_id` int DEFAULT NULL,
  `total_amount` decimal(10,2) DEFAULT NULL,
  `status` enum('pending','paid','shipped','cancelled') COLLATE utf8mb4_general_ci DEFAULT 'pending',
  `snap_token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=87 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `orders`
--

LOCK TABLES `orders` WRITE;
/*!40000 ALTER TABLE `orders` DISABLE KEYS */;
INSERT INTO `orders` VALUES (21,'TRX-1765578547-481',4,55000.00,'pending','0a57d6fe-a43c-430c-8ab6-58eefb4fe572','2025-12-12 22:29:07'),(22,'TRX-1765580925-287',4,55000.00,'pending','e9ed0ae8-3bb5-44f4-b9af-3cb885a2cd8c','2025-12-12 23:08:45'),(23,'TRX-1765815585-309',4,40000.00,'pending','d6a16cb8-4d86-4af1-8a4b-84a026999cce','2025-12-15 16:19:45'),(24,'TRX-1765815726-208',4,55000.00,'pending','5b2f9f66-140a-40f1-b1d1-4beca3e1ebd2','2025-12-15 16:22:06'),(25,'TRX-1765815847-110',4,48000.00,'pending','5985580c-b51d-4906-8ea2-372ad79685ba','2025-12-15 16:24:07'),(26,'TRX-1765824318-497',6,95000.00,'pending','bfa66b7c-519d-44ae-b78c-0d8692f9666e','2025-12-15 18:45:18'),(27,'TRX-1765824401-136',6,40000.00,'pending','81814df4-beef-4e87-a9f8-f27a82a90d48','2025-12-15 18:46:41'),(28,'TRX-1765856370-788',6,48000.00,'pending','787537df-9026-4f89-819f-49c2d04e25a9','2025-12-16 03:39:30'),(29,'TRX-1777306226-581',8,45000.00,'pending','c1f66856-388c-4951-abe1-9ec2f3f60bc5','2026-04-27 16:10:26'),(30,'TRX-001',4,45000.00,'paid',NULL,'2026-04-21 00:30:00'),(31,'TRX-002',8,90000.00,'paid',NULL,'2026-04-21 07:45:00'),(32,'TRX-003',4,55000.00,'cancelled',NULL,'2026-04-21 11:10:00'),(33,'TRX-004',9,120000.00,'paid',NULL,'2026-04-22 02:00:00'),(34,'TRX-005',10,48000.00,'paid',NULL,'2026-04-22 06:20:00'),(35,'TRX-006',4,35000.00,'paid',NULL,'2026-04-22 13:00:00'),(36,'TRX-007',11,200000.00,'paid',NULL,'2026-04-23 01:30:00'),(37,'TRX-008',12,45000.00,'pending',NULL,'2026-04-23 03:00:00'),(38,'TRX-009',8,150000.00,'paid',NULL,'2026-04-23 10:45:00'),(39,'TRX-010',13,85000.00,'paid',NULL,'2026-04-23 23:20:00'),(40,'TRX-011',14,40000.00,'paid',NULL,'2026-04-24 02:15:00'),(41,'TRX-012',4,55000.00,'paid',NULL,'2026-04-24 05:40:00'),(42,'TRX-013',15,95000.00,'paid',NULL,'2026-04-24 08:55:00'),(43,'TRX-014',16,65000.00,'paid',NULL,'2026-04-24 14:10:00'),(44,'TRX-015',17,300000.00,'paid',NULL,'2026-04-25 00:00:00'),(45,'TRX-016',18,45000.00,'paid',NULL,'2026-04-25 04:30:00'),(46,'TRX-017',4,120000.00,'paid',NULL,'2026-04-25 07:00:00'),(47,'TRX-018',8,48000.00,'pending',NULL,'2026-04-25 11:45:00'),(48,'TRX-019',9,250000.00,'paid',NULL,'2026-04-26 02:10:00'),(49,'TRX-020',10,35000.00,'paid',NULL,'2026-04-26 06:00:00'),(50,'TRX-021',11,40000.00,'paid',NULL,'2026-04-26 09:30:00'),(51,'TRX-022',12,110000.00,'paid',NULL,'2026-04-26 13:15:00'),(52,'TRX-023',13,500000.00,'paid',NULL,'2026-04-27 01:00:00'),(53,'TRX-024',14,45000.00,'paid',NULL,'2026-04-27 04:45:00'),(54,'TRX-025',15,65000.00,'paid',NULL,'2026-04-27 07:30:00'),(55,'TRX-026',16,95000.00,'paid',NULL,'2026-04-27 10:20:00'),(56,'TRX-027',17,40000.00,'paid',NULL,'2026-04-27 14:00:00'),(57,'TRX-1777310139-627',8,50000.00,'pending','cebf25f8-e04d-4157-aa3a-3c4b65efb03d','2026-04-27 17:15:39'),(58,'TRX-1777311843-518',8,45000.00,'pending',NULL,'2026-04-27 17:44:03'),(59,'TRX-1777312151-333',8,45000.00,'pending',NULL,'2026-04-27 17:49:11'),(60,'TRX-1777312353-334',8,45000.00,'pending','fc8e28ab-18e6-408f-920b-9dc2f14b2956','2026-04-27 17:52:33'),(61,'TKT-001',2,890000.00,'paid',NULL,'2026-01-12 02:00:00'),(62,'TKT-002',3,420000.00,'paid',NULL,'2026-01-15 03:30:00'),(63,'TKT-003',4,1250000.00,'paid',NULL,'2026-01-20 06:00:00'),(64,'TKT-004',5,350000.00,'cancelled',NULL,'2026-01-25 01:00:00'),(65,'TKT-005',6,950000.00,'paid',NULL,'2026-01-30 08:20:00'),(66,'TKT-006',7,510000.00,'paid',NULL,'2026-02-02 02:15:00'),(67,'TKT-007',8,420000.00,'pending',NULL,'2026-02-05 05:45:00'),(68,'TKT-008',9,680000.00,'paid',NULL,'2026-02-10 03:00:00'),(69,'TKT-009',10,1500000.00,'paid',NULL,'2026-02-15 07:30:00'),(70,'TKT-010',11,280000.00,'paid',NULL,'2026-02-20 01:20:00'),(71,'TKT-011',12,1150000.00,'paid',NULL,'2026-02-25 06:10:00'),(72,'TKT-012',13,840000.00,'paid',NULL,'2026-03-01 02:00:00'),(73,'TKT-013',14,320000.00,'cancelled',NULL,'2026-03-05 03:30:00'),(74,'TKT-014',15,750000.00,'paid',NULL,'2026-03-10 07:00:00'),(75,'TKT-015',16,460000.00,'paid',NULL,'2026-03-15 01:45:00'),(76,'TKT-016',17,1380000.00,'paid',NULL,'2026-03-20 05:10:00'),(77,'TKT-017',18,590000.00,'paid',NULL,'2026-03-25 02:20:00'),(78,'TKT-018',19,880000.00,'paid',NULL,'2026-03-28 08:00:00'),(79,'TKT-019',20,310000.00,'paid',NULL,'2026-04-02 03:15:00'),(80,'TKT-020',2,2200000.00,'paid',NULL,'2026-04-05 06:30:00'),(81,'TKT-021',3,550000.00,'paid',NULL,'2026-04-10 02:00:00'),(82,'TKT-022',4,1350000.00,'paid',NULL,'2026-04-15 03:00:00'),(83,'TKT-023',5,490000.00,'pending',NULL,'2026-04-20 07:30:00'),(84,'TKT-024',6,2500000.00,'paid',NULL,'2026-04-25 01:20:00'),(85,'TKT-025',7,800000.00,'paid',NULL,'2026-04-28 06:10:00'),(86,'TRX-1777360695-376',8,430000.00,'pending','5588cbf0-99ea-4f36-8327-23c94dc8083c','2026-04-28 07:18:15');
/*!40000 ALTER TABLE `orders` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permissions`
--

DROP TABLE IF EXISTS `permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permissions` (
  `id` int NOT NULL AUTO_INCREMENT,
  `perm_key` varchar(50) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `label` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `perm_key` (`perm_key`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permissions`
--

LOCK TABLES `permissions` WRITE;
/*!40000 ALTER TABLE `permissions` DISABLE KEYS */;
INSERT INTO `permissions` VALUES (1,'product_view','Melihat Daftar Produk'),(2,'product_manage','Tambah/Edit/Hapus Produk'),(3,'order_view','Melihat Pesanan'),(4,'order_manage','Mengubah Status Pesanan'),(5,'user_manage','Kelola Pengguna (Banned/Promote)'),(6,'settings_manage','Mengubah Pengaturan Website'),(7,'report_view','Melihat Laporan Keuangan');
/*!40000 ALTER TABLE `permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `products`
--

DROP TABLE IF EXISTS `products`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `products` (
  `id` int NOT NULL AUTO_INCREMENT,
  `title` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `slug` varchar(150) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `category` varchar(50) COLLATE utf8mb4_general_ci DEFAULT 'Manga',
  `price` decimal(10,2) DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `description` text COLLATE utf8mb4_general_ci,
  `stock` int DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=100 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `products`
--

LOCK TABLES `products` WRITE;
/*!40000 ALTER TABLE `products` DISABLE KEYS */;
INSERT INTO `products` VALUES (1,'Aerostride Backpack','aerostride-backpack','Backpack',890000.00,'bag-backpack-1.jpg','Desain aerodinamis untuk mobilitas tinggi di perkotaan.',12,'2026-01-10 02:00:00'),(2,'Luna Crescent Sling','luna-crescent-sling','Sling Bag',420000.00,'bag-sling-1.jpg','Bentuk bulan sabit yang ergonomis dan mengikuti lekuk tubuh.',25,'2026-01-12 03:00:00'),(3,'Titanium Grid Tote','titanium-grid-tote','Tote Bag',350000.00,'bag-tote-1.jpg','Material tahan robek dengan pola grid teknis yang kuat.',18,'2026-01-15 01:30:00'),(4,'Zenith Commuter Pack','zenith-commuter-pack','Backpack',1150000.00,'bag-backpack-2.jpg','Kompartemen terorganisir untuk laptop dan gadget profesional.',8,'2026-01-18 06:20:00'),(5,'Nova Mini Crossbody','nova-mini-crossbody','Sling Bag',380000.00,'bag-sling-2.jpg','Kecil namun luas, cukup untuk kebutuhan esensial harian.',30,'2026-01-20 08:45:00'),(6,'Ethereal Silk Tote','ethereal-silk-tote','Tote Bag',550000.00,'bag-tote-2.jpg','Tekstur halus dengan kekuatan beban hingga 10kg.',10,'2026-01-22 02:15:00'),(7,'Vortex Sport Ruck','vortex-sport-ruck','Backpack',920000.00,'bag-backpack-3.jpg','Dilengkapi ventilasi udara ekstra untuk penggunaan aktif.',15,'2026-01-25 00:00:00'),(8,'Orbit Tech Pouch','orbit-tech-pouch','Sling Bag',290000.00,'bag-sling-3.jpg','Proteksi maksimal untuk kamera mirrorless dan lensa.',40,'2026-01-28 05:10:00'),(9,'Prism Reflective Tote','prism-reflective-tote','Tote Bag',480000.00,'bag-tote-3.jpg','Memantulkan cahaya dalam gelap, aman untuk bersepeda malam.',14,'2026-02-01 11:20:00'),(10,'Summit Expedition 50L','summit-expedition-50l','Backpack',1650000.00,'bag-backpack-4.jpg','Kapasitas besar untuk pendakian dan perjalanan lintas alam.',5,'2026-02-02 23:40:00'),(11,'Shadow Stealth Sling','shadow-stealth-sling','Sling Bag',510000.00,'bag-sling-4.jpg','Material anti-air hitam pekat dengan resleting tersembunyi.',22,'2026-02-05 03:55:00'),(12,'Atlas Cargo Tote','atlas-cargo-tote','Tote Bag',420000.00,'bag-tote-4.jpg','Banyak saku eksternal untuk aksesibilitas cepat.',20,'2026-02-08 07:30:00'),(13,'Ion Light Pack','ion-light-pack','Backpack',680000.00,'bag-backpack-5.jpg','Sangat ringan, terasa seperti tidak memakai tas.',17,'2026-02-10 01:10:00'),(14,'Pulse Running Sling','pulse-running-sling','Sling Bag',320000.00,'bag-sling-5.jpg','Stabil dan tidak bergoyang saat digunakan berlari.',35,'2026-02-12 09:00:00'),(15,'Legacy Leather Tote','legacy-leather-tote','Tote Bag',1250000.00,'bag-tote-5.jpg','Dibuat dari kulit asli kualitas terbaik yang tahan lama.',6,'2026-02-14 02:00:00'),(16,'Nexus Urban Pack','nexus- urban-pack','Backpack',840000.00,'bag-backpack-6.jpg','Sempurna untuk pekerja kreatif di tengah kota.',13,'2026-02-16 03:30:00'),(17,'Apex Camera Sling','apex-camera-sling','Sling Bag',750000.00,'bag-sling-6.jpg','Padding interior yang tebal untuk melindungi kamera.',9,'2026-02-18 06:50:00'),(18,'Kinetics Market Tote','kinetics-market-tote','Tote Bag',250000.00,'bag-tote-6.jpg','Dapat dilipat kecil saat tidak digunakan, ramah lingkungan.',50,'2026-02-20 00:20:00'),(19,'Rogue Tactical Ruck','rogue-tactical-ruck','Backpack',1380000.00,'bag-backpack-7.jpg','Sistem pengait MOLLE untuk tambahan aksesori.',7,'2026-02-22 08:15:00'),(20,'Flow Minimalist Sling','flow-minimalist-sling','Sling Bag',399000.00,'bag-sling-7.jpg','Garis desain yang bersih tanpa detail berlebihan.',28,'2026-02-24 04:00:00'),(21,'Aura Mesh Carrier','aura-mesh-carrier','Tote Bag',310000.00,'bag-tote-7.jpg','Material jaring transparan yang sirkulatif dan modern.',19,'2026-02-26 02:45:00'),(22,'Breeze Airflow Pack','breeze-airflow-pack','Backpack',770000.00,'bag-backpack-8.jpg','Teknologi sirkulasi udara punggung tercanggih.',11,'2026-02-28 01:30:00'),(23,'Drift Bike Sling','drift-bike-sling','Sling Bag',460000.00,'bag-sling-8.jpg','Dilengkapi strap dada tambahan agar tidak bergeser saat bersepeda.',14,'2026-03-01 23:10:00'),(24,'Symmetry Office Tote','symmetry-office-tote','Tote Bag',690000.00,'bag-tote-8.jpg','Tampilan formal yang cocok untuk pertemuan bisnis.',12,'2026-03-04 03:00:00'),(25,'Vanguard Shield Pack','vanguard-shield-pack','Backpack',1450000.00,'bag-backpack-9.jpg','Cangkang keras untuk perlindungan barang pecah belah.',4,'2026-03-06 05:40:00'),(26,'Swift Courier Bag','swift-courier-bag','Sling Bag',580000.00,'bag-sling-9.jpg','Kapasitas besar dengan sistem bukaan cepat.',21,'2026-03-08 07:20:00'),(27,'Origin Hemp Tote','origin-hemp-tote','Tote Bag',330000.00,'bag-tote-9.jpg','Serat rami alami yang sangat kuat dan berkelanjutan.',25,'2026-03-10 00:50:00'),(28,'Nomad Digital Pack','nomad-digital-pack','Backpack',960000.00,'bag-backpack-10.jpg','Dilengkapi kantong khusus powerbank dan manajemen kabel.',10,'2026-03-12 02:10:00'),(29,'Volt Gadget Sling','volt-gadget-sling','Sling Bag',490000.00,'bag-sling-10.jpg','Slot tablet berlapis beludru untuk mencegah goresan.',16,'2026-03-14 06:00:00'),(30,'Canvas Master Tote','canvas-master-tote','Tote Bag',280000.00,'bag-tote-10.jpg','Klasik Taskita dengan kanvas 14oz yang sangat tebal.',45,'2026-03-16 01:00:00'),(31,'Alpha Sector Backpack','alpha-sector-backpack','Backpack',820000.00,'bag-backpack-11.jpg','Edisi militer harian untuk daya tahan ekstra.',15,'2026-04-28 07:12:03'),(32,'Beta Cross Sling','beta-cross-sling','Sling Bag',430000.00,'bag-sling-11.jpg','Gaya menyilang yang modern untuk pria maupun wanita.',20,'2026-04-28 07:12:03'),(33,'Gamma Work Tote','gamma-work-tote','Tote Bag',510000.00,'bag-tote-11.jpg','Ukuran besar yang pas untuk dokumen A3.',12,'2026-04-28 07:12:03'),(34,'Delta Hiker Pack','delta-hiker-pack','Backpack',1100000.00,'bag-backpack-12.jpg','Ringan dan kompatibel dengan water bladder.',8,'2026-04-28 07:12:03'),(35,'Epsilon Tech Sling','epsilon-tech-sling','Sling Bag',560000.00,'bag-sling-12.jpg','Aksen reflektif neon untuk visibilitas malam hari.',14,'2026-04-28 07:12:03'),(36,'Zeta Eco Tote','zeta-eco-tote','Tote Bag',180000.00,'bag-tote-12.jpg','Material daur ulang botol plastik laut.',60,'2026-04-28 07:12:03'),(37,'Omega Apex Pack','omega-apex-pack','Backpack',1900000.00,'bag-backpack-13.jpg','Koleksi tertinggi dengan detail jahitan tangan.',3,'2026-04-28 07:12:03'),(38,'Clover Mini Sling','clover-mini-sling','Sling Bag',340000.00,'bag-sling-13.jpg','Bentuk mungil untuk membawa dompet dan lipstik.',33,'2026-04-28 07:12:03'),(39,'Fabric Structure Tote','fabric-structure-tote','Tote Bag',470000.00,'bag-tote-13.jpg','Mempertahankan bentuknya meskipun dalam keadaan kosong.',15,'2026-04-28 07:12:03'),(40,'Urban Scout Ruck','urban-scout-ruck','Backpack',790000.00,'bag-backpack-14.jpg','Inspirasi tas pengakap dengan fitur modern.',18,'2026-04-28 07:12:03'),(41,'Mesa Sidebag','mesa-sidebag','Sling Bag',370000.00,'bag-sling-14.jpg','Pas di pinggang atau di bahu dengan strap lebar.',25,'2026-04-28 07:12:03'),(42,'Gale Wind Tote','gale-wind-tote','Tote Bag',299000.00,'bag-tote-14.jpg','Material parasut tipis namun tidak bisa robek.',22,'2026-04-28 07:12:03'),(43,'Frost Winter Pack','frost-winter-pack','Backpack',1150000.00,'bag-backpack-15.jpg','Padding ekstra untuk melindungi barang dari suhu ekstrem.',6,'2026-04-28 07:12:03'),(44,'Heat Wave Sling','heat-wave-sling','Sling Bag',410000.00,'bag-sling-15.jpg','Warna vibrant yang menonjol di tengah keramaian.',19,'2026-04-28 07:12:03'),(45,'Oasis Water Tote','oasis-water-tote','Tote Bag',320000.00,'bag-tote-15.jpg','Bagian bawah berlapis karet, aman diletakkan di tanah basah.',27,'2026-04-28 07:12:03'),(46,'Terra Earth Pack','terra-earth-pack','Backpack',880000.00,'bag-backpack-16.jpg','Warna terracotta alami dengan cat organik.',14,'2026-04-28 07:12:03'),(47,'Astro Space Sling','astro-space-sling','Sling Bag',620000.00,'bag-sling-16.jpg','Material foil metalik yang sangat futuristik.',10,'2026-04-28 07:12:03'),(48,'Comet Daily Tote','comet-daily-tote','Tote Bag',240000.00,'bag-tote-16.jpg','Partner belanja harian yang handal.',40,'2026-04-28 07:12:03'),(49,'Hydra Multi Pack','hydra-multi-pack','Backpack',1250000.00,'bag-backpack-17.jpg','Tiga tas dalam satu paket yang bisa dilepas pasang.',9,'2026-04-28 07:12:03'),(50,'Pulsar Speed Sling','pulsar-speed-sling','Sling Bag',480000.00,'bag-sling-17.jpg','Gesper magnetik Fidlock untuk pelepasan instan.',15,'2026-04-28 07:12:03'),(51,'Solar Flare Tote','solar-flare-tote','Tote Bag',590000.00,'bag-tote-17.jpg','Material berubah warna saat terkena sinar matahari.',11,'2026-04-28 07:12:03'),(52,'Nebula Cloud Pack','nebula-cloud-pack','Backpack',980000.00,'bag-backpack-18.jpg','Sangat empuk seperti menggendong awan.',12,'2026-04-28 07:12:03'),(53,'Quasar Hidden Sling','quasar-hidden-sling','Sling Bag',530000.00,'bag-sling-18.jpg','Sangat tipis, bisa dipakai di balik jaket.',13,'2026-04-28 07:12:03'),(54,'Zen Bamboo Tote','zen-bamboo-tote','Tote Bag',450000.00,'bag-tote-18.jpg','Pegangan dari bambu asli yang halus.',16,'2026-04-28 07:12:03'),(55,'Titan Rucksack','titan-rucksack','Backpack',1500000.00,'bag-backpack-19.jpg','Kapasitas angkut beban hingga 30kg.',5,'2026-04-28 07:12:03'),(56,'Ghost Transparent Sling','ghost-transparent-sling','Sling Bag',360000.00,'bag-sling-19.jpg','Material PVC bening kualitas tinggi.',20,'2026-04-28 07:12:03'),(57,'Minimal Arch Tote','minimal-arch-tote','Tote Bag',390000.00,'bag-tote-19.jpg','Gaya arsitektural dengan potongan laser.',18,'2026-04-28 07:12:03'),(58,'Coda Final Pack','coda-final-pack','Backpack',1100000.00,'bag-backpack-20.jpg','Desain penutup roll-top untuk kapasitas fleksibel.',7,'2026-04-28 07:12:03'),(59,'Echo Voice Sling','echo-voice-sling','Sling Bag',470000.00,'bag-sling-20.jpg','Dilengkapi saku kedap suara untuk HP.',22,'2026-04-28 07:12:03'),(60,'Rhythm Wave Tote','rhythm-wave-tote','Tote Bag',310000.00,'bag-tote-20.jpg','Pola gelombang pada tekstur kain.',28,'2026-04-28 07:12:03'),(61,'Vector Line Pack','vector-line-pack','Backpack',820000.00,'bag-backpack-21.jpg','Aksen garis simetris yang sangat tajam.',16,'2026-04-28 07:12:03'),(62,'Pixel Art Sling','pixel-art-sling','Sling Bag',440000.00,'bag-sling-21.jpg','Desain retro kotak-kotak ala 8-bit.',25,'2026-04-28 07:12:03'),(63,'Voxel Block Tote','voxel-block-tote','Tote Bag',490000.00,'bag-tote-21.jpg','Bentuk kubus yang kaku dan unik.',14,'2026-04-28 07:12:03'),(64,'Forge Iron Pack','forge-iron-pack','Backpack',1300000.00,'bag-backpack-22.jpg','Material kanvas lilin yang semakin bagus seiring usia.',6,'2026-04-28 07:12:03'),(65,'Anvil Heavy Sling','anvil-heavy-sling','Sling Bag',670000.00,'bag-sling-22.jpg','Strap sangat lebar untuk distribusi berat.',8,'2026-04-28 07:12:03'),(66,'Hammer Hard Tote','hammer-hard-tote','Tote Bag',540000.00,'bag-tote-22.jpg','Sangat kuat, tahan terhadap benturan benda tajam.',10,'2026-04-28 07:12:03'),(67,'Aero Flight Pack','aero-flight-pack','Backpack',1050000.00,'bag-backpack-23.jpg','Ukuran pas untuk kabin pesawat internasional.',9,'2026-04-28 07:12:03'),(68,'Jetstream Sling','jetstream-sling','Sling Bag',520000.00,'bag-sling-23.jpg','Akses resleting ganda dari dua sisi.',15,'2026-04-28 07:12:03'),(69,'Terminal Travel Tote','terminal-travel-tote','Tote Bag',430000.00,'bag-tote-23.jpg','Dilengkapi strap belakang untuk diselipkan ke koper.',20,'2026-04-28 07:12:03'),(70,'Nomad Soul Pack','nomad-soul-pack','Backpack',890000.00,'bag-backpack-24.jpg','Untuk jiwa petualang yang jarang pulang.',14,'2026-04-28 07:12:03'),(71,'Vagabond Sling','vagabond-sling','Sling Bag',410000.00,'bag-sling-24.jpg','Tampilan kumal yang sengaja didesain estetik.',30,'2026-04-28 07:12:03'),(72,'Drifter Canvas Tote','drifter-canvas-tote','Tote Bag',290000.00,'bag-tote-24.jpg','Simple, fungsional, dan sangat murah hati kapasitasnya.',35,'2026-04-28 07:12:03'),(73,'Iconic Core Pack','iconic-core-pack','Backpack',750000.00,'bag-backpack-25.jpg','Produk pertama yang mendefinisikan Taskita.',25,'2026-04-28 07:12:03'),(74,'Legendary Sling','legendary-sling','Sling Bag',490000.00,'bag-sling-25.jpg','Telah digunakan oleh ribuan member Taskita.',20,'2026-04-28 07:12:03'),(75,'Classic Heritage Tote','classic-heritage-tote','Tote Bag',350000.00,'bag-tote-25.jpg','Model yang tidak akan pernah ketinggalan zaman.',30,'2026-04-28 07:12:03'),(76,'Futura Neon Pack','futura-neon-pack','Backpack',1100000.00,'bag-backpack-26.jpg','Detail LED pada logo yang bisa menyala.',12,'2026-04-28 07:12:03'),(77,'Cyberpunk Sling X','cyberpunk-sling-x','Sling Bag',780000.00,'bag-sling-26.jpg','Gaya futuristik dystopia yang sangat bold.',10,'2026-04-28 07:12:03'),(78,'Matrix Digital Tote','matrix-digital-tote','Tote Bag',560000.00,'bag-tote-26.jpg','Pola kode digital pada seluruh permukaan tas.',15,'2026-04-28 07:12:03'),(79,'Brave Front Pack','brave-front-pack','Backpack',920000.00,'bag-backpack-27.jpg','Resleting di bagian depan untuk akses laptop instan.',14,'2026-04-28 07:12:03'),(80,'Valor Side Sling','valor-side-sling','Sling Bag',460000.00,'bag-sling-27.jpg','Material Cordura 500D yang seimbang kekuatannya.',22,'2026-04-28 07:12:03'),(81,'Honor Bound Tote','honor-bound-tote','Tote Bag',380000.00,'bag-tote-27.jpg','Dilengkapi saku rahasia di bagian dalam.',18,'2026-04-28 07:12:03'),(82,'Serene Morning Pack','serene-morning-pack','Backpack',720000.00,'bag-backpack-28.jpg','Warna pastel yang menenangkan.',20,'2026-04-28 07:12:03'),(83,'Calm River Sling','calm-river-sling','Sling Bag',340000.00,'bag-sling-28.jpg','Anti air dan bisa mengapung di permukaan air.',26,'2026-04-28 07:12:03'),(84,'Peaceful Forest Tote','peaceful-forest-tote','Tote Bag',270000.00,'bag-tote-28.jpg','Bahan rami hijau hutan yang sangat alami.',30,'2026-04-28 07:12:03'),(85,'Wilderness Ruck','wilderness-ruck','Backpack',1400000.00,'bag-backpack-29.jpg','Untuk bertahan hidup di hutan selama 3 hari.',5,'2026-04-28 07:12:03'),(86,'Hunter Stealth Sling','hunter-stealth-sling','Sling Bag',590000.00,'bag-sling-29.jpg','Warna kamuflase yang sangat halus.',12,'2026-04-28 07:12:03'),(87,'Gatherer Large Tote','gatherer-large-tote','Tote Bag',410000.00,'bag-tote-29.jpg','Sangat besar, bisa menampung belanjaan seminggu.',15,'2026-04-28 07:12:03'),(88,'Urban Legend Pack','urban-legend-pack','Backpack',880000.00,'bag-backpack-30.jpg','Tas paling populer di kalangan mahasiswa Palu.',15,'2026-04-28 07:12:03'),(89,'Street Wise Sling','street-wise-sling','Sling Bag',420000.00,'bag-sling-30.jpg','Kecil dan tidak membatasi ruang gerak.',25,'2026-04-28 07:12:03'),(90,'Park Walk Tote','park-walk-tote','Tote Bag',230000.00,'bag-tote-30.jpg','Tas kain tipis untuk jalan-jalan sore.',50,'2026-04-28 07:12:03'),(91,'Summit Peak 70L','summit-peak-70l','Backpack',2200000.00,'bag-backpack-31.jpg','Kapasitas monster untuk ekspedisi salju.',3,'2026-04-28 07:12:03'),(92,'Glacier Sling','glacier-sling','Sling Bag',550000.00,'bag-sling-31.jpg','Material transparan seperti es.',10,'2026-04-28 07:12:03'),(93,'Tundra Fleece Tote','tundra-fleece-tote','Tote Bag',480000.00,'bag-tote-31.jpg','Bahan bulu sintetis yang sangat hangat.',12,'2026-04-28 07:12:03'),(94,'Magma Core Pack','magma-core-pack','Backpack',1350000.00,'bag-backpack-32.jpg','Warna gradasi merah jingga yang panas.',6,'2026-04-28 07:12:03'),(95,'Lava Flow Sling','lava-flow-sling','Sling Bag',490000.00,'bag-sling-32.jpg','Tekstur kulit jeruk yang sangat tangguh.',14,'2026-04-28 07:12:03'),(96,'Ash Gray Tote','ash-gray-tote','Tote Bag',310000.00,'bag-tote-32.jpg','Warna abu-abu netral yang sangat elegan.',24,'2026-04-28 07:12:03'),(97,'Taskita Kinetic V100','taskita-kinetic-v100','Backpack',2500000.00,'bag-backpack-33.jpg','Edisi perayaan data ke-100 Taskita.',2,'2026-04-28 07:12:03'),(98,'The Centurion Sling','the-centurion-sling','Sling Bag',1000000.00,'bag-sling-33.jpg','Hanya diproduksi satu buah di dunia.',1,'2026-04-28 07:12:03'),(99,'Century Master Tote','century-master-tote','Tote Bag',800000.00,'bag-tote-33.jpg','Penutup sempurna dari koleksi 100 objek.',10,'2026-04-28 07:12:03');
/*!40000 ALTER TABLE `products` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permissions`
--

DROP TABLE IF EXISTS `role_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permissions` (
  `role` varchar(20) COLLATE utf8mb4_general_ci NOT NULL,
  `perm_key` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  PRIMARY KEY (`role`,`perm_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permissions`
--

LOCK TABLES `role_permissions` WRITE;
/*!40000 ALTER TABLE `role_permissions` DISABLE KEYS */;
INSERT INTO `role_permissions` VALUES ('admin','order_manage'),('admin','order_view'),('admin','product_manage'),('admin','product_view'),('super_admin','order_manage'),('super_admin','order_view'),('super_admin','product_manage'),('super_admin','product_view'),('super_admin','report_view'),('super_admin','settings_manage'),('super_admin','user_manage'),('user','order_view'),('user','product_view');
/*!40000 ALTER TABLE `role_permissions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `settings`
--

DROP TABLE IF EXISTS `settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `settings` (
  `setting_key` varchar(50) COLLATE utf8mb4_general_ci NOT NULL,
  `setting_value` text COLLATE utf8mb4_general_ci,
  PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `settings`
--

LOCK TABLES `settings` WRITE;
/*!40000 ALTER TABLE `settings` DISABLE KEYS */;
INSERT INTO `settings` VALUES ('site_logo','logo-taskita.png');
/*!40000 ALTER TABLE `settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int NOT NULL AUTO_INCREMENT,
  `fullname` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `email` varchar(100) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `google_id` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `role` enum('super_admin','admin','user') COLLATE utf8mb4_general_ci DEFAULT 'user',
  `twofa_secret` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `failed_attempts` int DEFAULT '0',
  `last_failed_at` datetime DEFAULT NULL,
  `locked_until` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `is_verified` tinyint(1) DEFAULT '0',
  `verification_code` varchar(6) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reset_token` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `reset_expires_at` datetime DEFAULT NULL,
  `is_2fa_enabled` tinyint(1) DEFAULT '0',
  `two_fa_code` varchar(6) COLLATE utf8mb4_general_ci DEFAULT NULL,
  `two_fa_expires_at` datetime DEFAULT NULL,
  `image` varchar(255) COLLATE utf8mb4_general_ci DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=39 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (4,'wahyu firmansyah','wahyufirmansyahwf77959@gmail.com','113016230417408981849','$2y$10$l.2JB2br3K27yEpzu2mtJ.Y7NphL2aWTBWTVg3No5SPcqRpZoD0l2','super_admin',NULL,0,'2026-07-03 00:27:51',NULL,'2025-12-12 20:51:05',1,'702873',NULL,NULL,0,NULL,NULL,'avatar_4_1765581170.png'),(7,'admin','qwertykyuun@gmail.com',NULL,'$2y$10$r9SUfFjJxHFiSOFjwNEQ1OBd6TllCIBDvOwVJvJkg.CgIeAnihfY2','admin',NULL,0,NULL,NULL,'2026-04-27 16:05:38',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(8,'user','darksaber659@gmail.com',NULL,'$2y$10$XtEIj3aEhlcJH8fxg/PGUue1RSrAVqZEnb9.JDvDeozh3weKjwRZq','user',NULL,0,NULL,NULL,'2026-04-27 16:09:27',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(9,'Budi Santoso','budi@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-20 02:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(10,'Siti Aminah','siti@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-21 03:30:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(11,'Andi Wijaya','andi@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-22 01:15:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(12,'Rina Pratama','rina@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-23 06:20:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(13,'Eko Prasetyo','eko@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-24 08:45:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(14,'Dewi Lestari','dewi@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-25 02:10:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(15,'Fajar Ramadhan','fajar@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-25 11:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(16,'Gita Gutawa','gita@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-26 00:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(17,'Heri Kurniawan','heri@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-27 05:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(18,'Ika Putri','ika@mail.com',NULL,'$2y$10$l.2JB2br3K27yEpzu2mtJ','user',NULL,0,NULL,NULL,'2026-04-27 12:30:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(19,'Andi Pratama','andi.pratama@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-01-05 00:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(20,'Siti Nurhaliza','siti.nur@yahoo.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-01-07 01:30:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(21,'Mohammad Fadil','fadil.palu@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-01-10 06:20:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(22,'Dewi Sartika','dewi.s@outlook.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-01-15 02:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(23,'Rizky Ramadhan','rizky.r@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-01-20 08:45:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(24,'Bambang Pamungkas','bambang.p@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-02-01 03:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(25,'Indah Permatasari','indah.p@yahoo.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-02-05 05:15:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(26,'Fajar Sadboy','fajar.s@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-02-10 07:30:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(27,'Eko Prasetyo','eko.p@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-02-15 01:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(28,'Ayu Tingting','ayu.t@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-02-20 02:45:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(29,'Gibran Rakabuming','gibran.r@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-03-01 00:20:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(30,'Selvi Ananda','selvi.a@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-03-05 06:15:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(31,'Prabowo Subianto','prabowo.s@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-03-10 04:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(32,'Ganjar Pranowo','ganjar.p@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-03-15 08:30:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(33,'Anies Baswedan','anies.b@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-03-20 02:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(34,'Muhaimin Iskandar','cak.imin@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-04-01 03:20:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(35,'Mahfud MD','mahfud.md@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-04-05 01:45:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(36,'Sandiaga Uno','sandi.uno@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-04-10 05:10:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(37,'Luhut Binsar','luhut.b@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-04-15 07:00:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL),(38,'Sri Mulyani','sri.m@gmail.com',NULL,'$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi','user',NULL,0,NULL,NULL,'2026-04-20 02:30:00',1,NULL,NULL,NULL,0,NULL,NULL,NULL);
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

-- Dump completed on 2026-07-03  2:43:04
