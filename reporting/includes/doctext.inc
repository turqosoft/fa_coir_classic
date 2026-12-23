<?php
/**********************************************************************
    Copyright (C) YIS
    19042016::Added Order Description & Shipping Route
    19042016::Added case for ST_SUPPRECEIVE::2.3	Report: Inpass after GRN
    02032017::Print service order & detail report
    07032017::Notification address
    10042017::Ticket#248-Require rate in PO detailed report, header change in PO
    05082017::Ticket#378-Show required by on the top along with PO number
    18092017::Ticket#415: Landing Report
    17102017::Ticket#380: Tax Invoice for export orders
    25012018::Ticket#562: Save Return Reason & Print Service Order Returns
    23022018::Ticket#606: Multi page PO GRN printing wrongly
    29062019::Bug #84::Direct GRN not showing entered comments (Misc value)
    08072019::Feature#57::Purchase Return & Rejection Return
    12082019::Feature#99::Material Tracking
    02092019::Feature#100::Inventory Transfer
    14102019::Feature#57::Purchase Return & Rejection Return
    16092019::Feature#101::v3 Enhancement - Packing & Stuffing
***********************************************************************/
/*****
*
*	Set document type dependent elements of common page layout.
*
*/
//Values set from the respective reports for eg:rep107.php 
	$Addr1 = array(
			//'title' => _("Delivery Address"),
			'title' => _("Customer Address"),
			'name' => @$this->formData['br_name'] ? $this->formData['br_name'] : @$this->formData['DebtorName'], //Comment::Yukti::Modify::14032014
			'address' => @$this->formData['br_address'] ? $this->formData['br_address'] : @$this->formData['address'],
			'notes' => @$this->formData['notes']
	);
	$Addr2 = array(
			'title' => _("Billing Address(If other than delivery address)"),
			'name' => @$this->formData['deliver_to'],
			'address' => @$this->formData['delivery_address']
			//'address' => @$this->formData['br_post_address'] ? $this->formData['br_post_address'] : @$this->formData['address']
	);
	$Addr_Notify = array(
	        'title' => _("Notification Address"),
	        'address' => @$this->formData['notify_address']
	);
	
	if (!$this->headers) {
	/*
	 * Yukti::If local quotations need customized heading use the below code to do that:As of now no change.
	 */
	if ($this->formData['curr_code']  != LOCAL_CURRENCY)
	{
//		$this->headers = array(_(""), _("Marks & Nos.    Description of Goods"), _("No. & Package"), _("Quantity "), _("Rate         "),  _("Amount         "));
		$this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("Quantity       "), _("   Rate"),  _("Amount(". $this->currency . ")"));
		//		$this->headers = array(_("Marks & Nos."), _("No. & Package"), _("Description of Goods"), _("Quantity        "), _("Rate "),  _("Amount         "));
	} else
	{
		$this->headers = array(_(""), _("                Description of Goods"), _("No. & Package"), _("Quantity     "), _("Rate   "),  _("Amount(". $this->currency . ")"));
//		$this->headers = array(_("            "), _("Description of Goods"), _("No. & Package"), _("Quantity "), _("Rate         "),  _("Amount         "));
//		$this->headers = array(_("            "), _("No. & Package"), _("Description of Goods"), _("Quantity        "), _("Rate "),  _("Amount         "));
	}
	}
	
// for links use 'text' => 'url'
//	$Footer[0] = _("All amounts stated in") . " - " . @$this->formData['curr_code']; //Commented by Yukti

	switch ($this->formData['doctype'])
	{
		case ST_SALESQUOTE:
			//if ($this->formData['curr_code']  != "Rs") {/* Header should be different for international & local customers */
			//	$this->title = _("ORDER ACKNOWLEDGEMENT                        ");
			//} else {
				$this->title = _("QUOTATION                                    ");
			//}
			$this->formData['document_name'] =_("Quotation No.");
			$this->formData['document_date'] = $this->formData['ord_date'];
// 			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
// 				? $this->formData['reference'] : $this->formData['order_no'];
			//YIS::Comment::23112014::Print Quot# at the top and reference in the box
			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['order_no'])
				? $this->formData['order_no'] : $this->formData['reference'];
				
			//Comment::Yukti::Added::Taj::18062014
			$this->formData['customer_ref'] = $this->formData['customer_ref'];
			$this->formData['valid_until'] = sql2date($this->formData['delivery_date']);
			
			$miscstring = get_misc_string(ST_SALESQUOTE, $this->formData['order_no']);
			//YIS::Comment::Added::18102014::Get additional fields entered by user while creating quotation
			$transport = '';
			$incoterms = '';
			if ($miscstring != '') {
				$miscstringarray = explode("\n", $miscstring);
				
					foreach ($miscstringarray as $value) {
						$printval = explode(":", $value);
						switch (trim($printval[0])) {
						    case "Transport":
						    	$transport = trim($printval[1]);
						        break;
						    case "Incoterms":
						    	$incoterms = trim($printval[1]);
						        break;
						}
					}
			}
			
			$aux_info = array(
				_("Customer's Reference") => $this->formData["customer_ref"],
			//	_("Sales Person") => get_salesman_name($this->formData['salesman']),
			//	_("Your GSTIN") => $this->formData['tax_id'],
				//_("Transport") => $transport,//This value will be filled while traversing Misc values
				_("Transport") => $this->formData['shipper_name'],
				_("Incoterms") => $incoterms,//This value will be filled while traversing Misc values
				//_("Our Quotation No") => $this->formData['order_no'],
					//YIS::Comment::23112014::Print Quot# at the top and reference in the box
				_("Quotation Ref.") => $this->formData['reference'],
				_("Valid until") => sql2date($this->formData['delivery_date']),
			);
			
			$this->headers = array(_(""), _("Description of Goods"), _("No. & Package"), _("Quantity"), _("Rate           "),  _("Amount(". $this->currency . ")"));
			//$this->headers = array(_("Trans Type"), _("#"), _("Date"), _("Due Date"), _("Total Amount"), _("Left to Allocate"), _("This Allocation"));
			break;

			
			
	    case ST_SERVICEORDER://02032017::Print service order
	        $this->formData['document_date'] = $this->formData['ord_date'];
	        $this->formData['document_number'] = $this->formData['order_no'];
	        $this->formData['document_name'] = "PO No.";
	        
// 	        error_log(sprintf(_("YIS::doctext.inc::ST_SERVICEORDER::location_name:: %s "), $this->formData['location_name']));
// 	        error_log(sprintf(_("YIS::doctext.inc::ST_SERVICEORDER::delivery_address:: %s "), $this->formData['delivery_address']));
	        
	        $Addr1 = array(
	                'title' => _("Supplier Address"),
	                'name' => @$this->formData['supp_name'],
	                'address' => @$this->formData['address'],
	                'notes' => @$this->formData['notes']
	        );
	        $Addr2 = array(
	                'title' => _("Deliver To"),
	                'name' => @$this->formData['location_name'],
	                'address' => @$this->formData['delivery_address']
	        );
	        
	        
	        if ($this->formData['tax_id'])
	            $taxid = $this->formData['tax_id'];
	        else 
	            $taxid = "Not Provided";
	        
	            $miscstring = get_misc_string(ST_SERVICEORDER, $this->formData['order_no']);
	             
	        $aux_info = array(
	                //_("Customer's Reference") => $this->formData['supp_account_no'],
	                _("Customer's Order") => $this->formData['order_no'],
	                //_("Sales Person") => $this->formData['contact'],
	                _("Your GSTIN") => $taxid,
	                _("Supplier's Reference") => $this->formData['requisition_no'],
	                _("Order Date") => sql2date($this->formData['document_date']),
	                _("Payment Terms") => $this->formData['payment_terms'],
	                _("tandc") => $miscstring,
	        );
	        
	        //$this->headers = array(_("Code"), _("Item Description                         Required By"), _("No. & Package"), _("Quantity      "), _("Rate          "),  _("Amount(". $this->currency . ")"));
