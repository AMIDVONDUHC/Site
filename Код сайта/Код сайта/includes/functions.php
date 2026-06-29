<?php
require_once __DIR__ . '/db.php';

function e($value) {
    return htmlspecialchars($value ?? '', ENT_QUOTES, 'UTF-8');
}

function redirect($url) {
    header("Location: {$url}");
    exit;
}

function isPost() {
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function formatPrice($price) {
    return number_format($price, 0, ',', ' ') . ' ₽';
}

function formatMinutes($minutes) {
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    return $hours > 0 ? "{$hours} ч {$mins} мин" : "{$mins} мин";
}

/*
| КНИГИ
*/

function getBooks() {
    global $pdo;
    return $pdo->query("SELECT * FROM books ORDER BY created_at DESC")->fetchAll();
}

function getBookById($bookId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id = ? LIMIT 1");
    $stmt->execute([$bookId]);
    return $stmt->fetch();
}

function getBookFormats($bookId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM book_formats WHERE book_id = ?");
    $stmt->execute([$bookId]);
    return $stmt->fetchAll();
}

function getBookFormat($formatId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM book_formats WHERE format_id = ? LIMIT 1");
    $stmt->execute([$formatId]);
    return $stmt->fetch();
}

function searchBooks($search = '', $age = '', $format = '') {
    global $pdo;
    $sql = "SELECT DISTINCT b.* FROM books b LEFT JOIN book_formats bf ON bf.book_id = b.book_id WHERE b.is_active = 1";
    $params = [];

    if (!empty($search)) {
        $sql .= " AND (b.title LIKE ? OR b.author LIKE ?)";
        $params[] = "%{$search}%";
        $params[] = "%{$search}%";
    }
    if (!empty($age)) {
        $sql .= " AND b.age_label = ?";
        $params[] = $age;
    }
    if (!empty($format)) {
        $sql .= " AND bf.type = ?";
        $params[] = $format;
    }

    $sql .= " ORDER BY b.created_at DESC";
    $stmt = $pdo->prepare($sql);
    $stmt->execute($params);
    return $stmt->fetchAll();
}

/*
| ДЕТСКИЕ ПРОФИЛИ
*/

function getChildrenByUser($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM child_profiles WHERE user_id = ? ORDER BY child_id DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getChild($childId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM child_profiles WHERE child_id = ? LIMIT 1");
    $stmt->execute([$childId]);
    return $stmt->fetch();
}

function countChildren($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT COUNT(*) total FROM child_profiles WHERE user_id = ?");
    $stmt->execute([$userId]);
    return (int)$stmt->fetch()['total'];
}

function createChild($userId, $childName, $ageLabel, $timeLimit) {
    global $pdo;
    if (countChildren($userId) >= 5) return false;
    $stmt = $pdo->prepare("INSERT INTO child_profiles (user_id, name, age_label, time_limit) VALUES (?, ?, ?, ?)");
    return $stmt->execute([$userId, trim($childName), $ageLabel, $timeLimit]);
}

function updateChild($childId, $childName, $ageLabel, $timeLimit) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE child_profiles SET name = ?, age_label = ?, time_limit = ? WHERE child_id = ?");
    return $stmt->execute([trim($childName), $ageLabel, $timeLimit, $childId]);
}

function deleteChild($childId) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM child_profiles WHERE child_id = ?");
    return $stmt->execute([$childId]);
}

/*
| РОДИТЕЛЬСКИЕ НАСТРОЙКИ
*/

function getParentSettings($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM parent_settings WHERE user_id = ? LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function updateParentSettings($userId, $requireApproval, $ageMode) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE parent_settings SET purchase_confirmation = ?, age_mode = ? WHERE user_id = ?");
    return $stmt->execute([$requireApproval, $ageMode, $userId]);
}

/*
| БИБЛИОТЕКА РЕБЁНКА
*/

function childHasAccess($childId, $bookId, $formatType) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT access_id FROM library_access WHERE child_id = ? AND book_id = ? AND format_type = ? LIMIT 1");
    $stmt->execute([$childId, $bookId, $formatType]);
    return (bool)$stmt->fetch();
}

function getChildLibrary($childId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT b.book_id, b.title, b.author, b.cover_image, b.age_label, b.genre,
               MAX(la.granted_at) as granted_at
        FROM library_access la
        INNER JOIN books b ON la.book_id = b.book_id
        WHERE la.child_id = ?
        GROUP BY b.book_id, b.title, b.author, b.cover_image, b.age_label, b.genre
        ORDER BY granted_at DESC
    ");
    $stmt->execute([$childId]);
    return $stmt->fetchAll();
}

function grantBookAccess($childId, $bookId, $formatType) {
    global $pdo;
    if (childHasAccess($childId, $bookId, $formatType)) return true;
    $stmt = $pdo->prepare("INSERT IGNORE INTO library_access (child_id, book_id, format_type) VALUES (?, ?, ?)");
    return $stmt->execute([$childId, $bookId, $formatType]);
}

