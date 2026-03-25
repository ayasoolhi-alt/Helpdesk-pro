# HelpDesk Pro – Support Ticket Management System (Symfony)

Welcome to **HelpDesk Pro**, a support ticket management system that I worked on as part of a team project.

The idea behind this project was not just to build a functional application, but to create something closer to a real-world product.
Instead of a simple CRUD system, we focused on building a platform that offers a smooth user experience, a clean interface, and features that reflect real support tools used in companies.

This project allowed me to better understand how to design and structure a complete web application using Symfony.

---

##  Visuals

Here are some previews of the application:

![Dashboard Preview](https://via.placeholder.com/800x450.png?text=Dashboard+Screenshot)
*Dashboard with modern UI and theme toggle.*

![Login Screen](https://via.placeholder.com/800x450.png?text=Login+Screenshot)
*Split-screen login & registration interface.*

---

##  Tech Stack

**Backend**

* PHP 8.2
* Symfony 7

**Frontend**

* Twig
* Bootstrap 5
* Custom CSS (Glassmorphism design)
* Vanilla JavaScript

**Database & Tools**

* MySQL
* MailHog (for email testing)

---

##  Key Features

*  Secure authentication system with role-based access (Admin/User)
*  Complete ticket management system (creation, tracking, status updates)
*  Modern and clean UI with Dark/Light mode
*  Multi-language support (English / French)
*  Email notification system using MailHog

---

##  Project Structure

Here is a simplified overview of how the project is organized:

```text
helpdesk/
├── src/
│   ├── Controller/   # Handles requests and application logic
│   └── Entity/       # Database models (User, Ticket, etc.)
├── templates/        # Frontend views (Twig)
└── translations/     # Language files (en/fr)
```

---

##  Demo

 Demo coming soon...

---

##  What I Learned

Through this project, I was able to go beyond basic development and work on a more complete application.

I learned how to manage user roles and permissions, structure a Symfony project in a clean and scalable way, and pay more attention to user experience and interface design.

Working on this project also helped me understand how real applications are built, from backend logic to frontend interaction.

---

##  Future Improvements

Some improvements that could be added to this project:

* AI-based ticket categorization
* Real-time updates using Mercure
* Advanced dashboard with analytics
* Mobile-friendly experience (PWA)

---

##  Installation Guide

### 1. Prerequisites

Make sure you have:

* PHP 8.2+
* Composer
* MySQL
* Symfony CLI (optional)
* MailHog

---

### 2. Clone the project

```bash
git clone <your-repository-url>
cd helpdesk
composer install
```

---

### 3. Database configuration

Update your `.env` file:

```env
DATABASE_URL="mysql://root:password@127.0.0.1:3306/helpdesk_db"
```

Then run:

```bash
php bin/console doctrine:database:create
php bin/console doctrine:migrations:migrate
```

---

### 4. Mail configuration

```env
MAILER_DSN=smtp://localhost:1025
```

MailHog interface:
http://localhost:8025

---

### 5. Run the project

```bash
symfony server:start
```

---

##  Author

**Aya Solhi**
Developed with **Inass Douiri**
Supervised by **Prof. Nadir Yousef**

      Currently open to internship opportunities

---

##  License

This project is for educational purposes.

---
