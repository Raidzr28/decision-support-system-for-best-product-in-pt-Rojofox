-- ============================================================
-- PT Rojofox SMART DSS — MySQL Migration
-- Jalankan file ini sekali untuk membuat database & data awal
-- ============================================================

CREATE DATABASE IF NOT EXISTS rojofox CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE rojofox;

-- ------------------------------------------------------------
-- Tabel: users (menggantikan array hardcoded di auth.php)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    id       INT AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50)  NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,   -- simpan hash password_hash()
    nama     VARCHAR(100) NOT NULL,
    role     VARCHAR(50)  NOT NULL,
    created_at DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- Seed akun ada di database_users.sql (tidak ikut repo, lihat .gitignore).
-- Buat akun sendiri:  INSERT INTO users (username,password,nama,role)
--   VALUES ('admin', '<hasil password_hash()>', 'Administrator', 'Admin');

-- ------------------------------------------------------------
-- Tabel: products (menggantikan array hardcoded di data.php)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS products (
    id           INT AUTO_INCREMENT PRIMARY KEY,
    no           INT          NOT NULL,
    kode         VARCHAR(10)  NOT NULL UNIQUE,
    nama         VARCHAR(150) NOT NULL,
    harga        INT          NOT NULL,
    modal        INT          NOT NULL,
    margin       INT          NOT NULL,
    terjual      INT          NOT NULL DEFAULT 0,
    total_margin BIGINT       NOT NULL DEFAULT 0,
    stok         INT          NOT NULL DEFAULT 0,
    perputaran   INT          NOT NULL DEFAULT 0,
    skala        INT          NOT NULL DEFAULT 1,
    retur        INT          NOT NULL DEFAULT 0,
    updated_at   DATETIME     DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO products (no,kode,nama,harga,modal,margin,terjual,total_margin,stok,perputaran,skala,retur) VALUES
(1,'AD01','Kepala Charger 65W FastCharging White FC65',250000,200000,50000,50,2500000,50,60,3,2),
(2,'AD02','Kepala Charger 65W FastCharging Black',85000,70000,15000,91,1365000,9,6,5,1),
(3,'AD03','Kepala Charger 65W FastCharging Grey',85000,70000,15000,80,1200000,20,15,4,1),
(4,'AD04','Kepala Charger 35W FastCharging White RC35',80000,65000,15000,94,1410000,6,4,5,1),
(5,'AD05','Kepala Charger 35W FastCharging Black RC35',80000,65000,15000,15,225000,85,340,1,1),
(6,'AD06','Kepala Charger 35W FastCharging Grey RC35',80000,65000,15000,67,1005000,33,29,4,1),
(7,'DC01','Kabel USB C-to-C Green FastCharging',75000,60000,15000,25,375000,75,180,1,1),
(8,'DC02','Kabel USB C-to-C Grey FastCharging',75000,60000,15000,10,150000,90,540,1,7),
(9,'DC03','Kabel USB C-to-C Black FastCharging',75000,60000,15000,40,600000,60,90,2,4),
(10,'DC04','Kabel USB C-to-C White FastCharging',75000,60000,15000,70,1050000,30,26,4,3),
(11,'DC05','Kabel USB A-to-C Green FastCharging',70000,55000,15000,90,1350000,10,7,5,6),
(12,'DC06','Kabel USB A-to-C Grey FastCharging',70000,55000,15000,93,1395000,7,5,5,20),
(13,'DC07','Kabel USB A-to-C Black FastCharging',70000,55000,15000,87,1305000,13,9,5,16),
(14,'DC08','Kabel USB A-to-C White FastCharging',70000,55000,15000,57,855000,43,45,3,2),
(15,'DC09','Kabel USB C-to-C Green',35000,20000,15000,53,795000,47,53,3,5),
(16,'DC10','Kabel USB C-to-C White',35000,20000,15000,80,1200000,20,15,4,3),
(17,'DC11','Kabel USB C-to-C Black',35000,20000,15000,50,750000,50,9,5,1),
(18,'DC12','Kabel USB C-to-C Grey',35000,20000,15000,87,1305000,13,9,5,1),
(19,'DC13','Kabel USB C-to-C Magnetic Grey FastCharging',85000,70000,15000,80,1200000,20,15,4,1),
(20,'DC14','Kabel USB C-to-C Magnetic Black FastCharging',85000,70000,15000,73,1095000,27,22,4,1),
(21,'DC15','Kabel USB C-to-C Magnetic White FastCharging',85000,70000,15000,20,300000,80,240,1,1),
(22,'DC16','Kabel USB C-to-Lightning Black FastCharging',80000,65000,15000,89,1335000,11,7,5,1),
(23,'DC17','Kabel USB C-to-Lightning White FastCharging',80000,65000,15000,92,1380000,8,5,5,1),
(24,'DC18','Kabel USB C-to-Lightning Grey FastCharging',80000,65000,15000,10,150000,90,540,1,0),
(25,'DC19','Kabel USB C-to-Lightning Pink FastCharging',80000,65000,15000,24,360000,76,190,1,5),
(26,'DC20','Kabel USB C-to-Lightning Purple FastCharging',80000,65000,15000,51,765000,49,58,2,4),
(27,'DC21','Kabel USB C-to-Lightning Navy FastCharging',80000,65000,15000,36,540000,64,107,1,2),
(28,'DC22','Kabel USB C-to-Lightning Black FastCharging 2M',90000,70000,20000,93,1860000,7,4,5,3),
(29,'DC23','Kabel USB C-to-C Black FastCharging 2M',90000,70000,20000,85,1700000,15,10,5,1),
(30,'PB01','Powerbank NewTech Black 10000mAh',350000,280000,70000,75,5250000,25,20,4,1),
(31,'PB02','Powerbank NewTech Pink 10000mAh',350000,280000,70000,80,5600000,20,15,4,1),
(32,'PB03','Powerbank NewTech White 10000mAh',350000,280000,70000,76,5320000,24,19,4,1),
(33,'PB04','Powerbank NewTech White 10000mAh',350000,280000,70000,32,2240000,68,127,1,1),
(34,'PB05','Powerbank White Batik 10000mAh',300000,250000,50000,42,2100000,58,83,2,2),
(35,'PB06','Powerbank Black Batik 10000mAh',300000,250000,50000,31,1550000,69,133,1,5),
(36,'PB07','Powerbank Pink Batik 10000mAh',300000,250000,50000,24,1200000,76,190,1,4),
(37,'PB08','Powerbank Green Batik 10000mAh',300000,250000,50000,17,850000,83,292,1,1),
(38,'PB09','Powerbank Special Monas 10000mAh',330000,250000,80000,51,4080000,49,57,3,1),
(39,'PB10','Powerbank Polos Black 10000mAh',280000,230000,50000,63,3150000,37,35,3,1),
(40,'PB11','Powerbank Polos White 10000mAh',280000,230000,50000,19,950000,81,256,1,1),
(41,'PB12','Powerbank Polos Green 10000mAh',280000,230000,50000,68,3400000,32,28,4,1),
(42,'PB13','Powerbank Polos Pink 10000mAh',280000,230000,50000,54,2700000,46,51,3,1),
(43,'PB14','Powerbank Polos Blue 10000mAh',280000,230000,50000,56,2800000,44,47,3,0),
(44,'PB15','Powerbank Magsafe Black 5000mAh',250000,200000,50000,35,1750000,65,111,1,0),
(45,'PB16','Powerbank Magsafe White 5000mAh',250000,200000,50000,13,650000,87,401,1,0),
(46,'PB17','Powerbank Magsafe Green 5000mAh',250000,200000,50000,25,1250000,75,180,1,0),
(47,'PB18','Powerbank Magsafe Pink 5000mAh',250000,200000,50000,80,4000000,20,15,4,0),
(48,'PB19','Powerbank Magsafe Blue 5000mAh',250000,200000,50000,51,2550000,49,58,3,0),
(49,'PB20','Powerbank Magsafe Orange 5000mAh',250000,200000,50000,37,1850000,63,102,1,1),
(50,'PH01','PhoneHolder ManualMagnetic 160',70000,55000,15000,75,1125000,25,20,4,0),
(51,'PH02','PhoneHolder ManualMagnetic 360 Black',85000,70000,15000,30,450000,70,140,1,0),
(52,'PH03','PhoneHolder ManualMagnetic 360 White',85000,70000,15000,52,780000,48,55,3,0),
(53,'PH04','PhoneHolder ManualMagnetic 360 Grey',85000,70000,15000,29,435000,71,147,1,0),
(54,'PH05','PhoneHolder ManualMagnetic 360 Pink',85000,70000,15000,19,285000,81,256,1,0),
(55,'PH06','PhoneHolder VacumNew 360 Pink',150000,100000,50000,40,2000000,60,90,2,2),
(56,'PH07','PhoneHolder VacumNew 360 Ungu',150000,100000,50000,32,1600000,68,127,1,1),
(57,'PH08','PhoneHolder VacumNew 360 Blue',150000,100000,50000,25,1250000,75,180,1,0),
(58,'PH09','PhoneHolder VacumNew 360 White',150000,100000,50000,97,4850000,3,2,5,9),
(59,'PH10','PhoneHolder ElectricMag 360 SP',300000,230000,70000,80,5600000,20,15,4,6),
(60,'PH11','PhoneHolder ManualMagneticRing',55000,40000,15000,84,1260000,16,11,4,2),
(61,'PH12','PhoneHolder 2SidedMagnetic Black',90000,75000,15000,40,600000,60,90,3,3),
(62,'PH13','PhoneHolder 2SidedMagnetic White',90000,75000,15000,23,345000,77,201,1,0),
(63,'PH14','PhoneHolder 2SidedMagnetic Orange',90000,75000,15000,29,435000,71,148,1,0),
(64,'PH15','PhoneHolder SpecialMag 360 Black',120000,90000,30000,45,1350000,55,73,2,0),
(65,'PH16','PhoneHolder SpecialMag 360 Grey',120000,90000,30000,28,840000,72,154,1,0),
(66,'PH17','PhoneHolder Motor',40000,25000,15000,31,465000,69,133,1,0),
(67,'PH18','PhoneHolder 2in1 Car C01',75000,60000,15000,27,405000,73,162,1,0),
(68,'PH19','PhoneHolder 2in1 Car C02',75000,60000,15000,16,240000,84,315,1,0),
(69,'PH20','PhoneHolder 2in1 Car C03',75000,60000,15000,17,255000,83,293,1,0),
(70,'PH21','PhoneHolder 2in1 Car C04',75000,60000,15000,54,810000,46,51,3,1),
(71,'PH22','PhoneHolder OctopusMagnetic',40000,25000,15000,70,1050000,30,26,4,1),
(72,'PH23','PhoneHolder Desk',85000,70000,15000,50,750000,50,60,3,0),
(73,'PJ01','ProjectorAndroidMini Black',2200000,1500000,700000,30,21000000,70,140,1,0),
(74,'PJ02','ProjectorAndroidMini White',2200000,1500000,700000,24,16800000,76,190,1,0),
(75,'PJ03','ProjectorAndroidMini SmartUltra White',3000000,2200000,800000,32,25600000,68,127,1,0),
(76,'PJ04','ProjectorAndroidMini SmartUltra Black',3000000,2200000,800000,26,20800000,74,171,1,0),
(77,'PW01','Pen Wireless iPad White',150000,100000,50000,32,1600000,68,127,1,0),
(78,'PW02','Pen Wireless iPad Black',150000,100000,50000,19,950000,81,256,1,0),
(79,'SC01','SoftCase Apple Watch Clear',15000,7500,7500,60,450000,40,40,3,0),
(80,'SC02','SoftCase Apple Watch Black',15000,7500,7500,14,105000,86,368,1,0),
(81,'SC03','SoftCase Apple Watch White',15000,7500,7500,54,405000,46,51,3,0),
(82,'SC04','SoftCase Apple Watch Rosegold',15000,7500,7500,23,172500,77,201,1,0),
(83,'SS01','Silicone StrapSmartWatch Apple Silver',50000,30000,20000,29,580000,71,147,1,0),
(84,'SS02','Silicone StrapSmartWatch Apple Black',50000,30000,20000,62,1240000,38,37,3,0),
(85,'SS03','Silicone StrapSmartWatch Apple Pink',50000,30000,20000,58,1160000,42,43,3,0),
(86,'SS04','Silicone StrapSmartWatch Apple Purple',50000,30000,20000,36,720000,64,107,1,0),
(87,'SS05','Silicone StrapSmartWatch Apple Navy',50000,30000,20000,67,1340000,33,30,4,0),
(88,'SS06','StrapSmartWatch Pearl Silver',75000,45000,30000,50,1500000,50,60,3,0),
(89,'SS07','StrapSmartWatch Pearl Gold',75000,45000,30000,41,1230000,59,86,2,0),
(90,'SS08','StrapSmartWatch Pearl Rosegold',75000,45000,30000,36,1080000,64,107,1,0),
(91,'SS09','StrapSmartWatch Stone Silver',75000,45000,30000,27,810000,73,162,1,0),
(92,'SS10','StrapSmartWatch Stone Gold',75000,45000,30000,42,1260000,58,83,2,0),
(93,'SS11','StrapSmartWatch Stone Colorfull',75000,45000,30000,37,1110000,63,102,1,0),
(94,'SS12','StrapSmartWatch Stone Black',75000,45000,30000,51,1530000,49,58,3,0),
(95,'SS13','StrapSmartWatch Butterfly White',75000,45000,30000,46,1380000,54,70,2,0),
(96,'SS14','StrapSmartWatch Butterfly Pink',75000,45000,30000,63,1890000,37,35,3,0),
(97,'SS15','StrapSmartWatch Butterfly Colorfull',75000,45000,30000,24,720000,76,190,1,0),
(98,'SS16','StrapSmartWatch Butterfly Black',75000,45000,30000,32,960000,68,127,1,0),
(99,'SS17','StrapSmartWatch Pandora Var1',75000,45000,30000,53,1590000,47,53,3,0),
(100,'SS18','StrapSmartWatch Pandora Var2',75000,45000,30000,55,1650000,45,116,1,0);

-- ------------------------------------------------------------
-- Tabel: history (menggantikan data/history.json)
-- ------------------------------------------------------------
CREATE TABLE IF NOT EXISTS history (
    id         VARCHAR(32)  PRIMARY KEY,
    tanggal    DATETIME     NOT NULL,
    user_nama  VARCHAR(100) NOT NULL,
    bobot      JSON         NOT NULL,   -- {"K01":35,"K02":30,...}
    top5       JSON         NOT NULL,   -- array 5 produk teratas
    created_at DATETIME     DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
