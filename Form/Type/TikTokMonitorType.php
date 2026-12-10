<?php

declare(strict_types=1);

namespace MauticPlugin\MauticSocialBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\IntegerType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * @extends AbstractType<array<mixed>>
 */
final class TikTokMonitorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('limit', IntegerType::class, [
            'label'      => 'mautic.social.monitoring.tiktok.limit',
            'label_attr' => ['class' => 'control-label'],
            'attr'       => [
                'class'   => 'form-control',
                'tooltip' => 'mautic.social.monitoring.tiktok.limit.tooltip',
            ],
            'required' => false,
            'data'     => 20,
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'tiktok';
    }
}
