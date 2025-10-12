<?php

namespace App\Filament\Resources\SearchResource\Pages;

use App\Filament\Resources\SearchResource;
use Filament\Resources\Pages\Page;

class GlobalSearch extends Page
{
    protected static string $resource = SearchResource::class;

    protected static string $view = 'filament.resources.search-resource.pages.global-search';
}
