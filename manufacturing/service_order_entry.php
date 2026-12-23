<?php
/**********************************************************************
 YIS::Added::23022017
 07032017::Remove package
 17052017::Ticket#274-Ability to clone a service order
 21072017::Ticket#346: Custom reference numbering for all transactions - removed multiuser support check
 29072017::Ticket#361: Capture item weight in Service Order Transactions
 23082017::Ticket#387: Use Manufacturing UOM for item in Service Order
 24082017::Ticket#389: Ability to create Service Order from Sales Order
 30092017::Ticket#432: Move Work Flow requests from Trigger to code
 10052018:Ticket#681: Service order settlement report not showing issued materials on cancelling a line item on order
 24092018::Ticket#866: Ability to close a service order v2
 29042020::Bug #251 - 5. [8]Cancellation of Service Order: Show confirmation box.
 ***********************************************************************/
$path_to_root = "..";
$page_security = 'SA_WORKORDERENTRY';
include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/manufacturing/includes/servicing_ui.inc");
include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");



set_page_security( @$_SESSION['SO']->trans_type,
	array(	ST_SERVICEORDER => 'SA_PURCHASEORDER'),
	array(	'NewOrder' => 'SA_PURCHASEORDER',
			'ModifyOrderNumber' => 'SA_PURCHASEORDER',
	        'SalesOrderNumber' => 'SA_PURCHASEORDER',//24082017::Ticket#389: Ability to create Service Order from Sales Order
			'AddedID' => 'SA_PURCHASEORDER')
);

$js = '';
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();

if (isset($_GET['ModifyOrderNumber']) && is_numeric($_GET['ModifyOrderNumber'])) {
	$_SESSION['page_title'] = _($help_context = "Modify Service Order #") . $_GET['ModifyOrderNumber'];
	create_new_so(ST_SERVICEORDER, $_GET['ModifyOrderNumber']);
	copy_from_cart();
} elseif (isset($_GET['NewOrder'])) {
	$_SESSION['page_title'] = _($help_context = "Service Order Entry");
	create_new_so(ST_SERVICEORDER, 0);
	copy_from_cart();
} elseif (isset($_GET['CloneOrder'])) {
    $_SESSION['page_title'] = _($help_context = "Service Order Entry");
    create_new_so(ST_SERVICEORDER, $_GET['CloneOrderNumber'], 1);
    copy_from_cart();
} elseif (isset($_GET['SalesOrderNumber']) && isset($_GET['BatchSO']) && is_numeric($_GET['SalesOrderNumber'])) {//24082017::Ticket#389: Ability to create Service Order from Sales Order
    $_SESSION['page_title'] = _($help_context = "Batch SO for  Sales Order #") . $_GET['SalesOrderNumber'];
    create_new_so(ST_SERVICEORDER, 0, 0, $_GET['SalesOrderNumber']);
    copy_from_cart();
}

page($_SESSION['page_title'], false, false, "", $js);

//---------------------------------------------------------------------------------------------------

check_db_has_suppliers(_("There are no suppliers defined in the system."));

check_db_has_purchasable_items(_("There are no purchasable inventory items defined in the system."));

//---------------------------------------------------------------------------------------------------------------

if (isset($_GET['AddedID'])) 
{
	$order_no = $_GET['AddedID'];
	$trans_type = ST_SERVICEORDER;	

	if (!isset($_GET['Updated']))
		display_notification_centered(_("Service Order has been entered"));
	else
		display_notification_centered(_("Service Order has been updated") . " #$order_no");
	display_note(get_trans_view_str($trans_type, $order_no, _("&View this order")), 0, 1);

	display_note(print_document_link($order_no, _("&Print This Service Order"), true, $trans_type), 0, 1);

	display_note(print_document_link($order_no, _("&Email This Service Order"), true, $trans_type, false, "printlink", "", 1));

	//hyperlink_params($path_to_root . "/manufacturing/so_receive_items.php", _("&Receive Items on this Service Order"), "SONumber=$order_no");

	hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Service Order"), "NewOrder=yes");
	
	hyperlink_no_params($path_to_root."/manufacturing/inquiry/so_search.php", _("Select An &Outstanding Service Order"));
	
	display_footer_exit();	

}

