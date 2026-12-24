<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\ApartmentController;
use App\Http\Controllers\BookingController;
use App\Http\Controllers\RatingController;
use App\Http\Controllers\FavoriteController;
use App\Http\Controllers\MessageController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\WalletController;
use Illuminate\Http\Request;
//مسار تسجيل حساب جديد
Route::post('register', [AuthController::class, 'register']);
// مسار تسجيل الدخول لمستخدم اتم انشاء حسابه ووافق الادمن عليه
Route::post('login', [AuthController::class, 'login']);


Route::middleware('auth:sanctum')->group(function () {
    // مسار تسجيل خروج للمستخدم
    Route::post('logout', [AuthController::class, 'logout']);


    // مسار اضافة شقة جديدة للمالك
    Route::post('apartments', [ApartmentController::class, 'store']);
    // مسار عرض الشقق لاي مستخدم سواء كان مالك او مستاجر مع امكانية الفلترة
    Route::get('apartments', [ApartmentController::class, 'index']);
    // مسار عرض معلومات شقة معينة
    Route::get('apartments/{apartment}', [ApartmentController::class, 'show']);
    // مسار تعديل معلومات الشقة للمالك الذي اضافها بالفعل
     Route::put('apartments/{apartment}', [ApartmentController::class, 'modify']);
    //  مسار حذف شقة قد اضافها المالك من قبل
    Route::delete('apartments/{apartment}', [ApartmentController::class, 'destroy']);



    // مسار طلب حجز جديد للمستاجر فقظ
    Route::post('bookings', [BookingController::class, 'store']);
    // مسار عرض سجل الحجوزات الحالية والسابقة والملغية للمستاجر فقط
    Route::get('bookings/history', [BookingController::class, 'history']);
    // مسار الغاء حجز قد طلبه المستاجر من قبل وهو للمستاجر فقط
    Route::put('bookings/{booking}/cancel', [BookingController::class, 'cancel']);
// مسار التعديل على تاريخ حجز قد طلبه المستاجر من قبل
    Route::put('bookings/{booking}/modify', [BookingController::class, 'modify']);
 //  مسار رفض طلب الحجز من قبل المالك فقط
    Route::post('/bookings/{booking}/reject', [BookingController::class, 'ownerReject']);
// مسار موافقة المالك على طلب المستاجر لحجز جديد او لطلب التعديل على تاريخ الحجز
    Route::post('/bookings/{booking}/approve', [BookingController::class, 'ownerApprove']);

// مسار سجل حجوزات المالك يعني المالك شو صار عندو حجوزات يعرض الحالية فقط
    Route::get('/my-rentals', [BookingController::class, 'ownerBookingsHistory']);//+

});


Route::middleware(['auth:sanctum'])->group(function () {
    // مسار عرض قائمة المفضلة
     Route::get('favorites', [FavoriteController::class, 'index']);
    //  مسار اضافة شقة الى المفضلة
     Route::post('favorites/apartments/{apartment}', [FavoriteController::class, 'store']);
    //  مسار حذف شقة من المفضلة
     Route::delete('favorites/apartments/{apartment}', [FavoriteController::class, 'destroy']);

     //مسار طلب شحن المحفظة بقيمة معينة من الادمن
      Route::post('wallet', [WalletController::class, 'requestTopup']);
    //   مسار عرض الرصيد الحالي في المحفظة
       Route::get('getwallet', [WalletController::class, 'getMyWallet']);

//اضافة تقييم لشقة معينة بعد ما انتهت مدة حجزها بالفعل وهو للمستاجرين فقط
     Route::post('apartments/{apartment}/ratings', [RatingController::class, 'store']);


// عرض قائمة المحادثات مع عرض اخر رسالة من كل مجادثة متل لما تفتح الواتساب
    Route::get('/messages', [MessageController::class, 'index']);

    //عرض الرسائل الغير المقروءة لازم تستخدمو فوق ايقونة اشعارات الرسائل
    Route::get('/messages/unread-count', [MessageController::class, 'unreadCount']);

    // عرض المحادثة مع شخص اخر
    Route::get('/messages/{otherUserId}', [MessageController::class, 'show']);

    // ارسال رسالة جديدة الى شخص اخر بشرط المستاجر يرسل للمالك او المالك يرسل للمستاجر غير هيك مافي
    Route::post('/messages', [MessageController::class, 'store']);

    //   حذف رسالة محددة من قبل المرسل فقط
    Route::delete('/messages/single/{id}', [MessageController::class, 'destroy']);

    // حذف محادثة كاملة مع شخص اخر
    Route::delete('/messages/conversation/{otherUserId}', [MessageController::class, 'deleteConversation']);

});



Route::middleware('auth:sanctum')->group(function () {

    Route::prefix('profile')->group(function () {

        // عرض معلومات البروفايل لمستخدم ما سواء مستاجر او مالك
        Route::get('/me', [ProfileController::class, 'me']);

        //تحديث معلومات البروفايل لمستخدم ما هاد المسار اذا ما شتغل تمام معك تركو مالنا ملزمين بهيك شي
        Route::put('/update', [ProfileController::class, 'updateProfile']);

        // عرض نشاط المستخدم يعني اذا كان مالك يعرض شققه و اذا كان مستاجر يعرض حجوزاته
        Route::get('/activities', [ProfileController::class, 'myActivities']);

    });

});

// هون الاشعارات تشمل كل شي بخص الرسائل وكلشي بخص الحجوزات
Route::middleware('auth:sanctum')->group(function () {
    // عرض جميع الاشعارات لايا مستخدم سواء كان مستاجر او مالك
    Route::get('/notifications', [NotificationController::class, 'index']);
    // عرض عدد الاشعارات غير المقروءة لازم تستخدمو فوق ايقونة الاشعارات
    Route::get('/notifications/unread-count', [NotificationController::class, 'unreadCount']);
    // جعل اشعار معين مقروء ما بعرف اذا ممكن يفيدك بس عملتو
   Route::post('/notifications/{id}/read', [NotificationController::class, 'markAsRead']);
//    جعل جميع الاشعارات مقروءة
    Route::post('/notifications/read-all', [NotificationController::class, 'markAllAsRead']);
    // حذف اشعار معين
    Route::delete('/notifications/{id}', [NotificationController::class, 'destroy']);
});

// هاد المسار كان منشان جرب دخل قيمة وهمية لل fcm token
// ما بعرف اذا ممكن يفيدك لازم جهاز الموبايل يولد هاد التوكن
Route::middleware('auth:sanctum')->post('/update-fcm-token', function (Request $request) {
    $request->validate(['fcm_token' => 'required|string']);

    $request->user()->update([
        'fcm_token' => $request->fcm_token
    ]);

    return response()->json(['message' => 'تم تحديث رمز الجهاز بنجاح']);
});
