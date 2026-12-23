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
//YIS::Added::12062016::Member statement
$page_security = 'SA_SUPPLIERANALYTIC';

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");

//----------------------------------------------------------------------------------------------------

print_supplier_balances();

function get_supplier_open_balance($supplier_id, $to, $convert)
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

function get_customer_open_balance($debtorno, $to)
{
	if($to)
		$to = date2sql($to);

	$sql = "SELECT SUM(IF(t.type = ".ST_SALESINVOICE." OR t.type = ".ST_BANKPAYMENT.",
    	(t.ov_amount + t.ov_gst + t.ov_freight + t.ov_freight_tax + t.ov_discount), 0)) AS charges,
    	SUM(IF(t.type <> ".ST_SALESINVOICE." AND t.type <> ".ST_BANKPAYMENT.",
	    	(t.ov_amount + t.ov_gst + t.ov_freight + t.ov_freight_tax + t.ov_discount) * -1, 0)) AS credits,
		SUM(t.alloc) AS Allocated,
		SUM(IF(t.type = ".ST_SALESINVOICE." OR t.type = ".ST_BANKPAYMENT.",
			(t.ov_amount + t.ov_gst + t.ov_freight + t.ov_freight_tax + t.ov_discount - t.alloc),
	    	((t.ov_amount + t.ov_gst + t.ov_freight + t.ov_freight_tax + t.ov_discount) * -1 + t.alloc))) AS OutStanding
		FROM ".TB_PREF."debtor_trans t
    	WHERE t.debtor_no = ".db_escape($debtorno)
    	." AND t.type <> ".ST_CUSTDELIVERY;
	if ($to)
		$sql .= " AND t.tran_date < '$to'";
	$sql .= " GROUP BY debtor_no";

	$result = db_query($sql,"No transactions were returned");
	return db_fetch($result);
}

function getMemberTransactions($supplier_id, $from, $to)
{
	$debtorno = get_member_custid_from_supplier_id($supplier_id);
	$from = date2sql($from);
	$to = date2sql($to);
	
	$sql = "SELECT ".TB_PREF."supp_trans.rate as rate, ".TB_PREF."supp_trans.type as type, ".TB_PREF."supp_trans.reference as reference, ".TB_PREF."supp_trans.tran_date as tran_date,
				(".TB_PREF."supp_trans.ov_amount + ".TB_PREF."supp_trans.ov_gst + ".TB_PREF."supp_trans.ov_discount)
				AS TotalAmount, ".TB_PREF."supp_trans.alloc AS Allocated,
				((".TB_PREF."supp_trans.type = ".ST_SUPPINVOICE.")
					AND ".TB_PREF."supp_trans.due_date < '$to') AS OverDue, cmt.memo_ AS memo
						FROM ".TB_PREF."supp_trans, ".TB_PREF."comments cmt
    			WHERE ".TB_PREF."supp_trans.tran_date >= '$from' AND ".TB_PREF."supp_trans.tran_date <= '$to'
	    			AND ".TB_PREF."supp_trans.supplier_id = '$supplier_id' AND ".TB_PREF."supp_trans.ov_amount!=0
				AND cmt.type = ".TB_PREF."supp_trans.type
				AND cmt.id = ".TB_PREF."supp_trans.trans_no";
	
	
	
	
	
	
	if (strlen($debtorno) > 0)
	{
		$sql .= " Union All";
		$sql .= " SELECT ".TB_PREF."debtor_trans.rate as rate, ".TB_PREF."debtor_trans.type as type, ".TB_PREF."debtor_trans.reference as reference, ".TB_PREF."debtor_trans.tran_date as tran_date,
		(".TB_PREF."debtor_trans.ov_amount + ".TB_PREF."debtor_trans.ov_gst + ".TB_PREF."debtor_trans.ov_freight + ".TB_PREF."debtor_trans.ov_service_charge +
		".TB_PREF."debtor_trans.ov_freight_tax + ".TB_PREF."debtor_trans.ov_discount)
		AS TotalAmount, ".TB_PREF."debtor_trans.alloc AS Allocated,
		((".TB_PREF."debtor_trans.type = ".ST_SALESINVOICE.")
		AND ".TB_PREF."debtor_trans.due_date < '$to') AS OverDue, cmt.memo_ AS memo
				FROM ".TB_PREF."debtor_trans, ".TB_PREF."comments cmt
    	WHERE ".TB_PREF."debtor_trans.tran_date >= '$from'
		    	AND ".TB_PREF."debtor_trans.tran_date <= '$to'
		    	AND ".TB_PREF."debtor_trans.debtor_no = ".db_escape($debtorno)."
		AND ".TB_PREF."debtor_trans.type <> ".ST_CUSTDELIVERY."
		AND cmt.type = ".TB_PREF."debtor_trans.type
		AND cmt.id = ".TB_PREF."debtor_trans.trans_no";
		
	}
	
	$sql .= " ORDER BY tran_date";
	
	//error_log(sprintf(_("YIS::rep2011.php::getMemberTransactions()::SQL:: %s"), $sql));
	
	$TransResult = db_query($sql,"No transactions were returned");
	return $TransResult;
}

