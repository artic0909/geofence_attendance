@extends('admin.layout')
@section('header_title', 'All Attendances')

@section('content')
@push('styles')
<link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" />

@endpush
<div class="page-heading">
  <div class="page-heading-copy">
    <span class="page-icon"><i class="bi bi-clock-history" aria-hidden="true"></i></span>
    <div>
      <p class="eyebrow mb-1">Reports</p>
      <h1 class="h3 mb-1">All Attendances</h1>
      <p class="text-muted mb-0">Welcome to Site Sync <span class="fw-bold text-primary text-capitalize">{{ auth()->user()->name }}</span> Panel</p>
    </div>
  </div>
  <div class="heading-actions d-flex align-items-center gap-2">
    @if(session('superadmin_impersonating') && auth('admin')->check())
      <button type="button" class="btn btn-primary btn-sm d-flex align-items-center shadow-sm" onclick="openSuperadminAddModal()">
        <i class="bi bi-plus-circle me-1" aria-hidden="true"></i> Add Attendance
      </button>
    @endif
    <a href="{{ route('admin.attendances.export') }}" class="btn btn-success btn-sm d-flex align-items-center"><i class="bi bi-file-earmark-excel me-1" aria-hidden="true"></i> Export Excel</a>
  </div>
</div>

<section class="panel mt-3 mb-4">
  <div class="panel-header">
    <div>
      <h2 class="h5 mb-1 section-title"><i class="bi bi-funnel" aria-hidden="true"></i><span>Filter Search</span></h2>
    </div>
  </div>
  <div class="panel-body p-4">
    <form method="GET" id="filterForm" action="{{ route('admin.attendances') }}" class="row g-3 align-items-end">
        <div class="col-md-3">
            <label for="geofence" class="form-label fw-bold small">Site / Geofence</label>
            <select name="geofence" id="geofence" class="form-select select2">
                <option value="" {{ request('geofence') == '' ? 'selected' : '' }}>ALL</option>
                @foreach($geofences as $geofence)
                <option value="{{ $geofence->id }}" {{ request('geofence') == $geofence->id ? 'selected' : '' }}>
                    {{ $geofence->name }}
                </option>
                @endforeach
                <option value="outside" {{ request('geofence') == 'outside' ? 'selected' : '' }}>Outside</option>
            </select>
        </div>

        <div class="col-md-3">
            <label for="from_date" class="form-label fw-bold small">From Date</label>
            <input type="date" name="from_date" id="from_date" class="form-control" value="{{ request('from_date') }}">
        </div>

        <div class="col-md-3">
            <label for="to_date" class="form-label fw-bold small">To Date</label>
            <input type="date" name="to_date" id="to_date" class="form-control" value="{{ request('to_date') }}">
        </div>

        <div class="col-md-3">
            <label for="employee_name" class="form-label fw-bold small">Employee Name</label>
            <input type="text" name="employee_name" id="employee_name" class="form-control" placeholder="Optional" value="{{ request('employee_name') }}">
        </div>

        <div class="col-12 d-flex justify-content-end gap-2 mt-4">
            <a href="{{ route('admin.attendances') }}" class="btn btn-light">Reset</a>
            <button type="submit" id="filterBtn" class="btn btn-primary d-flex align-items-center">
                <i class="bi bi-funnel me-1"></i> Filter Search
            </button>
        </div>
    </form>
  </div>
</section>

<section class="panel">
  <div class="panel-header">
    <div>
      <h2 class="h5 mb-1 section-title"><i class="bi bi-list-ul" aria-hidden="true"></i><span>Attendance Log</span></h2>
    </div>
  </div>
  <div class="table-responsive">
    @if($recent_attendances->count() > 0)
        <table class="table align-middle mb-0">
            <thead>
                <tr>
                    <th scope="col">SL</th>
                    <th scope="col">Type</th>
                    <th scope="col">Employee</th>
                    <th scope="col">Date</th>
                    <th scope="col">Check In</th>
                    <th scope="col">Check Out</th>
                    <th scope="col">Hours</th>
                    <th scope="col">Location</th>
                    <th scope="col" class="text-end">Action</th>
                </tr>
            </thead>
            <tbody>
                @foreach($recent_attendances as $attendance)
                <tr class="{{ !empty($attendance->superadmin_checked_out) ? 'superadmin-checkout-row' : '' }}">
                    <td>{{ ($recent_attendances->currentPage() - 1) * $recent_attendances->perPage() + $loop->iteration }}</td>
                    <td>
                        <span class="badge {{ $attendance->attendance_type == 'outside' ? 'text-bg-warning' : 'text-bg-success' }}">
                            {{ ucfirst($attendance->attendance_type) }}
                        </span>
                        @php
                            $isSuperadminCheckedOut = !empty($attendance->superadmin_checked_out);
                            $appCount = 0;
                            if (!$isSuperadminCheckedOut && !empty($attendance->app_usages)) {
                                if (isset($attendance->app_usages['apps']) && is_array($attendance->app_usages['apps'])) {
                                    $appCount = count($attendance->app_usages['apps']);
                                } elseif (isset($attendance->app_usages['summary']) && is_array($attendance->app_usages['summary'])) {
                                    $appCount = count($attendance->app_usages['summary']);
                                } elseif (isset($attendance->app_usages['before_lunch']) && is_array($attendance->app_usages['before_lunch'])) {
                                    $appCount = count($attendance->app_usages['before_lunch']);
                                } elseif (is_array($attendance->app_usages) && !isset($attendance->app_usages['summary']) && !isset($attendance->app_usages['before_lunch'])) {
                                    $appCount = count($attendance->app_usages);
                                }
                            }
                            $hasAppUsages = !$isSuperadminCheckedOut && $appCount > 0;
                            $siteName = $attendance->attendance_type == 'normal' 
                                ? ($attendance->geofence->name ?? 'N/A') 
                                : ($attendance->checkin_location ?? 'Outside');
                            $attendanceDateFormatted = $attendance->date ? \Carbon\Carbon::parse($attendance->date)->format('d/m/Y') : 'N/A';
                        @endphp
                        @if($hasAppUsages)
                        <div class="mt-1">
                            <button type="button" class="btn btn-outline-primary btn-sm py-0 px-2 rounded-pill d-inline-flex align-items-center gap-1" style="font-size: 11px;" onclick="showAppUsage('{{ addslashes(optional($attendance->employee)->name ?? 'Employee') }}', {{ json_encode($attendance->app_usages) }}, '{{ addslashes(optional($attendance->employee)->phone ?? '') }}', '{{ addslashes($siteName) }}', '{{ addslashes(optional($attendance->employee)->employee_id ?? '') }}', '{{ $attendanceDateFormatted }}')" title="View App Usage Record">
                                <i class="bi bi-phone"></i> App Usage ({{ $appCount }})
                            </button>
                        </div>
                        @elseif(!$isSuperadminCheckedOut && empty($attendance->check_out) && $attendance->employee->phone_used_restricted)
                        <div class="mt-1">
                            <span class="badge text-bg-secondary bg-opacity-25 text-secondary border border-secondary border-opacity-25" style="font-size: 10px;" title="Phone Restriction Enabled">
                                <i class="bi bi-phone-vibrate me-1"></i> Monitored
                            </span>
                        </div>
                        @endif
                    </td>
                    <td>
                        <div class="fw-bold text-primary">{{ $attendance->employee->name }}</div>
                        <div class="small text-muted">{{ $attendance->employee->email }}</div>
                    </td>
                    <td class="fw-medium">
                        {{ \Carbon\Carbon::parse($attendance->date)->format('d/m/Y') }}
                    </td>
                    <td>
                        <div class="fw-medium">{{ $attendance->check_in ? \Carbon\Carbon::parse($attendance->check_in)->format('h:i A') : '--:--' }}</div>
                        @if($attendance->check_in_photo)
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none mt-1" onclick="showImage('{{ Storage::url($attendance->check_in_photo) }}', 'Check-In Photo: {{ $attendance->employee->name }}')">View Photo</button>
                        @endif
                    </td>
                    <td>
                        <div class="fw-medium">{{ $attendance->check_out ? \Carbon\Carbon::parse($attendance->check_out)->format('h:i A') : '--:--' }}</div>
                        @if($attendance->check_out_photo)
                        <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none mt-1" onclick="showImage('{{ Storage::url($attendance->check_out_photo) }}', 'Check-Out Photo: {{ $attendance->employee->name }}')">View Photo</button>
                        @endif
                    </td>
                    <td>
                        @php
                        if (!empty($attendance->total_hours_formatted)) {
                            $totalHours = $attendance->total_hours_formatted;
                        } elseif ($attendance->check_in && $attendance->check_out) {
                            $checkIn = \Carbon\Carbon::parse($attendance->check_in);
                            $checkOut = \Carbon\Carbon::parse($attendance->check_out);
                            $totalHours = $checkIn->diff($checkOut)->format('%H:%I:%S');
                        } else {
                            $totalHours = '--:--:--';
                        }
                        @endphp
                        <span class="badge bg-light text-dark font-monospace">{{ $totalHours }}</span>
                    </td>
                    <td>
                        @if($attendance->attendance_type == 'normal')
                            <span class="badge bg-light border text-dark">
                                <i class="bi bi-geo-alt me-1 text-muted"></i>
                                {{ $attendance->geofence->name ?? 'N/A' }}
                            </span>
                        @else
                            <div class="d-flex flex-column gap-1 align-items-start">
                                <span class="badge text-bg-warning">
                                    <i class="bi bi-cursor me-1"></i>
                                    {{ $attendance->checkin_location ?? 'Outside' }}
                                </span>
                                @if($attendance->reason)
                                    <button type="button" class="btn btn-outline-warning btn-sm py-0" onclick="showReason('{{ addslashes($attendance->employee->name) }}', '{{ addslashes($attendance->checkin_location ?? 'N/A') }}', '{{ addslashes($attendance->reason) }}')" title="View Reason">
                                        View Reason
                                    </button>
                                @endif
                            </div>
                        @endif
                    </td>
                    <td class="text-end">
                        <div class="d-inline-flex align-items-center justify-content-end gap-1">
                            @if($attendance->check_in && !$attendance->check_out && \Carbon\Carbon::parse($attendance->date)->isToday())
                            <a href="{{ route('admin.employees.track', $attendance->employee) }}" class="btn btn-primary btn-sm" title="Track Live Location">
                                <i class="bi bi-geo-fill me-1"></i> Track
                            </a>
                            @endif
                            @if(session('superadmin_impersonating') && auth('admin')->check())
                                @php
                                    $sessionRefs = ($attendance->sessions ?? collect([$attendance]))->map(function($s) {
                                        return ['id' => $s->id, 'type' => $s->attendance_type ?? 'normal'];
                                    })->values();
                                @endphp
                                <button type="button"
                                        class="btn btn-warning btn-sm"
                                        onclick="openSuperadminEditModal('{{ addslashes(optional($attendance->employee)->name ?? 'Employee') }}', {{ json_encode($sessionRefs) }})"
                                        title="Edit Attendance (Superadmin)">
                                    <i class="bi bi-pencil-square me-1"></i> Edit
                                </button>
                            @endif
                        </div>
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
        
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-center gap-3 px-4 py-3 border-top">
            <div class="d-flex align-items-center gap-2">
                <label for="per_page" class="text-muted small fw-semibold text-nowrap mb-0">Show rows:</label>
                <select name="per_page" id="per_page" class="form-select form-select-sm" style="width: auto; min-width: 85px;" onchange="window.location.href = updateQueryParam('per_page', this.value)">
                    <option value="20" {{ request('per_page', 20) == 20 ? 'selected' : '' }}>20</option>
                    <option value="50" {{ request('per_page') == 50 ? 'selected' : '' }}>50</option>
                    <option value="100" {{ request('per_page') == 100 ? 'selected' : '' }}>100</option>
                    <option value="all" {{ request('per_page') === 'all' ? 'selected' : '' }}>All</option>
                </select>
                <span class="text-muted small">entries per page</span>
            </div>
            <div>
                {{ $recent_attendances->links() }}
            </div>
        </div>
    @else
        <div class="py-5 text-center">
            <div class="d-inline-flex align-items-center justify-content-center bg-light text-muted mb-3 rounded-circle" style="width: 64px; height: 64px;">
                <i class="bi bi-clock-history fs-3"></i>
            </div>
            <h3 class="h5 fw-bold mb-1">No Records Found</h3>
            <p class="text-muted small">No attendances have been found with the current filters.</p>
        </div>
    @endif
  </div>
