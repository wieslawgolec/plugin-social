<?php

declare(strict_types=1);

namespace MauticPlugin\MauticSocialBundle\Form\Type;

use Symfony\Component\Form\AbstractType;
use Symfony\Component\Form\Extension\Core\Type\TextType;
use Symfony\Component\Form\FormBuilderInterface;

/**
 * @extends AbstractType<array<mixed>>
 */
final class MastodonMonitorType extends AbstractType
{
    public function buildForm(FormBuilderInterface $builder, array $options): void
    {
        $builder->add('tag', TextType::class, [
            'label'      => 'mautic.social.monitoring.mastodon.tag',
            'label_attr' => ['class' => 'control-label'],
            'attr'       => [
                'class'    => 'form-control',
                'tooltip'  => 'mautic.social.monitoring.mastodon.tag.tooltip',
                'preaddon' => 'symbol-hashtag',
            ],
        ]);
    }

    public function getBlockPrefix(): string
    {
        return 'mastodon';
    }
}
