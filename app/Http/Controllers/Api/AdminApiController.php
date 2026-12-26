<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Geofence;
use App\Models\Attendance;
use App\Models\OutsideAttendance;
use App\Models\EmployeeLocation;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Models\Plan;
use App\Models\Transaction;
use App\Models\Subscription;
use Razorpay\Api\Api;
use Illuminate\Support\Facades\Log;
use Kreait\Firebase\Factory;
use Kreait\Firebase\Messaging\CloudMessage;
use Kreait\Firebase\Messaging\Notification;
use Kreait\Firebase\Messaging\AndroidConfig;

class AdminApiController extends Controller
{
    public function dashboard(Request $request)
    {
        $adminId = $request->user()->id;

        $totalEmployees = User::where('admin_id', $adminId)->where('role', 'employee')->count();
        $totalGeofences = Geofence::where('admin_id', $adminId)->count();

        $employeeIds = User::where('admin_id', $adminId)->where('role', 'employee')->pluck('id');

        $today = Carbon::today();

        // Get employees who checked in onsite today
        $onsitePresent = Attendance::whereIn('employee_id', $employeeIds)
            ->whereDate('created_at', $today)
            ->pluck('employee_id')
            ->toArray();

        // Get employees who checked in outside today
        $outsidePresent = OutsideAttendance::whereIn('employee_id', $employeeIds)
            ->whereDate('created_at', $today)
            ->pluck('employee_id')
            ->toArray();

        $allPresentIds = array_unique(array_merge($onsitePresent, $outsidePresent));
        $todayPresentCount = count($allPresentIds);
        $activeEmployeesCount = User::where('admin_id', $adminId)->where('role', 'employee')->where('is_active', true)->count();
        $todayAbsentCount = max(0, $activeEmployeesCount - $todayPresentCount);

        $user = $request->user();
        
        $currentPlanName = 'Free / Trial';
        if ($user->activeSubscription) {
            $currentPlanName = $user->activeSubscription->plan_name ?? 'Free / Trial';
        }

        $subscriptionDaysLeft = 0;
        $subscriptionPercentage = 100;
        $isExpired = true;

        if ($user->subscription_expires_at) {
            $endDate = Carbon::parse($user->subscription_expires_at);
            $now = Carbon::now();
            
            $daysLeft = number_format($now->floatDiffInDays($endDate, false), 2, '.', '');
            
            if ($daysLeft > 0) {
                $latestTx = \App\Models\Transaction::where('user_id', $adminId)
                    ->whereIn('status', ['paid', 'successful', 'completed'])
                    ->latest()
                    ->first();
                
                $startDate = $latestTx ? $latestTx->created_at : $user->created_at;
                
                $totalDays = max(1, $startDate->diffInDays($endDate));
                $passedDays = max(0, $startDate->diffInDays($now));
                
                $subscriptionPercentage = min(100, ($passedDays / $totalDays) * 100);
                $subscriptionDaysLeft = $daysLeft;
                $isExpired = false;
            }
        }

        $hasClaimedTrial = \App\Models\Transaction::where('user_id', $user->id)
            ->where('status', 'successful')
            ->whereHas('plan', function($q) {
                $q->where('is_trial', true);
            })->exists();

        $trialPlan = Plan::where('active', true)->where('is_trial', true)->first();

        return response()->json([
            'total_geofences' => $totalGeofences,
            'total_employees' => $totalEmployees,
            'today_present' => $todayPresentCount,
            'today_absent' => $todayAbsentCount,
            'subscription_status' => $user->subscription_status ?? 'Inactive',
            'subscription_expires_at' => $user->subscription_expires_at ? Carbon::parse($user->subscription_expires_at)->format('M d, Y') : 'N/A',
            'current_plan_name' => $currentPlanName,
            'subscription_days_left' => $subscriptionDaysLeft,
            'subscription_percentage' => $subscriptionPercentage,
            'is_expired' => $isExpired,
            'has_claimed_trial' => $hasClaimedTrial,
            'trial_plan_name' => $trialPlan ? $trialPlan->name : 'Trial Pack',
            'trial_plan_price' => $trialPlan ? $trialPlan->price : 0,
        ]);
    }

