-- MariaDB dump 10.20-13.0.2-MariaDB, for debian-linux-gnu (x86_64)
--
-- Host: localhost    Database: freenetis
-- ------------------------------------------------------
-- Server version	13.0.2-MariaDB-ubu2604

/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;
/*!40103 SET @OLD_TIME_ZONE=@@TIME_ZONE */;
/*!40103 SET TIME_ZONE='+00:00' */;
/*!40014 SET @OLD_UNIQUE_CHECKS=@@UNIQUE_CHECKS, UNIQUE_CHECKS=0 */;
/*!40014 SET @OLD_FOREIGN_KEY_CHECKS=@@FOREIGN_KEY_CHECKS, FOREIGN_KEY_CHECKS=0 */;
/*!40101 SET @OLD_SQL_MODE=@@SQL_MODE, SQL_MODE='NO_AUTO_VALUE_ON_ZERO' */;
/*M!100616 SET @OLD_NOTE_VERBOSITY=@@NOTE_VERBOSITY, NOTE_VERBOSITY=0 */;

--
-- Table structure for table `account_attributes`
--

DROP TABLE IF EXISTS `account_attributes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `account_attributes` (
  `id` int(11) NOT NULL DEFAULT 0,
  `name` varchar(230) DEFAULT NULL,
  `type` tinyint(4) DEFAULT NULL COMMENT 'aktivní, pasivní, daňový, nedaňový',
  `kind` tinyint(4) DEFAULT NULL COMMENT 'rozvahový, výsledovkový, závěrkový, podrozvahový',
  `activity` tinyint(4) DEFAULT NULL COMMENT 'hlavní/hospodářská činnost',
  `track_balance` tinyint(4) DEFAULT NULL COMMENT 'true, false',
  `line` tinyint(4) DEFAULT NULL COMMENT 'řádek plné výsledovky',
  `line_short` tinyint(4) DEFAULT NULL COMMENT 'řádek zkrácené výsledovky',
  `line_credits` tinyint(4) DEFAULT NULL COMMENT 'řádek pasiv',
  `line_credits_short` tinyint(4) DEFAULT NULL COMMENT 'řádek zkrácených pasiv ',
  `comment` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `account_attributes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `account_attributes` WRITE;
