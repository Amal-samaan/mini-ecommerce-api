 Mini E-Commerce API Documentat

http://localhost/mini-ecommerce-api


 -Authentication

Cart endpoints require a valid JWT token.

Add the following header to authenticated requests:

Authorization: Bearer YOUR_JWT_TOKEN

 **Categories

 Get All Categories
 Method: GET
 Endpoint:`/api/categories/index.php`
 Authentication: Not required
 Returns all categries.

Create Category:
Method: POST
Endpoint: /api/admin/categories/create.php
Authenication: Admin only

Request body:
{
  "name": "Electronics",
  "slug": "electronics"
}

 Delete Category:
 Method: DELETE
 Endpoint: /api/admin/categories/delete.php?id={category_id}
 Authentication: Admin only
 -Deletes a category by its ID

Update Category:
Method: PATCH
Endpoint: /api/admin/categories/update.php?id={category_id}
Authentication: Admin only

Request body:
{
  "name": "Home Appliances",
  "slug": "home-appliances"
}
At least one field must be provided.
Both name and slug must be unique

**Shopping Cart

All cart endpoints require authentication.

Get Cart:
Method: GET
Endpoint: `/api/cart/index.php`
Authentication: Required

Returns the authenticated user's cart items and total.

Add or Update Cart Item:
Method: PUT
Endpoint: `/api/cart/update.php`
Authentication: Required
Content-Type: `application/json`

Request body:
{
  "product_id": 2,
  "quantity": 1
}

The endpoint checks product availability and stock before adding or updating the cart item.

Delete Cart Item:
Method: DELETE
Endpoint: `/api/cart/delete.php?product_id=2`
Authentication: Required

Deletes the specified product from the authenticated user's cart.

**Register
Method: POST
Endpoint: /api/auth/register.php
Description: Register a new user.

**Login
Method: POST
Endpoint: /api/auth/login.php
Description: Login and receive a JWT token

**Products

Get Products:
Method: GET
Endpoint: /api/products/index.php
Description: Retrieve products with pagination and filtering.

Create Product:
Method: POST
Endpoint: /api/products/create.php
Authentication: Admin only

Update Product:
Method: PUT
Endpoint: /api/products/update.php
Authentication: Admin only

Delete Product:
Method: DELETE
Endpoint: /api/products/delete.php
Authentication: Admin only

**Orders

Create Order:
Method: POST
Endpoint: /api/orders/create.php
Authentication: Required
Description: Create an order, calculate discounts, and validate stock.

My Orders:
Method: GET
Endpoint: /api/orders/my_orders.php
Authentication: Required

Order Details:
Method: GET
Endpoint: /api/orders/details.php
Authentication: Required

Cancel Order:
Method: PATCH
Endpoint: /api/orders/cancel.php
Authentication: Required
Description: Cancel pending orders and restore product stock.

Admin Orders:
Method: GET
Endpoint: /api/admin/orders.php
Authentication: Admin only

Update Order Status:
Method: PATCH
Endpoint: /api/admin/update_orders_status.php
Authentication: Admin only

**Additional Features
JWT authentication.
Role-based access control.
Coupon discounts.
Idempotency-Key to prevent duplicate orders.
Order status history.
Stock management.
Database transactions.

**Coupons
All coupon management endpoints require Admin authentication.

Get All Coupons:
Method: GET
Endpoint: /api/admin/coupons/index.php
Authentication: Admin only

Returns all coupons.

Create Coupon:
Method: POST
Endpoint: /api/admin/coupons/index.php
Authentication: Admin only
Content-Type: application/json

Request body:
{
  "code": "WELCOME10",
  "type": "percentage",
  "value": 15,
  "min_order_total": 100,
  "starts_at": "2026-11-25 00:00:00",
  "ends_at": "2027-12-31 23:59:59"
}
Creates a new coupon.

Supported coupon types:
fixed
percentage

Coupon codes must be unique. Percentage discounts cannot exceed 100%.

Update Coupon:
Method: PATCH
Endpoint: /api/admin/coupons/update.php?id={coupon_id}
Authentication: Admin only
Content-Type: application/json

Request Body Example:
{
  "code": "WELCOME15",
  "type": "percentage",
  "value": 20,
  "min_order_total": 150,
  "is_active": 1
}

Supported Fields:
code
type (fixed or percentage)
value
min_order_total
starts_at
ends_at
is_active (0 or 1)

At least one field must be provided 



