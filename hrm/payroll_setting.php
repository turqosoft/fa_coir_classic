<?php
/**********************************************************************
  ***********************************************************************/
$page_security = 'SA_GLSETUP';
$path_to_root="..";
include($path_to_root . "/includes/session.inc");

page(_($help_context = "Payroll Setting"));

include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/includes/data_checks.inc");

include_once($path_to_root . "/admin/db/company_db.inc");

//-------------------------------------------------------------------------------------------------
//10072017::Ticket#333-Show HSN code in sales and purchase transaction reports
function can_process()
{
	if (!check_num('no_days', 0, 31))
	{
		display_error(_("The Number of Days must be between 0 and 31."));
		set_focus('no_days');
		return false;
	}
	
// 	if (!check_num('po_over_charge', 0, 100))
// 	{
// 		display_error(_("The invoice over-charge allowance must be between 0 and 100."));
// 		set_focus('po_over_charge');
// 		return false;
// 	}
	
// 	if (!check_num('past_due_days', 0, 100))
// 	{
// 		display_error(_("The past due days interval allowance must be between 0 and 100."));
// 		set_focus('past_due_days');
// 		return false;
// 	}
	
// 	if (!check_num('hsn_size', 0, 20))
// 	{
// 		display_error(_("HSN Size must be between 0 and 20."));
// 		set_focus('hsn_size');
// 		return false;
// 	}
	
// 	$grn_act = get_company_pref('grn_clearing_act');
// 	if ((get_post('grn_clearing_act') != $grn_act) && db_num_rows(get_grn_items(0, '', true)))
// 	{
// 		display_error(_("Before GRN Clearing Account can be changed all GRNs have to be invoiced"));
// 		$_POST['grn_clearing_act'] = $grn_act;
// 		set_focus('grn_clearing_account');
// 		return false;
// 	}
// 	if (!is_account_balancesheet(get_post('retained_earnings_act')) || is_account_balancesheet(get_post('profit_loss_year_act')))
// 	{
// 		display_error(_("The Retained Earnings Account should be a Balance Account or the Profit and Loss Year Account should be an Expense Account (preferred the last one in the Expense Class)"));
// 		return false;
// 	}
	return true;
}

//-----------------
if (isset($_POST['submit']) && can_process())
{
	update_company_prefs( get_post( array( 'weekly_offs', 'holidays',
			'use_days', 'no_days','no_week_days', 'pf_status', 'basic_pf', 'pf_contribution',
			'pf_override', 'empl_contribution', 'emplr_contribution', 'esi_min','empl_esi_contribution','emplr_esi_contribution','emplr_ctc',
			'individual_override')));
	
	display_notification(_("The general GL setup has been updated."));
	
} /* end of if submit */

//-------------------------------------------------------------------------------------------------

start_form();

$myrow = get_company_prefs();
$_POST['weekly_offs']  = $myrow["weekly_offs"];
$_POST['holidays']  = $myrow["holidays"];
$_POST['use_days']  = $myrow["use_days"];
$_POST['no_days']  = $myrow["no_days"];
$_POST['no_week_days']  = $myrow["no_week_days"];
$_POST['pf_status'] = $myrow["pf_status"];
$_POST['basic_pf'] = $myrow["basic_pf"];
$_POST['pf_contribution'] = $myrow["pf_contribution"];
$_POST['pf_override'] = $myrow["pf_override"];
$_POST['empl_contribution']  = $myrow["empl_contribution"];
$_POST['emplr_contribution']  = $myrow["emplr_contribution"];
$_POST['esi_min'] = $myrow["esi_min"];
$_POST['empl_esi_contribution'] = $myrow["empl_esi_contribution"];
$_POST['emplr_esi_contribution'] = $myrow["emplr_esi_contribution"];
$_POST['emplr_ctc']  = $myrow["emplr_ctc"];
$_POST['individual_override']  = $myrow["individual_override"];
//----------------------------------------------------------------########33

//--------------edit------------------------------------------------------------------------------
start_outer_table(TABLESTYLE2);

table_section(1);

table_section_title(_("Pay Setting"));
yesno_list_row(_("Include Weekly Offs:"), 'weekly_offs', null, "", "", false);
yesno_list_row(_("Include Holidays:"), 'holidays', null, "", "", false);
yesno_list_row(_("Use No.of Days in Month:"), 'use_days', null, "", "", false);
text_row(_("No.of Days in Month:"), 'no_days', $_POST['no_days'], 12, 12);
text_row(_("Workdays in Week:"), 'no_week_days', $_POST['no_week_days'], 12, 12);

//---------------

table_section_title(_("Provident Fund Setting"));
yesno_list_row(_("PF Status:"), 'pf_status', null, "", "", false);
text_row(_("Statutory Minimum Basic for PF:"), 'basic_pf', $_POST['basic_pf'], 12, 12);
yesno_list_row(_("Employee PF Contribution Included in CTC:"), 'pf_contribution', null, "", "", false);
yesno_list_row(_("Allow Individual PF Override:"), 'pf_override', null, "", "", false);
text_row(_("Employee PF Contribution:"), 'empl_contribution', $_POST['empl_contribution'], 12, 12);
text_row(_("Employer PF Contribution:"), 'emplr_contribution', $_POST['emplr_contribution'], 12, 12);

//---------------

table_section_title(_("ESI Setting"));

text_row(_("Statutory Minimum Monthly Gross for ESI:"), 'esi_min', $_POST['esi_min'], 12, 12);
text_row(_("Employee Contribution:"), 'empl_esi_contribution', $_POST['empl_esi_contribution'], 12, 12);
text_row(_("Employer Contribution:"), 'emplr_esi_contribution', $_POST['emplr_esi_contribution'], 12, 12);
yesno_list_row(_("Include Employer Contribution in CTC:"), 'emplr_ctc', null, "", "", false);
yesno_list_row(_("Allow Individual Override:"), 'individual_override', null, "", "", false);

//----------------

table_section(2);
table_section_title(_("Leave Setting"));

month_list_row(_("Leave Period Start:"), 'leave_period_start');
month_list_row(_("Leave Period End:"), 'leave_period_end');

end_outer_table(1);

submit_center('submit', _("Update"), true, '', 'default');

end_form(2);

//-------------------------------------------------------------------------------------------------

end_page();

?>
