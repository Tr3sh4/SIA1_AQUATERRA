// cms.js

// Global storage for page data and banners
let cmsPagesData = {}; 
let bannersData = []; // The single source of truth for banner data
let bannersLoaded = false; 
let bannerToDeleteId = null; 

document.addEventListener('DOMContentLoaded', () => {
    // --- 1. INITIAL SETUP ---
    fetchStaticPages();

    // --- 2. FORM LISTENERS ---
    
    // Static Page Edit Form
    const editForm = document.getElementById('editStaticPageForm');
    if (editForm) {
        editForm.addEventListener('submit', handleUpdatePage);
    }

    // Add Banner Form
    const addBannerForm = document.getElementById('addBannerForm');
    if (addBannerForm) {
        addBannerForm.addEventListener('submit', handleAddBanner);
    }

    // Edit Banner Form
    const editBannerForm = document.getElementById('editBannerForm');
    if (editBannerForm) {
        editBannerForm.addEventListener('submit', handleEditBanner);
    }
    
    // Delete Confirmation Buttons
    const confirmDeleteButton = document.getElementById('confirmDeleteButton');
    if (confirmDeleteButton) {
        confirmDeleteButton.addEventListener('click', handleDeleteBanner);
    }
    const cancelDeleteButton = document.getElementById('cancelDeleteButton');
    if (cancelDeleteButton) {
        cancelDeleteButton.addEventListener('click', () => {
            bannerToDeleteId = null;
            closeModal('deleteConfirmationModal');
        });
    }

    // --- 3. IMAGE PREVIEWS ---
    setupImagePreview('addBannerImage', 'addBannerImagePreview');
    setupImagePreview('editBannerImage', 'editBannerImagePreview');
});

// =========================================================
// ## GLOBAL UTILITY FUNCTIONS
// =========================================================

function openModal(id) { 
    document.getElementById(id).style.display = 'flex'; 
}

/**
 * Closes the modal and resets banner forms and previews if applicable.
 */
function closeModal(id) { 
    document.getElementById(id).style.display = 'none';
    
    // Reset the Add Banner modal to a clean state
    if (id === 'addBannerModal') {
        const form = document.getElementById('addBannerForm');
        form.reset();
        
        const preview = document.getElementById('addBannerImagePreview');
        preview.innerHTML = '<span class="material-icons-outlined">add_photo_alternate</span>';
    }
}

// --- TAB SWITCHING ---
function switchTab(tabId) {
    document.querySelectorAll('.tab-button').forEach(btn => btn.classList.remove('active'));
    document.querySelectorAll('.tab-pane').forEach(pane => pane.classList.remove('active'));

    const activeButton = document.querySelector(`.tab-button[onclick="switchTab('${tabId}')"]`);
    if (activeButton) activeButton.classList.add('active');

    const activePane = document.getElementById(tabId);
    if (activePane) activePane.classList.add('active');

    if (tabId === 'banners-tab' && !bannersLoaded) {
        fetchBanners();
    }
}

// --- IMAGE PREVIEW LOGIC ---
function setupImagePreview(inputId, previewId) {
    const input = document.getElementById(inputId);
    const preview = document.getElementById(previewId);
    
    input.addEventListener('change', function() {
        const file = this.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onload = function(e) {
                preview.innerHTML = `<img src="${e.target.result}" alt="Preview Image" style="max-width: 100%; max-height: 100%; object-fit: contain;" />`;
            }
            reader.readAsDataURL(file);
        } else if (inputId === 'addBannerImage') {
             preview.innerHTML = '<span class="material-icons-outlined">add_photo_alternate</span>';
        }
    });
}

// =========================================================
// ## STATIC PAGES FUNCTIONS
// =========================================================

