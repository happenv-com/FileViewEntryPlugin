<?php

use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use gheith3\FileViewEntryPlugin\Infolists\Components\FileViewEntry;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Livewire;

class FileViewEntryTextPreviewCountHost extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public static ?Closure $configure = null;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->state(['files' => array_map(fn (int $number): string => "note-{$number}.txt", range(1, 25))])
            ->components([(static::$configure)(FileViewEntry::make('files'))]);
    }

    public function content(Schema $schema): Schema
    {
        return $this->infolist($schema);
    }

    public function render(): string
    {
        return '<div>{{ $this->infolist }}</div>';
    }
}

beforeEach(function () {
    config()->set('filament.default_filesystem_disk', 'local');
    Storage::fake('local');

    foreach (range(1, 25) as $number) {
        Storage::disk('local')->put("note-{$number}.txt", "CONTENT-{$number}.");
    }
});

it('previews only the first text files of an entry', function (Closure $configure, int $previews, int $placeholders) {
    FileViewEntryTextPreviewCountHost::$configure = $configure;

    $html = Livewire::test(FileViewEntryTextPreviewCountHost::class)->html();

    expect(substr_count($html, 'CONTENT-'))->toBe($previews)
        ->and(substr_count($html, 'Preview not available'))->toBe($placeholders)
        ->and($html)->toContain('note-25.txt');
})->with([
    'compact list' => [fn (FileViewEntry $entry) => $entry->showAsLink(), 20, 5],
    'modal' => [fn (FileViewEntry $entry) => $entry, 20, 5],
    'inline' => [fn (FileViewEntry $entry) => $entry->asModal(false), 20, 5],
    'inline with modal' => [fn (FileViewEntry $entry) => $entry->asModal(false)->withModalEye(), 40, 10],
    'custom limit' => [fn (FileViewEntry $entry) => $entry->maxTextPreviews(3), 3, 22],
]);
