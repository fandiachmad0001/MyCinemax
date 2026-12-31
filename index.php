<?php
require_once __DIR__ . '/includes/functions.php';

$tab = $_GET['tab'] ?? 'film';
if (!in_array($tab, ['film', 'komik'], true)) {
    $tab = 'film';
}
$q = trim($_GET['q'] ?? '');
$status = $_GET['status'] ?? '';
if (!in_array($status, STATUS_LIST, true)) {
    $status = '';
}
$keepParams = ($q !== '' ? '&q=' . urlencode($q) : '') . ($status !== '' ? '&status=' . urlencode($status) : '');
$user = current_user();
$items = [];
$countFilm = $countKomik = 0;

if ($user) {
    require __DIR__ . '/config/db.php';

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM film WHERE id_pengguna = ?');
    $stmt->execute([$user['id']]);
    $countFilm = (int) $stmt->fetchColumn();

    $stmt = $pdo->prepare('SELECT COUNT(*) FROM komik WHERE id_pengguna = ?');
    $stmt->execute([$user['id']]);
    $countKomik = (int) $stmt->fetchColumn();

    $table = $tab === 'film' ? 'film' : 'komik';
    $sql = "SELECT * FROM $table WHERE id_pengguna = ?";
    $params = [$user['id']];
    if ($q !== '') {
        $sql .= " AND (judul LIKE ? ESCAPE '\\\\' OR jenis LIKE ? ESCAPE '\\\\')";
        $params[] = like_pattern($q);
        $params[] = like_pattern($q);
    }
    if ($status !== '') {
        $sql .= ' AND status = ?';
        $params[] = $status;
    }
    $sql .= " ORDER BY CASE status WHEN 'Belum Mulai' THEN 0 WHEN 'Sedang Berlangsung' THEN 1 WHEN 'Selesai' THEN 2 WHEN 'Dropped' THEN 3 ELSE 4 END, judul ASC, id ASC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    $items = $stmt->fetchAll();
}

$pageTitle = $tab === 'film' ? 'Daftar Film' : 'Daftar Komik';
require __DIR__ . '/includes/header.php';
?>

<?php if (!$user): ?>
    <section class="hero py-16">
        <div class="hero-content text-center">
            <div class="max-w-md">
                <h1 class="text-3xl font-bold">Catatan Film & Komik Pribadi</h1>
                <p class="py-4 opacity-70">Simpan daftar tontonan dan bacaan Anda — episode, season, chapter, volume, sampai cover favorit. Login dengan Google untuk mulai.</p>
                <a href="auth/google.php" class="btn btn-primary">Login dengan Google</a>
            </div>
        </div>
    </section>
