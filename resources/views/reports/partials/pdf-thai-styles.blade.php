@php
    $thaiPdfFontBase64 = base64_encode(file_get_contents(storage_path('fonts/Sarabun-Regular.ttf')));
@endphp
<style>
    @font-face {
        font-family: sarabun;
        font-style: normal;
        font-weight: normal;
        src: url('data:font/truetype;base64,{{ $thaiPdfFontBase64 }}') format('truetype');
    }

    @font-face {
        font-family: sarabun;
        font-style: normal;
        font-weight: bold;
        src: url('data:font/truetype;base64,{{ $thaiPdfFontBase64 }}') format('truetype');
    }

    html, body, div, p, h1, h2, h3, table, thead, tbody, tr, th, td, span {
        font-family: sarabun;
    }
</style>