/*!40000 ALTER TABLE `account_attributes` DISABLE KEYS */;
INSERT INTO `account_attributes` VALUES
(12000,'Nehmotné výsledky výzkumu a vývoje',42,45,0,0,2,2,0,0,NULL),
(13000,'Software',42,45,0,0,3,2,0,0,NULL),
(14000,'Ocenitelná práva',42,45,0,0,4,2,0,0,NULL),
(18000,'Drobný dlouhodobý nehmotný majetek',42,45,0,0,5,2,0,0,NULL),
(19000,'Ostatní dlouhodobý nehmotný majetek',42,45,0,0,6,2,0,0,NULL),
(21000,'Stavby',42,45,0,0,12,3,0,0,NULL),
(22000,'Samostatné movité věci a soubory movitých věcí',42,45,0,0,13,3,0,0,NULL),
(25000,'Pěstitelské celky trvalých porostů',42,45,0,0,14,3,0,0,NULL),
(26000,'Základní stádo a tažná zvířata',42,45,0,0,15,3,0,0,NULL),
(28000,'Drobný dlouhodobý hmotný majetek',42,45,0,0,16,3,0,0,NULL),
(29000,'Ostatní dlouhodobý hmotný majetek',42,45,0,0,17,3,0,0,NULL),
(31000,'Pozemky',42,45,0,0,10,3,0,0,NULL),
(32000,'Umělecká díla, předměty a sbírky',42,45,0,0,11,3,0,0,NULL),
(41000,'Nedokončený dlouhodobý nehmotný majetek',42,45,0,0,7,2,0,0,NULL),
(42000,'Nedokončený dlouhodobý hmotný majetek',42,45,0,0,18,3,0,0,NULL),
(43000,'Pořizovaný dlouhodobý finanční majetek',42,45,0,0,27,4,0,0,NULL),
(51000,'Poskytnuté zálohy na dlouhodobý nehmotný majetek',42,45,0,0,8,2,0,0,NULL),
(52000,'Poskytnuté zálohy na dlouhodobý hmotný majetek',42,45,0,0,19,3,0,0,NULL),
(61000,'Podíly v ovládaných a řízených osobách',42,45,0,0,21,4,0,0,NULL),
(62000,'Podíly v osobách pod podstatným vlivem',42,45,0,0,22,4,0,0,NULL),
(63000,'Dluhové cenné papíry držené do splatnosti',42,45,0,0,23,4,0,0,NULL),
(66000,'Půjčky organizačnm složkám',42,45,0,0,24,4,0,0,NULL),
(67000,'Ostatní dlouhodobé půjčky',42,45,0,0,25,4,0,0,NULL),
(69000,'Ostatní dlouhodobý finanční majetek',42,45,0,0,26,4,0,0,NULL),
(72000,'Oprávky k nehmotným výsledkům výzkumu a vývoje',42,45,0,0,29,5,0,0,NULL),
(73000,'Oprávky k softwaru',42,45,0,0,30,5,0,0,NULL),
(74000,'Oprávky k ocenitelným právům',42,45,0,0,31,5,0,0,NULL),
(78000,'Oprávky k drobnému dlouhodobému nehmotnému majetku',42,45,0,0,32,5,0,0,NULL),
(79000,'Oprávky k ostatnímu dlouhodobému nehmotnému majetku',42,45,0,0,33,5,0,0,NULL),
(81000,'Oprávky ke stavbám',42,45,0,0,34,5,0,0,NULL),
(82000,'Oprávky  k samost. movitým věcem a souborům movitých věcí',42,45,0,0,35,5,0,0,NULL),
(85000,'Oprávky k pěstitelským celkům trvalých porostů',42,45,0,0,36,5,0,0,NULL),
(86000,'Oprávky k základnímu stádu a tažným zvířatům',42,45,0,0,37,5,0,0,NULL),
(88000,'Oprávky k drobnému dlouhodobému hmotnému majetku',42,45,0,0,38,5,0,0,NULL),
(89000,'Oprávky k ostatnímu dlouhodobému hmotnému majetku',42,45,0,0,39,5,0,0,NULL),
(111000,'Pořizovaný materiál',42,45,0,0,0,0,0,0,NULL),
(112000,'Materiál na skladě',42,45,0,0,42,7,0,0,NULL),
(119000,'Materiál na cestě',42,45,0,0,43,7,0,0,NULL),
(121000,'Nedokončená výroba',42,45,0,0,44,7,0,0,NULL),
(122000,'Polotovary vlastní výroby',42,45,0,0,45,7,0,0,NULL),
(123000,'Výrobky',42,45,0,0,46,7,0,0,NULL),
(124000,'Zvířata',42,45,0,0,47,7,0,0,NULL),
(131000,'Pořizované zboží',42,45,0,0,0,0,0,0,NULL),
(132000,'Zboží na skladě a v prodejnách',42,45,0,0,48,7,0,0,NULL),
(139000,'Zboží na cestě',42,45,0,0,49,7,0,0,NULL),
(211000,'Pokladna',42,45,0,0,72,9,0,0,NULL),
(213000,'Ceniny',42,45,0,0,73,9,0,0,NULL),
(221000,'Účty v bankách',42,45,0,0,74,9,0,0,NULL),
(221100,'Účet kreditu',42,45,0,0,74,9,0,0,NULL),
(221101,'Provozní účet',42,45,0,0,74,9,0,0,NULL),
(221102,'Účet infrastruktury',42,45,0,0,74,9,0,0,NULL),
(221103,'Projektový účet',42,45,0,0,74,9,0,0,NULL),
(231000,'Krátkodobé bankovní úvěry',28,45,0,0,123,18,0,0,NULL),
(232000,'Eskontní úvěry',28,45,0,0,124,18,0,0,NULL),
(241000,'Emitované krátkodobé dluhopisy',28,45,0,0,125,18,0,0,NULL),
(249000,'Ostatní krátkodobé finanční výpomoci',28,45,0,0,127,18,0,0,NULL),
(251000,'Majetkové cenné papíry k obchodování',42,45,0,0,75,9,0,0,NULL),
(253000,'Dluhové cenné papíry k obchodování',42,45,0,0,76,9,0,0,NULL),
(255000,'Vlastní dluhopisy',28,45,0,0,126,18,0,0,NULL),
(256000,'Ostatní cenné papíry ',42,45,0,0,77,9,0,0,NULL),
(259000,'Pořizovaný krátkodobý finanční majetek',42,45,0,0,78,9,0,0,NULL),
(261000,'Peníze na cestě',42,45,0,0,79,9,0,0,NULL),
(311000,'Odběratelé',42,45,0,1,52,8,0,0,NULL),
(312000,'Směnky k inkasu',42,45,0,0,53,8,0,0,NULL),
(313000,'Pohledávky za eskontované cenné papíry',42,45,0,0,54,8,0,0,NULL),
(314000,'Poskytnuté provozní zálohy a zálohy na zásoby',42,45,0,0,50,7,0,0,NULL),
(315000,'Ostatní pohledávky',42,45,0,0,56,8,0,0,NULL),
(321000,'Dodavatelé',28,45,0,1,106,18,0,0,NULL),
(322000,'Směnky k úhradě',28,45,0,0,107,18,0,0,NULL),
(324000,'Přijaté zálohy',28,45,0,0,108,18,0,0,NULL),
(325000,'Ostatní závazky',28,45,0,0,109,18,0,0,NULL),
(331000,'Zaměstnanci',28,45,0,0,110,18,0,0,NULL),
(333000,'Ostatní závazky vůči zaměstnancům',28,45,0,0,111,18,0,0,NULL),
(335000,'Pohledávky za zaměstnanci',42,45,0,0,57,8,0,0,NULL),
(336000,'Zúčtování s institucemi sociál. zabezpečení a zdravot. pojištění',28,45,0,0,58,8,112,18,NULL),
(336001,'Sociální pojištění',28,45,0,0,58,8,112,18,NULL),
(336002,'Zdrav. pojištění VZP',28,45,0,0,58,8,112,18,NULL),
(336003,'Zdrav. pojištění HUZP',28,45,0,0,58,8,112,18,NULL),
(341000,'Daň z příjmů',28,45,0,0,59,8,113,18,NULL),
(342000,'Ostatní přímé daně',28,45,0,0,60,8,114,18,NULL),
(342001,'Daň z příjmů zaměstnanců zálohová',28,45,0,0,60,8,114,18,NULL),
(342002,'Daň z příjmů zaměstnanců srážková',28,45,0,0,60,8,114,18,NULL),
(343000,'Daň z přidané hodnoty',28,45,0,0,61,8,115,18,NULL),
(345000,'Ostatní daně a poplatky',28,45,0,0,62,8,116,18,NULL),
(346000,'Nároky na dotace a ost. zúčt. se státním rozpočtem',28,45,0,0,63,8,117,18,NULL),
(348000,'Nároky na dotace a ost. zúčt. s rozpočtem územních celků',28,45,0,0,64,8,118,18,NULL),
(349000,'Vyrovnávací účet pro DPH',42,45,0,0,0,0,0,0,NULL),
(358000,'Pohledávky za účastníky sdružení',42,45,0,0,65,8,0,0,NULL),
(367000,'Závazky z upsaných nesplacených cenných  papírů a vkladů',28,45,0,0,119,18,0,0,NULL),
(368000,'Závazky k účastníkům sdružení',28,45,0,0,120,18,0,0,NULL),
(373000,'Pohledávky a závazky z pevných termínových operací',28,45,0,0,66,8,121,18,NULL),
(375000,'Pohledávky z emitovaných dluhopisů',42,45,0,0,67,8,0,0,NULL),
(378000,'Jiné pohledávky',42,45,0,0,68,8,0,0,NULL),
(379000,'Jiné závazky',28,45,0,0,122,18,0,0,NULL),
(381000,'Náklady příštích období',42,45,0,0,81,10,0,0,NULL),
(383000,'Výdaje příštích období',28,45,0,0,127,19,0,0,NULL),
(384000,'Výnosy příštích období',28,45,0,0,127,19,0,0,NULL),
(385000,'Příjmy příštích období',42,45,0,0,82,10,0,0,NULL),
(386000,'Kursové rozdíly aktivní',42,45,0,0,83,10,0,0,NULL),
(387000,'Kursové rozdíly pasivní',28,45,0,0,127,19,0,0,NULL),
(388000,'Dohadné účty aktivní',42,45,0,0,69,8,0,0,NULL),
(389000,'Dohadné účty pasivní',28,45,0,0,103,17,0,0,NULL),
(391000,'Opravná položka k pohledávkám',42,45,0,0,70,8,0,0,NULL),
(395000,'Vnitřní zúčtování',42,45,0,0,0,0,0,0,NULL),
(396000,'Spojovací účet při sdružení',42,45,0,0,0,0,0,0,NULL),
(501000,'Spotřeba materiálu',43,48,1,0,3,2,0,0,NULL),
(501001,'Spotřeba materiálu - SÍŤ',43,48,1,0,3,2,0,0,NULL),
(502000,'Spotřeba energie',43,48,1,0,4,2,0,0,NULL),
(503000,'Spotřeba ostatních neskladovatelných dodávek',43,48,1,0,5,2,0,0,NULL),
(504000,'Prodané zboží',43,48,1,0,6,2,0,0,NULL),
(511000,'Opravy a udržování',43,48,1,0,8,3,0,0,NULL),
(512000,'Cestovné',43,48,1,0,9,3,0,0,NULL),
(513000,'Náklady na reprezentaci',44,48,1,0,10,3,0,0,NULL),
(518000,'Ostatní služby',43,48,1,0,11,3,0,0,NULL),
(521000,'Mzdové náklady',43,48,1,0,13,4,0,0,NULL),
(521001,'Mzdové náklady - HPP',43,48,1,0,13,4,0,0,NULL),
(521002,'Mzdové náklady - dohody',43,48,1,0,13,4,0,0,NULL),
(524000,'Zákonné sociální pojištění',43,48,1,0,14,4,0,0,NULL),
(524001,'Sociální pojištění',43,48,1,0,14,4,0,0,NULL),
(524002,'Zdravotní pojištění VZP',43,48,1,0,14,4,0,0,NULL),
(524003,'Zdravotní pojištění HUZP',43,48,1,0,14,4,0,0,NULL),
(525000,'Ostatní sociální pojištění',44,48,1,0,15,4,0,0,NULL),
(527000,'Zákonné sociální náklady',43,48,1,0,16,4,0,0,NULL),
(528000,'Ostatní sociální náklady',44,48,1,0,17,4,0,0,NULL),
(531000,'Daň silniční',43,48,1,0,19,5,0,0,NULL),
(532000,'Daň z nemovitostí',43,48,1,0,20,5,0,0,NULL),
(538000,'Ostatní daně a poplatky',43,48,1,0,21,5,0,0,NULL),
(541000,'Smluvní pokuty a úroky z prodlení',43,48,1,0,23,6,0,0,NULL),
(542000,'Ostatní pokuty a penále',44,48,1,0,24,6,0,0,NULL),
(543000,'Odpis nedobytné pohledávky',44,48,1,0,25,6,0,0,NULL),
(544000,'Úroky',43,48,1,0,26,6,0,0,NULL),
(545000,'Kursové ztráty',43,48,1,0,27,6,0,0,NULL),
(546000,'Dary',44,48,1,0,28,6,0,0,NULL),
(548000,'Manka a škody',44,48,1,0,29,6,0,0,NULL),
(549000,'Jiné ostatní náklady',43,48,1,0,30,6,0,0,NULL),
(549001,'Bankovní poplatky',43,48,1,0,30,6,0,0,NULL),
(549002,'Jiné ostatní náklady (pojistné apod.)',43,48,1,0,30,6,0,0,NULL),
(549999,'Jiné ostatní náklady - přeplatky',44,48,1,0,30,6,0,0,NULL),
(551000,'Odpisy dlouhodobého nehmotného a hmotného majetku',43,48,1,0,32,7,0,0,NULL),
(551001,'Odpisy dlouhodobého nehmotného a hmotného majetku',43,48,1,0,32,7,0,0,NULL),
(551002,'Odpisy dlouhodobého nehmotného a hmotného majetku',44,48,1,0,32,7,0,0,NULL),
(552000,'Zůstatková cena prodaného dlouh. nehmotného a hmotného majetku',43,48,1,0,33,7,0,0,NULL),
(553000,'Prodané cenné papíry a podíly',43,48,1,0,34,7,0,0,NULL),
(554000,'Prodaný materiál',43,48,1,0,35,7,0,0,NULL),
(556000,'Tvorba rezerv',44,48,1,0,36,7,0,0,NULL),
(559000,'Tvorba opravných položek',44,48,1,0,37,7,0,0,NULL),
(581000,'Poskytnuté příspěvky zúčtované mezi organizačními složkami',43,48,1,0,39,8,0,0,NULL),
(582000,'Poskytnuté členské příspěvky',43,48,1,0,40,8,0,0,NULL),
(591000,'Daň z příjmů',44,48,1,0,83,127,0,0,NULL),
(595000,'Dodatečné odvody daně z příjmů',44,48,1,0,42,9,0,0,NULL),
(601000,'Tržby za vlastní výrobky',43,48,1,0,46,12,0,0,NULL),
(602001,'Tržby z prodeje služeb KULTURA',43,48,1,0,47,12,0,0,NULL),
(602002,'Tržby z prodeje služeb SÍŤ',43,48,1,0,47,12,0,0,NULL),
(604000,'Tržby za prodané zboží',43,48,1,0,48,12,0,0,NULL),
(611000,'Změna stavu zásob nedokončené výroby',43,48,1,0,50,13,0,0,NULL),
(612000,'Změna stavu zásob polotovarů',43,48,1,0,51,13,0,0,NULL),
(613000,'Změna stavu zásob výrobků',43,48,1,0,52,13,0,0,NULL),
(614000,'Změna stavu zvířat',43,48,1,0,53,13,0,0,NULL),
(621000,'Aktivace materiálu a zboží',43,48,1,0,55,14,0,0,NULL),
(622000,'Aktivace vnitroorganizačních služeb',43,48,1,0,56,14,0,0,NULL),
(623000,'Aktivace dlouhodobého nehmotného majetku',43,48,1,0,57,14,0,0,NULL),
(624000,'Aktivace dlouhodobého hmotného majetku',43,48,1,0,58,14,0,0,NULL),
(641000,'Smluvní pokuty a úroky z prodlení',43,48,1,0,60,15,0,0,NULL),
(642000,'Ostatní pokuty a penále',43,48,1,0,61,15,0,0,NULL),
(643000,'Platby za odepsané pohledávky',43,48,1,0,62,15,0,0,NULL),
(644000,'Úroky',43,48,1,0,63,15,0,0,NULL),
(645000,'Kursové zisky',43,48,1,0,64,15,0,0,NULL),
(648000,'Zúčtování fondů',43,48,1,0,65,15,0,0,NULL),
(649000,'Jiné ostatní výnosy',43,48,1,0,66,15,0,0,NULL),
(652000,'Tržby z prodeje dlouhodobého nehmotného a hmotného majetku',43,48,1,0,68,16,0,0,NULL),
(653000,'Tržby z prodeje cenných papírů a podílů',43,48,1,0,69,16,0,0,NULL),
(654000,'Tržby z prodeje materiálu',43,48,1,0,70,16,0,0,NULL),
(655000,'Výnosy z krátkodobého finančního majetku',43,48,1,0,71,16,0,0,NULL),
(656000,'Zúčtování rezerv',43,48,1,0,72,16,0,0,NULL),
(657000,'Výnosy z dlouhodobého finančního majetku',43,48,1,0,73,16,0,0,NULL),
(659000,'Zúčtování opravných položek',43,48,1,0,74,16,0,0,NULL),
(681000,'Přijaté příspěvky zúčtované mezi organizačními složkami',43,48,1,0,76,17,0,0,NULL),
(682000,'Přijaté příspěvky (dary)',43,48,1,0,77,17,0,0,NULL),
(684000,'Přijaté členské příspěvky',43,48,1,0,78,17,0,0,NULL),
(691000,'Provozní dotace',44,48,1,0,80,18,0,0,NULL),
(901000,'Vlastní jmění',28,45,0,0,87,13,0,0,NULL),
(911000,'Fondy',28,45,0,0,88,13,0,0,NULL),
(921000,'Oceňovací rozdíly z přecenění majetku a závazků',28,45,0,0,89,13,0,0,NULL),
(931000,'Výsledek hospodaření ve schvalovacím řízení',28,45,0,0,92,127,0,0,NULL),
(932000,'Nerozdělený zisk, neuhrazená ztráta minulých let',28,45,0,0,93,127,0,0,NULL),
(941000,'Rezervy',28,45,0,0,96,16,0,0,NULL),
(951000,'Dlouhodobé bankovní úvěry',28,45,0,0,98,17,0,0,NULL),
(953000,'Emitované dluhopisy',28,45,0,0,99,17,0,0,NULL),
(954000,'Závazky z pronájmu',28,45,0,0,100,17,0,0,NULL),
(955000,'Přijaté dlouhodobé zálohy',28,45,0,0,101,17,0,0,NULL),
(958000,'Dlouhodobé směnky k úhradě',28,45,0,0,102,17,0,0,NULL),
(959000,'Ostatní dlouhodobé závazky',28,45,0,0,104,17,0,0,NULL),
(961000,'Počáteční účet rozvažný',0,47,0,0,0,0,0,0,NULL),
(962000,'Konečný účet rozvažný',0,47,0,0,0,0,0,0,NULL),
(963000,'Účet výsledku hospodaření',0,47,0,0,0,0,0,0,NULL);
/*!40000 ALTER TABLE `account_attributes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `accounts`
--

DROP TABLE IF EXISTS `accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `name` varchar(100) DEFAULT NULL,
  `account_attribute_id` int(11) NOT NULL,
  `balance` double DEFAULT 0 COMMENT 'Account balance, value is updated with respect to transfers of account',
  `comment` varchar(254) DEFAULT NULL,
  `comments_thread_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `is_owned_by` (`member_id`),
  KEY `comments_thread_id` (`comments_thread_id`),
  KEY `account_attribute_id` (`account_attribute_id`),
  KEY `balance` (`balance`),
  CONSTRAINT `accounts_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `accounts_ibfk_2` FOREIGN KEY (`account_attribute_id`) REFERENCES `account_attributes` (`id`),
  CONSTRAINT `accounts_ibfk_3` FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=10 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `accounts` WRITE;
/*!40000 ALTER TABLE `accounts` DISABLE KEYS */;
INSERT INTO `accounts` VALUES
(1,1,'Test',221000,0,'Bankovní účty',NULL),
(2,1,'Test - Bankovní poplatky',549001,0,'Bankovní poplatky',NULL),
(3,1,'Test - Bankovní úroky',644000,0,'Bankovní úroky',NULL),
(4,1,'Pokladna',211000,0,'Pokladna',NULL),
(5,1,'Provozní účet',221101,0,'Provozní účet',NULL),
(6,1,'Účet infrastruktury',221102,0,'Účet infrastruktury',NULL),
(7,1,'Účet odběratelů',311000,0,'Účet odběratelů',NULL),
(8,1,'Účet dodavatelů',321000,0,'Účet dodavatelů',NULL),
(9,1,'Přijaté členské příspěvky',684000,0,'Přijaté členské příspěvky',NULL);
/*!40000 ALTER TABLE `accounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `accounts_bank_accounts`
--

DROP TABLE IF EXISTS `accounts_bank_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `accounts_bank_accounts` (
  `account_id` int(11) NOT NULL,
  `bank_account_id` int(11) NOT NULL,
  PRIMARY KEY (`account_id`,`bank_account_id`),
  KEY `bank_account_id` (`bank_account_id`),
  CONSTRAINT `accounts_bank_accounts_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `accounts_bank_accounts_ibfk_2` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `accounts_bank_accounts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `accounts_bank_accounts` WRITE;
/*!40000 ALTER TABLE `accounts_bank_accounts` DISABLE KEYS */;
INSERT INTO `accounts_bank_accounts` VALUES
(1,1),
(2,1),
(3,1);
/*!40000 ALTER TABLE `accounts_bank_accounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `acl`
--

DROP TABLE IF EXISTS `acl`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `acl` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `note` text DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=91 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `acl`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `acl` WRITE;
/*!40000 ALTER TABLE `acl` DISABLE KEYS */;
INSERT INTO `acl` VALUES
(38,'Adminstratori mohou spravovat vsechny cleny a uzivatele, presmerovani a zalohovani.'),
(40,'Radni clenove vidi svoje ucty (accounts) a transakce na nich, ale nemohou je editovat. Mohou ale tvorit nove transakce pro casti sveho kreditu na ucty jinych clenu.'),
(42,'Regular members can see unidentified transfers.'),
(43,'Radni clen vidi svuj ucet'),
(44,'All users can edit their usernames and passwords.'),
(47,'Necertifikovani technici mohou editovat a pridavat vlastni zarizeni.'),
(49,'Certifikovani technici mohou editovat a pridavat vsechna zarizeni, spravovat presmerovani a zalohovani.'),
(51,'Spravni rada muze spravovat vse u clenu a uzivatelu.'),
(52,'Spravni rada ma pravo videt zarizeni, ale nema prave je editovat.'),
(54,'Predseda a jednatel schvaluji prace.'),
(56,'Revizni komise vidi vse, editovat vsak muze velke prd :-)'),
(57,'Administratori systemu mohou spravovat zneni prekladu a veskere nastaveni.'),
(58,'Certifikovani technici mohou prohlizet, pridavat a editovat jen nektere polozky u clenu a uzivatelu'),
(59,'Certifikovani technici maji pravo videt a pridavat datum vstupu, login, telefon a heslo.'),
(60,'Revizni komise muze editovat pouze informace o sobe, nikoliv vsak zarizeni.'),
(61,'Administratori mohou posilat  e-maily z freenetisu'),
(62,'Vsichni clenove sdruzeni nemohou potvrzovat sve vlastni prace.'),
(63,'Administratori a spravni rada smi potvrzovat prace.'),
(64,'Radni clenove si mohou vytvaret, editovat a mazat sve prace.'),
(65,'Vsicchni clenove vidi jen sve vlastni aplikacni heslo.'),
(66,'Administratori mohou editovat aplikacni heslo vsem, nesmi je ale videt'),
(67,'Voip admins are allowed to administrate Voips.'),
(68,'First-degree certified engineers can only view admins of devices; they cannot edit them.'),
(69,'Fourth-degree certified engineers can edit admins od devices.'),
(70,'Fifth-degress certified engineers can view logins and passwords of devices.'),
(71,'Sixth-degrees certified engineers can add and edit logins and passwords of devices.'),
(72,'Owners of company telephones can see their phone invoices, and edit their phone invoices dumps'),
(73,'Owners of company telephones can see their private phone contacts, edit and remove them'),
(74,'Regulars members can add, update and delete their contacts'),
(75,'Engineers can view tariffs of members, but they cannot edit them.'),
(76,'Engineers can view all comments, they can add/edit/delete own comments.'),
(77,'All members can only edit their allowed subnets.'),
(78,'Tenth-degree certified engineers and admins can manage clouds.'),
(79,'Administrators can administer variable symbols'),
(80,'Administrators can see logs of actions.'),
(81,'Administrators can see login logs.'),
(82,'Users can see their login logs.'),
(83,'Administrators can view request and change state of connection request.'),
(84,'Regular members and applicants can add new connection request and they can view their requests.'),
(85,'Technici mohou zobrazit aktivni odkazy zarizeni'),
(86,'Regular members and applicants can export own registration'),
(87,'Engineers can export all registrations'),
(88,'Applicants can show own profile'),
(89,'Engineers can manage connection requests'),
(90,'Administrátoři a technici mohou spravovat úložiště fyzických klíčů v kanceláři');
/*!40000 ALTER TABLE `acl` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `aco`
--

DROP TABLE IF EXISTS `aco`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `aco` (
  `id` int(11) NOT NULL DEFAULT 0,
  `value` varchar(240) NOT NULL,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `section_value_value_aco` (`value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aco`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `aco` WRITE;
/*!40000 ALTER TABLE `aco` DISABLE KEYS */;
INSERT INTO `aco` VALUES
(14,'view_all','Viewing of all records'),
(15,'edit_all','Editing of all records'),
(16,'new_all','Creating of all records'),
(17,'view_own','Viewing of own records'),
(18,'edit_own','Editing of own records'),
(19,'new_own','Creating of own records'),
(20,'delete_all','Deleting of all records'),
(21,'delete_own','Deleting of own records');
/*!40000 ALTER TABLE `aco` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `aco_map`
--

DROP TABLE IF EXISTS `aco_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `aco_map` (
  `acl_id` int(11) NOT NULL DEFAULT 0,
  `value` varchar(230) NOT NULL,
  PRIMARY KEY (`acl_id`,`value`),
  CONSTRAINT `aco_map_ibfk_1` FOREIGN KEY (`acl_id`) REFERENCES `acl` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aco_map`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `aco_map` WRITE;
/*!40000 ALTER TABLE `aco_map` DISABLE KEYS */;
INSERT INTO `aco_map` VALUES
(38,'delete_all'),
(38,'edit_all'),
(38,'new_all'),
(38,'view_all'),
(40,'new_own'),
(40,'view_own'),
(42,'view_all'),
(43,'view_own'),
(44,'edit_own'),
(47,'delete_own'),
(47,'edit_own'),
(47,'new_own'),
(47,'view_own'),
(49,'delete_all'),
(49,'edit_all'),
(49,'new_all'),
(49,'view_all'),
(51,'delete_all'),
(51,'edit_all'),
(51,'new_all'),
(51,'view_all'),
(52,'view_all'),
(54,'delete_all'),
(54,'edit_all'),
(54,'new_all'),
(54,'view_all'),
(56,'view_all'),
(57,'delete_all'),
(57,'edit_all'),
(57,'new_all'),
(57,'view_all'),
(58,'edit_all'),
(58,'new_all'),
(58,'view_all'),
(59,'new_all'),
(59,'view_all'),
(60,'delete_own'),
(60,'edit_own'),
(60,'new_own'),
(60,'view_own'),
(63,'delete_own'),
(63,'edit_own'),
(63,'new_own'),
(63,'view_all'),
(63,'view_own'),
(64,'delete_own'),
(64,'edit_own'),
(64,'new_own'),
(64,'view_own'),
(65,'view_own'),
(66,'edit_all'),
(67,'delete_all'),
(67,'edit_all'),
(67,'new_all'),
(67,'view_all'),
(68,'view_all'),
(69,'delete_all'),
(69,'edit_all'),
(69,'new_all'),
(69,'view_all'),
(70,'view_all'),
(71,'delete_all'),
(71,'edit_all'),
(71,'new_all'),
(71,'view_all'),
(72,'edit_own'),
(72,'view_own'),
(73,'delete_own'),
(73,'edit_own'),
(73,'new_own'),
(73,'view_own'),
(74,'delete_own'),
(74,'edit_own'),
(74,'new_own'),
(75,'view_all'),
(76,'delete_own'),
(76,'edit_own'),
(76,'new_all'),
(76,'view_all'),
(77,'edit_own'),
(78,'delete_all'),
(78,'edit_all'),
(78,'new_all'),
(78,'view_all'),
(79,'delete_all'),
(79,'edit_all'),
(79,'new_all'),
(79,'view_all'),
(80,'view_all'),
(81,'view_all'),
(82,'view_own'),
(83,'edit_all'),
(83,'view_all'),
(84,'new_own'),
(84,'view_own'),
(85,'view_all'),
(86,'view_own'),
(87,'view_all'),
(88,'view_own'),
(89,'delete_all'),
(89,'edit_all'),
(89,'new_all'),
(89,'view_all'),
(90,'delete_all'),
(90,'edit_all'),
(90,'new_all'),
(90,'view_all');
/*!40000 ALTER TABLE `aco_map` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `address_points`
--

DROP TABLE IF EXISTS `address_points`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `address_points` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `country_id` smallint(6) NOT NULL,
  `town_id` int(11) NOT NULL,
  `street_id` int(11) DEFAULT NULL,
  `street_number` varchar(50) DEFAULT NULL,
  `gps` point DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `street_id` (`street_id`),
  KEY `town_id` (`town_id`),
  KEY `country_id` (`country_id`),
  CONSTRAINT `address_points_ibfk_1` FOREIGN KEY (`street_id`) REFERENCES `streets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `address_points_ibfk_2` FOREIGN KEY (`town_id`) REFERENCES `towns` (`id`) ON DELETE CASCADE,
  CONSTRAINT `address_points_ibfk_3` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `address_points`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `address_points` WRITE;
/*!40000 ALTER TABLE `address_points` DISABLE KEYS */;
INSERT INTO `address_points` VALUES
(1,NULL,55,1,1,'',NULL);
/*!40000 ALTER TABLE `address_points` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `address_points_contacts`
--

DROP TABLE IF EXISTS `address_points_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `address_points_contacts` (
  `address_point_id` int(10) NOT NULL,
  `contact_id` int(10) NOT NULL,
  `comment` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`address_point_id`,`contact_id`) USING BTREE,
  KEY `address_points_contacts_ibfk_2` (`contact_id`),
  CONSTRAINT `address_points_contacts_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`) ON DELETE CASCADE,
  CONSTRAINT `address_points_contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `address_points_contacts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `address_points_contacts` WRITE;
/*!40000 ALTER TABLE `address_points_contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `address_points_contacts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `address_points_files`
--

DROP TABLE IF EXISTS `address_points_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `address_points_files` (
  `address_point_id` int(11) NOT NULL,
  `file_id` int(11) NOT NULL,
  KEY `file_id` (`file_id`),
  KEY `address_point_id` (`address_point_id`) USING BTREE,
  CONSTRAINT `address_points_files_ibfk_1` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`) ON DELETE CASCADE,
  CONSTRAINT `address_points_files_ibfk_2` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `address_points_files`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `address_points_files` WRITE;
/*!40000 ALTER TABLE `address_points_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `address_points_files` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `allowed_subnets`
--

DROP TABLE IF EXISTS `allowed_subnets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `allowed_subnets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `subnet_id` int(11) NOT NULL,
  `enabled` tinyint(1) NOT NULL DEFAULT 1,
  `last_update` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `subnet_id` (`subnet_id`),
  CONSTRAINT `allowed_subnets_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `allowed_subnets_ibfk_2` FOREIGN KEY (`subnet_id`) REFERENCES `subnets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `allowed_subnets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `allowed_subnets` WRITE;
/*!40000 ALTER TABLE `allowed_subnets` DISABLE KEYS */;
/*!40000 ALTER TABLE `allowed_subnets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `allowed_subnets_counts`
--

DROP TABLE IF EXISTS `allowed_subnets_counts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `allowed_subnets_counts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `count` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `allowed_subnets_counts_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `allowed_subnets_counts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `allowed_subnets_counts` WRITE;
/*!40000 ALTER TABLE `allowed_subnets_counts` DISABLE KEYS */;
/*!40000 ALTER TABLE `allowed_subnets_counts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `api_account_logs`
--

DROP TABLE IF EXISTS `api_account_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_account_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `api_account_id` int(11) NOT NULL,
  `type` int(11) NOT NULL,
  `date` datetime NOT NULL,
  `description` text DEFAULT NULL,
  `responsible_user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `api_account_id_idx` (`api_account_id`),
  KEY `type_idx` (`type`),
  KEY `date_idx` (`date`),
  KEY `responsible_user_id_idx` (`responsible_user_id`),
  CONSTRAINT `api_account_id_fk` FOREIGN KEY (`api_account_id`) REFERENCES `api_accounts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `responsible_user_id_fk` FOREIGN KEY (`responsible_user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_account_logs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `api_account_logs` WRITE;
/*!40000 ALTER TABLE `api_account_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_account_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `api_accounts`
--

DROP TABLE IF EXISTS `api_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `api_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `username` varchar(50) NOT NULL,
  `token` char(32) NOT NULL,
  `notification_token` varchar(255) DEFAULT NULL,
  `enabled` tinyint(4) NOT NULL DEFAULT 1,
  `readonly` tinyint(4) NOT NULL DEFAULT 0,
  `allowed_paths` text NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `username_uk` (`username`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `api_accounts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `api_accounts` WRITE;
/*!40000 ALTER TABLE `api_accounts` DISABLE KEYS */;
/*!40000 ALTER TABLE `api_accounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `approval_template_items`
--

DROP TABLE IF EXISTS `approval_template_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `approval_template_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `approval_template_id` int(11) DEFAULT NULL,
  `approval_type_id` int(11) NOT NULL,
  `priority` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `approval_template_id` (`approval_template_id`),
  KEY `approval_type_id` (`approval_type_id`),
  CONSTRAINT `approval_template_items_ibfk_1` FOREIGN KEY (`approval_template_id`) REFERENCES `approval_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `approval_template_items_ibfk_2` FOREIGN KEY (`approval_type_id`) REFERENCES `approval_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_template_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `approval_template_items` WRITE;
/*!40000 ALTER TABLE `approval_template_items` DISABLE KEYS */;
INSERT INTO `approval_template_items` VALUES
(1,1,1,0),
(2,1,2,1),
(3,2,3,0);
/*!40000 ALTER TABLE `approval_template_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `approval_templates`
--

DROP TABLE IF EXISTS `approval_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `approval_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `comment` mediumtext NOT NULL,
  `state` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_templates`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `approval_templates` WRITE;
/*!40000 ALTER TABLE `approval_templates` DISABLE KEYS */;
INSERT INTO `approval_templates` VALUES
(1,'Default','Výchozí hlasovací šablona podle směrnic o.s. UnArt',1),
(2,'Požadavek na podporu','Výchozí šablona pro požadavky na podporu',0);
/*!40000 ALTER TABLE `approval_templates` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `approval_types`
--

DROP TABLE IF EXISTS `approval_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `approval_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `comment` mediumtext NOT NULL,
  `type` int(11) NOT NULL,
  `majority_percent` int(11) NOT NULL,
  `aro_group_id` int(11) NOT NULL,
  `interval` datetime NOT NULL,
  `default_vote` tinyint(1) DEFAULT NULL,
  `min_suggest_amount` int(11) NOT NULL,
  `one_vote` tinyint(4) NOT NULL DEFAULT 0 COMMENT 'Only one vote (approve/reject) required to end voting.',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `approval_types`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `approval_types` WRITE;
/*!40000 ALTER TABLE `approval_types` DISABLE KEYS */;
INSERT INTO `approval_types` VALUES
(1,'Správní rada','Výchozí hlasovací typ pro hlasování Správní rady',1,51,25,'0000-00-00 00:00:00',NULL,0,0),
(2,'Revizní komise','Výchozí hlasovací typ pro hlasování Revizní komise.',1,51,24,'0000-00-01 00:00:00',NULL,5000,0),
(3,'Podpora','Výchozí hlasovací typ pro poskytování podpory (stačí aby hlasoval pouze jeden oprávněný)',1,51,32,'0000-00-00 00:00:00',NULL,0,1);
/*!40000 ALTER TABLE `approval_types` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `aro_groups`
--

DROP TABLE IF EXISTS `aro_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `aro_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_id` int(11) NOT NULL DEFAULT 0,
  `lft` int(11) NOT NULL DEFAULT 0,
  `rgt` int(11) NOT NULL DEFAULT 0,
  `name` varchar(255) NOT NULL,
  `value` varchar(255) NOT NULL,
  PRIMARY KEY (`id`,`value`),
  UNIQUE KEY `value_aro_groups` (`value`),
  KEY `parent_id_aro_groups` (`parent_id`),
  KEY `lft_rgt_aro_groups` (`lft`,`rgt`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aro_groups`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `aro_groups` WRITE;
/*!40000 ALTER TABLE `aro_groups` DISABLE KEYS */;
INSERT INTO `aro_groups` VALUES
(21,0,1,40,'All','all'),
(22,21,2,37,'Regular members','regular_members'),
(23,21,38,39,'Registered applicants','registered_applicants'),
(24,22,4,4,'Auditing comittee','auditing_comittee'),
(25,22,5,8,'Executive counsil','executive_counsil'),
(26,22,9,32,'Engineers','engineers'),
(28,25,6,7,'Chairman and agent','chairman_and_agent'),
(29,26,10,31,'First-degree certified engineers','first_degree_certified_engineers'),
(32,22,33,34,'System administrators','admins'),
(33,22,35,35,'Users of regular members','users'),
(34,29,29,30,'VoIP admins','voip_admins'),
(35,29,11,28,'Second-degree certified engineers','second_degree_certified_engineers'),
(36,35,12,27,'Third-degree certified engineers','third_degree_certified_engineers'),
(37,36,13,26,'Fourth-degree certified engineers','fourth_degree_certified_engineers'),
(38,37,14,25,'Fifth-degree certified engineers','fifth_degree_certified_engineers'),
(39,38,15,24,'Sixth-degree certified engineers','sixth_degree_certified_engineers'),
(40,39,16,23,'Seventh-degree certified engineers','seventh_degree_certified_engineers'),
(41,40,17,22,'Eighth-degree certified engineers','eighth_degree_certified_engineers'),
(42,41,18,21,'Nineth-degree certified engineers','nineth_degree_certified_engineers'),
(43,42,19,20,'Tenth-degree certified engineers','tenth_degree_certified_engineers'),
(44,22,3,36,'Owners of company telephones','telephonists');
/*!40000 ALTER TABLE `aro_groups` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `aro_groups_map`
--

DROP TABLE IF EXISTS `aro_groups_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `aro_groups_map` (
  `acl_id` int(11) NOT NULL DEFAULT 0,
  `group_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`acl_id`,`group_id`),
  KEY `group_id` (`group_id`),
  CONSTRAINT `aro_groups_map_ibfk_1` FOREIGN KEY (`acl_id`) REFERENCES `acl` (`id`) ON DELETE CASCADE,
  CONSTRAINT `aro_groups_map_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `aro_groups_map`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `aro_groups_map` WRITE;
/*!40000 ALTER TABLE `aro_groups_map` DISABLE KEYS */;
INSERT INTO `aro_groups_map` VALUES
(40,22),
(42,22),
(43,22),
(44,22),
(62,22),
(64,22),
(65,22),
(73,22),
(74,22),
(77,22),
(82,22),
(84,22),
(86,22),
(84,23),
(86,23),
(88,23),
(56,24),
(60,24),
(63,24),
(51,25),
(52,25),
(63,25),
(47,26),
(85,26),
(87,26),
(89,26),
(54,28),
(49,29),
(58,29),
(59,29),
(68,29),
(75,29),
(76,29),
(38,32),
(57,32),
(61,32),
(66,32),
(78,32),
(79,32),
(80,32),
(81,32),
(83,32),
(90,32),
(67,34),
(69,37),
(70,38),
(71,39),
(78,43),
(90,43),
(72,44);
/*!40000 ALTER TABLE `aro_groups_map` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `axo`
--

DROP TABLE IF EXISTS `axo`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `axo` (
  `id` int(11) NOT NULL DEFAULT 0,
  `section_value` varchar(240) NOT NULL DEFAULT '0',
  `value` varchar(240) NOT NULL,
  `name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `section_value_value_axo` (`section_value`,`value`),
  KEY `value` (`value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `axo`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `axo` WRITE;
/*!40000 ALTER TABLE `axo` DISABLE KEYS */;
INSERT INTO `axo` VALUES
(20,'Members_Controller','comment','Comment'),
(21,'Members_Controller','entrance_date','Entrance date'),
(22,'Members_Controller','qos_ceil','QoS ceil'),
(23,'Members_Controller','qos_rate','QoS rate'),
(55,'Accounts_Controller','invoices','Invoices'),
(91,'Members_Controller','members','Members'),
(92,'Users_Controller','additional_contacts','Additional contacts'),
(93,'Users_Controller','users','Users'),
(95,'Accounts_Controller','transfers','Transfers'),
(96,'Accounts_Controller','accounts','Accounts'),
(97,'Users_Controller','login','Login'),
(98,'Members_Controller','name','Name'),
(100,'Members_Controller','type','Type'),
(103,'Members_Controller','address','Address'),
(106,'Members_Controller','currentcredit','Current credit'),
(107,'Members_Controller','en_fee','Entrance fee'),
(109,'Members_Controller','debit','Debit'),
(111,'Works_Controller','work','Work'),
(112,'Users_Controller','comment','Comment'),
(113,'Users_Controller','password','Password'),
(115,'Devices_Controller','devices','Devices'),
(116,'Devices_Controller','admin','Admin'),
(117,'Ifaces_Controller','iface','Interface'),
(119,'Ip_addresses_Controller','ip_address','IP address'),
(121,'Links_Controller','link','Link'),
(122,'Vlans_Controller','vlan','VLAN'),
(123,'Subnets_Controller','subnet','Subnet'),
(124,'Members_Controller','registration','Registration'),
(126,'Translations_Controller','translation','Translation'),
(128,'Users_Controller','member','Member'),
(129,'Members_Controller','membership_interrupts','Membership interrupts'),
(132,'Members_Controller','organization_id','Organization identifier'),
(133,'Members_Controller','leaving_date','Leaving date'),
(134,'Accounts_Controller','bank_transfers','Bank transfers'),
(135,'Accounts_Controller','bank_accounts','Bank accounts'),
(136,'Accounts_Controller','unidentified_transfers','Unidentified transfers'),
(139,'Devices_Controller','engineer','Engineer'),
(140,'Address_points_Controller','address_point','Address point'),
(142,'Address_points_Controller','town','Town'),
(143,'Address_points_Controller','street','Street'),
(145,'Subnets_Controller','redirect','Redirection of subnet'),
(148,'Tools_Controller','tools','Tools'),
(149,'Users_Controller','application_password','Application password'),
(150,'Members_Controller','locked','Locked account'),
(153,'Members_Controller','user_id','User who added member to system'),
(154,'Messages_Controller','message','Message used for redirection'),
(156,'Messages_Controller','member','Redirection of IP addresses of member'),
(160,'approval','templates','Approval templates'),
(161,'approval','template_items','Approval template items'),
(162,'approval','types','Approval types'),
(163,'Accounts_Controller','bank_statements','Bank statements'),
(164,'Phone_invoices_Controller','invoices','Invoices'),
(165,'Phone_invoices_Controller','lock','Lock'),
(166,'Phone_invoices_Controller','pay','Pay'),
(167,'Phone_invoices_Controller','details','Details'),
(168,'Phone_invoices_Controller','dumps','Dumps'),
(169,'Private_phone_contacts_Controller','contacts','contacts'),
(170,'Phone_invoices_Controller','mail_warning','Mail warning'),
(171,'Members_Controller','fees','Member\'s fees'),
(172,'Ulogd_Controller','ip_address','IP address'),
(173,'Ulogd_Controller','member','Member'),
(174,'Comments_Controller','works',''),
(175,'Allowed_subnets_Controller','allowed_subnet','Allowed subnet'),
(176,'Users_Controller','keys','Keys (SSH)'),
(177,'Clouds_Controller','clouds','Clouds'),
(178,'Variable_Symbols_Controller','variable_symbols','Variable symbols'),
(179,'Logs_Controller','logs','Logs'),
(180,'Login_logs_Controller','logs','Login logs'),
(181,'Connection_Requests_Controller','request','Connection request'),
(182,'Requests_Controller','request','Request'),
(183,'Requests_Controller','approval_template','Approval template of request'),
(184,'Work_reports_Controller','work_report','Work report'),
(185,'Work_reports_Controller','approval_template','Approval template of work report'),
(186,'Comments_Controller','requests','Comments for request'),
(187,'Works_Controller','approval_template','Approval template of work'),
(188,'Log_queues_Controller','log_queue','Log queues'),
(189,'Log_queues_Controller','comments','Comments for log queue'),
(190,'Membership_transfers_Controller','membership_transfer','Transfer of membership'),
(191,'Monitoring_Controller','monitoring','Monitoring'),
(192,'Device_logs_Controller','device_log','Logs from devices'),
(193,'Devices_Controller','export','Export of device'),
(194,'Devices_Controller','map','Map of devices'),
(195,'Ifaces_Controller','link','Link of ifaces'),
(197,'Messages_Controller','auto_config','Messages auto activation configuration'),
(198,'Accounts_Controller','bank_account_auto_down_config','Bank account configuration for automatical download of statements'),
(199,'Stats_Controller','members_increase_decrease','Members increase decrease'),
(200,'Stats_Controller','members_growth','Members growth'),
(201,'Stats_Controller','incoming_member_payment','Incoming member payment'),
(202,'Stats_Controller','members_fees','Members fees'),
(203,'Devices_Controller','topology','Topology of device'),
(204,'Notifications_Controller','member','Member notification'),
(205,'Notifications_Controller','members','Members notification'),
(206,'Notifications_Controller','subnet','Subnet notification'),
(207,'Notifications_Controller','cloud','Cloud notification'),
(208,'Messages_Controller','activate','Activate message'),
(209,'Messages_Controller','deactivate','Deactivate message'),
(210,'Messages_Controller','preview','Preview message'),
(211,'Redirect_Controller','redirect','Redirection'),
(212,'Members_whitelists_Controller','whitelist','Whitelist'),
(213,'Sms_Controller','sms','SMS'),
(214,'Ulogd_Controller','total','Total'),
(215,'Email_queues_Controller','email_queue','E-mail queue'),
(216,'Device_templates_Controller','device_template','Device template'),
(217,'Fees_Controller','fees','Fees'),
(218,'Acl_Controller','acl','ACL'),
(219,'Aro_groups_Controller','aro_group','ARO Group'),
(220,'Enum_types_Controller','enum_types','Enumeration types'),
(221,'Speed_classes_Controller','speed_classes','Speed classes'),
(222,'Phone_operators_Controller','phone_operators','Phone operators'),
(223,'Filter_queries_Controller','filter_queries','Filter queries'),
(224,'Settings_Controller','info','Info'),
(225,'Settings_Controller','system_settings','System settings'),
(226,'Settings_Controller','users_settings','Users settings'),
(227,'Settings_Controller','finance_settings','Finance'),
(228,'Settings_Controller','approval_settings','Approval'),
(229,'Settings_Controller','networks_settings','Networks'),
(230,'Settings_Controller','email_settings','E-mail'),
(231,'Settings_Controller','sms_settings','SMS'),
(232,'Settings_Controller','voip_settings','VoIP'),
(233,'Settings_Controller','notification_settings','Notification'),
(234,'Settings_Controller','qos_settings','QoS'),
(235,'Settings_Controller','monitoring_settings','Monitoring'),
(236,'Settings_Controller','vtiger_settings','Vtiger'),
(237,'Settings_Controller','logging_settings','Logging'),
(238,'Users_Controller','additional_contacts_admin_delete','Additional contacts administrator delete'),
(239,'Export_Controller','all_tables','Export all tables to csv'),
(240,'Subnets_Controller','dhcp','DHCP server on subnet'),
(241,'Subnets_Controller','qos','QoS on subnet'),
(242,'Subnets_Controller','dns','DNS server on subnet'),
(243,'Members_Controller','vat_organization_identifier','VAT organization identifier'),
(244,'Device_active_links_Controller','active_links','Device active links'),
(245,'Device_active_links_Controller','display_device_active_links','Display device active links'),
(246,'Notifications_Controller','device','Device admins notification'),
(247,'Notifications_Controller','devices','Devices admins notification'),
(248,'Devices_Controller','ports_vlans_settings','Ports and VLANs settings of device'),
(249,'Devices_Controller','login','Device login name'),
(250,'Devices_Controller','password','Device password'),
(251,'Phone_invoices_Controller','user_invoices','User phone invoices'),
(252,'Devices_Controller','main_engineer','Main engineer'),
(253,'Members_Controller','registration_export','Export of registration'),
(254,'Members_Controller','notification_settings','Member notification settings'),
(255,'Dns_Controller','zone','DNS zone'),
(256,'Members_Controller','applicants','Applicants registration'),
(257,'Api_Controller','account','API account management'),
(258,'Api_Controller','account_token','API account token management'),
(259,'Api_Controller','account_log','API account logs'),
(260,'Address_points_Controller','contact','Contact of address point'),
(261,'Sequences_Controller','sequences','Sequences'),
(262,'Dhcp_leases_Controller','dhcp_leases','DHCP leases'),
(263,'Speed_groups_Controller','speed_groups','Speed groups'),
(264,'Ticket_system_Controller','ticket','Ticket system'),
(265,'Address_points_Controller','invalid_address_point','Invalid address points'),
(266,'Office_Controller','keys','Office keys'),
(267,'Settings_Controller','office_settings','Office'),
(268,'Network_map_Controller','network_map','Network map'),
(269,'Work_reports_Controller','material','Material'),
(270,'Keys_Controller','keys','Keys'),
(271,'Settings_Controller','keys_settings','Keys');
/*!40000 ALTER TABLE `axo` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `axo_map`
--

DROP TABLE IF EXISTS `axo_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `axo_map` (
  `acl_id` int(11) NOT NULL DEFAULT 0,
  `section_value` varchar(230) NOT NULL DEFAULT '0',
  `value` varchar(230) NOT NULL,
  PRIMARY KEY (`acl_id`,`section_value`,`value`),
  CONSTRAINT `axo_map_ibfk_1` FOREIGN KEY (`acl_id`) REFERENCES `acl` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `axo_map`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `axo_map` WRITE;
/*!40000 ALTER TABLE `axo_map` DISABLE KEYS */;
INSERT INTO `axo_map` VALUES
(38,'Accounts_Controller','accounts'),
(38,'Accounts_Controller','bank_account_auto_down_config'),
(38,'Accounts_Controller','bank_accounts'),
(38,'Accounts_Controller','bank_statements'),
(38,'Accounts_Controller','bank_transfers'),
(38,'Accounts_Controller','invoices'),
(38,'Accounts_Controller','transfers'),
(38,'Accounts_Controller','unidentified_transfers'),
(38,'Acl_Controller','acl'),
(38,'Address_points_contacts_Controller','comments'),
(38,'Address_points_Controller','address_point'),
(38,'Address_points_Controller','contact'),
(38,'Address_points_Controller','invalid_address_point'),
(38,'Address_points_Controller','street'),
(38,'Address_points_Controller','town'),
(38,'Allowed_subnets_Controller','allowed_subnet'),
(38,'Api_Controller','account'),
(38,'Api_Controller','account_log'),
(38,'Api_Controller','account_token'),
(38,'approval','template_items'),
(38,'approval','templates'),
(38,'approval','types'),
(38,'Aro_groups_Controller','aro_group'),
(38,'Comments_Controller','requests'),
(38,'Comments_Controller','works'),
(38,'Device_active_links_Controller','active_links'),
(38,'Device_active_links_Controller','display_device_active_links'),
(38,'Device_logs_Controller','device_log'),
(38,'Device_templates_Controller','device_template'),
(38,'Devices_Controller','admin'),
(38,'Devices_Controller','devices'),
(38,'Devices_Controller','engineer'),
(38,'Devices_Controller','export'),
(38,'Devices_Controller','login'),
(38,'Devices_Controller','main_engineer'),
(38,'Devices_Controller','map'),
(38,'Devices_Controller','password'),
(38,'Devices_Controller','ports_vlans_settings'),
(38,'Devices_Controller','topology'),
(38,'Dhcp_leases_Controller','dhcp_leases'),
(38,'Dns_Controller','zone'),
(38,'Email_queues_Controller','email_queue'),
(38,'Enum_types_Controller','enum_types'),
(38,'Export_Controller','all_tables'),
(38,'Fees_Controller','fees'),
(38,'Filter_queries_Controller','filter_queries'),
(38,'Ifaces_Controller','iface'),
(38,'Ifaces_Controller','link'),
(38,'Ip_addresses_Controller','ip_address'),
(38,'Keys_Controller','keys'),
(38,'Links_Controller','link'),
(38,'Log_queues_Controller','comments'),
(38,'Log_queues_Controller','log_queue'),
(38,'Members_Controller','address'),
(38,'Members_Controller','applicants'),
(38,'Members_Controller','comment'),
(38,'Members_Controller','currentcredit'),
(38,'Members_Controller','debit'),
(38,'Members_Controller','en_fee'),
(38,'Members_Controller','entrance_date'),
(38,'Members_Controller','fees'),
(38,'Members_Controller','leaving_date'),
(38,'Members_Controller','locked'),
(38,'Members_Controller','members'),
(38,'Members_Controller','membership_interrupts'),
(38,'Members_Controller','name'),
(38,'Members_Controller','notification_settings'),
(38,'Members_Controller','organization_id'),
(38,'Members_Controller','qos_ceil'),
(38,'Members_Controller','qos_rate'),
(38,'Members_Controller','registration'),
(38,'Members_Controller','registration_export'),
(38,'Members_Controller','type'),
(38,'Members_Controller','user_id'),
(38,'Members_Controller','vat_organization_identifier'),
(38,'Members_whitelists_Controller','whitelist'),
(38,'Membership_transfers_Controller','membership_transfer'),
(38,'Messages_Controller','activate'),
(38,'Messages_Controller','auto_config'),
(38,'Messages_Controller','deactivate'),
(38,'Messages_Controller','member'),
(38,'Messages_Controller','message'),
(38,'Messages_Controller','preview'),
(38,'Monitoring_Controller','monitoring'),
(38,'Notifications_Controller','cloud'),
(38,'Notifications_Controller','device'),
(38,'Notifications_Controller','devices'),
(38,'Notifications_Controller','member'),
(38,'Notifications_Controller','members'),
(38,'Notifications_Controller','subnet'),
(38,'Phone_invoices_Controller','details'),
(38,'Phone_invoices_Controller','dumps'),
(38,'Phone_invoices_Controller','invoices'),
(38,'Phone_invoices_Controller','lock'),
(38,'Phone_invoices_Controller','mail_warning'),
(38,'Phone_invoices_Controller','pay'),
(38,'Phone_operators_Controller','phone_operators'),
(38,'Redirect_Controller','redirect'),
(38,'Requests_Controller','approval_template'),
(38,'Requests_Controller','request'),
(38,'Sequences_Controller','sequences'),
(38,'Settings_Controller','approval_settings'),
(38,'Settings_Controller','email_settings'),
(38,'Settings_Controller','finance_settings'),
(38,'Settings_Controller','info'),
(38,'Settings_Controller','keys_settings'),
(38,'Settings_Controller','logging_settings'),
(38,'Settings_Controller','monitoring_settings'),
(38,'Settings_Controller','networks_settings'),
(38,'Settings_Controller','notification_settings'),
(38,'Settings_Controller','office_settings'),
(38,'Settings_Controller','qos_settings'),
(38,'Settings_Controller','sms_settings'),
(38,'Settings_Controller','system_settings'),
(38,'Settings_Controller','users_settings'),
(38,'Settings_Controller','voip_settings'),
(38,'Settings_Controller','vtiger_settings'),
(38,'Sms_Controller','sms'),
(38,'Speed_classes_Controller','speed_classes'),
(38,'Speed_groups_Controller','speed_groups'),
(38,'Stats_Controller','incoming_member_payment'),
(38,'Stats_Controller','members_fees'),
(38,'Stats_Controller','members_growth'),
(38,'Stats_Controller','members_increase_decrease'),
(38,'Subnets_Controller','dhcp'),
(38,'Subnets_Controller','dns'),
(38,'Subnets_Controller','qos'),
(38,'Subnets_Controller','redirect'),
(38,'Subnets_Controller','subnet'),
(38,'Ticket_system_Controller','ticket'),
(38,'Tools_Controller','tools'),
(38,'Ulogd_Controller','ip_address'),
(38,'Ulogd_Controller','member'),
(38,'Ulogd_Controller','total'),
(38,'User_contacts_Controller','comments'),
(38,'Users_Controller','additional_contacts'),
(38,'Users_Controller','additional_contacts_admin_delete'),
(38,'Users_Controller','comment'),
(38,'Users_Controller','keys'),
(38,'Users_Controller','login'),
(38,'Users_Controller','member'),
(38,'Users_Controller','password'),
(38,'Users_Controller','users'),
(38,'Vlans_Controller','vlan'),
(38,'Work_reports_Controller','approval_template'),
(38,'Work_reports_Controller','work_report'),
(38,'Works_Controller','approval_template'),
(38,'Works_Controller','work'),
(40,'Accounts_Controller','accounts'),
(40,'Accounts_Controller','transfers'),
(40,'Users_Controller','login'),
(40,'Users_Controller','users'),
(42,'Accounts_Controller','unidentified_transfers'),
(43,'Devices_Controller','admin'),
(43,'Devices_Controller','devices'),
(43,'Ifaces_Controller','iface'),
(43,'Ip_addresses_Controller','ip_address'),
(43,'Members_Controller','address'),
(43,'Members_Controller','currentcredit'),
(43,'Members_Controller','debit'),
(43,'Members_Controller','en_fee'),
(43,'Members_Controller','entrance_date'),
(43,'Members_Controller','fees'),
(43,'Members_Controller','members'),
(43,'Members_Controller','name'),
(43,'Members_Controller','qos_ceil'),
(43,'Members_Controller','qos_rate'),
(43,'Users_Controller','additional_contacts'),
(43,'Users_Controller','login'),
(43,'Users_Controller','users'),
(43,'Works_Controller','work'),
(44,'Users_Controller','application_password'),
(44,'Users_Controller','login'),
(44,'Users_Controller','password'),
(44,'Users_Controller','users'),
(47,'Devices_Controller','admin'),
(47,'Devices_Controller','devices'),
(47,'Ifaces_Controller','iface'),
(47,'Ip_addresses_Controller','ip_address'),
(47,'Links_Controller','link'),
(47,'Subnets_Controller','subnet'),
(47,'Vlans_Controller','vlan'),
(49,'Devices_Controller','devices'),
(49,'Devices_Controller','engineer'),
(49,'Ifaces_Controller','iface'),
(49,'Ip_addresses_Controller','ip_address'),
(49,'Links_Controller','link'),
(49,'Subnets_Controller','subnet'),
(49,'Tools_Controller','tools'),
(49,'Ulogd_Controller','ip_address'),
(49,'Ulogd_Controller','member'),
(49,'Vlans_Controller','vlan'),
(49,'Works_Controller','work'),
(51,'Accounts_Controller','accounts'),
(51,'Accounts_Controller','bank_accounts'),
(51,'Accounts_Controller','bank_statements'),
(51,'Accounts_Controller','bank_transfers'),
(51,'Accounts_Controller','invoices'),
(51,'Accounts_Controller','transfers'),
(51,'Accounts_Controller','unidentified_transfers'),
(51,'Address_points_Controller','address_point'),
(51,'Address_points_Controller','street'),
(51,'Address_points_Controller','town'),
(51,'Comments_Controller','requests'),
(51,'Comments_Controller','works'),
(51,'Devices_Controller','admin'),
(51,'Devices_Controller','engineer'),
(51,'Members_Controller','address'),
(51,'Members_Controller','comment'),
(51,'Members_Controller','currentcredit'),
(51,'Members_Controller','debit'),
(51,'Members_Controller','en_fee'),
(51,'Members_Controller','entrance_date'),
(51,'Members_Controller','fees'),
(51,'Members_Controller','leaving_date'),
(51,'Members_Controller','locked'),
(51,'Members_Controller','members'),
(51,'Members_Controller','membership_interrupts'),
(51,'Members_Controller','name'),
(51,'Members_Controller','organization_id'),
(51,'Members_Controller','qos_ceil'),
(51,'Members_Controller','qos_rate'),
(51,'Members_Controller','registration'),
(51,'Members_Controller','type'),
(51,'Members_Controller','user_id'),
(51,'Messages_Controller','member'),
(51,'Messages_Controller','message'),
(51,'Requests_Controller','request'),
(51,'Subnets_Controller','redirect'),
(51,'Users_Controller','additional_contacts'),
(51,'Users_Controller','comment'),
(51,'Users_Controller','login'),
(51,'Users_Controller','password'),
(51,'Users_Controller','users'),
(51,'Work_reports_Controller','work_report'),
(51,'Works_Controller','work'),
(52,'Accounts_Controller','bank_statements'),
(52,'Devices_Controller','admin'),
(52,'Devices_Controller','devices'),
(52,'Ifaces_Controller','iface'),
(52,'Ip_addresses_Controller','ip_address'),
(52,'Links_Controller','link'),
(52,'Messages_Controller','member'),
(52,'Messages_Controller','message'),
(52,'Subnets_Controller','subnet'),
(52,'Vlans_Controller','vlan'),
(54,'Members_Controller','registration'),
(54,'Works_Controller','work'),
(56,'Accounts_Controller','accounts'),
(56,'Accounts_Controller','bank_accounts'),
(56,'Accounts_Controller','bank_transfers'),
(56,'Accounts_Controller','invoices'),
(56,'Accounts_Controller','transfers'),
(56,'Accounts_Controller','unidentified_transfers'),
(56,'Devices_Controller','admin'),
(56,'Devices_Controller','devices'),
(56,'Ifaces_Controller','iface'),
(56,'Ip_addresses_Controller','ip_address'),
(56,'Links_Controller','link'),
(56,'Members_Controller','address'),
(56,'Members_Controller','comment'),
(56,'Members_Controller','currentcredit'),
(56,'Members_Controller','debit'),
(56,'Members_Controller','en_fee'),
(56,'Members_Controller','entrance_date'),
(56,'Members_Controller','fees'),
(56,'Members_Controller','members'),
(56,'Members_Controller','name'),
(56,'Members_Controller','qos_ceil'),
(56,'Members_Controller','qos_rate'),
(56,'Members_Controller','type'),
(56,'Subnets_Controller','subnet'),
(56,'Users_Controller','additional_contacts'),
(56,'Users_Controller','comment'),
(56,'Users_Controller','login'),
(56,'Users_Controller','password'),
(56,'Users_Controller','users'),
(56,'Vlans_Controller','vlan'),
(56,'Work_reports_Controller','work_report'),
(56,'Works_Controller','work'),
(57,'Translations_Controller','translation'),
(58,'Members_Controller','address'),
(58,'Members_Controller','comment'),
(58,'Members_Controller','members'),
(58,'Members_Controller','name'),
(58,'Members_Controller','organization_id'),
(58,'Members_Controller','qos_ceil'),
(58,'Members_Controller','qos_rate'),
(58,'Members_Controller','type'),
(58,'Users_Controller','additional_contacts'),
(58,'Users_Controller','comment'),
(58,'Users_Controller','login'),
(58,'Users_Controller','users'),
(59,'Address_points_Controller','address_point'),
(59,'Address_points_Controller','street'),
(59,'Address_points_Controller','town'),
(59,'Members_Controller','entrance_date'),
(59,'Users_Controller','additional_contacts'),
(59,'Users_Controller','login'),
(59,'Users_Controller','member'),
(59,'Users_Controller','password'),
(60,'Members_Controller','address'),
(60,'Members_Controller','comment'),
(60,'Members_Controller','members'),
(60,'Members_Controller','name'),
(60,'Users_Controller','additional_contacts'),
(60,'Users_Controller','comment'),
(60,'Users_Controller','login'),
(60,'Users_Controller','password'),
(60,'Users_Controller','users'),
(60,'Works_Controller','work'),
(62,'Works_Controller','work'),
(64,'Requests_Controller','request'),
(64,'Users_Controller','keys'),
(64,'Work_reports_Controller','work_report'),
(64,'Works_Controller','work'),
(65,'Users_Controller','application_password'),
(66,'Users_Controller','application_password'),
(67,'Members_Controller','currentcredit'),
(67,'Members_Controller','debit'),
(67,'Members_Controller','en_fee'),
(67,'Members_Controller','leaving_date'),
(67,'Members_Controller','membership_interrupts'),
(67,'Members_Controller','registration'),
(67,'Works_Controller','work'),
(68,'Devices_Controller','admin'),
(69,'Devices_Controller','admin'),
(70,'Devices_Controller','login'),
(70,'Devices_Controller','password'),
(71,'Devices_Controller','login'),
(71,'Devices_Controller','password'),
(72,'Phone_invoices_Controller','dumps'),
(72,'Phone_invoices_Controller','user_invoices'),
(73,'Private_phone_contacts_Controller','contacts'),
(74,'Users_Controller','additional_contacts'),
(75,'Members_Controller','fees'),
(76,'Comments_Controller','requests'),
(76,'Comments_Controller','works'),
(77,'Allowed_subnets_Controller','allowed_subnet'),
(78,'Clouds_Controller','clouds'),
(79,'Variable_Symbols_Controller','variable_symbols'),
(80,'Logs_Controller','logs'),
(81,'Login_logs_Controller','logs'),
(82,'Login_logs_Controller','logs'),
(83,'Connection_Requests_Controller','request'),
(84,'Connection_Requests_Controller','request'),
(85,'Device_active_links_Controller','display_device_active_links'),
(86,'Members_Controller','registration_export'),
(87,'Members_Controller','registration_export'),
(88,'Members_Controller','members'),
(89,'Connection_Requests_Controller','request'),
(90,'Office_Controller','keys');
/*!40000 ALTER TABLE `axo_map` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `axo_sections`
--

DROP TABLE IF EXISTS `axo_sections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `axo_sections` (
  `id` int(11) NOT NULL DEFAULT 0,
  `value` varchar(230) NOT NULL,
  `name` varchar(230) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `value_axo_sections` (`value`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `axo_sections`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `axo_sections` WRITE;
/*!40000 ALTER TABLE `axo_sections` DISABLE KEYS */;
INSERT INTO `axo_sections` VALUES
(13,'Members_Controller','Regular members'),
(14,'Users_Controller','Users of regular members'),
(16,'Accounts_Controller','Accounts, transfers, bank accounts and bank transfers'),
(17,'Devices_Controller','Devices and other dependent objects'),
(18,'Translations_Controller','Translations'),
(19,'Settings_Controller','Settings'),
(20,'Address_points_Controller','Address points'),
(22,'Messages_Controller','Controller used for handling messages for redirection including setting redirection for IP addresses, members and subnets.'),
(24,'Phone_invoices_Controller','Phone invoice managing'),
(25,'Private_phone_contacts_Controller','Private phone contacts managing'),
(26,'Ulogd_Controller','Network traffics of ip addresses and members'),
(27,'Clouds_Controller','Clouds managing'),
(28,'Variable_Symbols_Controller','Variable symbols managing'),
(29,'Logs_Controller','Logs of operations on data'),
(30,'Login_logs_Controller','Logs of operations on data'),
(31,'Connection_Requests_Controller','Connection requests handling'),
(32,'Stats_Controller','Stats'),
(33,'Notifications_Controller','Notifications'),
(34,'Redirect_Controller','Redirection'),
(35,'Members_Whitelists_Controller','Members Whitelists'),
(36,'Sms_Controller','SMS'),
(37,'Email_queues_Controller','Email queues'),
(38,'Fees_Controller','Fees'),
(39,'Acl_Controller','ACL'),
(40,'Aro_groups_Controller','ARO Groups'),
(41,'Enum_types_Controller','Enumeration types'),
(42,'Phone_operators_Controller','Phone oprators'),
(43,'Filter_queries_Controller','Filter queries'),
(44,'Export_Controller','Export'),
(45,'Device_templates_Controller','Device templates'),
(46,'Speed_classes_Controller','Speed classes'),
(47,'Dns_Controller','Manages DNS zones'),
(48,'Api_Controller','API management'),
(49,'Sequences_Controller','Manages sequences');
/*!40000 ALTER TABLE `axo_sections` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `bank_accounts`
--

DROP TABLE IF EXISTS `bank_accounts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_accounts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(254) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  `account_nr` varchar(254) DEFAULT NULL,
  `bank_nr` varchar(20) DEFAULT NULL,
  `type` int(11) NOT NULL DEFAULT 0,
  `settings` text DEFAULT NULL COMMENT 'JSON',
  `IBAN` varchar(254) DEFAULT NULL,
  `SWIFT` varchar(254) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `bank_accounts_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_accounts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `bank_accounts` WRITE;
/*!40000 ALTER TABLE `bank_accounts` DISABLE KEYS */;
INSERT INTO `bank_accounts` VALUES
(1,'Test',1,'123456','123',0,NULL,'','');
/*!40000 ALTER TABLE `bank_accounts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `bank_accounts_automatical_downloads`
--

DROP TABLE IF EXISTS `bank_accounts_automatical_downloads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_accounts_automatical_downloads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bank_account_id` int(11) NOT NULL,
  `type` smallint(6) NOT NULL,
  `attribute` varchar(255) DEFAULT NULL,
  `email_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `sms_enabled` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `bank_account_id_fk` (`bank_account_id`),
  CONSTRAINT `bank_account_id_fk` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_accounts_automatical_downloads`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `bank_accounts_automatical_downloads` WRITE;
/*!40000 ALTER TABLE `bank_accounts_automatical_downloads` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_accounts_automatical_downloads` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `bank_statements`
--

DROP TABLE IF EXISTS `bank_statements`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_statements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `bank_account_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `statement_number` int(11) DEFAULT NULL,
  `type` varchar(40) DEFAULT NULL,
  `from` datetime DEFAULT NULL,
  `to` datetime DEFAULT NULL,
  `opening_balance` double DEFAULT NULL,
  `closing_balance` double DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bank_account_id` (`bank_account_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `bank_statements_ibfk_1` FOREIGN KEY (`bank_account_id`) REFERENCES `bank_accounts` (`id`),
  CONSTRAINT `bank_statements_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_statements`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `bank_statements` WRITE;
/*!40000 ALTER TABLE `bank_statements` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_statements` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `bank_transfers`
--

DROP TABLE IF EXISTS `bank_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `bank_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `origin_id` int(11) DEFAULT NULL COMMENT 'id of the origin bank account in bank_accounts table',
  `destination_id` int(11) DEFAULT NULL COMMENT 'id of the destination bank account in bank_accounts table',
  `transfer_id` int(11) DEFAULT NULL,
  `bank_statement_id` int(11) DEFAULT NULL,
  `transaction_code` bigint(20) DEFAULT NULL,
  `number` int(11) DEFAULT NULL COMMENT 'Line number or number of the bank listing item',
  `variable_symbol` bigint(20) DEFAULT NULL,
  `constant_symbol` bigint(20) DEFAULT NULL,
  `specific_symbol` bigint(20) DEFAULT NULL,
  `comment` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `origin_id` (`origin_id`),
  KEY `destination_id` (`destination_id`),
  KEY `transfer_id` (`transfer_id`),
  KEY `number` (`number`,`variable_symbol`),
  KEY `bank_statement_id` (`bank_statement_id`),
  CONSTRAINT `bank_transfers_ibfk_1` FOREIGN KEY (`origin_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_transfers_ibfk_2` FOREIGN KEY (`destination_id`) REFERENCES `bank_accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_transfers_ibfk_3` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `bank_transfers_ibfk_4` FOREIGN KEY (`bank_statement_id`) REFERENCES `bank_statements` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `bank_transfers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `bank_transfers` WRITE;
/*!40000 ALTER TABLE `bank_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `bank_transfers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `cash`
--

DROP TABLE IF EXISTS `cash`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `cash` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `transfer_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `transfer_id` (`transfer_id`),
  CONSTRAINT `cash_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cash_ibfk_2` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='implements cash deposits and withdrawals ';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `cash`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `cash` WRITE;
/*!40000 ALTER TABLE `cash` DISABLE KEYS */;
/*!40000 ALTER TABLE `cash` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `clouds`
--

DROP TABLE IF EXISTS `clouds`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clouds` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clouds`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `clouds` WRITE;
/*!40000 ALTER TABLE `clouds` DISABLE KEYS */;
/*!40000 ALTER TABLE `clouds` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `clouds_subnets`
--

DROP TABLE IF EXISTS `clouds_subnets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clouds_subnets` (
  `cloud_id` int(11) NOT NULL,
  `subnet_id` int(11) NOT NULL,
  PRIMARY KEY (`cloud_id`,`subnet_id`),
  KEY `subnet_id` (`subnet_id`),
  CONSTRAINT `clouds_subnets_ibfk_1` FOREIGN KEY (`cloud_id`) REFERENCES `clouds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clouds_subnets_ibfk_2` FOREIGN KEY (`subnet_id`) REFERENCES `subnets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Join table between subnets and clouds.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clouds_subnets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `clouds_subnets` WRITE;
/*!40000 ALTER TABLE `clouds_subnets` DISABLE KEYS */;
/*!40000 ALTER TABLE `clouds_subnets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `clouds_users`
--

DROP TABLE IF EXISTS `clouds_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `clouds_users` (
  `cloud_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`cloud_id`,`user_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `clouds_users_ibfk_1` FOREIGN KEY (`cloud_id`) REFERENCES `clouds` (`id`) ON DELETE CASCADE,
  CONSTRAINT `clouds_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Join table between users and clouds.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `clouds_users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `clouds_users` WRITE;
/*!40000 ALTER TABLE `clouds_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `clouds_users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `comments`
--

DROP TABLE IF EXISTS `comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `comments_thread_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `text` text NOT NULL,
  `datetime` datetime NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `comments_thread_id` (`comments_thread_id`),
  CONSTRAINT `comments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `comments_ibfk_2` FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `comments` WRITE;
/*!40000 ALTER TABLE `comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `comments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `comments_threads`
--

DROP TABLE IF EXISTS `comments_threads`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `comments_threads` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `comments_threads`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `comments_threads` WRITE;
/*!40000 ALTER TABLE `comments_threads` DISABLE KEYS */;
/*!40000 ALTER TABLE `comments_threads` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `config`
--

DROP TABLE IF EXISTS `config`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `config` (
  `name` varchar(100) NOT NULL,
  `value` text NOT NULL,
  PRIMARY KEY (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `config`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `config` WRITE;
/*!40000 ALTER TABLE `config` DISABLE KEYS */;
INSERT INTO `config` VALUES
('address_ranges',''),
('api_enabled','1'),
('approval_enabled','1'),
('cgi_arp_url','http://{GATEWAY_IP_ADDRESS}/cgi-bin/arp.cgi?ip_address={IP_ADDRESS}'),
('cgi_enabled','1'),
('connection_request_device_default_type','7'),
('connection_request_device_types','66:24:8:17:7:9:10:26'),
('connection_request_enable','1'),
('connection_request_info',''),
('currency','CZK'),
('cuzk_whisper_enabled','1'),
('cuzk_whisper_url',''),
('db_schema_version','1.2.0'),
('deduct_day','15'),
('deduct_fees_automatically_enabled','1'),
('default_country','55'),
('default_member_fast_add','1'),
('default_request_approval_template','1'),
('default_request_support_approval_template','2'),
('default_work_approval_template','1'),
('default_work_report_approval_template','1'),
('device_add_auto_link_enabled','1'),
('dhcp_server_reload_timeout','1800'),
('dns_server_reload_timeout','1800'),
('dns_servers','8.8.8.8\n1.1.1.1'),
('domain','localhost'),
('email_default_email','no-reply@freenetis.org'),
('email_driver','native'),
('email_enabled','1'),
('export_header_bank_account','1'),
('finance_enabled','1'),
('forgotten_password','1'),
('former_member_auto_device_remove','1'),
('grid_hide_on_first_load','0'),
('index_page','0'),
('keys_enabled','1'),
('mapycz_token',''),
('member_sequence_numbers_enabled','1'),
('members_age_min_limit','15'),
('membership_interrupt_enabled','1'),
('membership_interrupt_maximum','1'),
('membership_interrupt_minimum','1'),
('module_status_timeout','2'),
('monitoring_enabled','1'),
('networks_enabled','1'),
('notification_enabled','1'),
('phone_invoices_enabled','1'),
('protocol','http'),
('qos_enabled','1'),
('redirection_enabled','1'),
('registration_form_info',''),
('registration_info',''),
('registration_license',''),
('ruian_url',''),
('security_password_length','8'),
('security_password_level','3'),
('self_registration','1'),
('self_registration_applicant_email_not_required','1'),
('self_registration_enable_additional_payment','1'),
('self_registration_enable_approval_without_registration','1'),
('sms_driver','2'),
('sms_driver_state2','2'),
('sms_driver_state3','2'),
('sms_enabled','1'),
('sms_hostname2',''),
('sms_password2',''),
('sms_password3',''),
('sms_sender_number','420123456789'),
('sms_test_mode3',''),
('sms_user2',''),
('sms_user3',''),
('snmp_enabled','1'),
('suffix','/'),
('ticket_notification_technicians','1'),
('ticket_system_enabled','1'),
('ticket_technicians_autowatch','1'),
('ticket_watching_add','1'),
('ticket_watching_aro_group_id','32'),
('ticket_watching_comments','1'),
('ticket_watching_edit','1'),
('ticket_watching_enabled','1'),
('title','Freenetis'),
('upgrade_midpoint_error',''),
('user_email_duplicities_enabled','1'),
('user_phone_duplicities_enabled','1'),
('users_birthday_empty_enabled','1'),
('variable_key_generator_id','checksum'),
('vtiger_integration','1'),
('works_enabled','1');
/*!40000 ALTER TABLE `config` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `connection_requests`
--

DROP TABLE IF EXISTS `connection_requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `connection_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL COMMENT 'Owner of the connection',
  `added_user_id` int(11) DEFAULT NULL COMMENT 'Who made request',
  `decided_user_id` int(11) DEFAULT NULL COMMENT 'User who approve/reject this connection request.',
  `state` int(11) DEFAULT 0,
  `created_at` datetime NOT NULL,
  `decided_at` datetime DEFAULT NULL,
  `ip_address` varchar(39) NOT NULL,
  `subnet_id` int(11) NOT NULL,
  `mac_address` varchar(17) NOT NULL,
  `device_id` int(11) DEFAULT NULL COMMENT 'ID of the device that was created from this connection request or null.',
  `device_type_id` int(11) DEFAULT NULL,
  `device_template_id` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL COMMENT 'Comment of user who made request',
  `comments_thread_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id_fk` (`member_id`),
  KEY `added_user_id_fk` (`added_user_id`),
  KEY `decided_user_id_fk` (`decided_user_id`),
  KEY `subnet_id_fk` (`subnet_id`),
  KEY `device_id_fk` (`device_id`),
  KEY `device_type_id_fk` (`device_type_id`),
  KEY `device_template_id_fk` (`device_template_id`),
  KEY `comments_thread_id_fk` (`comments_thread_id`),
  CONSTRAINT `added_user_id_fk` FOREIGN KEY (`added_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `comments_thread_id_fk` FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`) ON DELETE SET NULL,
  CONSTRAINT `decided_user_id_fk` FOREIGN KEY (`decided_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `device_id_fk` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE SET NULL,
  CONSTRAINT `device_template_id_fk` FOREIGN KEY (`device_template_id`) REFERENCES `device_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `device_type_id_fk` FOREIGN KEY (`device_type_id`) REFERENCES `enum_types` (`id`) ON DELETE SET NULL,
  CONSTRAINT `member_id_fk` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subnet_id_fk` FOREIGN KEY (`subnet_id`) REFERENCES `subnets` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `connection_requests`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `connection_requests` WRITE;
/*!40000 ALTER TABLE `connection_requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `connection_requests` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `contacts`
--

DROP TABLE IF EXISTS `contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` int(11) NOT NULL,
  `value` varchar(255) DEFAULT NULL,
  `verify` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `type` (`type`),
  KEY `value` (`value`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contacts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `contacts` WRITE;
/*!40000 ALTER TABLE `contacts` DISABLE KEYS */;
INSERT INTO `contacts` VALUES
(1,21,'123456789',0),
(2,20,'test@test.cz',0);
/*!40000 ALTER TABLE `contacts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `contacts_countries`
--

DROP TABLE IF EXISTS `contacts_countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `contacts_countries` (
  `contact_id` int(11) NOT NULL,
  `country_id` smallint(6) NOT NULL,
  PRIMARY KEY (`contact_id`,`country_id`),
  KEY `country_id` (`country_id`),
  CONSTRAINT `contacts_countries_ibfk_1` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contacts_countries_ibfk_2` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contacts_countries_ibfk_3` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE,
  CONSTRAINT `contacts_countries_ibfk_4` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Relation between phone number in contacts to countries.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `contacts_countries`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `contacts_countries` WRITE;
/*!40000 ALTER TABLE `contacts_countries` DISABLE KEYS */;
INSERT INTO `contacts_countries` VALUES
(1,55);
/*!40000 ALTER TABLE `contacts_countries` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `countries`
--

DROP TABLE IF EXISTS `countries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `countries` (
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `country_name` varchar(100) NOT NULL COMMENT 'Country name in english',
  `country_iso` char(3) NOT NULL COMMENT 'ISO 3166-1 alpha-3',
  `country_code` varchar(4) NOT NULL COMMENT 'Telefone prefix of country',
  `enabled` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=235 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `countries`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `countries` WRITE;
/*!40000 ALTER TABLE `countries` DISABLE KEYS */;
INSERT INTO `countries` VALUES
(1,'Afghanistan','AFG','93',1),
(2,'Albania','ALB','355',1),
(3,'Algeria','DZA','213',1),
(4,'American Samoa','ASM','1684',1),
(5,'Andorra','AND','376',1),
(6,'Angola','AGO','244',1),
(7,'Anguilla','AIA','1264',1),
(8,'Antarctica','ATA','672',1),
(9,'Antigua and Barbuda','ATG','1268',1),
(10,'Argentina','ARG','54',1),
(11,'Armenia','ARM','374',1),
(12,'Aruba','ABW','297',1),
(13,'Australia','AUS','61',1),
(14,'Austria','AUT','43',1),
(15,'Azerbaijan','AZE','994',1),
(16,'Bahamas','BHS','1242',1),
(17,'Bahrain','BHR','973',1),
(18,'Bangladesh','BGD','880',1),
(19,'Barbados','BRB','1246',1),
(20,'Belarus','BLR','375',1),
(21,'Belgium','BEL','32',1),
(22,'Belize','BLZ','501',1),
(23,'Benin','BEN','229',1),
(24,'Bermuda','BMU','1441',1),
(25,'Bhutan','BTN','975',1),
(26,'Bolivia','BOL','591',1),
(27,'Bosnia and Herzegovina','BIH','387',1),
(28,'Botswana','BWA','267',1),
(29,'Brazil','BRA','55',1),
(30,'British Indian Ocean Territory','IOT','',1),
(31,'British Virgin Islands','VGB','1284',1),
(32,'Brunei','BRN','673',1),
(33,'Bulgaria','BGR','359',1),
(34,'Burkina Faso','BFA','226',1),
(35,'Burma (Myanmar)','MMR','95',1),
(36,'Burundi','BDI','257',1),
(37,'Cambodia','KHM','855',1),
(38,'Cameroon','CMR','237',1),
(39,'Canada','CAN','1',1),
(40,'Cape Verde','CPV','238',1),
(41,'Cayman Islands','CYM','1345',1),
(42,'Central African Republic','CAF','236',1),
(43,'Chad','TCD','235',1),
(44,'Chile','CHL','56',1),
(45,'China','CHN','86',1),
(46,'Christmas Island','CXR','61',1),
(47,'Cocos (Keeling) Islands','CCK','61',1),
(48,'Colombia','COL','57',1),
(49,'Comoros','COM','269',1),
(50,'Cook Islands','COK','682',1),
(51,'Costa Rica','CRC','506',1),
(52,'Croatia','HRV','385',1),
(53,'Cuba','CUB','53',1),
(54,'Cyprus','CYP','357',1),
(55,'Czech Republic','CZE','420',1),
(56,'Democratic Republic of the Congo','COD','243',1),
(57,'Denmark','DNK','45',1),
(58,'Djibouti','DJI','253',1),
(59,'Dominica','DMA','1767',1),
(60,'Dominican Republic','DOM','1809',1),
(61,'Ecuador','ECU','593',1),
(62,'Egypt','EGY','20',1),
(63,'El Salvador','SLV','503',1),
(64,'Equatorial Guinea','GNQ','240',1),
(65,'Eritrea','ERI','291',1),
(66,'Estonia','EST','372',1),
(67,'Ethiopia','ETH','251',1),
(68,'Falkland Islands','FLK','500',1),
(69,'Faroe Islands','FRO','298',1),
(70,'Fiji','FJI','679',1),
(71,'Finland','FIN','358',1),
(72,'France','FRA','33',1),
(73,'French Polynesia','PYF','689',1),
(74,'Gabon','GAB','241',1),
(75,'Gambia','GMB','220',1),
(76,'Georgia','GEO','995',1),
(77,'Germany','DEU','49',1),
(78,'Ghana','GHA','233',1),
(79,'Gibraltar','GIB','350',1),
(80,'Greece','GRC','30',1),
(81,'Greenland','GRL','299',1),
(82,'Grenada','GRD','1473',1),
(83,'Guam','GUM','1671',1),
(84,'Guatemala','GTM','502',1),
(85,'Guinea','GIN','224',1),
(86,'Guinea-Bissau','GNB','245',1),
(87,'Guyana','GUY','592',1),
(88,'Haiti','HTI','509',1),
(89,'Holy See (Vatican City)','VAT','39',1),
(90,'Honduras','HND','504',1),
(91,'Hong Kong','HKG','852',1),
(92,'Hungary','HUN','36',1),
(93,'Iceland','IS','354',1),
(94,'India','IND','91',1),
(95,'Indonesia','IDN','62',1),
(96,'Iran','IRN','98',1),
(97,'Iraq','IRQ','964',1),
(98,'Ireland','IRL','353',1),
(99,'Isle of Man','IMN','44',1),
(100,'Israel','ISR','972',1),
(101,'Italy','ITA','39',1),
(102,'Ivory Coast','CIV','225',1),
(103,'Jamaica','JAM','1876',1),
(104,'Japan','JPN','81',1),
(105,'Jersey','JEY','',1),
(106,'Jordan','JOR','962',1),
(107,'Kazakhstan','KAZ','7',1),
(108,'Kenya','KEN','254',1),
(109,'Kiribati','KIR','686',1),
(110,'Kuwait','KWT','965',1),
(111,'Kyrgyzstan','KGZ','996',1),
(112,'Laos','LAO','856',1),
(113,'Latvia','LVA','371',1),
(114,'Lebanon','LBN','961',1),
(115,'Lesotho','LSO','266',1),
(116,'Liberia','LBR','231',1),
(117,'Libya','LBY','218',1),
(118,'Liechtenstein','LIE','423',1),
(119,'Lithuania','LTU','370',1),
(120,'Luxembourg','LUX','352',1),
(121,'Macau','MAC','853',1),
(122,'Macedonia','MKD','389',1),
(123,'Madagascar','MDG','261',1),
(124,'Malawi','MWI','265',1),
(125,'Malaysia ','MYS','60',1),
(126,'Maldives','MDV','960',1),
(127,'Mali','MLI','223',1),
(128,'Malta','MLT','356',1),
(129,'Marshall Islands','MHL','692',1),
(130,'Mauritania','MRT','222',1),
(131,'Mauritius','MUS','230',1),
(132,'Mayotte ','MYT','262',1),
(133,'Mexico','MEX','52',1),
(134,'Micronesia','FSM','691',1),
(135,'Moldova','MDA','373',1),
(136,'Monaco','MCO','377',1),
(137,'Mongolia ','MNG','976',1),
(138,'Montenegro ','MNE','382',1),
(139,'Montserrat','MSR','1664',1),
(140,'Morocco','MAR','212',1),
(141,'Mozambique','MOZ','258',1),
(142,'Namibia ','NAM','264',1),
(143,'Nauru','NRU','674',1),
(144,'Nepal','NPL','977',1),
(145,'Netherlands','NLD','31',1),
(146,'Netherlands Antilles','ANT','599',1),
(147,'New Caledonia','NCL','687',1),
(148,'New Zealand ','NZL','64',1),
(149,'Nicaragua','NIC','505',1),
(150,'Niger','NER','227',1),
(151,'Nigeria','NGA','234',1),
(152,'Niue','NIU','683',1),
(153,'Norfolk Island','NFK','672',1),
(154,'North Korea','PRK','850',1),
(155,'Northern Mariana Islands','MNP','1670',1),
(156,'Norway','NOR','47',1),
(157,'Oman','OMN','968',1),
(158,'Pakistan','PAK','92',1),
(159,'Palau','PLW','680',1),
(160,'Panama','PAN','507',1),
(161,'Papua New Guinea','PNG','675',1),
(162,'Paraguay','PRY','595',1),
(163,'Peru ','PER','51',1),
(164,'Philippines','PHL','63',1),
(165,'Pitcairn Islands','PCN','870',1),
(166,'Poland','POL','48',1),
(167,'Portugal','PRT','351',1),
(168,'Puerto Rico','PRI','1',1),
(169,'Qatar','QAT','974',1),
(170,'Republic of the Congo','COG','242',1),
(171,'Romania','ROU','40',1),
(172,'Russia','RUS','7',1),
(173,'Rwanda','RWA','250',1),
(174,'Saint Barthelemy','BLM','590',1),
(175,'Saint Helena','SHN','290',1),
(176,'Saint Kitts and Nevis ','KNA','1869',1),
(177,'Saint Lucia','LCA','1758',1),
(178,'Saint Martin','MAF','1599',1),
(179,'Saint Pierre and Miquelon','SPM','508',1),
(180,'Saint Vincent and the Grenadines','VCT','1784',1),
(181,'Samoa','WSM','685',1),
(182,'San Marino','SMR','378',1),
(183,'Sao Tome and Principe','STP','239',1),
(184,'Saudi Arabia','SAU','966',1),
(185,'Senegal','SEN','221',1),
(186,'Serbia','SRB','381',1),
(187,'Seychelles','SYC','248',1),
(188,'Sierra Leone','SLE','232',1),
(189,'Singapore','SGP','65',1),
(190,'Slovakia','SVK','421',1),
(191,'Slovenia','SVN','386',1),
(192,'Solomon Islands','SLB','677',1),
(193,'Somalia','SOM','252',1),
(194,'South Africa','ZAF','27',1),
(195,'South Korea','KOR','82',1),
(196,'Spain','ESP','34',1),
(197,'Sri Lanka','LKA','94',1),
(198,'Sudan','SDN','249',1),
(199,'Suriname','SUR','597',1),
(200,'Svalbard','SJM','',1),
(201,'Swaziland','SWZ','268',1),
(202,'Sweden','SWE','46',1),
(203,'Switzerland','CHE','41',1),
(204,'Syria','SYR','963',1),
(205,'Taiwan','TWN','886',1),
(206,'Tajikistan','TJK','992',1),
(207,'Tanzania','TZA','255',1),
(208,'Thailand','THA','66',1),
(209,'Timor-Leste','TLS','670',1),
(210,'Togo','TGO','228',1),
(211,'Tokelau','TKL','690',1),
(212,'Tonga','TON','676',1),
(213,'Trinidad and Tobago','TTO','1868',1),
(214,'Tunisia','TUN','216',1),
(215,'Turkey','TUR','90',1),
(216,'Turkmenistan','TKM','993',1),
(217,'Turks and Caicos Islands','TCA','1649',1),
(218,'Tuvalu','TUV','688',1),
(219,'Uganda','UGA','256',1),
(220,'Ukraine','UKR','380',1),
(221,'United Arab Emirates','ARE','971',1),
(222,'United Kingdom','GBR','44',1),
(223,'United States','USA','1',1),
(224,'Uruguay','URY','598',1),
(225,'US Virgin Islands','VIR','1340',1),
(226,'Uzbekistan','UZB','998',1),
(227,'Vanuatu','VUT','678',1),
(228,'Venezuela','VEN','58',1),
(229,'Vietnam','VNM','84',1),
(230,'Wallis and Futuna','WLF','681',1),
(231,'Western Sahara','ESH','',1),
(232,'Yemen','YEM','967',1),
(233,'Zambia','ZMB','260',1),
(234,'Zimbabwe','ZWE','263',1);
/*!40000 ALTER TABLE `countries` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `device_active_links`
--

DROP TABLE IF EXISTS `device_active_links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `device_active_links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `url_pattern` varchar(255) NOT NULL,
  `name` varchar(50) NOT NULL,
  `title` varchar(50) NOT NULL,
  `show_in_user_grid` tinyint(4) NOT NULL,
  `show_in_grid` tinyint(4) NOT NULL,
  `as_form` tinyint(4) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `device_active_links`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `device_active_links` WRITE;
/*!40000 ALTER TABLE `device_active_links` DISABLE KEYS */;
/*!40000 ALTER TABLE `device_active_links` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `device_active_links_map`
--

DROP TABLE IF EXISTS `device_active_links_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `device_active_links_map` (
  `device_active_link_id` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `type` smallint(6) NOT NULL,
  KEY `device_active_link_id` (`device_active_link_id`,`device_id`),
  CONSTRAINT `device_active_links_map_ibfk_1` FOREIGN KEY (`device_active_link_id`) REFERENCES `device_active_links` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `device_active_links_map`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `device_active_links_map` WRITE;
/*!40000 ALTER TABLE `device_active_links_map` DISABLE KEYS */;
/*!40000 ALTER TABLE `device_active_links_map` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `device_admins`
--

DROP TABLE IF EXISTS `device_admins`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `device_admins` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_id` int(11) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `device_id` (`device_id`),
  CONSTRAINT `device_admins_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `device_admins_ibfk_2` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `device_admins`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `device_admins` WRITE;
/*!40000 ALTER TABLE `device_admins` DISABLE KEYS */;
/*!40000 ALTER TABLE `device_admins` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `device_engineers`
--

DROP TABLE IF EXISTS `device_engineers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `device_engineers` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `device_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `device_id` (`device_id`),
  CONSTRAINT `device_engineers_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `device_engineers_ibfk_2` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `device_engineers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `device_engineers` WRITE;
/*!40000 ALTER TABLE `device_engineers` DISABLE KEYS */;
/*!40000 ALTER TABLE `device_engineers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `device_templates`
--

DROP TABLE IF EXISTS `device_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `device_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `enum_type_id` int(11) NOT NULL,
  `name` varchar(80) NOT NULL,
  `values` text NOT NULL,
  `default` tinyint(4) NOT NULL DEFAULT 0,
  `autobackup_type` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `device_templates_category_id` (`enum_type_id`),
  CONSTRAINT `device_templates_ibfk_enum_type` FOREIGN KEY (`enum_type_id`) REFERENCES `enum_types` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `device_templates`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `device_templates` WRITE;
/*!40000 ALTER TABLE `device_templates` DISABLE KEYS */;
/*!40000 ALTER TABLE `device_templates` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `devices`
--

DROP TABLE IF EXISTS `devices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `devices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL,
  `address_point_id` int(11) DEFAULT NULL,
  `name` varchar(255) DEFAULT NULL,
  `type` int(11) NOT NULL,
  `trade_name` varchar(50) DEFAULT NULL,
  `operating_system` tinyint(4) DEFAULT NULL,
  `PPPoE_logging_in` tinyint(4) DEFAULT NULL,
  `login` varchar(30) DEFAULT NULL,
  `password` varchar(30) DEFAULT NULL,
  `access_time` datetime DEFAULT NULL,
  `price` double DEFAULT NULL,
  `payment_rate` double DEFAULT NULL,
  `buy_date` date DEFAULT NULL,
  `comment` varchar(254) DEFAULT NULL,
  `autobackup_type` smallint(6) DEFAULT NULL,
  `autobackup_state` smallint(6) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `address_point_id` (`address_point_id`),
  CONSTRAINT `devices_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `devices_ibfk_2` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `devices`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `devices` WRITE;
/*!40000 ALTER TABLE `devices` DISABLE KEYS */;
INSERT INTO `devices` VALUES
(1,1,1,'Test device',9,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL);
/*!40000 ALTER TABLE `devices` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `dhcp_leases`
--

DROP TABLE IF EXISTS `dhcp_leases`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dhcp_leases` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_id` int(11) NOT NULL,
  `ip_address` varchar(15) NOT NULL,
  `mac_address` varchar(20) NOT NULL,
  `hostname` varchar(255) NOT NULL DEFAULT '''''',
  `start` datetime NOT NULL,
  `end` datetime NOT NULL,
  `count` int(11) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  KEY `ip_address` (`ip_address`),
  KEY `device_id` (`device_id`),
  KEY `mac_address` (`mac_address`),
  KEY `start` (`start`),
  KEY `end` (`end`),
  KEY `count` (`count`),
  CONSTRAINT `dhcp_leases_ibfk_1` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dhcp_leases`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `dhcp_leases` WRITE;
/*!40000 ALTER TABLE `dhcp_leases` DISABLE KEYS */;
/*!40000 ALTER TABLE `dhcp_leases` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `dns_records`
--

DROP TABLE IF EXISTS `dns_records`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dns_records` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dns_zone_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `ttl` varchar(30) NOT NULL,
  `type` varchar(10) NOT NULL,
  `value` text NOT NULL,
  `param` varchar(30) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `zone_id` (`dns_zone_id`),
  CONSTRAINT `dns_records_ibfk_1` FOREIGN KEY (`dns_zone_id`) REFERENCES `dns_zones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dns_records`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `dns_records` WRITE;
/*!40000 ALTER TABLE `dns_records` DISABLE KEYS */;
/*!40000 ALTER TABLE `dns_records` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `dns_zones`
--

DROP TABLE IF EXISTS `dns_zones`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dns_zones` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `zone` varchar(255) NOT NULL,
  `fqdn` varchar(255) NOT NULL,
  `ttl` varchar(30) NOT NULL,
  `nameserver` varchar(255) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `sn` varchar(12) NOT NULL,
  `refresh` varchar(30) NOT NULL,
  `retry` varchar(30) NOT NULL,
  `expire` varchar(30) NOT NULL,
  `nx` varchar(30) NOT NULL,
  `ip_address_id` int(11) NOT NULL,
  `access_time` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `nameserver` (`nameserver`),
  KEY `ip_address_id` (`ip_address_id`),
  CONSTRAINT `dns_zones_ibfk_1` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dns_zones`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `dns_zones` WRITE;
/*!40000 ALTER TABLE `dns_zones` DISABLE KEYS */;
/*!40000 ALTER TABLE `dns_zones` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `dns_zones_map`
--

DROP TABLE IF EXISTS `dns_zones_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `dns_zones_map` (
  `dns_zone_id` int(11) NOT NULL,
  `ip_address_id` int(11) NOT NULL,
  KEY `dns_zone_id` (`dns_zone_id`),
  KEY `ip_address_id` (`ip_address_id`),
  CONSTRAINT `dns_zones_map_ibfk_2` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`),
  CONSTRAINT `dns_zones_map_ibfk_3` FOREIGN KEY (`dns_zone_id`) REFERENCES `dns_zones` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `dns_zones_map`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `dns_zones_map` WRITE;
/*!40000 ALTER TABLE `dns_zones_map` DISABLE KEYS */;
/*!40000 ALTER TABLE `dns_zones_map` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `email_queues`
--

DROP TABLE IF EXISTS `email_queues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `email_queues` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `message_id` text DEFAULT NULL,
  `prev_email_queue_id` int(11) DEFAULT NULL COMMENT 'Internal link between messages',
  `from` varchar(255) NOT NULL,
  `from_name` varchar(255) DEFAULT NULL,
  `to` varchar(255) NOT NULL,
  `to_name` varchar(255) DEFAULT NULL,
  `subject` varchar(255) NOT NULL,
  `body` mediumtext NOT NULL,
  `body_plain_text` text DEFAULT NULL,
  `state` tinyint(4) NOT NULL,
  `access_time` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `create_date` datetime DEFAULT current_timestamp(),
  `hash` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `from` (`from`,`to`),
  KEY `prev_email_queue_id` (`prev_email_queue_id`),
  CONSTRAINT `email_queues_ibfk_1` FOREIGN KEY (`prev_email_queue_id`) REFERENCES `email_queues` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `email_queues`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `email_queues` WRITE;
/*!40000 ALTER TABLE `email_queues` DISABLE KEYS */;
/*!40000 ALTER TABLE `email_queues` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `enum_type_names`
--

DROP TABLE IF EXISTS `enum_type_names`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `enum_type_names` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_name` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=18 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enum_type_names`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `enum_type_names` WRITE;
/*!40000 ALTER TABLE `enum_type_names` DISABLE KEYS */;
INSERT INTO `enum_type_names` VALUES
(1,'Member types'),
(2,'Device types'),
(3,'User types'),
(4,'Contact types'),
(5,'Account types'),
(6,'Fees types'),
(7,'Account kinds'),
(8,'Wireless modes'),
(9,'Wireless norms'),
(10,'Antennas'),
(11,'Polarizations'),
(12,'Media'),
(14,'Redirect destination'),
(15,'Redirect action'),
(16,'backup platform'),
(17,'Ticket types');
/*!40000 ALTER TABLE `enum_type_names` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `enum_types`
--

DROP TABLE IF EXISTS `enum_types`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `enum_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type_id` int(11) NOT NULL,
  `value` varchar(254) DEFAULT NULL,
  `read_only` tinyint(1) DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `type_id` (`type_id`),
  CONSTRAINT `enum_types_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `enum_type_names` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=82 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `enum_types`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `enum_types` WRITE;
/*!40000 ALTER TABLE `enum_types` DISABLE KEYS */;
INSERT INTO `enum_types` VALUES
(1,1,'Applicant',1),
(2,1,'Regular member',1),
(3,1,'Honorary member',1),
(4,1,'Sympathizing member',1),
(5,1,'Non-member',1),
(6,1,'Fee-free regular member',1),
(7,2,'PC',1),
(8,2,'client',1),
(9,2,'router',1),
(10,2,'switch',1),
(11,3,'member',1),
(12,3,'member',1),
(13,3,'user',1),
(14,3,'other',1),
(15,1,'Former member',1),
(17,2,'notebook',1),
(18,4,'ICQ',1),
(19,4,'Jabber',1),
(20,4,'E-mail',1),
(21,4,'Phone',1),
(22,4,'Skype',1),
(23,4,'MSN',1),
(24,2,'home AP',1),
(25,4,'Website',1),
(26,2,'VoIP',1),
(27,5,'bank',1),
(28,5,'credit',1),
(30,5,'project',1),
(31,5,'operating',1),
(32,5,'infrastructure',1),
(33,5,'suppliers',1),
(34,5,'unidentified',1),
(35,6,'regular member fee',1),
(36,6,'entrance fee',1),
(37,6,'transfer fee',1),
(38,6,'bank transfer fee',1),
(39,6,'penalty',1),
(42,5,'debit',0),
(43,5,'tax',0),
(44,5,'non-tax',0),
(45,7,'balance sheet ',0),
(46,7,'sub-ledger',0),
(47,7,'closing',0),
(48,7,'income statement',0),
(49,8,'AP',1),
(50,8,'Client',1),
(51,9,'802.11a',1),
(52,9,'802.11b',1),
(53,9,'802.11g',1),
(54,9,'802.11n',1),
(55,10,'Directional',1),
(56,10,'Omnidirectional',1),
(57,10,'Sectional',1),
(58,11,'Horizontal',1),
(59,11,'Vertical',1),
(60,11,'Circular',1),
(61,12,'air',1),
(62,12,'cable',1),
(63,12,'single-mode optical fiber',1),
(64,12,'multi-mode optical fiber',1),
(65,9,'802.11b/g',1),
(66,2,'AP',1),
(67,11,'Horizontal and vertical',0),
(68,14,'Virus',1),
(69,14,'Spam',1),
(70,14,'Message',1),
(71,14,'Admin contacting',1),
(72,14,'Rules breaking',1),
(77,15,'redirected',1),
(78,15,'edited',1),
(79,15,'deleted',1),
(80,16,'RB mikrotik',1),
(81,16,'PC router',1);
/*!40000 ALTER TABLE `enum_types` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `fees`
--

DROP TABLE IF EXISTS `fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `fees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `readonly` tinyint(1) NOT NULL,
  `fee` double NOT NULL,
  `from` date NOT NULL,
  `to` date NOT NULL,
  `type_id` int(11) NOT NULL,
  `name` varchar(100) DEFAULT NULL COMMENT 'Optional name for fee, useable as tariff name in case of regular member fee',
  `special_type_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `type_id` (`type_id`),
  CONSTRAINT `fees_ibfk_1` FOREIGN KEY (`type_id`) REFERENCES `enum_types` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=9 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `fees`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `fees` WRITE;
/*!40000 ALTER TABLE `fees` DISABLE KEYS */;
INSERT INTO `fees` VALUES
(1,0,0,'1970-01-01','9999-12-31',36,NULL,NULL),
(2,0,0,'1970-01-01','9999-12-31',35,NULL,NULL),
(3,0,0,'1970-01-01','9999-12-31',37,NULL,NULL),
(4,0,0,'1970-01-01','9999-12-31',39,NULL,NULL),
(5,1,0,'1970-01-01','9999-12-31',35,'Membership interrupt',1),
(6,1,0,'1970-01-01','9999-12-31',35,'Fee-free regular member',2),
(7,1,0,'1970-01-01','9999-12-31',35,'Non-member',3),
(8,1,0,'1970-01-01','9999-12-31',35,'Honorary member',4);
/*!40000 ALTER TABLE `fees` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `file_categories`
--

DROP TABLE IF EXISTS `file_categories`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `file_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `type` tinyint(4) NOT NULL,
  `file_category_id` int(11) DEFAULT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `creator_id` int(11) DEFAULT NULL,
  `edited` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `file_category_id` (`file_category_id`),
  KEY `creator_id` (`creator_id`) USING BTREE,
  CONSTRAINT `file_categories_ibfk_1` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `file_categories_ibfk_2` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `file_categories`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `file_categories` WRITE;
/*!40000 ALTER TABLE `file_categories` DISABLE KEYS */;
INSERT INTO `file_categories` VALUES
(1,'email attachments',1,NULL,'2025-04-07 07:15:23',NULL,NULL),
(2,'device photos',2,NULL,'2025-04-07 07:15:23',NULL,NULL),
(3,'contracts scan',3,NULL,'2025-04-07 07:15:23',NULL,NULL),
(4,'contracts',4,NULL,'2025-04-07 07:15:23',NULL,NULL),
(5,'image thumbnails',5,NULL,'2025-04-07 07:15:23',NULL,NULL),
(6,'ticket attachments',6,NULL,'2025-04-07 07:15:29',NULL,NULL);
/*!40000 ALTER TABLE `file_categories` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `file_categories_permissions`
--

DROP TABLE IF EXISTS `file_categories_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `file_categories_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_category_id` int(11) NOT NULL,
  `aro_group_id` int(11) NOT NULL,
  `edit` tinyint(1) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `aro_group_id` (`aro_group_id`),
  KEY `file_category_id` (`file_category_id`),
  CONSTRAINT `file_categories_permissions_ibfk_1` FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE,
  CONSTRAINT `file_categories_permissions_ibfk_2` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `file_categories_permissions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `file_categories_permissions` WRITE;
/*!40000 ALTER TABLE `file_categories_permissions` DISABLE KEYS */;
INSERT INTO `file_categories_permissions` VALUES
(1,1,32,1),
(2,2,32,1),
(3,3,32,1),
(4,4,32,1),
(5,5,32,1),
(6,6,32,1);
/*!40000 ALTER TABLE `file_categories_permissions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `files`
--

DROP TABLE IF EXISTS `files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `files` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `comment` varchar(255) DEFAULT NULL,
  `file_id` int(11) DEFAULT NULL,
  `mime` varchar(50) NOT NULL,
  `size` bigint(20) NOT NULL,
  `hash` binary(20) NOT NULL,
  `path` varchar(255) NOT NULL,
  `created` datetime NOT NULL DEFAULT current_timestamp(),
  `creator_id` int(11) DEFAULT NULL,
  `edited` datetime DEFAULT NULL,
  `file_category_id` int(11) DEFAULT NULL,
  `email_queue_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `path` (`path`),
  KEY `creator_id` (`creator_id`),
  KEY `file_category_id` (`file_category_id`),
  KEY `file_id` (`file_id`),
  KEY `email_queue_id` (`email_queue_id`),
  CONSTRAINT `files_ibfk_1` FOREIGN KEY (`creator_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `files_ibfk_2` FOREIGN KEY (`file_category_id`) REFERENCES `file_categories` (`id`) ON DELETE CASCADE,
  CONSTRAINT `files_ibfk_3` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`),
  CONSTRAINT `files_ibfk_4` FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `files`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `files` WRITE;
/*!40000 ALTER TABLE `files` DISABLE KEYS */;
/*!40000 ALTER TABLE `files` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `files_permissions`
--

DROP TABLE IF EXISTS `files_permissions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `files_permissions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `file_id` int(11) NOT NULL,
  `aro_group_id` int(11) NOT NULL,
  `edit` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `aro_group_id` (`aro_group_id`),
  KEY `file_id` (`file_id`),
  CONSTRAINT `files_permissions_ibfk_1` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`) ON DELETE CASCADE,
  CONSTRAINT `files_permissions_ibfk_2` FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `files_permissions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `files_permissions` WRITE;
/*!40000 ALTER TABLE `files_permissions` DISABLE KEYS */;
/*!40000 ALTER TABLE `files_permissions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `filter_queries`
--

DROP TABLE IF EXISTS `filter_queries`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `filter_queries` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `url` varchar(255) NOT NULL,
  `values` text NOT NULL,
  `default` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `filter_queries`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `filter_queries` WRITE;
/*!40000 ALTER TABLE `filter_queries` DISABLE KEYS */;
/*!40000 ALTER TABLE `filter_queries` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `groups_aro_map`
--

DROP TABLE IF EXISTS `groups_aro_map`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `groups_aro_map` (
  `group_id` int(11) NOT NULL DEFAULT 0,
  `aro_id` int(11) NOT NULL DEFAULT 0,
  PRIMARY KEY (`group_id`,`aro_id`),
  KEY `aro_id` (`aro_id`),
  CONSTRAINT `groups_aro_map_ibfk_1` FOREIGN KEY (`aro_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `groups_aro_map_ibfk_2` FOREIGN KEY (`group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `groups_aro_map`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `groups_aro_map` WRITE;
/*!40000 ALTER TABLE `groups_aro_map` DISABLE KEYS */;
INSERT INTO `groups_aro_map` VALUES
(32,1);
/*!40000 ALTER TABLE `groups_aro_map` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ifaces`
--

DROP TABLE IF EXISTS `ifaces`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ifaces` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` int(11) NOT NULL,
  `device_id` int(11) NOT NULL,
  `link_id` int(11) DEFAULT NULL,
  `mac` varchar(20) DEFAULT NULL,
  `name` varchar(254) DEFAULT NULL,
  `number` int(11) DEFAULT NULL,
  `wireless_mode` int(11) DEFAULT NULL,
  `wireless_antenna` int(11) DEFAULT NULL,
  `wireless_antenna_gain` int(11) DEFAULT NULL,
  `wireless_antenna_azimuth` int(11) DEFAULT NULL,
  `port_mode` int(11) DEFAULT NULL,
  `comment` varchar(254) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `device_iface` (`device_id`),
  KEY `segment_iface` (`link_id`),
  KEY `type` (`type`),
  CONSTRAINT `ifaces_ibfk_1` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ifaces_ibfk_2` FOREIGN KEY (`link_id`) REFERENCES `links` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifaces`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ifaces` WRITE;
/*!40000 ALTER TABLE `ifaces` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifaces` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ifaces_relationships`
--

DROP TABLE IF EXISTS `ifaces_relationships`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ifaces_relationships` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent_iface_id` int(11) NOT NULL,
  `iface_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `parent_iface_id` (`iface_id`),
  KEY `iface_id` (`iface_id`),
  KEY `parent_iface_id_2` (`parent_iface_id`),
  CONSTRAINT `ifaces_relationships_ibfk_1` FOREIGN KEY (`parent_iface_id`) REFERENCES `ifaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ifaces_relationships_ibfk_2` FOREIGN KEY (`iface_id`) REFERENCES `ifaces` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifaces_relationships`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ifaces_relationships` WRITE;
/*!40000 ALTER TABLE `ifaces_relationships` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifaces_relationships` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ifaces_vlans`
--

DROP TABLE IF EXISTS `ifaces_vlans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ifaces_vlans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `iface_id` int(11) NOT NULL,
  `vlan_id` int(11) NOT NULL,
  `tagged` tinyint(1) DEFAULT NULL,
  `port_vlan` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `iface_id` (`iface_id`),
  KEY `vlan_id` (`vlan_id`),
  CONSTRAINT `ifaces_vlans_ibfk_1` FOREIGN KEY (`iface_id`) REFERENCES `ifaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ifaces_vlans_ibfk_2` FOREIGN KEY (`vlan_id`) REFERENCES `vlans` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ifaces_vlans`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ifaces_vlans` WRITE;
/*!40000 ALTER TABLE `ifaces_vlans` DISABLE KEYS */;
/*!40000 ALTER TABLE `ifaces_vlans` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `invoice_items`
--

DROP TABLE IF EXISTS `invoice_items`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `invoice_id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `code` varchar(100) NOT NULL,
  `quantity` double NOT NULL,
  `author_fee` double NOT NULL,
  `contractual_increase` double NOT NULL,
  `service` tinyint(1) NOT NULL,
  `price` double NOT NULL,
  `vat` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `invoice_id` (`invoice_id`),
  CONSTRAINT `invoice_items_ibfk_1` FOREIGN KEY (`invoice_id`) REFERENCES `invoices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_items`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `invoice_items` WRITE;
/*!40000 ALTER TABLE `invoice_items` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoice_items` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `invoice_templates`
--

DROP TABLE IF EXISTS `invoice_templates`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoice_templates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(200) NOT NULL,
  `invoices` varchar(255) DEFAULT NULL,
  `sup_company` text DEFAULT NULL,
  `sup_name` text DEFAULT NULL,
  `sup_street` varchar(255) DEFAULT NULL,
  `sup_street_number` varchar(255) DEFAULT NULL,
  `sup_town` varchar(255) DEFAULT NULL,
  `sup_zip_code` varchar(255) DEFAULT NULL,
  `sup_country` varchar(255) DEFAULT NULL,
  `sup_organization_identifier` varchar(255) DEFAULT NULL,
  `sup_vat_organization_identifier` varchar(255) DEFAULT NULL,
  `sup_phone_number` varchar(255) DEFAULT NULL,
  `sup_email` varchar(255) DEFAULT NULL,
  `cus_company` text DEFAULT NULL,
  `cus_name` text DEFAULT NULL,
  `cus_street` varchar(255) DEFAULT NULL,
  `cus_street_number` varchar(255) DEFAULT NULL,
  `cus_town` varchar(255) DEFAULT NULL,
  `cus_zip_code` varchar(255) DEFAULT NULL,
  `cus_country` varchar(255) DEFAULT NULL,
  `cus_organization_identifier` varchar(255) DEFAULT NULL,
  `cus_phone_number` varchar(255) DEFAULT NULL,
  `cus_email` varchar(255) DEFAULT NULL,
  `org_id` varchar(255) DEFAULT NULL,
  `invoice_nr` varchar(255) DEFAULT NULL,
  `invoice_type` varchar(255) DEFAULT NULL,
  `invoice_type_issued` varchar(255) DEFAULT NULL,
  `account_nr` text DEFAULT NULL,
  `var_sym` varchar(255) DEFAULT NULL,
  `con_sym` varchar(255) DEFAULT NULL,
  `date_inv` varchar(255) DEFAULT NULL,
  `date_due` varchar(255) DEFAULT NULL,
  `date_vat` varchar(255) DEFAULT NULL,
  `vat` varchar(255) DEFAULT NULL,
  `order_nr` varchar(255) DEFAULT NULL,
  `price` text DEFAULT NULL,
  `price_vat` text DEFAULT NULL,
  `currency` varchar(255) DEFAULT NULL,
  `note` varchar(255) DEFAULT NULL,
  `items` varchar(255) DEFAULT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `item_code` varchar(255) DEFAULT NULL,
  `item_quantity` varchar(255) DEFAULT NULL,
  `item_price` varchar(255) DEFAULT NULL,
  `item_vat` varchar(255) DEFAULT NULL,
  `charset` varchar(100) DEFAULT NULL,
  `namespace` text DEFAULT NULL,
  `vat_variables` text DEFAULT NULL,
  `type` tinyint(1) NOT NULL,
  `begin_tag` varchar(100) DEFAULT NULL,
  `end_tag` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=7 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoice_templates`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `invoice_templates` WRITE;
/*!40000 ALTER TABLE `invoice_templates` DISABLE KEYS */;
INSERT INTO `invoice_templates` VALUES
(1,'ED invoice in XML','/INVOICES/INVOICE',NULL,'string(\'eD system Czech a.s.\')','string(\'Tuřanka\')','string(\'1222/115\')','string(\'Brno – Slatina\')','string(\'627 00\')','string(\'Czech Republic\')','string(\'47974516\')',NULL,'string(\'531011111\')',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'string(./INV_ID)','number(1)',NULL,'string(\'409039533/0300\')','string(./VAR_SYM)','string(./CON_SYM)','concat(substring(string(./DATE_INV),7,4),\'-\',substring(string(./DATE_INV),4,2),\'-\',substring(string(./DATE_INV),1,2))','concat(substring(string(./DATE_DUE),7,4),\'-\',substring(string(./DATE_DUE),4,2),\'-\',substring(string(./DATE_DUE),1,2))','concat(substring(string(./DATE_VAT),7,4),\'-\',substring(string(./DATE_VAT),4,2),\'-\',substring(string(./DATE_VAT),1,2))','number(starts-with(string(./VAT),\'True\'))','string(./ORD_ID)',NULL,NULL,'string(./CUR_ID)',NULL,'./ITEMS/ITEM','string(./PRO_NAME)','string(./PRO_CODE)','string(./QTY)','string(./PRICE)','(number(translate(./PRICE_VAT, \",\", \".\")) div number(translate(./PRICE, \",\", \".\")) - 1) * 100','utf-8',NULL,'',4,'',''),
(2,'Pohoda invoice in eForm','/eform/invoice','string(./pricestax/supplier/company)','string(./pricestax/supplier/name)','string(./pricestax/supplier/street)',NULL,'string(./pricestax/supplier/city)','string(./pricestax/supplier/psc)',NULL,'string(./pricestax/supplier/ico)',NULL,'string(./pricestax/supplier/tel)','string(./pricestax/supplier/email)','string(./pricestax/customer/company)','string(./pricestax/customer/name)','string(./pricestax/customer/street)',NULL,'string(./pricestax/customer/city)','string(./pricestax/customer/psc)',NULL,'string(./pricestax/customer/ico)','string(./pricestax/customer/tel)','string(./pricestax/customer/email)',NULL,'string(./documenttax/@number)',NULL,NULL,'concat(substring(concat(./pricestax/payment/@accountno, \'/\', string(./pricestax/payment/@bankcode)), 1 div boolean(boolean(./pricestax/payment/@accountno) and boolean(string(./pricestax/payment/@bankcode)))), substring(string(\'\'), 1 div not(boolean(boolean(./pricestax/payment/@accountno) and boolean(string(./pricestax/payment/@bankcode))))))','string(./documenttax/@symvar)','string(./documenttax/@symconst)','string(./documenttax/@date)','string(./documenttax/@datedue)','string(./documenttax/@datetax)','number(concat(substring(1, 1 div boolean(./pricestax/payment[@payvat=\'yes\'])), substring(0, 1 div not(boolean(./pricestax/payment[@payvat=\'yes\'])))))','string(./documenttax/@numberorder)',NULL,NULL,'\'\'',NULL,'./invoiceitem','string(.)','string(./@code)','string(./@quantity)','string(./@price)','string(./@ratevat)','CP1250',NULL,'{\"export\":{\"0\":\"none\",\"150\":\"low\",\"210\":\"high\"},\"import\":{\"none\":0,\"low\":150,\"high\":210}}',0,'<xml>','</xml>'),
(3,'Pohoda invoice in ISDOC','/i:Invoice','concat(substring(./i:AccountingSupplierParty/i:Party/i:PartyName/i:Name, 1 div boolean(./i:AccountingSupplierParty/i:Party/i:Contact/i:Name)), substring(\'\', 1 div not(boolean(./i:AccountingSupplierParty/i:Party/i:Contact/i:Name))))','concat(substring(./i:AccountingSupplierParty/i:Party/i:Contact/i:Name, 1 div boolean(./i:AccountingSupplierParty/i:Party/i:Contact/i:Name)), substring(./i:AccountingSupplierParty/i:Party/i:PartyName/i:Name, 1 div not(boolean(./i:AccountingSupplierParty/i:Party/i:Contact/i:Name))))','string(./i:AccountingSupplierParty/i:Party/i:PostalAddress/i:StreetName)','string(./i:AccountingSupplierParty/i:Party/i:PostalAddress/i:BuildingNumber)','string(./i:AccountingSupplierParty/i:Party/i:PostalAddress/i:CityName)','string(./i:AccountingSupplierParty/i:Party/i:PostalAddress/i:PostalZone)','string(./i:AccountingSupplierParty/i:Party/i:PostalAddress/i:Country/i:Name)','string(./i:AccountingSupplierParty/i:Party/i:PartyIdentification/i:ID)',NULL,'string(./i:AccountingSupplierParty/i:Party/i:Contact/i:Telephone)','string(./i:AccountingSupplierParty/i:Party/i:Contact/i:ElectronicMail)','concat(substring(./i:AccountingCustomerParty/i:Party/i:PartyName/i:Name, 1 div boolean(./i:AccountingCustomerParty/i:Party/i:Contact/i:Name)), substring(\'\', 1 div not(boolean(./i:AccountingCustomerParty/i:Party/i:Contact/i:Name))))','concat(substring(./i:AccountingCustomerParty/i:Party/i:Contact/i:Name, 1 div boolean(./i:AccountingCustomerParty/i:Party/i:Contact/i:Name)), substring(./i:AccountingCustomerParty/i:Party/i:PartyName/i:Name, 1 div not(boolean(./i:AccountingCustomerParty/i:Party/i:Contact/i:Name))))','string(./i:AccountingCustomerParty/i:Party/i:PostalAddress/i:StreetName)','string(./i:AccountingCustomerParty/i:Party/i:PostalAddress/i:BuildingNumber)','string(./i:AccountingCustomerParty/i:Party/i:PostalAddress/i:CityName)','string(./i:AccountingCustomerParty/i:Party/i:PostalAddress/i:PostalZone)','string(./i:AccountingCustomerParty/i:Party/i:PostalAddress/i:Country/i:Name)','string(./i:AccountingCustomerParty/i:Party/i:PartyIdentification/i:ID)','string(./i:AccountingCustomerParty/i:Party/i:Contact/i:Telephone)','string(./i:AccountingCustomerParty/i:Party/i:Contact/i:ElectronicMail)',NULL,'string(./i:ID)',NULL,NULL,'concat(substring(concat(./i:PaymentMeans/i:Payment/i:Details/i:ID, \'/\', ./i:PaymentMeans/i:Payment/i:Details/i:BankCode), 1 div boolean(boolean(./i:PaymentMeans/i:Payment/i:Details/i:ID) and boolean(./i:PaymentMeans/i:Payment/i:Details/i:BankCode))), substring(string(\'\'), 1 div not(boolean(boolean(./i:PaymentMeans/i:Payment/i:Details/i:ID) and boolean(./i:PaymentMeans/i:Payment/i:Details/i:BankCode)))))','string(./i:PaymentMeans/i:Payment/i:Details/i:VariableSymbol)','string(./i:PaymentMeans/i:Payment/i:Details/i:ConstantSymbol)','string(./i:IssueDate)','string(./i:PaymentMeans/i:Payment/i:Details/i:PaymentDueDate)','string(./i:TaxPointDate)','number(concat(substring(1, 1 div boolean(./i:VATApplicable[text() = \'true\'])), substring(0, 1 div not(boolean(./i:VATApplicable[text() = \'true\'])))))',NULL,NULL,NULL,'string(/i:LocalCurrencyCode)','string(./i:Note)','./i:InvoiceLines/*','string(./i:Item/i:Description)','string(./i:ID)','string(./i:InvoicedQuantity)','string(./i:UnitPrice)','string(./i:ClassifiedTaxCategory/i:Percent)','utf-8','{\"i\":\"http://isdoc.cz/namespace/invoice\"}','',2,'',''),
(4,'Pohoda invoice in XML','/dat:dataPack/dat:dataPackItem','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:company)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:name)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:street)',NULL,'string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:city)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:zip)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:country/typ:ids)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:ico)',NULL,'string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:phone)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:email)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:company)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:name)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:street)',NULL,'string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:city)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:zip)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:country/typ:ids)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:ico)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:phone)','string(./inv:invoice/inv:invoiceHeader/inv:partnerIdentity/typ:address/typ:email)','string(/dat:dataPack/@ico)','string(./inv:invoice/inv:invoiceHeader/inv:number/typ:numberRequested)','string(./inv:invoice/inv:invoiceHeader/inv:invoiceType)','issuedInvoice','concat(substring(concat(./inv:invoice/inv:invoiceHeader/inv:account/typ:accountNo, \'/\', ./inv:invoice/inv:invoiceHeader/inv:account/typ:bankCode), 1 div boolean(boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:accountNo) and boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:bankCode))), substring(string(\'\'), 1 div not(boolean(boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:accountNo) and boolean(./inv:invoice/inv:invoiceHeader/inv:account/typ:bankCode)))))','string(./inv:invoice/inv:invoiceHeader/inv:symVar)','string(./inv:invoice/inv:invoiceHeader/inv:symConst)','string(./inv:invoice/inv:invoiceHeader/inv:date)','string(./inv:invoice/inv:invoiceHeader/inv:dateDue)','string(./inv:invoice/inv:invoiceHeader/inv:dateTax)','number(1)','string(./inv:invoice/inv:invoiceHeader/inv:numberOrder)','number(concat(substring(concat(substring(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceNone, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceNone)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceNone))))+concat(substring(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLow, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLow)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLow))))+concat(substring(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHigh, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHigh)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHigh)))),1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency)),substring(concat(substring(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:priceSum, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:priceSum)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:priceSum)))),1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency)))))','number(concat(substring(concat(substring(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceNone, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceNone)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceNone))))+concat(substring(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLowSum, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLowSum)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceLowSum))))+concat(substring(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHighSum, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHighSum)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency/typ:priceHighSum)))),1 div boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency)),substring(concat(substring(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:priceSum, 1 div boolean(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:priceSum)), substring(0, 1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:priceSum)))),1 div not(boolean(./inv:invoice/inv:invoiceSummary/inv:homeCurrency)))))','string(./inv:invoice/inv:invoiceSummary/inv:foreignCurrency/typ:currency/typ:ids)','string(./inv:invoice/inv:invoiceHeader/inv:note)','./inv:invoice/inv:invoiceDetail/inv:invoiceItem','string(./inv:text)','string(./inv:code)','string(./inv:quantity)','concat(substring(./inv:homeCurrency/typ:unitPrice, 1 div boolean(./inv:homeCurrency)), substring(./inv:foreignCurrency/typ:unitPrice, 1 div not(boolean(./inv:homeCurrency))))','string(./inv:rateVAT)','utf-8','{\"inv\":\"http://www.stormware.cz/schema/version_2/invoice.xsd\",\"dat\":\"http://www.stormware.cz/schema/version_2/data.xsd\",\"typ\":\"http://www.stormware.cz/schema/version_2/type.xsd\"}','{\"export\":{\"0\":\"none\",\"150\":\"low\",\"210\":\"high\"},\"import\":{\"none\":0,\"low\":150,\"high\":210}}',1,'',''),
(5,'Pohoda issued invoice in DBase',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'','0',NULL,NULL,'','','','','','',NULL,NULL,NULL,'',NULL,NULL,'','','','','','',NULL,'{\"export\":{\"0\":\"none\",\"150\":\"low\",\"210\":\"high\"},\"import\":{\"none\":0,\"low\":150,\"high\":210}}',3,'',''),
(6,'Pohoda received invoice in DBase',NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'','1',NULL,NULL,'','','','','','',NULL,NULL,NULL,'',NULL,NULL,'','','','','','',NULL,'{\"export\":{\"0\":\"none\",\"150\":\"low\",\"210\":\"high\"},\"import\":{\"none\":0,\"low\":150,\"high\":210}}',3,'','');
/*!40000 ALTER TABLE `invoice_templates` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `invoices`
--

DROP TABLE IF EXISTS `invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) DEFAULT NULL,
  `sequence_id` int(11) DEFAULT NULL,
  `partner_company` varchar(100) DEFAULT NULL,
  `partner_name` varchar(100) DEFAULT NULL,
  `partner_street` varchar(30) DEFAULT NULL,
  `partner_street_number` varchar(50) DEFAULT NULL,
  `partner_town` varchar(50) DEFAULT NULL,
  `partner_zip_code` varchar(10) DEFAULT NULL,
  `partner_country` varchar(100) DEFAULT NULL,
  `organization_identifier` varchar(20) DEFAULT NULL,
  `vat_organization_identifier` varchar(30) DEFAULT NULL,
  `phone_number` varchar(15) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `invoice_nr` double NOT NULL,
  `invoice_type` tinyint(1) NOT NULL,
  `account_nr` varchar(254) DEFAULT NULL,
  `var_sym` double NOT NULL,
  `con_sym` double DEFAULT NULL,
  `date_inv` date NOT NULL,
  `date_due` date NOT NULL,
  `date_vat` date NOT NULL,
  `vat` tinyint(1) NOT NULL,
  `order_nr` double DEFAULT NULL,
  `currency` varchar(3) NOT NULL,
  `note` varchar(240) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `sequence_id` (`sequence_id`),
  CONSTRAINT `invoice_sequence` FOREIGN KEY (`sequence_id`) REFERENCES `sequences` (`id`) ON DELETE CASCADE,
  CONSTRAINT `invoices_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `invoices`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `invoices` WRITE;
/*!40000 ALTER TABLE `invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `invoices` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ip_addresses`
--

DROP TABLE IF EXISTS `ip_addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ip_addresses` (
  `iface_id` int(11) DEFAULT NULL,
  `subnet_id` int(11) DEFAULT NULL,
  `speed_group_id` int(11) DEFAULT NULL,
  `speed_class_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL,
  `ip_address` varchar(15) DEFAULT NULL,
  `dhcp` tinyint(4) NOT NULL DEFAULT 0,
  `gateway` tinyint(4) NOT NULL DEFAULT 0,
  `service` tinyint(4) NOT NULL DEFAULT 0,
  `dns` tinyint(4) NOT NULL DEFAULT 0,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `ip_addresses_key_iface_id` (`iface_id`),
  KEY `ip_addresses_key_subnet_id` (`subnet_id`),
  KEY `ip_address` (`ip_address`),
  KEY `dns` (`dns`),
  KEY `dhcp` (`dhcp`),
  KEY `gateway` (`gateway`),
  KEY `service` (`service`),
  KEY `speed_class_id` (`speed_class_id`),
  KEY `speed_group_id` (`speed_group_id`),
  CONSTRAINT `ip_addresses_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ip_addresses_ibfk_5` FOREIGN KEY (`iface_id`) REFERENCES `ifaces` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ip_addresses_ibfk_6` FOREIGN KEY (`subnet_id`) REFERENCES `subnets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `ip_addresses_ibfk_7` FOREIGN KEY (`speed_class_id`) REFERENCES `speed_classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `ip_addresses_speed_group` FOREIGN KEY (`speed_group_id`) REFERENCES `speed_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_addresses`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ip_addresses` WRITE;
/*!40000 ALTER TABLE `ip_addresses` DISABLE KEYS */;
/*!40000 ALTER TABLE `ip_addresses` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ip_addresses_traffics`
--

DROP TABLE IF EXISTS `ip_addresses_traffics`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ip_addresses_traffics` (
  `ip_address` varchar(15) NOT NULL,
  `upload` int(11) unsigned NOT NULL,
  `download` int(11) unsigned NOT NULL,
  `local_upload` int(11) NOT NULL,
  `local_download` int(11) NOT NULL,
  `member_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`ip_address`),
  KEY `member_id` (`member_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ip_addresses_traffics`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ip_addresses_traffics` WRITE;
/*!40000 ALTER TABLE `ip_addresses_traffics` DISABLE KEYS */;
/*!40000 ALTER TABLE `ip_addresses_traffics` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `job_report_materials`
--

DROP TABLE IF EXISTS `job_report_materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_report_materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `material_id` int(11) NOT NULL,
  `job_report_id` int(11) NOT NULL,
  `added_by_id` int(11) DEFAULT NULL,
  `last_edit_by_id` int(11) DEFAULT NULL,
  `comment` text DEFAULT NULL,
  `quantity` float DEFAULT NULL,
  `units` varchar(10) DEFAULT NULL,
  `ean` varchar(70) DEFAULT NULL,
  `serial_number` varchar(255) DEFAULT NULL,
  `part_number` varchar(255) DEFAULT NULL,
  `unit_price` float DEFAULT NULL,
  `create_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `job_report_id` (`job_report_id`),
  KEY `material_id` (`material_id`),
  KEY `added_by_id` (`added_by_id`),
  KEY `last_edit_by_id` (`last_edit_by_id`),
  CONSTRAINT `job_report_materials_ibfk_1` FOREIGN KEY (`job_report_id`) REFERENCES `job_reports` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `job_report_materials_ibfk_2` FOREIGN KEY (`material_id`) REFERENCES `materials` (`id`) ON UPDATE CASCADE,
  CONSTRAINT `job_report_materials_ibfk_3` FOREIGN KEY (`added_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  CONSTRAINT `job_report_materials_ibfk_4` FOREIGN KEY (`last_edit_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_report_materials`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `job_report_materials` WRITE;
/*!40000 ALTER TABLE `job_report_materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_report_materials` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `job_reports`
--

DROP TABLE IF EXISTS `job_reports`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `job_reports` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `ticket_id` int(11) DEFAULT NULL,
  `added_by_id` int(11) DEFAULT NULL,
  `transfer_id` int(11) DEFAULT NULL,
  `approval_template_id` int(11) DEFAULT NULL,
  `description` text NOT NULL,
  `type` char(7) DEFAULT NULL COMMENT 'If null then type is gouped report, else type is monthly report and should contains date string in form ''YYYY-mm''',
  `state` tinyint(4) DEFAULT NULL,
  `price_per_hour` double NOT NULL COMMENT 'Price per hour for each work in report.',
  `price_per_km` double NOT NULL COMMENT 'Price per kilometre for each work in report.',
  `concept` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'Concept is displayed only to owner',
  `payment_type` tinyint(4) NOT NULL DEFAULT 0 COMMENT 'Specified payment, 0 is credit payment, 1 is cash payment, see model for more details',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `approval_template_id` (`approval_template_id`),
  KEY `transfer_id` (`transfer_id`),
  KEY `added_by_id` (`added_by_id`),
  KEY `ticket_id` (`ticket_id`),
  CONSTRAINT `job_reports_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `job_reports_ibfk_2` FOREIGN KEY (`approval_template_id`) REFERENCES `approval_templates` (`id`),
  CONSTRAINT `job_reports_ibfk_4` FOREIGN KEY (`added_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `job_reports_ibfk_5` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `job_reports_ibfk_6` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `job_reports`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `job_reports` WRITE;
/*!40000 ALTER TABLE `job_reports` DISABLE KEYS */;
/*!40000 ALTER TABLE `job_reports` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `jobs`
--

DROP TABLE IF EXISTS `jobs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `jobs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `job_report_id` int(11) DEFAULT NULL COMMENT 'belongs to job report',
  `ticket_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL,
  `previous_rejected_work_id` int(11) DEFAULT NULL,
  `added_by_id` int(11) DEFAULT NULL,
  `approval_template_id` int(11) DEFAULT NULL,
  `description` mediumtext DEFAULT NULL,
  `suggest_amount` int(11) DEFAULT NULL COMMENT 'suggest amount by user',
  `date` date NOT NULL,
  `create_date` datetime NOT NULL COMMENT 'date of creation of work in IS',
  `hours` float DEFAULT NULL,
  `km` int(11) DEFAULT NULL,
  `state` tinyint(1) DEFAULT NULL,
  `transfer_id` int(11) DEFAULT NULL,
  `comments_thread_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `commited_by` (`user_id`),
  KEY `transfer_salary` (`transfer_id`),
  KEY `comments_thread_id` (`comments_thread_id`),
  KEY `job_report_id` (`job_report_id`),
  KEY `added_by_id` (`added_by_id`),
  KEY `approval_template_id` (`approval_template_id`),
  KEY `previous_rejected_work_id` (`previous_rejected_work_id`),
  KEY `ticket_id` (`ticket_id`),
  CONSTRAINT `jobs_ibfk_1` FOREIGN KEY (`job_report_id`) REFERENCES `job_reports` (`id`) ON DELETE CASCADE,
  CONSTRAINT `jobs_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `jobs_ibfk_3` FOREIGN KEY (`added_by_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `jobs_ibfk_4` FOREIGN KEY (`approval_template_id`) REFERENCES `approval_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `jobs_ibfk_5` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE SET NULL,
  CONSTRAINT `jobs_ibfk_6` FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`) ON DELETE SET NULL,
  CONSTRAINT `jobs_ibfk_7` FOREIGN KEY (`previous_rejected_work_id`) REFERENCES `jobs` (`id`) ON DELETE SET NULL,
  CONSTRAINT `jobs_ibfk_8` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `jobs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `jobs` WRITE;
/*!40000 ALTER TABLE `jobs` DISABLE KEYS */;
/*!40000 ALTER TABLE `jobs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `key_borrowings`
--

DROP TABLE IF EXISTS `key_borrowings`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `key_borrowings` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `key_id` int(11) DEFAULT NULL,
  `user_id` int(11) NOT NULL COMMENT 'author',
  `note` text NOT NULL,
  `borrow_datetime` datetime NOT NULL DEFAULT current_timestamp(),
  `return_datetime` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `key_id` (`key_id`),
  CONSTRAINT `key_borrowing_key` FOREIGN KEY (`key_id`) REFERENCES `keys` (`id`) ON DELETE CASCADE,
  CONSTRAINT `key_borrowings_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `key_borrowings`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `key_borrowings` WRITE;
/*!40000 ALTER TABLE `key_borrowings` DISABLE KEYS */;
/*!40000 ALTER TABLE `key_borrowings` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `keys`
--

DROP TABLE IF EXISTS `keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) DEFAULT NULL,
  `sequence_id` int(11) NOT NULL,
  `address_point_id` int(11) DEFAULT NULL,
  `sequence_number` varchar(255) NOT NULL,
  `note` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `datetime` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`),
  KEY `sequence_number` (`sequence_number`),
  KEY `sequence_id` (`sequence_id`),
  KEY `address_point_id` (`address_point_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `keys_address_point` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`),
  CONSTRAINT `keys_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `keys`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `keys` WRITE;
/*!40000 ALTER TABLE `keys` DISABLE KEYS */;
/*!40000 ALTER TABLE `keys` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `links`
--

DROP TABLE IF EXISTS `links`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `links` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `medium` int(11) NOT NULL,
  `bitrate` bigint(20) DEFAULT NULL,
  `duplex` tinyint(4) DEFAULT NULL,
  `wireless_ssid` varchar(255) DEFAULT NULL,
  `wireless_norm` int(11) DEFAULT NULL,
  `wireless_frequency` int(11) DEFAULT NULL,
  `wireless_channel` int(11) DEFAULT NULL,
  `wireless_channel_width` int(11) DEFAULT NULL,
  `wireless_polarization` int(11) DEFAULT NULL,
  `comment` varchar(254) DEFAULT NULL,
  `gps` linestring DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `links`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `links` WRITE;
/*!40000 ALTER TABLE `links` DISABLE KEYS */;
/*!40000 ALTER TABLE `links` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `local_subnets`
--

DROP TABLE IF EXISTS `local_subnets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `local_subnets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `network_address` varchar(15) DEFAULT NULL,
  `netmask` varchar(15) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `network_address_2` (`network_address`),
  KEY `network_address` (`network_address`),
  KEY `netmask` (`netmask`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `local_subnets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `local_subnets` WRITE;
/*!40000 ALTER TABLE `local_subnets` DISABLE KEYS */;
/*!40000 ALTER TABLE `local_subnets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `log_queues`
--

DROP TABLE IF EXISTS `log_queues`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `log_queues` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` smallint(6) NOT NULL,
  `state` smallint(6) NOT NULL,
  `created_at` datetime NOT NULL,
  `closed_by_user_id` int(11) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `description` text NOT NULL,
  `exception_backtrace` text DEFAULT NULL,
  `comments_thread_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `closed_by_user_id_fk` (`closed_by_user_id`),
  KEY `log_queues_comments_thread_id_fk` (`comments_thread_id`),
  CONSTRAINT `closed_by_user_id_fk` FOREIGN KEY (`closed_by_user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `log_queues_comments_thread_id_fk` FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `log_queues`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `log_queues` WRITE;
/*!40000 ALTER TABLE `log_queues` DISABLE KEYS */;
/*!40000 ALTER TABLE `log_queues` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `login_logs`
--

DROP TABLE IF EXISTS `login_logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `time` datetime NOT NULL,
  `IP_address` varchar(45) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `time` (`time`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `login_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci ROW_FORMAT=COMPACT;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `login_logs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `login_logs` WRITE;
/*!40000 ALTER TABLE `login_logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `login_logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `logs`
--

DROP TABLE IF EXISTS `logs`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `logs` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `table_name` varchar(255) NOT NULL,
  `values` text DEFAULT NULL,
  `time` datetime NOT NULL,
  `action` tinyint(2) NOT NULL DEFAULT 1,
  `object_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  KEY `id` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci
 PARTITION BY RANGE (to_days(`time`))
(PARTITION `p_first` VALUES LESS THAN (719528) ENGINE = InnoDB);
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `logs`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `logs` WRITE;
/*!40000 ALTER TABLE `logs` DISABLE KEYS */;
/*!40000 ALTER TABLE `logs` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `mail_messages`
--

DROP TABLE IF EXISTS `mail_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `mail_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_id` int(11) NOT NULL,
  `to_id` int(11) NOT NULL,
  `subject` varchar(150) NOT NULL,
  `body` text NOT NULL,
  `time` datetime NOT NULL,
  `readed` tinyint(1) NOT NULL DEFAULT 0,
  `from_deleted` tinyint(1) NOT NULL DEFAULT 0,
  `to_deleted` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `from_id` (`from_id`),
  KEY `to_id` (`to_id`),
  CONSTRAINT `mail_messages_ibfk_1` FOREIGN KEY (`from_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `mail_messages_ibfk_2` FOREIGN KEY (`to_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `mail_messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `mail_messages` WRITE;
/*!40000 ALTER TABLE `mail_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `mail_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `materials`
--

DROP TABLE IF EXISTS `materials`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `default_units` varchar(10) NOT NULL,
  `ean` varchar(70) DEFAULT NULL,
  `serial_number` varchar(255) DEFAULT NULL,
  `part_number` varchar(255) DEFAULT NULL,
  `default_unit_price` float DEFAULT NULL,
  `is_default` tinyint(4) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `materials`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `materials` WRITE;
/*!40000 ALTER TABLE `materials` DISABLE KEYS */;
/*!40000 ALTER TABLE `materials` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `members`
--

DROP TABLE IF EXISTS `members`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `members` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) DEFAULT NULL COMMENT 'id of user who added member',
  `sequence_id` int(11) DEFAULT NULL,
  `sequence_number` varchar(255) DEFAULT NULL,
  `registration` tinyint(1) NOT NULL,
  `name` varchar(100) NOT NULL,
  `address_point_id` int(11) NOT NULL,
  `type` tinyint(4) DEFAULT NULL,
  `external_type` tinyint(4) DEFAULT NULL,
  `organization_identifier` varchar(20) DEFAULT NULL,
  `vat_organization_identifier` varchar(30) DEFAULT NULL,
  `entrance_fee` double DEFAULT NULL,
  `debt_payment_rate` double DEFAULT NULL,
  `entrance_fee_left` double DEFAULT NULL,
  `entrance_fee_date` date DEFAULT NULL,
  `entrance_date` date DEFAULT NULL,
  `entrance_form_received` date DEFAULT NULL,
  `entrance_form_accepted` date DEFAULT NULL,
  `leaving_date` date NOT NULL,
  `applicant_registration_datetime` datetime DEFAULT NULL COMMENT 'Used only for members who were registered by registration form by them self.',
  `applicant_connected_from` date DEFAULT NULL,
  `locked` tinyint(4) NOT NULL DEFAULT 0,
  `comment` varchar(250) DEFAULT NULL,
  `notification_by_redirection` tinyint(4) NOT NULL DEFAULT 1,
  `notification_by_email` tinyint(4) NOT NULL DEFAULT 1,
  `notification_by_sms` tinyint(4) NOT NULL DEFAULT 1,
  PRIMARY KEY (`id`),
  UNIQUE KEY `sequence_number` (`sequence_number`),
  KEY `address_point_id` (`address_point_id`),
  KEY `user_id` (`user_id`),
  KEY `sequence_id` (`sequence_id`),
  CONSTRAINT `member_sequence` FOREIGN KEY (`sequence_id`) REFERENCES `sequences` (`id`) ON DELETE SET NULL,
  CONSTRAINT `members_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `members_ibfk_2` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `members` WRITE;
/*!40000 ALTER TABLE `members` DISABLE KEYS */;
INSERT INTO `members` VALUES
(1,NULL,NULL,NULL,0,'Testovací sdružení',1,3,NULL,NULL,NULL,NULL,NULL,NULL,NULL,'1970-01-01',NULL,NULL,'0000-00-00',NULL,NULL,0,NULL,1,1,1);
/*!40000 ALTER TABLE `members` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `members_domiciles`
--

DROP TABLE IF EXISTS `members_domiciles`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `members_domiciles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `address_point_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`,`address_point_id`),
  KEY `address_point_id` (`address_point_id`),
  CONSTRAINT `members_domiciles_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `members_domiciles_ibfk_2` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members_domiciles`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `members_domiciles` WRITE;
/*!40000 ALTER TABLE `members_domiciles` DISABLE KEYS */;
/*!40000 ALTER TABLE `members_domiciles` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `members_fees`
--

DROP TABLE IF EXISTS `members_fees`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `members_fees` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `fee_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `activation_date` date NOT NULL DEFAULT '0000-00-00',
  `deactivation_date` date DEFAULT NULL,
  `priority` int(11) NOT NULL DEFAULT 1,
  `comment` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `fee_id` (`fee_id`),
  KEY `activation_date` (`activation_date`,`deactivation_date`),
  CONSTRAINT `members_fees_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `members_fees_ibfk_2` FOREIGN KEY (`fee_id`) REFERENCES `fees` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_uca1400_ai_ci COMMENT='Junction table between fees and members, used primarily for different tariffs';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members_fees`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `members_fees` WRITE;
/*!40000 ALTER TABLE `members_fees` DISABLE KEYS */;
INSERT INTO `members_fees` VALUES
(1,1,1,'1970-01-01','9999-12-31',1,''),
(2,2,1,'1970-01-01','9999-12-31',1,''),
(3,3,1,'1970-01-01','9999-12-31',1,''),
(4,4,1,'1970-01-01','9999-12-31',1,'');
/*!40000 ALTER TABLE `members_fees` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `members_traffics_daily`
--

DROP TABLE IF EXISTS `members_traffics_daily`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `members_traffics_daily` (
  `member_id` int(11) NOT NULL,
  `upload` bigint(20) unsigned NOT NULL,
  `download` bigint(20) unsigned NOT NULL,
  `local_upload` bigint(20) unsigned NOT NULL,
  `local_download` bigint(20) unsigned NOT NULL,
  `active` tinyint(1) NOT NULL DEFAULT 0,
  `date` date NOT NULL,
  PRIMARY KEY (`member_id`,`date`),
  KEY `member_id` (`member_id`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci
 PARTITION BY RANGE (to_days(`date`))
(PARTITION `p_first` VALUES LESS THAN (719528) ENGINE = InnoDB,
 PARTITION `p_2025_02_07` VALUES LESS THAN (739655) ENGINE = InnoDB,
 PARTITION `p_2025_02_08` VALUES LESS THAN (739656) ENGINE = InnoDB,
 PARTITION `p_2025_02_09` VALUES LESS THAN (739657) ENGINE = InnoDB,
 PARTITION `p_2025_02_10` VALUES LESS THAN (739658) ENGINE = InnoDB,
 PARTITION `p_2025_02_11` VALUES LESS THAN (739659) ENGINE = InnoDB,
 PARTITION `p_2025_02_12` VALUES LESS THAN (739660) ENGINE = InnoDB,
 PARTITION `p_2025_02_13` VALUES LESS THAN (739661) ENGINE = InnoDB,
 PARTITION `p_2025_02_14` VALUES LESS THAN (739662) ENGINE = InnoDB,
 PARTITION `p_2025_02_15` VALUES LESS THAN (739663) ENGINE = InnoDB,
 PARTITION `p_2025_02_16` VALUES LESS THAN (739664) ENGINE = InnoDB,
 PARTITION `p_2025_02_17` VALUES LESS THAN (739665) ENGINE = InnoDB,
 PARTITION `p_2025_02_18` VALUES LESS THAN (739666) ENGINE = InnoDB,
 PARTITION `p_2025_02_19` VALUES LESS THAN (739667) ENGINE = InnoDB,
 PARTITION `p_2025_02_20` VALUES LESS THAN (739668) ENGINE = InnoDB,
 PARTITION `p_2025_02_21` VALUES LESS THAN (739669) ENGINE = InnoDB,
 PARTITION `p_2025_02_22` VALUES LESS THAN (739670) ENGINE = InnoDB,
 PARTITION `p_2025_02_23` VALUES LESS THAN (739671) ENGINE = InnoDB,
 PARTITION `p_2025_02_24` VALUES LESS THAN (739672) ENGINE = InnoDB,
 PARTITION `p_2025_02_25` VALUES LESS THAN (739673) ENGINE = InnoDB,
 PARTITION `p_2025_02_26` VALUES LESS THAN (739674) ENGINE = InnoDB,
 PARTITION `p_2025_02_27` VALUES LESS THAN (739675) ENGINE = InnoDB,
 PARTITION `p_2025_02_28` VALUES LESS THAN (739676) ENGINE = InnoDB,
 PARTITION `p_2025_03_01` VALUES LESS THAN (739677) ENGINE = InnoDB,
 PARTITION `p_2025_03_02` VALUES LESS THAN (739678) ENGINE = InnoDB,
 PARTITION `p_2025_03_03` VALUES LESS THAN (739679) ENGINE = InnoDB,
 PARTITION `p_2025_03_04` VALUES LESS THAN (739680) ENGINE = InnoDB,
 PARTITION `p_2025_03_05` VALUES LESS THAN (739681) ENGINE = InnoDB,
 PARTITION `p_2025_03_06` VALUES LESS THAN (739682) ENGINE = InnoDB,
 PARTITION `p_2025_03_07` VALUES LESS THAN (739683) ENGINE = InnoDB,
 PARTITION `p_2025_03_08` VALUES LESS THAN (739684) ENGINE = InnoDB,
 PARTITION `p_2025_03_09` VALUES LESS THAN (739685) ENGINE = InnoDB,
 PARTITION `p_2025_03_10` VALUES LESS THAN (739686) ENGINE = InnoDB,
 PARTITION `p_2025_03_11` VALUES LESS THAN (739687) ENGINE = InnoDB,
 PARTITION `p_2025_03_12` VALUES LESS THAN (739688) ENGINE = InnoDB,
 PARTITION `p_2025_03_13` VALUES LESS THAN (739689) ENGINE = InnoDB,
 PARTITION `p_2025_03_14` VALUES LESS THAN (739690) ENGINE = InnoDB,
 PARTITION `p_2025_03_15` VALUES LESS THAN (739691) ENGINE = InnoDB,
 PARTITION `p_2025_03_16` VALUES LESS THAN (739692) ENGINE = InnoDB,
 PARTITION `p_2025_03_17` VALUES LESS THAN (739693) ENGINE = InnoDB,
 PARTITION `p_2025_03_18` VALUES LESS THAN (739694) ENGINE = InnoDB,
 PARTITION `p_2025_03_19` VALUES LESS THAN (739695) ENGINE = InnoDB,
 PARTITION `p_2025_03_20` VALUES LESS THAN (739696) ENGINE = InnoDB,
 PARTITION `p_2025_03_21` VALUES LESS THAN (739697) ENGINE = InnoDB,
 PARTITION `p_2025_03_22` VALUES LESS THAN (739698) ENGINE = InnoDB,
 PARTITION `p_2025_03_23` VALUES LESS THAN (739699) ENGINE = InnoDB,
 PARTITION `p_2025_03_24` VALUES LESS THAN (739700) ENGINE = InnoDB,
 PARTITION `p_2025_03_25` VALUES LESS THAN (739701) ENGINE = InnoDB,
 PARTITION `p_2025_03_26` VALUES LESS THAN (739702) ENGINE = InnoDB,
 PARTITION `p_2025_03_27` VALUES LESS THAN (739703) ENGINE = InnoDB,
 PARTITION `p_2025_03_28` VALUES LESS THAN (739704) ENGINE = InnoDB,
 PARTITION `p_2025_03_29` VALUES LESS THAN (739705) ENGINE = InnoDB,
 PARTITION `p_2025_03_30` VALUES LESS THAN (739706) ENGINE = InnoDB,
 PARTITION `p_2025_03_31` VALUES LESS THAN (739707) ENGINE = InnoDB,
 PARTITION `p_2025_04_01` VALUES LESS THAN (739708) ENGINE = InnoDB,
 PARTITION `p_2025_04_02` VALUES LESS THAN (739709) ENGINE = InnoDB,
 PARTITION `p_2025_04_03` VALUES LESS THAN (739710) ENGINE = InnoDB,
 PARTITION `p_2025_04_04` VALUES LESS THAN (739711) ENGINE = InnoDB,
 PARTITION `p_2025_04_05` VALUES LESS THAN (739712) ENGINE = InnoDB,
 PARTITION `p_2025_04_06` VALUES LESS THAN (739713) ENGINE = InnoDB,
 PARTITION `p_2025_04_07` VALUES LESS THAN (739714) ENGINE = InnoDB);
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members_traffics_daily`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `members_traffics_daily` WRITE;
/*!40000 ALTER TABLE `members_traffics_daily` DISABLE KEYS */;
/*!40000 ALTER TABLE `members_traffics_daily` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `members_traffics_monthly`
--

DROP TABLE IF EXISTS `members_traffics_monthly`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `members_traffics_monthly` (
  `member_id` int(11) NOT NULL,
  `upload` bigint(20) unsigned NOT NULL,
  `download` bigint(20) unsigned NOT NULL,
  `local_upload` bigint(20) unsigned NOT NULL,
  `local_download` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`member_id`,`date`),
  KEY `member_id` (`member_id`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci
 PARTITION BY RANGE (to_days(`date`))
(PARTITION `p_first` VALUES LESS THAN (719528) ENGINE = InnoDB,
 PARTITION `p_2023_04_01` VALUES LESS THAN (739006) ENGINE = InnoDB,
 PARTITION `p_2023_05_01` VALUES LESS THAN (739037) ENGINE = InnoDB,
 PARTITION `p_2023_06_01` VALUES LESS THAN (739067) ENGINE = InnoDB,
 PARTITION `p_2023_07_01` VALUES LESS THAN (739098) ENGINE = InnoDB,
 PARTITION `p_2023_08_01` VALUES LESS THAN (739129) ENGINE = InnoDB,
 PARTITION `p_2023_09_01` VALUES LESS THAN (739159) ENGINE = InnoDB,
 PARTITION `p_2023_10_01` VALUES LESS THAN (739190) ENGINE = InnoDB,
 PARTITION `p_2023_11_01` VALUES LESS THAN (739220) ENGINE = InnoDB,
 PARTITION `p_2023_12_01` VALUES LESS THAN (739251) ENGINE = InnoDB,
 PARTITION `p_2024_01_01` VALUES LESS THAN (739282) ENGINE = InnoDB,
 PARTITION `p_2024_02_01` VALUES LESS THAN (739311) ENGINE = InnoDB,
 PARTITION `p_2024_03_01` VALUES LESS THAN (739342) ENGINE = InnoDB,
 PARTITION `p_2024_04_01` VALUES LESS THAN (739372) ENGINE = InnoDB,
 PARTITION `p_2024_05_01` VALUES LESS THAN (739403) ENGINE = InnoDB,
 PARTITION `p_2024_06_01` VALUES LESS THAN (739433) ENGINE = InnoDB,
 PARTITION `p_2024_07_01` VALUES LESS THAN (739464) ENGINE = InnoDB,
 PARTITION `p_2024_08_01` VALUES LESS THAN (739495) ENGINE = InnoDB,
 PARTITION `p_2024_09_01` VALUES LESS THAN (739525) ENGINE = InnoDB,
 PARTITION `p_2024_10_01` VALUES LESS THAN (739556) ENGINE = InnoDB,
 PARTITION `p_2024_11_01` VALUES LESS THAN (739586) ENGINE = InnoDB,
 PARTITION `p_2024_12_01` VALUES LESS THAN (739617) ENGINE = InnoDB,
 PARTITION `p_2025_01_01` VALUES LESS THAN (739648) ENGINE = InnoDB,
 PARTITION `p_2025_02_01` VALUES LESS THAN (739676) ENGINE = InnoDB,
 PARTITION `p_2025_03_01` VALUES LESS THAN (739707) ENGINE = InnoDB,
 PARTITION `p_2025_04_01` VALUES LESS THAN (739737) ENGINE = InnoDB);
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members_traffics_monthly`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `members_traffics_monthly` WRITE;
/*!40000 ALTER TABLE `members_traffics_monthly` DISABLE KEYS */;
/*!40000 ALTER TABLE `members_traffics_monthly` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `members_traffics_yearly`
--

DROP TABLE IF EXISTS `members_traffics_yearly`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `members_traffics_yearly` (
  `member_id` int(11) NOT NULL,
  `upload` bigint(20) unsigned NOT NULL,
  `download` bigint(20) unsigned NOT NULL,
  `local_upload` bigint(20) unsigned NOT NULL,
  `local_download` bigint(20) unsigned NOT NULL,
  `date` date NOT NULL,
  PRIMARY KEY (`member_id`,`date`),
  KEY `member_id` (`member_id`),
  KEY `date` (`date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members_traffics_yearly`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `members_traffics_yearly` WRITE;
/*!40000 ALTER TABLE `members_traffics_yearly` DISABLE KEYS */;
/*!40000 ALTER TABLE `members_traffics_yearly` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `members_whitelists`
--

DROP TABLE IF EXISTS `members_whitelists`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `members_whitelists` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `permanent` tinyint(1) NOT NULL,
  `since` date NOT NULL,
  `until` date NOT NULL,
  `comment` text DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `since_index` (`since`),
  KEY `until` (`until`),
  KEY `members_whitelists_member_id_fk` (`member_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `members_whitelists_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `members_whitelists_member_id_fk` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Redirection member white list.';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `members_whitelists`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `members_whitelists` WRITE;
/*!40000 ALTER TABLE `members_whitelists` DISABLE KEYS */;
INSERT INTO `members_whitelists` VALUES
(1,1,1,'2025-04-07','9999-12-31',NULL,NULL);
/*!40000 ALTER TABLE `members_whitelists` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `membership_interrupts`
--

DROP TABLE IF EXISTS `membership_interrupts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `membership_interrupts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `member_id` int(11) NOT NULL,
  `members_fee_id` int(11) DEFAULT NULL,
  `comment` varchar(255) DEFAULT NULL,
  `end_after_interrupt_end` smallint(6) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `members_fee_id` (`members_fee_id`),
  CONSTRAINT `membership_interrupts_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `membership_interrupts_ibfk_2` FOREIGN KEY (`members_fee_id`) REFERENCES `members_fees` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `membership_interrupts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `membership_interrupts` WRITE;
/*!40000 ALTER TABLE `membership_interrupts` DISABLE KEYS */;
/*!40000 ALTER TABLE `membership_interrupts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `membership_transfers`
--

DROP TABLE IF EXISTS `membership_transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `membership_transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `from_member_id` int(11) NOT NULL,
  `to_member_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `from_member_id` (`from_member_id`),
  KEY `to_member_id` (`to_member_id`),
  CONSTRAINT `from_member_id_fk` FOREIGN KEY (`from_member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `to_member_id_fk` FOREIGN KEY (`to_member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `membership_transfers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `membership_transfers` WRITE;
/*!40000 ALTER TABLE `membership_transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `membership_transfers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `messages`
--

DROP TABLE IF EXISTS `messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL COMMENT 'Name of the redirection message',
  `text` text DEFAULT NULL COMMENT 'Content of message, can contain HTML code.',
  `email_text` text DEFAULT NULL,
  `sms_text` varchar(760) DEFAULT NULL,
  `type` tinyint(4) DEFAULT NULL COMMENT 'Types of messages are saved in Mesage_Model.',
  `self_cancel` tinyint(4) DEFAULT NULL COMMENT 'Possibility of self-canceling of redirection message.',
  `ignore_whitelist` tinyint(4) DEFAULT 0 COMMENT 'If set, than IP address in whitelist are also redirected.',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=28 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='messages used for redirection';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `messages` WRITE;
/*!40000 ALTER TABLE `messages` DISABLE KEYS */;
INSERT INTO `messages` VALUES
(1,'Contact information','Side panel with contacts',NULL,NULL,1,NULL,0),
(2,'Page after canceling redirection','Content of page after redirection',NULL,NULL,2,NULL,0),
(3,'Unknown device','Content of unknown device page',NULL,NULL,3,0,0),
(4,'Interrupted membership message','Content of page for interrupted membership',NULL,NULL,4,0,1),
(5,'Debtor message','Content of page for debtors',NULL,NULL,5,0,0),
(6,'Payment notice','Content of page for payment notice',NULL,NULL,6,1,0),
(7,'Unallowed connecting place',NULL,NULL,NULL,7,0,0),
(8,'Received payment notice',NULL,'Hello {{ member_name }},<br /><br />Your payment has been accepted into FreenetIS.<br/>Your current balance is: {{ balance }},-','Your payment has been accepted into FreenetIS. Your current balance is: {{ balance }},-',8,NULL,1),
(9,'Application for membership approved',NULL,'Hello {{ member_name }},<br/><br/>your membership application has been approved. You are one of us from now :-)<br/><br/>Your association!',NULL,9,NULL,1),
(10,'Application for membership rejected',NULL,'Hello {{ member_name }},<br/><br/>your membership application has been refused. Sorry :-(',NULL,10,NULL,1),
(11,'Notice of adding connection request',NULL,'Hello {{ member_name }},<br /><br />your request for connection has been stored.<br /><br />Details:<br /> <br /> {{ comment }}<br /><br />Your will be inform about approving/rejecting of your request by e-mail.<br /><br />Your association',NULL,13,NULL,1),
(12,'Request for connection approved',NULL,'Hello {{ member_name }},<br/><br/>your request for connection has been approoved, details:<br/><br/>{{ comment }}<br/><br/>Your association',NULL,11,NULL,1),
(13,'Request for connection rejected',NULL,'Hello {{ member_name }},<br/><br/>your request for connection has been rejected, details:<br/><br/>{{ comment }}<br/><br/>Your association',NULL,12,NULL,1),
(14,'Host is unreachable',NULL,'{% for host in hosts %}<p>Host {{ host.device_name }} is unreachable since {{ host.state_changed_date }}.</p>{% endfor %}',NULL,14,NULL,0),
(15,'Host is again reachable',NULL,'{% for host in hosts %}<p>Host {{ host.device_name }} is again reachable since {{ host.state_changed_date }}.</p>{% endfor %}',NULL,15,NULL,0),
(16,'Membership interrupt begins notification',NULL,NULL,NULL,17,NULL,1),
(17,'Membership interrupt ends notification',NULL,NULL,NULL,18,NULL,1),
(18,'Former member message','You are not a member of this association anymore.',NULL,NULL,19,NULL,1),
(19,'Test connection has expired','Test connection has expired. You must submit your membership registration!',NULL,NULL,16,NULL,0),
(20,'Big debtor message','Content of page for big debtors',NULL,NULL,20,0,0),
(21,'Verify contact',NULL,'<p>Please, verify your FreenetIS e-mail address contact {{ contact }} by clicking on this link: <a href=\"{{ verify_link }}\" target=\"_blank\">{{ verify_link }}</a></p>',NULL,20,0,1),
(22,'New ticket added','','<p>Právě byl v systému Freenetis vytvořen nový tiket uživatelem <strong>{{ user }}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {{ name }}</p>\n<p><strong>Adresa:</strong> {{ address }}</p>\n<p><strong>Kontaktní informace:</strong> {{ contact }}</p>\n<p><strong>Typ: </strong>{{ type }}</p>\n<p><strong>Komentář: </strong>{{ comment }}</p>\n<p><strong>Priorita:</strong> {{ priority }}</p>\n<p><strong>Stav:</strong> {{ state }}</p>\n<p><strong>Plánováno na:</strong> {{ planned_to }}</p>\n<p><strong>Doba trvání práce:</strong> {{ duration }}</p>\n<p><strong>Dokončit do:</strong> {{ do_until }}</p>\n<p><strong>Odkaz: </strong>{{ link }}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {{ techs }}</p>',NULL,21,1,0),
(23,'Ticket edited','','<p>Právě byl změnen tiket (<strong>{{ ticket_id }}</strong>) v systému Freenetis uživatelem <strong>{{ user }}</strong>:</p>\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Nový stav tiketu:</span></p>\n<p> </p>\n<p><strong>Jméno:</strong> {{ name }}</p>\n<p><strong>Adresa</strong>: {{ address }}</p>\n<p><strong>Kontaktní informace:</strong> {{ contact }}</p>\n<p><strong>Typ: </strong>{{ type }}</p>\n<p><strong>Komentář: </strong>{{ comment }}</p>\n<p><strong>Priorita:</strong> {{ priority }}</p>\n<p><strong>Stav:</strong> {{ state }}</p>\n<p><strong>Plánováno na:</strong> {{ planned_to }}</p>\n<p><strong>Doba trvání práce:</strong> {{ duration }}</p>\n<p><strong>Dokončit do:</strong> {{ do_until }}</p>\n<p><strong>Odkaz: </strong>{{ ticket_anchor }}</p>\n<p><strong>Přiřazení technici:</strong> {{ techs }}</p>\n<p> </p>\n<p><strong><span><span style=\"color: #ff0000;\">Předchozí stav</span><span>,</span></span> <span style=\"color: #339966;\">Nový stav</span>, Nezměněno</strong></p>\n<p> </p>',NULL,22,1,0),
(24,'Ticket added comment','','<p>Právě byl přidán komentář k tiketu (<strong>{{ ticket_id }}</strong>) v systému Freenetis uživatelem <strong>{{ user }}</strong>:</p>\n<p> </p>\n<p><strong>Nový komentář:</strong></p>\n<p>{{ new_comment }}</p>\n<p> </p>\n<hr />\n<p> </p>\n<p><span style=\"text-decoration: underline;\">Detail tiketu: </span></p>\n<p><strong>Jméno:</strong> {{ name }}</p>\n<p><strong>Adresa:</strong> {{ address }}</p>\n<p><strong>Kontaktní informace:</strong> {{ contact }}</p>\n<p><strong>Typ: </strong>{{ type }}</p>\n<p><strong>Komentář: </strong>{{ comment }}</p>\n<p><strong>Priorita:</strong> {{ priority }}</p>\n<p><strong>Stav:</strong> {{ state }}</p>\n<p><strong>Plánováno na:</strong> {{ planned_to }}</p>\n<p><strong>Doba trvání práce:</strong> {{ duration }}</p>\n<p><strong>Dokončit do:</strong> {{ do_until }}</p>\n<p><strong>Odkaz: </strong>{{ ticket_anchor }}</p>\n<p><strong>Přiřazení technici:</strong> {{ techs }}</p>\n<p> </p>\n<p> </p>',NULL,23,1,0),
(25,'Ticket technician notification','','<p>Právě Vám byl v systému Freenetis přiřazen nový tiket uživatelem <strong>{{ user }}</strong>:</p>\n<p> </p>\n<p><strong>Jméno:</strong> {{ name }}</p>\n<p><strong>Kontaktní informace:</strong> {{ contact }}</p>\n<p><strong>Typ: </strong>{{ type }}</p>\n<p><strong>Komentář: </strong>{{ comment }}</p>\n<p><strong>Priorita:</strong> {{ priority }}</p>\n<p><strong>Stav:</strong> {{ state }}</p>\n<p><strong>Plánováno na:</strong> {{ planned_to }}</p>\n<p><strong>Doba trvání práce:</strong> {{ duration }}</p>\n<p><strong>Dokončit do:</strong> {{ do_until }}</p>\n<p><strong>Odkaz: </strong>{{ link }}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {{ techs }}</p>',NULL,24,1,0),
(26,'Ticket - auto-close report','','<p><strong>Zpráva systému FreenetIS.</strong></p>\n<p>Právě došlo k automatickému uzavření <strong>{{total}} </strong>tiketů, které byly ve stavu Čeká se:<br />{{ticket_list}}</p>',NULL,25,0,0),
(27,'Tiket - připomenutí tiketu','','<p><strong>Tento e-mail byl automaticky vygenerován systémem FreenetIS.</strong></p><hr /><br/> <p>Připomínka naplánovaného tiketu <strong>{{title}}</strong> v čase <strong>{{agreed_date}}</strong>. </p><br/><p><u>Detail tiketu:</u></p>\n<p><strong>Jméno:</strong> {{name}}</p>\n<p><strong>Adresa:</strong> {{address}}</p>\n<p><strong>Kontaktní informace:</strong> {{contact}}</p>\n<p><strong>Typ: </strong>{{type}}</p>\n<p><strong>Komentář: </strong>{{comment}}</p>\n<p><strong>Priorita:</strong> {{priority}}</p>\n<p><strong>Stav:</strong> <strong style=\"color:red;\">{{state}}</strong></p>\n<p><strong>Plánováno od:</strong> {{planned_date_start}}</p>\n<p><strong>Plánováno do: </strong>{{planned_date_end}}</p>\n<p><strong>Domluveno na: </strong><strong style=\"color:red;\">{{agreed_date}}</strong></p>\n<p><strong>Doba trvání práce:</strong> {{duration}}</p>\n<p><strong>Odkaz: </strong>{{link}}</p>\n<p> </p>\n<p><strong>Přiřazení technici:</strong> {{techs}}</p><p></p><br/><hr />\n     <p><strong>Tento e-mail byl automaticky vygenerován systémem FreenetIS.</strong></p>',NULL,26,0,0);
/*!40000 ALTER TABLE `messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `messages_automatical_activations`
--

DROP TABLE IF EXISTS `messages_automatical_activations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages_automatical_activations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `message_id` int(11) NOT NULL,
  `type` smallint(6) NOT NULL,
  `attribute` varchar(255) DEFAULT NULL,
  `redirection_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `email_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `sms_enabled` tinyint(1) NOT NULL DEFAULT 0,
  `send_activation_to_email` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `message_id_fk` (`message_id`),
  CONSTRAINT `message_id_fk` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages_automatical_activations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `messages_automatical_activations` WRITE;
/*!40000 ALTER TABLE `messages_automatical_activations` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages_automatical_activations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `messages_ip_addresses`
--

DROP TABLE IF EXISTS `messages_ip_addresses`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `messages_ip_addresses` (
  `message_id` int(11) NOT NULL COMMENT 'redirection message',
  `ip_address_id` int(11) NOT NULL COMMENT 'redirected ip address',
  `user_id` int(11) DEFAULT NULL COMMENT 'user id of admin who redirects',
  `comment` text DEFAULT NULL COMMENT 'personal comment from admin for redirected user',
  `datetime` datetime NOT NULL COMMENT 'Date and time of setting redirection',
  PRIMARY KEY (`message_id`,`ip_address_id`),
  KEY `user_id` (`user_id`),
  KEY `ip_address_id` (`ip_address_id`),
  CONSTRAINT `messages_ip_addresses_ibfk_1` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ip_addresses_ibfk_2` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ip_addresses_ibfk_3` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `messages_ip_addresses_ibfk_4` FOREIGN KEY (`message_id`) REFERENCES `messages` (`id`) ON DELETE CASCADE,
  CONSTRAINT `messages_ip_addresses_ibfk_5` FOREIGN KEY (`ip_address_id`) REFERENCES `ip_addresses` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='junction table between redirected ip address and message of redirection';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `messages_ip_addresses`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `messages_ip_addresses` WRITE;
/*!40000 ALTER TABLE `messages_ip_addresses` DISABLE KEYS */;
/*!40000 ALTER TABLE `messages_ip_addresses` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `monitor_hosts`
--

DROP TABLE IF EXISTS `monitor_hosts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `monitor_hosts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `device_id` int(11) NOT NULL,
  `state` tinyint(1) NOT NULL,
  `state_changed` tinyint(1) NOT NULL,
  `state_changed_date` datetime NOT NULL,
  `last_attempt_date` datetime NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `last_notification_date` datetime DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `device_id` (`device_id`),
  KEY `state` (`state`),
  KEY `state_changed` (`state_changed`),
  CONSTRAINT `monitor_hosts_ibfk_1` FOREIGN KEY (`device_id`) REFERENCES `devices` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `monitor_hosts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `monitor_hosts` WRITE;
/*!40000 ALTER TABLE `monitor_hosts` DISABLE KEYS */;
/*!40000 ALTER TABLE `monitor_hosts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_calls`
--

DROP TABLE IF EXISTS `phone_calls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_calls` (
  `phone_invoice_user_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datetime` datetime NOT NULL COMMENT 'Call started at',
  `price` float NOT NULL,
  `length` time NOT NULL,
  `number` varchar(15) NOT NULL COMMENT 'Called',
  `period` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `private` tinyint(1) DEFAULT 1 COMMENT 'Was call private?',
  PRIMARY KEY (`id`),
  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
  KEY `datetime` (`datetime`),
  KEY `number` (`number`),
  CONSTRAINT `phone_calls_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_calls_ibfk_2` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of call service of phone invoice';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_calls`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_calls` WRITE;
/*!40000 ALTER TABLE `phone_calls` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_calls` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_connections`
--

DROP TABLE IF EXISTS `phone_connections`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_connections` (
  `phone_invoice_user_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datetime` datetime NOT NULL COMMENT 'Connection started at',
  `price` float NOT NULL,
  `transfered` int(11) NOT NULL COMMENT 'In kB',
  `period` varchar(100) DEFAULT NULL,
  `apn` varchar(100) DEFAULT NULL,
  `private` tinyint(1) DEFAULT 1 COMMENT 'Was it private?',
  PRIMARY KEY (`id`),
  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
  KEY `datetime` (`datetime`),
  CONSTRAINT `phone_connections_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_connections_ibfk_2` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of data service(internet connection) of phone invoice';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_connections`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_connections` WRITE;
/*!40000 ALTER TABLE `phone_connections` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_connections` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_fixed_calls`
--

DROP TABLE IF EXISTS `phone_fixed_calls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_fixed_calls` (
  `phone_invoice_user_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datetime` datetime NOT NULL COMMENT 'Call started at',
  `price` float NOT NULL,
  `length` time NOT NULL,
  `number` varchar(15) NOT NULL COMMENT 'Called',
  `period` varchar(100) DEFAULT NULL,
  `destiny` varchar(200) DEFAULT NULL,
  `private` tinyint(1) DEFAULT 1 COMMENT 'Was fised call private?',
  PRIMARY KEY (`id`),
  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
  KEY `datetime` (`datetime`),
  KEY `number` (`number`),
  CONSTRAINT `phone_fixed_calls_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_fixed_calls_ibfk_2` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of fixed call service of phone invoice';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_fixed_calls`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_fixed_calls` WRITE;
/*!40000 ALTER TABLE `phone_fixed_calls` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_fixed_calls` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_invoice_users`
--

DROP TABLE IF EXISTS `phone_invoice_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_invoice_users` (
  `user_id` int(11) DEFAULT NULL COMMENT 'ID of user or NULL if user was not assigned yet',
  `phone_invoice_id` int(11) NOT NULL,
  `transfer_id` int(11) DEFAULT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone_number` varchar(15) NOT NULL COMMENT 'Phone nuber with prefix with leading plus',
  `locked` tinyint(1) unsigned NOT NULL COMMENT 'User locked his invoice as filled in.',
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`phone_invoice_id`),
  KEY `phone_invoice_id` (`phone_invoice_id`),
  KEY `phone_number` (`phone_number`),
  KEY `transfer_id` (`transfer_id`),
  CONSTRAINT `phone_invoice_users_ibfk_1` FOREIGN KEY (`phone_invoice_id`) REFERENCES `phone_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_invoice_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_invoice_users_ibfk_3` FOREIGN KEY (`phone_invoice_id`) REFERENCES `phone_invoices` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_invoice_users_ibfk_4` FOREIGN KEY (`transfer_id`) REFERENCES `transfers` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of user invoices for phone';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_invoice_users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_invoice_users` WRITE;
/*!40000 ALTER TABLE `phone_invoice_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_invoice_users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_invoices`
--

DROP TABLE IF EXISTS `phone_invoices`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_invoices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `date_of_issuance` date NOT NULL,
  `billing_period_from` date NOT NULL,
  `billing_period_to` date NOT NULL,
  `variable_symbol` bigint(11) NOT NULL,
  `specific_symbol` bigint(11) NOT NULL,
  `total_price` float NOT NULL COMMENT 'Price without taxes',
  `tax` float NOT NULL COMMENT 'DPH',
  `tax_rate` smallint(6) NOT NULL COMMENT 'DPH in percents',
  `locked` tinyint(1) DEFAULT 0 COMMENT 'Indicate if invoice is locked for editing from users (not admin)',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of phone invoices';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_invoices`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_invoices` WRITE;
/*!40000 ALTER TABLE `phone_invoices` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_invoices` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_operator_prefixes`
--

DROP TABLE IF EXISTS `phone_operator_prefixes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_operator_prefixes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `phone_operator_id` int(11) NOT NULL,
  `prefix` varchar(4) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `prefix` (`prefix`),
  KEY `phone_operator_id` (`phone_operator_id`),
  CONSTRAINT `phone_operator_prefixes_ibfk_1` FOREIGN KEY (`phone_operator_id`) REFERENCES `phone_operators` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_operator_prefixes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_operator_prefixes` WRITE;
/*!40000 ALTER TABLE `phone_operator_prefixes` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_operator_prefixes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_operators`
--

DROP TABLE IF EXISTS `phone_operators`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_operators` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `country_id` smallint(6) NOT NULL,
  `name` varchar(255) DEFAULT NULL,
  `phone_number_length` smallint(2) DEFAULT 6,
  `sms_enabled` tinyint(1) DEFAULT 0 COMMENT 'Allows SMS sendind for this operator?',
  PRIMARY KEY (`id`),
  KEY `country_id` (`country_id`),
  CONSTRAINT `phone_operators_ibfk_1` FOREIGN KEY (`country_id`) REFERENCES `countries` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_operators`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_operators` WRITE;
/*!40000 ALTER TABLE `phone_operators` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_operators` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_pays`
--

DROP TABLE IF EXISTS `phone_pays`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_pays` (
  `phone_invoice_user_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datetime` datetime NOT NULL COMMENT 'Payed at',
  `price` float NOT NULL,
  `number` varchar(15) NOT NULL COMMENT 'Pay to',
  `description` varchar(200) DEFAULT NULL,
  `private` tinyint(4) DEFAULT 1 COMMENT 'Was pay private?',
  PRIMARY KEY (`id`),
  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
  KEY `datetime` (`datetime`),
  KEY `number` (`number`),
  CONSTRAINT `phone_pays_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_pays_ibfk_2` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of pays of phone invoice';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_pays`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_pays` WRITE;
/*!40000 ALTER TABLE `phone_pays` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_pays` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_roaming_sms_messages`
--

DROP TABLE IF EXISTS `phone_roaming_sms_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_roaming_sms_messages` (
  `phone_invoice_user_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datetime` datetime NOT NULL COMMENT 'Message send at',
  `price` float NOT NULL,
  `roaming_zone` varchar(200) DEFAULT NULL,
  `private` tinyint(4) DEFAULT 1 COMMENT 'Was message private?',
  PRIMARY KEY (`id`),
  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
  KEY `datetime` (`datetime`),
  CONSTRAINT `phone_roaming_sms_messages_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_roaming_sms_messages_ibfk_2` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of sms messages service of phone invoice';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_roaming_sms_messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_roaming_sms_messages` WRITE;
/*!40000 ALTER TABLE `phone_roaming_sms_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_roaming_sms_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_sms_messages`
--

DROP TABLE IF EXISTS `phone_sms_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_sms_messages` (
  `phone_invoice_user_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datetime` datetime NOT NULL COMMENT 'Message send at',
  `price` float NOT NULL,
  `number` varchar(15) NOT NULL COMMENT 'Send to',
  `period` varchar(100) DEFAULT NULL,
  `description` varchar(200) DEFAULT NULL,
  `private` tinyint(4) DEFAULT 1 COMMENT 'Was message private?',
  PRIMARY KEY (`id`),
  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
  KEY `datetime` (`datetime`),
  KEY `number` (`number`),
  CONSTRAINT `phone_sms_messages_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_sms_messages_ibfk_2` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of sms messages service of phone invoice';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_sms_messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_sms_messages` WRITE;
/*!40000 ALTER TABLE `phone_sms_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_sms_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `phone_vpn_calls`
--

DROP TABLE IF EXISTS `phone_vpn_calls`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `phone_vpn_calls` (
  `phone_invoice_user_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `datetime` datetime NOT NULL COMMENT 'Call started at',
  `price` float NOT NULL,
  `length` time NOT NULL,
  `number` varchar(15) NOT NULL COMMENT 'Called to',
  `period` varchar(100) DEFAULT NULL,
  `group` varchar(200) DEFAULT NULL,
  `private` tinyint(1) DEFAULT 1 COMMENT 'Was call private?',
  PRIMARY KEY (`id`),
  KEY `phone_invoice_users_id` (`phone_invoice_user_id`),
  KEY `datetime` (`datetime`),
  KEY `number` (`number`),
  CONSTRAINT `phone_vpn_calls_ibfk_1` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `phone_vpn_calls_ibfk_2` FOREIGN KEY (`phone_invoice_user_id`) REFERENCES `phone_invoice_users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Table of vpn call service of phone invoice';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `phone_vpn_calls`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `phone_vpn_calls` WRITE;
/*!40000 ALTER TABLE `phone_vpn_calls` DISABLE KEYS */;
/*!40000 ALTER TABLE `phone_vpn_calls` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `private_users_contacts`
--

DROP TABLE IF EXISTS `private_users_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `private_users_contacts` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `user_id` int(10) NOT NULL COMMENT 'User who has private contact',
  `contact_id` int(10) NOT NULL,
  `description` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`,`contact_id`),
  KEY `private_users_contacts_ibfk_2` (`contact_id`),
  CONSTRAINT `private_users_contacts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `private_users_contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Private address book of each user';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `private_users_contacts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `private_users_contacts` WRITE;
/*!40000 ALTER TABLE `private_users_contacts` DISABLE KEYS */;
/*!40000 ALTER TABLE `private_users_contacts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `requests`
--

DROP TABLE IF EXISTS `requests`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `approval_template_id` int(11) DEFAULT NULL,
  `type` smallint(6) NOT NULL DEFAULT 0,
  `description` mediumtext DEFAULT NULL,
  `suggest_amount` int(11) NOT NULL COMMENT 'suggest amount by user',
  `date` date NOT NULL,
  `state` tinyint(1) NOT NULL,
  `comments_thread_id` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `comments_thread_id` (`comments_thread_id`),
  KEY `approval_template_id` (`approval_template_id`),
  CONSTRAINT `requests_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `requests_ibfk_2` FOREIGN KEY (`approval_template_id`) REFERENCES `approval_templates` (`id`) ON DELETE SET NULL,
  CONSTRAINT `requests_ibfk_3` FOREIGN KEY (`comments_thread_id`) REFERENCES `comments_threads` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `requests`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `requests` WRITE;
/*!40000 ALTER TABLE `requests` DISABLE KEYS */;
/*!40000 ALTER TABLE `requests` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `sequences`
--

DROP TABLE IF EXISTS `sequences`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sequences` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL,
  `prefix` varchar(20) NOT NULL,
  `starting_value` int(11) NOT NULL DEFAULT 0,
  `num_length` tinyint(4) NOT NULL DEFAULT 5,
  `active` tinyint(1) NOT NULL DEFAULT 1,
  `type` tinyint(4) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sequences`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `sequences` WRITE;
/*!40000 ALTER TABLE `sequences` DISABLE KEYS */;
/*!40000 ALTER TABLE `sequences` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `sessions`
--

DROP TABLE IF EXISTS `sessions`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sessions` (
  `session_id` varchar(40) NOT NULL,
  `last_activity` int(11) NOT NULL,
  `data` text NOT NULL,
  PRIMARY KEY (`session_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sessions`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `sessions` WRITE;
/*!40000 ALTER TABLE `sessions` DISABLE KEYS */;
/*!40000 ALTER TABLE `sessions` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `sms_messages`
--

DROP TABLE IF EXISTS `sms_messages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `sms_messages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `sms_message_id` int(11) DEFAULT NULL,
  `stamp` datetime NOT NULL,
  `send_date` datetime NOT NULL,
  `text` varchar(800) NOT NULL,
  `sender` varchar(14) NOT NULL,
  `receiver` varchar(14) NOT NULL,
  `driver` tinyint(4) NOT NULL,
  `type` tinyint(4) NOT NULL,
  `state` tinyint(4) NOT NULL,
  `message` varchar(100) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `sms_message_id` (`sms_message_id`),
  KEY `sender` (`sender`),
  KEY `receiver` (`receiver`),
  CONSTRAINT `sms_messages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `sms_messages_ibfk_2` FOREIGN KEY (`sms_message_id`) REFERENCES `sms_messages` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `sms_messages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `sms_messages` WRITE;
/*!40000 ALTER TABLE `sms_messages` DISABLE KEYS */;
/*!40000 ALTER TABLE `sms_messages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `speed_classes`
--

DROP TABLE IF EXISTS `speed_classes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `speed_classes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(50) NOT NULL,
  `d_ceil` bigint(11) NOT NULL COMMENT 'QoS download ceil in bytes',
  `d_rate` bigint(11) NOT NULL COMMENT 'QoS download rate in bytes',
  `u_ceil` bigint(11) NOT NULL COMMENT 'QoS upload ceil in bytes',
  `u_rate` bigint(11) NOT NULL COMMENT 'QoS upload rate in bytes',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Defines speed classes for QoS';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `speed_classes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `speed_classes` WRITE;
/*!40000 ALTER TABLE `speed_classes` DISABLE KEYS */;
/*!40000 ALTER TABLE `speed_classes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `speed_groups`
--

DROP TABLE IF EXISTS `speed_groups`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `speed_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `speed_group_id` int(11) DEFAULT NULL,
  `name` varchar(255) NOT NULL,
  `d_ceil` bigint(11) NOT NULL,
  `u_ceil` bigint(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `speed_group_id` (`speed_group_id`),
  CONSTRAINT `parent_speed_group` FOREIGN KEY (`speed_group_id`) REFERENCES `speed_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `speed_groups`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `speed_groups` WRITE;
/*!40000 ALTER TABLE `speed_groups` DISABLE KEYS */;
/*!40000 ALTER TABLE `speed_groups` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `streets`
--

DROP TABLE IF EXISTS `streets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `streets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `town_id` int(11) DEFAULT NULL,
  `street` varchar(30) NOT NULL,
  `gps` polygon DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `street` (`street`),
  KEY `town_id` (`town_id`),
  CONSTRAINT `streets_ibfk_1` FOREIGN KEY (`town_id`) REFERENCES `towns` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `streets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `streets` WRITE;
/*!40000 ALTER TABLE `streets` DISABLE KEYS */;
INSERT INTO `streets` VALUES
(1,1,'Testovací',NULL);
/*!40000 ALTER TABLE `streets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `subnets`
--

DROP TABLE IF EXISTS `subnets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subnets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `speed_group_id` int(11) DEFAULT NULL,
  `regular_member_speed_class_id` int(11) DEFAULT NULL,
  `applicant_speed_class_id` int(11) DEFAULT NULL,
  `OSPF_area_id` int(11) DEFAULT NULL,
  `name` varchar(254) DEFAULT NULL,
  `network_address` varchar(15) DEFAULT NULL,
  `netmask` varchar(15) DEFAULT NULL,
  `redirect` tinyint(4) DEFAULT NULL COMMENT 'Bit mask for types of redirect',
  `dhcp` tinyint(1) NOT NULL DEFAULT 0,
  `dhcp_expired` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'If DHCP is enabled on this subnet, this value indicates if any of its record was updated and not synchronized to DHCP server.',
  `dns` tinyint(1) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `name` (`name`),
  KEY `network_address` (`network_address`),
  KEY `netmask` (`netmask`),
  KEY `regular_member_speed_class_id` (`regular_member_speed_class_id`),
  KEY `applicant_speed_class_id` (`applicant_speed_class_id`),
  KEY `speed_group_id` (`speed_group_id`),
  CONSTRAINT `subnets_ibfk_1` FOREIGN KEY (`regular_member_speed_class_id`) REFERENCES `speed_classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subnets_ibfk_2` FOREIGN KEY (`applicant_speed_class_id`) REFERENCES `speed_classes` (`id`) ON DELETE SET NULL,
  CONSTRAINT `subnets_speed_group` FOREIGN KEY (`speed_group_id`) REFERENCES `speed_groups` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subnets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `subnets` WRITE;
/*!40000 ALTER TABLE `subnets` DISABLE KEYS */;
/*!40000 ALTER TABLE `subnets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `subnets_owners`
--

DROP TABLE IF EXISTS `subnets_owners`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `subnets_owners` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `subnet_id` int(11) NOT NULL,
  `member_id` int(11) NOT NULL,
  `redirect` tinyint(4) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `redirect` (`redirect`),
  KEY `subnet_id` (`subnet_id`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `subnets_owners_ibfk_1` FOREIGN KEY (`subnet_id`) REFERENCES `subnets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `subnets_owners_ibfk_2` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `subnets_owners`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `subnets_owners` WRITE;
/*!40000 ALTER TABLE `subnets_owners` DISABLE KEYS */;
/*!40000 ALTER TABLE `subnets_owners` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets`
--

DROP TABLE IF EXISTS `tickets`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `remote_identifier` varchar(50) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL COMMENT 'user id who added record',
  `member_id` int(11) DEFAULT NULL,
  `address_point_id` int(11) DEFAULT NULL,
  `email_queue_id` int(11) DEFAULT NULL,
  `type` int(11) NOT NULL,
  `title` varchar(40) CHARACTER SET utf8mb3 COLLATE utf8mb3_uca1400_ai_ci DEFAULT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `comment` text NOT NULL,
  `duration` varchar(10) DEFAULT NULL,
  `state` int(11) NOT NULL,
  `priority` int(11) NOT NULL,
  `planned_date_start` date DEFAULT NULL,
  `planned_date_end` date DEFAULT NULL,
  `agreed_date` datetime DEFAULT NULL,
  `done_date` datetime DEFAULT NULL,
  `auto_close_date` date DEFAULT NULL,
  `create_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `address_point_id` (`address_point_id`),
  KEY `tickets_ibfk_3` (`member_id`),
  KEY `email_queue_id` (`email_queue_id`),
  CONSTRAINT `tickets_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `tickets_ibfk_2` FOREIGN KEY (`address_point_id`) REFERENCES `address_points` (`id`),
  CONSTRAINT `tickets_ibfk_3` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tickets_ibfk_4` FOREIGN KEY (`email_queue_id`) REFERENCES `email_queues` (`id`) ON DELETE SET NULL ON UPDATE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets` WRITE;
/*!40000 ALTER TABLE `tickets` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets_changes`
--

DROP TABLE IF EXISTS `tickets_changes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets_changes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `create_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tickets_changes_ibfk_1` (`ticket_id`),
  KEY `tickets_changes_ibfk_2` (`user_id`),
  CONSTRAINT `tickets_changes_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `tickets_changes_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets_changes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets_changes` WRITE;
/*!40000 ALTER TABLE `tickets_changes` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets_changes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets_changes_details`
--

DROP TABLE IF EXISTS `tickets_changes_details`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets_changes_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `tickets_change_id` int(11) NOT NULL,
  `attribute` varchar(50) NOT NULL,
  `old_value` text NOT NULL,
  `new_value` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `tickets_change_id` (`tickets_change_id`),
  CONSTRAINT `tickets_changes_details_ibfk_1` FOREIGN KEY (`tickets_change_id`) REFERENCES `tickets_changes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets_changes_details`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets_changes_details` WRITE;
/*!40000 ALTER TABLE `tickets_changes_details` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets_changes_details` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets_comments`
--

DROP TABLE IF EXISTS `tickets_comments`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets_comments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `comment` text NOT NULL,
  `create_date` datetime NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `tickets_comments_ibfk_1` (`ticket_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `tickets_comments_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `tickets_comments_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets_comments`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets_comments` WRITE;
/*!40000 ALTER TABLE `tickets_comments` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets_comments` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets_files`
--

DROP TABLE IF EXISTS `tickets_files`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets_files` (
  `ticket_id` int(11) NOT NULL,
  `file_id` int(11) NOT NULL,
  KEY `ticket_id` (`ticket_id`),
  KEY `file_id` (`file_id`),
  CONSTRAINT `tickets_files_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE,
  CONSTRAINT `tickets_files_ibfk_2` FOREIGN KEY (`file_id`) REFERENCES `files` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets_files`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets_files` WRITE;
/*!40000 ALTER TABLE `tickets_files` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets_files` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets_reminders`
--

DROP TABLE IF EXISTS `tickets_reminders`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets_reminders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `minutes` int(11) DEFAULT NULL COMMENT 'Notify "n" minutes before ticket "agreed_date"',
  `hours` int(11) DEFAULT NULL COMMENT 'Notify "n" hours before ticket "agreed_date"',
  `days` int(11) DEFAULT NULL COMMENT 'Notify "n" days before ticket "agreed_date"',
  `state` tinyint(4) NOT NULL,
  `self_created` tinyint(4) DEFAULT 0,
  `create_date` datetime NOT NULL DEFAULT current_timestamp(),
  `update_date` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `ticket_id` (`ticket_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `tickets_reminders_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`),
  CONSTRAINT `tickets_reminders_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets_reminders`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets_reminders` WRITE;
/*!40000 ALTER TABLE `tickets_reminders` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets_reminders` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `tickets_users`
--

DROP TABLE IF EXISTS `tickets_users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `tickets_users` (
  `ticket_id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  KEY `tickets_users_ibfk_1` (`ticket_id`),
  KEY `tickets_users_ibfk_2` (`user_id`),
  CONSTRAINT `tickets_users_ibfk_1` FOREIGN KEY (`ticket_id`) REFERENCES `tickets` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `tickets_users_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `tickets_users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `tickets_users` WRITE;
/*!40000 ALTER TABLE `tickets_users` DISABLE KEYS */;
/*!40000 ALTER TABLE `tickets_users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `towns`
--

DROP TABLE IF EXISTS `towns`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `towns` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `zip_code` varchar(10) NOT NULL,
  `town` varchar(50) NOT NULL,
  `quarter` varchar(50) DEFAULT NULL,
  `gps` polygon DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `town` (`town`),
  KEY `zip_code` (`zip_code`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `towns`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `towns` WRITE;
/*!40000 ALTER TABLE `towns` DISABLE KEYS */;
INSERT INTO `towns` VALUES
(1,'12345','Test','',NULL);
/*!40000 ALTER TABLE `towns` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `transfers`
--

DROP TABLE IF EXISTS `transfers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `transfers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `origin_id` int(11) DEFAULT NULL,
  `destination_id` int(11) DEFAULT NULL,
  `previous_transfer_id` int(11) DEFAULT NULL,
  `member_id` int(11) DEFAULT NULL COMMENT 'id of the member, to whom the transaction is assigned',
  `user_id` int(11) DEFAULT NULL COMMENT 'id of user, who added transfer',
  `type` tinyint(4) DEFAULT NULL,
  `datetime` datetime NOT NULL,
  `creation_datetime` datetime NOT NULL,
  `text` varchar(254) DEFAULT NULL,
  `amount` double NOT NULL,
  PRIMARY KEY (`id`),
  KEY `member_id` (`member_id`),
  KEY `datetime` (`datetime`,`text`),
  KEY `origin_id` (`origin_id`),
  KEY `destination_id` (`destination_id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `transfers_ibfk_1` FOREIGN KEY (`origin_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfers_ibfk_2` FOREIGN KEY (`destination_id`) REFERENCES `accounts` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfers_ibfk_3` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE SET NULL,
  CONSTRAINT `transfers_ibfk_4` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `transfers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `transfers` WRITE;
/*!40000 ALTER TABLE `transfers` DISABLE KEYS */;
/*!40000 ALTER TABLE `transfers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `translations`
--

DROP TABLE IF EXISTS `translations`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `translations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `original_term` varchar(254) NOT NULL,
  `translated_term` varchar(254) NOT NULL,
  `lang` varchar(50) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `original_term` (`original_term`)
) ENGINE=InnoDB AUTO_INCREMENT=61 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `translations`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `translations` WRITE;
/*!40000 ALTER TABLE `translations` DISABLE KEYS */;
INSERT INTO `translations` VALUES
(1,'client','klient','cs'),
(2,'home AP','domácí AP','cs'),
(3,'Telephone','Telefon','cs'),
(4,'Applicant','Čekatel na členství','cs'),
(5,'Regular member','Řádný člen','cs'),
(6,'Honorary member','Čestný člen','cs'),
(7,'Former member','Bývalý člen','cs'),
(8,'Vacating member','Prázdninový člen','cs'),
(9,'Non-statutory member','Člen bez statusu','cs'),
(10,'Bad payer','Neplatič','cs'),
(11,'Non-member','Nečlen','cs'),
(12,'Phone','Telefon','cs'),
(13,'Website','Web','cs'),
(14,'regular member fee','pravidelný členský příspěvek','cs'),
(15,'entrance fee','vstupní příspěvek','cs'),
(16,'transfer fee','poplatek za transakci','cs'),
(17,'bank transfer fee','poplatek za bankovní transakci','cs'),
(18,'penalty','pokuta','cs'),
(19,'bank','bankovní','cs'),
(20,'credit','kreditní','cs'),
(21,'infrastructure','infrastrukturní','cs'),
(22,'suppliers','dodavatelé','cs'),
(23,'unidentified','neidentifikovaný','cs'),
(24,'bank fees','bankovní poplatky','cs'),
(25,'bank interests','bankovní úroky','cs'),
(26,'operating','provozní','cs'),
(27,'credit','pasivní','cs'),
(28,'debit','aktivní','cs'),
(29,'tax','daňový','cs'),
(30,'non-tax','nedaňový','cs'),
(31,'balance sheet','rozvahový','cs'),
(32,'sub-ledger','podrozvahový','cs'),
(33,'closing','závěrkový','cs'),
(34,'income statement','výsledovkový','cs'),
(35,'Fee-free regular member','Řádný člen osvobozený od členských příspěvků','cs'),
(36,'Sympathizing member','Sympatizující člen','cs'),
(38,'Directional','Směrová','cs'),
(39,'Omnidirectional','Všesměrová','cs'),
(40,'Sectional','Sektorová','cs'),
(41,'Horizontal','Horizontální','cs'),
(42,'Vertical','Vertikální','cs'),
(43,'Circular','Kruhová','cs'),
(44,'air','vzduch','cs'),
(45,'cable','kabel','cs'),
(46,'single-mode optical fiber','jednovidové optické vlákno','cs'),
(47,'multi-mode optical fiber','vícevidové optické vlákno','cs'),
(48,'Horizontal and vertical','Horizontální i vertikální','cs'),
(49,'4 hours','4 hodiny','cs'),
(50,'End of day','Do konce dne','cs'),
(51,'End of month','Do konce měsíce','cs'),
(52,'Indefinitely','Na neurčito','cs'),
(53,'Admin contacting','Kontaktovaní správce','cs'),
(54,'Message','Zpráva','cs'),
(55,'Rules breaking','Porušení pravidel','cs'),
(56,'Spam','Rozesílání spamu','cs'),
(57,'Virus','Zavirovaný počítač','cs'),
(58,'Redirected','Přesměroval','cs'),
(59,'Edited','Upravil','cs'),
(60,'Deleted','Smazal','cs');
/*!40000 ALTER TABLE `translations` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `ulog2_ct`
--

DROP TABLE IF EXISTS `ulog2_ct`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `ulog2_ct` (
  `_ct_id` tinyint(4) DEFAULT NULL,
  `orig_ip_saddr` int(10) unsigned DEFAULT NULL,
  `orig_ip_daddr` int(10) unsigned DEFAULT NULL,
  `orig_ip_protocol` tinyint(3) unsigned DEFAULT NULL,
  `orig_l4_sport` smallint(5) unsigned DEFAULT NULL,
  `orig_l4_dport` smallint(5) unsigned DEFAULT NULL,
  `orig_raw_pktlen` bigint(20) DEFAULT 0,
  `orig_raw_pktcount` int(10) unsigned DEFAULT 0,
  `reply_ip_daddr` int(10) unsigned DEFAULT NULL,
  `reply_l4_dport` smallint(5) unsigned DEFAULT NULL,
  `reply_raw_pktlen` bigint(20) DEFAULT 0,
  `reply_raw_pktcount` int(10) unsigned DEFAULT 0,
  `icmp_code` tinyint(3) DEFAULT NULL,
  `icmp_type` tinyint(3) DEFAULT NULL,
  `flow_start_sec` int(10) DEFAULT 0,
  `flow_end_sec` int(10) DEFAULT 0,
  KEY `ct_tuple` (`flow_start_sec`,`orig_ip_daddr`,`orig_l4_dport`,`reply_l4_dport`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1 COLLATE=latin1_swedish_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `ulog2_ct`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `ulog2_ct` WRITE;
/*!40000 ALTER TABLE `ulog2_ct` DISABLE KEYS */;
/*!40000 ALTER TABLE `ulog2_ct` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `user_favourite_pages`
--

DROP TABLE IF EXISTS `user_favourite_pages`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `user_favourite_pages` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(30) NOT NULL,
  `title` varchar(50) NOT NULL,
  `page` varchar(255) NOT NULL,
  `default_page` tinyint(1) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `user_favourite_pages_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `user_favourite_pages`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `user_favourite_pages` WRITE;
/*!40000 ALTER TABLE `user_favourite_pages` DISABLE KEYS */;
/*!40000 ALTER TABLE `user_favourite_pages` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users`
--

DROP TABLE IF EXISTS `users`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users` (
  `member_id` int(11) NOT NULL,
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `login` varchar(50) DEFAULT NULL,
  `password` varchar(50) DEFAULT NULL,
  `password_request` varchar(10) DEFAULT NULL,
  `password_is_onetime` tinyint(1) NOT NULL,
  `name` varchar(30) DEFAULT NULL,
  `middle_name` varchar(30) DEFAULT NULL,
  `surname` varchar(60) DEFAULT NULL,
  `pre_title` varchar(40) DEFAULT NULL,
  `post_title` varchar(30) DEFAULT NULL,
  `birthday` date DEFAULT NULL,
  `type` tinyint(4) NOT NULL,
  `comment` varchar(250) DEFAULT NULL,
  `application_password` varchar(50) NOT NULL,
  `settings` text NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `login` (`login`),
  KEY `name` (`name`),
  KEY `surname` (`surname`),
  KEY `member_id` (`member_id`),
  CONSTRAINT `users_ibfk_1` FOREIGN KEY (`member_id`) REFERENCES `members` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users` WRITE;
/*!40000 ALTER TABLE `users` DISABLE KEYS */;
INSERT INTO `users` VALUES
(1,1,'admin','f865b53623b121fd34ee5426c792e5c33af8c227',NULL,0,'admin',NULL,'admin',NULL,NULL,'1970-01-01',1,NULL,'8bVz6n5x','');
/*!40000 ALTER TABLE `users` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users_contacts`
--

DROP TABLE IF EXISTS `users_contacts`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users_contacts` (
  `user_id` int(10) NOT NULL,
  `contact_id` int(10) NOT NULL,
  `mail_redirection` tinyint(1) NOT NULL DEFAULT 0 COMMENT 'In condition that this contact is an e-mail, this indicator specifies whether the inner system mail is redirected to this user''s e-mail box.',
  `comment` varchar(255) DEFAULT NULL,
  PRIMARY KEY (`user_id`,`contact_id`),
  KEY `users_contacts_ibfk_2` (`contact_id`),
  CONSTRAINT `users_contacts_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  CONSTRAINT `users_contacts_ibfk_2` FOREIGN KEY (`contact_id`) REFERENCES `contacts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci COMMENT='Pivot table';
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users_contacts`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users_contacts` WRITE;
/*!40000 ALTER TABLE `users_contacts` DISABLE KEYS */;
INSERT INTO `users_contacts` VALUES
(1,1,0,NULL),
(1,2,0,NULL);
/*!40000 ALTER TABLE `users_contacts` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `users_keys`
--

DROP TABLE IF EXISTS `users_keys`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `users_keys` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `key` text NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  CONSTRAINT `users_keys_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `users_keys`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `users_keys` WRITE;
/*!40000 ALTER TABLE `users_keys` DISABLE KEYS */;
/*!40000 ALTER TABLE `users_keys` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `variable_symbols`
--

DROP TABLE IF EXISTS `variable_symbols`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `variable_symbols` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `account_id` int(11) NOT NULL,
  `variable_symbol` varchar(10) NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `variable_symbol` (`variable_symbol`),
  KEY `account_id` (`account_id`),
  CONSTRAINT `variable_symbols_ibfk_1` FOREIGN KEY (`account_id`) REFERENCES `accounts` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `variable_symbols`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `variable_symbols` WRITE;
/*!40000 ALTER TABLE `variable_symbols` DISABLE KEYS */;
/*!40000 ALTER TABLE `variable_symbols` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `vlans`
--

DROP TABLE IF EXISTS `vlans`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `vlans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(254) DEFAULT NULL,
  `tag_802_1q` int(11) DEFAULT NULL,
  `comment` varchar(254) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `tag_802_1q` (`tag_802_1q`),
  KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `vlans`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `vlans` WRITE;
/*!40000 ALTER TABLE `vlans` DISABLE KEYS */;
INSERT INTO `vlans` VALUES
(1,'Default VLAN',1,'Default VLAN');
/*!40000 ALTER TABLE `vlans` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `votes`
--

DROP TABLE IF EXISTS `votes`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `votes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL COMMENT 'id of voter',
  `type` int(11) NOT NULL COMMENT 'type of vote',
  `fk_id` int(11) NOT NULL COMMENT 'id of foreign key',
  `aro_group_id` int(11) NOT NULL,
  `priority` int(11) NOT NULL,
  `vote` tinyint(1) DEFAULT NULL COMMENT 'value of user vote',
  `time` datetime NOT NULL,
  `comment` mediumtext NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`user_id`),
  KEY `fk_id` (`fk_id`),
  KEY `aro_group_id` (`aro_group_id`),
  CONSTRAINT `votes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `votes_ibfk_3` FOREIGN KEY (`aro_group_id`) REFERENCES `aro_groups` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `votes`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `votes` WRITE;
/*!40000 ALTER TABLE `votes` DISABLE KEYS */;
/*!40000 ALTER TABLE `votes` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Table structure for table `watchers`
--

DROP TABLE IF EXISTS `watchers`;
/*!40101 SET @saved_cs_client     = @@character_set_client */;
/*!40101 SET character_set_client = utf8mb4 */;
CREATE TABLE `watchers` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `aro_id` int(11) NOT NULL,
  `aro_type` int(11) NOT NULL DEFAULT 1,
  `type` int(11) NOT NULL,
  `fk_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `user_id` (`aro_id`,`type`,`fk_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb3 COLLATE=utf8mb3_czech_ci;
