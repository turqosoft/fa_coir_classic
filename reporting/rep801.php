<?php
/**********************************************************************
    Copyright (C) YIS
    YIS::Added::02022017::Ticket#137 - HRM & Payroll Enhancements
    YIS::Modified::10022017::Ticket#168-Salary advance deduction not handled correctly if multiple advances taken by employee
    YIS::Modified::10022017::Ticket#167 - Show timesheet entries 
    17042020::Feature #240 - PHASE 3 - [B11]Changes in PaySlip.(Week date and hours worked)
***********************************************************************/
$page_security = 'SA_PAYSLLIPVIEW';

// ----------------------------------------------------------------
// Creator: YIS
// date_: 02-02-2017
// Title: Employee Payslip
// ----------------------------------------------------------------
$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/sales/includes/sales_db.inc");
include_once ($path_to_root . "/includes/number_to_word.inc");
include_once ($path_to_root . "/hrm/employee_advances_db.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");

$packing_slip = 0;
// ----------------------------------------------------------------------------------------------------

print_deliveries ();

// ----------------------------------------------------------------------------------------------------
function print_deliveries() {
	global $path_to_root, $packing_slip, $alternative_tax_include_on_docs, $suppress_tax_rates, $no_zero_lines_amount;
	global $yis_order_no; // YIS::Added::21102014::To pass order number to pdf printing in doctext.inc
	
	include_once ($path_to_root . "/reporting/includes/pdf_report.inc");
	
	$from = $_POST ['PARAM_0'];
	$to = $_POST ['PARAM_1'];
	$email = $_POST ['PARAM_2'];
	//$packing_slip = $_POST ['PARAM_3'];
	$orientation = $_POST ['PARAM_4'];
	
	if (!$to){
		$to = $from;
	}
	
	if (! $from || ! $to)
		return;

	$multi = false;//Set to true if multi pay slip printing so that 2 slips can be accomodated in a single page
	if ($from < $to)
	{
	    $multi = true;
	}
		
		
    $orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec ();
	
	$fno = explode ( "-", $from );
	$tno = explode ( "-", $to );
	//Rearrange from and to if to is less than from
	$from = min ( $fno [0], $tno [0] );
	$to = max ( $fno [0], $tno [0] );
	// Header text available in doctext.inc
	$cols = array (
			3,
			32,
			125,
			322,
			410,
			485 
	);
	$aligns = array (
			'left',
			'left',
			'left',
			'center',
			'left',
			'left' 
	);
	
	$params = array (
			'comments' => $comments 
	);
	
	$cur = get_company_Pref ( 'curr_default' );
	if ($orientation == 'L')
		recalculate_cols ( $cols );
	
	$counter = 0;
	for($i = $from; $i <= $to; $i ++) {
		$i = $from;
		if (! exists_payslip ( $i ))
			continue;
		
		$counter++;
		//First get payslip information
		$result = get_payslip ( $i );
		$payslip = db_fetch($result);
		
	    //$myrow = get_payslip_view ( $i );//Get payslip details
		
		if ($email == 1) {
			$rep = new FrontReport ( "", "", user_pagesize (), 9, $orientation );
			$rep->filename = "payslip" . $payslip ['id'] . ".pdf";
		} else {
		    $rep = new FrontReport ( "", "", user_pagesize (), 9, $orientation );
		}
		$rep->SetHeaderType ( 'Header2_Payslip' );
		$rep->Font ();
		$rep->Info ( $params, $cols, null, $aligns );
		//YIS::Set the doc type here, which will be checked in doctext.inc
		$rep->SetCommonData ( $myrow, '', '', '', ST_EMPLPAYMENT, '' );
		
		//Got to the next page only for even counter
		if ($counter / 2 != 0)
		  $rep->NewPage ();
		/*
		 * Initialize variables for page layout
		 */
		
		//New and used variables starts here
		$rep->row = $rep->pageHeight - $rep->topMargin + 15;//YIS::used
		$top_row = $rep->pageHeight - $rep->topMargin + 15;
		$bottom_row = $rep->bottomMargin;
		
		$left_margin = $rep->leftMargin - 25;
		$right_margin = $rep->pageWidth - $rep->rightMargin - 8;
		$center_y = round($rep->pageHeight / 2);
		$center_x = round($rep->pageWidth / 2);
		
		//New and used variables ends here
		
		$rep->Font ();
 		/*
 		 * Print employee code
 		 */
 		$rep->fontSize = 10;
 		$rep->row = $top_row - 50;
 		$rep->TextWrapLines($left_margin+110, 150, $payslip ['empl_code']);
 		$rep->row = $top_row - 50;
 		$rep->TextWrapLines($center_x-30, 150, $payslip ['pf_no']);
 			
 		$rep->row = $top_row - 70;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['empl_name']);
 		$rep->row = $top_row - 70;
 		$rep->TextWrapLines($center_x-20, 150, $payslip ['esic_no']);

 		$rep->row = $top_row - 88;
 		$rep->TextWrapLines($left_margin+90, 150, $payslip ['designation']);
 		$rep->row = $top_row - 88;
 		$rep->TextWrapLines($center_x-40, 150, $payslip ['pan']);

 		$rep->row = $top_row - 106;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['responsibility']);

 		$rep->row = $top_row - 123;
 		//$rep->TextWrapLines($left_margin+70, 150, sql2date($payslip ['date_of_birth']));
 		$rep->row = $top_row - 123;
 		$rep->TextWrapLines($center_x-20, 150, $payslip ['year']);
 
 		$rep->row = $top_row - 141;
 		//$rep->TextWrapLines($left_margin+70, 150, sql2date($payslip ['date_of_join']));
 		$rep->row = $top_row - 141;
 		$monthNum  = $payslip ['month'];
 		$dateObj   = DateTime::createFromFormat('!m', $monthNum);
 		$monthName = $dateObj->format('F');
 		$rep->TextWrapLines($center_x-10, 150, $monthName);
 			
 		$rep->row = $top_row - 160;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['bank_name']);
 		$rep->row = $top_row - 160;
 		$rep->TextWrapLines($center_x-40, 150, $payslip ['week']);
 		
 		//Construct From date and To date from Year, Week, and Day
 		$year = $payslip ['year']; // Year 2010
 		$week = $payslip ['week']; // Week 1
 		//Assuming pay week is from Thursday to Wednesday
 		$end_day_of_week = 3;//4th day of week, Wednesday
 		

 		
 		$now = new DateTime();// empty argument returns the current date
 		$now->setISODate($year, $week, 3)->format('Y-m-d');
 		
 		$end_date = $now->format('d/m/Y');
 		
 		$interval = new DateInterval('P6D');//this objet represents a 7 days interval
 		$newDay = $now->sub($interval);
 		$start_date = $newDay->format('d/m/Y');
 		error_log("Start date is $start_date.");
 		error_log("End date is $end_date.");
 		
 		
 		$rep->row = $top_row - 160;
 		$rep->TextWrapLines($center_x+95, 150, $start_date);
 		$rep->row = $top_row - 160;
 		$rep->TextWrapLines($center_x+200, 150, $end_date);
 		
 		
 		$rep->row = $top_row - 178;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['account_no']);
 		$rep->row = $top_row - 178;
 		$rep->TextWrapLines($center_x-20, 150, sql2date($payslip ['date_paid']));
 		
 		//GET THE total hours worked
 		$work_hours = get_work_hours($payslip ['empl_id'], $start_date, $end_date);
 		if (strlen($work_hours) == 0) $work_hours = 0;
 		$rep->row = $top_row - 178;
 		$rep->TextWrapLines($center_x+105, 150, $work_hours);
 		
 		
 		/*
 		 * For workers print the timesheet entries
 		 */
 		//YIS::18122018::Don't print the details for now
