
<?php

require_once __DIR__ . '/../core/init.php';

// Выход доступен только через POST с проверкой CSRF.
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    header('Allow: POST');
    exit('Используйте кнопку выхода из админки.');
}

$token = $_POST['csrf_token'] ?? '';

if (
    !isset($_SESSION['csrf_token']) ||
    !is_string($token) ||
    !hash_equals($_SESSION['csrf_token'], $token)
) {
    http_response_code(403);
    exit('Ошибка проверки безопасности. Обновите страницу.');
}

// Удаляем данные авторизации администратора.
unset($_SESSION['admin_id'], $_SESSION['admin_login']);

// Обновляем CSRF-токен после выхода.
$_SESSION['csrf_token'] = bin2hex(random_bytes(32));

// Перенаправляем в каталог.
header('Location: index.php');
exit;
