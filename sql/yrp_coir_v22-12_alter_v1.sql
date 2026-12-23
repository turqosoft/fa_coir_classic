-- Ticket#355, 356, 360
ALTER TABLE `0_purch_order_details` 
ADD `unit_weight_ordered` DOUBLE NOT NULL DEFAULT '0' AFTER `package_qty_invoiced`, 
ADD `unit_weight_received` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_ordered`, 
ADD `unit_weight_invoiced` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_received`;

ALTER TABLE `0_grn_items` 
ADD `unit_weight_received` DOUBLE NOT NULL DEFAULT '0' AFTER `qty_rejected`, 
ADD `unit_weight_invoiced` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_received`;

ALTER TABLE `0_supp_invoice_items` 
ADD `unit_weight` INT NOT NULL DEFAULT '0' AFTER `qty_rejected`;


ALTER TABLE `0_service_order_details` 
ADD `unit_weight_ordered` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_service_price`, 
ADD `unit_weight_received` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_ordered`, 
ADD `unit_weight_invoiced` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_received`;

ALTER TABLE `0_so_issue_items` 
ADD `unit_weight_issued` DOUBLE NOT NULL DEFAULT '0' AFTER `qty_issued`;

ALTER TABLE `0_so_grn_items` 
ADD `unit_weight_received` DOUBLE NOT NULL DEFAULT '0' AFTER `quantity_inv`, 
ADD `unit_weight_invoiced` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_received`;

CREATE TABLE `0_man_process` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `process_name` varchar(40) NOT NULL,
  `process_description` varchar(100) DEFAULT NULL,
  `inactive` tinyint(4) NOT NULL DEFAULT '0',
PRIMARY KEY  (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_stock_master`
  DROP `pkg_height`,
  DROP `pkg_width`,
  DROP `pkg_breadth`,
  DROP `pkg_weight`,
  DROP `units_dimension`,
  DROP `package_weight`;
  
ALTER TABLE `0_stock_master` 
ADD `item_length` DOUBLE NOT NULL DEFAULT '0' AFTER `item_base`, 
ADD `item_width` DOUBLE NOT NULL DEFAULT '0' AFTER `item_length`, 
ADD `unit_weight` DOUBLE NOT NULL DEFAULT '0' AFTER `item_width`, 
ADD `dimension_weight` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight`,
ADD `item_warp` DOUBLE NOT NULL DEFAULT '0' AFTER `dimension_weight`, 
ADD `item_weft` DOUBLE NOT NULL DEFAULT '0' AFTER `item_warp`;

CREATE TABLE 0_item_datasheet ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`parent` CHAR(20) NOT NULL , 
`component` CHAR(20) NOT NULL , 
`datasheet_type` CHAR(1) NOT NULL DEFAULT 'R' , 
`quantity` DOUBLE NOT NULL DEFAULT '1' , 
`weight` DOUBLE NOT NULL DEFAULT '0' , 
PRIMARY KEY (`parent`, `component`),
KEY `component` (`component`),
KEY `id` (`id`)
) ENGINE = MyISAM;

CREATE TABLE `0_landing_items` (
`id` int(11) NOT NULL AUTO_INCREMENT,
`order_no` int(11) NOT NULL,
`supplier_id` int(11) NOT NULL,
`landed_by` int(11) NOT NULL,
`landing_date` date NOT NULL,
`loc_code` varchar(5) NOT NULL DEFAULT '',
`po_detail_item` int(11) NOT NULL,
`description` tinytext,
`qty_landed` double NOT NULL DEFAULT '0',
`qty_approved` double NOT NULL DEFAULT '0',
`qty_rejected` double NOT NULL DEFAULT '0',
`unit_weight_landed` double NOT NULL DEFAULT '0',
`unit_weight_approved` double NOT NULL DEFAULT '0',
`approved` tinyint(1) NOT NULL DEFAULT '0',
`approved_date` date NULL,
`approved_by` smallint(6) NULL,
`landing_notes` TINYTEXT NULL,
PRIMARY KEY (`id`),
KEY `order_no` (`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_purch_orders` ADD `sales_order` INT(11) NOT NULL DEFAULT '0' AFTER `updated_at`;
-- 18082017::Updated till here on SIT Lightsail

ALTER TABLE `0_stock_category` ADD `dflt_item_class` CHAR(1) NOT NULL DEFAULT 'F' AFTER `dflt_mb_flag`;
ALTER TABLE `0_stock_master` ADD `item_class` CHAR(1) NULL AFTER `mb_flag`;
ALTER TABLE `0_stock_master` ADD `finishing` SMALLINT(2) NOT NULL DEFAULT '0' AFTER `item_weft`;

-- 21082017::Updated till here on SIT Lightsail

ALTER TABLE `0_landing_items` ADD `landing_no` INT(11) NOT NULL DEFAULT '0' AFTER `id`;

-- 22082017::Updated till here on SIT Lightsail

ALTER TABLE `0_stock_master` ADD `m_units` VARCHAR(20) NOT NULL DEFAULT 'each' AFTER `finishing`;

-- 24082017::Updated till here on SIT Lightsail

ALTER TABLE `0_service_orders` ADD `sales_order` INT(11) NOT NULL DEFAULT '0' AFTER `updated_at`;

ALTER TABLE `0_landing_items` ADD `landing_type` INT NOT NULL DEFAULT '18' AFTER `order_no`;

-- 05092017::Updated till here on SIT Lightsail & UAT Flamingo

ALTER TABLE `0_grn_items` 
ADD `unit_weight_landed` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_invoiced`, 
ADD `unit_weight_passed` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_landed`, 
ADD `unit_weight_rejected` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_passed`;

