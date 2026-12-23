<?php
/**********************************************************************
    23012020::Bug #181 - Inpass formatting issue if . number of rows does not fit on a single half sheet.
    29042020::Feature #244 - Phase 3 - Service Order Enhancements receipt enhancements - Print Approved By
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
$this->LineTo($left_margin, $bottom_row,$right_margin, $bottom_row);//Botom border horizontal

//Vertical Lines
$this->LineTo($left_margin, $top_row ,$left_margin, $bottom_row);//Left Report 1 border
$this->LineTo($right_margin, $top_row ,$right_margin, $bottom_row);//Right Report 1 border

//New report lines
$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight) ,$right_margin-10, ($top_row-35)-(6 * $this->lineHeight));
$this->LineTo($left_margin+10, $top_row-125 ,$right_margin-10, $top_row-125);

$this->LineTo($left_margin+10, ($top_row-35)-(6 * $this->lineHeight),$left_margin+10, $bottom_row+10);//Left vertical line inside border
$this->LineTo($right_margin-10, ($top_row-35)-(6 * $this->lineHeight),$right_margin-10, $bottom_row+10);//Right vertical line inside border
$this->LineTo($left_margin+10, $bottom_row+10 ,$right_margin-10, $bottom_row+10);//Bottom inside border


/*
 * Print company name
 */
$currentfontsize = $this->fontSize;
$this->fontSize = 14;
$this->Font('bold');

$this->row = $top_row+4;
$this->TextWrapLines($center_x-40, $str_len * 7, "IN PASS");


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

//Supplier
$currentfontsize=$this->fontSize;
$this->fontSize = 12;
$this->Font('bold');
$this->TextWrapLines($center_x-25, $icol, $Addr1['title']);
$this->fontSize = $currentfontsize;
$this->Font();
$this->TextWrapLines($center_x-25, $icol, "(".$this->formData['supplier_id'].") ".$Addr1['name']);
$supplier_address = get_supplier($this->formData['supplier_id']);
$this->TextWrapLines($center_x-25, $icol, $supplier_address['address']);

//If delivered by and supplier are not equal
if ($Addr2['name'] != $Addr1['name'])
{
    $currentfontsize=$this->fontSize;
    $this->fontSize = 12;
    $this->Font('bold');
    $this->TextWrapLines($center_x-25, $icol, $Addr2['title']);
    $this->fontSize = $currentfontsize;
    $this->Font();
    $this->TextWrapLines($center_x-25, $icol, $Addr2['name']);
}
$this->row = $top_row - 15;
//Document information
$this->TextWrapLines($center_x+130, $icol, $this->formData['document_name'] . " " . $this->formData['document_number']);
$this->TextWrapLines($center_x+130, $icol, "Date                : " . sql2date($this->formData['document_date']));
$this->TextWrapLines($center_x+130, $icol, "Order Type      : " . $this->formData['landing_type']);
$this->TextWrapLines($center_x+130, $icol, "Order Ref#      : " . $this->formData['reference']);
$this->TextWrapLines($center_x+130, $icol, "Sales Order     : " . $this->formData['debtor_ref']);
$this->TextWrapLines($center_x+130, $icol, "Location           : " . $this->formData['location_name']);


$this->row = $top_row - 30;
$this->Font();

//$this->TextWrapLines($center_x-50, $str_len * 7, "IN PASS");
$currentfontsize = $this->fontSize;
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
if ($this->formData['approved_by'] != 0)
{
    $user = get_user($this->formData['approved_by']);
    $approved_by = $user['real_name'];
}


$this->row = $bottom_row + 70;
$this->TextWrapLines($left_margin+20, $str_len * 40, "Memo: " . $this->formData['notes']);

$this->row = $bottom_row + 45;
// $this->TextWrapLines($left_margin+50, $str_len * 7, "Received By:" . $delivered_by);
$this->TextWrapLines($left_margin+50, $str_len * 20, "Received By:" . $delivered_by);
$this->TextWrapLines($left_margin+50, $str_len * 20, "Approved By:" . $approved_by);


$this->row = $bottom_row + 45;
$this->TextWrapLines($center_x+180, $str_len * 7, "Signature");



$this->fontSize = $currentfontsize;
