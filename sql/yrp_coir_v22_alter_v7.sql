-- Ticket#244 - Club customer and supplier transaction notes into a single table
-- Drop previos table if exists
DROP TABLE IF EXISTS 0_cust_transaction_notes;
DROP TABLE IF EXISTS 0_supp_transaction_notes;
DROP TABLE IF EXISTS 0_trans_notes;
CREATE TABLE `0_trans_notes` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `trans_type` int(11) NOT NULL,
  `trans_no` int(11) NOT NULL,
  `notes_date` timestamp NOT NULL,
  `created_user_id` int(11) NOT NULL,
  `notes` mediumtext NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

-- TICKET#243
DROP TRIGGER IF EXISTS `yis_wf_after_so_update`;
CREATE TRIGGER `yis_wf_before_so_update` BEFORE UPDATE ON `0_sales_orders` FOR EACH ROW 
INSERT INTO 0_emailer 
(trans_no, type, action, user, stamp) 
VALUES 
(NEW.order_no, NEW.trans_type, 2, NEW.updated_by, NEW.updated_at);

CREATE TRIGGER `yis_wf_after_so_update` AFTER UPDATE ON `0_sales_orders` FOR EACH ROW 
UPDATE 0_wf_case SET case_status = 55 WHERE trans_no = NEW.order_no AND type_id = NEW.trans_type;

-- Updated till here on UAT & PROD on 08042017

-- TICKET#252
ALTER TABLE `0_purch_orders` 
ADD `freight_cost` DOUBLE NOT NULL DEFAULT '0' AFTER `passing_charge`, 
ADD `roundoff` DOUBLE NOT NULL DEFAULT '0' AFTER `freight_cost`;

ALTER TABLE `0_grn_batch` 
ADD `freight_cost` DOUBLE NOT NULL DEFAULT '0' AFTER `passing_charge`, 
ADD `roundoff` DOUBLE NOT NULL DEFAULT '0' AFTER `freight_cost`;

INSERT INTO `0_sys_prefs` (`name`, `category`, `type`, `length`, `value`) VALUES ('roundoff_act', 'glsetup.general', 'varchar', '15', '4450');

ALTER TABLE `0_supp_trans` 
ADD `freight_cost` DOUBLE NOT NULL DEFAULT '0' AFTER `passing_charge`, 
ADD `roundoff` DOUBLE NOT NULL DEFAULT '0' AFTER `freight_cost`;

-- Updated till here on UAT & PROD on 15042017

