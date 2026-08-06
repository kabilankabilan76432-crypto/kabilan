-- BiryaniTrack Initial Seed Data

-- Insert Roles
INSERT INTO roles (id, role_name) VALUES 
(1, 'Admin'), 
(2, 'Staff'), 
(3, 'Customer')
ON DUPLICATE KEY UPDATE role_name=VALUES(role_name);

-- Insert Demo Users (Password: admin123, staff123, customer123)
-- Passwords hashed using password_hash('xxx', PASSWORD_DEFAULT)
INSERT INTO users (id, name, email, password, role, phone, address) VALUES
(1, 'Restaurant Administrator', 'admin@biryanitrack.com', '$2y$10$eE0m9C1X1QzG.V7R/6qX/eDkQv0P9xQ5qKq9R5/7YyG5c6Z3F5g2K', 'admin', '9876543210', 'BiryaniTrack Central Kitchen, Jubilee Hills, Hyderabad'),
(2, 'Kitchen Master Chef', 'staff@biryanitrack.com', '$2y$10$eE0m9C1X1QzG.V7R/6qX/eDkQv0P9xQ5qKq9R5/7YyG5c6Z3F5g2K', 'staff', '9876543211', 'Main Kitchen Counter'),
(3, 'Anand Sharma', 'customer@biryanitrack.com', '$2y$10$eE0m9C1X1QzG.V7R/6qX/eDkQv0P9xQ5qKq9R5/7YyG5c6Z3F5g2K', 'customer', '9876543212', 'Plot 42, Hitech City, Hyderabad')
ON DUPLICATE KEY UPDATE email=VALUES(email);

-- Insert Customer Profile
INSERT INTO customers (id, user_id, phone, address, total_purchases, last_order_date) VALUES
(1, 3, '9876543212', 'Plot 42, Hitech City, Hyderabad', 1450.00, '2026-08-05 19:30:00')
ON DUPLICATE KEY UPDATE phone=VALUES(phone);

-- Insert Inventory Items (Ingredients)
INSERT INTO inventory (id, item_name, current_stock, min_stock_level, unit_of_measure, cost_per_unit) VALUES
(1, 'Aged Basmati Rice', 120.50, 25.00, 'kg', 110.00),
(2, 'Fresh Tender Chicken', 45.00, 15.00, 'kg', 220.00),
(3, 'Quality Goat Mutton', 18.00, 10.00, 'kg', 750.00),
(4, 'Fresh Paneer Cubes', 8.50, 5.00, 'kg', 340.00),
(5, 'Pure Desi Ghee', 14.00, 4.00, 'L', 650.00),
(6, 'Refined Sunflower Oil', 35.00, 10.00, 'L', 140.00),
(7, 'Special Biryani Masala Spices', 6.20, 2.00, 'kg', 450.00),
(8, 'Red Onions (Crispy Fried)', 28.00, 8.00, 'kg', 60.00),
(9, 'Fresh Yogurt / Curd', 22.00, 5.00, 'kg', 50.00),
(10, 'Saffron & Kewra Essence', 2.10, 0.50, 'L', 1200.00)
ON DUPLICATE KEY UPDATE item_name=VALUES(item_name);

