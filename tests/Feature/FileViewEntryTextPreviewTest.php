<?php

use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use gheith3\FileViewEntryPlugin\Infolists\Components\FileViewEntry;
use Illuminate\Support\Facades\Storage;
use Livewire\Component;
use Livewire\Livewire;

class FileViewEntryTextPreviewHost extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->state([
                'link_files' => ['notes.txt'],
                'modal_files' => ['notes.txt'],
                'inline_files' => ['notes.txt'],
            ])
            ->components([
                FileViewEntry::make('link_files')->showAsLink()->textPreviewLimit(5),
                FileViewEntry::make('modal_files')->textPreviewLimit(5),
                FileViewEntry::make('inline_files')->asModal(false)->withModalEye()->textPreviewLimit(5),
            ]);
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
});

it('limits the text preview in every variant of the entry', function () {
    Storage::disk('local')->put('notes.txt', 'START-END');

    $html = Livewire::test(FileViewEntryTextPreviewHost::class)->html();

    expect(substr_count($html, "START\n…</pre>"))->toBe(4)
        ->and($html)->not->toContain('START-END');
});

it('reads at most 100 KB of a text file by default', function () {
    Storage::disk('local')->put('large.txt', str_repeat('a', 300 * 1024));

    expect(FileViewEntry::make('files')->getTextPreview('large.txt'))
        ->toBe(str_repeat('a', 100 * 1024)."\n…");
});

it('previews the whole text file when it fits in the limit', function () {
    Storage::disk('local')->put('notes.txt', 'START');

    expect(FileViewEntry::make('files')->textPreviewLimit(5)->getTextPreview('notes.txt'))->toBe('START')
        ->and(FileViewEntry::make('files')->getTextPreview('missing.txt'))->toBe('');
});

it('does not cut a multibyte character in half', function () {
    Storage::disk('local')->put('notes.txt', 'aąą');

    expect(FileViewEntry::make('files')->textPreviewLimit(4)->getTextPreview('notes.txt'))->toBe("aą\n…");
});
