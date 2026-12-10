<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\SystemSetting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SettingsController extends Controller
{
    private const DEFAULTS = [
        'global_delivery_fee' => '49.00',
        'bulk_min_orders' => '3',
        'bulk_discount_percent' => '10',
        'delay_threshold_minutes' => '35',
        'max_refund_amount' => '500.00',
    ];

    public function index(): View
    {
        $settings = [];
        foreach (self::DEFAULTS as $key => $default) {
            $settings[$key] = SystemSetting::get($key, $default);
        }

        return view('admin.settings.index', ['settings' => $settings]);
    }

    public function update(UpdateSettingsRequest $request): RedirectResponse
    {
        DB::transaction(function () use ($request): void {
            foreach ($request->validated() as $key => $value) {
                SystemSetting::set($key, (string) $value);
            }
        });

        return back()->with('status', 'Global platform rules saved.');
    }
}
