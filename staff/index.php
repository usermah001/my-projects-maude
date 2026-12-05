<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('staff');

// Fetch the staff profile picture from the database
$stmt = $pdo->prepare("SELECT profile_pic FROM staff_profiles WHERE user_id = ?");
$stmt->execute([$u['id']]);
$staffData = $stmt->fetch();
$profile_pic = $staffData['profile_pic'] ?? null;

portal_layout('Teacher Dashboard', 'staff', 'Dashboard', $u['full_name']); 
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- Profile Welcome Card -->
<div class="welcome-card" style="display: flex; align-items: center; gap: 25px; padding: 30px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb; box-shadow: 0 4px 15px rgba(8,54,125,.05); margin-bottom: 25px;">
    
    <!-- Profile Picture -->
    <?php if($profile_pic): ?>
        <img src="<?= url('public/uploads/staff/'.$profile_pic) ?>" alt="Profile" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 4px solid #eaf3ff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
    <?php else: ?>
        <div style="width: 100px; height: 100px; border-radius: 50%; background: #eaf3ff; color: #0755bd; display: flex; align-items: center; justify-content: center; font-size: 36px; font-weight: bold; border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
        </div>
    <?php endif; ?>

    <div>
        <h2 style="margin: 0 0 5px 0; color: #062c70; font-size: 24px;">Welcome, <?= e($u['full_name']) ?>!</h2>
        <p style="margin: 0; color: #61718d; font-size: 14px;">Manage assigned subjects, enter scores and prepare student comments.</p>
    </div>
</div>

<!-- Quick Actions Grid -->
<div class="quick-grid">
    <a class="quick-card" href="<?= url('staff/subjects.php') ?>">
        <i class="fas fa-book" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
        <b>My Subjects</b>
    </a>
    
    <a class="quick-card" href="<?= url('staff/scores.php') ?>">
        <i class="fas fa-pen" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
        <b>Enter Scores</b>
    </a>
    
    <a class="quick-card" href="<?= url('staff/ai-comments.php') ?>">
        <i class="fas fa-magic" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
        <b>AI Comments</b>
    </a>
</div>

<?php portal_end(); ?>