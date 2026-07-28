<?php
defined('_JEXEC') or die;
?>
<div class="journey-manager" data-token-name="<?php echo htmlspecialchars($tokenName, ENT_QUOTES, 'UTF-8'); ?>">
    <div id="journey-manager-notice" class="journey-manager-notice" aria-live="polite"></div>

    <div class="jm-header">
        <div>
            <h1 class="jm-header-title">Journey Manager</h1>
            <p class="jm-header-sub">Create, manage and assign learning journeys to your users</p>
        </div>
        <button type="button" class="btn button-new" id="open-create-journey-btn">
            <span class="jm-btn-plus">+</span> Create New Journey
        </button>
    </div>

    <!-- Create / Edit Journey Modal -->
    <div class="modal fade jm-modal" id="createJourneyModal" tabindex="-1" role="dialog" aria-labelledby="createJourneyLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content journey-manager">
                <div class="modal-header text-white fixed-modal-header">
                    <h2 class="modal-title" id="createJourneyLabel">Create New Journey</h2>
                   <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>

                <div class="modal-body">
                    <div id="createJourneyNotice" class="jm-modal-notice" role="alert" aria-live="polite" style="display:none;"></div>
                    <form method="post" id="journey-form">
                        <div class="row-fluid journey-modal-top-fields">
                            <div class="span6">
                                <div class="form-group">
                                    <label for="title"><strong>Title: <span class="jm-required" aria-label="required">*</span></strong></label>
                                    <input type="text" id="title" name="title" class="form-control" placeholder="Enter a unique and descriptive title" required>
                                </div>
                                <div class="form-group">
                                    <label for="description"><strong>Description: <span class="jm-required" aria-label="required">*</span></strong></label>
                                    <textarea id="description" name="description" class="form-control journey-field-description" placeholder="Provide a detailed description of this journey" required></textarea>
                                </div>
                            </div>
                            <div class="span6">
                                <div class="form-group journey-usergroups-section">
									<label class="form-label journey-usergroups-section-label"><strong>Assign User Groups:</strong></label>
                                    <p class="help-block journey-usergroups-help">Optional. Users in these groups can be targeted for this journey.</p>
                                    <div class="journey-usergroups-card">
                                        <div class="journey-usergroups-toolbar">
                                            <label class="sr-only" for="journey_usergroups_filter">Search user groups</label>
                                            <input type="text" id="journey_usergroups_filter" class="form-control input-sm journey-usergroups-search mb-0" placeholder="Search groups...">
                                        </div>
                                        <div id="journey_usergroups_list" class="journey-usergroups-checklist">
                                            <?php foreach ($userGroups as $group): ?>
                                                <label class="journey-usergroups-item">
                                                    <input class="journey-usergroups-cb" type="checkbox" value="<?php echo (int) $group['id']; ?>">
                                                    <span class="journey-usergroups-item-text"><?php echo htmlspecialchars($group['title']); ?></span>
                                                </label>
                                            <?php endforeach; ?>
                                        </div>
                                        <div class="journey-usergroups-card-footer">
                                            <span id="journey_usergroups_count">No groups selected</span>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="form-group mt-3">
                            <label class="form-label"><strong>Select Courses: <span class="jm-required" aria-label="required">*</span></strong></label>
                            <p class="jm-min-courses-hint">Minimum 2 courses required.</p>
                            <div class="dual-list-container">
                                <div class="span6 dual-list">
                                    <h4>Available Courses</h4>
                                    <input type="text" id="course-search" placeholder="Search courses by name..." class="form-control mb-2">
                                    <div id="course-list" class="course-list">
                                        <?php foreach ($availableCourses as $course): ?>
                                            <div class="course" data-id="<?php echo (int) $course['id']; ?>">
                                                <span><?php echo htmlspecialchars($course['title']); ?></span>
                                                <button type="button" class="add-course">+ Add</button>
                                            </div>
                                        <?php endforeach; ?>
                                    </div>
                                </div>

                                <div class="span6 dual-list">
                                    <h4>Selected Courses</h4>
                                    <div id="selected-courses"></div>
                                    <input type="hidden" name="courses" id="courses">
                                    <input type="hidden" name="journey_id" id="journey_id">
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                <div class="modal-footer fixed-modal-footer">
                    <div class="form-group mt-3">
                        <button type="submit" name="submit_button" id="submit-btn" form="journey-form" class="btn pull-right">Save Journey</button>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Journeys Table -->
    <div id="existing-journeys" class="table-responsive">
        <table class="journey-table">
            <thead>
                <tr>
                    <th>Journey Title</th>
                    <th>Description</th>
                    <th>User Groups</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($existingJourneys as $journey): ?>
                    <?php
                    $courses = json_decode($journey['courses'], true);
                    if (!is_array($courses))
                    {
                        $courses = array();
                    }

                    $groupIds = json_decode($journey['journey_groups'], true);
                    if (!is_array($groupIds))
                    {
                        $groupIds = array();
                    }

                    $groupNames = array();
                    $groupIdSet = array_fill_keys(array_map('intval', $groupIds), true);

                    foreach ($userGroups as $group)
                    {
                        $gid = (int) $group['id'];
                        if (isset($groupIdSet[$gid]))
                        {
                            $groupNames[] = $group['title'];
                        }
                    }
                    ?>
                    <?php $courseCount = count($courses); ?>
                    <tr class="journey-row">
                        <td class="jm-title-cell">
                            <span class="jm-journey-title"><?php echo htmlspecialchars($journey['title']); ?></span>
                            <span class="jm-course-count-badge"><?php echo $courseCount === 1 ? '1 course' : $courseCount . ' courses'; ?></span>
                        </td>
                        <td class="jm-description-cell"><span class="jm-description-text"><?php echo htmlspecialchars($journey['description']); ?></span></td>
                        <td class="journey-groups-cell">
                            <?php if (!empty($groupNames)): ?>
                                <div class="jm-group-badges">
                                    <?php foreach ($groupNames as $gname): ?>
                                        <span class="jm-group-badge"><?php echo htmlspecialchars($gname); ?></span>
                                    <?php endforeach; ?>
                                </div>
                            <?php else: ?>
                                <span class="jm-empty-cell">—</span>
                            <?php endif; ?>
                        </td>
                        <td class="journey-actions-cell">
                            <div class="journey-row-actions" role="group" aria-label="Journey actions">
                                <button type="button" class="btn btn-sm btn-success view-courses journey-action-btn" title="Show or hide courses in this journey"><span>Courses</span></button>
                                <button type="button" class="btn btn-sm btn-warning edit-journey journey-action-btn" data-journey-id="<?php echo (int) $journey['id']; ?>" title="Edit journey"><span>Edit</span></button>
                                <button type="button" class="btn btn-sm btn-info view-assigned-users-btn journey-action-btn" data-journey-id="<?php echo (int) $journey['id']; ?>" data-journey-title="<?php echo htmlspecialchars($journey['title']); ?>" title="Users assigned to this journey"><span>Assigned</span></button>
                                <button type="button" class="btn btn-sm btn-primary assign-journey-btn journey-action-btn" data-journey-id="<?php echo (int) $journey['id']; ?>" data-journey-title="<?php echo htmlspecialchars($journey['title']); ?>" title="Assign users to this journey"><span>Assign</span></button>
                                <button type="button" class="btn btn-sm btn-danger delete-journey-btn journey-action-btn" data-journey-id="<?php echo (int) $journey['id']; ?>" data-journey-title="<?php echo htmlspecialchars($journey['title']); ?>" title="Delete this journey"><span>Delete</span></button>
                            </div>
                            <div class="courses-list">
                                <ul>
                                    <?php foreach ($courses as $course): ?>
                                        <li class="course" data-id="<?php echo htmlspecialchars(isset($course['id']) ? $course['id'] : ''); ?>">
                                            <?php echo htmlspecialchars(isset($course['name']) ? $course['name'] : ''); ?>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                            <input type="hidden" name="journey_id" value="<?php echo (int) $journey['id']; ?>">
                            <input type="hidden" class="journey-groups-json" value="<?php echo htmlspecialchars(json_encode(array_values(array_map('intval', $groupIds))), ENT_QUOTES, 'UTF-8'); ?>">
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- View Courses Modal -->
    <div class="modal fade jm-modal" id="courseModal" tabindex="-1" role="dialog" aria-labelledby="courseModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <div class="modal-header text-white fixed-modal-header">
                    <h2 class="modal-title" id="courseModalLabel">Courses in Journey</h2>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <ul id="modal-course-list" class="modal-course-list"></ul>
                </div>
            </div>
        </div>
    </div>

    <!-- View Assigned Users Modal -->
    <div class="modal fade journey-modal-slick jm-modal" id="viewAssignedUsersModal" tabindex="-1" role="dialog" aria-labelledby="viewAssignedUsersLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content view-assigned-modal-content journey-manager">
                <div class="modal-header view-assigned-modal-header fixed-modal-header">
					<h2 class="modal-title" id="viewAssignedUsersLabel">Assigned Users : <label id="view_assigned_journey_name" class="view-assigned-journey-name"></label></h2>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body view-assigned-modal-body">
                    <input type="hidden" id="view_assigned_journey_id">
                    <div id="viewAssignedNotice" class="jm-modal-notice" role="alert" aria-live="polite" style="display:none;"></div>
                    <div class="view-assigned-search-wrap">
                        <label class="sr-only" for="view_assigned_user_search">Search assigned users</label>
                        <input type="text" id="view_assigned_user_search" class="form-control view-assigned-search-input" placeholder="Search assigned users by name..." autocomplete="off">
                    </div>
                    <div class="view-assigned-list-wrap">
                        <div id="view-assigned-users-list" class="assigned-users-list assigned-users-list-slick">
                            <p class="assigned-users-empty text-muted">Loading...</p>
                        </div>
                        <p id="view-assigned-no-results" class="view-assigned-no-results text-muted" style="display:none;">No users match your search.</p>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Assign Journey Modal -->
    <div class="modal fade jm-modal" id="assignJourneyModal" tabindex="-1" role="dialog" aria-labelledby="assignJourneyLabel" aria-hidden="true">
        <div class="modal-dialog modal-lg">
            <div class="modal-content journey-manager">
                <div class="modal-header text-white fixed-modal-header">
					<h2 class="modal-title" id="assignJourneyLabel">Assign Journey to Users : <label id="assign_journey_name" class="view-assigned-journey-name"></label></h2>
                    <button type="button" class="close" data-bs-dismiss="modal" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                </div>
                <div class="modal-body">
                    <div id="assignJourneyNotice" class="jm-modal-notice" role="alert" aria-live="polite" style="display:none;"></div>
                    <div id="assign-pre-assigned-note" class="jm-pre-assigned-note" style="display:none;"></div>
                    <form id="assign-journey-form">
                        <input type="hidden" name="journey_id" id="assign_journey_id">
                        <div class="form-group assign-group-filter-wrap">
                            <label class="form-label"><strong>Filter by User Group:</strong></label>
                            <div class="assign-group-filter-row">
                                <select id="assign_group_filter" class="form-control input-sm assign-group-filter-select">
                                    <option value="">— Show All Users —</option>
                                    <?php foreach ($userGroups as $group): ?>
                                        <option value="<?php echo (int) $group['id']; ?>" data-parent="<?php echo (int) $group['parent_id']; ?>">
                                            <?php echo htmlspecialchars($group['title']); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="button" id="assign-select-group-btn" class="btn btn-sm assign-select-group-btn" disabled>
                                    Select All in Group
                                </button>
                            </div>
                        </div>
                        <div class="form-group mb-3">
                            <label for="user_search" class="form-label"><strong>Search Users:</strong></label>
                            <input type="text" id="user_search" class="form-control" placeholder="Search users by name...">
                        </div>
                        <div class="form-group">
                            <label class="form-label"><strong>Select Users <span class="jm-hint-text">(Click to select or deselect)</span>:</strong></label>
                            <div class="dual-list-container">
                                <div class="dual-list" id="all-users">
                                    <h4>All Users</h4>
                                    <ul>
                                        <?php foreach ($users as $user): ?>
                                            <li data-id="<?php echo (int) $user->id; ?>"
                                                data-name="<?php echo htmlspecialchars($user->name); ?>"
                                                data-groups="<?php echo htmlspecialchars(implode(',', array_map('intval', $user->groups))); ?>">
                                                <?php echo htmlspecialchars($user->name); ?>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </div>
                                <div class="dual-list" id="selected-users">
                                    <h4>Selected Users</h4>
                                    <ul></ul>
                                </div>
                            </div>
                            <input type="hidden" name="user_ids[]" id="selected-user-ids" required>
                        </div>
                    </form>
                </div>
                <div class="modal-footer fixed-modal-footer">
                    <button type="submit" id="assign-journey-submit-btn" form="assign-journey-form" class="btn btn-primary">Assign Journey</button>
                </div>
            </div>
        </div>
    </div>
</div>
