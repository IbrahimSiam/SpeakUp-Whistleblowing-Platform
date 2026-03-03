<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../../includes/auth-check.php';
require_once __DIR__ . '/../../includes/api.php';

$token = $_SESSION['access_token'];
$user = $_SESSION['user'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forms Management - <?php echo PLATFORM_NAME; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        /* Design System Colors */
        :root {
            --primary: #A12B2A;
            --primary-hover: #852325;
            --primary-light: hsl(1 59% 40% / 0.05);
            --secondary: #A12B2A;
            --accent: #14B8A6;
            --text-primary: #1F2937;
            --text-secondary: #6B7280;
            --text-muted: #9CA3AF;
            --border: #E5E7EB;
            --background: #F9FAFB;
            --surface: #FFFFFF;
            --error: #EF4444;
            --warning: #F59E0B;
            --success: #A12B2A;
            --radius-lg: 14px;
            --radius-xl: 20px;
            --radius-2xl: 28px;
            --shadow-sm: 0 1px 2px 0 rgba(15, 23, 42, 0.05);
            --shadow-md: 0 4px 6px -1px rgba(15, 23, 42, 0.1);
            --shadow-lg: 0 10px 24px rgba(0,0,0,.08);
            --shadow-xl: 0 20px 40px rgba(0,0,0,.12);
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }

        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            background: var(--background);
            color: var(--text-primary);
        }

        .container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 32px;
            animation: fadeIn 0.5s ease;
        }

        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }

        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 32px;
            padding-bottom: 24px;
            border-bottom: 2px solid var(--border);
        }

        .page-title {
            font-size: 32px;
            font-weight: 700;
            color: var(--text-primary);
        }

        .header-actions {
            display: flex;
            gap: 12px;
        }

        .btn {
            padding: 12px 24px;
            border-radius: var(--radius-lg);
            font-weight: 500;
            font-size: 14px;
            cursor: pointer;
            border: none;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            text-decoration: none;
            box-shadow: var(--shadow-sm);
        }

        .btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-md);
        }

        .btn-primary {
            background: var(--primary);
            color: white;
        }

        .btn-primary:hover {
            background: var(--primary-hover);
            box-shadow: 0 10px 20px rgba(21, 182, 127, 0.3);
        }

        .btn-secondary {
            background: var(--surface);
            color: var(--text-primary);
            border: 1px solid var(--border);
        }

        /* Filter Bar */
        .filter-bar {
            background: var(--surface);
            border-radius: var(--radius-xl);
            padding: 20px 24px;
            margin-bottom: 24px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            gap: 24px;
            box-shadow: var(--shadow-sm);
            border: 1px solid var(--border);
            flex-wrap: wrap;
        }

        .filter-group {
            display: flex;
            align-items: center;
            gap: 16px;
        }

        .filter-label {
            font-weight: 600;
            color: var(--text-secondary);
            font-size: 14px;
        }

        .filter-buttons {
            display: flex;
            gap: 8px;
        }

        .filter-btn {
            padding: 10px 20px;
            border-radius: var(--radius-lg);
            border: 2px solid var(--border);
            background: var(--background);
            color: var(--text-secondary);
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s ease;
            font-size: 14px;
        }

        .filter-btn:hover {
            border-color: var(--primary);
            color: var(--primary);
            background: var(--primary-light);
        }

        .filter-btn.active {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            box-shadow: 0 4px 12px rgba(21, 182, 127, 0.3);
        }

        .filter-search {
            flex: 1;
            max-width: 400px;
        }

        .search-input {
            width: 100%;
            padding: 12px 16px;
            border: 2px solid var(--border);
            border-radius: var(--radius-lg);
            font-size: 14px;
            transition: all 0.2s ease;
        }

        .search-input:focus {
            outline: none;
            border-color: var(--primary);
            box-shadow: 0 0 0 4px rgba(21, 182, 127, 0.1);
        }

        .forms-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(380px, 1fr));
            gap: 24px;
            margin-bottom: 32px;
        }

        .form-card {
            background: var(--surface);
            border: 2px solid var(--border);
            border-radius: var(--radius-2xl);
            padding: 28px;
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
            box-shadow: var(--shadow-sm);
        }

        .form-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 4px;
            background: linear-gradient(90deg, var(--primary), var(--secondary));
            transform: scaleX(0);
            transition: transform 0.3s ease;
        }

        .form-card:hover {
            border-color: var(--primary);
            box-shadow: var(--shadow-lg);
            transform: translateY(-4px);
        }

        .form-card:hover::before {
            transform: scaleX(1);
        }

        .form-card.active {
            border-color: var(--primary);
            background: var(--primary-light);
        }

        .form-card.active::before {
            transform: scaleX(1);
        }

        .form-card-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 16px;
        }

        .form-title {
            font-size: 18px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 8px;
        }

        .form-badge {
            padding: 4px 12px;
            border-radius: 20px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            line-height: 1;
        }

        .badge-active {
            background: var(--success);
            color: white;
        }

        .badge-draft {
            background: var(--warning);
            color: white;
        }

        .badge-inactive {
            background: #6B7280;
            color: white;
        }

        .badge-active {
            background: var(--primary);
            color: white;
        }

        .badge-inactive {
            background: var(--text-secondary);
            color: white;
        }

        .form-meta {
            display: flex;
            flex-direction: column;
            gap: 8px;
            margin-bottom: 20px;
            padding: 16px;
            background: var(--background);
            border-radius: var(--radius-lg);
        }

        .meta-item {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 13px;
            color: var(--text-secondary);
        }

        .meta-icon {
            font-size: 16px;
        }

        .form-actions {
            display: flex;
            gap: 8px;
            flex-wrap: wrap;
        }

        .btn-small {
            padding: 8px 16px;
            font-size: 13px;
            border-radius: var(--radius-lg);
            border: 1px solid var(--border);
            background: var(--surface);
            color: var(--text-primary);
            cursor: pointer;
            transition: all 0.2s ease;
            display: inline-flex;
            align-items: center;
            gap: 6px;
        }

        .btn-small:hover {
            background: var(--primary);
            color: white;
            border-color: var(--primary);
            transform: scale(1.05);
        }

        .btn-danger {
            background: var(--surface);
            color: var(--error);
            border-color: var(--border);
        }

        .btn-danger:hover {
            background: var(--error);
            color: white;
            border-color: var(--error);
        }

        .btn-success {
            background: var(--success);
            color: white;
            border-color: var(--success);
        }

        .btn-success:hover {
            background: var(--primary-hover);
            border-color: var(--primary-hover);
        }

        .empty-state {
            text-align: center;
            padding: 80px 32px;
            background: var(--surface);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-lg);
        }

        .empty-icon {
            font-size: 80px;
            margin-bottom: 24px;
            opacity: 0.3;
        }

        .empty-title {
            font-size: 24px;
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 12px;
        }

        .empty-text {
            font-size: 16px;
            color: var(--text-secondary);
            margin-bottom: 32px;
        }

        .loading {
            text-align: center;
            padding: 60px;
            font-size: 18px;
            color: var(--text-secondary);
        }

        .spinner {
            display: inline-block;
            width: 40px;
            height: 40px;
            border: 4px solid var(--border);
            border-top-color: var(--primary);
            border-radius: 50%;
            animation: spin 0.8s linear infinite;
        }

        @keyframes spin {
            to { transform: rotate(360deg); }
        }

        .stats-bar {
            display: flex;
            gap: 16px;
            margin-bottom: 32px;
            padding: 24px;
            background: var(--surface);
            border-radius: var(--radius-xl);
            box-shadow: var(--shadow-sm);
        }

        .stat-item {
            flex: 1;
            text-align: center;
            padding: 16px;
            border-radius: var(--radius-lg);
            background: var(--background);
        }

        .stat-value {
            font-size: 32px;
            font-weight: 700;
            color: var(--primary);
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 13px;
            color: var(--text-secondary);
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        /* Custom Confirmation Modal */
        .modal-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            backdrop-filter: blur(4px);
            z-index: 9999;
            align-items: center;
            justify-content: center;
        }

        .modal-overlay.show {
            display: flex;
        }

        .modal-content {
            background: var(--surface);
            border-radius: var(--radius-2xl);
            box-shadow: var(--shadow-xl);
            max-width: 480px;
            width: 90%;
            padding: 32px;
            animation: modalSlideIn 0.3s ease-out;
        }

        @keyframes modalSlideIn {
            from {
                opacity: 0;
                transform: translateY(-20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .modal-icon {
            width: 56px;
            height: 56px;
            margin: 0 auto 20px;
            background: linear-gradient(135deg, var(--primary-light), #E0F2FE);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 28px;
        }

        .modal-title {
            font-size: 20px;
            font-weight: 600;
            color: var(--text-primary);
            text-align: center;
            margin-bottom: 12px;
        }

        .modal-message {
            color: var(--text-secondary);
            text-align: center;
            line-height: 1.6;
            margin-bottom: 28px;
            font-size: 15px;
        }

        .modal-actions {
            display: flex;
            gap: 12px;
        }

        .modal-btn {
            flex: 1;
            padding: 12px 24px;
            border: none;
            border-radius: var(--radius-lg);
            font-weight: 600;
            font-size: 15px;
            cursor: pointer;
            transition: all 0.2s ease;
        }

        .modal-btn-primary {
            background: linear-gradient(135deg, var(--primary), var(--primary-hover));
            color: white;
            box-shadow: 0 4px 12px rgba(21, 182, 127, 0.3);
        }

        .modal-btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 16px rgba(21, 182, 127, 0.4);
        }

        .modal-btn-secondary {
            background: var(--background);
            color: var(--text-secondary);
            border: 1px solid var(--border);
        }

        .modal-btn-secondary:hover {
            background: var(--surface);
            color: var(--text-primary);
        }
    </style>
</head>
<body>
    <!-- Custom Confirmation Modal -->
    <div class="modal-overlay" id="confirmModal">
        <div class="modal-content">
            <div class="modal-icon">⚠️</div>
            <h3 class="modal-title" id="modalTitle">Confirm Action</h3>
            <p class="modal-message" id="modalMessage">Are you sure?</p>
            <div class="modal-actions">
                <button class="modal-btn modal-btn-secondary" onclick="closeModal()">Cancel</button>
                <button class="modal-btn modal-btn-primary" id="modalConfirmBtn">Confirm</button>
            </div>
        </div>
    </div>

    <!-- Language Selection Modal -->
    <div class="modal-overlay" id="languageModal">
        <div class="modal-content">
            <div class="modal-icon">🌐</div>
            <h3 class="modal-title">Select Form Language</h3>
            <p class="modal-message">Choose the language for your new form</p>
            <div class="modal-actions" style="flex-direction: column; gap: 12px;">
                <button class="modal-btn modal-btn-primary" onclick="createFormWithLanguage('en')" style="width: 100%; font-size: 16px;">
                    English
                </button>
                <button class="modal-btn modal-btn-primary" onclick="createFormWithLanguage('ar')" style="width: 100%; font-size: 16px;">
                    العربية (Arabic)
                </button>
                <button class="modal-btn modal-btn-secondary" onclick="closeLanguageModal()" style="width: 100%; margin-top: 8px;">
                    Cancel
                </button>
            </div>
        </div>
    </div>
    <div class="container">
        <div class="page-header">
            <div>
                <h1 class="page-title">📋 Forms Management</h1>
                <p style="color: var(--text-secondary); font-size: 14px; margin-top: 8px;">
                    👤 Logged in as: <strong><?php echo htmlspecialchars($user['name'] ?? $user['email']); ?></strong>
                    <span style="opacity: 0.6;"> • <?php echo htmlspecialchars($user['role'] ?? 'User'); ?></span>
                </p>
            </div>
            <div class="header-actions">
                <a href="/pages/dashboard.php" class="btn btn-secondary">← Back to Dashboard</a>
                <button onclick="showLanguageModal()" class="btn btn-primary">+ Create New Form</button>
            </div>
        </div>

        <!-- Filter Bar -->
        <div class="filter-bar">
            <div class="filter-group">
                <label class="filter-label">Filter by Status:</label>
                <div class="filter-buttons">
                    <button class="filter-btn active" data-status="all">
                        All Forms
                    </button>
                    <button class="filter-btn" data-status="draft">
                        📝 Draft
                    </button>
                    <button class="filter-btn" data-status="active">
                        ✓ Active
                    </button>
                    <button class="filter-btn" data-status="inactive">
                        ⏸️ Inactive
                    </button>
                </div>
            </div>
            <div class="filter-search">
                <input type="text" id="searchInput" class="search-input" placeholder="Search forms by name...">
            </div>
        </div>

        <div class="stats-bar" id="statsBar" style="display: none;">
            <div class="stat-item">
                <div class="stat-value" id="totalForms">0</div>
                <div class="stat-label">Total Forms</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" id="activeForms">0</div>
                <div class="stat-label">Active Forms</div>
            </div>
            <div class="stat-item">
                <div class="stat-value" id="draftForms">0</div>
                <div class="stat-label">Draft Forms</div>
            </div>
        </div>

        <div id="loadingState" class="loading">
            <div class="spinner"></div>
            <p>Loading forms...</p>
        </div>

        <div id="formsContainer" class="forms-grid" style="display: none;"></div>

        <div id="emptyState" class="empty-state" style="display: none;">
            <div class="empty-icon">📝</div>
            <h2 class="empty-title">No Forms Yet</h2>
            <p class="empty-text">Create your first form to get started with collecting reports</p>
            <button onclick="showLanguageModal()" class="btn btn-primary">Create Your First Form</button>
        </div>
    </div>

    <script>
        let allForms = [];
        let currentFilter = 'all';
        let searchQuery = '';

        // Load forms on page load
        document.addEventListener('DOMContentLoaded', function() {
            console.log('DOM Content Loaded - Starting initialization');
            console.log('Browser:', navigator.userAgent);

            loadForms();
            setupFilters();

            // Setup modal event listeners after DOM is ready
            setupModalListeners();
        });

        // Setup filter buttons and search
        function setupFilters() {
            // Filter button clicks
            document.querySelectorAll('.filter-btn').forEach(btn => {
                btn.addEventListener('click', function() {
                    // Update active state
                    document.querySelectorAll('.filter-btn').forEach(b => b.classList.remove('active'));
                    this.classList.add('active');

                    // Update filter and re-display
                    currentFilter = this.dataset.status;
                    displayFilteredForms();
                });
            });

            // Search input
            const searchInput = document.getElementById('searchInput');
            searchInput.addEventListener('input', function() {
                searchQuery = this.value.toLowerCase();
                displayFilteredForms();
            });
        }

        // Display forms with current filter and search
        function displayFilteredForms() {
            let filteredForms = allForms;

            // Apply status filter
            if (currentFilter !== 'all') {
                filteredForms = filteredForms.filter(form => form.status === currentFilter);
            }

            // Apply search filter
            if (searchQuery) {
                filteredForms = filteredForms.filter(form =>
                    form.name.toLowerCase().includes(searchQuery)
                );
            }

            // Display filtered forms
            displayForms(filteredForms);

            // Update stats with filtered count
            if (searchQuery || currentFilter !== 'all') {
                const statsBar = document.getElementById('statsBar');
                if (statsBar) {
                    statsBar.style.opacity = '0.7';
                }
            } else {
                const statsBar = document.getElementById('statsBar');
                if (statsBar) {
                    statsBar.style.opacity = '1';
                }
            }
        }

        function loadForms() {
            console.log('===== LOADING FORMS =====');
            console.log('Fetching: /api/forms');

            fetch('/api/forms', {
                headers: {
                    'Authorization': 'Bearer <?php echo $token; ?>'
                }
            })
            .then(response => {
                console.log('Response Status:', response.status);
                console.log('Response Headers:', response.headers);
                console.log('Content-Type:', response.headers.get('content-type'));

                if (response.status === 401) {
                    console.error('401 Unauthorized - redirecting to login');
                    showError('Authentication failed. Please log in again.');
                    setTimeout(() => {
                        window.location.href = '/index.php';
                    }, 2000);
                    throw new Error('Unauthorized');
                }

                // Clone the response to read it twice
                return response.clone().text().then(text => {
                    console.log('Raw Response (first 500 chars):', text.substring(0, 500));

                    // Check if response is HTML (login page redirect)
                    if (text.trim().startsWith('<!DOCTYPE') || text.trim().startsWith('<html')) {
                        console.error('RECEIVED HTML INSTEAD OF JSON - Session expired or not authenticated');
                        console.error('Full HTML response:', text);
                        alert('Session expired! Redirecting to login...');
                        setTimeout(() => window.location.href = '/index.php', 1000);
                        throw new Error('Session expired');
                    }

                    try {
                        const json = JSON.parse(text);
                        console.log('Parsed JSON:', json);
                        return json;
                    } catch (e) {
                        console.error('JSON Parse Error:', e);
                        console.error('Response was not valid JSON. Full response:', text);
                        throw new Error('Invalid JSON response from server');
                    }
                });
            })
            .then(result => {
                console.log('Result object:', result);
                if (result.success) {
                    console.log('Forms loaded successfully:', result.data.forms.length, 'forms');
                    allForms = result.data.forms;
                    displayForms(allForms);
                    updateStats(allForms);
                } else {
                    console.error('API returned error:', result.error);
                    showError('Failed to load forms: ' + (result.error?.message || 'Unknown error'));
                }
            })
            .catch(error => {
                if (error.message !== 'Unauthorized') {
                    console.error('=== ERROR LOADING FORMS ===');
                    console.error('Error type:', error.constructor.name);
                    console.error('Error message:', error.message);
                    console.error('Error stack:', error.stack);
                    showError('Error loading forms: ' + error.message);
                }
            });
        }

        function displayForms(forms) {
            const loadingState = document.getElementById('loadingState');
            const emptyState = document.getElementById('emptyState');
            const formsContainer = document.getElementById('formsContainer');
            const statsBar = document.getElementById('statsBar');

            loadingState.style.display = 'none';

            if (forms.length === 0) {
                emptyState.style.display = 'block';
                formsContainer.style.display = 'none';
                statsBar.style.display = 'none';
                return;
            }

            emptyState.style.display = 'none';
            formsContainer.style.display = 'grid';
            statsBar.style.display = 'flex';

            formsContainer.innerHTML = forms.map(form => createFormCard(form)).join('');
        }

        function createFormCard(form) {
            const activeClass = form.status === 'active' ? 'active' : '';

            // Determine badge class based on status
            let badgeClass = 'badge-draft';
            if (form.status === 'active') {
                badgeClass = 'badge-active';
            } else if (form.status === 'inactive') {
                badgeClass = 'badge-inactive';
            }

            const badgeText = form.status.charAt(0).toUpperCase() + form.status.slice(1);
            const createdDate = new Date(form.created_at).toLocaleDateString();
            const publishedDate = form.published_at ? new Date(form.published_at).toLocaleDateString() : 'Not activated';

            // Language badge
            const languageLabel = form.language_code === 'ar' ? 'العربية - Arabic' : 'English';

            return `
                <div class="form-card ${activeClass}" data-form-id="${form.id}">
                    <div class="form-card-header">
                        <div>
                            <h3 class="form-title">${form.name}</h3>
                        </div>
                        <div style="display: flex; gap: 8px;">
                            <span class="form-badge ${badgeClass}">${badgeText}</span>
                            <span class="form-badge" style="background: #3B82F6; color: white;">${languageLabel}</span>
                        </div>
                    </div>

                    <div class="form-meta">
                        <div class="meta-item">
                            <span class="meta-icon">📅</span>
                            <span>Created: ${createdDate}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-icon">🚀</span>
                            <span>Activated: ${publishedDate}</span>
                        </div>
                        <div class="meta-item">
                            <span class="meta-icon">📊</span>
                            <span>Version: ${form.version}</span>
                        </div>
                    </div>

                    <div class="form-actions">
                        ${form.status !== 'active' ? `
                            <button class="btn-small btn-success" onclick="setActiveForm(${form.id}, '${form.language_code}', '${form.name.replace(/'/g, "\\'")}')">
                                ✓ Set as Active
                            </button>
                        ` : `
                            <button class="btn-small" disabled style="opacity: 0.5;">
                                ✓ Currently Active
                            </button>
                        `}
                        <button class="btn-small" onclick="viewForm(${form.id})">
                            👁️ View
                        </button>
                        <button class="btn-small" onclick="editForm(${form.id})">
                            ✏️ Edit
                        </button>
                        <button class="btn-small" onclick="duplicateForm(${form.id})">
                            📋 Duplicate
                        </button>
                        ${form.status !== 'active' ? `
                            <button class="btn-small btn-danger" onclick="deleteForm(${form.id})">
                                🗑️ Delete
                            </button>
                        ` : ''}
                    </div>
                </div>
            `;
        }

        function updateStats(forms) {
            const total = forms.length;
            const active = forms.filter(f => f.status === 'active').length;
            const draft = forms.filter(f => f.status === 'draft').length;

            document.getElementById('totalForms').textContent = total;
            document.getElementById('activeForms').textContent = active;
            document.getElementById('draftForms').textContent = draft;
        }

        function setActiveForm(formId, languageCode, formName) {
            console.log('setActiveForm called with:', { formId, languageCode, formName });
            const languageLabel = languageCode === 'ar' ? 'Arabic (العربية)' : 'English';
            const message = `Are you sure you want to set "${formName}" as the active form for ${languageLabel} users?\n\nThis will deactivate any currently active ${languageLabel} form.`;

            showConfirmModal(
                'Activate Form',
                message,
                function() {
                    console.log('User confirmed. Publishing form ID:', formId);
                    const url = `/api/forms/${formId}/publish`;
                    console.log('Calling URL:', url);

                    fetch(url, {
                        method: 'POST',
                        headers: {
                            'Authorization': 'Bearer <?php echo $token; ?>',
                            'Content-Type': 'application/json'
                        }
                    })
                    .then(response => {
                        console.log('Publish response status:', response.status);
                        console.log('Response headers:', response.headers);
                        return response.json();
                    })
                    .then(result => {
                        console.log('Publish result:', result);
                        if (result.success) {
                            showSuccessNotification(`Form activated successfully for ${languageLabel} users!`);
                            loadForms(); // Reload to show updated status
                        } else {
                            console.error('Publish failed:', result.error);
                            showErrorNotification('Error activating form: ' + (result.error?.message || 'Unknown error'));
                        }
                    })
                    .catch(error => {
                        console.error('Publish error:', error);
                        showErrorNotification('Error activating form: ' + error.message);
                    });
                }
            );
        }

        // Custom Modal Functions
        let modalConfirmCallback = null;

        function showConfirmModal(title, message, onConfirm) {
            console.log('showConfirmModal called with title:', title);
            document.getElementById('modalTitle').textContent = title;
            document.getElementById('modalMessage').textContent = message;
            document.getElementById('confirmModal').classList.add('show');
            modalConfirmCallback = onConfirm;
            console.log('modalConfirmCallback set:', typeof modalConfirmCallback);

            // Set up confirm button
            document.getElementById('modalConfirmBtn').onclick = function() {
                console.log('Confirm button clicked!');
                // Store callback before closing (closeModal sets it to null)
                const callback = modalConfirmCallback;
                closeModal();
                console.log('Modal closed, calling callback...');
                if (callback) {
                    console.log('Executing callback');
                    callback();
                } else {
                    console.error('Callback is null!');
                }
            };
        }

        function closeModal() {
            document.getElementById('confirmModal').classList.remove('show');
            modalConfirmCallback = null;
        }

        function showSuccessNotification(message) {
            // Create temporary notification
            const notification = document.createElement('div');
            notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: linear-gradient(135deg, var(--primary), var(--primary-hover)); color: white; padding: 16px 24px; border-radius: var(--radius-lg); box-shadow: var(--shadow-xl); z-index: 10000; font-weight: 500; animation: slideIn 0.3s ease-out;';
            notification.textContent = '✓ ' + message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        function showErrorNotification(message) {
            const notification = document.createElement('div');
            notification.style.cssText = 'position: fixed; top: 20px; right: 20px; background: var(--error); color: white; padding: 16px 24px; border-radius: var(--radius-lg); box-shadow: var(--shadow-xl); z-index: 10000; font-weight: 500; animation: slideIn 0.3s ease-out;';
            notification.textContent = '✕ ' + message;
            document.body.appendChild(notification);

            setTimeout(() => {
                notification.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => notification.remove(), 300);
            }, 3000);
        }

        // Setup modal event listeners
        function setupModalListeners() {
            // Close modal on overlay click
            document.getElementById('confirmModal').addEventListener('click', function(e) {
                if (e.target === this) {
                    closeModal();
                }
            });

            // Close modal on Escape key
            document.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    closeModal();
                }
            });
        }

        function viewForm(formId) {
            window.open(`/pages/form-preview.php?id=${formId}`, '_blank');
        }

        function editForm(formId) {
            window.location.href = `/pages/form-builder.php?id=${formId}`;
        }

        function duplicateForm(formId) {
            if (!confirm('Create a duplicate of this form?')) {
                return;
            }

            fetch(`/api/forms/${formId}/duplicate`, {
                method: 'POST',
                headers: {
                    'Authorization': 'Bearer <?php echo $token; ?>',
                    'Content-Type': 'application/json'
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Form duplicated successfully!');
                    loadForms();
                } else {
                    alert('Error duplicating form: ' + (result.error?.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error duplicating form: ' + error.message);
                console.error('Error:', error);
            });
        }

        function deleteForm(formId) {
            if (!confirm('Are you sure you want to delete this form? This will archive the form.')) {
                return;
            }

            fetch(`/api/forms/${formId}`, {
                method: 'DELETE',
                headers: {
                    'Authorization': 'Bearer <?php echo $token; ?>'
                }
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Form archived successfully!');
                    loadForms();
                } else {
                    alert('Error archiving form: ' + (result.error?.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error archiving form: ' + error.message);
                console.error('Error:', error);
            });
        }

        function restoreForm(formId) {
            if (!confirm('Restore this archived form to draft status?')) {
                return;
            }

            fetch(`/api/forms/${formId}`, {
                method: 'PUT',
                headers: {
                    'Authorization': 'Bearer <?php echo $token; ?>',
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    status: 'draft'
                })
            })
            .then(response => response.json())
            .then(result => {
                if (result.success) {
                    alert('Form restored successfully!');
                    loadForms();
                } else {
                    alert('Error restoring form: ' + (result.error?.message || 'Unknown error'));
                }
            })
            .catch(error => {
                alert('Error restoring form: ' + error.message);
                console.error('Error:', error);
            });
        }

        function showError(message) {
            document.getElementById('loadingState').innerHTML = `
                <div style="color: var(--error);">
                    ⚠️ ${message}
                </div>
            `;
        }

        // Language selection modal functions
        function showLanguageModal() {
            document.getElementById('languageModal').classList.add('show');
        }

        function closeLanguageModal() {
            document.getElementById('languageModal').classList.remove('show');
        }

        function createFormWithLanguage(languageCode) {
            closeLanguageModal();
            window.location.href = `/pages/form-builder.php?lang=${languageCode}`;
        }
    </script>
</body>
</html>
