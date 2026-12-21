<?php

namespace App\Filament\Resources\Onboardings\Pages;

use App\Filament\Resources\Onboardings\OnboardingResource;
use Filament\Resources\Pages\CreateRecord;
use Illuminate\Contracts\View\View;

class CreateOnboarding extends CreateRecord
{
    protected static string $resource = OnboardingResource::class;

    public function getFooter(): ?View
    {
        return view('filament.resources.onboardings.vite-loader');
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
}
