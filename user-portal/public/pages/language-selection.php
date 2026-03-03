<?php
require_once __DIR__ . '/../../config/config.php';

// Force LTR layout for this page
$_SESSION['temp_force_ltr'] = true;

// List of supported languages
$languages = [
    ['code' => 'en', 'name' => 'English', 'native' => 'English', 'enabled' => true],
    ['code' => 'ar', 'name' => 'Arabic', 'native' => 'العربية', 'enabled' => true],
    ['code' => 'ur', 'name' => 'Urdu', 'native' => 'اردو', 'enabled' => false],
];

// Handle language selection
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['language'])) {
    $_SESSION['language'] = $_POST['language'];
    header('Location: /pages/create-credentials.php');
    exit;
}

$pageTitle = 'Select Language - ' . PLATFORM_NAME;
?>

<?php include __DIR__ . '/../../includes/header.php'; ?>

<div class="form-container" style="max-width: 1200px;">
    <div class="form-header">
        <h1 class="form-title" style="font-size: 24px; text-align: center; margin-bottom: 30px; color: #333; border-bottom: 2px solid #e0e0e0; padding-bottom: 20px;">
            Select the language in which you want to leave your message
        </h1>
    </div>

    <form method="POST" action="">
        <div class="languages-grid">
            <?php foreach ($languages as $lang): ?>
                <button
                    type="<?php echo $lang['enabled'] ? 'submit' : 'button'; ?>"
                    name="language"
                    value="<?php echo htmlspecialchars($lang['code']); ?>"
                    class="language-btn <?php echo !$lang['enabled'] ? 'language-btn-disabled' : ''; ?>"
                    <?php echo !$lang['enabled'] ? 'disabled' : ''; ?>
                    <?php echo !$lang['enabled'] ? 'title="Coming soon"' : ''; ?>
                >
                    <?php echo htmlspecialchars($lang['name'] . ' - ' . $lang['native']); ?>
                    <?php if (!$lang['enabled']): ?>
                        <small style="display: block; font-size: 12px; margin-top: 5px; opacity: 0.7;">(Coming Soon)</small>
                    <?php endif; ?>
                </button>
            <?php endforeach; ?>
        </div>
    </form>
</div>

<?php include __DIR__ . '/../../includes/footer.php'; ?>
