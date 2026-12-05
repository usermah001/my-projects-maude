<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('student');
$s = current_student($pdo, (int)$u['id']);

// Fetch all terms where this student has published results
$stmt = $pdo->prepare('
    SELECT DISTINCT t.id as term_id, t.session_name, t.term_name 
    FROM results r 
    JOIN academic_terms t ON t.id = r.term_id 
    WHERE r.student_id = ? AND r.status = "published"
    ORDER BY t.session_name DESC, t.id DESC
');
$stmt->execute([$s['id']]);
$terms = $stmt->fetchAll();

// Group terms by Session
$groupedTerms = [];
foreach ($terms as $t) {
    $groupedTerms[$t['session_name']][] = $t;
}

portal_layout('Check Result', 'student', 'Check Result', $u['full_name']);
?>

<div class="card" style="max-width: 700px; margin: 0 auto; padding: 0; overflow: hidden; border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 15px rgba(0,0,0,.03);">
    
    <!-- Header -->
    <div style="background: #f8fafc; padding: 15px 20px; border-bottom: 1px solid #e2e8f0;">
        <h3 style="margin: 0; color: #334155; font-size: 16px; font-weight: 600;">History</h3>
    </div>

    <!-- Body -->
    <div style="padding: 20px; background: #fff;">
        <?php if(empty($groupedTerms)): ?>
            <p style="color: #64748b; text-align: center; margin: 20px 0;">No published results found yet.</p>
        <?php else: ?>
            
            <ul style="list-style: none; padding: 0; margin: 0; font-family: Arial, sans-serif; font-size: 14px; color: #475569;">
                <?php foreach($groupedTerms as $session => $sessionTerms): ?>
                    
                    <!-- Session Level -->
                    <li style="margin-bottom: 10px;">
                        <div style="display: flex; align-items: center; gap: 8px; color: #64748b; margin-bottom: 8px;">
                            <span style="font-size: 10px;">»</span>
                            <span><?= e($session) ?> Academic Session</span>
                        </div>
                        
                        <!-- Term Level -->
                        <ul style="list-style: none; padding-left: 25px; margin: 0;">
                            <?php foreach($sessionTerms as $t): 
                                // Check fee balance
                                $balance = fee_balance($pdo, (int)$s['id'], (int)$t['term_id']);
                                $isPaid = ($balance <= 0.009);
                            ?>
                                <li style="margin-bottom: 8px;">
                                    <div style="display: flex; align-items: center; gap: 8px;">
                                        <span style="font-size: 10px; color: #94a3b8;">»</span>
                                        
                                        <?php if($isPaid): ?>
                                            <a href="result-view.php?term_id=<?= $t['term_id'] ?>" style="color: #0755bd; text-decoration: none; font-weight: 600;" onmouseover="this.style.textDecoration='underline'" onmouseout="this.style.textDecoration='none'">
                                                <?= e($t['term_name']) ?>
                                            </a>
                                        <?php else: ?>
                                            <span style="color: #94a3b8;" title="Fees not paid for this term">
                                                <?= e($t['term_name']) ?> 
                                                <span style="font-size: 10px; background: #fee2e2; color: #991b1b; padding: 2px 6px; border-radius: 4px; margin-left: 5px;">Locked (Pay Fees)</span>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </li>
                <?php endforeach; ?>
            </ul>

        <?php endif; ?>
    </div>
</div>

<?php portal_end(); ?>