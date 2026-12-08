<?php include 'header.php'; ?>
<main>
    <section class="card">
        <div class="section-header">
            <div>
                <h2>Privacy Policy</h2>
                <p class="section-subtitle">How Apex Standings handles demo account data.</p>
            </div>
        </div>
        <p>Apex Standings is an educational course project for IMS207/IMS301. We keep data collection minimal and never collect real financial or sensitive personal information.</p>
        <ul class="info-list">
            <li><strong>Account Information:</strong> Only your chosen username, email address, and favourite team preference are stored in our database. Passwords are stored exclusively as one-way cryptographic hashes using PHP <code>password_hash()</code>.</li>
            <li><strong>Sessions &amp; Cookies:</strong> A PHP session cookie is used only to keep you signed in and remember your role. Your cookie banner preference is saved locally in your browser via <code>localStorage</code>.</li>
            <li><strong>Public Data Notice:</strong> Please use fictional names and test emails only—do not submit real personal data.</li>
        </ul>
    </section>
</main>
<?php include 'footer.php'; ?>
