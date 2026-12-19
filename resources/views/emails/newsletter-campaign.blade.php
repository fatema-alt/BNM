<!doctype html>
<html lang="{{ $locale }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $campaign->subject }}</title>
</head>
<body style="margin: 0; padding: 0; background-color: #f4f7f5; font-family: Arial, Helvetica, sans-serif; color: #14181b;">
    <div style="max-width: 620px; margin: 0 auto; padding: 20px;">
        <div style="background-color: #0a6b3d; color: #ffffff; padding: 20px 24px; border-radius: 10px 10px 0 0;">
            <div style="font-size: 20px; font-weight: bold;">
                {{ $locale === 'en' ? 'Bangladesh News Media' : 'বাংলাদেশ নিউজ মিডিয়া' }}
            </div>
            <div style="font-size: 13px; color: #d1fae5; margin-top: 4px;">{{ $campaign->subject }}</div>
        </div>

        <div style="background-color: #ffffff; padding: 24px; border: 1px solid #e3e8e5; border-top: 0; border-radius: 0 0 10px 10px;">
            @if ($campaign->intro_text)
                <p style="margin: 0 0 20px; font-size: 15px; line-height: 1.6; color: #374151;">
                    {{ $campaign->intro_text }}
                </p>
            @endif

            @php $featured = $articles->first(); @endphp
            @if ($featured)
                <div style="margin-bottom: 24px; padding-bottom: 18px; border-bottom: 2px solid #0a6b3d;">
                    <img src="{{ $featured->imageUrl() }}" alt="{{ $featured->title }}" style="width: 100%; max-height: 260px; object-fit: cover; border-radius: 8px; display: block; margin-bottom: 12px;">
                    <div style="font-size: 12px; font-weight: bold; color: #0a6b3d; text-transform: uppercase;">
                        {{ $featured->category?->label($locale) }}
                    </div>
                    <h2 style="margin: 6px 0 8px; font-size: 20px; line-height: 1.35;">
                        <a href="{{ $featured->localizedUrl() }}" style="color: #14181b; text-decoration: none;">{{ $featured->title }}</a>
                    </h2>
                    @if ($featured->excerpt)
                        <p style="margin: 0 0 12px; font-size: 14px; line-height: 1.5; color: #4b5563;">{{ $featured->excerpt }}</p>
                    @endif
                    <a href="{{ $featured->localizedUrl() }}" style="display: inline-block; background-color: #0a6b3d; color: #ffffff; text-decoration: none; padding: 8px 16px; border-radius: 6px; font-size: 13px; font-weight: bold;">
                        {{ $locale === 'en' ? 'Read More' : 'বিস্তারিত পড়ুন' }}
                    </a>
                </div>
            @endif

            @foreach ($articles->skip(1) as $story)
                <div style="margin-bottom: 16px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb;">
                    <div style="font-size: 11px; font-weight: bold; color: #6b7280;">{{ $story->category?->label($locale) }}</div>
                    <h3 style="margin: 4px 0 6px; font-size: 16px; line-height: 1.4;">
                        <a href="{{ $story->localizedUrl() }}" style="color: #14181b; text-decoration: none;">{{ $story->title }}</a>
                    </h3>
                    @if ($story->excerpt)
                        <p style="margin: 0 0 8px; font-size: 13px; line-height: 1.5; color: #4b5563;">{{ $story->excerpt }}</p>
                    @endif
                    <a href="{{ $story->localizedUrl() }}" style="font-size: 12px; font-weight: bold; color: #0a6b3d; text-decoration: none;">
                        {{ $locale === 'en' ? 'Read More →' : 'বিস্তারিত →' }}
                    </a>
                </div>
            @endforeach

            @if ($campaign->closing_text)
                <p style="margin: 18px 0 0; font-size: 13px; color: #4b5563;">{{ $campaign->closing_text }}</p>
            @endif

            <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid #e5e7eb; font-size: 12px; color: #6b7280; text-align: center;">
                <div>Bangladesh News Media &middot; {{ url('/') }}</div>
                <div style="margin-top: 8px;">
                    <a href="{{ $preferencesUrl }}" style="color: #0a6b3d; text-decoration: underline;">
                        {{ $locale === 'en' ? 'Manage Preferences' : 'পছন্দ পরিবর্তন করুন' }}
                    </a>
                    &nbsp;&middot;&nbsp;
                    <a href="{{ $unsubscribeUrl }}" style="color: #c8102e; text-decoration: underline;">
                        {{ $locale === 'en' ? 'Unsubscribe' : 'আনসাবস্ক্রাইব' }}
                    </a>
                </div>
            </div>
        </div>
    </div>
</body>
</html>
