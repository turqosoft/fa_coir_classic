<?php
/**********************************************************************
 YIS::Added::23022017
 10032017::Use Dimension Units to auto calculate quantity required and wastage option
 28032017::Show current issues list
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 25082017::Ticket#392: Service Order Item Issue using Product Catalog List - Renamed for backkup
 ***********************************************************************/
$page_security = 'SA_MANUFISSUE';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/db_pager.inc");
include($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/ui/so_ui.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/gl/includes/db/gl_db_trans.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");
//include_once($path_to_root . "/manufacturing/includes/work_order_issue_ui.inc");
include_once($path_to_root . "/manufacturing/includes/service_order_issue_ui.inc");

include_once($path_to_root . "/inventory/includes/db/items_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Issue Items to Service Order#" . $_GET['SONumber']), false, false, "", $js);

simple_page_mode(true);

//--------------------------------------------------------------------------------------------------
start_form();


//-----------------------------------------------------------------------------------------------
if (isset($_GET['AddedID'])) 
{
	$id = $_GET['AddedID'];
   	display_notification(_("The work order issue has been entered."));

   	$_POST['so_number'] = $_SESSION['issue_items']->order_id;//Form variable may have been lost, set it back from session.
   	handle_new_order();//Start a fresh order
}
//--------------------------------------------------------------------------------------------------

function line_start_focus() {
  global 	$Ajax;

  $Ajax->activate('items_table');
  set_focus('_stock_id_edit');
}

//--------------------------------------------------------------------------------------------------

function handle_new_order()
{
	if (isset($_SESSION['issue_items']))
	{
		$_SESSION['issue_items']->clear_items();
		unset ($_SESSION['issue_items']);
	}
	
     $_SESSION['issue_items'] = new items_cart(ST_SOISSUE);
     $_SESSION['issue_items']->order_id = $_POST['so_number'];//Read from the hidden form variable
}

//-----------------------------------------------------------------------------------------------

function can_process()
{
	global $Refs;
	
	//Check if one service order item is selected
	if ($_SESSION['selected_so_detail_item_issue'] == 0)
	{
	    display_error(_("Select a service order item to proceed."));
	    return false;
	}

	if (!is_date($_POST['date_'])) 
	{
		display_error(_("The entered date for the issue is invalid."));
		set_focus('date_');
		return false;
	} 
	elseif (!is_date_in_fiscalyear($_POST['date_'])) 
	{
		display_error(_("The entered date is not in fiscal year."));
		set_focus('date_');
		return false;
	}
	if (!$Refs->is_valid($_POST['ref'])) 
	{
		display_error(_("You must enter a reference."));
		set_focus('ref');
		return false;
	}

// 	if (!is_new_reference($_POST['ref'], ST_SOISSUE)) 
// 	{
// 		display_error(_("The entered reference is already in use."));
// 		set_focus('ref');
// 		return false;
// 	}

	$failed_item = $_SESSION['issue_items']->check_qoh($_POST['Location'], $_POST['date_'], !$_POST['IssueType']);
	if ($failed_item != -1) 
	{
    	display_error( _("The issue cannot be processed because an entered item would cause a negative inventory balance :") .
    		" " . $failed_item->stock_id . " - " .  $failed_item->item_description);
		return false;
	}

	return true;
}

if (isset($_POST['Process']) && can_process())
{
    
    $failed_data = add_service_order_issue($_SESSION['issue_items']->order_id,
            $_POST['ref'], $_POST['IssueType'], $_SESSION['selected_so_detail_item_issue'], $_POST['supplier_id'], $_SESSION['issue_items']->line_items,
            $_POST['Location'], $_POST['WorkCentre'], $_POST['date_'], $_POST['memo_']);
    //add_service_order_issue($soid, $ref, $to_service_order, $so_detail_item, $supplier_id, $items, $location, $workcentre, $date_, $memo_)
	if ($failed_data != null) 
	{
		display_error(_("The process cannot be completed because there is an insufficient total quantity for a component.") . "<br>"
		. _("Component is :"). $failed_data[0] . "<br>"
		. _("From location :"). $failed_data[1] . "<br>");
	} 
	else 
	{
		meta_forward($_SERVER['PHP_SELF'], "AddedID=".$_SESSION['issue_items']->order_id);//Forward to same page, so that the user can continue issue.
	}

} /*end of process credit note */

//-----------------------------------------------------------------------------------------------

function check_item_data()
{
	if (input_num('qty') == 0 || !check_num('qty', 0))
	{
		display_error(_("The quantity entered is negative or invalid."));
		set_focus('qty');
		return false;
	}

	if (!check_num('std_cost', 0))
	{
		display_error(_("The entered standard cost is negative or invalid."));
		set_focus('std_cost');
		return false;
	}

   	return true;
}

//-----------------------------------------------------------------------------------------------
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
function handle_update_item()
{
    if($_POST['UpdateItem'] != "" && check_item_data())
    {
		$id = $_POST['LineNo'];
		$_SESSION['issue_items']->update_cart_item($id, input_num('qty'), input_num('std_cost'), input_num('wastage'), input_num('unit_weight'));
    }
	line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
	$_SESSION['issue_items']->remove_from_cart($id);
	line_start_focus();
}

