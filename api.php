<?php
ini_set('display_errors', '0');
session_start(['cookie_httponly' => true, 'cookie_samesite' => 'Strict']);
header('Content-Type: application/json');

function out($data, $code = 200) { http_response_code($code); echo json_encode($data); exit; }
function fail($msg, $code = 400) { out(['error' => $msg], $code); }
function q($sql, $args = []) { global $pdo; $s = $pdo->prepare($sql); $s->execute($args); return $s; }
function need($in, $keys) {
    $v = [];
    foreach ($keys as $k) {
        $v[$k] = trim((string)($in[$k] ?? ''));
        if ($v[$k] === '') fail("Fill in $k.");
    }
    return $v;
}
function only($role) { global $user; if ($user['role'] !== $role) fail('Not allowed.', 403); }
function addlog($action, $text, $student = null, $item = null) { global $user;
    q('INSERT INTO activity_logs (user_id,student_id,clearance_item_id,action,details,logged_at) VALUES (?,?,?,?,?,NOW())',
      [$user['user_id'], $student, $item, $action, $text]); }

try {
    require 'config.php';
    $r = $_GET['r'] ?? '';
    $method = $_SERVER['REQUEST_METHOD'];
    // JSON only, so other websites cannot post forms to this API
    if ($method !== 'GET' && stripos($_SERVER['CONTENT_TYPE'] ?? '', 'application/json') !== 0) fail('JSON required.', 415);
    $in = json_decode(file_get_contents('php://input'), true) ?: [];
    $select = 'SELECT * FROM users WHERE ';
    if ($r === 'login' && $method === 'POST') {
        $v = need($in, ['username', 'password']);
        $u = q($select . 'username=?', [$v['username']])->fetch();
        if (!$u || !$u['is_active'] || !password_verify($v['password'], $u['password_hash'])) fail('Wrong username or password.', 401);
        session_regenerate_id(true);
        $_SESSION['id'] = $u['user_id'];
        unset($u['password_hash']);
        out($u);
    }
    if ($r === 'logout' && $method === 'POST') { session_destroy(); out(['ok' => true]); }
    $user = q($select . 'user_id=? AND is_active=1', [$_SESSION['id'] ?? 0])->fetch();
    if (!$user) fail('Please log in.', 401);
    $role = $user['role'];
    if ($r === 'me') { unset($user['password_hash']); out($user); }

    // Clearance items the logged-in role may see (BR-01, BR-02)
    $items = function ($student = null) use ($role, $user) {
        [$where, $args] = [[], []];
        if ($role === 'student') { $where[] = 's.user_id=?'; $args[] = $user['user_id']; }
        if ($role === 'staff') { $where[] = 'r.office_id=?'; $args[] = $user['office_id']; }
        if ($student !== null) { $where[] = 's.student_id=?'; $args[] = $student; }
        $w = $where ? 'WHERE ' . implode(' AND ', $where) : '';
        return q("SELECT i.*, r.title, o.office_name, c.school_year, c.semester, s.student_id, s.student_number, s.full_name, s.course, s.section
            FROM clearance_items i JOIN clearances c USING (clearance_id) JOIN students s ON s.student_id=c.student_id
            JOIN requirements r USING (requirement_id) JOIN offices o ON o.office_id=r.office_id $w ORDER BY c.clearance_id DESC, o.office_name", $args)->fetchAll();
    };
    $students = function () use ($role, $user) {
        if ($role === 'administrator') return q('SELECT * FROM students')->fetchAll();
        if ($role === 'student') return q('SELECT * FROM students WHERE user_id=?', [$user['user_id']])->fetchAll();
        return q('SELECT DISTINCT s.* FROM students s JOIN clearances c USING (student_id) JOIN clearance_items i USING (clearance_id)
            JOIN requirements r USING (requirement_id) WHERE r.office_id=?', [$user['office_id']])->fetchAll();
    };
    $id = (int)($_GET['id'] ?? 0);

    if ($r === 'data' && $method === 'GET') {
        $db = ['items' => $items(), 'students' => $students()];
        if ($role === 'staff') $db['requirements'] = q('SELECT * FROM requirements WHERE office_id=?', [$user['office_id']])->fetchAll();
        if ($role === 'administrator') {
            $db['offices'] = q('SELECT * FROM offices WHERE is_archived=0 ORDER BY office_name')->fetchAll();
            $db['requirements'] = q('SELECT r.* FROM requirements r JOIN offices o USING (office_id) WHERE o.is_archived=0')->fetchAll();
            $db['staff'] = q("SELECT user_id,username,full_name,office_id,is_active FROM users WHERE role='staff'")->fetchAll();
            $db['logs'] = q("SELECT l.logged_at,u.full_name,l.action,l.details,CONCAT(s.full_name,' (',s.student_number,')') AS student FROM activity_logs l JOIN users u USING (user_id) LEFT JOIN students s USING (student_id) ORDER BY activity_log_id DESC")->fetchAll();
        }
        out($db);
    }
    if ($r === 'students' && $method === 'GET') {
        $list = $students();
        if (!$id) out($list);
        foreach ($list as $s) if ((int)$s['student_id'] === $id) out($s);
        fail('Record not found.', 404);
    }
    if ($r === 'clearance' && $method === 'GET') {
        if (!$id) fail('Add a student ID to the address.');
        $list = $items($id);
        if (!$list) fail('Record not found.', 404);
        out($list);
    }
    if ($r === 'clearance' && $method === 'PUT') { $r = 'review'; $in['clearance_item_id'] = $id; }
    if ($r === 'reports' && $method === 'GET') {
        only('administrator');
        $all = $items();
        $byClearance = [];
        foreach ($all as $i) $byClearance[$i['clearance_id']][] = $i['status'];
        $count = ['completed' => 0, 'pending' => 0, 'rejected' => 0];
        foreach ($byClearance as $st)
            $count[in_array('rejected', $st) ? 'rejected' : (in_array('pending', $st) ? 'pending' : 'completed')]++;
        out(['counts' => $count, 'outstanding' => array_values(array_filter($all, fn($i) => $i['status'] !== 'approved'))]);
    }
    if ($r === 'review' && $method === 'PUT') {
        only('staff');
        $v = need($in, ['clearance_item_id', 'status']);
        $remarks = trim($in['remarks'] ?? '');
        if (!in_array($v['status'], ['pending', 'approved', 'rejected'], true)) fail('Invalid status.');
        if ($v['status'] !== 'approved' && $remarks === '') fail('Add remarks to explain what is missing.');
        $i = q('SELECT i.status, r.title, s.student_id, s.full_name, s.student_number FROM clearance_items i JOIN requirements r USING (requirement_id) JOIN clearances c USING (clearance_id) JOIN students s USING (student_id)
            WHERE i.clearance_item_id=? AND r.office_id=?', [$v['clearance_item_id'], $user['office_id']])->fetch();
        if (!$i) fail('This record is not in your office.', 403);
        if ($v['status'] === 'approved') $remarks = '';
        q('UPDATE clearance_items SET status=?, remarks=?, updated_at=NOW() WHERE clearance_item_id=?', [$v['status'], $remarks, $v['clearance_item_id']]);
        addlog('updated', "{$i['full_name']} ({$i['student_number']}), {$i['title']}: {$i['status']} to {$v['status']}", $i['student_id'], $v['clearance_item_id']);
        out(['ok' => true]);
    }
    only('administrator');
    if ($r === 'issue' && $method === 'POST') {
        $v = need($in, ['student_id', 'school_year', 'semester']);
        if (!preg_match('/^(20\d\d)-(20\d\d)$/', $v['school_year'], $m) || $m[2] - $m[1] !== 1) fail('School year must look like 2026-2027.');
        if (!in_array($v['semester'], ['1st Semester', '2nd Semester', 'Summer'], true)) fail('Invalid semester.');
        $pdo->beginTransaction();
        q('INSERT INTO clearances (student_id,school_year,semester,issued_on) VALUES (?,?,?,CURDATE())', array_values($v));
        $cid = $pdo->lastInsertId();
        if (!q('INSERT INTO clearance_items (clearance_id,requirement_id) SELECT ?,r.requirement_id FROM requirements r JOIN offices o USING (office_id) WHERE o.is_archived=0', [$cid])->rowCount())
            fail('Add a requirement first.');
        addlog('created', "Issued clearance: {$v['school_year']}, {$v['semester']}", $v['student_id']);
        $pdo->commit();
        out(['ok' => true]);
    }
    // resource => [table, key, columns]
    $map = ['students' => ['students', 'student_id', ['student_number', 'full_name', 'course', 'section']],
            'offices' => ['offices', 'office_id', ['office_name', 'description']],
            'requirements' => ['requirements', 'requirement_id', ['office_id', 'title', 'description']],
            'staff' => ['users', 'user_id', ['username', 'full_name', 'office_id', 'is_active']]];
    if (!isset($map[$r])) fail('Not found.', 404);
    [$table, $key, $cols] = $map[$r];
    $guard = $r === 'staff' ? " AND role='staff'" : '';
    $id = (int)($_GET['id'] ?? 0);
    $pdo->beginTransaction();
    if ($method === 'DELETE') {
        $row = q("SELECT * FROM $table WHERE $key=?$guard", [$id])->fetch();
        if (!$row) fail('Record not found.', 404);
        if ($r === 'offices') {
            q('UPDATE users SET office_id=NULL, is_active=0 WHERE office_id=?', [$id]);
            if (q('SELECT 1 FROM clearance_items i JOIN requirements x USING (requirement_id) WHERE x.office_id=? LIMIT 1', [$id])->fetch()) {
                // keep approved history, drop what is no longer required
                q("DELETE i FROM clearance_items i JOIN requirements x USING (requirement_id) WHERE x.office_id=? AND i.status<>'approved'", [$id]);
                q('UPDATE offices SET is_archived=1 WHERE office_id=?', [$id]);
            } else {
                q('DELETE FROM requirements WHERE office_id=?', [$id]);
                q('DELETE FROM offices WHERE office_id=?', [$id]);
            }
        } else q("DELETE FROM $table WHERE $key=?$guard", [$id]);
        if ($r === 'students') q('DELETE FROM users WHERE user_id=?', [$row['user_id']]);
        addlog('deleted', "Deleted $r: " . ($row[$cols[1]] ?? $row[$cols[0]]));
    } else {
        if ($method !== 'POST' && $method !== 'PUT') fail('Not allowed.', 405);
        $v = need($in, array_diff($cols, ['description']));
        if (in_array('description', $cols)) $v['description'] = trim($in['description'] ?? '');
        $password = (string)($in['password'] ?? '');
        if ($method === 'POST' && in_array($r, ['students', 'staff']) && strlen($password) < 8) fail('Password needs at least 8 characters.');
        $text = ($method === 'PUT' ? 'Updated ' : 'Added ') . "$r: " . ($v['full_name'] ?? $v['office_name'] ?? $v['title']);
        if ($password !== '' && strlen($password) < 8) fail('Password needs at least 8 characters.');
        $old = $r === 'offices' && $method === 'POST' ? q('SELECT office_id FROM offices WHERE office_name=? AND is_archived=1', [$v['office_name']])->fetchColumn() : false;
        if ($old) q('UPDATE offices SET is_archived=0, description=? WHERE office_id=?', [$v['description'], $old]);
        elseif ($method === 'POST') {
            if ($r === 'staff') $v += ['role' => 'staff', 'password_hash' => password_hash($password, PASSWORD_DEFAULT)];
            if ($r === 'students') {
                q("INSERT INTO users (username,password_hash,role) VALUES (?,?,'student')", [$v['student_number'], password_hash($password, PASSWORD_DEFAULT)]);
                $v['user_id'] = $pdo->lastInsertId();
            }
            q("INSERT INTO $table (" . implode(',', array_keys($v)) . ') VALUES (' . implode(',', array_fill(0, count($v), '?')) . ')', array_values($v));
            $id = $pdo->lastInsertId();
        } else {
            $set = implode(',', array_map(fn($c) => "$c=?", array_keys($v)));
            q("UPDATE $table SET $set WHERE $key=?$guard", [...array_values($v), $id]);
            if ($password !== '' && $r === 'staff') q("UPDATE users SET password_hash=? WHERE user_id=? AND role='staff'", [password_hash($password, PASSWORD_DEFAULT), $id]);
            if ($password !== '' && $r === 'students') q('UPDATE users u JOIN students s USING (user_id) SET u.password_hash=? WHERE s.student_id=?', [password_hash($password, PASSWORD_DEFAULT), $id]);
            if ($r === 'students') q('UPDATE users u JOIN students s USING (user_id) SET u.username=s.student_number WHERE s.student_id=?', [$id]);
        }
        addlog($method === 'PUT' ? 'updated' : 'created', $text, $r === 'students' ? $id : null);
    }
    $pdo->commit();
    out(['ok' => true]);
} catch (PDOException $e) {
    error_log($e->getMessage());
    fail($e->getCode() === '23000' ? 'That record already exists or is in use.' : 'Database error.', 500);
}
