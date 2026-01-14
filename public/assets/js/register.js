// Check if already logged in
if (TokenManager.isAuthenticated()) {
    window.location.href = 'dashboard.html';
}

// Register Form Handler
document.getElementById('registerForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const name = document.getElementById('name').value;
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const role = document.getElementById('role').value;
    const registerBtn = document.getElementById('registerBtn');
    
    try {
        UI.setButtonLoading(registerBtn, true);
        
        const response = await API.register(name, email, password, role);
        
        if (response.success) {
            UI.showAlert('Registration successful! Please login.', 'success');
            
            setTimeout(() => {
                window.location.href = 'login.html';
            }, 2000);
        }
    } catch (error) {
        UI.showAlert(error.message || 'Registration failed. Please try again.', 'error');
        UI.setButtonLoading(registerBtn, false);
    }
});
