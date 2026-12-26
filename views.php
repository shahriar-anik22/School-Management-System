<?php
function form($a, $cls = 'row') { return "<form method='post' class='$cls'><input type='hidden' name='csrf' value='{$_SESSION['csrf']}'><input type='hidden' name='action' value='$a'>"; }
function field($n, $ph, $type = 'text') { return "<input name='$n' type='$type' placeholder='$ph' required>"; }
function select($n, $rows, $picked = '') { $h = "<select name='$n'>"; foreach ($rows as $r) { $v = is_array($r) ? $r['id'] : $r; $h .= "<option value='" . e($v) . "'" . ((string)$v === (string)$picked ? ' selected' : '') . '>' . e(is_array($r) ? $r['label'] : $r) . '</option>'; } return "$h</select>"; }
function table($heads, $rows) { $h = '<div class="scroll"><table><tr>'; foreach ($heads as $x) $h .= "<th>$x</th>"; $h .= '</tr>'; foreach ($rows as $r) { $h .= '<tr>'; foreach ($r as $c) $h .= '<td>' . e($c) . '</td>'; $h .= '</tr>'; } return $h . '</table></div>'; }
function gpa($s) { foreach ([80=>5, 70=>4, 60=>3.5, 50=>3, 40=>2, 33=>1] as $min => $g) if ($s >= $min) return $g; return 0; }
$msg = $_SESSION['msg'] ?? ''; unset($_SESSION['msg']);
?>
<!DOCTYPE html>
<html lang="en">
<head><meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>School Management System</title><link rel="stylesheet" href="style.css"></head>
<body>
<?php if ($me): ?><header><b>School Manager</b><nav><?php foreach ($access[$role] as $n): ?><a class="<?= $n === $page ? 'on' : '' ?>" href="?page=<?= $n ?>"><?= ucfirst($n) ?></a><?php endforeach; ?></nav><?= form('logout') ?><button>Log out</button></form></header><?php endif; ?>
<main>
<?php if ($msg): ?><p class="msg"><?= e($msg) ?></p><?php endif; ?>
<?php if (!$me): ?>
<?= form('login', 'login') ?><h2>School Manager</h2><?= field('username', 'Username') . field('password', 'Password', 'password') ?><button>Log in</button></form>
<?php else: ?><h2><?= ucfirst($page) ?></h2>
<?php if ($page === 'dashboard'):
    $count = fn($sql) => q($sql)->fetchColumn();
    if ($role !== 'student'): ?><div class="stats">
<div>Students<b><?= $count("SELECT COUNT(*) FROM students WHERE status='Active'") ?></b></div>
<div>Teachers<b><?= $count("SELECT COUNT(*) FROM users WHERE role='teacher'") ?></b></div>
<div>Present today<b><?= $count("SELECT COUNT(DISTINCT student_id) FROM attendance WHERE status IN('Present','Late') AND date='" . date('Y-m-d') . "'") ?></b></div>
<div>Fees due<b>৳<?= $count('SELECT COALESCE(SUM(amount-paid),0) FROM fees') ?></b></div></div><?php endif; ?>
<h3>Notices</h3><?= table(['Notice'], q('SELECT body FROM notices ORDER BY id DESC LIMIT 5')->fetchAll()) ?>
<?php if ($role === 'admin') echo form('notice') . field('body', 'Write a notice') . '<button>Post notice</button></form><h3>Recent changes</h3>' . table(['Change', 'Time (UTC)'], q('SELECT body,at FROM logs ORDER BY id DESC LIMIT 5')->fetchAll()); ?>

<?php elseif ($page === 'students'): ?>
<?= form('student') . field('roll', 'Roll') . field('name', 'Name') . select('class_id', classes()) ?><input name="phone" placeholder="Guardian phone"><?= select('status', ['Active', 'Inactive']) ?><button>Save student</button></form>
<p class="muted">To edit, enter the same roll and class again.</p><input class="search" placeholder="Search">
<?= table(['Roll', 'Name', 'Class', 'Section', 'Phone', 'Status'], q('SELECT roll,s.name,c.name cn,section,phone,status FROM students s JOIN classes c ON c.id=class_id ORDER BY c.id, CAST(roll AS INTEGER)')->fetchAll()) ?>

<?php elseif ($page === 'setup'): ?>
<h3>Add class</h3><?= form('class') . field('name', 'Class') . field('section', 'Section') . field('year', 'Academic year') ?><button>Add class</button></form>
<h3>Add user</h3><?= form('user') . field('name', 'Full name') . field('username', 'Username') . field('password', 'Password', 'password') . select('role', ['teacher', 'accounts', 'student', 'admin']) . select('student_id', array_merge([['id' => '', 'label' => 'Student (for student login)']], students())) ?><button>Add user</button></form>
<h3>Add subject</h3><?= form('subject') . field('title', 'Subject') . select('class_id', classes()) . select('teacher_id', q("SELECT id,name label FROM users WHERE role='teacher'")->fetchAll()) ?><button>Add subject</button></form>
<?= table(['Subject', 'Class', 'Teacher'], q('SELECT title, c.name||" "||section, u.name FROM subjects s JOIN classes c ON c.id=class_id JOIN users u ON u.id=teacher_id')->fetchAll()) ?>

