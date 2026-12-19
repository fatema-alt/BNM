<!doctype html>
<html lang="{{ $locale }}">
<head><meta charset="utf-8"><title>Confirm Subscription</title></head>
<body style="font-family: Arial, sans-serif; color: #14181b; background: #f8faf9; padding: 24px; margin: 0;">
    <div style="max-width: 560px; margin: 0 auto; background: #ffffff; border: 1px solid #e3e8e5; border-radius: 10px; padding: 28px;">
        <h2 style="color: #0a6b3d; margin-top: 0;">
            {{ $locale === 'en' ? 'Bangladesh News Media' : 'বাংলাদেশ নিউজ মিডিয়া' }}
        </h2>
        <p style="font-size: 15px; line-height: 1.6;">
            {{ $locale === 'en'
                ? 'Please confirm your email address to activate your daily and breaking news newsletter subscription.'
                : 'আপনার দৈনিক এবং ব্রেকিং নিউজলেটার সাবস্ক্রিপশন সক্রিয় করতে নিচের বাটনে ক্লিক করে ইমেইলটি নিশ্চিত করুন।' }}
        </p>
        <p style="margin: 24px 0;">
            <a href="{{ $verificationUrl }}" style="display: inline-block; background: #0a6b3d; color: #ffffff; text-decoration: none; padding: 12px 22px; border-radius: 6px; font-weight: bold;">
                {{ $locale === 'en' ? 'Confirm Subscription' : 'সাবস্ক্রিপশন নিশ্চিত করুন' }}
            </a>
        </p>
        <p style="font-size: 12px; color: #5b6670;">
            {{ $locale === 'en' ? 'This link expires in 24 hours. If you did not request this, you can safely ignore this email.' : 'এই লিংকটি ২৪ ঘণ্টা পর্যন্ত কার্যকর থাকবে। আপনি অনুরোধ না করে থাকলে এটি উপেক্ষা করুন।' }}
        </p>
    </div>
</body>
</html>
