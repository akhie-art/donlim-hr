<?php

namespace App\Filament\Resources\NewsPosts;

use App\Filament\Resources\NewsPosts\Pages\CreateNewsPost;
use App\Filament\Resources\NewsPosts\Pages\EditNewsPost;
use App\Filament\Resources\NewsPosts\Pages\ListNewsPosts;
use App\Models\NewsPost;
use BackedEnum;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DateTimePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Support\Str;
use UnitEnum;

class NewsPostResource extends Resource
{
    protected static ?string $model = NewsPost::class;

    protected static ?string $slug = 'berita';

    protected static string|BackedEnum|null $navigationIcon = 'heroicon-o-newspaper';

    protected static string|UnitEnum|null $navigationGroup = 'Management';

    protected static ?int $navigationSort = 5;

    public static function getNavigationGroup(): ?string
    {
        return __('Management');
    }

    public static function getNavigationLabel(): string
    {
        return __('Berita Website');
    }

    public static function getModelLabel(): string
    {
        return __('Berita');
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(3)->components([
            Section::make(__('Konten Berita & Pengumuman'))
                ->icon('heroicon-o-newspaper')
                ->columnSpan(['lg' => 2])
                ->columns(2)
                ->schema([
                    TextInput::make('title')
                        ->label(__('Judul Berita'))
                        ->placeholder(__('Contoh: PT Donlim Indonesia Membuka Rekrutmen Operator Produksi'))
                        ->required()
                        ->maxLength(255)
                        ->live(onBlur: true)
                        ->afterStateUpdated(fn ($state, $set, ?NewsPost $record) => $record === null ? $set('slug', Str::slug((string) $state)) : null)
                        ->columnSpanFull(),
                    TextInput::make('slug')
                        ->label('Slug URL')
                        ->helperText(__('Otomatis dibuat dari judul jika dikosongkan.'))
                        ->unique(ignoreRecord: true)
                        ->maxLength(255),
                    Select::make('category')
                        ->label(__('Kategori'))
                        ->options([
                            'Perusahaan' => __('Perusahaan'),
                            'Rekrutmen' => __('Rekrutmen'),
                            'Kemitraan Kampus' => __('Kemitraan Kampus'),
                            'Budaya & K3' => __('Budaya & K3'),
                            'Pengumuman' => __('Pengumuman'),
                        ])
                        ->default('Perusahaan')
                        ->native(false)
                        ->required(),
                    Textarea::make('excerpt')
                        ->label(__('Ringkasan Singkat'))
                        ->placeholder(__('Ringkasan singkat yang tampil di kartu daftar berita...'))
                        ->rows(3)
                        ->columnSpanFull(),
                    RichEditor::make('content')
                        ->label(__('Isi Berita'))
                        ->required()
                        ->columnSpanFull(),
                ]),

            Section::make(__('Media & Publikasi'))
                ->icon('heroicon-o-photo')
                ->columnSpan(['lg' => 1])
                ->schema([
                    FileUpload::make('cover_image')
                        ->label(__('Gambar Sampul'))
                        ->disk('public')
                        ->directory('news')
                        ->image()
                        ->imageEditor()
                        ->maxSize(5120)
                        ->helperText(__('Format JPG/PNG/WebP maksimal 5 MB.')),
                    Toggle::make('is_published')
                        ->label(__('Publikasikan ke Website'))
                        ->default(true),
                    DateTimePicker::make('published_at')
                        ->label(__('Tanggal Publikasi'))
                        ->default(now())
                        ->native(false),
                ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('author'))
            ->columns([
                TextColumn::make('title')->label(__('Judul'))->weight('bold')->searchable()->limit(45),
                TextColumn::make('category')->label(__('Kategori'))->badge()->color('info'),
                TextColumn::make('author.name')->label(__('Penulis'))->placeholder('-'),
                IconColumn::make('is_published')->label(__('Terbit'))->boolean(),
                TextColumn::make('published_at')->label(__('Tanggal Terbit'))->dateTime('d M Y, H:i')->timezone('Asia/Jakarta')->sortable(),
            ])
            ->defaultSort('id', 'desc')
            ->filters([
                TernaryFilter::make('is_published')->label(__('Status Publikasi')),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([DeleteBulkAction::make()]),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsPosts::route('/'),
            'create' => CreateNewsPost::route('/create'),
            'edit' => EditNewsPost::route('/{record}/edit'),
        ];
    }
}
