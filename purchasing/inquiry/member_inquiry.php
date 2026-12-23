<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Added::06062016::3.2 Inquiry screen for members
    
***********************************************************************/
$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

//include_once($path_to_root . "/sales/includes/db/customers_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Member Inquiry"), isset($_GET['supplier_id']), false, "", $js);
}
if (isset($_GET['supplier_id'])){
	$_POST['supplier_id'] = $_GET['supplier_id'];
}
if (isset($_GET['FromDate'])){
	$_POST['TransAfterDate'] = $_GET['FromDate'];
}
if (isset($_GET['ToDate'])){
	$_POST['TransToDate'] = $_GET['ToDate'];
}

//------------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

if (!isset($_POST['supplier_id']))
	$_POST['supplier_id'] = get_global_supplier();

start_table(TABLESTYLE_NOBORDER);
start_row();

if (!@$_GET['popup'])
	member_list_cells(_("Select a Member:"), 'supplier_id', null, true, false, false, !@$_GET['popup']);

date_cells(_("From:"), 'TransAfterDate', '', null, -30);
date_cells(_("To:"), 'TransToDate');

supp_transactions_list_cell("filterType", null, true);

submit_cells('RefreshInquiry', _("Search"),'',_('Refresh Inquiry'), 'default');

end_row();
end_table();
set_global_supplier($_POST['supplier_id']);

//------------------------------------------------------------------------------------------------

function display_member_summary($supplier_record, $customer_record)
{
	$past1 = get_company_pref('past_due_days');
	$past2 = 2 * $past1;
	$nowdue = "1-" . $past1 . " " . _('Days');
	$pastdue1 = $past1 + 1 . "-" . $past2 . " " . _('Days');
	$pastdue2 = _('Over') . " " . $past2 . " " . _('Days');
	
	start_table(TABLESTYLE, "width=80%");
	$th = array(_("Transaction"),_("Currency"), _("Terms"), _("Current"), $nowdue,
			$pastdue1, $pastdue2, _("Total Balance"));
	
	table_header($th);
	
	start_row();
	label_cell("Purchase");
	label_cell($supplier_record["curr_code"]);
	label_cell($supplier_record["terms"]);
	amount_cell($supplier_record["Balance"] - $supplier_record["Due"]);
	amount_cell($supplier_record["Due"] - $supplier_record["Overdue1"]);
	amount_cell($supplier_record["Overdue1"] - $supplier_record["Overdue2"]);
	amount_cell($supplier_record["Overdue2"]);
	amount_cell($supplier_record["Balance"]);
	end_row();
	
	if ($customer_record["dissallow_invoices"] != 0)
	{
		echo "<center><font color=red size=4><b>" . _("CUSTOMER ACCOUNT IS ON HOLD") . "</font></b></center>";
	}
	
	
	start_row();
	label_cell("Sales");
	label_cell($customer_record["curr_code"]);
	label_cell($customer_record["terms"]);
	amount_cell($customer_record["Balance"] - $customer_record["Due"]);
	amount_cell($customer_record["Due"] - $customer_record["Overdue1"]);
	amount_cell($customer_record["Overdue1"] - $customer_record["Overdue2"]);
	amount_cell($customer_record["Overdue2"]);
	amount_cell($customer_record["Balance"]);
	end_row();
	
	end_table(1);
}

//Not used:Consolidated into display_member_summary
function display_supplier_summary($supplier_record)
{
	$past1 = get_company_pref('past_due_days');
	$past2 = 2 * $past1;
	$nowdue = "1-" . $past1 . " " . _('Days');
	$pastdue1 = $past1 + 1 . "-" . $past2 . " " . _('Days');
	$pastdue2 = _('Over') . " " . $past2 . " " . _('Days');


    start_table(TABLESTYLE, "width=80%");
    $th = array(_("Transaction"),_("Currency"), _("Terms"), _("Current"), $nowdue,
    	$pastdue1, $pastdue2, _("Total Balance"));

	table_header($th);
    start_row();
    label_cell("Purchase");
	label_cell($supplier_record["curr_code"]);
    label_cell($supplier_record["terms"]);
    amount_cell($supplier_record["Balance"] - $supplier_record["Due"]);
    amount_cell($supplier_record["Due"] - $supplier_record["Overdue1"]);
    amount_cell($supplier_record["Overdue1"] - $supplier_record["Overdue2"]);
    amount_cell($supplier_record["Overdue2"]);
    amount_cell($supplier_record["Balance"]);
    end_row();
    end_table(1);
}
//------------------------------------------------------------------------------------------------
//Not used:Consolidated into display_member_summary()
function display_customer_summary($customer_record)
{
	$past1 = get_company_pref('past_due_days');
	$past2 = 2 * $past1;
    if ($customer_record["dissallow_invoices"] != 0)
    {
    	echo "<center><font color=red size=4><b>" . _("CUSTOMER ACCOUNT IS ON HOLD") . "</font></b></center>";
    }

	$nowdue = "1-" . $past1 . " " . _('Days');
	$pastdue1 = $past1 + 1 . "-" . $past2 . " " . _('Days');
	$pastdue2 = _('Over') . " " . $past2 . " " . _('Days');

    start_table(TABLESTYLE, "width=80%");
    $th = array(_("Transaction"),_("Currency"), _("Terms"), _("Current"), $nowdue,
    	$pastdue1, $pastdue2, _("Total Balance"));
    table_header($th);

	start_row();
	label_cell("Sales");
    label_cell($customer_record["curr_code"]);
    label_cell($customer_record["terms"]);
	amount_cell($customer_record["Balance"] - $customer_record["Due"]);
	amount_cell($customer_record["Due"] - $customer_record["Overdue1"]);
	amount_cell($customer_record["Overdue1"] - $customer_record["Overdue2"]);
	amount_cell($customer_record["Overdue2"]);
	amount_cell($customer_record["Balance"]);
	end_row();

	end_table();
}
//------------------------------------------------------------------------------------------------
hidden('customer_id');

