<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
require __DIR__ . '/config/db.php';
$user = ensure_session_user_exists($pdo, $user);

$id = $_GET['id'] ?? null;
$item = null;
if ($id) {
    $stmt = $pdo->prepare('SELECT * FROM komik WHERE id = ? AND id_pengguna = ?');
    $stmt->execute([$id, $user['id']]);
    $item = $stmt->fetch();
    if (!$item) {
        flash('error', 'Komik tidak ditemukan.');
        header('Location: index.php?tab=komik');
        exit;
    }
}

$data = $item ?? ['judul' => '', 'jenis' => '', 'chapter' => null, 'volume' => null, 'halaman' => null, 'status' => '', 'img' => null];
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
    $chapterRaw = trim($_POST['chapter'] ?? '');
    $data = [
        'judul'   => trim($_POST['judul'] ?? ''),
        'jenis'   => trim($_POST['jenis'] ?? '') ?: null,
        'chapter' => $chapterRaw !== '' ? $chapterRaw : null,
        'volume'  => ($_POST['volume'] ?? '') !== '' ? (int) $_POST['volume'] : null,
        'halaman' => ($_POST['halaman'] ?? '') !== '' ? (int) $_POST['halaman'] : null,
        'status'  => in_array($_POST['status'] ?? '', STATUS_LIST, true) ? $_POST['status'] : null,
        'img'     => $item['img'] ?? null,
    ];

    try {
        if ($data['judul'] === '') {
            throw new RuntimeException('Judul wajib diisi.');
        }
        if ($data['chapter'] !== null && !is_numeric($data['chapter'])) {
            throw new RuntimeException('Chapter harus berupa angka (boleh desimal, mis. 12.5).');
        }
        $data['img'] = apply_cover_source('komik', $item['img'] ?? null, $coverMode, $coverLink);

        if ($item) {
            $stmt = $pdo->prepare('UPDATE komik SET judul=?, jenis=?, chapter=?, volume=?, halaman=?, status=?, img=? WHERE id=? AND id_pengguna=?');
            $stmt->execute([$data['judul'], $data['jenis'], $data['chapter'], $data['volume'], $data['halaman'], $data['status'], $data['img'], $item['id'], $user['id']]);
            flash('success', 'Komik diperbarui.');
        } else {
            $stmt = $pdo->prepare('INSERT INTO komik (id_pengguna, judul, jenis, chapter, volume, halaman, status, img) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            $stmt->execute([$user['id'], $data['judul'], $data['jenis'], $data['chapter'], $data['volume'], $data['halaman'], $data['status'], $data['img']]);
            flash('success', 'Komik ditambahkan.');
        }
        header('Location: index.php?tab=komik');
        exit;
    } catch (PDOException $ex) {
        error_log('Gagal menyimpan komik: ' . $ex->getMessage());
        $error = 'Gagal menyimpan data. Sesi Anda mungkin sudah tidak valid — silakan logout lalu login ulang.';
    } catch (RuntimeException $ex) {
        $error = $ex->getMessage();
    }
}

$pageTitle = $item ? 'Edit Komik' : 'Tambah Komik';
$tab = 'komik';
require __DIR__ . '/includes/header.php';
?>
<div class="mx-auto max-w-xl">
    <a href="index.php?tab=komik" class="btn btn-ghost btn-sm mb-3">← Kembali ke daftar komik</a>
    <h1 class="mb-4 text-2xl font-bold"><?= $item ? 'Edit Komik' : 'Tambah Komik' ?></h1>

    <?php if ($error): ?>
        <div role="alert" class="alert alert-error mb-4"><span><?= e($error) ?></span></div>
    <?php endif; ?>

    <form method="post" enctype="multipart/form-data" class="card bg-base-200 shadow-sm">
        <div class="card-body gap-4">
            <?= csrf_field() ?>

            <label class="form-control">
                <span class="label-text mb-1">Judul *</span>
                <input type="text" name="judul" required maxlength="150" value="<?= e($data['judul'] ?? '') ?>" class="input w-full" placeholder="Judul komik">
            </label>

            <label class="form-control">
                <span class="label-text mb-1">Jenis</span>
                <select name="jenis" class="select w-full">
                    <option value="" disabled hidden <?= empty($data['jenis']) ? 'selected' : '' ?>>Pilih Jenis</option>
                    <option value="">None</option>
                    <?php $jenisOptions = ['Manga', 'Manhwa', 'Manhua', 'Comic', 'Novel']; ?>
                    <?php foreach ($jenisOptions as $j): ?>
                        <option value="<?= e($j) ?>" <?= ($data['jenis'] ?? '') === $j ? 'selected' : '' ?>><?= e($j) ?></option>
                    <?php endforeach; ?>
                    <?php if (!empty($data['jenis']) && !in_array($data['jenis'], $jenisOptions, true)): ?>
                        <option value="<?= e($data['jenis']) ?>" selected><?= e($data['jenis']) ?></option>
                    <?php endif; ?>
                </select>
            </label>

            <div class="grid grid-cols-3 gap-3">
                <label class="form-control">
                    <span class="label-text mb-1">Chapter</span>
                    <input type="number" name="chapter" min="0" step="any" value="<?= e(isset($data['chapter']) && $data['chapter'] !== null ? (string) rtrim(rtrim(number_format((float) $data['chapter'], 2, '.', ''), '0'), '.') : '') ?>" class="input w-full" placeholder="—">
                </label>
                <label class="form-control">
                    <span class="label-text mb-1">Volume</span>
                    <input type="number" name="volume" min="0" value="<?= e($data['volume'] !== null && $data['volume'] !== '' ? (string) $data['volume'] : '') ?>" class="input w-full" placeholder="—">
                </label>
                <label class="form-control">
                    <span class="label-text mb-1">Halaman</span>
                    <input type="number" name="halaman" min="0" value="<?= e($data['halaman'] !== null && $data['halaman'] !== '' ? (string) $data['halaman'] : '') ?>" class="input w-full" placeholder="—" title="Total halaman terbaca / halaman terakhir">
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
                <a href="index.php?tab=komik" class="btn btn-ghost">Batal</a>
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