// 	        if (strlen($this->headers) == 0)
// 	           $this->headers = array(_(""), _("Item Description"), _(" "), _("Quantity      "), _("Rate          "),  _("Amount"));
	         
	        break;
	        
        case ST_SALESORDER_SUMMARY:
            $this->formData['document_name'] = "Order#";
            $this->formData['document_date'] = $this->formData['ord_date'];
            $this->formData['document_number'] = $this->formData['order_no'];
            $this->formData['document_reference'] = $this->formData['reference'];
            $this->headers = array(_("Description of Goods"), _(""), _(""), _("No. & Package"), _("Quantity Per Package"), _("Total Quantity"));
        break;

        //Ticket#415: Landing Report
        case ST_LANDING:
            $this->formData['document_name'] = "Landing#";
            $this->formData['document_date'] = $this->formData['landing_date'];
            $this->formData['document_number'] = $this->formData['landing_no'];
            $this->formData['document_reference'] = $this->formData['reference'];
            $this->headers = array(_("             Item"), _("Units"), _("Qty"), _("Weight(Kg)"),_("Rate"),_("Total"));
        break;
            
        case ST_SALESORDER_DETAIL:
            $this->formData['document_name'] = "Order#";
            $this->formData['document_date'] = $this->formData['ord_date'];
            $this->formData['document_number'] = $this->formData['order_no'];
            $this->formData['document_amount'] = $this->formData['order_no'];
            $this->formData['document_reference'] = $this->formData['reference'];
            $this->formData['customer_ref'] = $this->formData['customer_ref'];
            $this->formData['our_order_no'] = $this->formData['order_no'];
            
            $miscstring = get_misc_string(ST_SALESORDER, $this->formData['order_no']);
            $this->headers = array(_(""), _("Description of Goods"), _(""), _(""), _("Total Quantity"));
            
            break;
			
		case ST_SALESORDER://YIS::Modified::10052016::1.12.1	Ability to print Sales Order as Invoice
			//Yukti::To differentiate header for loacal and international sales
			//YIS:Per discussion with Taj on 29/11 show all header as PROFORMA invoice only
			//if ($this->formData['curr_code']  != LOCAL_CURRENCY) {
				//$this->title = ($print_as_quote==1 ? _("QUOTE                         ") : _("PROFORMA INVOICE                           "));
				/*
				 * Per discussion on 15/12/2014 additional requirement for an invoice even before the actual invoice is genearted.
				 */
				//$this->title = ($print_as_quote==1 ? _("INVOICE                         ") : _("PROFORMA INVOICE                           "));
// 				if ($this->currency != LOCAL_CURRENCY) {
// 					$this->title = _("PROFORMA INVOICE");
// 				} else if ($print_as_quote==1 ? _("INVOICE") : _("SALES ORDER"));
				
			//} else {
			//	$this->title = ($print_as_quote==1 ? _("QUOTE                         ") : _("SALES ORDER         	                     "));
			//}
			if (trim($this->title)=="PROFORMA INVOICE") $this->formData['document_name'] = "PI No.";
			if (trim($this->title)=="ORDER") $this->formData['document_name'] = "Order No.";
			if (trim($this->title)=="INVOICE") $this->formData['document_name'] = "Invoice No.";
			
			//$this->formData['document_name'] =_("Order No.");
			$this->formData['document_date'] = $this->formData['ord_date'];
//			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference']) ? $this->formData['reference'] : $this->formData['order_no'];
			
			$this->formData['document_number'] = $this->formData['order_no'];
			$this->formData['document_amount'] = $this->formData['order_no'];
			//YIS::Added::10052016::1.12.1	Ability to print Sales Order as Invoice
			$this->formData['document_reference'] = $this->formData['reference'];
				
			//Comment::Yukti::Added::Taj::18062014
			$this->formData['customer_ref'] = $this->formData['customer_ref'];
			$this->formData['our_order_no'] = $this->formData['order_no'];
			
			$miscstring = get_misc_string(ST_SALESORDER, $this->formData['order_no']);
			//YIS::Comment::Added::18102014::Get additional fields entered by user while creating quotation
			$incoterms = '';
			
			if ($this->currency != LOCAL_CURRENCY){//International Order
				if ($miscstring != '') {
					$miscstringarray = explode("\n", $miscstring);
					
						foreach ($miscstringarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
							    case "Pre-Carriage by":
							    	$precarriageby = trim($printval[1]);
							        break;
							    case "Place of Receipt by Pre-carrier":
							    	$placeofreceipt = trim($printval[1]);
							        break;
							    case "Vessel/Flight No.":
							    	$vesselflightno = trim($printval[1]);
							        break;
							    case "Port of Loading":
							    	$portofloading = trim($printval[1]);
							        break;
							    case "Port of Discharge":
							    	$portofdischarge = trim($printval[1]);
							        break;
							    case "Final Destination":
							    	$finaldestination = trim($printval[1]);
							        break;
							    case "Other References":
							    	$otherref = trim($printval[1]);
							        break;
							    case "Exporter Reference":
							    	$exporterref = trim($printval[1]);
							        break;
							    case "Incoterms":
							    	$incoterms = trim($printval[1]);
							    	$this->formData['incoterms'] = $incoterms;
							        break;
							    case "Additional Terms":
							    	$additionalterms = trim($printval[1]);
							        break;
							    case "Additional Claim Info":
							    	$additionalclaiminfo = trim($printval[1]);
							    	$this->formData['additionalclaiminfo'] = $additionalclaiminfo;
							        break;
							    case "Order Description":
							    	$orderdescription = trim($printval[1]);
							    	$this->formData['orderdescription'] = $orderdescription;
							    	break;
							   	case "Invoice Date"://Will be used in print order as invoice.
							    	$invoicedate = trim($printval[1]);
							    	$this->formData['invoicedate'] = $invoicedate;
							    	break;
                                case "Container No.":
							         $containerno = trim($printval[1]);
							         $this->formData['containerno'] = $containerno;
							         break;
							     case "Seal No.":
							         $sealno = trim($printval[1]);
							         $this->formData['sealno'] = $sealno;
							         break; 
							}
						}
				}
				
				$aux_info = array(
					_("Pre-Carriage by") => $precarriageby,
					_("Place of Receipt by Pre-carrier") => $placeofreceipt,//Comment::Yukti::Modified::22022014
					_("Vessel/Flight No.") => $vesselflightno,//Comment::Yukti::Modified::22022014
					_("Port of Loading") => $portofloading,
					_("Port of Discharge") => $portofdischarge,
					_("Final Destination") => $finaldestination,
					_("Other References") => $otherref,
					_("Exporter Reference") => $exporterref,
					_("Transport") => $this->formData['shipper_name'],
					_("Incoterms") => $incoterms,
						_("Additional Terms") => $additionalterms,
						_("Additional Claim Info") => $additionalclaiminfo,
						_("Order Description") => $orderdescription,
				);
			} else {//Local Orders
				//display_warning(sprintf(_("YIS::doctext.inc::report::miscstring %s "), $miscstring));
				if ($miscstring != '') {
					$miscstringarray = explode("\n", $miscstring);
					
						foreach ($miscstringarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
							    case "Vehicle No":
							    	$vehicleno = trim($printval[1]);
							    	//display_warning(sprintf(_("YIS::doctext.inc::report::miscstring --Adding:: %s "), $vehicleno));
							        break;
							    case "Dated":
							    	$dated = trim($printval[1]);
							    	//display_warning(sprintf(_("YIS::doctext.inc::report::miscstring --Adding:: %s "), $dated));
							        break;
							    case "Weight(Kgs)":
							    	$weightkgs = trim($printval[1]);
							    	//display_warning(sprintf(_("YIS::doctext.inc::report::miscstring --Adding:: %s "), $weightkgs));
							        break;
							    case "Freight":
							    	$freightpaid = trim($printval[1]);
							        break;
							    case "Marks":
							    	$marks = trim($printval[1]);
							        break;
							}
						}
				}
				$aux_info = array(
					_("Customer's Reference") => $this->formData["customer_ref"],
					//_("Sales Person") => get_salesman_name($this->formData['salesman']),//Comment::Yukti::Modified::22022014
					_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
					//_("Our Order No") => $this->formData['order_no'],
					_("Order Reference") => $this->formData['reference'],
					_("Delivery Date") => sql2date($this->formData['delivery_date']),
					_("Transport") => $this->formData['shipper_name'],
// Following fields not required in an order					
//					_("Vehicle No") => $vehicleno,
//					_("Dated") => $dated,
//					_("Weight Kgs") =>$weightkgs,
//					_("Freight") => $freightpaid,
//					_("Marks") => $marks,
				);
			}
			
			//Reference from quotation
			//$this->headers = array(_(""), _("Description of Goods"), _("No. & Package"), _("Quantity"), _("Rate           "),  _("Amount(". $this->currency . ")"));
