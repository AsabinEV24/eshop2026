
<?php

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/Eshop.php';

$eshop = new Eshop($pdo);

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Ошибка проверки формы. Обновите страницу и попробуйте снова.');
    }

    $customer = trim($_POST['customer'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $phone = trim($_POST['phone'] ?? '');
    $address = trim($_POST['address'] ?? '');
    $cart = $_SESSION['cart'] ?? [];

    if (
        $customer === '' || strlen($customer) > 255 ||
        !filter_var($email, FILTER_VALIDATE_EMAIL) || strlen($email) > 255 ||
        $phone === '' || strlen($phone) > 50 ||
        $address === '' || strlen($address) > 5000
    ) {
        $error = 'Проверьте правильность заполнения всех полей.';
    } elseif (!$cart) {
        $error = 'Ваша корзина пуста.';
    } else {
        try {
            $orderId = $eshop->createOrder(
                $customer,
                $email,
                $phone,
                $address,
                $cart
            );

            $_SESSION['cart'] = [];
            $_SESSION['last_order_id'] = $orderId;

            header('Location: checkout.php?success=1');
            exit;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $error = 'Не удалось оформить заказ. Проверьте данные и попробуйте снова.';
        }
    }
}

$success = isset($_GET['success'])
    && $_GET['success'] === '1'
    && !empty($_SESSION['last_order_id']);

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Оформление заказа — Книжный магазин</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="index.php">Книжный магазин</a>
    <nav>
        <a href="index.php">Каталог</a>
        <a href="cart.php">Корзина</a>
    </nav>
</header>

<main class="container">
    <?php if ($success): ?>
        <section class="success-panel">
            <h1>Спасибо за заказ!</h1>
            <p>Ваш заказ успешно сохранён.</p>
            <p>Номер заказа: <strong><?= h($_SESSION['last_order_id']) ?></strong></p>
            <a class="button" href="index.php">Вернуться в каталог</a>
        </section>
    <?php else: ?>
        <h1>Оформление заказа</h1>

        <?php if ($error !== ''): ?>
            <p class="error-message"><?= h($error) ?></p>
        <?php endif; ?>

        <form method="post" class="checkout-form">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">

            <label for="customer">Ваше имя</label>
            <input id="customer" name="customer" type="text"
                   maxlength="255" required
                   value="<?= h($_POST['customer'] ?? '') ?>">

            <label for="email">Email</label>
            <input id="email" name="email" type="email"
                   maxlength="255" required
                   value="<?= h($_POST['email'] ?? '') ?>">

            <label for="phone">Телефон</label>
            <input id="phone" name="phone" type="tel"
                   maxlength="50" required
                   value="<?= h($_POST['phone'] ?? '') ?>">

            <label for="address">Адрес доставки</label>
            <textarea id="address" name="address"
                      maxlength="5000" required><?= h($_POST['address'] ?? '') ?></textarea>

            <button type="submit">Подтвердить заказ</button>
        </form>

        <p><a href="cart.php">Вернуться в корзину</a></p>
    <?php endif; ?>
</main>
</body>
</html>
