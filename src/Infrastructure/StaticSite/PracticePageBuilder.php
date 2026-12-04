<?php

declare(strict_types=1);

namespace App\Infrastructure\StaticSite;

use App\Application\Practice\PracticeListQuery;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Routing\RouterInterface;

final readonly class PracticePageBuilder
{
    public function __construct(
        private RouterInterface $router,
        private Filesystem $filesystem,
        private StaticPageRenderer $renderer,
        private PracticeListQuery $practices,
    ) {
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    public function build(array $config, string $dist): int
    {
        $count = 0;

        foreach ($this->practiceIds() as $id) {
            $count += $this->buildPractice($id, $config, $dist);
        }

        return $count;
    }

    /**
     * @return list<int>
     */
    private function practiceIds(): array
    {
        $ids = [];

        foreach ($this->practices->getRegions() as $region) {
            foreach ($region->groups as $group) {
                foreach ($group->practices as $practice) {
                    $ids[] = $practice->id;
                }
            }
        }

        return $ids;
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function buildPractice(int $id, array $config, string $dist): int
    {
        $count = 0;

        foreach (['lv', 'ru', 'en'] as $locale) {
            $this->buildPracticeLocale($id, $locale, $config, $dist);
            ++$count;
        }

        return $count;
    }

    /**
     * @param array{output: string, baseUrl: string, host: string, scheme: string} $config
     */
    private function buildPracticeLocale(int $id, string $locale, array $config, string $dist): void
    {
        $url = $this->router->generate('practice', ['_locale' => $locale, 'id' => $id]);
        $content = $this->renderer->render($url, $config, 'practice', $locale);
        $relativePath = $this->renderer->relativePath($url, $config['baseUrl']);
        $target = $dist.($relativePath === '/' ? '/index.html' : $relativePath.'/index.html');

        $this->filesystem->dumpFile($target, $content);
    }
}
