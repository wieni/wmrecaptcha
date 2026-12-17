<?php

namespace Drupal\wmrecaptcha\Element;

use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Render\Attribute\FormElement;
use Drupal\Core\Render\Element\FormElementBase;
use Drupal\wmrecaptcha\FriendlyCaptcha as FriendlyCaptchaService;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Defines the Friendly Captcha form element.
 *
 * The widget is shown in the language of the page.
 *
 * @FormElement("friendlycaptcha")
 */
#[FormElement('friendlycaptcha')]
class FriendlyCaptcha extends FormElementBase implements ContainerFactoryPluginInterface
{
    /** @var FriendlyCaptchaService */
    protected $friendlyCaptcha;

    public static function create(
        ContainerInterface $container,
        array $configuration,
        $pluginId,
        $pluginDefinition
    ) {
        $instance = new static($configuration, $pluginId, $pluginDefinition);
        $instance->friendlyCaptcha = $container->get('wmrecaptcha.friendlycaptcha');

        return $instance;
    }

    public function getInfo()
    {
        return [
            '#input' => true,
            '#process' => [[$this, 'process']],
            '#element_validate' => [[$this, 'validate']],
        ];
    }

    public function process(array &$element)
    {
        $element['#attached']['library'][] = 'wmrecaptcha/friendlycaptcha';

        $element['widget'] = [
            '#type' => 'html_tag',
            '#tag' => 'div',
            '#attributes' => [
                'class' => ['frc-captcha'],
                'data-sitekey' => $this->friendlyCaptcha->getSiteKey(),
                'data-api-endpoint' => $this->friendlyCaptcha->getEndpoint(),
                // Every started widget is billed, so wait until the form is used.
                'data-start' => 'focus',
            ],
        ];

        $element['noscript'] = [
            '#type' => 'html_tag',
            '#tag' => 'noscript',
            '#value' => $this->t('Please enable JavaScript to submit this form.'),
        ];

        return $element;
    }

    public function validate(array &$element, FormStateInterface $formState)
    {
        $response = $formState->getUserInput()['frc-captcha-response'] ?? null;

        if (!is_string($response) || !$this->friendlyCaptcha->verify($response)) {
            $formState->setError($element, $this->t('Please complete the anti-robot verification.'));
        }
    }
}
