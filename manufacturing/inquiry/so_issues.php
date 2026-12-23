<?php
/**********************************************************************
 Added::21092017::Ticket#416: Service Order Issue Inquiry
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

include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Service Order Issues"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchIssues')) 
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
ref_cells(_("SO#:"), 'order_number', '',null, '');

date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
date_cells(_("to:"), 'OrdersToDate');

dimensions_list_cells(_("Project:"), 'project', null, true, 'All Projects');

text_cells(_("Project: "), 'dimension');

end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("Issue#:"), 'issue_no', '',null, '');
locations_list_cells(_("from location:"), 'StockLocation', null, true);
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

//stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

//check_cells(_("Show closed:"), 'show_closed', null, false);

submit_cells('SearchIssues', _("Search"),'',_('Search Service Order Issue Items'), 'default');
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

function prt_link($row)
{
    if (wf_is_approved(ST_SOISSUE, $row["issue_issue_no"])) {
        return print_document_link($row['issue_issue_no'], _("Print"), true, ST_SOISSUE, ICON_PRINT);
    }
}

function status($row)
{
    if ($row["is_closed"] == 0)
        return "Open";
    else 
        return "Closed";
}

function wf_status($row)
{
    return get_wf_status(ST_SOISSUE, $row["issue_issue_no"]);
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

//10092017::Ticket#403: New Service Invoice - Filter by Sales Order Reference & Show Sales Order Reference Column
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

function supplier($row)
{
    return $row['supp_name'];
}
function location($row)
{
    return $row['location_name'];
}
function ord_date($row)
{
    return $row['ord_date'];
}
function required_by($row)
{
    return $row['required_by'];
}
function so_ref($row)
{
    return $row['reference'];
}
function issue_trans_view($row)
{
    //return $row['issue_issue_no'];
    return get_trans_view_str(ST_SOISSUE, $row["issue_issue_no"]);
}

function issue_ref($row)
{
    return $row['issue_ref'];
}
function from_location($row)
{
    return $row['location_name'];
}
function item($row)
{
    return "(" . $row['stock_id'] . ")" . $row['item_name'];
}
function units($row)
{
    return $row['units'];
}

function quantity($row)
{
    return $row['qty_issued'];
}
function weight($row)
{
    return $row['unit_weight_issued'];
}
function issue_date($row)
{
    return $row['issue_date'];
}

function edit_link($row)
{
    if ($_SESSION['wa_current_user']->can_access(SA_MANUFISSUE))
    {
        return pager_link( _("Edit"),
                "/manufacturing/service_order_issue_material_list.php?SONumber=".$row["order_no"]."&ModifyIssueNumber=" . $row["issue_issue_no"], ICON_EDIT);
    }
}
//---------------------------------------------------------------------------------------------

$sql = get_sql_for_so_issues();

// $cols = array(
// 		_("#") => array('fun'=>'trans_view', 'ord'=>''), 
// 		_("Reference"), 
//         _("Sales Ref.") => array('fun'=>'sales_order'),
//         _("Project")=> array('fun'=>'project', 'ord'=>''), 
//         _("Description") => array('fun'=>'project_description'),
// 		_("Supplier") => array('ord'=>''),
// 		_("Location"),
// 		_("Status") => array('fun'=>'status', 'ord'=>''), 
// 		_("Order Date") => array('name'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
//         _("Required By") => array('name'=>'required_by', 'type'=>'date', 'ord'=>'desc'),
// 		_("Currency") => array('align'=>'center'), 
// 		_("Order Total") => 'amount',
// 		array('insert'=>true, 'fun'=>'edit_link'),
//         array('insert'=>true, 'fun'=>'prt_link'),
//         array('insert'=>true, 'fun'=>'prt_localised'),
//         array('insert'=>true, 'fun'=>'prt_detail_link'),
//         array('insert'=>true, 'fun'=>'wf_status'),
// );

$cols = array(
        _("#") => array('fun'=>'trans_view', 'ord'=>''),
        _("SO Ref.")=> array('fun'=>'so_ref'),
        _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Project")=> array('fun'=>'project', 'ord'=>''),
        _("Issue#") => array('fun'=>'issue_trans_view', 'ord'=>''),
        _("Issue Ref.")=> array('fun'=>'issue_ref'),
        _("Date") => array('fun'=>'issue_date', 'type'=>'date'),
//         _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Supplier") => array('fun'=>'supplier', 'ord'=>''),
//         _("Status") => array('fun'=>'status', 'ord'=>''),
//         _("Order Date") => array('fun'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
//         _("Required By") => array('fun'=>'required_by', 'type'=>'date', 'ord'=>'desc'),
        _("From Location") => array('fun'=>'from_location'),
//         _("Item") => array('fun'=>'item'),
//         _("Quantity") => array('fun'=>'quantity'),
//         _("Unit") => array('fun'=>'units'),
//         _("Kg") => array('fun'=>'weight'),
		array('insert'=>true, 'fun'=>'edit_link'),
        array('insert'=>true, 'fun'=>'prt_link'),
        array('insert'=>true, 'fun'=>'wf_status'),
);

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
