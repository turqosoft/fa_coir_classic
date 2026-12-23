<?php
/**********************************************************************
    Copyright (C) YIS.
    NEW::02102017::Ticket#428:Split sales delivery into 2 steps - Stuffing + Delivery - Stuffing Inquiry
***********************************************************************/
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/cart_class.inc");

$page_security = 'SA_SALESSTUFFING';

if (isset($_GET['type']) && $_GET['type'] == ST_STUFFING)
    $trans_type = ST_STUFFING;


$_SESSION['page_title'] = _($help_context = "Stuffings");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 600);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page($_SESSION['page_title'], false, false, "", $js);
}

$selected_customer = -1;

//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("Order#:"), 'OrderNumber', '',null, '', true);
ref_cells(_("Order Ref"), 'OrderReference', '',null, '', true);

date_cells(_("Stuffing from:"), 'StuffingAfterDate', '', null, -180);
date_cells(_("to:"), 'StuffingToDate', '', null, 1);

locations_list_cells(_("At Location:"), 'StockLocation', null, true, true);

	end_row();
	end_table();

	start_table(TABLESTYLE_NOBORDER);
	start_row();
    stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true, true);

    $item_result = get_item(get_post('SelectStockFromList'));
    $category_description = $item_result['category_description'];
    if ($category_description != '')
	   label_cell("Category : " . $category_description);


submit_cells('SearchStuffing', _("Search"),'',_('Select documents'), 'default');

end_row();
end_table(1);

//	Query format functions
//
function view_link($row)
{
    global $trans_type;
    return  get_customer_trans_min_view_str(ST_SALESORDER, $row['order_']);
}
function order_reference($row)
{
    return $row['orderref'];
}

function stuffing_id($row)
{
    return $row['stuffing_id'];
}
function stuffing_reference($row)
{
    return $row['reference'];
}
function stuffing_date($row)
{
    return $row['tran_date'];
}
function location($row)
{
    return $row['loc_code'];
}
function stock_id($row)
{
    return $row['stock_id'];
}
function description($row)
{
    return $row['description'];
}
function package_quantity_stuffed($row)
{
    return $row['package_quantity_stuffed'];
}
function packages($row)
{
    return $row['packages'];
}
function quantity_stuffed($row)
{
    return $row['quantity_stuffed'];
}
function units($row)
{
    return $row['units'];
}
function total_quantity($row)
{
    return ($row['package_quantity_stuffed'] > 0 ? $row['package_quantity_stuffed'] * $row['quantity_stuffed'] : $row['quantity_stuffed']);
}


//---------------------------------------------------------------------------------------------
//	Stuffing inquiry table
//
$sql = get_sql_for_stuffing();

	$cols = array(
		_("Order #") => array('fun'=>'view_link', 'ord' => ''),
	        _("Order Reference") => array('fun'=>'order_reference'),
	        _("Stuffing #") => array('fun'=>'stuffing_id', 'ord' => ''),
	        _("Stuffing Reference") => array('fun'=>'stuffing_reference'),
	        _("Date") => array('fun'=>'stuffing_date', 'type' =>  'date', 'ord' => ''),
	        _("Location") =>array('fun'=>'location'),
	        _("Item Code") =>array('fun'=>'stock_id'),
	        _("Item") =>array('fun'=>'description'),
	        _("Pkg. Qty") =>array('fun'=>'package_quantity_stuffed'),
	        _("Pkg. Unit") =>array('fun'=>'packages'),
	        _("Qty") =>array('fun'=>'quantity_stuffed'),
	        _("Unit") =>array('fun'=>'units'),
	        _("Total Qty") =>array('fun'=>'total_quantity'),
	);


//array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));

$table =& new_db_pager('orders_tbl', $sql, $cols);
//$table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "80%";

display_db_pager($table);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}
?>
