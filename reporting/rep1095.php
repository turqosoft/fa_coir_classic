<?php
//YIS::Added::22032017::Packing slip from Sales Order
//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// Title:	Packing slip from Sales Order
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

include_once($path_to_root . "/includes/number_to_word.inc");
//----------------------------------------------------------------------------------------------------

print_sales_orders();

$print_as_quote = 0;

//YIS::Added::12082015::Format numbers depending on the currency
function valueFormat($inputvalue, $currency, $dec=0) {
	if ($currency != LOCAL_CURRENCY) {
		return number_format2($inputvalue, $dec);
	} else {
		return formatInIndianStyle($inputvalue);
	}
}


function print_sales_orders()
{
	global $path_to_root, $print_as_quote, $no_zero_lines_amount;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$currency = $_POST['PARAM_2'];
	$email = $_POST['PARAM_3'];
	$print_as_quote = $_POST['PARAM_4'];
	$comments = $_POST['PARAM_5'];
	$orientation = $_POST['PARAM_6'];

	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();

	//YIS::Modified::13082015::While adding tax details to the report
 	$cols =   array(2, 65, 235, 290, 338, 390, 440, 495);
 	$aligns = array('left', 'left', 'center', 'center', 'center', 'center', 'center', 'center');
//	$cols =   array(3, 65, 200, 330, 405, 480);
//	$aligns = array('left', 'left', 'left', 'center', 'right', 'right');
	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	
	if ($email == 0)
	{
	    $rep = new FrontReport(_("PACKING LIST"), "PackingListBulk", user_pagesize(), 9, $orientation);
	}
    if ($orientation == 'L')
    	recalculate_cols($cols);
    
	for ($i = $from; $i <= $to; $i++)
	{
		$myrow = get_sales_order_header($i, ST_SALESORDER);
		if ($currency != ALL_TEXT && $myrow['curr_code'] != $currency) {
			continue;
		}
		$baccount = get_default_bank_account($myrow['curr_code']);
		$params['bankaccount'] = $baccount['id'];
		$branch = get_branch($myrow["branch_code"]);
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('PACKING LIST');
			$rep->filename = "PackingList" . $i . ".pdf";
		}
		else
			$rep->title = _('PACKING LIST');
		
		if ($myrow['curr_code'] == LOCAL_CURRENCY)
			$rep->SetHeaderType('Header2');
		else
			$rep->SetHeaderType('Header2_2_packinglist');
		
		$rep->currency = $myrow['curr_code'];
		//YIS::Added::12082015::Get the currency symbol for this currency code
		$currencysymbol = getBranchCurrencySymbol($rep->currency);
		
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
		$rep->SetCommonData($myrow, $branch, $myrow, $baccount, ST_SALESORDER, $contacts);
		$rep->NewPage();
		
		$line_one = "Container No.-" . $rep->formData['containerno'] . "  Seal No.-" . $rep->formData['sealno'];
		$rep->TextColLines(0, 5,	$line_one, -2);
		//Print Sales Order Number
		$current_line = $rep->row;
		$rep->TextColLines(0, 5,	"PO#" . $rep->formData['customer_ref'], -2);
		//$rep->row = $current_line;

		$result = get_sales_order_details($i, ST_SALESORDER);
		$SubTotal = 0;
		$items = $prices = array();
		
		$current_category = "";
		$current_size = "";
		$current_marks = "";
		
		$total_nt_wt = 0;
		$total_gr_wt = 0;
		$current_sl_no = 1;
		$common_pkg_unit = "";
		
// 		if ($rep->formData['incoterms'])
// 		{
//     		//YIS::Print Incoterms just above rate, before the first category being printed
//     		$currentfontsize =$rep->fontSize; 
//     		$rep->fontSize = 9;
//     		$rep->Font('bold');
//     		$rep->TextCol(4, 5,	$rep->formData['incoterms'], -2);
//     		$rep->fontSize = $currentfontsize;
//     		$rep->Font();
// 		}
// 		//Print Currency
// 		$currentfontsize =$rep->fontSize;
// 		$rep->fontSize = 9;
// 		$rep->Font('bold');
// 		$rep->TextCol(5, 6,	$rep->currency . "   ", -2);
// 		$rep->fontSize = $currentfontsize;
// 		$rep->Font();
// 		$rep->NewLine();

		$currentfontsize =$rep->fontSize;
		$rep->fontSize = 9;
		$rep->Font('bold');
		$rep->TextCol(2, 4,	"PER BUNDLE", -2);
		$rep->TextCol(5, 6,	"IN CM", -2);
		$rep->TextCol(6, 7,	"Nett Wt.", -2);
		$rep->TextCol(7, 8,	"Gross Wt.", -2);
		$rep->fontSize = $currentfontsize;
		$rep->Font();
		$rep->NewLine();

		//HSN Size
		$hsnsize = get_company_pref('hsn_size');
		//Show HSN on sales reports
		$show_hsn = get_company_pref('show_sales_hsn');
		$hsn = '';
		
		$package_count = 0;
		while ($myrow2=db_fetch($result))
		{
		    $hsn = '';
		    $item_info = get_item_short_info($myrow2['stk_code']);
		    if ($show_hsn > 0 && $hsnsize > 0 && $item_info[hscode] != null) {
		        $hsn = "(HSN:";
		        $hsn .= substr($item_info[hscode], 0, $hsnsize);
		        $hsn .= ")";
		    }
		    
			if ($rep->row < $rep->bottomMargin + (10 * $rep->lineHeight))
			{
			    //$rep->fontSize = $currentfontsize;
			    $rep->NewPage();
			}
			$currentfontsize = $rep->fontSize;
			$rep->fontSize = 6;
				
			$package_count += $myrow2["package_quantity"];
			
			$lastrow = 0;
			
			/*
			 * Print category MARKS & category description
			 */
			if ($current_category != $myrow2['category_description'] || $current_size != $myrow2['item_size']) {
			    if ($current_category != null && $current_category != "")//Do not add a new line for the first category
				    $rep->NewLine();
				//$currentrow = $rep->row;
				$rep->Font('bold');
				$rep->TextColLines(0, 5, $myrow2['category_description'] . ":SIZE:" . $myrow2['item_size'] . $hsn, -2);
				$rep->Font();
// 				    if ($current_category != $myrow2['category_description'])
// 				    {
				        /*
				         * Add Category Marks here only for international shipments
				         */
				        $marksarray = explode("\n", $myrow2['marks']);
    					foreach ($marksarray as $value) {
    						$printval = explode(":", $value);
    						switch (trim($printval[0])) {
    							case "Category":
    							    if (strlen(trim($printval[1])) > 0) {
    							        //error_log(sprintf(_("YIS::rep109.php::print()::Category Marks:: %s "), $printval[1]));
    							        $marks = explode(",", trim($printval[1]));
    							        $first_line = true;
    							        foreach ($marks as $val) {
    							            //error_log(sprintf(_("YIS::rep109.php::print()::Category Marks after split:: %s "), $val));
    							            if ($first_line) {
    							                $rep->Font('bold');
    							                //$rep->Font('underline');
    							                $rep->TextColLines(0, 5, trim($val), -2);
    							                $rep->Font();
    							            } else {
    							                $rep->row = $rep->row+5;
    							                $rep->Font('italic');
    							                $rep->TextColLines(0, 5, trim($val), -2);
    							                $rep->Font();
    							            }
    							             
    								    //$rep->TextColLines(0, 5, "MARKS: " . trim($printval[1]), -2);
    							             $first_line = false;
    							        }
    							    }
    							break;
    				        }
    					}
// 				    }
				$current_category = $myrow2['category_description'];
				$current_size = $myrow2['item_size'];
			}
			
			$marksarray = explode("\n", $myrow2['marks']);
			foreach ($marksarray as $value) {
			    $printval = explode(":", $value);
			    switch (trim($printval[0])) {
			        case "Item":
			            $item_mrk = trim($printval[1]);
			            break;
                    case "Net Weight(Kg)":
			            if (strlen(trim($printval[1])) > 0) {
			                $net_wt = trim($printval[1]);
			            } else {
			                $net_wt = 0;
			            }
			            break;
			        case "Gross Weight(Kg)":
			            if (strlen(trim($printval[1])) > 0) {
			                $gross_wt = trim($printval[1]);
			            } else {
			                $gross_wt = 0;
			            }
			            break;
			        case "Pkg. Dimension":
			            if (strlen(trim($printval[1])) > 0) {
			                $pkg_dimension = trim($printval[1]);
			            } else {
			                $pkg_dimension = "";
			            }
			            break;
			    }
			}
				
			$rep->Font();
			/*
			 * Print item details
			 */
			$items[] = $myrow2['stk_code'];
				
			if ($myrow['curr_code'] != LOCAL_CURRENCY) {
			    $DisplayQty = number_format2($myrow2["quantity"],get_qty_dec($myrow2['stk_code']));
			} else {
			    $DisplayQty = formatInIndianStyle($myrow2["quantity"]);
			}
				
			if ($myrow['curr_code'] != LOCAL_CURRENCY) {//Export Order
			    //Print items marks for international only
			    if (strlen($item_mrk) > 0) {
			        $rep->TextColLines(0, 1, strlen($item_mrk), -2);
			    }
			}
			
			$common_pkg_unit = $myrow2['packages'];//Used for printing total package
            if ($myrow2['package_quantity'] > 1) {
                $pkgstring = $myrow2['package_quantity'] . " " .
                         $myrow2['packages'] . "S";
            } else {
                $pkgstring = $myrow2['package_quantity'] . " " .
                         $myrow2['packages'];
            }
            if ($DisplayQty > 1) {
                $qtystring = $DisplayQty . " " . $myrow2['units'] . "S";
            } else {
                $qtystring = $DisplayQty . " " . $myrow2['units'];
            }
            
            $item_string = $myrow2['description'] . " " . $pkgstring . " @ " . $qtystring;
            $itemrow = $rep->row;
            $rep->TextColLines(0, 3, $item_string, -2);
            $nextitemrow = $rep->row;
            
            $rep->row = $itemrow;
            $rep->fontSize += 2;
            
            
            $rep->TextCol(2, 3,	$net_wt . " KGS", -2);
            $rep->TextCol(3, 4,	$gross_wt . " KGS", -2);
            $slno_txt = $current_sl_no . " TO " . ($current_sl_no + $myrow2['package_quantity']-1);
            $rep->TextCol(4, 5,	$slno_txt, -2);
            $current_sl_no += $myrow2['package_quantity'];
            $rep->TextCol(5, 6,	$pkg_dimension, -2);
            $rep->TextCol(6, 7,	$myrow2['package_quantity'] * $net_wt, -2);
            $total_nt_wt += $myrow2['package_quantity'] * $net_wt;
            $rep->TextCol(7, 8,	$myrow2['package_quantity'] * $gross_wt, -2);
            $total_gr_wt += $myrow2['package_quantity'] * $gross_wt;
            
            //$rep->TextCol(3, 4,	$myrow2['package_quantity'] * $myrow2['quantity'], -2);
//             $rep->TextCol(4, 5,	$DisplayPrice, -2);
//             $rep->TextCol(5, 6,	$DisplayNet, -2);
            $rep->fontSize -= 2;
            $rep->row = $nextitemrow;
            
			$rep->fontSize = $currentfontsize;
		}
		
		$rep->NewLine();
		if ($package_count > 1) $common_pkg_unit .= "S";
		$rep->TextColLines(0, 5, "Total Package Count: " . $package_count . " " . $common_pkg_unit, -2);
		if ($myrow['comments'] != "")
		{
			$rep->TextColLines(0, 5, $myrow['comments'], -2);
		}
		
		$rep->row = $rep->bottomMargin + (8 * $rep->lineHeight);
		$rep->TextCol(6, 7,	$total_nt_wt. " KGS", -2);
		$rep->TextCol(7, 8,	$total_gr_wt. " KGS", -2);
		
		if ($myrow['curr_code'] == LOCAL_CURRENCY)
			$rep->row = $rep->bottomMargin + (15 * $rep->lineHeight);
		else
			$rep->row = $rep->bottomMargin + (11.5 * $rep->lineHeight);
		
		$doctype = ST_SALESORDER;

		$rep->NewLine();
		$rep->Font();
		if ($email == 1)
		{
			$rep->End($email);
		}
	}
	if ($email == 0)
		$rep->End();
}

function checkPage($report) {
	$success = false;
	if ($report->row < $report->bottomMargin - (1 * $report->lineHeight)) {
		$report->NewPage();
		$success = true;
	}
	return $success;
}


?>