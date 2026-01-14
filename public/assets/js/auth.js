// Check if already logged in
if (TokenManager.isAuthenticated()) {
    window.location.href = 'dashboard.html';
}

// Login Form Handler
document.getElementById('loginForm').addEventListener('submit', async (e) => {
    e.preventDefault();
    
    const email = document.getElementById('email').value;
    const password = document.getElementById('password').value;
    const loginBtn = document.getElementById('loginBtn');
    
    try {
        UI.setButtonLoading(loginBtn, true);
        
        const response = await API.login(email, password);
        
        if (response.token) {
            // Save token
            TokenManager.setToken(response.token);
            
            // Decode token to get user data
            const tokenData = decodeJWT(response.token);
            if (tokenData) {
                TokenManager.setUserData({
                    email: tokenData.username || email,
                    roles: tokenData.roles || [],
                    name: tokenData.name || email.split('@')[0]
                });
            }
            
            UI.showAlert('Login successful! Redirecting...', 'success');
            
            setTimeout(() => {
                window.location.href = 'dashboard.html';
            }, 1000);
        }
    } catch (error) {
        UI.showAlert(error.message || 'Login failed. Please check your credentials.', 'error');
        UI.setButtonLoading(loginBtn, false);
    }
});
