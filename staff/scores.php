<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('staff');

// Get Active Term
$term = active_term($pdo);
if (!$term) {
    flash('error', 'No active academic term. Please contact the Admin.');
    portal_layout('Enter Scores', 'staff', 'Enter Scores', $u['full_name']);
    echo '<div class="alert error">No active term set. Admin must set an active term before scores can be entered.</div>';
    portal_end();
    exit;
}

// Handle Score Submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $student_id = (int)$_POST['student_id'];
    $subject_id = (int)$_POST['subject_id'];
    $test = (float)$_POST['test_score'];
    $exam = (float)$_POST['exam_score'];
    
    // Check if score already exists
    $stmt = $pdo->prepare('SELECT id FROM results WHERE student_id=? AND subject_id=? AND term_id=?');
    $stmt->execute([$student_id, $subject_id, $term['id']]);
    $existing = $stmt->fetch();
    
    if ($existing) {
        $q = $pdo->prepare('UPDATE results SET test_score=?, exam_score=?, status="submitted" WHERE id=?');
        $q->execute([$test, $exam, $existing['id']]);
        flash('success', 'Scores updated successfully.');
    } else {
        $q = $pdo->prepare('INSERT INTO results (student_id, subject_id, term_id, test_score, exam_score, status) VALUES (?, ?, ?, ?, ?, "submitted")');
        $q->execute([$student_id, $subject_id, $term['id'], $test, $exam]);
        flash('success', 'Scores saved successfully.');
    }
    
    redirect('staff/scores.php?subject_id=' . $subject_id);
}

