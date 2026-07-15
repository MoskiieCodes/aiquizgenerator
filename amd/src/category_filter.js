/**
 * Dynamic category filtering based on course selection.
 *
 * @module local_ai_quiz_generator/category_filter
 */
define(['core/ajax', 'core/notification'], function(Ajax, Notification) {

    return {
        init: function() {
            var courseSelect = document.getElementById('id_courseid');
            var categorySelect = document.getElementById('id_categoryid');

            if (!courseSelect || !categorySelect) {
                return;
            }

            courseSelect.addEventListener('change', function() {
                var courseid = parseInt(courseSelect.value, 10);

                if (!courseid) {
                    // Reset to placeholder.
                    categorySelect.innerHTML = '<option value="">-- Select a course first --</option>';
                    return;
                }

                // Show loading state.
                categorySelect.innerHTML = '<option value="">Loading categories...</option>';
                categorySelect.disabled = true;

                Ajax.call([{
                    methodname: 'local_aiqg_get_categories',
                    args: {courseid: courseid}
                }])[0].then(function(categories) {
                    categorySelect.innerHTML = '';

                    if (categories.length === 0) {
                        categorySelect.innerHTML = '<option value="">No categories found for this course</option>';
                    } else {
                        var placeholder = document.createElement('option');
                        placeholder.value = '';
                        placeholder.textContent = '-- Select a category --';
                        categorySelect.appendChild(placeholder);

                        categories.forEach(function(cat) {
                            var option = document.createElement('option');
                            option.value = cat.id;
                            option.textContent = cat.name;
                            categorySelect.appendChild(option);
                        });
                    }

                    categorySelect.disabled = false;

                }).catch(function(error) {
                    categorySelect.innerHTML = '<option value="">Error loading categories</option>';
                    categorySelect.disabled = false;
                    Notification.exception(error);
                });
            });
        }
    };
});
