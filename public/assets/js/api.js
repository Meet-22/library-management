// API Configuration
const API_BASE_URL = 'http://localhost:8000/api';

// Token Management
const TokenManager = {
    getToken() {
        return localStorage.getItem('jwt_token');
    },
    
    setToken(token) {
        localStorage.setItem('jwt_token', token);
    },
    
    removeToken() {
        localStorage.removeItem('jwt_token');
    },
    
    getUserData() {
        const userData = localStorage.getItem('user_data');
        return userData ? JSON.parse(userData) : null;
    },
    
    setUserData(data) {
        localStorage.setItem('user_data', JSON.stringify(data));
    },
    
    removeUserData() {
        localStorage.removeItem('user_data');
    },
    
    isAuthenticated() {
        return !!this.getToken();
    }
};

// API Client
const API = {
    async request(endpoint, options = {}) {
        const url = `${API_BASE_URL}${endpoint}`;
        const token = TokenManager.getToken();
        
        const headers = {
            'Content-Type': 'application/json',
            ...options.headers
        };
        
        if (token && !options.skipAuth) {
            headers['Authorization'] = `Bearer ${token}`;
        }
        
        try {
            const response = await fetch(url, {
                ...options,
                headers
            });
            
            const data = await response.json();
            
            if (!response.ok) {
                // Handle validation errors
                if (data.errors && Array.isArray(data.errors)) {
                    const errorMessages = data.errors.map(err => `${err.field}: ${err.message}`).join(', ');
                    throw new Error(errorMessages);
                }
                throw new Error(data.message || 'Request failed');
            }
            
            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    },
    
    // Authentication
    async register(name, email, password, role) {
        return this.request('/register', {
            method: 'POST',
            body: JSON.stringify({ name, email, password, role }),
            skipAuth: true
        });
    },
    
    async login(email, password) {
        return this.request('/login', {
            method: 'POST',
            body: JSON.stringify({ email, password }),
            skipAuth: true
        });
    },
    
    // Books
    async getBooks(params = {}) {
        const queryString = new URLSearchParams(params).toString();
        const endpoint = queryString ? `/books?${queryString}` : '/books';
        return this.request(endpoint, { method: 'GET', skipAuth: true });
    },
    
    async getBook(id) {
        return this.request(`/books/${id}`, { method: 'GET', skipAuth: true });
    },
    
    async createBook(bookData) {
        return this.request('/books', {
            method: 'POST',
            body: JSON.stringify(bookData)
        });
    },
    
    async updateBook(id, bookData) {
        return this.request(`/books/${id}`, {
            method: 'PUT',
            body: JSON.stringify(bookData)
        });
    },
    
    async deleteBook(id) {
        return this.request(`/books/${id}`, {
            method: 'DELETE'
        });
    },
    
    // Borrowing
    async borrowBook(book_id) {
        return this.request('/borrow', {
            method: 'POST',
            body: JSON.stringify({ book_id })
        });
    },
    
    async returnBook(borrowing_id) {
        return this.request('/return', {
            method: 'POST',
            body: JSON.stringify({ borrowing_id })
        });
    },
    
    async getMyBorrowings() {
        return this.request('/borrowings', {
            method: 'GET'
        });
    }
};

// UI Helpers
const UI = {
    showAlert(message, type = 'success') {
        const alertDiv = document.getElementById('alert');
        if (!alertDiv) return;
        
        alertDiv.className = `alert alert-${type}`;
        alertDiv.textContent = message;
        alertDiv.style.display = 'block';
        
        setTimeout(() => {
            alertDiv.style.display = 'none';
        }, 5000);
    },
    
    showLoading(show = true) {
        const loader = document.getElementById('loadingBooks') || document.getElementById('loadingBorrowings');
        if (loader) {
            loader.style.display = show ? 'block' : 'none';
        }
    },
    
    setButtonLoading(button, loading = true) {
        const btnText = button.querySelector('.btn-text');
        const btnLoader = button.querySelector('.btn-loader');
        
        if (loading) {
            button.disabled = true;
            if (btnText) btnText.style.display = 'none';
            if (btnLoader) btnLoader.style.display = 'inline';
        } else {
            button.disabled = false;
            if (btnText) btnText.style.display = 'inline';
            if (btnLoader) btnLoader.style.display = 'none';
        }
    }
};

// Auth Check
function requireAuth() {
    if (!TokenManager.isAuthenticated()) {
        window.location.href = 'login.html';
        return false;
    }
    return true;
}

// Logout
function logout() {
    TokenManager.removeToken();
    TokenManager.removeUserData();
    window.location.href = 'login.html';
}

// Update user name in navbar
function updateUserName() {
    const userData = TokenManager.getUserData();
    const userNameEl = document.getElementById('userName');
    
    if (userData && userNameEl) {
        userNameEl.textContent = userData.name;
    }
    
    // Show manage link for librarians
    if (userData && userData.roles && userData.roles.includes('ROLE_LIBRARIAN')) {
        const manageLink = document.getElementById('manageLink');
        const addBookBtn = document.getElementById('addBookBtn');
        if (manageLink) manageLink.style.display = 'flex';
        if (addBookBtn) addBookBtn.style.display = 'inline-flex';
    }
}

// Decode JWT token
function decodeJWT(token) {
    try {
        const base64Url = token.split('.')[1];
        const base64 = base64Url.replace(/-/g, '+').replace(/_/g, '/');
        const jsonPayload = decodeURIComponent(atob(base64).split('').map(function(c) {
            return '%' + ('00' + c.charCodeAt(0).toString(16)).slice(-2);
        }).join(''));
        return JSON.parse(jsonPayload);
    } catch (error) {
        return null;
    }
}
