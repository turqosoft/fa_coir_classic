INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES ('14', '2', '1', '0', '0', '', '', 'ISM/', '/19-20', 'Y');
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES ('15', '2', '1', '0', '0', '', '', 'RTRN/', '/19-20', 'Y');
INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('item_class', 'glsetup.items', 'varchar', 10, 'F');

--
-- Table structure for table `0_issued_materials`
--

CREATE TABLE `0_issued_materials` (
  `issue_id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_no` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL,
  `type` smallint(6) NOT NULL DEFAULT '0',
  `loc_from` char(10) NOT NULL,
  `loc_to` char(10) NOT NULL,
  `reference` varchar(60) NOT NULL,
  `qty` double NOT NULL DEFAULT '0',
  `memo` tinytext NOT NULL,
  `tran_date` date NOT NULL,
  `supplier_id` int(15) NOT NULL,
  `returnable` int(11) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`issue_id`),
  KEY `type` (`type`,`trans_no`),
  KEY `Move` (`stock_id`,`loc_from`,`loc_to`,`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

---------------------------------------------------------------------------------------------------------------------------
--
-- Table structure for table `0_return_issued_materials`
--

CREATE TABLE `0_return_issued_materials` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `issue_id` int(11) NOT NULL,
  `trans_no` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL,
  `type` smallint(6) NOT NULL DEFAULT '0',
  `loc_from` char(10) NOT NULL,
  `loc_to` CHAR(10) NOT NULL,
  `reference` varchar(60) NOT NULL,
  `issued_qty` double NOT NULL DEFAULT '0',
  `return_qty` double NOT NULL DEFAULT '0',
  `tran_date` date NOT NULL,
  `supplier_id` int(15) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `memo` TINYTEXT NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `type` (`type`,`trans_no`),
  KEY `Move` (`stock_id`,`loc_from`,`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- 26082019::Updated till her on SIT

ALTER TABLE `0_locations` ADD `third_party_loc` INT(11) NOT NULL AFTER `contact`;
ALTER TABLE `0_suppliers` ADD `supp_loc` VARCHAR(5) NOT NULL AFTER `supp_member_number`;
ALTER TABLE `0_issued_materials` ADD `created_by` SMALLINT(6) NULL DEFAULT '0' AFTER `returnable`;
ALTER TABLE `0_return_issued_materials` ADD `created_by` SMALLINT(6) NULL DEFAULT '0' AFTER `memo`;

ALTER TABLE `0_return_issued_materials` CHANGE `memo` `notes` TINYTEXT CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL;
ALTER TABLE `0_issued_materials` CHANGE `memo` `notes` TINYTEXT CHARACTER SET utf8 COLLATE utf8_general_ci NOT NULL;

INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('wf_issue_material', 'wf.issuematerial', 'tinyint', '6', '1');

-- 29082019::Updated till her on SIT

CREATE TABLE `0_inv_loc_transfer` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` smallint(6) NOT NULL,
  `trans_no` int(11) NOT NULL DEFAULT '0',
  `tran_date` date NOT NULL,
  `reference` varchar(60) NOT NULL,
  `from_loc` char(10) NOT NULL,
  `to_loc` char(10) NOT NULL,
  `notes` tinytext NOT NULL,
  `trans_qty` double NOT NULL,
  `adj_type` int(11) NOT NULL DEFAULT '0',
  `created_by` smallint(6) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

CREATE TABLE `0_inv_loc_transfer_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `transfer_id` int(11) NOT NULL,
  `trans_no` int(11) NOT NULL,
  `type` smallint(6) NOT NULL,
  `stock_id` int(11) NOT NULL,
  `send_qty` double NOT NULL DEFAULT '0',
  `receive_qty` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES ('19', '2', '1', '0', '0', '', '', 'SLOC/', '/19-20', 'Y');
INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('wf_send_loc_transfer', 'wf.sendloctransfer', 'tinyint', '1', '1');

-- Updated till here on SIT
-- Update till here on PROD DB classic_prod_r01v01l01 on 06/10/2019 

-- 16092019::Feature#101::v3 Enhancement - Packing & Stuffing

CREATE TABLE `0_stuffing_order_header` (
  `order_no` int(11) NOT NULL AUTO_INCREMENT,
  `trans_type` smallint(6) NOT NULL,
  `tran_date` date NOT NULL,
  `required_by` date DEFAULT NULL,
  `reference` varchar(60) NOT NULL,
  `loc_code` char(5) NOT NULL,
  `delivery_address` tinytext NOT NULL,
  `supplier_id` int(11) NOT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`order_no`)
);

