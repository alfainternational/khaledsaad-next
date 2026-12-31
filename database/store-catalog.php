<?php

/**
 * كتالوج المتجر، ويُثبَّت بالأمر platform:store-sync.
 * This repository is public: sales text belongs here, the paid files never do.
 * Files are read from storage/app/private/store-packs/{slug}/ and are copied to the server separately.
 */
return [
    [
        'slug' => 'sales-page-review', 'type' => 'service', 'title' => 'مراجعة صفحة البيع', 'price' => 3900, 'position' => 10,
        'delivery_days' => 5, 'max_open' => 3,
        'summary' => 'نراجع صفحة واحدة تبيع منها، ونكتب لك ما يعطل الشراء مرتبًا بالأهمية، مع نصوص بديلة جاهزة للنسخ.',
        'includes' => ['تقرير Word لصفحة واحدة: موقع أو متجر أو صفحة هبوط', 'حتى عشر ملاحظات مرتبة، ومع كل ملاحظة طريقة إصلاحها', 'عنوان رئيسي بديل بثلاث صيغ', 'إعادة كتابة الوصف وزر الشراء', 'قائمة قصيرة بما تصلحه أولًا', 'جولة تعديل واحدة'],
        'description' => "## لمن هذه الخدمة\n\nلمن لديه صفحة تعمل ويصلها زوار، لكن القليل منهم يشتري أو يتواصل.\n\n## كيف تسير\n\n1. تدفع، ثم تجيب عن خمسة أسئلة وترسل رابط الصفحة.\n2. نراجع الصفحة على الجوال والكمبيوتر كما يراها عميلك.\n3. تستلم التقرير في حسابك.\n\n## ما لا تشمله\n\nلا ندخل إلى موقعك ولا نعدّل فيه، ولا نصمم صفحة جديدة. تنفذ التعديلات أنت أو مبرمجك.",
        'questions' => ['ما رابط الصفحة؟ يجب أن تفتح دون كلمة مرور.', 'ماذا تبيع في هذه الصفحة، وبأي سعر؟', 'من العميل الذي تريده؟', 'من أين يأتي الزوار الآن؟ واكتب عدد الزوار والطلبات الشهري إن عرفته.', 'ما أكثر سؤال أو اعتراض تسمعه من العملاء؟'],
        'translations' => ['en' => [
            'title' => 'Sales page review',
            'summary' => 'We review one page you sell from and list what stops people buying, in order of importance, with replacement text you can copy.',
            'includes' => ['A Word report on one page: a website, store or landing page', 'Up to ten notes in order of importance, each with a way to fix it', 'Three alternative versions of your main headline', 'A rewritten description and buy button', 'A short list of what to fix first', 'One round of revisions'],
            'description' => "## Who it is for\n\nYou have a working page and it gets visitors, but few of them buy or get in touch.\n\n## How it works\n\n1. You pay, then answer five questions and send the page link.\n2. We review the page on a phone and a computer, as your customer sees it.\n3. You receive the report in your account, in English or Arabic.\n\n## What it does not include\n\nWe do not log in to your site, edit it or design a new page. You or your developer make the changes.",
            'questions' => ['What is the page link? It must open without a password.', 'What do you sell on this page, and at what price?', 'Who is the customer you want?', 'Where do visitors come from now? Add monthly visitors and orders if you know them.', 'What question or objection do you hear most from customers?'],
        ]],
    ],
    [
        'slug' => 'pricing-review', 'type' => 'service', 'title' => 'تسعير منتجاتك', 'price' => 4500, 'position' => 20,
        'delivery_days' => 5, 'max_open' => 3,
        'summary' => 'ترسل تكاليف منتجاتك وأسعارها، ونعيد لك ملف إكسل محسوبًا يبيّن الرابح والخاسر، مع سعر مقترح لكل منتج.',
        'includes' => ['ملف إكسل محسوب لما لا يزيد على عشرة منتجات', 'أقل سعر يغطي تكاليف المنتج والرسوم المدرجة وسعر مقترح لكل منتج', 'عدد الطلبات اللازم لتغطية مصاريفك الشهرية', 'صفحة توصيات مكتوبة: ما ترفع سعره، وما تخفّض تكلفته، وما توقفه', 'جولة تعديل واحدة'],
        'description' => "## لمن هذه الخدمة\n\nلمن يبيع كل يوم ولا يعرف بالضبط كم يربح من كل طلب.\n\n## كيف تسير\n\n1. تدفع، ثم ترسل تكلفة كل منتج وسعره ومصاريفك الشهرية.\n2. نحسب التكلفة الفعلية بما فيها رسوم الدفع والمرتجعات.\n3. تستلم الملف والتوصيات في حسابك.\n\n## ما لا تشمله\n\nلا تشمل المحاسبة أو الإقرارات الضريبية أو دراسة أسعار السوق. تعتمد دقة النتيجة على دقة الأرقام التي ترسلها.\n\nإذا أردت أن تحسبها بنفسك، فحزمة التسعير والربح أرخص.",
        'questions' => ['اكتب منتجاتك، حتى عشرة، كل منتج في سطر: الاسم، تكلفة الشراء أو الخامات، التغليف، الشحن الذي تتحمله، سعر البيع الآن.', 'ما العملة؟ وما نسبة رسوم الدفع التي تُخصم منك؟', 'كم طلبًا يرجع من كل مئة، وكم تخسر في الطلب الراجع؟', 'ما مصاريفك الشهرية الثابتة؟ اكتب كل بند ومبلغه.', 'كم طلبًا تبيع شهريًا من كل منتج تقريبًا؟ وما هامش الربح الذي تريده؟'],
        'translations' => ['en' => [
            'title' => 'Product pricing',
            'summary' => 'Send us your product costs and prices. We return a worked Excel file that shows which products make or lose money, with a suggested price for each.',
            'includes' => ['A worked Excel file for up to ten products', 'The lowest price that covers the costs and fees you list, and a suggested price, for each product', 'The number of orders you need to cover your monthly costs', 'One page of written recommendations: what to raise, what to make cheaper and what to stop', 'One round of revisions'],
            'description' => "## Who it is for\n\nYou sell every day but do not know exactly how much you keep from each order.\n\n## How it works\n\n1. You pay, then send each product's cost and price and your monthly expenses.\n2. We work out the real cost, including payment fees and returns.\n3. You receive the file and recommendations in your account, in English or Arabic.\n\n## What it does not include\n\nIt does not include bookkeeping, tax returns or market price research. The result is only as accurate as the figures you send.",
            'questions' => ['List up to ten products, one per line: name, purchase or material cost, packaging, shipping you pay, and current price.', 'What currency do you use? What percentage do you pay in payment fees?', 'How many orders out of every hundred are returned, and what does a return cost you?', 'What are your fixed monthly expenses? List each one with its amount.', 'Roughly how many of each product do you sell per month? What profit margin do you want?'],
        ]],
    ],
    [
        'slug' => 'marketing-plan-30-days', 'type' => 'service', 'title' => 'خطة تسويق لثلاثين يومًا', 'price' => 6900, 'position' => 30,
        'delivery_days' => 7, 'max_open' => 3,
        'summary' => 'خطة مكتوبة لمشروعك أنت: رسالة واحدة، وقناة أو قناتان، ومهام كل أسبوع، ونصوص المنشورات الأولى.',
        'includes' => ['وصف العميل الأول والرسالة الأساسية', 'اختيار قناة أو قناتين مع سبب الاختيار', 'جدول مهام لأربعة أسابيع حسب وقتك وميزانيتك', 'نصوص ثمانية منشورات جاهزة للنشر', 'رقمان تتابعهما، وقاعدة واضحة لما تفعله في نهاية الشهر', 'جولة تعديل واحدة'],
        'description' => "## لمن هذه الخدمة\n\nلصاحب مشروع صغير لديه منتج جاهز ووقت محدود، ولا يعرف من أين يبدأ التسويق.\n\n## كيف تسير\n\n1. تدفع، ثم تجيب عن ستة أسئلة عن مشروعك.\n2. نكتب خطة تناسب وقتك وميزانيتك.\n3. تستلم ملف Word في حسابك وتبدأ التنفيذ.\n\n## ما لا تشمله\n\nلا تشمل تصميم الصور أو إدارة الحسابات أو تكلفة الإعلانات. ولا نعدك بعدد مبيعات، فالنتيجة تعتمد على المنتج والسوق والتنفيذ.\n\nإذا أردت أن تبني خطتك بنفسك، فالدروس والقوالب في الموقع مجانية.",
        'questions' => ['ماذا تبيع، وبأي سعر، وفي أي بلد أو مدينة؟', 'من اشترى منك حتى الآن؟ صف آخر ثلاثة عملاء دون أسماء.', 'ما حساباتك أو موقعك؟ ضع الروابط.', 'ماذا جرّبت في التسويق، وماذا كانت النتيجة؟', 'كم ساعة تستطيع العمل أسبوعيًا؟ وما ميزانية الإعلان الشهرية إن وجدت؟', 'ما الذي تريد أن يتحقق خلال ثلاثين يومًا؟'],
        'translations' => ['en' => [
            'title' => '30-day marketing plan',
            'summary' => 'A written plan for your own business: one message, one or two channels, tasks for each week, and the text of your first posts.',
            'includes' => ['A description of your first customer and your main message', 'One or two channels, with the reason for choosing them', 'A four-week task schedule that fits your time and budget', 'Text for eight posts, ready to publish', 'Two numbers to track, and a clear rule for what to do at the end of the month', 'One round of revisions'],
            'description' => "## Who it is for\n\nYou run a small business with a finished product and limited time, and you are not sure where to start with marketing.\n\n## How it works\n\n1. You pay, then answer six questions about your business.\n2. We write a plan that fits your time and budget.\n3. You receive a Word file in your account, in English or Arabic, and start on it.\n\n## What it does not include\n\nIt does not include image design, account management or advertising costs. We do not promise a number of sales, because results depend on the product, the market and how you carry out the plan.",
            'questions' => ['What do you sell, at what price, and in which country or city?', 'Who has bought from you so far? Describe your last three customers without names.', 'What are your accounts or website? Add the links.', 'What marketing have you tried, and what happened?', 'How many hours a week can you work on this? What is your monthly advertising budget, if any?', 'What do you want to have happened after thirty days?'],
        ]],
    ],
    [
        'slug' => 'automate-one-task', 'type' => 'service', 'title' => 'أتمتة مهمة واحدة في عملك', 'price' => 7900, 'position' => 35,
        'delivery_days' => 7, 'max_open' => 2,
        'summary' => 'تختار مهمة تتكرر عليك، ونبني لك طريقة جاهزة لإنجازها بأدوات الذكاء الاصطناعي، مجرّبة على أمثلة من عملك.',
        'includes' => ['خريطة قصيرة للمهمة: ما ينجزه الذكاء الاصطناعي وما يبقى عليك', 'تعليمات جاهزة للنسخ، مكتوبة لنشاطك وأسلوبك', 'تجربة على ما لا يزيد على خمسة أمثلة ترسلها، مع النتائج كما خرجت', 'قائمة فحص قبل استخدام أي نتيجة مع عميل', 'دليل Word بالخطوات، وجولة تعديل واحدة'],
        'description' => "## لمن هذه الخدمة\n\nلصاحب عمل صغير تأخذ منه مهمة مكتوبة وقتًا كل أسبوع، مثل الرد على الأسئلة المتكررة، أو وصف المنتجات، أو تلخيص المبيعات.\n\n## كيف تسير\n\n1. تدفع، ثم تجيب عن خمسة أسئلة وتكتب أمثلة من المهمة.\n2. نبني الطريقة ونجربها على أمثلتك.\n3. تستلم الدليل في حسابك وتبدأ استخدامه.\n\n## ما لا تشمله\n\nلا نبرمج نظامًا، ولا نربط حساباتك، ولا ندخل إليها. تعمل الطريقة داخل أداة ذكاء اصطناعي تختارها أنت، وقد يكون لها اشتراك تدفعه لصاحبها. ولا نعدك بعدد ساعات موفّرة، فذلك يعتمد على مهمتك.\n\nلا ترسل كلمات مرور أو بيانات شخصية لعملائك. احذف الأسماء والأرقام من الأمثلة أولًا.",
        'questions' => ['ما المهمة التي تريد أتمتتها؟ اكتب خطواتها كما تنفذها اليوم.', 'كم مرة تتكرر، وكم تأخذ من وقتك في كل مرة؟', 'اكتب من ثلاثة إلى خمسة أمثلة حقيقية بعد حذف الأسماء والأرقام وبيانات العملاء.', 'كيف تبدو النتيجة الجيدة عندك؟ وما الخطأ الذي لا تقبله؟', 'ما الأدوات التي تستخدمها الآن؟ وهل لديك اشتراك في أداة ذكاء اصطناعي؟'],
        'translations' => ['en' => [
            'title' => 'Automate one task in your business',
            'summary' => 'Choose a task you keep repeating. We build a ready method for doing it with AI tools and test it on examples from your work.',
            'includes' => ['A short map of the task: what the AI does and what stays with you', 'Instructions you can copy, written for your business and your style', 'A test on up to five examples you send, with the results exactly as they came out', 'A checklist to use before any result reaches a customer', 'A Word guide with the steps, and one round of revisions'],
            'description' => "## Who it is for\n\nYou run a small business and a writing task takes up time every week, such as answering common questions, describing products or summarising sales.\n\n## How it works\n\n1. You pay, then answer five questions and write out examples of the task.\n2. We build the method and test it on your examples.\n3. You receive the guide in your account, in English or Arabic, and start using it.\n\n## What it does not include\n\nWe do not program a system, connect your accounts or log in to them. The method runs inside an AI tool you choose, which may have its own subscription. We do not promise a number of hours saved, because that depends on your task.\n\nDo not send passwords or your customers' personal data. Remove names and numbers from the examples first.",
            'questions' => ['Which task do you want to automate? Write the steps as you do them today.', 'How often does it come up, and how long does it take each time?', 'Write three to five real examples, with names, numbers and customer data removed.', 'What does a good result look like to you? What mistake would you not accept?', 'Which tools do you use now? Do you have a subscription to an AI tool?'],
        ]],
    ],
    [
        'slug' => 'pricing-profit-kit', 'type' => 'pack', 'title' => 'حزمة التسعير والربح', 'price' => 1500, 'position' => 40,
        'summary' => 'ملف إكسل عربي يحسب تكلفة كل منتج وأقل سعر يغطي تكاليف المنتج والرسوم المدرجة والسعر المقترح، مع دليل قصير يشرح القرار.',
        'includes' => ['حاسبة لأربعين منتجًا تشمل رسوم الدفع وخسارة المرتجعات', 'ورقة التعادل: كم طلبًا يلزمك شهريًا', 'ورقة الخصم: كم طلبًا إضافيًا يعوّض التخفيض', 'حركة النقد لثلاثة عشر أسبوعًا مع تنبيه قبل العجز', 'دليل Word من صفحتين بالخطوات'],
        'description' => "## لمن هذه الحزمة\n\nلأصحاب المتاجر الصغيرة والبيع عبر الإنستغرام والواتساب والمشاريع المنزلية.\n\n## كيف تستخدمها\n\nتكتب أرقامك في الخلايا الصفراء، وتظهر النتائج وحدها. تعمل بأي عملة.\n\n## ما تحتاجه\n\nبرنامج Excel. يمكنك أيضًا تجربة فتح الملف في Google Sheets، وقد يختلف شكله قليلًا.\n\nالأرقام داخل الملف أمثلة لتوضيح الطريقة، وليست أسعار سوق.",
        'translations' => ['en' => [
            'title' => 'Pricing and profit pack (Arabic files)',
            'summary' => 'An Excel file in Arabic that works out each product\'s cost, the lowest price that covers the costs and fees you enter and a suggested price, with a short guide.',
            'includes' => ['All files are in Arabic', 'A calculator for forty products, covering payment fees and losses from returns', 'A break-even sheet: how many orders you need each month', 'A discount sheet: how many extra orders make up for a price cut', 'A thirteen-week cash flow with a warning before you run short', 'A two-page Word guide with the steps'],
            'description' => "## Who it is for\n\nArabic-speaking owners of small stores, home businesses, and people who sell through Instagram or WhatsApp.\n\n## How to use it\n\nType your figures in the yellow cells and the results appear. It works with any currency.\n\n## What you need\n\nMicrosoft Excel. You can also try opening the file in Google Sheets, where it may look slightly different.\n\nThe files are in Arabic only. The figures inside are examples to show the method, not market prices.",
        ]],
    ],
    [
        'slug' => 'freelancer-client-kit', 'type' => 'pack', 'title' => 'حزمة المستقل', 'price' => 1900, 'position' => 50,
        'summary' => 'كل ما تحتاجه مع العميل من أول رسالة إلى آخر دفعة: حاسبة أتعاب، وعرض سعر، واتفاقية، وفاتورة، ورسائل جاهزة.',
        'includes' => ['حاسبة إكسل لأجر الساعة وسعر المشروع ومتابعة الفواتير', 'موجز مشروع من أحد عشر سؤالًا', 'عرض سعر واتفاقية تقديم خدمة', 'طلب تغيير ومحضر تسليم وفاتورة', '18 رسالة جاهزة: المتابعة، والخصم، وتأخر الدفع', 'دليل يشرح متى تستخدم كل ملف'],
        'description' => "## لمن هذه الحزمة\n\nللمصممين والكتّاب والمبرمجين والمسوقين الذين يعملون مع عملائهم مباشرة.\n\n## كيف تستخدمها\n\nتستبدل ما بين القوسين ببياناتك وترسل الملف. كل الملفات بصيغة Word وExcel قابلة للتعديل.\n\n## تنبيه\n\nالاتفاقية نموذج عام وليست استشارة قانونية. القوانين تختلف من بلد إلى آخر، فاعرضها على محامٍ في بلدك قبل المشاريع الكبيرة.",
        'translations' => ['en' => [
            'title' => 'Freelancer pack (Arabic files)',
            'summary' => 'Arabic files for working with a client from first message to final payment: a fee calculator, proposal, agreement, invoice and ready messages.',
            'includes' => ['All files are in Arabic', 'An Excel calculator for your hourly rate, project price and invoices', 'A project brief with eleven questions', 'A proposal and a service agreement', 'A change request, a delivery record and an invoice', '18 ready messages for follow-ups, discounts and late payment', 'A guide to when to use each file'],
            'description' => "## Who it is for\n\nDesigners, writers, developers and marketers who work directly with Arabic-speaking clients.\n\n## How to use it\n\nReplace the text in brackets with your details and send the file. Everything is in editable Word and Excel format.\n\n## Please note\n\nThe files are in Arabic only. The agreement is a general template, not legal advice. Laws differ between countries, so ask a lawyer in yours before a large project.",
        ]],
    ],
];
