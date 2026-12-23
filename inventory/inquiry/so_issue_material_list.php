<?php
/**********************************************************************
 Added::19102017::Ticket#444: Multi Step Service Order Item Issue
 27102017::Ticket#456: Consolidate Inventory specific actions into inventory module
 18122017::Ticket#503: Make previous list of all transactions in the descending order by default, including OutPass
 19122017::Ticket#504: Restructure Issue Items to service order screen - Search by service order reference
 ***********************************************************************/
$page_security = 'SA_RELEASE_SO';
$path_to_root="../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Search Service Order Material Issues for Delivery"), false, false, "", $js);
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
ref_cells(_("Service Order#:"), 'order_number', '',null, '');
ref_cells(_("Service Order Ref.:"), 'order_ref', '',null, '');
dimensions_list_cells(_("Project:"), 'project', null, true, 'All Projects');
end_row();
end_table();

start_table(TABLESTYLE_NOBORDER);
start_row();
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);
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

function delivery_link($row)
{
        return pager_link( _("Deliver items against material list"),
                "/inventory/so_delivery_from_material_list.php?SONumber=" . $row["order_no"], ICON_RETURN);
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
    if ($row['sales_order'] > 0)
    {
        $result = get_sales_order_header($row['sales_order'], ST_SALESORDER);
        return $result['reference'];
    } else 
    {
        return '';
    }
}
function supplier($row)
{
    return get_supplier_name($row['supplier_id']);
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
//---------------------------------------------------------------------------------------------
$sql = get_sql_for_so_issues_materials();

$cols = array(
        _("SO#") => array('fun'=>'trans_view', 'ord'=>''),
        _("Reference")=> array('fun'=>'so_ref'),
        _("Project")=> array('fun'=>'project', 'ord'=>''),
        _("Order Date") => array('fun'=>'ord_date', 'type'=>'date'),
        _("Required By") => array('fun'=>'required_by', 'type'=>'date'),
        _("Supplier") => array('fun'=>'supplier', 'ord'=>''),
        array('insert'=>true, 'fun'=>'delivery_link')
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
