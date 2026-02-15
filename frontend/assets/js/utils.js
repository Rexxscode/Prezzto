/**
 * Utility Functions
 */

class Utils {
    /**
     * Format currency (IDR)
     */
    static formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(amount);
    }
    
    /**
     * Format date
     */
    static formatDate(date, format = 'YYYY-MM-DD') {
        const d = new Date(date);
        const year = d.getFullYear();
        const month = String(d.getMonth() + 1).padStart(2, '0');
        const day = String(d.getDate()).padStart(2, '0');
        const hours = String(d.getHours()).padStart(2, '0');
        const minutes = String(d.getMinutes()).padStart(2, '0');
        const seconds = String(d.getSeconds()).padStart(2, '0');
        
        return format
            .replace('YYYY', year)
            .replace('MM', month)
            .replace('DD', day)
            .replace('HH', hours)
            .replace('mm', minutes)
            .replace('ss', seconds);
    }
    
    /**
     * Format time difference
     */
    static formatTimeDiff(timestamp) {
        const now = new Date();
        const then = new Date(timestamp);
        const diff = now - then;
        const diffMinutes = Math.floor(diff / 60000);
        const diffHours = Math.floor(diff / 3600000);
        const diffDays = Math.floor(diff / 86400000);
        
        if (diffMinutes < 1) {
            return 'Just now';
        } else if (diffMinutes < 60) {
            return `${diffMinutes} minute${diffMinutes > 1 ? 's' : ''} ago`;
        } else if (diffHours < 24) {
            return `${diffHours} hour${diffHours > 1 ? 's' : ''} ago`;
        } else {
            return `${diffDays} day${diffDays > 1 ? 's' : ''} ago`;
        }
    }
    
    /**
     * Debounce function
     */
    static debounce(func, wait) {
        let timeout;
        return function executedFunction(...args) {
            const later = () => {
                clearTimeout(timeout);
                func(...args);
            };
            clearTimeout(timeout);
            timeout = setTimeout(later, wait);
        };
    }
    
    /**
     * Throttle function
     */
    static throttle(func, limit) {
        let inThrottle;
        return function(...args) {
            if (!inThrottle) {
                func.apply(this, args);
                inThrottle = true;
                setTimeout(() => inThrottle = false, limit);
            }
        };
    }
    
    /**
     * Generate random string
     */
    static randomString(length = 10) {
        const chars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789';
        let result = '';
        for (let i = 0; i < length; i++) {
            result += chars.charAt(Math.floor(Math.random() * chars.length));
        }
        return result;
    }
    
    /**
     * Deep clone object
     */
    static clone(obj) {
        return JSON.parse(JSON.stringify(obj));
    }
    
    /**
     * Merge objects deeply
     */
    static merge(target, ...sources) {
        if (!sources.length) return target;
        const source = sources.shift();
        
        if (source === null || typeof source !== 'object') {
            return target;
        }
        
        if (target === null || typeof target !== 'object') {
            target = {};
        }
        
        for (const key in source) {
            if (source.hasOwnProperty(key)) {
                if (source[key] === null || typeof source[key] !== 'object') {
                    target[key] = source[key];
                } else {
                    target[key] = Utils.merge(target[key] || {}, source[key]);
                }
            }
        }
        
        return Utils.merge(target, ...sources);
    }
    
    /**
     * Get URL parameter
     */
    static getUrlParam(name) {
        const urlParams = new URLSearchParams(window.location.search);
        return urlParams.get(name);
    }
    
    /**
     * Set URL parameter
     */
    static setUrlParam(name, value) {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.set(name, value);
        window.history.replaceState({}, '', `${window.location.pathname}?${urlParams}`);
    }
    
    /**
     * Remove URL parameter
     */
    static removeUrlParam(name) {
        const urlParams = new URLSearchParams(window.location.search);
        urlParams.delete(name);
        window.history.replaceState({}, '', `${window.location.pathname}?${urlParams}`);
    }
    
    /**
     * Download file
     */
    static downloadFile(data, filename, type = 'text/plain') {
        const blob = new Blob([data], { type });
        const url = window.URL.createObjectURL(blob);
        const a = document.createElement('a');
        a.href = url;
        a.download = filename;
        document.body.appendChild(a);
        a.click();
        window.URL.revokeObjectURL(url);
        document.body.removeChild(a);
    }
    
    /**
     * Copy to clipboard
     */
    static copyToClipboard(text) {
        return navigator.clipboard.writeText(text)
            .then(() => true)
            .catch(() => false);
    }
    
    /**
     * Validate email
     */
    static isValidEmail(email) {
        const re = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
        return re.test(email);
    }
    
    /**
     * Validate phone number
     */
    static isValidPhone(phone) {
        const re = /^[\d\s\-\+\(\)]+$/;
        return re.test(phone) && phone.replace(/\D/g, '').length >= 10;
    }
    
    /**
     * Calculate percentage
     */
    static percentage(part, whole, decimalPlaces = 2) {
        if (whole === 0) return 0;
        return Number(((part / whole) * 100).toFixed(decimalPlaces));
    }
    
    /**
     * Sort array of objects by property
     */
    static sortBy(array, property, order = 'asc') {
        return array.sort((a, b) => {
            const valA = a[property];
            const valB = b[property];
            
            if (valA < valB) return order === 'asc' ? -1 : 1;
            if (valA > valB) return order === 'asc' ? 1 : -1;
            return 0;
        });
    }
    
    /**
     * Group array of objects by property
     */
    static groupBy(array, property) {
        return array.reduce((result, item) => {
            const key = item[property];
            if (!result[key]) {
                result[key] = [];
            }
            result[key].push(item);
            return result;
        }, {});
    }
    
    /**
     * Sleep / delay
     */
    static sleep(ms) {
        return new Promise(resolve => setTimeout(resolve, ms));
    }
    
    /**
     * Get initials from name
     */
    static getInitials(name, maxInitials = 2) {
        return name.split(' ')
            .map(n => n[0])
            .slice(0, maxInitials)
            .join('')
            .toUpperCase();
    }
    
    /**
     * Truncate text
     */
    static truncate(text, maxLength, ellipsis = '...') {
        if (text.length <= maxLength) return text;
        return text.slice(0, maxLength) + ellipsis;
    }
    
    /**
     * Slugify string
     */
    static slugify(text) {
        return text
            .toLowerCase()
            .replace(/[^\w\s-]/g, '')
            .replace(/\s+/g, '-')
            .replace(/-+/g, '-')
            .trim();
    }
    
    /**
     * Capitalize first letter
     */
    static capitalize(text) {
        return text.charAt(0).toUpperCase() + text.slice(1);
    }
    
    /**
     * Format number with commas
     */
    static formatNumber(num, decimalPlaces = 0) {
        return Number(num).toLocaleString('en-US', {
            minimumFractionDigits: decimalPlaces,
            maximumFractionDigits: decimalPlaces
        });
    }
    
    /**
     * Parse query string to object
     */
    static parseQueryString(queryString) {
        const params = new URLSearchParams(queryString || window.location.search);
        const result = {};
        
        for (const [key, value] of params.entries()) {
            result[key] = value;
        }
        
        return result;
    }
    
    /**
     * Convert object to query string
     */
    static objectToQueryString(obj) {
        return Object.keys(obj)
            .filter(key => obj[key] !== null && obj[key] !== undefined)
            .map(key => `${encodeURIComponent(key)}=${encodeURIComponent(obj[key])}`)
            .join('&');
    }
}