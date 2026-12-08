// This tells the browser to wait until the HTML is fully loaded before running the script
document.addEventListener("DOMContentLoaded", function() {

    // --- FEATURE 1: Password Strength Validation ---
    // Look for the registration form on the page
    const registerForm = document.querySelector('form[action="register.php"]');
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(event) {
            const password = document.getElementById('password').value;
            
            // Check if the password is too short
            if (password.length < 6) {
                alert("Security Warning: Your password must be at least 6 characters long.");
                event.preventDefault(); // This command stops the form from submitting!
            }
        });
    }

    // --- FEATURE 2: Prevent Same-Team Matchups ---
    // Look for the team dropdowns on the Update Results page
    const homeTeamSelect = document.getElementById('home_team');
    const awayTeamSelect = document.getElementById('away_team');
    
    if (homeTeamSelect && awayTeamSelect) {
        
        // Listen for when the admin changes the Home Team dropdown
        homeTeamSelect.addEventListener('change', function() {
            if (homeTeamSelect.value === awayTeamSelect.value && homeTeamSelect.value !== "") {
                alert("Error: A team cannot play against itself!");
                awayTeamSelect.value = ""; // Instantly reset the away team selection
            }
        });
        
        // Listen for when the admin changes the Away Team dropdown
        awayTeamSelect.addEventListener('change', function() {
            if (homeTeamSelect.value === awayTeamSelect.value && awayTeamSelect.value !== "") {
                alert("Error: A team cannot play against itself!");
                homeTeamSelect.value = ""; // Instantly reset the home team selection
            }
        });
    }

    // --- FEATURE 3: Cookie Banner ---
    const cookieBanner = document.getElementById('cookie-banner');
    const acceptBtn = document.getElementById('accept-cookies');
    const rejectBtn = document.getElementById('reject-cookies');

    if (cookieBanner) {
        // 1. Check if a choice is already saved in the browser
        if (!localStorage.getItem('cookieChoice')) {
            // If nothing is saved, show the banner
            cookieBanner.style.display = 'flex';
        }

        // 2. When they click Accept
        acceptBtn.addEventListener('click', function() {
            localStorage.setItem('cookieChoice', 'accepted'); // Save to browser
            cookieBanner.style.display = 'none'; // Hide banner instantly
        });

        // 3. When they click Reject
        rejectBtn.addEventListener('click', function() {
            localStorage.setItem('cookieChoice', 'rejected'); // Save to browser
            cookieBanner.style.display = 'none'; // Hide banner instantly
        });
    }

    // --- FEATURE 4: Confetti for 1st Place ---
    const championLogo = document.querySelector('.champion-logo');
    if (championLogo) {
        // Wait half a second after the page loads, then fire!
        setTimeout(() => {
            confetti({
                particleCount: 150,
                spread: 80,
                origin: { y: 0.6 },
                colors: ['#ffcc00', '#ffffff', '#121212'] // Matching your site colors
            });
        }, 500);
    }

    // --- FEATURE 5: Page Transition (GOAL!) ---
    const overlay = document.getElementById('transition-overlay');
    const navLinks = document.querySelectorAll('nav a'); // Targets your navigation menu

    navLinks.forEach(link => {
        link.addEventListener('click', function(e) {
            // Ignore the logout button or empty links so they function normally
            if (!link.href || link.href.includes('logout.php')) return;
            
            e.preventDefault(); // Stop the browser from instantly changing the page
            const targetUrl = link.href;

            // Trigger the animation
            overlay.classList.add('active');

            // Wait 600 milliseconds for the animation to play, then actually change the page
            setTimeout(() => {
                window.location.href = targetUrl;
            }, 600);
        });
    });
    
});

