'use strict';

function setupBanners(hero) {
    const slides = Array.from(hero.querySelectorAll('.slide'));
    if (slides.length < 2) return;

    const dots = hero.querySelectorAll('.dot');
    const rotation = hero.querySelector('#rotation');
    const reducedMotion = matchMedia('(prefers-reduced-motion: reduce)');
    const wrap = (index) => (index + slides.length) % slides.length;
    let paused = reducedMotion.matches;
    let visible = false;
    let active = 0;
    let timer;
    let touch;

    function schedule() {
        clearTimeout(timer);
        rotation.dataset.paused = String(paused);
        rotation.title = paused ? 'Play banners' : 'Pause banners';
        rotation.setAttribute('aria-label', rotation.title);
        if (paused || document.hidden || !visible || hero.hidden) return;

        // Prepare just the next image, leaving the rest to lazy loading.
        slides[wrap(active + 1)].querySelector('img').loading = 'eager';
        timer = setTimeout(() => {
            if (touch || document.querySelector('dialog[open]') ||
                hero.querySelector('.intro :focus, .intro a:hover, .intro button:hover')) {
                schedule();
            } else {
                show(active + 1);
            }
        }, 8000);
    }

    function show(index) {
        slides[active].hidden = true;
        dots[active].setAttribute('aria-pressed', 'false');
        active = wrap(index);
        slides[active].hidden = false;
        dots[active].setAttribute('aria-pressed', 'true');
        schedule();
    }

    hero.querySelector('#prev').onclick = () => show(active - 1);
    hero.querySelector('#next').onclick = () => show(active + 1);
    dots.forEach((dot, index) => (dot.onclick = () => show(index)));
    rotation.onclick = () => {
        paused = !paused;
        schedule();
    };
    hero.addEventListener('keydown', (event) => {
        if (event.key !== 'ArrowLeft' && event.key !== 'ArrowRight') return;
        event.preventDefault();
        show(active + (event.key === 'ArrowLeft' ? -1 : 1));
        dots[active].focus({ preventScroll: true });
    });
    hero.addEventListener('touchstart', (event) => {
        touch = event.touches.length === 1 ? event.touches[0] : null;
    }, { passive: true });
    hero.addEventListener('touchend', (event) => {
        if (!touch) return;
        const end = event.changedTouches[0];
        const dx = touch.clientX - end.clientX;
        const dy = touch.clientY - end.clientY;
        touch = null;
        if (Math.abs(dx) > Math.max(50, Math.abs(dy))) show(active + Math.sign(dx));
    });
    hero.addEventListener('touchcancel', () => { touch = null; });
    reducedMotion.addEventListener('change', () => {
        paused = reducedMotion.matches;
        schedule();
    });
    document.addEventListener('visibilitychange', schedule);
    new IntersectionObserver(([entry]) => {
        visible = entry.isIntersecting;
        schedule();
    }).observe(hero);
    schedule();
}

setupBanners(document.querySelector('.hero'));