//  		$timesheet = get_timesheet_ps($payslip ['id']);
//  		error_log("rep801.php:: 6");
//  		$rep->fontSize = 8;
//  		$increment = 0;
//  		while ($timesheet_row = db_fetch($timesheet)) {
//  		    $rep->row = $top_row - 50 - $increment;
//  		    $print_label = sql2date($timesheet_row["timesheet_date"]) . "- " . "(".$timesheet_row["category"] . ") - " . $timesheet_row["product"] . "- " . $timesheet_row["qty"]. $timesheet_row["units"];
//  		    $rep->TextWrapLines($center_x+60, 210, $print_label);
//  		    $increment += 20;
//  		}
 		
 		$rep->fontSize = 10;
 		$row_increment = 0;
 		//Now get the payslip details
 		$payslip_details_add = get_payslip_view($payslip ['id']);
 		$total_earnings = 0;
 		//Iterate through the result and print it.
 		while ($payslip_item_add = db_fetch($payslip_details_add)) {
 		    if ($payslip_item_add["amount"] > 0 && $payslip_item_add["contribution"] == 0)
 		    {
     		    $rep->row = $top_row - 230 - $row_increment;
     		    $rep->TextWrapLines($left_margin+20, 180, $payslip_item_add["wage_type"]);
     		    $rep->row = $top_row - 230 - $row_increment;
     		    $rep->TextWrapLines($left_margin+220, 58, formatInIndianStyle($payslip_item_add["amount"]), 'right');
     		    $row_increment += 10;
     		    $total_earnings += $payslip_item_add["amount"];
     		}
 		}
 		$rep->row = $top_row - 325;
 		$rep->TextWrapLines($left_margin+220, 58, formatInIndianStyle($total_earnings), 'right');
 			
 		
 		$payslip_details_deduct = get_payslip_view($payslip ['id']);
 		$row_increment = 0;
 		$total_deductions = 0;
 		while ($payslip_item_deduct = db_fetch($payslip_details_deduct)) {
 		    if ($payslip_item_deduct["amount"] < 0)
 		    {
 		        $rep->row = $top_row - 230 - $row_increment;
 		        $label = "";
 		        if ($payslip_item_deduct["ref_id"] != 0)
 		        {
 		            $label = get_advance_payment_type($payslip_item_deduct["ref_id"]);
 		        } else {
 		            $label = $payslip_item_deduct["wage_type"];
 		        }
 		        $rep->TextWrapLines($center_x+10, 180, $label);
 		        $rep->row = $top_row - 230 - $row_increment;
 		        $rep->TextWrapLines($center_x+220, 45, formatInIndianStyle(abs($payslip_item_deduct["amount"])), 'right');
 		        $row_increment += 10;
 		        $total_deductions += $payslip_item_deduct["amount"];
 		    }
 		}
 		$rep->row = $top_row - 325;
 		$rep->TextWrapLines($center_x+220, 45, formatInIndianStyle(abs($total_deductions)), 'right');
 		
 		$rep->row = $top_row - 350;
 		$rep->TextWrapLines($left_margin+220, 58, formatInIndianStyle(round($total_earnings + $total_deductions)), 'right');//Since total deductions is -ve it will subtract
 			
 		$numtostring = new num_to_string();
 		$words = $numtostring->get_string(round($total_earnings + $total_deductions));
 			
 		$rep->row = $top_row - 345;
 		$rep->TextWrapLines($center_x+50, 220, $words);
 			
 			
 		$rep->Font();
 		
 		
 		/*
 		 * Page 2
 		 */
 		/*
 		 * Print employee code
 		 */
 		$rep->fontSize = 10;
 		$rep->row = $center_y - 10 - 50;
 		$rep->TextWrapLines($left_margin+110, 150, $payslip ['empl_code']);
 		$rep->row = $center_y - 10 - 50;
 		$rep->TextWrapLines($center_x-30, 150, $payslip ['pf_no']);
 		
 		$rep->row = $center_y - 10 - 70;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['empl_name']);
 		$rep->row = $center_y - 10 - 70;
 		$rep->TextWrapLines($center_x-20, 150, $payslip ['esic_no']);
 		
 		$rep->row = $center_y - 10 - 88;
 		$rep->TextWrapLines($left_margin+90, 150, $payslip ['designation']);
 		$rep->row = $center_y - 10 - 88;
 		$rep->TextWrapLines($center_x-40, 150, $payslip ['pan']);
 		
 		$rep->row = $center_y - 10 - 106;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['responsibility']);
 		
 		$rep->row = $center_y - 10 - 123;
 		//$rep->TextWrapLines($left_margin+70, 150, sql2date($payslip ['date_of_birth']));
 		$rep->row = $center_y - 10 - 123;
 		$rep->TextWrapLines($center_x-20, 150, $payslip ['year']);
 		
 		$rep->row = $center_y - 10 - 141;
 		//$rep->TextWrapLines($left_margin+70, 150, sql2date($payslip ['date_of_join']));
 		$rep->row = $center_y - 10 - 141;
 		$monthNum  = $payslip ['month'];
 		$dateObj   = DateTime::createFromFormat('!m', $monthNum);
 		$monthName = $dateObj->format('F');
 		$rep->TextWrapLines($center_x-10, 150, $monthName);
 		
 		$rep->row = $center_y - 10 - 160;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['bank_name']);
 		$rep->row = $center_y - 10 - 160;
 		$rep->TextWrapLines($center_x-40, 150, $payslip ['week']);
 		
 		$rep->row = $center_y - 10 - 160;
 		$rep->TextWrapLines($center_x+95, 150, $start_date);
 		$rep->row = $center_y - 10 - 160;
 		$rep->TextWrapLines($center_x+200, 150, $end_date);
 		
 		
 		$rep->row = $center_y - 10 - 178;
 		$rep->TextWrapLines($left_margin+70, 150, $payslip ['account_no']);
 		$rep->row = $center_y - 10 - 177;
 		$rep->TextWrapLines($center_x-20, 150, sql2date($payslip ['date_paid']));
 		
 		$rep->row = $center_y - 10 - 177;
 		$rep->TextWrapLines($center_x+105, 150, $work_hours);
 		
 		$rep->fontSize = 10;
 		$row_increment = 0;
 		//Now get the payslip details
 		$payslip_details_add = get_payslip_view($payslip ['id']);
 		$total_earnings = 0;
 		//Iterate through the result and print it.
 		while ($payslip_item_add = db_fetch($payslip_details_add)) {
 		    if ($payslip_item_add["amount"] > 0 && $payslip_item_add["contribution"] == 0)
 		    {
 		        $rep->row = $center_y - 10 - 230 - $row_increment;
 		        $rep->TextWrapLines($left_margin+20, 180, $payslip_item_add["wage_type"]);
 		        $rep->row = $center_y - 10 -  230 - $row_increment;
 		        $rep->TextWrapLines($left_margin+220, 58, formatInIndianStyle($payslip_item_add["amount"]), 'right');
 		        $row_increment += 10;
 		        $total_earnings += $payslip_item_add["amount"];
 		    }
 		}
 		$rep->row = $center_y - 10 - 330;
 		$rep->TextWrapLines($left_margin+220, 58, formatInIndianStyle($total_earnings), 'right');
 		
 		$payslip_details_deduct = get_payslip_view($payslip ['id']);
 		$row_increment = 0;
 		$total_deductions = 0;
 		while ($payslip_item_deduct = db_fetch($payslip_details_deduct)) {
 		    if ($payslip_item_deduct["amount"] < 0)
 		    {
 		        $rep->row = $center_y - 10 - 230 - $row_increment;
 		        $label = "";
 		        if ($payslip_item_deduct["ref_id"] != 0)
 		        {
 		            $label = get_advance_payment_type($payslip_item_deduct["ref_id"]);
 		        } else {
 		            $label = $payslip_item_deduct["wage_type"];
 		        }
 		        $rep->TextWrapLines($center_x+10, 180, $label);
 		        $rep->row = $center_y - 10 - 230 - $row_increment;
 		        $rep->TextWrapLines($center_x+220, 45, formatInIndianStyle(abs($payslip_item_deduct["amount"])), 'right');
 		        $row_increment += 10;
 		        $total_deductions += $payslip_item_deduct["amount"];
 		    }
 		}
 		$rep->row = $center_y - 10 - 330;
 		$rep->TextWrapLines($center_x+220, 45, formatInIndianStyle(abs($total_deductions)), 'right');
 		
 		$rep->row = $center_y - 10 - 355;
 		$rep->TextWrapLines($left_margin+220, 58, formatInIndianStyle(round($total_earnings + $total_deductions)), 'right');//Since total deductions is -ve it will subtract
 		
 		$numtostring = new num_to_string();
 		$words = $numtostring->get_string(round($total_earnings + $total_deductions));
 		
 		$rep->row = $center_y - 10 - 350;
 		$rep->TextWrapLines($center_x+50, 220, $words);
 		
		$doctype = ST_EMPLPAYMENT;
		
		if ($email == 1) {
			$rep->End ( $email );
		}
	}
	if ($email == 0)
		$rep->End ();
}

?>