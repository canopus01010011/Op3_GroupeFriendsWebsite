function openForm(member, category) {
    document.getElementById('formMember').value = member;
    document.getElementById('formCategory').value = category;
    document.getElementById('popup').style.display = 'flex';
}

function closeForm() {
    document.getElementById('popup').style.display = 'none';
}

document.querySelectorAll('.member-card').forEach(card => {
    card.addEventListener('click', () => {
        document.getElementById('members').classList.add('shrink');

        document.querySelectorAll('.movie-sections').forEach(sec => {
            sec.classList.remove('active');
        });

        const id = card.getAttribute('id') + 'Sections';
        const selectedSections = document.getElementById(id);
        if (selectedSections) selectedSections.classList.add('active');
    });
});

// SECURITY FIX: deleteMovie.php is now POST-only + CSRF-protected.
function deleteMovie(id) {
    if (confirm("Are you sure you want to delete this movie?")) {
        const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content || '';

        const form = document.createElement('form');
        form.method = 'POST';
        form.action = 'deleteMovie.php';
        form.style.display = 'none';

        const idInput = document.createElement('input');
        idInput.type = 'hidden';
        idInput.name = 'id';
        idInput.value = id;
        form.appendChild(idInput);

        const csrfInput = document.createElement('input');
        csrfInput.type = 'hidden';
        csrfInput.name = 'csrf_token';
        csrfInput.value = csrfToken;
        form.appendChild(csrfInput);

        document.body.appendChild(form);
        form.submit();
    }
}

function editMovie(id, title) {
    document.getElementById('editMovieId').value = id;
    document.getElementById('editMovieTitle').value = title;
    document.getElementById('editPopup').style.display = 'flex';
}

function closeEditForm() {
    document.getElementById('editPopup').style.display = 'none';
}