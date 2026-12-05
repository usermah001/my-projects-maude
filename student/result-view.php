<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('student');
$s = current_student($pdo, (int)$u['id']);
$term_id = (int)($_GET['term_id'] ?? 0);

// Fetch term details
$termStmt = $pdo->prepare('SELECT * FROM academic_terms WHERE id = ?');
$termStmt->execute([$term_id]);
$term = $termStmt->fetch();

if (!$term) {
    flash('error', 'Invalid term.');
    redirect('student/results.php');
}

// Check Fee Gate
$balance = fee_balance($pdo, (int)$s['id'], $term_id);
if ($balance > 0.009) {
    flash('error', 'You must complete your fee payment for this term to view the results.');
    redirect('student/results.php');
}

// Fetch Results
$stmt = $pdo->prepare('
    SELECT r.*, sub.name as subject_name 
    FROM results r 
    JOIN subjects sub ON sub.id = r.subject_id 
    WHERE r.student_id = ? AND r.term_id = ? AND r.status = "published"
');
$stmt->execute([$s['id'], $term_id]);
$results = $stmt->fetchAll();

portal_layout('Result Details', 'student', 'Check Result', $u['full_name']);
?>

<div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
    <div>
        <h2 style="margin: 0; color: #062c70;"><?= e($term['session_name']) ?> - <?= e($term['term_name']) ?></h2>
        <p style="margin: 5px 0 0 0; color: #61718d;">Detailed Academic Report</p>
    </div>
    <a href="results.php" class="button outline" style="text-decoration: none; background: #eee; color: #333;"> Back to History</a>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Subject</th>
                <th>Test (30)</th>
                <th>Exam (70)</th>
                <th>Total</th>
                <th>Grade</th>
            </tr>
        </thead>
        <tbody>
            <?php 
            $total_score = 0;
            $subject_count = 0;
            foreach($results as $r): 
                $total = $r['test_score'] + $r['exam_score'];
                $total_score += $total;
                $subject_count++;
                
                $grade = 'F'; $color = '#991b1b';
                if ($total >= 70) { $grade = 'A'; $color = '#087443'; }
                elseif ($total >= 60) { $grade = 'B'; $color = '#0755bd'; }
                elseif ($total >= 50) { $grade = 'C'; $color = '#b17b0b'; }
                elseif ($total >= 40) { $grade = 'D'; $color = '#c06200'; }
            ?>
            <tr>
                <td><strong><?= e($r['subject_name']) ?></strong></td>
                <td><?= number_format($r['test_score'], 1) ?></td>
                <td><?= number_format($r['exam_score'], 1) ?></td>
                <td><strong><?= number_format($total, 1) ?></strong></td>
                <td>
                    <span style="background: <?= $color ?>; color: #fff; padding: 4px 10px; border-radius: 5px; font-weight: 700;">
                        <?= $grade ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
            
            <?php if(!empty($results)): 
                $average = $total_score / $subject_count;
            ?>
                <tr style="background: #eaf3ff;">
                    <td colspan="4" style="text-align: right; font-weight: 700; font-size: 16px;">Overall Average:</td>
                    <td style="font-weight: 800; color: #0755bd; font-size: 18px;">
                        <?= number_format($average, 1) ?>%
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php portal_end(); ?>