<?php
session_start();
require_once '../db.php';

// 1. Security Check
if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
    header("Location: ../login.php");
    exit;
}

// 2. Fetch Real Key Metrics from DB
$prod_count = $pdo->query("SELECT COUNT(*) FROM products")->fetchColumn();
$user_count = $pdo->query("SELECT COUNT(*) FROM users")->fetchColumn();
$order_count = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$revenue    = $pdo->query("SELECT SUM(total) FROM orders")->fetchColumn();
$revenue    = $revenue ? $revenue : 0; // Handle null if no orders
include 'header.php';
?>
<div class="container" style="margin-top:40px;">

    <h2 style="margin-bottom:20px;">Overview</h2>
    <div class="dashboard-grid">
        <div class="stat-card">
            <div>
                <p style="color:#64748b; font-size:0.9rem; font-weight:600;">Total Revenue</p>
                <h2 style="font-size:2rem; font-weight:700; margin:5px 0;">$<?= number_format($revenue, 2) ?></h2>
                <span class="badge bg-green" style="font-size:0.75rem;">+12.5% this month</span>
            </div>
            <div class="stat-icon bg-green grad-green feature-icon-box"><i class="fas fa-dollar-sign"></i></div>
        </div>

        <div class="stat-card">
            <div>
                <p style="color:#64748b; font-size:0.9rem; font-weight:600;">Total Orders</p>
                <h2 style="font-size:2rem; font-weight:700; margin:5px 0;"><?= $order_count ?></h2>
                <span class="badge bg-blue" style="font-size:0.75rem;">New orders today</span>
            </div>
            <div class="stat-icon bg-blue grad-blue feature-icon-box"><i class="fas fa-shopping-bag"></i></div>
        </div>

        <div class="stat-card">
            <div>
                <p style="color:#64748b; font-size:0.9rem; font-weight:600;">Active Users</p>
                <h2 style="font-size:2rem; font-weight:700; margin:5px 0;"><?= $user_count ?></h2>
                <span class="badge bg-purple" style="font-size:0.75rem;">Growing community</span>
            </div>
            <div class="stat-icon bg-purple grad-purple feature-icon-box"><i class="fas fa-users"></i></div>
        </div>

        <div class="stat-card">
            <div>
                <p style="color:#64748b; font-size:0.9rem; font-weight:600;">Total Products</p>
                <h2 style="font-size:2rem; font-weight:700; margin:5px 0;"><?= $prod_count ?></h2>
                <span class="badge bg-orange" style="font-size:0.75rem;">Inventory Status</span>
            </div>
            <div class="stat-icon bg-orange grad-orange feature-icon-box"><i class="fas fa-box"></i></div>
        </div>
    </div>

    <h2 style="margin-bottom:20px;">Analytics</h2>
    <div class="charts-grid">

        <div class="chart-card large-card">
            <div class="chart-header-flex">
                <div class="header-title">
                    <h3>Revenue Analytics</h3>
                </div>

                <div class="date-controls">
                    <div class="control-group">
                        <label>From:</label>
                        <input type="date" id="dateStart" class="date-input">
                    </div>
                    <div class="control-group">
                        <label>To:</label>
                        <input type="date" id="dateEnd" class="date-input">
                    </div>
                    <button id="filterBtn" class="btn-filter">
                        <i class="fas fa-filter"></i> Filter
                    </button>
                </div>
            </div>

            <div class="canvas-container">
                <canvas id="customRevenueChart"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-header">
                <h3>Top Categories</h3>
            </div>
            <div class="canvas-container">
                <canvas id="categoryChart"></canvas>
            </div>
        </div>

        <div class="chart-card">
            <div class="chart-header">
                <h3>New Users (7 Days)</h3>
            </div>
            <div class="canvas-container">
                <canvas id="userGrowthChart"></canvas>
            </div>
        </div>

    </div>

