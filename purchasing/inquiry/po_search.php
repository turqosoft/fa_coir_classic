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
//14032017::Link to return po delivered items
//28032017::Ticket#222-Workflow Implementation
//18042017::Ticket#258: Improve approval notification status for transactions
//26052017::Ticket#232-Filter by project and supplier in PO Inquiry & Outstanding PO search
//27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column(Applying for PO as well)
//30122017::Ticket#526: Show required by column in PO inquiry & outstanding PO search
//30122017::Ticket#525: Show progress % in Purchase Order Inquiry
//23112018::Ticket#973: Purchase order inquiry behaving inconsistently

$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";
include($path_to_root . "/includes/db_pager.inc");
include($path_to_root . "/includes/session.inc");

include($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Search Outstanding Purchase Orders"), false, false, "", $js);

if (isset($_GET['order_number']))
{
	$_POST['order_number'] = $_GET['order_number'];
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

start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("#:"), 'order_number', '',null, '', false);
text_cells(_("Ref.: "), 'order_ref');


date_cells(_("from:"), 'OrdersAfterDate', '', null, -30);
date_cells(_("to:"), 'OrdersToDate');

dimensions_list_cells(_("Project:"), 'project', null, true);

text_cells(_("Project Name: "), 'dimension');
text_cells(_("Sales Order Ref: "), 'sales_ref');

end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();

locations_list_cells(_("Location:"), 'StockLocation', null, true);


supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

//Comment::Rosh::Modify::03012014
//stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true);
stock_items_list_cells(_("Item:"), 'SelectStockFromList', null, true, true);

//Comment::Rosh::Add::03012014
if (list_updated('SelectStockFromList'))
	$Ajax->activate('_page_body');
$item_result = get_item(get_post('SelectStockFromList'));
$category_description = $item_result['category_description'];
if ($category_description != '')
	label_cell("Category : " . $category_description);
//Addition ends here

submit_cells('SearchOrders', _("Search"),'',_('Select documents'), 'default');

end_row();
end_table(1);
//---------------------------------------------------------------------------------------------
function trans_view($trans)
{
	return get_trans_view_str(ST_PURCHORDER, $trans["order_no"]);
}

function edit_link($row)
{
  return pager_link( _("Edit"),
	"/purchasing/po_entry_items.php?ModifyOrderNumber=" . $row["order_no"], ICON_EDIT);
}

function prt_link($row)
{
	return print_document_link($row['order_no'], _("Print"), true, 18, ICON_PRINT);
}

function receive_link($row)
{
    if (wf_is_approved(ST_PURCHORDER, $row["order_no"])) {
      return pager_link( _("Receive"),
    	"/purchasing/po_receive_items.php?PONumber=" . $row["order_no"], ICON_RECEIVE);
    } else {
        return "PA";
    }
}

function return_link($row)
{
    return pager_link( _("Return"),
            "/purchasing/po_return_items.php?PONumber=" . $row["order_no"], ICON_RETURN);
}


function check_overdue($row)
{
	return $row['OverDue']==1;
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

//18042017::Ticket#258: Improve approval notification status for transactions
function wf_status($row)
{
    global $trans_type;
    return get_wf_status(ST_PURCHORDER, $row["order_no"]);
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

if (isset($_POST['order_number']) && ($_POST['order_number'] != ""))
{
	$order_number = $_POST['order_number'];
}

if (isset($_POST['SelectStockFromList']) && ($_POST['SelectStockFromList'] != "") &&
	($_POST['SelectStockFromList'] != $all_items))
{
 	$selected_stock_item = $_POST['SelectStockFromList'];
}
else
{
	unset($selected_stock_item);
}

//figure out the sql required from the inputs available
$sql = get_sql_for_po_search();

//$result = db_query($sql,"No orders were returned");

/*show a table of the orders returned by the sql */
$cols = array(
		_("#") => array('fun'=>'trans_view', 'ord'=>''),
		_("Reference"),
        _("Sales Ref.") => array('fun'=>'sales_order'),
        _("Project")=> array('fun'=>'project', 'ord'=>''),
        _("Description") => array('fun'=>'project_description'),
        _("Supplier") => array('ord'=>''),
		_("Location"),
		_("Supplier's Reference"),
		_("Order Date") => array('name'=>'ord_date', 'type'=>'date', 'ord'=>'desc'),
        _("Required By") => array('name'=>'required_by', 'type'=>'date'),
		_("Currency") => array('align'=>'center'),
		_("Order Total") => 'amount',
		array('insert'=>true, 'fun'=>'edit_link'),
		array('insert'=>true, 'fun'=>'prt_link'),
		array('insert'=>true, 'fun'=>'receive_link'),
        array('insert'=>true, 'fun'=>'return_link')
);
//18042017::Ticket#258: Improve approval notification status for transactions
array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));
array_append($cols, array(_("Progress") => array('insert'=>true, 'fun'=>'progress')));

if (get_post('StockLocation') != $all_items) {
	$cols[_("Location")] = 'skip';
}

$table =& new_db_pager('orders_tbl', $sql, $cols);
$table->set_marker('check_overdue', _("Marked orders have overdue items."));

$table->width = "80%";

display_db_pager($table);

end_form();
end_page();
?>