</section>

@push('scripts')
<script>
    function showImage(imageUrl, title) {
        Swal.fire({
            title: title,
            imageUrl: imageUrl,
            imageWidth: '100%',
            imageAlt: 'Attendance Photo',
            confirmButtonColor: '#0a58ca',
            confirmButtonText: 'Close',
        });
    }

    function showReason(employee, location, reason) {
        Swal.fire({
            title: 'Outside Justification',
            html: `
                <div class="text-start mt-4">
                    <p class="small fw-bold text-muted text-uppercase mb-1">Employee</p>
                    <p class="fw-medium text-primary mb-3">${employee}</p>
                    
                    <p class="small fw-bold text-muted text-uppercase mb-1">Location</p>
                    <p class="fw-medium text-primary mb-3">${location}</p>
                    
                    <div class="p-3 bg-warning bg-opacity-10 border border-warning rounded">
                        <p class="small fw-bold text-warning text-uppercase mb-2">Reason</p>
                        <p class="text-dark fst-italic mb-0">"${reason}"</p>
                    </div>
                </div>
            `,
            confirmButtonColor: '#fd7e14',
            confirmButtonText: 'Close',
        });
    }

    function showAppUsage(employeeName, usages, employeePhone = '', siteName = '', empCode = '', attendanceDate = '') {
        if (typeof employeeName === 'object' && employeeName !== null) {
            const data = employeeName;
            employeeName = data.name || '';
            usages = data.usages || data.app_usages || [];
            employeePhone = data.phone || data.employeePhone || '';
            siteName = data.site || data.siteName || '';
            empCode = data.empCode || data.employee_id || '';
            attendanceDate = data.attendanceDate || data.date || '';
        }
        if (!usages || (Array.isArray(usages) && usages.length === 0) || (typeof usages === 'object' && !Array.isArray(usages) && (!usages.summary || usages.summary.length === 0) && (!usages.before_lunch || usages.before_lunch.length === 0))) {
            Swal.fire({
                title: 'No App Usage Recorded',
                text: 'No external app activity was recorded during this session.',
                icon: 'info',
                confirmButtonColor: '#0a58ca'
            });
            return;
        }

        let isStructured = !Array.isArray(usages) && typeof usages === 'object';
        let summaryList = [];
        let lunchStart = isStructured ? (usages.lunch_start_time || null) : null;
        let lunchEnd = isStructured ? (usages.lunch_end_time || null) : null;

        if (isStructured) {
            summaryList = usages.summary || [];
        } else {
            summaryList = usages.map(app => ({
                app_name: app.app_name || app.package_name,
                package_name: app.package_name || '',
                before_lunch_seconds: app.usage_seconds || 0,
                before_lunch_formatted: app.usage_formatted || ((Math.floor((app.usage_seconds || 0) / 60)) + 'm ' + ((app.usage_seconds || 0) % 60) + 's'),
                after_lunch_seconds: 0,
                after_lunch_formatted: '0s',
                total_seconds: app.usage_seconds || 0,
                total_formatted: app.usage_formatted || ((Math.floor((app.usage_seconds || 0) / 60)) + 'm ' + ((app.usage_seconds || 0) % 60) + 's')
            }));
        }

        let totalBeforeSeconds = summaryList.reduce((acc, curr) => acc + (curr.before_lunch_seconds || 0), 0);
        let totalAfterSeconds = summaryList.reduce((acc, curr) => acc + (curr.after_lunch_seconds || 0), 0);
        let totalAllSeconds = summaryList.reduce((acc, curr) => acc + (curr.total_seconds || 0), 0);

        function fmtSec(sec) {
            let h = Math.floor(sec / 3600);
            let m = Math.floor((sec % 3600) / 60);
            let s = sec % 60;
            if (h > 0) return h + 'h ' + m + 'm';
            if (m > 0) return m + 'm ' + s + 's';
            return s + 's';
        }

        let tableRows = summaryList.map(item => {
            let pct = totalAllSeconds > 0 ? Math.round((item.total_seconds / totalAllSeconds) * 100) : 0;
            return `
                <tr>
                    <td class="align-middle text-start py-2">
                        <div class="fw-bold text-dark fs-7">${item.app_name || item.package_name}</div>
                        <small class="text-muted d-block font-monospace" style="font-size: 10px;">${item.package_name || ''}</small>
                    </td>
                    <td class="align-middle text-center py-2">
                        <span class="badge ${item.before_lunch_seconds > 0 ? 'bg-warning text-dark' : 'bg-light text-muted border'} px-2 py-1" style="font-size: 11px;">
                            ${item.before_lunch_seconds > 0 ? item.before_lunch_formatted : '-'}
                        </span>
                    </td>
                    <td class="align-middle text-center py-2">
                        <span class="badge ${item.after_lunch_seconds > 0 ? 'bg-info text-dark' : 'bg-light text-muted border'} px-2 py-1" style="font-size: 11px;">
                            ${item.after_lunch_seconds > 0 ? item.after_lunch_formatted : '-'}
                        </span>
                    </td>
                    <td class="align-middle text-end py-2">
                        <div class="fw-bold text-dark" style="font-size: 12px;">${item.total_formatted}</div>
                        <div class="progress mt-1 ms-auto" style="height: 4px; width: 65px;">
                            <div class="progress-bar bg-primary" role="progressbar" style="width: ${pct}%" aria-valuenow="${pct}" aria-valuemin="0" aria-valuemax="100"></div>
                        </div>
                    </td>
                </tr>
            `;
        }).join('');

        let lunchInfoHtml = '';
        if (lunchStart && lunchEnd) {
            function formatTime12(tStr) {
                if (!tStr) return '';
                let parts = tStr.split(':');
                if (parts.length < 2) return tStr;
                let h = parseInt(parts[0], 10);
                let m = parts[1];
                let ampm = h >= 12 ? 'PM' : 'AM';
                let h12 = h % 12;
                if (h12 === 0) h12 = 12;
                return (h12 < 10 ? '0' + h12 : h12) + ':' + m + ' ' + ampm;
            }
            lunchInfoHtml = `
                <div class="d-flex align-items-center justify-content-between bg-light border rounded px-3 py-1 mb-3 text-muted small">
                    <span><i class="bi bi-cup-hot me-1 text-warning"></i> Lunch Window: <strong>${formatTime12(lunchStart)} - ${formatTime12(lunchEnd)}</strong></span>
                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25">Tracking Paused During Lunch</span>
                </div>
            `;
        }

        Swal.fire({
            title: `<div class="d-flex align-items-center justify-content-center gap-2"><i class="bi bi-phone text-primary"></i><span>App Usage Breakdown</span></div>`,
            html: `
                <div class="text-start mb-2">
                    <div class="bg-light bg-opacity-75 p-2 rounded-3 border mb-3">
                        <div class="d-flex justify-content-between align-items-center mb-2 pb-2 border-bottom">
                            <div>
                                <div class="small text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">Employee</div>
                                <div class="fw-bold text-primary fs-5">${employeeName}</div>
                            </div>
                            <div class="text-end">
                                <div class="small text-muted text-uppercase fw-bold" style="font-size: 10px; letter-spacing: 0.5px;">Total Tracked Apps</div>
                                <span class="badge bg-dark px-2 py-1">${summaryList.length} Apps</span>
                            </div>
                        </div>

                        <div class="row g-2 text-start pt-1">
                            <div class="col-4">
                                <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size: 9px;"><i class="bi bi-telephone text-primary me-1"></i>Employee Number</div>
                                <div class="fw-semibold text-dark text-truncate" style="font-size: 12px;">${employeePhone || '<span class="text-muted fw-normal fst-italic">N/A</span>'}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size: 9px;"><i class="bi bi-geo-alt-fill text-danger me-1"></i>Attendance Site</div>
                                <div class="fw-semibold text-dark text-truncate" style="font-size: 12px;" title="${siteName || 'N/A'}">${siteName || '<span class="text-muted fw-normal fst-italic">N/A</span>'}</div>
                            </div>
                            <div class="col-4">
                                <div class="small text-muted text-uppercase fw-bold mb-1" style="font-size: 9px;"><i class="bi bi-person-badge text-info me-1"></i>Emp Code</div>
                                <div class="fw-bold text-dark font-monospace text-truncate" style="font-size: 12px;">${empCode || '<span class="text-muted fw-normal fst-italic">N/A</span>'}</div>
                            </div>
                        </div>
                    </div>

                    ${lunchInfoHtml}

                    <div class="row g-2 mb-3 text-center">
                        <div class="col-4">
                            <div class="p-2 border rounded bg-warning bg-opacity-10 border-warning border-opacity-25">
                                <small class="d-block text-muted text-uppercase fw-bold" style="font-size: 9px;">Before Lunch</small>
                                <span class="fw-bold text-dark fs-7">${fmtSec(totalBeforeSeconds)}</span>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-info bg-opacity-10 border-info border-info-opacity-25">
                                <small class="d-block text-muted text-uppercase fw-bold" style="font-size: 9px;">After Lunch</small>
                                <span class="fw-bold text-dark fs-7">${fmtSec(totalAfterSeconds)}</span>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2 border rounded bg-primary bg-opacity-10 border-primary border-opacity-25">
                                <small class="d-block text-primary text-uppercase fw-bold" style="font-size: 9px;">Total Screen Time</small>
                                <span class="fw-bold text-primary fs-7">${fmtSec(totalAllSeconds)}</span>
                            </div>
                        </div>
                    </div>

                    <div class="table-responsive border rounded" style="max-height: 280px; overflow-y: auto;">
                        <table class="table table-sm table-hover align-middle mb-0" style="font-size: 12px;">
                            <thead class="table-light sticky-top">
                                <tr>
                                    <th class="text-start py-2">App Name</th>
                                    <th class="text-center py-2">Before Lunch</th>
                                    <th class="text-center py-2">After Lunch</th>
                                    <th class="text-end py-2">Total Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${tableRows}
                            </tbody>
                        </table>
                    </div>
                </div>
            `,
            width: '640px',
            showCloseButton: true,
            showDenyButton: true,
            confirmButtonColor: '#6c757d',
            confirmButtonText: '<i class="bi bi-x-lg me-1"></i> Close',
            denyButtonColor: '#198754',
            denyButtonText: '<i class="bi bi-file-earmark-excel-fill me-1"></i> Export to Excel',
            didOpen: () => {
                const denyBtn = Swal.getDenyButton();
                if (denyBtn) {
                    denyBtn.onclick = function(e) {
                        e.preventDefault();
                        e.stopPropagation();

                        const origText = denyBtn.innerHTML;
                        denyBtn.innerHTML = '<i class="bi bi-hourglass-split me-1"></i> Exporting...';
                        denyBtn.disabled = true;

                        try {
                            exportAppUsageToExcel({
                                employeeName,
                                usages,
                                employeePhone,
                                siteName,
                                empCode,
                                attendanceDate,
                                lunchStart,
                                lunchEnd,
                                summaryList,
                                totalBeforeSeconds,
                                totalAfterSeconds,
                                totalAllSeconds
                            });
                            denyBtn.innerHTML = '<i class="bi bi-check-circle me-1"></i> Downloaded!';
                        } catch (err) {
                            console.error("Export error:", err);
                            denyBtn.innerHTML = '<i class="bi bi-exclamation-triangle me-1"></i> Failed';
                        }

                        setTimeout(function() {
                            if (denyBtn) {
                                denyBtn.innerHTML = origText;
                                denyBtn.disabled = false;
                            }
                        }, 2000);
                    };
                }
            }
        });
    }

    function exportAppUsageToExcel(data) {
        const {
            employeeName,
            employeePhone,
            siteName,
            empCode,
            attendanceDate,
            lunchStart,
            lunchEnd,
            summaryList,
            totalBeforeSeconds,
            totalAfterSeconds,
            totalAllSeconds
        } = data;

        function fmtSec(sec) {
            let h = Math.floor(sec / 3600);
            let m = Math.floor((sec % 3600) / 60);
            let s = sec % 60;
            if (h > 0) return h + 'h ' + m + 'm';
            if (m > 0) return m + 'm ' + s + 's';
            return s + 's';
        }

        function formatTime12(tStr) {
            if (!tStr) return 'N/A';
            let parts = tStr.split(':');
            if (parts.length < 2) return tStr;
            let h = parseInt(parts[0], 10);
            let m = parts[1];
            let ampm = h >= 12 ? 'PM' : 'AM';
            let h12 = h % 12;
            if (h12 === 0) h12 = 12;
            return (h12 < 10 ? '0' + h12 : h12) + ':' + m + ' ' + ampm;
        }

        const lunchWindowText = (lunchStart && lunchEnd) ? (formatTime12(lunchStart) + ' - ' + formatTime12(lunchEnd)) : 'N/A';

        if (typeof XLSX !== 'undefined') {
            try {
                const aoa = [
                    ["APP USAGE BREAKDOWN REPORT", "", "", "", "", ""],
                    [],
                    ["Employee Name:", employeeName || "N/A", "", "Emp Code:", empCode || "N/A", ""],
                    ["Phone Number:", employeePhone || "N/A", "", "Attendance Site:", siteName || "N/A", ""],
                    ["Attendance Date:", attendanceDate || "N/A", "", "Lunch Window:", lunchWindowText, ""],
                    ["Total Tracked Apps:", summaryList.length + " Apps", "", "Total Screen Time:", fmtSec(totalAllSeconds), ""],
                    [],
                    ["SL", "App Name", "Package Name", "Before Lunch", "After Lunch", "Total Time"]
                ];

                summaryList.forEach((item, idx) => {
                    aoa.push([
                        idx + 1,
                        item.app_name || item.package_name,
                        item.package_name || '',
                        item.before_lunch_seconds > 0 ? item.before_lunch_formatted : '0s',
                        item.after_lunch_seconds > 0 ? item.after_lunch_formatted : '0s',
                        item.total_formatted || '0s'
                    ]);
                });

                const lastRowIdx = aoa.length;
                aoa.push([
                    "TOTAL",
                    "",
                    "",
                    fmtSec(totalBeforeSeconds),
                    fmtSec(totalAfterSeconds),
                    fmtSec(totalAllSeconds)
                ]);

                const ws = XLSX.utils.aoa_to_sheet(aoa);

                ws['!merges'] = [
                    { s: { r: 0, c: 0 }, e: { r: 0, c: 5 } },
                    { s: { r: 2, c: 1 }, e: { r: 2, c: 2 } },
                    { s: { r: 2, c: 4 }, e: { r: 2, c: 5 } },
                    { s: { r: 3, c: 1 }, e: { r: 3, c: 2 } },
                    { s: { r: 3, c: 4 }, e: { r: 3, c: 5 } },
                    { s: { r: 4, c: 1 }, e: { r: 4, c: 2 } },
                    { s: { r: 4, c: 4 }, e: { r: 4, c: 5 } },
                    { s: { r: 5, c: 1 }, e: { r: 5, c: 2 } },
                    { s: { r: 5, c: 4 }, e: { r: 5, c: 5 } },
                    { s: { r: lastRowIdx, c: 0 }, e: { r: lastRowIdx, c: 2 } }
                ];

                ws['!cols'] = [
                    { wch: 8 },
                    { wch: 28 },
                    { wch: 34 },
                    { wch: 18 },
                    { wch: 18 },
                    { wch: 18 }
                ];

                const titleStyle = {
                    font: { name: "Calibri", sz: 14, bold: true, color: { rgb: "FFFFFF" } },
                    fill: { fgColor: { rgb: "1E3A8A" } },
                    alignment: { horizontal: "center", vertical: "center" }
                };

                const metaLabelStyle = {
                    font: { name: "Calibri", sz: 10, bold: true, color: { rgb: "475569" } },
                    fill: { fgColor: { rgb: "F1F5F9" } },
                    alignment: { horizontal: "left", vertical: "center" },
                    border: {
                        top: { style: "thin", color: { rgb: "E2E8F0" } },
                        bottom: { style: "thin", color: { rgb: "E2E8F0" } },
                        left: { style: "thin", color: { rgb: "E2E8F0" } },
                        right: { style: "thin", color: { rgb: "E2E8F0" } }
                    }
                };

                const metaValStyle = {
                    font: { name: "Calibri", sz: 10, bold: true, color: { rgb: "0F172A" } },
                    alignment: { horizontal: "left", vertical: "center" },
                    border: {
                        top: { style: "thin", color: { rgb: "E2E8F0" } },
                        bottom: { style: "thin", color: { rgb: "E2E8F0" } },
                        left: { style: "thin", color: { rgb: "E2E8F0" } },
                        right: { style: "thin", color: { rgb: "E2E8F0" } }
                    }
                };

                const tableHeaderStyle = {
                    font: { name: "Calibri", sz: 11, bold: true, color: { rgb: "FFFFFF" } },
                    fill: { fgColor: { rgb: "1E40AF" } },
                    alignment: { horizontal: "center", vertical: "center" },
                    border: {
                        top: { style: "thin", color: { rgb: "3B82F6" } },
                        bottom: { style: "thin", color: { rgb: "3B82F6" } },
                        left: { style: "thin", color: { rgb: "3B82F6" } },
                        right: { style: "thin", color: { rgb: "3B82F6" } }
                    }
                };

                const rowCenterStyle = {
                    font: { name: "Calibri", sz: 10, color: { rgb: "1E293B" } },
                    alignment: { horizontal: "center", vertical: "center" },
                    border: {
                        top: { style: "thin", color: { rgb: "E2E8F0" } },
                        bottom: { style: "thin", color: { rgb: "E2E8F0" } },
                        left: { style: "thin", color: { rgb: "E2E8F0" } },
                        right: { style: "thin", color: { rgb: "E2E8F0" } }
                    }
                };

                const rowLeftStyle = {
                    font: { name: "Calibri", sz: 10, color: { rgb: "1E293B" } },
                    alignment: { horizontal: "left", vertical: "center" },
                    border: {
                        top: { style: "thin", color: { rgb: "E2E8F0" } },
                        bottom: { style: "thin", color: { rgb: "E2E8F0" } },
                        left: { style: "thin", color: { rgb: "E2E8F0" } },
                        right: { style: "thin", color: { rgb: "E2E8F0" } }
                    }
                };

                const totalStyle = {
                    font: { name: "Calibri", sz: 11, bold: true, color: { rgb: "0F172A" } },
                    fill: { fgColor: { rgb: "F1F5F9" } },
                    alignment: { horizontal: "center", vertical: "center" },
                    border: {
                        top: { style: "medium", color: { rgb: "94A3B8" } },
                        bottom: { style: "medium", color: { rgb: "94A3B8" } },
                        left: { style: "thin", color: { rgb: "E2E8F0" } },
                        right: { style: "thin", color: { rgb: "E2E8F0" } }
                    }
                };

                for (let r = 0; r < aoa.length; r++) {
                    for (let c = 0; c < 6; c++) {
                        const cellRef = XLSX.utils.encode_cell({ r, c });
                        if (!ws[cellRef]) ws[cellRef] = { t: "s", v: "" };
                        if (r === 0) ws[cellRef].s = titleStyle;
                        else if (r >= 2 && r <= 5) {
                            ws[cellRef].s = (c === 0 || c === 3) ? metaLabelStyle : metaValStyle;
                        } else if (r === 7) {
                            ws[cellRef].s = tableHeaderStyle;
                        } else if (r > 7 && r < lastRowIdx) {
                            ws[cellRef].s = (c === 1 || c === 2) ? rowLeftStyle : rowCenterStyle;
                        } else if (r === lastRowIdx) {
                            ws[cellRef].s = totalStyle;
                        }
                    }
                }

                const wb = XLSX.utils.book_new();
                XLSX.utils.book_append_sheet(wb, ws, "App Usage");
                const cleanName = (employeeName || 'employee').replace(/[^a-z0-9]/gi, '_').toLowerCase();
                const cleanDate = (attendanceDate || 'record').replace(/[^a-z0-9]/gi, '_');
                const filename = `app_usage_${cleanName}_${cleanDate}.xlsx`;
                XLSX.writeFile(wb, filename);
                return;
            } catch (err) {
                console.error("XLSX export error, falling back to HTML Excel:", err);
            }
        }

        downloadHtmlExcelFallback(data);
    }

    function downloadHtmlExcelFallback(data) {
        const {
            employeeName,
            employeePhone,
            siteName,
            empCode,
            attendanceDate,
            lunchStart,
            lunchEnd,
            summaryList,
            totalBeforeSeconds,
            totalAfterSeconds,
            totalAllSeconds
        } = data;

        function fmtSec(sec) {
            let h = Math.floor(sec / 3600);
            let m = Math.floor((sec % 3600) / 60);
            let s = sec % 60;
            if (h > 0) return h + 'h ' + m + 'm';
            if (m > 0) return m + 'm ' + s + 's';
            return s + 's';
        }

        function formatTime12(tStr) {
            if (!tStr) return 'N/A';
            let parts = tStr.split(':');
            if (parts.length < 2) return tStr;
            let h = parseInt(parts[0], 10);
            let m = parts[1];
            let ampm = h >= 12 ? 'PM' : 'AM';
            let h12 = h % 12;
            if (h12 === 0) h12 = 12;
            return (h12 < 10 ? '0' + h12 : h12) + ':' + m + ' ' + ampm;
        }

        const lunchWindowText = (lunchStart && lunchEnd) ? (formatTime12(lunchStart) + ' - ' + formatTime12(lunchEnd)) : 'N/A';

        let rowsHtml = summaryList.map((item, idx) => `
            <tr>
                <td style="text-align: center; border: 1px solid #CBD5E1; padding: 6px;">${idx + 1}</td>
                <td style="text-align: left; border: 1px solid #CBD5E1; padding: 6px; font-weight: bold;">${item.app_name || item.package_name}</td>
                <td style="text-align: left; border: 1px solid #CBD5E1; padding: 6px; color: #64748B;">${item.package_name || ''}</td>
                <td style="text-align: center; border: 1px solid #CBD5E1; padding: 6px;">${item.before_lunch_seconds > 0 ? item.before_lunch_formatted : '0s'}</td>
                <td style="text-align: center; border: 1px solid #CBD5E1; padding: 6px;">${item.after_lunch_seconds > 0 ? item.after_lunch_formatted : '0s'}</td>
                <td style="text-align: center; border: 1px solid #CBD5E1; padding: 6px; font-weight: bold;">${item.total_formatted || '0s'}</td>
            </tr>
        `).join('');

        const html = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
            <head>
                <meta charset="utf-8">
                <style>
                    body { font-family: Calibri, sans-serif; }
                    table { border-collapse: collapse; width: 100%; }
                    th, td { font-family: Calibri, sans-serif; font-size: 11pt; }
                </style>
            </head>
            <body>
                <table>
                    <tr>
                        <th colspan="6" style="background-color: #1E3A8A; color: #FFFFFF; font-size: 15pt; font-weight: bold; text-align: center; padding: 12px; height: 35px;">
                            APP USAGE BREAKDOWN REPORT
                        </th>
                    </tr>
                    <tr><td colspan="6"></td></tr>
                    <tr>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0; width: 150px;">Employee Name:</td>
                        <td colspan="2" style="font-weight: bold; color: #0F172A; padding: 6px; border: 1px solid #E2E8F0;">${employeeName || 'N/A'}</td>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0; width: 150px;">Emp Code:</td>
                        <td colspan="2" style="padding: 6px; border: 1px solid #E2E8F0;">${empCode || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0;">Phone Number:</td>
                        <td colspan="2" style="padding: 6px; border: 1px solid #E2E8F0;">${employeePhone || 'N/A'}</td>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0;">Attendance Site:</td>
                        <td colspan="2" style="padding: 6px; border: 1px solid #E2E8F0;">${siteName || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0;">Attendance Date:</td>
                        <td colspan="2" style="padding: 6px; border: 1px solid #E2E8F0;">${attendanceDate || 'N/A'}</td>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0;">Lunch Window:</td>
                        <td colspan="2" style="padding: 6px; border: 1px solid #E2E8F0;">${lunchWindowText}</td>
                    </tr>
                    <tr>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0;">Total Tracked Apps:</td>
                        <td colspan="2" style="padding: 6px; border: 1px solid #E2E8F0;">${summaryList.length} Apps</td>
                        <td style="background-color: #F1F5F9; font-weight: bold; padding: 6px; border: 1px solid #E2E8F0;">Total Screen Time:</td>
                        <td colspan="2" style="font-weight: bold; color: #1E3A8A; padding: 6px; border: 1px solid #E2E8F0;">${fmtSec(totalAllSeconds)}</td>
                    </tr>
                    <tr><td colspan="6"></td></tr>
                    <tr style="background-color: #1E40AF; color: #FFFFFF; font-weight: bold; text-align: center; height: 32px;">
                        <th style="background-color: #1E40AF; color: #FFFFFF; border: 1px solid #3B82F6; padding: 8px;">SL</th>
                        <th style="background-color: #1E40AF; color: #FFFFFF; border: 1px solid #3B82F6; padding: 8px; text-align: left;">App Name</th>
                        <th style="background-color: #1E40AF; color: #FFFFFF; border: 1px solid #3B82F6; padding: 8px; text-align: left;">Package Name</th>
                        <th style="background-color: #1E40AF; color: #FFFFFF; border: 1px solid #3B82F6; padding: 8px;">Before Lunch</th>
                        <th style="background-color: #1E40AF; color: #FFFFFF; border: 1px solid #3B82F6; padding: 8px;">After Lunch</th>
                        <th style="background-color: #1E40AF; color: #FFFFFF; border: 1px solid #3B82F6; padding: 8px;">Total Time</th>
                    </tr>
                    ${rowsHtml}
                    <tr style="background-color: #F8FAFC; font-weight: bold;">
                        <td colspan="3" style="text-align: center; border: 1px solid #CBD5E1; padding: 8px; font-weight: bold;">TOTAL</td>
                        <td style="text-align: center; border: 1px solid #CBD5E1; padding: 8px;">${fmtSec(totalBeforeSeconds)}</td>
                        <td style="text-align: center; border: 1px solid #CBD5E1; padding: 8px;">${fmtSec(totalAfterSeconds)}</td>
                        <td style="text-align: center; border: 1px solid #CBD5E1; padding: 8px; color: #1E40AF; font-weight: bold;">${fmtSec(totalAllSeconds)}</td>
                    </tr>
                </table>
            </body>
            </html>
        `;

        const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel;charset=utf-8' });
        const cleanName = (employeeName || 'employee').replace(/[^a-z0-9]/gi, '_').toLowerCase();
        const cleanDate = (attendanceDate || 'record').replace(/[^a-z0-9]/gi, '_');
        const filename = `app_usage_${cleanName}_${cleanDate}.xls`;

        const link = document.createElement('a');
        const objectUrl = window.URL.createObjectURL(blob);
        link.href = objectUrl;
        link.download = filename;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        setTimeout(function() {
            if (link.parentNode) {
                link.parentNode.removeChild(link);
            }
            window.URL.revokeObjectURL(objectUrl);
        }, 3000);
    }

    const fromDateInput = document.getElementById('from_date');
    const toDateInput = document.getElementById('to_date');
    
    if(fromDateInput && toDateInput) {
        fromDateInput.addEventListener('change', function() {
            toDateInput.setAttribute('min', this.value);
        });
    }
</script>

@if(session('superadmin_impersonating') && auth('admin')->check())
<!-- Superadmin Attendance Edit Modal -->
<style>
    #superadminEditAttendanceModal .modal-content {
        border: none;
        border-radius: 16px;
        overflow: hidden;
        box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);
    }
    #superadminEditAttendanceModal .edit-modal-header {
        background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%);
        color: #ffffff;
        padding: 1.25rem 1.5rem;
        border-bottom: 3px solid #f59e0b;
    }
    #superadminEditAttendanceModal .punch-card {
        border: 1px solid #e2e8f0;
        border-radius: 14px;
        overflow: hidden;
        background: #ffffff;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.05);
    }
    #superadminEditAttendanceModal .punch-card-header {
        background: #f8fafc;
        border-bottom: 1px solid #e2e8f0;
        padding: 0.75rem 1.25rem;
    }
    #superadminEditAttendanceModal .section-box {
        border-radius: 12px;
        padding: 1.1rem;
        height: 100%;
    }
    #superadminEditAttendanceModal .section-box-in {
        background: #f0fdf4;
        border: 1px solid #bbf7d0;
    }
    #superadminEditAttendanceModal .section-box-out {
        background: #fef2f2;
        border: 1px solid #fecaca;
    }
    #superadminEditAttendanceModal .photo-preview-wrap {
        display: flex;
        align-items: center;
        gap: 0.85rem;
        background: #ffffff;
        border: 1px dashed #cbd5e1;
        border-radius: 10px;
        padding: 0.65rem 0.85rem;
    }
    #superadminEditAttendanceModal .photo-thumb {
        width: 58px;
        height: 58px;
        border-radius: 8px;
        object-fit: cover;
        border: 1px solid #e2e8f0;
        background: #f1f5f9;
        flex-shrink: 0;
    }
    #superadminEditAttendanceModal .photo-placeholder {
        width: 58px;
        height: 58px;
        border-radius: 8px;
        border: 1px solid #e2e8f0;
        background: #f1f5f9;
        color: #94a3b8;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.35rem;
        flex-shrink: 0;
    }
    #superadminAddAttendanceModal .select2-container--default .select2-selection--single {
        height: 31px;
        border: 1px solid #dee2e6;
        border-radius: 0.25rem;
        font-size: 0.875rem;
        display: flex;
        align-items: center;
    }
    #superadminAddAttendanceModal .select2-container--default .select2-selection--single .select2-selection__rendered {
        line-height: 29px;
        padding-left: 0.5rem;
        color: #212529;
    }
    #superadminAddAttendanceModal .select2-container--default .select2-selection--single .select2-selection__arrow {
        height: 29px;
    }
</style>

<div class="modal fade" id="superadminEditAttendanceModal" tabindex="-1" aria-labelledby="superadminEditAttendanceLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content">
            <div class="modal-header edit-modal-header">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3 bg-warning text-dark fw-bold" style="width: 42px; height: 42px; font-size: 1.15rem;">
                        <i class="bi bi-pencil-square"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="superadminEditAttendanceLabel">
                            Edit Attendance &mdash; <span id="editModalEmployeeName" class="text-warning"></span>
                        </h5>
                        <div class="small text-white text-opacity-75 mt-0">
                            Superadmin Override &bull; Modify check-in / check-out date, time, GPS coordinates &amp; photos
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4 bg-light" id="editModalBody">
                <div class="text-center py-5">
                    <div class="spinner-border text-primary" role="status"></div>
                    <p class="text-muted small mt-2 mb-0">Loading attendance records...</p>
                </div>
            </div>
            <div class="modal-footer bg-white border-top px-4 py-3">
                <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Superadmin Add Attendance Modal -->
<div class="modal fade" id="superadminAddAttendanceModal" tabindex="-1" aria-labelledby="superadminAddAttendanceLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-scrollable">
        <div class="modal-content" style="border: none; border-radius: 16px; overflow: hidden; box-shadow: 0 25px 50px -12px rgba(0, 0, 0, 0.25);">
            <div class="modal-header" style="background: linear-gradient(135deg, #0f172a 0%, #1e3a8a 100%); color: #ffffff; padding: 1.25rem 1.5rem; border-bottom: 3px solid #f59e0b;">
                <div class="d-flex align-items-center gap-3">
                    <div class="d-flex align-items-center justify-content-center rounded-3 bg-warning text-dark fw-bold" style="width: 42px; height: 42px; font-size: 1.15rem;">
                        <i class="bi bi-plus-circle-fill"></i>
                    </div>
                    <div>
                        <h5 class="modal-title fw-bold mb-0 text-white" id="superadminAddAttendanceLabel">
                            Add New Attendance Record
                        </h5>
                        <div class="small text-white text-opacity-75">
                            Superadmin Override &bull; Create a new check-in / check-out entry for any employee
                        </div>
                    </div>
                </div>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <form id="superadminAddAttendanceForm" onsubmit="storeAttendanceRecord(event, this)" enctype="multipart/form-data">
                <div class="modal-body p-4 bg-light">
                    <div class="card border shadow-sm mb-4" style="border-radius: 14px; overflow: hidden;">
                        <div class="card-header bg-white border-bottom py-2.5 px-4">
                            <span class="fw-bold text-dark"><i class="bi bi-person-badge text-primary me-2"></i>Employee &amp; Attendance Type</span>
                        </div>
                        <div class="card-body p-3 p-md-4">
                            <div id="addModalFilterNotice" class="alert alert-info py-2 px-3 small mb-3 d-none d-flex align-items-center justify-content-between">
                                <span><i class="bi bi-funnel-fill me-1"></i> <span id="addModalFilterNoticeText"></span></span>
                                <button type="button" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold" onclick="resetAddModalFilters()">Show All Employees</button>
                            </div>
                            <div class="row g-3">
                                <div class="col-md-5">
                                    <label class="form-label small fw-semibold text-dark mb-1">Employee <span class="text-danger">*</span></label>
                                    <select name="employee_id" id="addEmployeeSelect" class="form-select form-select-sm" required>
                                        <option value="">-- Select Employee --</option>
                                        @foreach($employees ?? [] as $emp)
                                            <option value="{{ $emp->id }}">{{ $emp->name }} ({{ $emp->email }})</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-3">
                                    <label class="form-label small fw-semibold text-dark mb-1">Attendance Type <span class="text-danger">*</span></label>
                                    <select name="type" id="addAttendanceType" class="form-select form-select-sm" onchange="toggleAddAttendanceType(this.value)" required>
                                        <option value="normal">Normal (Geofence)</option>
                                        <option value="outside">Outside</option>
                                    </select>
                                </div>
                                <div class="col-md-4" id="addGeofenceGroup">
                                    <label class="form-label small fw-semibold text-dark mb-1">Site / Geofence <span class="text-danger">*</span></label>
                                    <select name="geofence_id" id="addGeofenceSelect" class="form-select form-select-sm" onchange="onAddGeofenceChange()" required>
                                        <option value="">-- Select Geofence --</option>
                                        @foreach($geofences as $gf)
                                            <option value="{{ $gf->id }}" data-lat="{{ $gf->latitude }}" data-lng="{{ $gf->longitude }}">{{ $gf->name }}</option>
                                        @endforeach
                                    </select>
                                </div>
                                <div class="col-md-4 d-none" id="addOutsideLocationGroup">
                                    <label class="form-label small fw-semibold text-dark mb-1">Check-In Location</label>
                                    <input type="text" name="checkin_location" class="form-control form-control-sm" placeholder="e.g. Client Office, Kolkata">
                                </div>
                                <div class="col-12 d-none" id="addOutsideReasonGroup">
                                    <div class="row g-3">
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark mb-1">Check-Out Location (Optional)</label>
                                            <input type="text" name="checkout_location" class="form-control form-control-sm" placeholder="e.g. Client Office, Kolkata">
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label small fw-semibold text-dark mb-1">Reason (Optional)</label>
                                            <input type="text" name="reason" class="form-control form-control-sm" placeholder="Outside attendance justification">
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- Check-In Card -->
                        <div class="col-lg-6">
                            <div class="h-100 p-3 p-md-4" style="background: #f0fdf4; border: 1px solid #bbf7d0; border-radius: 12px;">
                                <div class="mb-3">
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1.5">
                                        <i class="bi bi-box-arrow-in-right me-1"></i>Check-In Details
                                    </span>
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-In Date <span class="text-danger">*</span></label>
                                        <input type="date" name="check_in_date" id="addCheckInDate" class="form-control form-control-sm bg-white" value="{{ date('Y-m-d') }}" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-In Time <span class="text-danger">*</span></label>
                                        <input type="time" step="1" name="check_in_time" class="form-control form-control-sm bg-white" value="09:30:00" required>
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Latitude</label>
                                        <input type="number" step="any" name="check_in_lat" id="addCheckInLat" class="form-control form-control-sm bg-white" placeholder="e.g. 22.5726">
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Longitude</label>
                                        <input type="number" step="any" name="check_in_lng" id="addCheckInLng" class="form-control form-control-sm bg-white" placeholder="e.g. 88.3639">
                                    </div>
                                    <div class="col-12 mt-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-In Photo (Optional)</label>
                                        <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-3" style="border: 1px dashed #cbd5e1;">
                                            <img id="thumb_add_in" src="" alt="Preview" class="d-none rounded border" style="width: 54px; height: 54px; object-fit: cover;">
                                            <div id="ph_add_in" class="rounded border bg-light text-muted d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px; font-size: 1.25rem;">
                                                <i class="bi bi-camera"></i>
                                            </div>
                                            <div class="flex-grow-1 min-w-0">
                                                <input type="file" name="check_in_photo" class="form-control form-control-sm" accept="image/*" onchange="previewEditPhoto(this, 'thumb_add_in', 'ph_add_in')">
                                                <span class="text-muted" style="font-size: 11px;">JPG, PNG, WEBP (max 5MB)</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Check-Out Card -->
                        <div class="col-lg-6">
                            <div class="h-100 p-3 p-md-4" style="background: #fef2f2; border: 1px solid #fecaca; border-radius: 12px;">
                                <div class="d-flex align-items-center justify-content-between mb-3">
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2.5 py-1.5">
                                        <i class="bi bi-box-arrow-right me-1"></i>Check-Out Details
                                    </span>
                                    <span class="text-muted" style="font-size: 11px;">Leave blank if still active</span>
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-Out Date</label>
                                        <input type="date" name="check_out_date" class="form-control form-control-sm bg-white">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-Out Time</label>
                                        <input type="time" step="1" name="check_out_time" class="form-control form-control-sm bg-white">
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Latitude</label>
                                        <input type="number" step="any" name="check_out_lat" id="addCheckOutLat" class="form-control form-control-sm bg-white" placeholder="e.g. 22.5726">
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Longitude</label>
                                        <input type="number" step="any" name="check_out_lng" id="addCheckOutLng" class="form-control form-control-sm bg-white" placeholder="e.g. 88.3639">
                                    </div>
                                    <div class="col-12 mt-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-Out Photo (Optional)</label>
                                        <div class="d-flex align-items-center gap-3 bg-white p-2 rounded-3" style="border: 1px dashed #cbd5e1;">
                                            <img id="thumb_add_out" src="" alt="Preview" class="d-none rounded border" style="width: 54px; height: 54px; object-fit: cover;">
                                            <div id="ph_add_out" class="rounded border bg-light text-muted d-flex align-items-center justify-content-center flex-shrink-0" style="width: 54px; height: 54px; font-size: 1.25rem;">
                                                <i class="bi bi-camera"></i>
                                            </div>
                                            <div class="flex-grow-1 min-w-0">
                                                <input type="file" name="check_out_photo" class="form-control form-control-sm" accept="image/*" onchange="previewEditPhoto(this, 'thumb_add_out', 'ph_add_out')">
                                                <span class="text-muted" style="font-size: 11px;">JPG, PNG, WEBP (max 5MB)</span>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer bg-white border-top px-4 py-3">
                    <button type="button" class="btn btn-light border px-4" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary px-4 fw-semibold shadow-sm">
                        <i class="bi bi-plus-lg me-1"></i> Create Attendance
                    </button>
                </div>
            </form>
        </div>
    </div>
</div>

<script>
    function openSuperadminEditModal(employeeName, sessionRefs) {
        document.getElementById('editModalEmployeeName').textContent = employeeName;
        const bodyEl = document.getElementById('editModalBody');
        bodyEl.innerHTML = `
            <div class="text-center py-5">
                <div class="spinner-border text-primary" role="status"></div>
                <p class="text-muted small mt-2 mb-0">Loading attendance records...</p>
            </div>
        `;

        const modalEl = document.getElementById('superadminEditAttendanceModal');
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        modal.show();

        const url = `{{ route('admin.attendances.edit-data') }}?sessions=${encodeURIComponent(JSON.stringify(sessionRefs))}`;
        fetch(url, {
            headers: { 'Accept': 'application/json' }
        })
        .then(res => {
            if (!res.ok) throw new Error('Failed to load attendance data');
            return res.json();
        })
        .then(data => {
            const sessions = data.sessions || [];
            if (!sessions.length) {
                bodyEl.innerHTML = '<div class="alert alert-warning mb-0">No attendance records found.</div>';
                return;
            }

            bodyEl.innerHTML = sessions.map((s, idx) => renderSessionEditCard(s, idx)).join('');
        })
        .catch(err => {
            bodyEl.innerHTML = `<div class="alert alert-danger mb-0">${err.message}</div>`;
        });
    }

    function renderPhotoBlock(photoUrl, inputName, removeName, labelPrefix, uid) {
        const thumbId = `thumb_${uid}`;
        const placeholderId = `ph_${uid}`;
        const hasPhoto = Boolean(photoUrl);

        return `
            <div class="photo-preview-wrap">
                <img src="${hasPhoto ? photoUrl : ''}"
                     id="${thumbId}"
                     alt="${labelPrefix}"
                     class="photo-thumb ${hasPhoto ? '' : 'd-none'}"
                     onerror="this.classList.add('d-none'); document.getElementById('${placeholderId}').classList.remove('d-none');">
                <div id="${placeholderId}" class="photo-placeholder ${hasPhoto ? 'd-none' : ''}">
                    <i class="bi bi-camera"></i>
                </div>
                <div class="flex-grow-1 min-w-0">
                    <input type="file"
                           name="${inputName}"
                           class="form-control form-control-sm"
                           accept="image/*"
                           onchange="previewEditPhoto(this, '${thumbId}', '${placeholderId}')">
                    <div class="d-flex align-items-center justify-content-between mt-1">
                        <span class="text-muted" style="font-size: 11px;">JPG, PNG, WEBP (max 5MB)</span>
                        ${hasPhoto ? `
                            <div class="form-check mb-0">
                                <input class="form-check-input" type="checkbox" name="${removeName}" value="1" id="rm_${uid}">
                                <label class="form-check-label text-danger fw-semibold" style="font-size: 11px;" for="rm_${uid}">Remove</label>
                            </div>
                        ` : ''}
                    </div>
                </div>
            </div>
        `;
    }

    function previewEditPhoto(input, thumbId, placeholderId) {
        const file = input.files && input.files[0];
        if (!file) return;
        const reader = new FileReader();
        reader.onload = function(e) {
            const img = document.getElementById(thumbId);
            const ph = document.getElementById(placeholderId);
            if (img) {
                img.src = e.target.result;
                img.classList.remove('d-none');
            }
            if (ph) {
                ph.classList.add('d-none');
            }
        };
        reader.readAsDataURL(file);
    }

    function renderSessionEditCard(s, idx) {
        const badgeClass = s.type === 'outside' ? 'text-bg-warning' : 'text-bg-success';
        const typeLabel = s.type === 'outside' ? 'Outside' : 'Normal';
        const checkInPhotoHtml = renderPhotoBlock(s.check_in_photo_url, 'check_in_photo', 'remove_check_in_photo', 'Check-In Photo', `in_${s.type}_${s.id}`);
        const checkOutPhotoHtml = renderPhotoBlock(s.check_out_photo_url, 'check_out_photo', 'remove_check_out_photo', 'Check-Out Photo', `out_${s.type}_${s.id}`);

        return `
            <form class="punch-card mb-4" onsubmit="saveAttendanceRecord(event, this)" enctype="multipart/form-data">
                <input type="hidden" name="id" value="${s.id}">
                <input type="hidden" name="type" value="${s.type}">
                <div class="punch-card-header d-flex flex-wrap justify-content-between align-items-center gap-2">
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge bg-dark rounded-pill px-2.5 py-1">Punch #${idx + 1}</span>
                        <span class="badge ${badgeClass} rounded-pill px-2.5 py-1">${typeLabel}</span>
                        <span class="text-secondary small fw-medium"><i class="bi bi-geo-alt-fill text-primary me-1"></i>${s.site_name || 'N/A'}</span>
                    </div>
                    <span class="badge bg-white text-secondary border font-monospace">Record #${s.id}</span>
                </div>
                <div class="p-3 p-md-4">
                    <div class="row g-3">
                        <!-- Check-In Column -->
                        <div class="col-lg-6">
                            <div class="section-box section-box-in">
                                <div class="d-flex align-items-center gap-2 mb-3">
                                    <span class="badge bg-success bg-opacity-10 text-success border border-success border-opacity-25 px-2.5 py-1.5">
                                        <i class="bi bi-box-arrow-in-right me-1"></i>Check-In Details
                                    </span>
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-In Date</label>
                                        <input type="date" name="check_in_date" class="form-control form-control-sm bg-white" value="${s.check_in_date}" required>
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-In Time</label>
                                        <input type="time" step="1" name="check_in_time" class="form-control form-control-sm bg-white" value="${s.check_in_time}" required>
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Latitude</label>
                                        <input type="number" step="any" name="check_in_lat" class="form-control form-control-sm bg-white" value="${s.check_in_lat}" placeholder="e.g. 22.5726">
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Longitude</label>
                                        <input type="number" step="any" name="check_in_lng" class="form-control form-control-sm bg-white" value="${s.check_in_lng}" placeholder="e.g. 88.3639">
                                    </div>
                                    <div class="col-12 mt-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-In Photo</label>
                                        ${checkInPhotoHtml}
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Check-Out Column -->
                        <div class="col-lg-6">
                            <div class="section-box section-box-out">
                                <div class="d-flex align-items-center justify-content-between gap-2 mb-3">
                                    <span class="badge bg-danger bg-opacity-10 text-danger border border-danger border-opacity-25 px-2.5 py-1.5">
                                        <i class="bi bi-box-arrow-right me-1"></i>Check-Out Details
                                    </span>
                                    <span class="text-muted" style="font-size: 11px;">Leave date/time blank if pending</span>
                                </div>
                                <div class="row g-2.5">
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-Out Date</label>
                                        <input type="date" name="check_out_date" class="form-control form-control-sm bg-white" value="${s.check_out_date}">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-Out Time</label>
                                        <input type="time" step="1" name="check_out_time" class="form-control form-control-sm bg-white" value="${s.check_out_time}">
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Latitude</label>
                                        <input type="number" step="any" name="check_out_lat" class="form-control form-control-sm bg-white" value="${s.check_out_lat}" placeholder="e.g. 22.5726">
                                    </div>
                                    <div class="col-sm-6 mt-2">
                                        <label class="form-label small fw-semibold text-dark mb-1">Longitude</label>
                                        <input type="number" step="any" name="check_out_lng" class="form-control form-control-sm bg-white" value="${s.check_out_lng}" placeholder="e.g. 88.3639">
                                    </div>
                                    <div class="col-12 mt-3">
                                        <label class="form-label small fw-semibold text-dark mb-1">Check-Out Photo</label>
                                        ${checkOutPhotoHtml}
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="px-4 py-2.5 bg-light border-top d-flex justify-content-between align-items-center">
                    <button type="button" class="btn btn-outline-danger btn-sm px-3 fw-semibold" onclick="deleteAttendanceRecord(this, ${s.id}, '${s.type}', ${idx + 1})">
                        <i class="bi bi-trash3 me-1"></i> Delete Punch
                    </button>
                    <button type="submit" class="btn btn-primary btn-sm px-4 fw-semibold shadow-sm">
                        <i class="bi bi-check-lg me-1"></i> Save Changes
                    </button>
                </div>
            </form>
        `;
    }

    function saveAttendanceRecord(event, form) {
        event.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Saving...';

        const formData = new FormData(form);

        fetch(`{{ route('admin.attendances.update-record') }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok) {
                const errMsg = data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Update failed');
                throw new Error(errMsg);
            }
            return data;
        })
        .then(data => {
            Toast.fire({ icon: 'success', title: data.message || 'Updated!' });
            setTimeout(() => window.location.reload(), 700);
        })
        .catch(err => {
            Swal.fire({ icon: 'error', title: 'Update Failed', text: err.message });
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        });
    }

    function deleteAttendanceRecord(btn, id, type, punchNumber) {
        Swal.fire({
            title: `Delete Punch #${punchNumber}?`,
            text: `Record #${id} will be permanently deleted.`,
            icon: 'warning',
            showCancelButton: true,
            confirmButtonColor: '#dc3545',
            cancelButtonColor: '#6c757d',
            confirmButtonText: 'Yes, Delete'
        }).then((result) => {
            if (!result.isConfirmed) return;

            const originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Deleting...';

            fetch(`{{ route('admin.attendances.delete-record') }}`, {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Content-Type': 'application/json',
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ id, type })
            })
            .then(async res => {
                const text = await res.text();
                let data = {};
                try {
                    data = text ? JSON.parse(text) : {};
                } catch (_) {
                    throw new Error(`Server returned invalid response (HTTP ${res.status})`);
                }
                if (!res.ok) {
                    throw new Error(data.message || 'Delete failed');
                }
                return data;
            })
            .then(data => {
                Toast.fire({ icon: 'success', title: data.message || 'Deleted!' });
                setTimeout(() => window.location.reload(), 650);
            })
            .catch(err => {
                Swal.fire({ icon: 'error', title: 'Delete Failed', text: err.message });
                btn.disabled = false;
                btn.innerHTML = originalHtml;
            });
        });
    }

    const allOrgEmployees = @json(($employees ?? collect())->map(fn($e) => ['id' => $e->id, 'name' => $e->name, 'email' => $e->email])->values());

    function populateAddEmployeeOptions(filterName = '') {
        const select = document.getElementById('addEmployeeSelect');
        if (!select) return;

        const query = filterName.trim().toLowerCase();
        const filtered = query
            ? allOrgEmployees.filter(e =>
                (e.name && e.name.toLowerCase().includes(query)) ||
                (e.email && e.email.toLowerCase().includes(query))
            )
            : allOrgEmployees;

        select.innerHTML = '<option value="">-- Select Employee --</option>';
        filtered.forEach(emp => {
            const opt = document.createElement('option');
            opt.value = emp.id;
            opt.textContent = `${emp.name} (${emp.email})`;
            select.appendChild(opt);
        });

        if (query && filtered.length === 1) {
            select.value = String(filtered[0].id);
        }

        if (window.jQuery && jQuery.fn.select2) {
            jQuery(select).trigger('change.select2');
        }
    }

    function initAddModalSelect2() {
        if (!window.jQuery || !jQuery.fn.select2) return;
        const $modal = jQuery('#superadminAddAttendanceModal');
        jQuery('#addEmployeeSelect').select2({
            dropdownParent: $modal,
            width: '100%',
            placeholder: '-- Select Employee --'
        });
        jQuery('#addGeofenceSelect').select2({
            dropdownParent: $modal,
            width: '100%',
            placeholder: '-- Select Geofence --'
        }).off('change.gfSync').on('change.gfSync', onAddGeofenceChange);
    }

    function onAddGeofenceChange() {
        const gfSelect = document.getElementById('addGeofenceSelect');
        if (!gfSelect) return;
        const selectedOption = gfSelect.options[gfSelect.selectedIndex];
        const lat = selectedOption ? (selectedOption.getAttribute('data-lat') || '') : '';
        const lng = selectedOption ? (selectedOption.getAttribute('data-lng') || '') : '';

        const inLat = document.getElementById('addCheckInLat');
        const inLng = document.getElementById('addCheckInLng');
        const outLat = document.getElementById('addCheckOutLat');
        const outLng = document.getElementById('addCheckOutLng');

        if (inLat) inLat.value = lat;
        if (inLng) inLng.value = lng;
        if (outLat) outLat.value = lat;
        if (outLng) outLng.value = lng;
    }

    function resetAddModalFilters() {
        populateAddEmployeeOptions('');
        document.getElementById('addModalFilterNotice')?.classList.add('d-none');
    }

    function openSuperadminAddModal() {
        const form = document.getElementById('superadminAddAttendanceForm');
        if (form) {
            form.reset();
            ['thumb_add_in', 'thumb_add_out'].forEach(id => document.getElementById(id)?.classList.add('d-none'));
            ['ph_add_in', 'ph_add_out'].forEach(id => document.getElementById(id)?.classList.remove('d-none'));

            initAddModalSelect2();

            // Read currently active filters
            const filterGeofence = document.getElementById('geofence')?.value || '';
            const filterFromDate = document.getElementById('from_date')?.value || '';
            const filterToDate = document.getElementById('to_date')?.value || '';
            const filterEmpName = (document.getElementById('employee_name')?.value || '').trim();

            const activeFilterSummary = [];

            // 1. Apply Geofence / Type filter
            const typeSelect = document.getElementById('addAttendanceType');
            const gfSelect = document.getElementById('addGeofenceSelect');
            if (filterGeofence === 'outside') {
                typeSelect.value = 'outside';
                toggleAddAttendanceType('outside');
                activeFilterSummary.push('Type: Outside');
            } else if (filterGeofence !== '') {
                typeSelect.value = 'normal';
                toggleAddAttendanceType('normal');
                gfSelect.value = filterGeofence;
                if (window.jQuery && jQuery.fn.select2) {
                    jQuery(gfSelect).trigger('change.select2');
                }
                onAddGeofenceChange();
                const gfText = gfSelect.options[gfSelect.selectedIndex]?.text || '';
                if (gfText) activeFilterSummary.push(`Site: ${gfText}`);
            } else {
                typeSelect.value = 'normal';
                toggleAddAttendanceType('normal');
                if (window.jQuery && jQuery.fn.select2) {
                    jQuery(gfSelect).val('').trigger('change.select2');
                }
            }

            // 2. Apply Date filter (From Date -> To Date -> Today)
            const targetDate = filterFromDate || filterToDate || new Date().toISOString().slice(0, 10);
            document.getElementById('addCheckInDate').value = targetDate;
            if (filterFromDate || filterToDate) {
                activeFilterSummary.push(`Date: ${targetDate}`);
            }

            // 3. Apply Employee Name filter
            populateAddEmployeeOptions(filterEmpName);
            if (filterEmpName) {
                activeFilterSummary.push(`Employee: "${filterEmpName}"`);
            }

            const noticeEl = document.getElementById('addModalFilterNotice');
            const noticeTextEl = document.getElementById('addModalFilterNoticeText');
            if (noticeEl && noticeTextEl) {
                if (activeFilterSummary.length > 0) {
                    noticeTextEl.textContent = 'Pre-filled from active filters (' + activeFilterSummary.join(' • ') + ')';
                    noticeEl.classList.remove('d-none');
                } else {
                    noticeEl.classList.add('d-none');
                }
            }
        }
        const modalEl = document.getElementById('superadminAddAttendanceModal');
        bootstrap.Modal.getOrCreateInstance(modalEl).show();
    }

    function toggleAddAttendanceType(type) {
        const gfGroup = document.getElementById('addGeofenceGroup');
        const gfSelect = document.getElementById('addGeofenceSelect');
        const locGroup = document.getElementById('addOutsideLocationGroup');
        const reasonGroup = document.getElementById('addOutsideReasonGroup');

        if (type === 'outside') {
            gfGroup.classList.add('d-none');
            gfSelect.removeAttribute('required');
            locGroup.classList.remove('d-none');
            reasonGroup.classList.remove('d-none');
        } else {
            gfGroup.classList.remove('d-none');
            gfSelect.setAttribute('required', 'required');
            locGroup.classList.add('d-none');
            reasonGroup.classList.add('d-none');
        }
    }

    function storeAttendanceRecord(event, form) {
        event.preventDefault();
        const btn = form.querySelector('button[type="submit"]');
        const originalHtml = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span> Creating...';

        const formData = new FormData(form);

        fetch(`{{ route('admin.attendances.store-record') }}`, {
            method: 'POST',
            headers: {
                'X-CSRF-TOKEN': '{{ csrf_token() }}',
                'Accept': 'application/json'
            },
            body: formData
        })
        .then(async res => {
            const data = await res.json();
            if (!res.ok) {
                const errMsg = data.errors ? Object.values(data.errors).flat().join('\n') : (data.message || 'Creation failed');
                throw new Error(errMsg);
            }
            return data;
        })
        .then(data => {
            Toast.fire({ icon: 'success', title: data.message || 'Added!' });
            setTimeout(() => window.location.reload(), 700);
        })
        .catch(err => {
            Swal.fire({ icon: 'error', title: 'Create Failed', text: err.message });
            btn.disabled = false;
            btn.innerHTML = originalHtml;
        });
    }
</script>
@endif
@endpush

@endsection
@push('scripts')
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script src="{{ asset('admin_assets/js/xlsx.bundle.js') }}"></script>
<script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script>
@include('admin.attendance.partials.app_usage_modal')
<script>
    $(document).ready(function() {
        $('.select2').select2({
            width: '100%'
        });
    });
</script>
@endpush