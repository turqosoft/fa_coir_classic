<?php
/*
 *  16092019::Feature#101::v3 Enhancement - Packing & Stuffing

 */

function get_stuffing_order_header($tran_no,$type)
{
    $sql = "SELECT ".TB_PREF."stuffing_order_header.*,location_name,supp_name
				FROM ".TB_PREF."stuffing_order_header," . TB_PREF . "suppliers supp , " . TB_PREF . "locations loc
				WHERE ".TB_PREF."stuffing_order_header.order_no = ".db_escape($tran_no)." AND 
                loc.loc_code= ".TB_PREF."stuffing_order_header.loc_code 
                AND supp.supplier_id= ".TB_PREF."stuffing_order_header.supplier_id AND ".TB_PREF."stuffing_order_header.trans_type = ".db_escape($type);
//     error_log("inside get_stuffing_order_header():::::::::::::::::".$sql);
    $result = db_query($sql, "The order cannot be retrieved");
    return db_fetch($result);
}


function get_stuffing_order_details($order_no=0, $trans_type =0,$id=0)
{
        $sql = "SELECT id, stk_code, unit_price,
     sod.description,
    " . TB_PREF . "stock_category.description AS category_description,
    sod.quantity,soh.trans_type,
    sod.marks,
    sod.package_quantity,
    sod.so_slno ,
    sod.buyer_order_no,
   sod.quantity_stuffed,
    sod.package_quantity_stuffed,sod.remarks,
		  " . TB_PREF . "stock_master.units,
sod.packages,sod.so_id,so.reference,so.delivery_date,so.ord_date,
" . TB_PREF . "stock_master.mb_flag," . TB_PREF . "stock_master.dimension_units,
" . TB_PREF . "stock_master.unit_weight," . TB_PREF . "stock_master.item_size,
" . TB_PREF . "stock_master.item_color," . TB_PREF . "stock_master.item_base
	FROM " . TB_PREF . "stuffing_order_details sod, " . TB_PREF . "stock_master, " . TB_PREF . "stock_category,
" . TB_PREF . "stuffing_order_header soh," . TB_PREF . "sales_orders so
	WHERE sod.stk_code = 
" . TB_PREF . "stock_master.stock_id AND
 " . TB_PREF . "stock_category.category_id = " . TB_PREF . "stock_master.category_id 
AND sod.order_no =soh.order_no AND so.order_no = sod.order_no AND 
	
 sod.order_no =" . db_escape($order_no) . " AND soh.trans_type = " . db_escape($trans_type) ." ORDER BY sod.so_id, sod.so_slno";
    error_log(sprintf(_("YIS::stuffing_order_db.inc::get_stuffing_order_details()::SQL:: %s "), $sql));
    return db_query($sql, "Retreive order Line Items");
}

function get_sales_order_details_id($so_id, $trans_type) {
    
    $sql = "SELECT so.*,sod.* FROM " . TB_PREF . "sales_orders so," . TB_PREF . "sales_order_details sod WHERE so.order_no =sod.order_no
        AND sod.id = " . db_escape($so_id)."  ";
    return db_query($sql, "Retreive order Line Items");
    
}

function get_sales_order_stuffing($trans_no)
{
    $sql = "SELECT DISTINCT ".TB_PREF."stuffing_order_header.*,
		loc.location_name as location_name
		FROM ".TB_PREF."stuffing_order_header, ".TB_PREF."locations loc
		WHERE order_no=".db_escape($trans_no)."
		AND loc.loc_code = ".TB_PREF."stuffing_order_header.loc_code";
    
//     error_log(sprintf(_("YIS::receive_loc_transfer_db.inc::get_send_location()::SQL# :: %s "), $sql));
    $result = db_query($sql, "Stuffing Order could not be retrieved");
    return db_fetch($result);
}
function get_stuffing_order_no($id)
{
    $sql = "SELECT sod.* FROM " . TB_PREF . "stuffing_order_details sod WHERE 
        sod.id = " . db_escape($id) . " ";
//     error_log(sprintf(_("YIS::stuffing_order_db.inc::get_stuffing_order_no()::SQL:: %s "), $sql));
    $result = db_query($sql, "Stuffing Order could not be retrieved");
    return db_fetch($result);
}
function get_stuffed_item_ids ()
{
    $sql = "SELECT id FROM " . TB_PREF . "stuffing_order_details WHERE quantity_stuffed > quantity_inv";
    return db_query($sql, "Could not query so grn items for ids");
}
function get_stuffed_order_items_for_invoice ($id)
{
    
    $sql = "SELECT sod.* ,concat(sod.id,'-',sod.stk_code,'-',sod.description) as line_comments 
    FROM " . TB_PREF . "stuffing_order_details sod ," . TB_PREF . "stock_master sm 
        WHERE sod.stk_code = sm.stock_id AND id = " . db_escape($id) . " ";
    return db_query($sql, "Could not query so grn items for ids");
}

function get_sql_for_stuffing_order_invoice()
{
    $sql = "SELECT ".TB_PREF."stuffing_order_header.*, ".TB_PREF."stuffing_order_details.*
        FROM ".TB_PREF."stuffing_order_header, ".TB_PREF."stuffing_order_details
		WHERE ".TB_PREF."stuffing_order_details.order_no = ".TB_PREF."stuffing_order_header.order_no ";
    
    $data_after = date2sql($_POST['StuffingAfterDate']);
    $date_before = date2sql($_POST['StuffingToDate']);
    
    $sql .= " AND ".TB_PREF."stuffing_order_header.tran_date >= '$data_after'";
    $sql .= " AND ".TB_PREF."stuffing_order_header.tran_date <= '$date_before'";
    
    if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT)
    {
        $sql .= " AND supplier_id = ".db_escape($_POST['supplier_id']);
    }
    if (isset($_POST['OrderNumber']) && strlen($_POST['OrderNumber']) > 0)
    {
        $sql .= " AND order_no = ".db_escape($_POST['OrderNumber']);
    }
    
    
    if (isset($_POST['SelectStockFromList']) && $_POST['SelectStockFromList'] != ALL_TEXT)
    {
        $sql .= " AND stock_id=".db_escape($_POST['SelectStockFromList']);
    }
    $sql .= " ORDER BY  ".TB_PREF."stuffing_order_header.order_no";
    
//     error_log(sprintf(_("!!!!!!!!!!!!YIS::sales_delivery_db.inc::get_sql_for_stuffing_order_invoice()::SQL::: %s"), $sql));
    return $sql;
    
}


function update_stuffed_items_invoice_qty($stuffing_items_id, $inv_qty, $invoice_id = '')
{
    if ($invoice_id != '')
        $invoice_id .= ",";
    $sql = "UPDATE " . TB_PREF . "stuffing_order_details SET quantity_inv = quantity_inv + " . db_escape($inv_qty) . ",invoice_id =  CONCAT(invoice_id, " . db_escape($invoice_id) . ") WHERE id = " . db_escape($stuffing_items_id);
//     error_log(sprintf(_("YIS::custom_stuffing_order_db.inc::update_stuffed_items_invoice_qty()::SQL:: %s "), $sql));
    db_query($sql, "Could not update stuffing item");
}



?>