<!DOCTYPE html>
<html lang="en" class="h-full bg-[#faf8f5]">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Log in to Ajath Workspace')</title>
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('images/logo.png') }}?v=20261230">
    <link rel="shortcut icon" href="{{ asset('favicon.ico') }}?v=20261230">
    <script src="https://cdn.tailwindcss.com"></script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.17.5/dist/cdn.min.js"></script>
    <script type="module" src="/js/firebase-init.js?v=20261124_1"></script>
    <style>
        [x-cloak] { display: none !important; }
        body {
            background-color: #faf8f5;
            color: #1d1c1b;
            font-family: -apple-system, system-ui, BlinkMacSystemFont, Aptos, Roboto, "Segoe UI", Helvetica, Arial, sans-serif;
            font-size: 18px;
            -webkit-font-smoothing: antialiased;
        }
        .text-xs { font-size: 14px !important; }
        .text-sm { font-size: 16px !important; }
        .text-base { font-size: 18px !important; }
        .text-\[11px\] { font-size: 13px !important; }
        .text-\[12px\] { font-size: 14px !important; }
        .text-\[12\.5px\] { font-size: 14.5px !important; }
        .text-\[13px\] { font-size: 15px !important; }
        .text-\[13\.5px\] { font-size: 15.5px !important; }
        .text-\[14px\] { font-size: 16px !important; }
        .text-\[15px\] { font-size: 17px !important; }
        .text-\[16px\] { font-size: 18px !important; }
        .text-\[17px\] { font-size: 19px !important; }
        .text-\[18px\] { font-size: 20px !important; }
    </style>
</head>
<body class="min-h-screen flex flex-col items-center justify-center p-4">
    <div class="w-full max-w-[356px] flex flex-col items-center">
        {{-- Top Ajath Short Icon --}}
        <div class="mb-3">
            <img src="{{ asset('images/logo.png') }}?v=20261230" alt="Ajath" class="w-[56px] h-[56px] object-contain">
        </div>

        @if(session('success'))
        <div class="w-full mb-3 bg-[#eef8f1] border border-[#bfe3c8] text-[#1f883d] text-[12.5px] font-semibold px-4 py-2.5 rounded-[8px] text-center">
            {{ session('success') }}
        </div>
        @endif

        @if(session('error'))
        <div class="w-full mb-3 bg-[#fef2f2] border border-[#fecaca] text-[#dc2626] text-[12.5px] font-semibold px-4 py-2.5 rounded-[8px] text-center">
            {{ session('error') }}
        </div>
        @endif

        @yield('content')
    </div>
</body>
</html>
