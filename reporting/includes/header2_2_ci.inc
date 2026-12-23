<?php
/**********************************************************************
    Copyright (C) YIS.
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

		//display_warning(sprintf(_("YIS::header2_2.inc::report::Starting row= %s "), $this->row));
		//$this->row = $this->pageHeight - $this->topMargin;//YIS::used
		$this->row = $this->pageHeight - $this->topMargin;//YIS::used
		//display_warning(sprintf(_("YIS::header2_2.inc::report::Starting row after change= %s "), $this->row));
		$upper = $this->row - 2 * $this->lineHeight;//YIS::used
		//display_warning(sprintf(_("YIS::header2_2.inc::report::Upper= %s "), $upper));
		$lower = $this->bottomMargin + 8 * $this->lineHeight;
		//display_warning(sprintf(_("YIS::header2_2.inc::report::Lower= %s "), $lower));
		
		/*
		 * YIS Begin
		 */
		//$top_y = $this->row + 1 * $this->lineHeight;//original
		$top_y = $upper;
		$bottom_y = $this->bottomMargin;
		$yiline2 = $upper - 8 * $this->lineHeight;
		$yiline3 = $upper - 21.5 * $this->lineHeight;
		$yiline4 = $upper - 47 * $this->lineHeight;
		$yiline4_1 = $upper - 51 * $this->lineHeight;
		$center = ($this->pageWidth - $this->rightMargin - $this->leftMargin) / 2;
		$ycenterstop = $upper - 21.5 * $this->lineHeight;//Y
		$yline2_1 = $upper - 15.5 * $this->lineHeight;
		$yline2_2 = $upper - 17.5 * $this->lineHeight;
		$yline2_3 = $upper - 19.5 * $this->lineHeight;
		$yline2_4 = $upper - 13.5 * $this->lineHeight;
		
		$yline1_1 = $upper - 2.5 * $this->lineHeight;
		$yline1_2 = $upper - 4.5 * $this->lineHeight;
		
		$yiline_sig = $yiline4_1 - 1 * $this->lineHeight;
		$vertcol = $center+$center/4 + 50;//start for line 3.1
		
		/*
		 * YIS End
		 */
		
		$right = $this->pageWidth - $this->rightMargin;
		
		//YIS::Outer Box
		//$this->LineTo($this->leftMargin, $top_y ,$this->leftMargin, $bottom_y);//Left out vertical
		$this->LineTo($this->leftMargin, $top_y ,$this->leftMargin, $lower);//Left out vertical
		//$this->LineTo($right, $top_y ,$right, $bottom_y);//Right out vertical box
		$this->LineTo($right, $top_y ,$right, $lower);//Right out vertical box
		
		$this->LineTo($center, $top_y ,$center, $ycenterstop);
		
		$this->LineTo($this->leftMargin, $top_y ,$right, $top_y);//Top horizontal::1
		$this->LineTo($center + $center/2, $top_y ,$center + $center/2, $yline1_1);//vertical::1.1.1
		$this->LineTo($center, $yline1_1 ,$right, $yline1_1);//horizontal::1.1
		$this->LineTo($center, $yline1_2 ,$right, $yline1_2);//horizontal::1.2//original
		//$this->LineTo($center, $yline1_1 + 10 ,$right, $yline1_1 + 10);//horizontal::1.2
		
		$this->LineTo($this->leftMargin, $yiline2 ,$right, $yiline2);//horizontal::2
		$this->LineTo($this->leftMargin, $yline2_1 ,$right, $yline2_1);//horizontal::2.1
		$this->LineTo($center/2, $yline2_1, $center/2, $yline2_3 - 24);//vertical::2.1.1
		$this->LineTo($this->leftMargin, $yline2_2 ,$center, $yline2_2);//horizontal::2.2
		$this->LineTo($this->leftMargin, $yline2_3 ,$center, $yline2_3);//horizontal::2.3
		$this->LineTo($center, $yline2_4 ,$right, $yline2_4);//horizontal::2.4
		$this->LineTo($center+$center/2, $yline2_4 ,$center+$center/2, $yline2_1);//vertical::2.4.1
		
		$this->LineTo($this->leftMargin, $yiline3 ,$right, $yiline3);//horizontal::3
