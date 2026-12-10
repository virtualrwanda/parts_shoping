document.querySelectorAll('[data-promotions]').forEach(carousel => {
    const slides = Array.from(carousel.querySelectorAll('[data-slide]'));
    const toggle = carousel.querySelector('[data-toggle]');
    let current = 0;
    let timer;
    let playing = !window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    function move(step) {
        slides[current].hidden = true;
        current = (current + step + slides.length) % slides.length;
        slides[current].hidden = false;
    }
    function schedule() {
        clearInterval(timer);
        toggle.textContent = playing ? 'Pause' : 'Play';
        if (playing && !document.hidden && !carousel.matches(':hover, :focus-within')) {
            timer = setInterval(() => move(1), 6500);
        }
    }
    carousel.querySelector('[data-back]').onclick = () => move(-1);
    carousel.querySelector('[data-next]').onclick = () => move(1);
    toggle.onclick = () => { playing = !playing; schedule(); };
    carousel.onmouseenter = carousel.onmouseleave = carousel.onfocusin = schedule;
    carousel.onfocusout = () => setTimeout(schedule, 0);
    document.addEventListener('visibilitychange', schedule);
    carousel.querySelector('[data-controls]').hidden = false;
    schedule();
});
