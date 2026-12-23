<?php
/**********************************************************************
 Copyright (C) YIS
 YIS::Added::06022017::Ticket#137-HR & Payroll Enhancements
 14052020::Bug #261 - Issues with Payroll Advance Payment deduction during salary cycle
 ***********************************************************************/
$page_security = 'SA_PAYSLIPMODIFY';
$path_to_root = "..";
include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/payslip_db.inc");
$js = "";
if ($use_date_picker)
    $js .= get_js_date_picker();
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);

page(_($help_context = "Modify Payslip"), false, false, "", $js);

if (isset($_GET['ModifyPayslipId']))
{
    $selected_id = $_GET['ModifyPayslipId'];
    $_POST['selected_ps_id'] = $_GET['ModifyPayslipId'];
    
    check_payslip_is_approved($_GET['ModifyPayslipId'], "Cannot modify approved payslips.");
}


simple_page_mode(true);
//----------------------------------------------------------------------------------------

function payslip_controls($ps_id)
{
    
    $payslip_info = db_fetch(get_payslip($ps_id));
    
    
    start_form();
    
    start_outer_table(TABLESTYLE2);
    table_section(1);
    table_section_title(_("Employee Details"));
    label_row(_("Employee Code"), $payslip_info["empl_code"]);
    label_row(_("Employee Name"), $payslip_info["empl_name"]);
    hidden('selected_ps_id');
    
    table_section(2);
    table_section_title(_("Pay Details"));
    label_row(_("Year"), $payslip_info["year"]);
    label_row(_("Month"), $payslip_info["month"]);
    label_row(_("Week"), $payslip_info["week"]);
    label_row(_("Generated On"), sql2date($payslip_info["date_generated"]));
    
    end_outer_table(1);
    
    
    start_outer_table(TABLESTYLE2);
    table_section(1);
    table_section_title(_("Payments"));
    $payslip_details = get_payslip_items($ps_id, $additions=2);
    while($payslip_item = db_fetch_assoc($payslip_details)) {
        text_row($payslip_item["wtdescription"], $payslip_item["wtdescription"], $payslip_item["amount"], 15, 15);
    }
    
    table_section(2);
    table_section_title(_("Deductions"));
    $payslip_details = get_payslip_items($ps_id, $additions=1);
    while($payslip_item = db_fetch_assoc($payslip_details)) {
        text_row($payslip_item["wtdescription"], $payslip_item["wtdescription"], abs($payslip_item["amount"]), 15, 15);
    }
    end_outer_table(1);
    
    div_start('details');
    start_outer_table(TABLESTYLE2);
    table_section(1);
    
    $_POST['total_net'] = $payslip_info["total_net"];
    $_POST['total_deduction'] = $payslip_info["total_deduction"];
    
    hidden('total_net');
    hidden('total_deduction');
    
    table_section_title(_("Net Pay"));
    label_row(_(""), $_POST['total_net']);
    table_section(2);
    table_section_title(_("Deduction"));
    label_row(_(""), $_POST['total_deduction']);
    end_outer_table(1);
    div_end();
    
    submit_center('ModifyPayslip', _("Update"), true, '', 'default');
}

//14052020::Bug #261 - Issues with Payroll Advance Payment deduction during salary cycle
if (isset($_POST['ModifyPayslip'])) {
    //Get the list of payslip items
    $payslip_details = get_payslip_items($_POST['selected_ps_id'], $additions=0);//Get all payslip items
//     while($payslip_item = db_fetch_assoc($payslip_details)) {
//         if (!input_num($payslip_item["wtdescription"])){
//             display_error(_($payslip_item["wtdescription"] . " cannot be empty and should be numeric."));
//             set_focus($payslip_item["wtdescription"]);
//             return false;
//         }
//     }
    
    $payslip_details = get_payslip_items($_POST['selected_ps_id'], $additions=0);//Get all payslip items
    $payments = 0;
    $deductions = 0;
    while($payslip_item = db_fetch_assoc($payslip_details)) {
        error_log(" Wage type ID:::: " . $payslip_item["wage_type_id"] . " ---- Amount ::: " . $payslip_item["amount"]);
        if ($payslip_item["amount"] > 0) {
            if ($payslip_item["contribution"] != ORG)
                $payments += input_num($payslip_item["wtdescription"]);
                error_log(" In 1....");
                error_log("Updating payslip:: wage_type_id = " . $payslip_item["wage_type_id"] . "  --- Payment ::: " . input_num($payslip_item["wtdescription"]));
                update_payslip_item($_POST['selected_ps_id'], $payslip_item["wage_type_id"],$_POST[$payslip_item["wtdescription"]]);//Paymets
        } else {
            if ($payslip_item["contribution"] != ORG)
                $deductions += input_num($payslip_item["wtdescription"]);
                error_log(" In 2....");
                error_log("Updating payslip:: wage_type_id = " . $payslip_item["wage_type_id"] . "  --- Payment ::: " . input_num($payslip_item["wtdescription"]));
                
            update_payslip_item($_POST['selected_ps_id'], $payslip_item["wage_type_id"],-1 * $_POST[$payslip_item["wtdescription"]]);//Deductions
        }
        
        
//         if ($payslip_item["oper_type"] == 1)
//         {
//             if ($payslip_item["contribution"] != ORG)
//                 $payments += input_num($payslip_item["wtdescription"]);
//             error_log(" In 1....");
//             error_log("Updating payslip:: wage_type_id = " . $payslip_item["wage_type_id"] . "  --- Payment ::: " . input_num($payslip_item["wtdescription"]));
//             update_payslip_item($_POST['selected_ps_id'], $payslip_item["wage_type_id"],$_POST[$payslip_item["wtdescription"]]);//Paymets
//         }
//         else 
//         {
//             error_log(" In 2....");
//             if ($payslip_item["contribution"] != ORG)
//                 $deductions += input_num($payslip_item["wtdescription"]);
//                 error_log("Updating payslip:: wage_type_id = " . $payslip_item["wage_type_id"] . "  --- Payment ::: " . input_num($payslip_item["wtdescription"]));
//             update_payslip_item($_POST['selected_ps_id'], $payslip_item["wage_type_id"],-1 * $_POST[$payslip_item["wtdescription"]]);//Deductions
//         }
    }
    $_POST['total_net'] = $payments - $deductions;
    $_POST['total_deduction'] = $deductions;
    $Ajax->activate('details');
    
    //Update the payslip with the new net and deduction
    update_payslip($_POST['selected_ps_id'], $payments - $deductions, $deductions);
    display_notification_centered(_("Selected pay slip has been updated."));
}
//----------------------------------------------------------------------------------------

payslip_controls($_POST['selected_ps_id']);

end_page();

?>