<!DOCTYPE html>
<html lang="en" class="h-full bg-slate-50">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'MetaERP - Enterprise' }}</title>

    <!-- Tailwind CSS CDN -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        primary: {
                            50: '#eff6ff',
                            100: '#dbeafe',
                            500: '#3b82f6',
                            600: '#2563eb',
                            700: '#1d4ed8',
                            900: '#1e3a8a',
                        },
                        secondary: {
                            500: '#64748b',
                            600: '#475569',
                            700: '#334155',
                            800: '#1e293b',
                            900: '#0f172a',
                        }
                    }
                }
            }
        }
    </script>

    <!-- Alpine.js -->
    <script defer src="https://unpkg.com/alpinejs@3.x.x/dist/cdn.min.js"></script>

    <!-- Flatpickr Datepicker -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/flatpickr/dist/flatpickr.min.css">
    <script src="https://cdn.jsdelivr.net/npm/flatpickr"></script>

    <!-- Inter Font & Icons -->
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap">
    <link rel="stylesheet" href="https://fonts.googleapis.com/icon?family=Material+Icons|Material+Icons+Outlined">

    <style>
        body { font-family: 'Inter', sans-serif; }
        [x-cloak] { display: none !important; }
        .custom-scrollbar::-webkit-scrollbar { width: 5px; height: 5px; }
        .custom-scrollbar::-webkit-scrollbar-track { background: transparent; }
        .custom-scrollbar::-webkit-scrollbar-thumb { background: rgba(148, 163, 184, 0.25); border-radius: 4px; }
        .custom-scrollbar::-webkit-scrollbar-thumb:hover { background: rgba(148, 163, 184, 0.45); }

        /* Flatpickr Custom Styling */
        .flatpickr-calendar {
            font-family: 'Inter', sans-serif !important;
            border-radius: 0.75rem !important;
            box-shadow: 0 10px 25px -5px rgba(0, 0, 0, 0.15), 0 8px 10px -6px rgba(0, 0, 0, 0.1) !important;
            border: 1px solid #e2e8f0 !important;
            z-index: 99999 !important;
        }
        .flatpickr-day.selected, .flatpickr-day.startRange, .flatpickr-day.endRange {
            background: #7c3aed !important;
            border-color: #7c3aed !important;
        }
        .flatpickr-day:hover {
            background: #f3e8ff !important;
        }

        /* FUSE Splash Screen (Matching FuseSplashScreen in React) */
        body #fuse-splash-screen {
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background-color: #111827;
            color: #F9FAFB;
            z-index: 999999;
            opacity: 1;
            visibility: visible;
            transition: opacity 400ms cubic-bezier(0.4, 0, 0.2, 1);
        }

        body #fuse-splash-screen.fade-out {
            opacity: 0;
            pointer-events: none;
        }

        body #fuse-splash-screen img {
            width: 128px;
            max-width: 128px;
        }

        body #fuse-splash-screen #spinner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-top: 36px;
            width: 56px;
        }

        /* FUSE Loading Spinner (Matching FuseLoading in React) */
        .fuse-spinner, #spinner {
            display: flex;
            align-items: center;
            justify-content: space-between;
            width: 56px;
        }

        .fuse-spinner > div, #spinner > div {
            width: 12px;
            height: 12px;
            background-color: #1E96F7;
            border-radius: 100%;
            display: inline-block;
            -webkit-animation: fuse-bouncedelay 1s infinite ease-in-out both;
            animation: fuse-bouncedelay 1s infinite ease-in-out both;
        }

        .fuse-spinner .bounce1, #spinner .bounce1 {
            -webkit-animation-delay: -0.32s;
            animation-delay: -0.32s;
        }

        .fuse-spinner .bounce2, #spinner .bounce2 {
            -webkit-animation-delay: -0.16s;
            animation-delay: -0.16s;
        }

        @-webkit-keyframes fuse-bouncedelay {
            0%, 80%, 100% {
                -webkit-transform: scale(0);
            }
            40% {
                -webkit-transform: scale(1.0);
            }
        }

        @keyframes fuse-bouncedelay {
            0%, 80%, 100% {
                -webkit-transform: scale(0);
                transform: scale(0);
            }
            40% {
                -webkit-transform: scale(1.0);
                transform: scale(1.0);
            }
        }

        /* Global Print Rules: Fixes single-page viewport clipping across all browsers */
        @media print {
            *, *::before, *::after {
                -webkit-print-color-adjust: exact !important;
                print-color-adjust: exact !important;
                color-adjust: exact !important;
            }

            html, body {
                height: auto !important;
                min-height: 100% !important;
                overflow: visible !important;
                background-color: #ffffff !important;
            }

            body {
                display: block !important;
                position: static !important;
            }

            /* Hide app chrome: sidebar, topbar, footer, loaders, mobile drawers */
            aside,
            header,
            footer,
            .hidden.lg\:block.shrink-0,
            #fuse-splash-screen,
            #global-page-loader,
            div[x-show="sidebarMobileOpen"],
            .no-print,
            [data-no-print] {
                display: none !important;
            }

            /* Unconstrain main layout wrappers for multi-page document pagination */
            .flex-1.flex.flex-col.min-w-0.h-full.overflow-hidden {
                height: auto !important;
                overflow: visible !important;
                display: block !important;
                width: 100% !important;
                max-width: 100% !important;
                position: static !important;
                margin: 0 !important;
                padding: 0 !important;
            }

            main {
                height: auto !important;
                overflow: visible !important;
                display: block !important;
                position: static !important;
                padding: 0 !important;
                margin: 0 !important;
                background: transparent !important;
            }
        }
    </style>
