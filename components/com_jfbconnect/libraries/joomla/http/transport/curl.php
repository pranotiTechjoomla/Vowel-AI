<?php
/**
 * @package     Joomla.Platform
 * @subpackage  HTTP
 *
 * @copyright   Copyright (C) 2005 - 2014 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE
 *
 *
 * Updated by SourceCoast to add option to disable SSL verification. Too many servers don't have updated root certs
 */

defined('_JEXEC') or die;

use Joomla\CMS\Http\Response;
use Joomla\CMS\Factory;
use Joomla\CMS\Uri\Uri;
use Joomla\CMS\Http\Transport\CurlTransport;
use Laminas\Diactoros\Stream as StreamResponse;
use Joomla\CMS\Version;

$jVersion = new Version();
if (version_compare($jVersion->getShortVersion(), '4.0.0', '>='))
{
    class JFBConnectJoomlaHttpTransportCurl extends CurlTransport
    {
        /**
         * Send a request to the server and return a HttpResponse object with the response.
         *
         * @param string $method The HTTP method for sending the request.
         * @param Uri (3.9) or UriInterface (3.10+) $uri The URI to the resource to request.
         * @param mixed $data Either an associative array or a string to be sent with the request.
         * @param array $headers An array of request headers to send with the request.
         * @param integer $timeout Read timeout in seconds.
         * @param string $userAgent The optional user agent string to send with the request.
         *
         * @return  Response
         *
         * @throws  RuntimeException
         * @since   11.3
         */
        public function request($method, \Joomla\Uri\UriInterface $uri, $data = null, array $headers = null, $timeout = null, $userAgent = null)
        {
            // Setup the cURL handle.
            $ch = curl_init();

            $options = array();

            // Set the request method.
            switch (strtoupper($method))
            {
                case 'GET':
                    $options[CURLOPT_HTTPGET] = true;
                    break;

                case 'POST':
                    $options[CURLOPT_POST] = true;
                    break;

                case 'PUT':
                default:
                    $options[CURLOPT_CUSTOMREQUEST] = strtoupper($method);
                    break;
            }

            // Don't wait for body when $method is HEAD
            $options[CURLOPT_NOBODY] = ($method === 'HEAD');

            // Initialize the certificate store
            $pemFile = null;
            if (is_file(JPATH_LIBRARIES . '/src/Http/Transport/cacert.pem'))
                $pemFile = JPATH_LIBRARIES . '/src/Http/Transport/cacert.pem';
            else if (is_file(JPATH_LIBRARIES . '/Joomla/http/transport/cacert.pem'))
                $pemFile = JPATH_LIBRARIES . '/joomla/http/transport/cacert.pem';

            if (!is_null($pemFile))
                $options[CURLOPT_CAINFO] = $this->options->get('curl.certpath', $pemFile);

            // If data exists let's encode it and make sure our Content-type header is set.
            if (isset($data))
            {
                // If the data is a scalar value simply add it to the cURL post fields.
                if (is_scalar($data) || (isset($headers['Content-Type']) && strpos($headers['Content-Type'], 'multipart/form-data') === 0))
                {
                    $options[CURLOPT_POSTFIELDS] = $data;
                }

                // Otherwise we need to encode the value first.
                else
                {
                    $options[CURLOPT_POSTFIELDS] = http_build_query($data);
                }

                if (!isset($headers['Content-Type']))
                {
                    $headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=utf-8';
                }

                // Add the relevant headers.
                if (is_scalar($options[CURLOPT_POSTFIELDS]))
                {
                    $headers['Content-Length'] = strlen($options[CURLOPT_POSTFIELDS]);
                }
            }

            // Build the headers string for the request.
            $headerArray = array();

            if (isset($headers))
            {
                foreach ($headers as $key => $value)
                {
                    $headerArray[] = $key . ': ' . $value;
                }

                // Add the headers string into the stream context options array.
                $options[CURLOPT_HTTPHEADER] = $headerArray;
            }

            // Curl needs the accepted encoding header as option
            if (isset($headers['Accept-Encoding']))
            {
                $options[CURLOPT_ENCODING] = $headers['Accept-Encoding'];
            }

            // If an explicit timeout is given user it.
            if (isset($timeout))
            {
                $options[CURLOPT_TIMEOUT] = (int)$timeout;
                $options[CURLOPT_CONNECTTIMEOUT] = (int)$timeout;
            }

            // If an explicit user agent is given use it.
            if (isset($userAgent))
            {
                $options[CURLOPT_USERAGENT] = $userAgent;
            }

            // Set the request URL.
            $options[CURLOPT_URL] = (string)$uri;

            // We want our headers. :-)
            $options[CURLOPT_HEADER] = true;

            // Return it... echoing it would be tacky.
            $options[CURLOPT_RETURNTRANSFER] = true;

            // Override the Expect header to prevent cURL from confusing itself in its own stupidity.
            // Link: http://the-stickman.com/web-development/php-and-curl-disabling-100-continue-header/
            $options[CURLOPT_HTTPHEADER][] = 'Expect:';

            // Follow redirects if server config allows
            if ($this->redirectsAllowed())
            {
                $options[CURLOPT_FOLLOWLOCATION] = (bool)$this->options->get('follow_location', true);
            }

            // Proxy configuration
            $config = Factory::getConfig();

            if ($config->get('proxy_enable'))
            {
                $options[CURLOPT_PROXY] = $config->get('proxy_host') . ':' . $config->get('proxy_port');

                if ($user = $config->get('proxy_user'))
                {
                    $options[CURLOPT_PROXYUSERPWD] = $user . ':' . $config->get('proxy_pass');
                }
            }

            if (JFBCFactory::config()->get('facebook_curl_disable_ssl', false))
                $options[CURLOPT_SSL_VERIFYPEER] = false;

            // Set any custom transport options
            foreach ($this->options->get('transport.curl', array()) as $key => $value)
            {
                $options[$key] = $value;
            }

            // Authentification, if needed
            if ($this->options->get('userauth') && $this->options->get('passwordauth'))
            {
                $options[CURLOPT_USERPWD] = $this->options->get('userauth') . ':' . $this->options->get('passwordauth');
                $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
            }

            // Set the cURL options.
            curl_setopt_array($ch, $options);

            // Execute the request and close the connection.
            $content = curl_exec($ch);

            // Check if the content is a string. If it is not, it must be an error.
            if (!is_string($content))
            {
                $message = curl_error($ch);

                if (empty($message))
                {
                    // Error but nothing from cURL? Create our own
                    $message = 'No HTTP response received';
                }

                throw new RuntimeException($message);
            }

            // Get the request information.
            $info = curl_getinfo($ch);

            // Close the connection.
            curl_close($ch);

            if (false !== stripos($content, "HTTP/1.0 200 Connection established\r\n\r\n"))
            {
                $content = str_ireplace("HTTP/1.0 200 Connection established\r\n\r\n", '', $content);
            }

            return $this->getResponse($content, $info);
        }

        /**
         * Method to get a response object from a server response.
         *
         * @param string $content The complete server response, including headers
         *                            as a string if the response has no errors.
         * @param array $info The cURL request information.
         *
         * @return  Response
         *
         * @throws  UnexpectedValueException
         * @since   11.3
         */
        protected function getResponse($content, $info)
        {
            // Try to get header size
            if (isset($info['header_size']))
            {
                $headerString = trim(substr($content, 0, $info['header_size']));
                $headerArray = explode("\r\n\r\n", $headerString);

                // Get the last set of response headers as an array.
                $headers = explode("\r\n", array_pop($headerArray));

                // Set the body for the response.
                $body = substr($content, $info['header_size']);
            }
            // Fallback and try to guess header count by redirect count
            else
            {
                // Get the number of redirects that occurred.
                $redirects = isset($info['redirect_count']) ? $info['redirect_count'] : 0;

                /*
                 * Split the response into headers and body. If cURL encountered redirects, the headers for the redirected requests will
                 * also be included. So we split the response into header + body + the number of redirects and only use the last two
                 * sections which should be the last set of headers and the actual body.
                 */
                $response = explode("\r\n\r\n", $content, 2 + $redirects);

                // Set the body for the response.
                $body = array_pop($response);

                // Get the last set of response headers as an array.
                $headers = explode("\r\n", array_pop($response));
            }

            // Get the response code from the first offset of the response headers.
            preg_match('/[0-9]{3}/', array_shift($headers), $matches);

            $code = count($matches) ? $matches[0] : null;

            if (is_numeric($code))
            {
                $statusCode = (int)$code;
            }
            // No valid response code was detected.
            else
            {
                throw new UnexpectedValueException('No HTTP response code found.');
            }

            if (JVERSION < 4.0)
            {
                // Create the response object.
                $return = new Response;
                $return->body = $body;
                $return->code = $statusCode;

                // Add the response headers to the response object.
                foreach ($headers as $header)
                {
                    $pos = strpos($header, ':');
                    $return->headers[trim(substr($header, 0, $pos))] = trim(substr($header, ($pos + 1)));
                }
            }
            else
            {
                $verifiedHeaders = $this->processHeaders($headers);
                $streamInterface = new StreamResponse('php://memory', 'rw');
                $streamInterface->write($body);
                $return = new Response($streamInterface, $statusCode, $verifiedHeaders);
            }

            return $return;
        }

        /**
         * Method to check if HTTP transport cURL is available for use
         *
         * @return boolean true if available, else false
         *
         * @since   12.1
         */
        public static function isSupported()
        {
            return function_exists('curl_version') && curl_version();
        }

        /**
         * Check if redirects are allowed
         *
         * @return  boolean
         *
         * @since   3.0.0
         */
        private function redirectsAllowed()
        {
            $curlVersion = curl_version();

            // In PHP 5.6.0 or later there are no issues with curl redirects
            if (version_compare(PHP_VERSION, '5.6', '>='))
            {
                // But if open_basedir is enabled we also need to check if libcurl version is 7.19.4 or higher
                if (!ini_get('open_basedir') || version_compare($curlVersion['version'], '7.19.4', '>='))
                {
                    return true;
                }
            }

            // From PHP 5.4.0 to 5.5.30 curl redirects are only allowed if open_basedir is disabled
            elseif (version_compare(PHP_VERSION, '5.4', '>='))
            {
                if (!ini_get('open_basedir'))
                {
                    return true;
                }
            }

            // From PHP 5.1.5 to 5.3.30 curl redirects are only allowed if safe_mode and open_basedir are disabled
            else
            {
                if (!ini_get('safe_mode') && !ini_get('open_basedir'))
                {
                    return true;
                }
            }

            return false;
        }
    }
}
else  // 3.x
{
    class JFBConnectJoomlaHttpTransportCurl extends CurlTransport
    {
        /**
         * Send a request to the server and return a HttpResponse object with the response.
         *
         * @param string $method The HTTP method for sending the request.
         * @param Uri (3.9) or UriInterface (3.10+) $uri The URI to the resource to request.
         * @param mixed $data Either an associative array or a string to be sent with the request.
         * @param array $headers An array of request headers to send with the request.
         * @param integer $timeout Read timeout in seconds.
         * @param string $userAgent The optional user agent string to send with the request.
         *
         * @return  Response
         *
         * @throws  RuntimeException
         * @since   11.3
         */
        public function request($method, Uri $uri, $data = null, array $headers = null, $timeout = null, $userAgent = null)
        {
            // Setup the cURL handle.
            $ch = curl_init();

            $options = array();

            // Set the request method.
            switch (strtoupper($method))
            {
                case 'GET':
                    $options[CURLOPT_HTTPGET] = true;
                    break;

                case 'POST':
                    $options[CURLOPT_POST] = true;
                    break;

                case 'PUT':
                default:
                    $options[CURLOPT_CUSTOMREQUEST] = strtoupper($method);
                    break;
            }

            // Don't wait for body when $method is HEAD
            $options[CURLOPT_NOBODY] = ($method === 'HEAD');

            // Initialize the certificate store
            $pemFile = null;
            if (is_file(JPATH_LIBRARIES . '/src/Http/Transport/cacert.pem'))
                $pemFile = JPATH_LIBRARIES . '/src/Http/Transport/cacert.pem';
            else if (is_file(JPATH_LIBRARIES . '/Joomla/http/transport/cacert.pem'))
                $pemFile = JPATH_LIBRARIES . '/joomla/http/transport/cacert.pem';

            if (!is_null($pemFile))
                $options[CURLOPT_CAINFO] = $this->options->get('curl.certpath', $pemFile);

            // If data exists let's encode it and make sure our Content-type header is set.
            if (isset($data))
            {
                // If the data is a scalar value simply add it to the cURL post fields.
                if (is_scalar($data) || (isset($headers['Content-Type']) && strpos($headers['Content-Type'], 'multipart/form-data') === 0))
                {
                    $options[CURLOPT_POSTFIELDS] = $data;
                }

                // Otherwise we need to encode the value first.
                else
                {
                    $options[CURLOPT_POSTFIELDS] = http_build_query($data);
                }

                if (!isset($headers['Content-Type']))
                {
                    $headers['Content-Type'] = 'application/x-www-form-urlencoded; charset=utf-8';
                }

                // Add the relevant headers.
                if (is_scalar($options[CURLOPT_POSTFIELDS]))
                {
                    $headers['Content-Length'] = strlen($options[CURLOPT_POSTFIELDS]);
                }
            }

            // Build the headers string for the request.
            $headerArray = array();

            if (isset($headers))
            {
                foreach ($headers as $key => $value)
                {
                    $headerArray[] = $key . ': ' . $value;
                }

                // Add the headers string into the stream context options array.
                $options[CURLOPT_HTTPHEADER] = $headerArray;
            }

            // Curl needs the accepted encoding header as option
            if (isset($headers['Accept-Encoding']))
            {
                $options[CURLOPT_ENCODING] = $headers['Accept-Encoding'];
            }

            // If an explicit timeout is given user it.
            if (isset($timeout))
            {
                $options[CURLOPT_TIMEOUT] = (int)$timeout;
                $options[CURLOPT_CONNECTTIMEOUT] = (int)$timeout;
            }

            // If an explicit user agent is given use it.
            if (isset($userAgent))
            {
                $options[CURLOPT_USERAGENT] = $userAgent;
            }

            // Set the request URL.
            $options[CURLOPT_URL] = (string)$uri;

            // We want our headers. :-)
            $options[CURLOPT_HEADER] = true;

            // Return it... echoing it would be tacky.
            $options[CURLOPT_RETURNTRANSFER] = true;

            // Override the Expect header to prevent cURL from confusing itself in its own stupidity.
            // Link: http://the-stickman.com/web-development/php-and-curl-disabling-100-continue-header/
            $options[CURLOPT_HTTPHEADER][] = 'Expect:';

            // Follow redirects if server config allows
            if ($this->redirectsAllowed())
            {
                $options[CURLOPT_FOLLOWLOCATION] = (bool)$this->options->get('follow_location', true);
            }

            // Proxy configuration
            $config = Factory::getConfig();

            if ($config->get('proxy_enable'))
            {
                $options[CURLOPT_PROXY] = $config->get('proxy_host') . ':' . $config->get('proxy_port');

                if ($user = $config->get('proxy_user'))
                {
                    $options[CURLOPT_PROXYUSERPWD] = $user . ':' . $config->get('proxy_pass');
                }
            }

            if (JFBCFactory::config()->get('facebook_curl_disable_ssl', false))
                $options[CURLOPT_SSL_VERIFYPEER] = false;

            // Set any custom transport options
            foreach ($this->options->get('transport.curl', array()) as $key => $value)
            {
                $options[$key] = $value;
            }

            // Authentification, if needed
            if ($this->options->get('userauth') && $this->options->get('passwordauth'))
            {
                $options[CURLOPT_USERPWD] = $this->options->get('userauth') . ':' . $this->options->get('passwordauth');
                $options[CURLOPT_HTTPAUTH] = CURLAUTH_BASIC;
            }

            // Set the cURL options.
            curl_setopt_array($ch, $options);

            // Execute the request and close the connection.
            $content = curl_exec($ch);

            // Check if the content is a string. If it is not, it must be an error.
            if (!is_string($content))
            {
                $message = curl_error($ch);

                if (empty($message))
                {
                    // Error but nothing from cURL? Create our own
                    $message = 'No HTTP response received';
                }

                throw new RuntimeException($message);
            }

            // Get the request information.
            $info = curl_getinfo($ch);

            // Close the connection.
            curl_close($ch);

            if (false !== stripos($content, "HTTP/1.0 200 Connection established\r\n\r\n"))
            {
                $content = str_ireplace("HTTP/1.0 200 Connection established\r\n\r\n", '', $content);
            }

            return $this->getResponse($content, $info);
        }

        /**
         * Method to get a response object from a server response.
         *
         * @param string $content The complete server response, including headers
         *                            as a string if the response has no errors.
         * @param array $info The cURL request information.
         *
         * @return  Response
         *
         * @throws  UnexpectedValueException
         * @since   11.3
         */
        protected function getResponse($content, $info)
        {
            // Try to get header size
            if (isset($info['header_size']))
            {
                $headerString = trim(substr($content, 0, $info['header_size']));
                $headerArray = explode("\r\n\r\n", $headerString);

                // Get the last set of response headers as an array.
                $headers = explode("\r\n", array_pop($headerArray));

                // Set the body for the response.
                $body = substr($content, $info['header_size']);
            }
            // Fallback and try to guess header count by redirect count
            else
            {
                // Get the number of redirects that occurred.
                $redirects = isset($info['redirect_count']) ? $info['redirect_count'] : 0;

                /*
                 * Split the response into headers and body. If cURL encountered redirects, the headers for the redirected requests will
                 * also be included. So we split the response into header + body + the number of redirects and only use the last two
                 * sections which should be the last set of headers and the actual body.
                 */
                $response = explode("\r\n\r\n", $content, 2 + $redirects);

                // Set the body for the response.
                $body = array_pop($response);

                // Get the last set of response headers as an array.
                $headers = explode("\r\n", array_pop($response));
            }

            // Get the response code from the first offset of the response headers.
            preg_match('/[0-9]{3}/', array_shift($headers), $matches);

            $code = count($matches) ? $matches[0] : null;

            if (is_numeric($code))
            {
                $statusCode = (int)$code;
            }
            // No valid response code was detected.
            else
            {
                throw new UnexpectedValueException('No HTTP response code found.');
            }

            if (JVERSION < 4.0)
            {
                // Create the response object.
                $return = new Response;
                $return->body = $body;
                $return->code = $statusCode;

                // Add the response headers to the response object.
                foreach ($headers as $header)
                {
                    $pos = strpos($header, ':');
                    $return->headers[trim(substr($header, 0, $pos))] = trim(substr($header, ($pos + 1)));
                }
            }
            else
            {
                $verifiedHeaders = $this->processHeaders($headers);
                $streamInterface = new StreamResponse('php://memory', 'rw');
                $streamInterface->write($body);
                $return = new Response($streamInterface, $statusCode, $verifiedHeaders);
            }

            return $return;
        }

        /**
         * Method to check if HTTP transport cURL is available for use
         *
         * @return boolean true if available, else false
         *
         * @since   12.1
         */
        public static function isSupported()
        {
            return function_exists('curl_version') && curl_version();
        }

        /**
         * Check if redirects are allowed
         *
         * @return  boolean
         *
         * @since   3.0.0
         */
        private function redirectsAllowed()
        {
            $curlVersion = curl_version();

            // In PHP 5.6.0 or later there are no issues with curl redirects
            if (version_compare(PHP_VERSION, '5.6', '>='))
            {
                // But if open_basedir is enabled we also need to check if libcurl version is 7.19.4 or higher
                if (!ini_get('open_basedir') || version_compare($curlVersion['version'], '7.19.4', '>='))
                {
                    return true;
                }
            }

            // From PHP 5.4.0 to 5.5.30 curl redirects are only allowed if open_basedir is disabled
            elseif (version_compare(PHP_VERSION, '5.4', '>='))
            {
                if (!ini_get('open_basedir'))
                {
                    return true;
                }
            }

            // From PHP 5.1.5 to 5.3.30 curl redirects are only allowed if safe_mode and open_basedir are disabled
            else
            {
                if (!ini_get('safe_mode') && !ini_get('open_basedir'))
                {
                    return true;
                }
            }

            return false;
        }
    }
}
