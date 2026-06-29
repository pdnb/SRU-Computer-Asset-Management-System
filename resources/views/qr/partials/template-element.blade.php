@php
    $type = $element['type'] ?? null;
    $style = $element['style'] ?? [];
    $x = (float) ($element['x'] ?? 0);
    $y = (float) ($element['y'] ?? 0);
    $width = (float) ($element['width'] ?? 0);
    $height = (float) ($element['height'] ?? 0);

    $baseStyle = sprintf(
        'left:%smm;top:%smm;width:%smm;height:%smm;',
        $x,
        $y,
        $width,
        $height,
    );
@endphp

@if ($type === 'rect')
    @php
        $borderWidth = (float) ($style['borderWidth'] ?? 0);
        $borderColor = $style['borderColor'] ?? '#000000';
        $borderRadius = (float) ($style['borderRadius'] ?? 0);
        $fill = $style['fill'] ?? 'transparent';
        $rectStyle = $baseStyle . sprintf(
            'border:%spt solid %s;border-radius:%smm;background:%s;',
            $borderWidth,
            $borderColor,
            $borderRadius,
            $fill,
        );
    @endphp
    <div class="element" style="{{ $rectStyle }}"></div>
@elseif ($type === 'qr')
    <div class="element element-qr" style="{{ $baseStyle }}">
        <img src="{{ $label['qrData'] }}" alt="QR Code" />
    </div>
@elseif ($type === 'text')
    @php
        $fontSize = (float) ($style['fontSize'] ?? 9);
        $fontWeight = $style['fontWeight'] ?? 'normal';
        $color = $style['color'] ?? '#111827';
        $textAlign = $style['textAlign'] ?? 'left';
        $textTransform = $style['textTransform'] ?? 'none';
        $content = ($element['mode'] ?? '') === 'static'
            ? (string) ($element['content'] ?? '')
            : (string) ($label['placeholders'][$element['field'] ?? ''] ?? '');
        $textStyle = $baseStyle . sprintf(
            'font-size:%spt;font-weight:%s;color:%s;text-align:%s;text-transform:%s;',
            $fontSize,
            $fontWeight,
            $color,
            $textAlign,
            $textTransform,
        );
    @endphp
    <div class="element element-text" style="{{ $textStyle }}">{{ $content }}</div>
@elseif ($type === 'image')
    @php
        $path = $element['path'] ?? null;
        $imageStyle = $baseStyle . 'background-size:contain;background-repeat:no-repeat;background-position:center;';
    @endphp
    @if ($path)
        <div class="element" style="{{ $imageStyle }}background-image:url('{{ $path }}');"></div>
    @endif
@endif
