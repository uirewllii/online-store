<?php
require_once "header.php";
require_once "db.php";

// Проверяем ID товара
if (!isset($_GET['id']) || empty($_GET['id'])) {
    header("Location: catalog.php");
    exit();
}

$product_id = intval($_GET['id']);

try {
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        throw new Exception("Ошибка подключения к БД: " . $conn->connect_error);
    }

    // Получаем информацию о товаре
    $stmt = $conn->prepare("
        SELECT p.*, c.name as category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        WHERE p.id = ?
    ");
    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        header("Location: catalog.php");
        exit();
    }
    
    $product = $result->fetch_assoc();

    // Получаем дополнительные изображения
    $img_stmt = $conn->prepare("SELECT img FROM product_img WHERE product_id = ?");
    $img_stmt->bind_param("i", $product_id);
    $img_stmt->execute();
    $img_result = $img_stmt->get_result();
    
    $additional_images = [];
    while ($row = $img_result->fetch_assoc()) {
        $additional_images[] = $row['img'];
    }

    $conn->close();
} catch (Exception $e) {
    die("Ошибка получения данных: " . $e->getMessage());
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($product['name']) ?> - BRANDSHOP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main>
        <div class="product-container">
            <!-- Галерея изображений -->
            <div class="product-gallery">
                <img id="mainImage" src="<?= htmlspecialchars($product['img']); ?>" 
                     alt="<?= htmlspecialchars($product['name']); ?>" class="main-image">
                
                <?php if (!empty($additional_images)): ?>
                    <div class="thumbnail-container">
                        <!-- Основное изображение как миниатюра -->
                        <img src="<?= htmlspecialchars($product['img']); ?>" 
                             alt="Основное" 
                             class="thumbnail active"
                             onclick="changeImage('<?= htmlspecialchars($product['img']); ?>', this)">
                        
                        <!-- Дополнительные изображения -->
                        <?php foreach ($additional_images as $img): ?>
                            <img src="<?= htmlspecialchars($img); ?>" 
                                 alt="Дополнительное" 
                                 class="thumbnail"
                                 onclick="changeImage('<?= htmlspecialchars($img); ?>', this)">
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>

            <!-- Информация о товаре -->
            <div class="product-details">
                <h1 class="product-title"><?= htmlspecialchars($product['name']); ?></h1>
                <div class="product-price"><?= number_format($product['price'], 0, '', ' '); ?> ₽</div>
                <div class="product-category">Категория: <?= htmlspecialchars($product['category_name']); ?></div>
                
                <div class="product-description">
                    <?= nl2br(htmlspecialchars($product['description'])); ?>
                </div>

                <!-- Выбор размера -->
                <div class="product-options">
                    <div class="option-group">
                        <span class="option-title">Размер:</span>
                        <div class="size-options" id="sizeOptions">
                            <?php
                            $sizes = explode(',', $product['size']);
                            foreach ($sizes as $size):
                                $size = trim($size);
                            ?>
                                <button class="size-btn" data-size="<?= htmlspecialchars($size); ?>">
                                    <?= htmlspecialchars($size); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>

                    <!-- Выбор цвета -->
                    <div class="option-group">
                        <span class="option-title">Цвет:</span>
                        <div class="color-options" id="colorOptions">
                            <?php
                            $colors = explode(',', $product['color']);
                            foreach ($colors as $color):
                                $color = trim($color);
                            ?>
                                <button class="color-btn" data-color="<?= htmlspecialchars($color); ?>">
                                    <?= htmlspecialchars($color); ?>
                                </button>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <!-- Кнопки действий -->
                <div class="product-actions">
                    <button class="add-to-cart-btn-large" data-id="<?= $product['id']; ?>">
                        Добавить в корзину
                    </button>
                    <button class="add-to-favorite" title="Добавить в избранное"><img src="media/icons/heart.svg" alt=""></button>
                </div>

                <!-- Кнопка "Назад" -->
                <a href="catalog.php" class="back-link">← Вернуться в каталог</a>
            </div>
        </div>
    </main>

    <script>
        // Смена основного изображения
        function changeImage(src, element) {
            document.getElementById('mainImage').src = src;
            // Убираем класс active у всех миниатюр
            document.querySelectorAll('.thumbnail').forEach(thumb => {
                thumb.classList.remove('active');
            });
            // Добавляем класс active к выбранной миниатюре
            element.classList.add('active');
        }
        // Выбор размера
        document.querySelectorAll('.size-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.size-btn').forEach(b => b.classList.remove('selected'));
                this.classList.add('selected');
            });
        });
        // Выбор цвета
        document.querySelectorAll('.color-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                document.querySelectorAll('.color-btn').forEach(b => b.classList.remove('selected'));
                this.classList.add('selected');
            });
        });
        // Добавление в корзину
        document.querySelector('.add-to-cart-btn-large')?.addEventListener('click', function() {
            const productId = this.getAttribute('data-id');
            const selectedSize = document.querySelector('.size-btn.selected')?.getAttribute('data-size') || null;
            const selectedColor = document.querySelector('.color-btn.selected')?.getAttribute('data-color') || null;
            
            addToCart(productId, selectedSize, selectedColor);
        });
        // Добавление в избранное
        document.querySelector('.add-to-favorite').addEventListener('click', function() {
            alert('Товар добавлен в избранное!');
            // Здесь будет AJAX запрос для добавления в избранное
        });
        // Общая функция добавления в корзину
        function addToCart(productId, size = null, color = null, quantity = 1) {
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
                    // Показываем уведомление
                    showNotification(data.message);
                    
                    // Обновляем счетчик в шапке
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
        // Функция для показа уведомления
        function showNotification(message) {
            // Создаем элемент уведомления
            const notification = document.createElement('div');
            notification.className = 'notification';
            notification.textContent = message;
            notification.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                background: #000002;
                color: white;
                padding: 15px 20px;
                border-radius: 5px;
                z-index: 10000;
                animation: slideIn 0.3s ease;
            `;
            document.body.appendChild(notification);
            // Удаляем через 3 секунды
            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => {
                    document.body.removeChild(notification);
                }, 300);
            }, 3000);
        }
        // Функция обновления счетчика в шапке
        function updateCartCount(count) {
            const cartCountElement = document.getElementById('cartCount');
            if (cartCountElement) {
                cartCountElement.textContent = count;
                cartCountElement.style.display = count > 0 ? 'inline' : 'none';
            }
        }
        // Добавляем CSS анимации для уведомления
        const style = document.createElement('style');
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    </script>
</body>
</html>
<?php
require_once "footer.php";
?>