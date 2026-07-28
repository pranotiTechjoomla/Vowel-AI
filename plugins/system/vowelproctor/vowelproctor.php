<?php
/**
 * @package     VowelLMS
 * @subpackage  plg_system_vowelproctor
 *
 * @author      Vowel LMS <balu.shinde@vowellms.com>
 * @copyright   Copyright (C) 2026 Vowel LMS. All rights reserved.
 * @license     GNU General Public License version 2 or later
 */

defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\CMS\Plugin\CMSPlugin;
use Joomla\CMS\Session\Session;
use Joomla\CMS\Uri\Uri;

class PlgSystemVowelproctor extends CMSPlugin
{
	protected $autoloadLanguage = true;

	/**
	 * Injects proctoring assets into the com_tmt quiz view.
	 */
	public function onBeforeRender()
	{
		$app = Factory::getApplication();

		if (!$app->isClient('site'))
		{
			return;
		}

		$input = $app->input;

		if ($input->get('option') !== 'com_tmt' || $input->get('view') !== 'test')
		{
			return;
		}

		if ($input->get('layout') === 'thankyou')
		{
			return;
		}

		$user = Factory::getUser();

		if (!$user->id)
		{
			return;
		}

		$attemptId = $input->get('invite_id', 0, 'int');
		$testId    = $input->get('id', 0, 'int');

		if (!$attemptId)
		{
			return;
		}

		// Per-quiz proctoring toggle — skip entirely if this quiz has proctoring disabled.
		// Gracefully falls through (proctoring stays ON) if the column doesn't exist yet.
		if ($testId)
		{
			try
			{
				$db  = Factory::getDbo();
				$val = $db->setQuery(
					$db->getQuery(true)
						->select($db->quoteName('proctoring_enabled'))
						->from($db->quoteName('#__tmt_tests'))
						->where($db->quoteName('id') . ' = ' . (int) $testId)
				)->loadResult();

				if ($val !== null && !(int) $val)
				{
					return; // proctoring disabled for this quiz
				}
			}
			catch (\Exception $e)
			{
				// Column not yet migrated — allow proctoring (backward compatible)
			}
		}

		$rootUrl  = Uri::root();
		$document = $app->getDocument();

		$config = [
			'proctoringEnabled'      => true,
			'attemptId'              => $attemptId,
			'testId'                 => $testId,
			'userId'                 => $user->id,
			'baseUrl'                => $rootUrl,
			'tokenName'              => Session::getFormToken(),
			'requireWebcam'          => (bool) (int) $this->params->get('require_webcam', 1),
			'snapshotInterval'       => (int) $this->params->get('snapshot_interval', 30) * 1000,
			'enforceFullscreen'      => (bool) (int) $this->params->get('enforce_fullscreen', 1),
			'enableFaceDetect'       => (bool) (int) $this->params->get('enable_face_detection', 1),
			'highThreshold'          => (int) $this->params->get('high_violation_threshold', 3),
			'mediumThreshold'        => (int) $this->params->get('medium_violation_threshold', 5),
			'enableScreenRecording'  => (bool) (int) $this->params->get('enable_screen_recording', 0),
			'requireScreenRecording' => (bool) (int) $this->params->get('require_screen_recording', 0),
			'recordingChunkInterval' => (int) $this->params->get('recording_chunk_interval', 60),
		];

		$document->addScriptDeclaration('window.VowelProctorConfig = ' . json_encode($config) . ';');
		$document->addStyleSheet($rootUrl . 'plugins/system/vowelproctor/css/proctoring.css', ['version' => '1.0.1']);
		$document->addScript($rootUrl . 'plugins/system/vowelproctor/js/proctoring.js', ['version' => '1.0.1'], ['defer' => true]);
	}

