<?php
/**********************************************************************
    Copyright (C) YIS.
    Modified::09042016::Added company name explicityl, since it was removed from address
    20072017::344: Show invoice# associated with credit note in Credit note PDF report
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
		$lower = $this->bottomMargin + 8 * $this->lineHeight;
		//$iline1 = $upper - 7.5 * $this->lineHeight;//Original
		$iline1 = $upper - 5 * $this->lineHeight;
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
		$this->rectangle($this->leftMargin, $iline2, $right - $this->leftMargin, $iline2 - $iline3, "F", null, array(222, 231, 236));   
		$this->Line($iline2);
		$this->Line($iline3);
		$this->Line($iline4);
		$this->rectangle($this->leftMargin, $iline5, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));   
		$this->Line($iline5);
		$this->Line($iline6);
		$this->Line($iline7);
		$this->LineTo($this->leftMargin, $iline2 ,$this->leftMargin, $iline4);
		$col = $this->leftMargin;
		for ($i = 0; $i < 5; $i++)
		{
			$this->LineTo($col += $width, $iline2,$col, $iline4);
		}
		$this->LineTo($right, $iline2 ,$right, $iline4);
		$this->LineTo($this->leftMargin, $iline5 ,$this->leftMargin, $iline7);//3
		
		//YIS::Modified::24122015::Do not require this line before No. & Package
		//YIS::Modified::19082015::This line is not required for work order
// 		if (trim($this->title) != 'WORK ORDER') {
// 			$this->LineTo($this->leftMargin + 260, $iline5 ,$this->leftMargin + 260, $iline7);//3.1 //YIS::Added::12082015
// 		}
		
		//$this->LineTo($this->leftMargin + 350, $iline5 ,$this->leftMargin + 350, $iline7);//3.1
		$this->LineTo($this->leftMargin + 330, $iline5 ,$this->leftMargin + 330, $iline7);//3.1
		$this->LineTo($this->leftMargin + 405, $iline5 ,$this->leftMargin + 405, $iline7);//3.2
		/*
		 * This line is not required for Delivery notes and Packing slip
		 */
		if (trim($this->title) != 'PACKING SLIP' && trim($this->title) != 'DELIVERY NOTE') {
			//$this->LineTo($this->leftMargin + 485, $iline5 ,$this->leftMargin + 485, $iline7);//3.3
			$this->LineTo($this->leftMargin + 480, $iline5 ,$this->leftMargin + 480, $iline7);//3.3
		}
		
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
			$this->AddImage($logo, $ccol-6, $this->row-70, 0, 75);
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
		$this->TextWrap($mcol, $this->row	, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
		
		$this->Font();
		$this->fontSize -= 10;
		$this->NewLine();
		$this->SetTextColor(0, 0, 0);
		
		$this->row = $this->row +10;
		$adrline = $this->row;//saving address row to pring document number and date
		
		// Company data
		$this->TextWrapLines($ccol+100, $icol, $this->company['coy_name']);
		$this->TextWrapLines($ccol+100, $icol, $this->company['postal_address']);
		//$this->Font('italic');
		if (@$this->company['phone'])
		{
			$this->Text($ccol+100, _("Phone"), $c2col);
			$this->Text($c2col+90, ': ' . $this->company['phone'], $mcol);
			$this->NewLine();
		}
		if (@$this->company['fax'])
		{
			$this->Text($ccol+100, _("Fax"), $c2col);
			$this->Text($c2col+90, ': ' . $this->company['fax'], $mcol);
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
// 			$this->Text($ccol+100, _("GSTIN"), $c2col);
// 			$this->Text($c2col+90, ': ' . $this->company['gst_no'], $mcol);
// 			$this->NewLine();
// 		}
//		if (@$this->formData['domicile'])
//		{
//			$this->Text($ccol+100, _("Domicile"), $c2col);
//			$this->Text($c2col+70, $this->company['domicile'], $mcol);
//			$this->NewLine();
//		}
		$this->Font();
		$this->row = $adrline;
		$this->NewLine(3);
		$this->Text($mcol + 100, _("Date"));
		$this->Text($mcol + 180, sql2date($this->formData['document_date']));

		$this->NewLine();
		$this->Text($mcol + 100, $this->formData['document_name']);
		
// 		if (trim($this->title) == 'INVOICE') {//for commercial invoice prefix the reference no. with a T
// 			$this->Text($mcol + 180, "T".$this->formData['document_number']);
// 		} else {
// 			$this->Text($mcol + 180, $this->formData['document_number']);
// 		}
		//YIS::24122015::Modify::Do not prefix T for commercial invoice
		//$this->Text($mcol + 180, $this->formData['document_number']);
		$this->Text($mcol + 180, $this->formData['reference']);
		
		//20072017::344: Show invoice# associated with credit note in Credit note PDF report
		if (trim($this->title) == 'CREDIT NOTE') {
// 		    $this->NewLine();
// 		    $this->Text($mcol + 100, 'Credit Note#');
// 		    $this->Text($mcol + 180, $this->formData['trans_no']);
// 		    $this->NewLine();
// 		    $this->Text($mcol + 100, 'Debtor#');
// 		    $this->Text($mcol + 180, $this->formData['debtor_no']);
		    //Get the invoice number associated with this credit note
		    $alloc_result = get_allocatable_to_cust_transactions($this->formData['debtor_no'], $this->formData['trans_no'], ST_CUSTCREDIT);
		    if (db_num_rows($alloc_result) > 0)
		    {
		      $alloc_row = db_fetch($alloc_result);
		      $invoice_reference = $alloc_row['reference'];
		      $this->NewLine();
		      $this->Text($mcol + 100, 'Invoice#');
		      $this->Text($mcol + 180, $invoice_reference);
		    }
		}
		

		if ($this->pageNumber > 1 && !strstr($this->filename, "Bulk"))
			$this->Text($this->endLine - 35, _("Page") . ' ' . $this->pageNumber);
		$this->row = $iline1 - $this->lineHeight;
		$this->fontSize -= 2;
		//Address title
		$this->Font('bold');
		$this->Text($ccol, $Addr1['title'], $icol);
		$this->Text($mcol, $Addr2['title']);
		$this->fontSize += 2;
		$this->Font();

		
		$this->NewLine();
// address1::Delivery/customer address
		//$temp = $this->row = $this->row - $this->lineHeight - 5;
		$temp = $this->row;
		$this->Text($ccol, $Addr1['name'], $icol);
		$this->NewLine();
		$this->TextWrapLines($ccol, $icol - $ccol, $Addr1['address']);

// address2::Billing Address
		$this->row = $temp;
		$this->Text($mcol, $Addr2['name']);
		$this->NewLine();
		if (trim($Addr1['address']) != trim($Addr2['address']))
			$this->TextWrapLines($mcol, $this->rightMargin - $mcol, $Addr2['address']);
		
		// Auxiliary document information
		
//		$col = $this->leftMargin;
//		foreach($aux_info as $info_header => $info_content)
//		{
//
//			$this->row = $iline2 - $this->lineHeight - 1;
//			$this->TextWrap($col, $this->row, $width, $info_header, 'C');
//			$this->row = $iline3 - $this->lineHeight - 1;
//			$this->TextWrap($col, $this->row, $width, $info_content, 'C');
//			$col += $width;
//		}
		
		$col = $this->leftMargin;
		$this->row = $iline2 - $this->lineHeight - 1;
		/*
		 * Print auxilary information set in doctext.inc
		 */
		foreach($aux_info as $info_header => $info_content)
		{
			if (trim($info_header) != '' && trim($info_header) != "misc") {
				$this->row = $iline2 - $this->lineHeight - 1;
				$this->TextWrap($col, $this->row, $width, trim($info_header), 'C');
				$this->row = $iline3 - $this->lineHeight - 1;
				$this->TextWrap($col, $this->row, $width, trim($info_content), 'C');
				$col += $width;
			}
		}
		
		
		// Payment terms
		$this->row -= (2 * $this->lineHeight);
		$this->Font('italic');
		$this->TextWrap($ccol, $this->row, $right-$ccol, "Payment Terms: " . $Payment_Terms);
		//$this->TextWrap($ccol, $this->row, $right-$ccol, "x:" . $ccol . ",y:" . $this->row . ",right:" . $right-$ccol . "," . $Payment_Terms);
		//$this->TextWrap($ccol, $this->row, $right-$ccol, ",y:" . $this->row . "," . $Payment_Terms);
		$this->Font();

		// Line headers
		$this->row = $iline5 - $this->lineHeight - 1;
		$this->Font('bold');
		$count = count($this->headers);
		$this->cols[$count] = $right - 3;
		for ($i = 0; $i < $count; $i++)
			$this->TextCol($i, $i + 1, $this->headers[$i], -2);
		$this->Font();
		
		/*
		 * Print summary/aux info for Indian dellivery
		 */
		$auxinfo_row = $iline6_1;
		$colwidth = 60;
		/*
		 * Print auxilary information set in doctext.inc
		 */

		$itemcol = 0;
		$rowcount = 0;
		foreach($aux_info as $info_header => $info_content) {
			switch (trim($info_header)) {
				case "misc":
					//First substring the misc string and print one by one
					if (trim($info_content) != '') {
						$miscstringarray = explode("\n", $info_content);
						foreach ($miscstringarray as $value) {
							$printval = explode(":", $value);
							if ($itemcol == 0) {
								//Print first column/val pair
								$this->row = $auxinfo_row - $rowcount * $this->lineHeight;
								$this->TextWrap($ccol, $this->row, $colwidth, $printval[0]);
								$this->TextWrap($ccol + $colwidth, $this->row, $width, ":  " . $printval[1], 'L');
								$itemcol++;
							} else {
								//Print second column/value pair and increment the row
								$this->TextWrap($ccol + 150, $this->row, $width, $printval[0]);
								$this->TextWrap($ccol + $colwidth + 150, $this->row, $width, ":  " . $printval[1], 'L');
								$rowcount++;
								$itemcol--;
							}
						}
					}
					break;
			}
		}

		// Footer
		$this->Font('italic');
		$this->row = $iline7 - $this->lineHeight - 6;

		foreach ($Footer as $line => $txt)
		{
			if (!is_numeric($line))	// title => link
			{
				$this->fontSize -= 2;
				$this->TextWrap($ccol, $this->row, $right - $ccol, $line, 'C');
				$this->row -= $this->lineHeight;
				$this->SetTextColor(0, 0, 255);
				$this->TextWrap($ccol, $this->row, $right - $ccol, $txt, 'C');
				//$this->TextWrap($ccol, $this->row, $right - $ccol, $ccol . "," . $this->row . "," . $right - $ccol . $txt, 'C');
				$this->SetTextColor(0, 0, 0);
				$this->addLink($txt, $ccol, $this->row, $this->pageWidth - $this->rightMargin, $this->row + $this->lineHeight);
				$this->fontSize += 2;
			}
			else
				$this->TextWrap($ccol, $this->row, $right - $ccol, $txt, 'C');
			$this->row -= $this->lineHeight;

		}

		$this->Font();
		$temp = $iline6 - $this->lineHeight - 2;
?>
