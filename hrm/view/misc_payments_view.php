<?php
/**********************************************************************
 Copyright (C) YIS
 ***********************************************************************/
$page_security = 'SA_HCMANALYTIC';
$path_to_root = "../..";

include ($path_to_root . "/includes/session.inc");

page(_($help_context = "Miscellaneous Payments View"), true);

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");

if (isset($_GET["emp_id"])) {
    $emp_id = $_GET["emp_id"];
}
if (isset($_GET["from_date"])) {
    $from_date = $_GET["from_date"];
}
if (isset($_GET["to_date"])) {
    $to_date = $_GET["to_date"];
}


$items = get_misc_pay_between($from_date, $to_date, $emp_id);

div_start('price_table');
start_table(TABLESTYLE, "width=70%");

$th = array(
        _("Employee"),
        _("Payment Type"),
        _("Rate"),
        _("Fixed Amount"),
        _("Payment Week"),
        _("Amount"),
        _("Approved"),
        _("Paid")
);
table_header($th);
$k = 0; // row colour counter
while ($myrow = db_fetch($items)) {

    alt_table_row_color($k);

    label_cell("(" . $myrow["empcode"] . ")" . $myrow["empname"]);
    label_cell($myrow["wagetype"]);
    amount_cell($myrow["rate"]);
    amount_cell($myrow["fixed_amount"]);
    label_cell($myrow["payslip_week"]);
    amount_cell($myrow["payment_amount"]);
    if ($myrow["approved"] == 1)
        label_cell("Yes");
    else 
        label_cell("No");
    if ($myrow["paid"] == 1)
        label_cell("Yes");
    else
        label_cell("No");
    
    end_row();
}
end_table();
if (db_num_rows($items) == 0) {
    display_note(_("There are no advances for this employee."), 1);
}
div_end();

end_page(true, false, false, SA_TIMESHEETAPPROVE, $emp_id);
?>