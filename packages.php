<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$packages = $db->query('SELECT * FROM packages WHERE is_active=1 ORDER BY id')->fetchAll();
pageStart('packages', text('Choose your coverage','કવરેજ પસંદ કરો'), text('Compare coverage options or send us your plans for a custom quote.', 'કવરેજના વિકલ્પો સરખાવો અથવા તમારી જરૂરિયાત મુજબ ભાવ મેળવો.'), text('Packages','પેકેજો'));
?>
<section class="section">
<?php if (array_filter($packages, fn ($package) => $package['is_sample'])): ?>
<p class="disclosure"><?= escape(text('Sample prices and inclusions are illustrative. Ask the studio for a quote for your event.', 'આ ભાવ અને વિગતો માત્ર ઉદાહરણ છે. તમારા પ્રસંગ માટે સ્ટુડિયો પાસેથી ભાવ મેળવો.')) ?></p>
<?php endif; ?>
<?php if (!$packages): ?><p><?= escape(text('Contact the studio for a custom quote.','તમારી જરૂરિયાત મુજબ ભાવ માટે સ્ટુડિયોનો સંપર્ક કરો.')) ?></p><?php endif; ?>
<div class="package-grid"><?php packageCards($packages); ?></div>
</section>
<?php pageEnd(); ?>
