const visibility = document.querySelector('#visibility');
const password = document.querySelector('#password');
visibility.hidden = false;
visibility.addEventListener('click', () => {
    const reveal = password.type === 'password';
    password.type = reveal ? 'text' : 'password';
    visibility.setAttribute('aria-label', reveal ? 'Hide password' : 'Show password');
});

const form = document.querySelector('#login-form');
const submit = form.querySelector('.sign-in');
form.addEventListener('submit', event => {
    if (submit.disabled) {
        event.preventDefault();
        return;
    }
    submit.disabled = true;
    submit.querySelector('span').textContent = 'Signing in…';
});
window.addEventListener('pageshow', () => {
    submit.disabled = false;
    submit.querySelector('span').textContent = 'Sign In';
});
