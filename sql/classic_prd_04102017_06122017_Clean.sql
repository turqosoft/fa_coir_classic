-- phpMyAdmin SQL Dump
-- version 4.7.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 05, 2017 at 09:03 PM
-- Server version: 5.6.36
-- PHP Version: 5.6.31

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+05:30";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `classic_prd_04102017`
--

-- --------------------------------------------------------

--
-- Table structure for table `0_areas`
--

DROP TABLE IF EXISTS `0_areas`;
CREATE TABLE IF NOT EXISTS `0_areas` (
  `area_code` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(60) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`area_code`),
  UNIQUE KEY `description` (`description`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_areas`
--

INSERT INTO `0_areas` (`area_code`, `description`, `inactive`) VALUES
(1, 'USA', 0),
(2, 'Kerala', 0),
(3, 'TamilNadu', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_attachments`
--

DROP TABLE IF EXISTS `0_attachments`;
CREATE TABLE IF NOT EXISTS `0_attachments` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) NOT NULL DEFAULT '',
  `type_no` int(11) NOT NULL DEFAULT '0',
  `trans_no` int(11) NOT NULL DEFAULT '0',
  `unique_name` varchar(60) NOT NULL DEFAULT '',
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `filename` varchar(60) NOT NULL DEFAULT '',
  `filesize` int(11) NOT NULL DEFAULT '0',
  `filetype` varchar(200) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `type_no` (`type_no`,`trans_no`)
) ENGINE=MyISAM AUTO_INCREMENT=15 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_audit_trail`
--

DROP TABLE IF EXISTS `0_audit_trail`;
CREATE TABLE IF NOT EXISTS `0_audit_trail` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` smallint(6) UNSIGNED NOT NULL DEFAULT '0',
  `trans_no` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `user` smallint(6) UNSIGNED NOT NULL DEFAULT '0',
  `stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `description` varchar(60) DEFAULT NULL,
  `fiscal_year` int(11) NOT NULL,
  `gl_date` date NOT NULL DEFAULT '0000-00-00',
  `gl_seq` int(11) UNSIGNED DEFAULT NULL,
  `action` tinyint(4) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `Seq` (`fiscal_year`,`gl_date`,`gl_seq`),
  KEY `Type_and_Number` (`type`,`trans_no`),
  KEY `action` (`action`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_bank_accounts`
--

