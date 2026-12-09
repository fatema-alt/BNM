<?php

namespace App\Filament\Resources\LiveBlogResource\Pages;

use App\Filament\Resources\LiveBlogResource;
use Filament\Actions;
use Filament\Resources\Pages\ManageRecords;

class ManageLiveBlogs extends ManageRecords
{
    protected static string $resource = LiveBlogResource::class;

    protected function getHeaderActions(): array
    {
        return [Actions\CreateAction::make()->label('New Live Blog')];
    }
}
