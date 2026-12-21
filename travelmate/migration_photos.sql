-- One-time migration for an already installed Travel Mate database.
-- Run only once after taking your normal database backup. Existing custom image URLs are preserved.
USE travelmate;
ALTER TABLE bookings MODIFY service_type ENUM('hotel','transport','guide','package') NOT NULL;
ALTER TABLE transportation ADD COLUMN image_url VARCHAR(255) NULL;

UPDATE destinations SET image_url=CASE name
 WHEN 'Cox''s Bazar' THEN 'assets/images/inani-beach.jpg'
 WHEN 'Sundarbans' THEN 'assets/images/hiron-point.jpg'
 WHEN 'Sylhet' THEN 'assets/images/jaflong.jpg'
 WHEN 'Bandarban' THEN 'assets/images/bandarban.jpg'
 WHEN 'Rangamati' THEN 'assets/images/rangamati.jpg'
 WHEN 'Saint Martin''s Island' THEN 'assets/images/saint-martins.jpg'
 WHEN 'Kuakata' THEN 'assets/images/kuakata.jpg'
 WHEN 'Srimangal' THEN 'assets/images/srimangal.jpg'
 WHEN 'Dhaka' THEN 'assets/images/dhaka.jpg'
 WHEN 'Bagerhat' THEN 'assets/images/bagerhat.jpg'
 WHEN 'Sajek Valley' THEN 'assets/images/sajek.jpg'
 WHEN 'Paharpur' THEN 'https://upload.wikimedia.org/wikipedia/commons/4/42/Paharpur_Buddhist_Bihar.jpg'
 ELSE image_url END
WHERE image_url IS NULL;

UPDATE attractions a JOIN destinations d ON d.id=a.destination_id
SET a.image_url=d.image_url WHERE a.image_url IS NULL;
UPDATE attractions SET image_url=CASE name
 WHEN 'Inani Beach' THEN 'assets/images/inani-beach.jpg'
 WHEN 'Himchari National Park' THEN 'assets/images/himchari-national-park.jpg'
 WHEN 'Ramu Buddhist Temples' THEN 'assets/images/ramu-buddhist-temple.webp'
 WHEN 'Karamjal Wildlife Centre' THEN 'assets/images/karamjal.jpg'
 WHEN 'Kotka Beach' THEN 'assets/images/katka-beach.jpg'
 WHEN 'Hiron Point (Nilkamal)' THEN 'assets/images/hiron-point.jpg'
 WHEN 'Ratargul Swamp Forest' THEN 'assets/images/ratargul.jpg'
 WHEN 'Jaflong' THEN 'assets/images/jaflong.jpg'
 ELSE image_url END
WHERE name IN ('Inani Beach','Himchari National Park','Ramu Buddhist Temples','Karamjal Wildlife Centre','Kotka Beach','Hiron Point (Nilkamal)','Ratargul Swamp Forest','Jaflong');
UPDATE hotels SET image_url=CONCAT('assets/images/hotel-',MOD(id-1,4)+1,'.jpg')
WHERE image_url IS NULL;
UPDATE restaurants SET image_url=CONCAT('assets/images/restaurant-',MOD(id-1,4)+1,'.jpg')
WHERE image_url IS NULL;
UPDATE tour_guides SET image_url=NULL;
UPDATE transportation SET image_url=CASE type
 WHEN 'bus' THEN 'assets/images/transport-bus.jpg'
 WHEN 'train' THEN 'assets/images/transport-train.jpg'
 WHEN 'air' THEN 'assets/images/transport-air.jpg'
 WHEN 'ferry' THEN 'assets/images/transport-ferry.jpg'
 ELSE 'assets/images/transport-car.jpg' END
WHERE image_url IS NULL;
UPDATE packages p LEFT JOIN destinations d ON d.id=p.destination_id
SET p.image_url=COALESCE(d.image_url,'assets/images/kathmandu.jpg')
WHERE p.image_url IS NULL;
