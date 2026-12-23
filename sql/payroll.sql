CREATE TABLE `0_responsibility_types` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

CREATE TABLE `0_emp_types` (
  `id` int(11) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

DROP TABLE IF EXISTS 0_worker_job_master;
CREATE TABLE `0_worker_job_master` (
  `id` smallint(6) NOT NULL,
  `job_date` date DEFAULT '0000-00-00',
  `item_category` varchar(30) DEFAULT NULL,
  `job_rate` double NOT NULL DEFAULT '0',
  `item_description` varchar(200) NOT NULL,
  `quantity` double NOT NULL DEFAULT '0',
  `units` varchar(20) NOT NULL DEFAULT '0',
  `job_id` smallint(6) NOT NULL,
  `job_description` varchar(200) NOT NULL DEFAULT '',
  `job_notes` varchar(200) NOT NULL DEFAULT '',
  `created_by` varchar(15) NOT NULL DEFAULT '',
  `created_on` date DEFAULT '0000-00-00',
  `updated_by` varchar(15) NOT NULL DEFAULT '',
  `updated_on` date DEFAULT '0000-00-00',
  `approved_by` varchar(15) NOT NULL DEFAULT '',
  `approved_on` date DEFAULT '0000-00-00'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_worker_job_master`
  ADD PRIMARY KEY (`id`),
  ADD KEY `item_category` (`item_category`);
ALTER TABLE `0_worker_job_master`
  MODIFY `id` smallint(6) NOT NULL AUTO_INCREMENT;

DROP TABLE IF EXISTS 0_worker_job_details;
CREATE TABLE `0_worker_job_details` (
  `master_job_id` int(120) NOT NULL,
  `empl_id` int(120) NOT NULL,
  `contribution` int(120) NOT NULL,
  `approved_by` varchar(10) NOT NULL,
  `approved_on` date NOT NULL,
  `approved` tinyint(2) NOT NULL DEFAULT '0',
  `pay_amount` double NOT NULL DEFAULT '0',
  `pay_slip` tinyint(4) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_worker_job_details`
  ADD PRIMARY KEY (`master_job_id`,`empl_id`);
  
DROP table if exists 0_employee;
CREATE TABLE `0_employee` (
  `empl_id` int(10) NOT NULL,
  `empl_name` varchar(100) NOT NULL,
  `comm_address` varchar(100) NOT NULL,
  `perm_address` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` int(20) NOT NULL,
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
  `payment_mode` varchar(20) NOT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `account_no` varchar(25) DEFAULT NULL,
  `city` varchar(50) NOT NULL,
  `ifscode` varchar(50) NOT NULL,
  `pf_no` varchar(25) DEFAULT NULL,
  `esic_no` varchar(25) DEFAULT NULL,
  `pan` varchar(20) DEFAULT NULL,
  `notes` varchar(250) DEFAULT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_employee`
  ADD PRIMARY KEY (`empl_id`);
ALTER TABLE `0_employee`
  MODIFY `empl_id` int(10) NOT NULL AUTO_INCREMENT;

DROP TABLE IF EXISTS 0_job_responsibilities;
CREATE TABLE `0_job_responsibilities` (
  `id` int(10) UNSIGNED NOT NULL,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `resp_type_id` int(11) UNSIGNED NOT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

ALTER TABLE `0_job_responsibilities`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `0_job_responsibilities`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

DROP TABLE IF EXISTS 0_advance_payments;
CREATE TABLE `0_advance_payments` (
  `id` int(10) NOT NULL,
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
  `approved_by` int(10) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

ALTER TABLE `0_advance_payments`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `0_advance_payments`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

DROP TABLE IF EXISTS 0_misc_payments;
CREATE TABLE `0_misc_payments` (
  `id` int(10) NOT NULL,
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
  `adjusted_date` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;


ALTER TABLE `0_misc_payments`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `0_misc_payments`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

DROP TABLE IF EXISTS 0_item_category_basic_rate;
CREATE TABLE `0_item_category_basic_rate` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(11) UNSIGNED NOT NULL,
  `resp_id` int(11) UNSIGNED NOT NULL,
  `basic_factor` double NOT NULL DEFAULT '0',
  `version` tinyint(1) UNSIGNED NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

ALTER TABLE `0_item_category_basic_rate`
  ADD PRIMARY KEY (`id`,`category_id`,`resp_id`);
ALTER TABLE `0_item_category_basic_rate`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT;

DROP TABLE IF EXISTS 0_wage_types;
CREATE TABLE `0_wage_types` (
  `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT,
  `description` varchar(60) COLLATE utf8_unicode_ci NOT NULL DEFAULT '',
  `account_code` varchar(15) COLLATE utf8_unicode_ci NOT NULL,
  `oper_type` tinyint(1) NOT NULL DEFAULT '0',
  `add_to_gross` tinyint(1) NOT NULL DEFAULT '0',
  `contribution` tinyint(4) NOT NULL DEFAULT '0',
  `payment_account_code` varchar(15) COLLATE utf8_unicode_ci DEFAULT NULL,
  `inactive` tinyint(1) NOT NULL DEFAULT '0',
  PRIMARY KEY (`id`)
) ENGINE=MyISAM DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

DROP TABLE IF EXISTS 0_empl_payslip;
CREATE TABLE `0_empl_payslip` (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


DROP TABLE IF EXISTS 0_advance_payment_types;
CREATE TABLE `0_advance_payment_types` (
  `id` int(10) NOT NULL,
  `description` varchar(60) NOT NULL DEFAULT '',
  `wage_type_id` int(10) NOT NULL,
  `dflt_rate` double NOT NULL DEFAULT '0',
  `dflt_rate_of_wage_type_id` int(11) UNSIGNED DEFAULT NULL,
  `is_deductable` tinyint(1) NOT NULL DEFAULT '0',
  `deductable_rate` double NOT NULL DEFAULT '0',
  `upper_limit` double NOT NULL DEFAULT '0',
  `lower_limit` double NOT NULL DEFAULT '0',
  `inactive` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

ALTER TABLE `0_advance_payment_types`
  ADD PRIMARY KEY (`id`);
ALTER TABLE `0_advance_payment_types`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;

DROP TABLE IF EXISTS 0_empl_payslip_items;
CREATE TABLE `0_empl_payslip_items` (
  `id` int(10) NOT NULL,
  `payslip_id` int(10) NOT NULL,
  `resp_wagetype_id` int(10) NOT NULL,
  `wage_type_id` int(10) NOT NULL,
  `ref_id` int(10) NOT NULL DEFAULT '0',
  `amount` double NOT NULL DEFAULT '0',
  `date_generated` date NOT NULL,
  `generated_by` int(10) NOT NULL DEFAULT '0',
  `date_updated` date DEFAULT NULL,
  `updated_by` int(10) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

ALTER TABLE `0_empl_payslip_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uniq_slip` (`payslip_id`,`resp_wagetype_id`,`wage_type_id`,`ref_id`);
ALTER TABLE `0_empl_payslip_items`
  MODIFY `id` int(10) NOT NULL AUTO_INCREMENT;
  
-- VIEWS
DROP VIEW IF EXISTS `0_v_payslip_details`;
CREATE VIEW `0_v_payslip_details`  AS  
select `ep`.`id` AS `ps_id`,`ep`.`year` AS `year`,`ep`.`month` AS `month`,`ep`.`week` AS `week`,`ep`.`empl_id` AS `empl_id`,
`emp`.`empl_name` AS `empl_name`,`emp`.`empl_code` AS `empl_code`,`ep`.`date_generated` AS `date_generated`,
`ep`.`date_approved` AS `date_approved`,`ep`.`date_paid` AS `date_paid`,`epi`.`resp_wagetype_id` AS `resp_wagetype_id`,
`epi`.`wage_type_id` AS `wage_type_id`,`epi`.`amount` AS `amount`,`epi`.`ref_id` AS `ref_id`,`wt`.`description` AS `wage_type`,
`wt`.`account_code` AS `account_code`,`wt`.`oper_type` AS `oper_type`,`wt`.`add_to_gross` AS `add_to_gross`,`wt`.
`contribution` AS `contribution` 
from (((`0_empl_payslip` `ep` 
	join `0_empl_payslip_items` `epi`) 
	join `0_wage_types` `wt`) 
	join `0_employee` `emp`) 
	where ((`epi`.`wage_type_id` = `wt`.`id`) 
	and (`ep`.`id` = `epi`.`payslip_id`) 
	and (`emp`.`empl_id` = `ep`.`empl_id`)) ;
	
-- DATA

-- Payroll Preferences
INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES
('weekly_offs', 'hrm.payroll', 'tinyint', 1, '1'),
('holidays', 'hrm.payroll', 'tinyint', 1, '1'),
('use_days', 'hrm.payroll', 'tinyint', 1, '1'),
('no_days', 'hrm.payroll', 'int', 11, '30'),
('pf_status', 'hrm.pf', 'tinyint', 1, '1'),
('basic_pf', 'hrm.pf', 'varchar', 10, '20'),
('pf_contribution', 'hrm.pf', 'tinyint', 1, '1'),
('pf_override', 'hrm.pf', 'tinyint', 1, '1'),
('empl_contribution', 'hrm.pf', 'varchar', 10, '20'),
('emplr_contribution', 'hrm.pf', 'varchar', 10, '20'),
('esi_min', 'hrm.esi', 'varchar', 10, '20'),
('empl_esi_contribution', 'hrm.esi', 'varchar', 10, '20'),
('emplr_esi_contribution', 'hrm.esi', 'varchar', 10, '200'),
('emplr_ctc', 'hrm.esi', 'tinyint', 1, '1'),
('individual_override', 'hrm.esi', 'tinyint', 1, '1');

DROP TABLE IF EXISTS 0_emp_attendance;
CREATE TABLE `0_emp_attendance` (
  `emp_id` int(100) NOT NULL,
  `month` smallint(50) NOT NULL,
  `year` varchar(20) NOT NULL,
  `work_days` tinyint(2) NOT NULL DEFAULT '0',
  `leave_days` double NOT NULL DEFAULT '0',
  `lop` double NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

ALTER TABLE `0_emp_attendance`
  ADD PRIMARY KEY (`emp_id`,`month`,`year`);
  
ALTER TABLE `0_worker_job_master` 
	ADD `length` DOUBLE NOT NULL DEFAULT '0' AFTER `item_description`,
	ADD `width` DOUBLE NOT NULL DEFAULT '0' AFTER `length`,
	ADD `dim_measure` VARCHAR(10) NOT NULL DEFAULT '' AFTER `width`,
	ADD `rate_measure` VARCHAR(10) NOT NULL DEFAULT '' AFTER `job_rate`; 
	
ALTER TABLE `0_worker_job_master` 
	ADD `amount` DOUBLE NOT NULL DEFAULT '0' AFTER `approved_on`;
	
-- Updated in UAT on 18122018
DROP TABLE IF EXISTS 0_empl_payslip_payment;
CREATE TABLE `0_empl_payslip_payment` (
  `id` int(10) NOT NULL PRIMARY KEY AUTO_INCREMENT,
  `reference` VARCHAR(60) NOT NULL, 
  `payslip_id` int(10) NOT NULL,
  `year` int(4) NOT NULL,
  `month` int(2) NOT NULL,
  `week` int(2) NOT NULL,
  `date_paid` date DEFAULT NULL,
  `total_deduction` double NOT NULL DEFAULT '0',
  `total_net` double NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;


ALTER TABLE `0_empl_payslip_payment` 
ADD UNIQUE `pymt_ref` (`reference`);

INSERT INTO `0_sys_types` 
(`type_id`, `type_no`, `next_reference`, `parent_type_id`, `child_type_id`, `task_name`, `task_desc`, `prefix`, `suffix`, `is_valid`) 
VALUES ('43', '1', '1', '', '', '', '', 'SAL/', '/18-19', 'Y');

-- Updated in UAT on 24122018

ALTER TABLE `0_employee` ADD `basic_pay` DOUBLE NOT NULL DEFAULT '0' AFTER `pan`;

-- Updated in UAT on 03012019

-- MAP UOM
-- EG: from_uom=ft map_uom=Mtr to_uom=Sq. Mtr. multiplier=.3048
DROP TABLE IF EXISTS 0_uom_map;
CREATE TABLE `0_uom_map` (
  `map_uom_id` int(11) NOT NULL,
  `from_uom` varchar(30) NOT NULL,
  `map_uom` varchar(30) NOT NULL,
  `to_uom` varchar(30) NOT NULL,
  `multiplier` double NOT NULL DEFAULT 1,
  PRIMARY KEY (`map_uom_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;

-- Updated in UAT on 14022019 Parallel

DROP TABLE IF EXISTS 0_slabs;
CREATE TABLE `0_slabs` ( 
`slab_id` INT(11) NOT NULL AUTO_INCREMENT , 
`slab_from` DOUBLE NOT NULL DEFAULT '0' , 
`slab_to` DOUBLE NOT NULL DEFAULT '0' , 
`based_on` TINYINT NOT NULL DEFAULT '0' , 
`rate` DOUBLE NOT NULL DEFAULT '0' , 
`fixed_amount` DOUBLE NOT NULL DEFAULT '0',
`inactive` TINYINT NOT NULL DEFAULT '0' , 
PRIMARY KEY (`slab_id`)
) ENGINE = MYISAM DEFAULT CHARSET=utf8 COLLATE utf8_unicode_ci;


DROP TABLE IF EXISTS 0_slab_groups;
CREATE TABLE `0_slab_groups` ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`name` VARCHAR(60) NOT NULL ,
`pay_frequency` TINYINT(2) NOT NULL DEFAULT '0',
`pay_period` VARCHAR(100) NULL DEFAULT NULL,
`inactive` TINYINT(1) NOT NULL DEFAULT '0' , 
PRIMARY KEY (`id`)
) ENGINE = MYISAM DEFAULT CHARSET=utf8 COLLATE utf8_unicode_ci;

DROP TABLE IF EXISTS 0_slab_group_items;
CREATE TABLE `0_slab_group_items` ( 
`slab_group_id` INT(11) NOT NULL , 
`slab_id` INT(11) NOT NULL , 
`rate` DOUBLE NOT NULL DEFAULT '0' , 
PRIMARY KEY (`slab_group_id`, `slab_id`)
) ENGINE = MYISAM DEFAULT CHARSET=utf8 COLLATE utf8_unicode_ci;

ALTER TABLE `0_wage_types` 
ADD `calculation` TINYINT(1) NOT NULL DEFAULT '0' AFTER `payment_account_code`;

ALTER TABLE `0_resp_wage_types` 
ADD `slab_group_id` INT(11) NOT NULL DEFAULT '0' AFTER `inactive`;

ALTER TABLE `0_employee` 
ADD `pay_frequency` TINYINT(1) NOT NULL DEFAULT '0' AFTER `notes`;

-- Updated in UAT on 18032019 Parallel

-- 1040: Ability to enter hours worked in Timesheet
ALTER TABLE `0_worker_job_master` ADD `work_hours` DOUBLE NOT NULL DEFAULT '0' AFTER `amount`;
ALTER TABLE `0_worker_job_details` ADD `work_hours` DOUBLE NOT NULL DEFAULT '0' AFTER `pay_slip`;

-- Updated in UAT & SIT on 26032019

INSERT INTO `0_uom_map` (`map_uom_id`, `from_uom`, `map_uom`, `to_uom`, `multiplier`) 
VALUES (7, 'NA', 'NA', 'Bundle', '1'), (8, 'NA', 'NA', 'Carton', '1');


