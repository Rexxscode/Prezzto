class QueueManager {
    static queues = [];
    static currentPage = 1;
    static totalPages = 1;
    static filters = {
        status: 'all',
        date: new Date().toISOString().split('T')[0]
    };
    
    static init() {
        this.loadQueues();
        this.setupFormListeners();
    }
    
    static async loadQueues() {
        try {
            const statusFilter = document.getElementById('status-filter');
            if (statusFilter) {
                this.filters.status = statusFilter.value || 'all';
            }

            const user = AuthService.getUser();
            const branchId = user.branch_id;
            
            const response = await API.getQueues({
                branch_id: branchId,
                status: this.filters.status,
                page: this.currentPage,
                per_page: 20
            });
            
            if (response.status === 'success') {
                this.queues = response.data.data;
                this.totalPages = response.data.pagination.total_pages;
                
                this.renderQueueTable();
                this.renderPagination();
                this.loadQueueStats();
            }
            
        } catch (error) {
            console.error('Error loading queues:', error);
            this.showError('Failed to load queue data');
        }
    }
    
    static renderQueueTable() {
        const tbody = document.getElementById('queue-table-body');
        if (!tbody) return;
        
        if (this.queues.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="7" class="text-center py-8">
                        <p class="text-gray-500">No queues found</p>
                    </td>
                </tr>
            `;
            return;
        }
        
        let html = '';
        this.queues.forEach(queue => {
            const statusBadge = this.getStatusBadge(queue.status);
            const waitTime = this.calculateWaitTime(queue.created_at);
            
            html += `
                <tr>
                    <td class="font-bold">${queue.queue_number}</td>
                    <td>
                        <div>
                            <p class="font-medium">${queue.customer_name || 'Walk-in'}</p>
                            ${queue.customer_phone ? `<p class="text-sm text-gray-600">${queue.customer_phone}</p>` : ''}
                        </div>
                    </td>
                    <td>
                        <span class="badge badge-info">${queue.party_size}</span>
                    </td>
                    <td>${statusBadge}</td>
                    <td>${waitTime} min</td>
                    <td>${queue.estimated_wait_time || 0} min</td>
                    <td>
                        <div class="action-buttons">
                            ${this.renderActionButtons(queue)}
                        </div>
                    </td>
                </tr>
            `;
        });
        
        tbody.innerHTML = html;
    }
    
    static renderActionButtons(queue) {
        const user = AuthService.getUser();
        let buttons = '';
        
        if (queue.status === 'waiting') {
            buttons += `
                <button class="btn btn-sm btn-success" onclick="QueueManager.updateStatus(${queue.id}, 'seated')">
                    Seat
                </button>
            `;
        }
        
        if (['waiting', 'seated'].includes(queue.status)) {
            buttons += `
                <button class="btn btn-sm btn-primary" onclick="QueueManager.updateStatus(${queue.id}, 'served')">
                    Serve
                </button>
            `;
        }
        
        buttons += `
            <button class="btn btn-sm btn-info" onclick="QueueManager.viewDetails(${queue.id})">
                View
            </button>
            <button class="btn btn-sm btn-warning" onclick="QueueManager.openStatusModal(${queue.id})">
                Update
            </button>
        `;
        
        if (['manager', 'admin'].includes(user.role)) {
            buttons += `
                <button class="btn btn-sm btn-danger" onclick="QueueManager.deleteQueue(${queue.id})">
                    Delete
                </button>
            `;
        }
        
        return buttons;
    }
    
    static getStatusBadge(status) {
        const badges = {
            'waiting': '<span class="badge badge-warning">Waiting</span>',
            'seated': '<span class="badge badge-info">Seated</span>',
            'served': '<span class="badge badge-success">Served</span>',
            'cancelled': '<span class="badge badge-danger">Cancelled</span>',
            'no-show': '<span class="badge badge-secondary">No Show</span>'
        };
        
        return badges[status] || '<span class="badge badge-secondary">Unknown</span>';
    }
    
    static calculateWaitTime(createdAt) {
        const now = new Date();
        const created = new Date(createdAt);
        const diffMinutes = Math.floor((now - created) / 60000);
        return diffMinutes;
    }
    
    static async loadQueueStats() {
        try {
            const user = AuthService.getUser();
            const response = await API.getQueueStats({ branch_id: user.branch_id });
            
            if (response.status === 'success') {
                const stats = response.data;
                
                const totalDisplay = (stats.total_today && stats.total_today > 0) ? stats.total_today : (stats.total_all || 0);
                document.getElementById('stat-total-today').textContent = totalDisplay;
                document.getElementById('stat-waiting').textContent = stats.waiting || 0;
                document.getElementById('stat-avg-wait').textContent = `${stats.avg_wait_time || 0} min`;
                document.getElementById('stat-completed').textContent = stats.completed_today || 0;
            }
            
        } catch (error) {
            console.error('Error loading stats:', error);
        }
    }
    
    static openAddModal() {
        document.getElementById('add-queue-modal').classList.add('show');
        document.getElementById('add-queue-form').reset();
    }
    
    static closeAddModal() {
        document.getElementById('add-queue-modal').classList.remove('show');
    }
    
    static setupFormListeners() {
        // Add queue form
        const addForm = document.getElementById('add-queue-form');
        if (addForm) {
            addForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const formData = new FormData(addForm);
                const data = Object.fromEntries(formData.entries());
                
                try {
                    const user = AuthService.getUser();
                    data.branch_id = user.branch_id;
                    
                    const response = await API.addToQueue(data);
                    
                    if (response.status === 'success') {
                        this.closeAddModal();
                        this.loadQueues();
                        this.showNotification('Queue added successfully!', 'success');
                    }
                } catch (error) {
                    this.showError('Failed to add queue: ' + error.message);
                }
            });
        }
        
        // Status update form
        const statusForm = document.getElementById('status-form');
        if (statusForm) {
            statusForm.addEventListener('submit', async (e) => {
                e.preventDefault();
                
                const formData = new FormData(statusForm);
                const data = Object.fromEntries(formData.entries());
                
                try {
                    const response = await API.updateQueueStatus(data.queue_id, data.status, data.seat_number);
                    
                    if (response.status === 'success') {
                        this.closeStatusModal();
                        this.loadQueues();
                        this.showNotification('Status updated successfully!', 'success');
                    }
                } catch (error) {
                    this.showError('Failed to update status: ' + error.message);
                }
            });
        }
        
        // Status change listener for seat number field
        const statusSelect = statusForm?.querySelector('select[name="status"]');
        const seatNumberGroup = document.getElementById('seat-number-group');
        
        if (statusSelect && seatNumberGroup) {
            statusSelect.addEventListener('change', (e) => {
                seatNumberGroup.style.display = e.target.value === 'seated' ? 'block' : 'none';
            });
        }
    }
    
    static openStatusModal(queueId) {
        const queue = this.queues.find(q => q.id == queueId);
        if (!queue) return;
        
        const form = document.getElementById('status-form');
        form.querySelector('input[name="queue_id"]').value = queueId;
        form.querySelector('select[name="status"]').value = queue.status;
        
        const seatNumberGroup = document.getElementById('seat-number-group');
        seatNumberGroup.style.display = queue.status === 'seated' ? 'block' : 'none';
        
        if (queue.seat_number) {
            form.querySelector('input[name="seat_number"]').value = queue.seat_number;
        }
        
        document.getElementById('status-modal').classList.add('show');
    }
    
    static closeStatusModal() {
        document.getElementById('status-modal').classList.remove('show');
    }
    
    static async updateStatus(queueId, status, seatNumber = null) {
        try {
            const response = await API.updateQueueStatus(queueId, status, seatNumber);
            
            if (response.status === 'success') {
                this.loadQueues();
                this.showNotification('Status updated successfully!', 'success');
            }
        } catch (error) {
            this.showError('Failed to update status: ' + error.message);
        }
    }
    
    static async deleteQueue(queueId) {
        if (!confirm('Are you sure you want to delete this queue?')) {
            return;
        }
        
        try {
            const response = await API.deleteQueue(queueId);
            
            if (response.status === 'success') {
                this.loadQueues();
                this.showNotification('Queue deleted successfully!', 'success');
            }
        } catch (error) {
            this.showError('Failed to delete queue: ' + error.message);
        }
    }
    
    static viewDetails(queueId) {
        const queue = this.queues.find(q => q.id == queueId);
        if (!queue) return;
        
        alert(`
Queue Details:
Number: ${queue.queue_number}
Customer: ${queue.customer_name || 'N/A'}
Phone: ${queue.customer_phone || 'N/A'}
Party Size: ${queue.party_size}
Status: ${queue.status}
Wait Time: ${queue.actual_wait_time || 0} min
Estimated: ${queue.estimated_wait_time || 0} min
Seat: ${queue.seat_number || 'N/A'}
Notes: ${queue.notes || 'N/A'}
        `);
    }
    
    static renderPagination() {
        const container = document.getElementById('pagination');
        if (!container) return;
        
        if (this.totalPages <= 1) {
            container.innerHTML = '';
            return;
        }
        
        let html = '<div class="pagination-controls">';
        
        // Previous button
        html += `
            <button class="btn btn-sm ${this.currentPage === 1 ? 'disabled' : ''}" 
                    onclick="QueueManager.changePage(${this.currentPage - 1})"
                    ${this.currentPage === 1 ? 'disabled' : ''}>
                Previous
            </button>
        `;
        
        // Page numbers
        for (let i = 1; i <= this.totalPages; i++) {
            if (i === 1 || i === this.totalPages || 
                (i >= this.currentPage - 2 && i <= this.currentPage + 2)) {
                html += `
                    <button class="btn btn-sm ${i === this.currentPage ? 'active' : ''}" 
                            onclick="QueueManager.changePage(${i})">
                        ${i}
                    </button>
                `;
            } else if (i === this.currentPage - 3 || i === this.currentPage + 3) {
                html += '<span class="pagination-ellipsis">...</span>';
            }
        }
        
        // Next button
        html += `
            <button class="btn btn-sm ${this.currentPage === this.totalPages ? 'disabled' : ''}" 
                    onclick="QueueManager.changePage(${this.currentPage + 1})"
                    ${this.currentPage === this.totalPages ? 'disabled' : ''}>
                Next
            </button>
        `;
        
        html += '</div>';
        container.innerHTML = html;
    }
    
    static changePage(page) {
        if (page < 1 || page > this.totalPages) return;
        
        this.currentPage = page;
        this.loadQueues();
    }
    
    static refresh() {
        this.currentPage = 1;
        this.loadQueues();
    }
    
    static showError(message) {
        this.showNotification(message, 'error');
    }
    
    static showNotification(message, type = 'info') {
        // Create notification element
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.textContent = message;
        notification.style.position = 'fixed';
        notification.style.top = '20px';
        notification.style.right = '20px';
        notification.style.padding = '12px 24px';
        notification.style.borderRadius = '8px';
        notification.style.color = 'white';
        notification.style.zIndex = '9999';
        notification.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';
        
        // Set background color based on type
        const colors = {
            success: '#10B981',
            error: '#EF4444',
            info: '#3B82F6',
            warning: '#F59E0B'
        };
        
        notification.style.backgroundColor = colors[type] || colors.info;
        
        // Add to body
        document.body.appendChild(notification);
        
        // Auto remove after 3 seconds
        setTimeout(() => {
            notification.style.opacity = '0';
            notification.style.transition = 'opacity 0.3s';
            setTimeout(() => {
                document.body.removeChild(notification);
            }, 300);
        }, 3000);
    }
}
