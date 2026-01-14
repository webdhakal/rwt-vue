# Order Billing and Shipping Implementation

This document outlines the implementation of billing and shipping functionality for the orders system.

## Database Changes

### 1. New Addresses Table

-   **customer_name**: Customer's name for the address
-   **country_id**: References `city.id` for country selection
-   **state_zone_id**: References `city_area.id` for state/zone selection
-   **city**: String field using nearest_landmark column
-   **postal_code**: Optional postal code
-   **full_address**: Full address text
-   **type**: Enum ('billing', 'shipping')
-   **lat/long**: Coordinates (optional)
-   **nearest**: Nearest landmark
-   **status**: Active/inactive status

### 2. Orders Table Additions

-   **billing_address_id**: Foreign key to addresses table
-   **shipping_address_id**: Foreign key to addresses table
-   **delivery_option**: Enum ('collect_from_warehouse', 'deliver_asap', 'deliver_future_date')
-   **delivery_date**: Date for future delivery (when applicable)
-   **payment_mode**: Enum ('credit_account', 'master_card')
-   **shipping_type**: Enum ('flat_rate', 'local_pickup')
-   **shipping_fee**: Decimal field for shipping cost

## Model Updates

### Address Model

-   Updated fillable fields for new structure
-   Added relationships to Country (City) and StateZone (Area)
-   Enhanced address string generation
-   Maintained backward compatibility

### Order Model

-   Added new fillable fields
-   Added relationships to billing and shipping addresses
-   Added proper casting for new fields

## Controller Updates

### OrderController

-   Updated validation rules for new fields
-   Modified order creation to handle billing/shipping addresses
-   Added support for "use billing as shipping" option
-   Enhanced order display with address relationships

## API Endpoints

### New Endpoint

-   `GET /api/frontend/countries/{id}/states` - Get states/zones by country ID

## Frontend Integration

### Form Fields Required

#### Billing Address

-   Customer Name (required)
-   Country (dropdown from City model)
-   State/Zone (dropdown from Area model, filtered by country)
-   City (text input)
-   Postal Code (optional)
-   Full Address (required)

#### Shipping Address

-   Checkbox: "Use billing address as shipping address"
-   If unchecked, same fields as billing address

#### Delivery Options

-   Radio buttons:
    -   Collect from warehouse
    -   Deliver as soon as possible
    -   Deliver on a future date (with date picker)

#### Payment Mode

-   Radio buttons:
    -   Credit account
    -   Master card

#### Shipping Fee

-   Radio buttons:
    -   Flat rate (with fee input)
    -   Local pickup (free)

## Usage Examples

### Creating an Order with Billing/Shipping

```javascript
const orderData = {
    // ... existing order fields ...

    // Billing Address
    billing_customer_name: "John Doe",
    billing_country_id: 1,
    billing_state_zone_id: 5,
    billing_city: "Downtown Area",
    billing_postal_code: "12345",
    billing_full_address: "123 Main Street, Suite 100",

    // Shipping Address (if different)
    use_billing_as_shipping: false,
    shipping_customer_name: "Jane Doe",
    shipping_country_id: 1,
    shipping_state_zone_id: 6,
    shipping_city: "Uptown Area",
    shipping_postal_code: "54321",
    shipping_full_address: "456 Oak Avenue, Apt 200",

    // Delivery Options
    delivery_option: "deliver_future_date",
    delivery_date: "2025-11-15",

    // Payment & Shipping
    payment_mode: "master_card",
    shipping_type: "flat_rate",
    shipping_fee: 50.0,
};
```

### Accessing Address Information

```php
// In controllers or views
$order = Order::with(['billingAddress', 'shippingAddress'])->find($id);

echo $order->billingAddress->customer_name;
echo $order->billingAddress->address_as_string; // Auto-formatted address
echo $order->shippingAddress->country->name;
echo $order->delivery_option;
echo $order->payment_mode;
```

## Migration Commands

```bash
# Run the migrations
php artisan migrate

# To rollback (if needed)
php artisan migrate:rollback --step=2
```

## Notes

-   Backward compatibility is maintained with existing address structure
-   Legacy address field still exists for existing orders
-   New validation ensures data integrity
-   Frontend should populate state/zone dropdown based on country selection
-   Shipping fee is only required when shipping_type is 'flat_rate'
-   Delivery date is only required when delivery_option is 'deliver_future_date'
