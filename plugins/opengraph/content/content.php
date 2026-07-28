<?php
/**
 * @package         JFBConnect
 * @copyright (c)   2009-2023 by SourceCoast - All Rights Reserved
 * @license         http://www.gnu.org/licenses/gpl-2.0.html GNU/GPL
 * @build-date      2023/11/27
 */

// Check to ensure this file is included in Joomla!
defined('_JEXEC') or die;

use Joomla\CMS\Factory;
use Joomla\Registry\Registry;
use Joomla\CMS\MVC\Model\BaseDatabaseModel;
use Joomla\CMS\Categories\Categories;

jimport('sourcecoast.articleContent');
jimport('sourcecoast.openGraphPlugin');

class plgOpenGraphContent extends OpenGraphPlugin
{
    protected function init()
    {
        $this->extensionName = "Joomla Content";
        $this->supportedComponents[] = 'com_content';
        $this->supportedAutopostLabel = 'Article';
        $this->supportedAutopostTypes[] ='article';

        // Enable this setting if the setOpenGraph function should be called even if an object type hasn't been defined
        // Good for setting title, description, image, etc tags on pages that may not be defined as objects by the admin
        // For example, in content, those are good tags to have (for Like buttons) regardless of if Actions are setup for the page
        $this->setsDefaultTags = true;

        // Define all types of pages this component can create and would be 'objects'
        $this->addSupportedObject("Article", "article");
        $this->addSupportedObject("Category", "category");
    }

    protected function getContentModel($type)
    {
        if(JVERSION < 4.0)
        {
            BaseDatabaseModel::addIncludePath(JPATH_SITE . '/components/com_content/models');
            $contentModel = BaseDatabaseModel::getInstance($type, 'ContentModel');
        }
        else
        {
            $component = ($type == 'Category') ? 'com_categories' : 'com_content';
            $mvcFactory = Factory::getApplication()->bootComponent($component)->getMVCFactory();
            $contentModel = $mvcFactory->createModel($type, 'Administrator', ['ignore_request' => true]);
        }

        return $contentModel;
    }

    protected function findObjectType($queryVars)
    {
        // Setup Object type for page
        $view = array_key_exists('view', $queryVars) ? $queryVars['view'] : '';
        $objectTypes = $this->getObjects($view);
        $object = null;
        if ($view == 'article')
        {
            if (!isset($queryVars['id']) || !$queryVars['id'] || !$this->isValidArticle($queryVars['id'])) return null;

            $contentModel = $this->getContentModel('Article');
            $item = $contentModel->getItem((int)$queryVars['id']);
            $catId = $item->catid;
            $object = $this->getBestCategory($objectTypes, $catId);

        }
        else if ($view == 'category')
        {
            if (isset($queryVars['catid']) && $queryVars['catid'] && $this->isValidCategory($queryVars['catid'])) //JReviews
                $catId = $queryVars['catid'];
            else if (isset($queryVars['id']) && $queryVars['id'] && $this->isValidCategory($queryVars['id'])) //Joomla category blog
                $catId = $queryVars['id'];
            else
                return null;

            $object = $this->getBestCategory($objectTypes, $catId);
        }
        return $object;
    }

    private function getBestCategory($objectTypes, $catId)
    {
        $object = null;
        if ($objectTypes)
        {
            $bestDistance = 99999;
            $query = $this->db->getQuery(true);
            $query->select("lft, rgt");
            $query->from("#__categories");
            $query->where("id=". $query->quote($catId));
            $this->db->setQuery($query);

            $catLoc = $this->db->loadObject();
            foreach ($objectTypes as $type)
            {
                if($bestDistance == 99999 && $type->params->get('category') == 0)
                {
                    $object = $type;
                }
                else
                {
                    $this->db->setQuery("SELECT lft, rgt FROM #__categories WHERE id = " . $type->params->get('category'));
                    $result = $this->db->loadObject();
                    if ($result->lft <= $catLoc->lft && $result->rgt >= $catLoc->rgt)
                    {
                        $distance = $result->rgt - $result->lft;
                        if ($distance < $bestDistance)
                            $object = $type;
                        if ($distance == 1)
                            break;
                    }
                }
            }
        }
        return $object;
    }

