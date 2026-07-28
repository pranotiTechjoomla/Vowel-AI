/* global journeyModalShow, journeyModalHide */
(function () {
  'use strict';

  window.journeyModalShow = function (id) {
    var el = document.getElementById(id);
    if (!el) { return; }

    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(el).show();
      return;
    }

    // Fallback when Bootstrap JS is not available
    el.style.display = 'block';
    el.classList.add('show');
    el.setAttribute('aria-hidden', 'false');
    el.removeAttribute('inert');
  };

  window.journeyModalHide = function (id) {
    var el = document.getElementById(id);
    if (!el) { return; }

    if (el.contains(document.activeElement) && document.activeElement && typeof document.activeElement.blur === 'function') {
      document.activeElement.blur();
    }

    if (window.bootstrap && window.bootstrap.Modal) {
      window.bootstrap.Modal.getOrCreateInstance(el).hide();
      return;
    }

    // Fallback when Bootstrap JS is not available
    el.style.display = 'none';
    el.classList.remove('show');
    el.setAttribute('aria-hidden', 'true');
  };

  // ── Utility helpers ──────────────────────────────────────────────────────

  function escapeHtml(str) {
    if (!str) { return ''; }
    var div = document.createElement('div');
    div.textContent = str;
    return div.innerHTML;
  }

  function getAjaxPayload(data) {
    if (data && data.data && data.data.data) { return data.data.data; }
    if (data && data.data) { return data.data; }
    return data || {};
  }

  function buildAjaxUrl(method, tokenName, isGet) {
    var base = 'index.php?option=com_ajax&module=journey_manager&format=json';
    if (method)     { base += '&method='    + encodeURIComponent(method); }
    if (tokenName)  { base += '&' + encodeURIComponent(tokenName) + '=1'; }
    return base + (isGet ? '' : '');
  }

  // ── Toast notification system ────────────────────────────────────────────

  var _toastContainer = null;

  function getToastContainer() {
    if (!_toastContainer) {
      _toastContainer = document.createElement('div');
      _toastContainer.className = 'journey-toast-container';
      document.body.appendChild(_toastContainer);
    }
    return _toastContainer;
  }

  function dismissToast(toast) {
    if (!toast || !toast.parentNode) { return; }
    toast.style.opacity   = '0';
    toast.style.transform = 'translateX(60px)';
    setTimeout(function () {
      if (toast.parentNode) { toast.parentNode.removeChild(toast); }
    }, 300);
  }

  function showNotice(message, type) {
    var container = getToastContainer();
    var toast     = document.createElement('div');
    toast.className = 'journey-toast journey-toast-' + (type || 'info');

    var msgEl = document.createElement('span');
    msgEl.className   = 'journey-toast-msg';
    msgEl.textContent = message || '';

    var closeEl = document.createElement('button');
    closeEl.type      = 'button';
    closeEl.className = 'journey-toast-close';
    closeEl.innerHTML = '&times;';
    closeEl.addEventListener('click', function () { dismissToast(toast); });

    toast.appendChild(msgEl);
    toast.appendChild(closeEl);
    container.appendChild(toast);

    setTimeout(function () { dismissToast(toast); }, 4500);
  }

  function clearNotice() { /* toasts auto-dismiss; kept for compatibility */ }

  // ── Inline modal notice (shown inside the modal, not behind it) ──────────

  function showModalNotice(noticeEl, message, type, autoDismissMs) {
    if (!noticeEl) { return; }
    noticeEl.className  = 'jm-modal-notice jm-modal-notice-' + (type || 'info');
    noticeEl.textContent = message || '';
    noticeEl.style.display = 'block';
    if (autoDismissMs) {
      var el = noticeEl;
      setTimeout(function () { clearModalNotice(el); }, autoDismissMs);
    }
  }

  function clearModalNotice(noticeEl) {
    if (!noticeEl) { return; }
    noticeEl.style.display  = 'none';
    noticeEl.textContent    = '';
    noticeEl.className      = 'jm-modal-notice';
  }

  // ── Modal helpers ────────────────────────────────────────────────────────

  function cleanupModalArtifacts() {
    var openModal = document.querySelector('.jm-modal.show, .jm-modal.in');
    if (openModal) { return; }
    Array.prototype.forEach.call(document.querySelectorAll('.modal-backdrop'), function (el) {
      el.parentNode && el.parentNode.removeChild(el);
    });
    document.body.classList.remove('modal-open');
    document.body.style.removeProperty('padding-right');
  }

  function moveJourneyModalsToBody() {
    ['createJourneyModal', 'courseModal', 'viewAssignedUsersModal', 'assignJourneyModal'].forEach(function (id) {
      var m = document.getElementById(id);
      if (m && m.parentNode !== document.body) { document.body.appendChild(m); }
    });
  }

  // ── Row builder ──────────────────────────────────────────────────────────

  function upsertJourneyRow(journey, existingJourneysEl) {
    if (!existingJourneysEl || !journey || !journey.id) { return; }

    var tbody = existingJourneysEl.querySelector('tbody');
    if (!tbody) { return; }

    var existing = tbody.querySelector('tr.journey-row input[name="journey_id"][value="' + journey.id + '"]');
    var tr       = existing ? existing.closest('tr.journey-row') : null;

    var courses   = journey.courses || [];
    var groups    = journey.journey_groups || [];
    var groupIds  = journey.journey_group_ids || [];

    if (!tr) {
      tr = document.createElement('tr');
      tr.className = 'journey-row';
      tbody.prepend(tr);
    }

    var courseCount  = courses.length;
    var countLabel   = courseCount === 1 ? '1 course' : courseCount + ' courses';
    var coursesItems = courses.map(function (c) {
      return '<li class="course" data-id="' + escapeHtml(String(c.id || '')) + '">' + escapeHtml(String(c.name || '')) + '</li>';
    }).join('');
    var groupBadges = groups.length
      ? '<div class="jm-group-badges">' + groups.map(function (g) {
          return '<span class="jm-group-badge">' + escapeHtml(String(g)) + '</span>';
        }).join('') + '</div>'
      : '<span class="jm-empty-cell">—</span>';
    var jid    = escapeHtml(String(journey.id));
    var jtitle = escapeHtml(String(journey.title || ''));

    tr.innerHTML =
      '<td class="jm-title-cell">' +
        '<span class="jm-journey-title">' + jtitle + '</span>' +
        '<span class="jm-course-count-badge">' + escapeHtml(countLabel) + '</span>' +
      '</td>' +
      '<td class="jm-description-cell"><span class="jm-description-text">' + escapeHtml(journey.description || '') + '</span></td>' +
      '<td class="journey-groups-cell">' + groupBadges + '</td>' +
      '<td class="journey-actions-cell">' +
        '<div class="journey-row-actions" role="group" aria-label="Journey actions">' +
          '<button type="button" class="btn btn-sm btn-success view-courses journey-action-btn" title="Show or hide courses"><span>Courses</span></button>' +
          '<button type="button" class="btn btn-sm btn-warning edit-journey journey-action-btn" data-journey-id="' + jid + '" title="Edit journey"><span>Edit</span></button>' +
          '<button type="button" class="btn btn-sm btn-info view-assigned-users-btn journey-action-btn" data-journey-id="' + jid + '" data-journey-title="' + jtitle + '" title="View assigned users"><span>Assigned</span></button>' +
          '<button type="button" class="btn btn-sm btn-primary assign-journey-btn journey-action-btn" data-journey-id="' + jid + '" data-journey-title="' + jtitle + '" title="Assign users"><span>Assign</span></button>' +
          '<button type="button" class="btn btn-sm btn-danger delete-journey-btn journey-action-btn" data-journey-id="' + jid + '" data-journey-title="' + jtitle + '" title="Delete journey"><span>Delete</span></button>' +
        '</div>' +
        '<div class="courses-list"><ul>' + coursesItems + '</ul></div>' +
        '<input type="hidden" name="journey_id" value="' + jid + '">' +
        '<input type="hidden" class="journey-groups-json" value="' + escapeHtml(JSON.stringify(groupIds)) + '">' +
      '</td>';
  }

  // ── DOMContentLoaded ──────────────────────────────────────────────────────

  function initJourneyManager() {
    var container = document.querySelector('.journey-manager');
    if (!container) { return; }

    moveJourneyModalsToBody();

    // Close buttons — Bootstrap 5 handles data-bs-dismiss natively; this is a JS fallback
    document.addEventListener('click', function (event) {
      var closeBtn = event.target.closest && event.target.closest('.jm-modal .close[data-bs-dismiss="modal"]');
      if (!closeBtn) { return; }
      var modalEl = closeBtn.closest('.jm-modal');
      if (modalEl && modalEl.id) {
        event.preventDefault();
        if (typeof closeBtn.blur === 'function') { closeBtn.blur(); }
        window.journeyModalHide(modalEl.id);
      }
    });

    document.addEventListener('hidden.bs.modal', function () { cleanupModalArtifacts(); });

    // ── Element references ────────────────────────────────────────────────

    var tokenName            = container.getAttribute('data-token-name') || '';
    var form                 = document.getElementById('journey-form');
    var courseList           = document.getElementById('course-list');
    var selectedCourses      = document.getElementById('selected-courses');
    var coursesInput         = document.getElementById('courses');
    var courseSearch         = document.getElementById('course-search');
    var existingJourneysEl   = document.getElementById('existing-journeys');
    var courseModal          = document.getElementById('courseModal');
    var modalCourseList      = document.getElementById('modal-course-list');
    var courseModalLabel     = document.getElementById('courseModalLabel');
    var journeyGroupsList    = document.getElementById('journey_usergroups_list');
    var journeyGroupsFilter  = document.getElementById('journey_usergroups_filter');

    var assignJourneyModal   = document.getElementById('assignJourneyModal');
    var assignJourneyForm    = document.getElementById('assign-journey-form');
    var allUsersList         = document.querySelector('#all-users ul');
    var selectedUsersList    = document.querySelector('#selected-users ul');
    var selectedUserIdsInput = document.getElementById('selected-user-ids');
    var userSearch           = document.getElementById('user_search');
    var assignJourneyName    = document.getElementById('assign_journey_name');
    var assignJourneyId      = document.getElementById('assign_journey_id');
    var assignGroupFilter    = document.getElementById('assign_group_filter');
    var assignSelectGroupBtn = document.getElementById('assign-select-group-btn');

    var viewAssignedUsersModal  = document.getElementById('viewAssignedUsersModal');
    var viewAssignedUsersList   = document.getElementById('view-assigned-users-list');
    var viewAssignedJourneyId   = document.getElementById('view_assigned_journey_id');
    var viewAssignedJourneyName = document.getElementById('view_assigned_journey_name');

    // ── Inline notice elements (one per modal) ────────────────────────────
    var createJourneyNotice  = document.getElementById('createJourneyNotice');
    var assignJourneyNotice  = document.getElementById('assignJourneyNotice');
    var viewAssignedNotice   = document.getElementById('viewAssignedNotice');

    // ── User group helpers (create journey) ──────────────────────────────

    function updateJourneyGroupsCount() {
      var countEl = document.getElementById('journey_usergroups_count');
      if (!countEl || !journeyGroupsList) { return; }
      var n = journeyGroupsList.querySelectorAll('.journey-usergroups-cb:checked').length;
      if (n === 0)      { countEl.textContent = 'No groups selected'; }
      else if (n === 1) { countEl.textContent = '1 group selected'; }
      else              { countEl.textContent = n + ' groups selected'; }
    }

    function getSelectedJourneyGroupIds() {
      if (!journeyGroupsList) { return []; }
      return Array.prototype.slice.call(
        journeyGroupsList.querySelectorAll('.journey-usergroups-cb:checked')
      ).map(function (cb) { return parseInt(cb.value, 10); }).filter(function (id) { return id > 0; });
    }

    function clearJourneyGroupSelection() {
      if (!journeyGroupsList) { return; }
      Array.prototype.forEach.call(journeyGroupsList.querySelectorAll('.journey-usergroups-cb'), function (cb) { cb.checked = false; });
      Array.prototype.forEach.call(journeyGroupsList.querySelectorAll('.journey-usergroups-item'), function (row) { row.style.display = ''; });
      if (journeyGroupsFilter) { journeyGroupsFilter.value = ''; }
      updateJourneyGroupsCount();
    }

    function applyJourneyGroupSelection(ids) {
      if (!journeyGroupsList) { return; }
      var idSet = {};
      (ids || []).forEach(function (id) { idSet[parseInt(id, 10)] = true; });
      Array.prototype.forEach.call(journeyGroupsList.querySelectorAll('.journey-usergroups-cb'), function (cb) {
        cb.checked = !!idSet[parseInt(cb.value, 10)];
      });
      Array.prototype.forEach.call(journeyGroupsList.querySelectorAll('.journey-usergroups-item'), function (row) { row.style.display = ''; });
      if (journeyGroupsFilter) { journeyGroupsFilter.value = ''; }
      updateJourneyGroupsCount();
    }

    if (journeyGroupsList) {
      journeyGroupsList.addEventListener('change', function (event) {
        if (event.target.classList.contains('journey-usergroups-cb')) { updateJourneyGroupsCount(); }
      });
    }

    if (journeyGroupsFilter && journeyGroupsList) {
      journeyGroupsFilter.addEventListener('input', function () {
        var q = journeyGroupsFilter.value.toLowerCase().trim();
        Array.prototype.forEach.call(journeyGroupsList.querySelectorAll('.journey-usergroups-item'), function (row) {
          var textEl = row.querySelector('.journey-usergroups-item-text');
          var text   = (textEl ? textEl.textContent : row.textContent || '').toLowerCase();
          row.style.display = !q || text.indexOf(q) !== -1 ? '' : 'none';
        });
      });
    }

    updateJourneyGroupsCount();

    // ── Create Journey modal: open + reset ───────────────────────────────

    function resetCreateModal() {
      if (form) { form.reset(); }
      if (form && form.journey_id) { form.journey_id.value = ''; }
      if (selectedCourses) { selectedCourses.innerHTML = ''; }
      updateCoursesInput();
      clearJourneyGroupSelection();
      clearModalNotice(createJourneyNotice);
      var label = document.getElementById('createJourneyLabel');
      if (label) { label.textContent = 'Create New Journey'; }
      var submitBtn = document.getElementById('submit-btn');
      if (submitBtn) { submitBtn.textContent = 'Save Journey'; submitBtn.disabled = false; }
    }

    // "Create New Journey" button opens modal after a full reset
    var createBtn = document.getElementById('open-create-journey-btn');
    if (createBtn) {
      createBtn.addEventListener('click', function () {
        resetCreateModal();
        if (typeof window.journeyModalShow === 'function') { window.journeyModalShow('createJourneyModal'); }
      });
    }

    // Reset form whenever the Create/Edit modal closes so next open is always clean
    var createModal = document.getElementById('createJourneyModal');
    if (createModal) {
      // Bootstrap 3
      createModal.addEventListener('hidden.bs.modal', resetCreateModal);
      // Bootstrap 2 / jQuery
      if (window.jQuery) {
        window.jQuery(createModal).on('hidden', function () { resetCreateModal(); });
      }
    }

    // ── Assign modal: group hierarchy helpers ────────────────────────────

    function buildGroupChildrenMap() {
      if (!assignGroupFilter) { return {}; }
      var map = {};
      Array.prototype.forEach.call(assignGroupFilter.options, function (opt) {
        if (!opt.value) { return; }
        var id       = parseInt(opt.value, 10);
        var parentId = parseInt(opt.getAttribute('data-parent') || '0', 10);
        if (!map[id]) { map[id] = []; }
        if (parentId) {
          if (!map[parentId]) { map[parentId] = []; }
          map[parentId].push(id);
        }
      });
      return map;
    }

    function getGroupAndDescendants(groupId, childrenMap) {
      var result = [];
      var queue  = [groupId];
      while (queue.length) {
        var curr = queue.shift();
        result.push(curr);
        (childrenMap[curr] || []).forEach(function (child) { queue.push(child); });
      }
      return result;
    }

    function applyAssignUserFilters() {
      if (!allUsersList || !selectedUsersList) { return; }

      var q       = (userSearch ? userSearch.value : '').toLowerCase();
      var groupId = assignGroupFilter ? parseInt(assignGroupFilter.value, 10) : 0;

      var validGroupSet = {};
      if (groupId) {
        var childrenMap = buildGroupChildrenMap();
        getGroupAndDescendants(groupId, childrenMap).forEach(function (id) { validGroupSet[id] = true; });
      }

      Array.prototype.forEach.call(allUsersList.querySelectorAll('li'), function (li) {
        // Always keep already-assigned users hidden
        if (li.getAttribute('data-pre-assigned') === '1') {
          li.style.display = 'none';
          return;
        }
        var nameMatch = !q || (li.getAttribute('data-name') || '').toLowerCase().indexOf(q) !== -1;
        var groupMatch = !groupId || (function () {
          var ugs = (li.getAttribute('data-groups') || '').split(',').filter(Boolean).map(Number);
          return ugs.some(function (gid) { return validGroupSet[gid]; });
        }());
        li.style.display = (nameMatch && groupMatch) ? '' : 'none';
      });

      // Selected users: filter by name only, never by group
      Array.prototype.forEach.call(selectedUsersList.querySelectorAll('li'), function (li) {
        var nameMatch = !q || (li.getAttribute('data-name') || '').toLowerCase().indexOf(q) !== -1;
        li.style.display = nameMatch ? '' : 'none';
      });
    }

    function updateSelectedUserIds() {
      if (!selectedUserIdsInput || !selectedUsersList) { return; }
      var ids = Array.prototype.slice.call(selectedUsersList.querySelectorAll('li')).map(function (li) {
        return li.dataset.id;
      });
      selectedUserIdsInput.value = ids.join(',');
    }

    // Tracks user IDs already assigned to the current journey (hidden from All Users list)
    var _preAssignedIds = {};

    function hidePreAssignedUsers() {
      if (!allUsersList) { return; }
      var count = 0;
      Array.prototype.forEach.call(allUsersList.querySelectorAll('li'), function (li) {
        if (_preAssignedIds[String(li.getAttribute('data-id'))]) {
          li.setAttribute('data-pre-assigned', '1');
          li.style.display = 'none';
          count++;
        }
      });
      var noteEl = document.getElementById('assign-pre-assigned-note');
      if (noteEl) {
        if (count > 0) {
          noteEl.textContent = count + ' user' + (count === 1 ? '' : 's') + ' already assigned to this journey ' + (count === 1 ? 'is' : 'are') + ' not shown.';
          noteEl.style.display = 'block';
        } else {
          noteEl.style.display = 'none';
        }
      }
    }

    function restorePreAssignedUsers() {
      if (allUsersList) {
        Array.prototype.forEach.call(allUsersList.querySelectorAll('li[data-pre-assigned="1"]'), function (li) {
          li.removeAttribute('data-pre-assigned');
          li.style.display = '';
        });
      }
      _preAssignedIds = {};
      var noteEl = document.getElementById('assign-pre-assigned-note');
      if (noteEl) { noteEl.style.display = 'none'; }
    }

    function resetAssignModal() {
      // Restore any pre-assigned-hidden users first
      restorePreAssignedUsers();
      // Move any selected users back to all-users
      if (allUsersList && selectedUsersList) {
        Array.prototype.forEach.call(selectedUsersList.querySelectorAll('li'), function (u) {
          u.style.display = '';
          allUsersList.appendChild(u);
        });
      }
      updateSelectedUserIds();
      if (assignGroupFilter)     { assignGroupFilter.value = ''; }
      if (assignSelectGroupBtn)  { assignSelectGroupBtn.disabled = true; }
      if (userSearch)            { userSearch.value = ''; }
      applyAssignUserFilters();
      clearModalNotice(assignJourneyNotice);
    }

    // ── Group filter & "Select All in Group" ─────────────────────────────

    if (assignGroupFilter) {
      assignGroupFilter.addEventListener('change', function () {
        if (assignSelectGroupBtn) { assignSelectGroupBtn.disabled = !this.value; }
        applyAssignUserFilters();
      });
    }

    if (assignSelectGroupBtn && assignGroupFilter && allUsersList && selectedUsersList) {
      assignSelectGroupBtn.addEventListener('click', function () {
        var groupId = parseInt(assignGroupFilter.value, 10);
        if (!groupId) { return; }

        var childrenMap   = buildGroupChildrenMap();
        var validIds      = getGroupAndDescendants(groupId, childrenMap);
        var validGroupSet = {};
        validIds.forEach(function (id) { validGroupSet[id] = true; });

        var toMove = Array.prototype.slice.call(allUsersList.querySelectorAll('li')).filter(function (li) {
          var ugs = (li.getAttribute('data-groups') || '').split(',').filter(Boolean).map(Number);
          return ugs.some(function (gid) { return validGroupSet[gid]; });
        });

        toMove.forEach(function (li) {
          allUsersList.removeChild(li);
          li.style.display = '';
          selectedUsersList.appendChild(li);
        });

        updateSelectedUserIds();
        applyAssignUserFilters();
      });
    }

    // ── Course helpers ────────────────────────────────────────────────────

    function updateCoursesInput() {
      if (!selectedCourses || !coursesInput) { return; }
      var courses = Array.prototype.slice.call(selectedCourses.children).map(function (course) {
        var span = course.querySelector('span');
        return { id: course.dataset.id, name: span ? span.textContent : '' };
      });
      coursesInput.value = JSON.stringify(courses);
    }

    function getSelectedCourses() {
      if (!selectedCourses) { return []; }
      return Array.prototype.slice.call(selectedCourses.children).map(function (course) {
        var span = course.querySelector('span');
        return { id: course.dataset.id, name: span ? span.textContent : '' };
      });
    }

    if (courseSearch && courseList) {
      courseSearch.addEventListener('input', function (e) {
        var q = e.target.value.toLowerCase();
        Array.prototype.forEach.call(courseList.querySelectorAll('.course'), function (course) {
          var span = course.querySelector('span');
          var name = span ? span.textContent.toLowerCase() : '';
          course.style.display = name.indexOf(q) !== -1 ? 'flex' : 'none';
        });
      });
    }

    if (courseList && selectedCourses) {
      courseList.addEventListener('click', function (event) {
        if (!event.target.classList.contains('add-course')) { return; }
        var course    = event.target.parentElement;
        var courseId  = course.dataset.id;
        var span      = course.querySelector('span');
        var courseName = span ? span.textContent : '';
        if (selectedCourses.querySelector('[data-id="' + courseId + '"]')) { return; }
        var selected = document.createElement('div');
        selected.className  = 'course';
        selected.dataset.id = courseId;
        selected.innerHTML  =
          '<span>' + escapeHtml(courseName) + '</span>' +
          '<button type="button" class="move-up">↑</button>' +
          '<button type="button" class="move-down">↓</button>' +
          '<button type="button" class="remove-course">Remove</button>';
        selectedCourses.appendChild(selected);
        updateCoursesInput();
      });

      selectedCourses.addEventListener('click', function (event) {
        var course = event.target.parentElement;
        if (!course || !course.parentElement) { return; }
        if (event.target.classList.contains('remove-course')) {
          course.remove();
        } else if (event.target.classList.contains('move-up') && course.previousElementSibling) {
          course.parentElement.insertBefore(course, course.previousElementSibling);
        } else if (event.target.classList.contains('move-down') && course.nextElementSibling) {
          course.parentElement.insertBefore(course.nextElementSibling, course);
        }
        updateCoursesInput();
      });
    }

    // ── Journey form submit (create / edit) ──────────────────────────────

    if (form) {
      form.addEventListener('submit', function (event) {
        event.preventDefault();
        clearModalNotice(createJourneyNotice);

        // Require at least 2 courses before saving
        if (getSelectedCourses().length < 2) {
          showModalNotice(createJourneyNotice, 'Please add at least 2 courses to the journey.', 'warning');
          return;
        }

        var submitBtn = document.getElementById('submit-btn');
        if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Saving...'; }

        fetch(buildAjaxUrl('', tokenName), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({
            title:          form.title.value,
            description:    form.description.value,
            journey_id:     form.journey_id.value,
            courses:        JSON.stringify(getSelectedCourses()),
            journey_groups: JSON.stringify(getSelectedJourneyGroupIds())
          })
        })
          .then(function (response) {
            if (!response.ok) { throw new Error('HTTP error ' + response.status); }
            return response.json();
          })
          .then(function (data) {
            var payload = getAjaxPayload(data);
            if (payload && payload.success) {
              // Close modal first, then show success toast outside
              if (payload.journey) { upsertJourneyRow(payload.journey, existingJourneysEl); }
              if (typeof window.journeyModalHide === 'function') { window.journeyModalHide('createJourneyModal'); }
              showNotice(payload.message || 'Journey saved successfully.', 'success');
            } else {
              // Error: stay in modal and show message inline
              showModalNotice(createJourneyNotice, (payload && payload.message) ? payload.message : 'Error saving journey.', 'error');
            }
          })
          .catch(function () {
            showModalNotice(createJourneyNotice, 'An error occurred while saving the journey.', 'error');
          })
          .finally(function () {
            if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Save Journey'; }
          });
      });
    }

    // ── Assigned users helpers ────────────────────────────────────────────

    function loadAssignedUsers(journeyId, listEl) {
      listEl = listEl || viewAssignedUsersList;
      if (!listEl) { return; }
      listEl.innerHTML = '<p class="assigned-users-empty text-muted">Loading…</p>';

      fetch(buildAjaxUrl('getAssignedUsers', tokenName, true) + '&journey_id=' + encodeURIComponent(journeyId), {
        method: 'GET',
        headers: { 'X-Requested-With': 'XMLHttpRequest' }
      })
        .then(function (res) { return res.json(); })
        .then(function (data) {
          var payload = getAjaxPayload(data);
          if (!payload || !payload.success) {
            listEl.innerHTML = '<p class="assigned-users-empty text-muted">Unable to load assigned users.</p>';
            return;
          }
          var users = payload.users || [];
          if (!users.length) {
            listEl.innerHTML = '<p class="assigned-users-empty text-muted">No users assigned.</p>';
            return;
          }
          listEl.innerHTML = '';
          users.forEach(function (u) {
            var row = document.createElement('div');
            row.className = 'assigned-user-row';
            row.setAttribute('data-user-id', u.id);
            row.setAttribute('data-name', (u.name || '').toLowerCase());
            row.innerHTML =
              '<span class="assigned-user-name">' + escapeHtml(u.name) + '</span>' +
              '<button type="button" class="btn btn-sm btn-secondary remove-assigned-user remove-btn-slick" data-user-id="' + escapeHtml(String(u.id)) + '">Remove</button>';
            listEl.appendChild(row);
          });
        })
        .catch(function () {
          listEl.innerHTML = '<p class="assigned-users-empty text-muted">Error loading assigned users.</p>';
        });
    }

    function filterAssignedUsers() {
      var searchInput = document.getElementById('view_assigned_user_search');
      var listEl      = document.getElementById('view-assigned-users-list');
      var noResultsEl = document.getElementById('view-assigned-no-results');
      if (!searchInput || !listEl) { return; }
      var q       = (searchInput.value || '').toLowerCase().trim();
      var rows    = listEl.querySelectorAll('.assigned-user-row');
      var visible = 0;
      Array.prototype.forEach.call(rows, function (r) {
        var show = !q || (r.getAttribute('data-name') || '').indexOf(q) !== -1;
        r.style.display = show ? '' : 'none';
        if (show) { visible++; }
      });
      if (noResultsEl) {
        noResultsEl.style.display = (rows.length > 0 && visible === 0) ? 'block' : 'none';
      }
    }

    // ── Table click delegation ────────────────────────────────────────────

    if (existingJourneysEl) {
      existingJourneysEl.addEventListener('click', function (event) {
        var row = event.target.closest('.journey-row');
        if (!row) { return; }

        // Edit
        var editBtn = event.target.closest('.edit-journey');
        if (editBtn && form && selectedCourses) {
          var titleEl = row.querySelector('.jm-journey-title');
          form.title.value       = titleEl ? titleEl.textContent.trim() : '';
          var descEl = row.querySelector('.jm-description-cell');
          form.description.value = descEl ? descEl.textContent.trim() : '';
          var journeyIdInput     = row.querySelector('input[name="journey_id"]');
          form.journey_id.value  = journeyIdInput ? journeyIdInput.value : '';

          selectedCourses.innerHTML = '';
          Array.prototype.forEach.call(row.querySelectorAll('.courses-list ul li'), function (li) {
            var sel       = document.createElement('div');
            sel.className  = 'course';
            sel.dataset.id = li.dataset.id || '';
            sel.innerHTML  =
              '<span>' + escapeHtml(li.textContent.trim()) + '</span>' +
              '<button type="button" class="move-up">↑</button>' +
              '<button type="button" class="move-down">↓</button>' +
              '<button type="button" class="remove-course">Remove</button>';
            selectedCourses.appendChild(sel);
          });
          updateCoursesInput();

          var jgEl = row.querySelector('.journey-groups-json');
          var jgIds = [];
          if (jgEl && jgEl.value) {
            try { var p = JSON.parse(jgEl.value); if (Array.isArray(p)) { jgIds = p; } } catch (e) {}
          }
          applyJourneyGroupSelection(jgIds);

          var editLabel = document.getElementById('createJourneyLabel');
          if (editLabel) { editLabel.textContent = 'Edit Journey'; }
          var submitBtn2 = document.getElementById('submit-btn');
          if (submitBtn2) { submitBtn2.textContent = 'Update Journey'; submitBtn2.disabled = false; }

          if (typeof window.journeyModalShow === 'function') { window.journeyModalShow('createJourneyModal'); }
          return;
        }

        // View courses
        var viewBtn = event.target.closest('.view-courses');
        if (viewBtn && courseModal && modalCourseList) {
          var titleEl2     = row.querySelector('.jm-journey-title');
          var journeyTitle = titleEl2 ? titleEl2.textContent.trim() : '';
          var courses      = row.querySelectorAll('.courses-list ul li');
          modalCourseList.innerHTML = '';
          if (!courses.length) {
            modalCourseList.innerHTML = '<li class="modal-course-empty">No courses found for this journey.</li>';
          } else {
            Array.prototype.forEach.call(courses, function (li) {
              var item = document.createElement('li');
              item.className   = 'modal-course-item';
              item.textContent = li.textContent.trim();
              modalCourseList.appendChild(item);
            });
          }
          if (courseModalLabel) {
            courseModalLabel.textContent = journeyTitle ? ('Courses in Journey : ' + journeyTitle) : 'Courses in Journey';
          }
          if (typeof window.journeyModalShow === 'function') { window.journeyModalShow('courseModal'); }
          return;
        }

        // Assign journey
        var assignBtn = event.target.closest('.assign-journey-btn');
        if (assignBtn && assignJourneyId && assignJourneyName && assignJourneyModal) {
          assignJourneyId.value         = assignBtn.getAttribute('data-journey-id') || '';
          assignJourneyName.textContent = assignBtn.getAttribute('data-journey-title') || '';
          resetAssignModal();
          if (typeof window.journeyModalShow === 'function') { window.journeyModalShow(assignJourneyModal.id); }

          // Async: fetch already-assigned users and hide them from the list
          var jidForFilter = assignJourneyId.value;
          fetch(buildAjaxUrl('getAssignedUsers', tokenName, true) + '&journey_id=' + encodeURIComponent(jidForFilter), {
            method: 'GET',
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
          })
            .then(function (res) { return res.json(); })
            .then(function (data) {
              var payload = getAjaxPayload(data);
              if (payload && payload.success && Array.isArray(payload.users)) {
                _preAssignedIds = {};
                payload.users.forEach(function (u) { _preAssignedIds[String(u.id)] = true; });
                hidePreAssignedUsers();
                applyAssignUserFilters();
              }
            })
            .catch(function () { /* silently fail — worst case already-assigned users remain visible */ });
          return;
        }

        // Delete journey
        var deleteBtn = event.target.closest('.delete-journey-btn');
        if (deleteBtn) {
          var delId    = deleteBtn.getAttribute('data-journey-id') || '';
          var delTitle = deleteBtn.getAttribute('data-journey-title') || 'this journey';
          if (!window.confirm('Delete "' + delTitle + '"?\n\nAll user assignments for this journey will also be removed. This cannot be undone.')) {
            return;
          }
          deleteBtn.disabled = true;
          fetch(buildAjaxUrl('deleteJourney', tokenName), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({ journey_id: delId })
          })
            .then(function (response) {
              if (!response.ok) { throw new Error('HTTP error ' + response.status); }
              return response.json();
            })
            .then(function (data) {
              var payload = getAjaxPayload(data);
              if (payload && payload.success) {
                var delRow = deleteBtn.closest('.journey-row');
                if (delRow) {
                  delRow.style.transition = 'opacity 0.3s ease';
                  delRow.style.opacity    = '0';
                  setTimeout(function () { if (delRow.parentNode) { delRow.parentNode.removeChild(delRow); } }, 320);
                }
                showNotice(payload.message || 'Journey deleted successfully.', 'success');
              } else {
                showNotice((payload && payload.message) ? payload.message : 'Error deleting journey.', 'error');
                deleteBtn.disabled = false;
              }
            })
            .catch(function () {
              showNotice('An error occurred while deleting the journey.', 'error');
              deleteBtn.disabled = false;
            });
          return;
        }

        // View assigned users
        var viewAssignedBtn = event.target.closest('.view-assigned-users-btn');
        if (viewAssignedBtn && viewAssignedJourneyId && viewAssignedJourneyName && viewAssignedUsersModal) {
          viewAssignedJourneyId.value         = viewAssignedBtn.getAttribute('data-journey-id') || '';
          viewAssignedJourneyName.textContent = viewAssignedBtn.getAttribute('data-journey-title') || '';
          clearModalNotice(viewAssignedNotice);
          loadAssignedUsers(viewAssignedJourneyId.value, viewAssignedUsersList);
          if (typeof window.journeyModalShow === 'function') { window.journeyModalShow(viewAssignedUsersModal.id); }
        }
      });
    }

    // ── View Assigned Users modal ─────────────────────────────────────────

    if (viewAssignedUsersModal) {
      viewAssignedUsersModal.addEventListener('input', function (e) {
        if (e.target.id === 'view_assigned_user_search') { filterAssignedUsers(); }
      });

      viewAssignedUsersModal.addEventListener('click', function (event) {
        if (!event.target.classList.contains('remove-assigned-user')) { return; }
        var btn       = event.target;
        var userId    = btn.getAttribute('data-user-id');
        var journeyId = viewAssignedJourneyId ? viewAssignedJourneyId.value : '';
        if (!userId || !journeyId) { return; }

        btn.disabled = true;
        fetch(buildAjaxUrl('removeAssignedUser', tokenName), {
          method: 'POST',
          headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
          body: JSON.stringify({ journey_id: journeyId, user_id: userId })
        })
          .then(function (res) { return res.json(); })
          .then(function (data) {
            var payload = getAjaxPayload(data);
            if (payload && payload.success) {
              loadAssignedUsers(journeyId, viewAssignedUsersList);
              // Brief success message inside the modal; auto-dismisses after 3 s
              showModalNotice(viewAssignedNotice, payload.message || 'User removed from journey.', 'success', 3000);
            } else {
              showModalNotice(viewAssignedNotice, (payload && payload.message) ? payload.message : 'Could not remove user.', 'error');
              btn.disabled = false;
            }
          })
          .catch(function () {
            showModalNotice(viewAssignedNotice, 'Error removing user.', 'error');
            btn.disabled = false;
          });
      });
    }

    // ── Assign Journey modal ──────────────────────────────────────────────

    if (allUsersList && selectedUsersList) {
      function handleUserClick(event, sourceList, targetList) {
        var item = event.target;
        if (item.tagName.toLowerCase() !== 'li') { return; }
        sourceList.removeChild(item);
        item.style.display = '';
        targetList.appendChild(item);
        updateSelectedUserIds();
        applyAssignUserFilters();
      }

      allUsersList.addEventListener('click', function (event) {
        handleUserClick(event, allUsersList, selectedUsersList);
      });
      selectedUsersList.addEventListener('click', function (event) {
        handleUserClick(event, selectedUsersList, allUsersList);
      });

      if (userSearch) {
        userSearch.addEventListener('input', function () { applyAssignUserFilters(); });
      }

      if (assignJourneyForm) {
        assignJourneyForm.addEventListener('submit', function (event) {
          event.preventDefault();
          clearModalNotice(assignJourneyNotice);

          var selectedIds = selectedUserIdsInput ? selectedUserIdsInput.value : '';
          if (!selectedIds) {
            // Validation error: show inside the modal
            showModalNotice(assignJourneyNotice, 'Please select at least one user.', 'warning');
            return;
          }

          var submitBtn = document.getElementById('assign-journey-submit-btn');
          if (submitBtn) { submitBtn.disabled = true; submitBtn.textContent = 'Assigning...'; }

          fetch(buildAjaxUrl('assignJourney', tokenName), {
            method: 'POST',
            headers: { 'Content-Type': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
            body: JSON.stringify({
              journey_id: assignJourneyId ? assignJourneyId.value : '',
              user_ids:   [selectedIds]
            })
          })
            .then(function (response) {
              if (!response.ok) { throw new Error('HTTP error ' + response.status); }
              return response.json();
            })
            .then(function (data) {
              var payload = getAjaxPayload(data);
              if (payload && payload.success) {
                // Close modal, then show success toast outside
                if (typeof window.journeyModalHide === 'function') { window.journeyModalHide('assignJourneyModal'); }
                assignJourneyForm.reset();
                resetAssignModal();
                showNotice(payload.message || 'Journey assigned successfully!', 'success');
              } else {
                // Error: stay in modal, show inline
                showModalNotice(assignJourneyNotice, (payload && payload.message) ? payload.message : 'Error assigning journey.', 'error');
              }
            })
            .catch(function () {
              showModalNotice(assignJourneyNotice, 'An error occurred while assigning the journey.', 'error');
            })
            .finally(function () {
              if (submitBtn) { submitBtn.disabled = false; submitBtn.textContent = 'Assign Journey'; }
            });
        });
      }
    }
  }

  if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initJourneyManager);
  } else {
    initJourneyManager();
  }
})();
