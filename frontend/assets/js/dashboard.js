class Dashboard {
    constructor() {
        this.charts = {};
        this.mockMode = false;
        this.init();
    }

    async init() {
        if (!AuthService.checkAuth()) return;
        await this.loadDashboardData();
        this.setupEventListeners();
    }

    async loadDashboardData() {
        try {
            this.showLoading(true);
            this.mockMode = false;
            const user = AuthService.getUser();
            const branchId = this.toPositiveInt(user?.branch_id);
            const restaurantId = this.toPositiveInt(user?.restaurant_id);

            const today = new Date();
            const start = new Date();
            start.setDate(today.getDate() - 365);

            const startDate = start.toISOString().split('T')[0];
            const endDate = today.toISOString().split('T')[0];

            const [queueResp, revenueResp, rankingResp, profitResp] = await Promise.allSettled([
                API.getQueueStats({ branch_id: branchId, restaurant_id: restaurantId }),
                API.getRevenueAnalytics({ start_date: startDate, end_date: endDate, branch_id: branchId }),
                API.getBranchRanking({ start_date: startDate, end_date: endDate }),
                API.getProfitPerBranch({ start_date: startDate, end_date: endDate })
            ]);

            let queueStats = this.getSettledData(queueResp, {});
            let revenue = this.getSettledData(revenueResp, {});
            let ranking = this.getSettledData(rankingResp, []);
            let profit = this.getSettledData(profitResp, []);
            
            const selectedBranchId = branchId || (ranking.length ? ranking[0].branch_id : null);
            let busyHours = { hourly_data: [] };
            let bottlenecks = { issues: [], recommendations: [] };
            if (selectedBranchId) {
                const [busyResp, bottlenecksResp] = await Promise.allSettled([
                    API.getBusyHours({ branch_id: selectedBranchId, start_date: startDate, end_date: endDate }),
                    API.detectBottlenecks({ branch_id: selectedBranchId, days: 30 })
                ]);
                busyHours = this.getSettledData(busyResp, busyHours);
                bottlenecks = this.getSettledData(bottlenecksResp, bottlenecks);
            }

            const demoData = this.createDemoDashboardData();
            queueStats = this.mergeQueueData(queueStats, demoData.queueStats);
            revenue = this.mergeRevenueData(revenue, demoData.revenue);
            ranking = this.mergeRankingData(ranking, demoData.ranking);
            profit = this.mergeProfitData(profit, demoData.profit);
            busyHours = this.mergeBusyHoursData(busyHours, demoData.busyHours);
            bottlenecks = this.mergeBottlenecksData(bottlenecks, demoData.bottlenecks);
            this.renderDataMode();

            this.renderStats(queueStats, revenue);
            this.renderRevenueChart(revenue);
            this.renderBranchRankingChart(ranking);
            this.renderBusyHoursChart(busyHours);
            this.renderProfitChart(profit);
            this.renderBranchRankingList(ranking);
            this.renderBottlenecks(bottlenecks);
        } catch (error) {
            console.error('Dashboard load error:', error);
            this.mockMode = true;
            const demoData = this.createDemoDashboardData();
            this.renderStats(demoData.queueStats, demoData.revenue);
            this.renderRevenueChart(demoData.revenue);
            this.renderBranchRankingChart(demoData.ranking);
            this.renderBusyHoursChart(demoData.busyHours);
            this.renderProfitChart(demoData.profit);
            this.renderBranchRankingList(demoData.ranking);
            this.renderBottlenecks(demoData.bottlenecks);
            this.renderDataMode();
            this.showError(error.message || 'Failed to load dashboard data, showing demo data');
        } finally {
            this.showLoading(false);
        }
    }

    getSettledData(result, fallback) {
        if (result?.status !== 'fulfilled') {
            this.mockMode = true;
            return fallback;
        }
        return result.value?.data ?? fallback;
    }

    renderStats(queueStats, revenue) {
        this.setText('total-revenue', this.formatCurrency(revenue.total_revenue || 0));
        this.setText('total-orders', String(revenue.total_orders || 0));

        const avgOrderValue = revenue.total_orders > 0
            ? (revenue.total_revenue || 0) / revenue.total_orders
            : 0;
        this.setText('avg-order-value', this.formatCurrency(avgOrderValue));
        this.setText('total-queue', String(queueStats.total_today || 0));
    }

    renderRevenueChart(data) {
        const canvas = document.getElementById('revenue-chart');
        if (!canvas || typeof Chart === 'undefined') return;

        this.destroyChart('revenue');
        this.charts.revenue = new Chart(canvas, {
            type: 'line',
            data: {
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
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: { mode: 'index', intersect: false },
                scales: {
                    y: {
                        position: 'left',
                        ticks: { callback: (v) => `Rp ${Number(v).toLocaleString()}` }
                    },
                    y1: {
                        position: 'right',
                        grid: { drawOnChartArea: false }
                    }
                }
            }
        });
    }

    renderBranchRankingChart(ranking) {
        const canvas = document.getElementById('branch-ranking-chart');
        if (!canvas || typeof Chart === 'undefined') return;

        const top = (ranking || []).slice(0, 5);
        this.destroyChart('branchRanking');

        this.charts.branchRanking = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: top.map((b) => b.branch_name),
                datasets: [{
                    label: 'Profit',
                    data: top.map((b) => b.profit || 0),
                    backgroundColor: 'rgba(16, 185, 129, 0.75)',
                    borderColor: '#10B981',
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: {
                        ticks: { callback: (v) => `Rp ${Number(v).toLocaleString()}` }
                    }
                }
            }
        });
    }

    renderBusyHoursChart(data) {
        const canvas = document.getElementById('busy-hours-chart');
        if (!canvas || typeof Chart === 'undefined') return;

        const rows = data.hourly_data || [];
        this.destroyChart('busyHours');

        this.charts.busyHours = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: rows.map((r) => `${r.hour}:00`),
                datasets: [{
                    label: 'Orders',
                    data: rows.map((r) => r.orders || 0),
                    backgroundColor: 'rgba(59, 130, 246, 0.75)'
                }]
            },
            options: { responsive: true, maintainAspectRatio: false }
        });
    }

    renderProfitChart(data) {
        const canvas = document.getElementById('profit-chart');
        if (!canvas || typeof Chart === 'undefined') return;

        this.destroyChart('profit');
        this.charts.profit = new Chart(canvas, {
            type: 'bar',
            data: {
                labels: (data || []).map((b) => b.branch_name),
                datasets: [{
                    label: 'Profit',
                    data: (data || []).map((b) => b.profit || 0),
                    backgroundColor: (data || []).map((b) => (b.profit || 0) >= 0 ? 'rgba(16,185,129,0.75)' : 'rgba(239,68,68,0.75)')
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: {
                    y: { ticks: { callback: (v) => `Rp ${Number(v).toLocaleString()}` } }
                }
            }
        });
    }

    renderBranchRankingList(ranking) {
        const container = document.getElementById('branch-ranking-list');
        if (!container) return;

        const top = (ranking || []).slice(0, 5);
        if (top.length === 0) {
            container.innerHTML = '<p class="text-gray-500">No branch data available</p>';
            return;
        }

        container.innerHTML = top.map((b, i) => `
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

    renderBottlenecks(data) {
        const container = document.getElementById('bottlenecks-container');
        if (!container) return;

        const issues = data.issues || [];
        if (issues.length === 0) {
            container.innerHTML = '<div class="no-bottlenecks"><h4>No major bottlenecks detected</h4></div>';
            return;
        }

        container.innerHTML = issues.map((issue) => `
            <div class="bottleneck-card severity-${issue.severity || 'low'}">
                <div class="bottleneck-header"><h4>${issue.description}</h4></div>
                <div class="bottleneck-metric"><strong>Metric:</strong> ${issue.metric || '-'}</div>
            </div>
        `).join('');
    }

    destroyChart(key) {
        if (this.charts[key]) {
            this.charts[key].destroy();
            this.charts[key] = null;
        }
    }

    setupEventListeners() {
        const refreshBtn = document.getElementById('refresh-btn');
        if (refreshBtn) {
            refreshBtn.addEventListener('click', () => this.loadDashboardData());
        }
    }

    showLoading(show) {
        const overlay = document.getElementById('loading-overlay');
        if (overlay) overlay.style.display = show ? 'flex' : 'none';
    }

    showError(message) {
        console.error(message);
        if (typeof window.showNotification === 'function') {
            window.showNotification(message, 'warning');
        }
    }

    renderDataMode() {
        const el = document.getElementById('dashboard-data-mode');
        if (!el) return;
        el.textContent = this.mockMode
            ? 'Demo data shown for empty sections'
            : 'Live data';
    }

    setText(id, value) {
        const el = document.getElementById(id);
        if (el) el.textContent = value;
    }

    formatCurrency(amount) {
        return new Intl.NumberFormat('id-ID', {
            style: 'currency',
            currency: 'IDR',
            minimumFractionDigits: 0,
            maximumFractionDigits: 0
        }).format(Number(amount || 0));
    }

    hasNumber(value) {
        return Number.isFinite(Number(value)) && Number(value) > 0;
    }

    toPositiveInt(value) {
        const parsed = Number.parseInt(value, 10);
        return Number.isFinite(parsed) && parsed > 0 ? parsed : null;
    }

    hasNonEmptyArray(value) {
        return Array.isArray(value) && value.length > 0;
    }

    mergeQueueData(actual, fallback) {
        if (this.hasNumber(actual?.total_today) || this.hasNumber(actual?.total_all)) return actual;
        this.mockMode = true;
        return fallback;
    }

    mergeRevenueData(actual, fallback) {
        const hasTotals = this.hasNumber(actual?.total_revenue) || this.hasNumber(actual?.total_orders);
        const hasSeries = this.hasNonEmptyArray(actual?.dates) && this.hasNonEmptyArray(actual?.revenue);
        if (hasTotals || hasSeries) return actual;
        this.mockMode = true;
        return fallback;
    }

    mergeRankingData(actual, fallback) {
        if (this.hasNonEmptyArray(actual)) return actual;
        this.mockMode = true;
        return fallback;
    }

    mergeProfitData(actual, fallback) {
        if (this.hasNonEmptyArray(actual)) return actual;
        this.mockMode = true;
        return fallback;
    }

    mergeBusyHoursData(actual, fallback) {
        if (this.hasNonEmptyArray(actual?.hourly_data)) return actual;
        this.mockMode = true;
        return fallback;
    }

    mergeBottlenecksData(actual, fallback) {
        if (this.hasNonEmptyArray(actual?.issues)) return actual;
        this.mockMode = true;
        return fallback;
    }

    createDemoDashboardData() {
        const today = new Date();
        const dates = [];
        const revenueSeries = [];
        const orderSeries = [];
        let totalRevenue = 0;
        let totalOrders = 0;

        for (let i = 13; i >= 0; i -= 1) {
            const day = new Date(today);
            day.setDate(today.getDate() - i);
            const orders = 95 + ((13 - i) * 7) + ((i % 3) * 4);
            const revenue = orders * (52000 + ((i % 4) * 1400));
            dates.push(day.toISOString().split('T')[0]);
            orderSeries.push(orders);
            revenueSeries.push(revenue);
            totalRevenue += revenue;
            totalOrders += orders;
        }

        const ranking = [
            { branch_id: 1, branch_name: 'Central', branch_code: 'CTR', total_revenue: 39200000, total_orders: 745, profit: 10600000, profit_margin: 27.04 },
            { branch_id: 2, branch_name: 'West End', branch_code: 'WST', total_revenue: 34850000, total_orders: 682, profit: 9040000, profit_margin: 25.94 },
            { branch_id: 3, branch_name: 'North Point', branch_code: 'NRT', total_revenue: 30120000, total_orders: 598, profit: 7410000, profit_margin: 24.60 },
            { branch_id: 4, branch_name: 'South Gate', branch_code: 'STH', total_revenue: 28600000, total_orders: 552, profit: 6980000, profit_margin: 24.41 },
            { branch_id: 5, branch_name: 'East Park', branch_code: 'EST', total_revenue: 25550000, total_orders: 501, profit: 6030000, profit_margin: 23.60 }
        ];

        return {
            queueStats: {
                total_today: 123,
                waiting: 18,
                serving: 7,
                completed: 98
            },
            revenue: {
                dates,
                revenue: revenueSeries,
                orders: orderSeries,
                total_revenue: totalRevenue,
                total_orders: totalOrders
            },
            ranking,
            profit: ranking.map((b) => ({
                branch_name: b.branch_name,
                profit: b.profit
            })),
            busyHours: {
                hourly_data: [
                    { hour: 9, orders: 18 },
                    { hour: 10, orders: 24 },
                    { hour: 11, orders: 32 },
                    { hour: 12, orders: 48 },
                    { hour: 13, orders: 52 },
                    { hour: 14, orders: 44 },
                    { hour: 15, orders: 29 },
                    { hour: 16, orders: 35 },
                    { hour: 17, orders: 49 },
                    { hour: 18, orders: 58 },
                    { hour: 19, orders: 63 },
                    { hour: 20, orders: 47 }
                ]
            },
            bottlenecks: {
                issues: [
                    { severity: 'high', description: 'Peak queue at 19:00 exceeds target wait time', metric: 'Avg wait 22 mins (target: 12 mins)' },
                    { severity: 'medium', description: 'Kitchen throughput drops after 13:00', metric: 'Orders/hour down 18%' }
                ],
                recommendations: [
                    'Add one extra cashier between 18:00-20:00',
                    'Prepare pre-batched menu components before lunch rush'
                ]
            }
        };
    }
}
