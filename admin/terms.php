<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Add Term
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $session_name = trim($_POST['session_name'] ?? '');
    $term_name = trim($_POST['term_name'] ?? '');
    
    if ($session_name && $term_name) {
        try {
            $q = $pdo->prepare('INSERT INTO academic_terms (session_name, term_name, is_active) VALUES (?, ?, 0)');
            $q->execute([$session_name, $term_name]);
            flash('success', 'Term added successfully.');
        } catch (Exception $e) {
            flash('error', 'Term already exists or error occurred.');
        }
    }
    redirect('admin/terms.php');
}

// Handle Set Active
if (isset($_GET['activate'])) {
    $id = (int)$_GET['activate'];
    // Deactivate all
    $pdo->query('UPDATE academic_terms SET is_active = 0');
    // Activate selected
    $pdo->prepare('UPDATE academic_terms SET is_active = 1 WHERE id = ?')->execute([$id]);
    flash('success', 'Academic term updated and set as active.');
    redirect('admin/terms.php');
}

// Fetch all terms
$terms = $pdo->query('SELECT * FROM academic_terms ORDER BY id DESC')->fetchAll();
$activeTerm = active_term($pdo);

portal_layout('Academic Terms', 'admin', 'Manage Terms', $u['full_name']);
?>

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    
    <!-- Add Term Form -->
    <form class="card form-grid" method="post" style="height: fit-content;">
        <?= csrf_field() ?>
        <h2 style="grid-column: 1/-1; margin-top: 0; color: #0755bd;">Add Academic Term</h2>
        
        <label class="span-all">Session Name
            <input name="session_name" required placeholder="e.g. 2026/2027">
        </label>
        
        <label class="span-all">Term Name
            <select name="term_name" required>
                <option value="First Term">First Term</option>
                <option value="Second Term">Second Term</option>
                <option value="Third Term">Third Term</option>
            </select>
        </label>
        
        <button class="button span-all" style="margin-top: 15px;">Add Term</button>
    </form>

    <!-- Term List -->
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Session</th>
                    <th>Term</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($terms as $t): ?>
                <tr>
                    <td><strong><?= e($t['session_name']) ?></strong></td>
                    <td><?= e($t['term_name']) ?></td>
                    <td>
                        <?php if($t['is_active']): ?>
                            <span style="background: #dcfce9; color: #087443; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;">Active</span>
                        <?php else: ?>
                            <span style="background: #eee; color: #666; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;">Inactive</span>
                        <?php endif; ?>
                    </td>
                    <td>
                        <?php if(!$t['is_active']): ?>
                            <a href="?activate=<?= $t['id'] ?>" class="button small" style="background: #0755bd; color: #fff; padding: 6px 12px; text-decoration: none; border-radius: 5px;" onclick="return confirm('Set this as the active term? This will affect where teachers enter scores.');">Set Active</a>
                        <?php else: ?>
                            <span style="color: #087443; font-weight: 700; font-size: 13px;"><i class="fas fa-check-circle"></i> Currently Active</span>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
                <?php if(empty($terms)): ?>
                    <tr><td colspan="4" style="text-align: center;">No terms added yet.</td></tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php portal_end(); ?>