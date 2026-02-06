/**
 * Main JavaScript for Care Workers LMS
 * Handles navigation, AJAX calls, and interactivity
 */

document.addEventListener('DOMContentLoaded', function() {
    initializeNavigation();
    initializeLessonLoading();
});

/**
 * Initialize expandable navigation
 */
function initializeNavigation() {
    const unitHeaders = document.querySelectorAll('.unit-header');
    
    unitHeaders.forEach(header => {
        header.addEventListener('click', function(e) {
            e.preventDefault();
            
            const unitItem = this.closest('.unit-item');
            const unitLessons = unitItem.querySelector('.unit-lessons');
            const toggle = this.querySelector('.unit-toggle');
            
            // Toggle expanded class
            const isExpanded = unitLessons.classList.contains('expanded');
            
            if (isExpanded) {
                unitLessons.classList.remove('expanded');
                toggle.classList.remove('expanded');
            } else {
                unitLessons.classList.add('expanded');
                toggle.classList.add('expanded');
            }
        });
    });
}

/**
 * Initialize lesson loading via AJAX
 */
function initializeLessonLoading() {
    const lessonItems = document.querySelectorAll('.lesson-item');
    
    lessonItems.forEach(item => {
        item.addEventListener('click', function(e) {
            e.preventDefault();
            
            const lessonId = this.dataset.lessonId;
            if (!lessonId) return;
            
            // Update active state
            lessonItems.forEach(l => l.classList.remove('active'));
            this.classList.add('active');
            
            // Load lesson content
            window.location.href = 'view_lesson.php?id=' + lessonId;
        });
    });
}

/**
 * Load lesson content via AJAX - DEPRECATED: Now redirects to view_lesson.php
 */
function loadLesson(lessonId) {
    // Redirect to new lesson viewer instead of AJAX loading
    window.location.href = 'view_lesson.php?id=' + lessonId;
    return;
    
    /* OLD CODE - DISABLED
    const contentArea = document.querySelector('.lesson-content');
    
    if (!contentArea) return;
    
    // Show loading state
    contentArea.innerHTML = '<div class="loading">Loading...</div>';
    
    // Fetch lesson content
    fetch(`/care-workers-lms/api/get_lesson.php?id=${lessonId}`, {
        method: 'GET',
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            renderLesson(data.lesson);
            updateProgress(lessonId, 'in_progress');
        } else {
            contentArea.innerHTML = `<div class="alert alert-error">${data.message}</div>`;
        }
    })
    .catch(error => {
        console.error('Error loading lesson:', error);
        contentArea.innerHTML = '<div class="alert alert-error">Failed to load lesson. Please try again.</div>';
    });
    */
}

/**
 * Render lesson content
 */
function renderLesson(lesson) {
    const contentArea = document.querySelector('.lesson-content');
    
    let html = `
        <div class="card">
            <div class="card-header">
                <h2 class="card-title">${escapeHtml(lesson.title)}</h2>
                <p class="text-muted">Lesson ${escapeHtml(lesson.lesson_number)}</p>
            </div>
            <div class="card-body">
    `;
    
    // Render based on content type
    switch(lesson.content_type) {
        case 'text':
            html += lesson.content;
            break;
            
        case 'video':
            html += `
                <div class="video-container">
                    <iframe src="${escapeHtml(lesson.video_url)}" frameborder="0" allowfullscreen></iframe>
                </div>
                ${lesson.content}
            `;
            break;
            
        case 'quiz':
            html += renderQuiz(lesson);
            break;
            
        case 'assignment':
            html += renderAssignment(lesson);
            break;
    }
    
    html += `
            </div>
        </div>
        <div class="lesson-actions">
            <button class="btn btn-primary" onclick="markComplete(${lesson.id})">Mark as Complete</button>
        </div>
    `;
    
    contentArea.innerHTML = html;
}

/**
 * Render quiz
 */
function renderQuiz(lesson) {
    let quizData;
    try {
        quizData = JSON.parse(lesson.content);
    } catch(e) {
        return '<p>Error loading quiz</p>';
    }
    
    let html = '<form id="quiz-form" onsubmit="submitQuiz(event, ' + lesson.id + ')">';
    
    quizData.questions.forEach((q, index) => {
        html += `
            <div class="quiz-question">
                <p><strong>Question ${index + 1}:</strong> ${escapeHtml(q.question)}</p>
        `;
        
        q.options.forEach((option, optIndex) => {
            html += `
                <label class="quiz-option">
                    <input type="radio" name="question_${index}" value="${optIndex}" required>
                    ${escapeHtml(option)}
                </label>
            `;
        });
        
        html += '</div>';
    });
    
    html += '<button type="submit" class="btn btn-primary">Submit Quiz</button></form>';
    
    return html;
}

/**
 * Render assignment
 */
function renderAssignment(lesson) {
    return `
        ${lesson.content}
        <form id="assignment-form" onsubmit="submitAssignment(event, ${lesson.id})" class="mt-3">
            <div class="form-group">
                <label>Your Submission:</label>
                <textarea name="submission" rows="10" required class="form-control"></textarea>
            </div>
            <div class="form-group">
                <label>Upload Evidence (optional):</label>
                <input type="file" name="evidence" class="form-control">
            </div>
            <button type="submit" class="btn btn-primary">Submit Assignment</button>
        </form>
    `;
}

/**
 * Update lesson progress
 */
function updateProgress(lessonId, status) {
    fetch('/care-workers-lms/api/update_progress.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            lesson_id: lessonId,
            status: status
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            console.log('Progress updated');
        }
    })
    .catch(error => console.error('Error updating progress:', error));
}

/**
 * Mark lesson as complete
 */
function markComplete(lessonId) {
    updateProgress(lessonId, 'completed');
    
    // Update UI
    const lessonItem = document.querySelector(`[data-lesson-id="${lessonId}"]`);
    if (lessonItem) {
        lessonItem.classList.add('completed');
        const status = lessonItem.querySelector('.lesson-status');
        if (status) {
            status.className = 'lesson-status completed';
            status.textContent = 'Completed';
        }
    }
    
    alert('Lesson marked as complete!');
}

/**
 * Submit quiz
 */
function submitQuiz(event, lessonId) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    const answers = {};
    
    for (let [key, value] of formData.entries()) {
        answers[key] = value;
    }
    
    fetch('/care-workers-lms/api/submit_quiz.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        },
        body: JSON.stringify({
            lesson_id: lessonId,
            answers: answers
        })
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert(`Quiz submitted! Score: ${data.score}/${data.total}`);
            markComplete(lessonId);
        } else {
            alert('Error submitting quiz: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to submit quiz');
    });
}

/**
 * Submit assignment
 */
function submitAssignment(event, lessonId) {
    event.preventDefault();
    
    const formData = new FormData(event.target);
    formData.append('lesson_id', lessonId);
    
    fetch('/care-workers-lms/api/submit_assignment.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            alert('Assignment submitted successfully!');
            event.target.reset();
        } else {
            alert('Error: ' + data.message);
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to submit assignment');
    });
}

/**
 * Escape HTML to prevent XSS
 */
function escapeHtml(text) {
    const div = document.createElement('div');
    div.textContent = text;
    return div.innerHTML;
}


