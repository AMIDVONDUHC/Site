<?php
require_once __DIR__ . '/includes/config.php';
require_once __DIR__ . '/includes/db.php';
require_once __DIR__ . '/includes/functions.php';

if (!isset($_SESSION['pending_user_id'])) {
    header('Location: /login.php');
    exit;
}

$error = '';
$success = '';
$userId = $_SESSION['pending_user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'verify_code') {
        $code = trim($_POST['code'] ?? '');

        if (strlen($code) !== 6) {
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

                if ($user['role'] === 'admin') header('Location: /admin/index.php');
                elseif ($user['role'] === 'parent') header('Location: /parent/dashboard.php');
                else { $_SESSION['child_mode'] = true; header('Location: /child/library.php'); }
                exit;
            }
        }
    }

    if (isset($_POST['action']) && $_POST['action'] === 'resend') {
        $code = str_pad(random_int(100000, 999999), 6, '0', STR_PAD_LEFT);
        $stmt = $pdo->prepare("UPDATE verification_codes SET verified = 1 WHERE user_id = ? AND verified = 0");
        $stmt->execute([$userId]);
        $stmt = $pdo->prepare("INSERT INTO verification_codes (user_id, code, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 15 MINUTE))");
        $stmt->execute([$userId, $code]);

        $stmt = $pdo->prepare("SELECT email FROM users WHERE user_id = ?");
        $stmt->execute([$userId]);
        $u = $stmt->fetch();
        require_once __DIR__ . '/includes/mailer.php';
        sendVerificationEmail($u['email'], '', $code);

        $success = "Код отправлен повторно";
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Подтверждение — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .auth-page{min-height:100vh;display:flex;flex-direction:column;}
        .auth-main{flex:1;display:flex;align-items:center;justify-content:center;padding:40px 24px;}
        .auth-card{width:100%;max-width:420px;background:white;border-radius:var(--radius-lg);padding:40px 32px;box-shadow:var(--shadow-md);border:1px solid var(--border);}
        .auth-card h1{font-size:1.8rem;text-align:center;margin-bottom:4px;color:var(--accent);}
        .auth-subtitle{text-align:center;color:var(--text-secondary);margin-bottom:28px;font-weight:500;}
        .auth-submit{width:100%;padding:14px;background:var(--accent);color:white;border:none;border-radius:100px;font-family:'Quicksand',sans-serif;font-weight:700;font-size:1rem;cursor:pointer;transition:0.2s;margin-top:8px;}
        .auth-submit:hover{background:var(--accent-hover);transform:translateY(-1px);}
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
        <h1>Чудо-сказка</h1>
        <div class="auth-subtitle">Подтвердите вход</div>

        <?php if ($error): ?>
            <div class="auth-error"><?= htmlspecialchars($error) ?></div>
        <?php endif; ?>
        <?php if ($success): ?>
            <div class="auth-success"><?= htmlspecialchars($success) ?></div>
        <?php endif; ?>

        <p style="text-align:center;color:var(--text-secondary);margin-bottom:20px;">Введите 6-значный код. Если письмо не пришло — проверьте «Спам».</p>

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
    </div>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>
