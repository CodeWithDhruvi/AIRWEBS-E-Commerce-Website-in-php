# 🏠 AIRWEBS PROJECT - Complete File Explanation

## 📋 Overview
**AirWebs** is an **Online Air Conditioner Shopping Website** built with PHP, MySQL, HTML, CSS, and JavaScript. It allows customers to browse, add to cart, purchase AC products, and receive discount rewards through a spinner game system.

---

## 📁 FILE STRUCTURE AND EXPLANATIONS

### 🔐 **DATABASE CONNECTION**

#### `db.php`
**What it does:** Connects the website to the MySQL database.
- **Purpose:** Every page that needs database access includes this file
- **Details:** 
  - Connects to database named "airwebs" on localhost
  - Uses root username with no password (for local development)
  - If connection fails, it shows an error message

---

### 🏠 **FRONTEND PAGES (Main Website)**

#### `index.php` - **Home Page**
**What it does:** The main landing page of the website.
- **Features:**
  - Hero section with "Stay Cool, Live Comfortably" message
  - Shows discount banner (5% to 50% off)
  - Displays "New Arrivals" - all available AC products
  - Each product shows: image, name, price, and "Buy Now" button
- **How it works:** Fetches all products from database and displays them in a grid

#### `shop.php` - **Shop Page**
**What it does:** Same as index.php but with a banner image at the top.
- **Features:** Shows all products in a shop-style layout

#### `detail.php` - **Product Detail Page**
**What it does:** Shows detailed information about a single AC product.
- **Features:**
  - Product image, name, price, description
  - Stock availability indicator
  - "Add to Cart" button
  - Share buttons for social media
  - Delivery information (2 days)
- **How it works:** Gets product ID from URL, fetches product details, allows adding to cart (requires login)

#### `cart.php` - **Shopping Cart Page**
**What it does:** Shows all items the user added to their cart.
- **Features:**
  - Displays cart items with images, names, prices
  - Quantity controls (+ and - buttons)
  - Remove item button
  - Cart summary with subtotal, shipping (₹1000), and total
  - "Proceed to Checkout" button
- **How it works:** Uses AJAX to load cart data dynamically, updates quantities without page refresh

#### `checkout.php` - **Checkout & Payment Page**
**What it does:** Final step before completing purchase.
- **Features:**
  - Billing address form (name, email, phone, address, city, state, zip code)
  - Order summary with all products
  - **Wallet System:** Users can use their wallet balance to reduce total
  - Payment methods: Credit/Debit Card or UPI
  - UPI PIN required for card payments
  - UPI ID required for UPI payments
- **How it works:** 
  - Validates all form fields
  - Processes order and saves to database
  - Updates product stock
  - Deducts wallet amount if used
  - Redirects to payment success page

#### `payment_success.php` - **Payment Success Page**
**What it does:** Shows confirmation after successful payment.
- **Features:**
  - Animated green checkmark
  - "Payment Successful" message
  - Shows wallet amount used
  - "Claim Reward" button (leads to spinner game)

#### `myorder.php` - **My Orders Page**
**What it does:** Shows all orders placed by the logged-in user.
- **Features:**
  - List of all orders with product name, price, quantity, total
  - Order status
  - "Cancel Order" button (restores stock if cancelled)

#### `about.php` - **About Us Page**
**What it does:** Information about the company.
- **Features:** Mission, vision, why choose us, product types

#### `contact.php` - **Contact Us Page**
**What it does:** Contact form for customer feedback.
- **Features:** Form to submit name, email, subject, and message

#### `discount_details.php` - **Discount Information Page**
**What it does:** Explains how the discount/reward system works.
- **Features:** 
  - Explains spinner game after purchase
  - Shows discount range (5% to 50%)
  - Explains wallet system

---

### 🔑 **USER AUTHENTICATION**

#### `register.php` - **User Registration**
**What it does:** Allows new users to create an account.
- **Features:**
  - Form fields: First name, Last name, Username, Email, Password
  - Password validation (must have uppercase, lowercase, number, special character, 8+ characters)
  - Validates email format
  - Saves user to database
  - Redirects to login page after successful registration

