<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Coupon;
use App\Models\RedeemCode;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class AdminCodeController extends Controller
{
    public function index()
    {
        $coupons = Coupon::latest()->get();
        $redeemCodes = RedeemCode::with(['creator', 'redeemer'])->latest()->paginate(25);

        return view('admin.codes.index', compact('coupons', 'redeemCodes'));
    }

    public function storeCoupon(Request $request)
    {
        $request->validate([
            'code' => 'required|string|max:40|unique:coupons,code',
            'type' => 'required|in:percent,flat',
            'value' => 'required|numeric|min:1',
            'plan_scope' => 'nullable|in:basic,medium,pro',
            'max_uses' => 'nullable|integer|min:1',
            'expires_at' => 'nullable|date',
        ]);

        $coupon = Coupon::create([
            'code' => strtoupper(trim($request->code)),
            'type' => $request->type,
            'value' => $request->value,
            'plan_scope' => $request->plan_scope ?: null,
            'max_uses' => $request->max_uses ?: null,
            'expires_at' => $request->expires_at ?: null,
            'is_active' => true,
        ]);

        AdminAuditLog::record('coupon.created', 'Coupon', $coupon->id, "Created coupon {$coupon->code} ({$coupon->type} {$coupon->value})");

        return back()->with('success', "Coupon '{$coupon->code}' created!");
    }

    public function toggleCoupon($id)
    {
        $coupon = Coupon::findOrFail($id);
        $coupon->is_active = !$coupon->is_active;
        $coupon->save();

        AdminAuditLog::record('coupon.toggled', 'Coupon', $coupon->id, "{$coupon->code} set active=" . ($coupon->is_active ? 'true' : 'false'));
        return back()->with('success', "Coupon '{$coupon->code}' " . ($coupon->is_active ? 'activated' : 'paused') . '.');
    }

    public function destroyCoupon($id)
    {
        $coupon = Coupon::findOrFail($id);
        $code = $coupon->code;
        $coupon->delete();
        AdminAuditLog::record('coupon.deleted', 'Coupon', (int) $id, "Deleted coupon {$code}");
        return back()->with('success', "Coupon '{$code}' deleted.");
    }

    public function generateRedeemCodes(Request $request)
    {
        $request->validate([
            'plan' => 'required|in:basic,medium,pro',
            'duration_days' => 'required|integer|min:1|max:3650',
            'quantity' => 'required|integer|min:1|max:50',
            'note' => 'nullable|string|max:150',
            'expires_at' => 'nullable|date',
        ]);

        $generated = [];
        for ($i = 0; $i < (int) $request->quantity; $i++) {
            $prefix = strtoupper($request->plan);
            do {
                $code = "KHC-{$prefix}-" . $request->duration_days . 'D-' . strtoupper(Str::random(4));
            } while (RedeemCode::where('code', $code)->exists());

            RedeemCode::create([
                'code' => $code,
                'plan' => $request->plan,
                'duration_days' => $request->duration_days,
                'note' => $request->note,
                'created_by' => auth()->id(),
                'expires_at' => $request->expires_at ?: null,
            ]);
            $generated[] = $code;
        }

        AdminAuditLog::record('redeem.generated', 'RedeemCode', null, "Generated {$request->quantity}x {$request->plan} ({$request->duration_days}d) codes");

        return back()->with('success', "🎁 Generated " . count($generated) . " code(s): " . implode(', ', array_slice($generated, 0, 5)) . (count($generated) > 5 ? '...' : ''));
    }

    public function destroyRedeemCode($id)
    {
        $code = RedeemCode::findOrFail($id);
        $str = $code->code;
        $code->delete();
        return back()->with('success', "Redeem code '{$str}' deleted.");
    }
}
