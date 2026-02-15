class ChartManager {
    static initRevenueChart(canvasId, data) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return null;
        
        if (this.revenueChart) {
            this.revenueChart.destroy();
        }
        
        this.revenueChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: data.dates,
                datasets: [
                    {
                        label: 'Revenue',
                        data: data.revenue,
                        borderColor: CHART_CONFIG.colors.primary,
                        backgroundColor: 'rgba(59, 130, 246, 0.1)',
                        tension: 0.4,
                        fill: true
                    },
                    {
                        label: 'Orders',
                        data: data.orders,
                        borderColor: CHART_CONFIG.colors.secondary,
                        backgroundColor: 'rgba(16, 185, 129, 0.1)',
                        tension: 0.4,
                        fill: true,
                        yAxisID: 'y1'
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false
                },
                stacked: false,
                scales: {
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Revenue (IDR)'
                        },
                        ticks: {
                            callback: function(value) {
                                return 'Rp ' + value.toLocaleString();
                            }
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Orders'
                        },
                        grid: {
                            drawOnChartArea: false
                        }
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                if (context.dataset.label === 'Revenue') {
                                    return 'Revenue: Rp ' + context.parsed.y.toLocaleString();
                                }
                                return context.dataset.label + ': ' + context.parsed.y;
                            }
                        }
                    }
                }
            }
        });
        
        return this.revenueChart;
    }
    
    static initPieChart(canvasId, labels, data, colors = []) {
        const ctx = document.getElementById(canvasId);
        if (!ctx) return null;
        
        if (this.pieChart) {
            this.pieChart.destroy();
        }
        
        // Generate colors if not provided
        if (colors.length === 0) {
            colors = this.generateColors(data.length);
        }
        
        this.pieChart = new Chart(ctx, {
            type: 'pie',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors,
                    borderWidth: 1
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom'
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const label = context.label || '';
                                const value = context.parsed || 0;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = Math.round((value / total) * 100);
                                
                                return `${label}: ${value} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
        
        return this.pieChart;
    }
    
    static generateColors(count) {
        const colors = [
            CHART_CONFIG.colors.primary,
            CHART_CONFIG.colors.secondary,
            CHART_CONFIG.colors.success,
            CHART_CONFIG.colors.warning,
            CHART_CONFIG.colors.danger,
            CHART_CONFIG.colors.info
        ];
        
        if (count <= colors.length) {
            return colors.slice(0, count);
        }
        
        // Generate additional colors if needed
        const additionalColors = [];
        for (let i = colors.length; i < count; i++) {
            additionalColors.push(this.getRandomColor());
        }
        
        return [...colors, ...additionalColors];
    }
    
    static getRandomColor() {
        const letters = '0123456789ABCDEF';
        let color = '#';
        for (let i = 0; i < 6; i++) {
            color += letters[Math.floor(Math.random() * 16)];
        }
        return color;
    }
    
    static destroyAll() {
        if (this.revenueChart) this.revenueChart.destroy();
        if (this.pieChart) this.pieChart.destroy();
        if (this.barChart) this.barChart.destroy();
    }
}