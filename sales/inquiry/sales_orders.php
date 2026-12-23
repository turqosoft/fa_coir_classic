<?php
/**********************************************************************
    Copyright (C) YIS.
    New::12082017:Ticket#353 - New outstanding sales order inquiry
    07092017::Ticket#397: Associate Work Order with Sales Order
    12112018::Ticket#963: Show (PO/SO) status of a sales order in Sales Order Inquiry
    29042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
***********************************************************************/
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/cart_class.inc");

include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/work_orders_db.inc");

$page_security = 'SA_PURCHASEFORSALES';

set_page_security( @$_POST['order_view_mode'],
	array(	'OutstandingOnly' => 'SA_SALESDELIVERY',
			'InvoiceTemplates' => 'SA_SALESINVOICE'),
	array(	'OutstandingOnly' => 'SA_SALESDELIVERY',
			'InvoiceTemplates' => 'SA_SALESINVOICE')
);

if (get_post('type'))
	$trans_type = $_POST['type'];
elseif (isset($_GET['type']) && $_GET['type'] == ST_SALESQUOTE)
	$trans_type = ST_SALESQUOTE;
else
	$trans_type = ST_SALESORDER;

if ($trans_type == ST_SALESORDER)
{
	if (isset($_GET['OutstandingOnly']) && ($_GET['OutstandingOnly'] == true))
	{
		$_POST['order_view_mode'] = 'OutstandingOnly';
		$_SESSION['page_title'] = _($help_context = "Search Outstanding Sales Orders");
	}
	elseif (isset($_GET['InvoiceTemplates']) && ($_GET['InvoiceTemplates'] == true))
	{
		$_POST['order_view_mode'] = 'InvoiceTemplates';
		$_SESSION['page_title'] = _($help_context = "Search Template for Invoicing");
	}
	elseif (isset($_GET['DeliveryTemplates']) && ($_GET['DeliveryTemplates'] == true))
	{
		$_POST['order_view_mode'] = 'DeliveryTemplates';
		$_SESSION['page_title'] = _($help_context = "Select Template for Delivery");
	}
	elseif (isset($_GET['OrderTemplates']) && ($_GET['OrderTemplates'] == true))
	{
	    $_POST['order_view_mode'] = 'OrderTemplates';
	    $_SESSION['page_title'] = _($help_context = "Select Template for Order");
	}
	elseif (!isset($_POST['order_view_mode']))
	{
		$_POST['order_view_mode'] = false;
		$_SESSION['page_title'] = _($help_context = "Search Outstanding Sales Orders");
	}
}
else
{
	$_POST['order_view_mode'] = "Quotations";
	$_SESSION['page_title'] = _($help_context = "Search All Sales Quotations");
}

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

if (isset($_POST['SelectStockFromList']) && ($_POST['SelectStockFromList'] != "") &&
	($_POST['SelectStockFromList'] != ALL_TEXT))
{
 	$selected_stock_item = $_POST['SelectStockFromList'];
}
else
{
	unset($selected_stock_item);
}
//---------------------------------------------------------------------------------------------
//	Query format functions
//
function check_overdue($row)
{
	global $trans_type;
	if ($trans_type == ST_SALESQUOTE)
		return (date1_greater_date2(Today(), sql2date($row['delivery_date'])));
	else
		return ($row['type'] == 0
			&& date1_greater_date2(Today(), sql2date($row['ord_date']))
			&& ($row['TotDelivered'] < $row['TotQuantity']));
}

function view_link($dummy, $order_no)
{
	global $trans_type;
	return  get_customer_trans_min_view_str($trans_type, $order_no);
}

function wf_status($row)
{
    global $trans_type;
    return get_wf_status($trans_type, $row["order_no"]);
}
//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
function batch_po_link($row)
{
    //Get the total number of line items in this sales order
    $so_item_count = get_sales_orders_item_count($row['order_no'], ST_SALESORDER);
    $order_qty = $so_item_count['ordercount'];
    $delivery_qty = $so_item_count['deliverycount'];
    if ($order_qty - $delivery_qty == 0) return _("Completed");
    
    if (wf_is_approved(ST_SALESORDER, $row["order_no"])) {
        return pager_link( _("Batch Purchase Order"),
                    "/sales/prepare_for_batch_order.php?SalesOrder=" .$row['order_no'], ICON_DOC);
    } else {
        return 'PA';
    }
}
//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
function batch_wo_link($row)
{
    global $trans_type;
    
    //Get the total number of line items in this sales order
    $so_item_count = get_sales_orders_item_count($row['order_no'], ST_SALESORDER);
    $order_qty = $so_item_count['ordercount'];
    $delivery_qty = $so_item_count['deliverycount'];
    if ($order_qty - $delivery_qty == 0) return _("Completed");
    
    if (wf_is_approved($trans_type, $row["order_no"])) {
      return pager_link( _("Batch Work Order"),
                "/manufacturing/batch_work_order_entry.php?SalesOrder=" .$row['order_no'], ICON_DOC);
    } else {
        return 'PA';
    }
}

function order_link($row)
{
    global $trans_type;
    if (wf_is_approved($trans_type, $row["order_no"])) {
      return pager_link( _("Sales Order"),
    	"/sales/sales_order_entry.php?NewQuoteToSalesOrder=" .$row['order_no'], ICON_DOC);
    } else {
        return 'PA';
    }
}

function reference($row)
{
    return $row['reference'];
}

