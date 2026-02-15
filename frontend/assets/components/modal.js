class Modal {
    constructor(elementId) {
        this.element = document.getElementById(elementId);
        this.closeButtons = this.element?.querySelectorAll('[data-dismiss="modal"]');
        
        if (this.closeButtons) {
            this.closeButtons.forEach(button => {
                button.addEventListener('click', () => this.hide());
            });
        }
        
        // Close when clicking outside modal content
        if (this.element) {
            this.element.addEventListener('click', (e) => {
                if (e.target === this.element) {
                    this.hide();
                }
            });
        }
    }
    
    show() {
        if (this.element) {
            this.element.classList.add('show');
            this.element.style.display = 'flex';
            
            // Prevent body scrolling
            document.body.style.overflow = 'hidden';
            
            // Trigger shown event
            this.element.dispatchEvent(new Event('shown.bs.modal'));
        }
    }
    
    hide() {
        if (this.element) {
            this.element.classList.remove('show');
            
            // Allow body scrolling after animation
            setTimeout(() => {
                this.element.style.display = 'none';
                document.body.style.overflow = 'auto';
            }, 300);
            
            // Trigger hidden event
            this.element.dispatchEvent(new Event('hidden.bs.modal'));
        }
    }
    
    toggle() {
        if (this.element && this.element.classList.contains('show')) {
            this.hide();
        } else {
            this.show();
        }
    }
    
    static show(elementId) {
        const modal = new Modal(elementId);
        modal.show();
        return modal;
    }
    
    static hide(elementId) {
        const element = document.getElementById(elementId);
        if (element) {
            element.classList.remove('show');
            setTimeout(() => {
                element.style.display = 'none';
                document.body.style.overflow = 'auto';
            }, 300);
        }
    }
    
    static create(options = {}) {
        const {
            id = 'modal-' + Date.now(),
            title = '',
            body = '',
            footer = '',
            size = 'md', // sm, md, lg, xl
            centered = true,
            scrollable = false
        } = options;
        
        const modalHtml = `
            <div id="${id}" class="modal">
                <div class="modal-dialog modal-${size} ${centered ? 'modal-centered' : ''} ${scrollable ? 'modal-scrollable' : ''}">
                    <div class="modal-content">
                        <div class="modal-header">
                            <h5 class="modal-title">${title}</h5>
                            <button type="button" class="close-btn" data-dismiss="modal">&times;</button>
                        </div>
                        <div class="modal-body">
                            ${body}
                        </div>
                        ${footer ? `
                            <div class="modal-footer">
                                ${footer}
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
        
        // Add to body
        document.body.insertAdjacentHTML('beforeend', modalHtml);
        
        // Initialize and show
        const modal = new Modal(id);
        modal.show();
        
        return modal;
    }
    
    static alert(message, title = 'Alert') {
        return this.create({
            title: title,
            body: `<p>${message}</p>`,
            footer: `
                <button type="button" class="btn btn-primary" data-dismiss="modal">OK</button>
            `,
            centered: true
        });
    }
    
    static confirm(message, title = 'Confirm', onConfirm = () => {}) {
        const modal = this.create({
            title: title,
            body: `<p>${message}</p>`,
            footer: `
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="confirm-btn">Confirm</button>
            `,
            centered: true
        });
        
        // Set up confirm button
        const confirmBtn = document.getElementById('confirm-btn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                onConfirm();
                modal.hide();
            });
        }
        
        return modal;
    }
    
    static prompt(message, title = 'Input', defaultValue = '', onConfirm = () => {}) {
        const inputId = 'prompt-input-' + Date.now();
        const modal = this.create({
            title: title,
            body: `
                <p>${message}</p>
                <input type="text" id="${inputId}" class="form-control" value="${defaultValue}" />
            `,
            footer: `
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="prompt-confirm-btn">OK</button>
            `,
            centered: true
        });
        
        // Set up confirm button
        const confirmBtn = document.getElementById('prompt-confirm-btn');
        if (confirmBtn) {
            confirmBtn.addEventListener('click', () => {
                const inputValue = document.getElementById(inputId).value;
                onConfirm(inputValue);
                modal.hide();
            });
        }
        
        // Focus input
        setTimeout(() => {
            document.getElementById(inputId)?.focus();
        }, 100);
        
        return modal;
    }
}

// Auto-initialize modals with data-toggle attribute
document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-toggle="modal"]').forEach(trigger => {
        const target = trigger.getAttribute('data-target');
        if (target) {
            trigger.addEventListener('click', (e) => {
                e.preventDefault();
                Modal.show(target.replace('#', ''));
            });
        }
    });
});