<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Bulk Promote/Demote
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_action'])) {
    verify_csrf();
    $student_ids = $_POST['student_ids'] ?? [];
    $target_class_id = (int)($_POST['target_class_id'] ?? 0);
    
    if (!empty($student_ids) && $target_class_id > 0) {
        $inQuery = implode(',', array_fill(0, count($student_ids), '?'));
        $q = $pdo->prepare("UPDATE students SET class_id = ? WHERE id IN ($inQuery)");
        $params = array_merge([$target_class_id], $student_ids);
        $q->execute($params);
        flash('success', count($student_ids) . ' student(s) successfully moved to the new class.');
    } else {
        flash('error', 'Please select students and a target class.');
    }
    redirect('admin/students.php');
}

// Handle Delete Student
if (isset($_GET['delete'])) {
    $id = (int)$_GET['delete'];
    $stmt = $pdo->prepare("SELECT user_id, profile_pic FROM students WHERE id = ?");
    $stmt->execute([$id]);
    $student = $stmt->fetch();
    
    if ($student) {
        if ($student['profile_pic'] && file_exists(__DIR__ . '/../public/uploads/students/' . $student['profile_pic'])) {
            unlink(__DIR__ . '/../public/uploads/students/' . $student['profile_pic']);
        }
        $pdo->prepare("DELETE FROM users WHERE id = ?")->execute([$student['user_id']]);
        flash('success', 'Student deleted successfully.');
    }
    redirect('admin/students.php');
}

// Handle Add/Edit Student
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !isset($_POST['bulk_action'])) {
    verify_csrf();
    
    $edit_id = (int)($_POST['edit_id'] ?? 0);
    $full_name = trim($_POST['full_name'] ?? '');
    $admission_no = trim($_POST['admission_no'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $state = trim($_POST['state'] ?? '');
    $class_id = (int)($_POST['class_id'] ?? 0);
    $guardian_name = trim($_POST['guardian_name'] ?? '');
    $guardian_phone = trim($_POST['guardian_phone'] ?? '');
    $dob = $_POST['dob'] ?? null;
    $admission_year = trim($_POST['admission_year'] ?? '');
    
    $profile_pic = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../public/uploads/students/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $profile_pic = "student_" . time() . "." . $ext;
        move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $profile_pic);
    }

    if ($full_name && $admission_no && $class_id && $state) {
        try {
            $pdo->beginTransaction();

            if ($edit_id > 0) {
                $stmt = $pdo->prepare("SELECT user_id, profile_pic FROM students WHERE id = ?");
                $stmt->execute([$edit_id]);
                $current = $stmt->fetch();
                $user_id = $current['user_id'];

                if ($profile_pic && $current['profile_pic'] && file_exists(__DIR__ . '/../public/uploads/students/' . $current['profile_pic'])) {
                    unlink(__DIR__ . '/../public/uploads/students/' . $current['profile_pic']);
                }
                if (!$profile_pic) $profile_pic = $current['profile_pic'];

                $qUser = $pdo->prepare('UPDATE users SET username=?, password_hash=?, full_name=?, email=?, profile_pic=? WHERE id=?');
                $qUser->execute([$admission_no, password_hash($state, PASSWORD_DEFAULT), $full_name, $email, $profile_pic, $user_id]);

                $qStudent = $pdo->prepare('UPDATE students SET admission_no=?, state=?, class_id=?, guardian_name=?, guardian_phone=?, dob=?, admission_year=?, profile_pic=? WHERE id=?');
                $qStudent->execute([$admission_no, $state, $class_id, $guardian_name, $guardian_phone, $dob, $admission_year, $profile_pic, $edit_id]);

                flash('success', 'Student updated successfully.');
            } else {
                $password_hash = password_hash($state, PASSWORD_DEFAULT);
                $qUser = $pdo->prepare('INSERT INTO users (role, username, password_hash, full_name, email, profile_pic) VALUES ("student", ?, ?, ?, ?, ?)');
                $qUser->execute([$admission_no, $password_hash, $full_name, $email, $profile_pic]);
                $user_id = $pdo->lastInsertId();

                $qStudent = $pdo->prepare('INSERT INTO students (user_id, admission_no, state, class_id, guardian_name, guardian_phone, dob, admission_year, profile_pic) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)');
                $qStudent->execute([$user_id, $admission_no, $state, $class_id, $guardian_name, $guardian_phone, $dob, $admission_year, $profile_pic]);

                flash('success', 'Student added successfully.');
            }
            $pdo->commit();
        } catch (Exception $e) {
            $pdo->rollBack();
            flash('error', 'Error saving student: ' . $e->getMessage());
        }
    } else {
        flash('error', 'Please fill in all required fields.');
    }
    redirect('admin/students.php');
}

// Handle Search & Filtering
$search = trim($_GET['search'] ?? '');
$filter_class = (int)($_GET['class_id'] ?? 0);
$filter_year = trim($_GET['admission_year'] ?? ''); // NEW: Year Filter

