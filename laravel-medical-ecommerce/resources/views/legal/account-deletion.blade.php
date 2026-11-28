@extends('legal.layout')

@section('title', 'Delete Hanova Account')

@section('content')
<section class="hero" data-language="en">
    <h1>Delete your Hanova account</h1>
    <p>You may request deletion of your account and associated data at any time.</p>
</section>
<section class="hero" data-language="ar" hidden>
    <h1>طلب حذف حساب Hanova</h1>
    <p>يمكنك طلب حذف حسابك والبيانات المرتبطة به في أي وقت.</p>
</section>

<article class="content">
    <section data-language="ar" hidden>
    <h2>طريقة تقديم الطلب</h2>
    <ol>
        <li>أرسلي رسالة من البريد الذي تريدين استخدامه للتواصل إلى <a dir="ltr" href="mailto:Beautypharmaa@gmail.com?subject=Hanova%20Account%20Deletion%20Request">Beautypharmaa@gmail.com</a>.</li>
        <li>اكتبي في العنوان: <strong>Hanova Account Deletion Request</strong>.</li>
        <li>اذكري رقم الهاتف المرتبط بالحساب، ولا ترسلي كلمة المرور أو رمز OTP.</li>
        <li>سنطلب خطوة تحقق مناسبة قبل الحذف لمنع حذف حساب شخص آخر.</li>
    </ol>

    <h2>ما الذي سيتم حذفه؟</h2>
    <p>بعد التحقق، نحذف الحساب ورموز الدخول والإشعارات والبيانات الشخصية والمحتوى المرتبط به، أو نفصل هويته عندما يكون الحذف المباشر غير ممكن تقنياً. سنزيل أيضاً أي صور متابعة منشورة مرتبطة بموافقتك.</p>

    <h2>ما الذي قد نحتفظ به؟</h2>
    <p>قد نحتفظ بالحد الأدنى من سجلات الطلبات أو الفواتير أو السجلات الطبية عندما تفرض القوانين أو الالتزامات المهنية ذلك. تُقيد هذه السجلات ولا تُستخدم للتسويق.</p>

    <h2>المدة</h2>
    <p>نعالج الطلب عادةً خلال 30 يوماً من إتمام التحقق، ونؤكد لك عند اكتمال الإجراء.</p>

    <div class="note">حذف التطبيق من الهاتف لا يحذف الحساب تلقائياً. يجب إرسال طلب الحذف بالطريقة الموضحة أعلاه.</div>

    <p><a href="{{ route('privacy-policy') }}">قراءة سياسة الخصوصية الكاملة</a></p>
    </section>

    <section data-language="en" lang="en">
        <h2>Delete your Hanova account</h2>
        <p>Email <a href="mailto:Beautypharmaa@gmail.com?subject=Hanova%20Account%20Deletion%20Request">Beautypharmaa@gmail.com</a> with the subject <strong>Hanova Account Deletion Request</strong> and include the phone number associated with the account. Never send your password or OTP. We will verify ownership before deletion.</p>
        <p>After verification, we delete or de-identify the account, authentication and notification tokens, personal data, user content, and related published progress photos. Limited medical, order, invoice, fraud-prevention, or legal records may be retained where required by law or professional obligations. Requests are normally completed within 30 days after verification.</p>
    </section>
</article>
@endsection
