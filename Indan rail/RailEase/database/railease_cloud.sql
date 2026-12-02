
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
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `actor_type` enum('user','employee') NOT NULL,
  `actor_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `audit_logs` DISABLE KEYS */;
INSERT INTO `audit_logs` VALUES (1,'employee',1,'Updated train #12301 (Howrah Rajdhani Express) - Status: active','::1','2026-12-01 17:52:00'),(2,'employee',1,'Updated RailMadad ticket #1 to RESOLVED','::1','2026-12-01 17:52:18'),(3,'user',1,'Passenger logged in','127.0.0.1','2026-12-01 18:03:29'),(4,'user',1,'Booked PNR 4526812162 (#12301, 1 Pax, ₹1755)','127.0.0.1','2026-12-01 18:03:29'),(5,'employee',2,'Employee logged in','127.0.0.1','2026-12-01 18:03:29'),(6,'user',1,'Booked PNR 6237700964 (#22436, 1 Pax, ₹1450)','::1','2026-12-01 18:06:44'),(7,'user',1,'Passenger logged in','127.0.0.1','2026-12-01 18:14:57'),(8,'user',1,'Booked PNR 2451670476 (#12556, 1 Pax, ₹382.5)','127.0.0.1','2026-12-01 18:14:57'),(9,'user',1,'Booked PNR 4525148366 (#22436, 1 Pax, ₹2100)','::1','2026-12-01 18:21:39'),(10,'user',1,'Passenger logged in','::1','2026-12-01 18:53:25'),(11,'user',1,'Booked PNR 4521595519 (#12001, 1 Pax, ₹1290)','::1','2026-12-01 18:54:15'),(12,'user',1,'Passenger logged in','127.0.0.1','2026-12-01 18:54:52'),(13,'user',1,'Booked PNR 8142817816 (#25222, 1 Pax, ₹480)','::1','2026-12-01 18:57:12');
/*!40000 ALTER TABLE `audit_logs` ENABLE KEYS */;
DROP TABLE IF EXISTS `bookings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bookings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pnr_number` varchar(10) NOT NULL,
  `user_id` int(11) NOT NULL,
  `train_id` int(11) NOT NULL,
  `journey_date` date NOT NULL,
  `travel_class` enum('SL','3A','2A','1A') NOT NULL,
  `total_passengers` int(11) NOT NULL DEFAULT 1,
  `base_fare` decimal(10,2) NOT NULL,
  `discount_amount` decimal(10,2) DEFAULT 0.00,
  `final_fare` decimal(10,2) NOT NULL,
  `coupon_used` varchar(20) DEFAULT NULL,
  `booking_status` enum('CONFIRMED','RAC','WAITLIST','CANCELLED') DEFAULT 'CONFIRMED',
  `auto_booked` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `pnr_number` (`pnr_number`),
  KEY `user_id` (`user_id`),
  KEY `train_id` (`train_id`),
  CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `bookings_ibfk_2` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `bookings` DISABLE KEYS */;
INSERT INTO `bookings` VALUES (1,'4526812162',1,1,'2026-12-05','3A',1,1950.00,195.00,1755.00,'RAIL10','CONFIRMED',1,'2026-12-01 18:03:29'),(2,'6237700964',1,4,'2026-12-09','3A',1,1450.00,0.00,1450.00,NULL,'CONFIRMED',1,'2026-12-01 18:06:44'),(3,'2451670476',1,2,'2026-12-06','SL',1,425.00,42.50,382.50,'RAIL10','CONFIRMED',1,'2026-12-01 18:14:57'),(4,'4525148366',1,4,'2026-12-23','2A',1,2100.00,0.00,2100.00,NULL,'CONFIRMED',1,'2026-12-01 18:21:39'),(5,'4521595519',1,28,'2026-12-01','3A',1,1290.00,0.00,1290.00,NULL,'CONFIRMED',1,'2026-12-01 18:54:15'),(6,'8142817816',1,52,'2026-12-05','SL',1,480.00,0.00,480.00,NULL,'CONFIRMED',1,'2026-12-01 18:57:12');
/*!40000 ALTER TABLE `bookings` ENABLE KEYS */;
DROP TABLE IF EXISTS `cancellations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cancellations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `refund_amount` decimal(10,2) NOT NULL,
  `cancellation_charge` decimal(10,2) NOT NULL,
  `cancelled_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`),
  CONSTRAINT `cancellations_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `cancellations` DISABLE KEYS */;
/*!40000 ALTER TABLE `cancellations` ENABLE KEYS */;
DROP TABLE IF EXISTS `coupons`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `coupons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `discount_percent` int(11) NOT NULL DEFAULT 10,
  `max_discount` decimal(10,2) DEFAULT 500.00,
  `valid_until` date NOT NULL,
  `status` enum('active','expired') DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `coupons` DISABLE KEYS */;
