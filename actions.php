<?php
if ($_SERVER['REQUEST_METHOD'] !== 'POST') return;
if (!hash_equals($_SESSION['csrf'], $_POST['csrf'] ?? '')) { http_response_code(403); exit('Invalid request'); }
$p = array_map(fn($v) => is_string($v) ? trim($v) : $v, $_POST);
$a = $p['action'] ?? '';
function back($m) { $_SESSION['msg'] = $m; header('Location: ' . $_SERVER['REQUEST_URI']); exit; }
function need(...$roles) { global $role; if (!in_array($role, $roles, true)) { http_response_code(403); exit('Access denied'); } }

if ($a === 'login') {
    $u = q('SELECT * FROM users WHERE username=?', [$p['username']])->fetch();
    if (!$u || !password_verify($p['password'], $u['password_hash'])) back('Wrong username or password.');
    session_regenerate_id(true); $_SESSION['uid'] = $u['id'];
    header('Location: ?'); exit;
}
if ($a === 'logout') { session_destroy(); header('Location: ?'); exit; }
try {
    if ($a === 'student') { need('admin');
        q('INSERT INTO students(roll,name,class_id,phone,status) VALUES(?,?,?,?,?) ON CONFLICT(roll,class_id) DO UPDATE SET name=excluded.name, phone=excluded.phone, status=excluded.status', [$p['roll'], $p['name'], $p['class_id'], $p['phone'], $p['status']]);
    } elseif ($a === 'class') { need('admin');
        q('INSERT INTO classes(name,section,year) VALUES(?,?,?)', [$p['name'], $p['section'], $p['year']]);
    } elseif ($a === 'user') { need('admin');
        if (strlen($p['password']) < 6 || !in_array($p['role'], ['admin','teacher','accounts','student'], true)) back('Password needs 6+ characters.');
        if ($p['role'] === 'student' && !$p['student_id']) back('Choose which student this login is for.');
        add_user($p['name'], $p['username'], $p['password'], $p['role'], $p['student_id'] ?: null);
    } elseif ($a === 'subject') { need('admin');
        q('INSERT INTO subjects(title,class_id,teacher_id) VALUES(?,?,?)', [$p['title'], $p['class_id'], $p['teacher_id']]);
    } elseif ($a === 'notice') { need('admin');
        q('INSERT INTO notices(body) VALUES(?)', [$p['body']]);
    } elseif ($a === 'attendance' || $a === 'marks') { need('admin', 'teacher');
        $sub = array_column(my_subjects(), null, 'id')[$p['subject']] ?? null;
        if (!$sub) back('You cannot edit that subject.');
        if ($a === 'attendance' && $p['date'] > date('Y-m-d')) back('Date cannot be in the future.');
        foreach ($_POST['v'] ?? [] as $sid => $v) {
            if (!q('SELECT 1 FROM students WHERE id=? AND class_id=?', [$sid, $sub['class_id']])->fetch() || $v === '') continue;
            if ($a === 'attendance') {
                if (in_array($v, ['Present','Absent','Late','Leave'], true)) q('REPLACE INTO attendance VALUES(?,?,?,?)', [$sid, $sub['id'], $p['date'], $v]);
            } else {
                if (!is_numeric($v) || $v < 0 || $v > 100) back('Marks must be between 0 and 100.');
                q('REPLACE INTO marks VALUES(?,?,?,?)', [$sid, $sub['id'], $p['exam'], $v]);
            }
        }
    } elseif ($a === 'invoice') { need('admin', 'accounts');
        if ((int)$p['amount'] <= 0) back('Amount must be positive.');
        q('INSERT INTO fees(student_id,term,amount) VALUES(?,?,?)', [$p['student_id'], $p['term'], (int)$p['amount']]);
    } elseif ($a === 'pay') { need('admin', 'accounts');
        $pay = (int)$p['pay'];
        if ($pay <= 0 || !q('UPDATE fees SET paid=paid+? WHERE id=? AND paid+?<=amount', [$pay, $p['id'], $pay])->rowCount()) back('Payment must be positive and not more than the due.');
    } else back('Unknown action.');
} catch (PDOException $x) { back('Not saved. That record may already exist.'); }
q('INSERT INTO logs(body) VALUES(?)', [$me['username'] . ": $a saved"]);
back('Saved.');
