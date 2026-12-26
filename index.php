<?php
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Lax']);
$db = new PDO('sqlite:' . __DIR__ . '/.ht.school.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$db->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
$db->exec("
CREATE TABLE IF NOT EXISTS users(id INTEGER PRIMARY KEY, name TEXT, username TEXT UNIQUE, password_hash TEXT, role TEXT, student_id INTEGER);
CREATE TABLE IF NOT EXISTS classes(id INTEGER PRIMARY KEY, name TEXT, section TEXT, year TEXT, UNIQUE(name,section,year));
CREATE TABLE IF NOT EXISTS students(id INTEGER PRIMARY KEY, roll TEXT, name TEXT, class_id INTEGER, phone TEXT, status TEXT, UNIQUE(roll,class_id));
CREATE TABLE IF NOT EXISTS subjects(id INTEGER PRIMARY KEY, title TEXT, class_id INTEGER, teacher_id INTEGER, UNIQUE(title,class_id));
CREATE TABLE IF NOT EXISTS attendance(student_id INTEGER, subject_id INTEGER, date TEXT, status TEXT, UNIQUE(student_id,subject_id,date));
CREATE TABLE IF NOT EXISTS marks(student_id INTEGER, subject_id INTEGER, exam TEXT, score REAL, UNIQUE(student_id,subject_id,exam));
CREATE TABLE IF NOT EXISTS fees(id INTEGER PRIMARY KEY, student_id INTEGER, term TEXT, amount INTEGER, paid INTEGER DEFAULT 0, UNIQUE(student_id,term));
CREATE TABLE IF NOT EXISTS notices(id INTEGER PRIMARY KEY, body TEXT);
CREATE TABLE IF NOT EXISTS logs(id INTEGER PRIMARY KEY, body TEXT, at TEXT DEFAULT CURRENT_TIMESTAMP);
");
function q($sql, $a = []) { global $db; $s = $db->prepare($sql); $s->execute($a); return $s; }
function add_user($name, $u, $p, $role, $sid = null) { q('INSERT INTO users(name,username,password_hash,role,student_id) VALUES(?,?,?,?,?)', [$name, $u, password_hash($p, PASSWORD_DEFAULT), $role, $sid]); }
if (!q('SELECT COUNT(*) n FROM users')->fetch()['n']) { // demo data
    add_user('Admin', 'admin', 'admin123', 'admin');
    add_user('Nasrin Sultana', 'teacher', 'teacher123', 'teacher');
    add_user('Office Staff', 'accounts', 'accounts123', 'accounts');
    q("INSERT INTO classes VALUES(1,'Class 8','A','2026')");
    q("INSERT INTO students VALUES(1,'1','Rahim Uddin',1,'','Active'),(2,'2','Karima Akter',1,'','Active')");
    q("INSERT INTO subjects VALUES(1,'Mathematics',1,2),(2,'English',1,2)");
    add_user('Rahim Uddin', 'student', 'student123', 'student', 1);
}
function e($v) { return htmlspecialchars((string)$v, ENT_QUOTES); }
$_SESSION['csrf'] ??= bin2hex(random_bytes(16));
$me = isset($_SESSION['uid']) ? q('SELECT * FROM users WHERE id=?', [$_SESSION['uid']])->fetch() : null;
$role = $me['role'] ?? '';
$access = ['admin' => ['dashboard','students','setup','attendance','marks','results','fees'], 'teacher' => ['dashboard','attendance','marks','results'], 'accounts' => ['dashboard','fees'], 'student' => ['dashboard','results','fees']];
$page = $_GET['page'] ?? 'dashboard';
if ($me && !in_array($page, $access[$role], true)) { http_response_code(403); exit('Access denied'); }
function my_subjects() { global $me, $role; return q('SELECT s.id, s.class_id, s.title||" - "||c.name||" "||c.section label FROM subjects s JOIN classes c ON c.id=s.class_id' . ($role === 'teacher' ? ' WHERE teacher_id=' . (int)$me['id'] : ''))->fetchAll(); }
function classes() { return q('SELECT id, name||" "||section||" ("||year||")" label FROM classes')->fetchAll(); }
function students() { return q('SELECT s.id, s.name||" (Roll "||roll||", "||c.name||" "||c.section||")" label FROM students s JOIN classes c ON c.id=class_id')->fetchAll(); }
require __DIR__ . '/actions.php';
require __DIR__ . '/views.php';
