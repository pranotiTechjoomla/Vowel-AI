<?php
//bridge
defined('_JEXEC') or die;

use Joomla\CMS\Plugin\PluginHelper;
use Joomla\Registry\Registry;
use Joomla\CMS\MVC\Controller\AdminController; // Change this from AdminController
use Joomla\CMS\Response\JsonResponse;

class AicontentControllerDashboard extends AdminController // Change this from AdminController
{
    /**
     * Method to display the dashboard view.
     *
     * @param   boolean  $cachable   If true, the view output will be cached.
     * @param   array    $urlparams  An array of URL parameters to pass to the view.
     *
     * @return  void
     *
     * @since   1.0.0
     */
    public function display($cachable = false, $urlparams = array())
    {
        // Get the model instance for Dashboard
        $model = $this->getModel('Dashboard');

        // Call the model method to get the list of S3 files
        $s3Files = $model->getListFromS3();

        // Check if an error occurred during S3 file retrieval
        if ($s3Files === false) {
            // Handle the error (the model already raised a warning)
            // You might want to set a specific error message or redirect here
            // JFactory::getApplication()->enqueueMessage(JText::_('COM_AICONTENT_ERROR_S3_LISTING'), 'error');
            $s3Files = array(); // Provide an empty array for the view to avoid errors
        }

        // Get the view instance for Dashboard
        $view = $this->getView('Dashboard', 'html');

        // Assign the data to the view
        $view->assign('s3Files', $s3Files);

        // Display the view
        parent::display($cachable, $urlparams);
    }
    
    // public function createMobileLessonStep1()
    // {
        
    //       // Get application input
    //     $app   = JFactory::getApplication();
    //     $input = $app->input;

    //     // Get POST data
    //     $title = $input->getString('title', '');
    //     $prompt = $input->getString('prompt', '');
    //     $selectedfile   = $input->get('keys', [], 'array'); // since it's an array

        
    //     // $prompt = "";
    //     // $selectedfile = []; // Example array

    //     // API endpoint
    //     $url = "https://2imgub3k4lcklaakeb3lxnpyfq0syvpu.lambda-url.ap-south-1.on.aws/";

    //     // Prepare POST data
    //     $payload = json_encode([
    //         "prompt" => $prompt,
    //         "keys"   => $selectedfile
    //     ]);

    //     // Initialize cURL
    //     $ch = curl_init($url);
    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //     curl_setopt($ch, CURLOPT_POST, true);
    //     curl_setopt($ch, CURLOPT_HTTPHEADER, [
    //         "Content-Type: application/json",
    //         "Content-Length: " . strlen($payload)
    //     ]);
    //     curl_setopt($ch, CURLOPT_POSTFIELDS, $payload);

    //     // Execute
    //     $response = curl_exec($ch);
    //     $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    //     $error    = curl_error($ch);
    //     curl_close($ch);
    //     echo new JsonResponse($response, true);
        
