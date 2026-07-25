/**
 * Aplikasi Andon Digital - JavaScript Utilities
 * Clock, Forms, UI Interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    // ========================================================
    // Digital Clock Update (Real-time)
    // ========================================================
    function initClock() {
        const clockElements = document.querySelectorAll('#clock, #live-clock');
        
        clockElements.forEach(element => {
            if (!element) return;
            
            const updateClock = () => {
                const now = new Date();
                const hours = String(now.getHours()).padStart(2, '0');
                const minutes = String(now.getMinutes()).padStart(2, '0');
                const seconds = String(now.getSeconds()).padStart(2, '0');
                element.textContent = `${hours}:${minutes}:${seconds}`;
            };
            
            updateClock();
            setInterval(updateClock, 1000);
        });
    }
    
    // ========================================================
    // Form Validation
    // ========================================================
    function initFormValidation() {
        const forms = document.querySelectorAll('form');
        forms.forEach(form => {
            form.addEventListener('submit', function(e) {
                // Prevent double submission
                const submitBtn = form.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.disabled = true;
                    submitBtn.textContent = submitBtn.textContent + '...';
                }
            });
        });
    }
    
    // ========================================================
    // Confirm Dialogs for Dangerous Actions
    // ========================================================
    function initConfirmations() {
        const confirmButtons = document.querySelectorAll('[data-confirm]');
        confirmButtons.forEach(btn => {
            btn.addEventListener('click', function(e) {
                const message = this.getAttribute('data-confirm') || 'Yakin dengan aksi ini?';
                if (!confirm(message)) {
                    e.preventDefault();
                }
            });
        });
    }
    
    // ========================================================
    // Initialize All
    // ========================================================
    initClock();
    initFormValidation();
    initConfirmations();
    
    // Show success message and auto-dismiss after 5 seconds
    const alerts = document.querySelectorAll('.alert');
    alerts.forEach(alert => {
        setTimeout(() => {
            const bsAlert = new bootstrap.Alert(alert);
            bsAlert.close();
        }, 5000);
    });
});
