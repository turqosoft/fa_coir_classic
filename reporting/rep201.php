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
					AND ".TB_PREF."supp_trans.due_date < '$to') AS OverDue, cmt.memo_ AS memo
    			FROM ".TB_PREF."supp_trans, ".TB_PREF."comments cmt
    			WHERE ".TB_PREF."supp_trans.tran_date >= '$from' AND ".TB_PREF."supp_trans.tran_date <= '$to' 
    			AND ".TB_PREF."supp_trans.supplier_id = '$supplier_id' AND ".TB_PREF."supp_trans.ov_amount!=0
				AND cmt.type = ".TB_PREF."supp_trans.type
				AND cmt.id = ".TB_PREF."supp_trans.trans_no
    					ORDER BY ".TB_PREF."supp_trans.tran_date";

   // display_warning(sprintf(_("YIS::rep102.php::get_transactions SQL :: %s "), $sql));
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

	//YIS::Modified::24012015::Format changed per new requirement	
// 	$cols = array(0, 100, 130, 190,	250, 320, 385, 450,	515);

// 	$headers = array(_('Trans Type'), _('#'), _('Date'), _('Due Date'), _('Charges'),
// 		_('Credits'), _('Allocated'), _('Outstanding'));

// 	if ($show_balance)
// 		$headers[7] = _('Balance');
	
// 	$aligns = array('left',	'left',	'left',	'left',	'right', 'right', 'right', 'right');
	
	//YIS::Modified::24012015::Format changed per new requirement
	$cols = array(0, 50, 75, 225, 300, 340, 410, 500);
	$headers = array(_('Date     '), _(''), _('Particulars'), _('Type'), _('No.'), _('Debit'), _('Credit'));
	$aligns = array('left', 'center',	'left',	'left',	'right', 'right', 'right');

    $params =   array( 	0 => $comments,
    			1 => array('text' => _('Period'), 'from' => $from, 'to' => $to),
    			2 => array('text' => _('Supplier'), 'from' => $supp, 'to' => ''),
    			3 => array(  'text' => _('Currency'),'from' => $currency, 'to' => ''),
			4 => array('text' => _('Suppress Zeros'), 'from' => $nozeros, 'to' => ''));

    $rep = new FrontReport(_('Supplier Balances'), "SupplierBalances", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

	$total = array();
	$grandtotal = array(0,0,0,0);

	$sql = "SELECT supplier_id, supp_name AS name, curr_code FROM ".TB_PREF."suppliers";
	if ($fromsupp != ALL_TEXT)
		$sql .= " WHERE supplier_id=".db_escape($fromsupp);
	$sql .= " ORDER BY supp_name";
	$result = db_query($sql, "The customers could not be retrieved");

	while ($myrow=db_fetch($result))
	{
		if (!$convert && $currency != $myrow['curr_code'])
			continue;
		$accumulate = 0;
		$bal = get_open_balance($myrow['supplier_id'], $from, $convert);
		$init[0] = $init[1] = 0.0;
		$init[0] = round2(abs($bal['charges']), $dec);
		$init[1] = round2(Abs($bal['credits']), $dec);
		$init[2] = round2($bal['Allocated'], $dec);
		if ($show_balance)
		{
			$init[3] = $init[0] - $init[1];
			$accumulate += $init[3];
		}	
		else	
			$init[3] = round2($bal['OutStanding'], $dec);
		$total = array(0,0,0,0);
		for ($i = 0; $i < 4; $i++)
		{
			$total[$i] += $init[$i];
			$grandtotal[$i] += $init[$i];
		}
		$res = getTransactions($myrow['supplier_id'], $from, $to);
		if ($no_zeros && db_num_rows($res) == 0) continue;

		$rep->NewLine(1, 2);
		
		$rep->fontSize += 2;
		if ($fromsupp == ALL_TEXT) {//YIS::Print customer name only if printing for all customers.
			$rep->TextCol(0, 3, $myrow['name']);
			$rep->NewLine(1, 2);
		}
		//YIS::24012015::Modified::Don not print currency code
		//if ($convert) $rep->TextCol(2, 3,	$myrow['curr_code']);
		$rep->fontSize -= 2;
		$rep->TextCol(2, 3,	_("Open Balance"));//YIS::Modified
		$rep->AmountCol(5, 6, $init[0], $dec);
		$rep->AmountCol(6, 7, $init[1], $dec);
		
		//Print Cr or Dr depending onthe value
		if ($init[0] > 0 || $init[1] > 0) {
			if ($init[0] > 0)
				$rep->TextCol(1, 2, "Cr");
			else
				$rep->TextCol(1, 2, "Dr");
		}
		
// 		$rep->AmountCol(6, 7, $init[2], $dec);
// 		$rep->AmountCol(7, 8, $init[3], $dec);
		$rep->NewLine(1, 2);
		if (db_num_rows($res)==0) continue;

		$rep->Line($rep->row + 4);
		while ($trans=db_fetch($res))
		{
			if ($no_zeros && floatcmp(abs($trans['TotalAmount']), $trans['Allocated']) == 0) continue;
			$rep->NewLine(1, 2);
			
			$rep->DateCol(0, 1,	$trans['tran_date'], true);//YIS::Modified
			//$rep->TextCol(2, 3,	"Test Particulars");
			$rep->TextCol(2, 3,	$trans['memo']);
			$rep->TextCol(3, 4, $systypes_array[$trans['type']]);
			$rep->TextCol(4, 5,	$trans['reference']);
			
// 			if ($trans['type'] == ST_SUPPINVOICE)
// 				$rep->DateCol(3, 4,	$trans['due_date'], true);
			$item[0] = $item[1] = 0.0;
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
			//$rep->AmountCol(6, 7, $item[2], $dec);//YIS::Modified:Not required
			
			if ($trans['TotalAmount'] > 0.0)
				$item[3] = $item[0] - $item[2];
			else	
				$item[3] = ($item[1] - $item[2]) * -1;
			
			//YIS::Modified:Not required
// 			if ($show_balance)	
// 				$rep->AmountCol(7, 8, $accumulate, $dec);
// 			else	
// 				$rep->AmountCol(7, 8, $item[3], $dec);
			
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
		
		//YIS::Modified:Not required
// 		for ($i = 0; $i < 4; $i++)
// 		{
// 			$rep->AmountCol($i + 4, $i + 5, $total[$i], $dec);
// 			$total[$i] = 0.0;
// 		}
		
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
		
		//YIS::Modified:Not required
	// 	for ($i = 0; $i < 4; $i++)
	// 		$rep->AmountCol($i + 4, $i + 5,$grandtotal[$i], $dec);
	
		$rep->AmountCol(5, 6, $grandtotal[0], $dec);
		$rep->AmountCol(6, 7, $grandtotal[1], $dec);
		$rep->Line($rep->row  - 4);
		$rep->NewLine();
	}
	$rep->End();
}

?>
