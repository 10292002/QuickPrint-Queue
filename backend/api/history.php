<?php
require_once dirname(__DIR__) . '/includes/bootstrap.php';
$user = current_user();
if (!$user || $user['role'] !== 'staff') {
    json_response(['ok' => false, 'error' => 'forbidden'], 403);
}
$db = db();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $save = $db->prepare('REPLACE INTO settings (name, value) VALUES (?, ?)');
    foreach (['price_bw', 'price_color'] as $key) {
        $value = filter_input(INPUT_POST, $key, FILTER_VALIDATE_FLOAT);
        if (!is_float($value) || $value <= 0 || $value > 1000) {
            json_response(['ok' => false, 'error' => 'Enter valid prices.'], 422);
        }
        $save->execute([$key, $value]);
    }
    json_response(['ok' => true]);
}

$date = (string) ($_GET['date'] ?? '');
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
    $date = date('Y-m-d');
}
$periods = [
    'This week' => 'YEARWEEK(claimed_at, 1) = YEARWEEK(CURDATE(), 1)',
    'This month' => "DATE_FORMAT(claimed_at, '%Y-%m') = DATE_FORMAT(CURDATE(), '%Y-%m')",
    'This year' => 'YEAR(claimed_at) = YEAR(CURDATE())',
    'Total claimed' => '1',
];
$totals = [];
foreach ($periods as $label => $where) {
    $totals[] = ['label' => $label] + $db->query("SELECT COUNT(*) AS jobs, COALESCE(SUM(amount), 0) AS amount FROM claims WHERE $where")->fetch();
}
$months = $db->query('SELECT MONTH(claimed_at) AS month, SUM(amount) AS amount FROM claims WHERE YEAR(claimed_at) = YEAR(CURDATE()) GROUP BY MONTH(claimed_at)')->fetchAll();
$colors = $db->query('SELECT print_color, COUNT(*) AS jobs FROM claims GROUP BY print_color')->fetchAll();
$report = $db->prepare("SELECT queue_no, user_name, file_name, copies, amount, 'Claimed' AS status FROM claims WHERE DATE(claimed_at) = ? UNION ALL SELECT p.queue_no, u.name, p.file_name, p.copies, NULL, 'Ready' FROM print_jobs p JOIN users u ON u.id = p.user_id WHERE p.status = 'ready' AND DATE(p.updated_at) = ?");
$report->execute([$date, $date]);
$prices = $db->query("SELECT name, value FROM settings WHERE name IN ('price_bw', 'price_color')")->fetchAll(PDO::FETCH_KEY_PAIR);
json_response(['ok' => true, 'date' => $date, 'totals' => $totals, 'months' => $months, 'colors' => $colors, 'report' => $report->fetchAll(), 'prices' => $prices]);
