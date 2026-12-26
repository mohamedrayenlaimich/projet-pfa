# Projet PFA — Momentum

Earlier iteration of **Momentum**, an elite performance / fitness platform. End-of-year academic project (PFA), built with PHP and MySQL. The application code lives in [`test/`](test/).

## Features

- Public landing page for the Momentum platform
- Authentication pages and role dashboards (admin, auth, dashboard)
- API endpoints for follow-up tracking (suivi) and profile updates
- Database layer and shared includes

## Tech stack

- PHP, MySQL
- HTML, CSS, JavaScript

## Project structure

```text
test/
  index.php    landing page / entry point
  pages/       admin, auth, dashboard
  api/         add_suivi.php, update_profile.php
  database/    database layer
  includes/    shared code
  assets/      front-end assets
```

## Run locally

1. Install a local PHP + MySQL stack (for example XAMPP or WAMP).
2. Create the MySQL database and configure the connection in `test/database/`.
3. Serve the `test/` folder with Apache/PHP and open `index.php`.

## Status

Academic project, kept as the earlier iteration. The later version is [pfa](https://github.com/mohamedrayenlaimich/pfa).
