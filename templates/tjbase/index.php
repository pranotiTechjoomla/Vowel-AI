<?php
/**
 * @copyright   Copyright (C) 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 3 or later; see LICENSE.txt
 */
defined('_JEXEC') or die;

require_once __DIR__ . '/includes/params.php';

?>

<!DOCTYPE html>
<html lang="<?php echo $headLanguage; ?>" dir="<?php echo $headDirection; ?>">
	<!--Head-->
	<head>
		<?php require_once __DIR__ . '/includes/head.php'; ?>
		<script src="https://cdn.jsdelivr.net/algoliasearch/3/algoliasearch.min.js"></script>
		<script src="https://cdn.jsdelivr.net/autocomplete.js/0/autocomplete.min.js"></script>
	    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/5.15.3/css/all.min.css">
		
	</head>
	<!--/Head-->
	<!--Body-->
	<body class="<?php echo $pageclass.' '.$isHomepage.' parentid-'.$parentId.' itemid-' .$itemid.' '.$option.' view-'.$view.' '.$usertype.' '.$device ; ?>">
		<?php require_once __DIR__ . '/includes/layouts.php'; ?>
	</body>
	<!--/Body-->
</html>
