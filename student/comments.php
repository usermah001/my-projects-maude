<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('student');
$s = current_student($pdo, (int)$u['id']);
$term = active_term($pdo);
$rows = [];
$principal_comment = '';
$title = 'Principal'; // Default title

if ($s && $term && fee_balance($pdo, (int)$s['id'], (int)$term['id']) <= 0.009) {
    
    // Determine Title based on class (JSS = Headmaster, SS = Principal)
    $className = $s['class_name'] ?? '';
    $isJss = stripos($className, 'JSS') !== false;
    $title = $isJss ? 'Headmaster' : 'Principal';

    // Fetch Teacher Comments (Fixed SQL query)
    $q = $pdo->prepare('
        SELECT sub.name, r.teacher_comment, r.test_score + r.exam_score as total, u.full_name as teacher_name
        FROM results r 
        JOIN subjects sub ON sub.id=r.subject_id 
        LEFT JOIN staff_profiles sp ON sp.id = sub.staff_id
        LEFT JOIN users u ON u.id = sp.user_id
        WHERE r.student_id=? AND r.term_id=? AND r.status="published"
    ');
    $q->execute([$s['id'], $term['id']]);
    $rows = $q->fetchAll();

    // Fetch Overall Comment (Fixed SQL query)
    $pc = $pdo->prepare('SELECT comment FROM principal_comments WHERE student_id=? AND term_id=? AND status="approved"');
    $pc->execute([$s['id'], $term['id']]);
    $principal_comment = $pc->fetchColumn() ?: 'Pending school review.';
}

portal_layout('Check Comments', 'student', 'Check Comments', $u['full_name']);
?>

<div class="news-grid" style="display: flex; flex-direction: column; gap: 20px;">
    
    <?php if (empty($rows)): ?>
        <div class="card" style="padding: 30px; text-align: center;">
            <h2 style="color: #062c70;">No Comments Available Yet</h2>
            <p style="color: #61718d;">Comments will appear after your result is published and fee requirements are met.</p>
        </div>
    <?php else: ?>
        
        <!-- Display Teacher Comments -->
        <?php foreach($rows as $r): ?>
            <article class="card" style="padding: 25px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb; box-shadow: 0 4px 15px rgba(8,54,125,.05);">
                <div style="display: flex; justify-content: space-between; align-items: center; border-bottom: 1px solid #eaf3ff; padding-bottom: 15px; margin-bottom: 15px;">
                    <h3 style="margin: 0; color: #0755bd; font-size: 18px;"><?= e($r['name']) ?></h3>
                    <span style="background: #eaf3ff; color: #0755bd; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                        Total: <?= e($r['total']) ?>/100
                    </span>
                </div>
                
                <div style="background: #f9fcff; padding: 15px; border-radius: 8px; border-left: 4px solid #0755bd;">
                    <p style="margin: 0 0 10px 0; font-size: 12px; color: #61718d; text-transform: uppercase; font-weight: 700;">
                        <i class="fas fa-chalkboard-teacher"></i> Teacher's Comment
                        <?php if($r['teacher_name']): ?>
                            <span style="text-transform: none; font-weight: normal;"> - <?= e($r['teacher_name']) ?></span>
                        <?php endif; ?>
                    </p>
                    <p style="margin: 0; color: #10264d; font-size: 15px; line-height: 1.6;">
                        <?= nl2br(e($r['teacher_comment'] ?? 'No comment submitted yet.')) ?>
                    </p>
                </div>
            </article>
        <?php endforeach; ?>

        <!-- Display Overall Principal/Headmaster Comment -->
        <article class="card" style="padding: 30px; background: #062c70; color: #fff; border-radius: 12px; border: 2px solid #ffc52e; box-shadow: 0 4px 15px rgba(8,54,125,.15);">
            <div style="display: flex; align-items: center; gap: 15px; margin-bottom: 20px;">
                <div style="width: 50px; height: 50px; background: #ffc52e; color: #062c70; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 24px;">
                    <i class="fas fa-user-tie"></i>
                </div>
                <div>
                    <h3 style="margin: 0; color: #ffc52e; font-size: 20px;"><?= $title ?>'s Overall Comment</h3>
                    <p style="margin: 0; color: #a0b3d6; font-size: 13px;">Maude International School Academy</p>
                </div>
            </div>
            
            <p style="margin: 0; font-size: 16px; line-height: 1.8; font-style: italic;">
                "<?= nl2br(e($principal_comment)) ?>"
            </p>
        </article>

    <?php endif; ?>
</div>

<?php portal_end(); ?>