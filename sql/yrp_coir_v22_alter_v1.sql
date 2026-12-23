CREATE TABLE `0_service_orders` (
  `order_no` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL DEFAULT 0,
  `comments` tinytext NULL,
  `ord_date` date NOT NULL DEFAULT '0000-00-00',
  `reference` varchar(100) NOT NULL,
  `into_stock_location` varchar(5) NOT NULL,
  `delivery_address` tinytext NOT NULL,
  `total` double NOT NULL DEFAULT 0,
  `is_closed` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
PRIMARY KEY (`order_no`),
UNIQUE KEY `reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `0_service_order_details` (
  `so_detail_item` int(11) NOT NULL AUTO_INCREMENT,
  `order_no` int(11) NOT NULL,
  `item_code` varchar(20) NOT NULL,
  `description` tinytext NULL,
  `comments` tinytext NULL,
  `required_by` date NOT NULL DEFAULT '0000-00-00',
  
  `quantity_ordered` double NOT NULL DEFAULT '0',
  `quantity_received` double NOT NULL DEFAULT '0',
  `quantity_invoiced` double NOT NULL DEFAULT '0',
  `pkg_quantity_ordered` double NOT NULL DEFAULT '0',
  `pkg_quantity_received` double NOT NULL DEFAULT '0',
  `pkg_quantity_invoiced` double NOT NULL DEFAULT '0',
  `unit_service_price` double NOT NULL DEFAULT '0',
PRIMARY KEY (`so_detail_item`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `0_so_issues` (
  `issue_no` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(100) NOT NULL,
  `order_no` int(11) NOT NULL DEFAULT '0',
  `so_detail_item` int(11) NOT NULL DEFAULT '0',
  `issue_date` date DEFAULT NULL,
  `loc_code` varchar(5) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `workcentre_id` INT(11) NULL DEFAULT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
PRIMARY KEY (`issue_no`),
UNIQUE KEY `reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `0_so_issue_items` (
  `issue_detail_no` int(11) NOT NULL AUTO_INCREMENT,
  `issue_no` int(11) DEFAULT NULL,
  `stock_id` varchar(40) DEFAULT NULL,
  `qty_issued` double DEFAULT NULL,
PRIMARY KEY (`issue_detail_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_workorders` ADD `dimension_id` INT(11) NOT NULL DEFAULT '0' AFTER `wo_ref`;

INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`) VALUES ('47', '1', '1');
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`) VALUES ('48', '1', '1');
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`) VALUES ('49', '1', '1');

CREATE TABLE `0_so_grn_batch` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `service_order_no` int(11) DEFAULT NULL,
  `reference` varchar(60) NOT NULL DEFAULT '',
  `delivery_date` date NOT NULL DEFAULT '0000-00-00',
  `loc_code` varchar(5) DEFAULT NULL,
  `less_charges` double DEFAULT '0',
  `delivered_by` int(11) DEFAULT NULL,
  `delivery_notes` varchar(50) DEFAULT NULL,
  `service_charge` double NOT NULL DEFAULT '0',
  `passing_charge` double NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `delivery_date` (`delivery_date`),
  KEY `service_order_no` (`service_order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `0_so_grn_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `so_grn_batch_id` int(11) DEFAULT NULL,
  `so_detail_item` int(11) NOT NULL DEFAULT '0',
  `item_code` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `qty_recd` double NOT NULL DEFAULT '0',
  `quantity_inv` double NOT NULL DEFAULT '0',
  `package_qty_received` double NOT NULL DEFAULT '0',
  `package_qty_invoiced` double NOT NULL DEFAULT '0',
  `qty_landed` double NOT NULL DEFAULT '0',
  `qty_passed` double NOT NULL DEFAULT '0',
  `qty_rejected` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `so_grn_batch_id` (`so_grn_batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `0_service_purch_data` (
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `price` double NOT NULL DEFAULT '0',
  `suppliers_uom` char(50) NOT NULL DEFAULT '',
  `conversion_factor` double NOT NULL DEFAULT '1',
  `supplier_description` char(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`supplier_id`,`stock_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

CREATE TABLE `0_service_data` (
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `service_price` double NOT NULL DEFAULT '0',
  `suppliers_uom` char(50) NOT NULL DEFAULT '',
  `conversion_factor` double NOT NULL DEFAULT '1',
  `supplier_description` char(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`supplier_id`,`stock_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

ALTER TABLE `0_purch_order_details` ADD `line_comments` TINYTEXT NULL AFTER `description`;
ALTER TABLE `0_grn_batch` CHANGE `delivery_notes` `delivery_notes` TINYTEXT NULL DEFAULT NULL;
ALTER TABLE `0_grn_items` ADD `line_comments` TINYTEXT NULL AFTER `description`;
ALTER TABLE `0_supp_invoice_items` ADD `line_comments` TINYTEXT NULL AFTER `description`;

INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`) VALUES ('50', '1', '1');


