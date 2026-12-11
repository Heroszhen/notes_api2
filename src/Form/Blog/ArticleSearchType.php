<?php

declare(strict_types=1);

namespace App\Form\Blog;

use App\Form\SearchBarType;
use App\Model\Blog\ArticleSearchModel;
use App\Repository\Blog\CategoryRepository;
use Symfony\Component\Form\Extension\Core\Type\ChoiceType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ArticleSearchType extends SearchBarType
{
    public function __construct(
        private readonly CategoryRepository $categoryRepository,
    ) {
    }

    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        parent::buildForm($builder, $options);

        $choices = [];
        foreach ($this->categoryRepository->findBy([], ['name' => 'ASC']) as $category) {
            $choices[$category->getName()] = $category->getId();
        }

        $builder->add('categories', ChoiceType::class, [
            'label' => 'Catégories',
            'label_attr' => ['class' => 'form-label'],
            'choices' => $choices,
            'choice_attr' => fn () => ['class' => 'form-check-input'],
            'multiple' => true,
            'required' => false,
            'autocomplete' => true,
        ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        parent::configureOptions($resolver);

        $resolver->setDefaults([
            'data_class' => ArticleSearchModel::class,
        ]);
    }

    protected function getPlaceholder(): string
    {
        return 'Rechercher par titre';
    }
}
