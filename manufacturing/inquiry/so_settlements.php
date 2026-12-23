<?php
/**********************************************************************
 05052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
 ***********************************************************************/
$page_security = 'SA_WORKORDERANALYTIC';
$path_to_root = "../..";
include_once ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/manufacturing/includes/servicing_ui.inc");

include_once ($path_to_root . "/reporting/includes/reporting.inc");
include_once ($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");

if (! @$_GET['popup']) {
    $js = "";
    if ($use_popup_windows)
        $js .= get_js_open_window(900, 500);
    if ($use_date_picker)
        $js .= get_js_date_picker();
    page(_($help_context = "Search Service Order Settlements"), false, false, "", $js);
}
if (isset($_GET['settlement_no'])) {
    $settlement_no = $_GET['settlement_no'];
}

simple_page_mode(true);

// -----------------------------------------------------------------------------------
// Ajax updates
//
if (get_post('SearchSettlements')) {
    $Ajax->activate('orders_tbl');
} elseif (get_post('_order_number_changed')) {
    $disable = get_post('settlement_no') !== '';

    $Ajax->addDisable(true, 'SettlementAfterDate', $disable);
    $Ajax->addDisable(true, 'SettlementToDate', $disable);

    if ($disable) {
        $Ajax->addFocus(true, 'settlement_no');
    } else
        $Ajax->addFocus(true, 'SettlementAfterDate');

    $Ajax->activate('orders_tbl');
}
// ---------------------------------------------------------------------------------------------

if (! @$_GET['popup'])
    start_form();

start_table(TABLESTYLE_NOBORDER);
start_row();

date_cells(_("from:"), 'SettlementAfterDate', '', null, - 30);
date_cells(_("to:"), 'SettlementToDate');
ref_cells(_("Settlement#:"), 'settlement_no', '', null, '');
supplier_list_cells(_("Supplier:"), 'supplier_id', null, true);

// stock_items_list_cells(_("for item:"), 'SelectStockFromList', null, true);

// check_cells(_("Show closed:"), 'show_closed', null, false);

submit_cells('SearchSettlements', _("Search"), '', _('Search Service Order Settlements'), 'default');
end_row();
end_table(1);
// ---------------------------------------------------------------------------------------------
if (isset($_POST['settlement_no'])) {
    $settlement_no = $_POST['settlement_no'];
}

if (isset($_POST['DeleteSettlementReport']))
{
    $delete_msg = '';
    if(isset($_SESSION['selected_settlements']) && !empty($_SESSION['selected_settlements'])) {
        foreach($_SESSION['selected_settlements'] as $key=>$value){
            if ($value > 0) {
                delete_settlement_report($key);
                $delete_msg .= $key.",";
            }
        }
        
        foreach($_SESSION['selected_settlements'] as $key=>$value){
            $_SESSION['selected_settlements'][$key] = 0;
        }
        
        if (strlen($delete_msg) > 0) {
            display_notification(_("Deleted settlement reports - " . $delete_msg));
        } else {
            display_notification(_("Nothing selected for deletion."));
        }
        $Ajax->activate('doc_tbl');
    }
}

// ---------------------------------------------------------------------------------------------
function trans_view($trans)
{
    //return get_trans_view_str(ST_SOSETTLEMENT, $trans["id"]);
    return $trans["id"];
}
function created_date($row)
{
    return $row['created_date'];
}
function supplier($row)
{
    return get_supplier_name($row['supplier_id']);
}
function balance($row)
{
    return round2($row['balance_amount'], 2);
}
function balance_return($row)
{
    return round2($row['balance_return']);
}
function outstanding($row)
{
    return round2($row['outstanding']);
}
// function generated_on($row)
// {
//     return sql2date($row['created_date']);
// }
function generated_by($row)
{
    $row = get_user($row['created_by']);
    return $row['real_name'];
}
function prt_link($row)
{
    return print_document_link($row["id"], _("Print Settlemtn Report"), true, ST_SOSETTLEMENT, ICON_PRINT);
}

// ---------------------------------------------------------------------------------------------------
function select_link($row)
{
    rec_checkbox ($row);
}
// ---------------------------------------------------------------------------------------------------
function rec_checkbox($row)
{
    $name = "rec_" . $row["id"];
    $hidden = 'last[' . $row["id"] . ']';
    $value = $_SESSION['selected_settlements'][$row["id"]];
    return checkbox(null, $name, $value, true, _('Select this settlement')) . hidden($hidden, $value, false);
}
//
// Update the session value if respective checkbox value has changed.
//
function change_tpl_flag ($id)
{
    global $Ajax;
    $selected_value = check_value("rec_" . $id);
    $_SESSION['selected_settlements'][$id] = $selected_value;
    return true;
}
//20052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function uom($row) {
    return "Kg";
}
//20052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function status($row) {
    return get_status($row["id"]);
}
//20052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
function soref($row) {
    return get_jobref($row["id"]);
}

// ---------------------------------------------------------------------------------------------

$sql = get_sql_for_so_settlements();

$cols = array(
    _("#") => array(
        'fun' => 'trans_view',
        'ord' => ''
    ),
    _("Date") => array(
        'fun' => 'created_date',
        'type' => 'date'
    ),
    _("Supplier") => array(
        'fun' => 'supplier',
        'ord' => ''
    ),
    _("Balance") => array(
        'fun' => 'balance',
        'align' => 'right'
    ),
    _("Balance Return") => array(
        'fun' => 'balance_return',
        'align' => 'right'
    ),
    _("UOM") => array(
        'fun' => 'uom',
        'align' => 'right'
    ),
    _("Outstanding Amt.") => array(
        'fun' => 'outstanding',
        'align' => 'right'
    ),
//     _("Generated On") => array(
//         'fun' => 'generated_on'
//     ),
    _("Excess/Short") => array(
        'fun' => 'status'
    ),
    _("SO Ref.") => array(
        'fun' => 'soref'
    ),
    _("Generated By") => array(
        'fun' => 'generated_by'
    ),
    array(
        'insert' => true,'fun' => 'prt_link'
    ),_("Select") => array('align' => 'center', 'insert' => true, 'fun' => 'rec_checkbox')
    
);

// ---------------------------------------------------------------------------------------------------

$table = &new_db_pager('orders_tbl', $sql, $cols);

$table->width = "80%";

display_db_pager($table);

$id = find_submit('_rec_');
if ($id != - 1)
{
    change_tpl_flag($id);
}
// ---------------------------------------------------------------------------------------------------


start_table(TABLESTYLE_NOBORDER);
start_row();
submit_cells('DeleteSettlementReport', _("Delete Selected Settlement Report"),'',_('Click to delete settlement report'), false);
end_row();
end_table(1);


end_form();
end_page();
