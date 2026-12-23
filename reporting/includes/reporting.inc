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
// Link to printing single document with bulk report template file.
// Ex. label_cell(print_document_link($myrow['order_no'], _("Print")), $type);
// or display_note(print_document_link($order_no, _("Print this order")));
// You only need full parameter list for invoices/credit notes

//10052016::1.12.1	Ability to print Sales Order as Invoice
//25022017:: Print service order
//02032017::Service order detailed report with images
//04042017::Ticket#242 - Print Sales order in Excel
//14062017::Ticket#301-Handle assortment packages in Sales Orders - New Proforma Invoice with assortment
//20062017::Ticket#310-Handle assortment packages in Sales Orders - Packing slip Excel
//21062017::Ticket#312: Assorted order report Excel with item list
//22062017::Ticket#313: Assorted order report PDF with item list
//Ticket#350 - New Purchase Order report with malayalam titles
//12102017::Ticket#443: Service Order Issue Report in PDF
//17102017::Ticket#380: Tax Invoice for export orders
//02012018::Ticket#529: New Custom Service Order Report
//25012018::Ticket#562: Save Return Reason & Print Service Order Returns
//27052018::Ticket#737: Packing management
//12082019::Feature#99::Material Tracking
//02092019::Feature#100::Inventory Transfer
//18092019::Feature#107:New service order detailed report similar to service order view with images.
//14102019::Feature#57: Purchase Return & Rejection Return
//16092019::Feature#101::v3 Enhancement - Packing & Stuffing
//23012020::Bug #181 - Inpass formatting issue if . number of rows does not fit on a single half sheet.
//12052020::Feature #258 - Phase 3 - a. [9]Single page print for location transfer outpass and inpass.
function print_document_link($doc_no, $link_text, $link=true, $type_no, 
	$icon=false, $class='printlink', $id='', $email=0, $extra=0)
{
	global $path_to_root, $def_print_orientation;
	include_once($path_to_root . "/includes/types.inc");

	$url = $path_to_root.'/reporting/prn_redirect.php?';
	$def_orientation = (isset($def_print_orientation) && $def_print_orientation == 1 ? 1 : 0);

	switch ($type_no)
	{
		case ST_SALESQUOTE :
			$rep = 111;
			// from, to, currency, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case ST_SALESORDER :
			if ($link_text == "Invoice")
				$rep = 1091;
            else if ($link_text == "ProformaSummary")
				    $rep = 1092;
            else if ($link_text == "Proformaxls")
                $rep = 1093;
            else if ($link_text == "Proforma Excel")
                $rep = 10931;
            else if ($link_text == "ProformaDetail")
                $rep = 1094;
            else if ($link_text == "ProformaPackingSlip")
                $rep = 1095;
            else if ($link_text == "PackingSlip Excel")
                $rep = 10932;
            else if ($link_text == "Proforma Assorted Packing Slip Excel")
                $rep = 10934;
            else if ($link_text == "Print Assorted")
                $rep = 1096;
            else if ($link_text == "Print Assorted 1")
                $rep = 1097;
            else if ($link_text == "Print Assorted Excel")
                $rep = 10933;
            else if ($link_text == "Print Assorted Excel 1")
                $rep = 10935;
            else
				$rep = 109;
			// from, to, currency, email, quote, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => 0, 
				'PARAM_5' => '',
				'PARAM_6' => $def_orientation);
			break;
		case ST_CUSTDELIVERY :
			$rep = 110;
			// from, to, email, packing slip, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => $email,
				'PARAM_3' => $extra,
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case ST_SALESINVOICE : // Sales Invoice
		case ST_CUSTCREDIT : // Customer Credit Note
		    $rep = $type_no==ST_CUSTCREDIT ? 113 : 107;
		    
		    if ($link_text == 'Print Tax Invoice')
		    {
		        $rep = 1071;//17102017::Ticket#380: Tax Invoice for export orders
		    }
		    if ($link_text == 'Print Customs Invoice')
		    {
		        $rep = 1072;//17102017::Ticket#380: Tax Invoice for export orders
		    }
		    if ($link_text == 'Print Final Invoice')
		    {
		        $rep = 1073;//01082018::Ticket#817: Sales invoice in Excel format per the format provided.
		    }
		    if ($link_text == 'Print Packing Slip')
		    {
		        $rep = 1074;//01082018::Ticket#818: Packing list based on Final invoice per the supplier sample.
		    }
		    
			// from, to, currency, email, paylink, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => '', 
				'PARAM_6' => $def_orientation);
			break;
		case ST_PURCHORDER :
		    if ($link_text == "Print PO")
		        $rep = 2091;
            else if ($link_text == "Landing Report")
                $rep = 2092;
            else 
			    $rep = 209;
			// from, to, currency, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case ST_SUPPRECEIVE :
			$rep = 213;
			// from, to, currency, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case ST_PURCHASERETURNS :
		    $rep = 214;
		    // from, to, currency, email, comments, orientation
		    $ar = array(
		        'PARAM_0' => $doc_no,
		        'PARAM_1' => $doc_no,
		        'PARAM_2' => '',
		        'PARAM_3' => $email,
		        'PARAM_4' => '',
		        'PARAM_5' => $def_orientation);
		    break;
		case ST_PURCHASEREPLACE :
		    $rep = 215;
		    // from, to, currency, email, comments, orientation
		    $ar = array(
		        'PARAM_0' => $doc_no,
		        'PARAM_1' => $doc_no,
		        'PARAM_2' => '',
		        'PARAM_3' => $email,
		        'PARAM_4' => '',
		        'PARAM_5' => $def_orientation);
		    break;
		case ST_CUSTPAYMENT :
			$rep = 112;
			// from, to, currency, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => '',
				'PARAM_4' => $def_orientation);
			break;
		case ST_SUPPAYMENT :
			$rep = 210;
			// from, to, currency, email, comments, orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => '', 
				'PARAM_3' => $email, 
				'PARAM_4' => '',
				'PARAM_5' => $def_orientation);
			break;
		case ST_WORKORDER :
			 $rep = 409;
			// from, to, email, comments orientation
			$ar = array(
				'PARAM_0' => $doc_no, 
				'PARAM_1' => $doc_no, 
				'PARAM_2' => $email, 
				'PARAM_3' => '', 
				'PARAM_4' => $def_orientation);
			break;
			//18032017::WO detailed report with images
	     case ST_WORKORDER_DETAIL :
	        $rep = 4091;
			    // from, to, email, comments, orientation
			    $ar = array(
			            'PARAM_0' => $doc_no,
			            'PARAM_1' => $doc_no,
			            'PARAM_3' => $email,
			            'PARAM_4' => '',
			            'PARAM_5' => $def_orientation);
			    break;
			
			//YIS::ADDED::25022017::Service Order
			//02012018::Ticket#529: New Custom Service Order Report
			case ST_SERVICEORDER :
			    if ($link_text == "Print SO")
			         $rep = 4101;
	            else if ($link_text == "Print SO Excel")
	                $rep = 4106;
			    else if ($link_text == "Print Custom")
			        $rep = 4110;
			    else
			         $rep = 410;
			    // from, to, email, comments, orientation
			    $ar = array(
			     'PARAM_0' => $doc_no,
			     'PARAM_1' => $doc_no,
			     'PARAM_3' => $email,
			     'PARAM_4' => '',
			     'PARAM_5' => $def_orientation);
			    break;
	       //22122017::Ticket#508: Ability to print inventory location transfer as outpass
		   //12052020::Feature #258 - Phase 3 - a. [9]Single page print for location transfer outpass and inpass.
			case ST_LOCSEND:
			    if ($link_text == "Print Out Pass a4")
			        $rep = 41082;
			    else
			        $rep = 4108;
	           // from, to, email, comments, orientation
			     $ar = array(
			         'PARAM_0' => $doc_no,
			         'PARAM_1' => $doc_no,
			         'PARAM_3' => $email,
			         'PARAM_4' => '',
			         'PARAM_5' => $def_orientation);
            break;
            //02092019::Feature#100::Inventory Transfer - Added New
            //12052020::Feature #258 - Phase 3 - a. [9]Single page print for location transfer outpass and inpass.
			case ST_LOCTRANSFER:
			    if ($link_text == "Print In Pass a4")
			        $rep = 41083;
			    else
			        $rep = 41081;
			    // from, to, email, comments, orientation
			    $ar = array(
			        'PARAM_0' => $doc_no,
			        'PARAM_1' => $doc_no,
			        'PARAM_3' => $email,
			        'PARAM_4' => '',
			        'PARAM_5' => $def_orientation);
			    break;
			case ST_SALESORDER_STUFFING:
			    $rep = 411;
			    // from, to, currency, email, comments, orientation
			    $ar = array(
			        'PARAM_0' => $doc_no,
			        'PARAM_1' => $doc_no,
			        'PARAM_2' => '',
			        'PARAM_3' => $email,
			        'PARAM_4' => '',
			        'PARAM_5' => $def_orientation
			    );
			    break;
			    //16092019::Feature#101::v3 Enhancement - Packing & Stuffing
			case ST_STUFFINGORDER_ISSUE:
			    $rep = 316;
			    // from, to, email, comments, orientation
			    $ar = array(
			        'PARAM_0' => $doc_no,
			        'PARAM_1' => $doc_no,
			        'PARAM_3' => $email,
			        'PARAM_4' => '',
			        'PARAM_5' => $def_orientation);
			    break;
			    //16092019::Feature#101::v3 Enhancement - Packing & Stuffing
			case ST_STUFFINGORDER_ISSUE_RETURN:
			    $rep = 317;
			    // from, to, email, comments, orientation
			    $ar = array(
			        'PARAM_0' => $doc_no,
			        'PARAM_1' => $doc_no,
			        'PARAM_3' => $email,
			        'PARAM_4' => '',
			        'PARAM_5' => $def_orientation);
			    break;
            //12082019::Feature#99::Material Tracking
			case ST_ISSUEMATERIAL:
			    $rep = 312;
			    // from, to, email, comments, orientation
			    $ar = array(
			        'PARAM_0' => $doc_no,
			        'PARAM_1' => $doc_no,
			        'PARAM_3' => $email,
			        'PARAM_4' => '',
			        'PARAM_5' => $def_orientation);
			    break;
			    
			//12082019::Feature#99::Material Tracking
			case ST_ISSUEMATERIAL_RETURN:
			    $rep = 313;
			    // from, to, email, comments, orientation
			    $ar = array(
			        'PARAM_0' => $doc_no,
			        'PARAM_1' => $doc_no,
			        'PARAM_3' => $email,
			        'PARAM_4' => '',
			        'PARAM_5' => $def_orientation);
			    break;
	       //30082017::Ticket#351: New Service Order item issue report
	       //12102017::Ticket#443: Service Order Issue Report in PDF
	       //02112017::Ticket#461: Inquiry for Landings & Release
			case ST_SOISSUE:
			    if ($link_text == "Delivery Report" || $link_text == "Delivery Return Report")
			        $rep = 4105;
	            else
	                $rep = 4104;
                // from, to, email, comments, orientation
			            $ar = array(
			                    'PARAM_0' => $doc_no,
			                    'PARAM_1' => $doc_no,
			                    'PARAM_3' => $email,
			                    'PARAM_4' => '',
			                    'PARAM_5' => $def_orientation);
			            break;
			//26122017::Ticket#513: Print service order receipts as In Pass
			case ST_SORECEIVE:
			    if ($link_text == "In Pass Large")
			        $rep = 41091;
			    else
			        $rep = 4109;
			    // from, to, email, comments, orientation
			    $ar = array(
			            'PARAM_0' => $doc_no,
			            'PARAM_1' => $doc_no,
			            'PARAM_3' => $email,
			            'PARAM_4' => '',
			            'PARAM_5' => $def_orientation);
			    break;
	       
		  //25012018::Ticket#562: Save Return Reason & Print Service Order Returns
          case ST_RETURN:
              $rep = 4111;
			    // from, to, email, comments, orientation
			    $ar = array(
			            'PARAM_0' => $doc_no,
			            'PARAM_1' => $doc_no,
			            'PARAM_3' => $email,
			            'PARAM_4' => '',
			            'PARAM_5' => $def_orientation);
			    break;
			    
	       //05052020::Feature #249 - Phase 3 - Service Order settlement report enhancements
          case ST_SOSETTLEMENT:
              $rep = 40992;
              // from, to, email, comments, orientation
              $ar = array(
                  'PARAM_0' => $doc_no,
                  'PARAM_1' => $doc_no,
                  'PARAM_3' => $email,
                  'PARAM_4' => '',
                  'PARAM_5' => $def_orientation);
              break;
              
	       //02032017::Service order detailed report with images
	       case 200 :
	           $rep = 4100;
	           // from, to, email, comments, orientation
	           $ar = array(
	                   'PARAM_0' => $doc_no,
	                   'PARAM_1' => $doc_no,
	                   'PARAM_3' => $email,
	                   'PARAM_4' => '',
	                   'PARAM_5' => $def_orientation);
            break;
            //11032017::PO detailed report with images
            case 201 :
                $rep = 2090;
                // from, to, email, comments, orientation
                $ar = array(
                        'PARAM_0' => $doc_no,
                        'PARAM_1' => $doc_no,
                        'PARAM_3' => $email,
                        'PARAM_4' => '',
                        'PARAM_5' => $def_orientation);
            break;
            //260920172017::Service order detailed report with material requirements
            case 202 :
                $rep = 4103;
                // from, to, email, comments, orientation
                $ar = array(
                        'PARAM_0' => $doc_no,
                        'PARAM_1' => $doc_no,
                        'PARAM_3' => $email,
                        'PARAM_4' => '',
                        'PARAM_5' => $def_orientation);
            break;
            //16122017::Ticket#493: Additional Service Order PDF report without prices
            case 203 :
                $rep = 4107;
                // from, to, email, comments, orientation
                $ar = array(
                        'PARAM_0' => $doc_no,
                        'PARAM_1' => $doc_no,
                        'PARAM_3' => $email,
                        'PARAM_4' => '',
                        'PARAM_5' => $def_orientation);
                break;
            case 204 :
                $rep = 4112;
                // from, to, email, comments, orientation
                $ar = array(
                        'PARAM_0' => $doc_no,
                        'PARAM_1' => $doc_no,
                        'PARAM_3' => $email,
                        'PARAM_4' => '',
                        'PARAM_5' => $def_orientation);
                break;
                
                //18092019::Feature#107:New service order detailed report similar to service order view with images.
            case 205 :
                $rep = 4113;
                // from, to, email, comments, orientation
                $ar = array(
                    'PARAM_0' => $doc_no,
                    'PARAM_1' => $doc_no,
                    'PARAM_3' => $email,
                    'PARAM_4' => '',
                    'PARAM_5' => $def_orientation);
                break;
            //27052018::Ticket#737: Packing management
            case ST_PACKING :
                $rep = 4113;
                // from, to, email, comments, orientation
                $ar = array(
                        'PARAM_0' => $doc_no,
                        'PARAM_1' => $doc_no,
                        'PARAM_3' => $email,
                        'PARAM_4' => '',
                        'PARAM_5' => $def_orientation);
                break;
            case ST_EMPLPAYMENT://Print Payslip
                $rep = 801;
                // from, to, email, comments orientation
                $ar = array(
                        'PARAM_0' => $doc_no,
                        'PARAM_1' => $doc_no,
                        'PARAM_2' => $email,
                        'PARAM_3' => '',
                        'PARAM_4' => $def_orientation);
                break;
            case ST_SETTLEMENT :
                $rep = 4099;
                if ($link_text == "Settlement Excel")
                    $rep = 40991;
                else
                    $rep = 4099;
                // from, to, email, comments, orientation
                $ar = array(
                        'PARAM_0' => $doc_no,
                        'PARAM_1' => $doc_no,
                        'PARAM_2' => $email,
                        'PARAM_3' => $extra,
                        'PARAM_4' => $def_orientation);
                break;
                
//		default: $ar = array();
	}
	
	return print_link($link_text, $rep, $ar, "", $icon, $class, $id);
}
//
//	Universal link to any kind of report.
//
function print_link($link_text, $rep, $pars = array(), $dir = '', 
	$icon=false, $class='printlink', $id='')
{
	global $path_to_root, $pdf_debug;

	$url = $dir == '' ?  $path_to_root.'/reporting/prn_redirect.php?' : $dir;

	$id = default_focus($id);
	foreach($pars as $par => $val) {
		$pars[$par] = "$par=".urlencode($val);
	}
	$pars[] = 'REP_ID='.urlencode($rep);
	$url .= implode ('&', $pars);

	if ($class != '')
		$class = $pdf_debug ? '' : " class='$class'";
	if ($id != '')
		$id = " id='$id'";
	$pars = access_string($link_text);
	if (user_graphic_links() && $icon)
		$pars[0] = set_icon($icon, $pars[0]);
	return "<a target='_blank' href='$url'$id$class $pars[1]>$pars[0]</a>";
}

?>