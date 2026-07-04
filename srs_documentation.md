# Software Requirements Specification (SRS) & Project Report
## Project: Hotel Homely - Luxury Redefined Boutique Hotel & Suites

This document provides a comprehensive overview of the **Hotel Homely** reservation and management system, covering the system architecture, file index, technology stack, database schema layout, user workflows, security checks, and testing verification reports.

---

## 1. Project Overview & Workings

### Purpose & Scope
**Hotel Homely** is a modern, responsive hotel booking and property management system. The application serves two core groups of users:
1. **Customers (Guests)**: Can browse room galleries, query availability across multiple cities for specified date ranges, review reservations, checkout securely via card or UPI QR code payment options, view their reservation history, cancel bookings, and request price details to their emails via floating sidebar widgets.
2. **Staff (Admins and Receptionists)**: Manage hotel properties, branch locations, staff members, customer accounts, and real-time room availability. Staff can check guests in/out, edit booking parameters, track revenue performance, manage payment gateways, handle email inquiries, and view graphical analytics.

### System Architecture
The application is built on a **Client-Server-Database** architecture using PHP (PDO) for robust, server-side transactional processing and MySQL as the relational storage layer.
- **Frontend Presentation Layer**: Built using Bootstrap 5, Bootstrap Icons, Custom CSS, and JavaScript. The landing page features a dark premium glassmorphic UI with animated overlays.
- **Backend Service Layer**: Modular PHP files handling routing, authentication session management, room allocation queries, conflict prevention algorithms, and CRUD actions.
- **Database Layer**: Relational MySQL schema enforcing referential integrity with foreign key constraints, cascading deletions, and set-null structures on staff changes.

```mermaid
graph TD
    Client[Web Client: Browser] -->|HTTP Requests| Server[PHP Web Server]
    Server -->|PDO Queries| DB[(MySQL Database: homely)]
    
    subgraph Public Portal
        index[index.php]
        availability[availability.php]
        room_details[room_details.php]
        reservation[reservation.php]
        auth[auth.php]
        my_bookings[my_bookings.php]
        booking_conf[booking_confirmation.php]
    end
    
    subgraph Admin Portal
        admin_login[admin/login.php]
        admin_dash[admin/dashboard.php]
        manage_rooms[admin/manage_rooms.php]
        manage_bookings[admin/manage_bookings.php]
        manage_staff[admin/manage_staff.php]
        manage_inquiries[admin/manage_inquiries.php]
        branch_payment[admin/branch_payment.php]
    end

    Client --> index
    Client --> availability
    Client --> auth
    Client --> admin_login
    
    admin_login --> admin_dash
    admin_dash --> manage_rooms
    admin_dash --> manage_bookings
    admin_dash --> manage_staff
    admin_dash --> manage_inquiries
    admin_dash --> branch_payment
    
    index --> DB
    availability --> DB
    admin_dash --> DB
```

---

## 2. Technology Stack

The project utilizes a standard modern WAMP/XAMPP setup:

| Category | Technology | Purpose |
| :--- | :--- | :--- |
| **Backend Core** | PHP (Version 8.x recommended) | Server-side execution, form handling, and API endpoints. |
| **Database** | MySQL / MariaDB (via PDO) | Relational storage. Database connections use PDO prepared statements to secure against SQL injection. |
| **Frontend Styling** | Vanilla CSS + Bootstrap 5 | Layout structures, grid utilities, components (modals, dropdowns, cards), and responsive behavior. |
| **Aesthetics & Theme** | Glassmorphism, Theme toggles | Sleek styling with custom dark/light theme configurations. |
| **Typography & Icons** | Outfit Google Font & Bootstrap Icons | Visual styling and UI indicators. font-family: `'Outfit', sans-serif` |
| **Admin Control Template** | SB Admin 2 (modified) | Custom-themed dashboard layout for admin tools. |
| **Testing & Linting** | PHP CLI Integration | Programmatic validation and code testing tools. |

---

## 3. Database Schema Orientation