ALTER TABLE `0_stock_moves` ADD `weight` DOUBLE NOT NULL DEFAULT '0' AFTER `qty`;

-- 16092017::Updated till here on UAT Flamingo

ALTER TABLE `0_wf_case` CHANGE `case_status` `case_status` SMALLINT(2) NOT NULL DEFAULT '55';
INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('wf_service_order_issue', 'wf.serviceorderissue', 'tinyint', '1', '1');

-- 21092017::Updated till here on UAT Flamingo

DROP TRIGGER IF EXISTS `yis_wf_before_so_insert`;
DROP TRIGGER IF EXISTS `yis_wf_after_so_update`;
DROP TRIGGER IF EXISTS `yis_wf_after_dt_insert`;
DROP TRIGGER IF EXISTS `yis_wf_after_dt_update`;
DROP TRIGGER IF EXISTS `yis_wf_after_po_insert`;
DROP TRIGGER IF EXISTS `yis_wf_after_po_update`;
DROP TRIGGER IF EXISTS `yis_wf_after_grnbatch_insert`;
DROP TRIGGER IF EXISTS `yis_wf_after_grnbatch_update`;
DROP TRIGGER IF EXISTS `yis_wf_after_st_insert`;
DROP TRIGGER IF EXISTS `yis_wf_after_st_update`;
DROP TRIGGER IF EXISTS `yis_wf_after_seo_insert`;
DROP TRIGGER IF EXISTS `yis_wf_after_seo_update`;
DROP TRIGGER IF EXISTS `yis_wf_after_wo_insert`;

-- 30092017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES ('45', '1', '1', '0', '0', '', '', NULL, NULL, 'Y');

CREATE TABLE IF NOT EXISTS `0_stuffing` (
  `stuffing_id` int(11) unsigned AUTO_INCREMENT PRIMARY KEY,
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `reference` varchar(60) NOT NULL DEFAULT '',
  `order_` int(11) NOT NULL DEFAULT '0',
  `loc_code` char(5) NOT NULL DEFAULT '',
  `memo_` tinytext NOT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  KEY `tran_date` (`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `0_stuffing_details`;
CREATE TABLE IF NOT EXISTS `0_stuffing_details` (
  `id` int(11) unsigned AUTO_INCREMENT PRIMARY KEY,
  `stuffing_id` int(11) DEFAULT NULL,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `quantity` double NOT NULL DEFAULT '0',
  `package_quantity` double NOT NULL DEFAULT '0',
  `quantity_stuffed` double NOT NULL DEFAULT '0',
  `package_quantity_stuffed` double NOT NULL DEFAULT '0',
  `quantity_delivered` DOUBLE NOT NULL DEFAULT '0',
  `package_quantity_delivered` DOUBLE NOT NULL DEFAULT '0',
  `units` varchar(20) DEFAULT NULL,
  `packages` varchar(20) DEFAULT NULL,
  `marks` text
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_sales_order_details` 
ADD `qty_stuffed` DOUBLE NOT NULL DEFAULT '0' AFTER `package_sent`, 
ADD `package_stuffed` DOUBLE NOT NULL DEFAULT '0' AFTER `qty_stuffed`;

-- 01102017::Updated till here on UAT Flamingo

-- Ticket#433: Show service tax details in Service Order
ALTER TABLE `0_service_order_details` 
ADD `service_item_code` VARCHAR(20) NOT NULL AFTER `order_no`, 
ADD `service_item_description` TINYTEXT NULL AFTER `service_item_code`;

ALTER TABLE `0_so_grn_items` 
ADD `service_item_code` VARCHAR(20) NOT NULL AFTER `description`, 
ADD `service_item_description` TINYTEXT NULL AFTER `service_item_code`;

-- 06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
ALTER TABLE `0_item_datasheet` 
ADD `quantity_criteria` TINYINT NOT NULL DEFAULT '0' AFTER `weight`, 
ADD `weight_criteria` TINYINT NOT NULL DEFAULT '0' AFTER `quantity_criteria`;

-- 06102017::Updated till here on UAT Flamingo(flami83q_classiccoir_uat)

