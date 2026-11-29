/**
 * Business Contact Search - Main JavaScript
 * Notification/Toast System & Utilities
 */

// Notification/Toast System
class NotificationManager {
    constructor() {
        this.container = null;
        this.notifications = new Map();
        this.init();
    }

    init() {
        // Create notification container if it doesn't exist
        if (!document.querySelector('.notification-container')) {
            this.container = document.createElement('div');
            this.container.className = 'notification-container';
            document.body.appendChild(this.container);
        } else {
            this.container = document.querySelector('.notification-container');
        }
    }

    /**
     * Show a toast notification
     * @param {string} message - Main message text
     * @param {string} type - Type: 'success', 'error', 'warning', 'info'
     * @param {string} title - Optional title
     * @param {number} duration - Auto-close duration in ms (0 = no auto-close)
     * @param {object|null} detail - Optional detail object for error modals
     * @returns {string} Notification ID
     */
    show(message, type = 'info', title = '', duration = 5000, detail = null) {
        const id = `toast-${Date.now()}-${Math.random().toString(36).substr(2, 9)}`;

        // Create toast element
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.id = id;

        // Icon SVG for different types
        const icons = {
            success: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />',
            error: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l-2-2m0 0l-2-2m2 2l2-2m-2 2l-2 2m8-8a9 9 0 11-18 0 9 9 0 0118 0z" />',
            warning: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4v2m0-12a9 9 0 110 18 9 9 0 010-18z" />',
            info: '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />'
        };

        // Build detail info for errors
        let detailBtnHtml = '';
        if (type === 'error') {
            const detailData = {
                message: message,
                title: title || 'Error',
                timestamp: new Date().toISOString(),
            };
            if (detail) {
                detailData.file = detail.file || null;
                detailData.line = detail.line || null;
                detailData.trace = detail.trace || null;
            }
            const encoded = this.escapeHtml(JSON.stringify(detailData));
            detailBtnHtml = `<button class="toast-details-btn" data-detail="${encoded}">Details</button>`;
        }

        toast.innerHTML = `
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                ${icons[type] || icons.info}
            </svg>
            <div class="toast-content">
                ${title ? `<div class="toast-title">${this.escapeHtml(title)}</div>` : ''}
                <div class="toast-message">${this.escapeHtml(message)}</div>
                ${detailBtnHtml}
            </div>
            <button class="toast-close" aria-label="Close notification">
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        `;

        // Close button handler
        toast.querySelector('.toast-close').addEventListener('click', () => {
            this.remove(id);
        });

        // Details button handler
        const detailsBtn = toast.querySelector('.toast-details-btn');
        if (detailsBtn) {
            detailsBtn.addEventListener('click', () => {
                const data = JSON.parse(detailsBtn.getAttribute('data-detail'));
                this.showErrorModal(data);
            });
        }

        // Add to container
        this.container.appendChild(toast);
        this.notifications.set(id, { element: toast, timeout: null });

        // Auto-close if duration specified
        if (duration > 0) {
            const timeout = setTimeout(() => {
                this.remove(id);
            }, duration);
            this.notifications.get(id).timeout = timeout;
        }

        return id;
    }

