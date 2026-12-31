<?php
require_once __DIR__ . '/functions.php';
$user = current_user();
$tab = $tab ?? ($_GET['tab'] ?? 'film');
$tab = in_array($tab, ['film', 'komik'], true) ? $tab : 'film';
$q = $q ?? ($_GET['q'] ?? '');
$status = $status ?? ($_GET['status'] ?? '');
if (!in_array($status, STATUS_LIST, true)) {
    $status = '';
}
$appName = e(config_app()['app_name'] ?? 'MyCinemax');
$flash = pull_flash();
?>
<!DOCTYPE html>
<html lang="id" data-theme="night">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e($pageTitle ?? $appName) ?> — <?= $appName ?></title>
    <script>
        (function () {
            function storedTheme() {
                try {
                    var t = localStorage.getItem('theme');
                    return (t === 'light' || t === 'night') ? t : null;
                } catch (e) { return null; }
            }
            function systemTheme() {
                return window.matchMedia('(prefers-color-scheme: light)').matches ? 'light' : 'night';
            }
            function applyTheme(theme) {
                document.documentElement.dataset.theme = theme;
                document.querySelectorAll('#theme-toggle, #theme-toggle-mobile').forEach(function (b) {
                    b.textContent = theme === 'light' ? '☀️' : '🌙';
                });
            }
            applyTheme(storedTheme() || systemTheme());
            var mq = window.matchMedia('(prefers-color-scheme: light)');
            var onSystemChange = function (e) {
                if (!storedTheme()) applyTheme(e.matches ? 'light' : 'night');
            };
            if (mq.addEventListener) mq.addEventListener('change', onSystemChange);
            else if (mq.addListener) mq.addListener(onSystemChange);
        })();
    </script>
    <link rel="icon" type="image/png" href="assets/img/icon.png">
    <link rel="shortcut icon" type="image/png" href="assets/img/icon.png">
    <link rel="apple-touch-icon" href="assets/img/icon.png">
    <link rel="stylesheet" href="assets/css/app.css?v=<?= (int) @filemtime(__DIR__ . '/../assets/css/app.css') ?>">
</head>
<body class="min-h-screen text-base-content antialiased">
<div class="bg-scene" aria-hidden="true">
    <div class="bg-beam"></div>
    <canvas id="liquid-canvas" class="bg-liquid" aria-hidden="true"></canvas>
    <div class="bg-grain"></div>
    <div class="bg-halftone"></div>
</div>

