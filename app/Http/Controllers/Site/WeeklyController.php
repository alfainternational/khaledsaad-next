<?php

namespace App\Http\Controllers\Site;

use App\Domain\Content\Models\NewsletterSubscriber;
use App\Domain\Growth\Services\WeeklyImpact;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** أثر الأسبوعي: اختيار الاهتمامات ومعاينة الرسائل، ثم تغييرها لاحقاً من رابط الرسالة أو من الحساب. */
class WeeklyController extends Controller
{
    public function show(Request $request, WeeklyImpact $weekly): View
    {
        $user = $request->user();
        // Only an address the account has proved it owns may open that address's choices.
        $mine = $user?->hasVerifiedEmail() ? NewsletterSubscriber::query()->where('email', mb_strtolower($user->email))->first() : null;

        return $this->page($weekly, $mine?->isActive() ? $mine : null, $user?->email);
    }

    public function manage(string $token, WeeklyImpact $weekly): View
    {
        $subscriber = NewsletterSubscriber::query()->where('token', $token)->first();

        return $this->page($weekly, $subscriber?->isActive() ? $subscriber : null, null);
    }

    public function update(Request $request, string $token, WeeklyImpact $weekly): RedirectResponse
    {
        $subscriber = NewsletterSubscriber::query()->where('token', $token)->firstOrFail();
        abort_unless($subscriber->isActive(), 404);
        $data = $request->validate(['interests' => ['nullable', 'array'], 'interests.*' => ['string', Rule::in(array_keys($weekly->topics()))]]);
        $subscriber->update(['interests' => array_values(array_unique($data['interests'] ?? [])) ?: null]);

        return redirect()->route('weekly.manage', $token)->with('newsletter', 'حُفظت اهتماماتك. الرسالة القادمة منها.');
    }

    private function page(WeeklyImpact $weekly, ?NewsletterSubscriber $subscriber, ?string $email): View
    {
        return view('site.weekly', ['topics' => $weekly->topics(), 'packages' => $weekly->packages(), 'subscriber' => $subscriber, 'email' => $email]);
    }
}
