<?php
/**********************************************************************
    Copyright (C) YIS
***********************************************************************/
//$page_security = $_POST ['PARAM_0'] == $_POST ['PARAM_1'] ? 'SA_SALESTRANSVIEW' : 'SA_SALESBULKREP';
$page_security = 'SA_SALESTRANSVIEW';

// ----------------------------------------------------------------
// $ Revision: 1.0 $
// Creator: YIS
// date_: 24-12-2015
// Title: Bank Covering Letter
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
	//$to = $_POST ['PARAM_1'];
	//$email = $_POST ['PARAM_2'];
	//$packing_slip = $_POST ['PARAM_3'];
	$orientation = $_POST ['PARAM_1'];
	$comments = $_POST ['PARAM_2'];
	
	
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
	
// 	if ($orientation == 'L')
// 		recalculate_cols ( $cols );
//	for($i = $from; $i <= $to; $i ++) {
		$i = $from;
		//ST_SALESINVOICE
		if (! exists_customer_trans ( ST_SALESINVOICE, $i ))
			continue;
		$myrow = get_customer_trans ( $i, ST_SALESINVOICE );
		$branch = get_branch ( $myrow ["branch_code"] );
		$sales_order = get_sales_order_header ( $myrow ["order_"], ST_SALESORDER ); // ?
		
		
//		if ($email == 1) {
			$rep = new FrontReport ( "", "", user_pagesize (), 9, $orientation );
			$rep->filename = "bankcoveringletter" . $myrow ['reference'] . ".pdf";
