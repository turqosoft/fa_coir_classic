<?php
/**********************************************************************
 Added::25012018::Ticket#562: Save Return Reason & Print Service Order Returns
 ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");

include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Service Order Returns"), false, false, "", $js);
}
if (isset($_GET['order_number']))
{
	$order_number = $_GET['order_number'];
}

//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchReturns')) 
{
	$Ajax->activate('orders_tbl');
} elseif (get_post('_order_number_changed')) 
{
	$disable = get_post('order_number') !== '';

	$Ajax->addDisable(true, 'ReturnsAfterDate', $disable);
	$Ajax->addDisable(true, 'ReturnsToDate', $disable);

	if ($disable) {
		$Ajax->addFocus(true, 'order_number');
	} else
		$Ajax->addFocus(true, 'ReturnsAfterDate');

	$Ajax->activate('orders_tbl');
}
//---------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("SO#:"), 'order_number', '',null, '');

date_cells(_("from:"), 'ReturnsAfterDate', '', null, -30);
date_cells(_("to:"), 'ReturnsToDate');

end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("Return#:"), 'return_no', '',null, '');
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

//stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

//check_cells(_("Show closed:"), 'show_closed', null, false);

submit_cells('SearchReturns', _("Search"),'',_('Search Service Order Returns'), 'default');
end_row();
end_table(1);
//---------------------------------------------------------------------------------------------
if (isset($_POST['order_number']))
{
	$order_number = $_POST['order_number'];
}
//---------------------------------------------------------------------------------------------
function trans_view($trans)
{
	return get_trans_view_str(ST_SERVICEORDER, $trans["order_no"]);
}
function so_ref($row)
{
    return $row['so_ref'];
}
function return_trans_view($row)
{
    return $row['prid'];
    //return get_trans_view_str(ST_SOISSUE, $row["issue_issue_no"]);
    //return get_trans_view_str(ST_SORECEIVE, $row["receipt_no"]);
}
function return_date($row)
{
    return $row['return_date'];
}
function supplier($row)
{
    return get_supplier_name($row['supplier_id']);
}
function reason($row)
{
    global $return_reasons_array;
    return $return_reasons_array[$row['reason_code']];
}
function grn_id($row)
{
    //return $row['grn_id'];
    return get_trans_view_str(ST_SORECEIVE, $row["grn_id"]);
}
function grn_item_id($row)
{
    return $row['grn_item_id'];
}
function item($row)
{
    $item = get_item($row['item_code']);
    return "(".$row['item_code'].")".$item['description'];
}
function quantity($row)
{
    $item = get_item($row['item_code']);
    return $row['quantity'] . " " . $item['units'];
}
function weight($row)
{
    return $row['weight'];
}
function notes($row)
{
    return $row['return_notes'];
}

//---------------------------------------------------------------------------------------------
function prt_link($row)
{
    return print_document_link($row["prid"], _("Print Service Order Return - Out Pass"), true, ST_RETURN, ICON_PRINT);
}


//---------------------------------------------------------------------------------------------

$sql = get_sql_for_so_return();

$cols = array(
        _("#") => array('fun'=>'trans_view', 'ord'=>''),
        _("SO Ref.")=> array('fun'=>'so_ref'),
        _("Return#") => array('fun'=>'return_trans_view', 'ord'=>'', 'align'=>'right'),
        _("Date") => array('fun'=>'return_date', 'type'=>'date'),
        _("Supplier") => array('fun'=>'supplier', 'ord'=>''),
        _("Reason") => array('fun'=>'reason'),
        _("In Pass") => array('fun'=>'grn_id'),
        //_("GRN Item ID") => array('fun'=>'grn_item_id'),
        _("Item") => array('fun'=>'item'),
       
        _("Quantity") => array('fun'=>'quantity', 'align'=>'right'),
        _("Weight(Kg)") => array('fun'=>'weight', 'align'=>'right'),
        _("Notes") => array('fun'=>'notes'),
        
        array('insert'=>true, 'fun'=>'prt_link'),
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