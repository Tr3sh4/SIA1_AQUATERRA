/**
 * inventory.js - Handles client-side logic for the Inventory Management page.
 */

const LOW_STOCK_THRESHOLD = 5; 
const productTableBody = document.getElementById('productTableBody');

// --- Global Functions (Sidebar, Modals, Dropdowns) ---

function openSidebar() {
    document.getElementById('sidebar').classList.add('active');
    document.querySelector('.sidebar-overlay').classList.add('active');
}

function closeSidebar() {
    document.getElementById('sidebar').classList.remove('active');
    document.querySelector('.sidebar-overlay').classList.remove('active');
}

function openModal(id) { 
    const modal = document.getElementById(id);
    modal.style.display = 'block'; 
    // Add event listener to close when clicking outside
    window.onclick = function(event) {
        if (event.target == modal) {
            closeModal(id);
        }
    }
}

function closeModal(id) { 
    document.getElementById(id).style.display = 'none'; 
    window.onclick = null; // Clear the outside-click listener
}

function openEditModal(id, name, category, subcategory, stock) {
    document.getElementById('inventoryProductId').value = id;
    document.getElementById('inventoryProductName').value = name;
    // Combine Category and Subcategory for display in the modal
    document.getElementById('inventoryProductCategory').value = category + (subcategory ? ' (' + subcategory + ')' : ''); 
    document.getElementById('inventoryProductStock').value = stock;
    openModal('editInventoryModal');
}

// --- Alert & Table Update Functions ---

/**
 * Shows a temporary success or error alert.
 * @param {string} type - 'success' or 'error'.
 * @param {string} message - The message to display.
 */
function showAlert(type, message) {
    const alert = document.getElementById(type === 'success' ? 'successAlert' : 'errorAlert');
    // Update the message content
    alert.querySelector('span:last-child').textContent = message; 
    
    // Use class-based visibility (assuming CSS handles the display/hide animation)
    alert.classList.add('show'); 
    alert.style.display = 'flex'; // Ensure initial display is flex for animation

    setTimeout(() => {
        alert.classList.remove('show');
        setTimeout(() => {
             alert.style.display = 'none'; // Fully hide after transition
        }, 500); // Wait for potential CSS transition time
    }, 4000);
}

/**
 * Dynamically updates the stock level and status badge in the table row.
 * @param {number} id - Product ID.
 * @param {number} newStock - The new stock level.
 */
function updateRowInTable(id, newStock) {
    const row = productTableBody.querySelector(`tr[data-product-id="${id}"]`);
    if (!row) return;

    // 1. Update the Data Attribute and Stock Level cell
    row.setAttribute('data-stock', newStock);
    row.cells[3].querySelector('strong').textContent = newStock;

    // 2. Update the Status Badge
    const statusCell = row.cells[4];
    let statusClass, statusText;

    if (newStock === 0) {
        statusClass = 'status-out';
        statusText = 'Out of Stock';
    } else if (newStock <= LOW_STOCK_THRESHOLD) {
        statusClass = 'status-low';
        statusText = 'Low Stock';
    } else {
        statusClass = 'status-in';
        statusText = 'In Stock';
    }
    
    // Replace the old status badge with the new one
    statusCell.innerHTML = `<span class='status-badge ${statusClass}'>${statusText}</span>`;
    
    // Re-apply filters to ensure the row remains visible or is hidden/shown correctly
    filterTable(); 
}

// --- Filtering and Search Functions (Optimized) ---

