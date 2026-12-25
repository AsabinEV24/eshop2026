<?php

require_once __DIR__ . '/init.php';

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim($_POST['login'] ?? '');
    $password = (string) ($_POST['password'] ?? '');
    $email = trim($_POST['email'] ?? '');

    if ($login === '' || $password === '' || $email === '') {
        $error = 'Пожалуйста, заполните все поля.';
    } else {
        try {
            // 1. Создаем надежный хэш пароля через встроенный метод Eshop
            $hashedPassword = $eshop->createHash($password);

            // 2. Создаем объект User с хэшем (а не с чистым паролем!)
            $user = new User($login, $hashedPassword, $email);

            // 3. Сохраняем администратора в БД через метод Eshop
            $eshop->userAdd($user);

            $message = 'Администратор успешно добавлен!';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Не удалось добавить администратора. Возможно, такой логин уже занят.';
        }
    }
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Добавление администратора — Книжный магазин</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <a class="logo" href="index.php">Книжный магазин</a>
    <nav>
        <a href="admin/admin_login.php">Вход администратора</a>
    </nav>
</header>

<main class="container">
    <section class="success-panel">
        <h1>Создание администратора</h1>
        <p>Используйте эту форму, чтобы зарегистрировать учетную запись с правильным хэшированием пароля.</p>

        <?php if ($message !== ''): ?>
            <p class="success-message" style="color: green; font-weight: bold;"><?= h($message) ?></p>
            <p><a href="admin/admin_login.php" class="button">Перейти ко входу в админку</a></p>
        <?php endif; ?>

        <?php if ($error !== ''): ?>
            <p class="error-message" style="color: red;"><?= h($error) ?></p>
        <?php endif; ?>

        <?php if ($message === ''): ?>
            <form method="post" class="checkout-form">
                <label for="login">Логин</label>
                <input id="login" name="login" type="text" maxlength="100" required>

                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="100" required>

                <label for="password">Пароль</label>
                <input id="password" name="password" type="password" required>

                <button type="submit">Добавить в базу</button>
            </form>
        <?php endif; ?>
    </section>
</main>

</body>
</html>