<!doctype html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><title>{{ $subject }}</title></head>
<body style="font-family: sans-serif; color: #1f2937; max-width: 640px; margin: 0 auto; padding: 20px;">
    <h2 style="color: #0b5d3b; border-bottom: 2px solid #d11a2a; padding-bottom: 8px;">
        {{ $subject }}
    </h2>
    @foreach($stories as $story)
        <div style="margin: 16px 0; padding-bottom: 14px; border-bottom: 1px solid #e5e7eb;">
            <div style="font-size: 12px; color: #6b7280;">{{ $story->category?->label($locale) }}</div>
            <h3 style="margin: 4px 0 6px;">
                <a href="{{ $story->localizedUrl() }}" style="color: #111827; text-decoration: none;">{{ $story->title }}</a>
            </h3>
            @if($story->excerpt)
                <p style="margin: 0; font-size: 14px; color: #4b5563;">{{ $story->excerpt }}</p>
            @endif
        </div>
    @endforeach
    <p style="font-size: 12px; color: #6b7280; margin-top: 24px;">
        Bangladesh News Media &middot; {{ url('/') }}
    </p>
</body>
</html>
