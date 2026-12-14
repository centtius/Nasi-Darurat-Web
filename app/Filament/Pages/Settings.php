<?php

namespace App\Filament\Pages;

use App\Models\AdminNotificationPreference;
use App\Models\AssistancePolicy;
use App\Models\User;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\Rule;

class Settings extends Page
{
    protected static ?string $slug = 'pengaturan';

    protected static string $view = 'admin-settings';

    protected static bool $shouldRegisterNavigation = false;

    protected static ?string $title = 'Pengaturan';

    public bool $editingProfile = false;

    public string $name = '';

    public string $email = '';

    public string $phone = '';

    public string $currentPassword = '';

    public string $newPassword = '';

    public string $newPasswordConfirmation = '';

    public bool $assistanceRequest = true;

    public bool $incomingMessage = true;

    public int $monthlyRequestLimit = 3;

    public string $maxRequestCost = '30000.00';

    public int $sembakoMonthlyRequestLimit = 2;

    public string $sembakoMaxRequestCost = '100000.00';

    public function mount(): void
    {
        $this->guard();
        $this->loadProfile();
        $this->loadPreferences();
        $this->loadAssistancePolicy();
    }

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user?->staff_role === 'super_admin' && $user->account_status === 'active';
    }

    public function getSubheading(): string|Htmlable|null
    {
        return 'Kelola profil, keamanan akun, dan preferensi Nasi Darurat.';
    }

    public function startProfileEdit(): void
    {
        $this->guard();
        $this->loadProfile();
        $this->resetValidation();
        $this->editingProfile = true;
    }

    public function cancelProfileEdit(): void
    {
        $this->loadProfile();
        $this->resetValidation();
        $this->editingProfile = false;
    }

    public function saveProfile(): void
    {
        $user = $this->guard();
        $this->name = trim((string) preg_replace('/\s+/', ' ', $this->name));
        $this->email = mb_strtolower(trim($this->email));
        $this->phone = trim($this->phone);

        $validated = $this->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'email' => ['required', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['required', 'regex:/^\+?[0-9][0-9\s\-]{6,28}$/'],
        ], [
            'name.required' => 'Nama lengkap wajib diisi.',
            'name.min' => 'Nama minimal 2 karakter.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Email sudah digunakan akun lain.',
            'phone.required' => 'Nomor telepon wajib diisi.',
            'phone.regex' => 'Nomor telepon tidak valid. Contoh: +62 812-3456-7890.',
        ]);

        DB::transaction(function () use ($user, $validated): void {
            $user->forceFill(['email' => $validated['email']])->save();
            $user->profile()->updateOrCreate(
                ['user_id' => $user->id],
                ['full_name' => $validated['name'], 'phone' => $validated['phone']],
            );
        });

        $user->unsetRelation('profile');
        $this->editingProfile = false;
        $this->notify('Profil berhasil diperbarui.');
    }

    public function changePassword(): void
    {
        $user = $this->guard();
        $this->resetValidation();

        $this->validate([
            'currentPassword' => ['required', 'string'],
            'newPassword' => ['required', 'string', 'min:8', 'max:255', 'different:currentPassword'],
            'newPasswordConfirmation' => ['required', 'same:newPassword'],
        ], [
            'currentPassword.required' => 'Password saat ini wajib diisi.',
            'newPassword.required' => 'Password baru wajib diisi.',
            'newPassword.min' => 'Password baru minimal 8 karakter.',
            'newPassword.different' => 'Password baru harus berbeda dari password saat ini.',
            'newPasswordConfirmation.required' => 'Konfirmasi password wajib diisi.',
            'newPasswordConfirmation.same' => 'Konfirmasi password baru tidak cocok.',
        ]);

        if (! Hash::check($this->currentPassword, $user->password)) {
            $this->addError('currentPassword', 'Password saat ini tidak sesuai.');
            $this->currentPassword = '';
            $this->notify('Password tidak dapat diubah.', 'danger', 'Periksa kembali password saat ini.');

            return;
        }

        $user->password = $this->newPassword;
        $user->save();
        $this->reset('currentPassword', 'newPassword', 'newPasswordConfirmation');
        $this->notify('Password berhasil diperbarui.');
    }

    public function savePreferences(): void
    {
        $user = $this->guard();

        if (! Schema::hasTable('admin_notification_preferences')) {
            $this->notify('Preferensi belum dapat disimpan.', 'warning', 'Jalankan migration preferensi notifikasi terlebih dahulu.');

            return;
        }

        AdminNotificationPreference::updateOrCreate(
            ['user_id' => $user->id],
            [
                'assistance_request' => $this->assistanceRequest,
                'incoming_message' => $this->incomingMessage,
            ],
        );

        $this->dispatch('nd-notification-preferences', incoming_message: $this->incomingMessage);
        $this->notify('Preferensi notifikasi berhasil disimpan.');
    }

    public function saveAssistancePolicy(): void
    {
        $admin = $this->guard();
        $this->maxRequestCost = trim($this->maxRequestCost);
        $this->sembakoMaxRequestCost = trim($this->sembakoMaxRequestCost);

        $limitRules = ['required', 'integer', 'min:1', 'max:100'];
        $costRules = ['required', 'numeric', 'min:1', 'max:999999999999.99', 'decimal:0,2'];

        $data = $this->validate([
            'monthlyRequestLimit' => $limitRules,
            'maxRequestCost' => $costRules,
            'sembakoMonthlyRequestLimit' => $limitRules,
            'sembakoMaxRequestCost' => $costRules,
        ], [
            'monthlyRequestLimit.min' => 'Batas permintaan per bulan minimal 1.',
            'monthlyRequestLimit.max' => 'Batas permintaan per bulan maksimal 100.',
            'maxRequestCost.min' => 'Biaya maksimal permintaan harus lebih dari 0.',
            'maxRequestCost.decimal' => 'Biaya maksimal permintaan hanya boleh sampai 2 angka desimal.',
            'sembakoMonthlyRequestLimit.min' => 'Batas permintaan sembako per bulan minimal 1.',
            'sembakoMonthlyRequestLimit.max' => 'Batas permintaan sembako per bulan maksimal 100.',
            'sembakoMaxRequestCost.min' => 'Biaya maksimal sembako harus lebih dari 0.',
            'sembakoMaxRequestCost.decimal' => 'Biaya maksimal sembako hanya boleh sampai 2 angka desimal.',
        ]);

        DB::transaction(function () use ($admin, $data): void {
            AssistancePolicy::query()->firstOrCreate(
                ['id' => 1],
                ['monthly_request_limit' => 3, 'max_request_cost' => 30000]
            );
            $policy = AssistancePolicy::query()->lockForUpdate()->findOrFail(1);
            $fields = ['monthly_request_limit', 'max_request_cost', 'sembako_monthly_request_limit', 'sembako_max_request_cost'];
            $before = $policy->only($fields);

            $policy->forceFill([
                'monthly_request_limit' => $data['monthlyRequestLimit'],
                'max_request_cost' => $data['maxRequestCost'],
                'sembako_monthly_request_limit' => $data['sembakoMonthlyRequestLimit'],
                'sembako_max_request_cost' => $data['sembakoMaxRequestCost'],
                'updated_by' => $admin->id,
            ])->save();

            Log::info('assistance_policy_updated', [
                'staff_user_id' => $admin->id,
                'before' => $before,
                'after' => $policy->only($fields),
                'ip' => request()->ip(),
            ]);
        });

        $this->notify('Aturan bantuan berhasil disimpan.');
    }

    protected function getViewData(): array
    {
        $user = $this->guard()->loadMissing('profile');
        $database = ['connected' => false, 'label' => 'Tidak terhubung', 'detail' => 'Koneksi tidak tersedia'];

        try {
            DB::connection()->getPdo();
            $driver = DB::connection()->getDriverName();
            $database = [
                'connected' => true,
                'label' => 'Terhubung',
                'detail' => $driver === 'pgsql' ? 'PostgreSQL' : strtoupper($driver),
            ];
        } catch (\Throwable) {
            // Jangan bocorkan detail exception/kredensial koneksi ke tampilan.
        }

        return [
            'admin' => [
                'name' => $user->profile?->full_name ?: $user->email,
                'email' => $user->email,
                'phone' => $user->profile?->phone ?: '—',
                'role' => $user->staff_role === 'super_admin' ? 'Super Admin' : $user->staff_role,
                'initials' => $this->initials($user->profile?->full_name ?: $user->email),
            ],
            'database' => $database,
            'appVersion' => config('app.version') ?: 'Belum ditetapkan',
            'updatedAt' => now('Asia/Jakarta')->format('d M Y, H:i').' WIB',
            'preferencesReady' => Schema::hasTable('admin_notification_preferences'),
        ];
    }

    private function loadProfile(): void
    {
        $user = $this->guard()->loadMissing('profile');
        $this->name = (string) ($user->profile?->full_name ?? '');
        $this->email = (string) $user->email;
        $this->phone = (string) ($user->profile?->phone ?? '');
    }

    private function loadPreferences(): void
    {
        if (! Schema::hasTable('admin_notification_preferences')) {
            return;
        }

        $preference = AdminNotificationPreference::query()->where('user_id', $this->guard()->id)->first();
        if (! $preference) {
            return;
        }

        $this->assistanceRequest = $preference->assistance_request;
        $this->incomingMessage = $preference->incoming_message;
    }

    private function loadAssistancePolicy(): void
    {
        $policy = AssistancePolicy::query()->firstOrCreate(
            ['id' => 1],
            ['monthly_request_limit' => 3, 'max_request_cost' => 30000]
        );

        $this->monthlyRequestLimit = (int) $policy->monthly_request_limit;
        $this->maxRequestCost = (string) $policy->max_request_cost;
        $this->sembakoMonthlyRequestLimit = (int) ($policy->sembako_monthly_request_limit ?? 2);
        $this->sembakoMaxRequestCost = (string) ($policy->sembako_max_request_cost ?? '100000.00');
    }

    private function guard(): User
    {
        $user = auth()->user();
        abort_unless($user instanceof User && $user->staff_role === 'super_admin' && $user->account_status === 'active', 403);

        return $user;
    }

    private function initials(string $name): string
    {
        $words = preg_split('/\s+/', trim($name)) ?: [];
        $letters = array_map(fn (string $word): string => mb_strtoupper(mb_substr($word, 0, 1)), array_slice($words, 0, 2));

        return implode('', $letters) ?: 'SA';
    }

    private function notify(string $title, string $type = 'success', ?string $body = null): void
    {
        $notification = Notification::make()->title($title);
        if ($body) {
            $notification->body($body);
        }
        match ($type) {
            'success' => $notification->success(),
            'warning' => $notification->warning(),
            default => $notification->danger(),
        };
        $notification->send();
    }
}