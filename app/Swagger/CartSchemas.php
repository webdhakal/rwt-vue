<?php

namespace App\Swagger;

use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 *     schema="AddToCartRequest",
 *     type="object",
 *     title="Add to Cart Request",
 *     description="Request body for adding products to cart",
 *     required={"product_id", "quantity"},
 *     @OA\Property(
 *         property="product_id",
 *         type="integer",
 *         minimum=1,
 *         description="ID of the product to add to cart",
 *         example=7
 *     ),
 *     @OA\Property(
 *         property="quantity",
 *         type="integer",
 *         minimum=1,
 *         maximum=99,
 *         description="Quantity of the product to add",
 *         example=2
 *     ),
 *     @OA\Property(
 *         property="cart_token",
 *         type="string",
 *         description="Cart token for guest users (optional for authenticated users)",
 *         example="a1b2c3d4e5f6789012345678901234567890abcdef1234567890abcdef123456"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="UpdateCartRequest",
 *     type="object",
 *     title="Update Cart Request",
 *     description="Request body for updating cart item quantity",
 *     required={"product_id", "quantity"},
 *     @OA\Property(
 *         property="product_id",
 *         type="integer",
 *         minimum=1,
 *         description="ID of the product to update",
 *         example=7
 *     ),
 *     @OA\Property(
 *         property="quantity",
 *         type="integer",
 *         minimum=0,
 *         maximum=99,
 *         description="New quantity (set to 0 to remove item)",
 *         example=3
 *     ),
 *     @OA\Property(
 *         property="cart_token",
 *         type="string",
 *         description="Cart token for guest users (optional for authenticated users)",
 *         example="a1b2c3d4e5f6789012345678901234567890abcdef1234567890abcdef123456"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="MergeCartRequest",
 *     type="object",
 *     title="Merge Cart Request",
 *     description="Request body for merging guest cart with user cart",
 *     required={"guest_cart_token"},
 *     @OA\Property(
 *         property="guest_cart_token",
 *         type="string",
 *         description="Token of the guest cart to merge",
 *         example="a1b2c3d4e5f6789012345678901234567890abcdef1234567890abcdef123456"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CartTotals",
 *     type="object",
 *     title="Cart Totals",
 *     description="Cart calculation totals and summary information",
 *     @OA\Property(
 *         property="subtotal",
 *         type="number",
 *         format="float",
 *         description="Sum of all item totals before tax and discount",
 *         example=1500.00
 *     ),
 *     @OA\Property(
 *         property="tax_amount",
 *         type="number",
 *         format="float",
 *         description="Total tax amount applied",
 *         example=0.00
 *     ),
 *     @OA\Property(
 *         property="discount_amount",
 *         type="number",
 *         format="float",
 *         description="Total discount amount applied",
 *         example=0.00
 *     ),
 *     @OA\Property(
 *         property="total_amount",
 *         type="number",
 *         format="float",
 *         description="Final total amount (subtotal + tax - discount)",
 *         example=1500.00
 *     ),
 *     @OA\Property(
 *         property="total_quantity",
 *         type="integer",
 *         description="Total number of items in cart (sum of all quantities)",
 *         example=5
 *     ),
 *     @OA\Property(
 *         property="total_items",
 *         type="integer",
 *         description="Number of unique products in cart",
 *         example=2
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CartItemProduct",
 *     type="object",
 *     title="Cart Item Product Details",
 *     description="Product information within cart item",
 *     @OA\Property(property="id", type="integer", description="Product ID", example=7),
 *     @OA\Property(property="name", type="string", description="Product name", example="Test Product"),
 *     @OA\Property(property="slug", type="string", description="Product slug", example="test-product"),
 *     @OA\Property(
 *         property="image",
 *         type="string",
 *         nullable=true,
 *         description="Product image URL (will fallback to parent product image if variant has no image)",
 *         example="https://example.com/products/test-product.jpg"
 *     ),
 *     @OA\Property(
 *         property="current_price",
 *         type="number",
 *         format="float",
 *         description="Current selling price",
 *         example=500.00
 *     ),
 *     @OA\Property(
 *         property="sku",
 *         type="string",
 *         nullable=true,
 *         description="Product SKU",
 *         example="TEST-001"
 *     ),
 *     @OA\Property(property="stock", type="integer", description="Available stock", example=10),
 *     @OA\Property(
 *         property="is_available",
 *         type="boolean",
 *         description="Whether product is available for purchase",
 *         example=true
 *     ),
 *     @OA\Property(
 *         property="is_variant",
 *         type="boolean",
 *         description="Whether this product is a variant of a parent product",
 *         example=true
 *     ),
 *     @OA\Property(
 *         property="parent_id",
 *         type="integer",
 *         nullable=true,
 *         description="Parent product ID if this is a variant",
 *         example=5
 *     ),
 *     @OA\Property(
 *         property="parent_name",
 *         type="string",
 *         nullable=true,
 *         description="Parent product name if this is a variant",
 *         example="Parent Product Name"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CartItemResponse",
 *     type="object",
 *     title="Cart Item Response",
 *     description="Cart item with complete product details and pricing information",
 *     @OA\Property(property="id", type="integer", description="Cart item ID", example=1),
 *     @OA\Property(property="product_id", type="integer", description="Product ID", example=7),
 *     @OA\Property(property="quantity", type="integer", description="Quantity in cart", example=3),
 *     @OA\Property(
 *         property="unit_price",
 *         type="number",
 *         format="float",
 *         description="Price per unit when added to cart",
 *         example=500.00
 *     ),
 *     @OA\Property(
 *         property="total_price",
 *         type="number",
 *         format="float",
 *         description="Total price for this cart item (unit_price × quantity)",
 *         example=1500.00
 *     ),
 *     @OA\Property(
 *         property="price_changed",
 *         type="boolean",
 *         description="Whether the product price has changed since adding to cart",
 *         example=false
 *     ),
 *     @OA\Property(
 *         property="is_available",
 *         type="boolean",
 *         description="Whether the product is currently available",
 *         example=true
 *     ),
 *     @OA\Property(property="product", ref="#/components/schemas/CartItemProduct")
 * )
 *
 * @OA\Schema(
 *     schema="CartOperationResponse",
 *     type="object",
 *     title="Cart Operation Response",
 *     description="Standard response for cart operations (add, update, remove, clear)",
 *     @OA\Property(property="success", type="boolean", description="Operation success status", example=true),
 *     @OA\Property(
 *         property="message",
 *         type="string",
 *         description="Human-readable success message",
 *         example="Product added to cart successfully"
 *     ),
 *     @OA\Property(
 *         property="data",
 *         type="object",
 *         description="Response data",
 *         @OA\Property(
 *             property="cart_token",
 *             type="string",
 *             description="Cart token for future requests",
 *             example="a1b2c3d4e5f6789012345678901234567890abcdef1234567890abcdef123456"
 *         ),
 *         @OA\Property(property="cart_totals", ref="#/components/schemas/CartTotals")
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CartMergeResponse",
 *     type="object",
 *     title="Cart Merge Response",
 *     description="Response for cart merge operation",
 *     @OA\Property(property="success", type="boolean", description="Operation success status", example=true),
 *     @OA\Property(
 *         property="message",
 *         type="string",
 *         description="Human-readable success message",
 *         example="Cart merged successfully"
 *     ),
 *     @OA\Property(
 *         property="data",
 *         type="object",
 *         description="Merge operation data",
 *         @OA\Property(
 *             property="cart_token",
 *             type="string",
 *             description="User's cart token after merge",
 *             example="b2c3d4e5f6789012345678901234567890abcdef1234567890abcdef1234567"
 *         ),
 *         @OA\Property(
 *             property="merged_items",
 *             type="array",
 *             description="List of product IDs that were successfully merged",
 *             @OA\Items(type="integer", example=7)
 *         ),
 *         @OA\Property(
 *             property="conflicts",
 *             type="array",
 *             description="List of items that could not be merged due to conflicts",
 *             @OA\Items(
 *                 type="object",
 *                 @OA\Property(property="product_id", type="integer", example=8),
 *                 @OA\Property(property="reason", type="string", example="Insufficient stock available")
 *             )
 *         )
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="CartErrorResponse",
 *     type="object",
 *     title="Cart Error Response",
 *     description="Error response for cart operations",
 *     @OA\Property(property="success", type="boolean", description="Always false for errors", example=false),
 *     @OA\Property(
 *         property="message",
 *         type="string",
 *         description="Error message",
 *         example="Insufficient stock available"
 *     ),
 *     @OA\Property(
 *         property="available_stock",
 *         type="integer",
 *         description="Available stock (only for stock-related errors)",
 *         example=5
 *     ),
 *     @OA\Property(
 *         property="current_cart_quantity",
 *         type="integer",
 *         description="Current quantity in cart (only for relevant errors)",
 *         example=2
 *     ),
 *     @OA\Property(
 *         property="has_variations",
 *         type="boolean",
 *         description="Whether the product has variations (only for variation-related errors)",
 *         example=true
 *     ),
 *     @OA\Property(
 *         property="product_id",
 *         type="integer",
 *         description="Product ID (only for variation-related errors)",
 *         example=7
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="ErrorResponse",
 *     type="object",
 *     title="Generic Error Response",
 *     description="Generic error response format",
 *     @OA\Property(property="success", type="boolean", description="Always false for errors", example=false),
 *     @OA\Property(
 *         property="message",
 *         type="string",
 *         description="Error message",
 *         example="Authentication required"
 *     )
 * )
 *
 * @OA\Schema(
 *     schema="ValidationErrorResponse",
 *     type="object",
 *     title="Validation Error Response",
 *     description="Response for validation errors",
 *     @OA\Property(property="success", type="boolean", description="Always false for errors", example=false),
 *     @OA\Property(
 *         property="message",
 *         type="string",
 *         description="Validation error message",
 *         example="Validation failed"
 *     ),
 *     @OA\Property(
 *         property="errors",
 *         type="object",
 *         description="Field-specific validation errors",
 *         @OA\Property(
 *             property="product_id",
 *             type="array",
 *             @OA\Items(type="string", example="Product ID is required")
 *         ),
 *         @OA\Property(
 *             property="quantity",
 *             type="array",
 *             @OA\Items(type="string", example="Quantity must be at least 1")
 *         )
 *     )
 * )
 */
class CartSchemas {}