The database `homely` contains 7 relational tables designed with strict integrity rules. 

### Database Schema Entity-Relationship (ER) Description
- **`hotels`**: The master entity representing hotel brands.
- **`branches`**: Belongs to a hotel (`hotel_id` FK). Represents location branches with addresses, geolocations, and payment gateway details (`upi_id`, `qr_code_url`).
- **`rooms`**: Belongs to a branch (`branch_id` FK). Holds specific details about rooms, types, price rates, availability statuses, specifications, and images JSON blocks.
- **`users`**: Consolidated table storing both customers (guests) and administrative/staff credentials. Role definitions are dictated by the `role_type` ENUM.
- **`bookings`**: The central transactional entity. Connects a customer (`user_id`) to a room (`room_id`) for a specified date range with checkout options, requests, and payment details.
- **`inquiries`**: Stores pricing inquiries requested by visitors on room detail views, linked to branches and receptionists.
- **`homepage_settings`**: Stores dynamic layout values, text descriptions, and marketing variables for WCM.

### Table Definitions

#### 1. Table: `hotels`
| Column | Type | Nullable | Key | Default | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `hotel_id` | `int(12)` | NO | PRI (Auto-increment) | *NULL* | Primary key for the hotel brand. |
| `name` | `varchar(255)` | NO | | | Branding name. |
| `description` | `text` | NO | | | Brand details/marketing info. |

#### 2. Table: `branches`
| Column | Type | Nullable | Key | Default | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `branch_id` | `int(11)` | NO | PRI (Auto-increment) | *NULL* | Primary key for the branch location. |
| `hotel_id` | `int(11)` | NO | MUL | | Foreign key referencing `hotels(hotel_id) ON DELETE CASCADE`. |
| `branch_name` | `varchar(255)` | NO | | | Custom name of the branch. |
| `city` | `varchar(100)` | NO | | | City location used for filtering. |
| `address` | `text` | NO | | | Detailed street address. |
| `latitude` | `decimal(10,8)` | YES | | *NULL* | Geolocational map coordinate. |
| `longitude` | `decimal(11,8)` | YES | | *NULL* | Geolocational map coordinate. |
| `upi_id` | `varchar(100)` | YES | | *NULL* | Merchant payment UPI handle. |
| `qr_code_url` | `varchar(255)` | YES | | *NULL* | Custom QR code asset url. |

#### 3. Table: `rooms`
| Column | Type | Nullable | Key | Default | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `room_id` | `int(11)` | NO | PRI (Auto-increment) | *NULL* | Primary key for the room. |
| `branch_id` | `int(11)` | NO | MUL | | Foreign key referencing `branches(branch_id) ON DELETE CASCADE`. |
| `room_number` | `varchar(50)` | NO | | | Local identification number of the room. |
| `room_type` | `varchar(100)` | NO | | | Category (e.g., Deluxe Garden Suite, Presidential King). |
| `price_per_night` | `decimal(10,2)` | NO | | | Billing price per overnight stay (INR base). |
| `status` | `enum('Available','Maintenance','Occupied')` | YES | | 'Available' | Operational room status indicator. |
| `image_url` | `varchar(500)` | YES | | *NULL* | Main directory photo url. |
| `description` | `text` | YES | | *NULL* | Short summary text. |
| `bed_type` | `varchar(255)` | YES | | *NULL* | Room bed layout. |
| `view_type` | `varchar(255)` | YES | | *NULL* | Window scenic view type. |
| `room_size` | `varchar(255)` | YES | | *NULL* | Room size dimensions. |
| `max_guests` | `varchar(255)` | YES | | *NULL* | Guest occupancy constraint. |
| `images_json` | `text` | YES | | *NULL* | Carousel photo gallery JSON block. |
| `amenities_json` | `text` | YES | | *NULL* | Amenities tags JSON list. |

