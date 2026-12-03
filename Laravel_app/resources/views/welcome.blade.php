<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ config('app.name', 'Laravel') }}</title>

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600" rel="stylesheet" />

        <!-- Styles / Scripts -->
        @vite(['resources/css/app.css', 'resources/js/app.js'])
       
    </head>
    <body class="bg-[#0a0a0a] flex p-5 min-w-screen min-h-screen">
        <div class="text-[13px] flex gap-10 min-h-full min-w-full p-12 bg-[#161615] text-[#EDEDEC] shadow-[inset_0px_0px_0px_1px_#fffaed2d] rounded-lg">
            <div class="bg-[#4c0d0f] rounded-lg w-full shadow-[inset_0px_0px_0px_1px_#fffaed2d]">
                @auth
                    <a
                        href="{{ route('filament.admin.pages.dashboard') }}"
                        class="p-10 text-[26px] text-[#EDEDEC] block"
                    >
                        <span class="p-10 text-[26px] text-[#EDEDEC] block">Go to Dashboard Admin Panel: <br> http://cap-erp-admin-dev.com</span>
                    </a>
                @else
                    <a
                        href="{{ route('filament.admin.auth.login') }}"
                        class="p-10 text-[26px] text-[#EDEDEC] block"
                    >
                        <span class="p-10 text-[26px] text-[#EDEDEC] block">Go to Login Admin Panel: <br> http://cap-erp-admin-dev.com</span>
                    </a>
                @endauth
            </div>
            <div class="bg-[#033221] rounded-lg w-full shadow-[inset_0px_0px_0px_1px_#fffaed2d]"> 
                <a
                    href="http://cap-erp-ecommerce-dev.com"
                    class="p-10 text-[26px] text-[#EDEDEC] block"
                >
                    <span class="p-10 text-[26px] text-[#EDEDEC] block">Go to Web: <br> http://cap-erp-ecommerce-dev.com</span>
                </a>
            </div>
            <div class="bg-[#0c1796] rounded-lg w-full shadow-[inset_0px_0px_0px_1px_#fffaed2d]">
                <a
                    href="http://cap-erp-ventas-dev.com"
                    class="p-10 text-[26px] text-[#EDEDEC] block"
                >
                    <span class="p-10 text-[26px] text-[#EDEDEC] block">Go to Web: <br> http://cap-erp-ventas-dev.com</span>
                </a>
            </div>
        </div>
            
        
    </body>
</html>
