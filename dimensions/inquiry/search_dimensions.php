<?php
/**********************************************************************
    Copyright (C) YIS
    17022017::Ticket#176 - Changed Dimensions to Projects
    12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    02102017::Ticket#437: Project Inquiry - Show correct progress %
***********************************************************************/
$page_security = 'SA_DIMTRANSVIEW';
$path_to_root="../..";

include($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/work_orders_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();

if (isset($_GET['outstanding_only']) && $_GET['outstanding_only'])
{
	$outstanding_only = 1;
	page(_($help_context = "Search Outstanding Projects"), false, false, "", $js);
}
else
{
	$outstanding_only = 0;
	page(_($help_context = "Search Projects"), false, false, "", $js);
}
//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchOrders'))
{
	$Ajax->activate('dim_table');
} elseif (get_post('_OrderNumber_changed'))
{
	$disable = get_post('OrderNumber') !== '';

	$Ajax->addDisable(true, 'FromDate', $disable);
	$Ajax->addDisable(true, 'ToDate', $disable);
	$Ajax->addDisable(true, 'type_', $disable);
	$Ajax->addDisable(true, 'OverdueOnly', $disable);
	$Ajax->addDisable(true, 'OpenOnly', $disable);

	if ($disable) {
//		$Ajax->addFocus(true, 'OrderNumber');
		set_focus('OrderNumber');
	} else
		set_focus('type_');

	$Ajax->activate('dim_table');
}

//--------------------------------------------------------------------------------------

if (isset($_GET["stock_id"]))
	$_POST['SelectedStockItem'] = $_GET["stock_id"];

//--------------------------------------------------------------------------------------

start_form(false, false, $_SERVER['PHP_SELF'] ."?outstanding_only=$outstanding_only");

start_table(TABLESTYLE_NOBORDER);
start_row();

ref_cells(_("Reference:"), 'OrderNumber', '',null, '', true);

text_cells(_("Project Name: "), 'dimension');

number_list_cells(_("Type"), 'type_', null, 1, 2, _("All"));
date_cells(_("From:"), 'FromDate', '', null, 0, 0, -5);
date_cells(_("To:"), 'ToDate');

check_cells( _("Only Overdue:"), 'OverdueOnly', null);

if (!$outstanding_only)
{
   	check_cells( _("Only Open:"), 'OpenOnly', null);
}
else
	$_POST['OpenOnly'] = 1;

submit_cells('SearchOrders', _("Search"), '', '', 'default');

end_row();
end_table();

$dim = get_company_pref('use_dimension');

function view_link($row) 
{
	return get_dimensions_trans_view_str(ST_DIMENSION, $row["id"]);
}

function progress($row)
{
    //return get_dimensions_trans_view_str(ST_DIMENSION, $row["id"]);
    error_log(sprintf(_("YIS::search_dimensions.php::progress()::Project ID:: %s "), $row['id']));
    $net_qty = 0;
    $net_qty_qoh = 0;
    
    $received_quantity = 0;
    $received_po_quantity = 0;
    $received_so_quantity = 0;
    $received_wo_quantity = 0;
    $received_net_quantity = 0;
    //TBD - Build a logic to calculate the progress %
    //Get the list of sales orders associated with the project
    $sales_orders = get_sales_orders_view_by_project($row['id'], ST_SALESORDER);
    //Loop through each sales order and get the sales order details associated with the order
    while ($order=db_fetch($sales_orders)) {
        $order_no = $order["order_no"];
        error_log(sprintf(_("YIS::search_dimensions.php::progress()::Order:: %s "), $order_no));
        //Get the sales order details for this order
        $sales_order_details = get_sales_order_details($order_no, ST_SALESORDER);
        //Loop through the details and get the details about each line item
        while ($order_item=db_fetch($sales_order_details)) {
            $received_wo_quantity = 0; $received_so_quantity = 0; $received_po_quantity = 0;
            $stock_id = $order_item["stk_code"];
            $order_qty = $order_item["quantity"];
            $order_pkg_qty = $order_item["package_quantity"];
            $total_qty = $order_item["package_quantity"] != 0 ? $order_item["package_quantity"] * $order_item["quantity"] : $order_item["quantity"];
            error_log(sprintf(_("YIS::search_dimensions.php::progress()::Line Item:: %s , Qty: %s, Pkg Qty: %s, Total Qty: %s"), $stock_id, $order_qty, $order_pkg_qty,$total_qty));
            $net_qty += $total_qty;

             //Get the purchase order details associated with the project & find out the quantity received for each item in the sales order
            $line_details = get_purchase_order_details_by_dimension($row['id'], $order_item["stk_code"]);
            if (db_num_rows($line_details) > 0)
            {
                $line_value = db_fetch($line_details);
                $received_po_quantity+= $line_value['received_quantity'];
            }
            error_log(sprintf(_("YIS::search_dimensions.php::progress()::PO Received Qty for Item Code %s :: %s "), $order_item["stk_code"], $line_value['received_quantity']));
            
            $line_details = get_service_order_details_by_dimension($row['id'], $order_item["stk_code"]);
            if (db_num_rows($line_details) > 0)
            {
                $line_value = db_fetch($line_details);
                $received_so_quantity+= $line_value['received_quantity'];
            }
            error_log(sprintf(_("YIS::search_dimensions.php::progress()::SO Received Qty for Item Code %s :: %s "), $order_item["stk_code"], $line_value['received_quantity']));
            
            $line_details = get_work_order_details_by_dimension($row['id'], $order_item["stk_code"]);
            if (db_num_rows($line_details) > 0)
            {
                $line_value = db_fetch($line_details);
                $received_wo_quantity += $line_value['produced_quantity'];
            }
            
            $received_net_quantity += $received_wo_quantity + $received_so_quantity + $received_po_quantity;
            error_log(sprintf(_("YIS::search_dimensions.php::progress()::WO Produced Qty for Item Code %s :: %s "), $order_item["stk_code"], $line_value['produced_quantity']));
        }
        error_log(sprintf(_("YIS::search_dimensions.php::progress()::@@@@:: %s "), "@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@"));
        error_log(sprintf(_("YIS::search_dimensions.php::progress()::Exiting LOOP Received Net Qty:: %s "), $received_net_quantity));
        error_log(sprintf(_("YIS::search_dimensions.php::progress()::@@@@:: %s "), "@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@@"));
    }
    
    error_log(sprintf(_("YIS::search_dimensions.php::progress()::Order:: %s "), "****************************************************************"));
    $progress = ($received_net_quantity * 100) / $net_qty;
    error_log(sprintf(_("YIS::search_dimensions.php::progress()::Received Qty:: %s "), $received_net_quantity));
    error_log(sprintf(_("YIS::search_dimensions.php::progress()::Required Qty:: %s "), $net_qty));
    error_log(sprintf(_("YIS::search_dimensions.php::progress()::Progress:: %s "), round($progress)));
    error_log(sprintf(_("YIS::search_dimensions.php::progress()::Order:: %s "), "****************************************************************"));
    
    return round($progress) . "%";
}


function sum_dimension($row) 
{
	return get_dimension_balance($row['id'], $_POST['FromDate'], $_POST['ToDate']); 
}

function is_closed($row)
{
	return $row['closed'] ? _('Yes') : _('No');
}

function is_overdue($row)
{
	return date_diff2(Today(), sql2date($row["due_date"]), "d") > 0;
}

function edit_link($row)
{
	//return $row["closed"] ?  '' :
	//	pager_link(_("Edit"),
	//		"/dimensions/dimension_entry.php?trans_no=" . $row["id"], ICON_EDIT);
	return pager_link(_("Edit"),
			"/dimensions/dimension_entry.php?trans_no=" . $row["id"], ICON_EDIT);
}

function details_link($row)
{
    return pager_link( _("View Details"),
            "/dimensions/dimension_details.php?trans_no=" . $row["id"], ICON_VIEW);
}


$sql = get_sql_for_search_dimensions($dim);

$cols = array(
        _("#") => array('fun'=>'view_link', 'ord'=>'asc'), 
	_("Reference"), 
	_("Name"), 
	_("Type"), 
	_("Date") =>'date',
	_("Due Date") => array('name'=>'due_date', 'type'=>'date', 'ord'=>'asc'), 
    _("Progress") => array('fun'=>'progress'),
	_("Closed") => array('fun'=>'is_closed'),
	_("Balance") => array('type'=>'amount', 'insert'=>true, 'fun'=>'sum_dimension'),
	array('insert'=>true, 'fun'=>'edit_link'),
        array('insert'=>true, 'fun'=>'details_link')
);

if ($outstanding_only) {
	$cols[_("Closed")] = 'skip';
}

$table =& new_db_pager('dim_tbl', $sql, $cols);
$table->set_marker('is_overdue', _("Marked dimensions are overdue."));

$table->width = "80%";

display_db_pager($table);

end_form();
end_page();

?>
