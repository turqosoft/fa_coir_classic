<?php
/*
 * YIS::Added::20062016::1.5	(#44)Handle Draw back charges in invoices
 */
$page_security = 'SA_SALESPAYMNT';
//$page_security = 'SA_DRAWBACKPAYMNT';
$path_to_root = "..";
include_once($path_to_root . "/includes/ui/drawback_cart.inc");
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/banking.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
//include_once($path_to_root . "/sales/includes/ui/cust_alloc_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

$js = "";
if ($use_popup_windows) {
	$js .= get_js_open_window(900, 500);
}
if ($use_date_picker) {
	$js .= get_js_date_picker();
}
add_js_file('paydrawback.js');

page(_($help_context = "Drawback Payment Entry"), false, false, "", $js);

//----------------------------------------------------------------------------------------------

check_db_has_customers(_("There are no customers defined in the system."));

check_db_has_bank_accounts(_("There are no bank accounts defined in the system."));

//----------------------------------------------------------------------------------------
if (isset($_GET['customer_id']))
{
	$_POST['customer_id'] = $_GET['customer_id'];
}

if (!isset($_POST['bank_account']))
{ // first page call
	//$_SESSION['drawback'] = new drawback(ST_CUSTPAYMENT,0);
	$_SESSION['drawback'] = new drawback(ST_DRAWBACK,0);

	if (isset($_GET['SInvoice'])) {
		//  get date and supplier
		$inv = get_customer_trans($_GET['SInvoice'], ST_SALESINVOICE);
		if($inv) {
			$_POST['customer_id'] = $inv['debtor_no'];
			$_POST['DateBanked'] = sql2date($inv['tran_date']);
			foreach($_SESSION['drawback']->drawbacks as $line => $trans) {
				if ($trans->type == ST_SALESINVOICE && $trans->type_no == $_GET['SInvoice']) {
					$_POST['amount'] =
						$_SESSION['drawback']->amount = price_format($_SESSION['drawback']->drawbacks[$line]->amount);
					$_SESSION['drawback']->drawbacks[$line]->current_allocated =
						$_SESSION['drawback']->drawbacks[$line]->amount;
					break;
				}
			}
			unset($inv);
		} else
			display_error(_("Invalid sales invoice number."));
	}
}

	if (list_updated('customer_id')) {
		$Ajax->activate('BranchID');
		$Ajax->activate('alloc_tbl');
	}

//Original code
//if (list_updated('BranchID')) {
//	// when branch is selected via external editor also customer can change
//	$br = get_branch(get_post('BranchID'));
//	$_POST['customer_id'] = $br['debtor_no'];
//	$Ajax->activate('customer_id');
//}

if (list_updated('BranchID')) {
	//display_warning(sprintf(_("YIS::customer_payments.php::main::Branch modified:::: %s "), get_post('BranchID')));
	// when branch is selected via external editor also customer can change
	$br = get_branch(get_post('BranchID'));
	$_POST['customer_id'] = $br['debtor_no'];
	//display_warning(sprintf(_("YIS::customer_payments.php::main::Setting Branch:::: %s "), get_post('BranchID')));
	$_SESSION['drawback']->branch_id = $_POST['BranchID'];
	$Ajax->activate('customer_id');
}


if (!isset($_POST['customer_id'])) {
	$_SESSION['drawback']->person_id = $_POST['customer_id'] = get_global_customer(false);
	$_SESSION['drawback']->read();
}
if (!isset($_POST['DateBanked'])) {
	$_POST['DateBanked'] = new_doc_date();
	if (!is_date_in_fiscalyear($_POST['DateBanked'])) {
		$_POST['DateBanked'] = end_fiscalyear();
	}
}


if (isset($_GET['AddedID'])) {
	$payment_no = $_GET['AddedID'];

	display_notification_centered(_("The drawback payment has been successfully entered."));

	submenu_print(_("&Print This Receipt"), ST_DRAWBACK, $payment_no."-".ST_DRAWBACK, 'prtopt');

	display_note(get_gl_view_str(ST_DRAWBACK, $payment_no, _("&View the GL Journal Entries for this Customer Payment")));

	hyperlink_no_params($path_to_root . "/sales/drawback_payments.php", _("Enter Another &Drawback Payment"));

	display_footer_exit();
}
elseif (isset($_GET['UpdatedID'])) {
	$payment_no = $_GET['UpdatedID'];

	display_notification_centered(_("The drawback payment has been successfully updated."));

	display_note(get_gl_view_str(ST_DRAWBACK, $payment_no, _("&View the GL Journal Entries for this Customer Payment")));

	hyperlink_no_params($path_to_root . "/sales/drawback_payments.php", _("Enter Another &Drawback Payment"));

	display_footer_exit();
}

