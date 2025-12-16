<?php
require_once "header.php";
require_once "db.php";

try {
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        throw new Exception("Ошибка подключения к БД: " . $conn->connect_error);
    }
    // Запрос: получить 4 самых новых товара
    $stmt = $conn->prepare("
        SELECT id, name, price, img, size, color
        FROM products
        ORDER BY id DESC
        LIMIT 4
    ");
    $stmt->execute();
    $result = $stmt->get_result();
    $featured_products = [];
    while ($row = $result->fetch_assoc()) {
        $featured_products[] = $row;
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
    <title>BRANDSHOP</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/cart.js"></script>
</head>
<body>
    <main>
        <!-- о нас -->
        <div class="about">
            <div class="text-about">
                <img src="media/tCzORNh261U.jpg" alt="О нас">
            </div>
        </div>
        <div class="slider-container">
            <h2>Новинки</h2>
            <div class="slider-wrapper">
                <button class="slider-btn prev" onclick="moveSlide(-1)">❮</button>
                <div class="slider-track" id="sliderTrack">
                    <?php foreach ($featured_products as $product): ?>
                        <div class="slide-card">
                            <a href="product.php?id=<?= $product['id']; ?>" class="product-link">
                                <img src="<?= htmlspecialchars($product['img']); ?>" alt="<?= htmlspecialchars($product['name']); ?>" style="width:300px; height: auto; border-radius: 5px;">
                                <p><?= htmlspecialchars($product['name']); ?></p>
                                <h3><?= number_format($product['price'], 0, '', ' '); ?> ₽</h3>
                            </a>
                            <button class="add-to-cart-btn" data-id="<?= $product['id']; ?>">Добавить в корзину</button>
                        </div>
                    <?php endforeach; ?>
                </div>
                <button class="slider-btn next" onclick="moveSlide(1)">❯</button>
            </div>
        </div>
    </main>
    
    <script>
        // Слайдер
        let currentIndex = 0;
        const track = document.getElementById('sliderTrack');
        const slides = document.querySelectorAll('.slide-card');
        const totalSlides = slides.length;
        
        function moveSlide(direction) {
            currentIndex += direction;
            if (currentIndex >= totalSlides) {
                currentIndex = 0;
            } else if (currentIndex < 0) {
                currentIndex = totalSlides - 1;
            }
            // Смещение слайдера
            const offset = -currentIndex * 100;
            track.style.transform = `translateX(${offset}%)`;
        }
        
        // Переопределяем функцию проверки авторизации из PHP
        function isUserLoggedIn() {
            return <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
        }

        function isUserLoggedIn() {
            return <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
        }
    </script>
    
</body>
</html>
<?php
require_once "footer.php";
?>