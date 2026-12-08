# User Management System - Guide

## Overview

The SK Spare Parts Management System now includes a role-based user management system with two user roles:

### User Roles

#### 1. **Admin** (Full Access)
- Access to ALL features
- Can view Dashboard with analytics
- Manage Categories, Products, Suppliers
- Record Purchases and Sales
- Manage Spendings, Returns, Repairs, Losses
- View comprehensive Reports
- **Manage Users** (add, edit, delete users)

#### 2. **Seller** (Sales Only)
- Limited access for sales staff
- Can ONLY access Sales page
- Perfect for shop workers who only need to record sales
- Cannot access any other features

---

## Database Changes

### Users Table Updated

Added `role` column to users table:
```sql
role ENUM('admin', 'seller') DEFAULT 'seller'
```

The admin user has been set to `role = 'admin'` automatically.

---

## Accessing User Management

### For Admin Users:

1. Login as admin
2. Navigate to **System → Users** in the sidebar
3. The Users page will appear

### Creating a New User (Seller)

1. Go to **Users** page
2. Fill in the form:
   - **Username**: Login username (unique)
   - **Full Name**: Employee's full name
   - **Email**: Optional email address
   - **Role**: Select "Seller (Sales Only)"
   - **Password**: Minimum 6 characters
3. Click **Add User**

### Example: Creating a Seller Account

```
Username: john
Full Name: John Doe
Email: john@example.com
Role: Seller (Sales Only)
Password: john123
```

---

## How It Works

### When Admin Logs In:
- Sees full sidebar menu
- Can access all pages
- Dashboard is the landing page

### When Seller Logs In:
- Automatically redirected to Sales page
- Only sees "Sales" menu item
- Cannot access other features
- Perfect for shop floor workers

---

## Features

### User Management Page Features:

✅ **Add New Users**
- Create admin or seller accounts
- Secure password hashing

✅ **Edit Users**
- Update user information
- Change role (admin ↔ seller)
- Reset passwords
- Admin user is protected from role change

✅ **Delete Users**
- Remove users from system
- Admin user cannot be deleted (protected)

✅ **View All Users**
- See all registered users
- View role assignments
- Check creation dates
- Current user highlighted

---

## Security Features

### Protected Admin Account:
- Cannot delete admin user
- Cannot change admin role to seller
- Username 'admin' cannot be changed

### Password Security:
- All passwords are hashed using PHP's `password_hash()`
- Secure bcrypt algorithm
- Cannot view existing passwords

### Access Control:
- Role-based menu display
- Automatic redirects for unauthorized access
- Session-based authentication

---

## Usage Scenarios

### Scenario 1: Shop Owner (Admin)
```
Login: admin / password
Access: Full system
Can: Everything including managing employees
```

### Scenario 2: Shop Worker (Seller)
```
Login: john / john123
Access: Sales page only
Can: Record sales and generate receipts
Cannot: View reports, manage inventory, etc.
```

---

## Adding Your First Seller

**Step by Step:**

1. **Login as admin**
   - Use current credentials: `admin / password`

2. **Go to Users page**
   - Click "Users" in the System section of sidebar

3. **Fill the form:**
   ```
   Username: [your worker's username]
   Full Name: [worker's full name]
   Email: [optional]
   Role: Seller (Sales Only)
   Password: [create a password]
   ```

4. **Click "Add User"**
   - Success message will appear
   - New user appears in the table

5. **Test the account**
   - Logout
   - Login with new seller credentials
   - Should see only Sales page

6. **Give credentials to worker**
   - They can now login and record sales
   - No access to sensitive data

---

## Editing Users

### To Change a User's Information:

1. Find user in the table
2. Click **Edit** button
3. Modify information
4. Leave password blank to keep current password
5. Enter new password to change it
6. Click **Update User**

### To Change Role:

- Edit user
- Select different role from dropdown
- Update
- User will have new access level on next login

---

## Important Notes

⚠️ **Admin User Protection**
- The default 'admin' user cannot be:
  - Deleted
  - Changed to seller role
  - Have username changed
- This ensures you always have admin access

⚠️ **Password Management**
- Users cannot see their current password
- To reset: enter a new password when editing
- Remember to give new passwords to users

⚠️ **Current Session**
- Changes to user roles take effect on next login
- If you change your own role, you'll need to re-login

---

## File Locations

### Files Modified/Created:

- `/var/www/skspare/users.php` - User management page (NEW)
- `/var/www/skspare/config/session.php` - Added role support
- `/var/www/skspare/includes/header.php` - Role-based menu
- `/var/www/skspare/dashboard.php` - Seller redirect
- `/var/www/skspare/database/schema.sql` - Updated schema

### Database:
- Table: `users`
- New column: `role` ENUM('admin', 'seller')

---

## Troubleshooting

### Can't see Users menu?
- Make sure you're logged in as admin
- Check your role in the users table
- Logout and login again

### Seller can access other pages?
- Check user's role in database
- Verify session is updated (logout/login)

### Forgot admin password?
- Direct database reset:
```sql
UPDATE users
SET password = '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi'
WHERE username = 'admin';
```
This resets to: `password`

---

## System URL

Access: `http://localhost/users.php` (admin only)

---

**User Management System - Ready to Use!**

Create seller accounts for your shop workers and keep your business data secure while allowing them to record sales efficiently.
