<?php
/**********************************************************************
 YIS::Added::23022017
 10032017::Use Dimension Units to auto calculate quantity required and wastage option
 28032017::Show current issues list
 29072017::Ticket#361:: Capture item weight in Service Order Transactions
 25082017::Ticket#392: Service Order Item Issue using Product Catalog List
 06102017::Ticket#439: Modify Item Data Sheet configuration to use % by weight or size
 11102017::Ticket#442: Show consolidated view of issued items in Service Order issue - NEW
 12102017::Ticket#427: Service Order Issue - Add wastage & Round values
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

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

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
	
	//Check if atleast one line item has quantity greater than zero
	$so_item_info = get_so_item($_SESSION['selected_so_detail_item_issue']);
	$selected_item = $so_item_info["item_code"];
	$datasheet_items = get_datasheet_item($selected_item);
	$quantity_ok = false;
	while ($datasheet_item=db_fetch($datasheet_items))
	{
	    $item_code = $datasheet_item['component'];
	    //Check if quantity entered is greater than zero
	    if ($_POST['qty_' . $item_code] > 0)
	    {
	        $quantity_ok = true;
	    }
	    if ($quantity_ok)
	    {
	        continue;
	    }
	}
	if (!$quantity_ok)
	{
	    display_error(_("Enter quantity for atleast one item row."));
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

//12102017::Ticket#427: Service Order Issue - Add wastage & Round values
if (isset($_POST['Process']) && can_process())
{
    //First add the non-zero line items to the cart
    $so_item_info = get_so_item($_SESSION['selected_so_detail_item_issue']);
    $selected_item = $so_item_info["item_code"];
    $quantity_ordered = $so_item_info["quantity_ordered"];
    $datasheet_items = get_datasheet_item($selected_item);
    while ($datasheet_item=db_fetch($datasheet_items))
    {
        $item_code = $datasheet_item['component'];
        //Check if quantity entered is greater than zero
        if ($_POST['qty_' . $item_code] > 0)
        {
            // 	    $current_qty_issue = $_POST['qty_' . $item_code];
            // 	    $current_wht_issue = $_POST['wht_' . $item_code];
            // 	    $current_issue_cost = $_POST['cost_' . $item_code];
            $current_qty_issue = input_num('qty_' . $item_code);
            $current_qty_wastage = input_num('qty_wst_' . $item_code);
            $current_wht_issue = input_num('wht_' . $item_code);
            $current_wht_wastage = input_num('wht_wst_' . $item_code);
            $current_issue_cost = input_num('cost_' . $item_code);
            if ($current_qty_issue!= 0)
            {
                $new_current_qty_issue = 0;
                $new_current_wht_issue = 0;
                $new_current_qty_issue = $current_qty_wastage > 0 ? $current_qty_issue + $current_qty_issue * $current_qty_wastage * .01 : $current_qty_issue;
                
//                 if ($current_qty_wastage > 0)
//                 {
//                     $new_current_qty_issue = $current_qty_issue + $current_qty_issue * $current_qty_wastage * .01;
//                 } else {
//                     $new_current_qty_issue = $current_qty_issue;
//                 }
                
                $new_current_wht_issue = $current_wht_issue > 0 ? $current_wht_issue + $current_wht_issue * $current_wht_wastage * .01 : $current_wht_issue;
//                 if ($current_wht_wastage > 0)
//                 {
//                     $new_current_wht_issue = $current_wht_issue + $current_wht_issue * $current_wht_wastage * .01;
//                 } else {
//                     $new_current_wht_issue = $current_wht_issue;
//                 }
                
                //add_to_so_issue($_SESSION['issue_items'], $item_code, $current_qty_issue, $current_issue_cost, 0, $current_wht_issue);
                add_to_so_issue($_SESSION['issue_items'], $item_code, $new_current_qty_issue, $current_issue_cost, $current_qty_wastage > 0 ? $current_qty_wastage : 0, $new_current_wht_issue);
            }
            
        }
    }
    
    //Add the service order issue now
    $trans_no = add_service_order_issue($_SESSION['issue_items']->order_id,
            $_POST['ref'], $_POST['IssueType'], $_SESSION['selected_so_detail_item_issue'], $_POST['supplier_id'], $_SESSION['issue_items']->line_items,
            $_POST['Location'], $_POST['WorkCentre'], $_POST['date_'], $_POST['memo_']);
    
//     $failed_data = add_service_order_issue($_SESSION['issue_items']->order_id,
//             $_POST['ref'], $_POST['IssueType'], $_SESSION['selected_so_detail_item_issue'], $_POST['supplier_id'], $_SESSION['issue_items']->line_items,
//             $_POST['Location'], $_POST['WorkCentre'], $_POST['date_'], $_POST['memo_']);
// 	if ($failed_data != null) 
// 	{
// 		display_error(_("The process cannot be completed because there is an insufficient total quantity for a component.") . "<br>"
// 		. _("Component is :"). $failed_data[0] . "<br>"
// 		. _("From location :"). $failed_data[1] . "<br>");
// 	} 
// 	else 
// 	{
	    //20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
        $dimension_id = ($_SESSION['issue_items']->dimension_id != null? $_SESSION['issue_items']->dimension_id:0);
        add_wf_request(ST_SOISSUE, $trans_no, $_POST['supplier_id'], $dimension_id);
        meta_forward($_SERVER['PHP_SELF'], "AddedID=".$_SESSION['issue_items']->order_id);//Forward to same page, so that the user can continue issue.
// 	}
	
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

echo "<br>";

start_table(TABLESTYLE, "width=95%", 10);

echo "<tr><td>";
display_product_catalog_for_issue($selected_id, _("Product Catalog for Issue"));
echo "</td></tr>";

end_table();
echo "<br>";
submit_center('Process', _("Process Issue"), true, '', 'default');
echo "<br>";

start_table(TABLESTYLE, "width=60%", 10);

echo "<tr><td>";
display_so_items_current_issues(_("Issued Items"));
//11102017::Ticket#442: Show consolidated view of issued items in Service Order issue - NEW
//display_so_items_current_issues_summary(_("Issued Items Summary"));
echo "</td></tr>";

end_table();

end_form();

//------------------------------------------------------------------------------------------------

end_page();

?>
