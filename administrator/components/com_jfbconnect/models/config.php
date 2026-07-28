<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @version         Release v9.1.55
 * @build-date      2023/11/27
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\Component\ComponentHelper;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Table\Table;

jimport('joomla.application.component.model');

class JFBConnectModelConfig extends BaseDatabaseModel
{
    protected $settings;

    var $table;

    private $providerStandardSettings = array(
        'app_id',
        'secret_key',
        'login_button',
        'autotune_network_settings' /* Dynamic values fetched via Autotune */
    );

    private $componentSettings = array(
        'facebook_curl_disable_ssl' => '0',
        'cache_duration' => '15',

        'login_use_popup' => '1',
        'automatic_registration' => '1',
        'social_registration' => '1',
        'registration_component' => 'jfbconnect',
        'registration_generate_username' => '0',
        'auto_username_format' => '0', //0 = fb_, 1=first.last, 2=firlas, 3=email
        'generate_random_password' => '1',
        'random_password_length' => '8',
        'registration_show_username' => '1',
        'registration_show_password' => '1',
        'registration_show_email' => '0',
        'registration_show_name' => '1',
        'registration_usegroups' => '',
        'registration_domain' => '',
        'registration_display_mode' => 'horizontal',
        'registration_send_new_user_email' => '1',
        'registration_loginbutton_class' => 'btn-primary',
        'registration_registerbutton_class' => 'btn-secondary validate',
        'registration_registerdiv_class' => 'gap-2',
        'joomla_skip_newuser_activation' => '1',
        'facebook_new_user_redirect' => "",
        'facebook_login_redirect' => "",
        'facebook_display_errors' => '0',
        'facebook_auto_map_by_email' => '0',
        'facebook_language_locale' => '',
        'show_powered_by_link' => '0',
        'sc_download_id' => "",
        'experimental' => "",
        'logout_joomla_only' => '0',
        'show_login_with_joomla_reg' => '1', //0=None, 1=Top, 2=Bottom, 3=Both
        'show_login_with_joomla_alignment' => 'left', //left, right, center
        'social_toolbar_enable' => '1',
        'social_force_scheme' => '0', // 0 = no, 1 = 'http', 2 = 'https'
        'social_tags_always_parse' => '0', // 0 = don't always parse, 1 = xfbml:true always
        'social_tag_admin_key' => '',
        'social_comment_article_include_ids' => '',
        'social_comment_article_exclude_ids' => '',
        'social_comment_cat_include_type' => '0', //0=ALL, 1=Include, 2=Exclude
        'social_comment_cat_ids' => '',
        'social_comment_sect_include_type' => '0',
        'social_comment_sect_ids' => '',
        'social_comment_article_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_comment_frontpage_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_comment_category_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_comment_section_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_article_comment_max_num' => '10',
        'social_article_comment_width' => '350',
        'social_article_comment_color_scheme' => 'light',
        'social_article_comment_order_by' => 'social',
        'social_article_comment_intro_text' => '',
        'social_blog_comment_max_num' => '10',
        'social_blog_comment_width' => '350',
        'social_blog_comment_color_scheme' => 'light',
        'social_blog_comment_order_by' => 'social',
        'social_blog_comment_intro_text' => '',
        'social_k2_comment_item_include_ids' => '',
        'social_k2_comment_item_exclude_ids' => '',
        'social_k2_comment_cat_include_type' => '0', //0=ALL, 1=Include, 2=Exclude
        'social_k2_comment_cat_ids' => '',
        'social_k2_comment_item_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_comment_category_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_comment_tag_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_comment_userpage_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_comment_latest_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_item_comment_max_num' => '10',
        'social_k2_item_comment_width' => '350',
        'social_k2_item_comment_color_scheme' => 'light',
        'social_k2_item_comment_order_by' => 'social',
        'social_k2_item_comment_intro_text' => '',
        'social_k2_blog_comment_max_num' => '10',
        'social_k2_blog_comment_width' => '350',
        'social_k2_blog_comment_color_scheme' => 'light',
        'social_k2_blog_comment_order_by' => 'social',
        'social_k2_blog_comment_intro_text' => '',
        'social_like_article_include_ids' => '',
        'social_like_article_exclude_ids' => '',
        'social_like_cat_include_type' => '0',
        'social_like_cat_ids' => '',
        'social_like_sect_include_type' => '0',
        'social_like_sect_ids' => '',
        'social_like_article_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_like_frontpage_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_like_category_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_like_section_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_article_like_layout_style' => 'standard', //standard, box_count, button_count or button
        'social_article_like_show_faces' => '1', //1=Yes, 0=No
        'social_article_like_show_send_button' => '0', //0=No, 1=Yes
        'social_article_like_width' => '250',
        'social_article_like_size' => 'small', //small or large
        'social_article_like_verb_to_display' => 'like', //like or recommend
        'social_article_like_font' => 'arial', //arial, lucida grande, segoe ui, tahoma, trebuchet ms, verdana
        'social_article_like_color_scheme' => 'light', //light or dark
        'social_article_like_show_facebook' => '0', //0=No, 1=Yes
        'social_article_like_show_linkedin' => '0', //0=No, 1=Yes
        'social_article_like_show_twitter' => '0', //0=No, 1=Yes
        'social_article_like_show_pinterest' => '0', //0=No, 1=Yes
        'social_article_like_intro_text' => '',
        'social_blog_like_layout_style' => 'standard', //standard, box_count, button_count or button
        'social_blog_like_show_faces' => '1', //1=Yes, 0=No
        'social_blog_like_show_send_button' => '0', //0=No, 1=Yes
        'social_blog_like_width' => '250',
        'social_blog_like_size' => 'small', //small or large
        'social_blog_like_verb_to_display' => 'like', //like or recommend
        'social_blog_like_font' => 'arial', //arial, lucida grande, segoe ui, tahoma, trebuchet ms, verdana
        'social_blog_like_color_scheme' => 'light', //light or dark
        'social_blog_like_show_facebook' => '0', //0=No, 1=Yes
        'social_blog_like_show_linkedin' => '0', //0=No, 1=Yes
        'social_blog_like_show_twitter' => '0', //0=No, 1=Yes
        'social_blog_like_show_pinterest' => '0', //0=No, 1=Yes
        'social_blog_like_intro_text' => '',
        'social_k2_like_item_include_ids' => '',
        'social_k2_like_item_exclude_ids' => '',
        'social_k2_like_cat_include_type' => '0',
        'social_k2_like_cat_ids' => '',
        'social_k2_like_item_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_like_category_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_like_tag_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_like_userpage_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_like_latest_view' => '0', //0=None, 1=Top, 2=Bottom, 3=Both
        'social_k2_item_like_layout_style' => 'standard', //standard, box_count, button_count or button
        'social_k2_item_like_show_faces' => '1', //1=Yes, 0=No
        'social_k2_item_like_show_send_button' => '0', //0=No, 1=Yes
        'social_k2_item_like_width' => '250',
        'social_k2_item_like_size' => 'small', //small or large
        'social_k2_item_like_verb_to_display' => 'like', //like or recommend
        'social_k2_item_like_font' => 'arial', //arial, lucida grande, segoe ui, tahoma, trebuchet ms, verdana
        'social_k2_item_like_color_scheme' => 'light', //light or dark
        'social_k2_item_like_show_facebook' => '0', //0=No, 1=Yes
        'social_k2_item_like_show_linkedin' => '0', //0=No, 1=Yes
        'social_k2_item_like_show_twitter' => '0', //0=No, 1=Yes
        'social_k2_item_like_show_pinterest' => '0', //0=No, 1=Yes
        'social_k2_item_like_intro_text' => '',
        'social_k2_blog_like_layout_style' => 'standard', //standard, box_count, button_count or button
        'social_k2_blog_like_show_faces' => '1', //1=Yes, 0=No
        'social_k2_blog_like_show_send_button' => '0', //0=No, 1=Yes
        'social_k2_blog_like_width' => '250',
        'social_k2_blog_like_size' => 'small', //small or large
        'social_k2_blog_like_verb_to_display' => 'like', //like or recommend
        'social_k2_blog_like_font' => 'arial', //arial, lucida grande, segoe ui, tahoma, trebuchet ms, verdana
        'social_k2_blog_like_color_scheme' => 'light', //light or dark
        'social_k2_blog_like_show_facebook' => '0', //0=No, 1=Yes
        'social_k2_blog_like_show_linkedin' => '0', //0=No, 1=Yes
        'social_k2_blog_like_show_twitter' => '0', //0=No, 1=Yes
        'social_k2_blog_like_show_pinterest' => '0', //0=No, 1=Yes
        'social_k2_blog_like_intro_text' => '',
        'social_graph_fields' => '',
        'social_graph_skip_fields' => '',
        'social_graph_skip_components' => '',
        'social_graph_turn_off_all' => '0',
        'social_graph_multiple_images' => '1',
        'social_graph_image_size' => '0',
        'social_graph_twitter_cards_enabled' => '1', //0=No, 1=Yes
        'social_graph_twitter_cards_types' => 'summary', //summary, summary_large_image, app, player
        'social_graph_twitter_cards_twitter_site' => '',
        'social_graph_twitter_cards_twitter_creator' => '',
        'social_notification_comment_enabled' => '0',
        'social_notification_email_address' => '',
        'social_notification_google_analytics' => '0',
        'social_messenger_enabled' => '0',
        'social_messenger_page_id' => '',
        'social_messenger_theme_color' => '',
        'social_messenger_logged_in_greeting' => '',
        'social_messenger_logged_out_greeting' => '',
        'social_messenger_greeting_dialog_display' => '',
        'social_messenger_greeting_dialog_delay' => '',

        // Canvas Settings
        'canvas_tab_template' => '-1',
        'canvas_canvas_template' => '-1',
        'canvas_tab_resize_enabled' => '0',
        'canvas_canvas_resize_enabled' => '0',

        // AutoTune
        'autotune_authorization' => '',
        'autotune_field_descriptors' => '',
        'autotune_app_config' => '',

        // JQuery / Bootstrap
        'jquery_load' => '1',
        'bootstrap_css' => '0',
        'use_font_awesome' => '0'
    );

