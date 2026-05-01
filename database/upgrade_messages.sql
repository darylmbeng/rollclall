-- ============================================================
-- RollCall: Messages Table Upgrade
-- Run this in phpMyAdmin or via MySQL CLI
-- Safe to run multiple times (IF NOT EXISTS / IF EXISTS guards)
-- ============================================================

-- 1. Add is_read flag (0 = unread, 1 = read)
ALTER TABLE `messages`
  ADD COLUMN IF NOT EXISTS `is_read` TINYINT(1) NOT NULL DEFAULT 0;

-- 2. Add message type (text | image | file | audio)
ALTER TABLE `messages`
  ADD COLUMN IF NOT EXISTS `msg_type` ENUM('text','image','file','audio') NOT NULL DEFAULT 'text';

-- 3. Add file path for media messages
ALTER TABLE `messages`
  ADD COLUMN IF NOT EXISTS `file_path` VARCHAR(500) DEFAULT NULL;

-- 4. Performance index for unread count queries
-- (Check before adding to avoid duplicate index errors)
DROP PROCEDURE IF EXISTS `add_msg_index`;
DELIMITER $$
CREATE PROCEDURE `add_msg_index`()
BEGIN
  IF NOT EXISTS (
    SELECT 1 FROM information_schema.STATISTICS
    WHERE table_schema = DATABASE()
    AND table_name = 'messages'
    AND index_name = 'idx_msg_receiver_read'
  ) THEN
    CREATE INDEX `idx_msg_receiver_read` ON `messages` (`receiver_id`, `is_read`);
  END IF;
END$$
DELIMITER ;
CALL `add_msg_index`();
DROP PROCEDURE IF EXISTS `add_msg_index`;

-- ============================================================
-- Verification query — run to confirm columns were added:
-- SELECT COLUMN_NAME, COLUMN_TYPE, COLUMN_DEFAULT
-- FROM information_schema.COLUMNS
-- WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'messages';
-- ============================================================
