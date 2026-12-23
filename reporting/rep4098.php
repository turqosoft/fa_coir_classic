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
    
//     $sql .= " AND receipt.delivery_date >= '$data_after'";
//     $sql .= " AND receipt.delivery_date <= '$date_before'";
    $sql .= " AND sorder.ord_date >= '$data_after'";
    $sql .= " AND sorder.ord_date <= '$date_before'";
    
    $sql .= " ORDER BY supplier.supplier_id, sorder.order_no ASC";
    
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
            480,//Balance
            550
    );
    
    $headers = array(
            _('Sl#'),
            _('Job Ref.'),
            _('Issue(KG)'),
            _('Piece Wt.(Inc.5%)'),
            _('Difference'),
            _('    Short/Excess'),
            _('Amount'),
            _('Advance'),
            _('Balance')
    );
    
    $aligns = array(
            'left',
            'left',
            'right',
            'right',
            'right',
            'left',
            'right',
            'right',
            'right'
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
    
    $payment_details = get_so_grn_details_for_reporting($start_date, $end_date, $fromsupp);
    
    $current_supplier = 0;
    $dec2 = 2;
    
    $ord_total = 0;
    $paid = 0;
    $balance = 0;
    
    $current_order = 0;
    $current_order_ref = '';
    $current_order_total = 0;
    $current_order_paid = 0;
    $current_order_balance = 0;
    
    $current_issue_total = 0;
    $current_receive_total = 0;
    
    $issue_total = 0;
    $receive_total = 0;
    
    $slno = 0;
    
    while ($myrow = db_fetch($payment_details))
    {
        if ($current_supplier == 0 || $current_supplier != $myrow['supplier_id'])
        {
            if ($current_supplier != 0)
            {
                $slno = 0;
                $rep->TextCol(1,2, _("TOTAL : "));
                
                //$rep->AmountCol(2, 3, $issue_total, $dec2);
               // $rep->AmountCol(3, 4, $receive_total, $dec2);
                $rep->AmountCol(4, 5, $receive_total - $issue_total, $dec2);
                if ($receive_total - $issue_total > 0)
                    $rep->TextCol(5, 6, _("     Excess"));
                else 
                    if ($receive_total - $issue_total < 0)
                        $rep->TextCol(5, 6, _("    Short"));
                    else
                        $rep->TextCol(5, 6, _("    NA"));
                            
                $rep->AmountCol(6, 7, $ord_total, $dec2);
                $rep->AmountCol(7, 8, $paid, $dec2);
                $rep->AmountCol(8, 9, $balance, $dec2);
                        
                $rep->NewLine(2);
            }
            $rep->TextCol(0,4, "SUPPLIER: " . $myrow['supp_name']);
            $rep->NewLine(1.5);
            $current_supplier = $myrow['supplier_id'];
            
            $ord_total = 0;
            $paid = 0;
            $balance = 0;
            
            $issue_total = 0;
            $receive_total = 0;
        }
        
        if ($current_order == 0 || $current_order != $myrow['order_no'])
        {
            if ($current_order != 0)
            {
                $slno++;
                $rep->TextCol(0,1, $slno);
                //$rep->TextCol(0,1, $current_order);
                $rep->TextCol(1,2, $current_order_ref);
                
                //Get the quantity of materials issues against this order
                $current_issue_total = 0;
                $issued_items = get_service_order_delivery_items($current_order);
                if (db_num_rows($issued_items) > 0)
                {
                    while ($issue_row = db_fetch($issued_items))
                    {
                        $current_issue_total += $issue_row['qty_delivered'];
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
                            
                
                $rep->AmountCol(6, 7, $current_order_total, $dec2);
                $rep->AmountCol(7, 8, $current_order_paid, $dec2);
                $rep->AmountCol(8, 9, $current_order_balance, $dec2);
                
                
                
                            
                $rep->NewLine();
            }
            $current_order = $myrow['order_no'];
            $current_order_ref = $myrow['reference'];
            $current_order_total = $current_order_paid = $current_order_balance = $current_issue_total = $current_receive_total = 0;
        }
        //Show Excess/Short
        $line_order_total = total($myrow);
        $current_order_total += $line_order_total;
        $ord_total += $line_order_total;
        
        $line_ord_paid = paid($myrow['advance']);
        $current_order_paid += $line_ord_paid;
        $paid += $line_ord_paid;
        
        $line_ord_balance = $line_order_total - $line_ord_paid;
        $current_order_balance += $line_ord_balance;
        $balance += $line_ord_balance;
    }

    //For the last one
    $rep->NewLine();
    $rep->TextCol(2,4, _("Total"));
    
    //$rep->AmountCol(2, 3, $issue_total, $dec2);
    //$rep->AmountCol(3, 4, $receive_total, $dec2);
    $rep->AmountCol(4, 5, $receive_total - $issue_total, $dec2);
    if ($receive_total - $issue_total > 0)
        $rep->TextCol(5, 6, _("     Excess"));
    else 
        if ($receive_total - $issue_total < 0)
            $rep->TextCol(5, 6, _("     Short"));
        else
            $rep->TextCol(5, 6, _("     NA"));
                
    $rep->AmountCol(6, 7, $ord_total, $dec2);
    $rep->AmountCol(7, 8, $paid, $dec2);
    $rep->AmountCol(8, 9, $balance, $dec2);
    
    $rep->NewLine();
    $rep->TextCol(2,4, _("Previous Settlement Details"));
    $rep->TextCol(7,8, _("After TDS"));
    
    $rep->NewLine(2);
    $rep->TextCol(6,8, _("Previous Less Advance"));
    $rep->NewLine();
    $rep->TextCol(6,8, _("Balance Amount"));
    $rep->NewLine();
    $rep->TextCol(2,4, _("Balance Return"));
    $rep->TextCol(6,8, _("Less TDS 1%"));
    
    $rep->NewLine();
    $rep->TextCol(2,4, _("Balance Jute"));
    $rep->TextCol(6,8, _("Balance Amount"));
    
    //get_service_order_deliveries($issue_detail_no)
    
    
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
