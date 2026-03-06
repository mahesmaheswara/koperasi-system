// ===============================
// GLOBAL CHART STORAGE
// ===============================
window.dashboardCharts = {};

// ===============================
// SAFE FETCH JSON
// ===============================
function fetchJSON(url) {
    return fetch(url)
        .then(res => {
            if (!res.ok) {
                throw new Error("HTTP error " + res.status);
            }
            return res.json();
        });
}

// ===============================
// DESTROY OLD CHART
// ===============================
function destroyChart(chartId) {
    if (window.dashboardCharts[chartId]) {
        window.dashboardCharts[chartId].destroy();
        delete window.dashboardCharts[chartId];
    }
}

// ===============================
// LOAD MONTHLY LOANS
// ===============================
window.loadMonthlyLoans = function () {

    fetchJSON('/admin/dashboard/monthly-loans')
        .then(data => {

            const labels = data.map(item => 'Bulan ' + item.month);
            const totals = data.map(item => item.total);

            destroyChart('monthlyLoansChart');

            window.dashboardCharts['monthlyLoansChart'] =
                new Chart(document.getElementById('monthlyLoansChart'), {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Total Pinjaman',
                            data: totals,
                            tension: 0.3,
                            fill: false
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
        })
        .catch(err => console.error('Monthly Loans Error:', err));
};

// ===============================
// LOAD MONTHLY SAVINGS
// ===============================
window.loadMonthlySavings = function () {

    fetchJSON('/admin/dashboard/monthly-savings')
        .then(data => {

            const labels = data.map(item => 'Bulan ' + item.month);
            const totals = data.map(item => item.total);

            destroyChart('monthlySavingsChart');

            window.dashboardCharts['monthlySavingsChart'] =
                new Chart(document.getElementById('monthlySavingsChart'), {
                    type: 'line',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Total Simpanan',
                            data: totals,
                            tension: 0.3,
                            fill: false
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
        })
        .catch(err => console.error('Monthly Savings Error:', err));
};

// ===============================
// GENERIC PIE CHART
// ===============================
window.loadPieChart = function (endpoint, chartId) {

    fetchJSON(endpoint)
        .then(data => {

            const labels = data.map(item => item.label);
            const values = data.map(item => item.value);

            destroyChart(chartId);

            window.dashboardCharts[chartId] =
                new Chart(document.getElementById(chartId), {
                    type: 'pie',
                    data: {
                        labels: labels,
                        datasets: [{
                            data: values
                        }]
                    },
                    options: {
                        responsive: true,
                        maintainAspectRatio: false
                    }
                });
        })
        .catch(err => console.error('Pie Chart Error:', err));
};

// ===============================
// DROPDOWN SWITCHER
// ===============================
window.changeChartType = function (type, chartId) {

    let endpoint = '';

    switch (type) {

        case 'loan-status':
            endpoint = '/admin/dashboard/loan-status-chart';
            break;

        case 'income-distribution':
            endpoint = '/admin/dashboard/income-distribution';
            break;
    }

    if (endpoint) {
        loadPieChart(endpoint, chartId);
    }
};

// ===============================
// AUTO INIT
// ===============================
document.addEventListener("DOMContentLoaded", function () {

    if (document.getElementById('monthlyLoansChart')) {
        loadMonthlyLoans();
    }

    if (document.getElementById('monthlySavingsChart')) {
        loadMonthlySavings();
    }

    // Auto load first pie chart (default)
    if (document.getElementById('loanStatusChart')) {
        loadPieChart('/admin/dashboard/loan-status-chart', 'loanStatusChart');
    }
});