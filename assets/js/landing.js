function showSuperAdminLogin(event) {
    event.preventDefault();
    const modal = new bootstrap.Modal(document.getElementById('superAdminModal'));
    modal.show();
}

// Keyboard shortcut: Ctrl+Shift+A to open Super Admin login
document.addEventListener('keydown', function(event) {
    if (event.ctrlKey && event.shiftKey && event.key === 'A') {
        event.preventDefault();
        showSuperAdminLogin(event);
    }
});

function toggleSuperAdminPassword() {
    const passwordInput = document.getElementById('superAdminPassword');
    const icon = document.getElementById('superAdminPasswordIcon');
    
    if (passwordInput.type === 'password') {
        passwordInput.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        passwordInput.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

function handleSuperAdminLogin(event) {
    event.preventDefault();
    
    const email = document.getElementById('superAdminEmail').value;
    const password = document.getElementById('superAdminPassword').value;
    const errorDiv = document.getElementById('superAdminError');
    
    // Show loading state
    const submitBtn = event.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm me-2"></span>Authenticating...';
    
    // Create form data
    const formData = new FormData();
    formData.append('email', email);
    formData.append('password', password);
    
    // Send login request
    fetch('api/login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Check if user is super_admin
            if (data.user.role === 'super_admin') {
                // Store user data
                localStorage.setItem('user', JSON.stringify(data.user));
                
                // Redirect to dashboard
                window.location.href = 'dashboard.php';
            } else {
                // Not a super admin
                errorDiv.textContent = 'Access denied. Super Admin credentials required.';
                errorDiv.classList.remove('d-none');
                submitBtn.disabled = false;
                submitBtn.innerHTML = originalText;
            }
        } else {
            // Login failed
            errorDiv.textContent = data.message || 'Invalid credentials';
            errorDiv.classList.remove('d-none');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        errorDiv.textContent = 'An error occurred. Please try again.';
        errorDiv.classList.remove('d-none');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function changeLanguage(lang) {
    const googleTranslateFrame = document.querySelector('.goog-te-combo');
    if (googleTranslateFrame) {
        googleTranslateFrame.value = lang;
        googleTranslateFrame.dispatchEvent(new Event('change'));
    }
}

function googleTranslateElementInit() {
    new google.translate.TranslateElement({
        pageLanguage: 'en',
        includedLanguages: 'en,fr',
        layout: google.translate.TranslateElement.InlineLayout.SIMPLE,
        autoDisplay: false
    }, 'google_translate_element');
}
