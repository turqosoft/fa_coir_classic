<?php
//11032017::Sales order summary report with images for internal use
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// Title:	Print Sales Orders
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/sales/includes/sales_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

include_once($path_to_root . "/includes/number_to_word.inc");//Rosh::Added::23082015
//----------------------------------------------------------------------------------------------------

print_sales_orders();

$print_as_quote = 0;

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

	//$orientation = ($orientation ? 'L' : 'P');
	$orientation = 'L';

	//Headers set in doctext.inc
	//$cols =   array(4, 80, 260, 330, 405, 480, 550);
// 	$cols =   array(4, 150, 370, 425, 500);
// 	$aligns = array('left', 'left', 'left', 'left', 'left');
	$cols =   array(4, 150, 250, 370, 425, 500);
	$aligns = array('left', 'left', 'center', 'left', 'left', 'left');
	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	
	if ($email == 0)
	{
	    $rep = new FrontReport(_("ORDER SUMMARY"), "SalesOrderSummary", user_pagesize(), 9, $orientation);
	}
    if ($orientation == 'L')
    	recalculate_cols($cols);
    
	for ($i = $from; $i <= $to; $i++)
	{
		$myrow = get_sales_order_header($i, ST_SALESORDER);
		$baccount = get_default_bank_account($myrow['curr_code']);
		$params['bankaccount'] = $baccount['id'];
		$branch = get_branch($myrow["branch_code"]);
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _("ORDER SUMMARY");
			$rep->filename = "SalesOrderSummary" . $i . ".pdf";
		}
		else
		    $rep->title = _("ORDER SUMMARY");
        $rep->SetHeaderType('Header2_Ord_Summary');
		
		
// 		//$rep->currency = $cur;
// 		$rep->currency = $myrow['curr_code'];
// 		//YIS::Added::12082015::Get the currency symbol for this currency code
// 		$currencysymbol = getBranchCurrencySymbol($rep->currency);
		
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
		$rep->SetCommonData($myrow, $branch, $myrow, $baccount, ST_SALESORDER_SUMMARY, $contacts);
		$rep->NewPage();

		$result = get_sales_order_details($i, ST_SALESORDER);
		$SubTotal = 0;
		
		while ($myrow2=db_fetch($result))
		{
			checkPage($rep);
			
			$rep->Font('bold');
			$rep->TextColLines(0, 2, $myrow2['category_description'], -2);
			$rep->Font();
			
			$items[] = $myrow2['stk_code'];
			
			$currentrow = $rep->row;
			
			$img_height = 70;
			/*
			 * Now print the image of the product if available
			 */
			$image = company_path(). "/images/" . item_img_name($myrow2['stk_code']) . ".jpg";
// 			if (file_exists($image))
// 			{
// 			    //$rep->NewLine();
// 			    if ($rep->row - $img_height < $rep->bottomMargin)
// 			        $rep->NewPage();
// 			        $rep->AddImage($image, $rep->cols[1], $rep->row - $img_height, 0, $img_height);
// 			        $rep->row -= $img_height;
// 			        $rep->NewLine();
// 			        $newrow = $rep->row;
// 			}

            if (file_exists($image)) {
                $rep->AddImage($image, $rep->cols[2], $currentrow - $img_height, 0, $img_height);
                $image_bottom_row = $rep->row;
            }
				
			
			$rep->row = $currentrow;
			$rep->TextColLines(0, 3, $myrow2['description'], -2);
			$rep->row = $currentrow;
			if ($myrow2['package_quantity'] > 1) {
			    $rep->TextCol(3, 4,	"   " . $myrow2['package_quantity'] . " " . $myrow2['packages'] . "S", -2);
			} else {
			    $rep->TextCol(3, 4,	"   " . $myrow2['package_quantity'] . " " . $myrow2['packages'], -2);
			}
			if ($myrow2['quantity'] > 1) {
			    $rep->TextCol(4, 5,	"   " . $myrow2['quantity'] . " " . $myrow2['units'] . "S", -2);
			} else {
			    $rep->TextCol(4, 5,	"   " . $myrow2['quantity'] . " " . $myrow2['units'], -2);
			}
			
			if ($myrow2['package_quantity'] > 0) {
			 $total_quantity = $myrow2['package_quantity'] * $myrow2['quantity'];
			} else {
			    $total_quantity = $myrow2['quantity'];
			}
			
			if ($total_quantity > 1) {
			    $rep->TextCol(5, 6,	"   " . $total_quantity . " " . $myrow2['units'] . "S", -2);
			} else {
			    $rep->TextCol(5, 6,	"   " . $total_quantity . " " . $myrow2['units'], -2);
			}
			
			$rep->NewLine();
			$rep->TextColLines(0, 3, "Size : " . $myrow2['item_size'], -2);
			$rep->TextColLines(0, 3, "Color : " . $myrow2['item_color'], -2);
			$rep->TextColLines(0, 3, "Base : " . $myrow2['item_base'], -2);

			$line_comments = '';
			$marksarray = explode("\n", $myrow2['marks']);
			foreach ($marksarray as $value) {
			    $printval = explode(":", $value);
			    switch (trim($printval[0])) {
			        case "Customer SKU":
			            if (strlen(trim($printval[1])) > 0) {
			                $customer_sku = trim($printval[1]);
			            }
			            break;
                    case "Line Comments":
			             if (strlen(trim($printval[1])) > 0) {
			                 $line_comments = trim($printval[1]);
			            }
			            break;
			     }
			}
			$rep->TextColLines(0, 2, "Instructions : " . $line_comments, -2);
				
// 			if ($newrow > 0)
// 			 $rep->row = $newrow;
// 			$rep->NewLine(2);
// 			$newrow = 0;
			
			//$rep->row = $image_bottom_row;
			$rep->NewLine(3);
		}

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
	if ($report->row < $report->bottomMargin + (6 * $report->lineHeight)) {
		$report->NewPage();
		$success = true;
	}
	return $success;
}


?>