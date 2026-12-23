<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Modified::19042016::Order by id
    YIS::Modified::10052016::1.12.1	Ability to print Sales Order as Invoice
    YIS::Modified::17102016::#88 - Ability to add notes to sales & Purchase transactions
    06032017::Show dimensions
    11032017::New link to sales order summary report
    27032017::Ticket#222 - Workflow Implementation
    06042017::Ticket#242 - Print Sales Order in Excel
    18042017::Ticket#258 - Improve approval notification status for transactions
    28042017::Ticket#266 - Print Packing Slip in Excel
    12062017::Ticket#299 - Ability to do wilcard search with Project Name on all inquiry screens
    14062017::Ticket#301 - Handle assortment packages in Sales Orders - New Proforma Invoice with assortment
    19062017::Ticket#309 - Template to sales order
    20062017::Ticket#310 - Print Packing Slip in Excel for assorted orders
    21062017::Ticket#312 - Assorted order report Excel with item list
    22062017::Ticket#313 - Assorted order report PDF with item list
    15072017::Ticket#337 - Show attached documents
    17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
***********************************************************************/
$path_to_root = "../..";

include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/admin/db/attachments_db.inc");

$page_security = 'SA_SALESTRANSVIEW';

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
		$_SESSION['page_title'] = _($help_context = "Search All Sales Orders");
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

if (isset($_GET['selected_customer']))
{
	$selected_customer = $_GET['selected_customer'];
}
elseif (isset($_POST['selected_customer']))
{
	$selected_customer = $_POST['selected_customer'];
}
else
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
	return  get_customer_trans_view_str($trans_type, $order_no);
}

function prt_link($row)
{
	global $trans_type;
	//return print_document_link($row['order_no'], _("Proforma"), true, $trans_type, ICON_PRINT);
	
// 	if (wf_is_approved($trans_type, $row["order_no"]))
// 	    return print_document_link($row['order_no'], _("Print"), true, $trans_type, ICON_PRINT);
//     else
//         return "Pending Approval";

    return print_document_link($row['order_no'], _("Print"), true, $trans_type, ICON_PRINT);
}

//14062017::Ticket#301-Handle assortment packages in Sales Orders - Proforma Invoice with assortment
function prt_assort_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("Print Assorted"), true, $trans_type, ICON_PRINT);
}

//22062017::Ticket#313: Assorted order report PDF with item list
function prt_assort_1_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("Print Assorted 1"), true, $trans_type, ICON_PRINT);
}

//17062017::Ticket#301-Handle assortment packages in Sales Orders - Proforma Invoice XLSwith assortment
function prt_assort_xls_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("Print Assorted Excel"), true, $trans_type, ICON_EXCEL);
}
//21062017::Ticket#312: Assorted order report Excel with item list
function prt_assort_xls_1_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("Print Assorted Excel 1"), true, $trans_type, ICON_EXCEL);
}

function prt_xls_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("Proformaxls"), true, $trans_type, ICON_EXCEL);
}
function prt_xls_link_new($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("Proforma Excel"), true, $trans_type, ICON_EXCEL);
}
function prt_inv_link($row)
{
	global $trans_type;
	return print_document_link($row['order_no'], _("Invoice"), true, $trans_type, ICON_PDF);
}

function prt_ord_summary_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("ProformaSummary"), true, $trans_type, ICON_PDF);
}

function prt_ord_detail_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("ProformaDetail"), true, $trans_type, ICON_PDF);
}

function prt_pack_slip_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("ProformaPackingSlip"), true, $trans_type, ICON_PDF);
}

function prt_assort_pack_slip_xls_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("Proforma Assorted Packing Slip Excel"), true, $trans_type, ICON_EXCEL);
}

function prt_pack_slip_xls_link($row)
{
    global $trans_type;
    return print_document_link($row['order_no'], _("PackingSlip Excel"), true, $trans_type, ICON_EXCEL);
}

