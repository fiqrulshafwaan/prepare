<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helpers.php';

start_app_session();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (empty($_POST) && empty($_FILES) && isset($_SERVER['CONTENT_LENGTH']) && (int) $_SERVER['CONTENT_LENGTH'] > 0) {
        set_flash('error', 'Ukuran file yang dikirim terlalu besar untuk diproses server.');
        header('Location: pendaftaran.php');
        exit;
    }

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Sesi formulir tidak valid atau kedaluwarsa. Silakan coba lagi.');
        header('Location: pendaftaran.php');
        exit;
    }

    $namaLengkap = trim((string) ($_POST['nama_lengkap'] ?? ''));
    $ttl = trim((string) ($_POST['ttl'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));

    set_old_input([
        'nama_lengkap' => $namaLengkap,
        'ttl' => $ttl,
        'email' => $email,
    ]);

    $errors = [];

    if ($namaLengkap === '') {
        $errors[] = 'Nama lengkap wajib diisi.';
    } elseif (mb_strlen($namaLengkap, 'UTF-8') > 120) {
        $errors[] = 'Nama lengkap maksimal 120 karakter.';
    }

    if ($ttl === '') {
        $errors[] = 'Tempat, tanggal lahir (TTL) wajib diisi.';
    } elseif (mb_strlen($ttl, 'UTF-8') > 150) {
        $errors[] = 'TTL maksimal 150 karakter.';
    }

    if ($email === '') {
        $errors[] = 'Email wajib diisi.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || mb_strlen($email, 'UTF-8') > 150) {
        $errors[] = 'Format email tidak valid.';
    }

    if (!empty($errors)) {
        set_flash('error', implode(' ', $errors));
        header('Location: pendaftaran.php');
        exit;
    }

    $upload = save_ml_screenshot($_FILES['screenshot_ml'] ?? []);
    if (!$upload['ok'] || $upload['filename'] === null) {
        set_flash('error', $upload['error'] ?? 'Gagal mengunggah screenshot akun ML.');
        header('Location: pendaftaran.php');
        exit;
    }

    $screenshotFile = $upload['filename'];
    $stmt = $conn->prepare('INSERT INTO pendaftar (nama_lengkap, ttl, email, screenshot_ml) VALUES (?, ?, ?, ?)');
    if (!$stmt) {
        delete_ml_screenshot($screenshotFile);
        set_flash('error', 'Gagal menyiapkan query database.');
        header('Location: pendaftaran.php');
        exit;
    }

    $stmt->bind_param('ssss', $namaLengkap, $ttl, $email, $screenshotFile);
    $executed = $stmt->execute();
    $stmt->close();

    if (!$executed) {
        delete_ml_screenshot($screenshotFile);
        set_flash('error', 'Gagal menyimpan data pendaftaran ke database.');
        header('Location: pendaftaran.php');
        exit;
    }

    // Hapus old_input setelah berhasil disimpan
    get_old_input();
    set_flash('success', 'Pendaftaran berhasil disimpan! Data Anda sudah tercatat di sistem.');
    header('Location: pendaftaran.php');
    exit;
}

$flash = get_flash();
$old = get_old_input();
$token = csrf_token();

render_header('Form Pendaftaran Esports', 'pendaftaran');
?>