$sql = '
    SELECT s.*, u.full_name, u.email, c.name as class_name 
    FROM students s 
    JOIN users u ON u.id = s.user_id 
    LEFT JOIN classes c ON c.id = s.class_id 
';
$where = [];
$params = [];

if ($search !== '') {
    $where[] = '(s.admission_no LIKE ? OR u.full_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}
if ($filter_class > 0) {
    $where[] = 's.class_id = ?';
    $params[] = $filter_class;
}
if ($filter_year !== '') {
    $where[] = 's.admission_year = ?'; // NEW: Apply Year filter
    $params[] = $filter_year;
}

if (count($where) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}

$sql .= ' ORDER BY s.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();

// Fetch unique admission years for the dropdown
$yearsStmt = $pdo->query('SELECT DISTINCT admission_year FROM students WHERE admission_year IS NOT NULL AND admission_year != "" ORDER BY admission_year DESC');
$admissionYears = $yearsStmt->fetchAll(PDO::FETCH_COLUMN);

portal_layout('Manage Students', 'admin', 'Manage Students', $u['full_name']);
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    
    <!-- Add Student Form -->
    <form class="card form-grid" method="post" enctype="multipart/form-data" style="height: fit-content;">
        <?= csrf_field() ?>
        <h2 style="grid-column: 1/-1; margin-top: 0; color: #0755bd;">Add New Student</h2>
        
        <label class="span-all">Full Name <input name="full_name" required></label>
        <label>Admission Number <input name="admission_no" required></label>
        <label>Email <input type="email" name="email" required></label>
        <label class="span-all">State (Used as Password) <input name="state" required></label>
        <label class="span-all">Profile Picture <input type="file" name="profile_pic" accept="image/*"></label>
        
        <label>Class
            <select name="class_id" required>
                <option value="">Select Class</option>
                <?php foreach($classes as $c): ?>
                    <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <label>Year of Admission <input name="admission_year" required maxlength="4" placeholder="e.g. 2026"></label>
        <label>Date of Birth <input type="date" name="dob" required></label>
        <label>Guardian Name <input name="guardian_name" required></label>
        <label class="span-all">Guardian Phone <input name="guardian_phone" required></label>
        
        <button class="button span-all" style="margin-top: 15px;">Add Student</button>
    </form>

    <!-- Student List -->
    <div>
        <!-- Search & Filter Form -->
        <form method="GET" style="margin-bottom: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search Name or Adm No..." style="flex: 2; padding: 12px; border: 1px solid #d5e5fb; border-radius: 8px; min-width: 150px;">
            
            <select name="class_id" style="flex: 1; padding: 12px; border: 1px solid #d5e5fb; border-radius: 8px; min-width: 120px;">
                <option value="">All Classes</option>
                <?php foreach($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filter_class == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <!-- NEW: Year of Admission Dropdown -->
            <select name="admission_year" style="flex: 1; padding: 12px; border: 1px solid #d5e5fb; border-radius: 8px; min-width: 120px;">
                <option value="">All Years</option>
                <?php foreach($admissionYears as $yr): ?>
                    <option value="<?= e($yr) ?>" <?= $filter_year == $yr ? 'selected' : '' ?>><?= e($yr) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="button" style="padding: 12px 20px;"><i class="fas fa-search"></i> Filter</button>
            <?php if($search || $filter_class || $filter_year): ?>
                <a href="students.php" class="button outline" style="padding: 12px 20px; background: #eee; color: #333;">Clear</a>
            <?php endif; ?>
        </form>

        <!-- Bulk Action Form -->
        <form method="POST" id="bulkForm">
            <?= csrf_field() ?>
            <input type="hidden" name="bulk_action" value="1">
            
            <!-- Bulk Toolbar (Hidden by default) -->
            <div id="bulkToolbar" style="display: none; background: #eaf3ff; padding: 15px; border-radius: 8px; border: 1px solid #c5d8f0; margin-bottom: 15px; align-items: center; justify-content: space-between;">
                <span style="font-weight: 700; color: #0755bd;" id="selectedCount">0 Students Selected</span>
                <div style="display: flex; gap: 10px; align-items: center;">
                    <span style="font-size: 13px; color: #10264d;">Move to:</span>
                    <select name="target_class_id" required style="padding: 8px; border-radius: 5px; border: 1px solid #d5e5fb;">
                        <option value="">Select Class</option>
                        <?php foreach($classes as $c): ?>
                            <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button type="submit" class="button" style="padding: 8px 15px; font-size: 13px;" onclick="return confirm('Move selected students to this class?');">Apply Change</button>
                </div>
            </div>

            <div class="table-wrap">
                <table>
                    <thead>
                        <tr>
                            <th style="width: 40px; text-align: center;">
                                <input type="checkbox" id="selectAll" style="cursor: pointer;">
                            </th>
                            <th>Photo</th>
                            <th>Name / Adm No</th>
                            <th>Class</th>
                            <th>Year</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($rows as $r): ?>
                        <tr>
                            <td style="text-align: center;">
                                <input type="checkbox" name="student_ids[]" value="<?= $r['id'] ?>" class="student-checkbox" style="cursor: pointer;">
                            </td>
                            <td>
                                <?php if($r['profile_pic']): ?>
                                    <img src="<?= url('public/uploads/students/'.$r['profile_pic']) ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                                <?php else: ?>
                                    <div style="width: 40px; height: 40px; border-radius: 50%; background: #eaf3ff; color: #0755bd; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                        <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                                    </div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="student-profile.php?id=<?= $r['id'] ?>" style="color: #0755bd; font-weight: 700; text-decoration: none; display: block; margin-bottom: 3px;">
                                    <?= e($r['full_name']) ?>
                                </a>
                                <small style="color: #61718d;"><?= e($r['admission_no']) ?></small>
                            </td>
                            <td><?= e($r['class_name'] ?? 'N/A') ?></td>
                            <td><?= e($r['admission_year'] ?? 'N/A') ?></td>
                            <td style="white-space: nowrap;">
                                <button type="button" onclick="openEditModal(<?= htmlspecialchars(json_encode($r)) ?>)" style="background: none; border: none; color: #0755bd; cursor: pointer; font-size: 14px; margin-right: 10px;">
                                    <i class="fas fa-edit"></i> Edit
                                </button>
                                <a href="?delete=<?= $r['id'] ?>" style="color: #991b1b; text-decoration: none; font-size: 14px;" onclick="return confirm('Delete this student?');">
                                    <i class="fas fa-trash"></i> Delete
                                </a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if(empty($rows)): ?>
                            <tr><td colspan="6" style="text-align: center;">No students found.</td></tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </form>
    </div>
</div>

<!-- EDIT MODAL -->
<div id="editModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 9999; justify-content: center; align-items: center;">
    <div style="background: #fff; padding: 30px; border-radius: 12px; width: 100%; max-width: 600px; max-height: 90vh; overflow-y: auto;">
        <h2 style="margin-top: 0; color: #0755bd;">Edit Student</h2>
        <form method="post" enctype="multipart/form-data" class="form-grid">
            <?= csrf_field() ?>
            <input type="hidden" name="edit_id" id="edit_id">
            
            <label class="span-all">Full Name <input name="full_name" id="edit_full_name" required></label>
            <label>Admission Number <input name="admission_no" id="edit_admission_no" required></label>
            <label>Email <input type="email" name="email" id="edit_email" required></label>
            <label class="span-all">State (Used as Password) <input name="state" id="edit_state" required></label>
            <label class="span-all">Change Profile Picture (Leave blank to keep current) <input type="file" name="profile_pic" accept="image/*"></label>
            
            <label>Class
                <select name="class_id" id="edit_class_id" required>
                    <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            
            <label>Year of Admission <input name="admission_year" id="edit_admission_year" required maxlength="4"></label>
            <label>Date of Birth <input type="date" name="dob" id="edit_dob" required></label>
            <label>Guardian Name <input name="guardian_name" id="edit_guardian_name" required></label>
            <label class="span-all">Guardian Phone <input name="guardian_phone" id="edit_guardian_phone" required></label>
            
            <div class="span-all" style="display: flex; gap: 10px; margin-top: 15px;">
                <button type="submit" class="button" style="flex: 1;">Save Changes</button>
                <button type="button" class="button outline" onclick="document.getElementById('editModal').style.display='none'" style="flex: 1; background: #eee; color: #333;">Cancel</button>
            </div>
        </form>
    </div>
</div>

<script>
// Handle Select All Checkbox
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.student-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
    updateBulkToolbar();
});

