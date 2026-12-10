<?php

namespace MauticPlugin\MauticSocialBundle\Model;

use Mautic\CoreBundle\Model\FormModel;
use Mautic\PluginBundle\Helper\IntegrationHelper;
use MauticPlugin\MauticSocialBundle\Entity\Monitoring;
use MauticPlugin\MauticSocialBundle\Entity\MonitoringRepository;
use MauticPlugin\MauticSocialBundle\Event as Events;
use MauticPlugin\MauticSocialBundle\Form\Type\BlueskyMonitorType;
use MauticPlugin\MauticSocialBundle\Form\Type\MastodonMonitorType;
use MauticPlugin\MauticSocialBundle\Form\Type\MonitoringType;
use MauticPlugin\MauticSocialBundle\Form\Type\RedditMonitorType;
use MauticPlugin\MauticSocialBundle\Form\Type\TikTokMonitorType;
use MauticPlugin\MauticSocialBundle\Form\Type\TwitchMonitorType;
use MauticPlugin\MauticSocialBundle\Form\Type\TwitterHashtagType;
use MauticPlugin\MauticSocialBundle\Form\Type\TwitterMentionType;
use MauticPlugin\MauticSocialBundle\Form\Type\YouTubeMonitorType;
use MauticPlugin\MauticSocialBundle\Form\Type\YelpMonitorType;
use MauticPlugin\MauticSocialBundle\SocialEvents;
use Symfony\Component\Form\FormFactoryInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Contracts\EventDispatcher\Event;
use Symfony\Contracts\Service\Attribute\Required;

/**
 * @extends FormModel<Monitoring>
 */
final class MonitoringModel extends FormModel
{
    private MonitoringRepository $monitoringRepository;

    private IntegrationHelper $integrationHelper;

    #[Required]
    public function autowireMonitoringModel(
        MonitoringRepository $monitoringRepository,
        IntegrationHelper $integrationHelper,
    ): void {
        $this->monitoringRepository = $monitoringRepository;
        $this->integrationHelper = $integrationHelper;
    }

    /**
     * Network types available in the monitoring UI.
     * Keys are stored on the Monitoring entity as networkType.
     * 'integration' is the Integration name used to decide whether the type is offered.
     *
     * @var array<string, array{label: string, form: class-string, integration: string}>
     */
    private array $networkTypes = [
        'twitter_handle' => [
            'label'       => 'mautic.social.monitoring.type.list.twitter.handle',
            'form'        => TwitterMentionType::class,
            'integration' => 'Twitter',
        ],
        'twitter_hashtag' => [
            'label'       => 'mautic.social.monitoring.type.list.twitter.hashtag',
            'form'        => TwitterHashtagType::class,
            'integration' => 'Twitter',
        ],
        'mastodon' => [
            'label'       => 'mautic.social.monitoring.type.list.mastodon',
            'form'        => MastodonMonitorType::class,
            'integration' => 'Mastodon',
        ],
        'bluesky' => [
            'label'       => 'mautic.social.monitoring.type.list.bluesky',
            'form'        => BlueskyMonitorType::class,
            'integration' => 'Bluesky',
        ],
        'reddit' => [
            'label'       => 'mautic.social.monitoring.type.list.reddit',
            'form'        => RedditMonitorType::class,
            'integration' => 'Reddit',
        ],
        'youtube' => [
            'label'       => 'mautic.social.monitoring.type.list.youtube',
            'form'        => YouTubeMonitorType::class,
            'integration' => 'YouTube',
        ],
        'yelp' => [
            'label'       => 'mautic.social.monitoring.type.list.yelp',
            'form'        => YelpMonitorType::class,
            'integration' => 'Yelp',
        ],
        'twitch' => [
            'label'       => 'mautic.social.monitoring.type.list.twitch',
            'form'        => TwitchMonitorType::class,
            'integration' => 'Twitch',
        ],
        'tiktok' => [
            'label'       => 'mautic.social.monitoring.type.list.tiktok',
            'form'        => TikTokMonitorType::class,
            'integration' => 'TikTok',
        ],
    ];

    /**
     * @param object      $entity
     * @param string|null $action
     * @param mixed[]     $options
     */
    public function createForm($entity, FormFactoryInterface $formFactory, $action = null, $options = []): FormInterface
    {
        if (!$entity instanceof Monitoring) {
            throw new MethodNotAllowedHttpException(['Monitoring']);
        }

        if (!empty($action)) {
            $options['action'] = $action;
        }

        return $formFactory->create(MonitoringType::class, $entity, $options);
    }

    /**
     * Get a specific entity or generate a new one if id is empty.
     */
    public function getEntity($id = null): ?Monitoring
    {
        return $id ? parent::getEntity($id) : new Monitoring();
    }

    /**
     * @throws MethodNotAllowedHttpException
     */
    protected function dispatchEvent($action, &$entity, $isNew = false, ?Event $event = null): ?Event
    {
        if (!$entity instanceof Monitoring) {
            throw new MethodNotAllowedHttpException(['Monitoring']);
        }

        switch ($action) {
            case 'pre_save':
                $name = SocialEvents::MONITOR_PRE_SAVE;
                break;
            case 'post_save':
                $name = SocialEvents::MONITOR_POST_SAVE;
                break;
            case 'pre_delete':
                $name = SocialEvents::MONITOR_PRE_DELETE;
                break;
            case 'post_delete':
                $name = SocialEvents::MONITOR_POST_DELETE;
                break;
            default:
                return null;
        }

        if ($this->dispatcher->hasListeners($name)) {
            if (!$event instanceof Event) {
                $event = new Events\SocialEvent($entity, $isNew);
            }

            $this->dispatcher->dispatch($event, $name);

            return $event;
        }

        return null;
    }

    /**
     * @param Monitoring $monitoringEntity
     * @param bool       $unlock
     */
    public function saveEntity($monitoringEntity, $unlock = true): void
    {
        // we're editing an existing record
        if (!$monitoringEntity->isNew()) {
            // increase the revision
            $revision = $monitoringEntity->getRevision();
            ++$revision;
            $monitoringEntity->setRevision($revision);
        } // is new
        else {
            $now = new \DateTime();
            $monitoringEntity->setDateAdded($now);
        }

        parent::saveEntity($monitoringEntity, $unlock);
    }

    public function getRepository(): MonitoringRepository
    {
        return $this->monitoringRepository;
    }

    public function getPermissionBase(): string
    {
        return 'mauticSocial:monitoring';
    }

    /**
     * Network types whose integration is published (or all if helper is unavailable).
     *
     * @return string[]
     */
    public function getNetworkTypes(): array
    {
        $types = [];
        foreach ($this->networkTypes as $type => $data) {
            $integrationName = $data['integration'] ?? null;
            if ($integrationName && !$this->isIntegrationPublished($integrationName)) {
                continue;
            }
            $types[$type] = $data['label'];
        }

        return $types;
    }

    /**
     * @param string $type
     *
     * @return string|null
     */
    public function getFormByType($type)
    {
        return array_key_exists($type, $this->networkTypes) ? $this->networkTypes[$type]['form'] : null;
    }

    private function isIntegrationPublished(string $name): bool
    {
        try {
            $integration = $this->integrationHelper->getIntegrationObject($name);
        } catch (\Throwable) {
            return false;
        }

        if (!$integration) {
            return false;
        }

        $settings = $integration->getIntegrationSettings();

        return $settings && $settings->isPublished();
    }
}
