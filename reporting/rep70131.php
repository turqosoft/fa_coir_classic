<?php
/**********************************************************************
    Copyright (C) FrontAccounting, LLC.
	Released under the terms of the GNU General Public License, GPL, 
	as published by the Free Software Foundation, either version 3 
	of the License, or (at your option) any later version.
    This program is distributed in the hope that it will be useful,
    but WITHOUT ANY WARRANTY; without even the implied warranty of
    MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  
    See the License here <http://www.gnu.org/licenses/gpl-3.0.html>.
***********************************************************************/
$page_security = 'SA_GLANALYTIC';
// ----------------------------------------------------------------
// Creator:	YIS
// date_:	09-08-2017
// Title:	GSTR 3B
// Ticket#383: GSTR 3B form in PDF
// ----------------------------------------------------------------
$path_to_root="..";

include_once($path_to_root . "/includes/session.inc");
include_once($path_to_root . "/includes/date_functions.inc");
include_once($path_to_root . "/includes/data_checks.inc");
include_once($path_to_root . "/gl/includes/gl_db.inc");
include_once($path_to_root . "/includes/ui/ui_view.inc");
include_once($path_to_root . "/taxes/db/tax_groups_db.inc");
include_once($path_to_root . "/sales/includes/db/customers_db.inc");
include_once($path_to_root . "/sales/includes/db/branches_db.inc");

//----------------------------------------------------------------------------------------------------

print_gstr_3b();

function getCustomerTransactions($from, $to)
{
    $from = date2sql($from);
    $to = date2sql($to);
    
    $sql = "SELECT ".TB_PREF."debtor_trans.*,
		(".TB_PREF."debtor_trans.ov_amount + ".TB_PREF."debtor_trans.ov_gst + ".TB_PREF."debtor_trans.ov_freight + ".TB_PREF."debtor_trans.ov_service_charge +
		".TB_PREF."debtor_trans.ov_freight_tax + ".TB_PREF."debtor_trans.ov_discount) * ".TB_PREF."debtor_trans.rate
		AS TotalAmount, ".TB_PREF."debtor_trans.alloc AS Allocated,
		((".TB_PREF."debtor_trans.type = ".ST_SALESINVOICE.")
		AND ".TB_PREF."debtor_trans.due_date < '$to') AS OverDue, cmt.memo_ AS memo
		FROM ".TB_PREF."debtor_trans, ".TB_PREF."comments cmt
    	WHERE ".TB_PREF."debtor_trans.tran_date >= '$from'
    	AND ".TB_PREF."debtor_trans.tran_date <= '$to'
		AND ".TB_PREF."debtor_trans.type <> ".ST_CUSTDELIVERY."
		AND cmt.type = ".TB_PREF."debtor_trans.type
		AND cmt.id = ".TB_PREF."debtor_trans.trans_no
    	ORDER BY ".TB_PREF."debtor_trans.tran_date";
    error_log(sprintf( _("rep70131.php::getCustomerTransactions()::SQL::%s"), $sql));
    return db_query($sql,"No transactions were returned");
}

/*
 * Get supplier transactions for getting non-taxed transasctions as well.
 */
