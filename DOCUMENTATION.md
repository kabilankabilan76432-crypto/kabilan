# BiryaniTrack – Real-Time Order and Inventory Management System
## Complete System Architecture & Documentation

---

## 1. System Overview & Architecture

**BiryaniTrack** is a modular web application built with HTML5, CSS3, JavaScript, PHP 8, and MySQL/SQLite PDO database drivers. The system automates biryani order management, kitchen display queues, real-time recipe ingredient deduction, customer order tracking, sales analytics, and SDG 12 food waste reduction metrics.

### System Architecture Diagram

```mermaid
graph TB
    subgraph Client Layer
        CustomerUI[Customer Ordering & Track Portal]
        StaffUI[Kitchen Display System - KDS]
        AdminUI[Admin Control Dashboard & Analytics]
    end

    subgraph Router & Controller Layer
        AuthMiddleware[Session & RBAC Middleware]
        OrderController[Order Workflow Controller]
        InventoryController[Recipe & Stock Deduction Engine]
        ReportController[Analytics & Report Generator]
        RestAPI[REST API Endpoints /api/*]
    end

    subgraph Service & Model Layer
        UserModel[User Model]
        MenuModel[Menu & Recipe Model]
        InventoryModel[Inventory & Transaction Model]
        OrderModel[Order Engine Model]
        ReportModel[Sales Aggregator Model]
    end

    subgraph Database Layer
        MySQL[(MySQL / MariaDB Primary)]
        SQLite[(SQLite Fallback Engine)]
    end

    CustomerUI <--> RestAPI
    StaffUI <--> RestAPI
    AdminUI <--> RestAPI
    RestAPI <--> AuthMiddleware
    AuthMiddleware <--> OrderController
    AuthMiddleware <--> InventoryController
    AuthMiddleware <--> ReportController

    OrderController --> OrderModel
    InventoryController --> InventoryModel
    ReportController --> ReportModel
    
    OrderModel <--> MySQL
    InventoryModel <--> MySQL
    ReportModel <--> MySQL
    MySQL -.- SQLite
```

---

## 2. Entity-Relationship (ER) Diagram

```mermaid
erDiagram
    USERS ||--o{ ORDERS : places
    USERS ||--o{ ACTIVITY_LOGS : performs
    ROLES ||--o{ USERS : classifies
    CUSTOMERS ||--o{ ORDERS : owns
    MENU_ITEMS ||--o{ ORDER_ITEMS : contains
    MENU_ITEMS ||--o{ RECIPES : requires
    INVENTORY ||--o{ RECIPES : used_in
    INVENTORY ||--o{ INVENTORY_TRANSACTIONS : logs
    ORDERS ||--|{ ORDER_ITEMS : includes
    ORDERS ||--o| PAYMENTS : settles
    ORDERS ||--o{ DELIVERY_LOGS : tracks
    ORDERS ||--o{ NOTIFICATIONS : triggers

    USERS {
        int id PK
        string name
        string email
        string password
        string role
        string phone
        datetime created_at
    }

    CUSTOMERS {
        int id PK
        int user_id FK
        string phone
        string address
        decimal total_purchases
        datetime last_order_date
    }

    INVENTORY {
        int id PK
        string item_name
        decimal current_stock
        decimal min_stock_level
        string unit_of_measure
        decimal cost_per_unit
    }

    MENU_ITEMS {
        int id PK
        string name
        string category
        decimal price
        string description
        string image_url
        boolean is_available
    }

    RECIPES {
        int id PK
        int menu_item_id FK
        int inventory_id FK
        decimal quantity_required
    }

    ORDERS {
        int id PK
        string order_number
        int customer_id FK
        string customer_name
        decimal total_amount
        string order_status
        string payment_status
    }
```

---

## 3. Data Flow Diagram (DFD Level 0 & Level 1)

### DFD Level 0 (Context Diagram)
```mermaid
graph LR
    Customer[Customer] -->|Order Request & Customer Info| BiryaniTrack[BiryaniTrack System]
    BiryaniTrack -->|Order Status & Live Timeline| Customer
    Staff[Kitchen Staff] -->|Update Cooking / Delivery State| BiryaniTrack
    BiryaniTrack -->|Kitchen KDS Display & Stock Alerts| Staff
    Admin[Administrator] -->|Manage Menu, Inventory & Users| BiryaniTrack
    BiryaniTrack -->|Sales Reports, Analytics & Audit Logs| Admin
```

### DFD Level 1 (Process Breakdown)
```mermaid
graph TD
    User[Actor: Customer/Staff/Admin] -->|1. Request| P1[Auth & RBAC Middleware]
    P1 -->|Authenticated Session| P2[Order Management Engine]
    P2 -->|Save Order Record| DB1[(Orders DB)]
    P2 -->|Trigger Recipe Deduction| P3[Inventory Automation Process]
    P3 -->|Query Ingredients| DB2[(Recipes Table)]
    P3 -->|Deduct Quantities| DB3[(Inventory Table)]
    P3 -->|Log Stock Audit| DB4[(Inventory Transactions)]
    P3 -->|Stock < Min Level| P4[Notification Alert Engine]
    P4 -->|Push Alert| DB5[(Notifications Table)]
    DB1 -->|Fetch Sales History| P5[Reporting & Analytics Engine]
    P5 -->|Render Charts & Export CSV| AdminView[Admin Dashboard]
```

---

## 4. Use Case Diagram & Specifications

