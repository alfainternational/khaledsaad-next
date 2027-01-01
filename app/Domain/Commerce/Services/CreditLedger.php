<?php

namespace App\Domain\Commerce\Services;

use App\Domain\Workspace\Models\Workspace;
use App\Support\FreeMode;
use DomainException;
use Illuminate\Support\Facades\DB;

class CreditLedger
{
    public function record(Workspace $workspace, string $operationKey, string $type, int $amount, string $description, array $meta = []): void
    {
        DB::table('credit_entries')->insertOrIgnore([
            'workspace_id' => $workspace->id,
            'operation_key' => $operationKey,
            'type' => $type,
            'amount' => $amount,
            'description' => $description,
            'meta' => json_encode($meta, JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }

    /** What the professional plan gives per period; while the site is free every workspace receives it each month. */
    public static function freeMonthlyCredits(): int
    {
        return (int) (DB::table('plans')->where('slug', 'pro')->value('credits') ?? config('services.payments.plans.pro.credits'));
    }

    public function grantFreeMonth(Workspace $workspace): void
    {
        if (FreeMode::on() && ($credits = self::freeMonthlyCredits()) > 0) {
            $this->record($workspace, 'free-month:'.now()->format('Y-m').':'.$workspace->id, 'grant', $credits, 'رصيد الشهر المجاني');
        }
    }

    public function balance(Workspace $workspace): int
    {
        $this->grantFreeMonth($workspace);

        return (int) DB::table('credit_entries')->where('workspace_id', $workspace->id)->sum('amount');
    }

    public function reserve(Workspace $workspace, string $operationKey, int $amount, string $description, array $meta = []): void
    {
        DB::transaction(function () use ($workspace, $operationKey, $amount, $description, $meta): void {
            Workspace::query()->whereKey($workspace->id)->lockForUpdate()->firstOrFail();

            if (DB::table('credit_entries')->where('operation_key', $operationKey)->exists()) {
                return;
            }

            if ($amount < 1 || $this->balance($workspace) < $amount) {
                throw new DomainException('الرصيد غير كافٍ لتشغيل هذه الأداة.');
            }

            $this->record($workspace, $operationKey, 'reserve', -$amount, $description, $meta);
        }, 3);
    }
}
