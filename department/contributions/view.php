<?php
/**
 * Department Contributions (Michango) - List View
 */
require_once __DIR__ . '/../includes/auth_check.php';

$pdo          = require __DIR__ . '/../includes/db.php';
$departmentId = getCurrentDepartmentId();
$headName     = getCurrentHeadName();

// Load department members (needed for form dropdown + validation)
$deptMembers = [];
try {
    $stmt = $pdo->prepare('
        SELECT m.id, m.first_name, m.last_name
        FROM department_members dm
        JOIN members m ON dm.member_id = m.id
        WHERE dm.department_id = ?
        ORDER BY m.first_name, m.last_name
    ');
    $stmt->execute([$departmentId]);
    $deptMembers = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (Exception $e) {
    error_log('Load members error: ' . $e->getMessage());
}

$formError = ''; $openModal = ''; $savedPost = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['_modal_add_contribution'])) {
    $savedPost       = $_POST;
    $contributorType = trim($_POST['contributor_type'] ?? 'member');
    $memberId        = ($contributorType === 'member') ? (int)($_POST['member_id'] ?? 0) : null;
    $contributorName = trim($_POST['contributor_name'] ?? '');
    $amount          = trim($_POST['amount'] ?? '');
    $method          = trim($_POST['payment_method'] ?? 'cash');
    $purpose         = trim($_POST['purpose'] ?? '');
    $date            = trim($_POST['contribution_date'] ?? '');

    if (empty($date)) {
        $formError = 'Contribution date is required.';
    } elseif (empty($amount) || !is_numeric($amount) || (float)$amount <= 0) {
        $formError = 'Please enter a valid amount greater than 0.';
    } elseif ($contributorType === 'member' && empty($memberId)) {
        $formError = 'Please select a member.';
    } elseif ($contributorType === 'external' && empty($contributorName)) {
        $formError = 'Please enter the contributor\'s name.';
    } elseif (!in_array($method, ['cash','mpesa','cheque','bank_transfer','other'], true)) {
        $formError = 'Invalid payment method.';
    } else {
        try {
            if ($memberId) {
                $chk = $pdo->prepare('SELECT 1 FROM department_members WHERE department_id = ? AND member_id = ?');
                $chk->execute([$departmentId, $memberId]);
                if (!$chk->fetch()) { $formError = 'Selected member does not belong to this department.'; }
            }
            if (empty($formError)) {
                $ins = $pdo->prepare('
                    INSERT INTO department_contributions
                        (department_id, member_id, contributor_name, amount, payment_method, purpose, contribution_date, recorded_by)
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?)
                ');
                $ins->execute([
                    $departmentId,
                    $memberId ?: null,
                    $memberId ? null : $contributorName,
                    (float)$amount,
                    $method,
                    $purpose ?: null,
                    $date,
                    $headName,
                ]);
                header('Location: view.php?success=1');
                exit;
            }
        } catch (Exception $e) {
            error_log('Add contribution error: ' . $e->getMessage());
            $formError = 'Failed to save contribution. Please try again.';
        }
    }
    if ($formError) { $openModal = 'addContributionModal'; }
}

$search   = trim($_GET['search']    ?? '');
$method   = trim($_GET['method']    ?? '');
$fromDate = trim($_GET['from_date'] ?? '');
$toDate   = trim($_GET['to_date']   ?? '');

$contributions = [];
$totalAmount   = 0;

try {
    $where  = ['c.department_id = ?'];
    $params = [$departmentId];

    if (!empty($search)) {
        $where[]  = '(m.first_name LIKE ? OR m.last_name LIKE ? OR c.contributor_name LIKE ?)';
        $s        = "%$search%";
        $params[] = $s; $params[] = $s; $params[] = $s;
    }
    if (!empty($method) && in_array($method, ['cash','mpesa','cheque','bank_transfer','other'], true)) {
        $where[]  = 'c.payment_method = ?';
        $params[] = $method;
    }
    if (!empty($fromDate)) { $where[] = 'c.contribution_date >= ?'; $params[] = $fromDate; }
    if (!empty($toDate))   { $where[] = 'c.contribution_date <= ?'; $params[] = $toDate;   }

    $sql = 'SELECT c.id, c.member_id, c.contributor_name, c.amount, c.payment_method,
                   c.purpose, c.contribution_date, c.recorded_by,
                   m.first_name, m.last_name
            FROM department_contributions c
            LEFT JOIN members m ON c.member_id = m.id
            WHERE ' . implode(' AND ', $where) . '
            ORDER BY c.contribution_date DESC, c.id DESC';

    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $contributions = $stmt->fetchAll(PDO::FETCH_ASSOC);
    $totalAmount   = array_sum(array_column($contributions, 'amount'));

} catch (Exception $e) {
    error_log('Contributions view error: ' . $e->getMessage());
}

