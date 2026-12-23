<?php
/**********************************************************************
16092019::Feature#101::v3 Enhancement - Packing & Stuffing
16112019::Bug #128-SKU width not sufficient in stuffing order printout 
16112019::Bug #128-Hide amount and rate columns if value is zero.
16112019::Bug #128-Show comment column in order printout.
 ***********************************************************************/


$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");
include_once($path_to_root . "/hrm/employee_db.inc");

include_once($path_to_root . "/admin/db/workflow_db.inc");

include_once($path_to_root . "/purchasing/includes/po_class.inc");

//----------------------------------------------------------------------------------------------------

print_po();

//----------------------------------------------------------------------------------------------------
function get_stuffing_order_headers($order_no)
{
    $sql = "SELECT ".TB_PREF."stuffing_order_header.*
				FROM ".TB_PREF."stuffing_order_header
				WHERE ".TB_PREF."stuffing_order_header.order_no = ".db_escape($order_no);
//         error_log("inside update_custom_stuffing_order():::::::::::::::::".$sql);
        $result = db_query($sql, "The order cannot be retrieved");
        return db_fetch($result);
}

//Comment::YIS::Modified::4122014::Added packages
    function get_stuffing_order_detail($order_no)
    {
        $sql = "SELECT id, stk_code, unit_price,
         sod.description,
        " . TB_PREF . "stock_category.description AS category_description,
        sod.quantity,soh.trans_type,
        sod.marks,
        sod.package_quantity,
        sod.so_slno ,
        sod.buyer_order_no,
       sod.quantity_stuffed,
        sod.package_quantity_stuffed,sod.remarks,
    		  " . TB_PREF . "stock_master.units,
    sod.packages,sod.so_id,so.reference,so.delivery_date,so.ord_date,
    " . TB_PREF . "stock_master.mb_flag," . TB_PREF . "stock_master.dimension_units,
    " . TB_PREF . "stock_master.unit_weight," . TB_PREF . "stock_master.item_size,
    " . TB_PREF . "stock_master.item_color," . TB_PREF . "stock_master.item_base
    	FROM " . TB_PREF . "stuffing_order_details sod, " . TB_PREF . "stock_master, " . TB_PREF . "stock_category,
    " . TB_PREF . "stuffing_order_header soh," . TB_PREF . "sales_orders so
    	WHERE sod.stk_code =
    " . TB_PREF . "stock_master.stock_id AND
     " . TB_PREF . "stock_category.category_id = " . TB_PREF . "stock_master.category_id
    AND sod.order_no =soh.order_no AND so.order_no = sod.order_no AND
         
     sod.order_no =" . db_escape($order_no) ."";
        
        $sql .= " ORDER BY sod.so_id, sod.description";
//         error_log(sprintf(_("YIS::rep411::get_stuffing_order_details()::SQL:: %s "), $sql));
    
    
    return db_query($sql, "Retreive order Line Items");
    }


