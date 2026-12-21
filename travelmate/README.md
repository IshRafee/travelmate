# Travel Mate – Bangladesh travel platform (PHP + MySQL + HTML/CSS/JS)

## Run it on XAMPP
1. Copy this folder to `C:\xampp\htdocs\Travel Mate`.
2. Start **Apache** and **MySQL** in XAMPP (PHP 8.0+).
3. Open `http://localhost/Travel%20Mate/setup.php`, enter an admin email and password. This creates the `travelmate` database, tables and sample data (you can inspect it in phpMyAdmin). **Delete `setup.php` afterwards.**
4. Open `http://localhost/Travel%20Mate/`. Admin panel: `/Travel%20Mate/admin/`.
DB credentials: `includes/bootstrap.php` (default root / empty password).
Bootstrap, Font Awesome and Leaflet load from CDNs, so the browser needs internet access.

Sample destination and listing photos are bundled in `assets/images`, with the Paharpur photo loaded from Wikimedia Commons; see `IMAGE_CREDITS.md` for sources and licenses. Hotel, restaurant and transport photos are illustrative stock images for the sample records. Tour guide photos are not displayed or accepted.

Existing databases with empty image fields display the bundled fallback photos automatically. Run `migration_locations.sql` in phpMyAdmin to apply the bundled location photos to an existing database. Run `migration_remove_guide_photos.sql` to clear old tour guide photos from an existing database. If your database was created before `transportation.image_url` was added, run `migration_photos.sql` once to enable transport image uploads; do not run it on a fresh install.

## Structure
- `includes/` bootstrap (PDO, sessions, CSRF, auth), `entities.php` (config driving listings, filters, admin CRUD), `booking.php` (transactions, availability, cancellation), `payment.php` (gateway interface + manual gateway), `planner.php` (trip engine)
- `api/` JSON endpoints (Fetch API): plan, ai, trip, review, wishlist, places
- Pages: home, `list.php?type=…`, `view.php`, `search.php`, `planner.php`, `ai.php` (Marlin AI), `budget.php`, `map.php`, `emergency.php`, `book.php`, `bookings.php`, `payment.php`, `dashboard.php`, `profile.php`, `guide/dashboard.php`, `admin/*`

## What is real vs. external
- Real and local: auth (PHP sessions, `password_hash`), all CRUD, bookings with DB transactions, manual payment tracking and refund status, reviews with completed-booking rule, dynamic ratings, trip planner, Marlin AI (rule-based, no API key needed), budget calculator.
- External: map tiles (OpenStreetMap), route lines (public OSRM demo server). No online payment gateway: add one by implementing `PaymentGateway` in `includes/payment.php`. Marlin AI can be upgraded to an LLM by replacing the parsing block in `api/ai.php`; prices must still come from the database.

## Not included from the blueprint
Travel blogs and blog comments tables, a separate guide_requests table (guide requests are `bookings` with `service_type='guide'`), and other "supported travel services". Seed prices, phone numbers, schedules and coordinates are **sample values**: verify and edit them in the admin panel.

## Security notes
Prepared statements everywhere, CSRF tokens on all forms/APIs, output escaping, upload type/size checks (uploads folder blocks PHP execution on Apache), login throttling. Delete `setup.php` after install.
