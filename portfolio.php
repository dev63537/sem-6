<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';

$slug = input($_GET, 'album');
$category = input($_GET, 'category');
$categories = $db->query('SELECT * FROM gallery_categories ORDER BY id')->fetchAll();
$albums = albumList($db, $category);
$album = null;
if ($slug !== '') {
    $album = query($db, 'SELECT * FROM gallery_albums WHERE slug=? AND is_published=1', [$slug])->fetch();
    if (!$album) {
        http_response_code(404);
    }
}
$title = $album ? localized($album, 'title') : text('Stories in pictures','તસવીરોમાં વાર્તાઓ');
$description = $album ? localized($album, 'description') : text('Explore photography by occasion, from quiet portraits to wedding rituals.', 'શાંત પોર્ટ્રેટથી લઈને લગ્નની વિધિઓ સુધી, પ્રસંગ પ્રમાણે તસવીરો જુઓ.');
pageStart('portfolio', $title, $description, text('Portfolio','પોર્ટફોલિયો'));
?>
<section class="section">
<?php if ($album):
    $images = query($db, 'SELECT * FROM gallery_images WHERE album_id=? ORDER BY sort_order,id', [$album['id']])->fetchAll(); ?>
    <a class="text-link" href="portfolio.php"><?= escape(text('← All albums','← બધાં આલ્બમ')) ?></a>
    <?php if ($album['is_sample']): ?><p class="disclosure"><?= escape(text('Illustrative gallery. These photographs are sample imagery.', 'આ ગેલેરીની તસવીરો નમૂના માટે છે.')) ?></p><?php endif; ?>
    <?php if (safeLink($album['video_url'])): ?><p><a class="button button-dark" href="<?= escape(safeLink($album['video_url'])) ?>"><?= escape(text('Watch the film','ફિલ્મ જુઓ')) ?></a></p><?php endif; ?>
    <div class="gallery">
    <?php foreach ($images as $image): if (!mediaUrl($image['file_path'])) { continue; } ?>
        <figure><a href="<?= escape(mediaUrl($image['file_path'])) ?>" data-lightbox>
            <img src="<?= escape(mediaUrl($image['file_path'])) ?>" alt="<?= escape(localized($image,'caption')) ?>" loading="lazy" width="768" height="512">
        </a><figcaption><?= escape(localized($image,'caption')) ?></figcaption></figure>
    <?php endforeach; ?>
    </div>
    <?php if (!$images): ?><p><?= escape(text('Photographs will appear here when published.','તસવીરો પ્રકાશિત થયા પછી અહીં દેખાશે.')) ?></p><?php endif; ?>
    <dialog class="lightbox"><button type="button" class="lightbox-close"><?= escape(text('Close','બંધ કરો')) ?> ×</button><img alt=""></dialog>
<?php else: ?>
    <?php if ($slug !== ''): ?><p class="disclosure"><?= escape(text('This album is unavailable.','આ આલ્બમ ઉપલબ્ધ નથી.')) ?></p><?php endif; ?>
    <div class="filter-nav"><a href="portfolio.php"<?= $category === '' ? ' aria-current="true"' : '' ?>><?= escape(text('All stories','બધી ઝલક')) ?></a>
    <?php foreach ($categories as $item): ?><a href="portfolio.php?category=<?= escape($item['slug']) ?>"<?= $item['slug'] === $category ? ' aria-current="true"' : '' ?>><?= escape(localized($item,'name')) ?></a><?php endforeach; ?></div>
    <div class="story-grid"><?php storyCards($albums); ?></div>
    <?php if (!$albums): ?><p><?= escape(text('No albums are published in this category yet.','આ શ્રેણીમાં હજી કોઈ આલ્બમ પ્રકાશિત નથી.')) ?></p><?php endif; ?>
    <?php if (safeLink($studio['instagram_url'] ?? '')): ?><a class="text-link section-action" href="<?= escape(safeLink($studio['instagram_url'])) ?>"><?= escape(text('See the studio’s reels and highlights on Instagram','સ્ટુડિયોની રીલ્સ અને હાઇલાઇટ્સ Instagram પર જુઓ')) ?> <span class="link-arrow" aria-hidden="true"></span></a><?php endif; ?>
<?php endif; ?>
</section>
<?php pageEnd(); ?>