</head>
<body class="h-full flex overflow-hidden text-slate-800 bg-slate-50"
      x-data="{
          sidebarMobileOpen: false,
          sidebarCollapsed: JSON.parse(localStorage.getItem('metaerp_sidebar_collapsed') || 'false'),
          sidebarHovered: false,
          toggleCollapsed() {
              this.sidebarCollapsed = !this.sidebarCollapsed;
              this.sidebarHovered = false;
              localStorage.setItem('metaerp_sidebar_collapsed', JSON.stringify(this.sidebarCollapsed));
          },
          get isExpanded() {
              return !this.sidebarCollapsed || this.sidebarHovered;
          }
      }">

    <!-- FUSE Splash Screen (Matching FuseSplashScreen in React - Image Screenshot) -->
    <div id="fuse-splash-screen">
        <div class="logo">
            <img width="128" src="{{ asset('assets/images/logo/meta-new.png') }}" alt="Metaenterprises Logo">
        </div>
        <div id="spinner">
            <div class="bounce1"></div>
            <div class="bounce2"></div>
            <div class="bounce3"></div>
        </div>
    </div>

    <!-- Mobile Sidebar Backdrop -->
    <div x-show="sidebarMobileOpen" x-cloak class="fixed inset-0 z-40 bg-slate-900/60 backdrop-blur-xs lg:hidden" @click="sidebarMobileOpen = false"></div>

    <!-- Main Sidebar (Fuse Style with Modern Collapsible Icon Rail & Hover Expansion) -->
    <aside
        @mouseenter="if(sidebarCollapsed) sidebarHovered = true"
        @mouseleave="if(sidebarCollapsed) sidebarHovered = false"
        :class="[
            sidebarMobileOpen ? 'translate-x-0' : '-translate-x-full lg:translate-x-0',
            isExpanded ? 'w-64' : 'w-[72px]'
        ]"
        class="fixed inset-y-0 left-0 z-50 bg-[#0e1726] text-slate-300 transition-all duration-300 ease-in-out flex flex-col shadow-2xl select-none"
    >
        
        <!-- Brand Header: Logo + ERP Badge + Hamburger Toggle -->
        <div class="h-14 flex items-center border-b border-slate-800/80 bg-[#0a101d]/50 shrink-0 transition-all duration-300"
             :class="isExpanded ? 'justify-between px-4' : 'justify-center px-2'">
            <div class="flex items-center gap-2.5 overflow-hidden" x-show="isExpanded" x-transition.opacity>
                <img src="{{ asset('assets/images/logo/meta-new-32.png') }}" alt="ME" class="w-7 h-7 object-contain shrink-0" onerror="this.onerror=null; this.src='/assets/images/logo/meta-new.png'">
                <div class="px-2 py-0.5 rounded bg-[#0a101d] border border-slate-800 text-[#38bdf8] text-[11px] font-bold tracking-wider shrink-0">
                    ERP
                </div>
            </div>
            <button type="button"
                    @click="sidebarMobileOpen ? sidebarMobileOpen = false : toggleCollapsed()"
                    class="text-slate-400 hover:text-white p-1.5 rounded-lg hover:bg-slate-800/60 transition-colors focus:outline-none shrink-0"
                    :title="sidebarCollapsed ? 'Expand sidebar' : 'Collapse to icons'">
                <span class="material-icons-outlined text-lg">menu</span>
            </button>
        </div>

        <!-- Current User Profile in Sidebar -->
        <div class="py-5 px-3 text-center border-b border-slate-800/60 shrink-0 transition-all">
            <div class="font-normal text-slate-400/90 select-none tracking-tight transition-all duration-200"
                 :class="isExpanded ? 'text-4xl sm:text-5xl mb-2.5' : 'text-2xl mb-0'">
                {{ strtoupper(substr(Auth::user()->displayName ?? Auth::user()->name ?? 'R', 0, 1)) }}
            </div>
            <div x-show="isExpanded" x-transition.opacity class="overflow-hidden">
                <div class="font-bold text-sm text-white tracking-wide truncate">
                    {{ Auth::user()->displayName ?? Auth::user()->name ?? 'Root' }}
                </div>
                <div class="text-[12px] text-slate-400 font-normal mt-0.5 truncate">
                    {{ Auth::user()->email ?? Auth::user()->username ?? 'root@root.com' }}
                </div>
            </div>
        </div>

        <!-- Navigation Menu -->
        <nav class="flex-1 overflow-y-auto px-2 py-3 space-y-1 custom-scrollbar text-sm font-medium">
            <!-- Home -->
            <a href="{{ route('home') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('home') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Home">
                <span class="material-icons-outlined text-lg shrink-0">home</span>
                <span class="truncate" x-show="isExpanded" x-transition.opacity>Home</span>
            </a>

            <!-- Dashboard -->
            <a href="{{ route('dashboards.analytics') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('dashboards.analytics') || request()->routeIs('dashboard') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Dashboard">
                <span class="material-icons-outlined text-lg shrink-0">speed</span>
                <span class="truncate" x-show="isExpanded" x-transition.opacity>Dashboard</span>
            </a>

            <!-- Power BI Dashboard v2 -->
            {{-- <a href="{{ route('dashboards.v2') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('dashboards.v2') ? 'bg-indigo-600 text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Power BI Dashboard v2">
                <span class="material-icons-outlined text-lg shrink-0 text-indigo-400">insights</span>
                <div class="flex items-center justify-between flex-1 min-w-0" x-show="isExpanded" x-transition.opacity>
                    <span class="truncate">Dashboard v2</span>
                    <span class="text-[9px] font-extrabold px-1.5 py-0.5 rounded bg-indigo-500/20 text-indigo-300 uppercase tracking-wider">BI</span>
                </div>
            </a> --}}

            <!-- Users -->
            @hasPermission('USERS')
            <a href="{{ route('users.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('users.*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Users">
                <span class="material-icons-outlined text-lg shrink-0">people_outline</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Users</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Manage users</div>
                </div>
            </a>
            @endhasPermission

            <!-- Products -->
            @hasPermission('PRODUCT')
            <a href="{{ route('products.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('products.*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Products">
                <span class="material-icons-outlined text-lg shrink-0">inventory_2</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Products</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">All products</div>
                </div>
            </a>
            @endhasPermission

            <!-- Meta Group (Companies) -->
            @hasPermission('COMPANY')
            <a href="{{ route('companies.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('companies.*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Meta Group">
                <span class="material-icons-outlined text-lg shrink-0">apartment</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Meta Group</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Meta Group of companies</div>
                </div>
            </a>
            @endhasPermission

            <!-- Contacts -->
            @hasPermission('CONTACT')
            <a href="{{ route('contacts.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('contacts.*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Contacts">
                <span class="material-icons-outlined text-lg shrink-0">groups</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Contacts</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Add, find, edit contacts</div>
                </div>
            </a>
            @endhasPermission

            <!-- Offers -->
            @hasPermission('OFFER')
            <a href="{{ route('offers.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('offers.*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Offers">
                <span class="material-icons-outlined text-lg shrink-0">request_quote</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Offers</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Purchase and sales offers</div>
                </div>
            </a>
            @endhasPermission

            <!-- Find Contracts -->
            @hasPermission('CONTRACT')
            <a href="{{ route('contracts.search') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('contracts.search') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Find Contracts">
                <span class="material-icons-outlined text-lg shrink-0">find_in_page</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Find Contracts</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Search contracts by date, status</div>
                </div>
            </a>

            <!-- Contracts -->
            <a href="{{ route('contracts.board', ['boardId' => 2]) }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('contracts.board') || request()->routeIs('contracts.index') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Contracts">
                <span class="material-icons-outlined text-lg shrink-0">newspaper</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Contracts</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Purchase and sales contracts</div>
                </div>
            </a>
            @endhasPermission

            <!-- Detached Notes -->
            @hasPermission(['DETACHED_NOTES', 'CONTRACT'])
            <a href="{{ route('detached-notes.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('detached-notes.*') || request()->is('detached-notes*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Detached Notes">
                <span class="material-icons-outlined text-lg shrink-0">description</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Detached Notes</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Detached Notes</div>
                </div>
            </a>
            @endhasPermission

            <!-- Access Control -->
            @hasPermission('ACCESS_CONTROL')
            <a href="{{ route('accessgroups.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('accessgroups.*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Access Control">
                <span class="material-icons-outlined text-lg shrink-0">fingerprint</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Access Control</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Manage access control of users</div>
                </div>
            </a>
            @endhasPermission

            <!-- Templates -->
            @hasPermission('TEMPLATE')
            <a href="{{ route('templates.index') }}"
               class="flex items-center rounded-xl transition-all {{ request()->routeIs('templates.*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
               :class="isExpanded ? 'gap-3 px-3 py-2 justify-start' : 'p-2.5 justify-center'"
               title="Templates">
                <span class="material-icons-outlined text-lg shrink-0">badge</span>
                <div class="min-w-0" x-show="isExpanded" x-transition.opacity>
                    <div class="truncate text-sm leading-tight">Templates</div>
                    <div class="text-[11px] text-slate-400 leading-tight mt-0.5">Manage templates</div>
                </div>
            </a>
            @endhasPermission

            <!-- Settings (Collapsible Submenu Matching Screenshots) -->
            @hasPermission('SYSTEM_SETTINGS')
            <div x-data="{ open: {{ request()->routeIs('settings.*') || request()->is('settings*') || request()->is('countries*') || request()->is('company-types*') || request()->is('credit-debit-types*') || request()->is('currencies*') || request()->is('departments*') || request()->is('packTypes*') || request()->is('paymentTypes*') || request()->is('paymentTermsTypes*') ? 'true' : 'false' }} }">
                <button @click="if(!isExpanded) { toggleCollapsed(); open = true; } else { open = !open; }"
                        type="button"
                        class="w-full flex items-center rounded-xl transition-all cursor-pointer {{ request()->routeIs('settings.*') || request()->is('countries*') || request()->is('company-types*') ? 'text-white' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}"
                        :class="isExpanded ? 'justify-between px-3 py-2' : 'justify-center p-2.5'"
                        title="Settings">
                    <div class="flex items-center gap-3 min-w-0">
                        <span class="material-icons-outlined text-lg shrink-0">settings</span>
                        <div class="min-w-0 text-left" x-show="isExpanded" x-transition.opacity>
                            <div class="truncate text-xs font-bold uppercase tracking-wider text-slate-300">SETTINGS</div>
                            <div class="text-[11px] text-slate-400 leading-tight mt-0.5">System settings</div>
                        </div>
                    </div>
                    <span class="material-icons text-sm text-slate-400 transition-transform duration-200"
                          x-show="isExpanded"
                          :class="open ? 'rotate-180' : ''">keyboard_arrow_down</span>
                </button>

                <!-- Submenu Items -->
                <div x-show="open && isExpanded" x-transition class="mt-1 space-y-0.5 pl-2">
                    <!-- 1. Countries -->
                    <a href="{{ route('settings.countries') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.countries*') || request()->is('countries*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">public</span>
                        <span class="text-xs truncate">Countries</span>
                    </a>

                    <!-- 2. Company type -->
                    <a href="{{ route('settings.companyTypes') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.companyTypes*') || request()->is('company-types*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">apartment</span>
                        <span class="text-xs truncate">Company type</span>
                    </a>

                    <!-- 3. Credit/Debit Type -->
                    <a href="{{ route('settings.creditDebitTypes') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.creditDebitTypes*') || request()->is('credit-debit-types*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">receipt_long</span>
                        <span class="text-xs truncate">Credit/Debit Type</span>
                    </a>

                    <!-- 4. Currencies -->
                    <a href="{{ route('settings.currencies') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.currencies*') || request()->is('currencies*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">monetization_on</span>
                        <span class="text-xs truncate">Currencies</span>
                    </a>

                    <!-- 5. Departments -->
                    <a href="{{ route('settings.departments') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.departments*') || request()->is('departments*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">account_balance</span>
                        <span class="text-xs truncate">Departments</span>
                    </a>

                    <!-- 6. Pack Type -->
                    <a href="{{ route('settings.packTypes') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.packTypes*') || request()->is('packTypes*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">inventory_2</span>
                        <span class="text-xs truncate">Pack Type</span>
                    </a>

                    <!-- 7. Payment Type -->
                    <a href="{{ route('settings.paymentTypes') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.paymentTypes*') || request()->is('paymentTypes*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">payment</span>
                        <span class="text-xs truncate">Payment Type</span>
                    </a>

                    <!-- 8. Payment Terms Type -->
                    <a href="{{ route('settings.paymentTerms') }}" class="flex items-center gap-3 px-3 py-2 rounded-xl transition-all {{ request()->routeIs('settings.paymentTerms*') || request()->is('paymentTermsTypes*') ? 'bg-[#1e293b] text-white shadow-xs font-semibold' : 'text-slate-400 hover:text-white hover:bg-slate-800/50' }}">
                        <span class="material-icons-outlined text-lg shrink-0">price_check</span>
                        <span class="text-xs truncate">Payment Terms Type</span>
                    </a>
                </div>
            </div>
            @endhasPermission
        </nav>
    </aside>

    <!-- Desktop Spacer Div (reserves layout space for sidebar) -->
    <div class="hidden lg:block shrink-0 transition-all duration-300 ease-in-out"
         :class="sidebarCollapsed ? 'w-[72px]' : 'w-64'">
    </div>

    <!-- Main Content Area -->
    <div class="flex-1 flex flex-col min-w-0 h-full overflow-hidden">
        <!-- Topbar: Amber Star on Left, Fullscreen + Search + Root (u) on Right (Matching Screenshot Exactly) -->
        <header class="relative h-16 bg-white border-b border-slate-200/80 px-6 sm:px-8 flex items-center justify-between shrink-0 shadow-xs z-30 select-none"
                x-data="headerSearch()">
            <!-- Left Side: Mobile Hamburger Menu & Favorite Amber Star -->
            <div class="flex items-center gap-3">
                <!-- Mobile Menu Button -->
                <button type="button" @click="sidebarMobileOpen = !sidebarMobileOpen" class="p-1.5 text-slate-600 rounded-lg hover:bg-slate-100 lg:hidden">
                    <span class="material-icons-outlined text-xl leading-none">menu</span>
                </button>
                <!-- Desktop Sidebar Toggle Button (visible only when collapsed) -->
                <button type="button"
                        x-show="sidebarCollapsed"
                        x-cloak
                        @click="toggleCollapsed()"
                        class="hidden lg:flex items-center justify-center p-1.5 text-slate-600 hover:text-slate-900 rounded-lg hover:bg-slate-100 transition-colors"
                        title="Expand Sidebar">
                    <span class="material-icons-outlined text-xl leading-none">menu</span>
                </button>
                <!-- Navigation Shortcuts: Pinned Icons + Amber Star Button + Popover -->
                <div class="relative flex items-center gap-1" x-data="headerShortcuts()" @click.away="closeMenu()">
                    <!-- Pinned Shortcut Icons (Left of Star, matching FuseShortcuts) -->
                    <template x-for="item in shortcutItems" :key="'pinned-' + item.id">
                        <a :href="item.url"
                           :title="item.title"
                           class="w-9 h-9 rounded-full flex items-center justify-center text-slate-600 hover:text-slate-900 hover:bg-slate-100 transition-colors">
                            <span class="material-icons-outlined text-[20px] leading-none" x-text="item.icon"></span>
                        </a>
                    </template>

                    <!-- Amber Star Favorite Icon -->
                    <button type="button"
                            @click="toggleMenu()"
                            class="w-9 h-9 rounded-full flex items-center justify-center text-amber-500 hover:text-amber-600 hover:bg-amber-50/60 focus:outline-none transition-all active:scale-95 cursor-pointer"
                            title="Click to add/remove shortcut">
                        <svg class="w-5 h-5 fill-current text-amber-500" viewBox="0 0 24 24">
                            <path d="M12 17.27L18.18 21l-1.64-7.03L22 9.24l-7.19-.61L12 2 9.19 8.63 2 9.24l5.46 4.73L5.82 21z"/>
                        </svg>
                    </button>

                    <!-- Shortcuts Popover Menu -->
                    <div x-show="menuOpen"
                         x-cloak
                         x-transition:enter="transition ease-out duration-150"
                         x-transition:enter-start="opacity-0 scale-95"
                         x-transition:enter-end="opacity-100 scale-100"
                         x-transition:leave="transition ease-in duration-100"
                         x-transition:leave-start="opacity-100 scale-100"
                         x-transition:leave-end="opacity-0 scale-95"
                         class="absolute left-0 top-11 w-[272px] bg-white rounded-md shadow-xl border border-slate-200/80 z-50 overflow-hidden">
                        <div class="px-4 py-3 border-b border-slate-100">
                            <input type="text"
                                   x-ref="shortcutSearchInput"
                                   x-model.debounce.250ms="searchText"
                                   @keydown.escape="closeMenu()"
                                   placeholder="Search for an app or page"
                                   class="w-full text-sm text-slate-800 placeholder-slate-400 bg-transparent border-0 p-0 focus:outline-none focus:ring-0">
                        </div>

                        <div class="max-h-[380px] overflow-y-auto py-1">
                            <template x-for="item in displayedItems" :key="'menu-' + item.id">
                                <a :href="item.url"
                                   class="flex items-center justify-between px-4 py-2.5 text-sm text-slate-700 hover:bg-slate-100/80 transition-colors">
                                    <div class="flex items-center gap-3 min-w-0">
                                        <span class="material-icons-outlined text-[20px] text-slate-500 shrink-0" x-text="item.icon"></span>
                                        <span class="truncate font-normal text-slate-800" x-text="item.title"></span>
                                    </div>
                                    <button type="button"
                                            @click.prevent.stop="toggleShortcut(item.id)"
                                            class="p-1 rounded-full hover:bg-slate-200/70 transition-colors cursor-pointer shrink-0"
                                            :title="isPinned(item.id) ? 'Remove shortcut' : 'Add shortcut'">
                                        <template x-if="isPinned(item.id)">
                                            <span class="material-icons text-[20px] text-slate-500 leading-none">star</span>
                                        </template>
                                        <template x-if="!isPinned(item.id)">
                                            <span class="material-icons-outlined text-[20px] text-slate-500 leading-none">star_border</span>
                                        </template>
                                    </button>
                                </a>
                            </template>

                            <template x-if="searchText.trim().length > 0 && displayedItems.length === 0">
                                <div class="px-4 py-3 text-sm text-slate-400">No results..</div>
                            </template>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Right Side: Fullscreen, Search, User Avatar (Matching Screenshot Exactly) -->
            <div class="flex items-center gap-4 sm:gap-5">
                <!-- Fullscreen Toggle Button (heroicons-outline:arrows-expand) -->
                <button type="button" 
                        @click="if (!document.fullscreenElement) { document.documentElement.requestFullscreen(); } else { document.exitFullscreen(); }" 
                        class="w-10 h-10 flex items-center justify-center text-slate-500 hover:text-slate-800 rounded-full hover:bg-slate-100 transition-colors cursor-pointer" 
                        title="Toggle Fullscreen">
                    <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M4 8V4m0 0h4M4 4l5 5m11-1V4m0 0h-4m4 0l-5 5M4 16v4m0 0h4m-4 0l5-5m11 5l-5-5m5 5v-4m0 4h-4"></path>
                    </svg>
                </button>

                <!-- Navigation Search Trigger Button (Opens Fullscreen Topbar Search) -->
                @hasPermission('CONTRACT')
                <button type="button" 
                        @click="openSearch()"
                        class="w-10 h-10 flex items-center justify-center text-slate-500 hover:text-slate-800 rounded-full hover:bg-slate-100 transition-colors cursor-pointer" 
                        title="Search">
                    <svg class="w-5 h-5 stroke-[1.8]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z"></path>
                    </svg>
                </button>
                @endhasPermission

                <!-- User Dropdown Menu: Root + circle 'u' -->
                <div class="relative" x-data="{ open: false }">
                    <button @click="open = !open" class="flex items-center gap-3 py-1.5 px-2 rounded-full hover:bg-slate-100 transition-colors cursor-pointer">
                        <span class="text-sm font-semibold text-slate-800">
                            {{ Auth::user()->name ?? 'Root' }}
                        </span>
                        <div class="w-9 h-9 rounded-full bg-[#94a3b8] text-white font-medium flex items-center justify-center text-sm select-none shadow-2xs">
                            {{ strtolower(substr(Auth::user()->username ?? 'u', 0, 1)) }}
                        </div>
                    </button>
                    <!-- Popover Dropdown -->
                    <div x-show="open" x-cloak @click.away="open = false" class="absolute right-0 mt-2 w-48 bg-white rounded-xl shadow-lg border border-slate-100 py-1.5 z-50 text-sm">
                        <a href="{{ route('profile.index') }}" class="flex items-center gap-2 px-4 py-2 hover:bg-slate-50 text-slate-700">
                            <span class="material-icons-outlined text-base">person</span> My Profile
                        </a>
                        <hr class="my-1 border-slate-100">
                        <form action="{{ route('logout') }}" method="POST">
                            @csrf
                            <button type="submit" class="w-full flex items-center gap-2 px-4 py-2 hover:bg-red-50 text-red-600 text-left cursor-pointer">
                                <span class="material-icons-outlined text-base">logout</span> Sign Out
                            </button>
                        </form>
                    </div>
                </div>
            </div>

            <!-- Full Header Search Overlay (Exact React Fuse Search variant="full" as per user screenshot) -->
            <div x-show="isSearchOpen" 
                 x-cloak
                 class="absolute inset-0 bg-white z-40 px-6 sm:px-8 flex items-center justify-between"
                 @click.away="closeSearch()"
                 @keydown.escape.window="closeSearch()">
                <div class="flex-1 flex items-center h-full mr-4">
                    <input type="text"
                           x-ref="searchInput"
                           x-model="searchQuery"
                           @input.debounce.250ms="performSearch()"
                           @keydown.enter.prevent="submitSearch()"
                           placeholder="Search"
                           class="w-full text-base sm:text-lg text-slate-800 placeholder-slate-400 bg-transparent border-none outline-none focus:outline-none focus:ring-0 p-0 font-normal">
                </div>
                <div class="flex items-center gap-2">
                    <template x-if="loading">
                        <svg class="animate-spin h-5 w-5 text-slate-400 mr-1" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                    </template>
                    <button type="button" 
                            @click="closeSearch()" 
                            class="w-10 h-10 flex items-center justify-center text-slate-400 hover:text-slate-700 rounded-full hover:bg-slate-100 transition-colors cursor-pointer" 
                            title="Close Search">
                        <svg class="w-5 h-5 stroke-[2]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12"></path>
                        </svg>
                    </button>
                </div>
            </div>

            <!-- Autosuggest Dropdown Paper (Matching Fuse Autosuggest) -->
            <div x-show="isSearchOpen && (totalResults > 0 || (hasSearched && !loading))"
                 x-cloak
                 class="absolute top-16 left-0 right-0 bg-white border-t border-slate-200/80 shadow-2xl z-50 max-h-[500px] overflow-y-auto divide-y divide-slate-100 select-auto">
                <!-- Contracts Section -->
                <template x-if="suggestions.contracts && suggestions.contracts.length > 0">
                    <div class="py-2">
                        <div class="px-6 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                            <span>Contracts</span>
                            <span x-text="suggestions.contracts.length" class="text-[11px] bg-slate-100 text-slate-500 rounded px-1.5 py-0.5 font-medium"></span>
                        </div>
                        <template x-for="contract in suggestions.contracts" :key="'contract-' + contract.id">
                            <a :href="'/findContracts/' + contract.id" 
                               class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-50 transition-colors group text-slate-700">
                                <span class="material-icons-outlined text-slate-400 group-hover:text-indigo-600 transition-colors text-xl">description</span>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-semibold text-slate-800 group-hover:text-indigo-600" x-text="contract.order_code"></div>
                                    <div class="text-xs text-slate-400 truncate" x-text="contract.description || (contract.type + ' • ' + contract.status)"></div>
                                </div>
                                <span class="material-icons-outlined text-slate-300 group-hover:text-slate-500 text-sm">arrow_forward</span>
                            </a>
                        </template>
                    </div>
                </template>

                <!-- Contacts Section -->
                <template x-if="suggestions.contacts && suggestions.contacts.length > 0">
                    <div class="py-2">
                        <div class="px-6 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                            <span>Contacts</span>
                            <span x-text="suggestions.contacts.length" class="text-[11px] bg-slate-100 text-slate-500 rounded px-1.5 py-0.5 font-medium"></span>
                        </div>
                        <template x-for="contact in suggestions.contacts" :key="'contact-' + contact.id">
                            <a :href="'/contacts/' + contact.id" 
                               class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-50 transition-colors group text-slate-700">
                                <span class="material-icons-outlined text-slate-400 group-hover:text-indigo-600 transition-colors text-xl">people</span>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-semibold text-slate-800 group-hover:text-indigo-600" x-text="(contact.code_meta ? '(' + contact.code_meta + ') ' : '') + contact.name"></div>
                                </div>
                                <span class="material-icons-outlined text-slate-300 group-hover:text-slate-500 text-sm">arrow_forward</span>
                            </a>
                        </template>
                    </div>
                </template>

                <!-- Products Section -->
                <template x-if="suggestions.products && suggestions.products.length > 0">
                    <div class="py-2">
                        <div class="px-6 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                            <span>Products</span>
                            <span x-text="suggestions.products.length" class="text-[11px] bg-slate-100 text-slate-500 rounded px-1.5 py-0.5 font-medium"></span>
                        </div>
                        <template x-for="product in suggestions.products" :key="'product-' + product.id">
                            <a :href="'/products/' + product.id" 
                               class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-50 transition-colors group text-slate-700">
                                <span class="material-icons-outlined text-slate-400 group-hover:text-indigo-600 transition-colors text-xl">inventory_2</span>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-semibold text-slate-800 group-hover:text-indigo-600" x-text="(product.code ? '(' + product.code + ') ' : '') + product.name"></div>
                                </div>
                                <span class="material-icons-outlined text-slate-300 group-hover:text-slate-500 text-sm">arrow_forward</span>
                            </a>
                        </template>
                    </div>
                </template>

                <!-- Offers Section -->
                <template x-if="suggestions.offers && suggestions.offers.length > 0">
                    <div class="py-2">
                        <div class="px-6 py-1.5 text-xs font-semibold uppercase tracking-wider text-slate-400 flex items-center justify-between">
                            <span>Offers</span>
                            <span x-text="suggestions.offers.length" class="text-[11px] bg-slate-100 text-slate-500 rounded px-1.5 py-0.5 font-medium"></span>
                        </div>
                        <template x-for="offer in suggestions.offers" :key="'offer-' + offer.id">
                            <a :href="'/offers/' + offer.id" 
                               class="flex items-center gap-3 px-6 py-2.5 hover:bg-slate-50 transition-colors group text-slate-700">
                                <span class="material-icons-outlined text-slate-400 group-hover:text-indigo-600 transition-colors text-xl">assignment</span>
                                <div class="flex-1 min-w-0">
                                    <div class="text-sm font-semibold text-slate-800 group-hover:text-indigo-600" x-text="offer.order_code + (offer.subject ? ' - ' + offer.subject : '')"></div>
                                </div>
                                <span class="material-icons-outlined text-slate-300 group-hover:text-slate-500 text-sm">arrow_forward</span>
                            </a>
                        </template>
                    </div>
                </template>

                <!-- No Results State -->
                <template x-if="hasSearched && totalResults === 0 && !loading">
                    <div class="px-6 py-6 text-center text-slate-500 text-sm">
                        No results found for "<span class="font-semibold text-slate-700" x-text="searchQuery"></span>". 
                        <div class="mt-2 text-xs text-slate-400">Press <kbd class="px-1.5 py-0.5 bg-slate-100 rounded border border-slate-200 font-mono">Enter</kbd> to search contracts.</div>
                    </div>
                </template>

                <!-- Press Enter Footer Hint -->
                <div @click="submitSearch()" 
                     class="px-6 py-3 bg-slate-50 hover:bg-slate-100/80 cursor-pointer flex items-center justify-between text-xs text-slate-500 transition-colors">
                    <span class="flex items-center gap-1.5">
                        <span class="material-icons-outlined text-sm">search</span>
                        <span>Search all contracts for "<strong class="font-medium text-slate-800" x-text="searchQuery"></strong>"</span>
                    </span>
                    <span class="font-medium text-indigo-600 flex items-center gap-1">Press Enter <span class="material-icons-outlined text-xs">keyboard_return</span></span>
                </div>
            </div>
        </header>

        <!-- Global Toast / Snackbar Notification (Matching Image 1) -->
        <div x-data="{
            show: false,
            message: '',
            type: 'success',
            timeout: null,
            showToast(msg, toastType = 'success') {
                this.message = msg;
                this.type = toastType;
                this.show = true;
                clearTimeout(this.timeout);
                this.timeout = setTimeout(() => { this.show = false; }, 5000);
            }
        }"
        x-init="
            @if (session('success'))
                showToast(@js(session('success')), 'success');
            @elseif (session('error'))
                showToast(@js(session('error')), 'error');
            @elseif (session('info'))
                showToast(@js(session('info')), 'info');
            @elseif (session('warning'))
                showToast(@js(session('warning')), 'warning');
            @endif
        "
        @show-toast.window="showToast($event.detail.message, $event.detail.type || 'success')"
        x-cloak
        x-show="show"
        x-transition:enter="transition ease-out duration-300 transform"
        x-transition:enter-start="-translate-y-4 opacity-0"
        x-transition:enter-end="translate-y-0 opacity-100"
        x-transition:leave="transition ease-in duration-200 transform"
        x-transition:leave-start="translate-y-0 opacity-100"
        x-transition:leave-end="-translate-y-4 opacity-0"
        class="fixed top-4 left-1/2 -translate-x-1/2 z-[110] select-none pointer-events-auto">
            <div :class="{
                    'bg-[#43a047]': type === 'success',
                    'bg-[#d32f2f]': type === 'error',
                    'bg-[#1976d2]': type === 'info',
                    'bg-[#ed6c02]': type === 'warning'
                 }"
                 class="flex items-center min-w-[280px] max-w-lg px-4 py-2.5 rounded-md shadow-lg shadow-black/25 text-white">
                <span class="material-icons text-xl leading-none text-white mr-2.5"
                      x-text="type === 'success' ? 'check_circle' : (type === 'error' ? 'error_outline' : (type === 'warning' ? 'warning' : 'info'))">
                    check_circle
                </span>
                <span class="text-xs sm:text-sm font-medium text-white tracking-wide flex-1 mr-2" x-text="message"></span>
                <button type="button" 
                        @click="show = false" 
                        class="text-white/80 hover:text-white transition-colors p-0.5 rounded leading-none flex items-center justify-center cursor-pointer">
                    <span class="material-icons text-base leading-none">close</span>
                </button>
            </div>
        </div>

        <!-- Global Confirmation Modal (Matching Image 2) -->
        <div x-data="{
            open: false,
            title: 'Confirmation',
            message: 'Do you want to delete?',
            confirmForm: null,
            confirmCallback: null,
            openDialog(detail) {
                this.title = detail.title || 'Confirmation';
                this.message = detail.message || 'Do you want to delete?';
                this.confirmForm = detail.form || null;
                this.confirmCallback = detail.onConfirm || null;
                this.open = true;
            },
            confirm() {
                this.open = false;
                if (this.confirmForm) {
                    this.confirmForm.dataset.confirmed = 'true';
                    this.confirmForm.submit();
                } else if (this.confirmCallback) {
                    this.confirmCallback();
                }
            },
            cancel() {
                this.open = false;
                this.confirmForm = null;
                this.confirmCallback = null;
            }
        }"
        @open-confirmation-modal.window="openDialog($event.detail)"
        x-cloak
        x-show="open"
        class="fixed inset-0 z-[120] flex items-center justify-center p-4">
            <!-- Backdrop -->
            <div class="fixed inset-0 bg-black/50 transition-opacity" @click="cancel()"></div>

            <!-- Dialog Box Matching Image 2 -->
            <div class="relative bg-white rounded-xl shadow-2xl p-6 w-full max-w-[340px] z-10 transform transition-all select-none"
                 x-show="open"
                 x-transition:enter="transition ease-out duration-200 transform"
                 x-transition:enter-start="opacity-0 scale-95"
                 x-transition:enter-end="opacity-100 scale-100"
                 x-transition:leave="transition ease-in duration-150 transform"
                 x-transition:leave-start="opacity-100 scale-100"
                 x-transition:leave-end="opacity-0 scale-95">
                <h3 class="text-base font-semibold text-slate-800 tracking-tight" x-text="title">Confirmation</h3>
                <p class="text-xs sm:text-sm text-slate-600 mt-3 font-normal" x-text="message">Do you want to delete?</p>
                
                <div class="flex items-center justify-end gap-3 mt-6">
                    <button type="button" 
                            @click="confirm()" 
                            class="text-xs sm:text-sm font-semibold text-[#4f46e5] hover:text-[#4338ca] hover:bg-indigo-50 px-3.5 py-1.5 rounded transition cursor-pointer">
                        Yes
                    </button>
                    <button type="button" 
                            @click="cancel()" 
                            class="text-xs sm:text-sm font-semibold text-[#4f46e5] hover:text-[#4338ca] hover:bg-indigo-50 px-3.5 py-1.5 rounded transition cursor-pointer">
                        No
                    </button>
                </div>
            </div>
        </div>

        <!-- Global FuseLoading Loader Overlay (Matching FuseLoading in React) -->
        <div id="global-page-loader"
             x-data="{ show: false, text: 'Loading' }"
             @show-loader.window="show = true; text = $event.detail?.text || 'Loading'"
             @hide-loader.window="show = false"
             x-cloak
             x-show="show"
             x-transition:enter="transition ease-out duration-200"
             x-transition:enter-start="opacity-0"
             x-transition:enter-end="opacity-100"
             x-transition:leave="transition ease-in duration-150"
             x-transition:leave-start="opacity-100"
             x-transition:leave-end="opacity-0"
             class="fixed inset-0 z-[200] bg-white/80 backdrop-blur-[2px] flex flex-col items-center justify-center select-none pointer-events-auto">
            <div class="text-base sm:text-lg font-medium text-slate-500 select-none -mb-1" x-text="text">Loading</div>
            <div class="fuse-spinner mt-4">
                <div class="bounce1"></div>
                <div class="bounce2"></div>
                <div class="bounce3"></div>
            </div>
        </div>

        <!-- Main Body Content -->
        <main class="flex-1 overflow-y-auto custom-scrollbar p-6 bg-slate-50">
            @yield('content')
        </main>

        <!-- Footer: Copyright & Version -->
        <footer class="h-9 bg-[#0b1424] text-slate-400 px-6 flex items-center justify-between text-xs shrink-0 select-none border-t border-slate-800/80">
            <div>© Copyright 2023-2026 Metaenterprices LTD</div>
            <div class="font-mono">v2.8.6</div>
        </footer>
    </div>

    @stack('modals')
    @stack('scripts')

    <script>
        // Fuse Splash Screen Lifecycle (Matching React app index.html)
        window.hideSplashScreen = function() {
            const splash = document.getElementById('fuse-splash-screen');
            if (splash) {
                splash.classList.add('fade-out');
                setTimeout(() => {
                    splash.style.display = 'none';
                }, 400);
            }
        };

        window.showSplashScreen = function() {
            const splash = document.getElementById('fuse-splash-screen');
            if (splash) {
                splash.style.display = 'flex';
                splash.offsetHeight; // trigger reflow
                splash.classList.remove('fade-out');
            }
        };

        // Automatically fade out splash screen when initial page is ready
        if (document.readyState === 'complete') {
            setTimeout(window.hideSplashScreen, 200);
        } else {
            window.addEventListener('load', function() {
                setTimeout(window.hideSplashScreen, 250);
            });
            // Safety fallback
            setTimeout(window.hideSplashScreen, 1200);
        }
        // Global Confirmation Dialog Helpers (Matching Image 2)
        window.openConfirmDialog = function(options) {
            window.dispatchEvent(new CustomEvent('open-confirmation-modal', {
                detail: {
                    title: options.title || 'Confirmation',
                    message: options.message || 'Do you want to delete?',
                    form: options.form || null,
                    onConfirm: options.onConfirm || null
                }
            }));
        };

        window.confirmDelete = function(formOrCallback, message = 'Do you want to delete?', title = 'Confirmation') {
            if (typeof formOrCallback === 'function') {
                window.openConfirmDialog({ title: title, message: message, onConfirm: formOrCallback });
            } else {
                window.openConfirmDialog({ title: title, message: message, form: formOrCallback });
            }
        };

        // Global Toast Trigger
        window.showToast = function(message, type = 'success') {
            window.dispatchEvent(new CustomEvent('show-toast', {
                detail: { message: message, type: type }
            }));
        };

        // Global FuseLoading Trigger (Matching FuseLoading in React)
        window.showLoading = function(text = 'Loading') {
            window.dispatchEvent(new CustomEvent('show-loader', {
                detail: { text: text }
            }));
        };

        window.hideLoading = function() {
            window.dispatchEvent(new CustomEvent('hide-loader'));
        };

        // Navigation Shortcuts Controller (Exact React FuseShortcuts)
        @php
            $shortcutUser = Auth::user();
            $canPerm = function (?string $module) use ($shortcutUser): bool {
                if (!$module || $module === '*') return true;
                return $shortcutUser && $shortcutUser->hasPermission($module, 'READ');
            };
            $navShortcutsCatalog = [];
            $candidates = [
                ['id' => 'example-component', 'title' => 'Home', 'icon' => 'home', 'url' => route('home'), 'perm' => '*'],
                ['id' => 'dashboard-component', 'title' => 'Dashboard', 'icon' => 'speed', 'url' => route('dashboards.analytics'), 'perm' => 'DASHBOARD'],
                ['id' => 'users-component', 'title' => 'Users', 'icon' => 'people_outline', 'url' => route('users.index'), 'perm' => 'USERS'],
                ['id' => 'product-component', 'title' => 'Products', 'icon' => 'inventory_2', 'url' => route('products.index'), 'perm' => 'PRODUCT'],
                ['id' => 'companies-component', 'title' => 'Meta Group', 'icon' => 'business', 'url' => route('companies.index'), 'perm' => 'COMPANY'],
                ['id' => 'contacts-component', 'title' => 'Contacts', 'icon' => 'groups', 'url' => route('contacts.index'), 'perm' => 'CONTACT'],
                ['id' => 'apps.offers', 'title' => 'Offers', 'icon' => 'request_quote', 'url' => route('offers.index'), 'perm' => 'OFFER'],
                ['id' => 'apps-find-contracts', 'title' => 'Find Contracts', 'icon' => 'find_in_page', 'url' => route('contracts.search'), 'perm' => 'CONTRACT'],
                ['id' => 'apps.scrumboard', 'title' => 'Contracts', 'icon' => 'article', 'url' => route('contracts.board', ['boardId' => 2]), 'perm' => 'CONTRACT'],
                ['id' => 'apps.detachedNotes', 'title' => 'Detached Notes', 'icon' => 'description', 'url' => route('detached-notes.index'), 'perm' => 'CONTRACT'],
                ['id' => 'access-group-component', 'title' => 'Access Control', 'icon' => 'fingerprint', 'url' => route('accessgroups.index'), 'perm' => 'ACCESS_CONTROL'],
                ['id' => 'systemSettings.template', 'title' => 'Templates', 'icon' => 'people_outline', 'url' => route('templates.index'), 'perm' => 'TEMPLATE'],
                ['id' => 'systemSettings.country', 'title' => 'Countries', 'icon' => 'public', 'url' => route('settings.countries'), 'perm' => 'SYSTEM_SETTINGS'],
                ['id' => 'systemSettings.companyType', 'title' => 'Company type', 'icon' => 'apartment', 'url' => route('settings.companyTypes'), 'perm' => 'SYSTEM_SETTINGS'],
                ['id' => 'systemSettings.creditDebitType', 'title' => 'Credit/Debit Type', 'icon' => 'confirmation_number', 'url' => route('settings.creditDebitTypes'), 'perm' => 'SYSTEM_SETTINGS'],
                ['id' => 'systemSettings.currency', 'title' => 'Currencies', 'icon' => 'attach_money', 'url' => route('settings.currencies'), 'perm' => 'SYSTEM_SETTINGS'],
                ['id' => 'systemSettings.department', 'title' => 'Departments', 'icon' => 'apartment', 'url' => route('settings.departments'), 'perm' => 'SYSTEM_SETTINGS'],
                ['id' => 'systemSettings.packType', 'title' => 'Pack Type', 'icon' => 'inventory_2', 'url' => route('settings.packTypes'), 'perm' => 'SYSTEM_SETTINGS'],
                ['id' => 'systemSettings.paymentType', 'title' => 'Payment Type', 'icon' => 'payments', 'url' => route('settings.paymentTypes'), 'perm' => 'SYSTEM_SETTINGS'],
                ['id' => 'systemSettings.paymentTermsType', 'title' => 'Payment Terms Type', 'icon' => 'receipt_long', 'url' => route('settings.paymentTerms'), 'perm' => 'SYSTEM_SETTINGS'],
            ];
            foreach ($candidates as $cand) {
                if ($canPerm($cand['perm'])) {
                    $navShortcutsCatalog[] = ['id' => $cand['id'], 'title' => $cand['title'], 'icon' => $cand['icon'], 'url' => $cand['url']];
                }
            }
            $savedShortcuts = [];
            $shortcutsFile = storage_path('app/user_shortcuts.json');
            if ($shortcutUser && file_exists($shortcutsFile)) {
                $allShortcuts = json_decode((string) file_get_contents($shortcutsFile), true);
                if (is_array($allShortcuts) && isset($allShortcuts[(string) $shortcutUser->id]) && is_array($allShortcuts[(string) $shortcutUser->id])) {
                    $savedShortcuts = $allShortcuts[(string) $shortcutUser->id];
                }
            }
        @endphp
        function headerShortcuts() {
            return {
                menuOpen: false,
                searchText: '',
                navigation: @json($navShortcutsCatalog),
                shortcuts: @json($savedShortcuts),
                get shortcutItems() {
                    return this.shortcuts
                        .map(id => this.navigation.find(item => item.id === id))
                        .filter(Boolean);
                },
                get displayedItems() {
                    const q = (this.searchText || '').trim().toLowerCase();
                    if (q.length > 0) {
                        return this.navigation.filter(item => item.title.toLowerCase().includes(q));
                    }
                    return this.shortcutItems;
                },
                isPinned(id) {
                    return this.shortcuts.includes(id);
                },
                toggleMenu() {
                    this.menuOpen = !this.menuOpen;
                    if (this.menuOpen) {
                        this.$nextTick(() => {
                            if (this.$refs.shortcutSearchInput) {
                                this.$refs.shortcutSearchInput.focus();
                            }
                        });
                    } else {
                        this.searchText = '';
                    }
                },
                closeMenu() {
                    this.menuOpen = false;
                    this.searchText = '';
                },
                async toggleShortcut(id) {
                    if (this.shortcuts.includes(id)) {
                        this.shortcuts = this.shortcuts.filter(s => s !== id);
                    } else {
                        this.shortcuts = [...this.shortcuts, id];
                    }
                    try {
                        const res = await fetch(@json(route('profile.shortcuts')), {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                            },
                            body: JSON.stringify({ shortcuts: this.shortcuts }),
                        });
                        const data = await res.json();
                        if (res.ok && data.success && window.showToast) {
                            window.showToast(data.message || 'User data saved with api', 'success');
                        }
                    } catch (e) {
                        console.error('Failed to save shortcuts', e);
                    }
                },
            };
        }

        // Global Header Search Controller (Matching FuseSearch Full Variant)
        function headerSearch() {
            return {
                isSearchOpen: false,
                searchQuery: '',
                loading: false,
                hasSearched: false,
                suggestions: {
                    contracts: [],
                    contacts: [],
                    products: [],
                    offers: [],
                    companies: []
                },
                get totalResults() {
                    return (this.suggestions.contracts?.length || 0) +
                           (this.suggestions.contacts?.length || 0) +
                           (this.suggestions.products?.length || 0) +
                           (this.suggestions.offers?.length || 0) +
                           (this.suggestions.companies?.length || 0);
                },
                openSearch() {
                    this.isSearchOpen = true;
                    this.$nextTick(() => {
                        if (this.$refs.searchInput) {
                            this.$refs.searchInput.focus();
                        }
                    });
                },
                closeSearch() {
                    this.isSearchOpen = false;
                    this.searchQuery = '';
                    this.loading = false;
                    this.hasSearched = false;
                    this.suggestions = { contracts: [], contacts: [], products: [], offers: [], companies: [] };
                },
                async performSearch() {
                    const q = this.searchQuery.trim();
                    if (!q) {
                        this.suggestions = { contracts: [], contacts: [], products: [], offers: [], companies: [] };
                        this.hasSearched = false;
                        this.loading = false;
                        return;
                    }
                    this.loading = true;
                    this.hasSearched = true;
                    try {
                        const res = await fetch('/search/autocomplete/' + encodeURIComponent(q), {
                            headers: { 'Accept': 'application/json' }
                        });
                        if (res.ok) {
                            const data = await res.json();
                            this.suggestions = data;
                        }
                    } catch (err) {
                        console.error('Header search error:', err);
                    } finally {
                        this.loading = false;
                    }
                },
                submitSearch() {
                    const q = this.searchQuery.trim();
                    if (q) {
                        window.location.href = '/findContracts?q=' + encodeURIComponent(q);
                    }
                }
            };
        }

        // Global interceptor for all DELETE forms or forms requiring confirmation
        document.addEventListener('submit', function(e) {
            const form = e.target;
            if (form.dataset && form.dataset.confirmed === 'true') {
                return true;
            }

            const methodInput = form.querySelector('input[name="_method"]');
            const isDelete = (methodInput && methodInput.value.toUpperCase() === 'DELETE') || form.hasAttribute('data-confirm');

            if (isDelete) {
                e.preventDefault();
                e.stopImmediatePropagation();
                
                const title = form.getAttribute('data-confirm-title') || 'Confirmation';
                const message = form.getAttribute('data-confirm-message') || 'Do you want to delete?';

                window.openConfirmDialog({
                    title: title,
                    message: message,
                    form: form
                });
                return false;
            }
        }, true);

        // Global debounced live search for all table index search bars
        (function initGlobalDebouncedSearch() {
            const searchInputs = document.querySelectorAll('main form input[name="q"], main form input[name="search"]');
            searchInputs.forEach(function(input) {
                const form = input.closest('form');
                if (!form) return;
                const method = (form.getAttribute('method') || 'GET').toUpperCase();
                if (method !== 'GET') return;

                let debounceTimer = null;
                let activeController = null;

                const runLiveSearch = async function() {
                    const mainEl = document.querySelector('main');
                    const currentCard = mainEl ? Array.from(mainEl.querySelectorAll('.bg-white.rounded-xl')).find(el => el.querySelector('table')) : null;
                    if (!currentCard) {
                        form.submit();
                        return;
                    }

                    const baseUrl = form.getAttribute('action') || window.location.pathname;
                    const url = new URL(baseUrl, window.location.origin);
                    const params = new URLSearchParams(new FormData(form));
                    params.delete('page');
                    for (const [key, val] of Array.from(params.entries())) {
                        if (String(val).trim() === '') {
                            params.delete(key);
                        }
                    }
                    url.search = params.toString();

                    if (activeController) {
                        activeController.abort();
                    }
                    activeController = new AbortController();

                    try {
                        const res = await fetch(url.toString(), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest' },
                            signal: activeController.signal,
                        });
                        if (!res.ok) return;
                        const html = await res.text();
                        const doc = new DOMParser().parseFromString(html, 'text/html');
                        const freshMain = doc.querySelector('main');
                        const freshCard = freshMain ? Array.from(freshMain.querySelectorAll('.bg-white.rounded-xl')).find(el => el.querySelector('table')) : null;
                        if (!freshCard) return;

                        currentCard.innerHTML = freshCard.innerHTML;
                        window.history.replaceState({}, '', url.toString());

                        const scopeEl = currentCard.closest('[x-data]');
                        if (scopeEl && window.Alpine && typeof window.Alpine.$data === 'function') {
                            const data = window.Alpine.$data(scopeEl);
                            if (data) {
                                if (Array.isArray(data.selected)) data.selected = [];
                                if (Array.isArray(data.selectedItems)) data.selectedItems = [];
                                if ('selectAll' in data) data.selectAll = false;
                                if ('selectedAll' in data) data.selectedAll = false;
                            }
                        }
                    } catch (err) {
                        if (err.name !== 'AbortError') {
                            console.error('Live search error:', err);
                        }
                    }
                };

                input.addEventListener('input', function() {
                    clearTimeout(debounceTimer);
                    debounceTimer = setTimeout(runLiveSearch, 300);
                });

                form.addEventListener('submit', function(e) {
                    const mainEl = document.querySelector('main');
                    const currentCard = mainEl ? Array.from(mainEl.querySelectorAll('.bg-white.rounded-xl')).find(el => el.querySelector('table')) : null;
                    if (currentCard) {
                        e.preventDefault();
                        clearTimeout(debounceTimer);
                        runLiveSearch();
                    }
                });
            });
        })();
    </script>
</body>
</html>
