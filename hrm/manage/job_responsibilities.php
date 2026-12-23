<?php
/**********************************************************************
 * YIS::Added::29122016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_JOBRESPS';
$path_to_root = "../..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Job Responsibilities"));

include_once($path_to_root . "/includes/ui.inc");
//include_once($path_to_root . "/hrm/includes/db/hrm_manage_db.inc");

simple_page_mode(true);

function get_all_job_responsibilities($all=false)
{
    $sql = "SELECT jr.*, rt.description as rtdescription FROM ".TB_PREF."job_responsibilities jr, ".TB_PREF."responsibility_types rt WHERE jr.resp_type_id = rt.id";
    
    
    
    //$sql = "SELECT * FROM ".TB_PREF."job_responsibilities";
    if (!$all)
        $sql .= " AND !jr.inactive";
    
        //error_log(sprintf(_("YIS::job_responsibility.php::get_all_job_responsibilities()::SQL:: %s "), $sql));

        return db_query($sql, "could not get all job responsibilities");
}
function get_job_responsibility($selected_id)
{
    $sql = "SELECT * FROM ".TB_PREF."job_responsibilities WHERE id = ".db_escape($selected_id);
    //error_log(sprintf(_("YIS::designation.php::get_emp_designation()::SQL:: %s "), $sql));
    $result = db_query($sql,"The job responsibility could not be found");
    return db_fetch($result);
}

function add_job_responsibility($description, $resp_type_id)
{
    $sql = "INSERT INTO ".TB_PREF."job_responsibilities (description, resp_type_id) VALUES (".db_escape($description) . "," . db_escape($resp_type_id) . ")";
    error_log(sprintf(_("YIS::job_responsibility.php::add_job_responsibility()::SQL:: %s "), $sql));
   	db_query($sql,"The job responsibility could not be added");
}
function update_job_responsibility($selected_id, $description, $resp_type_id)
{
    $sql = "UPDATE ".TB_PREF."job_responsibilities SET description=".db_escape($description).", resp_type_id=".db_escape($resp_type_id)." WHERE id = ".db_escape($selected_id);
   	db_query($sql,"The job responsibility could not be updated");
}
function delete_job_responsibility($selected_id)
{
    $sql = "DELETE FROM ".TB_PREF."job_responsibilities WHERE id = ".db_escape($selected_id);
   	db_query($sql,"The job responsibility could not be deleted");
}


if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM')
{

    $input_error = 0;

    if (strlen($_POST['description']) == 0)
    {
        $input_error = 1;
        display_error(_("The job responsibility description cannot be empty."));
        set_focus('description');
    } else if (!$_POST['resp_type']) {
        $input_error = 1;
        display_error(_("Select a responsibility type."));
        set_focus('resp_type');
    }
    
    if ($input_error != 1)
    {
        if ($selected_id != -1)
        {
            update_job_responsibility($selected_id, $_POST['description'], $_POST['resp_type'] );
            $note = _('Selected job responsibility has been updated');
        }
        else
        {
            add_job_responsibility($_POST['description'], $_POST['resp_type']);
            $note = _('New job responsibility has been added');
        }

        display_notification($note);
        $Mode = 'RESET';
    }
}

if ($Mode == 'Delete')
{

    $cancel_delete = 0;

    // PREVENT DELETES IF DEPENDENT RECORDS IN 'employee'

    if (key_in_foreign_table($selected_id, 'employee', 'resp_id'))
    {
        $cancel_delete = 1;
        display_error(_("Cannot delete this job responsibility because employees have been associated with this type."));
    }
    if ($cancel_delete == 0)
    {
        delete_job_responsibility($selected_id);

        display_notification(_('Selected job responsibility has been deleted'));
    } //end if Delete designation
    $Mode = 'RESET';
}

if ($Mode == 'RESET')
{
    $selected_id = -1;
    $sav = get_post('show_inactive');
    unset($_POST);
    $_POST['show_inactive'] = $sav;
}

//-------------------------------------------------------------------------------------------------
$result = get_all_job_responsibilities(check_value('show_inactive'));

start_form();
start_table(TABLESTYLE, "width=30%");

$th = array(_("Job Responsibilities"), _("Responsibility Type"), "", "");
inactive_control_column($th);

table_header($th);
$k = 0;

while ($myrow = db_fetch($result))
{

    alt_table_row_color($k);

    label_cell($myrow["description"]);
    label_cell($myrow["rtdescription"]);

    inactive_control_cell($myrow["id"], $myrow["inactive"], 'job_responsibilities', 'id');

    edit_button_cell("Edit".$myrow["id"], _("Edit"));
    delete_button_cell("Delete".$myrow["id"], _("Delete"));
    end_row();
}

inactive_control_row($th);
end_table();
echo '<br>';

//-------------------------------------------------------------------------------------------------

start_table(TABLESTYLE2);

if ($selected_id != -1)
{
    if ($Mode == 'Edit') {
        //editing an existing employee type
        $myrow = get_job_responsibility($selected_id);
        $_POST['description']  = $myrow["description"];
        $_POST['resp_type']  = $myrow["resp_type_id"];
    }
    hidden("selected_id", $selected_id);
}

text_row_ex(_("Employee Type:"), 'description', 30);

responsibility_type_list_row(_("Responsibility Type: "), 'resp_type', null,	_('Select One'), false);

end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();

end_page();
?>