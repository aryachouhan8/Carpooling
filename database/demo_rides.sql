-- ============================================================================
-- Online Car Pooling System - Demo Rides Seed Data (6 Cities, 15 Rides)
-- Safe to run on existing carpool_db without dropping tables or deleting data.
-- ============================================================================

USE carpool_db;

-- Add 2 additional demo drivers (password: User@123) if not already present
INSERT IGNORE INTO users (name, email, phone, password, role, city_id)
SELECT 'Priya Patel', 'priya@student.edu', '9876500002', '$2y$10$Ick.8a/zMYJbH6o4DhKk/OVPofg3SeUzbU58BLvOaNt6VWnS09bM.', 'user',
       (SELECT id FROM cities WHERE name = 'Indore' LIMIT 1);

INSERT IGNORE INTO users (name, email, phone, password, role, city_id)
SELECT 'Rohan Verma', 'rohan@student.edu', '9876500003', '$2y$10$Ick.8a/zMYJbH6o4DhKk/OVPofg3SeUzbU58BLvOaNt6VWnS09bM.', 'user',
       (SELECT id FROM cities WHERE name = 'Pune' LIMIT 1);

-- Insert 15 upcoming demo rides across Indore, Bhopal, Mumbai, Pune, Delhi, and Bengaluru
INSERT INTO rides (driver_id, source, destination, pickup_station_id, drop_station_id, ride_date, ride_time, seats_available, price, car_details)
VALUES
-- Indore (3 rides)
(
    (SELECT id FROM users WHERE email = 'aarav@student.edu' LIMIT 1),
    'Vijay Nagar Square, Indore', 'ISBT Bhopal (Habibganj), Bhopal',
    (SELECT id FROM stations WHERE name = 'Vijay Nagar Square' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'ISBT Bhopal (Habibganj)' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 1 DAY), '08:30:00', 3, 350.00, 'Maruti Swift (White) - MP09AB1234'
),
(
    (SELECT id FROM users WHERE email = 'priya@student.edu' LIMIT 1),
    'Indore Junction Railway Station, Indore', 'Nanakheda Bus Stand, Ujjain',
    (SELECT id FROM stations WHERE name = 'Indore Junction Railway Station' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Nanakheda Bus Stand' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 1 DAY), '10:00:00', 3, 180.00, 'Hyundai i20 (Silver) - MP09CD5678'
),
(
    (SELECT id FROM users WHERE email = 'rohan@student.edu' LIMIT 1),
    'Devi Ahilya Bai Holkar Airport, Indore', 'Vijay Nagar Square, Indore',
    (SELECT id FROM stations WHERE name = 'Devi Ahilya Bai Holkar Airport' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Vijay Nagar Square' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 2 DAY), '18:00:00', 2, 120.00, 'Honda Amaze (Grey) - MP09EF9012'
),

-- Bhopal (2 rides)
(
    (SELECT id FROM users WHERE email = 'priya@student.edu' LIMIT 1),
    'Rani Kamalapati Railway Station, Bhopal', 'Sarwate Bus Stand, Indore',
    (SELECT id FROM stations WHERE name = 'Rani Kamalapati Railway Station' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Sarwate Bus Stand' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 2 DAY), '07:30:00', 3, 340.00, 'Hyundai i20 (Silver) - MP04GH3456'
),
(
    (SELECT id FROM users WHERE email = 'aarav@student.edu' LIMIT 1),
    'Bhopal Junction Railway Station, Bhopal', 'Ujjain Junction Railway Station, Ujjain',
    (SELECT id FROM stations WHERE name = 'Bhopal Junction Railway Station' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Ujjain Junction Railway Station' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 3 DAY), '09:00:00', 4, 300.00, 'Tata Nexon (Blue) - MP04IJ7890'
),

-- Mumbai (3 rides)
(
    (SELECT id FROM users WHERE email = 'rohan@student.edu' LIMIT 1),
    'Dadar Railway Station, Mumbai', 'Pune Junction Railway Station, Pune',
    (SELECT id FROM stations WHERE name = 'Dadar Railway Station' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Pune Junction Railway Station' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 1 DAY), '07:00:00', 3, 450.00, 'Honda City (Grey) - MH01KL1122'
),
(
    (SELECT id FROM users WHERE email = 'priya@student.edu' LIMIT 1),
    'Chhatrapati Shivaji Maharaj International Airport, Mumbai', 'Swargate Bus Stand, Pune',
    (SELECT id FROM stations WHERE name = 'Chhatrapati Shivaji Maharaj International Airport' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Swargate Bus Stand' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 2 DAY), '14:30:00', 2, 500.00, 'Kia Seltos (Black) - MH01MN3344'
),
(
    (SELECT id FROM users WHERE email = 'aarav@student.edu' LIMIT 1),
    'Borivali Bus Stand (Nancy Colony), Mumbai', 'Chhatrapati Shivaji Maharaj Terminus (CSMT), Mumbai',
    (SELECT id FROM stations WHERE name = 'Borivali Bus Stand (Nancy Colony)' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Chhatrapati Shivaji Maharaj Terminus (CSMT)' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 3 DAY), '09:15:00', 3, 160.00, 'Maruti Baleno (Red) - MH02OP5566'
),

-- Pune (3 rides)
(
    (SELECT id FROM users WHERE email = 'rohan@student.edu' LIMIT 1),
    'Shivajinagar Bus Stand, Pune', 'Dadar Railway Station, Mumbai',
    (SELECT id FROM stations WHERE name = 'Shivajinagar Bus Stand' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Dadar Railway Station' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 1 DAY), '16:00:00', 3, 440.00, 'Honda City (Grey) - MH12QR7788'
),
(
    (SELECT id FROM users WHERE email = 'priya@student.edu' LIMIT 1),
    'Pune Junction Railway Station, Pune', 'Pune International Airport (Lohegaon), Pune',
    (SELECT id FROM stations WHERE name = 'Pune Junction Railway Station' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Pune International Airport (Lohegaon)' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 2 DAY), '11:00:00', 3, 150.00, 'Maruti Dzire (White) - MH12ST9900'
),
(
    (SELECT id FROM users WHERE email = 'aarav@student.edu' LIMIT 1),
    'Swargate Bus Stand, Pune', 'Chhatrapati Shivaji Maharaj Terminus (CSMT), Mumbai',
    (SELECT id FROM stations WHERE name = 'Swargate Bus Stand' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Chhatrapati Shivaji Maharaj Terminus (CSMT)' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 4 DAY), '06:45:00', 4, 480.00, 'Hyundai Creta (White) - MH12UV1212'
),

-- Delhi (2 rides)
(
    (SELECT id FROM users WHERE email = 'priya@student.edu' LIMIT 1),
    'New Delhi Railway Station, Delhi', 'Sindhi Camp Bus Stand, Jaipur',
    (SELECT id FROM stations WHERE name = 'New Delhi Railway Station' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Sindhi Camp Bus Stand' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 2 DAY), '06:30:00', 3, 550.00, 'Toyota Innova (Silver) - DL01WX3434'
),
(
    (SELECT id FROM users WHERE email = 'rohan@student.edu' LIMIT 1),
    'Indira Gandhi International Airport, Delhi', 'Kashmere Gate ISBT, Delhi',
    (SELECT id FROM stations WHERE name = 'Indira Gandhi International Airport' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Kashmere Gate ISBT' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 3 DAY), '19:00:00', 2, 200.00, 'Maruti Ciaz (Blue) - DL03YZ5656'
),

-- Bengaluru (2 rides)
(
    (SELECT id FROM users WHERE email = 'rohan@student.edu' LIMIT 1),
    'KSR Bengaluru City Railway Station, Bengaluru', 'Kempegowda International Airport, Bengaluru',
    (SELECT id FROM stations WHERE name = 'KSR Bengaluru City Railway Station' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Kempegowda International Airport' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 1 DAY), '13:30:00', 3, 320.00, 'Hyundai Verna (White) - KA01AB7878'
),
(
    (SELECT id FROM users WHERE email = 'priya@student.edu' LIMIT 1),
    'Kempegowda Bus Station (Majestic), Bengaluru', 'Kempegowda International Airport, Bengaluru',
    (SELECT id FROM stations WHERE name = 'Kempegowda Bus Station (Majestic)' LIMIT 1),
    (SELECT id FROM stations WHERE name = 'Kempegowda International Airport' LIMIT 1),
    DATE_ADD(CURDATE(), INTERVAL 4 DAY), '05:30:00', 2, 300.00, 'Tata Punch (Grey) - KA05CD9090'
);