function get_supplier_trans($from, $to, $trans_type=-1)
{
    $from = date2sql($from);
    $to = date2sql($to);
    
    $sql = "SELECT ".TB_PREF."supp_trans.*, (".TB_PREF."supp_trans.ov_amount+".TB_PREF."supp_trans.ov_gst+".TB_PREF."supp_trans.ov_discount
	        -".TB_PREF."supp_trans.service_charge-".TB_PREF."supp_trans.passing_charge+".TB_PREF."supp_trans.freight_cost+".TB_PREF."supp_trans.roundoff) AS Total,
		".TB_PREF."suppliers.supp_name AS supplier_name, ".TB_PREF."suppliers.curr_code AS SupplierCurrCode , ".TB_PREF."suppliers.gst_no AS gstin  , ".TB_PREF."suppliers.tax_group_id ";
    
    if ($trans_type == ST_SUPPAYMENT)
    {
        // it's a payment so also get the bank account
        $sql .= ", ".TB_PREF."bank_accounts.bank_name, ".TB_PREF."bank_accounts.bank_account_name, ".TB_PREF."bank_accounts.bank_curr_code,
			".TB_PREF."bank_accounts.account_type AS BankTransType, ".TB_PREF."bank_trans.amount AS BankAmount,
			".TB_PREF."bank_trans.ref ";
    }
    
    $sql .= " FROM ".TB_PREF."supp_trans, ".TB_PREF."suppliers ";
    
    if ($trans_type == ST_SUPPAYMENT)
    {
        // it's a payment so also get the bank account
        $sql .= ", ".TB_PREF."bank_trans, ".TB_PREF."bank_accounts";
    }
    
    $sql .= " WHERE ".TB_PREF."supp_trans.supplier_id=".TB_PREF."suppliers.supplier_id";
    
    if ($trans_type > 0)
        $sql .= " AND ".TB_PREF."supp_trans.type=".db_escape($trans_type);
        
        if ($trans_type == ST_SUPPAYMENT)
        {
            // it's a payment so also get the bank account
            $sql .= " AND ".TB_PREF."bank_trans.type=".db_escape($trans_type)."
			AND ".TB_PREF."bank_accounts.id=".TB_PREF."bank_trans.bank_act ";
        }
        
        $sql .= " AND ".TB_PREF."supp_trans.tran_date >= '$from'
                AND ".TB_PREF."supp_trans.tran_date <= '$to'";
                        
        
        error_log(sprintf(_("YIS::supp_trans_db.inc::get_supp_trans()::SQL:: %s "), $sql));
        $result = db_query($sql, "Cannot retreive a supplier transaction");
        return $result;
}


function getTaxTransactions($from, $to)
{
    $fromdate = date2sql($from);
    $todate = date2sql($to);
    
    $sql = "SELECT tt.name as taxname, taxrec.*, taxrec.amount*ex_rate AS amount,
	            taxrec.net_amount*ex_rate AS net_amount,
				IF(ISNULL(supp.supp_name), debt.name, supp.supp_name) as name,
                IF(ISNULL(supp.gst_no), debt.tax_id, supp.gst_no) as gstin,
				branch.br_name, 
                IF(ISNULL(supp.tax_group_id), branch.tax_group_id, supp.tax_group_id) as tax_group_id
		FROM ".TB_PREF."trans_tax_details taxrec
		LEFT JOIN ".TB_PREF."tax_types tt
			ON taxrec.tax_type_id=tt.id
		LEFT JOIN ".TB_PREF."supp_trans strans
			ON taxrec.trans_no=strans.trans_no AND taxrec.trans_type=strans.type
		LEFT JOIN ".TB_PREF."suppliers as supp ON strans.supplier_id=supp.supplier_id
		LEFT JOIN ".TB_PREF."debtor_trans dtrans
			ON taxrec.trans_no=dtrans.trans_no AND taxrec.trans_type=dtrans.type
		LEFT JOIN ".TB_PREF."debtors_master as debt ON dtrans.debtor_no=debt.debtor_no
		LEFT JOIN ".TB_PREF."cust_branch as branch ON dtrans.branch_code=branch.branch_code
		WHERE (taxrec.amount <> 0 OR taxrec.net_amount <> 0)
			AND taxrec.trans_type <> ".ST_CUSTDELIVERY."
			AND taxrec.tran_date >= '$fromdate'
			AND taxrec.tran_date <= '$todate'
			ORDER BY taxrec.trans_type, taxrec.tran_date, taxrec.trans_no, taxrec.ex_rate";
    error_log(sprintf( _("rep70131.php::getTaxTransactions()::SQL::%s"), $sql));
    return db_query($sql,"No transactions were returned");
}

function getTaxTypes()
{
    $sql = "SELECT * FROM ".TB_PREF."tax_types ORDER BY id";
    return db_query($sql,"No transactions were returned");
}