function filterTable() {
    const searchVal = document.getElementById('inventorySearch').value.toLowerCase();
    const categoryVal = document.getElementById('categoryFilter').value.toLowerCase();
    const subcategoryVal = document.getElementById('subcategoryFilter').value.toLowerCase();
    const statusVal = document.getElementById('statusFilter').value;
    
    const rows = productTableBody.querySelectorAll('tr');
    let visibleRowCount = 0;

    rows.forEach(row => {
        if (row.id === 'no-products-row') return;

        const name = row.cells[0].textContent.toLowerCase();
        const category = row.getAttribute('data-category').toLowerCase();
        // Use an empty string if subcategory is null/empty
        const subcategory = row.getAttribute('data-subcategory').toLowerCase() || ''; 
        const stock = parseInt(row.getAttribute('data-stock'));
        
        // 1. Match against Search Term (Name, Category, Subcategory)
        const matchesSearch = name.includes(searchVal) || category.includes(searchVal) || subcategory.includes(searchVal);
        
        // 2. Match against Dropdown Filters
        const matchesCategory = (categoryVal === "" || category === categoryVal);
        const matchesSubcategory = (subcategoryVal === "" || subcategory === subcategoryVal);
        
        // 3. Match against Stock Status
        let matchesStatus = true;
        if (statusVal === 'outofstock') {
            matchesStatus = (stock === 0);
        } else if (statusVal === 'lowstock') {
            matchesStatus = (stock > 0 && stock <= LOW_STOCK_THRESHOLD);
        } else if (statusVal === 'instock') {
            matchesStatus = (stock > LOW_STOCK_THRESHOLD);
        }
        
        // Final Visibility
        if (matchesSearch && matchesCategory && matchesSubcategory && matchesStatus) {
            row.style.display = "";
            visibleRowCount++;
        } else {
            row.style.display = "none";
        }
    });
    
    // Handle "No products found" message
    let noProductsRow = document.getElementById('no-products-row');
    if (!noProductsRow) {
        // Only create the row if it wasn't rendered by PHP (i.e., PHP found 0 products initially)
        // If PHP found products, this row won't exist until filterTable creates it.
        const row = productTableBody.insertRow();
        row.id = 'no-products-row';
        const cell = row.insertCell();
        cell.colSpan = 6;
        cell.innerHTML = '<div class="empty-state"><span class="material-icons-outlined">search_off</span><p>No products found matching your criteria</p></div>';
        noProductsRow = row;
    }
    
    noProductsRow.style.display = (visibleRowCount === 0) ? "" : "none";
}

// Reset Filters Function
function resetFilters() {
    document.getElementById('inventorySearch').value = '';
    document.getElementById('categoryFilter').value = '';
    document.getElementById('subcategoryFilter').value = '';
    document.getElementById('statusFilter').value = '';
    filterTable();
}

// --- DOM Content Loaded and Event Listeners ---

document.addEventListener('DOMContentLoaded', () => {
    // Initial check to hide the 'no-products-row' if products exist
    const rows = productTableBody.querySelectorAll('tr:not(#no-products-row)');
    const initialNoProductsRow = document.getElementById('no-products-row');
    if (rows.length > 0 && initialNoProductsRow) {
        initialNoProductsRow.style.display = 'none';
    }

    // --- Form submission handler (The core AJAX update logic) ---
    document.getElementById('editInventoryForm').addEventListener('submit', function(e) {
        e.preventDefault();
        
        const formData = new FormData(this);
        const productId = formData.get('inventoryProductId'); // Get the ID to update the row later
        const newStock = parseInt(formData.get('inventoryProductStock'));
        
        fetch(this.action, {
            method: 'POST',
            body: formData
        })
        .then(response => {
            if (!response.ok) {
                // Handle non-200 responses (e.g., 401, 500)
                throw new Error(`Server responded with status: ${response.status}`);
            }
            return response.json();
        })
        .then(data => {
            if (data.success) {
                // 1. Update the specific row in the HTML table
                updateRowInTable(productId, newStock); 
                // 2. Show success message
                showAlert('success', data.message || 'Stock updated successfully!');
                // 3. Close the modal
                closeModal('editInventoryModal');
            } else {
                // Show server-provided error message
                showAlert('error', data.message || 'Failed to update stock.');
            }
        })
        .catch(error => {
            console.error('Fetch Error:', error);
            showAlert('error', 'A network error occurred. Check the console for details.');
            closeModal('editInventoryModal');
        });
    });
});