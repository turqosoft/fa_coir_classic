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
 * YIS::Modified::11062016::Added adjustment
 * YIS::Modified::30102016::#89-Deduct TDS on purchase payment
 * 06032017::Associate project
 * 27032017::Ticket#222-Workflow Implementation
 * 17072017::Ticket#336: Ability to generate custom document reference number for suppliers
 * 30092017::Ticket#432: Move Work Flow requests from Trigger to code
 * 22122017::Ticket#511: Service Order Receipt Inquiry - Show amount and 80% column
 * 28122017::Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
 */

$page_security = 'SA_SUPPLIERPAYMNT';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/allocation_cart.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/purchasing/includes/purchasing_db.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");
include_once($path_to_root . "/purchasing/includes/db/supp_trans_db.inc");
include_once($path_to_root . "/dimensions/includes/dimensions_db.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(900, 500);
if ($use_date_picker)
	$js .= get_js_date_picker();

add_js_file('payalloc.js');

page(_($help_context = "Supplier Payment Entry"), false, false, "", $js);

if (isset($_GET['supplier_id']))
{
	$_POST['supplier_id'] = $_GET['supplier_id'];
}

//28122017::Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
if (isset($_GET['pymt_type']))
{
    $_POST['pymt_type'] = $_GET['pymt_type'];
}

//22122017::Ticket#511: Service Order Receipt Inquiry - Show amount and 80% column
if (isset($_GET['amount']))
{
    $_POST['amount'] = $_GET['amount'];
}
if (isset($_GET['memo']))
{
    $_POST['memo_'] = $_GET['memo'];
}

//----------------------------------------------------------------------------------------

check_db_has_suppliers(_("There are no suppliers defined in the system."));

check_db_has_bank_accounts(_("There are no bank accounts defined in the system."));

//----------------------------------------------------------------------------------------

if (!isset($_POST['supplier_id']))
	$_POST['supplier_id'] = get_global_supplier(false);

if (!isset($_POST['DatePaid']))
{
	$_POST['DatePaid'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['DatePaid']))
		$_POST['DatePaid'] = end_fiscalyear();
}

if (isset($_POST['_DatePaid_changed'])) {
  $Ajax->activate('_ex_rate');
}

//----------------------------------------------------------------------------------------

if (!isset($_POST['bank_account'])) { // first page call
	  $_SESSION['alloc'] = new allocation(ST_SUPPAYMENT, 0);

	if (isset($_GET['PInvoice'])) {
		//  get date and supplier
		$inv = get_supp_trans($_GET['PInvoice'], ST_SUPPINVOICE);
		if($inv) {
			$_POST['supplier_id'] = $inv['supplier_id'];
			$_POST['DatePaid'] = sql2date($inv['tran_date']);
//			$_POST['discount'] = price_format(0);
//		$_POST['bank_account'], $_POST['ref']
			$_POST['memo_'] = $inv['supp_reference'];
			foreach($_SESSION['alloc']->allocs as $line => $trans) {
				if ($trans->type == ST_SUPPINVOICE && $trans->type_no == $_GET['PInvoice']) {
					$_POST['amount'] =
						$_SESSION['alloc']->amount = price_format($_SESSION['alloc']->allocs[$line]->amount);
					$_SESSION['alloc']->allocs[$line]->current_allocated =
						$_SESSION['alloc']->allocs[$line]->amount;
					break;
				}
			}
			unset($inv);
		} else
			display_error(_("Invalid purchase invoice number."));
	}
}
if (isset($_GET['AddedID'])) {
	$payment_id = $_GET['AddedID'];

   	display_notification_centered( _("Payment has been sucessfully entered"));

	submenu_print(_("&Print This Remittance"), ST_SUPPAYMENT, $payment_id."-".ST_SUPPAYMENT, 'prtopt');
	submenu_print(_("&Email This Remittance"), ST_SUPPAYMENT, $payment_id."-".ST_SUPPAYMENT, null, 1);

    display_note(get_gl_view_str(ST_SUPPAYMENT, $payment_id, _("View the GL &Journal Entries for this Payment")));

	hyperlink_no_params($path_to_root . "/purchasing/inquiry/supplier_allocation_inquiry.php?supplier_id=", _("Select Another &Supplier Transaction for Payment"));
//    hyperlink_params($path_to_root . "/purchasing/allocations/supplier_allocate.php", _("&Allocate this Payment"), "trans_no=$payment_id&trans_type=22");

	hyperlink_params($_SERVER['PHP_SELF'], _("Enter Another Supplier &Payment"), "supplier_id=" . $_POST['supplier_id']);

	display_footer_exit();
}

