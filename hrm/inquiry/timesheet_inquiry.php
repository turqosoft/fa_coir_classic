<?php
/**********************************************************************
 * YIS::Added::30122016::Ticket#137::HCM&Payroll Enhancements
 * 01052019::Feature #45-Add Hours column in Timesheet inquiry
 ***********************************************************************/
$page_security = 'SA_TIMESHEETVIEW';
$path_to_root = "../..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/hrm/timesheet_db.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/includes/ui/ui_view.inc");

$js = "";
if ($use_popup_windows)
    $js .= get_js_open_window(800, 500);
if ($use_date_picker)
    $js .= get_js_date_picker();

page(_($help_context = "Timesheet Inquiry"), false, false, "", $js);

// ---------------------------------------------------------------------------------------------------

if (get_post('RefreshInquiry')) {
    $Ajax->activate('price_table');
    $Ajax->activate('price_details');
    resetUi();
    $Mode = 'RESET';
}

function resetUi ()
{
    $_POST['empl_code'] = 0;
    $_POST['stock_id'] = 0;
    $_POST['resp_id'] = 0;
    $_POST['qty'] = 0;
}
function job_view($row)
{
    $viewer = "hrm/view/timesheet_view.php";
    return viewer_link($row['id'], $viewer."?ts_id=".$row['id']);
}

// ---------------------------------------------------------------------------------------------------
$input_error = 0;

// ---------------------------------------------------------------------------------------------------

$action = $_SERVER['PHP_SELF'];
start_form(false, false, $action);

if (! @$_GET['popup']) {
    echo "<center>";
    echo "<table>";
    echo start_row();
    
    echo date_cells(_("From:"), 'from_date', '', null, '');
    echo date_cells(_("To:"), 'to_date', '', null, + 1);
    //responsibility_list_cells(_("Job Responsibility:"), 'job_resp_type', null, _('All Types'), false);
    employee_list_cells(_("Employee: "), 'empl_id', null,	_('All Employees'), false);
    echo submit_cells('RefreshInquiry', _("List Entries"), '', 
            _('List Timesheet Entries'), 'default');
    
    echo end_row();
    echo "</table>";
    echo "<hr></center>";
} else
    br(2);
    
// ----------------------------------------------------------------------------------------------------
//$timesheet_entries = get_timesheet_inquiry($_POST['from_date'], $_POST['to_date']);
$timesheet_entries_sql = get_sql_for_timesheet_list($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
error_log($timesheet_entries_sql);
$timesheet_entries = db_query($timesheet_entries_sql, "Could not get time sheet entries.");
    
div_start('price_table');
start_table(TABLESTYLE, "width=75%");
$th = array(
		_("Timesheet ID"),
        _("Date"),
        _("Employee"),
        _("Category"),
        _("Product"),
        _("Rate"),_("per"),_("Length"),_("Width"),_("Unit"),
        _("Quantity"),
        _("Q Unit"),
        _("Net Quantity"),_("Hours"),
        _("Job"),_("Contribution %"),_("Amount"),_("Net Amount"),
        _("Approved")
);
table_header($th);
$k = 0; // row colour counter
$calculated = false;
while ($myrow = db_fetch($timesheet_entries)) {
    
    alt_table_row_color($k);
    //label_cell($myrow["id"]);
    label_cell(job_view($myrow));
    label_cell(sql2date($myrow["job_date"]));
    label_cell("(" . $myrow["empl_code"] . ") " . $myrow["empl_name"]);
    $category = get_category_name($myrow["item_category"]);
    label_cell( $category);
    label_cell( $myrow["item_description"]);
    
    amount_cell($myrow["job_rate"]);
    global $ts_units_array;
    label_cell( $myrow['rate_measure']);
    label_cell( $myrow["length"]);
    label_cell( $myrow["width"]);
    
    label_cell( $myrow['dim_measure']);
    
    qty_cell($myrow["quantity"]);
    label_cell($ts_units_array[$myrow["units"]]);
    
    $mapped_conversion_factor = get_mapped_conversion_factor($myrow['dim_measure'], $myrow['rate_measure']);
    $converted_length = $mapped_conversion_factor * $myrow["length"];
    $converted_width  = $mapped_conversion_factor * $myrow["width"];
    if($myrow["quantity"] == 0 || $myrow["quantity"] < 0)
    {
        $total_quantity = $converted_length * $converted_width;
    }
    else if($myrow["length"] == 0 || $myrow["width"] == 0 ){
        $total_quantity = $myrow["quantity"];
    }
    else if($myrow["length"] > 0 && $myrow["width"] > 0
            && $myrow["quantity"] > 0){
        $total_quantity = $converted_length * $converted_width * $myrow["quantity"];
    }
    label_cell( $total_quantity . "  " . $myrow['rate_measure']);
    
    label_cell( $myrow["work_hours"]);
    
    $jobid = get_job_responsibility($myrow["job_id"]);
    $jon_name = $jobid['description'];
    label_cell( $jon_name);
        
    label_cell( $myrow['contribution']);
    
    amount_cell($myrow["pay_amount"]);
    amount_cell($myrow["amount"]);
    
    if ($myrow["approved"] == 0)
        label_cell("");
    else
        label_cell("Yes");
    
    
}
end_table();
if (db_num_rows($timesheet_entries) == 0) {
    display_note(_("There are no timesheet entries for this period."), 1);
}
div_end();
end_form();
if (! @$_GET['popup'])
    end_page(@$_GET['popup'], false, false);
?>
        