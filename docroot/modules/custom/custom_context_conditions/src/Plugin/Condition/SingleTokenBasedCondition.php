<?php

namespace Drupal\custom_context_conditions\Plugin\Condition;

use Drupal\Core\Condition\ConditionPluginBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\Core\Utility\Token;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a 'Single Token Based Condition' condition.
 *
 * @Condition(
 *   id = "single_token_based_condition",
 *   label = @Translation("Single Token Based"),
 * )
 */
class SingleTokenBasedCondition extends ConditionPluginBase implements ContainerFactoryPluginInterface {
  /**
   * Token service.
   *
   * @var \Drupal\Core\Utility\Token
   */
  protected $token;

  /**
   * Creates a new EntityField instance.
   *
   * @param array $configuration
   *   The plugin configuration, i.e. an array with configuration values keyed
   *   by configuration option name. The special key 'context' may be used to
   *   initialize the defined contexts by setting it to an array of context
   *   values keyed by context names.
   * @param string $plugin_id
   *   The plugin_id for the plugin instance.
   * @param mixed $plugin_definition
   *   The plugin implementation definition.
   * @param \Drupal\Core\Utility\Token $token
   *   Token manager.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, Token $token) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->token = $token;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('token')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function buildConfigurationForm(array $form, FormStateInterface $form_state) {

    $form['token'] = [
      '#title' => $this->t('Token'),
      '#type' => 'textfield',
      '#required' => TRUE,
      '#default_value' => $this->configuration['token'],
    ];

    $form['token_state'] = [
      '#title' => $this->t('Token state'),
      '#type' => 'select',
      '#required' => TRUE,
      '#options' => [
        'filled'   => $this->t('Filled or not empty'),
        'empty' => $this->t('Empty'),
        'value' => $this->t('Value is Equal To'),
        'greater' => $this->t('Value is Greater than'),
        'less' => $this->t('Value is Less than'),
        'greaterthanequalto' => $this->t('Value is Greater than or Equal To'),
        'lessthanequalto' => $this->t('Value is  Less than or Equal To'),
        'token_not_exists' => $this->t('Token not exists'),
      ],
      '#description' => $this->t('State of token to evaluate.'),
      '#default_value' => $this->configuration['token_state'],
    ];

    $form['token_value'] = [
      '#type' => 'textarea',
      '#title' => $this->t('Token value'),
      '#description' => $this->t('Put each token value on a separate line. The condition will pass if <em>any</em> of the contexts are match.'),
      '#default_value' => $this->configuration['token_value'],
      '#states' => [
        'visible' => [
          ':input[name*="token_state"]' => [
            ['value' => 'value'],
            ['value' => 'greater'],
            ['value' => 'less'],
            ['value' => 'greaterthanequalto'],
            ['value' => 'lessthanequalto'],
          ],
        ],
      ],
    ];

    return parent::buildConfigurationForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function submitConfigurationForm(array &$form, FormStateInterface $form_state) {
    $this->setConfiguration($form_state->getValues());
    parent::submitConfigurationForm($form, $form_state);
  }

  /**
   * {@inheritdoc}
   */
  public function evaluate() {
    if (!empty($this->configuration['token'])) {
      $tokenValue = $this->token->replace($this->configuration['token']);
      $is_isset = isset($tokenValue) ? TRUE : FALSE;
      $is_empty = empty($this->token->replace($this->configuration['token'])) ? TRUE : FALSE;
      $token_not_exists = $tokenValue == $this->configuration['token'] ? TRUE : FALSE;
      // Token does not exists.
      if ($this->configuration['token_state'] == 'token_not_exists' && $token_not_exists) {
        return TRUE;
      }
      // Token value is empty.
      if ($this->configuration['token_state'] == 'empty' && $is_empty) {
        return TRUE;
      }

      // Token value is not empty.
      if ($this->configuration['token_state'] == 'filled' && $is_isset && !$is_empty) {
        return TRUE;
      }
      // Token value matches given value.
      if ($this->configuration['token_state'] == 'value' && $is_isset && !$is_empty) {
        // Control value in available values.
        $tokenValues = array_map('trim', explode("\n", $this->configuration['token_value']));
        if (!empty($tokenValues)) {
          $returnValue = FALSE;
          foreach ($tokenValues as $tokenValue) {
            if ($this->token->replace($this->configuration['token']) == $tokenValue) {
              $returnValue = TRUE;
              break;
            }
          }
          if ($returnValue) {
            return TRUE;
          }
        }
      }

      // Token value checkes greater value.
      if ($this->configuration['token_state'] == 'greater' && $is_isset && !$is_empty) {
        // Control value in available values.
        $tokenValues = array_map('trim', explode("\n", $this->configuration['token_value']));
        if (!empty($tokenValues)) {
          $returnValue = FALSE;
          foreach ($tokenValues as $tokenValue) {
            if ($this->token->replace($this->configuration['token']) > $tokenValue) {
              $returnValue = TRUE;
              break;
            }
          }
          if ($returnValue) {
            return TRUE;
          }
        }
      }

      // Token value checkes less value.
      if ($this->configuration['token_state'] == 'less' && $is_isset && !$is_empty) {
        // Control value in available values.
        $tokenValues = array_map('trim', explode("\n", $this->configuration['token_value']));
        if (!empty($tokenValues)) {
          $returnValue = FALSE;
          foreach ($tokenValues as $tokenValue) {
            if ($this->token->replace($this->configuration['token']) < $tokenValue) {
              $returnValue = TRUE;
              break;
            }
          }
          if ($returnValue) {
            return TRUE;
          }
        }
      }

      // Token value checkes greater than equal value.
      if ($this->configuration['token_state'] == 'greaterthanequalto' && $is_isset) {
        // Control value in available values.
        $tokenValues = array_map('trim', explode("\n", $this->configuration['token_value']));
        if (!empty($tokenValues)) {
          $returnValue = FALSE;
          foreach ($tokenValues as $tokenValue) {
            if ($this->token->replace($this->configuration['token']) >= $tokenValue) {
              $returnValue = TRUE;
              break;
            }
          }
          if ($returnValue) {
            return TRUE;
          }
        }
      }

      // Token value checkes less than equal value.
      if ($this->configuration['token_state'] == 'lessthanequalto' && $is_isset) {
        // Control value in available values.
        $tokenValues = array_map('trim', explode("\n", $this->configuration['token_value']));
        if (!empty($tokenValues)) {
          $returnValue = FALSE;
          foreach ($tokenValues as $tokenValue) {
            if ($this->token->replace($this->configuration['token']) <= $tokenValue) {
              $returnValue = TRUE;
              break;
            }
          }
          if ($returnValue) {
            return TRUE;
          }
        }
      }

    }

    return FALSE;
  }

  /**
   * {@inheritdoc}
   */
  public function summary() {
    return $this->t('Token based');
  }

  /**
   * {@inheritdoc}
   */
  public function defaultConfiguration() {
    return parent::defaultConfiguration() + [
      'token' => '',
      'token_state' => '',
      'token_value' => '',
    ];
  }

}
