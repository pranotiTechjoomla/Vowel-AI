<?php
/**
 * @package     API
 * @subpackage  com_api
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla, Tekdi Technologies Pvt. Ltd. All rights reserved.
 * @license     GNU GPLv2 <http://www.gnu.org/licenses/old-licenses/gpl-2.0.html>
 */

// No direct access.
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\Http\Http;
use Joomla\Http\Transport\Stream;
use Joomla\CMS\Plugin\PluginHelper;

/**
 * Vowelaimodel API resource class
 *
 * @package  API
 * @since    1.6.0
 */
class VowelaimodelApiResourceAiquery extends ApiResource
{
	/**
	 * Get categories
	 *
	 * @return  object  Category details wrapped inside standard api response wrapper
	 */
	public function get()
	{
		$this->plugin->setResponse($this->getAiquery());
	}

	/**
	 * Get AI query result from external Lambda API
	 *
	 * @return  array|null
	 *
	 * @since   1.6.0
	 */
	public function getAiquery()
	{
		PluginHelper::importPlugin('api', 'vowelaimodel');
		$plugin = PluginHelper::getPlugin('api', 'vowelaimodel');
		$params = new \Joomla\Registry\Registry($plugin->params);
		
		$app = Factory::getApplication();
		$input = $app->input;
		$query = $input->getMethod() === 'POST' ? $input->post->get('query', '', 'string') : $input->get->get('query', '', 'string');

		$data = [
			'query'          => $query,
			'llmmodel'       => $params->get('llmmodel', 'gemini'),
			'llmmodelkey'    => $params->get('llmmodelkey'),
			'dbindexname'    => $params->get('dbindexname'),
			'pineconeApiKey' => $params->get('pineconeApiKey')
		];

		// Convert to JSON
		$jsonData = json_encode($data);

		// HTTP options
		$options = new Registry([
			'headers' => [
				'Content-Type' => 'application/json',
			],
			'timeout' => 30,
		]);

		// Create HTTP client (Joomla 4/5 compatible)
		$transport = new Stream();
		$http = new Http($options, $transport);

		// Lambda API URL
		$url = 'https://i2d2uk5a7bd3uvexiohv5b2iya0wmrsf.lambda-url.ap-south-1.on.aws/';

		try {
			// Send POST request with JSON body
			$response = $http->post($url, $jsonData);

			// Decode and return the JSON response
			return json_decode($response->body);
		} catch (\Exception $e) {
			Factory::getApplication()->enqueueMessage('HTTP Error: ' . $e->getMessage(), 'error');
			return null;
		}
	}
}
