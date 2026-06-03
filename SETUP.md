# Yunik Burger Management System - Setup Guide

## Overview
A professional, modern management system for Yunik Burger with user management, sales tracking, inventory control, and shift procedures.

## Files Included

### Core Files
- **config.php** - Database configuration (update with your MySQL credentials)
- **index.php** - Entry point (redirects to login)
- **login.php** - Professional login page
- **logout.php** - Session logout handler
- **dashboard.php** - Main dashboard with statistics
- **users.php** - User management (add/delete staff)
- **sales.php** - Sales recording with product selection
- **inventory.php** - Product management and stock tracking
- **reports.php** - Sales analytics and reports
- **opening_shift.php** - Opening inventory count
- **closing_shift.php** - Closing inventory count
- **yunikburger_db.sql** - Database schema and sample data

## Setup Instructions

### Step 1: Create the Database
1. Open phpMyAdmin or MySQL command line
2. Copy and paste the contents of `yunikburger_db.sql`
3. Execute the SQL file to create the database and tables

**Alternative (Command Line):**
```bash
mysql -u root -p < yunikburger_db.sql
```

### Step 2: Update Database Configuration
1. Open `config.php`
2. Update the following if needed:
   - `$host` - MySQL host (default: localhost)
   - `$dbname` - Database name (default: yunikburger_db)
   - `$username` - MySQL username (default: root)
   - `$password` - MySQL password (default: empty)

### Step 3: Place Files in Web Directory
- Copy all PHP files to `C:\XAMPP\htdocs\yunikburger\`
- Or your preferred web server directory

### Step 4: Start Your Server
```bash
cd C:\XAMPP\htdocs\yunikburger
php -S localhost:8000
```

Then visit: **http://localhost:8000**

## Default Credentials
- **Username:** owner
- **Password:** admin123

**Note:** Change this password after first login!

## Features

### Dashboard
- Quick statistics (products, sales, transactions, stock)
- Quick access menu to all modules
- Real-time data summary

### User Management
- Add new staff members
- Assign roles (Owner/Staff)
- User list with role badges
- Secure password hashing (MD5)

### Sales Module
- Record product sales
- Real-time stock updates
- Product selection with price display
- Available stock verification

### Inventory Management
- Add new products with pricing
- Set initial stock quantities
- Category organization
- Stock status indicators (warning/normal)

### Opening/Closing Shift
- Record inventory counts
- Monitor stock levels throughout the day
- Shift-based tracking

### Reports
- Total sales summary
- Transaction count
- Average sale amount
- Stock inventory report
- Recent transaction history

## Security Features
- Session-based authentication
- Password hashing with MD5 (consider upgrading to bcrypt)
- Input validation on forms
- SQL injection prevention with prepared statements
- Redirect unauthenticated users to login

## Customization

### Change Colors
Edit the CSS in each PHP file and modify:
```css
--primary-color: #ff6b35;  /* Orange accent */
--dark-color: #1a1a1a;     /* Dark background */
```

### Add More Products
Insert into the `products` table via the Inventory module or directly in MySQL.

### Database Backup
```bash
mysqldump -u root -p yunikburger_db > backup.sql
```

## Troubleshooting

**404 Not Found Error?**
- Ensure all files are in the correct directory
- Check that `index.php` exists in the root folder

**Database Connection Error?**
- Verify MySQL is running
- Check database credentials in `config.php`
- Ensure the database exists (run SQL file)

**Login Issues?**
- Verify default account exists: `owner` / `admin123`
- Check browser cookies are enabled
- Clear browser cache and try again

## Browser Compatibility
- Chrome/Edge 90+
- Firefox 88+
- Safari 14+
- Mobile browsers supported (responsive design)

## System Requirements
- PHP 7.4+
- MySQL 5.7+
- 512MB RAM minimum
- Web server (Apache, Nginx, or PHP built-in server)

---
**Version:** 1.0  
**Last Updated:** 2026  
**Support:** For issues, verify all files are in place and database is properly configured.
