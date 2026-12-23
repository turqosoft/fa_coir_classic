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
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 */
$page_security = 'SA_MANUFISSUE';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/manufacturing/includes/manufacturing_db.inc");
include_once($path_to_root . "/manufacturing/includes/manufacturing_ui.inc");
include_once($path_to_root . "/manufacturing/includes/stuffing_order_issue_ui.inc");

include_once($path_to_root . "/manufacturing/includes/db/stuffing_order_issues_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/custom_stuffing_order_db.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");
$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Issue/Return Items to Stuffing Order"), false, false, "", $js);

//-----------------------------------------------------------------------------------------------
if (isset($_GET['AddedID'])) 
{
	$id = $_GET['AddedID'];
   	display_notification(_("The stuffing order issue has been entered."));

   	display_note(get_manufacturing_trans_view_str(ST_STUFFINGORDER_ISSUE, $id, _("View this Stuffing Issue")));
   	display_note((print_document_link($id , _("Issued Stuffing Order - Out Pass"),true, ST_STUFFINGORDER_ISSUE)));
   	hyperlink_no_params("inquiry/stuffing_order_search.php", _("Select another &Stuffing Order to Process"));

	display_footer_exit();
}
if (isset($_GET['ReturnID']))
{
    $return_id = $_GET['ReturnID'];
    display_notification(_("Return Items to Stuffing Order has been processed."));
    
    display_note(get_manufacturing_trans_view_str(ST_STUFFINGORDER_ISSUE_RETURN, $return_id, _("View this Stuffing Issue Return")));
    
    display_note((print_document_link($return_id . "-" . ST_STUFFINGORDER_ISSUE_RETURN, _("Return Stuffing Order Issued Items - In Pass"),
        true, ST_STUFFINGORDER_ISSUE_RETURN)));
    
    hyperlink_no_params("inquiry/issued_stuffing_order_search.php", _("Select another &Stuffing Order Issue to Process"));
    
//     display_note((print_document_link($id , _("Issued Stuffing Order - Out Pass"),true, ST_STUFFINGORDER_ISSUE)));
    
    display_footer_exit();
}
//--------------------------------------------------------------------------------------------------

function line_start_focus() {
  global 	$Ajax;

  $Ajax->activate('items_table');
  set_focus('_stock_id_edit');
}

//--------------------------------------------------------------------------------------------------
//--------------------
function handle_new_order()
{
	if (isset($_SESSION['issue_items']))
	{
		$_SESSION['issue_items']->clear_items();
		unset ($_SESSION['issue_items']);
	}

     $_SESSION['issue_items'] = new items_cart(ST_STUFFINGORDER_ISSUE);
     $_SESSION['issue_items']->order_id = $_GET['trans_no'];
//      $_SESSION['issue_items']->issue_id = $_GET['issue_no'];
}
// function handle_new_order_return()
// {
//     error_log("inside return items------------------");
//     if (isset($_SESSION['issue_items_return']))
//     {
//         $_SESSION['issue_items_return']->clear_items();
//         unset ($_SESSION['issue_items_return']);
//     }
    
//     $_SESSION['issue_items_return'] = new items_cart(ST_STUFFINGORDER_ISSUE_RETURN);
//     $_SESSION['issue_items_return']->order_no = $_GET['trans_no'];
//     $_SESSION['issue_items_return']->issue_id = $_GET['issue_no'];
// }

//-----------------------------------------------------------------------------------------------