INSERT INTO `coupons` VALUES (1,'RAIL10',10,200.00,'2027-12-31','active'),(2,'FESTIVE20',20,500.00,'2027-12-31','active'),(3,'ANKITVIP',25,1000.00,'2027-12-31','active');
/*!40000 ALTER TABLE `coupons` ENABLE KEYS */;
DROP TABLE IF EXISTS `employees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `employees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `emp_code` varchar(20) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `role` enum('admin','station_master','clerk') DEFAULT 'admin',
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_code` (`emp_code`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `employees` DISABLE KEYS */;
INSERT INTO `employees` VALUES (1,'EMP001','Ankit (Chief Controller)','admin@railease.test','admin','$2y$10$YfvX6pFiWEUDtPyA/XA2HusSmsmJgtmT6XZvw/5VH0WsLIbbqdQo.','2026-11-27 11:44:57'),(2,'EMP002','Raaj (System Controller)','raaj@railease.test','admin','$2y$10$YfvX6pFiWEUDtPyA/XA2HusSmsmJgtmT6XZvw/5VH0WsLIbbqdQo.','2026-12-01 18:01:35');
/*!40000 ALTER TABLE `employees` ENABLE KEYS */;
DROP TABLE IF EXISTS `passengers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `passengers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `age` int(11) NOT NULL,
  `gender` enum('M','F','O') NOT NULL,
  `berth_preference` varchar(20) DEFAULT 'NO_PREF',
  `allocated_berth` varchar(20) DEFAULT NULL,
  `coach_number` varchar(10) DEFAULT NULL,
  `current_status` varchar(20) DEFAULT 'CNF',
  PRIMARY KEY (`id`),
  KEY `booking_id` (`booking_id`),
  CONSTRAINT `passengers_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `passengers` DISABLE KEYS */;
INSERT INTO `passengers` VALUES (1,1,'Ankit Tester',22,'M','LOWER','33 (Lower)','B1','CNF'),(2,2,'ankit',22,'M','MIDDLE','10 (Upper)','B3','CNF'),(3,3,'Raaj Maurya',23,'M','LOWER','60 (Lower)','S3','CNF'),(4,4,'ankit',13,'M','LOWER','20 (Lower)','A2','CNF'),(5,5,'ankit',22,'M','MIDDLE','59 (Lower)','B2','CNF'),(6,6,'ankit',22,'M','MIDDLE','49 (Side Upper)','S3','CNF');
/*!40000 ALTER TABLE `passengers` ENABLE KEYS */;
DROP TABLE IF EXISTS `payments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `payments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `booking_id` int(11) NOT NULL,
  `transaction_id` varchar(50) NOT NULL,
  `upi_id` varchar(100) DEFAULT NULL,
  `payment_method` enum('UPI_QR','UPI_ID','CARD','NETBANKING') DEFAULT 'UPI_QR',
  `amount` decimal(10,2) NOT NULL,
  `payment_status` enum('SUCCESS','PENDING','FAILED','REFUNDED') DEFAULT 'SUCCESS',
  `paid_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaction_id` (`transaction_id`),
  KEY `booking_id` (`booking_id`),
  CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `payments` DISABLE KEYS */;
