<?php
session_start();
require_once "cart_functions.php";

header('Content-Type: application/json');

// Добавляем защиту от повторной отправки
if (!isset($_SESSION['last_cart_add'])) {
    $_SESSION['last_cart_add'] = [];
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Неверный метод запроса']);
    exit();
}

$product_id = isset($_POST['product_id']) ? intval($_POST['product_id']) : 0;
$quantity = isset($_POST['quantity']) ? intval($_POST['quantity']) : 1;
$size = isset($_POST['size']) ? trim($_POST['size']) : null;
$color = isset($_POST['color']) ? trim($_POST['color']) : null;

if ($product_id <= 0) {
    echo json_encode(['success' => false, 'message' => 'Неверный ID товара']);
    exit();
}

// Проверяем, не был ли этот товар только что добавлен (защита от двойного клика)
$request_hash = md5($product_id . $size . $color . $quantity);
$current_time = time();

if (isset($_SESSION['last_cart_add'][$request_hash])) {
    $last_add_time = $_SESSION['last_cart_add'][$request_hash];
    // Если прошло менее 2 секунд - игнорируем запрос
    if (($current_time - $last_add_time) < 2) {
        echo json_encode([
            'success' => true, 
            'message' => 'Товар уже добавлен',
            'cart_count' => 0,
            'is_logged_in' => isset($_SESSION['user_id'])
        ]);
        exit();
    }
}

// Сохраняем время добавления
$_SESSION['last_cart_add'][$request_hash] = $current_time;

try {
    $cart = new Cart();
    $result = $cart->addToCart($product_id, $quantity, $size, $color);

    if ($result) {
        $cart_count = $cart->getCartCount();
        echo json_encode([
            'success' => true, 
            'message' => 'Товар добавлен в корзину',
            'cart_count' => $cart_count,
            'is_logged_in' => isset($_SESSION['user_id'])
        ]);
    } else {
        echo json_encode(['success' => false, 'message' => 'Ошибка при добавлении в корзину']);
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Ошибка: ' . $e->getMessage()]);
}

// Очищаем старые записи (старше 10 секунд)
foreach ($_SESSION['last_cart_add'] as $hash => $time) {
    if (($current_time - $time) > 10) {
        unset($_SESSION['last_cart_add'][$hash]);
    }
}
?>