if (isset($_GET['ClosedID']))
{
    $order_no = $_GET['ClosedID'];
    $trans_type = ST_SERVICEORDER;
    
    if (!isset($_GET['ClosedID']))
        display_notification_centered(_("No action"));
    else
        display_notification_centered(_("Service Order has been closed") . " #$order_no");
            
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Service Order"), "NewOrder=yes");
            
    hyperlink_no_params($path_to_root."/manufacturing/inquiry/so_search.php", _("Select An &Outstanding Service Order"));
            
    display_footer_exit();
}

//29042020::Bug #251 - 5. [8]Cancellation of Service Order: Show confirmation box.
if (isset($_GET['CancelledID']))
{
    $order_no = $_GET['CancelledID'];
    $trans_type = ST_SERVICEORDER;
    
    display_notification_centered(_("Service Order has been cancelled") . " #$order_no");
    
    hyperlink_params($_SERVER['PHP_SELF'], _("Enter &Another Service Order"), "NewOrder=yes");
    
    hyperlink_no_params($path_to_root."/manufacturing/inquiry/so_search.php", _("Select An &Outstanding Service Order"));
    
    display_footer_exit();
}

//--------------------------------------------------------------------------------------------------
//17052017::Ticket#???-Ability to clone a service order
if (get_post('clone')) {
    $selected_order_no = $_SESSION['SO']->order_no;
    unset($_SESSION['SO']);
    meta_forward($_SERVER['PHP_SELF'], "CloneOrderNumber=$selected_order_no&CloneOrder=Yes");
}

//------------------------------------------------------------------------------------


function line_start_focus() {
  global 	$Ajax;

  $Ajax->activate('items_table');
  set_focus('_stock_id_edit');
}
//--------------------------------------------------------------------------------------------------

function unset_form_variables() {
	unset($_POST['stock_id']);
    unset($_POST['qty']);
    unset($_POST['price']);
    unset($_POST['req_del_date']);
}

//---------------------------------------------------------------------------------------------------
//10052018:Ticket#681: Service order settlement report not showing issued materials on cancelling a line item on order
function handle_delete_item($line_no)
{
	if($_SESSION['SO']->some_already_received($line_no) == 0)
	{
		$_SESSION['SO']->remove_from_order($line_no);
		unset_form_variables();
	} 
	else 
	{
		display_error(_("This item cannot be deleted because some of it has already been received."));
	}	
    line_start_focus();
}

//---------------------------------------------------------------------------------------------------
//24092018::Ticket#866: Ability to close a service order v2
function handle_close_so()
{
    global $path_to_root;
    if($_SESSION['SO']->order_no != 0)
    {
        close_so($_SESSION['SO']->order_no);
    } else {
        unset($_SESSION['SO']);
        meta_forward($path_to_root.'/index.php','application=manuf');
    }
    $closed_order = $_SESSION['SO']->order_no;
    
    unset($_SESSION['SO']);
    meta_forward($_SERVER['PHP_SELF'], "ClosedID=$closed_order&Updated=1");
}
//29042020::Bug #251 - 5. [8]Cancellation of Service Order: Show confirmation box.
function handle_cancel_so()
{
	global $path_to_root;
	$cancelled_order_no = 0;
	
	//need to check that not already dispatched or invoiced by the supplier
	if(($_SESSION['SO']->order_no != 0) && 
		$_SESSION['SO']->any_already_received() == 1)
	{
		display_error(_("This order cannot be cancelled because some of it has already been received.") 
			. "<br>" . _("The line item quantities may be modified to quantities more than already received. prices cannot be altered for lines that have already been received and quantities cannot be reduced below the quantity already received."));
		return;
	}
	if($_SESSION['SO']->order_no != 0)
	{
	    $cancelled_order_no = $_SESSION['SO']->order_no;
		delete_so($_SESSION['SO']->order_no);
	} else {
		unset($_SESSION['SO']);
		meta_forward($path_to_root.'/index.php','application=manuf');
	}
	$_SESSION['SO']->clear_items();
	$_SESSION['SO'] = new service_order;
	unset($_SESSION['SO']);
	display_notification(_("This service order has been cancelled."));
	hyperlink_params($path_to_root . "/manufacturing/service_order_entry.php", _("Enter a new service order"), "NewOrder=Yes");
	echo "<br>";
	hyperlink_params($path_to_root . "/manufacturing/inquiry/so_search_completed.php?", _("Back"), "");
	meta_forward($_SERVER['PHP_SELF'], "CancelledID=$cancelled_order_no");
	display_footer_exit();	
}