function getSupplierTransactions($supplier_id, $from, $to)
{
	$from = date2sql($from);
	$to = date2sql($to);

    $sql = "SELECT ".TB_PREF."supp_trans.*,
				(".TB_PREF."supp_trans.ov_amount + ".TB_PREF."supp_trans.ov_gst + ".TB_PREF."supp_trans.ov_discount)
				AS TotalAmount, ".TB_PREF."supp_trans.alloc AS Allocated,
				((".TB_PREF."supp_trans.type = ".ST_SUPPINVOICE.")
					AND ".TB_PREF."supp_trans.due_date < '$to') AS OverDue, cmt.memo_ AS memo
    			FROM ".TB_PREF."supp_trans, ".TB_PREF."comments cmt
    			WHERE ".TB_PREF."supp_trans.tran_date >= '$from' AND ".TB_PREF."supp_trans.tran_date <= '$to' 
    			AND ".TB_PREF."supp_trans.supplier_id = '$supplier_id' AND ".TB_PREF."supp_trans.ov_amount!=0
				AND cmt.type = ".TB_PREF."supp_trans.type
				AND cmt.id = ".TB_PREF."supp_trans.trans_no
    					ORDER BY ".TB_PREF."supp_trans.tran_date";

    $TransResult = db_query($sql,"No transactions were returned");

    return $TransResult;
}

