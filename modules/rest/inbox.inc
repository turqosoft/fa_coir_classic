<?php
/**********************************************
 Author: Yukti
 Date: 02/08/2017
 Name: Inbox REST API
 ***********************************************/
$path_to_root = "../..";

include_once ($path_to_root . "/admin/db/workflow_db.inc");
include_once ($path_to_root . "/admin/db/users_db.inc");
include_once ($path_to_root . "/includes/types.inc");
include_once ($path_to_root . "/dimensions/includes/dimensions_db.inc");


function approvls_all($from = null)
{
    global $systypes_array, $wf_status_array;
    
    if ($from == null)
        $from = 0;
        
        $loggedinuser = $_SESSION["wa_current_user"]->username;
        $userrole = $_SESSION["wa_current_user"]->access;
        
        
        $sql = "SELECT * FROM ".TB_PREF."wf_case WHERE 1=1 ";
        $sql .= " AND type_id in (SELECT type_id FROM ".TB_PREF."wf_task_approver WHERE approver_id = $userrole)";
        $sql .= " ORDER BY case_id DESC";
        
        if ($from >= 0)
            $sql .= " LIMIT " . $from . ", " . RESULTS_PER_PAGE;
        
        error_log ( sprintf ( _ ( "YIS::inbox.inc::approvls_all()::SQL:: %s" ), $sql) );
        
        $query= db_query($sql, "Unable to fetch Workflow cases");
        
        while ($data = db_fetch($query, "error")) {
            if ($data['type_id'] == ST_SALESQUOTE || $data['type_id'] == ST_SALESORDER || $data['type_id'] == ST_SALESINVOICE || 
                    $data['type_id'] == ST_CUSTCREDIT|| $data['type_id'] == ST_CUSTDELIVERY || $data['type_id'] == ST_CUSTPAYMENT)
                $person_type = PT_CUSTOMER;
            else 
                $person_type = PT_SUPPLIER;
            
            $info[] = array(
                    'case_id' => $data['case_id'],
                    'type' => $systypes_array[$data['type_id']],
                    'type_id' => $data['type_id'],
                    'case_status' => $wf_status_array[$data['case_status']],
                    'trans_no' => $data['trans_no'],
                    'lstart_date' => $data['lstart_date'],
                    'end_date' => $data['end_date'],
                    'created_date' => $data['created_date'],
                    'created_user' => $data['created_user'],
                    'revised_date' => $data['revised_date'],
                    'revised_user' => $data['revised_user'],
                    'memo' => $data['memo'],
                    'person' => payment_person_name($person_type, $data['person_id'], false),
                    'project' => get_dimension_string($data['dimension_id'])
            );
        }
        return $info;
        //api_success_response(json_encode($info));
}

function approvals_filter($selected_status, $from)
{
    global $systypes_array, $wf_status_array;
    
    if ($from == null)
        $from = 0;
        
        $loggedinuser = $_SESSION["wa_current_user"]->username;
        $userrole = $_SESSION["wa_current_user"]->access;
        
        
        $sql = "SELECT * FROM ".TB_PREF."wf_case WHERE 1=1 ";
        $sql .= " AND type_id in (SELECT type_id FROM ".TB_PREF."wf_task_approver WHERE approver_id = $userrole) AND case_status = " . db_escape($selected_status);
        $sql .= " ORDER BY case_id DESC";
        
        if ($from >= 0)
            $sql .= " LIMIT " . $from . ", " . RESULTS_PER_PAGE;
            
            error_log ( sprintf ( _ ( "YIS::inbox.inc::approvals_filter()::SQL:: %s" ), $sql) );
            
            $query= db_query($sql, "Unable to fetch Workflow cases");
            
            while ($data = db_fetch($query, "error")) {
                if ($data['type_id'] == ST_SALESQUOTE || $data['type_id'] == ST_SALESORDER || $data['type_id'] == ST_SALESINVOICE ||
                        $data['type_id'] == ST_CUSTCREDIT|| $data['type_id'] == ST_CUSTDELIVERY || $data['type_id'] == ST_CUSTPAYMENT)
                    $person_type = PT_CUSTOMER;
                    else
                        $person_type = PT_SUPPLIER;
                        
                        $info[] = array(
                                'case_id' => $data['case_id'],
                                'type' => $systypes_array[$data['type_id']],
                                'type_id' => $data['type_id'],
                                'case_status' => $wf_status_array[$data['case_status']],
                                'trans_no' => $data['trans_no'],
                                'lstart_date' => $data['lstart_date'],
                                'end_date' => $data['end_date'],
                                'created_date' => $data['created_date'],
                                'created_user' => $data['created_user'],
                                'revised_date' => $data['revised_date'],
                                'revised_user' => $data['revised_user'],
                                'memo' => $data['memo'],
                                'person' => payment_person_name($person_type, $data['person_id'], false),
                                'project' => get_dimension_string($data['dimension_id'])
                        );
            }
            return $info;
            //api_success_response(json_encode($info));
            
}