```mermaid
usecaseDiagram
    actor Admin
    actor KitchenStaff as "Kitchen Staff"
    actor Customer

    Admin --> (Manage Menu & Recipe Proportions)
    Admin --> (Manage Raw Ingredients Inventory)
    Admin --> (View Sales Reports & Visual Analytics)
    Admin --> (Manage Delivery Logs & Drivers)
    Admin --> (Manage Users & Staff Accounts)

    KitchenStaff --> (View Kitchen Display Queue KDS)
    KitchenStaff --> (Update Preparation Status)
    KitchenStaff --> (View Available Kitchen Stock)

    Customer --> (Browse Biryani Specials Menu)
    Customer --> (Add Items to Cart & Checkout)
    Customer --> (Track Real-Time Order Timeline)
    Customer --> (View Order History)
```

---

## 5. UI Wireframes & Navigation Flow Map

### Navigation Flow Map
```
[Home Page (index.php)]
   │
   ├──> [Customer Menu (customer/menu.php)] ──> [Cart (customer/cart.php)] ──> [Checkout (customer/checkout.php)] ──> [Success & Track (customer/track.php)]
   │
   ├──> [Login / Register (login.php / register.php)]
   │
   ├──> [Kitchen KDS (staff/index.php)]
   │      ├──> [Order Queue (staff/orders.php)]
   │      └──> [Stock View (staff/inventory.php)]
   │
   └──> [Admin Control Dashboard (admin/index.php)]
          ├──> [Inventory Management (admin/inventory.php)]
          ├──> [Menu & Recipes (admin/menu.php)]
          ├──> [Orders Manager (admin/orders.php)]
          ├──> [Customer CRM (admin/customers.php)]
          ├──> [Reports & CSV (admin/reports.php)]
          ├──> [Visual Analytics & SDG 12 (admin/analytics.php)]
          ├──> [Delivery Logs (admin/delivery.php)]
          └──> [User Accounts (admin/users.php)]
```

---

## 6. API Documentation

### 1. Get Orders / Track Order
- **URL**: `/api/orders.php?action=list` or `/api/orders.php?action=track&order=BT-20260805-001`
- **Method**: `GET`
- **Response**:
```json
{
  "success": true,
  "data": {
    "id": 1,
    "order_number": "BT-20260805-001",
    "customer_name": "Anand Sharma",
    "total_amount": "798.00",
    "order_status": "Delivered",
    "payment_status": "Paid"
  }
}
```

### 2. Update Order Status
- **URL**: `/api/orders.php?action=update`
- **Method**: `POST`
- **Payload**: `order_id=1&status=Preparing`
- **Response**: `{"success": true}`

### 3. Fetch Real-Time Notifications
- **URL**: `/api/notifications.php`
- **Method**: `GET`
- **Response**:
```json
{
  "success": true,
  "count": 2,
  "data": [
    { "id": 1, "type": "Low Inventory", "message": "Raw ingredient Basmati Rice is low." }
  ]
}
```

---

## 7. Deployment Guide

### Deployment on Local XAMPP Server (Windows)
1. Ensure XAMPP with PHP 8.x is installed at `C:\xampp`.
2. Copy the project folder `c:\mini project` into `C:\xampp\htdocs\biryanitrack`.
3. Open XAMPP Control Panel and start **Apache** and **MySQL**.
4. Open your browser and navigate to `http://localhost/biryanitrack/` (or `http://localhost:8000/` using PHP CLI server).
5. The automatic installer script `config/database.php` will auto-create the database `biryanitrack` and populate seed data.

### Quick Start Demo Accounts
- **Admin**: `admin@biryanitrack.com` / Password: `admin123`
- **Staff (Kitchen)**: `staff@biryanitrack.com` / Password: `staff123`
- **Customer**: `customer@biryanitrack.com` / Password: `customer123`

---

## 8. Verification & Testing Plan

| Test Case ID | Feature / Module | Execution Steps | Expected Outcome | Pass/Fail |
|---|---|---|---|---|
| TC-01 | DB Auto-Install | Run `php -S localhost:8000` & load `/index.php` | Schema & seed data created automatically | PASS |
| TC-02 | User Auth & RBAC | Attempt access to `/admin/index.php` without login | Redirected to `login.php` with error | PASS |
| TC-03 | Customer Checkout | Place order for 2x Chicken Biryani | Order created; redirected to tracking timeline | PASS |
| TC-04 | Recipe Deduction | Transition order state from `Received` to `Preparing` | Basmati Rice (-0.50kg) & Chicken (-0.60kg) deducted | PASS |
| TC-05 | Low-Stock Alert | Deduct inventory stock below min threshold | Low stock alert badge & notification triggered | PASS |
| TC-06 | CSV Export | Click "Export to Excel" in Admin Reports | `.csv` file downloaded with revenue & order data | PASS |

---

## 9. User Manual

### For Administrators
1. **Dashboard**: Monitor revenue, pending orders, and low-stock alerts.
2. **Inventory**: Add ingredients, adjust stock (refill/wastage), view audit history.
3. **Menu**: Add biryani dishes, set price, toggle availability, map ingredient recipe proportions.
4. **Reports**: View daily breakdown, best-selling items, export CSV, print PDF invoices.

### For Kitchen Staff
1. Log in with staff credentials.
2. View **Kitchen Display System (KDS)** column cards.
3. Click **"Start Cooking"** to deduct stock and move order to *Preparing*.
4. Click **"Mark Order Ready"** when cooking is complete.

### For Customers
1. Open Menu page and select Biryani items.
2. Click **Add to Order**, then proceed to Checkout.
3. Enter delivery address and place order.
4. View real-time status timeline on **Track Order** page.
