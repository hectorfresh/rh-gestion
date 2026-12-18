-- MariaDB dump 10.19  Distrib 10.4.32-MariaDB, for Linux (x86_64)
--
-- Host: localhost    Database: rh
-- ------------------------------------------------------
-- Server version	10.4.32-MariaDB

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
-- Current Database: `rh`
--

CREATE DATABASE /*!32312 IF NOT EXISTS*/ `rh` /*!40100 DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci */;

USE `rh`;

--
-- Table structure for table `absence`
--

DROP TABLE IF EXISTS `absence`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `absence` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `type` enum('maladie','injustifiee','autorisee','autre') NOT NULL DEFAULT 'autre',
  `motif` varchar(255) DEFAULT NULL,
  `justificatif` varchar(255) DEFAULT NULL,
  `justifie` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_absence_salarie` (`salarie_id`),
  KEY `idx_absence_dates` (`date_debut`,`date_fin`),
  CONSTRAINT `fk_absence_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_absence_dates` CHECK (`date_fin` >= `date_debut`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `absence`
--

LOCK TABLES `absence` WRITE;
/*!40000 ALTER TABLE `absence` DISABLE KEYS */;
INSERT INTO `absence` VALUES (1,4,'2026-02-20','2026-02-21','maladie','Maladie grippale',NULL,1,'2026-12-16 06:03:12');
/*!40000 ALTER TABLE `absence` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `affectation`
--

DROP TABLE IF EXISTS `affectation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `affectation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `departement_id` int(10) unsigned NOT NULL,
  `poste_id` int(10) unsigned NOT NULL,
  `manager_id` int(10) unsigned DEFAULT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date DEFAULT NULL,
  `motif` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_affectation_salarie` (`salarie_id`),
  KEY `idx_affectation_departement` (`departement_id`),
  KEY `idx_affectation_manager` (`manager_id`),
  KEY `fk_affectation_poste` (`poste_id`),
  CONSTRAINT `fk_affectation_departement` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_affectation_manager` FOREIGN KEY (`manager_id`) REFERENCES `salarie` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_affectation_poste` FOREIGN KEY (`poste_id`) REFERENCES `poste` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_affectation_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `affectation`
--

