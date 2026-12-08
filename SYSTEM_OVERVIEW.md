# SK Spare Parts Management System - Complete Overview

## 🎯 System Summary

A full-featured web application for managing car spare parts shops with modern purple neon theme, built with PHP and MySQL.

## 📁 Complete File Structure

```
/var/www/skspare/
│
├── 📄 Configuration & Setup
│   ├── apache-config.conf          # Apache virtual host configuration
│   ├── .htaccess                   # Apache rewrite rules & security
│   ├── SETUP.sh                    # Automated installation script
│   ├── README.md                   # Full documentation
│   ├── QUICKSTART.txt              # Quick installation guide
│   └── SYSTEM_OVERVIEW.md          # This file
│
├── 🗄️ Database
│   └── database/
│       └── schema.sql              # Complete database structure with tables:
│                                   #   - users, categories, suppliers, products
│                                   #   - purchases, sales, spendings, returns
│                                   #   - repairs, losses
│
├── ⚙️ Core Configuration
│   └── config/
│       ├── database.php            # Database connection & query functions
│       └── session.php             # Authentication & session management
│
├── 🎨 Assets
│   ├── assets/css/
│   │   └── style.css              # Purple neon theme, responsive design
│   └── assets/js/
│       └── main.js                # Client-side functionality (search, calculations)
│
├── 🔧 Common Components
│   └── includes/
│       ├── header.php             # Navigation sidebar, user info
│       └── footer.php             # Closing tags, scripts
│
├── 🌐 API Endpoints
│   └── api/
│       ├── search_products.php    # Product search autocomplete
│       └── get_sale.php          # Fetch sale details by ID
│
├── 🔐 Authentication
│   ├── login.php                  # Login page (admin/admin123)
│   ├── logout.php                 # Logout handler
│   └── index.php                  # Redirects to dashboard
│
├── 📊 Main Application Pages
│   ├── dashboard.php              # Analytics dashboard with date filtering
│   ├── categories.php             # Category CRUD operations
│   ├── products.php               # Product management with stock
│   ├── suppliers.php              # Supplier management
│   ├── purchases.php              # Purchase transactions
│   ├── sales.php                  # Sales with dynamic pricing
│   ├── receipt.php                # Printable sales receipt
│   ├── spendings.php              # Expense tracking with submit workflow
│   ├── returns.php                # Return/exchange processing
│   ├── repairs.php                # Repair cost tracking
│   ├── losses.php                 # Loss management & profit impact
│   └── reports.php                # Comprehensive business reports
│
└── 📝 Documentation
    ├── README.md                  # Complete system documentation
    ├── QUICKSTART.txt             # Quick installation guide
    └── SYSTEM_OVERVIEW.md         # This file

```

## 🗃️ Database Tables

### Core Tables
1. **users** - System users and authentication
2. **categories** - Product categories
3. **suppliers** - Supplier information
4. **products** - Product inventory with stock tracking

### Transaction Tables
5. **purchases** - Purchase records from suppliers
6. **sales** - Sales transactions with profit calculation
7. **spendings** - Shop expenses (electricity, rent, etc.)
8. **returns** - Return/exchange records
9. **repairs** - Repair costs for returned items
10. **losses** - All business losses (repairs + other)

## 🎨 Design Features

