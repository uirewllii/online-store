<?php
session_start();
require_once "db.php";
require_once "header.php";

$message = "";

try {
    $conn = new mysqli($host, $username, $password, $database);
    if ($conn->connect_error) {
        throw new Exception("Ошибка подключения к БД: " . $conn->connect_error);
    }

    if ($_SERVER["REQUEST_METHOD"] == "POST") {
        $email = trim($_POST['email']);
        $password = $_POST['password'];
        $hashed_password = password_hash($password, PASSWORD_DEFAULT); // ✅
        $role = 'user';

        $stmt = $conn->prepare("INSERT INTO users(email, password, role) VALUES(?, ?, ?)");
        $stmt->bind_param("sss", $email, $hashed_password, $role);

        if ($stmt->execute()) {
            header("Location: login.php");
            exit;
        } else {
            $message = "Ошибка регистрации.";
        }
    }

    $conn->close();
} catch (Exception $e) {
    $message = "Ошибка: " . $e->getMessage();
}
?>

<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <main>
        <div class="form-container">
            <h2>Регистрация</h2>

            <?php if (!empty($message)): ?>
                <p style="color: red;"><?= htmlspecialchars($message); ?></p>
            <?php endif; ?>

            <form method="POST">

                <input type="email" name="email" placeholder="Email" required>

                <input type="password" name="password" placeholder="Пароль" required>

                <button type="submit">Зарегистрироваться</button>
                
            </form>

            <p>Уже есть аккаунт? <a href="login.php">Войти</a></p>
        </div>
    </main>
</body>
</html>

<?php
require_once "footer.php";
?>