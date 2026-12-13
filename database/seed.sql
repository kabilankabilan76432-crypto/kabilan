-- Royal Biryani Palace (BiryaniTrack) Initial Seed Data

-- Insert Roles
INSERT INTO roles (id, role_name) VALUES 
(1, 'Admin'), 
(2, 'Staff'), 
(3, 'Customer')
ON DUPLICATE KEY UPDATE role_name=VALUES(role_name);

-- Insert Demo Users (Passwords upgraded on bootstrap to valid password_hash() for admin123, staff123, customer123)
INSERT INTO users (id, name, email, password, role, phone, address) VALUES
(1, 'Restaurant Administrator', 'admin@biryanitrack.com', '$2y$10$eE0m9C1X1QzG.V7R/6qX/eDkQv0P9xQ5qKq9R5/7YyG5c6Z3F5g2K', 'admin', '9876543210', 'Royal Biryani Palace Central Kitchen, Jubilee Hills, Hyderabad'),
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

-- Insert Menu Items across all 8 required categories
INSERT INTO menu_items (id, name, category, price, description, image_url, is_available, is_bestseller, is_todays_special, rating, status) VALUES
(1, 'Hyderabadi Chicken Dum Biryani', 'Chicken Biryani', 380.00, 'Authentic slow-cooked marinated chicken layered with fragrant aged basmati rice, saffron, mint, and golden fried onions. Served with Mirchi Ka Salan & Raita.', 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=700&q=80', 1, 1, 1, 4.9, 'active'),
(2, 'Royal Mutton Dum Biryani', 'Mutton Biryani', 490.00, 'Succulent goat mutton cuts infused with 24 secret aromatic spices, dum-cooked to perfection in a sealed handi pot.', 'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.9, 'active'),
(3, 'Special Shahi Paneer Biryani', 'Veg Biryani', 340.00, 'Rich malai paneer cubes marinated in yogurt and saffron spices, layered with long-grain basmati rice and roasted cashews.', 'https://images.unsplash.com/photo-1642821373181-696a54913e93?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.7, 'active'),
(4, 'Masala Egg Dum Biryani', 'Egg Biryani', 290.00, 'Farm-fresh boiled eggs simmered in rich caramelized onion masala and baked into fragrant saffron dum rice.', 'https://images.unsplash.com/photo-1589301760014-d929f3979dbc?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.6, 'active'),
(5, 'Chicken 65 Crispy Starters', 'Starters', 260.00, 'Crispy spiced boneless chicken tossed with curry leaves, green chillies, and tangy garlic glaze.', 'https://images.unsplash.com/photo-1610057099443-fde8c4d50f91?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.8, 'active'),
(6, 'Double Ka Meetha & Rose Falooda', 'Drinks and Desserts', 140.00, 'Traditional Hyderabadi saffron bread pudding served alongside chilled royal rose milk falooda.', 'https://images.unsplash.com/photo-1551024709-8f23befc6f87?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.8, 'active'),
(7, 'Zafrani Chicken Boneless Biryani', 'Chicken Biryani', 430.00, 'Juicy boneless chicken tikka pieces layered with Kashmiri saffron rice, desi ghee, and roasted cashews.', 'https://images.unsplash.com/photo-1589302168068-964664d93dc0?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.8, 'active'),
(8, 'Nalli Gosht Mutton Biryani', 'Mutton Biryani', 560.00, 'Slow-braised lamb shank cooked in bone-marrow jus and dum-sealed with aromatic basmati rice.', 'https://images.unsplash.com/photo-1631515243349-e0cb75fb8d3a?auto=format&fit=crop&w=700&q=80', 1, 0, 1, 4.9, 'active'),
(9, 'Malabar Beef Dum Biryani', 'Beef Biryani', 420.00, 'Tender slow-cooked beef chunks marinated in Malabar black pepper, shallots, and ghee, layered with short-grain khaima rice.', 'https://images.unsplash.com/photo-1603894584373-5ac82b2ae398?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.7, 'active'),
(10, 'Subz Zafrani Veg Dum Biryani', 'Veg Biryani', 280.00, 'Garden-fresh seasonal vegetables, baby potatoes, and mint layered in saffron-kissed dum rice.', 'https://images.unsplash.com/photo-1596797038530-2c107229654b?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.6, 'active'),
(11, 'Family Chicken Bucket Biryani (Serves 4-5)', 'Bucket Biryani', 1299.00, 'Party-size sealed bucket loaded with Hyderabadi Chicken Dum Biryani, 4 boiled eggs, Chicken 65 starter, Salan & Raita.', 'https://images.unsplash.com/photo-1563379091339-03b21ab4a4f8?auto=format&fit=crop&w=700&q=80', 1, 1, 0, 4.9, 'active'),
(12, 'Royal Mutton Bucket Biryani (Serves 4-5)', 'Bucket Biryani', 1699.00, 'Grand celebration bucket of Royal Mutton Dum Biryani with 4 boiled eggs, Double Ka Meetha, Salan & Raita.', 'https://images.unsplash.com/photo-1633945274405-b6c8069047b0?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.9, 'active'),
(13, 'Tandoori Paneer Tikka', 'Starters', 240.00, 'Char-grilled cottage cheese skewers marinated in hung curd, Kashmiri chilli, and roasted ajwain.', 'https://images.unsplash.com/photo-1567188040759-fb8a883dc6d8?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.7, 'active'),
(14, 'Sweet Mango Lassi & Mint Chaas', 'Drinks and Desserts', 90.00, 'Creamy Alphonso mango yogurt lassi topped with crushed pistachios and saffron strands.', 'https://images.unsplash.com/photo-1527661591475-527312dd65f5?auto=format&fit=crop&w=700&q=80', 1, 0, 0, 4.8, 'active')
ON DUPLICATE KEY UPDATE name=VALUES(name);

-- Insert Recipe Proportions
INSERT INTO recipes (menu_item_id, inventory_id, quantity_required) VALUES
(1, 1, 0.25), (1, 2, 0.30), (1, 5, 0.03), (1, 7, 0.02), (1, 8, 0.05),
(2, 1, 0.25), (2, 3, 0.30), (2, 5, 0.04), (2, 7, 0.025), (2, 8, 0.05),
(3, 1, 0.25), (3, 4, 0.20), (3, 5, 0.02), (3, 7, 0.015),
(4, 1, 0.25), (4, 6, 0.03), (4, 7, 0.015);

-- Insert Special Offers & Discount Coupons
INSERT INTO offers (id, code, title, description, discount_type, discount_value, min_order_amount, max_discount, valid_until, is_active, is_featured) VALUES
(1, 'WELCOME50', 'Flat ₹50 Off First Order', 'Get ₹50 instant discount on all biryani orders above ₹299.', 'flat', 50.00, 299.00, 50.00, '2027-12-31', 1, 1),
(2, 'BIRYANI20', 'Royal Feast 20% Off', 'Enjoy 20% off (up to ₹150) on orders of ₹499 or more.', 'percent', 20.00, 499.00, 150.00, '2027-12-31', 1, 1),
(3, 'BUCKET150', 'Bucket Party ₹150 Off', 'Save ₹150 on Bucket Biryani & Family Combo orders above ₹999.', 'flat', 150.00, 999.00, 150.00, '2027-12-31', 1, 1)
ON DUPLICATE KEY UPDATE code=VALUES(code);

-- Insert Customer Reviews
INSERT INTO reviews (id, user_id, customer_name, dish_name, rating, comment, is_approved) VALUES
(1, 3, 'Anand Sharma', 'Hyderabadi Chicken Dum Biryani', 5, 'The saffron aroma when you open the handi is unforgettable! Long fluffy basmati grains and super tender chicken.', 1),
(2, NULL, 'Priya Reddy', 'Royal Mutton Dum Biryani', 5, 'Delivered piping hot within 30 minutes. Easily the most authentic Hyderabadi mutton biryani in town.', 1),
(3, NULL, 'Karthik Nair', 'Family Chicken Bucket Biryani', 5, 'Ordered the bucket for our weekend family get-together. Huge portions, great salan, and saved ₹150 with BUCKET150!', 1),
(4, NULL, 'Sneha Verma', 'Special Shahi Paneer Biryani', 4, 'Finally a veg biryani with real dum flavor and generous paneer cubes. Love the live GPay checkout and tracking.', 1)
ON DUPLICATE KEY UPDATE customer_name=VALUES(customer_name);

-- Sample Orders (using the 5 core order statuses)
INSERT INTO orders (id, order_number, customer_id, customer_name, customer_phone, customer_email, delivery_address, subtotal, discount_amount, coupon_code, tax_amount, delivery_charge, total_amount, order_status, payment_status, payment_method, payment_ref, created_at) VALUES
(1, 'BT-20260805-001', 3, 'Anand Sharma', '9876543212', 'customer@biryanitrack.com', 'Plot 42, Hitech City, Hyderabad', 760.00, 0.00, NULL, 38.00, 0.00, 798.00, 'Delivered', 'Paid', 'Google Pay (GPay / UPI)', 'UTR429812340011', '2026-08-05 14:20:00'),
(2, 'BT-20260805-002', 3, 'Anand Sharma', '9876543212', 'customer@biryanitrack.com', 'Plot 42, Hitech City, Hyderabad', 490.00, 0.00, NULL, 24.50, 40.00, 554.50, 'Preparing Food', 'Paid', 'Other UPI Apps', 'UTR429812340088', '2026-08-05 19:30:00'),
(3, 'BT-20260805-003', NULL, 'Priya Patel', '9988776655', 'priya@example.com', 'Flat 301, Madhapur, Hyderabad', 340.00, 0.00, NULL, 17.00, 40.00, 397.00, 'Order Placed', 'Pending', 'Cash on Delivery', NULL, '2026-08-05 20:05:00')
ON DUPLICATE KEY UPDATE order_number=VALUES(order_number);

-- Sample Order Items
INSERT INTO order_items (order_id, menu_item_id, item_name, quantity, unit_price, subtotal) VALUES
(1, 1, 'Hyderabadi Chicken Dum Biryani', 2, 380.00, 760.00),
(2, 2, 'Royal Mutton Dum Biryani', 1, 490.00, 490.00),
(3, 3, 'Special Shahi Paneer Biryani', 1, 340.00, 340.00);

-- Sample Payments
INSERT INTO payments (id, order_id, transaction_id, gateway_order_id, payment_method, upi_app, upi_vpa, amount, status, verified_at, created_at) VALUES
(1, 1, 'UTR429812340011', 'GW-20260805-001', 'Google Pay (GPay / UPI)', 'Google Pay', 'anand@okicici', 798.00, 'Completed', '2026-08-05 14:20:10', '2026-08-05 14:20:00'),
(2, 2, 'UTR429812340088', 'GW-20260805-002', 'Other UPI Apps', 'PhonePe', 'anand@ybl', 554.50, 'Completed', '2026-08-05 19:30:12', '2026-08-05 19:30:00')
ON DUPLICATE KEY UPDATE transaction_id=VALUES(transaction_id);

-- Sample Inventory Transactions Log
INSERT INTO inventory_transactions (inventory_id, transaction_type, quantity, previous_stock, new_stock, reference_order_no, notes) VALUES
(1, 'Deduct', 0.50, 121.00, 120.50, 'BT-20260805-001', 'Auto recipe deduction for Order BT-20260805-001'),
(2, 'Deduct', 0.60, 45.60, 45.00, 'BT-20260805-001', 'Auto recipe deduction for Order BT-20260805-001'),
(1, 'Refill', 50.00, 71.00, 121.00, NULL, 'Supplier delivery restock Basmati Rice');

-- Sample Delivery Logs
INSERT INTO delivery_logs (order_id, driver_name, delivery_status, notes) VALUES
(1, 'Ramesh Kumar (Rider #12)', 'Delivered', 'Delivered at front door'),
(2, 'Suresh Verma (Rider #05)', 'Assigned', 'In kitchen waiting pickup'),
(3, 'Unassigned', 'Pending', 'Awaiting acceptance');

-- Sample Notifications
INSERT INTO notifications (user_id, order_number, type, title, message, is_read, created_at) VALUES
(1, 'BT-20260805-003', 'New Order', 'New Order Received', 'New Order BT-20260805-003 received from Priya Patel (Total: ₹397.00)', 0, '2026-08-05 20:05:00'),
(1, NULL, 'Low Inventory', 'Low Ingredient Stock', 'Warning: Mutton stock (18.00 kg) is approaching minimum threshold level (10.00 kg).', 0, '2026-08-05 19:35:00'),
(3, 'BT-20260805-002', 'Order Update', 'Preparing Your Biryani', 'Order BT-20260805-002 is now being freshly prepared by our master chefs.', 0, '2026-08-05 19:32:00');

-- Activity Log
INSERT INTO activity_logs (user_name, action, details, ip_address) VALUES
('System', 'Database Seeded', 'Initial system seeding completed successfully.', '127.0.0.1');
