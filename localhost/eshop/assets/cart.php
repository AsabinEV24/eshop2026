
<?php

require_once __DIR__ . '/../core/init.php';
require_once __DIR__ . '/../core/Eshop.php';

$eshop = new Eshop($pdo);

if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

function h($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token']) ? (string) $_POST['csrf_token'] : '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Ошибка проверки формы. Обновите страницу и попробуйте снова.');
    }

    $action = isset($_POST['action']) ? (string) $_POST['action'] : '';
    $id = filter_var($_POST['id'] ?? null, FILTER_VALIDATE_INT);

    if ($action === 'clear') {
        $_SESSION['cart'] = [];
    } elseif ($id !== false && $id !== null && $id > 0) {
        if ($action === 'add') {
            if ($eshop->getBookById($id) !== null) {
                $current = (int) ($_SESSION['cart'][$id] ?? 0);

                if ($current < 99) {
                    $_SESSION['cart'][$id] = $current + 1;
                }
            }
        } elseif ($action === 'remove') {
            unset($_SESSION['cart'][$id]);
        } elseif ($action === 'update') {
            $quantity = filter_var(
                $_POST['quantity'] ?? null,
                FILTER_VALIDATE_INT
            );

            if ($quantity === 0) {
                unset($_SESSION['cart'][$id]);
            } elseif ($quantity !== false && $quantity >= 1 && $quantity <= 99) {
                $_SESSION['cart'][$id] = $quantity;
            }
        }
    }

    header('Location: cart.php');
    exit;
}

$cart = $_SESSION['cart'];
$books = $eshop->getBooksByIds(array_keys($cart));
$total = 0;

foreach ($cart as $id => $quantity) {
    if (isset($books[$id])) {
        $total += (float) $books[$id]['price'] * (int) $quantity;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Корзина — Книжный магазин</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="index.php">Книжный магазин</a>
    <nav><a href="index.php">Каталог</a></nav>
</header>

<main class="container">
    <h1>Корзина покупок</h1>

    <?php if (!$cart || !$books): ?>
        <p>Корзина пока пуста.</p>
        <a class="button" href="index.php">Перейти в каталог</a>
    <?php else: ?>

        <?php foreach ($cart as $id => $quantity): ?>
            <?php if (isset($books[$id])): ?>
                <?php $book = $books[$id]; ?>
                <article class="book-card">
                    <h2><?= h($book['title']) ?></h2>
                    <p>Автор: <?= h($book['author']) ?></p>
                    <p>Цена за книгу: <?= number_format((float)$book['price'], 2, '.', ' ') ?></p>

                    <form method="post" class="inline-form">
                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="id" value="<?= (int)$id ?>">
                        <input type="hidden" name="action" value="update">

                        <label>
                            Количество:
                            <input type="number" name="quantity"
                                   min="0" max="99"
                                   value="<?= (int)$quantity ?>" required>
                        </label>
                        <button type="submit">Обновить</button>
                    </form>

                    <p>Сумма: <?= number_format((float)$book['price'] * (int)$quantity, 2, '.', ' ') ?></p>

                    <form method="post">
                        <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
                        <input type="hidden" name="id" value="<?= (int)$id ?>">
                        <input type="hidden" name="action" value="remove">
                        <button class="button-danger" type="submit">Удалить</button>
                    </form>
                </article>
            <?php endif; ?>
        <?php endforeach; ?>

        <h2>Итого: <?= number_format($total, 2, '.', ' ') ?></h2>

        <a class="button" href="checkout.php">Оформить заказ</a>

        <form method="post">
            <input type="hidden" name="csrf_token" value="<?= h($_SESSION['csrf_token']) ?>">
            <input type="hidden" name="action" value="clear">
            <button class="button-secondary" type="submit">Очистить корзину</button>
        </form>
    <?php endif; ?>
</main>
</body>
</html>
