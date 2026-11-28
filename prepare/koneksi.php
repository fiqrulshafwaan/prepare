<?php
/**
 * Konfigurasi koneksi database MySQL (XAMPP).
 * Pastikan service Apache dan MySQL sudah dijalankan di XAMPP Control Panel.
 */

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'prepare';

// Nonaktifkan exception bawaan agar pesan error bisa ditampilkan dengan rapi
mysqli_report(MYSQLI_REPORT_OFF);

$conn = @new mysqli($db_host, $db_user, $db_pass, $db_name);

if ($conn->connect_errno) {
    http_response_code(500);
    $pesanError = htmlspecialchars($conn->connect_error, ENT_QUOTES, 'UTF-8');
    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Koneksi Database Gagal</title>
  <style>
    body { font-family: "Segoe UI", system-ui, sans-serif; background: #f8fafc; color: #0f172a; margin: 0; padding: 32px 16px; }
    .box { max-width: 560px; margin: 40px auto; background: #ffffff; border: 1px solid #e2e8f0; border-radius: 14px; padding: 28px; box-shadow: 0 4px 20px rgba(15, 23, 42, 0.05); }
    h1 { font-size: 1.25rem; margin: 0 0 10px; color: #1d4ed8; }
    p { line-height: 1.6; color: #475569; margin: 0 0 14px; }
    code { background: #eff6ff; color: #1d4ed8; padding: 2px 6px; border-radius: 6px; font-size: 0.9em; }
    ol { color: #334155; line-height: 1.7; padding-left: 20px; margin: 0; }
  </style>
</head>
<body>
  <div class="box">
    <h1>Database Belum Terhubung</h1>
    <p>Website tidak dapat terhubung ke database <code>{$db_name}</code> (Error: {$pesanError}).</p>
    <ol>
      <li>Pastikan <strong>MySQL</strong> sudah aktif (Start) di XAMPP Control Panel.</li>
      <li>Buka <code>http://localhost/phpmyadmin</code> dan buat database bernama <code>{$db_name}</code>.</li>
      <li>Import file <code>database.sql</code> yang ada di folder project ini.</li>
    </ol>
  </div>
</body>
</html>
HTML;
    exit;
}

$conn->set_charset('utf8mb4');
