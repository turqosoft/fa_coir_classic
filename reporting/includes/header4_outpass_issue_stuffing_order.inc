<?php
/**********************************************************************
    Copyright (C) YIS.
***********************************************************************/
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
		$this->rectangle($this->leftMargin, $iline5, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));   
		$this->Line($iline5);
		$this->Line($iline6);
		
		//Footer Lines
		$this->Line($footer);//Bottom border
		$this->Line($footer+60);//Bottom border above
		
		$this->LineTo($this->leftMargin, $iline5 ,$this->leftMargin, $footer);//Left border
		$this->LineTo($this->leftMargin + 453, $iline5 ,$this->leftMargin + 453, $footer+60);//divider line
		$this->LineTo($right, $iline5 ,$right, $footer);//Right border

		/*
		 * Print Company Logo
		 */
		$logo = company_path() . "/images/" . $this->company['coy_logo'];
		if ($this->company['coy_logo'] != '' && file_exists($logo))
		{
			//$this->AddImage($logo, $ccol-4, $this->row-80, 0, 75);
			$this->AddImage($logo, $ccol-8, $this->row-65, 0, 80);
		}
		
		// Document title
		$this->SetTextColor(190, 190, 190);
		$this->fontSize += 10;
		$this->Font('bold');
		$this->TextWrap($mcol, $this->row+20	, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
		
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
		//07092019::Modified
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
		$this->row = $adrline+10;
		//$this->NewLine(2);
		$this->Font('bold');
		//$this->Text($mcol + 150, _("Ref       : ISO 9001:2008"));
		$this->Font();


$this->row = $adrline;
$this->Font();
$this->NewLine();
$this->Text($mcol + 100, _("Issue#"));
$this->Text($mcol + 180, $this->formData['document_number']);
$this->NewLine();

$this->Text($mcol + 100, _("Date"));
$this->Text($mcol + 180, sql2date($this->formData['ord_date']));

$this->NewLine();
$this->Text($mcol + 100, _("Order Type"));
$this->Text($mcol + 180, _("Stuffing Order Issue"));

$this->NewLine();
$this->Text($mcol + 100, _("From Location"));
$this->Text($mcol + 180, get_location_name($this->formData['loc_code']));

$stf_order = get_stuffing_order_header($this->formData['trans_no'], ST_SALESORDER_STUFFING);
$this->NewLine();
$this->Text($mcol + 100, _("To Location"));
$this->Text($mcol + 180, get_location_name($stf_order['loc_code']));


		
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
// $this->Font('italic');
// $this->TextWrapLines($ccol, $icol, "Please invariably quote our GSTIN in all the required documents.");
// $this->TextWrapLines($ccol, $icol, "Signature not required. Electronically generated document.");
// $this->Font();

$this->NewLine(1);
$currow = $this->row;
$user = get_user($this->formData['created_by']);
$this->TextWrapLines($ccol, $icol, "Prepared By:" . $user["real_name"]);
$this->row = $currow;

$approver = get_approver(ST_PURCHORDER, $this->formData['order_no']);
$user_details = get_user_by_login($approver);
//$this->TextWrapLines($mcol+50, $icol, "Approved By:" . $user_details["real_name"]);
$this->TextWrapLines($mcol-30, $icol, "Approved By:" . $user_details["real_name"]);

$this->row = $currow;
$this->TextWrapLines($mcol+200, $icol, "Signature");

$temp = 590;

?>
