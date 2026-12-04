<?php

declare(strict_types=1);

namespace App\Tests\Infrastructure\Delivery\Http;

use App\Application\Practice\PracticeListQuery;
use PHPUnit\Framework\Attributes\Test;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;
use Symfony\Component\DomCrawler\Crawler;
use Symfony\Component\HttpFoundation\Response;

final class PageUrlTest extends WebTestCase
{
    #[Test]
    public function itUsesTrailingSlashesInCanonicalAndAlternateUrls(): void
    {
        $client = self::createClient();
        $practices = self::getContainer()->get(PracticeListQuery::class);
        $regions = $practices->getRegions();
        $practice = $regions[0]->groups[0]->practices[0] ?? null;

        self::assertNotNull($practice);
        $id = $practice->id;

        $client->request('GET', '/arsts/'.$id);
        self::assertResponseStatusCodeSame(Response::HTTP_MOVED_PERMANENTLY);
        self::assertResponseRedirects('/arsts/'.$id.'/');

        $crawler = $client->request('GET', '/arsts/'.$id.'/');
        self::assertResponseIsSuccessful();

        self::assertSame(
            'http://localhost/arsts/'.$id.'/',
            $crawler->filter('link[rel="canonical"]')->attr('href'),
        );

        $alternates = [];

        $links = $crawler->filter('link[rel="alternate"][hreflang]')->each(
            static fn (Crawler $link): array => [
                'hreflang' => (string) $link->attr('hreflang'),
                'href' => (string) $link->attr('href'),
            ],
        );

        foreach ($links as $link) {
            $alternates[$link['hreflang']] = $link['href'];
        }

        self::assertSame([
            'lv' => 'http://localhost/arsts/'.$id.'/',
            'ru' => 'http://localhost/ru/arsts/'.$id.'/',
            'en' => 'http://localhost/en/doctor/'.$id.'/',
        ], $alternates);
    }
}