	/**
	 * AJAX entry point via com_ajax.
	 * Dispatches to sub-handlers based on the `task` POST field.
	 *
	 * URL: index.php?option=com_ajax&plugin=vowelproctor&group=system&format=json
	 */
	public function onAjaxVowelproctor()
	{
		$app = Factory::getApplication();

		if (!$app->isClient('site'))
		{
			throw new \RuntimeException('Forbidden', 403);
		}

		if (strtoupper($app->input->getMethod()) !== 'POST')
		{
			throw new \RuntimeException('Only POST requests accepted', 405);
		}

		if (!Session::checkToken('post'))
		{
			throw new \RuntimeException('Invalid security token', 403);
		}

		$user = Factory::getUser();

		if (!$user->id)
		{
			throw new \RuntimeException('Authentication required', 401);
		}

		$task = $app->input->post->get('task', '', 'cmd');

		switch ($task)
		{
			case 'uploadChunk':
				return $this->handleUploadChunk($user);

			case 'mergeRecording':
				return $this->handleMergeRecording($user);

			default:
				return $this->handleLogEvent($app, $user);
		}
	}

	// ─── Log event ────────────────────────────────────────────────────────────

	private function handleLogEvent($app, $user)
	{
		$post = $app->input->post;

		$attemptId   = $post->get('attempt_id', 0, 'int');
		$quizId      = $post->get('quiz_id', 0, 'int');
		$eventType   = $post->get('event_type', '', 'cmd');
		$severity    = $post->get('severity', 1, 'int');
		$description = $post->get('description', '', 'string');
		$snapshot    = isset($_POST['snapshot']) ? $_POST['snapshot'] : '';

		if (!$attemptId || !$eventType)
		{
			throw new \RuntimeException('Missing required fields', 400);
		}

		$severity    = min(3, max(1, $severity));
		$description = substr(strip_tags($description), 0, 1000);
		$snapshotPath = null;

		if (!empty($snapshot) && strpos($snapshot, 'data:image/') === 0)
		{
			try
			{
				$snapshotPath = $this->saveSnapshot($snapshot, $attemptId, $quizId, $user);
			}
			catch (\Exception $e)
			{
				// File save failed — still log the event, just without a snapshot path
			}
		}

		$db  = Factory::getDbo();
		$now = Factory::getDate()->toSql();

		$row = (object) [
			'attempt_id'    => $attemptId,
			'user_id'       => $user->id,
			'event_type'    => $eventType,
			'severity'      => $severity,
			'description'   => $description,
			'snapshot_path' => $snapshotPath,
			'ai_confidence' => null,
			'created'       => $now,
		];

		$db->insertObject('#__vowel_proctoring_logs', $row);
		$newId = (int) $db->insertid();

		$query = $db->getQuery(true)
			->select('severity, COUNT(*) AS cnt')
			->from($db->quoteName('#__vowel_proctoring_logs'))
			->where($db->quoteName('attempt_id') . ' = ' . $attemptId)
			->group($db->quoteName('severity'));

		$db->setQuery($query);
		$rows   = $db->loadObjectList();
		$counts = ['1' => 0, '2' => 0, '3' => 0];

		foreach ($rows as $r)
		{
			$counts[(string) $r->severity] = (int) $r->cnt;
		}

		return [
			'success'    => true,
			'logId'      => $newId,
			'violations' => [
				'low'    => $counts['1'],
				'medium' => $counts['2'],
				'high'   => $counts['3'],
			],
		];
	}

	// ─── Screen recording — chunk upload ──────────────────────────────────────

