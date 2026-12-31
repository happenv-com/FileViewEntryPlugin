<?php

use Filament\Schemas\Concerns\InteractsWithSchemas;
use Filament\Schemas\Contracts\HasSchemas;
use Filament\Schemas\Schema;
use gheith3\FileViewEntryPlugin\Infolists\Components\FileViewEntry;
use Illuminate\Support\Js;
use Livewire\Component;
use Livewire\Livewire;

class FileViewEntryCopyLinkHost extends Component implements HasSchemas
{
    use InteractsWithSchemas;

    public const URL = "https://example.test/client's file.pdf?a=1&b=2";

    public function infolist(Schema $schema): Schema
    {
        return $schema
            ->state([
                'link_files' => [['file_path' => 'link.pdf']],
                'inline_files' => [['file_path' => 'inline.pdf']],
            ])
            ->components([
                FileViewEntryWithFixedUrl::make('link_files')->showAsLink()->copyable(),
                FileViewEntryWithFixedUrl::make('inline_files')->asModal(false)->copyable(),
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

class FileViewEntryWithFixedUrl extends FileViewEntry
{
    public function getFileUrl(string $path): ?string
    {
        return FileViewEntryCopyLinkHost::URL;
    }
}

it('passes the file URL to every copy button as an encoded JavaScript string', function () {
    $html = Livewire::test(FileViewEntryCopyLinkHost::class)->html();

    expect(substr_count($html, 'clipboard.writeText('))->toBe(3)
        ->and(substr_count($html, 'clipboard.writeText('.Js::from(FileViewEntryCopyLinkHost::URL).')'))->toBe(3);
});