//		}
		
		$rep->SetHeaderType ( 'Header2_Cov_Let' );
			
		$rep->Font ();
		$rep->Info ( $params, $cols, null, $aligns );
		
		//YIS::Set the doc type here, which will be checked in doctext.inc
		$rep->SetCommonData ( $myrow, $branch, $sales_order, '', ST_COV_LET, $contacts );
		
		$rep->NewPage ();
		
		/*
		 * Initialize variables for page layout
		 */
		$rep->row = $rep->pageHeight - $rep->topMargin;//YIS::used
		$upper = $rep->row - 2 * $rep->lineHeight;//YIS::used
		$lower = $rep->bottomMargin + 8 * $rep->lineHeight;
		$right = $rep->pageWidth - $rep->rightMargin;
		$center = ($rep->pageWidth - $rep->rightMargin - $rep->leftMargin) / 2;
		
		$top_y = $upper;
		$bottom_y = $rep->bottomMargin;
		$yiline2 = $upper - 6 * $rep->lineHeight;//
		$yiline3 = $upper - 21.5 * $rep->lineHeight;
		$yiline4 = $upper - 47 * $rep->lineHeight;
		$yiline4_1 = $upper - 51 * $rep->lineHeight;
		$ycenterstop = $upper - 21.5 * $rep->lineHeight;//Y
		$yline2_1 = $upper - 12 * $rep->lineHeight;//
		$yline2_2 = $upper - 17.5 * $rep->lineHeight;
		$yline2_3 = $upper - 19.5 * $rep->lineHeight;
		$yline2_4 = $upper - 13.5 * $rep->lineHeight;
		
		$yline1_1 = $upper - 2.5 * $rep->lineHeight;
		$yline1_2 = $upper - 4.5 * $rep->lineHeight;
		
		$yiline_sig = $yiline4_1 - 1 * $rep->lineHeight;
		$vertcol = $center+$center/4 + 50;//start for line 3.1
		
		$width = ($right - $rep->leftMargin) / 5;
		$icol = $rep->pageWidth / 2;
		$ccol = $rep->cols[0] + 4;
		$c2col = $ccol + 60;
		$ccol2 = $icol / 2;
		$mcol = $icol + 8;
		$mcol2 = $rep->pageWidth - $ccol2;
		$cols = count($rep->cols);
		$col = $rep->leftMargin;
		
		
		/*
		 * Draw the boxes on first page
		 */
		$rep->LineTo($rep->leftMargin, $top_y ,$rep->leftMargin, $lower);//Left out vertical
		$rep->LineTo($right, $top_y ,$right, $lower);//Right out vertical box
		$rep->LineTo($center, $top_y ,$center, $lower);//Main center line
		$rep->LineTo($rep->leftMargin, $top_y ,$right, $top_y);//Top horizontal::1
		$rep->LineTo($center, $yiline2+45 ,$right, $yiline2+45);
		$rep->LineTo($center, $yiline2+25 ,$right, $yiline2+25);
		$rep->LineTo($rep->leftMargin, $yiline2 ,$right, $yiline2);//horizontal::2
		$rep->LineTo($rep->leftMargin, $yline2_1 ,$right, $yline2_1);//horizontal::2.1
		$rep->LineTo($rep->leftMargin, $yline2_1-30, $right, $yline2_1-30);//horizontal::3
		$rep->LineTo($rep->leftMargin, $lower, $right, $lower);//Bottom horizontal::5
		
		/*
		 * Title for various boxes/data
		 */
		$tmpfontsize = $rep->fontSize;
		$rep->fontSize = 7;
		$rep->Font('bold');
		$rep->TextWrap($rep->leftMargin+2, $top_y-8, $center + $center/2, _("Drawer(Exporter)"), 'left');
			
		$rep->TextWrap($rep->leftMargin+2, $yiline2-8, $center + $center/2, _("Drawee(Consignee)"), 'left');
		$rep->TextWrap($center+2, $yiline2-8, $center + 80, _("Drawee (If other than consignee)"), 'left');
		$rep->TextWrap($center+2, $top_y-8, $center + $center/2, _("Invoice No. & Date"), 'left');
		$rep->TextWrap($center+$center/2+2, $top_y-8, $center + $center/2, _("Exporter's Ref."), 'left');
 		$rep->TextWrap($center+2, $top_y-34, $center + $center/2, _("Buyer's Order No. & Date"), 'left');
 		$rep->TextWrap($center+2, $top_y-55, $center + 80, _("RBI Code No."), 'left');
 		$rep->TextWrap($center+175, $top_y-55, $center + 100, _("IE Code"), 'left');
 		$rep->TextWrap($rep->leftMargin+2, $yline2_1-9, $center + $center/2, _("Bank"), 'left');
 		$rep->TextWrap($center+2, $yline2_1-9, $center + 80, _("ECGC Policy No. & Date"), 'left');
		
		$rep->fontSize = $tmpfontsize;
		
		$logo_row = $rep->row-95;
		/*
		 * Print Company Logo
		 */
		$logo = company_path() . "/images/" . $rep->company['coy_logo'];
		if ($rep->company['coy_logo'] != '' && file_exists($logo))
		{
			$rep->AddImage($logo, $ccol, $logo_row, 0, 60);
		}
		
		$rep->font();
		$addrrow = $logo_row + 60;
		/*
		 * Print company address
		 */
		$currentfontsize = $rep->fontSize;
		$rep->fontSize = 8;
		$rep->row = $addrrow;
		$rep->TextWrapLines($ccol+90, $icol+80, $rep->company['postal_address']);
		
		
		if (@$rep->company['phone'])
		{
			$rep->Font('bold');
			$rep->Text($ccol+90, _("Phone:"), $c2col);
			$rep->Font();
			$rep->Text($c2col+60, $rep->company['phone'], $mcol);
		}
		if (@$rep->company['fax'])
		{
			$rep->NewLine();
			$rep->Font('bold');
			$rep->Text($ccol+90, _("Fax:"), $c2col);
			$rep->Font();
			$rep->Text($c2col+60, $rep->company['fax'], $mcol);
		}
		if (@$rep->company['email'])
		{
			$rep->NewLine();
			$rep->Font('bold');
			$rep->Text($ccol+90, _("Email:"), $c2col);
			$rep->Font();
			$url = "mailto:" . $rep->company['email'];
			$rep->SetTextColor(0, 0, 255);
			$rep->Text($c2col+60, $rep->company['email'], $mcol);
			$rep->SetTextColor(0, 0, 0);
			$rep->addLink($url, $c2col+60, $rep->row, $mcol, $rep->row + $rep->lineHeight);
		}
		
		$rep->row = $top_y-20;
		//Invoice No. & Date"
		$rep->Text($mcol, $rep->formData['document_number'] . "   " . sql2date($rep->formData['document_date']));
