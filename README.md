# BiryaniTrack – Real-Time Order and Inventory Management System

**BiryaniTrack** is a production-quality, responsive web application designed for real-time restaurant order processing paired with automated recipe-based ingredient inventory deduction and administrative sales analytics.

Built specifically with **Core PHP** and **MySQL**, this project is clean, secure, modular, and beginner-friendly—ideal for college presentation (B.Voc, BCA, B.Tech, BSc Computer Science).

---

## 🚀 Key Features

### 👤 Administrator Role
* **Security & Auth**: Role-based access control with hashed password protection.
* **Dashboard Analytics**: KPI cards and interactive **Chart.js** graphs (7-Day Sales Trend, Best Selling Biryani Items).
* **Automatic Low Stock Alerts**: Instant banner and status triggers when ingredient stock drops below defined thresholds.
* **Menu Management**: Full CRUD for biryani items, category classification, price setting, image uploads, and status toggles.
* **Recipe Ingredient Engine**: Map exact ingredient portions (Rice, Chicken, Mutton, Spices, Oil) per biryani item.
* **Inventory Control**: Real-time stock tracking with one-click restock actions.
* **Order Management**: Update live order workflow stages (`Pending` → `Processing` → `Completed` or `Cancelled` with stock auto-restoration).
* **Reports & Exports**: Analytical reports with date range filtering and one-click **CSV/Excel Export** and **PDF/Print** views.

### 🛒 Customer Role
* **User Portal**: Registration and authentication.
* **Menu Browsing**: Filter items by category (Chicken Biryani, Mutton Biryani, Egg Biryani, Veg Biryani, Drinks, Desserts) with live text search.
* **Interactive Cart & Checkout**: Real-time stock check before checkout to ensure ingredient availability.
* **Automated Stock Deduction**: Deducts recipe ingredients automatically upon order placement.
* **Order Tracking & Receipts**: Step-by-step visual status progress tracker and printable PDF/tax invoices.

---

## 🛠️ Technology Stack

* **Frontend**: HTML5, CSS3 (Custom Theme: `#FF6B00` Primary, `#2C2C2C` Dark Gray, `#28A745` Accent), Bootstrap 5, JavaScript, Chart.js.
* **Backend**: Core PHP (PDO with prepared statements, session management, XSS protection).
* **Database**: MySQL.
* **Server**: XAMPP (Apache + MySQL).
* **Browser**: Google Chrome.

---

## 📁 Directory Structure

```
mini project/
├── config/
│   ├── database.php        # PDO database connection & error page
│   └── auth.php            # Session & role-based authentication helper
├── database/
│   └── biryanitrack.sql    # Database schema, table relations & seed data
├── includes/
│   ├── header.php          # Responsive Navbar & alerts
│   ├── footer.php          # Footer & JS inclusions
│   └── functions.php       # Recipe deduction engine & helper functions
├── assets/
│   ├── css/
│   │   └── style.css       # Custom BiryaniTrack theme styles
│   └── js/
│       └── main.js         # UI interactions, search filters & toasts
├── uploads/                # Menu item images upload directory
├── admin/
│   ├── index.php           # Admin Dashboard with Chart.js analytics
│   ├── menu.php            # Menu item CRUD & category management
│   ├── inventory.php       # Stock tracking & low stock alerts
│   ├── recipes.php          # Recipe ingredient portion mapping
│   ├── orders.php          # Order processing & status updating
│   ├── customers.php       # Customer records & spending stats
│   └── reports.php         # Sales/Inventory reports & CSV export
├── customer/
│   ├── menu.php            # Menu browser with search & category tabs
│   ├── cart.php            # Shopping cart management
│   ├── checkout.php        # Checkout & automatic stock deduction
│   ├── orders.php          # Order history & visual progress tracker
│   └── order_details.php   # Printable receipt / invoice
├── index.php               # Landing page / Home
├── login.php               # Login page with quick demo buttons
├── register.php            # Customer registration page
├── logout.php              # Logout handler
└── README.md               # Project documentation
```

---

## 💻 Installation & Setup Guide (XAMPP)

1. **Copy Project Folder**:
   Place the project folder into your XAMPP `htdocs` directory:
   `C:\xampp\htdocs\mini project\` (or `C:\xampp\htdocs\BiryaniTrack\`).

2. **Start XAMPP Modules**:
   Launch the XAMPP Control Panel and start **Apache** and **MySQL**.

3. **Import Database**:
   - Open your web browser and go to `http://localhost/phpmyadmin/`.
   - Create a new database named **`biryanitrack`**.
   - Click **Import** tab, choose `database/biryanitrack.sql` from the project folder, and click **Go**.

4. **Run Application**:
   - Access in browser: `http://localhost/mini project/` (or `http://localhost/BiryaniTrack/`).

---

## 🔑 Default Login Credentials

| Role | Email | Password |
| :--- | :--- | :--- |
| **Administrator** | `admin@biryanitrack.com` | `admin123` |
| **Customer** | `customer@biryanitrack.com` | `customer123` |

*Note: Quick demo buttons are built into `login.php` for instant single-click login during project presentations.*

---

## 📊 Sample Recipe Deduction Demo

* **Chicken Dum Biryani Recipe**:
  - Basmati Rice: `300g`
  - Chicken: `250g`
  - Onion: `50g`
  - Cooking Oil: `30ml`
  - Biryani Masala: `20g`
  - Curd: `40ml`

When a customer orders **2 x Chicken Dum Biryani**, the system automatically deducts:
- `600g` Rice
- `500g` Chicken
- `100g` Onion
- `60ml` Oil
- `40g` Masala
- `80ml` Curd

If any ingredient stock falls below its minimum threshold (e.g., Rice ≤ 5000g), a **Low Stock Alert** immediately triggers on the Admin Dashboard.

# kabilan
