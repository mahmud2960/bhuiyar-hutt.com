export function bindBackToTop(button, focusTarget) {
    const update = () => { button.hidden = window.scrollY < 80; };
    const goToTop = (event) => {
        if (event.detail === 0) focusTarget?.focus({ preventScroll: true });
        window.scrollTo({
            top: 0,
            behavior: window.matchMedia('(prefers-reduced-motion: reduce)').matches ? 'instant' : 'smooth',
        });
    };

    update();
    window.addEventListener('scroll', update, { passive: true });
    window.addEventListener('pageshow', update);
    button.addEventListener('click', goToTop);

    return () => {
        window.removeEventListener('scroll', update);
        window.removeEventListener('pageshow', update);
        button.removeEventListener('click', goToTop);
    };
}
