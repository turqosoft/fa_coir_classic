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
$page_security = 'SA_SUPPLIERANALYTIC';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Supplier Balances
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");

//----------------------------------------------------------------------------------------------------

print_supplier_balances();

function get_open_balance($supplier_id, $to, $convert)
{
	$to = date2sql($to);

    $sql = "SELECT SUM(IF(".TB_PREF."supp_trans.type = ".ST_SUPPINVOICE." OR ".TB_PREF."supp_trans.type = ".ST_BANKDEPOSIT.",
    	(".TB_PREF."supp_trans.ov_amount + ".TB_PREF."supp_trans.ov_gst + ".TB_PREF."supp_trans.ov_discount)";
    if ($convert)
    	$sql .= " * rate";
    $sql .= ", 0)) AS charges,
    	SUM(IF(".TB_PREF."supp_trans.type <> ".ST_SUPPINVOICE." AND ".TB_PREF."supp_trans.type <> ".ST_BANKDEPOSIT.",
    	(".TB_PREF."supp_trans.ov_amount + ".TB_PREF."supp_trans.ov_gst + ".TB_PREF."supp_trans.ov_discount)";
    if ($convert)
    	$sql .= "* rate";
    $sql .= ", 0)) AS credits,
		SUM(".TB_PREF."supp_trans.alloc";
	if ($convert)
		$sql .= " * rate";
	$sql .= ") AS Allocated,
		SUM(IF(".TB_PREF."supp_trans.type = ".ST_SUPPINVOICE." OR ".TB_PREF."supp_trans.type = ".ST_BANKDEPOSIT.",
		(".TB_PREF."supp_trans.ov_amount + ".TB_PREF."supp_trans.ov_gst + ".TB_PREF."supp_trans.ov_discount - ".TB_PREF."supp_trans.alloc),
		(".TB_PREF."supp_trans.ov_amount + ".TB_PREF."supp_trans.ov_gst + ".TB_PREF."supp_trans.ov_discount + ".TB_PREF."supp_trans.alloc))";
    if ($convert)
    	$sql .= " * rate";
    $sql .= ") AS OutStanding
		FROM ".TB_PREF."supp_trans
    	WHERE ".TB_PREF."supp_trans.tran_date < '$to'
		AND ".TB_PREF."supp_trans.supplier_id = '$supplier_id' GROUP BY supplier_id";

    $result = db_query($sql,"No transactions were returned");
    return db_fetch($result);
}

function getTransactions($supplier_id, $from, $to)
{
	$from = date2sql($from);
	$to = date2sql($to);

    $sql = "SELECT ".TB_PREF."supp_trans.*,
				(".TB_PREF."supp_trans.ov_amount + ".TB_PREF."supp_trans.ov_gst + ".TB_PREF."supp_trans.ov_discount)
				AS TotalAmount, ".TB_PREF."supp_trans.alloc AS Allocated,
				((".TB_PREF."supp_trans.type = ".ST_SUPPINVOICE.")
					AND ".TB_PREF."supp_trans.due_date < '$to') AS OverDue
    			FROM ".TB_PREF."supp_trans
    			WHERE ".TB_PREF."supp_trans.tran_date >= '$from' AND ".TB_PREF."supp_trans.tran_date <= '$to'
    			AND ".TB_PREF."supp_trans.supplier_id = '$supplier_id' AND ".TB_PREF."supp_trans.ov_amount!=0
    				ORDER BY ".TB_PREF."supp_trans.tran_date";

    $TransResult = db_query($sql,"No transactions were returned");

    return $TransResult;
}

//----------------------------------------------------------------------------------------------------

function print_supplier_balances()
{
    	global $path_to_root, $systypes_array;

    	$from = $_POST['PARAM_0'];
    	$to = $_POST['PARAM_1'];
    	$fromsupp = $_POST['PARAM_2'];
    	$show_balance = $_POST['PARAM_3'];
    	$currency = $_POST['PARAM_4'];
    	$no_zeros = $_POST['PARAM_5'];
    	$comments = $_POST['PARAM_6'];
		$orientation = $_POST['PARAM_7'];
		$destination = $_POST['PARAM_8'];
	if ($destination)
		include_once($path_to_root . "/reporting/includes/excel_report.inc");
	else
		include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$orientation = ($orientation ? 'L' : 'P');
	if ($fromsupp == ALL_TEXT)
		$supp = _('All');
	else
		$supp = get_supplier_name($fromsupp);
    	$dec = user_price_dec();

	if ($currency == ALL_TEXT)
	{
		$convert = true;
		$currency = _('Balances in Home currency');
	}
	else
		$convert = false;

	if ($no_zeros) $nozeros = _('Yes');
	else $nozeros = _('No');

	//$cols = array(0, 40, 110, 160,	250, 320, 385, 450,	515);
	$cols = array(0, 40, 110, 160,	250, 400, 500);

//	$headers = array(_('Trans Type'), _('#'), _('Date'), _('Due Date'), _('Charges'),
//		_('Credits'), _('Allocated'), _('Outstanding'));
	$headers = array(_('Sl. No.'), _('Date'), _('Bill No.'), _('TIN'), _('Supplier'), _('Amount'));
	$aligns = array('left',	'left',	'left',	'left',	'center', 'right');

    $params =   array( 	0 => $comments,
    			1 => array('text' => _('Period'), 'from' => $from, 'to' => $to),
    			2 => array('text' => _('Supplier'), 'from' => $supp, 'to' => ''));



    $rep = new FrontReport(_('Purchsase Report'), "SupplierBalances", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

	$total = array();
	$grandtotal = 0;

	$sql = "select trans.id as trans_no, trans.reference as reference, " .
			" '' as tin, supplier.supp_name as suppname, delivery_date as tran_date, (abs(gltrans.amount) -  trans.less_charges) as amount, '' as taxable
			FROM 0_grn_batch as trans, 0_suppliers as supplier , 0_gl_trans as gltrans
			WHERE supplier.supplier_id = trans.supplier_id
			AND gltrans.type = 25
			AND gltrans.type_no = trans.id
			AND gltrans.amount < 0
			AND trans.delivery_date >= ". db_escape($from) . "
			AND trans.delivery_date <= " .db_escape($to);
		if ($fromsupp != '')
			$sql = $sql . " AND trans.supplier_id = ". db_escape($fromsupp);

	//display_warning(sprintf(_("Query = %s "), $sql));

	$result = db_query($sql, "The result cannot be retrieved");
		$rownum = 1;
	while ($myrow=db_fetch($result))
	{
		$billdate = $myrow['tran_date'];
		$billno = $myrow['reference'];
		$tin = $myrow['tin'];
		$supplier = $myrow['suppname'];
		$amount = round2($myrow['amount'], $dec);
		$taxable = $myrow['taxable'];
		$grandtotal = $grandtotal + $amount;


		$rep->fontSize += 2;
		$rep->TextCol(0, 1, $rownum);
		$rep->fontSize -= 2;
		$rep->TextCol(1, 2, $billdate);
		$rep->TextCol(2, 3, $billno);
		$rep->TextCol(3, 4, $tin);
		$rep->TextCol(4, 5, $supplier);
		$rep->AmountCol(5, 6,$amount, $dec);
		$rep->TextCol(6, 7, $taxable);

		$rownum = $rownum + 1;
    	$rep->NewLine(1);
	}

	$rep->NewLine(2);
	$rep->Line($rep->row  + 20);
	$rep->fontSize += 2;
	$rep->TextCol(3, 4,	_('Grand Total'));
	$rep->fontSize -= 2;

	$rep->AmountCol(5, 6,$grandtotal, $dec);
	$rep->Line($rep->row  - 10);
	$rep->NewLine();
    $rep->End();
}

?>