	private function handleUploadChunk($user)
	{
		$post      = Factory::getApplication()->input->post;
		$attemptId = $post->get('attempt_id', 0, 'int');
		$quizId    = $post->get('quiz_id', 0, 'int');
		$chunkIdx  = $post->get('chunk_index', 0, 'int');

		if (!$attemptId)
		{
			throw new \RuntimeException('Missing attempt_id', 400);
		}

		if (!isset($_FILES['chunk_data']) || $_FILES['chunk_data']['error'] !== UPLOAD_ERR_OK)
		{
			throw new \RuntimeException('No valid chunk received', 400);
		}

		$tempDir = JPATH_ROOT . '/recordings/proctoring_temp/' . (int) $attemptId;

		if (!is_dir($tempDir))
		{
			mkdir($tempDir, 0755, true);
		}

		// Protect the temp root once
		$htTemp = JPATH_ROOT . '/recordings/proctoring_temp/.htaccess';

		if (!file_exists($htTemp))
		{
			file_put_contents($htTemp, "Options -Indexes\nDeny from all\n");
		}

		$filename = 'chunk_' . str_pad((int) $chunkIdx, 3, '0', STR_PAD_LEFT) . '.webm';

		if (!move_uploaded_file($_FILES['chunk_data']['tmp_name'], $tempDir . '/' . $filename))
		{
			throw new \RuntimeException('Failed to save chunk', 500);
		}

		// Insert the DB row on the first chunk so status tracking starts immediately
		if ((int) $chunkIdx === 0)
		{
			$db  = Factory::getDbo();
			$now = Factory::getDate()->toSql();

			$exists = $db->setQuery(
				$db->getQuery(true)
					->select('id')
					->from($db->quoteName('#__vowel_proctoring_recordings'))
					->where($db->quoteName('attempt_id') . ' = ' . (int) $attemptId)
			)->loadResult();

			if (!$exists)
			{
				$row              = new \stdClass;
				$row->attempt_id  = (int) $attemptId;
				$row->user_id     = (int) $user->id;
				$row->quiz_id     = (int) $quizId;
				$row->file_path   = null;
				$row->storage_type    = 'local';
				$row->duration_secs   = null;
				$row->file_size_bytes = null;
				$row->status      = 'recording';
				$row->created_at  = $now;
				$row->updated_at  = $now;
				$db->insertObject('#__vowel_proctoring_recordings', $row);
			}
		}

		return ['success' => true, 'chunk_index' => $chunkIdx];
	}

	// ─── Screen recording — merge chunks into final file ──────────────────────

