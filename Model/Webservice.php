<?php

namespace Hop\Envios\Model;

use Hop\Envios\Helper\Data as HelperHop;
use Hop\Envios\Model\ResourceModel\Point\CollectionFactory as PointCollectionFactory;
use Hop\Envios\Model\PointFactory;
use Hop\Envios\Model\ResourceModel\Point;
use Magento\Framework\Message\ManagerInterface;
use Hop\Envios\Model\ResourceModel\Token\CollectionFactory as TokenCollectionFactory;
use Hop\Envios\Model\TokenFactory;
use Hop\Envios\Model\ResourceModel\Token as TokenResourceModel;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Phrase;
use Hop\Envios\Model\OrderPickupPointRepository;
use Magento\Framework\HTTP\Client\CurlFactory;
use Hop\Envios\Model\HopEnviosShipmentRepository;
use Hop\Envios\Model\Health\AccountResolver;
use Hop\Envios\Model\Health\CredentialState;

/**
 * Class Webservice
 *
 * @version 1.0.0
 * @author Hop Envíos <https://hopenvios.com.ar>
 * @copyright Copyright (c) 2025 Hop Envíos
 * @package Hop\Envios\Model
 */
class Webservice
{
    /** Hop aceptó las credenciales y entregó un token. */
    const LOGIN_OK = 'ok';
    /** Hop respondió y rechazó las credenciales. */
    const LOGIN_REJECTED = 'rejected';
    /** Hop no respondió (red, timeout, error del servidor): no dice nada de las credenciales. */
    const LOGIN_UNREACHABLE = 'unreachable';

    /**
     * @var string
     */
    protected $_clientId;

    /**
     * @var string
     */
    protected $_clientSecret;

    /**
     * @var string
     */
    protected $_email;

    /**
     * @var string
     */
    protected $_password;

    /**
     * @var HelperHop
     */
    protected $_helper;

    /**
     * @var string
     */
    private $_tokenType;

    /**
     * @var string
     */
    private $_accessToken;

    /**
     * @var PointCollectionFactory
     */
    private $pointCollectionFactory;

    /**
     * @var PointFactory
     */
    private $pointFactory;

    /**
     * @var Point
     */
    private $pointResource;

    /**
     * @var ManagerInterface
     */
    private $messageManager;

    /**
     * @var TokenCollectionFactory
     */
    protected $tokenCollectionFactory;

    /**
     * @var TokenFactory
     */
    protected $tokenFactory;

    /**
     * @var TokenResourceModel
     */
    protected $tokenResourceModel;

    /**
     * @var OrderPickupPointRepository
     */
    protected $orderPickupPointRepository;

    /**
     * @var int|null
     */
    protected $storeId = null;

    /**
     * @var bool
     */
    protected $initialized = false;

    /**
     * @var string
     */
    protected $pickupPointsApiVersion;

    /**
     * @var CurlFactory
     */
    private $httpClientFactory;

    /**
     * @var HopEnviosShipmentRepository
     */
    protected $hopEnviosShipmentRepository;

    /**
     * @var string|null
     */
    protected $lastMultibultoError = null;

    /**
     * HTTP status de la última llamada a la API (0 = no hubo respuesta).
     *
     * @var int|null
     */
    protected $lastStatus = null;

    /**
     * HTTP status real de la última página de error del servidor de Hop (ver isServerErrorPage).
     *
     * @var int|null
     */
    protected $serverErrorStatus = null;

    /** Resultados de findExistingShipment(). */
    public const EXISTING_FOUND = 'found';
    public const EXISTING_AMBIGUOUS = 'ambiguous';
    public const EXISTING_MISMATCH = 'mismatch';
    public const EXISTING_NONE = 'none';
    public const EXISTING_ERROR = 'error';

    /**
     * Hop rechazó las credenciales en este proceso (una carga de página o una corrida de una
     * tarea programada). Mientras esté en true no se vuelve a llamar a Hop: con credenciales
     * rechazadas cada cotización hacía hasta cinco llamadas. Se reinicia al cambiar de vista de
     * tienda y en la revisión de credenciales. No dura más que el proceso a propósito: si
     * durara, sería una pausa del checkout, que se descartó.
     *
     * @var bool
     */
    protected $credentialsRejected = false;

    /**
     * Resultado del último inicio de sesión real contra Hop (LOGIN_*), o null si no hubo.
     *
     * @var string|null
     */
    protected $lastLoginResult = null;

    /**
     * Mensaje de Hop del último inicio de sesión rechazado.
     *
     * @var string|null
     */
    protected $lastLoginError = null;

    /**
     * Timeout en segundos de las llamadas a Hop; null usa el del cliente HTTP. Lo fija la
     * revisión para que un Hop caído no deje colgado el guardado de la configuración.
     *
     * @var int|null
     */
    protected $requestTimeout = null;

    /**
     * @var CredentialState
     */
    protected $credentialState;

    /**
     * @var AccountResolver
     */
    protected $accountResolver;

    /**
     * Webservice constructor.
     * @param HelperHop $helperHop
     * @param PointCollectionFactory $pointCollectionFactory
     * @param PointFactory $pointFactory
     * @param Point $pointResource
     * @param ManagerInterface $messageManager
     * @param TokenCollectionFactory $tokenCollectionFactory
     * @param TokenFactory $tokenFactory
     * @param TokenResourceModel $tokenResourceModel
     * @param OrderPickupPointRepository $orderPickupPointRepository
     * @param CurlFactory $httpClientFactory
     * @param HopEnviosShipmentRepository $hopEnviosShipmentRepository
     * @param CredentialState $credentialState
     * @param AccountResolver $accountResolver
     */
    public function __construct(
        HelperHop $helperHop,
        PointCollectionFactory $pointCollectionFactory,
        PointFactory $pointFactory,
        Point $pointResource,
        ManagerInterface $messageManager,
        TokenCollectionFactory $tokenCollectionFactory,
        TokenFactory $tokenFactory,
        TokenResourceModel $tokenResourceModel,
        OrderPickupPointRepository $orderPickupPointRepository,
        CurlFactory $httpClientFactory,
        HopEnviosShipmentRepository $hopEnviosShipmentRepository,
        CredentialState $credentialState,
        AccountResolver $accountResolver
    ) {
        $this->_helper = $helperHop;
        $this->pointCollectionFactory = $pointCollectionFactory;
        $this->pointFactory = $pointFactory;
        $this->pointResource = $pointResource;
        $this->messageManager = $messageManager;
        $this->tokenCollectionFactory = $tokenCollectionFactory;
        $this->tokenFactory = $tokenFactory;
        $this->tokenResourceModel = $tokenResourceModel;
        $this->orderPickupPointRepository = $orderPickupPointRepository;
        $this->httpClientFactory = $httpClientFactory;
        $this->hopEnviosShipmentRepository = $hopEnviosShipmentRepository;
        $this->credentialState = $credentialState;
        $this->accountResolver = $accountResolver;
    }

    /**
     * Set the store context for all subsequent API calls.
     * Resets initialization so credentials are re-read for the new store.
     *
     * @param int|null $storeId
     * @return void
     */
    public function setStoreId($storeId): void
    {
        if ($this->storeId !== $storeId) {
            $this->storeId = $storeId;
            $this->initialized = false;
            $this->_accessToken = null;
            $this->_tokenType = null;
            $this->credentialsRejected = false;
        }
    }

