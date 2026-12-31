<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
require __DIR__ . '/config/db.php';
$user = ensure_session_user_exists($pdo, $user);

$id = $_GET['id'] ?? null;
$item = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM film WHERE id = ? AND id_pengguna = ?');
    $stmt->execute([$id, $user['id']]);
    $item = $stmt->fetch();
    if (!$item) {
        flash('error', 'Film tidak ditemukan.');
        header('Location: index.php?tab=film');
        exit;
    }
}

$data = $item ?? ['judul' => '', 'jenis' => '', 'eps' => null, 'season' => null, 'durasi' => '', 'status' => '', 'img' => null];
$durasiJam = '';
$durasiMenit = '';
if (!empty($data['durasi'])) {
    $parts = explode(':', (string) $data['durasi']);
    $durasiJam = isset($parts[0]) ? (string) (int) $parts[0] : '';
    $durasiMenit = isset($parts[1]) ? (string) (int) $parts[1] : '';
}
$coverMode = 'file';
$coverLink = '';
if (!empty($data['img']) && preg_match('#^https?://#i', (string) $data['img'])) {
    $coverMode = 'link';
    $coverLink = $data['img'];
}
$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $coverMode = (($_POST['cover_mode'] ?? 'file') === 'link') ? 'link' : 'file';
    $coverLink = trim($_POST['img_link'] ?? '');
    $durasiJam = trim($_POST['durasi_jam'] ?? '');
    $durasiMenit = trim($_POST['durasi_menit'] ?? '');
    $data = [
        'judul'  => trim($_POST['judul'] ?? ''),
        'jenis'  => trim($_POST['jenis'] ?? '') ?: null,
        'eps'    => ($_POST['eps'] ?? '') !== '' ? (int) $_POST['eps'] : null,
        'season' => ($_POST['season'] ?? '') !== '' ? (int) $_POST['season'] : null,
        'durasi' => null,
        'status' => in_array($_POST['status'] ?? '', STATUS_LIST, true) ? $_POST['status'] : null,
        'img'    => $item['img'] ?? null,
    ];

    try {
        if ($data['judul'] === '') {
            throw new RuntimeException('Judul wajib diisi.');
        }
        if ($durasiJam !== '' || $durasiMenit !== '') {
            if (($durasiJam !== '' && !preg_match('/^\d+$/', $durasiJam))
                || ($durasiMenit !== '' && !preg_match('/^\d+$/', $durasiMenit))) {
                throw new RuntimeException('Durasi jam dan menit harus berupa angka bulat.');
            }
            $jam = $durasiJam === '' ? 0 : (int) $durasiJam;
            $mnt = $durasiMenit === '' ? 0 : (int) $durasiMenit;
            if ($jam < 0 || $jam > 99) {
                throw new RuntimeException('Durasi jam maksimal 99.');
            }
            if ($mnt < 0 || $mnt > 59) {
                throw new RuntimeException('Durasi menit harus antara 0 sampai 59.');
            }
            $data['durasi'] = sprintf('%02d:%02d:00', $jam, $mnt);
        }
        $data['img'] = apply_cover_source('film', $item['img'] ?? null, $coverMode, $coverLink);

        if ($item) {
            $stmt = $pdo->prepare('UPDATE film SET judul=?, jenis=?, eps=?, season=?, durasi=?, status=?, img=? WHERE id=? AND id_pengguna=?');
            $stmt->execute([$data['judul'], $data['jenis'], $data['eps'], $data['season'], $data['durasi'], $data['status'], $data['img'], $item['id'], $user['id']]);
            flash('success', 'Film diperbarui.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO film (id_pengguna, judul, jenis, eps, season, durasi, status, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$user['id'], $data['judul'], $data['jenis'], $data['eps'], $data['season'], $data['durasi'], $data['status'], $data['img']]);
            flash('success', 'Film ditambahkan.');
        }
        header('Location: index.php?tab=film');
        exit;
    } catch (PDOException $ex) {
        error_log('Gagal menyimpan film: ' . $ex->getMessage());
        $error = 'Gagal menyimpan data. Sesi Anda mungkin sudah tidak valid — silakan logout lalu login ulang.';
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

$pageTitle = $item ? 'Edit Film' : 'Tambah Film';
$tab = 'film';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-xl">
    <a href="index.php?tab=film" class="btn btn-ghost btn-sm mb-3">← Kembali ke daftar film</a>
    <h1 class="mb-4 text-2xl font-bold"><?= $item ? 'Edit Film' : 'Tambah Film' ?></h1>

    <?php if ($error): ?>
        <div role="alert" class="alert alert-error mb-4"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="card bg-base-200 shadow-sm">
        <div class="card-body gap-4">
            <?= csrf_field() ?>

            <label class="form-control">
                <span class="label-text mb-1">Judul *</span>
                <input type="text" name="judul" required maxlength="150" value="<?= e($data['judul'] ?? '') ?>" class="input w-full" placeholder="Judul film / series">
            </label>

            <label class="form-control">
                <span class="label-text mb-1">Jenis</span>
                <select name="jenis" class="select w-full">
                    <option value="" disabled hidden <?= empty($data['jenis']) ? 'selected' : '' ?>>Pilih Jenis</option>
                    <option value="">None</option>
                    <?php $jenisOptions = ['Movie', 'Series', 'Anime', 'Documentary']; ?>
                    <?php foreach ($jenisOptions as $j): ?>
                        <option value="<?= e($j) ?>" <?= ($data['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                    <?php if (!empty($data['jenis']) && !in_array($data['jenis'], $jenisOptions, true)): ?>
                        <option value="<?= e($data['jenis']) ?>" selected><?= e($data['jenis']) ?></option>
                    <?php endif; ?>
                </select>
            </label>

            <div class="grid grid-cols-2 gap-3">
                <label class="form-control">
                    <span class="label-text mb-1">Season</span>
                    <input type="number" name="season" min="1" value="<?= e($data['season'] !== null && $data['season'] !== '' ? (string) $data['season'] : '') ?>" class="input w-full" placeholder="—">
                </label>
                <label class="form-control">
                    <span class="label-text mb-1">Episode</span>
                    <input type="number" name="eps" min="0" value="<?= e($data['eps'] !== null && $data['eps'] !== '' ? (string) $data['eps'] : '') ?>" class="input w-full" placeholder="—">
                </label>
            </div>

            <div class="grid grid-cols-2 gap-3">
                <label class="form-control">
                    <span class="label-text mb-1">Durasi — Jam</span>
                    <input type="number" name="durasi_jam" min="0" max="99" inputmode="numeric" value="<?= e($durasiJam) ?>" class="input w-full" placeholder="-">
                </label>
                <label class="form-control">
                    <span class="label-text mb-1">Durasi — Menit</span>
                    <input type="number" name="durasi_menit" min="0" max="59" inputmode="numeric" value="<?= e($durasiMenit) ?>" class="input w-full" placeholder="-">
                </label>
            </div>

            <label class="form-control">
                <span class="label-text mb-1">Status</span>
                <select name="status" class="select w-full">
                    <option value="">— Belum ditentukan —</option>
                    <?php foreach (STATUS_LIST as $s): ?>
                        <option value="<?= e($s) ?>" <?= ($data['status'] ?? '') === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>

            <div class="form-control">
                <span class="label-text mb-1">Cover</span>
                <div class="join mt-1" role="tablist" aria-label="Sumber cover">
                    <input type="radio" name="cover_mode" id="cover-mode-file" value="file" class="btn join-item flex-1" aria-label="File" <?= $coverMode === 'file' ? 'checked' : '' ?>>
                    <input type="radio" name="cover_mode" id="cover-mode-link" value="link" class="btn join-item flex-1" aria-label="Link" <?= $coverMode === 'link' ? 'checked' : '' ?>>
                </div>
                <div id="cover-file-panel" class="<?= $coverMode === 'file' ? '' : 'hidden' ?>">
                    <input type="file" name="img" accept="image/*" id="img_file" class="file-input mt-2 w-full">
                    <span class="mt-1 block text-xs opacity-60">JPG, PNG, WebP, GIF, AVIF — maks 5 MB. Kosongkan bila tidak diganti.</span>
                </div>
                <div id="cover-link-panel" class="<?= $coverMode === 'link' ? '' : 'hidden' ?>">
                    <input type="url" name="img_link" id="img_link" value="<?= e($coverLink) ?>" placeholder="https://…" inputmode="url" class="input mt-2 w-full">
                    <span class="mt-1 block text-xs opacity-60">Tempel alamat langsung gambar (mis. dari Google Images: klik kanan gambar → “Salin alamat gambar”). Kosongkan bila tidak diganti.</span>
                </div>
            </div>

            <img id="cover-preview" data-original="<?= e($data['img'] ?? '') ?>" src="<?= e($data['img'] ?? '') ?>" alt="Cover saat ini" class="w-28 rounded-box shadow <?= empty($data['img']) ? 'hidden' : '' ?>" referrerpolicy="no-referrer">

            <div class="card-actions mt-2 justify-end">
                <a href="index.php?tab=film" class="btn btn-ghost">Batal</a>
                <button type="submit" class="btn btn-primary">Simpan</button>
            </div>
        </div>
    </form>
</div>
<script>
(function () {
    var fileRadio = document.getElementById('cover-mode-file');
    var linkRadio = document.getElementById('cover-mode-link');
    var filePanel = document.getElementById('cover-file-panel');
    var linkPanel = document.getElementById('cover-link-panel');
    var fileInput = document.getElementById('img_file');
    var linkInput = document.getElementById('img_link');
    var preview = document.getElementById('cover-preview');
    if (!fileRadio || !linkRadio || !filePanel || !linkPanel) return;
    function showPreview(src) {
        if (!preview) return;
        if (src) { preview.src = src; preview.classList.remove('hidden'); }
        else preview.classList.add('hidden');
    }
    function syncPanels() {
        var link = linkRadio.checked;
        filePanel.classList.toggle('hidden', link);
        linkPanel.classList.toggle('hidden', !link);
    }
    fileRadio.addEventListener('change', syncPanels);
    linkRadio.addEventListener('change', syncPanels);
    if (fileInput) fileInput.addEventListener('change', function () {
        if (fileInput.files && fileInput.files[0]) showPreview(URL.createObjectURL(fileInput.files[0]));
    });
    if (linkInput) linkInput.addEventListener('input', function () {
        var v = linkInput.value.trim();
        showPreview(v || preview.dataset.original || '');
    });
    syncPanels();
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
