<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Assigning Fees
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['assign_fee'])) {
    verify_csrf();
    $assign_mode = $_POST['assign_mode'] ?? 'class';
    $class_id = (int)($_POST['class_id'] ?? 0);
    $student_id = (int)($_POST['student_id'] ?? 0);
    $term = (int)($_POST['term_id'] ?? 0);
    $desc = trim($_POST['description'] ?? 'School Fees');
    $amount = (float)($_POST['amount'] ?? 0);
    
    if ($term && $amount > 0) {
        if ($assign_mode === 'class' && $class_id) {
            // Assign to Entire Class
            $stmt = $pdo->prepare("SELECT id FROM students WHERE class_id = ?");
            $stmt->execute([$class_id]);
            $students = $stmt->fetchAll();
            
            $count = 0;
            $q = $pdo->prepare('INSERT INTO fee_invoices(student_id, term_id, description, amount) VALUES(?,?,?,?)');
            
            foreach ($students as $s) {
                try {
                    $q->execute([$s['id'], $term, $desc, $amount]);
                    $count++;
                } catch (Exception $e) {
                    // Ignore duplicates
                }
            }
            flash('success', "Fee invoice assigned to $count students.");
            
        } elseif ($assign_mode === 'single' && $student_id) {
            // Assign to Single Student
            try {
                $q = $pdo->prepare('INSERT INTO fee_invoices(student_id, term_id, description, amount) VALUES(?,?,?,?)');
                $q->execute([$student_id, $term, $desc, $amount]);
                flash('success', "Fee invoice assigned to the student successfully.");
            } catch (Exception $e) {
                flash('error', "Error assigning fee. The student might already have this invoice.");
            }
        } else {
            flash('error', 'Please select a class or student.');
        }
    } else {
        flash('error', 'Please fill in the term and amount.');
    }
    redirect('admin/fees.php');
}

// Fetch Stats for Dashboard
$totalPaidCount = 0;
$totalPartialCount = 0;
$totalUnpaidCount = 0;
$totalRevenue = 0;

$statQuery = $pdo->query("SELECT amount, paid_amount FROM fee_invoices");
while ($row = $statQuery->fetch()) {
    $amt = (float)$row['amount'];
    $paid = (float)$row['paid_amount'];
    $bal = $amt - $paid;
    
    $totalRevenue += $paid;
    
    if ($bal <= 0 && $amt > 0) {
        $totalPaidCount++;
    } elseif ($paid > 0 && $bal > 0) {
        $totalPartialCount++;
    } else {
        $totalUnpaidCount++;
    }
}

// Filter Logic
$filter_status = $_GET['status'] ?? '';
$filter_class = (int)($_GET['class_id'] ?? 0);

$sql = '
    SELECT i.id, i.description, i.amount, i.paid_amount, st.admission_no, u.full_name, t.term_name, c.name as class_name, c.id as cid
    FROM fee_invoices i 
    JOIN students st ON st.id=i.student_id 
    JOIN users u ON u.id=st.user_id 
    JOIN academic_terms t ON t.id=i.term_id 
    LEFT JOIN classes c ON c.id = st.class_id
    WHERE 1=1
';
$params = [];

if ($filter_class > 0) {
    $sql .= ' AND st.class_id = ?';
    $params[] = $filter_class;
}

if ($filter_status === 'paid') {
    $sql .= ' AND (i.amount - i.paid_amount) <= 0';
} elseif ($filter_status === 'partial') {
    $sql .= ' AND i.paid_amount > 0 AND (i.amount - i.paid_amount) > 0';
} elseif ($filter_status === 'unpaid') {
    $sql .= ' AND i.paid_amount <= 0';
}

$sql .= ' ORDER BY i.id DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();
$terms = $pdo->query('SELECT * FROM academic_terms ORDER BY id DESC')->fetchAll();

