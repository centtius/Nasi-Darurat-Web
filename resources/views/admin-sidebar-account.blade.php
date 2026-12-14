<div class="nd-sidebar-account">
    <x-filament-panels::user-menu />
    <span>{{ filament()->getUserName(filament()->auth()->user()) }}</span>
</div>
