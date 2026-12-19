<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // 1. Extend users table for v0.2 subscriptions, trials, streaks, XP, referrals & moderation
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'plan_expires_at')) {
                $table->timestamp('plan_expires_at')->nullable()->after('plan');
            }
            if (!Schema::hasColumn('users', 'trial_ends_at')) {
                $table->timestamp('trial_ends_at')->nullable()->after('plan_expires_at');
            }
            if (!Schema::hasColumn('users', 'trial_used')) {
                $table->boolean('trial_used')->default(false)->after('trial_ends_at');
            }
            if (!Schema::hasColumn('users', 'streak_count')) {
                $table->unsignedInteger('streak_count')->default(0)->after('trial_used');
            }
            if (!Schema::hasColumn('users', 'streak_best')) {
                $table->unsignedInteger('streak_best')->default(0)->after('streak_count');
            }
            if (!Schema::hasColumn('users', 'last_activity_date')) {
                $table->date('last_activity_date')->nullable()->after('streak_best');
            }
            if (!Schema::hasColumn('users', 'xp_points')) {
                $table->unsignedInteger('xp_points')->default(0)->after('last_activity_date');
            }
            if (!Schema::hasColumn('users', 'referral_code')) {
                $table->string('referral_code', 20)->nullable()->unique()->after('xp_points');
            }
            if (!Schema::hasColumn('users', 'referred_by')) {
                $table->foreignId('referred_by')->nullable()->after('referral_code')->constrained('users')->nullOnDelete();
            }
            if (!Schema::hasColumn('users', 'referral_rewarded')) {
                $table->boolean('referral_rewarded')->default(false)->after('referred_by');
            }
            if (!Schema::hasColumn('users', 'is_banned')) {
                $table->boolean('is_banned')->default(false)->after('is_admin');
            }
            if (!Schema::hasColumn('users', 'last_login_at')) {
                $table->timestamp('last_login_at')->nullable()->after('is_banned');
            }
        });

        // 2. App Settings (FamPay UPI ID, payee name, trial days, WhatsApp, etc.)
        if (!Schema::hasTable('app_settings')) {
            Schema::create('app_settings', function (Blueprint $table) {
                $table->id();
                $table->string('key', 100)->unique();
                $table->text('value')->nullable();
                $table->timestamps();
            });
        }

        // 3. Coupons / Promo Codes
        if (!Schema::hasTable('coupons')) {
            Schema::create('coupons', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('type', 20)->default('percent'); // percent | flat
                $table->decimal('value', 10, 2);
                $table->string('plan_scope', 20)->nullable(); // null=all, basic, medium, pro
                $table->unsignedInteger('max_uses')->nullable();
                $table->unsignedInteger('used_count')->default(0);
                $table->timestamp('expires_at')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamps();
            });
        }

        // 4. Direct FamPay / UPI Payment Requests (Zero Gateway)
        if (!Schema::hasTable('payment_requests')) {
            Schema::create('payment_requests', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('order_code', 30)->unique();
                $table->string('plan', 20); // basic | medium | pro
                $table->string('billing_cycle', 20)->default('monthly'); // monthly | yearly
                $table->unsignedInteger('duration_days')->default(30);
                $table->decimal('original_amount', 10, 2);
                $table->decimal('discount_amount', 10, 2)->default(0);
                $table->decimal('amount', 10, 2);
                $table->string('coupon_code', 40)->nullable();
                $table->string('utr', 100)->nullable()->index();
                $table->string('screenshot_path')->nullable();
                $table->string('status', 30)->default('awaiting_proof')->index(); // awaiting_proof | pending | approved | rejected
                $table->text('admin_note')->nullable();
                $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reviewed_at')->nullable();
                $table->timestamps();
            });
        }

        // 5. Prepaid Redeem / Gift Codes
        if (!Schema::hasTable('redeem_codes')) {
            Schema::create('redeem_codes', function (Blueprint $table) {
                $table->id();
                $table->string('code', 40)->unique();
                $table->string('plan', 20)->default('pro');
                $table->unsignedInteger('duration_days')->default(30);
                $table->string('note', 150)->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('redeemed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('redeemed_at')->nullable();
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        // 6. Recurring Bills & EMIs
        if (!Schema::hasTable('recurring_bills')) {
            Schema::create('recurring_bills', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
                $table->string('title', 120);
                $table->decimal('amount', 12, 2);
                $table->string('frequency', 20)->default('monthly'); // weekly | monthly | yearly
                $table->date('next_due_date');
                $table->string('payment_method', 80)->default('UPI / GPay / PhonePe');
                $table->text('note')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('last_paid_at')->nullable();
                $table->timestamps();
            });
        }

        // 7. Savings Goals / Pocket Jars
        if (!Schema::hasTable('savings_goals')) {
            Schema::create('savings_goals', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('title', 120);
                $table->string('icon', 20)->default('🎯');
                $table->decimal('target_amount', 12, 2);
                $table->decimal('saved_amount', 12, 2)->default(0);
                $table->date('target_date')->nullable();
                $table->string('color', 30)->default('emerald');
                $table->timestamps();
            });
        }

        // 8. Category-Wise Monthly Budgets
        if (!Schema::hasTable('category_budgets')) {
            Schema::create('category_budgets', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->foreignId('category_id')->constrained()->cascadeOnDelete();
                $table->decimal('monthly_limit', 12, 2);
                $table->timestamps();
                $table->unique(['user_id', 'category_id']);
            });
        }

        // 9. In-App Notifications
        if (!Schema::hasTable('user_notifications')) {
            Schema::create('user_notifications', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->string('title', 120);
                $table->text('message');
                $table->string('type', 30)->default('info'); // info | success | warning | reward
                $table->string('action_url')->nullable();
                $table->boolean('is_read')->default(false)->index();
                $table->timestamps();
            });
        }

        // 10. Announcements Broadcast Banner
        if (!Schema::hasTable('announcements')) {
            Schema::create('announcements', function (Blueprint $table) {
                $table->id();
                $table->string('title', 120);
                $table->text('message');
                $table->string('style', 20)->default('indigo'); // indigo | emerald | amber | rose
                $table->string('audience', 20)->default('all'); // all | free | paid
                $table->string('cta_text', 60)->nullable();
                $table->string('cta_url')->nullable();
                $table->boolean('is_active')->default(true);
                $table->timestamp('expires_at')->nullable();
                $table->timestamps();
            });
        }

        // 11. Contact Support Messages (Previously not saved!)
        if (!Schema::hasTable('contact_messages')) {
            Schema::create('contact_messages', function (Blueprint $table) {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('name', 120);
                $table->string('email', 150);
                $table->string('subject', 150)->nullable();
                $table->text('message');
                $table->string('status', 20)->default('new')->index(); // new | read | resolved
                $table->timestamps();
            });
        }

        // 12. Admin Audit Logs
        if (!Schema::hasTable('admin_audit_logs')) {
            Schema::create('admin_audit_logs', function (Blueprint $table) {
                $table->id();
                $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('action', 100);
                $table->string('target_type', 60)->nullable();
                $table->unsignedBigInteger('target_id')->nullable();
                $table->text('details')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('announcements');
        Schema::dropIfExists('user_notifications');
        Schema::dropIfExists('category_budgets');
        Schema::dropIfExists('savings_goals');
        Schema::dropIfExists('recurring_bills');
        Schema::dropIfExists('redeem_codes');
        Schema::dropIfExists('payment_requests');
        Schema::dropIfExists('coupons');
        Schema::dropIfExists('app_settings');

        Schema::table('users', function (Blueprint $table) {
            $cols = [
                'plan_expires_at', 'trial_ends_at', 'trial_used',
                'streak_count', 'streak_best', 'last_activity_date',
                'xp_points', 'referral_code', 'referred_by',
                'referral_rewarded', 'is_banned', 'last_login_at',
            ];
            foreach ($cols as $col) {
                if (Schema::hasColumn('users', $col)) {
                    if ($col === 'referred_by') {
                        $table->dropConstrainedForeignId($col);
                    } else {
                        $table->dropColumn($col);
                    }
                }
            }
        });
    }
};
