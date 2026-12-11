@env('APP_DEBUG')
<div style="font-family: Arial, sans-serif; padding: 20px;">
    <h2>Lead baru dari Sita AI</h2>
    <p><strong>Nama:</strong> {{ $lead->name }}</p>
    <p><strong>Nomor telepon:</strong> {{ $lead->phone }}</p>
    <p><strong>Topic:</strong> {{ $lead->topic ?? '—' }}</p>
    <p><strong>Kriteria:</strong> {{ json_encode($lead->criteria ?? []) }}</p>
    <p><strong>Score:</strong> {{ $lead->score }}</p>
    <p><strong>Pesan:</strong> {{ nl2br($lead->message ?? '') }}</p>
</div>
@else
<div style="font-family: Arial, sans-serif; padding: 20px;">
    <h2>Lead baru dari Sita AI</h2>
    <p><strong>Nama:</strong> {{ $lead->name }}</p>
    <p><strong>Nomor telepon:</strong> {{ $lead->phone }}</p>
    <p><strong>Topic:</strong> {{ $lead->topic ?? '—' }}</p>
    <p><strong>Kriteria:</strong> {{ json_encode($lead->criteria ?? []) }}</p>
    <p><strong>Score:</strong> {{ $lead->score }}</p>
</div>
@endenv