#### 4. Table: `users`
| Column | Type | Nullable | Key | Default | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `user_id` | `int(11)` | NO | PRI (Auto-increment) | *NULL* | Primary key for the user account. |
| `first_name` | `varchar(100)` | NO | | | First name. |
| `last_name` | `varchar(100)` | NO | | | Surname. |
| `email` | `varchar(150)` | NO | UNI | | Login email identifier (must be unique). |
| `role_type` | `enum(...)` | NO | | 'user' | Privilege level: `'super_admin'`,`'branch_admin'`,`'receptionist'`,`'attendant (housekeeping/etc)'`,`'other_staff'`,`'user'`. |
| `password` | `varchar(255)` | NO | | | Hashed representation of customer password (bcrypt) or plaintext (older staff seeding). |
| `phone` | `varchar(20)` | YES | | *NULL* | Customer contact phone. |
| `created_at` | `timestamp` | NO | | `current_timestamp()` | Registration timestamp. |
| `branch_id` | `int(23)` | YES | MUL | *NULL* | Assigned branch location (applicable for staff roles). |
| `staff_id` | `varchar(50)` | YES | | *NULL* | Unique staff ID string code (e.g. STF001). |
| `branch_name` | `varchar(255)` | YES | | *NULL* | Cached assigned branch name. |
| `assigned_admin_id` | `int(11)` | YES | MUL | *NULL* | Parent branch admin (assigned receptionist manager). |

#### 5. Table: `bookings`
| Column | Type | Nullable | Key | Default | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `booking_id` | `int(11)` | NO | PRI (Auto-increment) | *NULL* | Primary key for the transaction. |
| `user_id` | `int(11)` | NO | MUL | | Foreign key referencing `users(user_id)`. |
| `room_id` | `int(11)` | NO | MUL | | Foreign key referencing `rooms(room_id)`. |
| `check_in_date` | `date` | NO | | | Reservation start date. |
| `check_out_date` | `date` | NO | | | Reservation end date. |
| `total_price` | `decimal(10,2)` | NO | | | Calculated revenue of reservation. |
| `booking_status` | `enum('Confirmed','Pending','Cancelled','Checked_In','Checked_Out')` | YES | | 'Pending' | Reservation operational phase. |
| `created_at` | `timestamp` | NO | | `current_timestamp()` | Reservation transaction timestamp. |
| `guest_name` | `varchar(255)` | YES | | *NULL* | Name of primary occupant. |
| `guest_email` | `varchar(255)` | YES | | *NULL* | Email of primary occupant. |
| `guest_phone` | `varchar(50)` | YES | | *NULL* | Phone of primary occupant. |
| `special_requests` | `text` | YES | | *NULL* | Custom occupant requirements. |
| `payment_method` | `varchar(50)` | YES | | 'Card' | Payment choice: `'Card'`, `'QR Code'`. |
| `payment_status` | `varchar(50)` | YES | | 'Pending' | Payment stage: `'Pending'`, `'Paid'`. |

#### 6. Table: `inquiries`
| Column | Type | Nullable | Key | Default | Description |
| :--- | :--- | :--- | :--- | :--- | :--- |
| `inquiry_id` | `int(11)` | NO | PRI (Auto-increment) | *NULL* | Primary key for price inquiries. |
| `user_id` | `int(11)` | YES | MUL | *NULL* | Foreign key referencing `users(user_id) ON DELETE CASCADE`. |
| `branch_id` | `int(11)` | NO | MUL | | Foreign key referencing `branches(branch_id) ON DELETE CASCADE`. |
| `subject` | `varchar(255)` | YES | | *NULL* | Subject line or inquirer's email address. |
| `message` | `text` | YES | | *NULL* | Automated body message describing room price details. |
| `created_at` | `timestamp` | NO | | `current_timestamp()` | Timestamp of inquiry request. |

---

## 4. File-by-File Implementation Index

