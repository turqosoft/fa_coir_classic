-- Change Log
-- Created 02032016 - Copied over from MERP



CREATE TABLE IF NOT EXISTS `0_hrm_department` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `dept_description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `dept_description` (`dept_description`)
) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;

INSERT INTO `0_hrm_department` (`id`, `dept_description`, `inactive`) VALUES (NULL, 'Manufacturing', '0');
INSERT INTO `0_hrm_department` (`id`, `dept_description`, `inactive`) VALUES (NULL, 'Sales', '0');
INSERT INTO `0_hrm_department` (`id`, `dept_description`, `inactive`) VALUES (NULL, 'Marketing', '0');
INSERT INTO `0_hrm_department` (`id`, `dept_description`, `inactive`) VALUES (NULL, 'Service', '0');
INSERT INTO `0_hrm_department` (`id`, `dept_description`, `inactive`) VALUES (NULL, 'Logistics', '0');

Designation Table
CREATE TABLE IF NOT EXISTS `0_hrm_designation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `desig_description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `desig_description` (`desig_description`)
) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;

INSERT INTO `0_hrm_designation` (`id`, `desig_description`, `inactive`) VALUES (NULL, 'Senior Manager', '0');
INSERT INTO `0_hrm_designation` (`id`, `desig_description`, `inactive`) VALUES (NULL, 'Engineer', '0');
INSERT INTO `0_hrm_designation` (`id`, `desig_description`, `inactive`) VALUES (NULL, 'Managing Director', '0');
INSERT INTO `0_hrm_designation` (`id`, `desig_description`, `inactive`) VALUES (NULL, 'Supervisor', '0');
INSERT INTO `0_hrm_designation` (`id`, `desig_description`, `inactive`) VALUES (NULL, 'Fitter', '0');

Grade Table
CREATE TABLE IF NOT EXISTS `0_hrm_grade` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `grade_description` char(100) NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`),
  UNIQUE KEY `grade_description` (`grade_description`)
) ENGINE=MyISAM AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;

INSERT INTO `0_hrm_grade` (`id`, `grade_description`, `inactive`) VALUES (NULL, 'Higher', '0');
INSERT INTO `0_hrm_grade` (`id`, `grade_description`, `inactive`) VALUES (NULL, 'Middle', '0');
INSERT INTO `0_hrm_grade` (`id`, `grade_description`, `inactive`) VALUES (NULL, 'Lower', '0');

CREATE TABLE IF NOT EXISTS `0_empl_info` (
  `empl_id` int(10) NOT NULL AUTO_INCREMENT,
  `empl_name` varchar(100) NOT NULL,
  `pre_address` varchar(100) NOT NULL,
  `per_address` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `age` int(3) NOT NULL,
  `mobile_phone` varchar(20) NOT NULL,
  `email` varchar(60) NOT NULL,
  `grade` varchar(30) NOT NULL,
  `department` varchar(30) NOT NULL,
  `designation` varchar(30) NOT NULL,
  `gross_salary` int(10) NOT NULL,
  `basic` int(10) NOT NULL,
  `date_of_join` date NOT NULL,
  `supervisor` int(11) NOT NULL DEFAULT '0',
  `empl_code` varchar(7) NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`empl_id`)
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;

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
) ENGINE=InnoDB AUTO_INCREMENT=1 DEFAULT CHARSET=latin1;


