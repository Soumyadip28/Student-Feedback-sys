/* Progressive enhancement: native and server validation work without JavaScript. */
(() => {
    'use strict';
    const form = document.getElementById('student-survey');
    if (!form) return;
    const questions = form.querySelectorAll('.student-rating-question');
    const label = document.getElementById('survey-progress-label');
    const progress = document.getElementById('survey-progress');
    const bar = progress.querySelector('.progress-bar');
    const comments = document.getElementById('comments');
    const count = document.getElementById('comments-count');
    const encoder = new TextEncoder();
    function updateProgress() {
        let answered = 0;
        questions.forEach(question => {
            if (question.querySelector('input:checked')) answered++;
        });
        label.textContent = answered + ' of ' + questions.length + ' answered';
        progress.setAttribute('aria-valuenow', String(answered));
        bar.style.width = (questions.length ? Math.round(answered / questions.length * 100) : 0) + '%';
    }
    function updateComments() {
        const bytes = encoder.encode(comments.value.trim()).length;
        count.textContent = bytes + ' / 4000 bytes';
        count.classList.toggle('text-danger', bytes > 4000);
        comments.setCustomValidity(bytes > 4000 ? 'Please keep your comments within 4000 bytes.' : (comments.value.trim() === '' && comments.value !== '' ? 'Enter a comment that is not blank.' : ''));
    }
    form.addEventListener('change', updateProgress);
    comments.addEventListener('input', updateComments);
    window.addEventListener('pageshow', () => { updateProgress(); updateComments(); });
    updateProgress();
    updateComments();
})();
