-- Run once in phpMyAdmin on the database your code uses (Jasin_Mini_Zoo_Database).
-- These changes make the existing pages match the GUI slides and fix the security problems. Nothing here changes how a page looks.

-- 1. Staff passwords: password_hash() needs more room than varchar(10)
ALTER TABLE staff MODIFY STF_PASS VARCHAR(255) NOT NULL;

-- 2. Customer IC picture (the "Check IC picture" button on the customer page)
ALTER TABLE customer ADD COLUMN CUS_IC_PIC VARCHAR(300) NULL AFTER CUS_PROFILE_PIC;

-- 3. Promotions: description line + optional dates (the "New user voucher" has no start/end date) + unique codes
ALTER TABLE promotion
  ADD COLUMN PRM_DESC VARCHAR(200) NOT NULL DEFAULT '' AFTER PRM_NAME,
  MODIFY PRM_START_DATE DATE NULL,
  MODIFY PRM_END_DATE DATE NULL,
  ADD UNIQUE KEY PRM_CODE_UNIQUE (PRM_CODE);

-- 4. Ticket types shown on the Ticket & Promo page (Malaysian RM20, Non-Malaysian RM40)
CREATE TABLE IF NOT EXISTS ticket_type (
  TYP_ID INT(20) NOT NULL AUTO_INCREMENT,
  TYP_NAME VARCHAR(50) NOT NULL,
  TYP_DESC VARCHAR(100) NOT NULL DEFAULT '',
  TYP_PRICE DECIMAL(8,2) NOT NULL,
  PRIMARY KEY (TYP_ID),
  UNIQUE KEY TYP_NAME_UNIQUE (TYP_NAME)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
INSERT INTO ticket_type (TYP_NAME, TYP_DESC, TYP_PRICE) VALUES
('Malaysian', 'Ticket for locals', 20.00),
('Non-Malaysian', 'Ticket for foreigners', 40.00);

-- 5. Entry time (so the visitor report can later show peak hours). The dashboard and reports already work with a datetime column.
ALTER TABLE entry_log MODIFY ENT_DATETIME DATETIME NOT NULL;
