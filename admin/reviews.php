<?php
session_start();

if (empty($_SESSION['loggedIn']) || strcasecmp($_SESSION['role'] ?? '', 'admin') !== 0) {
    header('Location: ../login.php');
    exit;
}

require_once __DIR__ . '/../config/db_connect.php';

function ensure_reviews_schema(mysqli $conn): void
{
    $createSql = "
        CREATE TABLE IF NOT EXISTS product_reviews (
            id INT AUTO_INCREMENT PRIMARY KEY,
            product_id INT NOT NULL,
            user_id INT NOT NULL,
            rating TINYINT NOT NULL,
            comment TEXT NOT NULL,
            status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'pending',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uniq_product_user (product_id, user_id),
            INDEX idx_product (product_id),
            INDEX idx_user (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    if (!$conn->query($createSql)) {
        error_log('product_reviews table creation failed: ' . $conn->error);
    }
    $statusCheck = $conn->query("SHOW COLUMNS FROM product_reviews LIKE 'status'");
    if ($statusCheck && $statusCheck->num_rows === 0) {
        if (!$conn->query("ALTER TABLE product_reviews ADD COLUMN status ENUM('pending','approved','blocked') NOT NULL DEFAULT 'pending' AFTER comment")) {
            error_log('product_reviews alter add status failed: ' . $conn->error);
        }
    }
    if ($statusCheck) {
        $statusCheck->free();
    }
}

ensure_reviews_schema($conn);

$statusCounts = [
    'pending' => 0,
    'approved' => 0,
    'blocked' => 0,
];
$totalReviews = 0;
$lastReviewedAt = null;

if ($countResult = $conn->query("SELECT status, COUNT(*) AS total FROM product_reviews GROUP BY status")) {
    while ($row = $countResult->fetch_assoc()) {
        $status = $row['status'] ?? 'pending';
        if (!isset($statusCounts[$status])) {
            $statusCounts[$status] = 0;
        }
        $statusCounts[$status] = (int) $row['total'];
        $totalReviews += (int) $row['total'];
    }
    $countResult->free();
}

$latestResult = $conn->query("
    SELECT updated_at
    FROM product_reviews
    ORDER BY updated_at DESC
    LIMIT 1
");
if ($latestResult && $latestResult->num_rows) {
    $latestRow = $latestResult->fetch_assoc();
    $lastReviewedAt = $latestRow['updated_at'];
}
if ($latestResult) {
    $latestResult->free();
}

$validStatuses = ['pending', 'approved', 'blocked', 'all'];
$statusFilter = $_GET['status'] ?? 'pending';
if (!in_array($statusFilter, $validStatuses, true)) {
    $statusFilter = 'pending';
}

$query = "
    SELECT pr.id, pr.product_id, pr.user_id, pr.rating, pr.comment, pr.status, pr.created_at, pr.updated_at,
           p.name AS product_name,
           CONCAT(u.first_name, ' ', u.last_name) AS user_name,
           u.email
    FROM product_reviews pr
    JOIN products p ON pr.product_id = p.id
    JOIN users u ON pr.user_id = u.id
";

if ($statusFilter !== 'all') {
    $query .= " WHERE pr.status = ? ";
}
$query .= " ORDER BY pr.created_at DESC";

if ($stmt = $conn->prepare($query)) {
    if ($statusFilter !== 'all') {
        $stmt->bind_param('s', $statusFilter);
    }
    $stmt->execute();
    $reviews = $stmt->get_result()->fetch_all(MYSQLI_ASSOC);
    $stmt->close();
} else {
    $reviews = [];
}

$adminName = $_SESSION['first_name'] ?? 'Admin';
$current_page = 'reviews.php';

?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Review Moderation - Admin Panel</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons+Outlined" rel="stylesheet">
    <link rel="stylesheet" href="style.css?v=<?= time() ?>">
    <link rel="stylesheet" href="dashboard.css?v=<?= time() ?>">
    <link rel="stylesheet" href="reviews.css?v=<?= time() ?>">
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
                        <h4 style="margin:0;"><?php echo htmlspecialchars($adminName); ?></h4>
                        <p style="margin:0;font-size:0.9em;">Administrator</p>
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
                <div class="sidebar-brand"><span class="material-icons-outlined">storefront</span> Admin Panel</div>
                <span class="material-icons-outlined close-icon" onclick="closeSidebar()">close</span>
            </div>
            <ul class="sidebar-list">
                <li class="sidebar-list-item"><a href="dashboard.php"><span class="material-icons-outlined">dashboard</span> Dashboard</a></li>
                <li class="sidebar-list-item"><a href="products_admin.php"><span class="material-icons-outlined">inventory_2</span> Product</a></li>
                <li class="sidebar-list-item"><a href="inventory.php"><span class="material-icons-outlined">leaderboard</span> Inventory</a></li>
                <li class="sidebar-list-item"><a href="orders.php"><span class="material-icons-outlined">shopping_cart</span> Orders</a></li>
                <li class="sidebar-list-item"><a href="users.php"><span class="material-icons-outlined">group</span> Users</a></li>
                <li class="sidebar-list-item active"><a href="reviews.php"><span class="material-icons-outlined">rate_review</span> Reviews</a></li>
                <li class="sidebar-list-item"><a href="reports.php"><span class="material-icons-outlined">bar_chart</span> Reports</a></li>
                <li class="sidebar-list-item"><a href="cms.php"><span class="material-icons-outlined">web</span> CMS</a></li>
                <li class="sidebar-list-item"><a href="settings.php"><span class="material-icons-outlined">settings</span> Settings</a></li>
            </ul>
        </aside>

        <main class="main-container fade-in-up" data-active-status="<?= htmlspecialchars($statusFilter) ?>">
            <section class="content-section active">
                <div class="page-head fade-in-up">
                    <div>
                        <div class="main-title">
                            <h2>Review Moderation</h2>
                        </div>
                        <p class="muted">Approve, block, or triage reviews to keep product feedback useful.</p>
                    </div>
                    <div id="statusFilterCard" class="filter-card fade-in-up delay-1">
                        <div>
                            <label for="status">Filter by status</label>
                            <p class="muted"><?= $totalReviews > 0 ? 'Showing filtered results' : 'No reviews yet' ?></p>
                        </div>
                        <form method="get">
                            <select id="status" name="status" onchange="this.form.submit()">
                                <option value="pending" <?= $statusFilter === 'pending' ? 'selected' : '' ?>>Pending</option>
                                <option value="approved" <?= $statusFilter === 'approved' ? 'selected' : '' ?>>Approved</option>
                                <option value="blocked" <?= $statusFilter === 'blocked' ? 'selected' : '' ?>>Blocked</option>
                                <option value="all" <?= $statusFilter === 'all' ? 'selected' : '' ?>>All</option>
                            </select>
                        </form>
                    </div>
                </div>

                <div class="main-cards reviews-summary">
                    <div class="card fade-in-up">
                        <span class="material-icons-outlined metric-icon">reviews</span>
                        <span class="metric-label">Total Reviews</span>
                        <span class="metric-value"><?= number_format($totalReviews) ?></span>
                        <span class="metric-sub">
                            <span class="material-icons-outlined" style="font-size:18px;">schedule</span>
                            <?= $lastReviewedAt ? 'Last update ' . htmlspecialchars(date('M j, Y g:i A', strtotime($lastReviewedAt))) : 'No activity yet' ?>
                        </span>
                    </div>
                    <div class="card fade-in-up delay-1">
                        <span class="material-icons-outlined metric-icon">hourglass_top</span>
                        <span class="metric-label">Pending</span>
                        <span class="metric-value"><?= number_format($statusCounts['pending']) ?></span>
                        <span class="metric-sub">Awaiting moderation</span>
                    </div>
                    <div class="card fade-in-up delay-2">
                        <span class="material-icons-outlined metric-icon">verified</span>
                        <span class="metric-label">Approved</span>
                        <span class="metric-value"><?= number_format($statusCounts['approved']) ?></span>
                        <span class="metric-sub">Visible to shoppers</span>
                    </div>
                    <div class="card fade-in-up delay-3">
                        <span class="material-icons-outlined metric-icon">report</span>
                        <span class="metric-label">Blocked</span>
                        <span class="metric-value"><?= number_format($statusCounts['blocked']) ?></span>
                        <span class="metric-sub">Hidden from storefront</span>
                    </div>
                </div>

                <?php if (empty($reviews)): ?>
                    <div class="empty-state fade-in-up delay-1">
                        <strong>No reviews found for this filter.</strong>
                        <?= $totalReviews === 0 ? 'Once customers share feedback, it will appear here for moderation.' : 'Try switching to another status tab to view more reviews.' ?>
                    </div>
                <?php else: ?>
                    <div class="reviews-table-container fade-in-up delay-1">
                        <table class="reviews-table">
                            <thead>
                                <tr>
                                    <th>Product</th>
                                    <th>User</th>
                                    <th>Rating</th>
                                    <th>Comment</th>
                                    <th>Status</th>
                                    <th>Submitted</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($reviews as $review): ?>
                                    <tr class="review-row" data-status="<?= htmlspecialchars($review['status']) ?>">
                                        <td data-label="Product">
                                            <strong><?= htmlspecialchars($review['product_name']) ?></strong><br>
                                            <span class="muted">#<?= (int)$review['product_id'] ?></span>
                                        </td>
                                        <td data-label="User">
                                            <?= htmlspecialchars($review['user_name'] ?? 'Customer') ?><br>
                                            <span class="muted"><?= htmlspecialchars($review['email'] ?? '') ?></span>
                                        </td>
                                        <td data-label="Rating">
                                            <?= str_repeat('★', (int)$review['rating']) . str_repeat('☆', 5 - (int)$review['rating']) ?>
                                        </td>
                                        <td data-label="Comment">
                                            <div class="review-comment"><?= nl2br(htmlspecialchars($review['comment'])) ?></div>
                                        </td>
                                        <td data-label="Status">
                                            <div class="status-stack">
                                                <span class="status-chip <?= htmlspecialchars($review['status']) ?>">
                                                    <span class="material-icons-outlined">
                                                        <?= $review['status'] === 'approved' ? 'verified' : ($review['status'] === 'blocked' ? 'block' : 'hourglass_top') ?>
                                                    </span>
                                                    <?= ucfirst($review['status']) ?>
                                                </span>
                                                <span class="status-meta muted">
                                                    <span class="material-icons-outlined">schedule</span>
                                                    Updated <?= htmlspecialchars(date('M j, Y H:i', strtotime($review['updated_at']))) ?>
                                                </span>
                                            </div>
                                        </td>
                                        <td data-label="Submitted"><?= htmlspecialchars(date('M j, Y H:i', strtotime($review['created_at']))) ?></td>
                                        <td data-label="Actions">
                                            <div class="review-actions">
                                                <form method="post" action="update_review_status.php">
                                                    <input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>">
                                                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                                                    <button type="submit" name="action" value="approved" class="approve">Approve</button>
                                                </form>
                                                <form method="post" action="update_review_status.php">
                                                    <input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>">
                                                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                                                    <button type="submit" name="action" value="pending" class="pending">Set Pending</button>
                                                </form>
                                                <form method="post" action="update_review_status.php">
                                                    <input type="hidden" name="review_id" value="<?= (int)$review['id'] ?>">
                                                    <input type="hidden" name="redirect" value="<?= htmlspecialchars($_SERVER['REQUEST_URI']) ?>">
                                                    <button type="submit" name="action" value="blocked" class="block">Block</button>
                                                </form>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php endif; ?>
            </section>
        </main>
    </div>

    <script src="common.js?v=<?= time() ?>"></script>
    <script>
    (function(){
        const STATUS_CONFIG = {
            pending: {
                colors: ['rgba(77, 145, 255, 0.38)', '#4C8DFF'],
                icon: 'hourglass_top',
                label: 'Pending Review',
                description: 'Awaiting moderator decision – new submissions appear here.',
                empty: 'No pending reviews right now. Customers will see their review once you approve it.'
            },
            approved: {
                colors: ['rgba(38, 198, 218, 0.38)', '#26C6DA'],
                icon: 'verified',
                label: 'Approved Reviews',
                description: 'Live on the storefront – visible to shoppers browsing your products.',
                empty: 'You haven’t approved any reviews yet. Approve pending reviews to feature customer feedback.'
            },
            blocked: {
                colors: ['rgba(240, 98, 146, 0.38)', '#F06292'],
                icon: 'block',
                label: 'Blocked Reviews',
                description: 'Hidden from customers – typically spam, offensive, or off-topic content.',
                empty: 'No blocked reviews. Keep an eye on customer feedback and only block if necessary.'
            },
            all: {
                colors: ['rgba(139, 92, 246, 0.38)', '#8B5CF6'],
                icon: 'auto_awesome_motion',
                label: 'All Reviews',
                description: 'Full moderation log grouped by newest first.',
                empty: 'No reviews yet. Encourage customers to share their experience with your products.'
            },
        };

        document.addEventListener('DOMContentLoaded', () => {
            const filterSelect = document.getElementById('status');
            const body = document.body;
        const summaryCards = document.querySelectorAll('.reviews-summary .card');
        const cardsWrapper = document.querySelector('.reviews-summary');
            const reviewRows = document.querySelectorAll('.review-row');
            const emptyState = document.querySelector('.empty-state');
            const emptyDesc = emptyState?.querySelector('.empty-body');
            const emptyTitle = emptyState?.querySelector('.empty-title');
            const filterCard = document.getElementById('statusFilterCard');

            if (filterSelect) {
                filterSelect.addEventListener('change', () => {
                    if (filterCard) {
                        filterCard.classList.remove('active');
                        void filterCard.offsetWidth;
                        filterCard.classList.add('active');
                    }
                    applyTheme(filterSelect.value);
                    setTimeout(() => filterSelect.closest('form')?.submit(), 150);
                });
                applyTheme(filterSelect.value);
            }

            function applyTheme(key) {
                const config = STATUS_CONFIG[key] || STATUS_CONFIG.pending;
                const [startColor, endColor] = config.colors;
                document.documentElement.style.setProperty('--review-gradient-start', startColor);
                document.documentElement.style.setProperty('--review-gradient-end', endColor);
                document.documentElement.style.setProperty('--review-accent-border', endColor);
                document.documentElement.style.setProperty('--review-accent-shadow', `${endColor}44`);

                body.setAttribute('data-review-status', key);
                if (emptyTitle) emptyTitle.textContent = config.label;
                if (emptyDesc) emptyDesc.textContent = config.empty;

                reviewRows.forEach(row => row.setAttribute('data-status', row.getAttribute('data-status')));

                summaryCards.forEach((card, idx) => {
                    card.style.borderColor = `${endColor}55`;
                    card.style.boxShadow = `0 12px 30px ${endColor}22`;
                    card.style.background = `linear-gradient(160deg, ${startColor} 0%, rgba(18,18,28,0.9) 70%)`;
                    const icon = card.querySelector('.metric-icon');
                    if (icon) icon.style.color = endColor;
                    card.style.animationDelay = `${idx * 0.08}s`;
                });

                if (emptyState) {
                    emptyState.classList.remove('pending','approved','blocked','all');
                    emptyState.classList.add(key);
                }
            }
        });
    })();
    </script>
</body>
</html>

