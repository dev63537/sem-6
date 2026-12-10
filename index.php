<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';

$services = $db->query('SELECT * FROM services WHERE is_active=1 ORDER BY sort_order,id LIMIT 3')->fetchAll();
$albums = array_slice(albumList($db), 0, 3);
$packages = $db->query('SELECT * FROM packages WHERE is_active=1 ORDER BY id LIMIT 4')->fetchAll();
$testimonials = $db->query('SELECT * FROM testimonials WHERE is_published=1 ORDER BY id DESC LIMIT 3')->fetchAll();
$heroImage = mediaUrl($studio['hero_image'] ?? '') ?: 'assets/images/wedding-cover.webp';
pageStart('index', text('Wedding photography & films','લગ્નની ફોટોગ્રાફી અને ફિલ્મો'));
?>
<section class="hero" aria-labelledby="hero-title">
    <img class="hero-image" src="<?= escape($heroImage) ?>" alt="" fetchpriority="high" width="1536" height="1024">
    <div class="hero-content">
        <p class="eyebrow"><span></span><?= escape(text('Wedding photography & films','લગ્નની ફોટોગ્રાફી અને ફિલ્મો')) ?> · <?= escape(localized($studio,'locality')) ?></p>
        <?php $tagline = explode(', ', localized($studio,'tagline'), 2); ?>
        <h1 id="hero-title"><?= escape($tagline[0]) ?><?php if (isset($tagline[1])): ?>,<br><em><?= escape($tagline[1]) ?></em><?php endif; ?></h1>
        <p class="hero-description"><?= escape(text('Photography and cinematic films for the celebrations, traditions, and people you want to remember.', 'તમારી ઉજવણી, પરંપરાઓ અને સ્વજનોને યાદ રાખવા માટે ફોટોગ્રાફી અને ફિલ્મો.')) ?></p>
        <div class="hero-actions">
            <a class="button button-gold" href="booking.php"><?= escape(text('Book your date','તમારી તારીખ બુક કરો')) ?> <span class="link-arrow" aria-hidden="true"></span></a>
            <a class="studio-link" href="portfolio.php"><?= escape(text('Explore portfolio','પોર્ટફોલિયો જુઓ')) ?> <span class="link-arrow" aria-hidden="true"></span></a>
        </div>
    </div>
    <?php if ($heroImage === 'assets/images/wedding-cover.webp' || !empty($studio['hero_is_sample'])): ?><p class="image-credit"><?= escape(text('Illustrative imagery','નમૂનાની તસવીર')) ?></p><?php endif; ?>
</section>
<section class="studio-block" aria-labelledby="studio-title">
    <div>
        <p class="eyebrow"><?= escape(text('The studio','સ્ટુડિયો')) ?></p>
        <h2 id="studio-title"><?= escape(text('Made for the moments','યાદ રહી જાય એવી')) ?><br><em><?= escape(text('that stay with you.','પળો માટે.')) ?></em></h2>
    </div>
    <div class="studio-copy">
        <p><?= escape(text('Led by ' . $studio['owner'] . ' in ' . $studio['locality'] . ', the studio photographs weddings, pre-wedding celebrations, and the milestones that follow.', localized($studio,'owner') . 'ના માર્ગદર્શન હેઠળ અમારો સ્ટુડિયો લગ્ન, લગ્ન પહેલાંના પ્રસંગો અને જીવનની ખાસ પળોની ફોટોગ્રાફી કરે છે.')) ?></p>
        <p class="trust"><span aria-hidden="true">★★★★★</span> <strong><?= escape($studio['review_score'] ?? '') ?></strong> <?= escape(text('from ' . ($studio['review_count'] ?? '') . ' client reviews', ($studio['review_count'] ?? '') . ' ગ્રાહકોની સમીક્ષાઓ પરથી')) ?></p>
        <a class="text-link" href="about.php"><?= escape(text('Meet the studio','સ્ટુડિયો વિશે જાણો')) ?> <span class="link-arrow" aria-hidden="true"></span></a>
    </div>
</section>
<?php if ($albums): ?>
<section class="section section-dark">
    <div class="section-heading"><div><p class="eyebrow"><?= escape(text('Portfolio','પોર્ટફોલિયો')) ?></p><h2><?= escape(text('Selected stories','પસંદ કરેલી ઝલક')) ?></h2></div>
    <a class="text-link" href="portfolio.php"><?= escape(text('View the gallery','ગેલેરી જુઓ')) ?> <span class="link-arrow" aria-hidden="true"></span></a></div>
    <div class="story-grid"><?php storyCards($albums); ?></div>
</section>
<?php endif; ?>
<?php if ($services): ?>
<section class="section">
    <div class="section-heading"><h2><?= escape(text('Photography & film','ફોટોગ્રાફી અને ફિલ્મ')) ?></h2><a class="text-link" href="services.php"><?= escape(text('All services','બધી સેવાઓ')) ?> <span class="link-arrow" aria-hidden="true"></span></a></div>
    <div class="service-grid"><?php serviceCards($services); ?></div>
</section>
<?php endif; ?>
<?php if ($packages): ?>
<section class="section section-tint">
    <div class="section-heading"><h2><?= escape(text('Coverage options','કવરેજના વિકલ્પો')) ?></h2><a class="text-link" href="packages.php"><?= escape(text('Compare packages','પેકેજો સરખાવો')) ?> <span class="link-arrow" aria-hidden="true"></span></a></div>
    <?php if (array_filter($packages, fn ($package) => $package['is_sample'])): ?><p class="disclosure"><?= escape(text('Sample prices and inclusions are illustrative. Ask the studio for a quote for your event.', 'આ ભાવ અને વિગતો માત્ર ઉદાહરણ છે. તમારા પ્રસંગ માટે સ્ટુડિયો પાસેથી ભાવ મેળવો.')) ?></p><?php endif; ?>
    <div class="package-grid"><?php packageCards($packages); ?></div>
</section>
<?php endif; ?>
<?php if ($testimonials): ?>
<section class="section"><h2><?= escape(text('Kind words','ગ્રાહકોના શબ્દો')) ?></h2><div class="service-grid">
    <?php foreach ($testimonials as $review): ?><figure class="review"><p aria-label="<?= (int) $review['rating'] ?>/5"><?= str_repeat('★', (int) $review['rating']) ?></p><blockquote><?= escape(localized($review,'quote')) ?></blockquote><figcaption><?= escape($review['reviewer_name']) ?></figcaption></figure><?php endforeach; ?>
</div></section>
<?php endif; ?>
<?php if (safeLink($studio['instagram_url'] ?? '')): ?>
<section class="social-section"><p class="eyebrow">Instagram</p><h2><?= escape(text('Follow the studio','સ્ટુડિયોને અનુસરો')) ?></h2><a class="text-link" href="<?= escape(safeLink($studio['instagram_url'])) ?>">@krishna_wedding_studio <span class="link-arrow" aria-hidden="true"></span></a></section>
<?php endif;
pageEnd();
