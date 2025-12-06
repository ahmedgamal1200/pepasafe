<section class="space max-w-xl mx-auto px-4 sm:px-0">
    @php
        // 1. تحديد اسم الحقل بناءً على السياق الممرر (searchContext)
        // إذا تم تمرير searchContext بقيمة 'home_event_title'، نستخدم 'search'. وإلا، نستخدم 'query'.
        $inputName = isset($searchContext) && $searchContext === 'home_event_title' ? 'search' : 'query';
        
        // 2. تحديد القيمة التي سيتم عرضها في حقل الإدخال
        $inputValue = request($inputName);

        // هذا الجزء يجب أن يكون معرّفًا مرة واحدة في بداية ملف الـ Blade
        $isRTL = app()->getLocale() === 'ar';
        $direction = $isRTL ? 'rtl' : 'ltr';

        // الترتيب المطلوب:
        if ($isRTL) {
            $inputOrderSm = 'sm:order-first';
            $qrOrderSm = 'sm:order-2';
            $searchOrderSm = 'sm:order-last';
        } else {
            $inputOrderSm = 'sm:order-last';
            $qrOrderSm = 'sm:order-2';
            $searchOrderSm = 'sm:order-first';
        }
    @endphp

    <form action="{{ auth()->check() ? route('home.users') : route('homeForGuests') }}" method="GET" class="relative flex flex-col sm:flex-row items-stretch sm:items-center w-full">
        
        {{-- 1. زرار الـ QR Code --}}
        @if(!auth()->check() || auth()->user()->hasRole(['user', 'eventor']) || auth()->user()->hasAnyPermission([
            'full access to events', 'search by qr code', 'full access'
        ]))
            <i
                id="start-qr-btn"
                class="icon bi bi-qr-code text-3xl sm:text-2xl text-gray-500 hover:text-blue-600 cursor-pointer p-2 sm:ml-2 mt-3 sm:mt-0 order-first sm:order-none {{ $qrOrderSm }}"
            ></i>
        @endif

        {{-- 2. زرار البحث (Search Button) --}}
        <button
            type="submit"
            class="w-full sm:w-auto mt-3 sm:mt-0 bg-blue-600 text-white rounded-lg px-4 py-2 sm:mr-2 hover:bg-blue-700 {{ $searchOrderSm }}"
        >
            {{ trans_db('buttons.search') }}
        </button>

        {{-- 3. جزء حقل الإدخال (Input/Form Box) --}}
        @if(
            !auth()->check() ||
            auth()->user()->hasAnyRole(['eventor', 'super admin', 'user', 'employee']) ||
            auth()->user()->hasAnyPermission(['full access to events', 'search for a document', 'full access'])
        )
            @php
                $paddingStart = $isRTL ? 'pr-4' : 'pl-4';
                $paddingEnd = $isRTL ? 'pl-3' : 'pr-3';
                $textAlignment = $isRTL ? 'text-right' : 'text-left';
            @endphp

            <div class="relative flex-grow {{ $inputOrderSm }}">
                <input
                    name="{{ $inputName }}" {{-- ⬅️ ديناميكي: 'search' لصفحة الـ Home و 'query' لبقية الصفحات --}}
                    type="text"
                    placeholder="{{ trans_db('placeholder.search') }}"
                    value="{{ $inputValue }}" {{-- ⬅️ جديد: للاحتفاظ بقيمة البحث بعد الإرسال --}}
                    required
                    class="w-full border border-gray-300 rounded-lg
                    {{ $paddingStart }} {{ $paddingEnd }} py-2
                    focus:outline-none focus:ring-2 focus:ring-blue-400
                    text-xs sm:text-base {{ $textAlignment }}"
                    dir="{{ $direction }}"
                />
            </div>
        @endif
    </form>
    
    <p class="mt-3 text-gray-700 text-center text-sm sm:text-base"
    style="{{ app()->getLocale() === 'ar' ? 'margin-left: 115px;' : 'margin-right: 115px;' }}">
        {{ trans_db('search.title') }}
    </p>


    <div id="qr-modal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50 hidden">
        <div class="bg-white rounded-lg p-4 max-w-md w-full relative">
            <button id="close-qr-modal" class="absolute top-2 right-2 text-gray-600 hover:text-red-600 text-xl">&times;</button>
            <h2 class="text-lg font-semibold mb-4">{{trans_db('scan.qr')}}</h2>
            <div id="qr-reader" style="width: 100%"></div>
        </div>
    </div>

</section>


<script>
    document.addEventListener("DOMContentLoaded", function () {
        const qrBtn = document.getElementById("start-qr-btn");
        const modal = document.getElementById("qr-modal");
        const closeBtn = document.getElementById("close-qr-modal");
        
        // ⬅️ جديد: تمرير اسم الحقل من PHP إلى JavaScript
        const inputNameJs = "{{ $inputName }}"; 
        
        // البحث عن حقل الإدخال بناءً على الاسم الديناميكي
        const searchInput = document.querySelector(`input[name='${inputNameJs}']`); 
        
        // البحث عن النموذج باستخدام حقل الإدخال
        const form = searchInput?.closest("form"); 

        let html5QrCode = null;
        let isScanning = false;

        async function stopScanning() {
            if (html5QrCode && isScanning) {
                try {
                    await html5QrCode.stop();
                    await html5QrCode.clear();
                } catch (err) {
                    console.error("❌ Error stopping scanner:", err);
                }
                isScanning = false;
            }
            modal.classList.add("hidden");
        }

        qrBtn?.addEventListener("click", async () => {
            if (typeof Html5Qrcode === "undefined") {
                console.error("❌ مكتبة Html5Qrcode مش موجودة");
                return;
            }

            modal.classList.remove("hidden");

            await new Promise(resolve => setTimeout(resolve, 500));

            if (!html5QrCode) {
                html5QrCode = new Html5Qrcode("qr-reader");
            }

            if (isScanning) return;
            isScanning = true;

            html5QrCode.start(
                { facingMode: "environment" },
                { fps: 10, qrbox: 250 },
                async (decodedText) => {
                    if (!isScanning) return;

                    let uuid = decodedText.trim();

                    // حاول تستخرج uuid من لينك لو موجود
                    try {
                        const url = new URL(uuid);
                        uuid = url.pathname.split("/").pop();
                    } catch (e) {
                        // مش لينك، تمام
                    }

                    // تأكد إنه شكل UUID صحيح
                    const uuidRegex = /^[0-9a-f]{8}-[0-9a-f]{4}-[1-5][0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i;
                    if (!uuidRegex.test(uuid)) {
                        console.warn("⚠️ الكود المقروء مش UUID:", decodedText);
                        return;
                    }

                    // ⬅️ استخدام searchInput بدلاً من input لتعيين القيمة
                    searchInput.value = uuid; 
                    console.log("✅ UUID جاهز للإرسال:", uuid);

                    await stopScanning();
                    form.submit(); // ⬅️ يبعته على route('home.users')
                },
                (error) => {
                    // مش لازم أي حاجة هنا
                }
            );
        });

        closeBtn?.addEventListener("click", async () => {
            await stopScanning();
        });
    });
</script>