portal_layout('Fee Management', 'admin', 'Fee Management', $u['full_name']);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<!-- DASHBOARD STATS -->
<div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 15px; margin-bottom: 25px;">
    <div class="card" style="padding: 20px; border-left: 4px solid #087443; margin: 0;">
        <p style="margin: 0; font-size: 12px; color: #61718d; font-weight: 700; text-transform: uppercase;">Fully Paid</p>
        <h2 style="margin: 5px 0 0 0; color: #087443;"><?= $totalPaidCount ?> <span style="font-size: 14px; font-weight: normal; color: #61718d;">Invoices</span></h2>
    </div>
    
    <div class="card" style="padding: 20px; border-left: 4px solid #b17b0b; margin: 0;">
        <p style="margin: 0; font-size: 12px; color: #61718d; font-weight: 700; text-transform: uppercase;">Partially Paid</p>
        <h2 style="margin: 5px 0 0 0; color: #b17b0b;"><?= $totalPartialCount ?> <span style="font-size: 14px; font-weight: normal; color: #61718d;">Invoices</span></h2>
    </div>
    
    <div class="card" style="padding: 20px; border-left: 4px solid #991b1b; margin: 0;">
        <p style="margin: 0; font-size: 12px; color: #61718d; font-weight: 700; text-transform: uppercase;">Unpaid</p>
        <h2 style="margin: 5px 0 0 0; color: #991b1b;"><?= $totalUnpaidCount ?> <span style="font-size: 14px; font-weight: normal; color: #61718d;">Invoices</span></h2>
    </div>

    <div class="card" style="padding: 20px; border-left: 4px solid #0755bd; margin: 0;">
        <p style="margin: 0; font-size: 12px; color: #61718d; font-weight: 700; text-transform: uppercase;">Total Revenue</p>
        <h2 style="margin: 5px 0 0 0; color: #0755bd;">₦<?= number_format($totalRevenue) ?></h2>
    </div>
</div>

<!-- ASSIGN FEE FORM -->
<div class="card" style="margin-bottom: 30px;">
    <h2>Assign Fee</h2>
    
    <!-- Toggle Mode -->
    <div style="margin-bottom: 20px; display: flex; gap: 20px;">
        <label style="font-weight: 700; cursor: pointer;">
            <input type="radio" name="assign_mode_ui" value="class" checked onclick="toggleAssignMode('class')"> Assign to Entire Class
        </label>
        <label style="font-weight: 700; cursor: pointer;">
            <input type="radio" name="assign_mode_ui" value="single" onclick="toggleAssignMode('single')"> Assign to Single Student
        </label>
    </div>

    <form method="post" class="form-grid" id="fee-assign-form">
        <?= csrf_field() ?>
        <input type="hidden" name="assign_fee" value="1">
        <input type="hidden" name="assign_mode" id="assign_mode_input" value="class">

        <!-- Class Dropdown (Shown for Class Mode) -->
        <div id="class-select-container">
            <label>Select Class
                <select name="class_id" id="class_id_select">
                    <option value="">Choose Class...</option>
                    <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
        </div>

        <!-- Student Dropdown (Hidden by default, shown for Single Mode) -->
        <div id="student-select-container" style="display: none;">
            <label>Select Student
                <select name="student_id" id="student_id_select" disabled>
                    <option value="">Select a Class first...</option>
                </select>
            </label>
        </div>
        
        <label>Academic Term
            <select name="term_id" required>
                <option value="">Choose Term...</option>
                <?php foreach($terms as $t): ?>
                    <option value="<?= $t['id'] ?>"><?= e($t['session_name'].' '.$t['term_name']) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        
        <label>Description <input name="description" value="School Fees" required></label>
        <label>Amount (NGN) <input type="number" min="1" step="0.01" name="amount" required></label>
        
        <button class="button span-all" style="margin-top: 15px;" id="assign-btn">Assign Fee to Class</button>
    </form>
</div>

<script>
function toggleAssignMode(mode) {
    document.getElementById('assign_mode_input').value = mode;
    if (mode === 'class') {
        document.getElementById('class-select-container').style.display = 'block';
        document.getElementById('student-select-container').style.display = 'none';
        document.getElementById('class_id_select').disabled = false;
        document.getElementById('student_id_select').disabled = true;
        document.getElementById('assign-btn').innerText = 'Assign Fee to Class';
    } else {
        document.getElementById('class-select-container').style.display = 'none';
        document.getElementById('student-select-container').style.display = 'block';
        document.getElementById('class_id_select').disabled = true;
        document.getElementById('student_id_select').disabled = false;
        document.getElementById('assign-btn').innerText = 'Assign Fee to Student';
        
        // Trigger a load if class is already selected
        if(document.getElementById('class_id_select').value) {
            loadStudents(document.getElementById('class_id_select').value);
        }
    }
}