function grantOrderToChildren($orderId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT user_id FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    $order = $stmt->fetch();
    if (!$order) return;

    $children = getChildrenByUser($order['user_id']);
    $items = $pdo->prepare("SELECT * FROM order_items WHERE order_id = ?");
    $items->execute([$orderId]);
    $items = $items->fetchAll();

    foreach ($children as $child) {
        foreach ($items as $item) {
            grantBookAccess($child['child_id'], $item['book_id'], $item['format_type']);
        }
    }
}

/*
| АУДИОПРОГРЕСС
*/

function getAudioProgress($childId, $bookId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM audio_progress WHERE child_id = ? AND book_id = ? LIMIT 1");
    $stmt->execute([$childId, $bookId]);
    return $stmt->fetch();
}

function getLastAudioPosition($childId, $bookId) {
    $progress = getAudioProgress($childId, $bookId);
    return $progress ? (int)$progress['seconds_position'] : 0;
}

function saveAudioProgress($childId, $bookId, $seconds) {
    global $pdo;
    $existing = getAudioProgress($childId, $bookId);
    if ($existing) {
        $stmt = $pdo->prepare("UPDATE audio_progress SET seconds_position = ? WHERE progress_id = ?");
        return $stmt->execute([$seconds, $existing['progress_id']]);
    }
    $stmt = $pdo->prepare("INSERT INTO audio_progress (child_id, book_id, seconds_position) VALUES (?, ?, ?)");
    return $stmt->execute([$childId, $bookId, $seconds]);
}

/*
| УЧЁТ ВРЕМЕНИ РЕБЁНКА
*/

function getTodayUsageMinutes($childId) {
    if (!isset($_SESSION['child_usage'])) $_SESSION['child_usage'] = [];
    $today = date('Y-m-d');
    if (isset($_SESSION['child_usage'][$childId]) && $_SESSION['child_usage'][$childId]['date'] === $today) {
        return (int)$_SESSION['child_usage'][$childId]['minutes'];
    }
    return 0;
}

function addUsageMinutes($childId, $minutes = 1) {
    if (!isset($_SESSION['child_usage'])) $_SESSION['child_usage'] = [];
    $today = date('Y-m-d');
    if (!isset($_SESSION['child_usage'][$childId])) {
        $_SESSION['child_usage'][$childId] = ['date' => $today, 'minutes' => 0];
    }
    $_SESSION['child_usage'][$childId]['minutes'] += $minutes;
}

function getRemainingMinutes($childId) {
    $child = getChild($childId);
    if (!$child) return 0;
    $limit = (int)$child['time_limit'];
    if ($limit <= 0) return PHP_INT_MAX;
    $used = getTodayUsageMinutes($childId);
    return max(0, $limit - $used);
}

function isTimeLimitExceeded($childId) {
    return getRemainingMinutes($childId) <= 0;
}

function isChildBlocked($childId) {
    $child = getChild($childId);
    if (!$child) return true;
    if ((int)$child['is_blocked'] === 1) return true;
    return isTimeLimitExceeded($childId);
}

/*
| КОРЗИНА (сессионная, по book_id)
*/

function initCart() {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
}

function addToCart($bookId) {
    initCart();
    if (isset($_SESSION['cart'][$bookId])) {
        $_SESSION['cart'][$bookId]['quantity']++;
    } else {
        $_SESSION['cart'][$bookId] = ['book_id' => $bookId, 'quantity' => 1];
    }
}

function removeFromCart($bookId) {
    initCart();
    unset($_SESSION['cart'][$bookId]);
}

function clearCart() {
    $_SESSION['cart'] = [];
}

function getCartItems() {
    initCart();
    if (empty($_SESSION['cart'])) return [];
    global $pdo;
    $ids = array_keys($_SESSION['cart']);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id IN ($placeholders)");
    $stmt->execute($ids);
    $books = $stmt->fetchAll();
    $result = [];
    foreach ($books as $book) {
        $qty = $_SESSION['cart'][$book['book_id']]['quantity'] ?? 1;
        $result[] = ['book' => $book, 'quantity' => $qty, 'subtotal' => $book['price'] * $qty];
    }
    return $result;
}

function getCartTotal() {
    $total = 0;
    foreach (getCartItems() as $item) {
        $total += $item['subtotal'];
    }
    return $total;
}

/*
| ЗАКАЗЫ
*/

function createOrder($userId) {
    global $pdo;
    $items = getCartItems();
    if (empty($items)) return false;

    $settings = getParentSettings($userId);
    $status = 'paid';
    if ($settings && $settings['purchase_confirmation']) {
        $status = 'pending';
    }

    $total = getCartTotal();
    $paymentId = uniqid('PAY_');

    $stmt = $pdo->prepare("INSERT INTO orders (user_id, total_amount, status, payment_id) VALUES (?, ?, ?, ?)");
    $stmt->execute([$userId, $total, $status, $paymentId]);
    $orderId = $pdo->lastInsertId();

    foreach ($items as $item) {
        $bookId = $item['book']['book_id'];
        $stmt = $pdo->prepare("INSERT INTO order_items (order_id, book_id, format_type, price) VALUES (?, ?, 'pdf', ?)");
        $stmt->execute([$orderId, $bookId, $item['book']['price']]);
    }

    if ($status === 'paid') {
        grantOrderToChildren($orderId);
    }

    clearCart();
    return $orderId;
}