//		$this->rectangle($this->leftMargin, $yiline3, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));//horizontal::rect1
		$this->rectangle($this->leftMargin, $yiline3, $right - $this->leftMargin, 19.5, "F", null, array(222, 231, 236));//horizontal::rect1
//		$this->LineTo($center+$center/4, $yiline3 ,$center+$center/4, $yiline4);//vertical::3.1 //removing for receipts
		$this->LineTo($vertcol, $yiline3 ,$vertcol, $yiline4);//vertical::3.1
//		$this->LineTo($center+$center/2, $yiline3 ,$center+$center/2, $yiline4);//vertical::3.2 //removing for receipts
		$this->LineTo($vertcol+55, $yiline3 ,$vertcol+55, $yiline4);//vertical::3.2
		/*
		 * This line is not required for Delivery notes and Packing slip
		 */
		if (trim($this->title) != 'PACKING LIST' && trim($this->title) != 'DELIVERY NOTE') {
			$this->LineTo($vertcol+133, $yiline3 ,$vertcol+133, $yiline4);//vertical::3.3
		}
		//$this->LineTo($center+ (3 * $center) / 4, $yiline3 ,$center+ (3 * $center) / 4, $yiline4 - 30);//vertical::3.3
//		$this->LineTo($center+ (3 * $center) / 4, $yiline3 ,$center+ (3 * $center) / 4, $yiline4_1+20);//vertical::3.3
		//$this->LineTo($center+ (3 * $center) / 4, $yiline4_1 + 20 ,$right, $yiline4_1 + 20);//horizontal::3.4
		$this->LineTo($this->leftMargin, $yiline4 ,$right, $yiline4);//horizontal::4
		$this->LineTo($center+$center/4, $yiline4_1 ,$right, $yiline4_1);//horizontal::4.1
		$this->LineTo($center+$center/4, $yiline4_1 ,$center+$center/4, $lower);//vertical::4.1.1
		//$this->LineTo($this->leftMargin, $bottom_y, $right, $bottom_y);//Bottom horizontal::5
		$this->LineTo($this->leftMargin, $lower, $right, $lower);//Bottom horizontal::5
		
		//YIS::Outer Box ends
		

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
		$col = $this->leftMargin;
		$tmpfontsize = $this->fontSize;
		
		/*
		 * Title for various boxes/data
		 */
		//$this->fontSize -= 2;//7
		//display_warning(sprintf(_("YIS::header2_2.inc::report::Font size %s "), $this->fontSize));
		$this->fontSize = 7;
		$this->Font('bold');
		$this->TextWrap($this->leftMargin+2, $top_y-8, $center + $center/2, _("Exporter"), 'left');
		$this->TextWrap($this->leftMargin+2, $yiline2-8, $center + $center/2, _("Consignee"), 'left');
		$this->TextWrap($this->leftMargin+2, $yline2_1-8, $center + $center/2, _("Pre-Carriage by"), 'left');
		$this->TextWrap($this->leftMargin+2, $yline2_2-8, $center + $center/2, _("Vessel/Flight No."), 'left');
		$this->TextWrap($this->leftMargin+2, $yline2_3-8, $center + $center/2, _("Port of Discharge"), 'left');

		$this->TextWrap($center/2+2, $yline2_1-8, $center + $center/2, _("Place of Receipt by Pre-carrier"), 'left');
		$this->TextWrap($center/2+2, $yline2_2-8, $center + $center/2, _("Port of Loading"), 'left');
		$this->TextWrap($center/2+2, $yline2_3-8, $center + $center/2, _("Final Destination"), 'left');
		
		
		//$this->TextWrap($center+2, $top_y-8, $center + $center/2, _("Invoice No. & Date"), 'left');
		
		$this->TextWrap($center+2, $top_y-8, $center + $center/2, $this->formData['document_name'] . _(" & Date"), 'left');
		
		//$this->TextWrap($center+2, $top_y-8, $center + $center/2, _("PI No. & Date"), 'left');
		$this->TextWrap($center+$center/2+2, $top_y-8, $center + $center/2, _("Exporter's Ref."), 'left');
		$this->TextWrap($center+2, $top_y-38, $center + $center/2, _("Buyer's Order No. & Date"), 'left');
		$this->TextWrap($center+2, $top_y-63, $center + 80, _("Other Reference(s)"), 'left');
		//$this->TextWrap($center+2, $top_y-122, $center + 80, _("Buyer (If other than consignee)"), 'left');//original
		$this->TextWrap($center+2, $yiline2-8, $center + 80, _("Buyer (If other than consignee)"), 'left');
		$this->TextWrap($center+2, $yline2_4-8, $center + 80, _("Country of Origin of Goods"), 'left');
		$this->TextWrap($center+$center/2+2, $yline2_4-8, $center + 80, _("Country of Final Destination"), 'left');
		$this->TextWrap($center+2, $yline2_1-8, $center + 80, _("Terms of Delivery and Payment"), 'left');
		
		if (trim($this->title) != 'PACKING SLIP' && trim($this->title) != 'DELIVERY NOTE') {
			$this->TextWrap($this->leftMargin+2, $yiline4-8, $center + 80, _("Amount Chargeable(In Words)"), 'left');
			//$this->TextWrap($center+ (3 * $center) / 4 - 20, $yiline4 - 17, $center + 80, _("Total"), 'left');
		}
		
		$this->TextWrap($center+$center/4+2, $yiline4_1-8, $center + 80, _("Signature & Date"), 'left');
		$this->Font();//Set to default font after printing headers
		
		//Re-assign the default font size
		$this->fontSize = $tmpfontsize;
		
		/*
		 * Print document header
		 */
		//display_warning(sprintf(_("YIS::header2_2.inc::report::Font size %s "), $this->fontSize));
		//$this->fontSize = 15;
		$this->fontSize += 10;
		$this->SetTextColor(190, 190, 190);
		$this->Font('bold');
		$this->NewLine(2);
		$this->TextWrap($center /2, $this->row + 10, $center + $center/2, $this->title, 'center');
		$this->Font();

		/*
		 * Print page number
		 */
		//$this->fontSize = 8;
		$this->fontSize -= 10;
		$this->SetTextColor(0, 0, 0);
		$this->TextWrap($this->endLine - 35, $this->row + 15, $this->endLine - 20, _("Page") . ' ' . $this->pageNumber, 'left');
		
		/*
		 * Print Company Logo
		 */
		$logo = company_path() . "/images/" . $this->company['coy_logo'];
		if ($this->company['coy_logo'] != '' && file_exists($logo))
		{
			//$this->AddImage($logo, $ccol+115, $this->row-89, 0, 100);
			//$this->AddImage($logo, $ccol-12, $this->row-60, 0, 60);
			//$this->AddImage($logo, $ccol-12, $this->row-75, 0, 65);
			$this->AddImage($logo, $ccol-12, $this->row-75, 0, 55);
			//$this->AddImage($logo, $ccol-6, $this->row-70, 0, 75);
		}
