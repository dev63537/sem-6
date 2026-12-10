<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
pageStart('about', text('The studio behind the lens','કેમેરા પાછળનો સ્ટુડિયો'), text($studio['studio_name'] . ' is based in ' . $studio['locality'] . ' and led by ' . $studio['owner'] . '.', localized($studio,'locality') . 'માં આવેલ ' . localized($studio,'studio_name') . 'નું સંચાલન ' . localized($studio,'owner') . ' કરે છે.'), text('About us','અમારા વિશે'));
?>
<section class="section split-section">
    <figure class="studio-photo"><img class="editorial-image" src="assets/images/story-bridal.webp" width="768" height="512" alt="<?= escape(text('Illustrative bridal portrait','દુલ્હનનો નમૂનાનો પોર્ટ્રેટ')) ?>"><figcaption><?= escape(text('Illustrative photograph','નમૂનાની તસવીર')) ?></figcaption></figure>
    <div><p class="eyebrow"><?= escape(text('Our approach','અમારી રીત')) ?></p><h2><?= escape(text('Space for the real moments','સહજ પળોને સ્થાન')) ?></h2>
        <p><?= escape(text('We plan around the people and rituals that matter to you, leaving time for portraits and room for the day to unfold naturally.', 'તમારા માટે મહત્વનાં સ્વજનો અને વિધિઓને ધ્યાનમાં રાખીને અમે આયોજન કરીએ છીએ, જેથી પોર્ટ્રેટ માટે સમય મળે અને દિવસ સ્વાભાવિક રીતે આગળ વધે.')) ?></p>
        <p><?= escape(text('Tell us about your family, your venue, and the celebrations you want covered. The studio will help you choose the right photography and film coverage.', 'તમારો પરિવાર, સ્થળ અને પ્રસંગોની વિગતો જણાવો. યોગ્ય ફોટોગ્રાફી અને ફિલ્મ કવરેજ પસંદ કરવામાં સ્ટુડિયો મદદ કરશે.')) ?></p>
        <p class="trust"><span aria-hidden="true">★★★★★</span> <strong><?= escape($studio['review_score'] ?? '') ?></strong> <?= escape(text('from ' . ($studio['review_count'] ?? '') . ' client reviews', ($studio['review_count'] ?? '') . ' ગ્રાહકોની સમીક્ષાઓ પરથી')) ?></p>
        <a class="button button-dark" href="contact.php"><?= escape(text('Talk to the studio','સ્ટુડિયોનો સંપર્ક કરો')) ?></a>
    </div>
</section>
<?php pageEnd(); ?>
