class AuthService {
    static TOKEN_KEY = 'restaurant_platform_token';
    static USER_KEY = 'restaurant_platform_user';

    static async parseResponse(response) {
        const rawText = await response.text();
        let data = null;

        try {
            data = rawText ? JSON.parse(rawText) : {};
        } catch (error) {
            throw new Error(`API returned invalid JSON (HTTP ${response.status})`);
        }

        if (!response.ok) {
            throw new Error(data.message || `Request failed with status ${response.status}`);
        }

        return data;
    }
    
    static login(email) {
        return fetch(API_BASE_URL + '/auth/login', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify({ email })
        })
        .then(response => this.parseResponse(response))
        .then(data => {
            if (data.status === 'success') {
                localStorage.setItem(this.TOKEN_KEY, data.data.token);
                localStorage.setItem(this.USER_KEY, JSON.stringify(data.data.user));
                return data.data;
            }
            throw new Error(data.message || 'Login failed');
        });
    }
    
    static register(userData) {
        return fetch(API_BASE_URL + '/auth/register', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
            },
            body: JSON.stringify(userData)
        })
        .then(response => this.parseResponse(response))
        .then(data => {
            if (data.status === 'success') {
                localStorage.setItem(this.TOKEN_KEY, data.data.token);
                localStorage.setItem(this.USER_KEY, JSON.stringify(data.data.user));
                return data.data;
            }
            throw new Error(data.message || 'Registration failed');
        });
    }
    
    static logout() {
        localStorage.removeItem(this.TOKEN_KEY);
        localStorage.removeItem(this.USER_KEY);
        window.location.href = this.getLoginRoute();
    }
    
    static getToken() {
        return localStorage.getItem(this.TOKEN_KEY);
    }
    
    static getUser() {
        const userStr = localStorage.getItem(this.USER_KEY);
        return userStr ? JSON.parse(userStr) : null;
    }
    
    static isAuthenticated() {
        const token = this.getToken();
        if (!token) return false;
        
        try {
            const payload = JSON.parse(atob(token.split('.')[1]));
            return payload.exp > Math.floor(Date.now() / 1000);
        } catch (e) {
            return false;
        }
    }
    
    static checkAuth() {
        if (!this.isAuthenticated()) {
            window.location.href = this.getLoginRoute();
            return false;
        }
        return true;
    }

    static getLoginRoute() {
        return (window.ROUTES && window.ROUTES.login) || '/pages/login.html';
    }
    
    static hasRole(requiredRole) {
        const user = this.getUser();
        if (!user) return false;
        
        const roleHierarchy = {
            'customer': 0,
            'staff': 1,
            'manager': 2,
            'admin': 3
        };
        
        return roleHierarchy[user.role] >= roleHierarchy[requiredRole];
    }
}
