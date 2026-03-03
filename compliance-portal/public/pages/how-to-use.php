<?php
require_once __DIR__ . '/../../config/config.php';
$pageTitle = 'How to Use - Compliance Portal - ' . PLATFORM_NAME;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo $pageTitle; ?></title>
    <link rel="stylesheet" href="/assets/css/style.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
            background: hsl(0 0% 100%);
            color: hsl(210 30% 12%);
            line-height: 1.6;
        }

        .how-to-container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0;
        }

        /* Header Section */
        .header {
            background: white;
            padding: 2rem 1.5rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .header-content {
            max-width: 1200px;
            margin: 0 auto;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .logo-section {
            display: flex;
            align-items: center;
            gap: 1rem;
        }

        .logo-section img {
            height: 50px;
            width: auto;
        }

        .btn-home {
            background: #A12B2A;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 14px;
            text-decoration: none;
            font-weight: 700;
            transition: all 0.3s ease;
            box-shadow: 0 10px 24px rgba(161, 43, 42, 0.25);
        }

        .btn-home:hover {
            background: #852325;
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(161, 43, 42, 0.35);
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #FFF5F7, #FFE8ED);
            padding: 4rem 1.5rem;
            text-align: center;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 700;
            color: #A12B2A;
            margin-bottom: 1rem;
        }

        .hero p {
            font-size: 1.25rem;
            color: hsl(215 16% 47%);
            max-width: 800px;
            margin: 0 auto;
        }

        /* Content Section */
        .content {
            padding: 4rem 1.5rem;
        }

        .step-section {
            max-width: 1000px;
            margin: 0 auto 5rem auto;
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 3rem;
            align-items: start;
        }

        .step-info {
            position: sticky;
            top: 2rem;
        }

        .step-number {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #A12B2A, #852325);
            color: white;
            border-radius: 12px;
            font-size: 24px;
            font-weight: 700;
            margin-bottom: 1rem;
        }

        .step-info h2 {
            font-size: 2rem;
            font-weight: 700;
            color: #A12B2A;
            margin-bottom: 1rem;
        }

        .step-info p {
            font-size: 1.125rem;
            color: hsl(210 30% 12%);
            line-height: 1.8;
            margin-bottom: 1rem;
        }

        .step-info ul {
            margin-left: 1.5rem;
            margin-bottom: 1rem;
        }

        .step-info li {
            font-size: 1rem;
            color: hsl(215 16% 47%);
            margin-bottom: 0.5rem;
        }

        /* Component Preview */
        .component-preview {
            background: white;
            border-radius: 28px;
            padding: 2rem;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.08);
            border: 2px solid hsl(214 32% 91%);
        }

        .component-preview h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #A12B2A;
            margin-bottom: 1.5rem;
            text-align: center;
            padding-bottom: 1rem;
            border-bottom: 2px solid hsl(214 32% 91%);
        }

        .demo-button {
            background: #A12B2A;
            color: white;
            padding: 0.875rem 1.75rem;
            border-radius: 14px;
            border: none;
            font-size: 1rem;
            font-weight: 700;
            cursor: pointer;
            width: 100%;
            transition: all 0.3s ease;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            box-shadow: 0 10px 24px rgba(161, 43, 42, 0.25);
        }

        .demo-button:hover {
            background: #852325;
            transform: translateY(-2px);
            box-shadow: 0 15px 30px rgba(161, 43, 42, 0.35);
        }

        .demo-input {
            width: 100%;
            padding: 0.875rem 1rem;
            border: 1.5px solid hsl(214 32% 91%);
            border-radius: 14px;
            font-size: 1rem;
            transition: all 0.2s;
            margin-bottom: 1rem;
        }

        .demo-label {
            display: block;
            font-weight: 700;
            margin-bottom: 0.5rem;
            color: hsl(210 30% 12%);
            font-size: 0.875rem;
        }

        .stat-card-demo {
            background: white;
            padding: 1.5rem;
            border-radius: 14px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
            margin-bottom: 1rem;
            border-left: 4px solid #A12B2A;
        }

        .stat-value {
            font-size: 2rem;
            font-weight: 700;
            color: #A12B2A;
        }

        .stat-label {
            font-size: 0.875rem;
            color: #666;
            margin-top: 0.5rem;
        }

        .status-badge {
            display: inline-block;
            padding: 0.25rem 0.75rem;
            border-radius: 12px;
            font-size: 0.75rem;
            font-weight: 700;
        }

        .status-pending {
            background: #FEF3C7;
            color: #92400E;
        }

        .status-progress {
            background: #FEE2E2;
            color: #7F1D1D;
        }

        .status-resolved {
            background: #D1FAE5;
            color: #065F46;
        }

        .message-thread {
            background: #f8f9fa;
            padding: 1rem;
            border-radius: 14px;
            margin-bottom: 1rem;
        }

        .message-item {
            background: white;
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 0.5rem;
            border-left: 4px solid #A12B2A;
        }

        /* Footer */
        .footer {
            background: hsl(210 10% 10%);
            color: hsl(0 0% 98%);
            padding: 2rem 1.5rem;
            text-align: center;
        }

        .footer p {
            font-size: 0.875rem;
            color: hsl(215 16% 60%);
        }

        .footer a {
            color: #A12B2A;
            text-decoration: none;
            transition: color 0.2s ease;
        }

        .footer a:hover {
            color: #852325;
        }

        /* Scroll to Top and Home Buttons */
        .scroll-buttons {
            position: fixed;
            bottom: 30px;
            right: 30px;
            display: flex;
            flex-direction: column;
            gap: 12px;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.3s ease, visibility 0.3s ease;
        }

        .scroll-buttons.visible {
            opacity: 1;
            visibility: visible;
        }

        .scroll-btn {
            width: 56px;
            height: 56px;
            border-radius: 50%;
            background: #A12B2A;
            color: white;
            border: none;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            box-shadow: 0 4px 12px rgba(161, 43, 42, 0.3);
            transition: all 0.3s ease;
            text-decoration: none;
        }

        .scroll-btn:hover {
            background: #8A2524;
            transform: translateY(-3px);
            box-shadow: 0 6px 16px rgba(161, 43, 42, 0.4);
        }

        .scroll-btn svg {
            width: 24px;
            height: 24px;
            stroke: white;
        }

        .scroll-btn.scroll-up {
            background: #6D6E71;
            box-shadow: 0 4px 12px rgba(109, 110, 113, 0.3);
        }

        .scroll-btn.scroll-up:hover {
            background: hsl(0 2% 35%);
            box-shadow: 0 6px 16px rgba(109, 110, 113, 0.4);
        }

        /* Responsive Design */
        @media (max-width: 968px) {
            .step-section {
                grid-template-columns: 1fr;
                gap: 2rem;
            }

            .step-info {
                position: static;
            }

            .hero h1 {
                font-size: 2rem;
            }
        }
    </style>