<?php else: ?>
    <div class="mb-4 flex flex-wrap items-center gap-3">
        <div role="tablist" class="tabs tabs-boxed" aria-label="Pilih jenis">
            <a role="tab" href="?tab=film<?= $keepParams ?>"
               class="tab <?= $tab === 'film' ? 'tab-active' : '' ?>">Film <span class="badge badge-sm ms-1"><?= $countFilm ?></span></a>
            <a role="tab" href="?tab=komik<?= $keepParams ?>"
               class="tab <?= $tab === 'komik' ? 'tab-active' : '' ?>">Komik <span class="badge badge-sm ms-1"><?= $countKomik ?></span></a>
        </div>

        <form method="get" action="index.php" class="flex items-center gap-2">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <?php if ($q !== ''): ?><input type="hidden" name="q" value="<?= e($q) ?>"><?php endif; ?>
            <select name="status" class="select select-sm w-44" onchange="this.form.submit()" aria-label="Filter status">
                <option value="" <?= $status === '' ? 'selected' : '' ?>>Semua Status</option>
                <?php foreach (STATUS_LIST as $s): ?>
                    <option value="<?= e($s) ?>" <?= $status === $s ? 'selected' : '' ?>><?= e($s) ?></option>
                <?php endforeach; ?>
            </select>
        </form>
        <?php if ($q !== '' || $status !== ''): ?>
            <a href="?tab=<?= $tab ?>" class="btn btn-ghost btn-sm">Reset filter</a>
        <?php endif; ?>

        <a href="<?= $tab ?>_form.php" class="btn btn-primary ms-auto">+ Tambah <?= $tab === 'film' ? 'Film' : 'Komik' ?></a>
    </div>

    <?php if ($items): ?>
        <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 sm:gap-4 lg:grid-cols-4">
            <?php foreach ($items as $cardIndex => $item): ?>
                <?php
                $modalId = 'hapus-' . preg_replace('/[^A-Za-z0-9_-]/', '', $item['id']);
                $metaLines = [];
                if ($tab === 'film') {
                    if (!empty($item['jenis'])) $metaLines[] = $item['jenis'];
                    $seasonEps = [];
                    if (!empty($item['season'])) $seasonEps[] = 'S' . (int) $item['season'];
                    if (!empty($item['eps'])) $seasonEps[] = 'Eps ' . (int) $item['eps'];
                    if ($seasonEps) $metaLines[] = implode(', ', $seasonEps);
                    if (!empty($item['durasi'])) $metaLines[] = substr($item['durasi'], 0, 5);
                } else {
                    if (!empty($item['jenis'])) $metaLines[] = $item['jenis'];
                    $volCh = [];
                    if (!empty($item['volume'])) $volCh[] = 'Vol ' . (int) $item['volume'];
                    if (isset($item['chapter']) && $item['chapter'] !== null) $volCh[] = 'Ch ' . rtrim(rtrim(number_format((float) $item['chapter'], 2, '.', ''), '0'), '.');
                    if ($volCh) $metaLines[] = implode(', ', $volCh);
                    if (!empty($item['halaman'])) $metaLines[] = (int) $item['halaman'] . ' hlm';
                }
                ?>
                <article class="card poster-card relative bg-base-200/85 shadow-sm ring-1 hover:z-10 light:ring-black/10 dark:ring-white/10 dark:hover:shadow-2xl dark:hover:shadow-primary/70 dark:hover:ring-2 dark:hover:ring-primary/70" style="animation-delay: <?= $cardIndex * 200 ?>ms">
                    <figure class="aspect-2/3 w-full overflow-hidden bg-base-300">
                        <?php if (!empty($item['img'])): ?>
                            <img src="<?= e($item['img']) ?>" alt="Cover <?= e($item['judul']) ?>" class="h-full w-full object-cover" loading="lazy">
                        <?php else: ?>
                            <div class="flex h-full w-full items-center justify-center bg-gradient-to-br from-primary/40 via-base-300 to-secondary/40 text-5xl font-bold opacity-70">
                                <?= e(mb_strtoupper(mb_substr($item['judul'], 0, 1))) ?>
                            </div>
                        <?php endif; ?>
                    </figure>
                    <div class="card-body gap-1 p-3">
                        <h2 class="line-clamp-2 min-h-14 text-lg leading-7 font-semibold [overflow-wrap:anywhere]" title="<?= e($item['judul']) ?>"><?= e($item['judul']) ?></h2>
                        <div class="text-xs leading-relaxed opacity-60">
                            <?php foreach ($metaLines as $metaLine): ?>
                                <p class="truncate"><?= e($metaLine) ?></p>
                            <?php endforeach; ?>
                        </div>
                        <div class="mt-auto flex flex-col gap-2">
                            <?php if (!empty($item['status'])): ?>
                                <div>
                                    <span class="badge badge-sm <?= e(status_badge_class($item['status'])) ?>"><?= e($item['status']) ?></span>
                                </div>
                            <?php endif; ?>
                            <div class="flex justify-end gap-1">
                                <a href="<?= $tab ?>_form.php?id=<?= urlencode($item['id']) ?>" class="btn btn-ghost btn-card-edit btn-xs" title="Edit"><svg aria-hidden="true" class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M17 3a2.85 2.83 0 1 1 4 4L7.5 20.5 2 22l1.5-5.5Z"/></svg> Edit</a>
                                <button type="button" class="btn btn-ghost btn-card-delete btn-xs" title="Hapus" aria-label="Hapus" onclick="document.getElementById('<?= e($modalId) ?>').showModal()">Delete</button>
                            </div>
                        </div>
                    </div>
                </article>

                <dialog id="<?= e($modalId) ?>" class="modal">
                    <div class="modal-box">
                        <h3 class="font-bold">Hapus <?= $tab === 'film' ? 'film' : 'komik' ?>?</h3>
                        <p class="py-3 text-sm opacity-70">“<?= e($item['judul']) ?>” beserta cover-nya akan dihapus permanen.</p>
                        <div class="modal-action">
                            <form method="dialog"><button class="btn btn-ghost">Batal</button></form>
                            <form method="post" action="<?= $tab ?>_hapus.php">
                                <?= csrf_field() ?>
                                <input type="hidden" name="id" value="<?= e($item['id']) ?>">
                                <button type="submit" class="btn btn-error">Ya, hapus</button>
                            </form>
                        </div>
                    </div>
                    <form method="dialog" class="modal-backdrop"><button>close</button></form>
                </dialog>
            <?php endforeach; ?>
        </div>
    <?php elseif ($q !== '' || $status !== ''): ?>
        <div class="hero rounded-box bg-base-200 py-14">
            <div class="hero-content text-center">
                <div>
                    <p class="font-semibold">Tidak ada hasil yang cocok</p>
                    <p class="py-1 text-sm opacity-60">
                        <?= $q !== '' ? 'Pencarian “' . e($q) . '”' : '' ?><?= $q !== '' && $status !== '' ? ' • ' : '' ?><?= $status !== '' ? 'Status: ' . e($status) : '' ?>
                    </p>
                    <a href="?tab=<?= $tab ?>" class="btn btn-ghost btn-sm mt-3">Reset filter & pencarian</a>
                </div>
            </div>
        </div>
    <?php else: ?>
        <div class="hero rounded-box bg-base-200 py-14">
            <div class="hero-content text-center">
                <div>
                    <p class="font-semibold">Belum ada <?= $tab ?> yang dicatat.</p>
                    <p class="py-2 text-sm opacity-60">Klik tombol “Tambah <?= $tab === 'film' ? 'Film' : 'Komik' ?>” untuk menambahkan yang pertama.</p>
                    <a href="<?= $tab ?>_form.php" class="btn btn-primary btn-sm mt-2">+ Tambah <?= $tab === 'film' ? 'Film' : 'Komik' ?></a>
                </div>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<script>
(function () {
    // Perangkat sentuh (tanpa hover fisik): tap pada card menyalakan efek
    // hover gelap, tap card lain memindahkannya, tap di luar mematikan.
    if (!window.matchMedia('(hover: none)').matches) return;
    var ACTIVE = 'card-touch-active';
    function clearActive() {
        document.querySelectorAll('.poster-card.' + ACTIVE).forEach(function (c) {
            c.classList.remove(ACTIVE);
        });
    }
    document.querySelectorAll('.poster-card').forEach(function (card) {
        card.addEventListener('click', function (e) {
            if (e.target.closest('a, button')) return;
            var wasActive = card.classList.contains(ACTIVE);
            clearActive();
            if (!wasActive) card.classList.add(ACTIVE);
        });
    });
    document.addEventListener('click', function (e) {
        if (!e.target.closest('.poster-card')) clearActive();
    });
})();
</script>
<?php require __DIR__ . '/includes/footer.php'; ?>
