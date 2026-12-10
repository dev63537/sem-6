<?php
declare(strict_types=1);
require __DIR__ . '/bootstrap.php';

function pageStart(string $page, string $title, string $description = '', string $eyebrow = ''): void
{
    global $studio, $lang;
    $nav = [
        'index' => text('Home','મુખપૃષ્ઠ'), 'about' => text('About','પરિચય'),
        'services' => text('Services','સેવાઓ'), 'portfolio' => text('Portfolio','પોર્ટફોલિયો'),
        'packages' => text('Packages','પેકેજો'), 'contact' => text('Contact','સંપર્ક'),
    ];
    $description = $description ?: text('Wedding photography and cinematic films in Amreli, Gujarat.', 'અમરેલી, ગુજરાતમાં લગ્નની ફોટોગ્રાફી અને ફિલ્મો.');
    $alternate = [];
    foreach (['category', 'album', 'package'] as $key) {
        if (input($_GET, $key) !== '') {
            $alternate[$key] = input($_GET, $key);
        }
    }
    $alternate['lang'] = $lang === 'en' ? 'gu' : 'en';
    $logo = mediaUrl($studio['logo_path'] ?? '');
    ?>
    <!doctype html>
    <html lang="<?= escape($lang) ?>">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="description" content="<?= escape($description) ?>">
        <meta property="og:type" content="website">
        <meta property="og:title" content="<?= escape($title . ' | ' . localized($studio, 'studio_name')) ?>">
        <meta property="og:description" content="<?= escape($description) ?>">
        <title><?= escape($title . ' | ' . localized($studio, 'studio_name')) ?></title>
        <link rel="stylesheet" href="assets/css/site.css">
        <script defer src="assets/js/site.js"></script>
    </head>
    <body>
    <a class="skip-link" href="#main"><?= escape(text('Skip to content','મુખ્ય માહિતી પર જાઓ')) ?></a>
    <header class="masthead">
        <div class="masthead-inner">
            <a class="wordmark" href="index.php" aria-label="<?= escape(localized($studio, 'studio_name')) ?>">
                <?php if ($logo !== ''): ?><img class="brand-logo" src="<?= escape($logo) ?>" alt="">
                <?php else: ?><span class="monogram" aria-hidden="true">K</span><?php endif; ?>
                <span><strong><?= escape(text('Krishna','કૃષ્ણા')) ?></strong><small><?= escape(text('Wedding Studio','વેડિંગ સ્ટુડિયો')) ?></small></span>
            </a>
            <nav class="main-nav" id="main-nav" aria-label="<?= escape(text('Main navigation','મુખ્ય નેવિગેશન')) ?>">
                <?php foreach ($nav as $key => $label): ?>
                <a href="<?= $key ?>.php"<?= $page === $key ? ' aria-current="page"' : '' ?>><?= escape($label) ?></a>
                <?php endforeach; ?>
            </nav>
            <div class="nav-actions">
                <a class="lang-link" hreflang="<?= $alternate['lang'] ?>" href="<?= escape($page . '.php?' . http_build_query($alternate)) ?>"><?= escape(text('ગુજરાતી','English')) ?></a>
                <?php if (safeLink($studio['instagram_url'] ?? '')): ?><a class="header-social" href="<?= escape(safeLink($studio['instagram_url'])) ?>" aria-label="Instagram">IG</a><?php endif; ?>
                <a class="header-inquiry" href="booking.php"><?= escape(text('Book a date','તારીખ બુક કરો')) ?></a>
                <button class="menu-toggle" type="button" aria-controls="main-nav" aria-expanded="false" aria-label="<?= escape(text('Toggle menu','મેનુ ખોલો અથવા બંધ કરો')) ?>"><span></span><span></span><span></span></button>
            </div>
        </div>
    </header>
    <main id="main">
    <?php if ($page !== 'index'): ?>
    <section class="page-lead">
        <?php if ($eyebrow !== ''): ?><p class="eyebrow"><?= escape($eyebrow) ?></p><?php endif; ?>
        <h1><?= escape($title) ?></h1>
        <p><?= escape($description) ?></p>
    </section>
    <?php endif;
}

