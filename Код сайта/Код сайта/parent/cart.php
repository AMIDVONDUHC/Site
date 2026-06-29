<?php
require_once __DIR__ . '/../includes/config.php';
require_once __DIR__ . '/../includes/db.php';
require_once __DIR__ . '/../includes/functions.php';

$cart = $_SESSION['cart'] ?? [];
$cartItems = [];
$totalPrice = 0;

if (!empty($cart)) {
    $ids = array_keys($cart);
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    $stmt = $pdo->prepare("SELECT * FROM books WHERE book_id IN ($placeholders)");
    $stmt->execute($ids);
    $books = $stmt->fetchAll();

    foreach ($books as $book) {
        $qty = $cart[$book['book_id']]['quantity'] ?? 1;
        $cartItems[] = [
            'book' => $book,
            'quantity' => $qty,
            'subtotal' => $book['price'] * $qty
        ];
        $totalPrice += $book['price'] * $qty;
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>&#1050;&#1086;&#1088;&#1079;&#1080;&#1085;&#1072; &#8211; &#1063;&#1091;&#1076;&#1086;-&#1089;&#1082;&#1072;&#1079;&#1082;&#1072;</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Nunito:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .cart-container{max-width:900px;margin:0 auto;padding:40px 0;}
        .cart-header{display:flex;justify-content:space-between;align-items:center;margin-bottom:30px;}
        .cart-header h1{font-size:2rem;color:#2d2a26;}
        .cart-clear{background:none;border:2px solid #ffe0c4;color:#b47c48;padding:8px 20px;border-radius:40px;cursor:pointer;font-weight:600;transition:0.2s;}
        .cart-clear:hover{background:#ffe0c4;color:#c4562c;}
        .cart-item{display:flex;gap:20px;align-items:center;padding:20px;background:white;border:1px solid #ffe0c4;border-radius:20px;margin-bottom:15px;transition:0.2s;}
        .cart-item:hover{box-shadow:0 4px 15px rgba(0,0,0,0.05);}
        .cart-item-cover{width:80px;height:100px;border-radius:12px;overflow:hidden;flex-shrink:0;background:#f4ece2;display:flex;align-items:center;justify-content:center;}
        .cart-item-cover img{width:100%;height:100%;object-fit:cover;}
        .cart-item-cover .no-cover{color:#ccc;font-size:2rem;}
        .cart-item-info{flex:1;}
        .cart-item-info h3{font-size:1.1rem;margin-bottom:4px;color:#2d2a26;}
        .cart-item-info .author{color:#888;font-size:0.9rem;}
        .cart-item-info .price-per{color:#ff8a5c;font-weight:600;margin-top:6px;}
        .cart-item-controls{display:flex;align-items:center;gap:10px;}
        .qty-btn{width:36px;height:36px;border-radius:50%;border:2px solid #ffe0c4;background:white;color:#c4562c;font-size:1.2rem;font-weight:700;cursor:pointer;display:flex;align-items:center;justify-content:center;transition:0.2s;}
        .qty-btn:hover{background:#ffe0c4;}
        .qty-btn:disabled{opacity:0.3;cursor:not-allowed;}
        .qty-value{font-size:1.1rem;font-weight:700;min-width:30px;text-align:center;}
        .cart-item-price{font-size:1.2rem;font-weight:700;color:#c4562c;min-width:100px;text-align:right;}
        .cart-item-remove{background:none;border:none;color:#ddd;cursor:pointer;font-size:1.1rem;padding:5px;transition:0.2s;}
        .cart-item-remove:hover{color:#ff6b3d;}
        .cart-summary{background:#fff3e8;border-radius:24px;padding:25px 30px;margin-top:25px;}
        .cart-summary-row{display:flex;justify-content:space-between;align-items:center;padding:8px 0;}
        .cart-summary-row.total{border-top:2px solid #ffd8b5;margin-top:10px;padding-top:15px;}
        .cart-summary-row.total strong{font-size:1.4rem;color:#c4562c;}
        .cart-actions{display:flex;gap:15px;margin-top:25px;justify-content:center;}
        .btn-checkout{background:linear-gradient(95deg,#ff9068,#ff6b3d);color:white;padding:15px 50px;border-radius:60px;font-weight:700;text-decoration:none;border:none;font-size:1.1rem;cursor:pointer;transition:0.3s;}
        .btn-checkout:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(255,107,61,0.3);}
        .btn-continue{background:white;border:2px solid #ffe0c4;color:#c4562c;padding:15px 30px;border-radius:60px;font-weight:600;text-decoration:none;transition:0.2s;}
        .btn-continue:hover{background:#fff3e8;}
        .empty-cart{text-align:center;padding:60px 20px;}
        .empty-cart h2{margin-bottom:10px;color:#2d2a26;}
        .empty-cart p{color:#888;margin-bottom:25px;}
        .empty-cart a{display:inline-block;background:linear-gradient(95deg,#ff9068,#ff6b3d);color:white;padding:12px 30px;border-radius:40px;font-weight:600;text-decoration:none;}
        .added-toast{position:fixed;top:20px;right:20px;background:#2d2a26;color:white;padding:12px 24px;border-radius:12px;z-index:9999;opacity:0;transform:translateY(-10px);transition:0.3s;pointer-events:none;}
        .added-toast.show{opacity:1;transform:translateY(0);}
        @media(max-width:600px){
            .cart-item{flex-wrap:wrap;gap:12px;}
            .cart-item-controls{width:100%;justify-content:center;margin-top:5px;}
            .cart-item-price{text-align:center;width:100%;}
            .cart-actions{flex-direction:column;}
        }
    </style>
</head>
<body>
<?php include __DIR__ . '/../includes/header.php'; ?>

<main>
    <div class="cart-container container">
        <?php if (empty($cartItems)): ?>
            <div class="empty-cart">
                <h2>&#1050;&#1086;&#1088;&#1079;&#1080;&#1085;&#1072; &#1087;&#1091;&#1089;&#1090;&#1072;</h2>
                <p>&#1044;&#1086;&#1073;&#1072;&#1074;&#1100;&#1090;&#1077; &#1082;&#1085;&#1080;&#1075;&#1080; &#1080;&#1079; &#1082;&#1072;&#1090;&#1072;&#1083;&#1086;&#1075;&#1072;</p>
                <a href="/catalog.php">&#1055;&#1077;&#1088;&#1077;&#1081;&#1090;&#1080; &#1082; &#1087;&#1086;&#1082;&#1091;&#1087;&#1082;&#1072;&#1084;</a>
            </div>
        <?php else: ?>
            <div class="cart-header">
                <h1>&#1050;&#1086;&#1088;&#1079;&#1080;&#1085;&#1072; (<?= count($cartItems) ?>)</h1>
                <button class="cart-clear" onclick="clearCart()">&#1054;&#1095;&#1080;&#1089;&#1090;&#1080;&#1090;&#1100; &#1082;&#1086;&#1088;&#1079;&#1080;&#1085;&#1091;</button>
            </div>

            <div id="cart-items">
                <?php foreach ($cartItems as $item): ?>
                    <div class="cart-item" id="cart-item-<?= $item['book']['book_id'] ?>">
                        <div class="cart-item-cover">
                            <?php if (!empty($item['book']['cover_image'])): ?>
                                <img src="<?= UPLOADS_URL . 'covers/' . basename($item['book']['cover_image']) ?>" alt="<?= e($item['book']['title']) ?>">
                            <?php else: ?>
                                <div class="no-cover"><i class="fas fa-book"></i></div>
                            <?php endif; ?>
                        </div>
                        <div class="cart-item-info">
                            <h3><?= e($item['book']['title']) ?></h3>
                            <p class="author"><?= e($item['book']['author'] ?: 'Narodnaya') ?></p>
                            <p class="price-per"><?= $item['book']['price'] > 0 ? formatPrice($item['book']['price']) : 'Free' ?></p>
                        </div>
                        <div class="cart-item-controls">
                            <button class="qty-btn" onclick="updateQty(<?= $item['book']['book_id'] ?>, 'decrease')" <?= $item['quantity'] <= 1 ? 'disabled' : '' ?>>&minus;</button>
                            <span class="qty-value" id="qty-<?= $item['book']['book_id'] ?>"><?= $item['quantity'] ?></span>
                            <button class="qty-btn" onclick="updateQty(<?= $item['book']['book_id'] ?>, 'increase')">+</button>
                        </div>
                        <div class="cart-item-price" id="subtotal-<?= $item['book']['book_id'] ?>"><?= formatPrice($item['subtotal']) ?></div>
                        <button class="cart-item-remove" onclick="removeItem(<?= $item['book']['book_id'] ?>)" title="Удалить"><i class="fas fa-times"></i></button>
                    </div>
                <?php endforeach; ?>
            </div>

            <div class="cart-summary">
                <div class="cart-summary-row">
                    <span>&#1058;&#1086;&#1074;&#1072;&#1088;&#1086;&#1074;:</span>
                    <span id="cart-items-count"><?= count($cartItems) ?></span>
                </div>
                <div class="cart-summary-row total">
                    <strong>&#1048;&#1090;&#1086;&#1075;&#1086;:</strong>
                    <strong id="cart-total"><?= formatPrice($totalPrice) ?></strong>
                </div>
            </div>

            <div class="cart-actions">
                <a href="/catalog.php" class="btn-continue">&#1055;&#1088;&#1086;&#1076;&#1086;&#1083;&#1078;&#1080;&#1090;&#1100; &#1087;&#1086;&#1082;&#1091;&#1087;&#1082;&#1080;</a>
                <a href="/parent/checkout.php" class="btn-checkout">&#1054;&#1092;&#1086;&#1088;&#1084;&#1080;&#1090;&#1100; &#1079;&#1072;&#1082;&#1072;&#1079;</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<div class="added-toast" id="toast"></div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<script>
function showToast(msg) {
    var t = document.getElementById('toast');
    if (!t) return;
    t.textContent = msg;
    t.classList.add('show');
    setTimeout(function() { t.classList.remove('show'); }, 2000);
}

async function cartAction(bookId, action) {
    try {
        var r = await fetch('/ajax/cart.php', {
            method: 'POST',
            headers: {'Content-Type': 'application/x-www-form-urlencoded'},
            body: 'book_id=' + bookId + '&action=' + action
        });
        var data = await r.json();
        if (data.success) {
            updateCartBadge(data.cart_count);
            return data;
        }
    } catch(e) {}
    return null;
}

function updateQty(bookId, action) {
    cartAction(bookId, action).then(function(data) {
        if (!data) return;
        location.reload();
    });
}

function removeItem(bookId) {
    if (!confirm('Delete from cart?')) return;
    cartAction(bookId, 'remove').then(function(data) {
        if (!data) return;
        var el = document.getElementById('cart-item-' + bookId);
        if (el) {
            el.style.opacity = '0';
            el.style.transform = 'translateX(50px)';
            el.style.transition = '0.3s';
            setTimeout(function() {
                el.remove();
                var items = document.querySelectorAll('.cart-item');
                if (items.length === 0) location.reload();
            }, 300);
        }
    });
}

function clearCart() {
    if (!confirm('Clear cart?')) return;
    document.querySelectorAll('.cart-item').forEach(function(el) {
        var id = el.id.replace('cart-item-', '');
        cartAction(id, 'remove');
    });
    setTimeout(function() { location.reload(); }, 500);
}

function updateCartBadge(count) {
    document.querySelectorAll('.cart-count').forEach(function(el) {
        el.textContent = count;
        el.style.display = count > 0 ? 'inline' : 'none';
    });
}
</script>
</body></html>
