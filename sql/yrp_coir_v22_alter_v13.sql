-- --------------------------------------------------------

--
-- Table structure for table `0_advance_payments`
--

DROP TABLE IF EXISTS `0_advance_payments`;
CREATE TABLE IF NOT EXISTS `0_advance_payments` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `advance_payment_type_id` int(10) NOT NULL,
  `empl_id` int(10) NOT NULL,
  `date_request` date NOT NULL,
  `paid` tinyint(4) NOT NULL DEFAULT '0',
  `date_paid` date DEFAULT NULL,
  `amount` double NOT NULL DEFAULT '0',
  `amount_repaid` double NOT NULL DEFAULT '0',
  `issued_by` int(10) NOT NULL DEFAULT '0',
  `approved` tinyint(1) NOT NULL DEFAULT '0',
  `date_approved` date DEFAULT NULL,
  `approved_by` int(10) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_advance_payment_types`
--

DROP TABLE IF EXISTS `0_advance_payment_types`;
CREATE TABLE IF NOT EXISTS `0_advance_payment_types` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `description` varchar(60) NOT NULL DEFAULT '',
  `wage_type_id` int(10) NOT NULL,
  `dflt_rate` double NOT NULL DEFAULT '0',
  `dflt_rate_of_wage_type_id` int(11) UNSIGNED DEFAULT NULL,
  `is_deductable` tinyint(1) NOT NULL DEFAULT '0',
  `deductable_rate` double NOT NULL DEFAULT '0',
  `upper_limit` double NOT NULL DEFAULT '0',
  `lower_limit` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB AUTO_INCREMENT=3 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_advance_payment_types`
--

