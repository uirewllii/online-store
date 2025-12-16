<?php
require_once "session_config.php";

// Если пользователь не авторизован, показываем сообщение
if (!isLoggedIn()) {
    header("Location: index.php?message=Для доступа к корзине необходимо авторизоваться");
    exit;
}

// Подключаем функции корзины ДО header.php
require_once "cart_functions.php";
$cart = new Cart();

// Обработка действий с корзиной ДО любого вывода
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_quantity'])) {
        $cart_id = intval($_POST['cart_id']);
        $quantity = intval($_POST['quantity']);
        $cart->updateQuantity($cart_id, $quantity);
        header('Location: cart.php');
        exit;
    }
    
    if (isset($_POST['remove_item'])) {
        $cart_id = intval($_POST['cart_id']);
        $cart->removeFromCart($cart_id);
        header('Location: cart.php');
        exit;
    }
    
    if (isset($_POST['clear_cart'])) {
        $cart->clearCart();
        header('Location: cart.php');
        exit;
    }
}

// Только ПОСЛЕ обработки POST подключаем остальное
require_once "header.php";

$cart_data = $cart->getCart();
$cart_items = $cart_data['items'];
$total_price = $cart_data['total_price'];
$total_quantity = $cart_data['total_quantity'];
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BRANDSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/cart.js"></script>
</head>
<body>
    <main>
        <div class="cart-container">
            <h1 class="cart-title">Корзина</h1>
            
            <?php if (empty($cart_items)): ?>
                <div class="cart-empty">
                    <p>Ваша корзина пуста</p>
                    <p><a href="catalog.php">Перейти в каталог</a> чтобы добавить товары</p>
                </div>
            <?php else: ?>
                <div class="cart-items">
                    <?php foreach ($cart_items as $item): ?>
                        <div class="cart-item">
                            <img src="<?= htmlspecialchars($item['img']); ?>" 
                                 alt="<?= htmlspecialchars($item['name']); ?>" 
                                 class="cart-item-image">
                            
                            <div class="cart-item-details">
                                <h3 class="cart-item-name"><?= htmlspecialchars($item['name']); ?></h3>
                                <?php if ($item['size']): ?>
                                    <p class="cart-item-info">Размер: <?= htmlspecialchars($item['size']); ?></p>
                                <?php endif; ?>
                                <?php if ($item['color']): ?>
                                    <p class="cart-item-info">Цвет: <?= htmlspecialchars($item['color']); ?></p>
                                <?php endif; ?>
                                <p class="cart-item-price"><?= number_format($item['price'], 0, '', ' '); ?> ₽</p>
                            </div>
                            
                            <div class="cart-item-quantity">
                                <form method="POST" class="update-form">
                                    <input type="hidden" name="cart_id" value="<?= $item['id']; ?>">
                                    <input type="number" name="quantity" value="<?= $item['quantity']; ?>" 
                                           min="1" max="99" class="quantity-input">
                                    <button type="submit" name="update_quantity" class="update-btn">
                                        Обновить
                                    </button>
                                </form>
                            </div>
                            
                            <div class="cart-item-actions">
                                <div class="item-total">
                                    <?= number_format($item['subtotal'], 0, '', ' '); ?> ₽
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="cart_id" value="<?= $item['id']; ?>">
                                    <button type="submit" name="remove_item" class="remove-btn">
                                        Удалить
                                    </button>
                                </form>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="cart-summary">
                    <div class="summary-row">
                        <span>Товаров:</span>
                        <span><?= $total_quantity; ?> шт.</span>
                    </div>
                    <div class="summary-row summary-total">
                        <span>Итого:</span>
                        <span><?= number_format($total_price, 0, '', ' '); ?> ₽</span>
                    </div>
                </div>
                
                <div class="cart-actions">
                    <a href="catalog.php" class="cart-btn continue-shopping">
                        ← Продолжить покупки
                    </a>
                    <form method="POST" style="flex: 1;">
                        <button type="submit" name="clear_cart" class="cart-btn clear-cart-btn"
                                onclick="return confirm('Очистить всю корзину?')">
                            Очистить корзину
                        </button>
                    </form>
                    <a href="checkout.php" class="cart-btn checkout-btn">
                        Оформить заказ →
                    </a>
                </div>
            <?php endif; ?>
        </div>
    </main>
    
    <script>
        // Подтверждение удаления товара
        document.querySelectorAll('.remove-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                if (!confirm('Удалить товар из корзины?')) {
                    e.preventDefault();
                }
            });
        });
    </script>
    
    <?php require_once "footer.php"; ?>
</body>
</html>