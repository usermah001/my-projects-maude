<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Add Teacher
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    
    $full_name = trim($_POST['full_name'] ?? '');
    $state = trim($_POST['state'] ?? ''); // Used as password
    $email = trim($_POST['email'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    
    // Handle Image Upload
    $profile_pic = null;
    if (isset($_FILES['profile_pic']) && $_FILES['profile_pic']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/../public/uploads/staff/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);
        
        $ext = pathinfo($_FILES['profile_pic']['name'], PATHINFO_EXTENSION);
        $profile_pic = "staff_" . time() . "." . $ext;
        move_uploaded_file($_FILES['profile_pic']['tmp_name'], $uploadDir . $profile_pic);
    }

    if ($full_name && $state && $phone) {
        try {
            $pdo->beginTransaction();

            // Generate Unique 4-Digit Staff ID
            do {
                $randomNum = rand(1000, 9999);
                $staff_no = "MIS/STAFF/" . $randomNum;
                
                // Check if it exists
                $check = $pdo->prepare("SELECT id FROM staff_profiles WHERE staff_no = ?");
                $check->execute([$staff_no]);
            } while ($check->rowCount() > 0);

            // Hash the state (password)
            $password_hash = password_hash($state, PASSWORD_DEFAULT);

            // 1. Create User
            $qUser = $pdo->prepare('INSERT INTO users (role, username, password_hash, full_name, email, phone) VALUES ("staff", ?, ?, ?, ?, ?)');
            $qUser->execute([$staff_no, $password_hash, $full_name, $email, $phone]);
            $user_id = $pdo->lastInsertId();

            // 2. Create Staff Profile
            $qStaff = $pdo->prepare('INSERT INTO staff_profiles (user_id, staff_no, state, address, phone, profile_pic) VALUES (?, ?, ?, ?, ?, ?)');
            $qStaff->execute([$user_id, $staff_no, $state, $address, $phone, $profile_pic]);

            $pdo->commit();
            flash('success', 'Staff account created successfully. <br><strong>Staff ID:</strong> ' . $staff_no . ' <br><strong>Password:</strong> ' . $state);
        } catch (Exception $e) {
            $pdo->rollBack();
            flash('error', 'Error creating staff: ' . $e->getMessage());
        }
    } else {
        flash('error', 'Please fill in all required fields.');
    }
    redirect('admin/teachers.php');
}

// Handle Filtering
$filter_class = (int)($_GET['class_id'] ?? 0);
$filter_subject = (int)($_GET['subject_id'] ?? 0);
$search = trim($_GET['search'] ?? ''); // NEW: Search Variable

$sql = '
    SELECT p.*, u.full_name, u.email, u.phone 
    FROM staff_profiles p 
    JOIN users u ON u.id = p.user_id 
';
$where = [];
$params = [];

// Join subjects if filtering by class or subject
if ($filter_class > 0 || $filter_subject > 0) {
    $sql .= ' JOIN subjects s ON s.staff_id = p.id ';
    if ($filter_class > 0) {
        $where[] = 's.class_id = ?';
        $params[] = $filter_class;
    }
    if ($filter_subject > 0) {
        $where[] = 's.id = ?';
        $params[] = $filter_subject;
    }
}

// NEW: Search by Staff ID or Full Name
if ($search !== '') {
    $where[] = '(p.staff_no LIKE ? OR u.full_name LIKE ?)';
    $params[] = "%$search%";
    $params[] = "%$search%";
}

if (count($where) > 0) {
    $sql .= ' WHERE ' . implode(' AND ', $where);
}
$sql .= ' GROUP BY p.id ORDER BY p.id DESC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();
$subjects = $pdo->query('SELECT * FROM subjects ORDER BY name ASC')->fetchAll();