//---------------------------------------------------------------------------------------------------
function check_data()
{
	if(!get_post('stock_id_text', true)) {
		display_error( _("Item description cannot be empty."));
		set_focus('stock_id_edit');
		return false;
	}

	$dec = get_qty_dec($_POST['stock_id']);
	$min = 1 / pow(10, $dec);
	
    if (!check_num('price', 0))
    {
	   	display_error(_("The price entered must be numeric and not less than zero."));
		set_focus('price');
	   	return false;	   
    }
//     if ($_SESSION['SO']->trans_type == ST_SERVICEORDER && !is_date($_POST['req_del_date'])){
//     		display_error(_("The date entered is in an invalid format."));
// 		set_focus('req_del_date');
//    		return false;    	 
//     }
    
//     if ($_SESSION['SO']->trans_type != ST_SERVICEORDER && !check_num('landed', 0))
//     {
//     	display_error(_("The landed value entered must be numeric and not less than zero."));
//     	set_focus('landed');
//     	return false;
//     }
//     if ($_SESSION['SO']->trans_type != ST_SERVICEORDER && !check_num('passed', 0))
//     {
//     	display_error(_("The passed value entered must be numeric and not less than zero."));
//     	set_focus('passed');
//     	return false;
//     }
//     if ($_SESSION['SO']->trans_type != ST_SERVICEORDER && !check_num('rejected', 0))
//     {
//     	display_error(_("The rejected value entered must be numeric and not less than zero."));
//     	set_focus('rejected');
//     	return false;
//     }
    
     
    return true;	
}

//---------------------------------------------------------------------------------------------------
//YIS::Modified::13042014
//YIS::Modified::10082016::#67 - Use dimension for quantity calculation
//07032017::Do not use dimension
//29072017::Ticket#361:: Capture item weight in Service Order Transactions
//05102017::Ticket#433: Show service tax details in Service Order
function handle_update_item()
{
    $allow_update = check_data(); 

	if ($allow_update)
	{
	    if ($_SESSION['SO']->line_items[$_POST['line_no']]->qty_received > input_num('qty'))
		{
			display_error(_("You are attempting to make the quantity ordered a quantity less than has already been received.  This is prohibited."));
			set_focus('qty');
			return;
		}
		$_SESSION['SO']->update_order_item($_POST['line_no'], input_num('qty'), input_num('price'),
		        @$_POST['req_del_date'], $_POST['item_description'], $_POST['comments'], input_num('unit_weight'), $_POST['service_stock_id']);
				unset_form_variables();
	}
	line_start_focus();
}

