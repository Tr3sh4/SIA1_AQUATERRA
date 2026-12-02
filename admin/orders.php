<?php
session_start();

// Redirect to login if not logged in
if (!isset($_SESSION['loggedIn']) || !$_SESSION['loggedIn']) {
    header("Location: login.php");
    exit;
}

// Connect to database
$requirePath = __DIR__ . '/../config/db_connect.php';
if (file_exists($requirePath)) require_once $requirePath; else require_once __DIR__ . '/../customer/config.php';
require_once __DIR__ . '/../includes/returns_helpers.php';
if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}

$ensureConn = $conn; // alias to keep coding style consistent
ensure_returns_schema($ensureConn);

$userName = $_SESSION['first_name'] ?? 'Admin';

// Fetch order statistics
$statsQuery = "SELECT 
    COUNT(*) as total_orders,
    SUM(CASE WHEN status = 'Pending' THEN 1 ELSE 0 END) as pending,
    SUM(CASE WHEN status = 'Processing' THEN 1 ELSE 0 END) as processing,
    SUM(CASE WHEN status = 'Shipped' THEN 1 ELSE 0 END) as shipped,
    SUM(CASE WHEN status = 'Delivered' THEN 1 ELSE 0 END) as delivered
FROM orders";
$statsResult = $conn->query($statsQuery);
$stats = $statsResult->fetch_assoc();

// Fetch all return/refund requests
$requests = [];
$requestSql = "
    SELECT rr.*, o.full_name, o.order_code
    FROM return_requests rr
    JOIN orders o ON rr.order_id = o.order_code 
    ORDER BY rr.request_date DESC
