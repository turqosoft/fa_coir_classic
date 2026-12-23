<?php
/**********************************************************************
    Copyright (C) YIS.
    11032017::Sales order summary header
***********************************************************************/

/**
	Document blueprint use following parameters set in doctext.inc:

	$Addr1,	$Addr2 - address info
	$Payment_Terms - payment terms line
	$Footer - footer texts
	$this->company - company info
	$this->title - report title
	$this->formData - some other infoAmountCol
***/

		//$this->row = $this->pageHeight - $this->topMargin;//original
		$this->row = $this->pageHeight - $this->topMargin-10;

		$upper = $this->row - 2 * $this->lineHeight;
		$lower = $this->bottomMargin + 1 * $this->lineHeight;
		//$iline1 = $upper - 7.5 * $this->lineHeight;//Original
		$iline1 = $upper - 5 * $this->lineHeight;
		$iline1_1 = $upper - 7 * $this->lineHeight;
		
		$iline2 = $iline1 - 8 * $this->lineHeight;
		$iline3 = $iline2 - 1.5 * $this->lineHeight;
		$iline4 = $iline3 - 1.5 * $this->lineHeight;
		$iline5 = $iline4 - 3 * $this->lineHeight;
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
// 		$this->rectangle($this->leftMargin, $iline2, $right - $this->leftMargin, $iline2 - $iline3, "F", null, array(222, 231, 236));   
// 		$this->Line($iline2);
// 		$this->Line($iline3);
// 		$this->Line($iline4);

// 		$this->rectangle($this->leftMargin, $iline5, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));   
// 		$this->Line($iline5);
// 		$this->Line($iline6);
// 		$this->Line($iline7);
// 		$this->LineTo($this->leftMargin, $iline2 ,$this->leftMargin, $iline4);
		$col = $this->leftMargin;

		
		$this->rectangle($this->leftMargin, $iline1-5, $right - $this->leftMargin, $iline1 - $iline1_1, "F", null, array(222, 231, 236));
		$this->Line($iline1-5);
		$this->Line($iline1_1);
		$this->Line($iline7);
		

        //Main box starts here
        $this->LineTo($this->leftMargin, $iline1-5 ,$this->leftMargin, $iline7);//3 Left boarder box for item
		
		//$this->LineTo($this->leftMargin + 350, $iline5 ,$this->leftMargin + 350, $iline7);//3.1 Vertical lines separating items
// 		$this->LineTo($this->leftMargin + 330, $iline1-5 ,$this->leftMargin + 330, $iline7);//3.1
// 		$this->LineTo($this->leftMargin + 405, $iline1-5 ,$this->leftMargin + 405, $iline7);//3.2
		
		$this->LineTo($right, $iline1-5 ,$right, $iline7);//Right boarder for items

		$logo = company_path() . "/images/" . $this->company['coy_logo'];
		if ($this->company['coy_logo'] != '' && file_exists($logo))
		{
			$this->AddImage($logo, $ccol-6, $this->row-70, 0, 75);
		}
		
		// Document title
		$this->SetTextColor(190, 190, 190);
		$this->fontSize += 10;
		$this->Font('bold');
		$this->TextWrap($mcol, $this->row	, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
		
		$this->Font();
		$this->fontSize -= 10;
		$this->NewLine();
		$this->SetTextColor(0, 0, 0);
		
		$this->row = $this->row +10;
		$adrline = $this->row;//saving address row to pring document number and date
		
		// Company data
		$this->Font('bold');
		$this->fontSize += 5;
		$this->TextWrapLines($ccol+100, $icol, $this->company['coy_name']);
		$this->fontSize -= 5;
		$this->Font();
		$this->TextWrapLines($ccol+100, $icol, $this->company['postal_address']);
		//$this->Font('italic');
		if (@$this->company['phone'])
		{
			$this->Text($ccol+100, _("Phone"), $c2col);
			$this->Text($c2col+90, ': ' . $this->company['phone'], $mcol);
			$this->NewLine();
		}
		if (@$this->company['email'])
		{
			$this->Text($ccol+100, _("Email"), $c2col);

			$url = "mailto:" . $this->company['email'];
			$this->SetTextColor(0, 0, 255);
			$this->Text($c2col+90, ': ' . $this->company['email'], $mcol);
			$this->SetTextColor(0, 0, 0);
			$this->addLink($url, $c2col+70, $this->row, $mcol, $this->row + $this->lineHeight);

			$this->NewLine();
		}
// 		if (@$this->company['gst_no'])
// 		{
// 			$this->Text($ccol+100, _("TIN"), $c2col);
// 			$this->Text($c2col+90, ': ' . $this->company['gst_no'], $mcol);
// 			$this->NewLine();
// 		}

		$this->Font();
		$this->row = $adrline;
		$this->NewLine(3);
		$this->Text($mcol + 100, _("Order Date:"));
		$this->Text($mcol + 180, sql2date($this->formData['document_date']));

		$this->NewLine();
		$this->Text($mcol + 100, "Order Number:");
		$this->Text($mcol + 180, $this->formData['document_number']);
		
		$this->NewLine();
		$this->Font('bold');
		$this->Text($mcol+100, "Delivery Date :");
		$this->Font();
		$this->Text($mcol + 180, sql2date($this->formData['delivery_date']));
		
		$this->NewLine();
		$this->Font('bold');
		$this->Text($mcol+100, "Project :");
		$this->Font();
		$this->Text($mcol + 180, get_dimension_string($this->formData['dimension_id']));
		

		if ($this->pageNumber > 1 && !strstr($this->filename, "Bulk"))
			$this->Text($this->endLine - 35, _("Page") . ' ' . $this->pageNumber);
		
		
		// Line headers
		//$this->row = $iline5 - $this->lineHeight - 1;
        $this->row = $iline1 - $this->lineHeight - 5;
		$this->Font('bold');
		$count = count($this->headers);
		$this->cols[$count] = $right - 3;
		for ($i = 0; $i < $count; $i++)
			$this->TextCol($i, $i + 1, $this->headers[$i], -2);
		$this->Font();
		

		//$temp = $iline6 - $this->lineHeight - 2;
		$temp = $iline1_1 - $this->lineHeight - 2;
		//$this->row = $iline1_1;
?>
