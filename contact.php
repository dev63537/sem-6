<?php
declare(strict_types=1);
require __DIR__ . '/includes/site.php';
require __DIR__ . '/includes/forms.php';

$data = [];
$errors = [];
$flash = !empty($_SESSION['enquiry_notice']);
unset($_SESSION['enquiry_notice']);
$packageId = input($_GET,'package');
if (ctype_digit($packageId)) {
    $package = query($db, 'SELECT * FROM packages WHERE id=? AND is_active=1', [$packageId])->fetch();
    if ($package) { $data['subject'] = text('Package enquiry: ','પેકેજ વિશે પૂછપરછ: ') . localized($package,'name'); }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    $data = $_POST;
    $name = input($data,'name');
    $phoneInput = input($data,'phone');
    $number = mobile($phoneInput);
    $email = input($data,'email');
    $subject = input($data,'subject');
    $message = input($data,'message');
    $key = submissionKey($data);
    if ($key === '') { $errors[] = text('Reload the form before submitting.','મોકલતાં પહેલાં ફોર્મ ફરી ખોલો.'); }
    if (!validLength($name,2,150)) { $errors[] = text('Enter your full name.','તમારું પૂરું નામ લખો.'); }
    if ($phoneInput !== '' && !$number) { $errors[] = text('Enter a valid Indian mobile number.','માન્ય ભારતીય મોબાઇલ નંબર લખો.'); }
    if (!validLength($email,1,254) || !filter_var($email,FILTER_VALIDATE_EMAIL)) { $errors[] = text('Enter a valid email address.','માન્ય ઈમેલ લખો.'); }
    if (!validLength($subject,0,180) || !validLength($message,5,3000)) { $errors[] = text('Enter a message between 5 and 3,000 characters and keep the subject under 180 characters.','સંદેશ ૫થી ૩૦૦૦ અક્ષરનો અને વિષય ૧૮૦ અક્ષર સુધી લખો.'); }
    if (!$errors) {
        try {
            $added = query($db, 'INSERT INTO enquiries (full_name,phone,email,subject,message,submission_key) VALUES (?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=id', [$name,$number ?: null,$email,$subject ?: null,$message,$key])->rowCount();
            if ($added === 1) {
                studioMail($config, $email, 'Krishna Wedding Studio enquiry', 'We received your enquiry. The studio will reply as soon as possible.');
            }
            $_SESSION['enquiry_notice'] = true;
            redirect('contact.php');
        } catch (PDOException $exception) {
            error_log('Enquiry persistence failed (' . $exception->getCode() . ').');
            $errors[] = text('Your message could not be saved. Please try again or call the studio.','સંદેશ સાચવી શકાયો નથી. ફરી પ્રયાસ કરો અથવા સ્ટુડિયોને ફોન કરો.');
        }
    }
}
pageStart('contact', text('Let’s talk about your plans','તમારા આયોજન વિશે વાત કરીએ'), text('Ask about a shoot, check coverage options, or arrange a visit to the studio.', 'ફોટોશૂટ કે કવરેજ વિશે પૂછો અથવા સ્ટુડિયોની મુલાકાત નક્કી કરો.'), text('Contact','સંપર્ક'));
?>
<section class="section contact-layout">
    <div class="contact-details">
        <h2><?= escape(text('Visit the studio','સ્ટુડિયોની મુલાકાત લો')) ?></h2>
        <address>
            <a href="<?= escape($map) ?>"><?= escape(localized($studio,'address')) ?></a>
            <span><?= escape(localized($studio,'hours')) ?></span>
            <a href="tel:<?= escape($phone) ?>"><?= escape($studio['phone']) ?></a>
            <a href="mailto:<?= escape($studio['email']) ?>"><?= escape($studio['email']) ?></a>
            <a href="<?= escape($wa) ?>">WhatsApp</a>
            <?php if (safeLink($studio['instagram_url'] ?? '')): ?><a href="<?= escape(safeLink($studio['instagram_url'])) ?>">Instagram</a><?php endif; ?>
        </address>
        <iframe class="map" title="<?= escape(text('Studio location on Google Maps','Google Maps પર સ્ટુડિયોનું સ્થાન')) ?>" src="https://maps.google.com/maps?q=<?= escape(rawurlencode($locationQuery)) ?>&amp;output=embed" width="480" height="300" loading="lazy" referrerpolicy="no-referrer"></iframe>
    </div>
    <form method="post" action="contact.php" class="public-form">
        <h2><?= escape(text('Send an enquiry','પૂછપરછ મોકલો')) ?></h2>
        <?php if ($flash): ?><p role="status" class="form-success"><?= escape(text('Your enquiry has been recorded. The studio will get back to you.', 'તમારી પૂછપરછ નોંધાઈ ગઈ છે. સ્ટુડિયો તમારો સંપર્ક કરશે.')) ?></p><?php endif; ?>
        <?php csrfField(); formErrors($errors); ?>
        <input type="hidden" name="submission" value="<?= escape(submissionToken()) ?>">
        <div class="form-grid">
            <?php formInput('name',text('Full name','પૂરું નામ'),input($data,'name'),'text',true,150);
            formInput('email',text('Email','ઈમેલ'),input($data,'email'),'email',true,254);
            formInput('phone',text('Mobile number (optional)','મોબાઇલ નંબર (વૈકલ્પિક)'),input($data,'phone'),'tel',false,24);
            formInput('subject',text('Subject (optional)','વિષય (વૈકલ્પિક)'),input($data,'subject'),'text',false,180); ?>
            <label class="form-wide"><?= escape(text('Message','સંદેશ')) ?><textarea name="message" rows="5" minlength="5" maxlength="3000" required><?= escape(input($data,'message')) ?></textarea></label>
        </div>
        <button class="button button-dark" type="submit"><?= escape(text('Send enquiry','પૂછપરછ મોકલો')) ?></button>
    </form>
</section>
<?php pageEnd(); ?>
