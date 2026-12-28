<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Attendance;
use App\Models\User;
use App\Models\Geofence;
use App\Models\OutsideAttendance;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class AttendanceController extends Controller
{
    public function index(Request $request)
    {
        @ini_set('memory_limit', '512M');

        $adminId = auth()->id();
        $todayStr = today()->toDateString();

        // Get admin's geofences
        $geofences = Geofence::where('admin_id', $adminId)->get(['id', 'name', 'latitude', 'longitude']);

        // Stats (Unique employees count)
        $stats = [
            'total_employees' => User::where('role', 'employee')->where('admin_id', $adminId)->count(),
            'total_geofences' => Geofence::where('admin_id', $adminId)->count(),
            'today_attendances' => Attendance::where('admin_id', $adminId)
                ->where('date', $todayStr)
                ->distinct()
                ->pluck('employee_id')
                ->concat(OutsideAttendance::where('admin_id', $adminId)->where('date', $todayStr)->distinct()->pluck('employee_id'))
                ->unique()
                ->count(),
            'active_employees' => User::where('role', 'employee')->where('admin_id', $adminId)
                ->where('is_active', true)
                ->count(),
        ];

        // Base query for Normal Attendance (exclude heavy app_usages column)
        $normalQuery = Attendance::with([
            'employee:id,admin_id,name,email,phone,employee_id,phone_used_restricted',
            'geofence:id,name,lunch_start_time,lunch_end_time'
        ])
        ->select([
            'id', 'admin_id', 'employee_id', 'geofence_id',
            'date', 'check_in', 'check_in_photo', 'check_out',
            'check_out_photo', 'status', 'superadmin_checked_out'
        ])
        ->where('admin_id', $adminId);

        // Base query for Outside Attendance (exclude heavy app_usages column)
        $outsideQuery = OutsideAttendance::with([
            'employee:id,admin_id,name,email,phone,employee_id,phone_used_restricted'
        ])
        ->select([
            'id', 'admin_id', 'employee_id',
            'date', 'check_in', 'check_in_photo', 'check_out',
            'check_out_photo', 'checkin_location', 'checkout_location', 'reason', 'status', 'superadmin_checked_out'
        ])
        ->where('admin_id', $adminId);

        // Apply filters to both
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $normalQuery->whereBetween('date', [$request->from_date, $request->to_date]);
            $outsideQuery->whereBetween('date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $normalQuery->where('date', '>=', $request->from_date);
            $outsideQuery->where('date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $normalQuery->where('date', '<=', $request->to_date);
            $outsideQuery->where('date', '<=', $request->to_date);
        }

        if ($request->filled('employee_name')) {
            $normalQuery->whereHas('employee', function ($q) use ($request, $adminId) {
                $q->where('admin_id', $adminId)->where('name', 'like', '%' . $request->employee_name . '%');
            });
            $outsideQuery->whereHas('employee', function ($q) use ($request, $adminId) {
                $q->where('admin_id', $adminId)->where('name', 'like', '%' . $request->employee_name . '%');
            });
        }

        // Geofence filter only applies to Normal Attendance
        if ($request->filled('geofence')) {
            if ($request->geofence === 'outside') {
                $normalQuery->whereRaw('1 = 0');
            } else {
                $normalQuery->where('geofence_id', $request->geofence);
                $outsideQuery->whereRaw('1 = 0'); 
            }
        }

        // Fetch and Merge
        $normalRecords = $normalQuery->get()->map(function($a) { $a->attendance_type = 'normal'; return $a; });
        $outsideRecords = $outsideQuery->get()->map(function($a) { $a->attendance_type = 'outside'; return $a; });

        $rawMerged = $normalRecords->concat($outsideRecords);
        $merged = $this->groupAttendancesByEmployeeAndDate($rawMerged, false)
            ->sortByDesc('date')
            ->sortByDesc('check_in')
            ->values();

        // Manual Pagination
        $perPageParam = $request->input('per_page', 20);
        $perPage = ($perPageParam === 'all' || $perPageParam == -1) ? max(1, $merged->count()) : (int)$perPageParam;
        $page = (int) $request->get('page', 1);
        $slicedItems = $merged->forPage($page, $perPage)->values();

        // Load and aggregate app_usages only for the records shown on the current page
        $this->hydrateAppUsagesForPage($slicedItems);

        $recent_attendances = new \Illuminate\Pagination\LengthAwarePaginator(
            $slicedItems,
            $merged->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        $employees = ($request->session()->has('superadmin_impersonating') && Auth::guard('admin')->check())
            ? User::where('role', 'employee')->where('admin_id', $adminId)->orderBy('name')->get(['id', 'name', 'email'])
            : collect();

        return view('admin.attendance.index', compact('stats', 'recent_attendances', 'geofences', 'employees'));
    }

    public function export(Request $request)
    {
        @ini_set('memory_limit', '512M');

        $adminId = auth()->id();

        // Base query - Normal
        $normalQuery = Attendance::with([
            'employee:id,admin_id,name,email',
            'geofence:id,name'
        ])
        ->select([
            'id', 'admin_id', 'employee_id', 'geofence_id',
            'date', 'check_in', 'check_out', 'status'
        ])
        ->where('admin_id', $adminId);

        // Base query - Outside
        $outsideQuery = OutsideAttendance::with([
            'employee:id,admin_id,name,email'
        ])
        ->select([
            'id', 'admin_id', 'employee_id',
            'date', 'check_in', 'check_out', 'checkin_location', 'reason', 'status'
        ])
        ->where('admin_id', $adminId);

        // Filters
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $normalQuery->whereBetween('date', [$request->from_date, $request->to_date]);
            $outsideQuery->whereBetween('date', [$request->from_date, $request->to_date]);
        } elseif ($request->filled('from_date')) {
            $normalQuery->where('date', '>=', $request->from_date);
            $outsideQuery->where('date', '>=', $request->from_date);
        } elseif ($request->filled('to_date')) {
            $normalQuery->where('date', '<=', $request->to_date);
            $outsideQuery->where('date', '<=', $request->to_date);
        }

        if ($request->filled('employee_name')) {
            $employeeFilter = function ($q) use ($request, $adminId) {
                $q->where('admin_id', $adminId)->where('name', 'like', '%' . $request->employee_name . '%');
            };
            $normalQuery->whereHas('employee', $employeeFilter);
            $outsideQuery->whereHas('employee', $employeeFilter);
        }

        if ($request->filled('geofence')) {
            if ($request->geofence === 'outside') {
                $normalQuery->whereRaw('1 = 0');
            } else {
                $normalQuery->where('geofence_id', $request->geofence);
                $outsideQuery->whereRaw('1 = 0');
            }
        }

        $rawAttendances = $normalQuery->get()->map(function($a){ $a->attendance_type = 'normal'; return $a; })
            ->concat($outsideQuery->get()->map(function($a){ $a->attendance_type = 'outside'; return $a; }));

        $attendances = $this->groupAttendancesByEmployeeAndDate($rawAttendances, false)
            ->sortByDesc('date')
            ->sortByDesc('check_in')
            ->values();

        $csvFileName = 'attendances_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$csvFileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function () use ($attendances) {
            $file = fopen('php://output', 'w');
            
            fputcsv($file, ['Type', 'Name', 'Email', 'Date', 'Check In', 'Check Out', 'Total Hours', 'Location/Reason']);

            foreach ($attendances as $attendance) {
                $checkIn = $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in) : null;
                $checkOut = $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out) : null;
                
                $totalHours = $attendance->total_hours_formatted ?? ($checkIn && $checkOut ? $checkIn->diff($checkOut)->format('%H:%I:%S') : 'N/A');

                $location = $attendance->attendance_type == 'normal' 
                    ? ($attendance->geofence->name ?? 'N/A') 
                    : ($attendance->checkin_location ?? $attendance->reason ?? 'Outside');

                fputcsv($file, [
                    ucfirst($attendance->attendance_type),
                    $attendance->employee->name ?? 'N/A',
                    $attendance->employee->email ?? 'N/A',
                    \Carbon\Carbon::parse($attendance->date)->format('d/m/Y'),
                    $checkIn ? $checkIn->format('h:i A') : 'N/A',
                    $checkOut ? $checkOut->format('h:i A') : 'N/A',
                    $totalHours,
                    $location
                ]);
            }
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function options(Request $request)
    {
        $adminId = auth()->id(); // current logged-in admin id

        // Get only this admin’s geofences
        $geofences = Geofence::where('admin_id', $adminId)->get();

        // Stats for this admin only
        $stats = [
            'total_employees' => User::where('role', 'employee')->where('admin_id', $adminId)->count(),
            'total_geofences' => Geofence::where('admin_id', $adminId)->count(),
            'today_attendances' => Attendance::where('admin_id', $adminId)
                ->whereDate('date', today())
                ->count() + OutsideAttendance::where('admin_id', $adminId)
                ->whereDate('date', today())
                ->count(),
            'active_employees' => User::where('role', 'employee')->where('admin_id', $adminId)
                ->where('is_active', true)
                ->count(),
        ];

        // Base query for recent attendances (for this admin only)
        $query = Attendance::with(['employee', 'geofence'])
            ->where('admin_id', $adminId);

        // Filter by geofence
        if ($request->filled('geofence')) {
            $query->where('geofence_id', $request->geofence);
        }

        // Filter by date
        if ($request->filled('date')) {
            $query->whereDate('date', $request->date);
        }

        // Filter by employee name (optional)
        if ($request->filled('employee_name')) {
            $query->whereHas('employee', function ($q) use ($request, $adminId) {
                $q->where('admin_id', $adminId)
                    ->where('name', 'like', '%' . $request->employee_name . '%');
            });
        }

        // Get attendances
        $perPageParam = $request->input('per_page', 20);
        $perPage = ($perPageParam === 'all' || $perPageParam == -1) ? 5000 : (int)$perPageParam;
        $recent_attendances = $query->orderBy('created_at', 'desc')->paginate($perPage)->withQueryString();

        return view('admin.attendance.options', compact('stats', 'recent_attendances', 'geofences'));
    }

    public function report(Request $request)
    {
        $adminId = auth()->id();
        $designations = \App\Models\Designation::where('admin_id', $adminId)->get();
        
        $employeesQuery = User::where('role', 'employee')->where('admin_id', $adminId)->where('is_active', true);
        
        $employees = collect(); // For dropdown
        
        if ($request->filled('designation') && $request->designation !== 'all') {
            $employeesQuery->where('designation_id', $request->designation);
            $employees = $employeesQuery->orderBy('name', 'asc')->get();
        }
        
        $reportData = [];
        
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $fromDate = \Carbon\Carbon::parse($request->from_date);
            $toDate = \Carbon\Carbon::parse($request->to_date);
            
            // If employee_id is selected, only fetch that employee, otherwise fetch all from the designation query
            $targetEmployees = clone $employeesQuery;
            if ($request->filled('employee_id') && $request->employee_id !== 'all') {
                $targetEmployees->where('id', $request->employee_id);
            }
            $targetEmployees = $targetEmployees->get();
            
            $employeeIds = $targetEmployees->pluck('id')->toArray();
            
            // Fetch attendances for these employees
            $normalAttendances = Attendance::with('geofence')->whereIn('employee_id', $employeeIds)
                ->whereBetween('date', [$fromDate->format('Y-m-d'), $toDate->format('Y-m-d')])
                ->get()
                ->groupBy('employee_id');

            $outsideAttendances = OutsideAttendance::whereIn('employee_id', $employeeIds)
                ->whereBetween('date', [$fromDate->format('Y-m-d'), $toDate->format('Y-m-d')])
                ->get()
                ->groupBy('employee_id');

            foreach ($targetEmployees as $employee) {
                $empNormal = $normalAttendances->get($employee->id, collect())->groupBy(function($item) {
                    return \Carbon\Carbon::parse($item->date)->format('Y-m-d');
                });
                
                $empOutside = $outsideAttendances->get($employee->id, collect())->groupBy(function($item) {
                    return \Carbon\Carbon::parse($item->date)->format('Y-m-d');
                });
                
                $totals = ['P' => 0, 'A' => 0, 'OT' => 0];
                $dayByDay = [];
                
                $currentDate = $fromDate->copy();
                while ($currentDate->lte($toDate)) {
                    $dateString = $currentDate->format('Y-m-d');
                    $dayNormal = $empNormal->get($dateString, collect());
                    $dayOutside = $empOutside->get($dateString, collect());
                    $allDayAttendances = $dayNormal->concat($dayOutside);
                    
                    $status = 'A';
                    $otHours = 0;
                    $regularHours = 0;
                    $hoursDisplay = '0';
                    $otDisplay = '0';
                    $siteName = '-';
                    
                    if ($allDayAttendances->isNotEmpty()) {
                        $status = 'P';
                        $totals['P']++;
                        
                        $workedMinutes = 0;
                        $hasCompletedSession = false;
                        $hasPendingCheckOut = false;
                        
                        foreach ($allDayAttendances as $att) {
                            if ($att->check_in && $att->check_out) {
                                $cIn = \Carbon\Carbon::parse($att->check_in);
                                $cOut = \Carbon\Carbon::parse($att->check_out);
                                $workedMinutes += abs($cIn->diffInMinutes($cOut));
                                $hasCompletedSession = true;
                            } elseif ($att->check_in && !$att->check_out) {
                                $hasPendingCheckOut = true;
                            }
                        }
                        
                        $workedHours = round($workedMinutes / 60, 2);
                        
                        if ($workedHours > 9.25) {
                            $regularHours = 9;
                            $otHours = round($workedHours - 9, 2);
                            $totals['OT'] += $otHours;
                        } elseif ($workedHours >= 9 && $workedHours <= 9.25) {
                            $regularHours = 9;
                            $otHours = 0;
                        } else {
                            $regularHours = $workedHours;
                        }

                        $latestAtt = $allDayAttendances->last();
                        if ($latestAtt instanceof \App\Models\OutsideAttendance) {
                            $siteName = 'Outside';
                        } else {
                            $siteName = $latestAtt->geofence->name ?? 'Unknown Site';
                        }

                        if ($hasCompletedSession) {
                            $hoursDisplay = $regularHours;
                            $otDisplay = $otHours;
                        } elseif ($hasPendingCheckOut) {
                            $hoursDisplay = 'Missing Check-out';
                        }
                    } else {
                        $totals['A']++;
                    }

                    $isSuperadminCheckedOut = $allDayAttendances->contains(function ($att) {
                        return (bool) ($att->superadmin_checked_out ?? false);
                    });

                    $dayByDay[] = [
                        'date' => $currentDate->format('d/m/Y'),
                        'site_name' => $siteName,
                        'status' => $status,
                        'hours' => $hoursDisplay,
                        'ot' => $otDisplay,
                        'superadmin_checked_out' => $isSuperadminCheckedOut,
                    ];

                    $currentDate->addDay();
                }
                
                $reportData[$employee->id] = [
                    'employee' => $employee,
                    'totals' => $totals,
                    'dayByDay' => $dayByDay
                ];
            }
        }
        
        return view('admin.attendance.report', compact('designations', 'employees', 'reportData'));
    }

    public function todayAttedances(Request $request)
    {
        $adminId = auth()->id();
        $todayStr = today()->toDateString();

        // Get only this admin's geofences
        $geofences = Geofence::where('admin_id', $adminId)->get(['id', 'name']);

        // Stats for this admin only (Unique employees count)
        $stats = [
            'total_employees' => User::where('role', 'employee')->where('admin_id', $adminId)->count(),
            'total_geofences' => Geofence::where('admin_id', $adminId)->count(),
            'today_attendances' => Attendance::where('admin_id', $adminId)
                ->where('date', $todayStr)
                ->distinct()
                ->pluck('employee_id')
                ->concat(OutsideAttendance::where('admin_id', $adminId)->where('date', $todayStr)->distinct()->pluck('employee_id'))
                ->unique()
                ->count(),
            'active_employees' => User::where('role', 'employee')->where('admin_id', $adminId)
                ->where('is_active', true)
                ->count(),
        ];

        // Queries for today (exclude heavy app_usages column initially)
        $normalQuery = Attendance::with([
            'employee:id,admin_id,name,email,phone,employee_id,phone_used_restricted',
            'geofence:id,name,lunch_start_time,lunch_end_time'
        ])
        ->select([
            'id', 'admin_id', 'employee_id', 'geofence_id',
            'date', 'check_in', 'check_in_photo', 'check_out',
            'check_out_photo', 'status', 'superadmin_checked_out'
        ])
        ->where('admin_id', $adminId)
        ->where('date', $todayStr);

        $outsideQuery = OutsideAttendance::with([
            'employee:id,admin_id,name,email,phone,employee_id,phone_used_restricted'
        ])
        ->select([
            'id', 'admin_id', 'employee_id',
            'date', 'check_in', 'check_in_photo', 'check_out',
            'check_out_photo', 'checkin_location', 'checkout_location', 'reason', 'status', 'superadmin_checked_out'
        ])
        ->where('admin_id', $adminId)
        ->where('date', $todayStr);

        if ($request->filled('geofence')) {
            if ($request->geofence === 'outside') {
                $normalQuery->whereRaw('1 = 0');
            } else {
                $normalQuery->where('geofence_id', $request->geofence);
                $outsideQuery->whereRaw('1 = 0');
            }
        }

        if ($request->filled('employee_name')) {
            $normalQuery->whereHas('employee', function ($q) use ($request, $adminId) {
                $q->where('admin_id', $adminId)->where('name', 'like', '%' . $request->employee_name . '%');
            });
            $outsideQuery->whereHas('employee', function ($q) use ($request, $adminId) {
                $q->where('admin_id', $adminId)->where('name', 'like', '%' . $request->employee_name . '%');
            });
        }

        $rawMerged = $normalQuery->get()->map(function($a){ $a->attendance_type = 'normal'; return $a; })
            ->concat($outsideQuery->get()->map(function($a){ $a->attendance_type = 'outside'; return $a; }));

        $merged = $this->groupAttendancesByEmployeeAndDate($rawMerged, false)
            ->sortByDesc('check_in')
            ->values();

        $perPageParam = $request->input('per_page', 20);
        $perPage = ($perPageParam === 'all' || $perPageParam == -1) ? max(1, $merged->count()) : (int)$perPageParam;
        $page = (int) $request->get('page', 1);
        $slicedItems = $merged->forPage($page, $perPage)->values();

        // Load and aggregate app_usages only for the records shown on the current page
        $this->hydrateAppUsagesForPage($slicedItems);

        $recent_attendances = new \Illuminate\Pagination\LengthAwarePaginator(
            $slicedItems,
            $merged->count(),
            $perPage,
            $page,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('admin.attendance.today', compact('stats', 'recent_attendances', 'geofences'));
    }

    public function todayAbsent(Request $request)
    {
        $adminId = auth()->id();

        // Get IDs of employees who have already given attendance today
        $attendedEmployeeIds = Attendance::where('admin_id', $adminId)
            ->whereDate('date', today())
            ->pluck('employee_id')
            ->concat(
                OutsideAttendance::where('admin_id', $adminId)
                    ->whereDate('date', today())
                    ->pluck('employee_id')
            )
            ->unique();

        // Get employees who have NOT given attendance today
        $pendingQuery = User::where('role', 'employee')->where('admin_id', $adminId)
            ->where('is_active', true)
            ->whereNotIn('id', $attendedEmployeeIds);

        // Get only this admin's geofences
        $geofences = Geofence::where('admin_id', $adminId)->get();

        // Apply filters if any
        if ($request->filled('employee_name')) {
            $pendingQuery->where('name', 'like', '%' . $request->employee_name . '%');
        }

        if ($request->filled('geofence')) {
            if ($request->geofence === 'outside') {
                $pendingQuery->whereRaw('1 = 0');
            } else {
                $pendingQuery->whereHas('employeeGeofences', function($q) use ($request) {
                    $q->where('geofence_id', $request->geofence);
                });
            }
        }

        $perPageParam = $request->input('per_page', 20);
        $perPage = ($perPageParam === 'all' || $perPageParam == -1) ? 5000 : (int)$perPageParam;

        $pending_employees = $pendingQuery->with('employeeGeofences')->orderBy('name', 'asc')->paginate($perPage)->withQueryString();

        return view('admin.attendance.today_absent', compact('pending_employees', 'geofences'));
    }

    public function todayExport(Request $request)
    {
        $adminId = auth()->id();
        $todayStr = today()->toDateString();

        // Base query - Normal
        $normalRecords = Attendance::with([
            'employee:id,admin_id,name,email',
            'geofence:id,name'
        ])
        ->select([
            'id', 'admin_id', 'employee_id', 'geofence_id',
            'date', 'check_in', 'check_out', 'status'
        ])
        ->where('admin_id', $adminId)
        ->where('date', $todayStr)
        ->get()->map(function($a){ $a->attendance_type = 'normal'; return $a; });

        // Base query - Outside
        $outsideRecords = OutsideAttendance::with([
            'employee:id,admin_id,name,email'
        ])
        ->select([
            'id', 'admin_id', 'employee_id',
            'date', 'check_in', 'check_out', 'checkin_location', 'reason', 'status'
        ])
        ->where('admin_id', $adminId)
        ->where('date', $todayStr)
        ->get()->map(function($a){ $a->attendance_type = 'outside'; return $a; });

        $rawAttendances = $normalRecords->concat($outsideRecords);
        $attendances = $this->groupAttendancesByEmployeeAndDate($rawAttendances, false)
            ->sortByDesc('check_in')
            ->values();

        $csvFileName = 'todays_attendances_' . date('Y-m-d_H-i-s') . '.csv';

        $headers = [
            "Content-type"        => "text/csv",
            "Content-Disposition" => "attachment; filename=$csvFileName",
            "Pragma"              => "no-cache",
            "Cache-Control"       => "must-revalidate, post-check=0, pre-check=0",
            "Expires"             => "0"
        ];

        $callback = function () use ($attendances) {
            $file = fopen('php://output', 'w');
            
            // CSV Header
            fputcsv($file, [
                'Type',
                'Name', 
                'Email', 
                'Date', 
                'Check In', 
                'Check Out', 
                'Total Hours', 
                'Location/Reason'
            ]);

            foreach ($attendances as $attendance) {
                $checkIn = $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in) : null;
                $checkOut = $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out) : null;
                
                $totalHours = $attendance->total_hours_formatted ?? ($checkIn && $checkOut ? $checkIn->diff($checkOut)->format('%H:%I:%S') : 'N/A');

                $location = $attendance->attendance_type == 'normal' 
                    ? ($attendance->geofence->name ?? 'N/A') 
                    : ($attendance->checkin_location ?? $attendance->reason ?? 'Outside');

                fputcsv($file, [
                    ucfirst($attendance->attendance_type),
                    $attendance->employee->name ?? 'N/A',
                    $attendance->employee->email ?? 'N/A',
                    \Carbon\Carbon::parse($attendance->date)->format('d/m/Y'),
                    $checkIn ? $checkIn->format('h:i A') : 'N/A',
                    $checkOut ? $checkOut->format('h:i A') : 'N/A',
                    $totalHours,
                    $location
                ]);
            }

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function deleteAttendances(Request $request)
    {
        $adminId = auth()->id();

        // Get geofences for filter
        $geofences = Geofence::where('admin_id', $adminId)->get();

        $attendances = collect();
        $fromDate = null;
        $toDate = null;
        $selectedGeofence = null;

        // If form is submitted with dates
        if ($request->filled('from_date') && $request->filled('to_date')) {
            $fromDate = $request->from_date;
            $toDate = $request->to_date;
            $selectedGeofence = $request->geofence;

            // Validate that from_date is not after to_date
            if (strtotime($fromDate) > strtotime($toDate)) {
                return redirect()->back()->with('error', 'From date cannot be after To date.');
            }

            // Build query
            $normalQuery = Attendance::with(['employee', 'geofence'])
                ->where('admin_id', $adminId)
                ->whereBetween('date', [$fromDate, $toDate]);

            $outsideQuery = OutsideAttendance::with(['employee'])
                ->where('admin_id', $adminId)
                ->whereBetween('date', [$fromDate, $toDate]);

            // Filter by geofence if selected
            if ($request->filled('geofence')) {
                $normalQuery->where('geofence_id', $request->geofence);
                $outsideQuery->whereRaw('1 = 0');
            }

            // Filter by employee name if provided
            if ($request->filled('employee_name')) {
                $employeeFilter = function ($q) use ($request, $adminId) {
                    $q->where('admin_id', $adminId)->where('name', 'like', '%' . $request->employee_name . '%');
                };
                $normalQuery->whereHas('employee', $employeeFilter);
                $outsideQuery->whereHas('employee', $employeeFilter);
            }

            $attendances = $normalQuery->get()->map(function($a){ $a->attendance_type = 'normal'; return $a; })
                ->concat($outsideQuery->get()->map(function($a){ $a->attendance_type = 'outside'; return $a; }))
                ->sortByDesc('date');
        }

        return view('admin.attendance.delete', compact('attendances', 'fromDate', 'toDate', 'geofences', 'selectedGeofence'));
    }

    public function bulkDeleteAttendances(Request $request)
    {
        $request->validate([
            'from_date' => 'required|date',
            'to_date' => 'required|date|after_or_equal:from_date',
        ]);

        $adminId = auth()->id();

        // Build delete query for Normal Attendance
        $normalQuery = Attendance::where('admin_id', $adminId)
            ->whereBetween('date', [$request->from_date, $request->to_date]);

        // Build delete query for Outside Attendance
        $outsideQuery = OutsideAttendance::where('admin_id', $adminId)
            ->whereBetween('date', [$request->from_date, $request->to_date]);

        // Filter by geofence if selected (only affects Normal Attendance)
        if ($request->filled('geofence')) {
            if ($request->geofence === 'outside') {
                $normalQuery->whereRaw('1 = 0');
            } else {
                $normalQuery->where('geofence_id', $request->geofence);
                // If geofence is specified, we DON'T delete outside attendances 
                // because they are never tied to a geofence.
                $outsideQuery->whereRaw('1 = 0');
            }
        }

        // Filter by employee name if provided
        if ($request->filled('employee_name')) {
            $employeeFilter = function ($q) use ($request, $adminId) {
                $q->where('admin_id', $adminId)
                    ->where('name', 'like', '%' . $request->employee_name . '%');
            };
            $normalQuery->whereHas('employee', $employeeFilter);
            $outsideQuery->whereHas('employee', $employeeFilter);
        }

        $count = $normalQuery->count() + $outsideQuery->count();
        $normalQuery->delete();
        $outsideQuery->delete();

        return redirect()->route('admin.attendances.delete')
            ->with('success', "Successfully deleted {$count} attendance record(s).");
    }

    /**
     * Group attendance records by employee and date, calculating cumulative duty hours.
     */
    private function groupAttendancesByEmployeeAndDate($attendances, $aggregateUsages = false)
    {
        return $attendances->groupBy(function ($att) {
            $dateStr = is_string($att->date) ? substr($att->date, 0, 10) : ($att->date ? $att->date->format('Y-m-d') : 'unknown');
            return $att->employee_id . '_' . $dateStr;
        })->map(function ($group) use ($aggregateUsages) {
            $sorted = $group->sortBy(function ($att) {
                return is_string($att->check_in) ? $att->check_in : ($att->check_in ? $att->check_in->toDateTimeString() : '00:00:00');
            })->values();

            $firstSession = $sorted->first();
            $lastSession = $sorted->last();

            $hasActiveSession = $sorted->contains(function ($att) {
                return empty($att->check_out);
            });

            $earliestCheckIn = $firstSession->check_in;
            $latestCheckOut = $hasActiveSession ? null : $lastSession->check_out;

            $totalWorkedSeconds = 0;
            $hasCompletedSession = false;
            $hasPendingCheckOut = false;

            foreach ($sorted as $att) {
                if ($att->check_in && $att->check_out) {
                    $inTime = is_numeric($att->check_in) ? (int)$att->check_in : strtotime((string)$att->check_in);
                    $outTime = is_numeric($att->check_out) ? (int)$att->check_out : strtotime((string)$att->check_out);
                    if ($inTime && $outTime) {
                        $totalWorkedSeconds += abs($outTime - $inTime);
                        $hasCompletedSession = true;
                    }
                } elseif ($att->check_in && !$att->check_out) {
                    $hasPendingCheckOut = true;
                }
            }

            $hours = (int) floor($totalWorkedSeconds / 3600);
            $mins = (int) floor(($totalWorkedSeconds % 3600) / 60);
            $secs = (int) ($totalWorkedSeconds % 60);
            $formattedTotalHours = sprintf('%02d:%02d:%02d', $hours, $mins, $secs);

            $hasSuperadminCheckout = $sorted->contains(function ($att) {
                return (bool) ($att->superadmin_checked_out ?? false);
            });

            $merged = clone $lastSession;
            $merged->check_in = $earliestCheckIn;
            $merged->check_out = $latestCheckOut;
            $merged->check_in_photo = $firstSession->check_in_photo;
            $merged->check_out_photo = $lastSession->check_out_photo;
            $merged->total_hours_formatted = $hasCompletedSession ? $formattedTotalHours : ($hasPendingCheckOut ? '--:--:--' : 'N/A');
            $merged->total_worked_seconds = $totalWorkedSeconds;
            $merged->punches_count = $sorted->count();
            $merged->sessions = $sorted;
            $merged->superadmin_checked_out = $hasSuperadminCheckout;
            $merged->app_usages = ($aggregateUsages && !$hasSuperadminCheckout) ? $this->aggregateAppUsagesAcrossSessions($sorted) : null;

            return $merged;
        })->values();
    }

    /**
     * Efficiently loads and aggregates app_usages only for the paginated slice of attendances.
     */
    private function hydrateAppUsagesForPage($items)
    {
        if ($items->isEmpty()) {
            return;
        }

        $normalIds = [];
        $outsideIds = [];

        foreach ($items as $item) {
            $sessions = !empty($item->sessions) ? $item->sessions : collect([$item]);
            foreach ($sessions as $session) {
                if (($session->attendance_type ?? 'normal') === 'outside') {
                    $outsideIds[] = $session->id;
                } else {
                    $normalIds[] = $session->id;
                }
            }
        }

        $normalUsages = !empty($normalIds)
            ? Attendance::whereIn('id', array_unique($normalIds))->whereNotNull('app_usages')->pluck('app_usages', 'id')
            : collect();

        $outsideUsages = !empty($outsideIds)
            ? OutsideAttendance::whereIn('id', array_unique($outsideIds))->whereNotNull('app_usages')->pluck('app_usages', 'id')
            : collect();

        foreach ($items as $item) {
            $sessions = !empty($item->sessions) ? $item->sessions : collect([$item]);
            if (!empty($item->superadmin_checked_out)) {
                foreach ($sessions as $session) {
                    $session->app_usages = null;
                }
                $item->app_usages = null;
                continue;
            }
            foreach ($sessions as $session) {
                if (($session->attendance_type ?? 'normal') === 'outside') {
                    $session->app_usages = $outsideUsages->get($session->id);
                } else {
                    $session->app_usages = $normalUsages->get($session->id);
                }
            }
            $item->app_usages = $this->aggregateAppUsagesAcrossSessions($sessions);
        }
    }

    /**
     * Aggregate and sum app usages across multiple daily attendance punches/sessions.
     */
    private function aggregateAppUsagesAcrossSessions($sessions)
    {
        $summaryMap = [];
        $v2AppsMap = [];
        $hasV2 = false;
        $lunchStart = null;
        $lunchEnd = null;
        $attendanceDate = null;
        $hasAnyUsage = false;

        foreach ($sessions as $session) {
            if (empty($attendanceDate) && !empty($session->date)) {
                $attendanceDate = is_string($session->date) ? substr($session->date, 0, 10) : $session->date->format('Y-m-d');
            }
            if ($session->relationLoaded('geofence') && $session->geofence) {
                if (empty($lunchStart) && !empty($session->geofence->lunch_start_time)) {
                    $lunchStart = $session->geofence->lunch_start_time;
                }
                if (empty($lunchEnd) && !empty($session->geofence->lunch_end_time)) {
                    $lunchEnd = $session->geofence->lunch_end_time;
                }
            }

            $usages = $session->app_usages;
            if (empty($usages)) continue;

            if (is_string($usages)) {
                $decoded = json_decode($usages, true);
                $usages = is_array($decoded) ? $decoded : null;
            }
            if (empty($usages)) continue;

            $hasAnyUsage = true;

            if (empty($lunchStart) && !empty($usages['lunch_start_time'])) {
                $lunchStart = $usages['lunch_start_time'];
            }
            if (empty($lunchEnd) && !empty($usages['lunch_end_time'])) {
                $lunchEnd = $usages['lunch_end_time'];
            }

            if (isset($usages['apps']) || ($usages['version'] ?? 1) >= 2) {
                $hasV2 = true;
                foreach ($usages['apps'] ?? [] as $app) {
                    $pkg = $app['package_name'] ?? ($app['app_name'] ?? 'unknown');
                    $name = $app['app_name'] ?? $pkg;
                    if (!isset($v2AppsMap[$pkg])) {
                        $v2AppsMap[$pkg] = [
                            'package_name' => $pkg,
                            'app_name' => $name,
                            'sessions_map' => [],
                        ];
                    }
                    foreach ($app['sessions'] ?? [] as $sess) {
                        $key = ($sess['start_time'] ?? '') . '|' . ($sess['end_time'] ?? '');
                        if ($key !== '|') {
                            $v2AppsMap[$pkg]['sessions_map'][$key] = $sess;
                        }
                    }
                }
                continue;
            }

            $beforeList = $usages['before_lunch'] ?? [];
            $afterList = $usages['after_lunch'] ?? [];

            // Support legacy flat list if before/after not split
            if (empty($beforeList) && empty($afterList) && is_array($usages) && !isset($usages['summary'])) {
                $beforeList = $usages;
            }

            foreach ($beforeList as $app) {
                $pkg = $app['package_name'] ?? ($app['app_name'] ?? 'unknown');
                $name = $app['app_name'] ?? $pkg;
                $sec = (int) ($app['usage_seconds'] ?? ($app['before_lunch_seconds'] ?? 0));
                if ($sec <= 0) continue;

                if (!isset($summaryMap[$pkg])) {
                    $summaryMap[$pkg] = [
                        'package_name' => $pkg,
                        'app_name' => $name,
                        'before_lunch_seconds' => 0,
                        'after_lunch_seconds' => 0,
                        'total_seconds' => 0,
                    ];
                }
                $summaryMap[$pkg]['before_lunch_seconds'] += $sec;
                $summaryMap[$pkg]['total_seconds'] += $sec;
            }

            foreach ($afterList as $app) {
                $pkg = $app['package_name'] ?? ($app['app_name'] ?? 'unknown');
                $name = $app['app_name'] ?? $pkg;
                $sec = (int) ($app['usage_seconds'] ?? ($app['after_lunch_seconds'] ?? 0));
                if ($sec <= 0) continue;

                if (!isset($summaryMap[$pkg])) {
                    $summaryMap[$pkg] = [
                        'package_name' => $pkg,
                        'app_name' => $name,
                        'before_lunch_seconds' => 0,
                        'after_lunch_seconds' => 0,
                        'total_seconds' => 0,
                    ];
                }
                $summaryMap[$pkg]['after_lunch_seconds'] += $sec;
                $summaryMap[$pkg]['total_seconds'] += $sec;
            }
        }

        if (!$hasAnyUsage && empty($summaryMap) && empty($v2AppsMap)) {
            return null;
        }

        if ($hasV2) {
            $lunchStartTs = ($attendanceDate && $lunchStart) ? strtotime($attendanceDate . ' ' . $lunchStart) : null;
            $lunchEndTs = ($attendanceDate && $lunchEnd) ? strtotime($attendanceDate . ' ' . $lunchEnd) : null;
            $hasValidLunch = $lunchStartTs && $lunchEndTs && $lunchEndTs > $lunchStartTs;

            $finalApps = [];
            $totalTrackedSeconds = 0;
            $lunchTrackedSeconds = 0;

            foreach ($v2AppsMap as $pkg => $data) {
                $appSessions = array_values($data['sessions_map']);
                usort($appSessions, fn($a, $b) => strcmp($a['start_time'] ?? '', $b['start_time'] ?? ''));

                $appTotalSec = 0;
                $appLunchSec = 0;
                foreach ($appSessions as &$s) {
                    $sec = (int) ($s['duration_seconds'] ?? 0);
                    $appTotalSec += $sec;
                    $s['duration_formatted'] = $this->formatSeconds($sec);

                    $overlapSec = 0;
                    if ($hasValidLunch && !empty($s['start_time']) && !empty($s['end_time'])) {
                        $sStart = strtotime($s['start_time']);
                        $sEnd = strtotime($s['end_time']);
                        if ($sStart && $sEnd && $sEnd > $sStart) {
                            $overlapStart = max($sStart, $lunchStartTs);
                            $overlapEnd = min($sEnd, $lunchEndTs);
                            if ($overlapEnd > $overlapStart) {
                                $overlapSec = $overlapEnd - $overlapStart;
                            }
                        }
                    }
                    $s['is_during_lunch'] = $overlapSec > 0;
                    $s['lunch_overlap_seconds'] = $overlapSec;
                    $appLunchSec += $overlapSec;
                }
                unset($s);

                $totalTrackedSeconds += $appTotalSec;
                $lunchTrackedSeconds += $appLunchSec;

                $finalApps[] = [
                    'package_name' => $pkg,
                    'app_name' => $data['app_name'],
                    'total_seconds' => $appTotalSec,
                    'total_formatted' => $this->formatSeconds($appTotalSec),
                    'lunch_seconds' => $appLunchSec,
                    'lunch_formatted' => $this->formatSeconds($appLunchSec),
                    'sessions_count' => count($appSessions),
                    'sessions' => $appSessions,
                ];
            }

            usort($finalApps, fn($a, $b) => $b['total_seconds'] <=> $a['total_seconds']);
            $netTrackedSeconds = max(0, $totalTrackedSeconds - $lunchTrackedSeconds);

            return [
                'version' => 2,
                'apps' => $finalApps,
                'summary' => $finalApps,
                'total_tracked_seconds' => $totalTrackedSeconds,
                'total_tracked_formatted' => $this->formatSeconds($totalTrackedSeconds),
                'lunch_tracked_seconds' => $lunchTrackedSeconds,
                'lunch_tracked_formatted' => $this->formatSeconds($lunchTrackedSeconds),
                'net_tracked_seconds' => $netTrackedSeconds,
                'net_tracked_formatted' => $this->formatSeconds($netTrackedSeconds),
                'lunch_start_time' => $lunchStart,
                'lunch_end_time' => $lunchEnd,
            ];
        }

        $finalBeforeList = [];
        $finalAfterList = [];
        $finalSummaryList = [];

        foreach ($summaryMap as $pkg => $data) {
            $bSec = $data['before_lunch_seconds'];
            $aSec = $data['after_lunch_seconds'];
            $tot = $data['total_seconds'];
            $name = $data['app_name'];

            if ($bSec > 0) {
                $finalBeforeList[] = [
                    'package_name' => $pkg,
                    'app_name' => $name,
                    'usage_seconds' => $bSec,
                    'usage_formatted' => $this->formatSeconds($bSec),
                ];
            }

            if ($aSec > 0) {
                $finalAfterList[] = [
                    'package_name' => $pkg,
                    'app_name' => $name,
                    'usage_seconds' => $aSec,
                    'usage_formatted' => $this->formatSeconds($aSec),
                ];
            }

            $finalSummaryList[] = [
                'package_name' => $pkg,
                'app_name' => $name,
                'before_lunch_seconds' => $bSec,
                'before_lunch_formatted' => $this->formatSeconds($bSec),
                'after_lunch_seconds' => $aSec,
                'after_lunch_formatted' => $this->formatSeconds($aSec),
                'total_seconds' => $tot,
                'total_formatted' => $this->formatSeconds($tot),
            ];
        }

        usort($finalBeforeList, fn($a, $b) => $b['usage_seconds'] <=> $a['usage_seconds']);
        usort($finalAfterList, fn($a, $b) => $b['usage_seconds'] <=> $a['usage_seconds']);
        usort($finalSummaryList, fn($a, $b) => $b['total_seconds'] <=> $a['total_seconds']);

        $totalTrackedSeconds = array_sum(array_column($finalSummaryList, 'total_seconds'));

        return [
            'before_lunch' => $finalBeforeList,
            'after_lunch' => $finalAfterList,
            'summary' => $finalSummaryList,
            'total_tracked_seconds' => $totalTrackedSeconds,
            'total_tracked_formatted' => $this->formatSeconds($totalTrackedSeconds),
            'lunch_start_time' => $lunchStart,
            'lunch_end_time' => $lunchEnd,
        ];
    }

    private function formatSeconds($sec)
    {
        $sec = max(0, (int) $sec);
        $h = (int) floor($sec / 3600);
        $m = (int) floor(($sec % 3600) / 60);
        $s = $sec % 60;
        if ($h > 0) {
            return "{$h}h {$m}m {$s}s";
        }
        if ($m > 0) {
            return "{$m}m {$s}s";
        }
        return "{$s}s";
    }

    /**
     * Fetch individual attendance session details for Superadmin editing.
     */
    public function getEditData(Request $request)
    {
        if (!$request->session()->has('superadmin_impersonating') || !Auth::guard('admin')->check()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $adminId = auth()->id();
        $sessionsInput = json_decode($request->query('sessions', '[]'), true);
        if (!is_array($sessionsInput) || empty($sessionsInput)) {
            return response()->json(['sessions' => []]);
        }

        $results = [];
        foreach ($sessionsInput as $item) {
            $id = $item['id'] ?? null;
            $type = $item['type'] ?? 'normal';
            if (!$id) continue;

            if ($type === 'outside') {
                $record = OutsideAttendance::where('admin_id', $adminId)->find($id);
                $siteName = $record ? ($record->checkin_location ?: ($record->reason ?: 'Outside')) : 'Outside';
            } else {
                $record = Attendance::with('geofence:id,name')->where('admin_id', $adminId)->find($id);
                $siteName = $record && $record->geofence ? $record->geofence->name : 'N/A';
            }

            if (!$record) continue;

            $checkIn = $record->check_in ? \Carbon\Carbon::parse($record->check_in) : null;
            $checkOut = $record->check_out ? \Carbon\Carbon::parse($record->check_out) : null;

            $results[] = [
                'id' => $record->id,
                'type' => $type,
                'site_name' => $siteName,
                'date' => $record->date ? \Carbon\Carbon::parse($record->date)->format('Y-m-d') : ($checkIn ? $checkIn->format('Y-m-d') : ''),
                'check_in_date' => $checkIn ? $checkIn->format('Y-m-d') : '',
                'check_in_time' => $checkIn ? $checkIn->format('H:i:s') : '',
                'check_in_lat' => $record->check_in_lat ?? '',
                'check_in_lng' => $record->check_in_lng ?? '',
                'check_in_photo_url' => $record->check_in_photo ? Storage::url($record->check_in_photo) : null,
                'check_out_date' => $checkOut ? $checkOut->format('Y-m-d') : '',
                'check_out_time' => $checkOut ? $checkOut->format('H:i:s') : '',
                'check_out_lat' => $record->check_out_lat ?? '',
                'check_out_lng' => $record->check_out_lng ?? '',
                'check_out_photo_url' => $record->check_out_photo ? Storage::url($record->check_out_photo) : null,
            ];
        }

        return response()->json(['sessions' => $results]);
    }

    /**
     * Update an individual attendance record (Superadmin impersonation only).
     */
    public function updateRecord(Request $request)
    {
        if (!$request->session()->has('superadmin_impersonating') || !Auth::guard('admin')->check()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'id' => 'required|integer',
            'type' => 'required|in:normal,outside',
            'check_in_date' => 'required|date',
            'check_in_time' => 'required|string',
            'check_in_lat' => 'nullable|numeric|between:-90,90',
            'check_in_lng' => 'nullable|numeric|between:-180,180',
            'check_in_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_check_in_photo' => 'nullable|boolean',
            'check_out_date' => 'nullable|date',
            'check_out_time' => 'nullable|string',
            'check_out_lat' => 'nullable|numeric|between:-90,90',
            'check_out_lng' => 'nullable|numeric|between:-180,180',
            'check_out_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'remove_check_out_photo' => 'nullable|boolean',
        ]);

        $adminId = auth()->id();

        $record = $validated['type'] === 'outside'
            ? OutsideAttendance::where('admin_id', $adminId)->findOrFail($validated['id'])
            : Attendance::where('admin_id', $adminId)->findOrFail($validated['id']);

        $checkIn = \Carbon\Carbon::parse($validated['check_in_date'] . ' ' . $validated['check_in_time']);

        $checkOut = null;
        if (!empty($validated['check_out_date']) && !empty($validated['check_out_time'])) {
            $checkOut = \Carbon\Carbon::parse($validated['check_out_date'] . ' ' . $validated['check_out_time']);
        } elseif (!empty($validated['check_out_date'])) {
            $checkOut = \Carbon\Carbon::parse($validated['check_out_date'] . ' 00:00:00');
        }

        $superadminCheckedOut = (bool) ($record->superadmin_checked_out ?? false);
        if ($checkOut === null) {
            $superadminCheckedOut = false;
        } elseif (empty($record->check_out) || !$checkOut->equalTo(\Carbon\Carbon::parse($record->check_out))) {
            $superadminCheckedOut = true;
        }

        $updateData = [
            'date' => $checkIn->toDateString(),
            'check_in' => $checkIn,
            'check_in_lat' => $request->filled('check_in_lat') ? $validated['check_in_lat'] : null,
            'check_in_lng' => $request->filled('check_in_lng') ? $validated['check_in_lng'] : null,
            'check_out' => $checkOut,
            'check_out_lat' => $request->filled('check_out_lat') ? $validated['check_out_lat'] : null,
            'check_out_lng' => $request->filled('check_out_lng') ? $validated['check_out_lng'] : null,
            'superadmin_checked_out' => $superadminCheckedOut,
        ];

        // Handle check-in photo replacement or removal
        if ($request->hasFile('check_in_photo')) {
            if ($record->check_in_photo && Storage::disk('public')->exists($record->check_in_photo)) {
                Storage::disk('public')->delete($record->check_in_photo);
            }
            $updateData['check_in_photo'] = $request->file('check_in_photo')->store('attendance-photos', 'public');
        } elseif ($request->boolean('remove_check_in_photo')) {
            if ($record->check_in_photo && Storage::disk('public')->exists($record->check_in_photo)) {
                Storage::disk('public')->delete($record->check_in_photo);
            }
            $updateData['check_in_photo'] = null;
        }

        // Handle check-out photo replacement or removal
        if ($request->hasFile('check_out_photo')) {
            if ($record->check_out_photo && Storage::disk('public')->exists($record->check_out_photo)) {
                Storage::disk('public')->delete($record->check_out_photo);
            }
            $updateData['check_out_photo'] = $request->file('check_out_photo')->store('attendance-photos', 'public');
        } elseif ($request->boolean('remove_check_out_photo')) {
            if ($record->check_out_photo && Storage::disk('public')->exists($record->check_out_photo)) {
                Storage::disk('public')->delete($record->check_out_photo);
            }
            $updateData['check_out_photo'] = null;
        }

        $record->update($updateData);

        return response()->json([
            'message' => 'Attendance record updated successfully.',
        ]);
    }

    /**
     * Store a new attendance record (Superadmin impersonation only).
     */
    public function storeRecord(Request $request)
    {
        if (!$request->session()->has('superadmin_impersonating') || !Auth::guard('admin')->check()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $adminId = auth()->id();

        $validated = $request->validate([
            'employee_id' => 'required|integer',
            'type' => 'required|in:normal,outside',
            'geofence_id' => 'required_if:type,normal|nullable|integer',
            'checkin_location' => 'nullable|string|max:255',
            'checkout_location' => 'nullable|string|max:255',
            'reason' => 'nullable|string|max:1000',
            'check_in_date' => 'required|date',
            'check_in_time' => 'required|string',
            'check_in_lat' => 'nullable|numeric|between:-90,90',
            'check_in_lng' => 'nullable|numeric|between:-180,180',
            'check_in_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
            'check_out_date' => 'nullable|date',
            'check_out_time' => 'nullable|string',
            'check_out_lat' => 'nullable|numeric|between:-90,90',
            'check_out_lng' => 'nullable|numeric|between:-180,180',
            'check_out_photo' => 'nullable|image|mimes:jpeg,png,jpg,webp|max:5120',
        ]);

        // Ensure employee belongs to this organization
        $employee = User::where('role', 'employee')
            ->where('admin_id', $adminId)
            ->findOrFail($validated['employee_id']);

        $checkIn = \Carbon\Carbon::parse($validated['check_in_date'] . ' ' . $validated['check_in_time']);

        $checkOut = null;
        if (!empty($validated['check_out_date']) && !empty($validated['check_out_time'])) {
            $checkOut = \Carbon\Carbon::parse($validated['check_out_date'] . ' ' . $validated['check_out_time']);
        } elseif (!empty($validated['check_out_date'])) {
            $checkOut = \Carbon\Carbon::parse($validated['check_out_date'] . ' 00:00:00');
        }

        $checkInPhotoPath = $request->hasFile('check_in_photo')
            ? $request->file('check_in_photo')->store('attendance-photos', 'public')
            : null;

        $checkOutPhotoPath = $request->hasFile('check_out_photo')
            ? $request->file('check_out_photo')->store('attendance-photos', 'public')
            : null;

        $commonData = [
            'admin_id' => $adminId,
            'employee_id' => $employee->id,
            'date' => $checkIn->toDateString(),
            'check_in' => $checkIn,
            'check_in_lat' => $request->filled('check_in_lat') ? $validated['check_in_lat'] : null,
            'check_in_lng' => $request->filled('check_in_lng') ? $validated['check_in_lng'] : null,
            'check_in_photo' => $checkInPhotoPath,
            'check_out' => $checkOut,
            'check_out_lat' => $request->filled('check_out_lat') ? $validated['check_out_lat'] : null,
            'check_out_lng' => $request->filled('check_out_lng') ? $validated['check_out_lng'] : null,
            'check_out_photo' => $checkOutPhotoPath,
            'status' => 'present',
            'superadmin_checked_out' => $checkOut !== null,
        ];

        if ($validated['type'] === 'outside') {
            OutsideAttendance::create(array_merge($commonData, [
                'checkin_location' => $validated['checkin_location'] ?? ($commonData['check_in_lat'] && $commonData['check_in_lng'] ? "{$commonData['check_in_lat']}, {$commonData['check_in_lng']}" : 'Outside'),
                'checkout_location' => $validated['checkout_location'] ?? null,
                'reason' => $validated['reason'] ?? null,
            ]));
        } else {
            $geofence = Geofence::where('admin_id', $adminId)->findOrFail($validated['geofence_id']);
            Attendance::create(array_merge($commonData, [
                'geofence_id' => $geofence->id,
            ]));
        }

        return response()->json([
            'message' => 'Attendance record added successfully.',
        ]);
    }

    /**
     * Delete an individual attendance punch record (Superadmin impersonation only).
     */
    public function deleteRecord(Request $request)
    {
        if (!$request->session()->has('superadmin_impersonating') || !Auth::guard('admin')->check()) {
            return response()->json(['message' => 'Unauthorized.'], 403);
        }

        $validated = $request->validate([
            'id' => 'required|integer',
            'type' => 'required|in:normal,outside',
        ]);

        $adminId = auth()->id();

        $record = $validated['type'] === 'outside'
            ? OutsideAttendance::where('admin_id', $adminId)->findOrFail($validated['id'])
            : Attendance::where('admin_id', $adminId)->findOrFail($validated['id']);

        if ($record->check_in_photo && Storage::disk('public')->exists($record->check_in_photo)) {
            Storage::disk('public')->delete($record->check_in_photo);
        }
        if ($record->check_out_photo && Storage::disk('public')->exists($record->check_out_photo)) {
            Storage::disk('public')->delete($record->check_out_photo);
        }

        $record->delete();

        return response()->json([
            'message' => 'Attendance punch deleted successfully.',
        ]);
    }
}
