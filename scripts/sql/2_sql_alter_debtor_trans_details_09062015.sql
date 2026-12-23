--YIS::09062015::Addition column to save the quantity of package invoiced from the total delivery
ALTER TABLE 0_debtor_trans_details ADD COLUMN package_done DOUBLE NOT NULL DEFAULT 0 AFTER qty_done;