INSERT INTO `0_advance_payment_types` (`id`, `description`, `wage_type_id`, `dflt_rate`, `dflt_rate_of_wage_type_id`, `is_deductable`, `deductable_rate`, `upper_limit`, `lower_limit`, `inactive`) VALUES
(1, 'Wages advance', 13, 10, 0, 1, 10, 0, 0, 0),
(2, 'Education Advance', 14, 10, 0, 1, 10, 0, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_advance_repayments`
--

DROP TABLE IF EXISTS `0_advance_repayments`;
CREATE TABLE IF NOT EXISTS `0_advance_repayments` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `advance_payment_id` int(10) NOT NULL,
  `empl_id` int(10) NOT NULL,
  `date_repaid` date DEFAULT NULL,
  `amount` double NOT NULL DEFAULT '0',
  `amount_charges` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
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
  `week` int(2) NOT NULL,
  `empl_id` int(10) NOT NULL,
  `date_paid` date DEFAULT NULL,
  `total_deduction` double NOT NULL DEFAULT '0',
  `total_net` double NOT NULL DEFAULT '0',
  `date_generated` date NOT NULL,
  `generated_by` int(10) NOT NULL DEFAULT '0',
  `approved` tinyint(1) NOT NULL DEFAULT '0',
  `date_approved` date DEFAULT NULL,
  `approved_by` int(10) NOT NULL DEFAULT '0',
  `date_modified` date DEFAULT NULL,
  `modified_by` int(10) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slip` (`year`,`month`,`week`,`empl_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_empl_payslip_items`
--

DROP TABLE IF EXISTS `0_empl_payslip_items`;
CREATE TABLE IF NOT EXISTS `0_empl_payslip_items` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `payslip_id` int(10) NOT NULL,
  `resp_wagetype_id` int(10) NOT NULL,
  `wage_type_id` int(10) NOT NULL,
  `ref_id` int(10) NOT NULL DEFAULT '0',
  `amount` double NOT NULL DEFAULT '0',
  `date_generated` date NOT NULL,
  `generated_by` int(10) NOT NULL DEFAULT '0',
  `date_updated` date DEFAULT NULL,
  `updated_by` int(10) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `uniq_slip` (`payslip_id`,`resp_wagetype_id`,`wage_type_id`,`ref_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_emp_designation`
--

DROP TABLE IF EXISTS `0_emp_designation`;
CREATE TABLE IF NOT EXISTS `0_emp_designation` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=11 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Dumping data for table `0_emp_designation`
--

INSERT INTO `0_emp_designation` (`id`, `description`, `inactive`) VALUES
(1, 'President', 0),
(2, 'Secretary', 0),
(3, 'Supervisor', 0),
(4, 'Worker', 0),
(5, 'Showroom Manager', 0),
(6, 'Clerk', 0),
(7, 'Attender', 0),
(9, 'Trainee', 0),
(10, 'Supervisor 2', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_emp_types`
--

DROP TABLE IF EXISTS `0_emp_types`;
CREATE TABLE IF NOT EXISTS `0_emp_types` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=5 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Dumping data for table `0_emp_types`
--

INSERT INTO `0_emp_types` (`id`, `description`, `inactive`) VALUES
(1, 'Permanent', 0),
(2, 'Semi-Permanent', 0),
(3, 'Temporary', 0),
(4, 'Spinning', 0);

-- --------------------------------------------------------

DROP TABLE IF EXISTS `0_employee`;
CREATE TABLE IF NOT EXISTS `0_employee` (
  `empl_id` int(10) NOT NULL AUTO_INCREMENT,
  `empl_name` varchar(100) NOT NULL,
  `comm_address` varchar(100) NOT NULL,
  `perm_address` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `date_of_join` date NOT NULL,
  `date_of_retirement` date DEFAULT NULL,
  `age` int(3) NOT NULL,
  `mobile_phone` varchar(20) NOT NULL,
  `email` varchar(60) NOT NULL,
  `supervisor` int(11) NOT NULL DEFAULT '0',
  `empl_code` varchar(20) NOT NULL,
  `resp_id` int(10) NOT NULL,
  `desig_id` int(10) NOT NULL,
  `emp_type_id` int(10) NOT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_no` varchar(25) DEFAULT NULL,
  `pf_no` varchar(25) DEFAULT NULL,
  `esic_no` varchar(25) DEFAULT NULL,
  `pan` varchar(20) DEFAULT NULL,
  `notes` varchar(250) DEFAULT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`empl_id`)
) ENGINE=InnoDB AUTO_INCREMENT=114 DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_hrm_department`
--

DROP TABLE IF EXISTS `0_hrm_department`;
CREATE TABLE IF NOT EXISTS `0_hrm_department` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dept_description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `dept_description` (`dept_description`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_hrm_designation`
--

DROP TABLE IF EXISTS `0_hrm_designation`;
CREATE TABLE IF NOT EXISTS `0_hrm_designation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `desig_description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `desig_description` (`desig_description`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_hrm_grade`
--

DROP TABLE IF EXISTS `0_hrm_grade`;
CREATE TABLE IF NOT EXISTS `0_hrm_grade` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grade_description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `grade_description` (`grade_description`)
) ENGINE=MyISAM DEFAULT CHARSET=latin1;

-- --------------------------------------------------------

--
-- Table structure for table `0_item_category_basic_rate`
--

DROP TABLE IF EXISTS `0_item_category_basic_rate`;
CREATE TABLE IF NOT EXISTS `0_item_category_basic_rate` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `category_id` int(11) UNSIGNED NOT NULL,
  `resp_id` int(11) UNSIGNED NOT NULL,
  `basic_factor` double NOT NULL DEFAULT '0',
  `version` tinyint(1) UNSIGNED NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`,`category_id`,`resp_id`)
) ENGINE=MyISAM AUTO_INCREMENT=53 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Dumping data for table `0_item_category_basic_rate`
--

INSERT INTO `0_item_category_basic_rate` (`id`, `category_id`, `resp_id`, `basic_factor`, `version`, `inactive`) VALUES
(26, 382, 4, 0.325, 0, 0),
(27, 381, 4, 0.375, 0, 0),
(3, 385, 9, 0.1122, 0, 0),
(4, 376, 7, 0.1178, 0, 0),
(32, 343, 6, 0.03658, 0, 0),
(6, 388, 7, 0.1806, 0, 0),
(7, 371, 7, 0.1649, 0, 0),
(8, 377, 7, 0.1178, 0, 0),
(9, 336, 7, 0.1111, 0, 0),
(10, 375, 7, 0.1886, 0, 0),
(11, 372, 7, 0.2642, 0, 0),
(12, 343, 7, 0.2452, 0, 0),
(28, 380, 4, 0.314, 0, 0),
(14, 376, 8, 0.0082, 0, 0),
(31, 343, 5, 0.02548, 0, 0),
(16, 388, 8, 0.0041, 0, 0),
(33, 379, 5, 0.01648, 0, 0),
(18, 379, 8, 0.0084, 0, 0),
(19, 371, 8, 0.0041, 0, 0),
(20, 377, 8, 0.0041, 0, 0),
(21, 336, 8, 0.0041, 0, 0),
(22, 375, 8, 0.0041, 0, 0),
(23, 372, 8, 0.0082, 0, 0),
(24, 343, 8, 0.0082, 0, 0),
(25, 379, 7, 0.1505, 0, 0),
(29, 384, 1, 0.65, 0, 0),
(34, 379, 6, 0.01292, 0, 0),
(35, 379, 12, 0.0022, 0, 0),
(36, 343, 12, 0.0027, 0, 0),
(37, 379, 9, 0.007, 0, 0),
(38, 343, 9, 0.0046, 0, 0),
(39, 383, 18, 5, 0, 0),
(40, 380, 2, 1.5, 0, 0),
(41, 336, 5, 0.01349, 0, 0),
(42, 391, 5, 0.01443, 0, 0),
(43, 391, 9, 0.007, 0, 0),
(44, 392, 7, 0.1659, 0, 0),
(45, 393, 7, 0.2078, 0, 0),
(46, 375, 5, 0.01925, 0, 0),
(47, 395, 7, 0.0583, 0, 0),
(48, 395, 8, 0.0031, 0, 0),
(49, 395, 5, 0.00513, 0, 0),
(50, 395, 6, 0.00854, 0, 0),
(51, 372, 6, 0.03658, 0, 0),
(52, 372, 5, 0.01837, 0, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_job_responsibilities`
--

DROP TABLE IF EXISTS `0_job_responsibilities`;
CREATE TABLE IF NOT EXISTS `0_job_responsibilities` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `resp_type_id` int(11) UNSIGNED NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=21 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Dumping data for table `0_job_responsibilities`
--

INSERT INTO `0_job_responsibilities` (`id`, `description`, `resp_type_id`, `inactive`) VALUES
(1, 'Defibering', 13, 0),
(2, 'Spinning', 13, 0),
(3, 'Sorting', 13, 0),
(4, 'Spooling Wheel', 13, 0),
(5, 'Spooling Ball', 13, 0),
(6, 'Wembling', 13, 0),
(7, 'Weaving', 13, 0),
(8, 'Passing', 13, 0),
(9, 'Packing', 13, 0),
(10, 'Supervision', 13, 0),
(11, 'Willowing', 13, 0),
(12, 'Straightening', 13, 0),
(13, 'Secretary', 14, 0),
(14, 'President', 15, 0),
(15, 'Business Manager', 14, 0),
(16, 'Showroom Manager', 14, 0),
(17, 'Clerk', 14, 0),
(18, 'Attender', 14, 0),
(20, 'Supervision 2', 13, 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_misc_payments`
--

DROP TABLE IF EXISTS `0_misc_payments`;
CREATE TABLE IF NOT EXISTS `0_misc_payments` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `empl_id` int(10) NOT NULL,
  `wage_type_id` int(10) NOT NULL,
  `rate` double NOT NULL DEFAULT '0',
  `fixed_amount` double NOT NULL DEFAULT '0',
  `payment_amount` double NOT NULL DEFAULT '0',
  `payslip_week` int(2) NOT NULL,
  `payslip_year` int(4) NOT NULL,
  `date_generated` date NOT NULL,
  `generated_by` int(10) NOT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT '0',
  `date_approved` date DEFAULT NULL,
  `approved_by` int(10) NOT NULL DEFAULT '0',
  `paid` tinyint(1) NOT NULL DEFAULT '0',
  `date_paid` date DEFAULT NULL,
  `advance` tinyint(4) NOT NULL DEFAULT '0',
  `adjusted_amount` double NOT NULL DEFAULT '0',
  `adjusted_date` date DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- --------------------------------------------------------
--
-- Table structure for table `0_responsibility_types`
--

DROP TABLE IF EXISTS `0_responsibility_types`;
CREATE TABLE IF NOT EXISTS `0_responsibility_types` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Dumping data for table `0_responsibility_types`
--

INSERT INTO `0_responsibility_types` (`id`, `description`, `inactive`) VALUES
(15, 'Governance', 0),
(14, 'Administration', 0),
(13, 'Manufacturing', 0);

-- --------------------------------------------------------

--
-- Table structure for table `0_resp_wage_types`
--

DROP TABLE IF EXISTS `0_resp_wage_types`;
CREATE TABLE IF NOT EXISTS `0_resp_wage_types` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `type_order` int(4) NOT NULL DEFAULT '0',
  `emp_type_id` int(11) NOT NULL DEFAULT '1',
  `resp_id` int(11) UNSIGNED NOT NULL,
  `wage_type_id` int(11) UNSIGNED NOT NULL,
  `rate` double NOT NULL DEFAULT '0',
  `rate_of_wage_type_id` int(11) UNSIGNED DEFAULT NULL,
  `constant_amount` double NOT NULL DEFAULT '0',
  `is_basic` tinyint(4) NOT NULL DEFAULT '0',
  `upper_limit` double NOT NULL DEFAULT '0',
  `lower_limit` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `emp_type_id` (`emp_type_id`,`resp_id`,`wage_type_id`)
) ENGINE=InnoDB AUTO_INCREMENT=117 DEFAULT CHARSET=latin1;

--
-- Dumping data for table `0_resp_wage_types`
--

INSERT INTO `0_resp_wage_types` (`id`, `type_order`, `emp_type_id`, `resp_id`, `wage_type_id`, `rate`, `rate_of_wage_type_id`, `constant_amount`, `is_basic`, `upper_limit`, `lower_limit`, `inactive`) VALUES
(1, 1000, 1, 13, 1, 0, 0, 10750, 1, 0, 0, 0),
(2, 1010, 1, 13, 2, 77, 1, 0, 0, 0, 0, 0),
(3, 1020, 1, 13, 3, 0, 0, 600, 0, 0, 0, 0),
(4, 1030, 1, 13, 5, 1.75, 0, 0, 0, 0, 0, 0),
(5, 1040, 1, 13, 4, 10, 0, 0, 0, 0, 0, 0),
(6, 1050, 1, 13, 7, 10, 0, 0, 0, 0, 0, 0),
(7, 1060, 1, 13, 8, 4.75, 0, 0, 0, 0, 0, 0),
(8, 9000, 1, 7, 1, 0, 0, 0, 1, 0, 0, 0),
(9, 9010, 1, 7, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(10, 9020, 1, 7, 5, 1.75, 0, 0, 0, 0, 0, 0),
(11, 9030, 1, 7, 4, 10, 0, 0, 0, 0, 0, 0),
(12, 9040, 1, 7, 6, 5, 0, 0, 0, 0, 0, 0),
(13, 9050, 1, 7, 8, 4.75, 0, 0, 0, 0, 0, 0),
(14, 9060, 1, 7, 7, 10, 0, 0, 0, 0, 0, 0),
(15, 8000, 1, 8, 1, 0, 0, 0, 1, 0, 0, 0),
(16, 8010, 1, 8, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(17, 8020, 1, 8, 5, 1.75, 0, 0, 0, 0, 0, 0),
(18, 8030, 1, 8, 4, 10, 0, 0, 0, 0, 0, 0),
(19, 8040, 1, 8, 6, 5, 0, 0, 0, 0, 0, 0),
(20, 8050, 1, 8, 8, 4.75, 0, 0, 0, 0, 0, 0),
(21, 8060, 1, 8, 7, 10, 0, 0, 0, 0, 0, 0),
(22, 9500, 3, 7, 1, 0, 0, 0, 1, 0, 0, 0),
(23, 9510, 3, 7, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(24, 9600, 3, 5, 1, 0, 0, 0, 1, 0, 0, 0),
(25, 9610, 3, 5, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(26, 9650, 3, 4, 1, 0, 0, 0, 1, 0, 0, 0),
(27, 9660, 3, 4, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(28, 10000, 2, 7, 1, 0, 0, 0, 1, 0, 0, 0),
(29, 10010, 2, 7, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(30, 10050, 2, 5, 1, 0, 0, 0, 1, 0, 0, 0),
(31, 10060, 2, 5, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(32, 10070, 2, 4, 1, 0, 0, 0, 1, 0, 0, 0),
(33, 10080, 2, 4, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(34, 11000, 1, 6, 1, 0, 0, 0, 1, 0, 0, 0),
(35, 9670, 3, 6, 1, 0, 0, 0, 1, 0, 0, 0),
(36, 11010, 1, 6, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(37, 9680, 3, 6, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(38, 12000, 1, 3, 1, 0, 0, 14.4, 1, 0, 0, 0),
(39, 12010, 1, 3, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(40, 11020, 1, 6, 6, 5, 0, 0, 0, 0, 0, 0),
(41, 11030, 1, 6, 5, 1.75, 0, 0, 0, 0, 0, 0),
(42, 11040, 1, 6, 4, 10, 0, 0, 0, 0, 0, 0),
(43, 11050, 1, 6, 8, 4.75, 0, 0, 0, 0, 0, 0),
(44, 11060, 1, 6, 7, 10, 0, 0, 0, 0, 0, 0),
(45, 12020, 1, 3, 6, 5, 0, 0, 0, 0, 0, 0),
(46, 12030, 1, 3, 5, 1.75, 0, 0, 0, 0, 0, 0),
(47, 12040, 1, 3, 4, 10, 0, 0, 0, 0, 0, 0),
(48, 12050, 1, 3, 8, 4.75, 0, 0, 0, 0, 0, 0),
(49, 12060, 1, 3, 7, 10, 0, 0, 0, 0, 0, 0),
(50, 13000, 1, 5, 1, 0, 0, 0, 1, 0, 0, 0),
(51, 13010, 1, 5, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(52, 13020, 1, 5, 6, 5, 0, 0, 0, 0, 0, 0),
(53, 13030, 1, 5, 5, 1.75, 0, 0, 0, 0, 0, 0),
(54, 13040, 1, 5, 4, 10, 0, 0, 0, 0, 0, 0),
(55, 13050, 1, 5, 8, 4.75, 0, 0, 0, 0, 0, 0),
(56, 13060, 1, 5, 7, 10, 0, 0, 0, 0, 0, 0),
(57, 14000, 1, 4, 1, 0, 0, 0, 1, 0, 0, 0),
(58, 14010, 1, 4, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(59, 14020, 1, 4, 6, 5, 0, 0, 0, 0, 0, 0),
(60, 14030, 1, 4, 5, 1.75, 0, 0, 0, 0, 0, 0),
(61, 14040, 1, 4, 4, 10, 0, 0, 0, 0, 0, 0),
(62, 14050, 1, 4, 8, 4.75, 0, 0, 0, 0, 0, 0),
(63, 14060, 1, 4, 7, 10, 0, 0, 0, 0, 0, 0),
(64, 15000, 3, 10, 1, 0, 0, 20.4, 1, 0, 0, 0),
(65, 15010, 3, 10, 2, 17463.82, 1, 0, 0, 0, 0, 0),
(68, 10030, 2, 7, 8, 4.75, 0, 0, 0, 0, 0, 0),
(69, 10020, 2, 7, 5, 1.75, 0, 0, 0, 0, 0, 0),
(70, 10090, 2, 5, 8, 4.75, 0, 0, 0, 0, 0, 0),
(71, 10100, 2, 5, 5, 1.75, 0, 0, 0, 0, 0, 0),
(72, 10110, 2, 4, 5, 1.75, 0, 0, 0, 0, 0, 0),
(73, 10120, 2, 4, 8, 4.75, 0, 0, 0, 0, 0, 0),
(74, 10130, 2, 6, 1, 0, 0, 0, 1, 0, 0, 0),
(75, 10140, 2, 6, 2, 17458.69, 1, 0, 0, 0, 0, 0),
(76, 10150, 2, 6, 5, 1.75, 0, 0, 0, 0, 0, 0),
(77, 10160, 2, 6, 8, 4.75, 0, 0, 0, 0, 0, 0),
(78, 15020, 3, 20, 1, 0, 0, 15.54, 1, 0, 0, 0),
(79, 15030, 3, 20, 2, 17463.82, 1, 0, 0, 0, 0, 0),
(80, 1070, 1, 16, 1, 0, 0, 9370, 1, 0, 0, 0),
(81, 1080, 1, 16, 2, 77, 1, 0, 0, 0, 0, 0),
(82, 1090, 1, 16, 3, 0, 0, 600, 0, 0, 0, 0),
(83, 1100, 1, 16, 5, 1.75, 0, 0, 0, 0, 0, 0),
(84, 1110, 1, 16, 4, 10, 0, 0, 0, 0, 0, 0),
(85, 1120, 1, 16, 8, 4.75, 0, 0, 0, 0, 0, 0),
(86, 1130, 1, 16, 7, 10, 0, 0, 0, 0, 0, 0),
(87, 1140, 1, 17, 1, 0, 0, 8830, 1, 0, 0, 0),
(88, 1150, 1, 17, 2, 77, 1, 0, 0, 0, 0, 0),
(89, 1160, 1, 17, 5, 1.75, 0, 0, 0, 0, 0, 0),
(90, 1170, 1, 17, 4, 10, 0, 0, 0, 0, 0, 0),
(91, 1180, 1, 17, 8, 4.75, 0, 0, 0, 0, 0, 0),
(92, 1190, 1, 17, 7, 10, 0, 0, 0, 0, 0, 0),
(93, 1155, 1, 17, 3, 0, 0, 600, 0, 0, 0, 0),
(100, 1220, 1, 18, 1, 0, 0, 2000, 1, 0, 0, 0),
(101, 1230, 1, 18, 5, 1.75, 1, 0, 0, 0, 0, 0),
(102, 1240, 1, 18, 4, 10, 1, 0, 0, 0, 0, 0),
(103, 1250, 1, 18, 8, 4.75, 1, 0, 0, 0, 0, 0),
(104, 1260, 1, 18, 7, 10, 1, 0, 0, 0, 0, 0),
(105, 11070, 1, 1, 1, 0, 0, 0, 1, 0, 0, 0),
(106, 11080, 1, 1, 5, 1.75, 1, 0, 0, 0, 0, 0),
(107, 11090, 1, 1, 6, 5, 1, 0, 0, 0, 0, 0),
(108, 11100, 1, 1, 4, 10, 1, 0, 0, 0, 0, 0),
(109, 11110, 1, 1, 8, 4.75, 1, 0, 0, 0, 0, 0),
(110, 11120, 1, 1, 7, 10, 1, 0, 0, 0, 0, 0),
(111, 11130, 2, 1, 1, 0, 0, 0, 1, 0, 0, 0),
(112, 11140, 2, 1, 5, 1.75, 1, 0, 0, 0, 0, 0),
(113, 11150, 2, 1, 6, 5, 1, 0, 0, 0, 0, 0),
(114, 11160, 2, 1, 4, 10, 1, 0, 0, 0, 0, 0),
(115, 11170, 2, 1, 8, 4.75, 1, 0, 0, 0, 0, 0),
(116, 11180, 2, 1, 7, 10, 1, 0, 0, 0, 0, 0);

-- --------------------------------------------------------
--
-- Table structure for table `0_timesheet`
--

DROP TABLE IF EXISTS `0_timesheet`;
CREATE TABLE IF NOT EXISTS `0_timesheet` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `timesheet_date` date NOT NULL,
  `empl_id` int(10) NOT NULL,
  `stock_id` varchar(20) COLLATE utf8_unicode_ci NOT NULL,
  `units` varchar(20) COLLATE utf8_unicode_ci NOT NULL,
  `qty` double NOT NULL DEFAULT '0',
  `resp_id` int(11) UNSIGNED NOT NULL,
  `approved` tinyint(1) NOT NULL DEFAULT '0',
  `modified_by` smallint(6) DEFAULT NULL,
  `modified_date` date DEFAULT NULL,
  `payslip_id` int(10) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `0_v_employee`
-- (See below for the actual view)
--
DROP VIEW IF EXISTS `0_v_employee`;
CREATE TABLE IF NOT EXISTS `0_v_employee` (
`empl_id` int(10)
,`empl_name` varchar(100)
,`comm_address` varchar(100)
,`perm_address` varchar(100)
,`date_of_birth` date
,`date_of_join` date
,`date_of_retirement` date
,`age` int(3)
,`mobile_phone` varchar(20)
,`email` varchar(60)
,`supervisor` int(11)
,`empl_code` varchar(20)
,`resp_id` int(10)
,`desig_id` int(10)
,`emp_type_id` int(10)
,`notes` varchar(250)
,`inactive` tinyint(1)
,`job_resp_id` int(10) unsigned
,`job_resp_description` varchar(60)
,`resp_type_id` int(11) unsigned
,`resp_type_description` varchar(60)
);

-- --------------------------------------------------------

--
-- Table structure for table `0_wage_types`
--

DROP TABLE IF EXISTS `0_wage_types`;
CREATE TABLE IF NOT EXISTS `0_wage_types` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `account_code` varchar(15) COLLATE utf8_unicode_ci NOT NULL,
  `oper_type` tinyint(1) NOT NULL DEFAULT '0',
  `add_to_gross` tinyint(1) NOT NULL DEFAULT '0',
  `contribution` tinyint(4) NOT NULL DEFAULT '0',
  `payment_account_code` varchar(15) COLLATE utf8_unicode_ci DEFAULT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM AUTO_INCREMENT=16 DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

--
-- Dumping data for table `0_wage_types`
--

INSERT INTO `0_wage_types` (`id`, `description`, `account_code`, `oper_type`, `add_to_gross`, `contribution`, `payment_account_code`, `inactive`) VALUES
(1, 'Basic Pay', '5410', 1, 1, 0, NULL, 0),
(2, 'Dearness Allowance', '5410', 1, 1, 0, NULL, 0),
(3, 'HRA', '5410', 1, 1, 0, NULL, 0),
(4, 'Provident Fund', '2335', 0, 0, 0, NULL, 0),
(5, 'ESI', '2325', 0, 0, 0, NULL, 0),
(6, 'Thrift', '2355', 0, 0, 0, NULL, 0),
(7, 'Provident Fund - Employer', '2336', 1, 0, 1, '5425', 0),
(8, 'ESI - Employer', '2326', 1, 0, 1, '5426', 0),
(9, 'Bonus', '5480', 1, 0, 0, NULL, 0),
(10, 'Holiday Wages', '5481', 1, 0, 0, NULL, 0),
(11, 'Leave with Wages', '5482', 1, 0, 0, NULL, 0),
(12, 'Salary Advance', '1206', 0, 0, 0, NULL, 0),
(13, 'Wages Advance', '1207', 0, 0, 0, NULL, 0),
(14, 'Education Advance-Worker', '1207', 0, 0, 0, NULL, 0),
(15, 'Education Advance-staff', '1206', 0, 0, 0, '', 0);

-- --------------------------------------------------------
DROP TABLE IF EXISTS `0_resp_wage_types`;
CREATE TABLE `0_resp_wage_types` (
  `id` int(10) NOT NULL AUTO_INCREMENT,
  `type_order` int(4) NOT NULL DEFAULT '0',
  `emp_type_id` int(11) NOT NULL DEFAULT '1',
  `resp_id` int(11) UNSIGNED NOT NULL,
  `wage_type_id` int(11) UNSIGNED NOT NULL,
  `rate` double NOT NULL DEFAULT '0',
  `rate_of_wage_type_id` int(11) UNSIGNED DEFAULT NULL,
  `constant_amount` double NOT NULL DEFAULT '0',
  `is_basic` tinyint(4) NOT NULL DEFAULT '0',
  `upper_limit` double NOT NULL DEFAULT '0',
  `lower_limit` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `resp_id` (`emp_type_id`,`resp_id`,`wage_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

DROP TABLE IF EXISTS `0_advance_repayments`;
CREATE TABLE `0_advance_repayments` (
  `id` int(10)  NOT NULL AUTO_INCREMENT,
  `advance_payment_id` int(10)  NOT NULL,
  `empl_id` int(10) NOT NULL,
  `date_repaid` date NULL,
  `amount` double NOT NULL DEFAULT '0',
  `amount_charges` double NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;


DROP VIEW IF EXISTS `0_v_employee`;
CREATE VIEW 0_v_employee AS
SELECT empl.*, jr.id as job_resp_id, jr.description as job_resp_description, rt.id as resp_type_id, rt.description as resp_type_description
            FROM 0_employee empl 
LEFT JOIN 0_job_responsibilities jr ON empl.resp_id = jr.id
LEFT JOIN 0_responsibility_types rt ON jr.resp_type_id = rt.id 
LEFT JOIN 0_empl_payslip ep1 ON empl.empl_id = ep1.empl_id;

-- --------------------------------------------------------

DROP VIEW IF EXISTS `0_v_payslip_details`;
CREATE VIEW 0_v_payslip_details AS
select ep.id as ps_id, 
ep.year,
ep.month,
ep.week,
ep.empl_id,
emp.empl_name,
emp.empl_code,
ep.date_generated,
ep.date_approved,
ep.date_paid,
epi.resp_wagetype_id,
epi.wage_type_id,
epi.amount,
wt.description as wage_type,
wt.account_code,
wt.oper_type,
wt.add_to_gross
FROM 0_empl_payslip ep,0_empl_payslip_items epi, 0_wage_types wt, 0_employee emp
WHERE
epi.wage_type_id = wt.id
AND
ep.id = epi.payslip_id
AND
emp.empl_id = ep.empl_id;

COMMIT;
