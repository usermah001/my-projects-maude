<?php 
require __DIR__.'/../app/bootstrap.php';

$u = require_role('student');
$s = current_student($pdo, (int)$u['id']);

// If the student profile isn't linked, show an error
if (!$s) {
    echo '<div class="card"><h2>Profile Not Linked</h2><p>Your student profile has not been set up yet. Please contact the administrator.</p></div>';
    portal_end();
    exit;
}

portal_layout('My Profile', 'student', 'Profile', $u['full_name']);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div style="max-width: 800px; margin: 0 auto;">
    
    <div class="card" style="padding: 30px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb; box-shadow: 0 4px 15px rgba(8,54,125,.05);">
        
        <!-- Header (Photo & Name) -->
        <div style="display: flex; align-items: center; gap: 25px; border-bottom: 1px solid #eaf3ff; padding-bottom: 25px; margin-bottom: 25px;">
            
            <!-- Profile Picture -->
            <?php if(!empty($s['profile_pic'])): ?>
                <img src="<?= url('public/uploads/students/'.$s['profile_pic']) ?>" alt="Profile" style="width: 110px; height: 110px; border-radius: 50%; object-fit: cover; border: 4px solid #eaf3ff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
            <?php else: ?>
                <div style="width: 110px; height: 110px; border-radius: 50%; background: #eaf3ff; color: #0755bd; display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: bold; border: 4px solid #fff; box-shadow: 0 4px 10px rgba(0,0,0,0.1);">
                    <?= strtoupper(substr($u['full_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>

            <div>
                <h2 style="margin: 0 0 5px 0; color: #062c70; font-size: 26px;"><?= e($u['full_name']) ?></h2>
                <p style="margin: 0 0 10px 0; color: #0755bd; font-weight: 700; font-size: 16px;"><?= e($s['admission_no'] ?? 'No Registration Number') ?></p>
                
                <span style="display: inline-block; background: #eaf3ff; color: #0755bd; padding: 5px 12px; border-radius: 20px; font-size: 13px; font-weight: 700;">
                    <i class="fas fa-school"></i> <?= e($s['class_name'] ?? 'Class Not Assigned') ?>
                </span>
            </div>
        </div>

        <!-- Full Details Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 25px;">
            
            <!-- Left Column: Personal Info -->
            <div>
                <h3 style="color: #062c70; font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 8px;">
                    <i class="fas fa-user"></i> Personal Information
                </h3>
                
                <div style="margin-bottom: 15px;">
                    <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 4px;">Email Address</strong>
                    <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($s['email'] ?? 'Not Supplied') ?></p>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 4px;">Date of Birth</strong>
                    <p style="margin: 0; color: #10264d; font-size: 15px;"><?= !empty($s['dob']) ? date('F d, Y', strtotime($s['dob'])) : 'Not Supplied' ?></p>
                </div>

                <div style="margin-bottom: 15px;">
                    <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 4px;">State (Used as Password)</strong>
                    <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($s['state'] ?? 'Not Supplied') ?></p>
                </div>

                <div style="margin-bottom: 15px;">
                    <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 4px;">Year of Admission</strong>
                    <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($s['admission_year'] ?? 'Not Supplied') ?></p>
                </div>
            </div>

            <!-- Right Column: Guardian Info -->
            <div>
                <h3 style="color: #062c70; font-size: 16px; margin-bottom: 15px; border-bottom: 1px solid #eee; padding-bottom: 8px;">
                    <i class="fas fa-users"></i> Guardian Information
                </h3>
                
                <div style="margin-bottom: 15px;">
                    <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 4px;">Guardian Name</strong>
                    <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($s['guardian_name'] ?? 'Not Supplied') ?></p>
                </div>
                
                <div style="margin-bottom: 15px;">
                    <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 4px;">Guardian Phone Number</strong>
                    <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($s['guardian_phone'] ?? 'Not Supplied') ?></p>
                </div>
            </div>

        </div>

    </div>
</div>

<?php portal_end(); ?>