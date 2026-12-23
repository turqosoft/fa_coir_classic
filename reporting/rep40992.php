<?php
/*
 * 05052020::Feature #249 - Phase 3 - Service Order settlement report enhancements - NEW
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
    
    $settlement_id = $_POST['PARAM_0'];//Only this value is passed with comma delimits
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
    
    $dec2 = user_price_dec();
    
    $default_wastage = get_settlement_report_wastage($settlement_id);
    error_log("Default Wastage = " . $default_wastage);
    if (strlen($default_wastage) == 0) $default_wastage = 0;
    else $default_wastage = trim($default_wastage);
    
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
    
    $settlement_reports = get_settlement_report($settlement_id);
    
    //$dec2 = 2;
    
    $row_count = 0;
    while ($myrow = db_fetch($settlement_reports))
    {
        $rep->Font('bold');
        $rep->TextCol(0,3, "  SUPPLIER: " . get_supplier_name($myrow['supplier_id']));
        
        $rep->TextCol(4,5, "DATE: ");
        $rep->TextCol(5,6, "     " . sql2date($myrow['created_date']));
        $rep->NewLine(1.5);
        $rep->Font();
        
        $settlement_report_details = get_settlement_report_details($settlement_id);
        while ($myrow_detail = db_fetch($settlement_report_details)) {
            $rep->TextCol(0,1, "  " . $myrow_detail['slno']);
            $rep->TextCol(1,2, $myrow_detail['so_ref']);
            $rep->AmountCol(2, 3, $myrow_detail['issue_weight'], $dec2);
            $issue_total += $myrow_detail['issue_weight'];
            
            $rep->AmountCol(3, 4, $myrow_detail['piece_weight'], $dec2);
            $receive_total += $myrow_detail['piece_weight'];
            
            $rep->AmountCol(4, 5, $myrow_detail['piece_weight'] - $myrow_detail['issue_weight'], $dec2);
            if ($myrow_detail['piece_weight'] - $myrow_detail['issue_weight'] > 0)
                $rep->TextCol(5, 6, _("     Excess"));
            else if ($myrow_detail['piece_weight'] - $myrow_detail['issue_weight'] < 0)
                $rep->TextCol(5, 6, _("     Short"));
            else {
                $rep->TextCol(5, 6, _("     NA"));
            }
            $rep->AmountCol(6, 7, round($myrow_detail['amt_before_gst']), $dec2);
            $subtotal_total += $myrow_detail['amt_before_gst'];
            
            $rep->AmountCol(7, 8, round($myrow_detail['gst_amt']), $dec2);
            $tax_total += $myrow_detail['gst_amt'];
            
            $rep->AmountCol(8, 9, round($myrow_detail['amt_after_gst']), $dec2);
            $order_total += $myrow_detail['amt_after_gst'];
            
            $rep->AmountCol(9, 10, round($myrow_detail['advance']), $dec2);
            $advance_total += $myrow_detail['advance'];
            
            $rep->AmountCol(10, 11, round($myrow_detail['balance']), $dec2);
            $balance_total += $myrow_detail['balance'];
            
            $rep->NewLine(2);
            
        }
        
        $rep->row = $bottom_y+220;
        $rep->Font('bold');
        $rep->TextCol(1,2, _("Total"));
        $rep->Font();
        
        $rep->AmountCol(2, 3, $issue_total, $dec2);
        $rep->AmountCol(3, 4, $receive_total, $dec2);
        $rep->AmountCol(4, 5, $receive_total - $issue_total, $dec2);
        if ($receive_total - $issue_total > 0)
            $rep->TextCol(5, 6, _("     Excess"));
        else if ($receive_total - $issue_total < 0)
            $rep->TextCol(5, 6, _("     Short"));
        else
            $rep->TextCol(5, 6, _("     NA"));

        $rep->AmountCol(6, 7, round($subtotal_total), $dec2);
        $rep->AmountCol(7, 8, round($tax_total), $dec2);
        $rep->AmountCol(8, 9, round($order_total), $dec2);
        $rep->AmountCol(9, 10, round($advance_total), $dec2);
        $rep->AmountCol(10, 11, round($balance_total), $dec2);
        $rep->NewLine(2.5);
        
        $rep->Font('bold');
        $rep->TextCol(2,4, _("Previous Settlement Details"));
        $rep->Font();
        
        $supplier = get_supplier($myrow['supplier_id']);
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
        $rep->TextCol(2,4, _("Balance Jute to Return"));
        $rep->TextCol(6,8, _("Balance Amount Payable"));
        $rep->Font();
        $rep->AmountCol(8, 9, round(($order_total - $advance_total) - ($subtotal_total * .01)), $dec2);
        //$rep->AmountCol(8, 9, ($order_total - $advance_total) * .99, $dec2);
        $rep->NewLine(2.5);
        
        $rep->Font('bold');
        $rep->TextCol(1,4, _("Outstanding Amount:"));
        $rep->Font();
        
                        
    }
    $rep->End();
}
