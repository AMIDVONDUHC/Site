<?php
$currentYear = date('Y');
?>
<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-col">
                <h4>Чудо-сказка</h4>
                <p>Библиотека детских сказок с аудио и чтением.</p>
            </div>
            <div class="footer-col">
                <h4>Разделы</h4>
                <ul>
                    <li><a href="/">Главная</a></li>
                    <li><a href="/catalog.php">Книги</a></li>
                    <li><a href="/about.php">О проекте</a></li>
                    <li><a href="/contact.php">Контакты</a></li>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Помощь</h4>
                <ul>
                    <li><a href="/faq.php">Вопросы и ответы</a></li>
                    <li><a href="/terms.php">Условия использования</a></li>
                    <li><a href="/privacy.php">Политика конфиденциальности</a></li>
                    <?php if (isset($_SESSION['user_id']) && $_SESSION['role'] === 'parent'): ?>
                        <li><a href="/parent/settings.php">Настройки родителя</a></li>
                    <?php endif; ?>
                </ul>
            </div>
            <div class="footer-col">
                <h4>Контакты</h4>
                <ul>
                    <li><a href="mailto:hellochudoskazka@gmail.com">hellochudoskazka@gmail.com</a></li>
                    <li><a href="tel:+79609443010">+7 960-944-30-10</a></li>
                </ul>
                <div class="social-links">
                    <a href="https://vk.com/heycovboychezaschel" target="_blank">ВКонтакте</a>
                </div>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?= $currentYear ?> «Чудо-сказка». Все права защищены.</p>
        </div>
    </div>
</footer>

<!-- 3D ЗАЯЦ -->
<div id="bunny3d">
    <div class="bunny-scene">
        <div class="bunny-shadow"></div>
        <div class="bunny-body-group">
            <div class="bunny-ear bunny-ear-l"></div>
            <div class="bunny-ear bunny-ear-r"></div>
            <div class="bunny-head">
                <div class="bunny-eye bunny-eye-l">
                    <div class="bunny-pupil"></div>
                    <div class="bunny-shine"></div>
                </div>
                <div class="bunny-eye bunny-eye-r">
                    <div class="bunny-pupil"></div>
                    <div class="bunny-shine"></div>
                </div>
                <div class="bunny-nose"></div>
                <div class="bunny-cheek bunny-cheek-l"></div>
                <div class="bunny-cheek bunny-cheek-r"></div>
            </div>
            <div class="bunny-torso">
                <div class="bunny-tummy"></div>
            </div>
            <div class="bunny-paw bunny-paw-l"></div>
            <div class="bunny-paw bunny-paw-r"></div>
            <div class="bunny-foot bunny-foot-l"></div>
            <div class="bunny-foot bunny-foot-r"></div>
        </div>
    </div>
</div>

<style>
#bunny3d {
    position: fixed;
    bottom: 20px;
    left: 24px;
    z-index: 1000;
    cursor: pointer;
    perspective: 600px;
    -webkit-tap-highlight-color: transparent;
    user-select: none;
}

.bunny-scene {
    width: 100px;
    height: 130px;
    position: relative;
    transform-style: preserve-3d;
    transform: rotateX(5deg) rotateY(-8deg);
    transition: transform 0.3s ease;
}

#bunny3d:hover .bunny-scene {
    transform: rotateX(5deg) rotateY(-8deg) scale(1.08);
}

.bunny-shadow {
    position: absolute;
    bottom: -5px;
    left: 50%;
    transform: translateX(-50%);
    width: 60px;
    height: 12px;
    background: radial-gradient(ellipse, rgba(0,0,0,0.18) 0%, transparent 70%);
    border-radius: 50%;
    transition: all 0.3s;
}

#bunny3d:active .bunny-shadow {
    width: 50px;
    height: 8px;
    opacity: 0.5;
}

.bunny-body-group {
    position: absolute;
    bottom: 8px;
    left: 50%;
    transform: translateX(-50%);
    width: 80px;
    height: 110px;
    transition: transform 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
}

