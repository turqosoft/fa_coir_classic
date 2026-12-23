<?php
/**********************************************************************
    Copyright (C) YIS.
***********************************************************************/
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
		 * Print document header
		 */
		$this->fontSize = 12;
		$this->SetTextColor(190, 190, 190);
		$this->Font('bold');
		$this->NewLine(2);
		$this->TextWrap($ccol, $this->row + 10, $right-50, "         " . $this->title, 'center');
		$this->Font();

		/*
		 * Print page number
		 */
		$this->fontSize -= 4;
		$this->SetTextColor(0, 0, 0);
		$this->TextWrap($this->endLine - 35, $this->row + 15, $this->endLine - 20, _("Page") . ' ' . $this->pageNumber, 'left');
		
// 		/*
// 		 * Print Body Part
// 		 */
// 		foreach($aux_info as $info_header => $info_content)
// 		{
// 			//display_warning(sprintf(_("YIS::rep2022.php::report::aux_info name: %s -- Value: %s"), trim($info_header)), trim($info_content));
// 			//display_warning(sprintf(_("YIS::rep2022.php::report::aux_info name: %s -- Value: %s"), trim($info_header), trim($info_content)));
// 			switch (trim($info_header)) {
// 				case "Exporter Reference":
// 					$this->TextWrap($ccol+150, $this->row - 20, $this->endLine - 20, trim($info_content), 'center');
// 					//$this->Text($mcol+100, trim($info_content));
// 					//$rep->Text($mcol+100, "TEST");
// 					break;
// 			}
// 			$rowcount++;
// 		}
		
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
