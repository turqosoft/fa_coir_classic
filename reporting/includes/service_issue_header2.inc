<?php
/**********************************************************************
    Copyright (C) YIS.
    09042016::Added company name explicityl, since it was removed from address
    06042017::Ticket#240-Prepared by and Approved by apprearing only on the last page.
    10042017::Ticket#248-Require rate in PO detailed report, temporarily commented required By in header
    08052017::Ticket#240: Purchase Order Detailed Report - Prepared By and Approved by appearing only on the last page
    05082017::Ticket#378-Show required by on the top along with PO number
***********************************************************************/

/**
	Document blueprint use following parameters set in doctext.inc:

	$Addr1,	$Addr2 - address info
	$Payment_Terms - payment terms line
	$Footer - footer texts
	$this->company - company info
	$this->title - report title
	$this->formData - some other info
***/

		//$this->row = $this->pageHeight - $this->topMargin;//original
		$this->row = $this->pageHeight - $this->topMargin-10;

		$upper = $this->row - 2 * $this->lineHeight;
		//$lower = $this->bottomMargin + 8 * $this->lineHeight;//Original
		$lower = $this->bottomMargin + 15 * $this->lineHeight;
		$footer = $this->bottomMargin + 5 * $this->lineHeight;//Added::04032017
		//$iline1 = $upper - 7.5 * $this->lineHeight;//Original
		$iline1 = $upper - 5 * $this->lineHeight;
		$iline2 = $iline1 - 8 * $this->lineHeight;
		$iline3 = $iline2 - 1.5 * $this->lineHeight;
		$iline4 = $iline3 - 1.5 * $this->lineHeight;
		//$iline5 = $iline4 - 3 * $this->lineHeight;
		$iline5 = $iline2 + 1.5 * $this->lineHeight;
		$iline6 = $iline5 - 1.5 * $this->lineHeight;
		/*
		 * YIS::Added::For printing Aux info for national sales
		 */
		$iline6_1 = $lower + 4 * $this->lineHeight;
		$iline7 = $lower;
		$right = $this->pageWidth - $this->rightMargin;
		$width = ($right - $this->leftMargin) / 5;
		$icol = $this->pageWidth / 2;
		$ccol = $this->cols[0] + 4;
		$c2col = $ccol + 60;
		$ccol2 = $icol / 2;
		$mcol = $icol + 8;
		$mcol2 = $this->pageWidth - $ccol2;
		$cols = count($this->cols);
		
		$this->SetDrawColor(205, 205, 205);
		$this->Line($iline1, 3);//1.1
		$this->SetDrawColor(128, 128, 128);
		$this->Line($iline1);//1.2
//		$this->rectangle($this->leftMargin, $iline2, $right - $this->leftMargin, $iline2 - $iline3, "F", null, array(222, 231, 236));   
// 		$this->Line($iline2);
// 		$this->Line($iline3);
// 		$this->Line($iline4);
		$this->rectangle($this->leftMargin, $iline5, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));   
		$this->Line($iline5);
		$this->Line($iline6);
		$this->Line($iline7);
		
		//Footer Lines
		$this->Line($footer);
		$this->LineTo($this->leftMargin, $iline7 ,$this->leftMargin, $footer);
		$this->LineTo($right, $iline7 ,$right, $footer);
		$this->Line($footer+60);
		
// 		$this->LineTo($this->leftMargin, $iline2 ,$this->leftMargin, $iline4);
// 		$col = $this->leftMargin;
// 		for ($i = 0; $i < 5; $i++)
// 		{
// 			$this->LineTo($col += $width, $iline2,$col, $iline4);
// 		}
//		$this->LineTo($right, $iline2 ,$right, $iline4);
		$this->LineTo($this->leftMargin, $iline5 ,$this->leftMargin, $iline7);//3
		
		//$this->LineTo($this->leftMargin + 350, $iline5 ,$this->leftMargin + 350, $iline7);//3.1
		//$this->LineTo($this->leftMargin + 415, $iline5 ,$this->leftMargin + 415, $iline7);//3.2
		//$this->LineTo($this->leftMargin + 405, $iline5 ,$this->leftMargin + 405, $iline7);//3.2
		//$this->LineTo($this->leftMargin + 485, $iline5 ,$this->leftMargin + 485, $iline7);//3.3
		
		$this->LineTo($right, $iline5 ,$right, $iline7);

		// Company Logo
		//$this->NewLine();
		
