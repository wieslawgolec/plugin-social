<?php

declare(strict_types=1);

namespace MauticPlugin\MauticSocialBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * @extends AbstractType<array<mixed>>
 */
final class YelpMonitorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('term', TextType::class, [
            'label'      => 'mautic.social.monitoring.yelp.term',
            'label_attr' => ['class' => 'control-label'],
            'attr'       => [
                'class'   => 'form-control',
                'tooltip' => 'mautic.social.monitoring.yelp.term.tooltip',
            ],
        ]);

        $builder->add('location', TextType::class, [
            'label'      => 'mautic.social.monitoring.yelp.location',
            'label_attr' => ['class' => 'control-label'],
            'attr'       => [
                'class'   => 'form-control',
                'tooltip' => 'mautic.social.monitoring.yelp.location.tooltip',
            ],
            'required' => false,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'yelp';
    }
}
