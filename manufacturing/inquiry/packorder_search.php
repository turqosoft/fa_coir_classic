<?php
/**********************************************************************
 * NEW::28052018::Ticket#737: Packing management
  ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/pack_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Packing Orders"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}
error_log("1");
//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchOrders')) 
{
	$Ajax->activate('orders_tbl');
} elseif (get_post('_order_number_changed')) 
{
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

locations_list_cells(_("Location:"), 'StockLocation', null, true);

stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

//check_cells(_("Show closed:"), 'show_closed', null, false);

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
	return get_trans_view_str(ST_PACKING, $trans["pk_order_no"]);
}

function edit_link($row) 
{
	if (@$_GET['popup'])
		return '';
  	return pager_link( _("Edit"),
		"/manufacturing/service_order_entry.php?" . SID 
		. "ModifyOrderNumber=" . $row["pk_order_no"], ICON_EDIT);
}

function prt_link($row)
{
    
	return print_document_link($row['pk_order_no'], _("Print"), true, ST_SERVICEORDER, ICON_PRINT);
}

function status($row)
{
    if ($row["is_closed"] == 0)
        return "Open";
    else 
        return "Closed";
}

function location($row)
{
    return $row['location_name'];
}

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

function sales_order($row)
{
    if ($row['sales_order_no'] > 0)
    {
        $result = get_sales_order_header($row['sales_order_no'], ST_SALESORDER);
        return $result['reference'];
    } else 
    {
        return '';
    }
}

//10062017::Ticket#295: PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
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

//15072017::Ticket#337-Show attached documents
function attachments($row)
{
    global $trans_type;
    
    $trans_no = $row['pk_order_no'];
    $type = ST_PACKING;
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

//30122017::Ticket#524: Show service order status %
function progress($row)
{
    $so_details = get_so_item_details($row['pk_order_no']);
    $order_qty = 0;
    $received_qty = 0;
    while ($myrow = db_fetch($so_details))
    {
        $order_qty += $myrow['quantity_ordered'];
        $received_qty += $myrow['quantity_received'];
    }
    return round((($received_qty * 100) / $order_qty)) . "%";
}

function issue_link($row)
{
//     if ($row["qty_ordered"] > $row["qty_received"])
//     {
        //if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
            return pager_link( _("Issue Packing Material"),
                    "/manufacturing/pack_order_issue_material_list.php?PKNumber=" . $row["pk_order_no"] . "&NewIssue=1", ICON_ISSUE);
       // } else {
            //return "PA";
        //}
//     } else {
//         return "Closed";
//     }
}
function pack_link($row)
{
    
//     if ($row["qty_ordered"] > $row["qty_received"])
//     {
        //if (wf_is_approved(ST_SERVICEORDER, $row["order_no"])) {
            return pager_link( _("Pack Items"),
                    "/manufacturing/pack_order_packing.php?PackOrder=" . $row["pk_order_no"], ICON_UPDATE);
        //} else {
            //return "PA";
        //}
//     } else {
//         return "Closed";
//     }
}

//---------------------------------------------------------------------------------------------

$sql = get_sql_for_pk_search_completed();

$cols = array(
		_("#") => array('fun'=>'trans_view', 'ord'=>''), 
        _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Project")=> array('fun'=>'project', 'ord'=>''), 
        _("Description") => array('fun'=>'project_description'),
        _("Location") => array('fun'=>'location'),
		_("Order Date") => array('name'=>'pk_order_date', 'type'=>'date', 'ord'=>'desc'),
        _("Required By") => array('name'=>'pk_due_date', 'type'=>'date', 'ord'=>'desc'),
		//array('insert'=>true, 'fun'=>'edit_link'),
        //array('insert'=>true, 'fun'=>'prt_link'),
        array('insert'=>true, 'fun'=>'issue_link'),
        array('insert'=>true, 'fun'=>'pack_link'),
);

// array_append($cols, array(_("Progress") => array('insert'=>true, 'fun'=>'progress')));
// array_append($cols, array(_("Docs") => array('insert'=>true, 'fun'=>'attachments')));

//---------------------------------------------------------------------------------------------------

$table =& new_db_pager('orders_tbl', $sql, $cols);

$table->width = "80%";

display_db_pager($table);

if (!@$_GET['popup'])
{
	end_form();
	end_page();
}	