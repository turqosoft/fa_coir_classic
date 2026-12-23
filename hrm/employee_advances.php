<?php
/**********************************************************************
 * YIS::Added::01012016::Ticket#137::HCM&Payroll Enhancements
 ***********************************************************************/
$page_security = 'SA_PYMTADV';
$path_to_root = "..";

include ($path_to_root . "/includes/db_pager.inc");
include_once ($path_to_root . "/includes/session.inc");

include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/ui.inc");
include_once ($path_to_root . "/includes/data_checks.inc");

//include_once ($path_to_root . "/hrm/payslip_db.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/hrm/employee_advances_db.inc");

$js = "";
if ($use_popup_windows)
	$js .= get_js_open_window(800, 500);
	if ($use_date_picker)
		$js .= get_js_date_picker();
		
		add_js_file('reconcile.js');
		
		page(_($help_context = "Salary Advance Request"), false, false, "", $js);
		
		error_log(sprintf(_("1::YIS::employee_advances.php::main():::: %s "), "1"));
		
		// ------------------------------------------------------------------------------------------------
		// ---------------------------------------------------------------------------------------------
		function handle_submit ()
		{
			if (! check_data())
				return;
				$trans = process_payment_request($_POST['payment_date'], $_POST['payment_type'], input_num('payment_amount'));
				
				if (! $trans)
					display_notification(_('Addvance payment request could not be processed.'));
					else {
						// $Ajax->activate('empl_info');
						// meta_forward($_SERVER['PHP_SELF'],
						// "AddedID=".$trans[0]."&JE=".$trans[1]);
								// meta_forward($_SERVER['PHP_SELF']);
								display_notification(_('Advance payment request processed successfully.'));
					}
					// $trans = generate_paslip($_POST['date'], $_POST['ref'], $_POST['memo_']);
					
					// meta_forward($_SERVER['PHP_SELF'],
					// "AddedID=".$trans[0]."&JE=".$trans[1]);
		}
		
		function handle_undo ()
		{
			global $Ajax;
			
			if (! check_payslips())
				return;
				$trans = undo_payslip($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
				if (! $trans) {
					display_notification(_('Advance payment requests could not be undone.'));
				} else {
					uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
					$Ajax->activate('empl_info');
					display_notification(_('All advance payment requests undone.'));
				}
		}
		
		// ---------------------------------------------------------------------------------------------
		function check_data ()
		{
			
			$input_error = 0;
			if (! $_POST['payment_type']) {
				$input_error = 1;
				display_error(_("Select a payment type."));
				set_focus('payment_type');
			} else if (! check_num('payment_amount', 0)) {
				$input_error = 1;
				display_error(_("The amount entered must be numeric."));
				set_focus('payment_amount');
			} else if (input_num('payment_amount') <= 0) {
				$input_error = 1;
				display_error(_("The amount entered must be valid."));
				set_focus('payment_amount');
			}
			
			if ($input_error == 0)
				return true;
				else
					return false;
		}
		
		function check_payslips ()
		{
			return true;
		}
		error_log(sprintf(_("YIS::employee_advances.php::main():::: %s "), "2"));
		// ------------------------------------------------------------------------------------------------
		start_form();
		start_table(TABLESTYLE_NOBORDER);
		start_row();
		//date_cells(_("From:"), 'from_date', '', null, - 7);
		//date_cells(_("To:"), 'to_date', '', null, + 1);
		responsibility_type_list_cells(_("Responsibility:"), 'resp_type', null, _('All Types'), false);
		employee_list_cells(_("Employee: "), 'empl_id', null, _('All Employees'), false);
		submit_cells('RefreshInquiry', _("List Employees"), '', _('List Employees'),
				'default');
		
		end_row();
		end_table();
		error_log(sprintf(_("2::YIS::employee_advances.php::main():::: %s "), "3"));
		$selected_id = - 1;
		
		function ap_view($row)
		{
			return get_ap_view_str($row["empl_id"]);
		}
		
		function employee ($row)
		{
			return "(" . $row["empl_code"] . ") " . $row["empl_name"];
		}
		
		function job ($row)
		{
			//return $row["responsibility"];
			return $row["empl_name"];
		}
		
		
		function balance($row)
		{
			$balance = get_emp_advance_balance($row["empl_id"]);
			if ($balance["balance"] < 0)
			{
				return formatInIndianStyle(abs($balance["balance"]));
			} else {
				return 0;
			}
		}
		
		//
		// This function can be used directly in table pager
		// if we would like to change page layout.
		//
		function rec_checkbox ($row)
		{
			$name = "rec_" . $row['empl_id'];
			$hidden = 'last[' . $row['empl_id'] . ']';
			// $value = $row['approved'] != 0;
			$value = $_SESSION['selected_emp'][$row['empl_id']];
			// save also in hidden field for testing during 'Approval'
			return checkbox(null, $name, $value, true, _('Select this employee')) .
			hidden($hidden, $value, false);
		}
		//
		// Update the session value if respective checkbox value has changed.
		//
		function change_tpl_flag ($empl_id)
		{
			global $Ajax;
			
			$approval_value = check_value("rec_" . $empl_id);
			$_SESSION['selected_emp'][$empl_id] = $approval_value;
			// update_timesheet_status($timesheet_id, $approval_value);
			return true;
		}
		
		$id = find_submit('_rec_');
		if ($id != - 1)
			change_tpl_flag($id);
			
			if (isset($_POST['Approve'])) {
				foreach ($_POST['last'] as $id => $value)
					if ($value != check_value('rec_' . $id))
						if (! change_tpl_flag($id))
							break;
							$Ajax->activate('_page_body');
			}
			
			function uncheck_session ($fromdate, $todate, $emplid)
			{
				$sql = get_sql_employee_list($_POST['empl_id'], $_POST['resp_type']);
				
				$results = db_query($sql, "could not get employee list");
				while ($result = db_fetch_assoc($results)) {
					$_SESSION['selected_emp'][$result['empl_id']] = 0;
				}
			}
			
			if (isset($_POST['RefreshInquiry'])) {
				uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
				$Ajax->activate('empl_info');
			}
			
			if (isset($_POST['SelectAll'])) {
				// Iterate through all employees and set as selected and store in session
				$sql = get_sql_employee_list($_POST['empl_id'], $_POST['resp_type']);
				$results = db_query($sql, "could not get employee list");
				while ($result = db_fetch_assoc($results)) {
					$_SESSION['selected_emp'][$result['empl_id']] = 1;
				}
			}
			if (isset($_POST['UnSelectAll'])) {
				uncheck_session($_POST['from_date'], $_POST['to_date'], $_POST['empl_id']);
			}
			error_log(sprintf(_("3::YIS::employee_advances.php::main():::: %s "), "4"));
			// ------------------------------------------------------------------------------------------------
			div_start('empl_info');
			$sql = get_sql_employee_list($_POST['empl_id'], $_POST['resp_type']); // This
			// list
			// provides
			start_outer_table("style='border:1px solid #cccccc;' width=95%");
			display_heading("Employees");
			echo "<td width=50% align='right'>";
			submit('SelectAll', _("Select All&nbsp;"), true, false, true);
			echo "</td><td width=50% align='right'>";
			submit('UnSelectAll', _("UnSelect All"), true, false, true);
			
			end_outer_table(0, false);
			error_log(sprintf(_("4::YIS::employee_advances.php::main():::: %s"), "5"));
			$cols = array(
					array('insert'=>true, 'fun'=>'ap_view'),
					_("Employee") => array(
							'fun' => 'employee',
							'ord' => ''
					),
					//         _("Job") => array(
							//                 'fun' => 'job'
							//         ),
					_("Outstanding Balance") => array(
							'fun' => 'balance'
					),
					"Select" => array(
							'align' => 'center',
							'insert' => true,
							'fun' => 'rec_checkbox'
					)
			);
			
			$table = & new_db_pager('trans_tbl', $sql, $cols);
			
			$table->width = "80%";
			display_db_pager($table);
			div_end();
			
			br(1);
			
			div_start('price_details');
			start_table(TABLESTYLE2);
// 			error_log(sprintf(_("YIS::employee_advances.php::main():::: %s "), "here"));
			date_cells(_("Request Date:"), 'payment_date', '', null, 0);
			advance_payment_list_row(_("Payment Type:"), 'payment_type', null, "Select a payment type", true);
			amount_row(_("Amount:"), 'payment_amount', null);
			end_table(1);
			
			submit_center('submit', _("Process Payment"), true, false);
			div_end();
			
			
			end_form();
			
			// ---------------------------------------------------------------------------------------------
			
			if (get_post('submit'))
				handle_submit();
				
				if (get_post('undo')) {
					handle_undo();
				}
				
				// ------------------------------------------------------------------------------------------------
				
				end_page();
				
				?>
