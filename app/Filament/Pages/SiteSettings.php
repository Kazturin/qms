<?php

namespace App\Filament\Pages;

use App\Models\SiteSetting;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Section;
use Filament\Forms\Form;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Illuminate\Support\Facades\Storage;

class SiteSettings extends Page
{
    protected static ?string $navigationIcon = 'heroicon-o-paint-brush';

    protected static string $view = 'filament.pages.site-settings';

    protected static ?int $navigationSort = 100;

    /**
     * Form state container (required for statePath('data')).
     */
    public ?array $data = [];

    public static function getNavigationLabel(): string
    {
        return __('Site settings');
    }

    public function mount(): void
    {
        $this->form->fill([
            'logo' => setting('logo'),
            'favicon' => setting('favicon'),
        ]);
    }

    public function form(Form $form): Form
    {
        return $form
            ->statePath('data')
            ->schema([
                Section::make(__('Branding'))
                    ->description(__('Upload the logo and favicon used across the site.'))
                    ->columns(2)
                    ->schema([
                        FileUpload::make('logo')
                            ->label(__('Logo'))
                            ->image()
                            ->disk('public')
                            ->directory('settings')
                            ->visibility('public')
                            ->maxSize(5120)
                            ->maxFiles(1)
                            ->deletable()
                            ->imagePreviewHeight('150')
                            ->helperText(__('PNG, JPG, SVG or WEBP. Max 5 MB. Recommended: transparent background.')),

                        FileUpload::make('favicon')
                            ->label(__('Favicon'))
                            ->acceptedFileTypes(['image/*', 'image/x-icon', 'image/vnd.microsoft.icon'])
                            ->disk('public')
                            ->directory('settings')
                            ->visibility('public')
                            ->maxSize(1024)
                            ->maxFiles(1)
                            ->deletable()
                            ->imagePreviewHeight('64')
                            ->helperText(__('ICO, PNG or SVG. Max 1 MB.')),
                    ]),
            ]);
    }

    public function save(): void
    {
        $data = $this->form->getState();

        $this->persist('logo', $data['logo'] ?? null);
        $this->persist('favicon', $data['favicon'] ?? null);

        Notification::make()
            ->title(__('Saved'))
            ->success()
            ->send();
    }

    /**
     * Persist a setting and remove the previous file when it was replaced or removed.
     */
    protected function persist(string $key, ?string $value): void
    {
        $previous = setting($key);

        if ($previous === $value) {
            return;
        }

        if (filled($previous) && $previous !== $value) {
            Storage::disk('public')->delete($previous);
        }

        SiteSetting::put($key, $value);
    }
}