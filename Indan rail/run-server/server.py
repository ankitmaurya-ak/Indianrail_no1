"""
RailEase Instant Runner & Local Server with Email Confirmation
Features:
- Passenger details (Name, Age, Gender, Mobile Number, Email ID)
- Instant Booking Confirmation Email simulation & logging
- Dynamic UPI QR Code
- 10-Digit PNR & Berth allocation
- RailMadad & Railway Admin console
"""
import http.server
import socketserver
import json
import sqlite3
import urllib.parse
import os
import random
import string
import datetime

PORT = 8080
DB_FILE = os.path.join(os.path.dirname(__file__), "railease.db")
EMAIL_LOG_FILE = os.path.join(os.path.dirname(__file__), "sent_emails.log")

def log_email_notification(to_email, to_name, to_phone, pnr, train_num, train_name, travel_class, jdate, fare, passengers):
    """
    Simulates sending an official IRCTC / RailEase Electronic Reservation Slip (ERS) Email.
    Saves the full HTML and text email to a log file and memory for instant viewing.
    """
    timestamp = datetime.datetime.now().strftime("%d-%m-%Y %I:%M:%S %p")
    pax_details = "\n".join([f"  • {p['name']} ({p['age']}y/{p['gender']}) | Coach: {p['coach']} | Berth: {p['berth']}" for p in passengers])
    
    email_content = f"""
========================================================================================
[RAILEASE OFFICIAL RESERVATION CONFIRMATION MAIL]
Timestamp: {timestamp}
To: {to_name} <{to_email}>
Mobile: +91 {to_phone}
Subject: IRCTC RailEase E-Ticket Confirmation - PNR: {pnr} ({train_num} {train_name})
========================================================================================

Dear {to_name},

Thank you for booking with RailEase - Indian Railways Passenger Reservation System.
Your ticket has been CONFIRMED successfully. Please find your journey details below:

PNR NUMBER:       {pnr}
TRAIN:            #{train_num} - {train_name}
JOURNEY DATE:     {jdate}
CLASS:            {travel_class}
BOOKING STATUS:   CONFIRMED (CNF)
TOTAL FARE PAID:  Rs. {fare:.2f} (via UPI Payment Gateway)

PASSENGER & BERTH ALLOCATION:
{pax_details}

IMPORTANT INSTRUCTIONS:
1. One of the passengers must carry original Government Photo ID Proof during journey.
2. For cancellation and instant refund, visit the RailEase portal under 'My Bookings'.
3. In case of grievance or medical assistance, dial 139 or use RailMadad support.

Warm Regards,
Indian Railway Catering and Tourism Corporation (RailEase Reservation Cell)
========================================================================================
"""
    with open(EMAIL_LOG_FILE, "a", encoding="utf-8") as f:
        f.write(email_content + "\n")

    print(f"📧 [EMAIL SENT SUCCESSFULLY] to {to_email} for PNR {pnr}")
    return email_content

