<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Dto\VideoOutput;
use App\Entity\MediaObject;
use App\Enum\VideoTypeEnum;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Attribute\MapQueryParameter;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\ServiceUnavailableHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;

#[Route('/api/funny', priority: 1)]
#[IsGranted('ROLE_USER')]
class FunnyController extends AbstractController
{
    public function __construct(
        private readonly HttpClientInterface $httpClient,
        private readonly CacheInterface $cache,
        #[Autowire(env: 'FUNNY_URL')]
        private readonly string $funnyUrl,
        #[Autowire(env: 'FUNNY_USER_EMAIL')]
        private readonly string $funnyUserEmail,
        #[Autowire(env: 'FUNNY_USER_PASSWORD')]
        private readonly string $funnyUserPassword,
        #[Autowire(env: 'FUNNY_AWS')]
        private readonly string $funnyAws,
        private readonly LoggerInterface $logger,
    ) {
    }

    #[Route('/movies', name: 'api_funny_movies', methods: ['GET'])]
    public function getMovies(
        #[MapQueryParameter] int $page = 1,
        #[MapQueryParameter] int $itemsPerPage = 12,
    ): JsonResponse {
        $page = max(1, $page);
        $itemsPerPage = min(12, max(1, $itemsPerPage));

        try {
            $data = $this->httpClient->request('GET', $this->funnyUrl . '/movies/poster', [
                'auth_bearer' => $this->getToken(),
                'headers' => ['Accept' => 'application/ld+json'],
                'query' => [
                    'page' => $page,
                    'itemsPerPage' => $itemsPerPage,
                ],
                'timeout' => 10,
            ])->toArray();

            if (!isset($data['hydra:member']) || !isset($data['hydra:totalItems'])) {
                throw new HttpException(Response::HTTP_BAD_GATEWAY);
            }

            $videos = [];
            foreach ($data['hydra:member'] as $movie) {
                $photo = null;
                if (isset($movie['poster'])) {
                    $photo = (new MediaObject())
                        ->setName($this->funnyAws . '/' . $movie['poster']['imageName']);
                }

                $videos[] = new VideoOutput(
                    id: (string) $movie['id'],
                    title: $movie['title'],
                    photo: $photo,
                );
            }

            $response = [
                'member' => $videos,
                'totalItems' => $data['hydra:totalItems']
            ];

            return $this->json($response);
        } catch (ExceptionInterface $e) {
            $this->logger->error("Échec de l'appel à l'API funny", [
                'exception' => $e,
                'page' => $page,
                'itemsPerPage' => $itemsPerPage,
            ]);

            throw new ServiceUnavailableHttpException(null, 'Service indisponible', $e);
        }
    }

    private function getToken(): string
    {
        return $this->cache->get('funny_token', function (ItemInterface $item): string {
            // Token valable 2 h : on le garde un peu moins longtemps pour ne jamais envoyer un token expiré
            $item->expiresAfter(7000);

            $data = $this->httpClient->request('POST', $this->funnyUrl . '/auth', [
                'json' => [
                    'email' => $this->funnyUserEmail,
                    'password' => $this->funnyUserPassword,
                ],
            ])->toArray();

            return $data['token'];
        });
    }

    #[Route('/movies/{id}', name: 'api_funny_movie', methods: ['GET'])]
    public function getMovie(string $id): JsonResponse
    {
        try {
            $data = $this->httpClient->request('GET', $this->funnyUrl . '/movies/' . $id, [
                'auth_bearer' => $this->getToken(),
                'headers' => ['Accept' => 'application/ld+json'],
                'timeout' => 10,
            ])->toArray();

            return $this->json(new VideoOutput(
                id: (string) $data['id'],
                title: $data['title'],
                videoType: VideoTypeEnum::from($data['type']['name']),
                videoUrl: $data['link'],
                website: $data['url'] ?? null
            ));
        } catch (ExceptionInterface $e) {
            $this->logger->error("Échec de l'appel à l'API funny", [
                'exception' => $e
            ]);

            throw new ServiceUnavailableHttpException(null, 'Service indisponible', $e);
        }
    }
}