    /**
     * @param int|null $seconds
     * @return void
     */
    public function setRequestTimeout($seconds): void
    {
        $this->requestTimeout = $seconds ? (int)$seconds : null;
    }

    /**
     * Si Hop rechazó las credenciales en este proceso.
     *
     * @return bool
     */
    public function isCredentialsRejected(): bool
    {
        return $this->credentialsRejected;
    }

    /**
     * Si la última llamada a Hop (la del despacho que se acaba de intentar) no se hizo o falló
     * porque Hop rechazó las credenciales. No alcanza con isCredentialsRejected(), que vale para
     * todo el proceso: un despacho que falla antes de llamar a Hop (por ejemplo, un pedido sin
     * punto de retiro) no es de credenciales aunque antes, en ese proceso, haya habido un rechazo.
     * createShipping() y createShippingMultibulto() ponen lastStatus en null al empezar.
     *
     * @return bool
     */
    public function wasRejectedByCredentials(): bool
    {
        return $this->credentialsRejected && $this->lastStatus === 401;
    }

    /**
     * @return string|null LOGIN_* del último inicio de sesión real, o null
     */
    public function getLastLoginResult()
    {
        return $this->lastLoginResult;
    }

    /**
     * @return string|null
     */
    public function getLastLoginError()
    {
        return $this->lastLoginError;
    }

    /**
     * Revisión de credenciales: inicia sesión de nuevo en Hop, sin usar el token guardado
     * (login() devuelve true sin consultar a Hop si hay uno vigente).
     *
     * @return string LOGIN_*
     */
    public function checkCredentials()
    {
        $this->credentialsRejected = false;
        $this->loadCredentials();
        $this->initialized = $this->login(true);
        return $this->lastLoginResult ?: self::LOGIN_UNREACHABLE;
    }

    /**
     * Estado del vendedor en Hop.
     *
     * @return string|null el estado que informa Hop ('active', 'bloqueado', ...), 'not_found' si
     *     Hop no conoce el vendedor, o null si Hop no respondió o rechazó las credenciales
     */
    public function getSellerStatus()
    {
        $response = $this->curl('GET', 'api.hopenvios.com.ar/api/v1/sellers/' . rawurlencode((string)$this->_helper->getSellerCode($this->storeId)));
        if ($response === false || $this->lastStatus === 0 || $this->lastStatus >= 500 || $this->credentialsRejected) {
            return null;
        }
        // Hop envuelve el 404 de su servicio interno en un 400 con el texto "Seller does not exist".
        if ($this->lastStatus === 404
            || ($this->lastStatus === 400 && stripos((string)$response, 'Seller does not exist') !== false)
        ) {
            return 'not_found';
        }
        if ($this->lastStatus < 200 || $this->lastStatus >= 300) {
            // 401, 403, 429...: no se sabe nada del vendedor.
            return null;
        }
        $decoded = json_decode($response, true);
        return !empty($decoded['data']['status']) ? (string)$decoded['data']['status'] : 'not_found';
    }

    /**
     * @return void
     */
    protected function loadCredentials(): void
    {
        $this->_clientId     = $this->_helper->getClientId($this->storeId);
        $this->_clientSecret = $this->_helper->getClientSecret($this->storeId);
        $this->_email        = $this->_helper->getEmail($this->storeId);
        $this->_password     = $this->_helper->getPassword($this->storeId);
        $this->pickupPointsApiVersion = $this->_helper->getPickupPointsApiVersion($this->storeId);
    }

    /**
     * @return string|null
     */
    protected function getAccountKey()
    {
        return $this->accountResolver->buildKey(
            $this->_clientId,
            $this->_clientSecret,
            $this->_email,
            $this->_password,
            $this->_helper->getProductivo($this->storeId)
        );
    }

    /**
     * @return \Magento\Framework\HTTP\Client\Curl
     */
    protected function createHttpClient()
    {
        $client = $this->httpClientFactory->create();
        if ($this->requestTimeout) {
            $client->setTimeout($this->requestTimeout);
        }
        return $client;
    }

    /**
     * Lazy-initialize credentials and token for the current store.
     * Safe to call multiple times; only runs once per store switch.
     *
     * @return void
     */
    protected function ensureInitialized(): void
    {
        if ($this->initialized) {
            return;
        }
        $this->loadCredentials();
        if ($this->credentialsRejected) {
            return;
        }
        if ($this->login()) {
            $this->initialized = true;
        }
    }

    /**
     * Performs an HTTP request using Magento's HTTP client with automatic authentication retry.
     *
     * @param string $verb HTTP method ('GET' or 'POST')
     * @param string $path API endpoint path (without base URL)
     * @param array $queryParams Optional associative array of query parameters to append to the URL
     * @param string|false $postFields JSON body for POST requests
     * @return string|false Response body on success, false on failure
     */
    protected function curl($verb, $path, $queryParams = [], $postFields = false)
    {
        $this->ensureInitialized();
        $retry = false;
        $response = false;

        // Corte en el primer rechazo: ya se sabe que Hop va a responder 401.
        if ($this->credentialsRejected) {
            $this->lastStatus = 401;
            $this->_helper->log('Hop rechazó las credenciales en este proceso: no se llama a ' . $path, true);
            return false;
        }

        do {
            $entorno = $this->_helper->getProductivo($this->storeId) ? '' : 'sandbox-';
            $url = "https://" . $entorno . $path;
            if ($queryParams) {
                $url .= '?' . http_build_query($queryParams);
            }
            $this->_helper->log('API URL: ' . $url);

            try {
                $client = $this->createHttpClient();
                $client->addHeader('Authorization', 'Bearer ' . $this->_accessToken);
                $client->addHeader('Content-Type', 'application/json');

                if (strtoupper($verb) === 'POST') {
                    $client->post($url, $postFields ?: '');
                } else {
                    $client->get($url);
                }

                if (!$retry && $client->getStatus() === 401) {
                    $this->login(true);
                    if ($this->credentialsRejected) {
                        $this->lastStatus = 401;
                        return false;
                    }
                    if ($this->lastLoginResult === self::LOGIN_UNREACHABLE) {
                        // El token venció y Hop no responde al inicio de sesión: es una falta de
                        // respuesta (reintento por tiempo), no un rechazo de credenciales.
                        $this->lastStatus = 0;
                        return false;
                    }
                    $retry = true;
                    continue;
                }

                $retry = false;
                $this->lastStatus = (int)$client->getStatus();
                $this->_helper->log('HTTP status: ' . $this->lastStatus);
                $response = $client->getBody();
            } catch (\Exception $e) {
                $this->lastStatus = 0;
                $error = 'Se produjo un error: ' . $e->getMessage();
                $this->_helper->log($error, true);
                $this->messageManager->addErrorMessage($error);
                return false;
            }
        } while ($retry);

        return $response;
    }

