<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>RollCall - Smart Attendance Management</title>
    <link rel="icon" type="image/svg+xml" href="favicon.svg">
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css">
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        border: "hsl(214.3 31.8% 91.4%)",
                        input: "hsl(214.3 31.8% 91.4%)",
                        ring: "hsl(222.2 84% 4.9%)",
                        background: "hsl(0 0% 100%)",
                        foreground: "hsl(222.2 84% 4.9%)",
                        primary: {
                            DEFAULT: "hsl(222.2 47.4% 11.2%)",
                            foreground: "hsl(210 40% 98%)",
                        },
                        secondary: {
                            DEFAULT: "hsl(210 40% 96%)",
                            foreground: "hsl(222.2 84% 4.9%)",
                        },
                        destructive: {
                            DEFAULT: "hsl(0 84.2% 60.2%)",
                            foreground: "hsl(210 40% 98%)",
                        },
                        muted: {
                            DEFAULT: "hsl(210 40% 96%)",
                            foreground: "hsl(215.4 16.3% 46.9%)",
                        },
                        accent: {
                            DEFAULT: "hsl(210 40% 96%)",
                            foreground: "hsl(222.2 84% 4.9%)",
                        },
                        popover: {
                            DEFAULT: "hsl(0 0% 100%)",
                            foreground: "hsl(222.2 84% 4.9%)",
                        },
                        card: {
                            DEFAULT: "hsl(0 0% 100%)",
                            foreground: "hsl(222.2 84% 4.9%)",
                        },
                    },
                    borderRadius: {
                        lg: "var(--radius)",
                        md: "calc(var(--radius) - 2px)",
                        sm: "calc(var(--radius) - 4px)",
                    },
                }
            }
        }
    </script>
    <style>
        :root {
            --radius: 0.5rem;
        }
    </style>
