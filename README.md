<div align="center">

# 🔧 SK Spare Parts Management System

**Free, open-source inventory & sales system for car spare-parts shops**

[![License: MIT](https://img.shields.io/badge/License-MIT-green.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-7.4%2B-777BB4?logo=php&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-5.7%2B-4479A1?logo=mysql&logoColor=white)
![No framework](https://img.shields.io/badge/framework-none-lightgrey)

Products · Purchases · Sales with approval · Receipts · Returns & exchanges · Repairs · Losses · Spendings · Profit reports

</div>

---

Built for real spare-parts shops in Tanzania. Plain PHP and MySQL, with no framework and no build step,
so it runs on any cheap shared host or VPS. Prices are in TZS by default.

## Features

### 📊 Dashboard
- Real-time analytics and statistics
- Date range filtering (day, month, custom range)
- Total sales, purchases, profit tracking
- Low stock alerts
- Recent sales overview

### 📦 Inventory Management
- **Categories**: Organize products by category
- **Products**: Add/edit products with purchase price, sale price, and stock quantity
- **Suppliers**: Manage supplier information with contact details

### 💰 Transaction Management

#### 1. Purchases
- Record purchases from suppliers
- Automatic stock updates
- Track buying and selling prices
- Purchase history

#### 2. Sales
- Product search with auto-complete
- Dynamic pricing (adjust selling price per transaction)
- Automatic stock deduction
- Receipt generation (printable)
- Profit calculation

#### 3. Spendings
- Add shop expenses (electricity, rent, etc.)
- Submit spendings for reports
- Pending/Submitted status tracking

### 🔄 Returns & Exchanges
- Process product returns
- Exchange same product
- Exchange different product with price difference calculation
- Automatic stock adjustments

### 🔧 Repairs & Losses

#### Repairs
- Track repair costs for returned items
- Link to return records
- Automatic loss calculation

#### Losses
- Repair-related losses (automatic)
- Other losses (manual entry)
- Date range filtering
- Impact on profit calculation

### 📈 Reports
- Comprehensive business reports
- Customizable date ranges
- Detailed breakdowns:
  - Sales details with profit
  - Purchase history
  - Submitted spendings
  - All losses
- Profit calculation:
  - Gross profit
  - Net profit (after spendings and losses)
- Printable reports

## Installation

### Requirements
- Apache 2.4+
- PHP 7.4+
- MySQL 5.7+ or MariaDB 10.3+
- mod_rewrite enabled

### Quick Setup

1. **Run the setup script:**
```bash
sudo chmod +x /var/www/skspare/SETUP.sh
sudo /var/www/skspare/SETUP.sh
```

2. **Access the system:**
```
http://localhost/dashboard.php
or
http://skspare.local/dashboard.php
```

3. **Default credentials:**
- Username: `admin`
- Password: `password`

> ⚠️ **Change the admin password immediately after your first login.**

### Manual Installation

1. **Create database:**
```bash
mysql -u root -p -e "CREATE DATABASE skspare_db"
mysql -u root -p skspare_db < database/schema.sql
mysql -u root -p skspare_db < database/update_schema.sql
```

2. **Add your database login** (this file is git-ignored, so it is never committed):
```bash
cp config/db.local.example.php config/db.local.php
nano config/db.local.php
```

3. **Configure Apache:**
```bash
sudo cp /var/www/skspare/apache-config.conf /etc/apache2/sites-available/skspare.conf
sudo a2ensite skspare.conf
sudo a2enmod rewrite
sudo systemctl restart apache2
```

4. **Set permissions:**
```bash
sudo chown -R www-data:www-data /var/www/skspare
sudo chmod -R 755 /var/www/skspare
```

## Database Configuration

Credentials are **never stored in the code**. `config/database.php` loads them from:

1. `config/db.local.php` (copy from `config/db.local.example.php`; ignored by git), or
2. environment variables `DB_HOST`, `DB_USER`, `DB_PASS`, `DB_NAME`.

```php
// config/db.local.php
define('DB_HOST', 'localhost');
define('DB_USER', 'your_db_user');
define('DB_PASS', 'your_db_password');
define('DB_NAME', 'skspare_db');
```

## Usage Guide

### Managing Products

1. **Add Categories** (optional but recommended)
   - Go to Categories page
   - Add category name and description
   - Save

2. **Add Products**
   - Go to Products page
   - Enter product name, select category
   - Set purchase price and sale price
   - Set initial stock quantity
   - Save

### Recording Transactions

#### Purchase Flow
1. Go to Purchases
2. Select supplier (optional)
3. Select product
4. Enter quantity and prices
5. Submit - stock automatically increases

#### Sales Flow
1. Go to Sales
2. Search for product (type to autocomplete)
3. Select product from results
4. Enter quantity
5. Adjust selling price if needed (default is product's sale price)
6. Complete sale
7. Receipt is generated automatically

#### Processing Returns
1. Go to Returns/Exchange
2. Enter sale ID and search
3. View original sale details
4. Choose return type:
   - **Same Product**: Simple exchange, no price difference
   - **Different Product**: Search new product, system calculates difference
5. Submit - stock automatically adjusts

#### Recording Repairs
1. Go to Repairs
2. Optionally link to a return
3. Search and select product
4. Enter repair cost and description
5. Submit - automatically added to losses

### Generating Reports

1. Go to Reports page
2. Select date range (from - to)
3. Click "Generate Report"
4. Review all details:
   - Sales breakdown
   - Purchases
   - Spendings (submitted only)
   - Losses
   - Profit calculation
5. Click "Print" for physical copy

### Understanding Profit Calculation

```
Gross Profit = Sum of all sale profits
Total Spendings = Submitted spendings only
Total Losses = Repair costs + Other losses
Net Profit = Gross Profit - Total Spendings - Total Losses
```

## Design Features

- **Modern Purple Neon Theme**: Professional gradient design with neon effects
- **White Background**: Clean, easy-to-read interface
- **Responsive Layout**: Works on desktop and tablets
- **Interactive Elements**: Hover effects, smooth transitions
- **Print-Friendly**: Reports and receipts optimized for printing

## Security Notes

1. **Change default password** immediately after first login
2. The `.htaccess` file protects sensitive files (.sql, .conf)
3. Session management included for authentication
4. SQL injection protection via prepared statements

## Troubleshooting

### Cannot access the system
- Check Apache is running: `sudo systemctl status apache2`
- Check database is running: `sudo systemctl status mysql`
- Verify permissions: `ls -la /var/www/skspare`

### Database connection error
- Verify MySQL is running
- Check credentials in `config/database.php`
- Ensure database exists: `mysql -u root -e "SHOW DATABASES;"`

### Apache errors
- Check error log: `sudo tail -f /var/log/apache2/skspare-error.log`
- Verify mod_rewrite: `sudo a2enmod rewrite`

## File Structure

```
/var/www/skspare/
├── api/                    # API endpoints
│   ├── search_products.php
│   └── get_sale.php
├── assets/
│   ├── css/
│   │   └── style.css      # Purple neon theme
│   └── js/
│       └── main.js        # Client-side functionality
├── config/
│   ├── database.php       # Database configuration
│   └── session.php        # Session management
├── database/
│   └── schema.sql         # Database structure
├── includes/
│   ├── header.php         # Common header with navigation
│   └── footer.php         # Common footer
├── categories.php         # Category management
├── products.php           # Product management
├── suppliers.php          # Supplier management
├── purchases.php          # Purchase transactions
├── sales.php              # Sales transactions
├── receipt.php            # Receipt generation
├── spendings.php          # Spending management
├── returns.php            # Returns/Exchange
├── repairs.php            # Repair tracking
├── losses.php             # Loss management
├── reports.php            # Comprehensive reports
├── dashboard.php          # Main dashboard
├── login.php              # Authentication
├── logout.php             # Logout
└── README.md              # This file
```

## Documentation

- [Quick start](docs/QUICKSTART.txt)
- [System overview](docs/SYSTEM_OVERVIEW.md)
- [User management guide](docs/USER_MANAGEMENT_GUIDE.md)

## Security notes

- Change the default `admin` password on first login.
- Serve the app over **HTTPS** in production.
- Keep `config/db.local.php` out of version control (already in `.gitignore`).
- Forms do not yet use CSRF tokens. Contributions are welcome.

Found a security issue? Please open a private security advisory on GitHub rather than a public issue.

## Contributing

Pull requests are welcome! Ideas: CSRF protection, barcode scanning, SMS receipts, mobile-money payments, multi-branch stock.

1. Fork the repo
2. Create a branch: `git checkout -b feature/my-feature`
3. Commit and open a pull request

## License

Released under the [MIT License](LICENSE). Free for personal and commercial use.

---

<div align="center">

Built by **[Lukhameen Sagar](https://github.com/lukhameen)** · **[LK Technology](https://lktech.tz)** 🇹🇿

</div>
