<?php
/**********************************************************************
 NEW::25092018::Ticket#869: Handle supplier stock v2
 ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Supplier Material Transactions"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchTrans')) 
{
	$Ajax->activate('details');
} elseif (get_post('_order_number_changed')) 
{
	$disable = get_post('order_number') !== '';

	$Ajax->addDisable(true, 'ReturnsAfterDate', $disable);
	$Ajax->addDisable(true, 'ReturnsToDate', $disable);

	if ($disable) {
		$Ajax->addFocus(true, 'order_number');
	} else
		$Ajax->addFocus(true, 'ReturnsAfterDate');

	$Ajax->activate('orders_tbl');
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
date_cells(_("from:"), 'ReturnsAfterDate', '', null, -1);
date_cells(_("to:"), 'ReturnsToDate');

supplier_list_cells(_("Supplier:"), 'supplier_id', null, false);

//stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

submit_cells('SearchTrans', _("Search"),'',_('Search Transactions'), 'default');
end_row();
end_table(1);

div_start('details');
//---------------------------------------------------------------------------------------------
// SERVICE ORDER RECEIPTS
//---------------------------------------------------------------------------------------------
$sql = get_sql_for_so_grn_items();
$result = db_query($sql);
display_heading(_("Service Order Receipts"));
start_table(TABLESTYLE);
$th = array(_("Ord#"), _("Order Ref."), _("Trans#"), _("Date"),
        _("Service"), _("Pass"), _("Item"), _("Quantity"), _("Weight(Kg)"));
table_header($th);
$qty_total = $wht_total = $k = 0; //row colour counter
while ($myrow = db_fetch($result))
{
//     if ($_POST['supplier_id'] != $myrow['supplier_id']
//             || $_POST['ReturnsAfterDate'] > $myrow['delivery_date']
//             || $_POST['ReturnsToDate'] < $myrow['delivery_date'])
//         continue;
     
    //Check if the product is a service if so ignore
    $item = get_item($myrow['item_code']);
    $item_type = $item['mb_flag'];
    if ($_POST['supplier_id'] == $myrow['supplier_id'] && $item_type != 'D'
            && $myrow['delivery_date'] > date2sql($_POST['ReturnsAfterDate'])
            && $myrow['delivery_date'] < date2sql($_POST['ReturnsToDate']))
    {
        alt_table_row_color($k);
        label_cell(get_trans_view_str(ST_SERVICEORDER, $myrow["service_order_no"]));
        label_cell($myrow['soref']);
        label_cell($myrow['sales_ref']);
        label_cell(sql2date($myrow['delivery_date']));
//         label_cell($myrow['supp_name']);
        label_cell($myrow['service_item_description']);
        label_cell($myrow['grnref']);
        label_cell($myrow['description']);
        label_cell($myrow['qty_recd']);
        label_cell($myrow['unit_weight_received']);
        //label_cell($myrow['comments']);
        $qty_total += $myrow['qty_recd'];
        $wht_total += $myrow['unit_weight_received'];
    }
}
end_table();
start_table(TABLESTYLE_NOBORDER);
start_row();
label_cell(_("Total Quantity:") . $qty_total);
label_cell(_("Total Weight:") . $wht_total);
end_row();
end_table(1);


//---------------------------------------------------------------------------------------------
// SERVICE ORDER RECEIPT RETURNS
//---------------------------------------------------------------------------------------------
$sql = get_sql_for_so_return();
$result = db_query($sql);
display_heading(_("Service Order Returns"));
start_table(TABLESTYLE);
$th = array(_("Ord#"), _("Order Ref."), _("Trans#"), _("Date"),
        _("Reason"), _("Pass"), _("Item"), _("Quantity"), _("Weight(Kg)"));
table_header($th);
$qty_total = $wht_total = $k = 0; //row colour counter
while ($myrow = db_fetch($result))
{
    alt_table_row_color($k);
    label_cell(get_trans_view_str(ST_SERVICEORDER, $myrow["order_no"]));
    label_cell($myrow['so_ref']);
    label_cell($myrow['prid']);
    label_cell(sql2date($myrow['return_date']));
//     label_cell(get_supplier_name($myrow['supplier_id']));
    global $return_reasons_array;
    label_cell($return_reasons_array[$myrow['reason_code']]);
    label_cell(get_trans_view_str(ST_SORECEIVE, $myrow["grn_id"]));
    $item = get_item($myrow['item_code']);
    label_cell("(".$myrow['item_code'].")".$item['description']);
    label_cell($myrow['quantity'] . " " . $item['units']);
    label_cell($myrow['weight']);
    //label_cell($myrow['return_notes']);
    $qty_total += $myrow['quantity'];
    $wht_total += $myrow['weight'];
}
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
label_cell(_("Total Quantity:") . $qty_total);
label_cell(_("Total Weight:") . $wht_total);
end_row();
end_table(1);

//---------------------------------------------------------------------------------------------
// SERVICE ORDER DELIVERIES
//---------------------------------------------------------------------------------------------
$sql = get_sql_for_service_order_delivery_items($_POST['ReturnsAfterDate'], 
        $_POST['ReturnsToDate'], $_POST['supplier_id']);
$result = db_query($sql);
display_heading(_("Service Order Material Deliveries & Returns"));
start_table(TABLESTYLE);
$th = array(_("Ord#"), _("Order Ref."), _("Trans#"), _("Date"),
        _("Reason"), _("Pass"), _("Item"), _("Qty. In"), _("Qty. Out"), _("UOM"), _("Weight(Kg)"));
table_header($th);
$qty_total = $wht_total = $k = 0; //row colour counter
while ($myrow = db_fetch($result))
{
    alt_table_row_color($k);
    label_cell(get_trans_view_str(ST_SERVICEORDER, $myrow["order_no"]));
    label_cell($myrow['reference']);
    label_cell('Sales order');
    //label_cell($myrow['prid']);
    label_cell(sql2date($myrow['date_delivered']));
//     label_cell(get_supplier_name($_POST['supplier_id']));//??
//     global $return_reasons_array;
//     label_cell($return_reasons_array[$myrow['reason_code']]);

    label_cell($myrow['qty_delivered'] > 0 ? "Delivery" : "Return");
    label_cell($myrow['delivery_id']);
    
    //label_cell(get_trans_view_str(ST_SORECEIVE, $myrow["grn_id"]));
    $item = get_item($myrow['stock_id']);
    label_cell("(".$myrow['stock_id'].")".$item['description']);
    label_cell($myrow['qty_delivered'] > 0 ? $myrow['qty_delivered'] : '');
    label_cell($myrow['qty_delivered'] > 0 ? '' : abs($myrow['qty_delivered']));
    label_cell($item['units']);
    
    label_cell($myrow['weight_delivered']);
    //label_cell($myrow['return_notes']);
    $qty_total += $myrow['qty_delivered'];
    $wht_total += $myrow['weight_delivered'];
}
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
label_cell(_("Total Quantity:") . $qty_total);
label_cell(_("Total Weight:") . $wht_total);
end_row();
end_table(1);

//---------------------------------------------------------------------------------------------
// SERVICE ORDER DELIVERIES SUMMARY
//---------------------------------------------------------------------------------------------
$sql = get_sql_for_service_order_delivery_items_summary($_POST['ReturnsAfterDate'],
        $_POST['ReturnsToDate'], $_POST['supplier_id']);
$result = db_query($sql);
display_heading(_("Service Order Material Deliveries & Returns Summary"));
start_table(TABLESTYLE);
$th = array(_("Item"), _("Quantity"), _("UOM"), _("Weight(Kg)"));
table_header($th);
$qty_total = $wht_total = $k = 0; //row colour counter
while ($myrow = db_fetch($result))
{
    alt_table_row_color($k);
    $item = get_item($myrow['stock_id']);
    label_cell("(".$myrow['stock_id'].")".$item['description']);
    qty_cell($myrow['qty']);
    //label_cell($myrow['qty']);
    label_cell($item['units']);
    
    label_cell($myrow['wht']);
    $qty_total += $myrow['qty'];
    $wht_total += $myrow['wht'];
}
end_table();

div_end();

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}	