<div class="form-wrapper">
  <div class="card form-card">
    <div class="card-accent"></div>
    <div class="card-body">
      <span class="badge-blue">Pendaftaran Resmi Esports</span>
      <h1 class="page-title">Formulir Pendaftaran Peserta</h1>
      <p class="page-subtitle">Lengkapi data diri dan unggah screenshot profil akun Mobile Legends Anda.</p>

      <?php if ($flash !== null): ?>
        <?php $alertClass = $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>
        <div class="alert <?= $alertClass ?>" role="alert">
          <div class="alert-content">
            <span><?= e($flash['message']) ?></span>
          </div>
        </div>
      <?php endif; ?>

      <form action="pendaftaran.php" method="POST" enctype="multipart/form-data" id="registrationForm">
        <input type="hidden" name="csrf_token" value="<?= e($token) ?>">

        <div class="form-group">
          <label for="nama_lengkap" class="form-label">
            Nama Lengkap <span class="required-mark">*</span>
          </label>
          <input
            type="text"
            id="nama_lengkap"
            name="nama_lengkap"
            class="form-control"
            placeholder="Contoh: Budi Santoso"
            maxlength="120"
            value="<?= e((string) ($old['nama_lengkap'] ?? '')) ?>"
            required
          >
        </div>

        <div class="form-group">
          <label for="ttl" class="form-label">
            Tempat, Tanggal Lahir (TTL) <span class="required-mark">*</span>
          </label>
          <input
            type="text"
            id="ttl"
            name="ttl"
            class="form-control"
            placeholder="Contoh: Jakarta, 17 Agustus 2005"
            maxlength="150"
            value="<?= e((string) ($old['ttl'] ?? '')) ?>"
            required
          >
          <p class="form-hint">Tuliskan kota kelahiran dan tanggal lahir Anda.</p>
        </div>

        <div class="form-group">
          <label for="email" class="form-label">
            Alamat Email <span class="required-mark">*</span>
          </label>
          <input
            type="email"
            id="email"
            name="email"
            class="form-control"
            placeholder="Contoh: budi.esports@gmail.com"
            maxlength="150"
            value="<?= e((string) ($old['email'] ?? '')) ?>"
            required
          >
        </div>

        <div class="form-group">
          <label for="screenshot_ml" class="form-label">
            Screenshot Akun Mobile Legends (SS Akun ML) <span class="required-mark">*</span>
          </label>

          <div class="upload-zone" id="uploadZone">
            <input
              type="file"
              id="screenshot_ml"
              name="screenshot_ml"
              class="upload-input"
              accept="image/jpeg,image/png,image/webp"
              required
            >
            <div class="upload-icon" aria-hidden="true">
              <svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/>
                <polyline points="17 8 12 3 7 8"/>
                <line x1="12" y1="3" x2="12" y2="15"/>
              </svg>
            </div>
            <p class="upload-title"><span>Klik untuk pilih gambar</span> atau seret ke sini</p>
            <p class="upload-sub">Format JPG, PNG, atau WEBP (Maksimal 5 MB)</p>
          </div>

          <div class="upload-preview" id="uploadPreview">
            <img id="previewImage" src="" alt="Preview Screenshot Akun ML">
            <div class="preview-meta">
              <span class="preview-name" id="previewName"></span>
              <button type="button" class="btn btn-sm btn-outline" id="clearFileBtn">Ganti Gambar</button>
            </div>
          </div>
        </div>

        <button type="submit" class="btn btn-primary btn-block">
          Daftar Sekarang
        </button>
      </form>
    </div>
  </div>
</div>

<script>
(function () {
  var fileInput = document.getElementById('screenshot_ml');
  var uploadZone = document.getElementById('uploadZone');
  var previewBox = document.getElementById('uploadPreview');
  var previewImg = document.getElementById('previewImage');
  var previewName = document.getElementById('previewName');
  var clearBtn = document.getElementById('clearFileBtn');

  function formatBytes(bytes) {
    if (bytes < 1024) return bytes + ' B';
    if (bytes < 1024 * 1024) return (bytes / 1024).toFixed(1) + ' KB';
    return (bytes / (1024 * 1024)).toFixed(2) + ' MB';
  }

  function resetPreview() {
    fileInput.value = '';
    previewImg.removeAttribute('src');
    previewName.textContent = '';
    previewBox.classList.remove('is-visible');
    uploadZone.style.display = 'block';
  }

  function showPreview(file) {
    if (!file) {
      resetPreview();
      return;
    }

    var allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
    if (allowedTypes.indexOf(file.type) === -1) {
      alert('Format gambar harus JPG, PNG, atau WEBP.');
      resetPreview();
      return;
    }

    if (file.size > 5 * 1024 * 1024) {
      alert('Ukuran gambar maksimal 5 MB.');
      resetPreview();
      return;
    }

    var reader = new FileReader();
    reader.onload = function (e) {
      previewImg.src = e.target.result;
      previewName.textContent = file.name + ' (' + formatBytes(file.size) + ')';
      previewBox.classList.add('is-visible');
      uploadZone.style.display = 'none';
    };
    reader.readAsDataURL(file);
  }

  fileInput.addEventListener('change', function () {
    showPreview(this.files && this.files[0] ? this.files[0] : null);
  });

  clearBtn.addEventListener('click', function () {
    resetPreview();
    fileInput.click();
  });

  uploadZone.addEventListener('dragover', function (e) {
    e.preventDefault();
    uploadZone.classList.add('is-dragover');
  });

  uploadZone.addEventListener('dragleave', function () {
    uploadZone.classList.remove('is-dragover');
  });

  uploadZone.addEventListener('drop', function (e) {
    e.preventDefault();
    uploadZone.classList.remove('is-dragover');
    if (e.dataTransfer && e.dataTransfer.files && e.dataTransfer.files.length > 0) {
      fileInput.files = e.dataTransfer.files;
      showPreview(e.dataTransfer.files[0]);
    }
  });
})();
</script>

<?php render_footer(); ?>