	private function handleMergeRecording($user)
	{
		$post        = Factory::getApplication()->input->post;
		$attemptId   = $post->get('attempt_id', 0, 'int');
		$quizId      = $post->get('quiz_id', 0, 'int');
		$totalChunks = $post->get('total_chunks', 0, 'int');

		if (!$attemptId)
		{
			throw new \RuntimeException('Missing attempt_id', 400);
		}

		$db  = Factory::getDbo();
		$now = Factory::getDate()->toSql();

		// Ensure a DB row exists (chunk_index=0 insert may have failed silently)
		$exists = $db->setQuery(
			$db->getQuery(true)
				->select('id')
				->from($db->quoteName('#__vowel_proctoring_recordings'))
				->where($db->quoteName('attempt_id') . ' = ' . (int) $attemptId)
		)->loadResult();

		if (!$exists)
		{
			$row              = new \stdClass;
			$row->attempt_id  = (int) $attemptId;
			$row->user_id     = (int) $user->id;
			$row->quiz_id     = (int) $quizId;
			$row->file_path   = null;
			$row->storage_type    = 'local';
			$row->duration_secs   = null;
			$row->file_size_bytes = null;
			$row->status      = 'processing';
			$row->created_at  = $now;
			$row->updated_at  = $now;
			$db->insertObject('#__vowel_proctoring_recordings', $row);
		}
		else
		{
			// Mark as processing
			$db->setQuery(
				$db->getQuery(true)
					->update($db->quoteName('#__vowel_proctoring_recordings'))
					->set($db->quoteName('status')     . ' = ' . $db->quote('processing'))
					->set($db->quoteName('updated_at') . ' = ' . $db->quote($now))
					->where($db->quoteName('attempt_id') . ' = ' . (int) $attemptId)
			)->execute();
		}

		$quizTitle = $this->getQuizTitle($db, $quizId);
		$quizSlug  = $quizTitle . '_' . (int) $quizId;
		$userSlug  = $this->slugify($user->name) . '_' . (int) $attemptId;

		$tempDir   = JPATH_ROOT . '/recordings/proctoring_temp/' . (int) $attemptId;
		$outputDir = JPATH_ROOT . '/recordings/proctoring/' . $quizSlug . '/' . $userSlug;

		if (!is_dir($outputDir))
		{
			mkdir($outputDir, 0755, true);
		}

		// Protect the recordings root once
		$htRec = JPATH_ROOT . '/recordings/.htaccess';

		if (!file_exists($htRec))
		{
			file_put_contents($htRec, "Options -Indexes\nDeny from all\n");
		}

		// Discover chunks — use count when provided, otherwise scan disk
		$chunkFiles = [];

		if ($totalChunks > 0)
		{
			for ($i = 0; $i < $totalChunks; $i++)
			{
				$f = $tempDir . '/chunk_' . str_pad($i, 3, '0', STR_PAD_LEFT) . '.webm';

				if (file_exists($f))
				{
					$chunkFiles[] = $f;
				}
			}
		}
		else
		{
			$found = glob($tempDir . '/chunk_*.webm');

			if ($found)
			{
				sort($found); // natural sort keeps chunk_000 < chunk_001 < …
				$chunkFiles = $found;
			}
		}

		if (empty($chunkFiles))
		{
			$this->setRecordingFailed($db, $attemptId, $now);
			throw new \RuntimeException('No recording chunks found', 404);
		}

		$finalFile = $userSlug . '_final_' . (int) $attemptId . '.webm';
		$finalPath = $outputDir . '/' . $finalFile;

		// Binary concatenation — correct for MediaRecorder VP9 WebM:
		// chunk 0 carries the WebM headers; subsequent chunks are raw cluster continuations.
		$fp = fopen($finalPath, 'wb');

		foreach ($chunkFiles as $cf)
		{
			fwrite($fp, file_get_contents($cf));
		}

		fclose($fp);

		$fileSize = filesize($finalPath);

		// Optional FFmpeg re-encode for wider playback compatibility
		$ffmpegPath = trim((string) $this->params->get('ffmpeg_path', ''));

		if ($ffmpegPath && is_executable($ffmpegPath))
		{
			$filelistPath = $tempDir . '/filelist.txt';
			$lines        = [];

			foreach ($chunkFiles as $cf)
			{
				$lines[] = "file '" . str_replace("'", "'\\''", $cf) . "'";
			}

			file_put_contents($filelistPath, implode("\n", $lines));

			$reencPath = $outputDir . '/final_' . (int) $attemptId . '_reenc.webm';
			$cmd = escapeshellarg($ffmpegPath)
				. ' -y -f concat -safe 0'
				. ' -i ' . escapeshellarg($filelistPath)
				. ' -c:v libvpx-vp9 -b:v 500k -an'
				. ' ' . escapeshellarg($reencPath)
				. ' 2>/dev/null';

			exec($cmd, $cmdOut, $rc);

			if ($rc === 0 && file_exists($reencPath) && filesize($reencPath) > 0)
			{
				unlink($finalPath);
				rename($reencPath, $finalPath);
				$fileSize = filesize($finalPath);
			}
			elseif (file_exists($reencPath))
			{
				unlink($reencPath); // clean up failed re-encode attempt
			}

			unlink($filelistPath);
		}

		$localRelPath = 'recordings/proctoring/' . $quizSlug . '/' . $userSlug . '/' . $finalFile;
		$storedPath   = $localRelPath;
		$storageType  = 'local';

		// Upload to S3 if enabled; delete local file on success
		if ((bool) (int) $this->params->get('enable_s3', 0))
		{
			$prefix = $this->s3Prefix();
			$s3Key  = $prefix . 'recordings/' . $quizSlug . '/' . $userSlug . '/' . $finalFile;

			if ($this->s3PutObject($finalPath, $s3Key, 'video/webm'))
			{
				$storageType = 's3';
				$storedPath  = $s3Key;
				@unlink($finalPath);
				@rmdir($outputDir); // remove now-empty dir
			}
		}

		// Update DB row to ready
		$db->setQuery(
			$db->getQuery(true)
				->update($db->quoteName('#__vowel_proctoring_recordings'))
				->set($db->quoteName('file_path')       . ' = ' . $db->quote($storedPath))
				->set($db->quoteName('storage_type')    . ' = ' . $db->quote($storageType))
				->set($db->quoteName('file_size_bytes') . ' = ' . (int) $fileSize)
				->set($db->quoteName('status')          . ' = ' . $db->quote('ready'))
				->set($db->quoteName('updated_at')      . ' = ' . $db->quote($now))
				->where($db->quoteName('attempt_id')    . ' = ' . (int) $attemptId)
		)->execute();

		// Clean up temp dir
		array_map('unlink', glob($tempDir . '/*') ?: []);

		if (is_dir($tempDir))
		{
			@rmdir($tempDir);
		}

		return [
			'success'         => true,
			'file_size_bytes' => $fileSize,
			'storage_type'    => $storageType,
		];
	}

