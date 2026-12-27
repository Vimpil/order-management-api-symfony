# Notes on a better schema

The application uses the schema that the Doctrine entities describe. [docker/mysql/improved_schema.sql](../docker/mysql/improved_schema.sql) is a proposal for how it could be improved. The application does not use it, and it was not tested with real data.

1. **Singular Table Names**
   - *Improvement:* Renamed `orders` to `order` and `orders_article` to `order_article`.
   - *Comment:* Aligns with Symfony/Doctrine conventions where entity names are singular (e.g., `Order` entity). Improves clarity and consistency.

2. **Normalized Denormalized Fields**
   - *Improvement:* Removed `manager_name`, `manager_email`, `manager_phone`, `carrier_name`, `carrier_contact_data`, and `warehouse_data` from `order`. Used foreign keys to `managers`, `carriers`, and `warehouses` instead.
   - *Comment:* Reduces data redundancy, ensures consistency (e.g., updating a manager's email updates all orders), and saves storage.

3. **Consolidated Delivery Times**
   - *Improvement:* Moved all delivery time fields (`delivery_time_min`, `confirm_min`, etc.) from `order` and `order_article` to `delivery_times` with a `type` ENUM.
   - *Comment:* Centralizes delivery time data, reduces `order` table size, and allows flexible tracking. `delivery_times` is linked to `order` via a foreign key.

4. **Enforced Foreign Key Constraints**
   - *Improvement:* Made `order_id` in `order_article` and `delivery_times` non-nullable with `ON DELETE CASCADE`. Kept `article_id` as nullable (assuming no `article` table exists yet). Added `ON DELETE SET NULL` for `client_id`, `delivery_address_id`, etc., to allow flexibility.
   - *Comment:* Prevents orphaned records, ensures data integrity, and handles deletions appropriately.

5. **Optimized Indexes**
   - *Improvement:* Kept `idx_create_date`, `idx_user_id`, `idx_hash`. Replaced `IDX_4` with `idx_status_create_date` for Endpoint #2 queries. Added indexes on `manager_id`, `carrier_id`, `warehouse_id`, `bank_details_id`, `client_id`, and `delivery_address_id`.
   - *Comment:* Enhances performance for common queries (e.g., stats by date/status, lookups by manager). Removed redundant `IDX_4` as `create_date` is already indexed.

6. **Used ENUM for Status and Types**
   - *Improvement:* Replaced `INT`/`SMALLINT` with `ENUM` for `status` (pending, processing, etc.), `vat_type`, `delivery_type`, `pay_type`, `offset_reason`, `delivery_calculate_type`, and `multiple_pallet`.
   - *Comment:* Enforces valid values, improves readability, and reduces errors. ENUMs are documented in the schema.

7. **Standardized Character Encoding**
   - *Improvement:* Set `utf8mb4_unicode_ci` for all tables and columns, with `SET NAMES utf8mb4` at the schema level.
   - *Comment:* Ensures consistent Unicode support for international characters, matching the second schema's standard.

8. **Split Large `order` Table**
   - *Improvement:* Created `clients` table for `client_name`, `surname`, `company_name`, `sex`, `email`. Created `delivery_addresses` table for `delivery_country`, `region`, `city`, `address`, etc.
   - *Comment:* Reduces `order` table complexity (from 60+ columns to \~30), improves query performance, and allows reuse of client/address data.

9. **Improved Data Types**
   - *Improvement:* Used `DECIMAL(10,2)` for `price`, `delivery_cost`, `price_eur`, `weight`, etc., instead of `DOUBLE`. Increased varchar lengths: `email` (100), `name` (255), `address` (500). Used `VARCHAR(20)` for `number` to handle longer order numbers.
   - *Comment:* `DECIMAL` ensures precise financial calculations. Larger varchar lengths prevent truncation for edge cases.

10. **Added Timestamps**
    - *Improvement:* Kept `create_date` and `update_date` in `order`, made `update_date` auto-updating. Added `created_at` and `updated_at` to all tables for consistency.
    - *Comment:* Enables auditing and tracking of record changes. Auto-updating `updated_at` simplifies maintenance.

11. **Removed Redundant Fields**
    - *Improvement:* Removed `bank_transfer_requested`, `accept_pay`, `product_review`, `mirror`, `process`, `entrance_review`, `show_msg`, `address_equal` as they seem niche or unused. These could be moved to an `order_metadata` table if needed.
    - *Comment:* Simplifies the schema by focusing on core functionality. Metadata table can be added later for flexibility.

12. **Added Missing Tables**
    - *Improvement:* Added `clients` and `delivery_addresses` tables to normalize client and address data.
    - *Comment:* Supports scalability and reuse. `clients` centralizes user data, and `delivery_addresses` allows multiple addresses per order.