    //add multi select values here or serialize values in DB
    private $serializeSettings = array(
        'registration_usegroups',
        'social_graph_skip_components'
    );

    function __construct()
    {
        $this->table = '#__jfbconnect_config';
        Table::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_jfbconnect/tables');

        parent::__construct();
    }

    function store()
    {
        $row = & $this->getTable("JFBConnectConfig", "Table");
        $data = Factory::getApplication()->input->post->getArray();
        if (!$row->bind($data))
        {
            $this->setError($this->_db->getErrorMsg());
            return false;
        }
        $row->updated_at = Factory::getDate()->toSql();
        if (!$row->check())
        {
            $this->setError($this->_db->getErrorMsg());
            return false;
        }
        if (!$row->store())
        {
            $this->setError($this->_db->getErrorMsg());
            return false;
        }
        return true;
    }

    function update($setting, $value)
    {
        if (is_array($value) || is_object($value))
            $value = serialize($value);
        else
            $value = trim($value);
        $query = $this->_db->getQuery(true);
        $query->select($this->_db->qn('id'))
            ->from($this->_db->qn($this->table))
            ->where($this->_db->qn('setting') . "=" . $this->_db->quote($setting));
        $this->_db->setQuery($query);
        $settingId = $this->_db->loadResult();

        $row = $this->getTable("JFBConnectConfig", "Table");
        $row->id = $settingId;
        $row->setting = $setting;
        $row->value = $value;
        if (!$settingId)
            $row->created_at = Factory::getDate()->toSql();
        $row->updated_at = Factory::getDate()->toSql();
        if (!$row->check())
        {
            $this->setError($this->_db->getErrorMsg());
            return false;
        }
        if (!$row->store())
        {
            $this->setError($this->_db->getErrorMsg());
            return false;
        }

        if ($setting == 'sc_download_id')
        {
            JFBCFactory::model('updates')->refreshUpdateSites($value);
        }

        $this->settings = null;

        return true;
    }

