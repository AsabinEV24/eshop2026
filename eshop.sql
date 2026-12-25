-- phpMyAdmin SQL Dump
-- version 5.2.0
-- https://www.phpmyadmin.net/
--
-- Хост: 127.0.0.1:3306
-- Время создания: Ноя 05 2026 г., 20:19
-- Версия сервера: 8.0.30
-- Версия PHP: 7.4.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- База данных: `eshop`
--

DELIMITER $$
--
-- Процедуры
--
CREATE DEFINER=`root`@`%` PROCEDURE `spAddItemToCatalog` (IN `p_title` VARCHAR(255), IN `p_author` VARCHAR(255), IN `p_price` DECIMAL(10,2), IN `p_pubyear` INT)   BEGIN
    INSERT INTO catalog (title, author, price, pubyear) 
    VALUES (p_title, p_author, p_price, p_pubyear);
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spGetAdmin` (IN `p_login` VARCHAR(100))   BEGIN
    SELECT * FROM admins WHERE login = p_login;
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spGetCatalog` ()   BEGIN
    SELECT * FROM catalog;
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spGetItemsForBasket` (IN `p_ids` TEXT)   BEGIN
    SET @sql = CONCAT('SELECT * FROM catalog WHERE FIND_IN_SET(id, "', p_ids, '")');
    PREPARE stmt FROM @sql;
    EXECUTE stmt;
    DEALLOCATE PREPARE stmt;
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spGetOrderedItems` (IN `p_order_id` VARCHAR(255))   BEGIN
    SELECT oi.*, c.title, c.price 
    FROM ordered_items oi 
    JOIN catalog c ON oi.item_id = c.id 
    WHERE oi.order_id = p_order_id;
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spGetOrders` ()   BEGIN
    SELECT * FROM orders ORDER BY id DESC;
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spSaveAdmin` (IN `p_login` VARCHAR(100), IN `p_password` VARCHAR(255), IN `p_email` VARCHAR(255))   BEGIN
    INSERT INTO admins (login, password, email) 
    VALUES (p_login, p_password, p_email);
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spSaveOrder` (IN `p_order_id` VARCHAR(255), IN `p_customer` VARCHAR(255), IN `p_email` VARCHAR(255), IN `p_phone` VARCHAR(50), IN `p_address` TEXT, IN `p_total_amount` DECIMAL(10,2))   BEGIN
    INSERT INTO orders (
        order_id,
        customer,
        email,
        phone,
        address,
        total_amount
    )
    VALUES (
        p_order_id,
        p_customer,
        p_email,
        p_phone,
        p_address,
        p_total_amount
    );
END$$

CREATE DEFINER=`root`@`%` PROCEDURE `spSaveOrderedItems` (IN `p_order_id` VARCHAR(255), IN `p_item_id` INT, IN `p_quantity` INT, IN `p_price` DECIMAL(10,2))   BEGIN
    INSERT INTO ordered_items (
        order_id,
        item_id,
        quantity,
        price
    )
    VALUES (
        p_order_id,
        p_item_id,
        p_quantity,
        p_price
    );
END$$

DELIMITER ;

-- --------------------------------------------------------

--
-- Структура таблицы `admins`
--

CREATE TABLE `admins` (
  `id` int NOT NULL,
  `login` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `admins`
--

INSERT INTO `admins` (`id`, `login`, `password`, `email`, `created`) VALUES
(1, 'admin', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin@eshop.local', '2026-11-05 11:48:33'),
(4, 'qqq', '$2y$10$0m6rH6t2toWsmxzLDCHal.NxvWfLY9row5v/D9MHinxfbbHqbXN0S', '111va@mail.ru', '2026-11-05 13:56:10');

-- --------------------------------------------------------

--
-- Структура таблицы `catalog`
--

CREATE TABLE `catalog` (
  `id` int NOT NULL,
  `title` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `author` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `pubyear` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `catalog`
--

INSERT INTO `catalog` (`id`, `title`, `author`, `price`, `pubyear`) VALUES
(1, 'Мастер и маргарита', 'Булгаков', '250.00', 2010),
(2, 'Мастер и маргарита', 'Булгаков', '250.00', 2010),
(3, 'Колобок', 'Народная сказка', '300.00', 2015),
(4, 'Колобок', 'Народная сказка', '300.00', 2015),
(5, 'Золотая рыбка', 'Пушкин', '500.00', 2000),
(6, 'Маша и Медведь', 'Народная сказка', '15.00', 2015),
(7, 'Золушка', 'Народная сказка', '250.00', 2019),
(8, 'Кот в сапогах', 'Народная сказка', '300.00', 2025),
(9, 'Курочка Ряба', 'Народная сказка', '50.00', 2000),
(10, 'Гуси-Лебеди', 'Народная сказка', '256.00', 2010),
(11, 'Красная Шапочка 2', 'Шарль Перро', '2563.00', 2003);

-- --------------------------------------------------------

--
-- Структура таблицы `ordered_items`
--

CREATE TABLE `ordered_items` (
  `id` int NOT NULL,
  `order_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `item_id` int NOT NULL,
  `quantity` int NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `ordered_items`
