<?php
/*
 * Feature #260 - Phase 3 - . [B12]Supplier Stock report - NEW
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

include_once($path_to_root . "/inventory/includes/db/datasheet_items_db.inc");


//----------------------------------------------------------------------------------------------------

print_supplier_stock_details();

//----------------------------------------------------------------------------------------------------
function get_suppliers($supplier_id='') {
    $sql = "SELECT supplier_id, supp_name FROM ". TB_PREF ."suppliers WHERE 1=1";
    if (strlen($supplier_id) > 0) {
        $sql .= " AND supplier_id = " . db_escape($supplier_id);
    }
    return db_query($sql, "Suppliers could not be queried");
}

function get_receipts($start_date, $end_date, $fromsupp)
{
    $sql = "SELECT 
            sogrnitems.item_code, sogrnitems.description, 
            SUM(sogrnitems.qty_recd) as qty_recd, 
            SUM(sogrnitems.quantity_inv) as quantity_inv, 
            SUM(sogrnitems.unit_weight_received) as unit_weight_received, 
            SUM(sogrnitems.unit_weight_invoiced) as unit_weight_invoiced 
        FROM ". TB_PREF ."so_grn_items as sogrnitems,
            ". TB_PREF ."so_grn_batch sogrn";
    
    $sql .= " WHERE 1=1 ";
    
    $sql .= " AND sogrn.id = sogrnitems.so_grn_batch_id";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND sogrn.supplier_id = " . db_escape($fromsupp);
    }
    
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND sogrn.delivery_date >= '$data_after'";
    $sql .= " AND sogrn.delivery_date <= '$date_before'";
    
    $sql .= "GROUP BY sogrnitems.item_code";
    
    $sql .= " ORDER BY sogrnitems.item_code";
    
//     error_log(sprintf(_("YIS::rep4096.php::get_receipts()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "could not get receipt details");
    return $result;
    
}

function get_issues($start_date, $end_date, $fromsupp, $category=null)
{
    $sql = "SELECT issue_items.stock_id,
        SUM(issue_items.qty_issued) as qty_issued, 
        SUM(issue_items.wastage) as wastage, 
        SUM(issue_items.unit_weight_issued) as unit_weight_issued, 
        SUM(issue_items.weight_wastage) as weight_wastage, 
        SUM(issue_items.qty_delivered) as qty_delivered, 
        SUM(issue_items.unit_weight_delivered) as unit_weight_delivered
        FROM " . 
        TB_PREF ."so_issues as issue, " . 
        TB_PREF ."so_issue_items issue_items, " . 
        TB_PREF ."service_orders sorder, " . 
        TB_PREF ."stock_master stock, " . 
        TB_PREF ."suppliers as supplier";
    
    $sql .= " WHERE 1=1";
    
    $sql .= " AND issue_items.issue_no = issue.issue_no AND sorder.order_no = issue.order_no AND sorder.supplier_id = supplier.supplier_id
            AND issue_items.qty_delivered != 0 AND stock.stock_id = issue_items.stock_id";
    
    if ($category != ALL_NUMERIC) {
        $sql .= " AND stock.category_id = " . db_escape($category);
    }
    
    if ($fromsupp != ALL_NUMERIC)
    {
        $sql .= " AND issue.supplier_id = " . db_escape($fromsupp);
    }
    
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND issue.issue_date >= '$data_after'";
    $sql .= " AND issue.issue_date <= '$date_before'";
    
    $sql .= " GROUP BY issue_items.stock_id";
    
    $sql .= " ORDER BY issue_items.stock_id";
    
//     error_log(sprintf(_("YIS::rep40961.php::get_issues()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "could not get issues");
    return $result;
}


function print_supplier_stock_details()
{
    global $path_to_root;
    
    $start_date = $_POST['PARAM_0'];
    $end_date = $_POST['PARAM_1'];
    $fromsupp = $_POST['PARAM_2'];
    $category = $_POST['PARAM_3'];
    $comments = $_POST['PARAM_4'];
    $destination = $_POST['PARAM_4'];
    
    if ($destination)
        include_once ($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once ($path_to_root . "/reporting/includes/pdf_report.inc");
    
    $orientation = ($orientation ? 'L' : 'P');
    if ($fromsupp == ALL_NUMERIC)
        $from = _('All');
    else
        $from = get_supplier_name($fromsupp);
    
    if ($category == ALL_NUMERIC)
        $cat = _('All');
    else
        $cat = get_category_name($category);
    
    $dec = user_price_dec();
    
    $cols = array(
        0,
        350,//Item
        375,//UOM
        425,//Qty
        475,//Unit
        530//Wht
    );
    
    $headers = array(
            _('Item') . '/' . _('Description'),
            _('UOM'),
            _('Issued'),
            _('Received'),
            _('Difference')
    );
    
    $aligns = array(
            'left',
            'center',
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
            ),
            3 => array(
            'text' => _('Category'),
            'from' => $cat,
            'to' => ''
        )
    );
    
    $rep = new FrontReport(_('Supplier Stock Report'), "SupplierStock", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    
    if ($fromsupp == ALL_TEXT) {
        $suppliers = get_suppliers();//Get the list of all suppliers
    } else {
        $suppliers = get_suppliers($fromsupp);
    }
    
    $dec2 = 2;
    
    While ($supplier = db_fetch($suppliers)) {
        $receipt_total = 0;
        
        $issued_components = array();
        $issue_components = array();//Key value array to hold issue details
        $res = get_issues($start_date, $end_date, $supplier['supplier_id'], $category);
        While ($issues = db_fetch($res)) {
            $issued_components[] = $issues['stock_id'];
            $issue_components[$issues['stock_id']] = $issues['qty_delivered'];
            
            
//             $rep->NewLine();
//             $item = get_item($issues['stock_id']);
//             $rep->TextCol(0, 1, "  (". $issues['stock_id'] . ") ". $item['description']);
//             $rep->AmountCol(1, 2, $issues['qty_delivered'], $dec2);
            
//             $rep->TextCol(2, 3, ' ' . $item['units']);
//             $rep->AmountCol(3, 4, $issues['unit_weight_delivered'], $dec2);
//             $total_qty += $issues['qty_delivered'];
            
//             $rep->NewLine(0, 1);
        }
        
        $receipt_components = array();
        $receipts = get_receipts($start_date, $end_date, $supplier['supplier_id']);
        While ($receipt_details = db_fetch($receipts)) {
            $item = get_item($receipt_details['item_code']);
            if ($item['mb_flag'] == 'D') { // Ignore service
                continue;
            }
            $item_code = $receipt_details['item_code'];
            $qty_received = $receipt_details['qty_recd'];
            $wht_received = $receipt_details['unit_weight_received'];
            //Get the datasheet information for this item
            $ds_items = get_datasheet_item($item_code);
            While ($ds_item = db_fetch($ds_items)) {
                //Check if this component is part of the issue list
                if (!in_array($ds_item['component'], $issued_components)) {
                    continue;
                }
                
                $material_requirement = get_material_requirement($item_code, $ds_item['component'], $qty_received, true);
                $receipt_total += $material_requirement;
                //Check if the current component exists as key in the array
                if(array_key_exists($ds_item['component'], $receipt_components)){
                    //Add the quantity
                    $receipt_components[$ds_item['component']] += $material_requirement;
                } else {
                    $receipt_components[$ds_item['component']] = $material_requirement;
                }
            }
            
        }
        
        if (sizeof($receipt_components) > 0 || sizeof($issue_components) > 0) {
            $rep->fontSize += 3;
            $rep->Font('bold');
            $rep->TextCol(0, 1, $supplier['supp_name']);
            $rep->fontSize -= 3;
            $rep->Font();
            
            $rep->NewLine(1.5);
            
            $issue_total = 0;
            $receipt_total = 0;
            $difference_total = 0;
            foreach ($receipt_components as $component => $quantity){
                $item_info = get_item($component);
                $rep->TextCol(0, 1, "(" . $component . ")" . html_entity_decode($item_info['description'], ENT_QUOTES | ENT_XML1, 'UTF-8'), ENT_QUOTES);
                $rep->TextCol(1, 2, ' ' . $item_info['units']);
                $rep->AmountCol(2, 3, $issue_components[$component], $dec2);
                $issue_total += $issue_components[$component];
                $receipt_total += $quantity;
                $rep->AmountCol(3, 4, $quantity, $dec2);
                $rep->AmountCol(4, 5, $issue_components[$component] - $quantity, $dec2);
                $difference_total += $issue_components[$component] - $quantity;
                //$rep->AmountCol(3, 4, $receipt_details['unit_weight_received'], $dec2);
                $rep->NewLine();
                
            }
            
//             if ($receipt_total > 0) {
//                 $rep->NewLine();
//                 $rep->TextCol(0, 1, "                                                   Total : ");
//                 $rep->AmountCol(2, 3, $issue_total, $dec2);
//                 $rep->AmountCol(3, 4, $receipt_total, $dec2);
//                 $rep->AmountCol(4, 5, $difference_total, $dec2);
//                 $receipt_total = 0;
//                 $receipt_total_wht = 0;
//             }
            $rep->NewLine(2);
        }
    }
    
    $rep->End();
}