function can_process()
{
	global $Refs;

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

	if (!is_new_reference($_POST['ref'], ST_STUFFINGORDER_ISSUE)) 
	{
		display_error(_("The entered reference is already in use."));
		set_focus('ref');
		return false;
	}
// 	if (!is_new_reference($_POST['ref'], ST_STUFFINGORDER_ISSUE_RETURN))
// 	{
// 	    display_error(_("The entered reference is already in use."));
// 	    set_focus('ref');
// 	    return false;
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

function can_process_return()
{
    global $Refs;
    
    if (!is_date($_POST['date_']))
    {
        display_error(_("The entered date for the issue return is invalid."));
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
    
    if (!is_new_reference($_POST['ref'], ST_STUFFINGORDER_ISSUE_RETURN))
    {
        display_error(_("The entered reference is already in use."));
        set_focus('ref');
        return false;
    }

    //Check if returning more than issued quantity
    $stuffing_order_issues_return = get_stuffing_order_issue_items_return_details($_POST['issue_no']);
    while ($issue_item_return = db_fetch($stuffing_order_issues_return)) {
        $stock_id =  $issue_item_return['stock_id'];
        $entered_qty = $_POST['return_qty' . $stock_id];
        $issued_quantity = $issue_item_return['qty_issued'];
        $returned_quantity = $issue_item_return['return_qty'];
        error_log("Quantity Check for : " . $stock_id . " Issued : " . $issued_quantity . "     Returned : " . $returned_quantity . "     Returning : " . $entered_qty);
        if ($entered_qty > ($issued_quantity-$returned_quantity)) {
            display_error(_("The entered quantity is more than issued quantity."));
            set_focus('return_qty' .  $stock_id);
            return false;
        }
    }
    
    return true;
}


if (isset($_POST['Process']) && can_process())
{
    $failed_item = add_stuffing_order_issue($_SESSION['issue_items']->order_id,
            $_POST['ref'], $_POST['IssueType'], $_SESSION['issue_items']->line_items,
            $_POST['Location'], $_POST['date_'], $_POST['memo_']);
    
    meta_forward($_SERVER['PHP_SELF'], "AddedID=$failed_item");
	
// 	if ($failed_data != null) 
// 	{
// 		display_error(_("The process cannot be completed because there is an insufficient total quantity for a component.") . "<br>"
// 		. _("Component is :"). $failed_data[0] . "<br>"
// 		. _("From location :"). $failed_data[1] . "<br>");
// 	} 
// 	else 
// 	{
// 		meta_forward($_SERVER['PHP_SELF'], "AddedID=".$_SESSION['issue_items']->order_id);
// 	}

} /*end of process credit note */

if (isset($_POST['ProcessReturn']) && can_process_return())
{
    begin_transaction();
    //First insert the header
    $stuffing_order_header = get_stuffing_orders_header($_SESSION['issue_items']->order_id);
    $myrow = db_fetch($stuffing_order_header);
    
    $result = get_stuffing_order_issued($_POST['issue_no'],ST_STUFFINGORDER_ISSUE);
    
    $insert_id = add_stuffing_order_return_header($_SESSION['issue_items']->order_id,$_POST['ref'],$_POST['date_'], $result['loc_code'], $_POST['IssueType'], $_POST['memo_']);
    
    //Now insert the details
    $stuffing_order_issues_return = get_stuffing_order_issue_items_return_details($_POST['issue_no']);
    while ($issue_item_return = db_fetch($stuffing_order_issues_return)) {
        $stock_id =  $issue_item_return['stock_id'];
        $entered_qty = $_POST['return_qty' . $stock_id];
        if ($entered_qty > 0) {
            add_stuffing_order_return($issue_item_return['id'], $issue_item_return['loc_code'], $_POST['date_'], 
                $_POST['memo_'], $stock_id, $issue_item_return['qty_issued'],$entered_qty, $insert_id,$issue_item_return['rate']);
        }
    }
    
    commit_transaction();
    meta_forward($_SERVER['PHP_SELF'], "ReturnID=$insert_id");
}

//---------------------------------------------------------------------------------------------------
// if (isset($_POST['ProcessReturn']) && can_process_return())
// {
//     $stuffing_order_issues_return = get_stuffing_order_issue_items_return_details($_POST['issue_no']);
//    $trans_no = get_next_trans_no(ST_STUFFINGORDER_ISSUE_RETURN);
// //    $trans_type = ST_STUFFINGORDER_ISSUE_RETURN;
    
//    while ($issue_item_return = db_fetch($stuffing_order_issues_return)) {
//        $stock_id =  $issue_item_return['stock_id'];
//         $entered_qty = $_POST['return_qty' . $stock_id];
//         error_log("inside while----1-----".$entered_qty);
//         if ($entered_qty > 0) {
//             //First insert the returned detail transaction
//             $return_item = add_stuffing_order_return($issue_item_return['so_stuffed_id'],$_POST['ref'], 
//                 $_POST['date_'], $issue_item_return['id'], $issue_item_return['loc_code'],$_POST['IssueType'],$_POST['memo_'],
//                 $stock_id, $issue_item_return['issue_id'],$issue_item_return['qty_issued'],$entered_qty,
//                  $trans_no,$issue_item_return['rate']);
//         }
//     }

//     meta_forward($_SERVER['PHP_SELF'], "ReturnID=$return_item");
// }
// //-----------------------------------------------------------------------------------------------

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

// //-----------------------------------------------------------------------------------------------

function handle_update_item()
{
    if($_POST['UpdateItem'] != "" && check_item_data())
    {
		$id = $_POST['LineNo'];
    	$_SESSION['issue_items']->update_cart_item($id, input_num('qty'), input_num('std_cost'));
    }
	line_start_focus();
}

// //-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
	$_SESSION['issue_items']->remove_from_cart($id);
	line_start_focus();
}

// //-----------------------------------------------------------------------------------------------

function handle_new_item()
{
// 	display_warning(sprintf(_("YIS::work_order_issue.php::handle_new_item:::: %s "), "NEW"));
	if (!check_item_data())
		return;

	add_to_stuffing_order($_SESSION['issue_items'], $_POST['stock_id'], input_num('qty'),
		 input_num('std_cost'));
	line_start_focus();
}

// //-----------------------------------------------------------------------------------------------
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

if (isset($_GET['trans_no']) && $_GET['issue_no'] == null)
{
	handle_new_order();
	display_stuffing_order_header($_SESSION['issue_items']->order_id);
	echo "<br>";
	
	display_stuffing_order_details($_SESSION['issue_items']->order_id);
	echo "<br>";
	
	display_current_issues(_("Issued Items"),$_SESSION['issue_items']->order_id);
	echo "<br>";
}
if ( isset($_GET['trans_no']) && isset($_GET['issue_no']))
{
//     handle_new_order_return();
    $trans_id = $_GET['trans_no'];
    $issue_no = $_GET['issue_no'];
//     display_stuffing_order_header($_SESSION['issue_items_return']->order_no);
    display_stuffing_order_header($trans_id);
    echo "<br>";
    
    display_stuffing_order_details($trans_id);
    echo "<br>";
    
    display_current_issues(_("Issued Items"),$trans_id);
    echo "<br>";
}else {
    $trans_id = $_POST['trans_id'];
    $issue_no = $_POST['issue_no'];
}
//-----------------------------------------------------------------------------------------------
// display_stuffing_order_header($_SESSION['issue_items']->order_id);
// echo "<br>";

// display_stuffing_order_details($_SESSION['issue_items']->order_id);
// echo "<br>";

start_form();
if ($issue_no != null) {
    hidden('issue_no', $issue_no);
}
start_table(TABLESTYLE, "width=90%", 10);

if($_GET['issue_no'] == null){
    echo "<tr><td>";
    display_stuffing_order_issue_items(_("Items to Issue/Return"), $_SESSION['issue_items']);
    stuffing_order_issue_options_controls();
    echo "</td></tr>";
    end_table();
    echo "<br>";
    submit_center('Process', _("Process Issue"), true, '', 'default');
}else{
    echo "<tr><td>";
//     display_stuffing_order_items_return_issues(_("Items to Issue/Return"), $_SESSION['issue_items_return']->issue_id);
//     stuffing_order_issue_options_controls($_GET['issue_no']);
    display_stuffing_order_items_return_issues(_("Items to Issue/Return"), $issue_no);
    stuffing_order_issue_options_controls($issue_no);
    echo "</td></tr>";
    end_table();
    echo "<br>";
    submit_center('ProcessReturn', _("Process Return"), true, '', 'default');
}

// end_table();
// echo "<br>";
// submit_center('Process', _("Process Issue"), true, '', 'default');

end_form();

//------------------------------------------------------------------------------------------------

end_page();

?>
