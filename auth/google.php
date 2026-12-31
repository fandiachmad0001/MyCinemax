<?php
require_once __DIR__ . '/../includes/functions.php';

if (current_user()) {
    header('Location: ../index.php');
    exit;
}

$google = config_app()['google'];
if (empty($google['client_id']) || empty($google['client_secret'])) {
    flash('error', 'Login Google belum dikonfigurasi. Isi client_id & client_secret di config/config.php.');
    header('Location: ../index.php');
    exit;
}

$_SESSION['oauth_state'] = bin2hex(random_bytes(16));
$params = [
    'client_id'     => $google['client_id'],
    'redirect_uri'  => $google['redirect_uri'],
    'response_type' => 'code',
    'scope'         => 'openid email profile',
    'state'         => $_SESSION['oauth_state'],
    'prompt'        => 'select_account',
    'access_type'   => 'online',
];
header('Location: https://accounts.google.com/o/oauth2/v2/auth?' . http_build_query($params));
exit;
