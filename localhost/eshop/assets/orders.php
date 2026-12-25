
<?php

require_once __DIR__ . '/../core/init.php';

if (empty($_SESSION['admin_id'])) {
    http_response_code(403);
    exit('Доступ запрещён. Войдите как администратор.');
}

function h($value): string
{
    return htmlspecialchars(
        (string) $value,
        ENT_QUOTES,
        'UTF-8'
    );
}

try {
    $stmt = $pdo->query(
        'SELECT
            id,
            order_id,
            customer,
            email,
            phone,
            address,
            created,
            total_amount
         FROM orders
         ORDER BY created DESC, id DESC'
    );

    $orders = $stmt->fetchAll();

    $itemsStmt = $pdo->prepare(
        'SELECT
            oi.item_id,
            oi.quantity,
            oi.price,
            c.title,
            c.author
         FROM ordered_items oi
         LEFT JOIN catalog c ON c.id = oi.item_id
         WHERE oi.order_id = ?
         ORDER BY oi.id'
    );
} catch (Throwable $e) {
    error_log($e->getMessage());
    http_response_code(500);
    exit('Не удалось загрузить заказы.');
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Заказы — Книжный магазин</title>
    <link rel="stylesheet" href="style.css">
</head>


<header class="site-header">
    <a class="logo" href="index.php">Книжный магазин</a>

    <nav>
        <a href="index.php">Каталог</a>
        <a href="orders.php">Заказы</a>

        <form method="post" action="admin_logout.php" style="display: inline;">
            <input
                type="hidden"
                name="csrf_token"
                value="<?= htmlspecialchars(
                    $_SESSION['csrf_token'],
                    ENT_QUOTES,
                    'UTF-8'
                ) ?>"
            >
            <button type="submit">Выйти из админки</button>
        </form>
    </nav>
</header>

<body>
<main class="container">
    <h1>Заказы покупателей</h1>

    <p>
        Всего заказов:
        <strong><?= count($orders) ?></strong>
    </p>

    <?php if (!$orders): ?>
        <p>Заказов пока нет.</p>
    <?php else: ?>

        <?php foreach ($orders as $order): ?>
            <article class="book-card">
                <h2>
                    Заказ №<?= h($order['order_id']) ?>
                </h2>

                <p>
                    <strong>Дата:</strong>
                    <?= h($order['created']) ?>
                </p>

                <p>
                    <strong>Покупатель:</strong>
                    <?= h($order['customer']) ?>
                </p>

                <p>
                    <strong>Email:</strong>
                    <?= h($order['email']) ?>
                </p>

                <p>
                    <strong>Телефон:</strong>
                    <?= h($order['phone']) ?>
                </p>

                <p>
                    <strong>Адрес доставки:</strong><br>
                    <?= nl2br(h($order['address'])) ?>
                </p>

                <h3>Состав заказа</h3>

                <?php
                $itemsStmt->execute([$order['order_id']]);
                $items = $itemsStmt->fetchAll();
                $itemsStmt->closeCursor();
                ?>

                <?php if (!$items): ?>
                    <p>Позиции заказа не найдены.</p>
                <?php else: ?>
                    <?php foreach ($items as $item): ?>
                        <?php
                        $quantity = (int) $item['quantity'];
                        $price = (float) $item['price'];
                        $lineTotal = $price * $quantity;
                        ?>

                        <div>
                            <strong>
                                <?= h(
                                    $item['title']
                                    ?? 'Книга удалена из каталога'
                                ) ?>
                            </strong>

                            <?php if (!empty($item['author'])): ?>
                                — <?= h($item['author']) ?>
                            <?php endif; ?>

                            <p>
                                Цена:
                                <?= number_format($price, 2, '.', ' ') ?>
                                × <?= $quantity ?>
                                =
                                <?= number_format($lineTotal, 2, '.', ' ') ?>
                            </p>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>

                <h3>
                    Итого:
                    <?= number_format(
                        (float) $order['total_amount'],
                        2,
                        '.',
                        ' '
                    ) ?>
                </h3>
            </article>
        <?php endforeach; ?>

    <?php endif; ?>
</main>

</body>
</html>
