<?php
/*
 * Shared application helpers.
 */

function e(mixed $v): string { return htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8'); }
function url(string $path=''): string { return rtrim((string)envv('APP_URL',''),'/').'/'.ltrim($path,'/'); }
function redirect(string $path): never { header('Location: '.url($path)); exit; }
function csrf_token(): string { if (empty($_SESSION['_csrf'])) $_SESSION['_csrf']=bin2hex(random_bytes(32)); return $_SESSION['_csrf']; }
function csrf_field(): string { return '<input type="hidden" name="_csrf" value="'.e(csrf_token()).'">'; }
function verify_csrf(): void { if ($_SERVER['REQUEST_METHOD']==='POST' && !hash_equals((string)($_SESSION['_csrf']??''),(string)($_POST['_csrf']??''))) { http_response_code(419); exit('Session expired. Please go back and try again.'); } }
function flash(string $type,string $message): void { $_SESSION['_flash']=['type'=>$type,'message'=>$message]; }
function get_flash(): ?array { $f=$_SESSION['_flash']??null; unset($_SESSION['_flash']); return $f; }
function active_term(PDO $pdo): ?array { return $pdo->query('SELECT * FROM academic_terms WHERE is_active=1 ORDER BY id DESC LIMIT 1')->fetch() ?: null; }
function current_student(PDO $pdo,int $userId): ?array { $s=$pdo->prepare('SELECT s.*,u.full_name,u.email,c.name class_name FROM students s JOIN users u ON u.id=s.user_id LEFT JOIN classes c ON c.id=s.class_id WHERE s.user_id=?'); $s->execute([$userId]); return $s->fetch() ?: null; }
function fee_balance(PDO $pdo,int $studentId,?int $termId=null): float { $sql='SELECT COALESCE(SUM(amount-paid_amount),0) FROM fee_invoices WHERE student_id=?'; $args=[$studentId]; if($termId){$sql.=' AND term_id=?';$args[]=$termId;} $q=$pdo->prepare($sql);$q->execute($args);return (float)$q->fetchColumn(); }

function layout_header(string $title, string $role = 'public'): void {
    $brand = e(envv('APP_NAME', 'Maude International School Academy'));
    $f = get_flash();
    $script = str_replace('\\', '/', (string)($_SERVER['SCRIPT_NAME'] ?? ''));
    $isPublicHome = basename($script) === 'index.php' && !preg_match('~/(student|staff|admin)/index\.php$~', $script);

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>' . e($title) . ' | ' . $brand . '</title>';
    
    // FAVICON
    echo '<link rel="icon" type="image/jpeg" href="' . url('public/img/maude-logo.jpg') . '">';
    
    echo '<link rel="stylesheet" href="' . url('public/css/style.css') . '"><link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">';
    if ($isPublicHome) echo '<link rel="stylesheet" href="' . url('homepage.css') . '?v=20261121">';
    echo '<script>window.APP_BASE=' . json_encode(rtrim((string)envv('APP_URL', ''), '/')) . ';</script><script defer src="' . url('public/js/app.js') . '"></script></head><body>';

    $navLinks = '';
    
    if ($role === 'admin') {
        $navLinks = '<a class="auth-nav-active" href="' . url('admin/index.php') . '" style="background: #eaf3ff; padding: 8px 15px; border-radius: 5px; font-weight: 700; color: #0755bd;"><i class="fas fa-tachometer-alt"></i> Admin Dashboard</a><a href="' . url('logout.php') . '" style="color: #991b1b; font-weight: 700; margin-left: 15px;">Logout</a>';
    } elseif ($role === 'staff') {
        $navLinks = '<a class="auth-nav-active" href="' . url('staff/index.php') . '" style="background: #eaf3ff; padding: 8px 15px; border-radius: 5px; font-weight: 700; color: #0755bd;"><i class="fas fa-chalkboard-teacher"></i> Staff Dashboard</a><a href="' . url('logout.php') . '" style="color: #991b1b; font-weight: 700; margin-left: 15px;">Logout</a>';
    } elseif ($role === 'student') {
        $navLinks = '<a class="auth-nav-active" href="' . url('student/index.php') . '" style="background: #eaf3ff; padding: 8px 15px; border-radius: 5px; font-weight: 700; color: #0755bd;"><i class="fas fa-user-graduate"></i> Student Dashboard</a><a href="' . url('logout.php') . '" style="color: #991b1b; font-weight: 700; margin-left: 15px;">Logout</a>';
    } else {
        $navLinks = '<a href="' . url('index.php') . '">Home</a><a href="' . url('index.php#about') . '">About</a><a href="' . url('index.php#academics') . '">Academics</a><a href="' . url('index.php#news') . '">News</a><a href="' . url('index.php#contact') . '">Contact</a><a href="' . url('student-login.php') . '">Student Login</a><a class="outline" href="' . url('staff-login.php') . '">Staff Login</a>';
    }

    echo '<header class="topbar"><a class="brand" href="' . url('index.php') . '"><img src="' . url('public/img/maude-logo.jpg') . '" alt="School crest" style="width: 40px; height: 40px; object-fit: contain; margin-right: 10px;"><span>' . $brand . '</span></a><nav>' . $navLinks . '</nav></header><main class="container' . ($isPublicHome ? ' homepage-main' : '') . '">';
    
    if ($f) echo '<div class="alert ' . e($f['type']) . '">' . e($f['message']) . '</div>';
}

function layout_footer(): void { 
    echo '</main><footer class="footer">© '.date('Y').' '.e(envv('APP_NAME','Maude International School Academy')).'. All rights reserved.</footer></body></html>'; 
}

function portal_layout(string $title, string $role, string $active, string $name): void {
    layout_header($title, $role);
    
    $menus = $role==='student' 
        ? ['Home'=>'student/index.php','Check Result'=>'student/results.php','School Fees'=>'student/fees.php','Check Comments'=>'student/comments.php','Announcements'=>'student/announcements.php','Profile'=>'student/profile.php'] 
        : ($role==='staff' 
            ? ['Dashboard'=>'staff/index.php','My Subjects'=>'staff/subjects.php','Enter Scores'=>'staff/scores.php', 'Results Overview'=>'staff/results-overview.php','AI Comments'=>'staff/ai-comments.php', 'My Profile'=>'staff/profile.php'] 
            : ['Admin Dashboard'=>'admin/index.php','Manage Students'=>'admin/students.php','Manage Teachers'=>'admin/teachers.php','Manage Subjects'=>'admin/subjects.php','Manage Terms'=>'admin/terms.php','Manage Results'=>'admin/results.php','AI Principal Comments'=>'admin/ai-comments.php','Fee Management'=>'admin/fees.php','Announcements'=>'admin/announcements.php']);
            
    echo '<div class="portal"><aside class="sidebar"><div class="side-brand"><img src="'.url('public/img/maude-logo.jpg').'" alt="" style="width: 30px; height: 30px; object-fit: contain; margin-right: 8px;">'.e(envv('APP_NAME')).'</div><div class="user-chip">'.e($name).'<small>'.ucfirst($role).'</small></div><div class="side-links">';
    foreach($menus as $label=>$href) echo '<a class="'.($active===$label?'active':'').'" href="'.url($href).'">'.e($label).'</a>';
    echo '<a href="'.url('logout.php').'">Logout</a></div></aside><section class="portal-main"><div class="portal-heading"><div><small>'.e(envv('APP_NAME')).'</small><h1>'.e($title).'</h1></div></div>'; 
}

function portal_end(): void { 
    echo '</section></div>'; 
    layout_footer(); 
}