<?php 
require __DIR__.'/../app/bootstrap.php';

$u = require_role('admin');

// Handle Profile Picture Upload
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['profile_pic'])) {
    $target_dir = __DIR__ . "/../public/uploads/profile/";
    if (!is_dir($target_dir)) { mkdir($target_dir, 0777, true); }
    
    $file_ext = pathinfo($_FILES["profile_pic"]["name"], PATHINFO_EXTENSION);
    $file_name = "admin_" . $u['id'] . "_" . time() . "." . $file_ext;
    $target_file = $target_dir . $file_name;
    
    if (move_uploaded_file($_FILES["profile_pic"]["tmp_name"], $target_file)) {
        $stmt = $pdo->prepare("UPDATE users SET profile_pic = ? WHERE id = ?");
        $stmt->execute([$file_name, $u['id']]);
        redirect('admin/index.php');
    }
}

// Fetch admin details to get the saved profile pic
$stmtUser = $pdo->prepare("SELECT profile_pic FROM users WHERE id = ?");
$stmtUser->execute([$u['id']]);
$userData = $stmtUser->fetch();
$profile_pic = $userData['profile_pic'] ?? 'default-avatar.png';

// Fetch statistics
$students = (int)$pdo->query('SELECT COUNT(*) FROM students')->fetchColumn();
$staff = (int)$pdo->query('SELECT COUNT(*) FROM staff_profiles')->fetchColumn();
$paid = (float)$pdo->query("SELECT COALESCE(SUM(paid_amount),0) FROM fee_invoices")->fetchColumn();
$out = (float)$pdo->query("SELECT COALESCE(SUM(amount-paid_amount),0) FROM fee_invoices")->fetchColumn();

// FIX: Changed 'Dashboard' to 'Admin Dashboard' to match sidebar menu
portal_layout('Administrator Dashboard', 'admin', 'Admin Dashboard', $u['full_name']); 
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="dashboard-wrapper" style="padding: 20px;">
    
    <!-- Admin Profile Section -->
    <div class="welcome-card" style="display: flex; align-items: center; justify-content: space-between; background: #fff; padding: 20px; border-radius: 12px; border: 1px solid #d5e5fb; box-shadow: 0 4px 15px rgba(8,54,125,.05); margin-bottom: 25px;">
        <div style="display: flex; align-items: center; gap: 20px;">
            <div style="position: relative;">
                <img src="<?=url('public/uploads/profile/'.$profile_pic)?>" alt="Admin Profile" style="width: 80px; height: 80px; border-radius: 50%; object-fit: cover; border: 3px solid #eaf3ff;">
            </div>
            <div>
                <h2 style="margin: 0; color: #062c70; font-size: 22px;">Welcome, <?=e($u['full_name'])?></h2>
                <p style="margin: 5px 0 0 0; color: #61718d; font-size: 14px;">Administrator Portal</p>
            </div>
        </div>
        
        <!-- Profile Picture Upload Form -->
        <form method="POST" enctype="multipart/form-data" style="margin: 0;">
            <label for="profileUpload" class="button" style="cursor: pointer; background: #eaf3ff; color: #0755bd; padding: 10px 15px; border-radius: 8px; font-weight: 600; font-size: 13px; display: flex; align-items: center; gap: 8px;">
                <i class="fas fa-camera"></i> Change Picture
            </label>
            <input type="file" id="profileUpload" name="profile_pic" accept="image/*" style="display: none;" onchange="this.form.submit()">
        </form>
    </div>

    <!-- Statistics Grid -->
    <div class="stats-grid">
        <div class="stat">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                <i class="fas fa-user-graduate" style="color: #0755bd; font-size: 20px;"></i>
                <span>Students</span>
            </div>
            <strong><?=$students?></strong>
        </div>
        
        <div class="stat">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                <i class="fas fa-chalkboard-teacher" style="color: #0755bd; font-size: 20px;"></i>
                <span>Teachers / Staff</span>
            </div>
            <strong><?=$staff?></strong>
        </div>
        
        <div class="stat">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                <i class="fas fa-money-bill-wave" style="color: #087443; font-size: 20px;"></i>
                <span>Total Revenue Recorded</span>
            </div>
            <strong>₦<?=number_format($paid,2)?></strong>
        </div>
        
        <div class="stat">
            <div style="display: flex; align-items: center; gap: 10px; margin-bottom: 10px;">
                <i class="fas fa-exclamation-circle" style="color: #991b1b; font-size: 20px;"></i>
                <span>Outstanding Fees</span>
            </div>
            <strong>₦<?=number_format($out,2)?></strong>
        </div>
    </div>

    <!-- Quick Actions Grid -->
    <div class="quick-grid">
        <a class="quick-card" href="<?=url('admin/students.php')?>">
            <i class="fas fa-users" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
            <b>Manage Students</b>
        </a>
        
        <a class="quick-card" href="<?=url('admin/teachers.php')?>">
            <i class="fas fa-chalkboard-teacher" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
            <b>Manage Teachers</b>
        </a>
        
        <a class="quick-card" href="<?=url('admin/results.php')?>">
            <i class="fas fa-file-alt" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
            <b>Manage Results</b>
        </a>
        
        <a class="quick-card" href="<?=url('admin/fees.php')?>">
            <i class="fas fa-credit-card" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
            <b>Fee Management</b>
        </a>
        
        <a class="quick-card" href="<?=url('admin/announcements.php')?>">
            <i class="fas fa-bullhorn" style="font-size: 28px; color: #0755bd; margin-bottom: 10px;"></i>
            <b>Announcements</b>
        </a>
    </div>
</div>

<?php portal_end(); ?>