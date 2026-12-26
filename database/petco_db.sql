-- Petco Web Project Database Schema
-- Database: petco_db

CREATE DATABASE IF NOT EXISTS `petco_db`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `petco_db`;

-- --------------------------------------------------------
-- Table: roles
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `roles` (
  `role_id` INT NOT NULL AUTO_INCREMENT,
  `role_name` VARCHAR(50) NOT NULL,
  PRIMARY KEY (`role_id`),
  UNIQUE KEY `uq_roles_name` (`role_name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `roles` (`role_id`, `role_name`) VALUES
  (1, 'Admin'),
  (2, 'Owner'),
  (3, 'Staff');

-- --------------------------------------------------------
-- Table: users
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `users` (
  `user_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `phone` VARCHAR(30) DEFAULT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `password` VARCHAR(255) NOT NULL,
  `role_id` INT NOT NULL DEFAULT 2,
  `profile_image` VARCHAR(255) DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `uq_users_email` (`email`),
  KEY `idx_users_role_id` (`role_id`),
  CONSTRAINT `fk_users_role` FOREIGN KEY (`role_id`) REFERENCES `roles` (`role_id`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: pets
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pets` (
  `pet_id` INT NOT NULL AUTO_INCREMENT,
  `user_id` INT NOT NULL,
  `pet_name` VARCHAR(100) NOT NULL,
  `pet_image` VARCHAR(255) DEFAULT NULL,
  `species` VARCHAR(100) NOT NULL,
  `breed` VARCHAR(100) DEFAULT NULL,
  `age` INT DEFAULT NULL,
  `gender` VARCHAR(20) DEFAULT 'Unknown',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pet_id`),
  KEY `idx_pets_user_id` (`user_id`),
  CONSTRAINT `fk_pets_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: services
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `services` (
  `service_id` INT NOT NULL AUTO_INCREMENT,
  `service_name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `duration_minutes` INT NOT NULL DEFAULT 30,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`service_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: products
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `products` (
  `product_id` INT NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
  `stock` INT NOT NULL DEFAULT 0,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: appointments
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `appointments` (
  `appointment_id` INT NOT NULL AUTO_INCREMENT,
  `pet_id` INT NOT NULL,
  `service_id` INT NOT NULL,
  `owner_id` INT NOT NULL,
  `staff_id` INT DEFAULT NULL,
  `appointment_date` DATE NOT NULL,
  `appointment_time` TIME NOT NULL,
  `status` ENUM('Pending','Approved','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `notes` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`appointment_id`),
  KEY `idx_appt_pet_id` (`pet_id`),
  KEY `idx_appt_service_id` (`service_id`),
  KEY `idx_appt_owner_id` (`owner_id`),
  KEY `idx_appt_staff_id` (`staff_id`),
  CONSTRAINT `fk_appt_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`pet_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_appt_staff` FOREIGN KEY (`staff_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Table: reviews
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reviews` (
  `review_id` INT NOT NULL AUTO_INCREMENT,
  `appointment_id` INT NOT NULL,
  `owner_id` INT NOT NULL,
  `pet_id` INT NOT NULL,
  `service_id` INT NOT NULL,
  `rating` TINYINT NOT NULL,
  `comment` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`review_id`),
  UNIQUE KEY `uq_reviews_appointment` (`appointment_id`),
  KEY `idx_reviews_owner_id` (`owner_id`),
  KEY `idx_reviews_pet_id` (`pet_id`),
  KEY `idx_reviews_service_id` (`service_id`),
  CONSTRAINT `fk_reviews_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`appointment_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_owner` FOREIGN KEY (`owner_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_pet` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`pet_id`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `fk_reviews_service` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Sample Seed Data (linked to existing photos in public/uploads/)
-- Default password for all sample accounts: password
-- --------------------------------------------------------
INSERT INTO `users` (`user_id`, `name`, `email`, `phone`, `address`, `password`, `role_id`, `profile_image`) VALUES
  (1, 'Admin User', 'admin@petco.local', '01000000001', 'Petco HQ', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 1, 'uploads/users/user_1_21c1ef2888e7.png'),
  (2, 'Demo Owner', 'owner@petco.local', '01000000002', 'Cairo', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'uploads/owners/owner_2_6854e8246639.jpg'),
  (3, 'Dr. Sarah Staff', 'staff@petco.local', '01000000003', 'Petco Clinic', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 3, 'uploads/users/user_3_9a8d6e692abb.png'),
  (4, 'Second Owner', 'owner2@petco.local', '01000000004', 'Giza', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 2, 'uploads/owners/owner_4_908ba77b69ae.jpg')
ON DUPLICATE KEY UPDATE
  `profile_image` = VALUES(`profile_image`);

INSERT IGNORE INTO `services` (`service_id`, `service_name`, `description`, `price`, `duration_minutes`, `is_active`) VALUES
  (1, 'Full Grooming', 'Bath, brush, nail trim, and ear cleaning for your pet.', 350.00, 60, 1),
  (2, 'General Vet Checkup', 'Comprehensive physical examination with a licensed veterinarian.', 250.00, 30, 1),
  (3, 'Vaccination', 'Routine core vaccinations and immunization record update.', 300.00, 20, 1);

INSERT IGNORE INTO `products` (`product_id`, `name`, `description`, `price`, `stock`, `is_active`) VALUES
  (1, 'Premium Dry Pet Food (5kg)', 'Balanced daily nutrition with natural ingredients.', 650.00, 25, 1),
  (2, 'Gentle Oat Pet Shampoo', 'Soothing hypoallergenic shampoo for sensitive coats.', 180.00, 40, 1),
  (3, 'Comfort Pet Bed', 'Soft, washable cushioned bed for cats and dogs.', 520.00, 15, 1);

INSERT IGNORE INTO `pets` (`pet_id`, `user_id`, `pet_name`, `pet_image`, `species`, `breed`, `age`, `gender`, `notes`) VALUES
  (1, 2, 'Max', 'uploads/pets/pet_1765561989.jpg', 'Dog', 'Golden Retriever', 3, 'Male', 'Friendly and energetic.'),
  (2, 2, 'Luna', 'uploads/pets/pet_1765564035.jpg', 'Cat', 'Persian', 2, 'Female', 'Prefers gentle brushing.'),
  (3, 2, 'Rocky', 'uploads/pets/pet_1765564124.jpg', 'Dog', 'Husky', 4, 'Male', 'Up to date on vaccines.'),
  (4, 2, 'Milo', 'uploads/pets/pet_1765571677.jpg', 'Cat', 'British Shorthair', 1, 'Male', 'Indoor cat.'),
  (5, 2, 'Bella', 'uploads/pets/pet_1765615553.jpg', 'Dog', 'Poodle', 2, 'Female', 'Needs regular grooming.'),
  (6, 4, 'Coco', 'uploads/pets/pet_1765625440.jpg', 'Cat', 'Siamese', 3, 'Female', 'Very playful.'),
  (7, 4, 'Buddy', 'uploads/pets/pet_1765631730.jpg', 'Dog', 'Beagle', 5, 'Male', 'Loves treats.'),
  (8, 4, 'Simba', 'uploads/pets/pet_1765632000.jpg', 'Cat', 'Tabby', 2, 'Male', 'Calm during checkups.'),
  (9, 4, 'Daisy', 'uploads/pets/pet_1765632016.jpg', 'Dog', 'Pomeranian', 1, 'Female', 'First grooming visit.');

INSERT IGNORE INTO `appointments` (`appointment_id`, `pet_id`, `service_id`, `owner_id`, `staff_id`, `appointment_date`, `appointment_time`, `status`, `notes`) VALUES
  (1, 1, 1, 2, 3, CURDATE() - INTERVAL 3 DAY, '11:00:00', 'Completed', 'Grooming completed smoothly.'),
  (2, 2, 2, 2, 3, CURDATE() + INTERVAL 1 DAY, '14:30:00', 'Approved', 'Routine annual checkup.'),
  (3, 6, 3, 4, 3, CURDATE() - INTERVAL 1 DAY, '16:00:00', 'Completed', 'Annual vaccination done.'),
  (4, 3, 1, 2, NULL, CURDATE() + INTERVAL 2 DAY, '10:00:00', 'Pending', 'Requested morning slot.');

INSERT IGNORE INTO `reviews` (`review_id`, `appointment_id`, `owner_id`, `pet_id`, `service_id`, `rating`, `comment`) VALUES
  (1, 1, 2, 1, 1, 5, 'Amazing grooming session! Max looks and smells great.'),
  (2, 3, 4, 6, 3, 5, 'Quick, gentle, and very professional staff.');
