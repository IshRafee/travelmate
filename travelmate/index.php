<?php
$title = 'Explore Bangladesh';
$isHomePage = true;
require __DIR__ . '/includes/header.php';
$feat = q(base_select('destinations') . ' ORDER BY t.popularity DESC LIMIT 6')->fetchAll();
$pk = q(base_select('packages') . ' ORDER BY avg_rating DESC, t.id LIMIT 3')->fetchAll();
$st = ['Destinations' => 'destinations', 'Hotels' => 'hotels', 'Attractions' => 'attractions', 'Tour guides' => 'tour_guides'];
$searchTypes = [
    ['destinations', 'Destinations', 'fa-location-dot'],
    ['hotels', 'Stays', 'fa-hotel'],
    ['transport', 'Transport', 'fa-bus'],
    ['packages', 'Packages', 'fa-suitcase-rolling'],
    ['attractions', 'Things to do', 'fa-ticket'],
    ['restaurants', 'Restaurants', 'fa-utensils'],
];
?>
<section class="home-hero" aria-labelledby="home-hero-title">
 <div class="home-hero-shade"></div>
 <div class="home-hero-content">
  <span class="home-eyebrow"><i class="fa-solid fa-compass me-2"></i>YOUR NEXT GREAT TRIP STARTS HERE</span>
  <h1 id="home-hero-title">Never forget,<br class="d-none d-sm-block"> This is a beautiful world</h1>
  <p>Find the beaches, hills, flavours and hidden corners of Bangladesh.</p>
  <a class="home-hero-link" href="#popular-destinations">Explore destinations <i class="fa-solid fa-arrow-down ms-2"></i></a>
 </div>
</section>

<section class="home-search" aria-label="Find a place or travel service">
 <nav class="home-search-tabs" aria-label="Browse travel categories">
  <?php foreach ($searchTypes as $i => [$type, $label, $icon]): ?>
   <a class="home-search-tab<?= $i === 0 ? ' active' : '' ?>" href="<?= url('list.php?type=' . urlencode($type)) ?>" aria-label="Browse <?= e($label) ?>">
    <i class="fa-solid <?= e($icon) ?>" aria-hidden="true"></i><span><?= e($label) ?></span>
   </a>
  <?php endforeach; ?>
 </nav>
 <form id="home-search-form" class="home-search-form" action="<?= url('search.php') ?>" method="get">
  <label class="visually-hidden" for="home-search-query">Search Bangladesh travel</label>
  <div class="home-search-input">
   <i class="fa-solid fa-location-dot" aria-hidden="true"></i>
   <input id="home-search-query" class="form-control" type="search" name="q" placeholder="Where would you like to explore?" autocomplete="off" required>
  </div>
  <button class="btn btn-primary home-search-submit" type="submit"><i class="fa-solid fa-magnifying-glass me-2" aria-hidden="true"></i>Search</button>
 </form>
 <div class="home-search-note">
  <span><i class="fa-regular fa-compass me-2"></i>Made for memorable trips around Bangladesh</span>
  <a href="<?= url('planner.php') ?>">Plan a trip with Marlin AI <i class="fa-solid fa-arrow-right ms-1"></i></a>
 </div>
</section>

<div class="container home-content">
 <div class="row g-3 home-stats mb-5">
  <?php foreach ($st as $label => $table): ?>
   <div class="col-6 col-md-3"><div class="stat text-center h-100"><div class="n"><?= (int)q("SELECT COUNT(*) FROM $table")->fetchColumn() ?></div><span><?= e($label) ?></span></div></div>
  <?php endforeach; ?>
 </div>

 <section id="popular-destinations" class="home-section">
  <div class="home-section-heading"><div><span class="section-kicker">GET INSPIRED</span><h2>Popular destinations</h2><p>Start with a place travellers love.</p></div><a class="section-link" href="<?= url('list.php?type=destinations') ?>">See all <i class="fa-solid fa-arrow-right ms-1"></i></a></div>
  <div class="row g-3 mb-5"><?php foreach ($feat as $r) echo card('destinations', $r); ?></div>
 </section>

 <section class="home-section">
  <div class="home-section-heading"><div><span class="section-kicker">READY WHEN YOU ARE</span><h2>Handpicked tour packages</h2><p>Thoughtful itineraries to make planning easier.</p></div><a class="section-link" href="<?= url('list.php?type=packages') ?>">See all <i class="fa-solid fa-arrow-right ms-1"></i></a></div>
  <div class="row g-3"><?php foreach ($pk as $r) echo card('packages', $r); ?></div>
 </section>
</div>
<?php require __DIR__ . '/includes/footer.php'; ?>
