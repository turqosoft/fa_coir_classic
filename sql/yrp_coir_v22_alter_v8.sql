-- 27032017::Ticket#222-Workflow Implementation
CREATE TRIGGER `yis_wf_after_grnbatch_insert` AFTER INSERT ON `0_grn_batch` 
FOR EACH ROW 
INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date) 
VALUES (25, 55, NEW.id, CURRENT_DATE, CURRENT_DATE);

CREATE TRIGGER `yis_wf_after_po_update` AFTER UPDATE ON `0_purch_orders` 
FOR EACH ROW 
UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.order_no AND type_id = 18;

CREATE TRIGGER `yis_wf_after_grnbatch_update` AFTER UPDATE ON `0_grn_batch` 
FOR EACH ROW 
UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.id AND type_id = 25;

CREATE TRIGGER `yis_wf_after_st_update` AFTER UPDATE ON `0_supp_trans` 
FOR EACH ROW 
UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.trans_no AND type_id = NEW.type;

CREATE TRIGGER `yis_wf_after_dt_update` AFTER UPDATE ON `0_debtor_trans` 
FOR EACH ROW 
UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.trans_no AND type_id = NEW.type;

-- All triggers updated in UAT & Prod on 18/04/2017

-- Ticket#254
CREATE TABLE 0_checklist_master ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`checklist_item` VARCHAR(60) NOT NULL , 
`checklist_description` VARCHAR(200) NOT NULL , 
`inactive` TINYINT(1) NOT NULL DEFAULT '0' , 
`created_by` SMALLINT(6) NOT NULL DEFAULT '0', 
`created_at` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' , 
`updated_by` SMALLINT(6) NOT NULL DEFAULT '0', 
`updated_at` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' , 
PRIMARY KEY (`id`)) ENGINE = InnoDB;

CREATE TABLE 0_checklist_status ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`status_item` VARCHAR(60) NOT NULL , 
`status_item_description` VARCHAR(200) NOT NULL , 
`inactive` TINYINT(1) NOT NULL DEFAULT '0' , 
`created_by` SMALLINT(6) NOT NULL DEFAULT '0', 
`created_at` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' , 
`updated_by` SMALLINT(6) NOT NULL DEFAULT '0', 
`updated_at` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' , 
PRIMARY KEY (`id`)) ENGINE = InnoDB;

CREATE TABLE 0_dim_checklist ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`dimension_id` INT(11) NOT NULL,
`checklist_id` INT(11) NOT NULL,
`checklist_status_id` INT(11) NOT NULL,
`checklist_memo` tinytext NULL ,
`checklist_owner` SMALLINT(6) NOT NULL, 
`created_by` SMALLINT(6) NOT NULL DEFAULT '0', 
`created_at` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' , 
`updated_by` SMALLINT(6) NOT NULL DEFAULT '0', 
`updated_at` DATETIME NOT NULL DEFAULT '0000-00-00 00:00:00' , 
PRIMARY KEY (`id`)) ENGINE = InnoDB;

-- All above table list updated in UAT & PROD on 19/04/2017

ALTER TABLE `0_dim_checklist` 
ADD `start_date` DATE NOT NULL DEFAULT '0000-00-00' AFTER `checklist_owner`, 
ADD `due_date` DATE NOT NULL DEFAULT '0000-00-00' AFTER `start_date`;

-- All above table list updated in UAT & PROD on 23/04/2017

-- 16052017::Ticket#273-Service Order Summary Report - Items getting overlapped when comments are long
ALTER TABLE `0_service_order_details` CHANGE `comments` `comments` LONGTEXT CHARACTER SET latin1 COLLATE latin1_swedish_ci NULL DEFAULT NULL;

-- All above table changes updated in UAT & PROD on 16/05/2017

-- 26052017::Ticket#281-Associate Service order to Workflow approval
INSERT INTO 0_sys_prefs (name, category, type, length, value) VALUES ('wf_service_order', 'wf.serviceorder', 'tinyint', '1', NULL);
CREATE TRIGGER yis_wf_after_seo_update AFTER UPDATE ON 0_service_orders FOR EACH ROW UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.order_no AND type_id = 47;
CREATE TRIGGER yis_wf_after_seo_insert AFTER INSERT ON 0_service_orders FOR EACH ROW INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date) VALUES (47, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE);

-- Insert old service orders into workflow table to be available for approvl (Not required to be executed for the first time)
INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date) 
SELECT 47, 55, order_no, ord_date, ord_date
FROM 0_service_orders
ORDER BY order_no;

-- All above table changes updated in UAT & PROD on 26/05/2017




