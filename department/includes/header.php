<?php
// Ensure session is available for sidebar user info
if (session_status() === PHP_SESSION_NONE) {
    session_name('church_cms_session');
    session_start();
}
$_deptName  = htmlspecialchars($_SESSION['department_name'] ?? 'Department', ENT_QUOTES, 'UTF-8');
$_headName  = htmlspecialchars($_SESSION['head_name'] ?? $_SESSION['department_name'] ?? 'Head', ENT_QUOTES, 'UTF-8');
$_headEmail = htmlspecialchars($_SESSION['head_email'] ?? '', ENT_QUOTES, 'UTF-8');
$_initial   = strtoupper(substr($_SESSION['department_name'] ?? 'D', 0, 1));
$_pageTitle = isset($pageTitle) ? htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') : 'Department';
$_currentPath = $_SERVER['PHP_SELF'] ?? '';

if (!function_exists('formatCurrency')) {
    function formatCurrency($amount) {
        return 'Tsh ' . number_format((float)$amount, 0, '.', ',');
    }
}

function _deptMenuActive(string $segment): string {
    global $_currentPath;
    return str_contains($_currentPath, '/' . $segment . '/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white';
}
function _deptMenuIconActive(string $segment): string {
    global $_currentPath;
    return str_contains($_currentPath, '/' . $segment . '/') ? 'text-glory-300' : 'text-white/50 group-hover:text-glory-300';
}
?>
<!doctype html>
<html lang="en" class="h-full bg-mist-50">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= $_pageTitle ?> - <?= $_deptName ?></title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@500;600;700&family=Nunito:wght@400;500;600;700&display=swap" rel="stylesheet">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        royal: { 50:'#f1f0ff',100:'#e4e1ff',200:'#cbc3ff',300:'#a99bff',400:'#8470ff',500:'#6349f6',600:'#4f36d8',700:'#3b2aa8',800:'#2c2277',900:'#1c1847' },
                        dawn:  { 50:'#f0f7ff',100:'#ddebff',200:'#b9d8ff',300:'#83bcff',400:'#4f9cff',500:'#2878f5',600:'#1a5fd8',700:'#174bab',800:'#183f86',900:'#1a376d' },
                        glory: { 50:'#fff9e8',100:'#ffefbf',200:'#ffe18b',300:'#ffd354',400:'#ffc629',500:'#f5ad0d',600:'#d98506',700:'#b06008',800:'#904a10',900:'#763d11' },
                        mist:  { 50:'#f8f8fb',100:'#f2f2f8',200:'#e6e7f0',300:'#d4d6e4',400:'#adb2ca',500:'#8d94b3',600:'#737b9d',700:'#606884',800:'#53586f',900:'#494c5f' },
                    },
                    fontFamily: { heading: ['Cormorant Garamond','serif'], body: ['Nunito','sans-serif'] }
                }
            }
        }
    </script>
    <style>
        * { box-sizing: border-box; }
        body { font-family: 'Nunito', sans-serif; margin: 0; padding: 0; }
        h1,h2,h3,h4,h5,h6 { font-family: 'Cormorant Garamond', serif; }
        .dept-nav-sep { height: 1px; background: rgba(255,255,255,0.1); margin: 8px 12px; }
    </style>
