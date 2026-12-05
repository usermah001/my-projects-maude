<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('staff');

// Fetch teacher's subjects, classes, and count of students in each class
$q = $pdo->prepare('
    SELECT s.name, c.name as class_name, c.id as class_id,
    (SELECT COUNT(*) FROM students st WHERE st.class_id = c.id) as student_count
    FROM subjects s 
    JOIN classes c ON c.id = s.class_id 
    JOIN staff_profiles p ON p.id = s.staff_id 
    WHERE p.user_id = ? 
    ORDER BY c.name ASC, s.name ASC
');
$q->execute([$u['id']]);
$rows = $q->fetchAll();

portal_layout('My Subjects', 'staff', 'My Subjects', $u['full_name']);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Subject</th>
                <th>Class</th>
                <th>Total Students</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($rows as $r): ?>
            <tr>
                <td>
                    <strong><?= e($r['name']) ?></strong>
                </td>
                <td>
                    <span style="background: #eaf3ff; color: #0755bd; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;">
                        <?= e($r['class_name']) ?>
                    </span>
                </td>
                <td>
                    <div style="display: flex; align-items: center; gap: 8px; color: #10264d; font-weight: 600;">
                        <i class="fas fa-users" style="color: #61718d;"></i> 
                        <?= e($r['student_count']) ?> Students
                    </div>
                </td>
            </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</div>

<?php if(!$rows): ?>
    <div class="card" style="padding: 30px; text-align: center;">
        <p style="color: #61718d; margin: 0;">No subjects have been assigned to your staff account.</p>
    </div>
<?php endif; ?>

<?php portal_end(); ?>