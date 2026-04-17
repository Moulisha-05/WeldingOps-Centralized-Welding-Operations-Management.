/**
 * Centralized Welding Operations Management System
 * Main JavaScript File
 */

// DOM Ready
document.addEventListener('DOMContentLoaded', function() {
    // Initialize tooltips
    initTooltips();
    
    // Initialize popovers
    initPopovers();
    
    // Initialize DataTables if available
    initDataTables();
    
    // Initialize confirmation dialogs
    initConfirmations();
    
    // Initialize auto-refresh for notifications
    initNotificationRefresh();
    
    // Initialize form validations
    initFormValidations();
});

/**
 * Initialize Bootstrap Tooltips
 */
function initTooltips() {
    var tooltipTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="tooltip"]'));
    tooltipTriggerList.map(function(tooltipTriggerEl) {
        return new bootstrap.Tooltip(tooltipTriggerEl);
    });
}

/**
 * Initialize Bootstrap Popovers
 */
function initPopovers() {
    var popoverTriggerList = [].slice.call(document.querySelectorAll('[data-bs-toggle="popover"]'));
    popoverTriggerList.map(function(popoverTriggerEl) {
        return new bootstrap.Popover(popoverTriggerEl);
    });
}

/**
 * Initialize DataTables
 */
function initDataTables() {
    if (typeof $.fn.DataTable !== 'undefined') {
        $('.datatable').DataTable({
            responsive: true,
            pageLength: 25,
            order: [[0, 'desc']],
            language: {
                search: 'Search:',
                lengthMenu: 'Show _MENU_ entries',
                info: 'Showing _START_ to _END_ of _TOTAL_ entries',
                paginate: {
                    first: 'First',
                    last: 'Last',
                    next: 'Next',
                    previous: 'Previous'
                }
            }
        });
    }
}

/**
 * Initialize Confirmation Dialogs
 */
function initConfirmations() {
    document.querySelectorAll('[data-confirm]').forEach(function(element) {
        element.addEventListener('click', function(e) {
            var message = this.getAttribute('data-confirm');
            if (!confirm(message)) {
                e.preventDefault();
            }
        });
    });
}

/**
 * Initialize Notification Auto-Refresh
 */
function initNotificationRefresh() {
    // Refresh notification count every 60 seconds
    setInterval(function() {
        refreshNotificationCount();
    }, 60000);
}

/**
 * Refresh Notification Count
 */
function refreshNotificationCount() {
    fetch('api/notifications.php?action=unread_count')
        .then(response => response.json())
        .then(data => {
            var badge = document.querySelector('#notificationDropdown .badge');
            if (badge) {
                if (data.unread_count > 0) {
                    badge.textContent = data.unread_count;
                    badge.style.display = 'inline';
                } else {
                    badge.style.display = 'none';
                }
            }
        })
        .catch(error => console.error('Error refreshing notifications:', error));
}

/**
 * Mark Notification as Read
 */
function markNotificationRead(notificationId) {
    fetch('api/notifications.php?action=mark_read', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: 'id=' + notificationId
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            refreshNotificationCount();
        }
    })
    .catch(error => console.error('Error marking notification as read:', error));
}

/**
 * Mark All Notifications as Read
 */
function markAllNotificationsRead() {
    fetch('api/notifications.php?action=mark_all_read', {
        method: 'POST'
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            refreshNotificationCount();
            // Reload page to update notification list
            location.reload();
        }
    })
    .catch(error => console.error('Error marking all notifications as read:', error));
}

/**
 * Initialize Form Validations
 */
function initFormValidations() {
    var forms = document.querySelectorAll('.needs-validation');
    Array.prototype.slice.call(forms).forEach(function(form) {
        form.addEventListener('submit', function(event) {
            if (!form.checkValidity()) {
                event.preventDefault();
                event.stopPropagation();
            }
            form.classList.add('was-validated');
        }, false);
    });
}

/**
 * Show Toast Notification
 */
function showToast(message, type = 'info') {
    var toastContainer = document.querySelector('.toast-container');
    
    if (!toastContainer) {
        toastContainer = document.createElement('div');
        toastContainer.className = 'toast-container';
        document.body.appendChild(toastContainer);
    }
    
    var toastId = 'toast-' + Date.now();
    var bgClass = {
        'success': 'bg-success',
        'error': 'bg-danger',
        'warning': 'bg-warning',
        'info': 'bg-info'
    }[type] || 'bg-info';
    
    var iconClass = {
        'success': 'bi-check-circle',
        'error': 'bi-x-circle',
        'warning': 'bi-exclamation-triangle',
        'info': 'bi-info-circle'
    }[type] || 'bi-info-circle';
    
    var toastHtml = `
        <div id="${toastId}" class="toast align-items-center ${bgClass} text-white border-0" role="alert" aria-live="assertive" aria-atomic="true">
            <div class="d-flex">
                <div class="toast-body">
                    <i class="bi ${iconClass} me-2"></i>${message}
                </div>
                <button type="button" class="btn-close btn-close-white me-2 m-auto" data-bs-dismiss="toast" aria-label="Close"></button>
            </div>
        </div>
    `;
    
    toastContainer.insertAdjacentHTML('beforeend', toastHtml);
    
    var toastElement = document.getElementById(toastId);
    var toast = new bootstrap.Toast(toastElement, { delay: 5000 });
    toast.show();
    
    toastElement.addEventListener('hidden.bs.toast', function() {
        toastElement.remove();
    });
}