</head>
<body class="h-full font-body text-mist-900 bg-mist-50">
<div class="min-h-full flex">

    <!-- ── Sidebar ── -->
    <aside id="dept-sidebar" class="fixed inset-y-0 left-0 z-30 w-72 bg-gradient-to-b from-royal-900 via-royal-800 to-dawn-900 transform -translate-x-full lg:translate-x-0 transition-transform duration-200 ease-in-out flex flex-col shadow-2xl shadow-royal-900/40">

        <!-- Brand -->
        <div class="flex items-center gap-3 px-5 py-6 border-b border-white/10">
            <div class="w-11 h-11 rounded-2xl bg-glory-500/90 text-royal-900 flex items-center justify-center shadow-md font-bold text-xl font-heading">
                <?= $_initial ?>
            </div>
            <div>
                <h1 class="text-white font-heading font-semibold text-2xl leading-tight"><?= $_deptName ?></h1>
                <p class="text-white/60 text-xs tracking-wide">Department Portal</p>
            </div>
        </div>

        <!-- Nav -->
        <nav class="flex-1 px-3 py-4 space-y-0.5 overflow-y-auto">

            <!-- Dashboard -->
            <a href="/Cmain/department/dashboard/index.php"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 <?= str_contains($_currentPath, '/dashboard/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0 <?= str_contains($_currentPath, '/dashboard/') ? 'text-glory-300' : 'text-white/50 group-hover:text-glory-300' ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6"/>
                </svg>
                Dashboard
            </a>

            <div class="dept-nav-sep"></div>

            <a href="/Cmain/department/members/view.php"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 <?= str_contains($_currentPath, '/members/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0 <?= _deptMenuIconActive('members') ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/>
                </svg>
                Members
            </a>

            <div class="dept-nav-sep"></div>

            <a href="/Cmain/department/leaders/view.php"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 <?= str_contains($_currentPath, '/leaders/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0 <?= _deptMenuIconActive('leaders') ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M11.48 3.499a.562.562 0 011.04 0l2.125 5.111a.563.563 0 00.475.345l5.518.442c.499.04.701.663.321.988l-4.204 3.602a.563.563 0 00-.182.557l1.285 5.385a.562.562 0 01-.84.61l-4.725-2.885a.563.563 0 00-.586 0L6.982 20.54a.562.562 0 01-.84-.61l1.285-5.386a.562.562 0 00-.182-.557l-4.204-3.602a.563.563 0 01.321-.988l5.518-.442a.563.563 0 00.475-.345L11.48 3.5z"/>
                </svg>
                Leaders
            </a>

            <div class="dept-nav-sep"></div>

            <a href="/Cmain/department/finance/view.php"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 <?= str_contains($_currentPath, '/finance/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0 <?= _deptMenuIconActive('finance') ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Finance
            </a>

            <div class="dept-nav-sep"></div>

            <a href="/Cmain/department/reports/view.php"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 <?= str_contains($_currentPath, '/reports/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0 <?= _deptMenuIconActive('reports') ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M9 17v-2m3 2v-4m3 4v-6m2 10H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"/>
                </svg>
                Reports
            </a>

            <div class="dept-nav-sep"></div>

            <a href="/Cmain/department/contributions/view.php"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 <?= str_contains($_currentPath, '/contributions/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0 <?= _deptMenuIconActive('contributions') ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0115.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 013 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9m18-10.5v.75c0 .414.336.75.75.75h.75m-1.5-1.5h.375c.621 0 1.125.504 1.125 1.125v9.75c0 .621-.504 1.125-1.125 1.125h-.375m1.5-1.5H21a.75.75 0 00-.75.75v.75m0 0H3.75m0 0h-.375a1.125 1.125 0 01-1.125-1.125V15m1.5 1.5v-.75A.75.75 0 003 15h-.75"/>
                </svg>
                Contributions
            </a>

            <div class="dept-nav-sep"></div>

            <a href="/Cmain/department/assets/view.php"
               class="group flex items-center gap-3 px-3 py-2.5 rounded-xl text-sm font-semibold transition-all duration-150 <?= str_contains($_currentPath, '/assets/') ? 'bg-white/20 text-white shadow-md shadow-black/20' : 'text-white/80 hover:bg-white/10 hover:text-white' ?>">
                <svg class="w-5 h-5 flex-shrink-0 <?= _deptMenuIconActive('assets') ?>" fill="none" stroke="currentColor" stroke-width="1.5" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M20.25 7.5l-.625 10.632a2.25 2.25 0 01-2.247 2.118H6.622a2.25 2.25 0 01-2.247-2.118L3.75 7.5M10 11.25h4M3.375 7.5h17.25c.621 0 1.125-.504 1.125-1.125v-1.5c0-.621-.504-1.125-1.125-1.125H3.375c-.621 0-1.125.504-1.125 1.125v1.5c0 .621.504 1.125 1.125 1.125z"/>
                </svg>
                Assets
            </a>

        </nav>

        <!-- User block + logout -->
        <div class="px-4 py-4 border-t border-white/10">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-full bg-glory-400 text-royal-900 flex items-center justify-center font-bold text-sm">
                    <?= $_initial ?>
                </div>
                <div class="flex-1 min-w-0">
                    <p class="text-white text-sm font-semibold truncate"><?= $_headName ?></p>
                    <p class="text-white/55 text-xs truncate">Department Head</p>
                </div>
            </div>
            <a href="/Cmain/department/auth/logout.php"
               class="mt-3 w-full flex items-center justify-center gap-2 px-3 py-2 rounded-xl text-sm text-white/80 hover:bg-white/10 hover:text-white transition-colors">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1"/>
                </svg>
                Sign out
            </a>
        </div>
    </aside>

    <!-- Sidebar overlay (mobile) -->
    <div id="dept-sidebar-overlay" class="fixed inset-0 bg-gray-900/50 z-20 hidden lg:hidden" onclick="document.getElementById('dept-sidebar').classList.add('-translate-x-full');this.classList.add('hidden')"></div>

    <!-- ── Main content area ── -->
    <div class="flex-1 lg:ml-72 flex flex-col min-h-screen">

        <!-- Top bar -->
        <header class="sticky top-0 z-10 bg-white/90 backdrop-blur border-b border-mist-200 px-4 sm:px-6 lg:px-8">
            <div class="flex items-center justify-between h-16">
                <!-- Mobile menu toggle -->
                <button onclick="document.getElementById('dept-sidebar').classList.toggle('-translate-x-full');document.getElementById('dept-sidebar-overlay').classList.toggle('hidden')"
                    class="lg:hidden p-2 rounded-lg text-mist-600 hover:bg-mist-100 hover:text-mist-800 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 6h16M4 12h16M4 18h16"/>
                    </svg>
                </button>
                <h2 class="text-xl font-heading font-semibold text-royal-800 hidden sm:block"><?= $_pageTitle ?></h2>
                <div class="flex items-center gap-3">
                    <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-xl bg-gradient-to-r from-royal-50 to-dawn-50 border border-royal-100">
                        <span class="w-2 h-2 rounded-full bg-glory-500"></span>
                        <span class="text-sm text-royal-800 font-semibold"><?= date('D, d M Y') ?></span>
                    </div>
                    <div class="w-8 h-8 rounded-full bg-royal-100 text-royal-700 flex items-center justify-center font-semibold text-sm">
                        <?= $_initial ?>
                    </div>
                </div>
            </div>
        </header>

        <!-- Page content -->
        <main class="flex-1 p-4 sm:p-6 lg:p-8 relative overflow-hidden">
            <div class="pointer-events-none absolute -top-40 -right-40 w-96 h-96 rounded-full bg-gradient-to-br from-dawn-200/50 to-royal-300/40 blur-3xl"></div>
            <div class="pointer-events-none absolute -bottom-40 -left-40 w-96 h-96 rounded-full bg-gradient-to-br from-glory-200/40 to-royal-200/40 blur-3xl"></div>
            <div class="relative z-10">
