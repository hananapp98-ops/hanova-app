@extends('legal.layout')

@section('title', 'Privacy Policy')

@section('content')
<section class="hero" data-language="en">
    <h1>Privacy Policy</h1>
    <p>Hanova App — Last updated: October 22, 2026</p>
</section>
<section class="hero" data-language="ar" hidden>
    <h1>سياسة الخصوصية</h1>
    <p>تطبيق Hanova — آخر تحديث: 22 أكتوبر 2026</p>
</section>

<article class="content">
    <section data-language="ar" hidden>
    <h2>1. من نحن ونطاق هذه السياسة</h2>
    <p>توضح هذه السياسة كيفية تعامل <strong>Hanova</strong> (العيادة والمتجر وتطبيق Hanova للهاتف) مع بياناتك عند استخدام التطبيق وخدمات العيادة والمتجر والموقع المرتبط به. Hanova هي الجهة المسؤولة عن معالجة البيانات الموضحة هنا.</p>

    <h2>2. البيانات التي نجمعها</h2>
    <ul>
        <li><strong>بيانات الحساب والتواصل:</strong> الاسم، رقم الهاتف، البريد الإلكتروني الاختياري، وحالة التحقق من الرقم.</li>
        <li><strong>بيانات العيادة والصحة:</strong> المواعيد والاستشارات، العمر والعنوان عند إضافتهما، الملاحظات والسجل المرتبط بالعناية بالبشرة، صور المتابعة قبل وبعد، صور طلبات التحديات والملفات التي تختارين إرسالها.</li>
        <li><strong>المحادثات والمحتوى:</strong> رسائل النص والصور والتسجيلات الصوتية والملفات المرسلة إلى العيادة أو ضمن التحديات، وتقييمات المنتجات.</li>
        <li><strong>الطلبات والتوصيل:</strong> محتويات السلة والطلبات، اسم ورقم المستلم، طريقة وعنوان التوصيل، وموقع التوصيل التقريبي أو الدقيق عند اختيارك استخدام الموقع.</li>
        <li><strong>بيانات تقنية:</strong> رمز الجهاز اللازم للإشعارات، سجلات تشغيل وأخطاء محدودة، وعناوين الشبكة التي يسجلها الخادم لأغراض الأمان والتشغيل.</li>
    </ul>

    <h2>3. أذونات الجهاز</h2>
    <ul>
        <li><strong>الموقع:</strong> يُستخدم فقط عند طلب تحديد عنوان التوصيل أو التحقق من منطقة الخدمة. لا نتتبع موقعك في الخلفية.</li>
        <li><strong>الميكروفون:</strong> يُستخدم عند اختيارك تسجيل رسالة صوتية.</li>
        <li><strong>الصور والملفات:</strong> تُستخدم عند اختيارك رفع صورة أو ملف للمحادثة أو المتابعة أو التحدي.</li>
        <li><strong>الإشعارات:</strong> تُستخدم لإبلاغك بحالة الطلب أو الموعد أو الرسائل والتحديثات المرتبطة بحسابك.</li>
    </ul>

    <h2>4. لماذا نستخدم البيانات</h2>
    <p>نستخدم البيانات لإنشاء الحساب والتحقق منه، تقديم المواعيد والاستشارات والمتابعة، تشغيل المحادثات والتحديات، معالجة الطلبات والتوصيل، إرسال الإشعارات، حماية الحسابات، تقديم الدعم، تحسين أداء الخدمة، والالتزام بالمتطلبات القانونية والمهنية المطبقة.</p>

    <h2>5. مشاركة البيانات</h2>
    <p>لا نبيع بياناتك ولا نستخدمها للإعلانات. قد نشارك الحد الأدنى اللازم مع:</p>
    <ul>
        <li>الموظفين والطبيبة وفريق العيادة المخولين لتقديم الخدمة.</li>
        <li>مزودي الاستضافة والبنية التقنية، وخدمات Firebase للإشعارات، وخدمة الاتصال اللحظي للمحادثات.</li>
        <li>مزود التحقق QVerify/WhatsApp لإرسال رمز التحقق إلى رقمك.</li>
        <li>OpenStreetMap/Nominatim عند استخدام البحث عن عنوان أو تحويل الموقع إلى عنوان.</li>
        <li>مزود التوصيل الذي تختارينه، بالبيانات الضرورية لتنفيذ الطلب.</li>
        <li>الجهات الرسمية عندما يفرض القانون ذلك أو لحماية الحقوق والسلامة.</li>
    </ul>
    <div class="note"><strong>صور قبل وبعد:</strong> لا تُنشر صور المتابعة للعامة إلا بعد موافقتك الصريحة وموافقة الإدارة. يمكنك سحب موافقة النشر من داخل التطبيق، ولا يؤثر ذلك في استخدامها السريري الخاص.</div>

    <h2>6. البيانات الصحية والسلامة</h2>
    <p>محتوى التطبيق والبوت تثقيفي وداعم للتواصل ولا يُعد تشخيصاً أو علاجاً طبياً أو خدمة طوارئ. القرارات الطبية تُتخذ مع مختص مؤهل. في الحالات الطارئة تواصلي فوراً مع خدمات الطوارئ المحلية.</p>

    <h2>7. الحماية والاحتفاظ</h2>
    <p>نستخدم اتصالاً مشفراً، وصلاحيات وصول مقيدة، وروابط مؤقتة للملفات الطبية، وضوابط إدارية لحماية البيانات. نحتفظ بالبيانات طالما كان الحساب فعالاً أو كانت ضرورية لتقديم الخدمة، ثم نحذفها أو نخفي هويتها. قد نحتفظ ببعض سجلات الطلبات أو السجلات الطبية للمدة التي تفرضها الالتزامات القانونية أو المهنية.</p>

    <h2>8. حقوقك وحذف الحساب</h2>
    <p>يمكنك طلب الوصول إلى بياناتك أو تصحيحها أو حذفها أو سحب موافقة اختيارية. لطلب حذف الحساب والبيانات المرتبطة به، استخدمي صفحة <a href="{{ route('account-deletion') }}">حذف حساب Hanova</a> أو تواصلي معنا عبر البريد أدناه. قد نطلب التحقق من ملكية رقم الهاتف لحماية الحساب.</p>

    <h2>9. الأطفال</h2>
    <p>التطبيق غير مصمم للأطفال دون 13 عاماً. إذا كان المستخدم قاصراً، فيجب أن يتم الاستخدام بإشراف ولي الأمر وبما يتوافق مع القوانين المحلية.</p>

    <h2>10. التعديلات والتواصل</h2>
    <p>قد نحدّث هذه السياسة عند تغيير الخدمات أو المتطلبات. سننشر النسخة المحدثة هنا مع تاريخ التحديث.</p>
    <div class="contact-card">
        <strong>مسؤول الخصوصية في Hanova</strong>
        <a dir="ltr" href="mailto:Beautypharmaa@gmail.com">Beautypharmaa@gmail.com</a>
        <a href="{{ route('account-deletion') }}">طلب حذف الحساب</a>
    </div>
    </section>

    <section data-language="en" lang="en">
        <h2>Hanova Privacy Policy</h2>
        <p><strong>Last updated: October 22, 2026.</strong> This policy explains how Hanova Beauty · Clinic · Care handles data in the Hanova mobile app, clinic, store, and connected website.</p>
        <h2>Data we collect and why</h2>
        <p>We may collect account and contact data; appointment, consultation, skin-care and patient information; before-and-after or challenge photos you submit; chats, images, audio and files; product reviews; order, recipient, address and optional delivery-location data; notification tokens; and limited operational and security logs. We use this data to authenticate users, provide clinic and store functions, communicate with users, fulfil orders and appointments, send service notifications, protect accounts, provide support, and meet legal or professional obligations.</p>
        <h2>Device permissions</h2>
        <p>Location is used only when you choose delivery-location features and is not tracked in the background. Microphone access is used when you record a voice message. Photo and file access is used only when you choose an item to upload. Notifications are used for account and service updates.</p>
        <h2>Sharing</h2>
        <p>We do not sell personal data and do not use it for advertising. Necessary data may be handled by authorised clinic staff and service providers supporting hosting, real-time chat, Firebase notifications, QVerify/WhatsApp verification, OpenStreetMap/Nominatim address lookup, and selected delivery services. We may also disclose data where legally required. Progress photos are published publicly only with explicit user consent and administrative approval; publication consent can be withdrawn in the app.</p>
        <h2>Health information, security and retention</h2>
        <p>The app and bot provide educational information and communication support, not diagnosis, treatment, or emergency care. We use encrypted transport, access controls and protected medical-file links. We retain data while needed for the service and then delete or anonymise it, except where legal, medical or transaction-record obligations require retention.</p>
        <h2>Your choices and account deletion</h2>
        <p>You may request access, correction, deletion, or withdrawal of optional consent. Visit our <a href="{{ route('account-deletion') }}">account deletion page</a> or contact <a href="mailto:Beautypharmaa@gmail.com">Beautypharmaa@gmail.com</a>. We may verify account ownership before acting.</p>
        <h2>Children and updates</h2>
        <p>Hanova is not designed for children under 13. Minors should use it with guardian supervision as required by local law. Updates to this policy will be posted on this page with a revised date.</p>
    </section>
</article>
@endsection
