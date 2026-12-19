{{ $locale === 'en' ? 'Bangladesh News Media' : 'বাংলাদেশ নিউজ মিডিয়া' }} — {{ $campaign->subject }}

@if ($campaign->intro_text)
{{ $campaign->intro_text }}

@endif
@foreach ($articles as $story)
* {{ $story->title }}
  {{ $story->localizedUrl() }}
@if ($story->excerpt)
  {{ $story->excerpt }}
@endif

@endforeach
@if ($campaign->closing_text)
{{ $campaign->closing_text }}

@endif
---
{{ $locale === 'en' ? 'Manage Preferences:' : 'পছন্দ পরিবর্তন:' }} {{ $preferencesUrl }}
{{ $locale === 'en' ? 'Unsubscribe:' : 'আনসাবস্ক্রাইব:' }} {{ $unsubscribeUrl }}
