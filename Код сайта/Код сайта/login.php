<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';

if (isset($_SESSION['user_id'])) {
    if ($_SESSION['role'] === 'admin') { header('Location: /admin/index.php'); exit; }
    elseif ($_SESSION['role'] === 'parent') { header('Location: /parent/dashboard.php'); exit; }
    else { $_SESSION['child_mode'] = true; header('Location: /child/library.php'); exit; }
}

$error = '';
$email = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        $error = 'Заполните все поля';
    } else {
        $stmt = $pdo->prepare("SELECT user_id, email, password_hash, role, full_name, status FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$user || !password_verify($password, $user['password_hash']) || !$user['status']) {
            $error = 'Неверный email или пароль';
        } elseif ($user['role'] === 'admin') {
            // Админ без верификации
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            header('Location: /admin/index.php');
            exit;
        } else {
            // Все остальные — без верификации
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['role'] = $user['role'];
            $_SESSION['full_name'] = $user['full_name'];
            header('Location: /parent/dashboard.php');
            exit;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вход — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .auth-page{min-height:100vh;display:flex;flex-direction:column;}
        .auth-main{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 24px;}
        .auth-card{width:100%;max-width:420px;background:white;border-radius:var(--radius-lg);padding:40px 32px;box-shadow:var(--shadow-md);border:1px solid var(--border);}
        .auth-card h1{font-size:1.8rem;text-align:center;margin-bottom:4px;color:var(--accent);}
        .auth-subtitle{text-align:center;color:var(--text-secondary);margin-bottom:28px;font-weight:500;}
        .auth-card .form-group{margin-bottom:16px;}
        .auth-card label{display:block;font-weight:600;font-size:0.85rem;color:var(--text-secondary);margin-bottom:6px;}
        .auth-card input[type="email"],
        .auth-card input[type="password"]{width:100%;padding:12px 16px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;font-size:0.95rem;transition:0.2s;box-sizing:border-box;}
        .auth-card input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(232,115,74,0.1);}
        .auth-submit{width:100%;padding:14px;background:var(--accent);color:white;border:none;border-radius:100px;font-family:'Quicksand',sans-serif;font-weight:700;font-size:1rem;cursor:pointer;transition:0.2s;margin-top:8px;}
        .auth-submit:hover{background:var(--accent-hover);transform:translateY(-1px);}
        .auth-footer{text-align:center;margin-top:24px;font-size:0.9rem;color:var(--text-secondary);}
        .auth-footer a{color:var(--accent);font-weight:600;text-decoration:none;}
        .auth-footer a:hover{text-decoration:underline;}
        .auth-error{background:var(--accent-light);border-left:4px solid var(--accent);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:18px;color:var(--accent);font-size:0.9rem;font-weight:500;}
    </style>
</head>
<body class="auth-page">
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="auth-main">
    <div class="auth-card">
        <h1>Чудо-сказка</h1>
        <div class="auth-subtitle">Войдите в аккаунт</div>

        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="form-group">
                <label>Email</label>
                <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="name@example.com" required autofocus>
            </div>
            <div class="form-group">
                <label>Пароль</label>
                <input type="password" name="password" placeholder="Ваш пароль" required>
            </div>
            <button type="submit" class="auth-submit">Войти</button>
        </form>

        <div class="auth-footer">
            Нет аккаунта? <a href="/register.php">Зарегистрироваться</a>
        </div>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>
