<?php
/*
 * 31012018::Ticket#567: Additional fields in Issue Report
 * 13022018::Ticket#590: Service delivery and issue report not filtering data
 * 14022018::Ticket#591: Service Order issue & delivery report - Separate delivery/issue/unit into columns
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
function get_deliveries($start_date, $end_date, $fromsupp, $intolocation)
{
    $sql = "SELECT sorder.order_no,sorder.reference,sorder.sales_order,sorder.dimension_id,issue.issue_no as issue_issue_no,iid.id as delivery_id,
            issue.reference as issue_ref, issue.issue_date, location.location_name, supplier.supp_name, 
            issue_items.stock_id, 
            siid.qty_delivered,
            siid.weight_delivered, 
            siid.date_delivered,
            issue_items.qty_issued,
            issue_items.wastage,
            issue_items.unit_weight_issued,
            issue_items.weight_wastage
        FROM ". TB_PREF ."so_issue_items_delivery as siid, ". TB_PREF ."issue_items_delivery iid, ". TB_PREF ."service_orders sorder
            , ". TB_PREF ."so_issue_items issue_items, ". TB_PREF ."so_issues issue, ". TB_PREF ."locations as location, ". TB_PREF ."suppliers as supplier";

    $sql .= " WHERE 1=1 ";
    
    $date_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND siid.date_delivered >= '$date_after'";
    $sql .= " AND siid.date_delivered <= '$date_before'";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND issue.supplier_id = " . db_escape($fromsupp);
    }
    if ($intolocation != ALL_TEXT)
    {
        $sql .= " AND issue.loc_code = " . db_escape($intolocation);
    }
    
    $sql .= "AND iid.id = siid.delivery_no
            AND sorder.order_no = iid.order_no
            AND issue_items.issue_detail_no = siid.issue_detail_no
            AND issue.issue_no = issue_items.issue_no
            AND location.loc_code = issue.loc_code
            AND sorder.supplier_id = supplier.supplier_id";
    
    
    $sql .= " ORDER BY siid.date_delivered, issue.issue_no, sorder.order_no, iid.id";
    
    error_log(sprintf(_("YIS::rep4094.php::get_deliveries()::SQL#***:: %s "), $sql));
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
    $intolocation = $_POST['PARAM_3'];
    $comments = $_POST['PARAM_4'];
    $destination = $_POST['PARAM_5'];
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
    
     if ($intolocation == ALL_TEXT) 
     {
         $location = _('All');
     } else 
     {
         $location = get_location_name($intolocation);
     }
        
    $dec = user_price_dec();
    
    $cols = array(
            0,
            50,//Order  Ref.
            100,//Issue Ref.
            125,//Delivery#
            220,//Item
            250,//Qty
            290,//Issued
            330,//'Unit
            370,//Weight
            410,//Issued Weight
            460,//Date
            520,//Supplier
            550//Sales Order Ref.
    );
    
    $headers = array(
            _('Order#'),
            _('Issue#  '),
            _('  Del#'),
            _('   Item') . '/' . _('Description'),
            _('Qty'),
            _('Issued'),
            _('  Unit'),
            _('Wht.'),
            _('Iss. Wht.'),
            _('   Date'),
            _('Supplier'),
            _('Sales Order')
    );
    
    $aligns = array(
            'left',
            'right',
            'left',
            'left',
            'right',
            'right',
            'right',//Unit
            'right',
            'right',
            'left',
            'left',
            'left'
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
                    'text' => _('From Location'),
                    'from' => $location,
                    'to' => ''
            )
    );
    
    $rep = new FrontReport(_('Delivery Detailed Report'), "IssueDetail", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $res = get_deliveries($start_date, $end_date, $fromsupp, $intolocation);
    $dec2 = 2;
    
    While ($issues = db_fetch($res)) {
        //$dec2 = get_qty_dec($issues['item_code']);
        $rep->NewLine();
        $rep->TextCol(0, 1, $issues['reference']);
        $rep->TextCol(1, 2, $issues['issue_ref']);
        $rep->TextCol(2, 3, "   " . $issues['delivery_id']);
        
        $item = get_item($issues['stock_id']);
        $rep->TextCol(3, 4, "   (". $issues['stock_id'] . ") ". $item['description']);
        $issued_qty = $issues['qty_issued']+.01*$issues['qty_issued']*$issues['wastage'];
        $rep->TextCol(4, 5, $issues['qty_delivered']);
        $rep->TextCol(5, 6, $issued_qty);
        $rep->TextCol(6, 7, ' '.$item['units']);
        
        //$rep->AmountCol(5, 6, $issues['weight_delivered'], $dec2);
        $issued_weight = $issues['unit_weight_issued']+.01*$issues['unit_weight_issued']*$issues['weight_wastage'];
        $rep->TextCol(7, 8, $issues['weight_delivered']);
        $rep->TextCol(8, 9, $issued_weight);
        
        $rep->TextCol(9, 10, sql2date($issues['date_delivered']));
        $rep->TextCol(10, 11, $issues['supp_name']);
        if ($issues['sales_order'] > 0)
        {
            $so = get_sales_order_header($issues['sales_order'], ST_SALESORDER);
            $rep->TextCol(11, 12, $so['reference']);
        }
        
        $rep->NewLine(0, 1);
    }
    $rep->End();
}
