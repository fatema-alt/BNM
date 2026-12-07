{!! '<'.'?xml version="1.0" encoding="UTF-8"?>' !!}
<rss version="2.0">
    <channel>
        <title>Bangladesh News Media ({{ $locale === 'bn' ? 'বাংলা' : 'English' }})</title>
        <link>{{ $locale === 'en' ? route('en.home') : route('bn.home') }}</link>
        <description>তথ্য, জ্ঞান ও বিনোদন—এক প্ল্যাটফর্মে!</description>
        <language>{{ $locale === 'bn' ? 'bn-BD' : 'en' }}</language>
        @foreach ($articles as $article)
            <item>
                <title><![CDATA[{{ $article->title }}]]></title>
                <link>{{ $article->localizedUrl() }}</link>
                <guid isPermaLink="true">{{ $article->localizedUrl() }}</guid>
                <pubDate>{{ ($article->published_at ?? $article->created_at)->toRssString() }}</pubDate>
                <description><![CDATA[{{ $article->excerpt ?: \Illuminate\Support\Str::limit(strip_tags($article->body), 200) }}]]></description>
            </item>
        @endforeach
    </channel>
</rss>
