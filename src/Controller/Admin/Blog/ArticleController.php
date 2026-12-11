<?php

declare(strict_types=1);

namespace App\Controller\Admin\Blog;

use App\Controller\AbstractMainController;
use App\Entity\Blog\Article;
use App\Form\Blog\ArticleSearchType;
use App\Form\Blog\ArticleType;
use App\Model\Blog\ArticleSearchModel;
use App\Repository\Blog\ArticleRepository;
use Doctrine\ORM\EntityManagerInterface;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Component\Security\Http\Attribute\IsGranted;

#[Route('/admin/blog/articles')]
#[IsGranted('ROLE_ADMIN')]
final class ArticleController extends AbstractMainController
{
    public function __construct(
        private readonly ArticleRepository $articleRepository,
        private readonly PaginatorInterface $paginator,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    #[Route('', name: 'app_admin_blog_articles', methods: ['GET'])]
    public function index(Request $request): Response
    {
        $openedForm = false;
        $qb = $this->articleRepository->findBySearchForm();

        $searchModel = new ArticleSearchModel();
        $form = $this->createForm(ArticleSearchType::class, $searchModel);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $openedForm = true;
            $qb = $this->articleRepository->findBySearchForm($searchModel);
        }

        $articles = $this->paginator->paginate(
            $qb,
            $request->query->getInt('page', 1),
            20,
            [
                'defaultSortFieldName' => 'article.createdAt',
                'defaultSortDirection' => 'desc',
                'sortFieldAllowList' => ['article.createdAt', 'article.title', 'category.name'],
            ]
        );

        $request->getSession()->set('app_admin_blog_articles_url', $request->getUri());

        return $this->render('admin/blog/article/index.html.twig', [
            'articles' => $articles,
            'openedForm' => $openedForm,
            'form' => $form,
        ]);
    }

    #[Route('/edit/{id}', name: 'app_admin_edit_blog_article', defaults: ['id' => null], requirements: ['id' => Requirement::UUID], methods: ['GET', 'POST'])]
    public function editVideo(Request $request, ?string $id): Response
    {
        $isCreated = true;
        if (null === $id) {
            $article = new Article();
        } else {
            $article = $this->articleRepository->find($id);

            if (!$article instanceof Article) {
                return $this->getRedirectionUrl($request, 'app_admin_blog_articles');
            }

            $isCreated = false;
        }

        $form = $this->createForm(ArticleType::class, $article);
        $form->handleRequest($request);
        if ($form->isSubmitted() && $form->isValid()) {
            $this->entityManager->persist($article);
            $this->entityManager->flush();

            $this->addFlash('success', 'Enregistré avec succès');

            if (true === $isCreated) {
                return $this->getRedirectionUrl($request, 'app_admin_blog_articles');
            }
        }

        return $this->render('admin/blog/article/edit.html.twig', [
            'form' => $form,
            'article' => $article,
        ]);
    }
}
