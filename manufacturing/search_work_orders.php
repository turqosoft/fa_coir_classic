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
 * 11032017::Show notes
 * 25032017::Ticket#210-Filter by projects
 * 25032017::Ticket#219-Show UOM for quantity in Work Order Entry and Search Work Orders
 * 12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
 * 18062017::Ticket#303-Work order in inbox for approval
 * 15072017::Ticket#337 - Show attached documents
 * 27102017::Ticket#405: Service Orders Inquiry - Filter by Sales Order Reference & Show Sales Order Reference Column(Applying for WO as well)
 */

$page_security = 'SA_MANUFTRANSVIEW';
$path_to_root = "..";
include($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");
include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if (isset($_GET['outstanding_only']) && ($_GET['outstanding_only'] == true))
{
// curently outstanding simply means not closed
	$outstanding_only = 1;
	page(_($help_context = "Search Outstanding Work Orders"), false, false, "", $js);
}
else
{
	$outstanding_only = 0;
	page(_($help_context = "Search Work Orders"), false, false, "", $js);
}
//-----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchOrders'))
{
	$Ajax->activate('orders_tbl');
} elseif (get_post('_OrderNumber_changed'))
{
	$disable = get_post('OrderNumber') !== '';

	$Ajax->addDisable(true, 'StockLocation', $disable);
	$Ajax->addDisable(true, 'OverdueOnly', $disable);
	$Ajax->addDisable(true, 'OpenOnly', $disable);
	$Ajax->addDisable(true, 'SelectedStockItem', $disable);

	if ($disable) {
		set_focus('OrderNumber');
	} else
		set_focus('StockLocation');

	$Ajax->activate('orders_tbl');
}

//--------------------------------------------------------------------------------------

if (isset($_GET["stock_id"]))
	$_POST['SelectedStockItem'] = $_GET["stock_id"];

//--------------------------------------------------------------------------------------

start_form(false, false, $_SERVER['PHP_SELF'] ."?outstanding_only=$outstanding_only");

start_table(TABLESTYLE_NOBORDER);
start_row();
ref_cells(_("Reference:"), 'OrderNumber', '',null, '', true);

locations_list_cells(_("at Location:"), 'StockLocation', null, true);

check_cells( _("Only Overdue:"), 'OverdueOnly', null);

if ($outstanding_only==0)
	check_cells( _("Only Open:"), 'OpenOnly', null);

	end_row();
	start_row();
	
//stock_manufactured_items_list_cells(_("for item:"), 'SelectedStockItem', null, true);//original
stock_manufactured_items_list_cells(_("for item:"), 'SelectedStockItem', null, true, true);//Comment::Rosh::Add::04012014

//Comment::Rosh::Add::04012014
if (list_updated('SelectedStockItem'))
	$Ajax->activate('_page_body');
$item_result = get_item(get_post('SelectedStockItem'));
$category_description = $item_result['category_description'];
if ($category_description != '')
	label_cell("Category : " . $category_description);
	
	end_row();
	start_row();
	
//Addition ends here
	dimensions_list_cells(_("Project:"), 'dimension_id', null, true);
	
	text_cells(_("Project: "), 'dimension');
	text_cells(_("Sales Ref.: "), 'sales_ref');
submit_cells('SearchOrders', _("Search"),'',_('Select documents'),  'default');
end_row();
end_table();

//-----------------------------------------------------------------------------
function check_overdue($row)
{
	return (!$row["closed"]
		&& date_diff2(Today(), sql2date($row["required_by"]), "d") > 0);
}

function view_link($dummy, $order_no)
{
	return get_trans_view_str(ST_WORKORDER, $order_no);
}

function view_stock($row)
{
	return view_stock_status($row["stock_id"], $row["description"], false);
}

function wo_type_name($dummy, $type)
{
	global $wo_types_array;

	return $wo_types_array[$type];
}

function edit_link($row)
{
	return  $row['closed'] ? '<i>'._('Closed').'</i>' :
		pager_link(_("Edit"),
			"/manufacturing/work_order_entry.php?trans_no=" . $row["id"], ICON_EDIT);
}

function prt_link($row)
{
    return print_document_link($row["id"], _("WorkOrderDetail"), true, ST_WORKORDER_DETAIL, ICON_PRINT);
}

function release_link($row)
{
    if (wf_is_approved(ST_WORKORDER, $row["id"])) {
    	return $row["closed"] ? '' :
    		($row["released"]==0 ?
    		pager_link(_('Release'),
    			"/manufacturing/work_order_release.php?trans_no=" . $row["id"])
    		:
    		pager_link(_('Issue'),
    			"/manufacturing/work_order_issue.php?trans_no=" .$row["id"]));
    } else {
        return "PA";
    }
}

function produce_link($row)
{
    if (wf_is_approved(ST_WORKORDER, $row["id"])) {
    	return $row["closed"] || !$row["released"] ? '' :
    		pager_link(_('Produce'),
    			"/manufacturing/work_order_add_finished.php?trans_no=" .$row["id"]);
    } else {
        return "PA";
    }
}

function costs_link($row)
{
/*
	return $row["closed"] || !$row["released"] ? '' :
		pager_link(_('Costs'),
			"/gl/gl_bank.php?NewPayment=1&PayType="
			.PT_WORKORDER. "&PayPerson=" .$row["id"]);
*/
    if (wf_is_approved(ST_WORKORDER, $row["id"])) {
    	return $row["closed"] || !$row["released"] ? '' :
    		pager_link(_('Costs'),
    			"/manufacturing/work_order_costs.php?trans_no=" .$row["id"]);
    } else {
        return "PA";
    }
}

function view_gl_link($row)
{
	//if ($row['closed'] == 0)
	//	return '';
	return get_gl_view_str(ST_WORKORDER, $row['id']);
}

function dec_amount($row, $amount)
{
	return number_format2($amount, $row['decimals']);
}

//11032017::Show work order comments
function memo($row)
{
    return get_comments_string(ST_WORKORDER, $row['id']);
}


//06032017::Show project info
function project($row)
{
    if ($row["dimension_id"] != 0)
    {
        $dimension_string = get_dimension_string($row["dimension_id"]);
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
    
    $trans_no = $row['id'];
    $type = ST_WORKORDER;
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

function sales_order($row)
{
    if ($row['sales_order_id'] > 0)
    {
        $result = get_sales_order_header($row['sales_order_id'], ST_SALESORDER);
        return $result['reference'];
    } else
    {
        return '';
    }
}


$sql = get_sql_for_work_orders($outstanding_only, $all_items);

$cols = array(
	_("#") => array('fun'=>'view_link'),
	_("Reference"), // viewlink 2 ?
	_("Type") => array('fun'=>'wo_type_name'),
        _("Project") => array('fun'=>'project'),
        _("Sales Ref.") => array('fun'=>'sales_order', 'ord'=>''),
	_("Location"),
	_("Item") => array('fun'=>'view_stock'),
	_("Category"),
	_("Required") => array('fun'=>'dec_amount', 'align'=>'right'),
	_("Manufactured") => array('fun'=>'dec_amount', 'align'=>'right'),
        _("UOM"),
	_("Date") => array('name'=>'date_', 'type'=>'date', 'ord'=>'desc'),
	_("Required By") => array('type'=>'date', 'ord'=>''),
        _("Memo") => array('fun'=>'memo'),
	array('insert'=>true, 'fun'=> 'edit_link'),
        array('insert'=>true, 'fun'=> 'prt_link'),
	array('insert'=>true, 'fun'=> 'release_link'),
	array('insert'=>true, 'fun'=> 'produce_link'),
	array('insert'=>true, 'fun'=> 'costs_link'),
	array('insert'=>true, 'fun'=> 'view_gl_link')
);

array_append($cols, array(_("Docs") => array('insert'=>true, 'fun'=>'attachments')));

$table =& new_db_pager('orders_tbl', $sql, $cols);
$table->set_marker('check_overdue', _("Marked orders are overdue."));

$table->width = "90%";

display_db_pager($table);

end_form();
end_page();
?>
