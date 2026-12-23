<?php
/**********************************************************************
    Copyright (C) YIS
	Modified::09042016::Added company name explicityl, since it was removed from address
***********************************************************************/

/**
	Document blueprint use following parameters set in doctext.inc:

	$Addr1,	$Addr2 - address info
	 - payment terms line
	$Footer - footer texts
	$this->company - company info
	$this->title - report title
	$this->formData - some other info
***/

/*
 * YIS:: This is for quotation only
 */

		global $pic_height;

		$this->row = $this->pageHeight - $this->topMargin;//YIS::::used
		$upper = $this->row - 2 * $this->lineHeight;//YIS::::used
		$lower = $this->bottomMargin + 3 * $this->lineHeight;
		
		/*
		 * YIS:: Begin
		 */
		$top_y = $this->row + 1 * $this->lineHeight;
		$bottom_y = $this->bottomMargin;
		$yiline2 = $upper - 6.5 * $this->lineHeight;
		$yiline3 = $upper - 21.5 * $this->lineHeight;
		$yiline4 = $upper - 53 * $this->lineHeight;
		$yiline4_1 = $upper - 56 * $this->lineHeight;
		$center = ($this->pageWidth - $this->rightMargin - $this->leftMargin) / 2;
		$ycenterstop = $upper - 21.5 * $this->lineHeight;//Y
		$yline2_1 = $upper - 15.5 * $this->lineHeight;
		$yline2_2 = $upper - 17.5 * $this->lineHeight;
		$yline2_3 = $upper - 19.5 * $this->lineHeight;
		$yline2_4 = $upper - 13.5 * $this->lineHeight;
		
		$yline1_1 = $upper + .5 * $this->lineHeight;
		$yline1_2 = $upper - 2 * $this->lineHeight;
		
		$yiline_sig = $yiline4_1 - 1 * $this->lineHeight;
		$vertcol = $center+$center/4 + 50;//start for line 3.1
		/*
		 * YIS:: End
		 */
		
		$right = $this->pageWidth - $this->rightMargin;
		
		//YIS::::Outer Box
		//$this->LineTo($this->leftMargin, $top_y ,$this->leftMargin, $bottom_y);//Left out vertical
		$this->LineTo($this->leftMargin, $top_y ,$this->leftMargin, $lower);//Left out vertical
		//$this->LineTo($right, $top_y ,$right, $bottom_y);//Right out vertical box
		$this->LineTo($right, $top_y ,$right, $lower);//Right out vertical box
		
		$this->LineTo($center, $top_y ,$center, $ycenterstop);
		
		$this->LineTo($this->leftMargin, $top_y ,$right, $top_y);//Top horizontal::1
		$this->LineTo($center + $center/2, $top_y ,$center + $center/2, $yline1_1);//vertical::1.1.1
		$this->LineTo($center, $yline1_1 ,$right, $yline1_1);//horizontal::1.1
		
		//YIS::Commented::24092014::This section not required for Quotation
		//$this->LineTo($center, $yline1_2 ,$right, $yline1_2);//horizontal::1.2
		
		$this->LineTo($this->leftMargin, $yiline2 ,$right, $yiline2);//horizontal::2
		$this->LineTo($center, $yline2_1 ,$right, $yline2_1);//horizontal::2.1
		
		//YIS::Commented::24092014::This section not required for Quotation
		/*
		$this->LineTo($this->leftMargin, $yline2_1 ,$center, $yline2_1);//horizontal::2.1
		$this->LineTo($center/2, $yline2_1, $center/2, $yline2_3 - 24);//vertical::2.1.1
		$this->LineTo($this->leftMargin, $yline2_2 ,$center, $yline2_2);//horizontal::2.2
		$this->LineTo($this->leftMargin, $yline2_3 ,$center, $yline2_3);//horizontal::2.3
		$this->LineTo($center, $yline2_4 ,$right, $yline2_4);//horizontal::2.4
		$this->LineTo($center+$center/2, $yline2_4 ,$center+$center/2, $yline2_1);//vertical::2.4.1
		*/
		
		$this->LineTo($this->leftMargin, $yiline3 ,$right, $yiline3);//horizontal::3
