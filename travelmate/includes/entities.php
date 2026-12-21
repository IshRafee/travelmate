<?php
/** Entity configuration: drives listing pages, filters, sorting, detail pages, map and the admin CRUD. */
$S = ['popularity' => ['Most popular', 't.popularity DESC'], 'rating' => ['Top rated', 'avg_rating DESC'], 'cost' => ['Lowest price', 'price ASC'], 'costd' => ['Highest price', 'price DESC']];
$dest = ['destination_id', 'Destination', 'dest'];
return [
'destinations' => [
  'label' => 'Destinations', 'icon' => 'fa-location-dot', 'table' => 'destinations', 'rtype' => 'destination', 'geo' => ['latitude', 'longitude'],
  'title' => 'name', 'sub' => "CONCAT(t.city,', ',t.division)", 'price' => 't.avg_daily_cost', 'unit' => '/day', 'desc' => 'description',
  'search' => ['t.name', 't.city', 't.division', 't.description', 't.activities'],
  'filters' => ['division' => ['Division', 'eq']],
  'sorts' => ['popularity' => $S['popularity'], 'rating' => $S['rating'], 'cost' => $S['cost'], 'name' => ['Name A-Z', 't.name ASC']],
  'fields' => [['name', 'Name', 'text'], ['division', 'Division', 'text'], ['city', 'City', 'text'], ['description', 'Description', 'textarea'], ['latitude', 'Latitude', 'number'], ['longitude', 'Longitude', 'number'], ['best_time', 'Best time to visit', 'text'], ['activities', 'Activities (comma separated)', 'text'], ['popularity', 'Popularity (1-100)', 'number'], ['avg_daily_cost', 'Avg daily cost (BDT)', 'number']],
  'related' => ['hotels' => 'destination_id', 'restaurants' => 'destination_id', 'attractions' => 'destination_id', 'transport' => 'to_destination_id', 'guides' => 'destination_id', 'packages' => 'destination_id'],
],
'hotels' => [
  'label' => 'Hotels', 'icon' => 'fa-hotel', 'table' => 'hotels', 'rtype' => 'hotel', 'geo' => ['latitude', 'longitude'], 'book' => 'hotel',
  'title' => 'name', 'sub' => 't.address', 'price' => '(SELECT MIN(price) FROM hotel_rooms WHERE hotel_id=t.id)', 'unit' => '/night (from)', 'desc' => 'description',
  'search' => ['t.name', 't.address', 't.description', 't.amenities'],
  'filters' => ['destination_id' => ['Destination', 'dest'], 'star' => ['Min stars', 'min']],
  'sorts' => ['rating' => $S['rating'], 'cost' => $S['cost'], 'costd' => $S['costd'], 'star' => ['Stars', 't.star DESC']],
  'fields' => [['name', 'Name', 'text'], $dest, ['address', 'Address', 'text'], ['description', 'Description', 'textarea'], ['phone', 'Phone', 'text'], ['email', 'Email', 'email'], ['amenities', 'Amenities', 'text'], ['star', 'Stars (1-5)', 'number'], ['latitude', 'Latitude', 'number'], ['longitude', 'Longitude', 'number']],
  'child' => ['table' => 'hotel_rooms', 'fk' => 'hotel_id', 'label' => 'Room types', 'fields' => [['type', 'Room type', 'text'], ['price', 'Price/night', 'number'], ['capacity', 'Guests', 'number'], ['total_rooms', 'Rooms available', 'number']]],
],
'restaurants' => [
  'label' => 'Restaurants', 'icon' => 'fa-utensils', 'table' => 'restaurants', 'rtype' => 'restaurant', 'geo' => ['latitude', 'longitude'],
  'title' => 'name', 'sub' => "CONCAT(t.cuisine,' · ',t.price_range)", 'price' => 't.avg_cost', 'unit' => '/person', 'desc' => 'description',
  'search' => ['t.name', 't.cuisine', 't.address', 't.description'],
  'filters' => ['destination_id' => ['Destination', 'dest'], 'cuisine' => ['Cuisine', 'eq'], 'price_range' => ['Price range', 'eq', ['budget', 'mid', 'high']]],
  'sorts' => ['rating' => $S['rating'], 'cost' => $S['cost'], 'costd' => $S['costd']],
  'fields' => [['name', 'Name', 'text'], $dest, ['address', 'Address', 'text'], ['cuisine', 'Cuisine', 'text'], ['price_range', 'Price range', 'select', ['budget', 'mid', 'high']], ['avg_cost', 'Avg cost per person', 'number'], ['phone', 'Phone', 'text'], ['description', 'Description', 'textarea'], ['latitude', 'Latitude', 'number'], ['longitude', 'Longitude', 'number']],
  'child' => ['table' => 'restaurant_menus', 'fk' => 'restaurant_id', 'label' => 'Menu items', 'fields' => [['item', 'Item', 'text'], ['price', 'Price', 'number'], ['description', 'Description', 'text']]],
],
'attractions' => [
  'label' => 'Attractions', 'icon' => 'fa-landmark', 'table' => 'attractions', 'rtype' => 'attraction', 'geo' => ['latitude', 'longitude'],
  'title' => 'name', 'sub' => "CONCAT(UPPER(LEFT(t.category,1)),SUBSTRING(t.category,2),' · ',t.location)", 'price' => 't.entry_fee', 'unit' => ' entry', 'desc' => 'description',
  'search' => ['t.name', 't.location', 't.description', 't.category'],
  'filters' => ['destination_id' => ['Destination', 'dest'], 'category' => ['Category', 'eq', INTERESTS]],
  'sorts' => ['rating' => $S['rating'], 'cost' => $S['cost'], 'name' => ['Name A-Z', 't.name ASC']],
  'fields' => [['name', 'Name', 'text'], $dest, ['category', 'Category', 'select', INTERESTS], ['location', 'Location', 'text'], ['description', 'Description', 'textarea'], ['entry_fee', 'Entry fee (BDT)', 'number'], ['latitude', 'Latitude', 'number'], ['longitude', 'Longitude', 'number']],
],
'guides' => [
  'label' => 'Tour Guides', 'icon' => 'fa-user-tie', 'table' => 'tour_guides', 'rtype' => 'guide', 'book' => 'guide',
  'title' => 'name', 'sub' => "CONCAT(t.languages,' · ',t.experience_years,' yrs')", 'price' => 't.daily_charge', 'unit' => '/day', 'desc' => 'bio',
  'search' => ['t.name', 't.languages', 't.bio'],
  'filters' => ['languages' => ['Language', 'like', ['Bangla', 'English', 'Hindi', 'Chakma', 'Marma']], 'destination_id' => ['Location', 'dest']],
  'sorts' => ['rating' => $S['rating'], 'cost' => $S['cost'], 'exp' => ['Most experienced', 't.experience_years DESC']],
  'fields' => [['name', 'Name', 'text'], $dest, ['phone', 'Phone', 'text'], ['email', 'Email', 'email'], ['languages', 'Languages', 'text'], ['experience_years', 'Experience (years)', 'number'], ['daily_charge', 'Daily charge (BDT)', 'number'], ['bio', 'Bio', 'textarea'], ['available', 'Available (1/0)', 'number']],
  'child' => ['table' => 'guide_availability', 'fk' => 'guide_id', 'label' => 'Availability', 'fields' => [['date_from', 'From', 'date'], ['date_to', 'To', 'date'], ['status', 'Status', 'select', ['available', 'unavailable']]]],
],
'transport' => [
  'label' => 'Transportation', 'icon' => 'fa-bus', 'table' => 'transportation', 'geo' => ['from_lat', 'from_lng'], 'book' => 'transport',
  'title' => 'provider', 'sub' => "CONCAT(t.from_place,' → ',t.to_place)", 'price' => 't.price', 'unit' => '/person', 'desc' => 'description',
  'search' => ['t.provider', 't.from_place', 't.to_place', 't.description'],
  'filters' => ['type' => ['Type', 'eq', ['bus', 'train', 'air', 'car_rental', 'ferry']], 'to_destination_id' => ['Going to', 'dest']],
  'sorts' => ['cost' => $S['cost'], 'costd' => $S['costd'], 'time' => ['Departure time', 't.departure_time ASC']],
  'fields' => [['provider', 'Provider', 'text'], ['type', 'Type', 'select', ['bus', 'train', 'air', 'car_rental', 'ferry']], ['from_place', 'Departure location', 'text'], ['to_place', 'Arrival location', 'text'], ['to_destination_id', 'Destination served', 'dest'], ['from_lat', 'Departure latitude', 'number'], ['from_lng', 'Departure longitude', 'number'], ['departure_time', 'Departure time', 'time'], ['arrival_time', 'Arrival time', 'time'], ['price', 'Ticket price', 'number'], ['seats_available', 'Seats available', 'number'], ['phone', 'Contact', 'text'], ['description', 'Notes', 'text']],
],
'packages' => [
  'label' => 'Tour Packages', 'icon' => 'fa-suitcase-rolling', 'table' => 'packages', 'rtype' => 'package', 'book' => 'package',
  'title' => 'name', 'sub' => "CONCAT(t.days,'D/',t.nights,'N · ',t.category,' · ',t.scope)", 'price' => 't.price_per_person', 'unit' => '/person', 'desc' => 'description',
  'search' => ['t.name', 't.description', 't.country', 't.category'],
  'filters' => ['destination_id' => ['Destination', 'dest'], 'category' => ['Category', 'eq'], 'scope' => ['Type', 'eq', ['domestic', 'international']], 'days' => ['Max days', 'max']],
  'sorts' => ['cost' => $S['cost'], 'costd' => $S['costd'], 'rating' => $S['rating'], 'days' => ['Shortest', 't.days ASC']],
  'fields' => [['name', 'Package name', 'text'], ['destination_id', 'Destination', 'dest'], ['country', 'Country', 'text'], ['scope', 'Scope', 'select', ['domestic', 'international']], ['category', 'Category', 'text'], ['description', 'Description', 'textarea'], ['days', 'Days', 'number'], ['nights', 'Nights', 'number'], ['price_per_person', 'Price per person', 'number'], ['accommodation', 'Accommodation', 'text'], ['transportation', 'Transportation', 'text'], ['meals', 'Meals & activities', 'text'], ['inclusions', 'Inclusions', 'textarea'], ['exclusions', 'Exclusions', 'textarea'], ['cancellation_policy', 'Cancellation policy', 'textarea'], ['guide_id', 'Assigned guide', 'guide']],
  'child' => ['table' => 'package_days', 'fk' => 'package_id', 'label' => 'Day-wise itinerary', 'fields' => [['day_no', 'Day', 'number'], ['title', 'Title', 'text'], ['details', 'Details', 'text']]],
],
];
