USE `railease`;

-- 1. Create train_routes table for intermediate stops ("kahan hoke train ja rahi hai / aa rahi hai")
CREATE TABLE IF NOT EXISTS `train_routes` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `train_id` INT NOT NULL,
  `station_id` INT NOT NULL,
  `stop_order` INT NOT NULL,
  `arrival_time` TIME DEFAULT NULL,
  `departure_time` TIME DEFAULT NULL,
  `day_number` INT DEFAULT 1,
  `distance_km` INT DEFAULT 0,
  `platform_number` VARCHAR(5) DEFAULT '1',
  FOREIGN KEY (`train_id`) REFERENCES `trains`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`station_id`) REFERENCES `stations`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- 2. Add 24 more major pan-India railway stations (IDs 13-36, keeping 1-12 intact)
INSERT IGNORE INTO `stations` (`id`, `station_code`, `station_name`, `city`, `state`) VALUES
(13, 'LKO', 'Lucknow Charbagh NR', 'Lucknow', 'Uttar Pradesh'),
(14, 'AGC', 'Agra Cantt', 'Agra', 'Uttar Pradesh'),
(15, 'JP', 'Jaipur Junction', 'Jaipur', 'Rajasthan'),
(16, 'CDG', 'Chandigarh Junction', 'Chandigarh', 'Chandigarh'),
(17, 'JAT', 'Jammu Tawi', 'Jammu', 'Jammu & Kashmir'),
(18, 'ASR', 'Amritsar Junction', 'Amritsar', 'Punjab'),
(19, 'DDN', 'Dehradun Terminal', 'Dehradun', 'Uttarakhand'),
(20, 'VGLJ', 'Virangana Lakshmibai Jhansi', 'Jhansi', 'Uttar Pradesh'),
(21, 'SDAH', 'Sealdah Terminal', 'Kolkata', 'West Bengal'),
(22, 'RNC', 'Ranchi Junction', 'Ranchi', 'Jharkhand'),
(23, 'BBS', 'Bhubaneswar Railway Station', 'Bhubaneswar', 'Odisha'),
(24, 'GHY', 'Guwahati Junction', 'Guwahati', 'Assam'),
(25, 'PURI', 'Puri Railway Station', 'Puri', 'Odisha'),
(26, 'TATA', 'Tatanagar Junction', 'Jamshedpur', 'Jharkhand'),
(27, 'CSMT', 'Chhatrapati Shivaji Maharaj Terminus', 'Mumbai', 'Maharashtra'),
(28, 'ST', 'Surat Railway Station', 'Surat', 'Gujarat'),
(29, 'BRC', 'Vadodara Junction', 'Vadodara', 'Gujarat'),
(30, 'NGP', 'Nagpur Junction', 'Nagpur', 'Maharashtra'),
(31, 'BPL', 'Bhopal Junction', 'Bhopal', 'Madhya Pradesh'),
(32, 'INDB', 'Indore Junction', 'Indore', 'Madhya Pradesh'),
(33, 'SC', 'Secunderabad Junction', 'Hyderabad', 'Telangana'),
(34, 'BZA', 'Vijayawada Junction', 'Vijayawada', 'Andhra Pradesh'),
(35, 'ERS', 'Ernakulam Junction', 'Kochi', 'Kerala'),
(36, 'TVC', 'Thiruvananthapuram Central', 'Thiruvananthapuram', 'Kerala');

