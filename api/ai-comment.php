<?php 
require __DIR__.'/../app/bootstrap.php';
header('Content-Type: application/json');

$u = user();
if (!$u || !in_array($u['role'], ['staff', 'admin'], true)) {
    http_response_code(403);
    echo json_encode(['error' => 'Not authorized']);
    exit;
}

// CSRF Check
if ($_SERVER['REQUEST_METHOD'] !== 'POST' || !hash_equals((string)($_SESSION['_csrf'] ?? ''), (string)($_SERVER['HTTP_X_CSRF_TOKEN'] ?? ''))) {
    http_response_code(419);
    echo json_encode(['error' => 'Invalid session token']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?? [];

// ==========================================
// --- 1. PRINCIPAL / HEADMASTER LOGIC ---
// ==========================================
if (($data['action'] ?? '') === 'principal') {
    if ($u['role'] !== 'admin') {
        http_response_code(403);
        echo json_encode(['error' => 'Only an administrator can draft the principal comment.']);
        exit;
    }
    
    $student = (int)($data['student_id'] ?? 0);
    $term = (int)($data['term_id'] ?? 0);
    
    // Get Student Class and Name
    $stuQ = $pdo->prepare('SELECT u.full_name, c.name as class_name FROM students st JOIN users u ON u.id=st.user_id LEFT JOIN classes c ON c.id=st.class_id WHERE st.id=?');
    $stuQ->execute([$student]);
    $stuData = $stuQ->fetch();
    $firstName = explode(' ', $stuData['full_name'] ?? 'Student')[0];
    $className = $stuData['class_name'] ?? '';
    
    // Get Published Results
    $q = $pdo->prepare('SELECT sub.name subject_name, r.test_score, r.exam_score FROM results r JOIN subjects sub ON sub.id=r.subject_id WHERE r.student_id=? AND r.term_id=? AND r.status="published"');
    $q->execute([$student, $term]);
    $subjects = $q->fetchAll();
    
    if (!$subjects) {
        http_response_code(422);
        echo json_encode(['error' => 'No published subject results for this student and term.']);
        exit;
    }
    
    // Calculate Average and Top Subject
    $totalScore = 0;
    $topScore = 0;
    $topSubject = "";
    
    foreach ($subjects as $s) {
        $score = (float)$s['test_score'] + (float)$s['exam_score'];
        $totalScore += $score;
        if ($score > $topScore) {
            $topScore = $score;
            $topSubject = $s['subject_name'];
        }
    }
    $average = round($totalScore / count($subjects));
    
    // Determine Title (Headmaster vs Principal)
    $isJss = stripos($className, 'JSS') !== false;
    $title = $isJss ? 'Headmaster' : 'Principal';
    
    // Generate Mature Comment
    if ($average >= 70) {
        $comment = "{$firstName} has delivered an exceptional academic performance this term, achieving a commendable average of {$average}%. The student shows a high level of maturity and brilliance, particularly outstanding in {$topSubject}. I encourage {$firstName} to maintain this excellent trajectory and continue to be a positive role model to peers. Well done.";
    } elseif ($average >= 60) {
        $comment = "{$firstName} has recorded a very good performance this term with an overall average of {$average}%. The student demonstrates a strong grasp of the curriculum and a commendable level of dedication. With sustained focus and a bit more effort in critical areas, there is no doubt that greater academic heights can be reached. Keep it up.";
    } elseif ($average >= 50) {
        $comment = "{$firstName} has shown a fair and steady understanding of the curriculum this term, achieving an average of {$average}%. While this is a good foundation, there is significant room for improvement. The student is advised to adopt a more rigorous approach to studies and seek assistance where needed to maximize potential.";
    } else {
        $comment = "{$firstName} has struggled to meet the required academic standards this term, with an overall average of {$average}%. This performance is below the school's expectations. It is highly recommended that {$firstName} receives additional support at home and takes studies more seriously. We believe that with structured guidance, the student can improve significantly.";
    }
    
    // Save to Database (As Draft)
    $save = $pdo->prepare('INSERT INTO principal_comments(student_id,term_id,comment,status) VALUES(?,?,?,"draft") ON DUPLICATE KEY UPDATE comment=VALUES(comment),status="draft"');
    $save->execute([$student, $term, $comment]);
    
    echo json_encode([
        'comment' => $comment, 
        'note' => 'Saved as a draft by the ' . $title . '. Overall Average: ' . $average . '%'
    ]);
    exit;
}

// ==========================================
// --- 2. TEACHER COMMENT LOGIC ---
// ==========================================
$id = (int)($data['result_id'] ?? 0);

$q = $pdo->prepare('SELECT r.id, r.test_score, r.exam_score, stu.full_name, sub.name subject_name FROM results r JOIN students st ON st.id=r.student_id JOIN users stu ON stu.id=st.user_id JOIN subjects sub ON sub.id=r.subject_id WHERE r.id=?');
$q->execute([$id]);
$r = $q->fetch();

if (!$r) {
    http_response_code(404);
    echo json_encode(['error' => 'Result not found']);
    exit;
}

$total = (float)$r['test_score'] + (float)$r['exam_score'];
$firstName = explode(' ', trim($r['full_name']))[0]; 
$subject = $r['subject_name'];

// Updated Grading Brackets for Teacher
if ($total >= 70) {
    $comment = "{$firstName} has demonstrated an excellent performance in {$subject} with a score of {$total}/100. The understanding of the subject is outstanding, and the results reflect exceptional hard work and dedication. Keep up the brilliant effort!";
} elseif ($total >= 60) {
    $comment = "{$firstName} performed very well in {$subject}, scoring {$total}/100. The student has a strong grasp of the subject matter and should continue to maintain this high standard of performance.";
} elseif ($total >= 50) {
    $comment = "{$firstName} achieved a good score of {$total}/100 in {$subject}. The student has a solid understanding of the topics and is progressing well, but should put in a little more effort to push the grade higher.";
} else {
    $comment = "{$firstName} scored {$total}/100 in {$subject}. This is a fair performance. The student needs to pay closer attention in class, complete assignments regularly, and seek extra help to improve in this subject.";
}

// Save to database
$save = $pdo->prepare('UPDATE results SET teacher_comment=? WHERE id=?');
$save->execute([$comment, $id]);

echo json_encode([
    'comment' => $comment, 
    'note' => 'Auto-generated comment based on performance grade.'
]);
exit;
?>