";
$requestResult = $conn->query($requestSql);
if ($requestResult->num_rows > 0) {
    while ($row = $requestResult->fetch_assoc()) {
        $requests[] = $row;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <title>Order Management - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet" />
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet" />
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="orders.css?v=<?= time() ?>">
    
</head>
<body class="dark-theme">
    <div class="grid-container">
        <header class="header">
            <div class="menu-icon" onclick="openSidebar()">
                <span class="material-icons-outlined">menu</span>
            </div>
            <div class="header-left"></div>
            <div class="header-right">
                <div class="header-icon" id="notification-icon" onclick="toggleDropdown('notificationDropdown')">
                    <span class="material-icons-outlined">notifications</span>
                    <span class="notification-badge" style="display:none">0</span>
                </div>
                <div class="header-icon" id="profile-icon" onclick="toggleDropdown('profileDropdown')">
                    <span class="material-icons-outlined">account_circle</span>
                </div>
            </div>
        </header>

        <?php include __DIR__ . '/includes/notification_panel.php'; ?>

        <div id="profileDropdown" class="dropdown-menu">
            <div class="dropdown-content">
                <div class="profile-info">
                    <img src="assets/default-avatar.png" alt="Profile" class="profile-avatar">
                    <div>
                        <h4 style="margin: 0; color: var(--text-color);"><?php echo $userName; ?></h4>
                        <p style="font-size: 0.9em; color: var(--text-secondary); margin: 0;">Administrator</p>
                    </div>
                </div>
                <hr>
                <a href="profile_admin.php"><span class="material-icons-outlined">account_circle</span> My Profile</a>
                <a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a>
                <a href="logout.php" class="logout"><span class="material-icons-outlined">logout</span> Logout</a>
            </div>
        </div>

        <aside id="sidebar">
    <div class="sidebar-title">
        <div class="sidebar-brand">
            <span class="material-icons-outlined">storefront</span> Admin Panel
        </div>
        <span class="material-icons-outlined close-icon" onclick="closeSidebar()">close</span>
    </div>
    <ul class="sidebar-list">
        <li class="sidebar-list-item <?php echo ($current_page == 'dashboard.php' ? 'active' : ''); ?>">
            <a href="dashboard.php"><span class="material-icons-outlined">dashboard</span> Dashboard</a>
        </li>
        <li class="sidebar-list-item <?php echo ($current_page == 'products_admin.php' ? 'active' : ''); ?>">
            <a href="products_admin.php"><span class="material-icons-outlined">inventory_2</span> Product</a>
        </li>
        <li class="sidebar-list-item <?php echo ($current_page == 'inventory.php' ? 'active' : ''); ?>">
            <a href="inventory.php"><span class="material-icons-outlined">leaderboard</span> Inventory</a>
        </li>
        
        <li class="sidebar-list-item <?php echo ($current_page == 'orders.php' ? 'active' : ''); ?>" id="orders-link">
            <a href="orders.php">
                <span class="material-icons-outlined">shopping_cart</span> Orders
            </a>
        </li>
        
        <li class="sidebar-list-item" id="returns-link">
            <a href="#" onclick="showContent('return-requests-content', this)"><span class="material-icons-outlined">undo</span> Returns/Refunds</a>
        </li>
        
        <li class="sidebar-list-item <?php echo ($current_page == 'users.php' ? 'active' : ''); ?>">
            <a href="users.php"><span class="material-icons-outlined">group</span> Users</a>
        </li>
        <li class="sidebar-list-item <?php echo ($current_page == 'reviews.php' ? 'active' : ''); ?>">
            <a href="reviews.php"><span class="material-icons-outlined">rate_review</span> Reviews</a>
        </li>
        <li class="sidebar-list-item <?php echo ($current_page == 'reports.php' ? 'active' : ''); ?>">
            <a href="reports.php"><span class="material-icons-outlined">bar_chart</span> Reports</a>
        </li>
        <li class="sidebar-list-item <?php echo ($current_page == 'cms.php' ? 'active' : ''); ?>">
            <a href="cms.php"><span class="material-icons-outlined">web</span> CMS</a>
        </li>
        <li class="sidebar-list-item <?php echo ($current_page == 'settings.php' ? 'active' : ''); ?>">
            <a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a>
        </li>
    </ul>
</aside>

        <main class="main-container">
            <section id="orders-content" class="content-section active">
                <div class="main-title">
                    <h2>ORDER MANAGEMENT</h2>
                </div>
                <p>View and manage all customer orders. Update order status, print invoices, and process returns efficiently.</p>

                <!-- Stats Cards -->
                <div class="stats-grid">
                    <div class="stat-card total">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?= $stats['total_orders'] ?></div>
                                <div class="stat-label">Total Orders</div>
                            </div>
                            <div class="stat-icon">
                                <span class="material-icons-outlined">shopping_bag</span>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card pending">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?= $stats['pending'] ?></div>
                                <div class="stat-label">Pending</div>
                            </div>
                            <div class="stat-icon">
                                <span class="material-icons-outlined">schedule</span>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card processing">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?= $stats['processing'] ?></div>
                                <div class="stat-label">Processing</div>
                            </div>
                            <div class="stat-icon">
                                <span class="material-icons-outlined">autorenew</span>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card shipped">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?= $stats['shipped'] ?></div>
                                <div class="stat-label">Shipped</div>
                            </div>
                            <div class="stat-icon">
                                <span class="material-icons-outlined">local_shipping</span>
                            </div>
                        </div>
                    </div>
                    <div class="stat-card delivered">
                        <div class="stat-header">
                            <div>
                                <div class="stat-value"><?= $stats['delivered'] ?></div>
                                <div class="stat-label">Delivered</div>
                            </div>
                            <div class="stat-icon">
                                <span class="material-icons-outlined">check_circle</span>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Filters -->
                <div class="filter-container">
                    <div class="filter-header">
                        <h3><span class="material-icons-outlined">filter_list</span> Filter Orders</h3>
                    </div>
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="orderSearch">Search</label>
                            <input type="text" id="orderSearch" class="filter-input" placeholder="Order ID, Customer, or Payment Method..." onkeyup="filterTable('ordersTableBody')">
                        </div>
                        <div class="filter-group">
                            <label for="orderDateFilter">Date Range</label>
                            <select id="orderDateFilter" class="filter-select" onchange="filterTable('ordersTableBody')">
                                <option value="">All Dates</option>
                                <option value="today">Today</option>
                                <option value="yesterday">Yesterday</option>
                                <option value="last7days">Last 7 Days</option>
                                <option value="thismonth">This Month</option>
                            </select>
                        </div>
                        <div class="filter-group">
                            <label for="orderStatusFilter">Status</label>
                            <select id="orderStatusFilter" class="filter-select" onchange="filterTable('ordersTableBody')">
                                <option value="">All Statuses</option>
                                <option value="Pending">Pending</option>
                                <option value="Processing">Processing</option>
                                <option value="Shipped">Shipped</option>
                                <option value="Delivered">Delivered</option>
                                <option value="Cancelled">Cancelled</option>
                            </select>
                        </div>
                        <button class="reset-btn" onclick="resetFilters('ordersTableBody')">
                            <span class="material-icons-outlined">refresh</span>
                        </button>
                    </div>
                </div>

                <!-- Orders Table -->
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Total</th>
                                <th>Payment</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="ordersTableBody">
                            <?php
                            $sql = "SELECT * FROM orders ORDER BY order_date DESC";
                            $result = $conn->query($sql);

                            if ($result->num_rows > 0) {
                                while ($row = $result->fetch_assoc()) {
                                    $statusClass = strtolower($row['status']);
                                    $paymentLabel = htmlspecialchars($row['payment_mode']);
                                    if (!empty($row['payment_reference'])) {
                                        $paymentLabel .= "<br><small class='payment-ref'>Ref: " . htmlspecialchars($row['payment_reference']) . "</small>";
                                    }
                                    echo "<tr data-order-id='{$row['id']}'>
                                        <td><strong>{$row['order_code']}</strong></td>
                                        <td>{$row['full_name']}</td>
                                        <td><strong>₱" . number_format($row['total'], 2) . "</strong></td>
                                        <td>{$paymentLabel}</td>
                                        <td><span class='status-badge status-{$statusClass}'>{$row['status']}</span></td>
                                        <td>" . date("M d, Y H:i", strtotime($row['order_date'])) . "</td>
                                        <td>
                                            <button class='btn-view' onclick='viewOrder({$row['id']})'>
                                                <span class='material-icons-outlined' style='font-size: 16px;'>visibility</span>
                                                View
                                            </button>
                                            <button class='btn-print' onclick='printInvoice({$row['id']})'>
                                                <span class='material-icons-outlined' style='font-size: 16px;'>print</span>
                                                Print
                                            </button>
                                        </td>
                                    </tr>";
                                }
                            } else {
                                echo "<tr><td colspan='7'>
                                    <div class='empty-state'>
                                        <span class='material-icons-outlined'>inbox</span>
                                        <p><strong>No orders found</strong></p>
                                        <p style='font-size: 14px;'>Orders will appear here once customers place them.</p>
                                    </div>
                                </td></tr>";
                            }
                            ?>
                        </tbody>
                    </table>
                </div>
            </section>

            <section id="return-requests-content" class="content-section">
                <div class="main-title">
                    <h2>RETURN & REFUND REQUESTS</h2>
                </div>
                <p>Manage customer requests for returns and refunds. Review details and update request status promptly.</p>

                <!-- Filters -->
                <div class="filter-container">
                    <div class="filter-header">
                        <h3><span class="material-icons-outlined">filter_list</span> Filter Requests</h3>
                    </div>
                    <div class="filter-grid">
                        <div class="filter-group">
                            <label for="requestSearch">Search</label>
                            <input type="text" id="requestSearch" class="filter-input" placeholder="Request ID, Order Code, or Customer..." onkeyup="filterTable('requestsTableBody')">
                        </div>
                        <div class="filter-group">
                            <label for="requestStatusFilter">Status</label>
                            <select id="requestStatusFilter" class="filter-select" onchange="filterTable('requestsTableBody')">
                                <option value="">All Statuses</option>
                                <option value="Requested">Requested</option>
                                <option value="Approved">Approved</option>
                                <option value="Rejected">Rejected</option>
                            </select>
                        </div>
                        <div class="filter-group"></div>
                        <button class="reset-btn" onclick="resetFilters('requestsTableBody')">
                            <span class="material-icons-outlined">refresh</span>
                        </button>
                    </div>
                </div>

                <!-- Requests Table -->
                <div class="data-table-container">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>Request ID</th>
                                <th>Order Code</th>
                                <th>Customer</th>
                                <th>Reason</th>
                                <th>Request Date</th>
                                <th>Status</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody id="requestsTableBody">
                            <?php if (!empty($requests)): ?>
                                <?php foreach ($requests as $request): 
                                    $statusClass = strtolower($request['status']);
                                ?>
                                <tr data-request-id="<?= $request['id'] ?>">
                                    <td><strong>#<?= $request['id'] ?></strong></td>
                                    <td><?= $request['order_id'] ?></td>
                                    <td><?= htmlspecialchars($request['full_name']) ?></td>
                                    <td title="<?= htmlspecialchars($request['reason']) ?>">
                                        <?= htmlspecialchars(substr($request['reason'], 0, 50)) . (strlen($request['reason']) > 50 ? '...' : '') ?>
                                    </td>
                                    <td><?= date("M d, Y H:i", strtotime($request['request_date'])) ?></td>
                                    <td><span class='status-badge status-<?= $statusClass ?>'><?= $request['status'] ?></span></td>
                                    <td>
                                        <?php if ($request['status'] == 'Requested' || $request['status'] == 'Processing'): ?>
                                        <button class='btn-approve' data-id='<?= $request['id'] ?>' data-status='Approved'>
                                            <span class='material-icons-outlined' style='font-size: 16px;'>check</span>
                                            Approve
                                        </button>
                                        <button class='btn-reject' data-id='<?= $request['id'] ?>' data-status='Rejected'>
                                            <span class='material-icons-outlined' style='font-size: 16px;'>close</span>
                                            Reject
                                        </button>
                                        <?php else: ?>
                                        <span class='status-badge status-<?= $statusClass ?>'>
                                            <span class='material-icons-outlined' style='font-size: 14px;'>lock</span>
                                            Finalized
                                        </span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr><td colspan='7'>
                                    <div class='empty-state'>
                                        <span class='material-icons-outlined'>assignment_return</span>
                                        <p><strong>No return/refund requests</strong></p>
                                        <p style='font-size: 14px;'>Customer requests will appear here for your review.</p>
                                    </div>
                                </td></tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </section>
        </main>
    </div>

    <!-- View Order Modal -->
    <div id="viewOrderModal" class="modal">
        <div class="modal-content">
            <span class="close-btn" onclick="closeModal('viewOrderModal')">&times;</span>
            <h3>Order Details</h3>
            <div id="orderDetailsContent"></div>
        </div>
    </div>

    <script src="common.js"></script>
    <script src="orders.js"></script>

    <script>
        function updateOrderStatus(orderId) {
    const select = document.getElementById('orderStatusUpdate');
    const newStatus = select.value;

    fetch('update_order_status.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ orderId: orderId, status: newStatus })
    })
    .then(res => res.json())
    .then(data => {
        if (data.success) {
            alert('✅ Order status updated!');

            // Update status badge in modal
            const badge = document.querySelector('#orderStatusUpdate');
            badge.value = newStatus;

            // Update status badge in orders table if exists
            const row = document.querySelector(`tr[data-order-id="${orderId}"]`);
            if (row) {
                const statusSpan = row.querySelector('.status-badge');
                statusSpan.textContent = newStatus;
                statusSpan.className = 'status-badge status-' + newStatus.toLowerCase();
            }
        } else {
            alert('⚠️ ' + data.message);
        }
    })
    .catch(err => {
        console.error(err);
        alert('⚠️ Something went wrong!');
    });
}
// Enhanced filter function with animations
    function filterTable(tableBodyId) {
        const searchInput = tableBodyId === 'ordersTableBody' 
            ? document.getElementById('orderSearch').value.toLowerCase()
            : document.getElementById('requestSearch').value.toLowerCase();
        
        const statusFilter = tableBodyId === 'ordersTableBody'
            ? document.getElementById('orderStatusFilter').value.toLowerCase()
            : document.getElementById('requestStatusFilter').value.toLowerCase();
        
        const dateFilter = tableBodyId === 'ordersTableBody'
            ? document.getElementById('orderDateFilter').value
            : '';
        
        const table = document.getElementById(tableBodyId);
        const rows = table.getElementsByTagName('tr');
        
        for (let i = 0; i < rows.length; i++) {
            const row = rows[i];
            const cells = row.getElementsByTagName('td');
            
            if (cells.length > 0) {
                let showRow = true;
                
                // Search filter
                if (searchInput) {
                    const textContent = row.textContent.toLowerCase();
                    showRow = textContent.includes(searchInput);
                }
                
                // Status filter
                if (showRow && statusFilter) {
                    const statusCell = cells[4]; // Status column
                    const statusText = statusCell.textContent.toLowerCase();
                    showRow = statusText.includes(statusFilter);
                }
                
                // Date filter (for orders only)
                if (showRow && dateFilter && tableBodyId === 'ordersTableBody') {
                    const dateCell = cells[5]; // Date column
                    const rowDate = new Date(dateCell.textContent);
                    const today = new Date();
                    today.setHours(0, 0, 0, 0);
                    
                    switch(dateFilter) {
                        case 'today':
                            showRow = rowDate >= today;
                            break;
                        case 'yesterday':
                            const yesterday = new Date(today);
                            yesterday.setDate(yesterday.getDate() - 1);
                            showRow = rowDate >= yesterday && rowDate < today;
                            break;
                        case 'last7days':
                            const last7days = new Date(today);
                            last7days.setDate(last7days.getDate() - 7);
                            showRow = rowDate >= last7days;
                            break;
                        case 'thismonth':
                            showRow = rowDate.getMonth() === today.getMonth() && 
                                     rowDate.getFullYear() === today.getFullYear();
                            break;
                    }
                }
                
                row.style.display = showRow ? '' : 'none';
            }
        }
    }

    // Reset filters
    function resetFilters(tableBodyId) {
        if (tableBodyId === 'ordersTableBody') {
            document.getElementById('orderSearch').value = '';
            document.getElementById('orderStatusFilter').value = '';
            document.getElementById('orderDateFilter').value = '';
        } else {
            document.getElementById('requestSearch').value = '';
            document.getElementById('requestStatusFilter').value = '';
        }
        filterTable(tableBodyId);
    }
    function handleReturnAction(event) {
    const btn = event.currentTarget;
    const requestId = btn.getAttribute('data-id');
    const newStatus = btn.getAttribute('data-status');

    if (!requestId || !newStatus) return;

    fetch('return_actions.php', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({ request_id: requestId, status: newStatus })
})
.then(res => res.json())
.then(data => {
    if (data.success) {
        alert('✅ ' + data.message);

        const row = document.querySelector(`tr[data-request-id="${requestId}"]`);
        if (row) {
            const statusCell = row.querySelector('td:nth-child(6) .status-badge');
            statusCell.textContent = newStatus;
            statusCell.className = 'status-badge status-' + newStatus.toLowerCase();

            const actionCell = row.querySelector('td:nth-child(7)');
            actionCell.innerHTML = `<span class='status-badge status-${newStatus.toLowerCase()}'><span class='material-icons-outlined' style='font-size:14px;'>lock</span> Finalized</span>`;
        }
    } else {
        alert('⚠️ ' + data.message);
    }
})
.catch(err => {
    console.error(err);
    alert('⚠️ Could not connect to the server.');
});
    }
    
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('.btn-approve, .btn-reject')
        .forEach(btn => btn.addEventListener('click', handleReturnAction));
});
function filterRequests() {
    const searchInput = document.getElementById('requestSearch').value.toLowerCase();
    const statusFilter = document.getElementById('requestStatusFilter').value.toLowerCase();

    const table = document.getElementById('requestsTableBody');
    const rows = table.getElementsByTagName('tr');

    for (let i = 0; i < rows.length; i++) {
        const row = rows[i];
        const cells = row.getElementsByTagName('td');

        if (cells.length > 0) {
            let showRow = true;

            // Search filter
            if (searchInput) {
                showRow = row.textContent.toLowerCase().includes(searchInput);
            }

            // Status filter
            if (showRow && statusFilter) {
                const statusCell = cells[5]; // 6th column: Status
                const statusText = statusCell.textContent.toLowerCase();
                showRow = statusText === statusFilter;
            }

            row.style.display = showRow ? '' : 'none';
        }
    }
}

function viewOrder(orderId) {
    const modal = document.getElementById('viewOrderModal');
    const contentArea = document.getElementById('orderDetailsContent');

    contentArea.innerHTML = '<div style="text-align: center; padding: 20px;"><span class="material-icons-outlined rotating-icon" style="font-size: 30px;">autorenew</span><p>Loading details...</p></div>';
    modal.style.display = 'block';

    fetch(`fetch_order_details.php?id=${orderId}`)
        .then(response => {
            if (!response.ok) {
                // Check if the response is an error that needs to be read as text
                return response.text().then(text => Promise.reject(new Error(text)));
            }
            return response.text(); // Get the HTML content as text
        })
        .then(html => {
            // Insert the received HTML into the modal content area
            contentArea.innerHTML = html;
        })
        .catch(error => {
            console.error('Fetch error:', error);
            // Display a user-friendly error message
            contentArea.innerHTML = `<p class="error-message" style="text-align: center; color: var(--action-danger); padding: 20px;">
                                        ⚠️ Failed to load order details.
                                        <br>Error: ${error.message || 'Check console.'}
                                    </p>`;
        });
}
</script>
</body>
</html>
<?php $conn->close(); ?>