</head>
<body class="min-h-screen bg-gradient-to-br from-slate-50 to-slate-100">
    <!-- Navigation -->
    <nav class="fixed top-0 w-full z-50 bg-white/80 backdrop-blur-md border-b border-border">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center space-x-2">
                    <i class="bi bi-clipboard-check-fill text-2xl text-primary"></i>
                    <span class="text-xl font-bold text-foreground">RollCall</span>
                </div>
                <div class="flex items-center space-x-4">
                    <select class="px-3 py-1 text-sm border border-border rounded-md bg-background">
                        <option value="en">English</option>
                        <option value="fr">Français</option>
                    </select>
                    <a href="login.php" class="px-4 py-2 text-sm font-medium text-muted-foreground hover:text-foreground transition-colors">
                        Login
                    </a>
                    <a href="register.php" class="px-4 py-2 text-sm font-medium bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors">
                        Get Started
                    </a>
                </div>
            </div>
        </div>
    </nav>

    <!-- Hero Section -->
    <section class="pt-24 pb-16">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid lg:grid-cols-2 gap-12 items-center">
                <div class="space-y-8">
                    <div class="space-y-4">
                        <h1 class="text-4xl lg:text-6xl font-bold tracking-tight text-foreground">
                            Smart Attendance
                            <span class="text-primary">Made Simple</span>
                        </h1>
                        <p class="text-xl text-muted-foreground max-w-2xl">
                            Transform how your school tracks attendance with RollCall. Designed for Cameroonian schools to save time and keep accurate records effortlessly.
                        </p>
                    </div>
                    <div class="flex flex-col sm:flex-row gap-4">
                        <a href="register.php" class="inline-flex items-center justify-center px-6 py-3 text-base font-medium bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors">
                            <i class="bi bi-rocket-takeoff mr-2"></i>
                            Get Started Free
                        </a>
                        <a href="#features" class="inline-flex items-center justify-center px-6 py-3 text-base font-medium border border-border rounded-md hover:bg-accent transition-colors">
                            <i class="bi bi-play-circle mr-2"></i>
                            Learn More
                        </a>
                    </div>
                    <div class="flex items-center space-x-6 text-sm text-muted-foreground">
                        <div class="flex items-center">
                            <i class="bi bi-check-circle text-green-500 mr-2"></i>
                            No credit card required
                        </div>
                        <div class="flex items-center">
                            <i class="bi bi-check-circle text-green-500 mr-2"></i>
                            Free setup
                        </div>
                    </div>
                </div>
                <div class="relative">
                    <div class="relative bg-card border border-border rounded-lg p-8 shadow-lg">
                        <div class="text-center space-y-6">
                            <div class="w-24 h-24 mx-auto bg-primary/10 rounded-full flex items-center justify-center">
                                <i class="bi bi-qr-code-scan text-4xl text-primary"></i>
                            </div>
                            <div class="space-y-2">
                                <h3 class="text-lg font-semibold">QR Code Scanning</h3>
                                <p class="text-muted-foreground">Fast, contactless attendance tracking</p>
                            </div>
                        </div>
                    </div>
                    <!-- Floating elements -->
                    <div class="absolute -top-4 -right-4 w-16 h-16 bg-blue-100 rounded-full flex items-center justify-center">
                        <i class="bi bi-person-badge text-blue-600"></i>
                    </div>
                    <div class="absolute -bottom-4 -left-4 w-12 h-12 bg-green-100 rounded-full flex items-center justify-center">
                        <i class="bi bi-check-circle text-green-600"></i>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Stats Section -->
    <section class="py-16 bg-primary text-primary-foreground">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="grid grid-cols-3 gap-8 text-center">
                <div>
                    <div class="text-3xl font-bold">100%</div>
                    <div class="text-primary-foreground/80">Accurate</div>
                </div>
                <div>
                    <div class="text-3xl font-bold">Instant</div>
                    <div class="text-primary-foreground/80">Real-time</div>
                </div>
                <div>
                    <div class="text-3xl font-bold">Secure</div>
                    <div class="text-primary-foreground/80">Protected</div>
                </div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section id="features" class="py-24">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center space-y-4 mb-16">
                <h2 class="text-3xl font-bold text-foreground">Powerful Features</h2>
                <p class="text-xl text-muted-foreground max-w-2xl mx-auto">
                    Everything your school needs for modern attendance management
                </p>
            </div>
            <div class="grid md:grid-cols-2 lg:grid-cols-3 gap-8">
                <div class="bg-card border border-border rounded-lg p-6 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center mb-4">
                        <i class="bi bi-qr-code-scan text-xl text-primary"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">QR Code Scanning</h3>
                    <p class="text-muted-foreground">Each student gets a unique QR code. Simply scan to mark attendance - fast and error-free.</p>
                </div>
                <div class="bg-card border border-border rounded-lg p-6 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center mb-4">
                        <i class="bi bi-person-badge text-xl text-primary"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Student ID Cards</h3>
                    <p class="text-muted-foreground">Generate printable ID cards with QR codes for every student.</p>
                </div>
                <div class="bg-card border border-border rounded-lg p-6 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center mb-4">
                        <i class="bi bi-building text-xl text-primary"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Class Management</h3>
                    <p class="text-muted-foreground">Organize students by class, stream, and level with easy management.</p>
                </div>
                <div class="bg-card border border-border rounded-lg p-6 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center mb-4">
                        <i class="bi bi-file-earmark-pdf text-xl text-primary"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Instant Reports</h3>
                    <p class="text-muted-foreground">Generate professional PDF attendance reports with one click.</p>
                </div>
                <div class="bg-card border border-border rounded-lg p-6 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center mb-4">
                        <i class="bi bi-people text-xl text-primary"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Multiple User Roles</h3>
                    <p class="text-muted-foreground">Separate access for administrators, teachers, and staff.</p>
                </div>
                <div class="bg-card border border-border rounded-lg p-6 hover:shadow-md transition-shadow">
                    <div class="w-12 h-12 bg-primary/10 rounded-lg flex items-center justify-center mb-4">
                        <i class="bi bi-shield-check text-xl text-primary"></i>
                    </div>
                    <h3 class="text-lg font-semibold mb-2">Secure & Private</h3>
                    <p class="text-muted-foreground">Your data is encrypted and protected with best practices.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- How It Works -->
    <section class="py-24 bg-muted/50">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="text-center space-y-4 mb-16">
                <h2 class="text-3xl font-bold text-foreground">How It Works</h2>
                <p class="text-xl text-muted-foreground">Get started in three simple steps</p>
            </div>
            <div class="grid md:grid-cols-3 gap-8">
                <div class="text-center space-y-4">
                    <div class="w-16 h-16 bg-primary text-primary-foreground rounded-full flex items-center justify-center text-2xl font-bold mx-auto">1</div>
                    <h3 class="text-xl font-semibold">Create Account</h3>
                    <p class="text-muted-foreground">Register your school and create administrator account in under 2 minutes.</p>
                </div>
                <div class="text-center space-y-4">
                    <div class="w-16 h-16 bg-primary text-primary-foreground rounded-full flex items-center justify-center text-2xl font-bold mx-auto">2</div>
                    <h3 class="text-xl font-semibold">Add Students & Classes</h3>
                    <p class="text-muted-foreground">Import students, organize into classes, and generate unique QR codes.</p>
                </div>
                <div class="text-center space-y-4">
                    <div class="w-16 h-16 bg-primary text-primary-foreground rounded-full flex items-center justify-center text-2xl font-bold mx-auto">3</div>
                    <h3 class="text-xl font-semibold">Start Taking Attendance</h3>
                    <p class="text-muted-foreground">Teachers scan QR codes to mark attendance and view reports instantly.</p>
                </div>
            </div>
        </div>
    </section>

    <!-- CTA Section -->
    <section class="py-24">
        <div class="max-w-4xl mx-auto text-center px-4 sm:px-6 lg:px-8">
            <div class="space-y-8">
                <div class="space-y-4">
                    <h2 class="text-3xl font-bold text-foreground">Ready to Transform Your School?</h2>
                    <p class="text-xl text-muted-foreground">
                        Join schools already using our system to save time and improve attendance tracking
                    </p>
                </div>
                <div class="flex flex-col sm:flex-row gap-4 justify-center">
                    <a href="register.php" class="inline-flex items-center justify-center px-8 py-4 text-lg font-medium bg-primary text-primary-foreground rounded-md hover:bg-primary/90 transition-colors">
                        <i class="bi bi-person-plus mr-2"></i>
                        Create Free Account
                    </a>
                </div>
                <div class="flex flex-col sm:flex-row items-center justify-center gap-6 text-sm text-muted-foreground">
                    <div class="flex items-center">
                        <i class="bi bi-check-circle text-green-500 mr-2"></i>
                        No credit card required
                    </div>
                    <div class="flex items-center">
                        <i class="bi bi-check-circle text-green-500 mr-2"></i>
                        Free setup
                    </div>
                    <div class="flex items-center">
                        <i class="bi bi-check-circle text-green-500 mr-2"></i>
                        Cancel anytime
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="border-t border-border bg-muted/30">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
            <div class="text-center text-muted-foreground">
                <div class="flex items-center justify-center space-x-2 mb-2">
                    <i class="bi bi-clipboard-check-fill"></i>
                    <span class="font-semibold">RollCall</span>
                </div>
                <p>© 2024 - Built for Cameroonian Schools</p>
            </div>
        </div>
    </footer>
</body>
</html>