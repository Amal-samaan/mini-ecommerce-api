Mini E-Commerce API

About the Project:

This project is a simple E-Commerce API developed using PHP and MySQL.

The project allows users to register and log in, view products, and create orders. It also has an admin role that can manage products and update order statuses.

Technologies Used:

PHP
MySQL
MariaDB
Docker
Docker Compose
Composer
Firebase JWT

I chose PHP because I am learning backend development using PHP. I used MySQL to store users, products, and orders data. I also used Docker to run the project and its database in separate containers.

*Project Features

Authentication

Register a new user.
Login using email and password.
Use JWT token for authentication.

Products

View all products.
View one product by ID.
Add a new product.
Update product information.
Delete a product.

Categories

 View all categories.
 Create a new category (Admin only).
 Update a category (Admin only).
 Delete a category (Admin only).

Shopping Cart

View the logged-in user's cart.
Update product quantities in the cart.
Delete products from the cart.
Check product availability and stock.

Coupons

View available coupons.
Update coupon information as an admin.

Orders

Create a new order.
View my orders.
View all orders as an admin.
Update order status as an admin.
View order details.
Cancel a pending order.
Apply coupons when creating orders.
Calculate subtotal, discount, and total price.
Validate product stock before creating an order.
Restore product stock when a pending order is cancelled.
Track order status changes using order status history.
Prevent duplicate order creation using Idempotency-Key

How to Run the Project

This project can be run using Docker and Docker Compose.

Install Docker Desktop and make sure it is running.
Open the project folder in VS Code.
Open the terminal inside the project folder.
Run this command to build and start the containers:

docker compose up --build -d

After the containers start, open the project using this link:

http://localhost:8080

Stop the Project:

To stop the containers, run:
docker compose down
The database data is stored in a Docker volume named db_data.

API Testing:

I used REST Client in VS Code to test the API requests and check the responses.

Additional API Features

Pagination and product filtering.
Search products.
Role-based access control for admin operations.
Database transactions for order operations.
Order status transition validation.

*API Endpoints

Authentication:
POST /api/auth/register — Register a new user.
POST /api/auth/login — Login.

Products:
- GET '/api/products/list.php' — Get all products.
- GET '/api/products/{id}' — Get one product by ID.
- POST '/api/products/create.php' — Add a new product.
- PUT / PATCH '/api/products/{id}' — Update product information.
- DELETE '/api/products/{id}' — Delete a product

Categories:

GET /api/categories/index.php — Get all categories.
POST /api/admin/categories/create.php — Create a category (Admin only).
PUT /api/admin/categories/update.php — Update a category (Admin only).
DELETE /api/admin/categories/delete.php — Delete a category (Admin only).

Shopping Cart:
GET /api/cart/index.php — View the user's cart.
PUT /api/cart/update.php — Update cart item quantity.
DELETE /api/cart/delete.php?product_id={id} — Delete a cart item.

Coupons:

GET /api/admin/coupons/index.php — View coupons.
PUT /api/admin/coupons/update.php — Update a coupon (Admin only)

Orders:
POST /api/orders/create.php — Create a new order.
GET /api/orders/my_orders.php — Get the logged-in user's orders.
GET /api/orders/details.php?id={id} — Get order details.
PATCH /api/orders/cancel.php — Cancel an order.
GET /api/admin/orders.php — Get all orders (Admin only).
PATCH /api/admin/orders/{id}/status — Update order status (Admin only)

Authentication Token

Some API endpoints require authentication.
After logging in, the user receives a JWT token.
The token must be sent in the Authorization header:

Authorization: Bearer YOUR_TOKEN

Admin endpoints require a token belonging to an admin user.

