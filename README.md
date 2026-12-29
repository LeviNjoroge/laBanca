# LaBanca - Banking Simulation

**A learning project built with PHP and MySQL/MariaDB**

> This project represents my first major undertaking after learning PHP, serving as a practical exploration of how I envisioned a banking system would work.

> ⚠️ **This is a simulation. It is not a bank and must never be used with real money, real ID numbers or real customers.**

## 🏦 Project Overview

LaBanca simulates the basics of a bank: accounts, deposits, withdrawals, transfers and an admin panel. All money in it is imaginary, and anybody can deposit any amount.

## ✨ Key Features

### 🔐 Accounts
- **Registration and sign-in** with a username or email address
- **Profile**: change personal details, picture and password, or delete the account
- **Automatic sign-out** after 10 minutes without activity

### 💰 Banking operations
- **Balance, deposits and withdrawals**, in whole dollars; a withdrawal can never exceed the balance
- **Transfers** between any two accounts: both balances change together, or neither does
- **Transaction history**: every successful operation is logged; the home page shows the latest 25

### 👥 Admin panel
- See and search users, see all transactions and reviews, user count and total balance
- Reset a password: the user gets a random temporary one and must replace it at the next sign-in

### 📱 Other
- Contact form for reviews
- Works on small screens (checked at 360 px and 1280 px wide)

## 🛠 Technical Architecture

### Backend Technologies
- **PHP**: Server-side logic and business operations
- **MySQL**: Database management with MySQLi extension
- **Session Management**: PHP sessions for user state management
- **File Upload**: Profile picture upload (JPG or PNG)

### Frontend Technologies
- **HTML5**: Semantic markup structure
- **CSS3**: Styling with flexbox
- **JavaScript**: Interactive dialogs
- **Responsive Design**: Mobile-friendly interface

## 📊 Database Structure

Four tables, defined in `labanca.sql`:

- **users**: personal details, password hash, balance (a whole number, never below zero), administrator flag
- **transactions**: a text line per operation, with user ID and time
- **reviews**: messages from the contact form
- **schema_info**: the version of this layout, used by the upgrade script

## 🚀 Installation & Setup

You need PHP 8.0 or newer with the `mysqli` (mysqlnd) and `mbstring` extensions, and MySQL 8.0.16+ or MariaDB 10.4+.
Tested with PHP 8.3.6 and MariaDB 10.11; not yet tested with MySQL.

### New installation
Run these in the project folder.

1. Create an empty database and a database user that may use it:
   ```sql
   CREATE DATABASE labanca CHARACTER SET utf8mb4;
   CREATE USER 'labanca_user'@'localhost' IDENTIFIED BY 'CHOOSE_A_PASSWORD';
   GRANT ALL ON labanca.* TO 'labanca_user'@'localhost';
   ```
2. Import the tables: `mysql -u labanca_user -p labanca < labanca.sql`
3. Copy `database.example.php` to `database.php` and fill in the four values. Git ignores `database.php`.
4. Make sure the web server can write to `profile_picture_images/`.
5. Start it on your own computer with `php -S localhost:8000` and open http://localhost:8000. That server is for development only.
6. Make an administrator: register an account on the site, then run `php tools/make_admin.php USERNAME`.
   There is no built-in admin account or password.

For a demonstration, `php tools/demo_data.php` fills an empty database with invented people and payments instead of step 6.

### Upgrading an existing database
Do not import `labanca.sql` again.

1. Back up: `mysqldump -u USER -p DATABASE > backup.sql`
2. Put the new files in place, but keep your `database.php`.
3. Preview, which changes nothing: `php tools/upgrade.php`
4. Apply: `php tools/upgrade.php --apply`

Until step 4 is done, nobody can sign in. The script keeps balances and history, hashes any password still stored as plain text, and turns the account named `admin` into an administrator. It locks accounts that still have the old fixed reset password `0000`; give those users a new password in the admin panel, or with `php tools/make_admin.php USERNAME --reset-password` for an administrator. It does not guess about negative balances or shared email addresses: it lists them for you to correct.

No command line on your host? Run the upgrade on your own computer against a copy of the database, then import the result.

### Web server notes
The `.htaccess` files stop Apache from serving `tools/`, `tests/`, the SQL file and `.git`. They have no effect on Nginx or `php -S`; on Nginx, block those paths yourself. Use HTTPS on any public server.

### Running the tests
The tests **erase** the database they use, so its name must end in `_test`:
```sh
export LABANCA_DB_HOST=localhost LABANCA_DB_USER=... LABANCA_DB_PASS=... LABANCA_DB_NAME=labanca_test
php tests/run.php
```
The database user needs all privileges on that database. The tests cover sign-in, admin access, withdrawal limits and transfers, including transfers at the same moment and failures halfway through one.

## 📁 Project Structure

```
laBanca/
├── admin/                  # Admin panel
├── components/
│   ├── bootstrap.php       # Session, database connection, access checks, form protection
│   ├── user_fields.php     # Checks for names, dates, email addresses...
│   ├── profile_actions.php # Profile form, shared by users and admins
│   ├── header.php, footer.php
├── tools/                  # Command line: upgrade.php, make_admin.php, demo_data.php
├── tests/run.php           # Test script
├── images/, profile_picture_images/
├── index.php, signin.php, signup.php, profile.php, transactions.php, contact.php
├── api.php                 # Core banking functions
├── database.example.php    # Copy to database.php
├── labanca.sql             # Tables for a new database
└── styles.css
```

## 🎯 Core Banking Functions

### Balance Management
- `check_balance($user_id)` - Retrieve current account balance

### Transaction Processing
- `deposit_cash($user_id, $amount)` - Process deposit transactions
- `withdraw_cash($user_id, $amount)` - Handle withdrawal operations
- `transfer_cash($from, $to, $amount)` - Execute money transfers

Each money function runs in one database transaction, locks the accounts it changes and returns `ok` with a message.

## 🔧 Development Notes

This project was developed as a learning exercise to understand:
- PHP fundamentals
- Database design and MySQL operations
- Web security considerations
- User interface design principles
- Session management and authentication
- File handling and uploads

## 🚨 Security

What is in place:

- Passwords are stored with `password_hash()` and checked before anyone is signed in
- All queries with user input are prepared statements, and text is escaped when shown
- Every form carries a secret token, so other sites cannot submit it (CSRF)
- The session ID changes at sign-in; changing or resetting a password signs out the user's other sessions
- Admin pages check the administrator flag on every request
- Uploads must really be a JPG or PNG of at most 5 MB, and get a new name
- Visitors see general error messages; details go to the server log

What is missing, and why this must stay a simulation:

- No limit on password guessing, no two-factor sign-in and no email verification or self-service password recovery
- Deposits come from nowhere, and history is text rather than double-entry bookkeeping
- National ID numbers are stored unencrypted and administrators can read them, so enter invented ones
- Admin actions are not logged, and nobody has audited the code independently

## 📝 Possible next steps

- Sign-in attempt limits and two-factor authentication
- Amounts in their own columns, with a double-entry ledger
- Filtering, statements, email notifications

## 🌐 Live Demo

The older public copy at labanca.free.nf is offline (checked 29 December 2026).

## 🎨 Credits

The icons on the transactions page are [transaction icons created by Freepik - Flaticon](https://www.flaticon.com/free-icons/).

## 👨‍💻 Developer

**Levi Njoroge Junior**
- LinkedIn: [levinjorogejr](https://www.linkedin.com/in/levinjorogejr/)

---

*Created as a first major project after learning PHP fundamentals.*
