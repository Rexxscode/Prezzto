class BranchesManager {
    static branches = [];
    static editingId = null;

    static async init() {
        await this.loadBranches();
        this.setupForm();
    }

    static async loadBranches() {
        try {
            const user = AuthService.getUser();
            const resp = await API.getBranches({ restaurant_id: user.restaurant_id });
            this.branches = resp?.data || [];
            this.render();
        } catch (error) {
            this.notify(error.message || 'Failed to load branches', 'error');
        }
    }

    static render() {
        const grid = document.getElementById('branches-grid');
        if (!grid) return;

        if (!this.branches.length) {
            grid.innerHTML = '<p class="text-gray-500">No branches found.</p>';
            return;
        }

        grid.innerHTML = this.branches.map((branch) => `
            <div class="branch-card">
                <div class="branch-card-header">
                    <h3>${branch.name}</h3>
                    <span class="badge ${branch.is_active ? 'badge-success' : 'badge-secondary'}">${branch.is_active ? 'Active' : 'Inactive'}</span>
                </div>
                <p><strong>Code:</strong> ${branch.code}</p>
                <p><strong>Phone:</strong> ${branch.phone || '-'}</p>
                <p><strong>Capacity:</strong> ${branch.capacity || 0}</p>
                <p><strong>Address:</strong> ${branch.address || '-'}</p>
                <div class="action-buttons" style="margin-top:12px;">
                    <button class="btn btn-sm btn-info" onclick="BranchesManager.openEditModal(${branch.id})">Edit</button>
                    <button class="btn btn-sm btn-danger" onclick="BranchesManager.deleteBranch(${branch.id})">Delete</button>
                </div>
            </div>
        `).join('');
    }

    static setupForm() {
        const form = document.getElementById('branch-form');
        if (!form) return;

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            const user = AuthService.getUser();

            const payload = {
                restaurant_id: user.restaurant_id,
                name: document.getElementById('branch-name').value.trim(),
                code: document.getElementById('branch-code').value.trim().toUpperCase(),
                address: document.getElementById('branch-address').value.trim(),
                phone: document.getElementById('branch-phone').value.trim(),
                capacity: parseInt(document.getElementById('branch-capacity').value, 10) || 50,
                is_active: document.getElementById('branch-is-active').value === '1'
            };

            try {
                if (this.editingId) {
                    await API.updateBranch(this.editingId, payload);
                    this.notify('Branch updated successfully', 'success');
                } else {
                    await API.createBranch(payload);
                    this.notify('Branch created successfully', 'success');
                }

                this.closeModal();
                await this.loadBranches();
            } catch (error) {
                this.notify(error.message || 'Failed to save branch', 'error');
            }
        });
    }

    static openAddModal() {
        this.editingId = null;
        document.getElementById('modal-title').textContent = 'Add Branch';
        document.getElementById('branch-id').value = '';
        document.getElementById('branch-form').reset();
        document.getElementById('branch-capacity').value = '50';
        document.getElementById('branch-is-active').value = '1';
        document.getElementById('branch-modal').classList.add('show');
    }

    static openEditModal(id) {
        const branch = this.branches.find((b) => Number(b.id) === Number(id));
        if (!branch) return;

        this.editingId = branch.id;
        document.getElementById('modal-title').textContent = 'Edit Branch';
        document.getElementById('branch-id').value = branch.id;
        document.getElementById('branch-name').value = branch.name || '';
        document.getElementById('branch-code').value = branch.code || '';
        document.getElementById('branch-address').value = branch.address || '';
        document.getElementById('branch-phone').value = branch.phone || '';
        document.getElementById('branch-capacity').value = branch.capacity || 50;
        document.getElementById('branch-is-active').value = branch.is_active ? '1' : '0';
        document.getElementById('branch-modal').classList.add('show');
    }

    static closeModal() {
        document.getElementById('branch-modal').classList.remove('show');
    }

    static async deleteBranch(id) {
        if (!confirm('Delete this branch?')) return;

        try {
            await API.deleteBranch(id);
            this.notify('Branch deleted successfully', 'success');
            await this.loadBranches();
        } catch (error) {
            this.notify(error.message || 'Failed to delete branch', 'error');
        }
    }

    static notify(message, type = 'info') {
        const el = document.createElement('div');
        el.className = `notification notification-${type}`;
        el.textContent = message;
        el.style.position = 'fixed';
        el.style.top = '20px';
        el.style.right = '20px';
        el.style.padding = '12px 20px';
        el.style.borderRadius = '8px';
        el.style.color = '#fff';
        el.style.zIndex = '9999';
        el.style.boxShadow = '0 4px 12px rgba(0,0,0,0.15)';

        const colors = {
            success: '#10B981',
            error: '#EF4444',
            info: '#3B82F6',
            warning: '#F59E0B'
        };
        el.style.backgroundColor = colors[type] || colors.info;

        document.body.appendChild(el);
        setTimeout(() => {
            el.style.opacity = '0';
            el.style.transition = 'opacity .2s ease';
            setTimeout(() => el.remove(), 220);
        }, 2500);
    }
}
