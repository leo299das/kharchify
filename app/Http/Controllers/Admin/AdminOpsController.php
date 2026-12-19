<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminAuditLog;
use App\Models\Announcement;
use App\Models\AppSetting;
use App\Models\ContactMessage;
use Illuminate\Http\Request;

class AdminOpsController extends Controller
{
    public function settings()
    {
        $settings = [
            'upi_id' => AppSetting::get('upi_id', 'yourname@fam'),
            'upi_payee_name' => AppSetting::get('upi_payee_name', 'Kharchify'),
            'whatsapp_number' => AppSetting::get('whatsapp_number', env('WHATSAPP_NUMBER', '+919209571683')),
            'trial_enabled' => AppSetting::get('trial_enabled', '1'),
            'trial_days' => AppSetting::get('trial_days', '7'),
            'referral_reward_days' => AppSetting::get('referral_reward_days', '7'),
        ];

        return view('admin.settings.index', compact('settings'));
    }

    public function saveSettings(Request $request)
    {
        $request->validate([
            'upi_id' => 'required|string|max:120',
            'upi_payee_name' => 'required|string|max:120',
            'whatsapp_number' => 'nullable|string|max:30',
            'trial_days' => 'required|integer|min:1|max:90',
            'referral_reward_days' => 'required|integer|min:0|max:90',
        ]);

        AppSetting::set('upi_id', trim($request->upi_id));
        AppSetting::set('upi_payee_name', trim($request->upi_payee_name));
        AppSetting::set('whatsapp_number', trim((string) $request->whatsapp_number));
        AppSetting::set('trial_enabled', $request->boolean('trial_enabled') ? '1' : '0');
        AppSetting::set('trial_days', (int) $request->trial_days);
        AppSetting::set('referral_reward_days', (int) $request->referral_reward_days);

        AdminAuditLog::record('settings.updated', 'AppSetting', null, "Updated UPI ID to {$request->upi_id}, trial={$request->trial_days}d, ref={$request->referral_reward_days}d");

        return back()->with('success', '✅ FamPay UPI & App Settings saved! Changes are live immediately.');
    }

    public function announcements()
    {
        $announcements = Announcement::latest()->get();
        return view('admin.announcements.index', compact('announcements'));
    }

    public function storeAnnouncement(Request $request)
    {
        $request->validate([
            'title' => 'required|string|max:120',
            'message' => 'required|string|max:500',
            'style' => 'required|in:indigo,emerald,amber,rose',
            'audience' => 'required|in:all,free,paid',
            'cta_text' => 'nullable|string|max:60',
            'cta_url' => 'nullable|string|max:255',
            'expires_at' => 'nullable|date',
        ]);

        $ann = Announcement::create([
            'title' => $request->title,
            'message' => $request->message,
            'style' => $request->style,
            'audience' => $request->audience,
            'cta_text' => $request->cta_text,
            'cta_url' => $request->cta_url,
            'expires_at' => $request->expires_at ?: null,
            'is_active' => true,
        ]);

        AdminAuditLog::record('announcement.created', 'Announcement', $ann->id, "Broadcast '{$ann->title}' to {$ann->audience}");

        return back()->with('success', '📢 Announcement published live!');
    }

    public function toggleAnnouncement($id)
    {
        $ann = Announcement::findOrFail($id);
        $ann->is_active = !$ann->is_active;
        $ann->save();
        return back()->with('success', 'Announcement updated.');
    }

    public function destroyAnnouncement($id)
    {
        Announcement::findOrFail($id)->delete();
        return back()->with('success', 'Announcement deleted.');
    }

    public function messages()
    {
        $messages = ContactMessage::with('user')->latest()->paginate(25);
        return view('admin.messages.index', compact('messages'));
    }

    public function updateMessageStatus(Request $request, $id)
    {
        $msg = ContactMessage::findOrFail($id);
        $request->validate(['status' => 'required|in:new,read,resolved']);
        $msg->status = $request->status;
        $msg->save();
        return back()->with('success', "Message marked as {$msg->status}.");
    }

    public function destroyMessage($id)
    {
        ContactMessage::findOrFail($id)->delete();
        return back()->with('success', 'Message deleted.');
    }

    public function auditLogs()
    {
        $logs = AdminAuditLog::with('admin')->latest()->paginate(40);
        return view('admin.audit-logs.index', compact('logs'));
    }
}
