<div class="flex-shrink-0 flex items-center justify-center px-4 py-3">
    <img src="{{ asset('images/logo-tabaya.png') }}" alt="TABAYA" class="h-12 w-auto">
</div>

<nav class="mt-8 flex-1 px-3 space-y-1">
    <!-- Dashboard -->
    <a href="{{ route('admin.dashboard') }}"
       class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg {{ request()->routeIs('admin.dashboard') ? 'bg-tabaya-gold-500 text-white shadow-lg' : 'text-white hover:bg-tabaya-green-700 hover:text-white' }} transition-colors">
        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 12l2-2m0 0l7-7 7 7M5 10v10a1 1 0 001 1h3m10-11l2 2m-2-2v10a1 1 0 01-1 1h-3m-6 0a1 1 0 001-1v-4a1 1 0 011-1h2a1 1 0 011 1v4a1 1 0 001 1m-6 0h6" />
        </svg>
        Dashboard
    </a>

    <!-- Users -->
    <a href="{{ route('admin.users.index') }}"
       class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg {{ request()->routeIs('admin.users.*') ? 'bg-tabaya-gold-500 text-white shadow-lg' : 'text-white hover:bg-tabaya-green-700 hover:text-white' }} transition-colors">
        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-1a6 6 0 0112 0v1zm0 0h6v-1a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z" />
        </svg>
        Utilisateurs
    </a>

    <!-- Campaigns -->
    <a href="{{ route('admin.campaigns.index') }}"
       class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg {{ request()->routeIs('admin.campaigns.*') ? 'bg-tabaya-gold-500 text-white shadow-lg' : 'text-white hover:bg-tabaya-green-700 hover:text-white' }} transition-colors">
        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 11H5m14 0a2 2 0 012 2v6a2 2 0 01-2 2H5a2 2 0 01-2-2v-6a2 2 0 012-2m14 0V9a2 2 0 00-2-2M5 11V9a2 2 0 012-2m0 0V5a2 2 0 012-2h6a2 2 0 012 2v2M7 7h10" />
        </svg>
        Campagnes
        @if(isset($pendingCampaignsCount) && $pendingCampaignsCount > 0)
            <span class="ml-auto inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-yellow-100 text-yellow-800">
                {{ $pendingCampaignsCount }}
            </span>
        @endif
    </a>

    <!-- Contributions -->
    <a href="{{ route('admin.contributions.index') }}"
       class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg {{ request()->routeIs('admin.contributions.*') ? 'bg-tabaya-gold-500 text-white shadow-lg' : 'text-white hover:bg-tabaya-green-700 hover:text-white' }} transition-colors">
        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        Contributions
    </a>

    <!-- Transactions -->
    <a href="{{ route('admin.transactions.index') }}"
       class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg {{ request()->routeIs('admin.transactions.*') ? 'bg-tabaya-gold-500 text-white shadow-lg' : 'text-white hover:bg-tabaya-green-700 hover:text-white' }} transition-colors">
        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-3 7h3m-3 4h3m-6-4h.01M9 16h.01" />
        </svg>
        Transactions
    </a>

    <!-- Categories -->
    <a href="{{ route('admin.categories.index') }}"
       class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg {{ request()->routeIs('admin.categories.*') ? 'bg-tabaya-gold-500 text-white shadow-lg' : 'text-white hover:bg-tabaya-green-700 hover:text-white' }} transition-colors">
        <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 7h.01M7 3h5c.512 0 1.024.195 1.414.586l7 7a2 2 0 010 2.828l-7 7a2 2 0 01-2.828 0l-7-7A1.994 1.994 0 013 12V7a4 4 0 014-4z" />
        </svg>
        Catégories
    </a>

    <div class="pt-6 mt-6 border-t border-tabaya-green-700">
        <!-- Settings -->
        <a href="#"
           class="group flex items-center px-3 py-2.5 text-sm font-medium rounded-lg text-white hover:bg-tabaya-green-700 hover:text-white transition-colors">
            <svg class="mr-3 h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
            </svg>
            Paramètres
        </a>
    </div>
</nav>

<div class="flex-shrink-0 flex border-t border-tabaya-green-700 p-4">
    <div class="flex items-center w-full">
        <div class="flex-shrink-0">
            <div class="h-9 w-9 rounded-full bg-tabaya-gold-500 flex items-center justify-center text-white font-medium">
                {{ substr(auth()->user()->name, 0, 1) }}
            </div>
        </div>
        <div class="ml-3">
            <p class="text-sm font-medium text-white">{{ auth()->user()->name }}</p>
            <p class="text-xs font-medium text-tabaya-gold-200">{{ ucfirst(auth()->user()->role) }}</p>
        </div>
    </div>
</div>
