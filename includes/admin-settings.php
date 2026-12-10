<?php
declare(strict_types=1);

$error = '';
if ($view === 'password') {
    if ($action === 'save') {
        $old = is_string($_POST['old'] ?? null) ? $_POST['old'] : '';
        $next = is_string($_POST['next'] ?? null) ? $_POST['next'] : '';
        $hash = $db->query('SELECT password_hash FROM admins WHERE id=1')->fetchColumn();
        if (!password_verify($old,$hash) || strlen($next) < 12 || strlen($next) > 72 || $next !== ($_POST['confirm'] ?? null)) {
            $error = 'Check the current password and enter the same new password twice (12–72 bytes).';
        } else {
            query($db,'UPDATE admins SET password_hash=? WHERE id=1',[password_hash($next,PASSWORD_DEFAULT)]);
            session_regenerate_id(true);
            unset($_SESSION['csrf']);
            ownerLog($db,'change_password');
            adminNotice('Password updated.', 'view=password');
        }
    }
    adminStart('Change password');
    if ($error) { echo '<p class="form-errors" role="alert">' . escape($error) . '</p>'; }
    ?>
    <form class="admin-form" method="post"><?php csrfField(); ?>
        <label>Current password<input type="password" name="old" autocomplete="current-password" required></label>
        <label>New password<input type="password" name="next" autocomplete="new-password" minlength="12" maxlength="72" required></label>
        <label>Confirm new password<input type="password" name="confirm" autocomplete="new-password" required></label>
        <button class="button button-dark" name="action" value="save">Change password</button>
    </form>
    <?php adminEnd();
    return;
}

