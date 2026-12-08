ALTER TABLE orders ADD COLUMN customer_reference TEXT;
ALTER TABLE orders ADD COLUMN payment_provider TEXT DEFAULT 'square';
UPDATE orders SET customer_reference = order_number WHERE customer_reference IS NULL OR customer_reference = '';
UPDATE orders SET payment_provider = 'square' WHERE payment_provider IS NULL OR payment_provider = '';
CREATE INDEX IF NOT EXISTS idx_orders_customer_reference ON orders(customer_reference);