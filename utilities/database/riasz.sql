/*M!999999\- enable the sandbox mode */
-- MariaDB dump 10.19  Distrib 10.11.19-MariaDB, for Win64 (AMD64)
--
-- Host: localhost    Database: riasz
-- ------------------------------------------------------
-- Server version	10.11.19-MariaDB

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
-- Current Database: `riasz`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `riasz` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `riasz`;

--
-- Table structure for table `accomplishmentlogs`
--

DROP TABLE IF EXISTS `accomplishmentlogs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `accomplishmentlogs` (
  `acclog_id` int(11) NOT NULL AUTO_INCREMENT,
  `accomplishment_id` int(11) DEFAULT NULL,
  `acclog_text` text DEFAULT NULL,
  PRIMARY KEY (`acclog_id`),
  KEY `accomplishment_id` (`accomplishment_id`),
  CONSTRAINT `accomplishmentlogs_ibfk_1` FOREIGN KEY (`accomplishment_id`) REFERENCES `accomplishmentreports` (`accreport_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accomplishmentlogs`
--

LOCK TABLES `accomplishmentlogs` WRITE;
/*!40000 ALTER TABLE `accomplishmentlogs` DISABLE KEYS */;
/*!40000 ALTER TABLE `accomplishmentlogs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `accomplishmentreports`
--

DROP TABLE IF EXISTS `accomplishmentreports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `accomplishmentreports` (
  `accreport_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `accrep_month` varchar(20) DEFAULT NULL,
  `accrep_position` varchar(100) DEFAULT NULL,
  `accrep_filename` varchar(255) DEFAULT NULL,
  `accrep_file_path` varchar(255) DEFAULT NULL,
  `accrep_date_uploaded` datetime DEFAULT NULL,
  PRIMARY KEY (`accreport_id`),
  KEY `internship_id` (`internship_id`),
  CONSTRAINT `accomplishmentreports_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accomplishmentreports`
--

LOCK TABLES `accomplishmentreports` WRITE;
/*!40000 ALTER TABLE `accomplishmentreports` DISABLE KEYS */;
/*!40000 ALTER TABLE `accomplishmentreports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assessmentcontents`
--

DROP TABLE IF EXISTS `assessmentcontents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessmentcontents` (
  `assessment_content_id` int(11) NOT NULL AUTO_INCREMENT,
  `assessment_id` int(11) DEFAULT NULL,
  `ass_content_question` text DEFAULT NULL,
  `ass_content_help_text` text DEFAULT NULL,
  `ass_content_response_type` varchar(20) NOT NULL DEFAULT 'yes_no',
  `ass_content_weight` decimal(5,2) DEFAULT NULL,
  `ass_content_order` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`assessment_content_id`),
  KEY `assessment_id` (`assessment_id`),
  CONSTRAINT `assessmentcontents_ibfk_1` FOREIGN KEY (`assessment_id`) REFERENCES `assessments` (`assessment_id`)
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assessmentcontents`
--

LOCK TABLES `assessmentcontents` WRITE;
/*!40000 ALTER TABLE `assessmentcontents` DISABLE KEYS */;
INSERT INTO `assessmentcontents` VALUES
(6,5,'asdas','dasdasd','rating',12.00,0),
(7,5,'1231','23123','rating',11.00,1);
/*!40000 ALTER TABLE `assessmentcontents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assessmentfeedback`
--

DROP TABLE IF EXISTS `assessmentfeedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessmentfeedback` (
  `afeedback_content_id` int(11) NOT NULL AUTO_INCREMENT,
  `afeedback_question` text DEFAULT NULL,
  PRIMARY KEY (`afeedback_content_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assessmentfeedback`
--

LOCK TABLES `assessmentfeedback` WRITE;
/*!40000 ALTER TABLE `assessmentfeedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `assessmentfeedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assessmentgrades`
--

DROP TABLE IF EXISTS `assessmentgrades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessmentgrades` (
  `assessment_grade_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `assessment_content_id` int(11) DEFAULT NULL,
  `assessment_grade` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`assessment_grade_id`),
  KEY `internship_id` (`internship_id`),
  KEY `assessment_content_id` (`assessment_content_id`),
  CONSTRAINT `assessmentgrades_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`),
  CONSTRAINT `assessmentgrades_ibfk_2` FOREIGN KEY (`assessment_content_id`) REFERENCES `assessmentcontents` (`assessment_content_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assessmentgrades`
--

LOCK TABLES `assessmentgrades` WRITE;
/*!40000 ALTER TABLE `assessmentgrades` DISABLE KEYS */;
/*!40000 ALTER TABLE `assessmentgrades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `assessments`
--

DROP TABLE IF EXISTS `assessments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `assessments` (
  `assessment_id` int(11) NOT NULL AUTO_INCREMENT,
  `io_id` int(11) DEFAULT NULL,
  `ass_version_number` int(11) DEFAULT NULL,
  `ass_version_comments` text DEFAULT NULL,
  `ass_date_created` datetime DEFAULT NULL,
  `ass_is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`assessment_id`),
  KEY `io_id` (`io_id`),
  CONSTRAINT `assessments_ibfk_1` FOREIGN KEY (`io_id`) REFERENCES `internshipofficers` (`io_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `assessments`
--

LOCK TABLES `assessments` WRITE;
/*!40000 ALTER TABLE `assessments` DISABLE KEYS */;
INSERT INTO `assessments` VALUES
(5,7,2,'Draft','2026-11-27 19:49:17',1);
/*!40000 ALTER TABLE `assessments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendancelogs`
--

DROP TABLE IF EXISTS `attendancelogs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendancelogs` (
  `attlog_id` int(11) NOT NULL AUTO_INCREMENT,
  `attrep_id` int(11) DEFAULT NULL,
  `attlog_date` date DEFAULT NULL,
  `attlog_time_in` time DEFAULT NULL,
  `attlog_time_out` time DEFAULT NULL,
  PRIMARY KEY (`attlog_id`),
  KEY `attrep_id` (`attrep_id`),
  CONSTRAINT `attendancelogs_ibfk_1` FOREIGN KEY (`attrep_id`) REFERENCES `attendancereports` (`attrep_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendancelogs`
--

LOCK TABLES `attendancelogs` WRITE;
/*!40000 ALTER TABLE `attendancelogs` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendancelogs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `attendancereports`
--

DROP TABLE IF EXISTS `attendancereports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `attendancereports` (
  `attrep_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `attrep_month` varchar(20) DEFAULT NULL,
  `attrep_position` varchar(100) DEFAULT NULL,
  `attrep_filename` varchar(255) DEFAULT NULL,
  `attrep_file_path` varchar(255) DEFAULT NULL,
  `attrep_date_uploaded` datetime DEFAULT NULL,
  PRIMARY KEY (`attrep_id`),
  KEY `internship_id` (`internship_id`),
  CONSTRAINT `attendancereports_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `attendancereports`
--

LOCK TABLES `attendancereports` WRITE;
/*!40000 ALTER TABLE `attendancereports` DISABLE KEYS */;
/*!40000 ALTER TABLE `attendancereports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `companies`
--

DROP TABLE IF EXISTS `companies`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `companies` (
  `company_id` int(11) NOT NULL AUTO_INCREMENT,
  `company_date_added` timestamp NULL DEFAULT current_timestamp(),
  `company_name` varchar(255) DEFAULT NULL,
  `company_email` varchar(255) DEFAULT NULL,
  `company_website` varchar(255) DEFAULT NULL,
  `company_address` text DEFAULT NULL,
  `company_business_hours` varchar(255) DEFAULT NULL,
  `company_logo_path` varchar(255) DEFAULT NULL,
  `intern_allowance` decimal(15,2) DEFAULT NULL,
  `partnership_status` varchar(50) DEFAULT NULL,
  `max_internslots` int(11) DEFAULT NULL,
  `revenue_growth` decimal(15,2) DEFAULT NULL,
  `profit_margins` decimal(15,2) DEFAULT NULL,
  `roi` decimal(15,2) DEFAULT NULL,
  `roa` decimal(15,2) DEFAULT NULL,
  PRIMARY KEY (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `companies`
--

LOCK TABLES `companies` WRITE;
/*!40000 ALTER TABLE `companies` DISABLE KEYS */;
INSERT INTO `companies` VALUES
(2,'2026-05-22 09:55:47','Company ZXC','zxc@company.com',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(3,'2026-05-22 10:14:56','ABC Management','abc@defg.com',NULL,NULL,NULL,NULL,NULL,'a',NULL,NULL,NULL,NULL,NULL),
(4,'2026-05-22 10:16:25','Corp Oration','test@gmaile.kom','','',NULL,NULL,NULL,'',NULL,NULL,NULL,NULL,NULL),
(5,'2026-11-30 08:00:17','Fantech',NULL,NULL,'Europa Saturn Moon 2','Mon: 9:00 AM-5:00 PM; Tue: 9:00 AM-5:00 PM','uploads/companylogos/5d4b0af920bfafd152d6dba394cf3012.webp',NULL,'Active Partner',NULL,NULL,NULL,NULL,NULL),
(6,'2026-11-30 08:52:57','Google',NULL,NULL,'California Street Chrys 3 Build 2','Schedule unknown','uploads/companylogos/a434e10abd2b459d0a01ce686036a3f2.png',NULL,'Active Partner',NULL,NULL,NULL,NULL,NULL),
(7,'2026-11-30 08:59:37','Optum',NULL,NULL,'Taguig BGC Street 6','Mon: 9:00 AM-5:00 PM; Tue: 9:00 AM-5:00 PM; Wed: 9:00 AM-5:00 PM; Thu: 9:00 AM-5:00 PM; Fri: 9:00 AM-5:00 PM; Sat: 9:00 AM-5:00 PM','uploads/companylogos/6b01a9a1fd2df9f6265cb80c8c2dcf2a.png',NULL,'Active Partner',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `companies` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courseoutcomes`
--

DROP TABLE IF EXISTS `courseoutcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `courseoutcomes` (
  `co_id` int(11) NOT NULL AUTO_INCREMENT,
  `io_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `co_version_number` int(11) DEFAULT NULL,
  `co_version_comments` text DEFAULT NULL,
  `co_date_created` datetime DEFAULT NULL,
  `co_is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`co_id`),
  KEY `io_id` (`io_id`),
  KEY `idx_courseoutcomes_program_id` (`program_id`),
  CONSTRAINT `courseoutcomes_ibfk_1` FOREIGN KEY (`io_id`) REFERENCES `internshipofficers` (`io_id`)
) ENGINE=InnoDB AUTO_INCREMENT=32 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courseoutcomes`
--

LOCK TABLES `courseoutcomes` WRITE;
/*!40000 ALTER TABLE `courseoutcomes` DISABLE KEYS */;
INSERT INTO `courseoutcomes` VALUES
(6,7,NULL,2,'Draft','2026-11-27 17:59:04',0),
(11,7,10,1,'Draft','2026-11-27 19:41:33',1),
(12,7,11,1,'Draft','2026-11-27 19:41:42',1),
(13,7,12,1,'Draft','2026-11-27 20:03:33',1),
(14,7,8,1,'Draft','2026-11-27 20:55:34',1),
(15,7,6,1,'Draft','2026-11-27 20:55:39',1),
(19,7,10,2,'Draft','2026-11-27 22:21:35',1),
(20,7,10,3,'Draft','2026-11-27 22:40:29',1),
(21,7,10,4,'Draft','2026-11-27 22:45:10',1),
(22,7,6,2,'Draft','2026-11-27 22:46:21',1),
(23,7,11,2,'Draft','2026-11-27 22:46:32',1),
(24,7,13,1,'Draft','2026-11-27 22:46:36',1),
(25,7,14,1,'Draft','2026-11-27 22:46:41',1),
(26,7,10,5,'Draft','2026-11-27 22:47:22',1),
(27,7,17,1,'Draft','2026-11-27 22:47:30',1),
(28,7,10,6,'Draft','2026-11-27 22:53:20',1),
(29,7,6,3,'Draft','2026-12-01 16:08:01',1),
(30,7,6,4,'Draft','2026-12-01 16:32:50',1),
(31,7,10,7,'Draft','2026-12-01 18:38:52',0);
/*!40000 ALTER TABLE `courseoutcomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courseoutcomesassessments`
--

DROP TABLE IF EXISTS `courseoutcomesassessments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `courseoutcomesassessments` (
  `coassessment_id` int(11) NOT NULL AUTO_INCREMENT,
  `co_content_id` int(11) DEFAULT NULL,
  `assessment_content_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`coassessment_id`),
  KEY `co_content_id` (`co_content_id`),
  KEY `assessment_content_id` (`assessment_content_id`),
  CONSTRAINT `courseoutcomesassessments_ibfk_1` FOREIGN KEY (`co_content_id`) REFERENCES `courseoutcomescontents` (`co_content_id`),
  CONSTRAINT `courseoutcomesassessments_ibfk_2` FOREIGN KEY (`assessment_content_id`) REFERENCES `assessmentcontents` (`assessment_content_id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courseoutcomesassessments`
--

LOCK TABLES `courseoutcomesassessments` WRITE;
/*!40000 ALTER TABLE `courseoutcomesassessments` DISABLE KEYS */;
/*!40000 ALTER TABLE `courseoutcomesassessments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courseoutcomescontents`
--

DROP TABLE IF EXISTS `courseoutcomescontents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `courseoutcomescontents` (
  `co_content_id` int(11) NOT NULL AUTO_INCREMENT,
  `co_id` int(11) DEFAULT NULL,
  `co_content_text` text DEFAULT NULL,
  PRIMARY KEY (`co_content_id`),
  KEY `co_id` (`co_id`),
  CONSTRAINT `courseoutcomescontents_ibfk_1` FOREIGN KEY (`co_id`) REFERENCES `courseoutcomes` (`co_id`)
) ENGINE=InnoDB AUTO_INCREMENT=76 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courseoutcomescontents`
--

LOCK TABLES `courseoutcomescontents` WRITE;
/*!40000 ALTER TABLE `courseoutcomescontents` DISABLE KEYS */;
INSERT INTO `courseoutcomescontents` VALUES
(8,6,'i dont know'),
(9,6,'sadasdsd'),
(10,6,'sadasdsa'),
(17,11,'i dont know'),
(18,11,'sadasdsd'),
(19,11,'sadasdsa'),
(20,12,'i dont know'),
(21,12,'sadasdsd'),
(22,12,'sadasdsa'),
(23,11,'dsfdsf'),
(24,13,'i dont know'),
(25,13,'sadasdsd'),
(26,13,'sadasdsa'),
(27,14,'i dont know'),
(28,14,'sadasdsd'),
(29,14,'sadasdsa'),
(30,15,'i dont know'),
(31,15,'sadasdsd'),
(32,15,'sadasdsa'),
(36,20,'i dont know'),
(37,20,'sadasdsd'),
(38,20,'sadasdsa'),
(39,20,'dsfdsf'),
(40,21,'i dont know'),
(41,21,'sadasdsd'),
(42,21,'sadasdsa'),
(43,21,'dsfdsf'),
(44,21,'u'),
(45,22,'This is for ComEng to eat hotdogs'),
(46,22,'This is for ComEng to eat diddybuns'),
(47,22,'This is for ComEng to eat EpsteinYams'),
(48,23,'i dont know'),
(49,23,'sadasdsd'),
(50,23,'sadasdsa'),
(51,26,'i dont know'),
(52,26,'sadasdsd'),
(53,26,'sadasdsa'),
(54,26,'dsfdsf'),
(55,26,'u'),
(56,27,'ml1'),
(57,28,'i dont know'),
(58,28,'sadasdsd'),
(59,28,'sadasdsa'),
(60,28,'dsfdsf'),
(61,28,'u'),
(62,29,'This is for ComEng to eat hotdogs'),
(63,29,'This is for ComEng to eat diddybuns'),
(64,29,'This is for ComEng to eat EpsteinYams'),
(65,30,'This is for ComEng to eat hotdogs'),
(66,30,'This is for ComEng to eat diddybuns'),
(67,30,'This is for ComEng to eat EpsteinYams'),
(73,31,'Architects should be hot'),
(74,31,'Architects are expected to have 4 lamborginis'),
(75,31,'God is an Architect on his own right');
/*!40000 ALTER TABLE `courseoutcomescontents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `courseoutcomesstudentoutcomes`
--

DROP TABLE IF EXISTS `courseoutcomesstudentoutcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `courseoutcomesstudentoutcomes` (
  `coso_id` int(11) NOT NULL AUTO_INCREMENT,
  `so_content_id` int(11) DEFAULT NULL,
  `co_content_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`coso_id`),
  KEY `so_content_id` (`so_content_id`),
  KEY `co_content_id` (`co_content_id`),
  CONSTRAINT `courseoutcomesstudentoutcomes_ibfk_1` FOREIGN KEY (`so_content_id`) REFERENCES `studentoutcomescontents` (`so_content_id`),
  CONSTRAINT `courseoutcomesstudentoutcomes_ibfk_2` FOREIGN KEY (`co_content_id`) REFERENCES `courseoutcomescontents` (`co_content_id`)
) ENGINE=InnoDB AUTO_INCREMENT=117 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `courseoutcomesstudentoutcomes`
--