//-----------------------------------------------------------------------------------------------
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
function handle_new_item()
{
	if (!check_item_data())
		return;

	add_to_so_issue($_SESSION['issue_items'], $_POST['stock_id'], input_num('qty'),
	        input_num('std_cost'), input_num('wastage'), input_num('unit_weight'));
	line_start_focus();
}

//-----------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
	handle_delete_item($id);

if (isset($_POST['AddItem']))
	handle_new_item();

if (isset($_POST['UpdateItem']))
	handle_update_item();

if (isset($_POST['CancelItemChanges'])) {
	line_start_focus();
}

//-----------------------------------------------------------------------------------------------
//Coming first time into the screen
if (isset($_GET['SONumber']))
{
    $_POST['so_number'] = $_GET['SONumber'];
    $_SESSION['selected_so_number'] = $_GET['SONumber'];
    if (isset($_SESSION['selected_so_detail_item_issue'])) {//Unset the issued item list for a new order. Else the previously issued items will display again.
        unset($_SESSION['selected_so_detail_item_issue']);
    }
	handle_new_order();
}

//-----------------------------------------------------------------------------------------------
global $selected_id;

function itemcode($result)
{
    return $result["item_code"];
}
function description($result)
{
    return $result["description"];
}
function category($result)
{
    return $result["category_description"];
}
function qty($result)
{
    return $result["quantity_ordered"];
}

//29072017::Ticket#361:: Capture item weight in Service Order Transactions
function weight($result)
{
    return $result["unit_weight_ordered"];
}

function unit($result)
{
    return $result["units"];
}
function price($result)
{
    return $result["unit_service_price"];
}
function req_by($result)
{
    return $result["required_by"];
}
function line_total($result)
{
    return $result["quantity_ordered"] * $result["unit_service_price"];
}
function qty_recvd($result)
{
    return $result["quantity_received"];
}
// function select_link($row) {
//     //return button("Select".$row["leadid"], $row["leadid"], '', ICON_ADD, 'selector');
//     return button('Select'.$row["so_detail_item"], _("Select"), _("Select"), ICON_EDIT);
// }
function rec_checkbox ($row)
{
    if ($row["quantity_ordered"] - $row["quantity_received"] > 0)
    {
        $name = "rec_" . $row['so_detail_item'];
        $hidden = 'last[' . $row['so_detail_item'] . ']';
        //$value = $row['approved'] != 0;
        //$value = $_SESSION['selected_so_detail_item'][$row['so_detail_item']];
        
        if ($row['so_detail_item'] == $_SESSION['selected_so_detail_item_issue'])
            $value = 1;
        else 
            $value = 0;
        // save also in hidden field for testing during 'Approval'
        return checkbox(null, $name, $value, true, _('Select this line item')) .
        hidden($hidden, $value, false);
    }
}
//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag ($so_detail_item)
{
    global $Ajax;

    $selected_value = check_value("rec_" . $so_detail_item);
    $_SESSION['selected_so_detail_item'][$so_detail_item] = $selected_value;
    if ($selected_value == 1)
        $_SESSION['selected_so_detail_item_issue'] = $so_detail_item;
    else 
        $_SESSION['selected_so_detail_item_issue'] = 0;
    
    return true;
}

$selected_line_id = find_submit('_rec_');
if ($selected_line_id != - 1)
{
    change_tpl_flag($selected_line_id);
    $Ajax->activate('_page_body');
}


hidden('so_number');//Hidden variable to track current SO Number across item issues.
//-----------------------------------------------------------------------------------------------
//Addition starts here

$service_order = new service_order;
read_so($_SESSION['issue_items']->order_id, $service_order);
display_so_issue_summary($service_order, true);
display_heading(_("Service Order Items"));

$sql = get_sql_for_so_items($_SESSION['issue_items']->order_id);

$cols = array(
        _("Item Code") => array('fun'=>'itemcode'),
        _("Item Description") => array('fun'=>'description'),
        _("Category") => array('fun'=>'category'),
        _("Quantity") => array('fun'=>'qty'),
        _("Unit") => array('fun'=>'unit'),
        _("Weight(Kg)") => array('fun'=>'weight'),
        _("Price") => array('type'=>'amount', 'fun'=>'price'),
        //_("Pkg Quantity") => array('fun'=>'pkg_qty'),
        //_("Pkg Unit") => array('fun'=>'pkg_unit'),
        _("Required By") => array('type'=>'date', 'fun'=>'req_by'),
        _("Line Total") => array('type'=>'amount', 'fun'=>'line_total'),
        _("Quantity Received") => array('fun'=>'qty_recvd'),
        //_("Select") => array('insert'=>true, 'fun'=>'select_link'),
        _("Select") => array('align' => 'center', 'insert' => true, 'fun' => 'rec_checkbox'
        )
        
);
$table =& new_db_pager('sod_tbl', $sql, $cols, 'so_details');
$table->width = "85%";

display_db_pager($table);

hidden('selected_id', $selected_id);

//Addition ends here
echo "<br>";

start_table(TABLESTYLE, "width=90%", 10);

echo "<tr><td>";
display_so_items_current_issues(_("Issued Items"));
echo "</td></tr>";

echo "<tr><td>";
display_so_issue_items(_("Items to Issue"), $_SESSION['issue_items']);
issue_so_options_controls();
echo "</td></tr>";

end_table();
echo "<br>";
submit_center('Process', _("Process Issue"), true, '', 'default');

end_form();

//------------------------------------------------------------------------------------------------

end_page();

?>