//Get list of transactions based on form filter
function approvals_filter_form($from=0, $transstatus=null, $transypes=null, $dimension=null, $supplier_id=null, $customer_id=null)
{
    global $systypes_array, $wf_status_array;
    
        $loggedinuser = $_SESSION["wa_current_user"]->username;
        $userrole = $_SESSION["wa_current_user"]->access;
        
        
        $sql = "SELECT * FROM ".TB_PREF."wf_case WHERE 1=1 ";
        $sql .= " AND type_id in (SELECT type_id FROM ".TB_PREF."wf_task_approver WHERE approver_id =" . $userrole . ")";
        
        if ($transstatus != null)
        {
            $sql .= " AND case_status = " . db_escape($transstatus);
        }
        if ($transypes!= null)
        {
            $sql .= " AND type_id = " . db_escape($transypes);
        }
        if ($dimension!= null)
        {
            $sql .= " AND dimension_id = " . db_escape($dimension);
        }
        if ($supplier_id!= null)
        {
            $sql .= " AND person_id = " . db_escape($supplier_id);
        }
        if ($customer_id!= null)
        {
            $sql .= " AND person_id = " . db_escape($customer_id);
        }
        
                
        if ($from >= 0)
        {
            $sql .= " LIMIT " . $from . ", " . RESULTS_PER_PAGE;
        }
            
            error_log ( sprintf ( _ ( "YIS::inbox.inc::approvals_filter_form()::SQL:: %s" ), $sql) );
            
            $result= db_query($sql, "Unable to fetch Workflow cases");
            
            while ($data = db_fetch($result, "error")) {
                if ($data['type_id'] == ST_SALESQUOTE || $data['type_id'] == ST_SALESORDER || $data['type_id'] == ST_SALESINVOICE ||
                        $data['type_id'] == ST_CUSTCREDIT|| $data['type_id'] == ST_CUSTDELIVERY || $data['type_id'] == ST_CUSTPAYMENT)
                {
                    $person_type = PT_CUSTOMER;
                }
                else
                {
                    $person_type = PT_SUPPLIER;
                }
                        
                        $info[] = array(
                                'case_id' => $data['case_id'],
                                'type' => $systypes_array[$data['type_id']],
                                'type_id' => $data['type_id'],
                                'case_status' => $wf_status_array[$data['case_status']],
                                'trans_no' => $data['trans_no'],
                                'lstart_date' => $data['lstart_date'],
                                'end_date' => $data['end_date'],
                                'created_date' => $data['created_date'],
                                'created_user' => $data['created_user'],
                                'revised_date' => $data['revised_date'],
                                'revised_user' => $data['revised_user'],
                                'memo' => $data['memo'],
                                'person' => payment_person_name($person_type, $data['person_id'], false),
                                'project' => get_dimension_string($data['dimension_id'])
                        );
            }
            return $info;
            //api_success_response(json_encode($info));
            
}

function get_wf_item($selected_id=null)
{
    global $systypes_array, $wf_status_array;
    
    if ($selected_id== null)
        $selected_id = 0;

        $loggedinuser = $_SESSION["wa_current_user"]->username;
        $userrole = $_SESSION["wa_current_user"]->access;
        
        $data = get_wf_trans_info($selected_id);
        
        if ($data['type_id'] == ST_SALESQUOTE || $data['type_id'] == ST_SALESORDER || $data['type_id'] == ST_SALESINVOICE ||
                $data['type_id'] == ST_CUSTCREDIT|| $data['type_id'] == ST_CUSTDELIVERY || $data['type_id'] == ST_CUSTPAYMENT)
            $person_type = PT_CUSTOMER;
        else
            $person_type = PT_SUPPLIER;
                
                
        $info[] = array(
                'case_id' => $data['case_id'],
                'type' => $systypes_array[$data['type_id']],
                'type_id' => $data['type_id'],
                'case_status' => $wf_status_array[$data['case_status']],
                'trans_no' => $data['trans_no'],
                'lstart_date' => $data['lstart_date'],
                'end_date' => $data['end_date'],
                'created_date' => $data['created_date'],
                'created_user' => $data['created_user'],
                'revised_date' => $data['revised_date'],
                'revised_user' => $data['revised_user'],
                'memo' => $data['memo'],
                'person' => payment_person_name($person_type, $data['person_id'], false),
                'project' => get_dimension_string($data['dimension_id'])
        );
        return $info;
}

function update_wf_case($case_id, $case_status, $memo)
{
    $status = false;
    $status = update_wf_details($case_id, $case_status, $memo);
    error_log ( sprintf ( _ ( "!!!!YIS::inbox.inc::update_wf_case()::Status:: %s" ), $status) );
    return $status;
}
