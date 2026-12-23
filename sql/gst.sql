INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1212', 'Purchase SGST 2.5', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1213', 'Purchase SGST 6', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1214', 'Purchase SGST 9', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1215', 'Purchase SGST 14', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1216', 'Purchase CGST 2.5', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1217', 'Purchase CGST 6', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1218', 'Purchase CGST 9', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1219', 'Purchase CGST 14', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1220', 'Purchase IGST 5', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1221', 'Purchase IGST 12', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1222', 'Purchase IGST 18', 2);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('1223', 'Purchase IGST 28', 2);

INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2152', 'Sales SGST 2.5', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2153', 'Sales SGST 6', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2154', 'Sales SGST 9', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2155', 'Sales SGST 14', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2156', 'Sales CGST 2.5', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2157', 'Sales CGST 6', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2158', 'Sales CGST 9', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2159', 'Sales CGST 14', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2160', 'Sales IGST 5', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2161', 'Sales IGST 12', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2162', 'Sales IGST 18', 4);
INSERT INTO 0_chart_master (account_code, account_name, account_type) VALUES ('2163', 'Sales IGST 28', 4);


INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('SGST 2.5', '2152', '1212', 2.5);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('CGST 2.5', '2156', '1216', 2.5);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('IGST 5', '2160', '1220', 5);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('SGST 6', '2153', '1213', 6);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('CGST 6', '2157', '1217', 6);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('IGST 12', '2161', '1221', 12);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('SGST 9', '2154', '1214', 9);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('CGST 9', '2158', '1218', 9);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('IGST 18', '2162', '1222', 18);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('SGST 14', '2155', '1215', 14);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('CGST 14', '2159', '1219', 14);
INSERT INTO 0_tax_types (name, sales_gl_code, purchasing_gl_code, rate) VALUES ('IGST 28', '2163', '1223', 28);

INSERT INTO 0_tax_groups (name, tax_shipping) VALUES ('GST', 0);
INSERT INTO 0_tax_groups (name, tax_shipping) VALUES ('IGST', 0);

INSERT INTO 0_item_tax_types (name, exempt) VALUES ('GST 5%',0);
INSERT INTO 0_item_tax_types (name, exempt) VALUES ('GST 12%',0);
INSERT INTO 0_item_tax_types (name, exempt) VALUES ('GST 18%',0);
INSERT INTO 0_item_tax_types (name, exempt) VALUES ('GST 28%',0);

-- Manual actions required
-- ==========================
-- 1. Configuration --> Company Setup --> Tax Groups
-- Select the taxes that are included in each group

-- 2. Configuration --> Company Setup --> Item Tax Types
-- Select which taxes each item tax type is exempt from
