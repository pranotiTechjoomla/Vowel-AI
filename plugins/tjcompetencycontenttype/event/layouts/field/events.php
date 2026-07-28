<?php
/**
 * @package     TjCompetency
 * @subpackage  com_tjcompetency
 *
 * @author      Techjoomla
 * @copyright   Copyright (C)
 * @license     GNU/GPL
 */

defined('_JEXEC') or die;

use Joomla\CMS\HTML\HTMLHelper;
use Joomla\CMS\Uri\Uri;
use Joomla\Utilities\ArrayHelper;

extract($displayData);

if (!$readonly)
{
    HTMLHelper::_('script', 'jui/fielduser.min.js', array('version' => 'auto', 'relative' => true));
}

// Build the event modal URL
// $uri = new Uri('index.php?option=com_jticketing&view=events&layout=modal&tmpl=component&required=0&field={field-user-id}&fieldView=1');
$uri = new JUri('index.php?option=com_jticketing&view=events&layout=modal&tmpl=component&required=0&field=' . $id . '&fieldView=1');
if ($required)
{
    $uri->setVar('required', 1);
}

// Invalidate the input value if no user selected
if ($this->escape($eventName) === JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_CONTENT_TYPE_EVENT'))
{
    $eventName = '';
}

$inputAttributes = array(
    'type'  => 'text',
    'id'    => $id,
    'class' => 'field-user-input-name',
    'value' => $this->escape($eventName),
    'readonly' => 'readonly'
);

if ($class)
{
    $inputAttributes['class'] .= ' ' . $class;
}

if ($size)
{
    $inputAttributes['size'] = (int) $size;
}

if ($required)
{
    $inputAttributes['required'] = 'required';
}

if (!$readonly)
{
    $inputAttributes['placeholder'] = JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_CONTENT_TYPE_EVENT');
}
?>

<div class="field-user-wrapper">
    <div class="input-append">
        <input <?php echo ArrayHelper::toString($inputAttributes); ?> />
        <?php if (!$readonly) : ?>
            <button
                type="button"
                class="btn btn-primary contenttype-select"
                title="<?php echo JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_CONTENT_TYPE_EVENT'); ?>"
                aria-label="<?php echo JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_CONTENT_TYPE_EVENT'); ?>"
                data-url="<?php echo (string) $uri; ?>"
            >
                <span class="icon-calendar" aria-hidden="true"></span>
            </button>
        <?php endif; ?>
    </div>

    <?php if (!$readonly) : ?>
        <input type="hidden" id="<?php echo $id; ?>_id" name="<?php echo $name; ?>"
            value="<?php echo (int) $value; ?>"
            class="field-user-input<?php echo $class ? ' ' . $class : ''; ?>"
            data-onchange="<?php echo $this->escape($onchange); ?>" />
    <?php endif; ?>
</div>

<?php if (!$readonly) : ?>
    <!-- Dynamic Modal container -->
    <div class="modal fade" id="eventModal_<?php echo $id; ?>" tabindex="-1" aria-labelledby="eventModalLabel_<?php echo $id; ?>" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="eventModalLabel_<?php echo $id; ?>">
                        <?php echo JText::_('COM_COMPETENCY_COMPETENCY_SKILLCONTENTMAP_FORM_SELECT_CONTENT_TYPE_EVENT'); ?>
                    </h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="<?php echo JText::_('JCLOSE'); ?>"></button>
                </div>
                <div class="modal-body p-0">
                    <iframe id="eventModalIframe_<?php echo $id; ?>" src="" width="100%" height="500px" frameborder="0"></iframe>
                </div>
            </div>
        </div>
    </div>

    <script>
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.contenttype-select').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var url = this.getAttribute('data-url');
                document.getElementById('eventModalIframe_<?php echo $id; ?>').src = url;
                var modal = new bootstrap.Modal(document.getElementById('eventModal_<?php echo $id; ?>'));
                modal.show();
            });
        });
    });
    </script>
<?php endif; ?>