    //     /*
    //     echo new JsonResponse('{
    //         "slides": [
    //             {
    //                 "title": "Introduction to Badminton",
    //                 "description": "Badminton is a racket sport played either by two opposing players (singles) or two opposing pairs (doubles) on a rectangular court divided by a net. Players score points by hitting a shuttlecock with their racket so it passes over the net and lands on the other side of the court. Competitive badminton is best played indoors as wind can affect the flight of the shuttlecock. Badminton has been an Olympic sport since 1992. The sport has roots in ancient Greece, medieval Japan, and colonial India, where a similar game called  was played. The rules of badminton were set out in England in the 1860s by British Army officers who took interest in ."
    //             },
    //             {
    //                 "title": "Equipment and Court Dimensions in Badminton",
    //                 "description": "Badminton rackets are light, weighing between 79 and 91 grams including the strings. The grip of the racket is crucial for player comfort and control. The shuttlecock, also known as bird or birdie, is a projectile with an open conical shape. Types of shuttlecocks include feathered, synthetic, and plastic, each suitable for different levels of play. The badminton court is rectangular and divided into halves by a net. The doubles court is 6.10 metres wide and 13.40 metres long. The singles court is slightly smaller, being 5.18 metres wide, but of the same length. The net is 1.55 metres high."
    //             },
    //             {
    //                 "title": "Introduction to Badminton",
    //                 "description": "Badminton is a racket sport played either by two opposing players (singles) or two opposing pairs (doubles) on a rectangular court divided by a net. Players score points by hitting a shuttlecock with their racket so it passes over the net and lands on the other side of the court. Competitive badminton is best played indoors as wind can affect the flight of the shuttlecock. Badminton has been an Olympic sport since 1992. The sport has roots in ancient Greece, medieval Japan, and colonial India, where a similar game called  was played. The rules of badminton were set out in England in the 1860s by British Army officers who took interest in ."
    //             },
    //             {
    //                 "title": "Equipment and Court Dimensions in Badminton",
    //                 "description": "Badminton rackets are light, weighing between 79 and 91 grams including the strings. The grip of the racket is crucial for player comfort and control. The shuttlecock, also known as bird or birdie, is a projectile with an open conical shape. Types of shuttlecocks include feathered, synthetic, and plastic, each suitable for different levels of play. The badminton court is rectangular and divided into halves by a net. The doubles court is 6.10 metres wide and 13.40 metres long. The singles court is slightly smaller, being 5.18 metres wide, but of the same length. The net is 1.55 metres high."
    //             },
    //             {
    //                 "title": "Introduction to Badminton",
    //                 "description": "Badminton is a racket sport played either by two opposing players (singles) or two opposing pairs (doubles) on a rectangular court divided by a net. Players score points by hitting a shuttlecock with their racket so it passes over the net and lands on the other side of the court. Competitive badminton is best played indoors as wind can affect the flight of the shuttlecock. Badminton has been an Olympic sport since 1992. The sport has roots in ancient Greece, medieval Japan, and colonial India, where a similar game called  was played. The rules of badminton were set out in England in the 1860s by British Army officers who took interest in ."
    //             },
    //             {
    //                 "title": "Equipment and Court Dimensions in Badminton",
    //                 "description": "Badminton rackets are light, weighing between 79 and 91 grams including the strings. The grip of the racket is crucial for player comfort and control. The shuttlecock, also known as bird or birdie, is a projectile with an open conical shape. Types of shuttlecocks include feathered, synthetic, and plastic, each suitable for different levels of play. The badminton court is rectangular and divided into halves by a net. The doubles court is 6.10 metres wide and 13.40 metres long. The singles court is slightly smaller, being 5.18 metres wide, but of the same length. The net is 1.55 metres high."
    //             }
    //         ]
    //     }');
    //     */

