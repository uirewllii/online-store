<?php

require_once "session_config.php";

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
    <header>
        <div class="header-container">
            <a href="index.php"><img src="media/brandshop-logo.png" alt="BRANDSHOP"></a>
            <div class="nav">
                <a href="catalog.php">Каталог</a>
            </div>
            <div class="nav-button">
                <?php if (isLoggedIn()): ?>
                    <!-- Для авторизованных пользователей -->
                    <a href="personalAccount.php" class="account-link">
                        <img src="media/icons/user.svg" alt="Личный кабинет">
                    </a>
                    <a href="cart.php" class="cart-link">
                        <img src="media/icons/shopping-cart-simple.svg" alt="Корзина">
                        <?php
                        require_once "cart_functions.php";
                        $cart = new Cart();
                        $cart_count = $cart->getCartCount();
                        if ($cart_count > 0): ?>
                            <span id="cartCount" class="cart-count"><?= $cart_count; ?></span>
                        <?php endif; ?>
                    </a>
                    <a href="logout.php" class="logout-link" title="Выйти">
                        <img src="media/icons/logout.svg" alt="Выйти">
                    </a>
                <?php else: ?>
                    <!-- Для гостей -->
                    <a href="#" onclick="openModal('loginModal'); return false;" class="login-link">
                        <img src="media/icons/user.svg" alt="Войти">
                    </a>
                    <a href="#" onclick="openModal('loginModal'); return false;" class="cart-link">
                        <img src="media/icons/shopping-cart-simple.svg" alt="Корзина">
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </header>

    <!-- Модальное окно входа -->
    <div id="loginModal" class="modal">
        <div class="modal-content">
            <span class="close" onclick="closeModal('loginModal')">&times;</span>
            <h2>Вход в аккаунт</h2>
            <form method="POST" action="login.php">
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Пароль" required>
                <button type="submit">Войти</button>
            </form>
            <p>Еще нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
        </div>
    </div>

    <script>
        function openModal(modalId) {
            document.getElementById(modalId).style.display = 'block';
        }
        
        function closeModal(modalId) {
            document.getElementById(modalId).style.display = 'none';
        }
        
        // Закрытие модального окна при клике вне его
        window.onclick = function(event) {
            if (event.target.className === 'modal') {
                event.target.style.display = 'none';
            }
        }

        // Функция проверки авторизации
        function checkAuthForCart() {
            <?php if (!isLoggedIn()): ?>
                openModal('loginModal');
                return false;
            <?php else: ?>
                return true;
            <?php endif; ?>
        }

        // Обновленная функция добавления в корзину
        function addToCart(productId, size = null, color = null, quantity = 1) {
            // Проверяем авторизацию
            if (!checkAuthForCart()) {
                return;
            }
            
            const formData = new FormData();
            formData.append('product_id', productId);
            formData.append('quantity', quantity);
            if (size) formData.append('size', size);
            if (color) formData.append('color', color);
            
            fetch('ajax_add_to_cart.php', {
                method: 'POST',
                body: formData
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification(data.message);
                    updateCartCount(data.cart_count);
                } else {
                    alert('Ошибка: ' + data.message);
                }
            })
            .catch(error => {
                console.error('Ошибка:', error);
                alert('Произошла ошибка при добавлении в корзину');
            });
        }

        // Обновляем обработчики кнопок
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = this.getAttribute('data-id');
                addToCart(productId);
            });
        });

        // Для страницы товара
        document.querySelector('.add-to-cart-btn-large')?.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            const selectedSize = document.querySelector('.size-btn.selected')?.getAttribute('data-size') || null;
            const selectedColor = document.querySelector('.color-btn.selected')?.getAttribute('data-color') || null;
            
            addToCart(productId, selectedSize, selectedColor, 1);
        });
    </script>
</body>
</html>