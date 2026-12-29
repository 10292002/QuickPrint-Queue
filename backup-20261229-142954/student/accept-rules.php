<?php
require_once dirname(__DIR__) . '/backend/includes/bootstrap.php';
require_role('student');
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    if (($_POST['agree'] ?? '') === '1') {
        db()->prepare('UPDATE users SET rules_accepted_at = NOW() WHERE id = ?')->execute([current_user()['id']]);
    }
}
redirect(BASE_URL . '/student/dashboard.php');
