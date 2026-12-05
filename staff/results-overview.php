<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('staff');

// Get Active Term
$term = active_term($pdo);
if (!$term) {
    flash('error', 'No active academic term.');
    redirect('staff/index.php');
}

// Get Teacher's assigned subjects for the filter
$subStmt = $pdo->prepare('
    SELECT s.id, s.name as subject_name, c.name as class_name 
    FROM subjects s 
    JOIN classes c ON c.id = s.class_id 
    WHERE s.staff_id = (SELECT id FROM staff_profiles WHERE user_id = ?)
    ORDER BY c.name ASC, s.name ASC
');
$subStmt->execute([$u['id']]);
$subjects = $subStmt->fetchAll();

// Handle Filter
$filter_subject = (int)($_GET['subject_id'] ?? 0);

// Fetch Results
$sql = '
    SELECT r.id, stu.full_name, st.admission_no, sub.name as subject_name, c.name as class_name,
           r.test_score, r.exam_score, r.status
    FROM results r 
    JOIN students st ON st.id = r.student_id 
    JOIN users stu ON stu.id = st.user_id 
    JOIN subjects sub ON sub.id = r.subject_id 
    JOIN classes c ON c.id = st.class_id
    JOIN staff_profiles p ON p.id = sub.staff_id 
    WHERE p.user_id = ? AND r.term_id = ?
';
$params = [$u['id'], $term['id']];

if ($filter_subject > 0) {
    $sql .= ' AND r.subject_id = ?';
    $params[] = $filter_subject;
}

$sql .= ' ORDER BY c.name ASC, stu.full_name ASC';

$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

portal_layout('Results Overview', 'staff', 'Results Overview', $u['full_name']);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
    <div>
        <h2 style="margin: 0; color: #062c70;">Master Results Sheet</h2>
        <p style="margin: 5px 0 0 0; color: #61718d;">
            Active Term: <strong><?= e($term['session_name']) ?> - <?= e($term['term_name']) ?></strong>
        </p>
    </div>

    <!-- Filter Form -->
    <form method="GET" style="display: flex; gap: 10px; background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #d5e5fb;">
        <select name="subject_id" style="padding: 10px; border: 1px solid #d5e5fb; border-radius: 6px; min-width: 200px;" onchange="this.form.submit()">
            <option value="">All My Subjects</option>
            <?php foreach($subjects as $s): ?>
                <option value="<?= $s['id'] ?>" <?= $filter_subject == $s['id'] ? 'selected' : '' ?>>
                    <?= e($s['subject_name']) ?> (<?= e($s['class_name']) ?>)
                </option>
            <?php endforeach; ?>
        </select>
        <?php if($filter_subject > 0): ?>
            <a href="results-overview.php" class="button outline" style="padding: 10px 15px; background: #eee; color: #333; text-decoration: none;">Clear</a>
        <?php endif; ?>
    </form>
</div>

<div class="table-wrap">
    <table>
        <thead>
            <tr>
                <th>Student Name</th>
                <th>Class</th>
                <th>Subject</th>
                <th>Test (30)</th>
                <th>Exam (70)</th>
                <th>Total</th>
                <th>Grade</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach($rows as $r): 
                $total = (float)$r['test_score'] + (float)$r['exam_score'];
                $grade = 'F';
                $color = '#991b1b';
                if ($total >= 70) { $grade = 'A'; $color = '#087443'; }
                elseif ($total >= 60) { $grade = 'B'; $color = '#0755bd'; }
                elseif ($total >= 50) { $grade = 'C'; $color = '#b17b0b'; }
                elseif ($total >= 40) { $grade = 'D'; $color = '#c06200'; }
            ?>
            <tr>
                <td>
                    <strong><?= e($r['full_name']) ?></strong><br>
                    <small style="color: #61718d;"><?= e($r['admission_no']) ?></small>
                </td>
                <td><?= e($r['class_name']) ?></td>
                <td><?= e($r['subject_name']) ?></td>
                <td><?= e($r['test_score']) ?></td>
                <td><?= e($r['exam_score']) ?></td>
                <td><strong><?= $total ?></strong></td>
                <td>
                    <span style="background: <?= $color ?>; color: #fff; padding: 4px 10px; border-radius: 5px; font-weight: 700; font-size: 13px;">
                        <?= $grade ?>
                    </span>
                </td>
                <td>
                    <span style="background: <?= $r['status'] === 'published' ? '#dcfce9' : '#fff3cd' ?>; color: <?= $r['status'] === 'published' ? '#087443' : '#856404' ?>; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700;">
                        <?= strtoupper($r['status']) ?>
                    </span>
                </td>
            </tr>
            <?php endforeach; ?>
            <?php if(empty($rows)): ?>
                <tr>
                    <td colspan="8" style="text-align: center; padding: 30px; color: #61718d;">
                        <i class="fas fa-folder-open" style="font-size: 30px; margin-bottom: 10px; color: #d5e5fb;"></i><br>
                        No results found for this selection.
                    </td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>
</div>

<?php portal_end(); ?>