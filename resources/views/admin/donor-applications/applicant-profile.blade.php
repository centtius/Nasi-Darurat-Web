@php
    $applicant = $application->user;
    $profile = $applicant?->profile;
    $document = $applicant?->identityDocument;
@endphp
<section aria-label="Profil Pendaftar" style="margin-bottom:1rem">
    <h3 style="font-weight:700;font-size:1.1rem;margin-bottom:.5rem">Profil Pendaftar</h3>
    <p style="margin-bottom:1rem">Periksa data akun dan identitas pendaftar sebelum menentukan keputusan.</p>
    @if ($applicant)
        <dl style="display:grid;grid-template-columns:minmax(90px,auto) minmax(0,1fr);gap:.65rem 1rem;overflow-wrap:anywhere">
            <dt>Nama lengkap</dt><dd>{{ $profile?->full_name ?: 'Belum diisi' }}</dd>
            <dt>Email</dt><dd>{{ $applicant->email }}</dd>
            <dt>Nomor WhatsApp</dt><dd>{{ $profile?->phone ?: 'Belum diisi' }}</dd>
            <dt>Alamat</dt><dd style="white-space:pre-wrap">{{ $profile?->address ?: 'Belum diisi' }}</dd>
            <dt>Status akun</dt><dd>{{ match ($applicant->account_status) { 'active' => 'Aktif', 'blocked' => 'Diblokir', default => 'Tidak aktif' } }}</dd>
            <dt>NIK</dt><dd>{{ $document?->nik ? \App\Support\OperationalAlerts::maskNik($document->nik) : 'Belum tersedia' }}</dd>
            <dt>Pengajuan Donatur</dt><dd>{{ $application->submitted_at ? \App\Support\OperationalAlerts::fmt($application->submitted_at) . ' WIB' : 'Belum tercatat' }}</dd>
        </dl>
        <h4 style="font-weight:700;margin:1rem 0 .75rem">Foto KTP Pendaftar</h4>
        @include('admin.identity_documents.preview', ['document' => $document])
    @else
        <p role="status">Data akun pendaftar tidak tersedia. Periksa akun sebelum memberikan persetujuan.</p>
    @endif
</section>