//----------------------------------------------------------------------------------------------

function can_process()
{
	global $Refs;

	if (!get_post('customer_id'))
	{
		display_error(_("There is no customer selected."));
		set_focus('customer_id');
		return false;
	} 
	
	if (!get_post('BranchID')) 
	{
		display_error(_("This customer has no branch defined."));
		set_focus('BranchID');
		return false;
	} 
	
	if (!isset($_POST['DateBanked']) || !is_date($_POST['DateBanked'])) {
		display_error(_("The entered date is invalid. Please enter a valid date for the payment."));
		set_focus('DateBanked');
		return false;
	} elseif (!is_date_in_fiscalyear($_POST['DateBanked'])) {
		display_error(_("The entered date is not in fiscal year."));
		set_focus('DateBanked');
		return false;
	}

	if (!$Refs->is_valid($_POST['ref'])) {
		display_error(_("You must enter a reference."));
		set_focus('ref');
		return false;
	}

	//Chaitanya : 13-OCT-2011 - To support Edit feature
	//if (isset($_POST['trans_no']) && $_POST['trans_no'] == 0 && (!is_new_reference($_POST['ref'], ST_CUSTPAYMENT))) {
	if (isset($_POST['trans_no']) && $_POST['trans_no'] == 0 && (!is_new_reference($_POST['ref'], ST_DRAWBACK))) {
		display_error(_("The entered reference is already in use."));
		set_focus('ref');
		return false;
	}
	//Avoid duplicate reference while modifying
	//elseif ($_POST['ref'] != $_POST['old_ref'] && !is_new_reference($_POST['ref'], ST_CUSTPAYMENT))
	elseif ($_POST['ref'] != $_POST['old_ref'] && !is_new_reference($_POST['ref'], ST_DRAWBACK))
	{
		display_error( _("The entered reference is already in use."));
		set_focus('ref');
		return false;
	}

// 	if (!check_num('amount', 0)) {
// 		display_error(_("The entered amount is invalid or negative and cannot be processed."));
// 		set_focus('amount');
// 		return false;
// 	}

// 	if (isset($_POST['charge']) && !check_num('charge', 0)) {
// 		display_error(_("The entered amount is invalid or negative and cannot be processed."));
// 		set_focus('charge');
// 		return false;
// 	}
// 	if (isset($_POST['charge']) && input_num('charge') > 0) {
// 		$charge_acct = get_company_pref('bank_charge_act');
// 		if (get_gl_account($charge_acct) == false) {
// 			display_error(_("The Bank Charge Account has not been set in System and General GL Setup."));
// 			set_focus('charge');
// 			return false;
// 		}	
// 	}

	if (isset($_POST['_ex_rate']) && !check_num('_ex_rate', 0.000001))
	{
		display_error(_("The exchange rate must be numeric and greater than zero."));
		set_focus('_ex_rate');
		return false;
	}

	//if ((input_num('amount') - input_num('discount') <= 0)) {
// 	if (input_num('amount') <= 0) {
// 		display_error(_("The balance of the amount and discout is zero or negative. Please enter valid amounts."));
// 		set_focus('discount');
// 		return false;
// 	}
	if (!db_has_currency_rates(get_customer_currency($_POST['customer_id']), $_POST['DateBanked'], true))
		return false;

// 	$_SESSION['drawback']->amount = input_num('amount');

	if (isset($_POST["TotalNumberOfAllocs"]))
		return check_drawbacks();
	else
		return true;
}

//----------------------------------------------------------------------------------------------

if (isset($_POST['_customer_id_button'])) {
//	unset($_POST['branch_id']);
	$Ajax->activate('BranchID');
}
if (isset($_POST['_DateBanked_changed'])) {
  $Ajax->activate('_ex_rate');
}

//----------------------------------------------------------------------------------------------