async function fetchStaticPages() {
    try {
        const response = await fetch('fetch_cms_pages.php');
        if (!response.ok) { console.error(`HTTP Error: ${response.status}`); return; }
        const data = await response.json();
        if (data.pages) {
            cmsPagesData = data.pages;
            renderStaticPagesTable(cmsPagesData);
        } else {
            console.error('Failed to fetch pages:', data.error || 'Unknown error');
        }
    } catch (error) {
        console.error('Network or parsing error for static pages:', error);
    }
}

function renderStaticPagesTable(pages) {
    const tableBody = document.getElementById('staticPagesTableBody');
    tableBody.innerHTML = '';

    if (Object.keys(pages).length === 0) {
        tableBody.innerHTML = '<tr><td colspan="2">No static pages found.</td></tr>';
        return;
    }

    for (const key in pages) {
        const page = pages[key];
        const row = document.createElement('tr');
        row.innerHTML = `
            <td>${page.title}</td>
            <td>
                <button class="action-button edit" onclick="openEditPageModal(${page.id})">
                    <span class="material-icons-outlined">edit</span> Edit Content
                </button>
            </td>
        `;
        tableBody.appendChild(row);
    }
}

window.openEditPageModal = function(pageId) {
    const pageKey = 'page_' + pageId;
    const page = cmsPagesData[pageKey];

    if (!page) {
        alert('Page data not found!');
        return;
    }

    document.getElementById('editStaticPageId').value = page.id;
    document.getElementById('editStaticPageTitle').textContent = `Edit Page: ${page.title}`;
    document.getElementById('editStaticPageContent').value = page.content; 

    openModal('editStaticPageModal');
}

