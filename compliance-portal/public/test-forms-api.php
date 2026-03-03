<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth-check.php';

$token = $_SESSION['access_token'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Forms API</title>
    <style>
        body { font-family: monospace; padding: 20px; background: #f5f5f5; }
        .box { background: white; padding: 20px; margin: 10px 0; border-radius: 8px; border: 2px solid #ddd; }
        pre { background: #f9fafb; padding: 10px; border-radius: 4px; overflow-x: auto; white-space: pre-wrap; }
        .success { color: #10b981; }
        .error { color: #ef4444; }
        #console { max-height: 400px; overflow-y: auto; }
    </style>
</head>
<body>
    <h1>🧪 Forms API Test</h1>
    
    <div class="box">
        <h2>Token Info</h2>
        <p><strong>Token Length:</strong> <?php echo strlen($token); ?> chars</p>
        <p><strong>Token Preview:</strong> <?php echo substr($token, 0, 50); ?>...</p>
    </div>

    <div class="box">
        <h2>Console Output</h2>
        <pre id="console"></pre>
    </div>

    <div class="box">
        <h2>API Response</h2>
        <pre id="response"></pre>
    </div>

    <script>
        const consoleDiv = document.getElementById('console');
        const responseDiv = document.getElementById('response');
        
        function log(message, type = 'info') {
            const color = type === 'error' ? '#ef4444' : type === 'success' ? '#10b981' : '#000';
            consoleDiv.innerHTML += `<div style="color: ${color};">${new Date().toISOString()} - ${message}</div>`;
            console.log(message);
        }

        log('Starting test...');
        log('Token length: <?php echo strlen($token); ?>');
        log('Fetching: /api/forms');

        fetch('/api/forms', {
            headers: {
                'Authorization': 'Bearer <?php echo $token; ?>'
            }
        })
        .then(response => {
            log(`Response status: ${response.status}`, response.ok ? 'success' : 'error');
            log(`Content-Type: ${response.headers.get('content-type')}`);
            return response.text();
        })
        .then(text => {
            log('Response received, length: ' + text.length);
            responseDiv.textContent = text;
            
            try {
                const json = JSON.parse(text);
                log('✅ Valid JSON response', 'success');
                log(`Forms count: ${json.data?.forms?.length || 0}`, 'success');
                
                if (json.success && json.data.forms) {
                    json.data.forms.forEach((form, i) => {
                        log(`  Form ${i+1}: ${form.name} (${form.status})`, 'success');
                    });
                }
            } catch (e) {
                log('❌ JSON parse error: ' + e.message, 'error');
            }
        })
        .catch(error => {
            log('❌ Fetch error: ' + error.message, 'error');
        });
    </script>
</body>
</html>
