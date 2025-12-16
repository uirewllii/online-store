<?php

require_once "session_config.php";

// Проверка авторизации
if (!isLoggedIn()) {
    header("Location: index.php");
    exit;
}

require_once "db.php";
require_once "header.php";

// Получаем данные пользователя
$user_id = getUserId();
$user_email = getUserEmail();

// Получаем заказы пользователя с товарами
$orders = [];
try {
    $stmt = $conn->prepare("
        SELECT o.* 
        FROM orders o 
        WHERE o.user_id = ? 
        ORDER BY o.created_at DESC
    ");
    $stmt->bind_param("i", $user_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    while ($order = $result->fetch_assoc()) {
        // Получаем товары для этого заказа
        $items_stmt = $conn->prepare("
            SELECT oi.*, p.img 
            FROM order_items oi 
            LEFT JOIN products p ON oi.product_id = p.id 
            WHERE oi.order_id = ?
        ");
        $items_stmt->bind_param("i", $order['id']);
        $items_stmt->execute();
        $items_result = $items_stmt->get_result();
        
        $order_items = [];
        while ($item = $items_result->fetch_assoc()) {
            $order_items[] = $item;
        }
        
        $order['items'] = $order_items;
        $orders[] = $order;
    }
} catch (Exception $e) {
    $error = "Ошибка при получении заказов: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BRANDSHOP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main>
        <div class="account-container">
            <div class="account-header">
                <h1>Личный кабинет</h1>
                <p>Добро пожаловать, <?= htmlspecialchars($user_email); ?>!</p>
            </div>
            
            <div class="account-tabs">
                <button class="tab-btn active" onclick="switchTab('orders')">Мои заказы</button>
                <button class="tab-btn" onclick="switchTab('wishlist')">Избранное</button>
                <button class="tab-btn" onclick="switchTab('profile')">Профиль</button>
            </div>
            
            <!-- Вкладка "Мои заказы" -->
            <div id="ordersTab" class="tab-content active">
                <div class="orders-list">
                    <h2>История заказов</h2>
                    
                    <?php if (!empty($orders)): ?>
                        <?php foreach ($orders as $order): ?>
                            <div class="order-card">
                                <div class="order-header">
                                    <div>
                                        <span class="order-number">Заказ #<?= $order['order_number']; ?></span>
                                        <span class="order-date"> от <?= date('d.m.Y', strtotime($order['created_at'])); ?></span>
                                    </div>
                                    <div class="order-status status-<?= $order['status']; ?>">
                                        <?php 
                                        $status_text = [
                                            'new' => 'Новый',
                                            'processing' => 'В обработке',
                                            'shipped' => 'Отправлен',
                                            'completed' => 'Завершен',
                                            'cancelled' => 'Отменен'
                                        ];
                                        echo $status_text[$order['status']] ?? $order['status'];
                                        ?>
                                    </div>
                                </div>
                                
                                <p><strong>Адрес доставки:</strong> <?= htmlspecialchars($order['delivery_address']); ?></p>
                                <?php if ($order['comment']): ?>
                                    <p><strong>Комментарий:</strong> <?= htmlspecialchars($order['comment']); ?></p>
                                <?php endif; ?>
                                
                                <!-- Товары в заказе -->
                                <div class="order-items" style="margin-top: 15px;">
                                    <?php foreach ($order['items'] as $item): ?>
                                        <div class="order-item" style="display: flex; align-items: center; margin-bottom: 10px; padding: 10px; background: #f9f9f9; border-radius: 4px;">
                                            <?php if (!empty($item['img'])): ?>
                                                <img src="<?= htmlspecialchars($item['img']); ?>" alt="<?= htmlspecialchars($item['product_name']); ?>" style="width: 50px; height: 50px; object-fit: cover; border-radius: 4px; margin-right: 10px;">
                                            <?php endif; ?>
                                            <div style="flex: 1;">
                                                <div style="font-weight: bold;"><?= htmlspecialchars($item['product_name']); ?></div>
                                                <div style="font-size: 14px; color: #666;">
                                                    <?php if ($item['size']): ?>Размер: <?= htmlspecialchars($item['size']); ?><?php endif; ?>
                                                    <?php if ($item['color']): ?>Цвет: <?= htmlspecialchars($item['color']); ?><?php endif; ?>
                                                </div>
                                            </div>
                                            <div style="font-weight: bold;">
                                                <?= $item['quantity']; ?> × <?= number_format($item['price'], 0, '', ' '); ?> ₽
                                            </div>
                                        </div>
                                    <?php endforeach; ?>
                                </div>
                                
                                <div class="order-total">
                                    Сумма заказа: <?= number_format($order['total_amount'], 0, '', ' '); ?> ₽
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <div class="no-orders">
                            <p>У вас пока нет заказов</p>
                            <p><a href="catalog.php">Перейти в каталог</a> чтобы сделать первый заказ</p>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Вкладка "Избранное" (пока заглушка) -->
            <div id="wishlistTab" class="tab-content">
                <div class="wishlist-items">
                    <h2>Избранные товары</h2>
                    <div class="no-wishlist">
                        <p>Раздел "Избранное" находится в разработке</p>
                        <p>Скоро здесь появятся ваши избранные товары</p>
                    </div>
                </div>
            </div>
            
            <!-- Вкладка "Профиль" -->
            <div id="profileTab" class="tab-content">
                <div class="account-info">
                    <h2>Информация о профиле</h2>
                    <div class="info-row">
                        <span class="info-label">Email:</span>
                        <span><?= htmlspecialchars($user_email); ?></span>
                    </div>
                    <div class="info-row">
                        <span class="info-label">Дата регистрации:</span>
                        <span>Информация появится позже</span>
                    </div>
                </div>
            </div>
        </div>
    </main>
    
    <script>
        function switchTab(tabName) {
            // Скрываем все вкладки
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Убираем активный класс у всех кнопок
            document.querySelectorAll('.tab-btn').forEach(btn => {
                btn.classList.remove('active');
            });
            
            // Показываем выбранную вкладку
            document.getElementById(tabName + 'Tab').classList.add('active');
            
            // Активируем кнопку
            event.target.classList.add('active');
        }
    </script>
    
    <?php require "footer.php"; ?>
</body>
</html>