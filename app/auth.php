<?php
declare(strict_types=1);
function user(): ?array { return $_SESSION['user'] ?? null; }
function require_role(string|array $roles): array { $u=user(); $roles=(array)$roles; if(!$u || !in_array($u['role'],$roles,true)){ flash('error','Please sign in with the correct account.'); redirect($u ? 'index.php' : 'student-login.php'); } return $u; }
function login_user(PDO $pdo,string $username,string $password,string $role): bool { $q=$pdo->prepare('SELECT id,username,password_hash,role,full_name FROM users WHERE username=? AND role=? AND active=1 LIMIT 1');$q->execute([$username,$role]);$u=$q->fetch(); if(!$u || !password_verify($password,$u['password_hash'])) return false; session_regenerate_id(true); unset($u['password_hash']);$_SESSION['user']=$u;return true; }
