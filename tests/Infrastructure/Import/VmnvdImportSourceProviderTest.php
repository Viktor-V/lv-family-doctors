<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Import;

use App\Infrastructure\Import\VmnvdImportSourceProvider;
use App\Tests\Support\TemporaryDirectory;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\MockResponse;

final class VmnvdImportSourceProviderTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = TemporaryDirectory::create('import-sources-');
    }

    protected function tearDown(): void
    {
        TemporaryDirectory::remove($this->directory);
    }

    #[Test]
    public function itDiscoversCurrentLinksFromThePage(): void
    {
        $html = <<<'HTML'
            <a href="/lv/media/46191/download?attachment" title="rn_gimenes_arsti_6.xlsx">Rīgas reģiona ģimenes ārsti</a>
            <a href="/lv/media/46194/download?attachment" title="kn_gimenes_arsti_4.xlsx">Kurzemes reģiona ģimenes ārsti</a>
            <a href="/lv/media/99999/download?attachment" title="something.pdf">Not a spreadsheet</a>
            HTML;

        $provider = new VmnvdImportSourceProvider(
            new MockHttpClient(new MockResponse($html)),
            'https://www.vmnvd.gov.lv/lv/gimenes-arsti-atbilstosi-teritorijam',
            ['riga' => 'rn_', 'kurzeme' => 'kn_'],
        );

        $sources = $provider->provide();

        self::assertCount(2, $sources);
        self::assertSame('rn_gimenes_arsti_6.xlsx', $sources[0]->fileName);
        self::assertSame('https://www.vmnvd.gov.lv/lv/media/46191/download?attachment', $sources[0]->url);
        self::assertNull($sources[0]->localPath);
        self::assertSame('kn_gimenes_arsti_4.xlsx', $sources[1]->fileName);
    }

    #[Test]
    public function itDiscoversCurrentFilesInALocalDirectoryByPrefix(): void
    {
        $old = $this->directory.'/rn_gimenes_arsti_old.xlsx';
        $new = $this->directory.'/rn_gimenes_arsti_2026.xlsx';
        file_put_contents($old, 'PK content');
        file_put_contents($new, 'PK content');
        touch($old, time() - 10);
        touch($new, time());

        $provider = new VmnvdImportSourceProvider(
            new MockHttpClient(),
            'https://www.vmnvd.gov.lv/lv/gimenes-arsti-atbilstosi-teritorijam',
            ['riga' => 'rn_'],
        );

        $sources = $provider->provide($this->directory);

        self::assertCount(1, $sources);
        self::assertSame('rn_gimenes_arsti_2026.xlsx', $sources[0]->fileName);
        self::assertNull($sources[0]->url);
        self::assertSame($new, $sources[0]->localPath);
    }
}
