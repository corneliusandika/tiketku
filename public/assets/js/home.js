/**
 * Animasi beranda: tumpukan tiket berganti otomatis dan parallax mengikuti pointer.
 * Semua efek dimatikan jika pengguna memilih "kurangi gerakan".
 */
(function () {
    const stage = document.querySelector('[data-home]');
    const stack = stage ? stage.querySelector('[data-stack]') : null;

    if (!stage || !stack) {
        return;
    }

    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const cards = Array.from(stack.querySelectorAll('.ticket-card:not(.is-empty)'));
    const INTERVAL = 4800;
    const ENTRANCE = 1900;

    let order = cards.slice();
    let timer = null;
    let paused = false;

    function applySlots() {
        order.forEach(function (card, index) {
            card.dataset.slot = String(index);
            card.tabIndex = index === 0 ? 0 : -1;
            card.setAttribute('aria-hidden', index === 0 ? 'false' : 'true');
        });
    }

    function bringToFront(card) {
        const index = order.indexOf(card);

        if (index <= 0) {
            return;
        }

        order = order.slice(index).concat(order.slice(0, index));
        applySlots();
    }

    function next() {
        if (order.length < 2) {
            return;
        }

        order.push(order.shift());
        applySlots();
    }

    function start() {
        stop();

        if (reduceMotion.matches || cards.length < 2) {
            return;
        }

        timer = window.setInterval(function () {
            if (!paused && !document.hidden) {
                next();
            }
        }, INTERVAL);
    }

    function stop() {
        if (timer !== null) {
            window.clearInterval(timer);
            timer = null;
        }
    }

    // Kartu di belakang: klik pertama membawanya ke depan, klik berikutnya membuka acara.
    cards.forEach(function (card) {
        card.addEventListener('click', function (event) {
            if (card.dataset.slot !== '0') {
                event.preventDefault();
                bringToFront(card);
                start();
            }
        });
    });

    stack.addEventListener('mouseenter', function () { paused = true; });
    stack.addEventListener('mouseleave', function () { paused = false; });
    stack.addEventListener('focusin', function () { paused = true; });
    stack.addEventListener('focusout', function () { paused = false; });

    applySlots();
    window.setTimeout(start, ENTRANCE);
    reduceMotion.addEventListener('change', start);

    // Parallax halus: nilai pointer dikejar perlahan supaya geraknya tidak tersentak.
    // Transform ditulis langsung ke dua elemen yang bergerak (bukan variabel CSS di seluruh
    // section) supaya browser tidak menghitung ulang style semua elemen tiap frame.
    const finePointer = window.matchMedia('(hover: hover) and (pointer: fine)');
    const grid = stage.querySelector('.home-grid');
    let targetX = 0;
    let targetY = 0;
    let currentX = 0;
    let currentY = 0;
    let frame = null;

    function render() {
        stack.style.transform = 'perspective(1100px) rotateX(' + (currentY * -6).toFixed(2) + 'deg) rotateY(' + (currentX * 8).toFixed(2) + 'deg)';

        if (grid) {
            grid.style.transform = 'translate3d(' + (currentX * -10).toFixed(1) + 'px, ' + (currentY * -10).toFixed(1) + 'px, 0)';
        }
    }

    function tick() {
        currentX += (targetX - currentX) * 0.08;
        currentY += (targetY - currentY) * 0.08;

        if (Math.abs(targetX - currentX) > 0.002 || Math.abs(targetY - currentY) > 0.002) {
            render();
            frame = window.requestAnimationFrame(tick);
        } else {
            currentX = targetX;
            currentY = targetY;
            render();
            frame = null;
            // Lepas layer GPU saat diam.
            stack.style.willChange = '';
            if (grid) grid.style.willChange = '';
        }
    }

    function queue() {
        if (frame === null) {
            stack.style.willChange = 'transform';
            if (grid) grid.style.willChange = 'transform';
            frame = window.requestAnimationFrame(tick);
        }
    }

    let rect = null;
    window.addEventListener('resize', function () { rect = null; });

    stage.addEventListener('pointermove', function (event) {
        if (reduceMotion.matches || !finePointer.matches) {
            return;
        }

        // Ukuran stage di-cache supaya pointermove tidak memaksa layout ulang.
        if (rect === null) rect = stage.getBoundingClientRect();
        targetX = Math.max(-1, Math.min(1, ((event.clientX - rect.left) / rect.width - 0.5) * 2));
        targetY = Math.max(-1, Math.min(1, ((event.clientY - rect.top) / rect.height - 0.5) * 2));
        queue();
    });

    stage.addEventListener('pointerleave', function () {
        targetX = 0;
        targetY = 0;
        queue();
    });
})();
