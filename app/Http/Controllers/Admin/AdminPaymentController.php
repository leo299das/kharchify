<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\PaymentRequest;
use App\Models\UserNotification;
use Illuminate\Http\Request;

class AdminPaymentController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->get('status', 'pending');
        $query = PaymentRequest::with(['user', 'reviewer'])->latest();

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        $payments = $query->paginate(20)->withQueryString();

        $counts = [
            'pending' => PaymentRequest::where('status', 'pending')->count(),
            'approved' => PaymentRequest::where('status', 'approved')->count(),
            'rejected' => PaymentRequest::where('status', 'rejected')->count(),
            'awaiting_proof' => PaymentRequest::where('status', 'awaiting_proof')->count(),
        ];

        $revenue = [
            'today' => (float) PaymentRequest::where('status', 'approved')->whereDate('reviewed_at', today())->sum('amount'),
            'month' => (float) PaymentRequest::where('status', 'approved')->whereMonth('reviewed_at', now()->month)->whereYear('reviewed_at', now()->year)->sum('amount'),
            'total' => (float) PaymentRequest::where('status', 'approved')->sum('amount'),
        ];

        return view('admin.payments.index', compact('payments', 'status', 'counts', 'revenue'));
    }

    public function approve(Request $request, $id)
    {
        $payment = PaymentRequest::with('user')->findOrFail($id);
        if ($payment->status === 'approved') {
            return back()->with('warning', "Order {$payment->order_code} is already approved.");
        }

        $bonusDays = max((int) $request->input('bonus_days', 0), 0);
        $totalDays = $payment->duration_days + $bonusDays;

        $payment->user->addPlanDays($payment->plan, $totalDays);
        $payment->status = 'approved';
        $payment->admin_note = $request->input('admin_note', $bonusDays > 0 ? "Approved with +{$bonusDays} bonus days" : 'Verified via FamPay UPI');
        $payment->reviewed_by = auth()->id();
        $payment->reviewed_at = now();
        $payment->save();

        UserNotification::send(
            $payment->user_id,
            '✅ Payment Approved!',
            "Order {$payment->order_code} (₹{$payment->amount}) verified! Your " . strtoupper($payment->plan) . " plan is active for {$totalDays} days.",
            'success',
            route('dashboard')
        );

        AdminAuditLog::record('payment.approved', 'PaymentRequest', $payment->id, "Approved {$payment->order_code} (₹{$payment->amount}, {$payment->plan}, +{$totalDays}d) for {$payment->user->email}");

        return back()->with('success', "✅ Order {$payment->order_code} approved! {$payment->user->name} upgraded to " . strtoupper($payment->plan) . " for {$totalDays} days.");
    }

    public function reject(Request $request, $id)
    {
        $payment = PaymentRequest::with('user')->findOrFail($id);
        $reason = trim((string) $request->input('admin_note', 'UTR could not be matched in FamPay. Please double-check and resubmit.'));

        $payment->status = 'rejected';
        $payment->admin_note = $reason;
        $payment->reviewed_by = auth()->id();
        $payment->reviewed_at = now();
        $payment->save();

        UserNotification::send(
            $payment->user_id,
            '❌ Payment Verification Issue',
            "Order {$payment->order_code}: {$reason}",
            'warning',
            route('checkout.show', $payment->order_code)
        );

        AdminAuditLog::record('payment.rejected', 'PaymentRequest', $payment->id, "Rejected {$payment->order_code}: {$reason}");

        return back()->with('warning', "Order {$payment->order_code} marked as rejected.");
    }
}
