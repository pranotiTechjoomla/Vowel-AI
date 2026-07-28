<style>
    .course-journey .form-container {
        max-width: 600px;
        margin: 20px auto;
        padding: 20px;
        border: 1px solid #ccc;
        border-radius: 8px;
        background-color: #f9f9f9;
        box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
    }
    .course-journey .form-container h3 {
        text-align: center;
        margin-bottom: 20px;
        color: #333;
    }
    .course-journey .form-group {
        margin-bottom: 15px;
    }
    .course-journey .form-group label {
        display: block;
        margin-bottom: 5px;
        font-weight: bold;
        color: #555;
    }
    .course-journey .form-group select, 
    .course-journey .form-group button {
        width: 100%;
        padding: 10px;
        border: 1px solid #ccc;
        border-radius: 4px;
        font-size: 14px;
    }
    .course-journey .form-group select[multiple] {
        height: 150px;
    }
    .course-journey .form-group button {
        background-color: #007bff;
        color: #fff;
        border: none;
        cursor: pointer;
    }
    .course-journey .form-group button:hover {
        background-color: #0056b3;
    }
    .course-journey .helper-text {
        font-size: 12px;
        color: #666;
        margin-top: 5px;
    }
    
    .dual-list-container {
        display: flex;
        gap: 20px;
        margin-top: 20px;
    }
    .dual-list {
        flex: 1;
        border: 1px solid #ccc;
        border-radius: 4px;
        padding: 10px;
        background-color: #f9f9f9;
    }
    .dual-list h4 {
        text-align: center;
        margin-bottom: 10px;
        font-size: 16px;
        color: #333;
    }
    .dual-list ul {
        list-style: none;
        padding: 0;
        margin: 0;
        max-height: 140px;
        overflow-y: auto;
    }
    .dual-list ul li {
        padding: 5px 10px;
        border-bottom: 1px solid #ddd;
        cursor: pointer;
    }
    .dual-list ul li:last-child {
        border-bottom: none;
    }
    .dual-list ul li:hover {
        background-color: #e6e6e6;
    }
    .dual-list .selected {
        background-color: #007bff;
        color: #fff;
    }
</style>

<div class="course-journey">
    <div class="form-container">
        <form action="<?php echo JRoute::_('index.php?option=com_tjlms&task=manageenrollments.assignJourney'); ?>" method="post">
            
            <!-- Journey Selection -->
            <div class="form-group">
                <label for="journey_id">Select Journey:</label>
                <select name="journey_id" id="journey_id" class="form-control" required>
                    <option value="" disabled selected>Select a journey</option>
                    <?php foreach ($this->journeys as $journey): ?>
                        <option value="<?php echo $journey->id; ?>"><?php echo htmlspecialchars($journey->title); ?></option>
                    <?php endforeach; ?>
                </select>
                <span class="helper-text">Choose a journey to assign.</span>
            </div>

            <!-- Dual Listbox -->
            <div class="form-group">
                <label for="user_ids">Select Users:</label>
                <div class="dual-list-container">
                    <!-- All Users -->
                    <div class="dual-list" id="all-users">
                        <h4>All Users</h4>
                        <ul>
                            <?php foreach ($this->users as $user): ?>
                                <li data-id="<?php echo $user->id; ?>"><?php echo htmlspecialchars($user->name); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <!-- Selected Users -->
                    <div class="dual-list" id="selected-users">
                        <h4>Selected Users</h4>
                        <ul>
                            <!-- Selected users will be dynamically added here -->
                        </ul>
                    </div>
                </div>
                <input type="hidden" name="user_ids[]" id="selected-user-ids" required>
                <span class="helper-text">Click to select or deselect users.</span>
            </div>

            <!-- Submit Button -->
            <div class="form-group">
                <button type="submit">Assign Journey</button>
            </div>

            <?php echo JHtml::_('form.token'); ?>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const allUsersList = document.querySelector('#all-users ul');
        const selectedUsersList = document.querySelector('#selected-users ul');
        const selectedUserIdsInput = document.getElementById('selected-user-ids');

        function updateSelectedUserIds() {
            const selectedIds = Array.from(selectedUsersList.querySelectorAll('li')).map(li => li.dataset.id);
            selectedUserIdsInput.value = selectedIds.join(',');
        }

        function handleUserClick(event, sourceList, targetList) {
            const item = event.target;
            if (item.tagName.toLowerCase() === 'li') {
                sourceList.removeChild(item);
                targetList.appendChild(item);
                updateSelectedUserIds();
            }
        }

        allUsersList.addEventListener('click', function (event) {
            handleUserClick(event, allUsersList, selectedUsersList);
        });

        selectedUsersList.addEventListener('click', function (event) {
            handleUserClick(event, selectedUsersList, allUsersList);
        });
    });
</script>
