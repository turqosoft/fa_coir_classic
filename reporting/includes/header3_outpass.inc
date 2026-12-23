<?php
/**********************************************************************
 Copyright (C) YIS.
 12082019::Feature#2::Material Tracking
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

$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight),$left_margin+10, $center_y+10+10);//Left vertical line report 1
//$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight),$left_margin+10, ($top_row-35)-(6 * $this->lineHeight));//Left vertical line report 1
//$this->LineTo($center_x, $top_row-200 ,$center_x, $center_y+10+25);//Center vertical line report 1
$this->LineTo($right_margin-10, ($top_row-35)-(6 * $this->lineHeight),$right_margin-10, $center_y+10+10);//Right vertical line report 1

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
//08072019::Feature#57::Purchase Return & Rejection Return
$this->TextWrapLines($center_x+130, $icol, "Order Type      : " . $this->formData['landing_type']);
$this->TextWrapLines($center_x+130, $icol, "From Location : " . $this->formData['loc_code']);


$this->row = $top_row - 30;
$this->Font();

//$this->TextWrapLines($center_x-50, $str_len * 7, "IN PASS");

$this->fontSize = 10;

$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+80, $str_len * 7, "Item");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+350, $str_len * 7, "Quantity");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+480, $str_len * 7, "Returnable");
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

$this->row = $top_row - 300;
$this->TextWrapLines($left_margin+20, $str_len * 40, "Memo: " . $this->formData['notes']);

$this->row = $top_row - 325;
//$this->TextWrapLines($left_margin+50, $str_len * 7, "Landing By:");
$this->TextWrapLines($left_margin+50, $str_len * 7, "Issued By:" . $delivered_by);


//Approved By
$approver  = get_approver(ST_ISSUEMATERIAL, $this->formData['trans_no']);
$this->row = $top_row - 325;
$user = get_user_by_login($approver);
$this->TextWrapLines($center_x+110, $str_len * 7, "Approved By:" . $user['real_name']);

$this->row = $top_row - 355;
$this->TextWrapLines($center_x+180, $str_len * 7, "Signature");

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
//08072019::Feature#57::Purchase Return & Rejection Return
$this->TextWrapLines($center_x+130, $icol, "Order Type      : " . $this->formData['landing_type']);
$this->TextWrapLines($center_x+130, $icol, "From Location : " . $this->formData['loc_code']);

$this->Font();
$this->fontSize = 10;

$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+80, $str_len * 7, "Item");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+350, $str_len * 7, "Quantity");
$this->row = $top_row - 120;
$this->TextWrapLines($left_margin+480, $str_len * 7, "Returnable");

$created_by = $this->formData['created_by'];
$delivered_by = '';
if ($created_by != 0)
{
    $user = get_user($this->formData['created_by']);
    $delivered_by = $user['real_name'];
}

$this->row = $top_row - 300;
$this->TextWrapLines($left_margin+20, $str_len * 40, "Memo: " . $this->formData['notes']);

$this->row = $top_row - 325;
//$this->TextWrapLines($left_margin+50, $str_len * 7, "Landing By:");
$this->TextWrapLines($left_margin+50, $str_len * 7, "Issued By:" . $delivered_by);

//Approved By
$approver  = get_approver(ST_ISSUEMATERIAL, $this->formData['trans_no']);
$this->row = $top_row - 325;
$user = get_user_by_login($approver);
$this->TextWrapLines($center_x+110, $str_len * 7, "Approved By:" . $user['real_name']);


$this->row = $top_row - 355;
$this->TextWrapLines($center_x+180, $str_len * 7, "Signature");


$this->fontSize = $currentfontsize;
?>