	private function setRecordingFailed($db, $attemptId, $now)
	{
		$db->setQuery(
			$db->getQuery(true)
				->update($db->quoteName('#__vowel_proctoring_recordings'))
				->set($db->quoteName('status')     . ' = ' . $db->quote('failed'))
				->set($db->quoteName('updated_at') . ' = ' . $db->quote($now))
				->where($db->quoteName('attempt_id') . ' = ' . (int) $attemptId)
		)->execute();
	}

	// ─── Webcam snapshot helper ────────────────────────────────────────────────

	private function saveSnapshot($base64Data, $attemptId, $quizId = 0, $user = null)
	{
		$commaPos = strpos($base64Data, ',');

		if ($commaPos === false)
		{
			return null;
		}

		$imageData = base64_decode(substr($base64Data, $commaPos + 1));

		if (!$imageData)
		{
			return null;
		}

		$db        = Factory::getDbo();
		$quizTitle = $this->getQuizTitle($db, $quizId);
		$quizSlug  = $quizTitle . '_' . (int) $quizId;
		$userSlug  = ($user ? $this->slugify($user->name) : 'user') . '_' . (int) $attemptId;
		$filename  = time() . '_' . substr(md5(uniqid('', true)), 0, 8) . '.jpg';

		$dir = JPATH_ROOT . '/images/proctor_snapshots/' . $quizSlug . '/' . $userSlug;

		if (!is_dir($dir) && !mkdir($dir, 0755, true))
		{
			return null;
		}

		$htaccessPath = JPATH_ROOT . '/images/proctor_snapshots/.htaccess';

		if (!file_exists($htaccessPath))
		{
			file_put_contents($htaccessPath, "Options -Indexes\nDeny from all\n");
		}

		$filepath = $dir . '/' . $filename;

		if (file_put_contents($filepath, $imageData) === false)
		{
			return null;
		}

		// Upload to S3 if enabled; delete local file on success
		if ((bool) (int) $this->params->get('enable_s3', 0))
		{
			$prefix = $this->s3Prefix();
			$s3Key  = $prefix . 'snapshots/' . $quizSlug . '/' . $userSlug . '/' . $filename;

			if ($this->s3PutObject($filepath, $s3Key, 'image/jpeg'))
			{
				@unlink($filepath);
				return $s3Key;
			}
		}

		return 'images/proctor_snapshots/' . $quizSlug . '/' . $userSlug . '/' . $filename;
	}

	// ─── Path / naming helpers ─────────────────────────────────────────────────

	private function slugify($text)
	{
		$text = mb_strtolower(trim((string) $text), 'UTF-8');
		$text = preg_replace('/[^a-z0-9]+/', '_', $text);
		return trim($text, '_') ?: 'unknown';
	}

	private function getQuizTitle($db, $quizId)
	{
		if (!$quizId)
		{
			return 'quiz';
		}

		try
		{
			$row = $db->setQuery(
				'SELECT * FROM ' . $db->quoteName('#__tmt_tests') . ' WHERE id = ' . (int) $quizId . ' LIMIT 1'
			)->loadObject();

			if ($row)
			{
				$arr   = (array) $row;
				$title = $arr['title'] ?? ($arr['test_title'] ?? ($arr['name'] ?? ''));
				return $this->slugify($arr['title'] ?: 'quiz');
			}
		}
		catch (\Exception $e) {}

		return 'quiz';
	}

