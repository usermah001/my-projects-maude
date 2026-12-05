<?php
require __DIR__ . '/app/bootstrap.php';
verify_csrf();

$role = $_GET['role'] ?? 'student';
if (!in_array($role, ['student', 'staff', 'admin'], true)) {
    $role = 'student';
}

$title = ucfirst($role) . ' Login';
$schoolName = (string) envv('APP_NAME', 'Maude International School Academy');

$roleDetails = [
    'student' => [
        'heading' => 'Student Login',
        'subtitle' => 'Access your student portal',
        'field' => 'Registration Number',
        'placeholder' => 'Enter your registration number',
        'autocomplete' => 'username',
        'footer' => 'Don\'t have an account? Contact Admin',
    ],
    'staff' => [
        'heading' => 'Staff Login',
        'subtitle' => 'Access staff portal',
        'field' => 'Staff ID',
        'placeholder' => 'Enter your Staff ID',
        'autocomplete' => 'username',
        'footer' => 'Back to Home',
    ],
    'admin' => [
        'heading' => 'Admin Login',
        'subtitle' => 'Access administration panel',
        'field' => 'Username',
        'placeholder' => 'Enter your username',
        'autocomplete' => 'username',
        'footer' => 'Back to Home',
    ],
];
$details = $roleDetails[$role];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim((string) ($_POST['username'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    if (login_user($pdo, $username, $password, $role)) {
        redirect($role === 'student'
            ? 'student/index.php'
            : ($role === 'staff' ? 'staff/index.php' : 'admin/index.php'));
    }

    flash('error', 'Invalid login details or inactive account. Please try again.');
    redirect($role . '-login.php');
}

$flash = get_flash();
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#073b91">
    <title><?= e($details['heading']) ?> | <?= e($schoolName) ?></title>
    
    <!-- FAVICON -->
    <link rel="icon" type="image/jpeg" href="<?= url('public/img/maude-logo.jpg') ?>">
    
    <link rel="stylesheet" href="<?= url('public/css/style.css') ?>">
    <link rel="stylesheet" href="<?= url('public/css/auth.css') ?>">
    <style>
        .auth-page .topbar {
            position: sticky;
            top: 0;
            height: 76px;
            background: #fff;
            box-shadow: 0 2px 14px rgba(11, 57, 125, 0.07);
            padding: 0 clamp(16px, 3vw, 48px);
            display: flex;
            align-items: center;
            justify-content: space-between;
            z-index: 100;
        }
        .auth-page .topbar .brand {
            display: flex;
            align-items: center;
            gap: 10px;
            color: #062c70;
            font-weight: 800;
            text-decoration: none;
            font-size: 14px;
        }
        .auth-page .topbar .brand img {
            width: 45px;
            height: 45px;
            object-fit: contain;
        }
        .auth-page .topbar nav {
            display: flex;
            align-items: center;
            gap: 22px;
        }
        .auth-page .topbar nav a {
            color: #10264d;
            text-decoration: none;
            font-weight: 600;
            font-size: 12px;
            transition: color 0.2s;
        }
        .auth-page .topbar nav a:hover {
            color: #0755bd;
        }
        .auth-page .topbar nav a.auth-nav-active {
            color: #0755bd;
            border-bottom: 2px solid #0755bd;
            padding-bottom: 2px;
        }
        .auth-shell {
            min-height: calc(100vh - 76px);
            padding-top: 40px;
        }
        .auth-brand img {
            width: 90px;
            height: 90px;
            object-fit: contain;
        }
    </style>
</head>
<body class="auth-page auth-<?= e($role) ?>">

    <header class="topbar">
        <a class="brand" href="<?= url('index.php') ?>">
            <img src="<?= url('public/img/maude-logo.jpg') ?>" alt="School crest">
            <span><?= e($schoolName) ?></span>
        </a>
        <nav aria-label="Main navigation">
            <a href="<?= url('index.php') ?>">Home</a>
            <a href="<?= url('index.php#about') ?>">About</a>
            <a href="<?= url('index.php#academics') ?>">Academics</a>
            <a href="<?= url('index.php#news') ?>">News</a>
            <a href="<?= url('index.php#contact') ?>">Contact</a>
            
            <?php 
            $is_logged_in = isset($_SESSION['role']) || isset($_SESSION['user_role']) || isset($_SESSION['user']);
            $current_role = $_SESSION['role'] ?? $_SESSION['user_role'] ?? ($_SESSION['user']['role'] ?? null);
            
            if ($is_logged_in):
                if ($current_role === 'admin'): ?>
                    <a class="auth-nav-active" href="<?= url('admin/index.php') ?>" style="background: #eaf3ff; padding: 8px 15px; border-radius: 5px; font-weight: 700; color: #0755bd;">
                        <i class="fas fa-tachometer-alt"></i> Admin Dashboard
                    </a>
                <?php elseif ($current_role === 'staff'): ?>
                    <a class="auth-nav-active" href="<?= url('staff/index.php') ?>" style="background: #eaf3ff; padding: 8px 15px; border-radius: 5px; font-weight: 700; color: #0755bd;">
                        <i class="fas fa-chalkboard-teacher"></i> Staff Dashboard
                    </a>
                <?php elseif ($current_role === 'student'): ?>
                    <a class="auth-nav-active" href="<?= url('student/index.php') ?>" style="background: #eaf3ff; padding: 8px 15px; border-radius: 5px; font-weight: 700; color: #0755bd;">
                        <i class="fas fa-user-graduate"></i> Student Dashboard
                    </a>
                <?php endif; ?>
                
                <a href="<?= url('logout.php') ?>" style="color: #991b1b; font-weight: 700; margin-left: 10px;">Logout</a>

            <?php else: ?>
                <a class="<?= $role === 'student' ? 'auth-nav-active' : '' ?>" href="<?= url('student-login.php') ?>">Student Login</a>
                <a class="<?= $role === 'staff' ? 'auth-nav-active' : '' ?>" href="<?= url('staff-login.php') ?>">Staff Login</a>
            <?php endif; ?>
        </nav>
    </header>
    
    <main class="auth-shell">
        <section class="auth-card" aria-labelledby="login-title">
            <div class="auth-brand">
                <img src="<?= url('public/img/maude-logo.jpg') ?>" alt="Maude International School Academy crest">
                <div class="auth-school-name"><?= e($schoolName) ?></div>
            </div>

            <div class="auth-heading">
                <span class="auth-kicker">WELCOME BACK</span>
                <h1 id="login-title"><?= e($details['heading']) ?></h1>
                <p><?= e($details['subtitle']) ?></p>
            </div>

            <?php if ($flash): ?>
                <div class="auth-alert <?= e($flash['type'] ?? 'error') ?>" role="alert">
                    <?= e($flash['message'] ?? '') ?>
                </div>
            <?php endif; ?>

            <form class="auth-form" method="post" action="<?= url($role . '-login.php') ?>">
                <?= csrf_field() ?>

                <label class="auth-field">
                    <span class="auth-field-label"><?= e($details['field']) ?></span>
                    <span class="auth-input-wrap">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M20 21a8 8 0 0 0-16 0M12 13a5 5 0 1 0 0-10 5 5 0 0 0 0 10Z"/></svg>
                        <input
                            type="text"
                            name="username"
                            placeholder="<?= e($details['placeholder']) ?>"
                            autocomplete="<?= e($details['autocomplete']) ?>"
                            required
                            autofocus
                        >
                    </span>
                </label>

                <label class="auth-field">
                    <span class="auth-field-label">Password</span>
                    <span class="auth-input-wrap">
                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="10" width="16" height="11" rx="2"/><path d="M8 10V7a4 4 0 1 1 8 0v3M12 14v3"/></svg>
                        <input
                            type="password"
                            name="password"
                            placeholder="Enter your password"
                            autocomplete="current-password"
                            required
                        >
                    </span>
                </label>

                <button class="auth-submit" type="submit">Login <span aria-hidden="true">→</span></button>
            </form>

            <a class="auth-forgot" href="<?= url('index.php#contact') ?>">Forgot Password?</a>

            <div class="auth-divider"><span></span><i></i><span></span></div>

            <a class="auth-bottom-link" href="<?= url('index.php#contact') ?>">
                <?= e($details['footer']) ?>
            </a>
        </section>

        <p class="auth-copyright">&copy; <?= date('Y') ?> <?= e($schoolName) ?>. All rights reserved.</p>
    </main>

    <div class="auth-wave auth-wave-back" aria-hidden="true"></div>
    <div class="auth-wave auth-wave-front" aria-hidden="true"></div>
</body>
</html>