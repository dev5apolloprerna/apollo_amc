APOLLO AMC - HOW TO INSTALL AND LOG IN
======================================

WHAT IS IN THIS FOLDER
  AMC\            Laravel API (PHP)        -> runs on http://127.0.0.1:8000
  AMC\web\        React web app (login pages, dashboards) -> runs on http://localhost:5173
  AMC\docs\       Requirements, database diagram, API list, deployment guide
  AMC\database\sql\apollo_amc_schema.sql   Full database (optional manual import)

YOU NEED (once)
  - WAMP running (green icon)           -> PHP 8.2+ and MySQL
  - Composer                            -> https://getcomposer.org
  - Node.js LTS (version 20 or newer)   -> https://nodejs.org

INSTALL
  1. Rename your old folder C:\wamp64\www\AMC to AMC-old (keep it as a backup).
  2. Extract this zip into C:\wamp64\www
     -> you must end up with C:\wamp64\www\AMC\artisan  (NOT ...\AMC\AMC\artisan)
  3. Double-click C:\wamp64\www\AMC\SETUP.bat and wait.
     It installs packages, creates the database "apollo_amc", loads data,
     creates the logins, starts both servers and opens the login page.
     If your MySQL root user has a password: open AMC\.env, set DB_PASSWORD=..., run SETUP.bat again.

EVERY DAY AFTER THAT
  Double-click START.bat. Keep the two black windows open while you use the app.

LOGINS (demo)
  Company Admin  http://localhost:5173/login        owner@demo.apolloamc.test    Password@123
  Manager        http://localhost:5173/login        manager@demo.apolloamc.test  Password@123
  Office staff   http://localhost:5173/login        office@demo.apolloamc.test   Password@123
  Technician     http://localhost:5173/login        tech@demo.apolloamc.test     Password@123
  Super Admin    http://localhost:5173/admin/login  admin@apolloamc.test         Admin@Demo2026!

NEW IN PHASE 2 (sign-up, trial, plans, payments)
  Register a new company   http://localhost:5173/register
                           (locally, the success page shows a "verify now" link - no mail server needed)
  Pricing page             http://localhost:5173/subscription-plans
  Company subscription     Sign in as Company Admin -> Subscription & billing
                           Without Razorpay keys, payments run in TEST MODE (no money is charged).
  Super Admin              Dashboard (KPIs + charts), Companies, Plans & trial, Payments

NEW IN PHASE 3 (core AMC) - sign in as Company Admin
  AMC menu        Customers, Equipment, AMC contracts, Excel import
  Settings menu   Company & branches, Employees, Equipment types, AMC types
  Suggested order: Company & branches -> Employees -> Customers -> Equipment -> AMC contracts
                   (or Excel import: customers -> customer locations -> equipment -> AMC contracts)
  No database changes in Phase 3. After copying files: php artisan optimize:clear, then START.bat.

NEW IN PHASE 4 (field service)
  Service menu    Visits (list + calendar), Complaints, Service reports
  Settings menu   Checklists (and service types)
  Activating an AMC contract now plans its preventive visits automatically.
  Technician login (tech@demo.apolloamc.test) shows "My jobs" -> open a job -> Start -> checklist,
  photos, signature -> Complete visit. Works on a phone browser too.
  Equipment page -> QR sticker -> print; scanning it opens a public page to request service.
  No database changes. After copying files: php artisan optimize:clear, then START.bat.

NEW IN PHASE 5 (renewals, billing, notifications, reports)
  Sales & billing menu  Renewals, Quotations, Invoices, Payments, Reports
  Settings menu         Notifications (on/off per event, wording, delivery log)
  Bell icon (top right) in-app notifications.
  Contract page -> "Raise invoice" and "Renewal".
  Emails: set SMTP in .env (MAIL_MAILER=smtp ...). With MAIL_MAILER=log they go to storage\logs\laravel.log.
  Reminders: keep "php artisan schedule:work" running (or run "php artisan apollo:notifications:run --force-hours" by hand).
  No database changes. After copying files: php artisan optimize:clear, then START.bat.

NEW IN PHASE 6 (launch readiness)
  Settings -> WhatsApp      connect your WhatsApp Business number (Meta Cloud API), map templates, send a test.
                            Guide: docs\integrations\whatsapp-setup.md (needs a public https server for delivery ticks)
  Settings -> Activity log  who changed what.
  Super Admin -> Backups    run / download backups. Command: php artisan apollo:backup
  Go-live: backend\deploy\ (server files), docs\deployment\go-live-checklist.md,
           php artisan apollo:doctor --production
  No database changes. After copying files: php artisan optimize:clear, then START.bat.

  REAL PAYMENTS (Razorpay): put these in AMC\.env, then run: php artisan config:clear
     RAZORPAY_KEY_ID=rzp_test_xxxxx
     RAZORPAY_KEY_SECRET=xxxxx
     RAZORPAY_WEBHOOK_SECRET=xxxxx   (Razorpay Dashboard -> Webhooks -> URL https://<your-api>/api/v1/webhooks/razorpay,
                                      events: payment.captured, order.paid, payment.failed)

IF SOMETHING IS WRONG
  Open PowerShell in C:\wamp64\www\AMC and run:   php artisan apollo:doctor
  It lists every problem with the exact fix.
  API status in the browser: http://127.0.0.1:8000/api/v1/health

NOTE: Opening http://127.0.0.1:8000/login only redirects to the web app.
      The login page itself runs on port 5173 (START.bat starts it).