// Load students via AJAX when class changes in Single Mode
document.getElementById('class_id_select').addEventListener('change', function() {
    if (document.getElementById('assign_mode_input').value === 'single') {
        loadStudents(this.value);
    }
});

async function loadStudents(classId) {
    const studentSelect = document.getElementById('student_id_select');
    if (!classId) {
        studentSelect.innerHTML = '<option value="">Select a Class first...</option>';
        return;
    }
    studentSelect.innerHTML = '<option value="">Loading...</option>';
    
    try {
        const res = await fetch('get_students.php?class_id=' + classId);
        const students = await res.json();
        
        studentSelect.innerHTML = '<option value="">Select Student...</option>';
        students.forEach(s => {
            studentSelect.innerHTML += `<option value="${s.id}">${s.full_name} (${s.admission_no})</option>`;
        });
    } catch (e) {
        studentSelect.innerHTML = '<option value="">Error loading students</option>';
    }
}
</script>

<!-- FILTER BAR -->
<div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 15px; flex-wrap: wrap; gap: 10px;">
    <h2 style="margin: 0; color: #0755bd;">Fee Records</h2>
    
    <form method="GET" style="display: flex; gap: 10px; align-items: center; background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #d5e5fb;">
        <select name="class_id" style="padding: 10px; border: 1px solid #d5e5fb; border-radius: 6px; min-width: 150px;" onchange="this.form.submit()">
            <option value="">All Classes</option>
            <?php foreach($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $filter_class == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="status" style="padding: 10px; border: 1px solid #d5e5fb; border-radius: 6px; min-width: 150px;" onchange="this.form.submit()">
            <option value="">All Statuses</option>
            <option value="paid" <?= $filter_status === 'paid' ? 'selected' : '' ?>>Fully Paid</option>
            <option value="partial" <?= $filter_status === 'partial' ? 'selected' : '' ?>>Partially Paid</option>
            <option value="unpaid" <?= $filter_status === 'unpaid' ? 'selected' : '' ?>>Unpaid</option>
        </select>

        <?php if($filter_class || $filter_status): ?>
            <a href="fees.php" class="button outline" style="padding: 10px 15px; background: #eee; color: #333; text-decoration: none;">Clear</a>
        <?php endif; ?>
    </form>
</div>

<!-- RECORDS TABLE -->
<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Student</th>
                <th>Class</th>
                <th>Term</th>
                <th>Fee</th>
                <th>Paid</th>
                <th>Outstanding</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($rows as $r): 
                $bal = (float)$r['amount'] - (float)$r['paid_amount'];
                $paid = (float)$r['paid_amount'];
                
                if ($bal <= 0) {
                    $statusLabel = 'Fully Paid';
                    $statusColor = '#087443';
                    $statusBg = '#dcfce9';
                } elseif ($paid > 0 && $bal > 0) {
                    $statusLabel = 'Partial';
                    $statusColor = '#b17b0b';
                    $statusBg = '#fff3cd';
                } else {
                    $statusLabel = 'Unpaid';
                    $statusColor = '#991b1b';
                    $statusBg = '#fee2e2';
                }
            ?>
            <tr>
                <td>
                    <strong><?= e($r['full_name']) ?></strong><br>
                    <small style="color: #61718d;"><?= e($r['admission_no']) ?></small>
                </td>
                <td><?= e($r['class_name'] ?? 'N/A') ?></td>
                <td><?= e($r['term_name']) ?></td>
                <td>₦<?= number_format((float)$r['amount'],2) ?></td>
                <td style="color: #087443; font-weight: 600;">₦<?= number_format($paid,2) ?></td>
                <td style="color: #991b1b; font-weight: 600;">₦<?= number_format($bal,2) ?></td>
                <td>
                    <span style="background: <?= $statusBg ?>; color: <?= $statusColor ?>; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700;">
                        <?= $statusLabel ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($rows)): ?>
                <tr><td colspan="7" style="text-align: center; padding: 20px;">No fee records found for this filter.</td></tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php portal_end(); ?>