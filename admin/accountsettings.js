// Wait for DOM to load
document.addEventListener('DOMContentLoaded', () => {
  const body = document.body;
  const themeSelect = document.getElementById('themeSelect');

  // Load saved theme on page load
  const savedTheme = localStorage.getItem('theme') || 'dark';

  // Apply saved theme
  if (savedTheme === 'light') {
    body.classList.add('light-theme');
    body.classList.remove('dark-theme');
    if (themeSelect) themeSelect.value = 'light';
  } else {
    body.classList.add('dark-theme');
    body.classList.remove('light-theme');
    if (themeSelect) themeSelect.value = 'dark';
  }

  // Handle theme change via dropdown (save only on form submit)
  if (themeSelect) {
    // No immediate change here; wait until form submission
  }

  // Theme toggle button (only toggles localStorage, does NOT change theme immediately)
  const toggleBtn = document.getElementById('theme-toggle-btn');
  if (toggleBtn) {
    toggleBtn.addEventListener('click', () => {
      // Do nothing here; theme will be set upon form submit
      alert('Please select your theme and click "Save Settings" to apply.');
    });
  }

  // Buttons to manually set theme (updates localStorage, but does not change theme immediately)
  const btnLightMode = document.getElementById('theme-select-light');
  const btnDarkMode = document.getElementById('theme-select-dark');

  if (btnLightMode) {
    btnLightMode.addEventListener('click', () => {
      localStorage.setItem('theme', 'light');
      alert('Theme preference saved. Please click "Save Settings" in your form to apply.');
    });
  }

  if (btnDarkMode) {
    btnDarkMode.addEventListener('click', () => {
      localStorage.setItem('theme', 'dark');
      alert('Theme preference saved. Please click "Save Settings" in your form to apply.');
    });
  }

  // When the form is submitted, apply the theme based on select value
  const form = document.getElementById('accountSettingsForm');
  if (form && themeSelect) {
    form.addEventListener('submit', (e) => {
      e.preventDefault(); // Prevent actual form submission for demo

      const selectedTheme = themeSelect.value;

      if (selectedTheme === 'light') {
        body.classList.add('light-theme');
        body.classList.remove('dark-theme');
        localStorage.setItem('theme', 'light');
      } else {
        body.classList.add('dark-theme');
        body.classList.remove('light-theme');
        localStorage.setItem('theme', 'dark');
      }

      alert('Theme has been set to ' + selectedTheme + ' and saved.');
    });
  }
});
