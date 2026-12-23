-- phpMyAdmin SQL Dump
-- version 4.6.3
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Mar 07, 2017 at 06:32 AM
-- Server version: 5.6.30
-- PHP Version: 5.6.21

-- Dump generated after alter_v1 and alter_v2

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `yrp_coir_v22_dev`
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
) ENGINE=MyISAM AUTO_INCREMENT=9 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_areas`
--

INSERT INTO `0_areas` (`area_code`, `description`, `inactive`) VALUES
(1, 'San Fransisco, USA', 0),
(2, 'New Jersey, USA', 0),
(3, 'New York, USA', 0),
(4, 'London, UK', 0),
(5, 'Perth, Australia', 0),
(6, 'Sydney, Australia', 0),
(7, 'Delhi', 0),
(8, 'Uttar Pradesh', 0);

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
  `filetype` varchar(60) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `type_no` (`type_no`,`trans_no`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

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
  PRIMARY KEY (`id`),
  KEY `Seq` (`fiscal_year`,`gl_date`,`gl_seq`),
  KEY `Type_and_Number` (`type`,`trans_no`)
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

INSERT INTO `0_bank_accounts` (`account_code`, `account_type`, `bank_account_name`, `bank_account_number`, `bank_name`, `bank_address`, `bank_curr_code`, `dflt_curr_act`, `id`, `last_reconciled_date`, `ending_reconcile_balance`, `inactive`) VALUES
('1065', 3, 'Kommady Petty Cash Account', 'NA', 'NA', 'Kommady Main Office', 'Rs', 0, 1, '0000-00-00 00:00:00', 0, 0),
('1070', 2, 'Indian Bank CA', '78878786878', 'Indian Bank', 'Indian Bank,\nAlappuzha', 'Rs', 1, 2, '0000-00-00 00:00:00', 0, 0);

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
('2150', '', 'Sales Tax', '4', 0),
('2160', '', 'Accrued Use Tax Payable', '4', 0),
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
('1215', '', 'CENVAT Paid', '2', 0),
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
('4560', '', 'Miscellaneous Income', '9', 0);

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

--
-- Dumping data for table `0_comments`
--

INSERT INTO `0_comments` (`type`, `id`, `date_`, `memo_`, `misc_`) VALUES
(40, 1, '2017-02-17', 'Test Project', ''),
(40, 2, '2017-02-17', 'Test Project 2', ''),
(40, 3, '2017-02-18', 'Test Project 18022017-1', ''),
(30, 1, '2017-02-18', 'sdf', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(17, 1, '2017-02-18', 'test', 'Adjustment'),
(13, 1, '2017-02-18', 'sdf', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(10, 1, '2017-02-18', 'sdf', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(26, 1, '2017-03-13', 'test', ''),
(26, 1, '2017-02-21', '', ''),
(25, 1, '2017-02-21', 'test', 'Add-Tax : \nAdd-Excise Duty : \nAdd-Cess : \nLess-Landing : \nLess-Other Expenses : \nLess-Discounts : '),
(17, 2, '2017-02-22', 'd', 'Adjustment'),
(28, 1, '2017-02-22', 'test', ''),
(29, 1, '2017-02-22', 'test', ''),
(47, 5, '2017-02-25', 'test\nModified', ''),
(47, 5, '2017-02-25', 'test\nModified', ''),
(47, 6, '2017-02-25', 'test\nModified order', ''),
(48, 433, '2017-02-26', 'test', ''),
(48, 1, '2017-02-26', 'test', ''),
(48, 2, '2017-02-26', 'test', ''),
(25, 2, '2017-02-26', 'test', 'Add-Tax : \nAdd-Excise Duty : \nAdd-Cess : \nLess-Landing : \nLess-Other Expenses : \nLess-Discounts : '),
(48, 3, '2017-02-26', 'test', ''),
(48, 4, '2017-02-26', 'test', ''),
(48, 5, '2017-02-27', 'test', ''),
(48, 6, '2017-02-27', 'test', ''),
(0, 1, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 619, '2017-02-28', 'test', ''),
(0, 2, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 642, '2017-02-28', 'test', ''),
(0, 3, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 662, '2017-02-28', 'test', ''),
(0, 4, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 1, '2017-02-28', 'test', ''),
(0, 5, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 2, '2017-02-28', '2nd issue', ''),
(49, 3, '2017-02-28', '3rd issue', ''),
(0, 6, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 4, '2017-02-28', 'test', ''),
(0, 7, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 5, '2017-02-28', 'test', ''),
(28, 2, '2017-02-28', 'test', ''),
(0, 8, '2017-02-28', 'WO Issue settlement JV for zero/negative respository of ', ''),
(49, 6, '2017-02-28', 'test', ''),
(48, 7, '2017-02-28', 'test', ''),
(48, 863, '2017-02-28', 'test', ''),
(48, 874, '2017-02-28', 'test', ''),
(48, 10, '2017-02-28', 'test', ''),
(49, 7, '2017-02-28', 'test', ''),
(49, 8, '2017-02-28', 'test', ''),
(26, 2, '2017-03-21', 'test', ''),
(26, 2, '2017-03-01', '', ''),
(28, 3, '2017-03-01', 'test', ''),
(29, 2, '2017-03-01', 'test', ''),
(29, 3, '2017-03-01', 'produce', ''),
(25, 3, '2017-03-01', 'Service Order', 'Add-Tax : \nAdd-Excise Duty : \nAdd-Cess : \nLess-Landing : \nLess-Other Expenses : \nLess-Discounts : '),
(20, 1, '2017-03-01', 'Service Order', 'Add-Tax : \nAdd-Excise Duty : \nAdd-Cess : \nLess-Landing : \nLess-Other Expenses : \nLess-Discounts : '),
(17, 3, '2017-03-01', 'test', 'Adjustment'),
(49, 9, '2017-03-01', 'Issued', ''),
(49, 10, '2017-03-01', 'issued', ''),
(49, 11, '2017-03-01', 'issued', ''),
(49, 12, '2017-03-01', 'issued', ''),
(49, 13, '2017-03-01', 'issued', ''),
(49, 14, '2017-03-01', 'test', ''),
(49, 15, '2017-03-01', 'issued', ''),
(49, 16, '2017-03-01', 'issued', ''),
(49, 17, '2017-03-01', 'Returned item', ''),
(49, 18, '2017-03-01', 'Issued correct raw material.', ''),
(25, 1299, '2017-03-01', 'test memo modififed\ntest liine modified again.', ''),
(25, 1315, '2017-03-01', 'test memo modififed\ntest liine modified again.', ''),
(25, 5, '2017-03-01', 'test memo modififed\ntest liine modified again.', ''),
(25, 6, '2017-03-01', 'test memo modififed\ntest liine modified again.', ''),
(25, 7, '2017-03-01', 'Tes direct poi.', ''),
(20, 2, '2017-03-01', 'Tes direct poi.', ''),
(25, 8, '2017-03-01', 'Test memo', ''),
(20, 3, '2017-03-01', 'Test memo', ''),
(25, 9, '2017-03-01', 'test', ''),
(20, 4, '2017-03-01', 'test', ''),
(25, 10, '2017-03-01', 'Test memo', ''),
(20, 5, '2017-03-01', 'Test memo', ''),
(25, 11, '2017-03-01', '7', ''),
(25, 12, '2017-03-01', '8', ''),
(25, 13, '2017-03-01', '9', ''),
(25, 14, '2017-03-01', '', ''),
(32, 1, '2017-03-02', 'test', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(49, 19, '2017-03-03', 'test', ''),
(48, 11, '2017-03-03', 'test', ''),
(30, 3, '2017-03-03', '', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(13, 2, '2017-03-03', 'Partial Delivery', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(32, 2, '2017-03-03', 'sdfsdf', 'LR No        : \nVehicle No   : \nDated        : \nWeight(Kgs)  : \nFreight : \nMarks        : \nIncoterms    : \nLanding Charge    :'),
(30, 4, '2017-03-04', 'Sales Quotation # 2', 'LR No        : \nVehicle No   : \nDated        : \nWeight(Kgs)  : \nFreight : \nMarks        : \nIncoterms    : \nLanding Charge    :'),
(30, 5, '2017-03-04', 'sdfsdf', 'LR No        : \nVehicle No   : \nDated        : \nWeight(Kgs)  : \nFreight : \nMarks        : \nIncoterms    : \nLanding Charge    :'),
(30, 6, '2017-03-06', 'test', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(30, 6, '2017-03-06', 'test', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(30, 6, '2017-03-06', 'sdfsdf', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(30, 6, '2017-03-06', 'ftes', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(30, 6, '2017-03-06', 'sdfsf', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(30, 7, '2017-03-06', 'test', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:'),
(26, 2294, '0020-00-00', '0', ''),
(26, 2302, '2017-03-26', 'test', ''),
(26, 3, '2017-03-06', 'test', ''),
(26, 3, '2017-03-06', 'test', ''),
(47, 16, '2017-03-06', 'test\nModified project.', ''),
(47, 16, '2017-03-06', 'test\nupdated project.', ''),
(47, 14, '2017-03-02', 'Test Memo\nadded project', ''),
(47, 16, '2017-03-06', 'test\nmodified', ''),
(47, 11, '2017-02-28', 'test', ''),
(47, 14, '2017-03-02', 'Test Memo', ''),
(30, 2, '2017-03-06', 'Test comments added', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: KOCHI\nVessel/Flight No.: OEL COLOMBO V384\nPort of Loading: COCHIN\nPort of Discharge: SAVANNAH\nFinal Destination: MIAMI, HIALEAHAH, FL, USA\nOther References: \nExporter Reference: PO#30157 LH\nIncoterms: TESTINCO\nAdditional Terms: Additional terms\nAdditional Claim Info: Additional claim info\nOrder Description: Order description\nShipping Route: Shipping route\nInvoice Date: 10/03/2017'),
(25, 15, '2017-03-06', 'test', ''),
(26, 4, '2017-03-06', 'Test', ''),
(47, 9, '2017-02-27', 'test', ''),
(12, 1, '2017-03-06', 'test', ''),
(12, 2, '2017-03-06', '', ''),
(22, 1, '2017-03-06', 'Test payment for project', ''),
(22, 1, '2017-03-06', 'test', ''),
(22, 2, '2017-03-06', 'test', ''),
(22, 3, '2017-03-06', '2', ''),
(30, 8, '2017-03-07', 'test', 'Pre-Carriage by: \nPlace of Receipt by Pre-carrier: \nVessel/Flight No.: \nPort of Loading: \nPort of Discharge: \nFinal Destination: \nOther References: \nExporter Reference: \nIncoterms: \nAdditional Terms: \nAdditional Claim Info: \nOrder Description: \nShipping Route: \nInvoice Date:');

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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1;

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
(12, 12, 'cust_branch', 'general', '9');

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
) ENGINE=InnoDB AUTO_INCREMENT=13 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_crm_persons`
--