//YIS::ADDED::15012015::Customer header
			if ($this->formData['curr_code']  != LOCAL_CURRENCY)
			{
			    if ($this->title == "PACKING LIST")
			        $this->headers = array(_("Marks & Nos."), _("Description of Goods   No. & Package"), _("Nt. Wt."), _("Gr. Wt."), _("Serial#"),  _("Dimension"), _("Total"), _("Total"));
			    else
				    $this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("            No. & Package"), _("Quantity"), _("Rate          "),  _("Amount   "));
			} else
			{
				$this->headers = array(_(""), _("Description of Goods"), _("No. & Package"), _("Quantity       "), _("Rate"),  _("Amount(". $this->currency . ")"));
				//$this->headers = array(_(""), _("Description of Goods"), _("No. & Package  "), _("Quantity     "), _("   Rate   "),  _(" Amount(". $this->currency . ")   "));
//				$this->headers = array(_(""), _("Description of Goods"), _("No.&Package"), _("Quantity"), _("Rate          "),  _("  Amount(". $this->currency . ")   "));
			}
				
			break;

		case ST_CUSTDELIVERY:
			//$this->title = ($packing_slip==1 ? _("PACKING SLIP                         ") : _("DELIVERY NOTE                        "));
			//$this->formData['document_name'] = _("Delivery Note No.");
			//$this->formData['document_name'] = (trim($this->title)=="DELIVERY NOTE" ? _("Delivery Note No.") : _("Invoice No."));
			
			//YIS::Modified::15012015::Print delivery note as deliverynote/packing slip/invoice
			if (trim($this->title)=="DELIVERY NOTE") $this->formData['document_name'] = "Delivery Note No.";
			else if (trim($this->title)=="PACKING LIST") $this->formData['document_name'] = "Packing List No.";
			else if (trim($this->title)=="INVOICE") $this->formData['document_name'] = "Invoice No.";
			
			
			if (@$packing_slip)
				$Payment_Terms = '';
			$ref = $this->formData['order_'];
			//display_warning(sprintf(_("YIS::doctext.inc::ORDER:-# %s "), $ref));
			if ($print_invoice_no == 0)
			{
				$ref = get_reference(ST_SALESORDER, $this->formData['order_']);
				if (!$ref)
					$ref = $this->formData['order_'];
			}

			$miscstring = get_misc_string(ST_CUSTDELIVERY, $this->formData['trans_no']);
			//display_warning(sprintf(_("YIS::doctext.inc::miscstring.# %s "), $miscstring));
			if ($this->currency != LOCAL_CURRENCY){
				$incoterms = '';
				if ($miscstring != '') {
					$miscstringarray = explode("\n", $miscstring);
					
						foreach ($miscstringarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
							    case "Pre-Carriage by":
							    	$precarriageby = trim($printval[1]);
							        break;
							    case "Place of Receipt by Pre-carrier":
							    	$placeofreceipt = trim($printval[1]);
							        break;
							    case "Vessel/Flight No.":
							    	$vesselflightno = trim($printval[1]);
							        break;
							    case "Port of Loading":
							    	$portofloading = trim($printval[1]);
							        break;
							    case "Port of Discharge":
							    	$portofdischarge = trim($printval[1]);
							        break;
							    case "Final Destination":
							    	$finaldestination = trim($printval[1]);
							        break;
							    case "Other References":
							    	$otherref = trim($printval[1]);
							        break;
							    case "Exporter Reference":
							    	$exporterref = trim($printval[1]);
							        break;
							    case "Incoterms":
							    	$incoterms = trim($printval[1]);
							        break;
							    case "Additional Terms":
							    	$additionalterms = trim($printval[1]);
							        break;
							    case "Additional Claim Info":
							    	$additionalclaiminfo = trim($printval[1]);
							    	$this->formData['additionalclaiminfo'] = $additionalclaiminfo;
							        break;
							    case "Order Description":
							    	$orderdescription = trim($printval[1]);
							    	$this->formData['orderdescription'] = $orderdescription;
							    	break;
							}
						}
				}
				
				$aux_info = array(
					_("Pre-Carriage by") => $precarriageby,
					_("Place of Receipt by Pre-carrier") => $placeofreceipt,//Comment::Yukti::Modified::22022014
					_("Vessel/Flight No.") => $vesselflightno,//Comment::Yukti::Modified::22022014
					_("Port of Loading") => $portofloading,
					_("Port of Discharge") => $portofdischarge,
					_("Final Destination") => $finaldestination,
					_("Other References") => $otherref,
					_("Exporter Reference") => $exporterref,
					_("Transport") => $this->formData['shipper_name'],
					_("Incoterms") => $incoterms,
						_("Additional Terms") => $additionalterms,
						_("Additional Claim Info") => $additionalclaiminfo,
						_("Order Description") => $orderdescription,
				);
				
				
