const mobile = matchMedia('(max-width: 800px)');
const sidebar = document.querySelector('#sidebar');
const workspace = document.querySelector('#workspace');
const toggle = document.querySelector('#toggle');
const closeMenu = document.querySelector('#close-menu');
const backdrop = document.querySelector('#backdrop');
const profile = document.querySelector('.profile');

function drawer(open) {
    document.body.classList.toggle('open', open);
    sidebar.inert = mobile.matches && !open;
    workspace.inert = open;
    backdrop.hidden = !open;
    toggle.setAttribute('aria-expanded', String(mobile.matches ? open : !document.body.classList.contains('compact')));
    if (open) closeMenu.focus();
}

function dismiss() {
    drawer(false);
    toggle.focus();
}

toggle.addEventListener('click', () => {
    if (mobile.matches) drawer(true);
    else {
        document.body.classList.toggle('compact');
        drawer(false);
    }
});
closeMenu.addEventListener('click', dismiss);
backdrop.addEventListener('click', dismiss);
mobile.addEventListener('change', () => drawer(false));
drawer(false);
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') {
        if (document.body.classList.contains('open')) dismiss();
        else if (profile.open) {
            profile.open = false;
            profile.querySelector('summary').focus();
        }
    }
});
document.addEventListener('click', event => {
    if (!profile.contains(event.target)) profile.open = false;
});

const count = document.querySelector('[data-count]');
if (count && !matchMedia('(prefers-reduced-motion: reduce)').matches) {
    const target = Number(count.dataset.count);
    const start = performance.now();
    function animate(now) {
        const progress = Math.min(1, (now - start) / 280);
        count.textContent = Math.round(target * progress).toLocaleString('en');
        if (progress < 1) requestAnimationFrame(animate);
    }
    requestAnimationFrame(animate);
}