    /**
     * Show a modal with verbose error details
     */
    showErrorModal(data) {
        // Remove existing error modal if any
        const existing = document.getElementById('error-detail-modal');
        if (existing) existing.remove();

        let bodyHtml = '';
        bodyHtml += `<div class="error-detail-row"><span class="error-detail-label">Error</span><span class="error-detail-value">${this.escapeHtml(data.message)}</span></div>`;
        bodyHtml += `<div class="error-detail-row"><span class="error-detail-label">Time</span><span class="error-detail-value">${this.escapeHtml(data.timestamp)}</span></div>`;
        if (data.file) {
            bodyHtml += `<div class="error-detail-row"><span class="error-detail-label">File</span><span class="error-detail-value">${this.escapeHtml(data.file)}</span></div>`;
        }
        if (data.line) {
            bodyHtml += `<div class="error-detail-row"><span class="error-detail-label">Line</span><span class="error-detail-value">${this.escapeHtml(String(data.line))}</span></div>`;
        }
        if (data.trace) {
            bodyHtml += `<div class="error-detail-row error-detail-trace"><span class="error-detail-label">Stack Trace</span><pre class="error-detail-pre">${this.escapeHtml(data.trace)}</pre></div>`;
        }

        const modal = document.createElement('div');
        modal.id = 'error-detail-modal';
        modal.className = 'modal-overlay active';
        modal.innerHTML = `
            <div class="modal-panel" style="max-width: 700px;">
                <div class="modal-header">
                    <h2>Error Details</h2>
                    <button class="modal-close" id="error-detail-close">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                </div>
                <div class="modal-body">${bodyHtml}</div>
            </div>
        `;

        document.body.appendChild(modal);

        const closeModal = () => modal.remove();
        modal.querySelector('#error-detail-close').addEventListener('click', closeModal);
        modal.addEventListener('click', (e) => {
            if (e.target === modal) closeModal();
        });
    }

    /**
     * Remove a notification
     */
    remove(id) {
        const notification = this.notifications.get(id);
        if (!notification) return;

        // Clear timeout if exists
        if (notification.timeout) {
            clearTimeout(notification.timeout);
        }

        // Add removal animation
        notification.element.classList.add('removing');

        // Remove after animation
        setTimeout(() => {
            notification.element.remove();
            this.notifications.delete(id);
        }, 300);
    }

    /**
     * Show success notification
     */
    success(message, title = 'Success', duration = 5000) {
        return this.show(message, 'success', title, duration);
    }

    /**
     * Show error notification
     * @param {object|null} detail - Optional detail object for error modal
     */
    error(message, title = 'Error', duration = 0, detail = null) {
        // Errors don't auto-close by default
        return this.show(message, 'error', title, duration, detail);
    }

    /**
     * Show warning notification
     */
    warning(message, title = 'Warning', duration = 5000) {
        return this.show(message, 'warning', title, duration);
    }

    /**
     * Show info notification
     */
    info(message, title = 'Info', duration = 5000) {
        return this.show(message, 'info', title, duration);
    }

    /**
     * Escape HTML to prevent XSS
     */
    escapeHtml(text) {
        if (!text) return '';
        const map = {
            '&': '&amp;',
            '<': '&lt;',
            '>': '&gt;',
            '"': '&quot;',
            "'": '&#039;'
        };
        return text.replace(/[&<>"']/g, m => map[m]);
    }
}

// Utility Functions (Legacy Support)
const UI = {
    showAlert(message, type = 'info') {
        const typeMap = { 'danger': 'error' };
        Notify.show(message, typeMap[type] || type);
    },

    showError(message) {
        Notify.error(message);
    },

    showSuccess(message) {
        Notify.success(message);
    }
};

// API Helper Functions
const API = {
    async request(endpoint, options = {}) {
        const defaultOptions = {
            method: 'GET',
            headers: {
                'Content-Type': 'application/json'
            }
        };

        try {
            // Build correct URL with base path
            let url = endpoint.startsWith('/api') ? endpoint : `/api${endpoint}`;

            const response = await fetch(url, {
                ...defaultOptions,
                ...options
            });

            const data = await response.json();

            if (!response.ok) {
                throw new Error(data.error || `API Error: ${response.status}`);
            }

            return data;
        } catch (error) {
            Notify.error(error.message || 'An error occurred');
            throw error;
        }
    },

    async get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    },

    async post(endpoint, data) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(data)
        });
    },

    async put(endpoint, data) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(data)
        });
    },

    async delete(endpoint) {
        return this.request(endpoint, { method: 'DELETE' });
    }
};

// Initialize Notification Manager
const Notify = new NotificationManager();

// Event delegation for common actions
document.addEventListener('DOMContentLoaded', function() {
    // Form submission handler
    document.querySelectorAll('form').forEach(form => {
        form.addEventListener('submit', function(e) {
            // Add your form handling logic here
            console.log('Form submitted:', this.id);
        });
    });
});

// Export for use in other scripts
window.UI = UI;
window.API = API;
window.Notify = Notify;