$pageTitle = 'Contributions (Michango)';
?>
<?php include __DIR__ . '/../includes/header.php'; ?>

<div class="mb-6 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
    <div>
        <h2 class="text-2xl font-heading font-bold text-royal-800">Contributions (Michango)</h2>
        <p class="text-sm text-mist-500 mt-0.5">Track all member and external contributions</p>
    </div>
    <button onclick="showModal('addContributionModal')" class="inline-flex items-center gap-2 px-4 py-2.5 bg-royal-600 hover:bg-royal-700 text-white rounded-xl text-sm font-semibold shadow transition">
        <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
        Record Contribution
    </button>
</div>

<!-- Summary bar -->
<div class="grid grid-cols-2 sm:grid-cols-3 gap-3 mb-6">
    <div class="bg-white rounded-xl border border-mist-200 shadow-sm p-4">
        <p class="text-xl font-bold text-emerald-600">Tsh <?= number_format($totalAmount) ?></p>
        <p class="text-xs text-mist-400 font-semibold uppercase tracking-wide mt-0.5">
            Total <?= !empty($search)||!empty($method)||!empty($fromDate)||!empty($toDate) ? '(filtered)' : '' ?>
        </p>
    </div>
    <div class="bg-white rounded-xl border border-mist-200 shadow-sm p-4">
        <p class="text-xl font-bold text-royal-700"><?= count($contributions) ?></p>
        <p class="text-xs text-mist-400 font-semibold uppercase tracking-wide mt-0.5">Records</p>
    </div>
    <div class="bg-white rounded-xl border border-mist-200 shadow-sm p-4 hidden sm:block">
        <p class="text-xl font-bold text-dawn-600">
            Tsh <?= count($contributions) ? number_format($totalAmount / count($contributions)) : '0' ?>
        </p>
        <p class="text-xs text-mist-400 font-semibold uppercase tracking-wide mt-0.5">Average</p>
    </div>
</div>

<!-- Filters -->
<form method="GET" class="bg-white rounded-2xl border border-mist-200 shadow-sm p-4 mb-5">
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-3">
        <input type="text" name="search" placeholder="Search name…" value="<?= htmlspecialchars($search) ?>"
            class="border border-mist-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-royal-400">
        <select name="method" class="border border-mist-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-royal-400">
            <option value="">All Methods</option>
            <?php foreach(['cash'=>'Cash','mpesa'=>'M-Pesa','cheque'=>'Cheque','bank_transfer'=>'Bank Transfer','other'=>'Other'] as $v=>$l): ?>
                <option value="<?= $v ?>" <?= $method===$v?'selected':'' ?>><?= $l ?></option>
            <?php endforeach; ?>
        </select>
        <input type="date" name="from_date" value="<?= htmlspecialchars($fromDate) ?>"
            class="border border-mist-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-royal-400">
        <input type="date" name="to_date" value="<?= htmlspecialchars($toDate) ?>"
            class="border border-mist-200 rounded-xl px-3 py-2 text-sm focus:outline-none focus:border-royal-400">
    </div>
    <div class="flex gap-2 mt-3">
        <button type="submit" class="px-4 py-2 bg-royal-600 text-white rounded-xl text-xs font-semibold hover:bg-royal-700 transition">Filter</button>
        <a href="view.php" class="px-4 py-2 bg-mist-100 text-mist-700 rounded-xl text-xs font-semibold hover:bg-mist-200 transition">Clear</a>
    </div>
</form>

<?php if (isset($_GET['success'])): ?>
<div class="mb-4 p-3 bg-emerald-50 border border-emerald-200 rounded-xl text-sm text-emerald-700 font-medium">✓ Contribution recorded successfully.</div>
<?php endif; ?>
<?php if ($formError && !$openModal): ?>
<div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700"><?php echo htmlspecialchars($formError); ?></div>
<?php endif; ?>
<?php if (isset($_GET['deleted'])): ?>
<div class="mb-4 p-3 bg-amber-50 border border-amber-200 rounded-xl text-sm text-amber-700 font-medium">
    Contribution deleted.
</div>
<?php endif; ?>

<?php if (empty($contributions)): ?>
<div class="bg-white rounded-2xl border border-mist-200 shadow-sm p-12 text-center">
    <div class="w-16 h-16 bg-mist-100 rounded-full flex items-center justify-center mx-auto mb-4">
        <svg class="w-8 h-8 text-mist-300" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75"/>
        </svg>
    </div>
    <p class="text-mist-500 font-semibold">No contributions found.</p>
    <button onclick="showModal('addContributionModal')" class="mt-3 inline-block text-sm text-royal-600 hover:underline font-semibold">Record the first contribution →</button>
