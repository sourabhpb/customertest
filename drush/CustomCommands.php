<?php

namespace drush;
use Acquia\Hmac\Exception\MalformedResponseException as MalformedResponseExceptionAlias;
use AcquiaCloudApi\Connector\Client;
use AcquiaCloudApi\Connector\Connector;
use AcquiaCloudApi\Endpoints\Account;
use AcquiaCloudApi\Endpoints\Applications;
use AcquiaCloudApi\Endpoints\Environments;
use drush\Commands\DrushCommands;
use Exception;
use Symfony\Component\Console\Exception\RuntimeException;
use Symfony\Component\Yaml\Yaml;


/**
 * A Drush commandfile.
 */
class CustomCommands extends DrushCommands
{

  /**
   * Cloud API client.
   *
   * @var \AcquiaCloudApi\Connector\Client
   */
  protected $cloudApiClient;
  /**
   * Cloud config dir.
   *
   * @var string
   */
  protected $cloudConfDir;
  /**
   * Cloud config filename.
   *
   * @var string
   */
  protected $cloudConfFileName;
  /**
   * Cloud config file path.
   *
   * @var string
   */
  protected $cloudConfFilePath;
  /**
   * Site alias dir.
   *
   * @var string
   */
  protected $siteAliasDir;

  /**
   * Prints a greeting to the user.
   *
   * @command site:alias-generate
   * @aliases sa-generate
   * @usage drush site:alias-generate
   *   Prints a greeting to the user.
   */
  public function generateAliases()
  {
    $this->cloudConfDir = $_SERVER['HOME'] . '/.acquia';
    $this->cloudConfFileName = 'cloud_api.conf';
    $this->cloudConfFilePath = $this->cloudConfDir . '/' . $this->cloudConfFileName;
    $this->siteAliasDir = './drush/sites';
    $cloudApiConfig = $this->loadCloudApiConfig();
    $this->setCloudApiClient($cloudApiConfig['key'], $cloudApiConfig['secret']);
    $this->say("<info>Gathering site info from Acquia Cloud.</info>");
    $applicationAdapter = new Applications($this->cloudApiClient);
    $site = $applicationAdapter->get($cloudApiConfig['appId']);
    $error = FALSE;
    try {
      $this->getSiteAliases($site);
    }
    catch (Exception $e) {
      $error = TRUE;
      $this->logger->error("Did not write aliases for $site->name. Error: " . $e->getMessage());
    }
    if (!$error) {
      $this->say("<info>Aliases were written, type 'drush sa' to see them.</info>");
    }
  }

  /**
   * Loads CloudAPI token from an user input if it doesn't exist on disk.
   *
   * @return array
   *   An array of CloudAPI token configuration.
   * @throws Exception
   */
  protected function loadCloudApiConfig() {
    if (!$config = $this->loadCloudApiConfigFile()) {
      throw new Exception("Unable to find Cloud API Config File");
    }
    return $config;
  }
  /**
   * Load existing credentials from disk.
   *
   * @return bool|array
   *   Returns credentials as array on success, or FALSE on failure.
   */
  protected function loadCloudApiConfigFile() {
    if (file_exists($this->cloudConfFilePath)) {
      return (array) json_decode(file_get_contents($this->cloudConfFilePath));
    }
    else {
      return FALSE;
    }
  }

