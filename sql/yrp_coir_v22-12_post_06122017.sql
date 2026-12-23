-- Ticket#504: Restructure Issue Items to service order screen
ALTER TABLE `0_so_issue_items` ADD `so_detail_item` INT(11) NOT NULL DEFAULT '0' AFTER `issue_no`;
-- Updated in PROD on 20/12/2017

-- Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
ALTER TABLE `0_so_grn_batch` ADD `advance` INT(11) NOT NULL DEFAULT '0' AFTER `passing_charge`;

--Ticket#516: Enable Mobile API for Classic Coir
ALTER TABLE `0_users` ADD `mobile` TINYINT NOT NULL DEFAULT '0' AFTER `inactive`;

-- Updated in PROD on 28/12/2017

--Ticket#540: Voiding a Service order invoice does not enable the service order receipt to be ready for invoicing again
ALTER TABLE `0_so_grn_items` 
ADD `invoice_id` INT(11) NOT NULL DEFAULT '0' AFTER `unit_weight_invoiced`;

-- Updated in PROD on 09/01/2018

--Ticket#558: Modify an existing service order issue
ALTER TABLE 0_so_issues DROP so_detail_item;
ALTER TABLE `0_so_issue_items` ADD `weight_wastage` DOUBLE NOT NULL DEFAULT '0' AFTER `unit_weight_delivered`;
ALTER TABLE `0_so_issue_items` ADD `issue_cost` DOUBLE NOT NULL DEFAULT '0' AFTER `weight_wastage`;

-- Ticket#562: Save Return Reason & Print Service Order Returns
CREATE TABLE `0_purchase_returns` ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`supplier_id` INT(11) NOT NULL , 
`order_no` INT(11) NOT NULL,
`order_type` INT(11) NOT NULL , 
`return_date` DATE NOT NULL , 
`reason_code` SMALLINT(6) NOT NULL , 
`return_notes` TINYTEXT NULL , 
`returned_by` SMALLINT(6) NOT NULL , 
`created_on` TIMESTAMP NOT NULL , 
PRIMARY KEY (`id`)) 
ENGINE = InnoDB;

CREATE TABLE `0_purchase_return_items` ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`returns_id` INT(11) NOT NULL , 
`grn_id` INT(11) NOT NULL , 
`grn_item_id` INT(11) NOT NULL , 
`item_code` VARCHAR(20) NOT NULL , 
`quantity` DOUBLE NOT NULL DEFAULT '0' , 
`weight` DOUBLE NOT NULL DEFAULT '0' , 
PRIMARY KEY (`id`)) 
ENGINE = InnoDB;

-- Updated in PROD on 25/01/2018

-- Ticket#598: EMAIL Integration
-- Ticket#599: SMS integration
ALTER TABLE `0_audit_trail` 
ADD `sms` TINYINT NOT NULL DEFAULT '0' AFTER `action`, 
ADD `email` TINYINT NOT NULL DEFAULT '0' AFTER `sms`;

-- Ticket#663: Text Message Management interface
CREATE TABLE `0_text_message_management` ( 
`msg_mgmt_id` INT(11) NOT NULL AUTO_INCREMENT , 
`trans_type` INT(11) NOT NULL , 
`action` INT(11) NOT NULL DEFAULT '0' , 
`mobile` VARCHAR(100) NOT NULL , 
`updated_on` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (`msg_mgmt_id`)) ENGINE = MyISAM;

ALTER TABLE `0_audit_trail` ADD `sms_result` LONGTEXT NOT NULL AFTER `email`;

-- 18-04-2018:Updated till here on PROD

ALTER TABLE `0_issue_items_delivery` 
ADD `delivery_type` TINYINT NOT NULL DEFAULT '0' AFTER `delivered_by`;

-- Ticket#672: E-Mail management interface
CREATE TABLE `0_email_management`( 
`email_mgmt_id` INT(11) NOT NULL AUTO_INCREMENT , 
`trans_type` INT(11)NOT NULL , 
`action` INT(11) NOT NULL DEFAULT '0' , 
`email` VARCHAR(500)NOT NULL , 
`updated_on` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
PRIMARY KEY (`email_mgmt_id`)) 
ENGINE = MyISAM;

-- 02-05-2018:Updated till here on PROD

-- 26052018:Ticket#Ticket#737
DROP TABLE IF EXISTS 0_packing_order;
CREATE TABLE IF NOT EXISTS `0_packing_order` (
  `pk_order_no` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sales_order_no` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `loc_code` CHAR(5) NOT NULL,
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `pk_order_date` date NOT NULL DEFAULT '0000-00-00',
  `pk_due_date` date NOT NULL DEFAULT '0000-00-00',
  `closed` TINYINT(1) NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`pk_order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS 0_packing_order_details;
CREATE TABLE IF NOT EXISTS `0_packing_order_details` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pk_order_no` int(11) DEFAULT NULL,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `quantity` double NOT NULL DEFAULT '0',
  `pkd_quantity` DOUBLE NOT NULL DEFAULT '0',
  `units` varchar(20) DEFAULT NULL,
  `package_quantity` double NOT NULL DEFAULT '0',
  `pkd_package_quantity` DOUBLE NOT NULL DEFAULT '0',
  `packages` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS 0_packing_details;
CREATE TABLE IF NOT EXISTS `0_packing_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `pk_order_detail_id` int(11) DEFAULT NULL,
  `pk_date` DATE NOT NULL,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `quantity` double NOT NULL DEFAULT '0',
  `units` varchar(20) DEFAULT NULL,
  `package_quantity` double NOT NULL DEFAULT '0',
  `packages` varchar(20) DEFAULT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- 0=issue, 1=return
DROP TABLE IF EXISTS 0_packing_issue;
CREATE TABLE IF NOT EXISTS `0_packing_issue` (
  `pk_issue_no` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pk_issue_type` smallint(6) DEFAULT '0',
  `pk_order_no` INT(11) NOT NULL,
  `loc_code` CHAR(5) NOT NULL,
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `pk_issue_date` date NOT NULL DEFAULT '0000-00-00',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`pk_issue_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS 0_packing_issue_details;
CREATE TABLE IF NOT EXISTS `0_packing_issue_details` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pk_issue_no` int(11) NOT NULL DEFAULT 0,
  `pk_order_detail_id` int(11) NOT NULL DEFAULT 0,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `quantity` double NOT NULL DEFAULT '0',
  `units` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- 12-06-2018:Updated till here on PROD

-- Ticket#748: GSTR Reports
CREATE TABLE `0_gst_pos` ( 
`gst_pos_code` CHAR(5) NOT NULL , 
`gst_pos_name` VARCHAR(200) NOT NULL , 
`inactive` TINYINT NOT NULL DEFAULT '0' , 
PRIMARY KEY (`gst_pos_code`), 
UNIQUE `uq_gst_pos_name` (`gst_pos_name`)) 
ENGINE = InnoDB;

INSERT INTO `0_sys_prefs` 
(`name`, `category`, `type`, `length`, `value`) 
VALUES 
('gst_pos', 'setup.company', 'char', '5', '32');

ALTER TABLE `0_debtors_master` ADD `gst_pos_code` CHAR(5) NOT NULL DEFAULT '97' AFTER `next_rcpt_ref`;
ALTER TABLE `0_suppliers` ADD `gst_pos_code` CHAR(5) NOT NULL DEFAULT '32' AFTER `next_pmt_ref`;
ALTER TABLE `0_debtors_master` ADD `debtor_group_no` INT(11) NOT NULL DEFAULT '1' AFTER `gst_pos_code`;
