<?php
/**********************************************************************
    Copyright (C) YIS.
    YIS::Added::07112017::Ticket#467: Format In-pass & Out-pass per format provided.
    18122017::Ticket#496: Service order delivery report - Out Pass - Print duplicate copy in bottom half
    26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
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

//Vertical Lines
$this->LineTo($left_margin, $top_row ,$left_margin, $center_y+10);//Left Report 1 border
$this->LineTo($right_margin, $top_row ,$right_margin, $center_y+10);//Right Report 1 border

//New report lines
$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(6 * $this->lineHeight));
$this->LineTo($left_margin+10, $top_row-125 ,$right_margin-10, $top_row-125);
$this->LineTo($left_margin+10, $center_y+10+10 ,$right_margin-10, $center_y+10+10);

//Employee & salary information box
//$this->LineTo($left_margin+10, $top_row-35 ,$right_margin-10, $top_row-35);//Top horizontal line report 1
//$this->LineTo($left_margin+10, $center_y+10+10 ,$right_margin-10, $center_y+10+10);//Bottom horizontal line report 1
//$this->LineTo($left_margin+10, $top_row-200 ,$right_margin-10, $top_row-200);//Center horizontal line report 1

$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight),$left_margin+10, $center_y+10+10);//Left vertical line report 1
//$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight),$left_margin+10, ($top_row-35)-(6 * $this->lineHeight));//Left vertical line report 1
//$this->LineTo($center_x, $top_row-200 ,$center_x, $center_y+10+25);//Center vertical line report 1
$this->LineTo($right_margin-10, ($top_row-35)-(6 * $this->lineHeight),$right_margin-10, $center_y+10+10);//Right vertical line report 1

//$this->LineTo($left_margin+10, $center_y+10+25 ,$right_margin-10, $center_y+10+25);//Bottom horizontal line 2 report 1


//Horizontal data lines
// $this->LineTo($left_margin+10, ($top_row-35)-(1.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(1.5 * $this->lineHeight));//line 1 report 1
// $this->LineTo($left_margin+10, ($top_row-35)-(3 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(3 * $this->lineHeight));//line 2 report 1
// $this->LineTo($left_margin+10, ($top_row-35)-(4.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(4.5 * $this->lineHeight));//line 3 report 1
//$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(6 * $this->lineHeight));//line 4 report 1
//$this->LineTo($left_margin+10, ($top_row-35)-(7.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(7.5 * $this->lineHeight));//line 5 report 1
//$this->LineTo($left_margin+10, ($top_row-35)-(9 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(9 * $this->lineHeight));//line 6 report 1
//$this->LineTo($left_margin+10, ($top_row-35)-(10.5 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(10.5 * $this->lineHeight));//line 7 report 1
//$this->LineTo($left_margin+10, ($top_row-35)-(12 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(12 * $this->lineHeight));//line 8 report 1

//Horizontal & Vertical salary detail lines
//$this->LineTo($left_margin+10, $top_row-200-(1.5 * $this->lineHeight) ,$right_margin-10, $top_row-200-(1.5 * $this->lineHeight));//salary detail horizontal line report 1
// $this->LineTo($left_margin+210, $top_row-200 ,$left_margin+210, $center_y+10+25);//Part 1 divider 2 report 1
// $this->LineTo($center_x+210, $top_row-200 ,$center_x+210, $center_y+10+25+30);//Part 2 divider 2 report 1
// $this->LineTo($left_margin+10, $center_y+10+25+50 ,$right_margin-10, $center_y+10+25+50);
// $this->LineTo($left_margin+10, $center_y+10+25+30 ,$right_margin-10, $center_y+10+25+30);

/*
 * Print company name
 */
$currentfontsize = $this->fontSize;
//$this->fontSize = 14;
$this->fontSize = 12;
$this->Font('bold');

$this->row = $top_row+4;
$this->TextWrapLines($center_x-40, $str_len * 7, $this->title);


//Report 1
$str_len = strlen($this->company['coy_name']);
$this->row = $top_row - 15;
$this->TextWrapLines($ccol+25, $icol, $this->company['coy_name']);

