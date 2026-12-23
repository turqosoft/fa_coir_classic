<?php
/**********************************************************************
 YIS::Added::12102017::Print Service Order Issue
 19122017::Ticket#504: Restructure Issue Items to service order screen
 29012018::Ticket#565: Service Order Issue PDF not adding wastage to issued quantity
 ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");

include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

include_once($path_to_root . "/hrm/employee_db.inc");
include_once($path_to_root . "/admin/db/workflow_db.inc");

//----------------------------------------------------------------------------------------------------
print_so_issue();

function print_so_issue()
{
	global $path_to_root, $show_po_item_codes;

	include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$from = $_POST['PARAM_0'];
	$to = $_POST['PARAM_1'];
	$email = $_POST['PARAM_2'];
	$comments = $_POST['PARAM_3'];
	$orientation = $_POST['PARAM_4'];
	
	if (!$from || !$to) return;

	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec();
	$cols = array(4, 30, 450, 540);

	// $headers in doctext.inc
	$aligns = array('left',	'left',	'left', 'right');

	$params = array('comments' => $comments);

	$cur = get_company_Pref('curr_default');
	if ($email == 0)
		$rep = new FrontReport(_('SERVICE ORDER ISSUE'), "PurchaseOrderBulk", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);
	for ($i = $from; $i <= $to; $i++)
	{
		//$myrow = get_so($i);
		$myrow = get_service_order_issue($i);
		
		$service_order = get_service_order($myrow['order_no']);
		
		if ($email == 1)
		{
			$rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
			$rep->title = _('SERVICE ORDER ISSUE');
			$rep->filename = "ServiceOrderIssue" . $i . ".pdf";
		}
		$rep->SetHeaderType('Service_Issue_Header2');
		
		$rep->currency = $cur;
		$rep->Font();
		$rep->Info($params, $cols, $headers, $aligns);
		//$rep->SetCommonData($myrow, null, $myrow, $baccount, ST_SERVICEORDER, $contacts);
		$rep->SetCommonData($myrow, null, $service_order, null, ST_SOISSUE, null);
		
		$rep->NewPage();
		//$result = get_so_details($i);
		$result = get_service_order_issue_details($i);
		$SubTotal = 0;
		$items = $prices = array();
		
		$rep->NewLine();
		$rep->TextCol(0, 2, "Service Order# " . $service_order['reference'], -2);
		$rep->NewLine(2);

		$current_category = "";
		$for_item = "";
		
		$currentrow = 0;
		$nextrow = 0;
		$slno = 1;
		
		while ($myrow = db_fetch($result))
		{
		   
		    $item_info = get_item_short_info($myrow["stock_id"]);
		    
// 		    if (strlen($current_category) == 0)
// 		    {
// 		        $current_category = $item_info['category'];
// 		        $rep->TextCol(0, 3, strtoupper(htmlspecialchars_decode($item_info['category'])), -2);
// 		        $rep->NewLine();
// 		    } else if ($current_category != $item_info['category'])
// 		    {
// 		        $rep->TextCol(0, 3, strtoupper(htmlspecialchars_decode($item_info['category'])), -2);
// 		        $current_category = $item_info['category'];
// 		        $rep->NewLine();
// 		    }

            if (strlen($for_item) == 0)
            {
                $for_item = $myrow['soitemcode'];
                $parent_item_info = get_item_short_info($for_item);
                $rep->Font('bold');
                $rep->TextCol(0, 3, "For Item: (" . $for_item . ") " . strtoupper(htmlspecialchars_decode($parent_item_info['description'])), -2);
                $rep->Font();
                $rep->NewLine();
                
            } else if ($for_item != $myrow['soitemcode'])
            {
                $rep->NewLine();
                $for_item = $myrow['soitemcode'];
                $parent_item_info = get_item_short_info($for_item);
                $rep->Font('bold');
                $rep->TextCol(0, 3, "For Item: (" . $for_item . ") " . strtoupper(htmlspecialchars_decode($parent_item_info['description'])), -2);
                $rep->Font();
                $rep->NewLine();
            }
		    $rep->TextCol(0, 1,	$slno, -2);
		    $rep->TextCol(1, 2, "(". $myrow["stock_id"] .") " . strtoupper(htmlspecialchars_decode($item_info['description'])), -2);
		    //$rep->TextCol(2, 3, strtoupper(htmlspecialchars_decode($item_info['category'])), -2);
		    $rep->TextCol(2, 3,	$myrow["qty_issued"] + $myrow["qty_issued"] * .01 * $myrow["wastage"]. " " . $myrow['units'], -2);
		    $rep->NewLine();
		    $slno++;
		    $row++;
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

?>