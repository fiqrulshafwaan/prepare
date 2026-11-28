<?php
require_once __DIR__ . '/koneksi.php';
require_once __DIR__ . '/helpers.php';

start_app_session();

/**
 * Hapus satu atau beberapa data pendaftar dari database beserta file screenshot-nya.
 *
 * @param mysqli $conn
 * @param int[]  $ids
 * @return int Jumlah baris yang berhasil dihapus
 */
function delete_registrations(mysqli $conn, array $ids): int
{
    $cleanIds = [];
    foreach ($ids as $id) {
        $intId = (int) $id;
        if ($intId > 0) {
            $cleanIds[$intId] = $intId;
        }
    }
    $cleanIds = array_values($cleanIds);

    if (empty($cleanIds)) {
        return 0;
    }

    $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
    $types = str_repeat('i', count($cleanIds));

    // Ambil nama file screenshot sebelum baris dihapus
    $screenshots = [];
    $selectStmt = $conn->prepare("SELECT screenshot_ml FROM pendaftar WHERE id IN ({$placeholders})");
    if ($selectStmt) {
        $selectStmt->bind_param($types, ...$cleanIds);
        if ($selectStmt->execute()) {
            $result = $selectStmt->get_result();
            if ($result) {
                while ($row = $result->fetch_assoc()) {
                    $screenshots[] = (string) $row['screenshot_ml'];
                }
            }
        }
        $selectStmt->close();
    }

    $deleteStmt = $conn->prepare("DELETE FROM pendaftar WHERE id IN ({$placeholders})");
    if (!$deleteStmt) {
        return 0;
    }

    $deleteStmt->bind_param($types, ...$cleanIds);
    $ok = $deleteStmt->execute();
    $affected = $ok ? (int) $deleteStmt->affected_rows : 0;
    $deleteStmt->close();

    if ($affected > 0) {
        foreach ($screenshots as $file) {
            delete_ml_screenshot($file);
        }
    }

    return $affected;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $searchRedirect = trim((string) ($_POST['q'] ?? ''));
    $redirectUrl = 'data.php' . ($searchRedirect !== '' ? '?q=' . urlencode($searchRedirect) : '');

    if (!verify_csrf_token($_POST['csrf_token'] ?? null)) {
        set_flash('error', 'Sesi tidak valid atau kedaluwarsa. Silakan muat ulang halaman.');
        header('Location: ' . $redirectUrl);
        exit;
    }

    $targetIds = [];
    if (isset($_POST['ids']) && is_array($_POST['ids'])) {
        $targetIds = $_POST['ids'];
    } elseif (isset($_POST['single_id'])) {
        $targetIds = [$_POST['single_id']];
    }

    $deletedCount = delete_registrations($conn, $targetIds);
    if ($deletedCount > 0) {
        set_flash('success', $deletedCount . ' data pendaftar berhasil dihapus dari database.');
    } else {
        set_flash('error', 'Tidak ada data yang dipilih atau gagal menghapus data.');
    }

    header('Location: ' . $redirectUrl);
    exit;
}

$q = trim((string) ($_GET['q'] ?? ''));

$totalAll = 0;
$countResult = $conn->query('SELECT COUNT(*) AS total FROM pendaftar');
if ($countResult) {
    $countRow = $countResult->fetch_assoc();
    $totalAll = (int) ($countRow['total'] ?? 0);
    $countResult->free();
}

$rows = [];
if ($q !== '') {
    $like = '%' . $q . '%';
    $stmt = $conn->prepare(
        'SELECT id, nama_lengkap, ttl, email, screenshot_ml, created_at
         FROM pendaftar
         WHERE nama_lengkap LIKE ? OR ttl LIKE ? OR email LIKE ?
         ORDER BY id DESC'
    );
    if ($stmt) {
        $stmt->bind_param('sss', $like, $like, $like);
        if ($stmt->execute()) {
            $res = $stmt->get_result();
            if ($res) {
                while ($row = $res->fetch_assoc()) {
                    $rows[] = $row;
                }
            }
        }
        $stmt->close();
    }
} else {
    $res = $conn->query(
        'SELECT id, nama_lengkap, ttl, email, screenshot_ml, created_at
         FROM pendaftar
         ORDER BY id DESC'
    );
    if ($res) {
        while ($row = $res->fetch_assoc()) {
            $rows[] = $row;
        }
        $res->free();
    }
}

