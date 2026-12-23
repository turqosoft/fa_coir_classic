--Ticket#333:Show HSN code
INSERT INTO 0_sys_prefs (name, category, type, length, value) VALUES ('hsn_size', 'glsetup.items', 'tinyint', 2, '4');
INSERT INTO 0_sys_prefs (name, category, type, length, value) VALUES ('show_sales_hsn', 'glsetup.sales', 'tinyint', 1, '1');
INSERT INTO 0_sys_prefs (name, category, type, length, value) VALUES ('show_purchase_hsn', 'glsetup.purchase', 'tinyint', 1, '1');
INSERT INTO 0_sys_prefs (name, category, type, length, value) VALUES ('show_service_hsn', 'glsetup. purchase', 'tinyint', 1, '1');

--Ticket#337: Show attached documents for PO in PO inquiry
ALTER TABLE 0_attachments 
CHANGE filetype filetype VARCHAR(200) CHARACTER 
SET latin1 COLLATE latin1_swedish_ci NOT NULL DEFAULT '';

-- Ticket#336: Ability to generate custom document reference number for suppliers
ALTER TABLE `0_sys_types` 
ADD `prefix` VARCHAR(20) NULL AFTER `task_desc`, 
ADD `suffix` VARCHAR(20) NULL AFTER `prefix`;

ALTER TABLE `0_suppliers` 
ADD `next_po_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Purchase Order' AFTER `supp_member_number`, 
ADD `next_grn_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Goods Received Note' AFTER `next_po_ref`, 
ADD `next_inv_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Purchase Invoice' AFTER `next_grn_ref`,
ADD `next_dn_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Debit Note' AFTER `next_inv_ref`,
ADD `next_pmt_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Supplier Payment' AFTER `next_dn_ref`;

ALTER TABLE `0_debtors_master` 
ADD `next_quo_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Quotation' AFTER `cust_member_number`, 
ADD `next_so_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Sales Order' AFTER `next_quo_ref`, 
ADD `next_del_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Sales Delivery' AFTER `next_so_ref`, 
ADD `next_inv_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Sales Invoice' AFTER `next_del_ref`, 
ADD `next_cn_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Credit Note' AFTER `next_inv_ref`, 
ADD `next_rcpt_ref` INT(6) NOT NULL DEFAULT '0' COMMENT 'Receipt' AFTER `next_cn_ref`;