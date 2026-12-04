<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\StaticSite;

use App\Application\Practice\PracticeGroup;
use App\Application\Practice\PracticeListItem;
use App\Application\Practice\PracticeListQuery;
use App\Application\Practice\RegionPractices;
use App\Domain\Region;
use App\Infrastructure\Delivery\Cli\BuildStaticCommand;
use App\Infrastructure\Html\HtmlMinifier;
use App\Infrastructure\StaticSite\PracticePageBuilder;
use App\Infrastructure\StaticSite\StaticPageRenderer;
use App\Tests\Support\TemporaryDirectory;
use DOMDocument;
use DOMElement;
use DOMXPath;
use PHPUnit\Framework\Attributes\Test;
use RuntimeException;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\RouterInterface;

final class BuildStaticCommandTest extends KernelTestCase
{
    private const string BASE_URL = '/lv-family-doctors';
    private const string HOST = 'Viktor-V.github.io';
    private const string ROOT = 'https://viktor-v.github.io/lv-family-doctors';

    private string $projectDir;
    private RouterInterface $router;
    private string $originalHost;
    private string $originalScheme;
    private string $originalBaseUrl;

    protected function setUp(): void
    {
        self::bootKernel();
        $this->router = self::getContainer()->get('router');
        $context = $this->router->getContext();
        $this->originalHost = $context->getHost();
        $this->originalScheme = $context->getScheme();
        $this->originalBaseUrl = $context->getBaseUrl();

        $this->projectDir = TemporaryDirectory::create('static-build-');
        $filesystem = new Filesystem();
        $filesystem->mkdir([$this->projectDir.'/public/assets', $this->projectDir.'/var/assets']);
        $filesystem->dumpFile($this->projectDir.'/public/assets/test.js', 'console.log("test");');
        $filesystem->dumpFile(
            $this->projectDir.'/var/assets/manifest.json',
            json_encode(['test.js' => '/assets/test.js'], \JSON_THROW_ON_ERROR),
        );
    }

    protected function tearDown(): void
    {
        $context = $this->router->getContext();
        $context->setHost($this->originalHost);
        $context->setScheme($this->originalScheme);
        $context->setBaseUrl($this->originalBaseUrl);

        TemporaryDirectory::remove($this->projectDir);
        parent::tearDown();
    }

    #[Test]
    public function itBuildsCanonicalSitemapUrls(): void
    {
        $practice = new PracticeListItem(
            id: 42,
            region: Region::Riga,
            doctorName: 'Test Doctor',
            specialty: 'Ģimenes ārsts',
            specialtyKey: 'family',
            institutionName: null,
            address: 'Test address, Rīga, LV-1001',
            territory: null,
            phones: [],
            emails: [],
            patientsTotal: null,
            patientsChildren: null,
            practiceHours: [],
            receptionHours: [],
        );

        $practices = self::createStub(PracticeListQuery::class);
        $practices->method('getRegions')->willReturn([
            new RegionPractices(Region::Riga, [new PracticeGroup('Rīga', null, [$practice])], 1),
        ]);

        $renderer = new StaticPageRenderer(
            new class implements HttpKernelInterface {
                public function handle(
                    Request $request,
                    int $type = self::MAIN_REQUEST,
                    bool $catch = true,
                ): Response {
                    return new Response('<html><body>ok</body></html>');
                }
            },
            new HtmlMinifier(),
            $this->projectDir,
        );

        $command = new BuildStaticCommand(
            $this->router,
            new Filesystem(),
            $renderer,
            $practices,
            new PracticePageBuilder($this->router, new Filesystem(), $renderer, $practices),
            $this->projectDir,
        );

        $tester = new CommandTester($command);
        $status = $tester->execute([
            'output' => 'dist',
            '--host' => self::HOST,
            '--base-url' => self::BASE_URL,
        ]);

        self::assertSame(Command::SUCCESS, $status);

        $sitemapPath = $this->projectDir.'/dist/sitemap.xml';
        self::assertFileExists($sitemapPath);
        $urls = $this->sitemapLocations($sitemapPath);

        self::assertCount(15, $urls);
        self::assertContains(self::ROOT.'/', $urls);
        self::assertContains(self::ROOT.'/ru/', $urls);
        self::assertContains(self::ROOT.'/en/', $urls);
        self::assertContains(self::ROOT.'/arsts/42/', $urls);
        self::assertContains(self::ROOT.'/ru/arsts/42/', $urls);
        self::assertContains(self::ROOT.'/en/doctor/42/', $urls);
        self::assertContains(self::ROOT.'/doctors/', $urls);

        foreach ($urls as $url) {
            self::assertStringStartsWith(self::ROOT, $url);
            self::assertStringNotContainsString('Viktor-V', $url);

            $path = substr($url, \strlen(self::ROOT));
            self::assertTrue($path === '/' || str_ends_with($path, '/'), $url);
            self::assertStringNotContainsString('//', $path, $url);
        }

        $this->assertAlternateLinks($sitemapPath);

        self::assertSame(
            "User-agent: *\nAllow: /\n\nSitemap: ".self::ROOT."/sitemap.xml\n",
            (string) file_get_contents($this->projectDir.'/dist/robots.txt'),
        );

        self::assertFileExists($this->projectDir.'/dist/index.html');
        self::assertFileExists($this->projectDir.'/dist/ru/index.html');
        self::assertFileExists($this->projectDir.'/dist/en/index.html');
        self::assertFileExists($this->projectDir.'/dist/arsts/42/index.html');
        self::assertFileExists($this->projectDir.'/dist/ru/arsts/42/index.html');
        self::assertFileExists($this->projectDir.'/dist/en/doctor/42/index.html');
        self::assertFileExists($this->projectDir.'/dist/assets/test.js');
    }

    /**
     * @return list<string>
     */
    private function sitemapLocations(string $path): array
    {
        $xpath = $this->xpath($path);
        $nodes = $xpath->query('//*[local-name()="loc"]');

        if ($nodes === false) {
            throw new RuntimeException('Unable to query the sitemap locations.');
        }

        $locations = [];

        foreach ($nodes as $node) {
            if ($node instanceof DOMElement) {
                $locations[] = $node->textContent;
            }
        }

        return $locations;
    }

    private function assertAlternateLinks(string $path): void
    {
        $xpath = $this->xpath($path);
        $xpath->registerNamespace('xhtml', 'http://www.w3.org/1999/xhtml');
        $nodes = $xpath->query('//xhtml:link');

        if ($nodes === false) {
            throw new RuntimeException('Unable to query the sitemap alternate links.');
        }

        self::assertCount(60, $nodes);

        foreach ($nodes as $node) {
            if (!$node instanceof DOMElement) {
                continue;
            }

            $href = $node->getAttribute('href');

            self::assertStringStartsWith(self::ROOT, $href);
            self::assertStringNotContainsString('Viktor-V', $href);
            self::assertTrue(str_ends_with($href, '/'), $href);
        }
    }

    private function xpath(string $path): DOMXPath
    {
        $document = new DOMDocument();
        self::assertTrue($document->load($path));

        return new DOMXPath($document);
    }
}
