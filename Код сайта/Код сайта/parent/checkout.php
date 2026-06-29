<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';
require_once __DIR__ . '/../includes/parent_guard.php';

$userId = $_SESSION['user_id'];
$cartItems = getCartItems();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($cartItems)) {
    $orderId = createOrder($userId);
    if ($orderId) {
        redirect('/parent/orders.php?success=1');
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .checkout-container{max-width:800px;margin:0 auto;padding:40px 0;}
        .checkout-container h1{font-size:2rem;margin-bottom:25px;}
        .checkout-item{display:flex;gap:20px;align-items:center;padding:15px 0;border-bottom:1px solid #ffe0c4;}
        .checkout-cover{width:60px;height:80px;border-radius:10px;overflow:hidden;background:#f4ece2;flex-shrink:0;display:flex;align-items:center;justify-content:center;}
        .checkout-cover img{width:100%;height:100%;object-fit:cover;}
        .checkout-info{flex:1;}
        .checkout-info h3{font-size:1rem;margin-bottom:3px;}
        .checkout-info p{color:#888;font-size:0.85rem;}
        .checkout-price{font-weight:700;color:#c4562c;font-size:1.1rem;}
        .checkout-summary{background:#fff3e8;border-radius:20px;padding:20px 25px;margin:25px 0;}
        .checkout-summary .row{display:flex;justify-content:space-between;padding:5px 0;}
        .checkout-summary .row.total{border-top:2px solid #ffd8b5;margin-top:10px;padding-top:12px;}
        .checkout-summary .row.total strong{font-size:1.3rem;color:#c4562c;}
        .checkout-note{background:#f0f9ff;padding:12px 18px;border-radius:14px;color:#555;font-size:0.9rem;margin-bottom:20px;}
        .checkout-actions{text-align:center;}
        .btn-pay{display:inline-block;padding:15px 60px;background:linear-gradient(95deg,#ff9068,#ff6b3d);color:white;border:none;border-radius:60px;font-weight:700;font-size:1.1rem;cursor:pointer;transition:0.3s;}
        .btn-pay:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(255,107,61,0.3);}
        .checkout-back{display:block;text-align:center;margin-top:15px;color:#ff8a5c;text-decoration:none;}
        .checkout-back:hover{text-decoration:underline;}
        .empty-cart{text-align:center;padding:60px 20px;}
        .empty-cart h2{margin-bottom:10px;}
        .empty-cart p{color:#888;margin-bottom:20px;}
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="checkout-container container">
        <h1>Checkout</h1>

        <?php if (empty($cartItems)): ?>
            <div class="empty-cart">
                <h2>Cart is empty</h2>
                <p>Add books from the catalog</p>
                <a href="/catalog.php" style="color:#ff8a5c;">Go to catalog &rarr;</a>
            </div>
        <?php else: ?>
            <?php foreach ($cartItems as $item): ?>
                <div class="checkout-item">
                    <div class="checkout-cover">
                        <?php if (!empty($item['book']['cover_image'])): ?>
                            <img src="<?= UPLOADS_URL . 'covers/' . basename($item['book']['cover_image']) ?>" alt="<?= e($item['book']['title']) ?>">
                        <?php else: ?>
                            <span style="font-size:1.5rem;"><i class="fas fa-book"></i></span>
                        <?php endif; ?>
                    </div>
                    <div class="checkout-info">
                        <h3><?= e($item['book']['title']) ?></h3>
                        <p><?= e($item['book']['author'] ?: 'Narodnaya') ?></p>
                        <p style="color:#aaa;font-size:0.8rem;">x <?= $item['quantity'] ?></p>
                    </div>
                    <div class="checkout-price"><?= formatPrice($item['subtotal']) ?></div>
                </div>
            <?php endforeach; ?>

            <div class="checkout-summary">
                <div class="row">
                    <span>Items:</span>
                    <span><?= count($cartItems) ?></span>
                </div>
                <div class="row total">
                    <strong>Total:</strong>
                    <strong><?= formatPrice(getCartTotal()) ?></strong>
                </div>
            </div>

            <div class="checkout-note">
                After confirmation, books will be available in your children's library automatically.
            </div>

            <div class="checkout-actions">
                <form method="POST" style="display:inline;">
                    <button type="submit" class="btn-pay">Confirm and Pay</button>
                </form>
            </div>
            <a href="/parent/cart.php" class="checkout-back">&larr; Back to cart</a>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/../includes/footer.php'; ?>
</body></html>