//New location per Taj request on 30/10/2014		
		
		/*
		 * Invoice No. & Date
		 */
		$addrrow = $this->row;
		// Exporter::Used
		$this->NewLine(1.5);
//		$this->Font('bold');
//		$this->Text($ccol, $this->company['coy_name'], $icol);//a
//		$this->Font();

		$this->Font();
		
		if (trim($this->title) == 'INVOICE') {//For commercial invoice prefix the ref no. with a T to differentiate it from original invoice.
			$this->Text($mcol - 15, 'T/' . $this->formData['document_number']);
		} else {
			$this->Text($mcol - 15, $this->formData['document_number']);
		}
		
		
		$this->Text($mcol + 45, sql2date($this->formData['document_date']));
		
		/*
		 * Exporter's Ref.
		 */
		$orderno = $this->formData['order_'];
		
		if (trim($this->title) == 'PROFORMA INVOICE') {
			$orderno = $this->formData['document_number'];
		}
// 		if (trim($this->title) == 'PACKING LIST') {
// 			$this->Text($mcol +128, "Our Order# " . $this->formData['document_number']);
// 		}
// 		if (trim($this->title) == 'DELIVERY NOTE') {
// 			$this->Text($mcol +128, "Our Order# " . $this->formData['document_number']);
// 		} 
		