//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
function edit_link($row)
{
	if (@$_GET['popup'])
		return '';
	global $trans_type;
	
	//Get the total number of line items in this sales order
	$so_item_count = get_sales_orders_item_count($row['order_no'], ST_SALESORDER);
	$order_qty = $so_item_count['ordercount'];
	$delivery_qty = $so_item_count['deliverycount'];
	if (($order_qty - $delivery_qty == 0) && $row['reference'] != 'auto') return _("NA");
	
	$modify = ($trans_type == ST_SALESORDER ? "ModifyOrderNumber" : "ModifyQuotationNumber");
  return pager_link( _("Edit"),
    "/sales/sales_order_entry.php?$modify=" . $row['order_no'], ICON_EDIT);
}

// function notes_link($row)
// {
//     if (@$_GET['popup'])
//         return '';
//     global $trans_type;
//     $modify = ($trans_type == ST_SALESORDER ? "OrderNumber" : "QuotationNumber");
//     return pager_link( _("Edit"),
//                 "/sales/sales_notes_entry.php?$modify=" . $row['order_no'], ICON_EDIT);
// }

function notes_link($row)
{
    if (@$_GET['popup'])
        return '';
    global $trans_type;
    return pager_link( _("Notes"),
                "/sales/sales_notes_entry.php?transno=" . $row['order_no'] . "&type=" . $trans_type, ICON_EDIT);
}

function wf_status($row)
{
    global $trans_type;
    return get_wf_status($trans_type, $row["order_no"]);
}

function dispatch_link($row)
{
	global $trans_type;
	
	if (wf_is_approved($trans_type, $row["order_no"])) {
    	if ($trans_type == ST_SALESORDER)
      		return pager_link( _("Dispatch"),
    			"/sales/customer_delivery.php?OrderNumber=" .$row['order_no'], ICON_DOC);
    	else
      		return pager_link( _("Sales Order"),
    			"/sales/sales_order_entry.php?OrderNumber=" .$row['order_no'], ICON_DOC);
	} else {
	    return "PA";
	}
}

function invoice_link($row)
{
	global $trans_type;
	if (wf_is_approved($trans_type, $row["order_no"])) {
    	if ($trans_type == ST_SALESORDER)
      		return pager_link( _("Invoice"),
    			"/sales/sales_order_entry.php?NewInvoice=" .$row["order_no"], ICON_DOC);
    	else
    		return '';
	} else {
	    return "PA";
	}
}

function delivery_link($row)
{
    global $trans_type;
    if (wf_is_approved($trans_type, $row["order_no"])) {
      return pager_link( _("Delivery"),
    	"/sales/sales_order_entry.php?NewDelivery=" .$row['order_no'], ICON_DOC);
    } else {
        return "PA";
    }
}

function tmp_order_link($row)
{
    global $trans_type;
    return pager_link( _("Order"),
                "/sales/sales_order_entry.php?NewOrderFromTemplate=" .$row['order_no'], ICON_DOC);
}
//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
function batch_wo_link($row)
{
    global $trans_type;
    
    //Get the total number of line items in this sales order
    $so_item_count = get_sales_orders_item_count($row['order_no'], ST_SALESORDER);
    $order_qty = $so_item_count['ordercount'];
    $delivery_qty = $so_item_count['deliverycount'];
    if ($order_qty - $delivery_qty == 0) return _("NA");
    
    if (wf_is_approved($trans_type, $row["order_no"])) {
      return pager_link( _("Batch Work Order"),
                "/manufacturing/batch_work_order_entry.php?SalesOrder=" .$row['order_no'], ICON_DOC);
    } else {
        return 'PA';
    }
}
//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
function order_link($row)
{
    global $trans_type;
    
    //Get the total number of line items in this sales order
    $so_item_count = get_sales_orders_item_count($row['order_no'], ST_SALESORDER);
    $order_qty = $so_item_count['ordercount'];
    $delivery_qty = $so_item_count['deliverycount'];
    if ($order_qty - $delivery_qty == 0) return _("NA");
    
    if (wf_is_approved($trans_type, $row["order_no"])) {
      return pager_link( _("Sales Order"),
    	"/sales/sales_order_entry.php?NewQuoteToSalesOrder=" .$row['order_no'], ICON_DOC);
    } else {
        return 'PA';
    }
}