-- Insert Menu Items (Biryani Specials & Sides)
INSERT INTO menu_items (id, name, category, price, description, image_url, is_available, status) VALUES
(1, 'Hyderabadi Chicken Dum Biryani', 'Biryani', 380.00, 'Authentic slow-cooked marinated chicken layered with fragrant basmati rice, saffron, and fried onions.', 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=600&q=80', 1, 'active'),
(2, 'Royal Mutton Dum Biryani', 'Biryani', 490.00, 'Succulent mutton cuts infused with secret aromatic spices, dum-cooked to perfection in sealed clay pot.', 'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?auto=format&fit=crop&w=600&q=80', 1, 'active'),
(3, 'Special Shahi Paneer Biryani', 'Biryani', 340.00, 'Rich paneer cubes marinated in yogurt and spices layered with saffron basmati rice.', 'https://images.unsplash.com/photo-1642821373181-696a54913e93?auto=format&fit=crop&w=600&q=80', 1, 'active'),
(4, 'Egg Dum Biryani', 'Biryani', 290.00, 'Boiled eggs simmered in rich gravy sauce and baked into fragrant dum rice.', 'https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=600&q=80', 1, 'active'),
(5, 'Mirchi Ka Salan (Side)', 'Sides', 90.00, 'Traditional Hyderabadi peanut and sesame tangy green chili curry.', 'https://images.unsplash.com/photo-1601050690597-df0568f70950?auto=format&fit=crop&w=600&q=80', 1, 'active'),
(6, 'Double Ka Meetha (Dessert)', 'Desserts', 120.00, 'Crispy fried bread pudding soaked in saffron cardamom milk and topped with pistachios.', 'https://images.unsplash.com/photo-1551024709-8f23befc6f87?auto=format&fit=crop&w=600&q=80', 1, 'active')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Insert Recipe Proportions (Ingredient deduction map per 1 unit of menu item)
INSERT INTO recipes (menu_item_id, inventory_id, quantity_required) VALUES
-- Hyderabadi Chicken Dum Biryani (Item 1)
(1, 1, 0.25), -- 0.25 kg Basmati Rice
(1, 2, 0.30), -- 0.30 kg Chicken
(1, 5, 0.03), -- 0.03 L Ghee
(1, 7, 0.02), -- 0.02 kg Masala
(1, 8, 0.05), -- 0.05 kg Fried Onions

-- Royal Mutton Dum Biryani (Item 2)
(2, 1, 0.25), -- 0.25 kg Basmati Rice
(2, 3, 0.30), -- 0.30 kg Mutton
(2, 5, 0.04), -- 0.04 L Ghee
(2, 7, 0.025),-- 0.025 kg Masala
(2, 8, 0.05), -- 0.05 kg Fried Onions

-- Special Shahi Paneer Biryani (Item 3)
(3, 1, 0.25), -- 0.25 kg Basmati Rice
(3, 4, 0.20), -- 0.20 kg Paneer
(3, 5, 0.02), -- 0.02 L Ghee
(3, 7, 0.015),-- 0.015 kg Masala

-- Egg Dum Biryani (Item 4)
(4, 1, 0.25), -- 0.25 kg Basmati Rice
(4, 6, 0.03), -- 0.03 L Oil
(4, 7, 0.015);-- 0.015 kg Masala

-- Sample Orders
INSERT INTO orders (id, order_number, customer_id, customer_name, customer_phone, delivery_address, subtotal, tax_amount, total_amount, order_status, payment_status, payment_method, created_at) VALUES
(1, 'BT-20260805-001', 1, 'Anand Sharma', '9876543212', 'Plot 42, Hitech City, Hyderabad', 760.00, 38.00, 798.00, 'Delivered', 'Paid', 'UPI Payment', '2026-08-05 14:20:00'),
(2, 'BT-20260805-002', 1, 'Anand Sharma', '9876543212', 'Plot 42, Hitech City, Hyderabad', 490.00, 24.50, 514.50, 'Preparing', 'Paid', 'Card Payment', '2026-08-05 19:30:00'),
(3, 'BT-20260805-003', NULL, 'Priya Patel', '9988776655', 'Flat 301, Madhapur, Hyderabad', 340.00, 17.00, 357.00, 'Received', 'Pending', 'Cash on Delivery', '2026-08-05 20:05:00')
ON DUPLICATE KEY UPDATE order_number=VALUES(order_number);

-- Sample Order Items
INSERT INTO order_items (order_id, menu_item_id, item_name, quantity, unit_price, subtotal) VALUES
(1, 1, 'Hyderabadi Chicken Dum Biryani', 2, 380.00, 760.00),
(2, 2, 'Royal Mutton Dum Biryani', 1, 490.00, 490.00),
(3, 3, 'Special Shahi Paneer Biryani', 1, 340.00, 340.00);

-- Sample Inventory Transactions Log
INSERT INTO inventory_transactions (inventory_id, transaction_type, quantity, previous_stock, new_stock, reference_order_no, notes) VALUES
(1, 'Deduct', 0.50, 121.00, 120.50, 'BT-20260805-001', 'Auto recipe deduction for Order BT-20260805-001'),
(2, 'Deduct', 0.60, 45.60, 45.00, 'BT-20260805-001', 'Auto recipe deduction for Order BT-20260805-001'),
(1, 'Refill', 50.00, 71.00, 121.00, NULL, 'Supplier delivery restock Basmati Rice');

-- Sample Delivery Logs
INSERT INTO delivery_logs (order_id, driver_name, delivery_status, notes) VALUES
(1, 'Ramesh Kumar (Rider #12)', 'Delivered', 'Delivered at front door'),
(2, 'Suresh Verma (Rider #05)', 'Assigned', 'In kitchen waiting pickup'),
(3, 'Unassigned', 'Pending', 'Awaiting kitchen preparation');

-- Sample Notifications
INSERT INTO notifications (type, message, is_read, created_at) VALUES
('New Order', 'New Order BT-20260805-003 received from Priya Patel (Total: ₹357.00)', 0, '2026-08-05 20:05:00'),
('Low Inventory', 'Warning: Mutton stock (18.00 kg) is approaching minimum threshold level (10.00 kg).', 0, '2026-08-05 19:35:00');

-- Activity Log
INSERT INTO activity_logs (user_name, action, details, ip_address) VALUES
('System', 'Database Seeded', 'Initial system seeding completed successfully.', '127.00.0.1');
