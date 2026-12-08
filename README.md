# E9 — League Fixtures and Standings (Apex Standings)

Course project for **IMS207 / IMS301 Web Design and Internet Programming (Fall 2026)**.

- **Topic Code:** E9 — League fixtures and standings
- **Author:** Feras Elborno (`@Haju7`)

## Features
- **Dynamic Standings (Signature Feature):** League standings (`Played`, `Won`, `Drawn`, `Lost`, `GD`, `Points`) are calculated dynamically from match results on every load of `index.php` and are never stored in the database.
- **Fixtures & Search:** `fixture.php` lists scheduled and completed matches, lets visitors search by team name, and pins the logged-in member's favourite team matches to the top.
- **Role-Based Authentication:** Registration, login, logout, and password reset using `password_hash()`, `password_verify()`, and PHP sessions (`member` and `admin` roles).
- **Admin CRUD & Validated Uploads:** Admins can create, edit, and delete teams (with MIME-type and 1 MB max logo validation in `manage_teams.php`) and add, edit, or delete matches/fixtures in `update_results.php`.
- **Responsive Design:** Custom CSS (`style.css`) using Flexbox and mobile `@media` queries.

## Database Tables
- `users` (`id`, `username`, `email`, `password`, `role`, `favourite_team_id`)
- `teams` (`id`, `name`, `logo_path`)
- `matches` (`id`, `home_team_id`, `away_team_id`, `home_score`, `away_score`, `match_date`)

## Local Setup
1. Import the database schema into MySQL (`league_project`).
2. Start Apache and MySQL in XAMPP (or run `php -S localhost:8000`).
3. `config.php` automatically selects local XAMPP settings on `localhost` and host settings on deployment (keep `***` as the host password placeholder in Git).
