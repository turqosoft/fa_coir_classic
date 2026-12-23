<?php
/**********************************************************************
    Copyright (C) YIS.
  16092019::Feature#101::v3 Enhancement - Packing & Stuffing
  16112019::Bug #128-Stuffing order showing approved by name, even before approving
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
// 		$this->Line($iline7);
		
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
		//vertical lines
// 		$this->LineTo($this->leftMargin + 20, $iline5 ,$this->leftMargin + 20, $iline7);//3.1
// 		$this->LineTo($this->leftMargin + 210, $iline5 ,$this->leftMargin + 210, $iline7);//3.1
// 		$this->LineTo($this->leftMargin + 260, $iline5 ,$this->leftMargin + 260, $iline7);//3.1
// 		$this->LineTo($this->leftMargin + 300, $iline5 ,$this->leftMargin + 300, $iline7);//3.1
// 		$this->LineTo($this->leftMargin + 330, $iline5 ,$this->leftMargin + 330, $iline7);//3.1
// 		$this->LineTo($this->leftMargin + 360, $iline5 ,$this->leftMargin + 360, $iline7);//3.1
		$this->LineTo($this->leftMargin + 400, $iline5 ,$this->leftMargin + 400, $footer+60);//3.2//
		$this->LineTo($this->leftMargin + 460, $iline5 ,$this->leftMargin + 460, $footer+60);//3.2
		$this->LineTo($this->leftMargin + 500, $iline5 ,$this->leftMargin + 500, $footer+60);//3.3//
		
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
//		/*
//		 * Print Company Logo
//		 */
//		$logo = company_path() . "/images/" . $this->company['coy_logo'];
//		if ($this->company['coy_logo'] != '' && file_exists($logo))
//		{
//			$this->AddImage($logo, $ccol+150, $this->row-80, 0, 100);
//		}

//New location per Taj request on 30/10/2014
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
		
		// Document title
		$this->SetTextColor(190, 190, 190);
		$this->fontSize += 10;
		$this->Font('bold');
		$this->TextWrap($mcol+100, $this->row+20	, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
		
		$this->Font();
		$this->fontSize -= 10;
		$this->NewLine();
		$this->SetTextColor(0, 0, 0);
		
		$this->row = $this->row +10;
		$adrline = $this->row;//saving address row to pring document number and date
		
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
		/*
		 * Print page number
		 */
		$this->SetTextColor(0, 0, 0);
		$this->Text($this->endLine - 35, _("Page") . ' ' . $this->pageNumber);
		if (@$this->company['gst_no'])
		{
		    $this->Font('bold');
			$this->Text($ccol+130, _("GSTIN:"), $c2col);
			$this->Text($c2col+120, $this->company['gst_no'], $mcol);
			$this->NewLine();
			$this->Font();
		}
//		if (@$this->formData['domicile'])
//		{
//			$this->Text($ccol+80, _("Domicile"), $c2col);
//			$this->Text($c2col+80, $this->company['domicile'], $mcol);
//			$this->NewLine();
//		}
// 		$this->Font();
		$this->row = $adrline+10;
		//$this->NewLine(2);
		$this->Font('bold');
		//$this->Text($mcol + 150, _("Ref       : ISO 9001:2008"));
		$this->Font();
// 		$this->NewLine();
// 		$this->Text($mcol + 100, _("Date     :"));
// 		$this->Text($mcol + 180, sql2date($this->formData['document_date']));

// 		$this->NewLine();
// 		$this->Text($mcol + 100, $this->formData['document_name']);
// 		$this->Text($mcol + 180, $this->formData['document_number']);
		

// 		if ($this->pageNumber > 0 && !strstr($this->filename, "Bulk"))
// 			$this->Text($this->endLine - 100, _("Page") . ' ' . $this->pageNumber);

        $this->row = $iline1 - $this->lineHeight;//07092019::Modified
        $this->fontSize -= 2;//07092019::Modified
		//display_warning(sprintf(_("YIS::header2.inc::report::Header font size %s "), $this->fontSize));
		//Address title
		$this->Font('bold');
		$this->Text($ccol, $Addr1['title'], $icol);
		$this->Text($mcol-30, $Addr2['title']);//07092019::Modified
		$this->fontSize += 2;
		$this->Font();

//-----------------------------------------
// address1:: Order To
$this->NewLine();
$temp = $this->row;
$this->TextWrapLines($ccol, $icol - $ccol, $Addr1['name']);
$this->TextWrapLines($ccol, $icol - $ccol, $Addr1['address']);
//display_warning(sprintf(_("YIS::purchase_header2.inc::report::Addr1 - %s "), $Addr1['address']));

// address2::Delivery address
// $this->row = $temp;
// $this->TextWrapLines($mcol-30, $this->rightMargin - $mcol, $Addr2['name']);//07092019::Modified
// $this->TextWrapLines($mcol-30, $this->rightMargin - $mcol, $Addr2['address']);//07092019::Modified
//display_warning(sprintf(_("YIS::purchase_header2.inc::report::Addr2  - %s "), $Addr2['address']));

		$this->row = $temp;
		$this->Font('bold');
		$this->Text($mcol + 120, _("Date     "));//07092019::Modified
		$this->Font();
		$this->Text($mcol + 200, sql2date($this->formData['document_date']));//07092019::Modified
		
		$this->NewLine();
		$this->Font('bold');
		$this->Text($mcol + 120, $this->formData['document_name']);//07092019::Modified
		$this->Font();
		$this->Text($mcol + 200, $this->formData['document_number']);//07092019::Modified
		


		// Line headers
		$this->row = $iline5 - $this->lineHeight - 1;
		$this->Font('bold');
		$count = count($this->headers);
		$this->cols[$count] = $right - 3;
		for ($i = 0; $i < $count; $i++)
			$this->TextCol($i, $i + 1, $this->headers[$i], -2);
		$this->Font();
		
		$this->Font();
		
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

$approver = get_approver(ST_SALESORDER_STUFFING, $this->formData['order_no']);
$user_details = get_user_by_login($approver);
//$this->TextWrapLines($mcol+50, $icol, "Approved By:" . $user_details["real_name"]);
$this->TextWrapLines($mcol-30, $icol, "Approved By:" . $user_details["real_name"]);

$this->row = $currow;
$this->TextWrapLines($mcol+200, $icol, "Signature");

//Footer Image
		$temp = $iline6 - $this->lineHeight - 2;
		$this->row = $footer;
		$foot_image = company_path() . "/images/" . "other_logos.jpg";
		if (file_exists($foot_image))
		{
		    $this->AddImage($foot_image, $ccol-10, $this->row-80, 0, 75);
		}
		
?>