    //TODO - clean up when we remove J1.5 support
    protected function setOpenGraphTags()
    {
        $desc = ''; //Note: meta is same as blank value, since system plugin attempts to generate from metadescription if no value is found
        $image = '';

        $view = $this->app->input->getCmd('view');
        $id = $this->app->input->getInt('id');

        if ($this->object)
        {
            $desc_type = $this->object->params->get('custom_desc_type');
            $desc_length = $this->object->params->get('custom_desc_length');
            $image_type = $this->object->params->get('custom_image_type');
            $image_path = $this->object->params->get('custom_image_path');
            $title_type = $this->object->params->get('custom_title_type');
        }
        else
        {
            $desc_type = 'custom_desc_introwords';
            $desc_length = '50';
            $image_type = 'custom_image_first';
            $image_path = '';
            $title_type = 'custom_title_article';
        }

        if ($view == 'article')
        {
            $contentModel = $this->getContentModel('Article');
            $article = $contentModel->getItem($id);

            if($title_type == 'custom_title_page')
            {
                $document = Factory::getApplication()->getDocument();
                $title = $document->getTitle();
            }
            else //if($title_type == 'custom_title_article')
            {
                $title = $article->title;
            }
            $this->addOpenGraphTag('title', $title, false);

            $desc = $this->getArticleTextFromParam($article, $desc_type, $desc_length);
            $this->addOpenGraphTag('description', $desc, false);

            //Note: Always need to try to set an image

            //if ($image_type == 'custom_image_full' || $image == '')
            //{
            $image = $this->getArticleFullImage($article);
            //}
            if ($image_type == 'custom_image_intro' || $image == '')
            {
                $tmpImage = $this->getArticleIntroImage($article);
                if ($tmpImage != '')
                    $image = $tmpImage;
            }
            if ($image_type == 'custom_image_first' || $image == '')
            {
                $tmpImage = $this->getFirstImage($article);
                if ($tmpImage != '')
                    $image = $tmpImage;
            }
            if ($image_type == 'custom_image_category' || $image == '')
            {
                $tmpImage = $this->getImageFromCategory($article);
                if ($tmpImage != '')
                    $image = $tmpImage;
            }
            if (($image_type == 'custom_image_custom' || $image == '') && $image_path != '')
            {
                $image = $image_path;
            }
            $this->addOpenGraphTag('image', $image, false);

            /*// Item Author
            if(isset($article->created_by))
            {
                $this->db->setQuery("SELECT name FROM #__users WHERE id=".$article->created_by);
                $author = $this->db->loadResult();
                $this->addOpenGraphTag('author', $author, false);
            }*/
        }
        else if ($view == 'category')
        {
            $contentModel = $this->getContentModel('Category');

            if(JVERSION < 4.0)
                $category = $contentModel->getCategory();
            else
                $category = $contentModel->getItem($id);

            //Note: Joomla category menu item has the ability to set uncategorised item. However, the title is set as "Uncategorised" so just use that instead of having to fall to page title.
            if($title_type == 'custom_title_page')
            {
                $document = Factory::getApplication()->getDocument();
                $title = $document->getTitle();
            }
            else //if($title_type == 'custom_title_category')
            {
                $title = $category->title;
            }
            $this->addOpenGraphTag('title', $title, false);

            if ($desc_type == 'custom_desc_catwords')
                $desc = $this->getFirstCategoryText($category, $desc_length, SC_INTRO_WORDS);
            else if ($desc_type == 'custom_desc_catchars')
                $desc = $this->getFirstCategoryText($category, $desc_length, SC_INTRO_CHARS);
            $this->addOpenGraphTag('description', $desc, false);

            //if ($image_type == 'custom_image_category')
            //{
            $image = $this->getCategoryImage($category->id);
            //}
            if (($image_type == 'custom_image_custom' || $image == '') && $image_path != '')
            {
                $image = $image_path;
            }
            $this->addOpenGraphTag('image', $image, false);
        }
    }