DROP TABLE IF EXISTS `0_bank_accounts`;
CREATE TABLE IF NOT EXISTS `0_bank_accounts` (
  `account_code` varchar(15) NOT NULL DEFAULT '',
  `account_type` smallint(6) NOT NULL DEFAULT '0',
  `bank_account_name` varchar(60) NOT NULL DEFAULT '',
  `bank_account_number` varchar(100) NOT NULL DEFAULT '',
  `bank_name` varchar(60) NOT NULL DEFAULT '',
  `bank_address` tinytext,
  `bank_curr_code` char(3) NOT NULL DEFAULT '',
  `dflt_curr_act` tinyint(1) NOT NULL DEFAULT '0',
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `phone_number` varchar(50) DEFAULT NULL,
  `email_id` varchar(50) DEFAULT NULL,
  `swift_code` varchar(25) DEFAULT NULL,
  `ifscode` varchar(25) DEFAULT NULL,
  `contact_person` varchar(50) DEFAULT NULL,
  `contact_mobile` varchar(25) DEFAULT NULL,
  `last_reconciled_date` timestamp NOT NULL DEFAULT '0000-00-00 00:00:00',
  `ending_reconcile_balance` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `bank_account_name` (`bank_account_name`),
  KEY `bank_account_number` (`bank_account_number`),
  KEY `account_code` (`account_code`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_bank_accounts`
--

INSERT INTO `0_bank_accounts` (`account_code`, `account_type`, `bank_account_name`, `bank_account_number`, `bank_name`, `bank_address`, `bank_curr_code`, `dflt_curr_act`, `id`, `phone_number`, `email_id`, `swift_code`, `ifscode`, `contact_person`, `contact_mobile`, `last_reconciled_date`, `ending_reconcile_balance`, `inactive`) VALUES
('1065', 3, 'Classic Petty Cash Account', 'NA', 'NA', 'Classic Coir Head Office', 'Rs', 0, 1, '', '', '', '', '', '', '0000-00-00 00:00:00', 0, 0),
('1070', 2, 'ICICI Bank', '3456789034', 'ICICI Bank', 'Kaloor,\nKochi', 'Rs', 1, 2, '+914772251551, Fax:+914772251907', 'icici@gmail.com', 'ICICI888', 'IFSC87888', 'Vivek', '9876765456', '0000-00-00 00:00:00', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_bank_trans`
--

DROP TABLE IF EXISTS `0_bank_trans`;
CREATE TABLE IF NOT EXISTS `0_bank_trans` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` smallint(6) DEFAULT NULL,
  `trans_no` int(11) DEFAULT NULL,
  `bank_act` varchar(15) NOT NULL DEFAULT '',
  `ref` varchar(40) DEFAULT NULL,
  `trans_date` date NOT NULL DEFAULT '0000-00-00',
  `amount` double DEFAULT NULL,
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `person_type_id` int(11) NOT NULL DEFAULT '0',
  `person_id` tinyblob,
  `reconciled` date DEFAULT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `bank_act` (`bank_act`,`ref`),
  KEY `type` (`type`,`trans_no`),
  KEY `bank_act_2` (`bank_act`,`reconciled`),
  KEY `bank_act_3` (`bank_act`,`trans_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_bom`
--

DROP TABLE IF EXISTS `0_bom`;
CREATE TABLE IF NOT EXISTS `0_bom` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent` char(20) NOT NULL DEFAULT '',
  `component` char(20) NOT NULL DEFAULT '',
  `workcentre_added` int(11) NOT NULL DEFAULT '0',
  `loc_code` char(5) NOT NULL DEFAULT '',
  `quantity` double NOT NULL DEFAULT '1',
  PRIMARY KEY (`parent`,`component`,`workcentre_added`,`loc_code`),
  KEY `component` (`component`),
  KEY `id` (`id`),
  KEY `loc_code` (`loc_code`),
  KEY `parent` (`parent`,`loc_code`),
  KEY `workcentre_added` (`workcentre_added`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_budget_trans`
--

DROP TABLE IF EXISTS `0_budget_trans`;
CREATE TABLE IF NOT EXISTS `0_budget_trans` (
  `counter` int(11) NOT NULL AUTO_INCREMENT,
  `type` smallint(6) NOT NULL DEFAULT '0',
  `type_no` bigint(16) NOT NULL DEFAULT '1',
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `account` varchar(15) NOT NULL DEFAULT '',
  `memo_` tinytext NOT NULL,
  `amount` double NOT NULL DEFAULT '0',
  `dimension_id` int(11) DEFAULT '0',
  `dimension2_id` int(11) DEFAULT '0',
  `person_type_id` int(11) DEFAULT NULL,
  `person_id` tinyblob,
  PRIMARY KEY (`counter`),
  KEY `Type_and_Number` (`type`,`type_no`),
  KEY `Account` (`account`,`tran_date`,`dimension_id`,`dimension2_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_chart_class`
--

DROP TABLE IF EXISTS `0_chart_class`;
CREATE TABLE IF NOT EXISTS `0_chart_class` (
  `cid` varchar(3) NOT NULL,
  `class_name` varchar(60) NOT NULL DEFAULT '',
  `ctype` tinyint(1) NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`cid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_chart_class`
--

INSERT INTO `0_chart_class` (`cid`, `class_name`, `ctype`, `inactive`) VALUES
('1', 'Assets', 1, 0),
('2', 'Liabilities', 2, 0),
('3', 'Income', 4, 0),
('4', 'Costs', 6, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_chart_master`
--

DROP TABLE IF EXISTS `0_chart_master`;
CREATE TABLE IF NOT EXISTS `0_chart_master` (
  `account_code` varchar(15) NOT NULL DEFAULT '',
  `account_code2` varchar(15) NOT NULL DEFAULT '',
  `account_name` varchar(60) NOT NULL DEFAULT '',
  `account_type` varchar(10) NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`account_code`),
  KEY `account_name` (`account_name`),
  KEY `accounts_by_type` (`account_type`,`account_code`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_chart_master`
--

INSERT INTO `0_chart_master` (`account_code`, `account_code2`, `account_name`, `account_type`, `inactive`) VALUES
('101', '101', 'Finishing Expense', '12', 0),
('1065', '', 'Petty Cash', '1', 0),
('1200', '', 'Accounts Receivables', '1', 0),
('1205', '', 'Allowance for doubtful accounts', '1', 0),
('1510', '', 'Inventory', '2', 0),
('1520', '', 'Stocks of Raw Materials', '2', 0),
('1530', '', 'Stocks of Work In Progress', '2', 0),
('1540', '', 'Stocks of Finsihed Goods', '2', 0),
('1550', '', 'Goods Received Clearing account', '2', 0),
('1820', '', 'Office Furniture &amp; Equipment', '3', 0),
('1825', '', 'Accum. Amort. -Furn. &amp; Equip.', '3', 0),
('1840', '', 'Vehicle', '3', 0),
('1845', '', 'Accum. Amort. -Vehicle', '3', 0),
('2100', '', 'Accounts Payable', '4', 0),
('2110', '', 'Accrued Income Tax', '4', 0),
('2120', '', 'Accrued Income Tax - State', '4', 0),
('2130', '', 'Accrued Franchise Tax', '4', 0),
('2140', '', 'Accrued Real &amp; Personal Prop Tax', '4', 0),
('1212', '', 'Purchase SGST 2.5', '2', 0),
('2210', '', 'Accrued Wages', '4', 0),
('2220', '', 'Accrued Comp Time', '4', 0),
('2230', '', 'Accrued Holiday Pay', '4', 0),
('2240', '', 'Accrued Vacation Pay', '4', 0),
('5815', '', 'Sundry Expenses', '12', 0),
('2320', '', 'Accr. Benefits - Stock Purchase', '4', 0),
('2330', '', 'Accr. Benefits - Med, Den', '4', 0),
('2340', '', 'Accr. Benefits - Payroll Taxes', '4', 0),
('2350', '', 'Accr. Benefits - Credit Union', '4', 0),
('2360', '', 'Accr. Benefits - Savings Bond', '4', 0),
('2370', '', 'Accr. Benefits - Garnish', '4', 0),
('2380', '', 'Accr. Benefits - Charity Cont.', '4', 0),
('2620', '', 'Bank Loans', '5', 0),
('2680', '', 'Loans from Shareholders', '5', 0),
('3350', '3360', 'Capital Account', '6', 0),
('3590', '', 'Retained Earnings - prior years', '7', 0),
('4010', '', 'Sales', '8', 0),
('4430', '', 'Shipping &amp; Handling', '9', 0),
('4440', '', 'Interest', '9', 0),
('4450', '', 'Foreign Exchange Gain', '9', 0),
('4500', '', 'Prompt Payment Discounts', '9', 0),
('4510', '', 'Discounts Given', '9', 0),
('5010', '', 'Cost of Goods Sold - Retail', '10', 0),
('5020', '', 'Material Usage Varaiance', '10', 0),
('5030', '', 'Consumable Materials', '10', 0),
('5040', '', 'Purchase price Variance', '10', 0),
('5050', '', 'Purchases of materials', '10', 0),
('5060', '', 'Discounts Received', '10', 0),
('5100', '', 'Freight', '10', 0),
('5410', '', 'Wages &amp; Salaries', '11', 0),
('5420', '', 'Wages - Overtime', '11', 0),
('5430', '', 'Benefits - Comp Time', '11', 0),
('5440', '', 'Benefits - Payroll Taxes', '11', 0),
('5450', '', 'Benefits - Workers Comp', '11', 0),
('5460', '', 'Benefits - Pension', '11', 0),
('5470', '', 'Benefits - General Benefits', '11', 0),
('5510', '', 'Inc Tax Exp', '11', 0),
('5520', '', 'Inc Tax Exp - State', '11', 0),
('5530', '', 'Taxes - Real Estate', '11', 0),
('5540', '', 'Taxes - Personal Property', '11', 0),
('5550', '', 'Taxes - Franchise', '11', 0),
('5560', '', 'Taxes - Foreign Withholding', '11', 0),
('5610', '', 'Accounting &amp; Legal', '12', 0),
('5615', '', 'Advertising &amp; Promotions', '12', 0),
('5620', '', 'Bad Debts', '12', 0),
('5660', '', 'Amortization Expense', '12', 0),
('5685', '', 'Insurance', '12', 0),
('5690', '', 'Interest &amp; Bank Charges', '12', 0),
('5700', '', 'Office Supplies', '12', 0),
('5760', '', 'Rent', '12', 0),
('5765', '', 'Repair &amp; Maintenance', '12', 0),
('5780', '', 'Telephone', '12', 0),
('5785', '', 'Traveling Expense', '12', 0),
('5790', '', 'Utilities', '12', 0),
('5795', '', 'Registrations', '12', 0),
('5800', '', 'Licenses', '12', 0),
('5810', '', 'Foreign Exchange Loss', '12', 0),
('9990', '', 'Year Profit/Loss', '12', 0),
('1070', '', 'Current Account', '1', 0),
('1810', '1810', 'Opening Balance', '3', 0),
('3070', '', 'Printing and Stationery', '12', 0),
('3080', '', 'Postage and Courier', '12', 0),
('3090', '', 'Loading and Unloading', '10', 0),
('6000', '', 'ARC', '13', 0),
('6001', '', 'APS', '13', 0),
('7010', '', 'Vehicle Expence', '12', 0),
('2390', '', 'Cash Credit Account', '4', 0),
('2400', '', 'Packing Credit Disbursement Account', '4', 0),
('2410', '', 'Packing Credit Account', '4', 0),
('1080', '', 'Export Bill Account', '1', 0),
('1210', '', 'Tax Paid on Purchase', '2', 0),
('2152', '', 'Sales SGST 2.5', '4', 0),
('5120', '', 'Stenciling Charges', '10', 0),
('5115', '', 'Container Stuffing Charges', '10', 0),
('1850', '', 'Plant and Machinery', '3', 0),
('9991', '', 'Sampling Expenses', '12', 0),
('9992', '', 'Transporting Charges', '12', 0),
('9993', '', ' Donations', '12', 0),
('9994', '', 'International Fair Participation Expenses', '12', 0),
('9995', '', 'Factory Food Expenses', '12', 0),
('5820', '', 'Packing and Finishing Charges', '12', 0),
('4530', '', 'Purchase Service Charges', '9', 0),
('4540', '', 'Passing Charges', '9', 0),
('4550', '', 'Sales Service Charges', '9', 0),
('2170', '', 'TDS on Purchase', '4', 0),
('1090', '', 'Savings Account At SBI', '1', 0),
('1095', '', 'Current Account at Union Bank', '1', 0),
('4555', '', 'Tourist Entrance Fee', '9', 0),
('4560', '', 'Miscellaneous Income', '9', 0),
('1211', '', 'Purchase Tax 14.5', '2', 0),
('5766', '', 'Vehice Repairs &amp; Maintenance', '12', 0),
('5125', '', 'Weaving Charges', '10', 0),
('1206', '', 'Loan to Employees', '1', 0),
('1213', '', 'Purchase SGST 6', '2', 0),
('1214', '', 'Purchase SGST 9', '2', 0),
('1215', '', 'Purchase SGST 14', '2', 0),
('1216', '', 'Purchase CGST 2.5', '2', 0),
('1217', '', 'Purchase CGST 6', '2', 0),
('1218', '', 'Purchase CGST 9', '2', 0),
('1219', '', 'Purchase CGST 14', '2', 0),
('1220', '', 'Purchase IGST 5', '2', 0),
('1221', '', 'Purchase IGST 12', '2', 0),
('1222', '', 'Purchase IGST 18', '2', 0),
('1223', '', 'Purchase IGST 28', '2', 0),
('2153', '', 'Sales SGST 6', '4', 0),
('2154', '', 'Sales SGST 9', '4', 0),
('2155', '', 'Sales SGST 14', '4', 0),
('2156', '', 'Sales CGST 2.5', '4', 0),
('2157', '', 'Sales CGST 6', '4', 0),
('2158', '', 'Sales CGST 9', '4', 0),
('2159', '', 'Sales CGST 14', '4', 0),
('2160', '', 'Sales IGST 5', '4', 0),
('2161', '', 'Sales IGST 12', '4', 0),
('2162', '', 'Sales IGST 18', '4', 0),
('2163', '', 'Sales IGST 28', '4', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_chart_types`
--

DROP TABLE IF EXISTS `0_chart_types`;
CREATE TABLE IF NOT EXISTS `0_chart_types` (
  `id` varchar(10) NOT NULL,
  `name` varchar(60) NOT NULL DEFAULT '',
  `class_id` varchar(3) NOT NULL DEFAULT '',
  `parent` varchar(10) NOT NULL DEFAULT '-1',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `name` (`name`),
  KEY `class_id` (`class_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_chart_types`
--

INSERT INTO `0_chart_types` (`id`, `name`, `class_id`, `parent`, `inactive`) VALUES
('1', 'Current Assets', '1', '', 0),
('2', 'Inventory Assets', '1', '', 0),
('3', 'Fixed Assets', '1', '', 0),
('4', 'Current Liabilities', '2', '', 0),
('5', 'Long Term Liabilities', '2', '', 0),
('6', 'Share Capital', '2', '', 0),
('7', 'Retained Earnings', '2', '', 0),
('8', 'Sales Revenue', '3', '', 0),
('9', 'Other Revenue', '3', '', 0),
('10', 'Cost of Goods Sold', '4', '', 0),
('11', 'Payroll Expenses', '4', '', 0),
('12', 'General &amp; Administrative expenses', '4', '', 0),
('13', 'Creditors for Freight', '2', '4', 0),
('14', 'Capital Account', '2', '6', 0),
('15', 'Sundry Creditors', '2', '4', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_checklist_master`
--

DROP TABLE IF EXISTS `0_checklist_master`;
CREATE TABLE IF NOT EXISTS `0_checklist_master` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `checklist_item` varchar(60) NOT NULL,
  `checklist_description` varchar(200) NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` smallint(6) NOT NULL,
  `created_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `updated_by` smallint(6) NOT NULL DEFAULT '0',
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=23 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_checklist_master`
--

INSERT INTO `0_checklist_master` (`id`, `checklist_item`, `checklist_description`, `inactive`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES
(2, 'Sales Order', 'Create Sales Order using PO from Buyer Modified', 0, 1, '2017-04-17 14:11:28', 1, '2017-04-17 14:11:42'),
(5, 'Purchase Order for Raw Materials', 'Purchase Order for Raw Materials', 0, 1, '2017-08-06 21:37:47', 0, '0000-00-00 00:00:00'),
(6, 'Purchase Order for Semi Finished Mats', 'Purchase Order for Semi Finished Mats', 0, 1, '2017-08-06 21:38:08', 0, '0000-00-00 00:00:00'),
(7, 'Purchase Order for Finished Mats', 'Purchase Order for Finished Mats', 0, 1, '2017-08-06 21:38:24', 0, '0000-00-00 00:00:00'),
(8, 'Landing of Raw Materials', 'Landing of Raw Materials', 0, 1, '2017-08-06 21:39:35', 0, '0000-00-00 00:00:00'),
(9, 'Landing of Semi Finished Mats', 'Landing of Semi Finished Mats', 0, 1, '2017-08-06 21:39:48', 0, '0000-00-00 00:00:00'),
(10, 'Landing of Finished Mats', 'Landing of Finished Mats', 0, 1, '2017-08-06 21:40:01', 0, '0000-00-00 00:00:00'),
(11, 'Invoice for Purchase Deliveries', 'Invoice for Purchase Deliveries', 0, 1, '2017-08-06 21:41:14', 0, '0000-00-00 00:00:00'),
(12, 'Payment for Purchase Invoices', 'Payment for Purchase Invoices', 0, 1, '2017-08-06 21:41:28', 0, '0000-00-00 00:00:00'),
(13, 'Work Order for Stencling', 'Work Order for Stencling', 0, 1, '2017-08-06 21:41:57', 0, '0000-00-00 00:00:00'),
(14, 'Service Order for Stencling', 'Service Order for Stencling', 0, 1, '2017-08-06 21:42:10', 0, '0000-00-00 00:00:00'),
(15, 'Issue Items to Stencling Work Order', 'Issue Items to Stencling Work Order', 0, 1, '2017-08-06 21:43:00', 0, '0000-00-00 00:00:00'),
(16, 'Release Stencling Work Order', 'Release Stencling Work Order', 0, 1, '2017-08-06 21:43:10', 0, '0000-00-00 00:00:00'),
(17, 'Add Costs for Work Order', 'Add Costs for Work Order', 0, 1, '2017-08-06 21:43:23', 0, '0000-00-00 00:00:00'),
(18, 'Produce Work Order Items', 'Produce Work Order Items', 0, 1, '2017-08-06 21:43:35', 0, '0000-00-00 00:00:00'),
(19, 'Issue Items for Service Order', 'Issue Items for Service Order', 0, 1, '2017-08-06 21:44:08', 0, '0000-00-00 00:00:00'),
(20, 'Receive Items from Service Order', 'Receive Items from Service Order', 0, 1, '2017-08-06 21:44:21', 0, '0000-00-00 00:00:00'),
(21, 'Invoice against Service Order', 'Invoice against Service Order', 0, 1, '2017-08-06 21:44:45', 0, '0000-00-00 00:00:00'),
(22, 'Payment for Service Order Invoice', 'Payment for Service Order Invoice', 0, 1, '2017-08-06 21:45:03', 0, '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `0_checklist_status`
--

DROP TABLE IF EXISTS `0_checklist_status`;
CREATE TABLE IF NOT EXISTS `0_checklist_status` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `status_item` varchar(60) NOT NULL,
  `status_item_description` varchar(200) NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` smallint(6) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `updated_by` smallint(6) NOT NULL DEFAULT '0',
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_checklist_status`
--

INSERT INTO `0_checklist_status` (`id`, `status_item`, `status_item_description`, `inactive`, `created_by`, `created_at`, `updated_by`, `updated_at`) VALUES
(1, 'New', 'New Status', 0, 1, '2017-04-17 15:00:10', 0, '0000-00-00 00:00:00'),
(2, 'Open', 'Open status', 0, 1, '2017-04-17 15:00:41', 0, '0000-00-00 00:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `0_comments`
--

DROP TABLE IF EXISTS `0_comments`;
CREATE TABLE IF NOT EXISTS `0_comments` (
  `type` int(11) NOT NULL DEFAULT '0',
  `id` int(11) NOT NULL DEFAULT '0',
  `date_` date DEFAULT '0000-00-00',
  `memo_` tinytext,
  `misc_` text,
  KEY `type_and_id` (`type`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;


-- --------------------------------------------------------

--
-- Table structure for table `0_credit_status`
--

DROP TABLE IF EXISTS `0_credit_status`;
CREATE TABLE IF NOT EXISTS `0_credit_status` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reason_description` char(100) NOT NULL DEFAULT '',
  `dissallow_invoices` tinyint(1) NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `reason_description` (`reason_description`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_credit_status`
--

INSERT INTO `0_credit_status` (`id`, `reason_description`, `dissallow_invoices`, `inactive`) VALUES
(1, 'Good History', 0, 0),
(2, 'No more work until payment received', 1, 0),
(3, 'In liquidation', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_crm_categories`
--

DROP TABLE IF EXISTS `0_crm_categories`;
CREATE TABLE IF NOT EXISTS `0_crm_categories` (
  `id` int(11) NOT NULL AUTO_INCREMENT COMMENT 'pure technical key',
  `type` varchar(20) NOT NULL COMMENT 'contact type e.g. customer',
  `action` varchar(20) NOT NULL COMMENT 'detailed usage e.g. department',
  `name` varchar(30) NOT NULL COMMENT 'for category selector',
  `description` tinytext NOT NULL COMMENT 'usage description',
  `system` tinyint(1) NOT NULL DEFAULT '0' COMMENT 'nonzero for core system usage',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `type` (`type`,`action`),
  UNIQUE KEY `type_2` (`type`,`name`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_crm_categories`
--

INSERT INTO `0_crm_categories` (`id`, `type`, `action`, `name`, `description`, `system`, `inactive`) VALUES
(1, 'cust_branch', 'general', 'General', 'General contact data for customer branch (overrides company setting)', 1, 0),
(2, 'cust_branch', 'invoice', 'Invoices', 'Invoice posting (overrides company setting)', 1, 0),
(3, 'cust_branch', 'order', 'Orders', 'Order confirmation (overrides company setting)', 1, 0),
(4, 'cust_branch', 'delivery', 'Deliveries', 'Delivery coordination (overrides company setting)', 1, 0),
(5, 'customer', 'general', 'General', 'General contact data for customer', 1, 0),
(6, 'customer', 'order', 'Orders', 'Order confirmation', 1, 0),
(7, 'customer', 'delivery', 'Deliveries', 'Delivery coordination', 1, 0),
(8, 'customer', 'invoice', 'Invoices', 'Invoice posting', 1, 0),
(9, 'supplier', 'general', 'General', 'General contact data for supplier', 1, 0),
(10, 'supplier', 'order', 'Orders', 'Order confirmation', 1, 0),
(11, 'supplier', 'delivery', 'Deliveries', 'Delivery coordination', 1, 0),
(12, 'supplier', 'invoice', 'Invoices', 'Invoice posting', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_crm_contacts`
--

DROP TABLE IF EXISTS `0_crm_contacts`;
CREATE TABLE IF NOT EXISTS `0_crm_contacts` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `person_id` int(11) NOT NULL DEFAULT '0' COMMENT 'foreign key to crm_contacts',
  `type` varchar(20) NOT NULL COMMENT 'foreign key to crm_categories',
  `action` varchar(20) NOT NULL COMMENT 'foreign key to crm_categories',
  `entity_id` varchar(11) DEFAULT NULL COMMENT 'entity id in related class table',
  PRIMARY KEY (`id`),
  KEY `type` (`type`,`action`)
) ENGINE=InnoDB AUTO_INCREMENT=67 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_crm_contacts`
--

INSERT INTO `0_crm_contacts` (`id`, `person_id`, `type`, `action`, `entity_id`) VALUES
(1, 1, 'supplier', 'general', '1'),
(2, 2, 'cust_branch', 'general', '61'),
(3, 3, 'cust_branch', 'general', '1'),
(4, 4, 'supplier', 'general', '2'),
(5, 5, 'cust_branch', 'general', '2'),
(6, 6, 'cust_branch', 'general', '3'),
(7, 7, 'cust_branch', 'general', '4'),
(8, 8, 'cust_branch', 'general', '5'),
(9, 9, 'cust_branch', 'general', '6'),
(10, 10, 'cust_branch', 'general', '7'),
(11, 11, 'cust_branch', 'general', '8'),
(12, 12, 'cust_branch', 'general', '9'),
(14, 14, 'supplier', 'general', '3'),
(15, 15, 'supplier', 'general', '4'),
(16, 16, 'supplier', 'general', '5'),
(19, 19, 'supplier', 'general', '6'),
(20, 20, 'cust_branch', 'general', '13'),
(21, 21, 'supplier', 'general', '7'),
(22, 22, 'customer', 'delivery', '5'),
(23, 23, 'supplier', 'general', '8'),
(24, 24, 'supplier', 'general', '9'),
(25, 18, 'cust_branch', 'general', '12'),
(26, 13, 'cust_branch', 'general', '10'),
(27, 17, 'cust_branch', 'general', '11'),
(28, 25, 'supplier', 'general', '10'),
(29, 26, 'supplier', 'general', '11'),
(30, 27, 'cust_branch', 'general', '14'),
(31, 28, 'cust_branch', 'general', '15'),
(32, 29, 'cust_branch', 'general', '16'),
(33, 30, 'supplier', 'general', '12'),
(34, 31, 'cust_branch', 'general', '17'),
(35, 32, 'cust_branch', 'general', '18'),
(36, 33, 'supplier', 'general', '13'),
(37, 34, 'supplier', 'general', '14'),
(38, 35, 'cust_branch', 'general', '19'),
(39, 36, 'supplier', 'general', '15'),
(40, 37, 'supplier', 'general', '16'),
(41, 38, 'cust_branch', 'general', '20'),
(42, 39, 'supplier', 'general', '17'),
(43, 40, 'supplier', 'general', '18'),
(44, 41, 'supplier', 'general', '19'),
(45, 42, 'supplier', 'general', '20'),
(46, 43, 'supplier', 'general', '21'),
(47, 44, 'supplier', 'general', '22'),
(48, 45, 'supplier', 'general', '23'),
(49, 46, 'supplier', 'general', '24'),
(50, 47, 'supplier', 'general', '25'),
(51, 48, 'supplier', 'general', '26'),
(52, 49, 'cust_branch', 'general', '21'),
(53, 50, 'cust_branch', 'general', '22'),
(54, 51, 'supplier', 'general', '27'),
(55, 52, 'supplier', 'general', '28'),
(56, 53, 'supplier', 'general', '29'),
(57, 54, 'supplier', 'general', '30'),
(58, 55, 'supplier', 'general', '31'),
(59, 56, 'supplier', 'general', '32'),
(60, 57, 'supplier', 'general', '33'),
(61, 58, 'cust_branch', 'general', '23'),
(62, 59, 'cust_branch', 'general', '24'),
(63, 60, 'cust_branch', 'general', '25'),
(64, 61, 'cust_branch', 'general', '26'),
(65, 62, 'cust_branch', 'general', '27'),
(66, 63, 'supplier', 'general', '34');

-- --------------------------------------------------------

--
-- Table structure for table `0_crm_persons`
--

DROP TABLE IF EXISTS `0_crm_persons`;
CREATE TABLE IF NOT EXISTS `0_crm_persons` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `ref` varchar(30) NOT NULL,
  `name` varchar(60) NOT NULL,
  `name2` varchar(60) DEFAULT NULL,
  `address` tinytext,
  `phone` varchar(30) DEFAULT NULL,
  `phone2` varchar(30) DEFAULT NULL,
  `fax` varchar(30) DEFAULT NULL,
  `email` varchar(100) DEFAULT NULL,
  `lang` char(5) DEFAULT NULL,
  `notes` tinytext NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `ref` (`ref`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_crm_persons`
--

INSERT INTO `0_crm_persons` (`id`, `ref`, `name`, `name2`, `address`, `phone`, `phone2`, `fax`, `email`, `lang`, `notes`, `inactive`) VALUES
(38, 'Z &amp; T SOUTH AFRICA', 'Z &amp; T', '', 'SOUTH AFRICA', '', '', '', '', '', '', 0),
(39, 'SAJI', '', '', '', '', '', '', '', '', '', 0),
(40, 'BIJU', '', '', '', '', '', '', '', '', '', 0),
(41, 'REKHA', '', '', '', '', '', '', '', '', '', 0),
(42, 'PRASANNAN', '', '', '', '', '', '', '', '', '', 0),
(43, 'SURESH', '', '', '', '', '', '', '', '', '', 0),
(44, 'PRASAD', '', '', '', '', '', '', '', '', '', 0),
(45, 'MAHESH', '', '', '', '', '', '', '', '', '', 0),
(46, 'CHERUVARANAM SOCIETY', '', '', '', '', '', '', '', '', '', 0),
(47, 'ANEESH', '', '', '', '', '', '', '', '', '', 0),
(48, 'ANEESH', '', '', '', '', '', '', '', '', '', 0),
(49, 'H B X,UAE', 'H B X, UAE', '', '', '', '', '', '', '', '', 0),
(50, 'A.C.L, UK', 'A.C.L, UK', '', '', '', '', '', '', '', '', 0),
(51, 'P V COIR', '', '', '', '', '', '', '', '', '', 0),
(52, 'S N COIR', '', '', '', '', '', '', '', '', '', 0),
(53, 'KARTHIKA', '', '', '', '', '', '', '', '', '', 0),
(54, 'ADENS ', '', '', '', '', '', '', '', '', '', 0),
(55, 'PUTHENPARAMPIL', '', '', '', '', '', '', '', '', '', 0),
(56, 'AFT', '', '', '', '', '', '', '', '', '', 0),
(57, 'CEEKAY INDUSTRIES', '', '', '', '', '', '', '', '', '', 0),
(58, 'R.U.C,USA', 'R.U.C,USA', '', '', '', '', '', '', '', '', 0),
(59, 'R.B.X,SOUTH AFRICA', 'R.B.X, SOUTH AFRICA', '', 'R.B.X, SOUTH AFRICA', '', '', '', '', '', '', 0),
(60, 'C.S.P,USA', 'C.S.P,USA', '', 'C.S.P,USA', '', '', '', '', '', '', 0),
(61, 'M.M.INC, USA', 'M.M.INC, USA', '', 'M.M.INC, USA', '', '', '', '', '', '', 0),
(62, 'S.F.V.H, USA', 'S.F.V.H, USA', '', 'S.F.V.H, USA', '', '', '', '', '', '', 0),
(63, 'THILAKAN', '', '', '', '', '', '', '', '', '', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_currencies`
--

DROP TABLE IF EXISTS `0_currencies`;
CREATE TABLE IF NOT EXISTS `0_currencies` (
  `currency` varchar(60) NOT NULL DEFAULT '',
  `curr_abrev` char(3) NOT NULL DEFAULT '',
  `curr_symbol` varchar(10) NOT NULL DEFAULT '',
  `country` varchar(100) NOT NULL DEFAULT '',
  `hundreds_name` varchar(15) NOT NULL DEFAULT '',
  `auto_update` tinyint(1) NOT NULL DEFAULT '1',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`curr_abrev`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_currencies`
--

INSERT INTO `0_currencies` (`currency`, `curr_abrev`, `curr_symbol`, `country`, `hundreds_name`, `auto_update`, `inactive`) VALUES
('India Rupee', 'Rs', 'Rs.', 'India', 'Paise', 0, 0),
('Dollar', 'USD', '$', 'United States of America', 'Cent', 0, 0),
('Pound', 'PND', 'Pn', 'United Kingdom', 'Pence', 0, 0),
('Euro', 'EUR', 'E', 'European Union', 'Cents', 0, 0),
('Yen', 'Yen', 'Yen', 'Japan', 'Sen', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_cust_allocations`
--

DROP TABLE IF EXISTS `0_cust_allocations`;
CREATE TABLE IF NOT EXISTS `0_cust_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amt` double UNSIGNED DEFAULT NULL,
  `date_alloc` date NOT NULL DEFAULT '0000-00-00',
  `trans_no_from` int(11) DEFAULT NULL,
  `trans_type_from` int(11) DEFAULT NULL,
  `trans_no_to` int(11) DEFAULT NULL,
  `trans_type_to` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `From` (`trans_type_from`,`trans_no_from`),
  KEY `To` (`trans_type_to`,`trans_no_to`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_cust_branch`
--

DROP TABLE IF EXISTS `0_cust_branch`;
CREATE TABLE IF NOT EXISTS `0_cust_branch` (
  `branch_code` int(11) NOT NULL AUTO_INCREMENT,
  `debtor_no` int(11) NOT NULL DEFAULT '0',
  `br_name` varchar(60) NOT NULL DEFAULT '',
  `branch_ref` varchar(30) NOT NULL DEFAULT '',
  `br_address` tinytext NOT NULL,
  `area` int(11) DEFAULT NULL,
  `salesman` int(11) NOT NULL DEFAULT '0',
  `contact_name` varchar(60) NOT NULL DEFAULT '',
  `default_location` varchar(5) NOT NULL DEFAULT '',
  `tax_group_id` int(11) DEFAULT NULL,
  `sales_account` varchar(15) NOT NULL DEFAULT '',
  `sales_discount_account` varchar(15) NOT NULL DEFAULT '',
  `receivables_account` varchar(15) NOT NULL DEFAULT '',
  `payment_discount_account` varchar(15) NOT NULL DEFAULT '',
  `default_ship_via` int(11) NOT NULL DEFAULT '1',
  `disable_trans` tinyint(4) NOT NULL DEFAULT '0',
  `br_post_address` tinytext NOT NULL,
  `group_no` int(11) NOT NULL DEFAULT '0',
  `notes` tinytext NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `next_ref` int(10) NOT NULL DEFAULT '1' COMMENT 'Added for coirweb',
  `delivery_next_ref` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`branch_code`,`debtor_no`),
  KEY `branch_code` (`branch_code`),
  KEY `branch_ref` (`branch_ref`),
  KEY `group_no` (`group_no`)
) ENGINE=MyISAM AUTO_INCREMENT=28 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_cust_branch`
--

INSERT INTO `0_cust_branch` (`branch_code`, `debtor_no`, `br_name`, `branch_ref`, `br_address`, `area`, `salesman`, `contact_name`, `default_location`, `tax_group_id`, `sales_account`, `sales_discount_account`, `receivables_account`, `payment_discount_account`, `default_ship_via`, `disable_trans`, `br_post_address`, `group_no`, `notes`, `inactive`, `next_ref`, `delivery_next_ref`) VALUES
(20, 13, 'Z &amp; T SOUTH AFRICA', 'Z &amp; T', 'SOUTH AFRICA', 2, 1, '', 'POL', 1, '', '4510', '1200', '4500', 1, 0, 'SOUTH AFRICA', 0, '', 0, 1, 1),
(21, 14, 'H B X,UAE', 'H B X, UAE', '', 2, 1, '', 'POL', 3, '', '4510', '1200', '4500', 1, 0, '', 0, '', 0, 1, 1),
(22, 15, 'A.C.L, UK', 'A.C.L, UK', '', 2, 1, '', 'POL', 1, '', '4510', '1200', '4500', 1, 0, '', 0, '', 0, 1, 1),
(23, 16, 'R.U.C,USA', 'R.U.C,USA', '', 2, 1, '', 'POL', 1, '', '4510', '1200', '4500', 1, 0, '', 0, '', 0, 1, 1),
(24, 17, 'R.B.X,SOUTH AFRICA', 'R.B.X, SOUTH AFRICA', 'R.B.X, SOUTH AFRICA', 2, 1, '', 'POL', 1, '', '4510', '1200', '4500', 1, 0, 'R.B.X, SOUTH AFRICA', 0, '', 0, 1, 1),
(25, 18, 'C.S.P,USA', 'C.S.P,USA', 'C.S.P,USA', 2, 1, '', 'POL', 1, '', '4510', '1200', '4500', 1, 0, 'C.S.P,USA', 0, '', 0, 1, 1),
(26, 19, 'M.M.INC, USA', 'M.M.INC, USA', 'M.M.INC, USA', 2, 1, '', 'POL', 1, '', '4510', '1200', '4500', 1, 0, 'M.M.INC, USA', 0, '', 0, 1, 1),
(27, 20, 'S.F.V.H, USA', 'S.F.V.H, USA', 'S.F.V.H, USA', 2, 1, '', 'POL', 1, '', '4510', '1200', '4500', 1, 0, 'S.F.V.H, USA', 0, '', 0, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `0_cust_transaction_notes`
--

DROP TABLE IF EXISTS `0_cust_transaction_notes`;
CREATE TABLE IF NOT EXISTS `0_cust_transaction_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_type` int(11) NOT NULL,
  `trans_no` int(11) NOT NULL,
  `notes_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_user_id` int(11) NOT NULL,
  `notes` mediumtext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_dashboard_reminders`
--

DROP TABLE IF EXISTS `0_dashboard_reminders`;
CREATE TABLE IF NOT EXISTS `0_dashboard_reminders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role_id` int(11) NOT NULL,
  `next_date` date NOT NULL,
  `description` text,
  `frequency` varchar(20) NOT NULL,
  `param` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Table structure for table `0_dashboard_widgets`
--

DROP TABLE IF EXISTS `0_dashboard_widgets`;
CREATE TABLE IF NOT EXISTS `0_dashboard_widgets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `app` varchar(50) NOT NULL,
  `column_id` int(11) NOT NULL,
  `sort_no` int(11) NOT NULL,
  `collapsed` tinyint(1) NOT NULL,
  `widget` varchar(100) NOT NULL,
  `description` varchar(100) NOT NULL,
  `param` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=45 DEFAULT CHARSET=utf8;

--
-- Dumping data for table `0_dashboard_widgets`
--

INSERT INTO `0_dashboard_widgets` (`id`, `user_id`, `app`, `column_id`, `sort_no`, `collapsed`, `widget`, `description`, `param`) VALUES
(1, 1, 'AP', 1, 1, 0, 'weeklysales', 'Top 10 Sales Weeks', '{&quot;top&quot;:&quot;10&quot;,&quot;orderby&quot;:&quot;Gross Sales&quot;,&quot;orderby_seq&quot;:&quot;desc&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;dm.payment_terms = -1&quot;}'),
(2, 1, 'AP', 1, 0, 0, 'weeklysales', 'Weekly Sales', '{&quot;top&quot;:&quot;&quot;,&quot;orderby&quot;:&quot;Week End&quot;,&quot;orderby_seq&quot;:&quot;asc&quot;,&quot;graph_type&quot;:&quot;LineChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(3, 1, 'AP', 2, 1, 0, 'weeklysales', 'Lowest weeks sales', '{&quot;top&quot;:&quot;10&quot;,&quot;orderby&quot;:&quot;Gross Sales&quot;,&quot;orderby_seq&quot;:&quot;asc&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(6, 1, 'AP', 2, 0, 0, 'dailysales', 'Daily Sales', '{&quot;top&quot;:&quot;10&quot;,&quot;data_filter&quot;:&quot;dm.payment_terms = -1&quot;,&quot;graph_type&quot;:&quot;LineChart&quot;}'),
(7, 1, 'orders', 1, 0, 0, 'customers', 'Top 10 Customers', '{&quot;top&quot;:&quot;10&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;Table&quot;}'),
(9, 1, 'orders', 1, 1, 0, 'salesinvoices', 'Overdue invoices', '{&quot;data_filter&quot;:&quot;&quot;}'),
(10, 1, 'AP', 1, 0, 0, 'suppliers', 'Top 10 Suppliers', '{&quot;top&quot;:&quot;&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;Table&quot;}'),
(11, 1, 'AP', 2, 0, 0, 'suppliers', 'Top 10 Suppliers', '{&quot;top&quot;:&quot;&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(12, 1, 'GL', 2, 1, 0, 'glreturn', 'Return', '{&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(13, 1, 'GL', 2, 0, 0, 'glreturn', 'Return', '{&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(14, 1, 'stock', 1, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;stock&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(15, 1, 'stock', 2, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;stock&quot;,&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(16, 1, 'manuf', 1, 0, 0, 'items', 'Top 10 items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;manuf&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(17, 1, 'manuf', 2, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;manuf&quot;,&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(18, 1, 'orders', 2, 0, 0, 'customers', 'Top 10 Customers', '{&quot;top&quot;:&quot;&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(19, 1, 'GL', 2, 2, 0, 'bankbalances', 'Bank Balances', '{&quot;data_filter&quot;:&quot;&quot;}'),
(20, 1, 'GL', 1, 1, 0, 'dailybankbalances', 'Daily Current Account Balance', '{&quot;days_past&quot;:&quot;&quot;,&quot;days_future&quot;:&quot;&quot;,&quot;bank_act&quot;:&quot;0&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(21, 1, 'GL', 1, 0, 0, 'banktransactions', 'Current Account Transactions', '{&quot;days_past&quot;:&quot;15&quot;,&quot;days_future&quot;:&quot;15&quot;,&quot;bank_act&quot;:&quot;0&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(22, 2, 'AP', 1, 1, 0, 'weeklysales', 'Top 10 Sales Weeks', '{&quot;top&quot;:&quot;10&quot;,&quot;orderby&quot;:&quot;Gross Sales&quot;,&quot;orderby_seq&quot;:&quot;desc&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;dm.payment_terms = -1&quot;}'),
(23, 2, 'AP', 1, 0, 0, 'weeklysales', 'Weekly Sales', '{&quot;top&quot;:&quot;&quot;,&quot;orderby&quot;:&quot;Week End&quot;,&quot;orderby_seq&quot;:&quot;asc&quot;,&quot;graph_type&quot;:&quot;LineChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(24, 2, 'AP', 2, 1, 0, 'weeklysales', 'Lowest weeks sales', '{&quot;top&quot;:&quot;10&quot;,&quot;orderby&quot;:&quot;Gross Sales&quot;,&quot;orderby_seq&quot;:&quot;asc&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(25, 2, 'AP', 2, 0, 0, 'dailysales', 'Daily Sales', '{&quot;top&quot;:&quot;10&quot;,&quot;data_filter&quot;:&quot;dm.payment_terms = -1&quot;,&quot;graph_type&quot;:&quot;LineChart&quot;}'),
(26, 2, 'orders', 1, 0, 0, 'customers', 'Top 10 Customers', '{&quot;top&quot;:&quot;10&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;Table&quot;}'),
(27, 2, 'orders', 1, 1, 0, 'salesinvoices', 'Overdue invoices', '{&quot;data_filter&quot;:&quot;&quot;}'),
(28, 2, 'AP', 1, 0, 0, 'suppliers', 'Top 10 Suppliers', '{&quot;top&quot;:&quot;&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;Table&quot;}'),
(29, 2, 'AP', 2, 0, 0, 'suppliers', 'Top 10 Suppliers', '{&quot;top&quot;:&quot;&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(30, 2, 'GL', 2, 1, 0, 'glreturn', 'Return', '{&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(31, 2, 'GL', 2, 0, 0, 'glreturn', 'Return', '{&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(32, 2, 'stock', 1, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;stock&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(33, 2, 'stock', 2, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;stock&quot;,&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(34, 2, 'manuf', 1, 0, 0, 'items', 'Top 10 items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;manuf&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(35, 2, 'manuf', 2, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;manuf&quot;,&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(36, 2, 'orders', 2, 0, 0, 'customers', 'Top 10 Customers', '{&quot;top&quot;:&quot;&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(37, 2, 'GL', 2, 2, 0, 'bankbalances', 'Bank Balances', '{&quot;data_filter&quot;:&quot;&quot;}'),
(38, 2, 'GL', 1, 1, 0, 'dailybankbalances', 'Daily Current Account Balance', '{&quot;days_past&quot;:&quot;&quot;,&quot;days_future&quot;:&quot;&quot;,&quot;bank_act&quot;:&quot;0&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(39, 2, 'GL', 1, 0, 0, 'banktransactions', 'Current Account Transactions', '{&quot;days_past&quot;:&quot;15&quot;,&quot;days_future&quot;:&quot;15&quot;,&quot;bank_act&quot;:&quot;0&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(40, 1, 'Dashboard', 1, 0, 0, 'customers', 'Top Customers', '{&quot;top&quot;:&quot;5&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(42, 1, 'Dashboard', 2, 0, 0, 'suppliers', 'Top Suppliers', '{&quot;top&quot;:&quot;5&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(43, 1, 'Dashboard', 2, 1, 0, 'salesinvoices', 'Overdue Invoices', '{&quot;data_filter&quot;:&quot;&quot;}'),
(44, 1, 'Dashboard', 1, 1, 0, 'purchasesinvoices', 'Overdue Purchase Invoices', '{&quot;data_filter&quot;:&quot;&quot;}');

-- --------------------------------------------------------

--
-- Table structure for table `0_debtors_master`
--

DROP TABLE IF EXISTS `0_debtors_master`;
CREATE TABLE IF NOT EXISTS `0_debtors_master` (
  `debtor_no` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) NOT NULL DEFAULT '',
  `debtor_ref` varchar(30) NOT NULL,
  `address` tinytext,
  `tax_id` varchar(55) NOT NULL DEFAULT '',
  `curr_code` char(3) NOT NULL DEFAULT '',
  `sales_type` int(11) NOT NULL DEFAULT '1',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `credit_status` int(11) NOT NULL DEFAULT '0',
  `payment_terms` int(11) DEFAULT NULL,
  `discount` double NOT NULL DEFAULT '0',
  `pymt_discount` double NOT NULL DEFAULT '0',
  `credit_limit` float NOT NULL DEFAULT '1000',
  `notes` tinytext NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `cust_member_number` varchar(50) DEFAULT NULL,
  `next_quo_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Quotation',
  `next_so_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Sales Order',
  `next_del_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Sales Delivery',
  `next_inv_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Sales Invoice',
  `next_cn_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Credit Note',
  `next_rcpt_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Receipt',
  PRIMARY KEY (`debtor_no`),
  UNIQUE KEY `debtor_ref` (`debtor_ref`),
  KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=21 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_debtors_master`
--

INSERT INTO `0_debtors_master` (`debtor_no`, `name`, `debtor_ref`, `address`, `tax_id`, `curr_code`, `sales_type`, `dimension_id`, `dimension2_id`, `credit_status`, `payment_terms`, `discount`, `pymt_discount`, `credit_limit`, `notes`, `inactive`, `cust_member_number`, `next_quo_ref`, `next_so_ref`, `next_del_ref`, `next_inv_ref`, `next_cn_ref`, `next_rcpt_ref`) VALUES
(13, 'Z &amp; T SOUTH AFRICA', 'Z &amp; T', 'SOUTH AFRICA', '', 'USD', 1, 0, 0, 1, 7, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0),
(14, 'H B X,UAE', 'H B X, UAE', '', '', 'USD', 1, 0, 0, 1, 11, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0),
(15, 'A.C.L, UK', 'A.C.L, UK', '', '', 'USD', 1, 0, 0, 1, 7, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0),
(16, 'R.U.C,USA', 'R.U.C,USA', '', '', 'USD', 1, 0, 0, 1, 8, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0),
(17, 'R.B.X,SOUTH AFRICA', 'R.B.X, SOUTH AFRICA', 'R.B.X, SOUTH AFRICA', '', 'USD', 1, 0, 0, 1, 11, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0),
(18, 'C.S.P,USA', 'C.S.P,USA', 'C.S.P,USA', '', 'USD', 1, 0, 0, 1, 11, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0),
(19, 'M.M.INC, USA', 'M.M.INC, USA', 'M.M.INC, USA', '', 'USD', 1, 0, 0, 1, 8, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0),
(20, 'S.F.V.H, USA', 'S.F.V.H, USA', 'S.F.V.H, USA', '', 'USD', 1, 0, 0, 1, 8, 0, 0, 1000, '', 0, NULL, 0, 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_debtor_inventory`
--

DROP TABLE IF EXISTS `0_debtor_inventory`;
CREATE TABLE IF NOT EXISTS `0_debtor_inventory` (
  `inv_trans_no` int(11) NOT NULL AUTO_INCREMENT,
  `debtor_no` int(11) DEFAULT NULL,
  `branch_code` int(11) DEFAULT NULL,
  `debtor_trans_no` int(11) DEFAULT NULL,
  `debtor_trans_type` int(11) DEFAULT NULL,
  `stock_id` varchar(20) DEFAULT NULL,
  `unit_price` double DEFAULT NULL,
  `unit_tax` double DEFAULT NULL,
  `quantity` double DEFAULT NULL,
  `discount_percent` double DEFAULT NULL,
  `standard_cost` double DEFAULT NULL,
  `qty_done` double DEFAULT NULL,
  `_memo` varchar(100) DEFAULT NULL,
  `tran_date` date DEFAULT NULL,
  PRIMARY KEY (`inv_trans_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_debtor_trans`
--

DROP TABLE IF EXISTS `0_debtor_trans`;
CREATE TABLE IF NOT EXISTS `0_debtor_trans` (
  `trans_no` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `type` smallint(6) UNSIGNED NOT NULL DEFAULT '0',
  `version` tinyint(1) UNSIGNED NOT NULL DEFAULT '0',
  `debtor_no` int(11) UNSIGNED DEFAULT NULL,
  `branch_code` int(11) NOT NULL DEFAULT '-1',
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `due_date` date NOT NULL DEFAULT '0000-00-00',
  `reference` varchar(60) NOT NULL DEFAULT '',
  `tpe` int(11) NOT NULL DEFAULT '0',
  `order_` int(11) NOT NULL DEFAULT '0',
  `ov_amount` double NOT NULL DEFAULT '0',
  `ov_gst` double NOT NULL DEFAULT '0',
  `ov_freight` double NOT NULL DEFAULT '0',
  `ov_freight_tax` double NOT NULL DEFAULT '0',
  `ov_discount` double NOT NULL DEFAULT '0',
  `alloc` double NOT NULL DEFAULT '0',
  `rate` double NOT NULL DEFAULT '1',
  `ship_via` int(11) DEFAULT NULL,
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `payment_terms` int(11) DEFAULT NULL,
  `drawback_charges` double NOT NULL DEFAULT '0',
  `drawback_received` double NOT NULL DEFAULT '0',
  `ov_service_charge` double NOT NULL DEFAULT '0',
  `delivery_ref` varchar(30) DEFAULT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`type`,`trans_no`),
  KEY `debtor_no` (`debtor_no`,`branch_code`),
  KEY `tran_date` (`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_debtor_trans_details`
--

DROP TABLE IF EXISTS `0_debtor_trans_details`;
CREATE TABLE IF NOT EXISTS `0_debtor_trans_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `debtor_trans_no` int(11) DEFAULT NULL,
  `debtor_trans_type` int(11) DEFAULT NULL,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `unit_price` double NOT NULL DEFAULT '0',
  `unit_tax` double NOT NULL DEFAULT '0',
  `quantity` double NOT NULL DEFAULT '0',
  `package_quantity` double NOT NULL DEFAULT '0',
  `discount_percent` double NOT NULL DEFAULT '0',
  `standard_cost` double NOT NULL DEFAULT '0',
  `qty_done` double NOT NULL DEFAULT '0',
  `package_done` double NOT NULL DEFAULT '0',
  `src_id` int(11) NOT NULL,
  `marks` text,
  `packages` varchar(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `Transaction` (`debtor_trans_type`,`debtor_trans_no`),
  KEY `src_id` (`src_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_dimensions`
--

DROP TABLE IF EXISTS `0_dimensions`;
CREATE TABLE IF NOT EXISTS `0_dimensions` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(60) NOT NULL DEFAULT '',
  `name` varchar(60) NOT NULL DEFAULT '',
  `type_` tinyint(1) NOT NULL DEFAULT '1',
  `closed` tinyint(1) NOT NULL DEFAULT '0',
  `date_` date NOT NULL DEFAULT '0000-00-00',
  `due_date` date NOT NULL DEFAULT '0000-00-00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `reference` (`reference`),
  KEY `date_` (`date_`),
  KEY `due_date` (`due_date`),
  KEY `type_` (`type_`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_dim_checklist`
--

DROP TABLE IF EXISTS `0_dim_checklist`;
CREATE TABLE IF NOT EXISTS `0_dim_checklist` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dimension_id` int(11) NOT NULL,
  `checklist_id` int(11) NOT NULL,
  `checklist_status_id` int(11) NOT NULL,
  `checklist_memo` tinytext,
  `checklist_owner` smallint(6) NOT NULL,
  `start_date` date NOT NULL DEFAULT '0000-00-00',
  `due_date` date NOT NULL DEFAULT '0000-00-00',
  `created_by` smallint(6) NOT NULL DEFAULT '0',
  `created_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `updated_by` smallint(6) NOT NULL DEFAULT '0',
  `updated_at` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_drawback_rates`
--

DROP TABLE IF EXISTS `0_drawback_rates`;
CREATE TABLE IF NOT EXISTS `0_drawback_rates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `hs_code` char(50) NOT NULL,
  `description` varchar(100) NOT NULL,
  `rate` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_emailer`
--

DROP TABLE IF EXISTS `0_emailer`;
CREATE TABLE IF NOT EXISTS `0_emailer` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_no` int(11) NOT NULL,
  `type` smallint(6) NOT NULL,
  `action` smallint(1) NOT NULL DEFAULT '0',
  `user` smallint(6) NOT NULL DEFAULT '0',
  `stamp` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `sent` char(1) NOT NULL DEFAULT 'N',
  `message` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_employee`
--

DROP TABLE IF EXISTS `0_employee`;
CREATE TABLE IF NOT EXISTS `0_employee` (
  `empl_id` int(10) NOT NULL AUTO_INCREMENT,
  `empl_name` varchar(100) NOT NULL,
  `pre_address` varchar(100) DEFAULT NULL,
  `per_address` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL DEFAULT '0000-00-00',
  `mobile_phone` varchar(20) NOT NULL,
  `email` varchar(60) DEFAULT NULL,
  `grade` varchar(30) DEFAULT NULL,
  `department` varchar(30) DEFAULT NULL,
  `designation` varchar(30) DEFAULT NULL,
  `gross_salary` int(10) NOT NULL DEFAULT '0',
  `basic` int(10) NOT NULL DEFAULT '0',
  `date_of_join` date NOT NULL,
  `supervisor` int(11) NOT NULL DEFAULT '0',
  `empl_code` varchar(7) NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`empl_id`),
  UNIQUE KEY `empl_code` (`empl_code`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_empl_payslip`
--

DROP TABLE IF EXISTS `0_empl_payslip`;
CREATE TABLE IF NOT EXISTS `0_empl_payslip` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `year` int(4) NOT NULL,
  `month` int(2) NOT NULL,
  `empl_id` int(10) NOT NULL,
  `basic` int(10) NOT NULL,
  `da` int(10) NOT NULL,
  `hra` int(10) NOT NULL,
  `convey_allow` int(10) NOT NULL,
  `edu_other_allow` int(10) NOT NULL,
  `commission` int(10) NOT NULL DEFAULT '0',
  `pf` int(10) NOT NULL,
  `lop_amount` int(10) NOT NULL,
  `tds` int(10) NOT NULL,
  `total_ded` int(10) NOT NULL,
  `total_net` int(10) NOT NULL,
  `date_of_pay` date NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_emp_designation`
--

DROP TABLE IF EXISTS `0_emp_designation`;
CREATE TABLE IF NOT EXISTS `0_emp_designation` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_emp_designation`
--

INSERT INTO `0_emp_designation` (`id`, `description`, `inactive`) VALUES
(1, 'Marketing Manager', 0),
(2, 'Accountant', 0),
(3, 'Managing Partner', 0),
(4, 'Supervisor', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_exchange_rates`
--

DROP TABLE IF EXISTS `0_exchange_rates`;
CREATE TABLE IF NOT EXISTS `0_exchange_rates` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `curr_code` char(3) NOT NULL DEFAULT '',
  `rate_buy` double NOT NULL DEFAULT '0',
  `rate_sell` double NOT NULL DEFAULT '0',
  `date_` date NOT NULL DEFAULT '0000-00-00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `curr_code` (`curr_code`,`date_`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_fiscal_year`
--

DROP TABLE IF EXISTS `0_fiscal_year`;
CREATE TABLE IF NOT EXISTS `0_fiscal_year` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `begin` date DEFAULT '0000-00-00',
  `end` date DEFAULT '0000-00-00',
  `closed` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `begin` (`begin`),
  UNIQUE KEY `end` (`end`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_fiscal_year`
--

INSERT INTO `0_fiscal_year` (`id`, `begin`, `end`, `closed`) VALUES
(1, '2016-04-01', '2017-03-31', 0),
(2, '2017-04-01', '2018-03-31', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_gl_trans`
--

DROP TABLE IF EXISTS `0_gl_trans`;
CREATE TABLE IF NOT EXISTS `0_gl_trans` (
  `counter` int(11) NOT NULL AUTO_INCREMENT,
  `type` smallint(6) NOT NULL DEFAULT '0',
  `type_no` bigint(16) NOT NULL DEFAULT '1',
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `account` varchar(15) NOT NULL DEFAULT '',
  `memo_` tinytext NOT NULL,
  `amount` double NOT NULL DEFAULT '0',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `person_type_id` int(11) DEFAULT NULL,
  `person_id` tinyblob,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`counter`),
  KEY `Type_and_Number` (`type`,`type_no`),
  KEY `dimension_id` (`dimension_id`),
  KEY `dimension2_id` (`dimension2_id`),
  KEY `tran_date` (`tran_date`),
  KEY `account_and_tran_date` (`account`,`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_grn_batch`
--

DROP TABLE IF EXISTS `0_grn_batch`;
CREATE TABLE IF NOT EXISTS `0_grn_batch` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `purch_order_no` int(11) DEFAULT NULL,
  `reference` varchar(60) NOT NULL DEFAULT '',
  `delivery_date` date NOT NULL DEFAULT '0000-00-00',
  `loc_code` varchar(5) DEFAULT NULL,
  `less_charges` double DEFAULT '0',
  `delivered_by` int(11) DEFAULT NULL,
  `delivery_notes` tinytext,
  `service_charge` double NOT NULL DEFAULT '0',
  `passing_charge` double NOT NULL DEFAULT '0',
  `freight_cost` double NOT NULL DEFAULT '0',
  `roundoff` double NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `delivery_date` (`delivery_date`),
  KEY `purch_order_no` (`purch_order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_grn_items`
--

DROP TABLE IF EXISTS `0_grn_items`;
CREATE TABLE IF NOT EXISTS `0_grn_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grn_batch_id` int(11) DEFAULT NULL,
  `po_detail_item` int(11) NOT NULL DEFAULT '0',
  `item_code` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `line_comments` tinytext,
  `qty_recd` double NOT NULL DEFAULT '0',
  `quantity_inv` double NOT NULL DEFAULT '0',
  `package_qty_received` double NOT NULL DEFAULT '0',
  `package_qty_invoiced` double NOT NULL DEFAULT '0',
  `qty_landed` double NOT NULL DEFAULT '0',
  `qty_passed` double NOT NULL DEFAULT '0',
  `qty_rejected` double NOT NULL DEFAULT '0',
  `unit_weight_received` double NOT NULL DEFAULT '0',
  `unit_weight_invoiced` double NOT NULL DEFAULT '0',
  `unit_weight_landed` double NOT NULL DEFAULT '0',
  `unit_weight_passed` double NOT NULL DEFAULT '0',
  `unit_weight_rejected` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `grn_batch_id` (`grn_batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Triggers `0_grn_items`
--
DROP TRIGGER IF EXISTS `insert_grn_items`;
DELIMITER $$
CREATE TRIGGER `insert_grn_items` BEFORE INSERT ON `0_grn_items` FOR EACH ROW SET NEW.qty_landed = NEW.qty_recd, NEW.qty_passed = NEW.qty_recd
$$
DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `0_groups`
--

DROP TABLE IF EXISTS `0_groups`;
CREATE TABLE IF NOT EXISTS `0_groups` (
  `id` smallint(6) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `description` (`description`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_groups`
--

INSERT INTO `0_groups` (`id`, `description`, `inactive`) VALUES
(1, 'Small', 0),
(2, 'Medium', 0),
(3, 'Large', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_hrm_department`
--

DROP TABLE IF EXISTS `0_hrm_department`;
CREATE TABLE IF NOT EXISTS `0_hrm_department` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `dept_description` (`description`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_hrm_department`
--

INSERT INTO `0_hrm_department` (`id`, `description`, `inactive`) VALUES
(1, 'Administration', 0),
(2, 'Accounts', 0),
(3, 'Weaving', 0),
(4, 'Packing', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_hrm_grade`
--

DROP TABLE IF EXISTS `0_hrm_grade`;
CREATE TABLE IF NOT EXISTS `0_hrm_grade` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `grade_description` (`description`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_issue_items_delivery`
--

DROP TABLE IF EXISTS `0_issue_items_delivery`;
CREATE TABLE IF NOT EXISTS `0_issue_items_delivery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_no` int(11) NOT NULL DEFAULT '0',
  `order_type` smallint(6) NOT NULL DEFAULT '0',
  `loc_code` varchar(5) NOT NULL,
  `date_delivered` date NOT NULL,
  `memo` tinytext,
  `delivered_by` smallint(6) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8;

-- --------------------------------------------------------

--
-- Table structure for table `0_item_codes`
--

DROP TABLE IF EXISTS `0_item_codes`;
CREATE TABLE IF NOT EXISTS `0_item_codes` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `item_code` varchar(20) NOT NULL,
  `stock_id` varchar(20) NOT NULL,
  `description` varchar(200) NOT NULL DEFAULT '',
  `category_id` smallint(6) UNSIGNED NOT NULL,
  `quantity` double NOT NULL DEFAULT '1',
  `is_foreign` tinyint(1) NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `stock_id` (`stock_id`,`item_code`),
  KEY `item_code` (`item_code`)
) ENGINE=MyISAM AUTO_INCREMENT=233 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_item_codes`
--

INSERT INTO `0_item_codes` (`id`, `item_code`, `stock_id`, `description`, `category_id`, `quantity`, `is_foreign`, `inactive`) VALUES
(128, '5000', '5000', 'HSJ GOLD NATURAL BOUCLE TUCKED END 60CM X 90CM', 25, 1, 0, 0),
(129, '5001', '5001', 'HSJ GOLD NATURAL BOUCLE TUCKED END 60CM X 140CM', 25, 1, 0, 0),
(130, '5002', '5002', 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 120CM', 25, 1, 0, 0),
(131, '5003', '5003', 'HSJ GOLD NATURAL BOUCLE TUCKED END 90CM X 150CM', 25, 1, 0, 0),
(132, '5004', '5004', 'HSJ GOLD NATURAL BOUCLE TUCKED END 120CM X 180CM', 25, 1, 0, 0),
(133, '5005', '5005', 'HSJ GOLD NATURAL BOUCLE TUCKED END 150CM X 200CM', 25, 1, 0, 0),
(134, '5006', '5006', 'HSJ GOLD NATURAL BOUCLE TUCKED END 160CM X 230CM', 25, 1, 0, 0),
(135, '5007', '5007', 'HSJ GOLD NATURAL BOUCLE TUCKED END 230CM X 270CM', 25, 1, 0, 0),
(136, '5008', '5008', 'HSJ GOLD NATURAL BOUCLE TUCKED END 3M X 4M', 25, 1, 0, 0),
(137, '5009', '5009', 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 200CM', 25, 1, 0, 0),
(138, '5010', '5010', 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 300CM', 25, 1, 0, 0),
(139, '5011', '5011', 'HSJ SILVER NATURAL BOUCLE TUCKED END 60CM X 90CM', 25, 1, 0, 0),
(140, '5012', '5012', 'HSJ SILVER NATURAL BOUCLE TUCKED END 60CM X 140CM', 25, 1, 0, 0),
(141, '5013', '5013', 'HSJ SILVER NATURAL BOUCLE TUCKED END 150CM X 200CM', 25, 1, 0, 0),
(142, '5014', '5014', 'HSJ SILVER NATURAL BOUCLE TUCKED END 120CM X 180CM', 25, 1, 0, 0),
(143, '5015', '5015', 'HSJ SILVER NATURAL BOUCLE TUCKED END 2M X 3M', 25, 1, 0, 0),
(144, '5016', '5016', 'HSJ SILVER NATURAL BOUCLE TUCKED END 160CM X 230CM', 25, 1, 0, 0),
(145, '5017', '5017', 'HSJ SILVER NATURAL BOUCLE TUCKED END 230CM X 270CM', 25, 1, 0, 0),
(146, '5018', '5018', 'HSJ SILVER NATURAL BOUCLE TUCKED END 3M X 4M', 25, 1, 0, 0),
(147, '5019', '5019', 'HSJ SILVER NATURAL BOUCLE TUCKED END 80CM X 200CM', 25, 1, 0, 0),
(148, '5020', '5020', 'HSJ SILVER NATURAL BOUCLE TUCKED END 80CM X 300CM', 25, 1, 0, 0),
(149, '5021', '5021', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 60CM X 140CM', 25, 1, 0, 0),
(150, '5022', '5022', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 120CM X 180CM', 25, 1, 0, 0),
(151, '5023', '5023', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 150CMX200CM', 25, 1, 0, 0),
(152, '5024', '5024', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 160CMX230CM', 25, 1, 0, 0),
(153, '5025', '5025', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 2MX3M', 25, 1, 0, 0),
(154, '5026', '5026', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 3MX4M', 25, 1, 0, 0),
(155, '5027', '5027', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 80CMX200CM', 25, 1, 0, 0),
(156, '5028', '5028', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 80CMX300CM', 25, 1, 0, 0),
(157, '5029', '5029', 'HSJ BOUCLE GOLD NATURAL LATEX BACKED 4MX20M', 25, 1, 0, 0),
(158, '5030', '5030', 'HSJ PANAMA 2X2 GOLD NATURAL LATEX BACKED 4MX20M', 25, 1, 0, 0),
(159, '5031', '5031', 'HSJ PANAMA 2X2 SILVER NATURAL LATEX BACKED 4MX20M', 25, 1, 0, 0),
(160, '5032', '5032', 'HSJ GOLD NATURAL', 26, 1, 0, 0),
(161, '5033', '5033', 'MILLSPUN NATURAL', 26, 1, 0, 0),
(162, '5034', '5034', 'HSJ SILVER NATURAL', 26, 1, 0, 0),
(163, '5035', '5035', 'HSJ BOUCLE GOLD NATURAL 4MX20M', 27, 1, 0, 0),
(164, '5036', '5036', 'HSJ PANAMA 2X2 GOLD NATURAL 4MX20M', 27, 1, 0, 0),
(165, '5037', '5037', 'HSJ PANAMA 2X2 SILVER NATURAL 4MX20M', 27, 1, 0, 0),
(168, '5040', '5040', 'Weaving', 28, 1, 0, 0),
(167, '5039', '5039', 'HSJ SILVER NATURAL BOUCLE TUCKED END 90CM X 150CM', 25, 1, 0, 0),
(169, '5041', '5041', 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR7381 40 X 75 CM', 29, 1, 0, 0),
(170, '5042', '5042', 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR4214G 60 X 90 CM', 29, 1, 0, 0),
(171, '5043', '5043', 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR HELLOW THERE 60 X 90 CM', 29, 1, 0, 0),
(172, '5044', '5044', 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR WELCOME 60 X 120 CM', 29, 1, 0, 0),
(173, '5045', '5045', 'PVC DOOR MAT BLEACH PRINT 5.8 KG/M2 CR 5054 40 X 60 CM', 29, 1, 0, 0),
(174, '5046', '5046', 'PVC DOOR MAT BLEACH PRINT 5.8 KG/M2 CR HOME 40 X 75 CM', 29, 1, 0, 0),
(175, '5047', '5047', 'PVC DOOR MAT BLEACH PRINT 5.8 KG/M2 CR CHEVRON 60 X 90 CM', 29, 1, 0, 0),
(176, '5048', '5048', 'RUBBER HOLLOW MAT 16 MM CR1032 40 X 60 CM', 30, 1, 0, 0),
(177, '5049', '5049', 'RUBBER HOLLOW MAT 16 MM CR1032BL 50 X 100 CM', 30, 1, 0, 0),
(178, '5050', '5050', 'RUBBER COIR BRUSH MAT BC1 MOULDED RBC 58 45 X 75 CM', 30, 1, 0, 0),
(179, '5051', '5051', 'RUBBER COIR BRUSH MAT BC1 MOULDED RBC 18 45 X 75 CM', 30, 1, 0, 0),
(180, '5052', '5052', 'RUBBER COIR BRUSH MAT BC1 MOULDED RDM 101 60 X 120 CM', 30, 1, 0, 0),
(181, '5053', '5053', 'PVC DOOR MAT NATURAL 5.8 KG/M2 40 X 75 CM', 31, 1, 0, 0),
(182, '5054', '5054', 'PVC DOOR MAT NATURAL 5.8 KG/M2 60 X 90 CM', 31, 1, 0, 0),
(183, '5055', '5055', 'PVC DOOR MAT NATURAL 5.8 KG/M2 60 X 120 CM', 31, 1, 0, 0),
(184, '5056', '5056', 'PVC DOOR MAT 5.8 KG/M2 40 X 60 CM', 31, 1, 0, 0),
(185, '5057', '5057', 'RUBBER HONEY COMB MAT (STABLE MAT) 182 X 122 X 17 MM', 30, 1, 0, 0),
(186, '5058', '5058', 'Stensiling', 28, 1, 0, 0),
(187, '5059', '5059', 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 4&#039; X 6&#039;', 25, 1, 0, 0),
(188, '5060', '5060', 'MILLSPUN NAVY', 26, 1, 0, 0),
(189, '5061', '5061', 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 5&#039; X 8&#039;', 25, 1, 0, 0),
(190, '5062', '5062', 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 7&#039;6&quot; X 9&#039;6&quot;', 25, 1, 0, 0),
(191, '5063', '5063', 'HSJ BLEACH', 26, 1, 0, 0),
(192, '5064', '5064', 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 5&#039;X7&#039;', 25, 1, 0, 0),
(193, '5065', '5065', 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 7&#039;3&quot;X9&#039;3&quot;', 25, 1, 0, 0),
(194, '5066', '5066', 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 20&quot;X34&quot;', 25, 1, 0, 0),
(195, '5067', '5067', 'HSJ BOUCLE GOLD NATURAL LATEX BACKED 4MX30M', 25, 1, 0, 0),
(196, '5068', '5068', 'HSJ BOUCLE GOLD NATURAL 4MX30M', 27, 1, 0, 0),
(197, '5069', '5069', 'HSJ PANAMA 2X2 GOLD NATURAL LATEX BACKED 4MX30M', 25, 1, 0, 0),
(198, '5070', '5070', 'COIR HERRINGBONE LATEX BACKED ROLL 4M X 30M', 32, 1, 0, 0),
(199, '5071', '5071', 'JUTE WEBBING PLAIN NATURAL 3&#039;5&quot;X66MTR', 25, 1, 0, 0),
(200, '5072', '5072', 'COIR HERRINGBONE 4M X 30M', 33, 1, 0, 0),
(201, '5073', '5073', 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 3&#039;X5&#039;', 25, 1, 0, 0),
(202, '5074', '5074', 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 5&#039;x7&#039;', 25, 1, 0, 0),
(203, '5075', '5075', 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 7&#039;3&quot;x9&#039;3&quot;', 25, 1, 0, 0),
(204, '5076', '5076', 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-1BLK1626 18&quot;X30&quot;', 29, 1, 0, 0),
(205, '5077', '5077', 'PVC DOOR MAT 15MM NATURAL 5.8 KG/M2 18&quot;X30&quot;', 31, 1, 0, 0),
(206, '5078', '5078', 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-1GRN1626 18&quot;X30&quot;', 29, 1, 0, 0),
(207, '5079', '5079', 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-1NVY1626 18&quot;X30&quot;', 29, 1, 0, 0),
(208, '5080', '5080', 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-2BLK1626 18&quot;X30&quot;', 29, 1, 0, 0),
(209, '5081', '5081', 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-3BLK1626 18&quot;X30&quot;', 29, 1, 0, 0),
(210, '5082', '5082', 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-4NAT1626 18&quot;X30&quot;', 29, 1, 0, 0),
(211, '5083', '5083', 'PVC DOOR MAT NATURAL 5.8 KG/M2 ALOHAALO-6NAT1626 18&quot;X30&quot;', 29, 1, 0, 0),
(212, '5084', '5084', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 11&#039;X15&#039;', 25, 1, 0, 0),
(213, '5085', '5085', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 2&#039;X3&#039;', 25, 1, 0, 0),
(214, '5086', '5086', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 2&#039;3&quot;X6&#039;', 25, 1, 0, 0),
(215, '5087', '5087', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 4&#039;X6&#039;', 25, 1, 0, 0),
(216, '5088', '5088', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 5&#039;X8&#039;', 25, 1, 0, 0),
(217, '5089', '5089', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 6&#039;x9&#039;', 25, 1, 0, 0),
(218, '5090', '5090', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 7&#039;x7&#039;', 25, 1, 0, 0),
(219, '5091', '5091', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 8&#039;x10&#039;', 25, 1, 0, 0),
(220, '5092', '5092', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X10&#039;', 25, 1, 0, 0),
(221, '5093', '5093', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X12&#039;', 25, 1, 0, 0),
(222, '5094', '5094', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X6&#039;', 25, 1, 0, 0),
(223, '5095', '5095', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X8&#039;', 25, 1, 0, 0),
(224, '5096', '5096', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 6&#039;X9&#039;', 25, 1, 0, 0),
(225, '5097', '5097', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 9&#039;X12&#039;', 25, 1, 0, 0),
(226, '5098', '5098', 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 2&#039;3&quot;X8&#039;', 25, 1, 0, 0),
(227, '5099', '5099', 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 7&#039;X7&#039;', 25, 1, 0, 0),
(228, '5100', '5100', 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 8&#039;x10&#039;', 25, 1, 0, 0),
(229, '5101', '5101', 'MILLSPUN GREY', 26, 1, 0, 0),
(230, '5102', '5102', 'MILLSPUN BLACK', 26, 1, 0, 0),
(231, '5103', '5103', 'PVC MAT NATURAL 5.8KG/M2 18&quot; X 30&quot;', 31, 1, 0, 0),
(232, '5104', '5104', 'Tucking', 28, 1, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_item_datasheet`
--

DROP TABLE IF EXISTS `0_item_datasheet`;
CREATE TABLE IF NOT EXISTS `0_item_datasheet` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `parent` char(20) NOT NULL,
  `component` char(20) NOT NULL,
  `datasheet_type` char(1) NOT NULL DEFAULT 'R',
  `quantity` double NOT NULL DEFAULT '1',
  `weight` double NOT NULL DEFAULT '0',
  `quantity_criteria` tinyint(4) NOT NULL DEFAULT '0',
  `weight_criteria` tinyint(4) NOT NULL DEFAULT '0',
  PRIMARY KEY (`parent`,`component`),
  KEY `component` (`component`),
  KEY `id` (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=201 DEFAULT CHARSET=utf8;

--
-- Dumping data for table `0_item_datasheet`
--

INSERT INTO `0_item_datasheet` (`id`, `parent`, `component`, `datasheet_type`, `quantity`, `weight`, `quantity_criteria`, `weight_criteria`) VALUES
(53, '5000', '5032', 'R', 22, 22, 3, 3),
(54, '5000', '5033', 'R', 78, 78, 3, 3),
(55, '5001', '5032', 'R', 22, 22, 3, 3),
(56, '5001', '5033', 'R', 78, 78, 3, 3),
(57, '5002', '5032', 'R', 22, 22, 3, 3),
(58, '5002', '5033', 'R', 78, 78, 3, 3),
(59, '5003', '5032', 'R', 22, 22, 3, 3),
(60, '5003', '5033', 'R', 78, 78, 3, 3),
(61, '5004', '5032', 'R', 22, 22, 3, 3),
(62, '5004', '5033', 'R', 78, 78, 3, 3),
(63, '5005', '5032', 'R', 22, 22, 3, 3),
(64, '5005', '5033', 'R', 78, 78, 3, 3),
(65, '5006', '5032', 'R', 22, 22, 3, 3),
(66, '5006', '5033', 'R', 78, 78, 3, 3),
(67, '5007', '5032', 'R', 22, 22, 3, 3),
(68, '5007', '5033', 'R', 78, 78, 3, 3),
(69, '5008', '5032', 'R', 22, 22, 3, 3),
(70, '5008', '5033', 'R', 78, 78, 3, 3),
(71, '5009', '5032', 'R', 22, 22, 3, 3),
(72, '5009', '5033', 'R', 78, 78, 3, 3),
(73, '5010', '5032', 'R', 22, 22, 3, 3),
(74, '5010', '5033', 'R', 78, 78, 3, 3),
(75, '5011', '5034', 'R', 100, 100, 3, 3),
(76, '5012', '5034', 'R', 100, 100, 3, 3),
(77, '5013', '5034', 'R', 100, 100, 3, 3),
(78, '5014', '5034', 'R', 100, 100, 3, 3),
(79, '5015', '5034', 'R', 100, 100, 3, 3),
(80, '5016', '5034', 'R', 100, 100, 3, 3),
(81, '5017', '5034', 'R', 100, 100, 3, 3),
(82, '5018', '5034', 'R', 100, 100, 3, 3),
(83, '5019', '5034', 'R', 100, 100, 3, 3),
(84, '5020', '5034', 'R', 100, 100, 3, 3),
(85, '5021', '5032', 'R', 39, 39, 3, 3),
(86, '5021', '5034', 'R', 39, 39, 3, 3),
(87, '5021', '5033', 'R', 22, 22, 3, 3),
(88, '5022', '5032', 'R', 39, 39, 3, 3),
(89, '5022', '5034', 'R', 39, 39, 3, 3),
(90, '5022', '5033', 'R', 22, 22, 3, 3),
(91, '5023', '5032', 'R', 39, 39, 3, 3),
(92, '5023', '5034', 'R', 39, 39, 3, 3),
(93, '5023', '5033', 'R', 22, 22, 3, 3),
(94, '5024', '5032', 'R', 39, 39, 3, 3),
(95, '5024', '5034', 'R', 39, 39, 3, 3),
(96, '5024', '5033', 'R', 22, 22, 3, 3),
(97, '5025', '5032', 'R', 39, 39, 3, 3),
(98, '5025', '5034', 'R', 39, 39, 3, 3),
(99, '5025', '5033', 'R', 22, 22, 3, 3),
(100, '5026', '5032', 'R', 39, 39, 3, 3),
(101, '5026', '5034', 'R', 39, 39, 3, 3),
(102, '5026', '5033', 'R', 22, 22, 3, 3),
(103, '5027', '5032', 'R', 39, 39, 3, 3),
(104, '5027', '5034', 'R', 39, 39, 3, 3),
(105, '5027', '5033', 'R', 22, 22, 3, 3),
(106, '5028', '5032', 'R', 39, 39, 3, 3),
(107, '5028', '5034', 'R', 39, 39, 3, 3),
(108, '5028', '5033', 'R', 22, 22, 3, 3),
(109, '5029', '5032', 'R', 78, 78, 3, 3),
(110, '5029', '5033', 'R', 22, 22, 3, 3),
(111, '5030', '5032', 'R', 100, 100, 3, 3),
(112, '5031', '5034', 'R', 100, 100, 3, 3),
(113, '5029', '5035', 'R', 100, 100, 4, 3),
(114, '5030', '5036', 'R', 100, 100, 4, 3),
(115, '5031', '5037', 'R', 100, 100, 4, 3),
(116, '5039', '5034', 'R', 100, 100, 3, 3),
(118, '5041', '5053', 'R', 100, 100, 4, 3),
(119, '5042', '5054', 'R', 100, 100, 4, 3),
(120, '5043', '5054', 'R', 100, 100, 4, 3),
(121, '5044', '5055', 'R', 100, 100, 4, 3),
(122, '5045', '5056', 'R', 100, 100, 4, 3),
(123, '5046', '5053', 'R', 100, 100, 4, 3),
(124, '5047', '5054', 'R', 100, 100, 4, 3),
(126, '5059', '5032', 'R', 70, 70, 3, 3),
(127, '5059', '5060', 'R', 30, 30, 3, 3),
(128, '5061', '5060', 'R', 30, 30, 3, 3),
(129, '5061', '5032', 'R', 70, 70, 3, 3),
(130, '5062', '5060', 'R', 30, 30, 3, 3),
(131, '5062', '5032', 'R', 70, 70, 3, 3),
(132, '5064', '5034', 'R', 85, 85, 3, 3),
(133, '5064', '5063', 'R', 15, 15, 3, 3),
(134, '5065', '5063', 'R', 15, 15, 3, 3),
(135, '5065', '5034', 'R', 85, 85, 3, 3),
(136, '5066', '5063', 'R', 15, 15, 3, 3),
(137, '5066', '5034', 'R', 85, 85, 3, 3),
(138, '5067', '5033', 'R', 22, 22, 3, 3),
(139, '5067', '5032', 'R', 78, 78, 3, 3),
(140, '5067', '5035', 'R', 100, 100, 4, 3),
(141, '5069', '5032', 'R', 100, 100, 3, 3),
(142, '5069', '5036', 'R', 100, 100, 4, 3),
(143, '5070', '5072', 'R', 100, 100, 4, 4),
(145, '5073', '5032', 'R', 74, 74, 3, 3),
(146, '5073', '5033', 'R', 26, 26, 3, 3),
(147, '5074', '5033', 'R', 26, 26, 3, 3),
(148, '5074', '5032', 'R', 74, 74, 3, 3),
(149, '5075', '5032', 'R', 74, 74, 3, 3),
(150, '5075', '5033', 'R', 26, 26, 3, 3),
(151, '5076', '5077', 'R', 100, 100, 4, 4),
(152, '5078', '5077', 'R', 100, 100, 4, 4),
(153, '5079', '5077', 'R', 100, 100, 4, 4),
(154, '5080', '5077', 'R', 100, 100, 4, 4),
(155, '5081', '5077', 'R', 100, 100, 4, 4),
(156, '5082', '5077', 'R', 100, 100, 4, 4),
(157, '5083', '5077', 'R', 100, 100, 4, 4),
(158, '5084', '5032', 'R', 70, 70, 3, 3),
(159, '5084', '5033', 'R', 30, 30, 3, 3),
(160, '5085', '5033', 'R', 30, 30, 3, 3),
(161, '5085', '5032', 'R', 70, 70, 3, 3),
(162, '5086', '5033', 'R', 30, 30, 3, 3),
(163, '5086', '5032', 'R', 70, 70, 3, 3),
(164, '5087', '5033', 'R', 30, 30, 3, 3),
(165, '5087', '5032', 'R', 70, 70, 3, 3),
(166, '5088', '5032', 'R', 70, 70, 3, 3),
(167, '5088', '5033', 'R', 30, 30, 3, 3),
(168, '5089', '5033', 'R', 30, 30, 3, 3),
(169, '5089', '5032', 'R', 70, 70, 3, 3),
(170, '5090', '5033', 'R', 30, 30, 3, 3),
(171, '5090', '5032', 'R', 70, 70, 3, 3),
(172, '5091', '5033', 'R', 30, 30, 3, 3),
(173, '5091', '5032', 'R', 70, 70, 3, 3),
(174, '5092', '5032', 'R', 70, 70, 3, 3),
(192, '5092', '5102', 'R', 30, 30, 3, 3),
(193, '5093', '5102', 'R', 30, 30, 3, 3),
(177, '5093', '5032', 'R', 70, 70, 3, 3),
(194, '5094', '5102', 'R', 30, 30, 3, 3),
(179, '5094', '5032', 'R', 70, 70, 3, 3),
(195, '5095', '5102', 'R', 30, 30, 3, 3),
(181, '5095', '5032', 'R', 70, 70, 3, 3),
(182, '5096', '5032', 'R', 70, 70, 3, 3),
(196, '5096', '5102', 'R', 30, 30, 3, 3),
(197, '5097', '5102', 'R', 30, 30, 3, 3),
(185, '5097', '5032', 'R', 70, 70, 3, 3),
(198, '5098', '5101', 'R', 30, 30, 3, 3),
(187, '5098', '5032', 'R', 70, 70, 3, 3),
(199, '5099', '5101', 'R', 30, 30, 3, 3),
(189, '5099', '5032', 'R', 70, 70, 3, 3),
(200, '5100', '5101', 'R', 30, 30, 3, 3),
(191, '5100', '5032', 'R', 70, 70, 3, 3);

-- --------------------------------------------------------

--
-- Table structure for table `0_item_image`
--

DROP TABLE IF EXISTS `0_item_image`;
CREATE TABLE IF NOT EXISTS `0_item_image` (
  `id` int(10) DEFAULT NULL,
  `name` varchar(25) DEFAULT NULL,
  `image` blob
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_item_tax_types`
--

DROP TABLE IF EXISTS `0_item_tax_types`;
CREATE TABLE IF NOT EXISTS `0_item_tax_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `exempt` tinyint(1) NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=8 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_item_tax_types`
--

INSERT INTO `0_item_tax_types` (`id`, `name`, `exempt`, `inactive`) VALUES
(1, 'No Tax', 1, 0),
(2, 'Zero Tax', 1, 0),
(3, 'GST 5%', 0, 0),
(4, 'GST 12%', 0, 0),
(5, 'GST 18%', 0, 0),
(6, 'GST 28%', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_item_tax_type_exemptions`
--

DROP TABLE IF EXISTS `0_item_tax_type_exemptions`;
CREATE TABLE IF NOT EXISTS `0_item_tax_type_exemptions` (
  `item_tax_type_id` int(11) NOT NULL DEFAULT '0',
  `tax_type_id` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`item_tax_type_id`,`tax_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_item_tax_type_exemptions`
--

INSERT INTO `0_item_tax_type_exemptions` (`item_tax_type_id`, `tax_type_id`) VALUES
(3, 4),
(3, 5),
(3, 6),
(3, 7),
(3, 8),
(3, 9),
(3, 10),
(3, 11),
(3, 12),
(4, 1),
(4, 2),
(4, 3),
(4, 7),
(4, 8),
(4, 9),
(4, 10),
(4, 11),
(4, 12),
(5, 1),
(5, 2),
(5, 3),
(5, 4),
(5, 5),
(5, 6),
(5, 10),
(5, 11),
(5, 12),
(6, 1),
(6, 2),
(6, 3),
(6, 4),
(6, 5),
(6, 6),
(6, 7),
(6, 8),
(6, 9);

-- --------------------------------------------------------

--
-- Table structure for table `0_item_units`
--

DROP TABLE IF EXISTS `0_item_units`;
CREATE TABLE IF NOT EXISTS `0_item_units` (
  `abbr` varchar(20) NOT NULL,
  `name` varchar(40) NOT NULL,
  `decimals` tinyint(2) NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`abbr`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_item_units`
--

INSERT INTO `0_item_units` (`abbr`, `name`, `decimals`, `inactive`) VALUES
('ea.', 'Each', 0, 0),
('RM', 'Running Meter', 2, 0),
('ROLL', 'Roll', 0, 0),
('PIECE', 'Pieces', 2, 0),
('BUNDLE', 'Bundle', 2, 0),
('NIL', 'NIL', 0, 0),
('Kg', 'Kilograms', 2, 0),
('Ltr', 'Liter', -1, 0),
('CM', 'Centimeter', 2, 0),
('Sq. Mtr', 'Square Meter', 2, 0),
('lm', 'Linear Meter', 2, 0),
('Sq. Ft', 'Square feet', 2, 0),
('Bags', 'Bags', 0, 0),
('CARTON', 'CARTON', 0, 0),
('PKG', 'PACKAGES', -1, 0),
('BARRELS', 'BARRELS', -1, 0),
('Ft', 'Feet', -1, 0),
('BALE', 'BALE', -1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_landing_items`
--

DROP TABLE IF EXISTS `0_landing_items`;
CREATE TABLE IF NOT EXISTS `0_landing_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `landing_no` int(11) NOT NULL DEFAULT '0',
  `order_no` int(11) NOT NULL,
  `landing_type` int(11) NOT NULL DEFAULT '18',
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
  `approved_date` date DEFAULT NULL,
  `approved_by` smallint(6) DEFAULT NULL,
  `landing_notes` tinytext,
  `created_by` smallint(6) NOT NULL DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) NOT NULL DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `order_no` (`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_locations`
--

DROP TABLE IF EXISTS `0_locations`;
CREATE TABLE IF NOT EXISTS `0_locations` (
  `loc_code` varchar(5) NOT NULL DEFAULT '',
  `location_name` varchar(60) NOT NULL DEFAULT '',
  `delivery_address` tinytext NOT NULL,
  `phone` varchar(30) NOT NULL DEFAULT '',
  `phone2` varchar(30) NOT NULL DEFAULT '',
  `fax` varchar(30) NOT NULL DEFAULT '',
  `email` varchar(100) NOT NULL DEFAULT '',
  `contact` varchar(30) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`loc_code`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_locations`
--

INSERT INTO `0_locations` (`loc_code`, `location_name`, `delivery_address`, `phone`, `phone2`, `fax`, `email`, `contact`, `inactive`) VALUES
('POL', 'Pollethai', 'Valavanad\nAlappuzha', '9876876565', '9856576656', '', 'kom@gmail.com', 'Vinod', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_loc_stock`
--

DROP TABLE IF EXISTS `0_loc_stock`;
CREATE TABLE IF NOT EXISTS `0_loc_stock` (
  `loc_code` char(5) NOT NULL DEFAULT '',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `reorder_level` bigint(20) NOT NULL DEFAULT '0',
  PRIMARY KEY (`loc_code`,`stock_id`),
  KEY `stock_id` (`stock_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_loc_stock`
--

INSERT INTO `0_loc_stock` (`loc_code`, `stock_id`, `reorder_level`) VALUES
('POL', '5000', 0),
('POL', '5001', 0),
('POL', '5002', 0),
('POL', '5003', 0),
('POL', '5004', 0),
('POL', '5005', 0),
('POL', '5006', 0),
('POL', '5007', 0),
('POL', '5008', 0),
('POL', '5009', 0),
('POL', '5010', 0),
('POL', '5011', 0),
('POL', '5012', 0),
('POL', '5013', 0),
('POL', '5014', 0),
('POL', '5015', 0),
('POL', '5016', 0),
('POL', '5017', 0),
('POL', '5018', 0),
('POL', '5019', 0),
('POL', '5020', 0),
('POL', '5021', 0),
('POL', '5022', 0),
('POL', '5023', 0),
('POL', '5024', 0),
('POL', '5025', 0),
('POL', '5026', 0),
('POL', '5027', 0),
('POL', '5028', 0),
('POL', '5029', 0),
('POL', '5030', 0),
('POL', '5031', 0),
('POL', '5032', 0),
('POL', '5033', 0),
('POL', '5034', 0),
('POL', '5035', 0),
('POL', '5036', 0),
('POL', '5037', 0),
('POL', '5039', 0),
('POL', '5040', 0),
('POL', '5041', 0),
('POL', '5042', 0),
('POL', '5043', 0),
('POL', '5044', 0),
('POL', '5045', 0),
('POL', '5046', 0),
('POL', '5047', 0),
('POL', '5048', 0),
('POL', '5049', 0),
('POL', '5050', 0),
('POL', '5051', 0),
('POL', '5052', 0),
('POL', '5053', 0),
('POL', '5054', 0),
('POL', '5055', 0),
('POL', '5056', 0),
('POL', '5057', 0),
('POL', '5058', 0),
('POL', '5059', 0),
('POL', '5060', 0),
('POL', '5061', 0),
('POL', '5062', 0),
('POL', '5063', 0),
('POL', '5064', 0),
('POL', '5065', 0),
('POL', '5066', 0),
('POL', '5067', 0),
('POL', '5068', 0),
('POL', '5069', 0),
('POL', '5070', 0),
('POL', '5071', 0),
('POL', '5072', 0),
('POL', '5073', 0),
('POL', '5074', 0),
('POL', '5075', 0),
('POL', '5076', 0),
('POL', '5077', 0),
('POL', '5078', 0),
('POL', '5079', 0),
('POL', '5080', 0),
('POL', '5081', 0),
('POL', '5082', 0),
('POL', '5083', 0),
('POL', '5084', 0),
('POL', '5085', 0),
('POL', '5086', 0),
('POL', '5087', 0),
('POL', '5088', 0),
('POL', '5089', 0),
('POL', '5090', 0),
('POL', '5091', 0),
('POL', '5092', 0),
('POL', '5093', 0),
('POL', '5094', 0),
('POL', '5095', 0),
('POL', '5096', 0),
('POL', '5097', 0),
('POL', '5098', 0),
('POL', '5099', 0),
('POL', '5100', 0),
('POL', '5101', 0),
('POL', '5102', 0),
('POL', '5103', 0),
('POL', '5104', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_logger`
--

DROP TABLE IF EXISTS `0_logger`;
CREATE TABLE IF NOT EXISTS `0_logger` (
  `log_message` varchar(2000) DEFAULT NULL,
  `log_date` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1 COMMENT='Logs messages';

-- --------------------------------------------------------

--
-- Table structure for table `0_man_process`
--

DROP TABLE IF EXISTS `0_man_process`;
CREATE TABLE IF NOT EXISTS `0_man_process` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `process_name` varchar(40) NOT NULL,
  `process_description` varchar(100) DEFAULT NULL,
  `inactive` tinyint(4) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_movement_types`
--

DROP TABLE IF EXISTS `0_movement_types`;
CREATE TABLE IF NOT EXISTS `0_movement_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_movement_types`
--

INSERT INTO `0_movement_types` (`id`, `name`, `inactive`) VALUES
(1, 'Adjustment', 0),
(2, 'Finishing', 0),
(3, 'Polishing', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_notifications`
--

DROP TABLE IF EXISTS `0_notifications`;
CREATE TABLE IF NOT EXISTS `0_notifications` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT NULL,
  `user_id` smallint(6) NOT NULL DEFAULT '0',
  `content` varchar(200) DEFAULT NULL,
  `url` varchar(200) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_payment_terms`
--

DROP TABLE IF EXISTS `0_payment_terms`;
CREATE TABLE IF NOT EXISTS `0_payment_terms` (
  `terms_indicator` int(11) NOT NULL AUTO_INCREMENT,
  `terms` char(80) NOT NULL DEFAULT '',
  `days_before_due` smallint(6) NOT NULL DEFAULT '0',
  `day_in_following_month` smallint(6) NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`terms_indicator`),
  UNIQUE KEY `terms` (`terms`)
) ENGINE=MyISAM AUTO_INCREMENT=15 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_payment_terms`
--

INSERT INTO `0_payment_terms` (`terms_indicator`, `terms`, `days_before_due`, `day_in_following_month`, `inactive`) VALUES
(1, 'Due 15th Of the Following Month', 0, 17, 0),
(2, 'Due By End Of The Following Month', 0, 30, 0),
(3, 'Payment due within 10 days', 10, 0, 0),
(4, 'Cash Only', 0, 0, 0),
(5, 'Advance Payment', -1, 0, 0),
(6, 'LC 60 Days', 60, 0, 0),
(7, '30 days from the Date of Invoice', 30, 0, 0),
(8, 'CAD', -1, 0, 0),
(9, 'DA 60 Days', 60, 0, 0),
(10, 'Within Two weeks', 14, 0, 0),
(11, 'DA 90 Days', 90, 0, 0),
(12, 'LC at Sight', 30, 0, 0),
(13, 'Immediate', -1, 0, 0),
(14, 'Bank Transfer (RTGS / NEFT)', -1, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_prices`
--

DROP TABLE IF EXISTS `0_prices`;
CREATE TABLE IF NOT EXISTS `0_prices` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `sales_type_id` int(11) NOT NULL DEFAULT '0',
  `curr_abrev` char(3) NOT NULL DEFAULT '',
  `price` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `price` (`stock_id`,`sales_type_id`,`curr_abrev`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_printers`
--

DROP TABLE IF EXISTS `0_printers`;
CREATE TABLE IF NOT EXISTS `0_printers` (
  `id` tinyint(3) UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` varchar(20) NOT NULL,
  `description` varchar(60) NOT NULL,
  `queue` varchar(20) NOT NULL,
  `host` varchar(40) NOT NULL,
  `port` smallint(11) UNSIGNED NOT NULL,
  `timeout` tinyint(3) UNSIGNED NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=4 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_printers`
--

INSERT INTO `0_printers` (`id`, `name`, `description`, `queue`, `host`, `port`, `timeout`) VALUES
(1, 'QL500', 'Label printer', 'QL500', 'server', 127, 20),
(2, 'Samsung', 'Main network printer', 'scx4521F', 'server', 515, 5),
(3, 'Local', 'Local print server at user IP', 'lp', '', 515, 10);

-- --------------------------------------------------------

--
-- Table structure for table `0_print_profiles`
--

DROP TABLE IF EXISTS `0_print_profiles`;
CREATE TABLE IF NOT EXISTS `0_print_profiles` (
  `id` smallint(6) UNSIGNED NOT NULL AUTO_INCREMENT,
  `profile` varchar(30) NOT NULL,
  `report` varchar(5) DEFAULT NULL,
  `printer` tinyint(3) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `profile` (`profile`,`report`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_print_profiles`
--

INSERT INTO `0_print_profiles` (`id`, `profile`, `report`, `printer`) VALUES
(1, 'Out of office', NULL, 0),
(2, 'Sales Department', NULL, 0),
(3, 'Central', NULL, 2),
(4, 'Sales Department', '104', 2);

-- --------------------------------------------------------

--
-- Table structure for table `0_purch_data`
--

DROP TABLE IF EXISTS `0_purch_data`;
CREATE TABLE IF NOT EXISTS `0_purch_data` (
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `price` double NOT NULL DEFAULT '0',
  `suppliers_uom` char(50) NOT NULL DEFAULT '',
  `conversion_factor` double NOT NULL DEFAULT '1',
  `supplier_description` char(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`supplier_id`,`stock_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_purch_orders`
--

DROP TABLE IF EXISTS `0_purch_orders`;
CREATE TABLE IF NOT EXISTS `0_purch_orders` (
  `order_no` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `comments` tinytext,
  `ord_date` date NOT NULL DEFAULT '0000-00-00',
  `required_by` date NOT NULL DEFAULT '0000-00-00',
  `reference` tinytext NOT NULL,
  `requisition_no` tinytext,
  `into_stock_location` varchar(5) NOT NULL DEFAULT '',
  `delivery_address` tinytext NOT NULL,
  `total` double NOT NULL DEFAULT '0',
  `tax_included` tinyint(1) NOT NULL DEFAULT '0',
  `charges` tinytext,
  `service_charge` double NOT NULL DEFAULT '0',
  `passing_charge` double NOT NULL DEFAULT '0',
  `freight_cost` double NOT NULL DEFAULT '0',
  `roundoff` double NOT NULL DEFAULT '0',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  `sales_order` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`order_no`),
  KEY `ord_date` (`ord_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_purch_order_details`
--

DROP TABLE IF EXISTS `0_purch_order_details`;
CREATE TABLE IF NOT EXISTS `0_purch_order_details` (
  `po_detail_item` int(11) NOT NULL AUTO_INCREMENT,
  `order_no` int(11) NOT NULL DEFAULT '0',
  `item_code` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `line_comments` tinytext,
  `delivery_date` date NOT NULL DEFAULT '0000-00-00',
  `qty_invoiced` double NOT NULL DEFAULT '0',
  `unit_price` double NOT NULL DEFAULT '0',
  `act_price` double NOT NULL DEFAULT '0',
  `std_cost_unit` double NOT NULL DEFAULT '0',
  `quantity_ordered` double NOT NULL DEFAULT '0',
  `quantity_received` double NOT NULL DEFAULT '0',
  `package_qty` double DEFAULT '0',
  `package_qty_received` double NOT NULL DEFAULT '0',
  `package_qty_invoiced` double NOT NULL DEFAULT '0',
  `unit_weight_ordered` double NOT NULL DEFAULT '0',
  `unit_weight_received` double NOT NULL DEFAULT '0',
  `unit_weight_invoiced` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`po_detail_item`),
  KEY `order` (`order_no`,`po_detail_item`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_quick_entries`
--

DROP TABLE IF EXISTS `0_quick_entries`;
CREATE TABLE IF NOT EXISTS `0_quick_entries` (
  `id` smallint(6) UNSIGNED NOT NULL AUTO_INCREMENT,
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `description` varchar(60) NOT NULL,
  `base_amount` double NOT NULL DEFAULT '0',
  `base_desc` varchar(60) DEFAULT NULL,
  `bal_type` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `description` (`description`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_quick_entry_lines`
--

DROP TABLE IF EXISTS `0_quick_entry_lines`;
CREATE TABLE IF NOT EXISTS `0_quick_entry_lines` (
  `id` smallint(6) UNSIGNED NOT NULL AUTO_INCREMENT,
  `qid` smallint(6) UNSIGNED NOT NULL,
  `amount` double DEFAULT '0',
  `action` varchar(2) NOT NULL,
  `dest_id` varchar(15) NOT NULL DEFAULT '',
  `dimension_id` smallint(6) UNSIGNED DEFAULT NULL,
  `dimension2_id` smallint(6) UNSIGNED DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `qid` (`qid`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_recurrent_invoices`
--

DROP TABLE IF EXISTS `0_recurrent_invoices`;
CREATE TABLE IF NOT EXISTS `0_recurrent_invoices` (
  `id` smallint(6) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) NOT NULL DEFAULT '',
  `order_no` int(11) UNSIGNED NOT NULL,
  `debtor_no` int(11) UNSIGNED DEFAULT NULL,
  `group_no` smallint(6) UNSIGNED DEFAULT NULL,
  `days` int(11) NOT NULL DEFAULT '0',
  `monthly` int(11) NOT NULL DEFAULT '0',
  `begin` date NOT NULL DEFAULT '0000-00-00',
  `end` date NOT NULL DEFAULT '0000-00-00',
  `last_sent` date NOT NULL DEFAULT '0000-00-00',
  PRIMARY KEY (`id`),
  UNIQUE KEY `description` (`description`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_refs`
--

DROP TABLE IF EXISTS `0_refs`;
CREATE TABLE IF NOT EXISTS `0_refs` (
  `id` int(11) NOT NULL DEFAULT '0',
  `type` int(11) NOT NULL DEFAULT '0',
  `reference` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`,`type`),
  KEY `Type_and_Reference` (`type`,`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_salesman`
--

DROP TABLE IF EXISTS `0_salesman`;
CREATE TABLE IF NOT EXISTS `0_salesman` (
  `salesman_code` int(11) NOT NULL AUTO_INCREMENT,
  `salesman_name` char(60) NOT NULL DEFAULT '',
  `salesman_phone` char(30) NOT NULL DEFAULT '',
  `salesman_fax` char(30) NOT NULL DEFAULT '',
  `salesman_email` varchar(100) NOT NULL DEFAULT '',
  `provision` double NOT NULL DEFAULT '0',
  `break_pt` double NOT NULL DEFAULT '0',
  `provision2` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`salesman_code`),
  UNIQUE KEY `salesman_name` (`salesman_name`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_salesman`
--

INSERT INTO `0_salesman` (`salesman_code`, `salesman_name`, `salesman_phone`, `salesman_fax`, `salesman_email`, `provision`, `break_pt`, `provision2`, `inactive`) VALUES
(1, 'Shan', '9768765765', '', 'shan@classiccoir.com', 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_sales_orders`
--

DROP TABLE IF EXISTS `0_sales_orders`;
CREATE TABLE IF NOT EXISTS `0_sales_orders` (
  `order_no` int(11) NOT NULL,
  `trans_type` smallint(6) NOT NULL DEFAULT '30',
  `version` tinyint(1) UNSIGNED NOT NULL DEFAULT '0',
  `type` tinyint(1) NOT NULL DEFAULT '0',
  `debtor_no` int(11) NOT NULL DEFAULT '0',
  `branch_code` int(11) NOT NULL DEFAULT '0',
  `reference` varchar(100) NOT NULL DEFAULT '',
  `customer_ref` tinytext NOT NULL,
  `comments` tinytext,
  `ord_date` date NOT NULL DEFAULT '0000-00-00',
  `order_type` int(11) NOT NULL DEFAULT '0',
  `ship_via` int(11) NOT NULL DEFAULT '0',
  `delivery_address` tinytext NOT NULL,
  `contact_phone` varchar(30) DEFAULT NULL,
  `contact_email` varchar(100) DEFAULT NULL,
  `deliver_to` tinytext NOT NULL,
  `freight_cost` double NOT NULL DEFAULT '0',
  `from_stk_loc` varchar(5) NOT NULL DEFAULT '',
  `delivery_date` date NOT NULL DEFAULT '0000-00-00',
  `payment_terms` int(11) DEFAULT NULL,
  `total` double NOT NULL DEFAULT '0',
  `service_charge` double NOT NULL DEFAULT '0',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `notify_address` tinytext,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`trans_type`,`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_sales_order_details`
--

DROP TABLE IF EXISTS `0_sales_order_details`;
CREATE TABLE IF NOT EXISTS `0_sales_order_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `order_no` int(11) NOT NULL DEFAULT '0',
  `trans_type` smallint(6) NOT NULL DEFAULT '30',
  `stk_code` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `qty_sent` double NOT NULL DEFAULT '0',
  `unit_price` double NOT NULL DEFAULT '0',
  `quantity` double NOT NULL DEFAULT '0',
  `discount_percent` double NOT NULL DEFAULT '0',
  `package_quantity` double NOT NULL DEFAULT '0',
  `package_sent` double NOT NULL DEFAULT '0',
  `qty_stuffed` double NOT NULL DEFAULT '0',
  `package_stuffed` double NOT NULL DEFAULT '0',
  `marks` text,
  `packages` varchar(20) DEFAULT NULL,
  `slno` tinyint(4) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `sorder` (`trans_type`,`order_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_sales_pos`
--

DROP TABLE IF EXISTS `0_sales_pos`;
CREATE TABLE IF NOT EXISTS `0_sales_pos` (
  `id` smallint(6) UNSIGNED NOT NULL AUTO_INCREMENT,
  `pos_name` varchar(30) NOT NULL,
  `cash_sale` tinyint(1) NOT NULL,
  `credit_sale` tinyint(1) NOT NULL,
  `pos_location` varchar(5) NOT NULL,
  `pos_account` smallint(6) UNSIGNED NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `pos_name` (`pos_name`)
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_sales_pos`
--

INSERT INTO `0_sales_pos` (`id`, `pos_name`, `cash_sale`, `credit_sale`, `pos_location`, `pos_account`, `inactive`) VALUES
(1, 'Head Office', 1, 1, 'POL', 1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_sales_types`
--

DROP TABLE IF EXISTS `0_sales_types`;
CREATE TABLE IF NOT EXISTS `0_sales_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `sales_type` char(50) NOT NULL DEFAULT '',
  `tax_included` int(1) NOT NULL DEFAULT '0',
  `factor` double NOT NULL DEFAULT '1',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `abbr` char(2) NOT NULL DEFAULT 'SP',
  `next_ref` int(10) NOT NULL DEFAULT '1',
  `delivery_next_ref` int(11) NOT NULL DEFAULT '1',
  PRIMARY KEY (`id`),
  UNIQUE KEY `sales_type` (`sales_type`)
) ENGINE=MyISAM AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_sales_types`
--

INSERT INTO `0_sales_types` (`id`, `sales_type`, `tax_included`, `factor`, `inactive`, `abbr`, `next_ref`, `delivery_next_ref`) VALUES
(1, 'Export', 0, 1, 0, 'EX', 19, 1),
(2, 'Retail', 0, 1, 0, 'RS', 1, 1),
(3, 'Wholesale', 0, 0.7, 0, 'WS', 1, 1),
(4, 'Inter State', 0, 1, 0, 'IS', 1, 1),
(5, 'Local Sales', 0, 0, 0, 'SP', 3, 1);

-- --------------------------------------------------------

--
-- Table structure for table `0_security_roles`
--

DROP TABLE IF EXISTS `0_security_roles`;
CREATE TABLE IF NOT EXISTS `0_security_roles` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `role` varchar(30) NOT NULL,
  `description` varchar(50) DEFAULT NULL,
  `sections` text,
  `areas` text,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `role` (`role`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_security_roles`
--

INSERT INTO `0_security_roles` (`id`, `role`, `description`, `sections`, `areas`, `inactive`) VALUES
(1, 'Inquiries', 'Inquiries', '768;2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15872;16128', '257;258;259;260;513;514;515;516;517;518;519;520;521;522;523;524;525;773;774;2822;3073;3075;3076;3077;3329;3330;3331;3332;3333;3334;3335;5377;5633;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8450;8451;10497;10753;11009;11010;11012;13313;13315;15617;15618;15619;15620;15621;15622;15623;15624;15625;15626;15873;15882;16129;16130;16131;16132', 0),
(2, 'System Administrator', 'System Administrator', '256;512;768;2816;3072;3328;5376;5632;5888;7936;8192;8448;10496;10752;11008;13056;13312;15616;15872;16128;18432;20736;20992;21248;91136', '257;258;259;260;513;514;515;516;517;518;519;520;521;522;523;524;525;526;769;770;771;772;773;774;2817;2818;2819;2820;2821;2822;2823;3073;3074;3082;3075;3076;3077;3078;3079;3080;3081;3083;3084;3329;3330;3331;3332;3333;3334;3335;3336;5377;5633;5634;5635;5636;5637;5641;5638;5639;5640;5642;5889;5890;5891;5892;7937;7938;7939;7940;7941;7942;7943;8193;8194;8195;8196;8197;8449;8450;8451;10497;10753;10754;10755;10756;10757;11009;11010;11011;11012;13057;13313;13314;13315;15617;15618;15619;15620;15621;15622;15623;15624;15628;15625;15626;15627;15629;15873;15874;15875;15876;15877;15878;15879;15880;15883;15881;15882;15884;16129;16130;16131;16132;18433;18434;20737;20738;20993;21249;91236;91237', 0),
(3, 'Salesman', 'Salesman', '768;3072;5632;8192;15872', '773;774;3073;3075;3081;5633;8194;15873', 0),
(4, 'Stock Manager', 'Stock Manager', '2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15872;16128', '2818;2822;3073;3076;3077;3329;3330;3330;3330;3331;3331;3332;3333;3334;3335;5633;5640;5889;5890;5891;8193;8194;8450;8451;10753;11009;11010;11012;13313;13315;15882;16129;16130;16131;16132', 0),
(5, 'Production Manager', 'Production Manager', '512;2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '521;523;524;2818;2819;2820;2821;2822;2823;3073;3074;3076;3077;3078;3079;3080;3081;3329;3330;3330;3330;3331;3331;3332;3333;3334;3335;5633;5640;5640;5889;5890;5891;8193;8194;8196;8197;8450;8451;10753;10755;11009;11010;11012;13313;13315;15617;15619;15620;15621;15624;15624;15876;15877;15880;15882;16129;16130;16131;16132', 0),
(6, 'Purchase Officer', 'Purchase Officer', '2816;3072;3328;5376;5632;5888;7936;8192;8448;10752;11008;13312;15616', '257;258;259;260;513;514;515;516;517;518;519;520;521;522;523;524;525;526;769;770;771;772;773;774;2817;2818;2819;2820;2821;2822;2823;3084;3336;5377;5633;5634;5635;5636;5637;5641;5642;5889;5890;5891;5892;7937;7939;7940;7941;7942;8193;8194;8196;8197;8449;8450;8451;10497;10753;10754;10755;10757;11011;11012;13057;13313;13315;15617;15619;15620;15621;15624;15873;15874;15875;15876;15877;15878;15879;15880;15883;15881;15882;15884;16129;16130;16131;16132;18433;18434;20737;20738;20993;21249;91236;91237', 0),
(7, 'AR Officer', 'AR Officer', '512;768;2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '521;523;524;771;773;774;2818;2819;2820;2821;2822;2823;3073;3073;3074;3075;3076;3077;3078;3079;3080;3081;3081;3329;3330;3330;3330;3331;3331;3332;3333;3334;3335;5633;5633;5634;5637;5638;5639;5640;5640;5889;5890;5891;8193;8194;8194;8196;8197;8450;8451;10753;10755;11009;11010;11012;13313;13315;15617;15619;15620;15621;15624;15624;15873;15876;15877;15878;15880;15882;16129;16130;16131;16132', 0),
(8, 'AP Officer', 'AP Officer', '512;2816;3072;3328;5376;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '257;258;259;260;521;523;524;769;770;771;772;773;774;2818;2819;2820;2821;2822;2823;3073;3074;3082;3076;3077;3078;3079;3080;3081;3329;3330;3331;3332;3333;3334;3335;5377;5633;5635;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8196;8197;8449;8450;8451;10497;10753;10755;11009;11010;11012;13057;13313;13315;15617;15619;15620;15621;15624;15876;15877;15880;15882;16129;16130;16131;16132', 0),
(9, 'Accountant', 'New Accountant', '512;768;2816;3072;3328;5376;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '257;258;259;260;521;523;524;771;772;773;774;2818;2819;2820;2821;2822;2823;3073;3074;3075;3076;3077;3078;3079;3080;3081;3329;3330;3331;3332;3333;3334;3335;5377;5633;5634;5635;5637;5638;5639;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8196;8197;8449;8450;8451;10497;10753;10755;11009;11010;11012;13313;13315;15617;15618;15619;15620;15621;15624;15873;15876;15877;15878;15880;15882;16129;16130;16131;16132', 0),
(10, 'Sub Admin', 'Sub Admin', '256;512;768;2816;3072;3328;5376;5632;5888;7936;8192;8448;10496;10752;11008;13056;13312;15616;15872;16128;18432', '513;514;515;516;519;520;521;522;523;524;525;526;769;771;772;773;774;2817;2818;2819;2820;2821;2822;2823;3073;3074;3082;3075;3076;3077;3078;3079;3080;3081;3083;3084;3329;3330;3331;3332;3333;3334;3335;3336;5377;5633;5634;5635;5636;5637;5641;5638;5639;5640;5642;5889;5890;5891;5892;7937;7938;7939;7940;7941;7942;7943;8193;8194;8196;8197;8449;8450;8451;10497;10753;10754;10755;10756;10757;11009;11010;11011;11012;13057;13313;13314;13315;15617;15618;15619;15620;15621;15622;15623;15624;15628;15626;15627;15629;15873;15874;15875;15876;15877;15878;15879;15880;15883;15881;15882;15884;16129;16130;16131;16132;18433;18434;20737;20738;20993;21249;91236;91237', 0),
(11, 'Purchase Manager', 'Purchase Manager', '768;3072;3328;5376;5632;5888;7936;8192;8448;10752;11008;13312;15616;18432', '257;258;259;260;513;514;515;516;517;518;519;520;521;522;523;524;525;526;772;773;774;2817;2818;2819;2820;2821;2822;2823;3084;3336;5377;5633;5634;5635;5636;5641;5642;5889;5890;5891;5892;7937;7939;7940;7941;7942;7943;8193;8194;8196;8197;8449;8450;8451;10497;10753;10755;13057;13313;13315;15617;15619;15620;15621;15624;15873;15874;15875;15876;15877;15878;15879;15880;15883;15881;15882;15884;16129;16130;16131;16132;18433;18434;20737;20738;20993;21249;91236;91237', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_service_data`
--

DROP TABLE IF EXISTS `0_service_data`;
CREATE TABLE IF NOT EXISTS `0_service_data` (
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `service_price` double NOT NULL DEFAULT '0',
  `suppliers_uom` char(50) NOT NULL DEFAULT '',
  `conversion_factor` double NOT NULL DEFAULT '1',
  `supplier_description` char(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`supplier_id`,`stock_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_service_orders`
--

DROP TABLE IF EXISTS `0_service_orders`;
CREATE TABLE IF NOT EXISTS `0_service_orders` (
  `order_no` int(11) NOT NULL AUTO_INCREMENT,
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `comments` tinytext,
  `ord_date` date NOT NULL DEFAULT '0000-00-00',
  `required_by` date NOT NULL DEFAULT '0000-00-00',
  `reference` varchar(100) NOT NULL,
  `into_stock_location` varchar(5) NOT NULL,
  `delivery_address` tinytext NOT NULL,
  `total` double NOT NULL DEFAULT '0',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `is_closed` tinyint(1) NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  `sales_order` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`order_no`),
  UNIQUE KEY `reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_service_order_details`
--

DROP TABLE IF EXISTS `0_service_order_details`;
CREATE TABLE IF NOT EXISTS `0_service_order_details` (
  `so_detail_item` int(11) NOT NULL AUTO_INCREMENT,
  `order_no` int(11) NOT NULL,
  `service_item_code` varchar(20) NOT NULL,
  `service_item_description` tinytext,
  `item_code` varchar(20) NOT NULL,
  `description` tinytext,
  `comments` longtext,
  `required_by` date NOT NULL DEFAULT '0000-00-00',
  `quantity_ordered` double NOT NULL DEFAULT '0',
  `quantity_received` double NOT NULL DEFAULT '0',
  `quantity_invoiced` double NOT NULL DEFAULT '0',
  `unit_service_price` double NOT NULL DEFAULT '0',
  `unit_weight_ordered` double NOT NULL DEFAULT '0',
  `unit_weight_received` double NOT NULL DEFAULT '0',
  `unit_weight_invoiced` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`so_detail_item`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_service_purch_data`
--

DROP TABLE IF EXISTS `0_service_purch_data`;
CREATE TABLE IF NOT EXISTS `0_service_purch_data` (
  `supplier_id` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `price` double NOT NULL DEFAULT '0',
  `suppliers_uom` char(50) NOT NULL DEFAULT '',
  `conversion_factor` double NOT NULL DEFAULT '1',
  `supplier_description` char(50) NOT NULL DEFAULT '',
  PRIMARY KEY (`supplier_id`,`stock_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_shippers`
--

DROP TABLE IF EXISTS `0_shippers`;
CREATE TABLE IF NOT EXISTS `0_shippers` (
  `shipper_id` int(11) NOT NULL AUTO_INCREMENT,
  `shipper_name` varchar(60) NOT NULL DEFAULT '',
  `phone` varchar(30) NOT NULL DEFAULT '',
  `phone2` varchar(30) NOT NULL DEFAULT '',
  `contact` tinytext NOT NULL,
  `address` tinytext NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`shipper_id`),
  UNIQUE KEY `name` (`shipper_name`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_shippers`
--

INSERT INTO `0_shippers` (`shipper_id`, `shipper_name`, `phone`, `phone2`, `contact`, `address`, `inactive`) VALUES
(1, 'DHL', '9876987678', '', 'DHL Vinu', 'DHL, Kochi', 0),
(2, 'Expeditor', '87878787878', '343434', 'Prajeesh', 'Expeditor address', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_so_grn_batch`
--

DROP TABLE IF EXISTS `0_so_grn_batch`;
CREATE TABLE IF NOT EXISTS `0_so_grn_batch` (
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

-- --------------------------------------------------------

--
-- Table structure for table `0_so_grn_items`
--

DROP TABLE IF EXISTS `0_so_grn_items`;
CREATE TABLE IF NOT EXISTS `0_so_grn_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `so_grn_batch_id` int(11) DEFAULT NULL,
  `so_detail_item` int(11) NOT NULL DEFAULT '0',
  `item_code` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `service_item_code` varchar(20) NOT NULL,
  `service_item_description` tinytext,
  `comments` tinytext,
  `qty_recd` double NOT NULL DEFAULT '0',
  `quantity_inv` double NOT NULL DEFAULT '0',
  `unit_weight_received` double NOT NULL DEFAULT '0',
  `unit_weight_invoiced` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `so_grn_batch_id` (`so_grn_batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_so_issues`
--

DROP TABLE IF EXISTS `0_so_issues`;
CREATE TABLE IF NOT EXISTS `0_so_issues` (
  `issue_no` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(100) NOT NULL,
  `order_no` int(11) NOT NULL DEFAULT '0',
  `so_detail_item` int(11) NOT NULL DEFAULT '0',
  `issue_date` date DEFAULT NULL,
  `loc_code` varchar(5) DEFAULT NULL,
  `supplier_id` int(11) DEFAULT NULL,
  `workcentre_id` int(11) DEFAULT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`issue_no`),
  UNIQUE KEY `reference` (`reference`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_so_issue_items`
--

DROP TABLE IF EXISTS `0_so_issue_items`;
CREATE TABLE IF NOT EXISTS `0_so_issue_items` (
  `issue_detail_no` int(11) NOT NULL AUTO_INCREMENT,
  `issue_no` int(11) DEFAULT NULL,
  `stock_id` varchar(40) DEFAULT NULL,
  `qty_issued` double DEFAULT NULL,
  `unit_weight_issued` double NOT NULL DEFAULT '0',
  `wastage` double NOT NULL DEFAULT '0',
  `qty_delivered` double NOT NULL DEFAULT '0',
  `unit_weight_delivered` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`issue_detail_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_so_issue_items_delivery`
--

DROP TABLE IF EXISTS `0_so_issue_items_delivery`;
CREATE TABLE IF NOT EXISTS `0_so_issue_items_delivery` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `delivery_no` int(11) NOT NULL DEFAULT '0',
  `issue_detail_no` int(11) NOT NULL,
  `qty_delivered` double NOT NULL DEFAULT '0',
  `weight_delivered` double NOT NULL DEFAULT '0',
  `date_delivered` date NOT NULL,
  `loc_code` varchar(5) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_sql_trail`
--

DROP TABLE IF EXISTS `0_sql_trail`;
CREATE TABLE IF NOT EXISTS `0_sql_trail` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `sql` text NOT NULL,
  `result` tinyint(1) NOT NULL,
  `msg` varchar(255) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_stock_category`
--

DROP TABLE IF EXISTS `0_stock_category`;
CREATE TABLE IF NOT EXISTS `0_stock_category` (
  `category_id` int(11) NOT NULL AUTO_INCREMENT,
  `description` varchar(60) NOT NULL DEFAULT '',
  `dflt_tax_type` int(11) NOT NULL DEFAULT '1',
  `dflt_units` varchar(20) NOT NULL DEFAULT 'each',
  `dflt_mb_flag` char(1) NOT NULL DEFAULT 'B',
  `dflt_item_class` char(1) NOT NULL DEFAULT 'F',
  `dflt_sales_act` varchar(15) NOT NULL DEFAULT '',
  `dflt_cogs_act` varchar(15) NOT NULL DEFAULT '',
  `dflt_inventory_act` varchar(15) NOT NULL DEFAULT '',
  `dflt_adjustment_act` varchar(15) NOT NULL DEFAULT '',
  `dflt_assembly_act` varchar(15) NOT NULL DEFAULT '',
  `dflt_dim1` int(11) DEFAULT NULL,
  `dflt_dim2` int(11) DEFAULT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `dflt_no_sale` tinyint(1) NOT NULL DEFAULT '0',
  `dflt_package` varchar(20) NOT NULL DEFAULT 'NIL',
  `hscode` char(10) DEFAULT NULL,
  `origin` char(1) NOT NULL DEFAULT 'P',
  PRIMARY KEY (`category_id`),
  UNIQUE KEY `description` (`description`)
) ENGINE=MyISAM AUTO_INCREMENT=34 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_stock_category`
--

INSERT INTO `0_stock_category` (`category_id`, `description`, `dflt_tax_type`, `dflt_units`, `dflt_mb_flag`, `dflt_item_class`, `dflt_sales_act`, `dflt_cogs_act`, `dflt_inventory_act`, `dflt_adjustment_act`, `dflt_assembly_act`, `dflt_dim1`, `dflt_dim2`, `inactive`, `dflt_no_sale`, `dflt_package`, `hscode`, `origin`) VALUES
(25, 'JUTE RUGS', 1, 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'ROLL', '', ''),
(26, 'JUTE YARN', 1, 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'Kg', '', ''),
(27, 'JUTE RUGS SEMI FINISHED', 1, 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'ROLL', '', ''),
(28, 'Out Sourced Services', 5, 'ea.', 'D', 'V', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 1, 'ea.', '3254', ''),
(29, 'PVC MATS', 1, 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'BALE', '', ''),
(30, 'RUBBER MATS', 1, 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'BALE', '', ''),
(31, 'PVC MATS SEMI FINISHED', 1, 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'BALE', '', ''),
(32, 'COIR RUGS', 1, 'ROLL', 'M', 'F', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'ROLL', '', ''),
(33, 'COIR RUG SEMIFINISHED', 1, 'Bags', 'M', 'F', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'Bags', '', '');

-- --------------------------------------------------------

--
-- Table structure for table `0_stock_master`
--

DROP TABLE IF EXISTS `0_stock_master`;
CREATE TABLE IF NOT EXISTS `0_stock_master` (
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `category_id` int(11) NOT NULL DEFAULT '0',
  `tax_type_id` int(11) NOT NULL DEFAULT '0',
  `description` varchar(200) NOT NULL DEFAULT '',
  `long_description` tinytext NOT NULL,
  `units` varchar(20) NOT NULL DEFAULT 'each',
  `mb_flag` char(1) NOT NULL DEFAULT 'B',
  `item_class` char(1) DEFAULT NULL,
  `sales_account` varchar(15) NOT NULL DEFAULT '',
  `cogs_account` varchar(15) NOT NULL DEFAULT '',
  `inventory_account` varchar(15) NOT NULL DEFAULT '',
  `adjustment_account` varchar(15) NOT NULL DEFAULT '',
  `assembly_account` varchar(15) NOT NULL DEFAULT '',
  `dimension_id` int(11) DEFAULT NULL,
  `dimension2_id` int(11) DEFAULT NULL,
  `actual_cost` double NOT NULL DEFAULT '0',
  `last_cost` double NOT NULL DEFAULT '0',
  `material_cost` double NOT NULL DEFAULT '0',
  `labour_cost` double NOT NULL DEFAULT '0',
  `overhead_cost` double NOT NULL DEFAULT '0',
  `service_cost` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `no_sale` tinyint(1) NOT NULL DEFAULT '0',
  `editable` tinyint(1) NOT NULL DEFAULT '0',
  `packages` varchar(20) NOT NULL DEFAULT 'NIL',
  `dimension_units` varchar(20) DEFAULT NULL,
  `item_size` varchar(50) DEFAULT NULL,
  `item_color` varchar(30) DEFAULT NULL,
  `item_base` varchar(50) DEFAULT NULL,
  `item_length` double NOT NULL DEFAULT '0',
  `item_width` double NOT NULL DEFAULT '0',
  `unit_weight` double NOT NULL DEFAULT '0',
  `dimension_weight` double NOT NULL DEFAULT '0',
  `item_warp` double NOT NULL DEFAULT '0',
  `item_weft` double NOT NULL DEFAULT '0',
  `finishing` smallint(2) NOT NULL DEFAULT '0',
  `m_units` varchar(20) NOT NULL DEFAULT 'each',
  `m_size` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`stock_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_stock_master`
--

INSERT INTO `0_stock_master` (`stock_id`, `category_id`, `tax_type_id`, `description`, `long_description`, `units`, `mb_flag`, `item_class`, `sales_account`, `cogs_account`, `inventory_account`, `adjustment_account`, `assembly_account`, `dimension_id`, `dimension2_id`, `actual_cost`, `last_cost`, `material_cost`, `labour_cost`, `overhead_cost`, `service_cost`, `inactive`, `no_sale`, `editable`, `packages`, `dimension_units`, `item_size`, `item_color`, `item_base`, `item_length`, `item_width`, `unit_weight`, `dimension_weight`, `item_warp`, `item_weft`, `finishing`, `m_units`, `m_size`) VALUES
('5000', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 60CM X 90CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 60CM X 90CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', 'Mtr', '60CM X 90CM', 'GOLD', 'NATURAL', 0.9, 0.6, 2.05, 3.8, 0, 0, 0, 'Sq. Mtr', 0.54),
('5001', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 60CM X 140CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 60CM X 140CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', 'Mtr', '', '', '', 1.4, 0.6, 3.19, 3.8, 0, 0, 0, 'Sq. Mtr', 0.84),
('5002', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 120CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 120CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '80CM X 120CM', 'NATURAL', 'NATURAL', 1.2, 0.8, 3.64, 3.8, 0, 0, 1, 'Sq. Mtr', 0.96),
('5003', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 90CM X 150CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 90CM X 150CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '90CM X 150CM', 'NATURAL', 'NATURAL', 1.5, 0.9, 5.13, 3.8, 0, 0, 1, 'Sq. Mtr', 1.35),
('5004', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 120CM X 180CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 120CM X 180CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 1.8, 1.2, 8.2, 3.8, 0, 0, 1, 'Sq. Mtr', 2.16),
('5005', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 150CM X 200CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 150CM X 200CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2, 1.5, 11.4, 3.8, 0, 0, 1, 'Sq. Mtr', 3),
('5006', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 160CM X 230CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 160CM X 230CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2.3, 1.6, 13.98, 3.8, 0, 0, 1, 'Sq. Mtr', 3.68),
('5007', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 230CM X 270CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 230CM X 270CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2.7, 2.3, 23.59, 3.8, 0, 0, 1, 'Sq. Mtr', 0),
('5008', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 3M X 4M', 'HSJ GOLD NATURAL BOUCLE TUCKED END 3M X 4M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 4, 3, 45.6, 3.8, 0, 0, 1, 'Sq. Mtr', 12),
('5009', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 200CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 200CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2, 0.8, 6.8, 3.8, 0, 0, 1, 'Sq. Mtr', 1.6),
('5010', 25, 1, 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 300CM', 'HSJ GOLD NATURAL BOUCLE TUCKED END 80CM X 300CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 3, 0.8, 9.12, 3.8, 0, 0, 1, 'Sq. Mtr', 2.4),
('5011', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 60CM X 90CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 60CM X 90CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 0.6, 0.9, 2.5, 3.8, 0, 0, 1, 'Sq. Mtr', 0.54),
('5012', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 60CM X 140CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 60CM X 140CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 1.4, 0.6, 3.91, 3.8, 0, 0, 1, 'Sq. Mtr', 0.84),
('5013', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 150CM X 200CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 150CM X 200CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2, 1.5, 11.4, 3.8, 0, 0, 1, 'Sq. Mtr', 3),
('5014', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 120CM X 180CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 120CM X 180CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 1.8, 1.2, 8.21, 3.8, 0, 0, 1, 'Sq. Mtr', 2.16),
('5015', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 2M X 3M', 'HSJ SILVER NATURAL BOUCLE TUCKED END 2M X 3M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 3, 2, 22.8, 3.8, 0, 0, 1, 'Sq. Mtr', 6),
('5016', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 160CM X 230CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 160CM X 230CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2.3, 1.6, 13.98, 3.8, 0, 0, 1, 'Sq. Mtr', 3.68),
('5017', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 230CM X 270CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 230CM X 270CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2.7, 2.3, 23.59, 3.8, 0, 0, 1, 'Sq. Mtr', 6.21),
('5018', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 3M X 4M', 'HSJ SILVER NATURAL BOUCLE TUCKED END 3M X 4M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 4, 3, 45.6, 3.8, 0, 0, 1, 'Sq. Mtr', 12),
('5019', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 80CM X 200CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 80CM X 200CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2, 0.8, 6.08, 3.8, 0, 0, 1, 'Sq. Mtr', 1.6),
('5020', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 80CM X 300CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 80CM X 300CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 3, 0.8, 9.12, 3.8, 0, 0, 1, 'Sq. Mtr', 2.4),
('5021', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 60CM X 140CM', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 60CM X 140CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 1.4, 0.6, 3.19, 3.8, 0, 0, 1, 'Sq. Mtr', 0.84),
('5022', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 120CM X 180CM', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 120CM X 180CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 1.8, 1.2, 8.2, 3.8, 0, 0, 1, 'Sq. Mtr', 2.16),
('5023', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 150CMX200CM', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 150CMX200CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '150CMX200CM', 'GOLD AND SILVER', 'NATURAL', 2, 1.5, 11.4, 3.8, 0, 0, 1, 'Sq. Mtr', 3),
('5024', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 160CMX230CM', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 160CMX230CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '160CMX230CM', 'GOLD AND SILVER', 'NATURAL', 2.3, 1.6, 13.98, 3.8, 0, 0, 1, 'Sq. Mtr', 3.68),
('5025', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 2MX3M', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 2MX3M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '2MX3M', 'GOLD AND SILVER', 'NATURAL', 3, 2, 22.8, 3.8, 0, 0, 1, 'Sq. Mtr', 6),
('5026', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 3MX4M', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 3MX4M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '3MX4M', 'GOLD AND SILVER', 'NATURAL', 4, 3, 45.6, 3.8, 0, 0, 1, 'Sq. Mtr', 12),
('5027', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 80CMX200CM', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 80CMX200CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '80CMX200CM', 'GOLD AND SILVER', 'NATURAL', 2, 0.8, 6.08, 3.8, 0, 0, 1, 'Sq. Mtr', 1.6),
('5028', 25, 1, 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 80CMX300CM', 'HSJ BOUCLE GOLD AND SILVER NATURAL TUCKED END 80CMX300CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '80CMX300CM', 'GOLD AND SILVER', 'NATURAL', 3, 0.8, 9.12, 3.8, 0, 0, 1, 'Sq. Mtr', 2.4),
('5029', 25, 1, 'HSJ BOUCLE GOLD NATURAL LATEX BACKED 4MX20M', 'HSJ BOUCLE GOLD NATURAL LATEX BACKED 4MX20M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '4MX20M', 'GOLD', 'NATURAL', 20, 4, 304, 3.8, 0, 0, 1, 'Sq. Mtr', 80),
('5030', 25, 1, 'HSJ PANAMA 2X2 GOLD NATURAL LATEX BACKED 4MX20M', 'HSJ PANAMA 2X2 GOLD NATURAL LATEX BACKED 4MX20M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '4MX20M', 'GOLD', 'NATURAL', 20, 4, 264, 3.3, 0, 0, 1, 'Sq. Mtr', 80),
('5031', 25, 1, 'HSJ PANAMA 2X2 SILVER NATURAL LATEX BACKED 4MX20M', 'HSJ PANAMA 2X2 SILVER NATURAL LATEX BACKED 4MX20M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '4MX20M', 'SILVER', 'NATURAL', 20, 4, 264, 3.3, 0, 0, 1, 'Sq. Mtr', 80),
('5032', 26, 1, 'HSJ GOLD NATURAL', '', 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'Kg', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5033', 26, 1, 'MILLSPUN NATURAL', '', 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'Kg', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5034', 26, 1, 'HSJ SILVER NATURAL', '', 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'Kg', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5035', 27, 1, 'HSJ BOUCLE GOLD NATURAL 4MX20M', 'HSJ BOUCLE GOLD NATURAL 4MX20M', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ROLL', '', '4MX20M', 'NATURAL', 'NATURAL', 4, 20, 0, 0, 0, 0, 0, 'Sq. Mtr', 80),
('5036', 27, 1, 'HSJ PANAMA 2X2 GOLD NATURAL 4MX20M', 'HSJ PANAMA 2X2 GOLD NATURAL 4MX20M', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ROLL', '', '4MX20M', 'NATURAL', 'NATURAL', 4, 20, 0, 0, 0, 0, 1, 'Sq. Mtr', 80),
('5037', 27, 1, 'HSJ PANAMA 2X2 SILVER NATURAL 4MX20M', 'HSJ PANAMA 2X2 SILVER NATURAL 4MX20M', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ROLL', '', '4MX20M', 'NATURAL', 'NATURAL', 4, 20, 0, 0, 0, 0, 1, 'Sq. Mtr', 80),
('5039', 25, 1, 'HSJ SILVER NATURAL BOUCLE TUCKED END 90CM X 150CM', 'HSJ SILVER NATURAL BOUCLE TUCKED END 90CM X 150CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '90CM X 150CM', 'SILVER', 'NATURAL', 0.9, 0.6, 2.5, 3.8, 0, 0, 1, 'Sq. Mtr', 0.54),
('5040', 28, 5, 'Weaving', '', 'ea.', 'D', 'V', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ea.', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5041', 29, 1, 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR7381 40 X 75 CM', 'CR7381', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.75, 0.4, 1.74, 5.8, 0, 0, 0, 'Sq. Ft', 3.22),
('5042', 29, 1, 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR4214G 60 X 90 CM', 'CR4214G 60 X 90 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.9, 0.6, 3.13, 5.8, 0, 0, 0, 'Sq. Ft', 5.81),
('5043', 29, 1, 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR HELLOW THERE 60 X 90 CM', 'CR HELLOW THERE 60 X 90 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.9, 0.6, 3.13, 5.8, 0, 0, 0, 'Sq. Ft', 5.81),
('5044', 29, 1, 'PVC DOOR MAT NATURAL PRINT 5.8 KG/M2 CR WELCOME 60 X 120 CM', 'CR WELCOME 60 X 120 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 1.2, 0.6, 4.17, 5.8, 0, 0, 0, 'Sq. Ft', 7.75),
('5045', 29, 1, 'PVC DOOR MAT BLEACH PRINT 5.8 KG/M2 CR 5054 40 X 60 CM', 'CR 5054 40 X 60 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.6, 0.4, 1.39, 5.8, 0, 0, 0, 'Sq. Ft', 2.58),
('5046', 29, 1, 'PVC DOOR MAT BLEACH PRINT 5.8 KG/M2 CR HOME 40 X 75 CM', 'CR HOME 40 X 75 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.75, 0.4, 1.74, 5.8, 0, 0, 0, 'Sq. Ft', 3.22),
('5047', 29, 1, 'PVC DOOR MAT BLEACH PRINT 5.8 KG/M2 CR CHEVRON 60 X 90 CM', 'CR CHEVRON 60 X 90 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.9, 0.6, 3.13, 5.8, 0, 0, 0, 'Sq. Ft', 5.81),
('5048', 30, 1, 'RUBBER HOLLOW MAT 16 MM CR1032 40 X 60 CM', 'CR1032 40 X 60 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.6, 0.4, 0, 0, 0, 0, 0, 'PIECE', 0),
('5049', 30, 1, 'RUBBER HOLLOW MAT 16 MM CR1032BL 50 X 100 CM', 'CR1032BL 50 X 100 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 1, 0.5, 0, 0, 0, 0, 0, 'PIECE', 0),
('5050', 30, 1, 'RUBBER COIR BRUSH MAT BC1 MOULDED RBC 58 45 X 75 CM', 'RBC 58 45 X 75 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.75, 0.45, 0, 0, 0, 0, 0, 'PIECE', 0),
('5051', 30, 1, 'RUBBER COIR BRUSH MAT BC1 MOULDED RBC 18 45 X 75 CM', 'RBC 18 45 X 75 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 0.75, 0.45, 0, 0, 0, 0, 0, 'PIECE', 0),
('5052', 30, 1, 'RUBBER COIR BRUSH MAT BC1 MOULDED RDM 101 60 X 120 CM', 'RDM 101 60 X 120 CM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 1.2, 0.6, 0, 0, 0, 0, 0, 'PIECE', 0),
('5053', 31, 1, 'PVC DOOR MAT NATURAL 5.8 KG/M2 40 X 75 CM', 'PVC DOOR MAT NATURAL 5.8 KG/M2 40 X 75 CM', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'BALE', '', '', '', '', 0.75, 0.4, 1.74, 5.8, 0, 0, 0, 'Sq. Mtr', 0),
('5054', 31, 1, 'PVC DOOR MAT NATURAL 5.8 KG/M2 60 X 90 CM', 'PVC DOOR MAT NATURAL 5.8 KG/M2 60 X 90 CM', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'BALE', '', '', '', '', 0.9, 0.6, 3.13, 5.8, 0, 0, 0, 'Sq. Mtr', 0),
('5055', 31, 1, 'PVC DOOR MAT NATURAL 5.8 KG/M2 60 X 120 CM', 'PVC DOOR MAT NATURAL 5.8 KG/M2 60 X 120 CM', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'BALE', '-1', '', '', '', 1.2, 0.6, 4.17, 5.8, 0, 0, 0, 'Sq. Mtr', 0),
('5056', 31, 1, 'PVC DOOR MAT 5.8 KG/M2 40 X 60 CM', 'PVC DOOR MAT 5.8 KG/M2 40 X 60 CM', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'BALE', '', '', '', '', 0.6, 0.4, 1.39, 5.8, 0, 0, 0, 'Sq. Mtr', 0),
('5057', 30, 1, 'RUBBER HONEY COMB MAT (STABLE MAT) 182 X 122 X 17 MM', 'RUBBER HONEY COMB MAT (STABLE MAT) 182 X 122 X 17 MM', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 182, 122, 0, 0, 0, 0, 0, 'PIECE', 0),
('5058', 28, 5, 'Stensiling', '', 'ea.', 'D', 'V', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ea.', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5059', 25, 1, 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 4&#039; X 6&#039;', 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 4&#039; X 6&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 1.82, 1.21, 8.21, 3.7, 0, 0, 4, 'Sq. Mtr', 2.22),
('5060', 26, 1, 'MILLSPUN NAVY', '', 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'Kg', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5061', 25, 1, 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 5&#039; X 8&#039;', 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 5&#039; X 8&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2.43, 1.52, 13.72, 3.7, 0, 0, 4, 'Sq. Mtr', 3.71),
('5062', 25, 1, 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 7&#039;6&quot; X 9&#039;6&quot;', 'HSJ410-HSJ HERRINGBONE NATUARAL/NAVY TUCKED ENDS 7&#039;6&quot; X 9&#039;6&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 2.89, 2.28, 24.45, 3.7, 0, 0, 4, 'Sq. Mtr', 6.61),
('5063', 26, 1, 'HSJ BLEACH', '', 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'Kg', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5064', 25, 3, 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 5&#039;X7&#039;', 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 5&#039;X7&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 7, 5, 10.75, 3.3, 0, 0, 0, 'Sq. Mtr', 3.25),
('5065', 25, 3, 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 7&#039;3&quot;X9&#039;3&quot;', 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 7&#039;3&quot;X9&#039;3&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 9.25, 7.25, 20.55, 3.3, 0, 0, 0, 'Sq. Mtr', 6.23),
('5066', 25, 3, 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 20&quot;X34&quot;', 'HSJ412-HSJ PANAMA SILVER BLEACH TUCKED END 20&quot;X34&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 34, 24, 1.5, 3.3, 0, 0, 0, 'Sq. Mtr', 0.43),
('5067', 25, 3, 'HSJ BOUCLE GOLD NATURAL LATEX BACKED 4MX30M', 'HSJ BOUCLE GOLD NATURAL LATEX BACKED 4MX30M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '4MX20M', 'GOLD', 'NATURAL', 30, 4, 456, 3.8, 0, 0, 1, 'Sq. Mtr', 120),
('5068', 27, 1, 'HSJ BOUCLE GOLD NATURAL 4MX30M', 'HSJ BOUCLE GOLD NATURAL 4MX30M', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ROLL', '', '', 'NATURAL', 'NATURAL', 4, 30, 456, 0, 0, 0, 0, 'Sq. Mtr', 80),
('5069', 25, 3, 'HSJ PANAMA 2X2 GOLD NATURAL LATEX BACKED 4MX30M', 'HSJ PANAMA 2X2 GOLD NATURAL LATEX BACKED 4MX30M', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '4MX20M', 'GOLD', 'NATURAL', 30, 4, 396, 3.3, 0, 0, 1, 'Sq. Mtr', 120),
('5070', 32, 5, 'COIR HERRINGBONE LATEX BACKED ROLL 4M X 30M', 'COIR HERRINGBONE LATEX BACKED ROLL 4M X 30M', 'ROLL', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', 'Mtr', '', '', '', 30, 4, 228, 0, 0, 0, 0, '', 0),
('5071', 25, 5, 'JUTE WEBBING PLAIN NATURAL 3&#039;5&quot;X66MTR', 'JUTE WEBBING PLAIN NATURAL 3&#039;5&quot;X66MTR', 'ROLL', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'ROLL', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'ROLL', 0),
('5072', 33, 5, 'COIR HERRINGBONE 4M X 30M', 'COIR HERRINGBONE 4M X 30M', 'ROLL', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ROLL', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5073', 25, 3, 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 3&#039;X5&#039;', 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 3&#039;X5&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 5, 3, 4.5, 3.1, 0, 0, 0, 'Sq. Mtr', 1.39),
('5074', 25, 3, 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 5&#039;x7&#039;', 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 5&#039;x7&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 7, 5, 10.5, 3.1, 0, 0, 0, 'Sq. Mtr', 3.25),
('5075', 25, 3, 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 7&#039;3&quot;x9&#039;3&quot;', 'HSJ BOUCLE GOLD NATURAL WITH FRINGES 7&#039;3&quot;x9&#039;3&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 9.25, 7.25, 20, 3.1, 0, 0, 0, 'Sq. Mtr', 6.23),
('5076', 29, 3, 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-1BLK1626 18&quot;X30&quot;', 'PARK0PAR-1BLK1626 18&quot;X30&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 30, 18, 0, 5.8, 0, 0, 0, 'Sq. Ft', 3.75),
('5077', 31, 1, 'PVC DOOR MAT 15MM NATURAL 5.8 KG/M2 18&quot;X30&quot;', 'PVC DOOR MAT NATURAL 5.8 KG/M2 18&quot;X30&quot;', 'PIECE', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '-1', '', '', '', 0, 0, 0, 0, 0, 0, 0, '', 0),
('5078', 29, 3, 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-1GRN1626 18&quot;X30&quot;', 'PARK0PAR-1GRN1626 18&quot;X30&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 30, 18, 0, 5.8, 0, 0, 0, 'Sq. Ft', 3.75),
('5079', 29, 3, 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-1NVY1626 18&quot;X30&quot;', 'PARK0PAR-1NVY1626 18&quot;X30&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 30, 18, 0, 5.8, 0, 0, 0, 'Sq. Ft', 3.75),
('5080', 29, 3, 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-2BLK1626 18&quot;X30&quot;', 'PARK0PAR-2BLK1626 18&quot;X30&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 30, 18, 0, 5.8, 0, 0, 0, 'Sq. Ft', 3.75),
('5081', 29, 3, 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-3BLK1626 18&quot;X30&quot;', 'PARK0PAR-3BLK1626 18&quot;X30&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 30, 18, 0, 5.8, 0, 0, 0, 'Sq. Ft', 3.75),
('5082', 29, 3, 'PVC DOOR MAT NATURAL 5.8 KG/M2 PARK0PAR-4NAT1626 18&quot;X30&quot;', 'PARK0PAR-4NAT1626 18&quot;X30&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 30, 18, 0, 5.8, 0, 0, 0, 'Sq. Ft', 3.75),
('5083', 29, 3, 'PVC DOOR MAT NATURAL 5.8 KG/M2 ALOHAALO-6NAT1626 18&quot;X30&quot;', 'ALOHAALO-6NAT1626 18&quot;X30&quot;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'BALE', '', '', '', '', 30, 18, 0, 5.8, 0, 0, 0, 'Sq. Ft', 3.75),
('5084', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 11&#039;X15&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 11&#039;X15&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 15, 11, 55.5, 3.7, 0, 0, 4, 'Sq. Mtr', 15),
('5085', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 2&#039;X3&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 2&#039;X3&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 'Ft', '', '', '', 3, 2, 2, 3.7, 0, 0, 0, 'Sq. Mtr', 0.557418),
('5086', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 2&#039;3&quot;X6&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 2&#039;3&quot;X6&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 'Ft', '', '', '', 6, 2.25, 4.6, 3.7, 0, 0, 0, 'Sq. Mtr', 1.2541905),
('5087', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 4&#039;X6&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 4&#039;X6&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 6, 4, 8.25, 3.7, 0, 0, 4, 'Sq. Mtr', 2.22),
('5088', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 5&#039;X8&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 5&#039;X8&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 8, 5, 13.75, 3.7, 0, 0, 4, 'Sq. Mtr', 3.71),
('5089', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 6&#039;x9&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 6&#039;x9&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 'Inch', '', '', '', 9, 6, 18.55, 3.7, 0, 0, 0, 'Sq. Mtr', 5.01),
('5090', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 7&#039;x7&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 7&#039;x7&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 7, 7, 17, 3.7, 0, 0, 4, 'Sq. Mtr', 4.55),
('5091', 25, 3, 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 8&#039;x10&#039;', 'HSJ DIAMOND NATURAL TUCKED END (HSJ181) 8&#039;x10&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 10, 8, 27.5, 3.7, 0, 0, 4, 'Sq. Mtr', 7.43),
('5092', 25, 3, 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X10&#039;', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X10&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 10, 2.25, 7.8, 3.7, 0, 0, 4, 'Sq. Mtr', 2.09),
('5093', 25, 3, 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X12&#039;', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X12&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 12, 2.25, 9.25, 3.7, 0, 0, 4, 'Sq. Mtr', 2.5),
('5094', 25, 3, 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X6&#039;', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X6&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 6, 2.25, 4.65, 3.7, 0, 0, 4, 'Sq. Mtr', 1.25),
('5095', 25, 3, 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X8&#039;', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 2&#039;3&quot;X8&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 8, 2.25, 6.2, 3.7, 0, 0, 4, 'Sq. Mtr', 1.67),
('5096', 25, 3, 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 6&#039;X9&#039;', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 6&#039;X9&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 'Ft', '', '', '', 9, 6, 18.6, 3.7, 0, 0, 0, 'Sq. Mtr', 5.016762),
('5097', 25, 3, 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 9&#039;X12&#039;', 'HSJ DIAMOND NATURAL BLACK TUCKED END (HSJ181) 9&#039;X12&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 12, 9, 37, 3.7, 0, 0, 4, 'Sq. Mtr', 10.03),
('5098', 25, 3, 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 2&#039;3&quot;X8&#039;', 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 2&#039;3&quot;X8&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 8, 2.25, 6.2, 3.7, 0, 0, 4, 'Sq. Mtr', 1.67),
('5099', 25, 3, 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 7&#039;X7&#039;', 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 7&#039;X7&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', '', '', '', '', 7, 7, 17, 3.7, 0, 0, 4, 'Sq. Mtr', 4.55),
('5100', 25, 3, 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 8&#039;x10&#039;', 'HSJ DIAMOND NATURAL GREY TUCKED END (HSJ181) 8&#039;x10&#039;', 'PIECE', 'M', 'F', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 'Inch', '', '', '', 10, 8, 27.5, 3.7, 0, 0, 0, 'Sq. Mtr', 0.0516128),
('5101', 26, 1, 'MILLSPUN GREY', 'MILLSPUN GREY', 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'Kg', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5102', 26, 1, 'MILLSPUN BLACK', 'MILLSPUN BLACK', 'Kg', 'B', 'R', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'Kg', '', '', '', '', 0, 0, 0, 0, 0, 0, 0, 'Bags', 0),
('5103', 31, 3, 'PVC MAT NATURAL 5.8KG/M2 18&quot; X 30&quot;', 'PVC MAT NATURAL 5.8KG/M2 18&quot; X 30&quot;', 'Sq. Mtr', 'M', 'S', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'Bags', 'Inch', '', '', '', 30, 18, 0, 0, 0, 0, 0, '', 0),
('5104', 28, 5, 'Tucking', 'Tucking', 'Ft', 'D', 'V', '4010', '5010', '1510', '5040', '1530', NULL, NULL, 0, 0, 0, 0, 0, 0, 0, 1, 0, 'ea.', 'Ft', '', '', '', 1, 1, 0, 0, 0, 0, 0, 'Ft', 1);

--
-- Triggers `0_stock_master`
--
-- 06122017 Do not enable this trigger. This will wipe out the item description in the order details which is not correct
-- DROP TRIGGER IF EXISTS `yis_m_after_update_stock_master`;
-- DELIMITER $$
-- CREATE TRIGGER `yis_m_after_update_stock_master` AFTER UPDATE ON `0_stock_master` FOR EACH ROW IF NEW.description <> OLD.description
-- THEN

-- UPDATE 0_sales_order_details SET description = NEW.description WHERE stk_code= OLD.stock_id;
-- UPDATE 0_service_order_details SET description = NEW.description WHERE item_code= OLD.stock_id;
-- UPDATE 0_purch_order_details SET description = NEW.description WHERE item_code= OLD.stock_id;

-- END IF
-- $$
-- DELIMITER ;

-- --------------------------------------------------------

--
-- Table structure for table `0_stock_moves`
--

DROP TABLE IF EXISTS `0_stock_moves`;
CREATE TABLE IF NOT EXISTS `0_stock_moves` (
  `trans_id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_no` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `type` smallint(6) NOT NULL DEFAULT '0',
  `loc_code` char(5) NOT NULL DEFAULT '',
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `person_id` int(11) DEFAULT NULL,
  `price` double NOT NULL DEFAULT '0',
  `reference` char(40) NOT NULL DEFAULT '',
  `qty` double NOT NULL DEFAULT '1',
  `weight` double NOT NULL DEFAULT '0',
  `discount_percent` double NOT NULL DEFAULT '0',
  `standard_cost` double NOT NULL DEFAULT '0',
  `visible` tinyint(1) NOT NULL DEFAULT '1',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`trans_id`),
  KEY `type` (`type`,`trans_no`),
  KEY `Move` (`stock_id`,`loc_code`,`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_stuffing`
--

DROP TABLE IF EXISTS `0_stuffing`;
CREATE TABLE IF NOT EXISTS `0_stuffing` (
  `stuffing_id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `reference` varchar(60) NOT NULL DEFAULT '',
  `order_` int(11) NOT NULL DEFAULT '0',
  `loc_code` char(5) NOT NULL DEFAULT '',
  `memo_` tinytext NOT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`stuffing_id`),
  KEY `tran_date` (`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_stuffing_details`
--

DROP TABLE IF EXISTS `0_stuffing_details`;
CREATE TABLE IF NOT EXISTS `0_stuffing_details` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `stuffing_id` int(11) DEFAULT NULL,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `quantity` double NOT NULL DEFAULT '0',
  `package_quantity` double NOT NULL DEFAULT '0',
  `quantity_stuffed` double NOT NULL DEFAULT '0',
  `package_quantity_stuffed` double NOT NULL DEFAULT '0',
  `quantity_delivered` double NOT NULL DEFAULT '0',
  `package_quantity_delivered` double NOT NULL DEFAULT '0',
  `units` varchar(20) DEFAULT NULL,
  `packages` varchar(20) DEFAULT NULL,
  `marks` text,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_stuffing_plan`
--

DROP TABLE IF EXISTS `0_stuffing_plan`;
CREATE TABLE IF NOT EXISTS `0_stuffing_plan` (
  `plan_no` int(11) NOT NULL AUTO_INCREMENT,
  `reference` tinytext NOT NULL,
  `order_no` int(11) NOT NULL,
  `version` tinyint(1) UNSIGNED NOT NULL DEFAULT '0',
  `comments` tinytext,
  `planned_date` date NOT NULL DEFAULT '0000-00-00',
  `delivery_date` date NOT NULL DEFAULT '0000-00-00',
  `plan_supervisor` int(11) NOT NULL DEFAULT '1',
  `container_id` varchar(100) NOT NULL DEFAULT '',
  `container_height` double NOT NULL DEFAULT '0',
  `container_width` double NOT NULL DEFAULT '0',
  `container_depth` double NOT NULL DEFAULT '0',
  `container_capacity` double NOT NULL DEFAULT '0',
  `plan_executed` tinyint(1) NOT NULL DEFAULT '0',
  `packing_correction` double NOT NULL DEFAULT '0',
  `stuffing_correction` double NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`plan_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_stuffing_plan_details`
--

DROP TABLE IF EXISTS `0_stuffing_plan_details`;
CREATE TABLE IF NOT EXISTS `0_stuffing_plan_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plan_no` int(11) NOT NULL DEFAULT '0',
  `order_line_id` int(11) NOT NULL,
  `stk_code` varchar(20) NOT NULL DEFAULT '',
  `package_unit` varchar(20) NOT NULL,
  `package_qty` double NOT NULL DEFAULT '0',
  `package_sent` double NOT NULL DEFAULT '0',
  `package_height` double NOT NULL DEFAULT '0',
  `package_width` double NOT NULL DEFAULT '0',
  `package_length` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `sorder` (`plan_no`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_suppliers`
--

DROP TABLE IF EXISTS `0_suppliers`;
CREATE TABLE IF NOT EXISTS `0_suppliers` (
  `supplier_id` int(11) NOT NULL AUTO_INCREMENT,
  `supp_name` varchar(60) NOT NULL DEFAULT '',
  `supp_ref` varchar(30) NOT NULL DEFAULT '',
  `address` tinytext NOT NULL,
  `supp_address` tinytext NOT NULL,
  `gst_no` varchar(25) NOT NULL DEFAULT '',
  `contact` varchar(60) NOT NULL DEFAULT '',
  `supp_account_no` varchar(40) NOT NULL DEFAULT '',
  `website` varchar(100) NOT NULL DEFAULT '',
  `bank_account` varchar(200) NOT NULL DEFAULT '',
  `curr_code` char(3) DEFAULT NULL,
  `payment_terms` int(11) DEFAULT NULL,
  `tax_included` tinyint(1) NOT NULL DEFAULT '0',
  `dimension_id` int(11) DEFAULT '0',
  `dimension2_id` int(11) DEFAULT '0',
  `tax_group_id` int(11) DEFAULT NULL,
  `credit_limit` double NOT NULL DEFAULT '0',
  `purchase_account` varchar(15) NOT NULL DEFAULT '',
  `payable_account` varchar(15) NOT NULL DEFAULT '',
  `payment_discount_account` varchar(15) NOT NULL DEFAULT '',
  `member_adjustment_account` varchar(15) NOT NULL,
  `notes` tinytext NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `less_charges` double DEFAULT '0',
  `supp_member_number` varchar(50) DEFAULT NULL,
  `next_po_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Purchase Order',
  `next_grn_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Goods Received Note',
  `next_inv_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Purchase Invoice',
  `next_dn_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Debit Note',
  `next_pmt_ref` int(6) NOT NULL DEFAULT '0' COMMENT 'Supplier Payment',
  PRIMARY KEY (`supplier_id`),
  KEY `supp_ref` (`supp_ref`)
) ENGINE=MyISAM AUTO_INCREMENT=35 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_suppliers`
--

INSERT INTO `0_suppliers` (`supplier_id`, `supp_name`, `supp_ref`, `address`, `supp_address`, `gst_no`, `contact`, `supp_account_no`, `website`, `bank_account`, `curr_code`, `payment_terms`, `tax_included`, `dimension_id`, `dimension2_id`, `tax_group_id`, `credit_limit`, `purchase_account`, `payable_account`, `payment_discount_account`, `member_adjustment_account`, `notes`, `inactive`, `less_charges`, `supp_member_number`, `next_po_ref`, `next_grn_ref`, `next_inv_ref`, `next_dn_ref`, `next_pmt_ref`) VALUES
(17, 'SAJI P DAS', 'SAJI', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(18, 'BIJU O P', 'BIJU', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(19, 'REKHA T', 'REKHA', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(20, 'PRASANNAN P S', 'PRASANNAN', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(21, 'SURESH K R', 'SURESH', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(22, 'PRASAD K R', 'PRASAD', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(23, 'MAHESH M', 'MAHESH', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(24, 'CHERUVARANAM SOCIETY', 'CHERUVARANAM SOCIETY', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(25, 'ANEESH M MANOJ', 'ANEESH', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(26, 'ANEESH M MANOJ', 'ANEESH', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(27, 'P V COIR', 'P V COIR', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(28, 'S N COIR', 'S N COIR', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(29, 'KARTHIKA SHEERING FACTORY', 'KARTHIKA', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(30, 'ADENS RUBBER', 'ADENS ', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 3, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(31, 'PUTHENPARAMPIL RUBBER TECH', 'PUTHENPARAMPIL', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(32, 'ALLEPPEY FIBER TUFT', 'AFT', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 3, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(33, 'CEEKAY INDUSTRIES', 'CEEKAY INDUSTRIES', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0),
(34, 'V K THILAKAN', 'THILAKAN', '', '', '', '', '', '', '', 'Rs', 7, 0, 0, 0, 1, 0, '', '2100', '5060', '1065', '', 0, 0, '', 0, 0, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_supp_allocations`
--

DROP TABLE IF EXISTS `0_supp_allocations`;
CREATE TABLE IF NOT EXISTS `0_supp_allocations` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `amt` double UNSIGNED DEFAULT NULL,
  `date_alloc` date NOT NULL DEFAULT '0000-00-00',
  `trans_no_from` int(11) DEFAULT NULL,
  `trans_type_from` int(11) DEFAULT NULL,
  `trans_no_to` int(11) DEFAULT NULL,
  `trans_type_to` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `From` (`trans_type_from`,`trans_no_from`),
  KEY `To` (`trans_type_to`,`trans_no_to`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_supp_invoice_items`
--

DROP TABLE IF EXISTS `0_supp_invoice_items`;
CREATE TABLE IF NOT EXISTS `0_supp_invoice_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `supp_trans_no` int(11) DEFAULT NULL,
  `supp_trans_type` int(11) DEFAULT NULL,
  `gl_code` varchar(15) NOT NULL DEFAULT '',
  `grn_item_id` int(11) DEFAULT NULL,
  `po_detail_item_id` int(11) DEFAULT NULL,
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `description` tinytext,
  `line_comments` tinytext,
  `quantity` double NOT NULL DEFAULT '0',
  `unit_price` double NOT NULL DEFAULT '0',
  `unit_tax` double NOT NULL DEFAULT '0',
  `memo_` tinytext,
  `package_qty` double DEFAULT '0',
  `qty_landed` double NOT NULL DEFAULT '0',
  `qty_passed` double NOT NULL DEFAULT '0',
  `qty_rejected` double NOT NULL DEFAULT '0',
  `unit_weight` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `Transaction` (`supp_trans_type`,`supp_trans_no`,`stock_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_supp_trans`
--

DROP TABLE IF EXISTS `0_supp_trans`;
CREATE TABLE IF NOT EXISTS `0_supp_trans` (
  `trans_no` int(11) UNSIGNED NOT NULL DEFAULT '0',
  `type` smallint(6) UNSIGNED NOT NULL DEFAULT '0',
  `supplier_id` int(11) UNSIGNED DEFAULT NULL,
  `reference` tinytext NOT NULL,
  `supp_reference` varchar(60) NOT NULL DEFAULT '',
  `tran_date` date NOT NULL DEFAULT '0000-00-00',
  `due_date` date NOT NULL DEFAULT '0000-00-00',
  `ov_amount` double NOT NULL DEFAULT '0',
  `ov_discount` double NOT NULL DEFAULT '0',
  `ov_gst` double NOT NULL DEFAULT '0',
  `rate` double NOT NULL DEFAULT '1',
  `alloc` double NOT NULL DEFAULT '0',
  `tax_included` tinyint(1) NOT NULL DEFAULT '0',
  `ov_adjustment` double NOT NULL DEFAULT '0',
  `service_charge` double NOT NULL DEFAULT '0',
  `passing_charge` double NOT NULL DEFAULT '0',
  `freight_cost` double NOT NULL DEFAULT '0',
  `roundoff` double NOT NULL DEFAULT '0',
  `less_tds` double NOT NULL DEFAULT '0',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `dimension2_id` int(11) NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`type`,`trans_no`),
  KEY `supplier_id` (`supplier_id`),
  KEY `SupplierID_2` (`supplier_id`,`supp_reference`),
  KEY `type` (`type`),
  KEY `tran_date` (`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_supp_transaction_notes`
--

DROP TABLE IF EXISTS `0_supp_transaction_notes`;
CREATE TABLE IF NOT EXISTS `0_supp_transaction_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_type` int(11) NOT NULL,
  `trans_no` int(11) NOT NULL,
  `notes_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_user_id` int(11) NOT NULL,
  `notes` mediumtext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_sys_prefs`
--

DROP TABLE IF EXISTS `0_sys_prefs`;
CREATE TABLE IF NOT EXISTS `0_sys_prefs` (
  `name` varchar(35) NOT NULL DEFAULT '',
  `category` varchar(30) DEFAULT NULL,
  `type` varchar(20) NOT NULL DEFAULT '',
  `length` smallint(6) DEFAULT NULL,
  `value` tinytext,
  PRIMARY KEY (`name`),
  KEY `category` (`category`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_sys_prefs`
--

INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES
('coy_name', 'setup.company', 'varchar', 60, 'Classic Coir Factory'),
('gst_no', 'setup.company', 'varchar', 25, '32ADSPP6808J1Z2'),
('coy_no', 'setup.company', 'varchar', 25, ''),
('tax_prd', 'setup.company', 'int', 11, '1'),
('tax_last', 'setup.company', 'int', 11, '1'),
('postal_address', 'setup.company', 'tinytext', 0, 'IV/833, MSP, \r\nValavanad, Pollethai P.O.,\r\nAlappuzha - 688 522, Kerala, India'),
('phone', 'setup.company', 'varchar', 30, '+91 477 2242281, 2246356'),
('fax', 'setup.company', 'varchar', 30, '+91 477 2241194'),
('email', 'setup.company', 'varchar', 100, 'shan@classiccoir.com'),
('coy_logo', 'setup.company', 'varchar', 100, 'logo.jpg'),
('domicile', 'setup.company', 'varchar', 55, 'INDIA'),
('curr_default', 'setup.company', 'char', 3, 'Rs'),
('use_dimension', 'setup.company', 'tinyint', 1, '1'),
('f_year', 'setup.company', 'int', 11, '2'),
('no_item_list', 'setup.company', 'tinyint', 1, '0'),
('no_customer_list', 'setup.company', 'tinyint', 1, '0'),
('no_supplier_list', 'setup.company', 'tinyint', 1, '0'),
('base_sales', 'setup.company', 'int', 11, '3'),
('time_zone', 'setup.company', 'tinyint', 1, '0'),
('add_pct', 'setup.company', 'int', 5, '-1'),
('round_to', 'setup.company', 'int', 5, '50'),
('login_tout', 'setup.company', 'smallint', 6, '6000'),
('past_due_days', 'glsetup.general', 'int', 11, '30'),
('profit_loss_year_act', 'glsetup.general', 'varchar', 15, '9990'),
('retained_earnings_act', 'glsetup.general', 'varchar', 15, '3590'),
('bank_charge_act', 'glsetup.general', 'varchar', 15, '5690'),
('exchange_diff_act', 'glsetup.general', 'varchar', 15, '4450'),
('default_credit_limit', 'glsetup.customer', 'int', 11, '1000'),
('accumulate_shipping', 'glsetup.customer', 'tinyint', 1, '0'),
('legal_text', 'glsetup.customer', 'tinytext', 0, 'Legal text on Invoice'),
('freight_act', 'glsetup.customer', 'varchar', 15, '4430'),
('debtors_act', 'glsetup.sales', 'varchar', 15, '1200'),
('default_sales_act', 'glsetup.sales', 'varchar', 15, '4010'),
('default_sales_discount_act', 'glsetup.sales', 'varchar', 15, '4510'),
('default_prompt_payment_act', 'glsetup.sales', 'varchar', 15, '4500'),
('default_delivery_required', 'glsetup.sales', 'smallint', 6, '1'),
('default_dim_required', 'glsetup.dims', 'int', 11, '20'),
('pyt_discount_act', 'glsetup.purchase', 'varchar', 15, '5060'),
('creditors_act', 'glsetup.purchase', 'varchar', 15, '2100'),
('po_over_receive', 'glsetup.purchase', 'int', 11, '10'),
('po_over_charge', 'glsetup.purchase', 'int', 11, '10'),
('allow_negative_stock', 'glsetup.inventory', 'tinyint', 1, '1'),
('default_inventory_act', 'glsetup.items', 'varchar', 15, '1510'),
('default_cogs_act', 'glsetup.items', 'varchar', 15, '5010'),
('default_adj_act', 'glsetup.items', 'varchar', 15, '5040'),
('default_inv_sales_act', 'glsetup.items', 'varchar', 15, '4010'),
('default_assembly_act', 'glsetup.items', 'varchar', 15, '1530'),
('default_workorder_required', 'glsetup.manuf', 'int', 11, '20'),
('version_id', 'system', 'varchar', 11, '2.3rc'),
('auto_curr_reval', 'setup.company', 'smallint', 6, ''),
('grn_clearing_act', 'glsetup.purchase', 'varchar', 15, '1550'),
('bcc_email', 'setup.company', 'varchar', 100, 'shan@classiccoir.com'),
('city', 'setup.company', 'varchar', 100, 'Alappuzha'),
('service_charge_act', 'glsetup.customer', 'varchar', 15, '4550'),
('drawback_act', 'glsetup.sales', 'varchar', 15, '4510'),
('pyt_tds_act', 'glsetup.purchase', 'varchar', 15, '2170'),
('default_bank_act', 'glsetup.general', 'smallint', 6, '2'),
('wf_sales_quote', 'wf.salesquote', 'tinyint', 1, ''),
('wf_sales_order', 'wf.salesorder', 'tinyint', 1, '1'),
('wf_sales_delivery', 'wf.salesdelivery', 'tinyint', 1, '1'),
('wf_sales_invoice', 'wf.salesinvoice', 'tinyint', 1, '1'),
('wf_sales_payment', 'wf.salespayment', 'tinyint', 1, '1'),
('wf_sales_credit', 'wf.salescredit', 'tinyint', 1, '1'),
('wf_purchase_order', 'wf.purchaseorder', 'tinyint', 1, '1'),
('wf_purchase_delivery', 'wf.purchasedelivery', 'tinyint', 1, '1'),
('wf_purchase_invoice', 'wf.purchaseinvoice', 'tinyint', 1, '1'),
('wf_purchase_payment', 'wf.purchasepayment', 'tinyint', 1, '1'),
('wf_purchase_debit', 'wf.purchasedebit', 'tinyint', 1, '1'),
('roundoff_act', 'glsetup.general', 'varchar', 15, '4560'),
('wf_service_order', 'wf.serviceorder', 'tinyint', 1, '1'),
('default_service_item', 'glsetup.purchase', 'varchar', 25, '5020'),
('wf_work_order', 'wf.workorder', 'tinyint', 1, '1'),
('hsn_size', 'glsetup.items', 'tinyint', 2, '4'),
('show_sales_hsn', 'glsetup.sales', 'tinyint', 1, '1'),
('show_purchase_hsn', 'glsetup.purchase', 'tinyint', 1, '1'),
('show_service_hsn', 'glsetup. purchase', 'tinyint', 1, '1'),
('wf_service_order_issue', 'wf.serviceorderissue', 'tinyint', 1, '1');

-- --------------------------------------------------------

--
-- Table structure for table `0_sys_types`
--

DROP TABLE IF EXISTS `0_sys_types`;
CREATE TABLE IF NOT EXISTS `0_sys_types` (
  `type_id` smallint(6) NOT NULL DEFAULT '0',
  `type_no` int(11) NOT NULL DEFAULT '1',
  `next_reference` varchar(100) NOT NULL DEFAULT '',
  `parent_type_id` smallint(6) NOT NULL,
  `child_type_id` smallint(6) NOT NULL,
  `task_name` varchar(80) NOT NULL,
  `task_desc` text NOT NULL,
  `prefix` varchar(20) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `is_valid` char(1) NOT NULL DEFAULT 'Y',
  PRIMARY KEY (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_sys_types`
--

INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) VALUES
(0, 17, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(1, 7, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(2, 4, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(4, 3, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(10, 16, '1', 0, 0, '', '', 'INV/', '/2017-18', 'Y'),
(11, 2, '1', 0, 0, '', '', 'CN/', '/2017-18', 'Y'),
(12, 6, '1', 0, 0, '', '', 'RCPT/', '/2017-18', 'Y'),
(13, 1, '1', 0, 0, '', '', 'DN/', '/2017-18', 'Y'),
(16, 2, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(17, 2, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(18, 1, '1', 0, 0, '', '', 'PO/', '/2017-18', 'Y'),
(20, 6, '1', 0, 0, '', '', 'PI/', '/2017-18', 'Y'),
(21, 1, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(22, 3, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(25, 1, '1', 0, 0, '', '', 'GRN/', '/2017-18', 'Y'),
(26, 1, '1', 0, 0, '', '', 'WO/', '/2017-18', 'Y'),
(28, 1, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(29, 1, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(30, 0, '1', 0, 0, '', '', 'SO/', '/2017-18', 'Y'),
(32, 0, '1', 0, 0, '', '', 'QUO/', '/2017-18', 'Y'),
(35, 1, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(40, 1, '1', 0, 0, '', '', 'DIM/', '/2017-18', 'Y'),
(45, 1, '1', 0, 0, '', '', 'STF/', '/2017-18', 'Y'),
(46, 1, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(47, 1, '5629', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(48, 1, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(49, 1, '1', 0, 0, '', '', NULL, '/2017-18', 'Y'),
(50, 1, '5105', 0, 0, '', '', NULL, '/2017-18', 'Y');

-- --------------------------------------------------------

--
-- Table structure for table `0_tags`
--

DROP TABLE IF EXISTS `0_tags`;
CREATE TABLE IF NOT EXISTS `0_tags` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `type` smallint(6) NOT NULL,
  `name` varchar(30) NOT NULL,
  `description` varchar(60) DEFAULT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `type` (`type`,`name`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_tag_associations`
--

DROP TABLE IF EXISTS `0_tag_associations`;
CREATE TABLE IF NOT EXISTS `0_tag_associations` (
  `record_id` varchar(15) NOT NULL,
  `tag_id` int(11) NOT NULL,
  UNIQUE KEY `record_id` (`record_id`,`tag_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_tax_groups`
--

DROP TABLE IF EXISTS `0_tax_groups`;
CREATE TABLE IF NOT EXISTS `0_tax_groups` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(60) NOT NULL DEFAULT '',
  `tax_shipping` tinyint(1) NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=InnoDB AUTO_INCREMENT=5 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_tax_groups`
--

INSERT INTO `0_tax_groups` (`id`, `name`, `tax_shipping`, `inactive`) VALUES
(1, 'Zero Tax', 0, 0),
(2, 'Non Taxable', 0, 0),
(3, 'GST', 0, 0),
(4, 'IGST', 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_tax_group_items`
--

DROP TABLE IF EXISTS `0_tax_group_items`;
CREATE TABLE IF NOT EXISTS `0_tax_group_items` (
  `tax_group_id` int(11) NOT NULL DEFAULT '0',
  `tax_type_id` int(11) NOT NULL DEFAULT '0',
  `rate` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`tax_group_id`,`tax_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_tax_group_items`
--

INSERT INTO `0_tax_group_items` (`tax_group_id`, `tax_type_id`, `rate`) VALUES
(3, 1, 2.5),
(3, 2, 2.5),
(3, 4, 6),
(3, 5, 6),
(3, 7, 9),
(3, 8, 9),
(3, 10, 14),
(3, 11, 14),
(4, 3, 5),
(4, 6, 12),
(4, 9, 18),
(4, 12, 28);

-- --------------------------------------------------------

--
-- Table structure for table `0_tax_types`
--

DROP TABLE IF EXISTS `0_tax_types`;
CREATE TABLE IF NOT EXISTS `0_tax_types` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `rate` double NOT NULL DEFAULT '0',
  `sales_gl_code` varchar(15) NOT NULL DEFAULT '',
  `purchasing_gl_code` varchar(15) NOT NULL DEFAULT '',
  `name` varchar(60) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=27 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_tax_types`
--

INSERT INTO `0_tax_types` (`id`, `rate`, `sales_gl_code`, `purchasing_gl_code`, `name`, `inactive`) VALUES
(1, 2.5, '2152', '1212', 'SGST 2.5', 0),
(2, 2.5, '2156', '1216', 'CGST 2.5', 0),
(3, 5, '2160', '1220', 'IGST 5', 0),
(4, 6, '2153', '1213', 'SGST 6', 0),
(5, 6, '2157', '1217', 'CGST 6', 0),
(6, 12, '2161', '1221', 'IGST 12', 0),
(7, 9, '2154', '1214', 'SGST 9', 0),
(8, 9, '2158', '1218', 'CGST 9', 0),
(9, 18, '2162', '1222', 'IGST 18', 0),
(10, 14, '2155', '1215', 'SGST 14', 0),
(11, 14, '2159', '1219', 'CGST 14', 0),
(12, 28, '2163', '1223', 'IGST 28', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_trans_notes`
--

DROP TABLE IF EXISTS `0_trans_notes`;
CREATE TABLE IF NOT EXISTS `0_trans_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_type` int(11) NOT NULL,
  `trans_no` int(11) NOT NULL,
  `notes_date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_user_id` int(11) NOT NULL,
  `notes` mediumtext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_trans_tax_details`
--

DROP TABLE IF EXISTS `0_trans_tax_details`;
CREATE TABLE IF NOT EXISTS `0_trans_tax_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_type` smallint(6) DEFAULT NULL,
  `trans_no` int(11) DEFAULT NULL,
  `tran_date` date NOT NULL,
  `tax_type_id` int(11) NOT NULL DEFAULT '0',
  `rate` double NOT NULL DEFAULT '0',
  `ex_rate` double NOT NULL DEFAULT '1',
  `included_in_price` tinyint(1) NOT NULL DEFAULT '0',
  `net_amount` double NOT NULL DEFAULT '0',
  `amount` double NOT NULL DEFAULT '0',
  `memo` tinytext,
  PRIMARY KEY (`id`),
  KEY `Type_and_Number` (`trans_type`,`trans_no`),
  KEY `tran_date` (`tran_date`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_uomconverter`
--

DROP TABLE IF EXISTS `0_uomconverter`;
CREATE TABLE IF NOT EXISTS `0_uomconverter` (
  `uom_id` int(11) NOT NULL AUTO_INCREMENT,
  `from_uom` varchar(30) NOT NULL,
  `to_uom` varchar(30) NOT NULL,
  `multiplier` double DEFAULT NULL,
  PRIMARY KEY (`uom_id`)
) ENGINE=InnoDB AUTO_INCREMENT=6 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_uomconverter`
--

INSERT INTO `0_uomconverter` (`uom_id`, `from_uom`, `to_uom`, `multiplier`) VALUES
(1, 'Mtr', 'Sq. Mtr', 1),
(2, 'CM', 'Sq. Mtr', 0.0001),
(3, 'Inch', 'Sq. Mtr', 0.00064516),
(4, 'Ft', 'Sq. Mtr', 0.092903),
(5, 'Ft', 'Ft', 1);

-- --------------------------------------------------------

--
-- Table structure for table `0_useronline`
--

DROP TABLE IF EXISTS `0_useronline`;
CREATE TABLE IF NOT EXISTS `0_useronline` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `timestamp` int(15) NOT NULL DEFAULT '0',
  `ip` varchar(40) NOT NULL DEFAULT '',
  `file` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `timestamp` (`timestamp`),
  KEY `ip` (`ip`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_users`
--

DROP TABLE IF EXISTS `0_users`;
CREATE TABLE IF NOT EXISTS `0_users` (
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `user_id` varchar(60) NOT NULL DEFAULT '',
  `password` varchar(100) NOT NULL DEFAULT '',
  `real_name` varchar(100) NOT NULL DEFAULT '',
  `role_id` int(11) NOT NULL DEFAULT '1',
  `phone` varchar(30) NOT NULL DEFAULT '',
  `email` varchar(100) DEFAULT NULL,
  `language` varchar(20) DEFAULT NULL,
  `date_format` tinyint(1) NOT NULL DEFAULT '0',
  `date_sep` tinyint(1) NOT NULL DEFAULT '0',
  `tho_sep` tinyint(1) NOT NULL DEFAULT '0',
  `dec_sep` tinyint(1) NOT NULL DEFAULT '0',
  `theme` varchar(20) NOT NULL DEFAULT 'default',
  `page_size` varchar(20) NOT NULL DEFAULT 'A4',
  `prices_dec` smallint(6) NOT NULL DEFAULT '2',
  `qty_dec` smallint(6) NOT NULL DEFAULT '2',
  `rates_dec` smallint(6) NOT NULL DEFAULT '4',
  `percent_dec` smallint(6) NOT NULL DEFAULT '1',
  `show_gl` tinyint(1) NOT NULL DEFAULT '1',
  `show_codes` tinyint(1) NOT NULL DEFAULT '0',
  `show_hints` tinyint(1) NOT NULL DEFAULT '0',
  `last_visit_date` datetime DEFAULT NULL,
  `query_size` tinyint(1) DEFAULT '10',
  `graphic_links` tinyint(1) DEFAULT '1',
  `pos` smallint(6) DEFAULT '1',
  `print_profile` varchar(30) NOT NULL DEFAULT '1',
  `rep_popup` tinyint(1) DEFAULT '1',
  `sticky_doc_date` tinyint(1) DEFAULT '0',
  `startup_tab` varchar(20) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `user_id` (`user_id`)
) ENGINE=MyISAM AUTO_INCREMENT=12 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_users`
--

INSERT INTO `0_users` (`id`, `user_id`, `password`, `real_name`, `role_id`, `phone`, `email`, `language`, `date_format`, `date_sep`, `tho_sep`, `dec_sep`, `theme`, `page_size`, `prices_dec`, `qty_dec`, `rates_dec`, `percent_dec`, `show_gl`, `show_codes`, `show_hints`, `last_visit_date`, `query_size`, `graphic_links`, `pos`, `print_profile`, `rep_popup`, `sticky_doc_date`, `startup_tab`, `inactive`) VALUES
(1, 'admin', '8b4fb7885b12ef2c1e1c77003d3f834f', 'Administrator', 2, '', 'roshrnair@yuktiinfosys.com', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-11-29 20:03:42', 15, 1, 1, '', 1, 0, 'Dashboard', 0),
(2, 'roshrnair', '8b4fb7885b12ef2c1e1c77003d3f834f', 'Rosh R Nair', 2, '', 'roshrnair@yuktiinfosys.com', 'C', 1, 0, 0, 0, 'aqua', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-10-04 09:32:24', 15, 1, 1, '', 1, 0, 'orders', 0),
(3, 'subadmin', 'fe01ce2a7fbac8fafaed7c982a04e229', 'Sub Admin User', 10, '', 'info@yuktiinfosys.com', 'C', 1, 0, 0, 0, 'aqua', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-10-04 12:52:38', 15, 1, 1, '', 1, 0, 'orders', 0),
(4, 'sangeetha', '5f4dcc3b5aa765d61d8327deb882cf99', 'Sangeetha', 11, '', '', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-10-05 09:38:14', 15, 1, 1, '', 1, 0, 'Dashboard', 0),
(5, 'krishna', '5f4dcc3b5aa765d61d8327deb882cf99', 'Krishna', 11, '', '', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-09-19 14:21:07', 15, 1, 1, '', 1, 0, 'Dashboard', 0),
(6, 'lalji', '5f4dcc3b5aa765d61d8327deb882cf99', 'Lalji', 11, '', '', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-11-03 14:34:16', 15, 1, 1, '', 1, 0, 'Dashboard', 0),
(7, 'sooraj', '5f4dcc3b5aa765d61d8327deb882cf99', 'Sooraj', 11, '', '', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-11-03 10:29:57', 15, 1, 1, '', 1, 0, 'Dashboard', 0),
(8, 'vivek', '5f4dcc3b5aa765d61d8327deb882cf99', 'Vivek', 11, '', 'vivek@classiccoir.com', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-11-06 17:37:58', 15, 1, 1, '', 1, 0, 'AP', 0),
(9, 'baburaj', 'e7476ca55559e029965da4e8f1018e45', 'Baburaj', 10, '', 'marketing@classiccoir.com', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-11-22 16:13:29', 15, 1, 1, '', 1, 0, 'Dashboard', 0),
(10, 'shaan', '5f4dcc3b5aa765d61d8327deb882cf99', 'Shaan', 10, '', 'shan@classiccoir.com', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-11-09 09:46:13', 15, 1, 1, '', 1, 0, 'Dashboard', 0),
(11, 'vishal', '5f4dcc3b5aa765d61d8327deb882cf99', 'Vishal', 2, '', '', 'C', 1, 0, 0, 0, 'default', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-10-05 15:00:13', 15, 1, 1, '', 1, 0, 'Dashboard', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_voided`
--

DROP TABLE IF EXISTS `0_voided`;
CREATE TABLE IF NOT EXISTS `0_voided` (
  `type` int(11) NOT NULL DEFAULT '0',
  `id` int(11) NOT NULL DEFAULT '0',
  `date_` date NOT NULL DEFAULT '0000-00-00',
  `memo_` tinytext NOT NULL,
  UNIQUE KEY `id` (`type`,`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_wf_case`
--

DROP TABLE IF EXISTS `0_wf_case`;
CREATE TABLE IF NOT EXISTS `0_wf_case` (
  `case_id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `type_id` smallint(6) NOT NULL DEFAULT '0',
  `case_status` smallint(2) NOT NULL DEFAULT '55',
  `trans_no` int(10) UNSIGNED NOT NULL DEFAULT '0',
  `start_date` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `end_date` datetime DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `created_user` varchar(16) DEFAULT NULL,
  `revised_date` datetime DEFAULT NULL,
  `revised_user` varchar(16) DEFAULT NULL,
  `memo` mediumtext,
  `person_id` int(11) NOT NULL,
  `dimension_id` int(11) NOT NULL,
  PRIMARY KEY (`case_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_wf_task_approver`
--

DROP TABLE IF EXISTS `0_wf_task_approver`;
CREATE TABLE IF NOT EXISTS `0_wf_task_approver` (
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `type_id` smallint(6) NOT NULL,
  `approver_id` smallint(6) NOT NULL,
  `is_group` char(1) NOT NULL DEFAULT 'Y',
  `is_valid` char(1) NOT NULL DEFAULT 'Y',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_user` smallint(6) NOT NULL DEFAULT '0',
  `revised_date` datetime DEFAULT NULL,
  `revised_user` smallint(6) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=154 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_wf_task_approver`
--

INSERT INTO `0_wf_task_approver` (`id`, `type_id`, `approver_id`, `is_group`, `is_valid`, `start_date`, `end_date`, `created_date`, `created_user`, `revised_date`, `revised_user`) VALUES
(120, 30, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(121, 13, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(122, 10, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(123, 12, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(124, 11, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(125, 18, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(126, 25, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(127, 20, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(128, 22, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(129, 47, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(130, 26, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(131, 49, 2, 'Y', 'Y', '2017-09-21', NULL, '2017-09-21 13:20:54', 0, NULL, 0),
(136, 32, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(137, 30, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(138, 13, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(139, 10, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(140, 12, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(141, 11, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(142, 18, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(143, 25, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(144, 20, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(145, 22, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(146, 21, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(147, 47, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(148, 26, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(149, 49, 10, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:16:07', 0, NULL, 0),
(150, 18, 11, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:17:31', 0, NULL, 0),
(151, 47, 11, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:17:31', 0, NULL, 0),
(152, 26, 11, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:17:31', 0, NULL, 0),
(153, 49, 11, 'Y', 'Y', '2017-10-17', NULL, '2017-10-17 10:17:31', 0, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_wf_workflow`
--

DROP TABLE IF EXISTS `0_wf_workflow`;
CREATE TABLE IF NOT EXISTS `0_wf_workflow` (
  `workflow_id` smallint(5) UNSIGNED NOT NULL DEFAULT '0',
  `workflow_name` varchar(80) NOT NULL DEFAULT '',
  `workflow_desc` text,
  `start_task_id` smallint(5) UNSIGNED NOT NULL DEFAULT '0',
  `is_valid` char(1) NOT NULL DEFAULT 'N',
  `workflow_errors` text,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT '0000-00-00 00:00:00',
  `created_user` varchar(16) DEFAULT NULL,
  `revised_date` datetime DEFAULT NULL,
  `revised_user` varchar(16) DEFAULT NULL,
  PRIMARY KEY (`workflow_id`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_wf_workflow_approver`
--

DROP TABLE IF EXISTS `0_wf_workflow_approver`;
CREATE TABLE IF NOT EXISTS `0_wf_workflow_approver` (
  `id` smallint(6) NOT NULL AUTO_INCREMENT,
  `workflow_id` smallint(6) NOT NULL,
  `approver_id` smallint(6) NOT NULL,
  `is_group` char(1) NOT NULL DEFAULT 'Y',
  `is_valid` char(1) NOT NULL DEFAULT 'Y',
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `created_date` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `created_user` smallint(6) NOT NULL DEFAULT '0',
  `revised_date` datetime DEFAULT NULL,
  `revised_user` smallint(6) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_workcentres`
--

DROP TABLE IF EXISTS `0_workcentres`;
CREATE TABLE IF NOT EXISTS `0_workcentres` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` char(40) NOT NULL DEFAULT '',
  `description` char(50) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_workcentres`
--

INSERT INTO `0_workcentres` (`id`, `name`, `description`, `inactive`) VALUES
(1, 'Pollethai', 'Pollethai Manufacturing Unit', 0),
(2, 'Outsourced', 'Outsourced Service Provider', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_workorders`
--

DROP TABLE IF EXISTS `0_workorders`;
CREATE TABLE IF NOT EXISTS `0_workorders` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `wo_ref` varchar(60) NOT NULL DEFAULT '',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `loc_code` varchar(5) NOT NULL DEFAULT '',
  `units_reqd` double NOT NULL DEFAULT '1',
  `stock_id` varchar(20) NOT NULL DEFAULT '',
  `date_` date NOT NULL DEFAULT '0000-00-00',
  `type` tinyint(4) NOT NULL DEFAULT '0',
  `required_by` date NOT NULL DEFAULT '0000-00-00',
  `released_date` date NOT NULL DEFAULT '0000-00-00',
  `units_issued` double NOT NULL DEFAULT '0',
  `closed` tinyint(1) NOT NULL DEFAULT '0',
  `released` tinyint(1) NOT NULL DEFAULT '0',
  `additional_costs` double NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  `sales_order_id` int(11) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `wo_ref` (`wo_ref`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_wo_issues`
--

DROP TABLE IF EXISTS `0_wo_issues`;
CREATE TABLE IF NOT EXISTS `0_wo_issues` (
  `issue_no` int(11) NOT NULL AUTO_INCREMENT,
  `workorder_id` int(11) NOT NULL DEFAULT '0',
  `reference` varchar(100) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `loc_code` varchar(5) DEFAULT NULL,
  `workcentre_id` int(11) DEFAULT NULL,
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`issue_no`),
  KEY `workorder_id` (`workorder_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_wo_issue_items`
--

DROP TABLE IF EXISTS `0_wo_issue_items`;
CREATE TABLE IF NOT EXISTS `0_wo_issue_items` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `stock_id` varchar(40) DEFAULT NULL,
  `issue_id` int(11) DEFAULT NULL,
  `qty_issued` double DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_wo_manufacture`
--

DROP TABLE IF EXISTS `0_wo_manufacture`;
CREATE TABLE IF NOT EXISTS `0_wo_manufacture` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `reference` varchar(100) DEFAULT NULL,
  `workorder_id` int(11) NOT NULL DEFAULT '0',
  `quantity` double NOT NULL DEFAULT '0',
  `date_` date NOT NULL DEFAULT '0000-00-00',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `workorder_id` (`workorder_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_wo_requirements`
--

DROP TABLE IF EXISTS `0_wo_requirements`;
CREATE TABLE IF NOT EXISTS `0_wo_requirements` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `workorder_id` int(11) NOT NULL DEFAULT '0',
  `stock_id` char(20) NOT NULL DEFAULT '',
  `workcentre` int(11) NOT NULL DEFAULT '0',
  `units_req` double NOT NULL DEFAULT '1',
  `std_cost` double NOT NULL DEFAULT '0',
  `loc_code` char(5) NOT NULL DEFAULT '',
  `units_issued` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  KEY `workorder_id` (`workorder_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
