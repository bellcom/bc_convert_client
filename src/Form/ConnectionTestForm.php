<?php

declare(strict_types=1);

namespace Drupal\bc_convert_client\Form;

use Drupal\bc_convert_client\Service\ConvertClient;
use Drupal\Core\Form\FormBase;
use Drupal\Core\Form\FormStateInterface;
use Drupal\Core\Url;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Runs an explicit authenticated connection check with the saved settings.
 */
final class ConnectionTestForm extends FormBase {

  public function __construct(protected ConvertClient $connection) {}

  public static function create(ContainerInterface $container): static {
    return new static($container->get('bc_convert_client.connection'));
  }

  public function getFormId(): string {
    return 'bc_convert_client_connection_test';
  }

  public function buildForm(array $form, FormStateInterface $form_state): array {
    $form['description'] = ['#plain_text' => $this->t('Test the saved server URL and private API token. No document is sent.')];
    $form['actions'] = ['#type' => 'actions'];
    $form['actions']['submit'] = ['#type' => 'submit', '#value' => $this->t('Test connection'), '#button_type' => 'primary'];
    $form['actions']['cancel'] = ['#type' => 'link', '#title' => $this->t('Back'), '#url' => Url::fromRoute('bc_convert_client.settings')];
    return $form;
  }

  public function submitForm(array &$form, FormStateInterface $form_state): void {
    try {
      $status = $this->connection->status();
      $this->messenger()->addStatus($this->t('Authenticated as @client. API version: @version.', ['@client' => $status['client_id'], '@version' => $status['api_version']]));
      if (!$status['conversion_available']) {
        $this->messenger()->addWarning($this->t('The conversion worker is not connected yet.'));
      }
    }
    catch (\Exception) {
      $this->messenger()->addError($this->t('The connection test failed. Check the saved URL, private token and server status.'));
    }
    $form_state->setRedirect('bc_convert_client.settings');
  }

}
