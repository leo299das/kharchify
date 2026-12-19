<?php

namespace App\Services;

use App\Models\Category;

class QuickAddParser
{
    public static function parse(string $input, int $userId): ?array
    {
        $text = trim($input);
        if ($text === '') return null;

        // Extract first number as amount (supports ₹, Rs, commas, decimals)
        if (!preg_match('/(?:₹|rs\.?\s*)?(\d+(?:,\d{3})*(?:\.\d{1,2})?)/i', $text, $match)) {
            return null;
        }
        $amount = (float) str_replace(',', '', $match[1]);
        if ($amount <= 0) return null;

        // Detect payment method keywords
        $lower = strtolower($text);
        $paymentMethod = 'UPI / GPay / PhonePe';
        $methodKeywords = [
            'credit card' => 'Credit Card',
            'credit' => 'Credit Card',
            'debit card' => 'Debit Card',
            'debit' => 'Debit Card',
            'card' => 'Credit Card',
            'cash' => 'Cash',
            'net banking' => 'Net Banking',
            'netbanking' => 'Net Banking',
            'upi' => 'UPI / GPay / PhonePe',
            'gpay' => 'UPI / GPay / PhonePe',
            'phonepe' => 'UPI / GPay / PhonePe',
            'paytm' => 'UPI / GPay / PhonePe',
            'fampay' => 'UPI / GPay / PhonePe',
            'famapp' => 'UPI / GPay / PhonePe',
        ];
        foreach ($methodKeywords as $kw => $label) {
            if (preg_match('/\b' . preg_quote($kw, '/') . '\b/', $lower)) {
                $paymentMethod = $label;
                $text = preg_replace('/\b' . preg_quote($kw, '/') . '\b/i', '', $text);
                break;
            }
        }

        // Remove amount token & cleanup merchant name
        $paidTo = trim(preg_replace('/\s+/', ' ', str_replace($match[0], '', $text)));
        $paidTo = trim($paidTo, " -–—,./₹");
        if ($paidTo === '') $paidTo = 'Quick Expense';
        $paidTo = ucfirst($paidTo);

        // Guess best matching category for this user
        $categories = Category::where('user_id', $userId)->get();
        $categoryId = $categories->first()?->id;

        if (!$categoryId) {
            $default = Category::create(['user_id' => $userId, 'name' => 'General']);
            $categoryId = $default->id;
        } else {
            $hintMap = [
                'food' => ['chai', 'tea', 'coffee', 'zomato', 'swiggy', 'food', 'lunch', 'dinner', 'breakfast', 'burger', 'pizza', 'snack', 'cafe', 'mess', 'restaurant', 'biryani', 'momos'],
                'travel' => ['auto', 'cab', 'uber', 'ola', 'rapido', 'metro', 'bus', 'train', 'petrol', 'fuel', 'diesel', 'parking', 'flight', 'ticket', 'ride'],
                'shopping' => ['amazon', 'flipkart', 'myntra', 'meesho', 'shirt', 'shoes', 'clothes', 'mall', 'shopping', 'bag'],
                'bills' => ['recharge', 'wifi', 'broadband', 'electricity', 'bill', 'rent', 'gas', 'water', 'mobile', 'jio', 'airtel'],
                'entertainment' => ['movie', 'netflix', 'spotify', 'hotstar', 'prime', 'game', 'concert', 'cinema', 'youtube'],
                'health' => ['medicine', 'pharmacy', 'doctor', 'hospital', 'gym', 'clinic', 'health'],
                'groceries' => ['milk', 'blinkit', 'zepto', 'instamart', 'dmart', 'grocery', 'vegetables', 'fruit', 'bread'],
            ];
            $pLower = strtolower($paidTo);
            foreach ($categories as $cat) {
                $cName = strtolower($cat->name);
                if (str_contains($pLower, $cName) || str_contains($cName, $pLower)) {
                    $categoryId = $cat->id;
                    break;
                }
                foreach ($hintMap as $group => $words) {
                    if (str_contains($cName, $group)) {
                        foreach ($words as $w) {
                            if (str_contains($pLower, $w)) {
                                $categoryId = $cat->id;
                                break 3;
                            }
                        }
                    }
                }
            }
        }

        return [
            'amount' => $amount,
            'paid_to' => $paidTo,
            'payment_method' => $paymentMethod,
            'category_id' => $categoryId,
            'expense_date' => now()->toDateString(),
        ];
    }
}
