function refreshCaptcha() {
    const display = document.getElementById('captcha-display');
    const input = document.querySelector('input[name="captcha"]');
    if (!display || !input) return;

    // Optional: include CSRF token if present in form (defense-in-depth for captcha refresh)
    const csrf = document.querySelector('input[name="csrf_token"]')?.value;
    fetch('refresh_captcha.php', {
        method: 'POST',
        headers: csrf ? { 'X-CSRF-Token': csrf } : {}
    }).then(r => {
        if (!r.ok) throw new Error('Captcha refresh failed');
        return r.text();
    }).then(code => {
        display.textContent = code.trim();
        input.value = '';
    }).catch(err => {
        console.error(err);
        // Graceful fallback UI feedback
        display.textContent = 'ERROR';
        setTimeout(() => refreshCaptcha(), 1500);
    });
}