// 		if (trim($this->title) == 'INVOICE') {
// 			$this->Text($mcol +128, "Our Order# " . $this->formData['document_number']);
// 		} 
		
		$this->Text($mcol +128, "Our Order# " . $orderno);
				
		/*
		 * Buyer's Order No. & Date
		 * Show customer ref field in Customer's order number and date field
		 */
		$this->NewLine(2.5);
		//$this->Text($mcol +128, $this->formData['customer_ref']);
		$this->Text($mcol - 15, $this->formData['customer_ref']);
		
		/*
		 * Other Reference(s)
		 */
		foreach($aux_info as $info_header => $info_content)
		{
			switch (trim($info_header)) {
				case "Other References":
					$this->NewLine(2.5);
					$this->Text($mcol - 15, trim($info_content));
					break;
			}
			$rowcount++;
		}
		
		/*
		 * Print company address
		 */
		$this->row = $addrrow;
		$this->NewLine();
		$this->TextWrapLines($ccol+80, $icol+80, $this->company['coy_name']);
		$this->TextWrapLines($ccol+80, $icol+80, $this->company['postal_address']);
		if (@$this->company['phone'])
		{
			//$this->NewLine();
			$this->Font('bold');
			$this->Text($ccol+80, _("Phone:"), $c2col);
			$this->Font();
			$this->Text($c2col+50, $this->company['phone'], $mcol);
		}
		if (@$this->company['fax'])
		{
			$this->NewLine();
			$this->Font('bold');
			$this->Text($ccol+80, _("Fax:"), $c2col);
			$this->Font();
			$this->Text($c2col+50, $this->company['fax'], $mcol);
		}
		if (@$this->company['email'])
		{
			$this->NewLine();
			$this->Font('bold');
			$this->Text($ccol+80, _("Email:"), $c2col);
			$this->Font();
			$url = "mailto:" . $this->company['email'];
			$this->SetTextColor(0, 0, 255);
			$this->Text($c2col+50, $this->company['email'], $mcol);
			$this->SetTextColor(0, 0, 0);
			$this->addLink($url, $c2col+50, $this->row, $mcol, $this->row + $this->lineHeight);
		}
