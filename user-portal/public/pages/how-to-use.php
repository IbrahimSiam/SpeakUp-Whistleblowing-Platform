<!DOCTYPE html>
<html lang="en" dir="ltr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>How to Use - SpeakUp</title>
    <style>
    * {
        margin: 0;
        padding: 0;
        box-sizing: border-box;
    }

    body {
        font-family: Arial, "Helvetica Neue", Helvetica, sans-serif;
        background: hsl(0 0% 100%);
        color: #000000;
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
        max-width: 1280px;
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
        background: #8A2524;
        transform: translateY(-2px);
        box-shadow: 0 15px 30px rgba(161, 43, 42, 0.35);
    }

    /* Hero Section */
    .hero {
        background: linear-gradient(135deg, hsl(1 59% 40% / 0.03), hsl(1 59% 40% / 0.08));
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
        color: #636569;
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
        background: linear-gradient(135deg, #A12B2A, #8A2524);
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
        color: #000000;
        line-height: 1.8;
        margin-bottom: 1rem;
    }

    .step-info ul {
        margin-left: 1.5rem;
        margin-bottom: 1rem;
    }

    .step-info li {
        font-size: 1rem;
        color: #636569;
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

    /* Simulate actual components */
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
        background: #8A2524;
        transform: translateY(-2px);
        box-shadow: 0 15px 30px rgba(161, 43, 42, 0.35);
    }

    .demo-button-secondary {
        background: #636569;
        color: white;
        border: none;
        border-radius: 12px;
        padding: 0 1.5rem;
        height: 2.75rem;
        font-size: 1rem;
        font-weight: 400;
        box-shadow: 0 4px 12px rgba(109, 110, 113, 0.3);
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 0.5rem;
        cursor: pointer;
        transition: all 0.3s ease;
    }

    .demo-button-secondary:hover {
        background: hsl(0 2% 35%);
        color: white;
        transform: translateY(-2px);
        box-shadow: 0 8px 16px rgba(109, 110, 113, 0.4);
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

    .demo-input:focus {
        outline: none;
        border-color: #A12B2A;
        box-shadow: 0 0 0 3px rgba(161, 43, 42, 0.1);
    }

    .demo-label {
        display: block;
        font-weight: 700;
        margin-bottom: 0.5rem;
        color: #000000;
        font-size: 0.875rem;
    }

    .language-btn-demo {
        background: #A12B2A;
        color: white;
        border: none;
        border-radius: 12px;
        padding: 1.5rem;
        font-size: 1rem;
        font-weight: 700;
        cursor: pointer;
        transition: all 0.2s;
        width: 100%;
        margin-bottom: 1rem;
        box-shadow: 0 4px 12px rgba(161, 43, 42, 0.25);
    }

    .language-btn-demo:hover {
        background: #852325;
        transform: translateY(-2px);
        box-shadow: 0 8px 20px rgba(161, 43, 42, 0.35);
    }

    .success-box {
        background: #d4edda;
        border: 2px solid #28a745;
        border-radius: 14px;
        padding: 2rem;
        text-align: center;
        margin-bottom: 1.5rem;
    }

    .report-number-display {
        background: white;
        padding: 1.5rem;
        border-radius: 14px;
        margin: 1rem 0;
    }

    .report-number-text {
        font-size: 2rem;
        font-weight: 700;
        color: #A12B2A;
        font-family: monospace;
        letter-spacing: 2px;
    }

    .warning-box {
        background: #fff3cd;
        color: #A12B2A;
        padding: 1rem;
        border-radius: 14px;
        font-size: 0.875rem;
        font-weight: 700;
        margin-bottom: 1rem;
    }

    .form-preview {
        background: #f8f9fa;
        padding: 1.5rem;
        border-radius: 14px;
        margin-top: 1rem;
    }

    .form-field-preview {
        margin-bottom: 1.5rem;
    }

    /* Footer */
    .footer {
        background: hsl(210 10% 10%);
        color: #FFFFFF;
        padding: 2rem 1.5rem;
        text-align: center;
    }

    .footer p {
        font-size: 0.875rem;
        color: #636569;
    }

    .footer a {
        color: #A12B2A;
        text-decoration: none;
        transition: color 0.2s ease;
    }

    .footer a:hover {
        color: #8A2524;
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
        background: #636569;
        box-shadow: 0 4px 12px rgba(109, 110, 113, 0.3);
    }

    .scroll-btn.scroll-up:hover {
        background: hsl(0 2% 35%);
        box-shadow: 0 6px 16px rgba(109, 110, 113, 0.4);
    }

    /* Responsive Design */

    /* iPad / Tablet (≤1024px) */
    @media (max-width: 1024px) {
        .how-to-container {
            padding: 0;
        }

        .header {
            padding: 1.5rem 1rem;
        }

        .header-content {
            padding: 0 1rem;
        }

        .logo-section img {
            height: 45px;
        }

        .hero {
            padding: 3rem 1.5rem;
        }

        .hero p {
            font-size: 1rem;
        }

        .content {
            padding: 2rem 1.5rem;
        }

        .step-section {
            grid-template-columns: 1fr;
            gap: 2rem;
            margin-bottom: 3rem;
        }

        .step-info {
            position: static;
        }

        .component-preview {
            padding: 1.5rem;
        }

        .scroll-buttons {
            bottom: 20px;
            right: 20px;
        }

        .scroll-btn {
            width: 50px;
            height: 50px;
        }

        .scroll-btn svg {
            width: 22px;
            height: 22px;
        }
    }

    /* Mobile (≤768px) */
    @media (max-width: 768px) {
        .header {
            padding: 1rem 0.75rem;
        }

        .header-content {
            padding: 0;
            flex-direction: column;
            gap: 1rem;
            align-items: flex-start;
        }

        .logo-section img {
            height: 40px;
        }

        .btn-home {
            padding: 0.5rem 1rem;
            font-size: 0.875rem;
        }

        .hero {
            padding: 2.5rem 1rem;
        }

        .hero h1 {
            font-size: 2rem;
        }

        .hero p {
            font-size: 0.95rem;
        }

        .content {
            padding: 1.5rem 1rem;
        }

        .step-section {
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .step-number {
            width: 50px;
            height: 50px;
            font-size: 1.5rem;
        }

        .step-info h2 {
            font-size: 1.25rem;
            margin-bottom: 0.75rem;
        }

        .step-info p {
            font-size: 0.95rem;
        }

        .step-info ul {
            font-size: 0.9rem;
            padding-left: 1.25rem;
        }

        .step-info li {
            margin-bottom: 0.5rem;
        }

        .component-preview {
            padding: 1.25rem;
        }

        .component-preview h3 {
            font-size: 1rem;
            margin-bottom: 1rem;
        }

        .demo-button,
        .demo-button-secondary,
        .language-btn-demo {
            font-size: 0.95rem;
            padding: 0.875rem 1.25rem;
        }

        .demo-input,
        .demo-select {
            font-size: 0.95rem;
            padding: 0.75rem 1rem;
        }

        .demo-label {
            font-size: 0.9rem;
        }

        .scroll-buttons {
            bottom: 15px;
            right: 15px;
            gap: 10px;
        }

        .scroll-btn {
            width: 48px;
            height: 48px;
        }

        .scroll-btn svg {
            width: 20px;
            height: 20px;
        }
    }

    /* Small Mobile (≤480px) */
    @media (max-width: 480px) {
        .header {
            padding: 0.875rem 0.5rem;
        }

        .logo-section img {
            height: 35px;
        }

        .btn-home {
            padding: 0.4rem 0.875rem;
            font-size: 0.8rem;
        }

        .hero {
            padding: 2rem 0.875rem;
        }

        .hero p {
            font-size: 0.875rem;
        }

        .content {
            padding: 1.25rem 0.875rem;
        }

        .step-section {
            gap: 1.25rem;
            margin-bottom: 2rem;
        }

        .step-number {
            width: 45px;
            height: 45px;
            font-size: 1.35rem;
        }

        .step-info h2 {
            font-size: 1.125rem;
        }

        .step-info p {
            font-size: 0.875rem;
        }

        .step-info ul {
            font-size: 0.85rem;
        }

        .component-preview {
            padding: 1rem;
        }

        .component-preview h3 {
            font-size: 0.95rem;
        }

        .demo-button,
        .demo-button-secondary,
        .language-btn-demo {
            font-size: 0.875rem;
            padding: 0.75rem 1rem;
        }

        .demo-input,
        .demo-select {
            font-size: 0.875rem;
            padding: 0.625rem 0.875rem;
        }

        .demo-label {
            font-size: 0.85rem;
        }

        .scroll-btn {
            width: 44px;
            height: 44px;
        }

        .scroll-btn svg {
            width: 18px;
            height: 18px;
        }
    }

    /* Landscape Mobile (≤896px height) */
    @media (max-height: 896px) and (orientation: landscape) {
        .hero {
            padding: 2rem 1.5rem;
        }

        .step-section {
            margin-bottom: 2rem;
        }
    }
</style>
</head>
<body>

<!-- Header -->
<header class="header">
    <div class="header-content">
        <div class="logo-section">
            <img src="/assets/images/logo.png" alt="SpeakUp">
        </div>
        <nav>
            <a href="/" class="btn-home">Home</a>
        </nav>
    </div>
</header>

<!-- Hero Section -->
<section class="hero">
    <h1>How to Use SpeakUp</h1>
    <p>Complete step-by-step guide to submitting and tracking your anonymous report</p>
</section>

<div class="how-to-container">
    <!-- Content Section -->
    <div class="content">
        <!-- Step 1: Visit Homepage & Click Make a New Report -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">1</div>
                <h2>Visit Homepage & Make a New Report</h2>
                <p>Start by visiting the SpeakUp homepage and click the "Make a new report" button. This will begin the process of submitting your concern anonymously.</p>
                <ul>
                    <li>Available 24/7 from any device</li>
                    <li>No login required to start</li>
                    <li>Completely anonymous process</li>
                    <li>Learn more about the platform through the information links</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Homepage Interface</h3>
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: #A12B2A; margin-bottom: 1rem;">SpeakUp</div>

                    <!-- Updated: Grey bordered info cards (matches actual homepage) -->
                    <div style="margin: 1rem 0; display: flex; flex-direction: column; gap: 0.75rem;">
                        <div style="padding: 12px 16px; background: transparent; border: 2px solid #636569; border-radius: 12px; text-align: center;">
                            <div style="font-weight: 700; color: #000000; font-size: 0.875rem;">What is the SpeakUp platform</div>
                        </div>
                        <div style="padding: 12px 16px; background: transparent; border: 2px solid #636569; border-radius: 12px; text-align: center;">
                            <div style="font-weight: 700; color: #000000; font-size: 0.875rem;">How to Use</div>
                        </div>
                    </div>

                    <p style="color: #636569; font-size: 0.875rem; margin-bottom: 1.5rem;">Start a trusted conversation by creating a new report.</p>
                </div>
                <button class="demo-button" style="margin-bottom: 1rem;">
                    <span>+</span>
                    <span>Make a new report</span>
                </button>
                <button class="demo-button demo-button-secondary">
                    <span>🔒</span>
                    <span>Log in</span>
                </button>
            </div>
        </div>

        <!-- Step 2: Select Language -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">2</div>
                <h2>Select Language</h2>
                <p>Choose the language in which you want to submit your report. English and Arabic are currently available, with more languages coming soon.</p>
                <ul>
                    <li>English and Arabic are currently available</li>
                    <li>More languages coming soon (Urdu, etc.)</li>
                    <li>Click your preferred language to continue</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Language Selection Interface</h3>
                <p style="text-align: center; color: #000000; font-weight: 700; margin-bottom: 1.5rem; font-size: 1.125rem; border-bottom: 2px solid #e0e0e0; padding-bottom: 1rem;">Select the language in which you want to leave your message</p>
                <button class="language-btn-demo">English - English</button>
                <button class="language-btn-demo">Arabic - العربية</button>
                <button class="language-btn-demo" disabled style="opacity: 0.6; cursor: not-allowed; background: #f3f4f6; color: #9ca3af; box-shadow: none;">
                    Urdu - اردو
                    <small style="display: block; font-size: 12px; margin-top: 5px; opacity: 0.7;">(Coming Soon)</small>
                </button>
            </div>
        </div>

        <!-- Step 3: Create Credentials -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">3</div>
                <h2>Provide Information & Create Password</h2>
                <p>Select your company and role, then create a secure password to protect your report. You'll receive a unique report number that you'll use along with this password to log in later.</p>
                <ul>
                    <li>Select your company from the dropdown</li>
                    <li>Choose your role/reporter type</li>
                    <li>Create a password (minimum 8 characters)</li>
                    <li>Use the generated strong password or create your own</li>
                    <li>Password strength indicator helps you create a secure password</li>
                    <li>These credentials cannot be recovered if lost</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Credentials Creation Form</h3>

                <label class="demo-label" style="color: #636569;">I am <span style="color: #A12B2A;">*</span></label>
                <select class="demo-input">
                    <option>Select your role</option>
                    <option>Employee</option>
                    <option>Contractor</option>
                    <option>Vendor</option>
                    <option>Customer</option>
                </select>

                <label class="demo-label" style="color: #636569;">Select Company <span style="color: #A12B2A;">*</span></label>
                <select class="demo-input">
                    <option>Select your company</option>
                    <option>Your Organization</option>
                    <option>Company A</option>
                </select>

                <label class="demo-label" style="color: #636569;">Password <span style="color: #A12B2A;">*</span></label>
                <input type="password" class="demo-input" placeholder="Enter your password" value="********">
                <small style="display: block; color: #636569; margin-bottom: 0.5rem; font-size: 0.875rem;">Minimum 8 characters</small>

                <!-- Password Strength Indicator -->
                <div style="display: flex; gap: 4px; margin-bottom: 1rem;">
                    <div style="height: 4px; flex: 1; background: #A12B2A; border-radius: 2px;"></div>
                    <div style="height: 4px; flex: 1; background: #A12B2A; border-radius: 2px;"></div>
                    <div style="height: 4px; flex: 1; background: #A12B2A; border-radius: 2px;"></div>
                    <div style="height: 4px; flex: 1; background: #ddd; border-radius: 2px;"></div>
                </div>

                <!-- Generated Password Suggestion -->
                <div style="background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 8px; padding: 12px; margin-bottom: 1rem; cursor: pointer; display: flex; align-items: center; gap: 10px;">
                    <span style="font-size: 18px;">🔍</span>
                    <div style="flex: 1;">
                        <div style="font-size: 12px; color: #636569;">Use generated password</div>
                        <div style="font-size: 14px; font-weight: 700; font-family: monospace;">Kx9@mP2qL4n</div>
                    </div>
                    <span style="color: #A12B2A; font-size: 18px;">🔄</span>
                </div>

                <label class="demo-label">Confirm Password <span style="color: #A12B2A;">*</span></label>
                <input type="password" class="demo-input" placeholder="Confirm your password" value="********">

                <div style="background: rgba(161, 43, 42, 0.1); border-left: 4px solid #A12B2A; border-radius: 8px; padding: 20px; margin-bottom: 20px;">
                    <h3 style="color: #A12B2A; font-size: 18px; font-weight: 700; margin-bottom: 12px; display: flex; align-items: center; gap: 8px;">
                        <span style="font-size: 24px;">⚠️</span>
                        Important Note
                    </h3>
                    <p style="color: #A12B2A; font-size: 15px; line-height: 1.6; margin: 0;">
                        Please keep this password securely for future reference, as it will allow you to log in again to track your report or provide additional information while maintaining your anonymity. <strong>If lost, these credentials cannot be recovered or regenerated anonymously.</strong>
                    </p>
                </div>

                <button class="demo-button">Create Credentials & Continue</button>
            </div>
        </div>

        <!-- Step 4: Save Report Number -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">4</div>
                <h2>Save Your Report Number</h2>
                <p>After creating your credentials, you'll receive a unique 8-digit report number. This is your key to accessing your report.</p>
                <ul>
                    <li>Write down your report number immediately</li>
                    <li>Keep it in a safe and secure place</li>
                    <li>You'll need it along with your password to log in</li>
                    <li>This cannot be recovered if lost</li>
                    <li>It maintains your anonymity - no email or phone required</li>
                </ul>
                <p style="color: #A12B2A; font-weight: 700;">⚠️ Without this number, you cannot access your report!</p>
            </div>
            <div class="component-preview">
                <h3>Your Report Number</h3>
                <div style="background: rgba(161, 43, 42, 0.05); border: 2px solid #A12B2A; border-radius: 8px; padding: 30px; margin-bottom: 30px; text-align: center;">
                    <h4 style="color: #A12B2A; font-size: 20px; font-weight: 700; margin-bottom: 15px;">
                        ✅ Your credentials have been created!
                    </h4>
                    <p style="color: #A12B2A; margin-bottom: 20px; font-size: 16px;">
                        Your report number is:
                    </p>
                    <div style="background: white; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                        <div style="font-size: 32px; font-weight: 700; color: #A12B2A; font-family: monospace; letter-spacing: 2px;">12345678</div>
                    </div>
                    <div style="background: rgba(161, 43, 42, 0.1); border-left: 4px solid #A12B2A; border-radius: 8px; padding: 15px; margin-bottom: 20px; text-align: left;">
                        <div style="color: #A12B2A; font-size: 15px; line-height: 1.6;">
                            <p style="margin: 0 0 10px 0; display: flex; align-items: center; gap: 8px; font-weight: 700;">
                                <span style="font-size: 20px;">⚠️</span>
                                <strong>IMPORTANT:</strong>
                            </p>
                            <ul style="margin: 0; padding-left: 35px; list-style-type: disc;">
                                <li style="margin-bottom: 8px;"><strong>Keep your report number and password credentials safe</strong></li>
                                <li style="margin-bottom: 8px;"><strong>You need them to access your report later and maintain your anonymity</strong></li>
                                <li style="margin-bottom: 0;"><strong>This cannot be recovered later</strong></li>
                            </ul>
                        </div>
                    </div>
                    <button class="demo-button" style="margin-top: 1rem;">
                        <span>Continue to Report Form</span>
                        <span style="font-size: 20px; line-height: 1;">→</span>
                    </button>
                </div>
            </div>
        </div>

        <!-- Step 5: Fill Report Form -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">5</div>
                <h2>Fill Out the Report Form</h2>
                <p>Fill out the dynamic report form with detailed information about the concern you're reporting. The form adapts based on your answers with conditional questions.</p>
                <ul>
                    <li>The page header shows "Your Voice. Our Commitment" (or in Arabic if selected)</li>
                    <li>Answer all required questions marked with *</li>
                    <li>Select from dropdown options where applicable</li>
                    <li>Provide detailed descriptions in text areas</li>
                    <li>Upload supporting files if needed (PDF, Word, Excel, Images up to 10MB each)</li>
                    <li>You can select multiple files at once (Ctrl/Cmd + Click)</li>
                    <li>Files are uploaded immediately when selected</li>
                    <li>Some questions may appear based on your previous answers (conditional logic)</li>
                    <li>All information is kept strictly confidential</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Report Form Example</h3>

                <!-- Page Header -->
                <div style="font-size: 24px; font-weight: 700; color: #000000; padding-bottom: 15px; border-bottom: 2px solid #e0e0e0; margin-bottom: 30px;">
                    Your Voice. Our Commitment
                </div>

                <!-- Form Questions -->
                <div class="form-field-preview">
                    <label class="demo-label">Type of Concern <span style="color: #A12B2A;">*</span></label>
                    <select class="demo-input">
                        <option>Select an option from the list</option>
                        <option>Fraud or Financial Misconduct</option>
                        <option>Harassment or Discrimination</option>
                        <option>Safety Violation</option>
                        <option>Conflict of Interest</option>
                        <option>Other</option>
                    </select>
                </div>

                <div class="form-field-preview">
                    <label class="demo-label">Please describe your concern in detail <span style="color: #A12B2A;">*</span></label>
                    <textarea class="demo-input" rows="4" placeholder="Provide as much detail as possible..." style="resize: vertical; font-family: inherit;"></textarea>
                </div>

                <div class="form-field-preview">
                    <label class="demo-label">When did this incident occur? <span style="color: #A12B2A;">*</span></label>
                    <input type="text" class="demo-input" placeholder="e.g., Last week, January 2025, etc.">
                </div>

                <div class="form-field-preview">
                    <label class="demo-label">Upload Supporting Documents (Optional)</label>
                    <input type="file" class="demo-input" multiple accept=".pdf,.doc,.docx,.xls,.xlsx,.jpg,.jpeg,.png">
                    <small style="display: block; color: #636569; margin-top: 0.5rem; font-size: 0.875rem; line-height: 1.5;">
                        📎 Accepted formats: PDF, Word, Excel, Images (Max 10MB per file)<br>
                        💡 <strong>Tip:</strong> You can select multiple files at once (Ctrl/Cmd + Click)
                    </small>

                    <!-- File Upload Status (shown after files are selected) -->
                    <div style="margin-top: 0.75rem; padding: 10px; background: #d1fae5; border-radius: 8px; color: #A12B2A; font-size: 0.875rem;">
                        ✓ 2 file(s) uploaded successfully
                    </div>

                    <!-- Uploaded Files List -->
                    <div style="margin-top: 0.75rem;">
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px; background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 8px; margin-bottom: 0.5rem;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span>📎</span>
                                <div>
                                    <div style="font-size: 0.875rem; font-weight: 400; color: #000000;">evidence-document.pdf</div>
                                    <div style="font-size: 0.75rem; color: #636569;">245.67 KB</div>
                                </div>
                            </div>
                            <span style="cursor: pointer; color: #636569; font-weight: bold;" title="Remove file">✕</span>
                        </div>
                        <div style="display: flex; align-items: center; justify-content: space-between; padding: 10px; background: #f8f9fa; border: 1px solid #e0e0e0; border-radius: 8px;">
                            <div style="display: flex; align-items: center; gap: 10px;">
                                <span>📎</span>
                                <div>
                                    <div style="font-size: 0.875rem; font-weight: 400; color: #000000;">screenshot.png</div>
                                    <div style="font-size: 0.75rem; color: #636569;">512.34 KB</div>
                                </div>
                            </div>
                            <span style="cursor: pointer; color: #636569; font-weight: bold;" title="Remove file">✕</span>
                        </div>
                    </div>
                </div>

                <!-- Form Buttons -->
                <div style="display: flex; gap: 15px; justify-content: flex-end; margin-top: 2rem; padding-top: 2rem; border-top: 1px solid #e0e0e0;">
                    <button class="demo-button demo-button-secondary" style="width: auto; padding: 14px 30px;">Back</button>
                    <button class="demo-button" style="width: auto; padding: 14px 30px;">Submit Report</button>
                </div>
            </div>
        </div>

        <!-- Step 6: Report Submitted Successfully -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">6</div>
                <h2>Report Submitted Successfully</h2>
                <p>After submitting your report, you'll see a success page showing your report number again. You can optionally receive your report credentials via email using a secure verification process.</p>
                <ul>
                    <li>Your report has been submitted to the compliance team</li>
                    <li>You can expect a response within one week</li>
                    <li>Your report number is displayed again - make sure you saved it</li>
                    <li>Optionally, receive credentials via email (completely secure)</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Success Page</h3>
                <div style="background: #f8f9fa; padding: 2rem; border-radius: 8px; text-align: center; margin-bottom: 1.5rem;">
                    <h4 style="font-size: 1.125rem; color: #A12B2A; font-weight: 400; margin-bottom: 1rem; line-height: 1.4;">
                        Thank you for sharing your concern.<br>
                        You can expect a response within one week.
                    </h4>
                    <div style="font-size: 1.25rem; color: #A12B2A; font-weight: 700; margin-top: 1rem;">
                        Your report number is: <strong style="font-weight: 700; font-size: 1.5rem;">12345678</strong>
                    </div>
                    <p style="margin-top: 1rem; color: #A12B2A; font-weight: 700; font-size: 0.875rem;">
                        ⚠️ Please save this report number! You will need it to check your report status.
                    </p>
                </div>

                <div style="border-top: 2px solid #e0e0e0; padding-top: 1.5rem;">
                    <p style="font-size: 0.875rem; color: #636569; margin-bottom: 1rem;">
                        <strong>Optional:</strong> Receive Report Details via Email
                    </p>
                    <input type="email" class="demo-input" placeholder="your.email@example.com" style="font-size: 0.875rem;">
                    <small style="display: block; color: #999; margin-bottom: 1rem; font-size: 0.75rem;">
                        Your email will not be stored - completely confidential
                    </small>
                    <button class="demo-button" style="font-size: 0.875rem; padding: 12px 24px;">Send Verification Code</button>
                </div>
            </div>
        </div>

        <!-- Step 7: Receive Report Details via Email (Optional) -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">7</div>
                <h2>Receive Report Details via Email (Optional)</h2>
                <p>If you want to receive your report number and password via email for safekeeping, you can request them through a secure verification process. This is completely optional and your email is not stored.</p>
                <ul>
                    <li>On the success page, optionally enter your email address</li>
                    <li>Click "Send Verification Code" to receive a 6-digit code</li>
                    <li>Check your email inbox for the verification code</li>
                    <li>Enter the code within 10 minutes (expires after)</li>
                    <li>Once verified, your report number and password will be sent to your email</li>
                    <li>Your email address is NOT stored - remains completely confidential</li>
                    <li>You have 3 attempts to enter the correct verification code</li>
                    <li>You can resend the code if needed</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Receive Credentials via Email</h3>

                <!-- Step 1: Enter Email -->
                <div style="margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 2px dashed #e0e0e0;">
                    <p style="font-size: 0.95rem; color: #000000; font-weight: 700; margin-bottom: 0.5rem;">Step 1: Enter Your Email</p>
                    <p style="font-size: 0.8rem; color: #636569; margin-bottom: 0.5rem;">
                        Enter your email to receive your report number and password.
                    </p>
                    <p style="font-size: 0.75rem; color: #999; margin-bottom: 1rem;">
                        Your email address will not be stored and remains completely confidential.
                    </p>
                    <input type="email" class="demo-input" placeholder="your.email@example.com">
                    <button class="demo-button">Send Verification Code</button>
                </div>

                <!-- Step 2: Verification Code Input -->
                <div style="margin-bottom: 2rem; padding-bottom: 2rem; border-bottom: 2px dashed #e0e0e0;">
                    <p style="font-size: 0.95rem; color: #000000; font-weight: 700; margin-bottom: 0.5rem;">Step 2: Enter Verification Code</p>
                    <p style="font-size: 0.8rem; color: #636569; margin-bottom: 1rem;">
                        We've sent a 6-digit code to <strong>your.email@example.com</strong>
                    </p>
                    <p style="font-size: 0.75rem; color: #999; margin-bottom: 1rem;">
                        Code expires in 10 minutes. Check your inbox and enter the code below.
                    </p>
                    <input type="text" class="demo-input" placeholder="000000" maxlength="6" style="text-align: center; font-size: 24px; letter-spacing: 8px; font-weight: bold;">
                    <button class="demo-button">Verify Code</button>
                    <p style="text-align: center; margin-top: 1rem;">
                        <a href="#" style="color: #A12B2A; text-decoration: underline; font-size: 0.875rem;">Resend Code</a>
                    </p>
                </div>

                <!-- Step 3: Success Message -->
                <div style="background: #d4edda; border: 1px solid #c3e6cb; padding: 1.5rem; border-radius: 8px; text-align: center;">
                    <p style="color: #155724; font-weight: 700; font-size: 1rem;">✅ Report details sent successfully!</p>
                    <small style="color: #155724;">Check your inbox for your report number and password</small>
                </div>

                <div style="margin-top: 1.5rem; text-align: center; font-size: 0.875rem;">
                    <a href="#" style="color: #A12B2A; text-decoration: underline;">Sign in to My Report</a>
                    <span style="color: #ccc; margin: 0 10px;">|</span>
                    <a href="#" style="color: #A12B2A; text-decoration: underline;">Submit Another Report</a>
                </div>
            </div>
        </div>

        <!-- Step 8: Log In to Track Your Report -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">8</div>
                <h2>Log In to Track Your Report</h2>
                <p>Use your report number and password to log in anytime and check the status of your report, view responses from the compliance team, and exchange messages.</p>
                <ul>
                    <li>Click "Log in" button on the homepage</li>
                    <li>Enter your 8-digit report number</li>
                    <li>Enter your password</li>
                    <li>Access your report dashboard</li>
                    <li>View report status and timeline</li>
                    <li>Read messages from the compliance team</li>
                    <li>Reply to messages and provide additional information</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Login Page</h3>
                <div style="text-align: center; margin-bottom: 1.5rem;">
                    <div style="font-size: 1.5rem; font-weight: 700; color: #A12B2A; margin-bottom: 2rem;">SpeakUp</div>
                </div>

                <label class="demo-label">Report Number</label>
                <input type="text" class="demo-input" placeholder="Enter your 8-digit report number" maxlength="8" value="12345678">

                <label class="demo-label">Password</label>
                <div style="position: relative; margin-bottom: 1.5rem;">
                    <input type="password" class="demo-input" placeholder="Enter your password" value="********" style="padding-right: 45px;">
                    <button type="button" style="position: absolute; right: 10px; top: 50%; transform: translateY(-50%); background: none; border: none; cursor: pointer; padding: 5px;">
                        <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path>
                            <circle cx="12" cy="12" r="3"></circle>
                        </svg>
                    </button>
                </div>

                <button class="demo-button">
                    Log in
                </button>

                <a href="#" class="demo-button-secondary" style="text-decoration: none; width: 100%; margin-top: 1rem;">
                    ← Back to Home
                </a>
            </div>
        </div>

        <!-- Step 9: Communicate Securely with Compliance Team -->
        <div class="step-section">
            <div class="step-info">
                <div class="step-number">9</div>
                <h2>Communicate Securely with Compliance Team</h2>
                <p>Once logged in, you can exchange messages with the compliance team through a secure messaging system while maintaining your complete anonymity.</p>
                <ul>
                    <li>View your report details and current status</li>
                    <li>Send and receive messages securely</li>
                    <li>Attach files to your messages (PDF, Word, Excel, Images up to 10MB)</li>
                    <li>View and download attachments from compliance team messages</li>
                    <li>Provide additional information if requested</li>
                    <li>Stay updated on investigation progress</li>
                    <li>All communications are encrypted and confidential</li>
                    <li>Your identity remains anonymous throughout the process</li>
                </ul>
            </div>
            <div class="component-preview">
                <h3>Report Dashboard & Messaging</h3>

                <!-- Report Status Card -->
                <div style="background: #f8f9fa; padding: 1.5rem; border-radius: 14px; margin-bottom: 1.5rem; border-left: 4px solid #A12B2A;">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                        <span style="font-size: 0.875rem; color: #636569;">Report #12345678</span>
                        <span style="background: rgba(255, 165, 0, 0.1); color: rgb(255, 140, 0); padding: 4px 12px; border-radius: 12px; font-size: 0.75rem; font-weight: 700;">Investigating</span>
                    </div>
                    <p style="font-size: 0.875rem; color: #000000; margin: 0;">
                        Your report has been received and is being reviewed by our compliance team.
                    </p>
                </div>

                <!-- Message History -->
                <h4 style="font-size: 0.95rem; font-weight: 700; color: #000000; margin-bottom: 1rem;">Messages</h4>
                <div style="background: #f8f9fa; padding: 1rem; border-radius: 14px; margin-bottom: 1rem; max-height: 250px; overflow-y: auto;">
                    <!-- Message from Compliance Team -->
                    <div style="background: hsl(210, 20%, 97%); padding: 1rem; border-radius: 10px; margin-bottom: 0.75rem; border-left: 3px solid #ABB8C3;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <div style="font-size: 0.875rem; font-weight: 700; color: #1f2937;">Compliance Team</div>
                            <div style="font-size: 0.75rem; color: #999;">Jan 10, 2025 • 2:30 PM</div>
                        </div>
                        <div style="font-size: 0.875rem; color: #000000; line-height: 1.6;">Thank you for your report. We're reviewing the information provided and may contact you for additional details.</div>

                        <!-- Attachment from Compliance Team -->
                        <div style="margin-top: 0.75rem; padding: 0.75rem; background: rgba(255,255,255,0.5); border-radius: 8px; border: 1px solid #e5e7eb;">
                            <div style="display: flex; align-items: center; gap: 0.75rem;">
                                <span style="font-size: 20px;">📎</span>
                                <div style="flex: 1;">
                                    <div style="font-weight: 400; font-size: 0.875rem; color: #1f2937;">investigation-guidelines.pdf</div>
                                    <div style="font-size: 0.75rem; color: #6b7280;">124.56 KB</div>
                                </div>
                                <div style="display: flex; gap: 6px;">
                                    <span style="padding: 4px 10px; font-size: 0.75rem; font-weight: 400; border-radius: 6px; background: #A12B2A; color: white; cursor: pointer;">View</span>
                                    <span style="padding: 4px 10px; font-size: 0.75rem; font-weight: 400; border-radius: 6px; background: #F1F5F9; color: #A12B2A; border: 1px solid #ABB8C3; cursor: pointer;">Download</span>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Message from You -->
                    <div style="background: hsl(210, 20%, 96%); padding: 1rem; border-radius: 10px; border-left: 3px solid #A12B2A;">
                        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 0.5rem;">
                            <div style="font-size: 0.875rem; font-weight: 700; color: #A12B2A;">You</div>
                            <div style="font-size: 0.75rem; color: #999;">Jan 11, 2025 • 10:15 AM</div>
                        </div>
                        <div style="font-size: 0.875rem; color: #000000; line-height: 1.6;">I have additional evidence to share regarding this matter.</div>
                    </div>
                </div>

                <!-- New Message Input with Attachment -->
                <div style="border-top: 1px solid hsl(210, 14%, 71%); padding-top: 1rem; margin-top: 1rem;">
                    <label style="display: block; font-weight: 700; margin-bottom: 0.5rem; color: #1f2937; font-size: 0.875rem;">Send a Message</label>
                    <textarea class="demo-input" rows="3" placeholder="Type your message to the compliance team..." style="resize: vertical; font-family: inherit; margin-bottom: 0.75rem;"></textarea>

                    <!-- Attachment Preview (shown after file selected) -->
                    <div style="padding: 12px; background: #f9fafb; border-radius: 8px; border: 1px solid #e5e7eb; display: flex; align-items: center; gap: 12px; margin-bottom: 0.75rem;">
                        <span style="font-size: 24px;">📎</span>
                        <div style="flex: 1;">
                            <div style="font-weight: 400; font-size: 14px; color: #1f2937;">additional-evidence.jpg</div>
                            <div style="font-size: 12px; color: #6b7280;">342.89 KB</div>
                        </div>
                        <button type="button" style="padding: 4px 12px; font-size: 12px; background: #ef4444; color: white; border: none; border-radius: 6px; cursor: pointer;">Remove</button>
                    </div>

                    <!-- Status message -->
                    <div style="margin-bottom: 0.75rem; color: #A12B2A; font-size: 14px;">✅ File uploaded successfully</div>

                    <!-- Buttons -->
                    <div style="display: flex; align-items: center; gap: 0.75rem;">
                        <button class="demo-button demo-button-secondary" style="width: 44px; height: 44px; padding: 0; display: flex; align-items: center; justify-content: center; flex-shrink: 0;" title="Attach file">
                            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="m21.44 11.05-9.19 9.19a6 6 0 0 1-8.49-8.49l8.57-8.57A4 4 0 1 1 18 8.84l-8.59 8.57a2 2 0 0 1-2.83-2.83l8.49-8.48"></path>
                            </svg>
                        </button>
                        <button class="demo-button" style="flex: 1; padding: 14px 24px; height: 44px;">
                            Send Message
                        </button>
                    </div>
                </div>
            </div>
        </div>
    </div>

</div>

<!-- Scroll Buttons -->
<div class="scroll-buttons" id="scrollButtons">
    <a href="/" class="scroll-btn" title="Back to Home">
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