// 				if (trim($this->title)=="INVOICE")
// 					$this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("     Quantity      "), _("   Rate"),  _("Amount(". $this->currency . ")   "));
// 				else
// 					$this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("Quantity     "), _("                 Remarks"),  _("      "));
			} else {
				//Supply the misc string as a single string and allow the specific report to substring and display the results.
				//This way it will be possible to handle any adhoc data on the report from the respective screen.
				
				$aux_info = array(
					//Print order number or order reference, will pring number for the time being
					//_("Our Order No") => $ref,
					_("Our Order No") => $this->formData['order_'],
					_("To Be Invoiced Before") => sql2date($this->formData['due_date']),
					_("Customer's Reference") => $this->formData["customer_ref"],
					//_("Sales Person") => get_salesman_name($this->formData['salesman']),//Comment::Yukti::Modified::22022014
					_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
				//	_("Our Order No") => $this->formData['order_no'],
					_("Transport") => $this->formData['shipper_name'],
					_("misc") => $miscstring,
				);
				
				//$this->headers = array(_("Description of Goods"), _(""), _("No. & Package"), _("Quantity   "), _("Remarks"),  _("      "));
			}
			if (trim($this->title)=="DELIVERY NOTE" || trim($this->title)=="PACKING LIST") {
				if ($this->currency != LOCAL_CURRENCY) {
					$this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("Quantity     "), _("                 Remarks"),  _("      "));
				} else {
					$this->headers = array(_(""), _("Description of Goods"), _("No. & Package"), _("Quantity     "), _("                 Remarks"),  _("      "));					
				}
				
			} else if (trim($this->title)=="INVOICE") {
				$this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("     Quantity      "), _("   Rate"),  _("Amount(". $this->currency . ")   "));
			}
				
			
			break;

		case ST_COG:
			$this->title = "COG";
			$this->formData['document_name'] = "Invoice No.";
			
			if (@$packing_slip)
				$Payment_Terms = '';
			$ref = $this->formData['order_'];
			if ($print_invoice_no == 0)
			{
				$ref = get_reference(ST_SALESORDER, $this->formData['order_']);
				if (!$ref)
					$ref = $this->formData['order_'];
			}

			$miscstring = get_misc_string(ST_CUSTDELIVERY, $this->formData['trans_no']);
			if ($this->currency != LOCAL_CURRENCY){
				$incoterms = '';
				if ($miscstring != '') {
					$miscstringarray = explode("\n", $miscstring);
					
						foreach ($miscstringarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
							    case "Pre-Carriage by":
							    	$precarriageby = trim($printval[1]);
							        break;
							    case "Place of Receipt by Pre-carrier":
							    	$placeofreceipt = trim($printval[1]);
							        break;
							    case "Vessel/Flight No.":
							    	$vesselflightno = trim($printval[1]);
							        break;
							    case "Port of Loading":
							    	$portofloading = trim($printval[1]);
							        break;
							    case "Port of Discharge":
							    	$portofdischarge = trim($printval[1]);
							        break;
							    case "Final Destination":
							    	$finaldestination = trim($printval[1]);
							    	$this->formData['FINAL_DEST'] = $finaldestination;
							        break;
							    case "Other References":
							    	$otherref = trim($printval[1]);
							        break;
							    case "Exporter Reference":
							    	$exporterref = trim($printval[1]);
							        break;
							    case "Incoterms":
							    	$incoterms = trim($printval[1]);
							        break;
							    case "Additional Terms":
							    	$additionalterms = trim($printval[1]);
							        break;
							    case "Additional Claim Info":
							    	$additionalclaiminfo = trim($printval[1]);
							    	$this->formData['additionalclaiminfo'] = $additionalclaiminfo;
							        break;
							    case "Order Description":
							    	$orderdescription = trim($printval[1]);
							    	$this->formData['orderdescription'] = $orderdescription;
							    	break;
							    case "Shipping Route":
							    	$shippingroute = trim($printval[1]);
							    	$this->formData['SHIPPING_ROUTE'] = $shippingroute;
							    	break;
							}
						}
				}
				
				$aux_info = array(
					_("Pre-Carriage by") => $precarriageby,
					_("Place of Receipt by Pre-carrier") => $placeofreceipt,//Comment::Yukti::Modified::22022014
					_("Vessel/Flight No.") => $vesselflightno,//Comment::Yukti::Modified::22022014
					_("Port of Loading") => $portofloading,
					_("Port of Discharge") => $portofdischarge,
					_("Final Destination") => $finaldestination,
					_("Other References") => $otherref,
					_("Exporter Reference") => $exporterref,
					_("Transport") => $this->formData['shipper_name'],
					_("Incoterms") => $incoterms,
						_("Additional Terms") => $additionalterms,
						_("Additional Claim Info") => $additionalclaiminfo,
						_("Order Description") => $orderdescription,
						_("Shipping Route") => $shippingroute,
				);
			}
			$this->headers = array(_(""), _(""), _(""), _(""), _(""),  _(""));
			
			break;
		case ST_COV_LET:
			$this->title = " LETTER TO BANK FOR COLLECTION/PURCHASE/NEGOTIATION OF DOCUMENTS ";
			$this->formData['document_name'] = "Invoice No.";
			
			
			if (@$packing_slip)
				$Payment_Terms = '';
			$ref = $this->formData['order_'];
			//display_warning(sprintf(_("YIS::doctext.inc::ORDER:-# %s "), $ref));
			if ($print_invoice_no == 0)
			{
				$ref = get_reference(ST_SALESORDER, $this->formData['order_']);
				if (!$ref)
					$ref = $this->formData['order_'];
			}

			$miscstring = get_misc_string(ST_CUSTDELIVERY, $this->formData['trans_no']);
			//display_warning(sprintf(_("YIS::doctext.inc::miscstring.# %s "), $miscstring));
			if ($this->currency != LOCAL_CURRENCY){
				//display_warning(sprintf(_("YIS::doctext.inc::miscstring.# %s "), "Setting misc string in USD"));
				$incoterms = '';
				if ($miscstring != '') {
					$miscstringarray = explode("\n", $miscstring);
					
						foreach ($miscstringarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
							    case "Pre-Carriage by":
							    	$precarriageby = trim($printval[1]);
							        break;
							    case "Place of Receipt by Pre-carrier":
							    	$placeofreceipt = trim($printval[1]);
							        break;
							    case "Vessel/Flight No.":
							    	$vesselflightno = trim($printval[1]);
							        break;
							    case "Port of Loading":
							    	$portofloading = trim($printval[1]);
							        break;
							    case "Port of Discharge":
							    	$portofdischarge = trim($printval[1]);
							        break;
							    case "Final Destination":
							    	$finaldestination = trim($printval[1]);
							        break;
							    case "Other References":
							    	$otherref = trim($printval[1]);
							        break;
							    case "Exporter Reference":
							    	$exporterref = trim($printval[1]);
							        break;
							    case "Incoterms":
							    	$incoterms = trim($printval[1]);
							        break;
							}
						}
				}
				
				$aux_info = array(
					_("Pre-Carriage by") => $precarriageby,
					_("Place of Receipt by Pre-carrier") => $placeofreceipt,//Comment::Yukti::Modified::22022014
					_("Vessel/Flight No.") => $vesselflightno,//Comment::Yukti::Modified::22022014
					_("Port of Loading") => $portofloading,
					_("Port of Discharge") => $portofdischarge,
					_("Final Destination") => $finaldestination,
					_("Other References") => $otherref,
					_("Exporter Reference") => $exporterref,
					_("Transport") => $this->formData['shipper_name'],
					_("Incoterms") => $incoterms,
					);
				
				
