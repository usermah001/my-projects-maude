<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('student');
$s = current_student($pdo, (int)$u['id']);

$invoice_id = (int)($_GET['invoice_id'] ?? 0);

if (!$invoice_id) {
    die("Invalid Receipt Request. No invoice specified.");
}

// Fetch ONLY the specific invoice and its associated verified payment(s)
$stmt = $pdo->prepare('
    SELECT i.*, t.term_name, t.session_name, p.rrr, p.verified_at, p.amount as payment_amount
    FROM fee_invoices i 
    JOIN academic_terms t ON t.id = i.term_id 
    LEFT JOIN payments p ON p.invoice_id = i.id AND p.status = "paid"
    WHERE i.student_id = ? AND i.id = ?
');
$stmt->execute([$s['id'], $invoice_id]);
$receipts = $stmt->fetchAll();

if (empty($receipts)) {
    die("Receipt not found or you do not have permission to view it.");
}

// Calculate total paid specifically for THIS invoice
$invoice_total_paid = $receipts[0]['paid_amount'];
?>

<!DOCTYPE html>
<html>
<head>
    <title>Fee Receipt - <?= e($u['full_name']) ?></title>
    <style>
        body { font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif; background: #fff; color: #000; padding: 40px; }
        .receipt-box { max-width: 800px; margin: 0 auto; border: 2px solid #000; padding: 30px; position: relative; }
        .header { text-align: center; border-bottom: 2px solid #000; padding-bottom: 20px; margin-bottom: 20px; }
        .header h1 { margin: 0; font-size: 24px; text-transform: uppercase; letter-spacing: 2px; }
        .header p { margin: 5px 0 0; font-size: 14px; }
        .details { display: flex; justify-content: space-between; margin-bottom: 20px; }
        .details div { font-size: 15px; line-height: 1.6; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 20px; }
        th, td { border: 1px solid #000; padding: 10px; text-align: left; }
        th { background: #eee; }
        .total { text-align: right; font-size: 18px; font-weight: bold; margin-top: 20px; }
        .stamp { position: absolute; bottom: 80px; right: 50px; border: 3px dashed #ccc; padding: 20px; color: #ccc; font-weight: bold; font-size: 20px; transform: rotate(-15deg); }
        .footer { margin-top: 50px; display: flex; justify-content: space-between; font-size: 14px; }
        .no-print { text-align: center; margin-top: 30px; }
        @media print {
            .no-print { display: none; }
            body { padding: 0; }
        }
    </style>
</head>
<body>

    <div class="receipt-box">
        <div class="header">
            <h1>Maude International School Academy</h1>
            <p>Official School Fees Payment Record</p>
            <p style="font-size: 12px;">Generated on: <?= date('d M, Y') ?></p>
        </div>

        <div class="details">
            <div>
                <strong>Student Name:</strong> <?= e($u['full_name']) ?><br>
                <strong>Admission No:</strong> <?= e($s['admission_no']) ?><br>
                <strong>Class:</strong> <?= e($s['class_name']) ?>
            </div>
            <div style="text-align: right;">
                <strong>Receipt Status:</strong> Verified<br>
                <strong>Session/Term:</strong> <?= e($receipts[0]['session_name'] . ' - ' . $receipts[0]['term_name']) ?><br>
                <strong>Total Amount Paid:</strong> ₦<?= number_format($invoice_total_paid, 2) ?>
            </div>
        </div>

        <table>
            <thead>
                <tr>
                    <th>Description</th>
                    <th>Amount Paid (₦)</th>
                    <th>Remita RRR</th>
                    <th>Date Paid</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($receipts as $r): ?>
                <tr>
                    <td><?= e($r['description']) ?></td>
                    <td><?= number_format($r['payment_amount'] ?? 0, 2) ?></td>
                    <td><?= e($r['rrr'] ?? 'N/A') ?></td>
                    <td><?= $r['verified_at'] ? date('d/m/Y', strtotime($r['verified_at'])) : 'N/A' ?></td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <div class="total">
            Total Verified: ₦<?= number_format($invoice_total_paid, 2) ?>
        </div>

        <!-- Stamp Placeholder -->
        <div class="stamp">OFFICIAL STAMP</div>

        <div class="footer">
            <div>
                <p>_________________________</p>
                <p>Bursar Signature</p>
            </div>
            <div style="text-align: right;">
                <p>_________________________</p>
                <p>Parent/Guardian Signature</p>
            </div>
        </div>
    </div>

    <div class="no-print">
        <button onclick="window.print()" style="padding: 15px 30px; font-size: 16px; background: #0755bd; color: #fff; border: none; border-radius: 8px; cursor: pointer;">
            <i class="fas fa-print"></i> Print / Save as PDF
        </button>
        <p style="margin-top: 10px; color: #666; font-size: 14px;">Bring this printed form to the school bursary for stamping and verification.</p>
        <br>
        <a href="<?= url('student/fees.php') ?>" style="color: #61718d; text-decoration: none;"> Back to Fees Page</a>
    </div>

</body>
</html>