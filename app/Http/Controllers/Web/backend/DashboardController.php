<?php

namespace App\Http\Controllers\Web\backend;

use App\Http\Controllers\Controller;
use App\Models\AcademicResource;
use App\Models\AccessRequest;
use App\Models\ActivityLog;
use App\Models\Course;
use App\Models\Department;
use App\Models\ResourceReport;
use App\Models\User;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class DashboardController extends Controller
{
    public function index(Request $request)
    {
        return $this->dashboard($request);
    }

    public function dashboard(Request $request)
    {
        try {
            $user = Auth::user();

            if (!$user) {
                return redirect()->route('login')->with('error', 'Please login first');
            }

            $isAdmin = $user->is_admin ?? false;
            $greeting = $this->getGreeting();
            $days = (int) $request->query('days', 7);
            if (!in_array($days, [7, 14, 30], true)) {
                $days = 7;
            }

            $stats = [
                'pending_faculty' => User::where('user_type', 'faculty')->where('is_verified', false)->count(),
                'total_users' => User::count(),
                'student_count' => User::where('user_type', 'student')->count(),
                'verified_faculty' => User::where('user_type', 'faculty')->where('is_verified', true)->count(),
                'total_resources' => AcademicResource::count(),
                'total_views' => (int) AcademicResource::sum('views_count'),
                'total_downloads' => (int) AcademicResource::sum('downloads_count'),
                'public_resources' => AcademicResource::where('visibility', 'public')->count(),
                'restricted_resources' => AcademicResource::where('visibility', 'restricted')->count(),
                'total_courses' => Course::count(),
                'total_departments' => Department::count(),
                'pending_reports' => ResourceReport::where('status', 'pending')->count(),
                'pending_requests' => AccessRequest::where('status', 'pending')->count(),
                'total_logs' => ActivityLog::count(),
            ];

            $departments = Department::withCount([
                'resources',
                'users as faculty_count' => fn ($q) => $q->where('user_type', 'faculty'),
            ])
                ->withSum('resources as total_views', 'views_count')
                ->withSum('resources as total_downloads', 'downloads_count')
                ->orderBy('code')
                ->get();

            // Chart 1: Department Materials & Downloads
            $deptChart = [
                'labels' => $departments->pluck('code')->values()->all(),
                'resources' => $departments->pluck('resources_count')->map(fn ($v) => (int) $v)->values()->all(),
                'downloads' => $departments->pluck('total_downloads')->map(fn ($v) => (int) ($v ?? 0))->values()->all(),
                'views' => $departments->pluck('total_views')->map(fn ($v) => (int) ($v ?? 0))->values()->all(),
            ];

            // Chart 2: Resource Distribution by Type
            $typeCounts = AcademicResource::select('resource_type', DB::raw('COUNT(*) as total'))
                ->groupBy('resource_type')
                ->orderByDesc('total')
                ->get();

            $resourceTypeChart = [
                'labels' => $typeCounts->pluck('resource_type')->map(fn ($t) => strtoupper($t))->values()->all(),
                'series' => $typeCounts->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
            ];

            // Chart 3: User Roles Breakdown
            $roleCounts = User::select('user_type', DB::raw('COUNT(*) as total'))
                ->groupBy('user_type')
                ->get();

            $userRoleChart = [
                'labels' => $roleCounts->pluck('user_type')->map(fn ($r) => ucfirst($r))->values()->all(),
                'series' => $roleCounts->pluck('total')->map(fn ($v) => (int) $v)->values()->all(),
            ];

            // Chart 4: Dynamic Activity Trend over last N days
            $activityTrend = $this->buildActivityTrend($days);

            // Return JSON when requested via AJAX range switcher or API
            if ($request->ajax() || $request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'success' => true,
                    'message' => 'Dashboard analytics loaded',
                    'data' => [
                        'stats' => $stats,
                        'dept_chart' => $deptChart,
                        'resource_type_chart' => $resourceTypeChart,
                        'user_role_chart' => $userRoleChart,
                        'activity_trend' => $activityTrend,
                    ],
                ]);
            }

            $recentLogs = ActivityLog::latest()->take(5)->get();
            $topResources = AcademicResource::with('faculty')
                ->orderByDesc('views_count')
                ->take(5)
                ->get();

            return view('backend.dashboard', [
                'user' => $user,
                'isAdmin' => $isAdmin,
                'greeting' => $greeting,
                'days' => $days,
                'stats' => $stats,
                'departments' => $departments,
                'deptChart' => $deptChart,
                'resourceTypeChart' => $resourceTypeChart,
                'userRoleChart' => $userRoleChart,
                'activityTrend' => $activityTrend,
                'recentLogs' => $recentLogs,
                'topResources' => $topResources,
            ]);
        } catch (Exception $e) {
            Log::error('Dashboard Error: ' . $e->getMessage() . ' ' . $e->getFile() . ':' . $e->getLine());
            return redirect()->route('login')->with('error', 'An error occurred. Please try again.');
        }
    }

    private function buildActivityTrend(int $days): array
    {
        $startDate = Carbon::today()->subDays($days - 1);

        $raw = ActivityLog::select(DB::raw('DATE(created_at) as log_date'), DB::raw('COUNT(*) as total'))
            ->where('created_at', '>=', $startDate->startOfDay())
            ->groupBy(DB::raw('DATE(created_at)'))
            ->pluck('total', 'log_date');

        $labels = [];
        $series = [];
        for ($i = $days - 1; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $key = $date->toDateString();
            $labels[] = $date->format('M d');
            $series[] = (int) ($raw[$key] ?? 0);
        }

        return [
            'labels' => $labels,
            'series' => $series,
        ];
    }

    private function getGreeting(): array
    {
        try {
            $hour = now()->hour;

            if ($hour < 12) {
                return ['message' => 'Good Morning', 'type' => 'morning'];
            }

            if ($hour < 17) {
                return ['message' => 'Good Afternoon', 'type' => 'afternoon'];
            }

            return ['message' => 'Good Evening', 'type' => 'evening'];
        } catch (Exception $e) {
            return ['message' => 'Welcome', 'type' => 'default'];
        }
    }
}
