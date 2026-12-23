--YIS::09062015::Addition column to save the quantity of package delivered from the total order
ALTER TABLE 0_sales_order_details ADD COLUMN package_sent DOUBLE NOT NULL DEFAULT 0 AFTER package_quantity;

