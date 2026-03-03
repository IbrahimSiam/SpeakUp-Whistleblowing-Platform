<div class="user-profile-wrapper">
    <div class="user-profile" id="userProfileBtn">
        <span><?php echo htmlspecialchars($user['full_name'] ?? $user['email']); ?></span>
        <div class="user-avatar">
            <?php echo strtoupper(substr($user['email'], 0, 1)); ?>
        </div>
        <span class="dropdown-arrow">▼</span>
    </div>
    <div class="user-dropdown" id="userDropdown">
        <a href="/pages/settings.php" class="dropdown-item">
            <span class="dropdown-icon">⚙️</span>
            <span>Settings</span>
        </a>
        <div class="dropdown-divider"></div>
        <a href="/pages/logout.php" class="dropdown-item">
            <span class="dropdown-icon">🚪</span>
            <span>Sign Out</span>
        </a>
    </div>
</div>

<script>
// User profile dropdown (only initialize once)
if (!window.userDropdownInitialized) {
    document.addEventListener('DOMContentLoaded', function() {
        const userProfileBtn = document.getElementById('userProfileBtn');
        const userDropdown = document.getElementById('userDropdown');

        if (userProfileBtn && userDropdown) {
            userProfileBtn.addEventListener('click', function(e) {
                e.stopPropagation();
                userDropdown.classList.toggle('show');
            });

            // Close dropdown when clicking outside
            document.addEventListener('click', function() {
                userDropdown.classList.remove('show');
            });

            window.userDropdownInitialized = true;
        }
    });
}
</script>