-- 3. Add major cross-India Express, Rajdhani, Shatabdi & Vande Bharat trains
INSERT IGNORE INTO `trains` (`train_number`, `train_name`, `category`, `source_station_id`, `dest_station_id`, `departure_time`, `arrival_time`, `total_seats_sleeper`, `total_seats_3ac`, `total_seats_2ac`, `total_seats_1ac`, `fare_sleeper`, `fare_3ac`, `fare_2ac`, `fare_1ac`) VALUES
('12002', 'Bhopal Shatabdi Express', 'Vande Bharat', 1, 31, '06:00:00', '14:25:00', 0, 320, 90, 40, 0.00, 1290.00, 1850.00, 2750.00),
('12001', 'New Delhi - Bhopal Shatabdi', 'Vande Bharat', 31, 1, '15:15:00', '23:50:00', 0, 320, 90, 40, 0.00, 1290.00, 1850.00, 2750.00),
('12955', 'Jaipur - Mumbai Superfast', 'Superfast', 27, 15, '19:05:00', '12:00:00', 260, 140, 64, 20, 520.00, 1420.00, 2050.00, 3450.00),
('12956', 'Jaipur - Mumbai Return SF', 'Superfast', 15, 27, '14:00:00', '06:55:00', 260, 140, 64, 20, 520.00, 1420.00, 2050.00, 3450.00),
('12425', 'Jammu Tawi Rajdhani Express', 'Rajdhani', 1, 17, '20:40:00', '05:00:00', 0, 200, 84, 36, 0.00, 1650.00, 2380.00, 3750.00),
('12426', 'New Delhi - Jammu Rajdhani', 'Rajdhani', 17, 1, '21:25:00', '05:55:00', 0, 200, 84, 36, 0.00, 1650.00, 2380.00, 3750.00),
('12030', 'Amritsar Swarna Shatabdi', 'Vande Bharat', 1, 18, '07:20:00', '13:30:00', 0, 300, 80, 36, 0.00, 980.00, 1450.00, 2150.00),
('12029', 'New Delhi - Amritsar Shatabdi', 'Vande Bharat', 18, 1, '16:50:00', '23:00:00', 0, 300, 80, 36, 0.00, 980.00, 1450.00, 2150.00),
('12809', 'Howrah - Mumbai CSMT Mail', 'Express', 27, 5, '21:10:00', '05:50:00', 320, 160, 72, 24, 710.00, 1890.00, 2720.00, 4450.00),
('12810', 'Mumbai CSMT - Howrah Mail', 'Express', 5, 27, '19:50:00', '04:25:00', 320, 160, 72, 24, 710.00, 1890.00, 2720.00, 4450.00),
('12724', 'Telangana Superfast Express', 'Superfast', 1, 33, '16:00:00', '17:00:00', 280, 140, 64, 24, 650.00, 1740.00, 2490.00, 4150.00),
('12723', 'Hyderabad - New Delhi Telangana', 'Superfast', 33, 1, '06:25:00', '08:00:00', 280, 140, 64, 24, 650.00, 1740.00, 2490.00, 4150.00),
('12801', 'Purushottam Superfast Express', 'Superfast', 25, 1, '21:55:00', '04:00:00', 300, 150, 64, 24, 680.00, 1820.00, 2610.00, 4350.00),
('12802', 'New Delhi - Puri Purushottam', 'Superfast', 1, 25, '22:40:00', '05:25:00', 300, 150, 64, 24, 680.00, 1820.00, 2610.00, 4350.00),
('12429', 'Lucknow - New Delhi AC SF', 'Superfast', 13, 1, '23:30:00', '07:25:00', 0, 180, 80, 28, 0.00, 1180.00, 1690.00, 2850.00),
('12430', 'New Delhi - Lucknow AC SF', 'Superfast', 1, 13, '23:25:00', '07:25:00', 0, 180, 80, 28, 0.00, 1180.00, 1690.00, 2850.00),
('12017', 'Dehradun Shatabdi Express', 'Vande Bharat', 1, 19, '06:45:00', '12:55:00', 0, 280, 70, 30, 0.00, 890.00, 1320.00, 1990.00),
('12018', 'New Delhi - Dehradun Shatabdi', 'Vande Bharat', 19, 1, '16:55:00', '22:50:00', 0, 280, 70, 30, 0.00, 890.00, 1320.00, 1990.00),
('20825', 'Ranchi - Howrah Vande Bharat', 'Vande Bharat', 22, 5, '13:15:00', '20:20:00', 0, 300, 80, 32, 0.00, 1080.00, 1590.00, 2350.00),
('20826', 'Howrah - Ranchi Vande Bharat', 'Vande Bharat', 5, 22, '05:15:00', '12:20:00', 0, 300, 80, 32, 0.00, 1080.00, 1590.00, 2350.00),
('12420', 'Gomti Express (NDLS-LKO)', 'Express', 1, 13, '12:20:00', '21:30:00', 220, 100, 40, 0, 310.00, 840.00, 1210.00, 0.00),
('15910', 'Avadh Assam Express', 'Express', 1, 24, '07:22:00', '18:00:00', 340, 140, 56, 18, 760.00, 1980.00, 2890.00, 4650.00),
('12961', 'Avantika Express (MMCT-INDB)', 'Superfast', 6, 32, '20:55:00', '09:00:00', 240, 120, 52, 20, 445.00, 1190.00, 1710.00, 2890.00),
('12962', 'Avantika Express (INDB-MMCT)', 'Superfast', 32, 6, '17:40:00', '06:40:00', 240, 120, 52, 20, 445.00, 1190.00, 1710.00, 2890.00);