$flash = get_flash();
$token = csrf_token();

render_header('Data Pendaftar Esports', 'data');
?>

<div class="data-header">
  <div class="data-header-title">
    <h1>Data Pendaftar Esports</h1>
    <p>Lihat semua data peserta yang sudah mendaftar dan kelola penghapusan data.</p>
  </div>
  <div class="data-actions">
    <span class="stat-pill">Total Pendaftar: <?= $totalAll ?></span>
    <a href="pendaftaran.php" class="btn btn-primary btn-sm">+ Tambah Pendaftar</a>
  </div>
</div>

<?php if ($flash !== null): ?>
  <?php $alertClass = $flash['type'] === 'success' ? 'alert-success' : 'alert-error'; ?>
  <div class="alert <?= $alertClass ?>" role="alert">
    <div class="alert-content">
      <span><?= e($flash['message']) ?></span>
    </div>
  </div>
<?php endif; ?>

<div class="card">
  <div class="toolbar">
    <form action="data.php" method="GET" class="search-form">
      <input
        type="text"
        name="q"
        class="form-control search-input"
        placeholder="Cari nama, TTL, atau email..."
        value="<?= e($q) ?>"
      >
      <button type="submit" class="btn btn-outline btn-sm">Cari</button>
      <?php if ($q !== ''): ?>
        <a href="data.php" class="btn btn-outline btn-sm">Reset</a>
      <?php endif; ?>
    </form>

    <div class="bulk-bar">
      <span class="selected-count" id="selectedCountBadge">0 dipilih</span>
      <button type="button" class="btn btn-danger btn-sm" id="bulkDeleteBtn" disabled>
        Hapus Terpilih
      </button>
    </div>
  </div>

  <?php if (empty($rows)): ?>
    <div class="empty-state">
      <div class="empty-icon" aria-hidden="true">
        <svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/>
          <circle cx="9" cy="7" r="4"/>
          <line x1="17" y1="8" x2="23" y2="8"/>
        </svg>
      </div>
      <?php if ($q !== ''): ?>
        <h3>Data tidak ditemukan</h3>
        <p>Tidak ada pendaftar yang cocok dengan kata kunci "<?= e($q) ?>".</p>
        <a href="data.php" class="btn btn-outline btn-sm">Tampilkan Semua Data</a>
      <?php else: ?>
        <h3>Belum ada data pendaftar</h3>
        <p>Data peserta yang mengisi formulir pendaftaran akan tampil otomatis di sini.</p>
        <a href="pendaftaran.php" class="btn btn-primary btn-sm">Isi Form Pendaftaran</a>
      <?php endif; ?>
    </div>
  <?php else: ?>
    <div class="table-responsive">
      <table class="data-table">
        <thead>
          <tr>
            <th class="col-check">
              <input type="checkbox" id="selectAllCheckbox" class="row-checkbox" title="Pilih semua">
            </th>
            <th>No</th>
            <th>Nama Lengkap</th>
            <th>TTL</th>
            <th>Email</th>
            <th>SS Akun ML</th>
            <th>Waktu Daftar</th>
            <th>Aksi</th>
          </tr>
        </thead>
        <tbody>
          <?php foreach ($rows as $index => $row): ?>
            <?php
              $rowId = (int) $row['id'];
              $nama = (string) $row['nama_lengkap'];
              $ttl = (string) $row['ttl'];
              $email = (string) $row['email'];
              $ssFile = basename((string) $row['screenshot_ml']);
              $ssUrl = 'uploads/' . rawurlencode($ssFile);
              $ssExists = $ssFile !== '' && is_file(upload_dir_path() . DIRECTORY_SEPARATOR . $ssFile);
            ?>
            <tr data-row-id="<?= $rowId ?>">
              <td class="col-check">
                <input
                  type="checkbox"
                  class="row-checkbox item-checkbox"
                  value="<?= $rowId ?>"
                  aria-label="Pilih <?= e($nama) ?>"
                >
              </td>
              <td><?= $index + 1 ?></td>
              <td class="participant-name"><?= e($nama) ?></td>
              <td><?= e($ttl) ?></td>
              <td class="participant-email"><?= e($email) ?></td>
              <td>
                <?php if ($ssExists): ?>
                  <button
                    type="button"
                    class="ss-thumb-btn js-preview-ss"
                    data-src="<?= e($ssUrl) ?>"
                    data-name="<?= e($nama) ?>"
                  >
                    <img src="<?= e($ssUrl) ?>" alt="SS <?= e($nama) ?>">
                    <span>Lihat SS</span>
                  </button>
                <?php else: ?>
                  <span class="time-text">File tidak ada</span>
                <?php endif; ?>
              </td>
              <td class="time-text"><?= e(format_tanggal_waktu((string) $row['created_at'])) ?></td>
              <td>
                <button
                  type="button"
                  class="btn btn-danger-soft btn-sm js-delete-one"
                  data-id="<?= $rowId ?>"
                  data-name="<?= e($nama) ?>"
                >
                  Hapus
                </button>
              </td>
            </tr>
          <?php endforeach; ?>
        </tbody>
      </table>
    </div>
  <?php endif; ?>
