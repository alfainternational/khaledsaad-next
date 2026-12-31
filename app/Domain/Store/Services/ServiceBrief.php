<?php

namespace App\Domain\Store\Services;

use App\Domain\Store\Models\StoreOrder;
use App\Domain\Store\Models\StoreProduct;
use App\Mail\StoreServiceNotice;
use App\Support\SiteLocale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

/** أسئلة الخدمة وإجاباتها. The buyer answers before paying; the delivery clock starts once both are done. */
class ServiceBrief
{
    /** @return list<array{q:string,a:string}> */
    public static function validated(Request $request, StoreProduct $product): array
    {
        $questions = array_values($product->text('questions') ?? []);
        $data = $request->validate(
            ['answers' => ['required', 'array', 'size:'.count($questions)], 'answers.*' => ['required', 'string', 'max:3000']],
            ['answers.*.required' => __('أجب عن كل الأسئلة. اكتب «لا يوجد» إن لم ينطبق السؤال.'), 'answers.*.max' => __('الإجابة أطول من 3000 حرف.')],
        );

        return array_map(fn ($q, $i) => ['q' => $q, 'a' => (string) ($data['answers'][$i] ?? '')], $questions, array_keys($questions));
    }

    /** What this buyer already wrote for this service and has not paid for, so a cancelled payment loses nothing. @return list<string> */
    public static function draft(int $userId, StoreProduct $product): array
    {
        $order = StoreOrder::query()->where('user_id', $userId)->where('store_product_id', $product->id)
            ->whereIn('status', ['pending', 'cancelled'])->whereNotNull('brief')->latest('id')->first();

        return array_column($order?->brief ?? [], 'a');
    }

    /** @return array{brief_at:mixed,due_at:mixed} */
    public static function clock(StoreOrder $order): array
    {
        return ['brief_at' => now(), 'due_at' => now()->addWeekdays($order->delivery_days ?? 7)->endOfDay()];
    }

    public static function notifyTeam(StoreOrder $order): void
    {
        rescue(fn () => Mail::to(config('platform.support_email'))->queue(new StoreServiceNotice(
            'طلب خدمة جاهز للتنفيذ: '.$order->product_title, 'أجاب المشتري عن الأسئلة. آخر موعد للتسليم: '.$order->due_at->format('Y/m/d').'.',
            'افتح الطلب', SiteLocale::url('ar', route('admin.store.orders.show', $order, false)), $order->public_id,
        )));
    }
}
