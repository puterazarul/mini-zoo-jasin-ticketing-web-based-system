-- Run once in phpMyAdmin AFTER migration.sql.
-- The payment table only stores a date, but the Recent sales slide shows the time of each sale.
ALTER TABLE payment ADD COLUMN PAY_TIME TIME NULL AFTER PAY_DATE;
