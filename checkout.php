<?php
require_once "session_config.php";

// Если пользователь не авторизован, перенаправляем
if (!isLoggedIn()) {
    header("Location: index.php?message=Для оформления заказа необходимо авторизоваться");
    exit;
}

require_once "cart_functions.php";
require_once "db.php";

$cart = new Cart();
$cart_data = $cart->getCart();
$cart_items = $cart_data['items'];
$total_price = $cart_data['total_price'];
$total_quantity = $cart_data['total_quantity'];

// Если корзина пуста, перенаправляем
if (empty($cart_items)) {
    header("Location: cart.php");
    exit;
}

// Получаем данные пользователя
$user_id = getUserId();
$user_email = getUserEmail();

// Обработка оформления заказа
$order_created = false;
$order_data = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    // Валидация данных
    $customer_name = trim($_POST['customer_name']);
    $customer_phone = trim($_POST['customer_phone']);
    $delivery_address = trim($_POST['delivery_address']);
    $comment = trim($_POST['comment']);
    
    $errors = [];
    
    if (empty($customer_name)) {
        $errors[] = "Введите имя";
    }
    
    if (empty($customer_phone)) {
        $errors[] = "Введите телефон";
    } elseif (!preg_match('/^[\d\s\-\+\(\)]+$/', $customer_phone)) {
        $errors[] = "Неверный формат телефона";
    }
    
    if (empty($delivery_address)) {
        $errors[] = "Введите адрес доставки";
    }
    
    if (empty($errors)) {
        try {
            // Генерируем номер заказа
            $order_number = 'ORD-' . date('Ymd') . '-' . strtoupper(uniqid());
            
            // Начинаем транзакцию
            $conn->begin_transaction();
            
            // Создаем заказ
            $order_sql = "INSERT INTO orders (user_id, order_number, customer_name, customer_phone, 
                          customer_email, delivery_address, comment, total_amount, status) 
                          VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'new')";
            $order_stmt = $conn->prepare($order_sql);
            $order_stmt->bind_param("issssssi", $user_id, $order_number, $customer_name, 
                                   $customer_phone, $user_email, $delivery_address, $comment, $total_price);
            
            if ($order_stmt->execute()) {
                $order_id = $conn->insert_id;
                
                // Добавляем товары в заказ
                foreach ($cart_items as $item) {
                    $item_sql = "INSERT INTO order_items (order_id, product_id, product_name, 
                                 price, quantity, size, color) 
                                 VALUES (?, ?, ?, ?, ?, ?, ?)";
                    $item_stmt = $conn->prepare($item_sql);
                    $item_stmt->bind_param("iisiiiss", $order_id, $item['product_id'], 
                                          $item['name'], $item['price'], $item['quantity'], 
                                          $item['size'], $item['color']);
                    $item_stmt->execute();
                }
                
                // Очищаем корзину
                $cart->clearCart();
                
                // Фиксируем транзакцию
                $conn->commit();
                
                $order_created = true;
                $order_data = [
                    'order_number' => $order_number,
                    'order_id' => $order_id,
                    'customer_name' => $customer_name,
                    'customer_phone' => $customer_phone,
                    'customer_email' => $user_email,
                    'delivery_address' => $delivery_address,
                    'comment' => $comment,
                    'total_amount' => $total_price,
                    'created_at' => date('Y-m-d H:i:s'),
                    'items' => $cart_items
                ];
            } else {
                $conn->rollback();
                $errors[] = "Ошибка при создании заказа";
            }
        } catch (Exception $e) {
            $conn->rollback();
            $errors[] = "Ошибка: " . $e->getMessage();
        }
    }
}

