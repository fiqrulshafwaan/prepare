<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

$conn = new mysqli('localhost', 'root', '', 'db_esports');
if ($conn->connect_error) {
    echo 'CONN ERROR: ' . $conn->connect_error . PHP_EOL;
    exit;
}
echo 'DB connection: OK' . PHP_EOL;

// Test INSERT
$stmt = $conn->prepare('INSERT INTO pendaftar (nama_lengkap, ttl, email, screenshot_ml) VALUES (?, ?, ?, ?)');
echo 'prepare: ' . ($stmt ? 'OK' : 'FAIL: ' . $conn->error) . PHP_EOL;

if ($stmt) {
    $a = 'Test';
    $b = 'Kota, 1 Jan 2000';
    $c = 'test@test.com';
    $d = 'test.png';
    $stmt->bind_param('ssss', $a, $b, $c, $d);
    $ok = $stmt->execute();
    echo 'execute: ' . ($ok ? 'OK (insert_id=' . $stmt->insert_id . ')' : 'FAIL: ' . $stmt->error) . PHP_EOL;
    if ($ok) {
        $id = $stmt->insert_id;
        $stmt->close();
        $conn->query('DELETE FROM pendaftar WHERE id=' . $id);
        echo 'cleanup: OK' . PHP_EOL;
    } else {
        $stmt->close();
    }
}

// Check session config
echo PHP_EOL . '-- PHP session / upload config --' . PHP_EOL;
echo 'session.save_path = ' . ini_get('session.save_path') . PHP_EOL;
echo 'session.gc_maxlifetime = ' . ini_get('session.gc_maxlifetime') . PHP_EOL;
echo 'upload_max_filesize = ' . ini_get('upload_max_filesize') . PHP_EOL;
echo 'post_max_size = ' . ini_get('post_max_size') . PHP_EOL;

// Test session CSRF token simulation
session_start();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
echo 'csrf_token in session: ' . (isset($_SESSION['csrf_token']) ? 'SET (' . strlen($_SESSION['csrf_token']) . ' chars)' : 'NOT SET') . PHP_EOL;
