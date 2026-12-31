{{-- Row 6 («مثال: علبة هدايا») of the calculator in this pack, with the results its own formulas give. --}}
@php($ar = app()->getLocale() !== 'en')
<h2>{{ $ar ? 'مثال من الحاسبة نفسها' : 'An example from the calculator itself' }}</h2>
<p>{{ $ar ? 'علبة هدايا تُباع بـ85، ويظن صاحبها أن هامشه جيد. الأرقام افتراضية وبأي عملة.' : 'A gift box sells for 85 and looks profitable. The figures are made up, and any currency works.' }}</p>
<x-athar.table :caption="$ar ? 'مثال حساب منتج واحد' : 'One product worked out'"><tbody>
@foreach($ar ? [
    'خامات 42، تغليف 8، أجر عمل 10، شحن 15' => '75.00',
    'خسارة المرتجعات: 10% من الطلبات، 30 لكل مرتجع' => '3.33',
    'التكلفة الفعلية للطلب' => '78.33',
    'أقل سعر يغطي هذه التكاليف ورسوم دفع 3%' => '80.76',
    'ما يبقى لك الآن عند البيع بـ85' => '4.12 (4.8%)',
    'السعر المقترح لهامش 30%' => '116.92',
] : [
    'Materials 42, packaging 8, labour 10, shipping 15' => '75.00',
    'Loss from returns: 10% of orders, 30 per return' => '3.33',
    'Real cost per order' => '78.33',
    'Lowest price that covers these costs and 3% payment fees' => '80.76',
    'What you keep now when you sell at 85' => '4.12 (4.8%)',
    'Suggested price for a 30% margin' => '116.92',
] as $label => $value)<tr><th scope="row">{{ $label }}</th><td dir="ltr">{{ $value }}</td></tr>@endforeach
</tbody></x-athar.table>
