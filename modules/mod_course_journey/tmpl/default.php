defined('_JEXEC') or die;
?>
<div class="container">
    <h1>Create Your Course Journey</h1>
    <form action="" method="post" id="journey-form">
        <label for="title">Journey Title:</label>
            <input type="text" id="title" name="title" required>
        <label for="description">Journey Description:</label>
            <textarea id="description" name="description"></textarea>
        <div class="course-list">
            <h2>Available Courses</h2>
            <?php foreach ($availableCourses as $course) : ?>
                <div class="course" data-id="<?php echo $course['id']; ?>">
                    <span><?php echo $course['title']; ?></span>
                    <button type="button" class="btn add-to-journey">Add</button>
                </div>
            <?php endforeach; ?>
        </div>
        <div class="journey">
            <h2>Your Course Journey</h2>
            <div id="journey-content"></div>
        </div>
        <input type="hidden" name="courses" id="courses">
        <button type="submit" class="btn">Save Journey</button>
    </form>
</div>

<script>
    document.addEventListener('DOMContentLoaded', () => {
        const addToJourneyButtons = document.querySelectorAll('.add-to-journey');
        const journeyContent = document.getElementById('journey-content');
        const coursesInput = document.getElementById('courses');

        addToJourneyButtons.forEach(button => {
            button.addEventListener('click', () => {
                const courseElement = button.parentElement;
                const courseId = courseElement.getAttribute('data-id');
                const courseName = courseElement.querySelector('span').textContent;

                if (!journeyContent.querySelector(`[data-id="${courseId}"]`)) {
                    const newCourseElement = document.createElement('div');
                    newCourseElement.className = 'course';
                    newCourseElement.setAttribute('data-id', courseId);
                    newCourseElement.innerHTML = `
                        <span>${courseName}</span>
                        <button type="button" class="btn remove-from-journey">Remove</button>
                    `;
                    journeyContent.appendChild(newCourseElement);

                    newCourseElement.querySelector('.remove-from-journey').addEventListener('click', () => {
                        newCourseElement.remove();
                        updateCoursesInput();
                    });

                    updateCoursesInput();
                }
            });
        });

        function updateCoursesInput() {
            const courses = Array.from(journeyContent.children).map(course => ({
                id: course.getAttribute('data-id'),
                name: course.querySelector('span').textContent
            }));
            coursesInput.value = JSON.stringify(courses);
        }
    });
</script>
