<?php
require_once '../../init.php';
require_once __DIR__ . "/../../classes/Auth.php";

Auth::checkRole(['admin', 'super_admin']);
$is_super_admin = ($_SESSION['role'] === 'super_admin');

$dbobj = new Database();
$conn = $dbobj->getconn();

require_once '../../classes/AdminDashboard.php';
require_once '../../includes/irb_helpers.php';
$dashboard = new AdminDashboard($conn);

// Get All Data
$kpis = $dashboard->getTopStats();
$statusDist = $dashboard->getStatusDistribution();
$monthlySubs = $dashboard->getMonthlySubmissions();
$paymentAnalytics = $dashboard->getPaymentAnalytics();
$deptDist = $dashboard->getDepartmentDistribution();
$reviewers = $dashboard->getReviewerPerformance();
$recentLogs = $dashboard->getRecentActivity();
$requiresAction = $dashboard->getRequiresAction();
$certStats = $dashboard->getCertificateStats();
?>
<!DOCTYPE html>
<html lang="ar" dir="rtl">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>لوحة معلومات الإدارة | النظام الرقمي</title>

    <!-- Fonts and Icons -->
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">

    <!-- Core Stylesheets -->
    <link rel="stylesheet" href="/irb-digital-system/includes/style.css">
    <link rel="stylesheet" href="/irb-digital-system/assets/css/global.css">

    <!-- Page Specific Stylesheet -->
    <link rel="stylesheet" href="/irb-digital-system/assets/css/superAdmin/dashboard.css">

    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>
    <?php include __DIR__ . '/../../includes/sidebar.php'; ?>

    <div class="content">
        <div class="page-header">
            <div class="page-header-text">
                <h2><i class="fa-solid fa-chart-pie"></i> لوحة معلومات الإدارة</h2>
                <p>نظرة عامة وشاملة على أداء نظام الموافقات البحثية</p>
            </div>
            <?php if ($is_super_admin): ?>
                <div class="admin-badge super-admin">
                    <i class="fa-solid fa-crown"></i> مدير عام النظام
                </div>
            <?php else: ?>
                <div class="admin-badge standard-admin">
                    <i class="fa-solid fa-user-tie"></i> مدير النظام
                </div>
            <?php endif; ?>
        </div>

        <!-- KPI Cards Grid -->
        <div class="kpi-grid">
            <div class="kpi-card total">
                <div class="kpi-header">
                    <h3 class="kpi-title">إجمالي الأبحاث</h3><i class="fa-solid fa-folder-open kpi-icon"></i>
                </div>
                <div class="kpi-value"><?= number_format($kpis['totalResearches']) ?></div>
            </div>
            <div class="kpi-card pending">
                <div class="kpi-header">
                    <h3 class="kpi-title">بانتظار التفعيل</h3><i class="fa-solid fa-hourglass-start kpi-icon"></i>
                </div>
                <div class="kpi-value"><?= number_format($kpis['pendingAdmin']) ?></div>
            </div>
            <div class="kpi-card active-card">
                <div class="kpi-header">
                    <h3 class="kpi-title">أبحاث نشطة</h3><i class="fa-solid fa-spinner kpi-icon"></i>
                </div>
                <div class="kpi-value"><?= number_format($kpis['activeResearches']) ?></div>
            </div>
            <div class="kpi-card payment">
                <div class="kpi-header">
                    <h3 class="kpi-title">بانتظار الدفع</h3><i class="fa-solid fa-credit-card kpi-icon"></i>
                </div>
                <div class="kpi-value"><?= number_format($kpis['pendingPayment']) ?></div>
            </div>
            <div class="kpi-card review">
                <div class="kpi-header">
                    <h3 class="kpi-title">قيد المراجعة</h3><i class="fa-solid fa-microscope kpi-icon"></i>
                </div>
                <div class="kpi-value"><?= number_format($kpis['underReview']) ?></div>
            </div>
            <div class="kpi-card students">
                <div class="kpi-header">
                    <h3 class="kpi-title">الطلاب المسجلين</h3><i class="fa-solid fa-user-graduate kpi-icon"></i>
                </div>
                <div class="kpi-value"><?= number_format($kpis['totalStudents']) ?></div>
            </div>
            <div class="kpi-card revs">
                <div class="kpi-header">
                    <h3 class="kpi-title">إجمالي المراجعين</h3><i class="fa-solid fa-user-check kpi-icon"></i>
                </div>
                <div class="kpi-value"><?= number_format($kpis['totalReviewers']) ?></div>
            </div>
            <div class="kpi-card money">
                <div class="kpi-header">
                    <h3 class="kpi-title">إجمالي الإيرادات</h3><i class="fa-solid fa-coins kpi-icon"></i>
                </div>
                <div class="kpi-value" style="font-size: 1.8rem;"><?= number_format($kpis['totalRevenue'], 2) ?>
                    <small>ج.م</small></div>
            </div>
        </div>

        <!-- Urgent Actions Alerts -->
        <?php if (!empty($requiresAction)): ?>
            <div class="dashboard-row full-width">
                <div class="data-card border-danger">
                    <div class="card-title-header text-danger">
                        <i class="fa-solid fa-triangle-exclamation"></i> أبحاث تتطلب إجراء فوري
                    </div>
                    <div class="urgent-actions-list">
                        <?php foreach ($requiresAction as $action):
                            $bgClass = $action['type'] == 'stale_payment' ? 'alert-danger' : ($action['type'] == 'activation' ? 'alert-info' : 'alert-warning');
                            ?>
                            <div class="irb-alert <?= $bgClass ?>">
                                <div class="alert-content">
                                    <h4><?= htmlspecialchars($action['title']) ?> <span
                                            class="serial-tag"><?= htmlspecialchars($action['serial']) ?></span></h4>
                                    <p><i class="fa-regular fa-clock"></i> التحديث الأخير:
                                        <?= date('Y/m/d H:i', strtotime($action['date'])) ?></p>
                                </div>
                                <?php if (!$is_super_admin): ?>
                                    <a href="<?= htmlspecialchars($action['link']) ?>" class="btn-action">اتخاذ إجراء</a>
                                <?php else: ?>
                                    <span class="view-only-badge"><i class="fas fa-eye"></i> للمشاهدة فقط</span>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Charts Row 1 -->
        <div class="dashboard-row grid-1-2">
            <div class="data-card">
                <div class="card-title-header"><i class="fa-solid fa-chart-pie"></i> توزيع حالات الأبحاث</div>
                <div class="chart-wrapper">
                    <canvas id="statusChart"></canvas>
                </div>
            </div>
            <div class="data-card">
                <div class="card-title-header"><i class="fa-solid fa-chart-line"></i> معدل التقديم الشهري</div>
                <div class="chart-wrapper">
                    <canvas id="monthlySubsChart"></canvas>
                </div>
            </div>
        </div>

        <!-- Charts Row 2 -->
        <div class="dashboard-row grid-2-1">
            <div class="data-card">
                <div class="card-title-header"><i class="fa-solid fa-money-bill-trend-up"></i> تحليلات المدفوعات الشهرية
                </div>
                <div class="chart-wrapper">
                    <canvas id="paymentsChart"></canvas>
                </div>
            </div>
            <div class="data-card">
                <div class="card-title-header"><i class="fa-solid fa-wallet"></i> ملخص الإيرادات</div>
                <div class="payment-summary-list">
                    <div class="ps-item border-primary">
                        <span class="ps-label">الدفعة الأولى (التقديم)</span>
                        <span class="ps-value"><?= number_format($paymentAnalytics['summary']['totalFirstAmount']) ?>
                            <small>ج.م</small> <span
                                class="ps-count">(<?= $paymentAnalytics['summary']['totalFirstCount'] ?>)</span></span>
                    </div>
                    <div class="ps-item border-success">
                        <span class="ps-label">الدفعة الثانية (المراجعة)</span>
                        <span class="ps-value"><?= number_format($paymentAnalytics['summary']['totalSecondAmount']) ?>
                            <small>ج.م</small> <span
                                class="ps-count">(<?= $paymentAnalytics['summary']['totalSecondCount'] ?>)</span></span>
                    </div>
                    <div class="ps-item bg-primary-light">
                        <span class="ps-label text-primary">إجمالي المحصل</span>
                        <span
                            class="ps-value text-primary"><?= number_format($paymentAnalytics['summary']['totalRevenue']) ?>
                            <small>ج.م</small></span>
                    </div>
                    <div class="ps-item border-warning">
                        <span class="ps-label">مدفوعات قيد الانتظار</span>
                        <span class="ps-value text-warning"><?= $paymentAnalytics['summary']['pendingCount'] ?>
                            <small>عملية</small></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Charts Row 3 -->
        <div class="dashboard-row grid-2-1">
            <div class="data-card">
                <div class="card-title-header"><i class="fa-solid fa-building-columns"></i> الأبحاث حسب الكلية والقسم
                </div>
                <div class="chart-wrapper">
                    <canvas id="deptChart"></canvas>
                </div>
            </div>
            <div class="data-card">
                <div class="card-title-header"><i class="fa-solid fa-certificate"></i> إحصائيات الشهادات
                    (<?= $certStats['total'] ?> إجمالي)</div>
                <div class="chart-wrapper small-chart">
                    <canvas id="certChart"></canvas>
                </div>
                <div class="recent-feed">
                    <h4 class="feed-title">أحدث الشهادات المصدرة</h4>
                    <?php if (empty($certStats['recent'])): ?>
                        <p class="empty-feed">لا توجد شهادات مصدرة بعد</p>
                    <?php else: ?>
                        <?php foreach ($certStats['recent'] as $cert): ?>
                            <div class="feed-item">
                                <div class="feed-icon"><i class="fa-solid fa-award"></i></div>
                                <div class="feed-content">
                                    <div class="feed-text">شهادة للبحث <?= htmlspecialchars($cert['serial_number']) ?></div>
                                    <div class="feed-time"><i class="fa-regular fa-clock"></i>
                                        <?= date('Y/m/d', strtotime($cert['issued_at'])) ?></div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Table & Logs Row -->
        <div class="dashboard-row grid-2-1">
            <div class="data-card">
                <div class="card-title-header"><i class="fa-solid fa-ranking-star"></i> أداء المراجعين وعبء العمل</div>
                <div class="table-wrap">
                    <table class="data-table">
                        <thead>
                            <tr>
                                <th>المراجع</th>
                                <th>المسند</th>
                                <th>العبء الحالي</th>
                                <th>مقبول</th>
                                <th>مرفوض</th>
                                <th>تعديلات</th>
                                <th>متوسط الرد</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($reviewers as $rev): ?>
                                <tr>
                                    <td data-label="المراجع"><strong><?= htmlspecialchars($rev['full_name']) ?></strong>
                                    </td>
                                    <td data-label="إجمالي المسند"><?= $rev['total_assigned'] ?></td>
                                    <td data-label="العبء الحالي"><span
                                            class="badge-workload"><?= $rev['workload'] ?></span></td>
                                    <td data-label="مقبول" class="text-success fw-bold"><?= $rev['approved'] ?></td>
                                    <td data-label="مرفوض" class="text-danger fw-bold"><?= $rev['rejected'] ?></td>
                                    <td data-label="تعديلات" class="text-warning fw-bold"><?= $rev['modifications'] ?></td>
                                    <td data-label="متوسط الرد"><?= $rev['avg_days'] ? $rev['avg_days'] . ' يوم' : '—' ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="data-card">
                <div class="card-title-header flex-between">
                    <span><i class="fa-solid fa-bolt"></i> سجل النشاطات الحديثة</span>
                    <a href="/irb-digital-system/features/admin/system_logs.php" class="link-view-all">عرض الكل <i
                            class="fa-solid fa-arrow-left"></i></a>
                </div>
                <div class="recent-feed">
                    <?php
                    $displayedLogs = array_slice($recentLogs, 0, 6);
                    foreach ($displayedLogs as $log):
                        ?>
                        <div class="feed-item">
                            <div class="feed-icon log-icon"><i class="fa-solid fa-info"></i></div>
                            <div class="feed-content">
                                <div class="feed-text"><?= htmlspecialchars($log['action']) ?></div>
                                <div class="feed-time">
                                    <i class="fa-solid fa-user"></i> <?= htmlspecialchars($log['full_name'] ?? 'النظام') ?>
                                    &bull;
                                    <i class="fa-regular fa-clock"></i>
                                    <?= date('Y/m/d H:i', strtotime($log['created_at'])) ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

    </div>

    <script>
        // Chart.js Global Config
        Chart.defaults.font.family = "'Cairo', sans-serif";
        Chart.defaults.color = '#64748b';
        Chart.defaults.scale.grid.color = '#f1f5f9';

        const chartColors = [
            '#1abc9c', '#3498db', '#9b59b6', '#34495e', '#f1c40f',
            '#e67e22', '#e74c3c', '#2ecc71', '#16a085', '#2980b9'
        ];

        // 1. Status Distribution (Donut)
        new Chart(document.getElementById('statusChart'), {
            type: 'doughnut',
            data: {
                labels: <?= json_encode($statusDist['labels']) ?>,
                datasets: [{
                    data: <?= json_encode($statusDist['data']) ?>,
                    backgroundColor: chartColors,
                    borderWidth: 2,
                    borderColor: '#ffffff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'right', labels: { font: { size: 12, weight: '600' } } } },
                cutout: '65%'
            }
        });

        // 2. Monthly Submissions (Line)
        new Chart(document.getElementById('monthlySubsChart'), {
            type: 'line',
            data: {
                labels: <?= json_encode($monthlySubs['labels']) ?>,
                datasets: [{
                    label: 'عدد الأبحاث المقدمة',
                    data: <?= json_encode($monthlySubs['data']) ?>,
                    borderColor: '#1abc9c',
                    backgroundColor: 'rgba(26, 188, 156, 0.1)',
                    borderWidth: 3,
                    fill: true,
                    tension: 0.4,
                    pointBackgroundColor: '#ffffff',
                    pointBorderColor: '#1abc9c',
                    pointBorderWidth: 2,
                    pointRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        // 3. Payment Analytics (Bar)
        new Chart(document.getElementById('paymentsChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($paymentAnalytics['chart']['labels']) ?>,
                datasets: [
                    {
                        label: 'الدفعة الأولى',
                        data: <?= json_encode($paymentAnalytics['chart']['initialData']) ?>,
                        backgroundColor: '#3498db',
                        borderRadius: 4
                    },
                    {
                        label: 'الدفعة الثانية',
                        data: <?= json_encode($paymentAnalytics['chart']['secondData']) ?>,
                        backgroundColor: '#2ecc71',
                        borderRadius: 4
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { position: 'top', labels: { font: { family: "'Cairo', sans-serif" } } } },
                scales: {
                    x: { stacked: true },
                    y: { stacked: true, beginAtZero: true }
                }
            }
        });

        // 4. Department Distribution (Horizontal Bar)
        new Chart(document.getElementById('deptChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($deptDist['labels']) ?>,
                datasets: [{
                    label: 'عدد الأبحاث',
                    data: <?= json_encode($deptDist['data']) ?>,
                    backgroundColor: '#9b59b6',
                    borderRadius: 4
                }]
            },
            options: {
                indexAxis: 'y',
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { x: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });

        // 5. Monthly Certificates (Bar)
        new Chart(document.getElementById('certChart'), {
            type: 'bar',
            data: {
                labels: <?= json_encode($monthlySubs['labels']) ?>,
                datasets: [{
                    label: 'الشهادات المصدرة',
                    data: <?= json_encode($certStats['monthlyData']) ?>,
                    backgroundColor: '#f39c12',
                    borderRadius: 4
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: { y: { beginAtZero: true, ticks: { stepSize: 1 } } }
            }
        });
    </script>
</body>

</html>