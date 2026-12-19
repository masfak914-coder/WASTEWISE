# WasteWise — Smart Waste Management System

WasteWise is a PHP and MySQL web application for monitoring smart waste bins, managing collection operations, and tracking IoT sensor readings. It includes a browser-based ESP32 simulator for demonstrating telemetry without physical hardware.

## Features

- Live dashboard with sensor charts and automatic updates every three seconds.
- Bin management, including location, capacity and operational status.
- Sensor history for fill level, gas concentration, temperature and humidity.
- Automatic full-bin and high-gas alerts with resolution tracking.
- Waste collection scheduling and complaint management.
- Admin and Collector accounts, login/logout and user management.
- Database setup wizard with sample data and an interactive sensor simulator.

## Technology Stack

PHP, MySQL, PDO, HTML, CSS, JavaScript, Bootstrap 5, Chart.js and Font Awesome. The telemetry endpoint is designed for ESP32-compatible clients; firmware is not included in this repository.

## Installation (XAMPP)

1. Install XAMPP with PHP and MySQL/MariaDB support (including PDO MySQL).
2. Extract the project into `htdocs/wastewise` so that `setup.php` is directly inside that folder.
3. Start Apache and MySQL in the XAMPP control panel.
4. Review database settings in `config/db.php` and `setup.php`. The default database is `wastewise_db`, host `127.0.0.1`, user `root`, with an empty password.
5. Visit `http://localhost/wastewise/setup.php` and run the setup wizard to create the schema and seed demo records.
6. Open `http://localhost/wastewise/auth/login.php` and sign in.

**Warning:** Running the setup wizard again clears existing application records. Use it only on a fresh or disposable database. Internet access is needed for CDN-hosted frontend libraries.

## Demo Accounts

| Role | Username | Password |
| --- | --- | --- |
| Admin | admin | admin123 |
| Collector | collector1 | collector123 |
| Collector | collector2 | collector123 |

These are local demonstration credentials only.

## IoT Integration

Open `http://localhost/wastewise/api/simulate.php` to simulate sensor readings. The application accepts HTTP POST telemetry at `api/post_data.php` with `bin_id`, `gas_ppm`, `temperature`, `humidity`, and either `fill_level` or `fill_cm`. The endpoint requires an authenticated session or configured API key. The dashboard retrieves telemetry through `api/get_live_data.php`.

## Project Structure

```text
wastewise/
├── api/          # Telemetry endpoints and simulator
├── assets/       # CSS and JavaScript
├── auth/         # Login and logout
├── config/       # Database connection
├── includes/     # Shared layout components
├── dashboard.php
├── bins.php
├── sensor_data.php
├── alerts.php
├── schedule.php
├── complaints.php
├── users.php
├── settings.php
├── setup.php
├── schema.sql
└── README.md
```

## Database

The schema defines six tables: `users`, `bins`, `sensor_readings`, `alerts`, `complaints`, and `collection_schedule`.

## Security and Deployment

Passwords are hashed by the setup wizard. Before deploying publicly, change demo credentials and the default API key, use a restricted database account, protect or remove the setup wizard, enable HTTPS, and review authorization and input validation. This project is intended as a demonstration; production readiness has not been verified.

## Repository

[WasteWise on GitHub](https://github.com/masfak914-coder/WASTEWISE)
