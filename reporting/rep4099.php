<?php
/*
 * 15102018::Ticket#867: New report - Outstanding payment report for service orders v2 - NEW
 * 05112019::Feature#120-v3 Enhancement - Show GST according to availability in SO Settlement report
 * 18042020::Feature #241 - Phase 3 - [7]Wastage should be a setting
 */

$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ?
	'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';

$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once($path_to_root . "/taxes/tax_calc.inc");
include_once($path_to_root . "/hrm/employee_db.inc");
include_once($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");


//Added
include_once($path_to_root . "/manufacturing/includes/db/so_grn_db.inc");
include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/purchasing/includes/db/supp_trans_db.inc");

//----------------------------------------------------------------------------------------------------

print_supplier_stock();

// function get_so_details($order_no)
// {
//     $sql = "SELECT ".TB_PREF."service_order_details.*, units, packages, item_size, item_color, item_base, ".TB_PREF."stock_category.description AS category_description
// 		FROM ".TB_PREF."stock_category, ".TB_PREF."service_order_details
// 		LEFT JOIN ".TB_PREF."stock_master
// 		ON ".TB_PREF."service_order_details.item_code=".TB_PREF."stock_master.stock_id
// 		WHERE order_no =".db_escape($order_no). " and ".TB_PREF."stock_category.category_id=".TB_PREF."stock_master.category_id";
//     $sql .= " ORDER BY so_detail_item";
//     //error_log(sprintf(_("YIS::rep410.php::get_so_details()::SQL#***:: %s "), $sql));
//     return db_query($sql, "Retreive order Line Items");
// }


function get_so_grn_details_for_reporting ($service_orders)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,
            receipt.id as receipt_no, receipt.advance,
            receipt.reference as receipt_ref, receipt.delivery_date, location.location_name, supplier.supp_name, supplier.supplier_id, supplier.gst_no,
            receipt.delivery_notes
        FROM " . TB_PREF ."so_grn_batch as receipt";
    $sql .= " LEFT JOIN " . TB_PREF ."service_orders sorder ON sorder.order_no = receipt.service_order_no";
    $sql .= " LEFT JOIN " . TB_PREF ."suppliers as supplier ON sorder.supplier_id = supplier.supplier_id";
    $sql .= " LEFT JOIN " . TB_PREF ."locations as location ON location.loc_code = receipt.loc_code";
    $sql .= " WHERE 1=1";
    
    $sql .= " AND receipt.service_order_no IN (" . $service_orders . ") ";
    
//     if (isset($supplier_id) && $supplier_id != ALL_TEXT)
//     {
//         $sql .= " AND sorder.supplier_id=" . db_escape($supplier_id) . " ";
//     }
    
//     $data_after = date2sql($date_from);
//     $date_before = date2sql($date_to);
    
// //     $sql .= " AND receipt.delivery_date >= '$data_after'";
// //     $sql .= " AND receipt.delivery_date <= '$date_before'";
//     $sql .= " AND sorder.ord_date >= '$data_after'";
//     $sql .= " AND sorder.ord_date <= '$date_before'";
    
    $sql .= " ORDER BY supplier.supplier_id, sorder.order_no ASC";
    
//     error_log(sprintf(_("YIS::rep4099.php::get_so_grn_details_for_reporting()::SQL#***:: %s "), $sql));
    return db_query($sql, "Could not get payment details");
}

function sub_total($row)
{
    $service_order = new service_order;
    read_so_grn($row["receipt_no"], $service_order);
    
    $total = 0;
    foreach ($service_order->line_items as $stock_item)
    {
        $item_info = get_item($stock_item->stock_id);
        $quantity = $stock_item->qty_received;
        $item_info_size = $item_info['m_size'] * $quantity;
        
        $line_total = $item_info_size * $stock_item->price;
        $total += $line_total;
    }
    return round2($total, user_price_dec());
}

function tax($row)
{
    $service_order = new service_order;
    read_so_grn($row["receipt_no"], $service_order);
    
    $total = 0;
//     foreach ($service_order->line_items as $stock_item)
//     {
//         $item_info = get_item($stock_item->stock_id);
//         $quantity = $stock_item->qty_received;
//         $item_info_size = $item_info['m_size'] * $quantity;
        
//         $line_total = $item_info_size * $stock_item->price;
//         $total += $line_total;
//     }
    $taxes = $service_order->get_taxes(null, true);
    foreach ($taxes as $taxitem)
    {
        if ($taxitem['Value'] != 0) {
            if (!$tax_included)
            {
                $total +=  round2($taxitem['Value'], user_price_dec());
            }
        }
    }
    
    return round2($total, user_price_dec());
    //return round($total);
}

