<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

$id = (int)($_GET['id'] ?? 0);

// Fetch the student details
$stmt = $pdo->prepare('
    SELECT s.*, u.full_name, u.email, u.profile_pic as user_pic, c.name as class_name 
    FROM students s 
    JOIN users u ON u.id = s.user_id 
    LEFT JOIN classes c ON c.id = s.class_id 
    WHERE s.id = ?
');
$stmt->execute([$id]);
$student = $stmt->fetch();

if (!$student) {
    flash('error', 'Student not found.');
    redirect('admin/students.php');
}

// Determine which profile picture to use
$profile_pic = $student['profile_pic'] ?: $student['user_pic'];

portal_layout('Student Profile: ' . $student['full_name'], 'admin', 'Manage Students', $u['full_name']);
?>

<div style="max-width: 800px; margin: 0 auto;">
    
    <!-- <a href="students.php" style="color: #0755bd; text-decoration: none; font-weight: 700; display: inline-block; margin-bottom: 20px;">
        <i class="fas fa-arrow-left"></i> Back to Students List
    </a> -->
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
        <a href="students.php" style="color: #0755bd; text-decoration: none; font-weight: 700;">
            Back to Students List
        </a>
        <a href="students.php?delete=<?= $student['id'] ?>" style="color: #991b1b; text-decoration: none; font-weight: 700;" onclick="return confirm('Are you sure you want to delete this student?');">
            <i class="fas fa-trash"></i> Delete Student
        </a>
    </div>

    <div class="card" style="padding: 30px; background: #fff; border-radius: 12px; border: 1px solid #d5e5fb; box-shadow: 0 4px 15px rgba(8,54,125,.05);">
        
        <!-- Header -->
        <div style="display: flex; align-items: center; gap: 20px; border-bottom: 1px solid #eaf3ff; padding-bottom: 25px; margin-bottom: 25px;">
            <?php if($profile_pic): ?>
                <img src="<?= url('public/uploads/students/'.$profile_pic) ?>" alt="Profile" style="width: 100px; height: 100px; border-radius: 50%; object-fit: cover; border: 3px solid #eaf3ff;">
            <?php else: ?>
                <div style="width: 100px; height: 100px; border-radius: 50%; background: #eaf3ff; color: #0755bd; display: flex; align-items: center; justify-content: center; font-size: 36px; font-weight: bold;">
                    <?= strtoupper(substr($student['full_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            <div>
                <h2 style="margin: 0; color: #062c70; font-size: 26px;"><?= e($student['full_name']) ?></h2>
                <p style="margin: 5px 0 0 0; color: #0755bd; font-weight: 700; font-size: 15px;"><?= e($student['admission_no']) ?></p>
                <span style="display: inline-block; background: #eaf3ff; color: #0755bd; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700; margin-top: 8px;">
                    <?= e($student['class_name'] ?? 'No Class Assigned') ?>
                </span>
            </div>
        </div>

        <!-- Student Data Grid -->
        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
            
            <div>
                <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 5px;">Email Address</strong>
                <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($student['email'] ?? 'N/A') ?></p>
            </div>

            <div>
                <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 5px;">Date of Birth</strong>
                <p style="margin: 0; color: #10264d; font-size: 15px;"><?= $student['dob'] ? date('M d, Y', strtotime($student['dob'])) : 'N/A' ?></p>
            </div>

            <div>
                <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 5px;">State (Password)</strong>
                <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($student['state'] ?? 'N/A') ?></p>
            </div>

            <div>
                <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 5px;">Year of Admission</strong>
                <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($student['admission_year'] ?? 'N/A') ?></p>
            </div>

            <div style="grid-column: 1/-1; border-top: 1px solid #eaf3ff; margin: 10px 0;"></div>

            <div>
                <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 5px;">Guardian Name</strong>
                <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($student['guardian_name'] ?? 'N/A') ?></p>
            </div>

            <div>
                <strong style="display: block; color: #61718d; font-size: 12px; text-transform: uppercase; margin-bottom: 5px;">Guardian Phone</strong>
                <p style="margin: 0; color: #10264d; font-size: 15px;"><?= e($student['guardian_phone'] ?? 'N/A') ?></p>
            </div>

        </div>
    </div>
</div>

<?php portal_end(); ?>