#### `login.php` - **User Login**
**What it does:** Allows existing users to log in.
- **Features:**
  - Email and password fields
  - "Remember me" checkbox
  - Validates credentials against database
  - Creates session if login successful
  - Redirects to home page after login

#### `logout.php` - **User Logout**
**What it does:** Logs out the current user.
- **How it works:** Destroys session and redirects to home page

---

### 🛒 **CART FUNCTIONALITY FILES**

#### `fetchcartData.php` - **Fetch Cart Data (AJAX)**
**What it does:** Gets cart items from database and displays them.
- **How it works:** 
  - Receives user ID via AJAX POST
  - Joins cart table with products table
  - Returns HTML table rows with cart items
  - Used by cart.php to display items dynamically

#### `update_cq.php` - **Update Cart Quantity (AJAX)**
**What it does:** Updates the quantity of an item in the cart.
- **How it works:** 
  - Receives cart ID and new quantity
  - Updates database
  - Returns success/error message

#### `remove_item.php` - **Remove Cart Item (AJAX)**
**What it does:** Removes an item from the cart.
- **How it works:** 
  - Receives cart ID
  - Deletes item from database
  - Returns success/error message

#### `delete_cart.php`
**What it does:** (Need to check - likely clears cart after order completion)

---

### 💰 **WALLET & REWARD SYSTEM**

#### `spinner/index.php` - **Discount Spinner Game**
**What it does:** A spinning wheel game that awards discounts.
- **Features:**
  - 8 sections: 0%, 5%, 8%, 10%, 20%, 30%, 40%, 50%
  - User clicks "Spin" button
  - Wheel spins and lands on a discount percentage
  - Discount amount is calculated and saved to wallet
- **How it works:** 
  - Only accessible after successful purchase
  - Uses JavaScript to animate spinner
  - Sends discount to database via AJAX

#### `spinner/wallet_update.php` - **Update Wallet (AJAX)**
**What it does:** Saves the discount amount won to user's wallet.
- **How it works:** 
  - Receives user ID and discount amount
  - Updates or creates wallet record
  - Discount can be used in future purchases

---

### 🧾 **INVOICE & BILLING**

#### `bill.php` - **Invoice/Bill Generator**
**What it does:** Creates and displays an invoice for the purchase.
- **Features:**
  - Shows company information (AirWebs)
  - Customer details
  - Product list with quantities and prices
  - Shipping charges
  - Total amount
  - Current wallet balance
  - "Download" button to save as PDF

---

### 🎨 **UI COMPONENTS**

#### `header.php` - **Website Header**
**What it does:** Common header/navigation bar for all pages.
- **Features:**
  - Logo: "AirWebs"
  - Navigation menu: Home, About, Contact, Shop
  - Shows "My Order" and "Logout" if user is logged in
  - Shows "Login" if user is not logged in
  - Displays wallet balance
  - Shopping cart icon with item count

#### `footer.php` - **Website Footer**
**What it does:** Common footer for all pages.
- **Features:**
  - About Us section
  - Contact information
  - Quick links
  - Social media icons
  - Copyright notice

---

### 👨‍💼 **ADMIN PANEL** (Located in `/admin` folder)

#### `admin/login.php` - **Admin Login**
**What it does:** Login page for admin users.
- **Features:** Admin username and password fields

#### `admin/admin.php` - **Admin Dashboard**
**What it does:** Main admin control panel.
- **Features:**
  - Sidebar navigation
  - Dashboard statistics:
    - Total Products count
    - Total Orders count
    - Total Users count
    - Total Sales amount
    - Total Feedback count
  - Colorful cards showing each statistic

#### `admin/products.php` - **Product Management**
**What it does:** Admin can manage products (CRUD operations).
- **Features:**
  - Add new products (name, brand, price, stock, description, image)
  - View all products in a table
  - Edit existing products
  - Delete products
  - Upload product images

#### `admin/orders.php` - **Order Management**
**What it does:** Admin can view and manage customer orders.
- **Features:**
  - View all orders in a table
  - See customer details, products, payment method
  - Cancel orders

