# 🐠 AquaTerra – Online Aquarium & Terrarium Store

**AquaTerra** is a web-based e-commerce system for **aquarium and terrarium supplies** such as glass tanks, acrylic tanks, water care products, terrarium containers, and hardscape. Customers can browse and buy products online, while admins manage products, orders, inventory, and reports from one dashboard.

This project was made at the **Technological Institute of the Philippines – Quezon City**, S.Y. 2025–2026.

---

## ✨ Features

### 🛒 For Customers
- **Sign Up and Login** with **email verification code (2FA)**
- **Google Sign-In**
- **Guest Mode** for browsing without an account
- **Browse Products** by category and subcategory
- **Product Details** with ratings and reviews
- **Cart and Checkout** with **PayPal** payment
- **Wishlist**
- **Order History** with order actions
- **Return Requests**
- **Address Book** and **Profile Settings**
- **Notifications**
- **About** and **Contact** pages

### 🛠️ For Admins
- **Dashboard** with sales overview
- **Product Management** – add, edit, deactivate, and delete products
- **Inventory Management**
- **Order Management** – update status and **print invoices**
- **User Management** – create users and change roles
- **Reviews and Returns** approval
- **Sales Reports**
- **Content Management (CMS)** for pages and homepage banners
- **Account Settings**

---

## 🛠️ Tech Stack

| Category | Technology |
|---|---|
| Frontend | HTML, CSS, JavaScript |
| Backend | PHP (MySQLi and PDO) |
| Database | MySQL |
| Payment | PayPal (Sandbox) |
| Login | Google OAuth 2.0, Email OTP (SMTP) |
| Local Server | XAMPP (Apache + MySQL) |

---

## 📂 Project Structure

```
SIA1_AQUATERRA/
├── admin/            # Admin dashboard, products, orders, inventory, users, reports, CMS
├── auth/             # Session handling
├── config/           # Database, mail, Google OAuth, and PayPal settings
├── includes/         # Shared helpers (login, media, returns)
├── notifications/    # Notification feed
├── index.php         # Home page
├── products.php      # Product list
├── checkout.php      # Checkout and payment
└── ...               # Profile, cart, wishlist, orders, and other pages
```

---

## 🚀 How to Run (XAMPP)

1. **Install** [XAMPP](https://www.apachefriends.org/) and start **Apache** and **MySQL**.

2. **Download the project**
   Click the green **Code** button, then **Download ZIP**. Unzip it and put the folder inside `C:\xampp\htdocs\`, renamed to **`aquaterra`**.

3. **Set up the database**
   Open **phpMyAdmin** (`http://localhost/phpmyadmin`) and create a database named **`aquaterra`**, then import your database file.

4. **Add your settings**
   API keys and passwords are **not** included in this repository. Set these as environment variables on your server:

   | Variable | Used for |
   |---|---|
   | `DB_HOST`, `DB_NAME`, `DB_USER`, `DB_PASS` | Database connection |
   | `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM` | Sending verification codes |
   | `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI` | Google Sign-In |
   | `PAYPAL_CLIENT_ID`, `PAYPAL_CLIENT_SECRET` | PayPal payments |

   For local XAMPP, the database already defaults to `localhost`, user `root`, no password, and database `aquaterra`.

5. **Open the website**
   Go to **`http://localhost/aquaterra`** in your browser.
