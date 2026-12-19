<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Coupon;
use App\Models\PaymentRequest;
use App\Models\RedeemCode;
use App\Models\User;
use App\Models\UserNotification;
use App\Services\PlanGate;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class SubscriptionController extends Controller
{
    public function startTrial()
    {
        $user = auth()->user();
        $trialEnabled = AppSetting::get('trial_enabled', '1') === '1';
        $trialDays = max((int) AppSetting::get('trial_days', 7), 1);

        if (!$trialEnabled) {
            return back()->with('warning', 'Free trial is currently disabled.');
        }
        if ($user->trial_used || $user->isOnTrial()) {
            return back()->with('warning', 'You have already used your free Pro trial.');
        }
        if (in_array($user->effectivePlan(), [User::PLAN_PRO])) {
            return back()->with('success', 'You already have Full Pro access!');
        }

        $user->trial_ends_at = now()->addDays($trialDays);
        $user->trial_used = true;
        $user->save();

        UserNotification::send(
            $user->id,
            "🚀 {$trialDays}-Day Pro Trial Activated!",
            'Enjoy unlimited expenses, charts, budgets, and all Pro features free for ' . $trialDays . ' days.',
            'reward',
            route('dashboard')
        );

        return redirect()->route('dashboard')
            ->with('success', "🎉 Your {$trialDays}-day Free Pro Trial is now active! Enjoy all features.");
    }

    public function redeem(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:40',
        ]);

        $codeStr = strtoupper(trim($request->code));
        $redeem = RedeemCode::where('code', $codeStr)->first();

        if (!$redeem) {
            return back()->with('warning', "Redeem code '{$codeStr}' was not found. Please check and try again.");
        }
        if (!$redeem->isAvailable()) {
            return back()->with('warning', "Code '{$codeStr}' has already been used or expired.");
        }

        $user = auth()->user();
        $user->addPlanDays($redeem->plan, $redeem->duration_days);

        $redeem->redeemed_by = $user->id;
        $redeem->redeemed_at = now();
        $redeem->save();

        UserNotification::send(
            $user->id,
            '🎁 Gift Code Redeemed!',
            strtoupper($redeem->plan) . " plan activated for {$redeem->duration_days} days using code {$redeem->code}.",
            'success',
            route('plans.show')
        );

        return redirect()->route('dashboard')
            ->with('success', "🎉 Code redeemed! " . strtoupper($redeem->plan) . " plan activated for {$redeem->duration_days} days.");
    }

    public function createCheckout(Request $request)
    {
        $request->validate([
            'plan' => 'required|in:basic,medium,pro',
            'billing_cycle' => 'required|in:monthly,yearly',
            'coupon_code' => 'nullable|string|max:40',
        ]);

        $user = auth()->user();
        $plan = $request->plan;
        $cycle = $request->billing_cycle;
        $original = PlanGate::priceFor($plan, $cycle);
        $duration = PlanGate::durationFor($cycle);
        $discount = 0;
        $appliedCoupon = null;

        if ($request->filled('coupon_code')) {
            $code = strtoupper(trim($request->coupon_code));
            $coupon = Coupon::where('code', $code)->first();
            if (!$coupon || !$coupon->isValidFor($plan)) {
                return back()->with('warning', "Coupon '{$code}' is invalid, expired, or not applicable to this plan.");
            }
            $discount = $coupon->calculateDiscount($original);
            $appliedCoupon = $coupon->code;
        }

        $finalAmount = max(round($original - $discount, 2), 0);

        // If 100% free via coupon, activate immediately!
        if ($finalAmount <= 0 && $appliedCoupon) {
            $coupon = Coupon::where('code', $appliedCoupon)->first();
            if ($coupon) {
                $coupon->increment('used_count');
            }
            $user->addPlanDays($plan, $duration);
            PaymentRequest::create([
                'user_id' => $user->id,
                'order_code' => 'KHC-' . strtoupper(Str::random(6)),
                'plan' => $plan,
                'billing_cycle' => $cycle,
                'duration_days' => $duration,
                'original_amount' => $original,
                'discount_amount' => $discount,
                'amount' => 0,
                'coupon_code' => $appliedCoupon,
                'utr' => 'COUPON-100',
                'status' => 'approved',
                'admin_note' => 'Auto-approved via 100% discount coupon',
                'reviewed_at' => now(),
            ]);

            return redirect()->route('dashboard')
                ->with('success', "🎉 Coupon applied! Your " . strtoupper($plan) . " plan is active for {$duration} days.");
        }

        $orderCode = 'KHC-' . random_int(1000, 9999) . strtoupper(Str::random(2));
        $payment = PaymentRequest::create([
            'user_id' => $user->id,
            'order_code' => $orderCode,
            'plan' => $plan,
            'billing_cycle' => $cycle,
            'duration_days' => $duration,
            'original_amount' => $original,
            'discount_amount' => $discount,
            'amount' => $finalAmount,
            'coupon_code' => $appliedCoupon,
            'status' => 'awaiting_proof',
        ]);

        return redirect()->route('checkout.show', $payment->order_code);
    }

    public function showCheckout(string $orderCode)
    {
        $payment = PaymentRequest::where('order_code', $orderCode)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        $upiId = AppSetting::get('upi_id', 'yourname@fam');
        $payeeName = AppSetting::get('upi_payee_name', 'Kharchify');
        $waPhone = preg_replace('/[^0-9]/', '', (string) AppSetting::get('whatsapp_number', env('WHATSAPP_NUMBER', '+919209571683')));

        $amountFormatted = number_format((float) $payment->amount, 2, '.', '');
        $upiUri = "upi://pay?pa=" . rawurlencode($upiId)
            . "&pn=" . rawurlencode($payeeName)
            . "&am={$amountFormatted}"
            . "&cu=INR"
            . "&tn=" . rawurlencode($payment->order_code);

        $waMessage = "Hi Kharchify! I paid ₹{$amountFormatted} via UPI for Order {$payment->order_code} (" . strtoupper($payment->plan) . " - {$payment->billing_cycle})."
            . ($payment->utr ? " UTR: {$payment->utr}." : "")
            . " Account: " . auth()->user()->email;
        $waUrl = "https://wa.me/{$waPhone}?text=" . urlencode($waMessage);

        return view('subscriptions.checkout', compact('payment', 'upiId', 'payeeName', 'upiUri', 'waUrl'));
    }

    public function submitProof(Request $request, string $orderCode)
    {
        $payment = PaymentRequest::where('order_code', $orderCode)
            ->where('user_id', auth()->id())
            ->firstOrFail();

        if ($payment->status === 'approved') {
            return redirect()->route('plans.show')->with('success', 'This payment is already approved!');
        }

        $request->validate([
            'utr' => 'required|string|min:6|max:60',
            'screenshot' => 'nullable|image|max:4096',
        ]);

        $path = $payment->screenshot_path;
        if ($request->hasFile('screenshot')) {
            $path = $request->file('screenshot')->store('payment-proofs', 'public');
        }

        $payment->utr = strtoupper(trim($request->utr));
        $payment->screenshot_path = $path;
        $payment->status = 'pending';
        $payment->save();

        if ($payment->coupon_code) {
            $coupon = Coupon::where('code', $payment->coupon_code)->first();
            if ($coupon && $payment->wasChanged('status')) {
                $coupon->increment('used_count');
            }
        }

        UserNotification::send(
            auth()->id(),
            '⏳ Payment Submitted for Verification',
            "Order {$payment->order_code} (₹{$payment->amount}) is under review. Usually verified quickly!",
            'info',
            route('checkout.show', $payment->order_code)
        );

        return redirect()->route('checkout.show', $payment->order_code)
            ->with('success', 'Payment proof submitted! Admin will verify your UTR and activate your plan shortly.');
    }
}