INSERT INTO `0_crm_persons` (`id`, `ref`, `name`, `name2`, `address`, `phone`, `phone2`, `fax`, `email`, `lang`, `notes`, `inactive`) VALUES
(1, 'Viraj &amp; Co.', 'Viraj', '', 'Viraj &amp; Co,\nVazhicherry,\nAlappuzha', '9876784758', '', '', 'virajandco@mail.com', '', '', 0),
(2, 'Top Secret Inc', 'Top Secret Inc', '', '1E, Telecom Parkway,\nNew Jersey', '987-678-8877', '987-678-9987', '', 'topsecinc@mail.com', '', '', 0),
(3, 'Main Branch', 'Main Branch', '', '1E, Telecom Parkway,\nNew Jersey', '987-678-8877', '987-678-9987', '', 'topsecinc@mail.com', '', '', 0),
(4, 'Sibi Handspun', 'Sibi', '', 'Sibi Handspun,\nAlappuzha', '', '', '', 'sibi@gmail.com', '', '', 0),
(5, 'Sipco', 'Sipco', '', 'Sibco address', '54545', '454545', '', '', '', '', 0),
(6, 'Flatworld', 'Flatworld', '', 'Flatworld address', '324234', '4343', '', '', '', '', 0),
(7, 'Vijay &amp; Co.', 'Vijay &amp; Co.', '', 'Vijay chouk,\nNew Delhi', '3453454345', '', '', '', '', '', 0),
(8, 'Vijay &amp; Co.', 'Vijay &amp; Co.', '', 'Vijay Chouk,\nNew Delhi', '5345345345', '345345', '', '', '', '', 0),
(9, 'Vijay &amp; Co.', 'Vijay &amp; Co.', '', 'Vijay Chouk', '35234234', '234234234', '', '', '', '', 0),
(10, 'Vijay &amp; Co.', 'Vijay &amp; Co.', '', 'Vijay Chouk,\nNew Delhi', '335345', '', '', '', '', '', 0),
(11, 'Vijay &amp; Co.', 'Vijay &amp; Co.', '', 'Vijay Chouk,\nNew Delhi', '345345345', '', '', '', '', '', 0),
(12, 'Vijay &amp; Co.', 'Vijay &amp; Co.', '', 'Vijay Chouk,\nNew Delhi', '3532423423', '', '', '', '', '', 0);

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
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_cust_branch`
--

INSERT INTO `0_cust_branch` (`branch_code`, `debtor_no`, `br_name`, `branch_ref`, `br_address`, `area`, `salesman`, `contact_name`, `default_location`, `tax_group_id`, `sales_account`, `sales_discount_account`, `receivables_account`, `payment_discount_account`, `default_ship_via`, `disable_trans`, `br_post_address`, `group_no`, `notes`, `inactive`, `next_ref`, `delivery_next_ref`) VALUES
(1, 1, 'Top Secret Inc', 'Top Secret Inc', '1E, Telecom Parkway,\nNew Jersey', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, '1E, Telecom Parkway,\nNew Jersey', 2, '', 0, 1, 1),
(2, 2043, 'Sipco', 'Sipco', 'Sibco address', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Sibco address', 0, 'Test notes', 0, 1, 1),
(3, 2049, 'Flatworld', 'Flatworld', 'Flatworld address', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Flatworld address', 0, 'test', 0, 1, 1),
(4, 2104, 'Vijay &amp; Co.', 'Vijay &amp; Co.', 'Vijay chouk,\nNew Delhi', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Vijay chouk,\nNew Delhi', 0, 'test Notes', 0, 1, 1),
(5, 2110, 'Vijay &amp; Co.', 'Vijay &amp; Co.', 'Vijay Chouk,\nNew Delhi', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Vijay Chouk,\nNew Delhi', 0, 'test', 0, 1, 1),
(6, 2116, 'Vijay &amp; Co.', 'Vijay &amp; Co.', 'Vijay Chouk', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Vijay Chouk', 0, 'test', 0, 1, 1),
(7, 2122, 'Vijay &amp; Co.', 'Vijay &amp; Co.', 'Vijay Chouk,\nNew Delhi', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Vijay Chouk,\nNew Delhi', 0, 'test', 0, 1, 1),
(8, 2128, 'Vijay &amp; Co.', 'Vijay &amp; Co.', 'Vijay Chouk,\nNew Delhi', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Vijay Chouk,\nNew Delhi', 0, 'test', 0, 1, 1),
(9, 2, 'Vijay &amp; Co.', 'Vijay &amp; Co.', 'Vijay Chouk,\nNew Delhi', 7, 1, '', 'KOM', 1, '', '4510', '1200', '4500', 1, 0, 'Vijay Chouk,\nNew Delhi', 0, 'test', 0, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `0_cust_transaction_notes`
--

DROP TABLE IF EXISTS `0_cust_transaction_notes`;
CREATE TABLE IF NOT EXISTS `0_cust_transaction_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_type` int(11) NOT NULL,
  `trans_no` int(11) NOT NULL,
  `notes_date` timestamp NOT NULL,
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
) ENGINE=InnoDB AUTO_INCREMENT=16 DEFAULT CHARSET=utf8;

--
-- Dumping data for table `0_dashboard_widgets`
--

INSERT INTO `0_dashboard_widgets` (`id`, `user_id`, `app`, `column_id`, `sort_no`, `collapsed`, `widget`, `description`, `param`) VALUES
(1, 1, 'AP', 2, 1, 0, 'weeklysales', 'Lowest weeks sales', '{&quot;top&quot;:&quot;10&quot;,&quot;orderby&quot;:&quot;Gross Sales&quot;,&quot;orderby_seq&quot;:&quot;asc&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(2, 1, 'orders', 1, 0, 0, 'customers', 'Top 10 Customers', '{&quot;top&quot;:&quot;10&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;Table&quot;}'),
(3, 1, 'orders', 1, 1, 0, 'salesinvoices', 'Overdue invoices', '{&quot;data_filter&quot;:&quot;&quot;}'),
(4, 1, 'GL', 2, 1, 0, 'glreturn', 'Return', '{&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(5, 1, 'GL', 2, 0, 0, 'glreturn', 'Return', '{&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(6, 1, 'stock', 1, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;stock&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(7, 1, 'stock', 2, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;stock&quot;,&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(8, 1, 'manuf', 1, 0, 0, 'items', 'Top 10 items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;manuf&quot;,&quot;graph_type&quot;:&quot;Table&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(9, 1, 'manuf', 2, 0, 0, 'items', 'Top 10 Items', '{&quot;top&quot;:&quot;&quot;,&quot;item_type&quot;:&quot;manuf&quot;,&quot;graph_type&quot;:&quot;PieChart&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(10, 1, 'orders', 2, 0, 0, 'customers', 'Top 10 Customers', '{&quot;top&quot;:&quot;&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(11, 1, 'GL', 2, 2, 0, 'bankbalances', 'Bank Balances', '{&quot;data_filter&quot;:&quot;&quot;}'),
(12, 1, 'GL', 1, 1, 0, 'dailybankbalances', 'Daily Current Account Balance', '{&quot;days_past&quot;:&quot;&quot;,&quot;days_future&quot;:&quot;&quot;,&quot;bank_act&quot;:&quot;0&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(13, 1, 'GL', 1, 0, 0, 'banktransactions', 'Current Account Transactions', '{&quot;days_past&quot;:&quot;15&quot;,&quot;days_future&quot;:&quot;15&quot;,&quot;bank_act&quot;:&quot;0&quot;,&quot;data_filter&quot;:&quot;&quot;}'),
(14, 1, 'Dashboard', 1, 0, 0, 'customers', 'Top Customers', '{&quot;top&quot;:&quot;5&quot;,&quot;data_filter&quot;:&quot;&quot;,&quot;graph_type&quot;:&quot;ColumnChart&quot;}'),
(15, 1, 'Dashboard', 2, 1, 0, 'salesinvoices', 'Overdue Invoices', '{&quot;data_filter&quot;:&quot;&quot;}');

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
  PRIMARY KEY (`debtor_no`),
  UNIQUE KEY `debtor_ref` (`debtor_ref`),
  KEY `name` (`name`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_debtors_master`
