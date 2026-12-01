<?php
include_once(dirname(__FILE__) . '/eppRequests/denicEppExtension.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppResponse.php');

include_once(dirname(__FILE__) . '/eppRequests/denicEppLoginRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppLoginResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppLoginRequest', 'Metaregistrar\EPP\denicEppLoginResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppLogoutRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppLogoutResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppLogoutRequest', 'Metaregistrar\EPP\denicEppLogoutResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppPollRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppPollResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppPollRequest', 'Metaregistrar\EPP\denicEppPollResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppHelloRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppHelloResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppHelloRequest', 'Metaregistrar\EPP\denicEppHelloResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppCheckDomainRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppCheckDomainResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppCheckDomainRequest', 'Metaregistrar\EPP\denicEppCheckDomainResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppCreateDomainRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppCreateDomainResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppCreateDomainRequest', 'Metaregistrar\EPP\denicEppCreateDomainResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppCreateContactRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppCreateContactResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppCreateContactRequest', 'Metaregistrar\EPP\denicEppCreateContactResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppUpdateContactRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppUpdateContactResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppUpdateContactRequest', 'Metaregistrar\EPP\denicEppUpdateContactResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppInfoContactRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppInfoContactResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppInfoContactRequest', 'Metaregistrar\EPP\denicEppInfoContactResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppInfoDomainRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppInfoDomainResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppInfoDomainRequest', 'Metaregistrar\EPP\denicEppInfoDomainResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppDeleteDomainRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppDeleteDomainResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppDeleteDomainRequest', 'Metaregistrar\EPP\denicEppDeleteDomainResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppRgpRestoreRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppRgpRestoreResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppRgpRestoreRequest', 'Metaregistrar\EPP\denicEppRgpRestoreResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppUpdateDomainRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppUpdateDomainResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppUpdateDomainRequest', 'Metaregistrar\EPP\denicEppUpdateDomainResponse');

include_once(dirname(__FILE__) . '/eppRequests/denicEppCreateAuthInfo1Request.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppCreateAuthInfo1Response.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppCreateAuthInfo1Request', 'Metaregistrar\EPP\denicEppCreateAuthInfo1Response');

include_once(dirname(__FILE__) . '/eppRequests/denicEppDeleteAuthInfo1Request.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppDeleteAuthInfo1Response.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppDeleteAuthInfo1Request', 'Metaregistrar\EPP\denicEppDeleteAuthInfo1Response');

include_once(dirname(__FILE__) . '/eppRequests/denicEppTransferRequest.php');
include_once(dirname(__FILE__) . '/eppResponses/denicEppTransferResponse.php');
$this->addCommandResponse('Metaregistrar\EPP\denicEppTransferRequest', 'Metaregistrar\EPP\denicEppTransferResponse');

