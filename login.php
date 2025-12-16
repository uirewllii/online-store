<?php
session_start();
require_once "db.php";

$message = "";

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    $email = trim($_POST['email']);
    $password = $_POST['password'];

    try {
        $stmt = $conn->prepare("SELECT id, password, role, email FROM users WHERE email = ?");
        $stmt->bind_param("s", $email);
        $stmt->execute();
        $result = $stmt->get_result();

        if ($result->num_rows > 0) {
            $user = $result->fetch_assoc();
            
            if (password_verify($password, $user['password'])) {
                // Инициализируем сессию корзины если нет
                if (!isset($_SESSION['cart_session_id'])) {
                    $_SESSION['cart_session_id'] = uniqid('cart_', true);
                }
                
                // Сохраняем данные пользователя
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['user_email'] = $user['email'];
                $_SESSION['user_role'] = $user['role'];
                
                // Объединяем корзины если есть файл с функциями
                if (file_exists("cart_functions.php")) {
                    require_once "cart_functions.php";
                    $cart = new Cart();
                    $cart->mergeGuestCartWithUser($user['id']);
                }
                
                // Перенаправляем
                if ($user['role'] === 'admin') {
                    header("Location: adminPanel.php");
                } else {
                    header("Location: personalAccount.php");
                }
                exit;
            } else {
                $message = "Неверный пароль.";
            }
        } else {
            $message = "Пользователь не найден.";
        }
    } catch (Exception $e) {
        $message = "Ошибка: " . $e->getMessage();
    }
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход - BRANDSHOP</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <?php require "header.php"; ?>
    
    <main>
        <div class="form-container">
            <h2>Вход в аккаунт</h2>

            <?php if (!empty($message)): ?>
                <p style="color: red; margin-bottom: 20px;"><?= htmlspecialchars($message); ?></p>
            <?php endif; ?>

            <form method="POST">
                <input type="email" name="email" placeholder="Email" required>
                <input type="password" name="password" placeholder="Пароль" required>
                <button type="submit">Войти</button>
            </form>

            <p>Еще нет аккаунта? <a href="register.php">Зарегистрироваться</a></p>
        </div>
    </main>
    
    <?php require_once "footer.php"; ?>
</body>
</html>