<!DOCTYPE html>
<html lang="en" dir="ltr">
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
            font-weight: 400;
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
            padding: 2.5rem 1.5rem;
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
            background: linear-gradient(135deg, #A12B2A, #8A2524);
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
            font-weight: 700;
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
            background: linear-gradient(135deg, #A12B2A, #8A2524);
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
            font-weight: 400;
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
            color: #8A2524;
            text-decoration: underline;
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
            box-shadow: 0 4px 12px rgba(99, 101, 105, 0.3);
        }

        .scroll-btn.scroll-up:hover {
            background: hsl(220 2% 32%);
            box-shadow: 0 6px 16px rgba(99, 101, 105, 0.4);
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

            .scroll-buttons {
                bottom: 20px;
                right: 20px;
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
                    SpeakUp is a secure and confidential whistleblowing platform that empowers individuals to raise concerns about misconduct, unethical behavior, or any practice that could harm people or the organization. It is built on a simple promise: every voice matters, and every voice will be heard without fear of retaliation.
                </p>
                <p>
                    The platform is independently managed by your organization's Compliance Team, ensuring neutrality, transparency, and trust. Through SpeakUp, reports are received, assessed, and addressed with integrity, helping maintain a culture of accountability and ethical responsibility across the entire organization.
                </p>
                <p>
                    A healthy organization grows stronger when its people feel safe to speak — this platform is designed exactly for that purpose.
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
                            Your identity remains fully protected at all times. You can submit a report without sharing any personal details, allowing you to speak up freely and confidently. The platform is designed to ensure complete confidentiality and peace of mind, so you can focus on doing what's right — not on being identified.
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

                    <div class="feature-card">
                        <div class="feature-icon">
                            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <h3>Acknowledgement Within 24 Hours</h3>
                        <p>
                            Every report is acknowledged within 24 hours of submission. Each case is reviewed and handled with discretion, urgency, and fairness, ensuring that all concerns are addressed in a timely and professional manner.
                        </p>
                    </div>

                </div>
            </div>

            <!-- Privacy & Policies Section -->
            <div class="section">
                <h2>Privacy & Policies</h2>
                <p style="margin-bottom: 2rem; line-height: 1.8; text-align: left;">
                    The Whistleblowing Platform is established to provide employees, contractors, and third parties with a secure and confidential channel to report any actual or suspected misconduct, unethical behavior, or violations of laws, regulations, or internal policies. Your privacy and protection are our highest priorities. Below are the key policies that govern the SpeakUp platform:
                </p>

                <div style="display: flex; flex-direction: column; gap: 2rem;">
                    <!-- Policy 1: Confidentiality -->
                    <div style="background: white; border-radius: 14px; padding: 2rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border-left: 4px solid #A12B2A;">
                        <h3 style="font-size: 1.5rem; font-weight: 700; color: #A12B2A; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: linear-gradient(135deg, #A12B2A, #8A2524); color: white; border-radius: 8px; font-size: 1rem; font-weight: 700;">1</span>
                            Confidentiality
                        </h3>
                        <p style="font-size: 1rem; line-height: 1.8; color: hsl(210 30% 12%);">
                            All reports submitted through this platform will be treated with the highest degree of confidentiality. The identity of the whistleblower and any individuals involved will be disclosed strictly on a need-to-know basis and only where required by law or regulatory authorities. Anonymous reports are accepted; however, providing sufficient details will assist in the effective assessment and resolution of the concern.
                        </p>
                    </div>

                    <!-- Policy 2: Protection Against Retaliation -->
                    <div style="background: white; border-radius: 14px; padding: 2rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border-left: 4px solid #A12B2A;">
                        <h3 style="font-size: 1.5rem; font-weight: 700; color: #A12B2A; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: linear-gradient(135deg, #A12B2A, #8A2524); color: white; border-radius: 8px; font-size: 1rem; font-weight: 700;">2</span>
                            Protection Against Retaliation
                        </h3>
                        <p style="font-size: 1rem; line-height: 1.8; color: hsl(210 30% 12%);">
                            The Group maintains a strict non-retaliation policy. Any employee or individual who raises a concern in good faith will be protected against any form of retaliation, discrimination, or adverse employment action as a result of making a report. Retaliatory acts are subject to disciplinary measures in accordance with internal policies and applicable laws.
                        </p>
                    </div>

                    <!-- Policy 3: Data Protection and Privacy -->
                    <div style="background: white; border-radius: 14px; padding: 2rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border-left: 4px solid #A12B2A;">
                        <h3 style="font-size: 1.5rem; font-weight: 700; color: #A12B2A; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: linear-gradient(135deg, #A12B2A, #8A2524); color: white; border-radius: 8px; font-size: 1rem; font-weight: 700;">3</span>
                            Data Protection and Privacy
                        </h3>
                        <p style="font-size: 1rem; line-height: 1.8; color: hsl(210 30% 12%); margin-bottom: 1rem;">
                            All personal data collected through this platform will be processed in accordance with applicable data protection laws and the Group's Data Protection Policy. Information provided will be used solely for the purpose of investigating and addressing the reported concern and may be shared with relevant internal departments or external authorities where legally required.
                        </p>
                        <p style="font-size: 1rem; line-height: 1.8; color: hsl(210 30% 12%);">
                            Data will be securely stored and retained only for as long as necessary to fulfill the purposes of the investigation or as required by law.
                        </p>
                    </div>

                    <!-- Policy 4: False or Malicious Reporting -->
                    <div style="background: white; border-radius: 14px; padding: 2rem; box-shadow: 0 4px 12px rgba(0, 0, 0, 0.08); border-left: 4px solid #A12B2A;">
                        <h3 style="font-size: 1.5rem; font-weight: 700; color: #A12B2A; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                            <span style="display: inline-flex; align-items: center; justify-content: center; width: 32px; height: 32px; background: linear-gradient(135deg, #A12B2A, #8A2524); color: white; border-radius: 8px; font-size: 1rem; font-weight: 700;">4</span>
                            False or Malicious Reporting
                        </h3>
                        <p style="font-size: 1rem; line-height: 1.8; color: hsl(210 30% 12%);">
                            Reports must be made honestly and in good faith. Submitting false or malicious reports is strictly prohibited.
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
                        You will receive an acknowledgment within 24 hours of submitting your report. Response and investigation timelines may vary depending on the nature and complexity of the concern. Some cases may require additional information to proceed, so we recommend logging in regularly to check for updates or requests for clarification.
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
                    <a href="mailto:compliance@example.com">compliance@example.com</a>
                </div>
                <div class="contact-item">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M12 21a9.004 9.004 0 008.716-6.747M12 21a9.004 9.004 0 01-8.716-6.747M12 21c2.485 0 4.5-4.03 4.5-9S14.485 3 12 3m0 18c-2.485 0-4.5-4.03-4.5-9S9.515 3 12 3m0 0a8.997 8.997 0 017.843 4.582M12 3a8.997 8.997 0 00-7.843 4.582m15.686 0A11.953 11.953 0 0112 10.5c-2.998 0-5.74-1.1-7.843-2.918m15.686 0A8.959 8.959 0 0121 12c0 .778-.099 1.533-.284 2.253m0 0A17.919 17.919 0 0112 16.5c-3.162 0-6.133-.815-8.716-2.247m0 0A9.015 9.015 0 013 12c0-1.605.42-3.113 1.157-4.418" />
                    </svg>
                    <a href="#" target="_blank" rel="noopener noreferrer">your-organization.com</a>
                </div>
            </div>
        </section>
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
