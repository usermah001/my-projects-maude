<?php 
require __DIR__.'/../app/bootstrap.php';
verify_csrf();

$invoice_id = (int)($_POST['invoice_id'] ?? 0);
$pay_amount = (float)($_POST['pay_amount'] ?? 0);
$student_id = (int)current_student($pdo, (int)user()['id'])['id'];

if (!$invoice_id || $pay_amount <= 0) {
    flash('error', 'Please enter a valid amount.');
    redirect('student/fees.php');
}

// 1. Get Invoice
$stmt = $pdo->prepare("SELECT amount, paid_amount, description FROM fee_invoices WHERE id = ? AND student_id = ?");
$stmt->execute([$invoice_id, $student_id]);
$invoice = $stmt->fetch();

$balance = $invoice['amount'] - $invoice['paid_amount'];
if ($pay_amount > $balance) $pay_amount = $balance;

// 2. Generate Fake Order ID & RRR
$orderId = "DEMO-" . time();
$rrr = rand(100000000000, 999999999999);

// 3. Save as pending
$q = $pdo->prepare('INSERT INTO payments (invoice_id, student_id, order_id, rrr, amount, status) VALUES (?, ?, ?, ?, ?, "pending")');
$q->execute([$invoice_id, $student_id, $orderId, $rrr, $pay_amount]);

// 4. Redirect to Simulation Page
redirect('payments/simulate-remita.php?order_id=' . $orderId);
?>