    public function todayPresent(Request $request)
    {
        $adminId = $request->user()->id;
        $employeeIds = User::where('admin_id', $adminId)->where('role', 'employee')->pluck('id');
        $today = Carbon::today();

        $onsitePresent = Attendance::whereIn('employee_id', $employeeIds)
            ->whereDate('created_at', $today)
            ->pluck('employee_id')
            ->toArray();

        $outsidePresent = OutsideAttendance::whereIn('employee_id', $employeeIds)
            ->whereDate('created_at', $today)
            ->pluck('employee_id')
            ->toArray();

        $allPresentIds = array_unique(array_merge($onsitePresent, $outsidePresent));

        $presentEmployeesClean = [];

        foreach ($allPresentIds as $empId) {
            $employee = User::with('designation')->find($empId);
            if (!$employee) {
                continue;
            }
            
            $onsiteAttendances = Attendance::with('geofence')->where('employee_id', $empId)
                ->whereDate('date', $today)->orderBy('created_at', 'asc')->get();
                
            $outsideAttendances = OutsideAttendance::where('employee_id', $empId)
                ->whereDate('date', $today)->orderBy('created_at', 'asc')->get();
            
            foreach ($outsideAttendances as $oa) {
                $oa->attendance_type = 'outside';
            }

            $allRecords = $onsiteAttendances->concat($outsideAttendances)->sortBy('created_at')->values();

            if ($allRecords->isEmpty()) {
                continue;
            }

            $firstRecord = $allRecords->first();
            $lastRecord = $allRecords->last();
            $hasActiveSession = $allRecords->contains(fn($r) => empty($r->check_out));

            $earliestCheckIn = $firstRecord->check_in ? Carbon::parse($firstRecord->check_in)->format('h:i A') : '--:--';
            $latestCheckOut = $hasActiveSession ? null : ($lastRecord->check_out ? Carbon::parse($lastRecord->check_out)->format('h:i A') : null);

            $totalWorkedSeconds = 0;
            $hasAnyCompleted = false;

            foreach ($allRecords as $rec) {
                if ($rec->check_in && $rec->check_out) {
                    $in = Carbon::parse($rec->check_in);
                    $out = Carbon::parse($rec->check_out);
                    $totalWorkedSeconds += abs($in->diffInSeconds($out));
                    $hasAnyCompleted = true;
                }
            }

            if ($hasAnyCompleted || $totalWorkedSeconds > 0) {
                $hoursPart = floor($totalWorkedSeconds / 3600);
                $minutesPart = floor(($totalWorkedSeconds % 3600) / 60);
                $secondsPart = $totalWorkedSeconds % 60;
                $hoursFormatted = sprintf('%02d:%02d:%02d', $hoursPart, $minutesPart, $secondsPart);
            } else {
                $hoursFormatted = '--:--:--';
            }

            $displayRecord = $lastRecord;
            $hasSuperadminCheckout = $allRecords->contains(fn($r) => (bool) ($r->superadmin_checked_out ?? false));
            $location = ($displayRecord->attendance_type == 'outside')
                ? ($displayRecord->checkin_location ?? 'Outside')
                : ($displayRecord->geofence->name ?? 'N/A');

            $resolvedAppUsages = [];
            if (!$hasSuperadminCheckout) {
                // Pick the latest non-empty app_usages across today's sessions (or aggregate if multiple)
                $sessionsWithUsage = $allRecords->filter(fn($r) => !empty($r->app_usages));
                if ($sessionsWithUsage->count() === 1) {
                    $resolvedAppUsages = $sessionsWithUsage->first()->app_usages;
                } elseif ($sessionsWithUsage->count() > 1) {
                    $summaryMap = [];
                    $lunchStart = null;
                    $lunchEnd = null;
                    foreach ($sessionsWithUsage as $sess) {
                        $u = $sess->app_usages;
                        if (is_string($u)) {
                            $u = json_decode($u, true);
                        }
                        if (!is_array($u)) continue;
                        if (empty($lunchStart) && !empty($u['lunch_start_time'])) $lunchStart = $u['lunch_start_time'];
                        if (empty($lunchEnd) && !empty($u['lunch_end_time'])) $lunchEnd = $u['lunch_end_time'];

                        foreach (($u['before_lunch'] ?? []) as $app) {
                            $pkg = $app['package_name'] ?? ($app['app_name'] ?? 'unknown');
                            $sec = (int) ($app['usage_seconds'] ?? ($app['before_lunch_seconds'] ?? 0));
                            if ($sec <= 0) continue;
                            if (!isset($summaryMap[$pkg])) {
                                $summaryMap[$pkg] = [
                                    'package_name' => $pkg,
                                    'app_name' => $app['app_name'] ?? $pkg,
                                    'before_lunch_seconds' => 0,
                                    'after_lunch_seconds' => 0,
                                    'total_seconds' => 0,
                                ];
                            }
                            $summaryMap[$pkg]['before_lunch_seconds'] += $sec;
                            $summaryMap[$pkg]['total_seconds'] += $sec;
                        }
                        foreach (($u['after_lunch'] ?? []) as $app) {
                            $pkg = $app['package_name'] ?? ($app['app_name'] ?? 'unknown');
                            $sec = (int) ($app['usage_seconds'] ?? ($app['after_lunch_seconds'] ?? 0));
                            if ($sec <= 0) continue;
                            if (!isset($summaryMap[$pkg])) {
                                $summaryMap[$pkg] = [
                                    'package_name' => $pkg,
                                    'app_name' => $app['app_name'] ?? $pkg,
                                    'before_lunch_seconds' => 0,
                                    'after_lunch_seconds' => 0,
                                    'total_seconds' => 0,
                                ];
                            }
                            $summaryMap[$pkg]['after_lunch_seconds'] += $sec;
                            $summaryMap[$pkg]['total_seconds'] += $sec;
                        }
                    }
                    if (!empty($summaryMap)) {
                        $fmt = function ($secs) {
                            $h = floor($secs / 3600);
                            $m = floor(($secs % 3600) / 60);
                            $s = $secs % 60;
                            if ($h > 0) return "{$h}h {$m}m";
                            if ($m > 0) return "{$m}m {$s}s";
                            return "{$s}s";
                        };
                        $summaryList = [];
                        $totalSecs = 0;
                        foreach ($summaryMap as $item) {
                            $item['before_lunch_formatted'] = $fmt($item['before_lunch_seconds']);
                            $item['after_lunch_formatted'] = $fmt($item['after_lunch_seconds']);
                            $item['total_formatted'] = $fmt($item['total_seconds']);
                            $totalSecs += $item['total_seconds'];
                            $summaryList[] = $item;
                        }
                        usort($summaryList, fn($a, $b) => $b['total_seconds'] <=> $a['total_seconds']);
                        $resolvedAppUsages = [
                            'summary' => $summaryList,
                            'total_tracked_seconds' => $totalSecs,
                            'total_tracked_formatted' => $fmt($totalSecs),
                            'lunch_start_time' => $lunchStart,
                            'lunch_end_time' => $lunchEnd,
                        ];
                    }
                }
            }

            $presentEmployeesClean[] = [
                'id' => $employee->id,
                'employee_id' => $employee->employee_id ?? 'N/A',
                'name' => $employee->name,
                'email' => $employee->email,
                'phone' => $employee->phone ?? 'N/A',
                'designation' => $employee->designation ? $employee->designation->name : 'Employee',
                
                'type' => ucfirst($displayRecord->attendance_type ?? 'Normal'),
                'phone_restriction' => (bool) ($employee->phone_used_restricted ?? false),
                'superadmin_checked_out' => $hasSuperadminCheckout,
                'app_usages' => $resolvedAppUsages,
                'check_in' => $earliestCheckIn,
                'check_out' => $latestCheckOut,
                'hours' => $hoursFormatted,
                'location' => $location,
            ];
        }

        return response()->json([
            'present_employees' => $presentEmployeesClean
        ]);
    }

