<?php
/**********************************************************************
 01092017::Added - Ticket#393: Multi Step GRN for Service Order
 27102017::Ticket#456: Consolidate Inventory specific actions into inventory module
 06112017::Ticket#466: Print landing report (in pass), Service order release (out pass) immediately after executing the action
 ***********************************************************************/
$page_security = 'SA_LANDING_SO';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Outstanding Service Orders"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchOrders')) 
{
	$Ajax->activate('orders_tbl');
} elseif (get_post('_order_number_changed')) {
	$disable = get_post('order_number') !== '';

	$Ajax->addDisable(true, 'OrdersAfterDate', $disable);
	$Ajax->addDisable(true, 'OrdersToDate', $disable);
	$Ajax->addDisable(true, 'StockLocation', $disable);
	$Ajax->addDisable(true, '_SelectStockFromList_edit', $disable);
	$Ajax->addDisable(true, 'SelectStockFromList', $disable);

	if ($disable) {
		$Ajax->addFocus(true, 'order_number');
	} else
		$Ajax->addFocus(true, 'OrdersAfterDate');

	$Ajax->activate('orders_tbl');
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'order_number', '',null, '', true);

date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
date_cells(_("to:"), 'OrdersToDate');

dimensions_list_cells(_("Project:"), 'project', null, true, 'All Projects');
locations_list_cells(_("into location:"), 'StockLocation', null, true);
end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();

supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);
stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');
end_row();
end_table(1);
//---------------------------------------------------------------------------------------------
if (isset($_POST['order_number']))
{
	$order_number = $_POST['order_number'];
}

if (isset($_POST['SelectStockFromList']) &&	($_POST['SelectStockFromList'] != "") &&
	($_POST['SelectStockFromList'] != ALL_TEXT))
{
 	$selected_stock_item = $_POST['SelectStockFromList'];
}
else
{
	unset($selected_stock_item);
}

//---------------------------------------------------------------------------------------------
function trans_view($trans)
{
	return get_trans_view_str(ST_SERVICEORDER, $trans["order_no"]);
}

function edit_link($row) 
{
	if (@$_GET['popup'])
		return '';
  	return pager_link( _("Edit"),
		"/manufacturing/service_order_entry.php?" . SID 
		. "ModifyOrderNumber=" . $row["order_no"], ICON_EDIT);
}

function prt_link($row)
{
    
	return print_document_link($row['order_no'], _("Print"), true, ST_SERVICEORDER, ICON_PRINT);
}

function receive_link($row)
{
    if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
        return pager_link( _("Land Item"),
                "/manufacturing/so_landing_entry.php?SONumber=" . $row["order_no"], ICON_RECEIVE);
    } else {
        return "PA";
    }
}
function issue_link($row)
{
    if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
        return pager_link( _("Issue Materials"),
                "/manufacturing/service_order_issue.php?SONumber=" . $row["order_no"]);
    } else {
        return "PA";
    }
}

function notes_link($row)
{
    if (@$_GET['popup'])
        return '';
        global $trans_type;
        $modify = ($trans_type == ST_SALESORDER ? "OrderNumber" : "QuotationNumber");
        return pager_link( _("Edit"),
                "/purchasing/purchase_notes_entry.php?ModifyOrderNumber=" . $row['order_no'], ICON_EDIT);
}

function status($row)
{
    if ($row["is_closed"] == 0)
        return "Open";
    else 
        return "Closed";
}

//06032017::Show project info
function project($trans)
{
    if ($trans["dimension_id"] != 0)
    {
        $dimension_string = get_dimension_string($trans["dimension_id"]);
        if (!$dimension_string)
            $dimension_string = "NIL";
            else
                return $dimension_string;
    } else {
        return "NIL";
    }
}

function wf_status($row)
{
    return get_wf_status(ST_SERVICEORDER, $row["order_no"]);
}


//---------------------------------------------------------------------------------------------

//$sql = get_sql_for_so_search_completed();
$sql = get_sql_for_so_search();

$cols = array(
		_("#") => array('fun'=>'trans_view', 'ord'=>''), 
		_("Reference"), 
		_("Supplier") => array('ord'=>''),
		_("Location"),
		_("SO Status") => array('fun'=>'status', 'ord'=>''), 
        _("Project") => array('fun'=>'project', 'ord'=>''),
		_("Order Date") => array('name'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
        _("Required By") => array('name'=>'required_by', 'type'=>'date', 'ord'=>'desc'),
		_("Currency") => array('align'=>'center'), 
		_("Order Total") => 'amount',
		//array('insert'=>true, 'fun'=>'edit_link'),
		//array('insert'=>true, 'fun'=>'prt_link'),
        array('insert'=>true, 'fun'=>'receive_link'),
        //array('insert'=>true, 'fun'=>'issue_link'),
       // array('insert'=>true, 'fun'=>'wf_status'),
);

// array_append($cols, array(
//         _("Notes") => array('insert'=>true, 'fun'=>'notes_link')));


if (get_post('StockLocation') != $all_items) {
	$cols[_("Location")] = 'skip';
}
//---------------------------------------------------------------------------------------------------

$table =& new_db_pager('orders_tbl', $sql, $cols);

$table->width = "80%";

display_db_pager($table);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}	
?>