    function getSettings()
    {
        if (!$this->settings)
        {
            $this->settings = new Registry();
            $query = "SELECT setting,value FROM " . $this->table;
            $this->_db->setQuery($query);
            $settings = $this->_db->loadAssocList('setting', 'value');

            //lets do the unserialize here since we bind the array of settings in the form
            foreach($this->serializeSettings as $serializeSetting)
            {
                if(array_key_exists($serializeSetting, $settings))
                {
                    $settings[$serializeSetting] = @unserialize($settings[$serializeSetting]);
                    if ($settings[$serializeSetting] === false && $settings[$serializeSetting] !== 'b:0;') {
                        // woops, that didn't appear to be anything serialized
                        $settings[$serializeSetting] = array();
                    }
                }
            }

            $this->settings->loadArray($settings);
        }
        return $this->settings;
    }

    function getSettingsByPrefix($settingPrefix)
    {
        if (!$this->settings)
        {
            $this->settings = new Registry();
            $query = "SELECT setting,value FROM " . $this->table . " WHERE setting LIKE '%".$settingPrefix."%'";
            $this->_db->setQuery($query);
            $settings = $this->_db->loadAssocList('setting', 'value');

            $this->settings->loadArray($settings);
        }
        return $this->settings;
    }

    function get($setting, $default = "")
    {
        $value = null;

        $this->getSettings();

        if ($this->settings->exists($setting))
        {
            $value = $this->settings->get($setting, $default);

            //check if we have empty value of registration_usegroups
            //if empty we then set the default value from Joomal User Manager
            if(empty($value) && $setting == 'registration_usegroups')
                $value = array(ComponentHelper::getParams('com_users')->get('new_usertype'));
            else if($setting == 'social_graph_skip_components')
            {
                if (!is_array($value))
                    $value = unserialize($value);
            }
        }
        else # load default value
        {
            // Do a quick check to see if it's a component setting, and get it's default
            if (array_key_exists($setting, $this->componentSettings)) {
                //set the default value of registration_usegroups from Joomla user manager
                if ($setting == 'registration_usegroups')
                    $value = array(ComponentHelper::getParams('com_users')->get('new_usertype'));
                else
                    $value = $this->componentSettings[$setting];
            } else // Check if it's a provider-specific setting and load from there
            {
                foreach (JFBCFactory::getAllProviders() as $p) {
                    if (array_key_exists($setting, $p->customSettings)) {
                        return $p->customSettings[$setting];
                    }
                }
            }

        }

        if (strpos($setting, "autotune_") !== false)
            $value = @unserialize($value); // Suppress the notice that the string may not be serialized in the first place

        if ($setting == 'experimental')
        {
            $reg = new Registry();
            if (!empty($value))
                $reg->loadArray(json_decode($value));
            $value = $reg;
        }

        if ($value === null || $value === '' || $value === false)
        {
            $value = $default;
        }

        return $value;
    }