/*
 * DISPLAY SUPPLILER MEMBER DETAILS
 */

div_start('totals_tbl');
if (($_POST['supplier_id'] != "") && ($_POST['supplier_id'] != ALL_TEXT))
{
	$supplier_record = get_supplier_details($_POST['supplier_id'], $_POST['TransToDate']);
	
	$purchase_balance = $supplier_record["Balance"];
    //display_supplier_summary($supplier_record);
    
    /*
     * Get the customer id corresponding to the above supplier
     * 1. Get the member id of the supplier
     * 2. Using the member id get the customer_id
     */
    $supplier_row = get_supplier($_POST['supplier_id']);
    $member_number = $supplier_row["supp_member_number"];
    
    //error_log(sprintf(_("YIS::member_inquiry.php::Supplier Member Number::?:: %s "), $member_number));
    
    if ($member_number != "" && strlen($member_number > 0))
    {
	    $customer_row = get_member_customer($member_number);
	    $customer_id = $customer_row["debtor_no"];
	    $_POST['customer_id'] = $customer_id;
    } else {
    	$_POST['customer_id'] = '';
    }
    
    if ($_POST['customer_id'] != "")
    {
    	$customer_record = get_customer_details($_POST['customer_id'], $_POST['TransToDate']);
    	$sales_balance = $customer_record["Balance"];
    	//display_customer_summary($customer_record);
    	echo "<br>";
    }
    
    display_member_summary($supplier_record, $customer_record);
    $member_balance = $purchase_balance - $sales_balance;
    $DisplayMemberBalance = price_format($member_balance);
    
    start_outer_table(TABLESTYLE2);
    table_section(1);
    table_section_title(_("Member Balance : ") . $DisplayMemberBalance);
    end_outer_table(1);
    
    
}
div_end();

if(get_post('RefreshInquiry'))
{
	$Ajax->activate('totals_tbl');
}

//------------------------------------------------------------------------------------------------
function systype_name($dummy, $type)
{
	global $systypes_array;
	return $systypes_array[$type];
}

function trans_view($trans)
{
	return get_trans_view_str($trans["type"], $trans["trans_no"]);
}

function due_date($row)
{
	return ($row["type"]== ST_SUPPINVOICE) || ($row["type"]== ST_SUPPCREDIT) ? $row["due_date"] : '';
}

function gl_view($row)
{
	return get_gl_view_str($row["type"], $row["trans_no"]);
}

function credit_link($row)
{
	if (@$_GET['popup'])
		return '';
	return $row['type'] == ST_SUPPINVOICE && $row["TotalAmount"] - $row["Allocated"] > 0 ?
		pager_link(_("Credit This"),
			"/purchasing/supplier_credit.php?New=1&invoice_no=".
			$row['trans_no'], ICON_CREDIT)
			: '';
}

function fmt_debit($row)
{
	$value = $row["TotalAmount"];
	return $value>0 ? price_format($value) : '';

}

function fmt_credit($row)
{
	$value = -$row["TotalAmount"];
	return $value>0 ? price_format($value) : '';
}

function prt_link($row)
{
  	if ($row['type'] == ST_SUPPAYMENT || $row['type'] == ST_BANKPAYMENT || $row['type'] == ST_SUPPCREDIT)
 		return print_document_link($row['trans_no']."-".$row['type'], _("Print Remittance"), true, ST_SUPPAYMENT, ICON_PRINT);
  	else if ($row['type'] == ST_SUPPRECEIVE) {
  		return print_document_link($row['trans_no']."-".$row['type'], _("Print In-Pass"), true, ST_SUPPRECEIVE, ICON_PRINT);
  	}
}

function check_overdue($row)
{
	return $row['OverDue'] == 1
		&& (abs($row["TotalAmount"]) - $row["Allocated"] != 0);
}
//------------------------------------------------------------------------------------------------

$sql = get_sql_for_member_inquiry($_POST['filterType'], $_POST['TransAfterDate'], $_POST['TransToDate'], $_POST['supplier_id']);

