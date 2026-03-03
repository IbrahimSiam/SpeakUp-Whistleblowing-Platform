<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];

// Get all tags
$tagsResult = getAllTags($token);
$tags = $tagsResult['data']['tags'] ?? [];

// Handle form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $success = false;
    $errorMessage = '';

    if (isset($_POST['action'])) {
        if ($_POST['action'] === 'create_tag') {
            $name = trim($_POST['name'] ?? '');
            $color = $_POST['color'] ?? '#95a5a6';

            if (!empty($name)) {
                $result = createTag($name, $color, $token);
                if ($result && isset($result['success']) && $result['success']) {
                    header('Location: /pages/tags-management.php?success=created');
                    exit;
                } else {
                    $errorMessage = $result['error']['message'] ?? 'Failed to create tag';
                }
            } else {
                $errorMessage = 'Tag name is required';
            }
        } elseif ($_POST['action'] === 'delete_tag') {
            $tagId = $_POST['tag_id'] ?? null;
            if ($tagId) {
                $result = deleteTag($tagId, $token);
                if ($result && isset($result['success']) && $result['success']) {
                    header('Location: /pages/tags-management.php?success=deleted');
                    exit;
                } else {
                    $errorMessage = $result['error']['message'] ?? 'Failed to delete tag';
                }
            }
        }
    }
}

$successMessage = '';
if (isset($_GET['success'])) {
    switch ($_GET['success']) {
        case 'created':
            $successMessage = 'Tag created successfully';
            break;
        case 'deleted':
            $successMessage = 'Tag deleted successfully';
            break;
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tags Management - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        .tags-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: var(--space-lg);
            margin-bottom: var(--space-2xl);
        }

        .tag-card {
            background: hsl(var(--card));
            border: 1px solid hsl(var(--border));
            border-radius: var(--radius-xl);
            padding: var(--space-lg);
            box-shadow: var(--shadow-base);
            transition: all 0.2s ease;
            position: relative;
            overflow: hidden;
        }

        .tag-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
        }

        .tag-card:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
        }

        .tag-preview {
            display: inline-block;
            padding: var(--space-xs) var(--space-base);
            border-radius: var(--radius-lg);
            font-size: var(--text-sm);
            font-weight: var(--weight-medium);
            margin-bottom: var(--space-base);
        }

        .tag-name {
            font-size: var(--text-lg);
            font-weight: var(--weight-semibold);
            color: hsl(var(--foreground));
            margin-bottom: var(--space-xs);
        }

        .tag-color-code {
            font-family: var(--font-mono);
            font-size: var(--text-xs);
            color: hsl(var(--muted-foreground));
            margin-bottom: var(--space-base);
        }

        .create-tag-form {
            background: hsl(var(--card));
            border: 2px dashed hsl(var(--border));
            border-radius: var(--radius-xl);
            padding: var(--space-xl);
            margin-bottom: var(--space-2xl);
        }

        .color-picker-wrapper {
            display: flex;
            align-items: center;
            gap: var(--space-base);
        }

        .color-picker {
            width: 60px;
            height: 40px;
            border: 1px solid hsl(var(--border));
            border-radius: var(--radius-base);
            cursor: pointer;
        }

        .predefined-colors {
            display: flex;
            gap: var(--space-sm);
            margin-top: var(--space-sm);
        }

        .color-option {
            width: 32px;
            height: 32px;
            border-radius: var(--radius-base);
            cursor: pointer;
            border: 2px solid transparent;
            transition: all 0.2s ease;
        }

        .color-option:hover {
            transform: scale(1.1);
            border-color: hsl(var(--foreground));
        }
    </style>
