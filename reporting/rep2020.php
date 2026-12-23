<?php
/**********************************************************************
 Copyright (C) YIS.
 Added::14042016
 ***********************************************************************/
$page_security = $_POST ['PARAM_0'] == $_POST ['PARAM_1'] ? 'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
// ----------------------------------------------------------------
// ----------------------------------------------------------------
$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/sales/includes/sales_db.inc");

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
	$packing_slip = $_POST ['PARAM_3'];
	$comments = $_POST ['PARAM_4'];
	$orientation = $_POST ['PARAM_5'];
	
	//YIS::Added::21022015::Added to remove to in builk reporting
	if (!$to){
		$to = $from;
	}
	
	if (! $from || ! $to)
		return;
	
	$orientation = ($orientation ? 'L' : 'P');
	$dec = user_price_dec ();
	
	$fno = explode ( "-", $from );
	$tno = explode ( "-", $to );
	$from = min ( $fno [0], $tno [0] );
	$to = max ( $fno [0], $tno [0] );
	
	// Header text available in doctext.inc
// 	$cols = array (
// 			3,
// 			32,
// 			125,
// 			322,
// 			410,
// 			485 
// 	);
	$cols = array (
			20,
			60,
			125,
			322,
			410,
			485 
	);
	$aligns = array (
			'center',
			'center',
			'left',
			'center',
			'center',
			'left' 
	);
	
	$params = array (
			'comments' => $comments 
	);
	
	$cur = get_company_Pref ( 'curr_default' );
	
	if ($email == 0) {
		$rep = new FrontReport ( _ ( 'COG' ), "DeliveryNoteBulk", user_pagesize (), 9, $orientation );
	}
	if ($orientation == 'L')
		recalculate_cols ( $cols );
	for($i = $from; $i <= $to; $i ++) {
		if (! exists_customer_trans ( ST_CUSTDELIVERY, $i ))
			continue;
		$myrow = get_customer_trans ( $i, ST_CUSTDELIVERY );
		$branch = get_branch ( $myrow ["branch_code"] );
		$sales_order = get_sales_order_header ( $myrow ["order_"], ST_SALESORDER ); // ?
		if ($email == 1) {
			$rep = new FrontReport ( "", "", user_pagesize (), 9, $orientation );
			//$rep->title = _ ( 'COG' ); // Comment::Rosh::Modified::04032014::Added INVOICE
			$rep->filename = "cog" . $myrow ['reference'] . ".pdf";
		}
		
		$rep->SetHeaderType ( 'Header2_COG_1' );
			
		$rep->currency = $myrow ['curr_code']; // Modified to handle quote specific currency

		/*
		 * Get the currency symbol for this currency code
		 */
		$currencysymbol = getBranchCurrencySymbol ( $rep->currency );
		
		$rep->Font ();
		$rep->Info ( $params, $cols, null, $aligns );
		
		$contacts = get_branch_contacts ( $branch ['branch_code'], 'delivery', $branch ['debtor_no'], true );
		
		$rep->SetCommonData ( $myrow, $branch, $sales_order, '', ST_COG, $contacts );
		
		$rep->NewPage ();
		
		$result = get_customer_trans_details ( ST_CUSTDELIVERY, $i ); // Comment::Rosh::Added::09182013::Modified query in cust_trans_details_db.inc
		$SubTotal = 0;
		
		// Comment::Rosh::Added::09182013::Add Category description to Quote PDF reports
		$current_category = "";
		$Discount = 0; // Comment::Yukti::Added::04112013
		$Discountpercent = 0; // Comment::Yukti::Added::04112013
		$itemrow = 0; // Comment::Yukti::Added::17102014::Handle multiple lines for item Marks
		
		$itemrow = 0;
		$packagecount = 0; // For printing remarks in packaging slip
		$netweight = 0; // Comment::YIS::Added::09112014::Added for printing total net weight of the items
		$grossweight = 0; // Comment::YIS::Added::09112014::Added for printing total gross weight of the items
		
		
		//YIS::Print Order Description above the first row
		$currentfontsize =$rep->fontSize;
		$rep->fontSize = 9;
		$rep->Font('bold');
		$rep->TextCol(2, 4,	$rep->formData['orderdescription'], -2);
		$rep->fontSize = $currentfontsize;
		$rep->Font();
		
		$startrow = $rep->row;
		
		$rep->fontSize = $rep->fontSize - 1;
		$itemcount = 1;
		while ( $myrow2 = db_fetch ( $result ) ) {
			if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight)) {
				$rep->row = $startrow;
				$rep->NewPage ();
			}
			
			$Net = round2 ( ($myrow2 ["unit_price"] * $myrow2 ["quantity"]), user_price_dec () );
			$Discount = $Discount + ($myrow2 ["discount_percent"] * $myrow2 ["unit_price"] * $myrow2 ["quantity"]);
			$Discountpercent = $myrow2 ["discount_percent"];
			$prices [] = $Net;
			
			
			$lastrow = 0;
			if ($current_category != $myrow2 ['category_description']) {
				$rep->NewLine ();
				
				/* Print invoice number and date in the first row alone */
				if ($itemcount == 1) {
					$currentrow = $rep->row;
					$rep->TextColLines ( 5, 6, $rep->formData['trans_no'], - 2 );
					$rep->TextColLines ( 5, 6, sql2date($rep->formData['document_date']) , - 2 );
					$rep->row = $currentrow;
				}
				
				//$this->formData['document_date'];
				
				$currentrow = $rep->row;
				$rep->Font ( 'bold' );
				/* Add Category Marks here */
				$marksarray = explode ( "\n", $myrow2 ['marks'] );
				foreach ( $marksarray as $value ) {
					$printval = explode ( ":", $value );
					switch (trim ( $printval [0] )) {
						case "Category" :
							$rep->TextColLines ( 1, 2, trim ( $printval [1] ), - 2 );
					}
				}
				$lastrow = $rep->row;
				$rep->row = $currentrow;
				$rep->TextCol ( 3, 4, $myrow2 ['origin'], - 2 );//Origin Criteria
				//$rep->TextColLines ( 2, 3, $myrow2 ['category_description'], - 2 );
				
				$rep->TextColLines ( 2, 3, $myrow2 ['category_description'] . "\n" . "HS Code-" . $myrow2 ['hscode'], - 2 );
				
				$current_category = $myrow2 ['category_description'];
				if ($rep->row < $lastrow)
					$lastrow = $rep->row;
				$rep->row = $lastrow - 15;
				$itemrow = $lastrow;
			}
			
			
			$rep->Font ();
			
			// Addition ends here
			
			$items [] = $myrow2 ['stk_code'];
			$SubTotal += $Net;
			
			$currentrow = $rep->row;
			
			
			$rep->row = $itemrow;
			$currentrow = $itemrow;
			
			/* Print Item Marks and Package quantity */
			$marksarray = explode ( "\n", $myrow2 ['marks'] );
			foreach ( $marksarray as $value ) {
				$printval = explode ( ":", $value );
				switch (trim ( $printval [0] )) {
					case "Item" :
						$packages = $myrow2 ['package_quantity'] > 1 ? "S": "";
						if ($myrow2['package_quantity'] > 0) {
							$reptext = "Sl. No. " . ($packagecount+1) . " to " . ($packagecount + $myrow2['package_quantity']);
							$packagecount += $myrow2['package_quantity'];
						} else {
							$reptext = "";
						}
						$rep->TextColLines ( 1, 2, trim ( $printval [1] ) . "\n" . $myrow2 ['package_quantity'] . " " . $myrow2 ['packages'] .  $packages . "\n" . $reptext, - 2 ); // Temp comment
				}
			}
			/* If the above line wraps to additional lines reset the current row so that the next column can be printed on the original line */
			$itemrow = $rep->row;
			$rep->row = $currentrow;
			
			$rep->TextCol ( 0, 1, $itemcount, - 2 );//Item line count
			//$rep->TextCol ( 3, 4, "WO", - 2 );//Origin Criteria
			/* Gross Weight */
			$grossweight = 0;
			foreach ( $marksarray as $value ) {
				$printval = explode ( ":", $value );
				switch (trim ( $printval [0] )) {
					case "Gross Weight(Kg)" :
						if (! is_null ( trim($printval [1]) ) && is_numeric ( trim($printval [1]) ) && trim($printval [1]) > 0) {
							$grossweight += trim($printval [1]);
						}
					break;
				}
			}
			$rep->TextCol ( 4, 5, $grossweight . 'Kg', - 2 );//Gross Weight
			$rep->TextColLines ( 2, 3, $myrow2 ['description'], - 2 ); //Item name
			$itemcount++;
			
			if ($rep->row < $itemrow)
				$itemrow = $rep->row;
				
			$rep->row = $itemrow;
		}
		$rep->fontSize = $rep->fontSize + 1;
		$doctype = ST_CUSTDELIVERY;
		
		if ($email == 1) {
			$rep->End ( $email );
		}
	}
	
	$rep->SetHeaderType ( 'Header2_COG_2' );
	$rep->NewPage ();
	
	if ($email == 0)
		$rep->End ();
}

?>