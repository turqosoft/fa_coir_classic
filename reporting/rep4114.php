<?php
/*
 * 23102019::Feature#112::Service Order Receipts Excel Report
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

include_once($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once($path_to_root . "/includes/db/inventory_db.inc");
include_once($path_to_root . "/inventory/includes/db/items_db.inc");
include_once($path_to_root . "/manufacturing/includes/so_class.inc");
include_once($path_to_root . "/purchasing/includes/db/supp_trans_db.inc");



//----------------------------------------------------------------------------------------------------

print_receipt_summary();

//----------------------------------------------------------------------------------------------------
function get_receipts($start_date, $end_date, $fromsupp, $intolocation, $category)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,receipt.id as receipt_no, receipt.advance,
            receipt.reference as receipt_ref, receipt.delivery_date, location.location_name, supplier.supp_name, supplier.supplier_id,
            receipt.delivery_notes
        FROM " . TB_PREF ."so_grn_batch as receipt";
    $sql .= " LEFT JOIN " . TB_PREF ."service_orders sorder ON sorder.order_no = receipt.service_order_no";
    $sql .= " LEFT JOIN " . TB_PREF ."suppliers as supplier ON sorder.supplier_id = supplier.supplier_id";
    $sql .= " LEFT JOIN " . TB_PREF ."locations as location ON location.loc_code = receipt.loc_code";
   
    
    $sql .= " WHERE 1=1 ";
    
    $date_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND receipt.delivery_date >= '$date_after'";
    $sql .= " AND receipt.delivery_date <= '$date_before'";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND sorder.supplier_id = " . db_escape($fromsupp);
    }
    if ($intolocation != ALL_TEXT)
    {
        $sql .= " AND receipt.loc_code = " . db_escape($intolocation);
    }
    
    $sql .= " ORDER BY receipt.id DESC";
    
//     error_log(sprintf(_("YIS::rep4111.php::get_receipts()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "could not get receipt details");
    return $result;
    
}



function print_receipt_summary()
{
    global $path_to_root;
    
    $slno = 0;
    
    $start_date = $_POST['PARAM_0'];
    $end_date = $_POST['PARAM_1'];
    $fromsupp = $_POST['PARAM_2'];
    $intolocation = $_POST['PARAM_3'];
    $show_advance = $_POST['PARAM_4'];
    $comments = $_POST['PARAM_5'];
    $destination = $_POST['PARAM_6'];
    $orientation = 'L';
    
    if ($destination)
        include_once ($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once ($path_to_root . "/reporting/includes/pdf_report.inc");
    
    $orientation = ($orientation ? 'L' : 'P');
    if ($fromsupp == ALL_TEXT)
        $from = _('All');
    else
        $from = get_supplier_name($fromsupp);
    
     if ($intolocation == ALL_TEXT) 
     {
         $location = _('All');
     } else 
     {
         $location = get_location_name($intolocation);
     }
     
    $dec = user_price_dec();
    
//     $cols = array(
//             0,
//             10,//#
//             40,//Date
//             90,//Order
//             130,//Sales Order
//             240,//Supplier
//             260,//Receipt#
//             300,//Receipt Ref
//             340,//To Location
//             380,//Total
//             430,//Total Ex. Tax
//             450,//80%
//             485,//80%(Rounded)
//             505,//Notes 
//             530,//Total Paid
//             565//Supplier Payment#
//     );
    $cols = array(
        0,
        10,//#
        50,//Order
        90,//Sales Order
        130,//Project
        160,//Receipt#
        200,//Receipt Ref
        240,//Date
        340,//Supplier
        380,//To Location
        420,//Total
        460,//Total Ex. Tax
        500,//80%
        530,//80%(Rounded)
        550,//Notes
        580,//Total Paid
        600//Supplier Payment#
    );
    
//     $headers = array(
//             _('#'),
//             _('Date'),
//             _('SO Ref.'),
//             _('Sales Ref.'),
//             _('Supplier'),
//             _('Receipt#'),
//             _('Receipt Ref.'),
//             _('To Location'),
//             _('Total'),
//             _('Total Ex. Tax'),
//             _('80% '),
//             _(' 80%(Rounded)'),
//             _('Notes'),
//             _('Total Paid'),
//             _('Supp Payment#'),
//     );
    
    $headers = array(
        _('#'),
        _('SO Ref.'),
        _('Sales Ref.'),
        _('Project'),//project add
        _('Receipt#'),
        _('Receipt Ref.'),
        _('Date'),
        _('Supplier'),
        _('To Location'),
        _('Total'),
        _('Total Ex. Tax'),
        _('80% '),
        _(' 80%(Rounded)'),
        _('Notes'),
        _('Total Paid'),
        _('Supp Payment#'),
    );
    
    $aligns = array(
            'left',
            'left',
            'left',
            'left',
            'left',
            'left',
            'left',
            'left',
            'left',
            'right',
            'right',
            'right',
            'right',
            'left',
            'right',
            'right'
    );
    
    $params = array(
            0 => $comments,
            1 => array(
                    'text' => _('Duration'),
                    'from' => $start_date,
                    'to' => $end_date
            ),
            2 => array(
                    'text' => _('Supplier'),
                    'from' => $from,
                    'to' => ''
            ),
            3 => array(
                    'text' => _('Into Location'),
                    'from' => $location,
                    'to' => ''
            )
    );
    
    $rep = new FrontReport(_('Service Order Receipt '), "Receipt", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $res = get_receipts($start_date, $end_date, $fromsupp, $intolocation, $category);
    $dec2 = 2;
    
    
    While ($issues = db_fetch($res)) {
        //$dec2 = get_qty_dec($issues['item_code']);
        $slno++;
        $rep->NewLine();
        
        $current_font_size = $rep->fontSize;
        $rep->fontSize -= 1;
        $rep->fontSize = $current_font_size;
        
        //$rep->TextCol(0, 1, $slno);
        $rep->TextCol(0, 1, $issues['order_no']);
        $rep->TextCol(1, 2, $issues['reference']);
        if ($issues['sales_order'] > 0)
        {
            $so = get_sales_order_header($issues['sales_order'], ST_SALESORDER);
            $rep->TextCol(2, 3, $so['reference']);
        }
        
        if ($issues["dimension_id"] != 0)
        {
            $dimension_string = get_dimension_string($issues["dimension_id"]);
            if (!$dimension_string)
                $rep->TextCol(3, 4, _("NIL"));
            else
                $rep->TextCol(3, 4, $dimension_string);
        } else {
            $rep->TextCol(3, 4, _("NIL"));
        }
        
        $rep->TextCol(4, 5,$issues['receipt_no'] );
        $rep->TextCol(5, 6, $issues['receipt_ref']);
        $rep->TextCol(6, 7, sql2date($issues['delivery_date']));
        $rep->TextCol(7, 8, $issues['supp_name']);
        $rep->TextCol(8, 9, ' '.$issues['location_name']);
        
        //---Total---------------------------------------
        $service_order = new service_order;
        read_so_grn($issues["receipt_no"], $service_order);
        
        $total = 0;
        $total_extax = 0;
        foreach ($service_order->line_items as $stock_item)
        {
            $item_info = get_item($stock_item->stock_id);
            $quantity = $stock_item->qty_received;
            $item_info_size = $item_info['m_size'] * $quantity;
            
            $line_total = $item_info_size * $stock_item->price;
            $total += $line_total;
            $total_extax += $line_total;
        }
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
        
        $rep->TextCol(9, 10, round2($total, user_price_dec()));
        //-------Total Ex. Tax---------------------------------------------------
        $rep->TextCol(10, 11,  round2($total_extax, user_price_dec()));
        //---------80%-------------------------------------------------
        $rep->TextCol(11, 12, round($total_extax * .8));
        //--------80%(Rounded)-------------------------------------------------------------
        $reminder = ($total_extax *.8) % 100;
        if ($reminder > 50) {
            $rep->TextCol(12, 13, ceil($total_extax * .8 / 100) * 100);
        } else {
            $rep->TextCol(12, 13, floor($total_extax * .8 / 100) * 100);
        }
        //-------Notes-------------------------------------------------------------
        $rep->TextCol(13, 14, $issues['delivery_notes']);
        //-----Total Paid---------------------------------------------------------------
        
        if ($issues['advance'] != 0)
        {
            $trans = get_supp_trans($issues['advance'], ST_SUPPAYMENT);
            $rep->TextCol(14, 15, abs($trans['Total']));
        }else{
            $rep->TextCol(14, 15, '');
        }
        //------Supp Payment#--------------------------------------------------------------
        
        $rep->TextCol(15, 16, $issues['advance']);
        //--------------------------------------------------------------------
        
        $rep->NewLine(0, 1);
    }
    $rep->End();
}
