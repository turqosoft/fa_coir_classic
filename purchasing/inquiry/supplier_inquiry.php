<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Added::19042016::2.3	Report: Inpass after GRN
    YIS::Modified::18102016::#88 - Ability to add notes to sales & Purchase transactions
    12052017::Ticket#272-Ability to search with Reference# and Supplier Reference Number
    15072017::Ticket#337-Show attached documents
    13102019::Feature#57: Purchase Return & Rejection Return
***********************************************************************/
$page_security = 'SA_SUPPTRANSVIEW';
$path_to_root = "../..";
include_once($path_to_root . "/includes/db_pager.inc");
include_once($path_to_root . "/includes/session.inc");

include_once($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once($path_to_root . "/reporting/includes/reporting.inc");

include_once($path_to_root . "/admin/db/attachments_db.inc");

if (!@$_GET['popup'])
{
	$js = "";
	if ($use_popup_windows)
		$js .= get_js_open_window(900, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
	page(_($help_context = "Supplier Inquiry"), isset($_GET['supplier_id']), false, "", $js);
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

ref_cells(_("#:"), 'TransNumber', '',null, '', true);
ref_cells(_("Ref"), 'TransReference', '',null, '', true);
ref_cells(_("Supplier Ref"), 'SupplierReference', '',null, '', true);
supp_transactions_list_cell("filterType", null, true);

text_cells(_("Project: "), 'dimension');

end_row();
start_row();

if (!@$_GET['popup'])
	supplier_list_cells(_("Select a supplier:"), 'supplier_id', null, true, false, false, !@$_GET['popup']);

date_cells(_("From:"), 'TransAfterDate', '', null, -30);
date_cells(_("To:"), 'TransToDate');


submit_cells('RefreshInquiry', _("Search"),'',_('Refresh Inquiry'), 'default');

end_row();
end_table();
set_global_supplier($_POST['supplier_id']);

//------------------------------------------------------------------------------------------------

function display_supplier_summary($supplier_record)
{
	$past1 = get_company_pref('past_due_days');
	$past2 = 2 * $past1;
	$nowdue = "1-" . $past1 . " " . _('Days');
	$pastdue1 = $past1 + 1 . "-" . $past2 . " " . _('Days');
	$pastdue2 = _('Over') . " " . $past2 . " " . _('Days');


    start_table(TABLESTYLE, "width=80%");
    $th = array(_("Currency"), _("Terms"), _("Current"), $nowdue,
    	$pastdue1, $pastdue2, _("Total Balance"));

	table_header($th);
    start_row();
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

div_start('totals_tbl');
if (($_POST['supplier_id'] != "") && ($_POST['supplier_id'] != ALL_TEXT))
{
	$supplier_record = get_supplier_details($_POST['supplier_id'], $_POST['TransToDate']);
    display_supplier_summary($supplier_record);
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

//12102019::Feature#57: Purchase Return & Rejection Return
function credit_link($row)
{
	if (@$_GET['popup'])
		return '';
	
    if ($row['type'] == ST_PURCHASERETURNS)
    {
        return pager_link(_("Replace This"),
            "/purchasing/po_replace_items.php?New=1&RtnNumber=".
            $row['trans_no'], ICON_RECEIVE);
    } else {
    	return $row['type'] == ST_SUPPINVOICE && $row["TotalAmount"] - $row["Allocated"] > 0 ?
    		pager_link(_("Credit This"),
    			"/purchasing/supplier_credit.php?New=1&invoice_no=".
    			$row['trans_no'], ICON_CREDIT)
    			: '';
    }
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

//14102019::Feature#57: Purchase Return & Rejection Return
function prt_link($row)
{
    if ($row['type'] == ST_SUPPAYMENT || $row['type'] == ST_BANKPAYMENT || $row['type'] == ST_SUPPCREDIT) {
 		return print_document_link($row['trans_no']."-".$row['type'], _("Print Remittance"), true, ST_SUPPAYMENT, ICON_PRINT);
    } else if ($row['type'] == ST_SUPPRECEIVE) {
  		return print_document_link($row['trans_no']."-".$row['type'], _("Print In-Pass"), true, ST_SUPPRECEIVE, ICON_PRINT);
    } else if ($row['type'] == ST_PURCHASERETURNS) {
        return print_document_link($row['trans_no']."-".$row['type'], _("Print Out-Pass"), true, ST_PURCHASERETURNS, ICON_PRINT);
    } else if ($row['type'] == ST_PURCHASEREPLACE) {
        return print_document_link($row['trans_no']."-".$row['type'], _("Print In-Pass"), true, ST_PURCHASEREPLACE, ICON_PRINT);
    }
}

function notes_link($row)
{
    if (@$_GET['popup'])
        return '';
    return pager_link( _("Notes"),
                "/purchasing/purchase_notes_entry.php?transno=" . $row['trans_no'] . "&type=" . $row['type'], ICON_EDIT);
}


function check_overdue($row)
{
	return $row['OverDue'] == 1
		&& (abs($row["TotalAmount"]) - $row["Allocated"] != 0);
}

//06032017::Show project info
function project($trans)
{
    if ($trans["dimension_id"] != 0)
    {
        $dimension_string = get_dimension_string($trans["dimension_id"]);
        if (!$dimension_string)
            $dimension_string = "NIL";
        else
            return $dimension_string;
    } else if ($trans["type"] == ST_SUPPRECEIVE) {//GRNs won't have dimension associated with it, so have to get it from associated PO
        $grn_info = get_grn_batch($trans["trans_no"]);
        $order_no= $grn_info["purch_order_no"];
        $po_info = get_po_info($order_no);
        $dimension_id = $po_info["dimension_id"];
        if ($dimension_id > 0)
        {
            $dimension_string = get_dimension_string($dimension_id);
            if (!$dimension_string)
                $dimension_string = "NIL";
            else
                return $dimension_string;
        } else {
            return "NIL";
        }
    } else {
        return "NIL";
    }
}

//15072017::Ticket#337-Show attached documents
function attachments($row)
{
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

$sql = get_sql_for_supplier_inquiry($_POST['filterType'], $_POST['TransAfterDate'], $_POST['TransToDate'], $_POST['supplier_id'],
        $_POST['TransNumber'], $_POST['TransReference'], $_POST['SupplierReference'], $_POST['dimension']);

$cols = array(
			_("Type") => array('fun'=>'systype_name', 'ord'=>''),
			_("#") => array('fun'=>'trans_view', 'ord'=>''),
			_("Reference"),
            _("Project") => array('fun'=>'project', 'ord'=>''),
			_("Supplier"),
			_("Supplier's Reference"),
			_("Date") => array('name'=>'tran_date', 'type'=>'date', 'ord'=>'desc'),
			_("Due Date") => array('type'=>'date', 'fun'=>'due_date'),
			_("Currency") => array('align'=>'center'),
			_("Debit") => array('align'=>'right', 'fun'=>'fmt_debit'),
			_("Credit") => array('align'=>'right', 'insert'=>true,'fun'=>'fmt_credit'),
			array('insert'=>true, 'fun'=>'gl_view'),
			array('insert'=>true, 'fun'=>'credit_link'),
			array('insert'=>true, 'fun'=>'prt_link')
			);

array_append($cols, array(_("Docs") => array('insert'=>true, 'fun'=>'attachments')));
array_append($cols, array(_("Notes") => array('insert'=>true, 'fun'=>'notes_link')));

if ($_POST['supplier_id'] != ALL_TEXT)
{
	$cols[_("Supplier")] = 'skip';
	$cols[_("Currency")] = 'skip';
}
//------------------------------------------------------------------------------------------------


/*show a table of the transactions returned by the sql */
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
