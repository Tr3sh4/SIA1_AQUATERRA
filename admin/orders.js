   // Enhanced section switching with active state management
    function showContent(sectionId, linkElement) {
        // Hide all sections
        document.querySelectorAll('.content-section').forEach(section => {
            section.classList.remove('active');
        });
        
        // Show selected section
        document.getElementById(sectionId).classList.add('active');
        
        // Update active state in sidebar
        document.querySelectorAll('.sidebar-list-item').forEach(item => {
            item.classList.remove('active');
        });
        
        if (linkElement) {
            linkElement.closest('.sidebar-list-item').classList.add('active');
        }
    }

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

    // Modal functions
    function closeModal(modalId) {
        document.getElementById(modalId).style.display = 'none';
    }

    // Close modal when clicking outside
    window.onclick = function(event) {
        const modal = document.getElementById('viewOrderModal');
        if (event.target == modal) {
            modal.style.display = 'none';
        }
    }
