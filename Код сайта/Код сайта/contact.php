<?php
require_once __DIR__ . '/includes/config.php';

$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $message = trim($_POST['message'] ?? '');
    if (empty($name) || empty($email) || empty($message)) {
        $error = 'Заполните все поля';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $error = 'Введите корректный email';
    } else {
        $success = 'Спасибо! Мы ответим вам в ближайшее время.';
        $_POST = [];
    }
}
?>
<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Контакты — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .contact-grid{display:grid;grid-template-columns:1fr 1fr;gap:30px;margin-top:30px;}
        .contact-card{background:white;border-radius:20px;padding:24px;border:1px solid #ffe0c4;overflow:hidden;}
        @media(max-width:768px){.contact-grid{grid-template-columns:1fr;} .contact-card{padding:20px;}}
        .contact-card{background:white;border-radius:var(--radius-lg);padding:32px;border:1px solid var(--border);box-shadow:var(--shadow-xs);}
        .contact-card h2{font-size:1.4rem;margin-bottom:20px;color:var(--accent);}
        .contact-list{list-style:none;}
        .contact-list li{padding:12px 0;border-bottom:1px solid var(--border);color:var(--text-secondary);display:flex;flex-wrap:wrap;gap:6px;word-wrap:break-word;overflow-wrap:break-word;}
        .contact-list li:last-child{border-bottom:none;}
        .contact-list strong{color:var(--text-primary);min-width:80px;}
        .contact-form .form-group{margin-bottom:16px;}
        .contact-form label{display:block;font-weight:600;font-size:0.85rem;color:var(--text-secondary);margin-bottom:6px;}
        .contact-form input,.contact-form textarea{width:100%;padding:12px 16px;border:2px solid var(--border);border-radius:var(--radius-sm);font-family:'Quicksand',sans-serif;font-size:0.95rem;transition:0.2s;box-sizing:border-box;}
        .contact-form textarea{min-height:120px;resize:vertical;border-radius:var(--radius-md);}
        .contact-form input:focus,.contact-form textarea:focus{outline:none;border-color:var(--accent);}
        .contact-submit{width:100%;padding:14px;background:var(--accent);color:white;border:none;border-radius:100px;font-family:'Quicksand',sans-serif;font-weight:700;font-size:1rem;cursor:pointer;transition:0.2s;}
        .contact-submit:hover{background:var(--accent-hover);}
        .alert-success{background:var(--accent-green-light);border-left:4px solid var(--accent-green);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:16px;color:#2e7d32;font-size:0.9rem;}
        .alert-error{background:var(--accent-light);border-left:4px solid var(--accent);padding:12px 16px;border-radius:var(--radius-sm);margin-bottom:16px;color:var(--accent);font-size:0.9rem;}
        .social-btn{display:inline-block;padding:10px 24px;background:var(--accent);color:white;border-radius:100px;text-decoration:none;font-weight:600;font-size:0.9rem;transition:0.2s;margin-top:16px;}
    </style>
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main>
    <section>
        <div class="container">
            <div class="section-header">
                <h2>Контакты</h2>
                <p>Свяжитесь с нами любым удобным способом</p>
            </div>

            <div class="contact-grid">
                <div class="contact-card">
                    <h2>Наши контакты</h2>
                    <ul class="contact-list">
                        <li><strong>Email</strong> hellochudoskazka@gmail.com</li>
                        <li><strong>Телефон</strong> +7 960-944-30-10</li>
                        <li><strong>Адрес</strong> г. Барнаул, ул. Крупской, 103</li>
                        <li><strong>Режим</strong> Пн-Пт, 10:00 – 19:00</li>
                    </ul>
                    <a href="https://vk.com/heycovboychezaschel" class="social-btn" target="_blank"><i class="fab fa-vk"></i> ВКонтакте</a>
                </div>

                <div class="contact-card">
                    <h2>Написать нам</h2>
                    <?php if ($success): ?><div class="alert-success"><?= htmlspecialchars($success) ?></div><?php endif; ?>
                    <?php if ($error): ?><div class="alert-error"><?= htmlspecialchars($error) ?></div><?php endif; ?>
                    <form method="POST" class="contact-form">
                        <div class="form-group"><label>Имя</label><input type="text" name="name" value="<?= htmlspecialchars($_POST['name'] ?? '') ?>" required></div>
                        <div class="form-group"><label>Email</label><input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required></div>
                        <div class="form-group"><label>Сообщение</label><textarea name="message" required><?= htmlspecialchars($_POST['message'] ?? '') ?></textarea></div>
                        <button type="submit" class="contact-submit">Отправить</button>
                    </form>
                </div>
            </div>

            <div style="margin-top:40px;border-radius:var(--radius-lg);overflow:hidden;border:1px solid var(--border);box-shadow:var(--shadow-sm);">
                <iframe src="https://yandex.ru/map-widget/v1/?ll=83.724116%2C53.333918&z=16&pt=83.724116%2C53.333918%2Cpm2rdl&text=%D0%91%D0%B0%D1%80%D0%BD%D0%B0%D1%83%D0%BB%2C%20%D1%83%D0%BB.%20%D0%9A%D1%80%D1%83%D0%BF%D1%81%D0%BA%D0%BE%D0%B9%2C%20103" width="100%" height="400" style="border:0;display:block;" allowfullscreen loading="lazy"></iframe>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>
