document.addEventListener('DOMContentLoaded', () => {
    const profileForm = document.getElementById('profileForm');

    profileForm.addEventListener('submit', e => {
        e.preventDefault();
        alert('Profile changes saved.');
    });
});
