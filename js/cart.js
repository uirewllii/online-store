// Глобальная переменная для отслеживания активных запросов
let isAddingToCart = false;

// Функция добавления в корзину
function addToCart(productId, size = null, color = null, quantity = 1) {
    // Защита от двойного клика
    if (isAddingToCart) {
        showNotification('Пожалуйста, подождите...');
        return;
    }
    
    isAddingToCart = true;
    
    const formData = new FormData();
    formData.append('product_id', productId);
    formData.append('quantity', quantity);
    if (size) formData.append('size', size);
    if (color) formData.append('color', color);
    
    // Блокируем кнопку на время запроса
    const clickedButton = event?.target;
    if (clickedButton) {
        clickedButton.disabled = true;
        clickedButton.textContent = 'Добавляем...';
    }
    
    fetch('ajax_add_to_cart.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            showNotification(data.message);
            updateCartCount(data.cart_count);
            
            // Если пользователь не авторизован, показываем сообщение
            if (!data.is_logged_in) {
                setTimeout(() => {
                    showNotification('Товар сохранен в корзине. Войдите, чтобы не потерять его!');
                }, 1000);
            }
        } else {
            alert('Ошибка: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Ошибка:', error);
        alert('Произошла ошибка при добавлении в корзину');
    })
    .finally(() => {
        isAddingToCart = false;
        // Разблокируем кнопку
        if (clickedButton) {
            clickedButton.disabled = false;
            clickedButton.textContent = 'Добавить в корзину';
        }
    });
}

// Глобальная функция проверки авторизации (будет переопределена PHP)
function isUserLoggedIn() {
    return false; 
}

// Функция добавления в корзину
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
            showNotification(data.message);
            updateCartCount(data.cart_count);
            
            // Если пользователь не авторизован, показываем сообщение
            if (!data.is_logged_in) {
                setTimeout(() => {
                    showNotification('Товар сохранен в корзине. Войдите, чтобы не потерять его!');
                }, 1000);
            }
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
    // Удаляем предыдущие уведомления
    document.querySelectorAll('.notification').forEach(el => el.remove());
    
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
        font-family: "TransformaSans_Trial-Regular";
        box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
    `;
    
    document.body.appendChild(notification);
    
    // Удаляем через 3 секунды
    setTimeout(() => {
        notification.style.animation = 'slideOut 0.3s ease';
        setTimeout(() => {
            if (notification.parentNode) {
                document.body.removeChild(notification);
            }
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
if (!document.querySelector('#cart-notification-styles')) {
    const style = document.createElement('style');
    style.id = 'cart-notification-styles';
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
}

// Инициализация обработчиков при загрузке страницы
document.addEventListener('DOMContentLoaded', function() {
    // Обработчики для кнопок "Добавить в корзину"
    document.querySelectorAll('.add-to-cart-btn').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            e.stopPropagation();
            const productId = this.getAttribute('data-id');
            addToCart(productId);
        });
    });

    // Для большой кнопки на странице товара
    const largeCartBtn = document.querySelector('.add-to-cart-btn-large');
    if (largeCartBtn) {
        largeCartBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const productId = this.getAttribute('data-id');
            const selectedSize = document.querySelector('.size-btn.selected')?.getAttribute('data-size') || null;
            const selectedColor = document.querySelector('.color-btn.selected')?.getAttribute('data-color') || null;
            
            addToCart(productId, selectedSize, selectedColor, 1);
        });
    }
});