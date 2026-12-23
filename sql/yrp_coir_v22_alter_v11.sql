-- 13062017::Ticket#301-Handle assortment packages in Sales Orders
ALTER TABLE `0_sales_order_details` 
ADD `slno` TINYINT NOT NULL DEFAULT '0' AFTER `packages`;


-- 18062017::Ticket#303
DROP TRIGGER IF EXISTS `yis_wf_after_po_insert`;
CREATE TRIGGER `yis_wf_after_po_insert` AFTER INSERT ON `0_purch_orders` FOR EACH ROW IF (NEW.reference <> 'auto') THEN INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) VALUES (18, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE, NEW.supplier_id, NEW.dimension_id); end if;
DROP TRIGGER IF EXISTS `yis_wf_after_po_update`;
CREATE TRIGGER `yis_wf_after_po_update` AFTER UPDATE ON `0_purch_orders` FOR EACH ROW IF (NEW.reference <> 'auto') THEN UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.order_no AND type_id = 18; END IF;
DROP TRIGGER IF EXISTS `yis_wf_after_grnbatch_insert`;
CREATE TRIGGER `yis_wf_after_grnbatch_insert` AFTER INSERT ON `0_grn_batch` FOR EACH ROW IF (NEW.reference <> 'auto') THEN INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) VALUES (25, 55, NEW.id, CURRENT_DATE, CURRENT_DATE, NEW.supplier_id, 0); END IF
DROP TRIGGER IF EXISTS `yis_wf_after_grnbatch_update`;
CREATE TRIGGER `yis_wf_after_grnbatch_update` AFTER UPDATE ON `0_grn_batch` FOR EACH ROW IF (NEW.reference <> 'auto') THEN UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.id AND type_id = 25; END IF

DROP TRIGGER IF EXISTS `yis_wf_before_so_insert`;
CREATE TRIGGER `yis_wf_before_so_insert` BEFORE INSERT ON `0_sales_orders` FOR EACH ROW IF (NEW.reference <> 'auto') THEN INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) VALUES (NEW.trans_type, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE, NEW.debtor_no, NEW.dimension_id); END IF
DROP TRIGGER IF EXISTS `yis_wf_after_so_update`;
CREATE TRIGGER `yis_wf_after_so_update` AFTER UPDATE ON `0_sales_orders` FOR EACH ROW IF (NEW.reference <> 'auto') THEN UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.order_no AND type_id = NEW.trans_type; END IF
DROP TRIGGER IF EXISTS `yis_wf_after_so_insert`;
CREATE TRIGGER `yis_wf_after_so_insert` AFTER INSERT ON `0_sales_orders` FOR EACH ROW IF (NEW.reference <> 'auto') THEN INSERT INTO 0_emailer (trans_no, type, action, user, stamp) VALUES (NEW.order_no, NEW.trans_type, 1, NEW.created_by, NEW.created_at); END IF;


DROP TRIGGER IF EXISTS `yis_wf_after_dt_insert`;
CREATE TRIGGER `yis_wf_after_dt_insert` AFTER INSERT ON `0_debtor_trans` FOR EACH ROW IF (NEW.reference <> 'auto') THEN INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) VALUES (NEW.type, 55, NEW.trans_no, CURRENT_DATE, CURRENT_DATE, NEW.debtor_no, NEW.dimension_id); END IF
DROP TRIGGER IF EXISTS `yis_wf_after_dt_update`;
CREATE TRIGGER `yis_wf_after_dt_update` AFTER UPDATE ON `0_debtor_trans` FOR EACH ROW IF (NEW.reference <> 'auto') THEN UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.trans_no AND type_id = NEW.type; end if;

CREATE TRIGGER yis_wf_after_wo_insert AFTER INSERT ON 0_workorders
 FOR EACH ROW INSERT INTO 0_wf_case 
(type_id, case_status, trans_no, start_date, created_date, person_id, dimension_id) 
VALUES 
(26, 55, NEW.id, CURRENT_DATE, CURRENT_DATE, NEW.stock_id, NEW.dimension_id);

 
INSERT INTO 0_sys_prefs (name, category, type, length, value) VALUES ('wf_work_order', 'wf.workorder', 'tinyint', 1, '0');

-- All queries deployed on production on 18/06/2017

-- 01072017::Ticket#325
ALTER TABLE `0_purch_orders` ADD `required_by` DATE NOT NULL DEFAULT '0000-00-00' AFTER `ord_date`;