//----------------------------------------------------------------------------------------
//YIS::Modified::30102016::Deduct TDS on purchase payment
function check_inputs()
{
	global $Refs;
	
	if (!get_post('supplier_id'))
	{
		display_error(_("There is no supplier selected."));
		set_focus('supplier_id');
		return false;
	}

	if ($_POST['amount'] == "")
	{
		$_POST['amount'] = price_format(0);
	}

	if (!check_num('amount', 0))
	{
		display_error(_("The entered amount is invalid or less than zero."));
		set_focus('amount');
		return false;
	}

	if (isset($_POST['charge']) && !check_num('charge', 0)) {
		display_error(_("The entered amount is invalid or less than zero."));
		set_focus('charge');
		return false;
	}

	if (isset($_POST['charge']) && input_num('charge') > 0) {
		$charge_acct = get_company_pref('bank_charge_act');
		if (get_gl_account($charge_acct) == false) {
			display_error(_("The Bank Charge Account has not been set in System and General GL Setup."));
			set_focus('charge');
			return false;
		}
	}

	if (isset($_POST['_ex_rate']) && !check_num('_ex_rate', 0.000001))
	{
		display_error(_("The exchange rate must be numeric and greater than zero."));
		set_focus('_ex_rate');
		return false;
	}

	if ($_POST['discount'] == "")
	{
		$_POST['discount'] = 0;
	}

	if (!check_num('discount', 0))
	{
		display_error(_("The entered discount is invalid or less than zero."));
		set_focus('amount');
		return false;
	}

// 	if ($_POST['adjustment'] == "")
// 	{
// 	    $_POST['adjustment'] = 0;
// 	}
	
// 	if (!check_num('adjustment', 0))
// 	{
// 	    display_error(_("The entered adjustment amount is invalid or less than zero."));
// 	    set_focus('adjustment');
// 	    return false;
// 	}
	
	
	if ($_POST['lesstds'] == "")
	{
	    $_POST['lesstds'] = 0;
	}
	
	if (!check_num('lesstds', 0))
	{
	    display_error(_("The entered TDS amount is invalid or less than zero."));
	    set_focus('lesstds');
	    return false;
	}
	
	
	//if (input_num('amount') - input_num('discount') <= 0)
	if (input_num('amount') <= 0)
	{
		display_error(_("The total of the amount and the discount is zero or negative. Please enter positive values."));
		set_focus('amount');
		return false;
	}

   	if (!is_date($_POST['DatePaid']))
   	{
		display_error(_("The entered date is invalid."));
		set_focus('DatePaid');
		return false;
	}
	elseif (!is_date_in_fiscalyear($_POST['DatePaid']))
	{
		display_error(_("The entered date is not in fiscal year."));
		set_focus('DatePaid');
		return false;
	}

	$limit = get_bank_account_limit($_POST['bank_account'], $_POST['DatePaid']);

	if ($limit != null && ($limit < input_num('amount')))
	{
		display_error(sprintf(_("The total bank amount exceeds allowed limit (%s)."), price_format($limit)));
		set_focus('amount');
		return false;
	}

    if (!$Refs->is_valid($_POST['ref']))
    {
		display_error(_("You must enter a reference."));
		set_focus('ref');
		return false;
	}

	if (!is_new_reference($_POST['ref'], ST_SUPPAYMENT))
	{
		display_error(_("The entered reference is already in use."));
		set_focus('ref');
		return false;
	}

	if (!db_has_currency_rates(get_supplier_currency($_POST['supplier_id']), $_POST['DatePaid'], true))
		return false;
	$_SESSION['alloc']->amount = -input_num('amount');

	if (isset($_POST["TotalNumberOfAllocs"]))
		return check_allocations();
	else
		return true;
}

