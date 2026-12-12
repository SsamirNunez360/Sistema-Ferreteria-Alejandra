<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url><loc>{{ route('inicio') }}</loc></url>
    <url><loc>{{ route('tienda.catalogo') }}</loc></url>
    @foreach ($productos as $slug)
        <url><loc>{{ route('tienda.producto', $slug) }}</loc></url>
    @endforeach
</urlset>
