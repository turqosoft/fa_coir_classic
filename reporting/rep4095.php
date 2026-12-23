<?php
/*
 * 13032018::Ticket#627: Service order goods receipt report
 * 17032018::Ticket#641: Service order goods receipt report - Re-order fields
 * 16042018::Ticket#669: Service Receipts report - Show PO Qty and Balance Qty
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

//----------------------------------------------------------------------------------------------------

print_receipt_summary();

//----------------------------------------------------------------------------------------------------
function get_receipts($start_date, $end_date, $fromsupp, $intolocation, $category)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,
            sogrn.id as sogrnid, sogrn.reference as sogrnref, sogrn.delivery_date as rcpt_date, sogrn.delivered_by, sogrn.advance, sogrn.created_by,
            sogrnitems.so_detail_item, sogrnitems.item_code, sogrnitems.description, sogrnitems.qty_recd, sogrnitems.quantity_inv, sogrnitems.unit_weight_received, sogrnitems.unit_weight_invoiced, sogrnitems.invoice_id,
            supplier.supp_name, sod.quantity_ordered, sod.quantity_received, sod.quantity_invoiced
        FROM ". TB_PREF ."so_grn_items as sogrnitems, 
            ". TB_PREF ."service_orders sorder,
            ". TB_PREF ."service_order_details sod, 
            ". TB_PREF ."stock_master sm, 
            ". TB_PREF ."stock_category cat, 
            ". TB_PREF ."so_grn_batch sogrn, 
            ". TB_PREF ."locations as location, 
            ". TB_PREF ."suppliers as supplier";
    
    $sql .= " WHERE 1=1 ";
    
    $date_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND sogrn.delivery_date >= '$date_after'";
    $sql .= " AND sogrn.delivery_date <= '$date_before'";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND sogrn.supplier_id = " . db_escape($fromsupp);
    }
    if ($intolocation != ALL_TEXT)
    {
        $sql .= " AND sogrn.loc_code = " . db_escape($intolocation);
    }
    
    $sql .= " AND sogrn.id = sogrnitems.so_grn_batch_id
            AND sorder.order_no = sogrn.service_order_no
            AND location.loc_code = sogrn.loc_code
            AND sogrn.supplier_id = supplier.supplier_id
            AND sm.stock_id = sogrnitems.item_code
            AND sod.so_detail_item = sogrnitems.so_detail_item
            AND cat.category_id = sm.category_id";
    
    if ($category != -1)
    {
        $sql .= " AND cat.category_id = " . db_escape($category);
    }
    
    
    
    //$sql .= " ORDER BY siid.date_delivered, issue.issue_no, sorder.order_no, iid.id";
    $sql .= " ORDER BY sogrn.delivery_date, sorder.order_no";
    
    error_log(sprintf(_("YIS::rep4095.php::get_receipts()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "could not get receipt details");
    return $result;
    
}

function amount($landing_type, $po_detail_item, $quantity_landed)
{
    $rate = 0;
    if ($landing_type== ST_PURCHORDER)
    {
        $result = get_po_item($po_detail_item);
        $rate = $result['unit_price'];
    } else if ($landing_type== ST_SERVICEORDER)
    {
        $result = get_so_item($po_detail_item);
        $rate = $result['unit_service_price'];
    }
    return $rate * $quantity_landed;
}

function print_receipt_summary()
{
    global $path_to_root;
    
    $slno = 0;
    
    $start_date = $_POST['PARAM_0'];
    $end_date = $_POST['PARAM_1'];
    $fromsupp = $_POST['PARAM_2'];
    $intolocation = $_POST['PARAM_3'];
    $category = $_POST['PARAM_4'];
    $show_advance = $_POST['PARAM_5'];
    $comments = $_POST['PARAM_6'];
    $destination = $_POST['PARAM_7'];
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
     if ($category == -1)
     {
         $selcategory = _('All');
     } else
     {
         $result = get_item_category($category);
         $selcategory = $result['description'];
     }
     
    $dec = user_price_dec();
    
//     $cols = array(
//             0,
//             50,//Order  Ref.
//             100,//Issue Ref.
//             125,//Delivery#
//             220,//Item
//             250,//Qty
//             290,//Issued
//             330,//'Unit
//             370,//Weight
//             410,//Issued Weight
//             460,//Date
//             520,//Supplier
//             550//Sales Order Ref.
//     );
    
//     $headers = array(
//             _('Order'),
//             _('Receipt  '),
//             _('  Del#'),
//             _('   Item') . '/' . _('Description'),
//             _('Qty'),
//             _('Issued'),
//             _('  Unit'),
//             _('Wht.'),
//             _('Iss. Wht.'),
//             _('   Date'),
//             _('Supplier'),
//             _('Sales Order')
//     );
    
    
//     $cols = array(
//             0,
//             50,//Order  Ref.
//             100,//Receipt Ref.
//             220,//Item
//             250,//Qty Recd.
//             290,//Inv. Qty.
//             330,//'Unit
//             370,//Weight
//             410,//Inv. Wht.
//             460,//Date
//             520,//Supplier
//             550//Sales Order Ref.
//     );
    
//     $headers = array(
//             _('Order'),
//             _('Receipt  '),
//             _('   Item') . '/' . _('Description'),
//             _('Qty Recd.'),
//             _('Inv. Qty.'),
//             _('  Unit'),
//             _('Wht.'),
//             _('Inv. Wht.'),
//             _('   Date'),
//             _('Supplier'),
//             _('Sales Order')
//     );

//     $cols = array(
//             0,
//             10,//#
//             40,//Date
//             90,//Order
//             130,//Sales Order
//             190,//Supplier
//             410,//Item
//             425,//Qty Recd
//             450,//Unit
//             475,//Wht
//             510,//Receipt
//             550//Advance
//     );
    $cols = array(
            0,
            10,//#
            40,//Date
            90,//Order
            130,//Sales Order
            190,//Supplier
            410,//Item
            425,//Qty Recd
            450,//Unit
            475,//Wht
            510,//Receipt
            535,//PO Qty
            565//Balance Qty
    );
    
    $headers = array(
            _('#'),
            _('Date'),
            _('Order'),
            _('Sales Order'),
            _('Supplier'),
            _('Item') . '/' . _('Description'),
            _('Qty Recd.'),
            _('  Unit'),
            _('Wht(Kg)   '),
            _('Receipt'),
            _('PO'),
            _('Bal')
    );
    
    $aligns = array(
            'left',
            'left',
            'left',
            'left',
            'left',
            'left',
            'right',
            'left',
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
            ),
            4 => array(
                    'text' => _('Item Category'),
                    'from' => $selcategory,
                    'to' => ''
            )
    );
    
    $rep = new FrontReport(_('Receipt Detailed Report'), "ReceiptDetail", user_pagesize(), 9, $orientation);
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
        
        $rep->TextCol(0, 1, $slno);
        
        
        $rep->TextCol(1, 2, sql2date($issues['rcpt_date']));
        $rep->TextCol(2, 3, $issues['reference']);
        
        
        if ($issues['sales_order'] > 0)
        {
            $so = get_sales_order_header($issues['sales_order'], ST_SALESORDER);
            $rep->TextCol(3, 4, $so['reference']);
        }
        $rep->fontSize = $current_font_size;
        $rep->TextCol(4, 5, $issues['supp_name']);
        $item = get_item($issues['item_code']);
        
        
        $string = $item['description'];
        
        //$rep->TextCol(4, 5, "   (". $issues['item_code'] . ") ". html_entity_decode($string, ENT_QUOTES | ENT_XML1, 'UTF-8'), ENT_QUOTES);
        $rep->TextCol(5, 6, " " . html_entity_decode($string, ENT_QUOTES | ENT_XML1, 'UTF-8'), ENT_QUOTES);
        
        
        $rep->TextCol(6, 7, $issues['qty_recd']);
        $rep->TextCol(7, 8, ' '.$item['units']);
        $rep->TextCol(8, 9, $issues['unit_weight_received'] . '  ');
        
        $rep->TextCol(9, 10, $issues['sogrnref']);
//         if ($show_advance > 0 && $issues['advance'] > 0)
//         {
//             $receipt = get_supp_trans($issues['advance'], ST_SUPPAYMENT);
//             $amount = $receipt['BankAmount'];
            
//             //$rep->TextCol(9, 10, abs($amount));
//             $rep->AmountCol(10, 11, abs($amount), 2, -2);
//         } else {
//             $rep->TextCol(10, 11, '');
//         }

            //Get the service order quantity for this item
            $rep->TextCol(10, 11, $issues['quantity_ordered']);
            //Get the balance quantity for this item
            $rep->TextCol(11, 12, $issues['quantity_ordered']-$issues['quantity_received']);
            
//         $rep->TextCol(4, 5, $issues['quantity_inv']);
//         $rep->TextCol(7, 8, $issues['unit_weight_invoiced']);
        
        $rep->NewLine(0, 1);
    }
    $rep->End();
}
