-- Update for RollCall 2FA and Logos
ALTER TABLE `schools` ADD COLUMN IF NOT EXISTS `logo_path` varchar(255) DEFAULT NULL;

-- Update users for 2FA
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `two_factor_code` varchar(6) DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `two_factor_expires_at` timestamp NULL DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `is_verified` tinyint(1) DEFAULT 0;
