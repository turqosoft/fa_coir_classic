<?php
/**********************************************************************
    Copyright (C) YIS.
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

		$this->row = $this->pageHeight - $this->topMargin;

		$upper = $this->row - 2 * $this->lineHeight;
		$lower = $this->bottomMargin + 8 * $this->lineHeight;
		
//		$infohead = $upper - 1.5 * $this->lineHeight;//Added by Rosh
//		$infoline = $upper - 3 * $this->lineHeight;//Added by Rosh

		$infoheadiline1 = $this->row + 2 * $this->lineHeight;//Added by Rosh
		$infoheadiline2 = $infoheadiline1 - 8 * $this->lineHeight;//Added by Rosh
		$infoheadiline3 = $infoheadiline2 - 1.5 * $this->lineHeight;//Added by Rosh
		$infoheadiline4 = $infoheadiline3 - 1.5 * $this->lineHeight;//Added by Rosh

		$infohead = $this->row - 6 * $this->lineHeight;//Added by Rosh
		$infoline = $this->row - 7.5 * $this->lineHeight;//Added by Rosh
		
		
		$iline1 = $upper - 7.5 * $this->lineHeight;
		$iline2 = $iline1 - 8 * $this->lineHeight;
		$iline3 = $iline2 - 1.5 * $this->lineHeight;
		$iline4 = $iline3 - 1.5 * $this->lineHeight;
		//$iline5 = $iline4 - 3 * $this->lineHeight;
		$iline5 = $iline2 - 3.5 * $this->lineHeight;//Added by Rosh
		$iline6 = $iline5 - 1.5 * $this->lineHeight;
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
		if (trim($this->title) != "INVOICE")//If condition, added by Rosh
		{
			//$this->SetDrawColor(205, 205, 205);
			//$this->Line($infoheadiline1, 3);
			//$this->SetDrawColor(128, 128, 128);
			//$this->Line($infoheadiline1);
			$this->rectangle($this->leftMargin, $infoheadiline2, $right - $this->leftMargin, $infoheadiline2 - $infoheadiline3, "F", null, array(222, 231, 236));
			$this->Line($infoheadiline2);
			$this->Line($infoheadiline3);
			$this->Line($infoheadiline4);
			
			$this->LineTo($this->leftMargin, $infoheadiline2 ,$this->leftMargin, $infoheadiline4);
			$col = $this->leftMargin;
			for ($i = 0; $i < 5; $i++)
			{
				if ($i > 1)//Comment::Rosh::Add::05032014
					$this->LineTo($col += $width, $infoheadiline2,$col, $infoheadiline4);
				else $col+=$width;//Comment::Rosh::Add::05032014
			}
			$this->LineTo($right, $infoheadiline2 ,$right, $infoheadiline4);
			
		}

		//Main box
		$this->rectangle($this->leftMargin, $iline5, $right - $this->leftMargin, $iline5 - $iline6, "F", null, array(222, 231, 236));
		$this->Line($iline5);
		$this->Line($iline6);
		$this->Line($iline7);

//		if (trim($this->title) != "INVOICE")//If condition, added by Rosh for info box moved this code to top
//		{
//			$this->LineTo($this->leftMargin, $infoheadiline2 ,$this->leftMargin, $infoheadiline4);
//			$col = $this->leftMargin;
//			for ($i = 0; $i < 5; $i++)
//			{
//				$this->LineTo($col += $width, $infoheadiline2,$col, $infoheadiline4);
//			}
//			$this->LineTo($right, $infoheadiline2 ,$right, $infoheadiline4);
//		}
		$this->LineTo($this->leftMargin, $iline5 ,$this->leftMargin, $iline7);
		$this->LineTo($this->cols[$cols - 2] + 4, $iline5 ,$this->cols[$cols - 2] + 4, $iline7);
		$this->LineTo($right, $iline5 ,$right, $iline7);

		// Company Logo
		$this->NewLine(2);
		$logo = company_path() . "/images/" . $this->company['coy_logo'];
		if ($this->company['coy_logo'] != '' && file_exists($logo))
		{
			$this->AddImage($logo, $ccol, $this->row, 0, 51);
		}

		else
		{
			$this->fontSize += 4;
			$this->Font('bold');
			$this->Text($ccol, $this->company['coy_name'], $icol);
			$this->Font();
			$this->fontSize -= 4;
		}


		// Document title
		$this->SetTextColor(190, 190, 190);
		$this->fontSize += 10;
		$this->Font('bold');
//		if (trim($this->title) != "INVOICE" && trim($this->title) != "INVOICE/DELIVERY NOTE")//Comment::Rosh::Modified::04032014::Added condition to change the location of report title
//			$this->TextWrap($mcol, $this->row, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
//		else
			$this->TextWrap($ccol, $this->row - 17, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
			//$this->TextWrap($mcol, $this->row - 17, $this->pageWidth - $this->rightMargin - $mcol - 20, $this->title, 'right');
		$this->Font();
		$this->fontSize -= 10;
		$this->NewLine();
		$this->SetTextColor(0, 0, 0);
		$adrline = $this->row;
//Commented by Rosh on 22/02/2014
//		if (trim($this->title) != "INVOICE")//If condition, added by Rosh
//		{
//			// Company data
//			$this->TextWrapLines($ccol, $icol, $this->company['postal_address']);
//			$this->Font('italic');
//			if (@$this->company['phone'])
//			{
//				$this->Text($ccol, _("Phone"), $c2col);
//				$this->Text($c2col, $this->company['phone'], $mcol);
//				$this->NewLine();
//			}
//			if (@$this->company['fax'])
//			{
//				$this->Text($ccol, _("Fax"), $c2col);
//				$this->Text($c2col, $this->company['fax'], $mcol);
//				$this->NewLine();
//			}
//			if (@$this->company['email'])
//			{
//				$this->Text($ccol, _("Email"), $c2col);
//
//				$url = "mailto:" . $this->company['email'];
//				$this->SetTextColor(0, 0, 255);
//				$this->Text($c2col, $this->company['email'], $mcol);
//				$this->SetTextColor(0, 0, 0);
//				$this->addLink($url, $c2col, $this->row, $mcol, $this->row + $this->lineHeight);
//
//				$this->NewLine();
//			}
//			if (@$this->company['gst_no'])
//			{
//				$this->Text($ccol, _("Our VAT No."), $c2col);
//				$this->Text($c2col, $this->company['gst_no'], $mcol);
//				$this->NewLine();
//			}
//			if (@$this->formData['domicile'])
//			{
//				$this->Text($ccol, _("Domicile"), $c2col);
//				$this->Text($c2col, $this->company['domicile'], $mcol);
//				$this->NewLine();
//			}
//		}
//Comment:End here 22022014
		$this->Font();
		$this->row = $adrline;

		//Original text
//		$this->Text($mcol + 100, _("Date"));
//		$this->Text($mcol + 180, sql2date($this->formData['document_date']));
//
//		$this->NewLine();
//		$this->Text($mcol + 100, $this->formData['document_name']);
//		$this->Text($mcol + 180, $this->formData['document_number']);

		//Modified by Rosh on 15042014 for interchaning Date and invoice no. row
		$this->Text($mcol + 100, $this->formData['document_name']);
		$this->Text($mcol + 180, $this->formData['document_number']);

		$this->NewLine();
		$this->Text($mcol + 100, _("Date"));
		$this->Text($mcol + 180, sql2date($this->formData['document_date']));
		

						//Added by Rosh
		if (trim($this->title) == "INVOICE")
		{
			//$this->NewLine();//Original
			$this->row = $adrline - 40;//Added by Rosh
			$this->Text($ccol, _("Invoice of"));
			$this->Text($ccol+45, $this->formData["comments"]);
			$this->Text($mcol + 190, _("despatched"));
			$this->NewLine(1.5);
			$this->Text($ccol, _("per"));
			$this->Text($ccol + 20, $this->formData["shipper_name"]);
			$this->Text($ccol + 100, _("from"));
			$this->Text($ccol+130, _("ALAPPUZHA"));
			$this->Text($mcol, _("to"));
			$this->Text($mcol + 50, strtoupper($this->formData["area"]));

			$this->NewLine(1.5);
			$this->Text($ccol, _("in execution of order No."));
			$this->Text($ccol + 100, $this->formData["customer_ref"]);
//			$this->NewLine();//Comment::Rosh::Add::21022014
//			$this->Text($ccol, _("on account & risk of buyer"));
			$this->Text($ccol+420, _("on account & risk."));
		} else {//Comment::Rosh::Add::22022014
			// Auxiliary document information
			$col = $this->leftMargin;
			$cell = 0;//Comment::Rosh::Added::05032014
			foreach($aux_info as $info_header => $info_content)
			{
				$this->row = $infohead - $this->lineHeight - 1;
				$this->TextWrap($col, $this->row, $width, $info_header, 'C');
				$this->row = $infoline - $this->lineHeight - 1;
				$this->TextWrap($col+5, $this->row, $width, $info_content, 'C');
				//$col += $width; //Original
				//Comment::Rosh::Added::05032014::Addition starts here
				if ($cell == 0)
				{
					$col += $width * 3;
					$cell = 2;
				} else {
					$col += $width;
				}
				//Comment::Rosh::Added::05032014::Addition ends here
			}
		}
				//Rosh's addition ends here




		if ($this->pageNumber > 1 && !strstr($this->filename, "Bulk"))
			$this->Text($this->endLine - 35, _("Page") . ' ' . $this->pageNumber);
		$this->row = $iline1 - $this->lineHeight;
		$this->fontSize -= 2;
		$this->Text($ccol, $Addr1['title'], $icol);
		//$this->Text($mcol, $Addr2['title']);//Commented by Rosh 7/9/2013
		$this->fontSize += 2;

// address1
		$temp = $this->row = $this->row - $this->lineHeight - 1;
		//$this->Text($ccol, "Messers.", $icol);
		$this->NewLine();
		$this->Text($ccol, $Addr1['name'], $icol);

		//Comment::Rosh::Add::07092013
		$this->Text($mcol+80, $Addr1['notes']);

		//$this->NewLine();//Commented by Rosh 1/4/2013
		$this->TextWrapLines($ccol, $icol - $ccol, $Addr1['address']);


// address2
		//$this->row = $temp; //Commented by Rosh 7/9/2013
		//$this->Text($mcol, $Addr2['name']);//Commented by Rosh 7/9/2013
		//$this->NewLine();//Commented by Rosh 7/9/2013
		//$this->TextWrapLines($mcol, $this->rightMargin - $mcol, $Addr2['address']);//Commented by Rosh 7/9/2013


//		if (trim($this->title) != "INVOICE") {//If condition, added by Rosh
//			// Auxiliary document information
//			$col = $this->leftMargin;
//			foreach($aux_info as $info_header => $info_content)
//			{
//
//				$this->row = $iline2 - $this->lineHeight - 1;
//				$this->TextWrap($col, $this->row, $width, $info_header, 'C');
//				$this->row = $iline3 - $this->lineHeight - 1;
//				$this->TextWrap($col, $this->row, $width, $info_content, 'C');
//				$col += $width;
//			}
			// Payment terms

//Commented by Rosh
//			$this->row -= (2 * $this->lineHeight);
//			$this->Font('italic');
//			$this->TextWrap($ccol, $this->row, $right-$ccol, $Payment_Terms);
//			$this->Font();
//		}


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
