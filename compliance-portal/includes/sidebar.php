<?php
// Permission mapping for sidebar items
$canViewReports = isSuperAdmin() || hasAnyPermission(['view_all_reports', 'view_assigned_reports']);
$canViewAnalytics = isSuperAdmin() || hasPermission('view_analytics');
$canManageForms = isSuperAdmin() || hasPermission('manage_forms');
$canManageUsers = isSuperAdmin() || hasPermission('manage_users');
$canManageSettings = isSuperAdmin() || hasPermission('manage_settings');
$canManageCompanies = isSuperAdmin() || hasPermission('manage_companies');
?>
<div class="sidebar" id="sidebar">
    <div class="sidebar-header">
        <div class="sidebar-content">
            <div class="sidebar-logo"><?php echo PLATFORM_NAME; ?></div>
            <div class="sidebar-subtitle">Compliance Portal</div>
        </div>
        <button class="sidebar-toggle" id="sidebarToggle" title="Toggle Sidebar">
            <span class="toggle-icon">◀</span>
        </button>
    </div>

    <nav class="sidebar-nav">
        <?php if ($canViewReports || $canViewAnalytics): ?>
        <a href="/pages/dashboard.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'dashboard.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📊</span>
            <span class="nav-text">Dashboard</span>
        </a>
        <?php endif; ?>

        <?php if ($canViewReports): ?>
        <a href="/pages/reports-list.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'reports-list.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📝</span>
            <span class="nav-text">Reports</span>
        </a>
        <?php endif; ?>

        <?php if ($canManageForms): ?>
        <a href="/pages/forms.php" class="nav-item <?php echo in_array(basename($_SERVER['PHP_SELF']), ['forms.php', 'form-builder.php']) ? 'active' : ''; ?>">
            <span class="nav-icon">📋</span>
            <span class="nav-text">Forms Management</span>
        </a>
        <?php endif; ?>

        <?php if ($canViewAnalytics): ?>
        <a href="/pages/analytics.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'analytics.php' ? 'active' : ''; ?>">
            <span class="nav-icon">📈</span>
            <span class="nav-text">Analytics</span>
        </a>
        <?php endif; ?>

        <?php if ($canManageUsers): ?>
        <a href="/pages/users.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'users.php' ? 'active' : ''; ?>">
            <span class="nav-icon">👥</span>
            <span class="nav-text">Users</span>
        </a>
        <?php endif; ?>

        <?php if ($canManageSettings): ?>
        <a href="/pages/tags-management.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'tags-management.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🏷️</span>
            <span class="nav-text">Tags</span>
        </a>
        <?php endif; ?>

        <?php if ($canManageCompanies): ?>
        <a href="/pages/companies.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'companies.php' ? 'active' : ''; ?>">
            <span class="nav-icon">🏢</span>
            <span class="nav-text">Companies</span>
        </a>
        <?php endif; ?>

        <?php if ($canManageSettings): ?>
        <a href="/pages/reporter-types.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'reporter-types.php' ? 'active' : ''; ?>">
            <span class="nav-icon">👤</span>
            <span class="nav-text">Reporter Types</span>
        </a>
        <a href="/pages/settings.php" class="nav-item <?php echo basename($_SERVER['PHP_SELF']) === 'settings.php' ? 'active' : ''; ?>">
            <span class="nav-icon">⚙️</span>
            <span class="nav-text">Settings</span>
        </a>
        <?php endif; ?>

        <a href="/pages/logout.php" class="nav-item" style="margin-top: auto;">
            <span class="nav-icon">🚪</span>
            <span class="nav-text">Logout</span>
        </a>
    </nav>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const sidebar = document.getElementById('sidebar');
    const sidebarToggle = document.getElementById('sidebarToggle');

    // Load saved state from localStorage
    const isCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
    if (isCollapsed) {
        sidebar.classList.add('collapsed');
    }

    // Toggle sidebar on button click
    sidebarToggle.addEventListener('click', function() {
        sidebar.classList.toggle('collapsed');
        const collapsed = sidebar.classList.contains('collapsed');
        localStorage.setItem('sidebarCollapsed', collapsed);
    });
});
</script>
