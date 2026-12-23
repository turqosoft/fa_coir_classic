<?php
/**********************************************************************
    Copyright (C) YIS.
    Added::14042016::Added as back side of cog
***********************************************************************/

error_log(sprintf(_("YIS::header2_cog_2.inc::main()::Begin......:: %s "), "Inside header2_cog_2.inc"));

		$this->row = $this->pageHeight - $this->topMargin;//YIS::used
		$upper = $this->row - 2 * $this->lineHeight;//YIS::used
		$lower = $this->bottomMargin + 8 * $this->lineHeight;
		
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
		
		$right = $this->pageWidth - $this->rightMargin;
		
		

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
		
		$workcenter = "South Aryad, Alappuzha";
		//$fobvalue = "11875.00";
		$fobvalue = $this->formData['ov_amount'];
		$exchg_rate = get_exchange_rate_from_home_currency($this->formData['curr_code'], Today());
		//$fobvalueininr = $this->company['curr_default'] . "." . "736,250.00";
		$fobvalueininr = $this->company['curr_default'] . "." . formatInIndianStyle($exchg_rate * $fobvalue);
		//$custcurrency = "USD";
		$custcurrency = $this->formData['curr_code'];
		
		$message = "The goods are wholly obtained in India. No imported materials are used.
				We have not obtained GSP Certificate for this consignment from any other office in India.
				Shipment Not Effected / FOB value " . $custcurrency . " " . formatcurrency($fobvalue) . "(" . $fobvalueininr . ")";
		
		/*
		 * Print company address
		 */
		$this->row = $iline1;
		$this->TextWrapLines($ccol+14, $icol+80, "At our factory in " . $workcenter);
		
		$this->row = $iline1-65;
		$this->TextWrapLines($ccol+14, $icol+80, $message);
		
		$this->row = $iline1-150;
		$this->TextWrapLines($ccol+14, $icol+80, "Invoice - 2 copies");
		
		
		$this->row = $iline6-75;
		$this->Text($mcol+30, Today() . "  " . $this->company['city']);
// 		$this->row = $iline6 + 10;
// 		$this->Text($mcol+30, Today());
		
		$this->Font();
		$temp = $iline6 - $this->lineHeight - 2;
?>