</div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {

            // --- COLORS & UTILS ---
            const colors = {
                primary: '#0D6EFD',
                purple: '#6610F2',
                success: '#198754',
                warning: '#ffc107',
                danger: '#dc3545'
            };

            // --- PART A: REVENUE RANGE CHART ---
            let rangeChartInstance = null;
            const dateStartInput = document.getElementById('dateStart');
            const dateEndInput = document.getElementById('dateEnd');
            const filterBtn = document.getElementById('filterBtn');

            // 1. Set Default Dates (Current Month)
            const today = new Date();
            const firstDay = new Date(today.getFullYear(), today.getMonth(), 1);

            // ISO String fix for timezone offsets
            const formatDate = (d) => {
                const year = d.getFullYear();
                const month = String(d.getMonth() + 1).padStart(2, '0');
                const day = String(d.getDate()).padStart(2, '0');
                return `${year}-${month}-${day}`;
            };

            dateStartInput.value = formatDate(firstDay);
            dateEndInput.value = formatDate(today);

            // 2. Fetch Logic
            // 2. Fetch Logic (Updated to handle quantities)
            async function fetchRevenueRange() {
                const start = dateStartInput.value;
                const end = dateEndInput.value;

                try {
                    const response = await fetch(`../api/get_revenue_range.php?start=${start}&end=${end}`);
                    const result = await response.json();

                    if (result.status === 'success') {
                        // Pass both Revenue (data) and Quantity (quantities) to the chart
                        updateRangeChart(result.labels, result.data, result.quantities);
                    }
                } catch (error) {
                    console.error('Error fetching range data:', error);
                }
            }

            // 3. Render Logic (Updated Tooltip)
            function updateRangeChart(labels, revenueData, qtyData) {
                const ctx = document.getElementById('customRevenueChart').getContext('2d');

                const gradient = ctx.createLinearGradient(0, 0, 0, 400);
                gradient.addColorStop(0, 'rgba(13, 110, 253, 0.8)');
                gradient.addColorStop(1, 'rgba(13, 110, 253, 0.2)');

                if (rangeChartInstance) {
                    rangeChartInstance.destroy();
                }

                rangeChartInstance = new Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: labels,
                        datasets: [{
                            label: 'Revenue',
                            data: revenueData,
                            // Store quantities inside the dataset so we can access them in the tooltip
                            quantities: qtyData,
                            backgroundColor: gradient,
                            borderRadius: 4,
                            barPercentage: 0.6
                        }]
                    },
                    options: {
                        responsive: true, maintainAspectRatio: false,
                        interaction: {
                            mode: 'index',
                            intersect: false,
                        },
                        plugins: {
                            legend: { display: false },
                            tooltip: {
                                callbacks: {
                                    // Custom Tooltip Label
                                    label: function(context) {
                                        // 1. Get Revenue
                                        const rev = '$' + context.raw.toLocaleString('en-US', {minimumFractionDigits: 2});

                                        // 2. Get Quantity using the dataIndex
                                        const qty = context.dataset.quantities[context.dataIndex];

                                        // 3. Return Array (displays as two lines)
                                        return [
                                            ` Revenue: ${rev}`,
                                            ` Sold: ${qty} items`
                                        ];
                                    }
                                }
                            }
                        },
                        scales: {
                            y: {
                                beginAtZero: true,
                                ticks: { callback: (val) => '$' + val }
                            },
                            x: { grid: { display: false } }
                        }
                    }
                });
            }

            // 4. Attach Click Event (Fixes the ReferenceError)
            if(filterBtn) {
                filterBtn.addEventListener('click', fetchRevenueRange);
            }

            // --- PART B: CATEGORIES & USERS CHARTS ---

            // Initialize Category Chart
            const catChart = new Chart(document.getElementById('categoryChart'), {
                type: 'doughnut',
                data: {
                    labels: [],
                    datasets: [{
                        data: [],
                        backgroundColor: [colors.primary, colors.purple, colors.success, colors.warning, colors.danger],
                        borderWidth: 0
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false, cutout: '70%' }
            });

            // Initialize User Chart
            const userChart = new Chart(document.getElementById('userGrowthChart'), {
                type: 'bar',
                data: {
                    labels: [],
                    datasets: [{
                        label: 'New Signups',
                        data: [],
                        backgroundColor: colors.success,
                        borderRadius: 4
                    }]
                },
                options: { responsive: true, maintainAspectRatio: false }
            });

            // Fetch Data for Cats/Users
            async function updateOtherCharts() {
                try {
                    const response = await fetch('../api/get_dashboard_data.php');
                    const data = await response.json();

                    if(data.status === 'success') {
                        // Update Categories
                        catChart.data.labels = data.categories.labels;
                        catChart.data.datasets[0].data = data.categories.data;
                        catChart.update();

                        // Update Users
                        userChart.data.labels = data.users.labels;
                        userChart.data.datasets[0].data = data.users.data;
                        userChart.update();
                    }
                } catch (error) {
                    console.error('Error fetching dashboard data:', error);
                }
            }

            // --- INITIAL LOAD ---
            fetchRevenueRange(); // Load Revenue
            updateOtherCharts(); // Load Cats/Users

            // Refresh only the "Other" charts automatically
            setInterval(updateOtherCharts, 30000);
        });
    </script>
<?php
// 2. Include Footer
include 'footer.php';
?>