def init_db():
    conn = sqlite3.connect(DB_FILE)
    c = conn.cursor()
    c.executescript('''
    CREATE TABLE IF NOT EXISTS stations (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        station_code TEXT UNIQUE,
        station_name TEXT,
        city TEXT
    );

    CREATE TABLE IF NOT EXISTS trains (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        train_number TEXT UNIQUE,
        train_name TEXT,
        source_id INTEGER,
        dest_id INTEGER,
        dep_time TEXT,
        arr_time TEXT,
        fare_sl REAL,
        fare_3a REAL,
        fare_2a REAL,
        fare_1a REAL,
        status TEXT DEFAULT 'active'
    );

    CREATE TABLE IF NOT EXISTS bookings (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        pnr_number TEXT UNIQUE,
        user_name TEXT,
        user_email TEXT,
        user_phone TEXT,
        train_number TEXT,
        train_name TEXT,
        journey_date TEXT,
        travel_class TEXT,
        passengers_count INTEGER,
        final_fare REAL,
        status TEXT DEFAULT 'CONFIRMED',
        passengers_json TEXT,
        email_sent_log TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );

    CREATE TABLE IF NOT EXISTS support_tickets (
        id INTEGER PRIMARY KEY AUTOINCREMENT,
        ticket_ref TEXT UNIQUE,
        pnr_number TEXT,
        category TEXT,
        passenger_name TEXT,
        passenger_phone TEXT,
        subject TEXT,
        description TEXT,
        status TEXT DEFAULT 'OPEN',
        admin_reply TEXT,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    );
    ''')

    # Seed Stations if empty
    c.execute("SELECT COUNT(*) FROM stations")
    if c.fetchone()[0] == 0:
        c.executemany("INSERT INTO stations (station_code, station_name, city) VALUES (?, ?, ?)", [
            ('NDLS', 'New Delhi Railway Station', 'New Delhi'),
            ('CNB', 'Kanpur Central', 'Kanpur'),
            ('PRYJ', 'Prayagraj Junction', 'Prayagraj'),
            ('BSB', 'Varanasi Junction', 'Varanasi'),
            ('HWH', 'Howrah Junction', 'Kolkata'),
            ('MMCT', 'Mumbai Central', 'Mumbai'),
            ('GKP', 'Gorakhpur Junction', 'Gorakhpur'),
            ('SBC', 'KSR Bengaluru City', 'Bengaluru')
        ])

    # Seed Trains if empty
    c.execute("SELECT COUNT(*) FROM trains")
    if c.fetchone()[0] == 0:
        c.executemany("""INSERT INTO trains 
            (train_number, train_name, source_id, dest_id, dep_time, arr_time, fare_sl, fare_3a, fare_2a, fare_1a) 
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""", [
            ('12301', 'Howrah Rajdhani Express', 1, 5, '16:55', '09:55', 0, 1950, 2750, 4200),
            ('12556', 'Gorakhdham Superfast Express', 1, 7, '21:25', '09:45', 425, 1120, 1610, 2680),
            ('12952', 'Mumbai Central Tejas Rajdhani', 1, 6, '16:55', '08:35', 0, 2150, 3100, 4850),
            ('22436', 'Vande Bharat Express', 1, 4, '06:00', '14:00', 0, 1450, 2100, 3350),
            ('12626', 'Kerala Superfast Express', 1, 8, '20:10', '04:30', 595, 1590, 2290, 3850)
        ])

    conn.commit()
    conn.close()

