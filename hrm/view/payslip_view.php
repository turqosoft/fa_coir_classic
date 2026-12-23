<?php
/**********************************************************************
 Copyright (C) YIS
 YIS::Modified::04022017::Use contribution from wage_type
 YIS::Modified::10022017::Show advance wage type description
 ***********************************************************************/
$page_security = 'SA_HCMANALYTIC';
$path_to_root = "../..";

include ($path_to_root . "/includes/session.inc");

page(_($help_context = "Payslip View"), true);

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");
include_once ($path_to_root . "/hrm/manage/responsibility_wagetype_db.inc");
include_once ($path_to_root . "/hrm/employee_advances_db.inc");

if (isset($_GET["ps_id"])) {
    $ps_id = $_GET["ps_id"];
}

$result = get_payslip($ps_id);

if (db_num_rows($result) != 1)
    display_db_error("duplicate payslip found", "");

$payslip = db_fetch($result);

display_heading(_("Payslip") . " #$ps_id");

echo "<br>";
start_table(TABLESTYLE, "width=80%");

$colspan1 = 3;
$colspan2 = 6;

/*
 * Payslip Header
 */
start_row();
label_cells(_("Employee"), $payslip['empl_name'],"class='tableheader2'", "colspan=5");
end_row();
start_row();
label_cells(_("Year"), $payslip['year'],"class='tableheader2'");
label_cells(_("Month"), $payslip['month'],"class='tableheader2'");
label_cells(_("Week"), $payslip['week'],"class='tableheader2'");
end_row();

start_row();
label_cells(_("Generated On"), sql2date($payslip['date_generated']), "class='tableheader2'");
label_cells(_("Approved On"), sql2date($payslip['date_approved']), "class='tableheader2'");
label_cells(_("Paid On"), sql2date($payslip['date_paid']), "class='tableheader2'");
end_row();

$attendance_result = get_attendance($payslip['empl_id'], $payslip['month'], $payslip['year']);
$attendance = db_fetch($attendance_result);

start_row();
label_cells(_("Leave Days"), $attendance['leave_days'],"class='tableheader2'");
label_cells(_("Loss Of Pay"), $attendance['lop'],"class='tableheader2'");
end_row();


// start_row();
// label_cells(_("Net Pay"), number_format2($payslip['total_net'], user_price_dec()), "class='tableheader2'");
// label_cells(_("Deductions"), number_format2($payslip['total_deduction'], user_price_dec()), "class='tableheader2'", "colspan=3");
// end_row();

end_table(1);
$total_amount = 0;

/*
 * Payslip Items
 */
$items = get_payslip_items($ps_id, 2);//First get only additions-ignore any employer contributions.
$th = array();
if (db_num_rows($items) == 0) {
    display_note(_("There are no pay slip items for this payment."));
} else {
    display_heading2(_("Payments"));
    echo "<br>";
    start_table(TABLESTYLE, "width=80%");
    
    $colcount = 0;
    $subtotal = 0;
    //First loop through the result to create headers-ignore any employer contributions.
    while ($item = db_fetch($items)) {
        error_log(sprintf(_("YIS::payslip_view.php::main()::paysliptype::%s, contribution::%s "), $item["wtdescription"], $item["contribution"]));
        if ($item["add_to_gross"] == 1 && $item["contribution"] == ORG)
        {
            $th[$colcount] = $item["wtdescription"];
            $colcount++;
            $subtotal += $item["amount"];
        }
        if ($item["contribution"] != ORG)
        {
            $th[$colcount] = $item["wtdescription"];
            $colcount++;
            $subtotal += $item["amount"];
        }
    }
    $th[$colcount] = "Sub Total";
    table_header($th);
    $k = 0;
    alt_table_row_color($k);
    //Now loop through the result to create values-ignore any employer contributions.
    $items1 = get_payslip_items($ps_id, 2);
    while ($item1 = db_fetch($items1)) {
        if ($item1["add_to_gross"] == 1 && $item1["contribution"] == ORG)
        {
            error_log("Printing amount :: " . $item1["amount"]);
            label_cell(number_format2($item1["amount"], user_price_dec()), " align=right");
            $total_amount += $item1["amount"];
        }
        if ($item1["contribution"] != ORG)
        {
            error_log("Printing amount :: " . $item1["amount"]);
            label_cell(number_format2($item1["amount"], user_price_dec()), " align=right");
            $total_amount += $item1["amount"];
        }
    }
    label_cell(number_format2($subtotal, user_price_dec()), " align=right");
    
    end_row();
//     label_row(_("Total"), number_format2($total_amount, user_price_dec()),
//                 "colspan=" . ($colcount) . " align=right", "align=right");
    
    end_table(1);
}



$items = get_payslip_items($ps_id, 1);//Now get deductions
$th = array();
if (db_num_rows($items) == 0) {
    display_note(_("There are no pay slip deductions for this payment."));
} else {
    display_heading2(_("Deductions"));
    echo "<br>";
    start_table(TABLESTYLE, "width=80%");

//    $total_amount = 0;
    $colcount = 0;
    $subtotal = 0;
    //First loop through the result to create headers
    while ($item = db_fetch($items)) {
        //Omit any organization contributions
        if ($item["contribution"] != ORG)
        {
            //For loan advances the description has to be brought from ADVANCE_PAYMENT_TYPES
            //In this case ref_id field won't be zero
            $header = "";
            if ($item["ref_id"] != 0)
            {
                //Get the advance_payment_type_id from ADVANCE_PAYMENTS using ref_id
                //Using the advance_payment_type_id got above get the description from ADVANCE_PAYMENT_TYPES
                $advance_payment_type = get_advance_payment_type($item["ref_id"]);
                $th[$colcount] = $advance_payment_type;
            } else {
                $th[$colcount] = $item["wtdescription"];
            }
            $colcount++;
            $subtotal += $item["amount"];
        }
    }
    $th[$colcount] = "Sub Total";
    table_header($th);
    $k = 0;
    alt_table_row_color($k);
    //Now loop through the result to create values
    $items1 = get_payslip_items($ps_id, 1);
    while ($item1 = db_fetch($items1)) {
        if ($item1["contribution"] != ORG)
        {
            label_cell(number_format2(abs($item1["amount"]), user_price_dec()), " align=right");
            $total_amount += $item1["amount"];
        }
    }
    label_cell(number_format2(abs($subtotal), user_price_dec()), " align=right");

    end_row();
//     label_row(_("Total"), number_format2($total_amount, user_price_dec()),
//             "colspan=" . ($colcount) . " align=right", "align=right");

    end_table(1);
}

start_table(TABLESTYLE, "width=80%");
start_row();
//label_row(_("Total"), number_format2($total_amount, user_price_dec()), "colspan=" . ($colcount) . " align=right", "align=right");
//label_cells(_("Total"), number_format2($total_amount, user_price_dec()),"class='tableheader2'");
label_cells(_("Total&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;"), number_format2($total_amount, user_price_dec()),"class='tableheader2',align='right'");
end_row();
end_table(1);

end_page(true, false, false, SA_TIMESHEETAPPROVE, $ps_id);
?>