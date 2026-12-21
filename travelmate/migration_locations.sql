-- Apply the user-provided Bangladesh location photos to an existing Travel Mate database.
-- This migration can be run independently of migration_photos.sql.
USE travelmate;

UPDATE destinations SET image_url=CASE name
 WHEN 'Cox''s Bazar' THEN 'assets/images/inani-beach.jpg'
 WHEN 'Sundarbans' THEN 'assets/images/hiron-point.jpg'
 WHEN 'Sylhet' THEN 'assets/images/jaflong.jpg'
 ELSE image_url END
WHERE name IN ('Cox''s Bazar','Sundarbans','Sylhet');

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

UPDATE packages p JOIN destinations d ON d.id=p.destination_id
SET p.image_url=d.image_url
WHERE d.name IN ('Cox''s Bazar','Sundarbans','Sylhet');