async function handleUpdatePage(e) {
    e.preventDefault();

    const pageId = document.getElementById('editStaticPageId').value;
    const newContent = document.getElementById('editStaticPageContent').value;
    
    if (!pageId || !newContent.trim()) {
        alert("Content cannot be empty.");
        return;
    }

    const formData = new FormData();
    formData.append('id', pageId);
    formData.append('content', newContent);

    const saveButton = e.submitter;
    const originalText = saveButton.textContent;
    saveButton.textContent = 'Saving...';
    saveButton.disabled = true;

    try {
        const response = await fetch('update_cms_page.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) { throw new Error(`Server responded with non-200 status: ${response.status}`); }

        let data;
        try {
            data = await response.json();
        } catch (e) {
            console.error('JSON Parsing Error in handleUpdatePage:', e);
            alert('Operation failed: Non-JSON response received from server.');
            return;
        }

        if (data.status === 'success') {
            alert('Page content updated successfully!');
            closeModal('editStaticPageModal');
            const pageKey = 'page_' + pageId;
            if (cmsPagesData[pageKey]) cmsPagesData[pageKey].content = newContent;
        } else {
            console.error('Update failed:', data.message || data.debug_error || 'Unknown error');
            alert('Failed to save changes: ' + (data.debug_error || data.message || 'Server error.'));
        }

    } catch (error) {
        console.error('Network error during update:', error);
        alert('A network error occurred during save.');
    } finally {
        saveButton.textContent = originalText;
        saveButton.disabled = false;
    }
}

// =========================================================
// ## BANNER FUNCTIONS
// =========================================================

async function fetchBanners() {
    try {
        const response = await fetch('fetch_banners.php');
        
        if (!response.ok) {
            console.error(`HTTP Error: ${response.status} ${response.statusText}`);
            document.getElementById('banner-grid-container').innerHTML = `<p style="text-align: center; color: #f00;">Server Error (${response.status}). Check network tab for details.</p>`;
            return;
        }

        let data;
        try {
            data = await response.json();
        } catch (e) {
            console.error('JSON Parsing Error in fetchBanners:', e);
            document.getElementById('banner-grid-container').innerHTML = '<p style="text-align: center; color: #f00;">Received non-JSON response. Check your `fetch_banners.php` for unexpected output.</p>';
            return;
        }

        if (data.status === 'success') {
            bannersData = data.banners; 
            bannersLoaded = true;
            renderBannersGrid(bannersData);
        } else {
            console.error('Failed to fetch banners (Server reported error):', data.message || 'Unknown error');
            document.getElementById('banner-grid-container').innerHTML = '<p style="text-align: center; color: #f00;">Error loading banners: ' + (data.message || 'Server error.') + '</p>';
        }
    } catch (error) {
        console.error('Network error while fetching banners:', error);
        document.getElementById('banner-grid-container').innerHTML = '<p style="text-align: center; color: #f00;">Network error. Please check your internet connection and server status.</p>';
    }
}

function renderBannersGrid(banners) {
    const gridContainer = document.getElementById('banner-grid-container');
    gridContainer.innerHTML = '';

    if (banners.length === 0) {
        gridContainer.innerHTML = '<p style="text-align: center; color: #aaa; padding: 20px;">No banners currently active. Click "Add New Banner" to start.</p>';
        return;
    }

    banners.forEach(banner => {
        const card = document.createElement('div');
        card.className = 'banner-card';
        card.innerHTML = `
            <img src="${banner.image_path}" alt="${banner.title}" class="banner-image">
            <div class="banner-details">
                <h4>${banner.title}</h4>
                <p>URL: <a href="${banner.url}" target="_blank">${banner.url}</a></p>
                <div class="banner-actions">
                    <button class="action-button edit" onclick="openEditBannerModal(${banner.id})">Edit</button>
                    <button class="action-button delete" onclick="openDeleteBannerModal(${banner.id})">Delete</button>
                </div>
            </div>
        `;
        gridContainer.appendChild(card);
    });
}

/**
 * Handles the Add Banner form submission.
 */
async function handleAddBanner(e) {
    e.preventDefault();

    const imageInput = document.getElementById('addBannerImage');
    if (!imageInput.files[0]) {
        alert('Please select an image for the banner.');
        return;
    }

    const formData = new FormData(e.target);
    const saveButton = e.submitter;
    const originalText = saveButton.textContent;
    saveButton.textContent = 'Uploading...';
    saveButton.disabled = true;

    try {
        const response = await fetch('add_banner.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) { throw new Error(`Server responded with non-200 status: ${response.status}`); }

        let data;
        try {
            data = await response.json();
        } catch (e) {
            console.error('JSON Parsing Error in handleAddBanner:', e);
            alert('Operation failed: Non-JSON response received. Check PHP logs.');
            return;
        }

        if (data.status === 'success') {
            alert('Banner added successfully! The page will now refresh.');
            closeModal('addBannerModal');
            window.location.reload(); 
        } else {
            console.error('Add failed:', data.message || 'Unknown error');
            alert('Failed to add banner: ' + (data.message || 'Server error.'));
        }

    } catch (error) {
        console.error('Network error during add banner:', error);
        alert('A network error occurred during banner upload. Check console for details.');
    } finally {
        saveButton.textContent = originalText;
        saveButton.disabled = false;
    }
}


/**
 * Opens the Edit Banner modal and populates the form fields.
 */
window.openEditBannerModal = function(bannerId) {
    const banner = bannersData.find(b => b.id == bannerId);

    if (!banner) {
        alert('Banner data not found in local storage!');
        return;
    }

    document.getElementById('editBannerId').value = banner.id;
    document.getElementById('editBannerTitle').value = banner.title;
    document.getElementById('editBannerTargetUrl').value = banner.url;

    const currentImgElement = document.getElementById('currentBannerImage');
    const editImageInput = document.getElementById('editBannerImage');
    
    currentImgElement.src = banner.image_path;
    currentImgElement.style.display = 'block';
    
    editImageInput.value = null; 
    
    // Set the preview image
    const preview = document.getElementById('editBannerImagePreview');
    preview.innerHTML = `<img src="${banner.image_path}" alt="Current Image" style="max-width: 100%; max-height: 100%; object-fit: contain;" />`;

    openModal('editBannerModal');
}

/**
 * Handles the Edit Banner form submission.
 */
async function handleEditBanner(e) {
    e.preventDefault();

    const bannerId = document.getElementById('editBannerId').value;
    const title = document.getElementById('editBannerTitle').value.trim();
    const url = document.getElementById('editBannerTargetUrl').value.trim();
    
    if (!bannerId) {
         // This check is added for local debugging, though PHP should catch it.
         console.error('Local Check Failed: Banner ID is missing before sending data.');
         alert('Cannot update: Banner ID is missing.');
         return;
    }
    
    if (!title || !url) {
        alert('Title and URL are required.');
        return;
    }

    const formData = new FormData(e.target);
    
    const saveButton = e.submitter;
    const originalText = saveButton.textContent;
    saveButton.textContent = 'Updating...';
    saveButton.disabled = true;

    try {
        const response = await fetch('update_banner.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) { throw new Error(`Server responded with non-200 status: ${response.status}`); }

        let data;
        try {
            data = await response.json();
        } catch (e) {
            console.error('JSON Parsing Error in handleEditBanner:', e);
            alert('Operation failed: Non-JSON response received. Check PHP logs or the Network tab response.');
            return;
        }

        if (data.status === 'success') {
            alert('Banner updated successfully!');
            closeModal('editBannerModal');
            
            // Update the local bannersData with the changes
            const bannerIndex = bannersData.findIndex(b => String(b.id) === String(bannerId));
            if (bannerIndex !== -1) {
                bannersData[bannerIndex].title = title;
                bannersData[bannerIndex].url = url;
                if (data.image_path) {
                    bannersData[bannerIndex].image_path = data.image_path;
                }
            }
            
            // Re-render the grid to reflect changes immediately
            renderBannersGrid(bannersData);

        } else {
            const errorMsg = data.debug_error || data.message || 'Server error.';
            console.error('Update failed:', errorMsg);
            alert('Failed to update banner: ' + errorMsg);
        }

    } catch (error) {
        console.error('Network error during banner update:', error);
        alert('A network error occurred during save. Check console for details.');
    } finally {
        saveButton.textContent = originalText;
        saveButton.disabled = false;
    }
}


/**
 * Opens the Delete Banner confirmation modal.
 */
window.openDeleteBannerModal = function(bannerId) {
    bannerToDeleteId = bannerId; 
    openModal('deleteConfirmationModal');
}

/**
 * Handles the Banner deletion.
 */
async function handleDeleteBanner() {
    if (!bannerToDeleteId) return;

    const deleteButton = document.getElementById('confirmDeleteButton');
    const originalText = deleteButton.textContent;
    deleteButton.textContent = 'Deleting...';
    deleteButton.disabled = true;

    try {
        const formData = new FormData();
        formData.append('id', bannerToDeleteId);

        const response = await fetch('delete_banner.php', {
            method: 'POST',
            body: formData
        });

        if (!response.ok) { throw new Error(`Server responded with non-200 status: ${response.status}`); }

        let data;
        try {
            data = await response.json();
        } catch (e) {
            console.error('JSON Parsing Error in handleDeleteBanner:', e);
            alert('Deletion failed: Non-JSON response received. Check PHP logs.');
            return;
        }

        if (data.status === 'success') {
            alert('Banner deleted successfully!');
            closeModal('deleteConfirmationModal');
            
            // Update the local bannersData array and re-render the grid
            bannersData = bannersData.filter(b => String(b.id) !== String(bannerToDeleteId));
            renderBannersGrid(bannersData);
            
        } else {
            console.error('Delete failed:', data.message || 'Unknown error');
            alert('Failed to delete banner: ' + (data.message || 'Server error.'));
        }

    } catch (error) {
        console.error('Network error during delete:', error);
        alert('A network error occurred during delete. Check console for details.');
    } finally {
        deleteButton.textContent = originalText;
        deleteButton.disabled = false;
        bannerToDeleteId = null;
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