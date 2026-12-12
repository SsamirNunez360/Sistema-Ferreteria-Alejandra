@props(['pdf' => false])

<img src="{{ $pdf ? public_path('img/logo-documentos.jpg') : asset('img/logo-documentos.jpg') }}"
     width="54" height="54" alt="">
