// Wait until the HTML is fully loaded before running the script
document.addEventListener("DOMContentLoaded", function() {

    // --- FEATURE 1: Password Strength Validation ---
    const registerForm = document.querySelector('form[action="register.php"]');

    if (registerForm) {
        registerForm.addEventListener('submit', function(event) {
            const password = document.getElementById('password').value;

            if (password.length < 6) {
                alert("Security Warning: Your password must be at least 6 characters long.");
                event.preventDefault();
            }
        });
    }

    // --- FEATURE 2: Prevent Same-Team Matchups ---
    const homeTeamSelect = document.getElementById('home_team');
    const awayTeamSelect = document.getElementById('away_team');

    if (homeTeamSelect && awayTeamSelect) {
        homeTeamSelect.addEventListener('change', function() {
            if (homeTeamSelect.value === awayTeamSelect.value && homeTeamSelect.value !== "") {
                alert("Error: A team cannot play against itself!");
                awayTeamSelect.value = "";
            }
        });

        awayTeamSelect.addEventListener('change', function() {
            if (homeTeamSelect.value === awayTeamSelect.value && awayTeamSelect.value !== "") {
                alert("Error: A team cannot play against itself!");
                homeTeamSelect.value = "";
            }
        });
    }

    // --- FEATURE 3: Cookie Banner ---
    const cookieBanner = document.getElementById('cookie-banner');
    const acceptBtn = document.getElementById('accept-cookies');
    const rejectBtn = document.getElementById('reject-cookies');

    if (cookieBanner) {
        if (!localStorage.getItem('cookieChoice')) {
            cookieBanner.style.display = 'flex';
        }

        acceptBtn.addEventListener('click', function() {
            localStorage.setItem('cookieChoice', 'accepted');
            cookieBanner.style.display = 'none';
        });

        rejectBtn.addEventListener('click', function() {
            localStorage.setItem('cookieChoice', 'rejected');
            cookieBanner.style.display = 'none';
        });
    }

    // --- FEATURE 4: Confetti for 1st Place ---
    const championLogo = document.querySelector('.champion-logo');
    if (championLogo && typeof confetti === 'function') {
        setTimeout(() => {
            confetti({
                particleCount: 150,
                spread: 80,
                origin: { y: 0.6 },
                colors: ['#ffcc00', '#ffffff', '#121212']
            });
        }, 500);
    }

    // --- FEATURE 5: Page Transition (GOAL!) ---
    const overlay = document.getElementById('transition-overlay');
    const navLinks = document.querySelectorAll('nav a');

    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            if (!link.href || link.href.includes('logout.php') || !overlay) return;

            e.preventDefault();
            const targetUrl = link.href;

            overlay.classList.add('active');

            setTimeout(() => {
                window.location.href = targetUrl;
            }, 600);
        });
    });

    // --- FEATURE 6: Live Team Logo Image Preview & Size Check ---
    const teamLogoInput = document.getElementById('team_logo');
    if (teamLogoInput) {
        const previewWrapper = document.createElement('div');
        previewWrapper.id = 'logo-preview-wrapper';
        previewWrapper.innerHTML = '<span>Selected Logo Preview:</span><img id="logo-preview" alt="Selected logo preview">';

        const warningText = document.createElement('p');
        warningText.className = 'upload-warning';
        warningText.style.display = 'none';

        teamLogoInput.insertAdjacentElement('afterend', previewWrapper);
        previewWrapper.insertAdjacentElement('afterend', warningText);

        const previewImg = document.getElementById('logo-preview');

        teamLogoInput.addEventListener('change', function() {
            warningText.style.display = 'none';
            warningText.textContent = '';

            const file = teamLogoInput.files && teamLogoInput.files[0];
            if (!file) {
                previewWrapper.style.display = 'none';
                return;
            }

            if (file.size > 1048576) {
                warningText.textContent = 'Selected file is larger than 1 MB. Please choose a smaller image.';
                warningText.style.display = 'block';
                previewWrapper.style.display = 'none';
                teamLogoInput.value = '';
                return;
            }

            if (!file.type.startsWith('image/')) {
                warningText.textContent = 'Please select an image file (JPG, PNG, GIF, or WEBP).';
                warningText.style.display = 'block';
                previewWrapper.style.display = 'none';
                teamLogoInput.value = '';
                return;
            }

            const reader = new FileReader();
            reader.onload = function(event) {
                previewImg.src = event.target.result;
                previewWrapper.style.display = 'block';
            };
            reader.readAsDataURL(file);
        });
    }

});
