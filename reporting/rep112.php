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

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// $ Revision:	2.0 $
// Creator:	Joe Hunt
// date_:	2005-05-19
// Title:	Receipts
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/includes/number_to_word.inc");//YIS::Added::23082015

//----------------------------------------------------------------------------------------------------

print_receipts();

//----------------------------------------------------------------------------------------------------
function get_receipt($type, $trans_no)
{
    $sql = "SELECT ".TB_PREF."debtor_trans.*,
				(".TB_PREF."debtor_trans.ov_amount + ".TB_PREF."debtor_trans.ov_gst + ".TB_PREF."debtor_trans.ov_freight + 
				".TB_PREF."debtor_trans.ov_freight_tax + ".TB_PREF."debtor_trans.ov_discount) AS Total, 
   				".TB_PREF."debtors_master.name AS DebtorName,  ".TB_PREF."debtors_master.debtor_ref,
   				".TB_PREF."debtors_master.curr_code, ".TB_PREF."debtors_master.payment_terms, "
   				.TB_PREF."debtors_master.tax_id AS tax_id,
   				".TB_PREF."debtors_master.address
    			FROM ".TB_PREF."debtor_trans, ".TB_PREF."debtors_master
				WHERE ".TB_PREF."debtor_trans.debtor_no = ".TB_PREF."debtors_master.debtor_no
				AND ".TB_PREF."debtor_trans.type = ".db_escape($type)."
				AND ".TB_PREF."debtor_trans.trans_no = ".db_escape($trans_no);
   	$result = db_query($sql, "The remittance cannot be retrieved");
   	if (db_num_rows($result) == 0)
   		return false;
    return db_fetch($result);
}

//YIS::Added::13082015
//YIS::Added::12082015::Format numbers depending on the currency
function valueFormat($inputvalue, $currency, $dec=0) {
	if ($currency != LOCAL_CURRENCY) {
		return number_format2($inputvalue, $dec);
	} else {
		return formatInIndianStyle($inputvalue);
	}
}

function get_allocations_for_receipt($debtor_id, $type, $trans_no)
{
	$sql = get_alloc_trans_sql("amt, trans.reference, trans.alloc", "trans.trans_no = alloc.trans_no_to
		AND trans.type = alloc.trans_type_to
		AND alloc.trans_no_from=$trans_no
		AND alloc.trans_type_from=$type
		AND trans.debtor_no=".db_escape($debtor_id),
		TB_PREF."cust_allocations as alloc");
	$sql .= " ORDER BY trans_no";
	//display_warning(sprintf(_("rep112.php::get_allocations_for_receipt Query ::: %s "), $sql));
	return db_query($sql, "Cannot retreive alloc to transactions");
}

