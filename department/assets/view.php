<?php
/**
 * Department Assets View
 * Lists all assets currently assigned to this department (read-only)
 */
require_once __DIR__ . '/../includes/auth_check.php';

$pdo          = require __DIR__ . '/../includes/db.php';
$departmentId = getCurrentDepartmentId();

$search   = trim($_GET['search'] ?? '');
$category = trim($_GET['category'] ?? '');

$assets     = [];
$categories = [];

try {
    // Fetch all assets assigned to this department (active assignments)
    $where  = ['aa.assigned_type = ?', 'aa.assigned_department_id = ?', 'aa.assigned_to IS NULL', 'a.is_active = 1'];
    $params = ['department', $departmentId];

    if (!empty($search)) {
        $where[]  = '(a.name LIKE ? OR a.asset_tag LIKE ?)';
        $s        = "%$search%";
        $params[] = $s; $params[] = $s;
    }
    if (!empty($category)) {
        $where[]  = 'a.category = ?';
        $params[] = $category;
    }

    $sql = 'SELECT a.id, a.asset_tag, a.name, a.category, a.condition_status,
                   a.current_location, a.purchase_date, a.notes,
                   aa.id AS assignment_id, aa.assigned_from, aa.notes AS assignment_notes
            FROM asset_assignments aa
            JOIN assets a ON aa.asset_id = a.id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY a.category, a.name';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $assets = $stmt->fetchAll(PDO::FETCH_ASSOC);

    // Get distinct categories for filter
    $catStmt = $pdo->prepare('
        SELECT DISTINCT a.category
        FROM asset_assignments aa
        JOIN assets a ON aa.asset_id = a.id
        WHERE aa.assigned_type = ? AND aa.assigned_department_id = ? AND aa.assigned_to IS NULL AND a.is_active = 1
        ORDER BY a.category
    ');
    $catStmt->execute(['department', $departmentId]);
    $categories = $catStmt->fetchAll(PDO::FETCH_COLUMN);

} catch (Exception $e) {
    error_log('Assets view error: ' . $e->getMessage());
}

$conditionColors = [
    'excellent' => 'bg-emerald-100 text-emerald-700',
    'good'      => 'bg-dawn-100 text-dawn-700',
    'fair'      => 'bg-glory-100 text-glory-700',
    'poor'      => 'bg-red-100 text-red-600',
    'retired'   => 'bg-gray-100 text-gray-500',
];

$pageTitle = 'Department Assets';
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="mb-6">
    <h2 class="text-2xl font-heading font-bold text-royal-800">Department Assets</h2>
    <p class="text-sm text-mist-500 mt-0.5">
        Equipment and items currently assigned to this department.
        Contact admin to request new assets or report issues.
    </p>
</div>

<!-- Summary -->
<div class="grid grid-cols-2 sm:grid-cols-4 gap-3 mb-6">
    <?php
    $byCat = array_count_values(array_column($assets, 'category'));
    $condCounts = array_count_values(array_column($assets, 'condition_status'));
    $goodCount = ($condCounts['excellent'] ?? 0) + ($condCounts['good'] ?? 0);
    $fairCount = $condCounts['fair'] ?? 0;
    $poorCount = ($condCounts['poor'] ?? 0) + ($condCounts['retired'] ?? 0);
    ?>
    <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-royal-100 text-royal-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-royal-700"><?= count($assets) ?></p>
            <p class="text-[10px] text-mist-500 font-semibold uppercase tracking-wide">Total Items</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-emerald-100 shadow-sm p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-emerald-600"><?= $goodCount ?></p>
            <p class="text-[10px] text-mist-500 font-semibold uppercase tracking-wide">Good Condition</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-glory-100 shadow-sm p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-glory-100 text-glory-600 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.008v.008H12v-.008z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-glory-600"><?= $fairCount ?></p>
            <p class="text-[10px] text-mist-500 font-semibold uppercase tracking-wide">Fair Condition</p>
        </div>
    </div>
    <div class="bg-white rounded-2xl border border-red-100 shadow-sm p-4 flex items-center gap-3">
        <div class="w-10 h-10 rounded-xl bg-red-100 text-red-500 flex items-center justify-center shrink-0">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m0 3.75h.008v.008H12v-.008zM21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
        </div>
        <div>
            <p class="text-2xl font-bold text-red-500"><?= $poorCount ?></p>
            <p class="text-[10px] text-mist-500 font-semibold uppercase tracking-wide">Need Attention</p>
        </div>
    </div>
</div>

<!-- Filters -->
<form method="GET" class="bg-white rounded-2xl border border-mist-200 shadow-sm p-4 mb-5">
    <div class="flex flex-wrap gap-3">
        <input type="text" name="search" placeholder="Search asset name or tag…"
            value="<?= htmlspecialchars($search) ?>"
            class="border border-mist-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-royal-400 flex-1 min-w-[180px]">
        <select name="category" class="border border-mist-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-royal-400">
            <option value="">All Categories</option>
            <?php foreach ($categories as $cat): ?>
                <option value="<?= htmlspecialchars($cat) ?>" <?= $category === $cat ? 'selected' : '' ?>>
                    <?= htmlspecialchars($cat) ?>
                </option>
            <?php endforeach; ?>
        </select>
        <button type="submit" class="px-4 py-2 bg-royal-600 text-white rounded-xl text-xs font-semibold hover:bg-royal-700 transition">Filter</button>
        <a href="view.php" class="px-4 py-2 bg-mist-100 text-mist-700 rounded-xl text-xs font-semibold hover:bg-mist-200 transition">Clear</a>
    </div>
</form>

<?php if (empty($assets)): ?>
<div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-12 text-center">
    <div class="w-16 h-16 bg-mist-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-mist-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round"
                d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
        </svg>
    </div>
    <p class="text-mist-500 font-semibold">No assets assigned to this department.</p>
    <p class="text-xs text-mist-400 mt-1">Contact system admin to assign equipment.</p>
</div>
<?php else: ?>

<!-- Group by category -->
<?php
$grouped = [];
foreach ($assets as $asset) {
    $grouped[$asset['category']][] = $asset;
}
foreach ($grouped as $cat => $items):
?>
<div class="mb-6">
    <h3 class="text-sm font-bold text-mist-600 uppercase tracking-widest mb-3 flex items-center gap-2">
        <span><?= htmlspecialchars($cat) ?></span>
        <span class="px-2 py-0.5 bg-mist-100 text-mist-500 rounded-full text-xs font-semibold"><?= count($items) ?></span>
    </h3>
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
        <?php foreach ($items as $a):
            $condCls = $conditionColors[$a['condition_status']] ?? 'bg-mist-100 text-mist-600';
        ?>
        <div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-4 hover:shadow-md transition">
            <div class="flex items-start justify-between gap-2 mb-3">
                <div class="w-10 h-10 rounded-xl bg-dawn-100 text-dawn-700 flex items-center justify-center flex-shrink-0">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round"
                            d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                    </svg>
                </div>
                <span class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg text-[11px] font-bold uppercase <?= $condCls ?>">
                    <?php
                    $condIcons = ['excellent'=>'✓','good'=>'✓','fair'=>'!','poor'=>'✕','retired'=>'—'];
                    echo ($condIcons[$a['condition_status']] ?? '') . ' ';
                    echo htmlspecialchars($a['condition_status']);
                    ?>
                </span>
            </div>
            <h4 class="font-bold text-royal-800 text-sm mb-1"><?= htmlspecialchars($a['name']) ?></h4>
            <p class="text-xs text-mist-400 font-mono mb-2"><?= htmlspecialchars($a['asset_tag']) ?></p>
            <?php if (!empty($a['current_location']) && $a['current_location'] !== 'Unassigned'): ?>
                <p class="text-xs text-mist-500 mb-1">📍 <?= htmlspecialchars($a['current_location']) ?></p>
            <?php endif; ?>
            <?php if (!empty($a['assignment_notes'])): ?>
                <p class="text-xs text-mist-400 mb-1 italic"><?= htmlspecialchars($a['assignment_notes']) ?></p>
            <?php endif; ?>
            <div class="flex items-center justify-between mt-3 pt-2 border-t border-mist-100">
                <p class="text-[10px] text-mist-300">
                    Assigned <?= $a['assigned_from'] ? date('d M Y', strtotime($a['assigned_from'])) : '—' ?>
                </p>
                <span class="text-[10px] font-semibold <?= in_array($a['condition_status'], ['excellent','good']) ? 'text-emerald-500' : (in_array($a['condition_status'], ['poor','retired']) ? 'text-red-500' : 'text-glory-500') ?>">
                    <?= in_array($a['condition_status'], ['excellent','good']) ? 'OK' : ($a['condition_status'] === 'fair' ? 'Fair' : 'Needs Review') ?>
                </span>
            </div>
        </div>
        <?php endforeach; ?>
    </div>
</div>
<?php endforeach; ?>

<?php endif; ?>

<?php include __DIR__ . '/../includes/footer.php'; ?>
