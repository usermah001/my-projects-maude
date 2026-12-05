<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Bulk Publish via Checkboxes
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['bulk_publish'])) {
    verify_csrf();
    $result_ids = $_POST['result_ids'] ?? [];
    
    if (!empty($result_ids)) {
        $inQuery = implode(',', array_fill(0, count($result_ids), '?'));
        $q = $pdo->prepare("UPDATE results SET status='published' WHERE id IN ($inQuery) AND status='submitted'");
        $q->execute($result_ids);
        flash('success', $q->rowCount() . ' result(s) published successfully.');
    } else {
        flash('error', 'Please select at least one result to publish.');
    }
    
    // Preserve filters
    $redirect_url = 'admin/results.php?';
    if (isset($_POST['redirect_class'])) $redirect_url .= 'class_id=' . (int)$_POST['redirect_class'] . '&';
    if (isset($_POST['redirect_term'])) $redirect_url .= 'term_id=' . (int)$_POST['redirect_term'];
    redirect($redirect_url);
}

// Filters
$filter_class = (int)($_GET['class_id'] ?? 0);
$filter_term = (int)($_GET['term_id'] ?? 0);

$sql = '
    SELECT r.id, stu.full_name, st.admission_no, sub.name subject_name, t.term_name, t.session_name, r.test_score, r.exam_score, r.teacher_comment, r.status, c.name as class_name
    FROM results r 
    JOIN students st ON st.id=r.student_id 
    JOIN users stu ON stu.id=st.user_id 
    JOIN subjects sub ON sub.id=r.subject_id 
    JOIN academic_terms t ON t.id=r.term_id 
    LEFT JOIN classes c ON c.id = st.class_id
    WHERE 1=1
';
$params = [];

if ($filter_class > 0) {
    $sql .= ' AND st.class_id = ?';
    $params[] = $filter_class;
}
if ($filter_term > 0) {
    $sql .= ' AND r.term_id = ?';
    $params[] = $filter_term;
}

$sql .= ' ORDER BY r.updated_at DESC';
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$rows = $stmt->fetchAll();

$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();
$terms = $pdo->query('SELECT * FROM academic_terms ORDER BY id DESC')->fetchAll();

portal_layout('Manage Results', 'admin', 'Manage Results', $u['full_name']);
?>

<div style="display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 20px; flex-wrap: wrap; gap: 15px;">
    <div>
        <h2 style="margin: 0; color: #062c70;">Manage Results</h2>
        <p style="margin: 5px 0 0 0; color: #61718d;">Filter by term and class, then select students to publish.</p>
    </div>

    <!-- Filters -->
    <form method="GET" style="display: flex; gap: 10px; align-items: center; background: #fff; padding: 15px; border-radius: 8px; border: 1px solid #d5e5fb;">
        <select name="term_id" style="padding: 10px; border: 1px solid #d5e5fb; border-radius: 6px; min-width: 150px;" onchange="this.form.submit()">
            <option value="">All Terms</option>
            <?php foreach($terms as $t): ?>
                <option value="<?= $t['id'] ?>" <?= $filter_term == $t['id'] ? 'selected' : '' ?>><?= e($t['session_name'].' '.$t['term_name']) ?></option>
            <?php endforeach; ?>
        </select>

        <select name="class_id" style="padding: 10px; border: 1px solid #d5e5fb; border-radius: 6px; min-width: 150px;" onchange="this.form.submit()">
            <option value="">All Classes</option>
            <?php foreach($classes as $c): ?>
                <option value="<?= $c['id'] ?>" <?= $filter_class == $c['id'] ? 'selected' : '' ?>><?= e($c['name']) ?></option>
            <?php endforeach; ?>
        </select>
        
        <?php if($filter_class > 0 || $filter_term > 0): ?>
            <a href="results.php" class="button outline" style="padding: 10px 15px; background: #eee; color: #333; text-decoration: none;">Clear</a>
        <?php endif; ?>
    </form>
</div>

<form method="POST">
    <?= csrf_field() ?>
    <input type="hidden" name="bulk_publish" value="1">
    <input type="hidden" name="redirect_class" value="<?= $filter_class ?>">
    <input type="hidden" name="redirect_term" value="<?= $filter_term ?>">

    <!-- Bulk Action Bar -->
    <div style="background: #eaf3ff; padding: 15px; border-radius: 8px; border: 1px solid #c5d8f0; margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
        <span style="font-weight: 700; color: #0755bd;">
            <i class="fas fa-info-circle"></i> Select results below to publish them.
        </span>
        <button type="submit" class="button" style="background: #087443; color: #fff;" onclick="return confirm('Publish all selected results?');">
            <i class="fas fa-check-double"></i> Publish Selected
        </button>
    </div>

    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th style="width: 40px; text-align: center;">
                        <input type="checkbox" id="selectAll" style="cursor: pointer; width: 16px; height: 16px;">
                    </th>
                    <th>Student</th>
                    <th>Term</th>
                    <th>Class</th>
                    <th>Subject</th>
                    <th>Score</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($rows as $r): ?>
                <tr>
                    <td style="text-align: center;">
                        <?php if($r['status'] === 'submitted'): ?>
                            <input type="checkbox" name="result_ids[]" value="<?= $r['id'] ?>" class="result-checkbox" style="cursor: pointer; width: 16px; height: 16px;">
                        <?php endif; ?>
                    </td>
                    <td>
                        <strong><?= e($r['full_name']) ?></strong><br>
                        <small style="color: #61718d;"><?= e($r['admission_no']) ?></small>
                    </td>
                    <td><small><?= e($r['session_name'] . ' - ' . $r['term_name']) ?></small></td>
                    <td><?= e($r['class_name'] ?? 'N/A') ?></td>
                    <td><?= e($r['subject_name']) ?></td>
                    <td><strong><?= $r['test_score'] + $r['exam_score'] ?></strong> / 100</td>
                    <td>
                        <span style="background: <?= $r['status'] === 'published' ? '#dcfce9' : '#fff3cd' ?>; color: <?= $r['status'] === 'published' ? '#087443' : '#856404' ?>; padding: 4px 10px; border-radius: 20px; font-size: 11px; font-weight: 700;">
                            <?= strtoupper($r['status']) ?>
                        </span>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($rows)): ?>
                <tr><td colspan="7" style="text-align: center; padding: 20px;">No results found for this filter.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</form>

<script>
document.getElementById('selectAll').addEventListener('change', function() {
    const checkboxes = document.querySelectorAll('.result-checkbox');
    checkboxes.forEach(cb => cb.checked = this.checked);
});
</script>

<?php portal_end(); ?>