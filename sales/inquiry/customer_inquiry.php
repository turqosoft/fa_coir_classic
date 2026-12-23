<?php
/**********************************************************************
    Copyright (C) YIS.
    18102016::Ticket#88:Ability to add notes to sales & Purchase transactions
    18042017::Ticket#258: Improve approval notification status for transactions
    12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
    15072017::Ticket#337 - Show attached documents
    17102017::Ticket#380: Tax Invoice for export orders
    04122017::Ticket#479: Customer transaction inquiry showing warning when payments are involved in the list
    01082018::Ticket#816: Commercial invoice format modifications
    01082018::Ticket#817: Sales invoice in Excel format per the format provided.
    01082018::Ticket#818: Packing list based on Final invoice per the supplier sample.
    07122018::Ticket#981: Show order reference number in Customer Transaction Inquiry
***********************************************************************/
$page_security = 'SA_SALESTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/sales/includes/sales_ui.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");
include_once($path_to_root . "/sales/includes/db/sales_order_db.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");
include_once($path_to_root . "/admin/db/workflow_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Customer Transactions"), isset($_GET['customer_id']), false, "", $js);
}

if (isset($_GET['customer_id']))
{
	$_POST['customer_id'] = $_GET['customer_id'];
}

//------------------------------------------------------------------------------------------------

if (!@$_GET['popup'])
	start_form();

if (!isset($_POST['customer_id']))
	$_POST['customer_id'] = get_global_customer();

start_table(TABLESTYLE_NOBORDER);
start_row();

if (!@$_GET['popup'])
	customer_list_cells(_("Select a customer: "), 'customer_id', null, true, false, false, !@$_GET['popup']);

date_cells(_("From:"), 'TransAfterDate', '', null, -180);
date_cells(_("To:"), 'TransToDate', '', null, 1);

if (!isset($_POST['filterType']))
	$_POST['filterType'] = 0;

cust_allocations_list_cells(null, 'filterType', $_POST['filterType'], true);


end_row();

start_row();
text_cells(_("Project: "), 'dimension');
submit_cells('RefreshInquiry', _("Search"),'',_('Refresh Inquiry'), 'default');
end_row();

end_table();

set_global_customer($_POST['customer_id']);

//------------------------------------------------------------------------------------------------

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
    $th = array(_("Currency"), _("Terms"), _("Current"), $nowdue,
    	$pastdue1, $pastdue2, _("Total Balance"));
    table_header($th);

	start_row();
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

