document.addEventListener('DOMContentLoaded', function() {
    'use strict';

    const form = document.querySelector('.needs-validation') || document.getElementById('loginForm');
    const emailInput = document.getElementById('login_email');
    const passwordInput = document.getElementById('login_password');

    form?.addEventListener('submit', async function(event) {
        event.preventDefault();
        event.stopPropagation();

        let hasCustomError = false;
        const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

        if (emailInput && !emailRegex.test(emailInput.value.trim())) {
            alert('Validációs hiba: Kérjük, érvényes e-mail címet adjon meg!');
            hasCustomError = true;
        }

        if (passwordInput && passwordInput.value.length < 4) {
            alert('Validációs hiba: A jelszó túl rövid!');
            hasCustomError = true;
        }

        form.classList.add('was-validated');

        if (!form.checkValidity() || hasCustomError) {
            return;
        }

        const email = emailInput.value.trim().toLowerCase();
        const password = passwordInput.value;

        try {
            const response = await fetch('bejelentkezes.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email: email, password: password })
            });

            const data = await response.json();

            if (!response.ok || !data.success) {
                alert(data.message || 'Sikertelen bejelentkezés!');
                return;
            }

            // Felhasználó adatainak mentése böngészőben
            sessionStorage.setItem('veload_user', JSON.stringify(data.user));

            // Átirányítás a PHP által meghatározott oldalra
            window.location.href = data.redirect;

        } catch (error) {
            console.error('Hálózati hiba:', error);
            alert('Nem sikerült kapcsolódni a szerverhez. Ellenőrizd, hogy fut-e a PHP szerver!');
        }
    }, false);
});
