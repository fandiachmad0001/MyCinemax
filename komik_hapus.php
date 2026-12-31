<?php
require_once __DIR__ . '/includes/functions.php';
$user = require_login();
require __DIR__ . '/config/db.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php?tab=komik');
    exit;
}
verify_csrf();

$stmt = $pdo->prepare('SELECT img FROM komik WHERE id = ? AND id_pengguna = ?');
$stmt->execute([$_POST['id'] ?? '', $user['id']]);
$row = $stmt->fetch();

if ($row) {
    $stmt = $pdo->prepare('DELETE FROM komik WHERE id = ? AND id_pengguna = ?');
    $stmt->execute([$_POST['id'], $user['id']]);
    delete_cover_file($row['img'] ?? null);
    flash('success', 'Komik dihapus.');
} else {
    flash('error', 'Komik tidak ditemukan.');
}
header('Location: index.php?tab=komik');
exit;