/* Голова */
.bunny-head {
    position: absolute;
    top: 22px;
    left: 50%;
    transform: translateX(-50%);
    width: 52px;
    height: 48px;
    background: linear-gradient(160deg, #c8c8c8 0%, #a8a8a8 40%, #989898 100%);
    border-radius: 50% 50% 45% 45%;
    box-shadow:
        inset -3px -3px 8px rgba(0,0,0,0.1),
        inset 3px 3px 8px rgba(255,255,255,0.5),
        0 4px 12px rgba(0,0,0,0.15);
    z-index: 2;
}

/* Уши */
.bunny-ear {
    position: absolute;
    top: -18px;
    width: 16px;
    height: 36px;
    background: linear-gradient(160deg, #c8c8c8 0%, #a8a8a8 100%);
    border-radius: 50% 50% 40% 40%;
    box-shadow: inset -2px -2px 6px rgba(0,0,0,0.08), inset 2px 2px 6px rgba(255,255,255,0.4);
    transform-origin: bottom center;
    transition: transform 0.3s ease;
    z-index: 1;
}

.bunny-ear-l {
    left: 22px;
    transform: rotate(-8deg);
}

.bunny-ear-r {
    right: 22px;
    transform: rotate(8deg);
}

.bunny-ear::after {
    content: '';
    position: absolute;
    top: 6px;
    left: 50%;
    transform: translateX(-50%);
    width: 8px;
    height: 22px;
    background: linear-gradient(180deg, #ffb6c1 0%, #f5a0a0 100%);
    border-radius: 50%;
    opacity: 0.6;
}

/* Глаза */
.bunny-eye {
    position: absolute;
    top: 16px;
    width: 12px;
    height: 14px;
    background: #1a1a1a;
    border-radius: 50%;
    box-shadow: 0 1px 3px rgba(0,0,0,0.3);
}

.bunny-eye-l { left: 12px; }
.bunny-eye-r { right: 12px; }

.bunny-pupil {
    position: absolute;
    top: 3px;
    left: 3px;
    width: 6px;
    height: 6px;
    background: #0a0a0a;
    border-radius: 50%;
}

.bunny-shine {
    position: absolute;
    top: 2px;
    left: 2px;
    width: 4px;
    height: 4px;
    background: white;
    border-radius: 50%;
    opacity: 0.9;
}

/* Нос */
.bunny-nose {
    position: absolute;
    bottom: 14px;
    left: 50%;
    transform: translateX(-50%);
    width: 8px;
    height: 6px;
    background: #f5a0a0;
    border-radius: 50% 50% 40% 40%;
    box-shadow: 0 1px 2px rgba(0,0,0,0.1);
}

/* Щёки */
.bunny-cheek {
    position: absolute;
    bottom: 10px;
    width: 10px;
    height: 7px;
    background: #ffb6c1;
    border-radius: 50%;
    opacity: 0.4;
}

.bunny-cheek-l { left: 4px; }
.bunny-cheek-r { right: 4px; }

/* Тело */
.bunny-torso {
    position: absolute;
    bottom: 10px;
    left: 50%;
    transform: translateX(-50%);
    width: 48px;
    height: 40px;
    background: linear-gradient(170deg, #c8c8c8 0%, #a8a8a8 50%, #989898 100%);
    border-radius: 50% 50% 45% 45%;
    box-shadow:
        inset -3px -4px 10px rgba(0,0,0,0.1),
        inset 3px 3px 10px rgba(255,255,255,0.5),
        0 6px 16px rgba(0,0,0,0.12);
    z-index: 1;
}

.bunny-tummy {
    position: absolute;
    top: 6px;
    left: 50%;
    transform: translateX(-50%);
    width: 28px;
    height: 24px;
    background: linear-gradient(180deg, #d8d8d8 0%, #c0c0c0 100%);
    border-radius: 50%;
}

/* Лапки */
.bunny-paw {
    position: absolute;
    bottom: 16px;
    width: 18px;
    height: 14px;
    background: linear-gradient(160deg, #c8c8c8 0%, #a8a8a8 100%);
    border-radius: 50%;
    box-shadow: 0 2px 6px rgba(0,0,0,0.12);
    z-index: 3;
}

.bunny-paw-l { left: 4px; }
.bunny-paw-r { right: 4px; }

/* Ножки */
.bunny-foot {
    position: absolute;
    bottom: 0;
    width: 24px;
    height: 14px;
    background: linear-gradient(160deg, #c8c8c8 0%, #a8a8a8 100%);
    border-radius: 50%;
    box-shadow: 0 3px 8px rgba(0,0,0,0.12);
    z-index: 3;
}

.bunny-foot-l { left: 8px; }
.bunny-foot-r { right: 8px; }

/* ===== АНИМАЦИИ ПРИ НАЖАТИИ ===== */

/* Прыжок */
@keyframes bunnyJump {
    0% { transform: translateX(-50%) translateY(0) scaleY(1); }
    15% { transform: translateX(-50%) translateY(10px) scaleY(0.85) scaleX(1.1); }
    40% { transform: translateX(-50%) translateY(-30px) scaleY(1.1) scaleX(0.92); }
    65% { transform: translateX(-50%) translateY(-20px) scaleY(1.05) scaleX(0.96); }
    100% { transform: translateX(-50%) translateY(0) scaleY(1) scaleX(1); }
}

/* Поворот */
@keyframes bunnyWiggle {
    0% { transform: rotateX(5deg) rotateY(-8deg); }
    20% { transform: rotateX(5deg) rotateY(25deg); }
    40% { transform: rotateX(5deg) rotateY(-20deg); }
    60% { transform: rotateX(5deg) rotateY(15deg); }
    80% { transform: rotateX(5deg) rotateY(-10deg); }
    100% { transform: rotateX(5deg) rotateY(-8deg); }
}

/* Уши */
@keyframes earWiggleL {
    0% { transform: rotate(-8deg); }
    25% { transform: rotate(-30deg); }
    50% { transform: rotate(-5deg); }
    75% { transform: rotate(-20deg); }
    100% { transform: rotate(-8deg); }
}

@keyframes earWiggleR {
    0% { transform: rotate(8deg); }
    25% { transform: rotate(30deg); }
    50% { transform: rotate(5deg); }
    75% { transform: rotate(20deg); }
    100% { transform: rotate(8deg); }
}

/* Дыхание (постоянное) */
@keyframes bunnyBreathe {
    0%, 100% { transform: translateX(-50%) scaleY(1) scaleX(1); }
    50% { transform: translateX(-50%) scaleY(1.02) scaleX(0.98); }
}

/* Моргание */
@keyframes bunnyBlink {
    0%, 90%, 100% { transform: scaleY(1); }
    95% { transform: scaleY(0.1); }
}

/* Приседание перед прыжком */
@keyframes bunnySquash {
    0% { transform: translateX(-50%) scaleY(1) scaleX(1); }
    50% { transform: translateX(-50%) scaleY(0.85) scaleX(1.12); }
    100% { transform: translateX(-50%) scaleY(1) scaleX(1); }
}

/* Покачивание */
@keyframes bunnyRock {
    0%, 100% { transform: translateX(-50%) rotate(0deg); }
    25% { transform: translateX(-50%) rotate(-5deg); }
    75% { transform: translateX(-50%) rotate(5deg); }
}

/* Состояния анимаций */
#bunny3d.anim-jump .bunny-body-group {
    animation: bunnyJump 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}

#bunny3d.anim-jump .bunny-shadow {
    animation: bunnyJump 0.6s cubic-bezier(0.34, 1.56, 0.64, 1);
}

#bunny3d.anim-wiggle .bunny-scene {
    animation: bunnyWiggle 0.6s ease;
}

#bunny3d.anim-ears .bunny-ear-l {
    animation: earWiggleL 0.5s ease;
}

#bunny3d.anim-ears .bunny-ear-r {
    animation: earWiggleR 0.5s ease;
}

#bunny3d.anim-squash .bunny-body-group {
    animation: bunnySquash 0.4s ease;
}

#bunny3d.anim-rock .bunny-body-group {
    animation: bunnyRock 0.6s ease;
}