CREATE TABLE `0_stuffing_order_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `so_id` int(11) NOT NULL,
  `sod_id` INT(11) NOT NULL DEFAULT '0',
  `order_no` int(11) NOT NULL,
  `stk_code` varchar(20) NOT NULL,
  `description` tinytext NOT NULL,
  `unit_price` double NOT NULL DEFAULT '0',
  `quantity` double NOT NULL DEFAULT '0',
  `package_quantity` double NOT NULL DEFAULT '0',
  `quantity_stuffed` double NOT NULL DEFAULT '0',
  `package_quantity_stuffed` double NOT NULL DEFAULT '0',
  `units` varchar(20) NOT NULL,
  `packages` varchar(20) NOT NULL,
  `marks` text,
  `so_slno` tinyint(4) NOT NULL DEFAULT '0',
  `buyer_order_no` varchar(30) NOT NULL DEFAULT '0',
  `remarks` text NOT NULL,
  `quantity_inv` double NOT NULL DEFAULT '0',
  `package_quantity_inv` DOUBLE NOT NULL DEFAULT '0',
  `invoice_id` varchar(30) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
);

CREATE TABLE `0_stuffing_order_issue` (
  `issue_no` int(11) NOT NULL AUTO_INCREMENT,
  `so_stuffed_id` int(11) NOT NULL DEFAULT '0',
  `reference` varchar(60) NOT NULL,
  `trans_type` int(11) NOT NULL,
  `issue_date` date NOT NULL,
  `loc_code` varchar(5) NOT NULL,
  `issue_type` int(11) NOT NULL,
  `notes` tinytext NOT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`issue_no`)
);

CREATE TABLE `0_stuffing_order_issue_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stock_id` varchar(60) DEFAULT NULL,
  `issue_id` int(11) DEFAULT NULL,
  `qty_issued` double DEFAULT NULL,
  `return_qty` double NOT NULL DEFAULT '0',
  `rate` double NOT NULL,
  PRIMARY KEY (`id`)
);

INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES ('44', '1', '1', '0', '0', '', '', 'SSTF/', '/19-20', 'Y');
INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('wf_stuffing_order', 'wf.stuffing_order', 'tinyint', '1', 1);
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES ('71', '1', '1', '0', '0', '', '', 'ISSO/', '/19-20', 'Y');
INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('default_location', 'glsetup.manuf', 'varchar', '60', 1);
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES ('72', '1', '1', '0', '0', '', '', 'ISSO/', '/19-20', 'Y');

INSERT INTO 0_sys_prefs (`name`, `category`, `type`, `length`, `value`) VALUES ('default_stuffing_item', 'glsetup.manuf', 'varchar', '25', NULL);

-- 12102019::Feature#57: Purchase Return & Rejection Return
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) 
	VALUES ('69', '1', '1', '0', '0', '', '', 'PRTN/', '/19-20', 'Y');
INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) 
	VALUES ('70', '1', '1', '0', '0', '', '', 'PRRP/', '/19-20', 'Y');
	
CREATE TABLE IF NOT EXISTS `0_grn_qc` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` int(11) NOT NULL DEFAULT 0,
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `purch_order_no` int(11) DEFAULT NULL,
  `reference` varchar(60) NOT NULL DEFAULT '',
  `delivery_date` date NOT NULL DEFAULT '0000-00-00',
  `loc_code` varchar(5) DEFAULT NULL,
  `less_charges` double DEFAULT '0',
  `delivered_by` int(11) DEFAULT NULL,
  `delivery_notes` tinytext,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `delivery_date` (`delivery_date`),
  KEY `purch_order_no` (`purch_order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
	
CREATE TABLE IF NOT EXISTS `0_grn_qc_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` int(11) NOT NULL DEFAULT 0, 
  `grn_qc_id` int(11) DEFAULT NULL,
  `po_detail_item` int(11) NOT NULL DEFAULT '0',
`grn_items_id` int(11) NOT NULL DEFAULT '0',
  `item_code` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `line_comments` tinytext,
  `qty_rejected` double NOT NULL DEFAULT '0',
  `qty_replaced` double NOT NULL DEFAULT '0',
  `unit_weight_rejected` double NOT NULL DEFAULT '0',
  `unit_weight_replaced` double NOT NULL DEFAULT '0',
PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

CREATE TABLE `0_stuffing_details_history` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sto_id` int(11) NOT NULL DEFAULT '0',
  `stod_id` int(11) NOT NULL DEFAULT '0',
  `so_id` int(11) NOT NULL DEFAULT '0',
  `sod_id` int(11) NOT NULL DEFAULT '0',
  `stk_code` varchar(20) NOT NULL,
  `description` tinytext NOT NULL,
  `unit_price` double NOT NULL DEFAULT '0',
  `quantity` double NOT NULL DEFAULT '0',
  `package_quantity` double NOT NULL DEFAULT '0',
  `quantity_stuffed` double NOT NULL DEFAULT '0',
  `package_quantity_stuffed` double NOT NULL DEFAULT '0',
  `units` varchar(20) NOT NULL,
  `packages` varchar(20) NOT NULL,
  `marks` text,
  `so_slno` tinyint(4) NOT NULL DEFAULT '0',
  `buyer_order_no` varchar(30) NOT NULL DEFAULT '0',
  `remarks` text NOT NULL,
  `quantity_inv` double NOT NULL DEFAULT '0',
  `invoice_id` varchar(30) NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
);

-- Update till here on TEST on 27th Oct, 2019
-- Update till here on PROD DB classic_prod_r01v01l01 on 10/11/2019 