if (get_post('AddPaymentItem') && can_process()) {
	
	$cust_currency = get_customer_currency($_POST['customer_id']);
	$bank_currency = get_bank_account_currency($_POST['bank_account']);
	$comp_currency = get_company_currency();
	if ($comp_currency != $bank_currency && $bank_currency != $cust_currency)
		$rate = 0;
	else
		$rate = input_num('_ex_rate');

	new_doc_date($_POST['DateBanked']);

	//$new_pmt = !$_SESSION['drawback']->trans_no;
	$_SESSION['drawback']->trans_no = $_POST['ref'];

	
// 	$_SESSION['drawback']->trans_no = $payment_no;
	$_SESSION['drawback']->write();
	
// 	error_log(sprintf(_("4- YIS::drawback_payments.php::main()::About to invoke write_drawback_payment(...)::
// 			trans_no=%s, customer_id=%s, BranchID= %s, bank_account= %s, DateBanked= %s, ref= %s, amount= %s"), 
// 	        $_SESSION['drawback']->trans_no, $_POST['customer_id'], $_POST['BranchID'], $_POST['bank_account'], $_POST['DateBanked'],
// 	        $_POST['ref'], $_SESSION['drawback']->amount));
	
	/*
	 * During write() total amount is saved to the amount variable. Post this to GL now.
	 */
	$payment_no = write_drawback_payment($_SESSION['drawback']->trans_no, $_POST['customer_id'], $_POST['BranchID'],
			$_POST['bank_account'], $_POST['DateBanked'], $_POST['ref'],
			$_SESSION['drawback']->amount, $_POST['memo_'], $rate);
	
	unset($_SESSION['drawback']);
	//Chaitanya : 13-OCT-2011 - To support Edit feature
	//meta_forward($_SERVER['PHP_SELF'], "AddedID=$payment_no");
	meta_forward($_SERVER['PHP_SELF'], $new_pmt ? "AddedID=$payment_no" : "UpdatedID=$payment_no");
}

//----------------------------------------------------------------------------------------------

function read_customer_data()
{
	global $Refs;
	//$_POST['ref'] = $Refs->get_next(ST_CUSTPAYMENT);
	$_POST['ref'] = $Refs->get_next(ST_DRAWBACK);
}

//----------------------------------------------------------------------------------------------
$new = 1;
$old_ref = 0;

//----------------------------------------------------------------------------------------------
$new = !$_SESSION['drawback']->trans_no;
start_form();

	hidden('trans_no');
	hidden('old_ref', $old_ref);

	start_outer_table(TABLESTYLE2, "width=60%", 5);
	table_section(1);

	if ($new)
		export_customer_list_row(_("From Customer:"), 'customer_id', null, false, true);
	else {
		label_cells(_("From Customer:"), $_POST['customer_name'], "class='label'");
		hidden('customer_id', $_POST['customer_id']);
	}

	if (list_updated('customer_id') || ($new && list_updated('bank_account'))) {
		$_SESSION['drawback']->read();
		$_POST['memo_'] = $_POST['amount'] = '';
		$Ajax->activate('alloc_tbl');
	}

	if (db_customer_has_branches($_POST['customer_id'])) {
		customer_branches_list_row(_("Branch:"), $_POST['customer_id'], 'BranchID', null, false, true, true);
	} else {
		hidden('BranchID', ANY_NUMERIC);
	}
	
	if (list_updated('BranchID') || ($new && list_updated('bank_account'))) {
		$_SESSION['drawback']->read();
		$_POST['memo_'] = $_POST['amount'] = '';
		$Ajax->activate('alloc_tbl');
	}

	read_customer_data();

	set_global_customer($_POST['customer_id']);
	
	table_section(2);
	
	if (!list_updated('bank_account'))
		$_POST['bank_account'] = get_default_customer_bank_account($_POST['customer_id']);	

	bank_accounts_list_row(_("Into Bank Account:"), 'bank_account', null, false);

	text_row(_("Reference:"), 'ref', null, 20, 40);

	table_section(3);

	date_row(_("Date of Deposit:"), 'DateBanked', '', true, 0, 0, 0, null, true);

	$comp_currency = get_company_currency();
	$cust_currency = get_customer_currency($_POST['customer_id']);
	$bank_currency = get_bank_account_currency($_POST['bank_account']);

	if ($cust_currency != $bank_currency) {
		exchange_rate_display($bank_currency, $cust_currency, $_POST['DateBanked'], ($bank_currency == $comp_currency));
	}

//	amount_row(_("Bank Charge:"), 'charge');

	end_outer_table(1);

//	if ($cust_currency == $bank_currency) {
		div_start('alloc_tbl');
		show_drawback(false);
		div_end();
//	}

	start_table(TABLESTYLE, "width=30%");

//	amount_row(_("Amount:"), 'amount');

	textarea_row(_("Memo:"), 'memo_', null, 50, 4);
	end_table(1);

	br();

	if ($new)
		submit_center('AddPaymentItem', _("Update Payment"), true, '', 'default');
	else
		submit_center('AddPaymentItem', _("Add Payment"), true, '', 'default');

	br();

end_form();
end_page();
?>
