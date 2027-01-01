<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
require_once dirname(__DIR__) . '/includes/payments.php';

$user = current_user();
if (!$user || $user['role'] !== 'staff') {
    json_response(['ok' => false, 'error' => 'forbidden'], 403);
}
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $action = (string) ($_POST['action'] ?? '');
    $ref = (string) ($_POST['ref'] ?? '');
    $id = filter_input(INPUT_POST, 'job_id', FILTER_VALIDATE_INT);
    $limit = filter_input(INPUT_POST, 'limit', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 500]]);
    if ($action === 'verify' && $ref !== '') {
        $db->prepare("UPDATE print_jobs SET pay_status = 'verified' WHERE pay_ref = ? AND pay_status = 'submitted'")->execute([$ref]);
    } elseif ($action === 'reject' && $ref !== '') {
        $db->prepare("UPDATE print_jobs SET pay_status = 'none', pay_ref = '' WHERE pay_ref = ? AND pay_status = 'submitted'")->execute([$ref]);
    } elseif ($action === 'counter' && $id) {
        $db->prepare("UPDATE print_jobs SET pay_status = 'verified' WHERE id = ? AND status = 'queued'")->execute([$id]);
    } elseif ($action === 'limit' && $limit) {
        $db->prepare("REPLACE INTO settings (name, value) VALUES ('down_payment_copies', ?)")->execute([$limit]);
    } elseif ($action === 'claim' && $id) {
        $pages = filter_input(INPUT_POST, 'pages', FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 5000]]);
        $stmt = $db->prepare("SELECT p.*, u.name FROM print_jobs p JOIN users u ON u.id = p.user_id WHERE p.id = ? AND p.status = 'ready'");
        $stmt->execute([$id]);
        $job = $stmt->fetch();
        $price = $job ? (float) $db->query("SELECT value FROM settings WHERE name = 'price_" . ($job['print_color'] === 'color' ? 'color' : 'bw') . "'")->fetchColumn() : 0;
        if (!$pages || !$job || $price <= 0) {
            json_response(['ok' => false, 'error' => 'Check the page count and set prices in Claimed History.'], 422);
        }
        $db->beginTransaction();
        $done = $db->prepare("UPDATE print_jobs SET status = 'completed' WHERE id = ? AND status = 'ready'");
        $done->execute([$id]);
        if (!$done->rowCount()) {
            $db->rollBack();
            json_response(['ok' => false, 'error' => 'Status changed.'], 409);
        }
        $db->prepare('INSERT INTO claims (job_id, queue_no, user_name, file_name, copies, pages, print_color, amount, claimed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, NOW())')
            ->execute([$id, $job['queue_no'], $job['name'], $job['file_name'], $job['copies'], $pages, $job['print_color'], $price * $pages * $job['copies']]);
        $db->prepare('UPDATE users SET printed_jobs = printed_jobs + 1, printed_copies = printed_copies + ? WHERE id = ?')->execute([$job['copies'], $job['user_id']]);
        $db->commit();
        delete_job_file($job['stored_name']);
    } else {
        json_response(['ok' => false, 'error' => 'invalid_request'], 422);
    }
    json_response(['ok' => true]);
}

$jobs = $db->query("SELECT p.id, p.user_id, p.queue_no, u.name, p.file_name, p.copies, p.paper_size, p.print_color, p.sides, p.status, p.notes, p.pay_status, p.created_at FROM print_jobs p JOIN users u ON u.id = p.user_id WHERE p.status IN ('queued','printing','ready') ORDER BY FIELD(p.status,'printing','ready','queued'), p.created_at")->fetchAll();
$need = [];
foreach ($jobs as &$job) {
    $uid = (int) $job['user_id'];
    $need[$uid] ??= needs_payment($uid);
    $job['held'] = $job['status'] === 'queued' && $job['pay_status'] !== 'verified' && $need[$uid];
}
unset($job);

$stats = [];
$count = $db->prepare('SELECT COUNT(*) FROM print_jobs WHERE status = ? AND DATE(created_at) = CURDATE()');
foreach (['queued' => 'Queued', 'printing' => 'Printing', 'ready' => 'Ready', 'completed' => 'Claimed today'] as $status => $label) {
    $count->execute([$status]);
    $stats[$label] = (int) $count->fetchColumn();
}
$stats['Claimed today'] = (int) $db->query('SELECT COUNT(*) FROM claims WHERE DATE(claimed_at) = CURDATE()')->fetchColumn();
$payments = $db->query("SELECT p.pay_ref AS ref, u.name, SUM(p.copies) AS copies, GROUP_CONCAT(p.queue_no ORDER BY p.id SEPARATOR ', ') AS queues FROM print_jobs p JOIN users u ON u.id = p.user_id WHERE p.pay_status = 'submitted' AND p.status = 'queued' GROUP BY p.pay_ref, u.name")->fetchAll();
json_response(['ok' => true, 'jobs' => $jobs, 'stats' => $stats, 'payments' => $payments]);