// Get Teacher's assigned subjects
$stmt = $pdo->prepare('
    SELECT s.id, s.name as subject_name, c.name as class_name 
    FROM subjects s 
    JOIN classes c ON c.id = s.class_id 
    WHERE s.staff_id = (SELECT id FROM staff_profiles WHERE user_id = ?)
');
$stmt->execute([$u['id']]);
$subjects = $stmt->fetchAll();

portal_layout('Enter Scores', 'staff', 'Enter Scores', $u['full_name']);
?>

<div class="alert success" style="margin-bottom: 20px;">
    <strong>Active Term:</strong> <?= e($term['session_name']) ?> - <?= e($term['term_name']) ?>
</div>

<div class="card">
    <h2>Select Subject to Enter Scores</h2>
    <?php if(empty($subjects)): ?>
        <p>You have not been assigned any subjects.</p>
    <?php else: ?>
        <form method="GET" style="display: flex; gap: 10px; margin-top: 15px;">
            <select name="subject_id" required style="padding: 10px; border-radius: 8px; border: 1px solid #d5e5fb; flex: 1;">
                <option value="">Select Subject...</option>
                <?php foreach($subjects as $s): ?>
                    <option value="<?= $s['id'] ?>" <?= isset($_GET['subject_id']) && $_GET['subject_id'] == $s['id'] ? 'selected' : '' ?>>
                        <?= e($s['subject_name']) ?> (<?= e($s['class_name']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
            <button type="submit" class="button">Load Students</button>
        </form>
    <?php endif; ?>
</div>

<?php 
if(isset($_GET['subject_id']) && $_GET['subject_id'] > 0): 
    $sub_id = (int)$_GET['subject_id'];
    
    $subStmt = $pdo->prepare('SELECT s.name, c.id as class_id FROM subjects s JOIN classes c ON c.id=s.class_id WHERE s.id=?');
    $subStmt->execute([$sub_id]);
    $currentSub = $subStmt->fetch();

    $stuStmt = $pdo->prepare('SELECT s.id, s.admission_no, u.full_name FROM students s JOIN users u ON u.id=s.user_id WHERE s.class_id=?');
    $stuStmt->execute([$currentSub['class_id']]);
    $students = $stuStmt->fetchAll();
?>
    <div class="card" style="margin-top: 20px;">
        <h3>Enter Scores for <?= e($currentSub['name']) ?></h3>
        <div class="table-wrap">
            <table>
                <thead>
                    <tr>
                        <th>Student</th>
                        <th>Test (30)</th>
                        <th>Exam (70)</th>
                        <th>Total (100)</th> <!-- NEW COLUMN -->
                        <th>Grade</th>       <!-- NEW COLUMN -->
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach($students as $stu): 
                        $scoreStmt = $pdo->prepare('SELECT * FROM results WHERE student_id=? AND subject_id=? AND term_id=?');
                        $scoreStmt->execute([$stu['id'], $sub_id, $term['id']]);
                        $score = $scoreStmt->fetch();
                        
                        // Calculate Total and Grade for existing records
                        $total = $score ? ((float)$score['test_score'] + (float)$score['exam_score']) : 0;
                        $grade = 'N/A';
                        if ($score) {
                            if ($total >= 70) $grade = 'A';
                            elseif ($total >= 60) $grade = 'B';
                            elseif ($total >= 50) $grade = 'C';
                            elseif ($total >= 40) $grade = 'D';
                            else $grade = 'F';
                        }
                    ?>
                    <tr>
                        <form method="POST" class="score-form">
                            <?= csrf_field() ?>
                            <input type="hidden" name="student_id" value="<?= $stu['id'] ?>">
                            <input type="hidden" name="subject_id" value="<?= $sub_id ?>">
                            <td>
                                <strong><?= e($stu['full_name']) ?></strong>
                                <?php if($score): ?>
                                    <span style="background: #dcfce9; color: #087443; padding: 3px 8px; border-radius: 12px; font-size: 10px; font-weight: 700; margin-left: 5px;"><i class="fas fa-check"></i> Saved</span>
                                <?php endif; ?>
                                <br>
                                <small><?= e($stu['admission_no']) ?></small>
                            </td>
                            
                            <!-- Inputs with Live Calculation -->
                            <td><input type="number" name="test_score" step="0.01" max="30" required value="<?= $score['test_score'] ?? '' ?>" class="test-input" style="width: 80px; padding: 8px; border: 1px solid #d5e5fb; border-radius: 5px;"></td>
                            <td><input type="number" name="exam_score" step="0.01" max="70" required value="<?= $score['exam_score'] ?? '' ?>" class="exam-input" style="width: 80px; padding: 8px; border: 1px solid #d5e5fb; border-radius: 5px;"></td>
                            
                            <!-- Live Total & Grade Display -->
                            <td><strong class="total-display" style="color: #0755bd;"><?= $score ? $total : '-' ?></strong></td>
                            <td>
                                <span class="grade-display" style="font-weight: 700; padding: 4px 8px; border-radius: 5px; color: #fff; background: <?= $score ? ($grade === 'A' ? '#087443' : ($grade === 'B' ? '#0755bd' : ($grade === 'C' ? '#b17b0b' : ($grade === 'D' ? '#c06200' : '#991b1b')))) : '#ccc' ?>;">
                                    <?= $grade ?>
                                </span>
                            </td>
                            
                            <td><button type="submit" class="button small" style="padding: 8px 15px;">Save</button></td>
                        </form>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<!-- JavaScript for Live Grade Calculation -->
<script>
document.addEventListener('DOMContentLoaded', function() {
    const forms = document.querySelectorAll('.score-form');
    
    forms.forEach(form => {
        const testInput = form.querySelector('.test-input');
        const examInput = form.querySelector('.exam-input');
        const totalDisplay = form.querySelector('.total-display');
        const gradeDisplay = form.querySelector('.grade-display');

        function calculateGrade() {
            const test = parseFloat(testInput.value) || 0;
            const exam = parseFloat(examInput.value) || 0;
            const total = test + exam;
            
            if (test === 0 && exam === 0) {
                totalDisplay.textContent = '-';
                gradeDisplay.textContent = 'N/A';
                gradeDisplay.style.background = '#ccc';
                return;
            }

            totalDisplay.textContent = total;
            
            let grade = 'F';
            let color = '#991b1b'; // Red for F
            
            if (total >= 70) { grade = 'A'; color = '#087443'; } // Green
            else if (total >= 60) { grade = 'B'; color = '#0755bd'; } // Blue
            else if (total >= 50) { grade = 'C'; color = '#b17b0b'; } // Gold
            else if (total >= 40) { grade = 'D'; color = '#c06200'; } // Orange
            
            gradeDisplay.textContent = grade;
            gradeDisplay.style.background = color;
        }

        testInput.addEventListener('input', calculateGrade);
        examInput.addEventListener('input', calculateGrade);
    });
});
</script>

<?php portal_end(); ?>