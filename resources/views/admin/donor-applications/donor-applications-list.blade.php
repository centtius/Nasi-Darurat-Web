<x-filament-panels::page>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap');

        /* Lebar & padding halaman: sama dengan Dashboard dan Pengaturan */
        .fi-main:has(.nda), .fi-page:has(.nda) { max-width: none !important; width: 100% !important; margin-inline: 0 !important; }
        .fi-main:has(.nda) { padding-inline: clamp(1.25rem, 3.2vw, 3rem) !important; }

        .fi-header-heading { font-family: 'Inter', sans-serif; font-size: 1.6rem; font-weight: 700; letter-spacing: -.01em; line-height: 1.3; overflow-wrap: anywhere; }
        .fi-header-subheading { font-family: 'Inter', sans-serif; font-size: .95rem; font-weight: 400; line-height: 1.6; color: #4a524d; max-width: none !important; }

        .nda { max-width: 1360px; margin-inline: auto; width: 100%; font-family: 'Inter', system-ui, sans-serif; -webkit-font-smoothing: antialiased; }
    </style>

    <div class="nda">
        {{ $this->table }}
    </div>
</x-filament-panels::page>