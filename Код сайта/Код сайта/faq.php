<!DOCTYPE html>
<html lang="ru">
<head>
    <meta charset="UTF-8"><meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Вопросы и ответы — Чудо-сказка</title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .faq-list{max-width:700px;margin:0 auto;}
        .faq-item{background:white;border:1px solid var(--border);border-radius:var(--radius-md);margin-bottom:10px;overflow:hidden;transition:0.2s;}
        .faq-item:hover{box-shadow:var(--shadow-sm);}
        .faq-q{padding:18px 22px;cursor:pointer;font-weight:700;color:var(--text-primary);display:flex;justify-content:space-between;align-items:center;transition:0.2s;}
        .faq-q:hover{color:var(--accent);}
        .faq-q::after{content:'+';font-size:1.3rem;color:var(--accent);transition:0.3s;font-weight:400;}
        .faq-item.open .faq-q::after{transform:rotate(45deg);}
        .faq-a{max-height:0;overflow:hidden;transition:max-height 0.3s;color:var(--text-secondary);line-height:1.7;}
        .faq-item.open .faq-a{max-height:300px;padding:0 22px 18px;}
    </style>
</head>
<body>
<?php include __DIR__ . '/includes/header.php'; ?>
<main><section><div class="container">
    <div class="section-header"><h2>Вопросы и ответы</h2></div>
    <div class="faq-list">
        <div class="faq-item" onclick="this.classList.toggle('open')"><div class="faq-q">Что такое «Чудо-сказка»?</div><div class="faq-a">Безопасный онлайн-сервис для детей и родителей, где можно читать электронные книги и слушать аудиосказки. Без рекламы, с контролем времени.</div></div>
        <div class="faq-item" onclick="this.classList.toggle('open')"><div class="faq-q">Как работает пробная подписка?</div><div class="faq-a">При регистрации каждый получает бесплатный доступ на 7 дней. После — необходима платная подписка.</div></div>
        <div class="faq-item" onclick="this.classList.toggle('open')"><div class="faq-q">Как добавить ребёнка?</div><div class="faq-a">В личном кабинете перейдите в раздел «Дети» и нажмите «Добавить». Укажите имя и возраст.</div></div>
        <div class="faq-item" onclick="this.classList.toggle('open')"><div class="faq-q">Как добавить книгу в библиотеку?</div><div class="faq-a">В каталоге нажмите «+ В библиотеку» и выберите ребёнка. Книга станет доступна в его библиотеке.</div></div>
        <div class="faq-item" onclick="this.classList.toggle('open')"><div class="faq-q">Как работает контроль времени?</div><div class="faq-a">Родитель устанавливает лимит для каждого ребёнка. Когда время исчерпано — ребёнку будет предложено закончить.</div></div>
        <div class="faq-item" onclick="this.classList.toggle('open')"><div class="faq-q">Есть ли реклама?</div><div class="faq-a">Нет. Сервис полностью без рекламы и посторонних ссылок.</div></div>
    </div>
</div></section></main>
<?php include __DIR__ . '/includes/footer.php'; ?>
</body></html>