if ($view === 'settings') {
    $labels = ['studio_name'=>'Studio name','studio_name_gu'=>'Studio name (Gujarati)','tagline'=>'Tagline','tagline_gu'=>'Tagline (Gujarati)',
        'owner'=>'Founder','owner_gu'=>'Founder (Gujarati)','locality'=>'Locality','locality_gu'=>'Locality (Gujarati)','phone'=>'Phone','whatsapp'=>'WhatsApp',
        'email'=>'Email','address'=>'Address','address_gu'=>'Address (Gujarati)','hours'=>'Hours','hours_gu'=>'Hours (Gujarati)',
        'instagram_url'=>'Instagram HTTPS URL','facebook_url'=>'Facebook HTTPS URL','site_url'=>'Published site HTTPS URL',
        'map_query'=>'Google Maps search text (optional)','review_score'=>'Aggregate rating','review_count'=>'Review count','default_language'=>'Default language'];
    if ($action === 'save') {
        $values = [];
        $newImage = '';
        $heroImage = '';
        try {
            foreach ($labels as $key => $label) {
                $value = input($_POST,$key);
                $required = in_array($key,['studio_name','tagline','phone','whatsapp','email','address','hours','owner','locality'],true);
                $valid = validLength($value,$required ? 1 : 0,str_ends_with($key,'_url') ? 2000 : 500);
                if ($key === 'email') { $valid = $valid && filter_var($value,FILTER_VALIDATE_EMAIL); }
                if (in_array($key,['phone','whatsapp'],true)) { $valid = $valid && mobile($value) !== ''; }
                if (str_ends_with($key,'_url')) { $valid = $valid && ($value === '' || safeLink($value) !== ''); }
                if ($key === 'default_language') { $valid = in_array($value,['en','gu'],true); }
                if (!$valid) { throw new DomainException($label . ' is invalid.'); }
                $values[$key] = $value;
            }
            if (($_FILES['logo']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $newImage = saveImage($_FILES['logo']);
                $values['logo_path'] = $newImage;
            } elseif (input($_POST,'remove_logo') === '1') {
                $values['logo_path'] = '';
            }
            $values['hero_is_sample'] = input($_POST,'hero_is_sample') === '1' ? '1' : '0';
            if (($_FILES['hero']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                $heroImage = saveImage($_FILES['hero']);
                $values['hero_image'] = $heroImage;
            } elseif (input($_POST,'remove_hero') === '1') {
                $values['hero_image'] = 'assets/images/wedding-cover.webp';
                $values['hero_is_sample'] = '1';
            }
            $db->beginTransaction();
            foreach ($values as $key=>$value) {
                query($db,'INSERT INTO settings (name,value) VALUES (?,?) ON DUPLICATE KEY UPDATE value=VALUES(value)',[$key,$value]);
            }
            $db->commit();
        } catch (Throwable $exception) {
            if ($db->inTransaction()) { $db->rollBack(); }
            removeImage($newImage);
            removeImage($heroImage);
            $error = $exception instanceof DomainException ? $exception->getMessage() : 'Settings could not be saved. Check the database connection and uploads directory.';
        }
        if (!$error) {
            if (array_key_exists('logo_path',$values)) { removeImage($studio['logo_path'] ?? ''); }
            if (array_key_exists('hero_image',$values)) { removeImage($studio['hero_image'] ?? ''); }
            ownerLog($db,'update_settings');
            adminNotice('Website settings saved.', 'view=settings');
        }
    }
    adminStart('Website settings');
    if ($error) { echo '<p role="alert" class="form-errors">' . escape($error) . '</p>'; }
    ?>
    <form method="post" enctype="multipart/form-data" class="admin-form"><?php csrfField(); ?><div class="form-grid">
    <?php foreach ($labels as $key => $label): ?>
    <?php adminField($key,$label,$studio,$key === 'default_language' ? 'select' : 'text',['en'=>'English','gu'=>'Gujarati']); ?>
    <?php endforeach; ?>
    <label>Upload homepage photograph<input type="file" name="hero" accept="image/jpeg,image/png,image/webp"></label>
    <?php adminField('hero_is_sample','Label homepage photograph as illustrative',$studio,'checkbox');
    if (!empty($studio['hero_image']) && $studio['hero_image'] !== 'assets/images/wedding-cover.webp') { adminField('remove_hero','Restore sample homepage photograph',[],'checkbox'); } ?>
    <label>Upload logo<input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label>
    <?php if (!empty($studio['logo_path'])) { adminField('remove_logo','Remove current logo',[],'checkbox'); } ?>
    </div><button class="button button-dark" name="action" value="save">Save settings</button></form>
    <?php adminEnd();
    return;
}

$albums = $db->query('SELECT id,title_en FROM gallery_albums ORDER BY id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
$albumId = (int) input($_GET,'album');
if (!$albumId && $albums) { $albumId = (int) array_key_first($albums); }
if ($albumId && isset($albums[$albumId]) && $_SERVER['REQUEST_METHOD'] === 'POST') {
    $created = [];
    $removed = '';
    try {
        $db->beginTransaction();
        query($db,'SELECT id FROM gallery_albums WHERE id=? FOR UPDATE',[$albumId]);
        if ($action === 'upload') {
            $files = $_FILES['images'] ?? [];
            $names = $files['name'] ?? [];
            if (!is_array($names) || !$names || count($names) > 12) {
                throw new DomainException('Choose between 1 and 12 images at a time.');
            }
            $order = (int) query($db,'SELECT COALESCE(MAX(sort_order),0) FROM gallery_images WHERE album_id=?',[$albumId])->fetchColumn();
            foreach ($names as $index=>$name) {
                $filename = saveImage(['name'=>$name,'error'=>$files['error'][$index],'size'=>$files['size'][$index],'tmp_name'=>$files['tmp_name'][$index]]);
                $created[] = $filename;
                query($db,'INSERT INTO gallery_images (album_id,file_path,sort_order) VALUES (?,?,?)',[$albumId,$filename,++$order]);
            }
        } else {
            $imageId = (int) input($_POST,'image');
            $image = query($db,'SELECT * FROM gallery_images WHERE id=? AND album_id=?',[$imageId,$albumId])->fetch();
            if (!$image) { throw new DomainException('Photograph is no longer in this album.'); }
            if ($action === 'delete') {
                query($db,'DELETE FROM gallery_images WHERE id=?',[$imageId]);
                $removed = $image['file_path'];
            } elseif ($action === 'cover') {
                query($db,'UPDATE gallery_images SET is_cover=0 WHERE album_id=? AND is_cover=1',[$albumId]);
                query($db,'UPDATE gallery_images SET is_cover=1 WHERE id=?',[$imageId]);
            } elseif ($action === 'save') {
                $en = input($_POST,'caption_en'); $gu = input($_POST,'caption_gu');
                $destination = (int) input($_POST,'album_id');
                if (!validLength($en,0,255) || !validLength($gu,0,255) || !isset($albums[$destination])) {
                    throw new DomainException('Check the captions and destination album.');
                }
                query($db,'UPDATE gallery_images SET caption_en=?,caption_gu=?,is_cover=?,album_id=? WHERE id=?',
                    [$en,$gu,$destination === $albumId ? $image['is_cover'] : 0,$destination,$imageId]);
            } else {
                throw new DomainException('Choose a gallery action.');
            }
        }
        $db->commit();
    } catch (Throwable $exception) {
        if ($db->inTransaction()) { $db->rollBack(); }
        foreach ($created as $filename) { removeImage($filename); }
        $error = $exception instanceof DomainException ? $exception->getMessage() : 'The gallery update failed. Check the uploads directory and retry.';
    }
    if (!$error) {
        removeImage($removed);
        ownerLog($db,'gallery_' . $action,'gallery_albums',$albumId);
        adminNotice('Gallery updated.', 'view=gallery&album=' . $albumId);
    }
}
adminStart('Gallery');
?>
<p><?= adminLink('Manage categories','view=categories') ?> · <?= adminLink('Manage albums','view=albums') ?></p>
<?php if (!$albums): ?><p class="owner-empty">Create an album before uploading photographs.</p>
<?php else: ?>
<form method="get" class="owner-filter"><input type="hidden" name="view" value="gallery"><label>Album <select name="album">
    <?php foreach ($albums as $id=>$name): ?><option value="<?= (int) $id ?>"<?= $albumId === (int) $id ? ' selected' : '' ?>><?= escape($name) ?></option><?php endforeach; ?>
</select></label><button class="button button-dark">Open album</button></form>
<?php if ($error): ?><p role="alert" class="form-errors"><?= escape($error) ?></p><?php endif; ?>
<?php if (isset($albums[$albumId])): ?>
<form method="post" enctype="multipart/form-data" class="admin-form"><?php csrfField(); ?>
    <label>Upload photographs (JPEG, PNG, WebP)<input type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required></label>
    <button class="button button-dark" name="action" value="upload">Upload to album</button>
</form>
<div class="owner-gallery">
<?php foreach (query($db,'SELECT * FROM gallery_images WHERE album_id=? ORDER BY sort_order,id',[$albumId])->fetchAll() as $image): ?>
<article>
    <img src="<?= escape('../' . mediaUrl($image['file_path'])) ?>" alt="" loading="lazy">
    <form class="admin-form" method="post"><?php csrfField(); ?><input type="hidden" name="image" value="<?= (int) $image['id'] ?>">
        <?php adminField('caption_en','Caption (English)',$image); adminField('caption_gu','Caption (Gujarati)',$image);
        adminField('album_id','Album',$image,'select',$albums,true); ?>
        <button class="button button-dark" name="action" value="save">Save image</button>
        <?php if ($image['is_cover']): ?><p>Current cover</p><?php else: ?><button class="button button-dark" name="action" value="cover">Set cover</button><?php endif; ?>
        <details><summary>Delete image</summary><button class="button button-dark" name="action" value="delete" formnovalidate>Confirm deletion</button></details>
    </form>
</article>
<?php endforeach; ?>
</div>
<?php endif; endif;
adminEnd();
