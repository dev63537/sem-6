<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/forms.php';

$options = $db->query('SELECT * FROM packages WHERE is_active=1 ORDER BY id')->fetchAll();
$packageIds = array_map('strval', array_column($options, 'id'));
$eventTypes = [
    'Wedding' => 'લગ્ન', 'Pre-wedding' => 'લગ્ન પહેલાંનું ફોટોશૂટ', 'Engagement' => 'સગાઈ',
    'Haldi' => 'પીઠી', 'Mehndi' => 'મહેંદી', 'Reception' => 'રિસેપ્શન', 'Maternity / baby' => 'માતૃત્વ / બાળક',
    'Fashion / portfolio' => 'ફેશન / પોર્ટફોલિયો', 'Product / corporate' => 'પ્રોડક્ટ / કોર્પોરેટ', 'Other' => 'અન્ય',
];
$errors = [];
$data = [];
$selected = input($_GET, 'package');
$flash = $_SESSION['booking_notice'] ?? null;
unset($_SESSION['booking_notice']);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $data = $_POST;
    $name = input($data,'name');
    $number = mobile(input($data,'phone'));
    $email = input($data,'email');
    $type = input($data,'type');
    $date = input($data,'date');
    $location = input($data,'location');
    $selected = input($data,'package');
    $requirements = input($data,'requirements');
    $key = submissionKey($data);
    if ($key !== '') {
        $existing = query($db, 'SELECT reference FROM bookings WHERE submission_key=?', [$key])->fetchColumn();
        if ($existing) {
            $_SESSION['booking_notice'] = $existing;
            redirect('booking.php');
        }
    }
    if ($key === '') { $errors[] = text('Reload the form before submitting.','મોકલતાં પહેલાં ફોર્મ ફરી ખોલો.'); }
    if (!validLength($name,2,150)) { $errors[] = text('Enter your full name.','તમારું પૂરું નામ લખો.'); }
    if (!$number) { $errors[] = text('Enter a valid Indian mobile number.','માન્ય ભારતીય મોબાઇલ નંબર લખો.'); }
    if (!validLength($email,1,254) || !filter_var($email,FILTER_VALIDATE_EMAIL)) { $errors[] = text('Enter a valid email address.','માન્ય ઈમેલ લખો.'); }
    if (!isset($eventTypes[$type])) { $errors[] = text('Select the event type.','પ્રસંગનો પ્રકાર પસંદ કરો.'); }
    if (!validDate($date) || $date < date('Y-m-d')) { $errors[] = text('Choose today or a future date.','આજની અથવા આગળની તારીખ પસંદ કરો.'); }
    if (!validLength($location,2,255)) { $errors[] = text('Enter your venue or city.','પ્રસંગનું સ્થળ અથવા શહેર લખો.'); }
    if ($selected !== '' && !in_array($selected,$packageIds,true)) { $errors[] = text('Choose an available package.','ઉપલબ્ધ પેકેજ પસંદ કરો.'); }
    if (!validLength($requirements,0,3000)) { $errors[] = text('Keep additional requirements under 3,000 characters.','વધારાની વિગતો ૩૦૦૦ અક્ષર સુધી લખો.'); }

    if (!$errors && query($db, 'SELECT 1 FROM bookings WHERE reserved_date=?', [$date])->fetchColumn()) {
        $errors[] = text('The studio already has a confirmed event on that date. Please choose another date or contact us.','આ તારીખે સ્ટુડિયોનો પ્રસંગ નક્કી છે. બીજી તારીખ પસંદ કરો અથવા અમારો સંપર્ક કરો.');
    }
    if (!$errors) {
        $reference = 'KWS-' . strtoupper(bin2hex(random_bytes(6)));
        try {
            $db->beginTransaction();
            query($db, 'INSERT INTO customers (full_name,phone,email) VALUES (?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)', [$name,$number,$email]);
            $customer = $db->lastInsertId();
            query($db, 'INSERT INTO bookings (reference,submission_key,customer_id,package_id,event_type,event_date,event_location,requirements,contact_name,contact_email) VALUES (?,?,?,?,?,?,?,?,?,?)', [$reference,$key,$customer,$selected ?: null,$type,$date,$location,$requirements ?: null,$name,$email]);
            $db->commit();
        } catch (PDOException $exception) {
            if ($db->inTransaction()) { $db->rollBack(); }
            $reference = query($db, 'SELECT reference FROM bookings WHERE submission_key=?', [$key])->fetchColumn();
            if (!$reference) {
                error_log('Booking persistence failed (' . $exception->getCode() . ').');
                $errors[] = text('Your request could not be saved. Please try again or call the studio.','વિનંતી સાચવી શકાઈ નથી. ફરી પ્રયાસ કરો અથવા ફોન કરો.');
            }
        }
        if ($reference) {
            if (!isset($exception)) {
                studioMail($config, $email, 'Krishna Wedding Studio booking request', "We received your request {$reference} for {$date}. The studio will confirm availability separately.");
                studioMail($config, $studio['email'], 'New studio booking request', "New pending booking {$reference} for {$date}. View the owner dashboard for details.");
            }
            $_SESSION['booking_notice'] = $reference;
            redirect('booking.php');
        }
    }
}