//----------------------------------------------------------------------------------------
//YIS::Modified::03102016::Multiuser environment
//YIS::Modified::30102016::Deduct TDS on purchase payment
//06032017::Associate project
function handle_add_payment()
{
	$supp_currency = get_supplier_currency($_POST['supplier_id']);
	$bank_currency = get_bank_account_currency($_POST['bank_account']);
	$comp_currency = get_company_currency();
	if ($comp_currency != $bank_currency && $bank_currency != $supp_currency)
		$rate = 0;
	else
	{
		$rate = input_num('_ex_rate');
		$supplier_amount = input_num('allocated_amount');
			if($supplier_amount) $rate = input_num('amount')/$supplier_amount;
	}

	$reference = $_POST['ref'];
	
	//If this is a new transaction
// 	if ($_SESSION['alloc']->trans_no == 0)
// 	{
// 	    //YIS::Modified::03102016::Req#1a - Multiuser support
// 	    /*
// 	    * Current reference may already be incremented because of insert from another user. So use the new reference
// 	    */
// 	    $current_ref = get_next_reference(ST_SUPPAYMENT);
// 	    //error_log(sprintf(_("YIS::sales_order_db.inc::add_sales_order()::Current Reference***:: %s "), $current_ref));
// 	    if ($reference != $current_ref)
// 	    {
// 	        $reference = $current_ref;
// 	    }
// 	}
	
// 	$payment_id = add_supp_payment($_POST['supplier_id'], $_POST['DatePaid'],
// 		$_POST['bank_account'],	input_num('amount'), input_num('discount'),
// 		$_POST['ref'], $_POST['memo_'], $rate, input_num('charge'), input_num('adjustment'));

// 	$payment_id = add_supp_payment($_POST['supplier_id'], $_POST['DatePaid'],
// 	        $_POST['bank_account'],	input_num('amount'), input_num('discount'),
// 	        $reference, $_POST['memo_'], $rate, input_num('charge'), input_num('adjustment'));

    //YIS::Modified::30102016::Handle TDS
	$payment_id = add_supp_payment($_POST['supplier_id'], $_POST['DatePaid'],
	        $_POST['bank_account'],	input_num('amount'), input_num('discount'),
	        $reference, $_POST['memo_'], $rate, input_num('charge'), input_num('lesstds'), $_POST['dimension_id'], 0);
	
	//28122017::Ticket#512: On paying advance against SO Receipt update the same in SO Receipt
	if (isset($_POST['pymt_type']) && $_POST['pymt_type'] > 0)
	{
	    update_advance($payment_id, $_POST['pymt_type']);
	}
	
	new_doc_date($_POST['DatePaid']);

	$_SESSION['alloc']->trans_no = $payment_id;
	$_SESSION['alloc']->write();
	//unset($_POST['supplier_id']);
   	unset($_POST['bank_account']);
   	unset($_POST['DatePaid']);
   	unset($_POST['currency']);
   	unset($_POST['memo_']);
   	unset($_POST['amount']);
   	unset($_POST['discount']);
   	
   	unset($_POST['pymt_type']);
   	
   	//unset($_POST['adjustment']);
   	unset($_POST['lesstds']);
   	
   	unset($_POST['ProcessSuppPayment']);

	meta_forward($_SERVER['PHP_SELF'], "AddedID=$payment_id&supplier_id=".$_POST['supplier_id']);
}