-- 4. Seed realistic intermediate route stops for major corridors
DELETE FROM `train_routes`;

-- 12301 Howrah Rajdhani: NDLS(1) -> CNB(2) -> PRYJ(3) -> PNBE(12) -> HWH(5)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '16:55:00' AS dep, 1 AS dy, 0 AS km, '16' AS pf
    UNION ALL SELECT 2, 2, '21:30:00', '21:35:00', 1, 440, '3'
    UNION ALL SELECT 3, 3, '23:36:00', '23:38:00', 1, 635, '1'
    UNION ALL SELECT 12, 4, '04:05:00', '04:15:00', 2, 1001, '1'
    UNION ALL SELECT 5, 5, '09:55:00', NULL, 2, 1451, '9'
) r WHERE t.train_number = '12301';

-- 12302 New Delhi Rajdhani: HWH(5) -> PNBE(12) -> PRYJ(3) -> CNB(2) -> NDLS(1)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 5 AS sid, 1 AS ord, NULL AS arr, '16:50:00' AS dep, 1 AS dy, 0 AS km, '9' AS pf
    UNION ALL SELECT 12, 2, '22:15:00', '22:25:00', 1, 450, '4'
    UNION ALL SELECT 3, 3, '02:45:00', '02:47:00', 2, 816, '2'
    UNION ALL SELECT 2, 4, '04:50:00', '04:55:00', 2, 1011, '2'
    UNION ALL SELECT 1, 5, '10:05:00', NULL, 2, 1451, '16'
) r WHERE t.train_number = '12302';

-- 12951 Mumbai Central -> New Delhi Rajdhani: MMCT(6) -> ST(28) -> BRC(29) -> AGC(14) -> NDLS(1)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 6 AS sid, 1 AS ord, NULL AS arr, '17:00:00' AS dep, 1 AS dy, 0 AS km, '4' AS pf
    UNION ALL SELECT 28, 2, '19:43:00', '19:48:00', 1, 263, '1'
    UNION ALL SELECT 29, 3, '21:06:00', '21:16:00', 1, 392, '2'
    UNION ALL SELECT 14, 4, '06:15:00', '06:18:00', 2, 1189, '1'
    UNION ALL SELECT 1, 5, '08:32:00', NULL, 2, 1384, '3'
) r WHERE t.train_number = '12951';

-- 12952 New Delhi -> Mumbai Central Rajdhani: NDLS(1) -> AGC(14) -> BRC(29) -> ST(28) -> MMCT(6)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '16:55:00' AS dep, 1 AS dy, 0 AS km, '3' AS pf
    UNION ALL SELECT 14, 2, '18:50:00', '18:52:00', 1, 195, '2'
    UNION ALL SELECT 29, 3, '03:40:00', '03:50:00', 2, 992, '1'
    UNION ALL SELECT 28, 4, '05:13:00', '05:18:00', 2, 1121, '1'
    UNION ALL SELECT 6, 5, '08:35:00', NULL, 2, 1384, '4'
) r WHERE t.train_number = '12952';