//Original Location
//		/*
//		 * Print company header title
//		 */
//		$this->fontSize += 4;
//		$this->Font('bold');
//		$this->Text($ccol, $this->company['coy_name'], $icol);
//		$this->Font();
//		$this->fontSize -= 4;
//		

		/*
		 * Print Company Logo
		 */
		$logo = company_path() . "/images/" . $this->company['coy_logo'];
		if ($this->company['coy_logo'] != '' && file_exists($logo))
		{
			//$this->AddImage($logo, $ccol-4, $this->row-80, 0, 75);
			$this->AddImage($logo, $ccol-8, $this->row-65, 0, 80);
		}
		
		/*
		 * Print company header title
		 */
//		$this->fontSize += 4;
//		$this->Font('bold');
//		$this->Text($ccol+80, $this->company['coy_name'], $icol);
//		$this->Font();
//		$this->fontSize -= 4;
		
		//display_warning(sprintf(_("YIS::header2.inc::report::Font size %s "), $this->fontSize));
		// Document title
		$this->SetTextColor(190, 190, 190);
		$this->fontSize += 10;
		$this->Font('bold');
		$this->TextWrap($ccol+200, $this->row+20	, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
		
		$this->Font();
		$this->fontSize -= 10;
		$this->NewLine();
		$this->SetTextColor(0, 0, 0);
		
		$this->row = $this->row +10;
		$adrline = $this->row;//saving address row to print document number and date
		
		// Company data
		$this->Font('bold');
		$this->fontSize += 7;
		$this->TextWrapLines($ccol+130, $icol, $this->company['coy_name']);
		$this->fontSize -= 7;
		$this->Font();
		$this->TextWrapLines($ccol+130, $icol, $this->company['postal_address']);
		//$this->Font('italic');
		if (@$this->company['phone'])
		{
			$this->Text($ccol+130, _("Phone:"), $c2col);
			$this->Text($c2col+120, $this->company['phone'], $mcol);
			$this->NewLine();
		}
// 		if (@$this->company['fax'])
// 		{
// 			$this->Text($ccol+100, _("Fax:"), $c2col);
// 			$this->Text($c2col+90, $this->company['fax'], $mcol);
// 			$this->NewLine();
// 		}
		if (@$this->company['email'])
		{
			$this->Text($ccol+130, _("Email:"), $c2col);

			$url = "mailto:" . $this->company['email'];
			$this->SetTextColor(0, 0, 255);
			$this->Text($c2col+120, $this->company['email'], $mcol);
			$this->SetTextColor(0, 0, 0);
			$this->addLink($url, $c2col+120, $this->row, $mcol, $this->row + $this->lineHeight);

			$this->NewLine();
		}
// 		if (@$this->company['gst_no'])
// 		{
// 		    $this->Font('bold');
// 			$this->Text($ccol+100, _("GSTIN:"), $c2col);
// 			$this->Text($c2col+90, $this->company['gst_no'], $mcol);
// 			$this->NewLine();
// 			$this->Font();
// 		}
//		if (@$this->formData['domicile'])
//		{
//			$this->Text($ccol+80, _("Domicile"), $c2col);
//			$this->Text($c2col+80, $this->company['domicile'], $mcol);
//			$this->NewLine();
//		}
// 		$this->Font();
		$this->row = $adrline+10;

		if ($this->pageNumber > 1 && !strstr($this->filename, "Bulk"))
			$this->Text($this->endLine - 35, _("Page") . ' ' . $this->pageNumber);
		$this->row = $iline1 - $this->lineHeight;
		$this->fontSize -= 2;

		//Address title
		$this->Font('bold');
		//$this->Text($ccol, $Addr1['title'], $icol);
		$this->Text($ccol, "Supplier", $icol);
		//$this->Text($mcol-70, $Addr2['title']);
		$this->Text($mcol-70, "Delivery Address");
		$this->fontSize += 2;
		$this->Font();

		// address1:: Supplier
		$this->NewLine();
		$temp = $this->row;
		$supplier = get_supplier($this->formData['supplier_id']);
		$this->TextWrapLines($ccol, $icol - $ccol, $supplier['supp_name']);
		$this->TextWrapLines($ccol, $icol - $ccol, $supplier['address']);
		
		// address2::Delivery address
		$this->row = $temp;
		$this->TextWrapLines($mcol-70, $this->rightMargin - $mcol, $this->formData['delivery_address']);
		
		$this->row = $temp;
		$this->Font('bold');
		$this->Text($mcol + 80, _("Issue Date "));
		$this->Font();
		$this->Text($mcol + 140, sql2date($this->formData['document_date']));
		
		$this->NewLine();
		$this->Font('bold');
		$this->Text($mcol + 80, $this->formData['document_name']);
		$this->Font();
		$this->Text($mcol + 140, $this->formData['document_number']);
		
		$this->NewLine();
		$this->Font('bold');
		$this->Text($mcol + 80, _("Ref#"));
		$this->Font();
		$this->Text($mcol + 140, $this->formData['reference']);
		
		$this->NewLine();
		$this->Font('bold');
		$this->Text($mcol + 80, _("Project"));
		$this->Font();
		$this->Text($mcol + 140, get_dimension_string($this->formData['dimension_id']));
		
		$this->NewLine();
		$this->Font('bold');
		$this->Text($mcol + 80, _("Required By"));
		$this->Font();
		$this->Text($mcol + 140, sql2date($this->formData['required_by']));
		
		// Line headers
		$this->row = $iline5 - $this->lineHeight - 1;
		$this->Font('bold');
		$count = count($this->headers);
		$this->cols[$count] = $right - 3;
		for ($i = 0; $i < $count; $i++)
			$this->TextCol($i, $i + 1, $this->headers[$i], -2);
		$this->Font();
		
//Footer Text contents
// 		$this->row = $iline7-10;
// 		$this->Font('bold');
// 		$this->TextWrapLines($ccol, $icol, "The Terms and Conditions are given below:");
//         $this->Font();
		
		
// 		$this->row = $iline7-20;
// 		$this->Font('italic');
// 		//$tandc = $this->formData['purch_misc'];
// 		$i = 1;
// 		foreach($aux_info as $info_header => $info_content) {
// 		    switch (trim($info_header)) {
// 		        case "tandc":
// 		            if (trim($info_content) != '') {
// 		                $miscstringarray = explode("\n", $info_content);
// 		                foreach ($miscstringarray as $value) {
// 		                    if ($i % 2 > 0) {
// 		                      $currow = $this->row;
// 		                      $this->TextWrapLines($ccol, $icol, $i. "." . $value);
// 		                    }
// 		                    else {
// 		                      $this->row = $currow;
// 		                      $this->TextWrapLines($mcol+50, $icol, $i. "." . $value);
// 		                    }
// 		                    $i++;
// 		                }
// 		            }
// 		            break;
// 		    }
// 		}
// 		$this->Font();
		
$this->row = $footer + 50;
$this->Font('italic');
$this->TextWrapLines($ccol, $icol, "Please invariably quote our GSTIN in all the required documents.");
$this->TextWrapLines($ccol, $icol, "Signature not required. Electronically generated document.");
$this->Font();

$this->NewLine(1);
$currow = $this->row;
$user = get_user($this->formData['created_by']);
$this->TextWrapLines($ccol, $icol, "Prepared By:" . $user["real_name"]);
$this->row = $currow;

$approver = get_approver(ST_SOISSUE, $this->formData['document_number']);
$user_details = get_user_by_login($approver);
$this->TextWrapLines($mcol+50, $icol, "Approved By:" . $user_details["real_name"]);

//Footer Image
		$temp = $iline6 - $this->lineHeight - 2;
		$this->row = $footer;
		$foot_image = company_path() . "/images/" . "other_logos.jpg";
		if (file_exists($foot_image))
		{
		    $this->AddImage($foot_image, $ccol-10, $this->row-80, 0, 75);
		}
		
?>
