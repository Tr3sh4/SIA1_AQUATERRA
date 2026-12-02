// Remove loading state after page load without changing PHP-rendered numbers
setTimeout(() => {
  // Remove loading class
  document.querySelectorAll('.loading-value').forEach(el => {
    el.classList.remove('loading-value');
  });
}, 500); // can reduce delay, no need to overwrite content

// Profile dropdown toggle
document.getElementById('profile-icon').addEventListener('click', function(e) {
    e.stopPropagation();
    const dropdown = document.getElementById('profileDropdown');
    dropdown.style.display = dropdown.style.display === 'block' ? 'none' : 'block';
});

// Close dropdown when clicking outside
document.addEventListener('click', function(e) {
    const dropdown = document.getElementById('profileDropdown');
    if (!e.target.closest('#profile-icon') && !e.target.closest('#profileDropdown')) {
        dropdown.style.display = 'none';
    }
});
