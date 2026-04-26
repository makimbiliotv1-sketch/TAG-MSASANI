<?php
/**
 * Department Head Dashboard
 * 
 * Displays overview statistics and quick access to department features.
 */

require_once __DIR__ . '/../includes/auth_check.php';

$pdo = require __DIR__ . '/../includes/db.php';
$departmentId = getCurrentDepartmentId();
$headName = getCurrentHeadName();
$departmentName = null;

try {
    // Get department info
    $stmt = $pdo->prepare('
        SELECT id, name, description, created_at, is_active
        FROM departments
        WHERE id = ?
    ');
    $stmt->execute([$departmentId]);
    $department = $stmt->fetch(PDO::FETCH_ASSOC);
    $departmentName = $department['name'] ?? 'Department';

    // Get total members count
    $stmt = $pdo->prepare('
        SELECT COUNT(*) as count
        FROM department_members
        WHERE department_id = ?
    ');
    $stmt->execute([$departmentId]);
    $memberCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Get total leaders count
    $stmt = $pdo->prepare('
        SELECT COUNT(*) as count
        FROM department_leaders
        WHERE department_id = ?
    ');
    $stmt->execute([$departmentId]);
    $leaderCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Get finance summary
    $stmt = $pdo->prepare('
        SELECT 
            SUM(CASE WHEN type = "income" THEN amount ELSE 0 END) as total_income,
            SUM(CASE WHEN type = "expense" THEN amount ELSE 0 END) as total_expense
        FROM department_finance_records
        WHERE department_id = ? AND deleted_at IS NULL
    ');
    $stmt->execute([$departmentId]);
    $financeData = $stmt->fetch(PDO::FETCH_ASSOC);
    $totalIncome = $financeData['total_income'] ?? 0;
    $totalExpense = $financeData['total_expense'] ?? 0;
    $balance = $totalIncome - $totalExpense;

    // Get pending reports count
    $stmt = $pdo->prepare('
        SELECT COUNT(*) as count
        FROM department_reports
        WHERE department_id = ? AND status = "draft"
    ');
    $stmt->execute([$departmentId]);
    $draftReportCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Get submitted reports count
    $stmt = $pdo->prepare('
        SELECT COUNT(*) as count
        FROM department_reports
        WHERE department_id = ? AND status = "submitted"
    ');
    $stmt->execute([$departmentId]);
    $submittedReportCount = $stmt->fetch(PDO::FETCH_ASSOC)['count'];

    // Get assets assigned to this department
    $assetCount = 0;
    $assetGoodCount = 0;
    $assetAttentionCount = 0;
    $hasDeptCol = false;
    $colCheck = $pdo->query("SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='asset_assignments' AND COLUMN_NAME='assigned_department_id'");
    $hasDeptCol = (int) $colCheck->fetchColumn() > 0;
    if ($hasDeptCol) {
        $stmt = $pdo->prepare('
            SELECT a.condition_status
            FROM asset_assignments aa
            JOIN assets a ON aa.asset_id = a.id
            WHERE aa.assigned_type = ? AND aa.assigned_department_id = ? AND aa.assigned_to IS NULL AND a.is_active = 1
        ');
        $stmt->execute(['department', $departmentId]);
        $assetRows = $stmt->fetchAll(PDO::FETCH_COLUMN);
        $assetCount = count($assetRows);
        foreach ($assetRows as $cs) {
            if (in_array($cs, ['excellent', 'good'])) $assetGoodCount++;
            if (in_array($cs, ['poor', 'fair'])) $assetAttentionCount++;
        }
    }

} catch (Exception $e) {
    error_log('Dashboard error: ' . $e->getMessage());
    $memberCount = 0;
    $leaderCount = 0;
    $totalIncome = 0;
    $totalExpense = 0;
    $balance = 0;
    $draftReportCount = 0;
    $submittedReportCount = 0;
    $assetCount = 0;
    $assetGoodCount = 0;
    $assetAttentionCount = 0;
}

$pageTitle = 'Dashboard';
?>
<?php include __DIR__ . '/../includes/header.php'; ?>
<?php include __DIR__ . '/../includes/sidebar.php'; ?>

<!-- Welcome bar -->
<div class="mb-6">
    <h2 class="text-2xl font-heading font-bold text-royal-800">Welcome back, <?php echo htmlspecialchars($headName ?? $departmentName ?? 'Department Head'); ?></h2>
    <p class="text-sm text-mist-500 mt-0.5"><?php echo htmlspecialchars($departmentName ?? ''); ?> Department &mdash; <?= date('l, d F Y') ?></p>
</div>

<!-- Stats cards -->
<div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-5 gap-4 mb-6">

    <!-- Members -->
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-royal-100 text-royal-600 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-royal-900"><?= number_format($memberCount) ?></p>
            <p class="text-xs text-mist-500 font-medium">Total Members</p>
            <a href="/Cmain/department/members/view.php" class="text-xs text-royal-600 hover:text-royal-800 font-semibold">View Members →</a>
        </div>
    </div>

    <!-- Leaders -->
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-glory-100 text-glory-600 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-royal-900"><?= number_format($leaderCount) ?></p>
            <p class="text-xs text-mist-500 font-medium">Department Leaders</p>
            <a href="/Cmain/department/leaders/view.php" class="text-xs text-royal-600 hover:text-royal-800 font-semibold">View Leaders →</a>
        </div>
    </div>

    <!-- Assets -->
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-dawn-100 text-dawn-600 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-royal-900"><?= number_format($assetCount) ?></p>
            <p class="text-xs text-mist-500 font-medium">Assets Assigned</p>
            <?php if ($assetAttentionCount > 0): ?>
                <span class="text-[10px] text-red-500 font-bold"><?= $assetAttentionCount ?> need attention</span>
            <?php elseif ($assetCount > 0): ?>
                <span class="text-[10px] text-emerald-600 font-bold"><?= $assetGoodCount ?> in good condition</span>
            <?php endif; ?>
            <a href="/Cmain/department/assets/view.php" class="block text-xs text-royal-600 hover:text-royal-800 font-semibold">View Assets →</a>
        </div>
    </div>

    <!-- Balance -->
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl <?= $balance >= 0 ? 'bg-emerald-100 text-emerald-600' : 'bg-red-100 text-red-600' ?> flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold <?= $balance >= 0 ? 'text-emerald-700' : 'text-red-600' ?>"><?= formatCurrency($balance) ?></p>
            <p class="text-xs text-mist-500 font-medium">Account Balance</p>
            <a href="/Cmain/department/finance/view.php" class="text-xs text-royal-600 hover:text-royal-800 font-semibold">View Finance →</a>
        </div>
    </div>

    <!-- Reports -->
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5 flex items-center gap-4">
        <div class="w-12 h-12 rounded-xl bg-glory-100 text-glory-600 flex items-center justify-center shrink-0">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-royal-900"><?= number_format($draftReportCount + $submittedReportCount) ?></p>
            <p class="text-xs text-mist-500 font-medium">Pending Reports</p>
            <a href="/Cmain/department/reports/view.php" class="text-xs text-royal-600 hover:text-royal-800 font-semibold">View Reports →</a>
        </div>
    </div>

</div>

<!-- Quick Actions + Finance Summary -->
<div class="grid grid-cols-1 lg:grid-cols-2 gap-6 mb-6">

    <!-- Quick Actions -->
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5">
        <h3 class="text-base font-bold text-royal-800 mb-4">Quick Actions</h3>
        <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
            <?php
            $actions = [
                ['/Cmain/department/members/view.php?action=add',     'M19 7.5v3m0 0v3m0-3h3m-3 0h-3m-2.25-4.125a3.375 3.375 0 11-6.75 0 3.375 3.375 0 016.75 0zM4 19.235v-.11a6.375 6.375 0 0112.75 0v.109A12.318 12.318 0 0110.374 21c-2.331 0-4.512-.645-6.374-1.766z', 'Add Member',    'bg-royal-50 text-royal-700 hover:bg-royal-100'],
                ['/Cmain/department/leaders/view.php?action=add',     'M12 4.5v15m7.5-7.5h-15', 'Add Leader',     'bg-glory-50 text-glory-700 hover:bg-glory-100'],
                ['/Cmain/department/finance/view.php?action=income',  'M12 9v6m3-3H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z', 'Add Income',    'bg-emerald-50 text-emerald-700 hover:bg-emerald-100'],
                ['/Cmain/department/finance/view.php?action=expense', 'M15 12H9m12 0a9 9 0 11-18 0 9 9 0 0118 0z', 'Add Expense',   'bg-red-50 text-red-600 hover:bg-red-100'],
                ['/Cmain/department/reports/view.php?action=add',     'M12 4.5v15m7.5-7.5h-15', 'Create Report',  'bg-dawn-50 text-dawn-700 hover:bg-dawn-100'],
            ];
            foreach ($actions as [$href, $icon, $label, $cls]):
            ?>
            <a href="<?= $href ?>" class="flex flex-col items-center gap-2 p-3 rounded-xl text-xs font-semibold text-center transition <?= $cls ?>">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="<?= $icon ?>"/></svg>
                <?= $label ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- Finance Summary -->
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5">
        <h3 class="text-base font-bold text-royal-800 mb-4">Finance Summary</h3>
        <div class="space-y-3">
            <div class="flex items-center justify-between py-2 border-b border-mist-100">
                <span class="text-sm text-mist-600 font-medium">Total Income</span>
                <span class="text-sm font-bold text-emerald-600"><?= formatCurrency($totalIncome) ?></span>
            </div>
            <div class="flex items-center justify-between py-2 border-b border-mist-100">
                <span class="text-sm text-mist-600 font-medium">Total Expenses</span>
                <span class="text-sm font-bold text-red-500"><?= formatCurrency($totalExpense) ?></span>
            </div>
            <div class="flex items-center justify-between py-2">
                <span class="text-sm font-bold text-mist-700">Current Balance</span>
                <span class="text-sm font-bold <?= $balance >= 0 ? 'text-emerald-600' : 'text-red-500' ?>"><?= formatCurrency($balance) ?></span>
            </div>
        </div>
    </div>

</div>

<!-- Department Info -->
<div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-5">
    <h3 class="text-base font-bold text-royal-800 mb-4">Department Information</h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4 text-sm">
        <div>
            <p class="text-xs font-semibold text-mist-400 uppercase tracking-wide mb-0.5">Department Name</p>
            <p class="text-mist-800 font-medium"><?= htmlspecialchars($department['name'] ?? 'N/A') ?></p>
        </div>
        <div>
            <p class="text-xs font-semibold text-mist-400 uppercase tracking-wide mb-0.5">Status</p>
            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold <?= ($department['is_active'] ?? 0) ? 'bg-emerald-100 text-emerald-700' : 'bg-red-100 text-red-600' ?>">
                <?= ($department['is_active'] ?? 0) ? 'Active' : 'Inactive' ?>
            </span>
        </div>
        <div>
            <p class="text-xs font-semibold text-mist-400 uppercase tracking-wide mb-0.5">Description</p>
            <p class="text-mist-600"><?= htmlspecialchars($department['description'] ?? 'No description') ?></p>
        </div>
        <div>
            <p class="text-xs font-semibold text-mist-400 uppercase tracking-wide mb-0.5">Created</p>
            <p class="text-mist-600"><?= isset($department['created_at']) ? date('d F Y', strtotime($department['created_at'])) : 'N/A' ?></p>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<?php
function formatCurrency($amount) {
    return 'Tsh ' . number_format((float)$amount, 0);
}