    public function todayAbsent(Request $request)
    {
        $adminId = $request->user()->id;
        $employeeIds = User::where('admin_id', $adminId)->where('role', 'employee')->pluck('id');
        $today = Carbon::today();

        $onsitePresent = Attendance::whereIn('employee_id', $employeeIds)
            ->whereDate('created_at', $today)
            ->pluck('employee_id')
            ->toArray();

        $outsidePresent = OutsideAttendance::whereIn('employee_id', $employeeIds)
            ->whereDate('created_at', $today)
            ->pluck('employee_id')
            ->toArray();

        $allPresentIds = array_unique(array_merge($onsitePresent, $outsidePresent));

        $absentEmployees = User::with(['designation', 'geofences'])->where('admin_id', $adminId)
            ->where('role', 'employee')
            ->where('is_active', true)
            ->whereNotIn('id', $allPresentIds)
            ->get()->map(function($user) {
                return [
                    'id' => $user->id,
                    'employee_id' => $user->employee_id ?? 'N/A',
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone ?? 'N/A',
                    'designation' => $user->designation ? $user->designation->name : 'Employee',
                    'geofences' => $user->geofences->pluck('name')->toArray()
                ];
            });

        return response()->json([
            'absent_employees' => $absentEmployees
        ]);
    }

    public function trackEmployee(Request $request, $employeeId)
    {
        $adminId = $request->user()->id;

        // Verify this employee belongs to the admin
        $employee = User::where('id', $employeeId)
            ->where('admin_id', $adminId)
            ->where('role', 'employee')
            ->first();

        if (!$employee) {
            return response()->json(['message' => 'Employee not found'], 404);
        }

        $location = EmployeeLocation::where('employee_id', $employeeId)->first();

        if (!$location) {
            return response()->json(['message' => 'No location data available'], 404);
        }

        $attendance = Attendance::with('geofence')->where('employee_id', $employee->id)
            ->whereDate('created_at', Carbon::today())
            ->latest()
            ->first();

        $attendanceType = 'none';
        $geofenceData = null;

        if ($attendance) {
            $attendanceType = 'onsite';
            if ($attendance->geofence) {
                $geofenceData = [
                    'name' => $attendance->geofence->name,
                    'latitude' => $attendance->geofence->latitude,
                    'longitude' => $attendance->geofence->longitude,
                    'radius' => $attendance->geofence->radius,
                    'tracking_radius' => $attendance->geofence->tracking_radius,
                ];
            }
        } else {
            $attendance = OutsideAttendance::where('employee_id', $employee->id)
                ->whereDate('created_at', Carbon::today())
                ->latest()
                ->first();
            if ($attendance) {
                $attendanceType = 'outside';
            }
        }

        return response()->json([
            'employee_name' => $employee->name,
            'latitude' => $location->latitude,
            'longitude' => $location->longitude,
            'last_updated' => $location->updated_at->diffForHumans(),
            'attendance_type' => $attendanceType,
            'geofence' => $geofenceData,
            'checkin_location' => $attendanceType === 'outside' ? $attendance->checkin_location : null,
        ]);
    }

