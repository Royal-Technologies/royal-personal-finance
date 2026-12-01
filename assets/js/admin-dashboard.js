jQuery(document).ready(function ($) {
    'use strict';

    if (!$('.rpf-dashboard-wrap').length) {
        return;
    }

    let cashflowChart = null;
    let qardTrendChart = null;

    function loadDashboard(startDate, endDate) {
        $.post(RPF_VARS.ajax_url, {
            action: 'rpf_get_dashboard_data',
            nonce: RPF_VARS.nonce,
            start_date: startDate || '',
            end_date: endDate || ''
        }, function (response) {
            if (!response.success) {
                return;
            }
            const f = response.data.formatted || {};
            $('#stat-liquid-balance').text(f.liquid_balance || '0.00');
            $('#stat-period-income').text(f.period_income || '0.00');
            $('#stat-period-expense').text(f.period_expense || '0.00');
            $('#stat-receivable').text(f.receivable || '0.00');
            $('#stat-payable').text(f.payable || '0.00');
            $('#stat-overdue').text(f.overdue_amount || '0.00');
            $('#stat-assets').text(f.total_assets || '0.00');
            $('#stat-investments').text(f.total_investments || '0.00');
            $('#stat-net-worth').text(f.net_worth || '0.00');
            $('#stat-estimated-zakat').text(f.estimated_zakat || '0.00');

            renderCashflowChart(response.data.cashflow_trend || []);
            renderQardTrendChart(response.data.qard_trend || []);
        });
    }

    function renderCashflowChart(rows) {
        const ctx = document.getElementById('rpf-cashflow-chart');
        if (!ctx || typeof Chart === 'undefined') {
            return;
        }
        if (cashflowChart) {
            cashflowChart.destroy();
        }
        cashflowChart = new Chart(ctx.getContext('2d'), {
            type: 'bar',
            data: {
                labels: rows.map(r => r.month),
                datasets: [
                    {
                        label: 'Income',
                        data: rows.map(r => parseFloat(r.income || 0)),
                        backgroundColor: 'rgba(16, 185, 129, 0.78)',
                        borderRadius: 6
                    },
                    {
                        label: 'Expense',
                        data: rows.map(r => parseFloat(r.expense || 0)),
                        backgroundColor: 'rgba(239, 68, 68, 0.78)',
                        borderRadius: 6
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    function renderQardTrendChart(rows) {
        const ctx = document.getElementById('rpf-qard-trend-chart');
        if (!ctx || typeof Chart === 'undefined') {
            return;
        }
        if (qardTrendChart) {
            qardTrendChart.destroy();
        }
        qardTrendChart = new Chart(ctx.getContext('2d'), {
            type: 'line',
            data: {
                labels: rows.map(r => r.month),
                datasets: [
                    {
                        label: RPF_VARS.labels.qard_given || 'Given',
                        data: rows.map(r => parseFloat(r.given || 0)),
                        borderColor: '#2563eb',
                        backgroundColor: 'rgba(37, 99, 235, 0.12)',
                        fill: true,
                        tension: 0.35
                    },
                    {
                        label: RPF_VARS.labels.qard_taken || 'Taken',
                        data: rows.map(r => parseFloat(r.taken || 0)),
                        borderColor: '#7c3aed',
                        backgroundColor: 'rgba(124, 58, 237, 0.12)',
                        fill: true,
                        tension: 0.35
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                scales: { y: { beginAtZero: true } }
            }
        });
    }

    if ($('#rpf-dashboard-date-filter').length && typeof $.fn.daterangepicker === 'function' && typeof moment !== 'undefined') {
        const start = moment().startOf('year');
        const end = moment();

        function applyRange(s, e) {
            $('#rpf-dashboard-date-filter .rpf-date-range-text').text(s.format('MMM D, YYYY') + ' - ' + e.format('MMM D, YYYY'));
            loadDashboard(s.format('YYYY-MM-DD'), e.format('YYYY-MM-DD'));
        }

        $('#rpf-dashboard-date-filter').daterangepicker({
            startDate: start,
            endDate: end,
            ranges: {
                'Today': [moment(), moment()],
                'Last 30 Days': [moment().subtract(29, 'days'), moment()],
                'This Month': [moment().startOf('month'), moment().endOf('month')],
                'Last Month': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
                'This Year': [moment().startOf('year'), moment().endOf('year')],
                'All Time': [moment('2000-01-01'), moment().endOf('year')]
            }
        }, applyRange);

        applyRange(start, end);
    } else {
        loadDashboard('', '');
    }
});
