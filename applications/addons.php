<?php
/*
 * Created on Dec 7, 2013
 *
 * To change the template for this generated file go to
 * Window - Preferences - PHPeclipse - PHP - Code Templates
 */

define ('SS_CL',71<<8);

class addons_app extends application
{
    function claim_app()
    {
        $this->application("addons", _($this->help_context = "&AddOns"));

        $this->add_module(_("Claim Application"));
        $this->add_lapp_function(0, _("Sales Travelling Claim"),
            $path_to_root.'/modules/addons/travel.php', 'SA_CLAPPLY', MENU_CLAIM);
        $this->add_lapp_function(0, _("Overtime Claim"),
            $path_to_root.'/modules/addons/overtime.php', 'SA_CLAPPLY', MENU_CLAIM);
        $this->add_lapp_function(0, _("Monthly Claim"),
            $path_to_root.'/modules/addons/monthly.php', 'SA_CLAPPLY', MENU_CLAIM);
        $this->add_lapp_function(0, _("Petty Cash"),
            $path_to_root.'/modules/addons/pettycash.php', 'SA_CLAPPLY', MENU_CLAIM);
        $this->add_lapp_function(0, "","");
        $this->add_rapp_function(0, _("View My Claim"),
            $path_to_root.'/modules/addons/myclaim.php', 'SA_CLVIEW', MENU_CLAIM);


        $this->add_module(_("Administer Claim"));
        $this->add_lapp_function(1, _("Claim Check Up"),
            $path_to_root.'/modules/addons/ccheck.php', 'SA_CLCHECK', MENU_CLAIM);
        $this->add_lapp_function(1, _("Approved Claim"),
            $path_to_root.'/modules/addons/capprove.php', 'SA_CLAPPROVE', MENU_CLAIM);
        $this->add_lapp_function(1, _("Claim Payment"),
            $path_to_root.'/modules/addons/capprove.php', 'SA_CLPAYMENT', MENU_CLAIM);
        $this->add_lapp_function(1, "","");


        $this->add_extensions();
    }
}

class hooks_claim extends hooks {
        var $module_name = 'addons'; // extension module name.

        function install_tabs($app) {
                set_ext_domain('modules/addons');        // set text domain for gettext
                $app->add_application(new claim_app); // add menu tab defined by example_class
                set_ext_domain();
        }


        function install_access()
        {
                $security_sections[SS_CL] =     _("Addons");

                $security_areas['SA_CLAPPLY'] = array(SS_CL|1, _("Claim Application"));
                $security_areas['SA_CLCHECK'] = array(SS_CL|2, _("Check Claim"));
                $security_areas['SA_CLAPPROVE'] = array(SS_CL|3, _("Approve Claim"));
                $security_areas['SA_CLPAYMENT'] = array(SS_CL|4, _("Release Payment"));
                $security_areas['SA_CLVIEW'] = array(SS_CL|5, _("View My Claim"));

                return array($security_areas, $security_sections);
        }

}


?>
