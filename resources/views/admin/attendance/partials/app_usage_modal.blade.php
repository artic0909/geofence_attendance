<script>
    function fmtAppDuration(sec) {
        sec = Math.max(0, parseInt(sec || 0, 10));
        const h = Math.floor(sec / 3600);
        const m = Math.floor((sec % 3600) / 60);
        const s = sec % 60;
        if (h > 0) return `${h}h ${m}m ${s}s`;
        if (m > 0) return `${m}m ${s}s`;
        return `${s}s`;
    }

    function fmtAppTime12h(dtStr) {
        if (!dtStr) return '--:--:--';
        const d = new Date(dtStr.replace(' ', 'T'));
        if (isNaN(d.getTime())) {
            const parts = String(dtStr).split(/[T ]/);
            return parts[1] ? parts[1].substring(0, 8) : dtStr;
        }
        return d.toLocaleTimeString('en-US', { hour: '2-digit', minute: '2-digit', second: '2-digit', hour12: true });
    }

    function fmtLunchWindowText(lunchStart, lunchEnd) {
        if (!lunchStart || !lunchEnd) return 'Not Configured';
        const fmt = (t) => {
            const [hh, mm] = String(t).split(':');
            let h = parseInt(hh, 10);
            const ampm = h >= 12 ? 'PM' : 'AM';
            h = h % 12 || 12;
            return `${String(h).padStart(2, '0')}:${mm} ${ampm}`;
        };
        return `${fmt(lunchStart)} - ${fmt(lunchEnd)}`;
    }

    function toggleAppBreakdown(rowId, btn) {
        const el = document.getElementById(rowId);
        if (!el) return;
        const isHidden = el.classList.contains('d-none');
        el.classList.toggle('d-none', !isHidden);
        if (btn) {
            const icon = btn.querySelector('i');
            if (icon) {
                icon.className = isHidden ? 'bi bi-chevron-up me-1' : 'bi bi-chevron-down me-1';
            }
        }
    }

    function normalizeAppsList(usages) {
        if (Array.isArray(usages)) {
            return usages.map(app => ({
                app_name: app.app_name || app.package_name || 'Unknown App',
                package_name: app.package_name || '',
                total_seconds: parseInt(app.total_seconds ?? app.usage_seconds ?? 0, 10),
                lunch_seconds: 0,
                sessions_count: 0,
                sessions: []
            }));
        }
        if (usages && typeof usages === 'object') {
            const list = usages.apps || usages.summary || usages.before_lunch || [];
            return list.map(app => ({
                app_name: app.app_name || app.package_name || 'Unknown App',
                package_name: app.package_name || '',
                total_seconds: parseInt(app.total_seconds ?? app.usage_seconds ?? 0, 10),
                total_formatted: app.total_formatted || app.usage_formatted || null,
                lunch_seconds: parseInt(app.lunch_seconds ?? 0, 10),
                sessions_count: parseInt(app.sessions_count ?? (Array.isArray(app.sessions) ? app.sessions.length : 0), 10),
                sessions: Array.isArray(app.sessions) ? app.sessions : []
            }));
        }
        return [];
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

        const appsList = normalizeAppsList(usages);
        if (!appsList.length) {
            Swal.fire({
                title: 'No App Usage Recorded',
                text: 'No external app activity was recorded during this session.',
                icon: 'info',
                confirmButtonColor: '#0a58ca'
            });
            return;
        }

        const isStructured = !Array.isArray(usages) && typeof usages === 'object' && usages !== null;
        const lunchStart = isStructured ? (usages.lunch_start_time || null) : null;
        const lunchEnd = isStructured ? (usages.lunch_end_time || null) : null;
        const lunchWindowText = fmtLunchWindowText(lunchStart, lunchEnd);

        const totalAllSeconds = (isStructured && usages.total_tracked_seconds !== undefined)
            ? usages.total_tracked_seconds
            : appsList.reduce((acc, c) => acc + (c.total_seconds || 0), 0);
        const lunchSeconds = (isStructured && usages.lunch_tracked_seconds !== undefined)
            ? usages.lunch_tracked_seconds
            : appsList.reduce((acc, c) => acc + (c.lunch_seconds || 0), 0);
        const netSeconds = (isStructured && usages.net_tracked_seconds !== undefined)
            ? usages.net_tracked_seconds
            : Math.max(0, totalAllSeconds - lunchSeconds);

        window._currentAppUsageExport = {
            employeeName, employeePhone, siteName, empCode, attendanceDate,
            appsList, totalAllSeconds, lunchSeconds, netSeconds, lunchStart, lunchEnd
        };

        const tableRows = appsList.map((item, idx) => {
            const sessions = item.sessions || [];
            const collapseId = `app_bd_${idx}_${Date.now()}`;
            const appTotalSec = item.total_seconds || 0;
            const appLunchSec = item.lunch_seconds || 0;
            const hasLunchUsage = appLunchSec > 0;
            const pct = totalAllSeconds > 0 ? Math.round((appTotalSec / totalAllSeconds) * 100) : 0;

            const sessionRowsHtml = sessions.map((s, sIdx) => {
                const isLunch = Boolean(s.is_during_lunch);
                const rowClass = isLunch ? 'table-danger' : '';
                const timeClass = isLunch ? 'text-danger fw-bold' : 'text-dark fw-medium';
                const badgeHtml = isLunch
                    ? `<span class="badge bg-danger text-white" style="font-size: 10px;"><i class="bi bi-cup-hot me-1"></i>During Lunch</span>`
                    : `<span class="badge bg-light text-secondary border" style="font-size: 10px;">Normal</span>`;

                return `
                    <tr class="${rowClass}">
                        <td class="text-center text-muted" style="font-size: 11px;">${sIdx + 1}</td>
                        <td class="${timeClass} font-monospace" style="font-size: 11.5px;">${fmtAppTime12h(s.start_time)}</td>
                        <td class="${timeClass} font-monospace" style="font-size: 11.5px;">${fmtAppTime12h(s.end_time)}</td>
                        <td class="text-end ${isLunch ? 'text-danger fw-bold' : 'text-primary fw-semibold'}" style="font-size: 11.5px;">${s.duration_formatted || fmtAppDuration(s.duration_seconds)}</td>
                        <td class="text-center">${badgeHtml}</td>
                    </tr>
                `;
            }).join('');

            return `
                <tr class="${hasLunchUsage ? 'bg-danger bg-opacity-10' : ''}">
                    <td class="align-middle text-start py-2">
                        <div class="fw-bold ${hasLunchUsage ? 'text-danger' : 'text-dark'}" style="font-size: 13px;">${item.app_name}</div>
                        <small class="text-muted d-block font-monospace" style="font-size: 10px;">${item.package_name || ''}</small>
                    </td>
                    <td class="align-middle text-center py-2">
                        <span class="badge bg-light text-dark border px-2 py-1" style="font-size: 11px;">
                            ${sessions.length > 0 ? `${item.sessions_count || sessions.length}x` : '-'}
                        </span>
                    </td>
                    <td class="align-middle text-center py-2">
                        ${hasLunchUsage
                            ? `<span class="badge bg-danger text-white px-2 py-1" style="font-size: 11px;">${fmtAppDuration(appLunchSec)}</span>`
                            : `<span class="text-muted small">-</span>`}
                    </td>
                    <td class="align-middle text-end py-2">
                        <div class="fw-bold ${hasLunchUsage ? 'text-danger' : 'text-dark'}" style="font-size: 12.5px;">${item.total_formatted || fmtAppDuration(appTotalSec)}</div>
                        <div class="progress mt-1 ms-auto" style="height: 4px; width: 65px;">
                            <div class="progress-bar ${hasLunchUsage ? 'bg-danger' : 'bg-primary'}" style="width: ${pct}%"></div>
                        </div>
                    </td>
                    <td class="align-middle text-center py-2">
                        ${sessions.length > 0
                            ? `<button type="button" class="btn btn-outline-secondary btn-sm py-0 px-2" style="font-size: 11px;" onclick="toggleAppBreakdown('${collapseId}', this)">
                                   <i class="bi bi-chevron-down me-1"></i>Logs (${sessions.length})
                               </button>`
                            : `<span class="text-muted small">-</span>`}
                    </td>
                </tr>
                ${sessions.length > 0 ? `
                <tr id="${collapseId}" class="d-none bg-light">
                    <td colspan="5" class="p-2">
                        <div class="border rounded bg-white overflow-hidden">
                            <table class="table table-sm mb-0 align-middle">
                                <thead class="table-light text-muted" style="font-size: 10.5px;">
                                    <tr>
                                        <th class="text-center" style="width: 38px;">#</th>
                                        <th>Start Time</th>
                                        <th>End Time</th>
                                        <th class="text-end">Duration</th>
                                        <th class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>${sessionRowsHtml}</tbody>
                            </table>
                        </div>
                    </td>
                </tr>` : ''}
            `;
        }).join('');

        Swal.fire({
            title: `<div class="d-flex align-items-center justify-content-center gap-2"><i class="bi bi-phone text-primary"></i><span>App Usage Tracking</span></div>`,
            html: `
                <div class="text-start mt-2">
                    <div class="d-flex flex-wrap justify-content-between align-items-center bg-light p-2.5 rounded-3 border mb-3 gap-2">
                        <div>
                            <div class="small text-muted fw-bold text-uppercase" style="font-size: 10px;">Employee</div>
                            <div class="fw-bold text-primary">${employeeName || 'Employee'}</div>
                        </div>
                        <div>
                            <div class="small text-muted fw-bold text-uppercase" style="font-size: 10px;">Site &amp; Date</div>
                            <div class="fw-semibold text-dark small">${siteName || 'N/A'} &bull; ${attendanceDate || ''}</div>
                        </div>
                        <div>
                            <div class="small text-muted fw-bold text-uppercase" style="font-size: 10px;">Site Lunch Time</div>
                            <div class="fw-semibold text-danger small"><i class="bi bi-clock me-1"></i>${lunchWindowText}</div>
                        </div>
                    </div>

                    <div class="table-responsive border rounded" style="max-height: 360px; overflow-y: auto;">
                        <table class="table table-sm table-hover mb-0">
                            <thead class="table-light sticky-top" style="z-index: 2;">
                                <tr>
                                    <th class="text-start">Application</th>
                                    <th class="text-center">Opens</th>
                                    <th class="text-center text-danger">Lunch Usage</th>
                                    <th class="text-end">Total Usage</th>
                                    <th class="text-center">Breakdown</th>
                                </tr>
                            </thead>
                            <tbody>
                                ${tableRows}
                            </tbody>
                        </table>
                    </div>

                    <div class="row g-2 mt-3">
                        <div class="col-4">
                            <div class="p-2.5 rounded-3 border bg-primary bg-opacity-10 text-center">
                                <div class="text-muted fw-bold text-uppercase" style="font-size: 10px;">Total App Usage</div>
                                <div class="fw-bold text-primary fs-6 font-monospace">${fmtAppDuration(totalAllSeconds)}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-3 border border-danger border-opacity-25 bg-danger bg-opacity-10 text-center">
                                <div class="text-danger fw-bold text-uppercase" style="font-size: 10px;">Lunch Time (Red)</div>
                                <div class="fw-bold text-danger fs-6 font-monospace">${fmtAppDuration(lunchSeconds)}</div>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="p-2.5 rounded-3 border border-success border-opacity-25 bg-success bg-opacity-10 text-center">
                                <div class="text-success fw-bold text-uppercase" style="font-size: 10px;">Minus Lunch Time</div>
                                <div class="fw-bold text-success fs-6 font-monospace">${fmtAppDuration(netSeconds)}</div>
                            </div>
                        </div>
                    </div>

                    <div class="d-flex justify-content-end mt-3">
                        <button type="button" class="btn btn-success btn-sm shadow-sm" onclick="downloadAppUsageExcel()">
                            <i class="bi bi-file-earmark-excel me-1"></i> Download Excel Breakdown
                        </button>
                    </div>
                </div>
            `,
            width: '820px',
            confirmButtonColor: '#0a58ca',
            confirmButtonText: 'Close',
        });
    }

    function downloadAppUsageExcel() {
        const ctx = window._currentAppUsageExport;
        if (!ctx) return;

        const { employeeName, employeePhone, siteName, empCode, attendanceDate, appsList, totalAllSeconds, lunchSeconds, netSeconds, lunchStart, lunchEnd } = ctx;
        const lunchWindowText = fmtLunchWindowText(lunchStart, lunchEnd);

        const summaryRows = appsList.map((item, idx) => {
            const hasLunch = (item.lunch_seconds || 0) > 0;
            const rowBg = hasLunch ? 'background-color: #FEF2F2;' : '';
            const nameColor = hasLunch ? 'color: #B91C1C;' : 'color: #0F172A;';
            const opens = item.sessions_count || (item.sessions ? item.sessions.length : 0);
            const lunchFmt = hasLunch ? fmtAppDuration(item.lunch_seconds) : '-';
            const totalFmt = item.total_formatted || fmtAppDuration(item.total_seconds || 0);

            return `
                <tr style="${rowBg}">
                    <td style="text-align: center; border: 1px solid #CBD5E1; padding: 7px;">${idx + 1}</td>
                    <td style="border: 1px solid #CBD5E1; padding: 7px; font-weight: bold; ${nameColor}">${item.app_name}</td>
                    <td style="border: 1px solid #CBD5E1; padding: 7px; color: #64748B; mso-number-format:'\\@';">${item.package_name || ''}</td>
                    <td style="text-align: center; border: 1px solid #CBD5E1; padding: 7px; mso-number-format:'\\@';">${opens > 0 ? opens + 'x' : '-'}</td>
                    <td style="text-align: center; border: 1px solid #CBD5E1; padding: 7px; ${hasLunch ? 'color: #DC2626; font-weight: bold;' : 'color: #94A3B8;'} mso-number-format:'\\@';">${lunchFmt}</td>
                    <td style="text-align: center; border: 1px solid #CBD5E1; padding: 7px; font-weight: bold; ${nameColor} mso-number-format:'\\@';">${totalFmt}</td>
                </tr>
            `;
        }).join('');

        let sessionBreakdownRows = '';
        let logIdx = 1;
        appsList.forEach(item => {
            (item.sessions || []).forEach(s => {
                const isLunch = Boolean(s.is_during_lunch);
                const bg = isLunch ? 'background-color: #FEE2E2; color: #B91C1C; font-weight: bold;' : 'color: #1E293B;';
                sessionBreakdownRows += `
                    <tr>
                        <td style="text-align: center; border: 1px solid #CBD5E1; padding: 6px; ${bg}">${logIdx++}</td>
                        <td style="border: 1px solid #CBD5E1; padding: 6px; font-weight: bold; ${bg}">${item.app_name}</td>
                        <td style="border: 1px solid #CBD5E1; padding: 6px; text-align: center; mso-number-format:'\\@'; ${bg}">${fmtAppTime12h(s.start_time)}</td>
                        <td style="border: 1px solid #CBD5E1; padding: 6px; text-align: center; mso-number-format:'\\@'; ${bg}">${fmtAppTime12h(s.end_time)}</td>
                        <td style="border: 1px solid #CBD5E1; padding: 6px; text-align: center; mso-number-format:'\\@'; ${bg}">${s.duration_formatted || fmtAppDuration(s.duration_seconds)}</td>
                        <td style="border: 1px solid #CBD5E1; padding: 6px; text-align: center; ${bg}">${isLunch ? 'DURING LUNCH (RED)' : 'Normal'}</td>
                    </tr>
                `;
            });
        });

        const html = `
            <html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">
            <head>
                <meta charset="utf-8">
                <style>
                    body { font-family: Calibri, Arial, sans-serif; }
                    table { border-collapse: collapse; width: 100%; }
                    th, td { font-family: Calibri, Arial, sans-serif; font-size: 11pt; vertical-align: middle; }
                </style>
            </head>
            <body>
                <table>
                    <colgroup>
                        <col width="55">
                        <col width="190">
                        <col width="240">
                        <col width="110">
                        <col width="125">
                        <col width="130">
                    </colgroup>
                    <tr>
                        <th colspan="6" style="background-color:#1E3A8A;color:#FFFFFF;font-size:15pt;font-weight:bold;text-align:center;padding:12px;height:36px;">
                            APP USAGE BREAKDOWN REPORT
                        </th>
                    </tr>
                    <tr><td colspan="6"></td></tr>
                    <tr>
                        <td style="background:#F1F5F9;font-weight:bold;padding:7px;border:1px solid #CBD5E1;">Employee:</td>
                        <td colspan="2" style="padding:7px;border:1px solid #CBD5E1;font-weight:bold;color:#0F172A;">${employeeName || 'N/A'}</td>
                        <td style="background:#F1F5F9;font-weight:bold;padding:7px;border:1px solid #CBD5E1;">Emp Code:</td>
                        <td colspan="2" style="padding:7px;border:1px solid #CBD5E1;mso-number-format:'\\@';">${empCode || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td style="background:#F1F5F9;font-weight:bold;padding:7px;border:1px solid #CBD5E1;">Phone:</td>
                        <td colspan="2" style="padding:7px;border:1px solid #CBD5E1;mso-number-format:'\\@';">${employeePhone || 'N/A'}</td>
                        <td style="background:#F1F5F9;font-weight:bold;padding:7px;border:1px solid #CBD5E1;">Site:</td>
                        <td colspan="2" style="padding:7px;border:1px solid #CBD5E1;">${siteName || 'N/A'}</td>
                    </tr>
                    <tr>
                        <td style="background:#F1F5F9;font-weight:bold;padding:7px;border:1px solid #CBD5E1;">Date:</td>
                        <td colspan="2" style="padding:7px;border:1px solid #CBD5E1;mso-number-format:'\\@';">${attendanceDate || 'N/A'}</td>
                        <td style="background:#F1F5F9;font-weight:bold;padding:7px;border:1px solid #CBD5E1;">Site Lunch Time:</td>
                        <td colspan="2" style="padding:7px;border:1px solid #CBD5E1;color:#DC2626;font-weight:bold;">${lunchWindowText}</td>
                    </tr>
                    <tr>
                        <td style="background:#EFF6FF;font-weight:bold;padding:7px;border:1px solid #CBD5E1;color:#1E40AF;">Total Usage:</td>
                        <td style="padding:7px;border:1px solid #CBD5E1;font-weight:bold;color:#1E40AF;mso-number-format:'\\@';">${fmtAppDuration(totalAllSeconds)}</td>
                        <td style="background:#FEF2F2;font-weight:bold;padding:7px;border:1px solid #CBD5E1;color:#DC2626;">Lunch Time (Red): ${fmtAppDuration(lunchSeconds)}</td>
                        <td colspan="2" style="background:#ECFDF5;font-weight:bold;padding:7px;border:1px solid #CBD5E1;color:#047857;text-align:right;">Minus Lunch Time:</td>
                        <td style="background:#ECFDF5;padding:7px;border:1px solid #CBD5E1;font-weight:bold;color:#047857;text-align:center;mso-number-format:'\\@';">${fmtAppDuration(netSeconds)}</td>
                    </tr>
                    <tr><td colspan="6"></td></tr>
                    <tr style="background-color: #1E40AF; color: #FFFFFF; font-weight: bold; text-align: center; height: 30px;">
                        <th style="border: 1px solid #3B82F6; padding: 8px;">SL</th>
                        <th style="border: 1px solid #3B82F6; padding: 8px; text-align: left;">App Name</th>
                        <th style="border: 1px solid #3B82F6; padding: 8px; text-align: left;">Package Name</th>
                        <th style="border: 1px solid #3B82F6; padding: 8px;">Opens</th>
                        <th style="border: 1px solid #3B82F6; padding: 8px;">Lunch Usage</th>
                        <th style="border: 1px solid #3B82F6; padding: 8px;">Total Time</th>
                    </tr>
                    ${summaryRows}
                    <tr style="background-color: #F8FAFC; font-weight: bold;">
                        <td colspan="4" style="text-align: right; border: 1px solid #CBD5E1; padding: 8px;">TOTAL APP USAGE:</td>
                        <td style="text-align: center; border: 1px solid #CBD5E1; padding: 8px; color: #DC2626; mso-number-format:'\\@';">${fmtAppDuration(lunchSeconds)}</td>
                        <td style="text-align: center; border: 1px solid #CBD5E1; padding: 8px; color: #1E40AF; mso-number-format:'\\@';">${fmtAppDuration(totalAllSeconds)}</td>
                    </tr>
                    <tr style="background-color: #ECFDF5; font-weight: bold;">
                        <td colspan="5" style="text-align: right; border: 1px solid #CBD5E1; padding: 8px; color: #047857;">MINUS LUNCH TIME (NET USAGE):</td>
                        <td style="text-align: center; border: 1px solid #CBD5E1; padding: 8px; color: #047857; mso-number-format:'\\@';">${fmtAppDuration(netSeconds)}</td>
                    </tr>
                    ${sessionBreakdownRows ? `
                        <tr><td colspan="6"></td></tr>
                        <tr><th colspan="6" style="background-color: #334155; color: #FFFFFF; padding: 9px; text-align: left; font-size: 12pt;">DETAILED START / END SESSION LOGS (${logIdx - 1} Sessions)</th></tr>
                        <tr style="background-color: #E2E8F0; font-weight: bold; text-align: center; height: 28px;">
                            <th style="border: 1px solid #CBD5E1; padding: 6px;">SL</th>
                            <th style="border: 1px solid #CBD5E1; padding: 6px; text-align: left;">App Name</th>
                            <th style="border: 1px solid #CBD5E1; padding: 6px;">Start Time</th>
                            <th style="border: 1px solid #CBD5E1; padding: 6px;">End Time</th>
                            <th style="border: 1px solid #CBD5E1; padding: 6px;">Duration</th>
                            <th style="border: 1px solid #CBD5E1; padding: 6px;">Window Status</th>
                        </tr>
                        ${sessionBreakdownRows}
                    ` : ''}
                </table>
            </body>
            </html>
        `;

        const blob = new Blob(['\ufeff', html], { type: 'application/vnd.ms-excel;charset=utf-8' });
        const cleanName = (employeeName || 'employee').replace(/[^a-z0-9]/gi, '_').toLowerCase();
        const cleanDate = (attendanceDate || 'record').replace(/[^a-z0-9]/gi, '_');
        const link = document.createElement('a');
        const objectUrl = window.URL.createObjectURL(blob);
        link.href = objectUrl;
        link.download = `app_usage_${cleanName}_${cleanDate}.xls`;
        link.style.display = 'none';
        document.body.appendChild(link);
        link.click();
        setTimeout(() => {
            if (link.parentNode) link.parentNode.removeChild(link);
            window.URL.revokeObjectURL(objectUrl);
        }, 3000);
    }
</script>
