<?php
require_once __DIR__ . '/../includes/functions.php';
require __DIR__ . '/../config/db.php';

function fail(string $msg): void
{
    flash('error', $msg);
    header('Location: ../index.php');
    exit;
}

if (!hash_equals($_SESSION['oauth_state'] ?? '', $_GET['state'] ?? '')) {
    fail('State OAuth tidak valid. Silakan login ulang.');
}
unset($_SESSION['oauth_state']);

if (empty($_GET['code'])) {
    fail('Login Google dibatalkan atau kode tidak diterima.');
}

$google = config_app()['google'];
$form = http_build_query([
    'code'          => $_GET['code'],
    'client_id'     => $google['client_id'],
    'client_secret' => $google['client_secret'],
    'redirect_uri'  => $google['redirect_uri'],
    'grant_type'    => 'authorization_code',
]);

$options = [
    'http' => [
        'method'        => 'POST',
        'header'        => "Content-Type: application/x-www-form-urlencoded\r\n",
        'content'       => $form,
        'ignore_errors' => true,
        'timeout'       => 15,
    ],
];
$resp = @file_get_contents('https://oauth2.googleapis.com/token', false, stream_context_create($options));
$token = $resp ? json_decode($resp, true) : null;
if (empty($token['access_token'])) {
    fail('Gagal menukar kode login dengan Google. Periksa redirect_uri & client secret.');
}

$options['http'] = [
    'method'  => 'GET',
    'header'  => 'Authorization: Bearer ' . $token['access_token'] . "\r\n",
    'timeout' => 15,
];
$resp = @file_get_contents('https://openidconnect.googleapis.com/v1/userinfo', false, stream_context_create($options));
$profile = $resp ? json_decode($resp, true) : null;
if (empty($profile['sub'])) {
    fail('Gagal mengambil profil Google.');
}

try {
    $user = upsert_google_user($pdo, $profile);
} catch (Throwable $ex) {
    error_log('Gagal menyimpan pengguna: ' . $ex->getMessage());
    fail('Gagal menyimpan data pengguna. Silakan coba login lagi.');
}
$name = $user['user'];

session_regenerate_id(true);
$_SESSION['user'] = [
    'id'         => $user['id'],
    'user'       => $user['user'],
    'email'      => $user['email'],
    'avatar_url' => $user['avatar_url'],
];
flash('success', 'Selamat datang, ' . $name . '!');
header('Location: ../index.php');
exit;
