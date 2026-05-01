<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RollCall | Modern Institutional Attendance Management</title>
    <link rel="icon" href="favicon.png" type="image/png">
    <link rel="shortcut icon" href="favicon.png" type="image/png">
    <!-- Premium Google Fonts -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&family=Playfair+Display:ital,wght@0,700;1,700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <link rel="stylesheet" href="public/css/landing.css">
    <style>
        /* Google Translate Professional Styling */
        #google_translate_element {
            margin-right: 1.5rem;
        }
        .goog-te-gadget-simple {
            background-color: rgba(255, 255, 255, 0.8) !important;
            border: 1.5px solid #e2e8f0 !important;
            padding: 4px 8px !important;
            border-radius: 8px !important;
            font-size: 0.85rem !important;
            font-family: 'Inter', sans-serif !important;
            display: flex !important;
            align-items: center !important;
            gap: 4px !important;
        }
        .goog-te-gadget-simple img {
            display: none !important;
        }
        .goog-te-gadget-simple span {
            color: #1e293b !important;
            font-weight: 600 !important;
        }
        .goog-te-menu-value span {
            color: #1e293b !important;
        }
        .skiptranslate.goog-te-gadget {
            margin-top: 5px;
        }
    </style>
</head>
<body>

    <!-- ════ NAVBAR ════ -->
    <nav class="navbar" id="navbar">
        <div class="container nav-wrapper">
            <a href="#" class="nav-logo">
                <img src="favicon.png" alt="RollCall Logo">
                RollCall
            </a>

            <ul class="nav-links">
                <li><a href="#features">Features</a></li>
                <li><a href="#how-it-works">How it Works</a></li>
                <li><a href="#contact">Contact</a></li>
            </ul>

            <div class="nav-auth">
                <a href="auth.php" class="btn-nav btn-nav-outline">Login</a>
                <a href="auth.php?tab=register" class="btn-nav btn-nav-primary">Register School</a>
            </div>
        </div>
    </nav>

    <!-- ════ HERO ════ -->
    <header class="hero">
        <div class="container hero-wrapper">
            <div class="hero-content reveal">
                <div class="hero-tag">
                    <i class="bi bi-shield-check-fill"></i>
                    Official Institutional Enrollment System
                </div>
                <h1 class="hero-title">Modern Academic <span>Governance</span></h1>
                <p class="hero-desc">The enterprise-grade attendance tracking platform for Cameroonian schools. Secure QR-based identification, instant reports, and institutional oversight.</p>
                <div class="hero-actions">
                    <a href="auth.php?tab=register" class="btn-hero btn-hero-primary">Onboard Institution</a>
                    <a href="#features" class="btn-hero btn-hero-outline">Explore Features</a>
                </div>
                
                <div class="stats-container">
                    <div class="stat-item">
                        <div class="stat-value">12k+</div>
                        <div class="stat-label">Students Tracked</div>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat-item">
                        <div class="stat-value">99.9%</div>
                        <div class="stat-label">Accuracy Rate</div>
                    </div>
                    <div class="stat-divider"></div>
                    <div class="stat-item">
                        <div class="stat-value">24/7</div>
                        <div class="stat-label">Communication</div>
                    </div>
                </div>
            </div>

            <div class="hero-image reveal active">
                <div class="mockup-container">
                    <div style="background: #f8fafc; border-radius: 1.25rem; overflow: hidden; border: 1.5px solid #e2e8f0; position: relative;">
                        <div style="background: white; border-bottom: 1px solid #e2e8f0; padding: 1rem 1.5rem; display: flex; justify-content: space-between; align-items: center;">
                            <div class="d-flex align-items-center gap-2">
                                <div style="width: 10px; height: 10px; border-radius: 50%; background: #ef4444;"></div>
                                <div style="width: 10px; height: 10px; border-radius: 50%; background: #f59e0b;"></div>
                                <div style="width: 10px; height: 10px; border-radius: 50%; background: #10b981;"></div>
                            </div>
                            <div style="background: #f1f5f9; font-size: 0.65rem; color: #64748b; padding: 0.25rem 0.75rem; border-radius: 100px; font-weight: 600;">portal.rollcall.cm</div>
                        </div>

                        <div style="padding: 2.5rem;">
                            <!-- Premium ID Render Context -->
                            <div class="id-card-render">
                                <div class="id-card-photo">
                                    <img src="assets/img/student_photo.png" alt="Student">
                                </div>
                                <div class="id-card-info">
                                    <div>
                                        <div class="id-card-header">Official Institutional ID</div>
                                        <div class="id-card-name">REUBEN T. SAMBA</div>
                                        <div class="id-card-class">L6 ARTS — MORNING SESSION</div>
                                    </div>
                                    <div class="id-card-details">
                                        <div>
                                            <div class="id-detail-label">ID NUMBER</div>
                                            <div class="id-detail-code">RC-CM-2026-X1</div>
                                        </div>
                                        <div>
                                            <div class="id-detail-label">EXPIRES</div>
                                            <div class="id-detail-date">JUNE 2026</div>
                                        </div>
                                    </div>
                                </div>
                                <div class="id-card-qr">
                                    <div class="qr-box">
                                        <img src="assets/img/qr_code.png" alt="QR">
                                    </div>
                                </div>
                            </div>
                            
                            <div class="mt-4 pt-4 d-flex align-items-center justify-content-between">
                                <div style="color: #64748b; font-size: 0.85rem; font-weight: 500;">
                                    <i class="bi bi-patch-check-fill text-primary me-1"></i> Data Integrity Verified
                                </div>
                                <div style="display: flex; gap: 0.75rem;">
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #f1f5f9; display: flex; align-items: center; justify-content: center; color: #64748b;"><i class="bi bi-printer"></i></div>
                                    <div style="width: 32px; height: 32px; border-radius: 8px; background: #e0f2fe; display: flex; align-items: center; justify-content: center; color: #0369a1;"><i class="bi bi-download"></i></div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </header>

    <!-- ════ TRUST BAR ════ -->
    <div class="trust-bar">
        <div class="container trust-wrapper">
            <div class="trust-logo"><i class="bi bi-globe-africa"></i> Pan-African Deployment</div>
            <div class="trust-logo"><i class="bi bi-cloud-check-fill"></i> Cloud-Native Infrastructure</div>
            <div class="trust-logo"><i class="bi bi-shield-lock-fill"></i> Enterprise Security</div>
        </div>
    </div>

    <!-- ════ FEATURES ════ -->
    <section class="container" style="padding: 10rem 2rem;" id="features">
        <div style="text-align: center; max-width: 700px; margin: 0 auto 6rem;">
            <div class="hero-tag" style="background: rgba(37, 99, 235, 0.05);">Key Features</div>
            <h2 style="font-size: 3rem; font-weight: 800; color: #0f172a; margin-bottom: 1.5rem; letter-spacing: -1.5px;">Everything You Need For Perfect Governance</h2>
            <p style="color: #64748b; font-size: 1.1rem; line-height: 1.7;">Comprehensive attendance and reporting tools designed specifically for the Cameroonian educational landscape.</p>
        </div>

        <div class="features-grid">
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="bi bi-qr-code-scan"></i></div>
                <h3>QR Attendance</h3>
                <p>Instant precision scanning for students and faculty with real-time logging.</p>
            </div>
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="bi bi-people-fill"></i></div>
                <h3>Student Management</h3>
                <p>Full-fidelity student profiles with academic history and biometric identity.</p>
            </div>
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="bi bi-file-earmark-pdf-fill"></i></div>
                <h3>Instant Reports</h3>
                <p>Generate MINESEC compliant attendance reports in PDF format with one click.</p>
            </div>
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="bi bi-chat-right-quote-fill"></i></div>
                <h3>System Messaging</h3>
                <p>Secure administrative pipeline to faculty and staff for directives.</p>
            </div>
            <div class="feature-card reveal">
                <div class="feature-icon"><i class="bi bi-person-badge-fill"></i></div>
                <h3>Identity Cards</h3>
                <p>Professional QR-coded card generation for institutional security protocol.</p>
            </div>
            <div class="feature-card reveal">
                <div class="feature-icon" style="overflow: hidden; padding: 0;">
                    <img src="assets/img/security_shield.png" alt="security" style="width: 100%; height: 100%; object-fit: contain;">
                </div>
                <h3>Secure & Reliable</h3>
                <p>Enterprise-grade security with 2FA authentication and encrypted data storage.</p>
            </div>
        </div>
    </section>

    <!-- ════ HOW IT WORKS ════ -->
    <section class="how-section" id="how-it-works">
        <div class="container">
            <div style="text-align: center; max-width: 600px; margin: 0 auto 6rem;">
                <h2 style="font-size: 3rem; font-weight: 800; margin-bottom: 1.5rem;">Institutional Deployment</h2>
                <p style="color: #94a3b8; font-size: 1.1rem;">Three steps to digital transformation for your school.</p>
            </div>

            <div class="how-grid">
                <div class="step-item reveal">
                    <div class="step-num">01</div>
                    <h3>Onboarding</h3>
                    <p>Register your institution and define academic years and faculty structures.</p>
                </div>
                <div class="step-item reveal">
                    <div class="step-num">02</div>
                    <h3>Integration</h3>
                    <p>Upload student data and generate QR identity cards for all departments.</p>
                </div>
                <div class="step-item reveal">
                    <div class="step-num">03</div>
                    <h3>Execution</h3>
                    <p>Start scanning. Monitor attendance live and generate governance reports.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- ════ CONTACT ════ -->
    <section class="container" style="padding: 10rem 2rem; border-top: 1px solid #f1f5f9;" id="contact">
        <div style="text-align: center; max-width: 600px; margin: 0 auto 4rem;">
            <div class="hero-tag" style="background: rgba(37, 99, 235, 0.05);">Contact Support</div>
            <h2 style="font-size: 2.5rem; font-weight: 800; color: #0f172a; margin-bottom: 1rem;">Get In Touch</h2>
            <p style="color: #64748b; font-size: 1.1rem;">Have questions about deployment? Our Yaoundé team is here to help.</p>
        </div>

        <div style="max-width: 500px; margin: 0 auto;">
            <form action="send_contact_email.php" method="POST" style="display: flex; flex-direction: column; gap: 1rem;" id="contactForm">
                <input type="text" name="institution_name" placeholder="Institution Name" required style="padding: 1rem; border: 1.5px solid #e2e8f0; border-radius: 12px; font-family: inherit;">
                <input type="email" name="email_address" placeholder="Official Email Address" required style="padding: 1rem; border: 1.5px solid #e2e8f0; border-radius: 12px; font-family: inherit;">
                <textarea name="message" placeholder="How can we assist you?" rows="5" required style="padding: 1rem; border: 1.5px solid #e2e8f0; border-radius: 12px; font-family: inherit; resize: none;"></textarea>
                <button type="submit" style="background: #0f172a; color: white; border: none; padding: 1.25rem; border-radius: 12px; font-weight: 700; cursor: pointer; transition: background 0.3s;">Send Directive</button>
                <div id="formMessage" style="display: none; padding: 1rem; border-radius: 8px; text-align: center; font-weight: 600;"></div>
            </form>
        </div>
    </section>

    <!-- ════ THANK YOU MODAL ════ -->
    <div id="thankYouModal" style="display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0, 0, 0, 0.5); z-index: 9999; justify-content: center; align-items: center;">
        <div style="background: white; border-radius: 16px; padding: 3rem; max-width: 450px; text-align: center; box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3); animation: slideUp 0.4s ease-out;">
            <div style="font-size: 3rem; margin-bottom: 1.5rem;">✓</div>
            <h2 style="font-size: 1.8rem; font-weight: 800; color: #0f172a; margin-bottom: 1rem;">Thank You!</h2>
            <p style="color: #64748b; font-size: 1rem; line-height: 1.6; margin-bottom: 2rem;">We will get to you shortly. Our Yaoundé team will review your message and respond within 24 hours.</p>
            <button onclick="document.getElementById('thankYouModal').style.display = 'none'" style="background: #0f172a; color: white; border: none; padding: 1rem 2rem; border-radius: 12px; font-weight: 700; cursor: pointer; font-size: 1rem; transition: background 0.3s;">Got It</button>
        </div>
    </div>

    <!-- ════ FOOTER ════ -->
    <footer class="footer">
        <div class="container footer-wrapper">
            <a href="#" class="nav-logo footer-logo">
                <img src="favicon.png" alt="RollCall Logo">
                RollCall
            </a>
            <ul class="footer-links">
                <li><a href="#">Privacy Policy</a></li>
                <li><a href="#">Security Protocol</a></li>
                <li><a href="terms.php">Institutional Terms</a></li>
                <li><a href="terms.php">MINESEC Compliance</a></li>
            </ul>
            <p class="footer-copy">© 2026 RollCall System Platform. Built for Institutional Academic Governance in Cameroon.</p>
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

    <script>
        // Navbar Scrolled Effect
        window.addEventListener('scroll', () => {
            const navbar = document.getElementById('navbar');
            if (window.scrollY > 50) navbar.classList.add('scrolled');
            else navbar.classList.remove('scrolled');
        });

        // Precision Reveal Logic
        const observerOptions = { threshold: 0.15, rootMargin: '0px 0px -50px 0px' };
        const observer = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) entry.target.classList.add('active');
            });
        }, observerOptions);
        document.querySelectorAll('.reveal').forEach(r => observer.observe(r));

        // Contact Form Handler
        document.getElementById('contactForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const formData = new FormData(e.target);
            const button = e.target.querySelector('button[type="submit"]');
            const messageDiv = document.getElementById('formMessage');
            const modal = document.getElementById('thankYouModal');
            const originalButtonText = button.textContent;
            
            try {
                button.disabled = true;
                button.textContent = 'Sending...';
                messageDiv.style.display = 'none';
                
                const response = await fetch('send_contact_email.php', {
                    method: 'POST',
                    body: formData
                });
                
                // Try to parse JSON response
                let data;
                try {
                    data = await response.json();
                    console.log('JSON response:', data);
                } catch (parseError) {
                    console.log('Failed to parse JSON:', parseError);
                    const text = await response.text();
                    console.log('Response text:', text);
                    data = {success: false, message: 'Unexpected server response'};
                }
                
                // Ensure data object has the required properties
                if (!data || typeof data !== 'object') {
                    data = {success: false, message: 'Invalid response from server'};
                }
                
                if (data.success === true) {
                    // Show thank you modal
                    modal.style.display = 'flex';
                    e.target.reset();
                    button.style.background = '#0f172a';
                    button.disabled = false;
                    button.textContent = originalButtonText;
                } else {
                    messageDiv.style.display = 'block';
                    messageDiv.innerHTML = data.message || 'An error occurred. Please try again.';
                    messageDiv.style.background = '#fee2e2';
                    messageDiv.style.color = '#991b1b';
                    messageDiv.style.border = '1px solid #fca5a5';
                    button.style.background = '#dc2626';
                    
                    setTimeout(() => {
                        button.disabled = false;
                        button.textContent = originalButtonText;
                        button.style.background = '#0f172a';
                    }, 2000);
                }
                
            } catch (error) {
                console.error('Fetch error:', error);
                messageDiv.style.color = '#991b1b';
                messageDiv.style.border = '1px solid #fca5a5';
                messageDiv.textContent = 'An error occurred. Please try again.';
                button.disabled = false;
                button.textContent = originalButtonText;
            }
        });
    </script>
</body>
</html>