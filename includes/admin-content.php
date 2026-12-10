<?php
declare(strict_types=1);

$bilingualNames = ['name_en'=>['Name (English)','text',160,true], 'name_gu'=>['Name (Gujarati)','text',160,true]];
$bilingualDescriptions = ['description_en'=>['Description (English)','textarea',3000], 'description_gu'=>['Description (Gujarati)','textarea',3000]];
$categoryOptions = $db->query('SELECT id,name_en FROM gallery_categories ORDER BY name_en')->fetchAll(PDO::FETCH_KEY_PAIR);
$definitions = [
    'services' => ['Services','services','name_en', ['slug'=>['Slug','slug',100,true]] + $bilingualNames + $bilingualDescriptions + [
        'sort_order'=>['Sort order','integer',65535,true], 'is_active'=>['Active','checkbox',0],
    ]],
    'packages' => ['Packages','packages','name_en', $bilingualNames + $bilingualDescriptions + [
        'price'=>['Price in INR (blank for a quote)','number',0], 'features_en'=>['Features, one per line (English)','textarea',3000],
        'features_gu'=>['Features, one per line (Gujarati)','textarea',3000], 'is_sample'=>['Illustrative sample','checkbox',0],
        'is_active'=>['Active','checkbox',0],
    ]],
    'testimonials' => ['Testimonials','testimonials','reviewer_name', [
        'reviewer_name'=>['Reviewer name','text',150,true], 'quote_en'=>['Review (English)','textarea',3000,true],
        'quote_gu'=>['Review (Gujarati)','textarea',3000], 'rating'=>['Rating','select',0,true, [1=>'1 / 5',2=>'2 / 5',3=>'3 / 5',4=>'4 / 5',5=>'5 / 5']],
        'is_published'=>['Published','checkbox',0],
    ]],
    'categories' => ['Gallery categories','gallery_categories','name_en', ['slug'=>['Slug','slug',100,true]] + $bilingualNames],
    'albums' => ['Gallery albums','gallery_albums','title_en', [
        'category_id'=>['Category','select',0,true,[''=>'Choose a category']+$categoryOptions], 'slug'=>['Slug','slug',120,true],
        'title_en'=>['Title (English)','text',160,true], 'title_gu'=>['Title (Gujarati)','text',160,true],
    ] + $bilingualDescriptions + [
        'video_url'=>['Film or reel HTTPS URL','url',500], 'is_published'=>['Published','checkbox',0],
        'is_sample'=>['Illustrative sample','checkbox',0],
    ]],
];
[$title, $table, $titleField, $fields] = $definitions[$view];
if (in_array($view,['packages','categories'],true)) {
    $fields['name_en'][2] = 120;
    $fields['name_gu'][2] = 120;
}
$id = max(0, (int) input($_GET,'id'));
$row = $id ? query($db, "SELECT * FROM {$table} WHERE id=?", [$id])->fetch() : [];
if ($id && !$row) {
    http_response_code(404);
    adminStart('Record unavailable');
    adminEnd();
    return;
}
if (!$id) {
    $row = ['sort_order'=>0, 'rating'=>5, 'is_active'=>1];
}
$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if ($action === 'delete' && $id) {
        try {
            $childImages = $view === 'albums'
                ? query($db,'SELECT file_path FROM gallery_images WHERE album_id=?',[$id])->fetchAll(PDO::FETCH_COLUMN) : [];
            query($db,"DELETE FROM {$table} WHERE id=?",[$id]);
            foreach ($childImages as $filename) { removeImage($filename); }
            if ($view === 'services') { removeImage($row['image_path'] ?? ''); }
            ownerLog($db,'delete',$table,$id);
            adminNotice('Record deleted.', 'view=' . $view);
        } catch (PDOException $exception) {
            $errors[] = 'This record could not be deleted. Check whether other records still reference it.';
        }
    }
    if ($action === 'save') {
        $values = [];
        $newImage = '';
        $oldImage = $row['image_path'] ?? '';
        foreach ($fields as $name => $definition) {
            [$label,$type,$limit] = $definition;
            $required = $definition[3] ?? false;
            $value = input($_POST,$name);
            $valid = match ($type) {
                'checkbox' => true,
                'integer' => ctype_digit($value) && (int) $value <= $limit,
                'slug' => validLength($value,1,$limit) && preg_match('/^[a-z0-9]+(?:-[a-z0-9]+)*$/D',$value),
                'select' => ($value !== '' || !$required) && array_key_exists($value,$definition[4]),
                'url' => $value === '' || (validLength($value,1,$limit) && safeLink($value) !== ''),
                'number' => isMoney($value) || (!$required && $value === ''),
                default => validLength($value,$required ? 1 : 0,$limit),
            };
            if (!$valid) { $errors[] = $label . ' is invalid. Check its format or length.'; }
            $values[$name] = $type === 'checkbox' ? (int) ($value === '1') : ($value === '' ? null : $value);
        }
        if (!$errors) {
            try {
                if ($view === 'services' && ($_FILES['image']['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $newImage = saveImage($_FILES['image']);
                    $values['image_path'] = $newImage;
                }
                if ($view === 'services' && !$newImage && input($_POST,'remove_image') === '1') {
                    $values['image_path'] = null;
                }
                $columns = array_keys($values);
                if ($id) {
                    $set = implode(',', array_map(fn ($column) => $column . '=?', $columns));
                    query($db,"UPDATE {$table} SET {$set} WHERE id=?", [...array_values($values),$id]);
                } else {
                    $placeholders = implode(',', array_fill(0,count($columns),'?'));
                    query($db,"INSERT INTO {$table} (" . implode(',',$columns) . ") VALUES ({$placeholders})",array_values($values));
                    $id = (int) $db->lastInsertId();
                }
            } catch (PDOException $exception) {
                $errors[] = 'Could not save the record. Check for a duplicate slug or an unavailable category.';
            } catch (DomainException | RuntimeException $exception) {
                $errors[] = $exception->getMessage();
            }
            if (!$errors) {
                if (array_key_exists('image_path',$values) && $oldImage !== '') { removeImage($oldImage); }
                ownerLog($db,'save',$table,$id);
                adminNotice('Record saved.', 'view=' . $view . '&id=' . $id);
            }
            if ($newImage !== '') { removeImage($newImage); }
        }
        $row = $values + $row;
    }
}
adminStart($title);
?>
<p><?= adminLink('Add new', 'view=' . $view . '&new=1') ?><?php if (in_array($view,['categories','albums'],true)): ?> · <?= adminLink('Manage album photographs','view=gallery') ?><?php endif; ?></p>
<?php if ($errors): ?><ul class="form-errors"><?php foreach ($errors as $error): ?><li><?= escape($error) ?></li><?php endforeach; ?></ul><?php endif; ?>
<?php if ($id || isset($_GET['new']) || $errors): ?>
<form class="admin-form" method="post" enctype="multipart/form-data">
    <?php csrfField(); ?>
    <div class="form-grid">
    <?php foreach ($fields as $name => $definition): ?>
        <?php adminField($name,$definition[0],$row,in_array($definition[1],['slug','integer'],true) ? 'text' : $definition[1],$definition[4] ?? [],$definition[3] ?? false); ?>
    <?php endforeach; ?>
    <?php if ($view === 'services'): ?>
        <label>Upload service image<input type="file" name="image" accept="image/jpeg,image/png,image/webp"></label>
        <?php if ($id && !empty($row['image_path'])): ?><?php adminField('remove_image','Remove current image',[],'checkbox'); ?><?php endif; ?>
    <?php endif; ?>
    </div>
    <button name="action" value="save" class="button button-dark">Save record</button>
    <?php if ($view==='albums' && $id): ?><?= adminLink('Edit photographs','view=gallery&album=' . $id) ?><?php endif; ?>
</form>
<?php if ($id): ?>
<details><summary>Delete record</summary><form class="admin-form" method="post"><?php csrfField(); ?><button class="button button-dark" name="action" value="delete">Confirm deletion</button></form></details>
<?php endif; endif;
$records = $db->query("SELECT * FROM {$table} ORDER BY id DESC")->fetchAll();
$rows = [];
foreach ($records as $item) {
    $label = array_key_exists('is_published',$item) ? ($item['is_published'] ? 'Published' : 'Hidden') : (array_key_exists('is_active',$item) ? ($item['is_active'] ? 'Active' : 'Inactive') : '');
    $rows[] = [escape($item[$titleField]),escape($label),adminLink('Edit','view=' . $view . '&id=' . $item['id'])];
}
ownerTable(['Name','State','Action'],$rows);
adminEnd();