function print_po()
{
    global $path_to_root, $show_po_item_codes;
    
    include_once($path_to_root . "/reporting/includes/pdf_report.inc");
    
    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $currency = $_POST['PARAM_2'];
    $email = $_POST['PARAM_3'];
    $comments = $_POST['PARAM_4'];
    $orientation = $_POST['PARAM_5'];
    
    if (!$from || !$to) return;
    
    $orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();
    
    //$cols = array(4, 60, 225, 300, 340, 385, 450, 515);
//     SI#,Item Description,Customer SKU,Qty/Pkg.,Unit,Pkg.Qty,Pkg.Unit,SO#,PO#,Price,Total);
    $cols = array(4, 20,210, 260, 300, 330, 360, 400,455,500,550,590);
    
    // $headers in doctext.inc
    $aligns = array('left',	'left',	'right', 'right', 'left', 'right', 'left', 'right', 'right', 'right', 'left');
    
    $params = array('comments' => $comments);
    
    $cur = get_company_Pref('curr_default');
    //HSN Size
    $hsnsize = get_company_pref('hsn_size');
    //Show HSN on sales reports
    $show_hsn = get_company_pref('show_purchase_hsn');
    $hsn = '';
    
    
    if ($email == 0)
        $rep = new FrontReport(_('STUFFING ORDER'), "PurchaseOrderBulk", user_pagesize(), 9, $orientation);
        if ($orientation == 'L')
            recalculate_cols($cols);
            
            for ($i = $from; $i <= $to; $i++)
            {
                $myrow = get_stuffing_order_headers($i);
//                 $cart = new cart();
//                 $cart->trans_type = ST_SALESORDER_STUFFING;
//                 $cart->order_no = $i;
//                 read_po($i, $cart);
//                 read_stuffing($i, $cart);
                
//                 $baccount = get_default_bank_account($cart->curr_code);
//                 $params['bankaccount'] = $baccount['id'];
                
                if ($email == 1)
                {
                    $rep = new FrontReport("", "", user_pagesize(), 9, $orientation);
                    $rep->title = _('STUFFING ORDER');
                    $rep->filename = "StuffingOrder" . $i . ".pdf";
                }
                $rep->SetHeaderType('Stuffing_Header_Detail');
                
                $rep->currency = $cur;
                $rep->Font();
                $rep->Info($params, $cols, null, $aligns);
                $contacts = get_supplier_contacts($myrow['supplier_id'], 'order');
                $rep->SetCommonData($myrow, null, $myrow, $baccount, ST_SALESORDER_STUFFING, $contacts);
                $rep->NewPage();
                
                $SubTotal = 0;
                $items = $prices = array();
                
                $current_category = "";
                
                $currentrow = 0;
                $nextrow = 0;
                $slno=0;
                $start = true;
                $stuffing_details = get_stuffing_order_detail($i);
                
                $total_quantity = 0;
                $total_packages = 0;
                $total_area = 0;
                
                $current_group = '';
                $current_so  = 0;
                while($myrow2 =db_fetch($stuffing_details)){
                    if ($current_group != $myrow2['so_id'].$myrow2 ['buyer_order_no']) {
                        $so_header = get_sales_order_header($myrow2['so_id'], ST_SALESORDER);
                        
                        $rep->NewLine(2);
                        
                        $rep->Font('bold');
                        //$rep->TextCol(1, 2, "ORDER# : " . $so_header['reference'] , - 2);
                        $order_string = "ORDER# : " . $so_header['reference'];
                        if ($myrow2 ['buyer_order_no'] != "")
                        {
                            $buyer_order_no = $myrow2 ['buyer_order_no'];
                            //$rep->TextCol(2, 8, "CUSTOMER PO# : " . $buyer_order_no , - 2);
                            $order_string .= "           " . "CUSTOMER PO# : " . $buyer_order_no;
                        }
                        $rep->TextCol(1, 4, $order_string , - 2);
                        $rep->Font();
                        $current_group = $myrow2['so_id'].$myrow2 ['buyer_order_no'];
                        $rep->NewLine();
                    }
//                     if ($rep->row - 200  < $rep->bottomMargin)
//                         $rep->NewPage();
                    
                    if ($rep->row < $rep->bottomMargin + (17 * $rep->lineHeight))
                        $rep->NewPage();
                    
                    $slno++;
                    
                    $rep->TextCol(0, 1, $slno);
                    //$rep->TextCol(1, 3, "  (" . $myrow2['stk_code'] . ") " . $myrow2['description']);
                    $rep->TextColLines(1, 7, "  (" . $myrow2['stk_code'] . ") " . $myrow2['description']);
//                     $rep->TextCol(2, 3,  $myrow2['marks']);

                    $item_info = get_item($myrow2['stk_code']);
                    $qty_string = "   " . $myrow2['quantity'] . "     " . $myrow2['units'];
                    $pkg_string = "@ " . $myrow2['package_quantity'] . "     " . $myrow2['packages'];
                    $size = $item_info['item_length'] . " x " . $item_info['item_width'] . " " . $item_info['dimension_units'];
                    $size_string = $item_info['item_size'];
                    
                    $total_quantity += $myrow2['package_quantity'] > 0 ? $myrow2['package_quantity'] * $myrow2['quantity'] : $myrow2['quantity'];
                    $total_packages += $myrow2['package_quantity'];
                    
                    $current_line_quantity = $myrow2['package_quantity'] > 0 ? $myrow2['package_quantity'] * $myrow2['quantity'] : $myrow2['quantity'];
                    $total_area += $current_line_quantity * $item_info['m_size'];
                    $m_units = $item_info['m_units'];
                    $package = $myrow2['packages'];
                    $unit = $myrow2['units'];
                    
                    if ($myrow2 ['marks'] != "") {
                        $commentList = preg_split ( "/\\r\\n|\\r|\\n/", $myrow2 ['marks'] );
                        foreach ( $commentList as $commentLine ) {
                            $commentLine = trim ( htmlspecialchars_decode ( $commentLine ) );
                            
                            $printval = explode(":", $commentLine);
                            switch (trim($printval[0])) {
                                case "Customer SKU":
                                    $sku = trim($printval[1]);
                            }
                        }
                    }
                    
                    
//                     $rep->AmountCol(3, 4, $myrow2['quantity'], $dec);
                    //$rep->TextCol(1, 2,  $qty_string . "     " . $size);
                    $rep->TextCol(1, 2,  $qty_string);
                    $rep->TextCol(2, 4,  $pkg_string);
                    
                    if (strlen($sku) > 0)
                        $rep->TextCol(4, 7,  "    (" . $sku . ")");
                    $rep->AmountCol(7, 8, $myrow2['quantity'] * $myrow2['package_quantity'], $dec);
                    
                    //$rep->TextCol(4, 5,  $myrow2['units']);
//                     $rep->AmountCol(5, 6, $myrow2['package_quantity'], $dec);
//                     $rep->TextCol(6, 7,  $myrow2['packages']);
//                     
//                     $rep->TextCol(2, 3,  $myrow2['buyer_order_no']);

                    if ($myrow2['unit_price'] != 0)
                    {
                        $rep->AmountCol(8, 9, $myrow2['unit_price'], $dec);
                        $Value = ($myrow2['package_quantity'] * $myrow2['quantity']  * $myrow2['unit_price']);
                        $rep->AmountCol(9, 10, $Value, $dec);
                    }
                    
                    $prices[] = $Value;
                    $service_item_code = get_company_pref('default_stuffing_item');
                    $items[] = $service_item_code;
                    
                    $SubTotal+=$Value;
                    if ($myrow2 ['remarks'] != "" && strlen($myrow2 ['remarks']) > 0)
                    {
                        $rep->NewLine();
                        $DisplayRemarks = $myrow2 ['remarks'];
                        $rep->TextCol(1, 3, "Remarks : " . $DisplayRemarks , - 2);
                    }
                    $rep->NewLine(1.5);
                }
                
                if ($rep->row < $rep->bottomMargin + (17 * $rep->lineHeight))
                    $rep->NewPage();
                    
//                 $rep->NewLine(3);
                $comments = get_comments(ST_SALESORDER_STUFFING, $i);
                while($comment =db_fetch($comments)){
                    $rep->TextColLines(1, 3, $comment['memo_'] , - 2);
                }
                
//                 $rep->row = $rep->bottomMargin + (17 * $rep->lineHeight);
                if ($rep->row < $rep->bottomMargin + (17 * $rep->lineHeight))
                    $rep->NewPage();
                    
                $rep->Font('bold');
                //Now print Total Quantity, Total Packages and Total Area
                $rep->TextCol(1, 2,  $total_packages . "     " . $package);
                $rep->TextCol(2, 4,  $total_quantity . "     " . $unit);
//                 if ($total_area > 0)
//                     $rep->TextCol(5, 7,  round($total_area, 2) . "     " . $m_units);
                $rep->NewLine();
                $rep->Font();
                
//                 $rep->Line($rep->row  - 4);
                // -----------------------------------------------------------------------
                if ($SubTotal > 0)
                {
                    $DisplaySubTot = formatInIndianStyle($SubTotal);
//                     $rep->row = $rep->bottomMargin + (22 * $rep->lineHeight);
                    $rep->row = $rep->bottomMargin + (16 * $rep->lineHeight);
                    $rep->TextCol(1, 8, _("                                        " . "Sub-total"), -2);
                    $rep->TextCol(9, 10,	$DisplaySubTot, -2);
                    $rep->NewLine();
                    
                    $supplier = get_supplier($myrow['supplier_id']);
                    $tax_items = get_tax_for_items($items, $prices, 0, $supplier['tax_group_id'], $supplier['tax_included'],  null);
                    
                    $first = true;
                    foreach($tax_items as $tax_item)
                    {
                        if ($tax_item['Value'] == 0)
                            continue;
                            //$DisplayTax = number_format2($tax_item['Value'], $dec);
                            $DisplayTax = formatInIndianStyle($tax_item['Value']);
                            
                            $tax_type_name = $tax_item['tax_type_name'];
                            
                            if ($cart->tax_included)
                            {
                                if (isset($alternative_tax_include_on_docs) && $alternative_tax_include_on_docs == 1)
                                {
                                    if ($first)
                                    {
                                        $rep->TextCol(1, 5, _("                                        Total Tax Excluded"), -2);
                                        //$rep->TextCol(6, 7,	number_format2($sign*$tax_item['net_amount'], $dec), -2);
                                        $rep->TextCol(9, 10,	formatInIndianStyle($sign*$tax_item['net_amount']), -2);
                                        $rep->NewLine();
                                    }
                                    $rep->TextCol(1, 5, "                                        " . $tax_type_name, -2);
                                    $rep->TextCol(9, 10,	$DisplayTax, -2);
                                    $first = false;
                                }
                                else
                                    $rep->TextCol(1, 5, _("Included") . " " . $tax_type_name . _("Amount") . ": " . $DisplayTax, -2);
                            }
                            else
                            {
                                $SubTotal += $tax_item['Value'];
                                $rep->TextCol(1, 5, "                                        " . $tax_type_name, -2);
                                $rep->TextCol(9, 10,	$DisplayTax, -2);
                            }
                            $rep->NewLine();
                    }
                }
                
//                 if ($myrow["service_charge"] > 0)
//                 {
//                     $rep->NewLine();
//                     $DisplayServiceCharge = price_format($cart->service_charge);
//                     $rep->TextCol(1, 5, _("                                        " . "Less Service Charge"), - 2);
//                     $rep->TextCol(6, 7,	$DisplayServiceCharge, -2);
//                 }
//                 if ($myrow["passing_charge"] > 0)
//                 {
//                     $rep->NewLine();
//                     $DisplayPassingCharge = price_format($cart->passing_charge);
//                     $rep->TextCol(1, 5, _("                                        " . "Less Landing/Passing Charge"), - 2);
//                     $rep->TextCol(6, 7,	$DisplayPassingCharge, -2);
//                 }
                
//                 $rep->NewLine();
                $DisplayTotal = formatInIndianStyle(round($SubTotal));
                
                if ($SubTotal > 0)
                {
                    $rep->Font('bold');
                    $rep->TextCol(1, 5, _("                                        " . "TOTAL PO Value"), - 2);
                    $rep->TextCol(9, 10,	$DisplayTotal, -2);
                    
                    $words = no_to_words(round($SubTotal  - $cart->service_charge - $cart->passing_charge));
                    if ($words != "")
                    {
                        $rep->NewLine(1);
                        //Remove the last &
                        if (substr(trim($words), -1) == "&")
                            $words = substr($words, 0, strlen(trim($words)) - 1);
                            $rep->TextColLines(0, 4, "In Words: " . $cart->curr_code . ":" . ucfirst($words) . "only", -2);
                    }
                }
                
                $rep->Font();
                if ($email == 1)
                {
                    //$myrow['DebtorName'] = $cart->supplier_name;
                    if ($cart->reference == "") $cart->reference = $cart->order_no;
                    $rep->End($email);
                }
            }
            if ($email == 0)
                $rep->End();
}

?>