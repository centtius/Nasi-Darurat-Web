<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><meta name="referrer" content="no-referrer"><title>Pulihkan akun</title><main style="max-width:28rem;margin:10vh auto;padding:1rem;font:1rem/1.6 system-ui"><h1>Pulihkan akun Nasi Darurat</h1>
@if(session('done'))<p>Kata sandi sudah diganti. Buka aplikasi untuk masuk kembali.</p>@elseif(request('token'))
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
<form method="post" action="{{ url('/akun/pulihkan') }}">@csrf<input type="hidden" name="token" value="{{ request('token') }}"><input type="hidden" name="email" value="{{ request('email') }}">
<label>Kata sandi baru<br><input required minlength="8" type="password" name="password" autocomplete="new-password"></label><br>
<label>Ulangi kata sandi<br><input required type="password" name="password_confirmation" autocomplete="new-password"></label><br><button>Simpan kata sandi</button></form>
@else<p>Minta tautan pemulihan lewat halaman masuk aplikasi.</p>@endif</main></html>
