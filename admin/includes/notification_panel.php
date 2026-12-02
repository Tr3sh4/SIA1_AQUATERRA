<?php
/**
 * Shared notification dropdown for admin pages.
 */
?>
<div id="notificationDropdown" class="dropdown-menu">
    <div class="dropdown-menu-header">
        <h4>Notifications</h4>
        <a href="#" class="mark-read" onclick="markAllNotificationsAsRead(); return false;">Mark all as read</a>
    </div>
    <ul id="notification-list">
        <li>
            <div class="notification-item empty">
                <span>Loading notifications...</span>
            </div>
        </li>
    </ul>
</div>

