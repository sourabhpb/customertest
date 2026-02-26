<?php

# Edit this variable to point to the absolute path of the
# configuration file you received from the PingFederate
# administrator
// if ( isset($_SERVER['ASI_SERVER_TYPE']) && $_SERVER['ASI_SERVER_TYPE'] == 'test' ) {
//   define("AGENT_CONFIG_FILE", "../../private/sso/agent-config-accept.txt");
// } else {
//   define("AGENT_CONFIG_FILE", "../../private/sso/agent-config-prod.txt");
// }
define("AGENT_CONFIG_FILE", dirname(__DIR__) . "/agent-config/agent-config-local.txt");
?>
