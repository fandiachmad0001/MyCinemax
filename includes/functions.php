<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start([
        'cookie_httponly' => true,
        'cookie_samesite' => 'Lax',
    ]);
}

function e(?string $value): string
{
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function config_app(): array
{
    static $config = null;
    if ($config === null) {
        $config = require __DIR__ . '/../config/config.php';
    }
    return $config;
}

function current_user(): ?array
{
    return $_SESSION['user'] ?? null;
}

function require_login(): array
{
    $user = current_user();
    if (!$user) {
        header('Location: auth/google.php');
        exit;
    }
    return $user;
}

/**
 * Buat/ambil baris pengguna dari profil Google.
 * CATATAN: pengguna.id adalah UUID (bukan AUTO_INCREMENT), jadi lastInsertId()
 * tidak berguna — ID diambil ulang dari SELECT berdasarkan google_sub.
 */
function upsert_google_user(PDO $pdo, array $profile): array
{
    $name   = $profile['name'] ?? $profile['email'] ?? 'Pengguna';
    $email  = $profile['email'] ?? null;
    $avatar = $profile['picture'] ?? null;

    $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE google_sub = ?');
    $stmt->execute([$profile['sub']]);
    $user = $stmt->fetch();

    if ($user) {
        $stmt = $pdo->prepare('UPDATE pengguna SET email = ?, user = ?, avatar_url = ? WHERE id = ?');
        $stmt->execute([$email ?: $user['email'], $name, $avatar, $user['id']]);
    } else {
        $stmt = $pdo->prepare('INSERT INTO pengguna (google_sub, email, user, avatar_url) VALUES (?, ?, ?, ?)');
        $stmt->execute([$profile['sub'], $email, $name, $avatar]);
    }

    $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE google_sub = ?');
    $stmt->execute([$profile['sub']]);
    $user = $stmt->fetch();
    if (!$user || empty($user['id'])) {
        throw new RuntimeException('Pengguna tidak ditemukan setelah disimpan.');
    }
    return $user;
}

/** Pastikan user di session masih ada di tabel pengguna; bila tidak, paksa login ulang. */
function ensure_session_user_exists(PDO $pdo, array $user): array
{
    $stmt = $pdo->prepare('SELECT * FROM pengguna WHERE id = ?');
    $stmt->execute([$user['id'] ?? '']);
    $row = $stmt->fetch();
    if (!$row) {
        unset($_SESSION['user']);
        flash('error', 'Sesi login tidak valid. Silakan login ulang.');
        header('Location: auth/google.php');
        exit;
    }
    $_SESSION['user'] = [
        'id'         => $row['id'],
        'user'       => $row['user'],
        'email'      => $row['email'],
        'avatar_url' => $row['avatar_url'],
    ];
    return $_SESSION['user'];
}

function csrf_token(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

function csrf_field(): string
{
    return '<input type="hidden" name="csrf" value="' . csrf_token() . '">';
}

function verify_csrf(): void
{
    if (!hash_equals($_SESSION['csrf'] ?? '', $_POST['csrf'] ?? '')) {
        http_response_code(403);
        exit('Token tidak valid. Kembali ke halaman sebelumnya dan coba lagi.');
    }
}

function flash(string $type, string $message): void
{
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function pull_flash(): ?array
{
    $flash = $_SESSION['flash'] ?? null;
    unset($_SESSION['flash']);
    return $flash;
}

const STATUS_LIST = ['Belum Mulai', 'Sedang Berlangsung', 'Selesai', 'Dropped'];

function status_badge_class(?string $status): string
{
    return match ($status) {
        'Belum Mulai'        => 'status-belum-mulai',
        'Sedang Berlangsung' => 'status-sedang-berlangsung',
        'Selesai'            => 'status-selesai',
        'Dropped'            => 'status-dropped',
        default              => 'badge-ghost',
    };
}

/** Escape untuk pencarian LIKE. */
function like_pattern(string $q): string
{
    return '%' . str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q) . '%';
}

/**
 * Upload cover ke assets/uploads/{folder}/.
 * Mengembalikan path relatif yang disimpan ke kolom img, atau path lama bila tidak ada file baru.
 */
function handle_cover_upload(string $folder, ?string $oldPath = null): ?string
{
    $file = $_FILES['img'] ?? null;
    if (!$file || ($file['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) {
        return $oldPath;
    }
    if ($file['error'] !== UPLOAD_ERR_OK) {
        throw new RuntimeException('Upload cover gagal (kode ' . (int) $file['error'] . ').');
    }
    if ($file['size'] > 5 * 1024 * 1024) {
        throw new RuntimeException('Ukuran cover maksimal 5 MB.');
    }
    $info = @getimagesize($file['tmp_name']);
    $mimeToExt = [
        'image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp',
        'image/gif'  => 'gif', 'image/avif' => 'avif',
    ];
    if (!$info || !isset($mimeToExt[$info['mime']])) {
        throw new RuntimeException('File harus berupa gambar (JPG, PNG, WebP, GIF, atau AVIF).');
    }

    $dir = __DIR__ . '/../assets/uploads/' . $folder;
    if (!is_dir($dir)) {
        mkdir($dir, 0755, true);
    }
    $filename = bin2hex(random_bytes(16)) . '.' . $mimeToExt[$info['mime']];
    if (!move_uploaded_file($file['tmp_name'], $dir . '/' . $filename)) {
        throw new RuntimeException('Cover tidak berhasil disimpan.');
    }
    delete_cover_file($oldPath);
    return 'assets/uploads/' . $folder . '/' . $filename;
}

/**
 * Terapkan sumber cover dari form: mode file (upload) atau link (URL gambar).
 * Pada mode link, URL kosong mempertahankan cover lama saat edit.
 */
function apply_cover_source(string $folder, ?string $oldPath, string $mode, string $link): ?string
{
    if ($mode !== 'link') {
        return handle_cover_upload($folder, $oldPath);
    }
    if ($link === '') {
        return $oldPath;
    }
    $parts = parse_url($link);
    $scheme = strtolower($parts['scheme'] ?? '');
    if (filter_var($link, FILTER_VALIDATE_URL) === false
        || !in_array($scheme, ['http', 'https'], true)
        || empty($parts['host'])) {
        throw new RuntimeException('URL gambar tidak valid. Gunakan alamat http/https yang langsung menunjuk ke file gambar.');
    }
    if (mb_strlen($link) > 2000) {
        throw new RuntimeException('URL gambar terlalu panjang (maksimal 2000 karakter).');
    }
    delete_cover_file($oldPath);
    return $link;
}

function delete_cover_file(?string $path): void
{
    if ($path && str_starts_with($path, 'assets/uploads/')) {
        $full = __DIR__ . '/..\\' . str_replace('/', DIRECTORY_SEPARATOR, $path);
        if (is_file($full)) {
            unlink($full);
        }
    }
}
