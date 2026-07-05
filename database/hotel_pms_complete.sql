
SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";
CREATE TABLE `audit_log` (
  `log_id` int(11) NOT NULL,
  `actor_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `entity_type` varchar(100) NOT NULL,
  `entity_id` int(11) NOT NULL,
  `old_value` text DEFAULT NULL,
  `new_value` text DEFAULT NULL,
  `ip_address` varchar(45) NOT NULL,
  `logged_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

INSERT INTO `audit_log` (`log_id`, `actor_id`, `action`, `entity_type`, `entity_id`, `old_value`, `new_value`, `ip_address`, `logged_at`) VALUES
(1, 1, 'DELETE_USER', 'users', 6, '{\"username\":\"Khaled\",\"role\":\"Housekeeper\"}', NULL, '::1', '2026-05-05 01:13:45'),
(2, 1, 'DELETE_USER', 'users', 5, '{\"username\":\"ZOZ\",\"role\":\"FrontDesk\"}', NULL, '::1', '2026-05-05 01:13:48'),
(3, 1, 'CREATE_USER', 'users', 0, NULL, '{\"username\":\"Jalal\",\"role\":\"FrontDesk\"}', '::1', '2026-05-05 01:14:08'),
(4, 1, 'UPDATE_USER', 'users', 7, '{\"role\":\"FrontDesk\",\"is_active\":\"1\"}', '{\"role\":\"Housekeeper\",\"is_active\":\"1\"}', '::1', '2026-05-05 01:15:29'),
(5, 1, 'CREATE_USER', 'users', 0, NULL, '{\"username\":\"Jalals\",\"role\":\"FrontDesk\"}', '::1', '2026-05-05 13:35:30'),
(6, 1, 'DELETE_USER', 'users', 13, '{\"username\":\"Jalals\",\"role\":\"FrontDesk\"}', NULL, '::1', '2026-05-05 13:35:42'),
(7, 1, 'DELETE_USER', 'users', 7, '{\"username\":\"Jalal\",\"role\":\"Housekeeper\"}', NULL, '::1', '2026-05-05 13:35:43'),
(8, 1, 'CREATE_ROOM', 'room', 0, NULL, '{\"room_number\":\"11\",\"floor_number\":\"2\",\"room_type\":\"Single\",\"capacity\":\"2\",\"base_rate\":\"123\",\"status\":\"Clean\"}', '::1', '2026-05-05 13:40:46'),
(9, 1, 'DELETE_ROOM', 'room', 1, '{\"room_id\":\"1\",\"0\":\"1\",\"room_number\":\"11\",\"1\":\"11\",\"room_type\":\"Single\",\"2\":\"Single\",\"floor_number\":\"2\",\"3\":\"2\",\"capacity\":\"2\",\"4\":\"2\",\"base_rate\":\"123.00\",\"5\":\"123.00\",\"status\":\"Clean\",\"6\":\"Clean\",\"features\":null,\"7\":null,\"created_at\":\"2026-05-05 16:40:46\",\"8\":\"2026-05-05 16:40:46\"}', NULL, '::1', '2026-05-05 13:42:45'),
(10, 1, 'CREATE_USER', 'users', 0, NULL, '{\"username\":\"jalal\",\"role\":\"FrontDesk\"}', '::1', '2026-05-05 15:50:41'),
(11, 1, 'UPDATE_USER', 'users', 14, '{\"role\":\"FrontDesk\",\"is_active\":\"1\"}', '{\"role\":\"Accountant\",\"is_active\":\"1\"}', '::1', '2026-05-05 15:51:11');

CREATE TABLE `cancellation_policies` (
  `policy_id` int(11) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `free_window_hours` int(11) NOT NULL DEFAULT 24,
  `fee_rate` decimal(5,2) NOT NULL DEFAULT 0.50,
  `fixed_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `updated_by` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `consumption_rules` (
  `rule_id` int(11) NOT NULL,
  `room_type` varchar(50) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `updated_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `corporate_accounts` (
  `corporate_account_id` int(11) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `contact_name` varchar(255) NOT NULL,
  `contact_email` varchar(255) NOT NULL,
  `contracted_rate` decimal(10,2) DEFAULT NULL,
  `credit_limit` decimal(12,2) NOT NULL DEFAULT 0.00,
  `account_manager_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `digital_keys` (
  `key_id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `encrypted_key` varchar(500) NOT NULL,
  `valid_from` datetime NOT NULL,
  `valid_until` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `generated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `exchange_rates` (
  `rate_id` int(11) NOT NULL,
  `currency` varchar(10) NOT NULL,
  `rate_date` date NOT NULL,
  `rate` decimal(10,6) NOT NULL,
  `margin_pct` decimal(5,2) NOT NULL DEFAULT 2.00,
  `updated_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `folios` (
  `folio_id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `total_amount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_paid` decimal(12,2) NOT NULL DEFAULT 0.00,
  `outstanding_balance` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('Open','Closed','Split') NOT NULL DEFAULT 'Open',
  `parent_folio_id` int(11) DEFAULT NULL,
  `closed_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `folio_items` (
  `line_id` int(11) NOT NULL,
  `folio_id` int(11) NOT NULL,
  `description` varchar(500) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_rate` decimal(10,2) NOT NULL,
  `total` decimal(12,2) NOT NULL,
  `item_type` enum('RoomRate','Tax','TourismLevy','POSCharge','Minibar','Manual','Cancellation','NoShowPenalty') NOT NULL,
  `source_id` varchar(100) DEFAULT NULL,
  `external_transaction_id` varchar(255) DEFAULT NULL,
  `is_voided` tinyint(1) NOT NULL DEFAULT 0,
  `void_reason` text DEFAULT NULL,
  `posted_by` int(11) NOT NULL,
  `posted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `guests` (
  `guest_id` int(11) NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `phone` varchar(30) DEFAULT NULL,
  `nationality` varchar(100) DEFAULT NULL,
  `date_of_birth` date DEFAULT NULL,
  `id_type` varchar(50) DEFAULT NULL,
  `id_number` varchar(100) DEFAULT NULL,
  `loyalty_tier` enum('Bronze','Silver','Gold','Platinum') NOT NULL DEFAULT 'Bronze',
  `ltv` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_nights` int(11) NOT NULL DEFAULT 0,
  `avg_daily_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `visit_count` int(11) NOT NULL DEFAULT 0,
  `vip_flag` tinyint(1) NOT NULL DEFAULT 0,
  `is_anonymised` tinyint(1) NOT NULL DEFAULT 0,
  `anonymised_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO `guests` (`guest_id`, `first_name`, `last_name`, `email`, `username`, `password_hash`, `is_active`, `phone`, `nationality`, `date_of_birth`, `id_type`, `id_number`, `loyalty_tier`, `ltv`, `total_nights`, `avg_daily_rate`, `visit_count`, `vip_flag`, `is_anonymised`, `anonymised_at`, `created_at`) VALUES
(1, 'jalal', 'ramadan', 'jalal@gmail.com', NULL, '$2y$10$7JLYQMy6nYjWUowqPhEUr.aHK9nguZN3x7QyDF.jftjMEqqt1b2Iy', 1, '01210954917', '', NULL, NULL, NULL, 'Bronze', 0.00, 0, 0.00, 0, 0, 0, NULL, '2026-05-06 00:06:28');



CREATE TABLE `guest_preferences` (
  `preference_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `value` varchar(255) NOT NULL,
  `severity` enum('Preference','Allergy','Requirement') NOT NULL DEFAULT 'Preference',
  `recorded_by` int(11) NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `hk_tasks` (
  `task_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `reservation_id` int(11) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `inspected_by` int(11) DEFAULT NULL,
  `task_type` enum('Cleaning','SpecialSetup','Inspection','Maintenance','DeepClean','TurnDown') NOT NULL DEFAULT 'Cleaning',
  `status` enum('Pending','InProgress','Completed','Cancelled') NOT NULL DEFAULT 'Pending',
  `priority` enum('LOW','NORMAL','HIGH','URGENT') NOT NULL DEFAULT 'NORMAL',
  `deadline` datetime DEFAULT NULL,
  `completed_at` datetime DEFAULT NULL,
  `quality_score` decimal(4,2) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `hotel_settings` (
  `setting_id` int(11) NOT NULL,
  `setting_key` varchar(100) NOT NULL,
  `setting_value` text NOT NULL,
  `updated_by` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


INSERT INTO `hotel_settings` (`setting_id`, `setting_key`, `setting_value`, `updated_by`, `updated_at`) VALUES
(1, 'vip_ltv_threshold', '3000', 1, '2026-05-04 19:43:37'),
(2, 'no_show_window_hours', '2', 1, '2026-05-04 19:43:37'),
(3, 'no_show_rate', '1', 1, '2026-05-04 19:43:37'),
(4, 'exchange_margin_pct', '2', 1, '2026-05-04 19:43:37'),
(5, 'checkin_time', '14:00', 1, '2026-05-04 19:43:37'),
(6, 'checkout_time', '12:00', 1, '2026-05-04 19:43:37'),
(7, 'base_currency', 'EGP', 1, '2026-05-04 19:43:37'),
(8, 'pre_arrival_hours', '48', 1, '2026-05-04 19:43:37');


CREATE TABLE `inventory_deductions` (
  `deduction_id` int(11) NOT NULL,
  `task_id` int(11) NOT NULL,
  `item_id` int(11) NOT NULL,
  `quantity_deducted` int(11) NOT NULL,
  `is_extra` tinyint(1) NOT NULL DEFAULT 0,
  `deducted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `inventory_items` (
  `item_id` int(11) NOT NULL,
  `item_name` varchar(255) NOT NULL,
  `category` varchar(100) NOT NULL,
  `current_stock` int(11) NOT NULL DEFAULT 0,
  `reorder_threshold` int(11) NOT NULL DEFAULT 10,
  `unit` varchar(50) NOT NULL DEFAULT 'piece',
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `lost_found` (
  `item_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `found_by` int(11) NOT NULL,
  `linked_guest_id` int(11) DEFAULT NULL,
  `description` text NOT NULL,
  `photo_path` varchar(500) DEFAULT NULL,
  `found_date` date NOT NULL,
  `status` enum('Unclaimed','Returned','Disposed') NOT NULL DEFAULT 'Unclaimed',
  `claimant_name` varchar(255) DEFAULT NULL,
  `claimant_contact` varchar(255) DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `ltv_audit_log` (
  `log_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `stay_id` int(11) NOT NULL,
  `previous_ltv` decimal(12,2) NOT NULL,
  `new_ltv` decimal(12,2) NOT NULL,
  `previous_tier` varchar(20) NOT NULL,
  `new_tier` varchar(20) NOT NULL,
  `calculated_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `maintenance_schedule` (
  `schedule_id` int(11) NOT NULL,
  `task_type` enum('DeepClean','HVAC','PestControl','Other') NOT NULL,
  `label` varchar(255) NOT NULL,
  `interval_days` int(11) NOT NULL,
  `room_scope` enum('All','ByType','ByFloor','Specific') NOT NULL DEFAULT 'All',
  `room_type` varchar(50) DEFAULT NULL,
  `floor_number` int(11) DEFAULT NULL,
  `room_id` int(11) DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `master_bookings` (
  `master_booking_id` int(11) NOT NULL,
  `corporate_account_id` int(11) DEFAULT NULL,
  `group_reference` varchar(50) NOT NULL,
  `billing_mode` enum('Consolidated','Split') NOT NULL DEFAULT 'Consolidated',
  `billing_contact` varchar(255) NOT NULL,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `non_grata` (
  `entry_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `reason_code` varchar(100) NOT NULL,
  `incident_date` date NOT NULL,
  `added_by` int(11) NOT NULL,
  `status` enum('Active','Lifted') NOT NULL DEFAULT 'Active',
  `lifted_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `recipient_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `type` enum('VIPArrival','RoomReady','MaintenanceAlert','CheckoutReminder','NoShowAlert','General') NOT NULL DEFAULT 'General',
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `related_type` varchar(50) DEFAULT NULL,
  `related_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `payments` (
  `payment_id` int(11) NOT NULL,
  `folio_id` int(11) NOT NULL,
  `amount_foreign` decimal(12,2) NOT NULL,
  `currency` varchar(10) NOT NULL DEFAULT 'EGP',
  `exchange_rate_snapshot` decimal(10,6) NOT NULL DEFAULT 1.000000,
  `rate_date` date NOT NULL,
  `base_currency_equivalent` decimal(12,2) NOT NULL,
  `payment_method` varchar(100) NOT NULL,
  `transaction_ref` varchar(255) DEFAULT NULL,
  `processed_by` int(11) NOT NULL,
  `processed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `perk_alerts` (
  `alert_id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `date_id` int(11) NOT NULL,
  `suggested_perks` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`suggested_perks`)),
  `status` enum('Pending','Approved','Modified','Dismissed') NOT NULL DEFAULT 'Pending',
  `handled_by` int(11) DEFAULT NULL,
  `handled_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `pos_terminals` (
  `terminal_id` int(11) NOT NULL,
  `terminal_name` varchar(100) NOT NULL,
  `location` varchar(100) NOT NULL,
  `api_token_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `registered_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `preference_task_rules` (
  `rule_id` int(11) NOT NULL,
  `category` varchar(100) NOT NULL,
  `value` varchar(255) NOT NULL,
  `severity` varchar(50) DEFAULT NULL,
  `task_type` varchar(100) NOT NULL,
  `task_desc` varchar(500) NOT NULL,
  `priority` enum('LOW','NORMAL','HIGH') NOT NULL DEFAULT 'NORMAL',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_by` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `pre_arrival_responses` (
  `response_id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `responded_at` timestamp NULL DEFAULT NULL,
  `dietary_notes` text DEFAULT NULL,
  `transport_request` text DEFAULT NULL,
  `special_occasion` varchar(255) DEFAULT NULL,
  `early_checkin_pref` tinyint(1) NOT NULL DEFAULT 0,
  `extra_notes` text DEFAULT NULL,
  `status` enum('Sent','Responded','NoResponse','Expired') NOT NULL DEFAULT 'Sent'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `reservations` (
  `reservation_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `master_booking_id` int(11) DEFAULT NULL,
  `state` enum('Inquiry','Confirmed','CheckedIn','CheckedOut','FolioClosed','NoShow','Cancelled') NOT NULL DEFAULT 'Inquiry',
  `arrival_date` date NOT NULL,
  `departure_date` date NOT NULL,
  `arrival_time` time DEFAULT NULL,
  `adults` int(11) NOT NULL DEFAULT 1,
  `children` int(11) NOT NULL DEFAULT 0,
  `special_requests` text DEFAULT NULL,
  `credit_limit` decimal(12,2) NOT NULL DEFAULT 500.00,
  `vip_flag` tinyint(1) NOT NULL DEFAULT 0,
  `created_by` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;




CREATE TABLE `reservation_state_log` (
  `log_id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `previous_state` varchar(50) NOT NULL,
  `new_state` varchar(50) NOT NULL,
  `triggered_by` int(11) NOT NULL,
  `transition_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `rooms` (
  `room_id` int(11) NOT NULL,
  `room_number` varchar(10) NOT NULL,
  `room_type` enum('Single','Double','Suite') NOT NULL,
  `floor_number` int(11) NOT NULL,
  `capacity` int(11) NOT NULL DEFAULT 2,
  `base_rate` decimal(10,2) NOT NULL,
  `status` enum('Clean','Occupied','Dirty','InCleaning','Inspecting','Ready','OutOfOrder') NOT NULL DEFAULT 'Clean',
  `features` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`features`)),
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `room_status_log` (
  `log_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `previous_state` varchar(50) NOT NULL,
  `new_state` varchar(50) NOT NULL,
  `changed_by` int(11) NOT NULL,
  `changed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



CREATE TABLE `room_type_config` (
  `config_id` int(11) NOT NULL,
  `room_type` varchar(50) NOT NULL,
  `cleaning_time_min` int(11) NOT NULL DEFAULT 30,
  `updated_by` int(11) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO `room_type_config` (`config_id`, `room_type`, `cleaning_time_min`, `updated_by`, `updated_at`) VALUES
(1, 'Single', 20, 1, '2026-05-04 19:43:37'),
(2, 'Double', 30, 1, '2026-05-04 19:43:37'),
(3, 'Suite', 50, 1, '2026-05-04 19:43:37');


CREATE TABLE `special_dates` (
  `date_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `date_type` enum('Birthday','Anniversary','Other') NOT NULL DEFAULT 'Birthday',
  `label` varchar(100) DEFAULT NULL,
  `month` tinyint(4) NOT NULL,
  `day` tinyint(4) NOT NULL,
  `recorded_by` int(11) NOT NULL,
  `recorded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `split_bill_log` (
  `log_id` int(11) NOT NULL,
  `original_folio_id` int(11) NOT NULL,
  `sub_folio_a_id` int(11) NOT NULL,
  `sub_folio_b_id` int(11) NOT NULL,
  `split_method` enum('Equal','LineItem','Percentage') NOT NULL,
  `performed_by` int(11) NOT NULL,
  `performed_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;





CREATE TABLE `stay_history` (
  `stay_id` int(11) NOT NULL,
  `guest_id` int(11) NOT NULL,
  `reservation_id` int(11) NOT NULL,
  `total_spend` decimal(12,2) NOT NULL DEFAULT 0.00,
  `nights` int(11) NOT NULL DEFAULT 0,
  `avg_daily_rate` decimal(10,2) NOT NULL DEFAULT 0.00,
  `check_in_date` date NOT NULL,
  `check_out_date` date NOT NULL,
  `is_amended` tinyint(1) NOT NULL DEFAULT 0,
  `amendment_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `role` enum('FrontDesk','Housekeeper','HKSupervisor','Accountant','SalesManager','RevenueManager','Manager') NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `last_login` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO `users` (`user_id`, `username`, `password_hash`, `full_name`, `email`, `role`, `is_active`, `last_login`, `created_at`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'System Administrator', 'admin@hotel.com', 'Manager', 1, '2026-05-06 00:08:21', '2026-05-04 19:43:37'),
(14, 'jalal', '$2y$10$AAHxM2eELrMlK0X0YkNSzOxSgUJWfmK/46GUfOkxoRSfmgHeP.fQC', 'JalalRamadan', 'kkk@gmail.com', 'Accountant', 1, '2026-05-05 15:51:33', '2026-05-05 15:50:41');


CREATE TABLE `work_orders` (
  `work_order_id` int(11) NOT NULL,
  `room_id` int(11) NOT NULL,
  `reported_by` int(11) NOT NULL,
  `description` text NOT NULL,
  `severity` enum('Minor','Major','Critical') NOT NULL,
  `status` enum('Open','InProgress','Resolved') NOT NULL DEFAULT 'Open',
  `priority` enum('LOW','NORMAL','URGENT') NOT NULL DEFAULT 'NORMAL',
  `sla_deadline` datetime DEFAULT NULL,
  `photo_path` varchar(500) DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `resolved_at` datetime DEFAULT NULL,
  `sla_breached` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

ALTER TABLE `audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `idx_audit_entity` (`entity_type`,`entity_id`),
  ADD KEY `idx_audit_actor` (`actor_id`),
  ADD KEY `idx_audit_time` (`logged_at`);

ALTER TABLE `cancellation_policies`
  ADD PRIMARY KEY (`policy_id`),
  ADD UNIQUE KEY `service_type` (`service_type`),
  ADD KEY `updated_by` (`updated_by`);


ALTER TABLE `consumption_rules`
  ADD PRIMARY KEY (`rule_id`),
  ADD UNIQUE KEY `uq_consumption` (`room_type`,`item_id`),
  ADD KEY `item_id` (`item_id`),
  ADD KEY `updated_by` (`updated_by`);


ALTER TABLE `corporate_accounts`
  ADD PRIMARY KEY (`corporate_account_id`),
  ADD KEY `account_manager_id` (`account_manager_id`);

ALTER TABLE `digital_keys`
  ADD PRIMARY KEY (`key_id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `guest_id` (`guest_id`);


ALTER TABLE `exchange_rates`
  ADD PRIMARY KEY (`rate_id`),
  ADD UNIQUE KEY `uq_rate_date` (`currency`,`rate_date`),
  ADD KEY `updated_by` (`updated_by`);


ALTER TABLE `folios`
  ADD PRIMARY KEY (`folio_id`),
  ADD KEY `parent_folio_id` (`parent_folio_id`),
  ADD KEY `idx_folio_res` (`reservation_id`),
  ADD KEY `idx_folio_guest` (`guest_id`);


ALTER TABLE `folio_items`
  ADD PRIMARY KEY (`line_id`),
  ADD UNIQUE KEY `uq_ext_txn` (`external_transaction_id`),
  ADD KEY `posted_by` (`posted_by`),
  ADD KEY `idx_fi_folio` (`folio_id`,`posted_at`),
  ADD KEY `idx_fi_type` (`item_type`);


ALTER TABLE `guests`
  ADD PRIMARY KEY (`guest_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD KEY `idx_guest_email` (`email`),
  ADD KEY `idx_guest_tier` (`loyalty_tier`),
  ADD KEY `idx_guest_ltv` (`ltv`);


ALTER TABLE `guest_preferences`
  ADD PRIMARY KEY (`preference_id`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_pref_guest` (`guest_id`),
  ADD KEY `idx_pref_severity` (`severity`);


ALTER TABLE `hk_tasks`
  ADD PRIMARY KEY (`task_id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `inspected_by` (`inspected_by`),
  ADD KEY `idx_hk_room` (`room_id`),
  ADD KEY `idx_hk_assigned` (`assigned_to`),
  ADD KEY `idx_hk_status` (`status`);


ALTER TABLE `hotel_settings`
  ADD PRIMARY KEY (`setting_id`),
  ADD UNIQUE KEY `setting_key` (`setting_key`),
  ADD KEY `updated_by` (`updated_by`);

ALTER TABLE `inventory_deductions`
  ADD PRIMARY KEY (`deduction_id`),
  ADD KEY `task_id` (`task_id`),
  ADD KEY `item_id` (`item_id`);


ALTER TABLE `inventory_items`
  ADD PRIMARY KEY (`item_id`);


ALTER TABLE `lost_found`
  ADD PRIMARY KEY (`item_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `found_by` (`found_by`),
  ADD KEY `linked_guest_id` (`linked_guest_id`);


ALTER TABLE `ltv_audit_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `guest_id` (`guest_id`),
  ADD KEY `stay_id` (`stay_id`);
ALTER TABLE `maintenance_schedule`
  ADD PRIMARY KEY (`schedule_id`),
  ADD KEY `room_id` (`room_id`),
  ADD KEY `created_by` (`created_by`);
ALTER TABLE `master_bookings`
  ADD PRIMARY KEY (`master_booking_id`),
  ADD UNIQUE KEY `group_reference` (`group_reference`),
  ADD KEY `corporate_account_id` (`corporate_account_id`),
  ADD KEY `created_by` (`created_by`);
ALTER TABLE `non_grata`
  ADD PRIMARY KEY (`entry_id`),
  ADD KEY `added_by` (`added_by`),
  ADD KEY `idx_nongrata_guest` (`guest_id`);
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_notif_recipient` (`recipient_id`),
  ADD KEY `idx_notif_read` (`is_read`),
  ADD KEY `idx_notif_type` (`type`);


ALTER TABLE `payments`
  ADD PRIMARY KEY (`payment_id`),
  ADD KEY `folio_id` (`folio_id`),
  ADD KEY `processed_by` (`processed_by`);

ALTER TABLE `perk_alerts`
  ADD PRIMARY KEY (`alert_id`),
  ADD KEY `guest_id` (`guest_id`),
  ADD KEY `date_id` (`date_id`),
  ADD KEY `handled_by` (`handled_by`),
  ADD KEY `idx_pa_reservation` (`reservation_id`),
  ADD KEY `idx_pa_status` (`status`);


ALTER TABLE `pos_terminals`
  ADD PRIMARY KEY (`terminal_id`);


ALTER TABLE `preference_task_rules`
  ADD PRIMARY KEY (`rule_id`),
  ADD KEY `created_by` (`created_by`);


ALTER TABLE `pre_arrival_responses`
  ADD PRIMARY KEY (`response_id`),
  ADD KEY `guest_id` (`guest_id`),
  ADD KEY `idx_par_reservation` (`reservation_id`),
  ADD KEY `idx_par_status` (`status`);


ALTER TABLE `reservations`
  ADD PRIMARY KEY (`reservation_id`),
  ADD KEY `master_booking_id` (`master_booking_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `idx_res_guest` (`guest_id`),
  ADD KEY `idx_res_room` (`room_id`),
  ADD KEY `idx_res_dates` (`arrival_date`,`departure_date`),
  ADD KEY `idx_res_state` (`state`);


ALTER TABLE `reservation_state_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `triggered_by` (`triggered_by`),
  ADD KEY `idx_reslog_res` (`reservation_id`);


ALTER TABLE `rooms`
  ADD PRIMARY KEY (`room_id`),
  ADD UNIQUE KEY `room_number` (`room_number`),
  ADD KEY `idx_room_status` (`status`),
  ADD KEY `idx_room_type` (`room_type`);


ALTER TABLE `room_status_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `changed_by` (`changed_by`),
  ADD KEY `idx_rsl_room` (`room_id`,`changed_at`);


ALTER TABLE `room_type_config`
  ADD PRIMARY KEY (`config_id`),
  ADD UNIQUE KEY `room_type` (`room_type`),
  ADD KEY `updated_by` (`updated_by`);


ALTER TABLE `special_dates`
  ADD PRIMARY KEY (`date_id`),
  ADD KEY `recorded_by` (`recorded_by`),
  ADD KEY `idx_sd_guest` (`guest_id`),
  ADD KEY `idx_sd_month` (`month`,`day`);


ALTER TABLE `split_bill_log`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `original_folio_id` (`original_folio_id`),
  ADD KEY `sub_folio_a_id` (`sub_folio_a_id`),
  ADD KEY `sub_folio_b_id` (`sub_folio_b_id`),
  ADD KEY `performed_by` (`performed_by`);

ALTER TABLE `stay_history`
  ADD PRIMARY KEY (`stay_id`),
  ADD KEY `reservation_id` (`reservation_id`),
  ADD KEY `idx_stay_guest` (`guest_id`);


ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);


ALTER TABLE `work_orders`
  ADD PRIMARY KEY (`work_order_id`),
  ADD KEY `reported_by` (`reported_by`),
  ADD KEY `assigned_to` (`assigned_to`),
  ADD KEY `idx_wo_room` (`room_id`),
  ADD KEY `idx_wo_severity` (`severity`),
  ADD KEY `idx_wo_status` (`status`);
ALTER TABLE `audit_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;


ALTER TABLE `cancellation_policies`
  MODIFY `policy_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `consumption_rules`
  MODIFY `rule_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `corporate_accounts`
  MODIFY `corporate_account_id` int(11) NOT NULL AUTO_INCREMENT;

ALTER TABLE `digital_keys`
  MODIFY `key_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `exchange_rates`
  MODIFY `rate_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `folios`
  MODIFY `folio_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `folio_items`
  MODIFY `line_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `guests`
  MODIFY `guest_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;


ALTER TABLE `guest_preferences`
  MODIFY `preference_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `hk_tasks`
  MODIFY `task_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `hotel_settings`
  MODIFY `setting_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

ALTER TABLE `inventory_deductions`
  MODIFY `deduction_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `inventory_items`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `lost_found`
  MODIFY `item_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `ltv_audit_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `maintenance_schedule`
  MODIFY `schedule_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `master_bookings`
  MODIFY `master_booking_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `non_grata`
  MODIFY `entry_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `payments`
  MODIFY `payment_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `perk_alerts`
  MODIFY `alert_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `pos_terminals`
  MODIFY `terminal_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `preference_task_rules`
  MODIFY `rule_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `pre_arrival_responses`
  MODIFY `response_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `reservations`
  MODIFY `reservation_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `reservation_state_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `rooms`
  MODIFY `room_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;


ALTER TABLE `room_status_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `room_type_config`
  MODIFY `config_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;


ALTER TABLE `special_dates`
  MODIFY `date_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `split_bill_log`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `stay_history`
  MODIFY `stay_id` int(11) NOT NULL AUTO_INCREMENT;


ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;


ALTER TABLE `work_orders`
  MODIFY `work_order_id` int(11) NOT NULL AUTO_INCREMENT;
ALTER TABLE `audit_log`
  ADD CONSTRAINT `audit_log_ibfk_1` FOREIGN KEY (`actor_id`) REFERENCES `users` (`user_id`);


ALTER TABLE `cancellation_policies`
  ADD CONSTRAINT `cancellation_policies_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `consumption_rules`
  ADD CONSTRAINT `consumption_rules_ibfk_1` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`item_id`),
  ADD CONSTRAINT `consumption_rules_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `corporate_accounts`
  ADD CONSTRAINT `corporate_accounts_ibfk_1` FOREIGN KEY (`account_manager_id`) REFERENCES `users` (`user_id`);


ALTER TABLE `digital_keys`
  ADD CONSTRAINT `digital_keys_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  ADD CONSTRAINT `digital_keys_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `digital_keys_ibfk_3` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`);


ALTER TABLE `exchange_rates`
  ADD CONSTRAINT `exchange_rates_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `folios`
  ADD CONSTRAINT `folios_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  ADD CONSTRAINT `folios_ibfk_2` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `folios_ibfk_3` FOREIGN KEY (`parent_folio_id`) REFERENCES `folios` (`folio_id`);


ALTER TABLE `folio_items`
  ADD CONSTRAINT `folio_items_ibfk_1` FOREIGN KEY (`folio_id`) REFERENCES `folios` (`folio_id`),
  ADD CONSTRAINT `folio_items_ibfk_2` FOREIGN KEY (`posted_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `guest_preferences`
  ADD CONSTRAINT `guest_preferences_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `guest_preferences_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `hk_tasks`
  ADD CONSTRAINT `hk_tasks_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `hk_tasks_ibfk_2` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  ADD CONSTRAINT `hk_tasks_ibfk_3` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `hk_tasks_ibfk_4` FOREIGN KEY (`inspected_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `hotel_settings`
  ADD CONSTRAINT `hotel_settings_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `inventory_deductions`
  ADD CONSTRAINT `inventory_deductions_ibfk_1` FOREIGN KEY (`task_id`) REFERENCES `hk_tasks` (`task_id`),
  ADD CONSTRAINT `inventory_deductions_ibfk_2` FOREIGN KEY (`item_id`) REFERENCES `inventory_items` (`item_id`);


ALTER TABLE `lost_found`
  ADD CONSTRAINT `lost_found_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `lost_found_ibfk_2` FOREIGN KEY (`found_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `lost_found_ibfk_3` FOREIGN KEY (`linked_guest_id`) REFERENCES `guests` (`guest_id`);


ALTER TABLE `ltv_audit_log`
  ADD CONSTRAINT `ltv_audit_log_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `ltv_audit_log_ibfk_2` FOREIGN KEY (`stay_id`) REFERENCES `stay_history` (`stay_id`);


ALTER TABLE `maintenance_schedule`
  ADD CONSTRAINT `maintenance_schedule_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `maintenance_schedule_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `master_bookings`
  ADD CONSTRAINT `master_bookings_ibfk_1` FOREIGN KEY (`corporate_account_id`) REFERENCES `corporate_accounts` (`corporate_account_id`),
  ADD CONSTRAINT `master_bookings_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `non_grata`
  ADD CONSTRAINT `non_grata_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `non_grata_ibfk_2` FOREIGN KEY (`added_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`recipient_id`) REFERENCES `users` (`user_id`);


ALTER TABLE `payments`
  ADD CONSTRAINT `payments_ibfk_1` FOREIGN KEY (`folio_id`) REFERENCES `folios` (`folio_id`),
  ADD CONSTRAINT `payments_ibfk_2` FOREIGN KEY (`processed_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `perk_alerts`
  ADD CONSTRAINT `perk_alerts_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  ADD CONSTRAINT `perk_alerts_ibfk_2` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `perk_alerts_ibfk_3` FOREIGN KEY (`date_id`) REFERENCES `special_dates` (`date_id`),
  ADD CONSTRAINT `perk_alerts_ibfk_4` FOREIGN KEY (`handled_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `preference_task_rules`
  ADD CONSTRAINT `preference_task_rules_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `pre_arrival_responses`
  ADD CONSTRAINT `pre_arrival_responses_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  ADD CONSTRAINT `pre_arrival_responses_ibfk_2` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`);


ALTER TABLE `reservations`
  ADD CONSTRAINT `reservations_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `reservations_ibfk_2` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `reservations_ibfk_3` FOREIGN KEY (`master_booking_id`) REFERENCES `master_bookings` (`master_booking_id`),
  ADD CONSTRAINT `reservations_ibfk_4` FOREIGN KEY (`created_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `reservation_state_log`
  ADD CONSTRAINT `reservation_state_log_ibfk_1` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`),
  ADD CONSTRAINT `reservation_state_log_ibfk_2` FOREIGN KEY (`triggered_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `room_status_log`
  ADD CONSTRAINT `room_status_log_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `room_status_log_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `room_type_config`
  ADD CONSTRAINT `room_type_config_ibfk_1` FOREIGN KEY (`updated_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `special_dates`
  ADD CONSTRAINT `special_dates_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `special_dates_ibfk_2` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `split_bill_log`
  ADD CONSTRAINT `split_bill_log_ibfk_1` FOREIGN KEY (`original_folio_id`) REFERENCES `folios` (`folio_id`),
  ADD CONSTRAINT `split_bill_log_ibfk_2` FOREIGN KEY (`sub_folio_a_id`) REFERENCES `folios` (`folio_id`),
  ADD CONSTRAINT `split_bill_log_ibfk_3` FOREIGN KEY (`sub_folio_b_id`) REFERENCES `folios` (`folio_id`),
  ADD CONSTRAINT `split_bill_log_ibfk_4` FOREIGN KEY (`performed_by`) REFERENCES `users` (`user_id`);


ALTER TABLE `stay_history`
  ADD CONSTRAINT `stay_history_ibfk_1` FOREIGN KEY (`guest_id`) REFERENCES `guests` (`guest_id`),
  ADD CONSTRAINT `stay_history_ibfk_2` FOREIGN KEY (`reservation_id`) REFERENCES `reservations` (`reservation_id`);


ALTER TABLE `work_orders`
  ADD CONSTRAINT `work_orders_ibfk_1` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  ADD CONSTRAINT `work_orders_ibfk_2` FOREIGN KEY (`reported_by`) REFERENCES `users` (`user_id`),
  ADD CONSTRAINT `work_orders_ibfk_3` FOREIGN KEY (`assigned_to`) REFERENCES `users` (`user_id`);
  INSERT IGNORE INTO hotel_settings (setting_key, setting_value, updated_by)
VALUES ('vip_ltv_threshold', '3000', 1);
ALTER TABLE guests
    ADD INDEX idx_guest_vip   (vip_flag),
    ADD INDEX idx_guest_anon  (is_anonymised);
ALTER TABLE guest_preferences
    ADD INDEX idx_gp_guest_cat (guest_id, category);
    ALTER TABLE notifications
    ADD INDEX idx_notif_unread (recipient_id, is_read);
    INSERT INTO hk_tasks (room_id, reservation_id, assigned_to, task_type, status, priority, deadline, notes)
SELECT r.room_id, NULL, u.user_id, 'Cleaning', 'Pending', 'HIGH', DATE_ADD(NOW(), INTERVAL 2 HOUR), 'Post-checkout cleaning'
FROM rooms r
JOIN users u ON u.role IN ('Housekeeper','HKSupervisor')
LIMIT 1;

INSERT INTO hk_tasks (room_id, reservation_id, assigned_to, task_type, status, priority, deadline, notes)
SELECT r.room_id, NULL, u.user_id, 'Inspection', 'Pending', 'NORMAL', DATE_ADD(NOW(), INTERVAL 4 HOUR), 'Supervisor inspection'
FROM rooms r
JOIN users u ON u.role IN ('Housekeeper','HKSupervisor')
LIMIT 1;
SELECT room_id, room_number FROM rooms;
SELECT user_id, full_name, role FROM users WHERE role IN ('Housekeeper','HKSupervisor');
ALTER TABLE guests
ADD credit_limit DECIMAL(10,2) DEFAULT 0;
INSERT INTO rooms (room_number, room_type, floor_number, capacity, base_rate, status) VALUES
-- الدور الثاني (مستكمل)
('206', 'Single', 2, 1, 500.00, 'Clean'),
('207', 'Double', 2, 2, 800.00, 'Clean'),
('208', 'Suite',  2, 4, 1500.00, 'Clean'),
-- الدور الثالث (مستكمل)
('306', 'Double', 3, 2, 800.00, 'Clean'),
('307', 'Single', 3, 1, 500.00, 'Clean'),
('308', 'Suite',  3, 4, 1500.00, 'Clean'),
('309', 'Double', 3, 2, 800.00, 'Clean'),
('310', 'Single', 3, 1, 500.00, 'Clean'),
-- الدور الرابع (مستكمل)
('406', 'Single', 4, 1, 500.00, 'Clean'),
('407', 'Double', 4, 2, 800.00, 'Clean'),
('408', 'Suite',  4, 4, 1500.00, 'Clean'),
('409', 'Single', 4, 1, 500.00, 'Clean'),
('410', 'Double', 4, 2, 800.00, 'Clean'),
-- الدور الخامس
('501', 'Single', 5, 1, 550.00, 'Clean'),
('502', 'Double', 5, 2, 850.00, 'Clean'),
('503', 'Suite',  5, 4, 1600.00, 'Clean'),
('504', 'Single', 5, 1, 550.00, 'Clean'),
('505', 'Double', 5, 2, 850.00, 'Clean'),
('506', 'Suite',  5, 4, 1600.00, 'Clean'),
('507', 'Single', 5, 1, 550.00, 'Clean'),
('508', 'Double', 5, 2, 850.00, 'Clean'),
('509', 'Suite',  5, 4, 1600.00, 'Clean'),
('510', 'Single', 5, 1, 550.00, 'Clean'),
-- غرف إضافية متنوعة
('601', 'Suite',  6, 4, 2000.00, 'Clean'),
('602', 'Suite',  6, 4, 2000.00, 'Clean'),
('603', 'Double', 6, 2, 900.00, 'Clean'),
('604', 'Double', 6, 2, 900.00, 'Clean'),
('605', 'Single', 6, 1, 600.00, 'Clean'),
('701', 'Deluxe', 7, 2, 2500.00, 'Clean'),
('702', 'Deluxe', 7, 2, 2500.00, 'Clean');
INSERT INTO hk_tasks (room_id, reservation_id, assigned_to, task_type, status, priority, deadline, notes)
SELECT r.room_id, NULL, u.user_id, 'Cleaning', 'Pending', 'HIGH', DATE_ADD(NOW(), INTERVAL 2 HOUR), 'Post-checkout cleaning'
FROM rooms r
JOIN users u ON u.role IN ('Housekeeper','HKSupervisor')
LIMIT 1;

INSERT INTO hk_tasks (room_id, reservation_id, assigned_to, task_type, status, priority, deadline, notes)
SELECT r.room_id, NULL, u.user_id, 'Inspection', 'Pending', 'NORMAL', DATE_ADD(NOW(), INTERVAL 4 HOUR), 'Supervisor inspection'
FROM rooms r
JOIN users u ON u.role IN ('Housekeeper','HKSupervisor')
LIMIT 1;
SELECT room_id, room_number FROM rooms;
SELECT user_id, full_name, role FROM users WHERE role IN ('Housekeeper','HKSupervisor');
INSERT IGNORE INTO hotel_settings (setting_key, setting_value, updated_by)
VALUES ('vip_ltv_threshold', '3000', 1)
ALTER TABLE guests
    ADD INDEX idx_guest_vip   (vip_flag),
    ADD INDEX idx_guest_anon  (is_anonymised);
    ALTER TABLE guest_preferences
    ADD INDEX idx_gp_guest_cat (guest_id, category);
    ALTER TABLE notifications
    ADD INDEX idx_notif_unread (recipient_id, is_read);
    INSERT INTO exchange_rates (currency, rate_date, rate, margin_pct, updated_by) VALUES
('USD', CURDATE(), 48.50, 2.00, 1),
('EUR', CURDATE(), 52.30, 2.00, 1),
('GBP', CURDATE(), 61.20, 2.00, 1),
('SAR', CURDATE(), 12.90, 2.00, 1);
('EGP', CURDATE(), 1.00, 0.00, 1);
ALTER TABLE guests ADD COLUMN photo_path VARCHAR(500) NULL AFTER id_number;
COMMIT;


