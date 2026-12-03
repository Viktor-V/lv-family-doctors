<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Http;

use App\Application\Practice\MapGeoJson;
use App\Application\Practice\MapPracticeQuery;
use App\Application\Practice\PracticeListQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class PageController extends AbstractController
{
    #[Route(
        path: ['lv' => '/', 'ru' => '/ru', 'en' => '/en'],
        name: 'map',
        methods: ['GET'],
    )]
    public function map(): Response
    {
        return $this->render('pages/map.html.twig');
    }

    #[Route(path: '/data/practices-map.json', name: 'map_data', methods: ['GET'])]
    public function mapData(MapPracticeQuery $practices, MapGeoJson $geoJson): JsonResponse
    {
        return new JsonResponse($geoJson->featureCollection($practices->getAddresses()));
    }

    #[Route(
        path: ['lv' => '/about', 'ru' => '/ru/about', 'en' => '/en/about'],
        name: 'about',
        methods: ['GET'],
    )]
    public function about(): Response
    {
        return $this->render('pages/about.html.twig');
    }

    #[Route(
        path: ['lv' => '/list', 'ru' => '/ru/list', 'en' => '/en/list'],
        name: 'list',
        methods: ['GET'],
    )]
    public function list(PracticeListQuery $practices): Response
    {
        return $this->render('pages/list.html.twig', [
            'regions' => $practices->getRegions(),
        ]);
    }

    #[Route('/404.html', name: 'not_found', methods: ['GET'])]
    public function notFound(): Response
    {
        return $this->render('pages/404.html.twig');
    }

    #[Route('/map', name: 'map_legacy', methods: ['GET'])]
    public function mapLegacy(): RedirectResponse
    {
        return $this->redirectToRoute('map', [], Response::HTTP_MOVED_PERMANENTLY);
    }
}
