<div class="card">
    <div class="logo-row">SRU Computer Asset Management</div>
    <div class="qr-wrap">{!! $card['qrSvg'] !!}</div>
    <div class="asset-code">{{ $card['model']->asset_code }}</div>
    <div class="asset-type">{{ $card['model']->type->label() }}</div>
    <div class="brand">{{ $card['model']->brand }} {{ $card['model']->model }}</div>
    <div class="url">{{ url('/a/' . $card['model']->qr_token) }}</div>
</div>
