# EduSales

EduSales is an online store for school, education, and stationery products. Customers can browse the catalog, ask the Gemini-powered product assistant for product information, add products to a cart, and continue to checkout.

## Contents

- [Features](#features)
- [AI product assistant](#ai-product-assistant)
- [Checkout and online payments](#checkout-and-online-payments)
- [Technology](#technology)
- [Requirements](#requirements)
- [Installation](#installation)
- [Environment configuration](#environment-configuration)
- [Run locally](#run-locally)
- [Database and sample data](#database-and-sample-data)
- [Tests and production build](#tests-and-production-build)
- [Project structure](#project-structure)
- [Security and privacy notes](#security-and-privacy-notes)

## Features

### Customer store

- Browse products by category and search the catalog.
- View product descriptions, specifications, price, stock status, and reviews.
- Browse brands and ready-made student packages.
- Add available products to a session-based or signed-in customer cart.
- See the total number of items in the cart update as products are added.
- Continue from the cart to checkout. Customers must sign in to place an order; a guest cart is preserved when the customer logs in or registers.
- Enter delivery information first, then select Cash on Delivery or bKash Send Money.
- For bKash, send the order total to the configured store number, enter the transaction ID, and submit the order for manual verification.
- View a profile, edit account details, and review order history and order status.
- Contact the store and use the WhatsApp link configured by the administrator.

Cash on Delivery is always available. bKash Send Money is shown when `BKASH_NUMBER` is configured. Orders paid by bKash remain pending until an administrator verifies the transaction ID and updates the payment status.

### Admin panel

The authenticated admin area provides tools to manage:

- Products, categories, brands, and student packages.
- Inventory and stock.
- Orders and payment tracking.
- Customers and customer account status.
- Product reviews and review approval.
- Store social links, including WhatsApp.

## AI product assistant

The floating chat button below WhatsApp opens the product assistant. Customers can ask about a product by name, price, specifications, or availability. The assistant is instructed to answer only about store products and ordering.

The assistant:

1. Finds active catalog products related to the customer’s message.
2. Sends the message and only the matched product facts to Gemini.
3. Displays product details and links to the product page.
4. Lets the customer add an in-stock product to the cart and continue to checkout.

The chat endpoint validates input and is limited to 20 requests per minute. Gemini requests are made from the Laravel backend; the API key is never sent to the browser. If Gemini is not configured or unavailable, the chat displays an error instead of pretending to answer.

### Configure Gemini

Add a valid Gemini API key to the local `.env` file:

```dotenv
GEMINI_API_KEY=your_gemini_api_key
GEMINI_MODEL=gemini-3.5-flash-lite
```

`GEMINI_MODEL` is optional and defaults to `gemini-3.5-flash-lite`. Keep real keys out of source control and do not put them in this README. `.env` is ignored by Git; `.env.example` contains only the configuration placeholders.

## Checkout and online payments

Checkout is split into two steps: customers enter delivery details, then choose Cash on Delivery or bKash Send Money. The configured `BKASH_NUMBER` is displayed at checkout. After sending the order total, the customer enters the bKash transaction ID and submits the order. The order remains pending until an administrator checks the transaction in the bKash account and marks the payment as paid in **Admin → Payments**. The store never asks customers for a PIN or OTP.

Set the store's receiving number in the server environment:

```dotenv
BKASH_NUMBER=01913242701
```

Do not configure a number unless it is an account that can receive the selected bKash transfer type. If the value is empty, checkout hides bKash and allows Cash on Delivery only. SSLCommerz callback support remains for any older hosted-checkout orders; new checkouts use manual bKash verification.

## Technology

- PHP 8.3+
- Laravel 13
- SQLite by default; other Laravel-supported databases can be configured
- Blade views, vanilla JavaScript, and CSS
- Vite 5 for frontend development and production builds
- PHPUnit 12 for automated tests
- Google Gemini API for product-assistant replies

## Requirements

- PHP 8.3 or later with the extensions required by Laravel.
- Composer.
- Node.js and npm.
- SQLite, or another database configured in `.env`.
- A Gemini API key to use the AI product assistant.

## Installation

From the project root, run:

```bash
composer setup
```

The setup script installs PHP and JavaScript dependencies, creates `.env` from `.env.example` if needed, generates the Laravel application key, runs migrations, and builds the frontend assets.

After setup, add `GEMINI_API_KEY` to `.env` if you want to enable the product assistant. Never commit `.env` or share its secret values.

## Environment configuration

The main environment settings are:

| Variable | Purpose |
| --- | --- |
| `APP_NAME` | Application display name |
| `APP_URL` | Base URL used to generate links |
| `DB_CONNECTION` | Database driver; defaults to SQLite |
| `ADMIN_EMAIL` | Email address used for the seeded administrator |
| `WHATSAPP_NUMBER` | Default WhatsApp contact number |
| `GEMINI_API_KEY` | Secret key used by the backend Gemini client |
| `GEMINI_MODEL` | Gemini model name; defaults to `gemini-3.5-flash-lite` |
| `BKASH_NUMBER` | bKash Send Money receiving number shown during checkout |
| `SSLCOMMERZ_STORE_ID` | Legacy SSLCommerz callback-validation Store ID; not used for new checkout orders |
| `SSLCOMMERZ_STORE_PASSWORD` | Legacy SSLCommerz callback-validation password |
| `SSLCOMMERZ_SANDBOX` | Selects the legacy SSLCommerz validation endpoint |

When changing configuration in an environment with cached Laravel config, rebuild or clear the config cache as part of deployment.

## Run locally

Start the Laravel application:

```bash
php artisan serve
```

In another terminal, start Vite for frontend development:

```bash
npm run dev
```

Open the local URL printed by `artisan serve`. For a production-style asset build, run `npm run build`.

## Database and sample data

SQLite is the default database. Database schema changes are stored in `database/migrations`.

Run migrations:

```bash
php artisan migrate
```

To add the example catalog and initial admin record to a fresh database, run the seeder once:

```bash
php artisan db:seed
```

The seeder creates sample categories, a brand, products, a student package, and an admin account using `ADMIN_EMAIL`. The admin password is randomly generated; there is no default password in this README.

## Tests and production build

Run the PHPUnit suite:

```bash
php artisan test --compact
```

Build the frontend assets:

```bash
npm run build
```

Format modified PHP files with Laravel Pint:

```bash
vendor/bin/pint --dirty --format agent
```

## Project structure

| Path | Purpose |
| --- | --- |
| `app/Http/Controllers` | Store, admin, authentication, cart, and assistant request handling |
| `app/Models` | Products, categories, brands, carts, users, orders, reviews, and packages |
| `database/migrations` | Database schema |
| `database/seeders` | Example catalog and initial administrator |
| `resources/views/store` | Customer-facing storefront and checkout pages |
| `resources/views/admin` | Admin dashboard and management pages |
| `resources/css` | Store and admin styles |
| `resources/js` | Search, chat, and other browser interactions |
| `routes/web.php` | Web routes |
| `tests/Feature` | HTTP and application behavior tests |

## Security and privacy notes

- Keep `.env` private. Configure secrets through the environment, not in source files or frontend code.
- Chat messages and the matched public product information are sent to Google Gemini to generate an answer. Do not enter passwords, payment details, or other sensitive personal information into the assistant.
- Product text and assistant replies are rendered as text, not trusted HTML.
- Checkout and order confirmation require an authenticated customer.
- Cart additions reject inactive and out-of-stock products.
