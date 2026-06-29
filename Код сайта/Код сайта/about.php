<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>О проекте — Чудо-сказка</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .about-features{display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:20px;margin:30px 0;}
        .about-feature{background:white;border:1px solid var(--border);border-radius:var(--radius-md);padding:28px 20px;text-align:center;transition:0.2s;}
        .about-feature:hover{transform:translateY(-3px);box-shadow:var(--shadow-md);}
        .about-feature .icon{width:56px;height:56px;border-radius:50%;background:var(--accent-light);color:var(--accent);display:inline-flex;align-items:center;justify-content:center;font-size:1.3rem;margin-bottom:14px;}
        .about-feature h3{font-size:1rem;margin-bottom:6px;}
        .about-feature p{font-size:0.85rem;color:var(--text-secondary);line-height:1.5;}
        .about-content h2{font-size:1.4rem;color:var(--accent);margin:30px 0 10px;border-left:4px solid var(--accent);padding-left:14px;}
        .about-content p{color:var(--text-secondary);line-height:1.8;margin-bottom:12px;}
        .about-content ul{margin:10px 0 16px 20px;color:var(--text-secondary);line-height:1.8;}
    </style>
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>

<main>
    <section>
        <div class="container">
            <div class="section-header">
                <h2>О проекте</h2>
            </div>

            <div class="about-content" style="max-width:800px;margin:0 auto;">
                <p>«Чудо-сказка» — безопасный онлайн-сервис для детей и родителей. Мы верим, что чтение — лучший способ развития ребёнка.</p>

                <div class="about-features">
                    <div class="about-feature">
                        <div class="icon"><i class="fas fa-shield"></i></div>
                        <h3>Безопасная среда</h3>
                        <p>Без рекламы, без посторонних ссылок, без опасного контента</p>
                    </div>
                    <div class="about-feature">
                        <div class="icon"><i class="fas fa-users"></i></div>
                        <h3>Раздельные роли</h3>
                        <p>Родитель управляет покупками, ребёнок читает и слушает</p>
                    </div>
                    <div class="about-feature">
                        <div class="icon"><i class="fas fa-headphones"></i></div>
                        <h3>Аудиосказки</h3>
                        <p>Профессиональное озвучивание с сохранением прогресса</p>
                    </div>
                    <div class="about-feature">
                        <div class="icon"><i class="fas fa-clock"></i></div>
                        <h3>Контроль времени</h3>
                        <p>Родитель устанавливает лимит на чтение и прослушивание</p>
                    </div>
                </div>

                <h2>Наша миссия</h2>
                <p>Создать пространство, где дети свободно погружаются в мир sách, а родители спокойны за то, что ребёнок проводит время с пользой.</p>

                <h2>Как это работает</h2>
                <p>Родитель регистрируется, получает пробную подписку на 7 дней, добавляет профили детей и распределяет книги. Ребёнок выбирает: читать или слушать.</p>

                <h2>Контакты</h2>
                <p><a href="mailto:hellochudoskazka@gmail.com" style="color:var(--accent);">hellochudoskazka@gmail.com</a> или через страницу <a href="/contact.php" style="color:var(--accent);">Контакты</a></p>
            </div>
        </div>
    </section>
</main>

<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>
