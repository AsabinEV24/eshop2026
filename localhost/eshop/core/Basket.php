
<?php


class Basket
{
    private static array $items = [];

    private const COOKIE_NAME = 'eshop';
    private const COOKIE_LIFETIME = 2592000; // 30 дней

    /**
     * Загружает корзину из cookie или создаёт новую.
     */
    public static function init(): void
    {
        if (isset($_COOKIE[self::COOKIE_NAME])) {
            self::read();
        } else {
            self::create();
        }
    }

    /**
     * Создаёт пустую корзину с уникальным идентификатором.
     */
    public static function create(): void
    {
        self::$items = [
            'order-id' => bin2hex(random_bytes(16))
        ];

        self::save();
    }

    /**
     * Читает корзину из cookie.
     */
    public static function read(): void
    {
        $cookie = $_COOKIE[self::COOKIE_NAME] ?? '';

        if (!is_string($cookie) || $cookie === '') {
            self::create();
            return;
        }

        $data = json_decode($cookie, true);

        if (!is_array($data) || !isset($data['order-id'])) {
            self::create();
            return;
        }

        $orderId = $data['order-id'];

        if (!is_string($orderId) || $orderId === '') {
            self::create();
            return;
        }

        $items = [
            'order-id' => $orderId
        ];

        foreach ($data as $id => $quantity) {
            if ($id === 'order-id') {
                continue;
            }

            if (
                filter_var($id, FILTER_VALIDATE_INT) === false ||
                (int) $id < 1 ||
                filter_var($quantity, FILTER_VALIDATE_INT) === false ||
                (int) $quantity < 1 ||
                (int) $quantity > 99
            ) {
                continue;
            }

            $items[(int) $id] = (int) $quantity;
        }

        self::$items = $items;
    }

    /**
     * Добавляет одну книгу в корзину.
     */
    public static function add(int $itemId): void
    {
        if ($itemId < 1) {
            throw new InvalidArgumentException(
                'Некорректный идентификатор книги.'
            );
        }

        if (!isset(self::$items['order-id'])) {
            self::create();
        }

        $quantity = (int) (self::$items[$itemId] ?? 0);

        if ($quantity >= 99) {
            throw new RuntimeException(
                'Нельзя добавить больше 99 экземпляров одной книги.'
            );
        }

        self::$items[$itemId] = $quantity + 1;

        self::save();
    }

    /**
     * Удаляет книгу из корзины полностью.
     */
    public static function remove(int $itemId): void
    {
        unset(self::$items[$itemId]);

        self::save();
    }

    /**
     * Сохраняет корзину в cookie.
     */
    public static function save(): void
    {
        if (!isset(self::$items['order-id'])) {
            self::create();
            return;
        }

        $value = json_encode(
            self::$items,
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
        );

        $secure = !empty($_SERVER['HTTPS'])
            && $_SERVER['HTTPS'] !== 'off';

        setcookie(
            self::COOKIE_NAME,
            $value,
            [
                'expires' => time() + self::COOKIE_LIFETIME,
                'path' => '/',
                'secure' => $secure,
                'httponly' => true,
                'samesite' => 'Lax'
            ]
        );

        // Обновляем значение для текущего запроса.
        $_COOKIE[self::COOKIE_NAME] = $value;
    }

    /**
     * Возвращает все позиции корзины.
     */
    public static function getItems(): array
    {
        return self::$items;
    }

    /**
     * Возвращает количество экземпляров конкретной книги.
     */
    public static function getQuantity(int $itemId): int
    {
        return (int) (self::$items[$itemId] ?? 0);
    }

    /**
     * Очищает позиции, сохраняя идентификатор корзины.
     */
    public static function clear(): void
    {
        $orderId = self::$items['order-id']
            ?? bin2hex(random_bytes(16));

        self::$items = [
            'order-id' => $orderId
        ];

        self::save();
    }
}