INSERT INTO `payments` VALUES (1,1,'TXNA60DFFCD2396','ankit@okaxis','UPI_QR',1755.00,'SUCCESS','2026-12-01 18:03:29'),(2,2,'TXNA02EEF357A21','Ankit Sharma@okaxis','UPI_QR',1450.00,'SUCCESS','2026-12-01 18:06:44'),(3,3,'433598765432','raaj@slc','UPI_QR',382.50,'SUCCESS','2026-12-01 18:14:57'),(4,4,'010803997099','ankitsharma@upi','UPI_QR',2100.00,'SUCCESS','2026-12-01 18:21:39'),(5,5,'TXN35CA3F0BA5CC','ankitsharma@upi','UPI_QR',1290.00,'SUCCESS','2026-12-01 18:54:15'),(6,6,'TXN5EE086888E66','ankitsharma@upi','UPI_QR',480.00,'SUCCESS','2026-12-01 18:57:12');
/*!40000 ALTER TABLE `payments` ENABLE KEYS */;
DROP TABLE IF EXISTS `stations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `station_code` varchar(10) NOT NULL,
  `station_name` varchar(100) NOT NULL,
  `city` varchar(50) NOT NULL,
  `state` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `station_code` (`station_code`)
) ENGINE=InnoDB AUTO_INCREMENT=37 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `stations` DISABLE KEYS */;
INSERT INTO `stations` VALUES (1,'NDLS','New Delhi Railway Station','New Delhi','Delhi'),(2,'CNB','Kanpur Central','Kanpur','Uttar Pradesh'),(3,'PRYJ','Prayagraj Junction','Prayagraj','Uttar Pradesh'),(4,'BSB','Varanasi Junction','Varanasi','Uttar Pradesh'),(5,'HWH','Howrah Junction','Kolkata','West Bengal'),(6,'MMCT','Mumbai Central','Mumbai','Maharashtra'),(7,'PUNE','Pune Junction','Pune','Maharashtra'),(8,'ADI','Ahmedabad Junction','Ahmedabad','Gujarat'),(9,'SBC','KSR Bengaluru City','Bengaluru','Karnataka'),(10,'MAS','MGR Chennai Central','Chennai','Tamil Nadu'),(11,'GKP','Gorakhpur Junction','Gorakhpur','Uttar Pradesh'),(12,'PNBE','Patna Junction','Patna','Bihar'),(13,'LKO','Lucknow Charbagh NR','Lucknow','Uttar Pradesh'),(14,'AGC','Agra Cantt','Agra','Uttar Pradesh'),(15,'JP','Jaipur Junction','Jaipur','Rajasthan'),(16,'CDG','Chandigarh Junction','Chandigarh','Chandigarh'),(17,'JAT','Jammu Tawi','Jammu','Jammu & Kashmir'),(18,'ASR','Amritsar Junction','Amritsar','Punjab'),(19,'DDN','Dehradun Terminal','Dehradun','Uttarakhand'),(20,'VGLJ','Virangana Lakshmibai Jhansi','Jhansi','Uttar Pradesh'),(21,'SDAH','Sealdah Terminal','Kolkata','West Bengal'),(22,'RNC','Ranchi Junction','Ranchi','Jharkhand'),(23,'BBS','Bhubaneswar Railway Station','Bhubaneswar','Odisha'),(24,'GHY','Guwahati Junction','Guwahati','Assam'),(25,'PURI','Puri Railway Station','Puri','Odisha'),(26,'TATA','Tatanagar Junction','Jamshedpur','Jharkhand'),(27,'CSMT','Chhatrapati Shivaji Maharaj Terminus','Mumbai','Maharashtra'),(28,'ST','Surat Railway Station','Surat','Gujarat'),(29,'BRC','Vadodara Junction','Vadodara','Gujarat'),(30,'NGP','Nagpur Junction','Nagpur','Maharashtra'),(31,'BPL','Bhopal Junction','Bhopal','Madhya Pradesh'),(32,'INDB','Indore Junction','Indore','Madhya Pradesh'),(33,'SC','Secunderabad Junction','Hyderabad','Telangana'),(34,'BZA','Vijayawada Junction','Vijayawada','Andhra Pradesh'),(35,'ERS','Ernakulam Junction','Kochi','Kerala'),(36,'TVC','Thiruvananthapuram Central','Thiruvananthapuram','Kerala');
/*!40000 ALTER TABLE `stations` ENABLE KEYS */;
DROP TABLE IF EXISTS `support_tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `support_tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_ref` varchar(20) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `pnr_number` varchar(10) DEFAULT NULL,
  `category` enum('MEDICAL_EMERGENCY','TICKET_REFUND','COACH_CLEANLINESS','TRAIN_DELAY','FOOD_CATERING','SECURITY','OTHER') NOT NULL,
  `passenger_name` varchar(100) NOT NULL,
  `passenger_phone` varchar(15) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `description` text NOT NULL,
  `status` enum('OPEN','IN_PROGRESS','RESOLVED','CLOSED') DEFAULT 'OPEN',
  `admin_reply` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `ticket_ref` (`ticket_ref`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `support_tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `support_tickets` DISABLE KEYS */;
INSERT INTO `support_tickets` VALUES (1,'RM-89210',1,'2458910482','COACH_CLEANLINESS','Ankit Sharma','9876543210','Coach B1 Cleanliness Request','Requesting coach floor cleaning and fresh bedroll in coach B1 berth 24.','RESOLVED','Onboard Housekeeping Staff (OBHS) attended at CNB station and resolved.','2026-11-27 11:44:57','2026-11-27 11:44:57'),(2,'RM-93041',1,'2117849201','TICKET_REFUND','Rahul Verma','9871122334','Refund Status for Cancelled Ticket','Cancelled ticket on 26th Nov, inquiry regarding UPI instant refund credit.','IN_PROGRESS','Your refund of Ôé╣780 has been processed via UPI Gateway, reference TXN987213.','2026-11-27 11:44:57','2026-11-27 11:44:57');
/*!40000 ALTER TABLE `support_tickets` ENABLE KEYS */;
DROP TABLE IF EXISTS `train_routes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `train_routes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `train_id` int(11) NOT NULL,
  `station_id` int(11) NOT NULL,
  `stop_order` int(11) NOT NULL,
  `arrival_time` time DEFAULT NULL,
  `departure_time` time DEFAULT NULL,
  `day_number` int(11) DEFAULT 1,
  `distance_km` int(11) DEFAULT 0,
  `platform_number` varchar(5) DEFAULT '1',
  PRIMARY KEY (`id`),
  KEY `train_id` (`train_id`),
  KEY `station_id` (`station_id`),
  CONSTRAINT `train_routes_ibfk_1` FOREIGN KEY (`train_id`) REFERENCES `trains` (`id`) ON DELETE CASCADE,
  CONSTRAINT `train_routes_ibfk_2` FOREIGN KEY (`station_id`) REFERENCES `stations` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=237 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `train_routes` DISABLE KEYS */;
INSERT INTO `train_routes` VALUES (1,1,1,1,NULL,'16:55:00',1,0,'16'),(2,1,2,2,'21:30:00','21:35:00',1,440,'3'),(3,1,3,3,'23:36:00','23:38:00',1,635,'1'),(4,1,12,4,'04:05:00','04:15:00',2,1001,'1'),(5,1,5,5,'09:55:00',NULL,2,1451,'9'),(8,7,5,1,NULL,'16:50:00',1,0,'9'),(9,7,12,2,'22:15:00','22:25:00',1,450,'4'),(10,7,3,3,'02:45:00','02:47:00',2,816,'2'),(11,7,2,4,'04:50:00','04:55:00',2,1011,'2'),(12,7,1,5,'10:05:00',NULL,2,1451,'16'),(15,9,6,1,NULL,'17:00:00',1,0,'4'),(16,9,28,2,'19:43:00','19:48:00',1,263,'1'),(17,9,29,3,'21:06:00','21:16:00',1,392,'2'),(18,9,14,4,'06:15:00','06:18:00',2,1189,'1'),(19,9,1,5,'08:32:00',NULL,2,1384,'3'),(22,3,1,1,NULL,'16:55:00',1,0,'3'),(23,3,14,2,'18:50:00','18:52:00',1,195,'2'),(24,3,29,3,'03:40:00','03:50:00',2,992,'1'),(25,3,28,4,'05:13:00','05:18:00',2,1121,'1'),(26,3,6,5,'08:35:00',NULL,2,1384,'4'),(29,4,1,1,NULL,'06:00:00',1,0,'16'),(30,4,2,2,'10:08:00','10:10:00',1,440,'1'),(31,4,3,3,'12:08:00','12:10:00',1,635,'6'),(32,4,4,4,'14:00:00',NULL,1,759,'1'),(36,12,4,1,NULL,'15:00:00',1,0,'1'),(37,12,3,2,'16:30:00','16:32:00',1,124,'6'),(38,12,2,3,'18:30:00','18:32:00',1,319,'2'),(39,12,1,4,'23:00:00',NULL,1,759,'16'),(43,2,1,1,NULL,'21:25:00',1,0,'12'),(44,2,2,2,'03:10:00','03:15:00',2,440,'4'),(45,2,13,3,'04:45:00','04:55:00',2,512,'2'),(46,2,11,4,'09:45:00',NULL,2,790,'9'),(50,8,11,1,NULL,'16:35:00',1,0,'9'),(51,8,13,2,'21:20:00','21:30:00',1,278,'3'),(52,8,2,3,'23:10:00','23:15:00',1,350,'5'),(53,8,1,4,'05:25:00',NULL,2,790,'12'),(57,6,1,1,NULL,'20:10:00',1,0,'8'),(58,6,14,2,'22:30:00','22:35:00',1,195,'3'),(59,6,20,3,'01:25:00','01:33:00',2,411,'2'),(60,6,31,4,'05:20:00','05:30:00',2,702,'1'),(61,6,30,5,'11:25:00','11:30:00',2,1091,'2'),(62,6,34,6,'21:45:00','21:55:00',2,1756,'6'),(63,6,10,7,'04:30:00','04:45:00',3,2188,'4'),(64,6,35,8,'16:15:00','16:20:00',3,2885,'2'),(65,6,36,9,'20:45:00',NULL,3,3095,'1'),(72,35,27,1,NULL,'21:10:00',1,0,'14'),(73,35,30,2,'09:50:00','10:00:00',2,837,'1'),(74,35,26,3,'01:15:00','01:25:00',3,1718,'3'),(75,35,5,4,'05:50:00',NULL,3,1968,'18'),(79,39,25,1,NULL,'21:55:00',1,0,'2'),(80,39,23,2,'23:05:00','23:10:00',1,62,'1'),(81,39,26,3,'06:25:00','06:35:00',2,482,'2'),(82,39,3,4,'19:20:00','19:25:00',2,1215,'4'),(83,39,2,5,'22:00:00','22:05:00',2,1410,'3'),(84,39,1,6,'04:00:00',NULL,3,1850,'10'),(86,27,1,1,NULL,'06:00:00',1,0,'1'),(87,27,14,2,'07:50:00','07:55:00',1,195,'1'),(88,27,20,3,'10:40:00','10:48:00',1,411,'1'),(89,27,31,4,'14:25:00',NULL,1,702,'1'),(93,37,1,1,NULL,'16:00:00',1,0,'6'),(94,37,14,2,'18:10:00','18:15:00',1,195,'2'),(95,37,20,3,'21:15:00','21:23:00',1,411,'3'),(96,37,31,4,'01:05:00','01:15:00',2,702,'2'),(97,37,30,5,'07:05:00','07:10:00',2,1091,'1'),(98,37,33,6,'17:00:00',NULL,2,1667,'1'),(100,48,1,1,NULL,'07:22:00',1,0,'11'),(101,48,13,2,'17:30:00','17:45:00',1,490,'4'),(102,48,11,3,'23:30:00','23:45:00',1,768,'2'),(103,48,12,4,'06:15:00','06:25:00',2,1020,'3'),(104,48,24,5,'18:00:00',NULL,2,1920,'1'),(107,5,1,1,NULL,'16:20:00',1,0,'1'),(108,10,6,1,NULL,'17:10:00',1,0,'1'),(109,11,1,1,NULL,'17:15:00',1,0,'1'),(110,13,12,1,NULL,'21:45:00',1,0,'1'),(111,14,10,1,NULL,'19:30:00',1,0,'1'),(112,15,1,1,NULL,'23:55:00',1,0,'1'),(113,16,2,1,NULL,'23:55:00',1,0,'1'),(114,17,1,1,NULL,'22:10:00',1,0,'1'),(115,18,3,1,NULL,'22:10:00',1,0,'1'),(116,19,6,1,NULL,'06:00:00',1,0,'1'),(117,20,8,1,NULL,'14:05:00',1,0,'1'),(118,21,6,1,NULL,'17:10:00',1,0,'1'),(119,22,7,1,NULL,'07:15:00',1,0,'1'),(120,23,10,1,NULL,'05:50:00',1,0,'1'),(121,24,9,1,NULL,'13:00:00',1,0,'1'),(122,25,1,1,NULL,'20:20:00',1,0,'1'),(123,26,9,1,NULL,'19:20:00',1,0,'1'),(124,28,31,1,NULL,'15:15:00',1,0,'1'),(125,29,27,1,NULL,'19:05:00',1,0,'1'),(126,30,15,1,NULL,'14:00:00',1,0,'1'),(127,31,1,1,NULL,'20:40:00',1,0,'1'),(128,32,17,1,NULL,'21:25:00',1,0,'1'),(129,33,1,1,NULL,'07:20:00',1,0,'1'),(130,34,18,1,NULL,'16:50:00',1,0,'1'),(131,36,5,1,NULL,'19:50:00',1,0,'1'),(132,38,33,1,NULL,'06:25:00',1,0,'1'),(133,40,1,1,NULL,'22:40:00',1,0,'1'),(134,41,13,1,NULL,'23:30:00',1,0,'1'),(135,42,1,1,NULL,'23:25:00',1,0,'1'),(136,43,1,1,NULL,'06:45:00',1,0,'1'),(137,44,19,1,NULL,'16:55:00',1,0,'1'),(138,45,22,1,NULL,'13:15:00',1,0,'1'),(139,46,5,1,NULL,'05:15:00',1,0,'1'),(140,47,1,1,NULL,'12:20:00',1,0,'1'),(141,49,6,1,NULL,'20:55:00',1,0,'1'),(142,50,32,1,NULL,'17:40:00',1,0,'1'),(170,5,12,2,'04:15:00',NULL,1,520,'2'),(171,10,1,2,'09:43:00',NULL,1,520,'2'),(172,11,6,2,'10:05:00',NULL,1,520,'2'),(173,13,1,2,'10:30:00',NULL,1,520,'2'),(174,14,1,2,'05:10:00',NULL,1,520,'2'),(175,15,2,2,'06:20:00',NULL,1,520,'2'),(176,16,1,2,'06:00:00',NULL,1,520,'2'),(177,17,3,2,'07:00:00',NULL,1,520,'2'),(178,18,1,2,'07:00:00',NULL,1,520,'2'),(179,19,8,2,'11:25:00',NULL,1,520,'2'),(180,20,6,2,'19:30:00',NULL,1,520,'2'),(181,21,7,2,'20:25:00',NULL,1,520,'2'),(182,22,6,2,'10:25:00',NULL,1,520,'2'),(183,23,9,2,'10:20:00',NULL,1,520,'2'),(184,24,10,2,'17:25:00',NULL,1,520,'2'),(185,25,9,2,'12:00:00',NULL,1,520,'2'),(186,26,1,2,'09:00:00',NULL,1,520,'2'),(187,28,1,2,'23:50:00',NULL,1,520,'2'),(188,29,15,2,'12:00:00',NULL,1,520,'2'),(189,30,27,2,'06:55:00',NULL,1,520,'2'),(190,31,17,2,'05:00:00',NULL,1,520,'2'),(191,32,1,2,'05:55:00',NULL,1,520,'2'),(192,33,18,2,'13:30:00',NULL,1,520,'2'),(193,34,1,2,'23:00:00',NULL,1,520,'2'),(194,36,27,2,'04:25:00',NULL,1,520,'2'),(195,38,1,2,'08:00:00',NULL,1,520,'2'),(196,40,25,2,'05:25:00',NULL,1,520,'2'),(197,41,1,2,'07:25:00',NULL,1,520,'2'),(198,42,13,2,'07:25:00',NULL,1,520,'2'),(199,43,19,2,'12:55:00',NULL,1,520,'2'),(200,44,1,2,'22:50:00',NULL,1,520,'2'),(201,45,5,2,'20:20:00',NULL,1,520,'2'),(202,46,22,2,'12:20:00',NULL,1,520,'2'),(203,47,13,2,'21:30:00',NULL,1,520,'2'),(204,49,32,2,'09:00:00',NULL,1,520,'2'),(205,50,6,2,'06:40:00',NULL,1,520,'2'),(233,51,19,1,NULL,'18:30:00',1,0,'2'),(234,51,36,2,'08:45:00',NULL,2,740,'4'),(235,52,15,1,NULL,'18:30:00',1,0,'2'),(236,52,18,2,'08:45:00',NULL,2,740,'4');
/*!40000 ALTER TABLE `train_routes` ENABLE KEYS */;
DROP TABLE IF EXISTS `trains`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `trains` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `train_number` varchar(10) NOT NULL,
  `train_name` varchar(100) NOT NULL,
  `category` enum('Rajdhani','Vande Bharat','Superfast','Express','Tejas') DEFAULT 'Superfast',
  `image_path` varchar(255) DEFAULT NULL,
  `source_station_id` int(11) NOT NULL,
  `dest_station_id` int(11) NOT NULL,
  `departure_time` time NOT NULL,
  `arrival_time` time NOT NULL,
  `total_seats_sleeper` int(11) DEFAULT 120,
  `total_seats_3ac` int(11) DEFAULT 64,
  `total_seats_2ac` int(11) DEFAULT 48,
  `total_seats_1ac` int(11) DEFAULT 24,
  `fare_sleeper` decimal(10,2) NOT NULL DEFAULT 350.00,
  `fare_3ac` decimal(10,2) NOT NULL DEFAULT 950.00,
  `fare_2ac` decimal(10,2) NOT NULL DEFAULT 1450.00,
  `fare_1ac` decimal(10,2) NOT NULL DEFAULT 2250.00,
  `status` enum('active','cancelled','delayed') DEFAULT 'active',
  PRIMARY KEY (`id`),
  UNIQUE KEY `train_number` (`train_number`),
  KEY `source_station_id` (`source_station_id`),
  KEY `dest_station_id` (`dest_station_id`),
  CONSTRAINT `trains_ibfk_1` FOREIGN KEY (`source_station_id`) REFERENCES `stations` (`id`),
  CONSTRAINT `trains_ibfk_2` FOREIGN KEY (`dest_station_id`) REFERENCES `stations` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=53 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `trains` DISABLE KEYS */;
INSERT INTO `trains` VALUES (1,'12301','Howrah Rajdhani Express','Rajdhani',NULL,1,5,'16:55:00','09:55:00',0,179,80,36,0.00,1950.00,2750.00,4200.00,'active'),(2,'12556','Gorakhdham Superfast Express','Superfast',NULL,1,11,'21:25:00','09:45:00',249,120,60,24,425.00,1120.00,1610.00,2680.00,'active'),(3,'12952','Mumbai Rajdhani Express','Rajdhani',NULL,1,6,'16:55:00','08:35:00',0,210,96,40,0.00,2150.00,3100.00,4850.00,'active'),(4,'22436','Vande Bharat Express','Vande Bharat',NULL,1,4,'06:00:00','14:00:00',0,349,99,52,0.00,1450.00,2100.00,3350.00,'active'),(5,'12424','Dibrugarh Rajdhani Express','Rajdhani',NULL,1,12,'16:20:00','04:15:00',100,160,70,30,480.00,1380.00,1980.00,3200.00,'active'),(6,'12626','Kerala Superfast Express','Superfast',NULL,1,10,'20:10:00','04:30:00',300,140,64,24,595.00,1590.00,2290.00,3850.00,'active'),(7,'12302','New Delhi Rajdhani Express','Rajdhani',NULL,5,1,'16:50:00','10:05:00',0,180,80,36,0.00,1950.00,2750.00,4200.00,'active'),(8,'12555','Gorakhdham Return Superfast','Superfast',NULL,11,1,'16:35:00','05:25:00',250,120,60,24,425.00,1120.00,1610.00,2680.00,'active'),(9,'12951','Mumbai Central - New Delhi Rajdhani','Rajdhani',NULL,6,1,'17:00:00','08:32:00',0,210,96,40,0.00,2150.00,3100.00,4850.00,'active'),(10,'12953','August Kranti Tejas Rajdhani','Tejas',NULL,6,1,'17:10:00','09:43:00',0,180,84,32,0.00,2240.00,3210.00,4950.00,'active'),(11,'12954','August Kranti Tejas Return','Tejas',NULL,1,6,'17:15:00','10:05:00',0,180,84,32,0.00,2240.00,3210.00,4950.00,'active'),(12,'22435','New Delhi Vande Bharat Express','Vande Bharat',NULL,4,1,'15:00:00','23:00:00',0,350,100,52,0.00,1450.00,2100.00,3350.00,'active'),(13,'12423','Patna - New Delhi Rajdhani','Rajdhani',NULL,12,1,'21:45:00','10:30:00',100,160,70,30,480.00,1380.00,1980.00,3200.00,'active'),(14,'12625','Chennai - New Delhi Express','Express',NULL,10,1,'19:30:00','05:10:00',300,140,64,24,595.00,1590.00,2290.00,3850.00,'active'),(15,'12452','Shram Shakti Superfast','Superfast',NULL,1,2,'23:55:00','06:20:00',220,110,50,20,310.00,820.00,1180.00,1980.00,'active'),(16,'12451','Kanpur - New Delhi Shram Shakti','Superfast',NULL,2,1,'23:55:00','06:00:00',220,110,50,20,310.00,820.00,1180.00,1980.00,'active'),(17,'12418','Prayagraj Superfast Express','Superfast',NULL,1,3,'22:10:00','07:00:00',240,120,60,24,385.00,1020.00,1480.00,2450.00,'active'),(18,'12417','Prayagraj - New Delhi Express','Express',NULL,3,1,'22:10:00','07:00:00',240,120,60,24,385.00,1020.00,1480.00,2450.00,'active'),(19,'20901','Mumbai - Ahmedabad Vande Bharat','Vande Bharat',NULL,6,8,'06:00:00','11:25:00',0,320,90,40,0.00,1220.00,1780.00,2650.00,'active'),(20,'20902','Ahmedabad - Mumbai Vande Bharat','Vande Bharat',NULL,8,6,'14:05:00','19:30:00',0,320,90,40,0.00,1220.00,1780.00,2650.00,'active'),(21,'12123','Mumbai - Pune Deccan Queen','Superfast',NULL,6,7,'17:10:00','20:25:00',180,120,48,0,145.00,480.00,790.00,0.00,'active'),(22,'12124','Pune - Mumbai Deccan Queen','Superfast',NULL,7,6,'07:15:00','10:25:00',180,120,48,0,145.00,480.00,790.00,0.00,'active'),(23,'20607','Chennai - Bengaluru Vande Bharat','Vande Bharat',NULL,10,9,'05:50:00','10:20:00',0,300,80,36,0.00,995.00,1490.00,2150.00,'active'),(24,'20608','Bengaluru - Chennai Vande Bharat','Vande Bharat',NULL,9,10,'13:00:00','17:25:00',0,300,80,36,0.00,995.00,1490.00,2150.00,'active'),(25,'12628','Karnataka Superfast Express','Superfast',NULL,1,9,'20:20:00','12:00:00',260,140,64,24,790.00,2050.00,2950.00,4850.00,'active'),(26,'12627','Bengaluru - New Delhi Karnataka','Superfast',NULL,9,1,'19:20:00','09:00:00',260,140,64,24,790.00,2050.00,2950.00,4850.00,'active'),(27,'12002','Bhopal Shatabdi Express','Vande Bharat',NULL,1,31,'06:00:00','14:25:00',0,320,90,40,0.00,1290.00,1850.00,2750.00,'active'),(28,'12001','New Delhi - Bhopal Shatabdi','Vande Bharat',NULL,31,1,'15:15:00','23:50:00',0,319,90,40,0.00,1290.00,1850.00,2750.00,'active'),(29,'12955','Jaipur - Mumbai Superfast','Superfast',NULL,27,15,'19:05:00','12:00:00',260,140,64,20,520.00,1420.00,2050.00,3450.00,'active'),(30,'12956','Jaipur - Mumbai Return SF','Superfast',NULL,15,27,'14:00:00','06:55:00',260,140,64,20,520.00,1420.00,2050.00,3450.00,'active'),(31,'12425','Jammu Tawi Rajdhani Express','Rajdhani',NULL,1,17,'20:40:00','05:00:00',0,200,84,36,0.00,1650.00,2380.00,3750.00,'active'),(32,'12426','New Delhi - Jammu Rajdhani','Rajdhani',NULL,17,1,'21:25:00','05:55:00',0,200,84,36,0.00,1650.00,2380.00,3750.00,'active'),(33,'12030','Amritsar Swarna Shatabdi','Vande Bharat',NULL,1,18,'07:20:00','13:30:00',0,300,80,36,0.00,980.00,1450.00,2150.00,'active'),(34,'12029','New Delhi - Amritsar Shatabdi','Vande Bharat',NULL,18,1,'16:50:00','23:00:00',0,300,80,36,0.00,980.00,1450.00,2150.00,'active'),(35,'12809','Howrah - Mumbai CSMT Mail','Express',NULL,27,5,'21:10:00','05:50:00',320,160,72,24,710.00,1890.00,2720.00,4450.00,'active'),(36,'12810','Mumbai CSMT - Howrah Mail','Express',NULL,5,27,'19:50:00','04:25:00',320,160,72,24,710.00,1890.00,2720.00,4450.00,'active'),(37,'12724','Telangana Superfast Express','Superfast',NULL,1,33,'16:00:00','17:00:00',280,140,64,24,650.00,1740.00,2490.00,4150.00,'active'),(38,'12723','Hyderabad - New Delhi Telangana','Superfast',NULL,33,1,'06:25:00','08:00:00',280,140,64,24,650.00,1740.00,2490.00,4150.00,'active'),(39,'12801','Purushottam Superfast Express','Superfast',NULL,25,1,'21:55:00','04:00:00',300,150,64,24,680.00,1820.00,2610.00,4350.00,'active'),(40,'12802','New Delhi - Puri Purushottam','Superfast',NULL,1,25,'22:40:00','05:25:00',300,150,64,24,680.00,1820.00,2610.00,4350.00,'active'),(41,'12429','Lucknow - New Delhi AC SF','Superfast',NULL,13,1,'23:30:00','07:25:00',0,180,80,28,0.00,1180.00,1690.00,2850.00,'active'),(42,'12430','New Delhi - Lucknow AC SF','Superfast',NULL,1,13,'23:25:00','07:25:00',0,180,80,28,0.00,1180.00,1690.00,2850.00,'active'),(43,'12017','Dehradun Shatabdi Express','Vande Bharat',NULL,1,19,'06:45:00','12:55:00',0,280,70,30,0.00,890.00,1320.00,1990.00,'active'),(44,'12018','New Delhi - Dehradun Shatabdi','Vande Bharat',NULL,19,1,'16:55:00','22:50:00',0,280,70,30,0.00,890.00,1320.00,1990.00,'active'),(45,'20825','Ranchi - Howrah Vande Bharat','Vande Bharat',NULL,22,5,'13:15:00','20:20:00',0,300,80,32,0.00,1080.00,1590.00,2350.00,'active'),(46,'20826','Howrah - Ranchi Vande Bharat','Vande Bharat',NULL,5,22,'05:15:00','12:20:00',0,300,80,32,0.00,1080.00,1590.00,2350.00,'active'),(47,'12420','Gomti Express (NDLS-LKO)','Express',NULL,1,13,'12:20:00','21:30:00',220,100,40,0,310.00,840.00,1210.00,0.00,'active'),(48,'15910','Avadh Assam Express','Express',NULL,1,24,'07:22:00','18:00:00',340,140,56,18,760.00,1980.00,2890.00,4650.00,'active'),(49,'12961','Avantika Express (MMCT-INDB)','Superfast',NULL,6,32,'20:55:00','09:00:00',240,120,52,20,445.00,1190.00,1710.00,2890.00,'active'),(50,'12962','Avantika Express (INDB-MMCT)','Superfast',NULL,32,6,'17:40:00','06:40:00',240,120,52,20,445.00,1190.00,1710.00,2890.00,'active'),(51,'24964','Dehradun - Thiruvananthapuram Superfast Special','Superfast',NULL,19,36,'18:30:00','08:45:00',220,120,60,24,480.00,1290.00,1850.00,2950.00,'active'),(52,'25222','Jaipur - Amritsar Superfast Special','Superfast',NULL,15,18,'18:30:00','08:45:00',219,120,60,24,480.00,1290.00,1850.00,2950.00,'active');
/*!40000 ALTER TABLE `trains` ENABLE KEYS */;
DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(15) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES (1,'Ankit Sharma','user@railease.test','9876543210','$2y$10$Uyg41iGiLMPpz3YO7EErwetS9dDlqKQ0wP2Ho2NC2r5.Jz/gU1wHO','2026-11-27 11:44:57');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

