// One shared enhancement layer, with real values left available to assistive technology.
const reduced = window.matchMedia('(prefers-reduced-motion: reduce)');
const counters = [];
const fills = [...document.querySelectorAll('[data-progress-fill]')];
const frames = new Map();
const counterSelector = '.th-stats dd, .scoreboard-stat strong, .tp-stat strong, .activation-summary strong, .admin-home-blocks strong';

document.querySelectorAll(counterSelector).forEach(element => {
    const original = element.textContent.trim();
    if (element.children.length || !/^\d[\d,]*(\.\d{1,2})?$/.test(original)) return;
    const value = Number(original.replaceAll(',', ''));
    if (!Number.isFinite(value) || value > 1000000) return;
    element.classList.add('motion-counter');
    const visual = document.createElement('span'); visual.className = 'motion-counter-visual'; visual.setAttribute('aria-hidden', 'true'); visual.textContent = original;
    const accessible = document.createElement('span'); accessible.className = 'motion-sr-only'; accessible.textContent = original;
    element.replaceChildren(visual, accessible);
    visual.style.setProperty('--counter-size', `${original.length}ch`);
    const decimals = original.split('.')[1]?.length || 0;
    counters.push({ element, visual, original, value, decimals, done: false });
});
const finish = counter => {
    if (frames.has(counter)) cancelAnimationFrame(frames.get(counter));
    frames.delete(counter); counter.visual.textContent = counter.original; counter.done = true;
};
const count = counter => {
    if (counter.done) return;
    counter.done = true;
    if (reduced.matches || counter.value === 0) { finish(counter); return; }
    const start = performance.now();
    const duration = window.matchMedia('(max-width: 600px)').matches ? 360 : 650;
    const format = new Intl.NumberFormat(document.documentElement.lang || 'en', { maximumFractionDigits: counter.decimals, useGrouping: counter.original.includes(',') });
    const tick = now => {
        const progress = Math.min(1, (now - start) / duration);
        counter.visual.textContent = format.format(counter.value * (1 - (1 - progress) ** 3));
        if (progress < 1 && !reduced.matches) frames.set(counter, requestAnimationFrame(tick));
        else finish(counter);
    };
    frames.set(counter, requestAnimationFrame(tick));
};
let observer;
if (!reduced.matches && 'IntersectionObserver' in window) {
    observer = new IntersectionObserver(entries => {
        entries.forEach(entry => {
            if (!entry.isIntersecting) return;
            const counter = counters.find(item => item.element === entry.target);
            if (counter) count(counter);
            else entry.target.removeAttribute('data-progress-pending');
            observer.unobserve(entry.target);
        });
    }, { threshold: 0.15 });
    counters.forEach(counter => observer.observe(counter.element));
    fills.forEach(fill => { fill.setAttribute('data-progress-pending', ''); observer.observe(fill); });
}
reduced.addEventListener('change', () => {
    if (!reduced.matches) return;
    observer?.disconnect(); counters.forEach(finish);
    fills.forEach(fill => fill.removeAttribute('data-progress-pending'));
});
document.addEventListener('visibilitychange', () => {
    if (document.hidden) counters.filter(counter => frames.has(counter)).forEach(finish);
});
document.querySelectorAll('a.button, button.button, .game-button, .workspace-panel-close').forEach(button => {
    if (button.closest('.admin-delete-panel, .tp-removal-panel, .enrollment-confirm, .block-review-actions')) return;
    button.setAttribute('data-motion-press', '');
});
document.querySelectorAll('.tp-empty, .scoreboard-empty').forEach(state => {
    const icon = document.createElement('span'); icon.className = 'motion-empty-icon'; icon.setAttribute('aria-hidden', 'true');
    // Decorative inbox; no status or success meaning is attached to an empty state.
    icon.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M4 4h16l2 12v4H2v-4L4 4ZM2 16h6l2 3h4l2-3h6M9 9h6"/></svg>';
    state.prepend(icon);
});
