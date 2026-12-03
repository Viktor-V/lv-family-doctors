<?php

declare(strict_types=1);

namespace App\Infrastructure\Delivery\Http;

use App\Application\Practice\PracticeListQuery;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\UX\Map\Bridge\Leaflet\LeafletOptions;
use Symfony\UX\Map\Bridge\Leaflet\Option\TileLayer;
use Symfony\UX\Map\Map;
use Symfony\UX\Map\Point;

final class PageController extends AbstractController
{
    #[Route(
        path: ['lv' => '/', 'ru' => '/ru', 'en' => '/en'],
        name: 'map',
        methods: ['GET'],
    )]
    public function map(): Response
    {
        $map = new Map()
            ->center(new Point(56.8796, 24.6032))
            ->zoom(7)
            ->minZoom(6)
            ->maxZoom(14)
            ->options(new LeafletOptions()->tileLayer(new TileLayer(
                url: 'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
                attribution: '&copy; <a href="https://www.openstreetmap.org/copyright">OpenStreetMap</a> contributors',
                options: ['maxZoom' => 19],
            )));

        return $this->render('pages/map.html.twig', ['map' => $map]);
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
