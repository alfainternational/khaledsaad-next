<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** أثر الأسبوعي: الرسائل، وما أُرسل لكل مشترك، واهتماماته. */
return new class extends Migration
{
    /** topic, email subject, title, task, button, tool, reading */
    private const PACKAGES = [
        ['pricing', 'اعرف ما يبقى لك من كل عملية بيع', 'هل سعر منتجك مناسب؟', 'اختر منتجك الأكثر مبيعاً، وأدخل تكلفته وتغليفه والشحن والرسوم والسعر الحالي. احفظ هامشه قبل اتخاذ قرار بتغيير السعر.', 'احسب سعر منتجك', 'tool:product-price', 'article:how-to-price-your-product'],
        ['pricing', 'قبل أن تطلق عرضاً، احسب أثره', 'هل الخصم يستحق؟', 'أدخل أرقام منتج واحد ونسبة الخصم التي تفكر فيها، وقارن ما يبقى لك من الطلب قبل الخصم وبعده، وعدد الطلبات التي تعوّضه.', 'اختبر الخصم', 'tool:discount-impact', 'article:how-to-price-your-product'],
        ['pricing', 'كم طلباً تحتاج لتغطية مصاريف متجرك؟', 'ما هدف المبيعات الذي تحتاجه؟', 'اجمع المصاريف الشهرية الثابتة وأدخل متوسط سعر الطلب وتكلفته، ثم قارن عدد الطلبات المطلوبة مع مبيعات الشهر الماضي.', 'احسب هدف مبيعاتك', 'tool:monthly-break-even', 'article:digital-marketing-strategy-guide'],
        ['marketing', 'اجعل العميل يفهم قيمة منتجك في ثوانٍ', 'لماذا يختارك العميل؟', 'اختر منتجاً واحداً، واكتب لمن يصلح، وما المشكلة التي يحلها، وما الذي يميزه، ودليلاً حقيقياً على ذلك. استخدم الأداة لصياغة جملة واحدة وجرّب وضوحها قبل اعتمادها.', 'ابنِ عرض قيمة منتجك', 'tool:value-proposition', 'article:how-to-write-a-value-proposition-customers-believe'],
        ['customer', 'ماذا تقول للعميل بعد أول طلب؟', 'لا تترك الطلب الأول ينتهي بصمت', 'اكتب ثلاث رسائل لما بعد الشراء: شكر وتأكيد، وطريقة استخدام، وسؤال عن التجربة. جهّزها كلها قبل أن يصلك الطلب القادم.', 'جهّز رسائل المتابعة', 'tool:email-sequence', 'article:email-sequence-after-the-first-order'],
        ['operations', 'من أين جاء آخر عميل لك؟', 'اعرف القناة التي تجلب الطلبات', 'اختر رابطاً واحداً تنشره هذا الأسبوع، وأنشئ له نسخة مختلفة لكل قناة. بعد أسبوع قارن أي نسخة جلبت زيارات أكثر.', 'أنشئ روابط التتبع', 'tool:utm-builder', 'article:utm-links-what-to-tag-and-how-to-read-them'],
        ['customer', 'لماذا يخرج الزائر دون أن يشتري؟', 'راجع صفحة بيع واحدة', 'افتح صفحة أهم منتج من جوالك كأنك تراها أول مرة. أجب عن أسئلة الأداة بصدق، وأصلح أول ملاحظة فقط هذا الأسبوع.', 'راجع صفحتك', 'tool:landing-page-reviewer', 'article:why-visitors-leave-your-landing-page'],
        ['marketing', 'خطة محتوى تلتزم بها فعلاً', 'ماذا تنشر هذا الأسبوع؟', 'حدّد عدد المنشورات الذي تقدر عليه في أسبوع مزدحم، لا في أفضل أسابيعك. ثم وزّعها على أيام ثابتة.', 'ابنِ تقويمك', 'tool:content-calendar', 'article:content-calendar-you-actually-stick-to'],
    ];

    public function up(): void
    {
        Schema::table('newsletter_subscribers', fn (Blueprint $table) => $table->json('interests')->nullable());
        Schema::create('weekly_packages', function (Blueprint $table): void {
            $table->id();
            $table->unsignedSmallInteger('position')->index();
            $table->string('topic', 40);
            $table->string('subject', 120);
            $table->string('title', 120);
            $table->text('task');
            $table->string('button', 40);
            $table->string('item', 120);
            $table->string('reading', 120)->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
        Schema::create('weekly_sends', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('newsletter_subscriber_id')->constrained()->cascadeOnDelete();
            $table->foreignId('weekly_package_id')->constrained()->cascadeOnDelete();
            $table->timestamp('created_at')->useCurrent();
            $table->unique(['newsletter_subscriber_id', 'weekly_package_id'], 'weekly_sends_once');
        });
        DB::table('weekly_packages')->insert(array_map(fn (array $p, int $i) => [
            'position' => $i + 1, 'topic' => $p[0], 'subject' => $p[1], 'title' => $p[2], 'task' => $p[3], 'button' => $p[4], 'item' => $p[5], 'reading' => $p[6],
            'is_published' => true, 'created_at' => now(), 'updated_at' => now(),
        ], self::PACKAGES, array_keys(self::PACKAGES)));
    }

    public function down(): void
    {
        Schema::dropIfExists('weekly_sends');
        Schema::dropIfExists('weekly_packages');
        Schema::table('newsletter_subscribers', fn (Blueprint $table) => $table->dropColumn('interests'));
    }
};