    protected function getArticleTextFromParam($article, $desc_type, $desc_length)
    {
        $desc = '';
        if ($desc_type == 'custom_desc_introwords')
            $desc = $this->getFirstArticleText($article, $desc_length, SC_INTRO_WORDS);
        else if ($desc_type == 'custom_desc_introchars')
            $desc = $this->getFirstArticleText($article, $desc_length, SC_INTRO_CHARS);
        return $desc;
    }

    public function isValidArticle($id)
    {
        list($id, $alias) = array_pad(explode(':', $id, 2), 2, '');
        if (!is_numeric($id))
            return false;

        $query = $this->db->getQuery(true);
        $query->select("*");
        $query->from("#__content");
        $query->where("id=". $query->quote($id));
        $this->db->setQuery($query);

        $article = $this->db->loadObject();
        if(!$article)
            return false;
        else
            return true;
    }

    public function isValidCategory($catid)
    {
        $query = $this->db->getQuery(true);
        $query->select("*");
        $query->from("#__categories");
        $query->where("id=". $query->quote($catid));
        $this->db->setQuery($query);

        $category = $this->db->loadObject();
        if(!$category)
            return false;
        else
            return true;
    }

    /* Images and Descriptions */
    protected function getArticleIntroImage($article)
    {
        $fullImagePath = '';

        $reg = new Registry();
        if (!empty($article->images))
        {
            if(is_array($article->images))
            {
                $fullImagePath = $article->images['image_intro'];
            }
            else
            {
                $images = (array) json_decode($article->images);
                $reg->loadArray($images);
                $fullImagePath = $reg->get('image_intro');
            }
        }
        $fullImagePath = $this->getImageLink($fullImagePath);

        return $fullImagePath;
    }

    protected function getArticleFullImage($article)
    {
        $reg = new Registry();
        if (!empty($article->images))
        {
            if(is_array($article->images))
            {
                $fullImagePath = $article->images['image_fulltext'];
            }
            else
            {
                $images = (array) json_decode($article->images);
                $reg->loadArray($images);
                $fullImagePath = $reg->get('image_fulltext');
            }
        }


        $fullImagePath = $this->getImageLink($fullImagePath);
        return $fullImagePath;
    }

    protected function getImageFromCategory($article)
    {
        $image = NULL;
        $fullImagePath = '';

        if (isset($article->catid))
        {
            $fullImagePath = $this->getCategoryImage($article->catid);
        }
        return $fullImagePath;
    }

    protected function getCategoryImage($catid)
    {
        jimport('joomla.application.categories');
        $content = Categories::getInstance('content');
        $category = $content->get($catid);
        $fullImagePath = '';
        if ($category)
        {
            $image = $category->getParams()->get('image');
            $fullImagePath = $this->getImageLink($image);
        }

        return $fullImagePath;
    }

    protected function getBestImage($article)
    {
        $image = $this->getArticleFullImage($article);
        if ($image == '')
        {
            $image = $this->getArticleIntroImage($article);
        }
        if ($image == '')
        {
            $image = $this->getFirstImage($article);
        }
        if ($image == '')
        {
            $image = $this->getImageFromCategory($article);
        }
        return $image;
    }

    protected function getBestText($article)
    {
        $queryVars['view'] = 'article';
        $queryVars['id'] = $article->id;

        $object = $this->findObjectType($queryVars);
        if($object)
        {
            $desc_type = $object->params->get('custom_desc_type');
            $desc_length = $object->params->get('custom_desc_length');
            return $this->getArticleTextFromParam($article, $desc_type, $desc_length);
        }
        else
            return $this->getFirstArticleText($article, 20, SC_INTRO_WORDS);
    }


    /************* AUTO-POST *******************/

