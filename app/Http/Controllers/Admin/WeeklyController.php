<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Content\Models\NewsletterSubscriber;
use App\Domain\Growth\Models\WeeklyPackage;
use App\Domain\Growth\Services\GrowthMap;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** أثر الأسبوعي — /admin/weekly: ترتيب الرسائل ونصوصها. أعداد فقط، لا عناوين بريد. */
class WeeklyController extends Controller
{
    private const ROLES = ['editor', 'admin', 'super_admin'];

    public function index(Request $request, GrowthMap $map): View
    {
        $this->authorizeRole($request);
        $active = NewsletterSubscriber::query()->whereNotNull('confirmed_at')->whereNull('unsubscribed_at');

        return view('admin.weekly.index', [
            'packages' => WeeklyPackage::query()->orderBy('position')->orderBy('id')->get(),
            'sent' => DB::table('weekly_sends')->selectRaw('weekly_package_id, count(*) as total')->groupBy('weekly_package_id')->pluck('total', 'weekly_package_id'),
            'active' => $active->count(), 'waiting' => NewsletterSubscriber::query()->whereNull('confirmed_at')->count(),
            'enabled' => (bool) config('platform.weekly_enabled'), 'items' => $map->items(),
        ]);
    }

    public function edit(Request $request, GrowthMap $map, ?WeeklyPackage $package = null): View
    {
        $this->authorizeRole($request);

        return view('admin.weekly.edit', ['package' => $package ?? new WeeklyPackage(['position' => 1 + (int) WeeklyPackage::query()->max('position')]), 'topics' => GrowthMap::titles(), 'items' => $map->items()]);
    }

    public function save(Request $request, GrowthMap $map, ?WeeklyPackage $package = null): RedirectResponse
    {
        $this->authorizeRole($request);
        $items = $map->items();
        $data = $request->validate([
            'position' => ['required', 'integer', 'min:1', 'max:999'], 'topic' => ['required', Rule::in(array_keys(GrowthMap::titles()))],
            'title' => ['required', 'string', 'max:120'], 'subject' => ['required', 'string', 'max:120'], 'task' => ['required', 'string', 'max:600'], 'button' => ['required', 'string', 'max:40'],
            'item' => ['required', Rule::in(array_keys(array_filter($items, fn ($item) => $item['inside'])))], 'reading' => ['nullable', Rule::in(array_keys($items))],
        ]) + ['is_published' => $request->boolean('is_published')];
        $package ??= new WeeklyPackage;
        $package->fill($data)->save();
        DB::table('audit_logs')->insert([
            'user_id' => $request->user()->id, 'action' => 'weekly.package_saved', 'subject_type' => 'weekly_package', 'subject_id' => (string) $package->id,
            'context' => json_encode(['published' => $package->is_published, 'position' => $package->position]), 'request_id' => $request->attributes->get('request_id'), 'created_at' => now(), 'updated_at' => now(),
        ]);

        return redirect()->route('admin.weekly.index')->with('status', 'حُفظت الرسالة.');
    }

    private function authorizeRole(Request $request): void
    {
        abort_unless(in_array($request->user()?->platform_role, self::ROLES, true), 403);
    }
}