/*!40101 SET character_set_client = @saved_cs_client */;

--
-- Dumping data for table `watchers`
--

SET @OLD_AUTOCOMMIT=@@AUTOCOMMIT, @@AUTOCOMMIT=0;
LOCK TABLES `watchers` WRITE;
/*!40000 ALTER TABLE `watchers` DISABLE KEYS */;
/*!40000 ALTER TABLE `watchers` ENABLE KEYS */;
UNLOCK TABLES;
COMMIT;
SET AUTOCOMMIT=@OLD_AUTOCOMMIT;

--
-- Dumping routines for database 't_old'
--
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
/*!50003 DROP FUNCTION IF EXISTS `insert_rand` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb3 */ ;
/*!50003 SET character_set_results = utf8mb3 */ ;
/*!50003 SET collation_connection  = utf8mb3_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`freenetis`@`%` FUNCTION `insert_rand`() RETURNS bigint(20) unsigned
    READS SQL DATA
BEGIN
				SET @tnow=now();
					INSERT INTO ulog2_ct
					       (orig_ip_daddr,
        					orig_l4_dport,
        					reply_l4_dport,
        					flow_start_sec,
        					flow_end_sec
    					)
    					VALUES (
        					rand()*4294967295,
        					rand()*80,
        					rand()*65535,
        					unix_timestamp(@tnow - interval (rand()*60) second),
        					unix_timestamp(@tnow)
    					);
    					RETURN LAST_INSERT_ID();
					END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
/*!50003 DROP FUNCTION IF EXISTS `ip2str` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb3 */ ;
/*!50003 SET character_set_results = utf8mb3 */ ;
/*!50003 SET collation_connection  = utf8mb3_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`freenetis`@`%` FUNCTION `ip2str`(ip INT UNSIGNED) RETURNS varchar(15) CHARSET latin1 COLLATE latin1_swedish_ci
    DETERMINISTIC
RETURN concat(ip & 255, ".", ip>>8 & 255, ".", ip>>16 & 255, ".", ip>>24)
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
/*!50003 DROP FUNCTION IF EXISTS `swap_endian` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb3 */ ;
/*!50003 SET character_set_results = utf8mb3 */ ;
/*!50003 SET collation_connection  = utf8mb3_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`freenetis`@`%` FUNCTION `swap_endian`(ip INT UNSIGNED) RETURNS int(10) unsigned
    DETERMINISTIC
RETURN ((ip & 255)<<24 | (ip & 65280)<<8 | (ip>>8 & 65280) | ip>>24)
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!50003 SET @saved_sql_mode       = @@sql_mode */ ;
/*!50003 SET sql_mode              = 'NO_AUTO_VALUE_ON_ZERO' */ ;
/*!50003 DROP FUNCTION IF EXISTS `UPDATE_CT` */;
/*!50003 SET @saved_cs_client      = @@character_set_client */ ;
/*!50003 SET @saved_cs_results     = @@character_set_results */ ;
/*!50003 SET @saved_col_connection = @@collation_connection */ ;
/*!50003 SET character_set_client  = utf8mb3 */ ;
/*!50003 SET character_set_results = utf8mb3 */ ;
/*!50003 SET collation_connection  = utf8mb3_general_ci */ ;
DELIMITER ;;
CREATE DEFINER=`freenetis`@`%` FUNCTION `UPDATE_CT`(`_orig_ip_saddr` INT UNSIGNED,
					`_orig_ip_daddr` INT UNSIGNED,
					`_orig_ip_protocol` TINYINT(3) UNSIGNED,
					`_orig_l4_sport` INT(5),
					`_orig_l4_dport` INT(5),
					`_orig_raw_pktlen` BIGINT,
					`_orig_raw_pktcount` BIGINT,
					`_reply_ip_daddr` INT UNSIGNED,
					`_reply_l4_dport` INT(5),
					`_reply_raw_pktlen` BIGINT,
					`_reply_raw_pktcount` BIGINT,
					`_icmp_code` TINYINT(3),
					`_icmp_type` TINYINT(3),
					`_flow_start_sec` INT(10),
					`_flow_end_sec` INT(10)) RETURNS bigint(20) unsigned
    READS SQL DATA
