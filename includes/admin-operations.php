<?php
declare(strict_types=1);

$id = (int) input($_GET,'id');
$search = input($_GET,'q');
$like = '%' . $search . '%';
$start = input($_GET,'from');
$end = input($_GET,'to');
$statuses = ['pending'=>'Pending','confirmed'=>'Confirmed','rejected'=>'Rejected','completed'=>'Completed','cancelled'=>'Cancelled'];
$methods = ['cash'=>'Cash','upi'=>'UPI','bank_transfer'=>'Bank transfer','other'=>'Other'];
$error = '';
if (($start !== '' && !validDate($start)) || ($end !== '' && !validDate($end)) || ($start !== '' && $end !== '' && $start > $end)) {
    $error = 'Choose a valid date range.';
    $start = $end = '';
}

function filters(string $view, string $search, string $start = '', string $end = '', array $options = [], string $option = '', string $label = 'Status'): void
{
    ?>
    <form method="get" class="owner-filter">
        <input type="hidden" name="view" value="<?= $view ?>">
        <?php if ($view !== 'reports'): ?><label>Search <input name="q" value="<?= escape($search) ?>"></label><?php endif; ?>
        <?php if (in_array($view,['bookings','payments','reports'],true)): ?>
        <label>From <input type="date" name="from" value="<?= escape($start) ?>"></label>
        <label>To <input type="date" name="to" value="<?= escape($end) ?>"></label>
        <?php endif; ?>
        <?php if ($options): ?><label><?= escape($label) ?> <select name="<?= $view === 'reports' ? 'type' : 'status' ?>">
        <?php foreach ($options as $key=>$text): ?><option value="<?= escape($key) ?>"<?= $key===$option ? ' selected' : '' ?>><?= escape($text) ?></option><?php endforeach; ?>
        </select></label><?php endif; ?>
        <button class="button button-dark">Apply</button>
        <?php if ($view === 'reports'): ?><button name="export" value="csv" class="button button-dark">Download CSV</button><?php endif; ?>
    </form>
    <?php
}

function bookingRows(array $records): array
{
    return array_map(fn (array $row) => [
        adminLink($row['reference'],'view=bookings&id=' . $row['id']),escape($row['full_name']),escape($row['event_type']),
        escape($row['event_date']),escape(ucfirst($row['status'])),
    ],$records);
}

function dateFilters(string $column, string $start, string $end): array
{
    return [
        ($start !== '' ? " AND {$column} >= ?" : '') . ($end !== '' ? " AND {$column} <= ?" : ''),
        array_values(array_filter([$start,$end],fn ($date) => $date !== '')),
    ];
}

function ownerError(string $error): void
{
    if ($error !== '') { echo '<p class="form-errors" role="alert">' . escape($error) . '</p>'; }
}

if ($view === 'dashboard') {
    $counts = $db->query("SELECT COUNT(*) total, SUM(status='pending') pending, SUM(status='confirmed') confirmed, SUM(status='completed') completed FROM bookings")->fetch();
    $metrics = [
        'Bookings' => $counts['total'], 'Pending' => $counts['pending'] ?? 0, 'Confirmed' => $counts['confirmed'] ?? 0, 'Completed' => $counts['completed'] ?? 0,
        'Customers' => $db->query('SELECT COUNT(*) FROM customers')->fetchColumn(),
        'Enquiries' => $db->query('SELECT COUNT(*) FROM enquiries')->fetchColumn(),
        'Unread enquiries' => $db->query("SELECT COUNT(*) FROM enquiries WHERE status='unread'")->fetchColumn(),
        'Recorded revenue' => money($db->query('SELECT COALESCE(SUM(amount),0) FROM payments')->fetchColumn()),
    ];
    $recent = $db->query('SELECT b.*,c.full_name FROM bookings b JOIN customers c ON c.id=b.customer_id ORDER BY b.id DESC LIMIT 8')->fetchAll();
    $messages = $db->query('SELECT id,full_name,subject,status FROM enquiries ORDER BY id DESC LIMIT 8')->fetchAll();
    $months = $db->query("SELECT DATE_FORMAT(created_at,'%Y-%m') month, COUNT(*) total FROM bookings GROUP BY month ORDER BY month DESC LIMIT 12")->fetchAll();
    adminStart('Studio overview');
    ?>
    <dl class="owner-metrics"><?php foreach ($metrics as $label=>$count): ?><div><dt><?= escape($label) ?></dt><dd><?= escape((string) $count) ?></dd></div><?php endforeach; ?></dl>
    <h2>Recent bookings</h2><?php ownerTable(['Reference','Customer','Event','Date','Status'],bookingRows($recent)); ?>
    <h2>Recent enquiries</h2><?php ownerTable(['Sender','Subject','Status'],array_map(fn ($item) => [adminLink($item['full_name'],'view=enquiries&id=' . $item['id']),escape($item['subject'] ?? 'General enquiry'),escape(ucfirst($item['status']))],$messages)); ?>
    <h2>Monthly booking requests</h2><?php ownerTable(['Month','Requests'],array_map(fn ($item) => [escape($item['month']),escape((string) $item['total'])],$months));
    adminEnd();
    return;
}