// 		display_warning(sprintf(_("YIS::rep2022.php::report::in report %s "), "TEST"));
		
// 		display_warning(sprintf(_("YIS::rep2022.php::report::AUX info size %s "), sizeof($aux_info)));
		/*
		 * Exporter's Ref.
		 */
//		$rep->Text($mcol+100, "TEST EXPORT REF");//entered here for trial. Use the one inside the loop below
// 		foreach($aux_info as $info_header => $info_content)
// 		{
// 			display_warning(sprintf(_("YIS::rep2022.php::report::aux_info name %s "), trim($info_header)));
// 			switch (trim($info_header)) {
// 				case "Exporter Reference":
// 					$rep->Text($mcol+100, trim($info_content));
// 					//$rep->Text($mcol+100, "TEST");
// 					break;
// 			}
// 			$rowcount++;
// 		}
// 		$rep->Text($mcol+100, $exporterref);
		/*
		 * Get Misc string
		 */
		$miscstring = get_misc_string(ST_SALESINVOICE, $rep->formData['trans_no']);
// 		if ($this->currency != LOCAL_CURRENCY){
// 			display_warning(sprintf(_("YIS::doctext.inc::miscstring.# %s "), "Setting misc string in USD"));
// 			$incoterms = '';
			if ($miscstring != '') {
				$miscstringarray = explode("\n", $miscstring);
					
				foreach ($miscstringarray as $value) {
					$printval = explode(":", $value);
					switch (trim($printval[0])) {
						case "Pre-Carriage by":
							$precarriageby = trim($printval[1]);
							break;
						case "Place of Receipt by Pre-carrier":
							$placeofreceipt = trim($printval[1]);
							break;
						case "Vessel/Flight No.":
							$vesselflightno = trim($printval[1]);
							break;
						case "Port of Loading":
							$portofloading = trim($printval[1]);
							break;
						case "Port of Discharge":
							$portofdischarge = trim($printval[1]);
							break;
						case "Final Destination":
							$finaldestination = trim($printval[1]);
							break;
						case "Other References":
							$otherref = trim($printval[1]);
							break;
						case "Exporter Reference":
							$exporterref = trim($printval[1]);
							break;
						case "Incoterms":
							$incoterms = trim($printval[1]);
							break;
					}
				}
 			}
