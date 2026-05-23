<div class="card">
    <div class="logo-row">SRU Computer Asset Management</div>
    <div class="qr-wrap">{!! $card['qrSvg'] !!}</div>
    <div class="desk-label">{{ $card['model']->displayLabel() }}</div>
    <div class="room-label">
        {{ $card['model']->room->building->code }} / {{ $card['model']->room->code }} — {{ $card['model']->room->name }}
    </div>
    <div class="url">{{ url('/d/' . $card['model']->qr_token) }}</div>
</div>
