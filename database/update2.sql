-- ============================================================================
-- Online Car Pooling System - Price Negotiation Schema Update
-- Safe to run on an existing carpool_db without dropping tables or data.
-- ============================================================================

USE carpool_db;

-- 1. Add negotiation columns and extend status ENUM on bookings
ALTER TABLE bookings
    ADD COLUMN offered_price DECIMAL(10, 2) NULL AFTER seats_booked,
    ADD COLUMN final_price DECIMAL(10, 2) NULL AFTER offered_price,
    ADD COLUMN last_offer_by ENUM('passenger', 'driver') NULL AFTER final_price,
    ADD COLUMN offer_count INT NOT NULL DEFAULT 0 AFTER last_offer_by,
    MODIFY COLUMN status ENUM('pending', 'booked', 'rejected', 'cancelled') NOT NULL DEFAULT 'booked';

-- 2. Backfill final_price for existing bookings from each ride's listed price
UPDATE bookings b
INNER JOIN rides r ON b.ride_id = r.id
SET b.final_price = r.price
WHERE b.final_price IS NULL;
