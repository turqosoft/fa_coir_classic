<?php
/*
 * 12082019::Feature#2::Material Tracking - NEW
 */
$page_security = 'SA_ITEMSTRANSVIEW';
$path_to_root = "../..";
include_once ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/purchasing/includes/purchasing_ui.inc");
include_once ($path_to_root . "/reporting/includes/reporting.inc");

include_once ($path_to_root . "/admin/db/workflow_db.inc");
include_once ($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once ($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once ($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

include_once ($path_to_root . "/includes/db/comments_db.inc");
include_once ($path_to_root . "/includes/sysnames.inc");

if (! @$_GET['popup']) {
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 500);
    if ($use_date_picker)
        $js .= get_js_date_picker();
    page(_($help_context = "Return Material Movements"), false, false, "", $js);
}
// ---------------------------------------------------------------------------------------------

if (! @$_GET['popup'])
    start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

date_cells(_("From:"), 'AfterDate', '', null, - 30);
date_cells(_("to:"), 'ToDate');

locations_list_cells(_("into location:"), 'StockLocation', null, true);
supplier_list_cells(_("from Supplier:"), 'supplier_id', null, true, true, false, true);

submit_cells('SearchLandings', _("Search"), '', _('Select documents'), 'default');

end_row();
end_table();

// ---------------------------------------------------------------------------------------------
function prt_link_inpass($row)
{
    return print_document_link($row['trans_no'], _("Print In Pass"), true, ST_ISSUEMATERIAL_RETURN, ICON_PRINT);
    // return print_document_link($row['issue_id'], _("Print In Pass"), true, ST_ISSUEMATERIAL_RETURN, ICON_PRINT);
}

function trans_no($row)
{
    return $row['trans_no'];
}

function reference($row)
{
    if ($row['type'] == ST_ISSUEMATERIAL_RETURN) {
        return $row['reference'];
    }
}

function supplier($row)
{
    $supplier = get_supplier_name($row['supplier_id']);
    return $supplier;
}

function from_loc($row)
{
    $location = get_location_name($row['loc_from']);
    return $location;
}

function item($row)
{
    $item_info = get_item($row['stock_id']);
    return "(" . $row['stock_id'] . ")" . $item_info['description'];
}

function quantity($row)
{
    return abs($row['return_qty']);
}

function unit($row)
{
    $item_info = get_item($row['stock_id']);
    return $item_info['units'];
}

function tran_date($row)
{
    return $row['tran_date'];
}

function return_link($row)
{
    if ($row['returnable'] == 1) {
        return pager_link(_("Return"), "/inventory/return_issued_materials.php?ISNumber=" . $row["trans_no"], ICON_RECEIVE);
    } else {
        return 'Not Returnable';
    }
}

function systype_name($dummy, $type)
{
    global $systypes_array;
    return $systypes_array[$type];
}

// ---------------------------------------------------------------------------------------------

$sql = get_sql_for_return_material_movements($_POST['AfterDate'], $_POST['ToDate'], ST_ISSUEMATERIAL_RETURN, $_POST['supplier_id']);

$cols = array(
    _("Trans#") => array(
        'fun' => 'trans_no',
        'ord' => ''
    ),
    _("Reference") => array(
        'fun' => 'reference',
        'ord' => ''
    ),
    // _("Type") => array('fun'=>'systype_name', 'ord'=>''),
    _("Date") => array(
        'fun' => 'tran_date',
        'type' => 'date'
    ),
    _("From Supplier") => array(
        'fun' => 'supplier'
    ),
    _("Into Location") => array(
        'fun' => 'from_loc'
    ),

    _("Item") => array(
        'fun' => 'item'
    ),
    _("Return Qty") => array(
        'fun' => 'quantity'
    ),
    _("Unit") => array(
        'fun' => 'unit'
    ),

    array(
        'insert' => true,
        'fun' => 'prt_link_inpass'
    )
);

// ---------------------------------------------------------------------------------------------------

$table = & new_db_pager('orders_tbl', $sql, $cols, null, null, 0, 'li.landing_no');

$table->width = "80%";

display_db_pager($table);

if (! @$_GET['popup']) {
    end_form();
    end_page();
}
?>
