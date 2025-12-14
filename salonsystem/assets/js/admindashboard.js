document.addEventListener("DOMContentLoaded", () => {

    // ------------------ Revenue Chart ------------------
    const revenueCtx = document.getElementById("revenueChart").getContext("2d");
    const revenueData = JSON.parse(document.getElementById("revenueData").textContent);
    new Chart(revenueCtx, {
        type: 'line',
        data: {
            labels: revenueData.map(d => d.label),
            datasets: [{
                label: 'Revenue (₱)',
                data: revenueData.map(d => d.amount),
                borderColor: 'rgba(255,78,151,1)',
                backgroundColor: 'rgba(255,78,151,0.2)',
                tension: 0.3,
                fill: true,
                pointRadius: 5
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: {
                x: { title: { display: true, text: 'Date' } },
                y: { title: { display: true, text: 'Revenue (₱)' }, beginAtZero: true }
            }
        }
    });

    // ------------------ Service Popularity Chart ------------------
    const serviceCtx = document.getElementById("serviceChart").getContext("2d");
    const serviceData = JSON.parse(document.getElementById("serviceData").textContent);
    new Chart(serviceCtx, {
        type: 'bar',
        data: {
            labels: serviceData.map(d => d.service_name),
            datasets: [{
                label: 'Bookings',
                data: serviceData.map(d => d.bookings),
                backgroundColor: 'rgba(255,78,151,0.7)'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // ------------------ Staff Performance Chart ------------------
    const staffCtx = document.getElementById("staffChart").getContext("2d");
    const staffData = JSON.parse(document.getElementById("staffData").textContent);
    new Chart(staffCtx, {
        type: 'bar',
        data: {
            labels: staffData.map(d => d.first_name + ' ' + d.last_name),
            datasets: [{
                label: 'Completed Appointments',
                data: staffData.map(d => d.completed_appointments),
                backgroundColor: 'rgba(54,162,235,0.7)'
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true } }
        }
    });

    // ------------------ Sales Report Chart ------------------
    const salesCtx = document.getElementById("salesChart").getContext("2d");
    const salesDataDaily = JSON.parse(document.getElementById("salesDataDaily").textContent);
    const salesDataMonthly = JSON.parse(document.getElementById("salesDataMonthly").textContent);
    const salesDataYearly = JSON.parse(document.getElementById("salesDataYearly").textContent);

    let currentSalesChart = new Chart(salesCtx, {
        type: 'line',
        data: {
            labels: salesDataDaily.map(d => d.day ? new Date(d.day).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }) : d.month),
            datasets: [{
                label: 'Sales (₱)',
                data: salesDataDaily.map(d => d.amount),
                borderColor: 'rgba(75,192,192,1)',
                backgroundColor: 'rgba(75,192,192,0.2)',
                tension: 0.3,
                fill: true,
                pointRadius: 4
            }]
        },
        options: {
            responsive: true,
            plugins: { legend: { display: false } },
            scales: { y: { beginAtZero: true }, x: { title: { display: true, text: 'Period' } } }
        }
    });

    // Sales report toggle buttons
    const salesButtons = document.querySelectorAll(".sales-toggle");
    salesButtons.forEach(button => {
        button.addEventListener("click", () => {
            let dataSet = [];
            let labels = [];
            if (button.dataset.period === "daily") {
                dataSet = salesDataDaily.map(d => d.amount);
                labels = salesDataDaily.map(d => new Date(d.day).toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
            } else if (button.dataset.period === "monthly") {
                dataSet = salesDataMonthly.map(d => d.amount);
                labels = salesDataMonthly.map(d => d.month);
            } else if (button.dataset.period === "yearly") {
                dataSet = salesDataYearly.map(d => d.amount);
                labels = salesDataYearly.map(d => d.year);
            }

            currentSalesChart.data.labels = labels;
            currentSalesChart.data.datasets[0].data = dataSet;
            currentSalesChart.update();
        });
    });

});
