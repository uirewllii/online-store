<?php
require_once "db.php";

class Cart {
    private $conn;
    
    public function __construct() {
        global $conn;
        $this->conn = $conn;
        
        // Инициализируем сессию если ее нет
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        
        // Если у гостя нет session_id для корзины, создаем
        if (!isset($_SESSION['cart_session_id'])) {
            $_SESSION['cart_session_id'] = uniqid('cart_', true);
        }
    }
    
    /**
     * Добавить товар в корзину
     */
    public function addToCart($product_id, $quantity = 1, $size = null, $color = null) {
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
    $session_id = $_SESSION['cart_session_id'];
    
    // Нормализуем пустые значения
    $size = $size ? trim($size) : null;
    $color = $color ? trim($color) : null;
    
    // Сначала проверяем существование товара в базе
    $check_product_sql = "SELECT id FROM products WHERE id = ?";
    $check_product_stmt = $this->conn->prepare($check_product_sql);
    $check_product_stmt->bind_param("i", $product_id);
    $check_product_stmt->execute();
    $product_exists = $check_product_stmt->get_result()->num_rows > 0;
    
    if (!$product_exists) {
        throw new Exception("Товар не найден");
    }
    
    // Проверяем, есть ли уже такой товар в корзине
    $sql = "SELECT id, quantity FROM cart WHERE product_id = ? AND (";
    
    if ($user_id) {
        $sql .= "user_id = ?";
        $params = [$product_id, $user_id];
        $types = "ii";
    } else {
        $sql .= "session_id = ? AND (user_id IS NULL OR user_id = 0)";
        $params = [$product_id, $session_id];
        $types = "is";
    }
    
    $sql .= ")";
    
    // Если указаны размер и цвет, проверяем и их
    if ($size && $color) {
        $sql .= " AND ((size = ? AND color = ?) OR (size IS NULL AND color IS NULL))";
        $params[] = $size;
        $params[] = $color;
        $types .= "ss";
    } elseif ($size) {
        $sql .= " AND (size = ? OR size IS NULL)";
        $params[] = $size;
        $types .= "s";
    } elseif ($color) {
        $sql .= " AND (color = ? OR color IS NULL)";
        $params[] = $color;
        $types .= "s";
    }
    
    $stmt = $this->conn->prepare($sql);
    if ($params) {
        $stmt->bind_param($types, ...$params);
    }
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows > 0) {
        // Товар уже есть - увеличиваем количество
        $row = $result->fetch_assoc();
        $new_quantity = $row['quantity'] + $quantity;
        $update_sql = "UPDATE cart SET quantity = ?, size = ?, color = ? WHERE id = ?";
        $update_stmt = $this->conn->prepare($update_sql);
        
        // Если в найденной записи размер/цвет NULL, а мы передали значение - обновляем
        $existing_size = $size ?: null;
        $existing_color = $color ?: null;
        
        $update_stmt->bind_param("issi", $new_quantity, $existing_size, $existing_color, $row['id']);
        return $update_stmt->execute();
    } else {
        // Товара нет - добавляем новый
        $insert_sql = "INSERT INTO cart (user_id, product_id, quantity, size, color, session_id) 
                      VALUES (?, ?, ?, ?, ?, ?)";
        $insert_stmt = $this->conn->prepare($insert_sql);
        if ($user_id) {
            $insert_stmt->bind_param("iiisss", $user_id, $product_id, $quantity, $size, $color, $session_id);
        } else {
            $null = null;
            $insert_stmt->bind_param("iiisss", $null, $product_id, $quantity, $size, $color, $session_id);
        }
        return $insert_stmt->execute();
    }
}
    
    /**
     * Получить содержимое корзины
     */
    public function getCart() {
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $session_id = $_SESSION['cart_session_id'];
        
        if (!$user_id && !$session_id) {
            return [
                'items' => [],
                'total_price' => 0,
                'total_quantity' => 0
            ];
        }
        
        $sql = "SELECT c.*, p.name, p.price, p.img 
                FROM cart c 
                JOIN products p ON c.product_id = p.id 
                WHERE ";
        
        if ($user_id) {
            $sql .= "c.user_id = ?";
            $params = [$user_id];
            $types = "i";
        } else {
            $sql .= "c.session_id = ?";
            $params = [$session_id];
            $types = "s";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        $stmt->execute();
        $result = $stmt->get_result();
        
        $cart_items = [];
        $total_price = 0;
        $total_quantity = 0;
        
        while ($row = $result->fetch_assoc()) {
            $row['subtotal'] = $row['price'] * $row['quantity'];
            $total_price += $row['subtotal'];
            $total_quantity += $row['quantity'];
            $cart_items[] = $row;
        }
        
        return [
            'items' => $cart_items,
            'total_price' => $total_price,
            'total_quantity' => $total_quantity
        ];
    }
    
    /**
     * Получить количество товаров в корзине (для иконки)
     */
    public function getCartCount() {
        $cart = $this->getCart();
        return $cart['total_quantity'];
    }
    
    /**
     * Обновить количество товара
     */
    public function updateQuantity($cart_id, $quantity) {
        if ($quantity <= 0) {
            return $this->removeFromCart($cart_id);
        }
        
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $session_id = $_SESSION['cart_session_id'];
        
        $sql = "UPDATE cart SET quantity = ? WHERE id = ? AND (";
        if ($user_id) {
            $sql .= "user_id = ?";
            $params = [$quantity, $cart_id, $user_id];
            $types = "iii";
        } else {
            $sql .= "session_id = ?";
            $params = [$quantity, $cart_id, $session_id];
            $types = "iis";
        }
        $sql .= ")";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    /**
     * Удалить товар из корзины
     */
    public function removeFromCart($cart_id) {
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $session_id = $_SESSION['cart_session_id'];
        
        $sql = "DELETE FROM cart WHERE id = ? AND (";
        if ($user_id) {
            $sql .= "user_id = ?";
            $params = [$cart_id, $user_id];
            $types = "ii";
        } else {
            $sql .= "session_id = ?";
            $params = [$cart_id, $session_id];
            $types = "is";
        }
        $sql .= ")";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    /**
     * Очистить корзину
     */
    public function clearCart() {
        $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : null;
        $session_id = $_SESSION['cart_session_id'];
        
        $sql = "DELETE FROM cart WHERE ";
        if ($user_id) {
            $sql .= "user_id = ?";
            $params = [$user_id];
            $types = "i";
        } else {
            $sql .= "session_id = ?";
            $params = [$session_id];
            $types = "s";
        }
        
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param($types, ...$params);
        return $stmt->execute();
    }
    
    /**
     * Объединить корзину гостя с корзиной пользователя при авторизации
     */
    public function mergeGuestCartWithUser($user_id) {
        $session_id = $_SESSION['cart_session_id'];
        
        // Получаем товары гостя
        $guest_items = [];
        $sql = "SELECT product_id, quantity, size, color FROM cart WHERE session_id = ? AND (user_id IS NULL OR user_id = 0)";
        $stmt = $this->conn->prepare($sql);
        $stmt->bind_param("s", $session_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        while ($row = $result->fetch_assoc()) {
            $guest_items[] = $row;
        }
        
        // Для каждого товара гостя
        foreach ($guest_items as $item) {
            // Проверяем, есть ли такой товар уже у пользователя
            $check_sql = "SELECT id, quantity FROM cart WHERE user_id = ? AND product_id = ?";
            $check_stmt = $this->conn->prepare($check_sql);
            $check_stmt->bind_param("ii", $user_id, $item['product_id']);
            $check_stmt->execute();
            $check_result = $check_stmt->get_result();
            
            if ($check_result->num_rows > 0) {
                // Товар есть - обновляем количество
                $check_row = $check_result->fetch_assoc();
                $new_quantity = $check_row['quantity'] + $item['quantity'];
                $update_sql = "UPDATE cart SET quantity = ? WHERE id = ?";
                $update_stmt = $this->conn->prepare($update_sql);
                $update_stmt->bind_param("ii", $new_quantity, $check_row['id']);
                $update_stmt->execute();
            } else {
                // Товара нет - добавляем
                $insert_sql = "INSERT INTO cart (user_id, product_id, quantity, size, color) 
                              VALUES (?, ?, ?, ?, ?)";
                $insert_stmt = $this->conn->prepare($insert_sql);
                $insert_stmt->bind_param("iiiss", $user_id, $item['product_id'], 
                                         $item['quantity'], $item['size'], $item['color']);
                $insert_stmt->execute();
            }
        }
        
        // Удаляем корзину гостя
        $delete_sql = "DELETE FROM cart WHERE session_id = ? AND (user_id IS NULL OR user_id = 0)";
        $delete_stmt = $this->conn->prepare($delete_sql);
        $delete_stmt->bind_param("s", $session_id);
        $delete_stmt->execute();
    }
}
?>