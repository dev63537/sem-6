<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
$services = $db->query('SELECT * FROM services WHERE is_active=1 ORDER BY sort_order,id')->fetchAll();
pageStart('services', text('Photography & film','ફોટોગ્રાફી અને ફિલ્મ'), text('Wedding celebrations, family milestones, portraits, and commercial work.', 'લગ્નની ઉજવણી, પરિવારની યાદગાર પળો, પોર્ટ્રેટ અને વ્યાવસાયિક ફોટોશૂટ.'), text('Services','સેવાઓ'));
?>
<section class="section"><div class="service-grid"><?php serviceCards($services); ?></div>
<?php if (!$services): ?><p><?= escape(text('Please contact the studio to discuss coverage.','કવરેજ અંગે ચર્ચા કરવા સ્ટુડિયોનો સંપર્ક કરો.')) ?></p><?php endif; ?>
<a class="button button-dark section-action" href="packages.php"><?= escape(text('Explore packages','પેકેજો જુઓ')) ?></a></section>
<?php pageEnd(); ?>