// 				if (trim($this->title)=="INVOICE")
// 					$this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("     Quantity      "), _("   Rate"),  _("Amount(". $this->currency . ")   "));
// 				else
// 					$this->headers = array(_("Marks & Nos."), _("Description of Goods"), _("No. & Package"), _("Quantity     "), _("                 Remarks"),  _("      "));
			} else {
				display_warning(sprintf(_("YIS::doctext.inc::miscstring.# %s "), "Setting misc string in INR"));
				
				//Supply the misc string as a single string and allow the specific report to substring and display the results.
				//This way it will be possible to handle any adhoc data on the report from the respective screen.
				
				$aux_info = array(
					//Print order number or order reference, will pring number for the time being
					//_("Our Order No") => $ref,
					_("Our Order No") => $this->formData['order_'],
					_("To Be Invoiced Before") => sql2date($this->formData['due_date']),
					_("Customer's Reference") => $this->formData["customer_ref"],
					//_("Sales Person") => get_salesman_name($this->formData['salesman']),//Comment::Yukti::Modified::22022014
					_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
				//	_("Our Order No") => $this->formData['order_no'],
					_("Transport") => $this->formData['shipper_name'],
					_("misc") => $miscstring,
				);
				
				//$this->headers = array(_("Description of Goods"), _(""), _("No. & Package"), _("Quantity   "), _("Remarks"),  _("      "));
			}
				//$this->headers = array(_("Item#"), _("Marks & No. of Pack"), _("No. and kind of packages, description of goo"), _("Origin criterion"), _("Gross Weight or"),  _("No. & Date of"));
				$this->headers = array(_(""), _(""), _(""), _(""), _(""),  _(""));
			
			break;
		case ST_CUSTCREDIT:
			$this->title = _("CREDIT NOTE                         ");
			$this->formData['document_name'] =_("Credit No.");
			$Footer[0] = _("Please quote Credit no. when paying. All amounts stated in") . " - " . $this->formData['curr_code'];

			$aux_info = array(
				_("Customer's Reference") => @$this->formData["customer_ref"],
				//_("Sales Person") => get_salesman_name($this->formData['salesman']),//Comment::Yukti::Modified::22022014
				_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
				_("Our Order No") => $this->formData['order_'],
				_("Due Date") => '',
			);
			
			//20072017::Ticket#342: Fix data on Customer Credit Note PDF - Customized header
			$this->headers = array(_(""), _("Description of Goods"), _(""), _("Quantity       "), _("         Rate"),  _("Amount(". $this->currency . ")"));
			
			
			break;

		case ST_SALESINVOICE:
		    //17102017::Ticket#380: Tax Invoice for export orders
		    if (strcmp($this->title, 'TAX INVOICE') == 0)
		    {
		        if ($this->formData['curr_code']  != LOCAL_CURRENCY)
		        {
		            $this->headers = array(_("Marks & Nos./Container No."), _("No. & Kind of Pkgs"), _("  Goods"), _("Quantity  "), _("Rate"),  _("Amount"), _("   HSN Code"), _("IGST %"), _("Inv. Value  "), _("IGST Amt."));
		        }
		    }
		    
			$this->title = _("INVOICE                         ");
			$this->formData['document_name'] =_("Invoice No.");
			$this->formData['domicile'] = $this->company['domicile'];
			$Footer[0] = _("Please quote Invoice no. when paying. All amounts stated in"). " - " . $this->formData['curr_code'];//Comment::Yukti::Modify::09112013

			$deliveries = get_sales_parent_numbers(ST_SALESINVOICE, $this->formData['trans_no']);
			$delilverynote = implode(',', $deliveries);
			
			
			/*
			 * YIS::Added::17122014::Get delivery details for printing on the report
			 * Get delivery details. Above call will only get the delivery note number. We need the date as well.
			 */
			$res = get_sales_trans(ST_CUSTDELIVERY, $delilverynote);
			while ($transline = db_fetch($res)) {
				$transdate = $transline['tran_date'];
			}
				
			/*
			 * YIS::Added::16122014::Get Order details for printing in the invoice report
			 */
			$orders = get_sales_parent_numbers(ST_CUSTDELIVERY, $delilverynote);
			$order = implode(',', $orders);
			if ($print_invoice_no == 0)
			{
				foreach($deliveries as $n => $delivery) {
					$deliveries[$n] = get_reference(ST_CUSTDELIVERY, $delivery);
				}
			}
			
			$miscstring = get_misc_string(ST_SALESINVOICE, $this->formData['trans_no']);
			//display_warning(sprintf(_("YIS::doctext.inc::Misc string:::: %s "), $miscstring));
			if ($this->currency != LOCAL_CURRENCY){
				$incoterms = '';
				if ($miscstring != '') {
					$miscstringarray = explode("\n", $miscstring);
					
						foreach ($miscstringarray as $value) {
							$printval = explode(":", $value);
							switch (trim($printval[0])) {
							    case "Pre-Carriage by":
							    	$precarriageby = trim($printval[1]);
							        break;
							    case "Place of Receipt by Pre-carrier":
							    	$placeofreceipt = trim($printval[1]);
							        break;
							    case "Vessel/Flight No.":
							    	$vesselflightno = trim($printval[1]);
							        break;
							    case "Port of Loading":
							    	$portofloading = trim($printval[1]);
							        break;
							    case "Port of Discharge":
							    	$portofdischarge = trim($printval[1]);
							        break;
							    case "Final Destination":
							    	$finaldestination = trim($printval[1]);
							        break;
							    case "Other References":
							    	$otherref = trim($printval[1]);
							        break;
							    case "Exporter Reference":
							    	$exporterref = trim($printval[1]);
							        break;
							    case "Incoterms":
							    	$incoterms = trim($printval[1]);
							    	$this->formData['incoterms'] = $incoterms;
							        break;
							}
						}
				}
				
				$aux_info = array(
					_("Pre-Carriage by") => $precarriageby,
					_("Place of Receipt by Pre-carrier") => $placeofreceipt,//Comment::Yukti::Modified::22022014
					_("Vessel/Flight No.") => $vesselflightno,//Comment::Yukti::Modified::22022014
					_("Port of Loading") => $portofloading,
					_("Port of Discharge") => $portofdischarge,
					_("Final Destination") => $finaldestination,
					_("Other References") => $otherref,
					_("Exporter Reference") => $exporterref,
					_("Transport") => $this->formData['shipper_name'],
					_("Incoterms") => $incoterms,
					);
			} else {
				$aux_info = array(
					//_("Customer's Reference") => $this->formData["customer_ref"],
					_(" ") => $this->formData["customer_ref"],
					//_("Sales Person") => get_salesman_name($this->formData['salesman']),//Comment::Yukti::Modified::22022014
					//_("Delivery Note No.") => implode(',', $deliveries),
					//_("Delivery Note No.") => $delilverynote,
					_("Delivery# & Dispatched On") => $delilverynote . " & " . sql2date($transdate),
					//_("Dispatched On") => sql2date($transdate),
					_("Your Order Ref.") => $this->formData["customer_ref"],//Comment::Yukti::Added::10012015
					_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
					_("Our Order No.") => $order,//Comment::Yukti::Added::16122014
					_("Payment Due Date") => sql2date($this->formData['due_date']),
					_("misc") => $miscstring,
				);
			}
			
			
			
			break;

		case ST_SUPPAYMENT:
			global $systypes_array;

			$this->title = _("REMITTANCE                         ");
			$this->formData['document_name'] =_("Remittance No.");
			$Addr1['title'] = _("Order To");
			$Addr1['name'] = $this->formData['supp_name'];//Comment::Yukti::Modified::27042014::In order to prevent name & address overlap
			
			$Addr1['address'] = $this->formData['address'];
			$Addr2['title'] = _("Charge To");
			$Addr2['name'] = '';
			$Addr2['address'] = '';
				
			$aux_info = array(
				_("Customer's Reference") => $this->formData['supp_account_no'],
				_("Type") =>$systypes_array[$this->formData["type"]],//Comment::Yukti::Modified::22022014
				_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
				_("Supplier's Reference") => '',
				_("Due Date") => sql2date($this->formData['tran_date']),
			);
			$this->headers = array(_("Trans Type"), _("#"), _("Date"), _("Due Date"), _("Total Amount"), _("Left to Pay"), _("This Payment"));
			break;

		case ST_PURCHORDER:
			$this->title = _("PURCHASE ORDER                         ");
			//$this->formData['document_name'] =_("Purchase Order No.");
			/*
			 * YIS::Issue#1.7::02122014
			 */
			$this->formData['document_name'] =_("PO# ");
			$Addr1['title'] = _("Order To");
			$Addr1['name'] = $this->formData['supp_name'];
			$Addr1['address'] = $this->formData['address'];
			$Addr2['title'] = _("Deliver To");
			$Addr2['name'] = $this->company['coy_name'];
//			display_warning(sprintf(_("YIS::doctext.inc::report::name - %s "), $this->company['coy_name']));
			//$Addr2['address'] = $this->company['postal_address']; No, don't destroy delivery address!
			$this->formData['document_date'] = $this->formData['ord_date'];
			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
				? $this->formData['reference'] : $this->formData['order_no'];
