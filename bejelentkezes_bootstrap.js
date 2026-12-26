document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    const form = document.querySelector('.needs-validation') || document.getElementById('loginForm');
    const emailInput = document.getElementById('login_email');
    const passwordInput = document.getElementById('login_password');

    form?.addEventListener('submit', function(event) {
        let hasCustomError = false;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (emailInput && !emailRegex.test(emailInput.value)) {
            alert('Validációs hiba: Kérjük, érvényes e-mail címet adjon meg!');
            hasCustomError = true;
        }

        if (passwordInput && passwordInput.value.length < 4) {
            alert('Validációs hiba: A jelszó túl rövid!');
            hasCustomError = true;
        }

        if (!form.checkValidity() || hasCustomError) {
            event.preventDefault();
            event.stopPropagation();
        } else {
            event.preventDefault();
            const email = emailInput.value.trim().toLowerCase();

            if (email === 'admin@veload.hu') {
                window.location.href = 'admin_bootstrap.html';
            } else {
                alert('Sikeres bejelentkezés: ' + email);
                window.location.href = 'index_bootstrap.html';
            }
        }

        form.classList.add('was-validated');
    }, false);
});