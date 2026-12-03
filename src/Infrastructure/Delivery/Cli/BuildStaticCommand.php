<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Cli;

use App\Infrastructure\Html\HtmlMinifier;
use DOMDocument;
use DOMElement;
use InvalidArgumentException;
use RuntimeException;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;
use Symfony\Component\Routing\RouterInterface;

#[AsCommand(
    name: 'app:build',
    description: 'Build the static site into an output directory.',
)]
final class BuildStaticCommand extends Command
{
    private const array LOCALES = ['lv', 'ru', 'en'];
    private const array PAGES = ['map', 'about', 'list'];

    public function __construct(
        private readonly RouterInterface $router,
        private readonly HttpKernelInterface $httpKernel,
        private readonly Filesystem $filesystem,
        private readonly HtmlMinifier $htmlMinifier,
        #[Autowire(param: 'kernel.project_dir')]
        private readonly string $projectDir,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('output', InputArgument::OPTIONAL, 'Output directory', 'dist')
            ->addOption('base-url', null, InputOption::VALUE_REQUIRED, 'Base URL path, e.g. /lv-family-doctors', '')
            ->addOption('host', null, InputOption::VALUE_REQUIRED, 'Host used for the generated URLs', 'localhost')
            ->addOption('scheme', null, InputOption::VALUE_REQUIRED, 'Scheme used for the generated URLs', 'https');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $config = $this->readConfig($input);
        $dist = $this->projectDir.'/'.$config['output'];

        $this->prepareOutput($dist);
        $this->configureRouter($config);

        foreach ($this->pages() as [$route, $locale]) {
            $this->buildPage($route, $locale, $config, $dist, $io);
        }

        $this->buildNotFound($config, $dist, $io);
        $this->buildMapData($config, $dist, $io);
        $this->buildSitemap($config, $dist, $io);
        $this->copyAssets($dist);

        $io->success(\sprintf('Static site built in %s', $dist));

        return Command::SUCCESS;
    }

    /**
     * @return array{output: string, baseUrl: string, host: string, scheme: string}
     */
    private function readConfig(InputInterface $input): array
    {
        $output = $input->getArgument('output');
        if (!\is_string($output) || $output === '') {
            throw new InvalidArgumentException('The output directory must be a non-empty string.');
        }

        $baseUrl = $this->optionString($input, 'base-url', '');
        if ($baseUrl !== '' && !str_starts_with($baseUrl, '/')) {
            $baseUrl = '/'.$baseUrl;
        }

        return [
            'output' => $output,
            'baseUrl' => rtrim($baseUrl, '/'),
            'host' => $this->optionString($input, 'host', 'localhost'),
            'scheme' => $this->optionString($input, 'scheme', 'https'),
        ];
    }

    private function optionString(InputInterface $input, string $name, string $default): string
    {
        $value = $input->getOption($name);

        return \is_string($value) ? $value : $default;
    }