	// ─── S3 helpers ────────────────────────────────────────────────────────────

	private function s3Prefix()
	{
		$prefix = trim((string) $this->params->get('s3_prefix', 'proctor'));
		return $prefix !== '' ? rtrim($prefix, '/') . '/' : '';
	}

	/**
	 * Upload a local file to S3 using AWS Signature Version 4.
	 * No external SDK required — pure PHP + cURL.
	 *
	 * Returns true on HTTP 200, false on any error.
	 */
	private function s3PutObject($localPath, $s3Key, $contentType = 'application/octet-stream')
	{
		$bucket    = trim((string) $this->params->get('s3_bucket',     ''));
		$region    = trim((string) $this->params->get('s3_region',     'us-east-1'));
		$accessKey = trim((string) $this->params->get('s3_access_key', ''));
		$secretKey = trim((string) $this->params->get('s3_secret_key', ''));

		if (!$bucket || !$accessKey || !$secretKey || !file_exists($localPath))
		{
			return false;
		}

		$fileSize = filesize($localPath);
		$bodyHash = hash_file('sha256', $localPath); // stream-hashed, no large malloc
		$host     = $bucket . '.s3.' . $region . '.amazonaws.com';
		$uriPath  = '/' . ltrim($s3Key, '/');

		$utc      = new \DateTime('now', new \DateTimeZone('UTC'));
		$date     = $utc->format('Ymd');
		$datetime = $utc->format('Ymd\THis\Z');

		// Canonical headers — must be lowercase, sorted, newline-terminated
		$canonHeaders    = "content-type:{$contentType}\nhost:{$host}\nx-amz-content-sha256:{$bodyHash}\nx-amz-date:{$datetime}\n";
		$signedHeaderStr = 'content-type;host;x-amz-content-sha256;x-amz-date';

		$canonRequest = implode("\n", [
			'PUT',
			$uriPath,
			'',               // empty query string
			$canonHeaders,
			$signedHeaderStr,
			$bodyHash,
		]);

		$credentialScope = "{$date}/{$region}/s3/aws4_request";
		$stringToSign    = "AWS4-HMAC-SHA256\n{$datetime}\n{$credentialScope}\n" . hash('sha256', $canonRequest);

		// Derive signing key: HMAC(HMAC(HMAC(HMAC("AWS4"+secret, date), region), service), "aws4_request")
		$kDate    = hash_hmac('sha256', $date,          'AWS4' . $secretKey, true);
		$kRegion  = hash_hmac('sha256', $region,        $kDate,              true);
		$kService = hash_hmac('sha256', 's3',           $kRegion,            true);
		$kSigning = hash_hmac('sha256', 'aws4_request', $kService,           true);
		$sig      = hash_hmac('sha256', $stringToSign,  $kSigning);

		$auth = "AWS4-HMAC-SHA256 Credential={$accessKey}/{$credentialScope},"
			. " SignedHeaders={$signedHeaderStr}, Signature={$sig}";

		$fh = fopen($localPath, 'rb');

		$ch = curl_init("https://{$host}{$uriPath}");
		curl_setopt_array($ch, [
			CURLOPT_UPLOAD         => true,
			CURLOPT_INFILE         => $fh,
			CURLOPT_INFILESIZE     => $fileSize,
			CURLOPT_HTTPHEADER     => [
				"Authorization: {$auth}",
				"Content-Type: {$contentType}",
				"Host: {$host}",
				"x-amz-content-sha256: {$bodyHash}",
				"x-amz-date: {$datetime}",
			],
			CURLOPT_RETURNTRANSFER => true,
			CURLOPT_SSL_VERIFYPEER => true,
			CURLOPT_TIMEOUT        => 300,
		]);

		curl_exec($ch);
		$httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
		curl_close($ch);
		fclose($fh);

		return $httpCode === 200;
	}
}