function getCustomerTransactions($debtorno, $from, $to)
{
	$from = date2sql($from);
	$to = date2sql($to);

	$sql = "SELECT ".TB_PREF."debtor_trans.*,
		(".TB_PREF."debtor_trans.ov_amount + ".TB_PREF."debtor_trans.ov_gst + ".TB_PREF."debtor_trans.ov_freight + ".TB_PREF."debtor_trans.ov_service_charge +
		".TB_PREF."debtor_trans.ov_freight_tax + ".TB_PREF."debtor_trans.ov_discount)
		AS TotalAmount, ".TB_PREF."debtor_trans.alloc AS Allocated,
		((".TB_PREF."debtor_trans.type = ".ST_SALESINVOICE.")
		AND ".TB_PREF."debtor_trans.due_date < '$to') AS OverDue, cmt.memo_ AS memo
		FROM ".TB_PREF."debtor_trans, ".TB_PREF."comments cmt
    	WHERE ".TB_PREF."debtor_trans.tran_date >= '$from'
    	AND ".TB_PREF."debtor_trans.tran_date <= '$to'
    	AND ".TB_PREF."debtor_trans.debtor_no = ".db_escape($debtorno)."
		AND ".TB_PREF."debtor_trans.type <> ".ST_CUSTDELIVERY."
		AND cmt.type = ".TB_PREF."debtor_trans.type
		AND cmt.id = ".TB_PREF."debtor_trans.trans_no
    	ORDER BY ".TB_PREF."debtor_trans.tran_date";

	return db_query($sql,"No transactions were returned");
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

	$cols = array(0, 50, 75, 225, 300, 340, 410, 500);
	$headers = array(_('Date     '), _(''), _('Particulars'), _('Type'), _('No.'), _('Debit'), _('Credit'));
	$aligns = array('left', 'center',	'left',	'left',	'right', 'right', 'right');

    $params =   array( 	0 => $comments,
    			1 => array('text' => _('Period'), 'from' => $from, 'to' => $to),
    			2 => array('text' => _('Supplier'), 'from' => $supp, 'to' => ''),
				3 => array('text' => _('Suppress Zeros'), 'from' => $nozeros, 'to' => ''));

    $rep = new FrontReport(_('Member Statement'), "MemberStatement", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

	$total = array();
	$grandtotal = array(0,0,0,0);

	$sql = "SELECT supplier_id, supp_name AS name, curr_code FROM ".TB_PREF."suppliers WHERE 1=1";
	if ($fromsupp != ALL_TEXT)
		$sql .= " AND supplier_id=".db_escape($fromsupp);
	$sql .= " AND supp_member_number <> '' ORDER BY supp_name";
	$result = db_query($sql, "The customers could not be retrieved");

	while ($myrow=db_fetch($result))
	{
		if (!$convert && $currency != $myrow['curr_code'])
			continue;
		$accumulate = 0;
		
		$supp_bal = get_supplier_open_balance($myrow['supplier_id'], $from, $convert);
		$debtorno = get_member_custid_from_supplier_id($myrow['supplier_id']);
		if (strlen($debtorno) > 0)
		{
			$cust_bal = get_customer_open_balance($debtorno, $from);
		}
		
		$init[0] = $init[1] = 0.0;
		$init[0] = round2(abs($supp_bal['charges'] + $cust_bal['charges']), $dec);
		$init[1] = round2(Abs($supp_bal['credits'] + $cust_bal['credits']), $dec);
		$init[2] = round2($supp_bal['Allocated'] + $cust_bal['Allocated'], $dec);
		
// 		error_log(sprintf(_("YIS::rep2011.php::print_supplier_balances()::Charges:: %s"), $init[0]));
// 		error_log(sprintf(_("YIS::rep2011.php::print_supplier_balances()::credits:: %s"), $init[1]));
// 		error_log(sprintf(_("YIS::rep2011.php::print_supplier_balances()::Allocated:: %s"), $init[2]));
		
		if ($show_balance)
		{
			$init[3] = $init[0] - $init[1];
			$accumulate += $init[3];
		}
		else
		{
			$init[3] = round2($supp_bal['OutStanding'] + $cust_bal['OutStanding'], $dec);
		}
		$total = array(0,0,0,0);
		for ($i = 0; $i < 4; $i++)
		{
			$total[$i] += $init[$i];
			$grandtotal[$i] += $init[$i];
		}
		
		$res = getMemberTransactions($myrow['supplier_id'], $from, $to);
		
		if ($no_zeros && db_num_rows($res) == 0) continue;
		
		$rep->NewLine(1, 2);
		
		$rep->fontSize += 2;
		if ($fromsupp == ALL_TEXT) {//YIS::Print customer name only if printing for all customers.
			$rep->TextCol(0, 3, $myrow['name']);
			$rep->NewLine(1, 2);
		}
		$rep->fontSize -= 2;
		
		$rep->TextCol(2, 3,	_("Opening Balance"));
		$rep->AmountCol(5, 6, $init[0], $dec);
		$rep->AmountCol(6, 7, $init[1], $dec);
		
		//Print Cr or Dr depending onthe value
		if ($init[0] > 0 || $init[1] > 0) {
			if ($init[0] > 0)
				$rep->TextCol(1, 2, "Cr");
			else
				$rep->TextCol(1, 2, "Dr");
		}
		
		$rep->NewLine(1, 2);
		if (db_num_rows($res)==0) continue;
		$rep->Line($rep->row + 4);
		
		while ($trans=db_fetch($res))
		{
			if ($no_zeros && floatcmp(abs($trans['TotalAmount']), $trans['Allocated']) == 0) continue;
			$rep->NewLine(1, 2);
			
			$rep->DateCol(0, 1,	$trans['tran_date'], true);
			$rep->TextCol(2, 3,	$trans['memo']);
			$rep->TextCol(3, 4, $systypes_array[$trans['type']]);
			$rep->TextCol(4, 5,	$trans['reference']);
			
			$item[0] = $item[1] = 0.0;
			if ($trans['type'] == ST_CUSTCREDIT || $trans['type'] == ST_CUSTPAYMENT || $trans['type'] == ST_BANKDEPOSIT)
				$trans['TotalAmount'] *= -1;
				
			
			if ($convert)
				$rate = $trans['rate'];
			else
				$rate = 1.0;
				
			if ($trans['TotalAmount'] > 0.0)
			{
				$rep->TextCol(1, 2, "Cr");
				$item[0] = round2(abs($trans['TotalAmount']) * $rate, $dec);
				$rep->AmountCol(5, 6, $item[0], $dec);
				$accumulate += $item[0];
			}
			else
			{
				$rep->TextCol(1, 2, "Dr");
				$item[1] = round2(abs($trans['TotalAmount']) * $rate, $dec);
				$rep->AmountCol(6, 7, $item[1], $dec);
				$accumulate -= $item[1];
			}
				
			$item[2] = round2($trans['Allocated'] * $rate, $dec);
			
			if ($trans['TotalAmount'] > 0.0)
				$item[3] = $item[0] - $item[2];
			else
				$item[3] = ($item[1] - $item[2]) * -1;
				
			for ($i = 0; $i < 4; $i++)
			{
			$total[$i] += $item[$i];
			$grandtotal[$i] += $item[$i];
			}
			if ($show_balance)
				$total[3] = $total[0] - $total[1];
					
		}
		
		$rep->Line($rep->row - 8);
		$rep->NewLine(2);
		$rep->TextCol(2, 3,	_('Total'));
		
		//YIS::Print the total for both Cr. and Dr. columns
		$rep->AmountCol(5, 6, $total[0], $dec);
		$rep->AmountCol(6, 7, $total[1], $dec);
		
		/*
		 * Print Closing Balance
		 */
		$debitorcreditbal = $total[0] - $total[1];
		$rep->Line($rep->row  - 4);
		$rep->NewLine(2);
			
		$rep->TextCol(2, 3, _('Closing Balance'));
		if ($debitorcreditbal < 0) {
			$rep->TextCol(1, 2, "Cr");
			$rep->AmountCol(5, 6, abs($debitorcreditbal), $dec);
		}
		else {
			$rep->TextCol(1, 2, "Dr");
			$rep->AmountCol(6, 7, abs($debitorcreditbal), $dec);
		}
		
		$rep->Line($rep->row  - 4);
		$rep->NewLine(2);
	}
	
	$rep->fontSize += 2;
	//YIS::Modified:Print only if all customers are selected
	if ($fromsupp == ALL_TEXT) {
		$rep->TextCol(0, 3,	_('Grand Total'));
		$rep->fontSize -= 2;
		if ($show_balance)
			$grandtotal[3] = $grandtotal[0] - $grandtotal[1];
		$rep->AmountCol(5, 6, $grandtotal[0], $dec);
		$rep->AmountCol(6, 7, $grandtotal[1], $dec);
		$rep->Line($rep->row  - 4);
		$rep->NewLine();
	}
	

	
	$rep->End();
}

?>
