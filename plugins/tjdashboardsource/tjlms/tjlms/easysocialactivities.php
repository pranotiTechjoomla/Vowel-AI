<?php
/**
 * @package     TJLms
 * @subpackage  com_shika
 *
 * @author      Techjoomla <extensions@techjoomla.com>
 * @copyright   Copyright (C) 2009 - 2019 Techjoomla. All rights reserved.
 * @license     GNU General Public License version 2 or later; see LICENSE.txt
 */

// No direct access
defined('_JEXEC') or die('Restricted access');

use Joomla\CMS\Factory;

$lang = Factory::getLanguage();
$lang->load('plg_tjdashboardsource_tjlms', JPATH_ADMINISTRATOR);

/**
 * TjLms plugin for shika
 *
 * @since  1.3.30
 */

class TjlmsEasysocialActivitiesDatasource
{
	public $dataSourceName = "PLG_TJDASHBOARDSOURCE_TJLMS_ES_ACTIVITIES";

	/**
	 * Function to get data of the whole block
	 *
	 * @return Array data.
	 *
	 * @since 1.0.0
	 */
	public function getData()
	{
		try
		{
			$loggedInUser = Factory::getUser();

			// Get Badges
			$badgesModel = ES::model('Badges');
			$badges      = $badgesModel->getBadges($loggedInUser->id);

			// Generate badges HTML
			$badgeHtml = '';

			if (!empty($badges))
			{
				$badgeHtml .= '<div class="col-xs-4 col-sm-4 pull-right"> <div class=" badges"> <div class="row"> <h6 class="font-bold"> Achieved Badges</h6>';

				foreach ($badges as $badge)
				{
					$badgeHtml .= '
								<style>
					.badges{
					    margin-left: 15px;
						border: 1px solid #e5e5e5;
						border-radius:10px;
						padding: 5px 15px;
                       box-shadow: 0px 1px 1px #dfdfdf;
                      -webkit-transition: all 0.35s ease;
                       transition: all 0.35s ease;
                         background:#f9f9f9;
                       height: 137px;
					}
					   @media (max-width: 812px) {
					   .badges {
					      margin-left:0px;
				       }
						   .mt-minus {
                              margin-top: -5em;
                             }
                            .card-content {
							 margin-top: 12px;
				              }
				      }
					
						.badges h6{
						font-size: 17px;
                       font-weight: 600;
					   margin-top:10px;
                       color: #235057 !important;
					}
                  .img-tooltip 
				  {
                     position: relative;
                    display: inline-block;
					-webkit-transition: all 0.35s ease;
					transition: all 0.35s ease;
					z-index: 1;
                   }

                 .img-tooltip .tooltiptext {
                        visibility: hidden;
                        width:100px;
                        background-color: #433f3f;
                        text-align: center;
                        border-radius: 6px;
                         padding: 5px 5px;
						 font-size:12px;
						 color:#fff;
                        font-weight:bold;
                      /* Position the tooltip */
                      position: absolute;
                     z-index: 1;
					 top: 100%;
					 left: 50%;
					 margin-left: -60px;
                 }

                   .img-tooltip:hover .tooltiptext {
                       visibility: visible;
					   
                      }
					//   .img-tooltip:hover{
					// 	transform: translateY(15%);
					//   }
                  </style>
					<div class="col-xxs-2 col-sm-2 mt-10 mb-15 "><div class="img-tooltip"><img class="media-object" alt="' . $badge->title . '"
					src="' . JUri::root() . $badge->avatar . '">
					<span class="tooltiptext"> ' . $badge->title . '</span>
					</div></div>
					
					';
				}

				$badgeHtml .= '</div></div> </div>';

				$badgeHtml .= '<div class=""></div>';
			}

			// Get Points
			$pointsModel = ES::model('Points');
			$points      = $pointsModel->getPoints($loggedInUser->id);

			// Generate points HTML
			//$pointsHtml = '';

			//if (!empty($points))
			//{
			//	$pointsHtml = '
			//	 <div class="col-sm-9 pl-0 pull-left">
				
				//  <div class="col-sm-4">
				//<div class="col-sm-4 text-center mt-5"><img src="/trialinstance/images/Vector.png"></div><div class="col-sm-8" style="border-left: 2px solid #ccc;"><span class="points"> ' . $points . ' <br></span><span class="count-text">Points</span></div>
				//</div>
				//</div>
				//';
				//$pointsHtml .= '<br>';
			//}

			// Get completed courses
			$db    = Factory::getDBO();
			$query = $db->getQuery(true);

			$query->select('COUNT(ct.id) as total_course, COUNT(IF(ct.status="C", 1, NULL)) as completed_courses');
			$query->from($db->qn('#__tjlms_enrolled_users', 'eu'));
			$query->join('INNER', $db->qn('#__tjlms_courses', 'c') . ' ON (
			' . $db->qn('c.id') . ' = ' . $db->qn('eu.course_id') . ')');
			$query->join('INNER', $db->qn('#__tjlms_course_track', 'ct') . ' ON (
			' . $db->qn('ct.course_id') . ' = ' . $db->qn('eu.course_id') .
			'AND' . $db->qn('ct.user_id') . ' = ' . $db->qn('eu.user_id') . ')');
			$query->where($db->quoteName('ct.user_id') . ' = ' . (int) $loggedInUser->id);
			$query->where($db->quoteName('c.state') . ' = 1');
			$query->where($db->quoteName('eu.state') . ' = 1');
			$db->setQuery($query);
			$courseData = $db->loadAssoc();

			// $query->select('COUNT(ct.id) as total_course, COUNT(IF(ct.status="C", 1, NULL)) as completed_courses');
			// $query->from($db->quoteName('#__tjlms_course_track', 'ct'));
			// $query->where($db->quoteName('ct.user_id') . ' = ' . (int) $loggedInUser->id);
			// $db->setQuery($query);
			// $courseData = $db->loadAssoc();

			// Generate courses HTML
			$coursesHTML = '';

			if (!empty($courseData['total_course']))
			{
				$coursesHTML .= '
					
		<style>
				.card-content {
				  border: 1px solid #e9e9e9;
				  padding: 5px 15px;
				  box-shadow: 0px 1px 1px #dfdfdf;
				  -webkit-transition: all 0.35s ease;
					transition: all 0.35s ease;
					  background:#f9f9f9;
					border-radius: 10px;
					    height: 137px;
			     }
				//  .card-content:hover{
				// 	transform: translateY(15%);
				//    }
				 .card-content h3{
                  font-size:16px;
				  font-weight:600;
				   margin-top: 10px;
				      color: #235057 !important;
				 }
				 .card-count{
					font-size: 2.2rem !important;
					padding-bottom:10px;
				 }
				 span.icon{
					padding: 10px;
					border-radius: 23px;
					color: #fff;
					margin-top: -10px;
				 }
				</style>
				<script>
				// function animateValue(obj, start, end, duration) {
				// 	let startTimestamp = null;
				// 	const step = (timestamp) => {
				// 	  if (!startTimestamp) startTimestamp = timestamp;
				// 	  const progress = Math.min((timestamp - startTimestamp) / duration, 1);
				// 	  obj.innerHTML = Math.floor(progress * (end - start) + start);
				// 	  if (progress < 1) {
				// 		window.requestAnimationFrame(step);
				// 	  }
				// 	};
				// 	window.requestAnimationFrame(step);
				//   }
				 // const obj1 = document.getElementById("totalcourses");
				 // animateValue(obj1, 0, ' . $courseData['total_course'] . ', 5000);
				 // const obj2 = document.getElementById("completedcourses");
				 // animateValue(obj2, 0, ' . $courseData['completed_courses'] . ', 5000);
				 // const obj3 = document.getElementById("points");
				 // animateValue(obj3, 0, '  . $points .   ', 5000);
				  </script>
				  <div class="col-xs-8 col-sm-8 pl-0 pull-left">
				<div class="row ">
				<div class="card card-stats col-xs-4 col-sm-4">
				<div class="card-content">
				<h3 class="card-title">Total Courses</h3>
				<div class="row">
				<div class="col-sm-4 mt-5"><img src="' . JURI::root() . 'images/ic_books.png" style="width: 30px;"></div>
				<div class="col-sm-8 br-left-nunbers"><span id="totalcourses" class="card-count points">' . $courseData['total_course'] . '</span></div>
				</div>
				</div>
				</div>
				<div class="card card-stats col-xs-4 col-sm-4">
				<div class="card-content">
				<h3 class="card-title">Completed Courses</h3>
				<div class="row">
				<div class="col-sm-4 mt-5"><img src="' . JURI::root() . 'images/ic_education.png" style="width: 30px;"></div>
				<div class="col-sm-8 br-left-nunbers"><span id="completedcourses" class="card-count points">' . $courseData['completed_courses'] . '</span></div>
				</div>
				</div>
				</div>
				<div class="card card-stats col-xs-4 col-sm-4">
				<div class="card-content">
				<h3 class="card-title"> Total Points</h3>
				<div class="row">
				<div class="col-sm-4 mt-5"><img src="' . JURI::root() . 'images/ic_achivement.png" style="width: 30px;"></div>
				<div class="col-sm-8 br-left-nunbers"><span id="points" class="card-count points">' . $points . '</span></div>
				</div>
				</div>
				</div> 
				</div>
				</div>
			
			';
			}
		}
		catch (Exception $e)
		{
			throw new Exception($e->getMessage());
		}

		$returnData = $badgeHtml . $pointsHtml . $coursesHTML;
		
		if (empty($badgeHtml) && empty($pointsHtml) && empty($coursesHTML))
		{
			$returnData = '
			<style>
			.panel-body {
              padding: 30px;
              background: #FEF0E7;
              color: #F86612;
              border-radius: 10px;
             font-size: 16px;
             }
			</style>
			
			<span class="font-bold"> Nothing to display yet.. Start your learning journey & we will show you some cool stats here !</span>';
		}
	  elseif( empty($pointsHtml) && empty($coursesHTML))
		{
			$returnData .= '
			<style>
			.empty-stats{
              padding: 30px;
              background: #FEF0E7;
              color: #F86612;
              border-radius: 10px;
             font-size: 16px;
             }
		   </style>
			
			<div class="col-xs-8 col-sm-8 empty-stats"><span class="font-bold"> Nothing to display yet.. Start your learning journey & we will show you some cool stats here !</span></div>';
		}
		elseif(empty($badgeHtml))
		{
			$returnData .= ' 
			<style>
			     .badges{
					    margin-left: 15px;
						border: 1px solid #e5e5e5;
						border-radius:10px;
						padding: 5px 15px;
                       box-shadow: 0px 1px 1px #dfdfdf;
                      -webkit-transition: all 0.35s ease;
                       transition: all 0.35s ease;
                          background: #FEF0E7;
                       height: 137px;

					}
						.badges h6{
						font-size: 17px;
						margin-top:7px;
                       font-weight: 600;
                       color: #235057 !important;
					}
					   .badges span{
					    color: #F86612;
						   font-weight:600;
		             }
			</style>
			<div class="col-xs-4 col-sm-4 pr-0 pull-right"> <div class=" badges "><h6 class="font-bold">Achieved Badges </h6> <span class=""> Nothing to display yet.. Start your learning journey to unlock exciting badges!</span></div></div>';
		
		}

		return $returnData;
	}

	/**
	 * Get Data for Tabulator Table
	 *
	 * @return string dataArray
	 *
	 * @since   1.0
	 * */
	public function getDataCountboxTjdashcount()
	{
		$items = [];
		$items['data'] = ['count' => $this->getData()];

		return json_encode($items);
	}

	/**
	 * Get supported Renderers List
	 *
	 * @return array supported renderers for this data source
	 *
	 * @since   1.0
	 * */
	public function getSupportedRenderers()
	{
		return array(
			'countbox.tjdashcount' => "PLG_TJDASHBOARDRENDERER_COUNTBOX"
		);
	}
}