    public function getSettings(Request $request)
    {
        $admin = $request->user();

        return response()->json([
            'id' => $admin->id,
            'name' => $admin->name,
            'email' => $admin->email,
            'phone' => $admin->phone,
            'business_name' => $admin->business_name,
            'gst_number' => $admin->gst_number,
            'address_line_1' => $admin->address_line_1,
            'address_line_2' => $admin->address_line_2,
            'city' => $admin->city,
            'state' => $admin->state,
            'zip_code' => $admin->zip_code,
        ]);
    }

    public function updateSettings(Request $request)
    {
        $admin = $request->user();

        $validator = Validator::make($request->all(), [
            'name' => 'required|string|max:255',
            'email' => 'required|string|email|max:255|unique:users,email,'.$admin->id,
            'phone' => 'nullable|string|max:20',
            'business_name' => 'nullable|string|max:255',
            'gst_number' => 'nullable|string|max:255',
            'address_line_1' => 'nullable|string|max:255',
            'address_line_2' => 'nullable|string|max:255',
            'city' => 'nullable|string|max:255',
            'state' => 'nullable|string|max:255',
            'zip_code' => 'nullable|string|max:20',
            'password' => 'nullable|string|min:8',
        ]);

        if ($validator->fails()) {
            return response()->json(['message' => $validator->errors()->first()], 422);
        }

        $admin->name = $request->name;
        $admin->email = $request->email;
        $admin->phone = $request->phone;
        $admin->business_name = $request->business_name;
        $admin->gst_number = $request->gst_number;
        $admin->address_line_1 = $request->address_line_1;
        $admin->address_line_2 = $request->address_line_2;
        $admin->city = $request->city;
        $admin->state = $request->state;
        $admin->zip_code = $request->zip_code;

        if ($request->filled('password')) {
            $admin->password = Hash::make($request->password);
        }

        $admin->save();

        return response()->json([
            'message' => 'Settings updated successfully',
            'admin' => $admin
        ]);
    }