    /**
     * @return list<array{0: string, 1: string}>
     */
    private function pages(): array
    {
        $pages = [];

        foreach (self::LOCALES as $locale) {
            foreach (self::PAGES as $route) {
                $pages[] = [$route, $locale];
            }
        }

        return $pages;
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function configureRouter(array $config): void
    {
        $context = $this->router->getContext();
        $context->setHost($config['host']);
        $context->setScheme($config['scheme']);
        $context->setBaseUrl($config['baseUrl']);
    }

    private function prepareOutput(string $dist): void
    {
        $this->filesystem->remove($dist);
        $this->filesystem->mkdir($dist);
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function buildPage(string $route, string $locale, array $config, string $dist, SymfonyStyle $io): void
    {
        $url = $this->router->generate($route, ['_locale' => $locale]);
        $response = $this->renderPage($url, $config);
        $content = $this->htmlMinifier->minify($this->responseContent($response, $route, $locale));
        $relativePath = $this->relativePath($url, $config['baseUrl']);
        $target = $dist.($relativePath === '/' ? '/index.html' : $relativePath.'/index.html');

        $this->filesystem->dumpFile($target, $content);
        $io->text(\sprintf('Built %s -> %s', $url, $relativePath));
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function buildNotFound(array $config, string $dist, SymfonyStyle $io): void
    {
        $url = $this->router->generate('not_found');
        $response = $this->renderPage($url, $config);
        $content = $this->htmlMinifier->minify($this->responseContent($response, 'not_found', 'lv'));

        $this->filesystem->dumpFile($dist.'/404.html', $content);
        $io->text('Built /404.html');
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function renderPage(string $url, array $config): Response
    {
        $request = Request::create(
            $config['scheme'].'://'.$config['host'].$url,
            'GET',
            server: [
                'SCRIPT_NAME' => $config['baseUrl'].'/index.php',
                'SCRIPT_FILENAME' => $this->projectDir.'/public/index.php',
                'PHP_SELF' => $config['baseUrl'].'/index.php',
            ],
        );
        $request->attributes->set('_profiler', false);

        return $this->httpKernel->handle($request);
    }

    private function responseContent(Response $response, string $route, string $locale): string
    {
        $content = $response->getContent();

        if ($content === false || $response->getStatusCode() !== Response::HTTP_OK) {
            throw new RuntimeException(\sprintf('Unable to build "%s" (%s).', $route, $locale));
        }

        if (str_contains($content, 'sfwdt') || str_contains($content, 'Symfony-Debug-Toolbar')) {
            throw new RuntimeException(\sprintf('Debug toolbar leaked into "%s" (%s).', $route, $locale));
        }

        return $content;
    }

    private function relativePath(string $url, string $baseUrl): string
    {
        $path = parse_url($url, \PHP_URL_PATH);

        if (!\is_string($path)) {
            $path = '/';
        }

        if ($baseUrl !== '' && str_starts_with($path, $baseUrl)) {
            $path = substr($path, \strlen($baseUrl));
        }

        return '/'.trim($path, '/');
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function buildMapData(array $config, string $dist, SymfonyStyle $io): void
    {
        $url = $this->router->generate('map_data');
        $response = $this->renderPage($url, $config);
        $content = $this->responseContent($response, 'map_data', 'lv');

        $this->filesystem->dumpFile($dist.'/data/practices-map.json', $content);
        $io->text('Built /data/practices-map.json');
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function buildSitemap(array $config, string $dist, SymfonyStyle $io): void
    {
        $root = rtrim($config['scheme'].'://'.$config['host'], '/');
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->formatOutput = true;

        $urlset = $this->createElementNS($dom, 'http://www.sitemaps.org/schemas/sitemap/0.9', 'urlset');
        $urlset->setAttributeNS('http://www.w3.org/2000/xmlns/', 'xmlns:xhtml', 'http://www.w3.org/1999/xhtml');
        $dom->appendChild($urlset);

        foreach (self::PAGES as $route) {
            $this->appendSitemapRoute($dom, $urlset, $root, $route);
        }

        if ($dom->save($dist.'/sitemap.xml') === false) {
            throw new RuntimeException('Unable to write sitemap.xml.');
        }

        $sitemapUrl = $root.$config['baseUrl'].'/sitemap.xml';
        $this->filesystem->dumpFile(
            $dist.'/robots.txt',
            "User-agent: *\nAllow: /\n\nSitemap: ".$sitemapUrl."\n",
        );

        $io->text('Built /sitemap.xml and /robots.txt');
    }

    private function appendSitemapRoute(DOMDocument $dom, DOMElement $urlset, string $root, string $route): void
    {
        $urls = $this->sitemapUrls($root, $route);
        $defaultUrl = $urls['lv'] ?? null;

        if (!\is_string($defaultUrl)) {
            throw new RuntimeException('The default locale URL is missing from the sitemap.');
        }

        foreach ($urls as $localeUrl) {
            $url = $this->createElement($dom, 'url');
            $loc = $this->createElement($dom, 'loc');
            $loc->appendChild($dom->createTextNode($localeUrl));
            $url->appendChild($loc);

            foreach ($urls as $code => $alternateUrl) {
                $this->appendAlternateLink($dom, $url, $code, $alternateUrl);
            }

            $this->appendAlternateLink($dom, $url, 'x-default', $defaultUrl);
            $urlset->appendChild($url);
        }
    }

    /**
     * @return array<string, string>
     */
    private function sitemapUrls(string $root, string $route): array
    {
        $urls = [];

        foreach (self::LOCALES as $locale) {
            $urls[$locale] = $root.$this->router->generate($route, ['_locale' => $locale]);
        }

        return $urls;
    }

    private function appendAlternateLink(DOMDocument $dom, DOMElement $url, string $hreflang, string $href): void
    {
        $link = $this->createElementNS($dom, 'http://www.w3.org/1999/xhtml', 'xhtml:link');
        $link->setAttribute('rel', 'alternate');
        $link->setAttribute('hreflang', $hreflang);
        $link->setAttribute('href', $href);
        $url->appendChild($link);
    }

    private function createElement(DOMDocument $dom, string $name): DOMElement
    {
        $element = $dom->createElement($name);

        if (!$element instanceof DOMElement) {
            throw new RuntimeException(\sprintf('Unable to create the "%s" XML element.', $name));
        }

        return $element;
    }

    private function createElementNS(DOMDocument $dom, string $namespace, string $name): DOMElement
    {
        $element = $dom->createElementNS($namespace, $name);

        if (!$element instanceof DOMElement) {
            throw new RuntimeException(\sprintf('Unable to create the "%s" XML element.', $name));
        }

        return $element;
    }

    private function copyAssets(string $dist): void
    {
        $manifestPath = $this->projectDir.'/var/assets/manifest.json';

        if (!is_file($manifestPath)) {
            throw new RuntimeException('The asset manifest is missing. Run "php bin/console asset-map:compile" first.');
        }

        $manifest = json_decode((string) file_get_contents($manifestPath), true, 512, \JSON_THROW_ON_ERROR);

        if (!\is_array($manifest)) {
            throw new RuntimeException('The asset manifest is invalid.');
        }

        foreach ($manifest as $publicPath) {
            $this->copyAsset($dist, $publicPath);
        }

        $this->filesystem->dumpFile($dist.'/.nojekyll', '');
    }

    private function copyAsset(string $dist, mixed $publicPath): void
    {
        if (!\is_string($publicPath) || !str_starts_with($publicPath, '/assets/')) {
            return;
        }

        $source = $this->projectDir.'/public'.$publicPath;

        if (!is_file($source)) {
            throw new RuntimeException(\sprintf('Compiled asset is missing: %s', $source));
        }

        $this->filesystem->copy($source, $dist.$publicPath);
    }
}
