let formData = {};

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

function handleStep1(e) {
    e.preventDefault();
    const form = e.target;
    const firstName = form.querySelector('input[name="first_name"]').value.trim();
    const lastName = form.querySelector('input[name="last_name"]').value.trim();
    const email = form.querySelector('input[name="email"]').value.trim();
    const password = form.querySelector('input[name="password"]').value;
    const confirmPassword = form.querySelector('input[name="confirm_password"]').value;

    // Validation
    if (!firstName || !lastName || !email || !password || !confirmPassword) {
        showError('step1Error', 'Please fill in all fields');
        return;
    }

    if (!email.includes('@')) {
        showError('step1Error', 'Please enter a valid email address');
        return;
    }

    if (password.length < 6) {
        showError('step1Error', 'Password must be at least 6 characters');
        return;
    }

    if (password !== confirmPassword) {
        showError('step1Error', 'Passwords do not match');
        return;
    }

    // Store form data
    formData = {
        first_name: firstName,
        last_name: lastName,
        email: email,
        password: password
    };

    // Move to step 2
    goToStep2();
}

function handleStep2(e) {
    e.preventDefault();
    const secretCode = document.querySelector('input[name="secret_code"]').value.trim();

    if (!secretCode) {
        showError('step2Error', 'Please enter the secret code');
        return;
    }

    // Disable submit button
    const submitBtn = document.getElementById('submitBtn');
    const originalText = submitBtn.innerHTML;
    submitBtn.disabled = true;
    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Creating account...';

    // Prepare form data
    const formDataToSend = new FormData();
    formDataToSend.append('first_name', formData.first_name);
    formDataToSend.append('last_name', formData.last_name);
    formDataToSend.append('email', formData.email);
    formDataToSend.append('password', formData.password);
    formDataToSend.append('secret_code', secretCode);

    // Send to API
    fetch('api/super_admin_register.php', {
        method: 'POST',
        body: formDataToSend
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Show success section
            document.getElementById('step2').style.display = 'none';
            document.getElementById('successSection').style.display = 'block';
            
            // Update step indicator
            document.getElementById('step2Indicator').classList.add('completed');
            document.getElementById('step2Indicator').classList.remove('active');
        } else {
            showError('step2Error', data.message || 'Registration failed');
            submitBtn.disabled = false;
            submitBtn.innerHTML = originalText;
        }
    })
    .catch(error => {
        showError('step2Error', 'An error occurred. Please try again.');
        submitBtn.disabled = false;
        submitBtn.innerHTML = originalText;
    });
}

function goToStep2() {
    // Hide step 1
    document.getElementById('step1').classList.remove('active');
    
    // Show step 2
    document.getElementById('step2').classList.add('active');
    
    // Update step indicator
    document.getElementById('step1Indicator').classList.add('completed');
    document.getElementById('step1Indicator').classList.remove('active');
    document.getElementById('step2Indicator').classList.add('active');

    // Clear errors
    document.getElementById('step2Error').style.display = 'none';
    document.getElementById('step2Success').style.display = 'none';

    // Scroll to top
    window.scrollTo(0, 0);
}

function goBackToStep1() {
    // Hide step 2
    document.getElementById('step2').classList.remove('active');
    
    // Show step 1
    document.getElementById('step1').classList.add('active');
    
    // Update step indicator
    document.getElementById('step1Indicator').classList.remove('completed');
    document.getElementById('step1Indicator').classList.add('active');
    document.getElementById('step2Indicator').classList.remove('active');

    // Clear errors
    document.getElementById('step1Error').style.display = 'none';
    document.getElementById('step2Error').style.display = 'none';

    // Scroll to top
    window.scrollTo(0, 0);
}

function showError(elementId, message) {
    const element = document.getElementById(elementId);
    element.textContent = message;
    element.style.display = 'block';
}

// Toggle secret code visibility
document.addEventListener('change', function(e) {
    if (e.target.name === 'show_code') {
        const secretCodeInput = document.getElementById('secretCode');
        if (e.target.checked) {
            secretCodeInput.type = 'text';
        } else {
            secretCodeInput.type = 'password';
        }
    }
});