    /**
     * @param bool $forceNewToken
     * @return bool
     */
    public function login($forceNewToken = false)
    {
        if (!$forceNewToken) {
            $lastToken = $this->getLastToken();
            if ($lastToken && $lastToken->getId()) {
                $createdAt = strtotime($lastToken->getCreatedAt());
                $expiresIn = $lastToken->getExpiresIn();
                if (time() < ($createdAt + $expiresIn)) {
                    $this->_tokenType = $lastToken->getTokenType();
                    $this->_accessToken = $lastToken->getAccessToken();
                    return true;
                }
            }
        }

        $entorno = $this->_helper->getProductivo($this->storeId) ? '' : 'sandbox-';
        $url = 'https://' . $entorno . 'api.hopenvios.com.ar/api/v1/login?' . http_build_query([
            'client_id'     => $this->_clientId,
            'client_secret' => $this->_clientSecret,
            'email'         => $this->_email,
            'password'      => $this->_password,
        ]);

        try {
            $client = $this->createHttpClient();
            $client->post($url, '');
            $status = (int)$client->getStatus();
            $response = json_decode($client->getBody(), true);
        } catch (\Exception $e) {
            $error = 'Se produjo un error al iniciar sesión en Hop: ' . $e->getMessage();
            $this->_helper->log($error, true);
            $this->lastLoginResult = self::LOGIN_UNREACHABLE;
            return false;
        }

        $hasToken = is_array($response) && !empty($response['access_token']);
        // Rechazo: un 401, o cualquier otra respuesta con los errores de Hop (por ejemplo, una
        // cuenta bloqueada o datos de acceso vacíos), salvo 429 y 5xx. Una respuesta sin el
        // formato de errores de Hop (un 403 o 404 de un intermediario, algo que no es JSON) no
        // dice nada de las credenciales.
        $hasHopErrors = is_array($response) && !empty($response['errors']) && is_array($response['errors']);
        $isRejection = $status === 401
            || ($hasHopErrors && $status !== 429 && $status < 500);
        if (!$hasToken && !$isRejection) {
            $this->_helper->log(__('Hop no respondió al inicio de sesión (HTTP %1)', $status), true);
            $this->lastLoginResult = self::LOGIN_UNREACHABLE;
            return false;
        }

        if (!$hasToken) {
            $detail = '';
            if (!empty($response['errors'])) {
                try {
                    $detail = $this->get_login_error_messagges($response['errors']);
                } catch (\Exception $e) {
                    $detail = __('No se pudo procesar el mensaje de error: ') . $e->getMessage();
                }
            }
            $detail = $detail ?: (string)__('Hop no entregó un token (HTTP %1)', $status);
            $this->_helper->log(__('Error al iniciar sesión en Hop: ') . $detail, true);
            $this->lastLoginResult = self::LOGIN_REJECTED;
            $this->lastLoginError = $detail;
            $this->credentialsRejected = true;
            $this->credentialState->record($this->getAccountKey(), CredentialState::REJECTED, $detail);
            return false;
        }
        $this->_tokenType = isset($response['token_type']) ? $response['token_type'] : null;
        $this->_accessToken = $response['access_token'];
        $this->lastLoginResult = self::LOGIN_OK;
        $this->lastLoginError = null;
        $this->credentialsRejected = false;
        $this->credentialState->record($this->getAccountKey(), CredentialState::OK);

        try {
            $this->saveNewToken(
                $this->_tokenType,
                $this->_accessToken,
                isset($response['expires_in']) ? $response['expires_in'] / 1000 : 0,
                $this->_clientId
            );
        } catch (LocalizedException  $e) {
            $this->_helper->log('Error saving token: ' . $e->getMessage(), true);
        }
        return true;
    }

    /**
     * @param mixed $errors
     * @return string
     */
    protected function get_login_error_messagges($errors)
    {
        $error_list = array();
        if (is_array($errors)) {
            foreach ($errors as $err) {
                if (!empty($err['detail']) && is_string($err['detail'])) {
                    $error_list[] = $err['detail'];
                    continue;
                }
                if (!empty($err['details']) && is_array($err['details'])) {
                    foreach ($err['details'] as $detail) {
                        if (empty($detail)) {
                            continue;
                        }
                        if (is_string($detail)) {
                            $error_list[] = $detail;
                            continue;
                        }
                        if (!is_array($detail)) {
                            continue;
                        }
                        foreach ($detail as $messages) {
                            if (empty($messages)) {
                                continue;
                            }
                            if (is_string($messages)) {
                                $error_list[] = $messages;
                                continue;
                            }
                            if (!is_array($messages)) {
                                continue;
                            }
                            foreach ($messages as $message) {
                                if (is_string($message)) {
                                    $error_list[] = $message;
                                }
                            }
                        }
                    }
                }
            }
        } elseif (is_string($errors)) {
            $error_list[] = $errors;
        }
        return implode(" - ", $error_list);
    }

    /**
     * Get the last added token record
     *
     * @param string|null $tokenType Optional token type to filter
     * @return Token|null
     */
    public function getLastToken($tokenType = null)
    {
        /** @var \Hop\Envios\Model\ResourceModel\Token\Collection $collection */
        $collection = $this->tokenCollectionFactory->create();
        $collection->setOrder('created_at', 'DESC');
        if ($tokenType !== null) {
            $collection->addFieldToFilter('token_type', $tokenType);
        }
        if ($this->_clientId !== null) {
            $collection->addFieldToFilter('client_id', $this->_clientId);
        }
        $collection->setPageSize(1);
        return $collection->getFirstItem();
    }

    /**
     * Save a new token to the database
     *
     * @param string $tokenType Type of token (e.g., 'access', 'refresh')
     * @param string $accessToken The actual token string
     * @param int $expiresIn Expiration time in seconds
     * @return \Hop\Envios\Model\Token
     * @throws LocalizedException
     */
    public function saveNewToken($tokenType, $accessToken, $expiresIn, $clientId = null)
    {
        if (empty($tokenType)) {
            throw new LocalizedException(
                new Phrase('Token type cannot be empty')
            );
        }

        if (empty($accessToken)) {
            throw new LocalizedException(
                new Phrase('Access token cannot be empty')
            );
        }

        if ($expiresIn <= 0) {
            throw new LocalizedException(
                new Phrase('Expires in must be a positive number')
            );
        }

        $token = $this->tokenFactory->create();
        $token->setTokenType($tokenType);
        $token->setAccessToken($accessToken);
        $token->setExpiresIn($expiresIn);
        $token->setClientId($clientId);

        try {
            $this->tokenResourceModel->save($token);
            return $token;
        } catch (\Exception $e) {
            $this->_helper->log('Error saving token: ' . $e->getMessage(), true);
            throw new LocalizedException(
                new Phrase('Unable to save token: %1', [$e->getMessage()])
            );
        }
    }

    /**
     * Check if the seller is active
     * @return bool
     */
    public function isSellerActive()
    {
        $this->ensureInitialized();
        $curlRequest = "api.hopenvios.com.ar/api/v1/sellers/" . $this->_helper->getSellerCode($this->storeId);
        $response = $this->curl("GET", $curlRequest);
        if ($response === false) {
            $this->_helper->log(__('Failed to check seller status: API request failed'), true);
            return false;
        }
        $decodedResponse = json_decode($response, true);
        if (empty($decodedResponse['data']['status']) || $decodedResponse['data']['status'] != 'active') {
            $error = __('Hop seller is not active. Please check your Hop account settings.');
            $this->_helper->log($error, true);
            return false;
        }
        return true;
    }

