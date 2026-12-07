<?php

namespace App\Livewire;

use App\Models\Article;
use Illuminate\Support\Collection;
use Livewire\Component;

class RankedFeedWidget extends Component
{
    public string $locale = 'bn';

    public string $activeTab = 'most_read'; // latest | most_read | featured

    public function switchTab(string $tab): void
    {
        if (in_array($tab, ['latest', 'most_read', 'featured'], true)) {
            $this->activeTab = $tab;
        }
    }

    public function getStoriesProperty(): Collection
    {
        $query = Article::with('category')
            ->published()
            ->forLocale($this->locale);

        return match ($this->activeTab) {
            'latest' => $query->latest('published_at')->limit(5)->get(),
            'featured' => $query->where('is_featured', true)->latest('published_at')->limit(5)->get(),
            default => $query->orderByDesc('views_count')->limit(5)->get(),
        };
    }

    public function render()
    {
        return view('livewire.ranked-feed-widget', [
            'stories' => $this->stories,
        ]);
    }
}
