{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <url>
        <loc>{{ route('bn.home') }}</loc>
        <changefreq>always</changefreq>
        <priority>1.0</priority>
    </url>
    <url>
        <loc>{{ route('en.home') }}</loc>
        <changefreq>always</changefreq>
        <priority>0.9</priority>
    </url>
    @foreach ($categories as $category)
        <url>
            <loc>{{ route('bn.category', $category->slug) }}</loc>
            <changefreq>hourly</changefreq>
            <priority>0.8</priority>
        </url>
        <url>
            <loc>{{ route('en.category', $category->slug) }}</loc>
            <changefreq>hourly</changefreq>
            <priority>0.7</priority>
        </url>
    @endforeach
    @foreach ($articles as $article)
        <url>
            <loc>{{ $article->localizedUrl() }}</loc>
            <lastmod>{{ $article->updated_at->toAtomString() }}</lastmod>
            <changefreq>daily</changefreq>
            <priority>0.8</priority>
        </url>
    @endforeach
</urlset>