//		$this->rectangle($this->leftMargin, $yiline3, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));//horizontal::rect1
		$this->rectangle($this->leftMargin, $yiline3, $right - $this->leftMargin, 19.5, "F", null, array(222, 231, 236));//horizontal::rect1
		//$this->LineTo($center+$center/4, $yiline3 ,$center+$center/4, $yiline4);//vertical::3.1
		$this->LineTo($vertcol, $yiline3 ,$vertcol, $yiline4);//vertical::3.1
		//$this->LineTo($center+$center/2, $yiline3 ,$center+$center/2, $yiline4);//vertical::3.2
		$this->LineTo($vertcol+55, $yiline3 ,$vertcol+55, $yiline4);//vertical::3.2
		//$this->LineTo($center+ (3 * $center) / 4, $yiline3 ,$center+ (3 * $center) / 4, $yiline4 - 30);//vertical::3.3
		//$this->LineTo($center+ (3 * $center) / 4, $yiline3 ,$center+ (3 * $center) / 4, $yiline4);//vertical::3.3
		$this->LineTo($vertcol+120, $yiline3 ,$vertcol+120, $yiline4);//vertical::3.3
//		$this->LineTo($center+ (3 * $center) / 4, $yiline4_1 + 20 ,$right, $yiline4_1 + 20);//horizontal::3.4
		$this->LineTo($this->leftMargin, $yiline4 ,$right, $yiline4);//horizontal::4
		$this->LineTo($center+$center/4, $yiline4_1 ,$right, $yiline4_1);//horizontal::4.1
		$this->LineTo($center+$center/4, $yiline4_1 ,$center+$center/4, $lower);//vertical::4.1.1
		//$this->LineTo($this->leftMargin, $bottom_y, $right, $bottom_y);//Bottom horizontal::5
		$this->LineTo($this->leftMargin, $lower, $right, $lower);//Bottom horizontal::5
		
		//YIS::::Outer Box ends
		

		$iline1 = $upper - 7.5 * $this->lineHeight;
		$iline2 = $iline1 - 8 * $this->lineHeight;
		$iline3 = $iline2 - 1.5 * $this->lineHeight;
		$iline4 = $iline3 - 1.5 * $this->lineHeight;
		$iline5 = $iline4 - 3 * $this->lineHeight;
		$iline6 = $iline5 - 1.5 * $this->lineHeight;
		$iline7 = $lower;
				
		$width = ($right - $this->leftMargin) / 5;
		$icol = $this->pageWidth / 2;
		$ccol = $this->cols[0] + 4;
		$c2col = $ccol + 60;
		$ccol2 = $icol / 2;
		$mcol = $icol + 8;
		$mcol2 = $this->pageWidth - $ccol2;
		$cols = count($this->cols);
//		$this->SetDrawColor(205, 205, 205);
		//$this->Line($iline1, 3);
//		$this->SetDrawColor(128, 128, 128);
		//$this->Line($iline1);
		//$this->rectangle($this->leftMargin, $iline2, $right - $this->leftMargin, $iline2 - $iline3, "F", null, array(222, 231, 236));   
		//$this->Line($iline2);
		//$this->Line($iline3);
		//$this->Line($iline4);
//		$this->rectangle($this->leftMargin, $iline5, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));   

//		$this->Line($iline5);
//		$this->Line($iline6);
//		$this->Line($iline7);
//		$this->LineTo($this->leftMargin, $iline2 ,$this->leftMargin, $iline4);
		$col = $this->leftMargin;