$this->fontSize = $currentfontsize;
$this->Font();
$this->TextWrapLines($ccol+25, $icol, $this->company['postal_address']);
if (@$this->company['phone'])
{
    $this->Text($ccol+25, _("Phone:"), $c2col);
    $this->Text($c2col+70, $this->company['phone'], $mcol);
    $this->NewLine();
}
if (@$this->company['email'])
{
    $this->Text($ccol+25, _("Email:"), $c2col);
    
    $url = "mailto:" . $this->company['email'];
    $this->SetTextColor(0, 0, 255);
    $this->Text($c2col+70, $this->company['email'], $mcol);
    $this->SetTextColor(0, 0, 0);
    $this->NewLine();
}
if (@$this->company['gst_no'])
{
    $this->Font('bold');
    $this->Text($ccol+25, _("GSTIN:"), $c2col);
    $this->Text($c2col+70, $this->company['gst_no'], $mcol);
    $this->NewLine();
    $this->Font();
}

$this->row = $top_row - 15;

$mainfontsize = $this->fontSize;

//Supplier
$currentfontsize=$this->fontSize;
$this->fontSize = 12;
$this->Font('bold');
$this->TextWrapLines($center_x-25, $icol, "Supplier");
$this->fontSize = $currentfontsize;
$this->Font();
$this->TextWrapLines($center_x-25, $icol, "(".$this->formData['supplier_id'].") ".$this->formData['supp_name']);
$supplier_address = get_supplier($this->formData['supplier_id']);
$this->TextWrapLines($center_x-25, $icol, $supplier_address['address']);


$this->row = $top_row - 15;
//Document information
$this->TextWrapLines($center_x+130, $icol, $this->formData['document_name'] . $this->formData['document_number']);
$this->TextWrapLines($center_x+130, $icol, "Date                : " . sql2date($this->formData['document_date']));
$this->TextWrapLines($center_x+130, $icol, "Order Ref#      : " . $this->formData['reference']);
$this->TextWrapLines($center_x+130, $icol, "Sales Order     : " . $this->formData['debtor_ref']);
$this->TextWrapLines($center_x+130, $icol, "Location           : " . $this->formData['location_name']);


$this->row = $top_row - 30;
$this->Font();

//$this->TextWrapLines($center_x-50, $str_len * 7, "IN PASS");

$this->fontSize = 10;

$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+80, $str_len * 7, "Item");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+350, $str_len * 7, "Quantity");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+480, $str_len * 7, "Weight(Kg)");
// $this->row = $top_row - 120;
// $this->TextWrapLines($left_margin+460, $str_len * 7, "Rate");
// $this->row = $top_row - 120;
// $this->TextWrapLines($left_margin+520, $str_len * 7, "Total");

$created_by = $this->formData['created_by'];
$delivered_by = '';
if ($created_by != 0)
{
    $user = get_user($this->formData['created_by']);
    $delivered_by = $user['real_name'];
}

$this->row = $top_row - 340;
$this->TextWrapLines($left_margin+20, $str_len * 40, "Memo: " . $this->formData['notes']);

$this->row = $top_row - 365;
//$this->TextWrapLines($left_margin+50, $str_len * 7, "Landing By:");
$this->TextWrapLines($left_margin+50, $str_len * 7, "Issued By:" . $delivered_by);

$this->row = $top_row - 365;
$approver = get_approver(ST_DELIVER, $this->formData['id']);
$user_details = get_user_by_login($approver);
$this->TextWrapLines($center_x+130, $str_len * 7, "Approved By:" . $user_details["real_name"]);

$this->row = $top_row - 320;
$this->TextWrapLines($center_x+180, $str_len * 7, "Signature");


// $this->row = $top_row - 365;
// $this->TextWrapLines($center_x+180, $str_len * 7, "Signature");

//18122017::Ticket#496: Service order delivery report - Out Pass - Print duplicate copy in bottom half
$this->row = $center_y+20;
$top_row = $center_y-15;
$bottom_row = $this->bottomMargin;

$left_margin = $this->leftMargin - 25;
$right_margin = $this->pageWidth - $this->rightMargin - 8;
// $center_y = round($this->pageHeight / 2);
// $center_x = round($this->pageWidth / 2);
//$center_y = $this->pageHeight;
//$center_x = $this->pageWidth;

