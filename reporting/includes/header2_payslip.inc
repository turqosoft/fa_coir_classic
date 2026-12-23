<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Added::02022017::Ticket#137-HCM & Payroll Enhancements
    07042019::Ticket#6-Additional footer in wage slip and text changes
    17042020::Feature #240 - PHASE 3 - [B11]Changes in PaySlip.(Week date and hours worked)
***********************************************************************/
$this->row = $this->pageHeight - $this->topMargin + 15;
$top_row = $this->pageHeight - $this->topMargin + 15;
$bottom_row = $this->bottomMargin;

$left_margin = $this->leftMargin - 25;
$right_margin = $this->pageWidth - $this->rightMargin - 8;
$center_y = round($this->pageHeight / 2);
$center_x = round($this->pageWidth / 2);

//Horizontal lines
$this->LineTo($left_margin, $top_row ,$right_margin, $top_row);//Top Report 1 border
$this->LineTo($left_margin, $center_y+10 ,$right_margin, $center_y+10);//Bottom Report 1 border
$this->LineTo($this->leftMargin-40, $center_y ,$this->pageWidth, $center_y);//Center Line
$this->LineTo($left_margin, $center_y-10 ,$right_margin, $center_y-10);//Top Report 2 border
$this->LineTo($left_margin, $bottom_row ,$right_margin, $bottom_row);//Bottom Report 2 border

//Vertical Lines
$this->LineTo($left_margin, $top_row ,$left_margin, $center_y+10);//Left Report 1 border
$this->LineTo($right_margin, $top_row ,$right_margin, $center_y+10);//Right Report 1 border
$this->LineTo($left_margin, $center_y-10 ,$left_margin, $bottom_row);//Left Report 2 border
$this->LineTo($right_margin, $center_y-10 ,$right_margin, $bottom_row);//Right Report 2 border

//Employee & salary information box
$this->LineTo($left_margin+10, $top_row-35 ,$right_margin-10, $top_row-35);//Top horizontal line report 1
$this->LineTo($left_margin+10, $center_y-10-35 ,$right_margin-10, $center_y-10-35);//Top horizontal line report 2
$this->LineTo($left_margin+10, $center_y+10+10 ,$right_margin-10, $center_y+10+10);//Bottom horizontal line report 1
$this->LineTo($left_margin+10, $bottom_row+10 ,$right_margin-10, $bottom_row+10);//Bottom horizontal line report 2
$this->LineTo($left_margin+10, $top_row-200 ,$right_margin-10, $top_row-200);//Center horizontal line report 1
$this->LineTo($left_margin+10, $center_y-10-35-165 ,$right_margin-10, $center_y-10-35-165);//Center horizontal line report 2

$this->LineTo($left_margin+10, $top_row-35 ,$left_margin+10, $center_y+10+10);//Left vertical line report 1
//$this->LineTo($center_x, $top_row-35 ,$center_x, $center_y+10+25);//Center vertical line report 1
$this->LineTo($center_x, $top_row-200 ,$center_x, $center_y+10+25);//Center vertical line report 1
$this->LineTo($right_margin-10, $top_row-35 ,$right_margin-10, $center_y+10+10);//Right vertical line report 1
$this->LineTo($left_margin+10, $center_y-10-35 ,$left_margin+10, $bottom_row+10);//Left vertical line report 2
//$this->LineTo($center_x, $center_y-10-35 ,$center_x, $bottom_row+25);//Center vertical line report 2
$this->LineTo($center_x, $center_y-10-35-165 ,$center_x, $bottom_row+25);//Center vertical line report 2
$this->LineTo($right_margin-10, $center_y-10-35 ,$right_margin-10, $bottom_row+10);//Right vertical line report 2

$this->LineTo($left_margin+10, $center_y+10+25 ,$right_margin-10, $center_y+10+25);//Bottom horizontal line 2 report 1
$this->LineTo($left_margin+10, $bottom_row+25 ,$right_margin-10, $bottom_row+25);//Bottom horizontal line 2 report 2


