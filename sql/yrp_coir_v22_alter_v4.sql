ALTER TABLE `0_sales_order_details` CHANGE `marks` `marks` TEXT DEFAULT NULL;
-- Updated in UAT till here on 23/03/2017

ALTER TABLE `0_debtor_trans_details` CHANGE `marks` `marks` TEXT DEFAULT NULL;
ALTER TABLE 0_stock_master ADD item_base VARCHAR(50) NULL DEFAULT NULL AFTER item_color;
-- Updated in UAT till here on 25/03/2017

ALTER TABLE `0_sales_order_details` ADD `packages` VARCHAR(20) NULL DEFAULT NULL AFTER `marks`;
ALTER TABLE `0_debtor_trans_details` ADD `packages` VARCHAR(20) NULL DEFAULT NULL AFTER `marks`;

-- Updated in UAT till here on 26/03/2017