if ($view === 'bookings') {
    $booking = $id ? query($db,'SELECT b.*,COALESCE(b.contact_name,c.full_name) full_name,COALESCE(b.contact_email,c.email) email,c.phone FROM bookings b JOIN customers c ON c.id=b.customer_id WHERE b.id=?',[$id])->fetch() : null;
    if ($id && !$booking) { http_response_code(404); $error = 'Booking unavailable.'; }
    $packages = [''=>'No package'] + $db->query('SELECT id,name_en FROM packages ORDER BY id')->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($booking && $action === 'save') {
        $status = input($_POST,'status');
        $date = input($_POST,'event_date');
        $type = input($_POST,'event_type');
        $venue = input($_POST,'event_location');
        $requirements = input($_POST,'requirements');
        $notes = input($_POST,'studio_notes');
        $price = input($_POST,'quoted_price');
        $package = input($_POST,'package_id');
        if (!isset($statuses[$status]) || !validDate($date) || !validLength($type,1,120) || !validLength($venue,2,255)
            || !validLength($requirements,0,3000) || !validLength($notes,0,6000)
            || ($price !== '' && !isMoney($price)) || !array_key_exists($package,$packages)) {
            $error = 'Check the date, package, price, status, and required event details.';
        } else {
            try {
                query($db,'UPDATE bookings SET status=?,event_date=?,event_type=?,event_location=?,requirements=?,studio_notes=?,quoted_price=?,package_id=? WHERE id=?',
                    [$status,$date,$type,$venue,$requirements,$notes,$price === '' ? null : $price,$package ?: null,$id]);
            } catch (PDOException $exception) {
                $error = ($exception->errorInfo[1] ?? null) === 1062
                    ? 'A confirmed or completed booking already reserves that date.' : 'The booking could not be updated.';
            }
        }
        if (!$error) {
            ownerLog($db,'update_booking','bookings',$id);
            adminNotice('Booking updated. Use the contact links to share the status with the customer.', 'view=bookings&id=' . $id);
        }
        $booking = array_intersect_key($_POST, array_flip(['event_type','event_date','event_location','requirements','studio_notes','quoted_price','package_id','status'])) + $booking;
        foreach ($booking as $key=>$value) { if (is_array($value)) { $booking[$key]=''; } }
    }
    adminStart($booking ? 'Booking ' . $booking['reference'] : 'Bookings');
    ownerError($error);
    if ($booking):
        $confirmation = 'Hello ' . $booking['full_name'] . ', your Krishna Wedding Studio booking ' . $booking['reference']
            . ' for ' . $booking['event_date'] . ' is ' . $booking['status'] . '.';
        $paid = query($db,'SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id=?',[$id])->fetchColumn(); ?>
    <p><?= adminLink('All bookings','view=bookings') ?> · <?= adminLink($booking['full_name'],'view=customers&id=' . $booking['customer_id']) ?> · <?= adminLink('Payments','view=payments&booking=' . $id) ?></p>
    <p><?php if ($booking['phone']): ?><a class="owner-link" href="<?= escape(whatsappLink($booking['phone'],$confirmation)) ?>">WhatsApp customer</a><?php endif; ?>
    <?php if ($booking['email']): ?> · <a class="owner-link" href="mailto:<?= escape($booking['email']) ?>?subject=<?= rawurlencode('Booking ' . $booking['reference']) ?>&amp;body=<?= rawurlencode($confirmation) ?>">Prepare email</a><?php endif; ?></p>
    <p>Recorded payments <?= escape(money($paid)) ?> · Balance <?= $booking['quoted_price'] === null || $booking['quoted_price'] === '' ? 'quote needed' : escape(money((float) $booking['quoted_price'] - (float) $paid)) ?></p>
    <form method="post" class="admin-form"><?php csrfField(); ?><div class="form-grid">
        <?php adminField('status','Status',$booking,'select',$statuses,true); adminField('event_date','Event date',$booking,'date',[],true);
        adminField('event_type','Event type',$booking,'text',[],true); adminField('event_location','Location',$booking,'text',[],true);
        adminField('package_id','Package',$booking,'select',$packages); adminField('quoted_price','Quoted total in INR',$booking,'number');
        adminField('requirements','Requirements',$booking,'textarea'); adminField('studio_notes','Private studio notes',$booking,'textarea'); ?>
    </div><button name="action" value="save" class="button button-dark">Save booking</button></form>
    <?php else:
        $status = input($_GET,'status');
        [$range,$values] = dateFilters('b.event_date',$start,$end);
        $sql = 'SELECT b.*,c.full_name FROM bookings b JOIN customers c ON c.id=b.customer_id WHERE (b.reference LIKE ? OR c.full_name LIKE ? OR c.phone LIKE ?)' . $range;
        $values = [$like,$like,$like,...$values];
        if (isset($statuses[$status])) { $sql .= ' AND b.status=?'; $values[] = $status; }
        $records = query($db,$sql . ' ORDER BY b.event_date DESC,b.id DESC LIMIT 200',$values)->fetchAll();
        filters('bookings',$search,$start,$end,[''=>'All statuses']+$statuses,$status);
        ownerTable(['Reference','Customer','Event','Date','Status'],bookingRows($records));
    endif;
    adminEnd();
    return;
}