$cols = array(
			_("Type") => array('fun'=>'systype_name', 'ord'=>''),
			_("#") => array('fun'=>'trans_view', 'ord'=>''),
			_("Reference"),
			_("Member"),
			//_("Members's Reference"),
			_("Date") => array('name'=>'tran_date', 'type'=>'date', 'ord'=>'desc'),
			_("Due Date") => array('type'=>'date', 'fun'=>'due_date'),
			_("Currency") => array('align'=>'center'),
			_("Debit") => array('align'=>'right', 'fun'=>'fmt_debit'),
			_("Credit") => array('align'=>'right', 'insert'=>true,'fun'=>'fmt_credit')
			);

$cols[_("Members's Reference")] = 'skip';

if ($_POST['supplier_id'] != ALL_TEXT)
{
	$cols[_("Supplier")] = 'skip';
	$cols[_("Currency")] = 'skip';
}
//------------------------------------------------------------------------------------------------

start_outer_table(TABLESTYLE2);
	table_section(1);
	table_section_title(_("Purchase Details"));
end_outer_table(1);

/*show a table of the transactions returned by the sql */
$supp_table =& new_db_pager('supp_trans_tbl', $sql, $cols);
$supp_table->set_marker('check_overdue', _("Marked items are overdue."));

$supp_table->width = "85%";

display_db_pager($supp_table);


/*
 * Customer transactions
 */

function order_view($row)
{
	return $row['order_']>0 ?
	get_customer_trans_view_str(ST_SALESORDER, $row['order_'])
	: "";
}
function cust_trans_view($trans)
{
	return get_trans_view_str($trans["type"], $trans["trans_no"]);
}
function cust_due_date($row)
{
	return	$row["type"] == ST_SALESINVOICE	? $row["due_date"] : '';
}

function cust_gl_view($row)
{
	return get_gl_view_str($row["type"], $row["trans_no"]);
}
function cust_fmt_debit($row)
{
	$value =
	$row['type']==ST_CUSTCREDIT || $row['type']==ST_CUSTPAYMENT || $row['type']==ST_BANKDEPOSIT ?
	-$row["TotalAmount"] : $row["TotalAmount"];
	return $value>=0 ? price_format($value) : '';

}

function cust_fmt_credit($row)
{
	$value =
	!($row['type']==ST_CUSTCREDIT || $row['type']==ST_CUSTPAYMENT || $row['type']==ST_BANKDEPOSIT) ?
	-$row["TotalAmount"] : $row["TotalAmount"];
	return $value>0 ? price_format($value) : '';
}
function cust_prt_link($row)
{
	if ($row['type'] == ST_CUSTPAYMENT || $row['type'] == ST_BANKDEPOSIT)
		return print_document_link($row['trans_no']."-".$row['type'], _("Print Receipt"), true, ST_CUSTPAYMENT, ICON_PRINT);
	elseif ($row['type'] == ST_BANKPAYMENT) // bank payment printout not defined yet.
	return '';
	else
		return print_document_link($row['trans_no']."-".$row['type'], _("Print"), true, $row['type'], ICON_PRINT);
}
function cust_check_overdue($row)
{
	return $row['OverDue'] == 1
	&& floatcmp($row["TotalAmount"], $row["Allocated"]) != 0;
}


$sql = get_sql_for_customer_member_inquiry($_POST['filterType'], $_POST['TransAfterDate'], $_POST['TransToDate'], $_POST['customer_id']);
//error_log(sprintf(_("YIS::member_inquiry.php::customer member sql:: %s "), $sql));

db_query("set @bal:=0");

$cols = array(
		_("Type") => array('fun'=>'systype_name', 'ord'=>''),
		_("#") => array('fun'=>'cust_trans_view', 'ord'=>''),
		_("Reference"),
		_("Member") => array('ord'=>''),
		_("Date") => array('name'=>'tran_date', 'type'=>'date', 'ord'=>'desc'),
		_("Due Date") => array('type'=>'date', 'fun'=>'cust_due_date'),
		_("Customer") => array('ord'=>''),
		
		_("Currency") => array('align'=>'center'),
		_("Debit") => array('align'=>'right', 'fun'=>'cust_fmt_debit'),
		_("Credit") => array('align'=>'right','insert'=>true, 'fun'=>'cust_fmt_credit')
);


if ($_POST['customer_id'] != ALL_TEXT) {
	$cols[_("Customer")] = 'skip';
	$cols[_("Currency")] = 'skip';
}
if ($_POST['filterType'] == ALL_TEXT)
	$cols[_("RB")] = 'skip';


start_outer_table(TABLESTYLE2);
table_section(1);
table_section_title(_("Sales Details"));
end_outer_table(2);



$cust_table =& new_db_pager('cust_trans_tbl', $sql, $cols);
$cust_table->set_marker('cust_check_overdue', _("Marked items are overdue."));

$cust_table->width = "85%";

display_db_pager($cust_table);


if (!@$_GET['popup'])
{
	end_form();
	end_page(@$_GET['popup'], false, false);
}
?>
