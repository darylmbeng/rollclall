<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Institutional Terms of Service | RollCall</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <!-- Premium Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/landing.css">
    <style>
        body { background-color: #f8fafc; color: #1e293b; }
        .legal-header {
            background: linear-gradient(135deg, #0f172a 0%, #1e293b 100%);
            color: white;
            padding: 6rem 0 4rem;
            text-align: center;
        }
        .legal-content {
            max-width: 800px;
            margin: -3rem auto 6rem;
            background: white;
            padding: 4rem;
            border-radius: 1.5rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.05);
            border: 1px solid #e2e8f0;
            position: relative;
            z-index: 10;
        }
        h2 { color: #0f172a; margin-top: 2.5rem; margin-bottom: 1.25rem; font-weight: 800; border-bottom: 2px solid #f1f5f9; padding-bottom: 0.5rem; }
        p, li { color: #475569; line-height: 1.8; margin-bottom: 1.25rem; font-size: 1.05rem; }
        .back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            color: #2563eb;
            text-decoration: none;
            font-weight: 700;
            margin-bottom: 2rem;
            transition: transform 0.2s;
        }
        .back-link:hover { transform: translateX(-5px); }
        .last-updated { font-size: 0.875rem; color: #94a3b8; margin-top: 4rem; text-align: center; font-style: italic; }

        /* Google Translate Professional Styling */
        #google_translate_element {
            margin-bottom: 2rem;
            display: flex;
            justify-content: center;
        }
        .goog-te-gadget-simple {
            background-color: rgba(255, 255, 255, 0.1) !important;
            border: 1px solid rgba(255,255,255,0.2) !important;
            padding: 8px 16px !important;
            border-radius: 12px !important;
            font-size: 0.9rem !important;
            font-family: 'Inter', sans-serif !important;
            display: flex !important;
            align-items: center !important;
            gap: 8px !important;
        }
        .goog-te-gadget-simple span {
            color: white !important;
        }
        .goog-te-gadget-simple img {
            display: none !important;
        }
    </style>
</head>
<body>

    <header class="legal-header">
        <div class="container">
            <h1 style="font-size: 3rem; font-weight: 800; letter-spacing: -2px;">Institutional Terms of Service</h1>
            <p style="color: #94a3b8; font-size: 1.25rem;">Compliance Framework for Cameroonian Educational Establishments</p>
        </div>
    </header>

    <main class="container">
        <div class="legal-content">
            <a href="landing.php" class="back-link"><i class="bi bi-arrow-left"></i> Return to Terminal Portal</a>

            <section>
                <h2>1. Institutional Enrollment & Data Governance</h2>
                <p>RollCall is an enterprise governance platform. By registering an institution, the administrator warrants that they have the legal authority to manage student data under Cameroonian Law No. 2010/012 on Cybersecurity and Cybercriminality. All biometric and identity data uploaded remains the property of the institution, and RollCall acts strictly as a data processor.</p>
            </section>

            <section>
                <h2>2. Acceptable Use Policy</h2>
                <p>Establishing digital transparency requires ethical use of the platform. Institutions agree to:</p>
                <ul>
                    <li>Collect student photos and data only for official academic purposes.</li>
                    <li>Ensure faculty credentials are managed securely.</li>
                    <li>Not circumvent the 2FA (Two-Factor Authentication) security protocols.</li>
                </ul>
            </section>

            <section>
                <h2>3. Privacy & Photo Handling</h2>
                <p>Photos uploaded for ID card generation are stored in an encrypted environment and are only accessible to authorized institutional administrators. RollCall does not share, sell, or utilize student photos for any secondary purposes. Upon institutional de-boarding, all biometric markers are purged from our cloud-native infrastructure within 30 days.</p>
            </section>

            <section>
                <h2>4. MINESEC Compliance</h2>
                <p>Attendance reports generated by this platform are designed to align with the standards set by the Ministry of Secondary Education (MINESEC). However, the accuracy of the data depends on the precision of the institutional scanning protocol.</p>
            </section>

            <section>
                <h2>5. Limitation of Liability</h2>
                <p>While RollCall provides 99.9% uptime, we are not liable for attendance discrepancies caused by local hardware failures or unauthorized credential sharing by institutional staff.</p>
            </section>

            <div class="last-updated">Terms last updated: April 10, 2026 for Cameroon Deployment</div>
        </div>
    </main>

    <footer class="footer">
        <div class="container">
            <p class="footer-copy">© 2026 RollCall System. Built for Institutional Academic Governance.</p>
        </div>
    </footer>

    <!-- Google Translate Script -->
    <script type="text/javascript">
        function googleTranslateElementInit() {
            new google.translate.TranslateElement({
                pageLanguage: 'en',
                includedLanguages: 'en,fr',
                layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
                autoDisplay: false
            }, 'google_translate_element');
        }
    </script>
    <script type="text/javascript" src="//translate.google.com/translate_a/element.js?cb=googleTranslateElementInit"></script>

</body>
</html>
