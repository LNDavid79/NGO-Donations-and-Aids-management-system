<?php 
include 'includes/config.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>TOUMAI NGO - Building a Better Future</title>
    <!-- Bootstrap 5 CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <!-- Font Awesome -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <!-- Google Fonts -->
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="index.css">
</head>
<body>
    <!-- Navigation -->
    <nav class="navbar navbar-expand-lg navbar-light bg-white fixed-top shadow-sm">
        <div class="container">
            <a class="navbar-brand fw-bold " href="index.php">
                <a class="navbar-brand" href="index.php">
                <i class="fas fa-hands-helping me-2"></i>
            </a>TOUMAI<span style="color: #2c5aa0;">NGO</span></a>
            <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav">
                <span class="navbar-toggler-icon"></span>
            </button>
            <div class="collapse navbar-collapse" id="navbarNav">
                <ul class="navbar-nav ms-auto">
                    <li class="nav-item">
                        <a class="nav-link" href="index.php">Home</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link active" href="aboutus.php">About Us</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="programs_impacts.php">Programs</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="contact.php">Contact</a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link" href="campaigns.php">Campaigns</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="btn btn-success" href="register.php">Donate</a>
                    </li>
                    <li class="nav-item ms-2">
                        <a class="btn btn-success" href="login.php">Login</a>
                    </li>
                </ul>
            </div>
        </div>
    </nav>


    <!-- Hero Section -->
    <section class="hero-section mt-0">
        <div class="container text-center">
            <h1 class="ln display-4 fw-bold mb-4 mt-0">Building a Better Future Together</h1>
            <p class="lead mb-5">TOUMAI NGO is dedicated to creating sustainable change in communities through education, healthcare, and environmental initiatives.</p>
            <div class="d-flex flex-column flex-md-row justify-content-center gap-3">
                <a href="programs_impacts.php" class="btn btn-primary btn-lg">Our Programs</a>
                <a href="register.php" class="btn btn-success btn-lg">Donate Now</a>
            </div>
        </div>
    </section>

    <!-- About Section -->
    <section class="py-5">
        <div class="container">
            <div class="row align-items-center">
                <div class="col-lg-6">
                    <h2 class="section-title text-center text-lg-start">About TOUMAI NGO</h2>
                    <p class="mb-4">Founded in 2020, TOUMAI NGO is dedicated to improving the lives of Internally Displaced Persons, refugees, and returnees in Chad by providing humanitarian assistance, promoting sustainable development, and empowering communities through education, health, and livelihood support.</p>
                    <a href="aboutus.php" class="btn btn-primary">Learn More</a>
                </div>
                <div class="col-lg-6 mt-4 mt-lg-0">
                    <img src="assets/uploads/black1.avif" alt="TOUMAI team working with community" class="img-fluid rounded shadow">
                </div>
            </div>
        </div>
    </section>

    <!-- Programs Section -->
    <section id="programs" class="py-5 bg-light">
        <div class="container">
            <h2 class="section-title text-center">Our Programs</h2>
            <p class="text-center mb-5">We implement targeted programs designed to create sustainable impact in key areas of community development.</p>
            
            <div class="row g-4">
                <div class="col-md-4">
                    <div class="card program-card h-100">
                        <img src="assets/uploads/education3.jpg" class="card-img-top" alt="Education program">
                        <div class="card-body">
                            <h5 class="card-title">Internally Displaced People</h5>
                            <p class="card-text">Toumai NGO provides emergency shelter, food assistance, clean water, education, and psychosocial support to internally displaced people, helping them rebuild stability and dignity within their communities in Chad.</p>
                            <a href="programs_impacts.php" class="btn btn-primary">Learn More</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card program-card h-100">
                        <img src="assets/uploads/education2.webp" class="card-img-top" alt="Healthcare program">
                        <div class="card-body">
                            <h5 class="card-title">For Refugees</h5>
                            <p class="card-text">Toumai NGO offers protection, healthcare, livelihood training, and education for refugees in Chad, promoting social inclusion, resilience, and self-reliance while ensuring access to essential humanitarian services and legal assistance.</p>
                            <a href="programs_impacts.php" class="btn btn-primary">Learn More</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-4">
                    <div class="card program-card h-100">
                        <img src="assets/uploads/water.webp" class="card-img-top" alt="Environmental program">
                        <div class="card-body">
                            <h5 class="card-title">For Returnees</h5>
                            <p class="card-text">Toumai NGO supports returnees with reintegration programs, housing rehabilitation, vocational skills training, and access to basic services, fostering sustainable livelihoods and community cohesion upon their return to home regions in Chad.</p>
                            <a href="programs_impacts.php" class="btn btn-primary">Learn More</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Impact Section -->
    <section id="impact" class="py-5 impact-section">
        <div class="container">
            <h2 class="section-title text-center text-white">Our Impact</h2>
            <p class="text-center mb-5 text-white-50">Through the dedication of our team and the generosity of our supporters, we've made a tangible difference in communities.</p>
            
            <div class="row text-center">
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">15,000+</div>
                    <p class="fw-bold">Children Educated</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">35</div>
                    <p class="fw-bold">Communities Served</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">120</div>
                    <p class="fw-bold">Clean Water Projects</p>
                </div>
                <div class="col-md-3 col-6 mb-4">
                    <div class="stat-number">50,000+</div>
                    <p class="fw-bold">Lives Impacted</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Campaigns Preview Section -->
    <section class="py-5">
        <div class="container">
            <h2 class="section-title text-center">Featured Campaigns</h2>
            <p class="text-center mb-5">Join our current initiatives to make a direct impact in communities.</p>
            
            <div class="row g-4">
                <div class="col-md-6">
                    <div class="card campaign-card h-100">
                        <img src="assets/uploads/educationz.jpg" class="card-img-top" alt="Education for All campaign">
                        <div class="card-body">
                            <h5 class="card-title">Education for All</h5>
                            <p class="card-text">Help us build schools and provide educational materials for children in remote communities.</p>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Raised: $25,000</span>
                                    <span>Goal: $50,000</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: 50%" aria-valuenow="50" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                            <a href="campaigns.php" class="btn btn-primary">Support This Campaign</a>
                        </div>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="card campaign-card h-100">
                        <img src="assets/uploads/water1.avif" class="card-img-top" alt="Clean Water Initiative">
                        <div class="card-body">
                            <h5 class="card-title">Clean Water Initiative</h5>
                            <p class="card-text">Provide access to clean drinking water by building wells and water purification systems.</p>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between mb-1">
                                    <span>Raised: $40,000</span>
                                    <span>Goal: $60,000</span>
                                </div>
                                <div class="progress">
                                    <div class="progress-bar bg-success" role="progressbar" style="width: 67%" aria-valuenow="67" aria-valuemin="0" aria-valuemax="100"></div>
                                </div>
                            </div>
                            <a href="campaigns.php" class="btn btn-primary">Support This Campaign</a>
                        </div>
                    </div>
                </div>
            </div>
            
            <div class="text-center mt-4">
                <a href="campaigns.php" class="btn btn-outline-primary">View All Campaigns</a>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-5" style="background: linear-gradient(rgba(44, 90, 160, 0.9), rgba(44, 90, 160, 0.9)), url('https://images.unsplash.com/photo-1559027615-cd4628902d4a?ixlib=rb-4.0.3&auto=format&fit=crop&w=1350&q=80'); background-size: cover; background-position: center; color: white;">
        <div class="container text-center">
            <h2 class="mb-4">Join Us in Making a Difference</h2>
            <p class="lead mb-4">Your support can help us expand our programs and reach more communities in need. Together, we can build a better future.</p>
            <a href="register.php" class="btn btn-success btn-lg">Donate Now</a>
        </div>
    </section>
    

    <!-- Footer -->
    <?php include 'includes/footer.php'; ?>

    <!-- AI Chat Widget -->
    <div class="ai-chat-widget">
        <div class="ai-chat-box" id="aiChatBox">
            <div class="ai-chat-header">
                🤖 TOUMAI AI Assistant
            </div>
            
            <div class="ai-quick-questions">
                <div class="ai-quick-question" onclick="askAIQuick('How to donate?')">💰 Donate</div>
                <div class="ai-quick-question" onclick="askAIQuick('Become a volunteer')">🤝 Volunteer</div>
                <div class="ai-quick-question" onclick="askAIQuick('Participate in campaigns')">🎯 Campaigns</div>
                <div class="ai-quick-question" onclick="askAIQuick('Account creation')">👤 Accounts</div>
            </div>
            
            <div class="ai-chat-messages" id="aiChatMessages">
                <div class="ai-message ai-bot-message">
                    Hello! I'm your TOUMAI AI assistant. How can I help you learn more about our NGO and humanitarian work today?
                </div>
            </div>
            
            <div class="ai-typing-indicator" id="aiTypingIndicator">
                AI is typing...
            </div>
            
            <div class="ai-chat-input">
                <input type="text" id="aiUserInput" placeholder="Ask about TOUMAI NGO..." onkeypress="handleAIKeyPress(event)">
                <button onclick="sendAIMessage()">Send</button>
            </div>
        </div>
        
        <button class="ai-chat-button" onclick="toggleAIChat()">
            🤖 AI Assistant
        </button>
        <button>
            <?php include 'health_checker_widget.php'; ?>
        </button>
        


    </div>


    <!-- Cookie Consent Banner -->
    <div class="cookie-consent-banner" id="cookieConsentBanner">
        <div class="cookie-consent-content">
            <div class="cookie-consent-text">
                <h4>We Value Your Privacy</h4>
                <p>TOUMAI NGO uses cookies to enhance your browsing experience, analyze site traffic, and personalize content. By clicking "Accept All", you consent to our use of cookies. You can manage your preferences in Cookie Settings. Learn more in our <a href="privacy.php">Privacy Policy</a>.</p>
            </div>
            <div class="cookie-consent-buttons">
                <button class="cookie-btn cookie-btn-reject" id="cookieReject">Reject All</button>
                <button class="cookie-btn cookie-btn-settings" id="cookieSettings">Cookie Settings</button>
                <button class="cookie-btn cookie-btn-accept" id="cookieAccept">Accept All</button>
            </div>
        </div>
    </div>

    <!-- Cookie Settings Modal -->
    <div class="cookie-settings-modal" id="cookieSettingsModal">
        <div class="cookie-settings-content">
            <div class="cookie-settings-header">
                <h4 class="mb-0">Cookie Settings</h4>
            </div>
            <div class="cookie-settings-body">
                <p>You can set your preferences for how we use cookies. For more information, please see our <a href="privacy.php">Privacy Policy</a>.</p>
                
                <div class="cookie-category">
                    <div class="cookie-category-header">
                        <div class="cookie-category-title">Essential Cookies</div>
                        <label class="cookie-switch">
                            <input type="checkbox" checked disabled>
                            <span class="cookie-slider"></span>
                        </label>
                    </div>
                    <div class="cookie-category-description">
                        These cookies are necessary for the website to function and cannot be switched off. They are usually only set in response to actions made by you.
                    </div>
                </div>

                <div class="cookie-category">
                    <div class="cookie-category-header">
                        <div class="cookie-category-title">Analytics Cookies</div>
                        <label class="cookie-switch">
                            <input type="checkbox" id="analyticsCookies" checked>
                            <span class="cookie-slider"></span>
                        </label>
                    </div>
                    <div class="cookie-category-description">
                        These cookies allow us to count visits and traffic sources so we can measure and improve the performance of our site.
                    </div>
                </div>

                <div class="cookie-category">
                    <div class="cookie-category-header">
                        <div class="cookie-category-title">Marketing Cookies</div>
                        <label class="cookie-switch">
                            <input type="checkbox" id="marketingCookies">
                            <span class="cookie-slider"></span>
                        </label>
                    </div>
                    <div class="cookie-category-description">
                        These cookies may be set through our site by our advertising partners to build a profile of your interests.
                    </div>
                </div>

                <div class="cookie-category">
                    <div class="cookie-category-header">
                        <div class="cookie-category-title">Preference Cookies</div>
                        <label class="cookie-switch">
                            <input type="checkbox" id="preferenceCookies" checked>
                            <span class="cookie-slider"></span>
                        </label>
                    </div>
                    <div class="cookie-category-description">
                        These cookies enable the website to provide enhanced functionality and personalization.
                    </div>
                </div>
            </div>
            <div class="cookie-settings-footer">
                <button class="cookie-btn cookie-btn-settings" id="saveCookieSettings">Save Preferences</button>
                <button class="cookie-btn cookie-btn-accept" id="acceptAllSettings">Accept All</button>
            </div>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        // Cookie Management Functions
        class CookieManager {
            constructor() {
                this.cookieName = 'toumai_cookie_consent';
                this.cookieSettings = {
                    essential: true,
                    analytics: false,
                    marketing: false,
                    preference: false
                };
                this.init();
            }

            init() {
                // ALWAYS show the banner on every visit
                // Remove the check for existing consent
                setTimeout(() => {
                    this.showBanner();
                }, 1000);

                this.setupEventListeners();
            }

            setupEventListeners() {
                // Banner buttons
                document.getElementById('cookieAccept').addEventListener('click', () => this.acceptAll());
                document.getElementById('cookieReject').addEventListener('click', () => this.rejectAll());
                document.getElementById('cookieSettings').addEventListener('click', () => this.showSettings());

                // Settings modal buttons
                document.getElementById('saveCookieSettings').addEventListener('click', () => this.saveSettings());
                document.getElementById('acceptAllSettings').addEventListener('click', () => this.acceptAll());

                // Close modal when clicking outside
                document.getElementById('cookieSettingsModal').addEventListener('click', (e) => {
                    if (e.target.id === 'cookieSettingsModal') {
                        this.hideSettings();
                    }
                });
            }

            showBanner() {
                document.getElementById('cookieConsentBanner').classList.add('show');
            }

            hideBanner() {
                document.getElementById('cookieConsentBanner').classList.remove('show');
            }

            showSettings() {
                document.getElementById('cookieSettingsModal').classList.add('show');
                this.loadCurrentSettings();
            }

            hideSettings() {
                document.getElementById('cookieSettingsModal').classList.remove('show');
            }

            loadCurrentSettings() {
                const existingConsent = this.getCookie(this.cookieName);
                if (existingConsent) {
                    const settings = JSON.parse(existingConsent);
                    document.getElementById('analyticsCookies').checked = settings.analytics;
                    document.getElementById('marketingCookies').checked = settings.marketing;
                    document.getElementById('preferenceCookies').checked = settings.preference;
                }
            }

            getSettingsFromForm() {
                return {
                    essential: true, // Always true
                    analytics: document.getElementById('analyticsCookies').checked,
                    marketing: document.getElementById('marketingCookies').checked,
                    preference: document.getElementById('preferenceCookies').checked
                };
            }

            acceptAll() {
                const settings = {
                    essential: true,
                    analytics: true,
                    marketing: true,
                    preference: true
                };
                this.setCookie(this.cookieName, JSON.stringify(settings), 365);
                this.applyPreferences(settings);
                this.hideBanner();
                this.hideSettings();
                this.initializeCookies(settings);
            }

            rejectAll() {
                const settings = {
                    essential: true,
                    analytics: false,
                    marketing: false,
                    preference: false
                };
                this.setCookie(this.cookieName, JSON.stringify(settings), 365);
                this.applyPreferences(settings);
                this.hideBanner();
                this.removeNonEssentialCookies();
            }

            saveSettings() {
                const settings = this.getSettingsFromForm();
                this.setCookie(this.cookieName, JSON.stringify(settings), 365);
                this.applyPreferences(settings);
                this.hideBanner();
                this.hideSettings();
                this.initializeCookies(settings);
            }

            applyPreferences(settings) {
                //  initialize or remove tracking scripts based on preferences
                if (settings.analytics) {
                    this.initializeAnalytics();
                }
                if (settings.marketing) {
                    this.initializeMarketing();
                }
                if (settings.preference) {
                    this.initializePreferences();
                }
            }

            initializeCookies(settings) {
                if (settings.analytics) {
                    this.initializeAnalytics();
                }
                if (settings.marketing) {
                    this.initializeMarketing();
                }
                if (settings.preference) {
                    this.initializePreferences();
                }
            }

            initializeAnalytics() {
                // Initialize Google Analytics or other analytics tools
                console.log('Analytics cookies initialized');
                // Example: gtag('config', 'GA_MEASUREMENT_ID');
            }

            initializeMarketing() {
                // Initialize marketing cookies and tracking
                console.log('Marketing cookies initialized');
            }

            initializePreferences() {
                // Initialize preference cookies
                console.log('Preference cookies initialized');
            }

            removeNonEssentialCookies() {
                // Remove non-essential cookies
                console.log('Non-essential cookies removed');
            }

            setCookie(name, value, days) {
                const date = new Date();
                date.setTime(date.getTime() + (days * 24 * 60 * 60 * 1000));
                const expires = "expires=" + date.toUTCString();
                document.cookie = name + "=" + value + ";" + expires + ";path=/;SameSite=Lax";
            }

            getCookie(name) {
                const nameEQ = name + "=";
                const ca = document.cookie.split(';');
                for (let i = 0; i < ca.length; i++) {
                    let c = ca[i];
                    while (c.charAt(0) === ' ') c = c.substring(1, c.length);
                    if (c.indexOf(nameEQ) === 0) return c.substring(nameEQ.length, c.length);
                }
                return null;
            }
        }

        // Initialize Cookie Manager - This will show the banner on every visit
        const cookieManager = new CookieManager();

        // AI Chat Functions
        let isAIChatOpen = false;

        function toggleAIChat() {
            const chatBox = document.getElementById('aiChatBox');
            isAIChatOpen = !isAIChatOpen;
            chatBox.style.display = isAIChatOpen ? 'flex' : 'none';
        }

        function handleAIKeyPress(event) {
            if (event.key === 'Enter') {
                sendAIMessage();
            }
        }

        function askAIQuick(question) {
            document.getElementById('aiUserInput').value = question;
            sendAIMessage();
        }

        function sendAIMessage() {
            const userInput = document.getElementById('aiUserInput');
            const message = userInput.value.trim();
            
            if (message === '') return;
            
            // Add user message to chat
            addAIMessage(message, 'user');
            userInput.value = '';
            
            // Show typing indicator
            showAITypingIndicator();
            
            // Simulate AI response
            setTimeout(() => {
                hideAITypingIndicator();
                const response = generateAIResponse(message);
                addAIMessage(response, 'bot');
            }, 1000);
        }

        function addAIMessage(text, sender) {
            const chatMessages = document.getElementById('aiChatMessages');
            const messageDiv = document.createElement('div');
            messageDiv.className = `ai-message ai-${sender}-message`;
            messageDiv.textContent = text;
            chatMessages.appendChild(messageDiv);
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function showAITypingIndicator() {
            document.getElementById('aiTypingIndicator').style.display = 'block';
            document.getElementById('aiChatMessages').scrollTop = document.getElementById('aiChatMessages').scrollHeight;
        }

        function hideAITypingIndicator() {
            document.getElementById('aiTypingIndicator').style.display = 'none';
        }

        function generateAIResponse(question) {
            const responses = {
                'donate': `💰 **How to Donate to TOUMAI NGO:**

        **Financial Donations (Online):**
        1. Click "Donate Now" button on our website
        2. Create your donor account
        3. Check your email and click the verification link
        4. Login to your donor dashboard
        5. Choose "Make a Financial Donation"
        6. Fill the Paystack form and select your bank
        7. Submit to complete your donation

        **In-Kind Donations:**
        1. Create account and verify email (same process)
        2. Login to donor dashboard
        3. Fill the in-kind donation form with item details
        4. Submit for processing

        **Cash Donations:**
        • Contact our cashier directly
        • Call the numbers on our Contact page
        • Visit our office in Chad
        • Cashier will register your cash donation

        **Note:** Only donors can create their own accounts. All donations support Refugees, IDPs, and Returnees in Chad.`,

                'volunteer': `🤝 **Become a Volunteer/Partner:**

        **Process:**
        1. Go to our Contact page
        2. Fill out and submit the volunteer/partner form
        3. Our admin team will contact you
        4. Admin creates your account manually

        **Note:** Volunteers, partners, beneficiaries, cashiers, and field officers accounts are created ONLY by admin. Donors are the only users who can self-register.`,

                'campaign': `🎯 **Participate in Campaigns:**

        **How to Get Involved:**
        1. Visit our Contact page
        2. Send a message expressing interest in campaigns
        3. Our team will contact you with details
        4. Follow the specific instructions for each campaign

        **Current Focus Areas:**
        • Shelter 🏠
        • Clothing 👕
        • Food 🍲
        • Blankets 🛌
        • Education 📚
        • Healthcare 🏥

        We serve vulnerable populations exclusively in Chad.`,

                'programs': `🌍 **TOUMAI NGO Programs & Services:**

        **We operate exclusively in Chad helping:**
        • **Refugees** - Protection, healthcare, education
        • **Internally Displaced People** - Emergency support
        • **Returnees** - Reintegration assistance

        **Essential Services Provided:**
        🏠 Shelter & Housing
        👕 Clothing & Basic Necessities 
        🍲 Food & Nutrition Support
        🛌 Blankets & Bedding
        📚 Education & Learning
        🏥 Healthcare & Medical Services

        All programs focused on vulnerable communities in Chad.`,

                'contact': `📞 **Contact TOUMAI NGO:**

        **For Donations:**
        • Online: Use donor dashboard
        • Cash: Contact cashier directly

        **For Volunteering/Partnerships:**
        • Fill form on Contact page
        • Admin will create your account

        **For Campaign Participation:**
        • Send message through Contact page

        **General Inquiries:**
        • Use Contact page form
        • Call numbers displayed on website

        **Remember:** We operate exclusively in Chad, serving Refugees, IDPs, and Returnees.`,

                'account': `👤 **Account Information:**

        **Donor Accounts:**
        • Self-register through "Donate Now"
        • Verify email via link sent
        • Access personal dashboard
        • Make financial or in-kind donations

        **Other User Types (Admin-Created Only):**
        • Volunteers
        • Partners
        • Beneficiaries
        • Cashiers
        • Field Officers

        **Cashier Role:**
        • Only handles cash donations
        • Registers cash donations in system
        • Does NOT create donor accounts`,

                'default': `I understand you're asking about TOUMAI NGO. I can help you with:

        💰 **Donation Process** - Online, in-kind, or cash
        🤝 **Volunteering** - How to become a volunteer  
        🎯 **Campaigns** - How to participate
        🌍 **Our Programs** - Services in Chad
        📞 **Contact Methods** - Different purposes
        👤 **Account Types** - Who can create accounts

        We exclusively serve Refugees, Internally Displaced People, and Returnees in Chad with essential services like shelter, food, education, and healthcare.

        What specific information would you like?`
            };
            
            const lowerQuestion = question.toLowerCase();
            
            if (lowerQuestion.includes('donat') || lowerQuestion.includes('money') || lowerQuestion.includes('pay') || lowerQuestion.includes('contribute')) 
                return responses.donate;
            if (lowerQuestion.includes('volunteer') || lowerQuestion.includes('partner') || lowerQuestion.includes('help') || lowerQuestion.includes('join')) 
                return responses.volunteer;
            if (lowerQuestion.includes('campaign') || lowerQuestion.includes('participat') || lowerQuestion.includes('support')) 
                return responses.campaign;
            if (lowerQuestion.includes('program') || lowerQuestion.includes('service') || lowerQuestion.includes('provide') || lowerQuestion.includes('work')) 
                return responses.programs;
            if (lowerQuestion.includes('contact') || lowerQuestion.includes('email') || lowerQuestion.includes('phone') || lowerQuestion.includes('call')) 
                return responses.contact;
            if (lowerQuestion.includes('account') || lowerQuestion.includes('register') || lowerQuestion.includes('login') || lowerQuestion.includes('sign up')) 
                return responses.account;
            if (lowerQuestion.includes('cash') || lowerQuestion.includes('cashier')) 
                return responses.donate;
            if (lowerQuestion.includes('what') && lowerQuestion.includes('do')) 
                return responses.programs;
            if (lowerQuestion.includes('hello') || lowerQuestion.includes('hi') || lowerQuestion.includes('hey')) 
                return 'Hello! I\'m the TOUMAI AI assistant. We help Refugees, IDPs, and Returnees in Chad with essential services like shelter, food, education, and healthcare. How can I assist you today?';
            
            return responses.default;
        }
    </script>
</body>
</html>