<?php elseif ($page === 'attendance' || $page === 'marks'):
    $subs = my_subjects(); $sid = $_GET['subject'] ?? ($subs[0]['id'] ?? 0);
    $sub = array_column($subs, null, 'id')[$sid] ?? null;
    $key = $page === 'attendance' ? ($_GET['date'] ?? date('Y-m-d')) : ($_GET['exam'] ?? 'Midterm'); ?>
<form class="row"><input type="hidden" name="page" value="<?= $page ?>"><?= select('subject', $subs, $sid) ?>
<?= $page === 'attendance' ? '<input type="date" name="date" max="' . date('Y-m-d') . '" value="' . e($key) . '">' : select('exam', ['Midterm', 'Final'], $key) ?><button>Load</button></form>
<?php if ($sub):
    echo form($page, 'sheet') . "<input type='hidden' name='subject' value='" . e($sid) . "'><input type='hidden' name='" . ($page === 'attendance' ? 'date' : 'exam') . "' value='" . e($key) . "'>";
    if ($page === 'attendance') echo '<button type="button" id="allPresent">Mark all present</button>';
    foreach (q("SELECT * FROM students WHERE class_id=? AND status='Active' ORDER BY CAST(roll AS INTEGER)", [$sub['class_id']]) as $s):
        $old = $page === 'attendance' ? q('SELECT status FROM attendance WHERE student_id=? AND subject_id=? AND date=?', [$s['id'], $sid, $key])->fetchColumn() : q('SELECT score FROM marks WHERE student_id=? AND subject_id=? AND exam=?', [$s['id'], $sid, $key])->fetchColumn(); ?>
<label class="line"><span><?= e($s['roll'] . '. ' . $s['name']) ?></span><?= $page === 'attendance' ? select("v[{$s['id']}]", ['Present', 'Absent', 'Late', 'Leave'], $old ?: 'Present') : "<input type='number' name='v[{$s['id']}]' min='0' max='100' step='0.01' value='" . e($old === false ? '' : $old) . "'>" ?></label>
<?php endforeach; echo '<button>Save</button></form>'; else: ?><p class="muted">No subjects assigned yet.</p><?php endif; ?>

<?php elseif ($page === 'results'):
    $exam = $_GET['exam'] ?? 'Midterm';
    echo "<form class='row'><input type='hidden' name='page' value='results'>" . select('exam', ['Midterm', 'Final'], $exam) . '<button>Show</button><button type="button" id="print">Print</button></form>';
    $where = $role === 'student' ? 's.id=' . (int)$me['student_id'] : '1';
    if ($role === 'teacher') $where = 's.class_id IN (SELECT class_id FROM subjects WHERE teacher_id=' . (int)$me['id'] . ')';
    $rows = [];
    foreach (q("SELECT s.*, c.name cn, section FROM students s JOIN classes c ON c.id=class_id WHERE $where ORDER BY c.id, CAST(roll AS INTEGER)") as $s) {
        $m = q('SELECT score FROM marks WHERE student_id=? AND exam=?', [$s['id'], $exam])->fetchAll(PDO::FETCH_COLUMN);
        $need = q('SELECT COUNT(*) FROM subjects WHERE class_id=?', [$s['class_id']])->fetchColumn();
        $points = array_map('gpa', $m);
        $att = q("SELECT ROUND(100.0*SUM(status!='Absent')/COUNT(*),1) FROM attendance WHERE student_id=?", [$s['id']])->fetchColumn();
        $rows[] = [$s['roll'], $s['name'], $s['cn'] . ' ' . $s['section'], array_sum($m), !$m || count($m) < $need ? 'Incomplete' : (min($points) == 0 ? '0.00 (Fail)' : number_format(array_sum($points) / $need, 2)), $att === null ? '-' : "$att%"];
    }
    echo table(['Roll', 'Name', 'Class', 'Total', 'GPA', 'Attendance'], $rows); ?>

<?php elseif ($page === 'fees'):
    if ($role !== 'student') echo form('invoice') . select('student_id', students()) . field('term', 'Month or term') . field('amount', 'Amount', 'number') . '<button>Create invoice</button></form><input class="search" placeholder="Search">';
    $fees = q('SELECT f.*, s.name, roll FROM fees f JOIN students s ON s.id=student_id' . ($role === 'student' ? ' WHERE s.id=' . (int)$me['student_id'] : '') . ' ORDER BY f.id DESC')->fetchAll();
    echo '<div class="scroll"><table><tr><th>Receipt</th><th>Student</th><th>Term</th><th>Amount</th><th>Paid</th><th>Due</th><th></th></tr>';
    foreach ($fees as $f) { $due = $f['amount'] - $f['paid'];
        echo "<tr><td>#{$f['id']}</td><td>" . e("{$f['name']} ({$f['roll']})") . '</td><td>' . e($f['term']) . "</td><td>{$f['amount']}</td><td>{$f['paid']}</td><td>$due</td><td>" . ($due && $role !== 'student' ? form('pay') . "<input type='hidden' name='id' value='{$f['id']}'><input type='number' name='pay' min='1' max='$due' required><button>Pay</button></form>" : '') . '</td></tr>'; }
    echo '</table></div>';
endif; endif; ?>
</main><script src="script.js"></script></body></html>
