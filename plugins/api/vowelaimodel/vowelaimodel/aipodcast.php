<?php
/**
 * @package     API
 * @subpackage  com_api
 * @author      Techjoomla
 */

defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\Http\Http;
use Joomla\Http\Transport\Stream;

/**
 * Vowelaimodel API resource class to generate podcast MP3 using Lambda + ElevenLabs
 */
class VowelaimodelApiResourceAipodcast extends ApiResource
{
    public function post()
    {
        $this->plugin->setResponse($this->generatePodcast());

		return;
    }

    private function generatePodcast()
	{
		$result = new stdClass;

		$app = Factory::getApplication();
		$transport = new Stream();
		$lambdaUrl = 'https://3yxd2mznlnx3el5lcpbgpkc5cq0zjvwl.lambda-url.ap-south-1.on.aws/';

		$fileName = $app->input->getString('filetobeIndexed', '');
		if (empty($fileName)) {
			return ['status'=>'error','message'=>'Missing parameter: filetobeIndexed'];
		}

		if (!str_starts_with($fileName,'vowel5.vowel.work/input/')){
			$fileName = 'vowel5.vowel.work/input/' . $fileName;
		}

		$http = new Http(new Registry(['headers'=>['Content-Type'=>'application/json'],'timeout'=>900]), $transport);

		try {
			$payload = json_encode(['Key'=>$fileName]);
			$lambdaResponse = $http->post($lambdaUrl,$payload);
			$lambdaBody = $lambdaResponse->getBody()->__toString();

			// ✅ Return Lambda JSON directly
			header('Content-Type: application/json');
			//print_r($lambdaBody);die();
			// return $lambdaBody;

			$data = json_decode($lambdaBody);

			// $result->result = $data;
			$result->result = [
    "url" => $data->url ?? "",
    "originalfilename" => $data->originalfilename ?? $data->originalFileName ?? $data->filename ?? ""
];
			return $result;
			
		} catch (\Exception $e){
			return ['status'=>'error','message'=>'HTTP Error: '.$e->getMessage()];
		}
	}


}
