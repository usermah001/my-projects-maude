<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Delete Subject
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $pdo->prepare("DELETE FROM subjects WHERE id = ?")->execute([$id]);
    flash('success', 'Subject deleted successfully.');
    redirect('admin/subjects.php');
}

// Handle Add / Edit Subject
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $edit_id = (int)($_POST['edit_id'] ?? 0);
    $name = trim($_POST['name'] ?? '');
    $class = (int)($_POST['class_id'] ?? 0);
    $staff = (int)($_POST['staff_id'] ?? 0);
    
    if ($name && $class) {
        if ($edit_id > 0) {
            // Update
            $q = $pdo->prepare('UPDATE subjects SET name=?, class_id=?, staff_id=? WHERE id=?');
            $q->execute([$name, $class, $staff ?: null, $edit_id]);
            flash('success', 'Subject updated successfully.');
        } else {
            // Insert
            $q = $pdo->prepare('INSERT INTO subjects(name, class_id, staff_id) VALUES(?,?,?)');
            $q->execute([$name, $class, $staff ?: null]);
            flash('success', 'Subject created and teacher assigned.');
        }
    } else {
        flash('error', 'Please fill in the subject name and class.');
    }
    redirect('admin/subjects.php');
}

// Fetch classes and staff
$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();
$staff = $pdo->query('SELECT p.id, u.full_name FROM staff_profiles p JOIN users u ON u.id=p.user_id ORDER BY u.full_name')->fetchAll();

// Fetch all subjects
$rows = $pdo->query('
    SELECT s.id, s.name, s.class_id, s.staff_id, c.name as class_name, u.full_name as teacher 
    FROM subjects s 
    JOIN classes c ON c.id = s.class_id 
    LEFT JOIN staff_profiles p ON p.id = s.staff_id 
    LEFT JOIN users u ON u.id = p.user_id 
    ORDER BY c.name ASC, s.name ASC
')->fetchAll();

portal_layout('Manage Subjects', 'admin', 'Manage Subjects', $u['full_name']);
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    
    <!-- Add Subject Form -->
    <form class="card form-grid" method="post" style="height: fit-content;">
        <?= csrf_field() ?>
        <h2 style="grid-column: 1/-1; margin-top: 0; color: #0755bd;">Add New Subject</h2>
        
        <label class="span-all">Subject Name <input name="name" required placeholder="e.g. Mathematics"></label>
        
        <label>Class
            <select name="class_id" required>
                <option value="">Select Class</option>
                <?php foreach($classes as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <label>Assigned Teacher
            <select name="staff_id">
                <option value="">Not assigned</option>
                <?php foreach($staff as $s): ?>
                    <option value="<?= $s['id'] ?>"><?= e($s['full_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <button class="button span-all" style="margin-top: 15px;">Add Subject</button>
    </form>

    <!-- Subject List -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Subject</th>
                    <th>Class</th>
                    <th>Teacher</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $r): ?>
                <tr>
                    <td><strong><?= e($r['name']) ?></strong></td>
                    <td><?= e($r['class_name']) ?></td>
                    <td><?= e($r['teacher'] ?? 'Unassigned') ?></td>
                    <td style="white-space: nowrap;">
                        <!-- EDIT BUTTON -->
                        <button onclick="openEditModal(<?= htmlspecialchars(json_encode($r)) ?>)" style="background: none; border: none; color: #0755bd; cursor: pointer; font-size: 14px; margin-right: 10px;">
                            <i class="fas fa-edit"></i> Edit
                        </button>
                        
                        <!-- DELETE BUTTON -->
                        <a href="?delete=<?= $r['id'] ?>" style="color: #991b1b; text-decoration: none; font-size: 14px;" onclick="return confirm('Are you sure you want to delete this subject? This will also delete any scores associated with it.');">
                            <i class="fas fa-trash"></i> Delete
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($rows)): ?>
                <tr><td colspan="4" style="text-align: center;">No subjects added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: #fff; padding: 30px; border-radius: 12px; width: 100%; max-width: 500px;">
        <h2 style="margin-top: 0; color: #0755bd;">Edit Subject</h2>
        <form method="post" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="edit_id" id="edit_id">
            
            <label class="span-all">Subject Name <input name="name" id="edit_name" required></label>
            
            <label>Class
                <select name="class_id" id="edit_class_id" required>
                    <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            
            <label>Assigned Teacher
                <select name="staff_id" id="edit_staff_id">
                    <option value="">Not assigned</option>
                    <?php foreach($staff as $s): ?>
                        <option value="<?= $s['id'] ?>"><?= e($s['full_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            
            <div class="span-all" style="display: flex; gap: 10px; margin-top: 15px;">
                <button type="submit" class="button" style="flex: 1;">Save Changes</button>
                <button type="button" class="button outline" onclick="document.getElementById('editModal').style.display='none'" style="flex: 1; background: #eee; color: #333;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
function openEditModal(subject) {
    document.getElementById('edit_id').value = subject.id;
    document.getElementById('edit_name').value = subject.name;
    document.getElementById('edit_class_id').value = subject.class_id;
    document.getElementById('edit_staff_id').value = subject.staff_id || '';
    
    document.getElementById('editModal').style.display = 'flex';
}
</script>

<?php portal_end(); ?>