</div>

<!-- Form tersembunyi untuk submit penghapusan (satuan maupun terpilih) -->
<form action="data.php" method="POST" id="deleteSubmitForm">
  <input type="hidden" name="csrf_token" value="<?= e($token) ?>">
  <input type="hidden" name="q" value="<?= e($q) ?>">
  <div id="deleteIdsContainer"></div>
</form>

<!-- Modal Konfirmasi Hapus -->
<div class="modal-backdrop" id="deleteConfirmModal" role="dialog" aria-modal="true" aria-labelledby="deleteModalTitle">
  <div class="modal-box">
    <div class="modal-header">
      <h2 class="modal-title" id="deleteModalTitle">Konfirmasi Hapus Data</h2>
      <button type="button" class="modal-close" data-close-modal="deleteConfirmModal" aria-label="Tutup">&times;</button>
    </div>
    <p class="modal-text" id="deleteModalMessage">Apakah Anda yakin ingin menghapus data terpilih?</p>
    <div class="modal-actions">
      <button type="button" class="btn btn-outline btn-sm" data-close-modal="deleteConfirmModal">Batal</button>
      <button type="button" class="btn btn-danger btn-sm" id="confirmDeleteBtn">Ya, Hapus</button>
    </div>
  </div>
</div>

<!-- Modal Preview Screenshot ML -->
<div class="modal-backdrop" id="imagePreviewModal" role="dialog" aria-modal="true" aria-labelledby="imageModalTitle">
  <div class="modal-box modal-image">
    <div class="modal-header">
      <h2 class="modal-title" id="imageModalTitle">Screenshot Akun ML</h2>
      <button type="button" class="modal-close" data-close-modal="imagePreviewModal" aria-label="Tutup">&times;</button>
    </div>
    <img src="" alt="Screenshot Akun Mobile Legends" id="lightboxImg" class="lightbox-img">
  </div>
</div>