pageStart('booking', text('Book your date','તમારી તારીખ બુક કરો'), text('Share your plans and the studio will confirm availability with you directly.', 'તમારી યોજનાની વિગતો મોકલો. તારીખ ઉપલબ્ધ છે કે નહીં તે સ્ટુડિયો તમને જણાવશે.'), text('Booking request','બુકિંગ વિનંતી'));
?>
<section class="section form-section">
<?php if ($flash): ?>
    <div class="form-success" role="status">
        <h2><?= escape(text('Request received','વિનંતી મળી ગઈ')) ?></h2>
        <p><?= escape(text('Your booking reference is','તમારો બુકિંગ સંદર્ભ છે')) ?> <strong><?= escape($flash) ?></strong>.</p>
        <p><?= escape(text('Your date will be confirmed by the studio after reviewing your request.','તમારી વિનંતી તપાસ્યા પછી સ્ટુડિયો તારીખની પુષ્ટિ કરશે.')) ?></p>
        <a class="button button-dark" href="<?= escape(whatsappLink($studio['whatsapp'], text('Hello! I sent a booking request. My reference is ', 'નમસ્તે! મારી બુકિંગ વિનંતીનો સંદર્ભ છે ') . $flash)) ?>"><?= escape(text('Share reference on WhatsApp','WhatsApp પર સંદર્ભ મોકલો')) ?></a>
    </div>
<?php else: ?>
<form method="post" action="booking.php" class="public-form">
    <?php csrfField(); formErrors($errors); ?>
    <input type="hidden" name="submission" value="<?= escape(submissionToken()) ?>">
    <div class="form-grid">
        <?php formInput('name',text('Full name','પૂરું નામ'),input($data,'name'),'text',true,150);
        formInput('phone',text('Mobile number','મોબાઇલ નંબર'),input($data,'phone'),'tel',true,24);
        formInput('email',text('Email','ઈમેલ'),input($data,'email'),'email',true,254); ?>
        <label><?= escape(text('Event type','પ્રસંગનો પ્રકાર')) ?><select name="type" required><option value=""><?= escape(text('Select an event','પ્રસંગ પસંદ કરો')) ?></option><?php foreach ($eventTypes as $type => $gu): ?><option value="<?= escape($type) ?>"<?= input($data,'type') === $type ? ' selected' : '' ?>><?= escape(text($type,$gu)) ?></option><?php endforeach; ?></select></label>
        <label><?= escape(text('Event date','પ્રસંગની તારીખ')) ?><input type="date" name="date" min="<?= date('Y-m-d') ?>" value="<?= escape(input($data,'date')) ?>" required></label>
        <?php formInput('location',text('Venue or city','સ્થળ અથવા શહેર'),input($data,'location')); ?>
        <label class="form-wide"><?= escape(text('Package','પેકેજ')) ?><select name="package"><option value=""><?= escape(text('Help me choose','પસંદ કરવામાં મદદ કરો')) ?></option>
        <?php foreach ($options as $package): ?><option value="<?= (int) $package['id'] ?>"<?= $selected === (string) $package['id'] ? ' selected' : '' ?>><?= escape(localized($package,'name') . ($package['is_sample'] ? text(' (sample)',' (નમૂનો)') : '')) ?></option><?php endforeach; ?>
        </select></label>
        <label class="form-wide"><?= escape(text('Additional requirements','વધારાની જરૂરિયાતો')) ?><textarea name="requirements" rows="5" maxlength="3000"><?= escape(input($data,'requirements')) ?></textarea></label>
    </div>
    <button class="button button-dark" type="submit"><?= escape(text('Send booking request','બુકિંગ વિનંતી મોકલો')) ?></button>
</form>
<?php endif; ?>
</section>
<?php pageEnd(); ?>