    /**
     * @param string $zipCode Numeric zip code string (may have leading zeros, e.g. "010112")
     * @param string|null $countryCode ISO 3166-1 alpha-2 country code; defaults to store country or 'AR'
     * @param bool $forceFromApi Skip cached DB result and always hit the API
     * @return \stdClass|null
     */
    public function getPickupPoints(string $zipCode, ?string $countryCode = null, bool $forceFromApi = false)
    {
        $this->ensureInitialized();
        $point = null;
        $countryCode = $countryCode ?: ($this->_helper->getStoreCountry($this->storeId) ?: 'AR');


        $collection = $this->pointCollectionFactory->create()
            ->addFieldToFilter('zip_code', $zipCode)
            ->addFieldToFilter('country_code', $countryCode)
            ->addFieldToFilter('client_id', $this->_clientId);
        if ($collection->getSize()) {
            $point = $collection->getFirstItem();
            if (!$forceFromApi) {
                $pointData = $point->getPointData();
                $response = json_decode($pointData);
                if (!empty($response->data)){
                    return $response;
                }
            }
        }

        $sellerCode = $this->_helper->getSellerCode($this->storeId);

        $queryParams = [];
        if ($zipCode) {
            $queryParams['allow_deliveries'] = 1;
            $queryParams['zip_code'] = $zipCode;
        }
        $queryParams['country'] = $countryCode;
        $queryParams['seller_code'] = $sellerCode;

        $response = $this->curl("GET", "api.hopenvios.com.ar/api/{$this->pickupPointsApiVersion}/pickup_points", $queryParams);
        $decodedResponse = json_decode($response);

        $coords = null;
        if ($decodedResponse && $zipCode) {
            if (empty($decodedResponse->data)) {
                $coords = $this->getCoordinatesForZipCode($zipCode, $countryCode, $point);
                if ($coords) {
                    $proximityResult = $this->getPickupPointsByCoordinates($sellerCode, $coords['lat'], $coords['lng']);
                    if ($proximityResult) {
                        $decodedResponse = $proximityResult['decoded'];
                        $response = $proximityResult['raw'];
                    }
                }
            }

            try {
                if ($point === null) {
                    $point = $this->pointFactory->create();
                }
                $point->setZipCode($zipCode);
                $point->setCountryCode($countryCode);
                $point->setPointData($response);
                $point->setClientId($this->_clientId);
                if ($coords) {
                    $point->setLatitude($coords['lat']);
                    $point->setLongitude($coords['lng']);
                }
                $this->pointResource->save($point);
            } catch (\Exception $e) {
                $this->_helper->log($e->getMessage(), true);
            }
        }
        return $decodedResponse;
    }

    /**
     * @param string $countryCode
     * @return array<int, array{cp: string, lat: string, lng: string}>
     */
    public function fetchAllPostalCodes(string $countryCode): array
    {
        $response = $this->curl("GET", "api.hopenvios.com.ar/api/v1/postal_codes", ['country' => $countryCode]);
        if (!$response) {
            return [];
        }
        $postalCodes = json_decode($response, true);
        return is_array($postalCodes) ? $postalCodes : [];
    }

    /**
     * @param string $zipCode
     * @param string $countryCode
     * @param \Hop\Envios\Model\Point|null $point
     * @return array{lat: string, lng: string}|null
     */
    private function getCoordinatesForZipCode($zipCode, $countryCode, $point = null)
    {
        if ($point && $point->getId() && $point->getLatitude() && $point->getLongitude()) {
            return ['lat' => $point->getLatitude(), 'lng' => $point->getLongitude()];
        }

        $postalCodes = $this->fetchAllPostalCodes($countryCode);
        foreach ($postalCodes as $entry) {
            if (isset($entry['cp']) && (string)$entry['cp'] === (string)$zipCode) {
                $lat = $entry['lat'] ?? null;
                $lng = $entry['lng'] ?? null;
                if ($lat !== null && $lng !== null) {
                    return ['lat' => $lat, 'lng' => $lng];
                }
            }
        }

        return null;
    }

    /**
     * @param string $sellerCode
     * @param string $lat
     * @param string $lng
     * @return array{raw: string, decoded: \stdClass}|null
     */
    protected function getPickupPointsByCoordinates($sellerCode, $lat, $lng)
    {
        $distances = [5, 10, 25];
        foreach ($distances as $distance){
            $response = $this->curl("GET", "api.hopenvios.com.ar/api/{$this->pickupPointsApiVersion}/pickup_points", [
                'seller_code' => $sellerCode,
                'lat'      => $lat,
                'lng'      => $lng,
                'distance' => $distance,
            ]);
            if (!$response) {
                continue;
            }
            $decoded = json_decode($response);
            if (!$decoded) {
                continue;
            }
            return ['raw' => $response, 'decoded' => $decoded];
        }
        return null;
    }

    /**
     * @param $originZipCode
     * @param $destinyZipCode
     * @param string $shippingType
     * @param array $package
     * @param $sellerCode
     * @param $hopPointId
     * @return float|false
     */
    public function estimatePrice($originZipCode, $destinyZipCode, $sellerCode, $hopPointId, $shippingType = 'E', $package = [])
    {
        $this->ensureInitialized();
        $width = $package['width'] ?? 0;
        $length = $package['length'] ?? 0;
        $height = $package['height'] ?? 0;
        $weight = $package['weight'] ?? 0;
        $value = $package['value'] ?? 0;

        // La cotización de prueba del verificador puede forzar un tamaño de categoría.
        $sizeCategory = $package['size_category'] ?? $this->_helper->getSizeCategory($this->storeId);
        $queryParams = [
            'origin_zipcode'  => $originZipCode,
            'destiny_zipcode' => $destinyZipCode,
            'shipping_type'   => $shippingType,
            'seller_code'     => $sellerCode,
            // El peso va anidado: la API sólo lee package[*] e ignora un 'weight' plano, con lo
            // cual exigía size_category o las tres dimensiones para no responder 422.
            'package'         => ['value' => $value, 'weight' => $weight],
        ];
        if ($width > 0 && $length > 0 && $height > 0) {
            $queryParams['package']['width']  = $width;
            $queryParams['package']['length'] = $length;
            $queryParams['package']['height'] = $height;
        }
        if ($sizeCategory) {
            $queryParams['package']['size_category'] = $sizeCategory;
        }
        if ($hopPointId) {
            $queryParams['pickup_point_id'] = $hopPointId;
        }

        $response = $this->curl("GET", "api.hopenvios.com.ar/api/v1/pricing/estimate", $queryParams);
        $responseObject = json_decode($response);

        if (isset($responseObject->data->amount) && is_numeric($responseObject->data->amount)) {
            return (float)$responseObject->data->amount;
        } else {
            if (!empty($responseObject->errors) && is_array($responseObject->errors)) {
                $entorno = $this->_helper->getProductivo($this->storeId) ? '' : 'sandbox-';
                $this->_helper->log('Url used: https://' . $entorno . 'api.hopenvios.com.ar/api/v1/pricing/estimate?' . http_build_query($queryParams), true);
                foreach ($responseObject->errors as $error) {
                    if (!empty($error->detail) && is_string($error->detail)) {
                        $this->_helper->log('Error estimating price: ' . $error->detail, true);
                    }
                }
            }
            return false;
        }
    }

    /**
     * @return int|null
     */
    public function getLastStatus()
    {
        return $this->lastStatus;
    }