// Handle Individual Checkboxes
document.querySelectorAll('.student-checkbox').forEach(cb => {
    cb.addEventListener('change', updateBulkToolbar);
});

// Update the Bulk Toolbar Visibility
function updateBulkToolbar() {
    const selected = document.querySelectorAll('.student-checkbox:checked').length;
    const toolbar = document.getElementById('bulkToolbar');
    const countText = document.getElementById('selectedCount');
    
    if (selected > 0) {
        toolbar.style.display = 'flex';
        countText.textContent = selected + ' Student(s) Selected';
    } else {
        toolbar.style.display = 'none';
    }
}

// Handle Edit Modal
function openEditModal(student) {
    document.getElementById('edit_id').value = student.id;
    document.getElementById('edit_full_name').value = student.full_name;
    document.getElementById('edit_admission_no').value = student.admission_no;
    document.getElementById('edit_email').value = student.email;
    document.getElementById('edit_state').value = student.state;
    document.getElementById('edit_class_id').value = student.class_id;
    document.getElementById('edit_admission_year').value = student.admission_year;
    document.getElementById('edit_dob').value = student.dob;
    document.getElementById('edit_guardian_name').value = student.guardian_name;
    document.getElementById('edit_guardian_phone').value = student.guardian_phone;
    
    document.getElementById('editModal').style.display = 'flex';
}
</script>

<?php portal_end(); ?>