/* Моргание — периодическое */
.bunny-eye {
    animation: bunnyBlink 4s infinite;
}

.bunny-eye-r {
    animation-delay: 0.1s;
}

/* Дыхание — когда нет другой анимации */
#bunny3d:not([class*="anim-"]) .bunny-body-group {
    animation: bunnyBreathe 3s ease-in-out infinite;
}

/* Показать имя при наведении */
#bunny3d::after {
    content: 'Мишка';
    position: absolute;
    bottom: -8px;
    left: 50%;
    transform: translateX(-50%);
    background: #4a4a4a;
    color: white;
    padding: 4px 12px;
    border-radius: 100px;
    font-size: 0.7rem;
    font-weight: 700;
    white-space: nowrap;
    opacity: 0;
    transition: 0.3s;
    pointer-events: none;
}

#bunny3d:hover::after {
    opacity: 1;
    bottom: -12px;
}
@media (max-width: 768px) {
    #bunny3d { display: none; }
}
</style>

<script>
(function() {
    var bunny = document.getElementById('bunny3d');
    if (!bunny) return;

    var anims = ['anim-jump', 'anim-wiggle', 'anim-ears', 'anim-squash', 'anim-rock'];
    var cooldown = false;

    bunny.addEventListener('click', function(e) {
        e.stopPropagation();
        if (cooldown) return;
        cooldown = true;

        var anim = anims[Math.floor(Math.random() * anims.length)];
        bunny.classList.add(anim);

        var dur = anim === 'anim-jump' ? 600 : anim === 'anim-wiggle' ? 600 : 500;
        setTimeout(function() {
            bunny.classList.remove(anim);
            cooldown = false;
        }, dur);
    });
})();
</script>
