<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Information - SpeakUp</title>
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

        .info-container {
            max-width: 1280px;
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

        .brand-name {
            color: white;
            font-size: 1.875rem;
            font-weight: 700;
        }

        .nav-links {
            display: flex;
            gap: 1.5rem;
            align-items: center;
        }

        .nav-link {
            color: white;
            text-decoration: none;
            font-weight: 500;
            transition: opacity 0.2s;
        }

        .nav-link:hover {
            opacity: 0.8;
        }

        .btn-home {
            background: #A12B2A;
            color: white;
            padding: 0.75rem 1.5rem;
            border-radius: 14px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.2s;
        }

        .btn-home:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(0, 0, 0, 0.15);
            opacity: 0.9;
        }

        /* Hero Section */
        .hero {
            background: linear-gradient(135deg, #F0FDF4, #DCFCE7);
            padding: 4rem 1.5rem;
            text-align: center;
        }

        .hero h1 {
            font-size: 3rem;
            font-weight: 800;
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

        .section {
            max-width: 1000px;
            margin: 0 auto 4rem auto;
        }

        .section h2 {
            font-size: 2.25rem;
            font-weight: 700;
            color: #A12B2A;
            margin-bottom: 1.5rem;
        }

        .section p {
            font-size: 1.125rem;
            color: hsl(210 30% 12%);
            margin-bottom: 1rem;
            line-height: 1.8;
        }

        /* Feature Cards */
        .features {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-top: 3rem;
        }

        .feature-card {
            background: white;
            border-radius: 28px;
            padding: 2rem;
            box-shadow: 0 10px 24px rgba(0, 0, 0, 0.08);
            transition: all 0.3s ease;
            border: 1px solid hsl(214 32% 91%);
        }

        .feature-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.12);
        }

        .feature-icon {
            width: 64px;
            height: 64px;
            background: linear-gradient(135deg, #A12B2A, #852325);
            border-radius: 14px;
            display: flex;
            align-items: center;
            justify-content: center;
            margin-bottom: 1.5rem;
        }

        .feature-icon svg {
            width: 32px;
            height: 32px;
            stroke: white;
        }

        .feature-card h3 {
            font-size: 1.5rem;
            font-weight: 700;
            color: #A12B2A;
            margin-bottom: 1rem;
        }

        .feature-card p {
            font-size: 1rem;
            color: hsl(215 16% 47%);
            line-height: 1.6;
        }

        /* FAQ Section */
        .faq {
            background: hsl(210 20% 96%);
            padding: 4rem 1.5rem;
            margin-top: 4rem;
        }

        .faq-container {
            max-width: 900px;
            margin: 0 auto;
        }

        .faq h2 {
            font-size: 2.25rem;
            font-weight: 700;
            color: #A12B2A;
            margin-bottom: 2rem;
            text-align: center;
        }

        .faq-item {
            background: white;
            border-radius: 14px;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.05);
        }

        .faq-question {
            font-size: 1.25rem;
            font-weight: 600;
            color: #A12B2A;
            margin-bottom: 0.75rem;
        }

        .faq-answer {
            font-size: 1rem;
            color: hsl(210 30% 12%);
            line-height: 1.8;
        }

        /* Contact Section */
        .contact {
            background: linear-gradient(135deg, #A12B2A, #852325);
            padding: 4rem 1.5rem;
            color: white;
            text-align: center;
        }

        .contact h2 {
            font-size: 2.25rem;
            font-weight: 700;
            margin-bottom: 1rem;
            color: white;
        }

        .contact p {
            font-size: 1.25rem;
            margin-bottom: 2rem;
            color: rgba(255, 255, 255, 0.9);
        }

        .contact-info {
            display: flex;
            flex-wrap: wrap;
            gap: 2rem;
            justify-content: center;
            margin-top: 2rem;
        }

        .contact-item {
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }

        .contact-item svg {
            width: 24px;
            height: 24px;
            stroke: white;
        }

        .contact-item a {
            color: white;
            text-decoration: none;
            font-weight: 500;
        }

        .contact-item a:hover {
            text-decoration: underline;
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
        }

        .footer a:hover {
            text-decoration: underline;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .hero h1 {
                font-size: 2rem;
            }

            .hero p {
                font-size: 1rem;
            }

            .section h2 {
                font-size: 1.75rem;
            }

            .features {
                grid-template-columns: 1fr;
            }

            .header-content {
                flex-direction: column;
                gap: 1rem;
            }

            .nav-links {
                flex-direction: column;
                gap: 0.75rem;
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
            <nav class="nav-links">
                <a href="/" class="btn-home">Home</a>
            </nav>
        </div>
    </header>

    <!-- Hero Section -->
    <section class="hero">
        <h1>About SpeakUp</h1>
        <p>Secure Whistleblowing Platform</p>
    </section>

    <!-- Main Content -->
    <div class="info-container">
        <div class="content">
            <!-- About SpeakUp Section -->
            <div class="section">
                <h2>What is SpeakUp?</h2>
                <p>
                    SpeakUp is a secure whistleblowing platform designed to empower individuals
                    to report concerns, misconduct, or unethical behavior in a safe and confidential environment. Our platform
                    ensures that every voice matters and is heard without fear of retaliation.
                </p>
                <p>
                    Managed by the compliance team, SpeakUp provides a trusted
                    channel for organizations to receive, manage, and respond to reports with complete transparency and integrity.
                </p>
            </div>

            <!-- Features Section -->
            <div class="section">
                <h2>Key Features</h2>
                <div class="features">
                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75m-3-7.036A11.959 11.959 0 013.598 6 11.99 11.99 0 003 9.749c0 5.592 3.824 10.29 9 11.623 5.176-1.332 9-6.03 9-11.622 0-1.31-.21-2.571-.598-3.751h-.152c-3.196 0-6.1-1.248-8.25-3.285z" />
                            </svg>
                        </div>
                        <h3>Complete Anonymity</h3>
                        <p>
                            Your identity is protected at all times. Report concerns without revealing who you are,
                            ensuring complete confidentiality and peace of mind.
                        </p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
                            </svg>
                        </div>
                        <h3>Encrypted Communication</h3>
                        <p>
                            All communications are encrypted end-to-end using industry-standard protocols, ensuring that
                            your information remains secure and untraceable.
                        </p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6v6h4.5m4.5 0a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3>24/7 Availability</h3>
                        <p>
                            Access the platform anytime, anywhere. Our system is available around the clock to receive
                            and process your reports, ensuring timely action.
                        </p>
                    </div>

                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 8.511c.884.284 1.5 1.128 1.5 2.097v4.286c0 1.136-.847 2.1-1.98 2.193-.34.027-.68.052-1.02.072v3.091l-3-3c-1.354 0-2.694-.055-4.02-.163a2.115 2.115 0 01-.825-.242m9.345-8.334a2.126 2.126 0 00-.476-.095 48.64 48.64 0 00-8.048 0c-1.131.094-1.976 1.057-1.976 2.192v4.286c0 .837.46 1.58 1.155 1.951m9.345-8.334V6.637c0-1.621-1.152-3.026-2.76-3.235A48.455 48.455 0 0011.25 3c-2.115 0-4.198.137-6.24.402-1.608.209-2.76 1.614-2.76 3.235v6.226c0 1.621 1.152 3.026 2.76 3.235.577.075 1.157.14 1.74.194V21l4.155-4.155" />
                            </svg>
                        </div>
                        <h3>Two-Way Communication</h3>
                        <p>
                            Stay informed throughout the process. Receive updates and communicate securely with
                            compliance officers while maintaining your anonymity.
                        </p>
                    </div>

                </div>
            </div>

        </div>

        <!-- FAQ Section -->
        <section class="faq">
            <div class="faq-container">
                <h2>Frequently Asked Questions</h2>

                <div class="faq-item">
                    <div class="faq-question">How is my identity protected?</div>
                    <div class="faq-answer">
                        Your identity is protected through advanced encryption and anonymization technologies. You can choose
                        to remain completely anonymous throughout the reporting process. We do not track IP addresses or
                        collect identifying information unless you voluntarily provide it.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">What types of concerns can I report?</div>
                    <div class="faq-answer">
                        You can report any concerns related to misconduct, unethical behavior, fraud, harassment, safety
                        violations, discrimination, or any other issues that violate organizational policies or legal standards.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">How long does it take to receive a response?</div>
                    <div class="faq-answer">
                        Response times vary depending on the nature and complexity of the report. Typically, you can expect
                        an initial acknowledgment within 48-72 hours. Full investigations may take 7 to 15 days, and you
                        will receive regular updates throughout the process.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Can I track the status of my report?</div>
                    <div class="faq-answer">
                        Yes! When you submit a report, you will receive a unique tracking number that allows you to log back
                        into the system and check the status of your report, view updates, and communicate securely with
                        compliance officers.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">Is the platform available in multiple languages?</div>
                    <div class="faq-answer">
                        Yes, SpeakUp supports both Arabic and English to ensure accessibility for all users. Additional
                        languages may be available depending on organizational requirements.
                    </div>
                </div>

                <div class="faq-item">
                    <div class="faq-question">What happens after I submit a report?</div>
                    <div class="faq-answer">
                        Once submitted, your report is reviewed by our compliance team and forwarded to the appropriate
                        organizational authorities. An investigation is initiated, and you will receive updates on the
                        progress. All information is handled with strict confidentiality.
                    </div>
                </div>
            </div>
        </section>

        <!-- Contact Section -->
        <section class="contact">
            <h2>Need Help?</h2>
            <p>Our team is here to assist you with any questions or concerns.</p>
            <div class="contact-info">
                <div class="contact-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21.75 6.75v10.5a2.25 2.25 0 01-2.25 2.25h-15a2.25 2.25 0 01-2.25-2.25V6.75m19.5 0A2.25 2.25 0 0019.5 4.5h-15a2.25 2.25 0 00-2.25 2.25m19.5 0v.243a2.25 2.25 0 01-1.07 1.916l-7.5 4.615a2.25 2.25 0 01-2.36 0L3.32 8.91a2.25 2.25 0 01-1.07-1.916V6.75" />
                    </svg>
                    <a href="mailto:info@example.com">info@example.com</a>
                </div>
                <div class="contact-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
                    </svg>
                    <a href="#" target="_blank" rel="noopener noreferrer">SpeakUp Platform</a>
                </div>
            </div>
        </section>
    </div>

    <!-- Footer -->
    <footer class="footer">
        <p>&copy; 2025 <a href="#" target="_blank" rel="noopener noreferrer">SpeakUp Platform</a>. All rights reserved.</p>
        <p style="margin-top: 0.5rem;">Powered by SpeakUp</p>
    </footer>
</body>
</html>
