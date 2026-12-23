<?php
//03052017::Ticket#269-New exclusive access setup for Inbox Tab 
//Ticket#358: Multi step GRN to trap errors entered by the receiver
//22012018::Ticket#561: New access permission for Audit Trail

class inbox_app extends application{
    var $apps;
	function inbox_app()	{
		$this->application("Inbox", _($this->help_context = "&Inbox"));
		$this->add_module(_("Transactions"));
		$this->add_lapp_function(0, _('Approvals'), 'admin/approvals.php', 'SA_INBOXAPPROVE', MENU_TRANSACTION);
		
		$this->add_rapp_function(0, _('Landings'), 'admin/approve_landings.php', 'SA_INBOXLANDINGS', MENU_TRANSACTION);
		//$this->add_rapp_function(0, _('Audit Trail'), 'admin/audit_trail.php', 'SA_INBOXAPPROVE', MENU_TRANSACTION);
		
		$this->add_module(_("Inquiries"));
		$this->add_lapp_function(1, _('Audit Trail'), 'admin/audit_trail.php', 'SA_AUDITTRAIL', MENU_INQUIRY);
		
	}      
}

?>