<?php
/*
 * 13102018::Ticket#869: Handle supplier stock v2 - NEW
 * 18122018:: Further modified to show details with job number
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

print_issue_summary();

//----------------------------------------------------------------------------------------------------
function get_receipts($sorder_ref)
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
    
    $sql .= " AND sogrn.id = sogrnitems.so_grn_batch_id
            AND sorder.order_no = sogrn.service_order_no
            AND location.loc_code = sogrn.loc_code
            AND sogrn.supplier_id = supplier.supplier_id
            AND sm.stock_id = sogrnitems.item_code
            AND sod.so_detail_item = sogrnitems.so_detail_item
            AND cat.category_id = sm.category_id";
    
    $sql .= " AND sorder.reference = " . db_escape($sorder_ref);
    
    //$sql .= " ORDER BY siid.date_delivered, issue.issue_no, sorder.order_no, iid.id";
    $sql .= " ORDER BY sogrn.delivery_date, sorder.order_no";
    
    error_log(sprintf(_("YIS::rep4096.php::get_receipts()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "could not get receipt details");
    return $result;
    
}

function get_issues($start_date, $end_date, $fromsupp, $intolocation=null)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,issue.issue_no as issue_issue_no,
            issue.reference as issue_ref, issue.issue_date, location.location_name, supplier.supp_name, issue_items.stock_id, issue_items.qty_issued, issue_items.wastage, 
        issue_items.unit_weight_issued, issue_items.weight_wastage, issue_items.qty_delivered, issue_items.unit_weight_delivered
        FROM " . TB_PREF ."so_issues as issue, " . TB_PREF ."so_issue_items issue_items, " . TB_PREF ."service_orders sorder
        , " . TB_PREF ."suppliers as supplier, " . TB_PREF ."locations as location";
    
    $sql .= " WHERE 1=1";
    
    $sql .= " AND issue_items.issue_no = issue.issue_no AND sorder.order_no = issue.order_no AND sorder.supplier_id = supplier.supplier_id
            AND location.loc_code = issue.loc_code";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND issue.supplier_id = " . db_escape($fromsupp);
    }
//     if ($intolocation != ALL_TEXT)
//     {
//         $sql .= " AND issue.loc_code = " . db_escape($intolocation);
//     }
    
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND issue.issue_date >= '$data_after'";
    $sql .= " AND issue.issue_date <= '$date_before'";
    
    $sql .= " ORDER BY issue.issue_no";
    
    error_log(sprintf(_("YIS::rep4096.php::get_issues()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "could not get issue details");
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

function print_issue_summary()
{
    global $path_to_root;
    
    $start_date = $_POST['PARAM_0'];
    $end_date = $_POST['PARAM_1'];
    $fromsupp = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $destination = $_POST['PARAM_4'];
    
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
            210,//Item
            280,//qty
            350,//Unit
            390,//wht
            475,//date
            530,//supplier
            540,//EXCESS
            550//SHORT
    );
    
    $headers = array(
            _('Item') . '/' . _('Description'),
            _('Qty'),
            _('  Unit'),
            _('Wht'),
            _('Date'),
        _('Supplier'),
        _('EXCESS'),
        _('SHORT')
    );
    
    $aligns = array(
            'left',
            'right',
            'left',
            'right',
            'center',
        'left',
        'center',
        'center'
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
    
    $rep = new FrontReport(_('Supplier Stock Report'), "SupplierStock", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $res = get_issues($start_date, $end_date, $fromsupp, $intolocation);
    $dec2 = 2;
    
    $current_ref = '';
    $total_qty = 0;
    $receipt_total = 0;
    $receipt_total_wht = 0;
    
    While ($issues = db_fetch($res)) {
        if ($current_ref == '' || $current_ref != $issues['reference'])
        {
            if ($current_ref != '')
            {
                $rep->NewLine();
                $rep->TextCol(0, 1, "                                                   Total Issues : ");
                $rep->AmountCol(1, 2, $total_qty, $dec2);
                $rep->NewLine(2);
                
                /*
                 * Before printing the next issues, print the receipts associated with this
                 */
                $receipts = get_receipts($current_ref);
                While ($receipt_details = db_fetch($receipts)) {
                    $item = get_item($receipt_details['item_code']);
                    if ($item['mb_flag'] == 'D') continue;
                    $string = $item['description'];
                    $rep->TextCol(0, 1, " " . html_entity_decode($string, ENT_QUOTES | ENT_XML1, 'UTF-8'), ENT_QUOTES);
                    $rep->TextCol(1, 2, $receipt_details['qty_recd']);
                    $rep->TextCol(2, 3, ' '.$item['units']);
                    $rep->TextCol(3, 4, $receipt_details['unit_weight_received'] . '  ');
                    $rep->NewLine();
                    $receipt_total+=$receipt_details['qty_recd'];
                    $receipt_total_wht += $receipt_details['unit_weight_received'];
                }
                if ($receipt_total > 0)
                {
                    $rep->NewLine();
                    $rep->TextCol(0, 1, "                                                   Total Receipts: ");
                    $rep->AmountCol(1, 2, $receipt_total, $dec2);
                    $rep->AmountCol(3, 4, $receipt_total_wht, $dec2);
                }
                
                if ($total_qty - $receipt_total_wht) {
                    $rep->TextCol(7, 8, abs($total_qty - $receipt_total_wht));//SHORT
                } else {
                    $rep->TextCol(6, 7, abs($total_qty - $receipt_total_wht));//EXCESS
                }
                
                $receipt_total = 0;
                $receipt_total_wht = 0;
                
                $rep->NewLine(2);
            }
            $rep->fontSize += 2;
            $rep->Font('bold');
            $rep->TextCol(0, 1, $issues['reference']);
            $rep->fontSize -= 2;
            $rep->Font();
            $rep->TextCol(5, 6, $issues['supp_name']);
            $current_ref = $issues['reference'];
            $total_qty = 0;
        }
        $rep->NewLine();
        $item = get_item($issues['stock_id']);
        $rep->TextCol(0, 1, "  (". $issues['stock_id'] . ") ". $item['description']);
        $rep->AmountCol(1, 2, $issues['qty_delivered'], $dec2);
        
        $rep->TextCol(2, 3, ' ' . $item['units']);
        $rep->AmountCol(3, 4, $issues['unit_weight_delivered'], $dec2);
        $rep->TextCol(4, 5, sql2date($issues['issue_date']));
        //$rep->TextCol(5, 6, $issues['supp_name']);
        $total_qty += $issues['qty_delivered'];
        
        $QtyOstg = $issues['qty_recd'] - $issues['quantity_inv'];
        $Value = ($issues['qty_recd'] - $issues['quantity_inv']) * $issues['act_price'];
//         $rep->AmountCol(5, 6, $QtyOstg, $dec2);
//         $rep->AmountCol(6, 7, $issues['act_price'], $dec);
//         $rep->AmountCol(7, 8, $Value, $dec);
        $Tot_Val += $Value;
        $SuppTot_Val += $Value;
        
        $rep->NewLine(0, 1);
    }
    $rep->End();
}