    /**
     * @param $order
     * @return bool|string
     */
    public function createShipping($order)
    {
        $this->ensureInitialized();
        $this->lastStatus = null;
        $sellerCode = $this->_helper->getSellerCode($this->storeId);
        $shippingType = $this->_helper->getShippingType($this->storeId);
        $labelType = $this->_helper->getLabelType($this->storeId);
        $labelSize = $this->_helper->getLabelSize($this->storeId);
        $daysOffset = $this->_helper->getDaysOffset($this->storeId);
        $validateClientId = $this->_helper->getValidateClientId($this->storeId);
        $sizeCategory = $this->_helper->getSizeCategory($this->storeId);
        $storageCode = $this->_helper->getStorageCode($this->storeId);
        $packageData = $this->_helper->getPackageData($order, $this->storeId);

        $hopData = $this->orderPickupPointRepository->getByOrderId((int)$order->getId());
        if (!$hopData) {
            $this->_helper->log(__('No Hop Data'), true);
            return false;
        }

        $billingAddress = $order->getBillingAddress();
        $shippingAddress = $order->getShippingAddress();

        $ubigeoValue = $this->_helper->getUbigeoFromAddress($shippingAddress, $this->storeId);
        $effectiveZipCode = $ubigeoValue ?: ($shippingAddress ? $shippingAddress->getPostcode() : null);

        $params = [];

        if ($shippingAddress && $shippingAddress->getCountryId()){
            $params['country'] = $shippingAddress->getCountryId();
        } else {
            $params['country'] = $this->_helper->getStoreCountry($this->storeId) ?: 'AR';
        }
        if ($effectiveZipCode) {
            $params['zip_code'] = $effectiveZipCode;
        }
        $params['shipping_type'] = $shippingType;
        $params['reference_id'] = $sellerCode . '-' . $order->getIncrementId();
        $params['reference_2'] = '';
        $params['reference_3'] = '';
        $params['label_type'] = $labelType;
        if ($labelType != \Hop\Envios\Model\Config\Source\TypeLabelOption::TYPE_LABEL_ZPL2 && $labelSize) {
            $params['label_size'] = $labelSize;
        }
        $params['seller_code'] = $sellerCode;
        $params['storage_code'] = $storageCode;
        $params['days_offset'] = $daysOffset;
        $params['validate_client_id'] = $validateClientId;
        $params['pickup_point_id'] = $hopData->getPickupPointId() ?: 0;

        $paramClient = [];
        $paramClient['name'] = $order->getCustomerFirstname() . ' ' . $order->getCustomerLastname();
        $paramClient['email'] = $order->getCustomerEmail();
        $paramClient['id_type'] = 'D.N.I';

        if ($this->_helper->useCustomerTaxvat($this->storeId)) {
            $paramClient['id_number'] = $billingAddress->getVatId();
        } else {
            $paramClient['id_number'] = $order->getData($this->_helper->getCustomerDocumentAttribute($this->storeId));
        }

        $paramClient['telephone'] = ($billingAddress->getTelephone()) ? $billingAddress->getTelephone() : '';
        $params['client'] = $paramClient;

        $paramPackage = [];

        foreach(['length', 'height', 'width'] as $sizeField) {
            if (isset($packageData[$sizeField]) && $packageData[$sizeField] > 0) {
                $paramPackage[$sizeField] = $packageData[$sizeField];
            }
        }

        if ($sizeCategory && (empty($paramPackage['width']) || empty($paramPackage['length']) || empty($paramPackage['height']))) {
            $paramPackage['size_category'] = $sizeCategory;
        }

        $paramPackage['value'] = $packageData['value'];
        $paramPackage['weight'] = $packageData['weight'];
        $params['package'] = $paramPackage;

        $paramSender = [];
        $paramSender['name'] = $this->_helper->getStorename($this->storeId);
        $paramSender['id_number'] = '';
        $paramSender['phone'] = '';
        $paramSender['mail'] = $this->_helper->getStoreEmail($this->storeId);
        $paramSender['zip_code'] = $this->_helper->getOriginZipcode($this->storeId);
        $params['sender'] = $paramSender;

        $postFields = json_encode($params);

        $this->_helper->log($params, false, true);

        $url = "api.hopenvios.com.ar/api/v1/shipping";

        $responseJson = $this->curl('POST', $url, [], $postFields);
        $responseObject = json_decode($responseJson);

        $this->_helper->log('Request POST: ' . $url);
        $this->_helper->log($responseObject, false, true);

        if ($this->isServerErrorPage($responseJson)) {
            $error = $this->serverErrorPageMessage();
            $this->_helper->log($error, true);
            $this->messageManager->addErrorMessage($error);
            return ['error' => $error];
        }

        if (isset($responseObject->tracking_nro)) {
            return $responseJson;
        } else {
            // If the error is "reference_id already in use", try to find the existing shipment
            // Hop lo devuelve en message / errors.reference_id, no en error: buscar en toda la respuesta.
            if (strpos((string)json_encode($responseObject, JSON_UNESCAPED_UNICODE), 'El elemento reference id ya est') !== false) {
                $found = $this->findShipmentByReferenceId(
                    $params['reference_id'],
                    $order->getCustomerEmail(),
                    $order->getShippingAmount()
                );
                if ($found !== false) {
                    return $found;
                }
                if ($this->credentialsRejected) {
                    // La búsqueda falló porque Hop rechazó las credenciales: el pedido espera a que
                    // vuelvan a funcionar (wasRejectedByCredentials con lastStatus 401).
                    $this->lastStatus = 401;
                    $error = $this->getCredentialsRejectedMessage();
                    $this->_helper->log($error, true);
                    $this->messageManager->addErrorMessage($error);
                    return ['error' => $error];
                }
                if ($this->lastStatus !== 404 && ($this->lastStatus < 200 || $this->lastStatus >= 300)) {
                    // Hop no respondió la búsqueda del envío existente (sin respuesta, 429, 5xx u
                    // otro error): no se sabe si es de este pedido. Se trata como falta de respuesta
                    // (reintento por tiempo, y "Enviar a HOP" sigue disponible) y no como
                    // referencia en uso, que no se reintenta.
                    $error = (string)__('Hop indicó que ya tiene un envío con la referencia de este pedido, pero no respondió al buscarlo para recuperarlo. Se vuelve a intentar.');
                    // Como falta de respuesta: así markFailed agenda el reintento por tiempo
                    // (con un 429 u otro 4XX no lo haría).
                    $this->lastStatus = 0;
                    $this->_helper->log($error, true);
                    $this->messageManager->addErrorMessage($error);
                    return ['error' => $error];
                }
            }

            $error = __('Hubo un error al enviar su pedido a Hop: ');
            $error_list = [];
            if ($responseObject instanceof \stdClass) {
                // Hop usa varias formas ({"campo": [..]}, {message, errors: {campo: [..]}}, {error}):
                // juntar todos los textos, sin repetir (message suele duplicar errors).
                $leaves = iterator_to_array(new \RecursiveIteratorIterator(
                    new \RecursiveArrayIterator(json_decode(json_encode($responseObject), true))
                ), false);
                foreach (array_unique(array_filter($leaves, 'is_string')) as $message) {
                    $error_list[] = rtrim($message, '.') . ". ";
                }
            } else if (is_string($responseObject)) {
                $error_list[] = $responseObject . ".";
            } else if ($responseJson === false && $this->credentialsRejected) {
                $error_list[] = $this->getCredentialsRejectedMessage();
            } else if ($responseJson === false) {
                $error_list[] = __('Sin respuesta de la API de Hop (error de conexión o timeout).');
            }
            $error .= implode(" ", $error_list);
            $this->_helper->log('Error:', true);
            $this->_helper->log($error, true);
            $this->messageManager->addErrorMessage($error);
            return array(
                'error' => $error
            );
        }
    }

