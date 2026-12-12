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
        const normalized = comments.value.replace(/\r\n?/g, '\n').replace(/^[\s\0]+|[\s\0]+$/gu, '');
        const characters = Array.from(normalized).length;
        count.textContent = characters + ' / 4000 characters';
        count.classList.toggle('text-danger', characters > 4000);
        comments.setCustomValidity(characters > 4000 ? 'Please keep your comments within 4,000 characters.' : (characters === 0 && comments.value !== '' ? 'Enter a comment that is not blank.' : ''));
    }
    form.addEventListener('change', updateProgress);
    comments.addEventListener('input', updateComments);
    window.addEventListener('pageshow', () => { updateProgress(); updateComments(); });
    updateProgress();
    updateComments();
})();