  /**
   * Tests CloudAPI client authentication credentials.
   *
   * @param string $key
   *   The Acquia token public key.
   * @param string $secret
   *   The Acquia token secret key.
   *
   */
  protected function setCloudApiClient($key, $secret) {
    try {
      $connector = new Connector([
        'key' => $key,
        'secret' => $secret,
      ]);
      $cloud_api = Client::factory($connector);
      // We must call some method on the client to test authentication.
      $account = new Account($cloud_api);
      $account->get();
      $this->cloudApiClient = $cloud_api;
    }
    catch (MalformedResponseExceptionAlias $e) {
      if ($e->getResponse()->getStatusCode() == 403) {
        throw new RuntimeException("Invalid credentials. Failed to authenticate with Acquia Cloud API.");
      }
      else {
        throw new RuntimeException("Received malformed response from Cloud API. Exception was thrown: " . $e->getMessage());
      }
    }
    catch (Exception $e) {
      throw new RuntimeException("Unknown exception while connecting to Acquia Cloud: " . $e->getMessage());
    }
  }
  /**
   * Gets connection with API client.
   *
   * @return \AcquiaCloudApi\Connector\Client
   *   The API Client connection.
   */
  protected function getCloudApiClient() {
    return $this->cloudApiClient;
  }
  /**
   * Gets generated drush site aliases.
   *
   * @param string $site
   *   The Acquia subscription that aliases will be generated for.
   *
   * @throws Exception
   */
  protected function getSiteAliases($site) {
    /** @var \AcquiaCloudApi\Response\ApplicationResponse $site */
    $aliases = [];
    $sites = [];
    $this->output->writeln("<info>Gathering sites list from Acquia Cloud.</info>");
    $environmentAdapter = new Environments($this->cloudApiClient);
    $environments = $environmentAdapter->getAll($site->uuid);
    $hosting = $site->hosting->type;
    $site_split = explode(':', $site->hosting->id);
    foreach ($environments as $env) {
      $domains = [];
      $domains = $env->domains;
      $this->say('<info>Found ' . count($domains) . ' sites for environment ' . $env->name . ', writing aliases...</info>');
      $sshFull = $env->sshUrl;
      $ssh_split = explode('@', $env->sshUrl);
      $envName = $env->name;
      $remoteHost = $ssh_split[1];
      $remoteUser = $ssh_split[0];
      if (in_array($hosting, ['ace', 'acp'])) {
        $siteID = $site_split[1];
        $uri = $env->domains[0];
        $sites[$siteID][$envName] = ['uri' => $uri];
        $siteAlias = $this->getAliases($uri, $envName, $remoteHost, $remoteUser, $siteID);
        $sites[$siteID][$envName] = $siteAlias[$envName];
      }
      if ($hosting == 'acsf') {
        $this->say('<info>ACSF project detected - generating sites data....</info>');
        try {
          $acsf_sites = $this->getSitesJson($sshFull, $remoteUser);
        }
        catch (Exception $e) {
          $this->logger->error("Could not fetch acsf data for $envName. Error: " . $e->getMessage());
        }
        // Look for list of sites and loop over it.
        if ($acsf_sites) {
          foreach ($acsf_sites['sites'] as $name => $info) {
            // Reset uri value to identify non-primary domains.
            $uri = NULL;
            // Get site prefix from main domain.
            if (strpos($name, '.acsitefactory.com')) {
              $acsf_site_name = explode('.', $name, 2);
              $siteID = $acsf_site_name[0];
            }
            if (!empty($siteID) && !empty($info['flags']['preferred_domain'])) {
              $uri = $name;
            }
            foreach ($domains as $site) {
              // Skip sites without primary domain as the alias will be invalid.
              if (isset($uri)) {
                $sites[$siteID][$envName] = ['uri' => $uri];
                $siteAlias = $this->getAliases($uri, $envName, $remoteHost, $remoteUser, $siteID);
                $sites[$siteID][$envName] = $siteAlias[$envName];
              } continue;
            }
          }
        }
      }
    }
    // Write the alias files to disk.
    foreach ($sites as $siteID => $aliases) {
      $this->writeSiteAliases($siteID, $aliases);
    }
  }
  /**
   * Generates a site alias for valid domains.
   *
   * @param string $uri
   *   The unique site url.
   * @param string $envName
   *   The current environment.
   * @param string $remoteHost
   *   The remote host.
   * @param string $remoteUser
   *   The remote user.
   * @param string $siteID
   *   The siteID / group.
   *
   * @return array
   *   The full alias for this site.
   */
  protected function getAliases($uri, $envName, $remoteHost, $remoteUser, $siteID) {
    $alias = [];
    // Skip wildcard domains.
    $skip_site = FALSE;
    if (strpos($uri, ':*') !== FALSE) {
      $skip_site = TRUE;
    }
    if (!$skip_site) {
      $docroot = '/var/www/html/' . $remoteUser . '/docroot';
      $alias[$envName]['uri'] = $uri;
      $alias[$envName]['host'] = $remoteHost;
      $alias[$envName]['options'] = [];
      $alias[$envName]['paths'] = ['dump-dir' => '/mnt/tmp'];
      $alias[$envName]['root'] = $docroot;
      $alias[$envName]['user'] = $remoteUser;
      $alias[$envName]['ssh'] = ['options' => '-p 22'];
      return $alias;
    }
  }
  /**
   * Gets ACSF sites info without secondary API calls or Drupal bootstrap.
   *
   * @param string $sshFull
   *   The full ssh connection string for this environment.
   * @param string $remoteUser
   *   The site.env remoteUser string used in the remote private files path.
   *
   * @return array
   *   An array of ACSF site data for the current environment.
   */
  protected function getSitesJson($sshFull, $remoteUser) {
    $this->say('Getting ACSF sites.json information...');
    $source = $sshFull . ':/mnt/files/' . $remoteUser . '/files-private/sites.json';
    $destination = $this->cloudConfDir . '/sites.json';
    $command = 'drush -y rsync ' . $source . ' ' . $destination;
    $result = shell_exec($command);
    if ($result === null) {
      throw new Exception("Unable to rsync ACSF sites.json");
    }
    $response_body = file_get_contents($destination);
    return json_decode($response_body, TRUE);
  }
  /**
   * Writes site aliases to disk.
   *
   * @param string $site_id
   *   The siteID or alias group.
   * @param array $aliases
   *   The alias array for this site group.
   *
   * @return string
   *   The alias site group file path.
   *
   * @throws Exception
   */
  protected function writeSiteAliases($site_id, array $aliases) {
    echo $this->siteAliasDir;
    if (!is_dir($this->siteAliasDir)) {
      mkdir($this->siteAliasDir);
    }
    $filePath = $this->siteAliasDir . '/' . $site_id . '.site.yml';
    if (file_exists($filePath)) {
      if (!$this->confirm("File $filePath already exists and will be overwritten. Continue?" , TRUE)) {
        throw new Exception("Aborted at user request");
      }
    }
    file_put_contents($filePath, Yaml::dump($aliases));
    return $filePath;
  }

}
