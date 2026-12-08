#!/bin/bash

echo "=========================================="
echo "SK Spare Parts Management System Setup"
echo "=========================================="
echo ""

# Colors for output
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
RED='\033[0;31m'
NC='\033[0m' # No Color

# Check if running as root
if [ "$EUID" -ne 0 ]; then
    echo -e "${RED}Please run as root (use sudo)${NC}"
    exit 1
fi

echo -e "${YELLOW}Step 1: Creating database...${NC}"
read -p "MySQL user: " DBUSER
mysql -u "$DBUSER" -p <<EOF
CREATE DATABASE IF NOT EXISTS skspare_db;
USE skspare_db;
SOURCE /var/www/skspare/database/schema.sql;
EOF

if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Database created successfully${NC}"
else
    echo -e "${RED}✗ Failed to create database${NC}"
    exit 1
fi

echo ""
echo -e "${YELLOW}Step 2: Setting permissions...${NC}"
chown -R www-data:www-data /var/www/skspare
chmod -R 755 /var/www/skspare
if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Permissions set successfully${NC}"
else
    echo -e "${RED}✗ Failed to set permissions${NC}"
fi

echo ""
echo -e "${YELLOW}Step 3: Configuring Apache...${NC}"
if [ -f /etc/apache2/sites-available/skspare.conf ]; then
    echo "Apache config already exists, backing up..."
    cp /etc/apache2/sites-available/skspare.conf /etc/apache2/sites-available/skspare.conf.bak
fi

cp /var/www/skspare/apache-config.conf /etc/apache2/sites-available/skspare.conf

# Enable the site
a2ensite skspare.conf

# Enable required Apache modules
a2enmod rewrite
a2enmod headers

# Restart Apache
systemctl restart apache2

if [ $? -eq 0 ]; then
    echo -e "${GREEN}✓ Apache configured and restarted successfully${NC}"
else
    echo -e "${RED}✗ Failed to configure Apache${NC}"
fi

echo ""
echo "=========================================="
echo -e "${GREEN}Setup Complete!${NC}"
echo "=========================================="
echo ""
echo "Default Login Credentials:"
echo "  Username: admin"
echo "  Password: admin123"
echo ""
echo "Access the system at:"
echo "  http://localhost/dashboard.php"
echo "  or http://skspare.local/dashboard.php"
echo ""
echo "Add to /etc/hosts if needed:"
echo "  127.0.0.1 skspare.local"
echo ""
echo -e "${YELLOW}IMPORTANT: Change the default password after first login!${NC}"
echo "=========================================="
