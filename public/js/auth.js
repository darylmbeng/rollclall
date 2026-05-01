function toggleSchoolFields() {
    const roleSelect = document.getElementById('roleSelect');
    const schoolFields = document.getElementById('schoolFields');
    const schoolInputs = schoolFields.querySelectorAll('input[name^="school_"], select[name^="school_"], select[name="education_type"], select[name="region"], textarea[name^="school_"]');
    
    if (roleSelect.value === 'admin') {
        schoolFields.style.display = 'block';
        schoolInputs.forEach(input => {
            if (input.name === 'school_name' || input.name === 'education_type' || input.name === 'region') {
                input.required = true;
            }
        });
    } else {
        schoolFields.style.display = 'none';
        schoolInputs.forEach(input => {
            input.required = false;
        });
    }
}

function showRegister() {
    document.getElementById('loginForm').classList.remove('active');
    document.getElementById('registerForm').classList.add('active');
    document.getElementById('sidebarContent').innerHTML = `
        <h2>Create your account</h2>
        <p>Join RollCall to start managing attendance efficiently.</p>
        <p>Already have an account? <span class="switch-link" onclick="showLogin()">Sign in</span></p>
    `;
}

function showLogin() {
    document.getElementById('registerForm').classList.remove('active');
    document.getElementById('loginForm').classList.add('active');
    document.getElementById('sidebarContent').innerHTML = `
        <h2>Sign in to your account</h2>
        <p>Access your attendance management dashboard and manage your classes.</p>
        <p>Don't have an account? <span class="switch-link" onclick="showRegister()">Create one</span></p>
    `;
}

function togglePass(id, icon) {
    const input = document.getElementById(id);
    if (input.type === 'password') {
        input.type = 'text';
        icon.classList.remove('bi-eye');
        icon.classList.add('bi-eye-slash');
    } else {
        input.type = 'password';
        icon.classList.remove('bi-eye-slash');
        icon.classList.add('bi-eye');
    }
}

function handleLogin(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    fetch('api/login.php', {
        method: 'POST',
        body: formData
    })
    .then(response => {
        if (!response.ok) {
            throw new Error('Network response was not ok: ' + response.status);
        }
        return response.json();
    })
    .then(data => {
        if (data.success) {
            localStorage.setItem('user', JSON.stringify(data.user));
            document.getElementById('loginSuccess').textContent = 'Login successful! Redirecting...';
            document.getElementById('loginSuccess').style.display = 'block';
            document.getElementById('loginError').style.display = 'none';
            const redirectUrl = data.user.role === 'super_admin' ? 'super_admin_dashboard.php' : 'dashboard.php';
            setTimeout(() => window.location.href = redirectUrl, 1000);
        } else {
            document.getElementById('loginError').textContent = data.message || 'Login failed';
            document.getElementById('loginError').style.display = 'block';
            document.getElementById('loginSuccess').style.display = 'none';
        }
    })
    .catch(error => {
        console.error('Login error:', error);
        document.getElementById('loginError').textContent = 'Error: ' + error.message;
        document.getElementById('loginError').style.display = 'block';
    });
}

function handleRegister(e) {
    e.preventDefault();
    const formData = new FormData(e.target);
    
    if (formData.get('password') !== formData.get('confirm_password')) {
        document.getElementById('registerError').textContent = 'Passwords do not match';
        document.getElementById('registerError').style.display = 'block';
        return;
    }
    
    const submitBtn = e.target.querySelector('button[type="submit"]');
    const originalText = submitBtn.textContent;
    submitBtn.disabled = true;
    submitBtn.textContent = 'Creating account...';
    
    fetch('api/register.php', {
        method: 'POST',
        body: formData
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            let message = 'Account created successfully!';
            if (data.status === 'pending') {
                message = 'Account created! Your school information has been sent to the Super Admin for approval. You will receive an email notification once approved.';
            }
            document.getElementById('registerSuccess').textContent = message;
            document.getElementById('registerSuccess').style.display = 'block';
            document.getElementById('registerError').style.display = 'none';
            setTimeout(() => showLogin(), 3000);
        } else {
            document.getElementById('registerError').textContent = data.message || 'Registration failed';
            document.getElementById('registerError').style.display = 'block';
            document.getElementById('registerSuccess').style.display = 'none';
        }
    })
    .catch(() => {
        document.getElementById('registerError').textContent = 'An error occurred';
        document.getElementById('registerError').style.display = 'block';
    })
    .finally(() => {
        submitBtn.disabled = false;
        submitBtn.textContent = originalText;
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
