<?php
/**
 * Kumpulan fungsi bantu (session, CSRF, validasi upload, flash message, dan layout).
 * Kompatibel dengan PHP 7.3+.
 */

function start_app_session(): void
{
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
}

function e(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
}

function csrf_token(): string
{
    start_app_session();
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token(?string $token): bool
{
    start_app_session();
    if (empty($_SESSION['csrf_token']) || $token === null || $token === '') {
        return false;
    }
    return hash_equals($_SESSION['csrf_token'], $token);
}

function set_flash(string $type, string $message): void
{
    start_app_session();
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

function get_flash(): ?array
{
    start_app_session();
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

function set_old_input(array $data): void
{
    start_app_session();
    $_SESSION['old_input'] = $data;
}

function get_old_input(): array
{
    start_app_session();
    $old = isset($_SESSION['old_input']) && is_array($_SESSION['old_input'])
        ? $_SESSION['old_input']
        : [];
    unset($_SESSION['old_input']);
    return $old;
}

function upload_dir_path(): string
{
    return __DIR__ . DIRECTORY_SEPARATOR . 'uploads';
}

/**
 * Validasi dan simpan file screenshot akun ML ke folder uploads/.
 *
 * @param array $file Elemen dari $_FILES['screenshot_ml']
 * @return array{ok: bool, filename: ?string, error: ?string}
 */
function save_ml_screenshot(array $file): array
{
    $errorCode = isset($file['error']) ? (int) $file['error'] : UPLOAD_ERR_NO_FILE;

    if ($errorCode === UPLOAD_ERR_NO_FILE) {
        return ['ok' => false, 'filename' => null, 'error' => 'Screenshot akun ML wajib diunggah.'];
    }
    if ($errorCode === UPLOAD_ERR_INI_SIZE || $errorCode === UPLOAD_ERR_FORM_SIZE) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran file terlalu besar. Maksimal 5 MB.'];
    }
    if ($errorCode !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'filename' => null, 'error' => 'Terjadi kesalahan saat mengunggah file (kode: ' . $errorCode . ').'];
    }

    $tmpName = isset($file['tmp_name']) ? (string) $file['tmp_name'] : '';
    $fileSize = isset($file['size']) ? (int) $file['size'] : 0;

    if ($tmpName === '' || !is_uploaded_file($tmpName)) {
        return ['ok' => false, 'filename' => null, 'error' => 'File upload tidak valid.'];
    }

    $maxBytes = 5 * 1024 * 1024; // 5 MB
    if ($fileSize <= 0 || $fileSize > $maxBytes) {
        return ['ok' => false, 'filename' => null, 'error' => 'Ukuran gambar harus di bawah 5 MB.'];
    }

    $allowedMimes = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
    ];

    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = $finfo ? finfo_file($finfo, $tmpName) : false;
    if ($finfo) {
        finfo_close($finfo);
    }

    if (!$mime || !isset($allowedMimes[$mime])) {
        return ['ok' => false, 'filename' => null, 'error' => 'Format gambar harus JPG, PNG, atau WEBP.'];
    }

    if (@getimagesize($tmpName) === false) {
        return ['ok' => false, 'filename' => null, 'error' => 'File yang diunggah bukan gambar yang valid.'];
    }

    $uploadDir = upload_dir_path();
    if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal membuat folder penyimpanan gambar.'];
    }

    $filename = 'ml_' . date('Ymd_His') . '_' . bin2hex(random_bytes(6)) . '.' . $allowedMimes[$mime];
    $destination = $uploadDir . DIRECTORY_SEPARATOR . $filename;

    if (!move_uploaded_file($tmpName, $destination)) {
        return ['ok' => false, 'filename' => null, 'error' => 'Gagal menyimpan file screenshot ke server.'];
    }

    return ['ok' => true, 'filename' => $filename, 'error' => null];
}

function delete_ml_screenshot(string $filename): void
{
    $safeName = basename($filename);
    if ($safeName === '' || $safeName === '.' || $safeName === '..') {
        return;
    }
    $path = upload_dir_path() . DIRECTORY_SEPARATOR . $safeName;
    if (is_file($path)) {
        @unlink($path);
    }
}

function format_tanggal_waktu(string $datetime): string
{
    $timestamp = strtotime($datetime);
    if ($timestamp === false) {
        return $datetime;
    }
    $bulan = [
        1 => 'Jan', 2 => 'Feb', 3 => 'Mar', 4 => 'Apr',
        5 => 'Mei', 6 => 'Jun', 7 => 'Jul', 8 => 'Agu',
        9 => 'Sep', 10 => 'Okt', 11 => 'Nov', 12 => 'Des',
    ];
    $m = (int) date('n', $timestamp);
    return date('d', $timestamp) . ' ' . ($bulan[$m] ?? date('M', $timestamp)) . ' ' . date('Y, H:i', $timestamp);
}

function render_header(string $pageTitle, string $activePage): void
{
    $safeTitle = e($pageTitle);
    $isForm = $activePage === 'pendaftaran';
    $isData = $activePage === 'data';
    $formClass = $isForm ? 'nav-link active' : 'nav-link';
    $dataClass = $isData ? 'nav-link active' : 'nav-link';
    $dataNavLink = $isData
        ? '<a href="data.php" class="' . $dataClass . '">Data Pendaftar</a>'
        : '';

    echo <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>{$safeTitle}</title>
  <link rel="stylesheet" href="assets/style.css">
</head>
<body>
  <header class="navbar">
    <div class="container navbar-inner">
      <a href="pendaftaran.php" class="brand">
        <span class="brand-icon" aria-hidden="true">
          <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
            <path d="M6 9H4.5a2.5 2.5 0 0 1 0-5H6"/>
            <path d="M18 9h1.5a2.5 2.5 0 0 0 0-5H18"/>
            <path d="M4 22h16"/>
            <path d="M10 14.66V17c0 .55-.47.98-.97 1.21C7.85 18.75 7 20.24 7 22"/>
            <path d="M14 14.66V17c0 .55.47.98.97 1.21C16.15 18.75 17 20.24 17 22"/>
            <path d="M18 2H6v7a6 6 0 0 0 12 0V2Z"/>
          </svg>
        </span>
        <span class="brand-text">
          <strong>Esports Reg</strong>
          <small>Mobile Legends</small>
        </span>
      </a>
      <nav class="nav-links" aria-label="Navigasi utama">
        <a href="pendaftaran.php" class="{$formClass}">Form Pendaftaran</a>
        {$dataNavLink}
      </nav>
    </div>
  </header>
  <main class="main-content">
    <div class="container">
HTML;
}

function render_footer(): void
{
    $year = date('Y');
    echo <<<HTML
    </div>
  </main>
  <footer class="footer">
    <div class="container">
      <p>&copy; {$year} Portal Pendaftaran Esports. Dibuat dengan PHP &amp; MySQL.</p>
    </div>
  </footer>
</body>
</html>
HTML;
}
