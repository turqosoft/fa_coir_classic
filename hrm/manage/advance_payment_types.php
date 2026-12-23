<?php
/**********************************************************************
 * YIS::Added::16012017::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_ADVPYMTTYPES';

if (! @$_GET['popup'])
    $path_to_root = "../..";
else
    $path_to_root = "../..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

include_once ($path_to_root . "/hrm/manage/category_basic_rates_db.inc");
include_once ($path_to_root . "/hrm/manage/responsibility_wagetype_db.inc");

include_once ($path_to_root . "/hrm/manage/advance_payment_types_db.inc");

if (! @$_GET['popup'])
    page(_($help_context = "Advance Payment Types"));
    
check_db_has_wage_types("There are no wage types defined in the system");

simple_page_mode(true);
// ---------------------------------------------------------------------------------------------------
$input_error = 0;

if (get_post('RefreshInquiry')) {
    $Ajax->activate('price_table');
    $Ajax->activate('price_details');
    $Mode = 'RESET';
}

// ---------------------------------------------------------------------------------------------------

$action = $_SERVER['PHP_SELF'];
start_form(false, false, $action);

// ----------------------------------------------------------------------------------------------------

if ($Mode == 'ADD_ITEM' || $Mode == 'UPDATE_ITEM') {
    if (! $_POST['description']) {
        $input_error = 1;
        display_error(_("Description is required."));
        set_focus('description');
    } else 
        if (! check_num('dflt_rate', 0)) {
            $input_error = 1;
            display_error(_("The % rate entered must be numeric."));
            set_focus('dflt_rate');
        } else 
            if ($_POST['wage_type_id'] == $_POST['dflt_rate_of_wage_type_id']) {
                $input_error = 1;
                display_error(
                        _("Wage type and Calculation Wage type should be different."));
                set_focus('dflt_rate_of_wage_type_id');
            } else 
                if (! $_POST['deductable_rate']) {
                    $input_error = 1;
                    display_error(_("Deductable rate should be greater than 0."));
                    set_focus('deductable_rate');
                } else 
                    if (! check_num('deductable_rate', 0)) {
                        $input_error = 1;
                        display_error(_("Deductable rate should be numeric."));
                        set_focus('deductable_rate');
                    } else 
                        if ($_POST['deductable_rate'] <= 0) {
                            $input_error = 1;
                            display_error(_("Deductable rate should be greater than 0."));
                            set_focus('type_order');
                        }
    
    if ($input_error != 1) {
        if (! $_POST['dflt_rate_of_wage_type_id'])
            $parent_id = 0;
        else
            $parent_id = $_POST['dflt_rate_of_wage_type_id'];
        
        if ($selected_id != - 1) {
            // editing an existing price
            update_advance_payment_type($selected_id, 
                    $_POST['description'], $_POST['wage_type_id'], $_POST['dflt_rate'] ? $_POST['dflt_rate'] : 0, $parent_id,
                    $_POST['deductable'], input_num('deductable_rate'),
                    input_num('upper_limit'), input_num('lower_limit'));
            
            $msg = _("This advance payment type has been updated.");
        } else {
            add_advance_payment_type($_POST['description'], $_POST['wage_type_id'], $_POST['dflt_rate'] ? $_POST['dflt_rate'] : 0, $parent_id, 
                    $_POST['deductable'], input_num('deductable_rate'), 
                    input_num('upper_limit'), input_num('lower_limit'));
            $msg = _("The new advance payment type has been added.");
        }
        display_notification($msg);
        $Mode = 'RESET';
    }
}

// ------------------------------------------------------------------------------------------------------

if ($Mode == 'Delete') {
    // the link to delete a selected record was clicked
    delete_advance_payment_type($selected_id);
    display_notification(_("The selected advance payment type has been deleted."));
    $Mode = 'RESET';
}

if ($Mode == 'RESET') {
    $selected_id = - 1;
}

// ---------------------------------------------------------------------------------------------------

$advance_payment_type_list = get_advance_payment_type_list();

div_start('price_table');
start_table(TABLESTYLE, "width=80%");

$th = array(
        _("Description"),
        _("Wage Type"),
        _("Calculation"),
        _("Deductable"),
        _("Deductable Per Cycle"),
        _("Upper Limit"),
        _("Lower Limit"),
        "",
        ""
);
table_header($th);
$k = 0; // row colour counter
$calculated = false;
while ($myrow = db_fetch($advance_payment_type_list)) {
    
    alt_table_row_color($k);
    
    label_cell($myrow["description"]);
    //label_cell($myrow["wage_type_id"]);
    label_cell($myrow["wage_type"]);
    
    if ($myrow["dflt_rate_of_wage_type_id"])
        label_cell($myrow["dflt_rate"] . "% of " . $myrow["parent_wage_type"]);
    else if ($myrow["dflt_rate"] && $myrow["dflt_rate"] > 0)
        label_cell($myrow["dflt_rate"] . "% of Gross");
    else
        label_cell("NA");

    if ($myrow["is_deductable"] == 1)
        label_cell("Yes");
    else
        label_cell("No");
        
    if ($myrow["deductable_rate"] == 0)
        label_cell("NA");
    else
        label_cell($myrow["deductable_rate"] . "%");
    
    if ($myrow["upper_limit"] == 0)
        label_cell("NA");
    else
        label_cell($myrow["upper_limit"]);
    
    if ($myrow["lower_limit"] == 0)
        label_cell("NA");
    else
        label_cell($myrow["lower_limit"]);
    
    edit_button_cell("Edit" . $myrow['id'], _("Edit"));
    delete_button_cell("Delete" . $myrow['id'], _("Delete"));
    end_row();
}
end_table();
if (db_num_rows($advance_payment_type_list) == 0) {
    display_note(_("There are no advance payment types created."), 1);
}
div_end();
// ------------------------------------------------------------------------------------------------

echo "<br>";

if ($Mode == 'Edit') {
    $myrow = get_advance_payment_type($selected_id);
    error_log(sprintf(_("YIS::advance_payment_types.php::description:::: %s "), $myrow["description"]));
    $_POST['description'] = $myrow["description"];
    $_POST['wage_type_id'] = $myrow["wage_type_id"];
    $_POST['dflt_rate'] = $myrow["dflt_rate"];
    $_POST['dflt_rate_of_wage_type_id'] = $myrow["dflt_rate_of_wage_type_id"];
    $_POST['deductable'] = $myrow["is_deductable"];
    $_POST['deductable_rate'] = $myrow["deductable_rate"];
    $_POST['upper_limit'] = $myrow["upper_limit"];
    $_POST['lower_limit'] = $myrow["lower_limit"];
}

hidden('selected_id', $selected_id);
if (@$_GET['popup']) {
    hidden('_tabs_sel', get_post('_tabs_sel'));
    hidden('popup', @$_GET['popup']);
}
div_start('price_details');

start_table(TABLESTYLE2);
text_row_ex(_("Description:"), 'description', 50);
wagetype_list_row(_("Wage Type:"), 'wage_type_id', null, false);
start_row();
//text_cells_ex(_("Calculation:"), 'dflt_rate', 10, 10, null, "Factor", null, ' ' . "% of ");
amount_cells(_("Calculation:"), 'dflt_rate', null, null, ' ' . "% of ");
wagetype_list_cells(_(""), 'dflt_rate_of_wage_type_id', null, "Select One");
end_row();

check_row(_("Deductable:"), 'deductable');
//amount_row(_("Deductable Rate:"), 'deductable_rate');
amount_cells(_("Deductable Rate:"), 'deductable_rate', null, null, ' ' . "% Per Pay Cycle");


amount_row(_("Upper Limit:"), 'upper_limit');
amount_row(_("Lower Limit:"), 'lower_limit');

end_table(1);

submit_add_or_update_center($selected_id == - 1, '', 'both');
div_end();

end_form();
if (! @$_GET['popup'])
    end_page(@$_GET['popup'], false, false);
?>
        