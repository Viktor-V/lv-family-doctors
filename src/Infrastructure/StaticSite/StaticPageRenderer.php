<?php

declare(strict_types=1);

namespace App\Infrastructure\StaticSite;

use App\Infrastructure\Html\HtmlMinifier;
use RuntimeException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final readonly class StaticPageRenderer
{
    public function __construct(
        private HttpKernelInterface $httpKernel,
        private HtmlMinifier $htmlMinifier,
        #[Autowire(param: 'kernel.project_dir')]
        private string $projectDir,
    ) {
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    public function render(string $url, array $config, string $route, string $locale): string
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
        $response = $this->httpKernel->handle($request);
        $content = $response->getContent();

        if ($content === false || $response->getStatusCode() !== Response::HTTP_OK) {
            throw new RuntimeException(\sprintf('Unable to build "%s" (%s).', $route, $locale));
        }

        if (str_contains($content, 'sfwdt') || str_contains($content, 'Symfony-Debug-Toolbar')) {
            throw new RuntimeException(\sprintf('Debug toolbar leaked into "%s" (%s).', $route, $locale));
        }

        return $this->htmlMinifier->minify($content);
    }

    public function relativePath(string $url, string $baseUrl): string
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
}
