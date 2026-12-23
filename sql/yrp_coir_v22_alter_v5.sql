-- YIS::Added::27032017::Ticket#222-Workflow management

DROP TABLE IF EXISTS `0_wf_workflow`;
CREATE TABLE `0_wf_workflow` (
  `workflow_id` smallint(5) unsigned NOT NULL default '0',
  `workflow_name` varchar(80) NOT NULL default '',
  `workflow_desc` text,
  `start_task_id` smallint(5) unsigned NOT NULL default '0',
  `is_valid` char(1) NOT NULL default 'N',
  `workflow_errors` text,
  `start_date` date default NULL,
  `end_date` date default NULL,
  `created_date` datetime NOT NULL default '0000-00-00 00:00:00',
  `created_user` varchar(16) default NULL,
  `revised_date` datetime default NULL,
  `revised_user` varchar(16) default NULL,
 PRIMARY KEY  (`workflow_id`)
) ENGINE=MyISAM;

-- ALTER SYSTYPES
ALTER TABLE `0_sys_types` 
ADD `parent_type_id` SMALLINT(6) NOT NULL AFTER `next_reference`, 
ADD `child_type_id` SMALLINT(6) NOT NULL AFTER `parent_type_id`, 
ADD `task_name` VARCHAR(80) NOT NULL AFTER `child_type_id`, 
ADD `task_desc` TEXT NOT NULL AFTER `task_name`, 
ADD `is_valid` CHAR(1) NOT NULL DEFAULT 'Y' AFTER `task_desc`;


DROP TABLE IF EXISTS `0_wf_task_approver`;
CREATE TABLE `0_wf_task_approver` ( 
`id` SMALLINT(6) NOT NULL AUTO_INCREMENT, 
`type_id` SMALLINT(6) NOT NULL , 
`approver_id` SMALLINT(6) NOT NULL , 
`is_group` CHAR(1) NOT NULL DEFAULT 'Y' , 
`is_valid` CHAR(1) NOT NULL DEFAULT 'Y' , 
`start_date` DATE NULL, 
`end_date` DATE NULL, 
`created_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, 
`created_user` SMALLINT(6) NOT NULL DEFAULT '0', 
`revised_date` DATETIME NULL, 
`revised_user` SMALLINT(6) NOT NULL DEFAULT '0', 
PRIMARY KEY (`id`) ) ENGINE = InnoDB;


DROP TABLE IF EXISTS `0_wf_workflow_approver`;
CREATE TABLE `0_wf_workflow_approver` (
`id` SMALLINT(6) NOT NULL AUTO_INCREMENT, 
`workflow_id` SMALLINT(6) NOT NULL , 
`approver_id` SMALLINT(6) NOT NULL , 
`is_group` CHAR(1) NOT NULL DEFAULT 'Y' , 
`is_valid` CHAR(1) NOT NULL DEFAULT 'Y' , 
`start_date` DATE NULL, 
`end_date` DATE NULL, 
`created_date` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, 
`created_user` SMALLINT(6) NOT NULL DEFAULT '0', 
`revised_date` DATETIME NULL, 
`revised_user` SMALLINT(6) NOT NULL DEFAULT '0', 
PRIMARY KEY (`id`) ) ENGINE = InnoDB;



--	55 - Open
--	56 - Closed
--	57 – Rejected
--	58 – Approved
--	59 – Returned

DROP TABLE IF EXISTS `0_wf_case`;
CREATE TABLE `0_wf_case` ( 
`case_id` int(10) unsigned NOT NULL AUTO_INCREMENT, 
`type_id` smallint(6) NOT NULL DEFAULT '0', 
`case_status` SMALLINT(2) NOT NULL DEFAULT '55',
`trans_no` int(10) unsigned NOT NULL default '0', 
`start_date` datetime NOT NULL default '0000-00-00 00:00:00', 
`end_date` datetime default NULL, 
`created_date` datetime NOT NULL default '0000-00-00 00:00:00', 
`created_user` varchar(16) default NULL, 
`revised_date` datetime default NULL, 
`revised_user` varchar(16) default NULL,
`memo` MEDIUMTEXT default NULL, 
PRIMARY KEY (`case_id`) ) ENGINE=MyISAM;



-- 55 - Status = OPEN
-- Type can have values SO= , QUOT=
CREATE TRIGGER `yis_wf_after_so_insert` 
AFTER INSERT ON `0_sales_orders` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date) 
VALUES 
(NEW.trans_type, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE);

-- Type can have values DELIVERY= , INVOICE=
CREATE TRIGGER `yis_wf_after_dt_insert` 
AFTER INSERT ON `0_debtor_trans` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date) 
VALUES 
(NEW.type, 55, NEW.trans_no, CURRENT_DATE, CURRENT_DATE);

-- 18 - Purchase Order Type
-- Type can have values PO=18
CREATE TRIGGER `yis_wf_after_po_insert` 
AFTER INSERT ON `0_purch_orders` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date) 
VALUES 
(18, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE);

-- Type can have values PURCHASE DELIVERY= , PURCHASE INVOICE=
CREATE TRIGGER `yis_wf_after_st_insert` 
AFTER INSERT ON `0_supp_trans` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date) 
VALUES 
(NEW.type, 55, NEW.trans_no, CURRENT_DATE, CURRENT_DATE);

INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES
('wf_sales_quote', 'wf.salesquote', 'tinyint', 1, ''),
('wf_sales_order', 'wf.salesorder', 'tinyint', 1, ''),
('wf_sales_delivery', 'wf.salesdelivery', 'tinyint', 1, ''),
('wf_sales_invoice', 'wf.salesinvoice', 'tinyint', 1, ''),
('wf_sales_payment', 'wf.salespayment', 'tinyint', 1, ''),
('wf_sales_credit', 'wf.salescredit', 'tinyint', 1, ''),
('wf_purchase_order', 'wf.purchaseorder', 'tinyint', 1, ''),
('wf_purchase_delivery', 'wf.purchasedelivery', 'tinyint', 1, ''),
('wf_purchase_invoice', 'wf.purchaseinvoice', 'tinyint', 1, ''),
('wf_purchase_payment', 'wf.purchasepayment', 'tinyint', 1, ''),
('wf_purchase_debit', 'wf.purchasedebit', 'tinyint', 1, '');

-- Updated till here in UAT on 29/03/2017
