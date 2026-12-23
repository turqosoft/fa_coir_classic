<?php
/*
 * 15102018::Ticket#867: New report - Outstanding payment report for service orders v2 - NEW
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

function get_so_grn_details_for_reporting ($date_from, $date_to, $supplier_id=ALL_TEXT)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,
            receipt.id as receipt_no, receipt.advance,
            receipt.reference as receipt_ref, receipt.delivery_date, location.location_name, supplier.supp_name, supplier.supplier_id,
            receipt.delivery_notes
        FROM " . TB_PREF ."so_grn_batch as receipt";
    $sql .= " LEFT JOIN " . TB_PREF ."service_orders sorder ON sorder.order_no = receipt.service_order_no";
    $sql .= " LEFT JOIN " . TB_PREF ."suppliers as supplier ON sorder.supplier_id = supplier.supplier_id";
    $sql .= " LEFT JOIN " . TB_PREF ."locations as location ON location.loc_code = receipt.loc_code";
    $sql .= " WHERE 1=1";
    
    if (isset($supplier_id) && $supplier_id != ALL_TEXT)
    {
        $sql .= " AND sorder.supplier_id=" . db_escape($supplier_id) . " ";
    }
    
    $data_after = date2sql($date_from);
    $date_before = date2sql($date_to);
    
    $sql .= " AND receipt.delivery_date >= '$data_after'";
    $sql .= " AND receipt.delivery_date <= '$date_before'";
    
    $sql .= " ORDER BY receipt.id DESC";
    
    //error_log(sprintf(_("YIS::rep4097.php::get_so_grn_details_for_reporting()::SQL#***:: %s "), $sql));
    return db_query($sql, "Could not get payment details");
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
                $total +=  round2($taxitem['Value'], user_price_dec());
            }
        }
    }
    
    return round2($total, user_price_dec());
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
    
    $start_date = $_POST['PARAM_0'];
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
    
    $cols = array(
            0,
            40,
            100,
            150,
            210,//Date
            290,//Location
            350,//Total
            410,//Paid
            520//Balance
    );
    
    $headers = array(
            _('#'),
            _('SO Ref.'),
            _('Receipt'),
            _('Date'),
            _('Location'),
            _('Total'),
            _('Adv. Paid'),
            _('Balance')
    );
    
    $aligns = array(
            'left',
            'left',
            'left',
            'left',
            'left',
            'right',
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
            )
    );
    
    $rep = new FrontReport(_('Service Order Payments'), "ServiceOrderDetail", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $payment_details = get_so_grn_details_for_reporting($start_date, $end_date, $fromsupp);
    
    $current_supplier = 0;
    $dec2 = 2;
    $ord_total = 0;
    $paid = 0;
    $balance = 0;
    while ($myrow = db_fetch($payment_details))
    {
        if ($current_supplier == 0 || $current_supplier != $myrow['supplier_id'])
        {
            if ($current_supplier != 0)
            {
                $rep->TextCol(4,5, _("TOTAL : "));
                $rep->AmountCol(5, 6, $ord_total, $dec2);
                $rep->AmountCol(6, 7, $paid, $dec2);
                $rep->AmountCol(7, 8, $balance, $dec2);
                $rep->NewLine(2);
            }
            $rep->TextCol(0,4, "SUPPLIER: " . $myrow['supp_name']);
            $rep->NewLine(1.5);
            $current_supplier = $myrow['supplier_id'];
            
            $ord_total = 0;
            $paid = 0;
            $balance = 0;
        }
        $rep->TextCol(0,1, $myrow['order_no']);
        $rep->TextCol(1,2, $myrow['reference']);
        $rep->TextCol(2,3, $myrow['receipt_ref']);
        $rep->TextCol(3,4, sql2date($myrow['delivery_date']));
        $rep->TextCol(4,5, $myrow['location_name']);
        
        $line_order_total = $line_ord_paid = $line_ord_balance = 0;
        $line_order_total = total($myrow);
        $rep->AmountCol(5, 6, $line_order_total, $dec2);
        $ord_total += $line_order_total;
        
        $line_ord_paid = paid($myrow['advance']);
        $rep->AmountCol(6, 7, $line_ord_paid, $dec2);
        $paid += $line_ord_paid;
        
        $line_ord_balance = $line_order_total - $line_ord_paid;
        $rep->AmountCol(7, 8, $line_ord_balance, $dec2);
        $balance += $line_ord_balance;
        $rep->NewLine();
    }

    //For the last one
    $rep->NewLine(.5);
    $rep->TextCol(4,5, _("TOTAL : "));
    $rep->AmountCol(5, 6, $ord_total, $dec2);
    $rep->AmountCol(6, 7, $paid, $dec2);
    $rep->AmountCol(7, 8, $balance, $dec2);
    
    
//     foreach ($components as $key => $value) {
//         $rep->NewLine();
                
//         $item = get_item($key);
//         $rep->TextCol(0, 1, "(".$key.")".$item['description']);
//         $rep->TextCol(1,2, $item['units']);
        
//         $rep->AmountCol(2, 3, $value, $dec2);
        
//         //Get the weight consumed for this component
//         $sql = get_sql_for_service_order_delivery_items_summary($start_date, $end_date, $_POST['supplier_id'], $key);
//         $result_sodis = db_query($sql);
//         $row_sodis = db_fetch($result_sodis);
        
//         $rep->AmountCol(3, 4, $row_sodis['qty'], $dec2);
        
//         //$rep->AmountCol(4, 5, $value - $row_sodis['qty'], $dec2);
//         $rep->AmountCol(4, 5, $row_sodis['qty'] - $value, $dec2);
//         $rep->NewLine(0, 1);
//     }
    
    $rep->End();
}