    //     jexit();
    // }
    public function createMobileLessonStep1()
{
    $app   = JFactory::getApplication();
    $input = $app->input;

    $title          = $input->getString('title', '');
    $targetAudience = $input->getString('targetAudience', '');
    $specificAreas  = $input->get('specificAreas', [], 'array');
    $prompt         = $input->getString('prompt', '');
    $selectedfile   = $input->get('keys', [], 'array');

    $url = "https://2imgub3k4lcklaakeb3lxnpyfq0syvpu.lambda-url.ap-south-1.on.aws/";

    $plugin = PluginHelper::getPlugin('api', 'vowelaimodel');

    if (!$plugin) {
        echo new JsonResponse(null, 'Plugin not found', true);
        jexit();
    }

    $params = new Registry($plugin->params);

    $payloadArray = [
        "title"          => $title,
        "targetAudience" => $targetAudience,
        "specificAreas"  => $specificAreas,
        "prompt"         => $prompt,
        "prefix"         => "",
        "keys"           => $selectedfile,
        "llm_provider"   => $params->get('llm_provider'),
        "llm_model"      => $params->get('llm_model_for_text_gen'),
        "rag_enabled"    => false,
        "llm_key"        => $params->get('llm_key')
    ];


    $payload = json_encode($payloadArray);

    $ch = curl_init($url);

    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_HTTPHEADER => [
            "Content-Type: application/json"
        ],
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_TIMEOUT => 180
    ]);

    $response = curl_exec($ch);

    if (curl_error($ch)) {
        echo new JsonResponse([
            'error' => curl_error($ch)
        ], false);
        jexit();
    }

    curl_close($ch);

    $decoded = json_decode($response, true);

    echo new JsonResponse($decoded, true);
    jexit();

    }




    

    // public function createMobileLessonStep2()
    // {
        
    //     // Get application input
    //     $app   = JFactory::getApplication();
    //     $input = $app->input;

    //     // Collect POST data
    //     $title = $input->getString('title', '');

    //     $payload = [
    //         "titles" => [$title]
    //     ];

    //     // Convert to JSON
    //     $jsonData = json_encode($payload);

    //     // API endpoint
    //     $url = "https://hfhu5fmog7mqr5akw5glto3n340sqhmy.lambda-url.ap-south-1.on.aws/";

    //     // Init cURL
    //     $ch = curl_init($url);

    //     curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    //     curl_setopt($ch, CURLOPT_POST, true);
    //     curl_setopt($ch, CURLOPT_HTTPHEADER, [
    //         "Content-Type: application/json",
    //         "Content-Length: " . strlen($jsonData)
    //     ]);
    //     curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

    //     // Execute request
    //     $result = curl_exec($ch);

    //     if (curl_errno($ch)) {
    //         $response = [
    //             "success" => false,
    //             "error"   => curl_error($ch)
    //         ];
    //     } else {
    //         $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);

    //         // Forward Lambda response directly
    //         $response = json_decode($result, true);
    //         $response['success'] = $httpCode === 200;
    //     }

    //     curl_close($ch);

    //     // Return JSON back to your AJAX
    //     echo json_encode($response);

    //     /*
    //     echo new JsonResponse('{"images": [
    //             {
    //                 "title": "basics of accounting",
    //                 "imageUrl": "https://ai-vowel.s3.ap-south-1.amazonaws.com/demo2.vowellms/output/microlearning-slide-images/26e0947e-f556-4676-aec1-6e451a47dc64.png"
    //             }
    //         ]
    //     }');
    //     */

    //     jexit();
    // }
    public function createMobileLessonStep2()
    {
        $app   = JFactory::getApplication();
        $input = $app->input;

        $title = $input->getString('title', '');

        // Get config from plugin
        $plugin = PluginHelper::getPlugin('api', 'vowelaimodel');

        if (!$plugin) {
            throw new \RuntimeException('Plugin not found: api - vowelaimodel');
        }

        // Decode plugin params
        $params = new Registry($plugin->params);
        $imageFolder = $params->get('image_folder');
        $region      = $params->get('region');
        $llmProvider = $params->get('llm_provider', 'openai');
        $llmKey      = $params->get('llm_key');
        $llmModel    = $params->get('llm_model_for_image');

        // ✅ Keep defaults here (secure side)
        $payload = [
            "titles"       => [$title],
            "image_folder" => $imageFolder,
            "region"       => $region,
            "llm_provider" => $llmProvider,
            "llm_key"      => $llmKey, 
            "llm_model"    => $llmModel
        ];

        $jsonData = json_encode($payload);

        $url = "https://hfhu5fmog7mqr5akw5glto3n340sqhmy.lambda-url.ap-south-1.on.aws/";

        $ch = curl_init($url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            "Content-Type: application/json",
            "Content-Length: " . strlen($jsonData)
        ]);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $jsonData);

        $result = curl_exec($ch);

        if (curl_errno($ch)) {
            $response = [ "success" => false, "error" => curl_error($ch) ];
        } else {
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $response = json_decode($result, true);
            $response['success'] = $httpCode === 200;
        }

        curl_close($ch);

        echo json_encode($response);
        jexit();
    }

    public function uploadFiles()
    {
        try {
            // Get input
            $input = JFactory::getApplication()->input;
            $filename = $input->getString('filename');
            $folderPath = $input->getString('folderPath', 'vowel5.vowel.work/input/');

            if (!$filename) {
                echo json_encode(['error' => 'Filename is required']);
                JFactory::getApplication()->close();
            }

            // Lambda endpoint
            $lambdaUrl = 'https://niv3iyankxgly5agjzy73ongmi0tfnvk.lambda-url.ap-south-1.on.aws/';

            // Prepare payload
            $payload = json_encode([
                'filename' => $filename,
                'folderPath' => $folderPath
            ]);

            // Use Joomla Http Client
            $options = new \Joomla\Registry\Registry;
            $http = new \Joomla\Http\Http($options);
            $response = $http->post($lambdaUrl, $payload, ['Content-Type' => 'application/json']);

            $data = json_decode($response->body, true);

            if (isset($data['uploadUrl'])) {
                echo json_encode([
                    'success' => true,
                    'uploadUrl' => $data['uploadUrl'],
                    'fileUrl' => $data['fileUrl']
                ]);
            } else {
                echo json_encode([
                    'error' => 'Failed to get presigned URL from Lambda',
                    'details' => $data
                ]);
            }
        } catch (Exception $e) {
            echo json_encode(['error' => $e->getMessage()]);
        }

        JFactory::getApplication()->close();
    }
}
?>