<header class="navbar sticky top-0 z-40 gap-2 bg-base-200/80 shadow-sm backdrop-blur">
    <div class="flex-none">
        <a href="index.php" class="btn btn-ghost gap-2 px-2 text-lg font-bold sm:px-4">
            <img src="assets/img/icon.png" alt="" width="36" height="36" class="h-9 w-9 shrink-0 rounded-[15%] object-cover">
            <?= $appName ?>
        </a>
    </div>

    <div class="ms-auto hidden flex-none items-center gap-2 md:flex">
        <form method="get" action="index.php" role="search" class="join overflow-hidden rounded-[15px]">
            <input type="hidden" name="tab" value="<?= e($tab) ?>">
            <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul…" autocomplete="off"
                   class="input join-item w-44 lg:w-64" aria-label="Cari judul">
            <button type="submit" class="btn btn-primary join-item" aria-label="Cari"><svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg> <span class="hidden xl:inline">Cari</span></button>
        </form>

        <button type="button" id="theme-toggle" class="btn btn-ghost btn-circle" aria-label="Ganti tema" title="Ganti tema">🌙</button>

        <?php if ($user): ?>
            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button" class="avatar avatar-placeholder btn btn-ghost h-10 w-10 shrink-0 overflow-hidden rounded-[15%] p-0">
                    <?php if (!empty($user['avatar_url'])): ?>
                        <img src="<?= e($user['avatar_url']) ?>" alt="<?= e($user['user'] ?? '') ?>" referrerpolicy="no-referrer" class="h-full w-full rounded-[15%] object-cover">
                    <?php else: ?>
                        <div class="flex h-full w-full items-center justify-center rounded-[15%] bg-primary text-primary-content"><span class="text-lg"><?= e(mb_strtoupper(mb_substr($user['user'] ?? '?', 0, 1))) ?></span></div>
                    <?php endif; ?>
                </div>
                <ul tabindex="0" class="dropdown-content menu z-50 mt-3 w-56 rounded-box bg-base-200 p-2 shadow">
                    <li class="menu-title"><?= e($user['user'] ?? '') ?><br><span class="wrap-break-word text-xs font-normal opacity-60"><?= e($user['email'] ?? '') ?></span></li>
                    <li><a href="auth/logout.php">Logout</a></li>
                </ul>
            </div>
        <?php else: ?>
            <a href="auth/google.php" class="btn btn-primary">Login dengan Google</a>
        <?php endif; ?>
    </div>

    <div class="ms-auto flex flex-none items-center gap-1 md:hidden">
        <button type="button" id="theme-toggle-mobile" class="btn btn-ghost btn-circle" aria-label="Ganti tema">🌙</button>
        <?php if ($user): ?>
            <div class="dropdown dropdown-end">
                <div tabindex="0" role="button" class="avatar avatar-placeholder btn btn-ghost h-10 w-10 shrink-0 overflow-hidden rounded-[15%] p-0" aria-label="Menu profil">
                    <?php if (!empty($user['avatar_url'])): ?>
                        <img src="<?= e($user['avatar_url']) ?>" alt="<?= e($user['user'] ?? '') ?>" referrerpolicy="no-referrer" class="h-full w-full rounded-[15%] object-cover">
                    <?php else: ?>
                        <div class="flex h-full w-full items-center justify-center rounded-[15%] bg-primary text-primary-content"><span class="text-lg"><?= e(mb_strtoupper(mb_substr($user['user'] ?? '?', 0, 1))) ?></span></div>
                    <?php endif; ?>
                </div>
                <ul tabindex="0" class="dropdown-content menu z-50 mt-3 w-56 rounded-box bg-base-200 p-2 shadow">
                    <li class="menu-title"><?= e($user['user'] ?? '') ?><br><span class="wrap-break-word text-xs font-normal opacity-60"><?= e($user['email'] ?? '') ?></span></li>
                    <li><a href="auth/logout.php">Logout</a></li>
                </ul>
            </div>
        <?php else: ?>
            <a href="auth/google.php" class="btn btn-primary btn-sm">Login</a>
        <?php endif; ?>
    </div>
</header>

<div class="mx-auto w-full max-w-6xl px-3 pb-16 pt-4 sm:px-4">
    <form method="get" action="index.php" role="search" class="join mb-3 w-full overflow-hidden rounded-[15px] md:hidden">
        <input type="hidden" name="tab" value="<?= e($tab) ?>">
        <?php if ($status !== ''): ?><input type="hidden" name="status" value="<?= e($status) ?>"><?php endif; ?>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Cari judul…" autocomplete="off"
               class="input join-item w-full" aria-label="Cari judul">
        <button type="submit" class="btn btn-primary join-item" aria-label="Cari"><svg aria-hidden="true" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path stroke-linecap="round" d="m20 20-3.5-3.5"/></svg></button>
    </form>

    <?php if ($flash): ?>
        <div role="alert" class="alert <?= $flash['type'] === 'success' ? 'alert-success' : 'alert-error' ?> mb-4">
            <span><?= e($flash['message']) ?></span>
            <button type="button" class="btn btn-ghost btn-sm btn-circle ms-auto shrink-0" onclick="this.parentElement.remove()" aria-label="Tutup notifikasi">✕</button>
        </div>
    <?php endif; ?>
