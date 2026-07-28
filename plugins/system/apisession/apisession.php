<?php
/**
 * @package     Joomla.Plugin
 * @subpackage  System.apisession
 *
 * @copyright   (C) 2024 Open Source Matters, Inc. <https://www.joomla.org>
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

defined('_JEXEC') or die;

use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Factory;
use Joomla\CMS\Application\CMSApplication;
use Joomla\Session\Handler\DatabaseHandler;
use Joomla\Session\HandlerInterface;

/**
 * Plugin to disable session handling for API requests
 *
 * @since  1.0.0
 */
class PlgSystemApisession extends CMSPlugin
{
    /**
     * Application object.
     *
     * @var    \Joomla\CMS\Application\CMSApplication
     * @since  1.0.0
     */
    protected $app;

    /**
     * Flag to track if we've already registered the custom handler
     *
     * @var    boolean
     * @since  1.0.0
     */
    private static $handlerRegistered = false;

    /**
     * Disable session handling for API requests
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onAfterInitialise()
    {
        // Only run for site application
        if (!$this->app->isClient('site')) {
            return;
        }

        // Check if this is an API request
        if (!$this->isApiRequest()) {
            return;
        }

        // Disable session metadata tracking for API requests
        $this->app->getConfig()->set('session_metadata', false);
        $this->app->getConfig()->set('session_metadata_for_guest', false);

        // Register custom session handler to prevent writes
        if (!self::$handlerRegistered) {
            $this->registerCustomSessionHandler();
            self::$handlerRegistered = true;
        }
    }

    /**
     * Listener for session start event to prevent metadata creation
     *
     * @param   \Joomla\Event\Event  $event  The event object
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function onAfterSessionStart(\Joomla\Event\Event $event)
    {
        // Only run for site application
        if (!$this->app->isClient('site')) {
            return;
        }

        // If it's an API request, prevent metadata creation by stopping event propagation
        if ($this->isApiRequest()) {
            $event->stopPropagation();
        }
    }

    /**
     * Check if the current request is an API request
     *
     * @return  boolean  True if it's an API request, false otherwise
     *
     * @since   1.0.0
     */
    private function isApiRequest(): bool
    {
        $input = $this->app->input;
        $option = $input->get('option', '', 'CMD');
        
        // Primary check: if option is com_api, it's definitely an API request
        if (strtolower($option) === 'com_api') {
            return true;
        }
        
        // Secondary check: if 'app' and 'resource' parameters exist, it's likely an API plugin request
        // API requests typically have: option=com_api&app=xxx&resource=xxx
        $appParam = $input->get('app', '', 'CMD');
        $resourceParam = $input->get('resource', '', 'CMD');
        
        // If both app and resource parameters exist, it's very likely an API request
        if (!empty($appParam) && !empty($resourceParam)) {
            return true;
        }
        
        return false;
    }

    /**
     * Register a custom session handler that prevents writes for API requests
     *
     * @return  void
     *
     * @since   1.0.0
     */
    private function registerCustomSessionHandler()
    {
        // Get the database
        $db = Factory::getDbo();
        
        // Create custom handler instance
        $customHandler = new ApiSessionHandler($db, $this->app);
        
        // Set the custom handler using session_set_save_handler
        session_set_save_handler(
            [$customHandler, 'open'],
            [$customHandler, 'close'],
            [$customHandler, 'read'],
            [$customHandler, 'write'],
            [$customHandler, 'destroy'],
            [$customHandler, 'gc']
        );
    }
}

/**
 * Custom session handler that prevents writes for API requests
 *
 * @since  1.0.0
 */
class ApiSessionHandler extends DatabaseHandler
{
    /**
     * Application object
     *
     * @var    CMSApplication
     * @since  1.0.0
     */
    private $app;

    /**
     * Constructor
     *
     * @param   \Joomla\Database\DatabaseInterface  $db   Database connector
     * @param   CMSApplication                      $app  Application object
     *
     * @since   1.0.0
     */
    public function __construct(\Joomla\Database\DatabaseInterface $db, CMSApplication $app)
    {
        parent::__construct($db);
        $this->app = $app;
    }

    /**
     * Write session data
     *
     * @param   string  $session_id    The session id
     * @param   string  $session_data  The encoded session data
     *
     * @return  boolean  True on success, false otherwise
     *
     * @since   1.0.0
     */
    #[\ReturnTypeWillChange]
    public function write($session_id, $session_data)
    {
        // Forcefully avoid any session entry if it's an API request
        if ($this->isApiRequest()) {
            return true; // Return true to prevent session errors, but don't write to DB
        }

        // For non-API requests, use parent implementation
        return parent::write($session_id, $session_data);
    }

    /**
     * Check if the current request is an API request
     *
     * @return  boolean  True if it's an API request, false otherwise
     *
     * @since   1.0.0
     */
    private function isApiRequest(): bool
    {
        try {
            if ($this->app && method_exists($this->app, 'getInput')) {
                $input = $this->app->getInput();
                $option = $input->get('option', '', 'CMD');
                
                // Primary check: if option is com_api, it's definitely an API request
                if (strtolower($option) === 'com_api') {
                    return true;
                }
                
                // Secondary check: if 'app' and 'resource' parameters exist
                $appParam = $input->get('app', '', 'CMD');
                $resourceParam = $input->get('resource', '', 'CMD');
                
                // If both app and resource parameters exist, it's very likely an API request
                if (!empty($appParam) && !empty($resourceParam)) {
                    return true;
                }
            }
        } catch (\Exception $e) {
            // If we can't determine, allow the write (fail safe)
        }
        
        return false;
    }
}
