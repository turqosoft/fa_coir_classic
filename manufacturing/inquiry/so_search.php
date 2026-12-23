<?php
/**********************************************************************
 YIS::Added::23022017
 06032017::Show projects
  26052017::Ticket#281-Associate Service order to Workflow approval
  29052017::Ticket#285-Add "Required By Date" in Service Order Inquiry and Outstanding Service Order Search
  29052017::Ticket#286-Filter by project and supplier in in Service Order Inquiry and Outstanding Service Order Search
  25092017::Ticket#410: Return approved service order landings posted into inventory - Link to return items	
  19102017::Ticket#444: Multi Step Service Order Item Issue
  27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column
  30122017::Ticket#524: Show service order status %
  02022018::Ticket#570: Ability to handle closed service orders in Outstanding service order maintenance
  17032018::Ticket#615: Do not consider service items for order progress calculation in Service Order Inquiry
 ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");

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
text_cells(_("Project Name: "), 'dimension');
text_cells(_("Sales Order Ref: "), 'sales_ref');


end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
locations_list_cells(_("into location:"), 'StockLocation', null, true);
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);
stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

check_cells(_("Show closed:"), 'show_closed', null, false);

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

//02022018::Ticket#570: Ability to handle closed service orders in Outstanding service order maintenance
function receive_link($row)
{
    //if ($row["qty_ordered"] > $row["qty_received"])
    if ($row["is_closed"] == 0)
    {
        if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
            return pager_link( _("Receive Item"),
                    "/manufacturing/so_receive_items.php?SONumber=" . $row["order_no"], ICON_RECEIVE);
        } else {
            return "PA";
        }
    } else {
        return "Closed";
    }
}
// function issue_link($row)
// {
//     if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
//         return pager_link( _("Materials List"),
//                 "/manufacturing/service_order_issue.php?SONumber=" . $row["order_no"]);
//     } else {
//         return "PA";
//     }
// }

//19102017::Ticket#444: Multi Step Service Order Item Issue
//02022018::Ticket#570: Ability to handle closed service orders in Outstanding service order maintenance
function issue_link($row)
{
    //if ($row["qty_ordered"] > $row["qty_received"])
    if ($row["is_closed"] == 0)
    {
        if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
            return pager_link( _("Materials List"),
                    "/manufacturing/service_order_issue_material_list.php?SONumber=" . $row["order_no"], ICON_ISSUE);
        } else {
            return "PA";
        }
    } else {
        return "Closed";
    }
}


//25092017::Ticket#410: Return approved service order landings posted into inventory
function return_link($row)
{
    if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
        return pager_link( _("Return Item"),
                "/manufacturing/so_return_items.php?SONumber=" . $row["order_no"], ICON_RETURN);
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

function sales_order($row)
{
    if ($row['sales_order'] > 0)
    {
        $result = get_sales_order_header($row['sales_order'], ST_SALESORDER);
        return $result['reference'];
    } else
    {
        return '';
    }
}
function project_description($trans)
{
    if ($trans["dimension_id"] != 0)
    {
        $dimension_string = get_dimension_description($trans["dimension_id"]);
        if (!$dimension_string)
            $dimension_string = "NIL";
            else
                return $dimension_string;
    } else {
        return "NIL";
    }
}

function order_total1($trans)
{
    $order_total = 0;
    $so = new service_order();
    read_so($trans["order_no"], $so);
    $order_total = $so->get_trans_total();
    
    return $order_total;
}

//30122017::Ticket#524: Show service order status %
//17032018::Ticket#615: Do not consider service items for order progress calculation in Service Order Inquiry
function progress($row)
{
    $so_details = get_so_item_details($row['order_no']);
    $order_qty = 0;
    $received_qty = 0;
    while ($myrow = db_fetch($so_details))
    {
        $item_code = $myrow['item_code'];
        if (!is_service_item($item_code)) {
            $order_qty += $myrow['quantity_ordered'];
            $received_qty += $myrow['quantity_received'];
        }
    }
    return round((($received_qty * 100) / $order_qty)) . "%";
}


//---------------------------------------------------------------------------------------------

//$sql = get_sql_for_so_search_completed();
$sql = get_sql_for_so_search();

$cols = array(
		_("#") => array('fun'=>'trans_view', 'ord'=>''), 
		_("Reference"), 
        _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Project")=> array('fun'=>'project', 'ord'=>''),
        _("Description") => array('fun'=>'project_description'),
        
		_("Supplier") => array('ord'=>''),
		_("Location"),
		_("Status") => array('fun'=>'status', 'ord'=>''), 
        _("Project") => array('fun'=>'project', 'ord'=>''),
		_("Order Date") => array('name'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
        _("Required By") => array('name'=>'required_by', 'type'=>'date', 'ord'=>'desc'),
		_("Currency") => array('align'=>'center'), 
        _("Order Total") => array('fun'=>'order_total1'),
        
		array('insert'=>true, 'fun'=>'edit_link'),
		array('insert'=>true, 'fun'=>'prt_link'),
//         array('insert'=>true, 'fun'=>'receive_link'),
//         array('insert'=>true, 'fun'=>'issue_link'),
//         array('insert'=>true, 'fun'=>'return_link'),
//         array('insert'=>true, 'fun'=>'wf_status'),
);

array_append($cols, array(
        _("Issue") => array('insert'=>true, 'fun'=>'issue_link')));
array_append($cols, array(
        _("Receipt") => array('insert'=>true, 'fun'=>'receive_link')));
array_append($cols, array(
        _("Return") => array('insert'=>true, 'fun'=>'return_link')));
array_append($cols, array(
        _("") => array('insert'=>true, 'fun'=>'wf_status')));
array_append($cols, array(
        _("Progress") => array('insert'=>true, 'fun'=>'progress')));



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