//----------------------------------------------------------------------------------------

if (isset($_POST['ProcessSuppPayment']))
{
	 /*First off  check for valid inputs */
    if (check_inputs() == true)
    {
    	handle_add_payment();
    	end_page();
     	exit;
    }
}

//YIS::Added::11062016::For member payment adjustments
//YIS::Modified::30102016::Commented
// function get_customer_balance()
// {
// 	//Get the member id and then cust_id of the selected supplier
// 	$cust_id = get_member_custid_from_supplier_id($_POST['supplier_id']);
	 
// 	if ($cust_id > 0)
// 	{
// 		$cust_row = get_customer_details($cust_id);
// 		$_POST['adjustment'] = $cust_row["Balance"];
// 	} else {
// 		$_POST['adjustment'] = "0";
// 	}
// }

//----------------------------------------------------------------------------------------

start_form();

	start_outer_table(TABLESTYLE2, "width=60%", 5);

	table_section(1);

    supplier_list_row(_("Payment To:"), 'supplier_id', null, false, true);

	if (list_updated('supplier_id') || list_updated('bank_account')) {
	  $_SESSION['alloc']->read();
	  $_POST['memo_'] = $_POST['amount'] = '';
	  
	  $Ajax->activate('alloc_tbl');
	}

	set_global_supplier($_POST['supplier_id']);

	if (!list_updated('bank_account'))
		$_POST['bank_account'] = get_default_supplier_bank_account($_POST['supplier_id']);

    bank_accounts_list_row(_("From Bank Account:"), 'bank_account', null, true);

	bank_balance_row($_POST['bank_account']);

	table_section(2);

	//17072017::Ticket#336: Ability to generate custom document reference number for suppliers
	ref_row(_("Reference:"), 'ref', '', $Refs->get_supp_next(ST_SUPPAYMENT, $_POST['supplier_id']));
    //ref_row(_("Reference:"), 'ref', '', $Refs->get_next(ST_SUPPAYMENT));

    date_row(_("Date Paid") . ":", 'DatePaid', '', true, 0, 0, 0, null, true);

	table_section(3);

	$supplier_currency = get_supplier_currency($_POST['supplier_id']);
	$bank_currency = get_bank_account_currency($_POST['bank_account']);
	if ($bank_currency != $supplier_currency)
	{
		amount_row("Supplier Amount:", 'allocated_amount', null, '', $supplier_currency, 2);
	}

	amount_row(_("Bank Charge:"), 'charge');

	$dim = get_company_pref('use_dimension');
	if ($dim > 0)
	    dimensions_list_row(_("Project").":", 'dimension_id',
	            null, true, ' ', false, 1, false);
    else
        hidden('dimension_id', 0);

	end_outer_table(1); // outer table

	if ($bank_currency == $supplier_currency) {
  		div_start('alloc_tbl');
		show_allocatable(false);
		//get_customer_balance();//YIS::Commented::30102016::Not required
		div_end();
	}
	
	hidden('pymt_type');

	start_table(TABLESTYLE, "width=60%");
	amount_row(_("Amount of Discount:"), 'discount');
	
	//YIS::Added::11062016::Amount adjusted towards member sales
	//amount_row(_("Less Sales Adjustment:"), 'adjustment');
	
	//YIS::Added::30102016::TDS for purchase
	amount_row(_("Less TDS:"), 'lesstds');
	
	amount_row(_("Amount of Payment:"), 'amount');
	textarea_row(_("Memo:"), 'memo_', null, 22, 4);
	end_table(1);

	if ($bank_currency != $supplier_currency)
	{
		display_note(_("The amount and discount are in the bank account's currency."), 0, 1);
	}

	submit_center('ProcessSuppPayment',_("Enter Payment"), true, '', 'default');

end_form();

end_page();
?>