<script>
(function () {
  var selectAll = document.getElementById('selectAllCheckbox');
  var itemCheckboxes = Array.prototype.slice.call(document.querySelectorAll('.item-checkbox'));
  var bulkDeleteBtn = document.getElementById('bulkDeleteBtn');
  var selectedBadge = document.getElementById('selectedCountBadge');

  var deleteForm = document.getElementById('deleteSubmitForm');
  var deleteIdsContainer = document.getElementById('deleteIdsContainer');
  var deleteModal = document.getElementById('deleteConfirmModal');
  var deleteModalMsg = document.getElementById('deleteModalMessage');
  var confirmDeleteBtn = document.getElementById('confirmDeleteBtn');

  var imageModal = document.getElementById('imagePreviewModal');
  var imageModalTitle = document.getElementById('imageModalTitle');
  var lightboxImg = document.getElementById('lightboxImg');

  var pendingDeleteIds = [];

  function openModal(modal) {
    if (modal) modal.classList.add('is-open');
  }

  function closeModal(modal) {
    if (modal) modal.classList.remove('is-open');
  }

  function updateSelectionUI() {
    var checkedBoxes = itemCheckboxes.filter(function (cb) {
      return cb.checked;
    });

    itemCheckboxes.forEach(function (cb) {
      var tr = cb.closest('tr');
      if (tr) {
        tr.classList.toggle('is-selected', cb.checked);
      }
    });

    var count = checkedBoxes.length;
    if (bulkDeleteBtn) {
      bulkDeleteBtn.disabled = count === 0;
    }
    if (selectedBadge) {
      selectedBadge.textContent = count + ' dipilih';
      selectedBadge.classList.toggle('is-visible', count > 0);
    }
    if (selectAll && itemCheckboxes.length > 0) {
      selectAll.checked = count === itemCheckboxes.length;
      selectAll.indeterminate = count > 0 && count < itemCheckboxes.length;
    }
  }

  if (selectAll) {
    selectAll.addEventListener('change', function () {
      var checked = this.checked;
      itemCheckboxes.forEach(function (cb) {
        cb.checked = checked;
      });
      updateSelectionUI();
    });
  }

  itemCheckboxes.forEach(function (cb) {
    cb.addEventListener('change', updateSelectionUI);
  });

  if (bulkDeleteBtn) {
    bulkDeleteBtn.addEventListener('click', function () {
      pendingDeleteIds = itemCheckboxes
        .filter(function (cb) { return cb.checked; })
        .map(function (cb) { return cb.value; });

      if (pendingDeleteIds.length === 0) return;

      deleteModalMsg.textContent =
        'Apakah Anda yakin ingin menghapus ' + pendingDeleteIds.length +
        ' data pendaftar yang dipilih? Data dan file screenshot akan terhapus permanen dari database.';
      openModal(deleteModal);
    });
  }

  document.querySelectorAll('.js-delete-one').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var id = this.getAttribute('data-id');
      var name = this.getAttribute('data-name') || 'peserta ini';
      if (!id) return;

      pendingDeleteIds = [id];
      deleteModalMsg.textContent =
        'Apakah Anda yakin ingin menghapus data atas nama "' + name +
        '"? Data dan file screenshot akan terhapus permanen dari database.';
      openModal(deleteModal);
    });
  });

  if (confirmDeleteBtn) {
    confirmDeleteBtn.addEventListener('click', function () {
      if (pendingDeleteIds.length === 0) return;

      deleteIdsContainer.innerHTML = '';
      pendingDeleteIds.forEach(function (id) {
        var input = document.createElement('input');
        input.type = 'hidden';
        input.name = 'ids[]';
        input.value = id;
        deleteIdsContainer.appendChild(input);
      });

      deleteForm.submit();
    });
  }

  document.querySelectorAll('.js-preview-ss').forEach(function (btn) {
    btn.addEventListener('click', function () {
      var src = this.getAttribute('data-src');
      var name = this.getAttribute('data-name') || '';
      if (!src) return;

      imageModalTitle.textContent = name ? 'Screenshot Akun ML - ' + name : 'Screenshot Akun ML';
      lightboxImg.src = src;
      openModal(imageModal);
    });
  });

  document.querySelectorAll('[data-close-modal]').forEach(function (el) {
    el.addEventListener('click', function () {
      var targetId = this.getAttribute('data-close-modal');
      closeModal(document.getElementById(targetId));
    });
  });

  [deleteModal, imageModal].forEach(function (modal) {
    if (!modal) return;
    modal.addEventListener('click', function (e) {
      if (e.target === modal) {
        closeModal(modal);
      }
    });
  });

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') {
      closeModal(deleteModal);
      closeModal(imageModal);
    }
  });
})();
</script>

<?php render_footer(); ?>
