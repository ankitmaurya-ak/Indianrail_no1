
-- RailMadad / Customer Support Grievance System Table
CREATE TABLE IF NOT EXISTS `support_tickets` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `ticket_ref` VARCHAR(20) NOT NULL UNIQUE,
  `user_id` INT DEFAULT NULL,
  `pnr_number` VARCHAR(10) DEFAULT NULL,
  `category` ENUM('MEDICAL_EMERGENCY', 'TICKET_REFUND', 'COACH_CLEANLINESS', 'TRAIN_DELAY', 'FOOD_CATERING', 'SECURITY', 'OTHER') NOT NULL,
  `passenger_name` VARCHAR(100) NOT NULL,
  `passenger_phone` VARCHAR(15) NOT NULL,
  `subject` VARCHAR(255) NOT NULL,
  `description` TEXT NOT NULL,
  `status` ENUM('OPEN', 'IN_PROGRESS', 'RESOLVED', 'CLOSED') DEFAULT 'OPEN',
  `admin_reply` TEXT DEFAULT NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Sample Support Tickets
INSERT INTO `support_tickets` (`ticket_ref`, `user_id`, `pnr_number`, `category`, `passenger_name`, `passenger_phone`, `subject`, `description`, `status`, `admin_reply`) VALUES
('RM-89210', 1, '2458910482', 'COACH_CLEANLINESS', 'Ankit Sharma', '9876543210', 'Coach B1 Cleanliness Request', 'Requesting coach floor cleaning and fresh bedroll in coach B1 berth 24.', 'RESOLVED', 'Onboard Housekeeping Staff (OBHS) attended at CNB station and resolved.'),
('RM-93041', 1, '2117849201', 'TICKET_REFUND', 'Rahul Verma', '9871122334', 'Refund Status for Cancelled Ticket', 'Cancelled ticket on 26th Nov, inquiry regarding UPI instant refund credit.', 'IN_PROGRESS', 'Your refund of ₹780 has been processed via UPI Gateway, reference TXN987213.');
