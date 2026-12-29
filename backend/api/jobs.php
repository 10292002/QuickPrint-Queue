<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');

$user = current_user();
if (!$user) {
    json_response(['ok' => false, 'error' => 'unauthorized'], 401);
}

$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'GET') {
    $scope = (string) ($_GET['scope'] ?? 'mine');

    if ($scope === 'queue' && $user['role'] === 'staff') {
        $stmt = $db->query("SELECT id, queue_no, file_name, copies, paper_size, print_color, sides, status, notes, estimated_ready, created_at FROM print_jobs WHERE status IN ('queued','printing','ready') ORDER BY FIELD(status,'printing','ready','queued'), created_at ASC");
        $jobs = $stmt->fetchAll();
        $stats = [];
        foreach (['queued', 'printing', 'ready', 'completed'] as $s) {
            $q = $db->prepare('SELECT COUNT(*) FROM print_jobs WHERE status = ? AND DATE(created_at) = CURDATE()');
            $q->execute([$s]);
            $stats[$s] = (int) $q->fetchColumn();
        }
        json_response(['ok' => true, 'jobs' => $jobs, 'stats' => $stats]);
    }

    $stmt = $db->prepare('SELECT id, queue_no, file_name, copies, paper_size, print_color, sides, status, notes, estimated_ready, created_at FROM print_jobs WHERE user_id = ? ORDER BY created_at DESC LIMIT 30');
    $stmt->execute([$user['id']]);
    json_response(['ok' => true, 'jobs' => $stmt->fetchAll()]);
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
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
    }

    if ($action === 'advance') {
        if ($user['role'] !== 'staff') {
            json_response(['ok' => false, 'error' => 'forbidden'], 403);
        }
        $flow = ['queued' => 'printing', 'printing' => 'ready', 'ready' => 'completed'];
        if (!isset($flow[$job['status']])) {
            json_response(['ok' => false, 'error' => 'cannot_advance'], 409);
        }
                $update = $db->prepare('UPDATE print_jobs SET status = ? WHERE id = ? AND status = ?');
        $update->execute([$flow[$job['status']], $jobId, $job['status']]);
        if (!$update->rowCount()) {
            json_response(['ok' => false, 'error' => 'status_changed'], 409);
        }
        if ($flow[$job['status']] === 'completed') {
            delete_job_file($job['stored_name']);
        }
        json_response(['ok' => true, 'status' => $flow[$job['status']]]);
    }

    json_response(['ok' => false, 'error' => 'invalid_action'], 422);
}

json_response(['ok' => false, 'error' => 'method_not_allowed'], 405);