function total($row)
{
    $service_order = new service_order;
    read_so_grn($row["receipt_no"], $service_order);
    
    $total = 0;
    foreach ($service_order->line_items as $stock_item)
    {
        $item_info = get_item($stock_item->stock_id);
        $quantity = $stock_item->qty_received;
        $item_info_size = $item_info['m_size'] * $quantity;
        
        $line_total = $item_info_size * $stock_item->price;
        $total += $line_total;
    }
    $taxes = $service_order->get_taxes(null, true);
    foreach ($taxes as $taxitem)
    {
        if ($taxitem['Value'] != 0) {
            if (!$tax_included)
            {
                //$total +=  round2($taxitem['Value'], user_price_dec());
                $total +=  $taxitem['Value'];
            }
        }
    }
    return $total;
    //return round2($total, user_price_dec());
    //return round($total);
}
function paid($trans_no)
{
    if ($trans_no != 0)
    {
        $trans = get_supp_trans($trans_no, ST_SUPPAYMENT);
        return abs($trans['Total']);
    } else {
        return "";
    }
}


//----------------------------------------------------------------------------------------------------
function print_supplier_stock()
{
    global $path_to_root;
    
    $order_info = $_POST['PARAM_0'];//Only this value is passed with comma delimits
    $end_date = $_POST['PARAM_1'];
    $fromsupp = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $destination = $_POST['PARAM_4'];
    $orientation = 'P';
    
    if ($destination)
        include_once ($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once ($path_to_root . "/reporting/includes/pdf_report.inc");
    
    $orientation = ($orientation ? 'L' : 'P');
    if ($fromsupp == ALL_TEXT)
        $from = _('All');
    else
        $from = get_supplier_name($fromsupp);
    
    $dec = user_price_dec();
    
    $default_wastage = get_company_pref('default_wastage');
    if (strlen($default_wastage) == 0) $default_wastage = 0;
    else $default_wastage = trim($default_wastage);
    
    
//     $cols = array(
//             0,
//             40,
//             100,
//             150,
//             210,//Date
//             290,//Location
//             350,//Total
//             410,//Paid
//             480,//Balance
//             550
//     );
    $cols = array(
            0,
            20,//Sl#
            80,//Job Ref.
            130,//Issue(KG)
            180,//Piece Wt.(Inc.5%)
            210,//Difference
            260,//Short/Excess
            300,//Sub-Total
            350,//Tax
            410,//Net
            480,//Advance
            550//Balance
    );
    
    $headers = array(
            _('  Sl#'),
            _('Job Ref.'),
            _('Issue(KG)'),
            _('Piece Wt.(+' . $default_wastage . '%)'),
            _('Difference'),
            _('    Short/Excess'),
            _('Amt. Before GST'),
            _('GST          '),
            _('Amt. After GST'),
            _('Advance     '),
            _('Balance Payable')
    );
    
    $aligns = array(
            'left',//Sl#
            'left',//Job Ref.
            'right',//Issue(KG)
            'right',//Piece Wt.(Inc.5%)
            'right',//Difference
            'left',//Short/Excess
            'right',//Sub-Total
            'right',//Tax
            'right',//Net
            'right',//Advance
            'right'//Balance
    );
//     $params = array(
//             0 => $comments,
//             1 => array(
//                     'text' => _('Duration'),
//                     'from' => $start_date,
//                     'to' => $end_date
//             ),
//             2 => array(
//                     'text' => _('Supplier'),
//                     'from' => $from,
//                     'to' => ''
//             )
//     );
    
    $rep = new FrontReport(_('Service Order Settlement'), "ServiceOrderDetail", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $upper = $rep->row - 2 * $rep->lineHeight;
    $lower = $rep->bottomMargin + 1 * $rep->lineHeight;
    $top_y = $upper;
    $bottom_y = $rep->bottomMargin;
    $center = ($rep->pageWidth - $rep->rightMargin - $rep->leftMargin) / 2;
    $ycenterstop = $upper - 21.5 * $rep->lineHeight;
    $yiline4 = $upper + 5 * $rep->lineHeight;
    
    //Vertical Lines
    $rep->LineTo($rep->leftMargin, $yiline4 ,$rep->leftMargin, $bottom_y);
    $rep->LineTo($center-210, $yiline4 ,$center-210, $bottom_y+240);
    $rep->LineTo($center-160, $yiline4 ,$center-160, $bottom_y+240);
    $rep->LineTo($center-94, $yiline4 ,$center-94, $bottom_y+240);
    $rep->LineTo($center-45, $yiline4 ,$center-45, $bottom_y+240);
    $rep->LineTo($center+15, $yiline4 ,$center+15, $bottom_y+240);//Short/Excess
    $rep->LineTo($center+80, $yiline4 ,$center+80, $bottom_y+240);//Sub-total
    $rep->LineTo($center+145, $yiline4 ,$center+145, $bottom_y);//Tax
    $rep->LineTo($center+230, $yiline4 ,$center+230, $bottom_y);
    $rep->LineTo($center+330, $yiline4 ,$center+330, $bottom_y);
    $rep->LineTo($rep->pageWidth - $rep->rightMargin, $yiline4 ,$rep->pageWidth - $rep->rightMargin, $bottom_y);
    
    
    $rep->LineTo($rep->leftMargin, $bottom_y+240 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+240);
    $rep->LineTo($rep->leftMargin, $bottom_y+210 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+210);
    $rep->LineTo($rep->leftMargin, $bottom_y+180 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+180);
    $rep->LineTo($rep->leftMargin, $bottom_y+150 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+150);
    $rep->LineTo($rep->leftMargin, $bottom_y+120 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+120);
    $rep->LineTo($rep->leftMargin, $bottom_y+90 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+90);
    $rep->LineTo($rep->leftMargin, $bottom_y+60 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+60);
    $rep->LineTo($rep->leftMargin, $bottom_y+30 ,$rep->pageWidth - $rep->rightMargin, $bottom_y+30);
    $rep->LineTo($rep->leftMargin, $bottom_y ,$rep->pageWidth - $rep->rightMargin, $bottom_y);//Last horizontal line
    
    $payment_details = get_so_grn_details_for_reporting($order_info);
    $num_rows = db_num_rows($payment_details);
    
    $current_supplier = 0;
    $dec2 = 2;
    
    $ord_total = 0;
    $paid = 0;
    $balance = 0;
    
    $current_order = 0;
    $current_order_ref = '';
    $current_subtotal = 0;
    $current_tax = 0;
    $current_order_total = 0;
    $current_order_paid = 0;
    $current_order_balance = 0;
    
    $current_issue_total = 0;
    $current_receive_total = 0;
    
    $total_returned = 0;
    
    $issue_total = 0;
    $receive_total = 0;
    $order_total = 0;
    $subtotal_total = 0;
    $tax_total = 0;
    $advance_total = 0;
    $rep->fontSize +=1 ;
    
    $slno = 0;
    
//     while ($myrow = db_fetch($payment_details))
//     {}
    $row_count = 0;
    do {
        if ($myrow['order_no'] > 0)
        {
            if ($current_supplier != $myrow['supplier_id'])
            {
                $rep->TextCol(0,3, "  SUPPLIER: " . $myrow['supp_name']);
                $rep->TextCol(4,5, "DATE: ");
                $rep->TextCol(5,6, "     " .new_doc_date());
                $rep->NewLine(1.5);
                $current_supplier = $myrow['supplier_id'];
            }
            //$current_supplier = $myrow['supplier_id'];
            if ($current_order == 0 || $current_order != $myrow['order_no'])
            {
                if ($current_order != 0)
                {
                    $rep->TextCol(0,1, "  " . $slno);
                    $rep->TextCol(1,2, $current_order_ref);
                    //Get the quantity of materials issues against this order
                    $current_issue_total = 0;
                    $issued_items = get_service_order_delivery_items($current_order);
                    if (db_num_rows($issued_items) > 0)
                    {
                        while ($issue_row = db_fetch($issued_items))
                        {
                            if ($issue_row['qty_delivered'] > 0)
                                $current_issue_total += $issue_row['qty_delivered'];
                            else 
                                $total_returned += abs($issue_row['qty_delivered']);
                        }
                    }
                    $rep->AmountCol(2, 3, $current_issue_total, $dec2);
                    $issue_total += $current_issue_total;
                    
                    //Get the quantity of materials received against this order (including 5% wastage)
                    $current_receive_total = 0;
                    $received_items = get_so_grn_details($current_order);
                    if (db_num_rows($received_items) > 0)
                    {
                        while ($receive_row = db_fetch($received_items))
                        {
                            $current_receive_total += $receive_row['unit_weight_received'];
                        }
                    }
                    
//                     $current_receive_total += $current_receive_total * .05;//Add 5% wastage for printing
                    //18042020::Feature #241 - Phase 3 - [7]Wastage should be a setting
                    //$current_receive_total += $current_receive_total * .03;//Add 3% wastage for printing 11th March, 2020
                    $current_receive_total += $current_receive_total * .01 * $default_wastage;
                    
                    $rep->AmountCol(3, 4, $current_receive_total, $dec2);
                    $receive_total += $current_receive_total;
                    
                    $rep->AmountCol(4, 5, $current_receive_total - $current_issue_total, $dec2);
                    if ($current_receive_total - $current_issue_total > 0)
                        $rep->TextCol(5, 6, _("     Excess"));
                    else 
                        if ($current_receive_total - $current_issue_total < 0)
                            $rep->TextCol(5, 6, _("     Short"));
                        else
                            $rep->TextCol(5, 6, _("     NA"));
                                    
                    //Get the order value for this order
                    $rep->AmountCol(6, 7, round($current_subtotal), $dec2);
                    $rep->AmountCol(7, 8, round($current_tax), $dec2);
                    
                    $rep->AmountCol(8, 9, round($current_order_total), $dec2);
                    $rep->AmountCol(9, 10, round($current_order_paid), $dec2);
                    $rep->AmountCol(10, 11, round($current_order_total - $current_order_paid), $dec2);
                    
                    $subtotal_total += round($current_subtotal);
                    $tax_total += round($current_tax);
                    $order_total += round($current_order_total);
                    $advance_total += round($current_order_paid);
                            
                    $rep->NewLine(2);
                }
                $slno++;
                $current_order = $myrow['order_no'];
                $current_order_ref = $myrow['reference'];
                $current_subtotal = 0;
                $current_tax = 0;
                $current_order_total = 0;
                $current_order_paid = 0;
            }
            $current_subtotal += sub_total($myrow);
            $current_tax += tax($myrow);
            $current_order_total += total($myrow);
            if ($myrow['advance'] > 0)
            {
                $current_order_paid += paid($myrow['advance']);
            }
        }
        $row_count++;
    } while ($myrow = db_fetch($payment_details));

    //For the last one
    $rep->TextCol(0,1, "  " . $slno);
    $rep->TextCol(1,2, $current_order_ref);
    //Get the quantity of materials issues against this order
    $current_issue_total = 0;
    $issued_items = get_service_order_delivery_items($current_order);
    if (db_num_rows($issued_items) > 0)
    {
        while ($issue_row = db_fetch($issued_items))
        {
            if ($issue_row['qty_delivered'] > 0)
                $current_issue_total += $issue_row['qty_delivered'];
            else 
                $total_returned += abs($issue_row['qty_delivered']);
        }
    }
    $rep->AmountCol(2, 3, $current_issue_total, $dec2);
    $issue_total += $current_issue_total;
    
    //Get the quantity of materials received against this order (including 5% wastage)
    $current_receive_total = 0;
    $received_items = get_so_grn_details($current_order);
    if (db_num_rows($received_items) > 0)
    {
        while ($receive_row = db_fetch($received_items))
        {
            $current_receive_total += $receive_row['unit_weight_received'];
        }
    }
    //18042020::Feature #241 - Phase 3 - [7]Wastage should be a setting
//     $current_receive_total += $current_receive_total * .05;//Add 5% wastage for printing
    $current_receive_total += $current_receive_total * .01 * $default_wastage;
//     $current_receive_total += $current_receive_total * .03;//Add 3% wastage for printing
    $rep->AmountCol(3, 4, $current_receive_total, $dec2);
    $receive_total += $current_receive_total;
    
    $rep->AmountCol(4, 5, $current_receive_total - $current_issue_total, $dec2);
    if ($current_receive_total - $current_issue_total > 0)
        $rep->TextCol(5, 6, _("     Excess"));
    else 
        if ($current_receive_total - $current_issue_total < 0)
            $rep->TextCol(5, 6, _("     Short"));
        else
            $rep->TextCol(5, 6, _("     NA"));
    
    $rep->AmountCol(6, 7, round($current_subtotal), $dec2);
    $rep->AmountCol(7, 8, round($current_tax), $dec2);
            
    $rep->AmountCol(8, 9, round($current_order_total), $dec2);
    $rep->AmountCol(9, 10, round($current_order_paid), $dec2);
    $rep->AmountCol(10, 11, round($current_order_total - $current_order_paid), $dec2);
    
     
    $subtotal_total += $current_subtotal;
    $tax_total += $current_tax;
    $order_total += $current_order_total;
    $advance_total += $current_order_paid;
    
    $rep->row = $bottom_y+220;
    //$rep->NewLine(17);
    
    $rep->Font('bold');
    $rep->TextCol(1,2, _("Total"));
    $rep->Font();
    
    $rep->AmountCol(2, 3, $issue_total, $dec2);
    $rep->AmountCol(3, 4, $receive_total, $dec2);
    
    $rep->AmountCol(4, 5, $receive_total - $issue_total, $dec2);
    if ($receive_total - $issue_total > 0)
        $rep->TextCol(5, 6, _("     Excess"));
    else 
        if ($receive_total - $issue_total < 0)
            $rep->TextCol(5, 6, _("     Short"));
        else
            $rep->TextCol(5, 6, _("     NA"));
        
            $rep->AmountCol(6, 7, round($subtotal_total), $dec2);
            $rep->AmountCol(7, 8, round($tax_total), $dec2);
    $rep->AmountCol(8, 9, round($order_total), $dec2);
    $rep->AmountCol(9, 10, round($advance_total), $dec2);
    $rep->AmountCol(10, 11, round($order_total - $advance_total), $dec2);
    $rep->NewLine(2.5);
    
    $rep->Font('bold');
    $rep->TextCol(2,4, _("Previous Settlement Details"));
    $rep->Font();
    
    $supplier = get_supplier($current_supplier);
    if ($supplier['gst_no'])
    {
        $rep->Font('bold');
        $rep->TextCol(7,8, _("Amount Before GST"));
        $rep->Font();
        
        $rep->AmountCol(8, 9, $subtotal_total, $dec2);
        $rep->NewLine(2.5);
        
        $rep->Font('bold');
        $rep->TextCol(6,8, _("CGST 2.5%"));
        $rep->Font();
        
        $rep->AmountCol(8, 9, $tax_total/2, $dec2);
        $rep->NewLine(2.5);
        
        $rep->Font('bold');
        $rep->TextCol(6,8, _("SGST 2.5%"));
        $rep->Font();
        
        $rep->AmountCol(8, 9, $tax_total/2, $dec2);
        $rep->NewLine(2.5);
    } else {
        $rep->NewLine(7.5);
    }
    
    $rep->Font('bold');
    $rep->TextCol(6,8, _("Balance Amount"));
    $rep->Font();
    
    //$rep->AmountCol(8, 9, round($order_total - $advance_total), $dec2);
    $rep->AmountCol(8, 9, $order_total - $advance_total, $dec2);
    $rep->NewLine(2.5);
    
    $rep->Font('bold');
    $rep->TextCol(2,4, _("Balance Returned"));
    $rep->Font();
    
    $rep->AmountCol(4, 5, $total_returned, $dec2);
    
    $rep->Font('bold');
    $rep->TextCol(6,8, _("Less TDS 1%"));
    $rep->Font();
    
    //$rep->AmountCol(8, 9, round(($order_total - $advance_total) * .01), $dec2);
    $rep->AmountCol(8, 9, $subtotal_total * .01, $dec2);
    $rep->NewLine(2.5);
    
    $rep->Font('bold');
    $rep->TextCol(2,4, _("Balance Jute To Return"));
    $rep->TextCol(6,8, _("Balance Amount Payable"));
    $rep->Font();
    $rep->AmountCol(8, 9, round(($order_total - $advance_total) - ($subtotal_total * .01)), $dec2);
    //$rep->AmountCol(8, 9, ($order_total - $advance_total) * .99, $dec2);
    $rep->NewLine(2.5);
    
    $rep->Font('bold');
    $rep->TextCol(1,4, _("Outstanding Amount:"));
    $rep->Font();
    
    $rep->End();
}
