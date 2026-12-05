<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');

// Handle Approving Comment
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['comment_id'])) {
    verify_csrf();
    $cid = (int)$_POST['comment_id'];
    $ap = $pdo->prepare('UPDATE principal_comments SET status="approved" WHERE id=?');
    $ap->execute([$cid]);
    flash('success', 'Overall comment approved successfully.');
    redirect('admin/ai-comments.php');
}

// Fetch all classes
$classes = $pdo->query('SELECT * FROM classes ORDER BY name ASC')->fetchAll();

// Fetch terms
$terms = $pdo->query('SELECT * FROM academic_terms ORDER BY id DESC')->fetchAll();

// Fetch generated drafts
$drafts = $pdo->query('
    SELECT pc.id, pc.comment, pc.status, u.full_name, t.term_name, t.session_name, c.name as class_name 
    FROM principal_comments pc 
    JOIN students st ON st.id = pc.student_id 
    JOIN users u ON u.id = st.user_id 
    JOIN academic_terms t ON t.id = pc.term_id 
    LEFT JOIN classes c ON c.id = st.class_id
    ORDER BY pc.created_at DESC
')->fetchAll();

portal_layout('AI Overall Comments', 'admin', 'AI Comments', $u['full_name']);
?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

<div style="display: grid; grid-template-columns: 1fr 2fr; gap: 20px;">
    
    <!-- Left: Generate Form -->
    <div class="card" style="height: fit-content; padding: 25px;">
        <h2 style="margin-top: 0; color: #0755bd;">Generate Overall Comment</h2>
        <p style="color: #61718d; font-size: 14px; line-height: 1.6;">
            Select a class and term. You can generate comments for the whole class at once.
        </p>
        
        <form id="principal-form" class="form-grid" style="margin-top: 20px;">
            <?= csrf_field() ?>
            
            <label class="span-all">Select Class
                <select name="class_id" id="class_id" required>
                    <option value="">Choose Class...</option>
                    <?php foreach($classes as $c): ?>
                        <option value="<?= $c['id'] ?>"><?= e($c['name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <label class="span-all">Select Term
                <select name="term_id" required>
                    <option value="">Choose Term...</option>
                    <?php foreach($terms as $t): ?>
                        <option value="<?= $t['id'] ?>"><?= e($t['session_name'] . ' - ' . $t['term_name']) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div id="student-list-container" style="display: none; grid-column: 1/-1; margin-top: 15px;">
                <label style="font-weight: 700; color: #10264d; font-size: 13px; margin-bottom: 10px; display: block;">Select Students</label>
                <div id="student-checkboxes" style="max-height: 200px; overflow-y: auto; border: 1px solid #d5e5fb; border-radius: 8px; padding: 10px; background: #f9fcff;">
                    <!-- Checkboxes will be loaded here via AJAX -->
                </div>
                <div style="margin-top: 10px;">
                    <label style="font-size: 13px; font-weight: 600; color: #0755bd; cursor: pointer;">
                        <input type="checkbox" id="selectAllStudents" checked> Select All Students in Class
                    </label>
                </div>
            </div>
            
            <button class="button span-all" type="submit" id="generateBtn" style="margin-top: 15px; display: none;">
                <i class="fas fa-magic"></i> Generate Comments
            </button>
        </form>
        
        <div id="principal-output" style="margin-top: 20px; display: none; padding: 15px; background: #f9fcff; border-left: 4px solid #0755bd; border-radius: 4px;">
            <p style="margin: 0; font-style: italic; color: #10264d;" id="output-text"></p>
        </div>
    </div>

    <!-- Right: List of Drafts -->
    <div>
        <h2 style="color: #0755bd; margin-top: 0;">Generated Comments</h2>
        
        <?php if(empty($drafts)): ?>
            <div class="card" style="text-align: center; padding: 40px;">
                <p style="color: #61718d;">No overall comments have been generated yet.</p>
            </div>
        <?php else: ?>
            <div class="quick-grid" style="display: flex; flex-direction: column; gap: 15px;">
                <?php foreach($drafts as $d): 
                    // Determine Title
                    $isJss = stripos($d['class_name'] ?? '', 'JSS') !== false;
                    $title = $isJss ? 'Headmaster' : 'Principal';
                ?>
                    <div class="card" style="padding: 20px; margin: 0; display: flex; justify-content: space-between; align-items: flex-start;">
                        <div style="flex: 1;">
                            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                                <h3 style="margin: 0; color: #062c70; font-size: 18px;"><?= e($d['full_name']) ?></h3>
                                <span style="font-size: 12px; color: #61718d; background: #f5f9ff; padding: 4px 10px; border-radius: 20px;">
                                    <?= e($d['class_name'] ?? 'N/A') ?> · <?= e($d['session_name']) ?> <?= e($d['term_name']) ?>
                                </span>
                            </div>
                            
                            <p style="color: #10264d; font-size: 15px; line-height: 1.6; margin: 0 0 15px 0;">
                                <strong><?= $title ?>'s Comment:</strong> "<?= nl2br(e($d['comment'])) ?>"
                            </p>
                            
                            <div style="display: flex; align-items: center; gap: 15px;">
                                <?php if($d['status'] === 'draft'): ?>
                                    <span style="background: #fff3cd; color: #856404; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;">Draft</span>
                                    
                                    <form method="post" style="margin: 0;">
                                        <?= csrf_field() ?>
                                        <input type="hidden" name="comment_id" value="<?= $d['id'] ?>">
                                        <button class="button small" style="background: #087443; color: #fff; border: none; padding: 6px 12px; border-radius: 5px; cursor: pointer;">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                <?php else: ?>
                                    <span style="background: #dcfce9; color: #087443; padding: 4px 10px; border-radius: 20px; font-size: 12px; font-weight: 700;"><i class="fas fa-check-circle"></i> Approved</span>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>

</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const classSelect = document.getElementById('class_id');
    const studentContainer = document.getElementById('student-list-container');
    const checkboxesDiv = document.getElementById('student-checkboxes');
    const generateBtn = document.getElementById('generateBtn');
    const selectAllCheck = document.getElementById('selectAllStudents');

    // 1. Load Students when Class is selected
    classSelect.addEventListener('change', async function() {
        const classId = this.value;
        if (!classId) {
            studentContainer.style.display = 'none';
            generateBtn.style.display = 'none';
            return;
        }

        checkboxesDiv.innerHTML = '<p style="color: #61718d; font-size: 13px;">Loading students...</p>';
        studentContainer.style.display = 'block';

        try {
            const res = await fetch(`get_students.php?class_id=${classId}`);
            const students = await res.json();

            checkboxesDiv.innerHTML = '';
            if (students.length === 0) {
                checkboxesDiv.innerHTML = '<p style="color: #991b1b; font-size: 13px;">No students found in this class.</p>';
                generateBtn.style.display = 'none';
                return;
            }

            students.forEach(s => {
                const label = document.createElement('label');
                label.style.display = 'block';
                label.style.marginBottom = '8px';
                label.style.fontSize = '14px';
                label.style.cursor = 'pointer';
                label.innerHTML = `<input type="checkbox" name="student_ids[]" value="${s.id}" class="student-checkbox" checked> ${s.full_name}`;
                checkboxesDiv.appendChild(label);
            });

            generateBtn.style.display = 'block';
        } catch (err) {
            checkboxesDiv.innerHTML = '<p style="color: #991b1b; font-size: 13px;">Error loading students.</p>';
        }
    });

    // 2. Select All Logic
    selectAllCheck.addEventListener('change', function() {
        const boxes = document.querySelectorAll('.student-checkbox');
        boxes.forEach(b => b.checked = this.checked);
    });

    // 3. Submit Logic
    document.getElementById('principal-form').addEventListener('submit', async function(e) {
        e.preventDefault();
        const form = e.currentTarget;
        const out = document.getElementById('principal-output');
        const btn = generateBtn;
        
        const selectedStudents = Array.from(document.querySelectorAll('.student-checkbox:checked')).map(cb => cb.value);
        
        if (selectedStudents.length === 0) {
            alert('Please select at least one student.');
            return;
        }

        out.style.display = 'none';
        btn.innerHTML = `<i class="fas fa-spinner fa-spin"></i> Generating for ${selectedStudents.length} students...`;
        btn.disabled = true;

        let successCount = 0;
        
        // Loop through selected students and call API
        for (let i = 0; i < selectedStudents.length; i++) {
            const studentId = selectedStudents[i];
            try {
                const r = await fetch('<?= url('api/ai-comment.php') ?>', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': form.querySelector('[name=_csrf]').value
                    },
                    body: JSON.stringify({
                        action: 'principal',
                        student_id: studentId,
                        term_id: form.term_id.value
                    })
                });
                
                if (r.ok) successCount++;
                
                // Small delay so we don't crash the server
                await new Promise(resolve => setTimeout(resolve, 800));
            } catch (err) {
                console.error(err);
            }
        }

        out.style.display = 'block';
        document.getElementById('output-text').innerText = `Successfully generated comments for ${successCount} out of ${selectedStudents.length} students. Refreshing...`;
        
        setTimeout(() => { window.location.reload(); }, 2000);
    });
});
</script>

<?php portal_end(); ?>