# PROJECT REPORT
## Revenue Generation Model (Beyond Classroom Initiative)
### Course: CSE56D — Web Development Using PHP

---

**Project Title:** RailEase — Smart Indian Railway Reservation & Management System  
**Live Website URL:** https://ankit.infinityfree.io/  
**Developed By:** Ankit Maurya & Raaj  
**Technology Stack:** PHP 8+, MySQL (PDO Prepared Statements), HTML5, CSS3, Bootstrap 5, JavaScript, Sessions & Cookies  
**Revenue Target Achieved:** ₹5,000 (Level 5 — Client Ticket Booking Web Application)

---

## 1. Requirement Collection Report

### 1.1 Problem Identified
Traditional ticket booking portals and manual booking counters often suffer from:
- Complex, cluttered interfaces with slow multi-page navigation.
- Lack of unified **via-route visibility** (passengers struggle to see intermediate stations and live train progress).
- Manual record-keeping for schedules, fares, seat inventory, and customer complaints.
- Absence of instant digital UPI QR checkout paired with reference tracking and downloadable Electronic Reservation Slips (ERS).

### 1.2 Solution Developed
We designed and deployed **RailEase**, a complete, production-ready **PHP 8 + MySQL** Ticket Reservation & Operations Management System featuring:
- **Dual Independent Portals:** A Passenger Portal for searching, booking, tracking PNRs, and raising RailMadad grievances; and a Railway Employee / Admin Master Console for full CRUD management.
- **Pan-India Network:** 36 major railway stations, 52 trains across 5 categories (`Rajdhani`, `Vande Bharat`, `Tejas`, `Superfast`, `Express`), and 146 intermediate route stops (`train_routes`).
- **Live Running Status & PNR Tracker:** Real-time IST-synced train position tracking across intermediate stops and 10-digit PNR enquiry.
- **Integrated UPI QR Payment & Coupons:** Instant checkout via Slice Merchant UPI QR (`9511488071@slc`) with 12-digit UTR tracking and coupon discounts (`RAIL10`, `FESTIVE20`, `ANKITVIP`).
- **Automated Seat Allocation & PDF E-Tickets:** Automatic coach/berth assignment, real-time seat inventory deduction/restoration, email confirmation logging, and 1-click PDF ticket download.

### 1.3 Client / Organization Details (For Evaluation)
| Field | Details |
| :--- | :--- |
| **Client Name / Organization** | *(Fill Client / Business Name Here)* |
| **Purpose of Website** | Online Ticket Booking, Route Tracking, Digital UPI Payment & Admin CMS |
| **Information Displayed** | 36 Stations, 52 Express Trains, Intermediate Routes, Fares, Live Status, PNR & Support |
| **Deployed Live URL** | `https://ankit.infinityfree.io/` |
| **Revenue Generated** | ₹5,000 |
| **Geo-Tagged Photograph** | *(Attach / Paste Geo-tagged photo with Client here before final print)* |

---

## 2. Database Design & Architecture (MySQL)

Database Name (Local): `railease` | Database Name (Cloud): `if0_43586920_anki`  
Total Tables: **12 Relational InnoDB Tables**

| # | Table Name | Purpose & Key Relationships |
| :---: | :--- | :--- |
| 1 | `users` | Stores registered passenger accounts (`id`, `fullname`, `email`, `phone`, bcrypt `password`). |
| 2 | `employees` | Stores admin/controller accounts (`emp_code`, `fullname`, `email`, `role`, bcrypt `password`). |
| 3 | `stations` | Stores 36 pan-India railway stations (`station_code`, `station_name`, `city`, `state`). |
| 4 | `trains` | Stores 52 trains with `category`, uploaded `image_path`, source/dest FKs, timings, class seats & fares, and `status`. |
| 5 | `train_routes` | Stores 146 intermediate stops (`train_id` FK, `station_id` FK, `stop_order`, arrival/departure, `distance_km`, `platform_number`). |
| 6 | `bookings` | Stores reservations (`pnr_number`, `user_id` FK, `train_id` FK, `travel_class`, `final_fare`, `booking_status`). |
| 7 | `passengers` | Stores per-passenger manifest (`booking_id` FK, `fullname`, `age`, `gender`, `coach_number`, `allocated_berth`). |
| 8 | `payments` | Stores UPI transactions (`booking_id` FK, `transaction_id`/UTR, `upi_id`, `payment_method`, `amount`, `payment_status`). |
| 9 | `cancellations` | Logs cancelled tickets, clerkage fees (₹120), and calculated UPI refunds. |
| 10 | `coupons` | Stores promotional discount codes (`code`, `discount_percent`, `max_discount`, `valid_until`, `status`). |
| 11 | `support_tickets` | Stores RailMadad 24x7 passenger grievances (`ticket_ref`, `category`, `pnr_number`, `status`, `admin_reply`). |
| 12 | `audit_logs` | Records security & operational actions (`actor_type`, `actor_id`, `action`, `ip_address`, `created_at`). |

---

## 3. Project Folder Structure