// 			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
// 			? $this->formData['order_no'] : $this->formData['reference'];
				
				$miscstring = get_misc_string(ST_PURCHORDER, $this->formData['order_no']);
				$this->formData['purch_misc'] = $miscstring;
				
			$aux_info = array(
				//_("Customer's Reference") => $this->formData['supp_account_no'],
				_("Customer's Order") => $this->formData['order_no'],//Comment::Yukti::Modified::02122014::Issue#1.7
				//_("Sales Person") => $this->formData['contact'],//Comment::Yukti::Modified::22022014
				_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
				_("Supplier's Reference") => $this->formData['requisition_no'],
				_("Order Date") => sql2date($this->formData['document_date']),
				//_("Payment Terms") => $this->formData['payment_terms'],
			        _("tandc") => $miscstring,
			);
			

			//if ($this->headers == null)
			 $this->headers = array(_(""), _("Item Description"),_(""), _("Quantity"),	_("       "), _("Price      "), _("Total      "));
			break;
			
			//11032017::Print PO report with images and 1 item per page
			case ST_PURCHORDER_DETAIL:
			    $this->title = _("PURCHASE ORDER                         ");
			    //$this->formData['document_name'] =_("Purchase Order No.");
			    $this->formData['document_name'] =_("PO# ");
			    $Addr1['title'] = _("Order To");
			    $Addr1['name'] = $this->formData['supp_name'];
			    $Addr1['address'] = $this->formData['address'];
			    $Addr2['title'] = _("Deliver To");
			    $Addr2['name'] = $this->company['coy_name'];
			    //$Addr2['address'] = $this->company['postal_address']; No, don't destroy delivery address!
			    $this->formData['document_date'] = $this->formData['ord_date'];
			    $this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
			    ? $this->formData['reference'] : $this->formData['order_no'];
			    // 			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
			    // 			? $this->formData['order_no'] : $this->formData['reference'];
			
			    $miscstring = get_misc_string(ST_PURCHORDER, $this->formData['order_no']);
			    $this->formData['purch_misc'] = $miscstring;
			     
			    $aux_info = array(
			            //_("Customer's Reference") => $this->formData['supp_account_no'],
			            _("Customer's Order") => $this->formData['order_no'],
			            //_("Sales Person") => $this->formData['contact'],
			            _("Your GSTIN") => $this->formData['tax_id'],
			            _("Supplier's Reference") => $this->formData['requisition_no'],
			            _("Order Date") => sql2date($this->formData['document_date']),
			            //_("Payment Terms") => $this->formData['payment_terms'],
			            _("tandc") => $miscstring,
			    );
			
			    //$this->headers = array(_(""), _("Item Description"),_(" Delivery Date"), _(" Quantity    "), _(" Unit     "));
			    $this->headers = array(_("Item Description"),_(""), _("Quantity"), _("Unit"), _("Price"), _("Total        "));
			    break;
			    	
            //16092019::Feature#101::v3 Enhancement - Packing & Stuffing
			case ST_SALESORDER_STUFFING:
			    $this->title = _("STUFFING ORDER                         ");
			    //$this->formData['document_name'] =_("Purchase Order No.");
			    /*
			     * YIS::Issue#1.7::02122014
			     */
			    $this->formData['document_name'] =_("Stuffing Order# ");
			    $Addr1['title'] = _("Order To");
			    // 			    $Addr1['name'] = $this->formData['supp_name'];
			    $supplier_id = $this->formData['supplier_id'];
