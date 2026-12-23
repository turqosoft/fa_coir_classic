-- Ticket#236 - Emailer - Trigger email on document creation/update

DROP TRIGGER IF EXISTS `yis_wf_after_so_insert`;
CREATE TRIGGER `yis_wf_before_so_insert` BEFORE INSERT ON `0_sales_orders` FOR EACH ROW 
INSERT INTO 0_wf_case (type_id, case_status, trans_no, start_date, created_date) 
VALUES (NEW.trans_type, 55, NEW.order_no, CURRENT_DATE, CURRENT_DATE);

-- action - 0:default, 1-New, 2-Update, 3-Delete
DROP TABLE IF EXISTS `0_emailer`;
CREATE TABLE `0_emailer` ( 
`id` INT(11) NOT NULL AUTO_INCREMENT , 
`trans_no` INT(11) NOT NULL , 
`type` SMALLINT(6) NOT NULL , 
`action` SMALLINT NOT NULL DEFAULT '0',
`user` SMALLINT(6) NOT NULL DEFAULT '0' , 
`stamp` TIMESTAMP NOT NULL , 
`sent` CHAR(1) NOT NULL DEFAULT 'N' , 
`message` TEXT NULL,
PRIMARY KEY (`id`)) 
ENGINE = InnoDB;

DROP TRIGGER IF EXISTS `yis_wf_after_so_insert`;
CREATE TRIGGER `yis_wf_after_so_insert` AFTER INSERT ON `0_sales_orders` FOR EACH ROW 
INSERT INTO 0_emailer
(trans_no, type, action, user, stamp) 
VALUES 
(NEW.order_no, NEW.trans_type, 1, NEW.created_by, NEW.created_at);

DROP TRIGGER IF EXISTS `yis_wf_after_so_update`;
CREATE TRIGGER `yis_wf_after_so_update` AFTER UPDATE ON `0_sales_orders` FOR EACH ROW 
INSERT INTO 0_emailer 
(trans_no, type, action, user, stamp) 
VALUES 
(NEW.order_no, NEW.trans_type, 2, NEW.updated_by, NEW.updated_at);

-- 03042017 - Updated till here in UAT & PROD