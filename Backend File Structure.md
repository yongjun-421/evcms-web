### **EV Charging System - Backend File Structure & Guide**

This document outlines the standard file structure for our Laravel backend. The architecture is designed for scalability, separating the concerns of the **Admin Web Panel** from the **Mobile App**.

#### **Complete File Tree Structure**

```plaintext
ev-charging-backend/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   └── Api/
│   │   │       ├── Admin/
│   │   │       │   ├── Auth/
│   │   │       │   │   └── LoginController.php
│   │   │       │   └── UserManagement/
│   │   │       │       └── UserController.php
│   │   │       └── V1/
│   │   │           ├── Auth/
│   │   │           │   └── LoginController.php  (For future customer login)
│   │   │           └── UserManagement/
│   │   │               └── ProfileController.php (Customers manage their own profile)
│   │   └── Requests/
│   │       ├── Admin/
│   │       │   ├── Auth/
│   │       │   │   └── LoginRequest.php
│   │       │   └── UserManagement/
│   │       │       ├── StoreUserRequest.php
│   │       │       └── UpdateUserRequest.php
│   │       └── V1/
│   │           └── Auth/
│   ├── Models/
│   │   ├── Admin.php
│   │   └── User.php
│   ├── Notifications/
│   │   ├── Admin/
│   │   │   └── Auth/
│   │   │       └── AccountLockedNotification.php
│   │   └── V1/
│   ├── Providers/
│   │   └── AppServiceProvider.php
│   └── Services/
│       ├── Admin/
│       │   ├── AdminAuthService.php
│       │   └── UserManagementService.php
│       └── V1/
│           └── MobileAuthService.php (For future customer auth logic)
├── bootstrap/
│   └── app.php
├── config/
├── database/
│   ├── migrations/
│   │   ├── 2024_..._create_admins_table.php
│   │   ├── 2024_..._add_lockout_fields_to_admins_table.php
│   │   └── 2024_..._create_users_table.php
│   └── seeders/
│       ├── AdminSeeder.php
│       ├── DatabaseSeeder.php
│       └── UserSeeder.php
├── public/
├── resources/
├── routes/
│   ├── api.php
│   ├── api_admin.php
│   ├── api_mobile.php
│   ├── console.php
│   └── web.php
├── storage/
├── tests/
├── .env
└── composer.json
```

---

### **Key File Functions & Responsibilities**

Here is a breakdown of what each type of file is responsible for. This is the **Single Responsibility Principle** in action.

#### **`routes/` - The Public Entrances**
*   **`api_admin.php`**: The "Admins Only" entrance. Defines all URL endpoints for the web admin panel (e.g., `/api/admin/users`). This is the map for all admin-related actions.
*   **`api_mobile.php`**: The "Customers Only" entrance. Will define all URL endpoints for the mobile app (e.g., `/api/mobile/profile`).
*   **`api.php`**: For any shared or public APIs that both admins and users might access.

#### **`app/Http/Controllers/` - The Traffic Cops**
*   **`UserController.php`** (in `Admin`): Receives incoming HTTP requests for user management from the admin panel (e.g., "get all users," "delete user 5"). Its only job is to direct the request to the correct Service and return a JSON response. It does **not** contain business logic.

#### **`app/Http/Requests/` - The Bouncers / Security Guards**
*   **`StoreUserRequest.php`**: The "bouncer" for the "create user" endpoint. It validates all incoming data (`name` is required, `email` is a valid email, etc.) **before** it reaches the controller. If the data is invalid, it rejects the request.
*   **`UpdateUserRequest.php`**: A separate bouncer specifically for the "update user" endpoint, which might have slightly different validation rules.

#### **`app/Services/` - The Brains of the Operation**
*   **`UserManagementService.php`**: This is where the **real work** happens. It contains all the business logic for managing users: how to create a user in the database, what happens when a user is deleted, how to correctly update user information. The controller calls methods from this class.

#### **`app/Models/` - The Database Liaisons**
*   **`User.php`**: Represents a single user in our `users` table. It's the "liaison" between our application code and the database. It defines relationships (e.g., a User has many charging sessions) and tells Laravel how to interact with the `users` table.

#### **`database/migrations/` - The Database Blueprints**
*   **`..._create_users_table.php`**: The architectural blueprint for the `users` database table. It defines every column, its data type, and its constraints (e.g., `email` must be unique).

#### **`database/seeders/` - The Test Data Generators**
*   **`UserSeeder.php`**: A script to automatically create fake users for testing and development purposes. This saves us from having to manually create test data.

#### **`app/Notifications/` - The Mailroom**
*   This directory will hold all classes responsible for sending notifications, like emails or SMS. For example, `WelcomeUserEmail.php` would live in `app/Notifications/V1/`.

#### **`bootstrap/app.php` - The Grand Central Station**
*   In Laravel 11, this is the central configuration file. We have edited it to load our custom `api_admin.php` and `api_mobile.php` route files and assign them their correct URL prefixes (`/api/admin` and `/api/mobile`).