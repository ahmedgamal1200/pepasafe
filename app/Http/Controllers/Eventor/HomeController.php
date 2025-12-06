<?php

namespace App\Http\Controllers\Eventor;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\DocumentTemplate;
use App\Models\Event;
use App\Models\PhoneNumber;
use App\Models\Recipient;
use Illuminate\Contracts\View\Factory;
use Illuminate\Contracts\View\View;
use Illuminate\Foundation\Application;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    // public function index(): View|Application|Factory
    // {

    //     $templateCount = 0;
    //     $recipientCount = 0;
    //     $templates = collect();

    //     $user = auth()->user();

    //     $user->load('paymentReceipts', 'subscription');

    //     $phone = PhoneNumber::query()->get();

    //     // عرض الاحداث في صفحة الهوم الخاصة بالاحداث
    //     if ($user) {
    //         $events = Event::query()
    //             ->where('user_id', $user->id)
    //             ->with(['documentTemplates', 'recipients'])
    //             ->paginate(12); // 10 عناصر لكل صفحة

    //         foreach ($events as $event) {
    //             $templateCount += $event->documentTemplates->count();
    //             $recipientCount += $event->recipients->count();
    //         }
    //     } else {
    //         $events = collect();
    //     }

    //     return view('eventors.home', compact(
    //         'user',
    //         'phone',
    //         'events',
    //         'recipientCount',
    //         'templateCount'
    //     ));
    // }

    // يجب إضافة استخدام هذا الكلاس في بداية ملف الـ Controller:
// use Illuminate\Http\Request;

// public function index(Request $request): View|Application|Factory // ⬅️ تم إضافة (Request $request) هنا
// {
//     $templateCount = 0;
//     $recipientCount = 0;
//     $templates = collect();

//     $user = auth()->user();

//     $user->load('paymentReceipts', 'subscription');

//     $phone = PhoneNumber::query()->get();

//     // 1. تحديد ترتيب الفرز المطلوب
//     // نقرأ قيمة 'sort' من الـ URL. الافتراضي هو 'desc' (الأحدث أولاً).
//     $sortOrder = $request->query('sort', 'desc');

//     // 2. التحقق من صحة القيمة وتعيين الحقل المراد الفرز به
//     $sortField = 'start_date'; // نستخدم تاريخ بدء الحدث للفرز (الأحدث/الأقدم)

//     // تأكد أن القيمة المأخوذة إما 'asc' أو 'desc' فقط
//     if (!in_array($sortOrder, ['asc', 'desc'])) {
//         $sortOrder = 'desc';
//     }


//     // عرض الاحداث في صفحة الهوم الخاصة بالاحداث
//     if ($user) {
//         $eventsQuery = Event::query()
//             ->where('user_id', $user->id)
//             ->with(['documentTemplates', 'recipients'])
//             // 3. ⬅️ تطبيق الفرز على مستوى قاعدة البيانات
//             ->orderBy($sortField, $sortOrder);

//         // 4. تطبيق الترقيم على الاستعلام المُرتب
//         $events = $eventsQuery->paginate(12); // 12 عنصر لكل صفحة (يمكنك تعديلها)

//         foreach ($events as $event) {
//             $templateCount += $event->documentTemplates->count();
//             $recipientCount += $event->recipients->count();
//         }
//     } else {
//         $events = collect();
//     }



//     return view('eventors.home', compact(
//         'user',
//         'phone',
//         'events',
//         'recipientCount',
//         'templateCount'
//     ));
// }

public function index(Request $request): View|Application|Factory
{
    
    $user = auth()->user();

    $user->load('paymentReceipts', 'subscription');

    $searchTerm = $request->query('search');

    $phone = PhoneNumber::query()->get();

    $sortOrder = $request->query('sort', 'desc');
    $sortField = 'start_date';

    if (!in_array($sortOrder, ['asc', 'desc'])) {
        $sortOrder = 'desc';
    }

    if ($user) {
        $eventsQuery = Event::query()
            ->where('user_id', $user->id)
            // ⬅️ التعديل هنا: استخدام withCount() لتحميل الأعداد كحقول
            ->withCount(['documentTemplates', 'recipients'])
            // مع إزالة with(['documentTemplates', 'recipients']) لأنه أصبح غير ضروري
            ;
        
        if ($searchTerm) {
            $eventsQuery->where('title', 'like', '%' . $searchTerm . '%');
        }
        
        $eventsQuery->orderBy($sortField, $sortOrder);

        $events = $eventsQuery->paginate(12);

        // ⬅️ التعديل هنا: حساب الإجماليات بجمع الحقول الجديدة
        $templateCount = $events->sum('document_templates_count');
        $recipientCount = $events->sum('recipients_count');

    } else {
        $events = collect();
        // تأكد من تعريفها في حالة عدم وجود مستخدم
        $templateCount = 0; 
        $recipientCount = 0;
    }


    return view('eventors.home', compact(
        'user',
        'phone',
        'events',
        'recipientCount',
        'templateCount'
    ));
}
    public function homeForGuests(Request $request): View|Application|Factory
    {
        $user = auth()->user();
        $document = collect();
        $event = collect();
        $templateCount = 0;
        $recipientCount = 0;

        if ($request->has('query')) {
            $query = $request->query('query');

            // البحث عن document بالـ UUID أو الكود
            $document = Document::query()
                ->where('unique_code', $query)
                ->orWhere('uuid', $query)
                ->first();

            // البحث عن event بالـ title
            $event = Event::query()
                ->where('title', 'like', '%'.$query.'%')
                ->first();

            // لو لقينا الحدث، نحسب عدد document_templates المرتبطة بيه
            if ($event) {
                $templateCount = DocumentTemplate::where('event_id', $event->id)->count();
                $recipientCount = Recipient::where('event_id', $event->id)->count();
            }
        }

        return view('guests.index', compact(
            'user',
            'document',
            'event',
            'templateCount',
            'recipientCount'
        ));

    }
}