if ($view === 'customers') {
    $customer = $id ? query($db,'SELECT * FROM customers WHERE id=?',[$id])->fetch() : null;
    if ($id && !$customer) { http_response_code(404); $error = 'Customer unavailable.'; }
    if ($customer && $action === 'save') {
        $name = input($_POST,'full_name'); $number = mobile(input($_POST,'phone')); $email = input($_POST,'email');
        if (!validLength($name,2,150) || !$number || ($email !== '' && (!validLength($email,1,254) || !filter_var($email,FILTER_VALIDATE_EMAIL)))) {
            $error = 'Check the customer’s name, phone, and email.';
        } else {
            try {
                query($db,'UPDATE customers SET full_name=?,phone=?,email=? WHERE id=?',[$name,$number,$email ?: null,$id]);
                ownerLog($db,'update_customer','customers',$id);
                adminNotice('Customer updated.', 'view=customers&id=' . $id);
            } catch (PDOException $exception) {
                $error = 'Customer could not be saved. That phone may belong to another customer.';
            }
        }
    }
    adminStart($customer ? $customer['full_name'] : 'Customers');
    ownerError($error);
    if ($customer): ?>
    <p><?= adminLink('All customers','view=customers') ?> · <a class="owner-link" href="<?= escape(whatsappLink($customer['phone'],'Hello from Krishna Wedding Studio!')) ?>">WhatsApp customer</a></p>
    <form method="post" class="admin-form"><?php csrfField(); ?><div class="form-grid">
    <?php adminField('full_name','Full name',$customer,'text',[],true); adminField('phone','Phone',$customer,'tel',[],true); adminField('email','Email',$customer,'email'); ?>
    </div><button name="action" value="save" class="button button-dark">Save customer</button></form>
    <h2>Booking history</h2>
    <?php ownerTable(['Reference','Customer','Event','Date','Status'],bookingRows(query($db,'SELECT b.*,c.full_name FROM bookings b JOIN customers c ON c.id=b.customer_id WHERE c.id=? ORDER BY b.event_date DESC',[$id])->fetchAll()));
    else:
        filters('customers',$search);
        $customers = query($db,'SELECT * FROM customers WHERE full_name LIKE ? OR phone LIKE ? OR email LIKE ? ORDER BY id DESC LIMIT 200',[$like,$like,$like])->fetchAll();
        ownerTable(['Name','Phone','Email'],array_map(fn ($row) => [adminLink($row['full_name'],'view=customers&id='.$row['id']),escape($row['phone']),escape($row['email'] ?? '')],$customers));
    endif;
    adminEnd();
    return;
}