//Horizontal data lines
$this->LineTo($left_margin+10, ($top_row-35)-(1.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(1.5 * $this->lineHeight));//line 1 report 1
$this->LineTo($left_margin+10, ($top_row-35)-(3 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(3 * $this->lineHeight));//line 2 report 1
$this->LineTo($left_margin+10, ($top_row-35)-(4.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(4.5 * $this->lineHeight));//line 3 report 1
$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(6 * $this->lineHeight));//line 4 report 1
$this->LineTo($left_margin+10, ($top_row-35)-(7.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(7.5 * $this->lineHeight));//line 5 report 1
$this->LineTo($left_margin+10, ($top_row-35)-(9 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(9 * $this->lineHeight));//line 6 report 1
$this->LineTo($left_margin+10, ($top_row-35)-(10.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(10.5 * $this->lineHeight));//line 7 report 1
$this->LineTo($left_margin+10, ($top_row-35)-(12 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(12 * $this->lineHeight));//line 8 report 1

$this->LineTo($left_margin+10, $center_y-10-35-(1.5 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(1.5 * $this->lineHeight));//line 1 report 2
$this->LineTo($left_margin+10, $center_y-10-35-(3 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(3 * $this->lineHeight));//line 2 report 2
$this->LineTo($left_margin+10, $center_y-10-35-(4.5 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(4.5 * $this->lineHeight));//line 3 report 2
$this->LineTo($left_margin+10, $center_y-10-35-(6 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(6 * $this->lineHeight));//line 4 report 2
$this->LineTo($left_margin+10, $center_y-10-35-(7.5 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(7.5 * $this->lineHeight));//line 5 report 2
$this->LineTo($left_margin+10, $center_y-10-35-(9 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(9 * $this->lineHeight));//line 6 report 2
$this->LineTo($left_margin+10, $center_y-10-35-(10.5 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(10.5 * $this->lineHeight));//line 7 report 2
$this->LineTo($left_margin+10, $center_y-10-35-(12 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-(12 * $this->lineHeight));//line 8 report 2

//Horizontal & Vertical salary detail lines
$this->LineTo($left_margin+10, $top_row-200-(1.5 * $this->lineHeight) ,$right_margin-10, $top_row-200-(1.5 * $this->lineHeight));//salary detail horizontal line report 1
//$this->LineTo($left_margin+150, $top_row-200 ,$left_margin+150, $center_y+10+25);//Part 1 divider 1 report 1
$this->LineTo($left_margin+210, $top_row-200 ,$left_margin+210, $center_y+10+25);//Part 1 divider 2 report 1
//$this->LineTo($center_x+150, $top_row-200 ,$center_x+150, $center_y+10+25+30);//Part 2 divider 1 report 1
$this->LineTo($center_x+210, $top_row-200 ,$center_x+210, $center_y+10+25+30);//Part 2 divider 2 report 1
$this->LineTo($left_margin+10, $center_y+10+25+50 ,$right_margin-10, $center_y+10+25+50);
$this->LineTo($left_margin+10, $center_y+10+25+30 ,$right_margin-10, $center_y+10+25+30);

$this->LineTo($left_margin+10, $center_y-10-35-165-(1.5 * $this->lineHeight) ,$right_margin-10, $center_y-10-35-165-(1.5 * $this->lineHeight));//salary detail horizontal line report 2
//$this->LineTo($left_margin+150, $center_y-10-35-165 ,$left_margin+150, $bottom_row+25);//Part 1 divider 1 report 2
$this->LineTo($left_margin+210, $center_y-10-35-165 ,$left_margin+210, $bottom_row+25);//Part 1 divider 2 report 2
//$this->LineTo($center_x+150, $center_y-10-35-165 ,$center_x+150, $bottom_row+25+30);//Part 2 divider 1 report 2
$this->LineTo($center_x+210, $center_y-10-35-165 ,$center_x+210, $bottom_row+25+30);//Part 2 divider 2 report 2
$this->LineTo($left_margin+10, $bottom_row+25+50 ,$right_margin-10, $bottom_row+25+50);
$this->LineTo($left_margin+10, $bottom_row+25+30 ,$right_margin-10, $bottom_row+25+30);

/*
 * Print company name
 */
$currentfontsize = $this->fontSize;
$this->fontSize = 14;
$this->Font('bold');

//Report 1
$str_len = strlen($this->company['coy_name']);
$this->row = $top_row - 15;
$this->TextWrapLines($center_x-220, $str_len * 7, $this->company['coy_name']);
$this->row = $top_row - 30;
$this->Font();
$this->TextWrapLines($center_x-50, $str_len * 7, "WAGE SLIP");

$this->fontSize = 12;

$this->row = $top_row - 50;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Employee Code:");
$this->row = $top_row - 50;
$this->TextWrapLines($center_x-75, $str_len * 7, "PF No:");
$this->row = $top_row - 70;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Name:");
$this->row = $top_row - 70;
$this->TextWrapLines($center_x-75, $str_len * 7, "ESIC No:");
$this->row = $top_row - 88;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Designation:");
$this->row = $top_row - 88;
$this->TextWrapLines($center_x-75, $str_len * 7, "PAN:");
$this->row = $top_row - 106;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Job:");
// $this->row = $top_row - 110;
// $this->TextWrapLines($center_x+10, $str_len * 7, "PAN:");
$this->row = $top_row - 123;
//$this->TextWrapLines($left_margin+20, $str_len * 7, "DOB:");
$this->row = $top_row - 123;
$this->TextWrapLines($center_x-75, $str_len * 7, "Pay Year:");
$this->row = $top_row - 141;
//$this->TextWrapLines($left_margin+20, $str_len * 7, "DOJ:");
$this->row = $top_row - 141;
$this->TextWrapLines($center_x-75, $str_len * 7, "Pay Month:");
$this->row = $top_row - 160;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Bank:");
$this->row = $top_row - 160;
$this->TextWrapLines($center_x-75, $str_len * 7, "Week:");
$this->row = $top_row - 160;
$this->TextWrapLines($center_x+60, $str_len * 7, "From:");
$this->row = $top_row - 160;
$this->TextWrapLines($center_x+170, $str_len * 7, "To:");


$this->row = $top_row - 178;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Acc. No.:");
$this->row = $top_row - 177;
$this->TextWrapLines($center_x-75, $str_len * 7, "Pay Date:");
$this->row = $top_row - 177;
$this->TextWrapLines($center_x+60, $str_len * 7, "Hours:");

$this->fontSize = 10;
$this->Font('bold');

$this->row = $top_row - 215;
$this->TextWrapLines($left_margin+50, $str_len * 7, "Earning");
$this->row = $top_row - 215;
$this->TextWrapLines($center_x+40, $str_len * 7, "Deduction");
// $this->row = $top_row - 215;
// $this->TextWrapLines($left_margin+170, $str_len * 7, "Rate");
// $this->row = $top_row - 215;
// $this->TextWrapLines($center_x+160, $str_len * 7, "Rate");
$this->row = $top_row - 215;
$this->TextWrapLines($left_margin+225, $str_len * 7, "Amount");
$this->row = $top_row - 215;
$this->TextWrapLines($center_x+220, $str_len * 7, "Amount");

$this->row = $top_row - 325;
$this->TextWrapLines($left_margin+50, $str_len * 7, "Total Earnings");
$this->row = $top_row - 325;
$this->TextWrapLines($center_x+40, $str_len * 7, "Total Deductions");
$this->row = $top_row - 350;
$this->TextWrapLines($left_margin+50, $str_len * 7, "Net Payment");
$this->row = $top_row - 345;
$this->TextWrapLines($center_x+5, $str_len * 7, "In Words:");

$this->row = $top_row - 372;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Signature of Worker");

$this->row = $top_row - 372;
$this->TextWrapLines($center_x+15, $str_len * 7, "Checked By");

$this->fontSize = 14;

//Report 2
$this->row = $center_y - 10 - 15;
$this->TextWrapLines($center_x-220, $str_len * 7, $this->company['coy_name']);
$this->Font();
$this->row = $center_y - 10 - 30;
$this->TextWrapLines($center_x-50, $str_len * 7, "WAGE SLIP");


$this->fontSize = 12;
$this->Font();

$this->row = $center_y - 10 - 50;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Employee Code:");
$this->row = $center_y - 10 - 50;
$this->TextWrapLines($center_x-75, $str_len * 7, "PF No:");
$this->row = $center_y - 10 - 70;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Name:");
$this->row = $center_y - 10 - 70;
$this->TextWrapLines($center_x-75, $str_len * 7, "ESIC No:");
$this->row = $center_y - 10 - 88;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Designation:");
$this->row = $center_y - 10 - 88;
$this->TextWrapLines($center_x-75, $str_len * 7, "PAN:");
$this->row = $center_y - 10 - 106;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Job:");
// $this->row = $top_row - 110;
// $this->TextWrapLines($center_x+10, $str_len * 7, "PAN:");
$this->row = $center_y - 10 - 123;
//$this->TextWrapLines($left_margin+20, $str_len * 7, "DOB:");
$this->row = $center_y - 10 - 123;
$this->TextWrapLines($center_x-75, $str_len * 7, "Pay Year:");
$this->row = $center_y - 10 - 141;
//$this->TextWrapLines($left_margin+20, $str_len * 7, "DOJ:");
$this->row = $center_y - 10 - 141;
$this->TextWrapLines($center_x-75, $str_len * 7, "Pay Month:");
$this->row = $center_y - 10 - 160;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Bank:");
$this->row = $center_y - 10 - 160;
$this->TextWrapLines($center_x-75, $str_len * 7, "Week:");
$this->row = $center_y - 10 - 160;
$this->TextWrapLines($center_x+60, $str_len * 7, "From:");
$this->row = $center_y - 10 - 160;
$this->TextWrapLines($center_x+170, $str_len * 7, "To:");


$this->row = $center_y - 10 - 178;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Acc. No.:");
$this->row = $center_y - 10 - 177;
$this->TextWrapLines($center_x-75, $str_len * 7, "Pay Date:");
$this->row = $center_y - 10 - 177;
$this->TextWrapLines($center_x+60, $str_len * 7, "Hours:");

$this->fontSize = 10;
$this->Font('bold');

$this->row = $center_y - 10 - 215;
$this->TextWrapLines($left_margin+50, $str_len * 7, "Earning");
$this->row = $center_y - 10 - 215;
$this->TextWrapLines($center_x+40, $str_len * 7, "Deduction");
// $this->row = $center_y - 10 - 215;
// $this->TextWrapLines($left_margin+170, $str_len * 7, "Rate");
// $this->row = $center_y - 10 - 215;
// $this->TextWrapLines($center_x+160, $str_len * 7, "Rate");
$this->row = $center_y - 10 - 215;
$this->TextWrapLines($left_margin+225, $str_len * 7, "Amount");
$this->row = $center_y - 10 - 215;
$this->TextWrapLines($center_x+220, $str_len * 7, "Amount");

$this->row = $center_y - 10 - 330;
$this->TextWrapLines($left_margin+50, $str_len * 7, "Total Earnings");
$this->row = $center_y - 10 - 330;
$this->TextWrapLines($center_x+40, $str_len * 7, "Total Deductions");
$this->row = $center_y - 10 - 355;
$this->TextWrapLines($left_margin+50, $str_len * 7, "Net Payment");
$this->row = $center_y - 10 - 350;
$this->TextWrapLines($center_x+5, $str_len * 7, "In Words:");

//$this->row = $top_row - 372;
$this->row = $center_y - 10 - 376;
$this->TextWrapLines($left_margin+20, $str_len * 7, "Signature of Worker");

$this->row = $center_y - 10 - 376;
$this->TextWrapLines($center_x+15, $str_len * 7, "Checked By");



$this->fontSize = $currentfontsize;


?>
