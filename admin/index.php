<?php
declare(strict_types=1);

require __DIR__ . '/../includes/bootstrap.php';
require __DIR__ . '/../includes/admin-layout.php';
require __DIR__ . '/../includes/forms.php';
header('Cache-Control: no-store');
header('X-Robots-Tag: noindex, nofollow');

$method = $_SERVER['REQUEST_METHOD'];
$action = input($_POST, 'action');
$view = input($_GET, 'view') ?: 'dashboard';
if ($method === 'POST') {
    checkCsrf();
}

if ($method === 'POST' && $action === 'logout') {
    $_SESSION = [];
    session_regenerate_id(true);
    redirect('index.php');
}

if (empty($_SESSION['admin'])) {
    $owner = $db->query('SELECT id,email,password_hash FROM admins WHERE id=1')->fetch();
    $error = '';
    $setup = !$owner && strlen($config['setup_token'] ?? '') >= 32;
    if ($method === 'POST' && in_array($action,['login','setup'],true)) {
        $email = input($_POST,'email');
        $password = is_string($_POST['password'] ?? null) ? $_POST['password'] : '';
        $identifier = 'auth:' . hash('sha256', $_SERVER['REMOTE_ADDR'] ?? 'local');
        $recent = query($db, 'SELECT COUNT(*) FROM activity_logs WHERE action=? AND created_at >= CURRENT_TIMESTAMP - INTERVAL 15 MINUTE', [$identifier])->fetchColumn();
        if ($recent >= 8) {
            http_response_code(429);
            $error = 'Too many attempts. Please wait 15 minutes and try again.';
        } else {
            ownerLog($db, $identifier);
            if ($setup && $action === 'setup' && hash_equals($config['setup_token'], input($_POST,'token'))
                && validLength($email,1,254) && filter_var($email,FILTER_VALIDATE_EMAIL) && strlen($password) >= 12 && strlen($password) <= 72) {
                try {
                    query($db, 'INSERT INTO admins (id,email,password_hash) VALUES (1,?,?)', [$email,password_hash($password,PASSWORD_DEFAULT)]);
                    $owner = ['id'=>1];
                } catch (PDOException $exception) {
                    $error = 'The owner account could not be created. Reload this page to retry.';
                }
            } elseif ($action === 'login' && $owner && strlen($password) <= 72
                && password_verify($password,$owner['password_hash']) && strcasecmp($owner['email'],$email) === 0) {
                if (password_needs_rehash($owner['password_hash'],PASSWORD_DEFAULT)) {
                    query($db,'UPDATE admins SET password_hash=? WHERE id=1',[password_hash($password,PASSWORD_DEFAULT)]);
                }
            } else {
                $error = $setup ? 'Check the setup token, email, and password length.' : 'The email or password is incorrect.';
            }
            if ($error === '') {
                session_regenerate_id(true);
                unset($_SESSION['csrf']);
                $_SESSION['admin'] = (int) $owner['id'];
                query($db,'DELETE FROM activity_logs WHERE action=?',[$identifier]);
                ownerLog($db,'owner_login');
                redirect('index.php');
            }
        }
    }
    adminStart($setup ? 'Create the studio owner' : 'Studio owner sign in', false);
    if (!$owner && !$setup): ?>
        <p class="owner-empty">Configure a private setup token of at least 32 characters to create the owner account. See the installation guide.</p>
    <?php else: ?>
        <?php if ($error): ?><p class="form-errors" role="alert"><?= escape($error) ?></p><?php endif; ?>
        <form method="post" class="admin-form"><?php csrfField(); ?>
            <label>Email<input name="email" type="email" autocomplete="username" required maxlength="254"></label>
            <?php if ($setup): ?><label>Private setup token<input name="token" type="password" autocomplete="off" required></label><?php endif; ?>
            <label>Password<input name="password" type="password" autocomplete="<?= $setup ? 'new-password' : 'current-password' ?>" <?= $setup ? 'minlength="12"' : '' ?> maxlength="72" required></label>
            <button class="button button-dark" name="action" value="<?= $setup ? 'setup' : 'login' ?>"><?= $setup ? 'Create owner account' : 'Sign in' ?></button>
        </form>
    <?php endif;
    adminEnd();
    exit;
}

if (in_array($view,['services','packages','testimonials','categories','albums'],true)) {
    require __DIR__ . '/../includes/admin-content.php';
} elseif (in_array($view,['dashboard','bookings','customers','enquiries','payments','reports','receipt'],true)) {
    require __DIR__ . '/../includes/admin-operations.php';
} elseif (in_array($view,['gallery','settings','password'],true)) {
    require __DIR__ . '/../includes/admin-settings.php';
} else {
    http_response_code(404);
    adminStart('Page not found');
    adminEnd();
}
