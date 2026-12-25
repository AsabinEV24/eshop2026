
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

$isAdmin = !empty($_SESSION['admin_id']);

$message = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $token = isset($_POST['csrf_token'])
        ? (string) $_POST['csrf_token']
        : '';

    if (!hash_equals($_SESSION['csrf_token'], $token)) {
        http_response_code(403);
        exit('Ошибка проверки формы. Обновите страницу и попробуйте снова.');
    }

    $action = isset($_POST['action'])
        ? (string) $_POST['action']
        : '';

    if ($action === 'add_to_cart') {
        $id = filter_var(
            $_POST['id'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $id !== false &&
            $id !== null &&
            $id > 0 &&
            $eshop->getBookById($id) !== null
        ) {
            $quantity = (int) ($_SESSION['cart'][$id] ?? 0);

            if ($quantity < 99) {
                $_SESSION['cart'][$id] = $quantity + 1;
                $message = 'Книга добавлена в корзину.';
            } else {
                $error = 'Максимальное количество одной книги — 99.';
            }
        } else {
            $error = 'Книга не найдена.';
        }
    } elseif ($action === 'add_book') {

        // Серверная проверка: добавлять книги может только администратор.
        if (empty($_SESSION['admin_id'])) {
            http_response_code(403);
            exit('Доступ запрещён. Войдите как администратор.');
        }

        $title = trim($_POST['title'] ?? '');
        $author = trim($_POST['author'] ?? '');
        $price = trim($_POST['price'] ?? '');

        $pubyear = filter_var(
            $_POST['pubyear'] ?? null,
            FILTER_VALIDATE_INT
        );

        if (
            $title === '' ||
            strlen($title) > 255 ||
            $author === '' ||
            strlen($author) > 255 ||
            !preg_match('/^\d{1,8}(?:[.,]\d{1,2})?$/', $price) ||
            $pubyear === false ||
            $pubyear === null ||
            $pubyear < 1 ||
            $pubyear > (int) date('Y')
        ) {
            $error = 'Проверьте поля. Укажите корректные название, автора, цену и год издания.';
        } else {
            try {
                $eshop->addBook(
                    $title,
                    $author,
                    str_replace(',', '.', $price),
                    $pubyear
                );

                $message = 'Книга успешно добавлена в каталог.';
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $error = 'Не удалось добавить книгу.';
            }
        }
    }
}

$books = $eshop->getCatalog();
$cartCount = array_sum($_SESSION['cart']);

?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Книжный магазин</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

<header class="site-header">
    <a class="logo" href="index.php">Книжный магазин</a>

    <nav>
        <a href="index.php">Каталог</a>
        <a href="cart.php">Корзина (<?= (int) $cartCount ?>)</a>

        
<?php if ($isAdmin): ?>
    <a href="orders.php">Заказы</a>

    <form method="post" action="admin_logout.php" style="display: inline;">
        <input
            type="hidden"
            name="csrf_token"
            value="<?= h($_SESSION['csrf_token']) ?>"
        >
        <button type="submit">Выйти из админки</button>
    </form>
<?php else: ?>
    <a href="/eshop/admin/admin_login.php">Вход администратора</a>
<?php endif; ?>

	
	
	</nav>
</header>

<main class="container">

    <section class="hero">
        <h1>Книжный магазин</h1>
        <p>Выбирайте книги и оформляйте заказ онлайн.</p>
    </section>

    <?php if ($message !== ''): ?>
        <p class="success-message"><?= h($message) ?></p>
    <?php endif; ?>

    <?php if ($error !== ''): ?>
        <p class="error-message"><?= h($error) ?></p>
    <?php endif; ?>

    <h2>Каталог книг</h2>

    <?php if (!$books): ?>
        <p>Каталог пока пуст.</p>
    <?php else: ?>
        <section class="book-grid">
            <?php foreach ($books as $book): ?>
                <article class="book-card">
                    <div class="book-cover" aria-hidden="true">📚</div>

                    <h3><?= h($book['title']) ?></h3>
                    <p>Автор: <?= h($book['author']) ?></p>
                    <p>Год издания: <?= h($book['pubyear']) ?></p>

                    <p class="price">
                        <?= number_format((float) $book['price'], 2, '.', ' ') ?>
                    </p>

                    <form method="post">
                        <input
                            type="hidden"
                            name="csrf_token"
                            value="<?= h($_SESSION['csrf_token']) ?>"
                        >

                        <input type="hidden" name="action" value="add_to_cart">

                        <input
                            type="hidden"
                            name="id"
                            value="<?= (int) $book['id'] ?>"
                        >

                        <button type="submit">В корзину</button>
                    </form>
                </article>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <?php if ($isAdmin): ?>
        <details class="admin-section">
            <summary>Добавить книгу в каталог</summary>

            <form method="post" class="checkout-form">
                <input
                    type="hidden"
                    name="csrf_token"
                    value="<?= h($_SESSION['csrf_token']) ?>"
                >

                <input type="hidden" name="action" value="add_book">

                <label for="title">Название книги</label>
                <input
                    id="title"
                    name="title"
                    maxlength="255"
                    required
                >

                <label for="author">Автор</label>
                <input
                    id="author"
                    name="author"
                    maxlength="255"
                    required
                >

                <label for="price">Цена</label>
                <input
                    id="price"
                    name="price"
                    inputmode="decimal"
                    placeholder="19.99"
                    required
                >

                <label for="pubyear">Год издания</label>
                <input
                    id="pubyear"
                    name="pubyear"
                    type="number"
                    min="1"
                    max="<?= (int) date('Y') ?>"
                    required
                >

                <button type="submit">Добавить книгу</button>
            </form>
        </details>
    <?php endif; ?>

</main>

<footer class="site-footer">
    <p>Книжный магазин · <?= date('Y') ?></p>
</footer>

</body>
</html>
