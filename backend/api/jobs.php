<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'error' => 'unauthorized'], 401);
}

require_once dirname(__DIR__) . '/includes/payments.php';
$db = db();
purge_old_records();
$columns = 'id, queue_no, file_name, copies, paper_size, print_color, sides, status, notes, estimated_ready, created_at';

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    if (($_GET['scope'] ?? 'mine') === 'queue' && $user['role'] === 'staff') {
        $jobs = $db->query("SELECT $columns FROM print_jobs WHERE status IN ('queued','printing','ready') ORDER BY FIELD(status,'printing','ready','queued'), created_at ASC")->fetchAll();
        $info = $db->prepare('SELECT u.id, u.name, p.pay_status FROM print_jobs p JOIN users u ON u.id = p.user_id WHERE p.id = ?');
        foreach ($jobs as &$row) {
            $info->execute([$row['id']]);
            $owner = $info->fetch();
            $held = $row['status'] === 'queued' && $owner['pay_status'] !== 'verified' && needs_payment((int) $owner['id']);
            $row['file_name'] = ($held ? 'PAYMENT NEEDED · ' : '') . $owner['name'] . ' · ' . $row['file_name'];
        }
        unset($row);
        $stats = [];
        $count = $db->prepare('SELECT COUNT(*) FROM print_jobs WHERE status = ? AND DATE(created_at) = CURDATE()');
        foreach (['queued', 'printing', 'ready', 'completed'] as $status) {
            $count->execute([$status]);
            $stats[$status] = (int) $count->fetchColumn();
        }
        json_response(['ok' => true, 'jobs' => $jobs, 'stats' => $stats]);
    }
    $stmt = $db->prepare("SELECT $columns FROM print_jobs WHERE user_id = ? ORDER BY created_at DESC LIMIT 30");
    $stmt->execute([$user['id']]);
    json_response(['ok' => true, 'jobs' => $stmt->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    json_response(['ok' => false, 'error' => 'method_not_allowed'], 405);
}

verify_csrf();
$action = (string) ($_POST['action'] ?? '');
$jobId = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);
if (!$jobId) {
    json_response(['ok' => false, 'error' => 'invalid_job'], 422);
}

$stmt = $db->prepare('SELECT * FROM print_jobs WHERE id = ?');
$stmt->execute([$jobId]);
$job = $stmt->fetch();
if (!$job) {
    json_response(['ok' => false, 'error' => 'not_found'], 404);
}

if ($action === 'cancel') {
    if ((int) $job['user_id'] !== (int) $user['id'] && $user['role'] !== 'staff') {
        json_response(['ok' => false, 'error' => 'forbidden'], 403);
    }
    $allowed = $user['role'] === 'staff' ? ['queued', 'printing'] : ['queued'];
    if (!in_array($job['status'], $allowed, true)) {
        json_response(['ok' => false, 'error' => 'not_cancellable'], 409);
    }
    $update = $db->prepare("UPDATE print_jobs SET status = 'cancelled' WHERE id = ? AND status = ?");
    $update->execute([$jobId, $job['status']]);
    if (!$update->rowCount()) {
        json_response(['ok' => false, 'error' => 'status_changed'], 409);
    }
    delete_job_file($job['stored_name']);
    json_response(['ok' => true]);
}

if ($action === 'advance') {
    if ($user['role'] !== 'staff') {
        json_response(['ok' => false, 'error' => 'forbidden'], 403);
    }
    $flow = ['queued' => 'printing', 'printing' => 'ready', 'ready' => 'completed'];
    if (!isset($flow[$job['status']])) {
        json_response(['ok' => false, 'error' => 'cannot_advance'], 409);
    }
    if ($job['status'] === 'queued' && $job['pay_status'] !== 'verified' && needs_payment((int) $job['user_id'])) {
        json_response(['ok' => false, 'error' => 'payment_required'], 409);
    }
    $next = $flow[$job['status']];
    $update = $db->prepare('UPDATE print_jobs SET status = ? WHERE id = ? AND status = ?');
    $update->execute([$next, $jobId, $job['status']]);
    if (!$update->rowCount()) {
        json_response(['ok' => false, 'error' => 'status_changed'], 409);
    }
    if ($next === 'completed') {
        $db->prepare('UPDATE users SET printed_jobs = printed_jobs + 1, printed_copies = printed_copies + ? WHERE id = ?')
            ->execute([$job['copies'], $job['user_id']]);
        delete_job_file($job['stored_name']);
    }
    if ($next === 'ready') {
        require_once dirname(__DIR__) . '/includes/notify.php';
        notify((int) $job['user_id'], $job['queue_no'] . ' is ready for pickup.');
    }
    json_response(['ok' => true, 'status' => $next]);
}

json_response(['ok' => false, 'error' => 'invalid_action'], 422);