// 		}
 		$rep->Text($mcol+100, $exporterref);
		
		//$rep->Text($mcol+100, $exporterref);
				
		$rep->row = $top_y-43;
		//Buyer's Order No. & Date
		//$rep->Text($mcol, $rep->formData['document_number'] . "         " . sql2date($rep->formData['document_date']));
		$rep->Text($mcol, $myrow ["order_"] . "    " . sql2date($sales_order['ord_date']));
		
		
		$rep->row = $top_y-65;
		//RBI Code Number, IE Code
		$rep->Text($mcol, "RBI Code Test" . "                            " . "IE Code Test");
		
		/*
		 * Print consignee address
		 */
		$temp = $rep->row = $rep->row - $rep->lineHeight;
		$rep->NewLine(1);
		$rep->TextWrapLines($ccol, $icol - $ccol, $sales_order['delivery_address']);
		
		/*
		 * Print billing address if different from consigneee address
		 */
		if ($sales_order['delivery_address'] != $branch['br_address']) {
			$rep->row = $temp;
			$rep->NewLine(1);
			$rep->TextWrapLines($ccol+230, $icol - $ccol, $branch['br_address']);
		}
		
		/*
		 * Get the Bank Details
		 */
		$bankaccounts = get_bank_accounts();
		while ($bankaccount = db_fetch($bankaccounts))
		{
			if ($bankaccount['dflt_curr_act'] == 1)
				$dfltbankaccount = $bankaccount['bank_name'];
		}
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-20, $center + $center/2, $dfltbankaccount, 'left');
		
		$rep->row = $top_y-30;
		
		/* ECGC Policy No. & Date */
		$rep->TextWrap($center+2, $yline2_1-20, $center + 80, _("ASDF/222/22 24/02/2015"), 'left');
		
		/* 1st Line */
		$rep->row = $yline2_1 - 40;
		$rep->Font('bold');
		$rep->TextWrapLines($rep->leftMargin+2, 210, "Please Receive the following documents for disposal as per instructions:");
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-70, $center + 80, _("Documents                          Number"), 'left');
		$rep->Font();
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-90, $center + 80, _("1. Draft No. & Date                Sight                          Usance"), 'left');
		
		$amountfcy = "12345";
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-110, $center + 80, _("Amount FCY  " . $amountfcy), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-130, $center + 80, _("2. Invoice No. & Date"), 'left');
		
		//$rep->Text($mcol, $rep->formData['document_number'] . "   " . sql2date($rep->formData['document_date']));
		
		$commercial_date = $rep->formData['document_number'] . "                            " . sql2date($rep->formData['document_date']);
		$consular_date = $rep->formData['document_number'] . "                            " . sql2date($rep->formData['document_date']);
		$customs_date = $rep->formData['document_number'] . "                            " . sql2date($rep->formData['document_date']);
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-150, $center + 80, _("Commercial :                        " . $commercial_date), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-170, $center + 80, _("Consular     :                        " . $consular_date), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-190, $center + 80, _("Customs      :                        " . $customs_date), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-210, $center + 80, _("3. Packing List No. & Date"), 'left');
		
		$packing_list_no_date = "1234" . "    " . "10/03/2015";
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-230, $center + 80, _($packing_list_no_date), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-250, $center + 80, _("4. Bill of lading No. & Date / CTD No. & Date"), 'left');
		
		$bl_original = "1234" . "         " . "10/03/2015";
		$bl_nonnego = "1234" . "         " . "10/03/2015";
		$airway = "1234" . "         " . "10/03/2015";
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-270, $center + 80, _("Original              : " . $bl_original), 'left');
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-290, $center + 80, _("Non Negotiable        : " . $bl_nonnego), 'left');
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-310, $center + 80, _("Air Way Bill No. & Date : " . $airway), 'left');
		
		$post_parcel_no_date = "1234". "            ". "10/03/2015";
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-330, $center + 80, _("Post Parcel Receipt No & Date : " . $post_parcel_no_date), 'left');
		
		$cog_no_date = "1234". "            ". "10/03/2015";
		$gsp_no_date = "1234". "            ". "10/03/2015";
		$insp_no_date = "1234". "            ". "10/03/2015";
		$ins_no_date = "1234". "            ". "10/03/2015";
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-350, $center + 80, _("5. Certificate of Origin No. & Date"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-370, $center + 80, _($cog_no_date), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-390, $center + 80, _("6. GSP Certificate of Origin & Date"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-410, $center + 80, _($gsp_no_date), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-430, $center + 80, _("7. Inspection Certificate No. & Date"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-450, $center + 80, _($insp_no_date), 'left');
		
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-470, $center + 80, _("8. Insurance Policy/Certificate & Date"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $yline2_1-490, $center + 80, _($ins_no_date), 'left');
		
		
		
		/* Right hand side */
		$rep->Font('bold');
		$rep->TextWrap($center+2, $yline2_1 - 40, $center + 80, _("Instructions (Please tick as required)"), 'left');
		$rep->Font();
		
		$rep->TextWrap($center+2, $yline2_1 - 60, $center + 80, _("1. Collect"), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 80, $center + 80, _("2. Purchase/Discount"), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 100, $center + 80, _("3. Despatch documents by registered air mail/ courier"), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 120, $center + 80, _("4. Release documents against payment/acceptance"), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 140, $center + 80, _("5. Cable advice of non payment/non acceptance"), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 160, $center + 80, _("6. In case of non payment/non acceptance, protest/do not protest"), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 180, $center + 80, _("7. Negotiate documents drawn under LC No."), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 200, $center + 80, _("Issued By: "), 'left');
		
		$acc_no = "1231231213";
		
		$rep->TextWrap($center+2, $yline2_1 - 220, $center + 80, _("8. Credit our A/c No.  " . $acc_no), 'left');
		$rep->TextWrap($center+2, $yline2_1 - 230, $center + 80, _("on realisation of payment."), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 250, $center + 80, _("9. Advice payment by Telex/Cable/Fax/SWIFT."), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 270, $center + 80, _("10. Deduct charges/collect charges from"), 'left');
		$rep->TextWrap($center+2, $yline2_1 - 290, $center + 80, _("________________________________________________________"), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 310, $center + 80, _("11. Do not waive charges/ Interest recoverable from drawee."), 'left');
		
		$rep->TextWrap($center+2, $yline2_1 - 330, $center + 80, _("12. Collect interest @___________p.a. from"), 'left');
		$rep->TextWrap($center+2, $yline2_1 - 350, $center + 80, _("___________________________________________"), 'left');
		$rep->TextWrap($center+2, $yline2_1 - 370, $center + 80, _("_____________________________________  till "), 'left');
		$rep->TextWrap($center+2, $yline2_1 - 390, $center + 80, _("___________________________________________"), 'left');
		
		$rep->row = $yline2_1 - 410;
		$rep->TextWrapLines($center+2, 310, "13. Adjust our packing credit A/C and/or credit the proceeds to cash credit/current account.");
		
		$rep->Font();
		/*
		 * Second page starts here
		 */
		$rep->NewPage ();

		/*
		 * Draw the boxes on first page
		 */
		$rep->LineTo($rep->leftMargin, $top_y ,$rep->leftMargin, $top_y-340);//Left out vertical
 		$rep->LineTo($right, $top_y ,$right, $top_y-340);//Right out vertical box
 		$rep->LineTo($center, $top_y ,$center, $top_y-340);//Main center line
 		$rep->LineTo($rep->leftMargin, $top_y ,$right, $top_y);//Top horizontal::1
// 		$rep->LineTo($center, $yiline2+45 ,$right, $yiline2+45);
// 		$rep->LineTo($center, $yiline2+25 ,$right, $yiline2+25);
// 		$rep->LineTo($rep->leftMargin, $yiline2 ,$right, $yiline2);//horizontal::2
// 		$rep->LineTo($rep->leftMargin, $yline2_1 ,$right, $yline2_1);//horizontal::2.1
// 		$rep->LineTo($rep->leftMargin, $yline2_1-30, $right, $yline2_1-30);//horizontal::3
		$rep->LineTo($rep->leftMargin, $top_y-340, $right, $top_y-340);//Bottom horizontal::5
		
		$loc = "23232323";
		$gr_no_date = "232323" . "               " . "10/03/2015";
		$bank_certificate = "232323" . "               " . "10/03/2015";
		
		
		$rep->TextWrap($rep->leftMargin+2, $top_y-20, $center + $center/2, _("9. Letter of Credit                 Amount             Expiry Date"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $top_y-40, $center + $center/2, _($loc), 'left');
		$rep->TextWrap($rep->leftMargin+2, $top_y-60, $center + $center/2, _("10. Gr No. & Date"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $top_y-80, $center + $center/2, _($gr_no_date), 'left');
		$rep->TextWrap($rep->leftMargin+2, $top_y-100, $center + $center/2, _("11. Bank Certificate"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $top_y-120, $center + $center/2, _($bank_certificate), 'left');
		$rep->TextWrap($rep->leftMargin+2, $top_y-140, $center + $center/2, _("12. Copy of Declaration to ECGC regarding shipment"), 'left');
		//$rep->TextWrap($rep->leftMargin+2, $top_y-160, $center + $center/2, _("<<Place Holder>>"), 'left');
		$rep->TextWrap($rep->leftMargin+2, $top_y-180, $center + $center/2, _("13. Any Other Document (Specify)"), 'left');
		//$rep->TextWrap($rep->leftMargin+2, $top_y-200, $center + $center/2, _("<<Place Holder>>"), 'left');
		
		
		
		$rep->TextWrap($center+2, $top_y-20, $center + 80, _("14. In Case of need, refer to"), 'left');
		$rep->TextWrap($center+2, $top_y-40, $center + 80, _("____________________________________________________________________"), 'rightt');
		$rep->TextWrap($center+2, $top_y-60, $center + 80, _("15. Return _____________________Copies of bank"), 'left');
		$rep->TextWrap($center+2, $top_y-80, $center + 80, _("certificates and ___________________________Copies"), 'left');
		$rep->TextWrap($center+2, $top_y-100, $center + 80, _("of commercial invoices duly certified by you."), 'left');
		$rep->TextWrap($center+2, $top_y-120, $center + 80, _("16. Any other instruction (Specify)"), 'left');
		
		$rep->Font('bold');
		$rep->TextWrap($center+2, $top_y-200, $center + 80, _("DECLARATION:"), 'left');
		$rep->Font();
		$rep->TextWrap($center+2, $top_y-210, $center + 80, _("I/We declare that the particulars given herein are true and correct and that"), 'left');
		$rep->TextWrap($center+2, $top_y-220, $center + 80, _("I/We accept the bank's conditions printed overleaf."), 'left');

		$rep->Font('bold');
		$rep->TextWrap($center+2, $top_y-260, $center + 80, _("Date:"), 'left');
		$rep->TextWrap($center+200, $top_y-300, $center + 80, _("Signature with seal"), 'left');
		$rep->Font();
		
		$tmpfontsize = $rep->fontSize;
		
		/* TERMS & CONDITIONS */
		$rep->fontSize = 12;
		$rep->Font('bold');
		$rep->TextWrap($center-$center/4, $top_y-400, $center + 80, _("          TERMS & CONDITIONS"), 'left');
		$rep->Font();
		
		$rep->fontSize = 10;
		$rep->row = $top_y-425;
		$rep->TextWrapLines($rep->leftMargin+2, 500, "1. We agree to accept the rate of exchange ruling on the day that the documents are approved by"
				. " your authorised office and undertake to agree to any consequent adjustment in the rupee"
				. " equivalent if the proceeds have been credited/paid to us. However in case of the bills being"
				. " covered by a specified forward contract shall be binding on us.");
		
		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "2. In case of any discrepancy/discrepancies noticed by the Bank, please treat the documents on"
				. " collection basis/return the documents to us.");
		
		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "3. Negotiations are undertaken on the understanding that the Bank retains recourse to its"
				. " customers, no t only for the due payment of the bills at the original maturity date as stated in"
				. " the bills but also for any loss which may be incurred owing to a moratorium or currency"
				. " restrictions imposed, or to be imposed, in the country of payment. Moreover, negotiations"
				. " are undertaken only on the terms that the Bank is not liable for loss, damage, or delay"
				. " however cause, which is not directly due to the negligence or default of its own officers or servants.");
		
		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "4. If the bill which has been purchased/discounted remains unpaid/unaccepted, the amount due"
				. " on the bills together with interest and other charges may be debited to my/our account or"
				. " otherwise recovered from me/us.");
		
		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "5. We authorise the Bank to take delivery and also to do all other acts necessary for the safety,"
				. " preservation and storage of the merchandise relative to the accompanying this bill, or"
				. " otherwise coming into your possession towards the realisation of any dues, costs or expenses"
				. " incurred by the Bank or otherwise outstanding against us at any time on this or any other"
				. " account, and that the account of sale and of your expenses shall be accepted by us as correct"
				. " and conclusive.");
		
		$rep->Font();
		
		/*
		 * Third page starts here
		 */
		$rep->NewPage ();
		$rep->fontSize = 10;
		$rep->row = $top_y - 25;
		
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "6. We agree that the Bank shall not be responsible for:");
		$rep->TextWrapLines($rep->leftMargin+2, 500, "        a) Any act, omission, default, suspension, insolvency or bankruptcy of any correspondent, agent or subagent or");
		$rep->TextWrapLines($rep->leftMargin+2, 500, "        b) For any delay in remittance or loss in exchange during transmission or in the course of collection.");
		$rep->TextWrapLines($rep->leftMargin+2, 500, "        c) For loss of any bill of exchange or documents in transit or in the possession of any correspondent agent or sub-agent.");

		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "7. Unless otherwise specified, this collection is subject to the Uniform Rules for the Collections of Commercial paper, International");
		
		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "8. Chamber of Commerce Brochure No. 522 (Unless otherwise specified I/We also undertake and agree to pay to the Bank and hereby Authorise the Bank to reimburse itself for all commission and collection charges and expenses are not paid by the drawee)");
		
		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "9. We hereby waive notice of dishonour of non-acceptance and non payment in respect of the same and undertake to reimburse the bill amount, if returned unpaid/not realised, as per Bank rules, with prevailing penal interest and other charges.");
		
		$rep->NewLine();
		
		$rep->TextWrapLines($rep->leftMargin+2, 500, "10. As per paragraph C-16 of A. P. (DIR series) circular no.12 dated 9 th September, 2000 of RBI, You are adviced to ensure that the said shipment has been adequately induced against"
				. " all risks of loss or damage during the entire course of transit & that such insurance cover incorporates seller’s clause in the relative policy, permitting claims to be paid to you in India"
				. " before passage of ownership of goods to the said buyer.");
		
		$rep->NewLine(4);
		
		
		$rep->TextWrapLines($rep->leftMargin+2, 100, _("Date:"), 'left');
		$rep->NewLine(2);
		$currentrow = $rep->row;
		$rep->TextWrapLines($rep->leftMargin+2, 100, _("Place:"), 'left');
		$rep->row = $currentrow;
		$rep->TextWrap($center+150, $currentrow, $center + 80, _("Signature with seal"), 'left');

		$rep->NewLine(3);
		$rep->Font('bold');
		$rep->TextWrapLines($rep->leftMargin+2, 100, _("Signature Verified"), 'left');
		$rep->NewLine(2);
		$rep->TextWrapLines($rep->leftMargin+2, 400, _("Branch Head / Head Ops"), 'left');
		$rep->Font();
		
		
		$rep->fontSize = $tmpfontsize;
		$result = get_customer_trans_details ( ST_CUSTDELIVERY, $i ); // Comment::Rosh::Added::09182013::Modified query in cust_trans_details_db.inc
		while ( $myrow2 = db_fetch ( $result ) ) {
// 			if ($rep->row < $rep->bottomMargin + (20 * $rep->lineHeight))
// 				$rep->NewPage ();
		}
		$doctype = ST_CUSTDELIVERY;
		
		
		
// 		if ($email == 1) {
// 			$rep->End ( $email );
// 		}
//	}
//	if ($email == 0)
		$rep->End ();
}

?>