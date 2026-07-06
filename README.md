# Hotel Homely - Boutique Hotel & Suites Reservation Portal

Hotel Homely is a premium, state-of-the-art boutique hotel and resort reservation portal. It provides an elegant, luxury-themed dark mode user interface built with Bootstrap 5 and standard HTML/CSS/JS on the frontend, powered by PHP and a MySQL database on the backend.

---

## 🌟 Key Features

* **Elegant Luxury Aesthetics**: Designed with premium typography (Outfit & Playfair Display), custom ambient glassmorphism effects, cohesive gold/accent highlights, and sleek dark modes.
* **Smart Search & Booking Engine**: Search for rooms by branch city, occupancy dates, and number of guests.
* **Room Showcase**: Dynamically browse available rooms, check specifications (views, size, amenities), view photo galleries, and book directly.
* **Interactive Media**: Embedded 360-degree virtual video tour of rooms with toggle pause controls.
* **Enhanced User Authentication Portal**:
  * **Unified Login**: Sign in using either your **Email Address** or your **Mobile Number**.
  * **Sign Up Validation**: Sign up requires Full Name, Email, Password, and **Mobile Number**. The system checks for duplicate emails and mobile numbers to prevent overlapping profiles.
  * **Password Visibility Toggle**: An interactive eye icon inside password boxes allows users to show or hide their password.
* **My Bookings Dashboard**: Manage, review, and cancel active room stays.
* **User Profile Page**: View personal details and update details (Name, Email, Mobile number) or change passwords securely (requires current password validation).
* **Branch Inquiries Hub**: Log contact requests to concierge desks at specific branches (Delhi, Mumbai, Goa, Bangalore).
* **Admin Homepage Control**: Administrators can modify settings, select promotional features, edit testimonials, and control navigation links directly via the administration panel.

---

## 🛠️ Technology Stack

* **Frontend**: HTML5, Vanilla JavaScript, Bootstrap 5 CSS, Bootstrap Icons
* **Backend**: PHP (Session management, PDO database access)
* **Database**: MySQL (Table indexing, FOREIGN KEY cascading integrity, unique constraint checks)
* **Styling**: Vanilla CSS with custom property systems (dark theme and light theme toggles)

---

## 🚀 Installation & Local Setup

### Prerequisites
* **XAMPP / WampServer** (PHP 7.4+ and MySQL database)
* **Git** (for version control)

### Step 1: Clone the Repository
Clone the project into your local server root directory (e.g. `C:\xampp\htdocs\`):
```bash
cd C:\xampp\htdocs\
git clone https://github.com/Dev-jitcodes/hotel_reservation.git New
```

### Step 2: Database Setup
1. Open your MySQL Administrator (e.g., PHPMyAdmin at `http://localhost/phpmyadmin`).
2. Create a new database named `homely`.
3. Import the default SQL schema if available, or configure the database settings inside `db.php` if needed:
   * **Host**: `localhost`
   * **Database**: `homely`
   * **Username**: `root`
   * **Password**: `""` (Empty string)

### Step 3: Run Database Migrations & Seeding
Access the seed script in your browser to automatically create all required tables (hotels, branches, rooms, users, inquiries, settings) and populate them with premium sample collections:
```
http://localhost/New/db_seed.php
```
You should see:
* *Existing tables cleared successfully.*
* *Hotels seeded successfully.*
* *Branches seeded successfully.*
* *Rooms seeded successfully.*
* *Users & staff seeded successfully.*

### Step 4: Run the Application
Open your browser and navigate to:
```
http://localhost/New/index.php
```

---

## 📂 Project Structure

```
├── admin/                     # Admin Management Portal Pages
│   └── manage_homepage.php    # Dashboard to update settings & links
├── auth.php                   # User Authentication AJAX endpoint
├── availability.php           # Search results and rooms availability page
├── booking_confirmation.php   # Detailed receipt after booking a stay
├── contact.php                # Contact page & inquiries submission form
├── db.php                     # DB PDO connection initialization & schemas
├── db_seed.php                # Database table creator and sample seeder
├── index.php                  # Main public hotel landing page
├── my_bookings.php            # Active customer stays dashboard
├── profile.php                # User details viewer and profile editor
├── reservation.php            # Room reservation checkout page
├── room_details.php           # Interactive room gallery & details page
├── site_settings.js           # Multi-language and currency translations
├── style.css                  # Core CSS design system & custom classes
└── verify.php                 # Registration verification check
```

---

## 🛡️ License
Distributed under the MIT License. See `LICENSE` for more information.
