<?php
/*
 * YIS::Added::16092016::Workflow Management
 * 26052017::Ticket#281-Associate Service order to Workflow approval
 * 27052017::Ticket#282- Approval Inbox - Filter by Project
 * 20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
 * 29092017::Ticket#432: Move Work Flow requests from Trigger to code
 * 28082019::Feature#2::Material Tracking
 * 02092019::Feature#100::Inventory Transfer
 * 16092019::Feature#101::v3 Enhancement - Packing & Stuffing
 * 26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
 */

//29092017::Ticket#432: Move Work Flow requests from Trigger to code
function add_wf_request($type_id, $trans_no, $person_id=0, $dimension_id=0)
{
    //Check if the type_id is part of workflow
    if (is_in_wf($type_id))
    {
        $wf_status = get_wf_status($type_id, $trans_no);
        //If a request for the same transaction is already available with status as OPEN then do not insert
        if ($wf_status == NULL || $wf_status != 'Open')
        {
            $sql = "INSERT INTO " . TB_PREF . "wf_case (type_id, trans_no, start_date, created_date, created_user, person_id, dimension_id) 
                VALUES (" . db_escape ( $type_id) . ", " . db_escape ( $trans_no) . ", now(), now(),'" .  
                $_SESSION["wa_current_user"]->username . "', " . db_escape ( $person_id) .", " . db_escape ( $dimension_id) . ")";
            
//                 error_log(sprintf(_("YIS::workflow_db.inc::add_wf_request()::SQL#:: %s "), $sql));
                db_query($sql, "The workflow approval request could not be inserted");
        }
    }
}

//29092017::Ticket#432: Move Work Flow requests from Trigger to code
function delete_wf_request($type_id, $trans_no)
{
    $sql = "DELETE FROM " . TB_PREF . "wf_case WHERE type_id = " . db_escape ( $type_id) . " AND trans_no = " . db_escape ( $trans_no);
//     error_log(sprintf(_("YIS::workflow_db.inc::delete_wf_request()::SQL#:: %s "), $sql));
    db_query($sql, "The workflow approval requests could not be deleted");
}

//29092017::Ticket#432: Move Work Flow requests from Trigger to code
function update_wf_request($type_id, $trans_no, $status=ST_WF_OPEN, $person_id=0, $dimension_id=0)
{
    if (is_in_wf($type_id))
    {
        $sql = "UPDATE " . TB_PREF . "wf_case SET case_status = " . db_escape ( $status);
        if ($person_id > 0)
        {
            $sql .= ", person_id = " . db_escape ( $person_id);
        }
        if ($dimension_id > 0)
        {
            $sql .= ", dimension_id = " . db_escape ( $dimension_id);
        } else {
            $sql .= ", dimension_id = 0";
        }
        $sql .= " WHERE type_id = " . db_escape ( $type_id) . " AND trans_no = " . db_escape ( $trans_no);
//         error_log(sprintf(_("YIS::workflow_db.inc::update_wf_request()::SQL#:: %s "), $sql));
        db_query($sql, "The workflow approval requests could not be UPDATED");
    }
}

//29092017::Ticket#432: Move Work Flow requests from Trigger to code
function is_in_wf($type_id)//Check if a transaction type is part of work flow process
{
    $wf_pref = get_wf_pref(get_sys_name($type_id));
    if ($wf_pref > 0)
    {
        return true;
    } else {
        return false;
    }
}

// --------------------------------------------------------------------------------------------------
function delete_task_approver_authorization($approver_id) {
	$sql = "DELETE FROM " . TB_PREF . "wf_task_approver WHERE approver_id=" . ( int ) $approver_id;
	
	db_query ( $sql, "could not delete task approver authorization" );
}
// --------------------------------------------------------------------------------------------------
function add_task_approver_authorization($approver_id, $params) {
	if ($approver_id != null && $approver_id != '' && $approver_id > 0)
	{
		//First Delete the existing authorizations for the approver
		delete_task_approver_authorization($approver_id);
		
		//Now add the new  authorization rights
		$sql = "INSERT INTO " . TB_PREF . "wf_task_approver (approver_id, start_date, type_id) VALUES (" . db_escape ( $approver_id ) . ", now(), ";
		//error_log ( sprintf ( _ ( "@@@@@@@@@@2YIS::workflow_db.inc::add_task_approver_authorization()-main query::SQL:: %s" ), $sql ) );
		foreach ( $params as $name => $value ) {
			if ($value == 1) {
// 			    error_log ( sprintf ( _ ( "@@@@@@@@@@2YIS::workflow_db.inc::add_task_approver_authorization()-subquery::SQL:: %s" ), $sql . db_escape ( get_sys_id($name )) . ")") );
				db_query ( $sql . db_escape ( get_sys_id($name )) . ")", "The workflow authorization could not be added " );
			}
		}
	}
}

//--------------------------------------------------------------------------------------------------

function get_wf_authorizations($approver_id) {
	$sql = "SELECT id, type_id FROM " . TB_PREF . "wf_task_approver WHERE approver_id = " . $approver_id;
	//error_log ( sprintf ( _ ( "@@@@@@@@@@2YIS::workflow_db.inc::get_wf_authorizations()::SQL:: %s" ), $sql ) );
	
	$result = @db_query ( $sql ); // supress errors before 2.3 db structure upgrade
	
	if (! $result)
		return null;

	$ret = array ();
	while ( $row = db_fetch_assoc ( $result ) ) {
		$ret[ get_sys_name($row ['type_id'])] = 1;
		//error_log ( sprintf ( _ ( "@@@@@@@@@@2YIS::workflow_db.inc::get_wf_authorizations()::id:: %s -- type_id::%s -- sysname:: %s" ), $row ['id'], $row ['type_id'],  get_sys_name($row ['type_id']) ));
	}
	return $ret;
}

//18062017::Ticket#303-Work order in inbox for approval
//20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
//28082019::Feature#2::Material Tracking
//02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
function get_sys_name($sys_id)
{
	if ($sys_id != null && $sys_id > 0)
	{
		switch ($sys_id) {
			case ST_SALESQUOTE:
				return "wf_sales_quote";
				break;
			case ST_SALESORDER:
				return "wf_sales_order";
				break;
			case ST_CUSTDELIVERY:
				return "wf_sales_delivery";
				break;
			case ST_SALESINVOICE:
				return "wf_sales_invoice";
				break;
			case ST_CUSTPAYMENT:
				return "wf_sales_payment";
				break;
			case ST_CUSTCREDIT:
				return "wf_sales_credit";
				break;
			case ST_PURCHORDER:
				return "wf_purchase_order";
				break;
			case ST_SUPPRECEIVE:
				return "wf_purchase_delivery";
				break;
			case ST_SUPPINVOICE:
				return "wf_purchase_invoice";
				break;
			case ST_SUPPAYMENT:
				return "wf_purchase_payment";
				break;
			case ST_SUPPCREDIT:
				return "wf_purchase_debit";
				break;
			case ST_SERVICEORDER:
			    return "wf_service_order";
			    break;
			case ST_WORKORDER:
			    return "wf_work_order";
			    break;
			case ST_SOISSUE:
			    return "wf_service_order_issue";
			    break;
			case ST_DELIVER:
			    return "wf_service_order_delivery";
			    break;
			case ST_ISSUEMATERIAL:
			    return "wf_issue_material";
			    break;
			case ST_LOCSEND:
			    return "wf_send_loc_transfer";
			    break;
			case ST_SALESORDER_STUFFING:
			    return "wf_stuffing_order";
			    break;
		}
	}
}

//26052017::Ticket#281-Associate Service order to Workflow approval
//18062017::Ticket#303-Work order in inbox for approval
//20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
//28082019::Feature#2::Material Tracking
//02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
function get_sys_id($sys_name)
{
	if ($sys_name != null && strlen($sys_name) > 0)
	{
		//'wf_sales_quote','wf_sales_order','wf_sales_delivery','wf_sales_invoice','wf_sales_payment',
		//'wf_sales_credit','wf_purchase_order', 'wf_purchase_delivery', 'wf_purchase_invoice', 'wf_purchase_payment', 'wf_purchase_debit'
		if ($sys_name == "wf_sales_quote")
			return ST_SALESQUOTE;
		else if ($sys_name == "wf_sales_order")
			return ST_SALESORDER;
		else if ($sys_name == "wf_sales_delivery")
			return ST_CUSTDELIVERY;
		else if ($sys_name == "wf_sales_invoice")
			return ST_SALESINVOICE;
		else if ($sys_name == "wf_sales_payment")
			return ST_CUSTPAYMENT;
		else if ($sys_name == "wf_sales_credit")
			return ST_CUSTCREDIT;
		else if ($sys_name == "wf_purchase_order")
			return ST_PURCHORDER;
		else if ($sys_name == "wf_purchase_delivery")
			return ST_SUPPRECEIVE;
		else if ($sys_name == "wf_purchase_invoice")
			return ST_SUPPINVOICE;
		else if ($sys_name == "wf_purchase_payment")
			return ST_SUPPAYMENT;
		else if ($sys_name == "wf_purchase_debit")
			return ST_SUPPCREDIT;
		else if ($sys_name == "wf_service_order")
			return ST_SERVICEORDER;
		else if ($sys_name == "wf_work_order")
		    return ST_WORKORDER;
        else if ($sys_name == "wf_service_order_issue")
		    return ST_SOISSUE;
        
        else if ($sys_name == "wf_service_order_delivery")
		    return ST_DELIVER;
		else if ($sys_name == "wf_issue_material")
		    return ST_ISSUEMATERIAL;
        else if ($sys_name == "wf_send_loc_transfer")
		    return ST_LOCSEND;
        else if ($sys_name == "wf_stuffing_order")
		    return ST_SALESORDER_STUFFING;
	} else 
		return null;
}

/*
 * Retrieve only those transactions which are authorized for the Role to which the current user is associated.
 * 27052017::Ticket#282- Approval Inbox - Filter by Project
 * 28052017::Ticket#283- Approval Inbox - Filter by Supplier, Customer
 * 06082017::Ticket#???- Wild card search by project
 */
function get_sql_for_wf_trans()
{
	$loggedinuser = $_SESSION["wa_current_user"]->username;
	$userrole = $_SESSION["wa_current_user"]->access;
	
	$sql = "SELECT * FROM ".TB_PREF."wf_case wfc";
	
	if ($_POST['dimension'] == ALL_TEXT && isset($_POST['dimension_str']) && strlen($_POST['dimension_str']) > 0) {
	    $sql .= "," .TB_PREF."dimensions as dim ";
	}
	
	$sql .= " WHERE 1=1 ";
	
	if (isset($_POST['transypes']) && $_POST['transypes'] != ALL_TEXT && $_POST['transypes'] != -1)
	{
		$sql .= " AND type_id= " . db_escape($_POST['transypes']);
	}

	if (isset($_POST['supplier_id']) && $_POST['supplier_id'] != ALL_TEXT && $_POST['supplier_id'] != -1)
	{
	    $sql .= " AND person_id =" . db_escape($_POST['supplier_id']) . " AND type_id IN (" . ST_PURCHORDER. "," . ST_SUPPINVOICE. "," . ST_SUPPCREDIT. "," . ST_SUPPAYMENT. "," . ST_SUPPRECEIVE. "," . ST_SERVICEORDER. ") ";
	}
	
	if (isset($_POST['customer_id']) && $_POST['customer_id'] != ALL_TEXT && $_POST['customer_id'] != -1)
	{
	    $sql .= " AND person_id =" . db_escape($_POST['customer_id']) . " AND type_id IN (" . ST_SALESQUOTE . "," . ST_SALESORDER . "," . ST_SALESINVOICE . "," . ST_CUSTCREDIT . "," . ST_CUSTPAYMENT. "," . ST_CUSTDELIVERY. ") ";
	}
	
	if (isset($_POST['transstatus']) && $_POST['transstatus'] != -1)
	{
		$sql .= " AND case_status= " . db_escape($_POST['transstatus']);
	}
	
	$sql .= " AND type_id in (SELECT type_id FROM ".TB_PREF."wf_task_approver WHERE approver_id = $userrole)";
	
	$sql .= " AND created_date >= '".date2sql($_POST['TransAfterDate'])."'";
	$sql .= " AND created_date <= '".date2sql($_POST['TransToDate'])."'";
	
	//12062017::Ticket#299-Ability to do wilcard search with Project Name on all inquiry screens
	if (isset($_POST['dimension']) && $_POST['dimension'] != ALL_TEXT && $_POST['dimension'] != -1)
	{
	    $sql .= " AND wfc.dimension_id= " . db_escape($_POST['dimension']);
	}else if (isset($_POST['dimension_str']) && strlen($_POST['dimension_str']) > 0){
	    $sql .= " AND dim.id = wfc.dimension_id AND dim.name LIKE ".db_escape('%' . $_POST['dimension_str']. '%');
	}
	
	//TBD::Filter the records based on the approval rights for the role of this user
	
	
// 	error_log(sprintf(_("YIS::workflow_db.inc::get_sql_for_wf_trans()::SQL***:: %s "), $sql));
	return $sql;
	
}

function get_wf_trans_info($id)
{
	$sql = "SELECT *

		FROM ".TB_PREF."wf_case
		WHERE case_id = " . db_escape($id);

	//error_log(sprintf(_("YIS::gl_db_bank_trans.inc::get_cheque_info()::SQL***:: %s "), $sql));
	$result = db_query($sql, "Can't get workflow details");
	return db_fetch($result);
}

//07042017::Ticket#243-Work Flow phase 2
//05082017::Modified function to handle transaction properly
function update_wf_details($case_id, $case_status, $memo)
{
    global $wf_status_array;
    
    $flag = true;
    try {
        begin_transaction();
        $sql = "UPDATE " . TB_PREF . "wf_case SET case_status = $case_status, memo = ". db_escape($memo) . ",revised_date =  now(), revised_user = '". $_SESSION["wa_current_user"]->username . "' WHERE case_id=" . $case_id;
//         error_log(sprintf(_("YIS::workflow_db.inc::update_wf_details()::SQL***:: %s "), $sql));
        $result = db_query ( $sql, "could not update task status" );
        if (!$result) {
            $flag = false;
        } else {
            //Get the trans type associated with the case first.
            $sql = "SELECT type_id, trans_no FROM " . TB_PREF . "wf_case WHERE case_id = " . db_escape($case_id);
//             error_log(sprintf(_("YIS::workflow_db.inc::update_wf_details()::SQL- 1***:: %s "), $sql));
            $result = db_query ( $sql, "could not get case type" );
            $row = db_fetch($result);
            
            //add_trans_notes($case_id, ST_WORKFLOW, $wf_status_array[$case_status] . " - " . $memo);
            $result = add_trans_notes($row['trans_no'], $row['type_id'], $wf_status_array[$case_status] . " - " . $memo);
            if (!$result) {
                $flag = false;
            }
        }
        if ($flag) {
            commit_transaction();
        } else {
            cancel_transaction();
        }
        return $flag;
    } catch (Exception $e) {
        cancel_transaction();
        return false;
    }
}

//26052017::Ticket#281-Associate Service order to Workflow approval
//20092017::Ticket#417: Ability to validate and approve/reject a service order issue.
//28082019::Feature#2::Material Tracking
//02092019::Feature#100::Inventory Transfer
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//26052020::Feature #266 - Show printer button for out pass only after approval for Service order delivery
function wf_is_approved ($trans_type, $trans_no)
{
    $sys_pref='';
    //Check if the trans_type is part of workflow
    if ($trans_type != null && $trans_type > 0)
    {
        switch ($trans_type) {
            case ST_SALESQUOTE:
                $sys_pref = "wf_sales_quote";
                break;
            case ST_SALESORDER:
                $sys_pref = "wf_sales_order";
                break;
            case ST_CUSTDELIVERY:
                $sys_pref = "wf_sales_delivery";
                break;
            case ST_SALESINVOICE:
                $sys_pref = "wf_sales_invoice";
                break;
            case ST_CUSTPAYMENT:
                $sys_pref = "wf_sales_payment";
                break;
            case ST_CUSTCREDIT:
                $sys_pref = "wf_sales_credit";
                break;
            case ST_PURCHORDER:
                $sys_pref = "wf_purchase_order";
                break;
            case ST_SUPPRECEIVE:
                $sys_pref = "wf_purchase_delivery";
                break;
            case ST_SUPPINVOICE:
                $sys_pref = "wf_purchase_invoice";
                break;
            case ST_SUPPAYMENT:
                $sys_pref = "wf_purchase_payment";
                break;
            case ST_SUPPCREDIT:
                $sys_pref = "wf_purchase_debit";
                break;
            case ST_SERVICEORDER:
                $sys_pref = "wf_service_order";
                break;
            case ST_WORKORDER:
                $sys_pref = "wf_work_order";
                break;
            case ST_SOISSUE:
                $sys_pref = "wf_service_order_issue";
                break;
            case ST_DELIVER:
                $sys_pref = "wf_service_order_delivery";
                break;
            case ST_ISSUEMATERIAL:
                $sys_pref = "wf_issue_material";
                break;
            case ST_LOCSEND:
                $sys_pref = "wf_send_loc_transfer";
                break;
            case ST_SALESORDER_STUFFING:
                $sys_pref = "wf_stuffing_order";
                break;
        }
    }
    $is_part = get_company_pref($sys_pref);
    if ($is_part == 1) {
        $sql = "SELECT * FROM " . TB_PREF . "wf_case WHERE type_id = " .
                 db_escape($trans_type) . " AND trans_no = " . db_escape($trans_no);
        $result = db_query($sql, "Cannot get workflow case details");
        if (db_num_rows($result) > 0) {
            $row = db_fetch($result);
            if ($row["case_status"] == ST_WF_APPROVE)
                return true;
            else
                return false;
        } else {
            return true;
        }
    } else {
        return true;//The passed transaction is not part of work flow authorization so ignore, return true.
    }
}

//07042017::Ticket#243-Workflow phase 2 changes
function get_approver($trans_type, $trans_no) {
    $sql = "SELECT revised_user FROM " . TB_PREF . "wf_case WHERE type_id = " .
            db_escape($trans_type) . " AND trans_no = " . db_escape($trans_no) . " AND case_status = " . ST_WF_APPROVE;
    $result = db_query($sql, "Cannot get workflow case details");
    if (db_num_rows($result) > 0) {
        $row = db_fetch($result);
        return $row['revised_user'];
    } else {
        return null;
    }
}

//18042017::Ticket#258: Improve approval notification status for transactions
function get_wf_status ($trans_type, $trans_no)
{
    global $wf_status_array;
    $sql = "SELECT case_status FROM " . TB_PREF . "wf_case WHERE type_id = " .
             db_escape($trans_type) . " AND trans_no = " . db_escape($trans_no);
    $result = db_query($sql, "Cannot get workflow case status details");
    if (db_num_rows($result) > 0) {
        $row = db_fetch($result);
        return $wf_status_array[$row['case_status']];
    } else {
        return "NA";
    }
}
