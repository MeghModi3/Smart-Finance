document.addEventListener("DOMContentLoaded", () => {
    fetchDashboardData();
});

const formatCurrency = (amount) => {
    return '₹ ' + parseFloat(amount).toLocaleString('en-IN', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
};

async function fetchDashboardData() {
    try {
        const response = await fetch('api/dashboard.php');
        const result = await response.json();

        if (result.status) {
            const data = result.data;

            // 1. Update KPI Cards dynamically
            document.getElementById('kpi-balance').innerText = formatCurrency(data.kpi.total_balance);
            document.getElementById('kpi-income').innerText = formatCurrency(data.kpi.monthly_income);
            document.getElementById('kpi-expense').innerText = formatCurrency(data.kpi.monthly_expense);

            // 2. Render Expense Donut Chart
            if (data.charts.category.labels.length > 0) {
                renderCategoryChart(data.charts.category);
            } else {
                document.getElementById('chart-container').innerHTML = 
                    '<div class="text-center mt-5 text-muted"><i class="bi bi-pie-chart fs-1 text-light"></i><p class="mt-2">No expenses this month to chart.</p></div>';
            }
        }
    } catch (error) {
        console.error("Dashboard Data Fetch Error:", error);
    }
}

function renderCategoryChart(chartData) {
    const ctx = document.getElementById('expensePieChart').getContext('2d');
    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: chartData.labels,
            datasets: [{
                data: chartData.data,
                backgroundColor: chartData.colors,
                borderWidth: 0,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { position: 'right' }
            },
            cutout: '70%'
        }
    });
}