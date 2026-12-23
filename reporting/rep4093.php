<?php
/*
 * 20122017::Ticket#506: New report with cumulative service order details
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

print_service_order_information();

//----------------------------------------------------------------------------------------------------
function get_service_order_information($start_date, $end_date, $fromsupp)
{
    $sql = "SELECT sod.*,st.description As StockItemName,sc.description As StockCategory, st.units, st.packages, l.location_name,
    		l.delivery_address,l.email, l.contact,
            so.supplier_id, so.ord_date, so.reference, so.into_stock_location, so.delivery_address, so.total, so.is_closed, so.sales_order
		FROM ".TB_PREF."service_order_details sod, ".TB_PREF."stock_master st, ".TB_PREF."stock_category sc, ".TB_PREF."locations l, ".TB_PREF."service_orders so
		WHERE st.stock_id=sod.item_code AND sc.category_id = st.category_id AND so.order_no = sod.order_no
		AND	l.loc_code=so.into_stock_location";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND so.supplier_id = " . db_escape($fromsupp);
    }
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND so.ord_date >= '$data_after'";
    $sql .= " AND so.ord_date <= '$date_before'";
    
    $sql .= " ORDER BY so.supplier_id";
    
    error_log(sprintf(_("YIS::so_db.inc::get_service_order_details()::SQL#***:: %s "), $sql));
    $result = db_query($sql, "The service order issues details could not be retrieved");
    return $result;
}

function print_service_order_information()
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
            25,//Order#
            50,//Ref#
            90,//Sales Order
            150,//Supplier
            210,//Item
            250,//Qty
            290,//Weight
            330,//'Order Date
            390,//Required by
            420,//Received Qty
            450,//Received Wht.
            480,//Balance Qty
            520//Days remaining
    );
    
//     $headers = array(
//             _('Issue#'),
//             _('Order#'),
//             _('Item') . '/' . _('Description'),
//             _('Qty'),
//             _('Weight(Kg)'),
//             _('Date'),
//             _('Supplier')
//     );
    $headers = array(
            _('Order#'),
            _('Ref.'),
            _('Sales Order'),
            _('Supplier'),
            _('Item') . '/' . _('Description'),
            _('Qty'),
            _('Weight(Kg)'),
            _('Date   '),
            _('Required By'),
            _('Recvd. Qty'),
            _('Recvd Wht.'),
            _('Balance Qty.'),
            _('Days Left')
    );
    
    $aligns = array(
            'left',
            'left',
            'center',
            'left',
            'left',
            'center',
            'right',
            'right',
            'center',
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
            )
    );
    
    $rep = new FrontReport(_('Service Order Listing'), "ServiceOrderDetail", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $res = get_service_order_information($start_date, $end_date, $fromsupp);
    
    $dec2 = 2;
    
    $current_supplier = 0;
    $nextrow = 0;
    While ($issues = db_fetch($res)) {
        $c=0;
        //$dec2 = get_qty_dec($issues['item_code']);
        if ($nextrow > 0)
            $rep->row = $nextrow;
        
        if ($rep->row < $rep->bottomMargin + (8 * $rep->lineHeight))
            $rep->NewPage();
                
        $rep->NewLine();
        
//         if ($current_supplier == 0 || $current_supplier != $issues['supplier_id'])
//         {
//             $rep->NewLine();
//             $supplier = get_supplier($issues['supplier_id']);
//             $rep->TextCol(0, 5, $supplier['supp_name']);
//             $current_supplier = $issues['supplier_id'];
//             $rep->NewLine();
//         }
        
        $rep->TextCol(0, 1, $issues['order_no']);
        $rep->TextCol(1,2, $issues['reference']);
        
        $sales_order = $issues['sales_order'];
        if ($sales_order > 0)
        {
            $so = get_sales_order_header($sales_order, ST_SALESORDER);
            $rep->TextCol(2, 3, $so['reference']);
        } else {
            $rep->TextCol(2, 3, "NA");
        }
        
        $supplier = get_supplier($issues['supplier_id']);
        $rep->TextCol(3, 4, $supplier['supp_name']);
        
        $item = get_item($issues['item_code']);
        //$rep->TextCol(4, 5, "(". $issues['item_code'] . ") ". $issues['description']);
        
        $currentrow = $rep->row;
        $description = "(". $issues['item_code'] . ") ". htmlspecialchars_decode($item['description']);
        //$description = "(". $issues['item_code'] . ") ". $item['description'];
        //$rep->TextCol(4, 5, $description);
       $rep->TextColLines(4, 5, $description, -2);
        $nextrow = $rep->row;
        
        $rep->row = $currentrow;
        
        $rep->Font('bold');
        $rep->TextCol(5, 6, $issues['quantity_ordered'] . " " . $item['units']);
        $rep->Font();
        
        $rep->AmountCol(6, 7, $issues['unit_weight_ordered'], $dec2);
        $rep->TextCol(7, 8, sql2date($issues['ord_date']));
        $rep->TextCol(8, 9, sql2date($issues['required_by']));
        
        $OldDate = sql2date($issues['required_by']);
        $now = sql2date(date('Y-m-d'));
        $diff = date_diff2($OldDate, $now, 'd');
        
        
        $rep->AmountCol(9, 10, $issues['quantity_received'], $dec2);
        $rep->AmountCol(10, 11, $issues['unit_weight_received'], $dec2);
        
        $rep->Font('bold');
        $rep->AmountCol(11, 12, $issues['quantity_ordered'] - $issues['quantity_received'], $dec2);
        $rep->Font();
        
        $rep->TextCol(12, 13, $diff);
        
        $rep->NewLine(0, 1);
    }
    $rep->End();
}
