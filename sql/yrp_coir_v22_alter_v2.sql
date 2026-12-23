ALTER TABLE `0_stock_master` CHANGE `units_dimension` `units_dimension` TEXT NULL;
ALTER TABLE `0_sales_orders` ADD `notify_address` TINYTEXT NULL AFTER `service_charge`;


ALTER TABLE `0_sales_orders` 
ADD `dimension_id` INT(11) NOT NULL DEFAULT '0' AFTER `service_charge`, 
ADD `dimension2_id` INT(11) NOT NULL DEFAULT '0' AFTER `dimension_id`;

ALTER TABLE `0_service_orders` 
ADD `dimension_id` INT(11) NOT NULL DEFAULT '0' AFTER `total`, 
ADD `dimension2_id` INT(11) NOT NULL DEFAULT '0' AFTER `dimension_id`;

ALTER TABLE `0_purch_orders` ADD `dimension_id` INT(11) NOT NULL DEFAULT '0' AFTER `passing_charge`;

ALTER TABLE `0_supp_trans` 
ADD `dimension_id` INT(11) NOT NULL DEFAULT '0' AFTER `less_tds`, 
ADD `dimension2_id` INT(11) NOT NULL DEFAULT '0' AFTER `dimension_id`;