--

INSERT INTO `0_debtors_master` (`debtor_no`, `name`, `debtor_ref`, `address`, `tax_id`, `curr_code`, `sales_type`, `dimension_id`, `dimension2_id`, `credit_status`, `payment_terms`, `discount`, `pymt_discount`, `credit_limit`, `notes`, `inactive`, `cust_member_number`) VALUES
(1, 'Top Secret Inc', 'Top Secret Inc', '1E, Telecom Parkway,\nNew Jersey', '324234243', 'USD', 1, 0, 0, 1, 7, 0, 0, 10000, '', 0, ''),
(2, 'Vijay &amp; Co.', 'Vijay &amp; Co.', 'Vijay Chouk,\nNew Delhi', '9898989', 'Rs', 4, 0, 0, 1, 7, 0, 0, 1000, 'test', 0, NULL);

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
  `marks` varchar(255) NOT NULL DEFAULT 'NA',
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

--
-- Dumping data for table `0_dimensions`
--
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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_employee`
--

INSERT INTO `0_employee` (`empl_id`, `empl_name`, `pre_address`, `per_address`, `date_of_birth`, `mobile_phone`, `email`, `grade`, `department`, `designation`, `gross_salary`, `basic`, `date_of_join`, `supervisor`, `empl_code`, `inactive`) VALUES
(1, 'Rosh', 'Kovilakathu', 'Kovil', '1975-03-02', '79788979', 'roshrnair@gmail.com', NULL, '1', '4', 10000, 4000, '2010-02-21', 0, 'v600253', 0);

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
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_exchange_rates`
--

