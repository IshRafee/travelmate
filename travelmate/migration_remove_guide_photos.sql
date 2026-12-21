-- Remove old sample and uploaded photo references from tour guide records.
-- Guide listings and profiles no longer display or accept photos.
USE travelmate;
UPDATE tour_guides SET image_url=NULL;
