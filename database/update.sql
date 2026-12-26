-- ============================================================================
-- Online Car Pooling System - Incremental Schema & Seed Update
-- Adds cities & stations tables and nullable FK columns on users & rides.
-- Safe to run on an existing carpool_db without dropping tables or data.
-- ============================================================================

USE carpool_db;

-- 1. Cities table
CREATE TABLE IF NOT EXISTS cities (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL UNIQUE,
    state VARCHAR(100) NOT NULL
) ENGINE=InnoDB;

-- 2. Stations (pickup/drop points) table
CREATE TABLE IF NOT EXISTS stations (
    id INT AUTO_INCREMENT PRIMARY KEY,
    city_id INT NOT NULL,
    name VARCHAR(150) NOT NULL,
    CONSTRAINT fk_stations_city
        FOREIGN KEY (city_id) REFERENCES cities(id)
        ON DELETE CASCADE,
    UNIQUE KEY uq_station_city_name (city_id, name)
) ENGINE=InnoDB;

-- 3. Add nullable city_id to users
ALTER TABLE users
    ADD COLUMN city_id INT NULL AFTER role,
    ADD CONSTRAINT fk_users_city
        FOREIGN KEY (city_id) REFERENCES cities(id)
        ON DELETE SET NULL;

-- 4. Add nullable pickup_station_id and drop_station_id to rides
ALTER TABLE rides
    ADD COLUMN pickup_station_id INT NULL AFTER destination,
    ADD COLUMN drop_station_id INT NULL AFTER pickup_station_id,
    ADD CONSTRAINT fk_rides_pickup_station
        FOREIGN KEY (pickup_station_id) REFERENCES stations(id)
        ON DELETE SET NULL,
    ADD CONSTRAINT fk_rides_drop_station
        FOREIGN KEY (drop_station_id) REFERENCES stations(id)
        ON DELETE SET NULL;

-- ============================================================================
-- 5. Seed 15 Indian Cities
-- ============================================================================
INSERT IGNORE INTO cities (name, state) VALUES
('Indore', 'Madhya Pradesh'),
('Bhopal', 'Madhya Pradesh'),
('Ujjain', 'Madhya Pradesh'),
('Dewas', 'Madhya Pradesh'),
('Gwalior', 'Madhya Pradesh'),
('Jabalpur', 'Madhya Pradesh'),
('Mumbai', 'Maharashtra'),
('Pune', 'Maharashtra'),
('Delhi', 'Delhi'),
('Jaipur', 'Rajasthan'),
('Ahmedabad', 'Gujarat'),
('Bengaluru', 'Karnataka'),
('Hyderabad', 'Telangana'),
('Chennai', 'Tamil Nadu'),
('Kolkata', 'West Bengal');

-- ============================================================================
-- 6. Seed Real Pickup/Drop Stations (Railway Station, Bus Stand, Airport, Hubs)
-- ============================================================================

-- Indore
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Indore Junction Railway Station' FROM cities WHERE name = 'Indore'
UNION ALL SELECT id, 'Sarwate Bus Stand' FROM cities WHERE name = 'Indore'
UNION ALL SELECT id, 'Devi Ahilya Bai Holkar Airport' FROM cities WHERE name = 'Indore'
UNION ALL SELECT id, 'Vijay Nagar Square' FROM cities WHERE name = 'Indore';

-- Bhopal
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Bhopal Junction Railway Station' FROM cities WHERE name = 'Bhopal'
UNION ALL SELECT id, 'Rani Kamalapati Railway Station' FROM cities WHERE name = 'Bhopal'
UNION ALL SELECT id, 'ISBT Bhopal (Habibganj)' FROM cities WHERE name = 'Bhopal'
UNION ALL SELECT id, 'Raja Bhoj Airport' FROM cities WHERE name = 'Bhopal';

-- Ujjain
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Ujjain Junction Railway Station' FROM cities WHERE name = 'Ujjain'
UNION ALL SELECT id, 'Nanakheda Bus Stand' FROM cities WHERE name = 'Ujjain'
UNION ALL SELECT id, 'Dewas Gate Bus Stand' FROM cities WHERE name = 'Ujjain';

-- Dewas
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Dewas Junction Railway Station' FROM cities WHERE name = 'Dewas'
UNION ALL SELECT id, 'Dewas Bus Stand (Ujjain Road)' FROM cities WHERE name = 'Dewas'
UNION ALL SELECT id, 'Vikas Nagar Square' FROM cities WHERE name = 'Dewas';