INSERT INTO `0_exchange_rates` (`id`, `curr_code`, `rate_buy`, `rate_sell`, `date_`) VALUES
(1, 'USD', 68, 68, '2017-02-01');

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_fiscal_year`
--

INSERT INTO `0_fiscal_year` (`id`, `begin`, `end`, `closed`) VALUES
(1, '2016-04-01', '2017-03-31', 0);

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
  PRIMARY KEY (`id`),
  KEY `grn_batch_id` (`grn_batch_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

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
) ENGINE=MyISAM AUTO_INCREMENT=27 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_item_codes`
--

INSERT INTO `0_item_codes` (`id`, `item_code`, `stock_id`, `description`, `category_id`, `quantity`, `is_foreign`, `inactive`) VALUES
(1, '1000001', '1000001', 'Red', 1, 1, 0, 0),
(2, 'PVCBCM10001', 'PVCBCM10001', '900MM X 15M Red', 1, 1, 0, 0),
(3, '1', '1', '1200mm X 15M Green', 2, 1, 0, 0),
(4, '100', '100', '100% Jute Handspun Boucle with Fringes', 3, 1, 0, 0),
(5, '1200', '1200', 'Blue', 4, 1, 0, 0),
(6, '1300', '1300', 'X Dye', 5, 1, 0, 0),
(7, '101', '101', '100% Jute Handspun Boucle with Fringes-1', 3, 1, 0, 0),
(8, '500', '500', '60 Cm X 90 Cm - Natural', 6, 1, 0, 0),
(9, '501', '501', '60 Cm X 90 Cm - Bleach', 6, 1, 0, 0),
(10, '502', '502', '180 Cm X 270 Cm - Natural', 6, 1, 0, 0),
(11, '503', '503', '120 Cm X 180 Cm - Natural', 6, 1, 0, 0),
(12, '504', '504', '250 Cm X 350 Cm - Natural', 6, 1, 0, 0),
(13, '505', '505', '80 Cm X 180 Cm - Natural', 6, 1, 0, 0),
(14, '506', '506', '80 Cm X 300 Cm - Bleach', 6, 1, 0, 0),
(15, '507', '507', '80 Cm X 300 Cm - Natural', 6, 1, 0, 0),
(16, '1000', '1000', 'Weaving Charge (per Sq. Mtr.)', 7, 1, 0, 0),
(17, '1001', '1001', 'Fringing Charge (Per Feet)', 7, 1, 0, 0),
(18, '1500', '1500', 'Handspun Natural Yarn', 8, 1, 0, 0),
(19, '1501', '1501', 'Handspun Bleach Yarn', 8, 1, 0, 0),
(20, '2000', '2000', 'UNICAD PMD2043 BLK-24X36', 9, 1, 0, 0),
(21, '2001', '2001', 'UNICAD PMD2048 GLD-21X34', 9, 1, 0, 0),
(22, '2002', '2002', 'UNICAD PMD2061 CPR-24X36', 9, 1, 0, 0),
(23, '2003', '2003', 'UNICAD PMD2068 GLD-24X36', 9, 1, 0, 0),
(24, '2004', '2004', 'UNICAD PMD2072 CPR-21X34', 9, 1, 0, 0),
(25, '2005', '2005', 'UNICAD PMD2081 CPR-21X34', 9, 1, 0, 0),
(26, '2006', '2006', 'UNICAD PMD2090 SLV-21X34', 9, 1, 0, 0);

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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_item_tax_types`
--

INSERT INTO `0_item_tax_types` (`id`, `name`, `exempt`, `inactive`) VALUES
(1, 'No Tax', 1, 0),
(2, 'Regular', 0, 0);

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
('KOM', 'Kommady Main', 'Kommady PO,\nAlappuzha', '9768737474', '8767463746', '', 'kom@gmail.com', 'Vishnu', 0);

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
('KOM', '1', 0),
('KOM', '100', 0),
('KOM', '1000', 0),
('KOM', '1001', 0),
('KOM', '101', 0),
('KOM', '1200', 0),
('KOM', '1300', 0),
('KOM', '1500', 0),
('KOM', '1501', 0),
('KOM', '2000', 0),
('KOM', '2001', 0),
('KOM', '2002', 0),
('KOM', '2003', 0),
('KOM', '2004', 0),
('KOM', '2005', 0),
('KOM', '2006', 0),
('KOM', '500', 0),
('KOM', '501', 0),
('KOM', '502', 0),
('KOM', '503', 0),
('KOM', '504', 0),
('KOM', '505', 0),
('KOM', '506', 0),
('KOM', '507', 0),
('KOM', 'PVCBCM10001', 0);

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
  `reference` tinytext NOT NULL,
  `requisition_no` tinytext,
  `into_stock_location` varchar(5) NOT NULL DEFAULT '',
  `delivery_address` tinytext NOT NULL,
  `total` double NOT NULL DEFAULT '0',
  `tax_included` tinyint(1) NOT NULL DEFAULT '0',
  `charges` tinytext,
  `service_charge` double NOT NULL DEFAULT '0',
  `passing_charge` double NOT NULL DEFAULT '0',
  `dimension_id` int(11) NOT NULL DEFAULT '0',
  `created_by` smallint(6) DEFAULT '0',
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_by` smallint(6) DEFAULT '0',
  `updated_at` timestamp NULL DEFAULT NULL,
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
(1, 'Vishnu', '9876786756', '', 'vishnu@mail.com', 0, 0, 0, 0);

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
  `marks` varchar(255) NOT NULL DEFAULT 'NA',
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
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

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
(1, 'Export', 0, 1, 0, 'EX', 2, 1),
(2, 'Retail', 0, 1, 0, 'RS', 1, 1),
(3, 'Wholesale', 0, 0.7, 0, 'WS', 1, 1),
(4, 'Inter State', 0, 1, 0, 'IS', 1, 1),
(5, 'Local Sales', 0, 0, 0, 'SP', 1, 1);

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
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_security_roles`
--

