-- migration to support school admin and new features
CREATE TABLE IF NOT EXISTS `schools` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `code` varchar(50) DEFAULT NULL,
  `system_type` enum('anglophone','francophone','bilingual','other') NOT NULL,
  `school_type` varchar(50) DEFAULT 'secondary',
  `region` varchar(100) DEFAULT NULL,
  `logo_path` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- Update users table to include school_id and theme settings
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL;
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `theme_preference` varchar(20) DEFAULT 'light';
ALTER TABLE `users` ADD COLUMN IF NOT EXISTS `status` enum('active','pending','rejected') DEFAULT 'active';

-- Add foreign key for school_id
ALTER TABLE `users` ADD CONSTRAINT `fk_user_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE SET NULL;

-- Update students table if needed (it already has photo_path and registration_number)
-- Add school_id to students for easier filtering
ALTER TABLE `students` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL;
ALTER TABLE `students` ADD CONSTRAINT `fk_student_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;

-- Ensure school_years is linked to school
ALTER TABLE `school_years` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL;
ALTER TABLE `school_years` ADD CONSTRAINT `fk_year_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;

-- Ensure classes are linked to school
ALTER TABLE `classes` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL;
ALTER TABLE `classes` ADD CONSTRAINT `fk_class_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;

-- Ensure subjects are linked to school
ALTER TABLE `subjects` ADD COLUMN IF NOT EXISTS `school_id` int(11) DEFAULT NULL;
ALTER TABLE `subjects` ADD CONSTRAINT `fk_subject_school` FOREIGN KEY (`school_id`) REFERENCES `schools` (`id`) ON DELETE CASCADE;