    /**
     * Si la respuesta del despacho es un error del servidor de Hop aunque venga con un 4xx: un
     * cuerpo que no es JSON (por ejemplo, la página "502 Bad Gateway" de un intermediario con
     * código 400). Hop responde sus rechazos siempre en JSON; una página así no dice nada del
     * pedido, así que se trata como falta de respuesta y se reintenta por tiempo, como un 5xx.
     *
     * Quedan afuera el 429 (Hop pide frenar, no reintentar) y el 401 (lo resuelve curl()
     * iniciando sesión de nuevo). Mismo criterio que login() para las credenciales.
     *
     * Si devuelve true deja lastStatus en 0 para que markFailed() agende el reintento: el
     * código real queda en el mensaje (serverErrorPageMessage) y en el registro de Hop.
     *
     * @param string|false $body
     * @return bool
     */
    protected function isServerErrorPage($body)
    {
        $status = (int)$this->lastStatus;
        if (!is_string($body) || $status < 400 || $status >= 500 || $status === 401 || $status === 429) {
            return false;
        }
        json_decode($body);
        if (json_last_error() === JSON_ERROR_NONE) {
            return false;
        }
        $this->serverErrorStatus = $status;
        $this->lastStatus = 0;
        return true;
    }

    /**
     * Mensaje para el admin cuando Hop respondió una página de error (ver isServerErrorPage).
     *
     * El texto va en una sola línea para que se pueda traducir.
     *
     * @return string
     */
    protected function serverErrorPageMessage()
    {
        return (string)__(
            // phpcs:ignore Generic.Files.LineLength.TooLong
            'Hop respondió con una página de error (HTTP %1) en lugar de su respuesta habitual. No es un rechazo del pedido: suele ser un problema temporal del servidor de Hop. Si se repite después de los reintentos automáticos, avisale al equipo técnico.',
            $this->serverErrorStatus
        );
    }

    /**
     * @return string
     */
    protected function getCredentialsRejectedMessage()
    {
        return (string)__(
            'Hop rechazó las credenciales de inicio de sesión%1.',
            $this->lastLoginError ? ' (' . rtrim($this->lastLoginError, '.') . ')' : ''
        );
    }

    /**
     * Mensaje del último fallo de createShippingMultibulto(), que sólo devuelve bool.
     *
     * @return string|null
     */
    public function getLastMultibultoError()
    {
        return $this->lastMultibultoError;
    }

    /**
     * Create a multibulto shipping in Hop (package[] as array of bultos).
     *
     * @param \Magento\Sales\Model\Order $order
     * @param \Magento\Sales\Model\Order\Shipment[] $shipments  indexed array, order matches package[] positions
     * @param int $hopEnvioId  FK to hop_envios.entity_id
     * @return bool  true on success, false on API error
     */
    public function createShippingMultibulto($order, array $shipments, int $hopEnvioId)
    {
        $this->ensureInitialized();
        $this->lastMultibultoError = null;
        $this->lastStatus = null;

        $sellerCode      = $this->_helper->getSellerCode($this->storeId);
        $shippingType    = $this->_helper->getShippingType($this->storeId);
        $labelType       = $this->_helper->getLabelType($this->storeId);
        $labelSize       = $this->_helper->getLabelSize($this->storeId);
        $daysOffset      = $this->_helper->getDaysOffset($this->storeId);
        $validateClientId = $this->_helper->getValidateClientId($this->storeId);
        $storageCode     = $this->_helper->getStorageCode($this->storeId);
        $sizeCategory    = $this->_helper->getSizeCategory($this->storeId);

        $hopData = $this->orderPickupPointRepository->getByOrderId((int)$order->getId());
        if (!$hopData) {
            $this->_helper->log(__('No Hop Data (multibulto)'), true);
            $this->lastMultibultoError = 'No Hop Data (multibulto)';
            return false;
        }

        $billingAddress  = $order->getBillingAddress();
        $shippingAddress = $order->getShippingAddress();

        $params = [];
        $params['country'] = ($shippingAddress && $shippingAddress->getCountryId())
            ? $shippingAddress->getCountryId()
            : ($this->_helper->getStoreCountry() ?: 'AR');
        $params['shipping_type']      = $shippingType;
        $params['reference_id']       = $sellerCode . '-' . $order->getIncrementId();
        $params['reference_2']        = '';
        $params['reference_3']        = '';
        $params['label_type']         = $labelType;
        if ($labelType != \Hop\Envios\Model\Config\Source\TypeLabelOption::TYPE_LABEL_ZPL2 && $labelSize) {
            $params['label_size'] = $labelSize;
        }
        $params['seller_code']        = $sellerCode;
        $params['storage_code']       = $storageCode;
        $params['days_offset']        = $daysOffset;
        $params['validate_client_id'] = $validateClientId;
        $params['pickup_point_id']    = $hopData->getPickupPointId() ?: 0;

        $paramClient = [];
        $paramClient['name']      = $order->getCustomerFirstname() . ' ' . $order->getCustomerLastname();
        $paramClient['email']     = $order->getCustomerEmail();
        $paramClient['id_type']   = 'D.N.I';
        if ($this->_helper->useCustomerTaxvat($this->storeId)) {
            $paramClient['id_number'] = $billingAddress->getVatId();
        } else {
            $paramClient['id_number'] = $order->getData($this->_helper->getCustomerDocumentAttribute($this->storeId));
        }
        $paramClient['telephone'] = $billingAddress->getTelephone() ?: '';
        $params['client'] = $paramClient;

        $paramSender = [];
        $paramSender['name']      = $this->_helper->getStorename($this->storeId);
        $paramSender['id_number'] = '';
        $paramSender['phone']     = '';
        $paramSender['mail']      = $this->_helper->getStoreEmail($this->storeId);
        $params['sender'] = $paramSender;

        // Build package array — one entry per Magento shipment (= one bulto).
        // Set the order on each collection-loaded shipment so getOrderItem() can resolve correctly.
        $params['package'] = [];
        foreach ($shipments as $shipment) {
            $shipment->setOrder($order);
            $pkgData = $this->_helper->getPackageDataForShipment($shipment, $this->storeId);
            $bultoDetails = [];
            foreach (['length', 'height', 'width'] as $sizeField) {
                if (!empty($pkgData[$sizeField]) && $pkgData[$sizeField] > 0) {
                    $bultoDetails[$sizeField] = $pkgData[$sizeField];
                }
            }
            if ($sizeCategory && (empty($bultoDetails['width']) || empty($bultoDetails['length']) || empty($bultoDetails['height']))) {
                $bultoDetails['size_category'] = (int)$sizeCategory;
            }
            $bultoDetails['value']  = (string)$pkgData['value'];
            $bultoDetails['weight'] = $pkgData['weight'];
            $params['package'][] = ['details' => [$bultoDetails]];
        }

        $postFields = json_encode($params);
        $this->_helper->log($params, false, true);

        $url = "api.hopenvios.com.ar/api/v1/shipping";
        $responseJson = $this->curl('POST', $url, [], $postFields);

        $this->_helper->log('Request POST multibulto: ' . $url);
        $this->_helper->log($responseJson);

        if ($responseJson === false && $this->credentialsRejected) {
            $error = $this->getCredentialsRejectedMessage();
            $this->_helper->log('[multibulto] ' . $error, true);
            $this->messageManager->addErrorMessage(__('Error en respuesta multibulto de Hop: %1', $error));
            $this->lastMultibultoError = (string)__('Error en respuesta multibulto de Hop: %1', $error);
            return false;
        }

        if ($this->isServerErrorPage($responseJson)) {
            $error = (string)__('Error en respuesta multibulto de Hop: %1', $this->serverErrorPageMessage());
            $this->_helper->log('[multibulto] ' . $error, true);
            $this->messageManager->addErrorMessage($error);
            $this->lastMultibultoError = $error;
            return false;
        }

        $responseArray = json_decode($responseJson, true);
        if (!is_array($responseArray)) {
            $error = __('Error: respuesta multibulto no es array. Raw: ') . $responseJson;
            $this->_helper->log($error, true);
            $this->messageManager->addErrorMessage(__('Error en respuesta multibulto de Hop'));
            $this->lastMultibultoError = (string)$error;
            return false;
        }

        // Hop can fail the whole request (auth, validation) instead of returning a per-bulto
        // array — that shape has no numeric keys matching $shipments, so the loop below would
        // silently skip every entry and report success. Catch it here first.
        // Same for validation errors ({"package.0.size_category": ["..."]}): no 'error' key
        // and no bulto at index 0, so they'd also pass as success.
        if (!empty($responseArray['error']) || !array_key_exists(0, $responseArray)) {
            $errorMsg = is_string($responseArray['message'] ?? null)
                ? $responseArray['message']
                : ($responseArray['error'] ?? implode('. ', array_filter(
                    iterator_to_array(new \RecursiveIteratorIterator(new \RecursiveArrayIterator($responseArray)), false),
                    'is_string'
                )) ?: 'unknown');
            $this->_helper->log('[multibulto] request error: ' . $errorMsg, true);
            $this->messageManager->addErrorMessage(
                __('Error en respuesta multibulto de Hop: %1', $errorMsg)
            );
            $this->lastMultibultoError = (string)__('Error en respuesta multibulto de Hop: %1', $errorMsg);
            return false;
        }

        $hasErrors = false;
        foreach ($responseArray as $i => $bulto) {
            if (!isset($shipments[$i])) {
                continue;
            }
            if (!empty($bulto['error'])) {
                $errorMsg = is_string($bulto['message'] ?? null)
                    ? $bulto['message']
                    : json_encode($bulto['message'] ?? 'unknown');
                $this->_helper->log('[multibulto] bulto ' . $i . ' error: ' . $errorMsg, true);
                $this->messageManager->addErrorMessage(
                    __('Error en bulto %1 de Hop: %2', $i + 1, $errorMsg)
                );
                $this->lastMultibultoError = (string)__('Error en bulto %1 de Hop: %2', $i + 1, $errorMsg);
                $this->hopEnviosShipmentRepository->saveForShipment(
                    $hopEnvioId,
                    (int)$shipments[$i]->getId(),
                    $i,
                    null,
                    null,
                    null,
                    'failed'
                );
                $hasErrors = true;
                continue;
            }
            $this->hopEnviosShipmentRepository->saveForShipment(
                $hopEnvioId,
                (int)$shipments[$i]->getId(),
                $i,
                $bulto['shipping_id'] ?? null,
                $bulto['tracking_nro'] ?? null,
                $bulto['label_url'] ?? null
            );
        }

        return !$hasErrors;
    }