//---------------------------------------------------------------------------------------------------
//03102017::Ticket#433: Show service tax details in Service Order
function handle_add_new_item()
{
	$allow_update = check_data();
	
	if ($allow_update == true)
	{ 
		if (count($_SESSION['SO']->line_items) > 0)
		{
		    foreach ($_SESSION['SO']->line_items as $order_item) 
		    {
    			/* do a loop round the items on the order to see that the item
    			is not already on this order */
   			    if (($order_item->stock_id == $_POST['stock_id'])) 
   			    {
					display_warning(_("The selected item is already on this order."));
			    }
		    } /* end of the foreach loop to look for pre-existing items of the same code */
		}

		if ($allow_update == true)
		{
			$result = get_short_info($_POST['stock_id']); //YIS::13042014::Modified the query to get packages in po_db.inc

			if (db_num_rows($result) == 0)
			{
				$allow_update = false;
			}

			if ($allow_update)
			{
				$myrow = db_fetch($result);
// 				if ($myrow["units_dimension"] > 0)
// 				{
					$_SESSION['SO']->add_to_order (
							count($_SESSION['SO']->line_items),
							$_POST['stock_id'],
							input_num('qty'),
							get_post('stock_id_text'), //$myrow["description"],
					        get_post('comments'),
							input_num('price'),
							'', // $myrow["units"], (retrived in cart)
							$_SESSION['SO']->trans_type == ST_SERVICEORDER ? $_POST['req_del_date'] : '',
							0,
							0,
					        input_num('unit_weight'), 0, 0,
					        $_POST['service_stock_id'],'');
					
							unset_form_variables();
							$_POST['stock_id']	= "";
							$_POST['service_stock_id'] = "";
// 				} else {
// 					display_error(_("The selected item does not have a quantity dimension therefore cannot be added."));
// 				}
	   		} 
	   		else 
	   		{
			     display_error(_("The selected item does not exist or it is a kit part and therefore cannot be purchased."));
		   	}

		} /* end of if not already on the order and allow input was true*/
    }
	line_start_focus();
}

//---------------------------------------------------------------------------------------------------

function can_commit()
{
	global $Refs;

	if (!get_post('supplier_id')) 
	{
		display_error(_("There is no supplier selected."));
		set_focus('supplier_id');
		return false;
	} 
	
	if (!is_date($_POST['OrderDate'])) 
	{
		display_error(_("The entered order date is invalid."));
		set_focus('OrderDate');
		return false;
	} 
	
	if ($_SESSION['SO']->trans_type != ST_SERVICEORDER && !is_date_in_fiscalyear($_POST['OrderDate'])) 
	{
		display_error(_("The entered date is not in fiscal year"));
		set_focus('OrderDate');
		return false;
	}

	if (($_SESSION['SO']->trans_type==ST_SUPPINVOICE) && !is_date($_POST['due_date'])) 
	{
		display_error(_("The entered due date is invalid."));
		set_focus('due_date');
		return false;
	} 
	
	if (!$_SESSION['SO']->order_no) 
	{
    	if (!$Refs->is_valid(get_post('ref'))) 
    	{
    		display_error(_("There is no reference entered for this purchase order."));
			set_focus('ref');
    		return false;
    	} 
    	
    	if (!is_new_reference(get_post('ref'), $_SESSION['SO']->trans_type)) 
    	{
    		display_error(_("The entered reference is already in use."));
			set_focus('ref');
    		return false;
    	}
	}
	
	if ($_SESSION['SO']->trans_type == ST_SERVICEORDER && get_post('delivery_address') == '')
	{
		display_error(_("There is no delivery address specified."));
		set_focus('delivery_address');
		return false;
	} 
	if (get_post('StkLocation') == '')
	{
		display_error(_("There is no location specified to move any items into."));
		set_focus('StkLocation');
		return false;
	} 
	if ($_SESSION['SO']->order_has_items() == false)
	{
     	display_error (_("The order cannot be placed because there are no lines entered on this order."));
     	return false;
	}
		
	return true;
}

//---------------------------------------------------------------------------------------------------
function handle_commit_order()
{
	$cart = &$_SESSION['SO'];

	if (can_commit()) {

		copy_to_cart();
		if ($cart->trans_type != ST_SERVICEORDER) {
			// for direct grn/invoice set same dates for lines as for whole document
			foreach ($cart->line_items as $line_no =>$line)
				$cart->line_items[$line_no]->req_del_date = $cart->orig_order_date;
		}
		if ($cart->order_no == 0) { // new po/grn/invoice
			/*its a new order to be inserted */
			$ref = $cart->reference;
			$order_no = add_so($cart);
			new_doc_date($cart->orig_order_date); 
        	$cart->order_no = $order_no;

			if ($cart->trans_type == ST_SERVICEORDER) {
				unset($_SESSION['SO']);
        		meta_forward($_SERVER['PHP_SELF'], "AddedID=$order_no");
        	}
		}
		else { // order modification
		
			$order_no = update_so($cart);
			unset($_SESSION['SO']);
        	meta_forward($_SERVER['PHP_SELF'], "AddedID=$order_no&Updated=1");	
		}
	}
}
//---------------------------------------------------------------------------------------------------
$id = find_submit('Delete');
if ($id != -1)
	handle_delete_item($id);
