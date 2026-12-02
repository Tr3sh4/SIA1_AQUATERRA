<?php
declare(strict_types=1);

/**
 * Ensure the return_requests table exists with the columns used by the app.
 */
function ensure_returns_schema(mysqli $conn): void
{
    $createTableSql = "
        CREATE TABLE IF NOT EXISTS return_requests (
            id INT AUTO_INCREMENT PRIMARY KEY,
            order_id VARCHAR(100) NOT NULL,
            user_id INT NOT NULL,
            reason TEXT NOT NULL,
            status ENUM('Requested','Processing','Approved','Rejected','Cancelled') NOT NULL DEFAULT 'Requested',
            request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            response_date DATETIME DEFAULT NULL,
            KEY idx_order_id (order_id),
            KEY idx_user_id (user_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
    ";
    if (!$conn->query($createTableSql)) {
        error_log('Failed to ensure return_requests table: ' . $conn->error);
        return;
    }

    ensure_returns_column($conn, 'request_date', "ALTER TABLE return_requests ADD COLUMN request_date DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER status");
    ensure_returns_column($conn, 'response_date', "ALTER TABLE return_requests ADD COLUMN response_date DATETIME DEFAULT NULL AFTER request_date");
}

/**
 * Add column to return_requests table if it is missing.
 */
function ensure_returns_column(mysqli $conn, string $column, string $alterSql): void
{
    $checkSql = sprintf("SHOW COLUMNS FROM return_requests LIKE '%s'", $conn->real_escape_string($column));
    $result = $conn->query($checkSql);
    if ($result instanceof mysqli_result && $result->num_rows === 0) {
        if (!$conn->query($alterSql)) {
            error_log(sprintf("Failed to add column '%s' to return_requests: %s", $column, $conn->error));
        }
    }
    if ($result instanceof mysqli_result) {
        $result->free();
    }
}


