<!doctype html><html lang="id"><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>Bukti penerimaan</title><main style="max-width:36rem;margin:2rem auto;padding:1rem;font:1rem/1.6 system-ui">
<a href="{{ \App\Filament\Pages\ManageDistributions::getUrl() }}">← Penyaluran</a><h1>Bukti penerimaan</h1>
@foreach($errors->all() as $error)<p role="alert">{{ $error }}</p>@endforeach
@forelse ($receipts as $receipt)
<p>{{ $receipt->submitted_at }} · {{ $receipt->status }}</p><a href="{{ route('admin.receipts.photo',$receipt->id) }}">Lihat foto bukti</a>
@if($receipt->status === 'pending')
<form method="post" action="{{ route('admin.receipts.review',[$distribution,$receipt->id]) }}">@csrf
<label>Catatan pemeriksaan<br><textarea name="note" maxlength="1000"></textarea></label><br>
<button name="decision" value="accepted">Terima bukti</button> <button name="decision" value="needs_revision">Minta perbaikan</button></form>
@else<p>{{ $receipt->review_note }}</p>@endif
@empty<p>Penerima belum mengirim bukti untuk penyaluran ini.</p>@endforelse</main></html>
