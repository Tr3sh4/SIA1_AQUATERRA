        // ============================================
        // MODAL FUNCTIONS
        // ============================================
        function openModal(id) { 
            document.getElementById(id).style.display = 'block'; 
            document.body.style.overflow = 'hidden';
        }
        
        function closeModal(id) { 
            document.getElementById(id).style.display = 'none'; 
            document.body.style.overflow = 'auto';
        }

        // Close modal when clicking outside
        window.onclick = function(event) {
            const modals = document.getElementsByClassName('modal');
            for (let modal of modals) {
                if (event.target == modal) {
                    modal.style.display = 'none';
                    document.body.style.overflow = 'auto';
                }
            }
        }

        // ============================================
        // DROPDOWN FUNCTIONS
        // ============================================
        function toggleDropdown(id) {
            const el = document.getElementById(id);
            const allDropdowns = document.querySelectorAll('.dropdown-menu');
            
            allDropdowns.forEach(dropdown => {
                if (dropdown.id !== id) {
                    dropdown.style.display = 'none';
                }
            });
            
            el.style.display = el.style.display === 'block' ? 'none' : 'block';
        }

        // ============================================
        // PRODUCT MANAGEMENT FUNCTIONS
        // ============================================
        function openEditModal(id, name, category, subcategory, price, stock, description) {
            document.getElementById('editProductId').value = id;
            document.getElementById('editProductName').value = name;
            document.getElementById('editProductCategory').value = category;
            document.getElementById('editProductSubcategory').value = subcategory;
            document.getElementById('editProductPrice').value = price;
            document.getElementById('editProductStock').value = stock;
            document.getElementById('editProductDescription').value = description;
            openModal('editProductModal');
        }

        function confirmDelete(id) {
            if (confirm("Are you sure you want to delete this product? This action cannot be undone.")) {
                window.location.href = "delete_product.php?id=" + id;
            }
        }

        function confirmStatusChange(id, actionText) {
            if (confirm(`Are you sure you want to ${actionText.toLowerCase()} this product?`)) {
                let action = actionText.toLowerCase() === 'deactivate' ? 'deactivate' : 'activate';
                window.location.href = `deactivate_product.php?id=${id}&action=${action}`;
            }
        }

        // ============================================
        // FILTER & SEARCH FUNCTIONS
        // ============================================
        function filterTable() {
            const searchVal = document.getElementById('productSearch').value.toLowerCase();
            const categoryVal = document.getElementById('categoryFilter').value.toLowerCase();
            const statusVal = document.getElementById('statusFilter').value.toLowerCase();

            const tableBody = document.getElementById('productTableBody');
            const rows = tableBody.getElementsByTagName('tr');
            let visibleRowCount = 0;

            for (let i = 0; i < rows.length; i++) {
                const row = rows[i];
                
                if (row.id === 'no-products-row' || row.classList.contains('empty-state-row')) {
                    continue;
                }

                const name = row.cells[1].textContent.toLowerCase();
                const category = row.cells[2].textContent.toLowerCase();
                const status = row.dataset.status ? row.dataset.status.toLowerCase() : 'active';
                
                const matchesSearch = name.includes(searchVal) || category.includes(searchVal);
                const matchesCategory = (categoryVal === "" || category === categoryVal);
                const matchesStatus = (statusVal === "" || status === statusVal);

                if (matchesSearch && matchesCategory && matchesStatus) {
                    row.style.display = "";
                    visibleRowCount++;
                } else {
                    row.style.display = "none";
                }
            }
            
            // Handle "No products found" message
            let noProductsRow = document.getElementById('no-products-row');
            
            if (!noProductsRow) {
                const row = tableBody.insertRow();
                row.id = 'no-products-row';
                row.className = 'empty-state-row';
                const cell = row.insertCell();
                cell.colSpan = 7;
                cell.innerHTML = '<span class="material-icons-outlined">inventory_2</span><div>No products found matching your criteria</div>';
                noProductsRow = row;
            }
            
            noProductsRow.style.display = visibleRowCount === 0 ? "" : "none";
        }

        function resetFilters() {
            document.getElementById('productSearch').value = '';
            document.getElementById('categoryFilter').value = '';
            document.getElementById('statusFilter').value = '';
            filterTable();
        }

        // ============================================
        // SIDEBAR FUNCTIONS
        // ============================================
        function openSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            
            sidebar.classList.add('active');
            if (overlay) {
                overlay.classList.add('active');
            }
        }

        function closeSidebar() {
            const sidebar = document.getElementById('sidebar');
            const overlay = document.querySelector('.sidebar-overlay');
            
            sidebar.classList.remove('active');
            if (overlay) {
                overlay.classList.remove('active');
            }
        }

        // ============================================
        // INITIALIZATION
        // ============================================
        document.addEventListener('DOMContentLoaded', () => {
            // Hide empty state if products exist
            const tableBody = document.getElementById('productTableBody');
            const rows = tableBody.getElementsByTagName('tr');
            const noProductsRow = document.getElementById('no-products-row');

            if (rows.length > 0 && noProductsRow) {
                let actualProductRows = 0;
                for (let i = 0; i < rows.length; i++) {
                    if (rows[i].id !== 'no-products-row' && !rows[i].classList.contains('empty-state-row')) {
                        actualProductRows++;
                    }
                }
                if (actualProductRows > 0) {
                    noProductsRow.style.display = "none";
                }
            }

            // Add loading state to forms
            const forms = document.querySelectorAll('form');
            forms.forEach(form => {
                form.addEventListener('submit', function(e) {
                    const submitBtn = this.querySelector('button[type="submit"]');
                    if (submitBtn) {
                        submitBtn.disabled = true;
                        const originalHTML = submitBtn.innerHTML;
                        submitBtn.innerHTML = '<span class="material-icons-outlined" style="animation: spin 1s linear infinite;">sync</span> Processing...';
                        
                        setTimeout(() => {
                            submitBtn.disabled = false;
                            submitBtn.innerHTML = originalHTML;
                        }, 3000);
                    }
                });
            });
        });

        // ============================================
        // KEYBOARD SHORTCUTS
        // ============================================
        document.addEventListener('keydown', function(e) {
            // Escape key closes modals, dropdowns, and sidebar
            if (e.key === 'Escape') {
                // Close modals
                const modals = document.getElementsByClassName('modal');
                for (let modal of modals) {
                    modal.style.display = 'none';
                }
                document.body.style.overflow = 'auto';
                
                // Close dropdowns
                const dropdowns = document.querySelectorAll('.dropdown-menu');
                dropdowns.forEach(dropdown => {
                    dropdown.style.display = 'none';
                });
                
                // Close sidebar on mobile
                closeSidebar();
            }
            
            // Ctrl/Cmd + K for search focus
            if ((e.ctrlKey || e.metaKey) && e.key === 'k') {
                e.preventDefault();
                document.getElementById('productSearch').focus();
            }
            
            // Ctrl/Cmd + N for new product
            if ((e.ctrlKey || e.metaKey) && e.key === 'n' && !e.target.matches('input, textarea')) {
                e.preventDefault();
                openModal('addProductModal');
            }
        });

        // ============================================
        // ALERT SYSTEM
        // ============================================
        function showAlert(message, type = 'success') {
            const alertDiv = document.createElement('div');
            alertDiv.className = `alert alert-${type}`;
            alertDiv.style.cssText = `
                position: fixed;
                top: 90px;
                right: 30px;
                z-index: 9999;
                min-width: 300px;
                padding: 18px 24px;
                border-radius: 12px;
                display: flex;
                align-items: center;
                gap: 14px;
                animation: slideInRight 0.3s ease;
                box-shadow: var(--shadow-lg);
            `;
            
            if (type === 'success') {
                alertDiv.style.background = 'linear-gradient(135deg, rgba(16, 185, 129, 0.15) 0%, rgba(5, 150, 105, 0.15) 100%)';
                alertDiv.style.border = '2px solid rgba(16, 185, 129, 0.3)';
                alertDiv.style.color = 'var(--action-success)';
            } else {
                alertDiv.style.background = 'linear-gradient(135deg, rgba(239, 68, 68, 0.15) 0%, rgba(220, 38, 38, 0.15) 100%)';
                alertDiv.style.border = '2px solid rgba(239, 68, 68, 0.3)';
                alertDiv.style.color = 'var(--action-danger)';
            }
            
            alertDiv.innerHTML = `
                <span class="material-icons-outlined" style="font-size: 24px;">${type === 'success' ? 'check_circle' : 'error'}</span>
                <span>${message}</span>
            `;
            
            document.body.appendChild(alertDiv);
            
            setTimeout(() => {
                alertDiv.style.animation = 'slideOutRight 0.3s ease';
                setTimeout(() => alertDiv.remove(), 300);
            }, 5000);
        }

        // Check for success/error messages in URL
        const urlParams = new URLSearchParams(window.location.search);
        if (urlParams.get('success')) {
            showAlert(urlParams.get('message') || 'Operation completed successfully!', 'success');
            window.history.replaceState({}, document.title, window.location.pathname);
        } else if (urlParams.get('error')) {
            showAlert(urlParams.get('message') || 'An error occurred. Please try again.', 'error');
            window.history.replaceState({}, document.title, window.location.pathname);
        }

        // ============================================
        // ANIMATIONS
        // ============================================
        const style = document.createElement('style');
        style.textContent = `
            @keyframes spin {
                from { transform: rotate(0deg); }
                to { transform: rotate(360deg); }
            }
            
            @keyframes slideInRight {
                from {
                    opacity: 0;
                    transform: translateX(100%);
                }
                to {
                    opacity: 1;
                    transform: translateX(0);
                }
            }
            
            @keyframes slideOutRight {
                from {
                    opacity: 1;
                    transform: translateX(0);
                }
                to {
                    opacity: 0;
                    transform: translateX(100%);
                }
            }
        `;
        document.head.appendChild(style);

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