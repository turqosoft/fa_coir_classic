ALTER TABLE `0_wf_case` ADD `person_id` INT(11) NOT NULL AFTER `memo`, ADD `dimension_id` INT(11) NOT NULL AFTER `person_id`;

DROP TRIGGER IF EXISTS `yis_wf_after_dt_insert`;
CREATE TRIGGER `yis_wf_after_dt_insert` AFTER INSERT ON `0_debtor_trans` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) 
VALUES 
(NEW.type, 55, NEW.trans_no, CURRENT_DATE, CURRENT_DATE, NEW.debtor_no, NEW.dimension_id);

-- --------------------------------------------------------

DROP TRIGGER IF EXISTS `yis_wf_before_so_insert`;
CREATE TRIGGER `yis_wf_before_so_insert` BEFORE INSERT ON `0_sales_orders` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) 
VALUES 
(NEW.trans_type, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE, NEW.debtor_no, NEW.dimension_id);
-- --------------------------------------------------------

DROP TRIGGER IF EXISTS `yis_wf_after_po_insert`;
CREATE TRIGGER `yis_wf_after_po_insert` AFTER INSERT ON `0_purch_orders` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) 
VALUES 
(18, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE, NEW.supplier_id, NEW.dimension_id);
-- --------------------------------------------------------

DROP TRIGGER IF EXISTS `yis_wf_after_grnbatch_insert`;
CREATE TRIGGER `yis_wf_after_grnbatch_insert` AFTER INSERT ON `0_grn_batch` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) 
VALUES 
(25, 55, NEW.id, CURRENT_DATE, CURRENT_DATE, NEW.supplier_id, 0);
-- --------------------------------------------------------

DROP TRIGGER IF EXISTS `yis_wf_after_st_insert`;
CREATE TRIGGER `yis_wf_after_st_insert` AFTER INSERT ON `0_supp_trans` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) 
VALUES 
(NEW.type, 55, NEW.trans_no, CURRENT_DATE, CURRENT_DATE, NEW.supplier_id, NEW.dimension_id);

-- --------------------------------------------------------

DROP TRIGGER IF EXISTS `yis_wf_after_seo_insert`;
CREATE TRIGGER `yis_wf_after_seo_insert` AFTER INSERT ON `0_service_orders` FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) 
VALUES 
(47, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE, NEW.supplier_id, NEW.dimension_id);

-- --------------------------------------------------------

INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('default_service_item', 'glsetup.purchase', 'varchar', '25', '0');


