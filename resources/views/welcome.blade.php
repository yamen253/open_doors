<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <title>مرحبا بك</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">


    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.rtl.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css">

    <link href="https://fonts.googleapis.com/css2?family=Tajawal:wght@400;700&display=swap" rel="stylesheet">

    <style>
        body {
            font-family: 'Tajawal', sans-serif;
            background: linear-gradient(to right, #0d6efd, #0a58ca);
            color: white;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .card {
            background-color: white;
            color: #333;
            border-radius: 12px;
            padding: 30px;
            max-width: 500px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
        }
        .btn-primary {
            background-color: #0d6efd;
            border: none;
        }
    </style>
</head>
<body>

<div class="card text-center">
    <h2 class="mb-3"><i class="bi bi-building"></i> نظام إدارة السكن </h2>
    <p class="mb-4">مرحبًا بك في النظام الإلكتروني لإدارة السكن . يمكنك تسجيل الدخول كأدمن لمراجعة الطلبات والمستخدمين.</p>
    <a href="{{ route('admin.login') }}" class="btn btn-primary w-100">
        <i class="bi bi-box-arrow-in-right"></i> تسجيل دخول الأدمن
    </a>
</div>

</body>
</html>
