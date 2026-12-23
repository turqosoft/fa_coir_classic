<?php
/*
 * 15102018::Ticket#867: New report - Outstanding payment report for service
 * 01052019::Bug #44-Wrong data in Salary Payment Register report
 */
$page_security = $_POST['PARAM_0'] == $_POST['PARAM_1'] ? 'SA_SUPPTRANSVIEW' : 'SA_SUPPBULKREP';

$path_to_root = "..";

include_once ($path_to_root . "/includes/session.inc");
include_once ($path_to_root . "/includes/date_functions.inc");
include_once ($path_to_root . "/includes/data_checks.inc");
include_once ($path_to_root . "/includes/db/crm_contacts_db.inc");
include_once ($path_to_root . "/taxes/tax_calc.inc");
include_once ($path_to_root . "/hrm/employee_db.inc");
include_once ($path_to_root . "/purchasing/includes/db/po_db.inc");
include_once ($path_to_root . "/manufacturing/includes/db/so_db.inc");
include_once ($path_to_root . "/manufacturing/includes/db/service_order_issues_db.inc");
include_once ($path_to_root . "/includes/sysnames.inc");
include_once ($path_to_root . "/hrm/emplooyee_db.inc");
include_once ($path_to_root . "/includes/db/inventory_db.inc");
include_once ($path_to_root . "/inventory/includes/db/items_db.inc");

// ----------------------------------------------------------------------------------------------------

print_employee_details();

function get_emp_details_for_reporting ($date_from, $date_to, $empl_id = ALL_TEXT)

{
    $week_no = get_week_no($date_to);
    $sql = "SELECT ps.*, emp.empl_code, emp.empl_name
			FROM " .
            TB_PREF . "empl_payslip ps, " . TB_PREF . "employee emp," . TB_PREF .
            "job_responsibilities jr
			WHERE 1=1
            AND emp.empl_id = ps.empl_id AND emp.resp_id = jr.id AND ps.week = " .
            $week_no;
    
    if ($empl_id)
        $sql .= " AND ps.empl_id=" . db_escape($empl_id);
    
    $sql .= " ORDER BY emp.empl_id DESC";
//     error_log("'''''''''''''''''''''''''''''" . $sql);
    return db_query($sql, "Could not get payment details");
}

// ----------------------------------------------------------------------------------------------------
function print_employee_details ()
{
    global $path_to_root;
    
    $start_date = $_POST['PARAM_0'];
    $end_date = $_POST['PARAM_1'];
    $employee = $_POST['PARAM_2'];
    $comments = $_POST['PARAM_3'];
    $destination = $_POST['PARAM_4'];
    $orientation = 'P';
    
    if ($destination)
        include_once ($path_to_root . "/reporting/includes/excel_report.inc");
    else
        include_once ($path_to_root . "/reporting/includes/pdf_report.inc");
    
    $orientation = ($orientation ? 'L' : 'P');
    if ($employee == ALL_TEXT)
        $from = _('All');
    else
        $from = get_empl_name($employee);
    
    $wagetypecol = array();
    
    $cols = array(
            0,
            10, // #
            30, // emp_id
            80, // emp
            100, // Week
            150, // month
            200, // Year
            250, // Paid
            300, // Net Amount
            350, // Deduction
            400,
            450,
            500,
            550,
            600,
            650,
            700
    
    );
    
    $headers = array(
            _('Sl#'),
            _('Empl_ID'),
            _('Employee'),
            _('Week'),
            _('month'),
            _('Year'),
            _('Paid Date'),
            _('Net Amount'),
            _('Deduction')
    );
    $aligns = array(
            'center',
            'left',
            'left',
            'center',
            'center',
            'center',
            'left',
            'right',
            'right'
    );
    // ------------------------------------------------------------------------------------------
    $sql_items = "SELECT * FROM " . TB_PREF . "wage_types ORDER BY id ASC";
    $query = db_query($sql_items, "Could not get  details");
    
    $colcount = 9;
    while ($item = db_fetch($query)) {
        $headers[] = $item["description"];
        $aligns[] = 'right';
        //Since wage types will be in different columns, save the column for printing values later
        $wagetypecol[$item['id']] = $colcount++;
    }
    
    $params = array(
            0 => $comments,
            1 => array(
                    'text' => _('Duration'),
                    'from' => $start_date,
                    'to' => $end_date
            ),
            2 => array(
                    'text' => _('Employee'),
                    'from' => $from,
                    'to' => ''
            )
    );
    
    $rep = new FrontReport(_('Employee Salary Payments'), "SalaryDetails",
            user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
        recalculate_cols($cols);
    
    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();
    
    $payment_details = get_emp_details_for_reporting($start_date, $end_date,
            $employee);
    $sl = 0;
    while ($myrow = db_fetch($payment_details)) {
        if ($myrow['empl_id']) 
        {
            $rep->NewLine(1);
            $sl ++;
        }
        $rep->TextCol(0, 1, $sl);
        $rep->TextCol(1, 2, $myrow['empl_id']);
        $rep->TextCol(2, 3, $myrow['empl_name']);
        $rep->TextCol(3, 4, $myrow['week']);
        $month_no = $myrow['month'];
        global $ea_month_array;
        $month_name = $ea_month_array[$month_no];
        $rep->TextCol(4, 5, $month_name);
        $rep->TextCol(5, 6, $myrow['year']);
        $rep->TextCol(6, 7, sql2date($myrow['date_paid']));
        $rep->TextCol(7, 8, $myrow['total_net']);
        $rep->TextCol(8, 9, $myrow['total_deduction']);
        
        $ps_id = $myrow['id'];
        
        $sql_items = "SELECT * FROM " . TB_PREF .
                "empl_payslip_items WHERE payslip_id =" . $ps_id;
//         error_log("rep800.php::SQL for payslipitems: SQL:: " . $sql_items);
        $items = get_payslip_items_report($ps_id);
        
//         $x = 9;
        while ($item = db_fetch($items)) {
            //$rep->TextCol($x, $x + 1, $item['amount']);
            $rep->TextCol($wagetypecol[$item['wage_type_id']], $wagetypecol[$item['wage_type_id']]+1, $item['amount']);
            //$wagetypecol
            //$x = $x + 1;
        }
    }
    $rep->End();
}
