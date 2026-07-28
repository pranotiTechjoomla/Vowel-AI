<?php
defined('_JEXEC') or die;
use Joomla\CMS\Factory;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

/**
 * Helper for mod_coursegraph
 *
 * @since  1.6
 */
class ModYoutubeSearchHelper {

     /**
	 * Get list of videos based on input params
	 *
	 * @return  array
	 *
	 * @since   1.6.0
	 */
    public static function searchVideos($searchParameters) {

        $apiUrl = 'https://www.googleapis.com/youtube/v3/search';

        $params = array(
            'key' => $searchParameters->apiKey,
            'q' => $searchParameters->searchQuery . $searchParameters->additionalKeywords . ' for ' . $searchParameters->levelOption,
            'type' => 'video',
            'part' => 'snippet',
            'maxResults' => 9,
            'videoDuration' => $searchParameters->videoDurationOption,
        );
        
        if (!empty($publishedAfterDate)) {
            $params['publishedAfter'] = $publishedAfterDate . 'T00:00:00Z';
        }

        // echo "<pre>";print_r($params);die("Test");

        $url = $apiUrl . '?' . http_build_query($params);
        
        $response = file_get_contents($url);
        $data = json_decode($response);

        return $data->items;
    }

    /**
	 * Get list of categories based on input params
	 *
	 * @return  array
	 *
	 * @since   1.6.0
	 */
	public static function getCategoriesList()
	{
		// Get an instance of the generic articles model
		BaseDatabaseModel::addIncludePath(JPATH_ADMINISTRATOR . '/components/com_categories/models/', 'CategoriesModel');
		$model = BaseDatabaseModel::getInstance('Categories', 'CategoriesModel', array('ignore_request' => true));

		// Set application parameters in model
		$app   = Factory::getApplication();
		$input = $app->input;

		// Get inputs params
		$limit      = $input->get->get('limit', 20, 'int');
		$limitStart = $input->get->get('limitstart', 0, 'int');
		$search     = $input->get->get('search', '', 'string');

		// Get filters
		$filters      = $input->get->get('filters', '', 'array');
		$jInputFilter = JFilterInput::getInstance();

		// Cleanup and set default values
		$access    = isset($filters['access'])   ? $jInputFilter->clean($filters['access'], 'cmd') : '';
		$extension = isset($filters['extension']) ? $jInputFilter->clean($filters['extension'], 'cmd') : 'com_tjlms';
		$language  = isset($filters['language'])  ? $jInputFilter->clean($filters['language'], 'string') : '';
		$level     = isset($filters['level'])     ?  $jInputFilter->clean($filters['level'], 'string') : '';
		$published = isset($filters['published']) ? $jInputFilter->clean($filters['published'], 'int') : 1;

		// Set the filters based on the module params
		$model->setState('list.limit', $limit);
		$model->setState('list.start', $limitStart);
		$model->setState('filter.search', $search);

		$model->setState('filter.access', $access);
		$model->setState('filter.extension', $extension);
		$model->setState('filter.language', $language);
		$model->setState('filter.level', $level);
		$model->setState('filter.published', $published);

		// Extract the component name, Extract the optional section name
		$parts = explode('.', $extension);
		$model->setState('filter.component', $parts[0]);
		$model->setState('filter.section', (count($parts) > 1) ? $parts[1] : null);

		return $model->getItems();
	}
}
