<?php



// Запускаем сессию для авторизации и данных пользователя.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Подключаем необходимые классы ядра, чтобы они были доступны везде
require_once __DIR__ . '/Book.php';
require_once __DIR__ . '/Order.php';
require_once __DIR__ . '/User.php';
require_once __DIR__ . '/Basket.php';
require_once __DIR__ . '/Eshop.php';

// Массив настроек подключения к базе данных для локального Open Server.
$dbConfig = [
    'host' => 'localhost',
    'dbname' => 'eshop',
    'user' => 'root',
    'pass' => ''
];

try {
    // Вызываем статический метод init класса Eshop по требованию методички
    Eshop::init($dbConfig);

    // Для обратной совместимости с существующими скриптами, которым нужен объект $pdo:
    // (Хотя можно обращаться и через методы Eshop, это гарантирует, что старый код не сломается)
    // Создаем экземпляр Eshop, который внутри себя подхватит статическое соединение.
    $eshop = new Eshop();
    
    // Если в каком-то старом скрипте напрямую используется переменная $pdo, 
    // мы можем получить ее через рефлексию или передать, но лучше инициализировать PDO прямо через конфиг:
    $pdo = new PDO(
        'mysql:host=' . $dbConfig['host'] . ';dbname=' . $dbConfig['dbname'] . ';charset=utf8mb4',
        $dbConfig['user'],
        $dbConfig['pass'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );

    // Инициализируем корзину (согласно методичке, вызывается после инициализации Eshop/БД)
    Basket::init();

} catch (Throwable $e) {
    error_log($e->getMessage());

    http_response_code(500);
    exit('Не удалось подключиться к базе данных. Проверьте настройки подключения.');
}