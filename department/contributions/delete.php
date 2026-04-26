<?php
/**
 * Department Contributions - Delete
 */
require_once __DIR__ . '/../includes/auth_check.php';

$pdo          = require __DIR__ . '/../includes/db.php';
$departmentId = getCurrentDepartmentId();
$id           = (int)($_GET['id'] ?? 0);

if (!$id) {
    header('Location: view.php');
    exit;
}

try {
    // Verify record belongs to this department
    $stmt = $pdo->prepare('SELECT id FROM department_contributions WHERE id = ? AND department_id = ?');
    $stmt->execute([$id, $departmentId]);
    if (!$stmt->fetch()) {
        header('Location: view.php');
        exit;
    }

    $stmt = $pdo->prepare('DELETE FROM department_contributions WHERE id = ? AND department_id = ?');
    $stmt->execute([$id, $departmentId]);

} catch (Exception $e) {
    error_log('Delete contribution error: ' . $e->getMessage());
}

header('Location: view.php?deleted=1');
exit;