    function delete()
    {
        $app = Factory::getApplication();
        $cids = $app->input->get('cid', array(0), 'post', 'array');
        $row = & $this->getTable("JFBConnectConfig", "Table");
        if (count($cids))
        {
            foreach ($cids as $cid)
            {
                if (!$row->delete($cid))
                {
                    $this->setError($this->_db->getErrorMsg());
                    return false;
                }
            }
        }
        return true;
    }

    /*
     * $configs = Array (POST) of setting->value pairs.
     */

    function saveSettings($configs)
    {
        $this->getSettings();

        // Create list of provider-specific settings. These to be moved to their own table ~6.2
        $providerSettings = array();
        foreach (JFBCFactory::getAllProviders() as $p) {
            // These are the settings that all providers have (API keys, etc)
            foreach ($this->providerStandardSettings as $setting) {
                $providerSettings[$p->systemName . '_' . $setting] = '';
            }

            $providerSettings = array_merge($providerSettings, $p->customSettings);
        }

        $allSettings = array_merge($providerSettings, $this->componentSettings);
        $settings = array_intersect_key($configs, $allSettings);
        foreach ($settings as $setting => $value)
        {
            if ($setting == 'experimental')
                $value = json_encode($value);
            $this->update($setting, $value);
        }

        $this->settings = null; // Clear all the settings so they're reloaded next time any are needed
    }

    function getUpdatedDate($field)
    {
        $query = $this->_db->getQuery(true);
        $query->select($this->_db->qn('updated_at'))
            ->from($this->_db->qn('#__jfbconnect_config'))
            ->where($this->_db->qn('setting') . '=' . $this->_db->q($field));
        $this->_db->setQuery($query);
        $date = $this->_db->loadResult();
        return $date;
    }

    /*
     * Return locale for open graph tags on the page.
     * If the facebook provider has a setting value, use that.
     * Otherwise, use the page language to create locale.
     * */
    public function getLocale()
    {
        $fbLocale = $this->get('facebook_language_locale');

        // Get the language to use
        if ($fbLocale == '')
        {
            $lang = Factory::getApplication()->getLanguage();
            $locale = $lang->getTag();
        }
        else
        {
            $locale = $fbLocale;
        }

        $locale = str_replace("-", "_", $locale);

        $locale = ($locale == 'ar_AA') ? 'ar_AR' : $locale;
        return $locale;
    }
}
