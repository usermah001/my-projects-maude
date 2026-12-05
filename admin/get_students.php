<?php 
require __DIR__.'/../app/bootstrap.php';
$u = require_role('admin');
header('Content-Type: application/json');

$class_id = (int)($_GET['class_id'] ?? 0);

if ($class_id > 0) {
    $stmt = $pdo->prepare('
        SELECT st.id, u.full_name, st.admission_no 
        FROM students st 
        JOIN users u ON u.id = st.user_id 
        WHERE st.class_id = ? 
        ORDER BY u.full_name ASC
    ');
    $stmt->execute([$class_id]);
    $students = $stmt->fetchAll();
    echo json_encode($students);
} else {
    echo json_encode([]);
}
?>