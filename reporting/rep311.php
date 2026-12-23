<?php
/*
 * 01112017::Ticket#460: Landing against Service Order/Purchase Order Report - NEW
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

print_so_release_material();

//----------------------------------------------------------------------------------------------------
function get_landing_details($start_date, $end_date, $fromsupp, $intolocation)
{
    $sql = "SELECT li.*, CASE WHEN landing_type=47 THEN sod.item_code ELSE pod.item_code END AS stock_id,
            sup.supp_name, so.reference, so.ord_date, so.required_by
        FROM ".TB_PREF."landing_items li
        LEFT JOIN ".TB_PREF."suppliers sup ON sup.supplier_id = li.supplier_id
        LEFT JOIN ".TB_PREF."service_orders so ON so.order_no = li.order_no
        LEFT JOIN ".TB_PREF."service_order_details sod on sod.so_detail_item = li.po_detail_item
        LEFT JOIN ".TB_PREF."purch_order_details pod on pod.po_detail_item = li.po_detail_item";
    
    $sql .= " WHERE 1=1";
    //$sql .= " AND li.supplier_id = sup.supplier_id AND li.order_no = so.order_no";
    
    if ($fromsupp != ALL_TEXT)
    {
        $sql .= " AND li.supplier_id = " . db_escape($fromsupp);
    }
    if ($intolocation != ALL_TEXT)
    {
        $sql .= " AND li.loc_code = " . db_escape($intolocation);
    }
    
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND li.landing_date >= '$data_after'";
    $sql .= " AND li.landing_date <= '$date_before'";
    
    $sql .= " ORDER BY li.supplier_id, li.landing_date, stock_id";
    
    error_log(sprintf(_("YIS::rep311.php::get_landing_details()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "could not get landing details.");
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

function print_so_release_material()
{
    global $path_to_root;
    
    $start_date = $_POST['PARAM_0'];
    $end_date = $_POST['PARAM_1'];
    $fromsupp = $_POST['PARAM_2'];
    $intolocation = $_POST['PARAM_3'];
    $comments = $_POST['PARAM_4'];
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
            40,//Order#
            70,//Order Ref
            210,//Item
            250,//Qty
            280,//Weight
            320,//'Date
            360,//Type
            420,//Supplier
            490,//Size
            510,//Rate
            550//Amount
    );
    
    $headers = array(
            _('Order#'),
            _('Order Ref.'),
            _('   Item') . '/' . _('Description'),
            _('Qty'),
            _('Weight(Kg)'),
            _('Date'),
            _('Into Location'),
            _('                Order Type'),
            _(''),
            _(''),
            _('')
    );
    
    $aligns = array(
            'left',
            'left',
            'left',
            'center',
            'right',
            'center',
            'left',
            'center',
            'left',
            'left',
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
                    'text' => _('By Supplier'),
                    'from' => $from,
                    'to' => ''
            ),
            3 => array(
                    'text' => _('To Location'),
                    'from' => $location,
                    'to' => ''
            )
    );
    
    $rep = new FrontReport(_('Landing Report'), "LandingDetail", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $res = get_landing_details($start_date, $end_date, $fromsupp, $intolocation);
    
    $dec2 = 2;
    $total = 0;
    $Tot_Val = 0;
    $SuppTot_Val = 0;
    $current_supplier = 0;
    $current_stock_id = 0;
    $total_stock_qty = 0;
    $total_stock_wht = 0;
    
    While ($landings = db_fetch($res)) {
        
        if ($current_stock_id != 0 && $current_stock_id != $landings['stock_id'])
        {
            $rep->NewLine();
            //Print stock total
            $rep->Font('bold');
            $rep->TextCol(2, 3, "Total");
            $rep->TextCol(3, 4, $total_stock_qty);
            $rep->AmountCol(4, 5, $total_stock_wht, $dec2);
            $current_stock_id = $landings['stock_id'];
            $total_stock_qty = 0;
            $total_stock_wht = 0;
            $rep->NewLine(2);
            $rep->Font();
        }
        if (strlen($current_stock_item) == 0)
        {
            $current_stock_id = $landings['stock_id'];
        }
        
        if ($current_supplier == 0 || $current_supplier != $landings['supplier_id'])
        {
            $rep->NewLine(2);
            $rep->Font('bold');
            $rep->TextCol(0, 3, "Supplier: " . $landings['supp_name']);
            $current_supplier = $landings['supplier_id'];
            $rep->Font();
            $rep->NewLine();
        }
        //$dec2 = get_qty_dec($landings['item_code']);
        $rep->NewLine();
        $rep->TextCol(0, 1, $landings['order_no']);
        $rep->TextCol(1, 2, $landings['reference']);
        
        $item = get_item($landings['stock_id']);
        $rep->TextCol(2, 3, "   (". $landings['stock_id'] . ") ". $item['description']);
        
        //$rep->AmountCol(3, 4, $landings['qty_landed'], $dec2);
        $rep->TextCol(3, 4, $landings['qty_landed'] . " " . $item['units']);
        $rep->AmountCol(4, 5, $landings['unit_weight_landed'], $dec2);
        $rep->TextCol(5, 6, sql2date($landings['landing_date']));
        $rep->TextCol(6, 7, $landings['loc_code']);
//         $rep->TextCol(7, 8, $landings['supp_name']);
        
//         //$rep->TextCol(8, 9, $landings['landed_by']);
//         $total_size = $item['m_size'] * $landings['qty_landed'];
        $rep->TextCol(8, 9, ($landings['landing_type'] == 18 ? "Purchase Order" : " Service Order"));
        
//         $rep->TextCol(9, 10, $landings['unit_price']);
        
        
//         $QtyOstg = $landings['qty_recd'] - $landings['quantity_inv'];
//         $Value = $total_size * $landings['unit_price'];
//         $rep->AmountCol(10, 11, $Value, $dec2);
//         $Tot_Val += $Value;
//         $SuppTot_Val += $Value;
        
        $total_stock_qty += $landings['qty_landed'];
        $total_stock_wht += $landings['unit_weight_landed'];
        $rep->NewLine(0, 1);
    }
    
    //Print totals for the last item
    $rep->Font('bold');
    $rep->NewLine();
    $rep->TextCol(2, 3, "Total");
    $rep->TextCol(3, 4, $total_stock_qty);
    $rep->AmountCol(4, 5, $total_stock_wht, $dec2);
    $rep->Font();
    
    
//     $rep->NewLine(2);
//     $rep->TextCol(7, 8, "Total Excluding GST");
//     $rep->AmountCol(10, 11, $SuppTot_Val, $dec2);
    
    $rep->End();
}