LOCK TABLES `affectation` WRITE;
/*!40000 ALTER TABLE `affectation` DISABLE KEYS */;
/*!40000 ALTER TABLE `affectation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `annonce`
--

DROP TABLE IF EXISTS `annonce`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `annonce` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `besoin_id` int(10) unsigned NOT NULL,
  `createur_id` int(10) unsigned DEFAULT NULL,
  `titre` varchar(190) NOT NULL,
  `description` text DEFAULT NULL,
  `profil` text DEFAULT NULL,
  `date_publication` datetime NOT NULL DEFAULT current_timestamp(),
  `date_limite` date DEFAULT NULL,
  `est_cloture` tinyint(1) NOT NULL DEFAULT 0,
  `date_cloture` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_annonce_besoin` (`besoin_id`),
  KEY `idx_annonce_createur` (`createur_id`),
  KEY `idx_annonce_cloture` (`est_cloture`),
  KEY `idx_annonce_publication` (`date_publication`),
  CONSTRAINT `fk_annonce_besoin` FOREIGN KEY (`besoin_id`) REFERENCES `besoin` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_annonce_createur` FOREIGN KEY (`createur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `annonce`
--

LOCK TABLES `annonce` WRITE;
/*!40000 ALTER TABLE `annonce` DISABLE KEYS */;
INSERT INTO `annonce` VALUES (1,1,2,'Développeur junior PHP / MySQL','Rejoignez l\'équipe informatique pour concevoir et maintenir nos applications web.','Bac+2/3 en informatique, bases solides en PHP, MySQL et HTML/CSS.','2026-02-01 09:00:00','2026-12-31',0,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `annonce` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `anomalie_pointage`
--

DROP TABLE IF EXISTS `anomalie_pointage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `anomalie_pointage` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `date` date NOT NULL,
  `pointage_id` int(10) unsigned DEFAULT NULL,
  `type` enum('retard','sortie_anticipee','entree_manquante','sortie_manquante','heures_sup','absence','double_entree','jour_non_travaille','duree_incoherente') NOT NULL,
  `description` varchar(255) NOT NULL,
  `resolue` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_anomalie_salarie_date` (`salarie_id`,`date`),
  KEY `idx_anomalie_pointage` (`pointage_id`),
  KEY `idx_anomalie_resolue` (`resolue`),
  CONSTRAINT `fk_anomalie_pointage` FOREIGN KEY (`pointage_id`) REFERENCES `pointage` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_anomalie_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `anomalie_pointage`
--

LOCK TABLES `anomalie_pointage` WRITE;
/*!40000 ALTER TABLE `anomalie_pointage` DISABLE KEYS */;
/*!40000 ALTER TABLE `anomalie_pointage` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `approval_config`
--

DROP TABLE IF EXISTS `approval_config`;
/*!50001 DROP VIEW IF EXISTS `approval_config`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `approval_config` AS SELECT
 1 AS `id`,
  1 AS `document_type`,
  1 AS `level`,
  1 AS `ordre`,
  1 AS `role_approver`,
  1 AS `montant_max`,
  1 AS `cumulatif`,
  1 AS `actif` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `approval_step`
--

DROP TABLE IF EXISTS `approval_step`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `approval_step` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(50) NOT NULL,
  `document_id` int(10) unsigned NOT NULL,
  `level` int(11) NOT NULL,
  `approver_id` int(10) unsigned NOT NULL,
  `decision` enum('En attente','Approuvé','Rejeté') DEFAULT 'En attente',
  `commentaire` text DEFAULT NULL,
  `decided_at` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ap_document` (`document_type`,`document_id`),
  KEY `fk_ap_approver` (`approver_id`),
  CONSTRAINT `fk_ap_approver` FOREIGN KEY (`approver_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_step`
--

LOCK TABLES `approval_step` WRITE;
/*!40000 ALTER TABLE `approval_step` DISABLE KEYS */;
/*!40000 ALTER TABLE `approval_step` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `article`
--

DROP TABLE IF EXISTS `article`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `article` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `type` enum('matiere_premiere','consommable','produit_fini') NOT NULL DEFAULT 'produit_fini',
  `unite_mesure` varchar(20) DEFAULT 'Unité',
  `seuil_mini` int(10) unsigned DEFAULT 0,
  `prix_reference` decimal(14,2) DEFAULT 0.00,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `reference` varchar(50) GENERATED ALWAYS AS (`code`) VIRTUAL,
  `designation` varchar(100) GENERATED ALWAYS AS (`libelle`) VIRTUAL,
  `seuil_alerte` int(11) GENERATED ALWAYS AS (`seuil_mini`) VIRTUAL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  KEY `idx_article_code` (`code`),
  KEY `idx_article_active` (`actif`)
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `article`
--

LOCK TABLES `article` WRITE;
/*!40000 ALTER TABLE `article` DISABLE KEYS */;
INSERT INTO `article` VALUES (1,'RAM-A4-500','Ramette papier A4 500 feuilles','consommable','Ramette',20,3500.00,1,'2026-12-16 06:03:11',NULL,'RAM-A4-500','Ramette papier A4 500 feuilles',20),(2,'STYLO-BLEU','Stylo bille bleu','consommable','Unité',100,200.00,1,'2026-12-16 06:03:11',NULL,'STYLO-BLEU','Stylo bille bleu',100),(3,'CLASS-A4','Classeur A4','consommable','Unité',30,1200.00,1,'2026-12-16 06:03:11',NULL,'CLASS-A4','Classeur A4',30),(4,'PC-PORT-15','PC Portable 15\" i5/8Go/256Go','produit_fini','Unité',5,850000.00,1,'2026-12-16 06:03:11',NULL,'PC-PORT-15','PC Portable 15\" i5/8Go/256Go',5),(5,'ECRAN-24','Écran 24\" Full HD','produit_fini','Unité',10,180000.00,1,'2026-12-16 06:03:11',NULL,'ECRAN-24','Écran 24\" Full HD',10),(6,'CLAV-SOURIS','Kit clavier/souris sans fil','consommable','Kit',20,45000.00,1,'2026-12-16 06:03:11',NULL,'CLAV-SOURIS','Kit clavier/souris sans fil',20),(7,'DISQUE-SSD','Disque SSD 500Go','produit_fini','Unité',10,65000.00,1,'2026-12-16 06:03:11',NULL,'DISQUE-SSD','Disque SSD 500Go',10),(8,'RAM-8GO','Mémoire RAM DDR4 8Go','produit_fini','Unité',10,45000.00,1,'2026-12-16 06:03:11',NULL,'RAM-8GO','Mémoire RAM DDR4 8Go',10),(9,'ONDULEUR','Onduleur 1000VA','produit_fini','Unité',5,250000.00,1,'2026-12-16 06:03:11',NULL,'ONDULEUR','Onduleur 1000VA',5),(10,'CABLE-HDMI','Câble HDMI 2m','consommable','Unité',50,8000.00,1,'2026-12-16 06:03:11',NULL,'CABLE-HDMI','Câble HDMI 2m',50),(11,'PAPIER-A3','Papier A3 500 feuilles','consommable','Ramette',10,5500.00,1,'2026-12-16 06:03:11',NULL,'PAPIER-A3','Papier A3 500 feuilles',10),(12,'CARTE-VISITE','Cartes de visite 500 ex','consommable','Boîte',20,15000.00,1,'2026-12-16 06:03:11',NULL,'CARTE-VISITE','Cartes de visite 500 ex',20),(13,'ENVELOPE-C4','Enveloppes C4 100 ex','consommable','Boîte',30,8000.00,1,'2026-12-16 06:03:11',NULL,'ENVELOPE-C4','Enveloppes C4 100 ex',30),(14,'TAMBOUR','Tambour imprimante','consommable','Unité',5,85000.00,1,'2026-12-16 06:03:11',NULL,'TAMBOUR','Tambour imprimante',5),(15,'TONER-NOIR','Toner noir compatible','consommable','Unité',10,45000.00,1,'2026-12-16 06:03:11',NULL,'TONER-NOIR','Toner noir compatible',10);
/*!40000 ALTER TABLE `article` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `audit_log`
--

DROP TABLE IF EXISTS `audit_log`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `audit_log` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(10) unsigned DEFAULT NULL,
  `action` varchar(100) NOT NULL,
  `entite` varchar(80) NOT NULL,
  `entite_id` int(10) unsigned DEFAULT NULL,
  `details_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details_json`)),
  `ip` varchar(45) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_audit_utilisateur` (`utilisateur_id`),
  KEY `idx_audit_entite` (`entite`,`entite_id`),
  KEY `idx_audit_date` (`created_at`),
  CONSTRAINT `fk_audit_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `audit_log`
--

LOCK TABLES `audit_log` WRITE;
/*!40000 ALTER TABLE `audit_log` DISABLE KEYS */;
INSERT INTO `audit_log` VALUES (1,3,'besoin.creer','besoin',1,'{\"poste_id\":5,\"departement_id\":3,\"nombre\":1,\"type_besoin\":\"creation\",\"salaire_estime\":600000}','127.0.0.1','2026-01-10 09:00:00'),(2,3,'besoin.soumettre','besoin',1,'{\"statut\":\"En attente RH\",\"finance\":\"accepte\"}','127.0.0.1','2026-01-10 09:00:01'),(3,2,'workflow.rh.accepte','besoin',1,'{\"finance\":\"accepte\",\"commentaire\":\"Besoin conforme au plan de recrutement.\"}','127.0.0.1','2026-01-11 10:00:00'),(4,1,'workflow.dg.accepte','besoin',1,'{\"rh\":\"accepte\",\"finance\":\"accepte\",\"commentaire\":\"Recrutement validé.\"}','127.0.0.1','2026-01-12 11:00:00'),(5,3,'besoin.creer','besoin',2,'{\"poste_id\":6,\"departement_id\":3,\"nombre\":1,\"type_besoin\":\"remplacement\",\"salaire_estime\":1400000}','127.0.0.1','2026-02-10 09:00:00'),(6,3,'besoin.creer','besoin',3,'{\"poste_id\":5,\"departement_id\":3,\"nombre\":1,\"type_besoin\":\"creation\",\"salaire_estime\":600000}','127.0.0.1','2026-02-12 09:00:00'),(7,2,'workflow.rh.accepte','besoin',3,'{\"finance\":\"accepte\",\"commentaire\":\"Profil junior cohérent avec le besoin.\"}','127.0.0.1','2026-02-13 10:00:00'),(8,4,'conge.creer','conge',1,'{\"type_conge_id\":1,\"date_debut\":\"2026-03-02\",\"date_fin\":\"2026-03-06\",\"nombre_jours\":5}','127.0.0.1','2026-02-15 10:00:00'),(9,4,'conge.soumettre','conge',1,'{\"statut\":\"En attente manager\"}','127.0.0.1','2026-02-15 10:00:01'),(10,3,'workflow.manager.accepte','conge',1,'{\"commentaire\":\"Validé\"}','127.0.0.1','2026-02-16 09:00:00'),(11,2,'workflow.rh.accepte','conge',1,'{\"manager\":\"accepte\"}','127.0.0.1','2026-02-17 10:00:00'),(12,2,'auth.login','utilisateur',2,NULL,'127.0.0.1','2026-12-16 03:04:45'),(13,1,'auth.login','utilisateur',1,NULL,'127.0.0.1','2026-12-16 03:07:22'),(14,1,'audit.consulter','audit_log',NULL,'{\"utilisateur_id\":0,\"action\":\"\",\"entite\":\"\"}','127.0.0.1','2026-12-16 03:17:26'),(15,1,'auth.login','utilisateur',1,NULL,'127.0.0.1','2026-12-16 20:29:21'),(16,1,'audit.consulter','audit_log',NULL,'{\"utilisateur_id\":0,\"action\":\"\",\"entite\":\"\"}','127.0.0.1','2026-12-16 20:29:24'),(17,1,'auth.login','utilisateur',1,NULL,'127.0.0.1','2026-12-16 20:47:24');
/*!40000 ALTER TABLE `audit_log` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avoir_fournisseur`
--

DROP TABLE IF EXISTS `avoir_fournisseur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `avoir_fournisseur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `facture_fournisseur_id` int(10) unsigned NOT NULL,
  `fournisseur_id` int(10) unsigned NOT NULL,
  `montant_ht` decimal(14,2) NOT NULL,
  `taux_tva` decimal(5,2) NOT NULL DEFAULT 20.00,
  `montant_tva` decimal(14,2) NOT NULL,
  `montant_ttc` decimal(14,2) NOT NULL,
  `motif` varchar(255) NOT NULL,
  `statut` enum('BROUILLON','VALIDE','UTILISE') DEFAULT 'BROUILLON',
  `utilisateur_id` int(10) unsigned DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_af_ff` (`facture_fournisseur_id`),
  KEY `fk_af_fourn` (`fournisseur_id`),
  KEY `fk_af_user` (`utilisateur_id`),
  CONSTRAINT `fk_af_ff` FOREIGN KEY (`facture_fournisseur_id`) REFERENCES `facture_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_af_fourn` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseur` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_af_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avoir_fournisseur`
--

LOCK TABLES `avoir_fournisseur` WRITE;
/*!40000 ALTER TABLE `avoir_fournisseur` DISABLE KEYS */;
INSERT INTO `avoir_fournisseur` VALUES (1,1,1,47500.00,20.00,9500.00,57000.00,'Avoir pour 5 ramettes excédentaires facturées non acceptées (BC-2026-0001)','VALIDE',7,'2026-12-16 06:03:12',NULL),(2,1,1,47500.00,20.00,9500.00,57000.00,'Remplacement 5 ramettes abîmées (réclamation #1)','UTILISE',7,'2026-12-16 06:03:12','2026-12-16 06:03:12');
/*!40000 ALTER TABLE `avoir_fournisseur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `avoir_fournisseur_ligne`
--

DROP TABLE IF EXISTS `avoir_fournisseur_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `avoir_fournisseur_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `avoir_fournisseur_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite` int(10) unsigned NOT NULL,
  `prix_unitaire` decimal(14,2) NOT NULL,
  `remise_pourcent` decimal(5,2) DEFAULT 0.00,
  `montant_ligne` decimal(14,2) NOT NULL,
  `taux_tva_fige` decimal(5,2) NOT NULL DEFAULT 20.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_afl_af` (`avoir_fournisseur_id`),
  KEY `fk_afl_article` (`article_id`),
  CONSTRAINT `fk_afl_af` FOREIGN KEY (`avoir_fournisseur_id`) REFERENCES `avoir_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_afl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `avoir_fournisseur_ligne`
--

LOCK TABLES `avoir_fournisseur_ligne` WRITE;
/*!40000 ALTER TABLE `avoir_fournisseur_ligne` DISABLE KEYS */;
INSERT INTO `avoir_fournisseur_ligne` VALUES (1,1,1,5,9500.00,0.00,47500.00,20.00,'2026-12-16 06:03:12',NULL),(2,2,1,5,9500.00,0.00,47500.00,20.00,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `avoir_fournisseur_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `besoin`
--

DROP TABLE IF EXISTS `besoin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `besoin` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `poste_id` int(10) unsigned NOT NULL,
  `departement_id` int(10) unsigned NOT NULL,
  `demandeur_id` int(10) unsigned NOT NULL,
  `nombre` smallint(5) unsigned NOT NULL DEFAULT 1,
  `type_besoin` enum('creation','remplacement') NOT NULL DEFAULT 'creation',
  `description` text DEFAULT NULL,
  `motif` varchar(255) DEFAULT NULL,
  `salaire_estime` decimal(14,2) NOT NULL DEFAULT 0.00,
  `date_souhaitee` date DEFAULT NULL,
  `statut_id` int(10) unsigned NOT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_cloture` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_besoin_poste` (`poste_id`),
  KEY `idx_besoin_departement` (`departement_id`),
  KEY `idx_besoin_demandeur` (`demandeur_id`),
  KEY `idx_besoin_statut` (`statut_id`),
  KEY `idx_besoin_date` (`date_creation`),
  CONSTRAINT `fk_besoin_demandeur` FOREIGN KEY (`demandeur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_besoin_departement` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_besoin_poste` FOREIGN KEY (`poste_id`) REFERENCES `poste` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_besoin_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_besoin` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_besoin_nombre` CHECK (`nombre` > 0),
  CONSTRAINT `chk_besoin_salaire` CHECK (`salaire_estime` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `besoin`
--

LOCK TABLES `besoin` WRITE;
/*!40000 ALTER TABLE `besoin` DISABLE KEYS */;
INSERT INTO `besoin` VALUES (1,5,3,3,1,'creation','Renfort équipe web PHP/MySQL','Croissance activité',600000.00,'2026-03-01',3,'2026-01-10 09:00:00','2026-01-12 11:00:00','2026-12-16 06:03:12',NULL),(2,6,3,3,1,'remplacement','Remplacement développeur senior','Départ collaborateur',1400000.00,'2026-04-01',1,'2026-02-10 09:00:00',NULL,'2026-12-16 06:03:12',NULL),(3,5,3,3,1,'creation','Deuxième renfort junior équipe web','Croissance activité',600000.00,'2026-05-01',2,'2026-02-12 09:00:00',NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `besoin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bon_commande`
--

DROP TABLE IF EXISTS `bon_commande`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bon_commande` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demande_achat_id` int(10) unsigned NOT NULL,
  `fournisseur_id` int(10) unsigned NOT NULL,
  `reference` varchar(50) NOT NULL,
  `date_creation` datetime NOT NULL,
  `date_validation` datetime DEFAULT NULL,
  `valide_par` int(10) unsigned DEFAULT NULL,
  `montant_ht` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_tva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_ttc` decimal(14,2) NOT NULL DEFAULT 0.00,
  `statut` enum('Brouillon','Validé','Reçu partiel','Clôturé','Annulé') DEFAULT 'Brouillon',
  `engagement_budgetaire` tinyint(1) NOT NULL DEFAULT 0,
  `delai_livraison` int(10) unsigned DEFAULT NULL,
  `delai_paiement` int(10) unsigned DEFAULT NULL,
  `conditions_paiement` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `idx_bc_da` (`demande_achat_id`),
  KEY `fk_bc_fourn` (`fournisseur_id`),
  KEY `fk_bc_valide` (`valide_par`),
  CONSTRAINT `fk_bc_da` FOREIGN KEY (`demande_achat_id`) REFERENCES `demande_achat` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bc_fourn` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseur` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bc_valide` FOREIGN KEY (`valide_par`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bon_commande`
--

LOCK TABLES `bon_commande` WRITE;
/*!40000 ALTER TABLE `bon_commande` DISABLE KEYS */;
INSERT INTO `bon_commande` VALUES (1,1,1,'BC-2026-0001','2026-01-25 10:00:00','2026-01-25 14:00:00',7,950000.00,190000.00,1140000.00,'Validé',1,10,15,'Paiement à 15 jours','2026-12-16 06:03:12',NULL),(2,2,3,'BC-2026-0002','2026-01-25 11:00:00','2026-01-25 15:00:00',7,42500000.00,8500000.00,51000000.00,'Validé',1,2,30,'Paiement 30j - Livraison express 48h','2026-12-16 06:03:12',NULL),(3,4,4,'BC-2026-0003','2026-02-01 10:00:00','2026-02-01 14:00:00',7,900000.00,180000.00,1080000.00,'Validé',1,15,30,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `bon_commande` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bon_commande_ligne`
--

DROP TABLE IF EXISTS `bon_commande_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bon_commande_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bon_commande_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `da_ligne_id` int(10) unsigned DEFAULT NULL,
  `quantite_commandee` int(10) unsigned NOT NULL,
  `prix_unitaire` decimal(14,2) NOT NULL,
  `taux_tva_fige` decimal(5,2) NOT NULL DEFAULT 20.00,
  `remise_pourcent` decimal(5,2) DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bcl_bc` (`bon_commande_id`),
  KEY `fk_bcl_article` (`article_id`),
  KEY `fk_bcl_da_ligne` (`da_ligne_id`),
  CONSTRAINT `fk_bcl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_bcl_bc` FOREIGN KEY (`bon_commande_id`) REFERENCES `bon_commande` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcl_da_ligne` FOREIGN KEY (`da_ligne_id`) REFERENCES `demande_achat_ligne` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bon_commande_ligne`
--

LOCK TABLES `bon_commande_ligne` WRITE;
/*!40000 ALTER TABLE `bon_commande_ligne` DISABLE KEYS */;
INSERT INTO `bon_commande_ligne` VALUES (1,1,1,1,100,9500.00,20.00,0.00,'2026-12-16 06:03:12',NULL),(2,2,4,2,50,850000.00,20.00,0.00,'2026-12-16 06:03:12',NULL),(3,3,5,4,5,180000.00,20.00,0.00,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `bon_commande_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `bon_commande_version`
--

DROP TABLE IF EXISTS `bon_commande_version`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `bon_commande_version` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bon_commande_id` int(10) unsigned NOT NULL,
  `version_parent` int(10) unsigned DEFAULT NULL,
  `date_version` datetime NOT NULL,
  `motif_avenant` text DEFAULT NULL,
  `montant_ht` decimal(14,2) NOT NULL,
  `montant_tva` decimal(14,2) NOT NULL,
  `montant_ttc` decimal(14,2) NOT NULL,
  `statut` enum('Brouillon','Validé') DEFAULT 'Brouillon',
  `valide_par` int(10) unsigned DEFAULT NULL,
  `instantane_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`instantane_json`)),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_bcv_bc` (`bon_commande_id`),
  KEY `fk_bcv_parent` (`version_parent`),
  CONSTRAINT `fk_bcv_bc` FOREIGN KEY (`bon_commande_id`) REFERENCES `bon_commande` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_bcv_parent` FOREIGN KEY (`version_parent`) REFERENCES `bon_commande_version` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bon_commande_version`
--

LOCK TABLES `bon_commande_version` WRITE;
/*!40000 ALTER TABLE `bon_commande_version` DISABLE KEYS */;
/*!40000 ALTER TABLE `bon_commande_version` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `budget_departement`
--

DROP TABLE IF EXISTS `budget_departement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `budget_departement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `departement_id` int(10) unsigned NOT NULL,
  `annee` smallint(5) unsigned NOT NULL,
  `type` enum('rh','achat') NOT NULL DEFAULT 'rh',
  `montant_annuel` decimal(14,2) NOT NULL DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_budget_departement_annee_type` (`departement_id`,`annee`,`type`),
  KEY `idx_budget_annee` (`annee`),
  CONSTRAINT `fk_budget_departement` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `chk_budget_positif` CHECK (`montant_annuel` >= 0)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `budget_departement`
--

LOCK TABLES `budget_departement` WRITE;
/*!40000 ALTER TABLE `budget_departement` DISABLE KEYS */;
INSERT INTO `budget_departement` VALUES (1,1,2026,'rh',50000000.00,'2026-12-16 06:03:11',NULL),(2,1,2026,'achat',10000000.00,'2026-12-16 06:03:11',NULL),(3,2,2026,'rh',30000000.00,'2026-12-16 06:03:11',NULL),(4,2,2026,'achat',5000000.00,'2026-12-16 06:03:11',NULL),(5,3,2026,'rh',50000000.00,'2026-12-16 06:03:11',NULL),(6,3,2026,'achat',200000000.00,'2026-12-16 06:03:11',NULL),(7,4,2026,'rh',20000000.00,'2026-12-16 06:03:11',NULL),(8,4,2026,'achat',5000000.00,'2026-12-16 06:03:11',NULL),(9,5,2026,'rh',25000000.00,'2026-12-16 06:03:11',NULL),(10,5,2026,'achat',10000000.00,'2026-12-16 06:03:11',NULL),(11,6,2026,'rh',30000000.00,'2026-12-16 06:03:11',NULL),(12,6,2026,'achat',5000000.00,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `budget_departement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `candidature`
--

DROP TABLE IF EXISTS `candidature`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `candidature` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `annonce_id` int(10) unsigned NOT NULL,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `cv_id` int(10) unsigned NOT NULL,
  `statut_id` int(10) unsigned NOT NULL,
  `lettre_motivation` text DEFAULT NULL,
  `date_candidature` datetime NOT NULL DEFAULT current_timestamp(),
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_candidature_annonce_utilisateur` (`annonce_id`,`utilisateur_id`),
  KEY `idx_candidature_annonce` (`annonce_id`),
  KEY `idx_candidature_utilisateur` (`utilisateur_id`),
  KEY `idx_candidature_cv` (`cv_id`),
  KEY `idx_candidature_statut` (`statut_id`),
  KEY `idx_candidature_date` (`date_candidature`),
  CONSTRAINT `fk_candidature_annonce` FOREIGN KEY (`annonce_id`) REFERENCES `annonce` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_candidature_cv` FOREIGN KEY (`cv_id`) REFERENCES `cv` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_candidature_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_candidature` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_candidature_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `candidature`
--

LOCK TABLES `candidature` WRITE;
/*!40000 ALTER TABLE `candidature` DISABLE KEYS */;
INSERT INTO `candidature` VALUES (1,1,5,1,3,'Je souhaite mettre mes compétences en développement PHP au service de votre équipe.','2026-02-05 14:30:00','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `candidature` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `choix_fournisseur`
--

DROP TABLE IF EXISTS `choix_fournisseur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `choix_fournisseur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demande_achat_id` int(10) unsigned NOT NULL,
  `offre_id` int(10) unsigned NOT NULL,
  `motif` text DEFAULT NULL,
  `avantages` text DEFAULT NULL,
  `inconvenients` text DEFAULT NULL,
  `date_choix` datetime NOT NULL DEFAULT current_timestamp(),
  `choisi_par` int(10) unsigned NOT NULL,
  `statut` enum('EN_ATTENTE','VALIDEE','REJETEE') DEFAULT 'EN_ATTENTE',
  `commentaire_final` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cf_da` (`demande_achat_id`),
  KEY `fk_cf_offre` (`offre_id`),
  KEY `fk_cf_choisi_par` (`choisi_par`),
  CONSTRAINT `fk_cf_choisi_par` FOREIGN KEY (`choisi_par`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_cf_da` FOREIGN KEY (`demande_achat_id`) REFERENCES `demande_achat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cf_offre` FOREIGN KEY (`offre_id`) REFERENCES `offre_fournisseur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `choix_fournisseur`
--

LOCK TABLES `choix_fournisseur` WRITE;
/*!40000 ALTER TABLE `choix_fournisseur` DISABLE KEYS */;
INSERT INTO `choix_fournisseur` VALUES (1,1,2,'Prix le plus bas (9 500 Ar) avec écart 5% > 1% seuil','Prix le plus bas ; économie 50 000 Ar','Délai plus long (10j vs 2j)','2026-12-16 06:03:12',3,'VALIDEE',NULL,'2026-12-16 06:03:12',NULL),(2,2,4,'Mode URGENT : délai 2j prioritaire sur prix','Livraison 2j vs 10j ; conforme urgence','Prix plus élevé 50 000 Ar/PC','2026-12-16 06:03:12',3,'VALIDEE',NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `choix_fournisseur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `choix_fournisseur_validation`
--

DROP TABLE IF EXISTS `choix_fournisseur_validation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `choix_fournisseur_validation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `choix_id` int(10) unsigned NOT NULL,
  `ordre` tinyint(3) unsigned NOT NULL,
  `role_approbateur` varchar(40) NOT NULL,
  `valideur_id` int(10) unsigned DEFAULT NULL,
  `decision` enum('EN_ATTENTE','APPROUVE','REJETE') NOT NULL DEFAULT 'EN_ATTENTE',
  `poids` tinyint(3) unsigned NOT NULL DEFAULT 1,
  `commentaire` text DEFAULT NULL,
  `date_decision` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_choix_ordre` (`choix_id`,`ordre`),
  KEY `idx_choix_validation_pending` (`choix_id`,`decision`),
  KEY `fk_cfv_valideur` (`valideur_id`),
  CONSTRAINT `fk_cfv_choix` FOREIGN KEY (`choix_id`) REFERENCES `choix_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cfv_valideur` FOREIGN KEY (`valideur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `choix_fournisseur_validation`
--

LOCK TABLES `choix_fournisseur_validation` WRITE;
/*!40000 ALTER TABLE `choix_fournisseur_validation` DISABLE KEYS */;
INSERT INTO `choix_fournisseur_validation` VALUES (1,1,1,'demandeur',4,'APPROUVE',1,'Demandeur valide son besoin','2026-01-20 10:00:00','2026-12-16 06:03:12'),(2,1,2,'chef_hierarchique',3,'APPROUVE',1,'Validé par manager IT','2026-01-20 10:30:00','2026-12-16 06:03:12'),(3,1,3,'finance',7,'APPROUVE',1,'Budget disponible','2026-01-20 11:00:00','2026-12-16 06:03:12'),(4,1,4,'dg',1,'APPROUVE',1,'Choix validé par DG','2026-01-20 14:00:00','2026-12-16 06:03:12'),(5,2,1,'demandeur',4,'APPROUVE',2,'Urgent validé par demandeur','2026-01-22 10:00:00','2026-12-16 06:03:12'),(6,2,2,'chef_hierarchique',3,'APPROUVE',1,'Urgence confirmée','2026-01-22 10:30:00','2026-12-16 06:03:12'),(7,2,3,'finance',7,'APPROUVE',2,'Budget urgence disponible','2026-01-22 11:00:00','2026-12-16 06:03:12'),(8,2,4,'dg',1,'APPROUVE',1,'Urgence validée DG','2026-01-22 14:00:00','2026-12-16 06:03:12');
/*!40000 ALTER TABLE `choix_fournisseur_validation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `client`
--

DROP TABLE IF EXISTS `client`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `client` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `contact` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `code_postal` varchar(20) DEFAULT NULL,
  `pays` varchar(50) DEFAULT 'Madagascar',
  `tva_intra` varchar(30) DEFAULT NULL,
  `plafond_credit` decimal(14,2) DEFAULT 0.00,
  `conditions_paiement` varchar(100) DEFAULT '30 jours',
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_client_actif` (`actif`),
  KEY `idx_client_ville` (`ville`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `client`
--

LOCK TABLES `client` WRITE;
/*!40000 ALTER TABLE `client` DISABLE KEYS */;
INSERT INTO `client` VALUES (1,'MINISTÈRE SANTÉ','Dr RAKOTO','achats@sante.gov.mg','020 22 33 44','Anosy, Antananarivo','Antananarivo','101','Madagascar',NULL,50000000.00,'60 jours',1,'2026-12-16 06:03:11',NULL),(2,'UNIVERSITÉ ANTANANARIVO','Pr. RASOA','achats@univ-antananarivo.mg','020 22 55 66','Ankatso, Antananarivo','Antananarivo','101','Madagascar',NULL,30000000.00,'45 jours',1,'2026-12-16 06:03:11',NULL),(3,'ENTREPRISE RAKOTO','M. RAKOTO','direction@rakoto.mg','034 12 34 56','Zone Industrielle, Toamasina','Toamasina','501','Madagascar',NULL,10000000.00,'30 jours',1,'2026-12-16 06:03:11',NULL),(4,'HÔPITAL BE','Dr. RANDRIA','achats@hopital-be.mg','020 22 77 88','Analakely, Antananarivo','Antananarivo','101','Madagascar',NULL,20000000.00,'45 jours',1,'2026-12-16 06:03:11',NULL),(5,'SOCIÉTÉ ANDRIA','Mme ANDRIA','gestion@andria.mg','032 11 22 33','Ivandry, Antananarivo','Antananarivo','101','Madagascar',NULL,15000000.00,'30 jours',1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `client` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commande_client`
--

DROP TABLE IF EXISTS `commande_client`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `commande_client` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` int(10) unsigned NOT NULL,
  `devis_id` int(10) unsigned DEFAULT NULL,
  `reference` varchar(50) NOT NULL,
  `date_commande` date NOT NULL,
  `date_livraison_souhaitee` date DEFAULT NULL,
  `montant_ht` decimal(14,2) NOT NULL DEFAULT 0.00,
  `taux_tva` decimal(5,2) NOT NULL DEFAULT 20.00,
  `montant_tva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_ttc` decimal(14,2) NOT NULL DEFAULT 0.00,
  `statut` enum('BROUILLON','VALIDEE','EN_PREPARATION','LIVREE_PARTIELLE','LIVREE','FACTUREE','ANNULEE') DEFAULT 'BROUILLON',
  `utilisateur_id` int(10) unsigned NOT NULL,
  `commentaire` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `idx_cc_client` (`client_id`),
  KEY `fk_cc_devis` (`devis_id`),
  KEY `fk_cc_user` (`utilisateur_id`),
  CONSTRAINT `fk_cc_client` FOREIGN KEY (`client_id`) REFERENCES `client` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_cc_devis` FOREIGN KEY (`devis_id`) REFERENCES `devis` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_cc_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commande_client`
--

LOCK TABLES `commande_client` WRITE;
/*!40000 ALTER TABLE `commande_client` DISABLE KEYS */;
INSERT INTO `commande_client` VALUES (1,1,1,'CC-2026-001','2026-01-20','2026-02-15',5000000.00,20.00,1000000.00,6000000.00,'VALIDEE',8,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `commande_client` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `commande_client_ligne`
--

DROP TABLE IF EXISTS `commande_client_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `commande_client_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `commande_client_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite_commandee` int(10) unsigned NOT NULL,
  `quantite_livree` int(10) unsigned NOT NULL DEFAULT 0,
  `quantite_facturee` int(10) unsigned NOT NULL DEFAULT 0,
  `prix_unitaire` decimal(14,2) NOT NULL,
  `remise_pourcent` decimal(5,2) DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ccl_cc` (`commande_client_id`),
  KEY `fk_ccl_article` (`article_id`),
  CONSTRAINT `fk_ccl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ccl_cc` FOREIGN KEY (`commande_client_id`) REFERENCES `commande_client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `commande_client_ligne`
--

LOCK TABLES `commande_client_ligne` WRITE;
/*!40000 ALTER TABLE `commande_client_ligne` DISABLE KEYS */;
INSERT INTO `commande_client_ligne` VALUES (1,1,4,10,0,0,500000.00,0.00,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `commande_client_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `consultation`
--

DROP TABLE IF EXISTS `consultation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `consultation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demande_achat_id` int(10) unsigned NOT NULL,
  `statut` enum('EN_ATTENTE','EN_COURS','TERMINE') DEFAULT 'EN_ATTENTE',
  `date_debut` datetime NOT NULL DEFAULT current_timestamp(),
  `date_fin` datetime DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cons_da` (`demande_achat_id`),
  KEY `idx_cons_da` (`demande_achat_id`),
  CONSTRAINT `fk_cons_da` FOREIGN KEY (`demande_achat_id`) REFERENCES `demande_achat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `consultation`
--

LOCK TABLES `consultation` WRITE;
/*!40000 ALTER TABLE `consultation` DISABLE KEYS */;
INSERT INTO `consultation` VALUES (1,1,'TERMINE','2026-01-15 09:00:00',NULL,'Consultation pour 100 ramettes A4 - montant 350 000 Ar > seuil','2026-12-16 06:03:12',NULL),(2,2,'TERMINE','2026-01-20 09:00:00',NULL,'Consultation URGENTE 50 PC - montant 42.5M > seuil','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `consultation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `contrat`
--

DROP TABLE IF EXISTS `contrat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `contrat` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned DEFAULT NULL,
  `candidature_id` int(10) unsigned DEFAULT NULL,
  `type_contrat` enum('Essai','CDD','CDI','Stage','Alternance') NOT NULL DEFAULT 'CDI',
  `date_debut` date NOT NULL,
  `date_fin` date DEFAULT NULL,
  `salaire_mensuel` decimal(14,2) NOT NULL,
  `regime_travail_id` int(10) unsigned NOT NULL,
  `heure_debut` time NOT NULL DEFAULT '08:00:00',
  `heure_fin` time NOT NULL DEFAULT '17:00:00',
  `periode_essai_mois` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `statut` enum('Propose','Accepte','Refuse','Rompu','Termine','Remplacé') NOT NULL DEFAULT 'Propose',
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_reponse` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_contrat_candidature` (`candidature_id`),
  KEY `idx_contrat_salarie` (`salarie_id`),
  KEY `idx_contrat_statut` (`statut`),
  KEY `idx_contrat_dates` (`date_debut`,`date_fin`),
  KEY `fk_contrat_regime` (`regime_travail_id`),
  CONSTRAINT `fk_contrat_candidature` FOREIGN KEY (`candidature_id`) REFERENCES `candidature` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_contrat_regime` FOREIGN KEY (`regime_travail_id`) REFERENCES `regime_travail` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_contrat_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_contrat_salaire` CHECK (`salaire_mensuel` > 0),
  CONSTRAINT `chk_contrat_dates` CHECK (`date_fin` is null or `date_fin` >= `date_debut`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contrat`
--

LOCK TABLES `contrat` WRITE;
/*!40000 ALTER TABLE `contrat` DISABLE KEYS */;
INSERT INTO `contrat` VALUES (1,1,NULL,'CDI','2020-01-15',NULL,5000000.00,1,'08:00:00','17:00:00',0,'Accepte','2026-12-16 06:03:12','2020-01-15 09:00:00','2026-12-16 06:03:12',NULL),(2,2,NULL,'CDI','2021-03-01',NULL,2000000.00,1,'08:00:00','17:00:00',0,'Accepte','2026-12-16 06:03:12','2021-03-01 09:00:00','2026-12-16 06:03:12',NULL),(3,3,NULL,'CDI','2022-06-01',NULL,2500000.00,1,'08:00:00','17:00:00',0,'Accepte','2026-12-16 06:03:12','2022-06-01 09:00:00','2026-12-16 06:03:12',NULL),(4,4,NULL,'CDI','2024-09-01',NULL,600000.00,1,'08:00:00','17:00:00',0,'Accepte','2026-12-16 06:03:12','2024-09-01 09:00:00','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `contrat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cv`
--

DROP TABLE IF EXISTS `cv`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cv` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `titre` varchar(150) NOT NULL,
  `descri` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_cv_utilisateur` (`utilisateur_id`),
  CONSTRAINT `fk_cv_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cv`
--

LOCK TABLES `cv` WRITE;
/*!40000 ALTER TABLE `cv` DISABLE KEYS */;
INSERT INTO `cv` VALUES (1,5,'CV Sarah Andria','CV de démonstration pour la candidature #1','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `cv` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cv_experience`
--

DROP TABLE IF EXISTS `cv_experience`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cv_experience` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cv_id` int(10) unsigned NOT NULL,
  `poste` varchar(150) DEFAULT NULL,
  `entreprise` varchar(150) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `description` text DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cv_experience_cv` (`cv_id`),
  CONSTRAINT `fk_cv_experience_cv` FOREIGN KEY (`cv_id`) REFERENCES `cv` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cv_experience`
--

LOCK TABLES `cv_experience` WRITE;
/*!40000 ALTER TABLE `cv_experience` DISABLE KEYS */;
/*!40000 ALTER TABLE `cv_experience` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cv_formation`
--

DROP TABLE IF EXISTS `cv_formation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cv_formation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cv_id` int(10) unsigned NOT NULL,
  `diplome` varchar(150) DEFAULT NULL,
  `etablissement` varchar(150) DEFAULT NULL,
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_cv_formation_cv` (`cv_id`),
  CONSTRAINT `fk_cv_formation_cv` FOREIGN KEY (`cv_id`) REFERENCES `cv` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cv_formation`
--

LOCK TABLES `cv_formation` WRITE;
/*!40000 ALTER TABLE `cv_formation` DISABLE KEYS */;
/*!40000 ALTER TABLE `cv_formation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cv_identite`
--

DROP TABLE IF EXISTS `cv_identite`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cv_identite` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cv_id` int(10) unsigned NOT NULL,
  `nom` varchar(100) DEFAULT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cv_identite_cv` (`cv_id`),
  CONSTRAINT `fk_cv_identite_cv` FOREIGN KEY (`cv_id`) REFERENCES `cv` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cv_identite`
--

LOCK TABLES `cv_identite` WRITE;
/*!40000 ALTER TABLE `cv_identite` DISABLE KEYS */;
/*!40000 ALTER TABLE `cv_identite` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `cv_langue`
--

DROP TABLE IF EXISTS `cv_langue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `cv_langue` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `cv_id` int(10) unsigned NOT NULL,
  `langue_id` int(10) unsigned NOT NULL,
  `niveau_id` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_cv_langue` (`cv_id`,`langue_id`),
  KEY `fk_cv_langue_langue` (`langue_id`),
  KEY `fk_cv_langue_niveau` (`niveau_id`),
  CONSTRAINT `fk_cv_langue_cv` FOREIGN KEY (`cv_id`) REFERENCES `cv` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_cv_langue_langue` FOREIGN KEY (`langue_id`) REFERENCES `langue` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_cv_langue_niveau` FOREIGN KEY (`niveau_id`) REFERENCES `niveau` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cv_langue`
--

LOCK TABLES `cv_langue` WRITE;
/*!40000 ALTER TABLE `cv_langue` DISABLE KEYS */;
/*!40000 ALTER TABLE `cv_langue` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `demande_achat`
--

DROP TABLE IF EXISTS `demande_achat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `demande_achat` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `departement_id` int(10) unsigned NOT NULL,
  `justification` text DEFAULT NULL,
  `urgence` tinyint(1) NOT NULL DEFAULT 0,
  `date_souhaitee` date DEFAULT NULL,
  `statut_id` int(10) unsigned NOT NULL DEFAULT 1,
  `montant_estime` decimal(14,2) NOT NULL DEFAULT 0.00,
  `centre_cout` enum('rh','achat') DEFAULT 'rh',
  `statut_achat` varchar(40) DEFAULT 'EN_ATTENTE_STOCK',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_da_utilisateur` (`utilisateur_id`),
  KEY `fk_da_departement` (`departement_id`),
  KEY `fk_da_statut` (`statut_id`),
  CONSTRAINT `fk_da_departement` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_da_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_da` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_da_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `demande_achat`
--

LOCK TABLES `demande_achat` WRITE;
/*!40000 ALTER TABLE `demande_achat` DISABLE KEYS */;
INSERT INTO `demande_achat` VALUES (1,4,3,'Besoin de 100 ramettes papier A4 pour l\'équipe IT',0,'2026-02-15',2,350000.00,'achat','EN_ATTENTE_STOCK','2026-12-16 06:03:11',NULL),(2,4,7,'Remplacement 50 PC portables obsolètes - URGENT',1,'2026-02-01',2,42500000.00,'achat','EN_ATTENTE_STOCK','2026-12-16 06:03:11',NULL),(3,4,7,'Besoin 10 stylos bleus - déjà en stock',0,'2026-02-20',6,20000.00,'achat','SATISFAITE_PAR_STOCK','2026-12-16 06:03:12',NULL),(4,4,7,'Besoin 15 écrans - 10 en stock',0,'2026-03-01',2,2700000.00,'achat','ACHAT_PARTIEL','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `demande_achat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `demande_achat_ligne`
--

DROP TABLE IF EXISTS `demande_achat_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `demande_achat_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demande_achat_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite` int(10) unsigned NOT NULL,
  `qte_stock_couverte` int(10) unsigned NOT NULL DEFAULT 0,
  `qte_a_acheter` int(10) unsigned NOT NULL DEFAULT 0,
  `stock_disponible` int(10) unsigned NOT NULL DEFAULT 0,
  `qte_stock_confirmee` int(10) unsigned DEFAULT NULL,
  `stock_confirme_par` int(10) unsigned DEFAULT NULL,
  `statut_ligne` enum('A_VERIFIER','A_CONFIRMER','ATTENTE_MAGASINIER','SATISFAITE_STOCK','ACHAT_PARTIEL','A_ACHETER') NOT NULL DEFAULT 'A_VERIFIER',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_dal_da` (`demande_achat_id`),
  KEY `fk_dal_article` (`article_id`),
  CONSTRAINT `fk_dal_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dal_da` FOREIGN KEY (`demande_achat_id`) REFERENCES `demande_achat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `demande_achat_ligne`
--

LOCK TABLES `demande_achat_ligne` WRITE;
/*!40000 ALTER TABLE `demande_achat_ligne` DISABLE KEYS */;
INSERT INTO `demande_achat_ligne` VALUES (1,1,1,100,0,100,0,NULL,NULL,'A_ACHETER','2026-12-16 06:03:11',NULL),(2,2,4,50,0,50,0,NULL,NULL,'A_ACHETER','2026-12-16 06:03:11',NULL),(3,3,2,10,10,0,100,NULL,NULL,'SATISFAITE_STOCK','2026-12-16 06:03:12',NULL),(4,4,5,15,10,5,10,NULL,NULL,'ACHAT_PARTIEL','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `demande_achat_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `demande_conge`
--

DROP TABLE IF EXISTS `demande_conge`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `demande_conge` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `type_conge_id` int(10) unsigned NOT NULL,
  `date_debut` date NOT NULL,
  `date_fin` date NOT NULL,
  `nombre_jours` decimal(4,1) NOT NULL,
  `motif` text DEFAULT NULL,
  `justificatif` varchar(255) DEFAULT NULL,
  `statut_id` int(10) unsigned NOT NULL,
  `date_demande` datetime NOT NULL DEFAULT current_timestamp(),
  `valide_manager_par` int(10) unsigned DEFAULT NULL,
  `date_validation_manager` datetime DEFAULT NULL,
  `traite_par` int(10) unsigned DEFAULT NULL,
  `date_traitement` datetime DEFAULT NULL,
  `commentaire_validation` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_demande_conge_salarie` (`salarie_id`),
  KEY `idx_demande_conge_statut` (`statut_id`),
  KEY `idx_demande_conge_dates` (`date_debut`,`date_fin`),
  KEY `fk_demande_conge_type` (`type_conge_id`),
  KEY `fk_demande_conge_manager` (`valide_manager_par`),
  KEY `fk_demande_conge_traite` (`traite_par`),
  CONSTRAINT `fk_demande_conge_manager` FOREIGN KEY (`valide_manager_par`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_demande_conge_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_demande_conge_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_conge` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_demande_conge_traite` FOREIGN KEY (`traite_par`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_demande_conge_type` FOREIGN KEY (`type_conge_id`) REFERENCES `type_conge` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_demande_conge_dates` CHECK (`date_fin` >= `date_debut`),
  CONSTRAINT `chk_demande_conge_jours` CHECK (`nombre_jours` > 0)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `demande_conge`
--

LOCK TABLES `demande_conge` WRITE;
/*!40000 ALTER TABLE `demande_conge` DISABLE KEYS */;
INSERT INTO `demande_conge` VALUES (1,4,1,'2026-03-02','2026-03-06',5.0,'Congé annuel',NULL,1,'2026-02-15 10:00:00',NULL,NULL,NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(2,4,2,'2026-02-20','2026-02-21',2.0,'Maladie',NULL,3,'2026-02-19 14:00:00',NULL,NULL,3,'2026-02-20 09:00:00',NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `demande_conge` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `departement`
--

DROP TABLE IF EXISTS `departement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `departement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_departement_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `departement`
--

LOCK TABLES `departement` WRITE;
/*!40000 ALTER TABLE `departement` DISABLE KEYS */;
INSERT INTO `departement` VALUES (1,'DIR','Direction générale','Direction et pilotage de l\'entreprise',1,'2026-12-16 06:03:11',NULL),(2,'RH','Ressources humaines','Recrutement, paie, administration personnel',1,'2026-12-16 06:03:11',NULL),(3,'ACH','Achats','Service achats et approvisionnements',1,'2026-12-16 06:03:11',NULL),(4,'STK','Stock/Logistique','Gestion stock, réceptions, expéditions',1,'2026-12-16 06:03:11',NULL),(5,'FIN','Finance','Comptabilité, trésorerie, facturation',1,'2026-12-16 06:03:11',NULL),(6,'COM','Commercial','Ventes, clients, devis',1,'2026-12-16 06:03:11',NULL),(7,'IT','Informatique','Développement, infrastructure, support',1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `departement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `devis`
--

DROP TABLE IF EXISTS `devis`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `devis` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` int(10) unsigned NOT NULL,
  `reference` varchar(50) NOT NULL,
  `date_devis` date NOT NULL,
  `date_validite` date NOT NULL,
  `montant_ht` decimal(14,2) NOT NULL DEFAULT 0.00,
  `taux_tva` decimal(5,2) NOT NULL DEFAULT 20.00,
  `montant_tva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_ttc` decimal(14,2) NOT NULL DEFAULT 0.00,
  `statut` enum('BROUILLON','ENVOYE','ACCEPTE','REFUSE','EXPIRE') DEFAULT 'BROUILLON',
  `utilisateur_id` int(10) unsigned NOT NULL,
  `commentaire` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `idx_dev_client` (`client_id`),
  KEY `fk_dev_user` (`utilisateur_id`),
  CONSTRAINT `fk_dev_client` FOREIGN KEY (`client_id`) REFERENCES `client` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dev_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `devis`
--

LOCK TABLES `devis` WRITE;
/*!40000 ALTER TABLE `devis` DISABLE KEYS */;
INSERT INTO `devis` VALUES (1,1,'DEV-2026-001','2026-01-15','2026-02-14',5000000.00,20.00,1000000.00,6000000.00,'ENVOYE',8,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `devis` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `devis_ligne`
--

DROP TABLE IF EXISTS `devis_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `devis_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `devis_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite` int(10) unsigned NOT NULL,
  `prix_unitaire` decimal(14,2) NOT NULL,
  `remise_pourcent` decimal(5,2) DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_dl_dev` (`devis_id`),
  KEY `fk_dl_article` (`article_id`),
  CONSTRAINT `fk_dl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_dl_dev` FOREIGN KEY (`devis_id`) REFERENCES `devis` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `devis_ligne`
--

LOCK TABLES `devis_ligne` WRITE;
/*!40000 ALTER TABLE `devis_ligne` DISABLE KEYS */;
INSERT INTO `devis_ligne` VALUES (1,1,4,10,500000.00,0.00,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `devis_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `document`
--

DROP TABLE IF EXISTS `document`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `document` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned DEFAULT NULL,
  `candidature_id` int(10) unsigned DEFAULT NULL,
  `type_document_id` int(10) unsigned NOT NULL,
  `nom_original` varchar(190) NOT NULL,
  `nom_fichier` varchar(190) NOT NULL,
  `chemin` varchar(255) NOT NULL,
  `mime` varchar(100) DEFAULT NULL,
  `taille` int(10) unsigned NOT NULL DEFAULT 0,
  `date_emission` date DEFAULT NULL,
  `date_expiration` date DEFAULT NULL,
  `uploaded_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_document_salarie` (`salarie_id`),
  KEY `idx_document_candidature` (`candidature_id`),
  KEY `idx_document_type` (`type_document_id`),
  KEY `idx_document_expiration` (`date_expiration`),
  KEY `fk_document_uploaded_by` (`uploaded_by`),
  CONSTRAINT `fk_document_candidature` FOREIGN KEY (`candidature_id`) REFERENCES `candidature` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_document_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_document_type` FOREIGN KEY (`type_document_id`) REFERENCES `type_document` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_document_uploaded_by` FOREIGN KEY (`uploaded_by`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `document`
--

LOCK TABLES `document` WRITE;
/*!40000 ALTER TABLE `document` DISABLE KEYS */;
INSERT INTO `document` VALUES (1,1,NULL,1,'contrat_rakoto.pdf','contrat_rakoto.pdf','/uploads/docs/1/contrat_rakoto.pdf','application/pdf',245000,'2020-01-15',NULL,2,'2026-12-16 06:03:12'),(2,1,NULL,2,'diplome_rakoto.pdf','diplome_rakoto.pdf','/uploads/docs/1/diplome_rakoto.pdf','application/pdf',180000,'2020-01-15',NULL,2,'2026-12-16 06:03:12'),(3,1,NULL,3,'cni_rakoto.pdf','cni_rakoto.pdf','/uploads/docs/1/cni_rakoto.pdf','image/pdf',95000,'2020-01-15',NULL,2,'2026-12-16 06:03:12'),(4,1,NULL,4,'rib_rakoto.pdf','rib_rakoto.pdf','/uploads/docs/1/rib_rakoto.pdf','application/pdf',12000,'2020-01-15',NULL,2,'2026-12-16 06:03:12');
/*!40000 ALTER TABLE `document` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `droit_conge`
--

DROP TABLE IF EXISTS `droit_conge`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `droit_conge` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `type_conge_id` int(10) unsigned NOT NULL,
  `anciennete_min_mois` smallint(5) unsigned NOT NULL DEFAULT 0,
  `jours_par_mois` decimal(4,2) NOT NULL DEFAULT 0.00,
  `jours_max_annuel` decimal(5,2) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_droit_conge_type_anciennete` (`type_conge_id`,`anciennete_min_mois`),
  CONSTRAINT `fk_droit_conge_type` FOREIGN KEY (`type_conge_id`) REFERENCES `type_conge` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `droit_conge`
--

LOCK TABLES `droit_conge` WRITE;
/*!40000 ALTER TABLE `droit_conge` DISABLE KEYS */;
/*!40000 ALTER TABLE `droit_conge` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `encaissement`
--

DROP TABLE IF EXISTS `encaissement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `encaissement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` int(10) unsigned NOT NULL,
  `montant` decimal(14,2) NOT NULL,
  `mode_paiement` enum('VIREMENT','CHEQUE','EMP','CARTE','AUTRE') NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `date_encaissement` date NOT NULL,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ec_client` (`client_id`),
  KEY `idx_ec_date` (`date_encaissement`),
  KEY `fk_ec_user` (`utilisateur_id`),
  CONSTRAINT `fk_ec_client` FOREIGN KEY (`client_id`) REFERENCES `client` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ec_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `encaissement`
--

LOCK TABLES `encaissement` WRITE;
/*!40000 ALTER TABLE `encaissement` DISABLE KEYS */;
INSERT INTO `encaissement` VALUES (1,1,2000000.00,'VIREMENT','VIR-CLT-2026-001','2026-02-20',7,'2026-12-16 06:03:12'),(2,1,1600000.00,'VIREMENT','VIR-CLT-2026-002','2026-02-25',7,'2026-12-16 06:03:12');
/*!40000 ALTER TABLE `encaissement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `encaissement_affectation`
--

DROP TABLE IF EXISTS `encaissement_affectation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `encaissement_affectation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `encaissement_id` int(10) unsigned NOT NULL,
  `facture_client_id` int(10) unsigned NOT NULL,
  `montant_applique` decimal(14,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ec_affect` (`encaissement_id`,`facture_client_id`),
  KEY `idx_ec_encaissement` (`encaissement_id`),
  KEY `fk_ec_facture` (`facture_client_id`),
  CONSTRAINT `fk_ec_encaissement` FOREIGN KEY (`encaissement_id`) REFERENCES `encaissement` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_ec_facture` FOREIGN KEY (`facture_client_id`) REFERENCES `facture_client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `encaissement_affectation`
--

LOCK TABLES `encaissement_affectation` WRITE;
/*!40000 ALTER TABLE `encaissement_affectation` DISABLE KEYS */;
INSERT INTO `encaissement_affectation` VALUES (1,1,1,2000000.00,'2026-12-16 06:03:12'),(2,2,1,1600000.00,'2026-12-16 06:03:12');
/*!40000 ALTER TABLE `encaissement_affectation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `engagement_budgetaire`
--

DROP TABLE IF EXISTS `engagement_budgetaire`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `engagement_budgetaire` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bon_commande_id` int(10) unsigned NOT NULL,
  `demande_achat_id` int(10) unsigned NOT NULL,
  `departement_id` int(10) unsigned NOT NULL,
  `montant_engage` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_restant` decimal(14,2) NOT NULL DEFAULT 0.00,
  `annee` smallint(5) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_engagement` (`bon_commande_id`),
  KEY `idx_eng_da` (`demande_achat_id`),
  KEY `fk_eng_dept` (`departement_id`),
  CONSTRAINT `fk_eng_bc` FOREIGN KEY (`bon_commande_id`) REFERENCES `bon_commande` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eng_da` FOREIGN KEY (`demande_achat_id`) REFERENCES `demande_achat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_eng_dept` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `engagement_budgetaire`
--

LOCK TABLES `engagement_budgetaire` WRITE;
/*!40000 ALTER TABLE `engagement_budgetaire` DISABLE KEYS */;
INSERT INTO `engagement_budgetaire` VALUES (1,1,1,1,1140000.00,98600000.00,2026,'2026-12-16 06:03:12',NULL),(2,2,2,3,51000000.00,149000000.00,2026,'2026-12-16 06:03:12',NULL),(3,3,4,3,1080000.00,198920000.00,2026,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `engagement_budgetaire` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `entretien`
--

DROP TABLE IF EXISTS `entretien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `entretien` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `candidature_id` int(10) unsigned NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'RH',
  `date_entretien` datetime NOT NULL,
  `lieu` varchar(190) NOT NULL,
  `commentaire` text DEFAULT NULL,
  `statut_id` int(10) unsigned NOT NULL,
  `intervieweur_id` int(10) unsigned DEFAULT NULL,
  `note` decimal(4,2) DEFAULT NULL,
  `reponse_candidat` enum('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
  `motif_reponse` varchar(255) DEFAULT NULL,
  `date_reponse` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_entretien_candidature` (`candidature_id`),
  KEY `idx_entretien_date` (`date_entretien`),
  KEY `idx_entretien_statut` (`statut_id`),
  KEY `fk_entretien_intervieweur` (`intervieweur_id`),
  CONSTRAINT `fk_entretien_candidature` FOREIGN KEY (`candidature_id`) REFERENCES `candidature` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_entretien_intervieweur` FOREIGN KEY (`intervieweur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_entretien_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_entretien` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_entretien_note` CHECK (`note` is null or `note` >= 0 and `note` <= 20)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `entretien`
--

LOCK TABLES `entretien` WRITE;
/*!40000 ALTER TABLE `entretien` DISABLE KEYS */;
INSERT INTO `entretien` VALUES (1,1,'RH','2026-12-20 09:30:00','Salle RH — 2e étage','Premier entretien de motivation.',1,2,NULL,'en_attente',NULL,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `entretien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `evaluation_candidat`
--

DROP TABLE IF EXISTS `evaluation_candidat`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `evaluation_candidat` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `candidature_id` int(10) unsigned NOT NULL,
  `entretien_id` int(10) unsigned DEFAULT NULL,
  `note` decimal(4,2) NOT NULL,
  `appreciation` text DEFAULT NULL,
  `decision` enum('retenu','refuse','reserve') NOT NULL DEFAULT 'reserve',
  `evaluateur_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_evaluation_candidature` (`candidature_id`),
  KEY `idx_evaluation_entretien` (`entretien_id`),
  KEY `fk_evaluation_utilisateur` (`evaluateur_id`),
  CONSTRAINT `fk_evaluation_candidature` FOREIGN KEY (`candidature_id`) REFERENCES `candidature` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_evaluation_entretien` FOREIGN KEY (`entretien_id`) REFERENCES `entretien` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_evaluation_utilisateur` FOREIGN KEY (`evaluateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_evaluation_note` CHECK (`note` >= 0 and `note` <= 20)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `evaluation_candidat`
--

LOCK TABLES `evaluation_candidat` WRITE;
/*!40000 ALTER TABLE `evaluation_candidat` DISABLE KEYS */;
/*!40000 ALTER TABLE `evaluation_candidat` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facture_client`
--

DROP TABLE IF EXISTS `facture_client`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facture_client` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `client_id` int(10) unsigned NOT NULL,
  `commande_client_id` int(10) unsigned DEFAULT NULL,
  `livraison_client_id` int(10) unsigned DEFAULT NULL,
  `reference` varchar(50) NOT NULL,
  `date_facture` date NOT NULL,
  `date_echeance` date NOT NULL,
  `montant_ht` decimal(14,2) NOT NULL DEFAULT 0.00,
  `taux_tva` decimal(5,2) NOT NULL DEFAULT 20.00,
  `montant_tva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_ttc` decimal(14,2) NOT NULL DEFAULT 0.00,
  `statut` enum('BROUILLON','EMITTEE','PARTIELLEMENT_PAYEE','PAYEE','EN_RETARD','ANNULEE') DEFAULT 'BROUILLON',
  `utilisateur_id` int(10) unsigned NOT NULL,
  `commentaire` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `idx_fc_client` (`client_id`),
  KEY `fk_fc_cc` (`commande_client_id`),
  KEY `fk_fc_lc` (`livraison_client_id`),
  KEY `fk_fc_user` (`utilisateur_id`),
  CONSTRAINT `fk_fc_cc` FOREIGN KEY (`commande_client_id`) REFERENCES `commande_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_fc_client` FOREIGN KEY (`client_id`) REFERENCES `client` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fc_lc` FOREIGN KEY (`livraison_client_id`) REFERENCES `livraison_client` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_fc_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facture_client`
--

LOCK TABLES `facture_client` WRITE;
/*!40000 ALTER TABLE `facture_client` DISABLE KEYS */;
INSERT INTO `facture_client` VALUES (1,1,1,1,'FC-2026-001','2026-02-11','2026-03-13',3000000.00,20.00,600000.00,3600000.00,'PAYEE',8,NULL,'2026-12-16 06:03:12','2026-12-16 06:03:12');
/*!40000 ALTER TABLE `facture_client` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facture_client_ligne`
--

DROP TABLE IF EXISTS `facture_client_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facture_client_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `facture_client_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite` int(10) unsigned NOT NULL,
  `prix_unitaire` decimal(14,2) NOT NULL,
  `remise_pourcent` decimal(5,2) DEFAULT 0.00,
  `montant_ligne` decimal(14,2) NOT NULL,
  `taux_tva_fige` decimal(5,2) NOT NULL DEFAULT 20.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fcl_fc` (`facture_client_id`),
  KEY `fk_fcl_article` (`article_id`),
  CONSTRAINT `fk_fcl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fcl_fc` FOREIGN KEY (`facture_client_id`) REFERENCES `facture_client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facture_client_ligne`
--

LOCK TABLES `facture_client_ligne` WRITE;
/*!40000 ALTER TABLE `facture_client_ligne` DISABLE KEYS */;
INSERT INTO `facture_client_ligne` VALUES (1,1,4,6,500000.00,0.00,3000000.00,20.00,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `facture_client_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facture_fournisseur`
--

DROP TABLE IF EXISTS `facture_fournisseur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facture_fournisseur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `fournisseur_id` int(10) unsigned NOT NULL,
  `bon_commande_id` int(10) unsigned DEFAULT NULL,
  `numero_facture` varchar(50) NOT NULL,
  `date_facture` date NOT NULL,
  `date_echeance` date DEFAULT NULL,
  `taux_tva` decimal(5,2) NOT NULL DEFAULT 20.00,
  `montant_ht` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_tva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_ttc` decimal(14,2) NOT NULL DEFAULT 0.00,
  `statut_validation` enum('EN_ATTENTE','VALIDEE','BLOQUEE','REFUSEE') DEFAULT 'EN_ATTENTE',
  `statut_reglement` enum('À_PAYER','PARTIELLEMENT_PAYEE','SOLDEE','EN_RETARD') DEFAULT 'À_PAYER',
  `commentaire_validation` text DEFAULT NULL,
  `utilisateur_valide` int(10) unsigned DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_ff_fourn_numero` (`fournisseur_id`,`numero_facture`),
  KEY `idx_ff_fourn` (`fournisseur_id`),
  KEY `fk_ff_bc` (`bon_commande_id`),
  KEY `fk_ff_valide` (`utilisateur_valide`),
  CONSTRAINT `fk_ff_bc` FOREIGN KEY (`bon_commande_id`) REFERENCES `bon_commande` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ff_fourn` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseur` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ff_valide` FOREIGN KEY (`utilisateur_valide`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facture_fournisseur`
--

LOCK TABLES `facture_fournisseur` WRITE;
/*!40000 ALTER TABLE `facture_fournisseur` DISABLE KEYS */;
INSERT INTO `facture_fournisseur` VALUES (1,1,1,'FAC-2026-001','2026-02-12','2026-03-14',20.00,570000.00,114000.00,684000.00,'VALIDEE','PARTIELLEMENT_PAYEE','Partiellement validée : 55 ramettes acceptées (522 500 HT + 104 500 TVA = 627 000 TTC). 5 ramettes excédentaires bloquées -> avoir demandé.',7,'2026-02-15 10:00:00','2026-12-16 06:03:12','2026-12-16 06:03:12'),(2,3,2,'FAC-2026-002','2026-01-28','2026-02-27',20.00,42500000.00,8500000.00,51000000.00,'VALIDEE','À_PAYER','Facture conforme au BC et à la réception (50 PC livrés = 50 facturés)',NULL,NULL,'2026-12-16 06:03:12',NULL),(3,4,3,'FAC-2026-003','2026-02-16','2026-03-18',20.00,900000.00,180000.00,1080000.00,'VALIDEE','À_PAYER',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(4,2,NULL,'FAC-2026-004','2026-02-01','2026-03-03',20.00,166667.00,33333.00,200000.00,'VALIDEE','SOLDEE',NULL,NULL,NULL,'2026-12-16 06:03:12','2026-12-16 06:03:12'),(5,2,NULL,'FAC-2026-005','2026-02-10','2026-03-12',20.00,83333.00,16667.00,100000.00,'VALIDEE','SOLDEE',NULL,NULL,NULL,'2026-12-16 06:03:12','2026-12-16 06:03:12');
/*!40000 ALTER TABLE `facture_fournisseur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `facture_ligne`
--

DROP TABLE IF EXISTS `facture_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `facture_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `facture_fournisseur_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite` int(10) unsigned NOT NULL,
  `prix_unitaire` decimal(14,2) NOT NULL,
  `remise_pourcent` decimal(5,2) DEFAULT 0.00,
  `montant_ligne` decimal(14,2) NOT NULL,
  `taux_tva_fige` decimal(5,2) NOT NULL DEFAULT 20.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_fl_ff` (`facture_fournisseur_id`),
  KEY `fk_fl_article` (`article_id`),
  CONSTRAINT `fk_fl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_fl_ff` FOREIGN KEY (`facture_fournisseur_id`) REFERENCES `facture_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `facture_ligne`
--

LOCK TABLES `facture_ligne` WRITE;
/*!40000 ALTER TABLE `facture_ligne` DISABLE KEYS */;
INSERT INTO `facture_ligne` VALUES (1,1,1,60,9500.00,0.00,570000.00,20.00,'2026-12-16 06:03:12',NULL),(2,2,4,50,850000.00,0.00,42500000.00,20.00,'2026-12-16 06:03:12',NULL),(3,3,5,5,180000.00,0.00,900000.00,20.00,'2026-12-16 06:03:12',NULL),(4,4,2,1000,167.00,0.00,167000.00,20.00,'2026-12-16 06:03:12',NULL),(5,5,3,100,833.00,0.00,83333.00,20.00,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `facture_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `fournisseur`
--

DROP TABLE IF EXISTS `fournisseur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `fournisseur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `contact` varchar(100) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `telephone` varchar(20) DEFAULT NULL,
  `adresse` text DEFAULT NULL,
  `delai_paiement_jours` int(10) unsigned DEFAULT 30,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  `distance_km` decimal(6,2) DEFAULT NULL,
  `conditions_paiement` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_fournisseur_actif` (`actif`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fournisseur`
--

LOCK TABLES `fournisseur` WRITE;
/*!40000 ALTER TABLE `fournisseur` DISABLE KEYS */;
INSERT INTO `fournisseur` VALUES (1,'BUREAUMATIK','Jean RAKOTO','contact@bureautik.mg','034 12 345 67','Zone Industrielle Forello, Antananarivo',30,1,'2026-12-16 06:03:11',NULL,NULL,NULL),(2,'PAPETERIE MADA','Marie RASOA','achats@papeterie-mada.mg','034 11 222 33','Lot II K 45, Antananarivo',45,1,'2026-12-16 06:03:11',NULL,NULL,NULL),(3,'INFORMATIQUE PRO','Paul RANDRIA','commercial@info-pro.mg','032 99 88 77','Immeuble Galaxy, Andraharo',30,1,'2026-12-16 06:03:11',NULL,NULL,NULL),(4,'EQUIPEMENT BUREAU','Luc RABE','ventes@equip-bureau.mg','033 44 55 66','Zone Franche, Toamasina',60,1,'2026-12-16 06:03:11',NULL,NULL,NULL),(5,'CONSOMMABLES EXPRESS','Sarah ANDRIA','commandes@conso-express.mg','034 77 88 99','Ankorondrano, Antananarivo',15,1,'2026-12-16 06:03:11',NULL,NULL,NULL);
/*!40000 ALTER TABLE `fournisseur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historique_carriere`
--

DROP TABLE IF EXISTS `historique_carriere`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historique_carriere` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `type_evenement` enum('embauche','affectation','promotion','augmentation','sortie','autre') NOT NULL DEFAULT 'autre',
  `date_evenement` date NOT NULL,
  `ancien_poste_id` int(10) unsigned DEFAULT NULL,
  `nouveau_poste_id` int(10) unsigned DEFAULT NULL,
  `ancien_departement_id` int(10) unsigned DEFAULT NULL,
  `nouveau_departement_id` int(10) unsigned DEFAULT NULL,
  `ancien_salaire` decimal(14,2) DEFAULT NULL,
  `nouveau_salaire` decimal(14,2) DEFAULT NULL,
  `commentaire` varchar(255) DEFAULT NULL,
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_historique_carriere_salarie` (`salarie_id`),
  KEY `idx_historique_carriere_date` (`date_evenement`),
  KEY `fk_historique_carriere_ancien_poste` (`ancien_poste_id`),
  KEY `fk_historique_carriere_nouveau_poste` (`nouveau_poste_id`),
  KEY `fk_historique_carriere_ancien_departement` (`ancien_departement_id`),
  KEY `fk_historique_carriere_nouveau_departement` (`nouveau_departement_id`),
  KEY `fk_historique_carriere_utilisateur` (`created_by`),
  CONSTRAINT `fk_historique_carriere_ancien_departement` FOREIGN KEY (`ancien_departement_id`) REFERENCES `departement` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_carriere_ancien_poste` FOREIGN KEY (`ancien_poste_id`) REFERENCES `poste` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_carriere_nouveau_departement` FOREIGN KEY (`nouveau_departement_id`) REFERENCES `departement` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_carriere_nouveau_poste` FOREIGN KEY (`nouveau_poste_id`) REFERENCES `poste` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_carriere_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_carriere_utilisateur` FOREIGN KEY (`created_by`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historique_carriere`
--

LOCK TABLES `historique_carriere` WRITE;
/*!40000 ALTER TABLE `historique_carriere` DISABLE KEYS */;
INSERT INTO `historique_carriere` VALUES (1,1,'embauche','2020-01-15',NULL,1,NULL,1,NULL,5000000.00,'Embauche initiale',1,'2026-12-16 06:03:12'),(2,2,'embauche','2021-03-01',NULL,2,NULL,2,NULL,2000000.00,'Embauche initiale',1,'2026-12-16 06:03:12'),(3,3,'embauche','2022-06-01',NULL,4,NULL,3,NULL,2500000.00,'Embauche initiale',1,'2026-12-16 06:03:12'),(4,4,'embauche','2024-09-01',NULL,5,NULL,3,NULL,600000.00,'Embauche initiale',3,'2026-12-16 06:03:12');
/*!40000 ALTER TABLE `historique_carriere` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historique_da`
--

DROP TABLE IF EXISTS `historique_da`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historique_da` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demande_achat_id` int(10) unsigned NOT NULL,
  `ancien_statut` varchar(50) NOT NULL,
  `nouveau_statut` varchar(50) NOT NULL,
  `changement_par` int(10) unsigned NOT NULL,
  `motif_code` varchar(50) DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `date_changement` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_hda_da` (`demande_achat_id`),
  KEY `fk_hda_utilisateur` (`changement_par`),
  CONSTRAINT `fk_hda_da` FOREIGN KEY (`demande_achat_id`) REFERENCES `demande_achat` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_hda_utilisateur` FOREIGN KEY (`changement_par`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=15 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historique_da`
--

LOCK TABLES `historique_da` WRITE;
/*!40000 ALTER TABLE `historique_da` DISABLE KEYS */;
INSERT INTO `historique_da` VALUES (1,1,'Brouillon','Soumis',4,'soumission','DA soumise pour validation','2026-12-16 06:03:12'),(2,1,'Soumis','En attente validation N1',3,'validation_n1','En attente validation manager IT','2026-12-16 06:03:12'),(3,1,'En attente validation N1','En attente validation N2',3,'validation_n2','Validé par manager IT','2026-12-16 06:03:12'),(4,1,'En attente validation N2','Approuvé',7,'validation_finance','Budget validé par finance','2026-12-16 06:03:12'),(5,1,'Approuvé','En attente stock',5,'verif_stock','Vérification stock magasinier','2026-12-16 06:03:12'),(6,1,'En attente stock','En attente consultation',5,'consultation','Stock insuffisant - consultation lancée','2026-12-16 06:03:12'),(7,1,'En attente consultation','Choix en validation',3,'choix_fournisseur','Offre B retenue','2026-12-16 06:03:12'),(8,1,'Choix en validation','Choix validé',1,'validation_dg','DG valide choix fournisseur','2026-12-16 06:03:12'),(9,1,'Choix validé','BC Brouillon',3,'bc_cree','BC créé par acheteur','2026-12-16 06:03:12'),(10,1,'BC Brouillon','BC Approuvé',7,'validation_finance_bc','Engagement budgétaire validé','2026-12-16 06:03:12'),(11,1,'BC Approuvé','BC Envoyé',3,'bc_envoye','BC envoyé au fournisseur','2026-12-16 06:03:12'),(12,1,'BC Envoyé','Reçu partiel',6,'reception_partielle','Réception 1 : 60 reçus, 55 acceptés, 5 refusés','2026-12-16 06:03:12'),(13,1,'Reçu partiel','Reçu partiel',6,'reception_complement','Réception 2 : 40 reçus, 40 acceptés','2026-12-16 06:03:12'),(14,1,'Reçu partiel','Reçu',6,'reception_complete','Réception complète - BC clôturé','2026-12-16 06:03:12');
/*!40000 ALTER TABLE `historique_da` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historique_statut_besoin`
--

DROP TABLE IF EXISTS `historique_statut_besoin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historique_statut_besoin` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `besoin_id` int(10) unsigned NOT NULL,
  `statut_id` int(10) unsigned NOT NULL,
  `utilisateur_id` int(10) unsigned DEFAULT NULL,
  `commentaire` varchar(255) DEFAULT NULL,
  `date_changement` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_historique_besoin` (`besoin_id`),
  KEY `idx_historique_besoin_statut` (`statut_id`),
  KEY `fk_historique_besoin_utilisateur` (`utilisateur_id`),
  CONSTRAINT `fk_historique_besoin` FOREIGN KEY (`besoin_id`) REFERENCES `besoin` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_besoin_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_besoin` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_besoin_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historique_statut_besoin`
--

LOCK TABLES `historique_statut_besoin` WRITE;
/*!40000 ALTER TABLE `historique_statut_besoin` DISABLE KEYS */;
INSERT INTO `historique_statut_besoin` VALUES (1,1,1,3,'Besoin soumis, en attente validation RH','2026-01-10 09:00:00'),(2,1,2,2,'Décision RH : validé. Finance : accepté.','2026-01-11 10:00:00'),(3,1,3,1,'Décision finale DG : Validé','2026-01-12 11:00:00'),(4,2,1,3,'Besoin soumis, en attente validation RH','2026-02-10 09:00:00'),(5,3,1,3,'Besoin soumis, en attente validation RH','2026-02-12 09:00:00'),(6,3,2,2,'Décision RH : validé. Finance : accepté.','2026-02-13 10:00:00');
/*!40000 ALTER TABLE `historique_statut_besoin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historique_statut_candidature`
--

DROP TABLE IF EXISTS `historique_statut_candidature`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historique_statut_candidature` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `candidature_id` int(10) unsigned NOT NULL,
  `statut_id` int(10) unsigned NOT NULL,
  `utilisateur_id` int(10) unsigned DEFAULT NULL,
  `commentaire` varchar(255) DEFAULT NULL,
  `date_changement` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_historique_candidature` (`candidature_id`),
  KEY `fk_historique_candidature_statut` (`statut_id`),
  KEY `fk_historique_candidature_utilisateur` (`utilisateur_id`),
  CONSTRAINT `fk_historique_candidature` FOREIGN KEY (`candidature_id`) REFERENCES `candidature` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_candidature_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_candidature` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_candidature_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historique_statut_candidature`
--

LOCK TABLES `historique_statut_candidature` WRITE;
/*!40000 ALTER TABLE `historique_statut_candidature` DISABLE KEYS */;
INSERT INTO `historique_statut_candidature` VALUES (1,1,1,5,'Candidature déposée.','2026-02-05 14:30:00'),(2,1,3,2,'Entretien planifié avec le candidat.','2026-12-08 10:00:00');
/*!40000 ALTER TABLE `historique_statut_candidature` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `historique_statut_conge`
--

DROP TABLE IF EXISTS `historique_statut_conge`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `historique_statut_conge` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demande_conge_id` int(10) unsigned NOT NULL,
  `statut_id` int(10) unsigned NOT NULL,
  `utilisateur_id` int(10) unsigned DEFAULT NULL,
  `commentaire` varchar(255) DEFAULT NULL,
  `date_changement` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_historique_conge` (`demande_conge_id`),
  KEY `fk_historique_conge_statut` (`statut_id`),
  KEY `fk_historique_conge_utilisateur` (`utilisateur_id`),
  CONSTRAINT `fk_historique_conge` FOREIGN KEY (`demande_conge_id`) REFERENCES `demande_conge` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_conge_statut` FOREIGN KEY (`statut_id`) REFERENCES `statut_conge` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_historique_conge_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `historique_statut_conge`
--

LOCK TABLES `historique_statut_conge` WRITE;
/*!40000 ALTER TABLE `historique_statut_conge` DISABLE KEYS */;
INSERT INTO `historique_statut_conge` VALUES (1,1,1,4,'Demande soumise','2026-02-15 10:00:00'),(2,1,2,3,'Validé par manager','2026-02-16 09:00:00'),(3,1,3,2,'Accepté par RH','2026-02-17 10:00:00'),(4,2,1,4,'Demande soumise','2026-02-19 14:00:00'),(5,2,3,3,'Validé par manager','2026-02-20 09:00:00');
/*!40000 ALTER TABLE `historique_statut_conge` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventaire`
--

DROP TABLE IF EXISTS `inventaire`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventaire` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `magasin_id` int(10) unsigned NOT NULL,
  `date_inventaire` date NOT NULL,
  `statut` enum('EN_COURS','TERMINE','APPROUVE') DEFAULT 'EN_COURS',
  `commentaire` text DEFAULT NULL,
  `aveugle` tinyint(1) NOT NULL DEFAULT 0,
  `cree_par` int(10) unsigned NOT NULL,
  `approuve_par` int(10) unsigned DEFAULT NULL,
  `date_approbation` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_inv_magasin` (`magasin_id`),
  KEY `fk_inv_cree_par` (`cree_par`),
  KEY `fk_inv_approuve_par` (`approuve_par`),
  CONSTRAINT `fk_inv_approuve_par` FOREIGN KEY (`approuve_par`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_cree_par` FOREIGN KEY (`cree_par`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_inv_magasin` FOREIGN KEY (`magasin_id`) REFERENCES `magasin` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventaire`
--

LOCK TABLES `inventaire` WRITE;
/*!40000 ALTER TABLE `inventaire` DISABLE KEYS */;
INSERT INTO `inventaire` VALUES (1,1,'2026-02-20','APPROUVE','Inventaire mensuel février - comptage à l\'aveugle',1,6,7,'2026-02-21 10:00:00','2026-12-16 06:03:12',NULL),(2,1,'2026-03-15','EN_COURS','Inventaire mars - en cours de comptage',0,6,NULL,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `inventaire` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `inventaire_ligne`
--

DROP TABLE IF EXISTS `inventaire_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `inventaire_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `inventaire_id` int(10) unsigned NOT NULL,
  `magasin_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite_physique` int(10) unsigned NOT NULL,
  `quantite_theorique` int(10) unsigned NOT NULL DEFAULT 0,
  `ecart` int(11) NOT NULL DEFAULT 0,
  `motif_ecart` varchar(255) DEFAULT NULL,
  `action_quarantaine` enum('LIBERER','RETOUR_FOURNISSEUR','REBUT') DEFAULT NULL,
  `valide_par` int(10) unsigned DEFAULT NULL,
  `date_validation` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_il_inventaire` (`inventaire_id`),
  KEY `fk_il_article` (`article_id`),
  KEY `fk_il_magasin` (`magasin_id`),
  CONSTRAINT `fk_il_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_il_inventaire` FOREIGN KEY (`inventaire_id`) REFERENCES `inventaire` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_il_magasin` FOREIGN KEY (`magasin_id`) REFERENCES `magasin` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `inventaire_ligne`
--

LOCK TABLES `inventaire_ligne` WRITE;
/*!40000 ALTER TABLE `inventaire_ligne` DISABLE KEYS */;
INSERT INTO `inventaire_ligne` VALUES (1,1,1,1,195,200,-5,'Perte probable (vol ou casse non signalée)','REBUT',7,'2026-02-21 10:00:00','2026-12-16 06:03:12',NULL),(2,1,1,2,498,500,-2,'Casse mineure non signalée','REBUT',7,'2026-02-21 10:00:00','2026-12-16 06:03:12',NULL),(3,1,1,5,22,20,2,'Réception non enregistrée détectée','LIBERER',7,'2026-02-21 10:00:00','2026-12-16 06:03:12',NULL),(4,1,1,4,70,70,0,NULL,NULL,7,'2026-02-21 10:00:00','2026-12-16 06:03:12',NULL),(5,2,1,1,195,200,-5,'En cours de vérification',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(6,2,1,2,500,500,0,NULL,NULL,NULL,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `inventaire_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `jour_ferie`
--

DROP TABLE IF EXISTS `jour_ferie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `jour_ferie` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `jour` date NOT NULL,
  `libelle` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_jour_ferie_jour` (`jour`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jour_ferie`
--

LOCK TABLES `jour_ferie` WRITE;
/*!40000 ALTER TABLE `jour_ferie` DISABLE KEYS */;
/*!40000 ALTER TABLE `jour_ferie` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `langue`
--

DROP TABLE IF EXISTS `langue`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `langue` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_langue_libelle` (`libelle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `langue`
--

LOCK TABLES `langue` WRITE;
/*!40000 ALTER TABLE `langue` DISABLE KEYS */;
/*!40000 ALTER TABLE `langue` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `livraison_client`
--

DROP TABLE IF EXISTS `livraison_client`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `livraison_client` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `commande_client_id` int(10) unsigned NOT NULL,
  `reference` varchar(50) NOT NULL,
  `date_livraison` date NOT NULL,
  `transporteur` varchar(100) DEFAULT NULL,
  `reference_transport` varchar(100) DEFAULT NULL,
  `statut` enum('BROUILLON','EXPEDIEE','LIVREE','RETOUR') DEFAULT 'BROUILLON',
  `utilisateur_id` int(10) unsigned NOT NULL,
  `commentaire` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `idx_lc_cc` (`commande_client_id`),
  KEY `fk_lc_user` (`utilisateur_id`),
  CONSTRAINT `fk_lc_cc` FOREIGN KEY (`commande_client_id`) REFERENCES `commande_client` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_lc_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `livraison_client`
--

LOCK TABLES `livraison_client` WRITE;
/*!40000 ALTER TABLE `livraison_client` DISABLE KEYS */;
INSERT INTO `livraison_client` VALUES (1,1,'LC-2026-001','2026-02-10','Transporteur Express','TRK-20260210-001','LIVREE',6,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `livraison_client` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `livraison_client_ligne`
--

DROP TABLE IF EXISTS `livraison_client_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `livraison_client_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `livraison_client_id` int(10) unsigned NOT NULL,
  `commande_client_ligne_id` int(10) unsigned NOT NULL,
  `quantite_livree` int(10) unsigned NOT NULL,
  `quantite_retour` int(10) unsigned NOT NULL DEFAULT 0,
  `etat` enum('CONFORME','ABIME','MANQUANT') DEFAULT 'CONFORME',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_lcl_lc` (`livraison_client_id`),
  KEY `fk_lcl_cl` (`commande_client_ligne_id`),
  CONSTRAINT `fk_lcl_cl` FOREIGN KEY (`commande_client_ligne_id`) REFERENCES `commande_client_ligne` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_lcl_lc` FOREIGN KEY (`livraison_client_id`) REFERENCES `livraison_client` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `livraison_client_ligne`
--

LOCK TABLES `livraison_client_ligne` WRITE;
/*!40000 ALTER TABLE `livraison_client_ligne` DISABLE KEYS */;
INSERT INTO `livraison_client_ligne` VALUES (1,1,1,6,0,'CONFORME','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `livraison_client_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `magasin`
--

DROP TABLE IF EXISTS `magasin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `magasin` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(20) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `emplacement` varchar(100) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `code` (`code`),
  UNIQUE KEY `uk_mag_code` (`code`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `magasin`
--

LOCK TABLES `magasin` WRITE;
/*!40000 ALTER TABLE `magasin` DISABLE KEYS */;
INSERT INTO `magasin` VALUES (1,'MAG-PRINC','Magasin Principal','Bâtiment A - Rez-de-chaussée',1,'2026-12-16 06:03:11',NULL),(2,'MAG-SEC','Magasin Secondaire','Bâtiment B - Étage 1',1,'2026-12-16 06:03:11',NULL),(3,'MAG-RETOUR','Magasin Retours/Quarantaine','Bâtiment A - Sous-sol',1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `magasin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `motif_annulation`
--

DROP TABLE IF EXISTS `motif_annulation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `motif_annulation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(50) NOT NULL,
  `motif` varchar(255) NOT NULL,
  `code_court` varchar(50) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_motif_code` (`document_type`,`code_court`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `motif_annulation`
--

LOCK TABLES `motif_annulation` WRITE;
/*!40000 ALTER TABLE `motif_annulation` DISABLE KEYS */;
INSERT INTO `motif_annulation` VALUES (1,'demande_achat','Montant supérieur au seuil DG','seuil_dg',1,'2026-12-16 06:03:11'),(2,'demande_achat','Insuffisance budgétaire','budget_insuffisant',1,'2026-12-16 06:03:11'),(3,'demande_achat','Demande non justifiée','non_justifie',1,'2026-12-16 06:03:11'),(4,'demande_achat','Produit en stock disponible','stock_disponible',1,'2026-12-16 06:03:11');
/*!40000 ALTER TABLE `motif_annulation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `mouvement_stock`
--

DROP TABLE IF EXISTS `mouvement_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `mouvement_stock` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `produit_id` int(10) unsigned NOT NULL,
  `magasin_id` int(10) unsigned NOT NULL,
  `type_mouvement` enum('Entrée','Sortie','Ajustement') NOT NULL,
  `quantite` int(11) NOT NULL,
  `lot_id` int(10) unsigned DEFAULT NULL,
  `source_type` enum('DEMANDE_ACHAT','BON_COMMANDE','RECEPTION','INVENTAIRE','AJUSTEMENT','RETOUR_FOURNISSEUR','RETOUR_CLIENT','LIVRAISON_CLIENT','TRANSFERT','REBUT','LIBERATION_QUARANTAINE') NOT NULL,
  `source_id` int(10) unsigned NOT NULL,
  `source_ligne_id` int(10) unsigned NOT NULL,
  `quantite_signalee` int(10) unsigned NOT NULL,
  `date_mouvement` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_mouv_unique` (`type_mouvement`,`source_type`,`source_id`,`source_ligne_id`),
  KEY `idx_ms_produit` (`produit_id`),
  KEY `idx_ms_date` (`date_mouvement`),
  KEY `fk_ms_magasin` (`magasin_id`),
  KEY `fk_ms_lot` (`lot_id`),
  CONSTRAINT `fk_ms_article` FOREIGN KEY (`produit_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ms_lot` FOREIGN KEY (`lot_id`) REFERENCES `stock_lot` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ms_magasin` FOREIGN KEY (`magasin_id`) REFERENCES `magasin` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=17 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mouvement_stock`
--

LOCK TABLES `mouvement_stock` WRITE;
/*!40000 ALTER TABLE `mouvement_stock` DISABLE KEYS */;
INSERT INTO `mouvement_stock` VALUES (1,1,1,'Entrée',55,1,'RECEPTION',1,1,55,'2026-02-10 10:00:00'),(2,1,1,'Ajustement',-5,5,'RECEPTION',1,1,5,'2026-02-10 10:00:00'),(3,1,1,'Entrée',40,1,'RECEPTION',2,2,40,'2026-02-20 10:00:00'),(4,4,1,'Entrée',50,6,'RECEPTION',3,3,50,'2026-01-27 10:00:00'),(5,5,1,'Entrée',15,7,'RECEPTION',4,4,15,'2026-02-15 10:00:00'),(6,1,1,'Sortie',5,5,'RETOUR_FOURNISSEUR',1,1,5,'2026-02-15 10:00:00'),(7,4,1,'Sortie',6,8,'LIVRAISON_CLIENT',1,1,6,'2026-02-10 10:00:00'),(10,1,1,'Ajustement',-5,1,'INVENTAIRE',1,1,5,'2026-02-21 10:00:00'),(11,2,1,'Ajustement',-2,2,'INVENTAIRE',1,2,2,'2026-02-21 10:00:00'),(12,5,1,'Ajustement',2,3,'INVENTAIRE',1,3,2,'2026-02-21 10:00:00'),(13,1,1,'Sortie',10,1,'TRANSFERT',1,1,10,'2026-02-25 10:00:00'),(14,1,2,'Entrée',10,1,'TRANSFERT',1,1,10,'2026-02-25 10:00:00'),(15,2,1,'Ajustement',-3,2,'REBUT',1,1,3,'2026-02-28 10:00:00');
/*!40000 ALTER TABLE `mouvement_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `niveau`
--

DROP TABLE IF EXISTS `niveau`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `niveau` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_niveau_libelle` (`libelle`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `niveau`
--

LOCK TABLES `niveau` WRITE;
/*!40000 ALTER TABLE `niveau` DISABLE KEYS */;
/*!40000 ALTER TABLE `niveau` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `notification`
--

DROP TABLE IF EXISTS `notification`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `notification` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `message` varchar(255) NOT NULL,
  `lien` varchar(255) DEFAULT NULL,
  `lu` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_notification_utilisateur` (`utilisateur_id`),
  KEY `idx_notification_lu` (`lu`),
  KEY `idx_notification_date` (`created_at`),
  CONSTRAINT `fk_notification_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `notification`
--

LOCK TABLES `notification` WRITE;
/*!40000 ALTER TABLE `notification` DISABLE KEYS */;
INSERT INTO `notification` VALUES (1,2,'Nouvelle candidature #1 reçue.','candidatures/1',0,'2026-02-05 14:30:00'),(2,3,'Votre besoin #1 a été accepté par le DG.','besoins/1',0,'2026-01-12 11:00:00'),(3,4,'Votre congé #1 a été validé par votre manager.','conges/1',0,'2026-02-16 09:00:00'),(4,3,'Besoin #2 en attente de votre validation RH.','besoins/2',0,'2026-02-10 09:00:00'),(5,7,'Facture #1 bloquée : écart quantité détecté.','facture/controle/1',0,'2026-02-12 10:00:00');
/*!40000 ALTER TABLE `notification` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `offre_fournisseur`
--

DROP TABLE IF EXISTS `offre_fournisseur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `offre_fournisseur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `consultation_id` int(10) unsigned NOT NULL,
  `fournisseur_id` int(10) unsigned NOT NULL,
  `delai_livraison` int(10) unsigned NOT NULL,
  `delai_paiement` int(10) unsigned NOT NULL,
  `conditions` text DEFAULT NULL,
  `qualite` enum('STANDARD','SUP','PREMIUM') DEFAULT 'STANDARD',
  `fichier_proforma` varchar(255) DEFAULT NULL,
  `statut` enum('SOUMIS','ANALYSE','CHOISI','REJETE') DEFAULT 'SOUMIS',
  `score_comparatif` decimal(10,2) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_of_fourn_cons` (`consultation_id`,`fournisseur_id`),
  KEY `idx_of_cons` (`consultation_id`),
  KEY `fk_of_fourn` (`fournisseur_id`),
  CONSTRAINT `fk_of_cons` FOREIGN KEY (`consultation_id`) REFERENCES `consultation` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_of_fourn` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `offre_fournisseur`
--

LOCK TABLES `offre_fournisseur` WRITE;
/*!40000 ALTER TABLE `offre_fournisseur` DISABLE KEYS */;
INSERT INTO `offre_fournisseur` VALUES (1,1,2,2,30,'Livraison express possible','STANDARD',NULL,'ANALYSE',85.50,'2026-12-16 06:03:12',NULL),(2,1,1,10,15,'Paiement à 15j seulement','STANDARD',NULL,'ANALYSE',92.00,'2026-12-16 06:03:12',NULL),(3,1,4,5,30,'Qualité premium','SUP',NULL,'ANALYSE',78.00,'2026-12-16 06:03:12',NULL),(4,2,3,2,30,'Livraison express 48h','PREMIUM',NULL,'ANALYSE',NULL,'2026-12-16 06:03:12',NULL),(5,2,4,10,30,'Paiement 30j','STANDARD',NULL,'ANALYSE',NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `offre_fournisseur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `offre_ligne`
--

DROP TABLE IF EXISTS `offre_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `offre_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `offre_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `da_ligne_id` int(10) unsigned DEFAULT NULL,
  `prix_unitaire` decimal(14,2) NOT NULL,
  `quantite_offre` int(10) unsigned NOT NULL,
  `remise_pourcent` decimal(5,2) DEFAULT 0.00,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_ol_offre` (`offre_id`),
  KEY `fk_ol_article` (`article_id`),
  KEY `fk_ol_da_ligne` (`da_ligne_id`),
  CONSTRAINT `fk_ol_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_ol_da_ligne` FOREIGN KEY (`da_ligne_id`) REFERENCES `demande_achat_ligne` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_ol_offre` FOREIGN KEY (`offre_id`) REFERENCES `offre_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `offre_ligne`
--

LOCK TABLES `offre_ligne` WRITE;
/*!40000 ALTER TABLE `offre_ligne` DISABLE KEYS */;
INSERT INTO `offre_ligne` VALUES (1,1,1,1,10000.00,100,0.00,'2026-12-16 06:03:12',NULL),(2,2,1,1,9500.00,100,0.00,'2026-12-16 06:03:12',NULL),(3,3,1,1,9800.00,100,0.00,'2026-12-16 06:03:12',NULL),(4,4,4,2,850000.00,50,0.00,'2026-12-16 06:03:12',NULL),(5,5,4,2,800000.00,50,0.00,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `offre_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onboarding`
--

DROP TABLE IF EXISTS `onboarding`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `onboarding` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `contrat_id` int(10) unsigned DEFAULT NULL,
  `statut` enum('a_faire','en_cours','termine') NOT NULL DEFAULT 'a_faire',
  `date_debut` date DEFAULT NULL,
  `date_fin` date DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_onboarding_salarie` (`salarie_id`),
  KEY `fk_onboarding_contrat` (`contrat_id`),
  CONSTRAINT `fk_onboarding_contrat` FOREIGN KEY (`contrat_id`) REFERENCES `contrat` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_onboarding_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onboarding`
--

LOCK TABLES `onboarding` WRITE;
/*!40000 ALTER TABLE `onboarding` DISABLE KEYS */;
/*!40000 ALTER TABLE `onboarding` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `onboarding_tache`
--

DROP TABLE IF EXISTS `onboarding_tache`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `onboarding_tache` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `onboarding_id` int(10) unsigned NOT NULL,
  `libelle` varchar(150) NOT NULL,
  `description` text DEFAULT NULL,
  `responsable_id` int(10) unsigned DEFAULT NULL,
  `date_echeance` date DEFAULT NULL,
  `statut` enum('a_faire','en_cours','terminee') NOT NULL DEFAULT 'a_faire',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_onboarding_tache_onboarding` (`onboarding_id`),
  KEY `fk_onboarding_tache_responsable` (`responsable_id`),
  CONSTRAINT `fk_onboarding_tache_onboarding` FOREIGN KEY (`onboarding_id`) REFERENCES `onboarding` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_onboarding_tache_responsable` FOREIGN KEY (`responsable_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `onboarding_tache`
--

LOCK TABLES `onboarding_tache` WRITE;
/*!40000 ALTER TABLE `onboarding_tache` DISABLE KEYS */;
/*!40000 ALTER TABLE `onboarding_tache` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paiement`
--

DROP TABLE IF EXISTS `paiement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paiement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `fournisseur_id` int(10) unsigned NOT NULL,
  `montant` decimal(14,2) NOT NULL,
  `mode_paiement` enum('VIREMENT','CHEQUE','EMP','CARTE','AUTRE') NOT NULL,
  `reference` varchar(100) DEFAULT NULL,
  `date_paiement` date NOT NULL,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_pa_fourn` (`fournisseur_id`),
  KEY `idx_pa_date` (`date_paiement`),
  KEY `fk_pa_user` (`utilisateur_id`),
  CONSTRAINT `fk_pa_fourn` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseur` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_pa_user` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paiement`
--

LOCK TABLES `paiement` WRITE;
/*!40000 ALTER TABLE `paiement` DISABLE KEYS */;
INSERT INTO `paiement` VALUES (1,2,300000.00,'VIREMENT','VIR-2026-001','2026-02-20',7,'2026-12-16 06:03:12');
/*!40000 ALTER TABLE `paiement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `paiement_affectation`
--

DROP TABLE IF EXISTS `paiement_affectation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `paiement_affectation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `paiement_id` int(10) unsigned NOT NULL,
  `facture_fournisseur_id` int(10) unsigned NOT NULL,
  `montant_applique` decimal(14,2) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pa_affect` (`paiement_id`,`facture_fournisseur_id`),
  KEY `idx_pa_paiement` (`paiement_id`),
  KEY `fk_pa_facture` (`facture_fournisseur_id`),
  CONSTRAINT `fk_pa_facture` FOREIGN KEY (`facture_fournisseur_id`) REFERENCES `facture_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_pa_paiement` FOREIGN KEY (`paiement_id`) REFERENCES `paiement` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `paiement_affectation`
--

LOCK TABLES `paiement_affectation` WRITE;
/*!40000 ALTER TABLE `paiement_affectation` DISABLE KEYS */;
INSERT INTO `paiement_affectation` VALUES (1,1,4,200000.00,'2026-12-16 06:03:12'),(2,1,5,100000.00,'2026-12-16 06:03:12');
/*!40000 ALTER TABLE `paiement_affectation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permission_action`
--

DROP TABLE IF EXISTS `permission_action`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permission_action` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permission_action_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permission_action`
--

LOCK TABLES `permission_action` WRITE;
/*!40000 ALTER TABLE `permission_action` DISABLE KEYS */;
/*!40000 ALTER TABLE `permission_action` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `permission_module`
--

DROP TABLE IF EXISTS `permission_module`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `permission_module` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `code` varchar(50) NOT NULL,
  `libelle` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_permission_module_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `permission_module`
--

LOCK TABLES `permission_module` WRITE;
/*!40000 ALTER TABLE `permission_module` DISABLE KEYS */;
/*!40000 ALTER TABLE `permission_module` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `planning_salarie`
--

DROP TABLE IF EXISTS `planning_salarie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `planning_salarie` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `jour` date NOT NULL,
  `heure_debut` time DEFAULT NULL,
  `heure_fin` time DEFAULT NULL,
  `type` enum('travail','repos','conge','ferie') NOT NULL DEFAULT 'travail',
  `commentaire` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_planning_salarie_jour` (`salarie_id`,`jour`),
  KEY `idx_planning_jour` (`jour`),
  CONSTRAINT `fk_planning_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `planning_salarie`
--

LOCK TABLES `planning_salarie` WRITE;
/*!40000 ALTER TABLE `planning_salarie` DISABLE KEYS */;
/*!40000 ALTER TABLE `planning_salarie` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `pointage`
--

DROP TABLE IF EXISTS `pointage`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `pointage` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `jour` date NOT NULL,
  `heure_entree` datetime DEFAULT NULL,
  `heure_sortie` datetime DEFAULT NULL,
  `minutes_travaillees` smallint(5) unsigned NOT NULL DEFAULT 0,
  `minutes_sup` smallint(5) unsigned NOT NULL DEFAULT 0,
  `statut` enum('present','retard','absent','incomplet') NOT NULL DEFAULT 'incomplet',
  `commentaire` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_pointage_salarie_jour` (`salarie_id`,`jour`),
  KEY `idx_pointage_jour` (`jour`),
  KEY `idx_pointage_statut` (`statut`),
  CONSTRAINT `fk_pointage_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `pointage`
--

LOCK TABLES `pointage` WRITE;
/*!40000 ALTER TABLE `pointage` DISABLE KEYS */;
INSERT INTO `pointage` VALUES (1,4,'2026-02-10','2026-02-10 08:00:00','2026-02-10 17:00:00',0,0,'present','Journée normale','2026-12-16 06:03:12',NULL),(2,4,'2026-02-11','2026-02-11 08:15:00','2026-02-11 17:00:00',0,0,'retard','Retard 15min - transport','2026-12-16 06:03:12',NULL),(3,4,'2026-02-12','2026-02-12 08:00:00','2026-02-12 16:30:00',0,0,'present','Rendez-vous médical','2026-12-16 06:03:12',NULL),(4,3,'2026-02-10','2026-02-10 08:00:00','2026-02-10 18:00:00',0,0,'present','Projet urgent','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `pointage` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `poste`
--

DROP TABLE IF EXISTS `poste`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `poste` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `departement_id` int(10) unsigned NOT NULL,
  `libelle` varchar(100) NOT NULL,
  `salaire_base` decimal(14,2) NOT NULL,
  `salaire_max` decimal(14,2) NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_poste_departement` (`departement_id`),
  KEY `idx_poste_actif` (`actif`),
  CONSTRAINT `fk_poste_departement` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_poste_fourchette` CHECK (`salaire_max` >= `salaire_base`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `poste`
--

LOCK TABLES `poste` WRITE;
/*!40000 ALTER TABLE `poste` DISABLE KEYS */;
INSERT INTO `poste` VALUES (1,1,'Directeur général',5000000.00,8000000.00,1,'2026-12-16 06:03:11',NULL),(2,2,'Responsable RH',1500000.00,2500000.00,1,'2026-12-16 06:03:11',NULL),(3,2,'Assistant RH',600000.00,900000.00,1,'2026-12-16 06:03:11',NULL),(4,3,'Acheteur senior',1200000.00,2000000.00,1,'2026-12-16 06:03:11',NULL),(5,3,'Acheteur junior',700000.00,1200000.00,1,'2026-12-16 06:03:11',NULL),(6,4,'Responsable stock',1000000.00,1800000.00,1,'2026-12-16 06:03:11',NULL),(7,4,'Magasinier',500000.00,900000.00,1,'2026-12-16 06:03:11',NULL),(8,5,'Responsable finance',1800000.00,3000000.00,1,'2026-12-16 06:03:11',NULL),(9,5,'Comptable fournisseurs',800000.00,1500000.00,1,'2026-12-16 06:03:11',NULL),(10,6,'Commercial senior',1000000.00,2000000.00,1,'2026-12-16 06:03:11',NULL),(11,6,'Commercial junior',600000.00,1200000.00,1,'2026-12-16 06:03:11',NULL),(12,7,'Admin système',1000000.00,1800000.00,1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `poste` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proforma`
--

DROP TABLE IF EXISTS `proforma`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proforma` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `demande_achat_id` int(10) unsigned NOT NULL,
  `fournisseur_id` int(10) unsigned NOT NULL,
  `reference_fournisseur` varchar(100) DEFAULT NULL,
  `date_proforma` date DEFAULT NULL,
  `delai_paiement` int(10) unsigned DEFAULT NULL,
  `conditions_paiement` varchar(255) DEFAULT NULL,
  `conditions` text DEFAULT NULL,
  `montant_ht` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_tva` decimal(14,2) NOT NULL DEFAULT 0.00,
  `montant_ttc` decimal(14,2) NOT NULL DEFAULT 0.00,
  `statut` varchar(30) NOT NULL DEFAULT 'EN_ATTENTE',
  `urgence` tinyint(1) NOT NULL DEFAULT 0,
  `notes_analyse` text DEFAULT NULL,
  `score_comparatif` decimal(10,2) DEFAULT NULL,
  `est_choisi` tinyint(1) NOT NULL DEFAULT 0,
  `choisi_par` int(10) unsigned DEFAULT NULL,
  `date_choix` datetime DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_proforma_da` (`demande_achat_id`),
  KEY `idx_proforma_fournisseur` (`fournisseur_id`),
  KEY `idx_proforma_statut` (`statut`),
  KEY `fk_proforma_choisi_par` (`choisi_par`),
  CONSTRAINT `fk_proforma_choisi_par` FOREIGN KEY (`choisi_par`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_proforma_da` FOREIGN KEY (`demande_achat_id`) REFERENCES `demande_achat` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_proforma_fournisseur` FOREIGN KEY (`fournisseur_id`) REFERENCES `fournisseur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proforma`
--

LOCK TABLES `proforma` WRITE;
/*!40000 ALTER TABLE `proforma` DISABLE KEYS */;
/*!40000 ALTER TABLE `proforma` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proposition_element`
--

DROP TABLE IF EXISTS `proposition_element`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proposition_element` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `proposition_id` int(10) unsigned NOT NULL,
  `code` varchar(40) NOT NULL,
  `libelle` varchar(150) NOT NULL,
  `valeur_proposee` varchar(190) NOT NULL,
  `reponse` enum('en_attente','oui','non') NOT NULL DEFAULT 'en_attente',
  `contre_valeur` varchar(190) DEFAULT NULL,
  `motif_candidat` varchar(255) DEFAULT NULL,
  `statut` enum('propose','accepte','contre_proposition','contre_validee','contre_refusee') NOT NULL DEFAULT 'propose',
  `valeur_finale` varchar(190) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_proposition_element_code` (`proposition_id`,`code`),
  KEY `idx_proposition_element_statut` (`statut`),
  CONSTRAINT `fk_proposition_element_proposition` FOREIGN KEY (`proposition_id`) REFERENCES `proposition_embauche` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proposition_element`
--

LOCK TABLES `proposition_element` WRITE;
/*!40000 ALTER TABLE `proposition_element` DISABLE KEYS */;
/*!40000 ALTER TABLE `proposition_element` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `proposition_embauche`
--

DROP TABLE IF EXISTS `proposition_embauche`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `proposition_embauche` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `candidature_id` int(10) unsigned NOT NULL,
  `statut` enum('en_cours','en_attente','confirmable','confirmee','abandonnee') NOT NULL DEFAULT 'en_cours',
  `created_by` int(10) unsigned DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_envoi` datetime DEFAULT NULL,
  `date_confirmation` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_proposition_embauche_candidature` (`candidature_id`),
  KEY `idx_proposition_embauche_statut` (`statut`),
  KEY `idx_proposition_embauche_envoi` (`date_envoi`),
  KEY `fk_proposition_embauche_createur` (`created_by`),
  CONSTRAINT `fk_proposition_embauche_candidature` FOREIGN KEY (`candidature_id`) REFERENCES `candidature` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_proposition_embauche_createur` FOREIGN KEY (`created_by`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `proposition_embauche`
--

LOCK TABLES `proposition_embauche` WRITE;
/*!40000 ALTER TABLE `proposition_embauche` DISABLE KEYS */;
/*!40000 ALTER TABLE `proposition_embauche` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `rapprochement_ecart`
--

DROP TABLE IF EXISTS `rapprochement_ecart`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `rapprochement_ecart` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `facture_fournisseur_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned DEFAULT NULL,
  `ecart_quantite` int(11) NOT NULL DEFAULT 0,
  `ecart_montant` decimal(14,2) NOT NULL DEFAULT 0.00,
  `motif_bloque` varchar(255) DEFAULT NULL,
  `decision` varchar(50) DEFAULT NULL,
  `decider_par` int(10) unsigned DEFAULT NULL,
  `date_decision` datetime DEFAULT NULL,
  `commentaire` text DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_re_ff` (`facture_fournisseur_id`),
  KEY `fk_re_decider` (`decider_par`),
  CONSTRAINT `fk_re_decider` FOREIGN KEY (`decider_par`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_re_ff` FOREIGN KEY (`facture_fournisseur_id`) REFERENCES `facture_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `rapprochement_ecart`
--

LOCK TABLES `rapprochement_ecart` WRITE;
/*!40000 ALTER TABLE `rapprochement_ecart` DISABLE KEYS */;
INSERT INTO `rapprochement_ecart` VALUES (1,1,1,5,57000.00,'Excédent de facturation : 5 ramettes facturées non acceptées (reçues 60, acceptées 55). Montant écarts : 47 500 HT + 9 500 TVA = 57 000 TTC','PARTIEL',7,'2026-02-15 10:00:00','Exception motivée : 55 ramettes acceptées validées (55 × 9 500 = 522 500 HT). Avoir demandé pour 5 ramettes excédentaires (57 000 TTC).','2026-12-16 06:03:12','2026-12-16 06:03:12');
/*!40000 ALTER TABLE `rapprochement_ecart` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception`
--

DROP TABLE IF EXISTS `reception`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bon_commande_id` int(10) unsigned NOT NULL,
  `numero_bl_fournisseur` varchar(50) DEFAULT NULL,
  `date_reception` datetime NOT NULL,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `statut` enum('CONFORME','PBM','RECU_PARTIAL','CLOTURE') DEFAULT 'CONFORME',
  `commentaire_reception` text DEFAULT NULL,
  `cloture_manuelle` tinyint(1) NOT NULL DEFAULT 0,
  `motif_cloture` text DEFAULT NULL,
  `cloture_par` int(10) unsigned DEFAULT NULL,
  `date_cloture` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rec_bc` (`bon_commande_id`),
  CONSTRAINT `fk_rec_bc` FOREIGN KEY (`bon_commande_id`) REFERENCES `bon_commande` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception`
--

LOCK TABLES `reception` WRITE;
/*!40000 ALTER TABLE `reception` DISABLE KEYS */;
INSERT INTO `reception` VALUES (1,1,'BL-2026-001','2026-02-10 10:00:00',6,'PBM','5 ramettes abîmées (coins cornés) - refusées',0,NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(2,1,'BL-2026-002','2026-02-20 10:00:00',6,'CONFORME','Complément livraison - 40 ramettes conformes',0,NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(3,2,'BL-2026-003','2026-01-27 10:00:00',6,'CONFORME','50 PC livrés conformes - livraison express 48h respectée',0,NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(4,3,'BL-2026-004','2026-02-15 10:00:00',6,'CONFORME','5 écrans livrés conformes',0,NULL,NULL,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `reception` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reception_ligne`
--

DROP TABLE IF EXISTS `reception_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reception_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reception_id` int(10) unsigned NOT NULL,
  `bon_commande_ligne_id` int(10) unsigned NOT NULL,
  `quantite_recue` int(10) unsigned NOT NULL,
  `quantite_acceptee` int(10) unsigned NOT NULL,
  `quantite_refusee` int(10) unsigned NOT NULL,
  `motif_refus` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rl_rec` (`reception_id`),
  KEY `fk_rl_bcl` (`bon_commande_ligne_id`),
  CONSTRAINT `fk_rl_bcl` FOREIGN KEY (`bon_commande_ligne_id`) REFERENCES `bon_commande_ligne` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rl_rec` FOREIGN KEY (`reception_id`) REFERENCES `reception` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reception_ligne`
--

LOCK TABLES `reception_ligne` WRITE;
/*!40000 ALTER TABLE `reception_ligne` DISABLE KEYS */;
INSERT INTO `reception_ligne` VALUES (1,1,1,60,55,5,'Coins cornés - qualité insuffisante','2026-12-16 06:03:12',NULL),(2,2,1,40,40,0,NULL,'2026-12-16 06:03:12',NULL),(3,3,2,50,50,0,NULL,'2026-12-16 06:03:12',NULL),(4,4,3,5,5,0,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `reception_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reclamation`
--

DROP TABLE IF EXISTS `reclamation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reclamation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `bc_id` int(10) unsigned NOT NULL,
  `bc_ligne_id` int(10) unsigned NOT NULL,
  `reception_ligne_id` int(10) unsigned DEFAULT NULL,
  `type` enum('MALA_QUALITE','DOMMAGE','RETARD','AUTRE') NOT NULL,
  `commentaire` text NOT NULL,
  `statut` enum('OUVERTE','EN_COURS','CLOTUREE') DEFAULT 'OUVERTE',
  `motif_retour_fournisseur` text DEFAULT NULL,
  `date_creation` datetime NOT NULL DEFAULT current_timestamp(),
  `date_cloture` datetime DEFAULT NULL,
  `cloture_par` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rec_bc` (`bc_id`),
  KEY `fk_rec_bcl` (`bc_ligne_id`),
  KEY `fk_rec_rl` (`reception_ligne_id`),
  KEY `fk_rec_cloture` (`cloture_par`),
  CONSTRAINT `fk_rec_bcl` FOREIGN KEY (`bc_ligne_id`) REFERENCES `bon_commande_ligne` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_rec_cloture` FOREIGN KEY (`cloture_par`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_rec_rl` FOREIGN KEY (`reception_ligne_id`) REFERENCES `reception_ligne` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_recl_bc` FOREIGN KEY (`bc_id`) REFERENCES `bon_commande` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reclamation`
--

LOCK TABLES `reclamation` WRITE;
/*!40000 ALTER TABLE `reclamation` DISABLE KEYS */;
INSERT INTO `reclamation` VALUES (1,1,1,1,'MALA_QUALITE','5 ramettes avec coins cornés - papier inutilisable pour imprimante','OUVERTE','Demande remplacement 5 ramettes','2026-12-16 06:03:12',NULL,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `reclamation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `regime_travail`
--

DROP TABLE IF EXISTS `regime_travail`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `regime_travail` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(80) NOT NULL,
  `heures_hebdomadaires` decimal(5,2) NOT NULL DEFAULT 40.00,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_regime_travail_libelle` (`libelle`),
  CONSTRAINT `chk_regime_heures` CHECK (`heures_hebdomadaires` > 0 and `heures_hebdomadaires` <= 60)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `regime_travail`
--

LOCK TABLES `regime_travail` WRITE;
/*!40000 ALTER TABLE `regime_travail` DISABLE KEYS */;
INSERT INTO `regime_travail` VALUES (1,'Temps plein (40h/semaine)',40.00,1),(2,'Temps partiel (20h/semaine)',20.00,1);
/*!40000 ALTER TABLE `regime_travail` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `reservation_stock`
--

DROP TABLE IF EXISTS `reservation_stock`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `reservation_stock` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `stock_lot_id` int(10) unsigned NOT NULL,
  `demande_achat_ligne_id` int(10) unsigned DEFAULT NULL,
  `quantite_reservee` int(10) unsigned NOT NULL,
  `date_reservation` datetime NOT NULL,
  `date_expiration_reservation` date DEFAULT NULL,
  `utilisateur_id` int(10) unsigned DEFAULT NULL,
  `statut` enum('ACTIVE','EXPIREE','LIBEREE') DEFAULT 'ACTIVE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rs_lot` (`stock_lot_id`),
  KEY `fk_rs_dal` (`demande_achat_ligne_id`),
  CONSTRAINT `fk_rs_dal` FOREIGN KEY (`demande_achat_ligne_id`) REFERENCES `demande_achat_ligne` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_rs_lot` FOREIGN KEY (`stock_lot_id`) REFERENCES `stock_lot` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `reservation_stock`
--

LOCK TABLES `reservation_stock` WRITE;
/*!40000 ALTER TABLE `reservation_stock` DISABLE KEYS */;
INSERT INTO `reservation_stock` VALUES (1,3,4,10,'2026-02-01 10:00:00','2026-02-28',5,'ACTIVE','2026-12-16 06:03:12','2026-12-16 06:03:12'),(2,8,NULL,10,'2026-02-10 10:00:00','2026-02-20',8,'ACTIVE','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `reservation_stock` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `retour_fournisseur`
--

DROP TABLE IF EXISTS `retour_fournisseur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `retour_fournisseur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `reclamation_id` int(10) unsigned NOT NULL,
  `reception_ligne_id` int(10) unsigned DEFAULT NULL,
  `date_retour` datetime NOT NULL,
  `motif_retour` varchar(255) NOT NULL,
  `statut` enum('EN_COURS','RECU','TRAITE') DEFAULT 'EN_COURS',
  `avoir_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rf_recl` (`reclamation_id`),
  KEY `fk_rf_rl` (`reception_ligne_id`),
  KEY `fk_rf_avoir` (`avoir_id`),
  CONSTRAINT `fk_rf_avoir` FOREIGN KEY (`avoir_id`) REFERENCES `avoir_fournisseur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_rf_recl` FOREIGN KEY (`reclamation_id`) REFERENCES `reclamation` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_rf_rl` FOREIGN KEY (`reception_ligne_id`) REFERENCES `reception_ligne` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `retour_fournisseur`
--

LOCK TABLES `retour_fournisseur` WRITE;
/*!40000 ALTER TABLE `retour_fournisseur` DISABLE KEYS */;
INSERT INTO `retour_fournisseur` VALUES (1,1,1,'2026-02-15 10:00:00','Retour 5 ramettes abîmées - remplacement demandé','EN_COURS',NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `retour_fournisseur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `retour_fournisseur_ligne`
--

DROP TABLE IF EXISTS `retour_fournisseur_ligne`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `retour_fournisseur_ligne` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `retour_id` int(10) unsigned NOT NULL,
  `article_id` int(10) unsigned NOT NULL,
  `quantite_retournee` int(10) unsigned NOT NULL,
  `motif_etat` varchar(100) DEFAULT NULL,
  `etat_final` enum('REPARABLE','RECYCLABLE','DECHET') DEFAULT 'REPARABLE',
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `idx_rfl_retour` (`retour_id`),
  KEY `fk_rfl_article` (`article_id`),
  CONSTRAINT `fk_rfl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_rfl_retour` FOREIGN KEY (`retour_id`) REFERENCES `retour_fournisseur` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `retour_fournisseur_ligne`
--

LOCK TABLES `retour_fournisseur_ligne` WRITE;
/*!40000 ALTER TABLE `retour_fournisseur_ligne` DISABLE KEYS */;
INSERT INTO `retour_fournisseur_ligne` VALUES (1,1,1,5,'Coins cornés - papier inutilisable','DECHET','2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `retour_fournisseur_ligne` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role`
--

DROP TABLE IF EXISTS `role`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role`
--

LOCK TABLES `role` WRITE;
/*!40000 ALTER TABLE `role` DISABLE KEYS */;
INSERT INTO `role` VALUES (1,'dg','Direction générale — tous les droits',1,'2026-12-16 06:03:11'),(2,'rh','Ressources humaines — gestion RH',1,'2026-12-16 06:03:11'),(3,'manager','Manager d\'équipe — validation équipe',1,'2026-12-16 06:03:11'),(4,'employe','Employé — ses propres données',1,'2026-12-16 06:03:11'),(5,'acheteur','Acheteur — service achats',1,'2026-12-16 06:03:11'),(6,'magasinier','Magasinier — stock, réceptions, inventaires',1,'2026-12-16 06:03:11'),(7,'finance','Finance — validation, paiements, factures',1,'2026-12-16 06:03:11'),(8,'commercial','Commercial — ventes, clients, devis',1,'2026-12-16 06:03:11');
/*!40000 ALTER TABLE `role` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `role_permission`
--

DROP TABLE IF EXISTS `role_permission`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `role_permission` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `role_id` int(10) unsigned NOT NULL,
  `module` varchar(50) NOT NULL,
  `action` varchar(50) NOT NULL,
  `portee` enum('tout','equipe','soi') NOT NULL DEFAULT 'soi',
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_role_permission` (`role_id`,`module`,`action`),
  KEY `idx_role_permission_module` (`module`,`action`),
  CONSTRAINT `fk_role_permission_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=105 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `role_permission`
--

LOCK TABLES `role_permission` WRITE;
/*!40000 ALTER TABLE `role_permission` DISABLE KEYS */;
INSERT INTO `role_permission` VALUES (1,1,'achats','creer','tout',1,'2026-12-16 06:03:11',NULL),(2,1,'achats','lire','tout',1,'2026-12-16 06:03:11',NULL),(3,1,'achats','modifier','tout',1,'2026-12-16 06:03:11',NULL),(4,1,'achats','supprimer','tout',1,'2026-12-16 06:03:11',NULL),(5,1,'achats','valider','tout',1,'2026-12-16 06:03:11',NULL),(6,1,'stock','creer','tout',1,'2026-12-16 06:03:11',NULL),(7,1,'stock','lire','tout',1,'2026-12-16 06:03:11',NULL),(8,1,'stock','modifier','tout',1,'2026-12-16 06:03:11',NULL),(9,1,'stock','supprimer','tout',1,'2026-12-16 06:03:11',NULL),(10,1,'stock','inventaire','tout',1,'2026-12-16 06:03:11',NULL),(11,1,'finance','creer','tout',1,'2026-12-16 06:03:11',NULL),(12,1,'finance','lire','tout',1,'2026-12-16 06:03:11',NULL),(13,1,'finance','modifier','tout',1,'2026-12-16 06:03:11',NULL),(14,1,'finance','valider','tout',1,'2026-12-16 06:03:11',NULL),(15,1,'finance','paiement','tout',1,'2026-12-16 06:03:11',NULL),(16,1,'finance','avoir','tout',1,'2026-12-16 06:03:11',NULL),(17,1,'finance','budget','tout',1,'2026-12-16 06:03:11',NULL),(18,1,'ventes','creer','tout',1,'2026-12-16 06:03:11',NULL),(19,1,'ventes','lire','tout',1,'2026-12-16 06:03:11',NULL),(20,1,'ventes','modifier','tout',1,'2026-12-16 06:03:11',NULL),(21,1,'ventes','valider','tout',1,'2026-12-16 06:03:11',NULL),(22,1,'rh','creer','tout',1,'2026-12-16 06:03:11',NULL),(23,1,'rh','lire','tout',1,'2026-12-16 06:03:11',NULL),(24,1,'rh','modifier','tout',1,'2026-12-16 06:03:11',NULL),(25,1,'rh','valider','tout',1,'2026-12-16 06:03:11',NULL),(26,1,'admin','creer','tout',1,'2026-12-16 06:03:11',NULL),(27,1,'admin','lire','tout',1,'2026-12-16 06:03:11',NULL),(28,1,'admin','modifier','tout',1,'2026-12-16 06:03:11',NULL),(29,7,'finance','creer','equipe',1,'2026-12-16 06:03:11',NULL),(30,7,'finance','lire','tout',1,'2026-12-16 06:03:11',NULL),(31,7,'finance','modifier','equipe',1,'2026-12-16 06:03:11',NULL),(32,7,'finance','valider','equipe',1,'2026-12-16 06:03:11',NULL),(33,7,'finance','paiement','equipe',1,'2026-12-16 06:03:11',NULL),(34,7,'finance','avoir','equipe',1,'2026-12-16 06:03:11',NULL),(35,7,'finance','budget','equipe',1,'2026-12-16 06:03:11',NULL),(36,7,'finance','rapprochement','equipe',1,'2026-12-16 06:03:11',NULL),(37,7,'achats','lire','tout',1,'2026-12-16 06:03:11',NULL),(38,7,'achats','valider','equipe',1,'2026-12-16 06:03:11',NULL),(39,7,'achats','avoir','equipe',1,'2026-12-16 06:03:11',NULL),(40,7,'stock','lire','equipe',1,'2026-12-16 06:03:11',NULL),(41,7,'ventes','lire','tout',1,'2026-12-16 06:03:11',NULL),(42,3,'achats','creer','equipe',1,'2026-12-16 06:03:11',NULL),(43,3,'achats','lire','equipe',1,'2026-12-16 06:03:11','2026-12-16 06:03:11'),(44,3,'achats','modifier','equipe',1,'2026-12-16 06:03:11',NULL),(45,3,'achats','valider','equipe',1,'2026-12-16 06:03:11',NULL),(46,3,'achats','suivre','equipe',1,'2026-12-16 06:03:11',NULL),(47,3,'stock','lire','equipe',1,'2026-12-16 06:03:11',NULL),(48,3,'stock','reception','equipe',1,'2026-12-16 06:03:11',NULL),(49,3,'finance','lire','equipe',1,'2026-12-16 06:03:11',NULL),(50,3,'ventes','lire','tout',1,'2026-12-16 06:03:11',NULL),(51,6,'stock','creer','equipe',1,'2026-12-16 06:03:11',NULL),(52,6,'stock','lire','tout',1,'2026-12-16 06:03:11',NULL),(53,6,'stock','modifier','equipe',1,'2026-12-16 06:03:11',NULL),(54,6,'stock','inventaire','equipe',1,'2026-12-16 06:03:11',NULL),(55,6,'stock','reception','equipe',1,'2026-12-16 06:03:11',NULL),(56,6,'stock','transfert','equipe',1,'2026-12-16 06:03:11',NULL),(57,6,'stock','retour','equipe',1,'2026-12-16 06:03:11',NULL),(58,6,'achats','lire','equipe',1,'2026-12-16 06:03:11',NULL),(59,6,'achats','reception','equipe',1,'2026-12-16 06:03:11',NULL),(60,6,'achats','retour','equipe',1,'2026-12-16 06:03:11',NULL),(61,6,'finance','lire','soi',1,'2026-12-16 06:03:11',NULL),(62,8,'ventes','creer','equipe',1,'2026-12-16 06:03:11',NULL),(63,8,'ventes','lire','tout',1,'2026-12-16 06:03:11',NULL),(64,8,'ventes','modifier','equipe',1,'2026-12-16 06:03:11',NULL),(65,8,'ventes','devis','equipe',1,'2026-12-16 06:03:11',NULL),(66,8,'ventes','commande','equipe',1,'2026-12-16 06:03:11',NULL),(67,8,'ventes','livraison','equipe',1,'2026-12-16 06:03:11',NULL),(68,8,'ventes','facture','equipe',1,'2026-12-16 06:03:11',NULL),(69,8,'ventes','encaissement','equipe',1,'2026-12-16 06:03:11',NULL),(70,8,'client','creer','equipe',1,'2026-12-16 06:03:11',NULL),(71,8,'client','lire','tout',1,'2026-12-16 06:03:11',NULL),(72,8,'client','modifier','equipe',1,'2026-12-16 06:03:11',NULL),(73,8,'stock','lire','soi',1,'2026-12-16 06:03:11',NULL),(74,8,'achats','lire','soi',1,'2026-12-16 06:03:11',NULL),(75,3,'achats','approuver','equipe',1,'2026-12-16 06:03:11',NULL),(76,3,'rh','creer','equipe',1,'2026-12-16 06:03:11',NULL),(77,3,'rh','lire','equipe',1,'2026-12-16 06:03:11',NULL),(78,3,'rh','modifier','equipe',1,'2026-12-16 06:03:11',NULL),(79,3,'rh','conge','equipe',1,'2026-12-16 06:03:11',NULL),(80,3,'rh','approuver','equipe',1,'2026-12-16 06:03:11',NULL),(85,4,'achats','creer','soi',1,'2026-12-16 06:03:11',NULL),(86,4,'achats','lire','soi',1,'2026-12-16 06:03:11',NULL),(87,4,'achats','suivre','soi',1,'2026-12-16 06:03:11',NULL),(88,4,'rh','creer','soi',1,'2026-12-16 06:03:11',NULL),(89,4,'rh','lire','soi',1,'2026-12-16 06:03:11',NULL),(90,4,'rh','conge','soi',1,'2026-12-16 06:03:11',NULL),(91,4,'ventes','lire','soi',1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `role_permission` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `salarie`
--

DROP TABLE IF EXISTS `salarie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `salarie` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `utilisateur_id` int(10) unsigned NOT NULL,
  `candidature_id` int(10) unsigned DEFAULT NULL,
  `matricule` varchar(30) NOT NULL,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `adresse` varchar(255) DEFAULT NULL,
  `ville` varchar(100) DEFAULT NULL,
  `date_naissance` date DEFAULT NULL,
  `date_embauche` date NOT NULL,
  `date_sortie` date DEFAULT NULL,
  `departement_id` int(10) unsigned NOT NULL,
  `poste_id` int(10) unsigned NOT NULL,
  `manager_id` int(10) unsigned DEFAULT NULL,
  `regime_travail_id` int(10) unsigned NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_salarie_utilisateur` (`utilisateur_id`),
  UNIQUE KEY `uk_salarie_matricule` (`matricule`),
  KEY `idx_salarie_candidature` (`candidature_id`),
  KEY `idx_salarie_departement` (`departement_id`),
  KEY `idx_salarie_poste` (`poste_id`),
  KEY `idx_salarie_manager` (`manager_id`),
  KEY `idx_salarie_actif` (`actif`),
  KEY `fk_salarie_regime` (`regime_travail_id`),
  CONSTRAINT `fk_salarie_candidature` FOREIGN KEY (`candidature_id`) REFERENCES `candidature` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_salarie_departement` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_salarie_manager` FOREIGN KEY (`manager_id`) REFERENCES `salarie` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_salarie_poste` FOREIGN KEY (`poste_id`) REFERENCES `poste` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_salarie_regime` FOREIGN KEY (`regime_travail_id`) REFERENCES `regime_travail` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_salarie_utilisateur` FOREIGN KEY (`utilisateur_id`) REFERENCES `utilisateur` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `salarie`
--

LOCK TABLES `salarie` WRITE;
/*!40000 ALTER TABLE `salarie` DISABLE KEYS */;
INSERT INTO `salarie` VALUES (1,1,NULL,'EMP-TF-0001','Rakoto','Jean','dg@talentflow.mg',NULL,NULL,NULL,NULL,'2020-01-15',NULL,1,1,NULL,1,1,'2026-12-16 06:03:12',NULL),(2,2,NULL,'EMP-TF-0002','Rasoa','Marie','rh@talentflow.mg',NULL,NULL,NULL,NULL,'2021-03-01',NULL,2,2,1,1,1,'2026-12-16 06:03:12',NULL),(3,3,NULL,'EMP-TF-0003','Randria','Paul','acheteur@talentflow.mg',NULL,NULL,NULL,NULL,'2022-06-01',NULL,3,4,1,1,1,'2026-12-16 06:03:12',NULL),(4,4,NULL,'EMP-TF-0004','Rabe','Luc','employe.it@talentflow.mg',NULL,NULL,NULL,NULL,'2024-09-01',NULL,7,12,3,1,1,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `salarie` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seuil_approbation`
--

DROP TABLE IF EXISTS `seuil_approbation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `seuil_approbation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `niveau` int(11) NOT NULL,
  `role_approver` varchar(50) NOT NULL,
  `montant_max` decimal(14,2) NOT NULL,
  `cumulatif` tinyint(1) NOT NULL DEFAULT 0,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_seuil_approbation` (`niveau`,`role_approver`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seuil_approbation`
--

LOCK TABLES `seuil_approbation` WRITE;
/*!40000 ALTER TABLE `seuil_approbation` DISABLE KEYS */;
INSERT INTO `seuil_approbation` VALUES (1,1,'chef_hierarchique',1000000.00,0,1,'2026-12-16 06:03:11',NULL),(2,2,'finance',5000000.00,1,1,'2026-12-16 06:03:11',NULL),(3,3,'dg',999999999.00,1,1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `seuil_approbation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `seuil_consultation`
--

DROP TABLE IF EXISTS `seuil_consultation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `seuil_consultation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(50) NOT NULL,
  `montant_seuil` decimal(14,2) NOT NULL,
  `nb_min_offres` tinyint(3) unsigned NOT NULL DEFAULT 3,
  `nb_max_offres` tinyint(3) unsigned NOT NULL DEFAULT 5,
  `seuil_ecart_prix_pourcent` decimal(5,2) NOT NULL DEFAULT 1.00,
  `seuil_ecart_delai_jours` int(10) unsigned NOT NULL DEFAULT 3,
  `seuil_ecart_paiement_jours` int(10) unsigned NOT NULL DEFAULT 5,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_seuil_consultation` (`document_type`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `seuil_consultation`
--

LOCK TABLES `seuil_consultation` WRITE;
/*!40000 ALTER TABLE `seuil_consultation` DISABLE KEYS */;
INSERT INTO `seuil_consultation` VALUES (1,'demande_achat',100000.00,3,5,1.00,3,5,1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `seuil_consultation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `solde_conge`
--

DROP TABLE IF EXISTS `solde_conge`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `solde_conge` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `type_conge_id` int(10) unsigned NOT NULL,
  `annee` smallint(5) unsigned NOT NULL,
  `jours_acquis` decimal(5,2) NOT NULL DEFAULT 0.00,
  `jours_pris` decimal(5,2) NOT NULL DEFAULT 0.00,
  `dernier_mois_credite` tinyint(3) unsigned NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_solde_conge_salarie_type_annee` (`salarie_id`,`type_conge_id`,`annee`),
  KEY `idx_solde_conge_annee` (`annee`),
  KEY `fk_solde_conge_type` (`type_conge_id`),
  CONSTRAINT `fk_solde_conge_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_solde_conge_type` FOREIGN KEY (`type_conge_id`) REFERENCES `type_conge` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `chk_solde_conge_mois` CHECK (`dernier_mois_credite` between 0 and 12)
) ENGINE=InnoDB AUTO_INCREMENT=21 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `solde_conge`
--

LOCK TABLES `solde_conge` WRITE;
/*!40000 ALTER TABLE `solde_conge` DISABLE KEYS */;
INSERT INTO `solde_conge` VALUES (1,1,1,2026,30.00,0.00,11,'2026-12-16 06:03:12','2026-12-16 06:05:03'),(2,1,2,2026,15.00,0.00,11,'2026-12-16 06:03:12','2026-12-16 06:05:03'),(3,2,1,2026,30.00,0.00,11,'2026-12-16 06:03:12','2026-12-16 06:04:45'),(4,2,2,2026,15.00,0.00,11,'2026-12-16 06:03:12','2026-12-16 06:05:03'),(5,3,1,2026,30.00,0.00,11,'2026-12-16 06:03:12','2026-12-16 06:05:03'),(6,3,2,2026,15.00,2.00,11,'2026-12-16 06:03:12','2026-12-16 06:05:03'),(7,4,1,2026,30.00,0.00,11,'2026-12-16 06:03:12','2026-12-16 06:05:03'),(8,4,2,2026,15.00,0.00,11,'2026-12-16 06:03:12','2026-12-16 06:05:03'),(9,4,3,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(10,4,4,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(11,4,5,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(12,1,3,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(13,1,4,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(14,1,5,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(15,3,3,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(16,3,4,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(17,3,5,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(18,2,3,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(19,2,4,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL),(20,2,5,2026,0.00,0.00,11,'2026-12-16 06:05:03',NULL);
/*!40000 ALTER TABLE `solde_conge` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `statut_besoin`
--

DROP TABLE IF EXISTS `statut_besoin`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `statut_besoin` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_statut_besoin_libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `statut_besoin`
--

LOCK TABLES `statut_besoin` WRITE;
/*!40000 ALTER TABLE `statut_besoin` DISABLE KEYS */;
INSERT INTO `statut_besoin` VALUES (5,'En attente DG'),(1,'En attente RH'),(4,'Refuse'),(3,'Valide'),(2,'Valide RH');
/*!40000 ALTER TABLE `statut_besoin` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `statut_candidature`
--

DROP TABLE IF EXISTS `statut_candidature`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `statut_candidature` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_statut_candidature_libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `statut_candidature`
--

LOCK TABLES `statut_candidature` WRITE;
/*!40000 ALTER TABLE `statut_candidature` DISABLE KEYS */;
INSERT INTO `statut_candidature` VALUES (3,'Entretien'),(2,'Preselectionnee'),(1,'Recue'),(5,'Refusee'),(4,'Retenue');
/*!40000 ALTER TABLE `statut_candidature` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `statut_conge`
--

DROP TABLE IF EXISTS `statut_conge`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `statut_conge` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_statut_conge_libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `statut_conge`
--

LOCK TABLES `statut_conge` WRITE;
/*!40000 ALTER TABLE `statut_conge` DISABLE KEYS */;
INSERT INTO `statut_conge` VALUES (5,'Annule'),(1,'En attente'),(4,'Refuse'),(2,'Valide manager'),(3,'Valide RH');
/*!40000 ALTER TABLE `statut_conge` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `statut_da`
--

DROP TABLE IF EXISTS `statut_da`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `statut_da` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(50) NOT NULL,
  `ordre` int(11) NOT NULL DEFAULT 0,
  `couleur` varchar(7) DEFAULT '#6c757d',
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `statut_da`
--

LOCK TABLES `statut_da` WRITE;
/*!40000 ALTER TABLE `statut_da` DISABLE KEYS */;
INSERT INTO `statut_da` VALUES (1,'Brouillon',1,'#6c757d',1),(2,'Soumis',2,'#007bff',1),(3,'En attente validation N1',3,'#ffc107',1),(4,'En attente validation N2',4,'#fd7e14',1),(5,'En attente validation N3 (DG)',5,'#dc3545',1),(6,'Rejeté',7,'#dc3545',1),(7,'Annulé',8,'#6c757d',1),(8,'En attente stock',9,'#6f42c1',1),(9,'À vérifier',10,'#ffc107',1),(10,'À confirmer',11,'#fd7e14',1),(11,'Attente magasinier',12,'#6f42c1',1),(12,'Satisfaite par stock',13,'#28a745',1),(13,'Achat partiel',14,'#17a2b8',1),(14,'À acheter',15,'#007bff',1),(15,'Commandé',16,'#007bff',1),(16,'En attente consultation',17,'#ffc107',1),(17,'Consultation en cours',18,'#fd7e14',1),(18,'Choix en validation',19,'#dc3545',1),(19,'Choix validé',20,'#28a745',1),(20,'BC Brouillon',21,'#6c757d',1),(21,'BC Approuvé',22,'#007bff',1),(22,'BC Envoyé',23,'#17a2b8',1);
/*!40000 ALTER TABLE `statut_da` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `statut_entretien`
--

DROP TABLE IF EXISTS `statut_entretien`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `statut_entretien` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(80) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_statut_entretien_libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `statut_entretien`
--

LOCK TABLES `statut_entretien` WRITE;
/*!40000 ALTER TABLE `statut_entretien` DISABLE KEYS */;
INSERT INTO `statut_entretien` VALUES (3,'Annule'),(1,'Planifie'),(2,'Realise');
/*!40000 ALTER TABLE `statut_entretien` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `stock_lot`
--

DROP TABLE IF EXISTS `stock_lot`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `stock_lot` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `article_id` int(10) unsigned NOT NULL,
  `magasin_id` int(10) unsigned NOT NULL,
  `numero_lot` varchar(50) NOT NULL,
  `statut` enum('DISPONIBLE','QUARANTAINE','RESERVE') DEFAULT 'DISPONIBLE',
  `quantite` int(10) unsigned NOT NULL DEFAULT 0,
  `date_entree` date NOT NULL,
  `date_sortie_prevue` date DEFAULT NULL,
  `date_expiration` date DEFAULT NULL,
  `motif_quarantaine` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_stock_lot` (`article_id`,`magasin_id`,`numero_lot`),
  KEY `idx_sl_article` (`article_id`),
  KEY `idx_sl_statut` (`statut`),
  KEY `fk_sl_magasin` (`magasin_id`),
  CONSTRAINT `fk_sl_article` FOREIGN KEY (`article_id`) REFERENCES `article` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `fk_sl_magasin` FOREIGN KEY (`magasin_id`) REFERENCES `magasin` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=11 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `stock_lot`
--

LOCK TABLES `stock_lot` WRITE;
/*!40000 ALTER TABLE `stock_lot` DISABLE KEYS */;
INSERT INTO `stock_lot` VALUES (1,1,1,'LOT-RAM-2026-001','DISPONIBLE',200,'2026-01-01',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(2,2,1,'LOT-STYLO-2026-001','DISPONIBLE',500,'2026-01-01',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(3,5,1,'LOT-ECRAN-2026-001','DISPONIBLE',20,'2026-01-01',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(4,4,1,'LOT-PC-2026-001','DISPONIBLE',30,'2026-01-01',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(5,1,1,'LOT-QUAR-2026-001','QUARANTAINE',5,'2026-02-10',NULL,NULL,'5 ramettes refusées réception #1 - coins cornés','2026-12-16 06:03:12','2026-12-16 06:03:12'),(6,4,1,'LOT-PC-2026-002','DISPONIBLE',50,'2026-01-27',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(7,5,1,'LOT-ECRAN-2026-002','DISPONIBLE',15,'2026-02-15',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(8,4,1,'LOT-PC-VENTE-2026-001','DISPONIBLE',20,'2026-01-15',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(9,2,1,'LOT-STYLO-VENTE-2026','DISPONIBLE',200,'2026-01-10',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL),(10,1,1,'LOT-RAM-VENTE-2026','DISPONIBLE',50,'2026-01-10',NULL,NULL,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `stock_lot` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `taux_tva`
--

DROP TABLE IF EXISTS `taux_tva`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `taux_tva` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `taux` decimal(5,2) NOT NULL DEFAULT 20.00,
  `date_debut` date NOT NULL,
  `date_fin` date DEFAULT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_taux_tva_periode` (`date_debut`,`date_fin`),
  KEY `idx_taux_tva_actif` (`actif`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `taux_tva`
--

LOCK TABLES `taux_tva` WRITE;
/*!40000 ALTER TABLE `taux_tva` DISABLE KEYS */;
INSERT INTO `taux_tva` VALUES (1,20.00,'2020-01-01',NULL,1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `taux_tva` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `tolerance_rapprochement`
--

DROP TABLE IF EXISTS `tolerance_rapprochement`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `tolerance_rapprochement` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `document_type` varchar(50) NOT NULL,
  `pourcent_prix` decimal(5,2) NOT NULL DEFAULT 1.00,
  `pourcent_quantite` decimal(5,2) NOT NULL DEFAULT 0.00,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tolerance_rapprochement`
--

LOCK TABLES `tolerance_rapprochement` WRITE;
/*!40000 ALTER TABLE `tolerance_rapprochement` DISABLE KEYS */;
INSERT INTO `tolerance_rapprochement` VALUES (1,'facture_fournisseur',1.00,0.00,1,'2026-12-16 06:03:11',NULL),(2,'facture_client',1.00,0.00,1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `tolerance_rapprochement` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `type_conge`
--

DROP TABLE IF EXISTS `type_conge`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `type_conge` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(80) NOT NULL,
  `jours_max_par_an` decimal(5,2) DEFAULT NULL,
  `justificatif_requis` tinyint(1) NOT NULL DEFAULT 0,
  `couleur` varchar(7) NOT NULL DEFAULT '#3498db',
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_type_conge_libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `type_conge`
--

LOCK TABLES `type_conge` WRITE;
/*!40000 ALTER TABLE `type_conge` DISABLE KEYS */;
INSERT INTO `type_conge` VALUES (1,'Congé payé',30.00,0,'#3498db',1),(2,'Congé maladie',15.00,1,'#e74c3c',1),(3,'Congé sans solde',NULL,0,'#95a5a6',1),(4,'Congé maternité',112.00,1,'#9b59b6',1),(5,'Congé paternité',11.00,1,'#2ecc71',1);
/*!40000 ALTER TABLE `type_conge` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `type_document`
--

DROP TABLE IF EXISTS `type_document`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `type_document` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `libelle` varchar(100) NOT NULL,
  `obligatoire` tinyint(1) NOT NULL DEFAULT 0,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_type_document_libelle` (`libelle`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `type_document`
--

LOCK TABLES `type_document` WRITE;
/*!40000 ALTER TABLE `type_document` DISABLE KEYS */;
INSERT INTO `type_document` VALUES (1,'CIN',1,1),(2,'Diplome',0,1),(3,'CV',0,1),(4,'Contrat',1,1),(5,'RIB',1,1);
/*!40000 ALTER TABLE `type_document` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `utilisateur`
--

DROP TABLE IF EXISTS `utilisateur`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `utilisateur` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `nom` varchar(100) NOT NULL,
  `prenom` varchar(100) NOT NULL DEFAULT '',
  `email` varchar(150) NOT NULL,
  `telephone` varchar(30) DEFAULT NULL,
  `mdp` varchar(255) NOT NULL,
  `role_id` int(10) unsigned NOT NULL,
  `actif` tinyint(1) NOT NULL DEFAULT 1,
  `derniere_connexion` datetime DEFAULT NULL,
  `manager_id` int(10) unsigned DEFAULT NULL,
  `departement_id` int(10) unsigned DEFAULT NULL,
  `poste_id` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_utilisateur_email` (`email`),
  KEY `idx_utilisateur_role` (`role_id`),
  KEY `idx_utilisateur_actif` (`actif`),
  KEY `fk_utilisateur_manager` (`manager_id`),
  KEY `fk_utilisateur_departement` (`departement_id`),
  KEY `fk_utilisateur_poste` (`poste_id`),
  CONSTRAINT `fk_utilisateur_departement` FOREIGN KEY (`departement_id`) REFERENCES `departement` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_utilisateur_manager` FOREIGN KEY (`manager_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_utilisateur_poste` FOREIGN KEY (`poste_id`) REFERENCES `poste` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `fk_utilisateur_role` FOREIGN KEY (`role_id`) REFERENCES `role` (`id`) ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `utilisateur`
--

LOCK TABLES `utilisateur` WRITE;
/*!40000 ALTER TABLE `utilisateur` DISABLE KEYS */;
INSERT INTO `utilisateur` VALUES (1,'Rakoto','Jean','dg@talentflow.mg','034 00 00 001','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',1,1,'2026-12-16 20:47:24',NULL,1,1,'2026-12-16 06:03:11','2026-12-16 23:47:24'),(2,'Rasoa','Marie','rh@talentflow.mg','034 00 00 002','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',2,1,'2026-12-16 03:04:45',1,2,2,'2026-12-16 06:03:11','2026-12-16 06:04:45'),(3,'Randria','Paul','acheteur@talentflow.mg','034 00 00 003','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',3,1,NULL,1,3,4,'2026-12-16 06:03:11',NULL),(4,'Rabe','Luc','employe.it@talentflow.mg','034 00 00 004','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',4,1,NULL,3,7,12,'2026-12-16 06:03:11',NULL),(5,'Andria','Sarah','acheteur2@talentflow.mg','034 00 00 005','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',5,1,NULL,3,3,5,'2026-12-16 06:03:11',NULL),(6,'Rakoto','Pierre','magasinier@talentflow.mg','034 00 00 006','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',6,1,NULL,3,4,7,'2026-12-16 06:03:11',NULL),(7,'Rasoa','Hanta','finance@talentflow.mg','034 00 00 007','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',7,1,NULL,1,5,8,'2026-12-16 06:03:11',NULL),(8,'Rabe','Tiana','commercial@talentflow.mg','034 00 00 008','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',8,1,NULL,1,6,10,'2026-12-16 06:03:11',NULL),(9,'DG','Test','dg@test.mg','034 00 00 009','$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi',1,1,NULL,NULL,1,1,'2026-12-16 06:03:11',NULL);
/*!40000 ALTER TABLE `utilisateur` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Temporary table structure for view `v_echeancier_fournisseurs`
--

DROP TABLE IF EXISTS `v_echeancier_fournisseurs`;
/*!50001 DROP VIEW IF EXISTS `v_echeancier_fournisseurs`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_echeancier_fournisseurs` AS SELECT
 1 AS `periode`,
  1 AS `nb_factures`,
  1 AS `total_ttc`,
  1 AS `total_reste` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_factures_a_payer`
--

DROP TABLE IF EXISTS `v_factures_a_payer`;
/*!50001 DROP VIEW IF EXISTS `v_factures_a_payer`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_factures_a_payer` AS SELECT
 1 AS `id`,
  1 AS `numero_facture`,
  1 AS `date_facture`,
  1 AS `date_echeance`,
  1 AS `montant_ttc`,
  1 AS `statut_reglement`,
  1 AS `fournisseur_nom`,
  1 AS `reste_a_payer`,
  1 AS `jours_retard` */;
SET character_set_client = @saved_cs_client;

--
-- Temporary table structure for view `v_stock_disponible`
--

DROP TABLE IF EXISTS `v_stock_disponible`;
/*!50001 DROP VIEW IF EXISTS `v_stock_disponible`*/;
SET @saved_cs_client     = @@character_set_client;
SET character_set_client = utf8;
/*!50001 CREATE VIEW `v_stock_disponible` AS SELECT
 1 AS `article_id`,
  1 AS `code`,
  1 AS `libelle`,
  1 AS `unite_mesure`,
  1 AS `seuil_mini`,
  1 AS `dispo`,
  1 AS `quarantaine`,
  1 AS `reserve` */;
SET character_set_client = @saved_cs_client;

--
-- Table structure for table `variable_paie`
--

DROP TABLE IF EXISTS `variable_paie`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `variable_paie` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `salarie_id` int(10) unsigned NOT NULL,
  `annee` smallint(5) unsigned NOT NULL,
  `mois` tinyint(3) unsigned NOT NULL,
  `libelle` varchar(150) NOT NULL,
  `montant` decimal(14,2) NOT NULL,
  `type` enum('prime','retenue','heure_sup','autre') NOT NULL DEFAULT 'prime',
  `created_by` int(10) unsigned DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_variable_paie_salarie_mois_libelle` (`salarie_id`,`annee`,`mois`,`libelle`),
  KEY `idx_variable_paie_periode` (`annee`,`mois`),
  KEY `fk_variable_paie_utilisateur` (`created_by`),
  CONSTRAINT `fk_variable_paie_salarie` FOREIGN KEY (`salarie_id`) REFERENCES `salarie` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_variable_paie_utilisateur` FOREIGN KEY (`created_by`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `chk_variable_paie_mois` CHECK (`mois` between 1 and 12),
  CONSTRAINT `chk_variable_paie_montant` CHECK (`montant` <> 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `variable_paie`
--

LOCK TABLES `variable_paie` WRITE;
/*!40000 ALTER TABLE `variable_paie` DISABLE KEYS */;
/*!40000 ALTER TABLE `variable_paie` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Table structure for table `workflow_validation`
--

DROP TABLE IF EXISTS `workflow_validation`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8 */;
CREATE TABLE `workflow_validation` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `objet_type` enum('besoin','proposition_element') NOT NULL,
  `objet_id` int(10) unsigned NOT NULL,
  `etape` enum('rh','finance','dg') NOT NULL,
  `decision` enum('en_attente','accepte','refuse') NOT NULL DEFAULT 'en_attente',
  `valideur_id` int(10) unsigned DEFAULT NULL COMMENT 'NULL pour l etape automatique finance',
  `automatique` tinyint(1) NOT NULL DEFAULT 0,
  `commentaire` text DEFAULT NULL,
  `details_json` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`details_json`)),
  `date_decision` datetime DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_workflow_objet_etape` (`objet_type`,`objet_id`,`etape`),
  KEY `idx_workflow_decision` (`decision`),
  KEY `idx_workflow_etape` (`etape`),
  KEY `idx_workflow_objet` (`objet_type`,`objet_id`),
  KEY `fk_workflow_valideur` (`valideur_id`),
  CONSTRAINT `fk_workflow_valideur` FOREIGN KEY (`valideur_id`) REFERENCES `utilisateur` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `workflow_validation`
--

LOCK TABLES `workflow_validation` WRITE;
/*!40000 ALTER TABLE `workflow_validation` DISABLE KEYS */;
INSERT INTO `workflow_validation` VALUES (1,'besoin',1,'rh','accepte',2,0,'Besoin conforme au plan de recrutement.','{\"departement_id\":3,\"annee\":2026}','2026-01-11 10:00:00','2026-12-16 06:03:12',NULL),(2,'besoin',1,'finance','accepte',NULL,1,'Coût compatible avec le budget disponible.','{\"departement_id\":3,\"annee\":2026,\"budget_annuel\":50000000,\"masse_salariale\":3720000,\"engagements\":0,\"cout\":7200000,\"budget_disponible\":42800000,\"reste_apres_cout\":35600000,\"nombre\":1,\"salaire_estime\":600000,\"formule\":\"nombre × salaire_estime × 12\"}','2026-01-11 10:00:01','2026-12-16 06:03:12',NULL),(3,'besoin',1,'dg','accepte',1,0,'Recrutement validé.','{\"rh\":\"accepte\",\"finance\":\"accepte\"}','2026-01-12 11:00:00','2026-12-16 06:03:12',NULL),(4,'besoin',2,'rh','en_attente',NULL,0,'En attente de la décision RH.',NULL,NULL,'2026-12-16 06:03:12',NULL),(5,'besoin',2,'finance','accepte',NULL,1,'Coût compatible avec le budget disponible.','{\"departement_id\":3,\"annee\":2026,\"budget_annuel\":50000000,\"masse_salariale\":3720000,\"engagements\":7200000,\"cout\":16800000,\"budget_disponible\":42800000,\"reste_apres_cout\":255600000,\"nombre\":1,\"salaire_estime\":1400000,\"formule\":\"nombre × salaire_estime × 12\"}','2026-02-10 09:00:01','2026-12-16 06:03:12',NULL),(6,'besoin',2,'dg','en_attente',NULL,0,'En attente de la décision du DG.',NULL,NULL,'2026-12-16 06:03:12',NULL),(7,'besoin',3,'rh','accepte',2,0,'Profil junior cohérent avec le besoin.','{\"commentaire\":\"Validé RH\"}','2026-02-13 10:00:00','2026-12-16 06:03:12',NULL),(8,'besoin',3,'finance','accepte',NULL,1,'Coût compatible avec le budget disponible.','{\"departement_id\":3,\"annee\":2026,\"budget_annuel\":50000000,\"masse_salariale\":3720000,\"engagements\":7200000,\"cout\":7200000,\"budget_disponible\":42800000,\"reste_apres_cout\":35600000,\"nombre\":1,\"salaire_estime\":600000,\"formule\":\"nombre × salaire_estime × 12\"}','2026-02-12 09:00:01','2026-12-16 06:03:12',NULL),(9,'besoin',3,'dg','en_attente',NULL,0,'En attente de la décision du DG.',NULL,NULL,'2026-12-16 06:03:12',NULL);
/*!40000 ALTER TABLE `workflow_validation` ENABLE KEYS */;
UNLOCK TABLES;

--
-- Current Database: `rh`
--

USE `rh`;

--
-- Final view structure for view `approval_config`
--

/*!50001 DROP VIEW IF EXISTS `approval_config`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `approval_config` AS select `s`.`id` AS `id`,`t`.`document_type` AS `document_type`,`s`.`niveau` AS `level`,`s`.`niveau` AS `ordre`,`s`.`role_approver` AS `role_approver`,`s`.`montant_max` AS `montant_max`,`s`.`cumulatif` AS `cumulatif`,`s`.`actif` AS `actif` from (`seuil_approbation` `s` join (select 'demande_achat' AS `document_type` union all select 'proforma' AS `proforma` union all select 'bon_commande' AS `bon_commande` union all select 'choix_fournisseur' AS `choix_fournisseur` union all select 'facture_fournisseur' AS `facture_fournisseur`) `t`) */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_echeancier_fournisseurs`
--

/*!50001 DROP VIEW IF EXISTS `v_echeancier_fournisseurs`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_echeancier_fournisseurs` AS select date_format(`f`.`date_echeance`,'%Y-%m') AS `periode`,count(0) AS `nb_factures`,sum(`f`.`montant_ttc`) AS `total_ttc`,sum(`f`.`montant_ttc` - coalesce(`a`.`total_avoirs`,0) - coalesce(`p`.`total_paye`,0)) AS `total_reste` from ((`facture_fournisseur` `f` left join (select `avoir_fournisseur`.`facture_fournisseur_id` AS `facture_fournisseur_id`,sum(`avoir_fournisseur`.`montant_ttc`) AS `total_avoirs` from `avoir_fournisseur` where `avoir_fournisseur`.`statut` = 'VALIDE' group by `avoir_fournisseur`.`facture_fournisseur_id`) `a` on(`a`.`facture_fournisseur_id` = `f`.`id`)) left join (select `paiement_affectation`.`facture_fournisseur_id` AS `facture_fournisseur_id`,sum(`paiement_affectation`.`montant_applique`) AS `total_paye` from `paiement_affectation` group by `paiement_affectation`.`facture_fournisseur_id`) `p` on(`p`.`facture_fournisseur_id` = `f`.`id`)) where `f`.`statut_validation` = 'VALIDEE' and `f`.`statut_reglement` in ('À_PAYER','PARTIELLEMENT_PAYEE','EN_RETARD') and `f`.`date_echeance` is not null group by date_format(`f`.`date_echeance`,'%Y-%m') order by date_format(`f`.`date_echeance`,'%Y-%m') */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_factures_a_payer`
--

/*!50001 DROP VIEW IF EXISTS `v_factures_a_payer`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_factures_a_payer` AS select `x`.`id` AS `id`,`x`.`numero_facture` AS `numero_facture`,`x`.`date_facture` AS `date_facture`,`x`.`date_echeance` AS `date_echeance`,`x`.`montant_ttc` AS `montant_ttc`,`x`.`statut_reglement` AS `statut_reglement`,`x`.`fournisseur_nom` AS `fournisseur_nom`,`x`.`reste_a_payer` AS `reste_a_payer`,`x`.`jours_retard` AS `jours_retard` from (select `f`.`id` AS `id`,`f`.`numero_facture` AS `numero_facture`,`f`.`date_facture` AS `date_facture`,`f`.`date_echeance` AS `date_echeance`,`f`.`montant_ttc` AS `montant_ttc`,`f`.`statut_reglement` AS `statut_reglement`,`fo`.`nom` AS `fournisseur_nom`,`f`.`montant_ttc` - coalesce(`av`.`total_avoirs`,0) - coalesce(`pa`.`total_paye`,0) AS `reste_a_payer`,to_days(curdate()) - to_days(`f`.`date_echeance`) AS `jours_retard` from (((`facture_fournisseur` `f` join `fournisseur` `fo` on(`fo`.`id` = `f`.`fournisseur_id`)) left join (select `avoir_fournisseur`.`facture_fournisseur_id` AS `facture_fournisseur_id`,sum(`avoir_fournisseur`.`montant_ttc`) AS `total_avoirs` from `avoir_fournisseur` where `avoir_fournisseur`.`statut` = 'VALIDE' group by `avoir_fournisseur`.`facture_fournisseur_id`) `av` on(`av`.`facture_fournisseur_id` = `f`.`id`)) left join (select `paiement_affectation`.`facture_fournisseur_id` AS `facture_fournisseur_id`,sum(`paiement_affectation`.`montant_applique`) AS `total_paye` from `paiement_affectation` group by `paiement_affectation`.`facture_fournisseur_id`) `pa` on(`pa`.`facture_fournisseur_id` = `f`.`id`)) where `f`.`statut_validation` = 'VALIDEE' and `f`.`statut_reglement` in ('À_PAYER','PARTIELLEMENT_PAYEE','EN_RETARD')) `x` where `x`.`reste_a_payer` > 0.01 */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;

--
-- Final view structure for view `v_stock_disponible`
--

/*!50001 DROP VIEW IF EXISTS `v_stock_disponible`*/;
/*!50001 SET @saved_cs_client          = @@character_set_client */;
/*!50001 SET @saved_cs_results         = @@character_set_results */;
/*!50001 SET @saved_col_connection     = @@collation_connection */;
/*!50001 SET character_set_client      = utf8mb4 */;
/*!50001 SET character_set_results     = utf8mb4 */;
/*!50001 SET collation_connection      = utf8mb4_general_ci */;
/*!50001 CREATE ALGORITHM=UNDEFINED */
/*!50013 DEFINER=`root`@`localhost` SQL SECURITY DEFINER */
/*!50001 VIEW `v_stock_disponible` AS select `a`.`id` AS `article_id`,`a`.`code` AS `code`,`a`.`libelle` AS `libelle`,`a`.`unite_mesure` AS `unite_mesure`,`a`.`seuil_mini` AS `seuil_mini`,coalesce(`sl`.`dispo`,0) AS `dispo`,coalesce(`sl`.`quarantaine`,0) AS `quarantaine`,coalesce(`rs`.`reserve`,0) AS `reserve` from ((`article` `a` left join (select `stock_lot`.`article_id` AS `article_id`,sum(case when `stock_lot`.`statut` = 'DISPONIBLE' then `stock_lot`.`quantite` else 0 end) AS `dispo`,sum(case when `stock_lot`.`statut` = 'QUARANTAINE' then `stock_lot`.`quantite` else 0 end) AS `quarantaine` from `stock_lot` group by `stock_lot`.`article_id`) `sl` on(`sl`.`article_id` = `a`.`id`)) left join (select `sl2`.`article_id` AS `article_id`,sum(`rs2`.`quantite_reservee`) AS `reserve` from (`reservation_stock` `rs2` join `stock_lot` `sl2` on(`sl2`.`id` = `rs2`.`stock_lot_id`)) where `rs2`.`statut` = 'ACTIVE' group by `sl2`.`article_id`) `rs` on(`rs`.`article_id` = `a`.`id`)) where `a`.`actif` = 1 */;
/*!50001 SET character_set_client      = @saved_cs_client */;
/*!50001 SET character_set_results     = @saved_cs_results */;
/*!50001 SET collation_connection      = @saved_col_connection */;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*!40111 SET SQL_NOTES=@OLD_SQL_NOTES */;

-- Dump completed on 2026-12-16 23:47:52
