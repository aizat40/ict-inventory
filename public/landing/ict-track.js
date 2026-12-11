const header = document.querySelector('.site-header');
const menu = header.querySelector('.menu-toggle');
const navigation = header.querySelector('.site-nav');
const links = [...navigation.querySelectorAll('a[href^="#"]')];
const sections = links.map((link) => document.getElementById(link.hash.slice(1)));
const topLink = document.querySelector('.back-top');
const mobile = matchMedia('(max-width: 47.999rem)');
const motion = matchMedia('(prefers-reduced-motion: no-preference)');
const precisePointer = matchMedia('(hover: hover) and (pointer: fine)');
document.documentElement.classList.add('js');

function setMenu(open) {
    navigation.classList.toggle('open', open);
    menu.setAttribute('aria-expanded', String(open));
    menu.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    navigation.inert = mobile.matches && !open;
}

setMenu(false);
menu.addEventListener('click', () => setMenu(menu.getAttribute('aria-expanded') !== 'true'));
mobile.addEventListener('change', () => setMenu(false));

document.addEventListener('keydown', (event) => {
    if (event.key === 'Escape' && menu.getAttribute('aria-expanded') === 'true') {
        setMenu(false);
        menu.focus();
    }
});

for (const link of links) {
    link.addEventListener('click', () => {
        if (!mobile.matches) return;

        setMenu(false);
        const section = document.getElementById(link.hash.slice(1));
        section.tabIndex = -1;
        section.focus({ preventScroll: true });
    });
}

function syncNavigation() {
    header.classList.toggle('scrolled', scrollY > 12);
    topLink.hidden = scrollY < 480;

    const readingLine = header.offsetHeight + 60;
    let active = sections[0];
    for (const section of sections) {
        if (section.getBoundingClientRect().top <= readingLine) active = section;
    }
    for (const link of links) {
        if (link.hash === '#' + active.id) link.setAttribute('aria-current', 'location');
        else link.removeAttribute('aria-current');
    }
}

let pendingScroll = false;
window.addEventListener('scroll', () => {
    if (pendingScroll) return;
    pendingScroll = true;
    requestAnimationFrame(() => {
        pendingScroll = false;
        syncNavigation();
    });
}, { passive: true });
window.addEventListener('resize', syncNavigation);
syncNavigation();

if (motion.matches && 'IntersectionObserver' in window) {
    const observer = new IntersectionObserver((entries) => {
        for (const entry of entries) {
            if (!entry.isIntersecting) continue;
            entry.target.classList.add(entry.target.matches('.workflow') ? 'line-enter' : 'enter');
            observer.unobserve(entry.target);
        }
    }, { threshold: .13 });

    for (const element of document.querySelectorAll('.reveal, .workflow')) observer.observe(element);
}

const hero = document.querySelector('.hero');
const pointerProperties = ['--spot-x', '--spot-y', '--art-x', '--art-y'];
function resetPointer() {
    for (const property of pointerProperties) hero.style.removeProperty(property);
}
hero.addEventListener('pointermove', (event) => {
    if (!precisePointer.matches || !motion.matches || event.pointerType === 'touch') return;

    const bounds = hero.getBoundingClientRect();
    const x = (event.clientX - bounds.left) / bounds.width;
    const y = (event.clientY - bounds.top) / bounds.height;
    hero.style.setProperty('--spot-x', (x * 100) + '%');
    hero.style.setProperty('--spot-y', (y * 100) + '%');
    hero.style.setProperty('--art-x', ((x - .5) * 8) + 'px');
    hero.style.setProperty('--art-y', ((y - .5) * 6) + 'px');
});
hero.addEventListener('pointerleave', resetPointer);
motion.addEventListener('change', resetPointer);
precisePointer.addEventListener('change', resetPointer);
