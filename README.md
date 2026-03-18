# Eventify Backend

Backend API for **Eventify**, built with Laravel.

## Tech Stack

- PHP / Laravel
- MySQL
- Composer

## Database Structure

The database follows a comprehensive MCD (Modèle Conceptuel des Données) to support user management, event ticketing, and space rentals.

Key tables and relationships:

- **`users`**: Core authentication table (`client`, `organisateur`, `admin`).
- **`organisateurs`**: 1-to-1 extension of `users` for event/space managers.
- **`categories`**: Event categorization.
- **`espaces`**: Spaces available for rent (managed by `organisateurs`).
- **`evenements`**: Events (managed by `organisateurs`, linked to `categories`).
- **`reservation_espaces`**: User reservations for spaces.
- **`reservation_tickets`**: User purchases of event tickets.
- **`tickets`**: Individual generated tickets connected to a reservation.
- **`qrcodes`**: Digital QR codes mapped to specific tickets.
- **`paiements`**: Financial transactions linked to either space or ticket reservations.
- **`notifications`**: User alerts and system messages.

## Team Setup Guide

Follow these steps exactly to keep all local environments consistent.

### Prerequisites

Make sure these are installed before setup:

- PHP (version compatible with this Laravel project)
- Composer
- MySQL

### 1) Clone the repository

```bash
git clone https://gitlab.com/moaaadl/eventify-backend
cd Eventify-Backend
```

### 2) Install dependencies

```bash
composer install
```

### 3) Configure environment

```bash
cp .env.example .env
php artisan key:generate
```

Then update `.env` with your local database credentials and app settings.

### 4) Prepare database

```bash
php artisan migrate
```

### 5) Start the backend server

```bash
php artisan serve
```

API runs at: `http://127.0.0.1:8000`

### 6) Verify setup

```bash
php artisan route:list
php artisan test
```

If these commands run successfully, setup is complete.

## Team Workflow

1. Sync with latest `main`

    ```bash
    git pull origin main
    ```

2. Create a branch:
    ```bash
    git checkout -b [YourName]-dev
    ```
3. Make changes and commit:
    ```bash
    git add .
    git commit -m "type: short description"
    ```
4. Push branch:
    ```bash
    git push origin [YourName]-dev
    ```
5. Open a **Merge Request** to `Dev`
6. Address review comments, then merge

## Troubleshooting

- If dependencies fail: run `composer clear-cache` then `composer install`.
- If key issues appear: run `php artisan key:generate`.
- If DB errors appear: re-check `.env` database values and MySQL service status.