#### `admin/manage_users.php` - **User Management**
**What it does:** (Need to check - likely shows all registered users)

#### `admin/sales.php` - **Sales Report**
**What it does:** (Need to check - likely shows sales statistics)

#### `admin/feedback.php` - **Feedback Management**
**What it does:** (Need to check - likely shows customer feedback)

#### `admin/logout.php` - **Admin Logout**
**What it does:** Logs out admin user.

#### `admin/db.php` - **Admin Database Connection**
**What it does:** Same as main db.php, but in admin folder.

---

### 🗄️ **DATABASE**

#### `db/airwebs.sql` - **Database Structure**
**What it does:** SQL file containing all database tables and structure.
- **Tables:**
  1. **admin** - Admin users (admin_id, admin_name, password)
  2. **register** - Customer users (u_id, firstname, lastname, username, email, password)
  3. **products** - AC products (id, name, brand, price, stock, image, description)
  4. **cart** - Shopping cart items (cart_id, user_id, pro_id, cart_name, cart_image, cart_price, cart_quantity, cart_total)
  5. **checkout** - Completed orders (order_id, user_id, cart_id, pro_id, customer details, payment_method, etc.)
  6. **feedback** - Customer feedback (f_id, u_id, u_name, email, subject, message)
  7. **wallet** - User wallet/discount balance (id, user_id, discount, created_at, updated_at)

---

### 🎨 **STYLING FILES**

#### CSS Files:
- `style.css` - Main website styles
- `login.css` - Login page styles
- `register.css` - Registration page styles
- `shop.css` - Shop page styles
- `checkout.css` - Checkout page styles
- `contact.css` - Contact page styles
- `about.css` - About page styles
- `css/bootstrap*.css` - Bootstrap framework styles

---

### 📸 **IMAGES & ASSETS**

- Product images stored in `/uploads` folder
- Banner images (`banar.jpg`)
- Spinner images (`spinner.png`, `spinner2.png`)
- Cart empty image (`cart_empty.webp`)
- Hero section SVG (`hero_section/ac_landing.svg`)
- Product images: blue star, carrier, general, godrej, haier, hitachi, lg, lloyd, samsung, voltas, whirlpool

---

## 🔄 **HOW THE SYSTEM WORKS (Flow)**

### **User Flow:**
1. **Browse** → User visits homepage, sees products
2. **View Details** → Clicks "Buy Now", sees product details
3. **Add to Cart** → Adds product to cart (requires login)
4. **View Cart** → Reviews items, updates quantities
5. **Checkout** → Fills billing info, uses wallet (optional), selects payment
6. **Payment** → Completes payment
7. **Reward** → Spins wheel to win discount (5% to 50%)
8. **Wallet** → Discount saved to wallet for next purchase

### **Admin Flow:**
1. **Login** → Admin logs in
2. **Dashboard** → Views statistics
3. **Manage** → Adds/edits/deletes products, views orders, manages users

---

## 🔐 **SECURITY FEATURES**
- Password validation (strong passwords required)
- Email validation
- Session management (login/logout)
- SQL injection protection (using mysqli)
- Admin-only access for admin panel
- User-only access for cart/checkout

---

## 🌟 **KEY FEATURES**
✅ User Registration & Login  
✅ Product Browsing & Search  
✅ Shopping Cart  
✅ Checkout & Payment  
✅ Order Management  
✅ Wallet/Discount System  
✅ Spinner Reward Game  
✅ Invoice Generation  
✅ Admin Panel  
✅ Stock Management  
✅ User Feedback System  

---

## 📝 **TECHNOLOGIES USED**
- **Backend:** PHP
- **Database:** MySQL (MariaDB)
- **Frontend:** HTML5, CSS3, JavaScript, jQuery
- **Frameworks:** Bootstrap 4
- **Libraries:** Font Awesome (icons)

---

## 🚀 **HOW TO USE**
1. Import `db/airwebs.sql` to create database
2. Configure `db.php` with your database credentials
3. Upload files to web server (XAMPP/WAMP)
4. Access via browser
5. Register as user or login as admin (admin: dhruvi / 4033)

---

**END OF DOCUMENTATION**

