<?php

declare(strict_types=1);

namespace App\Command;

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
        if (!\is_string($output) || '' === $output) {
            throw new \InvalidArgumentException('The output directory must be a non-empty string.');
        }

        $baseUrl = $this->optionString($input, 'base-url', '');
        if ('' !== $baseUrl && !str_starts_with($baseUrl, '/')) {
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
        $content = $this->responseContent($response, $route, $locale);
        $relativePath = $this->relativePath($url, $config['baseUrl']);
        $target = $dist.('/' === $relativePath ? '/index.html' : $relativePath.'/index.html');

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
        $content = $this->responseContent($response, 'not_found', 'lv');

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

        if (false === $content || Response::HTTP_OK !== $response->getStatusCode()) {
            throw new \RuntimeException(\sprintf('Unable to build "%s" (%s).', $route, $locale));
        }

        if (str_contains($content, 'sfwdt') || str_contains($content, 'Symfony-Debug-Toolbar')) {
            throw new \RuntimeException(\sprintf('Debug toolbar leaked into "%s" (%s).', $route, $locale));
        }

        return $content;
    }

    private function relativePath(string $url, string $baseUrl): string
    {
        $path = parse_url($url, \PHP_URL_PATH);

        if (!\is_string($path)) {
            $path = '/';
        }

        if ('' !== $baseUrl && str_starts_with($path, $baseUrl)) {
            $path = substr($path, \strlen($baseUrl));
        }

        return '/'.trim($path, '/');
    }

    private function copyAssets(string $dist): void
    {
        $assets = $this->projectDir.'/public/assets';

        if (!$this->filesystem->exists($assets)) {
            throw new \RuntimeException('public/assets is missing. Run "php bin/console asset-map:compile" first.');
        }

        $this->filesystem->mirror($assets, $dist.'/assets');
        $this->filesystem->dumpFile($dist.'/.nojekyll', '');
    }
}
