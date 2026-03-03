<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/auth-check.php';
$token = $_SESSION['access_token'];
?>
<!DOCTYPE html>
<html>
<head><title>JS Test</title></head>
<body>
<h1>JavaScript Test</h1>
<div id="output"></div>
<script>
document.getElementById('output').innerHTML = '<p>✅ JavaScript is working!</p>';
console.log('Token:', '<?php echo substr($token, 0, 20); ?>...');
console.log('About to fetch /api/forms');

fetch('/api/forms', {
    headers: { 'Authorization': 'Bearer <?php echo $token; ?>' }
})
.then(r => {
    console.log('Response:', r.status, r.statusText);
    return r.json();
})
.then(data => {
    console.log('Data:', data);
    document.getElementById('output').innerHTML += '<p>✅ API returned: ' + JSON.stringify(data).substring(0, 200) + '</p>';
})
.catch(e => {
    console.error('Error:', e);
    document.getElementById('output').innerHTML += '<p style="color:red;">❌ Error: ' + e.message + '</p>';
});
</script>
</body>
</html>
