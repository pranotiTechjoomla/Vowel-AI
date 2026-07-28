<?php
/**
 * @package     Joomla.Administrator
 * @subpackage  mod_menu
 *
 * @copyright   Copyright (C) 2005 - 2017 Open Source Matters, Inc. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */
use Joomla\CMS\Menu\Node\Separator;

defined('_JEXEC') or die;

/**
 * =========================================================================================================
 * IMPORTANT: The scope of this layout file is the `JAdminCssMenu` object and NOT the module context.
 * =========================================================================================================
 */
/** @var  JAdminCssMenu  $this */
$current = $this->tree->getCurrent();

// Build the CSS class suffix

if (!$this->enabled)
{
	$class = ' class="disabled"';
}
elseif ($current instanceOf Separator)
{
	$class = $current->get('title') ? ' class="menuitem-group"' : ' class="divider"';
}
elseif ($current->hasChildren())
{
	if ($current->getLevel() == 1)
	{
		$class = '';
	}
	elseif ($current->get('class') == 'scrollable-menu')
	{
		$class = ' class="dropdown scrollable-menu"';
	}
	else
	{
		$class = ' class="dropdown-submenu"';
	}
}
else
{
	$class = '';
}


if ($current->getLevel() == 1)
{
	$liclass = ' class="' . $current->get('title') . '" ';
}

// Get default menu - JMenu object, look at JMenu api docs
//~ $menu = JFactory::getApplication('administrator')->getMenu();
//~ print_r($menu);die;
// Get menu items - array with menu items
//~ $items = $menu->getMenu();

// Look through the menu structure, once you understand it
// do a loop and find the link that you need.
//~ print_r($items);die;


//~ $comparams = JComponentHelper::getParams('com_menus');
//~ print_r($comparams);die;
//~ $image = $comparams->get('params_menu_image');
//~ echo($image);die;
//~ $allow_paid_courses = $comparams->get('allow_paid_courses', '0', 'INT');

// Print the item
echo '<li' . $class . $liclass. '>';

// Print a link if it exists
$linkClass     = array();
$dataToggle    = '';
$dropdownCaret = '';

if ($current->hasChildren())
{

	$linkClass[] = 'collapsed py-10 pr-10 pl-20 list-item';
	//$dataToggle  = '  data-toggle="collapse"';

	if ($current->getLevel() == 1)
	{
		$dropdownCaret = ' <span class="icon icon-chevron-down float-right"></span>';
		//$dropdownCaret = ' <span class="drop-down-img float-right"> <img src="../administrator/templates/vowel/images/icons/drop-down.png" alt="" width="15"> </span>';
	}
}
else
{
	$linkClass[] = 'no-dropdown py-10 pr-10 pl-20 icons';
}

if (!($current instanceof Separator) && ($current->getLevel() > 1))
{
	$iconClass = $this->tree->getIconClass();

	if (trim($iconClass))
	{
		$linkClass[] = $iconClass;
	}
}

// Implode out $linkClass for rendering
$linkClass = ' class="' . implode(' ', $linkClass) . '" ';

// Links: component/url/heading/container
if ($link = $current->get('link'))
{
	$icon = $current->get('icon');

	if ($icon)
	{
		if (substr($icon, 0, 6) == 'class:')
		{
			$icon = '<span class="' . substr($icon, 6) . '"></span>';
		}
		elseif (substr($icon, 0, 6) == 'image:')
		{
			$icon = JHtml::_('image', substr($icon, 6), null, null, true);
		}
		else
		{
			$icon = JHtml::_('image', $icon, null);
		}
	}

	$target = $current->get('target') ? 'target="' . $current->get('target') . '"' : '';

	//echo '<a ' . $linkClass . $dataToggle . ' href="' . $link . '" ' . $target . '>' .'<img src="../administrator/templates/vowel/images/icons/01-dashboard.png" alt="" width="21"><span class="link-title">'
	echo '<a ' . $linkClass . $dataToggle . ' href="' . $link . '" ' . $target . '>' .'<span class="link-title">'
				.JText::_($current->get('title')) .'</span>'. $icon . $dropdownCaret . '</a>';
}
// Separator
else
{
	echo '<span>' . JText::_($current->get('title')) . '</span>';
}

// Recurse through children if they exist
if ($this->enabled && $current->hasChildren())
{
	if ($current->getLevel() > 1)
	{
		$id = $current->get('id') ? ' id="menu-' . strtolower($current->get('id')) . '"' : '';

		echo '<ul' . $id . ' class="dropdown-menu">' . "\n";
	}
	else
	{
		echo '<ul class="inner unstyled">' . "\n";
	}

	// WARNING: Do not use direct 'include' or 'require' as it is important to isolate the scope for each call
	$this->renderSubmenu(__FILE__);

	echo "</ul>\n";
}
echo "</li>\n";