### Public Customer Application Files (Root Directory)
1. **[db.php](file:///c:/xampp/htdocs/New/db.php)**
   - Establishes a PDO-based database connection. Disables preparer emulation, configures error attributes, and defines global helper functions for visual assets and schema setups.
2. **[db_seed.php](file:///c:/xampp/htdocs/New/db_seed.php)**
   - Clears and seeds database entries to build initial configuration data (2 Hotels, 4 Regional Branches, 26 Rooms with different tags, 2 Customers, 11 Staff Members).
3. **[index.php](file:///c:/xampp/htdocs/New/index.php)**
   - The entry point for the public hotel portal. Serves as the landing page. It houses the booking engine, showcases top luxury suites, contact modals, and login/registration overlays.
4. **[auth.php](file:///c:/xampp/htdocs/New/auth.php)**
   - AJAX user authentication API endpoint. Validates login and signup requests dynamically, ensuring newly registered users default strictly to the `'user'` role.
5. **[availability.php](file:///c:/xampp/htdocs/New/availability.php)**
   - Searches and displays available rooms matching target criteria. Resolves check-in date rules, and translates descriptions or converts prices dynamically on user demand.
6. **[room_details.php](file:///c:/xampp/htdocs/New/room_details.php)**
   - Full room presentation sheet. Houses a floating panel tab for price inquiries, allowing visitors to submit an email and save details asynchronously to the `inquiries` table.
7. **[reservation.php](file:///c:/xampp/htdocs/New/reservation.php)**
   - Custom guest reservation summary and checkout funnel. Captures guest information, computes luxury tax, and handles Debit/Credit Card or dynamic UPI QR Code payment options.
8. **[booking_confirmation.php](file:///c:/xampp/htdocs/New/booking_confirmation.php)**
   - Confirms a successful reservation. Displays reservation parameters, calculates nights, and renders receipt options.
9. **[my_bookings.php](file:///c:/xampp/htdocs/New/my_bookings.php)**
   - Customer portal listing past bookings and active reservation statuses, with links to cancel pending bookings.
10. **[verify.php](file:///c:/xampp/htdocs/New/verify.php)**
    - Programmatic testing suite validation check tool.
11. **[site_settings.js](file:///c:/xampp/htdocs/New/site_settings.js)**
    - Stores global settings logic for Light/Dark themes, language transitions, and currency conversions in local storage.
12. **[style.css](file:///c:/xampp/htdocs/New/style.css)**
    - Central stylesheet defining variables, animations, glassmorphism templates, and light-theme overrides.

### Management Portal Files (`admin/` Directory)
13. **[admin/login.php](file:///c:/xampp/htdocs/New/admin/login.php)**
    - Secure administrative login interface. Validates staff credentials and establishes RBAC privilege sessions.
14. **[admin/header.php](file:///c:/xampp/htdocs/New/admin/header.php)**
    - Restricts dashboard access to authenticated staff members.
15. **[admin/sidebar.php](file:///c:/xampp/htdocs/New/admin/sidebar.php)**
    - Side navigation layout. Controls page link visibilities based on staff role permission tiers.
16. **[admin/footer.php](file:///c:/xampp/htdocs/New/admin/footer.php)**
    - Closing layout containers and javascript bundle attachments.
17. **[admin/dashboard.php](file:///c:/xampp/htdocs/New/admin/dashboard.php)**
    - Visualizes aggregated revenues, booking metrics, occupancy rates, and occupancy graphs.
18. **[admin/manage_bookings.php](file:///c:/xampp/htdocs/New/admin/manage_bookings.php)**
    - CRUD reservation tracker. Branch admins and receptionists are restricted to managing bookings for rooms in their assigned branch.
19. **[admin/manage_rooms.php](file:///c:/xampp/htdocs/New/admin/manage_rooms.php)**
    - Room CRUD panel. Receptionists are restricted to status updates.
20. **[admin/branch_payment.php](file:///c:/xampp/htdocs/New/admin/branch_payment.php)**
    - Payment gateway editor. Allows branch admins to configure local branch UPI handles and static QR URLs.
21. **[admin/manage_inquiries.php](file:///c:/xampp/htdocs/New/admin/manage_inquiries.php)**
    - Administrative mailbox dashboard. Receptionists and branch admins inspect price requests submitted by visitors to their assigned branch.

---

## 5. Workflow Control & Role-Based Access Control (RBAC)

### Customer Stay Booking Flow
1. Guest visits `index.php`, selects parameters, and clicks **Search**.
2. Calendar scripts evaluate check-in choices, forcing date selections to be today or later and check-out to be after check-in.
3. Available listings render on `availability.php`. Guests configure translation or currency settings as desired.
4. Clicking **Book Now** checks login status. Anonymous users are prompted via modal to login/register.
5. Guests are redirected to `reservation.php` to input stay details, check computed grand totals, and pick payment options (debit card or scan dynamic UPI QR code).
6. Executing checkout inserts transaction status, flags rooms, and displays confirmation receipts.

### Administrative Session & Route Guard Controls
Admin portals enforce security constraints to restrict access:

```php
// Guard checks
if (!isset($_SESSION['staff_id'])) {
    header("Location: login.php");
    exit;
}
```

#### RBAC Privileges Model
The system enforces separate scopes for administrative roles:

| Feature / Actions | Admin Role | Branch Admin Role | Receptionist Role |
| :--- | :--- | :--- | :--- |
| **System Dashboard** | Full stats and chart visualizations for all branches. | Branch-specific stats and chart visualizations. | Branch-specific stats. |
| **Booking Management** | Edit, delete, and view reservations across all branches. | Manage reservations only for rooms in their assigned branch. | Manage reservations only for rooms in their assigned branch. |
| **Room Management** | Full CRUD capabilities. Can add rooms, upload files, configure price points. | Full CRUD capabilities within branch. | Can only view rooms and toggle room statuses (Available, Maintenance, Occupied). |
| **Branches / Hotels Configuration** | Full CRUD capabilities. | View branch parameters. | Access denied. |
| **Payment Gateway Configuration** | Manage merchant accounts for all branches. | Configure gateway UPI credentials for assigned branch. | Access denied. |
| **Customer Inquiries Inbox** | Read and delete inquiries across all branches. | View price inquiries made to their branch. | View price inquiries made to their branch. |

---

## 6. Real-Time Overlap Prevention Algorithm (System Functioning)

The core business logic centers on preventing double-bookings. When searching for or booking rooms, the system uses a mathematical overlap check:

> A room is unavailable if a booking exists where:
> `(check_out_date > :checkin) AND (check_in_date < :checkout)`

### SQL Implementation (`availability.php`)
```sql
SELECT r.*, b.branch_name, b.city, h.name AS hotel_name 
FROM rooms r
JOIN branches b ON r.branch_id = b.branch_id
JOIN hotels h ON b.hotel_id = h.hotel_id
WHERE b.city = :city
  AND r.status = 'Available'
  AND r.room_id NOT IN (
      SELECT bk.room_id 
      FROM bookings bk 
      WHERE bk.booking_status IN ('Confirmed', 'Checked_In')
        AND NOT (bk.check_out_date <= :checkin OR bk.check_in_date >= :checkout)
  )
ORDER BY r.price_per_night ASC;
```

---

## 7. Bug & Programmatic Test Report

The codebase contains a programmatic test suite `verify.php` that verifies code safety and core functionality. 

### Test Suite Execution Output
```text
=== Homely System Programmatic Verification ===

1. Testing Database Connection... SUCCESS (Connected to database homely)
2. Checking Database Records...
   - Hotels count: 2
   - Branches count: 4
   - Rooms count: 26
   - Users count: 6
   - Staff count: 11
   Database populated: SUCCESS
3. Testing User Login Verification Logic... SUCCESS (Valid login for ha@gmail.com)
4. Testing Availability Query (New Delhi, 2026-07-15 to 2026-07-18)... SUCCESS (Found 10 available rooms in New Delhi)
5. Testing Staff Dashboard Analytics Queries...
   - Query Branch Revenues: SUCCESS (Found 2 active revenue metrics)
   - Query Monthly Revenue Trends: SUCCESS (Found 1 months)
   - Query Branch Occupancy: SUCCESS (Found 4 branch rates)
6. Lint checking syntax for all principal source files...
   - db.php: LINT OK
   - auth.php: LINT OK
   - index.php: LINT OK
   - availability.php: LINT OK
   - booking_confirmation.php: LINT OK
   - my_bookings.php: LINT OK
   - admin/login.php: LINT OK
   - admin/header.php: LINT OK
   - admin/sidebar.php: LINT OK
   - admin/footer.php: LINT OK
   - admin/dashboard.php: LINT OK
   - admin/manage_hotels.php: LINT OK
   - admin/manage_branches.php: LINT OK
   - admin/manage_rooms.php: LINT OK
   - admin/manage_staff.php: LINT OK
   - admin/manage_users.php: LINT OK
   - admin/manage_bookings.php: LINT OK
   File syntax lint checks: SUCCESS

*** Homely Super Admin Portal and Analytics is 100% Operational & Verified! ***
```

---

## 8. Future Scope & Roadmap

To expand the capabilities of the **Hotel Homely** reservation and property management system, the following roadmap features are planned for future development:

### 1. Attendant & Service Ticketing Module
- **Feature**: Create a dedicated UI panel for attendant staff (`role_type = 'attendant'`).
- **Outcome**: Allows housekeeping staff to inspect dirty rooms, update status tags, and report structural maintenance issues directly from mobile devices.

### 2. Automated Notifications & Email Subsystem
- **Feature**: Deploy an email and SMS alert module (e.g., via PHPMailer or Twilio integrations).
- **Outcome**: Dispatches PDF receipts, check-in reminders, and promotional flash deal discounts automatically to customers and branch receptionists.

### 3. Dynamic Pricing System
- **Feature**: Build a rules-based pricing engine that computes room rates dynamically.
- **Outcome**: Automated rates changes adjusted for peak seasons, regional holidays, weekend surges, and real-time room occupancies.

### 4. Chatbot Feature
- **Feature**: Create a chatbot that can answer customer queries and provide information about the hotel.
- **Outcome**: Automated customer support that can answer common queries and provide information about the hotel.

### 5. Interactive Map Integrations
- **Feature**: Render interactive geolocational maps on the homepage and contact pages using LeafletJS or Google Maps API.
- **Outcome**: Uses the database `latitude` and `longitude` fields to dynamically display branch location pins and direct guests to their destination.

### 6. Reach out to business 
- **Feature**: Reach out to business owners and present the software to them (First Local and then across India).
- **Outcome**: Collect feedbacks on how they want such product to make their business more efficient, allowing us to implement targeted improvements that help digitalize and streamline their operations.
Bringing solutions with modern ongoing issues.

### 7. Immediate & Critical Roadmap Scope
- **Dynamic Alert Center**: Transition the static notification system inside the admin and staff portals to a dynamic messaging layer. This includes role-based alerts conveying directives between tiers:
  - Super Admin to Branch Admin messages.
  - Branch Admin to Receptionist directives.
  - Receptionist to Attendant tasks.
  - Branch Admin to Attendant work requests.
- **Admin Profile & Settings**: Build and design the currently un-implemented Profile views and Global Settings panel screens within the staff admin control portal.
- **Full Attendant / Housekeeping Portals**: Formulate and design custom attendant and support staff dashboards optimized for task-tracking and status updates.
- **WCM & Homepage Management Enhancements**: Introduce more comprehensive controls within the Super Admin console to edit WCM content, slider images, and homepage configurations.
- **Dynamic Checkout Configurations**:
  - Implement full payment gateway APIs on the checkout page (`reservation.php`).
  - Add control dials inside the Super Admin panel to enable/disable flash sale promotions dynamically.
- **Navigation Menu Link Alignment**: Complete linking the off-canvas drawer navigation links (class `drawer-nav`) in `index.php` to target page anchors and sections.
- **Responsive Compatibility Tuning**: Perform deep CSS/JS media query optimizations to ensure 100% responsive fluid layouts across mobile viewports, tablet sizes, and wide laptop screens.