if ($view === 'enquiries') {
    $item = $id ? query($db,'SELECT * FROM enquiries WHERE id=?',[$id])->fetch() : null;
    $options = ['unread'=>'Unread','read'=>'Read','replied'=>'Replied'];
    if ($id && !$item) { http_response_code(404); $error = 'Enquiry unavailable.'; }
    if ($item && $action === 'save' && isset($options[input($_POST,'status')])) {
        query($db,'UPDATE enquiries SET status=? WHERE id=?',[input($_POST,'status'),$id]);
        ownerLog($db,'update_enquiry','enquiries',$id);
        adminNotice('Enquiry state saved.', 'view=enquiries&id=' . $id);
    }
    adminStart($item ? ($item['subject'] ?: 'General enquiry') : 'Enquiries');
    ownerError($error);
    if ($item): ?>
        <p><?= adminLink('All enquiries','view=enquiries') ?> · <?= escape($item['full_name']) ?> · <?= escape($item['created_at']) ?></p>
        <p><?php if ($item['email']): ?><a class="owner-link" href="mailto:<?= escape($item['email']) ?>"><?= escape($item['email']) ?></a><?php endif; ?>
        <?php if ($item['phone']): ?> · <a class="owner-link" href="<?= escape(whatsappLink($item['phone'],'Hello from Krishna Wedding Studio!')) ?>">Open WhatsApp</a><?php endif; ?></p>
        <p class="owner-empty"><?= nl2br(escape($item['message'])) ?></p>
        <form method="post" class="admin-form"><?php csrfField(); adminField('status','Status',$item,'select',$options,true); ?>
        <button name="action" value="save" class="button button-dark">Save status</button></form>
    <?php else:
        $status = input($_GET,'status');
        $args = [$like,$like,$like];
        $sql = 'SELECT * FROM enquiries WHERE (full_name LIKE ? OR email LIKE ? OR subject LIKE ?)';
        if (isset($options[$status])) { $sql .= ' AND status=?'; $args[] = $status; }
        filters('enquiries',$search,'','',[''=>'All states']+$options,$status);
        ownerTable(['Sender','Subject','Date','State'],array_map(fn ($row) => [adminLink($row['full_name'],'view=enquiries&id='.$row['id']),escape($row['subject'] ?: 'General enquiry'),escape($row['created_at']),escape($options[$row['status']])],
            query($db,$sql.' ORDER BY id DESC LIMIT 200',$args)->fetchAll()));
    endif;
    adminEnd();
    return;
}