// 			    $supplier = get_supplier_name($supplier_id);
			    $supplier = get_supplier($supplier_id);
			    $Addr1['name'] = $supplier['supp_name'];
			    $Addr1['address'] = $supplier['address'];
			    $Addr2['title'] = _("Deliver To");
			    $Addr2['name'] = $this->company['coy_name'];
			    //			display_warning(sprintf(_("YIS::doctext.inc::report::name - %s "), $this->company['coy_name']));
			    //$Addr2['address'] = $this->company['postal_address']; No, don't destroy delivery address!
			    $this->formData['document_date'] = $this->formData['ord_date'];
			    $this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
			    ? $this->formData['reference'] : $this->formData['order_no'];
			    // 			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
			    // 			? $this->formData['order_no'] : $this->formData['reference'];
			    
			    $miscstring = get_misc_string(ST_PURCHORDER, $this->formData['order_no']);
			    $this->formData['purch_misc'] = $miscstring;
			    
			    $aux_info = array(
			        //_("Customer's Reference") => $this->formData['supp_account_no'],
			        _("Customer's Order") => $this->formData['order_no'],//Comment::Yukti::Modified::02122014::Issue#1.7
			        //_("Sales Person") => $this->formData['contact'],//Comment::Yukti::Modified::22022014
			        _("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
			        _("Supplier's Reference") => $this->formData['requisition_no'],
			        _("Order Date") => sql2date($this->formData['document_date']),
			        //_("Payment Terms") => $this->formData['payment_terms'],
			        _("tandc") => $miscstring,
			    );
			    
			    
			    //if ($this->headers == null)
// 			    $this->headers = array(_("SI#"), _("Item Description"),_("Customer SKU"), _("Qty/Pkg."),
// 			        _("Unit"),_("Pkg.Qty"),	_("Pkg.Unit"),_("SO#"), _("Rate"), _("Total"));
			    $this->headers = array(_("SI#"), _("                  Item Description"),_(" "), _(" "),
			        _(" "),_(" "),	_(" "),_("Quantity"), _("Rate   "), _("Total   "));
			    break;
            //06012018::Ticket#0538: Format GRN PDF
			case ST_SORECEIVE:
			    $this->title = _("IN PASS");
			    $this->formData['document_name'] =_("In Pass#          :");
			    
			    $Addr1['title'] = _("Supplier");
			    $Addr1['name'] = $this->formData['supp_name'];
			    $Addr1['address'] = $this->formData['address'];
			    
			    $Addr2['title'] = _("Delivered By");
			    $Addr2['name'] = $this->formData['del_name'];
			    $Addr2['address'] = $this->formData['del_address'];
			    
			    $this->formData['document_date'] = $this->formData['delivery_date'];
			    $this->formData['document_number'] = $this->formData['reference'];
			    $this->formData['reference'] = $this->formData['so_ref'];
			    
			    $this->formData['landing_type'] = "Service Order";
			    
			    $this->formData['document_reference'] = $this->formData['reference'];
			    
			    $this->headers = array(_("             Item"), _("Units"), _("Qty"), _("Weight(Kg)"),_("Rate"),_("Total"));
			    break;
			    
			    
			//YIS::Added::19042016::2.3	Report: Inpass after GRN
			//15032017::Removed package columns
            //06012018::Ticket#0538: Format GRN PDF
			//23022018::Ticket#606: Multi page PO GRN printing wrongly
			case ST_SUPPRECEIVE:
				$this->title = _("IN PASS");
				$this->formData['document_name'] =_("In Pass#          :");
					
				$Addr1['title'] = _("Supplier");
				$Addr1['name'] = $this->formData['supp_name'];
				$Addr1['address'] = $this->formData['address'];
				
				$Addr2['title'] = _("Delivered By");
				$Addr2['name'] = $this->formData['del_name'];
				$Addr2['address'] = $this->formData['del_address'];
				
				$this->formData['document_date'] = $this->formData['delivery_date'];
// 				$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
// 					? $this->formData['reference'] : $this->formData['order_no'];

				if ($this->formData['document_number'] == '')
				    $this->formData['document_number'] = $this->formData['reference'];
				
				// 			$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
					// 			? $this->formData['order_no'] : $this->formData['reference'];
				$this->formData['reference'] = $this->formData['po_ref'];
				
				//$this->formData['landing_type'] = ST_PURCHORDER;
				$this->formData['landing_type'] = "Purchase Order";
				
				//29062019::Bug #84::Direct GRN not showing entered comments (Misc value)
				$memo_result = get_comments(ST_SUPPRECEIVE, $this->formData['id']);
				while ($memo_row=db_fetch($memo_result))
				{
				    $memo .= $memo_row['memo_'];
				}
				$this->formData['notes'] = $memo;
			
				$myrow = get_po_info($this->formData['purch_order_no']);
				
				$aux_info = array(
				_("Customer's Order") => $this->formData['purch_order_no'],
				_("Order Reference") => $myrow["reference"],
				_("Order Date") => sql2date($myrow["ord_date"]),
				_("Supplier's Reference") => $myrow["requisition_no"],
				_("Delivery Location") => $this->formData['loc_code'],
				);
			
				/*
				 * Temporarily commented Package and Unit, till the option to enter the same for receiving items from PO is developed
				 */
				//$this->headers = array(_("Item Code"), _("Item Description"), ("Quantity"),	_("Unit"),	_("Package"),	_("Unit"));
				$this->headers = array(_("Item Code"), _("Item Description"), ("Quantity"),	_("Unit"),	_(""),	_(""));
				break;
		
			
		case ST_CUSTPAYMENT:
			//Comment::Yukti::Added::15012015::Added to retrieve transaction type::$bank_transfer_types
			global $systypes_array, $bank_transfer_types;

			$this->title = _("RECEIPT                         ");
			$this->formData['document_name'] =_("Receipt No.");
			$Addr1['title'] = _("With thanks from");
			
			//Comment::Yukti::Added::15012015::Added to retrieve transaction type
			$receipt = get_customer_trans($this->formData['trans_no'], ST_CUSTPAYMENT);
			
			$aux_info = array(
				_("Payment Type") => $bank_transfer_types[$receipt['BankTransType']],
				_("Type") =>$systypes_array[$this->formData["type"]],//Comment::Yukti::Modified::22022014
				_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
				_("Our Reference") => $this->formData['reference'],
				_("Currency") => $this->formData['curr_code'],
			);
			
			
			$this->headers = array(_("Trans Type"), _("#"), _("Date"), _("Due Date"), _("Total Amount"), _("Left to Pay"), _("This Payment"));
			break;

		case ST_WORKORDER:
			global $wo_types_array;
			$this->title = _("WORK ORDER                         ");
			$this->formData['document_name'] =_("Work Order No.");
			$this->formData['document_date'] = $this->formData['date_'];
			$this->formData['document_number'] = $this->formData['id'];
		//	$Addr1['name'] = $this->formData['location_name'];
			$Addr1['address'] = $this->formData['delivery_address'];
			$aux_info = array(
				_("Reference") => $this->formData['wo_ref'],
				_("Type") => $wo_types_array[$this->formData["type"]],
				_("Manufactured Item") => $this->formData["StockItemName"],
				_("Into Location") => $this->formData["location_name"],
				_("Quantity") => $this->formData["units_issued"],
			);
			$Payment_Terms = _("Required By").": ".sql2date($this->formData["required_by"]);
//YIS::Modified::19082015
// 			$this->headers = array(_("Item Code"), _("Item Description"),
// 				_("From Location"), _("Work Centre"), 	_("Unit Quantity"), _("Total Quantity"), _("Units Issued"));
			$this->headers = array(_("Item Code"), _("Item Description"),
				_(""), _(""), 	_("Unit Quantity"), _("Total Quantity"), _("Units Issued"));
			unset($Footer[0]);
			break;

			
        case ST_WORKORDER_DETAIL:
			    global $wo_types_array;
			    $this->title = _("WORK ORDER DETAILS");
			    $this->formData['document_name'] =_("Work Order No.");
			    $this->formData['document_date'] = $this->formData['date_'];
			    $this->formData['document_number'] = $this->formData['id'];
			    //	$Addr1['name'] = $this->formData['location_name'];
			    $Addr1['address'] = $this->formData['delivery_address'];
			    $aux_info = array(
			            _("Reference") => $this->formData['wo_ref'],
			            _("Type") => $wo_types_array[$this->formData["type"]],
			            _("Manufactured Item") => $this->formData["StockItemName"],
			            _("Into Location") => $this->formData["location_name"],
			            _("Quantity") => $this->formData["units_reqd"],
			    );
			    $Payment_Terms = _("Required By").": ".sql2date($this->formData["required_by"]);
                //$this->headers = array(_("Item Code"), _("Item Description"), _("From Location"), _("Work Centre"), _("Total Quantity"));
                $this->headers = array(_("Item Code"), _("Item Description"), _("From Location"), _("Total Quantity"));
                unset($Footer[0]);
                break;

        case ST_SOISSUE:
            global $wo_types_array;
            $this->title = _("SERVICE ISSUE");
            $this->formData['document_name'] =_("SO Issue No.");
            $this->formData['document_date'] = $this->formData['issue_date'];
            $this->formData['document_number'] = $this->formData['issue_no'];
            //	$Addr1['name'] = $this->formData['location_name'];
            $Addr1['address'] = $this->formData['delivery_address'];
            //$this->headers = array(_("Sl#"), _("Item Description"), _("Category"), _("Quantity"));
            $this->headers = array(_("Sl#"), _("Item Description"), _("Quantity"));
            unset($Footer[0]);
            break;

        case ST_DELIVER:
            $this->title = _("OUT PASS");
            $this->formData['document_name'] =_("Out Pass#       : ");
            
            $this->formData['document_date'] = $this->formData['delivery_date'];
            $this->formData['document_number'] = $this->formData['id'];
            $this->formData['reference'] = $this->formData['reference'];
            $this->formData['debtor_ref'] = $this->formData['debtor_ref'];
            $this->formData['location_name'] = $this->formData['location_name'];
            break;
            
        //25012018::Ticket#562: Save Return Reason & Print Service Order Returns
        case ST_RETURN:
            $this->title = _("OUT PASS - RETURN");
            $this->formData['document_name'] =_("Out Pass#       : ");
            
            $this->formData['document_date'] = $this->formData['return_date'];
            $this->formData['document_number'] = $this->formData['id'];
            $this->formData['reference'] = $this->formData['reference'];
            $this->formData['debtor_ref'] = $this->formData['debtor_ref'];
            $this->formData['location_name'] = $this->formData['location_name'];
            break;
        //02092019::Feature#100::Inventory Transfer
        case ST_LOCSEND:
            $this->title = _("OUT PASS");
            $this->formData['document_name'] =_("Out Pass#       : ");
            $this->formData['document_date'] = $this->formData['delivery_date'];
            $this->formData['document_number'] = $this->formData['reference'];
            $this->formData['reference'] = '';
            $this->formData['debtor_ref'] = '';
            $this->formData['location_name'] = $this->formData['toloc'];
            $this->formData['landing_type'] = "Send Location";//02092019
            break;
            
//         case ST_LOCTRANSFER:
//             $this->title = _("OUT PASS");
//             $this->formData['document_name'] =_("Out Pass#       : ");
            
//             $this->formData['document_date'] = $this->formData['delivery_date'];
//             $this->formData['document_number'] = $this->formData['reference'];
//             $this->formData['reference'] = '';
//             $this->formData['debtor_ref'] = '';
//             $this->formData['location_name'] = $this->formData['toloc'];
//             break;
            
        case ST_LOCTRANSFER:
            $this->title = _("IN PASS");
            $this->formData['document_name'] =_("In Pass#          :");
            $this->formData['document_date'] = $this->formData['delivery_date'];
            $this->formData['document_number'] = $this->formData['reference'];
            $this->formData['reference'] = '';
            $this->formData['debtor_ref'] = '';
            $this->formData['location_name'] = $this->formData['toloc'];
            $this->formData['landing_type'] = "Receive";
            break;
            
        //12082019::Feature#99::Material Tracking
        case ST_ISSUEMATERIAL:
            $this->title = _("OUT PASS");
            $this->formData['document_name'] =_("Out Pass#       : ");
            
            $this->formData['document_date'] = $this->formData['delivery_date'];
            $this->formData['document_number'] = $this->formData['reference'];
            $this->formData['reference'] = '';
            $this->formData['debtor_ref'] = '';
            $this->formData['location_name'] = $this->formData['toloc'];
            $this->formData['landing_type'] = "Issue Material";
            break;
        //12082019::Feature#99::Material Tracking
        case ST_ISSUEMATERIAL_RETURN:
            $this->title = _("IN PASS");
            $this->formData['document_name'] =_("In Pass#          :");
            $this->formData['document_date'] = $this->formData['delivery_date'];
            $this->formData['document_number'] = $this->formData['reference'];
            $this->formData['reference'] = '';
            $this->formData['debtor_ref'] = '';
            $this->formData['location_name'] = $this->formData['toloc'];
            $this->formData['landing_type'] = "Return Material";
            break;
            
        //08072019::Feature#57::Purchase Return & Rejection Return
        case ST_PURCHASERETURNS:
            $this->title = _("REJECTION OUT PASS");
            $this->formData['document_name'] =_("Out Pass#       :");
            
            $Addr1['title'] = _("Supplier");
            $Addr1['name'] = $this->formData['supp_name'];
            $Addr1['address'] = $this->formData['address'];
            
            $Addr2['title'] = _("Delivered By");
            $Addr2['name'] = $this->formData['del_name'];
            $Addr2['address'] = $this->formData['del_address'];
            
            $this->formData['document_date'] = $this->formData['delivery_date'];
            
            if ($this->formData['document_number'] == '')
                $this->formData['document_number'] = $this->formData['reference'];
            
                $po = get_po_info($this->formData['po_ref']);
                $this->formData['reference'] = $po['reference'];
                $this->formData['landing_type'] = "Purchase Return";
                
                $memo_result = get_comments(ST_PURCHASERETURNS, $this->formData['id']);
                while ($memo_row=db_fetch($memo_result))
                {
                    $memo .= $memo_row['memo_'];
                }
                $this->formData['notes'] = $memo;
                /*
                 * Temporarily commented Package and Unit, till the option to enter the same for receiving items from PO is developed
                 */
                //$this->headers = array(_("Item Code"), _("Item Description"), ("Quantity"),	_("Unit"),	_("Package"),	_("Unit"));
                $this->headers = array(_("Item Code"), _("Item Description"), ("Quantity"),	_("Unit"),	_(""),	_(""));
                break;
        //08072019::Feature#57::Purchase Return & Rejection Return
        case ST_PURCHASEREPLACE:
            $this->title = _("REPLACE IN PASS");
            $this->formData['document_name'] =_("In Pass#          :");
            
            $Addr1['title'] = _("Supplier");
            $Addr1['name'] = $this->formData['supp_name'];
            $Addr1['address'] = $this->formData['address'];
            
            $Addr2['title'] = _("Delivered By");
            $Addr2['name'] = $this->formData['del_name'];
            $Addr2['address'] = $this->formData['del_address'];
            
            $this->formData['document_date'] = $this->formData['delivery_date'];
            if ($this->formData['document_number'] == '')
                $this->formData['document_number'] = $this->formData['reference'];
            
                $po = get_po_info($this->formData['po_ref']);
                $this->formData['reference'] = $po['reference'];
                
                $this->formData['landing_type'] = "Rejection Replace";
                $myrow = get_po_info($this->formData['purch_order_no']);
                $aux_info = array(
                    _("Customer's Order") => $this->formData['purch_order_no'],
                    _("Order Reference") => $myrow["reference"],
                    _("Order Date") => sql2date($myrow["ord_date"]),
                    _("Supplier's Reference") => $myrow["requisition_no"],
                    _("Delivery Location") => $this->formData['loc_code'],
                );
                
                /*
                 * Temporarily commented Package and Unit, till the option to enter the same for receiving items from PO is developed
                 */
                //$this->headers = array(_("Item Code"), _("Item Description"), ("Quantity"),	_("Unit"),	_("Package"),	_("Unit"));
                $this->headers = array(_("Item Code"), _("Item Description"), ("Quantity"),	_("Unit"),	_(""),	_(""));
                break;
                
		case ST_STATEMENT:
			$this->formData['document_name'] = '';
			$this->formData['domicile'] = $this->company['domicile'];
			$Payment_Terms = '';
			$this->title = _("STATEMENT                         ");
			$aux_info = array(
				_("Customer's Reference") => '',
				_("Sales Person") => '', //Comment::Yukti::Modified::22022014
				_("Your GSTIN") => $this->formData['tax_id'],//Comment::Yukti::Modified::22022014
				_("Our Order No") => '',
				_("Delivery Date") => '',
			);
			$this->headers = array(_("Trans Type"), _("#"), _("Date"), _("Charges"),
				_("Credits"), _("Paid"), _("Outstanding"));
	}

	// default values
	if (!isset($this->formData['document_date']))
		$this->formData['document_date'] = $this->formData['tran_date'];

	if (!isset($this->formData['document_number']))
		$this->formData['document_number'] = $print_invoice_no == 0 && isset($this->formData['reference'])
			? $this->formData['reference'] : @$this->formData['trans_no'];

	if (!isset($Payment_Terms))
	{
		$id = $this->formData['payment_terms'];
		$sql = "SELECT terms FROM ".TB_PREF."payment_terms WHERE terms_indicator=".db_escape($id);
		$result = db_query($sql,"could not get paymentterms");
		$row = db_fetch($result);
		//$Payment_Terms = _("Payment Terms") . ': ' . $row["terms"];//Yukti::1606
		$Payment_Terms = $row["terms"];
	}
	
	//Yukti::1606::This has to be modified with real data.
	$from_area = $this->company['domicile'];
	$to_area=$this->formData['area'];

	// footer generic content
	if (@$this->formData['bank_name'])
		$Footer[] = _("Bank"). ": ".$this->formData['bank_name'];//Modified by Yukti
		//Commented by Yukti
		//$Footer[] = _("Bank"). ": ".$this->formData['bank_name']. ", " . _("Bank Account") . ": " . $this->formData['bank_account_number'];


	if (@$this->formData['payment_service'])	//payment link
	{
		$amt = number_format($this->formData["ov_freight"] + $this->formData["ov_gst"] + $this->formData["ov_amount"], user_price_dec());
		$service = $this->formData['payment_service'];
		$url = payment_link($service, array(
			'company_email' => $this->company['email'],
			'amount' => $amt,
			'currency' => $this->formData['curr_code'],
			'comment' => $this->title . " " . $this->formData['reference']
			));
		$Footer[_("You can pay through"). " $service: "] = "$url";
	}

	if ($this->formData['doctype'] == ST_CUSTPAYMENT)
 		$Footer[] = _("* Subject to Realisation of the Cheque.");

	if ($this->params['comments'] != '')
		$Footer[] = $this->params['comments'];
	
    if ($this->formData['doctype'] == ST_SERVICEORDER)
    {
        unset($Footer[0]);unset($Footer[1]);
        $Footer[] = _("Our Bank"). ": ".$this->formData['bank_name'];
        $Footer[] = _("Prepared By"). ": ".get_empl_name($this->formData['created_by']);
        $Footer[] = _("Approved By"). ": ".get_empl_name($this->formData['updated_by']);
    }

	if (($this->formData['doctype'] == ST_SALESINVOICE || $this->formData['doctype'] == ST_STATEMENT) && $this->company['legal_text'] != "")
	{
		foreach(explode("\n", $this->company['legal_text']) as $line)
			$Footer[] = $line;
	}

	$this->formData['recipient_name'] = $Addr1['name'];
?>
