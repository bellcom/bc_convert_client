<?php

declare(strict_types=1);

namespace Drupal\bc_convert_client\Form;

use Drupal\bc_convert_client\Service\ConvertClient;
use Drupal\Core\Form\ConfigFormBase;
use Drupal\Core\Form\FormStateInterface;

/**
 * Stores only the public API origin in Drupal configuration.
 */
final class SettingsForm extends ConfigFormBase {

  public function getFormId(): string {
    return 'bc_convert_client_settings_form';
  }

  protected function getEditableConfigNames(): array {
    return ['bc_convert_client.settings'];
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['base_url'] = [
      '#type' => 'url',
      '#title' => $this->t('BC Convert server URL'),
      '#default_value' => $this->config('bc_convert_client.settings')->get('base_url'),
      '#required' => TRUE,
      '#description' => $this->t('HTTPS base URL, without the API path. The API token is read from the private file configured in settings.php.'),
    ];
    return parent::buildForm($form, $form_state);
  }

  public function validateForm(array &$form, FormStateInterface $form_state): void {
    try {
      $form_state->setValue('base_url', ConvertClient::normalizeBaseUrl((string) $form_state->getValue('base_url')));
    }
    catch (\InvalidArgumentException) {
      $form_state->setErrorByName('base_url', $this->t('Use an HTTPS base URL without credentials, query or fragment.'));
    }
    parent::validateForm($form, $form_state);
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    $this->config('bc_convert_client.settings')->set('base_url', $form_state->getValue('base_url'))->save();
    parent::submitForm($form, $form_state);
  }

}
