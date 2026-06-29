<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if (isset($_SESSION['user_id'])) {
    header('Location: /parent/dashboard.php');
    exit;
}

$error = '';
$success = '';
$email = '';
$full_name = '';
$step = 1;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'verify_code') {
        $userId = (int)($_SESSION['pending_user_id'] ?? 0);
        $code = trim($_POST['code'] ?? '');

        if (!$userId || strlen($code) !== 6) {
            $error = 'Введите 6-значный код';
        } else {
            $stmt = $pdo->prepare("SELECT * FROM verification_codes WHERE user_id = ? AND code = ? AND verified = 0 AND expires_at > NOW() ORDER BY id DESC LIMIT 1");
            $stmt->execute([$userId, $code]);
            $vc = $stmt->fetch();

            if (!$vc) {
                $error = 'Неверный или просроченный код';
            } else {
                $stmt = $pdo->prepare("UPDATE verification_codes SET verified = 1 WHERE id = ?");
                $stmt->execute([$vc['id']]);

                $stmt = $pdo->prepare("UPDATE users SET email_verified = 1 WHERE user_id = ?");
                $stmt->execute([$userId]);

                unset($_SESSION['pending_user_id']);

                $stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
                $stmt->execute([$userId]);
                $user = $stmt->fetch();

                $_SESSION['user_id'] = $user['user_id'];
                $_SESSION['role'] = $user['role'];
                $_SESSION['full_name'] = $user['full_name'];

                createTrialSubscription($user['user_id']);

                $stmt = $pdo->prepare("INSERT IGNORE INTO parent_settings (user_id) VALUES (?)");
                $stmt->execute([$user['user_id']]);

                header('Location: /parent/library.php');
                exit;
            }
        }
        $step = 2;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'resend') {
        $userId = (int)($_SESSION['pending_user_id'] ?? 0);
        if ($userId) {
            $code = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
            $stmt = $pdo->prepare("UPDATE verification_codes SET verified = 1 WHERE user_id = ? AND verified = 0");
            $stmt->execute([$userId]);

            $stmt = $pdo->prepare("INSERT INTO verification_codes (user_id, code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
            $stmt->execute([$userId, $code]);

            $stmt = $pdo->prepare("SELECT email FROM users WHERE user_id = ?");
            $stmt->execute([$userId]);
            $u = $stmt->fetch();
            $to = $u['email'];
            $subject = 'Код подтверждения — Чудо-сказка';
            $body = "Ваш код подтверждения: {$code}\n\nКод действителен 15 минут.";
            mail($to, $subject, $body);

            $success = "Код отправлен повторно на {$to}";
        }
        $step = 2;
    }

    if (isset($_POST['action']) && $_POST['action'] === 'register') {
        $email = trim($_POST['email'] ?? '');
        $full_name = trim($_POST['full_name'] ?? '');
        $password = $_POST['password'] ?? '';
        $password_confirm = $_POST['password_confirm'] ?? '';

        if (empty($email) || empty($full_name) || empty($password)) {
            $error = 'Заполните все поля';
        } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $error = 'Введите корректный email';
        } elseif (strlen($password) < 6) {
            $error = 'Пароль минимум 6 символов';
        } elseif ($password !== $password_confirm) {
            $error = 'Пароли не совпадают';
        } else {
            $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
            $stmt->execute([$email]);
            if ($stmt->fetch()) {
                $error = 'Этот email уже зарегистрирован';
            } else {
                $password_hash = password_hash($password, PASSWORD_DEFAULT);
                $stmt = $pdo->prepare("INSERT INTO users (email, password_hash, role, full_name, email_verified, created_at) VALUES (?, ?, 'parent', ?, 0, NOW())");
                if ($stmt->execute([$email, $password_hash, $full_name])) {
                    $userId = $pdo->lastInsertId();
                    $_SESSION['pending_user_id'] = $userId;

                    $code = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
                    $stmt = $pdo->prepare("INSERT INTO verification_codes (user_id, code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
                    $stmt->execute([$userId, $code]);

                    require_once __DIR__ . '/includes/mailer.php';
                    sendVerificationEmail($email, $full_name, $code);

                    $success = "Код отправлен на {$email}";
                    $_SESSION['show_code'] = $code;
                    $step = 2;
                } else {
                    $error = 'Ошибка при создании аккаунта';
                }
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Регистрация — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .auth-page{min-height:100vh;display:flex;flex-direction:column;}
        .auth-main{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 24px;}
        .auth-card{width:100%;max-width:420px;background:white;border-radius:var(--radius-lg);padding:40px 32px;box-shadow:var(--shadow-md);border:1px solid var(--border);}
        .auth-card h1{font-size:1.8rem;text-align:center;margin-bottom:4px;color:var(--accent);}
        .auth-subtitle{text-align:center;color:var(--text-secondary);margin-bottom:28px;font-weight:500;}
        .form-group{margin-bottom:16px;}
        .form-group label{display:block;font-weight:600;font-size:0.85rem;color:var(--text-secondary);margin-bottom:6px;}
        .form-group input{width:100%;padding:12px 16px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;font-size:0.95rem;transition:0.2s;box-sizing:border-box;}
        .form-group input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(232,115,74,0.1);}
        .auth-submit{width:100%;padding:14px;background:var(--accent);color:white;border:none;border-radius:100px;font-family:'Quicksand',sans-serif;font-weight:700;font-size:1rem;cursor:pointer;transition:0.2s;margin-top:8px;}
        .auth-submit:hover{background:var(--accent-hover);transform:translateY(-1px);}
        .auth-footer{text-align:center;margin-top:24px;font-size:0.9rem;color:var(--text-secondary);}
        .auth-footer a{color:var(--accent);font-weight:600;text-decoration:none;}
        .auth-footer a:hover{text-decoration:underline;}
        .auth-error{background:var(--accent-light);border-left:4px solid var(--accent);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:18px;color:var(--accent);font-size:0.9rem;font-weight:500;}
        .auth-success{background:var(--accent-green-light);border-left:4px solid var(--accent-green);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:18px;color:#2e7d32;font-size:0.9rem;font-weight:500;}
        .code-input{width:100%;padding:18px;text-align:center;font-size:2rem;font-weight:700;letter-spacing:12px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;transition:0.2s;box-sizing:border-box;}
        .code-input:focus{outline:none;border-color:var(--accent);box-shadow:0 0 0 3px rgba(232,115,74,0.1);}
        .resend-link{display:block;text-align:center;margin-top:16px;color:var(--text-secondary);font-size:0.9rem;}
        .resend-link a{color:var(--accent);font-weight:600;text-decoration:none;cursor:pointer;}
        .resend-link a:hover{text-decoration:underline;}
    </style>
</head>
<body class="auth-page">
<?php include __DIR__ . '/includes/header.php'; ?>

<main class="auth-main">
    <div class="auth-card">
        <?php if ($step === 1): ?>
            <h1>Чудо-сказка</h1>
            <div class="auth-subtitle">Создайте аккаунт</div>

            <?php if ($error): ?>
                <div class="auth-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="register">
                <div class="form-group">
                    <label>Ваше имя</label>
                    <input type="text" name="full_name" value="<?= htmlspecialchars($full_name) ?>" placeholder="Иван Иванов" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($email) ?>" placeholder="name@example.com" required>
                </div>
                <div class="form-group">
                    <label>Пароль</label>
                    <input type="password" name="password" placeholder="Минимум 6 символов" required>
                </div>
                <div class="form-group">
                    <label>Повторите пароль</label>
                    <input type="password" name="password_confirm" placeholder="Ещё раз" required>
                </div>
                <button type="submit" class="auth-submit">Зарегистрироваться</button>
            </form>

            <div class="auth-footer">
                Уже есть аккаунт? <a href="/login.php">Войти</a>
            </div>

        <?php elseif ($step === 2): ?>
            <h1>Чудо-сказка</h1>
            <div class="auth-subtitle">Подтвердите email</div>

            <?php if ($error): ?>
                <div class="auth-error"><?= htmlspecialchars($error) ?></div>
            <?php endif; ?>
            <?php if ($success): ?>
                <div class="auth-success"><?= htmlspecialchars($success) ?></div>
            <?php endif; ?>

            <p style="text-align:center;color:var(--text-secondary);margin-bottom:20px;">Введите 6-значный код из письма. Если письмо не пришло — проверьте папку «Спам».</p>

            <form method="POST">
                <input type="hidden" name="action" value="verify_code">
                <div class="form-group">
                    <input type="text" name="code" class="code-input" placeholder="000000" maxlength="6" pattern="[0-9]{6}" inputmode="numeric" autocomplete="one-time-code" required autofocus>
                </div>
                <button type="submit" class="auth-submit">Подтвердить</button>
            </form>

            <div class="resend-link">
                Не получили код? <a onclick="document.getElementById('resend-form').submit();">Отправить повторно</a>
            </div>
            <form id="resend-form" method="POST" style="display:none;"><input type="hidden" name="action" value="resend"></form>

            <div class="auth-footer">
                <a href="/register.php">Начать заново</a>
            </div>
        <?php endif; ?>
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>