```text
RailEase/
├── .htaccess                    # Directory protection & default entry
├── index.php                    # Auto-redirect to public/index.php
├── README.md                    # Setup & credentials guide
├── config/
│   └── database.php             # PDO connection + Auto-detect Localhost/Cloud & BASE_URL
├── database/
│   ├── railease.sql             # Local MySQL schema + seed data
│   ├── railease_cloud.sql       # Cloud-ready MySQL dump (113 queries, 12 tables)
│   ├── india_network_seed.sql   # 36 stations & 146 route stops migration
│   └── seed_passwords.php       # Bcrypt password seeder for Ankit & Raaj
├── includes/
│   ├── helpers.php              # Sessions, Signed Cookies, CSRF, Captcha, Image Upload, PNR, Audit
│   ├── header.php               # Responsive Navigation Bar & Role Portal Links
│   └── footer.php               # Footer with Ankit & Raaj credits
├── logs/
│   └── sent_emails.log          # Confirmation email dispatch log
└── public/
    ├── assets/
    │   ├── css/style.css        # Custom Navy & Orange Railway Theme
    │   └── images/ankit_upi_qr.png # Official Slice Merchant UPI QR (9511488071@slc)
    ├── uploads/trains/          # Admin uploaded train images
    ├── admin/
    │   ├── index.php            # Full CRUD Admin Dashboard
    │   ├── login.php            # Dedicated Employee Login
    │   └── logout.php           # Admin Session & Cookie Cleanup
    ├── index.php                # Pan-India Search, Category Filter & Route Via View
    ├── login.php                # Unified Passenger & Admin Login (with Captcha & Cookies)
    ├── register.php             # Passenger Registration
    ├── book.php                 # Multi-Passenger Details, Berth Pref, Coupons & Captcha
    ├── checkout.php             # Slice UPI QR Payment & 12-Digit UTR Capture
    ├── ticket.php               # Printable ERS Slip & 1-Click PDF Download
    ├── pnr.php                  # 10-Digit PNR Enquiry + Recent PNR Cookie Chips
    ├── live-status.php          # Live IST Route & Station Position Tracker
    ├── support.php              # RailMadad 24x7 Grievance Portal
    ├── my-bookings.php          # Booking History, 1-Click Cancel & Seat Restoration
    └── logout.php               # Passenger Session & Cookie Cleanup
```

---

## 4. Implementation Highlights (CSE56D Rubric Mapping)

1. **Login System with PHP, Sessions & Cookies (Step 4):**
   - `session_set_cookie_params()` with `httponly` and `samesite=Lax`, `session_regenerate_id(true)` on login, and a 30-minute inactivity timeout (`SESSION_TIMEOUT_SECONDS = 1800`).
   - **HMAC-SHA256 Signed Remember-Me Cookies** (`railease_user_remember`, `railease_admin_remember`) valid for 7 days to safely restore expired sessions.
   - **UX Convenience Cookies:** `railease_last_search` remembers the passenger's last searched route/class; `railease_recent_pnrs` stores the last 3 looked-up PNRs.
2. **Admin Dashboard with Full CRUD & Image Upload (Steps 5 & 9):**
   - **Create:** Add new trains (number, name, category, origin/destination, timings, class seats, fares, and train photo upload).
   - **Read & Filter:** Search fleet by train number/name/station and filter by category; view live passenger bookings with UPI UTR, revenue total, RailMadad complaints, and security audit logs.
   - **Update:** Edit existing train details, change status (`active`/`delayed`/`cancelled`), replace uploaded images, toggle coupon statuses, and resolve RailMadad tickets with official replies.
   - **Delete:** Safely remove trains (along with uploaded image cleanup) and delete coupons.
3. **Search, Category Filtering & Security (Steps 7, 8 & 10):**
   - Searches both **direct routes** and **intermediate stops** via `train_routes`, plus **On-Demand Special Express** creation so bookings work between any two of the 36 stations.
   - All SQL queries use **PDO Prepared Statements**; all sensitive POST forms enforce **CSRF token verification** and **Math Captcha** bot protection.

---

## 5. Testing & Live Deployment Verification

- **PHP Syntax Validation:** All 20 `.php` files verified with `php -l` (0 syntax errors).
- **Cloud Deployment (`https://ankit.infinityfree.io/`):**
  - Database `if0_43586920_anki` imported cleanly (**113 SQL queries executed**, **12 tables**).
  - Homepage, `Mumbai → New Delhi` search (`#12951`, `#12953`), `live-status.php?train_number=12301`, `pnr.php?pnr=4526812162`, `login.php`, `book.php`, and `checkout.php` (displaying Slice QR `9511488071@slc`) all verified **HTTP 200 OK** on the live internet domain.

---

## 6. Revenue Proof & Learning Outcomes

### 6.1 Revenue Verification Checklist
- **Revenue Category:** Level 5 (₹5,000 and Above → 100 Internal → **30/30 Course Marks**)
- **Payment Proof:** *(Attach UPI / Bank Transaction Screenshot / Invoice Receipt)*
- **Client Feedback / Acknowledgment:** *(Attach signed feedback or screenshot)*

### 6.2 Learning Outcomes
- Built and deployed an end-to-end industry-grade **PHP 8 + MySQL** web application on live cloud hosting (`InfinityFree`).
- Mastered secure database interactions using **PDO Prepared Statements**, relational foreign keys, and atomic SQL transactions (`beginTransaction()` / `FOR UPDATE` row locking for seat inventory).
- Implemented stateful authentication and personalization using **PHP Sessions** and **HMAC-signed Cookies**, **CSRF protection**, and secure file uploads.
- Gained real-world experience in requirement gathering, client delivery, cloud troubleshooting, and revenue generation.
