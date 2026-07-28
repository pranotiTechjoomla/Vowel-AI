<?php
defined('_JEXEC') or die;

require_once JPATH_ROOT . '/administrator/components/com_aicontent/vendor/autoload.php';
use Joomla\CMS\MVC\Model\BaseModel;
use Aws\S3\S3Client;
use Aws\Exception\AwsException; 
use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\Filter\InputFilter;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;

class AicontentModelDashboard extends BaseModel
{
    protected $items = array();

	protected $userId = 0;

    /**
	 * Function for getListFromS3
	 *
	 * @return void
	 */
    public function getListFromS3()
    {
        // Replace with your S3 bucket name
        $bucket = 'ai-vowel'; 
        $prefix = 'vowel5.vowel.work/input/';

        // Configure S3 client (you can also load credentials from a config file or environment variables)
        $client = new S3Client([
            'version'     => 'latest', // Or specify a specific version
            'region'      => 'ap-south-1', // E.g., 'us-east-1'
            'credentials' => [
                'key'    => 'AKIAJAF6SKMXPXJJI7CA', // Replace with your AWS Access Key ID
                'secret' => 'ATp3s87JWzzmgMoROstb2JlXuIkTZY59fvJnURiK', // Replace with your AWS Secret Access Key
            ],
        ]);

        try {
            // Use the S3Client to list objects (files) in the specified bucket
            $objects = $client->getIterator('ListObjects', [ // Use the ListObjects iterator for easier pagination
                'Bucket' => $bucket,
                // Optionally add a 'Prefix' to list files within a specific "folder"
                'Prefix' => $prefix, 
            ]);

            $files = [];
            foreach ($objects as $object) {
                $key = $object['Key'];

                // Skip the folder placeholder or any "directories"
                if ($key === $prefix || substr($key, -1) === '/') {
                    continue;
                }

                // Remove prefix so you only get file name
                $fileName = str_replace($prefix, '', $key);

                $files[] = $fileName;
            }

            return $files; // Return an array of S3 file keys
        } catch (AwsException $e) {
            // Handle S3 exceptions (e.g., bucket not found, invalid credentials)
            JError::raiseWarning(100, "Error listing S3 objects: " . $e->getMessage()); 
            return false;
        }
    }

    /**
	 * Function get for users record.
	 *
	 * @return void
	 */
	public function getMobileLessons()
	{
		$result = new stdClass;

		JLoader::import('components.com_tjlms.models.lessons', JPATH_SITE);
		$lessonsModel = BaseDatabaseModel::getInstance('lessons', 'TjlmsModel', array('ignore_request' => true));

		$input        = Factory::getApplication()->input;
		$filter       = InputFilter::getInstance();
		$filtersArray = $input->get('filters', array(), 'ARRAY');
		$this->isMobileLesson = $input->get('isMobileLesson', '', 'INT');

		/*set menu params in the state*/
		$menuParams = new Registry;
		$lessonsModel->setState('params', $menuParams);

		$lessonsModel->setState('com_tjlms.filter.in_lib', '1');
		$lessonsModel->setState('com_tjlms.filter.format', 'textmedia');
		$lessonsModel->setState('com_tjlms.filter.format', 'video');

		$limit      = $input->getInt('limit', 0);
		$lessonsModel->setState('list.limit', $limit);
		$limitstart = $input->getInt('limitstart', 0);
		$lessonsModel->setState('list.start', $limitstart);

		$allLessons = $lessonsModel->getItems();
		// echo "<pre>";print_r($allLessons);die("test");

        foreach ($allLessons as $ind => &$objCopy)
        {
            $this->getLessonMediaSource($objCopy);
            if (is_null($objCopy))
            {
                unset($allLessons[$ind]);
                continue;
            }
        }

		return $allLessons;
	}

    /**
	 * Method to process courses data for API.
	 *
	 * @param   MIX  &$plans  Plans data
	 *
	 * @return  null
	 *
	 * @since   1.0.0
	 */
	private function getLessonMediaSource(&$objCopy)
	{
		if (!empty($objCopy))
		{	
			$db = Factory::getDbo();
			$queryForFormat = $db->getQuery(true);
			$queryForFormat->select($db->qn(array('m.source')));
			$queryForFormat->from($db->qn('#__tjlms_media', 'm'));
			$queryForFormat->join('LEFT', $db->qn('#__tjlms_lessons', 'l') . '
			ON(' . $db->qn('l.media_id') . '=' . $db->qn('m.id') . ')');
			$queryForFormat->where($db->qn('l.id') . ' = ' . $db->q((int) $objCopy->id));
			//$queryForFormat->where($db->qn('m.sub_format') . ' = ' . $db->q('nativeeditor.source'));
			$queryForFormat->where(
				'(' . $db->qn('m.sub_format') . ' = ' . $db->q('nativeeditor.source') .
				' OR ' . $db->qn('m.sub_format') . ' = ' . $db->q('videourl.url') . ')'
			);

			$db->setQuery($queryForFormat);
			$res = $db->loadObject();

			if ($res)
			{
				$objCopy->source = $res->source;
			}
			else
			{
				$objCopy = null;
			}
		}
	}
}