function getOrder($orderId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE order_id = ?");
    $stmt->execute([$orderId]);
    return $stmt->fetch();
}

function getUserOrders($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM orders WHERE user_id = ? ORDER BY order_id DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}

function getOrderItems($orderId) {
    global $pdo;
    $stmt = $pdo->prepare("
        SELECT oi.*, b.title, b.author, b.cover_image
        FROM order_items oi
        INNER JOIN books b ON oi.book_id = b.book_id
        WHERE oi.order_id = ?
    ");
    $stmt->execute([$orderId]);
    return $stmt->fetchAll();
}

/*
| РЕКОМЕНДАЦИИ
*/

function getRecommendations($childId, $limit = 6) {
    global $pdo;
    $child = getChild($childId);
    if (!$child) return [];
    $stmt = $pdo->prepare("SELECT * FROM books WHERE is_active = 1 ORDER BY created_at DESC LIMIT ?");
    $stmt->execute([$limit]);
    return $stmt->fetchAll();
}

/*
| АДМИН ЛОГИ
*/

function logAdminAction($adminId, $actionType, $details = '') {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO admin_logs (admin_id, action_type, details) VALUES (?, ?, ?)");
    return $stmt->execute([$adminId, $actionType, $details]);
}

function getAdminLogs($limit = 100) {
    global $pdo;
    return $pdo->query("SELECT al.*, u.full_name FROM admin_logs al LEFT JOIN users u ON al.admin_id = u.user_id ORDER BY al.log_id DESC LIMIT {$limit}")->fetchAll();
}

/*
| ВОЗВРАТЫ
*/

function refundOrder($orderId, $adminId) {
    global $pdo;
    $stmt = $pdo->prepare("UPDATE orders SET status = 'refunded' WHERE order_id = ?");
    $result = $stmt->execute([$orderId]);
    if ($result) {
        logAdminAction($adminId, 'refund_order', 'Возврат заказа #' . $orderId);
        $stmt = $pdo->prepare("INSERT INTO refund_logs (order_id, reason, status) VALUES (?, 'Возврат через панель', 'approved')");
        $stmt->execute([$orderId]);
    }
    return $result;
}

/*
| СТАТИСТИКА
*/

function countUsers() {
    global $pdo;
    return (int)$pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
}

function countChildrenTotal() {
    global $pdo;
    return (int)$pdo->query("SELECT COUNT(*) FROM child_profiles")->fetchColumn();
}

function countBooks() {
    global $pdo;
    return (int)$pdo->query("SELECT COUNT(*) FROM books")->fetchColumn();
}

function countOrders() {
    global $pdo;
    return (int)$pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
}

function getTotalRevenue() {
    global $pdo;
    return (float)$pdo->query("SELECT COALESCE(SUM(total_amount), 0) FROM orders WHERE status='paid'")->fetchColumn();
}

/*
| ДЕТСКАЯ СЕССИЯ
*/

function setActiveChild($childId) {
    $_SESSION['child_id'] = $childId;
}

function getActiveChild() {
    if (!isset($_SESSION['child_id'])) return null;
    return getChild($_SESSION['child_id']);
}

function hasActiveChild() {
    return isset($_SESSION['child_id']);
}

/*
| ПОДПИСКИ
*/

function hasActiveSubscription($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

function createTrialSubscription($userId) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT INTO subscriptions (user_id, plan, status, starts_at, expires_at) VALUES (?, 'trial', 'active', NOW(), DATE_ADD(NOW(), INTERVAL 7 DAY))");
    return $stmt->execute([$userId]);
}

function getSubscriptionInfo($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT * FROM subscriptions WHERE user_id = ? AND status = 'active' AND expires_at > NOW() ORDER BY expires_at DESC LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch();
}

/*
| ЗАКЛАДКИ / БИБЛИОТЕКА
*/

function addBookmark($userId, $bookId) {
    global $pdo;
    $stmt = $pdo->prepare("INSERT IGNORE INTO bookmarks (user_id, book_id) VALUES (?, ?)");
    return $stmt->execute([$userId, $bookId]);
}

function removeBookmark($userId, $bookId) {
    global $pdo;
    $stmt = $pdo->prepare("DELETE FROM bookmarks WHERE user_id = ? AND book_id = ?");
    return $stmt->execute([$userId, $bookId]);
}

function isBookmarked($userId, $bookId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT bookmark_id FROM bookmarks WHERE user_id = ? AND book_id = ? LIMIT 1");
    $stmt->execute([$userId, $bookId]);
    return (bool)$stmt->fetch();
}

function getUserBookmarks($userId) {
    global $pdo;
    $stmt = $pdo->prepare("SELECT b.* FROM bookmarks bm INNER JOIN books b ON bm.book_id = b.book_id WHERE bm.user_id = ? ORDER BY bm.added_at DESC");
    $stmt->execute([$userId]);
    return $stmt->fetchAll();
}