if ($view === 'payments') {
    $bookingId = (int) input($_GET,'booking');
    $bookingOptions = [''=>'Choose booking'] + $db->query('SELECT id,reference FROM bookings ORDER BY id DESC')->fetchAll(PDO::FETCH_KEY_PAIR);
    if ($action === 'record') {
        $booking = (int) input($_POST,'booking_id');
        $amount = input($_POST,'amount'); $method = input($_POST,'method'); $kind = input($_POST,'kind');
        $date = input($_POST,'paid_on'); $reference = input($_POST,'transaction_reference');
        if (!isset($bookingOptions[$booking]) || !isMoney($amount) || (float) $amount <= 0 || !isset($methods[$method])
            || !in_array($kind,['advance','additional'],true) || !validDate($date) || $date > date('Y-m-d') || !validLength($reference,0,120)) {
            $error = 'Select a booking and payment method and enter a positive amount and valid payment date.';
        } else {
            $key = submissionKey($_POST);
            if ($key === '') { adminNotice('Reload the form before submitting.', 'view=payments'); }
            $receipt = 'KWR-' . strtoupper(bin2hex(random_bytes(6)));
            try {
                $recorded = query($db,'INSERT INTO payments (booking_id,receipt_number,amount,method,kind,transaction_reference,paid_on,submission_key) VALUES (?,?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id)',
                    [$booking,$receipt,$amount,$method,$kind,$reference ?: null,$date,$key])->rowCount() === 1;
                $payment = (int) query($db,'SELECT id FROM payments WHERE submission_key=?',[$key])->fetchColumn();
                if (!$payment) { throw new PDOException('Receipt number collision'); }
                if ($recorded) { ownerLog($db,'record_payment','payments',$payment); }
                adminNotice('Payment recorded.', 'view=receipt&id=' . $payment);
            } catch (PDOException $exception) {
                $error = 'The payment could not be recorded.';
            }
        }
    }
    [$range,$args] = dateFilters('p.paid_on',$start,$end);
    $sql = 'SELECT p.*,b.reference FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE (p.receipt_number LIKE ? OR b.reference LIKE ? OR p.transaction_reference LIKE ?)' . $range;
    $args = [$like,$like,$like,...$args];
    if ($bookingId) { $sql .= ' AND p.booking_id=?'; $args[] = $bookingId; }
    $payments = query($db,$sql . ' ORDER BY p.paid_on DESC,p.id DESC LIMIT 200',$args)->fetchAll();
    adminStart('Manual payments');
    ownerError($error);
    ?>
    <form method="post" class="admin-form"><?php csrfField(); ?><input type="hidden" name="submission" value="<?= escape(submissionToken()) ?>"><div class="form-grid">
    <?php adminField('booking_id','Booking',['booking_id'=>$bookingId ?: ''],'select',$bookingOptions,true);
    adminField('amount','Amount in INR',[],'number',[],true); adminField('paid_on','Payment date',['paid_on'=>date('Y-m-d')],'date',[],true);
    adminField('kind','Payment type',[],'select',['advance'=>'Advance','additional'=>'Additional'],true);
    adminField('method','Method',[],'select',$methods,true); adminField('transaction_reference','Transaction reference',[]); ?>
    </div><button name="action" value="record" class="button button-dark">Record payment</button></form>
    <h2>Payment history</h2>
    <?php filters('payments',$search,$start,$end);
    ownerTable(['Receipt','Booking','Date','Method','Amount'],array_map(fn ($row) => [
        adminLink($row['receipt_number'],'view=receipt&id='.$row['id']),adminLink($row['reference'],'view=bookings&id='.$row['booking_id']),
        escape($row['paid_on']),escape($methods[$row['method']]),escape(money($row['amount'])),
    ],$payments));
    adminEnd();
    return;
}

