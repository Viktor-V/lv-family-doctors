<?php

declare(strict_types=1);

namespace App\Infrastructure\Import;

use App\Application\Import\ImportSource;
use App\Application\Import\ImportSourceProvider;
use App\Domain\Region;
use DOMDocument;
use DOMElement;
use DOMXPath;
use RuntimeException;
use Symfony\Contracts\HttpClient\HttpClientInterface;

final readonly class VmnvdImportSourceProvider implements ImportSourceProvider
{
    /**
     * @param array<string, string> $prefixes
     */
    public function __construct(
        private HttpClientInterface $client,
        private string $pageUrl,
        private array $prefixes,
    ) {
    }

    public function provide(?string $sourceDir = null): array
    {
        if ($sourceDir !== null) {
            return $this->provideFromDirectory($sourceDir);
        }

        return $this->provideFromPage();
    }

    /**
     * @return list<ImportSource>
     */
    private function provideFromDirectory(string $sourceDir): array
    {
        $sources = [];

        foreach ($this->prefixes as $regionValue => $prefix) {
            $region = Region::tryFrom($regionValue);

            if (!$region instanceof Region) {
                continue;
            }

            $path = $this->newestFile($sourceDir, $prefix);

            if ($path === null) {
                continue;
            }

            $sources[] = new ImportSource($region, basename($path), null, $path);
        }

        return $sources;
    }

    private function newestFile(string $sourceDir, string $prefix): ?string
    {
        $files = glob(rtrim($sourceDir, '/\\').'/'.$prefix.'*.xlsx');

        if ($files === false || $files === []) {
            return null;
        }

        usort($files, static fn (string $a, string $b): int => (int) @filemtime($b) <=> (int) @filemtime($a));

        return $files[0];
    }

    /**
     * @return list<ImportSource>
     */
    private function provideFromPage(): array
    {
        $response = $this->client->request('GET', $this->pageUrl, [
            'timeout' => 60,
            'max_duration' => 300,
            'headers' => ['User-Agent' => 'lv-family-doctors-import/1.0'],
        ]);

        $statusCode = $response->getStatusCode();

        if ($statusCode < 200 || $statusCode >= 300) {
            throw new RuntimeException(\sprintf('Unexpected HTTP status %d for %s', $statusCode, $this->pageUrl));
        }

        return $this->parsePage($response->getContent());
    }

    /**
     * @return list<ImportSource>
     */
    private function parsePage(string $html): array
    {
        $dom = new DOMDocument();

        if (!@$dom->loadHTML($html)) {
            throw new RuntimeException('Unable to parse the VMNVD source page.');
        }

        $xpath = new DOMXPath($dom);
        $nodes = $xpath->query('//a[@href]');

        if ($nodes === false) {
            throw new RuntimeException('Unable to read links on the VMNVD source page.');
        }

        $sources = [];

        foreach ($nodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }

            $source = $this->createSource($node);

            if ($source instanceof ImportSource) {
                $sources[$source->region->value] = $source;
            }
        }

        if ($sources === []) {
            throw new RuntimeException('No XLSX import sources found on the VMNVD page.');
        }

        return array_values($sources);
    }

    private function createSource(DOMElement $node): ?ImportSource
    {
        $fileName = $node->getAttribute('title');
        $href = $node->getAttribute('href');

        if ($fileName === '' || $href === '' || !str_ends_with(strtolower($fileName), '.xlsx')) {
            return null;
        }

        $region = $this->regionForFileName($fileName);

        if (!$region instanceof Region) {
            return null;
        }

        return new ImportSource($region, $fileName, $this->absoluteUrl($href));
    }

    private function regionForFileName(string $fileName): ?Region
    {
        foreach ($this->prefixes as $regionValue => $prefix) {
            if ($prefix !== '' && str_starts_with($fileName, $prefix)) {
                return Region::tryFrom($regionValue);
            }
        }

        return null;
    }

    private function absoluteUrl(string $href): string
    {
        if (str_starts_with($href, 'http://') || str_starts_with($href, 'https://')) {
            return $href;
        }

        $parts = parse_url($this->pageUrl);
        $scheme = $parts['scheme'] ?? 'https';
        $host = $parts['host'] ?? '';

        if (str_starts_with($href, '/')) {
            return $scheme.'://'.$host.$href;
        }

        $path = $parts['path'] ?? '/';

        return $scheme.'://'.$host.rtrim(\dirname($path), '/').'/'.$href;
    }
}