/**
 * Confirm Delete
 */
function confirmDelete(message, callback) {
    if (confirm(message || 'Are you sure you want to delete this item?')) {
        if (typeof callback === 'function') {
            callback();
        }
        return true;
    }
    return false;
}

/**
 * Format Date
 */
function formatDate(dateString, format = 'MMM DD, YYYY') {
    if (!dateString) return 'N/A';
    
    var date = new Date(dateString);
    var months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    
    var replacements = {
        'YYYY': date.getFullYear(),
        'MM': String(date.getMonth() + 1).padStart(2, '0'),
        'MMM': months[date.getMonth()],
        'DD': String(date.getDate()).padStart(2, '0'),
        'HH': String(date.getHours()).padStart(2, '0'),
        'mm': String(date.getMinutes()).padStart(2, '0')
    };
    
    return format.replace(/YYYY|MM|MMM|DD|HH|mm/g, function(match) {
        return replacements[match];
    });
}

/**
 * Format Number
 */
function formatNumber(number, decimals = 2) {
    if (number === null || number === undefined) return 'N/A';
    return parseFloat(number).toFixed(decimals);
}

/**
 * Show Loading Overlay
 */
function showLoading() {
    var overlay = document.createElement('div');
    overlay.className = 'spinner-overlay';
    overlay.innerHTML = '<div class="spinner-border text-primary" role="status"><span class="visually-hidden">Loading...</span></div>';
    overlay.id = 'loading-overlay';
    document.body.appendChild(overlay);
}

/**
 * Hide Loading Overlay
 */
function hideLoading() {
    var overlay = document.getElementById('loading-overlay');
    if (overlay) {
        overlay.remove();
    }
}

/**
 * AJAX Request Helper
 */
function ajaxRequest(url, method = 'GET', data = null, callback = null) {
    showLoading();
    
    var options = {
        method: method,
        headers: {
            'X-Requested-With': 'XMLHttpRequest'
        }
    };
    
    if (data && method === 'POST') {
        options.body = data;
    }
    
    fetch(url, options)
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (typeof callback === 'function') {
                callback(data);
            }
        })
        .catch(error => {
            hideLoading();
            console.error('AJAX Error:', error);
            showToast('An error occurred. Please try again.', 'error');
        });
}

/**
 * Toggle Sidebar (for mobile)
 */
function toggleSidebar() {
    var sidebar = document.querySelector('.sidebar');
    if (sidebar) {
        sidebar.classList.toggle('show');
    }
}

/**
 * Print Page
 */
function printPage() {
    window.print();
}

/**
 * Export Table to CSV
 */
function exportTableToCSV(tableId, filename) {
    var table = document.getElementById(tableId);
    if (!table) return;
    
    var rows = table.querySelectorAll('tr');
    var csv = [];
    
    rows.forEach(function(row) {
        var cols = row.querySelectorAll('td, th');
        var rowData = [];
        
        cols.forEach(function(col) {
            var data = col.textContent.replace(/"/g, '""').trim();
            rowData.push('"' + data + '"');
        });
        
        csv.push(rowData.join(','));
    });
    
    var csvContent = 'data:text/csv;charset=utf-8,' + csv.join('\n');
    var encodedUri = encodeURI(csvContent);
    var link = document.createElement('a');
    link.setAttribute('href', encodedUri);
    link.setAttribute('download', filename || 'export.csv');
    document.body.appendChild(link);
    link.click();
    document.body.removeChild(link);
}

/**
 * Filter Table
 */
function filterTable(tableId, searchTerm) {
    var table = document.getElementById(tableId);
    if (!table) return;
    
    var rows = table.querySelectorAll('tbody tr');
    var term = searchTerm.toLowerCase();
    
    rows.forEach(function(row) {
        var text = row.textContent.toLowerCase();
        row.style.display = text.includes(term) ? '' : 'none';
    });
}

/**
 * Sort Table
 */
function sortTable(tableId, columnIndex, ascending = true) {
    var table = document.getElementById(tableId);
    if (!table) return;
    
    var tbody = table.querySelector('tbody');
    var rows = Array.from(tbody.querySelectorAll('tr'));
    
    rows.sort(function(a, b) {
        var aVal = a.cells[columnIndex].textContent.trim();
        var bVal = b.cells[columnIndex].textContent.trim();
        
        if (!isNaN(aVal) && !isNaN(bVal)) {
            return ascending ? aVal - bVal : bVal - aVal;
        }
        
        return ascending ? aVal.localeCompare(bVal) : bVal.localeCompare(aVal);
    });
    
    rows.forEach(function(row) {
        tbody.appendChild(row);
    });
}

// Global error handler
window.onerror = function(message, source, lineno, colno, error) {
    console.error('Global Error:', message, 'at', source, 'line', lineno);
    return false;
};
