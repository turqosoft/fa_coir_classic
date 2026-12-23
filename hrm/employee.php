<?php
/**********************************************************************
 Copyright (C) YIS.
 YIS::Added::18022016::Employee Profile
 YIS::Modified::04022017::Added pdf,esi,bank details
 24022019::Ticket#948: Payroll Implementation - SLABS
 ***********************************************************************/
$page_security = 'SA_EMPPROF';
$path_to_root="..";
include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/ui.inc");
include_once($path_to_root . "/hrm/employee_db.inc");
include_once($path_to_root . "/includes/sysnames.inc");
$js = '';
if ($use_date_picker)
	$js .= get_js_date_picker();
	page(_($help_context = "Employee"), false, false, "", $js);
	
	simple_page_mode(true);
	
	if(isset($_GET['Updated'])) {
		display_notification(" The selected employee details have been updated.");
	} elseif(isset($_GET['Added'])) {
		display_notification(" New Employee Added .");
	}
	if (isset($_GET['selected_id'])){
		$_POST['selected_id'] = $_GET['selected_id'];
	}
	
	$selected_id = get_post('selected_id');
	if ($selected_id == '') $selected_id = -1;
	
	if (list_updated('selected_id')) {
		$_POST['empl_id'] = $selected_id = get_post('selected_id');
		clear_data();
		$Ajax->activate('details');
	}
	if (get_post('cancel')) {
		$_POST['empl_id'] = $selected_id = $_POST['selected_id'] = '';
		clear_data();
		set_focus('selected_id');
		$Ajax->activate('_page_body');
	}
	
	
	
	
	function clear_data(){
		unset($_POST['empl_id']);
		unset($_POST['empl_name']);
		unset($_POST['com_address']);
		unset($_POST['per_address']);
		unset($_POST['dob']);
		unset($_POST['m_gender']);
		unset($_POST['f_gender']);
// 		unset($_POST['age']);
		unset($_POST['mobile_phone']);
		unset($_POST['email']);
		unset($_POST['designation_id']);
		unset($_POST['doj']);
		unset($_POST['empl_code']);
		unset($_POST['emp_type_id']);
		unset($_POST['resp_id']);
		unset($_POST['inactive']);
		unset($_POST['bank_name']);
		unset($_POST['account_no']);
		unset($_POST['city']);
		unset($_POST['ifscode']);
		unset($_POST['pf_no']);
		unset($_POST['esic_no']);
		unset($_POST['pan']);
	}
	
	if (isset($_POST['submit'])) {
		if (strlen(trim($_POST['empl_name'])) == 0) {
			display_error(_("The employee name cannot be empty."));
			set_focus('empl_name');
			return false;
		}
		if (strlen(trim($_POST['per_address'])) == 0) {
			display_error(_("Permanent address cannot be empty."));
			set_focus('per_address');
			return false;
		}
		if (strlen(trim($_POST['mobile_phone'])) == 0 ) {
			display_error(_("Mobile cannot be empty."));
			set_focus('mobile_phone');
			return false;
		}
		if (!input_num('mobile_phone')){
			display_error(_("Mobile number should be number and correct."));
			set_focus('mobile_phone');
			return false;
		}
		// 		if (strlen(trim($_POST['email'])) == 0 ) {
		// 			display_error(_("Email cannot be empty."));
		// 			set_focus('email');
		// 			return false;
		// 		}
		
		if (strlen(trim($_POST['empl_code'])) == 0 ) {
			display_error(_("Employee code cannot be empty."));
			set_focus('empl_code');
			return false;
		}
		
		if(!isset($selected_id)) {
			if (chk_duplicate($_POST['empl_code'])) {
				display_error(_("Employee code already exists."));
				set_focus('empl_code');
				return false;
			}
		}
		else {
			if (chk_duplicate($_POST['empl_code'], $selected_id)) {
				display_error(_("Employee code already exists."));
				set_focus('empl_code');
				return false;
			}
		}
		
		if(isset($_POST[m_gender])==true)
		{
			$case=1;
// 					error_log("??????????????????????????????? in  if  male ??????/".$case);
			
		}
		if(isset($_POST[f_gender])==true)
		
		{
			$case=0;
// 			error_log("??????????????????????????????? in  if female   ??????/".$case);
			
		}
//------------------------------------------------------------------------------
		if($selected_id != -1) {
			if ($_POST['inactive'] == '')
				$inactive = 0;
		    else
			    $inactive = 1;
					
            $empl_id = update_employee($_POST['selected_id'], $_POST['empl_name'] ,  $_POST['com_address']  ,  $_POST['per_address']  ,
			         $_POST['dob'], $case,$_POST['mobile_phone'],   $_POST['email'], $_POST['doj'], $_POST['empl_code'],
				     $_POST['emp_type_id'], $_POST['designation_id'], $_POST['resp_id'], $inactive,$_POST['payment_mode'],
				     $_POST['bank_name'],    $_POST['account_no'], $_POST['city'],$_POST['ifscode'],  $_POST['pf_no'], $_POST['esic_no'], $_POST['pan']
                    , input_num('basic_pay'), input_num('pay_frequency'));
					meta_forward($_SERVER['PHP_SELF'], "Updated=yes&selected_id=$selected_id");
		} else {
			$empl_id =add_employee($_POST['empl_name'] ,  $_POST['com_address']  ,  $_POST['per_address']  ,
					$_POST['dob'],$case, $_POST['mobile_phone'],   $_POST['email'], $_POST['doj'], $_POST['empl_code'],
					$_POST['emp_type_id'], $_POST['designation_id'],$_POST['resp_id'],$_POST['payment_mode'],
					$_POST['bank_name'],    $_POST['account_no'], $_POST['city'],$_POST['ifscode'],$_POST['pf_no'], $_POST['esic_no'], $_POST['pan']
			        , input_num('basic_pay'), input_num('pay_frequency'));
			meta_forward($_SERVER['PHP_SELF'], "Added=yes&selected_id=$empl_id");
		}
	}
	
	if (isset($_POST['delete']) && strlen($_POST['delete']) > 1) {
		//$selected_id = $_POST['empl_id'];
		/*
		 * Check if parent records exists
		 */
		if (key_in_foreign_table($selected_id, 'timesheet', 'empl_id'))
		{
			display_error(_("Cannot delete this employee because dependent records exists."));
		} else {
			delete_employee($selected_id);
			display_notification(_("Selected Employee has been deleted."));
			$_POST['selected_id'] = '';
			clear_data();
			$Ajax->activate('_page_body');
		}
	}
	if (isset($selected_id) && $selected_id != '' && $selected_id != -1) { // first item display
		
		$myrow = get_employee($selected_id);
		$_POST['empl_id'] = $myrow["empl_id"];
		$_POST['empl_name'] = $myrow["empl_name"];
		$_POST['com_address']  = $myrow["comm_address"];
		$_POST['per_address']  = $myrow["perm_address"];
		$_POST['dob']  = sql2date($myrow["date_of_birth"]);
		$_POST['gender']  = $myrow["gender"];
// 		$_POST['age']  = $myrow["age"];
		$_POST['mobile_phone']  = $myrow["mobile_phone"];
		$_POST['email']  = $myrow["email"];
		$_POST['doj']  = sql2date($myrow["date_of_join"]);
		$_POST['empl_code']  = $myrow["empl_code"];
		$_POST['emp_type_id']  = $myrow["emp_type_id"];
		$_POST['designation_id']  = $myrow["desig_id"];
		$_POST['resp_id']  = $myrow["resp_id"];
		$_POST['inactive']  = $myrow["inactive"];
		$_POST['payment_mode']  = $myrow["payment_mode"];
		$_POST['bank_name']  = $myrow["bank_name"];
		$_POST['account_no']  = $myrow["account_no"];
		$_POST['city']  = $myrow["city"];
		$_POST['ifscode']  = $myrow["ifscode"];
		$_POST['pf_no']  = $myrow["pf_no"];
		$_POST['esic_no']  = $myrow["esic_no"];
		$_POST['pan']  = $myrow["pan"];
		
		$_POST['basic_pay']  = $myrow["basic_pay"];
		$_POST['pay_frequency']  = $myrow["pay_frequency"];
	}
