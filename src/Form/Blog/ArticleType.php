<?php

declare(strict_types=1);

namespace App\Form\Blog;

use App\Entity\Blog\Article;
use App\Entity\Blog\Category;
use App\Repository\Blog\CategoryRepository;
use Doctrine\ORM\QueryBuilder;
use Symfony\Bridge\Doctrine\Form\Type\EntityType;
use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextareaType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;
use Symfony\Component\OptionsResolver\OptionsResolver;

class ArticleType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder
            ->add('title', TextType::class, [
                'label' => 'Titre *',
                'attr' => ['class' => 'form-control'],
                'label_attr' => ['class' => 'form-label'],
                'required' => true,
            ])
            ->add('content', TextareaType::class, [
                'label' => 'Contenu *',
                'attr' => [
                    'class' => 'ckeditor form-control',
                    'rows' => 4,
                ],
                'label_attr' => ['class' => 'form-label'],
                'required' => true,
            ])
            ->add('category', EntityType::class, [
                'label' => 'Catégorie *',
                'attr' => ['class' => 'form-select'],
                'label_attr' => ['class' => 'form-label'],
                'class' => Category::class,
                'choice_label' => 'name',
                'autocomplete' => true,
                'required' => true,
                'placeholder' => 'Choisissez une catégorie',
                'query_builder' => fn (CategoryRepository $repository): QueryBuilder => $repository
                    ->createQueryBuilder('category')
                    ->orderBy('category.name', 'ASC'),
            ])
            ->add('link', TextareaType::class, [
                'label' => 'Site',
                'attr' => [
                    'class' => 'form-control',
                    'rows' => 1,
                ],
                'label_attr' => ['class' => 'form-label'],
                'required' => false,
            ]);
    }

    public function configureOptions(OptionsResolver $resolver): void
    {
        $resolver->setDefaults([
            'data_class' => Article::class,
        ]);
    }
}