</div>
<?php else: ?>
<?php
$methodColors = ['cash'=>'bg-emerald-100 text-emerald-700','mpesa'=>'bg-blue-100 text-blue-700','cheque'=>'bg-purple-100 text-purple-700','bank_transfer'=>'bg-dawn-100 text-dawn-700','other'=>'bg-mist-100 text-mist-600'];
$methodLabels = ['cash'=>'Cash','mpesa'=>'M-Pesa','cheque'=>'Cheque','bank_transfer'=>'Bank Transfer','other'=>'Other'];
?>
<div class="bg-white rounded-2xl border border-mist-200 shadow-sm overflow-hidden">
    <div class="overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="bg-gray-50 border-b border-mist-100">
                <tr>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">#</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Date</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Contributor</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Method</th>
                    <th class="px-5 py-3 text-left text-xs font-semibold text-gray-500 uppercase">Purpose</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Amount</th>
                    <th class="px-5 py-3 text-right text-xs font-semibold text-gray-500 uppercase">Actions</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100">
                <?php foreach ($contributions as $i => $row):
                    $name = $row['member_id']
                        ? htmlspecialchars(trim($row['first_name'] . ' ' . $row['last_name']))
                        : htmlspecialchars($row['contributor_name'] ?? 'Unknown');
                    $isMember  = !empty($row['member_id']);
                    $badgeColor = $methodColors[$row['payment_method']] ?? 'bg-mist-100 text-mist-600';
                    $badgeLabel = $methodLabels[$row['payment_method']] ?? $row['payment_method'];
                ?>
                <tr class="hover:bg-gray-50">
                    <td class="px-5 py-3 text-mist-400 text-xs"><?= $i + 1 ?></td>
                    <td class="px-5 py-3 text-mist-600 whitespace-nowrap">
                        <?= date('d M Y', strtotime($row['contribution_date'])) ?>
                    </td>
                    <td class="px-5 py-3">
                        <span class="font-semibold text-royal-800"><?= $name ?></span>
                        <?php if ($isMember): ?>
                            <span class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded-full bg-royal-100 text-royal-600 font-semibold">Member</span>
                        <?php else: ?>
                            <span class="ml-1.5 text-[10px] px-1.5 py-0.5 rounded-full bg-mist-100 text-mist-500 font-semibold">External</span>
                        <?php endif; ?>
                    </td>
                    <td class="px-5 py-3">
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase <?= $badgeColor ?>"><?= $badgeLabel ?></span>
                    </td>
                    <td class="px-5 py-3 text-mist-500 max-w-[160px] truncate">
                        <?= htmlspecialchars($row['purpose'] ?? '—') ?>
                    </td>
                    <td class="px-5 py-3 text-right font-bold text-emerald-600">
                        Tsh <?= number_format($row['amount']) ?>
                    </td>
                    <td class="px-5 py-3 text-right">
                        <a href="delete.php?id=<?= $row['id'] ?>"
                           onclick="return confirm('Delete this contribution record?')"
                           class="text-xs text-red-400 hover:text-red-600 font-semibold transition">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
            <tfoot class="bg-gray-50 border-t border-mist-200">
                <tr>
                    <td colspan="5" class="px-5 py-3 text-sm font-bold text-mist-700">Total</td>
                    <td class="px-5 py-3 text-right font-bold text-emerald-600 text-sm">
                        Tsh <?= number_format($totalAmount) ?>
                    </td>
                    <td></td>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?php endif; ?>

