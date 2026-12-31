<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/** نص «كيف تسير»: الإجابة عن الأسئلة صارت قبل الدفع. Only sentences still worded as shipped are changed. */
return new class extends Migration
{
    private const LINES = [
        '1. تدفع، ثم تجيب عن خمسة أسئلة وترسل رابط الصفحة.' => '1. تجيب عن خمسة أسئلة وترسل رابط الصفحة، ثم تدفع.',
        '1. تدفع، ثم ترسل تكلفة كل منتج وسعره ومصاريفك الشهرية.' => '1. تكتب تكلفة كل منتج وسعره ومصاريفك الشهرية، ثم تدفع.',
        '1. تدفع، ثم تجيب عن ستة أسئلة عن مشروعك.' => '1. تجيب عن ستة أسئلة عن مشروعك، ثم تدفع.',
        '1. تدفع، ثم تجيب عن خمسة أسئلة وتكتب أمثلة من المهمة.' => '1. تجيب عن خمسة أسئلة وتكتب أمثلة من المهمة، ثم تدفع.',
        '1. You pay, then answer five questions and send the page link.' => '1. You answer five questions and send the page link, then pay.',
        "1. You pay, then send each product's cost and price and your monthly expenses." => "1. You enter each product's cost and price and your monthly expenses, then pay.",
        '1. You pay, then answer six questions about your business.' => '1. You answer six questions about your business, then pay.',
        '1. You pay, then answer five questions and write out examples of the task.' => '1. You answer five questions and write out examples of the task, then pay.',
    ];

    public function up(): void
    {
        $this->swap(self::LINES);
    }

    public function down(): void
    {
        $this->swap(array_flip(self::LINES));
    }

    private function swap(array $lines): void
    {
        foreach (DB::table('store_products')->where('type', 'service')->get(['id', 'description', 'translations']) as $row) {
            $translations = json_decode((string) $row->translations, true);
            if (isset($translations['en']['description'])) {
                $translations['en']['description'] = strtr($translations['en']['description'], $lines);
            }
            DB::table('store_products')->where('id', $row->id)->update([
                'description' => strtr((string) $row->description, $lines),
                'translations' => $translations === null ? $row->translations : json_encode($translations, JSON_UNESCAPED_UNICODE),
            ]);
        }
    }
};
