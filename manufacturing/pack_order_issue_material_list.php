<?php
/**********************************************************************
    Added::30052018::Ticket#737: Packing management
***********************************************************************/
$page_security = 'SA_WORKORDERENTRY';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/items_cart.inc");

include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/manufacturing/includes/db/pack_db.inc");
include_once($path_to_root . "/inventory/includes/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");

include_once($path_to_root . "/manufacturing/includes/pack_order_issue_ui.inc");



$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();
page(_($help_context = "Issue Packing Materials"), false, false, "", $js);

//-----------------------------------------------------------------------------------------------

check_db_has_costable_items(_("There are no inventory items defined in the system which can be adjusted (Purchased or Manufactured)."));

//-----------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) 
{
	$trans_no = $_GET['AddedID'];
	$trans_type = ST_PACKING_ISSUE;

	display_notification_centered(_("Packing issue has been processed"));
	display_note(get_trans_view_str($trans_type, $trans_no, _("&View this issue")));

	display_note(get_gl_view_str($trans_type, $trans_no, _("View the GL &Postings for this Issue")), 1, 0);

	hyperlink_no_params($_SERVER['PHP_SELF'], _("Enter &Another Issue"));

	display_footer_exit();
}

if (isset($_SESSION['PKNumber']) && !isset($_GET['NewIssue']))
{
    $pk_order_no = $_SESSION['PKNumber'];
} else if ((!isset($_GET['PKNumber']) || $_GET['PKNumber'] == 0))
{
    die (_("This page can only be opened if a Packing Order has been selected. Please select a Packing Order first."));
} else {
    unset ($_SESSION['PKNumber']);
    $pk_order_no = $_GET['PKNumber'];
    $_SESSION['PKNumber'] = $pk_order_no;
}

//--------------------------------------------------------------------------------------------------

function line_start_focus() {
  global 	$Ajax;

  $Ajax->activate('items_table');
  set_focus('_stock_id_edit');
}
//-----------------------------------------------------------------------------------------------

function handle_new_order()
{
	if (isset($_SESSION['pak_issue_items']))
	{
		$_SESSION['pak_issue_items']->clear_items();
		unset ($_SESSION['pak_issue_items']);
	}

    $_SESSION['pak_issue_items'] = new items_cart(ST_PACKING_ISSUE);
    
	$_POST['IssueDate'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['IssueDate']))
		$_POST['IssueDate'] = end_fiscalyear();
	$_SESSION['pak_issue_items']->tran_date = $_POST['IssueDate'];	
}

//-----------------------------------------------------------------------------------------------

function can_process()
{
    error_log("pack_order_issue_material_list.php::can_process()::1");
	$issue = &$_SESSION['pak_issue_items'];

	if (count($issue->line_items) == 0)	{
		display_error(_("You must enter at least one non empty item line."));
		set_focus('stock_id');
		return false;
	}
	error_log("pack_order_issue_material_list.php::can_process()::2");
	if (!is_date($_POST['IssueDate'])) 
	{
		display_error(_("The entered date for the issue is invalid."));
		set_focus('IssueDate');
		return false;
	} 
	elseif (!is_date_in_fiscalyear($_POST['IssueDate'])) 
	{
		display_error(_("The entered date is not in fiscal year."));
		set_focus('IssueDate');
		return false;
	} else {
		$failed_item = $issue->check_qoh($_POST['StockLocation'], $_POST['IssueDate'], false);
		if ($failed_item >= 0) 
		{
			$line = $issue->line_items[$failed_item];
    		display_error(_("The issue cannot be processed because an issue item would cause a negative inventory balance :") .
    			" " . $line->stock_id . " - " .  $line->item_description);
			$_POST['Edit'.$failed_item] = 1; // enter edit mode
			unset($_POST['Process']);
		return false;
		}
	}
	error_log("pack_order_issue_material_list.php::can_process()::3");
	return true;
}

//-------------------------------------------------------------------------------

if (isset($_POST['Process']) && can_process()){
    $trans_no = add_pack_order_issue($_SESSION['PKNumber'],
            $_POST['IssueType'], $_SESSION['pak_issue_items']->line_items,
            $_POST['StockLocation'], $_POST['IssueDate'], $_POST['memo_']);
//     if ($failed_data != null)
//     {
//         display_error(_("The process cannot be completed because there is an insufficient total quantity for a component.") . "<br>"
//                 . _("Component is :"). $failed_data[0] . "<br>"
//                 . _("From location :"). $failed_data[1] . "<br>");
//     }
//     else
//     {
//         meta_forward($_SERVER['PHP_SELF'], "AddedID=".$_SESSION['pak_issue_items']->order_id);
//     }
    
    
// 	$trans_no = add_stock_adjustment($_SESSION['pak_issue_items']->line_items,
// 		$_POST['StockLocation'], $_POST['AdjDate'],	$_POST['type'], $_POST['Increase'],
// 	        $_POST['ref'], $_POST['memo_']);
	new_doc_date($_POST['IssueDate']);
	$_SESSION['pak_issue_items']->clear_items();
	unset($_SESSION['pak_issue_items']);

   	meta_forward($_SERVER['PHP_SELF'], "AddedID=$trans_no");
} /*end of process credit note */

//-----------------------------------------------------------------------------------------------

function check_item_data()
{
	if (!check_num('qty',0))
	{
		display_error(_("The quantity entered is negative or invalid."));
		set_focus('qty');
		return false;
	}

	if (input_num('qty') == 0)
	{
	    display_error(_("The quantity entered is invalid."));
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

function handle_update_item()
{
    if($_POST['UpdateItem'] != "" && check_item_data())
    {
		$id = $_POST['LineNo'];
    	$_SESSION['pak_issue_items']->update_cart_item($id, input_num('qty'), 
    	        input_num('std_cost'), 0, 0, 0);
    }
	line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_delete_item($id)
{
	$_SESSION['pak_issue_items']->remove_from_cart($id);
	line_start_focus();
}

//-----------------------------------------------------------------------------------------------

function handle_new_item()
{
	if (!check_item_data())
		return;
	add_to_order($_SESSION['pak_issue_items'], $_POST['stock_id'], 
	        input_num('qty'), input_num('std_cost'));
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

if (isset($_GET['NewIssue']) || !isset($_SESSION['pak_issue_items']))
{
	handle_new_order();
}

//-----------------------------------------------------------------------------------------------
start_form();

display_pk_order_header($pk_order_no);

start_outer_table(TABLESTYLE, "width=70%", 10);

display_pack_order_issue_items(_("Issue Materials"), $_SESSION['pak_issue_items'], $pk_order_no);

pack_order_issue_options_controls();

end_outer_table(1, false);

submit_center_first('Update', _("Update"), '', null);
submit_center_last('Process', _("Process Issue"), '', 'default');

display_pk_order_previous_issues($pk_order_no);

end_form();
end_page();

?>
