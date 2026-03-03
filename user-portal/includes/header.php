<!DOCTYPE html>
<html lang="<?php echo $_SESSION['language'] ?? DEFAULT_LANGUAGE; ?>" dir="<?php
// Check if page forces LTR (like create-credentials page)
if (isset($_SESSION['temp_force_ltr']) && $_SESSION['temp_force_ltr']) {
    unset($_SESSION['temp_force_ltr']); // Clear flag after use
    echo 'ltr';
} else {
    echo ($_SESSION['language'] ?? DEFAULT_LANGUAGE) === 'ar' ? 'rtl' : 'ltr';
}
?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title><?php echo $pageTitle ?? PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css?v=<?php echo filemtime(__DIR__ . '/../public/assets/css/style.css'); ?>">
    <?php if (isset($additionalCSS)): ?>
        <link rel="stylesheet" href="/assets/css/<?php echo $additionalCSS; ?>">
    <?php endif; ?>
</head>
<body>
