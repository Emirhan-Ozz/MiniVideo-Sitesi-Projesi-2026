<?php
// Başka bir sitenin, giriş yapmış kullanıcı adına form göndermesini engeller.
// db.php üzerinden her sayfaya yüklenir ve bütün POST isteklerini denetler.
if (session_status() === PHP_SESSION_NONE) session_start();

function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . csrf_token() . '">';
}

if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
    $gelen = $_POST['csrf_token'] ?? '';
    if (!is_string($gelen) || !hash_equals(csrf_token(), $gelen)) {
        http_response_code(403);
        die('İstek doğrulanamadı. Sayfayı yenileyip tekrar deneyin. Video yüklüyorsanız dosya sunucunun boyut sınırını aşmış olabilir.');
    }
}
