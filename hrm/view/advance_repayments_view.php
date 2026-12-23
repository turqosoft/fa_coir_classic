<?php
/**********************************************************************
 Copyright (C) YIS
***********************************************************************/
$page_security = 'SA_HCMANALYTIC';
$path_to_root = "../..";

include ($path_to_root . "/includes/session.inc");

page(_($help_context = "Employee Advance Repayment View"), true);

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");

include_once ($path_to_root . "/hrm/employee_advances_db.inc");

if (isset($_GET["apr_id"])) {
    $apr_id = $_GET["apr_id"];
}

$items = get_advance_repayment_list($apr_id);

div_start('price_table');
start_table(TABLESTYLE, "width=70%");

$th = array(
        _("Repayment Date"),
        _("Amount"),
        _("Charges")
);
table_header($th);
$k = 0; // row colour counter
$total = 0; $total_charges = 0;
while ($myrow = db_fetch($items)) {

    alt_table_row_color($k);

    label_cell(sql2date($myrow["date_repaid"]));
    amount_cell($myrow["amount"]);
    $total += $myrow["amount"];
    amount_cell($myrow["amount_charges"]);
    $total_charges += $myrow["amount_charges"];
    end_row();
}
end_table();
if (db_num_rows($items) == 0) {
    display_note(_("There are no repayments for this advance."), 1);
} else {
    start_table();
    label_row("Amount  : ", $total);
    label_row("Charges : ", $total_charges);
    label_row("Total&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;: ", $total + $total_charges);
    end_table();
}


div_end();

end_page(true, false, false, SA_HRMANALYTIC, $emp_id);
?>