</head>
<body>
    <div class="how-to-container">
        <!-- Header -->
        <header class="header">
            <div class="header-content">
                <div class="logo-section">
                    <img src="/assets/images/logo.png" alt="SpeakUp">
                </div>
                <nav>
                    <a href="/" class="btn-home">Back to Login</a>
                </nav>
            </div>
        </header>

        <!-- Hero Section -->
        <section class="hero">
            <h1>Compliance Portal Guide</h1>
            <p>Complete guide for compliance team members to manage and investigate whistleblowing reports</p>
        </section>

        <!-- Content Section -->
        <div class="content">
            <!-- Step 1: Login -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">1</div>
                    <h2>Login to Portal</h2>
                    <p>Access the compliance portal using your authorized email and password credentials provided by your administrator.</p>
                    <ul>
                        <li>Only authorized compliance team members can access</li>
                        <li>Secure authentication with JWT tokens</li>
                        <li>Role-based access control (Admin, Manager, Investigator, Viewer)</li>
                        <li>Contact your system administrator if you don't have login credentials</li>
                        <li>Failed login attempts are tracked for security</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Login Interface</h3>
                    <label class="demo-label">Email Address</label>
                    <input type="email" class="demo-input" placeholder="your.email@company.com">

                    <label class="demo-label">Password</label>
                    <input type="password" class="demo-input" placeholder="Enter your password">

                    <button class="demo-button">Sign In</button>

                    <div style="margin-top: 1.5rem; padding: 1rem; background: #e0f2fe; border-left: 4px solid #0693e3; border-radius: 8px;">
                        <div style="font-size: 0.875rem; color: #0369a1; line-height: 1.6;">
                            <strong>ℹ️ Need Help?</strong><br>
                            If you don't have login credentials or forgot your password, please contact your system administrator.
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 2: Dashboard Overview -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">2</div>
                    <h2>Dashboard Overview</h2>
                    <p>View real-time statistics and recent reports at a glance on your dashboard.</p>
                    <ul>
                        <li><strong>Company Filter</strong> - Filter dashboard by specific company</li>
                        <li><strong>Total Reports</strong> - All submissions</li>
                        <li><strong>Pending Review</strong> - Awaiting action (shows in notification badge)</li>
                        <li><strong>In Progress</strong> - Under investigation</li>
                        <li><strong>Resolved</strong> - Closed cases</li>
                        <li><strong>Recent Reports</strong> - Latest 10 submissions</li>
                        <li><strong>Quick Actions</strong> - View button on each report</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Dashboard Interface</h3>

                    <!-- Top Navigation with Notifications -->
                    <div style="display: flex; justify-content: space-between; align-items: center; padding: 15px; background: white; border-radius: 8px; margin-bottom: 15px; border-bottom: 1px solid #e0e0e0;">
                        <h4 style="margin: 0; font-size: 18px; font-weight: 700;">Dashboard</h4>
                        <div style="display: flex; align-items: center; gap: 15px;">
                            <div style="position: relative; cursor: pointer;">
                                <span style="font-size: 20px;">🔔</span>
                                <span style="position: absolute; top: -5px; right: -5px; background: #cf2e2e; color: white; border-radius: 50%; width: 18px; height: 18px; font-size: 10px; display: flex; align-items: center; justify-content: center; font-weight: 700;">8</span>
                            </div>
                            <div style="font-size: 12px; color: #666;">Admin User</div>
                        </div>
                    </div>

                    <!-- Company Filter -->
                    <div style="background: white; padding: 15px; border-radius: 8px; margin-bottom: 15px;">
                        <label class="demo-label" style="font-size: 13px;">Filter by Company</label>
                        <select class="demo-input" style="font-size: 13px; padding: 8px;">
                            <option>All Companies</option>
                            <option>ACME-Acme Corporation</option>
                            <option>Your Organization</option>
                        </select>
                    </div>

                    <!-- Stats Cards -->
                    <div style="display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; margin-bottom: 15px;">
                        <div class="stat-card-demo" style="padding: 12px;">
                            <div style="font-size: 12px; color: #666; margin-bottom: 5px;">📊 Total Reports</div>
                            <div class="stat-value" style="font-size: 24px;">24</div>
                        </div>
                        <div class="stat-card-demo" style="border-left-color: #F59E0B; padding: 12px;">
                            <div style="font-size: 12px; color: #666; margin-bottom: 5px;">⏳ Pending Review</div>
                            <div class="stat-value" style="color: #F59E0B; font-size: 24px;">8</div>
                        </div>
                        <div class="stat-card-demo" style="border-left-color: #A12B2A; padding: 12px;">
                            <div style="font-size: 12px; color: #666; margin-bottom: 5px;">🔄 In Progress</div>
                            <div class="stat-value" style="color: #A12B2A; font-size: 24px;">10</div>
                        </div>
                        <div class="stat-card-demo" style="border-left-color: #6D6E71; padding: 12px;">
                            <div style="font-size: 12px; color: #666; margin-bottom: 5px;">✅ Resolved</div>
                            <div class="stat-value" style="color: #6D6E71; font-size: 24px;">6</div>
                        </div>
                    </div>

                    <!-- Recent Reports Table -->
                    <div style="background: white; border-radius: 8px; padding: 12px; font-size: 12px;">
                        <h4 style="margin-bottom: 10px; font-size: 14px;">Recent Reports</h4>
                        <table style="width: 100%; font-size: 11px;">
                            <thead>
                                <tr style="border-bottom: 1px solid #e5e7eb;">
                                    <th style="padding: 6px; text-align: left; color: #666;">Report #</th>
                                    <th style="padding: 6px; text-align: left; color: #666;">Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 6px; font-family: monospace;">12345678</td>
                                    <td style="padding: 6px;"><span class="status-badge status-pending" style="font-size: 10px; padding: 2px 8px;">Pending</span></td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px; font-family: monospace;">12345679</td>
                                    <td style="padding: 6px;"><span class="status-badge status-progress" style="font-size: 10px; padding: 2px 8px;">In Progress</span></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

            <!-- Step 3: View Reports List -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">3</div>
                    <h2>View All Reports</h2>
                    <p>Browse all submitted reports with comprehensive filtering and search capabilities.</p>
                    <ul>
                        <li><strong>Search</strong> - Search reports by keywords</li>
                        <li><strong>Filter by Status</strong> - Pending, In Progress, Resolved, Closed</li>
                        <li><strong>Filter by Priority</strong> - Low, Medium, High, Critical</li>
                        <li><strong>Filter by Company</strong> - Select specific company</li>
                        <li><strong>Filter by Reporter Type</strong> - Employee, Contractor, Vendor, etc.</li>
                        <li><strong>Filter by Language</strong> - English, Arabic, etc.</li>
                        <li>View up to 50 reports per page</li>
                        <li>Click "View" to see report details</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Reports List with Filters</h3>

                    <!-- Filter Section -->
                    <div style="background: white; border-radius: 8px; padding: 12px; margin-bottom: 12px; border: 1px solid #e0e0e0;">
                        <div style="font-size: 11px; font-weight: 700; margin-bottom: 8px; color: #666;">FILTERS</div>
                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 8px; font-size: 11px;">
                            <div>
                                <label style="display: block; margin-bottom: 3px; font-size: 10px; color: #666;">Search</label>
                                <input type="text" placeholder="Search..." style="width: 100%; padding: 6px; border: 1px solid #e0e0e0; border-radius: 6px; font-size: 11px;">
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 3px; font-size: 10px; color: #666;">Status</label>
                                <select style="width: 100%; padding: 6px; border: 1px solid #e0e0e0; border-radius: 6px; font-size: 11px;">
                                    <option>All Statuses</option>
                                    <option>Pending</option>
                                    <option>In Progress</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 3px; font-size: 10px; color: #666;">Priority</label>
                                <select style="width: 100%; padding: 6px; border: 1px solid #e0e0e0; border-radius: 6px; font-size: 11px;">
                                    <option>All Priorities</option>
                                    <option>High</option>
                                    <option>Medium</option>
                                </select>
                            </div>
                            <div>
                                <label style="display: block; margin-bottom: 3px; font-size: 10px; color: #666;">Company</label>
                                <select style="width: 100%; padding: 6px; border: 1px solid #e0e0e0; border-radius: 6px; font-size: 11px;">
                                    <option>All Companies</option>
                                    <option>ACME</option>
                                </select>
                            </div>
                        </div>
                        <button style="margin-top: 8px; padding: 6px 16px; background: #A12B2A; color: white; border: none; border-radius: 6px; font-size: 11px; cursor: pointer;">Apply Filters</button>
                    </div>

                    <!-- Reports Table -->
                    <div style="background: white; border-radius: 8px; padding: 10px; font-size: 11px;">
                        <div style="display: flex; justify-content: space-between; margin-bottom: 8px;">
                            <h4 style="margin: 0; font-size: 13px;">All Reports (125)</h4>
                        </div>
                        <table style="width: 100%; border-collapse: collapse; font-size: 10px;">
                            <thead>
                                <tr style="border-bottom: 2px solid #e5e7eb;">
                                    <th style="padding: 6px; text-align: left; color: #666;">Report #</th>
                                    <th style="padding: 6px; text-align: left; color: #666;">Date</th>
                                    <th style="padding: 6px; text-align: left; color: #666;">Status</th>
                                    <th style="padding: 6px; text-align: left; color: #666;">Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 6px; font-family: monospace; font-weight: 700;">12345678</td>
                                    <td style="padding: 6px;">Jan 10, 2025</td>
                                    <td style="padding: 6px;"><span class="status-badge status-pending" style="font-size: 9px; padding: 2px 6px;">Pending</span></td>
                                    <td style="padding: 6px;"><button style="padding: 3px 10px; background: #A12B2A; color: white; border: none; border-radius: 4px; font-size: 10px; cursor: pointer;">View</button></td>
                                </tr>
                                <tr style="border-bottom: 1px solid #f0f0f0;">
                                    <td style="padding: 6px; font-family: monospace; font-weight: 700;">12345679</td>
                                    <td style="padding: 6px;">Jan 09, 2025</td>
                                    <td style="padding: 6px;"><span class="status-badge status-progress" style="font-size: 9px; padding: 2px 6px;">In Progress</span></td>
                                    <td style="padding: 6px;"><button style="padding: 3px 10px; background: #A12B2A; color: white; border: none; border-radius: 4px; font-size: 10px; cursor: pointer;">View</button></td>
                                </tr>
                                <tr>
                                    <td style="padding: 6px; font-family: monospace; font-weight: 700;">12345680</td>
                                    <td style="padding: 6px;">Jan 08, 2025</td>
                                    <td style="padding: 6px;"><span class="status-badge status-resolved" style="font-size: 9px; padding: 2px 6px;">Resolved</span></td>
                                    <td style="padding: 6px;"><button style="padding: 3px 10px; background: #A12B2A; color: white; border: none; border-radius: 4px; font-size: 10px; cursor: pointer;">View</button></td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>

                        <!-- Step 4: Review Report Details -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">4</div>
                    <h2>Review Report Details</h2>
                    <p>Access complete report information with tabbed interface for evidence, messages, notes, and export options.</p>
                    <ul>
                        <li><strong>Overview</strong> - Report summary and key details</li>
                        <li><strong>Evidence Tab</strong> - View, download evidence files</li>
                        <li><strong>Messages Tab</strong> - Communication with reporter</li>
                        <li><strong>Internal Notes</strong> - Private team notes</li>
                        <li><strong>Export PDF</strong> - Generate report PDF</li>
                        <li><strong>Tags</strong> - Categorize and label reports</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Report Tabs Interface</h3>
                    <!-- Tab Navigation -->
                    <div style="display: flex; border-bottom: 2px solid #e5e7eb; margin-bottom: 1rem;">
                        <div style="padding: 0.75rem 1rem; color: #666; font-size: 0.875rem; cursor: pointer;">Overview</div>
                        <div style="padding: 0.75rem 1rem; border-bottom: 3px solid #A12B2A; color: #A12B2A; font-weight: 700; font-size: 0.875rem; cursor: pointer;">Evidence (3)</div>
                        <div style="padding: 0.75rem 1rem; color: #666; font-size: 0.875rem; cursor: pointer;">Messages (5)</div>
                        <div style="padding: 0.75rem 1rem; color: #666; font-size: 0.875rem; cursor: pointer;">Notes</div>
                    </div>
                    
                    <!-- Evidence Tab Example -->
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                        <div style="font-size: 0.875rem; font-weight: 700; margin-bottom: 0.75rem;">📎 Evidence Files</div>
                        <div style="display: flex; flex-direction: column; gap: 0.5rem;">
                            <div style="display: flex; justify-content: space-between; align-items: center; background: white; padding: 0.75rem; border-radius: 6px;">
                                <span style="font-size: 0.875rem;">📄 document.pdf (245 KB)</span>
                                <div style="display: flex; gap: 0.5rem;">
                                    <button style="padding: 0.25rem 0.75rem; background: #A12B2A; color: white; border: none; border-radius: 6px; font-size: 0.75rem; cursor: pointer;">View</button>
                                    <button style="padding: 0.25rem 0.75rem; background: #F1F5F9; color: #A12B2A; border: 1px solid #ABB8C3; border-radius: 6px; font-size: 0.75rem; cursor: pointer;">Download</button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Export & Tags -->
                    <div style="display: flex; gap: 0.5rem; flex-wrap: wrap;">
                        <button style="padding: 0.5rem 1rem; background: #EF4444; color: white; border: none; border-radius: 8px; font-size: 0.75rem; font-weight: 700; cursor: pointer;">📄 Export PDF</button>
                        <button style="padding: 0.5rem 1rem; background: #A12B2A; color: white; border: none; border-radius: 8px; font-size: 0.75rem; font-weight: 700; cursor: pointer;">🏷️ Add Tag</button>
                    </div>
                </div>
            </div>

            <!-- Step 5: Assign Reports -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">5</div>
                    <h2>Assign to Team Member</h2>
                    <p>Assign reports to specific compliance team members for investigation.</p>
                    <ul>
                        <li>Select from available team members</li>
                        <li>Assign multiple users if needed</li>
                        <li>Notification sent to assigned user</li>
                        <li>Track who is handling each case</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Assignment Interface</h3>
                    <label class="demo-label">Assign To</label>
                    <select class="demo-input">
                        <option>Select team member...</option>
                        <option>John Doe - Investigator</option>
                        <option>Jane Smith - Compliance Manager</option>
                        <option>Mike Johnson - Investigator</option>
                    </select>
                    <button class="demo-button">Assign Report</button>
                    
                    <div style="margin-top: 1.5rem; padding: 1rem; background: #FFE8ED; border-radius: 8px; border: 1px solid #A12B2A;">
                        <div style="font-size: 0.75rem; color: #666;">Currently Assigned To</div>
                        <div style="font-weight: 700; margin-top: 0.25rem; color: #A12B2A;">Jane Smith</div>
                    </div>
                </div>
            </div>

            <!-- Step 6: Update Status & Priority -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">6</div>
                    <h2>Update Status & Priority</h2>
                    <p>Change report status as investigation progresses and set priority levels.</p>
                    <ul>
                        <li>Status: Pending → In Progress → Resolved → Closed</li>
                        <li>Priority: Low, Medium, High, Critical</li>
                        <li>Track progress through timeline</li>
                        <li>Automatic notifications on status change</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Status & Priority Controls</h3>
                    <label class="demo-label">Status</label>
                    <select class="demo-input">
                        <option>Pending</option>
                        <option selected>In Progress</option>
                        <option>Resolved</option>
                        <option>Closed</option>
                    </select>
                    
                    <label class="demo-label">Priority</label>
                    <select class="demo-input">
                        <option>Low</option>
                        <option>Medium</option>
                        <option selected>High</option>
                        <option>Critical</option>
                    </select>
                    
                    <button class="demo-button">Update</button>
                </div>
            </div>

            <!-- Step 7: Communicate with Reporter -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">7</div>
                    <h2>Send Messages to Reporter</h2>
                    <p>Communicate securely with the anonymous reporter while maintaining their confidentiality.</p>
                    <ul>
                        <li>Request additional information</li>
                        <li>Provide updates on investigation</li>
                        <li>Ask clarifying questions</li>
                        <li><strong>Attach files to messages</strong> (PDF, DOC, Excel, Images up to 10MB)</li>
                        <li>View and download attachments from reporter messages</li>
                        <li>Maintain anonymous communication</li>
                        <li>All messages are tracked in report timeline</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Messaging Interface</h3>

                    <!-- Message Thread -->
                    <div class="message-thread" style="max-height: 200px; overflow-y: auto; margin-bottom: 1rem;">
                        <!-- Message from Compliance Team with Attachment -->
                        <div class="message-item" style="margin-bottom: 0.75rem;">
                            <div style="font-size: 0.75rem; color: #666; margin-bottom: 0.25rem; font-weight: 700;">Compliance Team</div>
                            <div style="font-size: 0.9rem; margin-bottom: 0.5rem;">Thank you for your report. We are reviewing the information provided. Please review the attached guidelines.</div>

                            <!-- Attachment Display -->
                            <div style="margin-top: 10px; padding: 10px; background: #f9f9f9; border-radius: 6px; border: 1px solid #e0e0e0;">
                                <div style="display: flex; align-items: center; gap: 10px; font-size: 0.8rem;">
                                    <span style="font-size: 16px;">📎</span>
                                    <div style="flex: 1;">
                                        <div style="font-weight: 400; font-size: 0.8rem; color: #333;">guidelines.pdf</div>
                                        <div style="font-size: 0.7rem; color: #666;">(124.56 KB)</div>
                                    </div>
                                    <div style="display: flex; gap: 4px;">
                                        <button style="padding: 4px 10px; background: #A12B2A; color: white; border: none; border-radius: 4px; font-size: 0.7rem; cursor: pointer;">View</button>
                                        <button style="padding: 4px 10px; background: #f1f5f9; color: #A12B2A; border: 1px solid #abb8c3; border-radius: 4px; font-size: 0.7rem; cursor: pointer;">Download</button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Message from Reporter -->
                        <div class="message-item" style="background: hsl(210, 20%, 96%); border-left-color: #0693e3;">
                            <div style="font-size: 0.75rem; color: #666; margin-bottom: 0.25rem; font-weight: 700;">Reporter</div>
                            <div style="font-size: 0.9rem;">I have additional evidence to share.</div>
                        </div>
                    </div>

                    <!-- New Message Form with Attachment -->
                    <div style="border-top: 1px solid #e0e0e0; padding-top: 1rem;">
                        <textarea class="demo-input" rows="3" placeholder="Type your message to the reporter..." style="margin-bottom: 0.75rem;"></textarea>

                        <!-- Attachment Preview (shown after file selected) -->
                        <div style="padding: 10px; background: #f9fafb; border-radius: 6px; border: 1px solid #e5e7eb; margin-bottom: 0.75rem; font-size: 0.8rem;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span style="font-size: 18px;">📎</span>
                                <div style="flex: 1;">
                                    <div style="font-weight: 400; font-size: 0.85rem; color: #1f2937;">additional-evidence.pdf</div>
                                    <div style="font-size: 0.75rem; color: #6b7280;">342.89 KB</div>
                                </div>
                                <button type="button" style="padding: 4px 10px; font-size: 0.7rem; background: #ef4444; color: white; border: none; border-radius: 4px; cursor: pointer;">Remove</button>
                            </div>
                        </div>

                        <div style="color: #A12B2A; font-size: 0.8rem; margin-bottom: 0.75rem;">✅ File uploaded successfully</div>

                        <!-- Buttons -->
                        <div style="display: flex; align-items: center; gap: 10px;">
                            <button class="demo-button demo-button-secondary" style="width: auto; padding: 10px 16px; display: flex; align-items: center; gap: 8px; box-shadow: none;" title="Attach file">
                                <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                    <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                                </svg>
                                <span style="font-size: 0.85rem;">Attach</span>
                            </button>
                            <button class="demo-button" style="flex: 1; padding: 10px 24px; font-size: 0.9rem;">Send Message</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 8: Add Internal Notes -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">8</div>
                    <h2>Add Internal Notes</h2>
                    <p>Document investigation progress with private notes visible only to compliance team.</p>
                    <ul>
                        <li>Not visible to the reporter</li>
                        <li>Track investigation steps</li>
                        <li>Record findings and actions taken</li>
                        <li>Maintain audit trail</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Internal Notes</h3>
                    <div style="background: #fff3cd; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; border-left: 4px solid #F59E0B;">
                        <div style="font-size: 0.75rem; color: #92400E; margin-bottom: 0.5rem;">🔒 Internal Only - Not visible to reporter</div>
                    </div>
                    <textarea class="demo-input" rows="4" placeholder="Add investigation notes, findings, or actions taken..."></textarea>
                    <button class="demo-button">Add Note</button>
                    
                    <div style="margin-top: 1.5rem; background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                        <div style="font-size: 0.75rem; color: #666;">Previous Notes</div>
                        <div style="margin-top: 0.5rem; padding: 0.75rem; background: white; border-radius: 6px;">
                            <div style="font-size: 0.75rem; color: #666;">Oct 27, 2025 - Jane Smith</div>
                            <div style="margin-top: 0.25rem;">Initial review completed. Evidence collected.</div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 9: Manage Users -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">9</div>
                    <h2>Manage Team Members</h2>
                    <p>Administrators can add, edit, and manage compliance team members and their roles.</p>
                    <ul>
                        <li>Add new team members</li>
                        <li>Assign roles: Admin, Manager, Investigator, Viewer</li>
                        <li>Edit user information</li>
                        <li>Activate/deactivate accounts</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>User Management</h3>
                    <button class="demo-button" style="margin-bottom: 1.5rem;">+ Add New User</button>
                    
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 0.75rem;">
                        <div style="font-weight: 700;">John Doe</div>
                        <div style="font-size: 0.75rem; color: #666; margin-top: 0.25rem;">john.doe@example.com</div>
                        <div style="margin-top: 0.5rem;"><span class="status-badge status-resolved">Investigator</span></div>
                    </div>
                    
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px;">
                        <div style="font-weight: 700;">Jane Smith</div>
                        <div style="font-size: 0.75rem; color: #666; margin-top: 0.25rem;">jane.smith@example.com</div>
                        <div style="margin-top: 0.5rem;"><span class="status-badge status-progress">Compliance Manager</span></div>
                    </div>
                </div>
            </div>

            <!-- Step 10: Manage Companies -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">10</div>
                    <h2>Manage Companies</h2>
                    <p>Add, edit, and manage companies that reporters can select when submitting reports. Companies help categorize reports by organizational entity.</p>
                    <ul>
                        <li>Add new companies with unique codes and names</li>
                        <li>Edit existing company information</li>
                        <li>Set display order for dropdown appearance</li>
                        <li>Activate/deactivate companies</li>
                        <li>Inactive companies are hidden from reporters but retained for existing reports</li>
                        <li>Each company has a unique code (e.g., ACME)</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Company Management Interface</h3>
                    <button class="demo-button" style="margin-bottom: 1.5rem;">+ Add Company</button>

                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid #e5e7eb;">
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Code</th>
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Name</th>
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Status</th>
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid #e5e7eb;">
                                <td style="padding: 0.75rem;"><code style="background: #f3f4f6; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem;">ACME</code></td>
                                <td style="padding: 0.75rem;">ACME-Acme Corporation</td>
                                <td style="padding: 0.75rem;"><span class="status-badge status-resolved">Active</span></td>
                                <td style="padding: 0.75rem;">
                                    <button style="padding: 4px 10px; background: #6B7280; color: white; border: none; border-radius: 6px; font-size: 0.7rem; margin-right: 5px; cursor: pointer;">Edit</button>
                                    <button style="padding: 4px 10px; background: #dc3545; color: white; border: none; border-radius: 6px; font-size: 0.7rem; cursor: pointer;">Deactivate</button>
                                </td>
                            </tr>
                            <tr style="border-bottom: 1px solid #e5e7eb;">
                                <td style="padding: 0.75rem;"><code style="background: #f3f4f6; padding: 2px 6px; border-radius: 4px; font-size: 0.75rem;">OMICR</code></td>
                                <td style="padding: 0.75rem;">Omicron Holdings</td>
                                <td style="padding: 0.75rem;"><span class="status-badge status-resolved">Active</span></td>
                                <td style="padding: 0.75rem;">
                                    <button style="padding: 4px 10px; background: #6B7280; color: white; border: none; border-radius: 6px; font-size: 0.7rem; margin-right: 5px; cursor: pointer;">Edit</button>
                                    <button style="padding: 4px 10px; background: #dc3545; color: white; border: none; border-radius: 6px; font-size: 0.7rem; cursor: pointer;">Deactivate</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Add/Edit Modal Preview -->
                    <div style="margin-top: 1.5rem; padding: 1.5rem; background: #f8f9fa; border-radius: 8px; border: 2px dashed #e5e7eb;">
                        <div style="font-weight: 700; margin-bottom: 1rem; color: #333;">Add Company Form</div>
                        <label class="demo-label">Code <span style="color: #dc3545;">*</span></label>
                        <input type="text" class="demo-input" placeholder="e.g., ACME" style="font-size: 0.875rem;">
                        <small style="display: block; color: #666; margin-bottom: 1rem; font-size: 0.75rem;">Short unique identifier (uppercase)</small>

                        <label class="demo-label">Name <span style="color: #dc3545;">*</span></label>
                        <input type="text" class="demo-input" placeholder="e.g., ACME-Acme Corporation" style="font-size: 0.875rem;">

                        <label class="demo-label">Display Order</label>
                        <input type="number" class="demo-input" value="0" style="font-size: 0.875rem;">
                        <small style="display: block; color: #666; margin-bottom: 1rem; font-size: 0.75rem;">Lower numbers appear first</small>

                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 1rem;">
                            <input type="checkbox" checked>
                            <span style="font-size: 0.875rem;">Active (visible to reporters)</span>
                        </label>

                        <button class="demo-button" style="font-size: 0.875rem; padding: 10px 20px;">Save Company</button>
                    </div>
                </div>
            </div>

            <!-- Step 11: Manage Reporter Types -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">11</div>
                    <h2>Manage Reporter Types</h2>
                    <p>Define and manage the types of reporters who can submit reports. Reporter types help classify who is reporting (e.g., Employee, Contractor, Vendor).</p>
                    <ul>
                        <li>Add new reporter types with unique codes and names</li>
                        <li>Edit existing reporter type information</li>
                        <li>Set display order for dropdown appearance</li>
                        <li>Activate/deactivate reporter types</li>
                        <li>Inactive types are hidden from reporters but retained for existing reports</li>
                        <li>Common types: Employee, Contractor, Vendor, Customer</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Reporter Type Management Interface</h3>
                    <button class="demo-button" style="margin-bottom: 1.5rem;">+ Add Reporter Type</button>

                    <table style="width: 100%; border-collapse: collapse; font-size: 0.875rem;">
                        <thead>
                            <tr style="border-bottom: 2px solid #e5e7eb;">
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Name</th>
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Status</th>
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Display Order</th>
                                <th style="padding: 0.75rem; text-align: left; font-size: 0.75rem; color: #666;">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr style="border-bottom: 1px solid #e5e7eb;">
                                <td style="padding: 0.75rem;">An Employee</td>
                                <td style="padding: 0.75rem;"><span class="status-badge status-resolved">Active</span></td>
                                <td style="padding: 0.75rem;">1</td>
                                <td style="padding: 0.75rem;">
                                    <button style="padding: 4px 10px; background: #6B7280; color: white; border: none; border-radius: 6px; font-size: 0.7rem; margin-right: 5px; cursor: pointer;">Edit</button>
                                    <button style="padding: 4px 10px; background: #dc3545; color: white; border: none; border-radius: 6px; font-size: 0.7rem; cursor: pointer;">Deactivate</button>
                                </td>
                            </tr>
                            <tr style="border-bottom: 1px solid #e5e7eb;">
                                <td style="padding: 0.75rem;">A Contractor</td>
                                <td style="padding: 0.75rem;"><span class="status-badge status-resolved">Active</span></td>
                                <td style="padding: 0.75rem;">2</td>
                                <td style="padding: 0.75rem;">
                                    <button style="padding: 4px 10px; background: #6B7280; color: white; border: none; border-radius: 6px; font-size: 0.7rem; margin-right: 5px; cursor: pointer;">Edit</button>
                                    <button style="padding: 4px 10px; background: #dc3545; color: white; border: none; border-radius: 6px; font-size: 0.7rem; cursor: pointer;">Deactivate</button>
                                </td>
                            </tr>
                            <tr style="border-bottom: 1px solid #e5e7eb;">
                                <td style="padding: 0.75rem;">A Vendor</td>
                                <td style="padding: 0.75rem;"><span class="status-badge status-resolved">Active</span></td>
                                <td style="padding: 0.75rem;">3</td>
                                <td style="padding: 0.75rem;">
                                    <button style="padding: 4px 10px; background: #6B7280; color: white; border: none; border-radius: 6px; font-size: 0.7rem; margin-right: 5px; cursor: pointer;">Edit</button>
                                    <button style="padding: 4px 10px; background: #dc3545; color: white; border: none; border-radius: 6px; font-size: 0.7rem; cursor: pointer;">Deactivate</button>
                                </td>
                            </tr>
                        </tbody>
                    </table>

                    <!-- Add/Edit Modal Preview -->
                    <div style="margin-top: 1.5rem; padding: 1.5rem; background: #f8f9fa; border-radius: 8px; border: 2px dashed #e5e7eb;">
                        <div style="font-weight: 700; margin-bottom: 1rem; color: #333;">Add Reporter Type Form</div>
                        <label class="demo-label">Code <span style="color: #dc3545;">*</span></label>
                        <input type="text" class="demo-input" placeholder="e.g., EMPLOYEE" style="font-size: 0.875rem;">
                        <small style="display: block; color: #666; margin-bottom: 1rem; font-size: 0.75rem;">Short unique identifier (uppercase)</small>

                        <label class="demo-label">Name <span style="color: #dc3545;">*</span></label>
                        <input type="text" class="demo-input" placeholder="e.g., An Employee" style="font-size: 0.875rem;">

                        <label class="demo-label">Display Order</label>
                        <input type="number" class="demo-input" value="0" style="font-size: 0.875rem;">
                        <small style="display: block; color: #666; margin-bottom: 1rem; font-size: 0.75rem;">Lower numbers appear first</small>

                        <label style="display: flex; align-items: center; gap: 8px; margin-bottom: 1rem;">
                            <input type="checkbox" checked>
                            <span style="font-size: 0.875rem;">Active (visible to reporters)</span>
                        </label>

                        <button class="demo-button" style="font-size: 0.875rem; padding: 10px 20px;">Save Reporter Type</button>
                    </div>
                </div>
            </div>

            <!-- Step 12: Manage Forms -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">12</div>
                    <h2>Manage Forms</h2>
                    <p>Create and edit dynamic report forms with multi-language support. Set which form is active for new submissions.</p>
                    <ul>
                        <li>Create new report forms</li>
                        <li>Edit existing form questions</li>
                        <li>Set active form for whistleblowers</li>
                        <li>Add conditional logic to questions</li>
                        <li><strong>Multi-language support</strong> - Arabic and English translations</li>
                        <li>15+ question types (text, textarea, select, radio, checkbox, file upload, etc.)</li>
                        <li>Organize questions into sections</li>
                        <li>Preview form before activation</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Forms Management</h3>
                    <button class="demo-button" style="margin-bottom: 1.5rem;">+ Create New Form</button>

                    <!-- Active Form -->
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; margin-bottom: 0.75rem; border-left: 4px solid #A12B2A;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-weight: 700; margin-bottom: 0.25rem;">Whistleblowing Report Form v2</div>
                                <div style="font-size: 0.75rem; color: #666; margin-bottom: 0.5rem;">15 questions • Last updated: Jan 10, 2025</div>
                                <div style="display: flex; gap: 0.5rem; align-items: center;">
                                    <span style="padding: 0.25rem 0.5rem; background: #A12B2A; color: white; border-radius: 6px; font-size: 0.65rem; font-weight: 700;">🌐 EN</span>
                                    <span style="padding: 0.25rem 0.5rem; background: #A12B2A; color: white; border-radius: 6px; font-size: 0.65rem; font-weight: 700;">🌐 AR</span>
                                    <span style="font-size: 0.7rem; color: #666;">Multi-language support</span>
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <span style="padding: 0.25rem 0.75rem; background: #A12B2A; color: white; border-radius: 12px; font-size: 0.75rem; font-weight: 700;">✓ Active</span>
                                <button style="padding: 0.5rem 1rem; background: #A12B2A; color: white; border: none; border-radius: 8px; font-size: 0.75rem; cursor: pointer;">✏️ Edit</button>
                                <button style="padding: 0.5rem 1rem; background: #A12B2A; color: white; border: none; border-radius: 8px; font-size: 0.75rem; cursor: pointer;">👁️ Preview</button>
                            </div>
                        </div>
                    </div>

                    <!-- Inactive Form -->
                    <div style="background: #f8f9fa; padding: 1rem; border-radius: 8px; border-left: 4px solid #9CA3AF; margin-bottom: 1.5rem;">
                        <div style="display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <div style="font-weight: 700; margin-bottom: 0.25rem;">Whistleblowing Report Form v1</div>
                                <div style="font-size: 0.75rem; color: #666; margin-bottom: 0.5rem;">12 questions • Created: Sep 15, 2024</div>
                                <div style="display: flex; gap: 0.5rem; align-items: center;">
                                    <span style="padding: 0.25rem 0.5rem; background: #9CA3AF; color: white; border-radius: 6px; font-size: 0.65rem; font-weight: 700;">🌐 EN</span>
                                    <span style="font-size: 0.7rem; color: #666;">English only</span>
                                </div>
                            </div>
                            <div style="display: flex; gap: 0.5rem; align-items: center;">
                                <span style="padding: 0.25rem 0.75rem; background: #E5E7EB; color: #666; border-radius: 12px; font-size: 0.75rem; font-weight: 700;">Inactive</span>
                                <button style="padding: 0.5rem 1rem; background: #6B7280; color: white; border: none; border-radius: 8px; font-size: 0.75rem; cursor: pointer;">Set Active</button>
                            </div>
                        </div>
                    </div>

                    <!-- Form Editor Preview -->
                    <div style="padding: 1rem; background: #f8f9fa; border-radius: 8px; border: 2px dashed #e5e7eb;">
                        <div style="font-weight: 700; margin-bottom: 1rem; color: #333; font-size: 0.9rem;">Form Editor - Question Example</div>

                        <!-- Language Tabs -->
                        <div style="display: flex; gap: 0.5rem; margin-bottom: 1rem; border-bottom: 2px solid #e5e7eb; padding-bottom: 0.5rem;">
                            <button style="padding: 0.5rem 1rem; background: #A12B2A; color: white; border: none; border-radius: 6px 6px 0 0; font-size: 0.75rem; cursor: pointer; border-bottom: 3px solid #A12B2A;">English</button>
                            <button style="padding: 0.5rem 1rem; background: white; color: #666; border: 1px solid #e5e7eb; border-bottom: none; border-radius: 6px 6px 0 0; font-size: 0.75rem; cursor: pointer;">العربية (Arabic)</button>
                        </div>

                        <label class="demo-label" style="font-size: 0.8rem;">Question Text (English)</label>
                        <input type="text" class="demo-input" value="What type of concern are you reporting?" style="font-size: 0.8rem; margin-bottom: 0.75rem;">

                        <label class="demo-label" style="font-size: 0.8rem;">Question Type</label>
                        <select class="demo-input" style="font-size: 0.8rem; margin-bottom: 0.75rem;">
                            <option>Select Dropdown</option>
                            <option>Text Input</option>
                            <option>Textarea</option>
                            <option>Radio Buttons</option>
                            <option>Checkboxes</option>
                            <option>File Upload</option>
                        </select>

                        <div style="display: flex; gap: 0.5rem; margin-top: 1rem;">
                            <button style="padding: 0.5rem 1rem; background: #A12B2A; color: white; border: none; border-radius: 8px; font-size: 0.75rem; cursor: pointer;">Save Question</button>
                            <button style="padding: 0.5rem 1rem; background: #F1F5F9; color: #666; border: 1px solid #e5e7eb; border-radius: 8px; font-size: 0.75rem; cursor: pointer;">Add Translation</button>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Step 13: View Analytics -->
            <div class="step-section">
                <div class="step-info">
                    <div class="step-number">13</div>
                    <h2>View Analytics & Reports</h2>
                    <p>Access comprehensive analytics and insights about reporting trends and patterns.</p>
                    <ul>
                        <li>Reports by category breakdown</li>
                        <li>Submission trends over time</li>
                        <li>Resolution time statistics</li>
                        <li>Team performance metrics</li>
                    </ul>
                </div>
                <div class="component-preview">
                    <h3>Analytics Dashboard</h3>
                    <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 8px;">
                        <div style="font-size: 0.875rem; font-weight: 700; margin-bottom: 1rem;">Reports by Category</div>
                        <div style="display: flex; flex-direction: column; gap: 0.75rem;">
                            <div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                    <span style="font-size: 0.75rem;">Fraud</span>
                                    <span style="font-size: 0.75rem; font-weight: 700;">35%</span>
                                </div>
                                <div style="height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden;">
                                    <div style="width: 35%; height: 100%; background: #A12B2A;"></div>
                                </div>
                            </div>
                            <div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                    <span style="font-size: 0.75rem;">Harassment</span>
                                    <span style="font-size: 0.75rem; font-weight: 700;">28%</span>
                                </div>
                                <div style="height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden;">
                                    <div style="width: 28%; height: 100%; background: #A12B2A;"></div>
                                </div>
                            </div>
                            <div>
                                <div style="display: flex; justify-content: space-between; margin-bottom: 0.25rem;">
                                    <span style="font-size: 0.75rem;">Safety Violation</span>
                                    <span style="font-size: 0.75rem; font-weight: 700;">22%</span>
                                </div>
                                <div style="height: 8px; background: #e5e7eb; border-radius: 4px; overflow: hidden;">
                                    <div style="width: 22%; height: 100%; background: #F59E0B;"></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </div>

    <!-- Scroll Buttons -->
    <div class="scroll-buttons" id="scrollButtons">
        <a href="/pages/dashboard.php" class="scroll-btn" title="Back to Dashboard">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12l8.954-8.955c.44-.439 1.152-.439 1.591 0L21.75 12M4.5 9.75v10.125c0 .621.504 1.125 1.125 1.125H9.75v-4.875c0-.621.504-1.125 1.125-1.125h2.25c.621 0 1.125.504 1.125 1.125V21h4.125c.621 0 1.125-.504 1.125-1.125V9.75M8.25 21h8.25" />
            </svg>
        </a>
        <button onclick="scrollToTop()" class="scroll-btn scroll-up" title="Scroll to Top">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4.5 15.75l7.5-7.5 7.5 7.5" />
            </svg>
        </button>
    </div>

    <script>
        // Show/hide scroll buttons based on scroll position
        window.addEventListener('scroll', function() {
            const scrollButtons = document.getElementById('scrollButtons');
            if (window.scrollY > 300) {
                scrollButtons.classList.add('visible');
            } else {
                scrollButtons.classList.remove('visible');
            }
        });

        // Smooth scroll to top
        function scrollToTop() {
            window.scrollTo({
                top: 0,
                behavior: 'smooth'
            });
        }
    </script>
</body>
</html>