<!-- Record Contribution Modal -->
<div id="addContributionModal" class="fixed inset-0 z-50 hidden items-center justify-center">
    <div class="absolute inset-0 bg-black/40 backdrop-blur-sm" onclick="hideModal('addContributionModal')"></div>
    <div class="relative bg-white rounded-2xl shadow-2xl w-full max-w-lg mx-4 p-6 z-10 overflow-y-auto max-h-[90vh]">
        <div class="flex items-center justify-between mb-5">
            <h3 class="text-lg font-heading font-bold text-royal-800">Record Contribution</h3>
            <button onclick="hideModal('addContributionModal')" class="text-mist-400 hover:text-mist-600 transition">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"/></svg>
            </button>
        </div>
        <?php if ($formError): ?>
        <div class="mb-4 p-3 bg-red-50 border border-red-200 rounded-xl text-sm text-red-700"><?php echo htmlspecialchars($formError); ?></div>
        <?php endif; ?>
        <form method="POST" class="space-y-4">
            <input type="hidden" name="_modal_add_contribution" value="1">
            <!-- Contributor type -->
            <div>
                <label class="block text-sm font-semibold text-mist-700 mb-2">Contributor Type *</label>
                <div class="flex gap-4">
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="contributor_type" value="member" id="type_member"
                            <?php echo ($savedPost['contributor_type'] ?? 'member') === 'member' ? 'checked' : ''; ?>
                            onchange="toggleContributorType()"
                            class="accent-royal-600">
                        <span class="text-sm text-mist-700">Department Member</span>
                    </label>
                    <label class="flex items-center gap-2 cursor-pointer">
                        <input type="radio" name="contributor_type" value="external" id="type_external"
                            <?php echo ($savedPost['contributor_type'] ?? '') === 'external' ? 'checked' : ''; ?>
                            onchange="toggleContributorType()"
                            class="accent-royal-600">
                        <span class="text-sm text-mist-700">External Person</span>
                    </label>
                </div>
            </div>
            <!-- Member select -->
            <div id="field_member">
                <label class="block text-sm font-semibold text-mist-700 mb-1.5">Select Member *</label>
                <select name="member_id" class="w-full border border-mist-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-royal-400 focus:ring-2 focus:ring-royal-100">
                    <option value="">Choose member…</option>
                    <?php foreach ($deptMembers as $m): ?>
                    <option value="<?php echo $m['id']; ?>" <?php echo ((int)($savedPost['member_id'] ?? 0)) === (int)$m['id'] ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($m['first_name'] . ' ' . $m['last_name']); ?>
                    </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <!-- External name -->
            <div id="field_external" style="display:none">
                <label class="block text-sm font-semibold text-mist-700 mb-1.5">Contributor Name *</label>
                <input type="text" name="contributor_name" placeholder="Full name"
                    value="<?php echo htmlspecialchars($savedPost['contributor_name'] ?? ''); ?>"
                    class="w-full border border-mist-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-royal-400 focus:ring-2 focus:ring-royal-100">
            </div>
            <!-- Amount + Method -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-semibold text-mist-700 mb-1.5">Amount (Tsh) *</label>
                    <input type="number" name="amount" min="1" step="any" placeholder="0"
                        value="<?php echo htmlspecialchars($savedPost['amount'] ?? ''); ?>"
                        class="w-full border border-mist-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-royal-400 focus:ring-2 focus:ring-royal-100">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-mist-700 mb-1.5">Payment Method *</label>
                    <select name="payment_method" class="w-full border border-mist-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-royal-400 focus:ring-2 focus:ring-royal-100">
                        <?php foreach(['cash'=>'Cash','mpesa'=>'M-Pesa','cheque'=>'Cheque','bank_transfer'=>'Bank Transfer','other'=>'Other'] as $v=>$l): ?>
                        <option value="<?php echo $v; ?>" <?php echo ($savedPost['payment_method'] ?? 'cash') === $v ? 'selected' : ''; ?>><?php echo $l; ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <!-- Date + Purpose -->
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-semibold text-mist-700 mb-1.5">Date *</label>
                    <input type="date" name="contribution_date"
                        value="<?php echo htmlspecialchars($savedPost['contribution_date'] ?? date('Y-m-d')); ?>"
                        class="w-full border border-mist-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-royal-400 focus:ring-2 focus:ring-royal-100">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-mist-700 mb-1.5">Purpose</label>
                    <input type="text" name="purpose" placeholder="e.g. Building fund"
                        value="<?php echo htmlspecialchars($savedPost['purpose'] ?? ''); ?>"
                        class="w-full border border-mist-200 rounded-xl px-3 py-2.5 text-sm focus:outline-none focus:border-royal-400 focus:ring-2 focus:ring-royal-100">
                </div>
            </div>
            <div class="flex gap-3 pt-1">
                <button type="submit" class="flex-1 py-2.5 bg-royal-600 hover:bg-royal-700 text-white rounded-xl text-sm font-semibold shadow transition">Save Contribution</button>
                <button type="button" onclick="hideModal('addContributionModal')" class="flex-1 py-2.5 bg-mist-100 hover:bg-mist-200 text-mist-700 rounded-xl text-sm font-semibold transition">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function showModal(id){const el=document.getElementById(id);el.classList.remove('hidden');el.classList.add('flex');document.body.style.overflow='hidden';}
function hideModal(id){const el=document.getElementById(id);el.classList.add('hidden');el.classList.remove('flex');document.body.style.overflow='';}
function toggleContributorType(){
    const isMember=document.getElementById('type_member').checked;
    document.getElementById('field_member').style.display=isMember?'':'none';
    document.getElementById('field_external').style.display=isMember?'none':'';
}
<?php if ($openModal): ?>document.addEventListener('DOMContentLoaded',()=>showModal('<?php echo $openModal; ?>'));<?php endif; ?>
<?php if (($savedPost['contributor_type'] ?? 'member') === 'external'): ?>document.addEventListener('DOMContentLoaded',toggleContributorType);<?php endif; ?>
</script>

<?php include __DIR__ . '/../includes/footer.php'; ?>