-- 22436 Varanasi Vande Bharat: NDLS(1) -> CNB(2) -> PRYJ(3) -> BSB(4)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '06:00:00' AS dep, 1 AS dy, 0 AS km, '16' AS pf
    UNION ALL SELECT 2, 2, '10:08:00', '10:10:00', 1, 440, '1'
    UNION ALL SELECT 3, 3, '12:08:00', '12:10:00', 1, 635, '6'
    UNION ALL SELECT 4, 4, '14:00:00', NULL, 1, 759, '1'
) r WHERE t.train_number = '22436';

-- 22435 New Delhi Vande Bharat: BSB(4) -> PRYJ(3) -> CNB(2) -> NDLS(1)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 4 AS sid, 1 AS ord, NULL AS arr, '15:00:00' AS dep, 1 AS dy, 0 AS km, '1' AS pf
    UNION ALL SELECT 3, 2, '16:30:00', '16:32:00', 1, 124, '6'
    UNION ALL SELECT 2, 3, '18:30:00', '18:32:00', 1, 319, '2'
    UNION ALL SELECT 1, 4, '23:00:00', NULL, 1, 759, '16'
) r WHERE t.train_number = '22435';

-- 12556 Gorakhdham Superfast: NDLS(1) -> CNB(2) -> LKO(13) -> GKP(11)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '21:25:00' AS dep, 1 AS dy, 0 AS km, '12' AS pf
    UNION ALL SELECT 2, 2, '03:10:00', '03:15:00', 2, 440, '4'
    UNION ALL SELECT 13, 3, '04:45:00', '04:55:00', 2, 512, '2'
    UNION ALL SELECT 11, 4, '09:45:00', NULL, 2, 790, '9'
) r WHERE t.train_number = '12556';

-- 12555 Gorakhdham Return: GKP(11) -> LKO(13) -> CNB(2) -> NDLS(1)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 11 AS sid, 1 AS ord, NULL AS arr, '16:35:00' AS dep, 1 AS dy, 0 AS km, '9' AS pf
    UNION ALL SELECT 13, 2, '21:20:00', '21:30:00', 1, 278, '3'
    UNION ALL SELECT 2, 3, '23:10:00', '23:15:00', 1, 350, '5'
    UNION ALL SELECT 1, 4, '05:25:00', NULL, 2, 790, '12'
) r WHERE t.train_number = '12555';

-- 12626 Kerala Superfast: NDLS(1) -> AGC(14) -> VGLJ(20) -> BPL(31) -> NGP(30) -> BZA(34) -> MAS(10) -> ERS(35) -> TVC(36)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '20:10:00' AS dep, 1 AS dy, 0 AS km, '8' AS pf
    UNION ALL SELECT 14, 2, '22:30:00', '22:35:00', 1, 195, '3'
    UNION ALL SELECT 20, 3, '01:25:00', '01:33:00', 2, 411, '2'
    UNION ALL SELECT 31, 4, '05:20:00', '05:30:00', 2, 702, '1'
    UNION ALL SELECT 30, 5, '11:25:00', '11:30:00', 2, 1091, '2'
    UNION ALL SELECT 34, 6, '21:45:00', '21:55:00', 2, 1756, '6'
    UNION ALL SELECT 10, 7, '04:30:00', '04:45:00', 3, 2188, '4'
    UNION ALL SELECT 35, 8, '16:15:00', '16:20:00', 3, 2885, '2'
    UNION ALL SELECT 36, 9, '20:45:00', NULL, 3, 3095, '1'
) r WHERE t.train_number = '12626';

-- 12809 Mumbai CSMT -> Howrah Mail: CSMT(27) -> NGP(30) -> TATA(26) -> HWH(5)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 27 AS sid, 1 AS ord, NULL AS arr, '21:10:00' AS dep, 1 AS dy, 0 AS km, '14' AS pf
    UNION ALL SELECT 30, 2, '09:50:00', '10:00:00', 2, 837, '1'
    UNION ALL SELECT 26, 3, '01:15:00', '01:25:00', 3, 1718, '3'
    UNION ALL SELECT 5, 4, '05:50:00', NULL, 3, 1968, '18'
) r WHERE t.train_number = '12809';

