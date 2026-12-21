</main>
<footer class="tm-footer py-4 mt-5"><div class="container small d-flex flex-wrap justify-content-center text-center gap-2">
 <span>© <?= date('Y') ?> <?= SITE_NAME ?> · Explore Bangladesh</span></div></footer>
<audio id="site-bgm" autoplay loop preload="auto" aria-hidden="true"><source src="<?= e(url('assets/audio/priya-phool.mp3')) ?>" type="audio/mpeg"></audio>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<?php if (!empty($needMap)): ?><script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script><?php endif; ?>
<script src="<?= url('assets/app.js?v=category-links-v7') ?>"></script>
<?= $extraJs ?? '' ?>
</body></html>