div_start('totals_tbl');
if ($_POST['customer_id'] != "" && $_POST['customer_id'] != ALL_TEXT)
{
	$customer_record = get_customer_details($_POST['customer_id'], $_POST['TransToDate']);
    display_customer_summary($customer_record);
    echo "<br>";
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

function order_view($row)
{
    if ($row['order_']>0) {
        $order_header = get_sales_order_header($row['order_'], ST_SALESORDER);
        $order_ref = $order_header['reference'];
    }
	return $row['order_']>0 ?
	get_customer_trans_view_str(ST_SALESORDER, $row['order_'], $order_ref)
		: "";
}

function trans_view($trans)
{
	return get_trans_view_str($trans["type"], $trans["trans_no"]);
}

function tran_date($row)
{
    return	$row["tran_date"];
}

function due_date($row)
{
	return	$row["type"] == ST_SALESINVOICE	? $row["due_date"] : '';
}

function gl_view($row)
{
	return get_gl_view_str($row["type"], $row["trans_no"]);
}

function fmt_debit($row)
{
	$value =
	    $row['type']==ST_CUSTCREDIT || $row['type']==ST_CUSTPAYMENT || $row['type']==ST_BANKDEPOSIT ?
		-$row["TotalAmount"] : $row["TotalAmount"];
	return $value>=0 ? price_format($value) : '';

}

function fmt_credit($row)
{
	$value =
	    !($row['type']==ST_CUSTCREDIT || $row['type']==ST_CUSTPAYMENT || $row['type']==ST_BANKDEPOSIT) ?
		-$row["TotalAmount"] : $row["TotalAmount"];
	return $value>0 ? price_format($value) : '';
}

function credit_link($row)
{
	if (@$_GET['popup'])
		return '';
	return $row['type'] == ST_SALESINVOICE && $row["Outstanding"] > 0 ?
		pager_link(_("Credit This") ,
			"/sales/customer_credit_invoice.php?InvoiceNumber=". $row['trans_no'], ICON_CREDIT):'';
}

function edit_link($row)
{
	$str = '';

	if (@$_GET['popup'])
		return '';
	switch($row['type']) {
	case ST_SALESINVOICE:
		if (get_voided_entry(ST_SALESINVOICE, $row["trans_no"]) === false && $row['Allocated'] == 0)
			$str = "/sales/customer_invoice.php?ModifyInvoice=".$row['trans_no'];
		break;
	case ST_CUSTCREDIT:
  		if (get_voided_entry(ST_CUSTCREDIT, $row["trans_no"]) === false && $row['Allocated'] == 0) // 2008-11-19 Joe Hunt
		{	 
			if ($row['order_']==0) // free-hand credit note
			    $str = "/sales/credit_note_entry.php?ModifyCredit=".$row['trans_no'];
			else	// credit invoice
			    $str = "/sales/customer_credit_invoice.php?ModifyCredit=".$row['trans_no'];
		}	    
		break;
	case ST_CUSTDELIVERY:
  		if (get_voided_entry(ST_CUSTDELIVERY, $row["trans_no"]) === false)
   			$str = "/sales/customer_delivery.php?ModifyDelivery=".$row['trans_no'];
		break;
	case ST_CUSTPAYMENT:
  		if (get_voided_entry(ST_CUSTPAYMENT, $row["trans_no"]) === false)
   			$str = "/sales/customer_payments.php?trans_no=".$row['trans_no'];
		break;
	}		
	if ($str != "" && !is_closed_trans($row['type'], $row["trans_no"]))
		return pager_link(_('Edit'), $str, ICON_EDIT);
	return '';	
}

function prt_link($row)
{
  	if ($row['type'] == ST_CUSTPAYMENT || $row['type'] == ST_BANKDEPOSIT) 
		return print_document_link($row['trans_no']."-".$row['type'], _("Print Receipt"), true, ST_CUSTPAYMENT, ICON_PRINT);
  	elseif ($row['type'] == ST_BANKPAYMENT) // bank payment printout not defined yet.
		return '';
 	else	
 		return print_document_link($row['trans_no']."-".$row['type'], _("Print"), true, $row['type'], ICON_PRINT);
}

//17102017::Ticket#380: Tax Invoice for export orders
function prt_tax_inv_link($row)
{
    if ($row['type'] == ST_SALESINVOICE)
    {
        return print_document_link($row['trans_no']."-".$row['type'], _("Print Tax Invoice"), true, $row['type'], ICON_PRINT);
    } else {
        return '';
    }
}

//17102017::Ticket#380: Tax Invoice for export orders
function prt_tax_inv_xls_link($row)
{
    if ($row['type'] == ST_SALESINVOICE)
    {
        return print_document_link($row['trans_no']."-".$row['type'], _("Print Customs Invoice"), true, $row['type'], ICON_EXCEL);
    } else {
        return '';
    }
}

//01082018::Ticket#817: Sales invoice in Excel format per the format provided.
function prt_inv_xls_link($row)
{
    if ($row['type'] == ST_SALESINVOICE)
    {
        return print_document_link($row['trans_no']."-".$row['type'], _("Print Final Invoice"), true, $row['type'], ICON_EXCEL);
    } else {
        return '';
    }
}

//01082018::Ticket#818: Packing list based on Final invoice per the supplier sample.
function prt_packing_list_xls_link($row)
{
    if ($row['type'] == ST_SALESINVOICE)
    {
        return print_document_link($row['trans_no']."-".$row['type'], _("Print Packing Slip"), true, $row['type'], ICON_EXCEL);
    } else {
        return '';
    }
}

function notes_link($row)
{
    if (@$_GET['popup'])
        return '';
    return pager_link( _("Notes"),
                "/sales/sales_notes_entry.php?transno=" . $row['trans_no'] . "&type=" . $row['type'], ICON_EDIT);
}


function check_overdue($row)
{
	return $row['OverDue'] == 1
		&& floatcmp($row["TotalAmount"], $row["Allocated"]) != 0;
}

//06032017::Show project info
//04122017::Ticket#479: Customer transaction inquiry showing warning when payments are involved in the list
function project($trans)
{
    $dimension_string = "";
    if ($trans["dimension_id"] != 0)
    {
        $dimension_string = get_dimension_string($trans["dimension_id"]);
        if (!$dimension_string)
            $dimension_string = "NIL";
    } else {//see if the dimension id can be found from order
        if ($trans['order_']>0)
        {
            $row = get_sales_order_header($trans['order_'], ST_SALESORDER);
            if ($row["dimension_id"] != 0)
            {
                $dimension_string = get_dimension_string($row["dimension_id"]);
            } else {
                $dimension_string = "NIL";
            }
        }
    }
    return $dimension_string;
}

function wf_status($row)
{
    return get_wf_status($row['type'], $row['trans_no']);
}

//15072017::Ticket#337-Show attached documents
function attachments($row)
{
    global $trans_type;
    
    $trans_no = $row["trans_no"];
    $type = $row['type'];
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


//------------------------------------------------------------------------------------------------
$sql = get_sql_for_customer_inquiry();

//------------------------------------------------------------------------------------------------
db_query("set @bal:=0");

$cols = array(
	_("Type") => array('fun'=>'systype_name', 'ord'=>''),
	_("#") => array('fun'=>'trans_view', 'ord'=>''),
	_("Order") => array('fun'=>'order_view'), 
	_("Reference"), 
        _("Project") => array('fun'=>'project', 'ord'=>'desc'),
    _("Date") => array('type'=>'date', 'fun'=>'tran_date', 'ord'=>'desc'),
	_("Due Date") => array('type'=>'date', 'fun'=>'due_date'),
	_("Customer") => array('ord'=>''), 
	_("Branch") => array('ord'=>''), 
	_("Currency") => array('align'=>'center'),
	_("Debit") => array('align'=>'right', 'fun'=>'fmt_debit'), 
	_("Credit") => array('align'=>'right','insert'=>true, 'fun'=>'fmt_credit'), 
	_("RB") => array('align'=>'right', 'type'=>'amount'),
		array('insert'=>true, 'fun'=>'gl_view'),
		array('insert'=>true, 'fun'=>'credit_link'),
		array('insert'=>true, 'fun'=>'edit_link'),
		array('insert'=>true, 'fun'=>'prt_link'),
        array('insert'=>true, 'fun'=>'prt_tax_inv_link'),//17102017::Ticket#380: Tax Invoice for export orders
        array('insert'=>true, 'fun'=>'prt_tax_inv_xls_link'),//17102017::Ticket#380: Tax Invoice for export orders - Commercial invoice
        array('insert'=>true, 'fun'=>'prt_inv_xls_link'),//01082018::Ticket#817: Sales invoice in Excel format per the format provided.
        array('insert'=>true, 'fun'=>'prt_packing_list_xls_link')//01082018::Ticket#818: Packing list based on Final invoice per the supplier sample.
	);

array_append($cols, array(_("Docs") => array('insert'=>true, 'fun'=>'attachments')));
array_append($cols, array(_("Notes") => array('insert'=>true, 'fun'=>'notes_link')));
array_append($cols, array(_("Status") => array('insert'=>true, 'fun'=>'wf_status')));//18042017::Ticket#258: Improve approval notification status for transactions


if ($_POST['customer_id'] != ALL_TEXT) {
	$cols[_("Customer")] = 'skip';
	$cols[_("Currency")] = 'skip';
}
if ($_POST['filterType'] == ALL_TEXT)
	$cols[_("RB")] = 'skip';

$table =& new_db_pager('trans_tbl', $sql, $cols);
$table->set_marker('check_overdue', _("Marked items are overdue."));

$table->width = "85%";

display_db_pager($table);

if (!@$_GET['popup'])
{
	end_form();
	end_page(@$_GET['popup'], false, false);
}
?>
