@php
    $path = $document?->ktp_path;
    $disk = $document?->ktp_disk ?? 'local';
    $available = $document?->exists && is_string($path) && $path !== ''
        && !str_contains($path, '..')
        && preg_match('~\A(?:identity-documents|identity/ktp)/[a-zA-Z0-9/_.-]+\z~', $path)
        && ($disk === 'cloudinary' || ($disk === 'local' && \Illuminate\Support\Facades\Storage::disk('local')->exists($path)));
    // Same-origin authenticated URL: no public storage URL or private file path.
    $fileUrl = $available ? route('admin.identity-documents.file', ['identityDocument' => $document->getKey()], false) : null;
@endphp
@if ($fileUrl)
    <div>
        <img src="{{ $fileUrl }}" alt="Foto KTP pengguna" loading="lazy"
             style="display:block;max-width:100%;max-height:480px;width:auto;height:auto;object-fit:contain;border-radius:12px;">
        <a href="{{ $fileUrl }}" target="_blank" rel="noopener noreferrer"
           style="display:inline-block;margin-top:12px;text-decoration:underline;">Buka foto KTP ukuran penuh</a>
    </div>
@elseif ($document)
    <p role="status">Berkas foto KTP tidak ditemukan di penyimpanan server. Minta pengguna mengunggah ulang melalui jalur resmi.</p>
@else
    <p role="status">Belum ada foto KTP untuk akun ini.</p>
@endif
