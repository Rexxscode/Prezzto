class ApiService {
    static async parseResponse(response) {
        const text = await response.text();
        let data = {};

        if (text) {
            try {
                data = JSON.parse(text);
            } catch (error) {
                throw new Error(`Invalid JSON response (HTTP ${response.status})`);
            }
        }

        if (!response.ok) {
            throw new Error(data.message || `API request failed with status ${response.status}`);
        }

        return data;
    }

    static async request(endpoint, options = {}) {
        const token = AuthService.getToken();
        
        const config = {
            ...options,
            headers: {
                'Content-Type': 'application/json',
                'Authorization': `Bearer ${token}`,
                ...options.headers
            }
        };
        
        try {
            const response = await fetch(API_BASE_URL + endpoint, config);
            
            if (!response.ok) {
                if (response.status === 401) {
                    AuthService.logout();
                    return null;
                }
            }
            
            return await this.parseResponse(response);
            
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }
    
    static async get(endpoint, params = {}) {
        const sanitizedParams = Object.fromEntries(
            Object.entries(params).filter(([, value]) =>
                value !== null &&
                value !== undefined &&
                value !== '' &&
                value !== 'null' &&
                value !== 'undefined' &&
                value !== 'NaN'
            )
        );
        const queryString = new URLSearchParams(sanitizedParams).toString();
        const url = queryString ? `${endpoint}?${queryString}` : endpoint;
        return this.request(url, { method: 'GET' });
    }
    
    static async post(endpoint, data) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    }
    
    static async put(endpoint, data) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    }
    
    static async delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
}

// API endpoints
const API = {
    // Auth
    login: (credentials) => ApiService.post('/auth/login', credentials),
    register: (userData) => ApiService.post('/auth/register', userData),
    logout: () => ApiService.post('/auth/logout'),
    getProfile: () => ApiService.get('/auth/me'),
    
    // Users
    getUsers: (params) => ApiService.get('/users', params),
    getUser: (id) => ApiService.get(`/users/${id}`),
    createUser: (data) => ApiService.post('/users', data),
    updateUser: (id, data) => ApiService.put(`/users/${id}`, data),
    deleteUser: (id) => ApiService.delete(`/users/${id}`),
    
    // Branches
    getBranches: (params) => ApiService.get('/branches', params),
    getBranch: (id) => ApiService.get(`/branches/${id}`),
    createBranch: (data) => ApiService.post('/branches', data),
    updateBranch: (id, data) => ApiService.put(`/branches/${id}`, data),
    deleteBranch: (id) => ApiService.delete(`/branches/${id}`),
    
    // Queues
    getQueues: (params) => ApiService.get('/queues', params),
    getQueue: (id) => ApiService.get(`/queues/${id}`),
    addToQueue: (data) => ApiService.post('/queues', data),
    updateQueue: (id, data) => ApiService.put(`/queues/${id}`, data),
    updateQueueStatus: (id, status, seatNumber) => 
        ApiService.put(`/queues/${id}/status`, { status, seat_number: seatNumber }),
    deleteQueue: (id) => ApiService.delete(`/queues/${id}`),
    getQueueStats: (params) => ApiService.get('/queues/stats', params),
    
    // Orders
    getOrders: (params) => ApiService.get('/orders', params),
    getOrder: (id) => ApiService.get(`/orders/${id}`),
    createOrder: (data) => ApiService.post('/orders', data),
    updateOrder: (id, data) => ApiService.put(`/orders/${id}`, data),
    deleteOrder: (id) => ApiService.delete(`/orders/${id}`),
    
    // Analytics
    getRevenueAnalytics: (params) => ApiService.get('/analytics/revenue', params),
    getBranchRanking: (params) => ApiService.get('/analytics/branches/ranking', params),
    getBusyHours: (params) => ApiService.get('/analytics/busy-hours', params),
    detectBottlenecks: (params) => ApiService.get('/analytics/bottlenecks', params),
    getProfitPerBranch: (params) => ApiService.get('/analytics/profit', params)
};