INSERT INTO `0_security_roles` (`id`, `role`, `description`, `sections`, `areas`, `inactive`) VALUES
(1, 'Inquiries', 'Inquiries', '768;2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15872;16128', '257;258;259;260;513;514;515;516;517;518;519;520;521;522;523;524;525;773;774;2822;3073;3075;3076;3077;3329;3330;3331;3332;3333;3334;3335;5377;5633;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8450;8451;10497;10753;11009;11010;11012;13313;13315;15617;15618;15619;15620;15621;15622;15623;15624;15625;15626;15873;15882;16129;16130;16131;16132', 0),
(2, 'System Administrator', 'System Administrator', '256;512;768;2816;3072;3328;5376;5632;5888;7936;8192;8448;10496;10752;11008;13056;13312;15616;15872;16128;20736;20992;21248;91136', '257;258;259;260;513;514;515;516;517;518;519;520;521;522;523;524;525;526;769;770;771;772;773;774;2817;2818;2819;2820;2821;2822;2823;3073;3074;3082;3075;3076;3077;3078;3079;3080;3081;3083;3329;3330;3331;3332;3333;3334;3335;5377;5633;5634;5635;5636;5637;5641;5638;5639;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8195;8196;8197;8449;8450;8451;10497;10753;10754;10755;10756;10757;11009;11010;11011;11012;13057;13313;13314;13315;15617;15618;15619;15620;15621;15622;15623;15624;15628;15625;15626;15627;15629;15873;15874;15875;15876;15877;15878;15879;15880;15883;15881;15882;15884;16129;16130;16131;16132;20737;20738;20993;21249;91236;91237', 0),
(3, 'Salesman', 'Salesman', '768;3072;5632;8192;15872', '773;774;3073;3075;3081;5633;8194;15873', 0),
(4, 'Stock Manager', 'Stock Manager', '2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15872;16128', '2818;2822;3073;3076;3077;3329;3330;3330;3330;3331;3331;3332;3333;3334;3335;5633;5640;5889;5890;5891;8193;8194;8450;8451;10753;11009;11010;11012;13313;13315;15882;16129;16130;16131;16132', 0),
(5, 'Production Manager', 'Production Manager', '512;2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '521;523;524;2818;2819;2820;2821;2822;2823;3073;3074;3076;3077;3078;3079;3080;3081;3329;3330;3330;3330;3331;3331;3332;3333;3334;3335;5633;5640;5640;5889;5890;5891;8193;8194;8196;8197;8450;8451;10753;10755;11009;11010;11012;13313;13315;15617;15619;15620;15621;15624;15624;15876;15877;15880;15882;16129;16130;16131;16132', 0),
(6, 'Purchase Officer', 'Purchase Officer', '512;2816;3072;3328;5376;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '521;523;524;2818;2819;2820;2821;2822;2823;3073;3074;3076;3077;3078;3079;3080;3081;3329;3330;3330;3330;3331;3331;3332;3333;3334;3335;5377;5633;5635;5640;5640;5889;5890;5891;8193;8194;8196;8197;8449;8450;8451;10753;10755;11009;11010;11012;13313;13315;15617;15619;15620;15621;15624;15624;15876;15877;15880;15882;16129;16130;16131;16132', 0),
(7, 'AR Officer', 'AR Officer', '512;768;2816;3072;3328;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '521;523;524;771;773;774;2818;2819;2820;2821;2822;2823;3073;3073;3074;3075;3076;3077;3078;3079;3080;3081;3081;3329;3330;3330;3330;3331;3331;3332;3333;3334;3335;5633;5633;5634;5637;5638;5639;5640;5640;5889;5890;5891;8193;8194;8194;8196;8197;8450;8451;10753;10755;11009;11010;11012;13313;13315;15617;15619;15620;15621;15624;15624;15873;15876;15877;15878;15880;15882;16129;16130;16131;16132', 0),
(8, 'AP Officer', 'AP Officer', '512;2816;3072;3328;5376;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '257;258;259;260;521;523;524;769;770;771;772;773;774;2818;2819;2820;2821;2822;2823;3073;3074;3082;3076;3077;3078;3079;3080;3081;3329;3330;3331;3332;3333;3334;3335;5377;5633;5635;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8196;8197;8449;8450;8451;10497;10753;10755;11009;11010;11012;13057;13313;13315;15617;15619;15620;15621;15624;15876;15877;15880;15882;16129;16130;16131;16132', 0),
(9, 'Accountant', 'New Accountant', '512;768;2816;3072;3328;5376;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '257;258;259;260;521;523;524;771;772;773;774;2818;2819;2820;2821;2822;2823;3073;3074;3075;3076;3077;3078;3079;3080;3081;3329;3330;3331;3332;3333;3334;3335;5377;5633;5634;5635;5637;5638;5639;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8196;8197;8449;8450;8451;10497;10753;10755;11009;11010;11012;13313;13315;15617;15618;15619;15620;15621;15624;15873;15876;15877;15878;15880;15882;16129;16130;16131;16132', 0),
(10, 'Sub Admin', 'Sub Admin', '512;768;2816;3072;3328;5376;5632;5888;8192;8448;10752;11008;13312;15616;15872;16128', '257;258;259;260;521;523;524;771;772;773;774;2818;2819;2820;2821;2822;2823;3073;3074;3082;3075;3076;3077;3078;3079;3080;3081;3329;3330;3331;3332;3333;3334;3335;5377;5633;5634;5635;5637;5638;5639;5640;5889;5890;5891;7937;7938;7939;7940;8193;8194;8196;8197;8449;8450;8451;10497;10753;10755;11009;11010;11012;13057;13313;13315;15617;15619;15620;15621;15624;15873;15874;15876;15877;15878;15879;15880;15882;16129;16130;16131;16132', 0);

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
  `item_code` varchar(20) NOT NULL,
  `description` tinytext,
  `comments` tinytext,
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
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_shippers`
--

INSERT INTO `0_shippers` (`shipper_id`, `shipper_name`, `phone`, `phone2`, `contact`, `address`, `inactive`) VALUES
(1, 'DHL', '9876987678', '', 'DHL Vinu', 'DHL, Kochi', 0);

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
  PRIMARY KEY (`issue_detail_no`)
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
) ENGINE=MyISAM AUTO_INCREMENT=10 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_stock_category`
--

INSERT INTO `0_stock_category` (`category_id`, `description`, `dflt_tax_type`, `dflt_units`, `dflt_mb_flag`, `dflt_sales_act`, `dflt_cogs_act`, `dflt_inventory_act`, `dflt_adjustment_act`, `dflt_assembly_act`, `dflt_dim1`, `dflt_dim2`, `inactive`, `dflt_no_sale`, `dflt_package`, `hscode`, `origin`) VALUES
(1, 'PVC BACKED COIR MATS 15MM IN 900 MM X 15 METERS - ROLL FORM', 1, 'PIECE', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'PIECE', '', ''),
(2, 'PVC BACKED COIR MATS 15MM THICK - 1200MM X 15 METERS - ROLL', 1, 'PIECE', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'PIECE', '', ''),
(3, 'Outsourced Service - Boucle with Fringes', 1, 'PIECE', 'D', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'PIECE', '', ''),
(4, 'Color', 1, 'Kg', 'B', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'Bags', '', ''),
(5, 'Dyes', 1, 'Kg', 'B', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'Bags', '', ''),
(6, '100% Jute Handspun Boucle with Fringes', 1, 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'PIECE', '', ''),
(7, 'Service Charges', 1, 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'PIECE', '', ''),
(8, 'Handspun Yarn', 1, 'Kg', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'BUNDLE', '', ''),
(9, 'Stud Door Mats', 1, 'Sq. Ft', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 'PIECE', '', '');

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
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  `no_sale` tinyint(1) NOT NULL DEFAULT '0',
  `editable` tinyint(1) NOT NULL DEFAULT '0',
  `packages` varchar(20) NOT NULL DEFAULT 'NIL',
  `pkg_height` double NOT NULL DEFAULT '0',
  `pkg_width` double NOT NULL DEFAULT '0',
  `pkg_breadth` double NOT NULL DEFAULT '0',
  `pkg_weight` double NOT NULL DEFAULT '0',
  `units_dimension` text,
  `package_weight` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`stock_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_stock_master`
--

INSERT INTO `0_stock_master` (`stock_id`, `category_id`, `tax_type_id`, `description`, `long_description`, `units`, `mb_flag`, `sales_account`, `cogs_account`, `inventory_account`, `adjustment_account`, `assembly_account`, `dimension_id`, `dimension2_id`, `actual_cost`, `last_cost`, `material_cost`, `labour_cost`, `overhead_cost`, `inactive`, `no_sale`, `editable`, `packages`, `pkg_height`, `pkg_width`, `pkg_breadth`, `pkg_weight`, `units_dimension`, `package_weight`) VALUES
('1', 2, 1, '1200mm X 15M Green', '1200mm X 15M Green', 'PIECE', 'B', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 233.33333333333, 0, 0, 0, 0, 1, 'PIECE', 0, 0, 0, 0, '1', 300),
('100', 3, 1, '100% Jute Handspun Boucle with Fringes', '100% Jute Handspun Boucle with Fringes', 'PIECE', 'D', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'PIECE', 0, 0, 0, 0, '1', 0),
('1000', 7, 1, 'Weaving Charge (per Sq. Mtr.)', 'Weaving Charge (per Sq. Mtr.)', 'Sq. Mtr', 'D', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'Sq. Mtr', 0, 0, 0, 0, '1', 0),
('1001', 7, 1, 'Fringing Charge (Per Feet)', 'Fringing Charge (Per Feet)', 'Ft', 'D', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'Ft', 0, 0, 0, 0, '1', 0),
('101', 3, 1, '100% Jute Handspun Boucle with Fringes-1', '100% Jute Handspun Boucle with Fringes-1', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0.38194444444444, 0.0069444444444444, 0.0069444444444444, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '4.5', 500),
('1200', 4, 1, 'Blue', 'Blue', 'Kg', 'B', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 25, 0, 0, 0, 0, 0, 'Bags', 0, 0, 0, 0, '20', 1000),
('1300', 5, 1, 'X Dye', 'X Dye', 'Kg', 'B', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 64.871794871795, 0, 0, 0, 0, 0, 'Bags', 0, 0, 0, 0, '20', 1000),
('1500', 8, 1, 'Handspun Natural Yarn', 'Handspun Natural Yarn', 'Kg', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 10, 0, 0, 0, 0, 0, 'BUNDLE', 0, 0, 0, 0, '25', 1000),
('1501', 8, 1, 'Handspun Bleach Yarn', 'Handspun Bleach Yarn', 'Kg', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 15, 0, 0, 0, 0, 0, 'BUNDLE', 0, 0, 0, 0, '25', 1000),
('2000', 9, 1, 'UNICAD PMD2043 BLK-24X36', 'ALLOVER DAMASK BLACK 24X36', 'Sq. Ft', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'PIECE', 0, 0, 0, 0, '24&quot; X 36&quot;', 3000),
('2001', 9, 1, 'UNICAD PMD2048 GLD-21X34', 'FLEUR DE LIS GOLD 21X34', 'Sq. Ft', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'PIECE', 0, 0, 0, 0, '6', 3000),
('2002', 9, 1, 'UNICAD PMD2061 CPR-24X36', 'MEDALLION FLEUR DE LIS COPPER 24X36', 'Sq. Ft', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'PIECE', 0, 0, 0, 0, '24&quot; X 36&quot;', 3000),
('2003', 9, 1, 'UNICAD PMD2068 GLD-24X36', 'WELCOME TREE GOLD 24X36', 'PIECE', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'BALE', 0, 0, 0, 0, '24&quot; X 36&quot;', 1000),
('2004', 9, 1, 'UNICAD PMD2072 CPR-21X34', 'LIVE LAUGH LOVE COPPER 21X34', 'Sq. Ft', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'PIECE', 0, 0, 0, 0, '21&quot; X 34&quot;', 3000),
('2005', 9, 1, 'UNICAD PMD2081 CPR-21X34', 'OWL KING COPPER 21X34', 'PIECE', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'BALE', 0, 0, 0, 0, '21&quot; X 34&quot;', 1000),
('2006', 9, 1, 'UNICAD PMD2090 SLV-21X34', 'WELCOME PEBBLE SLICES SILVER 21X34', 'PIECE', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 1, 'BALE', 0, 0, 0, 0, '21&quot; X 34&quot;', 1000),
('500', 6, 1, '60 Cm X 90 Cm - Natural', '60 Cm X 90 Cm - Natural', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 100, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '0.54', 2000),
('501', 6, 1, '60 Cm X 90 Cm - Bleach', '60 Cm X 90 Cm - Bleach', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 127.27272727273, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '0.54', 2000),
('502', 6, 1, '180 Cm X 270 Cm - Natural', '180 Cm X 270 Cm - Natural', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 100, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '180 Cm X 270 Cm', 1800),
('503', 6, 1, '120 Cm X 180 Cm - Natural', '120 Cm X 180 Cm - Natural', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '2.16', 8000),
('504', 6, 1, '250 Cm X 350 Cm - Natural', '250 Cm X 350 Cm - Natural', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 100, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '8.75', 31600),
('505', 6, 1, '80 Cm X 180 Cm - Natural', '80 Cm X 180 Cm - Natural', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '1.44', 5400),
('506', 6, 1, '80 Cm X 300 Cm - Bleach', '80 Cm X 300 Cm - Bleach', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '2.4', 8480),
('507', 6, 1, '80 Cm X 300 Cm - Natural', '80 Cm X 300 Cm - Natural', 'Sq. Mtr', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 'PIECE', 0, 0, 0, 0, '2.4', 8480),
('PVCBCM10001', 1, 1, '900MM X 15M Red', '900MM X 15M Red', 'PIECE', 'M', '4010', '5010', '1510', '5040', '1530', 0, 0, 0, 0, 80.0779220779217, 0, 0, 0, 0, 1, 'PIECE', 0, 0, 0, 0, '1', 300);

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
-- Table structure for table `0_stuffing_details`
--

DROP TABLE IF EXISTS `0_stuffing_details`;
CREATE TABLE IF NOT EXISTS `0_stuffing_details` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `plan_no` int(11) NOT NULL DEFAULT '0',
  `order_line_id` int(11) NOT NULL,
  `stk_code` varchar(20) NOT NULL DEFAULT '',
  `package_unit` varchar(20) NOT NULL,
  `package_qty` double NOT NULL DEFAULT '0',
  `package_sent` double NOT NULL DEFAULT '0',
  `updated` date DEFAULT NULL,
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

--
-- Triggers `0_stuffing_plan_details`
--
DROP TRIGGER IF EXISTS `yis_before_stuffing_plan_details_insert`;
DELIMITER $$
CREATE TRIGGER `yis_before_stuffing_plan_details_insert` AFTER INSERT ON `0_stuffing_plan_details` FOR EACH ROW INSERT INTO 0_stuffing_details (plan_no, order_line_id, stk_code, package_unit, package_qty, package_sent, updated) 
VALUES (NEW.plan_no, NEW.order_line_id, NEW.stk_code, NEW.package_unit, NEW.package_qty, NEW.package_sent, CURRENT_DATE)
$$
DELIMITER ;
DROP TRIGGER IF EXISTS `yis_before_stuffing_plan_details_update`;
DELIMITER $$
CREATE TRIGGER `yis_before_stuffing_plan_details_update` BEFORE UPDATE ON `0_stuffing_plan_details` FOR EACH ROW IF NEW.package_sent <> OLD.package_sent THEN
BEGIN
INSERT INTO 0_stuffing_details (plan_no, order_line_id, stk_code, package_unit, package_qty, package_sent, updated) VALUES (OLD.plan_no, OLD.order_line_id, OLD.stk_code, OLD.package_unit, OLD.package_qty, ABS(NEW.package_sent - OLD.package_sent), CURRENT_DATE);
END;
END IF
$$
DELIMITER ;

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
  PRIMARY KEY (`supplier_id`),
  KEY `supp_ref` (`supp_ref`)
) ENGINE=MyISAM AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_suppliers`
--

INSERT INTO `0_suppliers` (`supplier_id`, `supp_name`, `supp_ref`, `address`, `supp_address`, `gst_no`, `contact`, `supp_account_no`, `website`, `bank_account`, `curr_code`, `payment_terms`, `tax_included`, `dimension_id`, `dimension2_id`, `tax_group_id`, `credit_limit`, `purchase_account`, `payable_account`, `payment_discount_account`, `member_adjustment_account`, `notes`, `inactive`, `less_charges`, `supp_member_number`) VALUES
(1, 'Viraj &amp; Co.', 'Viraj &amp; Co.', 'Viraj &amp; Co,\nVazhicherry,\nAlappuzha', 'Viraj &amp; Co,\nVazhicherry,\nAlappuzha', '8787878787', '', '345', 'www.virajandco.com', '34234234234', 'Rs', 7, 0, 0, 0, 1, 100000, '', '2100', '5060', '1065', '', 0, 0, ''),
(2, 'Sibi Handspun', 'Sibi Handspun', 'Vazicheri,\nAlappuzha', 'Vazicheri,\nAlappuzha', '', '', '', '', '3434343434', 'Rs', 7, 0, 0, 0, 1, 100000, '', '2100', '5060', '1065', '', 0, 0, '');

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
  `notes_date` timestamp NOT NULL,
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
('coy_name', 'setup.company', 'varchar', 60, 'THE UNITED COIR FACTORIES'),
('gst_no', 'setup.company', 'varchar', 25, '32041310444'),
('coy_no', 'setup.company', 'varchar', 25, ''),
('tax_prd', 'setup.company', 'int', 11, '1'),
('tax_last', 'setup.company', 'int', 11, '1'),
('postal_address', 'setup.company', 'tinytext', 0, 'Post Box No.2611,\r\nA.S Road, Kommady,\r\nAlappuzha - 688007'),
('phone', 'setup.company', 'varchar', 30, '+91-477-2243832'),
('fax', 'setup.company', 'varchar', 30, '+91-477-2243119'),
('email', 'setup.company', 'varchar', 100, 'unicoir@gmail.com'),
('coy_logo', 'setup.company', 'varchar', 100, 'uc_logo_3.png'),
('domicile', 'setup.company', 'varchar', 55, 'INDIA'),
('curr_default', 'setup.company', 'char', 3, 'Rs'),
('use_dimension', 'setup.company', 'tinyint', 1, '1'),
('f_year', 'setup.company', 'int', 11, '1'),
('no_item_list', 'setup.company', 'tinyint', 1, '0'),
('no_customer_list', 'setup.company', 'tinyint', 1, '0'),
('no_supplier_list', 'setup.company', 'tinyint', 1, '0'),
('base_sales', 'setup.company', 'int', 11, '3'),
('time_zone', 'setup.company', 'tinyint', 1, '0'),
('add_pct', 'setup.company', 'int', 5, '-1'),
('round_to', 'setup.company', 'int', 5, '50'),
('login_tout', 'setup.company', 'smallint', 6, '600'),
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
('allow_negative_stock', 'glsetup.inventory', 'tinyint', 1, '0'),
('default_inventory_act', 'glsetup.items', 'varchar', 15, '1510'),
('default_cogs_act', 'glsetup.items', 'varchar', 15, '5010'),
('default_adj_act', 'glsetup.items', 'varchar', 15, '5040'),
('default_inv_sales_act', 'glsetup.items', 'varchar', 15, '4010'),
('default_assembly_act', 'glsetup.items', 'varchar', 15, '1530'),
('default_workorder_required', 'glsetup.manuf', 'int', 11, '20'),
('version_id', 'system', 'varchar', 11, '2.3rc'),
('auto_curr_reval', 'setup.company', 'smallint', 6, ''),
('grn_clearing_act', 'glsetup.purchase', 'varchar', 15, '1550'),
('bcc_email', 'setup.company', 'varchar', 100, ''),
('city', 'setup.company', 'varchar', 100, 'Alappuzha'),
('service_charge_act', 'glsetup.customer', 'varchar', 15, '4550'),
('drawback_act', 'glsetup.sales', 'varchar', 15, '4510'),
('pyt_tds_act', 'glsetup.purchase', 'varchar', 15, '2170');

-- --------------------------------------------------------

--
-- Table structure for table `0_sys_types`
--

DROP TABLE IF EXISTS `0_sys_types`;
CREATE TABLE IF NOT EXISTS `0_sys_types` (
  `type_id` smallint(6) NOT NULL DEFAULT '0',
  `type_no` int(11) NOT NULL DEFAULT '1',
  `next_reference` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_sys_types`
--

INSERT INTO `0_sys_types` (`type_id`, `type_no`, `next_reference`) VALUES
(0, 17, '1'),
(1, 7, '1'),
(2, 4, '1'),
(4, 3, '1'),
(10, 16, '1'),
(11, 2, '1'),
(12, 6, '1'),
(13, 1, '1'),
(16, 2, '1'),
(17, 2, '1'),
(18, 1, '1'),
(20, 6, '1'),
(21, 1, '1'),
(22, 3, '1'),
(25, 1, '1'),
(26, 1, '1'),
(28, 1, '1'),
(29, 1, '1'),
(30, 0, '1'),
(32, 0, '1'),
(35, 1, '1'),
(40, 1, '1'),
(46, 1, '1'),
(47, 1, '1'),
(48, 1, '1'),
(49, 1, '1'),
(50, 1, '5000');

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
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_tax_groups`
--

INSERT INTO `0_tax_groups` (`id`, `name`, `tax_shipping`, `inactive`) VALUES
(1, 'Tax Exempt', 0, 0),
(2, 'Tax', 0, 0);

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
) ENGINE=InnoDB AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_tax_types`
--

INSERT INTO `0_tax_types` (`id`, `rate`, `sales_gl_code`, `purchasing_gl_code`, `name`, `inactive`) VALUES
(1, 5, '2150', '2150', 'Tax', 0);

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
) ENGINE=InnoDB AUTO_INCREMENT=14 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_uomconverter`
--

INSERT INTO `0_uomconverter` (`uom_id`, `from_uom`, `to_uom`, `multiplier`) VALUES
(1, 'sq. ft.', 'Sq. Mtr', 0.0929),
(2, 'sq. cm.', 'sq. in.', 0.155),
(3, 'sq. ft.', 'sq. in.', 144),
(4, 'ea.', 'ea.', 1),
(5, 'RM', 'RM', 1),
(6, 'ROLL', 'ROLL', 1),
(7, 'PIECE', 'PIECE', 1),
(8, 'BUNDLE', 'BUNDLE', 1),
(9, 'NIL', 'NIL', 1),
(10, 'Kg', 'Kg', 1),
(11, 'Ltr', 'Ltr', 1),
(12, 'CM', 'CM', 1),
(13, 'Sq. Mtr', 'Sq. Mtr', 1);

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
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_users`
--

INSERT INTO `0_users` (`id`, `user_id`, `password`, `real_name`, `role_id`, `phone`, `email`, `language`, `date_format`, `date_sep`, `tho_sep`, `dec_sep`, `theme`, `page_size`, `prices_dec`, `qty_dec`, `rates_dec`, `percent_dec`, `show_gl`, `show_codes`, `show_hints`, `last_visit_date`, `query_size`, `graphic_links`, `pos`, `print_profile`, `rep_popup`, `sticky_doc_date`, `startup_tab`, `inactive`) VALUES
(1, 'admin', 'fe01ce2a7fbac8fafaed7c982a04e229', 'Administrator', 2, '', NULL, 'C', 1, 0, 0, 0, 'aqua', 'A4', 2, 2, 4, 1, 1, 0, 0, '2017-03-07 11:37:47', 15, 1, 2, '', 1, 0, 'orders', 0);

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
) ENGINE=MyISAM AUTO_INCREMENT=2 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_workcentres`
--

INSERT INTO `0_workcentres` (`id`, `name`, `description`, `inactive`) VALUES
(1, 'Kommady', 'Kommady Manufacturing Unit', 0);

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

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
