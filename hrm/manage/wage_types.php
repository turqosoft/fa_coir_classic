<?php
/**********************************************************************
 * YIS::Added::30122016::Ticket#137::HCM&Payroll Enhancements
 * YIS::Modified::11022017::Payable account code selection for employer contribution
 * YIS::Modified::22022017::Ticket#185-Payroll -> Wage Types - Not able to ignore Payment GL account.
 * 01042020::Bug #236-Bug in Advance payment processing in payroll
***********************************************************************/
$page_security = 'SA_WAGETYPES';
$path_to_root = "../..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Wage Types"));

include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/hrm/manage/wage_types_db.inc");

simple_page_mode(true);



if ($Mode=='ADD_ITEM' || $Mode=='UPDATE_ITEM')
{

    $input_error = 0;

    if (strlen($_POST['description']) == 0)
    {
        $input_error = 1;
        display_error(_("The wage type description cannot be empty."));
        set_focus('description');
    } else if (!$_POST['account_code']) {
        $input_error = 1;
        display_error(_("Select a GL account."));
        set_focus('account_code');
    }
    

    if ($input_error != 1)
    {
        if ($selected_id != -1)
        {
            update_wage_type($selected_id, $_POST['description'], $_POST['account_code'], 
                    $_POST['oper_type'], $_POST['add_to_gross'], $_POST['contribution'], $_POST['payment_account_code'],
                    $_POST['calculation']);
            $note = _('Selected wage type has been updated');
        }
        else
        {
        	if($_POST['description'])
        	{
        		$des = $_POST['description'];
        		$result = db_query("SELECT * FROM ".TB_PREF."wage_types WHERE description ='$des'");
        		if(db_num_rows($result) == 0){
           
        			add_wage_type($_POST['description'], $_POST['account_code'], 
                    $_POST['oper_type'], $_POST['add_to_gross'], $_POST['contribution'], $_POST['payment_account_code'],
        			        $_POST['calculation']);
           		    $note = _('New wage type has been added');
        		}
        		else {
        			display_error('Wage type already exists');
        		}
       		 }
        	}

        display_notification($note);
        $Mode = 'RESET';
    }
}

if ($Mode == 'Delete')
{

    $cancel_delete = 0;

    // PREVENT DELETES IF DEPENDENT RECORDS IN 'emp_types_wage_types'

    if (key_in_foreign_table($selected_id, 'resp_wage_types', 'wage_type_id'))
    {
        $cancel_delete = 1;
        display_error(_("Cannot delete this wage type because employees types have been associated with this type."));
    }
    if ($cancel_delete == 0)
    {
        delete_wage_type($selected_id);

        display_notification(_('Selected wage type has been deleted'));
    }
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
$result = get_all_wage_types(check_value('show_inactive'));

start_form();

start_table(TABLESTYLE, "width=60%");

$th = array(_("Wage Type"), _("GL Account"), _("Payment"), _("Add to Gross"), 
        _("Contribution"), _("Calculation"), _("Payment GL Account"), "", "");
inactive_control_column($th);

table_header($th);
$k = 0;
global $calculation_type;
global $payout_frequency;

while ($myrow = db_fetch($result))
{
    alt_table_row_color($k);

    label_cell($myrow["description"]);
    label_cell("(" . $myrow["account_code"] . ")" . $myrow["account"]);
    if ($myrow["oper_type"] == 1)
        label_cell("Add");
    else 
        label_cell("Deduct");

    if ($myrow["add_to_gross"] == 1)
        label_cell("Yes");
    else
        label_cell("No");
        
    if ($myrow["contribution"] == 1)
        label_cell("Employer");
    else
        label_cell("Employee");
      
        error_log("Calculation:: " . $myrow["calculation"]);
        error_log($calculation_type[$myrow["calculation"]]);
        error_log("Frequency :: " . $payout_frequency[$myrow["calculation"]]);
    if ($myrow["calculation"] != 0)
        label_cell($calculation_type[$myrow["calculation"]]);
    else 
        label_cell("NA");
        
    if ($myrow["payment_account_code"])
        label_cell("(" . $myrow["payment_account_code"] . ")" . $myrow["payment_account"]);
    else 
        label_cell("NA");
        
    inactive_control_cell($myrow["id"], $myrow["inactive"], 'wage_types', 'id');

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
        $myrow = get_wage_type($selected_id);
        $_POST['description']  = $myrow["description"];
        $_POST['account_code']  = $myrow["account_code"];
        $_POST['oper_type']  = $myrow["oper_type"];
        $_POST['add_to_gross']  = $myrow["add_to_gross"];
        $_POST['contribution']  = $myrow["contribution"];
        $_POST['payment_account_code']  = $myrow["payment_account_code"];
        $_POST['calculation']  = $myrow["calculation"];
    }
    hidden("selected_id", $selected_id);
}

text_row_ex(_("Wage Type:"), 'description', 30);
gl_all_accounts_list_row(_("Account GL Code:"), 'account_code', null, false, false, _('Select One'));

add_deduct_list_row(_("Payment:"), 'oper_type');

check_row(_("Add to Gross:"), 'add_to_gross');

payout_calculation_type_list_row(_("Calculation Mode:"), 'calculation');


contribution_list_row(_("Contribution Part:"), 'contribution',true);
if(list_updated(contribution)){
	$Ajax->activate('wage_details');
}
//----------------------------------------------
div_start('wage_details');
if ($_POST['contribution'] == 1)
	gl_all_accounts_list_row(_("Payment Account GL Code(For Employer Contribution Only):"), 'payment_account_code', null, false, false, _('Select One'));
	
	else
		hidden('payment_account_code', $_POST['payment_account_code']);
//----------------------------------------------
div_end();
		
end_table(1);

submit_add_or_update_center($selected_id == -1, '', 'both');

end_form();
end_page();
?>