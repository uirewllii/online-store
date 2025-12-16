<?php
require_once "header.php";
require_once "db.php";

// Получаем параметры из GET
$category_id = isset($_GET['category']) ? intval($_GET['category']) : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'newest';
$page = isset($_GET['page']) ? max(1, intval($_GET['page'])) : 1;
$limit = 12; // Товаров на страницу
$offset = ($page - 1) * $limit;
try {
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        throw new Exception("Ошибка подключения к БД: " . $conn->connect_error);
    }
    // Получаем категории для фильтра
    $categories = [];
    $cat_result = $conn->query("SELECT id, name FROM categories ORDER BY id");
    while ($row = $cat_result->fetch_assoc()) {
        $categories[] = $row;
    }
    // Базовый запрос для товаров
    $sql = "SELECT p.id, p.name, p.price, p.img, p.size, p.color, c.name as category_name 
            FROM products p 
            LEFT JOIN categories c ON p.category_id = c.id 
            WHERE 1=1";
    
    $params = [];
    $types = "";
    // Фильтр по категории
    if ($category_id > 0) {
        $sql .= " AND p.category_id = ?";
        $params[] = $category_id;
        $types .= "i";
    }
    // Сортировка
    switch ($sort) {
        case 'price_asc':
            $sql .= " ORDER BY p.price ASC";
            break;
        case 'price_desc':
            $sql .= " ORDER BY p.price DESC";
            break;
        default: // 'newest'
            $sql .= " ORDER BY p.id DESC";
            break;
    }
    // Добавляем лимит и оффсет для пагинации
    $sql_limit = $sql . " LIMIT ? OFFSET ?";
    $stmt = $conn->prepare($sql_limit);
    // Привязываем параметры
    if ($category_id > 0) {
        $params[] = $limit;
        $params[] = $offset;
        $stmt->bind_param($types . "ii", ...$params);
    } else {
        $stmt->bind_param("ii", $limit, $offset);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    $products = [];
    while ($row = $result->fetch_assoc()) {
        $products[] = $row;
    }
    // Получаем общее количество товаров для пагинации
    $count_sql = "SELECT COUNT(*) as total FROM products p WHERE 1=1";
    if ($category_id > 0) {
        $count_sql .= " AND p.category_id = $category_id";
    }
    $count_result = $conn->query($count_sql);
    $total_rows = $count_result->fetch_assoc()['total'];
    $total_pages = ceil($total_rows / $limit);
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
    <title>BRANDSHOP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main>
        <div class="catalog-container">
            <!-- Фильтры и сортировка -->
            <div class="catalog-controls">
                <!-- Фильтр по категориям -->
                <div class="filter-section">
                    <div class="category-filter">
                        <a href="catalog.php" class="category-btn <?= $category_id == 0 ? 'active' : '' ?>">
                            Все товары
                        </a>
                        <?php foreach ($categories as $category): ?>
                            <a href="catalog.php?category=<?= $category['id'] ?>" 
                               class="category-btn <?= $category_id == $category['id'] ? 'active' : '' ?>">
                                <?= htmlspecialchars($category['name']) ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
                <!-- Сортировка -->
                <div class="sort-section">
                    <select id="sortSelect" onchange="location = this.value;">
                        <option value="catalog.php?sort=newest<?= $category_id ? '&category=' . $category_id : '' ?>" 
                            <?= $sort == 'newest' ? 'selected' : '' ?>>Сначала новые</option>
                        <option value="catalog.php?sort=price_asc<?= $category_id ? '&category=' . $category_id : '' ?>" 
                            <?= $sort == 'price_asc' ? 'selected' : '' ?>>По возрастанию цены</option>
                        <option value="catalog.php?sort=price_desc<?= $category_id ? '&category=' . $category_id : '' ?>" 
                            <?= $sort == 'price_desc' ? 'selected' : '' ?>>По убыванию цены</option>
                    </select>
                </div>
            </div>
            <!-- Список товаров -->
            <div class="products-grid">
                <?php if (empty($products)): ?>
                    <p class="no-products">Товары не найдены</p>
                <?php else: ?>
                    <?php foreach ($products as $product): ?>
                        <div class="product-card">
                            <a href="product.php?id=<?= $product['id']; ?>" class="product-link">
                                <img src="<?= htmlspecialchars($product['img']); ?>" 
                                     alt="<?= htmlspecialchars($product['name']); ?>">
                                <div class="product-info">
                                    <h3><?= htmlspecialchars($product['name']); ?></h3>
                                    <p class="product-category"><?= htmlspecialchars($product['category_name']); ?></p>
                                    <p class="product-price"><?= number_format($product['price'], 0, '', ' '); ?> ₽</p>
                                </div>
                            </a>
                            <button class="add-to-cart-btn" data-id="<?= $product['id']; ?>">
                                Добавить в корзину
                            </button>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            <!-- Пагинация -->
            <?php if ($total_pages > 1): ?>
                <div class="pagination">
                    <?php if ($page > 1): ?>
                        <a href="catalog.php?page=<?= $page-1 ?><?= $category_id ? '&category=' . $category_id : '' ?><?= $sort != 'newest' ? '&sort=' . $sort : '' ?>" 
                           class="page-btn">« Назад</a>
                    <?php endif; ?>

                    <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                        <?php if ($i == $page): ?>
                            <span class="page-current"><?= $i ?></span>
                        <?php else: ?>
                            <a href="catalog.php?page=<?= $i ?><?= $category_id ? '&category=' . $category_id : '' ?><?= $sort != 'newest' ? '&sort=' . $sort : '' ?>"
                               class="page-btn"><?= $i ?></a>
                        <?php endif; ?>
                    <?php endfor; ?>

                    <?php if ($page < $total_pages): ?>
                        <a href="catalog.php?page=<?= $page+1 ?><?= $category_id ? '&category=' . $category_id : '' ?><?= $sort != 'newest' ? '&sort=' . $sort : '' ?>"
                           class="page-btn">Вперед »</a>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
        </div>
    </main>
    <script>
        // Для кнопок "Добавить в корзину" в каталоге и слайдере
        document.querySelectorAll('.add-to-cart-btn').forEach(button => {
            button.addEventListener('click', function(e) {
                e.preventDefault();
                const productId = this.getAttribute('data-id');
                addToCart(productId);
            });
        });
        function addToCart(productId) {
            // Пока просто показываем уведомление
            alert('Товар добавлен в корзину (ID: ' + productId + ')');
            // Здесь будет AJAX запрос для добавления в корзину
        }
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