    protected function tryGetArticle($id)
    {
        list($articleId, $alias) = array_pad(explode(':', $id, 2), 2, '');
        $this->db->setQuery("SELECT * FROM #__content WHERE id=" . $articleId);
        $article = $this->db->loadObject();
        return $article;
    }

    static $autopostArticle = null;
    public function onContentAfterSave($context, $article, $isNew)
    {
        if(is_object($article) && ($context == 'com_content.article' || $context == 'com_content.form'))
        {
            $this->tryAutoPublish($article, $article->state);
        }
        else if(is_array($article) && $context == 'com_jreviews.listing')
        {
            if(isset($article['Listing']))
            {
                $article = $this->tryGetArticle($article['Listing']['listing_id']);
                if($article)
                    $this->tryAutoPublish($article, $article->state);
            }
        }
    }

    public function onContentChangeState($context, $pks, $value)
    {
        if($context == 'com_content.article')
        {
            $contentModel = $this->getContentModel('Article');

            foreach($pks as $pk)
            {
                $article = $contentModel->getItem((int)$pk);
                $this->tryAutoPublish($article, $value);
            }
        }
        else if($context == 'com_jreviews.listing')
        {
            foreach($pks as $pk)
            {
                $article = $this->tryGetArticle($pk);
                if($article)
                    $this->tryAutoPublish($article, $value);
            }
        }
    }

    public function getAutopostMessage($objectType, $id)
    {
        $message = $this->getBestText(self::$autopostArticle);
        return $message;
    }

    public function hasAllowedAccessType($channel, $articleId)
    {
        $article = $this->tryGetArticle($articleId);
        return $this->checkAccessType($channel, $article);
    }

    private function tryAutoPublish($article, $value)
    {
        self::$autopostArticle = $article;

        if(!$this->isArticleSpecial($article->access)) //Do not auto-post special/Super User items
        {
            $isPending = $this->isArticlePublishPending($article->publish_up);

            // Get object that $articleId belongs to
            $objectTypes = $this->getObjects('article');
            $ogObjects = $this->getObjectsForArticle($objectTypes, $article->catid);

            if($value == 1)
            {
                $link = 'index.php?option=com_content&view=article&catid='.$article->catid.'&id='.$article->id;
                $this->autopublish($ogObjects, $article->id, $link, $isPending, $article->language);
            }
            else if($isPending)
            {
                $this->removePublish($ogObjects, $article->id);
            }
        }

        self::$autopostArticle = null;
    }

    public function openGraphUpdatePending($articleId, $link, $ext)
    {
        if($ext == $this->supportedComponents[0])
        {
            $contentModel = $this->getContentModel('Article');
            $article = $contentModel->getItem($articleId);
            self::$autopostArticle = $article;

            $isPending = $this->isArticlePublishPending($article->publish_up);

            if(!$isPending)
            {
                // Get object that $articleId belongs to
                $objectTypes = $this->getObjects('article');
                $ogObjects = $this->getObjectsForArticle($objectTypes, $article->catid);

                $this->updatePending($ogObjects, $articleId, $link);
            }

            self::$autopostArticle = null;
        }
    }

    private function getObjectsForArticle($objectTypes, $articleCatId)
    {
        $validObjects = array();

        $this->db->setQuery("SELECT lft, rgt FROM #__categories WHERE id = " . $articleCatId);
        $articleCategory = $this->db->loadObject();

        if ($objectTypes)
        {
            foreach ($objectTypes as $type)
            {
                if($type->params->get('category') == 0 || $type->params->get('category') == $articleCatId)
                {
                    $validObjects[] = $type;
                }
                else //is parent category
                {
                    $this->db->setQuery("SELECT lft, rgt FROM #__categories WHERE id = " . $type->params->get('category'));
                    $result = $this->db->loadObject();

                    if ($result->lft < $articleCategory->lft && $result->rgt >= $articleCategory->rgt)
                    {
                        $validObjects[] = $type;
                    }
                }
            }
        }
        return $validObjects;
    }
}