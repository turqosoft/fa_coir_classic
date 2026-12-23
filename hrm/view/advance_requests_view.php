<?php
/**********************************************************************
 Copyright (C) YIS
 YIS::Modify::07022017::Fetch details using id
 ***********************************************************************/
$page_security = 'SA_HCMANALYTIC';
$path_to_root = "../..";

include ($path_to_root . "/includes/session.inc");

page(_($help_context = "Employee Advance Requests View"), true);

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");

include_once ($path_to_root . "/hrm/employee_advances_db.inc");

if (isset($_GET["emp_id"])) {
    $emp_id = $_GET["emp_id"];
    $items = get_advance_request_list($emp_id);
}
if (isset($_GET["trans_id"])) {
    $trans_id = $_GET["trans_id"];
    $items = get_advance_request_list(null, $trans_id);
}



div_start('price_table');
start_table(TABLESTYLE, "width=70%");

$th = array(
        _("Employee"),
        _("Advance Type"),
        _("Requested On"),
        _("Approved On"),
        _("Paid On"),
        _("Amount"),
        _("Repaid"),
        _("Balance")
);
table_header($th);
$k = 0; // row colour counter
while ($myrow = db_fetch($items)) {

    alt_table_row_color($k);

    label_cell($myrow["empl_name"]);
    label_cell($myrow["paymenttype"]);
    label_cell(sql2date($myrow["date_request"]));
    label_cell(sql2date($myrow["date_approved"]));
    label_cell(sql2date($myrow["date_paid"]));
    amount_cell($myrow["amount"]);
    amount_cell($myrow["amount_repaid"]);
    amount_cell($myrow["amount"] - $myrow["amount_repaid"]);
    
    end_row();
}
end_table();
if (db_num_rows($items) == 0) {
    display_note(_("There are no advances for this employee."), 1);
}
div_end();

end_page(true, false, false, SA_TIMESHEETAPPROVE, $emp_id);
?>