function pageEnd(): void
{
    global $studio, $map, $phone, $wa;
    ?>
    </main>
    <footer class="footer">
        <div class="footer-inner">
            <div>
                <p class="eyebrow"><?= escape(text('Get in touch','સંપર્ક કરો')) ?></p>
                <h2><?= escape(text('Tell us what you’re','તમારા પ્રસંગ વિશે')) ?> <em><?= escape(text('planning.','અમને જણાવો.')) ?></em></h2>
                <a class="footer-book" href="booking.php"><?= escape(text('Request a booking','બુકિંગ વિનંતી મોકલો')) ?> <span class="link-arrow" aria-hidden="true"></span></a>
            </div>
            <address>
                <a href="<?= escape($map) ?>"><?= escape(localized($studio,'address')) ?> <span class="link-arrow" aria-hidden="true"></span></a>
                <span><?= escape(localized($studio,'hours')) ?></span>
                <a href="tel:<?= escape($phone) ?>"><?= escape($studio['phone']) ?></a>
                <a href="mailto:<?= escape($studio['email']) ?>"><?= escape($studio['email']) ?></a>
                <?php foreach (['Instagram'=>'instagram_url','Facebook'=>'facebook_url'] as $social => $key): ?>
                <?php if (safeLink($studio[$key] ?? '')): ?>
                    <a href="<?= escape(safeLink($studio[$key])) ?>"><?= $social ?> <span class="link-arrow" aria-hidden="true"></span></a>
                <?php endif; endforeach; ?>
            </address>
        </div>
    </footer>
    <a class="wa-float" href="<?= escape($wa) ?>" aria-label="<?= escape(text('Chat on WhatsApp','WhatsApp પર વાત કરો')) ?>"><svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.7" aria-hidden="true"><path d="M20.5 11.5a8.5 8.5 0 0 1-12.7 7.4l-4.2 1 1.1-4.1A8.5 8.5 0 1 1 20.5 11.5Z"/><path d="M9 7.5c-2.1 1.3-.5 4.2 1.2 5.8 1.9 1.8 4.3 2.6 5.4.8l-2-1.1-.9.8a7.3 7.3 0 0 1-2.8-2.9l.8-.8L9 7.5Z"/></svg></a>
    </body>
    </html>
    <?php
}

function albumList(PDO $db, string $category = ''): array
{
    $sql = 'SELECT a.*, c.slug AS category_slug, c.name_en AS category_en, c.name_gu AS category_gu,
        (SELECT file_path FROM gallery_images WHERE album_id=a.id ORDER BY is_cover DESC,sort_order,id LIMIT 1) AS cover
        FROM gallery_albums a JOIN gallery_categories c ON c.id=a.category_id WHERE a.is_published=1';
    $values = [];
    if ($category !== '') {
        $sql .= ' AND c.slug=?';
        $values[] = $category;
    }
    return query($db, $sql . ' ORDER BY a.is_sample,a.id DESC', $values)->fetchAll();
}

function storyCards(array $albums): void
{
    foreach ($albums as $album): ?>
        <a class="story-card" href="portfolio.php?album=<?= escape($album['slug']) ?>">
            <?php if (mediaUrl($album['cover']) !== ''): ?>
            <img src="<?= escape(mediaUrl($album['cover'])) ?>" alt="" loading="lazy" width="768" height="512">
            <?php else: ?><span class="story-placeholder"></span><?php endif; ?>
            <div class="story-caption">
                <p class="eyebrow"><?= escape(localized($album,'category')) ?><?= $album['is_sample'] ? escape(text(' · Sample',' · નમૂનો')) : '' ?></p>
                <h3><?= escape(localized($album, 'title')) ?></h3>
                <span class="link-arrow" aria-hidden="true"></span>
            </div>
        </a>
    <?php endforeach;
}

function packageCards(array $packages): void
{
    foreach ($packages as $package): ?>
    <article class="package-card">
        <p class="eyebrow"><?= $package['is_sample'] ? escape(text('Sample package','નમૂનાનું પેકેજ')) : escape(text('Studio package','સ્ટુડિયો પેકેજ')) ?></p>
        <h3><?= escape(localized($package,'name')) ?></h3>
        <p class="package-price"><?= escape($package['price'] === null ? text('Request a quote','ભાવ પૂછો') : money($package['price'])) ?></p>
        <p><?= escape(localized($package,'description')) ?></p>
        <?php if (localized($package,'features') !== ''): ?>
        <ul><?php foreach (preg_split('/\R/u', localized($package,'features'), -1, PREG_SPLIT_NO_EMPTY) as $feature): ?><li><?= escape($feature) ?></li><?php endforeach; ?></ul>
        <?php endif; ?>
        <div class="card-actions">
            <a class="button button-dark" href="booking.php?package=<?= (int) $package['id'] ?>"><?= escape(text('Request booking','બુકિંગ વિનંતી')) ?></a>
            <a href="contact.php?package=<?= (int) $package['id'] ?>"><?= escape(text('Enquire','પૂછપરછ')) ?></a>
        </div>
    </article>
    <?php endforeach;
}

function serviceCards(array $services): void
{
    foreach ($services as $service): ?>
    <article class="service-card">
        <?php if (mediaUrl($service['image_path']) !== ''): ?><img src="<?= escape(mediaUrl($service['image_path'])) ?>" alt="" loading="lazy" width="768" height="512"><?php endif; ?>
        <div><h3><?= escape(localized($service,'name')) ?></h3><p><?= escape(localized($service,'description')) ?></p>
            <?php if (str_starts_with($service['image_path'] ?? '', 'assets/images/')): ?><small class="sample-image"><?= escape(text('Illustrative photograph','નમૂનાની તસવીર')) ?></small><?php endif; ?>
        </div>
    </article>
    <?php endforeach;
}
