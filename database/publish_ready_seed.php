<?php
declare(strict_types=1);
require dirname(__DIR__) . '/config/database.php';

$pdo->beginTransaction();
try {
    $settings = [
        'site_name_ar' => ['مساركم | تأجير السيارات', 'string', 1],
        'site_name_en' => ['MASARCOM Car Rental', 'string', 1],
        'company_name_ar' => ['مساركم', 'string', 1],
        'company_name_en' => ['MASARCOM', 'string', 1],
        'support_phone' => ['+967 777 000 000', 'string', 1],
        'support_email' => ['support@masarcom.com', 'string', 1],
        'company_phone' => ['+967 777 000 000', 'string', 1],
        'company_email' => ['support@masarcom.com', 'string', 1],
        'company_whatsapp' => ['+967 777 000 000', 'string', 1],
        'company_address_ar' => ['صنعاء، الجمهورية اليمنية', 'string', 1],
        'company_address_en' => ['Sana’a, Republic of Yemen', 'string', 1],
        'minimum_driver_age' => ['21', 'number', 1],
        'cancellation_hours' => ['24', 'number', 1],
    ];
    $settingStmt = $pdo->prepare("INSERT INTO settings(setting_key,setting_value,value_type,is_public,created_at,updated_at) VALUES(?,?,?,?,NOW(),NOW()) ON DUPLICATE KEY UPDATE setting_value=VALUES(setting_value),value_type=VALUES(value_type),is_public=VALUES(is_public),updated_at=NOW()");
    foreach ($settings as $key => $setting) $settingStmt->execute([$key, $setting[0], $setting[1], $setting[2]]);

    $branches = [
        ['الفرع الرئيسي','Main Branch','شارع الزبيري، بالقرب من جولة عصر','Al Zubairi Street, near Asr Roundabout','صنعاء','+967 777 000 101','main@masarcom.com',15.3694,44.1910,'08:00:00','22:00:00'],
        ['فرع مطار صنعاء','Sana’a Airport Branch','طريق المطار، بوابة الوصول','Airport Road, Arrivals Gate','صنعاء','+967 777 000 102','airport@masarcom.com',15.4763,44.2197,'06:00:00','23:59:00'],
        ['فرع حدة','Haddah Branch','شارع حدة، جوار المركز التجاري','Haddah Street, near the shopping district','صنعاء','+967 777 000 103','haddah@masarcom.com',15.3292,44.1986,'09:00:00','21:00:00'],
    ];
    $branchStmt = $pdo->prepare("INSERT INTO branches(name_ar,name_en,address_ar,address_en,city,phone,email,latitude,longitude,opening_time,closing_time,status,created_at,updated_at) VALUES(?,?,?,?,?,?,?,?,?,?,?,1,NOW(),NOW()) ON DUPLICATE KEY UPDATE name_ar=VALUES(name_ar),address_ar=VALUES(address_ar),address_en=VALUES(address_en),city=VALUES(city),phone=VALUES(phone),email=VALUES(email),latitude=VALUES(latitude),longitude=VALUES(longitude),opening_time=VALUES(opening_time),closing_time=VALUES(closing_time),status=1,updated_at=NOW()");
    foreach ($branches as $branch) {
        $existing = $pdo->prepare('SELECT id FROM branches WHERE name_en=? LIMIT 1');
        $existing->execute([$branch[1]]);
        if ($id = $existing->fetchColumn()) {
            $pdo->prepare('UPDATE branches SET name_ar=?,address_ar=?,address_en=?,city=?,phone=?,email=?,latitude=?,longitude=?,opening_time=?,closing_time=?,status=1,updated_at=NOW() WHERE id=?')->execute([$branch[0],$branch[2],$branch[3],$branch[4],$branch[5],$branch[6],$branch[7],$branch[8],$branch[9],$branch[10],$id]);
        } else {
            $branchStmt->execute($branch);
        }
    }

    $pages = [
        'about' => ['من نحن','About us',"## مساركم... ثقة تبدأ قبل تشغيل المحرك\nمساركم منصة متخصصة في تأجير السيارات، صُممت لتجعل اختيار السيارة وحجزها واستلامها تجربة واضحة من البداية حتى العودة. نجمع بين أسطول متنوع، معلومات دقيقة، وإجراءات رقمية تقلل الوقت والجهد.\n\n## رؤيتنا\nأن نصنع تجربة تنقّل موثوقة يشعر فيها العميل بالوضوح والاهتمام في كل خطوة.\n\n## ما الذي يميزنا؟\n- أسعار واضحة قبل تأكيد الحجز.\n- سيارات تخضع للفحص والصيانة الدورية.\n- فروع متعددة وخيارات استلام وإعادة مرنة.\n- متابعة للحجز والإشعارات من حساب واحد.\n- دعم مباشر قبل الرحلة وأثناءها.\n\n## التزامنا\nنراجع حالة السيارات، نوثق إجراءات التسليم والاستلام، ونحافظ على خصوصية بيانات عملائنا وفق سياسات تشغيل واضحة.","## MASARCOM — confidence before the engine starts\nMASARCOM is a car-rental platform built to make choosing, booking, collecting and returning a vehicle clear from start to finish. We combine a diverse fleet, accurate information and efficient digital processes.\n\n## Our vision\nTo create a dependable mobility experience where every customer feels informed and supported.\n\n## Why MASARCOM?\n- Clear pricing before confirmation.\n- Regularly inspected and maintained vehicles.\n- Multiple branches and flexible pickup and return.\n- Booking updates and notifications in one account.\n- Support before and during every journey.\n\n## Our commitment\nWe document handovers, monitor vehicle condition and protect customer information through clear operating policies."],
        'faq' => ['الأسئلة الشائعة','Frequently asked questions',"## هل يمكنني تصفح السيارات دون حساب؟\nنعم. يمكنك تصفح الأسطول والتفاصيل بحرية، ويُطلب إنشاء الحساب فقط عند بدء الحجز.\n\n## ما الحد الأدنى للعمر؟\nالحد الأدنى المعتاد 21 عامًا، وقد تختلف بعض الفئات وفق متطلبات التأمين.\n\n## ما الوثائق المطلوبة؟\nهوية أو جواز ساري، رخصة قيادة سارية، ووسيلة تواصل فعالة. قد تُطلب وثائق إضافية بحسب نوع الحجز.\n\n## هل إرسال الطلب يعني تأكيد الحجز؟\nلا. يظهر الطلب أولًا قيد المراجعة، ثم يصلك إشعار عند التأكيد أو إذا احتجنا معلومات إضافية.\n\n## هل يمكن تعديل أو إلغاء الحجز؟\nيمكن التواصل معنا قبل موعد الاستلام. تطبق شروط الإلغاء الموضحة في الشروط والأحكام.\n\n## ماذا يشمل السعر؟\nيظهر السعر الأساسي والضرائب والخدمات الإضافية والتأمين القابل للاسترداد بشكل منفصل قبل التأكيد.\n\n## ماذا أفعل عند حدوث عطل؟\nتوقف في مكان آمن وتواصل فورًا مع دعم مساركم. لا تبدأ أي إصلاح خارجي دون موافقة.\n\n## هل يمكن الاستلام من فرع والإعادة في فرع آخر؟\nنعم عندما تكون الخدمة متاحة، وقد تظهر رسوم إضافية قبل تأكيد الحجز.","## Can I browse without an account?\nYes. Browsing is open to everyone; an account is required only when you start a booking.\n\n## What is the minimum age?\nThe usual minimum age is 21. Some vehicle classes may have additional insurance requirements.\n\n## Which documents are required?\nA valid ID or passport, a valid driving licence and active contact details. Additional documents may be requested.\n\n## Does submitting a request confirm it?\nNo. Requests are reviewed first, and you receive a notification after confirmation or if more information is needed.\n\n## Can I change or cancel a booking?\nContact us before pickup. The cancellation terms shown in our Terms and Conditions apply.\n\n## What does the price include?\nBase price, taxes, extras and refundable deposit are displayed separately before confirmation.\n\n## What should I do after a breakdown?\nStop safely and contact MASARCOM support immediately. Do not authorize outside repairs without approval.\n\n## Can I return to a different branch?\nYes when available. Any one-way fee is shown before booking confirmation."],
        'privacy' => ['سياسة الخصوصية','Privacy policy',"## البيانات التي نجمعها\nنجمع بيانات الحساب والتواصل والهوية والرخصة ومعلومات الحجز والدفع وسجل استخدام المنصة بالقدر اللازم لتقديم الخدمة.\n\n## كيف نستخدم البيانات؟\n- إنشاء الحساب والتحقق من الأهلية.\n- إدارة الحجوزات والمدفوعات والعقود.\n- التواصل بشأن حالة الحجز والدعم.\n- حماية المنصة ومنع الاحتيال وتحسين الخدمة.\n- الالتزام بالمتطلبات النظامية والمحاسبية.\n\n## مشاركة البيانات\nلا نبيع بياناتك. قد نشارك الحد الأدنى الضروري مع مزودي الدفع والتأمين والخدمات التقنية والجهات المختصة عندما يفرض القانون ذلك.\n\n## الحماية والاحتفاظ\nنستخدم ضوابط وصول وتشفيرًا مناسبًا، ونحتفظ بالبيانات للمدة اللازمة للتشغيل والالتزامات القانونية ثم نحذفها أو نجعلها مجهولة.\n\n## حقوقك\nيمكنك طلب الوصول إلى بياناتك أو تصحيحها أو حذفها حيث يسمح النظام، عبر صفحة التواصل.\n\n## ملفات الارتباط\nنستخدم ملفات ضرورية للجلسة واللغة وتفضيلات العرض، ولا نستخدمها لبيع معلوماتك.\n\n## التواصل\nللاستفسارات المتعلقة بالخصوصية: privacy@masarcom.com","## Information we collect\nWe collect account, contact, identity, licence, booking, payment and platform-usage information only as needed to provide the service.\n\n## How we use information\n- Create accounts and verify eligibility.\n- Manage bookings, payments and contracts.\n- Send booking and support updates.\n- Protect the platform, prevent fraud and improve service.\n- Meet legal and accounting requirements.\n\n## Sharing\nWe do not sell personal data. We may share the minimum required information with payment, insurance and technology providers, or authorities where legally required.\n\n## Security and retention\nWe use appropriate access controls and encryption. Data is retained only for operational and legal needs, then deleted or anonymized.\n\n## Your rights\nYou may request access, correction or deletion where permitted by law through our contact page.\n\n## Cookies\nWe use essential cookies for sessions, language and display preferences.\n\n## Contact\nPrivacy enquiries: privacy@masarcom.com"],
        'terms' => ['الشروط والأحكام','Terms and conditions',"## قبول الشروط\nباستخدام مساركم أو إرسال طلب حجز، فإنك توافق على هذه الشروط وعلى البيانات الظاهرة في ملخص الحجز والعقد النهائي.\n\n## أهلية السائق\nيجب تقديم رخصة وهوية ساريتين، والالتزام بالحد الأدنى للعمر وشروط فئة السيارة. يحق لمساركم رفض التسليم إذا تعذر التحقق من الأهلية.\n\n## الحجز والدفع\nطلب الحجز لا يصبح مؤكدًا إلا بعد اعتماده. تُعرض الأسعار والضرائب والخدمات والتأمين قبل التأكيد، وقد يُطلب مبلغ ضمان قابل للاسترداد.\n\n## الاستلام والإعادة\nيجب الالتزام بالمواعيد والفروع وحالة الوقود المتفق عليها. قد تترتب رسوم على التأخير أو نقص الوقود أو الأضرار أو الإعادة في موقع مختلف.\n\n## الاستخدام المسؤول\nيُمنع استخدام السيارة في السباقات أو السحب غير المصرح أو القيادة المخالفة أو تسليمها لسائق غير مسجل في العقد.\n\n## الحوادث والأعطال\nيجب التواصل فورًا مع الدعم والجهات المختصة، وعدم الإقرار بالمسؤولية أو إجراء إصلاحات دون موافقة.\n\n## الإلغاء\nيمكن إلغاء الطلب وفق المهلة والسياسة الظاهرة أثناء الحجز. قد تكون بعض الرسوم غير قابلة للاسترداد بعد بدء التجهيز.\n\n## التحديثات\nقد نحدّث هذه الشروط، ويُطبق الإصدار المنشور وقت الحجز ما لم يتطلب النظام خلاف ذلك.","## Acceptance\nBy using MASARCOM or submitting a booking request, you agree to these terms, the booking summary and the final rental agreement.\n\n## Driver eligibility\nA valid licence and ID are required. Minimum-age and vehicle-class conditions apply. MASARCOM may decline handover if eligibility cannot be verified.\n\n## Booking and payment\nA request is confirmed only after approval. Prices, taxes, extras and deposits are shown before confirmation.\n\n## Pickup and return\nAgreed times, branches and fuel conditions must be respected. Late return, missing fuel, damage or one-way return fees may apply.\n\n## Responsible use\nRacing, unauthorized towing, illegal driving and use by an unregistered driver are prohibited.\n\n## Accidents and breakdowns\nContact support and the relevant authorities immediately. Do not admit liability or authorize repairs without approval.\n\n## Cancellation\nBookings may be cancelled under the deadline and policy shown during booking. Some preparation fees may become non-refundable.\n\n## Updates\nWe may update these terms. The version published at booking time applies unless law requires otherwise."],
    ];
    $pageStmt = $pdo->prepare("INSERT INTO pages(slug,title_ar,title_en,content_ar,content_en,status,created_at,updated_at) VALUES(?,?,?,?,?,1,NOW(),NOW()) ON DUPLICATE KEY UPDATE title_ar=VALUES(title_ar),title_en=VALUES(title_en),content_ar=VALUES(content_ar),content_en=VALUES(content_en),status=1,updated_at=NOW()");
    foreach ($pages as $slug => $page) $pageStmt->execute([$slug,$page[0],$page[1],$page[2],$page[3]]);

    $adminId = (int)$pdo->query("SELECT u.id FROM users u JOIN roles r ON r.id=u.role_id WHERE r.name<>'customer' ORDER BY u.id LIMIT 1")->fetchColumn();
    if ($adminId) {
        $cars = $pdo->query('SELECT id,plate_number FROM cars ORDER BY id LIMIT 6')->fetchAll();
        $maintenanceStmt = $pdo->prepare("INSERT INTO maintenance_records(car_id,maintenance_type,title,description,start_at,end_at,mileage,cost,service_provider,next_service_date,next_service_mileage,status,created_by,created_at,updated_at) SELECT ?,?,?,?,?,?,?,?,?,?,?,?, ?,NOW(),NOW() WHERE NOT EXISTS(SELECT 1 FROM maintenance_records WHERE car_id=? AND title=?)");
        foreach ($cars as $i => $car) {
            $completed = $i < 4;
            $title = $i % 2 === 0 ? 'صيانة دورية شاملة' : 'فحص الزيوت والمكابح';
            $start = $completed ? date('Y-m-d H:i:s', strtotime('-'.(25+$i*7).' days')) : date('Y-m-d H:i:s', strtotime('+'.(5+$i).' days'));
            $end = $completed ? date('Y-m-d H:i:s', strtotime($start.' +3 hours')) : null;
            $status = $completed ? 'completed' : 'scheduled';
            $mileage = 18000 + ($i * 7400);
            $maintenanceStmt->execute([(int)$car['id'],'periodic',$title,'فحص السوائل والإطارات والمكابح وأنظمة السلامة.',$start,$end,$mileage,75+($i*12),'مركز مساركم المعتمد',date('Y-m-d',strtotime('+'.(60+$i*10).' days')),$mileage+5000,$status,$adminId,(int)$car['id'],$title]);
        }
    }

    $pdo->commit();
    echo "Publish-ready content and operational sample data are ready.\n";
} catch (Throwable $e) {
    if ($pdo->inTransaction()) $pdo->rollBack();
    throw $e;
}