    /**
     * Busca en Hop los bultos ya creados con la referencia del pedido, antes de crear su envío.
     *
     * Hop devuelve una fila por bulto (con número de seguimiento, etiqueta, correo del cliente y
     * punto de retiro) y la lista vacía si no hay ninguno. Una referencia puede tener filas de
     * otras tiendas o envíos duplicados: solo cuentan las del mismo correo del cliente y el mismo
     * punto de retiro que el pedido (ver matchingShipmentsByPoint). No se compara el precio, como
     * en findShipmentByReferenceId: Hop guarda su precio estimado, que no coincide con el costo de
     * envío del pedido cuando la tienda cobra otro (envío gratis, valor fijo, promociones). No trae
     * a qué bulto corresponde cada fila: se ordenan por número de seguimiento, que Hop asigna en el
     * orden de los bultos.
     *
     * Resultados (clave 'result'):
     * - EXISTING_FOUND: tantas filas que coinciden como bultos se esperaban ('shipments').
     * - EXISTING_AMBIGUOUS: coinciden más o menos filas que bultos esperados.
     * - EXISTING_MISMATCH: hay filas, pero ninguna corresponde al pedido.
     * - EXISTING_NONE: Hop no tiene envíos con esa referencia (o solo anulados).
     * - EXISTING_ERROR: la búsqueda no se pudo hacer (sin respuesta, código que no es 2xx o
     *   respuesta sin el formato esperado).
     *
     * @param \Magento\Sales\Model\Order $order
     * @param int $expectedBultos envíos de Magento del pedido
     * @return array ['result' => EXISTING_*, 'shipments' => array]
     */
    public function findExistingShipment($order, int $expectedBultos): array
    {
        $this->ensureInitialized();
        $this->lastStatus = null;
        $reference = $this->_helper->getSellerCode($this->storeId) . '-' . $order->getIncrementId();
        $this->_helper->log('Buscando en Hop un envío existente con la referencia ' . $reference);

        $response = $this->curl('GET', 'api.hopenvios.com.ar/api/v1/search_shipments', ['reference' => $reference]);
        $decoded = is_string($response) ? json_decode($response, true) : null;
        if ($response === false
            || $this->lastStatus < 200
            || $this->lastStatus >= 300
            || !is_array($decoded)
            || !isset($decoded['data'])
            || !is_array($decoded['data'])
        ) {
            $this->_helper->log('No se pudo buscar en Hop la referencia ' . $reference
                . ' (HTTP ' . (int)$this->lastStatus . ')', true);
            return ['result' => self::EXISTING_ERROR, 'shipments' => []];
        }
        // Un envío anulado en Hop (estado ANU, "Anulado") no cuenta: no se va a entregar.
        $live = array_values(array_filter($decoded['data'], function ($row) {
            return is_array($row) && !$this->isAnnulled($row);
        }));
        if (!$live) {
            return ['result' => self::EXISTING_NONE, 'shipments' => []];
        }

        $pickupPoint = $this->orderPickupPointRepository->getByOrderId((int)$order->getId());
        $orderPoints = $pickupPoint
            ? [(string)$pickupPoint->getPickupPointId(), (string)$pickupPoint->getOriginalPickupPointId()]
            : [];
        $matching = $this->matchingShipmentsByPoint($live, (string)$order->getCustomerEmail(), $orderPoints);
        if (!$matching) {
            $this->_helper->log('Referencia ' . $reference . ': ' . count($live) . ' bulto(s) en Hop, ninguno'
                . ' corresponde al pedido (' . self::EXISTING_MISMATCH . ')');
            $this->logFoundShipments($reference, $live, (string)$order->getCustomerEmail(), $orderPoints);
            return ['result' => self::EXISTING_MISMATCH, 'shipments' => []];
        }
        usort($matching, static function ($a, $b) {
            return strnatcmp((string)($a['tracking_nro'] ?? ''), (string)($b['tracking_nro'] ?? ''));
        });
        $result = count($matching) === $expectedBultos ? self::EXISTING_FOUND : self::EXISTING_AMBIGUOUS;
        $this->_helper->log('Referencia ' . $reference . ': ' . count($matching) . ' bulto(s) en Hop que corresponden'
            . ' al pedido, se esperaban ' . $expectedBultos . ' (' . $result . ')');
        if ($result === self::EXISTING_AMBIGUOUS) {
            $this->logFoundShipments($reference, $live, (string)$order->getCustomerEmail(), $orderPoints);
        }
        return ['result' => $result, 'shipments' => $matching];
    }

