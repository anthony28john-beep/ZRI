// The actual HTML login panel grows out of the SVG briefcase; credentials never leave the form.
const login = document.querySelector('[data-login-experience]');
if (login) {
    const scene = login.querySelector('[data-login-scene]');
    const panel = login.querySelector('.form-panel');
    const origin = scene?.querySelector('[data-case-origin]');
    const skip = scene?.querySelector('[data-worker-skip]');
    const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
    let animation;
    let safetyTimer;
    let running = false;

    const finish = (focusForm = false) => {
        const focusOnSkip = document.activeElement === skip;
        running = false;
        clearTimeout(safetyTimer);
        animation?.cancel();
        animation = null;
        scene?.classList.remove('is-animated');
        login.classList.remove('is-login-opening');
        if (panel) panel.inert = false;
        if (skip) skip.hidden = true;
        if (focusForm || focusOnSkip) requestAnimationFrame(() => {
            if (!running && !panel?.inert) panel?.querySelector('input:not([type="hidden"])')?.focus();
        });
    };

    const play = () => {
        if (!scene || !panel || !origin || !skip || reduced.matches || !panel.animate) return;
        finish();
        // Measure before transforms, for both stacked and side-by-side layouts.
        const box = panel.getBoundingClientRect();
        const anchor = origin.getBoundingClientRect();
        const x = anchor.x + anchor.width / 2 - (box.x + box.width / 2);
        const y = anchor.y + anchor.height / 2 - (box.y + box.height * .92);
        try {
            running = true;
            panel.inert = true;
            skip.hidden = false;
            login.classList.add('is-login-opening');
            void scene.offsetWidth;
            scene.classList.add('is-animated');
            animation = panel.animate([
                { opacity: 0, transform: `translate(${x}px, ${y}px) scale(.035, .015) rotate(-6deg)`, offset: 0 },
                { opacity: 0, transform: `translate(${x}px, ${y}px) scale(.035, .015) rotate(-6deg)`, offset: .62 },
                { opacity: 1, transform: `translate(${x * .7}px, ${y * .7}px) scale(.16, .24) rotate(-6deg)`, offset: .70 },
                { opacity: 1, transform: `translate(${x * .12}px, ${y * .12}px) scale(.88, 1.06) rotate(1.5deg)`, offset: .85 },
                { opacity: 1, transform: 'translate(0, -5px) scale(1.02, 1.015) rotate(-.5deg)', offset: .93 },
                { opacity: 1, transform: 'translate(0, 0) scale(1) rotate(0)', offset: 1 },
            ], { duration: 3800, easing: 'linear', fill: 'both' });
            animation.onfinish = () => finish();
            // Release the form even if a browser fails to deliver an animation event.
            safetyTimer = window.setTimeout(() => finish(), 4200);
        } catch {
            finish();
        }
    };

    skip?.addEventListener('click', () => finish(true));
    reduced.addEventListener('change', () => finish());
    window.addEventListener('resize', () => { if (running) finish(); });
    window.addEventListener('pagehide', () => finish());
    window.addEventListener('pageshow', event => { if (event.persisted) finish(); });
    document.addEventListener('visibilitychange', () => { if (document.hidden && running) finish(); });
    document.addEventListener('keydown', event => {
        if (event.key === 'Escape' && running) { event.preventDefault(); finish(true); }
    });
    // Feedback and restored credentials must be visible immediately after a failed sign-in.
    finish();
    let entranceSeen = false;
    try {
        entranceSeen = sessionStorage.getItem('zri-login-entrance-seen') === 'true';
        sessionStorage.setItem('zri-login-entrance-seen', 'true');
    } catch { /* Without browser storage, the skippable entrance still works. */ }
    if (login.dataset.loginInstant !== 'true' && !entranceSeen) play();
}
