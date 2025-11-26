// Transfer Monitoring Widget for Console Dashboard
class TransferMonitor {
    constructor() {
        this.updateInterval = 30000; // 30 seconds
        this.isRunning = false;
        this.init();
    }
    
    init() {
        this.createWidget();
        this.startMonitoring();
    }
    
    createWidget() {
        // Add transfer monitoring widget to dashboard
        const widget = `
            <div class="col-md-6 mb-4">
                <div class="card shadow-sm border-warning">
                    <div class="card-header bg-warning text-dark">
                        <h6 class="mb-0">
                            <i class="fas fa-clock me-2"></i>Pending Transfer Approvals
                            <span class="badge bg-dark ms-2" id="pending-count">0</span>
                        </h6>
                    </div>
                    <div class="card-body" id="pending-transfers-body">
                        <div class="text-center text-muted">
                            <i class="fas fa-spinner fa-spin"></i> Loading...
                        </div>
                    </div>
                    <div class="card-footer">
                        <a href="transfer_tokens.php" class="btn btn-sm btn-warning">
                            <i class="fas fa-eye me-1"></i>View All
                        </a>
                        <button class="btn btn-sm btn-outline-secondary ms-2" onclick="transferMonitor.refresh()">
                            <i class="fas fa-refresh me-1"></i>Refresh
                        </button>
                    </div>
                </div>
            </div>
        `;
        
        // Insert widget into dashboard if stats grid exists
        const statsGrid = document.querySelector('.stats-grid .row');
        if (statsGrid) {
            statsGrid.insertAdjacentHTML('beforeend', widget);
        }
    }
    
    async fetchPendingTransfers() {
        try {
            const response = await fetch('get_pending_approvals.php');
            const data = await response.json();
            
            if (data.success) {
                this.updateWidget(data);
            } else {
                console.error('Failed to fetch pending transfers:', data.error);
            }
        } catch (error) {
            console.error('Error fetching pending transfers:', error);
        }
    }
    
    updateWidget(data) {
        const countBadge = document.getElementById('pending-count');
        const body = document.getElementById('pending-transfers-body');
        
        if (!countBadge || !body) return;
        
        countBadge.textContent = data.pending_count;
        
        if (data.pending_count === 0) {
            body.innerHTML = `
                <div class="text-center text-muted py-3">
                    <i class="fas fa-check-circle fs-4 mb-2"></i>
                    <p class="mb-0">No pending approvals</p>
                </div>
            `;
        } else {
            const transfersHtml = data.transfers.slice(0, 3).map(transfer => `
                <div class="d-flex justify-content-between align-items-center mb-2 p-2 bg-light rounded">
                    <div>
                        <div class="fw-bold">${this.escapeHtml(transfer.full_name)}</div>
                        <small class="text-muted">€${parseFloat(transfer.amount).toLocaleString()} • ${transfer.time_ago}</small>
                    </div>
                    <span class="badge bg-${this.getRiskColor(transfer.risk_level)}">${transfer.risk_level}</span>
                </div>
            `).join('');
            
            body.innerHTML = transfersHtml;
        }
        
        // Update page title with pending count
        if (data.pending_count > 0) {
            document.title = `(${data.pending_count}) EurosBanks Console`;
        } else {
            document.title = 'EurosBanks Console';
        }
    }
    
    getRiskColor(riskLevel) {
        const colors = {
            'high': 'danger',
            'medium': 'warning', 
            'low': 'success'
        };
        return colors[riskLevel] || 'secondary';
    }
    
    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    startMonitoring() {
        if (this.isRunning) return;
        
        this.isRunning = true;
        this.fetchPendingTransfers(); // Initial load
        
        this.intervalId = setInterval(() => {
            this.fetchPendingTransfers();
        }, this.updateInterval);
    }
    
    stopMonitoring() {
        this.isRunning = false;
        if (this.intervalId) {
            clearInterval(this.intervalId);
        }
    }
    
    refresh() {
        this.fetchPendingTransfers();
    }
}

// Initialize transfer monitor when DOM is loaded
document.addEventListener('DOMContentLoaded', function() {
    // Only initialize on dashboard page
    if (document.getElementById('dashboard-section')) {
        window.transferMonitor = new TransferMonitor();
    }
});