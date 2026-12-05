<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

$id = (int)($_GET['id'] ?? 0);

// Fetch Teacher Details
$stmt = $pdo->prepare('
    SELECT p.*, u.full_name, u.email, u.phone 
    FROM staff_profiles p 
    JOIN users u ON u.id = p.user_id 
    WHERE p.id = ?
');
$stmt->execute([$id]);
$teacher = $stmt->fetch();

if (!$teacher) {
    flash('error', 'Teacher not found.');
    redirect('admin/teachers.php');
}

// Fetch Assigned Subjects
$subStmt = $pdo->prepare('
    SELECT s.name as subject_name, c.name as class_name 
    FROM subjects s 
    JOIN classes c ON c.id = s.class_id 
    WHERE s.staff_id = ?
');
$subStmt->execute([$id]);
$subjects = $subStmt->fetchAll();

portal_layout('Teacher Profile', 'admin', 'Manage Teachers', $u['full_name']);
?>

<div style="max-width: 900px; margin: 0 auto;">
    
    <a href="teachers.php" style="color: #0755bd; text-decoration: none; font-weight: 700; display: inline-block; margin-bottom: 20px;">
         Back to Teachers List
    </a>

    <div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
        
        <!-- Left Column: Teacher Info -->
        <div class="card" style="padding: 30px; text-align: center; height: fit-content;">
            <?php if($teacher['profile_pic']): ?>
                <img src="<?= url('public/uploads/staff/'.$teacher['profile_pic']) ?>" style="width: 120px; height: 120px; border-radius: 50%; object-fit: cover; border: 4px solid #eaf3ff; margin-bottom: 15px;">
            <?php else: ?>
                <div style="width: 120px; height: 120px; border-radius: 50%; background: #eaf3ff; color: #0755bd; display: flex; align-items: center; justify-content: center; font-size: 40px; font-weight: bold; margin: 0 auto 15px;">
                    <?= strtoupper(substr($teacher['full_name'], 0, 1)) ?>
                </div>
            <?php endif; ?>
            
            <h2 style="margin: 0 0 5px 0; color: #062c70;"><?= e($teacher['full_name']) ?></h2>
            <p style="color: #0755bd; font-weight: 700; margin: 0 0 20px 0;"><?= e($teacher['staff_no']) ?></p>
            
            <div style="text-align: left; border-top: 1px solid #eee; padding-top: 20px;">
                <p style="margin: 10px 0;"><i class="fas fa-envelope" style="color: #61718d; width: 20px;"></i> <?= e($teacher['email'] ?? 'N/A') ?></p>
                <p style="margin: 10px 0;"><i class="fas fa-phone" style="color: #61718d; width: 20px;"></i> <?= e($teacher['phone'] ?? 'N/A') ?></p>
                <p style="margin: 10px 0;"><i class="fas fa-map-marker-alt" style="color: #61718d; width: 20px;"></i> <?= e($teacher['address'] ?? 'N/A') ?></p>
                <p style="margin: 10px 0;"><i class="fas fa-key" style="color: #61718d; width: 20px;"></i> State: <?= e($teacher['state'] ?? 'N/A') ?></p>
            </div>
        </div>

        <!-- Right Column: Assigned Classes and Subjects -->
        <div class="card" style="padding: 30px;">
            <h3 style="margin-top: 0; color: #0755bd; border-bottom: 1px solid #eee; padding-bottom: 15px;">Assigned Subjects & Classes</h3>
            
            <?php if(empty($subjects)): ?>
                <p style="color: #61718d;">This teacher has not been assigned any subjects yet.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table>
                        <thead>
                            <tr>
                                <th>Subject</th>
                                <th>Class</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($subjects as $sub): ?>
                            <tr>
                                <td><strong><?= e($sub['subject_name']) ?></strong></td>
                                <td>
                                    <span style="background: #eaf3ff; color: #0755bd; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                                        <?= e($sub['class_name']) ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>

    </div>
</div>

<?php portal_end(); ?>