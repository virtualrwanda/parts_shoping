document.querySelectorAll('[data-hero-carousel]').forEach((carousel) => {
    const slides = Array.from(carousel.querySelectorAll('[data-hero-slide]'));
    const controls = carousel.querySelector('[data-hero-controls]');
    if (slides.length < 2 || !controls) return;
    const reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)');
    const toggle = controls.querySelector('[data-hero-toggle]');
    const status = controls.querySelector('[data-hero-status]');
    const dots = Array.from(controls.querySelectorAll('[data-hero-dot]'));
    const interval = Math.max(5000, Math.min(20000, Number(carousel.dataset.interval) || 7000));
    let current = 0;
    let timer;
    let playing = carousel.dataset.autoplay === 'true' && !reduceMotion.matches;
    function show(index) {
        current = (index + slides.length) % slides.length;
        slides.forEach((slide, position) => { slide.hidden = position !== current; });
        dots.forEach((dot, position) => dot.setAttribute('aria-pressed', String(position === current)));
        status.textContent = `${current + 1} / ${slides.length}`;
    }
    function schedule() {
        clearInterval(timer);
        toggle.textContent = playing ? 'Pause slideshow' : 'Play slideshow';
        toggle.setAttribute('aria-pressed', String(playing));
        status.setAttribute('aria-live', playing ? 'off' : 'polite');
        if (playing && !document.hidden && !carousel.matches(':hover, :focus-within')) {
            timer = setInterval(() => show(current + 1), interval);
        }
    }
    function manual(index) { playing = false; schedule(); show(index); }
    controls.querySelector('[data-hero-prev]').addEventListener('click', () => manual(current - 1));
    controls.querySelector('[data-hero-next]').addEventListener('click', () => manual(current + 1));
    dots.forEach((dot, index) => dot.addEventListener('click', () => manual(index)));
    toggle.addEventListener('click', () => { playing = !playing; schedule(); });
    carousel.addEventListener('keydown', (event) => {
        if (event.key === 'ArrowRight' || event.key === 'ArrowLeft') {
            event.preventDefault(); manual(current + (event.key === 'ArrowRight' ? 1 : -1));
        }
    });
    ['mouseenter', 'mouseleave', 'focusin'].forEach((event) => carousel.addEventListener(event, schedule));
    carousel.addEventListener('focusout', () => setTimeout(schedule, 0));
    document.addEventListener('visibilitychange', schedule);
    reduceMotion.addEventListener('change', () => { if (reduceMotion.matches) playing = false; schedule(); });
    let touchX = null;
    carousel.addEventListener('touchstart', (event) => { touchX = event.touches[0]?.clientX ?? null; }, {passive: true});
    carousel.addEventListener('touchend', (event) => {
        const end = event.changedTouches[0]?.clientX;
        if (touchX !== null && end !== undefined && Math.abs(end - touchX) > 60) manual(current + (end < touchX ? 1 : -1));
        touchX = null;
    }, {passive: true});
    controls.hidden = false;
    show(0);
    schedule();
});
