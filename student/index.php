<?php 
require __DIR__.'/../app/bootstrap.php';

$u = require_role('student');
$s = current_student($pdo, (int)$u['id']); 

if (!$s) exit('Student profile is not linked. Ask the administrator.');

$term = active_term($pdo);
$balance = fee_balance($pdo, (int)$s['id'], $term ? (int)$term['id'] : null);

// Fetch published results count
$q = $pdo->prepare('SELECT COUNT(*) FROM results WHERE student_id=? AND status="published"');
$q->execute([$s['id']]);
$published = (int)$q->fetchColumn();

// Fetch the student's profile picture directly from the students table
$profile_pic = $s['profile_pic'] ?? null;

portal_layout('Student Dashboard', 'student', 'Home', $u['full_name']); 
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Profile Welcome Card -->
<div class="welcome-card" style="display: flex; align-items: center; gap: 25px; padding: 30px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb; box-shadow: 0 4px 15px rgba(8,54,125,.05); margin-bottom: 25px;">
    
    <!-- Profile Picture -->
    <?php if($profile_pic): ?>
        <img src="<?= url('public/uploads/students/'.$profile_pic) ?>" alt="Profile" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 4px solid #eaf3ff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
    <?php else: ?>
        <div style="width: 100px; height: 100px; border-radius: 50%; background: #eaf3ff; color: #0755bd; display: flex; align-items: center; justify-content: center; font-size: 36px; font-weight: bold; border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
        </div>
    <?php endif; ?>

    <div>
        <h2 style="margin: 0 0 5px 0; color: #062c70; font-size: 24px;">Welcome, <?= e($u['full_name']) ?>!</h2>
        <p style="margin: 0 0 10px 0; color: #61718d; font-size: 14px;">Keep learning, growing and achieving.</p>
        
        <div style="display: flex; gap: 15px;">
            <span style="background: #eaf3ff; color: #0755bd; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                <i class="fas fa-id-card"></i> <?= e($s['admission_no']) ?>
            </span>
            <span style="background: #e8f1ff; color: #0645a0; padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                <i class="fas fa-school"></i> <?= e($s['class_name'] ?? 'Class not assigned') ?>
            </span>
        </div>
    </div>
</div>

<!-- Statistics Grid -->
<div class="stats-grid">
    <div class="stat">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
            <i class="fas fa-file-alt" style="color: #0755bd; font-size: 20px;"></i>
            <span>Published Results</span>
        </div>
        <strong><?= $published ?></strong>
    </div>
    
    <div class="stat">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
            <i class="fas fa-wallet" style="color: #087443; font-size: 20px;"></i>
            <span>Fee Balance</span>
        </div>
        <strong>₦<?= number_format($balance, 2) ?></strong>
    </div>
    
    <div class="stat">
        <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
            <i class="fas fa-calendar-alt" style="color: #b17b0b; font-size: 20px;"></i>
            <span>Academic Term</span>
        </div>
        <strong><?= e($term['term_name'] ?? 'Not set') ?></strong>
    </div>
</div>

<!-- Quick Actions Grid -->
<div class="quick-grid">
    <a class="quick-card" href="<?= url('student/results.php') ?>">
        <i class="fas fa-chart-bar" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
        <b>Check Result</b>
    </a>
    
    <a class="quick-card" href="<?= url('student/fees.php') ?>">
        <i class="fas fa-credit-card" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
        <b>School Fees</b>
    </a>
    
    <a class="quick-card" href="<?= url('student/comments.php') ?>">
        <i class="fas fa-comment-dots" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
        <b>Check Comments</b>
    </a>
    
    <a class="quick-card" href="<?= url('student/announcements.php') ?>">
        <i class="fas fa-bullhorn" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
        <b>Announcements</b>
    </a>
</div>

<?php portal_end(); ?>