<x-filament-panels::page>
    <form wire:submit="save" class="max-w-3xl space-y-6 rounded-xl border border-gray-200 bg-white p-6 dark:border-gray-700 dark:bg-gray-900">
        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                Google Search Console Verification Code
            </label>
            <input type="text" wire:model="googleSiteVerification"
                   placeholder="e.g. abc123XYZ_your_verification_token"
                   class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="mt-1 text-xs text-gray-500">
                Outputs <code>&lt;meta name="google-site-verification" content="..."&gt;</code> in your site header.
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                Google AdSense Publisher ID
            </label>
            <input type="text" wire:model="adsenseClientId"
                   placeholder="e.g. ca-pub-1234567890123456"
                   class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="mt-1 text-xs text-gray-500">
                Automatically loads the AdSense script across all public pages for verification and Auto Ads.
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                Meta (Facebook) Pixel ID
            </label>
            <input type="text" wire:model="metaPixelId"
                   placeholder="e.g. 123456789012345"
                   class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-700 dark:bg-gray-800">
            <p class="mt-1 text-xs text-gray-500">
                Fires Meta Pixel <code>PageView</code> across the site and <code>Lead</code> / <code>ViewContent</code> events on the Free Business Promo landing page for ad retargeting.
            </p>
        </div>

        <div>
            <label class="mb-1 block text-sm font-semibold text-gray-700 dark:text-gray-200">
                ads.txt Content (served at /ads.txt)
            </label>
            <textarea rows="4" wire:model="adsTxtContent"
                      placeholder="google.com, pub-1234567890123456, DIRECT, f08c47fec0942fa0"
                      class="w-full rounded-lg border-gray-300 font-mono text-xs dark:border-gray-700 dark:bg-gray-800"></textarea>
        </div>

        <div class="rounded-lg bg-emerald-50 p-4 text-xs text-emerald-900 dark:bg-emerald-950/40 dark:text-emerald-200">
            <div class="font-bold">Your Sitemap URLs for Google Search Console &amp; Publisher Center:</div>
            <ul class="mt-1 list-disc pl-5 space-y-1">
                <li>Main Sitemap: <code>https://bangladeshnewsmedia.net/sitemap.xml</code></li>
                <li>Google News Sitemap (48h): <code>https://bangladeshnewsmedia.net/news-sitemap.xml</code></li>
                <li>RSS Feed (Bangla / English): <code>/rss</code> and <code>/en/rss</code></li>
            </ul>
        </div>

        <button type="submit" class="rounded-lg bg-emerald-700 px-5 py-2.5 text-sm font-bold text-white hover:bg-emerald-800">
            Save SEO &amp; AdSense Settings
        </button>
    </form>
</x-filament-panels::page>
