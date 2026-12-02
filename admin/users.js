// Search functionality
function searchUsers() {
    const input = document.getElementById('searchInput');
    const filter = input.value.toLowerCase();
    const tbody = document.getElementById('userTableBody');
    const rows = tbody.getElementsByTagName('tr');

    for (let i = 0; i < rows.length; i++) {
        const nameCell = rows[i].getElementsByTagName('td')[1];
        const emailCell = rows[i].getElementsByTagName('td')[2];
        
        if (nameCell && emailCell) {
            const nameText = nameCell.textContent || nameCell.innerText;
            const emailText = emailCell.textContent || emailCell.innerText;
            
            if (nameText.toLowerCase().indexOf(filter) > -1 || emailText.toLowerCase().indexOf(filter) > -1) {
                rows[i].style.display = '';
            } else {
                rows[i].style.display = 'none';
            }
        }
    }
}

// Open create user modal
function openCreateUserModal() {
    document.getElementById('createUserModal').style.display = 'block';
    document.getElementById('createMessage').style.display = 'none';
    document.getElementById('createUserForm').reset();
}

// Close modal
function closeModal(modalId) {
    document.getElementById(modalId).style.display = 'none';
}

// View user details
document.querySelectorAll('.view-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const first = btn.dataset.first;
        const last = btn.dataset.last;
        const email = btn.dataset.email;
        const role = btn.dataset.role;
        const status = btn.dataset.status;
        const created = btn.dataset.created;

        const container = document.getElementById('userDetailsContent');
        container.innerHTML = `
            <div class="detail-label">Full Name:</div>
            <div class="detail-value">${first} ${last}</div>

            <div class="detail-label">Email Address:</div>
            <div class="detail-value">${email}</div>

            <div class="detail-label">Role:</div>
            <div class="detail-value"><span class="role-badge">${role}</span></div>

            <div class="detail-label">Account Status:</div>
            <div class="detail-value">
                <span class="status-badge status-${status.toLowerCase()}">${status}</span>
            </div>

            <div class="detail-label">Created At:</div>
            <div class="detail-value">${created}</div>
        `;
        document.getElementById('viewUserModal').style.display = 'block';
    });
});

// Role change handler
document.querySelectorAll('.role-select').forEach(select => {
    select.addEventListener('change', () => handleRoleChange(select));
});

function handleRoleChange(select) {
    const userId = select.dataset.id;
    const newRole = select.value;
    const previousRole = select.dataset.current || select.value;

    if (newRole === previousRole) {
        return;
    }

    select.disabled = true;

    const params = new URLSearchParams();
    params.append('id', userId);
    params.append('role', newRole);

    fetch('update_role.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            select.dataset.current = data.role;
            const badge = document.getElementById('roleBadge' + userId);
            if (badge) {
                badge.textContent = data.role;
            }
            const viewBtn = document.querySelector(`.view-btn[data-id="${userId}"]`);
            if (viewBtn) {
                viewBtn.dataset.role = data.role;
            }
        } else {
            alert(data.message || 'Failed to update role.');
            select.value = previousRole;
        }
    })
    .catch(() => {
        alert('Network error while updating role.');
        select.value = previousRole;
    })
    .finally(() => {
        select.disabled = false;
    });
}

// Suspend/Unsuspend functionality
document.querySelectorAll('.suspend-btn').forEach(btn => {
    btn.addEventListener('click', () => {
        const id = btn.dataset.id;
        btn.disabled = true;
        
        fetch('update_status.php?id=' + id)
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const statusCell = document.getElementById('status' + id);
                    statusCell.innerHTML = `<span class="status-badge status-${data.status.toLowerCase()}">${data.status}</span>`;
                    
                    const icon = btn.querySelector('.material-icons-outlined');
                    if (data.status === 'Active') {
                        btn.className = 'btn-action btn-suspend suspend-btn';
                        btn.innerHTML = '<span class="material-icons-outlined" style="font-size: 16px;">block</span> Suspend';
                    } else {
                        btn.className = 'btn-action btn-unsuspend suspend-btn';
                        btn.innerHTML = '<span class="material-icons-outlined" style="font-size: 16px;">check_circle</span> Unsuspend';
                    }
                } else {
                    alert('Error updating status');
                }
                btn.disabled = false;
            })
            .catch(() => {
                alert('Error connecting to server');
                btn.disabled = false;
            });
    });
});

// Create user form submission
document.getElementById('createUserForm').addEventListener('submit', function(e) {
    e.preventDefault();

    const form = e.target;
    const formData = new FormData(form);
    const messageDiv = document.getElementById('createMessage');
    const submitBtn = form.querySelector('button[type="submit"]');

    messageDiv.style.display = 'none';
    messageDiv.className = 'alert';
    submitBtn.disabled = true;

    fetch(form.action, {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            messageDiv.className = 'alert alert-success';
            messageDiv.innerHTML = `
                <strong>✓ User created successfully!</strong><br>
                Please provide the user with this temporary password:
                <div class="temp-password-box">
                    <div style="font-size: 12px; color: var(--text-secondary); margin-bottom: 4px;">Temporary Password</div>
                    <div class="temp-password-value">${data.temp_password}</div>
                    <div style="font-size: 11px; color: var(--text-muted); margin-top: 8px;">The page will reload in 5 seconds...</div>
                </div>
            `;
            messageDiv.style.display = 'block';
            form.reset();
            
            setTimeout(() => { window.location.reload(); }, 5000);
        } else {
            messageDiv.className = 'alert alert-error';
            messageDiv.textContent = '✗ ' + (data.message || 'An error occurred while creating the user.');
            messageDiv.style.display = 'block';
            submitBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        messageDiv.className = 'alert alert-error';
        messageDiv.textContent = '✗ Network error. Please try again.';
        messageDiv.style.display = 'block';
        submitBtn.disabled = false;
    });
});

// Close modal when clicking outside
window.onclick = function(event) {
    const viewModal = document.getElementById('viewUserModal');
    const createModal = document.getElementById('createUserModal');
    if (event.target == viewModal) viewModal.style.display = "none";
    if (event.target == createModal) createModal.style.display = "none";
};

// Close dropdowns when clicking outside
window.addEventListener('click', function(event) {
    const profileIcon = document.getElementById('profile-icon');
    const notificationIcon = document.getElementById('notification-icon');
    const profileDropdown = document.getElementById('profileDropdown');
    const notificationDropdown = document.getElementById('notificationDropdown');

    if (profileDropdown && profileIcon && !profileIcon.contains(event.target)) profileDropdown.style.display = 'none';
    if (notificationDropdown && notificationIcon && !notificationIcon.contains(event.target)) notificationDropdown.classList.remove('visible');
});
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