function print_receipts()
{
	global $path_to_root, $systypes_array;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$comments = $_POST['PARAM_3'];
	$orientation = $_POST['PARAM_4'];

	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

 	$fno = explode("-", $from);
	$tno = explode("-", $to);
	$from = min($fno[0], $tno[0]);
	$to = max($fno[0], $tno[0]);

	$cols = array(4, 85, 150, 225, 275, 360, 450, 515);

	// $headers in doctext.inc
	$aligns = array('left',	'left',	'left', 'left', 'right', 'right', 'right');

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');

	$rep = new FrontReport(_('RECEIPT'), "ReceiptBulk", user_pagesize(), 9, $orientation);
   	if ($orientation == 'L')
    	recalculate_cols($cols);
    	
		
		/*
		 * Yukti::Use a separate quotation for international orders
		 * 19/07/2014 - Moved inside the loop so that it can take care of international and local format printing at one shot
		 */
//		if ($myrow['curr_code'] != "Rs")
//			$rep->SetHeaderType('Header2');
//		else 
//			$rep->SetHeaderType('Header2_1');
    	
//	$rep->currency = $cur;
	$rep->Font();
	$rep->Info($params, $cols, null, $aligns);

	for ($i = $from; $i <= $to; $i++)
	{
		if ($fno[0] == $tno[0])
			$types = array($fno[1]);
		else
			$types = array(ST_BANKDEPOSIT, ST_CUSTPAYMENT);
		foreach ($types as $j)
		{
			$myrow = get_receipt($j, $i);
		
			$rep->currency = $myrow['curr_code'];
			
			/*
			 * YIS::Added to get branch details instead of customer details.
			 */
			$branch = get_branch($myrow["branch_code"]);
			
			//YIS::Addition ends here
			
			$rep->SetHeaderType('Header2_default');
			
			if (!$myrow)
				continue;			
			$res = get_bank_trans($j, $i);
			$baccount = db_fetch($res);
			$params['bankaccount'] = $baccount['bank_act'];

			$contacts = get_branch_contacts($myrow['branch_code'], 'invoice', $myrow['debtor_no']);
			//YIS::Commented to add branch
			//$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_CUSTPAYMENT, $contacts);
			$rep->SetCommonData($myrow, $branch, $myrow, $baccount, ST_CUSTPAYMENT, $contacts);
			$rep->NewPage();
			$result = get_allocations_for_receipt($myrow['debtor_no'], $myrow['type'], $myrow['trans_no']);

			$doctype = ST_CUSTPAYMENT;

			$total_allocated = 0;
			$rep->TextCol(0, 4,	_("As advance / full / part / payment towards:"), -2);
			$rep->NewLine(2);
			
			while ($myrow2=db_fetch($result))
			{
				$rep->TextCol(0, 1,	$systypes_array[$myrow2['type']], -2);
				$rep->TextCol(1, 2,	$myrow2['reference'], -2);
				$rep->TextCol(2, 3,	sql2date($myrow2['tran_date']), -2);
				$rep->TextCol(3, 4,	sql2date($myrow2['due_date']), -2);
				//$rep->AmountCol(4, 5, $myrow2['Total'], $dec, -2);
				$rep->TextCol(4, 5, valueFormat($myrow2['Total'], $rep->currency, $dec));
				//$rep->AmountCol(5, 6, $myrow2['Total'] - $myrow2['alloc'], $dec, -2);
				$rep->TextCol(5, 6, valueFormat($myrow2['Total'] - $myrow2['alloc'], $rep->currency, $dec));
				//$rep->AmountCol(6, 7, $myrow2['amt'], $dec, -2);
				$rep->TextCol(6, 7, valueFormat($myrow2['amt'], $rep->currency, $dec));
				
				$total_allocated += $myrow2['amt'];
				$rep->NewLine(1);
				if ($rep->row < $rep->bottomMargin + (15 * $rep->lineHeight))
					$rep->NewPage();
			}

			$memo = get_comments_string($j, $i);
			if ($memo != "")
			{
				$rep->NewLine();
				$rep->TextColLines(1, 5, $memo, -2);
			}

			//$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
			$rep->row = $rep->bottomMargin + (17 * $rep->lineHeight);
			
			//display_warning(sprintf(_("YIS::rep112.php::Value %s "), $total_allocated));
			
			$rep->TextCol(3, 6, _("Total Allocated"), -2);
			//$rep->AmountCol(6, 7, $total_allocated, $dec, -2);
			$rep->TextCol(6, 7, valueFormat($total_allocated, $rep->currency, $dec), -2);
			
			$rep->NewLine();
			$rep->TextCol(3, 6, _("Left to Allocate"), -2);
			//$rep->AmountCol(6, 7, $myrow['Total'] - $total_allocated, $dec, -2);
			$rep->TextCol(6, 7, valueFormat($myrow['Total'] - $total_allocated, $rep->currency, $dec), -2);
			$rep->NewLine(2);
			$rep->Font('bold');
			
			$rep->TextCol(3, 5, _("TOTAL RECEIPT(" . $rep->currency . ")"), -2);
			
			if ($rep->currency != LOCAL_CURRENCY) {
				$words = price_in_words($myrow['Total'], ST_CUSTPAYMENT);//International price
			}
			//Comment::YIS::Modified::091182013::Indian price
			//Comment::YIS::Modified::23082015::New method for Indian price
			else {
// 				$words = no_to_words(round($myrow['Total'])) . "Only";
				$numtostring = new num_to_string();
				$words = $numtostring->get_string($myrow['Total']);
			}
			//$rep->AmountCol(6, 7, round($myrow['Total']), $dec, -2);
			$rep->TextCol(6, 7, valueFormat($myrow['Total'], $rep->currency, $dec), -2);
			
			//Get the customer currency
			if ($words != "")
			{
				$rep->NewLine();
				$rep->TextCol(0, 7, $rep->currency . ": " . $words, - 2);
				
			}
			
			$rep->Font();
			
			if ($rep->currency == "Rs") {
				$rep->NewLine();
				$rep->TextCol(6, 7, _("Received / Sign"), - 2);
				$rep->NewLine();
				$rep->TextCol(0, 2, _("By Cash / Cheque* / Draft No."), - 2);
				$rep->TextCol(2, 4, "______________________________", - 2);
				$rep->TextCol(4, 5, _("Dated"), - 2);
				$rep->TextCol(5, 6, "__________________", - 2);
				$rep->NewLine(1);
				$rep->TextCol(0, 2, _("Drawn on Bank"), - 2);
				$rep->TextCol(2, 4, "______________________________", - 2);
				$rep->TextCol(4, 5, _("Branch"), - 2);
				$rep->TextCol(5, 6, "__________________", - 2);
				$rep->TextCol(6, 7, "__________________");
			}
		}	
	}
	$rep->End();
}

?>