function getTaxClass()
{
    $sql = "SELECT distinct(tax_class) FROM ".TB_PREF."tax_types ORDER BY id";
    return db_query($sql,"No transactions were returned");
}

function getTaxClassForTaxType($tax_type_id)
{
    $sql = "SELECT tax_class FROM ".TB_PREF."tax_types where id = " . $tax_type_id;
    $result = db_query($sql,"No transactions were returned");
    return db_fetch($result);
}

function getTaxName($id)
{
    $sql = "SELECT name FROM ".TB_PREF."tax_types WHERE id=$id";
    $result = db_query($sql,"No transactions were returned");
    $row = db_fetch($result);
    return $row[0];
}

//----------------------------------------------------------------------------------------------------

function print_gstr_3b()
{
    global $path_to_root, $systypes_array;

    $from = $_POST['PARAM_0'];
    $to = $_POST['PARAM_1'];
    $comments = $_POST['PARAM_2'];
	$orientation = $_POST['PARAM_3'];
	$destination = $_POST['PARAM_4'];
	
	if ($destination)
		include_once($path_to_root . "/reporting/includes/excel_report.inc");
	else
		include_once($path_to_root . "/reporting/includes/pdf_report.inc");

	$orientation = ($orientation ? 'L' : 'P');
    $dec = user_price_dec();
    
    $res = getTaxTypes();
    
    $taxes = array();
    while ($tax=db_fetch($res))
        $taxes[$tax['id']] = array('in'=>0, 'out'=>0, 'in'=>0, 'out'=>0, 'taxin'=>0, 'taxout'=>0);
        //$taxes[$tax['id']] = array('in'=>0, 'out'=>0, 'taxin'=>0, 'taxout'=>0);
    
//     $tax_class = array();
//     $res_tax_class = getTaxClass();
//     while ($row_tax_class=db_fetch($res_tax_class))
//         $tax_class[] = $row_tax_class[0];
        
$tax_amount[] = array('gtotalin'=>0, 'gtotalout'=>0, 'totalin'=>0, 'totalout'=>0, 'igstin'=>0, 'igstout'=>0, 'cgstin'=>0, 'cgstout'=>0, 'sgstin'=>0, 'sgstout'=>0, 'cessin'=>0, 'cessout'=>0);
$exempted_amount[] = array('exempted_total'=>0);
$supp_total[] = array('supp_total'=>0);//Total for un-registered suppliers
$ur_supp_total[] = array('ur_supp_total'=>0);//Total for un-registered suppliers
$non_gst_outward[] = array('non_gst_outward');
$non_gst_outward_tax[] = array('non_gst_outward_tax');

$zero_rated[] = array('zero_rated'=>0);//Total for exports

    //$cols = array(0, 100, 240, 300, 400, 460, 520, 580);
    //$cols = array(0, 20, 100, 220, 300, 400, 460, 520, 580);
    //$cols = array(0, 30, 250, 308, 350, 405, 465, 520, 550);
    $cols = array(0, 30, 250, 300, 340, 390, 430, 480, 540);

    //$headers = array(_('Table#'), _('    Particulars'), _('Amount'), _('IGST'), _('CGST'), _('SGST'), _('Cess'), _('Tax Total'));
    $headers = array(_('Table#'), _('    Particulars'), _(''), _(''), _(''), _(''), _(''), _(''));
    $aligns = array('left','left', 'left', 'right', 'right', 'right', 'right', 'right');

    $params =   array( 	0 => $comments,
    				    1 => array('text' => _('Period'), 'from' => $from,'to' => $to),
                    	2 => array('text' => _('Type'), 'from' => 
						$systype == -1 ? _('All') : $systypes_array[$systype],
                            'to' => ''));

    $rep = new FrontReport(_('GSTR 3B'), "gstr3b", user_pagesize(), 9, $orientation);
    if ($orientation == 'L')
    	recalculate_cols($cols);

    $rep->Font();
    $rep->Info($params, $cols, $headers, $aligns);
    $rep->NewPage();

    if ($systype == -1)
        $systype = null;

    $transactions = getTaxTransactions($from, $to);

    $cur_trans_no = 0;
    while ($trans=db_fetch($transactions))
    {
        $tax_name = getTaxName($trans['tax_type_id']);
        $tax_class = substr($tax_name, 0, 4);
        error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::CLASS:: %s"), $tax_class));
        
        if (in_array($trans['trans_type'], array(ST_CUSTCREDIT,ST_SUPPINVOICE,ST_JOURNAL))) {
            $trans['net_amount'] *= -1;
            $trans['amount'] *= -1;
        }
        if ($trans['trans_type']==ST_JOURNAL && $trans['amount']<0) {
            $taxes[$trans['tax_type_id']]['taxin'] += $trans['amount'];
            $taxes[$trans['tax_type_id']]['in'] += $trans['net_amount'];
            
            if ($tax_class == 'CGST') {
                $tax_amount['cgstin'] += $trans['amount'];
            } else if ($tax_class == 'SGST') {
                $tax_amount['sgstin'] += $trans['amount'];
            } else if ($tax_class == 'IGST') {
                $tax_amount['igstin'] += $trans['amount'];
            }
            if ($cur_trans_no != $trans['trans_no']) {
                $tax_amount['totalin'] += $trans['net_amount'];
                $tax_amount['gtotalin'] += $trans['net_amount'] ;
                $tax_amount['gtotalin'] += $trans['amount'] ;
                if ($trans['gstin'] == 'UR')
                    $ur_amount['supp_total'] += $trans['net_amount'];
                error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Trans# %s -- net_amount:: %s"), $trans['trans_no'], $trans['net_amount']));
                $cur_trans_no = $trans['trans_no'];
            } else {//Don't add total twice
                //Add only tax
                $tax_amount['gtotalin'] += $trans['amount'] ;
            }
        }
        elseif ($trans['trans_type']==ST_JOURNAL && $trans['amount']>=0) {
            $taxes[$trans['tax_type_id']]['taxout'] += $trans['amount'];
            $taxes[$trans['tax_type_id']]['out'] += $trans['net_amount'];
            
            if ($tax_class == 'CGST') {
                $tax_amount['cgstout'] += $trans['amount'];
            } else if ($tax_class == 'SGST') {
                $tax_amount['sgstout'] += $trans['amount'];
            } else if ($tax_class == 'IGST') {
                $tax_amount['igstout'] += $trans['amount'];
            } else {
                $non_gst_outward['non_gst_outward'] += $trans['net_amount'];
                $non_gst_outward_tax['non_gst_outward_tax'] += $trans['amount'];
            }
            
            if ($cur_trans_no != $trans['trans_no']) {
                $tax_amount['totalout'] += $trans['net_amount'];
                $tax_amount['gtotalout'] += $trans['net_amount'] ;
                $tax_amount['gtotalout'] += $trans['amount'] ;
                error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Trans# %s -- net_amount:: %s"), $trans['trans_no'], $trans['net_amount']));
                $cur_trans_no = $trans['trans_no'];
            } else {
                $tax_amount['gtotalout'] += $trans['amount'] ;
            }
        }
        elseif (in_array($trans['trans_type'], array(ST_BANKDEPOSIT,ST_SALESINVOICE,ST_CUSTCREDIT))) {
            $taxes[$trans['tax_type_id']]['taxout'] += $trans['amount'];
            $taxes[$trans['tax_type_id']]['out'] += $trans['net_amount'];
            
            if ($tax_class == 'CGST') {
                $tax_amount['cgstout'] += $trans['amount'];
            } else if ($tax_class == 'SGST') {
                $tax_amount['sgstout'] += $trans['amount'];
            } else if ($tax_class == 'IGST') {
                $tax_amount['igstout'] += $trans['amount'];
            } else {
                $non_gst_outward['non_gst_outward'] += $trans['net_amount'];
                $non_gst_outward_tax['non_gst_outward_tax'] += $trans['amount'];
            }
            
            if ($cur_trans_no != $trans['trans_no']) {
                $tax_amount['totalout'] += $trans['net_amount'];
                $tax_amount['gtotalout'] += $trans['net_amount'] ;
                $tax_amount['gtotalout'] += $trans['amount'] ;
                error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Trans# %s -- net_amount:: %s"), $trans['trans_no'], $trans['net_amount']));
                $cur_trans_no = $trans['trans_no'];
            } else {
                $tax_amount['gtotalout'] += $trans['amount'] ;
            }
        } else {
            $taxes[$trans['tax_type_id']]['taxin'] += $trans['amount'];
            $taxes[$trans['tax_type_id']]['in'] += $trans['net_amount'];
            if ($tax_class == 'CGST') {
                $tax_amount['cgstin'] += $trans['amount'];
            } else if ($tax_class == 'SGST') {
                $tax_amount['sgstin'] += $trans['amount'];
            } else if ($tax_class == 'IGST') {
                $tax_amount['igstin'] += $trans['amount'];
            }
            
            if ($cur_trans_no != $trans['trans_no']) {
                $tax_amount['totalin'] += $trans['net_amount'];
                $tax_amount['gtotalin'] += $trans['net_amount'] ;
                $tax_amount['gtotalin'] += $trans['amount'] ;
                error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Trans# %s -- net_amount:: %s"), $trans['trans_no'], $trans['net_amount']));
                $cur_trans_no = $trans['trans_no'];
                error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::GSTIN:: %s"), $trans['gstin']));
                if ($trans['gstin'] == 'UR')
                    $ur_amount['supp_total'] += $trans['net_amount'];
            } else {
                $tax_amount['gtotalin'] += $trans['amount'] ;
            }
        }
        
    }
    
    $taxtotal = 0;
    foreach( $taxes as $id=>$sum)
    {
//         $tx = getTaxInfo($id);
//        $rep->TextCol(0, 1,	"1");
//        $rep->TextCol(1, 2, "   Outward Taxable Supplies");
//         $rep->AmountCol(2, 3, $sum['out'], $dec);
//         $rep->AmountCol(2, 3, $sum['taxout'], $dec);
//         $rep->AmountCol(3, 4, $sum['in'], $dec);
//         $rep->AmountCol(4, 5, $sum['taxin'], $dec);
//         $rep->AmountCol(5, 6, $sum['taxout']+$sum['taxin'], $dec);
        $taxtotal += $sum['taxout']+$sum['taxin'];
//         $rep->AmountCol(7, 8, $taxtotal);
//         $rep->NewLine();
    }
    
    
//     foreach( $taxes as $id=>$sum)
//     {
//         $tax_name = getTaxName($id);
//         $tax_class = substr($tax_name, 0, 4);
//     }

$cust_trans = getCustomerTransactions($from, $to);
while ($trans=db_fetch($cust_trans))
{
    $cust_branch_code = $trans['branch_code'];
    error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::branch code:: %s"), $cust_branch_code));
    $cust_branch_row = get_branch($cust_branch_code);
    
    $tax_group_id = $cust_branch_row['tax_group_id'];
    error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Tax group id for customer branch:: %s"), $tax_group_id));
    
    //$tax_group_id = $trans['tax_group_id'];
    $tax_group_row = get_tax_group($tax_group_id);
    $tax_group = $tax_group_row['name'];
    error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Tax group for customer branch:: %s"), $tax_group));
    
    if ($tax_group == 'Zero Rated') {
        error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Total for zero rated customer:: %s"), $trans['TotalAmount']));
        $zero_rated['zero_rated'] += $trans['TotalAmount'];
    }
    
//     //(e)    Non-GST outward supplies – details of any supplies made by you kept wholly out of GST. For eg, alcohol and petroleum products.
//     if ($tax_group != 'Zero Rated' && $tax_group != 'IGST' && $tax_group != 'GST' ) {
//         error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Total for Non-GST outward supplies:: %s"), $trans['TotalAmount']));
//         $non_gst_outward['non_gst_outward'] += $trans['TotalAmount'];
//     }
    
    
    error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Cust Trans# %s -- net_amount:: %s-- Tax:: %s"), $trans['trans_no'], $trans['TotalAmount'], $trans['ov_gst']));
    if ($trans['ov_gst'] == 0 && $tax_group != 'Zero Rated')
    {
        $exempted_amount['exempted_total'] += $trans['TotalAmount'];
    }
}

$supp_trans = get_supplier_trans($from, $to);
while ($trans=db_fetch($supp_trans))
{
   // error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Supp Trans# %s -- net_amount:: %s-- Tax:: %s"), $trans['trans_no'], $trans['Total'], $trans['ov_gst']));
    
    $tax_group_id = $trans['tax_group_id'];
    $tax_group_row = get_tax_group($tax_group_id);
    $tax_group = $tax_group_row['name'];
    //Sum of all transactions which are not part of GST or IGST
    
    //if ($trans['ov_gst'] == 0)//This is not working since IGST tax is not saved in transaction table
    
    /*
     * Actual logic to be implemented.
     * Get the list of all transactions for Un-registered dealers
     * Get the items involved in the transactions which are taxable
     * Add up the total for such items 
     */
    
    
    if ($tax_group != 'IGST' && $tax_group != GST)
    {
        $ur_supp_total['ur_supp_total'] += $trans['Total'];
    }
}
error_log(sprintf( _("## MAIN ## rep70131.php::print_gstr_3b()::Supp Trans for UR# net_amount:: %s"), $ur_supp_total['ur_supp_total']));

/*
      Value of Taxable Supplies = Value of invoices 
                                + value of debit notes 
                                – value of credit notes 
                                + value of advances received for which invoices have not been issued in the same month 
                                – value of advances adjusted against invoices
  */
           $rep->Font('bold');
           $currentrow = $rep->row;
           $rep->TextCol(0, 1,	"3.1");
           $rep->TextColLines(1, 5, "   Outward supplies and inward supplies liable to reverse charge");
           $rep->Font();
           
           $currentfontsize = $rep->fontSize;
           $rep->fontSize = 10;
           
           $rep->Font('bold');
           //Print all the TAX classes here
           $rep->TextCol(0, 2,	"                     Nature of Supplies");
           $rep->TextCol(2, 4,	"Taxable Value");
           $rep->TextCol(4, 5,	"IGST");
           $rep->TextCol(5, 6,	"CGST");
           $rep->TextCol(6, 7,	"SGST");
           $rep->TextCol(7, 8,	"CESS");
           
           $rep->Font();
           $rep->fontSize = $currentfontsize;
            
           $rep->NewLine();
           //Done
           $currentrow = $rep->row;
           $rep->TextCol(0, 1,	"a.");
           $rep->TextColLines(1, 2, "Outward Taxable Supplies(Other than zero rated, nil rated and exempted)");
           $rep->row = $currentrow;
           $rep->TextCol(2, 4,	$tax_amount['gtotalout']);
           $rep->TextCol(4, 5,	$tax_amount['igstout']);
           $rep->TextCol(5, 6,	$tax_amount['cgstout']);
           $rep->TextCol(6, 7,	$tax_amount['sgstout']);
           $rep->TextCol(7, 8,	"0");
           
           $rep->NewLine(2);
           $rep->TextCol(0, 1,	"b.");
           $rep->TextCol(1, 2, "Outward Taxable Supplies(Zero rated)");
           
           $rep->TextCol(2, 4,	$zero_rated['zero_rated']);
           $rep->TextCol(4, 5,	"0");
           $rep->TextCol(5, 6,	"0");
           $rep->TextCol(6, 7,	"0");
           $rep->TextCol(7, 8,	"0");
           
           $rep->NewLine(2);
           $rep->TextCol(0, 1,	"c.");
           $rep->TextCol(1, 2, "Other than outward supplies(Nil rated, Exempted)");

           $rep->TextCol(2, 4,	$exempted_amount['exempted_total']);
           $rep->TextCol(4, 5,	"0");
           $rep->TextCol(5, 6,	"0");
           $rep->TextCol(6, 7,	"0");
           $rep->TextCol(7, 8,	"0");
           
           $rep->NewLine(2);
           $rep->TextCol(0, 1,	"d.");
           $rep->TextCol(1, 2, "Inward Supplies(Liable to reverse charge)");
           
           $rep->TextCol(2, 4,	abs($ur_supp_total['ur_supp_total']));
           $rep->TextCol(4, 5,	"0");
           $rep->TextCol(5, 6,	"0");
           $rep->TextCol(6, 7,	"0");
           $rep->TextCol(7, 8,	"0");
           
           $rep->NewLine();
           $rep->TextCol(0, 1,	"e.");
           $rep->TextCol(1, 2, "Non-GST outward supplies");
           $rep->TextCol(2, 4,	abs($non_gst_outward['non_gst_outward']));
           $rep->TextCol(4, 5,	"0");
           $rep->TextCol(5, 6,	"0");
           $rep->TextCol(6, 7,	"0");
           $rep->TextCol(7, 8,	abs($non_gst_outward_tax['non_gst_outward_tax']));
           
           $rep->NewLine();
           
           $rep->Font('bold');
           $rep->TextCol(0, 1,	"3.2");
           $rep->TextColLines(1, 8, "   From 3.1(a) above, details of inter-state supplies made to unregistered persons, composition taxable persons and
                        UIN holders");
           $rep->Font();
           $rep->TextColLines(1, 5, "   Supplies made to un-registered persons");
           $rep->TextColLines(1, 5, "   Supplies made to composition taxable persons");
           $rep->TextColLines(1, 5, "   Supplies made to UIN holders");
           
           $rep->NewLine();
           
           $rep->Font('bold');
           $rep->TextCol(0, 1,	"4");
           $rep->TextColLines(1, 5, "   Eligible Input Tax Credit(ITC)");
           $rep->Font();
           
           $rep->TextCol(0, 1,	"A");
           $rep->TextColLines(1, 5, "   ITC available(Whether in full or part)");
           $rep->TextCol(0, 1,	"(1)");
           $rep->TextColLines(1, 5, "   Import of goods");
           $rep->TextCol(0, 1,	"(2)");
           $rep->TextColLines(1, 5, "   Import of services");
           $rep->TextCol(0, 1,	"(3)");
           $rep->TextColLines(1, 5, "   Inward Supplies(Liable to reverse charge other than 1 & 2 above)");
           $rep->TextCol(0, 1,	"(4)");
           $rep->TextColLines(1, 5, "   Inward Supplies from ISD");
           $rep->TextCol(0, 1,	"(5)");
           $rep->TextColLines(1, 5, "   All other ITC");
           
           $rep->TextCol(0, 1,	"B");
           $rep->TextColLines(1, 5, "   ITC Reversed");
           
           $rep->TextCol(0, 1,	"1.");
           $rep->TextColLines(1, 5, "   As per rules 42 & 43 of CGST Rules");
           $rep->TextCol(0, 1,	"2.");
           $rep->TextColLines(1, 5, "   Others");
           
           $rep->TextCol(0, 1,	"C");
           $rep->TextColLines(1, 5, "   Net ITC available (A) - (B)");
           
           $rep->TextCol(0, 1,	"D");
           $rep->TextColLines(1, 5, "   Ineligible ITC");
           
           $rep->TextCol(0, 1,	"1.");
           $rep->TextColLines(1, 5, "   As per section 17(5)");
           $rep->TextCol(0, 1,	"2.");
           $rep->TextColLines(1, 5, "   Others");
           
           $rep->NewLine();
           
           $rep->Font('bold');
           $rep->TextCol(0, 1,	"5");
           $rep->TextColLines(1, 5, "   Value of exempt, nil-rated and non-GST inward supplies");
           $rep->Font();
           
           $rep->TextColLines(1, 5, "   From a supplier under composition scheme, exempt and NIL rated supply");
           $rep->TextColLines(1, 5, "   Non-GST supply");
           
           
    $rep->End();
}

?>