# Train System

A web-based train ticket reservation and schedule management system built with PHP and MySQL.

## About the Project

Train System is a personal web development project designed to simplify train travel planning and ticket management. Users can browse available train routes, check schedules, reserve tickets, and manage their bookings.

The application also provides dedicated interfaces for administrators, managers, and VIP users.

## Features

### User Features
- User registration and login.
- User profile management.
- Browse available train routes and schedules.
- View departure and arrival times.
- Check ticket prices and seat availability.
- Book train tickets.
- Cancel existing reservations.
- Manage personal tickets and bookings.

### VIP User Features
- Dedicated VIP user interface.
- VIP ticket booking and payment functionality.

### Manager Features
- Manage train routes and schedules.
- Add and modify train services.
- Update ticket prices and seat availability.
- Manage journey information.
- Notify users about schedule and service changes.

### Administrator Features
- Administrative dashboard.
- User and account management.
- Role management.
- System and train service management.

## Technologies Used

- **PHP** – Backend development and application logic.
- **MySQL** – Relational database management.
- **HTML** – Web page structure.
- **CSS** – User interface styling.
- **JavaScript** – Client-side functionality.
- **phpMyAdmin** – Database administration.

## Project Structure

| File | Description |
|---|---|
| `index.php` | Main application page |
| `login.php` | User login page |
| `register.php` | User registration page |
| `proclogin.php` | Login processing |
| `procregister.php` | Registration processing |
| `logout.php` | User logout |
| `db.php` | Database connection |
| `auth.php` | Authentication and access control |
| `admin.php` | Administrator dashboard |
| `manager.php` | Manager dashboard |
| `registeredUser.php` | Registered user interface |
| `vipuser.php` | VIP user interface |
| `editProfile.php` | Profile editing |
| `apmoketi.php` | Ticket payment processing |
| `apmoketi_vip.php` | VIP ticket payment processing |
| `atsaukti.php` | Ticket cancellation |
| `issaugoti.php` | Saving application data |
| `redirect.php` | User redirection |
| `IT_sys.sql` | MySQL database structure and sample data |

## Installation and Setup

### Requirements

To run this project locally, you will need:

- PHP 8.3 or later.
- MySQL 8.0 or later.
- Apache web server.
- XAMPP, WAMP, or another compatible local development environment.

### 1. Clone the Repository

```bash
git clone https://github.com/dovydasvaitkevicius05-ux/trainSystem.git
```

Move the project folder into your local web server directory (for example, `htdocs` in XAMPP).

### 2. Create the Database

1. Start Apache and MySQL.
2. Open phpMyAdmin.
3. Create a database named `IT_sys`.
4. Select the newly created database.
5. Import the `IT_sys.sql` file from the project directory.

### 3. Configure the Database Connection

Open `db.php` and configure the database connection according to your local MySQL environment.

Make sure the following settings match your configuration:

- Database host.
- Database username.
- Database password.
- Database name (`IT_sys`).

### 4. Run the Application

Open your browser and navigate to:

```text
http://localhost/trainSystem/
```

The application should now be accessible locally.

## Database

The project uses MySQL to store application data, including:

- User accounts and roles.
- Train routes.
- Train schedules and journeys.
- Ticket reservations.
- Payment and booking information.
- User notifications.

The database structure and sample records are provided in `IT_sys.sql`.

## User Roles

The system supports four main user roles:

- **User** – Standard registered user who can browse schedules and manage tickets.
- **VIP User** – User with access to dedicated VIP functionality.
- **Manager** – Responsible for managing train routes, schedules, and service information.
- **Administrator** – Has administrative access to the application.

## Project Status

This project is developed for personal and educational purposes. It demonstrates the implementation of a PHP-based web application with database integration, authentication, user roles, and ticket reservation functionality.

## Author

**Dovydas Vaitkevičius**

GitHub: [@dovydasvaitkevicius05-ux](https://github.com/dovydasvaitkevicius05-ux)

---

*Train System – Train ticket reservation and schedule management.*