// Если заказ создан, показываем страницу подтверждения
if ($order_created) {
    require_once "header.php";
    ?>
    <!DOCTYPE html>
    <html lang="ru">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Заказ оформлен - BRANDSHOP</title>
        <link rel="stylesheet" href="css/style.css">
        <style>
            .order-success-container {
                max-width: 800px;
                margin: 0 auto;
                padding: 40px 20px;
                text-align: center;
            }
            
            .success-icon {
                font-size: 80px;
                color: #4CAF50;
                margin-bottom: 20px;
            }
            
            .success-title {
                font-family: "TransformaSans_Trial-SemiBold";
                font-size: 32px;
                margin-bottom: 20px;
                color: #000002;
            }
            
            .order-number {
                font-size: 24px;
                color: #000002;
                margin-bottom: 30px;
                padding: 15px;
                background: #f8f8f8;
                border-radius: 8px;
                display: inline-block;
            }
            
            .order-details {
                background: white;
                border-radius: 12px;
                padding: 30px;
                margin: 30px 0;
                box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
                text-align: left;
            }
            
            .detail-row {
                display: flex;
                margin-bottom: 15px;
                padding-bottom: 15px;
                border-bottom: 1px solid #eee;
            }
            
            .detail-label {
                font-family: "TransformaSans_Trial-SemiBold";
                width: 200px;
                color: #000002;
            }
            
            .detail-value {
                flex: 1;
            }
            
            .order-items {
                margin-top: 30px;
            }
            
            .order-item {
                display: flex;
                align-items: center;
                padding: 15px 0;
                border-bottom: 1px solid #eee;
            }
            
            .order-item:last-child {
                border-bottom: none;
            }
            
            .order-item-image {
                width: 80px;
                height: 80px;
                object-fit: cover;
                border-radius: 4px;
                margin-right: 20px;
            }
            
            .order-item-info {
                flex: 1;
            }
            
            .order-item-name {
                font-family: "TransformaSans_Trial-SemiBold";
                margin-bottom: 5px;
            }
            
            .order-item-details {
                color: #666;
                font-size: 14px;
            }
            
            .order-item-quantity {
                font-family: "TransformaSans_Trial-SemiBold";
                color: #000002;
            }
            
            .order-total {
                text-align: right;
                margin-top: 20px;
                padding-top: 20px;
                border-top: 2px solid #000002;
                font-family: "TransformaSans_Trial-SemiBold";
                font-size: 20px;
            }
            
            .success-actions {
                display: flex;
                gap: 20px;
                justify-content: center;
                margin-top: 40px;
            }
            
            .action-btn {
                padding: 15px 30px;
                border-radius: 8px;
                font-family: "TransformaSans_Trial-SemiBold";
                font-size: 16px;
                text-decoration: none;
                transition: all 0.3s;
            }
            
            .back-home {
                background: #f0f0f0;
                color: #000002;
                border: 1px solid #ddd;
            }
            
            .back-home:hover {
                background: #e0e0e0;
            }
            
            .my-orders {
                background: #000002;
                color: white;
                border: none;
            }
            
            .my-orders:hover {
                box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
                transform: translateY(-2px);
            }
            
            .error-message {
                background: #ffebee;
                color: #c62828;
                padding: 15px;
                border-radius: 8px;
                margin-bottom: 20px;
            }
        </style>
    </head>
    <body>
        <main>
            <div class="order-success-container">
                <div class="success-icon">✓</div>
                <h1 class="success-title">Заказ успешно оформлен!</h1>
                
                <div class="order-number">
                    Номер заказа: <strong><?= htmlspecialchars($order_data['order_number']); ?></strong>
                </div>
                
                <div class="order-details">
                    <div class="detail-row">
                        <div class="detail-label">Дата оформления:</div>
                        <div class="detail-value"><?= date('d.m.Y H:i', strtotime($order_data['created_at'])); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Получатель:</div>
                        <div class="detail-value"><?= htmlspecialchars($order_data['customer_name']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Телефон:</div>
                        <div class="detail-value"><?= htmlspecialchars($order_data['customer_phone']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Email:</div>
                        <div class="detail-value"><?= htmlspecialchars($order_data['customer_email']); ?></div>
                    </div>
                    
                    <div class="detail-row">
                        <div class="detail-label">Адрес доставки:</div>
                        <div class="detail-value"><?= htmlspecialchars($order_data['delivery_address']); ?></div>
                    </div>
                    
                    <?php if (!empty($order_data['comment'])): ?>
                    <div class="detail-row">
                        <div class="detail-label">Комментарий:</div>
                        <div class="detail-value"><?= htmlspecialchars($order_data['comment']); ?></div>
                    </div>
                    <?php endif; ?>
                    
                    <div class="order-items">
                        <h3 style="margin-bottom: 20px;">Состав заказа:</h3>
                        <?php foreach ($order_data['items'] as $item): ?>
                            <div class="order-item">
                                <img src="<?= htmlspecialchars($item['img']); ?>" 
                                     alt="<?= htmlspecialchars($item['name']); ?>" 
                                     class="order-item-image">
                                <div class="order-item-info">
                                    <div class="order-item-name"><?= htmlspecialchars($item['name']); ?></div>
                                    <div class="order-item-details">
                                        <?php if ($item['size']): ?>
                                            Размер: <?= htmlspecialchars($item['size']); ?> 
                                        <?php endif; ?>
                                        <?php if ($item['color']): ?>
                                            Цвет: <?= htmlspecialchars($item['color']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="order-item-quantity">
                                    <?= $item['quantity']; ?> × <?= number_format($item['price'], 0, '', ' '); ?> ₽
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <div class="order-total">
                            Итого: <strong><?= number_format($order_data['total_amount'], 0, '', ' '); ?> ₽</strong>
                        </div>
                    </div>
                </div>
                
                <div class="success-actions">
                    <a href="index.php" class="action-btn back-home">На главную</a>
                    <a href="personalAccount.php" class="action-btn my-orders">Мои заказы</a>
                </div>
            </div>
        </main>
        
        <?php require_once "footer.php"; ?>
    </body>
    </html>
    <?php
    exit;
}

// Если заказ еще не создан, показываем форму оформления
require_once "header.php";
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Оформление заказа - BRANDSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .checkout-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 20px;
            display: flex;
            gap: 40px;
        }
        
        .checkout-form-section {
            flex: 1;
        }
        
        .checkout-summary-section {
            width: 400px;
        }
        
        .checkout-title {
            font-family: "TransformaSans_Trial-SemiBold";
            margin-bottom: 30px;
            font-size: 24px;
        }
        
        .checkout-form {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-label {
            display: block;
            margin-bottom: 8px;
            font-family: "TransformaSans_Trial-SemiBold";
            color: #000002;
        }
        
        .form-input {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            transition: border-color 0.3s;
        }
        
        .form-input:focus {
            outline: none;
            border-color: #000002;
        }
        
        .form-textarea {
            width: 100%;
            padding: 12px 15px;
            border: 1px solid #ddd;
            border-radius: 8px;
            font-size: 16px;
            min-height: 100px;
            resize: vertical;
        }
        
        .form-textarea:focus {
            outline: none;
            border-color: #000002;
        }
        
        .required::after {
            content: ' *';
            color: #ff4444;
        }
        
        .checkout-summary {
            background: white;
            border-radius: 12px;
            padding: 30px;
            box-shadow: 0 4px 20px rgba(0, 0, 0, 0.08);
            position: sticky;
            top: 20px;
        }
        
        .summary-title {
            font-family: "TransformaSans_Trial-SemiBold";
            margin-bottom: 20px;
            font-size: 20px;
        }
        
        .summary-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 20px;
        }
        
        .summary-item {
            display: flex;
            align-items: center;
            padding: 15px 0;
            border-bottom: 1px solid #eee;
        }
        
        .summary-item:last-child {
            border-bottom: none;
        }
        
        .summary-item-image {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 4px;
            margin-right: 15px;
        }
        
        .summary-item-info {
            flex: 1;
        }
        
        .summary-item-name {
            font-size: 14px;
            margin-bottom: 5px;
            line-height: 1.3;
        }
        
        .summary-item-details {
            font-size: 12px;
            color: #666;
        }
        
        .summary-item-quantity {
            font-family: "TransformaSans_Trial-SemiBold";
            font-size: 14px;
            color: #000002;
        }
        
        .summary-total {
            border-top: 2px solid #000002;
            padding-top: 20px;
            margin-top: 20px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 10px;
            font-size: 16px;
        }
        
        .total-amount {
            font-family: "TransformaSans_Trial-SemiBold";
            font-size: 20px;
            color: #000002;
        }
        
        .place-order-btn {
            width: 100%;
            padding: 15px;
            background: #000002;
            color: white;
            border: none;
            border-radius: 8px;
            font-family: "TransformaSans_Trial-SemiBold";
            font-size: 18px;
            cursor: pointer;
            transition: all 0.3s;
            margin-top: 20px;
        }
        
        .place-order-btn:hover {
            box-shadow: 0 8px 16px rgba(0, 0, 0, 0.3);
            transform: translateY(-2px);
        }
        
        .error-message {
            background: #ffebee;
            color: #c62828;
            padding: 15px;
            border-radius: 8px;
            margin-bottom: 20px;
        }
        
        .back-to-cart {
            display: inline-block;
            margin-top: 20px;
            color: #000002;
            text-decoration: none;
            font-family: "TransformaSans_Trial-SemiBold";
        }
        
        .back-to-cart:hover {
            text-decoration: underline;
        }
        
        @media (max-width: 768px) {
            .checkout-container {
                flex-direction: column;
            }
            
            .checkout-summary-section {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <main>
        <div class="checkout-container">
            <!-- Форма оформления заказа -->
            <div class="checkout-form-section">
                
                <?php if (!empty($errors)): ?>
                    <div class="error-message">
                        <?php foreach ($errors as $error): ?>
                            <p><?= htmlspecialchars($error); ?></p>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" class="checkout-form">
                    <div class="form-group">
                        <label class="form-label required">ФИО</label>
                        <input type="text" name="customer_name" class="form-input" 
                               value="<?= isset($_POST['customer_name']) ? htmlspecialchars($_POST['customer_name']) : ''; ?>" 
                               required placeholder="Иванов Иван Иванович">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Телефон</label>
                        <input type="tel" name="customer_phone" class="form-input" 
                               value="<?= isset($_POST['customer_phone']) ? htmlspecialchars($_POST['customer_phone']) : ''; ?>" 
                               required placeholder="+7 (999) 123-45-67">
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label required">Адрес доставки</label>
                        <textarea name="delivery_address" class="form-textarea" 
                                  required placeholder="Город, улица, дом, квартира"><?= isset($_POST['delivery_address']) ? htmlspecialchars($_POST['delivery_address']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label class="form-label">Комментарий к заказу</label>
                        <textarea name="comment" class="form-textarea" 
                                  placeholder="Дополнительная информация (необязательно)"><?= isset($_POST['comment']) ? htmlspecialchars($_POST['comment']) : ''; ?></textarea>
                    </div>
                    
                    <input type="hidden" name="place_order" value="1">
                    <button type="submit" class="place-order-btn">Оформить заказ</button>
                </form>
            </div>
            
            <!-- Итоги заказа -->
            <div class="checkout-summary-section">
                <div class="checkout-summary">
                    <h2 class="summary-title">Ваш заказ</h2>
                    
                    <div class="summary-items">
                        <?php foreach ($cart_items as $item): ?>
                            <div class="summary-item">
                                <img src="<?= htmlspecialchars($item['img']); ?>" 
                                     alt="<?= htmlspecialchars($item['name']); ?>" 
                                     class="summary-item-image">
                                <div class="summary-item-info">
                                    <div class="summary-item-name"><?= htmlspecialchars($item['name']); ?></div>
                                    <div class="summary-item-details">
                                        <?php if ($item['size']): ?>
                                            Размер: <?= htmlspecialchars($item['size']); ?> 
                                        <?php endif; ?>
                                        <?php if ($item['color']): ?>
                                            Цвет: <?= htmlspecialchars($item['color']); ?>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <div class="summary-item-quantity">
                                    <?= $item['quantity']; ?> шт
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="summary-total">
                        <div class="total-row">
                            <span>Товаров:</span>
                            <span><?= $total_quantity; ?> шт.</span>
                        </div>
                        <div class="total-row total-amount">
                            <span>Итого:</span>
                            <span><?= number_format($total_price, 0, '', ' '); ?> ₽</span>
                        </div>
                    </div>
                </div>
                <a href="cart.php" class="back-to-cart">← Вернуться в корзину</a>
            </div>
        </div>
    </main>
    
    <script>
        // Маска для телефона
        const phoneInput = document.querySelector('input[name="customer_phone"]');
        phoneInput.addEventListener('input', function(e) {
            let value = this.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                if (!value.startsWith('7') && !value.startsWith('8')) {
                    value = '7' + value;
                }
                
                let formatted = '+7 ';
                
                if (value.length > 1) {
                    formatted += '(' + value.substring(1, 4);
                }
                if (value.length >= 4) {
                    formatted += ') ' + value.substring(4, 7);
                }
                if (value.length >= 7) {
                    formatted += '-' + value.substring(7, 9);
                }
                if (value.length >= 9) {
                    formatted += '-' + value.substring(9, 11);
                }
                
                this.value = formatted;
            }
        });
        
        // Подтверждение оформления заказа
        document.querySelector('form').addEventListener('submit', function(e) {
            const phoneValue = document.querySelector('input[name="customer_phone"]').value;
            const phoneDigits = phoneValue.replace(/\D/g, '');
            
            if (phoneDigits.length < 11) {
                e.preventDefault();
                alert('Введите корректный номер телефона (минимум 11 цифр)');
                return false;
            }
            
            if (!confirm('Подтвердить оформление заказа?')) {
                e.preventDefault();
                return false;
            }
        });
    </script>
    
    <?php require_once "footer.php"; ?>
</body>
</html>