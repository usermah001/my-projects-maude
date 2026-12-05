<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('student');
$s = current_student($pdo, (int)$u['id']);

// Fetch ALL invoices for this student, ordered by newest first
$q = $pdo->prepare('
    SELECT i.*, t.term_name, t.session_name 
    FROM fee_invoices i 
    JOIN academic_terms t ON t.id = i.term_id 
    WHERE i.student_id = ? 
    ORDER BY i.id DESC
');
$q->execute([$s['id'] ?? 0]);
$invoices = $q->fetchAll();

portal_layout('School Fees', 'student', 'School Fees', $u['full_name']);
?>

<div class="card" style="max-width: 800px; margin: 0 auto;">
    <h2 style="color: #062c70;">School Fees Payment</h2>
    
    <?php if(empty($invoices)): ?>
        <p>No fee invoice has been assigned yet. Contact the school administrator.</p>
    <?php else: ?>
        <?php foreach($invoices as $index => $invoice): 
            $balance = $invoice['amount'] - $invoice['paid_amount'];
        ?>
            <div style="border: 1px solid #d5e5fb; border-radius: 8px; padding: 20px; margin-bottom: 20px; background: <?= $index === 0 ? '#f9fcff' : '#fff' ?>;">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                    <h3 style="margin: 0; color: #0755bd; font-size: 16px;">
                        <?= e($invoice['description']) ?>
                        <?php if($index === 0): ?>
                            <span style="background: #0755bd; color: #fff; font-size: 10px; padding: 2px 8px; border-radius: 10px; margin-left: 5px;">Latest</span>
                        <?php endif; ?>
                    </h3>
                    <span style="font-size: 13px; color: #61718d;"><?= e($invoice['session_name'] . ' / ' . $invoice['term_name']) ?></span>
                </div>
                
                <div style="display: grid; grid-template-columns: 1fr 1fr 1fr; gap: 10px; text-align: center; background: #fff; padding: 10px; border-radius: 5px;">
                    <div><small style="color: #61718d;">Total Fee</small><br><strong>₦<?= number_format($invoice['amount'], 2) ?></strong></div>
                    <div><small style="color: #61718d;">Paid</small><br><strong style="color: #087443;">₦<?= number_format($invoice['paid_amount'], 2) ?></strong></div>
                    <div><small style="color: #61718d;">Balance</small><br><strong style="color: #991b1b;">₦<?= number_format($balance, 2) ?></strong></div>
                </div>

                <?php if($balance > 0): ?>
                    <form method="POST" action="<?= url('payments/create.php') ?>" style="margin-top: 15px; display: flex; gap: 10px;">
                        <?= csrf_field() ?>
                        <input type="hidden" name="invoice_id" value="<?= $invoice['id'] ?>">
                        <input type="number" name="pay_amount" min="1" max="<?= $balance ?>" step="0.01" required placeholder="Amount to pay" style="flex: 1; padding: 10px; border: 1px solid #d5e5fb; border-radius: 5px;">
                        <button type="submit" class="button" style="background: #0755bd;">Pay with Remita</button>
                    </form>
                <?php else: ?>
                    <div style="margin-top: 15px; text-align: center;">
                        <span class="pill success">Fully Paid</span>
                        <!-- Pass the specific invoice ID to the receipt -->
                        <a href="<?= url('payments/receipt.php?invoice_id=' . $invoice['id']) ?>" class="button small" style="background: #087443; color: #fff; text-decoration: none; margin-left: 10px;">
                            <i class="fas fa-download"></i> Download Receipt
                        </a>
                    </div>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>

<?php portal_end(); ?>