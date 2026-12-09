<?php

namespace App\Filament\Resources\Pages;

use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Models\Page;
use App\Support\AboutDefaults;
use BackedEnum;
use Filament\Actions\EditAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;

/** Edit the words and Google (SEO) details of the About page and the Lahore landing pages. */
class PageResource extends Resource
{
    protected static ?string $model = Page::class;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentText;

    protected static string|\UnitEnum|null $navigationGroup = 'Website';

    protected static ?string $navigationLabel = 'Page texts & Google info';

    protected static ?string $modelLabel = 'page';

    protected static ?string $pluralModelLabel = 'page texts';

    protected static ?int $navigationSort = 4;

    protected static ?string $recordTitleAttribute = 'title';

    public static function canCreate(): bool
    {
        return false; // pages are created by the developer; you edit their words here
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->columns(1)->components([
            Section::make('What visitors read')->schema([
                TextInput::make('heading')->label('Main heading (top of the page)')->maxLength(120)->helperText('The big title at the top. Keep it clear and welcoming.'),
                TextInput::make('intro')->label('Short intro line')->maxLength(200)->helperText('One sentence under the heading.'),
                RichEditor::make('content')->label('Page text')
                    ->toolbarButtons(['bold', 'italic', 'link', 'bulletList', 'orderedList', 'h2', 'h3', 'undo', 'redo'])
                    ->helperText('Write normally, like in a document. The yellow dashed "please edit me" box on the website disappears by itself once no text says [EDIT ME].'),
                Toggle::make('is_active')->label('Page is visible on the website')->default(true),
            ]),
            // ---- About page only: pictures, "why choose us" cards and "how it works" steps ----
            Section::make('Pictures on the About page')->description('Optional. Without a picture, a simple illustration is shown. JPG, PNG or WebP: they are resized and made web-ready for you.')
                ->visible(fn ($record) => $record?->slug === 'about')->columns(2)->schema([
                    FileUpload::make('extras.image')->label('Main picture')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->disk('public')->directory('about/incoming')->visibility('public')->maxSize(12288)->maxFiles(1)
                        ->helperText('A tall (portrait) photo looks best, for example of you or your team at work. Up to 12 MB.'),
                    TextInput::make('extras.image_alt')->label('Describe the main picture (for screen readers and Google)')->maxLength(160)
                        ->helperText('One short sentence. Example: "Our team serving Nescafe coffee at a wedding in DHA".'),
                    FileUpload::make('extras.image2')->label('Second picture (optional)')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])
                        ->disk('public')->directory('about/incoming')->visibility('public')->maxSize(12288)->maxFiles(1)
                        ->helperText('Shown as a small picture over the corner of the main one. Leave empty to skip.'),
                    TextInput::make('extras.image2_alt')->label('Describe the second picture')->maxLength(160),
                ]),
            Section::make('"Why choose us" cards')->description('The boxes under the story. Add, remove or drag to reorder (up to 6).')
                ->visible(fn ($record) => $record?->slug === 'about')->collapsed()->schema([
                    Repeater::make('extras.why')->label('')->addActionLabel('Add a card')->reorderable()->collapsible()->maxItems(AboutDefaults::MAX_WHY)->defaultItems(0)
                        ->itemLabel(fn (array $state) => $state['title'] ?? 'New card')
                        ->schema([
                            TextInput::make('title')->label('Short title')->required()->maxLength(60)->helperText('Example: "Made fresh, live"'),
                            Textarea::make('text')->label('One or two sentences')->required()->rows(2)->maxLength(220)->helperText('Plain text.'),
                        ]),
                ]),
            Section::make('"How it works" steps')->description('The numbered steps at the bottom. Add, remove or drag to reorder (up to 5).')
                ->visible(fn ($record) => $record?->slug === 'about')->collapsed()->schema([
                    Repeater::make('extras.steps')->label('')->addActionLabel('Add a step')->reorderable()->collapsible()->maxItems(AboutDefaults::MAX_STEPS)->defaultItems(0)
                        ->itemLabel(fn (array $state) => $state['title'] ?? 'New step')
                        ->schema([
                            TextInput::make('title')->label('Short title')->required()->maxLength(60)->helperText('Example: "Setup"'),
                            Textarea::make('text')->label('One or two sentences')->required()->rows(2)->maxLength(220)->helperText('Plain text.'),
                        ]),
                ]),
            Section::make('Questions & answers on this page')->visible(fn ($record) => $record?->slug !== 'about')->description('Shown as a "Questions" box near the bottom of the page. Google can also show them in search results.')->collapsed()->schema([
                Repeater::make('faqs')->label('')->addActionLabel('Add a question')->defaultItems(0)->reorderable()->collapsible()
                    ->itemLabel(fn (array $state) => $state['question'] ?? 'New question')
                    ->schema([
                        TextInput::make('question')->label('Question')->required()->maxLength(200)->helperText('Write it the way a customer would ask.'),
                        Textarea::make('answer')->label('Answer')->required()->rows(3)->maxLength(800)->helperText('Short and friendly. Plain text only.'),
                    ]),
            ]),
            Section::make('How this page looks on Google (SEO)')->description('This is what people see in Google search results and when the link is shared on WhatsApp or Facebook.')->schema([
                TextInput::make('meta_title')->label('Google title')->maxLength(70)
                    ->helperText('Up to about 60 letters. Include "Lahore" and what you offer. Example: "Coffee Stall for Weddings in Lahore | AA Events"'),
                Textarea::make('meta_description')->label('Google description')->rows(3)->maxLength(320)
                    ->live(debounce: 300)
                    ->hint(fn ($state) => mb_strlen((string) $state).' / 155'.(mb_strlen((string) $state) > 155 ? ' - a little long, Google may cut it' : ''))
                    ->hintColor(fn ($state) => mb_strlen((string) $state) > 155 ? 'warning' : 'gray')
                    ->helperText('1 or 2 sentences, up to about 155 letters. Say what the page offers and invite people to book.'),
                FileUpload::make('og_image')->label('Sharing picture')->image()->acceptedFileTypes(['image/jpeg', 'image/png', 'image/webp'])->disk('public')->directory('seo')->visibility('public')->maxSize(12288)
                    ->imageResizeMode('cover')->imageResizeTargetWidth('1200')->imageResizeTargetHeight('630')
                    ->helperText('Shown when someone shares this page. Best size: 1200 × 630. Optional.'),
            ]),
        ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('title')
            ->columns([
                TextColumn::make('title')->label('Page')->weight('bold')->searchable(),
                TextColumn::make('type')->label('Kind')->badge()->color('gray')->formatStateUsing(fn ($state) => ['landing' => 'Service page', 'area' => 'Area page', 'core' => 'Main page', 'legal' => 'Legal page'][$state] ?? $state),
                TextColumn::make('slug')->label('Web address')->formatStateUsing(fn ($state) => '/'.$state)->color('gray')->copyable(),
                TextColumn::make('meta_title')->label('Google title')->limit(50)->placeholder('Not set yet'),
                ToggleColumn::make('is_active')->label('Visible'),
            ])
            ->recordActions([EditAction::make()->label('Edit text')->button()])
            ->emptyStateHeading('No pages yet')
            ->emptyStateDescription('Pages will appear here once they are set up.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListPages::route('/'),
            'edit' => EditPage::route('/{record}/edit'),
        ];
    }
}
