<?php
/**********************************************************************
 * YIS::Added::30122016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_WAGETYPPYMTVIEW';
$path_to_root = "../..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/ui.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

page(_($help_context = "Wage Type Payments Inquiry"), false, false, "", $js);

// ---------------------------------------------------------------------------------------------------

if (get_post('RefreshInquiry')) {
    $Ajax->activate('price_table');
}
// ---------------------------------------------------------------------------------------------------

$action = $_SERVER['PHP_SELF'];
start_form(false, false, $action);

if (! @$_GET['popup']) {
    echo "<center>";
    echo "<table>";
    echo start_row();
    
    echo date_cells(_("From:"), 'from_date', '', null, - 7);
    echo date_cells(_("To:"), 'to_date', '', null, + 1);
    wagetype_list_cells(_("Wage Type:"), 'wage_type', null,
            _('All Types'), false);
    echo submit_cells('RefreshInquiry', _("List Payments"), '', 
            _('List Wage Type Payments'), 'default');
    
    echo end_row();
    echo "</table>";
    echo "<hr></center>";
} else
    br(2);
    
// ----------------------------------------------------------------------------------------------------
$timesheet_entries = get_wage_type_payments_between($_POST['from_date'], $_POST['to_date'], $_POST['wage_type']);

div_start('price_table');
start_table(TABLESTYLE, "width=75%");

$th = array(
        _("Date"),
        _("Employee"),
        _("Wage Type"),
        _("Amount")
);
table_header($th);
$k = 0; // row colour counter
$total = 0;
while ($myrow = db_fetch($timesheet_entries)) {
    alt_table_row_color($k);
    label_cell(sql2date($myrow["date_paid"]));
    label_cell("(" . $myrow["empl_code"] . ") " . $myrow["empl_name"]);
    label_cell($myrow["wage_type"]);
    qty_cell(abs($myrow["amount"]));
    end_row();
    $total += abs($myrow["amount"]);
}
end_table();
if (db_num_rows($timesheet_entries) == 0) {
    display_note(_("There are no wage type payments for this period."), 1);
}

start_table();
label_row(_("Total Amount  :"), formatInIndianStyle($total));
end_table();
div_end();
// ------------------------------------------------------------------------------------------------

end_form();
if (! @$_GET['popup'])
    end_page(@$_GET['popup'], false, false);
?>
        