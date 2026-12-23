<?php
//18032017::Sales order details report with images for internal use
//25032017::Added Base and customer SKU
//12062017::Ticket#298-Font Size in Proforma Order Detail report

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// Title:	Print Sales Orders Details with images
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

	//Headers set in doctext.inc
	$cols = array(4, 60, 325, 400, 485);
	$aligns = array('left',	'left',	'left', 'center', 'left');
	
	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	
	if ($email == 0)
	{
	    $rep = new FrontReport(_("ORDER DETAILS"), "SalesOrderDetail", user_pagesize(), 9, $orientation);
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
			$rep->title = _("ORDER DETAIL");
			$rep->filename = "SalesOrderDetail" . $i . ".pdf";
		}
		else
		    $rep->title = _("ORDER DETAIL");
        $rep->SetHeaderType('Sales_Header2_Detail');
		
		
// 		//$rep->currency = $cur;
// 		$rep->currency = $myrow['curr_code'];
// 		//YIS::Added::12082015::Get the currency symbol for this currency code
// 		$currencysymbol = getBranchCurrencySymbol($rep->currency);
		
		$rep->Font();
		$rep->Info($params, $cols, null, $aligns);

		$contacts = get_branch_contacts($branch['branch_code'], 'order', $branch['debtor_no'], true);
		//$rep->SetCommonData($myrow, $branch, $myrow, $baccount, ST_SALESORDER_SUMMARY, $contacts);
		$rep->SetCommonData($myrow, $branch, $myrow, $baccount, ST_SALESORDER_DETAIL, $contacts);
		$rep->NewPage();

		$result = get_sales_order_details($i, ST_SALESORDER);
		$SubTotal = 0;
		$currentitem="";
		
		while ($myrow2=db_fetch($result))
		{
			//checkPage($rep);
			if (strlen($currentitem) > 0)
			    $rep->NewPage();
			
			$rep->Font('bold');
			$currentfontsize =$rep->fontSize;
			//Size
			$rep->Font('bold');
			$rep->fontSize = 15;
			
			$rep->TextColLines(0, 4, $myrow2['category_description'], -2);
			$rep->NewLine();
			
			//$rep->Font();
			
			$items[] = $myrow2['stk_code'];
			
			$currentrow = $rep->row;
			
			//$rep->row = $currentrow;
			$rep->TextColLines(0, 4, $myrow2['description'], -2);
			$rep->row = $currentrow;
// 			if ($myrow2['package_quantity'] > 1) {
// 			    $rep->TextCol(2, 3,	"   " . $myrow2['package_quantity'] . " " . $myrow2['packages'] . "S", -2);
// 			} else {
// 			    $rep->TextCol(2, 3,	"   " . $myrow2['package_quantity'] . " " . $myrow2['packages'], -2);
// 			}
// 			if ($myrow2['quantity'] > 1) {
// 			    $rep->TextCol(3, 4,	"   " . $myrow2['quantity'] . " " . $myrow2['units'] . "S", -2);
// 			} else {
// 			    $rep->TextCol(3, 4,	"   " . $myrow2['quantity'] . " " . $myrow2['units'], -2);
// 			}

			if ($myrow2['package_quantity'] != 0)
			 $total_quantity = $myrow2['package_quantity'] * $myrow2['quantity'];
			else 
			 $total_quantity = $myrow2['quantity'];
			
			if ($total_quantity > 1)
			    $units = $myrow2['units'] . "S";
			else
			    $units = $myrow2['units'];
			//$rep->TextCol(4, 5,	"   " . $total_quantity . " " . $units, -2);
			
			$rep->NewLine(3);
			//Package Weight
// 			$rep->Font('bold');
// 			$rep->TextCol(0, 1,	"Weight: ", -2);
// 			$rep->Font();
// 			$rep->TextColLines(1, 3, $myrow2['package_weight'] . " Grams", -2);
			
			
// 			$rep->TextCol(0, 2,	"Quantity: ", -2);
// 			$rep->Font();
			$rep->TextColLines(0, 4, "Quantity: " . $total_quantity . "  " . $units, -2);
			$rep->NewLine();
			
			
// 			$rep->TextCol(0, 2,	"Size: ", -2);
// 			$rep->Font();
			$rep->TextColLines(0, 4, "Size: ". $myrow2['item_size'], -2);
			$rep->NewLine();
			
			//Color
			$rep->Font('bold');
			$rep->TextCol(0, 1,	"Color: ", -2);
			$rep->Font();
			$rep->TextColLines(1, 3, $myrow2['item_color'], -2);
			$rep->NewLine();
			//Base
			$rep->Font('bold');
			$rep->TextCol(0, 1,	"Base: ", -2);
			$rep->Font();
			$rep->TextColLines(1, 3, $myrow2['item_base'], -2);
			$rep->NewLine();
			
			//Customer SKU
			$customer_sku = '';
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
			
			if (strlen($customer_sku) > 0) {
    			$rep->Font('bold');
    			$rep->TextCol(0, 1,	"SKU#: ", -2);
    			$rep->Font();
    			$rep->TextColLines(1, 3, $customer_sku, -2);
    			$rep->NewLine();
			}
			
// 			if (strlen($line_comments) > 0) {
// 			    $rep->Font('bold');
// 			    $rep->TextCol(0, 1,	"", -2);
// 			    $rep->Font();
// 			    $rep->TextColLines(1, 3, $line_comments, -2);
// 			    $rep->NewLine();
// 			}
				
			$rep->fontSize = $currentfontsize;
			
			//$rep->TextColLines(0, 3, "Order Notes : " . $myrow["comments"], -2);
			
			
			$rep->NewLine(3);
			
			$img_height = 250;
			/*
			 * Now print the image of the product if available
			 */
			$image = company_path(). "/images/" . item_img_name($myrow2['stk_code']) . ".jpg";
			if (file_exists($image))
			{
			    //$rep->NewLine();
			    if ($rep->row - $img_height < $rep->bottomMargin)
			        $rep->NewPage();
			        //$rep->AddImage($image, $rep->cols[0], $rep->row - $img_height, 0, $img_height);
			        $rep->AddImage($image, 100, $rep->row - $img_height, 0, $img_height);
			        $rep->row -= $img_height;
			        $newrow = $rep->row;
			}
				
				
				
// 			if ($newrow > 0)
// 			 $rep->row = $newrow;
// 			$rep->NewLine(2);
// 			$newrow = 0;
			
			$currentitem = $myrow2['stk_code'];
		}

		$doctype = ST_SALESORDER_DETAIL;
		
		$rep->Font();
		if ($email == 1)
		{
			$rep->End($email);
		}
	}
	
	if ($email == 0)
		$rep->End();
	
		
}

?>