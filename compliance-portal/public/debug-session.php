<?php
require_once __DIR__ . '/../config/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Session Debug</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #f5f5f5; }
        .box { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; border: 2px solid #ddd; }
        .success { border-color: #10b981; background: #f0fdf4; }
        .error { border-color: #ef4444; background: #fef2f2; }
        h2 { margin-top: 0; }
        pre { background: #f9fafb; padding: 10px; border-radius: 4px; overflow-x: auto; }
        .btn { padding: 10px 20px; background: #A12B2A; color: white; border: none; border-radius: 6px; cursor: pointer; }
    </style>
</head>
<body>
    <h1>🔍 Session Diagnostic Tool</h1>

    <div class="box <?php echo isset($_SESSION['access_token']) ? 'success' : 'error'; ?>">
        <h2>Session Status</h2>
        <p><strong>Session ID:</strong> <?php echo session_id(); ?></p>
        <p><strong>Has Access Token:</strong> <?php echo isset($_SESSION['access_token']) ? '✅ Yes' : '❌ No'; ?></p>
        <p><strong>Has User Data:</strong> <?php echo isset($_SESSION['user']) ? '✅ Yes' : '❌ No'; ?></p>
        <?php if (isset($_SESSION['access_token'])): ?>
            <p><strong>Token Length:</strong> <?php echo strlen($_SESSION['access_token']); ?> characters</p>
            <p><strong>Token Preview:</strong> <?php echo substr($_SESSION['access_token'], 0, 50) . '...'; ?></p>
        <?php endif; ?>
    </div>

    <?php if (isset($_SESSION['user'])): ?>
    <div class="box success">
        <h2>User Information</h2>
        <pre><?php print_r($_SESSION['user']); ?></pre>
    </div>
    <?php endif; ?>

    <div class="box">
        <h2>Test Form Builder API</h2>
        <?php if (isset($_SESSION['access_token'])): ?>
            <p>Testing connection to Form Builder Service...</p>
            <?php
            $ch = curl_init(FORM_BUILDER_SERVICE_URL . '/api/forms');
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_HTTPHEADER, [
                'Authorization: Bearer ' . $_SESSION['access_token'],
                'Content-Type: application/json'
            ]);
            $response = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            $error = curl_error($ch);
            curl_close($ch);
            ?>
            <p><strong>HTTP Status:</strong> <?php echo $httpCode; ?></p>
            <?php if ($error): ?>
                <p style="color: red;"><strong>cURL Error:</strong> <?php echo $error; ?></p>
            <?php endif; ?>
            <p><strong>Response:</strong></p>
            <pre><?php echo htmlspecialchars($response); ?></pre>
        <?php else: ?>
            <p style="color: red;">❌ Cannot test - no access token in session</p>
            <p><a href="/index.php"><button class="btn">Go to Login</button></a></p>
        <?php endif; ?>
    </div>

    <div class="box">
        <h2>Actions</h2>
        <a href="/pages/forms.php"><button class="btn">Go to Forms Page</button></a>
        <a href="/index.php"><button class="btn">Go to Login</button></a>
        <button class="btn" onclick="location.reload()">Refresh</button>
    </div>
</body>
</html>
