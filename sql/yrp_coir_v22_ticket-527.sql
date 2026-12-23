--06012018::Ticket#527: Export transactions to Tally XML format

-- Correct UOM abbreviations in YRP to match the acceptable format in Tally
-- Spaces not allowed
-- Abbreviation and name should be different
-- Decimals should be 0 or more

UPDATE 0_item_units SET abbr='ROL' where abbr='ROLL';
UPDATE 0_item_units SET abbr='PC' where abbr='PIECE';
UPDATE 0_item_units SET abbr='BE' where abbr='Bundle';
UPDATE 0_item_units SET abbr='L' where abbr='Ltr';
UPDATE 0_item_units SET abbr='M2' where abbr='Sq. Mtr';
UPDATE 0_item_units SET abbr='M' where abbr='Mtr';
UPDATE 0_item_units SET abbr='FT2' where abbr='Sq. Ft';
UPDATE 0_item_units SET abbr='BAG' where abbr='Bags';
UPDATE 0_item_units SET abbr='CAR' where abbr='CARTON';
UPDATE 0_item_units SET abbr='PAC' where abbr='PKG';
UPDATE 0_item_units SET abbr='BBL' where abbr='BARRELS';
UPDATE 0_item_units SET abbr='Inch' where abbr='IN';

UPDATE 0_sales_order_details SET packages='ROL' where abbr='ROLL';
UPDATE 0_sales_order_details SET packages='PC' where abbr='PIECE';
UPDATE 0_sales_order_details SET packages='BE' where abbr='Bundle';
UPDATE 0_sales_order_details SET packages='L' where abbr='Ltr';
UPDATE 0_sales_order_details SET packages='M2' where abbr='Sq. Mtr';
UPDATE 0_sales_order_details SET packages='M' where abbr='Mtr';
UPDATE 0_sales_order_details SET packages='FT2' where abbr='Sq. Ft';
UPDATE 0_sales_order_details SET packages='BAG' where abbr='Bags';
UPDATE 0_sales_order_details SET packages='CAR' where abbr='CARTON';
UPDATE 0_sales_order_details SET packages='PAC' where abbr='PKG';
UPDATE 0_sales_order_details SET packages='BBL' where abbr='BARRELS';
UPDATE 0_sales_order_details SET packages='Inch' where abbr='IN';

UPDATE 0_stock_category SET dflt_units='ROL' where dflt_units='ROLL';
UPDATE 0_stock_category SET dflt_units='PC' where dflt_units='PIECE';
UPDATE 0_stock_category SET dflt_units='BE' where dflt_units='Bundle';
UPDATE 0_stock_category SET dflt_units='L' where dflt_units='Ltr';
UPDATE 0_stock_category SET dflt_units='M2' where dflt_units='Sq. Mtr';
UPDATE 0_stock_category SET dflt_units='M' where dflt_units='Mtr';
UPDATE 0_stock_category SET dflt_units='FT2' where dflt_units='Sq. Ft';
UPDATE 0_stock_category SET dflt_units='BAG' where dflt_units='Bags';
UPDATE 0_stock_category SET dflt_units='CAR' where dflt_units='CARTON';
UPDATE 0_stock_category SET dflt_units='PAC' where dflt_units='PKG';
UPDATE 0_stock_category SET dflt_units='BBL' where dflt_units='BARRELS';
UPDATE 0_stock_category SET dflt_units='Inch' where dflt_units='IN';

UPDATE 0_stock_category SET dflt_package='ROL' where dflt_package='ROLL';
UPDATE 0_stock_category SET dflt_package='PC' where dflt_package='PIECE';
UPDATE 0_stock_category SET dflt_package='BE' where dflt_package='Bundle';
UPDATE 0_stock_category SET dflt_package='L' where dflt_package='Ltr';
UPDATE 0_stock_category SET dflt_package='M2' where dflt_package='Sq. Mtr';
UPDATE 0_stock_category SET dflt_package='M' where dflt_package='Mtr';
UPDATE 0_stock_category SET dflt_package='FT2' where dflt_package='Sq. Ft';
UPDATE 0_stock_category SET dflt_package='BAG' where dflt_package='Bags';
UPDATE 0_stock_category SET dflt_package='CAR' where dflt_package='CARTON';
UPDATE 0_stock_category SET dflt_package='PAC' where dflt_package='PKG';
UPDATE 0_stock_category SET dflt_package='BBL' where dflt_package='BARRELS';
UPDATE 0_stock_category SET dflt_package='Inch' where dflt_package='IN';

UPDATE 0_stock_master SET units='ROL' where units='ROLL';
UPDATE 0_stock_master SET units='PC' where units='PIECE';
UPDATE 0_stock_master SET units='BE' where units='Bundle';
UPDATE 0_stock_master SET units='L' where units='Ltr';
UPDATE 0_stock_master SET units='M2' where units='Sq. Mtr';
UPDATE 0_stock_master SET units='M' where units='Mtr';
UPDATE 0_stock_master SET units='FT2' where units='Sq. Ft';
UPDATE 0_stock_master SET units='BAG' where units='Bags';
UPDATE 0_stock_master SET units='CAR' where units='CARTON';
UPDATE 0_stock_master SET units='PAC' where units='PKG';
UPDATE 0_stock_master SET units='BBL' where units='BARRELS';
UPDATE 0_stock_master SET units='Inch' where units='IN';

UPDATE 0_stock_master SET packages='ROL' where packages='ROLL';
UPDATE 0_stock_master SET packages='PC' where packages='PIECE';
UPDATE 0_stock_master SET packages='BE' where packages='Bundle';
UPDATE 0_stock_master SET packages='L' where packages='Ltr';
UPDATE 0_stock_master SET packages='M2' where packages='Sq. Mtr';
UPDATE 0_stock_master SET packages='M' where packages='Mtr';
UPDATE 0_stock_master SET packages='FT2' where packages='Sq. Ft';
UPDATE 0_stock_master SET packages='BAG' where packages='Bags';
UPDATE 0_stock_master SET packages='CAR' where packages='CARTON';
UPDATE 0_stock_master SET packages='PAC' where packages='PKG';
UPDATE 0_stock_master SET packages='BBL' where packages='BARRELS';
UPDATE 0_stock_master SET packages='Inch' where packages='IN';


