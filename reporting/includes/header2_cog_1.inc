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

		$this->row = $this->pageHeight - $this->topMargin;//YIS::used
		$upper = $this->row - 2 * $this->lineHeight;//YIS::used
		$lower = $this->bottomMargin + 8 * $this->lineHeight;
		
		/*
		 * YIS Begin
		 */
		//$top_y = $this->row + 1 * $this->lineHeight;//original
		$top_y = $upper;
		$bottom_y = $this->bottomMargin;
		$yiline2 = $upper - 6 * $this->lineHeight;//
		$yiline3 = $upper - 21.5 * $this->lineHeight;
		$yiline4 = $upper - 47 * $this->lineHeight;
		$yiline4_1 = $upper - 51 * $this->lineHeight;
		$center = ($this->pageWidth - $this->rightMargin - $this->leftMargin) / 2;
		$ycenterstop = $upper - 21.5 * $this->lineHeight;//Y
		$yline2_1 = $upper - 12 * $this->lineHeight;//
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
		
// 		$this->LineTo($this->leftMargin, $top_y ,$this->leftMargin, $lower);//Left out vertical
// 		$this->LineTo($right, $top_y ,$right, $lower);//Right out vertical box
// 		$this->LineTo($center, $top_y ,$center, $ycenterstop);
// 		$this->LineTo($this->leftMargin, $top_y ,$right, $top_y);//Top horizontal::1
// 		$this->LineTo($this->leftMargin, $yiline2 ,$center, $yiline2);//horizontal::2
// 		$this->LineTo($this->leftMargin, $yline2_1 ,$right, $yline2_1);//horizontal::2.1
// 		$this->LineTo($this->leftMargin, $yiline3 ,$right, $yiline3);//horizontal::3
// 		$this->LineTo($this->leftMargin+30, $yiline3 ,$this->leftMargin+30, $yiline4);//vertical::3.1
// 		$this->LineTo($this->leftMargin+120, $yiline3 ,$this->leftMargin+120, $yiline4);//vertical::3.1
// 		$this->LineTo($this->leftMargin+320, $yiline3 ,$this->leftMargin+320, $yiline4);//vertical::3.2
// 		$this->LineTo($vertcol+55, $yiline3 ,$vertcol+55, $yiline4);//vertical::3.2
// 		$this->LineTo($vertcol+133, $yiline3 ,$vertcol+133, $yiline4);//vertical::3.3
// 		$this->LineTo($this->leftMargin, $yiline4 ,$right, $yiline4);//horizontal::4
// 		$this->LineTo($center+25, $yiline4 ,$center+25, $lower);//vertical::4.1.1
// 		$this->LineTo($this->leftMargin, $lower, $right, $lower);//Bottom horizontal::5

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

		/*
		 * Print company address
		 */
		$this->NewLine(2);
		$this->TextWrapLines($ccol+14, $icol+80, strtoupper($this->company['coy_name']));
		$this->fontSize = $this->fontSize - 1;
		$this->TextWrapLines($ccol+14, $icol+80, strtoupper($this->company['postal_address']));
		$this->fontSize = $this->fontSize + 1;
		
		//$tempfontsize = $this->FontSize();
		if (@$this->company['phone'])
		{
			$this->fontSize = $this->fontSize - 2;
			//$this->Font('bold');
			$this->TextWrap($ccol+14, $this->row, $center, _("Phone:") . $this->company['phone'] . _(", Email:") . $this->company['email'], 'left');
			$this->fontSize = $this->fontSize + 2;
		}
		/*
		 * Print consignee address
		 */
		$temp = $this->row = $this->row - $this->lineHeight;
		
		$this->NewLine(1);
// 		$this->Text($ccol+14, strtoupper($Addr2['name']), $icol);
// 		$this->NewLine();

		$this->fontSize = $this->fontSize - 1;
		$this->TextWrapLines($ccol+14, $icol - $ccol, $Addr2['address']);
		$this->fontSize = $this->fontSize + 1;

		$this->row = $this->pageHeight - $this->topMargin - 100;
		$this->Text($mcol+100, strtoupper($this->company['domicile']));
				

		$this->row = $this->pageHeight - $this->topMargin - 210;
		$this->TextWrapLines($ccol+14, $icol-20, $this->formData['SHIPPING_ROUTE']);
		
		
		$this->row = $iline7 + 40;
		$this->Text($mcol+150, $this->company['domicile']);
		
		$this->row = $iline7-10;
		$this->Text($mcol+130, $this->formData['FINAL_DEST']);
		
		
		/*
		 * Print auxilary information set in doctext.inc
		 */
// 		foreach($aux_info as $info_header => $info_content)
// 		{
// 			//display_warning(sprintf(_("YIS::header2_2.inc::report::AUX value::Name:: %s "), trim($info_header)));
// 			switch (trim($info_header)) {
// // 				case "Pre-Carriage by":
// // 					$this->row = $this->pageHeight - $this->topMargin - 200;
// // 					$this->Text($this->leftMargin +10, trim($info_content));
// // 					break;
// // 				case "Place of Receipt by Pre-carrier":
// // 					$this->row = $this->pageHeight - $this->topMargin - 200;
// // 					$this->Text($this->leftMargin +110, trim($info_content));
// // 					break;
// // 				case "Vessel/Flight No.":
// // 					$this->row = $this->pageHeight - $this->topMargin - 230;
// // 					$this->Text($this->leftMargin +10, trim($info_content));
// // 					break;
// // 				case "Port of Loading":
// // 					$this->row = $this->pageHeight - $this->topMargin - 230;
// // 					$this->Text($this->leftMargin +110, trim($info_content));
// // 					break;
// // 				case "Port of Discharge":
// // 					$this->row = $this->pageHeight - $this->topMargin - 260;
// // 					$this->Text($this->leftMargin +10, trim($info_content));
// // 					break;
// 				case "Final Destination":
// 					//$this->row = $this->pageHeight - $this->topMargin - 260;
// 					$this->row = $iline7-10;
// 					$this->Text($mcol+130, trim($info_content));
// 					//display_warning(sprintf(_("YIS::header2_2.inc::report::AUX value:destination::: %s "), trim($info_content)));
// 					break;
// 			}
// 			$rowcount++;
// 		}
		
		$this->row = $iline7 - 30;
		$this->Text($mcol+130, $this->company['city']);
		$this->row = $iline7 - 40;
		$this->Text($mcol+130, Today());
		
		$temp = $iline6 - $this->lineHeight - 2;
?>