-- 12801 Purushottam Express: PURI(25) -> BBS(23) -> TATA(26) -> PRYJ(3) -> CNB(2) -> NDLS(1)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 25 AS sid, 1 AS ord, NULL AS arr, '21:55:00' AS dep, 1 AS dy, 0 AS km, '2' AS pf
    UNION ALL SELECT 23, 2, '23:05:00', '23:10:00', 1, 62, '1'
    UNION ALL SELECT 26, 3, '06:25:00', '06:35:00', 2, 482, '2'
    UNION ALL SELECT 3, 4, '19:20:00', '19:25:00', 2, 1215, '4'
    UNION ALL SELECT 2, 5, '22:00:00', '22:05:00', 2, 1410, '3'
    UNION ALL SELECT 1, 6, '04:00:00', NULL, 3, 1850, '10'
) r WHERE t.train_number = '12801';

-- 12002 Bhopal Shatabdi: NDLS(1) -> AGC(14) -> VGLJ(20) -> BPL(31)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '06:00:00' AS dep, 1 AS dy, 0 AS km, '1' AS pf
    UNION ALL SELECT 14, 2, '07:50:00', '07:55:00', 1, 195, '1'
    UNION ALL SELECT 20, 3, '10:40:00', '10:48:00', 1, 411, '1'
    UNION ALL SELECT 31, 4, '14:25:00', NULL, 1, 702, '1'
) r WHERE t.train_number = '12002';

-- 12724 Telangana Express: NDLS(1) -> AGC(14) -> VGLJ(20) -> BPL(31) -> NGP(30) -> SC(33)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '16:00:00' AS dep, 1 AS dy, 0 AS km, '6' AS pf
    UNION ALL SELECT 14, 2, '18:10:00', '18:15:00', 1, 195, '2'
    UNION ALL SELECT 20, 3, '21:15:00', '21:23:00', 1, 411, '3'
    UNION ALL SELECT 31, 4, '01:05:00', '01:15:00', 2, 702, '2'
    UNION ALL SELECT 30, 5, '07:05:00', '07:10:00', 2, 1091, '1'
    UNION ALL SELECT 33, 6, '17:00:00', NULL, 2, 1667, '1'
) r WHERE t.train_number = '12724';

-- 15910 Avadh Assam Express: NDLS(1) -> LKO(13) -> GKP(11) -> PNBE(12) -> GHY(24)
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, r.sid, r.ord, r.arr, r.dep, r.dy, r.km, r.pf FROM `trains` t
JOIN (
    SELECT 1 AS sid, 1 AS ord, NULL AS arr, '07:22:00' AS dep, 1 AS dy, 0 AS km, '11' AS pf
    UNION ALL SELECT 13, 2, '17:30:00', '17:45:00', 1, 490, '4'
    UNION ALL SELECT 11, 3, '23:30:00', '23:45:00', 1, 768, '2'
    UNION ALL SELECT 12, 4, '06:15:00', '06:25:00', 2, 1020, '3'
    UNION ALL SELECT 24, 5, '18:00:00', NULL, 2, 1920, '1'
) r WHERE t.train_number = '15910';

-- Auto-populate basic 2-stop routes for any remaining trains that don't have detailed routes yet
INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, t.source_station_id, 1, NULL, t.departure_time, 1, 0, '1'
FROM `trains` t
LEFT JOIN `train_routes` tr ON t.id = tr.train_id
WHERE tr.id IS NULL;

INSERT INTO `train_routes` (`train_id`, `station_id`, `stop_order`, `arrival_time`, `departure_time`, `day_number`, `distance_km`, `platform_number`)
SELECT t.id, t.dest_station_id, 2, t.arrival_time, NULL, 1, 520, '2'
FROM `trains` t
WHERE t.id NOT IN (SELECT train_id FROM `train_routes` WHERE stop_order >= 2);
