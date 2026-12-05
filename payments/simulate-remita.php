<?php 
require __DIR__.'/../app/bootstrap.php';
$order_id = $_GET['order_id'] ?? '';

$q = $pdo->prepare('SELECT p.*, i.description FROM payments p JOIN fee_invoices i ON i.id=p.invoice_id WHERE p.order_id=?');
$q->execute([$order_id]);
$payment = $q->fetch();

if (!$payment) die("Invalid Payment Order.");

// Handle Fake Success
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pdo->beginTransaction();
    try {
        // 1. Mark payment as paid
        $pdo->prepare('UPDATE payments SET status="paid", verified_at=NOW() WHERE id=?')->execute([$payment['id']]);
        
        // 2. Update the invoice balance
        $pdo->prepare('UPDATE fee_invoices SET paid_amount = paid_amount + ? WHERE id=?')->execute([$payment['amount'], $payment['invoice_id']]);
        
        $pdo->commit();
        flash('success', 'Payment successful! Your portal is now updated.');
        redirect('student/fees.php');
    } catch (Exception $e) {
        $pdo->rollBack();
        die("Payment simulation failed.");
    }
}

layout_header('Remita Payment Simulation');
?>

<div style="max-height: 80vh; display: flex; align-items: center; justify-content: center; background: #f5f9ff; padding: 40px 20px; margin: -20px;">
    <div class="card" style="max-width: 500px; width: 100%; padding: 40px; text-align: center;">
        <h2 style="color: #0755bd; margin-top: 0;">Remita Payment</h2>
        <p style="color: #61718d;">Simulated Remita Gateway (Test Mode)</p>
        
        <div style="background: #f9fcff; border: 1px dashed #0755bd; border-radius: 8px; padding: 20px; margin: 25px 0;">
            <p style="margin: 0; font-size: 13px; color: #61718d;">RRR Code</p>
            <h3 style="margin: 5px 0 15px 0; color: #062c70; letter-spacing: 2px;"><?= e($payment['rrr']) ?></h3>
            
            <p style="margin: 0; font-size: 13px; color: #61718d;">Amount to Pay</p>
            <h2 style="margin: 5px 0 0 0; color: #087443;">₦<?= number_format($payment['amount'], 2) ?></h2>
        </div>
        
        <p style="font-size: 14px; color: #10264d; margin-bottom: 30px;">
            Description: <strong><?= e($payment['description']) ?></strong>
        </p>

        <form method="POST">
            <button type="submit" class="button full" style="background: #087443; color: #fff; padding: 15px; font-size: 16px; border: none; border-radius: 8px; width: 100%; cursor: pointer;">
                <i class="fas fa-check-circle"></i> Complete Payment
            </button>
        </form>
        
        <a href="<?= url('student/fees.php') ?>" style="display: block; margin-top: 20px; color: #991b1b; text-decoration: none; font-size: 14px;">Cancel and return to portal</a>
    </div>
</div>

<?php layout_footer(); ?>