BEGIN
					DECLARE _ip_address VARCHAR (255);
					DECLARE _member_id, _is_local, _upload, _download, _local_upload, _local_download INT;

					SET _ip_address = ip2str(_orig_ip_saddr);

					SET _upload = _orig_raw_pktlen/1024;
					SET _download = _reply_raw_pktlen/1024;
					
					SELECT IF(COUNT(*) > 0, 1, 0) INTO _is_local
					FROM local_subnets ls
					WHERE (_orig_ip_daddr >> 24 & 255 | _orig_ip_daddr >> 8 & 65280 | _orig_ip_daddr << 8 & 16711680 | _orig_ip_daddr << 24 & 4278190080) & INET_ATON(netmask) = INET_ATON(network_address);

					SET _local_upload = _is_local * _upload;
					SET _local_download = _is_local * _download;

					SELECT IFNULL(u.member_id, ip.member_id) INTO _member_id
					FROM ip_addresses ip
					LEFT JOIN ifaces i ON ip.iface_id = i.id
					LEFT JOIN devices d ON i.device_id = d.id
					LEFT JOIN users u ON d.user_id = u.id
					WHERE INET_ATON(ip.ip_address) = INET_ATON(_ip_address);

					INSERT INTO ip_addresses_traffics (ip_address, download, upload, local_download, local_upload, member_id)
					VALUES(_ip_address, _download, _upload, _local_download, _local_upload, _member_id)
					ON DUPLICATE KEY
					UPDATE download = download + _download, upload = upload + _upload, local_download = local_download + _local_download, local_upload = local_upload + _local_upload;
					
					INSERT INTO members_traffics_daily (member_id, download, upload, local_download, local_upload, date)
					VALUES(_member_id, _download, _upload, _local_download, _local_upload, CURDATE())
					ON DUPLICATE KEY
					UPDATE download = download + _download, upload = upload + _upload, local_download = local_download + _local_download, local_upload = local_upload + _local_upload;
					
					INSERT INTO members_traffics_monthly (member_id, download, upload, local_download, local_upload, date)
					VALUES(_member_id, _download, _upload, _local_download, _local_upload, DATE_FORMAT(CURDATE(), '%Y-%m-00'))
					ON DUPLICATE KEY
					UPDATE download = download + _download, upload = upload + _upload, local_download = local_download + _local_download, local_upload = local_upload + _local_upload;
					
					INSERT INTO members_traffics_yearly (member_id, download, upload, local_download, local_upload, date)
					VALUES(_member_id, _download, _upload, _local_download, _local_upload, DATE_FORMAT(CURDATE(), '%Y-00-00'))
					ON DUPLICATE KEY
					UPDATE download = download + _download, upload = upload + _upload, local_download = local_download + _local_download, local_upload = local_upload + _local_upload;
					
					REPLACE `config` (`name`, `value`) VALUES ('logging_state', NOW());
					
					RETURN _member_id;
				END
;;
DELIMITER ;
/*!50003 SET sql_mode              = @saved_sql_mode */ ;
/*!50003 SET character_set_client  = @saved_cs_client */ ;
/*!50003 SET character_set_results = @saved_cs_results */ ;
/*!50003 SET collation_connection  = @saved_col_connection */ ;
/*!40103 SET TIME_ZONE=@OLD_TIME_ZONE */;

/*!40101 SET SQL_MODE=@OLD_SQL_MODE */;
/*!40014 SET FOREIGN_KEY_CHECKS=@OLD_FOREIGN_KEY_CHECKS */;
/*!40014 SET UNIQUE_CHECKS=@OLD_UNIQUE_CHECKS */;
/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
/*M!100616 SET NOTE_VERBOSITY=@OLD_NOTE_VERBOSITY */;

-- Dump completed
