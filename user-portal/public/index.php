<?php
require_once __DIR__ . '/../config/config.php';
require_once __DIR__ . '/../includes/api.php';

// Force LTR layout for this page
$_SESSION['temp_force_ltr'] = true;

$pageTitle = PLATFORM_NAME . ' - Home';
?>

<?php include __DIR__ . '/../includes/header.php'; ?>

<style>
/* Landing Page - Brand Colors (PANTONE 7628C Red) */
:root {
    --primary: 1 59% 40%;                /* #A12B2A - Official PANTONE 7628C Red (RGB: 161, 43, 42) */
    --primary-foreground: 0 0% 100%;     /* White text */
    --primary-hover: 1 59% 32%;          /* #852325 - Darker red on hover */
    --ring: 1 59% 40%;                   /* Official red focus ring */

    /* PANTONE Cool Gray 10C - Testing on Homepage Only */
    --secondary: 220 2% 40%;             /* #636569 - Correct PANTONE Cool Gray 10C (RGB: 99, 101, 105) */
    --brand-gray: 220 2% 40%;            /* #636569 - Correct Cool Gray */
}

/* Official red accent for links */
.info-link a {
    color: hsl(1 59% 40%);
    transition: color 0.2s ease;
}

.info-link a:hover {
    color: hsl(1 59% 32%);
}

/* Override secondary button for testing corrected Cool Gray */
.btn-secondary {
    background: hsl(220 2% 40%) !important;  /* #636569 - Corrected Cool Gray */
    color: white !important;
    box-shadow: 0 4px 12px rgba(99, 101, 105, 0.3) !important;  /* Corrected Cool Gray shadow */
}

.btn-secondary:hover {
    background: hsl(220 2% 32%) !important;  /* Darker shade on hover */
    color: white !important;
    box-shadow: 0 8px 16px rgba(99, 101, 105, 0.4) !important;  /* Corrected Cool Gray shadow */
}
</style>

<div class="landing-container">
    <!-- Left Panel -->
    <div class="left-panel">
        <div class="pattern"></div>

        <!-- Our Commitment Section in Left Panel -->
        <div style="padding: 40px 30px; color: #fff; max-width: 650px;">
            <div style="margin-bottom: 30px;">
                <!-- H2 heading per branding guidelines: Arial Bold -->
                <h2 style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 28px; font-weight: 700; margin-bottom: 24px; color: #fff; line-height: 1.3; letter-spacing: -0.01em;">Our Commitment</h2>

                <!-- Body text: Gilroy Regular, 12-16pt, with 1.4-1.6x line height per guidelines -->
                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 16px; text-align: left;">
                    Our organization is guided by strong values of integrity, accountability, and ethical conduct. Our Code of Business Conduct reflects our commitment to upholding these values in every aspect of our operations.
                </p>

                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 16px; text-align: left;">
                    We believe in fostering a culture where employees and stakeholders feel confident to speak up if they witness or suspect misconduct, policy breaches, or unethical behaviour. Concerns may be raised through any of the available reporting channels — in person, by email to the compliance team, or through the SpeakUp platform.
                </p>

                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 16px; text-align: left;">
                    If you prefer to remain anonymous, you may report your concern through this Whistleblowing Platform. All reports are handled confidentially, and your identity will be protected should you choose not to disclose it.
                </p>

                <p style="font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; font-size: 15px; line-height: 1.6; color: rgba(255,255,255,0.95); margin-bottom: 24px; text-align: left;">
                    Every report is assessed and managed in accordance with the Group's Whistleblowing Policy, which sets out the procedures, safeguards, and principles that ensure concerns are addressed fairly and responsibly.
                </p>

                <!-- Link with Arial Regular -->
                <!-- NOTE: Organizations should replace this href with their own whistleblowing policy document URL -->
                <a href="/assets/docs/whistleblowing-policy.pdf" target="_blank" style="display: inline-block; font-family: Arial, 'Helvetica Neue', Helvetica, sans-serif; color: #fff; text-decoration: none; font-size: 15px; font-weight: 400; transition: all 0.2s ease; position: relative; z-index: 10; cursor: pointer; padding: 8px 0; border-bottom: 2px solid rgba(255,255,255,0.5);" onmouseover="this.style.borderBottomColor='#fff'; this.style.paddingLeft='8px';" onmouseout="this.style.borderBottomColor='rgba(255,255,255,0.5)'; this.style.paddingLeft='0';">
                    View the Whistleblowing Policy →
                </a>
            </div>
        </div>
    </div>

    <!-- Right Panel -->
    <div class="right-panel">
        <div class="content-box">
            <div class="logo">
                <!-- Logo will be displayed here -->
                <img src="/assets/images/logo.png" alt="<?php echo ORG_NAME; ?>" style="max-width: 200px; height: auto; margin: 0 auto; display: block;">
            </div>

            <div class="platform-name"><?php echo PLATFORM_NAME; ?></div>

            <!-- Info Cards -->
            <div style="display: flex; flex-direction: column; gap: 12px; margin-bottom: 30px;">
                <a href="/pages/information.php" style="text-decoration: none; display: flex; align-items: center; justify-content: center; padding: 16px 20px; background: transparent; border: 2px solid #636569; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);" onmouseover="this.style.background='rgba(161, 43, 42, 0.05)'; this.style.borderColor='#A12B2A'; this.style.boxShadow='0 4px 12px rgba(161, 43, 42, 0.15)'; this.querySelector('div').style.color='#A12B2A';" onmouseout="this.style.background='transparent'; this.style.borderColor='#636569'; this.style.boxShadow='0 2px 8px rgba(0, 0, 0, 0.05)'; this.querySelector('div').style.color='#000000';">
                    <div style="font-weight: 700; color: #000000; font-size: 15px; transition: color 0.3s ease;">What is the SpeakUp platform</div>
                </a>

                <a href="/pages/how-to-use.php" style="text-decoration: none; display: flex; align-items: center; justify-content: center; padding: 16px 20px; background: transparent; border: 2px solid #636569; border-radius: 12px; transition: all 0.3s ease; box-shadow: 0 2px 8px rgba(0, 0, 0, 0.05);" onmouseover="this.style.background='rgba(161, 43, 42, 0.05)'; this.style.borderColor='#A12B2A'; this.style.boxShadow='0 4px 12px rgba(161, 43, 42, 0.15)'; this.querySelector('div').style.color='#A12B2A';" onmouseout="this.style.background='transparent'; this.style.borderColor='#636569'; this.style.boxShadow='0 2px 8px rgba(0, 0, 0, 0.05)'; this.querySelector('div').style.color='#000000';">
                    <div style="font-weight: 700; color: #000000; font-size: 15px; transition: color 0.3s ease;">How to Use</div>
                </a>
            </div>

            <div class="tagline">
                Start a trusted conversation by creating a new report.
            </div>

            <a href="/pages/language-selection.php" class="btn btn-primary">
                <span>+</span>
                Make a new report
            </a>

            <a href="/pages/login.php" class="btn btn-secondary">
                <span>🔒</span>
                Log in
            </a>
        </div>
    </div>
</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>