class RailHandler(http.server.SimpleHTTPRequestHandler):
    def end_headers(self):
        self.send_header('Access-Control-Allow-Origin', '*')
        super().end_headers()

    def do_GET(self):
        url_parts = urllib.parse.urlparse(self.path)
        path = url_parts.path
        query = urllib.parse.parse_qs(url_parts.query)

        if path == "/api/init":
            conn = sqlite3.connect(DB_FILE)
            conn.row_factory = sqlite3.Row
            c = conn.cursor()
            
            c.execute("SELECT * FROM stations ORDER BY city ASC")
            stations = [dict(r) for r in c.fetchall()]

            c.execute("""SELECT t.*, s1.station_name as from_name, s1.station_code as from_code,
                                s2.station_name as to_name, s2.station_code as to_code
                         FROM trains t
                         JOIN stations s1 ON t.source_id = s1.id
                         JOIN stations s2 ON t.dest_id = s2.id""")
            trains = [dict(r) for r in c.fetchall()]

            c.execute("SELECT * FROM bookings ORDER BY id DESC")
            bookings = [dict(r) for r in c.fetchall()]

            c.execute("SELECT * FROM support_tickets ORDER BY id DESC")
            tickets = [dict(r) for r in c.fetchall()]

            conn.close()
            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.end_headers()
            self.wfile.write(json.dumps({
                "stations": stations,
                "trains": trains,
                "bookings": bookings,
                "tickets": tickets
            }).encode('utf-8'))
            return

        elif path == "/api/pnr":
            pnr = query.get('pnr', [''])[0].strip()
            conn = sqlite3.connect(DB_FILE)
            conn.row_factory = sqlite3.Row
            c = conn.cursor()
            c.execute("SELECT * FROM bookings WHERE pnr_number = ? LIMIT 1", (pnr,))
            row = c.fetchone()
            conn.close()

            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.end_headers()
            if row:
                d = dict(row)
                d['passengers'] = json.loads(d['passengers_json'])
                self.wfile.write(json.dumps({"success": True, "booking": d}).encode('utf-8'))
            else:
                self.wfile.write(json.dumps({"success": False, "message": "PNR not found"}).encode('utf-8'))
            return

        elif path == "/" or path == "":
            self.path = "/public/index.html"

        return super().do_GET()

    def do_POST(self):
        length = int(self.headers.get('Content-Length', 0))
        data = json.loads(self.rfile.read(length).decode('utf-8'))
        path = urllib.parse.urlparse(self.path).path

        conn = sqlite3.connect(DB_FILE)
        conn.row_factory = sqlite3.Row
        c = conn.cursor()

        if path == "/api/book":
            pnr = "245" + "".join([str(random.randint(0, 9)) for _ in range(7)])
            passengers = []
            coaches = {'SL': 'S2', '3A': 'B1', '2A': 'A1', '1A': 'H1'}
            berths = ['Lower', 'Middle', 'Upper', 'Side Lower', 'Side Upper']
            
            p_class = data.get('travel_class', '3A')
            coach = coaches.get(p_class, 'B1')

            for p in data.get('passengers', []):
                passengers.append({
                    "name": p.get('name'),
                    "age": p.get('age'),
                    "gender": p.get('gender'),
                    "coach": coach,
                    "berth": f"{random.randint(1, 64)} ({random.choice(berths)})"
                })

            user_name = data.get('user_name', 'Passenger')
            user_email = data.get('user_email', 'passenger@example.com')
            user_phone = data.get('user_phone', '9876543210')
            final_fare = float(data.get('final_fare', 0))
            train_num = data.get('train_number')
            train_name = data.get('train_name')
            journey_date = data.get('journey_date')

            # Send Email Confirmation
            email_text = log_email_notification(
                user_email, user_name, user_phone, pnr,
                train_num, train_name, p_class, journey_date,
                final_fare, passengers
            )

            c.execute("""INSERT INTO bookings 
                (pnr_number, user_name, user_email, user_phone, train_number, train_name, journey_date, travel_class, passengers_count, final_fare, status, passengers_json, email_sent_log)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'CONFIRMED', ?, ?)""",
                (pnr, user_name, user_email, user_phone, train_num, train_name,
                 journey_date, p_class, len(passengers), final_fare, json.dumps(passengers), email_text))
            conn.commit()

            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.end_headers()
            self.wfile.write(json.dumps({
                "success": True, 
                "pnr": pnr,
                "email": user_email,
                "email_preview": email_text
            }).encode('utf-8'))

        elif path == "/api/cancel":
            bid = data.get('id')
            c.execute("UPDATE bookings SET status = 'CANCELLED' WHERE id = ?", (bid,))
            conn.commit()
            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.end_headers()
            self.wfile.write(json.dumps({"success": True}).encode('utf-8'))

        elif path == "/api/support":
            tref = "RM-" + str(random.randint(10000, 99999))
            c.execute("""INSERT INTO support_tickets 
                (ticket_ref, pnr_number, category, passenger_name, passenger_phone, subject, description, status)
                VALUES (?, ?, ?, ?, ?, ?, ?, 'OPEN')""",
                (tref, data.get('pnr'), data.get('category'), data.get('name'), data.get('phone'),
                 data.get('subject'), data.get('description')))
            conn.commit()
            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.end_headers()
            self.wfile.write(json.dumps({"success": True, "ref": tref}).encode('utf-8'))

        elif path == "/api/reply_support":
            tid = data.get('id')
            st = data.get('status')
            reply = data.get('reply')
            c.execute("UPDATE support_tickets SET status = ?, admin_reply = ? WHERE id = ?", (st, reply, tid))
            conn.commit()
            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.end_headers()
            self.wfile.write(json.dumps({"success": True}).encode('utf-8'))

        elif path == "/api/add_train":
            c.execute("""INSERT INTO trains 
                (train_number, train_name, source_id, dest_id, dep_time, arr_time, fare_sl, fare_3a, fare_2a, fare_1a)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
                (data.get('train_number'), data.get('train_name'), int(data.get('source_id')), int(data.get('dest_id')),
                 data.get('dep_time'), data.get('arr_time'), float(data.get('fare_sl', 400)),
                 float(data.get('fare_3a', 1200)), float(data.get('fare_2a', 1800)), float(data.get('fare_1a', 2800))))
            conn.commit()
            self.send_response(200)
            self.send_header("Content-Type", "application/json")
            self.end_headers()
            self.wfile.write(json.dumps({"success": True}).encode('utf-8'))

        conn.close()

if __name__ == "__main__":
    init_db()
    os.chdir(os.path.dirname(__file__))
    print(f"=====================================================")
    print(f" 🚆 RailEase Instant Web Server Running at:")
    print(f" 👉 http://localhost:{PORT}")
    print(f"=====================================================")
    with socketserver.TCPServer(("", PORT), RailHandler) as httpd:
        httpd.serve_forever()
