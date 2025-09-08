# ERP Management System

A comprehensive ERP-style web application for managing inventory across 4 areas: Inward, Checking, Assembly, and Packing.

## Features

### 🏭 **4 Main Areas**
1. **Inward Area** - Item/part receiving and stock management
2. **Checking Area** - Quality checking with transfer system
3. **Assembly Area** - BOM-based assembly operations
4. **Packing Area** - Dispatch management with packing slips

### 📦 **Item Movement System**
- Complete item tracking across all areas
- Automatic weight calculation (5 PCS = unit weight)
- Real-time stock updates
- Transfer history tracking

### 🔄 **Transfer System**
- **Inward → Checking**: Parts received and transferred for quality check
- **Checking → Assembly**: Approved parts moved to assembly
- **Assembly → Packing**: Assembled items moved to packing
- **Packing → Dispatch**: Final dispatch with packing slips

### 🏗️ **Assembly Features**
- Bill of Materials (BOM) system
- Multi-component assembly (2, 3, 4+ parts)
- Automatic component deduction
- Assembly stock tracking

### 📋 **Packing & Dispatch**
- Professional packing slip generation
- Customer information management
- Print-ready format
- Dispatch tracking

### 📊 **Reports & Analytics**
- Stock reports by area
- Excel export functionality
- Transfer history
- Assembly operations log
- Real-time dashboard

### 🔐 **Security Features**
- Secure login system
- Frontend and backend validation
- Session management
- Role-based access

## Technology Stack

- **Backend**: PHP 7.4+
- **Database**: MySQL 5.7+
- **Frontend**: Bootstrap 5, HTML5, CSS3, JavaScript
- **Icons**: Font Awesome 6
- **Responsive Design**: Mobile-friendly interface

## Installation

### Prerequisites
- PHP 7.4 or higher
- MySQL 5.7 or higher
- Web server (Apache/Nginx)

### Setup Steps

1. **Clone/Download the project**
   ```bash
   # Place all files in your web server directory
   # Example: C:\xampp\htdocs\erp-system\
   ```

2. **Database Setup**
   ```sql
   -- Import the database schema
   mysql -u root -p < database_setup.sql
   ```
   
   Or manually:
   - Create database: `erp_management`
   - Import the SQL file: `database_setup.sql`

3. **Database Configuration**
   Edit `config/database.php`:
   ```php
   $host = 'localhost';
   $dbname = 'erp_management';
   $username = 'root';        // Your MySQL username
   $password = '';            // Your MySQL password
   ```

4. **Web Server Configuration**
   - Ensure PHP extensions: PDO, PDO_MySQL
   - Set proper file permissions
   - Configure virtual host (optional)

5. **Access the Application**
   - Open browser: `http://localhost/erp-system/`
   - Default login: `admin` / `password`

## Default Login Credentials

- **Username**: `admin`
- **Password**: `password`
- **Role**: Administrator

## Usage Guide

### 1. **Item Management**
- Add new items with codes, names, and weights
- Create Bill of Materials (BOM) for assembly items
- Manage item specifications

### 2. **Inward Process**
- Receive items/parts from suppliers
- Add to inward stock
- Transfer to checking area

### 3. **Checking Process**
- Review received items
- Transfer approved items to assembly

### 4. **Assembly Process**
- View BOM requirements
- Assemble items from components
- Transfer completed assemblies to packing

### 5. **Packing Process**
- Create packing slips
- Add customer information
- Print and dispatch

### 6. **Reports**
- View stock by area
- Export to Excel
- Track transfer history
- Monitor assembly operations

## Database Schema

### Main Tables
- `users` - User management
- `items` - Item master data
- `stock` - Stock by area
- `transfers` - Transfer history
- `bom` - Bill of materials
- `assembly_operations` - Assembly records
- `packing_slips` - Dispatch records

## Key Features Explained

### Weight Calculation
- Each item has a unit weight (for 5 pieces)
- System automatically calculates total weight
- Formula: `(quantity / 5) * unit_weight`

### Transfer System
- Real-time stock updates
- Automatic weight calculation
- Transfer history tracking
- Validation to prevent over-transfer

### BOM System
- Define assembly requirements
- Multi-component support
- Automatic component deduction
- Stock validation before assembly

### Responsive Design
- Mobile-friendly interface
- Professional ERP styling
- Bootstrap 5 framework
- Modern UI/UX

## File Structure

```
erp-system/
├── index.php                 # Login page
├── login_process.php         # Login handler
├── dashboard.php             # Main dashboard
├── inward.php               # Inward area
├── checking.php             # Checking area
├── assembly.php             # Assembly area
├── packing.php              # Packing area
├── print_packing_slip.php   # Packing slip printer
├── items.php                # Item management
├── reports.php              # Reports & analytics
├── get_bom.php              # BOM API endpoint
├── logout.php               # Logout handler
├── config/
│   └── database.php         # Database configuration
├── database_setup.sql       # Database schema
└── README.md               # This file
```

## Customization

### Adding New Areas
1. Add area to database enum
2. Create new PHP page
3. Update navigation
4. Add transfer logic

### Modifying BOM
1. Update `bom` table structure
2. Modify assembly logic
3. Update BOM display

### Styling Changes
1. Modify CSS in each PHP file
2. Update Bootstrap classes
3. Customize color schemes

## Troubleshooting

### Common Issues

1. **Database Connection Error**
   - Check database credentials in `config/database.php`
   - Ensure MySQL service is running
   - Verify database exists

2. **Login Issues**
   - Check if user exists in database
   - Verify password hashing
   - Check session configuration

3. **Transfer Errors**
   - Ensure sufficient stock
   - Check item exists
   - Verify area permissions

4. **Excel Export Issues**
   - Check file permissions
   - Verify PHP memory limit
   - Ensure proper headers

## Support

For technical support or customization requests, please refer to the code documentation and database schema.

## License

This project is created for educational and business purposes. Please ensure compliance with your organization's policies.

---

**ERP Management System** - Professional inventory management solution with modern web interface and comprehensive reporting capabilities.
