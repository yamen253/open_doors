# Rental Apartment Platform

A comprehensive backend system built with Laravel for listing residential apartments, connecting property owners with tenants. It includes a full Admin Dashboard, messaging between owners and tenants, and an integrated digital wallet system.

## 🛠 Tech Stack

- Framework: Laravel (PHP)
- Authentication: Laravel Sanctum
- Database: MySQL
- Admin Panel: Laravel Blade (Server-side rendered)
- API: RESTful API

## ✨ Key Features

### 👤 User Roles
- Owner (Landlord): Can list, edit, and manage their apartments.
- Tenant: Can browse, search, and filter available apartments.
- Admin: Has full control over the platform via a dedicated dashboard.

### 🏢 Apartment Management
- Owners can create, update, and delete apartment listings.
- Upload multiple images for each apartment.
- Tenants can browse and search apartments by price, location, and other criteria.

### 💬 Messaging System
- Direct chat/conversation between the Owner and the Tenant.
- Enables smooth communication and negotiation within the platform.

### 💳 Digital Wallet
- Integrated wallet system for users inside the app.
- Users can pay for services using their wallet balance.
- Users can top up their wallet by submitting a recharge request.
- The Admin reviews and approves/rejects recharge requests from the dashboard.

### 🛡 Admin Dashboard (Blade)
- Built using Laravel Blade templates.
- Manage users (owners and tenants).
- Monitor and manage apartment listings.
- Review and approve wallet recharge requests.
- Full platform supervision and moderation.

## 📋 Requirements

Before running the project, make sure you have the following installed:

- PHP >= 8.1
- Composer
- MySQL (or any supported database)
- Node.js & NPM (optional, for frontend assets)
- Git

