@extends('backend.app')

@section('title', 'Overview')

@section('content')
<div class="app-content content">
    <div class="content-overlay"></div>
    <div class="header-navbar-shadow"></div>
    <div class="content-wrapper p-0">
        <div class="content-header row mb-2">
            <div class="col-12 d-flex justify-content-between align-items-center flex-wrap gap-2">
                <h2 class="content-header-title mb-0">Analytics Overview</h2>
                <div class="d-flex align-items-center gap-2">
                    <select id="analyticsRange" class="form-select form-select-sm" style="width: 140px;">
                        <option value="7" {{ $days === 7 ? 'selected' : '' }}>Last 7 Days</option>
                        <option value="14" {{ $days === 14 ? 'selected' : '' }}>Last 14 Days</option>
                        <option value="30" {{ $days === 30 ? 'selected' : '' }}>Last 30 Days</option>
                    </select>
                    <button type="button" id="refreshAnalyticsBtn" class="btn btn-sm btn-outline-primary" title="Refresh Analytics">
                        <i class="fa-solid fa-rotate"></i>
                    </button>
                </div>
            </div>
        </div>

        <div class="content-body">
            <!-- Top KPI Cards -->
            <div class="row">
                <div class="col-xl-2 col-md-4 col-6 mb-2">
                    <a href="{{ route('governance.verification') }}" class="card text-decoration-none h-100 mb-0">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Pending Faculty</span>
                                <i class="fa-solid fa-user-clock text-warning"></i>
                            </div>
                            <h3 class="fw-bolder mt-1 mb-0" id="kpi-pending-faculty">{{ $stats['pending_faculty'] }}</h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-2 col-md-4 col-6 mb-2">
                    <a href="{{ route('governance.users') }}" class="card text-decoration-none h-100 mb-0">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Total Users</span>
                                <i class="fa-solid fa-users text-primary"></i>
                            </div>
                            <h3 class="fw-bolder mt-1 mb-0" id="kpi-total-users">{{ $stats['total_users'] }}</h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-2 col-md-4 col-6 mb-2">
                    <a href="{{ route('governance.resources') }}" class="card text-decoration-none h-100 mb-0">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Resources</span>
                                <i class="fa-solid fa-file-lines text-success"></i>
                            </div>
                            <h3 class="fw-bolder mt-1 mb-0" id="kpi-total-resources">{{ $stats['total_resources'] }}</h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-2 col-md-4 col-6 mb-2">
                    <a href="{{ route('governance.resources') }}" class="card text-decoration-none h-100 mb-0">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Total Views</span>
                                <i class="fa-solid fa-eye text-info"></i>
                            </div>
                            <h3 class="fw-bolder mt-1 mb-0" id="kpi-total-views">{{ number_format($stats['total_views']) }}</h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-2 col-md-4 col-6 mb-2">
                    <a href="{{ route('governance.reports') }}" class="card text-decoration-none h-100 mb-0">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Pending Reports</span>
                                <i class="fa-solid fa-triangle-exclamation text-danger"></i>
                            </div>
                            <h3 class="fw-bolder mt-1 mb-0" id="kpi-pending-reports">{{ $stats['pending_reports'] }}</h3>
                        </div>
                    </a>
                </div>

                <div class="col-xl-2 col-md-4 col-6 mb-2">
                    <a href="{{ route('governance.catalog') }}" class="card text-decoration-none h-100 mb-0">
                        <div class="card-body p-2">
                            <div class="d-flex justify-content-between align-items-center">
                                <span class="text-muted small">Courses</span>
                                <i class="fa-solid fa-book text-secondary"></i>
                            </div>
                            <h3 class="fw-bolder mt-1 mb-0" id="kpi-total-courses">{{ $stats['total_courses'] }}</h3>
                        </div>
                    </a>
                </div>
            </div>

            <!-- Charts Row 1: Activity Trend + Resource Types -->
            <div class="row mt-1">
                <div class="col-lg-8 col-12 mb-2">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0" style="font-size: 1rem;">Platform Activity Trend</h4>
                            <span class="text-muted small" id="activityRangeLabel">Last {{ $days }} days</span>
                        </div>
                        <div class="card-body">
                            <div id="activityTrendChart" style="min-height: 260px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-12 mb-2">
                    <div class="card h-100 mb-0">
                        <div class="card-header">
                            <h4 class="card-title mb-0" style="font-size: 1rem;">Resources by Type</h4>
                        </div>
                        <div class="card-body">
                            <div id="resourceTypeChart" style="min-height: 260px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Charts Row 2: Department Engagement + Users Breakdown -->
            <div class="row mt-1">
                <div class="col-lg-8 col-12 mb-2">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0" style="font-size: 1rem;">Department Materials &amp; Downloads</h4>
                            <span class="text-muted small">{{ $stats['public_resources'] }} Public &bull; {{ $stats['restricted_resources'] }} Restricted</span>
                        </div>
                        <div class="card-body">
                            <div id="departmentChart" style="min-height: 260px;"></div>
                        </div>
                    </div>
                </div>

                <div class="col-lg-4 col-12 mb-2">
                    <div class="card h-100 mb-0">
                        <div class="card-header">
                            <h4 class="card-title mb-0" style="font-size: 1rem;">User Roles</h4>
                        </div>
                        <div class="card-body">
                            <div id="userRoleChart" style="min-height: 260px;"></div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Bottom Tables: Top Resources + Recent Activity -->
            <div class="row mt-1">
                <div class="col-lg-6 col-12 mb-2">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0" style="font-size: 1rem;">Top Resources</h4>
                            <a href="{{ route('governance.resources') }}" class="btn btn-sm btn-outline-primary" title="All Resources">
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Course</th>
                                        <th class="text-end">Views</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($topResources as $res)
                                        <tr>
                                            <td>{{ \Illuminate\Support\Str::limit($res->title, 38) }}</td>
                                            <td><span class="badge bg-light-primary text-primary">{{ $res->course_code }}</span></td>
                                            <td class="text-end">{{ number_format($res->views_count) }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center text-muted py-3">No resources found.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>

                <div class="col-lg-6 col-12 mb-2">
                    <div class="card h-100 mb-0">
                        <div class="card-header d-flex justify-content-between align-items-center">
                            <h4 class="card-title mb-0" style="font-size: 1rem;">Recent Activity</h4>
                            <a href="{{ route('governance.audit-logs') }}" class="btn btn-sm btn-outline-primary" title="Audit Logs">
                                <i class="fa-solid fa-arrow-right"></i>
                            </a>
                        </div>
                        <div class="card-body p-0">
                            <table class="table table-hover mb-0">
                                <thead>
                                    <tr>
                                        <th>Action</th>
                                        <th>User</th>
                                        <th class="text-end">Time</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($recentLogs as $log)
                                        <tr>
                                            <td><span class="badge bg-light-primary text-primary">{{ $log->action }}</span></td>
                                            <td>{{ $log->user_name }}</td>
                                            <td class="text-end text-muted small">{{ $log->created_at?->format('M d, H:i') }}</td>
                                        </tr>
                                    @empty
                                        <tr><td colspan="3" class="text-center text-muted py-3">No events logged.</td></tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('script')
<script>
    let activityChart, resourceTypeChart, departmentChart, userRoleChart;

    const initialData = {
        stats: @json($stats),
        dept_chart: @json($deptChart),
        resource_type_chart: @json($resourceTypeChart),
        user_role_chart: @json($userRoleChart),
        activity_trend: @json($activityTrend),
    };

    function renderCharts(data) {
        if (typeof ApexCharts === 'undefined') return;

        // 1. Activity Trend Area Chart
        const activityOptions = {
            chart: { type: 'area', height: 260, toolbar: { show: false } },
            series: [{ name: 'Events', data: data.activity_trend.series }],
            xaxis: { categories: data.activity_trend.labels },
            stroke: { curve: 'smooth', width: 2.5 },
            colors: ['#2563eb'],
            fill: { type: 'gradient', gradient: { shadeIntensity: 1, opacityFrom: 0.35, opacityTo: 0.05 } },
            dataLabels: { enabled: false },
            yaxis: { min: 0, forceNiceScale: true, labels: { formatter: (v) => Math.round(v) } }
        };
        if (activityChart) {
            activityChart.updateOptions({ xaxis: { categories: data.activity_trend.labels } });
            activityChart.updateSeries([{ name: 'Events', data: data.activity_trend.series }]);
        } else {
            activityChart = new ApexCharts(document.querySelector('#activityTrendChart'), activityOptions);
            activityChart.render();
        }

        // 2. Resource Types Donut Chart
        const typeOptions = {
            chart: { type: 'donut', height: 260 },
            series: data.resource_type_chart.series.length ? data.resource_type_chart.series : [0],
            labels: data.resource_type_chart.labels.length ? data.resource_type_chart.labels : ['No Data'],
            colors: ['#2563eb', '#4f46e5', '#7c3aed', '#10b981', '#f59e0b', '#ef4444'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: true }
        };
        if (resourceTypeChart) {
            resourceTypeChart.updateOptions({ labels: typeOptions.labels });
            resourceTypeChart.updateSeries(typeOptions.series);
        } else {
            resourceTypeChart = new ApexCharts(document.querySelector('#resourceTypeChart'), typeOptions);
            resourceTypeChart.render();
        }

        // 3. Department Materials & Downloads Bar Chart
        const deptOptions = {
            chart: { type: 'bar', height: 260, toolbar: { show: false } },
            series: [
                { name: 'Materials', data: data.dept_chart.resources },
                { name: 'Downloads', data: data.dept_chart.downloads }
            ],
            xaxis: { categories: data.dept_chart.labels },
            plotOptions: { bar: { columnWidth: '48%', borderRadius: 4 } },
            colors: ['#4f46e5', '#10b981'],
            dataLabels: { enabled: false },
            legend: { position: 'top' }
        };
        if (departmentChart) {
            departmentChart.updateOptions({ xaxis: { categories: data.dept_chart.labels } });
            departmentChart.updateSeries(deptOptions.series);
        } else {
            departmentChart = new ApexCharts(document.querySelector('#departmentChart'), deptOptions);
            departmentChart.render();
        }

        // 4. User Roles Donut Chart
        const roleOptions = {
            chart: { type: 'donut', height: 260 },
            series: data.user_role_chart.series.length ? data.user_role_chart.series : [0],
            labels: data.user_role_chart.labels.length ? data.user_role_chart.labels : ['No Users'],
            colors: ['#10b981', '#f59e0b', '#ef4444', '#3b82f6'],
            legend: { position: 'bottom' },
            dataLabels: { enabled: true }
        };
        if (userRoleChart) {
            userRoleChart.updateOptions({ labels: roleOptions.labels });
            userRoleChart.updateSeries(roleOptions.series);
        } else {
            userRoleChart = new ApexCharts(document.querySelector('#userRoleChart'), roleOptions);
            userRoleChart.render();
        }
    }

    function updateKPIs(stats) {
        $('#kpi-pending-faculty').text(stats.pending_faculty);
        $('#kpi-total-users').text(stats.total_users);
        $('#kpi-total-resources').text(stats.total_resources);
        $('#kpi-total-views').text(Number(stats.total_views).toLocaleString());
        $('#kpi-pending-reports').text(stats.pending_reports);
        $('#kpi-total-courses').text(stats.total_courses);
    }

    function fetchDashboardAnalytics() {
        const days = $('#analyticsRange').val();
        $('#activityRangeLabel').text('Last ' + days + ' days');

        $.ajax({
            url: "{{ route('dashboard') }}",
            type: 'GET',
            data: { days: days },
            success: function (res) {
                if (res.success && res.data) {
                    updateKPIs(res.data.stats);
                    renderCharts(res.data);
                }
            }
        });
    }

    $(document).ready(function () {
        renderCharts(initialData);

        $('#analyticsRange').on('change', fetchDashboardAnalytics);
        $('#refreshAnalyticsBtn').on('click', function () {
            fetchDashboardAnalytics();
            Toast.fire({ icon: 'success', title: 'Analytics refreshed' });
        });
    });
</script>
@endpush