--

INSERT INTO `ordered_items` (`id`, `order_id`, `item_id`, `quantity`, `price`) VALUES
(1, '15180a78be3867933db0545a86e7e15b', 1, 10, '0.00'),
(2, '27f6e88d339ad024566aeb466bddcdf1', 7, 1, '250.00'),
(3, '27f6e88d339ad024566aeb466bddcdf1', 1, 1, '250.00'),
(4, '27f6e88d339ad024566aeb466bddcdf1', 6, 1, '15.00'),
(5, '27f6e88d339ad024566aeb466bddcdf1', 8, 1, '300.00'),
(6, '227c6775fdbdf5a1d0a5bd5bcfef8b56', 1, 1, '250.00'),
(7, '227c6775fdbdf5a1d0a5bd5bcfef8b56', 2, 1, '250.00'),
(8, '0f3e33390ae5efd2e2a414514333f56e', 4, 1, '300.00'),
(9, 'ff893623976edd6a19bd6dd61095b745', 1, 1, '250.00'),
(10, 'ff893623976edd6a19bd6dd61095b745', 2, 1, '250.00'),
(11, '72e3342b7e58dc85d55b61b7f7ac4cd3', 1, 10, '250.00'),
(12, '72e3342b7e58dc85d55b61b7f7ac4cd3', 2, 1, '250.00'),
(13, '5450b2aa11312daf968a421d59732ea3', 3, 1, '300.00');

-- --------------------------------------------------------

--
-- Структура таблицы `orders`
--

CREATE TABLE `orders` (
  `id` int NOT NULL,
  `order_id` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `customer` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `phone` varchar(50) COLLATE utf8mb4_unicode_ci NOT NULL,
  `address` text COLLATE utf8mb4_unicode_ci NOT NULL,
  `created` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `total_amount` decimal(10,2) NOT NULL DEFAULT '0.00'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Дамп данных таблицы `orders`
--

INSERT INTO `orders` (`id`, `order_id`, `customer`, `email`, `phone`, `address`, `created`, `total_amount`) VALUES
(1, '15180a78be3867933db0545a86e7e15b', 'Алексей', 'sa111@mail.ru', '1265656565', 'Москва', '2026-10-24 10:47:46', '0.00'),
(2, '27f6e88d339ad024566aeb466bddcdf1', 'Алексей', '8888@mail.ru', '454544545', 'Москва', '2026-10-24 12:58:20', '815.00'),
(3, '227c6775fdbdf5a1d0a5bd5bcfef8b56', 'Алексей', '44444a@mail.ru', '546546656', '7', '2026-10-24 13:25:50', '500.00'),
(4, '0f3e33390ae5efd2e2a414514333f56e', 'Алексей', '4555@mail.ru', '154554', 'москва', '2026-10-24 14:25:28', '300.00'),
(5, 'ff893623976edd6a19bd6dd61095b745', 'Алексей', '88666a@mail.ru', '544656', '7', '2026-10-24 14:28:37', '500.00'),
(6, '72e3342b7e58dc85d55b61b7f7ac4cd3', 'Линда', '44va@mail.ru', '75759004', '7', '2026-11-05 11:23:03', '2750.00'),
(7, '5450b2aa11312daf968a421d59732ea3', 'Алексей', '777@mail.ru', '365465', '7', '2026-11-05 16:43:15', '300.00');

--
-- Индексы сохранённых таблиц
--

--
-- Индексы таблицы `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `catalog`
--
ALTER TABLE `catalog`
  ADD PRIMARY KEY (`id`);

--
-- Индексы таблицы `ordered_items`
--
ALTER TABLE `ordered_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_ordered_items_catalog` (`item_id`),
  ADD KEY `fk_ordered_items_orders` (`order_id`);

--
-- Индексы таблицы `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_id` (`order_id`);

--
-- AUTO_INCREMENT для сохранённых таблиц
--

--
-- AUTO_INCREMENT для таблицы `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT для таблицы `catalog`
--
ALTER TABLE `catalog`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT для таблицы `ordered_items`
--
ALTER TABLE `ordered_items`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT для таблицы `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Ограничения внешнего ключа сохраненных таблиц
--

--
-- Ограничения внешнего ключа таблицы `ordered_items`
--
ALTER TABLE `ordered_items`
  ADD CONSTRAINT `fk_ordered_items_catalog` FOREIGN KEY (`item_id`) REFERENCES `catalog` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_ordered_items_orders` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