//Horizontal lines
$this->LineTo($left_margin, $top_row ,$right_margin, $top_row);//Top Report 2 border
$this->LineTo($left_margin, $bottom_row,$right_margin, $bottom_row);//Bottom Report 2 border
//Vertical Lines
$this->LineTo($left_margin, $top_row ,$left_margin, $bottom_row);
$this->LineTo($right_margin, $top_row,$right_margin, $bottom_row);
//Interior report lines
$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(6 * $this->lineHeight));
$this->LineTo($left_margin+10, $top_row-125 ,$right_margin-10, $top_row-125);
$this->LineTo($left_margin+10, $bottom_row+10 ,$right_margin-10, $bottom_row+10);
//Interior vertical lines
$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight),$left_margin+10, $bottom_row+10);
$this->LineTo($right_margin-10, ($top_row-35)-(6 * $this->lineHeight),$right_margin-10, $bottom_row+10);

/*
 * Print company name
 */
$currentfontsize = $this->fontSize;
$this->fontSize = 12;
$this->Font('bold');

$this->row = $center_y-12;
$this->TextWrapLines($center_x-40, $str_len * 7, $this->title);


//Report 2
$str_len = strlen($this->company['coy_name']);
$this->row = $center_y- 30;
$this->TextWrapLines($ccol+25, $icol, $this->company['coy_name']);

$this->fontSize = $currentfontsize;
$this->Font();
$this->TextWrapLines($ccol+25, $icol, $this->company['postal_address']);
if (@$this->company['phone'])
{
    $this->Text($ccol+25, _("Phone:"), $c2col);
    $this->Text($c2col+70, $this->company['phone'], $mcol);
    $this->NewLine();
}
if (@$this->company['email'])
{
    $this->Text($ccol+25, _("Email:"), $c2col);
    
    $url = "mailto:" . $this->company['email'];
    $this->SetTextColor(0, 0, 255);
    $this->Text($c2col+70, $this->company['email'], $mcol);
    $this->SetTextColor(0, 0, 0);
    $this->NewLine();
}
if (@$this->company['gst_no'])
{
    $this->Font('bold');
    $this->Text($ccol+25, _("GSTIN:"), $c2col);
    $this->Text($c2col+70, $this->company['gst_no'], $mcol);
    $this->NewLine();
    $this->Font();
}

//$this->row = $top_row - 15;
$this->row = $center_y- 30;

//Supplier
$currentfontsize=$mainfontsize;
$this->fontSize = 12;
$this->Font('bold');
$this->TextWrapLines($center_x-25, $icol, "Supplier");
$this->fontSize = $currentfontsize;
$this->Font();
$this->TextWrapLines($center_x-25, $icol, "(".$this->formData['supplier_id'].") ".$this->formData['supp_name']);
$supplier_address = get_supplier($this->formData['supplier_id']);
$this->TextWrapLines($center_x-25, $icol, $supplier_address['address']);

$this->row = $center_y- 30;
//Document information
$this->TextWrapLines($center_x+130, $icol, $this->formData['document_name'] . $this->formData['document_number']);
$this->TextWrapLines($center_x+130, $icol, "Date                : " . sql2date($this->formData['document_date']));
$this->TextWrapLines($center_x+130, $icol, "Order Ref#      : " . $this->formData['reference']);
$this->TextWrapLines($center_x+130, $icol, "Sales Order     : " . $this->formData['debtor_ref']);
$this->TextWrapLines($center_x+130, $icol, "Location           : " . $this->formData['location_name']);

$this->Font();
$this->fontSize = 10;

$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+80, $str_len * 7, "Item");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+350, $str_len * 7, "Quantity");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+480, $str_len * 7, "Weight(Kg)");
// $this->row = $top_row - 120;
// $this->TextWrapLines($left_margin+460, $str_len * 7, "Rate");
// $this->row = $top_row - 120;
// $this->TextWrapLines($left_margin+520, $str_len * 7, "Total");

$created_by = $this->formData['created_by'];
$delivered_by = '';
if ($created_by != 0)
{
    $user = get_user($this->formData['created_by']);
    $delivered_by = $user['real_name'];
}

$this->row = $top_row - 340;
$this->TextWrapLines($left_margin+20, $str_len * 40, "Memo: " . $this->formData['notes']);

$this->row = $top_row - 365;
//$this->TextWrapLines($left_margin+50, $str_len * 7, "Landing By:");
$this->TextWrapLines($left_margin+50, $str_len * 7, "Issued By:" . $delivered_by);
$this->row = $top_row - 365;
$this->TextWrapLines($center_x+130, $str_len * 7, "Approved By:" . $user_details["real_name"]);

$this->row = $top_row - 320;
$this->TextWrapLines($center_x+180, $str_len * 7, "Signature");


$this->fontSize = $currentfontsize;
?>
