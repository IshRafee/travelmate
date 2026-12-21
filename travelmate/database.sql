CREATE DATABASE IF NOT EXISTS travelmate CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE travelmate;
SET FOREIGN_KEY_CHECKS=0;
DROP TABLE IF EXISTS notifications, wishlists, trips, reviews, payments, bookings, package_days, packages, transportation, guide_availability, tour_guides, restaurant_menus, restaurants, attractions, hotel_rooms, hotels, emergency_contacts, destinations, users;
SET FOREIGN_KEY_CHECKS=1;

CREATE TABLE users(
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL, email VARCHAR(150) NOT NULL UNIQUE,
 phone VARCHAR(20) NOT NULL, password VARCHAR(255) NOT NULL, role ENUM('user','guide','admin') NOT NULL DEFAULT 'user',
 avatar VARCHAR(255) NULL, status ENUM('active','blocked') NOT NULL DEFAULT 'active', created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;
CREATE TABLE destinations(
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(120) NOT NULL, division VARCHAR(60) NOT NULL, city VARCHAR(80) NOT NULL,
 description TEXT, latitude DECIMAL(10,7) NOT NULL, longitude DECIMAL(10,7) NOT NULL, image_url VARCHAR(255) NULL,
 best_time VARCHAR(100), activities VARCHAR(255), popularity INT NOT NULL DEFAULT 50, avg_daily_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
 INDEX(division), INDEX(popularity)
) ENGINE=InnoDB;
CREATE TABLE hotels(
 id INT AUTO_INCREMENT PRIMARY KEY, destination_id INT NOT NULL, name VARCHAR(150) NOT NULL, address VARCHAR(255), description TEXT,
 phone VARCHAR(30), email VARCHAR(120), amenities VARCHAR(255), star TINYINT NOT NULL DEFAULT 3,
 latitude DECIMAL(10,7), longitude DECIMAL(10,7), image_url VARCHAR(255) NULL,
 FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE hotel_rooms(
 id INT AUTO_INCREMENT PRIMARY KEY, hotel_id INT NOT NULL, type VARCHAR(80) NOT NULL, price DECIMAL(10,2) NOT NULL,
 capacity TINYINT NOT NULL DEFAULT 2, total_rooms INT NOT NULL DEFAULT 5,
 FOREIGN KEY(hotel_id) REFERENCES hotels(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE attractions(
 id INT AUTO_INCREMENT PRIMARY KEY, destination_id INT NOT NULL, name VARCHAR(150) NOT NULL,
 category ENUM('adventure','nature','historical','beach','cultural') NOT NULL DEFAULT 'nature',
 location VARCHAR(200), description TEXT, entry_fee DECIMAL(10,2) NOT NULL DEFAULT 0,
 latitude DECIMAL(10,7), longitude DECIMAL(10,7), image_url VARCHAR(255) NULL,
 FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE, INDEX(category)
) ENGINE=InnoDB;
CREATE TABLE restaurants(
 id INT AUTO_INCREMENT PRIMARY KEY, destination_id INT NOT NULL, name VARCHAR(150) NOT NULL, address VARCHAR(255),
 cuisine VARCHAR(60), price_range ENUM('budget','mid','high') NOT NULL DEFAULT 'mid', avg_cost DECIMAL(10,2) NOT NULL DEFAULT 0,
 phone VARCHAR(30), description TEXT, latitude DECIMAL(10,7), longitude DECIMAL(10,7), image_url VARCHAR(255) NULL,
 FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE, INDEX(cuisine)
) ENGINE=InnoDB;
CREATE TABLE restaurant_menus(
 id INT AUTO_INCREMENT PRIMARY KEY, restaurant_id INT NOT NULL, item VARCHAR(120) NOT NULL, price DECIMAL(10,2) NOT NULL, description VARCHAR(255),
 FOREIGN KEY(restaurant_id) REFERENCES restaurants(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE tour_guides(
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NULL, destination_id INT NOT NULL, name VARCHAR(100) NOT NULL, phone VARCHAR(30), email VARCHAR(120),
 languages VARCHAR(150), experience_years INT NOT NULL DEFAULT 0, daily_charge DECIMAL(10,2) NOT NULL DEFAULT 0, bio TEXT,
 available TINYINT(1) NOT NULL DEFAULT 1, image_url VARCHAR(255) NULL,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE SET NULL, FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE guide_availability(
 id INT AUTO_INCREMENT PRIMARY KEY, guide_id INT NOT NULL, date_from DATE NOT NULL, date_to DATE NOT NULL,
 status ENUM('available','unavailable') NOT NULL DEFAULT 'unavailable',
 FOREIGN KEY(guide_id) REFERENCES tour_guides(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE transportation(
 id INT AUTO_INCREMENT PRIMARY KEY, provider VARCHAR(120) NOT NULL, type ENUM('bus','train','air','car_rental','ferry') NOT NULL,
 from_place VARCHAR(100) NOT NULL, to_place VARCHAR(100) NOT NULL, to_destination_id INT NULL,
 from_lat DECIMAL(10,7), from_lng DECIMAL(10,7), departure_time TIME, arrival_time TIME,
 price DECIMAL(10,2) NOT NULL, seats_available INT NULL, phone VARCHAR(30), description VARCHAR(255), image_url VARCHAR(255) NULL,
 FOREIGN KEY(to_destination_id) REFERENCES destinations(id) ON DELETE SET NULL, INDEX(type), INDEX(from_place)
) ENGINE=InnoDB;
CREATE TABLE packages(
 id INT AUTO_INCREMENT PRIMARY KEY, name VARCHAR(150) NOT NULL, destination_id INT NULL, country VARCHAR(60) NOT NULL DEFAULT 'Bangladesh',
 scope ENUM('domestic','international') NOT NULL DEFAULT 'domestic', category VARCHAR(40) NOT NULL DEFAULT 'nature',
 description TEXT, days TINYINT NOT NULL, nights TINYINT NOT NULL, price_per_person DECIMAL(10,2) NOT NULL,
 accommodation VARCHAR(255), transportation VARCHAR(255), meals VARCHAR(255), inclusions TEXT, exclusions TEXT, cancellation_policy TEXT,
 guide_id INT NULL, image_url VARCHAR(255) NULL,
 FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE SET NULL, FOREIGN KEY(guide_id) REFERENCES tour_guides(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE package_days(
 id INT AUTO_INCREMENT PRIMARY KEY, package_id INT NOT NULL, day_no TINYINT NOT NULL, title VARCHAR(150) NOT NULL, details TEXT,
 FOREIGN KEY(package_id) REFERENCES packages(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE bookings(
 id INT AUTO_INCREMENT PRIMARY KEY, booking_ref VARCHAR(20) NOT NULL UNIQUE, user_id INT NOT NULL,
 service_type ENUM('hotel','transport','guide','package') NOT NULL, service_id INT NOT NULL, room_id INT NULL,
 booking_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP, travel_date DATE NOT NULL, end_date DATE NOT NULL, travelers INT NOT NULL DEFAULT 1,
 total_amount DECIMAL(12,2) NOT NULL, status ENUM('pending','confirmed','cancelled','completed') NOT NULL DEFAULT 'pending',
 payment_status ENUM('unpaid','pending','partial','paid','refund_requested','refunded') NOT NULL DEFAULT 'unpaid',
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, INDEX(service_type,service_id), INDEX(status)
) ENGINE=InnoDB;
CREATE TABLE payments(
 id INT AUTO_INCREMENT PRIMARY KEY, booking_id INT NOT NULL, user_id INT NOT NULL, amount DECIMAL(12,2) NOT NULL,
 method ENUM('cash','bank_transfer','mobile_banking') NOT NULL DEFAULT 'cash', reference VARCHAR(40) NOT NULL UNIQUE, note VARCHAR(255),
 status ENUM('pending','verified','rejected','cancelled','refunded') NOT NULL DEFAULT 'pending',
 refund_status ENUM('none','requested','processed','not_eligible') NOT NULL DEFAULT 'none', refund_amount DECIMAL(12,2) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, verified_by INT NULL, verified_at DATETIME NULL,
 FOREIGN KEY(booking_id) REFERENCES bookings(id) ON DELETE CASCADE, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE reviews(
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, target_type ENUM('destination','hotel','restaurant','attraction','guide','package') NOT NULL,
 target_id INT NOT NULL, rating TINYINT NOT NULL, comment TEXT NOT NULL, status ENUM('visible','hidden') NOT NULL DEFAULT 'visible',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, UNIQUE KEY one_review(user_id,target_type,target_id), INDEX(target_type,target_id),
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE trips(
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, title VARCHAR(150) NOT NULL, destination_id INT NULL, start_date DATE NULL,
 travelers INT NOT NULL DEFAULT 1, budget DECIMAL(12,2) NOT NULL DEFAULT 0, plan_json LONGTEXT NOT NULL,
 source ENUM('planner','ai') NOT NULL DEFAULT 'planner', status ENUM('saved','booked') NOT NULL DEFAULT 'saved',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE SET NULL
) ENGINE=InnoDB;
CREATE TABLE wishlists(
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, target_type VARCHAR(20) NOT NULL, target_id INT NOT NULL,
 UNIQUE KEY one_fav(user_id,target_type,target_id), FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE notifications(
 id INT AUTO_INCREMENT PRIMARY KEY, user_id INT NOT NULL, message VARCHAR(255) NOT NULL, is_read TINYINT(1) NOT NULL DEFAULT 0,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP, FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB;
CREATE TABLE emergency_contacts(
 id INT AUTO_INCREMENT PRIMARY KEY, destination_id INT NULL, category ENUM('national','hospital','police','pharmacy','transport','embassy') NOT NULL,
 name VARCHAR(150) NOT NULL, phone VARCHAR(40), address VARCHAR(255), latitude DECIMAL(10,7), longitude DECIMAL(10,7), verified_on DATE NULL,
 FOREIGN KEY(destination_id) REFERENCES destinations(id) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ===== SAMPLE DATA (names/prices/coordinates are illustrative: verify and edit from the admin panel) =====
INSERT INTO destinations(name,division,city,description,latitude,longitude,best_time,activities,popularity,avg_daily_cost) VALUES
('Cox''s Bazar','Chattogram','Cox''s Bazar','Home of one of the longest natural sea beaches in the world, with sunsets, seafood and hill-sea drives.',21.4272,92.0058,'November to March','Beach walks,Surfing,Seafood,Sunset watching',98,4500),
('Sundarbans','Khulna','Khulna','The largest mangrove forest in the world and a UNESCO World Heritage Site, home of the Royal Bengal tiger.',22.2500,89.6000,'November to February','Boat safari,Wildlife spotting,Bird watching',90,5500),
('Sylhet','Sylhet','Sylhet','Land of tea gardens, rolling hills, swamp forests and clear-water streams near the Meghalaya border.',24.8949,91.8687,'October to March','Tea garden walks,Boat rides,Waterfalls',92,3800),
('Bandarban','Chattogram','Bandarban','Bangladesh''s hill district: misty peaks, tribal culture, waterfalls and trekking trails.',22.1953,92.2184,'October to March','Trekking,Jeep rides,Tribal village visits',88,4200),
('Rangamati','Chattogram','Rangamati','The lake district around Kaptai Lake with hanging bridges, boat rides and tribal handicrafts.',22.6372,92.2011,'October to March','Boat rides,Handicraft shopping,Waterfalls',82,3600),
('Saint Martin''s Island','Chattogram','Teknaf','The only coral island of Bangladesh in the Bay of Bengal: clear water, coconut palms and quiet beaches.',20.6276,92.3220,'November to February','Snorkelling,Beach walks,Seafood',91,5200),
('Kuakata','Barishal','Patuakhali','A rare beach where you can watch both sunrise and sunset over the sea.',21.8167,90.1167,'November to March','Sunrise viewing,Beach walks,Local fishing villages',78,3500),
('Srimangal','Sylhet','Moulvibazar','The tea capital of Bangladesh with seven-layer tea, rainforest trails and lakes.',24.3065,91.7296,'October to March','Tea tasting,Rainforest trekking,Cycling',80,3200),
('Dhaka','Dhaka','Dhaka','The vibrant capital: Mughal-era forts, Old Dhaka street food, river life and modern architecture.',23.8103,90.4125,'November to February','Heritage walks,Street food,River boats',85,4000),
('Bagerhat','Khulna','Bagerhat','A historic mosque city founded in the 15th century, a UNESCO World Heritage Site.',22.6602,89.7856,'November to February','Heritage tours,Photography',70,2800),
('Sajek Valley','Chattogram','Baghaichhari','A cloud-touching hill valley in Rangamati district with tribal villages and sunrise views.',23.3817,92.2933,'October to February','Cloud watching,Village visits,Jeep ride',89,4500),
('Paharpur','Rajshahi','Naogaon','Site of Somapura Mahavihara, one of the largest Buddhist monasteries south of the Himalayas (UNESCO).',25.0314,88.9768,'November to February','Archaeology tour,Museum visit',60,2500);

INSERT INTO hotels(destination_id,name,address,description,phone,email,amenities,star,latitude,longitude) VALUES
(1,'Sea Breeze Resort','Kolatoli, Cox''s Bazar','Beachfront resort with sea-view rooms.','01700-000101','info@seabreeze.example','Wi-Fi,AC,Pool,Breakfast',4,21.4330,91.9770),
(1,'Laboni Budget Inn','Laboni Point, Cox''s Bazar','Simple, clean rooms five minutes from the beach.','01700-000102','laboni@example.com','Wi-Fi,AC',2,21.4260,91.9800),
(1,'Bay View Grand','Marine Drive, Cox''s Bazar','Five-star property with spa and private beach access.','01700-000103','stay@bayview.example','Wi-Fi,AC,Pool,Spa,Restaurant',5,21.4400,91.9740),
(2,'Mangrove Eco Lodge','Khulna city','Comfortable base for Sundarbans boat trips.','01700-000104','eco@mangrove.example','Wi-Fi,AC,Breakfast',3,22.8456,89.5403),
(3,'Green Valley Hotel','Zindabazar, Sylhet','Central hotel close to the city sights.','01700-000105','green@valley.example','Wi-Fi,AC,Restaurant',3,24.8990,91.8700),
(3,'Tea Hills Resort','Sylhet outskirts','Resort surrounded by tea estates.','01700-000106','tea@hills.example','Wi-Fi,AC,Pool,Garden',4,24.9200,91.9000),
(4,'Hill View Cottage','Bandarban town','Wooden cottages with hill views.','01700-000107','hill@view.example','Wi-Fi,Breakfast',2,22.1990,92.2200),
(4,'Sangu Riverside Resort','Bandarban','Riverside resort with a restaurant.','01700-000108','sangu@resort.example','Wi-Fi,AC,Restaurant',4,22.1900,92.2150),
(5,'Lake Shore Inn','Rangamati','Lakefront rooms and boat jetty.','01700-000109','lake@shore.example','Wi-Fi,AC,Breakfast',3,22.6400,92.1950),
(6,'Coral Cottage','Saint Martin''s Island','Basic beachside cottages.','01700-000110','coral@cottage.example','Fan,Breakfast',2,20.6280,92.3250),
(6,'Island Pearl Resort','Saint Martin''s Island','Seaside resort with AC rooms.','01700-000111','pearl@island.example','AC,Restaurant,Wi-Fi',3,20.6300,92.3230),
(7,'Sunrise Point Hotel','Kuakata beach','Walking distance to the sunrise viewpoint.','01700-000112','sunrise@kuakata.example','Wi-Fi,AC',3,21.8180,90.1150),
(8,'Tea Garden Retreat','Srimangal','Guesthouse inside a tea estate.','01700-000113','tea@retreat.example','Wi-Fi,Breakfast,Garden',3,24.3100,91.7300),
(9,'Capital Central Hotel','Gulshan, Dhaka','Business hotel near the airport road.','01700-000114','capital@central.example','Wi-Fi,AC,Pool,Gym,Restaurant',4,23.7800,90.4150),
(9,'Old Dhaka Guesthouse','Old Dhaka','Budget stay near Sadarghat and Lalbagh.','01700-000115','old@dhaka.example','Wi-Fi,AC',2,23.7100,90.4070),
(10,'Mosque City Lodge','Bagerhat','Small lodge near the heritage sites.','01700-000116','lodge@bagerhat.example','Fan,Breakfast',2,22.6620,89.7850),
(11,'Cloud Nine Cottage','Sajek Valley','Hilltop cottages facing the clouds.','01700-000117','cloud@sajek.example','Breakfast,Mountain view',2,23.3830,92.2940);

INSERT INTO hotel_rooms(hotel_id,type,price,capacity,total_rooms) SELECT id,'Standard Double',CASE star WHEN 2 THEN 2200 WHEN 3 THEN 3800 WHEN 4 THEN 6500 WHEN 5 THEN 12000 ELSE 1500 END,2,10 FROM hotels;
INSERT INTO hotel_rooms(hotel_id,type,price,capacity,total_rooms) SELECT id,'Family Suite',ROUND(CASE star WHEN 2 THEN 2200 WHEN 3 THEN 3800 WHEN 4 THEN 6500 WHEN 5 THEN 12000 ELSE 1500 END*1.8,-1),4,4 FROM hotels;

INSERT INTO attractions(destination_id,name,category,location,description,entry_fee,latitude,longitude) VALUES
(1,'Cox''s Bazar Sea Beach','beach','Laboni Point','The main long sandy beach, best at sunset.',0,21.4272,91.9791),
(1,'Inani Beach','beach','Ukhiya','Quieter beach with coral stones, south of town.',0,21.2150,92.0230),
(1,'Himchari National Park','nature','Himchari','Hill forest with a waterfall and sea viewpoint.',50,21.3640,92.0300),
(1,'Ramu Buddhist Temples','cultural','Ramu','Colourful Buddhist monasteries and a large Buddha statue.',0,21.4390,92.0850),
(2,'Karamjal Wildlife Centre','nature','Karamjal','Crocodile breeding centre and deer park at the forest edge.',150,22.4130,89.6220),
(2,'Kotka Beach','nature','Kotka','Remote beach and deer habitat reached by boat.',200,21.8000,89.8000),
(2,'Hiron Point (Nilkamal)','adventure','Hiron Point','Deep-forest boat trip, a good place for wildlife spotting.',250,21.8167,89.4667),
(3,'Ratargul Swamp Forest','nature','Gowainghat','Freshwater swamp forest explored by small boats.',100,24.9996,91.9350),
(3,'Jaflong','nature','Gowainghat','Stone-collecting rivers, Khasi hills and tea stalls on the border.',20,25.1647,92.0167),
(3,'Shah Jalal Dargah','cultural','Sylhet city','Famed shrine and cultural landmark of Sylhet.',0,24.8999,91.8715),
(3,'Lalakhal','nature','Jaintapur','Blue-green river famed for boat rides.',50,24.9690,92.0000),
(4,'Nilgiri Hills','adventure','Thanchi road','High viewpoint above the clouds.',100,21.9640,92.3820),
(4,'Buddha Dhatu Jadi (Golden Temple)','cultural','Balaghata','The biggest Theravada Buddhist temple in the country.',0,22.1630,92.2430),
(4,'Nafakhum Waterfall','adventure','Remakri','One of the largest waterfalls by volume, reached via trekking.',150,21.6000,92.4000),
(5,'Hanging Bridge','nature','Rangamati town','Iconic suspension bridge across Kaptai Lake.',30,22.6340,92.1990),
(5,'Kaptai Lake Boat Ride','nature','Kaptai Lake','Boat trip around the largest man-made lake.',500,22.5900,92.2200),
(5,'Shuvolong Waterfall','nature','Shuvolong','Cascade en route to Kaptai Lake.',50,22.5500,92.2800),
(6,'Chera Dia','beach','South tip','Rocky coral islet reachable at low tide.',0,20.6000,92.3300),
(6,'Coral Beach Walk','beach','Main beach','Evening walk along the palm-fringed shore.',0,20.6270,92.3220),
(7,'Kuakata Sea Beach','beach','Kuakata','Sunrise and sunset over the same sea.',0,21.8167,90.1167),
(7,'Rakhine Buddhist Temple','cultural','Kuakata','Temple and Rakhine village life.',0,21.8130,90.1180),
(7,'Gangamati Reserve Forest','nature','Kuakata','Coastal forest strip along the beach.',0,21.8000,90.1000),
(8,'Lawachara National Park','nature','Kamalganj','Rainforest trails with gibbons and hoolock calls.',100,24.3236,91.7847),
(8,'Tea Estate Walk','nature','Srimangal','Walk among the tea bushes and taste seven-layer tea.',0,24.3000,91.7400),
(8,'Madhabpur Lake','nature','Madhabpur','Peaceful lake in the tea estate.',30,24.3800,91.7600),
(9,'Lalbagh Fort','historical','Old Dhaka','17th-century Mughal fort complex.',20,23.7186,90.3882),
(9,'Ahsan Manzil','historical','Old Dhaka','The pink palace by the Buriganga river.',50,23.7086,90.4058),
(9,'Sadarghat Boat Ride','cultural','Sadarghat','River boats on the Buriganga at sunset.',100,23.7100,90.4070),
(9,'National Parliament House','cultural','Sher-e-Bangla Nagar','Iconic architecture by Louis Kahn.',0,23.7625,90.3780),
(10,'Sixty Dome Mosque','historical','Bagerhat','15th-century mosque with 77 domes.',40,22.6742,89.7427),
(10,'Khan Jahan Ali Tomb','historical','Bagerhat','Mausoleum of the founder of the mosque city.',20,22.6700,89.7500),
(11,'Sajek Hill Viewpoint','nature','Sajek','Cloud and sunrise viewpoint.',50,23.3817,92.2933),
(11,'Konglak Hill','adventure','Sajek','Short hike to a high peak with panoramic views.',50,23.3700,92.2800),
(12,'Somapura Mahavihara','historical','Paharpur','Ruins of an 8th-century Buddhist monastery (UNESCO).',100,25.0314,88.9768);

INSERT INTO restaurants(destination_id,name,address,cuisine,price_range,avg_cost,phone,description,latitude,longitude) VALUES
(1,'Sea Pearl Seafood','Kolatoli, Cox''s Bazar','Seafood','mid',650,'01700-000201','Fresh fish, crab and prawns near the beach.',21.4300,91.9780),
(1,'Laboni Biriyani House','Laboni Point','Bangladeshi','budget',250,'01700-000202','Biriyani and fish curry.',21.4265,91.9795),
(2,'Khulna River Cafe','Khulna','Bangladeshi','budget',300,'01700-000203','River fish and home-style meals.',22.8450,89.5420),
(3,'Sylheti Shatkora Kitchen','Zindabazar, Sylhet','Sylheti','mid',450,'01700-000204','Shatkora beef and traditional Sylheti dishes.',24.8990,91.8710),
(3,'Seven Colour Tea Corner','Sylhet','Cafe','budget',150,'01700-000205','Tea and snacks.',24.8950,91.8700),
(4,'Hill Tribe Bamboo Kitchen','Bandarban','Tribal','mid',400,'01700-000206','Bamboo chicken and hill rice.',22.1960,92.2190),
(5,'Lakeside Fish House','Rangamati','Bangladeshi','budget',300,'01700-000207','Freshwater fish from Kaptai Lake.',22.6390,92.1980),
(6,'Island Grill','Saint Martin''s Island','Seafood','mid',550,'01700-000208','Grilled fish and lobster on the beach.',20.6285,92.3245),
(7,'Kuakata Hilsa Point','Kuakata','Bangladeshi','mid',400,'01700-000209','Hilsa and sea fish.',21.8170,90.1160),
(8,'Seven Layer Tea House','Srimangal','Cafe','budget',200,'01700-000210','Famous layered tea.',24.3070,91.7300),
(9,'Old Dhaka Kacchi Ghar','Old Dhaka','Bangladeshi','budget',350,'01700-000211','Kacchi biriyani and bakarkhani.',23.7105,90.4090),
(9,'Gulshan Fusion Dining','Gulshan, Dhaka','Continental','high',1100,'01700-000212','Fine dining with international menu.',23.7810,90.4150),
(10,'Bagerhat Mishti Ghar','Bagerhat','Sweets','budget',150,'01700-000213','Local sweets and snacks.',22.6610,89.7860),
(11,'Sajek Cloud Cafe','Sajek','Tribal','mid',350,'01700-000214','Hill cuisine with a view.',23.3825,92.2935),
(12,'Paharpur Local Mess','Paharpur','Bangladeshi','budget',200,'01700-000215','Rice, dal and village curries.',25.0300,88.9780);

INSERT INTO restaurant_menus(restaurant_id,item,price,description) VALUES
(1,'Grilled Red Snapper',900,'Whole fish, charcoal-grilled'),(1,'Prawn Malai Curry',850,'With steamed rice'),(1,'Crab Masala',950,'Spicy local-style crab'),
(2,'Chicken Biriyani',250,'Single plate'),(2,'Beef Tehari',230,'Plate'),(2,'Mixed Vegetables',120,'Side dish'),
(4,'Shatkora Beef',420,'Sylheti citrus beef'),(4,'Akhni Pulao',380,'Rice with meat'),(4,'Bhorta Platter',220,'Assorted mashed vegetables'),
(8,'Grilled Lobster',1500,'Seasonal'),(8,'Coconut Fish Curry',600,'Island style'),
(11,'Kacchi Biriyani',380,'Mutton and fragrant rice'),(11,'Bakarkhani',40,'Traditional bread');

INSERT INTO tour_guides(destination_id,name,phone,email,languages,experience_years,daily_charge,bio,available) VALUES
(1,'Rahim Uddin','01700-000301','rahim@guide.example','Bangla,English',8,2500,'Cox''s Bazar local who covers beaches and Himchari.',1),
(2,'Kamal Hossain','01700-000302','kamal@guide.example','Bangla,English',12,3500,'Boat guide and wildlife spotter for the Sundarbans.',1),
(3,'Nasrin Akter','01700-000303','nasrin@guide.example','Bangla,English,Hindi',6,2200,'Guide for tea gardens and Jaflong.',1),
(4,'Thoai Marma','01700-000304','thoai@guide.example','Bangla,Marma,English',9,3000,'Trekking guide for Bandarban hills.',1),
(5,'Shuvo Chakma','01700-000305','shuvo@guide.example','Bangla,Chakma,English',7,2500,'Rangamati lake and village guide.',1),
(6,'Jahid Hasan','01700-000306','jahid@guide.example','Bangla,English',5,2000,'Island guide and snorkelling helper.',1),
(9,'Farhan Ahmed','01700-000307','farhan@guide.example','Bangla,English,Hindi',10,2800,'Old Dhaka heritage walks.',1),
(11,'Pyaing Tripura','01700-000308','pyaing@guide.example','Bangla,English',4,2600,'Sajek hills and village guide.',1);

INSERT INTO transportation(provider,type,from_place,to_place,to_destination_id,from_lat,from_lng,departure_time,arrival_time,price,seats_available,phone,description) VALUES
('Sagar Express Coach','bus','Dhaka','Cox''s Bazar',1,23.7300,90.4200,'22:00','06:00',1800,30,'01700-000401','Overnight AC coach'),
('SkyBengal Air','air','Dhaka','Cox''s Bazar',1,23.8433,90.3978,'07:30','08:40',7500,40,'01700-000402','Daily flight (sample)'),
('Cox''s Car Hire','car_rental','Cox''s Bazar','Cox''s Bazar (local)',1,21.4272,92.0058,'08:00','20:00',4500,NULL,'01700-000403','Car with driver per day'),
('Eastern Rail Intercity','train','Dhaka','Sylhet',3,23.7300,90.4260,'06:20','12:30',700,120,'01700-000404','Day intercity train'),
('Surma Line Coach','bus','Dhaka','Sylhet',3,23.7300,90.4200,'22:30','05:00',900,28,'01700-000405','Overnight AC coach'),
('Hill Rider Transport','bus','Dhaka','Bandarban',4,23.7300,90.4200,'21:30','05:30',1300,25,'01700-000406','Overnight coach'),
('Lake City Coach','bus','Dhaka','Rangamati',5,23.7300,90.4200,'22:00','06:00',1100,25,'01700-000407','Overnight coach'),
('Kuakata Express','bus','Dhaka','Kuakata',7,23.7300,90.4200,'21:00','06:30',1200,30,'01700-000408','Overnight coach via Barishal'),
('Tea Valley Train','train','Dhaka','Srimangal',8,23.7300,90.4260,'06:40','11:20',600,150,'01700-000409','Day train'),
('Khulna Mail Coach','bus','Dhaka','Khulna',2,23.7300,90.4200,'22:00','05:30',1000,30,'01700-000410','Gateway for Sundarbans trips'),
('Bagerhat Line','bus','Dhaka','Bagerhat',10,23.7300,90.4200,'22:00','05:30',1000,30,'01700-000411','Overnight coach'),
('Teknaf Line','bus','Dhaka','Teknaf (for Saint Martin''s)',6,23.7300,90.4200,'20:00','07:00',2000,28,'01700-000412','Coach to the ferry terminal'),
('Island Ferry Co','ferry','Teknaf','Saint Martin''s Island',6,20.8640,92.2980,'09:00','11:30',1500,150,'01700-000413','Seasonal ferry (check schedule)'),
('Sajek Connect','bus','Dhaka','Sajek Valley',11,23.7300,90.4200,'22:00','06:00',1500,28,'01700-000414','Coach to Khagrachhari road'),
('Chander Gari Jeep','car_rental','Baghaichhari','Sajek Valley',11,23.3500,92.2700,'08:00','10:00',7000,NULL,'01700-000415','Jeep per trip'),
('Northern Coach','bus','Dhaka','Paharpur',12,23.7300,90.4200,'22:30','05:30',900,30,'01700-000416','Overnight coach'),
('Dhaka City Cabs','car_rental','Dhaka','Dhaka (local)',9,23.8103,90.4125,'08:00','20:00',3500,NULL,'01700-000417','Car with driver per day');

INSERT INTO packages(name,destination_id,country,scope,category,description,days,nights,price_per_person,accommodation,transportation,meals,inclusions,exclusions,cancellation_policy) VALUES
('Cox''s Bazar Beach Escape',1,'Bangladesh','domestic','beach','Three days of sea, sunsets and seafood.',3,2,9500,'2 nights, 3-star beachside hotel (twin sharing)','AC bus from Dhaka and local transfers','Breakfast daily, 1 seafood dinner','Hotel, transfers, breakfast, Himchari tour','Lunch, personal expenses','Free cancellation 7+ days before departure, 50% refund 3-6 days, no refund within 3 days.'),
('Sundarbans Mangrove Adventure',2,'Bangladesh','domestic','nature','Boat-based exploration of the mangrove forest.',3,2,14500,'Boat cabin and Khulna hotel','Coach to Khulna and chartered boat','All meals on boat','Forest permits, boat, guide, meals','Camera fees, tips','Free cancellation 7+ days before departure, 50% refund 3-6 days, no refund within 3 days.'),
('Sylhet Tea and Waterfalls',3,'Bangladesh','domestic','nature','Tea gardens, Ratargul and Jaflong in one trip.',3,2,8500,'2 nights, 3-star hotel','Train from Dhaka and local car','Breakfast daily','Hotel, local car, Ratargul boat','Lunch and dinner','Free cancellation 7+ days before departure, 50% refund 3-6 days, no refund within 3 days.'),
('Bandarban Hill Trek',4,'Bangladesh','domestic','adventure','Hill views, tribal villages and a waterfall trek.',4,3,12500,'Hill cottages','Coach and jeep','Breakfast and dinner','Guide, permits, jeep, stay','Lunch, porters','Free cancellation 7+ days before departure, 50% refund 3-6 days, no refund within 3 days.'),
('Saint Martin''s Island Getaway',6,'Bangladesh','domestic','beach','Coral island weekend with ferry crossing.',3,2,11500,'Beachside cottage','Coach to Teknaf and ferry','Breakfast daily','Ferry, stay, guide','Seafood dinners','Free cancellation 7+ days before departure, 50% refund 3-6 days, no refund within 3 days.'),
('Heritage of Dhaka and Bagerhat',9,'Bangladesh','domestic','historical','Mughal Dhaka and the mosque city of Bagerhat.',4,3,10500,'3-star hotels','Coach and local car','Breakfast daily','Entry fees, guide, hotels','Lunch and dinner','Free cancellation 7+ days before departure, 50% refund 3-6 days, no refund within 3 days.'),
('Kathmandu Highlights (sample)',NULL,'Nepal','international','cultural','Sample international package: temples and old squares of Kathmandu.',5,4,45000,'4 nights, 3-star hotel','Return flights Dhaka-Kathmandu','Breakfast daily','Flights, hotel, city tour','Visa, lunch and dinner','Free cancellation 14+ days before departure, 50% refund 7-13 days, no refund within 7 days.');

INSERT INTO package_days(package_id,day_no,title,details) VALUES
(1,1,'Arrival and beach sunset','Check in, relax, sunset at Laboni beach.'),(1,2,'Himchari and Inani','Morning at Himchari, afternoon at Inani Beach.'),(1,3,'Ramu and return','Visit Ramu temples then depart.'),
(3,1,'Arrival and Sylhet city','Shah Jalal Dargah, local tea.'),(3,2,'Ratargul and Jaflong','Swamp forest boat ride then Jaflong.'),(3,3,'Tea estate and return','Tea garden walk then depart.'),
(5,1,'Journey to Teknaf','Overnight coach, ferry to the island.'),(5,2,'Island day','Beach walk, Chera Dia at low tide.'),(5,3,'Return','Morning ferry and journey back.'),
(4,1,'Arrival','Check-in and Golden Temple.'),(4,2,'Nilgiri','Sunrise and viewpoint.'),(4,3,'Nafakhum trek','Guided trek to the waterfall.'),(4,4,'Return','Breakfast and depart.');

INSERT INTO emergency_contacts(destination_id,category,name,phone,address,latitude,longitude) VALUES
(NULL,'national','National Emergency Service (Police, Fire, Ambulance)','999','Nationwide',NULL,NULL),
(NULL,'national','Fire Service and Civil Defence','16163','Nationwide',NULL,NULL),
(NULL,'national','Health Information Helpline (DGHS)','16263','Nationwide',NULL,NULL),
(NULL,'national','Helpline for violence against women and children','109','Nationwide',NULL,NULL),
(NULL,'embassy','United States Embassy, Dhaka',NULL,'Madani Avenue, Baridhara, Dhaka',NULL,NULL),
(NULL,'embassy','British High Commission, Dhaka',NULL,'United Nations Road, Baridhara, Dhaka',NULL,NULL),
(1,'hospital','Cox''s Bazar Sadar Hospital',NULL,'Cox''s Bazar town',21.4420,91.9760),
(1,'police','Cox''s Bazar Tourist Police (confirm contact locally)',NULL,'Near Laboni Point',21.4270,91.9800),
(1,'pharmacy','24-hour pharmacy, Kolatoli (confirm locally)',NULL,'Kolatoli',21.4320,91.9775),
(3,'hospital','MAG Osmani Medical College Hospital',NULL,'Sylhet city',24.9040,91.8570),
(3,'police','Sylhet Kotwali Police Station',NULL,'Sylhet city',24.8960,91.8720),
(9,'hospital','Dhaka Medical College Hospital',NULL,'Shahbag, Dhaka',23.7250,90.3970),
(9,'police','Dhaka Metropolitan Police (Tourist Police) - confirm contact',NULL,'Dhaka',23.7340,90.3950),
(2,'hospital','Khulna Medical College Hospital',NULL,'Khulna city',22.8130,89.5580),
(4,'hospital','Bandarban Sadar Hospital',NULL,'Bandarban town',22.1960,92.2170),
(5,'hospital','Rangamati General Hospital',NULL,'Rangamati town',22.6370,92.1990),
(6,'transport','Teknaf ferry terminal information (confirm schedule)',NULL,'Teknaf',20.8640,92.2980);

-- ===== SAMPLE PHOTOS =====
-- Local photos are bundled in assets/images so the demo does not hotlink third-party hosts.
UPDATE destinations SET image_url=CASE id
 WHEN 1 THEN 'assets/images/inani-beach.jpg'
 WHEN 2 THEN 'assets/images/hiron-point.jpg'
 WHEN 3 THEN 'assets/images/jaflong.jpg'
 WHEN 4 THEN 'assets/images/bandarban.jpg'
 WHEN 5 THEN 'assets/images/rangamati.jpg'
 WHEN 6 THEN 'assets/images/saint-martins.jpg'
 WHEN 7 THEN 'assets/images/kuakata.jpg'
 WHEN 8 THEN 'assets/images/srimangal.jpg'
 WHEN 9 THEN 'assets/images/dhaka.jpg'
 WHEN 10 THEN 'assets/images/bagerhat.jpg'
 WHEN 11 THEN 'assets/images/sajek.jpg'
 WHEN 12 THEN 'https://upload.wikimedia.org/wikipedia/commons/4/42/Paharpur_Buddhist_Bihar.jpg'
 ELSE image_url END;
UPDATE attractions a JOIN destinations d ON d.id=a.destination_id SET a.image_url=d.image_url;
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
UPDATE hotels SET image_url=CONCAT('assets/images/hotel-',MOD(id-1,4)+1,'.jpg');
UPDATE restaurants SET image_url=CONCAT('assets/images/restaurant-',MOD(id-1,4)+1,'.jpg');
UPDATE tour_guides SET image_url=NULL;
UPDATE transportation SET image_url=CASE type
 WHEN 'bus' THEN 'assets/images/transport-bus.jpg'
 WHEN 'train' THEN 'assets/images/transport-train.jpg'
 WHEN 'air' THEN 'assets/images/transport-air.jpg'
 WHEN 'ferry' THEN 'assets/images/transport-ferry.jpg'
 ELSE 'assets/images/transport-car.jpg' END;
UPDATE packages p LEFT JOIN destinations d ON d.id=p.destination_id
 SET p.image_url=COALESCE(d.image_url,'assets/images/kathmandu.jpg');