//		for ($i = 0; $i < 5; $i++)
//		{
//			$this->LineTo($col += $width, $iline2,$col, $iline4);
//		}
//		$this->LineTo($right, $iline2 ,$right, $iline4);
//		$this->LineTo($this->leftMargin, $iline5 ,$this->leftMargin, $iline7);
//		$this->LineTo($this->cols[$cols - 2] + 4, $iline5 ,$this->cols[$cols - 2] + 4, $iline7);
//		$this->LineTo($right, $iline5 ,$right, $iline7);

		$tmpfontsize = $this->fontSize;
		/*
		 * Header for cells starts
		 */
		$captionfontsize = $this->fontSize -= 2;
		$this->Font('bold');
		$this->TextWrap($this->leftMargin+2, $top_y-8, $center + $center/2, _("Exporter"), 'left');
		$this->TextWrap($this->leftMargin+2, $yiline2-8, $center + $center/2, _("Consignee"), 'left');
		
		//YIS::Commented::24092014::This section not required for Quotation
		/*
		$this->TextWrap($this->leftMargin+2, $yline2_1-8, $center + $center/2, _("Pre-Carriage by"), 'left');
		$this->TextWrap($this->leftMargin+2, $yline2_2-8, $center + $center/2, _("Vessel/Flight No."), 'left');
		$this->TextWrap($this->leftMargin+2, $yline2_3-8, $center + $center/2, _("Port of Discharge"), 'left');

		$this->TextWrap($center/2+2, $yline2_1-8, $center + $center/2, _("Place of Receipt by Pre-carrier"), 'left');
		$this->TextWrap($center/2+2, $yline2_2-8, $center + $center/2, _("Port of Loading"), 'left');
		$this->TextWrap($center/2+2, $yline2_3-8, $center + $center/2, _("Final Destination"), 'left');
		*/
		
		
		$this->TextWrap($center+2, $top_y-8, $center + $center/2, _("Invoice No. & Date"), 'left');
		$this->TextWrap($center+$center/2+2, $top_y-8, $center + $center/2, _("Exporter's Ref."), 'left');
		$this->TextWrap($center+2, $top_y-37, $center + $center/2, _("Buyer's Order No. & Date"), 'left');
		//YIS::Commented::24092014::This section not required for Quotation
		//$this->TextWrap($center+2, $top_y-67, $center + 80, _("Other Reference(s)"), 'left');
		$this->TextWrap($center+2, $top_y-122, $center + 80, _("Buyer (If other than consignee)"), 'left');
		
		//YIS::Commented::24092014::This section not required for Quotation
		//$this->TextWrap($center+2, $yline2_4-8, $center + 80, _("Country of Origin of Goods"), 'left');
		//$this->TextWrap($center+$center/2+2, $yline2_4-8, $center + 80, _("Country of Final Destination"), 'left');
		$this->TextWrap($center+2, $yline2_1-8, $center + 80, _("Terms of Delivery and Payment"), 'left');
		
		$this->TextWrap($this->leftMargin+2, $yiline4-8, $center + 80, _("Amount Chargeable(In Words)"), 'left');
		$this->TextWrap($center+ (3 * $center) / 4 - 20, $yiline4 - 17, $center + 80, _("Total"), 'left');
		
		//$this->TextWrap($center+$center/4+2, $yiline4_1-8, $center + 80, _("Signature & Date"), 'left');
		$this->TextWrap($center+$center/4+2, $yiline_sig, $center + 80, _("Signature & Date"), 'left');
//This line should be raised further---------------------------------------------------		
//		$this->TextWrap($this->leftMargin+2, $bottom_y+18, $center + 80, _("Declaration:"), 'left');
//		//$this->TextWrap($this->leftMargin+2, $bottom_y+18, $center + 80, _("Declaration:") . $this->leftMargin+2 . ",". $bottom_y, 'left');
//		$this->TextWrap($this->leftMargin+2, $bottom_y+10, $center + 80, _("We declare that this invoice shows the actual price of the goods described"), 'left');
//		$this->TextWrap($this->leftMargin+2, $bottom_y+2, $center + 80, _("and that all particulars are true and correct."), 'left');

//		$this->TextWrap($this->leftMargin+2, $lower+18, $center + 80, _("Declaration:"), 'left');
//		$this->TextWrap($this->leftMargin+2, $lower+10, $center + 80, _("We declare that this invoice shows the actual price of the goods described"), 'left');
//		$this->TextWrap($this->leftMargin+2, $lower+2, $center + 80, _("and that all particulars are true and correct."), 'left');
		
		/*
		 * Header for columns ends
		 */

		/*
		 * Add the company logo here
		 */
		$logo_image = company_path() . '/images/logo.jpg';
		if (file_exists($logo_image)) {
			$this->AddImage($logo_image, $this->cols[0], $this->row - $pic_height, 0, $pic_height);
			//$this->AddImage($logo, $ccol-6, $this->row-70, 0, 75);
		}
		
		$this->fontSize = $tmpfontsize;
		
		// Document title
		$this->SetTextColor(190, 190, 190);
		$this->fontSize += 10;
		$this->Font('bold');
		$this->TextWrap($center /2, $this->row + 15, $center + $center/2, $this->title, 'center');
		
		//$this->row = 0;

		// Exporter::Used
		$this->NewLine();
		$this->fontSize -= 7;
		$this->SetTextColor(0, 0, 0);
		$this->Font('bold');
		$this->Text($ccol + 60, $this->company['coy_name'], $icol);//a
		$this->Font();
		
		$this->fontSize -= 2;
		$this->Font();
		//$this->Text($mcol - 15, _("Date"));
		$this->Text($mcol - 15, $this->formData['document_number']);
		$this->Text($mcol + 40, sql2date($this->formData['document_date']));
		
		$this->fontSize += 8;
		
		
		$this->Font();
		$this->fontSize -= 10;
		$adrline = $this->row;
		$this->NewLine(2);
		$this->Text($mcol-20, $this->formData['customer_ref']);
				
		
		$this->SetTextColor(0, 0, 0);
		$this->row = $adrline;
		$this->NewLine();
		// Company data
		$this->TextWrapLines($ccol+60, $icol, $this->company['coy_name']);//YIS::Added::09042016
		$this->TextWrapLines($ccol+60, $icol, $this->company['postal_address']);
		$this->Font('italic');
		if (@$this->company['phone'])
		{
			$this->Text($ccol+60, _("Phone"), $c2col);
			$this->Text($c2col+60, $this->company['phone'], $mcol);
			$this->NewLine();
		}
		if (@$this->company['fax'])
		{
			$this->Text($ccol+60, _("Fax"), $c2col);
			$this->Text($c2col+60, $this->company['fax'], $mcol);
			$this->NewLine();
		}
		if (@$this->company['email'])
		{
			$this->Text($ccol+60, _("Email"), $c2col);

			$url = "mailto:" . $this->company['email'];
			$this->SetTextColor(0, 0, 255);
			$this->Text($c2col+60, $this->company['email'], $mcol);
			$this->SetTextColor(0, 0, 0);
			$this->addLink($url, $c2col+60, $this->row, $mcol, $this->row + $this->lineHeight);

			$this->NewLine();
		}