///////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////	

	
	start_form();
	if (db_has_employees()) {
		start_table(TABLESTYLE_NOBORDER);
		start_row();
		//stock_items_list_cells(_("Select an item:"), 'selected_id', null, _('New item'), true, check_value('show_inactive'));
		
		employee_list_cells(_("Select an Employee: "), 'selected_id', null,	_('New Employee'), true, check_value('show_inactive'));
		$new_item = get_post('selected_id')=='';
		check_cells(_("Show inactive:"), 'show_inactive', null, true);
		end_row();
		end_table();
		
		if (get_post('_show_inactive_update')) {
			$Ajax->activate('selected_id');
			set_focus('selected_id');
		}
	} else{
		hidden('selected_id', get_post('selected_id'));
		
	}
//////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////////	
	
	div_start('details');
	
	start_outer_table(TABLESTYLE2);
	
	table_section(1);
	
	table_section_title(_("Employee Details"));
	text_row(_("Employee Name *:"), 'empl_name', null, 28, 80);
	textarea_row(_("Communication Address:"), 'com_address', null, 25, 2);
	textarea_row(_("Permanent Address:"), 'per_address', null, 25, 2);
	date_row(_("Date of Birth") . ":", 'dob');
// 	text_row(_("Age:"), 'age', null, 3, 10);

	start_row();
	check_cells("Male ",m_gender,0,true);
	check_cells("Female",f_gender,0,true);
	end_row();
	text_row(_("Mobile Phone *:"), 'mobile_phone', null, 28, 40);
	text_row(_("Email *:"), 'email', null, 28, 40);
	
	table_section_title(_("Salary Override"));
	amount_row(_("Basic Pay") . ":", 'basic_pay');
	payout_frequency_list_row(_("Payout Frequency:"), 'pay_frequency');
	
	table_section(2);
	
	table_section_title(_("Employee Job Info"));
	date_row(_("Date of Join") . ":", 'doj');
	text_row(_("Employee Code *:"), 'empl_code', null, 28, 40);
	employee_type_list_row(_("Employee Type: "), 'emp_type_id', null,	_('Select One'), false);
	hrm_designation_list_row(_("Designation: "), 'designation_id', null,	_('Select One'), false);
	responsibility_list_row(_("Main Job:"), 'resp_id', null, "Select one");
	check_row("Disabled: ", 'inactive', null, false);
	
	table_section_title(_("Accounts"));
	payment_mode_list_row(_("Payment Mode:"), 'payment_mode', null);
	text_row(_("Bank A/C No.:"), 'account_no', null, 20, 20);
	text_row(_("Bank Name & Branch:"), 'bank_name', null, 20, 60);
	text_row(_("City:"), 'city', null, 20, 20);
	text_row(_("IFS Code:"), 'ifscode', null, 20, 20);
	text_row(_("PF No.:"), 'pf_no', null, 20, 20);
	text_row(_("ESIC No.:"), 'esic_no', null, 20, 20);
	text_row(_("PAN:"), 'pan', null, 15, 20);
	
	
	end_outer_table(1);
	
	
	if (isset($selected_id) && $selected_id != '' && $selected_id != -1) {
		submit_center_first('submit', _("Update Employee"), '', @$_REQUEST['popup'] ? true : 'default');
		submit('delete', _("Delete employee"), true, '', true);
		submit_center_last('cancel', _("Cancel"), _("Cancel Edition"), 'cancel');
	}else {
		submit_center('submit', _("Add New Employee"), true, '', 'default');
	}
	div_end();
	end_form();
	
	end_page();
	?>