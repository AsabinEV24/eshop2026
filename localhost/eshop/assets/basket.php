<?php

require_once __DIR__ . '/../core/init.php';

// Инициализируем корзину (загружаем из куки или создаем новую)
Basket::init();

$eshop = new Eshop($pdo);

// Получаем элементы корзины (массив [id_книги => количество, 'order-id' => '...'])
$cartItems = Basket::getItems();

// Выделяем ID товаров (всё, кроме служебного ключа 'order-id')
$bookIds = array_keys(array_filter($cartItems, static fn($key) => $key !== 'order-id', ARRAY_FILTER_USE_KEY));

// Подтягиваем данные о книгах из базы данных
$books = $eshop->getBooksByIds($bookIds);
$total = 0;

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
    <title>Корзина — Книжный магазин</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
<header class="site-header">
    <a class="logo" href="index.php">Книжный магазин</a>
    <nav>
        <a href="index.php">Каталог</a>
    </nav>
</header>

<main class="container">
    <h1>Корзина покупок</h1>

    <?php if (empty($bookIds) || empty($books)): ?>
        <p>Ваша корзина пока пуста.</p>
        <a class="button" href="index.php">Перейти в каталог</a>
    <?php else: ?>
        <table class="cart-table">
            <thead>
                <tr>
                    <th>Название</th>
                    <th>Автор</th>
                    <th>Цена</th>
                    <th>Количество</th>
                    <th>Сумма</th>
                    <th>Действие</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($cartItems as $id => $quantity): 
                    if ($id === 'order-id' || !isset($books[$id])) {
                        continue;
                    }
                    $book = $books[$id];
                    $sum = (float) $book['price'] * (int) $quantity;
                    $total += $sum;
                ?>
                    <tr>
                        <td><?= h($book['title']) ?></td>
                        <td><?= h($book['author']) ?></td>
                        <td><?= number_format((float) $book['price'], 2, '.', ' ') ?> руб.</td>
                        <td><?= (int) $quantity ?></td>
                        <td><?= number_format($sum, 2, '.', ' ') ?> руб.</td>
                        <td>
                            <!-- Ссылка на удаление товара через метод Basket/Eshop -->
                            <form method="post" action="cart_action.php" style="display:inline;">
                                <input type="hidden" name="action" value="remove">
                                <input type="hidden" name="id" value="<?= (int) $id ?>">
                                <button type="submit" class="button-danger">Удалить</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <h2>Итого: <?= number_format($total, 2, '.', ' ') ?> руб.</h2>

        <div class="cart-actions">
            <a class="button" href="checkout.php">Оформить заказ</a>
            <form method="post" action="cart_action.php" style="display:inline;">
                <input type="hidden" name="action" value="clear">
                <button type="submit" class="button-secondary">Очистить корзину</button>
            </form>
        </div>
    <?php endif; ?>
</main>
</body>
</html>