-- NFC Loyalty Card System Migration

-- 1. Add NFC columns to patient table
ALTER TABLE `patient`
  ADD COLUMN `nfc_card_id` VARCHAR(64) NULL DEFAULT NULL COMMENT 'NFC/RFID card UID assigned to this patient',
  ADD COLUMN `nfc_assigned_at` TIMESTAMP NULL DEFAULT NULL,
  ADD COLUMN `nfc_assigned_by` VARCHAR(50) NULL DEFAULT NULL;

-- 2. Loyalty Cards table
CREATE TABLE `loyalty_cards` (
  `id`           INT AUTO_INCREMENT PRIMARY KEY,
  `card_uid`     VARCHAR(64) NOT NULL UNIQUE COMMENT 'NFC card UID (hex string)',
  `patient_name` VARCHAR(255) NULL,
  `patient_dob`  DATE NULL,
  `status`       ENUM('active','inactive','lost') DEFAULT 'active',
  `issued_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `issued_by`    VARCHAR(50) NULL,
  `updated_at`   TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

-- 3. Loyalty Points table
CREATE TABLE `loyalty_points` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `card_uid`    VARCHAR(64) NOT NULL,
  `patient_name` VARCHAR(255) NULL,
  `points`      INT DEFAULT 0 COMMENT 'Total accumulated points',
  `tier`        ENUM('bronze','silver','gold','platinum') DEFAULT 'bronze',
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`card_uid`) REFERENCES `loyalty_cards`(`card_uid`) ON DELETE CASCADE
);

-- 4. Loyalty Scans table
CREATE TABLE `loyalty_scans` (
  `id`          INT AUTO_INCREMENT PRIMARY KEY,
  `card_uid`    VARCHAR(64) NOT NULL,
  `patient_name` VARCHAR(255) NULL,
  `points_earned` INT DEFAULT 10 COMMENT 'Points earned per visit scan',
  `scanned_by`  VARCHAR(50) NULL,
  `scan_note`   VARCHAR(255) NULL,
  `created_at`  TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);

-- 5. Loyalty Promotions table
CREATE TABLE `loyalty_promotions` (
  `id`            INT AUTO_INCREMENT PRIMARY KEY,
  `title`         VARCHAR(255) NOT NULL,
  `description`   TEXT NULL,
  `discount_pct`  DECIMAL(5,2) DEFAULT 0 COMMENT 'Percentage discount e.g. 10.00 = 10%',
  `points_required` INT DEFAULT 0 COMMENT 'Points required to redeem',
  `valid_from`    DATE NULL,
  `valid_until`   DATE NULL,
  `status`        ENUM('active','inactive') DEFAULT 'active',
  `created_at`    TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