//		if (@$this->company['gst_no'])
//		{
//			$this->NewLine();
//			$this->Text($ccol, _("Our VAT No."), $c2col);
//			$this->Text($c2col, $this->company['gst_no'], $mcol);
//		}
		
		/*
		 * Print consignee address
		 */
		//display_warning(sprintf(_("YIS::header2_2.inc::report::Consignee:::::: %s "), $Addr2['address']));
		$temp = $this->row = $this->row - $this->lineHeight;
		//$this->Text($ccol, $Addr1['name'], $icol);
		$this->NewLine(2.5);
		$this->TextWrapLines($ccol, $icol - $ccol, $Addr2['address']);
		
		/*
		 * Print billing address
		 * Print only if consignee and billing address are different
		 */
		//display_warning(sprintf(_("YIS::header2_2.inc::report::Billing:::::: %s "), $Addr1['address']));
		if (trim($Addr1['address']) != trim($Addr2['address'])) {
			$this->row = $temp;
			//$this->Text($mcol, $Addr2['name']);
			$this->NewLine(2.5);
			$this->TextWrapLines($mcol, $this->rightMargin - $mcol, $Addr1['address']);
		}
		
		/*
		 * Print auxilary information set in doctext.inc
		 */
		foreach($aux_info as $info_header => $info_content)
		{
			//display_warning(sprintf(_("YIS::header2_2.inc::report::AUX value::Name:: %s "), trim($info_header)));
			switch (trim($info_header)) {
				case "Pre-Carriage by":
					$this->row = $this->pageHeight - $this->topMargin - 228;
					$this->Text($this->leftMargin +10, trim($info_content));
					break;
				case "Place of Receipt by Pre-carrier":
					$this->row = $this->pageHeight - $this->topMargin - 228;
					$this->Text($this->leftMargin +110, trim($info_content));
					break;
				case "Vessel/Flight No.":
					$this->row = $this->pageHeight - $this->topMargin - 252;
					$this->Text($this->leftMargin +10, trim($info_content));
					break;
				case "Port of Loading":
					$this->row = $this->pageHeight - $this->topMargin - 252;
					$this->Text($this->leftMargin +110, trim($info_content));
					break;
				case "Port of Discharge":
					$this->row = $this->pageHeight - $this->topMargin - 275;
					$this->Text($this->leftMargin +10, trim($info_content));
					break;
				case "Final Destination":
					$this->row = $this->pageHeight - $this->topMargin - 275;
					$this->Text($this->leftMargin +110, trim($info_content));
					//display_warning(sprintf(_("YIS::header2_2.inc::report::AUX value:destination::: %s "), trim($info_content)));
					break;
// 				case "Incoterms":
// 					$this->row = $yline2_1 - 4 * $this->lineHeight;
// 					$this->Font('italic');
// 					//$this->TextWrap($mcol, $this->row, $right-$mcol, $Payment_Terms);
// 					$this->Text($mcol, trim($info_content));
						
			}
			$rowcount++;
		}
		
		
		/*
		 * Print From country to country
		 */
		$this->row = $yline2_4 - 1.5 * $this->lineHeight;
		$this->Font('italic');
		$this->TextWrap($mcol, $this->row, $right-$mcol, $from_area);//From country
		$this->TextWrap($mcol+$center/2, $this->row, $right-$mcol, $to_area);//To Country
		$this->Font();
		
		/*
		 * Print delivery terms
		 */
		$this->row = $yline2_1 - 2 * $this->lineHeight;
		$this->Font('italic');
		$this->TextWrap($mcol, $this->row, $right-$mcol, $Payment_Terms);
		$this->NewLine();
		/*
		 * Print Payment terms
		 */
		foreach($aux_info as $info_header => $info_content)
		{
			//display_warning(sprintf(_("YIS::header2_2.inc::report::AUX value::Name:: %s "), trim($info_header)));
			switch (trim($info_header)) {
				case "Additional Terms":
					$this->row = $yline2_1 - 4 * $this->lineHeight;
					$this->Font('italic');
					$this->Text($mcol, trim($info_content));
					break;	
			}
		}
		//Not sure whether this is required
		if ($this->formData['valid_until'] != null) {
			$this->TextWrap($mcol, $this->row, $right-$mcol, "Valid Until " . $this->formData['valid_until']);
		}
		$this->Font();
		
		/*
		 * Print Line item headers
		 */
		$this->row = $iline5 - $this->lineHeight - 1;
		$this->Font('bold');
		$count = count($this->headers);
		$this->cols[$count] = $right - 3;
		for ($i = 0; $i < $count; $i++)
			$this->TextCol($i, $i + 1, $this->headers[$i], -2);
		$this->Font();
		
		/*
		 * Print footer
		 */
		$this->row = $iline7 - $this->lineHeight - 6;
		foreach ($Footer as $line => $txt)
		{
			if (!is_numeric($line))	// title => link
			{
				$this->TextWrap($ccol, $this->row, $right - $ccol, $line, 'C');
				$this->row -= $this->lineHeight;
				$this->SetTextColor(0, 0, 255);
				$this->TextWrap($ccol, $this->row, $right - $ccol, $txt, 'C');
				//$this->TextWrap($ccol, $this->row, $right - $ccol, $ccol . "," . $this->row . "," . $right - $ccol . $txt, 'C');
				$this->SetTextColor(0, 0, 0);
				$this->addLink($txt, $ccol, $this->row, $this->pageWidth - $this->rightMargin, $this->row + $this->lineHeight);
			}
			else
				$this->TextWrap($ccol, $this->row, $right - $ccol, $txt, 'C');
			$this->row -= $this->lineHeight;

		}
		$this->Font();
		$temp = $iline6 - $this->lineHeight - 2;
?>
