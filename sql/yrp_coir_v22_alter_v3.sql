ALTER TABLE `0_so_grn_items`
  DROP `package_qty_received`,
  DROP `package_qty_invoiced`,
  DROP `qty_landed`,
  DROP `qty_passed`,
  DROP `qty_rejected`;
  
  ALTER TABLE `0_service_order_details`
  DROP `pkg_quantity_ordered`,
  DROP `pkg_quantity_received`,
  DROP `pkg_quantity_invoiced`;
  
  ALTER TABLE `0_so_grn_items` ADD `comments` TINYTEXT NULL AFTER `description`;
  
  ALTER TABLE `0_stock_master` ADD `dimension_units` VARCHAR(20) NULL DEFAULT NULL AFTER `units_dimension`;
  
  ALTER TABLE `0_so_issue_items` ADD `wastage` DOUBLE NOT NULL DEFAULT '0' AFTER `qty_issued`;
  
  INSERT INTO `0_sys_prefs` 
  (`name`, `category`, `type`, `length`, `value`) 
  VALUES 
  ('default_bank_act', 'glsetup.general', 'smallint', '6', '2');
  
  ALTER TABLE `0_bank_accounts` 
  ADD `phone_number` VARCHAR(50) NULL AFTER `id`, 
  ADD `email_id` VARCHAR(50) NULL AFTER `phone_number`, 
  ADD `swift_code` VARCHAR(25) NULL AFTER `email_id`, 
  ADD `ifscode` VARCHAR(25) NULL AFTER `swift_code`, 
  ADD `contact_person` VARCHAR(50) NULL AFTER `swift_code`, 
  ADD `contact_mobile` VARCHAR(25) NULL AFTER `contact_person`;
  
  ALTER TABLE `0_stock_master` 
  ADD `item_size` VARCHAR(50) NULL AFTER `package_weight`, 
  ADD `item_color` VARCHAR(30) NULL AFTER `item_size`;
  
  -- Updated in UAT till here on 13/03/2017
  
  CREATE TRIGGER `insert_grn_items` 
  BEFORE INSERT ON `0_grn_items` FOR EACH ROW 
  SET NEW.qty_landed = NEW.qty_recd, NEW.qty_passed = NEW.qty_recd;
  
-- Updated in UAT till here on 15/03/2017
   
   ALTER TABLE `0_service_orders` ADD `required_by` DATE NOT NULL DEFAULT '0000-00-00' AFTER `ord_date`;
   
-- Updated in UAT till here on 22/03/2017
  
  