<?php

namespace App\Controller;

use App\Entity\Measurement;
use App\Service\WeatherUtil;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\Routing\Attribute\Route;

final class WeatherApiController extends AbstractController
{
    public function __construct(
        private WeatherUtil $weatherUtil
    ) {
    }

    #[Route('/api/v1/weather', name: 'app_weather_api')]
    public function index(
        #[MapQueryParameter] string $country,
        #[MapQueryParameter] string $city,
        #[MapQueryParameter] string $format = 'json',
        #[MapQueryParameter('twig')] bool $twig = false,
    ): Response
    {
        $format = strtolower($format);

        if (!in_array($format, ['json', 'csv'])) {
            return $this->json(['error' => 'Invalid format. Supported formats are json and csv.'], 400);
        }

        $measurements = $this->weatherUtil->getWeatherForCountryAndCity($country, $city);

        if ($twig) {
            $template = $format === 'json' ? 'weather_api/index.json.twig' : 'weather_api/index.csv.twig';

            $response = $this->render($template, [
                'country' => $country,
                'city' => $city,
                'measurements' => $measurements,
            ]);

            if ($format === 'json') {
                $response->headers->set('Content-Type', 'application/json');
            } else {
                $response->headers->set('Content-Type', 'text/csv');
            }

            return $response;
        }

        if ($format === 'json') {
            return $this->json([
                'country' => $country,
                'city' => $city,
                'measurements' => array_map(fn(Measurement $m) => [
                    'date' => $m->getDate()->format('Y-m-d'),
                    'celsius' => $m->getTemperature(),
                    'fahrenheit' => $m->getFahrenheit(),
                ], $measurements),
            ]);
        }

        $lines = [
            implode(',', ['city', 'country', 'date', 'celsius', 'fahrenheit']),
        ];

        foreach ($measurements as $measurement) {
            $lines[] = implode(',', [
                $city,
                $country,
                $measurement->getDate()->format('Y-m-d'),
                $measurement->getTemperature(),
                $measurement->getFahrenheit(),
            ]);
        }

        return new Response(implode("\n", $lines), Response::HTTP_OK, ['Content-Type' => 'text/csv']);
    }
}