</head>
<body>
    <div class="dashboard-container">
        <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

        <div class="main-content">
            <div class="top-nav">
                <h1>Tags Management</h1>
                <?php include __DIR__ . '/../../includes/user-profile-dropdown.php'; ?>
            </div>

            <div class="content-area">
                <?php if ($successMessage): ?>
                    <div class="alert alert-success" style="margin-bottom: var(--space-lg);">
                        <?php echo htmlspecialchars($successMessage); ?>
                    </div>
                <?php endif; ?>

                <?php if (isset($errorMessage) && $errorMessage): ?>
                    <div class="alert alert-error" style="margin-bottom: var(--space-lg);">
                        <?php echo htmlspecialchars($errorMessage); ?>
                    </div>
                <?php endif; ?>

                <!-- Create New Tag Form -->
                <div class="create-tag-form">
                    <h2 style="font-size: var(--text-xl); font-weight: var(--weight-semibold); margin-bottom: var(--space-lg);">
                        Create New Tag
                    </h2>
                    <form method="POST" action="">
                        <input type="hidden" name="action" value="create_tag">
                        <div style="display: grid; grid-template-columns: 1fr auto auto; gap: var(--space-base); align-items: end;">
                            <div class="form-group" style="margin: 0;">
                                <label class="form-label">Tag Name</label>
                                <input type="text" name="name" class="form-input" placeholder="Enter tag name..." required>
                            </div>
                            <div class="form-group" style="margin: 0;">
                                <label class="form-label">Tag Color</label>
                                <div class="color-picker-wrapper">
                                    <input type="color" name="color" id="colorPicker" class="color-picker" value="#15B67F">
                                    <input type="text" id="colorValue" class="form-input" style="width: 100px; font-family: var(--font-mono);" value="#15B67F" readonly>
                                </div>
                            </div>
                            <button type="submit" class="btn btn-primary" style="height: 2.75rem;">
                                Create Tag
                            </button>
                        </div>
                        <div class="predefined-colors">
                            <div class="color-option" style="background: #e74c3c;" data-color="#e74c3c" title="Red"></div>
                            <div class="color-option" style="background: #f39c12;" data-color="#f39c12" title="Orange"></div>
                            <div class="color-option" style="background: #f1c40f;" data-color="#f1c40f" title="Yellow"></div>
                            <div class="color-option" style="background: #27ae60;" data-color="#27ae60" title="Green"></div>
                            <div class="color-option" style="background: #15B67F;" data-color="#15B67F" title="Primary Green"></div>
                            <div class="color-option" style="background: #1abc9c;" data-color="#1abc9c" title="Teal"></div>
                            <div class="color-option" style="background: #3498db;" data-color="#3498db" title="Blue"></div>
                            <div class="color-option" style="background: #9b59b6;" data-color="#9b59b6" title="Purple"></div>
                            <div class="color-option" style="background: #e67e22;" data-color="#e67e22" title="Dark Orange"></div>
                            <div class="color-option" style="background: #95a5a6;" data-color="#95a5a6" title="Gray"></div>
                        </div>
                    </form>
                </div>

                <!-- Existing Tags -->
                <h2 style="font-size: var(--text-xl); font-weight: var(--weight-semibold); margin-bottom: var(--space-lg);">
                    Existing Tags (<?php echo count($tags); ?>)
                </h2>

                <div class="tags-grid">
                    <?php foreach ($tags as $tag): ?>
                        <div class="tag-card" style="border-top: 4px solid <?php echo htmlspecialchars($tag['color']); ?>;">
                            <div class="tag-preview" style="background-color: <?php echo htmlspecialchars($tag['color']); ?>20; color: <?php echo htmlspecialchars($tag['color']); ?>;">
                                <?php echo htmlspecialchars($tag['name']); ?>
                            </div>
                            <div class="tag-name"><?php echo htmlspecialchars($tag['name']); ?></div>
                            <div class="tag-color-code"><?php echo htmlspecialchars($tag['color']); ?></div>

                            <form method="POST" action="" style="margin-top: var(--space-base);" onsubmit="return confirm('Are you sure you want to delete this tag?');">
                                <input type="hidden" name="action" value="delete_tag">
                                <input type="hidden" name="tag_id" value="<?php echo $tag['id']; ?>">
                                <button type="submit" class="btn btn-destructive btn-sm">
                                    Delete Tag
                                </button>
                            </form>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>
    </div>

    <script>
        // Color picker functionality
        const colorPicker = document.getElementById('colorPicker');
        const colorValue = document.getElementById('colorValue');
        const colorOptions = document.querySelectorAll('.color-option');

        colorPicker.addEventListener('change', function() {
            colorValue.value = this.value;
        });

        colorOptions.forEach(option => {
            option.addEventListener('click', function() {
                const color = this.dataset.color;
                colorPicker.value = color;
                colorValue.value = color;
            });
        });
    </script>
</body>
</html>