//		if (@$this->company['gst_no'])
//		{
//			$this->Text($ccol+60, _("Our VAT No."), $c2col);
//			$this->Text($c2col+60, $this->company['gst_no'], $mcol);
//			$this->NewLine();
//		}
//		if (@$this->formData['domicile'])
//		{
//			$this->Text($ccol, _("Domicile"), $c2col);
//			$this->Text($c2col, $this->company['domicile'], $mcol);
//			$this->NewLine();
//		}
		

//		if ($this->pageNumber > 1 && !strstr($this->filename, "Bulk"))
//			$this->Text($this->endLine - 35, _("Page") . ' ' . $this->pageNumber);
//		$this->row = $iline1 - $this->lineHeight;
		$this->fontSize -= 4;
//		$this->Text($ccol, $Addr1['title'], $icol);
//		$this->Text($mcol, $Addr2['title']);
		$this->fontSize += 4;

// address1
		$temp = $this->row = $this->row - $this->lineHeight;
		//$this->NewLine(1);
		$this->Text($ccol, $Addr2['name'], $icol);
		$this->NewLine(1);
		$this->TextWrapLines($ccol, $icol - $ccol, $Addr2['address']);

// address2
//Print only if address1 and address 2 are different
		if (trim($Addr2['address']) != trim($Addr1['address']))
		{
			$this->row = $temp;
			//$this->NewLine();
			$this->Text($mcol, $Addr1['name']);
			$this->NewLine();
			$this->TextWrapLines($mcol, $this->rightMargin - $mcol, $Addr1['address']);
		}

		
/*
 * Commented::YIS::14092014::This section has to come from an input field.
 */		
		// Auxiliary document information
		//$col = $this->leftMargin;
//		$col = $this->leftMargin;//YIS::::Modified::1606
//		$this->row = $yline1_1 - 45;
//		$rowcount =0;
//		foreach($aux_info as $info_header => $info_content)
//		{
//			//if ($rowcount == 1)	{$this->NewLine(2);}
//			$this->TextWrap($mcol, $this->row, $width, $info_header, 'L');
//			//$this->row = $iline3 - $this->lineHeight - 1;
//			$this->TextWrap($mcol+100, $this->row, $width, $info_content, 'L');
//			//$col += $width;
//			$this->row -= $this->lineHeight - 1;
//			$rowcount++;
//		}

		//YIS::Commented::24092014::This section not required for Quotation
		/*
		//From country to country
		$this->row = $yline2_4 - 1.5 * $this->lineHeight;
		$this->Font('italic');
		$this->TextWrap($mcol, $this->row, $right-$mcol, $from_area);//From country
		$this->TextWrap($mcol+$center/2, $this->row, $right-$mcol, $to_area);//To Country
		$this->Font();
		*/
		
		// Payment terms
		//$this->row -= (2 * $this->lineHeight);
		$this->row = $yline2_1 - 2 * $this->lineHeight;
		$this->Font('italic');
		$this->TextWrap($mcol, $this->row, $right-$mcol, $Payment_Terms);
		$this->NewLine();
		if ($this->formData['valid_until'] != null) {
			$this->TextWrap($mcol, $this->row, $right-$mcol, "Valid Until " . $this->formData['valid_until']);
		}
		
		$this->Font();
		
		//YIS::::OK till here
		

		// Line headers
		$this->row = $iline5 - $this->lineHeight - 1;
		$this->Font('bold');
		$count = count($this->headers);
		$this->cols[$count] = $right - 3;
		for ($i = 0; $i < $count; $i++)
			$this->TextCol($i, $i + 1, $this->headers[$i], -2);
		$this->Font();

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
