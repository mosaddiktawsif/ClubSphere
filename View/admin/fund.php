<?php
require_once __DIR__ . '/../partials/layout.php';
require_once __DIR__ . '/../../Model/ClubFund.php';

requireRole('admin');
$fund = new ClubFund(db());
$transactions = $fund->getAllTransactions();
$summary = $fund->getSummary();
$monthly = $fund->getMonthlySummary();

layout_start('Club Fund', 'fund');
?>
<div class="admin-stats">
    <div class="stat-box"><div class="stat-icon green">&#8593;</div>
        <div><div class="stat-value"><?php echo format_money($summary['total_income']); ?></div><div class="stat-label">Total Income</div></div></div>
    <div class="stat-box"><div class="stat-icon purple">&#8595;</div>
        <div><div class="stat-value"><?php echo format_money($summary['total_expense']); ?></div><div class="stat-label">Total Expenses</div></div></div>
    <div class="stat-box"><div class="stat-icon blue">&#2547;</div>
        <div><div class="stat-value"><?php echo format_money($summary['balance']); ?></div><div class="stat-label">Current Balance</div></div></div>
</div>

<div class="card">
    <h2>Record Transaction</h2>
    <form action="<?php echo BASE_URL; ?>/Controllers/AdminController.php" method="POST">
        <?php echo csrf_field(); ?>
        <input type="hidden" name="action" value="add_transaction">

        <label>Type</label>
        <select name="type" required>
            <option value="income">Income (sponsorship, entry fee, etc.)</option>
            <option value="expense">Expense (logistics, equipment, etc.)</option>
        </select>

        <label>Description</label>
        <input type="text" name="description" required maxlength="255">

        <label>Amount</label>
        <input type="number" step="0.01" min="0.01" name="amount" required>

        <button type="submit">Add Transaction</button>
    </form>
</div>

<?php if (!empty($monthly)): ?>
<div class="card wide">
    <h2>Monthly Summary</h2>
    <table>
        <tr><th>Month</th><th>Income</th><th>Expenses</th><th>Net</th></tr>
        <?php foreach ($monthly as $m): $net = $m['income'] - $m['expense']; ?>
        <tr>
            <td><?php echo e($m['month']); ?></td>
            <td class="text-green"><?php echo format_money($m['income']); ?></td>
            <td class="text-red"><?php echo format_money($m['expense']); ?></td>
            <td class="<?php echo $net >= 0 ? 'text-green' : 'text-red'; ?>"><?php echo format_money($net); ?></td>
        </tr>
        <?php endforeach; ?>
    </table>
</div>
<?php endif; ?>

<div class="card wide">
    <h2>Transaction History</h2>
    <?php if (empty($transactions)): ?>
        <p>No transactions recorded yet.</p>
    <?php else: ?>
        <table>
            <tr><th>Date</th><th>Type</th><th>Description</th><th>Amount</th><th>Logged By</th></tr>
            <?php foreach ($transactions as $t): ?>
            <tr>
                <td><?php echo e(format_date($t["transaction_date"], 'M j, Y H:i')); ?></td>
                <td class="<?php echo $t['type'] === 'income' ? 'text-green' : 'text-red'; ?>"><?php echo e(ucfirst($t["type"])); ?></td>
                <td><?php echo e($t["description"]); ?></td>
                <td><?php echo format_money($t["amount"]); ?></td>
                <td><?php echo e($t["logged_by"] ?? "—"); ?></td>
            </tr>
            <?php endforeach; ?>
        </table>
    <?php endif; ?>
</div>
<?php layout_end(); ?>