if ($view === 'receipt') {
    $payment = query($db,'SELECT p.*,b.reference,b.quoted_price,c.full_name
        FROM payments p JOIN bookings b ON b.id=p.booking_id JOIN customers c ON c.id=b.customer_id WHERE p.id=?',[$id])->fetch();
    if (!$payment) { http_response_code(404); }
    adminStart($payment ? 'Receipt ' . $payment['receipt_number'] : 'Receipt unavailable');
    if ($payment):
        $paid = query($db,'SELECT COALESCE(SUM(amount),0) FROM payments WHERE booking_id=?',[$payment['booking_id']])->fetchColumn(); ?>
        <p><?= escape($studio['studio_name']) ?> · <?= escape($studio['address']) ?></p>
        <p>Customer <?= escape($payment['full_name']) ?> · Booking <?= escape($payment['reference']) ?></p>
        <p>Received <strong><?= escape(money($payment['amount'])) ?></strong> on <?= escape($payment['paid_on']) ?> via <?= escape($methods[$payment['method']]) ?> (<?= escape($payment['kind']) ?>).</p>
        <?php if ($payment['transaction_reference']): ?><p>Transaction reference <?= escape($payment['transaction_reference']) ?></p><?php endif; ?>
        <p>Recorded payments to date <?= escape(money($paid)) ?> · Current balance <?= $payment['quoted_price'] === null ? 'quote needed' : escape(money((float)$payment['quoted_price'] - (float)$paid)) ?></p>
        <p class="no-print">Use your browser’s Print command to print or save this receipt as a PDF. <?= adminLink('Payment history','view=payments&booking='.$payment['booking_id']) ?></p>
    <?php endif;
    adminEnd();
    return;
}

$types = ['daily'=>'Daily bookings','monthly'=>'Monthly bookings','completed'=>'Completed bookings','pending'=>'Pending bookings',
    'payments'=>'Payments','revenue'=>'Monthly revenue','customers'=>'Customers'];
$type = input($_GET,'type') ?: 'daily';
if (!isset($types[$type])) { $type = 'daily'; }
if (in_array($type,['daily','monthly'],true)) {
    [$range,$args] = dateFilters('event_date',$start,$end);
    $group = $type === 'daily' ? 'event_date' : "DATE_FORMAT(event_date,'%Y-%m')";
    $sql = "SELECT {$group} period,COUNT(*) bookings FROM bookings WHERE 1=1" . $range . " GROUP BY {$group} ORDER BY period DESC";
    $headers = ['Event period','Bookings'];
} elseif (in_array($type,['completed','pending'],true)) {
    [$range,$args] = dateFilters('b.event_date',$start,$end);
    $sql = 'SELECT b.reference,c.full_name,b.event_date,b.event_location FROM bookings b JOIN customers c ON c.id=b.customer_id WHERE b.status=?' . $range . ' ORDER BY b.event_date DESC';
    array_unshift($args,$type);
    $headers = ['Reference','Customer','Event date','Location'];
} elseif (in_array($type,['payments','revenue'],true)) {
    [$range,$args] = dateFilters('p.paid_on',$start,$end);
    if ($type === 'payments') {
        $sql = 'SELECT p.receipt_number,b.reference,p.paid_on,p.method,p.amount FROM payments p JOIN bookings b ON b.id=p.booking_id WHERE 1=1' . $range . ' ORDER BY p.paid_on DESC';
        $headers = ['Receipt','Booking','Payment date','Method','Amount (INR)'];
    } else {
        $sql = "SELECT DATE_FORMAT(p.paid_on,'%Y-%m') period,COUNT(*) records,SUM(p.amount) revenue FROM payments p WHERE 1=1" . $range . " GROUP BY period ORDER BY period DESC";
        $headers = ['Month','Payments','Recorded revenue (INR)'];
    }
} else {
    [$range,$args] = dateFilters('DATE(c.created_at)',$start,$end);
    $sql = 'SELECT c.full_name,c.phone,c.email,DATE(c.created_at),COUNT(b.id) FROM customers c LEFT JOIN bookings b ON b.customer_id=c.id WHERE 1=1' . $range . ' GROUP BY c.id,c.full_name,c.phone,c.email,c.created_at ORDER BY c.id DESC';
    $headers = ['Customer','Phone','Email','Created','Bookings'];
}

if (input($_GET,'export') === 'csv' && !$error) {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="studio-' . $type . '.csv"');
    $output = fopen('php://output','w');
    fputcsv($output,$headers,',','"','');
    $results = query($db,$sql,$args);
    while ($row = $results->fetch(PDO::FETCH_NUM)) {
        $cells = array_map(function ($value): string {
            $cell = (string) $value;
            return preg_match('/^(?:\s*[=+@-]|[\t\r\n])/', $cell) ? "'" . $cell : $cell;
        },$row);
        fputcsv($output,$cells,',','"','');
    }
    fclose($output);
    exit;
}
adminStart('Studio reports');
ownerError($error);
filters('reports','',$start,$end,$types,$type,'Report');
$rows = query($db,$sql . ' LIMIT 500',$args)->fetchAll(PDO::FETCH_NUM);
ownerTable($headers,array_map(fn ($row) => array_map(fn ($value) => escape((string)$value),$row),$rows));
adminEnd();
