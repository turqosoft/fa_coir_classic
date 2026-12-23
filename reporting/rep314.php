<?php
/*
 * 12082019::Feature#2::Material Tracking - NEW
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';

$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once ($path_to_root . "/taxes/tax_calc.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once ($path_to_root . "/manufacturing/includes/db/so_db.inc");

include_once ($path_to_root . "/purchasing/includes/db/suppliers_db.inc");
include_once ($path_to_root . "/includes/db/inventory_db.inc");
include_once ($path_to_root . "/inventory/includes/db/items_db.inc");

// ----------------------------------------------------------------------------------------------------

print_issue_summary();

// ----------------------------------------------------------------------------------------------------
function get_issued_materials_movements_details($start_date, $end_date, $fromsupp, $intolocation)
{
    $sql = "SELECT im.*
        FROM " . TB_PREF . "issued_materials im
        ";

    $sql .= " WHERE 1=1";

    if ($fromsupp != ALL_TEXT) {
        $sql .= " AND im.supplier_id = " . db_escape($fromsupp);
    }
    if ($intolocation != ALL_TEXT) {
        $sql .= " AND im.loc_from = " . db_escape($intolocation);
    }

    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);

    $sql .= " AND im.tran_date >= '$data_after'";
    $sql .= " AND im.tran_date <= '$date_before'";

    $sql .= " ORDER BY im.supplier_id, im.tran_date";

    error_log(sprintf(_("YIS::rep314.php::get_materials_movements_details()::SQL::: %s"), $sql));

    $result = db_query($sql, "could not get issue materials.");
    return $result;
}
//----------------------------------------------------------------------------------------------------------

function get_return_materials_movements_details($start_date, $end_date, $fromsupp, $intolocation)
{
    $sql = "SELECT rim.*
        FROM " . TB_PREF . "return_issued_materials rim
        ";
    
    $sql .= " WHERE 1=1 ";
    
    if ($fromsupp != ALL_TEXT) {
        $sql .= " AND rim.supplier_id = " . db_escape($fromsupp);
    }
    if ($intolocation != ALL_TEXT) {
        $sql .= " AND rim.loc_from = " . db_escape($intolocation);
    }
    
    $data_after = date2sql($start_date);
    $date_before = date2sql($end_date);
    
    $sql .= " AND rim.tran_date >= '$data_after'";
    $sql .= " AND rim.tran_date <= '$date_before'";
    
    $sql .= " ORDER BY rim.supplier_id, rim.tran_date";
    
    error_log(sprintf(_("YIS::rep314.php::get_return_materials_movements_details()::SQL::: %s"), $sql));
    
    $result = db_query($sql, "could not get issue materials.");
    return $result;
}

//-----------------------------------------------------------------------------------------------------------------


function print_issue_summary()
{
    global $path_to_root , $systypes_array;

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

    if ($intolocation == ALL_TEXT) {
        $location = _('All');
    } else {
        $location = get_location_name($intolocation);
    }

    $dec = user_price_dec();

    $cols = array(
        0,
        50, // Movement#
        200, //  Item
        220, //Qty
        245, // Unit
        285, // date 
        340,//From Location
        410, // Supplier
        460, // To Location
        500, //Returnable
        550,// Supplier
        570,//Returned Qty.
        600// 
        
    );

    $headers = array(

        _('Reference'),
        _('Material'),
        _('Qty.'),
        _('Unit'),
        _('Date'),
        _('From Location'),
        _('Supplier'),
        _('To Location'),
        _('Returnable'),
        _('Returned Qty.')
    );

    $aligns = array('left','left','right', 'right', 'right','right','right','right','right','right','left' );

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

    $rep = new FrontReport(_('Material Movement Detailed Report'), "MaterialDetail", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    $res = get_issued_materials_movements_details($start_date, $end_date, $fromsupp, $intolocation);
    $dec2 = 2;
    $rep->fontSize += 5;
    //$rep->TextCol(0, 3, $systypes_array[ST_ISSUEMATERIAL]);
    $rep->TextCol(0, 3, _("MATERIAL ISSUES"));
    $rep->fontSize -=5;
    $rep->NewLine();
    /*
     * Print  Issue  materials
     */
    While ($issues = db_fetch($res)) {
        $rep->NewLine();
        $rep->TextCol(0, 1, $issues['reference']);
        $item = get_item($issues['stock_id']);
        $rep->TextCol(1, 2, "  (" . $issues['stock_id'] . ") " . $item['description']);
        $rep->AmountCol(2, 3, $issues['qty'], $dec2);
        $rep->TextCol(3, 4, ' ' . $item['units']);
        $rep->TextCol(4, 5,sql2date( $issues['tran_date']));
        $loc_from = get_location_name($issues['loc_from']);
        $loc_to = get_location_name($issues['loc_to']);
        $rep->TextCol(5, 6, $loc_from);
        $supp_name = get_supplier_name($issues['supplier_id']);
        $rep->TextCol(6, 7, $supp_name);
        $rep->TextCol(7, 8, $loc_to);
        if($issues['returnable'] == 1){
            $value = 'Yes';
        }else{
            $value = 'No';
        }
        $rep->TextCol(8, 9,$value);
        
        $return_items = get_return_materials(ST_ISSUEMATERIAL_RETURN, $issues['issue_id']);
        $myrow = db_fetch($return_items);
        amount_cell($items['returned_qty']);
        $rep->AmountCol(9, 10, $myrow['returned_qty'], $dec2);
        $rep->NewLine(0, 1);
    }
    
    /*
     * Print Return Issue  materials
     */
    
    $res = get_return_materials_movements_details($start_date, $end_date, $fromsupp, $intolocation);
    $rep->NewLine();
    $rep->fontSize += 5;
    $rep->NewLine();
    //$rep->TextCol(0, 3, $systypes_array[ST_ISSUEMATERIAL_RETURN]);
    $rep->TextCol(0, 3, _("MATERIAL RETURNS"));
    $rep->fontSize -=5;
    $rep->NewLine();
    while ($returned = db_fetch($res)) {
        $rep->NewLine();
        $rep->TextCol(0, 1, $returned['reference']);
        $item = get_item($returned['stock_id']);
        $rep->TextCol(1, 2, "  (" . $returned['stock_id'] . ") " . $item['description']);
        //$rep->AmountCol(2, 3, $returned['issued_qty'], $dec2);
        $rep->AmountCol(2, 3, $returned['return_qty'], $dec2);
        $rep->TextCol(3, 4, ' ' . $item['units']);
        $rep->TextCol(4, 5,sql2date( $returned['tran_date']));
        $loc_from = get_location_name($returned['loc_from']);
        $loc_to = get_location_name($returned['loc_to']);
        $rep->TextCol(5, 6, $loc_from);
        $supp_name = get_supplier_name($returned['supplier_id']);
        $rep->TextCol(6, 7, $supp_name);
        $rep->TextCol(7, 8, $loc_to);
//         $rep->AmountCol(9, 10, $returned['return_qty'], $dec2);
        $rep->NewLine(0, 1);
    }
    
    $rep->End();
}