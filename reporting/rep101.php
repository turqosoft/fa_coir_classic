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
$page_security = 'SA_CUSTPAYMREP';

// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Customer Balances
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/sales/includes/db/customers_db.inc");

//----------------------------------------------------------------------------------------------------

// trial_inquiry_controls();
print_customer_balances();

function get_open_balance($debtorno, $to)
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
	
	error_log(sprintf(_("YIS::rep101.php::get_open_balance()::SQL#***:: %s "), $sql));

    $result = db_query($sql,"No transactions were returned");
    return db_fetch($result);
}

function get_transactions($debtorno, $from, $to)
{
	$from = date2sql($from);
	$to = date2sql($to);

    $sql = "SELECT ".TB_PREF."debtor_trans.*,
		(".TB_PREF."debtor_trans.ov_amount + ".TB_PREF."debtor_trans.ov_gst + ".TB_PREF."debtor_trans.ov_freight + 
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

    error_log(sprintf(_("YIS::rep101.php::get_transactions()::SQL#***:: %s "), $sql));
    return db_query($sql,"No transactions were returned");
}

//----------------------------------------------------------------------------------------------------

function print_customer_balances()
{
    	global $path_to_root, $systypes_array;

    	$from = $_POST['PARAM_0'];
    	$to = $_POST['PARAM_1'];
    	$fromcust = $_POST['PARAM_2'];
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
	if ($fromcust == ALL_TEXT)
		$cust = _('All');
	else
		$cust = get_customer_name($fromcust);
    	$dec = user_price_dec();

	if ($currency == ALL_TEXT)
	{
		$convert = true;
		$currency = _('Balances in Home Currency');
	}
	else
		$convert = false;

	if ($no_zeros) $nozeros = _('Yes');
	else $nozeros = _('No');

	$cols = array(0, 50, 75, 225, 300, 340, 410, 500);

// 	$headers = array(_('Trans Type'), _('#'), _('Date'), _('Due Date'), _('Charges'), _('Credits'),
// 		_('Allocated'), 	_('Outstanding'));

	//YIS::Modified::23012015::Format changed per new requirement
	$headers = array(_('Date     '), _(''), _('Particulars'), _('Type'), _('No.'), _('Debit'), _('Credit'));
	
// 	if ($show_balance)
// 		$headers[7] = _('Balance');

	$aligns = array('left', 'center',	'left',	'left',	'right', 'right', 'right');

    $params =   array( 	0 => $comments,
    				    1 => array('text' => _('Period'), 'from' => $from, 		'to' => $to),
    				    2 => array('text' => _('Customer'), 'from' => $cust,   	'to' => ''),
    				    3 => array('text' => _('Currency'), 'from' => $currency, 'to' => ''),
						4 => array('text' => _('Suppress Zeros'), 'from' => $nozeros, 'to' => ''));

    $rep = new FrontReport(_('Customer Balances'), "CustomerBalances", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

	$grandtotal = array(0,0,0,0);
	$subtotal = array(0,0,0,0);

	$sql = "SELECT debtor_no, name, curr_code FROM ".TB_PREF."debtors_master ";
	if ($fromcust != ALL_TEXT)
		$sql .= "WHERE debtor_no=".db_escape($fromcust);
	$sql .= " ORDER BY name";
	$result = db_query($sql, "The customers could not be retrieved");
	$num_lines = 0;

	while ($myrow = db_fetch($result))
	{
		if (!$convert && $currency != $myrow['curr_code']) continue;
		
		$accumulate = 0;
		$rate = $convert ? get_exchange_rate_from_home_currency($myrow['curr_code'], Today()) : 1;
		$bal = get_open_balance($myrow['debtor_no'], $from, $convert);
		$init[0] = $init[1] = 0.0;
		$init[0] = round2(abs($bal['charges']*$rate), $dec);//YIS::Debit
		$init[1] = round2(Abs($bal['credits']*$rate), $dec);//YIS::Credit
		$init[2] = round2($bal['Allocated']*$rate, $dec);//YIS::Not required for display
		if ($show_balance)
		{
			$init[3] = $init[0] - $init[1];
			$accumulate += $init[3];
		}	
		else	
			$init[3] = round2($bal['OutStanding']*$rate, $dec);

		$res = get_transactions($myrow['debtor_no'], $from, $to);
		if ($no_zeros && db_num_rows($res) == 0) continue;

 		$num_lines++;
 		
 		$rep->NewLine(1, 2);
 		
		$rep->fontSize += 2;
		if ($fromcust == ALL_TEXT) {//YIS::Print customer name only if printing for all customers.
			$rep->TextCol(0, 3, $myrow['name']);
			$rep->NewLine(1, 2);
		}
		$rep->fontSize -= 2;
		$opening_balance = 0;
		
		$rep->TextCol(2, 3,	_("Open Balance"));
        //If Dr. is more
		if ($init[0] > $init[1]) {
		    $opening_balance = $init[0] - $init[1];
		    $rep->AmountCol(5, 6, $opening_balance, $dec);//YIS::Print Debit
		    $rep->TextCol(1, 2, "Dr");
		    $init[0] = $opening_balance;
		    $init[1] = 0;
		} else if ($init[0] < $init[1]) {
		    $opening_balance = $init[1] - $init[0];
		    $rep->AmountCol(6, 7, $opening_balance, $dec);//YIS::Print Credit
		    $rep->TextCol(1, 2, "Cr");
		    $init[0] = 0;
		    $init[1] = $opening_balance;
		} else {
		    $rep->AmountCol(5, 6, $opening_balance, $dec);//YIS::Print Debit
		    $rep->AmountCol(6, 7, $opening_balance, $dec);//YIS::Print Credit
		    $init[0] = 0;
		    $init[1] = 0;
		}
		
		//$rep->AmountCol(5, 6, $init[0], $dec);//YIS::Print Debit
		//$rep->AmountCol(6, 7, $init[1], $dec);//YIS::Print Credit
// 		$rep->AmountCol(6, 7, $init[2], $dec);//YIS::Not required for display
// 		$rep->AmountCol(7, 8, $init[3], $dec);//YIS::Not required for display

		//New
		//$grandtotal[0] += $init[0];
		//$grandtotal[1] += $init[1];
		//New End

		//Print Cr or Dr depending onthe value
// 		if ($init[0] > 0 || $init[1] > 0) {
// 			if ($init[0] > 0)
// 				$rep->TextCol(1, 2, "Dr");
// 			else
// 				$rep->TextCol(1, 2, "Cr");
// 		}
		
		$total = array(0,0,0,0);
		for ($i = 0; $i < 4; $i++)
		{
			$total[$i] += $init[$i];
			$grandtotal[$i] += $init[$i];
		}
		$rep->NewLine(1, 2);
// 		if (db_num_rows($res)==0)
// 			continue;
        $rep->Line($rep->row + 4);
		while ($trans = db_fetch($res))
		{
			//if ($no_zeros && floatcmp($trans['TotalAmount'], $trans['Allocated']) == 0) continue;
			if ($no_zeros && floatcmp($trans['TotalAmount']) == 0) continue;
			
			$rep->NewLine(1, 2);
			$rep->DateCol(0, 1,	$trans['tran_date'], true);
//			$rep->TextCol(2, 3, $trans['memo']);//Limit this text to 33 characters, else won't fit
			if (strlen($trans['memo']) > 25)
				$rep->TextCol(2, 3, substr($trans['memo'], 0, 25));
			else
				$rep->TextCol(2, 3, $trans['memo']);
			$rep->TextCol(3, 4, $systypes_array[$trans['type']]);
			$rep->TextCol(4, 5,	$trans['reference']);
			$item[0] = $item[1] = 0.0;
			if ($trans['type'] == ST_CUSTCREDIT || $trans['type'] == ST_CUSTPAYMENT || $trans['type'] == ST_BANKDEPOSIT)
				$trans['TotalAmount'] *= -1;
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
				$item[1] = round2(Abs($trans['TotalAmount']) * $rate, $dec);
				$rep->AmountCol(6, 7, $item[1], $dec);
				$accumulate -= $item[1];
			}
// 			$item[2] = round2($trans['Allocated'] * $rate, $dec);
// 			$rep->AmountCol(6, 7, $item[2], $dec);
			if ($trans['type'] == ST_SALESINVOICE || $trans['type'] == ST_BANKPAYMENT)
				$item[3] = $item[0] + $item[1] - $item[2];
			else	
				$item[3] = $item[0] - $item[1] + $item[2];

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
		$rep->TextCol(0, 3, _('Total'));
		
        $subtotal[0] += $total[0];
        $subtotal[1] += $total[1];

		$rep->AmountCol(5, 6, $total[0], $dec);
		$rep->AmountCol(6, 7, $total[1], $dec);
		$debitorcreditbal = $total[0] - $total[1];
		
   		$rep->Line($rep->row  - 4);
   		$rep->NewLine(2);
   		
   		$rep->TextCol(2, 3, _('Closing Balance'));
   		if ($debitorcreditbal < 0) {
   			$rep->TextCol(1, 2, "Cr");
			$rep->AmountCol(5, 6, abs($debitorcreditbal), $dec);
			$grandtotal[0] += abs($debitorcreditbal);
   		}
   		else {
   			$rep->TextCol(1, 2, "Dr");
			$rep->AmountCol(6, 7, abs($debitorcreditbal), $dec);
			$grandtotal[1] += abs($debitorcreditbal);
   		}
   		$rep->Line($rep->row  - 4);
   		$rep->NewLine(2);
	}
	
	$rep->TextCol(0, 3, _('Sub Total'));
	$subtotal_balance = 0;
	$rep->AmountCol(5, 6, $subtotal[0], $dec);
	$rep->AmountCol(6, 7, $subtotal[1], $dec);
	
	$rep->NewLine(2);
	$rep->TextCol(2, 3, _('Closing Balance'));
	if ($subtotal[0] > 0) {
	    $subtotal_balance = $subtotal[0] - $subtotal[1];
	    $rep->TextCol(1, 2, "Dr");
	    $rep->AmountCol(6, 7, $subtotal_balance, $dec);
	} else {
	    $subtotal_balance = $subtotal[1] - $subtotal[0];
	    $rep->TextCol(1, 2, "Cr");
	    $rep->AmountCol(5, 6, $subtotal_balance, $dec);
	}
	
	$rep->NewLine(2);
	$rep->fontSize += 2;
	$rep->TextCol(0, 3, _('Grand Total'));
	$rep->fontSize -= 2;
	if ($show_balance)
		$grandtotal[3] = $grandtotal[0] - $grandtotal[1];
	//YIS::No need to display
// 	for ($i = 0; $i < 4; $i++)
// 		$rep->AmountCol($i + 4, $i + 5, $grandtotal[$i], $dec);

	$rep->AmountCol(5, 6, $grandtotal[0], $dec);
	$rep->AmountCol(6, 7, $grandtotal[1], $dec);
	
	$rep->Line($rep->row  - 4);
	$rep->NewLine();
    	$rep->End();
}

?>
