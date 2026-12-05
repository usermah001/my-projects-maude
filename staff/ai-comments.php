<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('staff');
$term = active_term($pdo);

if (!$term) {
    flash('error', 'No active academic term.');
    redirect('staff/index.php');
}

// 1. Fetch Teacher's Assigned Subjects
$subStmt = $pdo->prepare('
    SELECT s.id, s.name as subject_name, c.name as class_name, c.id as class_id
    FROM subjects s 
    JOIN classes c ON c.id = s.class_id 
    WHERE s.staff_id = (SELECT id FROM staff_profiles WHERE user_id = ?)
    ORDER BY c.name ASC, s.name ASC
');
$subStmt->execute([$u['id']]);
$teacherSubjects = $subStmt->fetchAll();

// 2. Handle Filters (Class and Subject)
$filter_class = (int)($_GET['class_id'] ?? 0);
$filter_subject = (int)($_GET['subject_id'] ?? 0);

// If no subject is selected, but the teacher has subjects, auto-select the first one
if ($filter_subject === 0 && count($teacherSubjects) > 0) {
    $filter_subject = (int)$teacherSubjects[0]['id'];
}

// 3. Fetch Students and Results based on selected subject
$rows = [];
if ($filter_subject > 0) {
    $q = $pdo->prepare('
        SELECT r.id, r.test_score + r.exam_score as total, st.admission_no, stu.full_name, sub.name as subject_name, c.name as class_name
        FROM results r 
        JOIN students st ON st.id = r.student_id 
        JOIN users stu ON stu.id = st.user_id 
        JOIN subjects sub ON sub.id = r.subject_id 
        JOIN classes c ON c.id = st.class_id
        JOIN staff_profiles p ON p.id = sub.staff_id 
        WHERE p.user_id = ? AND r.status = "submitted" AND r.term_id = ? AND r.subject_id = ?
        ORDER BY stu.full_name ASC
    ');
    $q->execute([$u['id'], $term['id'], $filter_subject]);
    $rows = $q->fetchAll();
}

portal_layout('AI Comments', 'staff', 'AI Comments', $u['full_name']);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div class="card" style="margin-bottom: 20px; padding: 20px;">
    <h2 style="margin-top: 0; color: #0755bd;">Select Subject</h2>
    <form method="GET" style="display: flex; gap: 15px; flex-wrap: wrap;">
        <select name="subject_id" style="flex: 2; padding: 12px; border: 1px solid #d5e5fb; border-radius: 8px; min-width: 250px;" onchange="this.form.submit()">
            <option value="">Select a Subject...</option>
            <?php 
            $current_class = '';
            foreach($teacherSubjects as $sub): 
                // Group visually by Class
                if ($current_class !== $sub['class_name']) {
                    if ($current_class !== '') echo '</optgroup>';
                    echo '<optgroup label="' . e($sub['class_name']) . '">';
                    $current_class = $sub['class_name'];
                }
            ?>
                <option value="<?= $sub['id'] ?>" <?= $filter_subject == $sub['id'] ? 'selected' : '' ?>>
                    <?= e($sub['subject_name']) ?>
                </option>
            <?php endforeach; ?>
            <?php if ($current_class !== '') echo '</optgroup>'; ?>
        </select>
        <noscript><button type="submit" class="button">Load Students</button></noscript>
    </form>
</div>

<?php if($filter_subject > 0): ?>
    
    <input type="hidden" name="_csrf" value="<?= e(csrf_token()) ?>">

    <!-- Bulk Action Bar -->
    <div style="display: flex; justify-content: space-between; align-items: center; background: #eaf3ff; padding: 15px; border-radius: 8px; border: 1px solid #c5d8f0; margin-bottom: 15px;">
        <div>
            <span style="font-weight: 700; color: #0755bd;" id="selectedCount">0 Students Selected</span>
        </div>
        <button type="button" id="bulkGenerateBtn" class="button" style="display: none;" disabled>
            <i class="fas fa-magic"></i> Draft AI Comments for Selected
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
                    <th>Subject</th>
                    <th>Total / 100</th>
                    <th>Comment Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php if(empty($rows)): ?>
                    <tr><td colspan="6" style="text-align: center;">No submitted scores are waiting for comments in this subject.</td></tr>
                <?php else: ?>
                    <?php foreach($rows as $r): ?>
                    <tr>
                        <td style="text-align: center;">
                            <input type="checkbox" class="student-checkbox" value="<?= $r['id'] ?>" style="cursor: pointer; width: 16px; height: 16px;">
                        </td>
                        <td>
                            <strong><?= e($r['full_name']) ?></strong><br>
                            <small style="color: #61718d;"><?= e($r['admission_no']) ?></small>
                        </td>
                        <td><?= e($r['subject_name']) ?></td>
                        <td><strong><?= e($r['total']) ?></strong></td>
                        <td>
                            <span id="status-<?= $r['id'] ?>" style="color: #61718d; font-size: 13px;">Not generated</span>
                        </td>
                        <td>
                            <button class="button small ai-comment" data-result="<?= $r['id'] ?>">Draft Comment</button>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- Output area for the generated comment -->
    <div id="ai-output" class="card" hidden style="margin-top: 20px; padding: 20px; border-left: 4px solid #0755bd; background: #f9fcff;">
        <h3 style="margin-top: 0; color: #0755bd;">Generated Comment</h3>
        <p id="ai-comment-text" style="font-size: 15px; line-height: 1.6;"></p>
        <small id="ai-comment-note" style="color: #61718d;"></small>
    </div>

<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const csrfToken = document.querySelector('input[name="_csrf"]').value;
    const outputDiv = document.getElementById('ai-output');
    const outputText = document.getElementById('ai-comment-text');
    const outputNote = document.getElementById('ai-comment-note');
    
    // --- Checkbox Logic ---
    const selectAll = document.getElementById('selectAll');
    const checkboxes = document.querySelectorAll('.student-checkbox');
    const bulkBtn = document.getElementById('bulkGenerateBtn');
    const selectedCountText = document.getElementById('selectedCount');

    function updateBulkToolbar() {
        if(!bulkBtn) return;
        const selected = document.querySelectorAll('.student-checkbox:checked').length;
        selectedCountText.textContent = selected + ' Student(s) Selected';
        
        if (selected > 0) {
            bulkBtn.style.display = 'inline-block';
            bulkBtn.disabled = false;
        } else {
            bulkBtn.style.display = 'none';
            bulkBtn.disabled = true;
        }
    }

    if(selectAll) {
        selectAll.addEventListener('change', function() {
            checkboxes.forEach(cb => cb.checked = this.checked);
            updateBulkToolbar();
        });
    }

    checkboxes.forEach(cb => {
        cb.addEventListener('change', updateBulkToolbar);
    });

    // --- Individual Comment Generation ---
    async function generateComment(resultId) {
        const statusSpan = document.getElementById('status-' + resultId);
        if(statusSpan) statusSpan.innerHTML = '<span style="color: #b17b0b;"><i class="fas fa-spinner fa-spin"></i> Generating...</span>';

        try {
            const res = await fetch('../api/ai-comment.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-Token': csrfToken
                },
                body: JSON.stringify({ result_id: resultId })
            });
            
            const data = await res.json();
            
            if (res.ok) {
                if(statusSpan) statusSpan.innerHTML = '<span style="color: #087443;"><i class="fas fa-check"></i> Generated</span>';
                
                // Show the output at the bottom
                outputDiv.hidden = false;
                outputText.innerText = '"' + data.comment + '"';
                outputNote.innerText = data.note;
                return true;
            } else {
                if(statusSpan) statusSpan.innerHTML = '<span style="color: #991b1b;">Error</span>';
                alert(data.error || 'Failed to generate comment.');
                return false;
            }
        } catch (err) {
            if(statusSpan) statusSpan.innerHTML = '<span style="color: #991b1b;">Error</span>';
            return false;
        }
    }

    // Individual Buttons
    document.querySelectorAll('.ai-comment').forEach(btn => {
        btn.addEventListener('click', async function() {
            const resultId = this.getAttribute('data-result');
            const originalText = this.innerText;
            this.innerText = 'Wait...';
            this.disabled = true;
            
            await generateComment(resultId);
            
            this.innerText = 'Redraft Comment';
            this.disabled = false;
        });
    });

    // Bulk Button
    if(bulkBtn) {
        bulkBtn.addEventListener('click', async function() {
            const selected = Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value);
            
            this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Generating ' + selected.length + ' Comments...';
            this.disabled = true;
            selectAll.disabled = true;

            for (let i = 0; i < selected.length; i++) {
                await generateComment(selected[i]);
                // Small delay to prevent overwhelming the server
                await new Promise(r => setTimeout(r, 800)); 
            }

            this.innerHTML = '<i class="fas fa-check"></i> All Done!';
            setTimeout(() => {
                this.innerHTML = '<i class="fas fa-magic"></i> Draft AI Comments for Selected';
                this.disabled = false;
                selectAll.disabled = false;
            }, 3000);
        });
    }
});
</script>

<?php portal_end(); ?>