$show_dates = !in_array($_POST['order_view_mode'], array('OutstandingOnly', 'InvoiceTemplates', 'DeliveryTemplates'));
//---------------------------------------------------------------------------------------------
//	Order range form
//
if (get_post('_OrderNumber_changed') || get_post('_OrderReference_changed')) // enable/disable selection controls
{
	$disable = get_post('OrderNumber') !== '' || get_post('OrderReference') !== '';

  	if ($show_dates) {
			$Ajax->addDisable(true, 'OrdersAfterDate', $disable);
			$Ajax->addDisable(true, 'OrdersToDate', $disable);
	}

	$Ajax->activate('orders_tbl');
}

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'OrderNumber', '',null, '', true);
ref_cells(_("Ref"), 'OrderReference', '',null, '', true);
if ($show_dates)
{
  	//date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
  	//YIS::17032015::Show less 6 months
  	date_cells(_("from:"), 'OrdersAfterDate', '', null, -180);
  	date_cells(_("to:"), 'OrdersToDate', '', null, 1);
}
locations_list_cells(_("Location:"), 'StockLocation', null, true, true);

if($show_dates) {
	end_row();
	end_table();

	start_table(TABLESTYLE_NOBORDER);
	start_row();
}
stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true, true);
//Comment::Rosh::Add::04012014
if (list_updated('SelectStockFromList'))
	$Ajax->activate('_page_body');

$item_result = get_item(get_post('SelectStockFromList'));
$category_description = $item_result['category_description'];
if ($category_description != '')
	label_cell("Category : " . $category_description);

text_cells(_("Project: "), 'dimension');

if ($trans_type == ST_SALESQUOTE)
	check_cells(_("Show All:"), 'show_all');

submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');
hidden('order_view_mode', $_POST['order_view_mode']);
hidden('type', $trans_type);

end_row();
end_table(1);

function project($row)
{
    //return $row["dimension_id"];
    $dimension_string = get_dimension_string($row["dimension_id"]);
    if ($dimension_string)
        return $dimension_string;
    else 
        return "NIL";
}

function posostatus($row)
{
    //Check if any service order or purchase order is associated with this sales order
    $result = get_po_for_sales_order($row["order_no"]);
    if (db_num_rows($result) > 0)
    {
        return "In Progress";
    }
    $result = get_so_details_against_sales_order($row["order_no"]);
    if (db_num_rows($result) > 0)
    {
        return "In Progress";
    }
    //Check if any work order is associated with this sales order
    $result = get_wo_details_for_sales_order($row["order_no"]);
    if (db_num_rows($result) > 0)
    {
        return "In Progress";
    }
    return "Pending";
}

function ord_date($row)
{
    return $row['ord_date'];
}

function required_by($row)
{
    return $row['delivery_date'];
}
function onorder($row)
{
    global $trans_type;
    $sales_cart = new Cart($trans_type, $row["order_no"]);
    return number_format($sales_cart->get_item_count(), 2);
}
function delivered($row)
{
    global $trans_type;
    $sales_cart = new Cart($trans_type, $row["order_no"]);
    return number_format($sales_cart->get_dispatch_item_count(), 2);
}

//29042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
function progress($row)
{
    //Get the total number of line items in this sales order
    $so_item_count = get_sales_orders_item_count($row['order_no'], ST_SALESORDER);
    $order_qty = $so_item_count['ordercount'];
    $delivery_qty = $so_item_count['deliverycount'];
    if ($order_qty - $delivery_qty == 0) return _("Shipped");
    return $delivery_qty > 0 ? round(($delivery_qty * 100) / $order_qty) . "%" : "0%";
}


$order_view_mode = "OutstandingOnly";

//---------------------------------------------------------------------------------------------
//	Orders inquiry table
//
$sql = get_sql_for_sales_orders_view($selected_customer, $trans_type, $_POST['OrderNumber'], $order_view_mode,
        @$selected_stock_item, @$_POST['OrdersAfterDate'], @$_POST['OrdersToDate'], @$_POST['OrderReference'], $_POST['StockLocation'], $_POST['customer_id'], $_POST['dimension']);

if ($trans_type == ST_SALESORDER)
	$cols = array(
		_("Order #") => array('fun'=>'view_link', 'ord' => ''),
	        _("Reference") => array('fun'=>'reference'),
	        _("Order Date") => array('fun'=>'ord_date', 'type' =>  'date', 'ord' => ''),
	        _("Required By") => array('fun'=>'required_by', 'type' =>  'date', 'ord' => ''),
	        _("Project") =>array('fun'=>'project'),
	        _("PO/SO Status") =>array('fun'=>'posostatus'),
	        _("Qty. On Order") =>array('fun'=>'onorder', 'align' =>  'right'),
	        _("Qty. Delivered") =>array('fun'=>'delivered', 'align' =>  'right')
	);

	array_append($cols, array(
	        _("PO/SO") =>array('insert'=>true, 'fun'=>'batch_po_link'),
	        _("WO") =>array('insert'=>true, 'fun'=>'batch_wo_link')
	));
//29042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
	array_append($cols, array(
	    _("Status") =>array('insert'=>true, 'fun'=>'progress')
	));
	
	
// 	if ($trans_type == ST_SALESORDER && $_POST['order_view_mode'] == 'OutstandingOnly') {
// 	   array_append($cols, array(
// 	   array('insert'=>true, 'fun'=>'dispatch_link'),
// 	   array('insert'=>true, 'fun'=>'batch_wo_link')
//     ));
//     }

//array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));

$table =& new_db_pager('orders_tbl', $sql, $cols);
//$table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "80%";

display_db_pager($table);
submit_center('Update', _("Update"), true, '', null);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}
?>