function tmpl_checkbox($row)
{
	global $trans_type;
	if ($trans_type == ST_SALESQUOTE)
		return '';
	if (@$_GET['popup'])
		return '';
	$name = "chgtpl" .$row['order_no'];
	$value = $row['type'] ? 1:0;

// save also in hidden field for testing during 'Update'

 return checkbox(null, $name, $value, true,
 	_('Set this order as a template for direct deliveries/invoices'))
	. hidden('last['.$row['order_no'].']', $value, false);
}
//---------------------------------------------------------------------------------------------
// Update db record if respective checkbox value has changed.
//
function change_tpl_flag($id)
{
	global	$Ajax;

  	$sql = "UPDATE ".TB_PREF."sales_orders SET type = !type WHERE order_no=$id";

  	db_query($sql, "Can't change sales order type");
	$Ajax->activate('orders_tbl');
}

$id = find_submit('_chgtpl');
if ($id != -1)
	change_tpl_flag($id);

if (isset($_POST['Update']) && isset($_POST['last'])) {
	foreach($_POST['last'] as $id => $value)
		if ($value != check_value('chgtpl'.$id))
			change_tpl_flag($id);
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
//Addition ends here
end_row();
start_row();

text_cells(_("Project: "), 'dimension');
if (!@$_GET['popup'])
	customer_list_cells(_("Select a customer: "), 'customer_id', null, true, true);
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

//15072017::Ticket#337-Show attached documents
function attachments($row)
{
    global $trans_type;
    
    $trans_no = $row["order_no"];
    $type = $trans_type;
    $class='';
    $id='';
    $icon = ICON_VIEW;
    
    if (has_attachment($type, $trans_no)) {
        return viewer_link("",
                "admin/attachment_download_view.php?type_id=$type&trans_no=$trans_no",
                $class, $id, $icon);
    } else
        return "";
}

//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry. - NEW
function progress($row)
{
    //Get the total number of line items in this sales order
    $so_item_count = get_sales_orders_item_count($row['order_no'], ST_SALESORDER);
    $order_qty = $so_item_count['ordercount'];
    $delivery_qty = $so_item_count['deliverycount'];
    return $delivery_qty > 0 ? round(($delivery_qty * 100) / $order_qty) . "%" : "0%";
}

//---------------------------------------------------------------------------------------------
//	Orders inquiry table
//
$sql = get_sql_for_sales_orders_view($selected_customer, $trans_type, $_POST['OrderNumber'], $_POST['order_view_mode'],
        @$selected_stock_item, @$_POST['OrdersAfterDate'], @$_POST['OrdersToDate'], @$_POST['OrderReference'], $_POST['StockLocation'], $_POST['customer_id'], $_POST['dimension']);

if ($trans_type == ST_SALESORDER)
	$cols = array(
		_("Order #") => array('fun'=>'view_link', 'ord' => ''),
		_("Ref") => array('type' => 'sorder.reference', 'ord' => '') ,
		_("Customer") => array('type' => 'debtor.name' , 'ord' => '') ,
		_("Branch"),
		_("Cust Order Ref"),
		_("Order Date") => array('type' =>  'date', 'ord' => ''),
		_("Required By") =>array('type'=>'date', 'ord'=>''),
		_("Delivery To"),
	        _("Project") =>array('fun'=>'project'),
		_("Order Total") => array('type'=>'amount', 'ord'=>''),
		'Type' => 'skip',
		_("Currency") => array('align'=>'center')
	);
else
	$cols = array(
		_("Quote #") => array('fun'=>'view_link', 'ord' => ''),
		_("Ref"),
		_("Customer"),
		_("Branch"),
		_("Cust Order Ref"),
		_("Quote Date") => 'date',
		_("Valid until") =>array('type'=>'date', 'ord'=>''),
		_("Delivery To"),
	        'Delivery To' => 'skip',
		_("Quote Total") => array('type'=>'amount', 'ord'=>''),
		'Type' => 'skip',
		_("Currency") => array('align'=>'center')
	);
	
if ($_POST['order_view_mode'] == 'OutstandingOnly') {
	//array_substitute($cols, 4, 1, _("Cust Order Ref"));
	array_append($cols, array(
		array('insert'=>true, 'fun'=>'dispatch_link'),
		array('insert'=>true, 'fun'=>'edit_link')));

} elseif ($_POST['order_view_mode'] == 'InvoiceTemplates') {
	array_substitute($cols, 4, 1, _("Description"));
	array_append($cols, array( array('insert'=>true, 'fun'=>'invoice_link')));

} else if ($_POST['order_view_mode'] == 'DeliveryTemplates') {
	array_substitute($cols, 4, 1, _("Description"));
	array_append($cols, array(
			array('insert'=>true, 'fun'=>'delivery_link'))
	);

} else if ($_POST['order_view_mode'] == 'OrderTemplates') {
    array_substitute($cols, 4, 1, _("Description"));
    array_append($cols, array(
            array('insert'=>true, 'fun'=>'tmp_order_link'))
            );
    
} elseif ($trans_type == ST_SALESQUOTE) {
	 array_append($cols,array(
					array('insert'=>true, 'fun'=>'edit_link'),
					array('insert'=>true, 'fun'=>'order_link'),
					array('insert'=>true, 'fun'=>'prt_link')));
} elseif ($trans_type == ST_SALESORDER) {
	 array_append($cols,array(
			_("Tmpl") => array('insert'=>true, 'fun'=>'tmpl_checkbox'),
					array('insert'=>true, 'fun'=>'edit_link'),
					array('insert'=>true, 'fun'=>'prt_link'),
	         array('insert'=>true, 'fun'=>'prt_assort_link'),//14062017::Ticket#301-Handle assortment packages in Sales Orders - New Proforma Invoice with assortment
	         array('insert'=>true, 'fun'=>'prt_assort_1_link'),
	         array('insert'=>true, 'fun'=>'prt_xls_link_new'),//05042017::Excel with PHP Excel
	         array('insert'=>true, 'fun'=>'prt_assort_xls_link'),
	         array('insert'=>true, 'fun'=>'prt_assort_xls_1_link'),//21062017::Ticket#312: Assorted order report Excel with item list
	 	     array('insert'=>true, 'fun'=>'prt_inv_link'),//Modified::10052016::1.12.1	Ability to print Sales Order as Invoice
	         array('insert'=>true, 'fun'=>'prt_ord_summary_link'),//Sales order summary in landscape with images for internal use
	         array('insert'=>true, 'fun'=>'prt_ord_detail_link'),//Sales order detail with images for internal use 
	         array('insert'=>true, 'fun'=>'prt_pack_slip_link'),//Packing slip from Sales Order
	         array('insert'=>true, 'fun'=>'prt_pack_slip_xls_link'),//Packing slip from Sales Order in Excel format
	         array('insert'=>true, 'fun'=>'prt_assort_pack_slip_xls_link'),//Assorted Packing slip from Sales Order in Excel format
	         array('insert'=>true, 'fun'=>'batch_wo_link'),
	 ));
};

array_append($cols, array(_("Docs") => array('insert'=>true, 'fun'=>'attachments')));
array_append($cols, array(_("Notes") => array('insert'=>true, 'fun'=>'notes_link')));
array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));//18042017::Ticket#258: Improve approval notification status for transactions
//17042020::Feature #239 - PHASE 3 - [B13]Status of Shipped orders in Sale Order Inquiry.
if ($trans_type == ST_SALESORDER) {
    array_append($cols, array(_("Progress") => array('insert'=>true, 'fun'=>'progress', 'align'=>'right')));
}

$table =& new_db_pager('orders_tbl', $sql, $cols);
$table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "80%";

display_db_pager($table);
submit_center('Update', _("Update"), true, '', null);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}
?>