portal_layout('Manage Teachers', 'admin', 'Manage Teachers', $u['full_name']);
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    
    <!-- Add Teacher Form -->
    <form class="card form-grid" method="post" enctype="multipart/form-data" style="height: fit-content;">
        <?= csrf_field() ?>
        <h2 style="grid-column: 1/-1; margin-top: 0; color: #0755bd;">Add New Teacher / Staff</h2>
        
        <div class="span-all" style="background: #eaf3ff; padding: 10px; border-radius: 6px; font-size: 13px; color: #0755bd; margin-bottom: 15px;">
            <i class="fas fa-info-circle"></i> The Staff ID (e.g., MIS/STAFF/1234) will be generated automatically upon saving.
        </div>

        <label class="span-all">Full Name <input name="full_name" required placeholder="e.g. Mrs. Grace Johnson"></label>
        <label class="span-all">State (Used as Password) <input name="state" required placeholder="e.g. Enugu"></label>
        <label>Email <input type="email" name="email" placeholder="teacher@example.com"></label>
        <label>Phone Number <input name="phone" required placeholder="+234..."></label>
        <label class="span-all">Contact Address <input name="address" required placeholder="e.g. 12 School Road, Lagos"></label>
        
        <label class="span-all">Profile Picture (Optional) <input type="file" name="profile_pic" accept="image/*"></label>
        
        <button class="button span-all" style="margin-top: 15px;">Add Teacher</button>
    </form>

    <!-- Teacher List & Filters -->
    <div>
        <!-- Filter Bar -->
        <form method="GET" style="margin-bottom: 15px; display: flex; gap: 10px; flex-wrap: wrap;">
            
            <!-- NEW: Search by Staff ID or Name -->
            <input type="text" name="search" value="<?= e($search) ?>" placeholder="Search by Staff ID or Name..." style="flex: 2; padding: 12px; border: 1px solid #d5e5fb; border-radius: 8px; min-width: 200px;">

            <select name="class_id" style="flex: 1; padding: 12px; border: 1px solid #d5e5fb; border-radius: 8px; min-width: 150px;">
                <option value="">All Classes</option>
                <?php foreach($classes as $c): ?>
                    <option value="<?= $c['id'] ?>" <?= $filter_class == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
                <?php endforeach; ?>
            </select>
            
            <select name="subject_id" style="flex: 1; padding: 12px; border: 1px solid #d5e5fb; border-radius: 8px; min-width: 150px;">
                <option value="">All Subjects</option>
                <?php foreach($subjects as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= $filter_subject == $s['id'] ? 'selected' : '' ?>><?= e($s['name']) ?></option>
                <?php endforeach; ?>
            </select>

            <button type="submit" class="button" style="padding: 12px 20px;"><i class="fas fa-filter"></i> Filter</button>
            <?php if($filter_class || $filter_subject || $search): ?>
                <a href="teachers.php" class="button outline" style="padding: 12px 20px; background: #eee; color: #333;">Clear</a>
            <?php endif; ?>
        </form>

        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Photo</th>
                        <th>Name / Staff ID</th>
                        <th>Contact</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($rows as $r): ?>
                    <tr>
                        <td>
                            <?php if($r['profile_pic']): ?>
                                <img src="<?= url('public/uploads/staff/'.$r['profile_pic']) ?>" style="width: 40px; height: 40px; border-radius: 50%; object-fit: cover;">
                            <?php else: ?>
                                <div style="width: 40px; height: 40px; border-radius: 50%; background: #eaf3ff; color: #0755bd; display: flex; align-items: center; justify-content: center; font-weight: bold;">
                                    <?= strtoupper(substr($r['full_name'], 0, 1)) ?>
                                </div>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="teacher-profile.php?id=<?= $r['id'] ?>" style="color: #0755bd; font-weight: 700; text-decoration: none; display: block; margin-bottom: 3px;">
                                <?= e($r['full_name']) ?>
                            </a>
                            <small style="color: #61718d;"><?= e($r['staff_no']) ?></small>
                        </td>
                        <td>
                            <?= e($r['phone']) ?><br>
                            <small style="color: #61718d;"><?= e($r['email'] ?? 'No email') ?></small>
                        </td>
                        <td>
                            <a href="teacher-profile.php?id=<?= $r['id'] ?>" class="button small" style="text-decoration: none; padding: 6px 10px;">View Profile</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php if(empty($rows)): ?>
                    <tr><td colspan="4" style="text-align: center;">No teachers found.</td></tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php portal_end(); ?>