### Theme
- **Primary Color**: Purple (#8b5cf6)
- **Background**: White (#ffffff)
- **Accent**: Neon Purple (#c084fc)
- **Style**: Modern gradient cards with glow effects
- **Icons**: Font Awesome 6.4.0

### UI Components
- Animated stat cards with gradients
- Interactive sidebar navigation
- Responsive tables with hover effects
- Auto-complete search fields
- Print-optimized layouts (reports & receipts)
- Modal-style forms

## 💼 Business Workflows

### 1. Inventory Setup
```
Categories → Products → Suppliers
```

### 2. Purchase Flow
```
Select Supplier → Choose Product → Enter Quantity & Prices
→ Submit → Stock Increases Automatically
```

### 3. Sales Flow
```
Search Product → Select from Results → Enter Quantity
→ Adjust Selling Price (optional) → Complete Sale
→ Receipt Generated → Stock Decreases Automatically
```

### 4. Return/Exchange Flow
```
Enter Sale ID → View Original Sale → Choose Return Type:
  ├─ Same Product: No price adjustment
  └─ Different Product: Search new item → Calculate difference
→ Submit → Stock Adjusts Automatically
```

### 5. Spending Flow
```
Add Spending → (Stays Pending) → Submit for Report
→ Included in Profit Calculation
```

### 6. Repair Flow
```
Select Product → Enter Repair Cost → Submit
→ Automatically Added to Losses
```

### 7. Report Generation
```
Select Date Range → Generate Report → View:
  ├─ Sales Details (with profit)
  ├─ Purchase Details
  ├─ Submitted Spendings
  ├─ All Losses
  └─ Profit Calculation:
      Gross Profit - Spendings - Losses = Net Profit
```

## 📈 Analytics & Calculations

### Dashboard Metrics
- Total Sales (with transaction count)
- Total Purchases (with transaction count)
- Gross Profit
- Net Profit (after spendings & losses)
- Total Spendings
- Total Losses
- Stock Value
- Profit Margin %
- Low Stock Alerts
- Recent Sales List

### Profit Calculation Formula
```
Gross Profit = Σ(Sale Price - Purchase Price) × Quantity

Net Profit = Gross Profit - Total Spendings - Total Losses

Where:
  Total Spendings = Submitted spendings only
  Total Losses = Repair Costs + Other Losses
```

## 🔒 Security Features

1. **Authentication Required** - All pages require login
2. **Session Management** - Secure PHP sessions
3. **SQL Injection Protection** - Prepared statements
4. **File Protection** - .htaccess blocks sensitive files
5. **Input Validation** - Server-side validation

## 🚀 Installation Requirements

### Server Requirements
- Apache 2.4+
- PHP 7.4+ (with mysqli extension)
- MySQL 5.7+ or MariaDB 10.3+
- mod_rewrite enabled

### PHP Extensions Required
- mysqli
- session
- json

## 📱 Features Checklist

### ✅ Completed Features

#### Core Functionality
- [x] User authentication system
- [x] Session management
- [x] Dashboard with analytics
- [x] Date range filtering (all pages)

#### Inventory Management
- [x] Category management (CRUD)
- [x] Product management (CRUD)
- [x] Supplier management (CRUD)
- [x] Stock tracking (automatic)

#### Transactions
- [x] Purchase recording
- [x] Sales processing
- [x] Receipt generation (printable)
- [x] Dynamic pricing per sale
- [x] Product search (autocomplete)

#### Financial Tracking
- [x] Spending management
- [x] Submit workflow for spendings
- [x] Profit calculation (gross & net)
- [x] Expense tracking

#### Returns & Losses
- [x] Return/exchange processing
- [x] Same product exchange
- [x] Different product exchange
- [x] Price difference calculation
- [x] Repair cost tracking
- [x] Loss management (repair + other)
- [x] Automatic stock adjustments

#### Reporting
- [x] Comprehensive reports
- [x] Date range filtering
- [x] Sales breakdown
- [x] Purchase history
- [x] Spending details
- [x] Loss analysis
- [x] Profit calculation summary
- [x] Print-friendly format

#### Design
- [x] Purple neon theme
- [x] White background
- [x] Modern gradient cards
- [x] Responsive layout
- [x] Interactive elements
- [x] Professional UI/UX

## 🎓 User Guide Summary

### For Shop Owners
1. **Daily Tasks**
   - Record sales as they happen
   - Check low stock alerts
   - Process returns if needed

2. **Weekly Tasks**
   - Record purchases
   - Submit spendings
   - Review reports

3. **Monthly Tasks**
   - Generate full month reports
   - Analyze profit trends
   - Review losses

### For Managers
1. Monitor dashboard daily
2. Track inventory levels
3. Manage suppliers
4. Generate reports for decision making

## 🔧 Maintenance

### Regular Tasks
- Backup database regularly
- Monitor disk space
- Check error logs
- Update product prices
- Review and archive old data

### Database Maintenance
```sql
-- Backup database
mysqldump -u root skspare_db > backup.sql

-- Check table sizes
SELECT table_name,
       ROUND(((data_length + index_length) / 1024 / 1024), 2) AS "Size (MB)"
FROM information_schema.TABLES
WHERE table_schema = "skspare_db";
```

## 📞 Support Information

### Default Credentials
- Username: `admin`
- Password: `admin123`
- **IMPORTANT**: Change these immediately after first login

### Common Issues & Solutions

1. **Cannot access system**
   - Check Apache: `sudo systemctl status apache2`
   - Check MySQL: `sudo systemctl status mysql`
   - View logs: `sudo tail -f /var/log/apache2/error.log`

2. **Database connection error**
   - Verify MySQL running
   - Check config/database.php
   - Test: `mysql -u root`

3. **Permission errors**
   - Run: `sudo chown -R www-data:www-data /var/www/skspare`

## 🎯 System Highlights

### What Makes This System Special

1. **Complete Solution** - Everything a spare parts shop needs
2. **Automatic Stock Management** - No manual stock adjustments
3. **Dynamic Pricing** - Adjust prices per sale without changing product defaults
4. **Comprehensive Returns** - Handle all return scenarios
5. **Accurate Profit Tracking** - Accounts for all costs and losses
6. **Professional Design** - Modern, attractive purple neon theme
7. **Easy to Use** - Intuitive interface with minimal training needed
8. **Print-Ready** - Receipts and reports optimized for printing
9. **Fast Setup** - Automated installation script
10. **Well Documented** - Complete guides and documentation

---

**SK Spare Parts Management System** - A complete business management solution
Version 1.0 - Built with PHP & MySQL
