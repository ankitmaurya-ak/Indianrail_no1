# RailEase – Smart Indian Railway Reservation & Management System 🚆
**Developed by: Ankit & Raaj** (CSE56D – Web Development Using PHP & MySQL)

**RailEase** is a comprehensive, production-style Indian Railway Reservation & Employee Management Web Portal built with **PHP 8+** and **MySQL**. It features a modern IRCTC-inspired UI, dual portals (Passenger & Railway Employee), real dynamic UPI QR Code payment integration, 10-digit authentic PNR lookup, instant auto-confirmation, and full administrative train fleet controls.

---

## 🌟 Key Features

### 1. Dual Independent Portals
- **Passenger Portal**:
  - Registration & Secure Login with math captcha verification.
  - Express train search between Indian cities (NDLS, CNB, BSB, HWH, MMCT, etc.).
  - Class-wise fare calculation (Sleeper, 3A, 2A, 1A).
  - Discount coupons (`RAIL10`, `FESTIVE20`, `ANKITVIP`).
  - Auto-booking / confirmed berth preference filter.
  - Dynamic UPI QR Code & VPA payment confirmation.
  - Official Electronic Reservation Slip (ERS) Printable E-Ticket.
  - Live 10-digit PNR Status Tracker with coach/berth breakdown.
  - Passenger Booking History & 1-click ticket cancellation with instant refund calculation.
- **Railway Employee / Admin Portal**:
  - Master Railway Operational Dashboard.
  - Fleet management (Add new express trains, set coach fares, edit/delete schedules).
  - Real-time passenger reservation audit logs.
  - Live revenue counter tracking all UPI collections.

---

## 🚀 Setup & Installation (XAMPP / WAMP / LAMP)

### Step 1: Copy Project
Copy or extract the `RailEase` folder into your XAMPP `htdocs` directory:
```
C:\xampp\htdocs\RailEase\
```

### Step 2: Database Setup
1. Start **Apache** and **MySQL** in your XAMPP Control Panel.
2. Open your web browser and go to:
   ```
   http://localhost/phpmyadmin/
   ```
3. Click on the **Import** tab.
4. Choose the file located at:
   ```
   RailEase/database/railease.sql
   ```
5. Click **Import** at the bottom. This will automatically create the `railease` database and seed initial stations, trains, coupons, and accounts.

### Step 3: Run the Website
Open your browser and visit:
```
http://localhost/RailEase/public/
```

---

## 🔑 Demo Login Credentials

### 1. Passenger Account
- **URL**: `http://localhost/RailEase/public/login.php`
- **Email**: `user@railease.test`
- **Password**: `User@123`

### 2. Railway Employee / Admin Master Console
- **URL**: `http://localhost/RailEase/public/admin/login.php`
- **Email**: `admin@railease.test`
- **Password**: `Admin@123`

*(You can also run `php database/seed_passwords.php` from terminal if you wish to re-seed demo passwords at any time).*

---

## 🎟️ Active Demo Discount Coupons
- `RAIL10` - 10% Off on base fare (up to ₹200)
- `FESTIVE20` - 20% Off on base fare (up to ₹500)
- `ANKITVIP` - 25% Off on base fare (up to ₹1000)