-- Gwalior
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Gwalior Junction Railway Station' FROM cities WHERE name = 'Gwalior'
UNION ALL SELECT id, 'Gwalior ISBT Bus Stand' FROM cities WHERE name = 'Gwalior'
UNION ALL SELECT id, 'Rajmata Vijaya Raje Scindia Airport' FROM cities WHERE name = 'Gwalior';

-- Jabalpur
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Jabalpur Junction Railway Station' FROM cities WHERE name = 'Jabalpur'
UNION ALL SELECT id, 'ISBT Jabalpur (Deendayal Chowk)' FROM cities WHERE name = 'Jabalpur'
UNION ALL SELECT id, 'Jabalpur Airport (Dumna)' FROM cities WHERE name = 'Jabalpur';

-- Mumbai
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Chhatrapati Shivaji Maharaj Terminus (CSMT)' FROM cities WHERE name = 'Mumbai'
UNION ALL SELECT id, 'Dadar Railway Station' FROM cities WHERE name = 'Mumbai'
UNION ALL SELECT id, 'Borivali Bus Stand (Nancy Colony)' FROM cities WHERE name = 'Mumbai'
UNION ALL SELECT id, 'Chhatrapati Shivaji Maharaj International Airport' FROM cities WHERE name = 'Mumbai';

-- Pune
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Pune Junction Railway Station' FROM cities WHERE name = 'Pune'
UNION ALL SELECT id, 'Swargate Bus Stand' FROM cities WHERE name = 'Pune'
UNION ALL SELECT id, 'Shivajinagar Bus Stand' FROM cities WHERE name = 'Pune'
UNION ALL SELECT id, 'Pune International Airport (Lohegaon)' FROM cities WHERE name = 'Pune';

-- Delhi
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'New Delhi Railway Station' FROM cities WHERE name = 'Delhi'
UNION ALL SELECT id, 'Kashmere Gate ISBT' FROM cities WHERE name = 'Delhi'
UNION ALL SELECT id, 'Anand Vihar ISBT' FROM cities WHERE name = 'Delhi'
UNION ALL SELECT id, 'Indira Gandhi International Airport' FROM cities WHERE name = 'Delhi';

-- Jaipur
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Jaipur Junction Railway Station' FROM cities WHERE name = 'Jaipur'
UNION ALL SELECT id, 'Sindhi Camp Bus Stand' FROM cities WHERE name = 'Jaipur'
UNION ALL SELECT id, 'Jaipur International Airport' FROM cities WHERE name = 'Jaipur';

-- Ahmedabad
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Ahmedabad Junction (Kalupur) Railway Station' FROM cities WHERE name = 'Ahmedabad'
UNION ALL SELECT id, 'Gita Mandir Bus Stand' FROM cities WHERE name = 'Ahmedabad'
UNION ALL SELECT id, 'Sardar Vallabhbhai Patel International Airport' FROM cities WHERE name = 'Ahmedabad';

-- Bengaluru
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'KSR Bengaluru City Railway Station' FROM cities WHERE name = 'Bengaluru'
UNION ALL SELECT id, 'Kempegowda Bus Station (Majestic)' FROM cities WHERE name = 'Bengaluru'
UNION ALL SELECT id, 'Kempegowda International Airport' FROM cities WHERE name = 'Bengaluru';

-- Hyderabad
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Secunderabad Junction Railway Station' FROM cities WHERE name = 'Hyderabad'
UNION ALL SELECT id, 'Mahatma Gandhi Bus Station (MGBS)' FROM cities WHERE name = 'Hyderabad'
UNION ALL SELECT id, 'Rajiv Gandhi International Airport' FROM cities WHERE name = 'Hyderabad';

-- Chennai
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'MGR Chennai Central Railway Station' FROM cities WHERE name = 'Chennai'
UNION ALL SELECT id, 'CMBT Bus Terminus (Koyambedu)' FROM cities WHERE name = 'Chennai'
UNION ALL SELECT id, 'Chennai International Airport' FROM cities WHERE name = 'Chennai';

-- Kolkata
INSERT IGNORE INTO stations (city_id, name)
SELECT id, 'Howrah Junction Railway Station' FROM cities WHERE name = 'Kolkata'
UNION ALL SELECT id, 'Esplanade Bus Terminus' FROM cities WHERE name = 'Kolkata'
UNION ALL SELECT id, 'Netaji Subhas Chandra Bose International Airport' FROM cities WHERE name = 'Kolkata';
