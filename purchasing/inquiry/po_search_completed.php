<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL, 
	as published by the Free Software Foundation, either version 3 
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/

/*
 * YIS::Modified::17102016::#88 - Ability to add notes to sales & Purchase transactions
 * 30032017::Ticket#231-Ability to return items from PO Inquiry
 * 26052017::Ticket#232-Filter by project and supplier in PO Inquiry & Outstanding PO search
 * 10062017::Ticket#295: PO Inquiry & Service Order Inquiry - Show Dimension Memo in a column
 * 12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
 * 01072017::Ticket#324: Show approval status in Pruchase order inquiry
 * 14072017::Ticket#337-Show attached documents
 * Ticket#350 - New Purchase Order report with malayalam titles
 * Ticket#525: Show progress % in Purchase Order Inquiry
 * 30122017::Ticket#525: Show progress % in Purchase Order Inquiry
 * 30122017::Ticket#526: Show required by column in PO inquiry & outstanding PO search
 * 11112018::Ticket#961: include a column for displaying approvers name in Purchase Order/ Service order enquiry list.
 * 23112018::Ticket#973: Purchase order inquiry behaving inconsistently
 */
$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Purchase Orders"), false, false, "", $js);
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
ref_cells(_("#:"), 'order_number', '',null, '', false);
text_cells(_("Ref.: "), 'order_ref');

date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
date_cells(_("to:"), 'OrdersToDate');

dimensions_list_cells(_("Project:"), 'project', null, true, "All Projects");

text_cells(_("Project: "), 'dimension');
text_cells(_("Sales Ref.: "), 'sales_ref');


end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();

locations_list_cells(_("into location:"), 'StockLocation', null, true);

supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);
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
	return get_trans_view_str(ST_PURCHORDER, $trans["order_no"]);
}

//06032017::Show project info
// function project($trans)
// {
//     if ($trans["dimension_id"] != 0)
//     {
//         $dimension_string = get_dimension_string($trans["dimension_id"]);
//         if (!$dimension_string)
//             $dimension_string = "NIL";
//         else 
//             return $dimension_string;
//     } else {
//         return "NIL";
//     }
// }
function project($trans)
{
    if ($trans["dimension"] != NULL && strlen($trans["dimension"]) > 0)
        return $trans["dimension"];
    else 
        return "NIL";
}

//11092017::Ticket#404-Purchase Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column	
function sales_order($row)
{
    return $row['sales_ref'];
}


//06032017::Show project info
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

function edit_link($row) 
{
	if (@$_GET['popup'])
		return '';
  	return pager_link( _("Edit"),
		"/purchasing/po_entry_items.php?" . SID 
		. "ModifyOrderNumber=" . $row["order_no"], ICON_EDIT);
}

function prt_link($row)
{
	return print_document_link($row['order_no'], _("Print"), true, 18, ICON_PRINT);
}
function prt_localised($row)
{
    return print_document_link($row['order_no'], _("Print PO"), true, 18, ICON_PRINT);
}
function prt_detail_link($row)
{

    return print_document_link($row['order_no'], _("Print Detail"), true, 201, ICON_PRINT);
}

function return_link($row)
{
    return pager_link( _("Return"),
            "/purchasing/po_return_items.php?PONumber=" . $row["order_no"], ICON_RETURN);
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

function wf_status($row)
{
    return get_wf_status(ST_PURCHORDER, $row["order_no"]);
}

function wf_approver($row)
{
    return get_approver(ST_PURCHORDER, $row["order_no"]);
}

//14072017::Ticket#337-Show attached documents for a PO in View PO
function attachments($row)
{
    $trans_no = $row["order_no"];
    $type = ST_PURCHORDER;
    $class='';
    $id='';
    $icon = ICON_VIEW;
    
    if (has_attachment(ST_PURCHORDER, $row["order_no"])) {
        return viewer_link("",
                "admin/attachment_download_view.php?type_id=$type&trans_no=$trans_no",
                $class, $id, $icon);
    } else 
        return "";
}

//30122017::Ticket#525: Show progress % in Purchase Order Inquiry
function progress($row)
{
    $po_details = get_po_items($row['order_no']);
    $order_qty = 0;
    $received_qty = 0;
    while ($myrow = db_fetch($po_details))
    {
        $order_qty += $myrow['quantity_ordered'];
        $received_qty += $myrow['quantity_received'];
    }
    return round((($received_qty * 100) / $order_qty)) . "%";
}


//---------------------------------------------------------------------------------------------

$sql = get_sql_for_po_search_completed();

$cols = array(
		_("#") => array('fun'=>'trans_view', 'ord'=>''), 
		_("Reference"), 
        _("Sales Ref.") => array('fun'=>'sales_order', 'ord'=>''),
        _("Project") => array('fun'=>'project', 'ord'=>''),
        _("Description") => array('fun'=>'project_description'),
		_("Supplier") => array('ord'=>''),
		_("Location"),
		_("Supplier's Reference"), 
		_("Order Date") => array('name'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
        _("Required By") => array('name'=>'required_by', 'type'=>'date'),
		_("Currency") => array('align'=>'center'), 
		_("Order Total") => 'amount',
		array('insert'=>true, 'fun'=>'edit_link'),
        array('insert'=>true, 'fun'=>'prt_link'),//
        array('insert'=>true, 'fun'=>'prt_localised'),
        array('insert'=>true, 'fun'=>'prt_detail_link'),
        array('insert'=>true, 'fun'=>'return_link')
);

array_append($cols, array(_("Docs") => array('insert'=>true, 'fun'=>'attachments')));
array_append($cols, array(_("Notes") => array('insert'=>true, 'fun'=>'notes_link')));
array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));
array_append($cols, array(_("Approver") => array('insert'=>true, 'fun'=>'wf_approver')));
array_append($cols, array(_("Progress") => array('insert'=>true, 'fun'=>'progress')));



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