if (isset($_POST['update'])) {
	$Ajax->activate('items_table');
}
	
	
	
if (isset($_POST['Commit']))
{
	handle_commit_order();
}
if (isset($_POST['UpdateLine']))
	handle_update_item();

if (isset($_POST['EnterLine']))
	handle_add_new_item();

if (isset($_POST['CancelOrder'])) {
		handle_cancel_so();	
// 	display_notification(_("Do you really want to cancel this order?"));
// 	hyperlink_params($path_to_root . "/purchasing/po_entry_items.php", _("YES"), "ConfirmCancelOrder=Yes");
// 	hyperlink_params($path_to_root . "/purchasing/po_entry_items.php", _("No"), "ModifyOrderNumber=". $_SESSION['SO']->order_no);
}

if (isset($_POST['close'])) {
    handle_close_so();
}

// if (isset($_GET['ConfirmCancelOrder'])) {
// 	handle_cancel_po();
// }

if (isset($_POST['CancelUpdate']))
	unset_form_variables();

if (isset($_POST['CancelUpdate']) || isset($_POST['UpdateLine'])) {
	line_start_focus();
}

//---------------------------------------------------------------------------------------------------

start_form();
display_so_header($_SESSION['SO']);
echo "<br>";

display_so_items($_SESSION['SO']);

start_table(TABLESTYLE2);
//textarea_row(_("Memo:"), 'Comments', null, 70, 4);
start_row();
//textarea_cells(_("T&C:"), 'Misc', null, 70, 4);
if ($_SESSION['SO']->Misc == "" ) {
    textarea_cells(_("T&C:"), 'Misc', "Terms of Freight: On the a/c of Suppliers \nAcceptance of items only after satisfactory testing: YES", 60, 6);
} else {
    textarea_cells(_("T&C:"), 'Misc', $_SESSION['SO']->Misc, 60, 6);
}

textarea_cells(_("Memo:"), 'Comments', null, 60, 6);


end_row();


end_table(1);

div_start('controls', 'items_table');
$process_txt = _("Place Order");
$update_txt = _("Update Order");
$cancel_txt = _("Cancel Order");
$clone_txt = _("Clone This Order");
$close_txt = _("Close This Order");

if ($_SESSION['SO']->order_has_items()) 
{
	if ($_SESSION['SO']->order_no) {
		submit_center_first('Commit', $update_txt, '', 'default');
		submit('clone', $clone_txt, true, '', true);
		submit('close', $close_txt, true, '', true);
	} else
		submit_center_first('Commit', $process_txt, '', 'default');
	submit_center_last('CancelOrder', $cancel_txt,
		    _('Cancels document entry or removes service order when editing an old document'), true);
// 	submit_center_last('CancelOrder', $cancel_txt); 
	//submit_js_confirm('CancelOrder', _('You are about to cancel this Document.\nDo you want to continue?'));
	submit_js_confirm('CancelOrder', _('You are about to delete this Document.\nDo you want to continue?'));
}
else {
    //submit_js_confirm('CancelOrder', _('You are about to void this Document.\nDo you want to continue?'));
// 	submit_center('CancelOrder', $cancel_txt, true, false, 'cancel');
	submit_center_last('CancelOrder', $cancel_txt,
	    _('Cancels document entry or removes service order when editing an old document'), true);
	submit_js_confirm('CancelOrder', _('You are about to delete this Document.\nDo you want to continue?'));
}
div_end();
//---------------------------------------------------------------------------------------------------

end_form();
end_page();
?>