    /**
     * Deja en el registro qué encontró la búsqueda cuando no se pudo recuperar el envío.
     *
     * Una línea por bulto vigente: número de seguimiento, estado, fecha estimada de despacho (Hop
     * no informa la fecha de creación) y si coinciden el correo del cliente y el punto de retiro.
     * No guarda el correo ni otros datos del cliente.
     *
     * @param string $reference
     * @param array $rows bultos vigentes de search_shipments
     * @param string $customerEmail
     * @param string[] $orderPoints puntos de retiro del pedido
     * @return void
     */
    private function logFoundShipments(string $reference, array $rows, $customerEmail, array $orderPoints): void
    {
        foreach ($rows as $row) {
            $this->_helper->log(sprintf(
                'Referencia %s: bulto en Hop %s, estado %s, fecha estimada de despacho %s,'
                . ' correo del cliente %s, punto de retiro %s',
                $reference,
                (string)($row['tracking_nro'] ?? '') ?: 'sin número de seguimiento',
                (string)($row['status'] ?? '') ?: 'sin estado',
                (string)($row['estimated_dropoff_date'] ?? '') ?: 'sin fecha',
                $this->sameCustomerEmail($row, $customerEmail) ? 'coincide' : 'no coincide',
                $this->samePickupPoint($row, $orderPoints) ? 'coincide' : 'no coincide'
            ));
        }
    }

    /**
     * Filas de search_shipments del mismo correo del cliente y el mismo punto de retiro.
     *
     * El correo se compara sin distinguir mayúsculas ni espacios.
     * Del lado de Hop se acepta el punto actual o el original (Hop puede reasignar el punto de un
     * envío); del lado del pedido, el punto actual o el elegido en el checkout ("Cambiar punto
     * Hop"). Sin punto conocido en el pedido no corresponde ninguna fila.
     *
     * @param array $rows
     * @param string $customerEmail
     * @param string[] $orderPoints puntos de retiro del pedido
     * @return array
     */
    private function matchingShipmentsByPoint(array $rows, $customerEmail, array $orderPoints): array
    {
        return array_values(array_filter($rows, function ($shipment) use ($customerEmail, $orderPoints) {
            return is_array($shipment)
                && $this->sameCustomerEmail($shipment, $customerEmail)
                && $this->samePickupPoint($shipment, $orderPoints);
        }));
    }

    /**
     * Si una fila de search_shipments es del mismo correo del cliente.
     *
     * Se compara sin distinguir mayúsculas ni espacios. Sin correo en el pedido no coincide ninguna.
     *
     * @param array $shipment
     * @param string $customerEmail
     * @return bool
     */
    private function sameCustomerEmail(array $shipment, $customerEmail): bool
    {
        $email = strtolower(trim((string)$customerEmail));
        return $email !== '' && strtolower(trim((string)($shipment['client_email'] ?? ''))) === $email;
    }

    /**
     * Si una fila de search_shipments es del mismo punto de retiro.
     *
     * Del lado de Hop, el punto actual o el original; del lado del pedido, cualquiera de
     * $orderPoints. Sin punto conocido en el pedido no coincide ninguna.
     *
     * @param array $shipment
     * @param string[] $orderPoints
     * @return bool
     */
    private function samePickupPoint(array $shipment, array $orderPoints): bool
    {
        $hopPoints = array_filter([
            (string)($shipment['pickup_point_id'] ?? ''),
            (string)($shipment['original_pickup_point_id'] ?? ''),
        ], 'strlen');
        return (bool)array_intersect($hopPoints, array_filter($orderPoints, 'strlen'));
    }

    /**
     * Si una fila de search_shipments es un envío anulado en Hop (no se va a entregar).
     *
     * @param array $shipment
     * @return bool
     */
    private function isAnnulled(array $shipment): bool
    {
        return in_array(strtoupper((string)($shipment['status'] ?? '')), ['ANU', 'E-ANU'], true);
    }

    /**
     * Filas de search_shipments que corresponden al pedido.
     *
     * Corresponden las que tienen el mismo correo del cliente y el mismo precio estimado que el
     * costo de envío del pedido. Un envío anulado nunca corresponde: no se va a entregar.
     *
     * @param array $rows
     * @param string $customerEmail
     * @param float|string|null $shippingAmount
     * @return array
     */
    private function matchingShipments(array $rows, $customerEmail, $shippingAmount): array
    {
        $expectedPrice = number_format((float)$shippingAmount, 2, '.', '');
        return array_values(array_filter($rows, function ($shipment) use ($customerEmail, $expectedPrice) {
            return is_array($shipment)
                && !$this->isAnnulled($shipment)
                && isset($shipment['client_email'], $shipment['estimated_price'])
                && $shipment['client_email'] === $customerEmail
                && number_format((float)$shipment['estimated_price'], 2, '.', '') === $expectedPrice;
        }));
    }

    /**
     * Search for an existing shipment by reference ID and validate it belongs to the same order.
     *
     * @param string $referenceId
     * @param string $customerEmail
     * @param float $shippingAmount
     * @return string|false JSON string of the shipment on match, false otherwise
     */
    protected function findShipmentByReferenceId($referenceId, $customerEmail, $shippingAmount)
    {
        $this->_helper->log('Reference ID already in use, searching for existing shipment: ' . $referenceId);

        $searchResponseJson = $this->curl('GET', "api.hopenvios.com.ar/api/v1/search_shipments", ['reference' => $referenceId]);

        if ($searchResponseJson === false) {
            return false;
        }

        $searchResponse = json_decode($searchResponseJson, true);
        if (empty($searchResponse['data']) || !is_array($searchResponse['data'])) {
            return false;
        }

        $expectedPrice = number_format((float)$shippingAmount, 2, '.', '');

        $matching = $this->matchingShipments($searchResponse['data'], $customerEmail, $shippingAmount);
        if ($matching) {
            $this->_helper->log('Found matching existing shipment for reference: ' . $referenceId);
            return json_encode($matching[0]);
        }

        $this->_helper->log(
            'No matching shipment found for reference ' . $referenceId . '. ' .
            'Expected email: ' . $customerEmail . ', expected price: ' . $expectedPrice,
            true
        );

        return false;
    }
}
