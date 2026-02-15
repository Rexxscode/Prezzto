class AnalyticsDashboard {
    static charts = {};

    static async init() {
        if (!AuthService.checkAuth()) return;
        await this.loadAnalyticsData();
        this.setupEventListeners();
    }

    static async loadAnalyticsData() {
        this.showLoading(true);
        try {
            const user = AuthService.getUser();
            const branchId = user?.branch_id || null;
            const today = new Date();
            const start = new Date();
            start.setDate(today.getDate() - 365);

            const startDate = start.toISOString().split('T')[0];
            const endDate = today.toISOString().split('T')[0];

            const [revenueResp, rankingResp, profitResp] = await Promise.all([
                API.getRevenueAnalytics({ start_date: startDate, end_date: endDate, branch_id: branchId }),
                API.getBranchRanking({ start_date: startDate, end_date: endDate }),
                API.getProfitPerBranch({ start_date: startDate, end_date: endDate })
            ]);

            const revenue = revenueResp?.data || {};
            const ranking = rankingResp?.data || [];
            const profit = profitResp?.data || [];
            const selectedBranchId = branchId || (ranking.length ? ranking[0].branch_id : null);

            let busy = { hourly_data: [], top_busy_hours: [] };
            let bottlenecks = { issues: [], recommendations: [] };
            if (selectedBranchId) {
                const [busyResp, bottlenecksResp] = await Promise.all([
                    API.getBusyHours({ branch_id: selectedBranchId, start_date: startDate, end_date: endDate }),
                    API.detectBottlenecks({ branch_id: selectedBranchId, days: 30 })
                ]);
                busy = busyResp?.data || busy;
                bottlenecks = bottlenecksResp?.data || bottlenecks;
            }

            this.renderSummary(profit);
            this.renderRevenueChart(revenue);
            this.renderBranchRankingChart(ranking);
            this.renderBusyHoursChart(busy);
            this.renderProfitChart(profit);
            this.renderBranchRankingList(ranking);
            this.renderBusyHoursList(busy);
            this.renderBottlenecks(bottlenecks);
        } catch (error) {
            console.error('Analytics load error:', error);
        } finally {
            this.showLoading(false);
        }
    }

    static renderSummary(profitData) {
        const box = document.getElementById('profit-summary');
        if (!box) return;

        const totalRevenue = (profitData || []).reduce((sum, b) => sum + Number(b.revenue || 0), 0);
        const totalExpenses = (profitData || []).reduce((sum, b) => sum + Number(b.expenses || 0), 0);
        const totalProfit = (profitData || []).reduce((sum, b) => sum + Number(b.profit || 0), 0);
        const avgMargin = (profitData || []).length
            ? (profitData.reduce((sum, b) => sum + Number(b.profit_margin || 0), 0) / profitData.length)
            : 0;

        box.innerHTML = `
            <div class="summary-grid">
                <div class="summary-card"><h4>Total Revenue</h4><p class="summary-value">${this.formatCurrency(totalRevenue)}</p></div>
                <div class="summary-card"><h4>Total Expenses</h4><p class="summary-value summary-negative">${this.formatCurrency(totalExpenses)}</p></div>
                <div class="summary-card"><h4>Total Profit</h4><p class="summary-value summary-positive">${this.formatCurrency(totalProfit)}</p></div>
                <div class="summary-card"><h4>Avg Margin</h4><p class="summary-value">${avgMargin.toFixed(2)}%</p></div>
            </div>
        `;
    }

    static renderRevenueChart(data) {
        this.renderChart('revenue', 'revenue-chart', 'line', {
            labels: data.dates || [],
            datasets: [
                {
                    label: 'Revenue',
                    data: data.revenue || [],
                    borderColor: '#3B82F6',
                    backgroundColor: 'rgba(59, 130, 246, 0.12)',
                    fill: true,
                    tension: 0.35,
                    yAxisID: 'y'
                },
                {
                    label: 'Orders',
                    data: data.orders || [],
                    borderColor: '#10B981',
                    backgroundColor: 'rgba(16, 185, 129, 0.12)',
                    fill: true,
                    tension: 0.35,
                    yAxisID: 'y1'
                }
            ]
        }, {
            responsive: true,
            maintainAspectRatio: false,
            interaction: { mode: 'index', intersect: false },
            scales: {
                y: { ticks: { callback: (v) => `Rp ${Number(v).toLocaleString()}` } },
                y1: { position: 'right', grid: { drawOnChartArea: false } }
            }
        });
    }

    static renderBranchRankingChart(ranking) {
        const top = (ranking || []).slice(0, 5);
        this.renderChart('branchRanking', 'branch-ranking-chart', 'bar', {
            labels: top.map((b) => b.branch_name),
            datasets: [{
                label: 'Profit',
                data: top.map((b) => b.profit || 0),
                backgroundColor: 'rgba(16, 185, 129, 0.75)',
                borderColor: '#10B981',
                borderWidth: 1
            }]
        }, {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { ticks: { callback: (v) => `Rp ${Number(v).toLocaleString()}` } } }
        });
    }

    static renderBusyHoursChart(data) {
        const rows = data.hourly_data || [];
        this.renderChart('busyHours', 'busy-hours-chart', 'bar', {
            labels: rows.map((r) => `${r.hour}:00`),
            datasets: [{
                label: 'Orders',
                data: rows.map((r) => r.orders || 0),
                backgroundColor: 'rgba(59, 130, 246, 0.75)'
            }]
        }, { responsive: true, maintainAspectRatio: false });
    }

    static renderProfitChart(data) {
        this.renderChart('profit', 'profit-chart', 'bar', {
            labels: (data || []).map((b) => b.branch_name),
            datasets: [{
                label: 'Profit',
                data: (data || []).map((b) => b.profit || 0),
                backgroundColor: (data || []).map((b) => Number(b.profit || 0) >= 0 ? 'rgba(16,185,129,0.75)' : 'rgba(239,68,68,0.75)')
            }]
        }, {
            responsive: true,
            maintainAspectRatio: false,
            scales: { y: { ticks: { callback: (v) => `Rp ${Number(v).toLocaleString()}` } } }
        });
    }

    static renderBranchRankingList(ranking) {
        const container = document.getElementById('branch-ranking-list');
        if (!container) return;
        const list = (ranking || []).slice(0, 10);

        if (!list.length) {
            container.innerHTML = '<p class="text-gray-500">No branch data available</p>';
            return;
        }

        container.innerHTML = list.map((b, i) => `
            <div class="branch-card">
                <div class="branch-header">
                    <span class="rank-badge">#${i + 1}</span>
                    <div class="branch-info">
                        <h4>${b.branch_name}</h4>
                        <p class="branch-code">${b.branch_code || ''}</p>
                    </div>
                </div>
                <div class="branch-stats">
                    <div class="stat-item"><span class="stat-label">Revenue</span><span class="stat-value">${this.formatCurrency(b.total_revenue || 0)}</span></div>
                    <div class="stat-item"><span class="stat-label">Profit</span><span class="stat-value">${this.formatCurrency(b.profit || 0)}</span></div>
                    <div class="stat-item"><span class="stat-label">Margin</span><span class="stat-value">${Number(b.profit_margin || 0).toFixed(2)}%</span></div>
                    <div class="stat-item"><span class="stat-label">Orders</span><span class="stat-value">${b.total_orders || 0}</span></div>
                </div>
            </div>
        `).join('');
    }

    static renderBusyHoursList(data) {
        const container = document.getElementById('busy-hours-container');
        if (!container) return;

        const top = data.top_busy_hours || [];
        if (!top.length) {
            container.innerHTML = '<p class="text-gray-500">No busy hours data available</p>';
            return;
        }

        container.innerHTML = `
            <div class="busy-hours-list">
                <h4>Top Busy Hours</h4>
                <ul>
                    ${top.map((item) => `
                        <li>
                            <span class="hour-label">${item.hour}:00 - ${item.hour + 1}:00</span>
                            <span class="hour-orders">${item.orders} orders</span>
                            <span class="hour-revenue">${this.formatCurrency(item.revenue || 0)}</span>
                        </li>
                    `).join('')}
                </ul>
            </div>
        `;
    }

    static renderBottlenecks(data) {
        const container = document.getElementById('bottlenecks-container');
        if (!container) return;

        const issues = data.issues || [];
        const recs = data.recommendations || [];

        if (!issues.length) {
            container.innerHTML = '<div class="no-bottlenecks"><h4>No major bottlenecks detected</h4></div>';
            return;
        }

        container.innerHTML = `
            <div class="bottlenecks-list">
                ${issues.map((issue) => `
                    <div class="bottleneck-card severity-${issue.severity || 'low'}">
                        <div class="bottleneck-header"><h4>${issue.description}</h4></div>
                        <div class="bottleneck-metric"><strong>Metric:</strong> ${issue.metric || '-'}</div>
                    </div>
                `).join('')}
                ${recs.length ? `
                    <div class="recommendations-section">
                        <h4>Recommendations</h4>
                        <ul>${recs.map((r) => `<li>${r}</li>`).join('')}</ul>
                    </div>
                ` : ''}
            </div>
        `;
    }

    static renderChart(key, canvasId, type, data, options) {
        if (typeof Chart === 'undefined') return;
        const canvas = document.getElementById(canvasId);
        if (!canvas) return;

        if (this.charts[key]) {
            this.charts[key].destroy();
            this.charts[key] = null;
        }

        this.charts[key] = new Chart(canvas, {
            type,
            data,
            options
        });
    }

    static setupEventListeners() {
        const refresh = document.getElementById('refresh-analytics');
        if (refresh) refresh.addEventListener('click', () => this.loadAnalyticsData());
    }

    static showLoading(show) {
        const loading = document.getElementById('loading-overlay');
        if (loading) loading.style.display = show ? 'flex' : 'none';
    }

    static formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(Number(amount || 0));
    }
}
