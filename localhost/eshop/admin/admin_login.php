<?php
require_once __DIR__ . '/../core/init.php';

if (!empty($_SESSION['admin_id'])) {
    header('Location: orders.php');
    exit;
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = (string) ($_POST['csrf_token'] ?? '');

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Ошибка проверки формы. Обновите страницу.');
    }

    $login = trim($_POST['login'] ?? '');
    $password = (string) ($_POST['password'] ?? '');

    if ($login === '' || $password === '') {
        $error = 'Введите логин и пароль.';
    } else {
        try {
            // Прямой выбор администратора из базы по логину
            $stmt = $pdo->prepare('SELECT id, login, password FROM admins WHERE login = ? LIMIT 1');
            $stmt->execute([$login]);
            $admin = $stmt->fetch();

            // Проверяем существование админа и совпадение хэша пароля
            if ($admin && password_verify($password, $admin['password'])) {
                session_regenerate_id(true);

                $_SESSION['admin_id'] = (int) $admin['id'];
                $_SESSION['admin_login'] = $admin['login'];
                $_SESSION['csrf_token'] = bin2hex(random_bytes(32));

                header('Location:/eshop/assets/index.php');
                exit;
            }

            $error = 'Неверный логин или пароль.';
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Ошибка авторизации. Попробуйте позже.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <title>Вход администратора — Книжный магазин</title>
    

<style>

* {
    box-sizing: border-box;
}

:root {
    --primary: #315c4b;
    --primary-dark: #244538;
    --background: #f6f5f0;
    --surface: #ffffff;
    --text: #242a26;
    --muted: #6d756f;
    --border: #e2e5df;
    --danger: #a53b3b;
}

body {
    margin: 0;
    background: var(--background);
    color: var(--text);
    font-family: Arial, Helvetica, sans-serif;
    line-height: 1.6;
}

a {
    color: var(--primary);
    text-decoration: none;
}

a:hover {
    text-decoration: underline;
}

.site-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
    padding: 18px max(5%, calc((100% - 1100px) / 2));
    background: var(--surface);
    border-bottom: 1px solid var(--border);
}

.logo {
    font-size: 21px;
    font-weight: 700;
    color: var(--primary-dark);
}

.site-header nav {
    display: flex;
    gap: 20px;
    flex-wrap: wrap;
}

.container {
    width: min(1100px, 90%);
    margin: 35px auto;
    min-height: 60vh;
}

.hero {
    padding: 32px;
    margin-bottom: 30px;
    background: #e7eee7;
    border-radius: 16px;
}

.hero h1 {
    margin-top: 0;
    font-size: clamp(28px, 4vw, 42px);
}

.hero p {
    color: var(--muted);
}

.book-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
    margin: 24px 0 40px;
}

.book-card {
    padding: 22px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 14px;
    box-shadow: 0 4px 14px rgba(25, 40, 30, 0.04);
}

.book-card h2,
.book-card h3 {
    margin-top: 10px;
    overflow-wrap: anywhere;
}

.book-cover {
    display: grid;
    place-items: center;
    min-height: 110px;
    background: #eef1e9;
    border-radius: 10px;
    font-size: 44px;
}

.price {
    color: var(--primary);
    font-size: 22px;
    font-weight: 700;
}

button,
.button {
    display: inline-block;
    padding: 11px 18px;
    border: 0;
    border-radius: 8px;
    background: var(--primary);
    color: white;
    font: inherit;
    font-weight: 600;
    cursor: pointer;
    text-align: center;
}

button:hover,
.button:hover {
    background: var(--primary-dark);
    text-decoration: none;
}

.button-secondary {
    margin-top: 12px;
    background: #68736b;
}

.button-danger {
    background: var(--danger);
}

.checkout-form {
    display: grid;
    gap: 10px;
    max-width: 550px;
    margin: 20px 0;
}

input,
textarea {
    width: 100%;
    padding: 11px 12px;
    border: 1px solid #cdd4cd;
    border-radius: 8px;
    background: white;
    color: var(--text);
    font: inherit;
}

input:focus,
textarea:focus {
    outline: 2px solid #9db9a5;
    outline-offset: 1px;
}

textarea {
    min-height: 110px;
    resize: vertical;
}

label {
    font-weight: 600;
}

.inline-form {
    display: flex;
    align-items: end;
    gap: 10px;
    flex-wrap: wrap;
    margin: 15px 0;
}

.inline-form label {
    flex: 1;
    min-width: 130px;
}

.inline-form input {
    margin-top: 5px;
}

.admin-section {
    margin: 40px 0;
    padding: 22px;
    background: var(--surface);
    border: 1px solid var(--border);
    border-radius: 12px;
}

.admin-section summary {
    cursor: pointer;
    font-weight: 700;
}

.success-message,
.error-message,
.success-panel {
    padding: 16px 20px;
    margin: 20px 0;
    border-radius: 10px;
}

.success-message,
.success-panel {
    background: #e3f2e7;
    color: #245536;
}

.error-message {
    background: #fbe9e7;
    color: #8a2929;
}

.site-footer {
    padding: 25px;
    background: var(--surface);
    border-top: 1px solid var(--border);
    text-align: center;
    color: var(--muted);
}

@media (max-width: 600px) {
    .site-header {
        align-items: flex-start;
        flex-direction: column;
    }

    .container {
        width: 92%;
        margin: 22px auto;
    }

    .hero {
        padding: 22px;
    }

    .book-grid {
        grid-template-columns: 1fr;
    }

    .inline-form {
        align-items: stretch;
        flex-direction: column;
    }
}


</style>



</head>
<body>

<header class="site-header">
    <a class="logo" href="../index.php">Книжный магазин</a>
</header>

<main class="container">
    <section class="success-panel">
        <h1>Вход администратора</h1>

        <?php if ($error !== ''): ?>
            <p class="error-message" style="color: red;"><?= h($error) ?></p>
        <?php endif; ?>

        <form method="post" class="checkout-form">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

            <label for="login">Логин</label>
            <input id="login" name="login" type="text" required>

            <label for="password">Пароль</label>
            <input id="password" name="password" type="password" required>

            <button type="submit">Войти</button>
        </form>
    </section>
</main>

</body>
</html>