LOCK TABLES `courseoutcomesstudentoutcomes` WRITE;
/*!40000 ALTER TABLE `courseoutcomesstudentoutcomes` DISABLE KEYS */;
INSERT INTO `courseoutcomesstudentoutcomes` VALUES
(6,2,30),
(7,3,30),
(8,4,30),
(9,5,30),
(10,9,30),
(11,2,31),
(12,5,31),
(13,2,32),
(14,7,32),
(78,45,45),
(79,46,45),
(80,46,46),
(81,47,46),
(82,45,47),
(83,48,47),
(94,53,62),
(95,54,63),
(96,55,64),
(97,56,64),
(98,53,65),
(99,54,66),
(100,55,67),
(101,56,67),
(102,54,65),
(103,53,66),
(104,53,67),
(105,54,67),
(106,55,65),
(107,56,65),
(108,55,66),
(109,56,66),
(110,57,65),
(111,58,66),
(112,59,66),
(113,60,67),
(114,64,73),
(115,65,74),
(116,66,75);
/*!40000 ALTER TABLE `courseoutcomesstudentoutcomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departments`
--

DROP TABLE IF EXISTS `departments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `departments` (
  `department_id` int(11) NOT NULL AUTO_INCREMENT,
  `department_name` varchar(100) DEFAULT NULL,
  `company_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`department_id`),
  KEY `company_id` (`company_id`),
  CONSTRAINT `departments_ibfk_1` FOREIGN KEY (`company_id`) REFERENCES `companies` (`company_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departments`
--

LOCK TABLES `departments` WRITE;
/*!40000 ALTER TABLE `departments` DISABLE KEYS */;
INSERT INTO `departments` VALUES
(1,'HRA',3),
(3,'IT',3),
(4,'IT',4),
(5,'Games',5),
(6,'Network',6),
(7,'Customer Service',7),
(8,'Cleaning Services',7);
/*!40000 ALTER TABLE `departments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `eventrecipients`
--

DROP TABLE IF EXISTS `eventrecipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `eventrecipients` (
  `event_recipient_id` int(11) NOT NULL AUTO_INCREMENT,
  `event_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`event_recipient_id`),
  KEY `event_id` (`event_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `eventrecipients_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `events` (`event_id`),
  CONSTRAINT `eventrecipients_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `eventrecipients`
--

LOCK TABLES `eventrecipients` WRITE;
/*!40000 ALTER TABLE `eventrecipients` DISABLE KEYS */;
INSERT INTO `eventrecipients` VALUES
(1,2,135),
(2,2,136),
(3,2,145),
(4,2,163);
/*!40000 ALTER TABLE `eventrecipients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `events`
--

DROP TABLE IF EXISTS `events`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `events` (
  `event_id` int(11) NOT NULL AUTO_INCREMENT,
  `io_id` int(11) DEFAULT NULL,
  `event_date_created` timestamp NULL DEFAULT current_timestamp(),
  `event_date` date DEFAULT NULL,
  `event_year` int(11) DEFAULT NULL,
  `event_intern_year` int(11) DEFAULT NULL,
  `event_title` varchar(255) DEFAULT NULL,
  `event_description` text DEFAULT NULL,
  PRIMARY KEY (`event_id`),
  KEY `io_id` (`io_id`),
  CONSTRAINT `events_ibfk_1` FOREIGN KEY (`io_id`) REFERENCES `internshipofficers` (`io_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `events`
--

LOCK TABLES `events` WRITE;
/*!40000 ALTER TABLE `events` DISABLE KEYS */;
INSERT INTO `events` VALUES
(2,7,'2026-11-27 09:00:21','2026-11-27',2026,NULL,'Do Student Intern Page','');
/*!40000 ALTER TABLE `events` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `executivedirectors`
--

DROP TABLE IF EXISTS `executivedirectors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `executivedirectors` (
  `exd_id` int(11) NOT NULL AUTO_INCREMENT,
  `schooluser_id` int(11) DEFAULT NULL,
  `school_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`exd_id`),
  KEY `school_id` (`school_id`),
  KEY `executivedirectors_ibfk_1` (`schooluser_id`),
  CONSTRAINT `executivedirectors_ibfk_1` FOREIGN KEY (`schooluser_id`) REFERENCES `schoolusers` (`schooluser_id`) ON DELETE CASCADE,
  CONSTRAINT `executivedirectors_ibfk_2` FOREIGN KEY (`school_id`) REFERENCES `schools` (`school_id`)
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `executivedirectors`
--

LOCK TABLES `executivedirectors` WRITE;
/*!40000 ALTER TABLE `executivedirectors` DISABLE KEYS */;
INSERT INTO `executivedirectors` VALUES
(9,109,14),
(11,111,15),
(12,113,3),
(13,116,13),
(14,120,19);
/*!40000 ALTER TABLE `executivedirectors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `feedback`
--

DROP TABLE IF EXISTS `feedback`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `feedback` (
  `feedback_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `afeedback_content_id` int(11) DEFAULT NULL,
  `feedback_answer` text DEFAULT NULL,
  `feedback_yesno` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`feedback_id`),
  KEY `fk_fb_intern` (`internship_id`),
  KEY `fk_fb_af_content` (`afeedback_content_id`),
  CONSTRAINT `fk_fb_af_content` FOREIGN KEY (`afeedback_content_id`) REFERENCES `assessmentfeedback` (`afeedback_content_id`),
  CONSTRAINT `fk_fb_intern` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `feedback`
--

LOCK TABLES `feedback` WRITE;
/*!40000 ALTER TABLE `feedback` DISABLE KEYS */;
/*!40000 ALTER TABLE `feedback` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finalnarratives`
--

DROP TABLE IF EXISTS `finalnarratives`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `finalnarratives` (
  `finalnarrative_id` int(11) NOT NULL AUTO_INCREMENT,
  `finalreport_id` int(11) DEFAULT NULL,
  `fp_id` int(11) DEFAULT NULL,
  `finalnarrative_answer` text DEFAULT NULL,
  PRIMARY KEY (`finalnarrative_id`),
  KEY `fk_fn_report` (`finalreport_id`),
  KEY `fk_fn_content` (`fp_id`),
  CONSTRAINT `fk_fn_content` FOREIGN KEY (`fp_id`) REFERENCES `finalpapercontents` (`fp_id`),
  CONSTRAINT `fk_fn_report` FOREIGN KEY (`finalreport_id`) REFERENCES `finalreports` (`finalreport_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finalnarratives`
--

LOCK TABLES `finalnarratives` WRITE;
/*!40000 ALTER TABLE `finalnarratives` DISABLE KEYS */;
/*!40000 ALTER TABLE `finalnarratives` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finalpapercontents`
--

DROP TABLE IF EXISTS `finalpapercontents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `finalpapercontents` (
  `fp_id` int(11) NOT NULL AUTO_INCREMENT,
  `fp_content_question` text DEFAULT NULL,
  PRIMARY KEY (`fp_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finalpapercontents`
--

LOCK TABLES `finalpapercontents` WRITE;
/*!40000 ALTER TABLE `finalpapercontents` DISABLE KEYS */;
/*!40000 ALTER TABLE `finalpapercontents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finalpapers`
--

DROP TABLE IF EXISTS `finalpapers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `finalpapers` (
  `fp_id` int(11) NOT NULL AUTO_INCREMENT,
  `io_id` int(11) DEFAULT NULL,
  `fp_version_number` int(11) DEFAULT NULL,
  `fp_version_comments` text DEFAULT NULL,
  `fp_date_created` datetime DEFAULT NULL,
  `fp_filename` varchar(255) DEFAULT NULL,
  `fp_file_path` varchar(255) DEFAULT NULL,
  `is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`fp_id`),
  KEY `io_id` (`io_id`),
  CONSTRAINT `finalpapers_ibfk_1` FOREIGN KEY (`io_id`) REFERENCES `internshipofficers` (`io_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finalpapers`
--

LOCK TABLES `finalpapers` WRITE;
/*!40000 ALTER TABLE `finalpapers` DISABLE KEYS */;
/*!40000 ALTER TABLE `finalpapers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `finalreports`
--

DROP TABLE IF EXISTS `finalreports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `finalreports` (
  `finalreport_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `finalreport_specialization` varchar(255) DEFAULT NULL,
  `finalreport_filename` varchar(255) DEFAULT NULL,
  `finalreport_file_path` varchar(255) DEFAULT NULL,
  `finalreport_date_uploaded` datetime DEFAULT NULL,
  PRIMARY KEY (`finalreport_id`),
  KEY `fk_fr_intern` (`internship_id`),
  CONSTRAINT `fk_fr_intern` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `finalreports`
--

LOCK TABLES `finalreports` WRITE;
/*!40000 ALTER TABLE `finalreports` DISABLE KEYS */;
/*!40000 ALTER TABLE `finalreports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `interns`
--

DROP TABLE IF EXISTS `interns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `interns` (
  `intern_id` int(11) NOT NULL AUTO_INCREMENT,
  `schooluser_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  `intern_birthdate` date DEFAULT NULL,
  `intern_gender` varchar(50) DEFAULT NULL,
  `intern_city` varchar(100) DEFAULT NULL,
  `intern_province_or_state` varchar(100) DEFAULT NULL,
  `intern_postal_code` varchar(20) DEFAULT NULL,
  `intern_country` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`intern_id`),
  KEY `schooluser_id` (`schooluser_id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `interns_ibfk_1` FOREIGN KEY (`schooluser_id`) REFERENCES `schoolusers` (`schooluser_id`) ON DELETE CASCADE,
  CONSTRAINT `interns_ibfk_2` FOREIGN KEY (`program_id`) REFERENCES `programs` (`program_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `interns`
--

LOCK TABLES `interns` WRITE;
/*!40000 ALTER TABLE `interns` DISABLE KEYS */;
INSERT INTO `interns` VALUES
(11,102,6,'2004-05-12','','Vancouver','BC','V6B 1P1','Canadac'),
(12,103,14,'2003-11-20','Female','New York','NY','10001','USA'),
(13,108,6,'2026-11-11','Female','fdsa','fdsa','fdsa','fds'),
(14,122,6,'2005-06-25','Male',NULL,NULL,NULL,NULL),
(15,131,NULL,NULL,NULL,NULL,NULL,NULL,NULL),
(16,132,6,NULL,NULL,NULL,NULL,NULL,NULL),
(17,139,10,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `interns` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internshipgrades`
--

DROP TABLE IF EXISTS `internshipgrades`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `internshipgrades` (
  `internshipgrade_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `supervisor_grade` decimal(5,2) DEFAULT NULL,
  `supervisor_date_graded` datetime DEFAULT NULL,
  `io_grade` decimal(5,2) DEFAULT NULL,
  `io_date_graded` datetime DEFAULT NULL,
  `total_grade` decimal(5,2) DEFAULT NULL,
  PRIMARY KEY (`internshipgrade_id`),
  KEY `fk_ig_intern` (`internship_id`),
  CONSTRAINT `fk_ig_intern` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internshipgrades`
--

LOCK TABLES `internshipgrades` WRITE;
/*!40000 ALTER TABLE `internshipgrades` DISABLE KEYS */;
/*!40000 ALTER TABLE `internshipgrades` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internshipmappingversions`
--

DROP TABLE IF EXISTS `internshipmappingversions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `internshipmappingversions` (
  `internship_mapping_version_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) NOT NULL,
  `so_id` int(11) NOT NULL,
  `proposal_id` int(11) DEFAULT NULL,
  `assigned_by_user_id` int(11) DEFAULT NULL,
  `assigned_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`internship_mapping_version_id`),
  UNIQUE KEY `uq_internshipmappingversions_intern_so` (`internship_id`,`so_id`),
  KEY `idx_internshipmappingversions_latest` (`internship_id`,`internship_mapping_version_id`),
  KEY `idx_internshipmappingversions_so` (`so_id`),
  KEY `internshipmappingversions_ibfk_3` (`proposal_id`),
  KEY `internshipmappingversions_ibfk_4` (`assigned_by_user_id`),
  CONSTRAINT `internshipmappingversions_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`),
  CONSTRAINT `internshipmappingversions_ibfk_2` FOREIGN KEY (`so_id`) REFERENCES `studentoutcomes` (`so_id`),
  CONSTRAINT `internshipmappingversions_ibfk_3` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`),
  CONSTRAINT `internshipmappingversions_ibfk_4` FOREIGN KEY (`assigned_by_user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internshipmappingversions`
--

LOCK TABLES `internshipmappingversions` WRITE;
/*!40000 ALTER TABLE `internshipmappingversions` DISABLE KEYS */;
INSERT INTO `internshipmappingversions` VALUES
(1,1,12,NULL,NULL,'2026-12-01 15:18:56'),
(2,2,12,NULL,NULL,'2026-12-01 15:18:56'),
(3,3,12,NULL,NULL,'2026-12-01 15:18:56'),
(7,1,15,7,174,'2026-12-01 18:34:03'),
(8,2,15,7,174,'2026-12-01 18:34:03'),
(9,3,15,7,174,'2026-12-01 18:34:03');
/*!40000 ALTER TABLE `internshipmappingversions` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internshipofficers`
--

DROP TABLE IF EXISTS `internshipofficers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `internshipofficers` (
  `io_id` int(11) NOT NULL AUTO_INCREMENT,
  PRIMARY KEY (`io_id`)
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internshipofficers`
--

LOCK TABLES `internshipofficers` WRITE;
/*!40000 ALTER TABLE `internshipofficers` DISABLE KEYS */;
INSERT INTO `internshipofficers` VALUES
(7);
/*!40000 ALTER TABLE `internshipofficers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `internships`
--

DROP TABLE IF EXISTS `internships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `internships` (
  `internship_id` int(11) NOT NULL AUTO_INCREMENT,
  `intern_id` int(11) DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `io_id` int(11) DEFAULT NULL,
  `internship_year` int(11) DEFAULT NULL,
  `internship_date_started` date DEFAULT NULL,
  `internship_date_ended` date DEFAULT NULL,
  `internship_job_role` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`internship_id`),
  KEY `intern_id` (`intern_id`),
  KEY `supervisor_id` (`supervisor_id`),
  KEY `io_id` (`io_id`),
  CONSTRAINT `internships_ibfk_1` FOREIGN KEY (`intern_id`) REFERENCES `interns` (`intern_id`),
  CONSTRAINT `internships_ibfk_2` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`),
  CONSTRAINT `internships_ibfk_3` FOREIGN KEY (`io_id`) REFERENCES `internshipofficers` (`io_id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `internships`
--

LOCK TABLES `internships` WRITE;
/*!40000 ALTER TABLE `internships` DISABLE KEYS */;
INSERT INTO `internships` VALUES
(1,16,5,7,2026,'2026-11-05',NULL,'Gamer'),
(2,14,6,7,2026,NULL,NULL,NULL),
(3,13,7,7,2026,NULL,NULL,NULL),
(4,12,8,7,2026,NULL,NULL,'Janitor');
/*!40000 ALTER TABLE `internships` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `io_dashboard_event_details`
--

DROP TABLE IF EXISTS `io_dashboard_event_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `io_dashboard_event_details` (
  `event_id` int(11) NOT NULL,
  `owner_user_id` int(11) NOT NULL,
  `event_type` varchar(20) NOT NULL DEFAULT 'event',
  `start_time` time DEFAULT NULL,
  `end_time` time DEFAULT NULL,
  `target_role` varchar(50) DEFAULT NULL,
  `target_school_id` int(11) DEFAULT NULL,
  `target_program_id` int(11) DEFAULT NULL,
  `notify_all` tinyint(1) NOT NULL DEFAULT 0,
  `notification_method` varchar(20) NOT NULL DEFAULT 'system',
  PRIMARY KEY (`event_id`),
  KEY `idx_dashboard_event_owner` (`owner_user_id`,`event_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `io_dashboard_event_details`
--

LOCK TABLES `io_dashboard_event_details` WRITE;
/*!40000 ALTER TABLE `io_dashboard_event_details` DISABLE KEYS */;
INSERT INTO `io_dashboard_event_details` VALUES
(2,170,'task','00:31:00','22:31:00','intern',NULL,NULL,1,'system');
/*!40000 ALTER TABLE `io_dashboard_event_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `io_dashboard_settings`
--

DROP TABLE IF EXISTS `io_dashboard_settings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `io_dashboard_settings` (
  `user_id` int(11) NOT NULL,
  `academic_year_start` date NOT NULL,
  `academic_year_end` date NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `io_dashboard_settings`
--

LOCK TABLES `io_dashboard_settings` WRITE;
/*!40000 ALTER TABLE `io_dashboard_settings` DISABLE KEYS */;
/*!40000 ALTER TABLE `io_dashboard_settings` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `io_user_details`
--

DROP TABLE IF EXISTS `io_user_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `io_user_details` (
  `user_id` int(11) NOT NULL,
  `role_detail` varchar(255) DEFAULT NULL,
  `company_name` varchar(255) DEFAULT NULL,
  `school_name` varchar(255) DEFAULT NULL,
  `directory_status` varchar(50) DEFAULT NULL,
  `company_status` varchar(50) DEFAULT NULL,
  `business_address` text DEFAULT NULL,
  `business_hours` varchar(255) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `io_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`user_id`),
  CONSTRAINT `io_user_details_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `io_user_details`
--

LOCK TABLES `io_user_details` WRITE;
/*!40000 ALTER TABLE `io_user_details` DISABLE KEYS */;
INSERT INTO `io_user_details` VALUES
(135,'Computer Engineering','House','Engineering','Undeployed',NULL,NULL,NULL,NULL,NULL),
(136,'Business Administration','The Monarch','Management','Active',NULL,NULL,NULL,NULL,NULL),
(145,'Computer Engineering','Google','Engineering','Waiting',NULL,NULL,NULL,NULL,NULL),
(157,NULL,NULL,'Management',NULL,NULL,NULL,NULL,NULL,NULL),
(163,'Computer Engineering','Microsoft','Engineering','Waiting',NULL,NULL,NULL,NULL,NULL),
(170,'2',NULL,NULL,NULL,NULL,NULL,NULL,NULL,7),
(171,'BSCPE',NULL,'Wizard',NULL,NULL,NULL,NULL,NULL,NULL),
(172,'Gaming','Roblox',NULL,'Active',NULL,NULL,NULL,NULL,NULL),
(173,'Computer Engineering','Fantech','Engineering','Active',NULL,NULL,NULL,NULL,NULL),
(174,'Computer Engineering',NULL,'Engineering',NULL,NULL,NULL,NULL,NULL,NULL),
(175,'Games','Fantech',NULL,NULL,'Active Partner','Europa Saturn Moon 2','Mon: 9:00 AM-5:00 PM; Tue: 9:00 AM-5:00 PM','uploads/companylogos/5d4b0af920bfafd152d6dba394cf3012.webp',NULL),
(176,'Network','Google',NULL,NULL,'Active Partner','California Street Chrys 3 Build 2','Schedule unknown','uploads/companylogos/a434e10abd2b459d0a01ce686036a3f2.png',NULL),
(177,'Customer Service','Optum',NULL,NULL,'Active Partner','Taguig BGC Street 6','Mon: 9:00 AM-5:00 PM; Tue: 9:00 AM-5:00 PM; Wed: 9:00 AM-5:00 PM; Thu: 9:00 AM-5:00 PM; Fri: 9:00 AM-5:00 PM; Sat: 9:00 AM-5:00 PM','uploads/companylogos/6b01a9a1fd2df9f6265cb80c8c2dcf2a.png',NULL),
(178,'Cleaning Services','Optum',NULL,NULL,'New Partner','Taguig BGC Street 6','Mon: 9:00 AM-5:00 PM; Tue: 9:00 AM-5:00 PM; Wed: 9:00 AM-5:00 PM; Thu: 9:00 AM-5:00 PM; Fri: 9:00 AM-5:00 PM; Sat: 9:00 AM-5:00 PM','uploads/companylogos/6b01a9a1fd2df9f6265cb80c8c2dcf2a.png',NULL),
(179,'Architecture',NULL,'Architecture',NULL,NULL,NULL,NULL,NULL,NULL),
(180,'Architecture','Test','Architecture','Active',NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `io_user_details` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mapping`
--

DROP TABLE IF EXISTS `mapping`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mapping` (
  `mapping_id` int(11) NOT NULL AUTO_INCREMENT,
  `coassessment_id` int(11) DEFAULT NULL,
  `coso_id` int(11) DEFAULT NULL,
  `map_version_number` int(11) DEFAULT NULL,
  `map_version_comments` text DEFAULT NULL,
  `map_date_created` datetime DEFAULT NULL,
  `map_is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`mapping_id`),
  KEY `coassessment_id` (`coassessment_id`),
  KEY `coso_id` (`coso_id`),
  CONSTRAINT `mapping_ibfk_1` FOREIGN KEY (`coassessment_id`) REFERENCES `courseoutcomesassessments` (`coassessment_id`),
  CONSTRAINT `mapping_ibfk_2` FOREIGN KEY (`coso_id`) REFERENCES `courseoutcomesstudentoutcomes` (`coso_id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mapping`
--

LOCK TABLES `mapping` WRITE;
/*!40000 ALTER TABLE `mapping` DISABLE KEYS */;
/*!40000 ALTER TABLE `mapping` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mappingproposalbaseitems`
--

DROP TABLE IF EXISTS `mappingproposalbaseitems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mappingproposalbaseitems` (
  `proposal_id` int(11) NOT NULL,
  `co_content_id` int(11) NOT NULL,
  `so_content_id` int(11) NOT NULL,
  PRIMARY KEY (`proposal_id`,`co_content_id`,`so_content_id`),
  KEY `idx_mappingproposalbaseitems_course` (`co_content_id`),
  KEY `idx_mappingproposalbaseitems_student` (`so_content_id`),
  CONSTRAINT `mappingproposalbaseitems_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mappingproposalbaseitems`
--

LOCK TABLES `mappingproposalbaseitems` WRITE;
/*!40000 ALTER TABLE `mappingproposalbaseitems` DISABLE KEYS */;
INSERT INTO `mappingproposalbaseitems` VALUES
(3,65,53),
(3,65,54),
(3,66,53),
(3,66,54),
(3,67,53),
(3,67,54),
(3,67,55),
(3,67,56),
(4,65,53),
(4,65,54),
(4,66,53),
(4,66,54),
(4,67,53),
(4,67,54),
(4,67,55),
(4,67,56),
(5,65,53),
(5,65,54),
(5,66,53),
(5,66,54),
(5,67,53),
(5,67,54),
(5,67,55),
(5,67,56),
(6,65,53),
(6,65,54),
(6,66,53),
(6,66,54),
(6,67,53),
(6,67,54),
(6,67,55),
(6,67,56),
(7,65,53),
(7,65,54),
(7,65,55),
(7,65,56),
(7,66,53),
(7,66,54),
(7,66,55),
(7,66,56),
(7,67,53),
(7,67,54),
(7,67,55),
(7,67,56),
(8,73,64),
(8,74,65),
(8,75,66);
/*!40000 ALTER TABLE `mappingproposalbaseitems` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mappingproposalcourseoutcomes`
--

DROP TABLE IF EXISTS `mappingproposalcourseoutcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mappingproposalcourseoutcomes` (
  `proposal_id` int(11) NOT NULL,
  `co_content_id` int(11) NOT NULL,
  `co_content_text` text NOT NULL,
  PRIMARY KEY (`proposal_id`,`co_content_id`),
  CONSTRAINT `mappingproposalcourseoutcomes_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mappingproposalcourseoutcomes`
--

LOCK TABLES `mappingproposalcourseoutcomes` WRITE;
/*!40000 ALTER TABLE `mappingproposalcourseoutcomes` DISABLE KEYS */;
INSERT INTO `mappingproposalcourseoutcomes` VALUES
(3,65,'This is for ComEng to eat hotdogs'),
(3,66,'This is for ComEng to eat diddybuns'),
(3,67,'This is for ComEng to eat EpsteinYams'),
(4,65,'This is for ComEng to eat hotdogs'),
(4,66,'This is for ComEng to eat diddybuns'),
(4,67,'This is for ComEng to eat EpsteinYams'),
(5,65,'This is for ComEng to eat hotdogs'),
(5,66,'This is for ComEng to eat diddybuns'),
(5,67,'This is for ComEng to eat EpsteinYams'),
(6,65,'This is for ComEng to eat hotdogs'),
(6,66,'This is for ComEng to eat diddybuns'),
(6,67,'This is for ComEng to eat EpsteinYams'),
(7,65,'This is for ComEng to eat hotdogs'),
(7,66,'This is for ComEng to eat diddybuns'),
(7,67,'This is for ComEng to eat EpsteinYams'),
(8,73,'Architects should be hot'),
(8,74,'Architects are expected to have 4 lamborginis'),
(8,75,'God is an Architect on his own right');
/*!40000 ALTER TABLE `mappingproposalcourseoutcomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mappingproposalitems`
--

DROP TABLE IF EXISTS `mappingproposalitems`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mappingproposalitems` (
  `proposal_id` int(11) NOT NULL,
  `co_content_id` int(11) NOT NULL,
  `so_content_id` int(11) NOT NULL,
  PRIMARY KEY (`proposal_id`,`co_content_id`,`so_content_id`),
  KEY `idx_mappingproposalitems_course` (`co_content_id`),
  KEY `idx_mappingproposalitems_student` (`so_content_id`),
  CONSTRAINT `mappingproposalitems_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mappingproposalitems`
--

LOCK TABLES `mappingproposalitems` WRITE;
/*!40000 ALTER TABLE `mappingproposalitems` DISABLE KEYS */;
INSERT INTO `mappingproposalitems` VALUES
(3,65,1),
(3,66,1),
(3,67,1),
(4,65,1),
(4,66,1),
(4,67,1),
(5,65,54),
(5,65,55),
(5,65,56),
(5,66,54),
(5,66,55),
(5,66,56),
(5,67,54),
(5,67,55),
(5,67,56),
(6,65,54),
(6,65,55),
(6,66,54),
(6,66,55),
(6,67,54),
(6,67,55),
(7,65,53),
(7,66,54),
(7,66,55),
(7,67,56),
(8,73,64),
(8,74,64),
(8,74,65),
(8,75,66);
/*!40000 ALTER TABLE `mappingproposalitems` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mappingproposals`
--

DROP TABLE IF EXISTS `mappingproposals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mappingproposals` (
  `proposal_id` int(11) NOT NULL AUTO_INCREMENT,
  `program_id` int(11) NOT NULL,
  `internship_id` int(11) DEFAULT NULL,
  `supervisor_id` int(11) DEFAULT NULL,
  `submitted_by_user_id` int(11) NOT NULL,
  `submission_role` enum('ip','io') NOT NULL DEFAULT 'ip',
  `base_so_id` int(11) NOT NULL,
  `base_co_id` int(11) NOT NULL,
  `base_snapshot_hash` char(64) NOT NULL,
  `proposal_status` enum('pending','approved','rejected','stale') NOT NULL DEFAULT 'pending',
  `proposal_note` text DEFAULT NULL,
  `reviewed_by_user_id` int(11) DEFAULT NULL,
  `reviewed_at` datetime DEFAULT NULL,
  `review_note` text DEFAULT NULL,
  `approved_so_id` int(11) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`proposal_id`),
  KEY `idx_mappingproposals_program_status` (`program_id`,`proposal_status`),
  KEY `idx_mappingproposals_supervisor` (`supervisor_id`,`created_at`),
  KEY `idx_mappingproposals_internship` (`internship_id`),
  KEY `mappingproposals_ibfk_4` (`submitted_by_user_id`),
  KEY `mappingproposals_ibfk_5` (`base_so_id`),
  KEY `mappingproposals_ibfk_6` (`base_co_id`),
  KEY `mappingproposals_ibfk_7` (`reviewed_by_user_id`),
  KEY `mappingproposals_ibfk_8` (`approved_so_id`),
  CONSTRAINT `mappingproposals_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`program_id`),
  CONSTRAINT `mappingproposals_ibfk_2` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`),
  CONSTRAINT `mappingproposals_ibfk_3` FOREIGN KEY (`supervisor_id`) REFERENCES `supervisors` (`supervisor_id`),
  CONSTRAINT `mappingproposals_ibfk_4` FOREIGN KEY (`submitted_by_user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `mappingproposals_ibfk_5` FOREIGN KEY (`base_so_id`) REFERENCES `studentoutcomes` (`so_id`),
  CONSTRAINT `mappingproposals_ibfk_6` FOREIGN KEY (`base_co_id`) REFERENCES `courseoutcomes` (`co_id`),
  CONSTRAINT `mappingproposals_ibfk_7` FOREIGN KEY (`reviewed_by_user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `mappingproposals_ibfk_8` FOREIGN KEY (`approved_so_id`) REFERENCES `studentoutcomes` (`so_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mappingproposals`
--

LOCK TABLES `mappingproposals` WRITE;
/*!40000 ALTER TABLE `mappingproposals` DISABLE KEYS */;
INSERT INTO `mappingproposals` VALUES
(3,6,NULL,NULL,170,'io',14,30,'d37001e1a1ef3547ecfd32a7ce30b6e2419658e3241403b1169afc2e7b8b99fc','rejected',NULL,174,'2026-12-01 17:22:05','Shit sucks',NULL,'2026-12-01 16:57:08'),
(4,6,NULL,NULL,170,'io',14,30,'d37001e1a1ef3547ecfd32a7ce30b6e2419658e3241403b1169afc2e7b8b99fc','rejected',NULL,174,'2026-12-01 17:28:32','dsfasf',NULL,'2026-12-01 17:23:42'),
(5,6,NULL,NULL,170,'io',14,30,'d37001e1a1ef3547ecfd32a7ce30b6e2419658e3241403b1169afc2e7b8b99fc','rejected',NULL,174,'2026-12-01 17:31:18','frick',NULL,'2026-12-01 17:28:52'),
(6,6,NULL,NULL,170,'io',14,30,'d37001e1a1ef3547ecfd32a7ce30b6e2419658e3241403b1169afc2e7b8b99fc','rejected',NULL,174,'2026-12-01 18:16:39','brother nah',NULL,'2026-12-01 17:32:06'),
(7,6,NULL,NULL,170,'io',14,30,'be17a6f6ed852dfb3046f76eac8c993bbac2965c11bc27b95288516bab790830','approved',NULL,174,'2026-12-01 18:34:03','allright go brother',15,'2026-12-01 18:30:56'),
(8,10,NULL,NULL,170,'io',17,31,'914a7a3c6dc8306e14be8eaf33f59a6e45217bba279e3cf219c2f0924afeb09b','pending',NULL,NULL,NULL,NULL,NULL,'2026-12-01 19:25:51');
/*!40000 ALTER TABLE `mappingproposals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mappingproposalstudentoutcomes`
--

DROP TABLE IF EXISTS `mappingproposalstudentoutcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mappingproposalstudentoutcomes` (
  `proposal_id` int(11) NOT NULL,
  `so_content_id` int(11) NOT NULL,
  `so_content_text` text NOT NULL,
  PRIMARY KEY (`proposal_id`,`so_content_id`),
  CONSTRAINT `mappingproposalstudentoutcomes_ibfk_1` FOREIGN KEY (`proposal_id`) REFERENCES `mappingproposals` (`proposal_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mappingproposalstudentoutcomes`
--

LOCK TABLES `mappingproposalstudentoutcomes` WRITE;
/*!40000 ALTER TABLE `mappingproposalstudentoutcomes` DISABLE KEYS */;
INSERT INTO `mappingproposalstudentoutcomes` VALUES
(3,53,'Im sick till I lick blick'),
(3,54,'2'),
(3,55,'3'),
(3,56,'4 test'),
(4,53,'Im sick till I lick blick'),
(4,54,'2'),
(4,55,'3'),
(4,56,'4 test'),
(5,53,'Im sick till I lick blick'),
(5,54,'2'),
(5,55,'3'),
(5,56,'4 test'),
(6,53,'Im sick till I lick blick'),
(6,54,'2'),
(6,55,'3'),
(6,56,'4 test'),
(7,53,'Im sick till I lick blick'),
(7,54,'2'),
(7,55,'3'),
(7,56,'4 test'),
(8,64,'Architects are barchitects'),
(8,65,'Architects are larpinecks'),
(8,66,'Architects are sussybakas');
/*!40000 ALTER TABLE `mappingproposalstudentoutcomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mappingvalidations`
--

DROP TABLE IF EXISTS `mappingvalidations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mappingvalidations` (
  `mappingvalidations_id` int(11) NOT NULL AUTO_INCREMENT,
  `so_id` int(11) DEFAULT NULL,
  `pd_id` int(11) DEFAULT NULL,
  `pd_is_validated` tinyint(1) DEFAULT NULL,
  `pd_validated_date` datetime DEFAULT NULL,
  `exd_id` int(11) DEFAULT NULL,
  `exd_is_validated` tinyint(1) DEFAULT NULL,
  `exd_validated_date` datetime DEFAULT NULL,
  PRIMARY KEY (`mappingvalidations_id`),
  KEY `so_id` (`so_id`),
  KEY `pd_id` (`pd_id`),
  KEY `exd_id` (`exd_id`),
  CONSTRAINT `mappingvalidations_ibfk_1` FOREIGN KEY (`so_id`) REFERENCES `studentoutcomes` (`so_id`),
  CONSTRAINT `mappingvalidations_ibfk_2` FOREIGN KEY (`pd_id`) REFERENCES `programdirectors` (`pd_id`),
  CONSTRAINT `mappingvalidations_ibfk_3` FOREIGN KEY (`exd_id`) REFERENCES `executivedirectors` (`exd_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mappingvalidations`
--

LOCK TABLES `mappingvalidations` WRITE;
/*!40000 ALTER TABLE `mappingvalidations` DISABLE KEYS */;
/*!40000 ALTER TABLE `mappingvalidations` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notificationrecipients`
--

DROP TABLE IF EXISTS `notificationrecipients`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notificationrecipients` (
  `notifrecip_id` int(11) NOT NULL AUTO_INCREMENT,
  `notification_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `notifrecip_is_read` tinyint(1) DEFAULT 0,
  `notifrecip_is_resolved` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`notifrecip_id`),
  KEY `notification_id` (`notification_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notificationrecipients_ibfk_1` FOREIGN KEY (`notification_id`) REFERENCES `notifications` (`notification_id`),
  CONSTRAINT `notificationrecipients_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notificationrecipients`
--

LOCK TABLES `notificationrecipients` WRITE;
/*!40000 ALTER TABLE `notificationrecipients` DISABLE KEYS */;
INSERT INTO `notificationrecipients` VALUES
(1,1,135,0,0),
(2,1,136,0,0),
(3,1,145,0,0),
(4,1,163,0,0),
(5,2,173,0,0);
/*!40000 ALTER TABLE `notificationrecipients` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notifications`
--

DROP TABLE IF EXISTS `notifications`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `notif_date_created` timestamp NULL DEFAULT current_timestamp(),
  `notif_type` varchar(50) DEFAULT NULL,
  `notif_message` text DEFAULT NULL,
  PRIMARY KEY (`notification_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notifications`
--

LOCK TABLES `notifications` WRITE;
/*!40000 ALTER TABLE `notifications` DISABLE KEYS */;
INSERT INTO `notifications` VALUES
(1,170,'2026-11-27 09:00:21','task','New task: Do Student Intern Page on 2026-11-27.'),
(2,174,'2026-12-01 12:32:20','Requirement Reminder','Please review your Internship Requirements Checklist and submit any outstanding monthly attendance, monthly accomplishment, or final report/narrative items that are due.');
/*!40000 ALTER TABLE `notifications` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onetimepasswords`
--

DROP TABLE IF EXISTS `onetimepasswords`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `onetimepasswords` (
  `otp_id` int(11) NOT NULL AUTO_INCREMENT,
  `schooluser_id` int(11) DEFAULT NULL,
  `otp_code` varchar(20) DEFAULT NULL,
  `otp_date_created` timestamp NULL DEFAULT current_timestamp(),
  `otp_date_expiry` datetime DEFAULT NULL,
  `otp_attempts` int(11) DEFAULT 0,
  PRIMARY KEY (`otp_id`),
  KEY `schooluser_id` (`schooluser_id`),
  CONSTRAINT `onetimepasswords_ibfk_1` FOREIGN KEY (`schooluser_id`) REFERENCES `schoolusers` (`schooluser_id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onetimepasswords`
--

LOCK TABLES `onetimepasswords` WRITE;
/*!40000 ALTER TABLE `onetimepasswords` DISABLE KEYS */;
INSERT INTO `onetimepasswords` VALUES
(26,82,'833281','2026-11-27 05:29:15','2026-11-27 13:34:15',0),
(27,82,'354216','2026-11-27 06:19:06','2026-11-27 14:24:06',0);
/*!40000 ALTER TABLE `onetimepasswords` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `passwordresets`
--

DROP TABLE IF EXISTS `passwordresets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `passwordresets` (
  `passreset_id` int(11) NOT NULL AUTO_INCREMENT,
  `schooluser_id` int(11) DEFAULT NULL,
  `passreset_token` varchar(255) DEFAULT NULL,
  `passreset_date_created` timestamp NULL DEFAULT current_timestamp(),
  `passreset_date_expiry` datetime DEFAULT NULL,
  `passreset_is_used` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`passreset_id`),
  KEY `passwordresets_ibfk_1` (`schooluser_id`),
  CONSTRAINT `passwordresets_ibfk_1` FOREIGN KEY (`schooluser_id`) REFERENCES `schoolusers` (`schooluser_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=64 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `passwordresets`
--

LOCK TABLES `passwordresets` WRITE;
/*!40000 ALTER TABLE `passwordresets` DISABLE KEYS */;
INSERT INTO `passwordresets` VALUES
(32,102,'8ae58672cc56d9a2fbbe550b15df21a5a1defdb6870921bc2a2049feae47f93c','2026-05-21 14:46:04','2026-05-22 14:46:04',1),
(33,103,'8b3e51b261cf5b59d72508d49e9fcc9d507466be7fc9804105853c6118ad6665','2026-05-21 16:54:40','2026-05-22 16:54:40',1),
(34,104,'54b196e3b8144b89426fddc4f605076c4fc0dd879d5d3de6fcdc62ad3f089f27','2026-06-20 02:17:04','2026-06-21 02:17:04',0),
(35,1,'8196f74789fec6b35e156765f41e289a994e2e0a5aec55ffb9d0dbb672ace863','2026-11-12 06:27:51','2026-11-12 14:42:51',1),
(39,108,'1ea4fb4504c6173060549b281180be69a771dca3c0df17157016893a497762af','2026-11-12 09:33:59','2026-11-13 09:33:59',1),
(40,109,'d21597c323b819722abf5d46b2c7094df3a0b648fd0507be7c244f96755b1c0a','2026-11-13 13:20:24','2026-11-14 13:20:24',0),
(42,111,'219d7633005ed27602dfd96526578721471ac640e14e0122d8b7c5c00f70cc00','2026-11-14 09:21:21','2026-11-15 09:21:21',0),
(43,112,'a8023200193a55f20bd11be0db5226089cae48b55405d3c7b7db5c3d536a4adb','2026-11-14 09:32:50','2026-11-15 09:32:50',0),
(44,113,'6daaf62b7f820cf0af02f491c5b24ed1708c85ee7caada438a1a851279db7978','2026-11-14 09:54:05','2026-11-15 09:54:05',0),
(45,114,'6ae5f56282c2c2b284ce1431a236a56ca6728ce191e03039a4aab3b56ccdb3f6','2026-11-14 09:54:45','2026-11-15 09:54:45',0),
(46,115,'1733082e28235be74b7cb45d9cb48ef5c7f73fd922e1ab7b0b96fac81a954373','2026-11-14 09:55:18','2026-11-15 09:55:18',0),
(47,116,'1ebb48067c80705762cc67f26d5135345dba2dbfdb23c512281a512d3346227f','2026-11-14 10:08:42','2026-11-15 10:08:42',0),
(48,117,'0610da00c917a2c0c10dadb72ff8486afe8324233a53714215bd0e892d0b2eac','2026-11-14 10:10:06','2026-11-15 10:10:06',0),
(49,118,'117cc3724e4ffc4fc8e56c4ea56bf4cd08395944c0a06a3f94950f4400e6313d','2026-11-14 10:10:48','2026-11-15 10:10:48',0),
(50,119,'a0f6882e80fe032038fe42f1d5d920d8dd5a94cb7b269a22010e7eb0469bcea4','2026-11-14 10:11:23','2026-11-15 10:11:23',0),
(51,120,'2440df47f17efe9c3c22d584a22e6f9ca4516846330750de2b72807de0428380','2026-11-14 10:13:14','2026-11-15 10:13:14',0),
(52,121,'1ab12f0a08ab828ac83a693e2c5dc93f967d341cb2636253394eca452f7a97b3','2026-11-14 10:13:57','2026-11-15 10:13:57',0),
(53,122,'cf1284bcced21db8cd873255d5c4d4f9e19e3daf70e0f0cee741c69b7765e5b7','2026-11-14 10:35:19','2026-11-15 10:35:19',0),
(59,129,'d406cb529479a440a2820e47fb2a7a5f62de486f4ba7438f2a131b62930a1a44','2026-11-28 16:06:41','2026-11-29 00:21:41',1),
(61,130,'c7e08bcbf2e751cafd850f2003e1625c59ecd4180370dae6377e115149c27211','2026-11-30 03:33:06','2026-11-30 11:48:06',1),
(62,133,'e78c397f69b55cf0d049b6130fe8a3b878892d1cef6e9cfe2649f02017fe64fc','2026-11-30 05:59:50','2026-11-30 14:14:50',1),
(63,138,'df901c64a144d2281d982f852dd773c4dbf3ccda54be45c4b9f3d568de68815c','2026-12-01 10:57:41','2026-12-01 19:12:41',1);
/*!40000 ALTER TABLE `passwordresets` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `programdirectors`
--

DROP TABLE IF EXISTS `programdirectors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `programdirectors` (
  `pd_id` int(11) NOT NULL AUTO_INCREMENT,
  `schooluser_id` int(11) DEFAULT NULL,
  `program_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`pd_id`),
  KEY `program_id` (`program_id`),
  KEY `programdirectors_ibfk_1` (`schooluser_id`),
  CONSTRAINT `programdirectors_ibfk_1` FOREIGN KEY (`schooluser_id`) REFERENCES `schoolusers` (`schooluser_id`) ON DELETE CASCADE,
  CONSTRAINT `programdirectors_ibfk_2` FOREIGN KEY (`program_id`) REFERENCES `programs` (`program_id`)
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `programdirectors`
--

LOCK TABLES `programdirectors` WRITE;
/*!40000 ALTER TABLE `programdirectors` DISABLE KEYS */;
INSERT INTO `programdirectors` VALUES
(4,112,11),
(5,114,8),
(6,115,6),
(7,117,13),
(8,118,14),
(9,119,15),
(10,121,17),
(11,130,18),
(12,133,6),
(13,138,10);
/*!40000 ALTER TABLE `programdirectors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `programs`
--

DROP TABLE IF EXISTS `programs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `programs` (
  `program_id` int(11) NOT NULL AUTO_INCREMENT,
  `program_name` varchar(100) DEFAULT NULL,
  `school_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`program_id`),
  KEY `school_id` (`school_id`),
  CONSTRAINT `programs_ibfk_1` FOREIGN KEY (`school_id`) REFERENCES `schools` (`school_id`)
) ENGINE=InnoDB AUTO_INCREMENT=19 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `programs`
--

LOCK TABLES `programs` WRITE;
/*!40000 ALTER TABLE `programs` DISABLE KEYS */;
INSERT INTO `programs` VALUES
(6,'Computer Engineering',3),
(7,'Electrical Engineering',3),
(8,'Civil Engineering',3),
(10,'Architecture',14),
(11,'Computer Science',15),
(12,'Information Technology',15),
(13,'Accountancy',13),
(14,'Business Administration',13),
(15,'Tourism Management',13),
(16,'Multimedia Arts',19),
(17,'Arts in Psychology',19),
(18,'BSCPE',20);
/*!40000 ALTER TABLE `programs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `ratelimits`
--

DROP TABLE IF EXISTS `ratelimits`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ratelimits` (
  `rl_id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `rl_key` varchar(100) NOT NULL,
  `rl_created` datetime NOT NULL,
  PRIMARY KEY (`rl_id`),
  KEY `idx_rl_key_created` (`rl_key`,`rl_created`)
) ENGINE=InnoDB AUTO_INCREMENT=22 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ratelimits`
--

LOCK TABLES `ratelimits` WRITE;
/*!40000 ALTER TABLE `ratelimits` DISABLE KEYS */;
INSERT INTO `ratelimits` VALUES
(1,'login:e:09010cdf37056ada55009164ccb93fed768bd316','2026-11-17 17:41:09'),
(2,'login:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-17 17:41:09'),
(3,'otp:send:09010cdf37056ada55009164ccb93fed768bd316','2026-11-17 17:42:49'),
(4,'otp:sendh:09010cdf37056ada55009164ccb93fed768bd316','2026-11-17 17:42:49'),
(5,'otp:sendi:363baea9cba210afac6d7a556fca596e30c46333','2026-11-17 17:42:49'),
(10,'reset:e:0c4708324ed72aa06a7184486b4d08f236a6a385','2026-11-28 18:00:26'),
(14,'reset:e:0c4708324ed72aa06a7184486b4d08f236a6a385','2026-11-29 18:16:18'),
(16,'reset:e:0c4708324ed72aa06a7184486b4d08f236a6a385','2026-11-30 11:33:06'),
(20,'reset:e:8c756cbf95b5e69de06a79f8263a8674aa39a02b','2026-12-01 18:57:41'),
(6,'reset:e:9a1eb249a45ffb215b0bb3ece82ecddb94e18d12','2026-11-28 17:44:16'),
(8,'reset:e:9a1eb249a45ffb215b0bb3ece82ecddb94e18d12','2026-11-28 17:54:20'),
(12,'reset:e:9a1eb249a45ffb215b0bb3ece82ecddb94e18d12','2026-11-29 00:06:41'),
(18,'reset:e:fbb3797e74c187c199378fcfec030f42002c1dbd','2026-11-30 13:59:50'),
(7,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-28 17:44:16'),
(9,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-28 17:54:20'),
(11,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-28 18:00:26'),
(13,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-29 00:06:41'),
(15,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-29 18:16:18'),
(17,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-30 11:33:06'),
(19,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-11-30 13:59:50'),
(21,'reset:i:363baea9cba210afac6d7a556fca596e30c46333','2026-12-01 18:57:41');
/*!40000 ALTER TABLE `ratelimits` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reportformats`
--

DROP TABLE IF EXISTS `reportformats`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reportformats` (
  `reportformat_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `reportf_date_created` timestamp NULL DEFAULT current_timestamp(),
  `report_title` varchar(255) DEFAULT NULL,
  `report_description` text DEFAULT NULL,
  `report_template` varchar(255) DEFAULT NULL,
  `report_is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`reportformat_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `reportformats_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reportformats`
--

LOCK TABLES `reportformats` WRITE;
/*!40000 ALTER TABLE `reportformats` DISABLE KEYS */;
/*!40000 ALTER TABLE `reportformats` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reportparameters`
--

DROP TABLE IF EXISTS `reportparameters`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reportparameters` (
  `reportparam_id` int(11) NOT NULL AUTO_INCREMENT,
  `reportformat_id` int(11) DEFAULT NULL,
  `report_parameter` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`reportparam_id`),
  KEY `reportformat_id` (`reportformat_id`),
  CONSTRAINT `reportparameters_ibfk_1` FOREIGN KEY (`reportformat_id`) REFERENCES `reportformats` (`reportformat_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reportparameters`
--

LOCK TABLES `reportparameters` WRITE;
/*!40000 ALTER TABLE `reportparameters` DISABLE KEYS */;
/*!40000 ALTER TABLE `reportparameters` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reports`
--

DROP TABLE IF EXISTS `reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `reports` (
  `report_id` int(11) NOT NULL AUTO_INCREMENT,
  `report_title` varchar(255) DEFAULT NULL,
  `report_year` int(11) DEFAULT NULL,
  `report_intern_year` int(11) DEFAULT NULL,
  `report_filename` varchar(255) DEFAULT NULL,
  `report_file_path` varchar(255) DEFAULT NULL,
  `report_date_created` timestamp NULL DEFAULT current_timestamp(),
  `report_remarks_text` text DEFAULT NULL,
  `io_id` int(11) DEFAULT NULL,
  `report_is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`report_id`),
  KEY `io_id` (`io_id`),
  CONSTRAINT `reports_ibfk_1` FOREIGN KEY (`io_id`) REFERENCES `internshipofficers` (`io_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reports`
--

LOCK TABLES `reports` WRITE;
/*!40000 ALTER TABLE `reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `reports` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schools`
--

DROP TABLE IF EXISTS `schools`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `schools` (
  `school_id` int(11) NOT NULL AUTO_INCREMENT,
  `school_name` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`school_id`),
  UNIQUE KEY `school_name` (`school_name`)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schools`
--

LOCK TABLES `schools` WRITE;
/*!40000 ALTER TABLE `schools` DISABLE KEYS */;
INSERT INTO `schools` VALUES
(14,'Architecture'),
(15,'Computing and Information Technologies'),
(3,'Engineering'),
(13,'Management'),
(19,'Multimedia and Arts'),
(20,'Wizard');
/*!40000 ALTER TABLE `schools` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `schoolusers`
--

DROP TABLE IF EXISTS `schoolusers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `schoolusers` (
  `schooluser_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `schooluser_given_id` varchar(100) DEFAULT NULL,
  `schooluser_password` varchar(255) DEFAULT NULL,
  `profile_photo` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`schooluser_id`),
  UNIQUE KEY `schooluser_given_id` (`schooluser_given_id`),
  KEY `schoolusers_ibfk_1` (`user_id`),
  CONSTRAINT `schoolusers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=140 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `schoolusers`
--

LOCK TABLES `schoolusers` WRITE;
/*!40000 ALTER TABLE `schoolusers` DISABLE KEYS */;
INSERT INTO `schoolusers` VALUES
(1,1,'A001','$2y$10$SQqXsjEAZKiv/qyGKjwuw.eoHkOVQm0ySDDmCnuCotgy7naNlt8kC',NULL),
(82,105,'inteoffi1','$2y$12$/2wWJwgelsP88ZX9powy1.gqE2/h86IRB4RBUyeXejpwtNS6SFt/6',NULL),
(102,135,'STU-9921','$2y$10$8cZXvz4YdBQYvtZ7sB1v/.9yaW4TPmKBKXBsaFYrUQt7tq2bZCm6a','uploads/profilephotos/1779432641_haruka - Copy.ico'),
(103,136,'2023-8842','$2y$10$J6KmNK0itnDzhqtV9fwnjuCWKoS5LrISxMT7OlXS896CxD3bsUE7e',NULL),
(104,141,'213123',NULL,NULL),
(108,145,'fd','$2y$10$6arzdBOHneCxRn6eD1FAAuc4BcnAg/6jQok1h3XVfzuFQc4BgpW9u',NULL),
(109,146,'1',NULL,NULL),
(111,152,'rhear@test.test',NULL,NULL),
(112,153,'roselleg@apc.edu.ph',NULL,NULL),
(113,154,'leonardojrs@test.test',NULL,NULL),
(114,155,'ronaldog@test.test',NULL,NULL),
(115,156,'sergiop@test.test',NULL,NULL),
(116,157,'jedl@test.test',NULL,NULL),
(117,158,'oslera@test.test',NULL,NULL),
(118,159,'manuelm@test.test',NULL,NULL),
(119,160,'rosemariea@test.test',NULL,NULL),
(120,161,'robertb@test.test',NULL,NULL),
(121,162,'lizam@test.test',NULL,NULL),
(122,163,'jvaquino@student.apc.edu.ph',NULL,NULL),
(129,170,'IO-4B12122DFC7E4A67','$2y$12$E8KVwj6ZgkZWcUgQbrwlZOaFnjSvJJmng4IhpcVZa7ZiRu4NGEfU2',NULL),
(130,171,'IO-40502E3840744BE4','$2y$12$abgc4jl1Eze8Tq03XjhjKODucBfxc5d7FylLoAHgCMJeYPtBtjuJ.',NULL),
(131,172,'IO-7F999FE764C462DA',NULL,NULL),
(132,173,'IO-F3A13ECAED64301C',NULL,NULL),
(133,174,'IO-B9234E33A1855A15','$2y$12$p9.ZbNigV9GOsfAvhnKJle3XTwoTG6MdfIb.qhCaLfksoiZYrf.1G',NULL),
(134,175,'IO-42A276022853C073',NULL,NULL),
(135,176,'IO-A38BB03148DA2568',NULL,NULL),
(136,177,'IO-D6B78E4B2FEF4A38',NULL,NULL),
(137,178,'IO-F69BC0F39875E1B9',NULL,NULL),
(138,179,'IO-98D191A08735E3F3','$2y$12$T5qG13TxKTttSDnLDzfaPOb2g4nw.jBNfvmsW5wge5PuCRGaWZuwC',NULL),
(139,180,'IO-190FA9E6A9FA94BF',NULL,NULL);
/*!40000 ALTER TABLE `schoolusers` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `sendassessments`
--

DROP TABLE IF EXISTS `sendassessments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sendassessments` (
  `sendassessment_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `sendass_date_created` timestamp NULL DEFAULT current_timestamp(),
  `sendass_date` date DEFAULT NULL,
  `sendass_token` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`sendassessment_id`),
  KEY `internship_id` (`internship_id`),
  CONSTRAINT `sendassessments_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sendassessments`
--

LOCK TABLES `sendassessments` WRITE;
/*!40000 ALTER TABLE `sendassessments` DISABLE KEYS */;
/*!40000 ALTER TABLE `sendassessments` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `statuses`
--

DROP TABLE IF EXISTS `statuses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `statuses` (
  `status_id` int(11) NOT NULL AUTO_INCREMENT,
  `internship_id` int(11) DEFAULT NULL,
  `status_date_created` timestamp NULL DEFAULT current_timestamp(),
  `status_text` varchar(255) DEFAULT NULL,
  `status_remarks` text DEFAULT NULL,
  PRIMARY KEY (`status_id`),
  KEY `internship_id` (`internship_id`),
  CONSTRAINT `statuses_ibfk_1` FOREIGN KEY (`internship_id`) REFERENCES `internships` (`internship_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `statuses`
--

LOCK TABLES `statuses` WRITE;
/*!40000 ALTER TABLE `statuses` DISABLE KEYS */;
/*!40000 ALTER TABLE `statuses` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stringliterals`
--

DROP TABLE IF EXISTS `stringliterals`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `stringliterals` (
  `string_literal_id` int(11) NOT NULL AUTO_INCREMENT,
  `string_name` varchar(255) DEFAULT NULL,
  `string_content` text DEFAULT NULL,
  `string_date_created` timestamp NULL DEFAULT current_timestamp(),
  `schooluser_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`string_literal_id`),
  KEY `schooluser_id` (`schooluser_id`),
  CONSTRAINT `stringliterals_ibfk_1` FOREIGN KEY (`schooluser_id`) REFERENCES `schoolusers` (`schooluser_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stringliterals`
--

LOCK TABLES `stringliterals` WRITE;
/*!40000 ALTER TABLE `stringliterals` DISABLE KEYS */;
/*!40000 ALTER TABLE `stringliterals` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `studentoutcomes`
--

DROP TABLE IF EXISTS `studentoutcomes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `studentoutcomes` (
  `so_id` int(11) NOT NULL AUTO_INCREMENT,
  `program_id` int(11) DEFAULT NULL,
  `so_version_number` int(11) DEFAULT NULL,
  `so_version_comments` text DEFAULT NULL,
  `so_date_created` datetime DEFAULT NULL,
  `so_is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`so_id`),
  KEY `program_id` (`program_id`),
  CONSTRAINT `studentoutcomes_ibfk_1` FOREIGN KEY (`program_id`) REFERENCES `programs` (`program_id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `studentoutcomes`
--

LOCK TABLES `studentoutcomes` WRITE;
/*!40000 ALTER TABLE `studentoutcomes` DISABLE KEYS */;
INSERT INTO `studentoutcomes` VALUES
(2,6,1,'Temporary IO mapping test; safe to remove after testing.','2026-11-27 20:51:20',1),
(3,6,2,'Draft','2026-12-01 14:13:02',1),
(4,6,3,'Draft','2026-12-01 14:14:18',1),
(5,6,4,'Draft','2026-12-01 14:19:01',1),
(6,6,5,'Draft','2026-12-01 14:19:22',1),
(7,6,6,'Draft','2026-12-01 14:19:44',1),
(8,6,7,'Draft','2026-12-01 14:31:05',1),
(9,6,8,'Draft','2026-12-01 14:31:33',1),
(10,6,9,'Draft','2026-12-01 14:43:22',1),
(11,6,10,'Draft','2026-12-01 14:43:24',1),
(12,6,11,'Draft','2026-12-01 14:54:34',1),
(14,6,12,'Draft','2026-12-01 16:06:29',1),
(15,6,13,'Approved mapping proposal #7','2026-12-01 18:34:03',0),
(16,10,1,'Draft','2026-12-01 19:00:04',1),
(17,10,2,'Draft','2026-12-01 19:01:09',0);
/*!40000 ALTER TABLE `studentoutcomes` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `studentoutcomescontents`
--

DROP TABLE IF EXISTS `studentoutcomescontents`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `studentoutcomescontents` (
  `so_content_id` int(11) NOT NULL AUTO_INCREMENT,
  `so_id` int(11) DEFAULT NULL,
  `so_content_text` text DEFAULT NULL,
  PRIMARY KEY (`so_content_id`),
  KEY `so_id` (`so_id`),
  CONSTRAINT `studentoutcomescontents_ibfk_1` FOREIGN KEY (`so_id`) REFERENCES `studentoutcomes` (`so_id`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `studentoutcomescontents`
--

LOCK TABLES `studentoutcomescontents` WRITE;
/*!40000 ALTER TABLE `studentoutcomescontents` DISABLE KEYS */;
INSERT INTO `studentoutcomescontents` VALUES
(2,2,'TEMPORARY TEST SO1: Apply engineering principles to analyze and solve a program-specific problem.'),
(3,2,'TEMPORARY TEST SO2: Additional test outcome for verifying course-outcome mapping.'),
(4,2,'TEMPORARY TEST SO3: Additional test outcome for verifying course-outcome mapping.'),
(5,2,'TEMPORARY TEST SO4: Additional test outcome for verifying course-outcome mapping.'),
(6,2,'TEMPORARY TEST SO5: Additional test outcome for verifying course-outcome mapping.'),
(7,2,'TEMPORARY TEST SO6: Additional test outcome for verifying course-outcome mapping.'),
(8,2,'TEMPORARY TEST SO7: Additional test outcome for verifying course-outcome mapping.'),
(9,2,'TEMPORARY TEST SO8: Additional test outcome for verifying course-outcome mapping.'),
(27,3,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(28,3,'This is version 2 of nothin but 2 and boo and loo'),
(29,4,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(30,4,'This is version 2 of nothin but 2 and boo and loo'),
(31,5,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(32,5,'This is version 2 of nothin but 2 and boo and loo'),
(33,6,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(34,6,'This is version 2 of nothin but 2 and boo and loo'),
(35,7,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(36,7,'This is version 2 of nothin but 2 and boo and loo'),
(37,8,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(38,8,'This is version 2 of nothin but 2 and boo and loo'),
(39,9,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(40,9,'This is version 2 of nothin but 2 and boo and loo'),
(41,10,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(42,10,'This is version 2 of nothin but 2 and boo and loo'),
(43,11,'Tinkle my winkle till I widdle and fiddle with my ladle'),
(44,11,'This is version 2 of nothin but 2 and boo and loo'),
(45,12,'Im sick till I lick blick'),
(46,12,'2'),
(47,12,'3'),
(48,12,'4 test'),
(53,14,'Im sick till I lick blick'),
(54,14,'2'),
(55,14,'3'),
(56,14,'4 test'),
(57,15,'Im sick till I lick blick'),
(58,15,'2'),
(59,15,'3'),
(60,15,'4 test'),
(61,16,'Architects are barchitects'),
(62,16,'Architects are larpinecks'),
(63,16,'Architects are sussybakas'),
(64,17,'Architects are barchitects'),
(65,17,'Architects are larpinecks'),
(66,17,'Architects are sussybakas');
/*!40000 ALTER TABLE `studentoutcomescontents` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `supervisors`
--

DROP TABLE IF EXISTS `supervisors`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `supervisors` (
  `supervisor_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `supervisor_jobrole` varchar(100) DEFAULT NULL,
  `department_id` int(11) DEFAULT NULL,
  `contact_no` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`supervisor_id`),
  KEY `user_id` (`user_id`),
  KEY `department_id` (`department_id`),
  CONSTRAINT `supervisors_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `supervisors_ibfk_2` FOREIGN KEY (`department_id`) REFERENCES `departments` (`department_id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `supervisors`
--

LOCK TABLES `supervisors` WRITE;
/*!40000 ALTER TABLE `supervisors` DISABLE KEYS */;
INSERT INTO `supervisors` VALUES
(2,138,'Supervising',1,'321'),
(3,139,'Supervising',4,NULL),
(4,140,'super',1,'1234'),
(5,175,'Industry Partner',5,NULL),
(6,176,'Industry Partner',6,NULL),
(7,177,'Industry Partner',7,NULL),
(8,178,'Industry Partner',8,NULL);
/*!40000 ALTER TABLE `supervisors` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `userlogs`
--

DROP TABLE IF EXISTS `userlogs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `userlogs` (
  `userlog_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `userlog_type` varchar(255) DEFAULT NULL,
  `userlog_timestamp` timestamp NULL DEFAULT current_timestamp(),
  `userlog_ip_address` varchar(45) DEFAULT NULL,
  `userlog_device_info` text DEFAULT NULL,
  PRIMARY KEY (`userlog_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `userlogs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`)
) ENGINE=InnoDB AUTO_INCREMENT=95 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `userlogs`
--

LOCK TABLES `userlogs` WRITE;
/*!40000 ALTER TABLE `userlogs` DISABLE KEYS */;
INSERT INTO `userlogs` VALUES
(3,170,'login','2026-11-27 09:22:52','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(4,170,'login','2026-11-27 12:13:16','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(5,170,'login','2026-11-27 12:14:06','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(6,171,'login','2026-11-27 12:15:06','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(7,170,'login','2026-11-27 12:49:25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(8,170,'login','2026-11-27 14:49:10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(9,170,'login','2026-11-27 14:50:53','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(10,171,'login','2026-11-27 14:53:59','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(11,170,'login','2026-11-27 15:01:09','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(12,170,'login','2026-11-28 09:45:01','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(13,170,'login','2026-11-28 09:54:58','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(14,170,'login','2026-11-28 10:06:38','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(15,170,'login','2026-11-28 16:07:16','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(16,170,'login','2026-11-28 16:09:15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(17,170,'login','2026-11-28 16:43:33','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(18,170,'login','2026-11-29 01:03:45','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(19,170,'login','2026-11-29 10:08:03','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(20,170,'login','2026-11-29 10:12:35','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(21,170,'login','2026-11-29 10:15:30','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(22,170,'login','2026-11-30 02:18:04','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(23,171,'login','2026-11-30 03:33:39','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(24,170,'login','2026-11-30 04:18:13','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(25,171,'login','2026-11-30 04:39:21','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(26,171,'login','2026-11-30 04:46:34','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(27,171,'login','2026-11-30 05:05:38','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(28,170,'login','2026-11-30 05:08:12','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(29,171,'login','2026-11-30 05:34:02','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(30,171,'login','2026-11-30 05:41:52','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(31,170,'login','2026-11-30 05:42:51','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(32,171,'login','2026-11-30 05:43:43','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(33,171,'login','2026-11-30 05:51:15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Code/1.148.0 Chrome/150.0.7871.250 Electron/43.8.10 Safari/537.36'),
(34,170,'login','2026-11-30 05:53:45','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(35,171,'login','2026-11-30 05:55:43','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(36,170,'login','2026-11-30 05:56:04','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(37,170,'login','2026-11-30 05:59:05','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(38,174,'login','2026-11-30 06:01:07','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(39,174,'login','2026-11-30 06:03:52','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(40,170,'login','2026-11-30 06:47:08','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(41,174,'login','2026-11-30 08:00:49','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(42,170,'login','2026-11-30 08:13:39','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(43,174,'login','2026-11-30 09:32:19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(44,170,'login','2026-11-30 09:43:26','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(45,174,'login','2026-11-30 10:01:49','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(46,170,'login','2026-12-01 05:48:53','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(47,174,'login','2026-12-01 05:49:10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(48,170,'login','2026-12-01 05:49:36','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(49,174,'login','2026-12-01 05:50:35','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(50,170,'login','2026-12-01 06:59:16','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(51,174,'login','2026-12-01 06:59:42','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(52,170,'login','2026-12-01 07:50:25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(53,174,'login','2026-12-01 07:56:33','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(54,170,'login','2026-12-01 08:01:40','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(55,174,'login','2026-12-01 08:02:11','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(56,170,'login','2026-12-01 08:06:42','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(57,174,'login','2026-12-01 08:08:44','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(58,170,'login','2026-12-01 08:11:40','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(59,174,'login','2026-12-01 08:13:25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(60,170,'login','2026-12-01 08:24:00','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(61,174,'login','2026-12-01 08:30:48','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(62,170,'login','2026-12-01 08:32:31','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(63,174,'login','2026-12-01 08:33:04','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(64,170,'login','2026-12-01 08:33:27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(65,174,'login','2026-12-01 08:57:27','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(66,170,'login','2026-12-01 08:57:51','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(67,174,'login','2026-12-01 08:58:10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(68,170,'login','2026-12-01 08:59:33','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(69,174,'login','2026-12-01 09:11:40','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(70,174,'login','2026-12-01 09:15:03','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(71,170,'login','2026-12-01 09:22:40','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(72,174,'login','2026-12-01 09:23:51','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(73,170,'login','2026-12-01 09:28:39','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(74,174,'login','2026-12-01 09:31:03','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(75,170,'login','2026-12-01 09:31:25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(76,174,'login','2026-12-01 09:32:26','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(77,170,'login','2026-12-01 10:16:53','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(78,170,'login','2026-12-01 10:30:32','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(79,174,'login','2026-12-01 10:33:23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(80,170,'login','2026-12-01 10:34:23','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(81,174,'login','2026-12-01 10:40:10','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(82,174,'login','2026-12-01 10:40:25','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(83,170,'login','2026-12-01 10:40:36','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(84,179,'login','2026-12-01 10:58:02','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(85,170,'login','2026-12-01 11:01:19','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(86,170,'login','2026-12-01 11:02:05','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(87,170,'login','2026-12-01 11:18:37','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(88,179,'login','2026-12-01 11:18:56','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(89,170,'login','2026-12-01 11:19:17','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(90,179,'login','2026-12-01 11:26:00','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(91,174,'login','2026-12-01 11:26:32','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(92,179,'login','2026-12-01 11:26:53','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(93,174,'login','2026-12-01 12:32:05','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0'),
(94,174,'login','2026-12-02 12:10:15','::1','Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/158.0.0.0 Safari/537.36 Edg/158.0.0.0');
/*!40000 ALTER TABLE `userlogs` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `user_id` int(11) NOT NULL AUTO_INCREMENT,
  `user_first_name` varchar(100) DEFAULT NULL,
  `user_last_name` varchar(100) DEFAULT NULL,
  `user_email` varchar(255) DEFAULT NULL,
  `user_date_created` timestamp NULL DEFAULT current_timestamp(),
  `user_date_updated` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `user_role` varchar(50) DEFAULT NULL,
  `user_is_archived` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `user_email` (`user_email`)
) ENGINE=InnoDB AUTO_INCREMENT=181 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,'Addy','Min','addymin@apc.edu.ph','2026-04-12 11:09:09','2026-04-12 11:11:14','admin',0),
(105,'Inte','Offi','inteoffi@apc.edu.ph','2026-05-06 03:45:53','2026-05-06 03:45:53','officer',0),
(135,'Liam','Chen','l.chen@edu.com','2026-05-21 14:46:04','2026-05-22 06:30:56','intern',0),
(136,'Sophia','Rodriguez','sophia.r@webmail.org','2026-05-21 16:54:40','2026-05-21 16:54:40','intern',0),
(138,'Supera','Visor','supervisor@gmail.com','2026-05-22 11:27:17','2026-11-30 08:14:03','supervisor',1),
(139,'Supers','Visor','supervisor2@gmail.com','2026-05-22 14:30:04','2026-11-30 08:14:11','supervisor',1),
(140,'Supero3','Man','superoman@gmail.com','2026-05-22 15:15:31','2026-11-30 08:14:07','supervisor',1),
(141,'asdf','fdsa','fdsafadsf@asdf.jh','2026-06-20 02:17:04','2026-06-20 02:17:04','officer',0),
(145,'Faye','Leria','fleria@student.apc.edu.ph','2026-11-12 09:33:59','2026-11-30 05:31:42','intern',0),
(146,'Harry Joseph','Serrano','harryjosephs@test.test','2026-11-13 13:20:23','2026-11-13 13:20:23','executive',0),
(152,'Rhea-Luz','Valbuena','rhear@test.test','2026-11-14 09:21:21','2026-11-14 09:21:21','executive',0),
(153,'Roselle Wednesday','Gardon','roselleg@test.test','2026-11-14 09:32:50','2026-11-14 09:33:09','program',0),
(154,'Leonardo Jr.','Samaniego','leonardojrs@test.test','2026-11-14 09:54:05','2026-11-14 09:54:05','executive',0),
(155,'Ronaldo','Gallardo','ronaldog@test.test','2026-11-14 09:54:45','2026-11-14 09:54:45','program',0),
(156,'Sergio Jr.','Peruda','sergiop@test.test','2026-11-14 09:55:18','2026-11-30 05:55:03','program',1),
(157,'Edwin','Loma　TESTFOPRDATABASE','jedl@test.test','2026-11-14 10:08:42','2026-12-01 10:43:09','executive',1),
(158,'Osler','Aquino','oslera@test.test','2026-11-14 10:10:06','2026-11-14 10:10:06','program',0),
(159,'Manuel','Magbuhat','manuelm@test.test','2026-11-14 10:10:48','2026-11-14 10:10:48','program',0),
(160,'Rosemarie Arhlene','Ampil','rosemariea@test.test','2026-11-14 10:11:23','2026-11-14 10:11:23','program',0),
(161,'Robert Nelson','Besana','robertb@test.test','2026-11-14 10:13:14','2026-11-29 01:05:13','executive',1),
(162,'Liza','Mapagu','lizam@test.test','2026-11-14 10:13:57','2026-12-01 11:13:17','program',1),
(163,'Julius','Anton Aquino','jvaquino@student.apc.edu.ph','2026-11-14 10:35:19','2026-11-30 05:29:54','intern',0),
(170,'Sha','','sha@apc.edu.ph','2026-11-27 08:24:23','2026-11-27 08:24:23','officer',0),
(171,'Carl','','carl@apc.edu.ph','2026-11-27 12:14:38','2026-11-30 05:56:11','program',1),
(172,'Robert','Lox','roblox@apc.edu.ph','2026-11-28 07:32:30','2026-11-30 08:57:24','intern',1),
(173,'Ronin','Abonita','rnabonita@student.apc.edu.ph','2026-11-30 05:43:31','2026-11-30 05:43:31','intern',0),
(174,'Sergio','Peruda','sgperuda@apc.edu.ph','2026-11-30 05:54:21','2026-11-30 05:59:42','program',0),
(175,'Fan','T. Ech','fntec@gmail.com','2026-11-30 08:00:17','2026-11-30 08:00:17','supervisor',0),
(176,'Goody','G. Lester','gogles@gmail.com','2026-11-30 08:52:57','2026-11-30 08:52:57','supervisor',0),
(177,'Optimus','Primus','oprim@gmail.com','2026-11-30 08:59:37','2026-11-30 08:59:37','supervisor',0),
(178,'Cleany','N. Servic','clenser@gmail.com','2026-11-30 09:31:55','2026-11-30 09:31:55','supervisor',0),
(179,'Archi','T. Ecture','arch@apc.edu.ph','2026-12-01 10:45:43','2026-12-01 10:45:43','program',0),
(180,'Test','','Test@test.test','2026-12-01 11:17:17','2026-12-01 11:18:30','intern',1);
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Dumping events for database 'riasz'
--

--
-- Dumping routines for database 'riasz'
--
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-02 20:13:53