    public function getSubscriptionPlans(Request $request)
    {
        $user = $request->user();
        $plans = Plan::where('active', true)->get();
        
        $hasTrial = Transaction::where('user_id', $user->id)
            ->where('status', 'successful')
            ->whereHas('plan', function($q) {
                $q->where('is_trial', true);
            })->exists();

        $currentEmployees = $user->employees()->count();
        $minEmployees = max(10, $currentEmployees);

        $availablePlans = $plans->filter(function($plan) use ($hasTrial) {
            // Hide trial plan if they already had a trial
            if ($plan->is_trial && $hasTrial) {
                return false;
            }
            return true;
        })->values();

        return response()->json([
            'success' => true,
            'min_employees' => $minEmployees,
            'plans' => $availablePlans
        ]);
    }

    public function createSubscriptionOrder(Request $request)
    {
        $request->validate([
            'plan_id' => 'required|exists:plans,id',
            'employee_count' => 'nullable|integer|min:0',
        ]);

        $plan = Plan::findOrFail($request->plan_id);
        $user = $request->user();
        $currentEmployees = $user->employees()->count();
        $minEmployees = max($plan->employee_count ?? 10, $currentEmployees);
        
        $employeeCount = $request->employee_count ?? $minEmployees;
        
        // Enforce backend validation
        if ($employeeCount < $minEmployees) {
            $employeeCount = $minEmployees;
        }

        if ($plan->is_trial) {
            $hasTrial = Transaction::where('user_id', $user->id)
                ->where('status', 'successful')
                ->whereHas('plan', function($q) {
                    $q->where('is_trial', true);
                })->exists();

            if ($hasTrial) {
                return response()->json(['success' => false, 'message' => 'You have already claimed a trial pack.'], 403);
            }
            $amount = 2; // Trigger Razorpay for 2 INR for trial
        } else {
            $amount = $plan->price + ($plan->price_per_employee * $employeeCount);
        }
        
        $api = new Api(config('services.razorpay.key'), config('services.razorpay.secret'));

        try {
            $order = $api->order->create([
                'receipt'         => 'order_rcptid_' . time(),
                'amount'          => $amount * 100, // amount in paise
                'currency'        => 'INR',
                'payment_capture' => 1 // auto capture
            ]);

            // Cache employee count for verification step
            cache(['api_order_employee_count_'.$order['id'] => $employeeCount], now()->addHours(2));

            return response()->json([
                'success' => true,
                'order_id' => $order['id'],
                'amount' => $amount * 100,
                'key' => config('services.razorpay.key'),
                'plan_id' => $plan->id,
                'plan_name' => $plan->name,
            ]);
        } catch (\Exception $e) {
            Log::error('Razorpay Error: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => $e->getMessage()], 500);
        }
    }

    public function verifySubscriptionPayment(Request $request)
    {
        $request->validate([
            'razorpay_payment_id' => 'required',
            'razorpay_order_id' => 'required',
            'razorpay_signature' => 'required',
            'plan_id' => 'required|exists:plans,id',
        ]);
        
        $user = $request->user();
        $plan = Plan::findOrFail($request->plan_id);
        $employeeCount = cache('api_order_employee_count_'.$request->razorpay_order_id, 10);

        if ($plan->is_trial && str_starts_with($request->razorpay_payment_id, 'free_trial_')) {
            return response()->json(['success' => true, 'message' => 'Trial already processed.']);
        }

        $api = new Api(config('services.razorpay.key'), config('services.razorpay.secret'));
        
        $attributes = [
            'razorpay_order_id' => $request->razorpay_order_id,
            'razorpay_payment_id' => $request->razorpay_payment_id,
            'razorpay_signature' => $request->razorpay_signature
        ];

        try {
            $api->utility->verifyPaymentSignature($attributes);
            
            // Prevent duplicate transaction processing using atomic locks
            $lock = \Illuminate\Support\Facades\Cache::lock('api_payment_process_'.$request->razorpay_payment_id, 10);
            
            if (!$lock->get()) {
                return response()->json(['success' => true, 'message' => 'Subscription activated successfully']);
            }

            $existingTransaction = Transaction::where('razorpay_payment_id', $request->razorpay_payment_id)->first();
            if ($existingTransaction) {
                $lock->release();
                return response()->json(['success' => true, 'message' => 'Subscription activated successfully']);
            }

            // Payment is successful
            $amount = $plan->price + ($plan->price_per_employee * $employeeCount);

            // Record transaction
            $transaction = Transaction::create([
                'user_id' => $user->id,
                'plan_id' => $plan->id,
                'razorpay_payment_id' => $request->razorpay_payment_id,
                'razorpay_order_id' => $request->razorpay_order_id,
                'amount' => $amount,
                'currency' => 'INR',
                'status' => 'successful',
                'employee_count' => $employeeCount,
            ]);

            // Update user subscription
            $expiresAt = Carbon::now()->addDays($plan->duration_days);
            
            // Invalidate previous subscriptions
            Subscription::where('user_id', $user->id)->where('status', 'active')->update(['status' => 'expired']);

            // Create new snapshot subscription
            Subscription::create([
                'user_id' => $user->id,
                'transaction_id' => $transaction->id,
                'plan_name' => $plan->name,
                'features' => $plan->features,
                'price' => $amount,
                'duration_days' => $plan->duration_days,
                'employee_count' => $employeeCount,
                'starts_at' => Carbon::now(),
                'expires_at' => $expiresAt,
                'status' => 'active',
            ]);

            $user->update([
                'plan_id' => $plan->id,
                'subscription_status' => 'active',
                'subscription_expires_at' => $expiresAt,
            ]);

            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\InvoiceMail($transaction));
            } catch (\Exception $mailException) {
                Log::error('Failed to send invoice email from API: ' . $mailException->getMessage());
            }

            $lock->release();

            return response()->json(['success' => true, 'message' => 'Subscription activated successfully']);
        } catch (\Exception $e) {
            Log::error('Razorpay Signature Verification Failed: ' . $e->getMessage());
            return response()->json(['success' => false, 'message' => 'Payment verification failed'], 400);
        }
    }

    public function transactions(Request $request)
    {
        $transactions = Transaction::where('user_id', $request->user()->id)
            ->with('plan')
            ->orderBy('created_at', 'desc')
            ->get()
            ->map(function ($tx) {
                return [
                    'id' => $tx->id,
                    'razorpay_payment_id' => $tx->razorpay_payment_id,
                    'amount' => $tx->amount,
                    'currency' => $tx->currency,
                    'status' => $tx->status,
                    'plan_name' => $tx->plan ? $tx->plan->name : 'Custom Plan',
                    'created_at' => $tx->created_at->format('M d, Y h:i A'),
                    'is_success' => in_array(strtolower($tx->status), ['success', 'successful', 'paid']),
                ];
            });

        return response()->json([
            'success' => true,
            'transactions' => $transactions,
        ], 200);
    }

    public function sendAlert(Request $request, $employee_id)
    {
        $adminId = $request->user()->id;
        $employee = User::where('admin_id', $adminId)->where('id', $employee_id)->first();

        if (!$employee) {
            return response()->json(['message' => 'Employee not found'], 404);
        }

        if (!$employee->fcm_token) {
            return response()->json(['message' => 'Employee device token not found. They must login to the app first.'], 400);
        }

        try {
            $factory = (new Factory)
                ->withServiceAccount(base_path(env('FIREBASE_CREDENTIALS', 'storage/app/firebase/service-account.json')));
            $messaging = $factory->createMessaging();

            $androidConfig = AndroidConfig::fromArray([
                'priority' => 'high',
                'notification' => [
                    'sound' => 'alert',
                    'channel_id' => 'admin_alerts_v2',
                ],
            ]);

            $message = CloudMessage::new()->withToken($employee->fcm_token)
                ->withNotification(Notification::create('ADMIN ALERT', 'Return to app immediately!'))
                ->withData(['title' => 'ADMIN ALERT', 'body' => 'Return to app immediately!'])
                ->withAndroidConfig($androidConfig);

            $messaging->send($message);

            return response()->json(['message' => 'Alert sent successfully.']);
        } catch (\Exception $e) {
            Log::error('Firebase Alert Error API: ' . $e->getMessage());
            return response()->json(['message' => 'Failed to send alert. Make sure Firebase is configured correctly.'], 500);
        }
    }
}
