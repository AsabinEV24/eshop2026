<?php



class Eshop
{
    private ?PDO $db = null;
    private static ?PDO $staticDb = null;

    public function __construct(?PDO $db = null)
    {
        if ($db !== null) {
            $this->db = $db;
        } elseif (self::$staticDb !== null) {
            $this->db = self::$staticDb;
        } else {
            throw new RuntimeException('Соединение с базой данных не установлено.');
        }
    }

    /**
     * 1. Статический метод инициализации соединения с БД (по методичке).
     */
    public static function init(array $db): void
    {
        $host = $db['host'] ?? 'localhost';
        $dbname = $db['dbname'] ?? 'eshop';
        $user = $db['user'] ?? 'root';
        $pass = $db['pass'] ?? '';

        self::$staticDb = new PDO(
            "mysql:host=$host;dbname=$dbname;charset=utf8mb4",
            $user,
            $pass,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]
        );
    }

    /**
     * Получить соединение (для совместимости)
     */
    private function getDb(): PDO
    {
        return $this->db ?? self::$staticDb;
    }

    /**
     * 2. Выборка каталога в виде итератора объектов Book (требование методички).
     */
    public function getItemsFromCatalog(): IteratorIterator
    {
        $db = $this->getDb();
        $stmt = $db->prepare('CALL spGetCatalog()');
        $stmt->execute();

        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        $books = [];
        foreach ($rows as $row) {
            $books[] = new Book(
                (string) $row['title'],
                (string) $row['author'],
                (string) $row['price'],
                (int) $row['pubyear'],
                (int) $row['id']
            );
        }

        return new IteratorIterator(new ArrayIterator($books));
    }

    /**
     * Старый метод каталога (оставляем для обратной совместимости).
     */
    public function getCatalog(): array
    {
        $iterator = $this->getItemsFromCatalog();
        $result = [];
        foreach ($iterator as $book) {
            $result[] = [
                'id' => $book->getId(),
                'title' => $book->getTitle(),
                'author' => $book->getAuthor(),
                'price' => $book->getPrice(),
                'pubyear' => $book->getPubyear(),
            ];
        }
        return $result;
    }

    /**
     * Добавление книги через объект Book (или параметры).
     */
    public function addBook($titleOrBook, string $author = '', string $price = '', int $pubyear = 0): void
    {
        if ($titleOrBook instanceof Book) {
            $title = $titleOrBook->getTitle();
            $author = $titleOrBook->getAuthor();
            $price = $titleOrBook->getPrice();
            $pubyear = $titleOrBook->getPubyear();
        } else {
            $title = (string) $titleOrBook;
        }

        $db = $this->getDb();
        $stmt = $db->prepare('CALL spAddItemToCatalog(?, ?, ?, ?)');

        try {
            $stmt->execute([
                trim($title),
                trim($author),
                $price,
                $pubyear
            ]);
        } finally {
            $stmt->closeCursor();
        }
    }

    public function getBookById(int $id): ?array
    {
        $db = $this->getDb();
        $stmt = $db->prepare('SELECT id, title, author, price, pubyear FROM catalog WHERE id = ?');
        $stmt->execute([$id]);
        $book = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        return $book ?: null;
    }

    public function getBooksByIds(array $ids): array
    {
        $ids = array_values(array_unique(array_filter(
            array_map('intval', $ids),
            static fn (int $id): bool => $id > 0
        )));

        if ($ids === []) {
            return [];
        }

        $placeholders = implode(', ', array_fill(0, count($ids), '?'));
        $db = $this->getDb();
        $stmt = $db->prepare("SELECT id, title, author, price, pubyear FROM catalog WHERE id IN ($placeholders)");
        $stmt->execute($ids);

        $books = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $book) {
            $books[(int) $book['id']] = $book;
        }
        $stmt->closeCursor();

        return $books;
    }

    /**
     * 3. Методы для работы с корзиной (требование методички).
     */
    public function addItemToBasket(int $id): void
    {
        Basket::add($id);
    }

    public function removeItemFromBasket(int $id): void
    {
        Basket::remove($id);
    }

    public function getItemsFromBasket(): array
    {
        return Basket::getItems();
    }

    /**
     * 4. Сохранение заказа с использованием объекта Order (требование методички).
     */
    public function saveOrder(Order $order): string
    {
        $cart = $order->getItems();
        if ($cart === []) {
            throw new RuntimeException('Корзина пуста.');
        }

        $db = $this->getDb();
        $db->beginTransaction();

        try {
            $orderId = $order->getId() !== '' ? $order->getId() : bin2hex(random_bytes(16));
            $totalCents = 0;
            $orderItems = [];

            $bookStmt = $db->prepare('SELECT id, price FROM catalog WHERE id = ? FOR UPDATE');

            foreach ($cart as $id => $quantity) {
                $id = filter_var($id, FILTER_VALIDATE_INT);
                $quantity = filter_var($quantity, FILTER_VALIDATE_INT);

                if ($id === false || $id === null || $id < 1 || $quantity === false || $quantity === null || $quantity < 1 || $quantity > 99) {
                    throw new RuntimeException('Некорректные данные корзины.');
                }

                $bookStmt->execute([$id]);
                $book = $bookStmt->fetch(PDO::FETCH_ASSOC);
                $bookStmt->closeCursor();

                if (!$book) {
                    throw new RuntimeException('Одна из книг больше недоступна.');
                }

                $price = (string) $book['price'];
                $parts = explode('.', $price, 2);
                $whole = (int) $parts[0];
                $fraction = isset($parts[1]) ? str_pad($parts[1], 2, '0') : '00';

                $priceCents = $whole * 100 + (int) $fraction;
                $totalCents += $priceCents * $quantity;

                $orderItems[] = [
                    'id' => (int) $id,
                    'quantity' => (int) $quantity,
                    'price' => number_format($priceCents / 100, 2, '.', '')
                ];
            }

            $totalAmount = number_format($totalCents / 100, 2, '.', '');

            // Вызов хранимой процедуры spSaveOrder
            $orderStmt = $db->prepare('CALL spSaveOrder(?, ?, ?, ?, ?, ?)');
            try {
                $orderStmt->execute([
                    $orderId,
                    trim($order->getCustomer()),
                    trim($order->getEmail()),
                    trim($order->getPhone()),
                    trim($order->getAddress()),
                    $totalAmount
                ]);
            } finally {
                $orderStmt->closeCursor();
            }

            // Вызов хранимой процедуры spSaveOrderedItems
            $itemStmt = $db->prepare('CALL spSaveOrderedItems(?, ?, ?, ?)');
            try {
                foreach ($orderItems as $item) {
                    $itemStmt->execute([
                        $orderId,
                        $item['id'],
                        $item['quantity'],
                        $item['price']
                    ]);
                    $itemStmt->closeCursor();
                }
            } finally {
                $itemStmt->closeCursor();
            }

            $db->commit();
            Basket::clear(); // Очищаем корзину после заказа

            return $orderId;
        } catch (Throwable $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            throw $e;
        }
    }

    /**
     * Старый метод createOrder (перенаправляет на saveOrder для совместимости).
     */
    public function createOrder(string $customer, string $email, string $phone, string $address, array $cart): string
    {
        $order = new Order($customer, $email, $phone, $address, $cart);
        return $this->saveOrder($order);
    }

    /**
     * Получение всех заказов в виде итератора (требование методички).
     */
    public function getOrders(): IteratorIterator
    {
        $db = $this->getDb();
        $stmt = $db->query('SELECT id, order_id, customer, email, phone, address, created, total_amount FROM orders ORDER BY created DESC, id DESC');
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        $orders = [];
        foreach ($rows as $row) {
            // Подтягиваем позиции заказа
            $itemsStmt = $db->prepare('SELECT oi.item_id, oi.quantity, oi.price FROM ordered_items oi WHERE oi.order_id = ?');
            $itemsStmt->execute([$row['order_id']]);
            $itemsData = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);
            $itemsStmt->closeCursor();

            $items = [];
            foreach ($itemsData as $item) {
                $items[$item['item_id']] = (int) $item['quantity'];
            }

            $orderObj = new Order(
                (string) $row['customer'],
                (string) $row['email'],
                (string) $row['phone'],
                (string) $row['address'],
                $items,
                (string) $row['order_id'],
                (string) $row['created']
            );
            $orders[] = $orderObj;
        }

        return new IteratorIterator(new ArrayIterator($orders));
    }

    /**
     * 5. Методы для работы с пользователями/админами (требование методички).
     */
    public function createHash(string $password): string
    {
        return password_hash($password, PASSWORD_DEFAULT);
    }

    public function userAdd(User $user): void
    {
    $db = $this->getDb();
    $stmt = $db->prepare('CALL spSaveAdmin(?, ?, ?)');
    try {
        $stmt->execute([
            $user->getLogin(),
            $user->getPassword(), // уже хэш
            $user->getEmail()
        ]);
    } finally {
        $stmt->closeCursor();
    }
    }

    public function userCheck(User $user): bool
    {
        $db = $this->getDb();
        $stmt = $db->prepare('SELECT password FROM admins WHERE login = ? LIMIT 1');
        $stmt->execute([$user->getLogin()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if ($row && password_verify($user->getPassword(), $row['password'])) {
            return true;
        }
        return false;
    }

    public function userGet(User $user): ?User
    {
        $db = $this->getDb();
        $stmt = $db->prepare('SELECT id, login, password, email, created FROM admins WHERE login = ? LIMIT 1');
        $stmt->execute([$user->getLogin()]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $stmt->closeCursor();

        if (!$row) {
            return null;
        }

        return new User(
            (string) $row['login'],
            (string) $row['password'],
            (string) $row['email'],
            (int) $row['id'],
            (string) $row['created']
        );
    }

    public function isAdmin(): bool
    {
        return !empty($_SESSION['admin_id']);
    }

    public function logIn(User $user): void
    {
        $dbUser = $this->userGet($user);
        if ($dbUser && $dbUser->getId()) {
            session_regenerate_id(true);
            $_SESSION['admin_id'] = $dbUser->getId();
            $_SESSION['admin_login'] = $dbUser->getLogin();
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
    }

    public function logOut(): void
    {
        unset($_SESSION['admin_id'], $_SESSION['admin_login']);
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
}