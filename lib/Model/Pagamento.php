<?php
/**
 * Pagamento
 *
 * PHP version 7.4
 *
 * @category Class
 * @package  Amica\Sdk
 * @author   OpenAPI Generator team
 * @link     https://openapi-generator.tech
 */

/**
 * Amica Cloud API
 *
 * L'Amica Cloud API fornisce accesso programmatico a tutti i dati aziendali gestiti da [Amica 20](https://gestionaleamica.com). Supporta il ciclo completo di documenti, fatture, magazzino, contabilità e anagrafiche. Per guide e documentazione completa, visitare [amica.dev](https://amica.dev/).  ## Autenticazione  Tutte le richieste API richiedono un token OAuth 2.0 Bearer valido, da includere nell'header `Authorization`:  ``` Authorization: Bearer <token> ```  ### Registra la tua app  Per integrare l'Amica Cloud API registra la tua applicazione sull'[**App Store di Amica**](https://apps.amica20.it). Al termine della registrazione ottieni una coppia di credenziali OAuth 2.0 — `client_id` e `client_secret` (il secret è mostrato **una sola volta**) — e scegli gli **scope** e il **flusso di autenticazione** desiderati.  ### Scegli il flusso  La scelta dipende da **come** la tua applicazione si autentica:  - C'è un **utente** che può accedere via browser (web app, SPA, app mobile)? → **Authorization Code con PKCE**. - È un **servizio headless** (backend, batch, integrazione server-to-server) di una **singola azienda**, senza un utente che effettua il login? → **Client Credentials**.  #### Authorization Code con PKCE  Consigliato per le app che operano per conto di un utente Amica ed è l'**unico flusso disponibile per le app pubblicate sul marketplace**. Una sola registrazione serve un numero qualsiasi di aziende: ogni utente autorizza la tua app per la propria azienda tramite la pagina di consenso dell'identity provider, e il token riceve automaticamente il contesto di quell'azienda. La tua app riceve un `code` da scambiare con un access token.  ``` GET  {identity-provider}/connect/authorize?response_type=code&client_id=<client_id>&redirect_uri=<redirect_uri>&scope=openid%20read%20write%20documenti&code_challenge=<challenge>&code_challenge_method=S256 POST {identity-provider}/connect/token      grant_type=authorization_code&code=<code>&code_verifier=<verifier>&client_id=<client_id>&client_secret=<client_secret>&redirect_uri=<redirect_uri> ```  #### Client Credentials  Per integrazioni **server-to-server** senza utente interattivo. Disponibile solo per le **app private**, non per quelle pubblicate sul marketplace. Un'app Client Credentials è **legata a una singola azienda** — quella dell'utente che la registra — e il token ne riceve automaticamente il contesto. Per servire un'azienda diversa serve una registrazione separata; se devi distribuire la stessa app a più aziende usa invece **Authorization Code**.  ``` POST {identity-provider}/connect/token Content-Type: application/x-www-form-urlencoded  grant_type=client_credentials&client_id=<client_id>&client_secret=<client_secret>&scope=comune read write documenti ```  > **Importante:** non includere lo scope `openid` (né `profile`/`email`) in questo flusso. `openid` attiva OpenID Connect — richiede un utente che effettua il login e l'emissione di un ID token — cosa che un flusso server-to-server non prevede: la richiesta viene rifiutata con l'errore `Client cannot request OpenID scopes in client credentials flow`. Indica solo gli scope di risorsa (`comune`, `magazzino`, `documenti`, `contabilita`, ed eventualmente `read`/`write`).  In entrambi i casi la risposta contiene l'`access_token` (JWT con `aud: amica-cloud`) da usare nelle chiamate successive finché non scade (`expires_in`), dopodiché va richiesto un nuovo token. Ogni token contiene uno o più **scope** che determinano le aree accessibili (vedi sotto). Dalla [API Reference](https://amica.dev) è possibile incollare un access token per provare gli endpoint direttamente dal browser.  ## Scope di autorizzazione  L'accesso agli endpoint è governato dagli scope presenti nel token OAuth:  | Scope | Descrizione | |-|-| | `comune` | Anagrafiche: contatti, indirizzi, nazioni, valute, modalità di pagamento, ecc. | | `magazzino` | Magazzino: articoli, listini, movimenti di magazzino, giacenze, distinte base. | | `contabilita` | Contabilità: registrazioni contabili, scadenze, castelletti IVA, fatture elettroniche XML. | | `documenti` | Documenti: fatture, note di credito, DDT, ordini, preventivi, proforma ed emissione. |  Una richiesta verso un endpoint non coperto dallo scope del token riceverà una risposta `403 Forbidden`.  ## Company ID  La maggior parte degli endpoint è relativa a una specifica azienda e segue il pattern:  ``` /api/v3/{companyId}/risorsa ```  Il `companyId` è l'identificativo univoco di ciascun database aziendale. Usare l'endpoint `GET /api/v3/config/Azienda` per ottenere l'elenco delle aziende disponibili.  ## Paginazione  Gli endpoint che restituiscono liste supportano la paginazione tramite query parameter:  | Parametro | Descrizione | |-|-| | `Skip` | Numero di elementi da saltare dall'inizio del set di risultati. | | `Take` | Numero di elementi da includere nella risposta. |  La risposta include due header:  | Header | Descrizione | |-|-| | `X-Read-TotalCount` | Numero totale di elementi che soddisfano il filtro corrente. | | `X-Read-Count` | Numero di elementi effettivamente restituiti nel body della risposta. |  ## Ordinamento e filtri  Gli endpoint lista accettano parametri aggiuntivi:  | Parametro | Descrizione | |-|-| | `Order` | Lista di proprietà per l'ordinamento, separate da virgola. Un segno meno (`-`) prima del nome indica ordine discendente. Es. `-RagioneSociale1,Citta`. | | `Filter` | Condizioni di ricerca: lista di espressioni separate da virgola, ciascuna formata da nome campo, operatore, valore ed eventuale connettore logico. Operatori: `$eq`, `$ne`, `$gt`, `$lt`, `$lte`, `$gte`, `$ct` (contiene), `$nct`, `$sw` (inizia con), `$ew` (finisce con). Connettori: `$and` (default, omissibile) e `$or`; le sotto-query si racchiudono tra `[]`. Es. `RagioneSociale1 $ct acme $or, Fido $gt 1000`. | | `SkipTotalCount` | Se `true`, l'header `X-Read-TotalCount` viene omesso dalla risposta: migliori prestazioni a scapito del conteggio totale. Default `false`. |  ## Espansione oggetti correlati  Gli endpoint singoli e lista supportano il parametro `Expand`. Quando fornito, gli oggetti correlati vengono inclusi inline nella risposta anziché restituiti come riferimenti. È possibile specificare espansioni multiple separate da virgola.  ## Gestione errori  L'API usa codici di stato HTTP standard e restituisce [RFC 7807](https://tools.ietf.org/html/rfc7807) Problem Details in caso di errore:  | Codice | Significato | |-|-| | `400` | Bad Request — validazione fallita o parametro obbligatorio mancante. | | `401` | Unauthorized — token mancante o scaduto. | | `403` | Forbidden — accesso negato (vedi sotto le possibili cause). | | `404` | Not Found — la risorsa richiesta non esiste. | | `409` | Conflict — conflitto di concorrenza. | | `422` | Unprocessable Entity — entità non processabile (es. token di concorrenza obsoleto). |  Un `403` può avere tre cause; nelle ultime due il campo `code` della risposta indica quale:  - il token non possiede lo scope richiesto dall'endpoint; - `code: cloud_not_active` — l'account lavora con una connessione locale e la Cloud API non espone i suoi dati. Per attivare il servizio cloud contatta l'assistenza, poi richiedi un nuovo token: lo stato del servizio è letto al rilascio del token; - `code: company_license_not_active` — la licenza dell'azienda indicata nel percorso è scaduta o non è attiva. Le altre aziende con licenza attiva restano accessibili.  Il motivo dell'errore è sempre nel campo `detail`. Ogni risposta di errore riporta inoltre `overridable`: quando vale `true`, l'errore di validazione è *forzabile* e basta ripetere la stessa richiesta aggiungendo `validationOverride=true` alla query string perché il servizio la accetti. È il caso delle anomalie formali su dati reali — la partita IVA di un fornitore estero, per esempio — che il cliente ha comunque bisogno di registrare.  ## Controllo della concorrenza  Le entità contengono una proprietà `ConcurrencyToken`. Quando si aggiorna un'entità tramite `PUT`, il token nel body della richiesta viene confrontato con il valore memorizzato. Se differiscono, viene restituito un `422 Unprocessable Entity`. Usare sempre l'ultimo token ricevuto da una risposta `GET` o `POST`.
 *
 * The version of the OpenAPI document: 3.3.10
 * Contact: assistenza@gestionaleamica.com
 * Generated by: https://openapi-generator.tech
 * Generator version: 7.11.0
 */

/**
 * NOTE: This class is auto generated by OpenAPI Generator (https://openapi-generator.tech).
 * https://openapi-generator.tech
 * Do not edit the class manually.
 */

namespace Amica\Sdk\Model;

use \ArrayAccess;
use \Amica\Sdk\ObjectSerializer;

/**
 * Pagamento Class Doc Comment
 *
 * @category Class
 * @description Pagamento.
 * @package  Amica\Sdk
 * @author   OpenAPI Generator team
 * @link     https://openapi-generator.tech
 * @implements \ArrayAccess<string, mixed>
 */
class Pagamento implements ModelInterface, ArrayAccess, \JsonSerializable
{
    public const DISCRIMINATOR = null;

    /**
      * The original name of the model.
      *
      * @var string
      */
    protected static $openAPIModelName = 'Pagamento';

    /**
      * Array of property to type mappings. Used for (de)serialization
      *
      * @var string[]
      */
    protected static $openAPITypes = [
        'id' => 'int',
        'concurrency_token' => 'int',
        'modalita_pagamento_id' => 'int',
        'modalita_pagamento' => '\Amica\Sdk\Model\ModalitaPagamento',
        'spesa_id' => 'int',
        'spesa' => '\Amica\Sdk\Model\Spesa',
        'risorsa_finanziaria_id' => 'int',
        'risorsa_finanziaria' => '\Amica\Sdk\Model\RisorsaFinanziaria',
        'nome' => 'string',
        'calcolo_prima_rata' => 'string',
        'decorrenza_prima_rata' => 'string',
        'giorni_aggiuntivi' => 'int',
        'sconto' => 'float',
        'inizio_scadenze' => 'int',
        'periodicit' => 'int',
        'fine_mese' => 'bool',
        'giorni_esatti' => 'bool',
        'rate' => 'int',
        'note' => 'string'
    ];

    /**
      * Array of property to format mappings. Used for (de)serialization
      *
      * @var string[]
      * @phpstan-var array<string, string|null>
      * @psalm-var array<string, string|null>
      */
    protected static $openAPIFormats = [
        'id' => 'int32',
        'concurrency_token' => 'int32',
        'modalita_pagamento_id' => 'int32',
        'modalita_pagamento' => null,
        'spesa_id' => 'int32',
        'spesa' => null,
        'risorsa_finanziaria_id' => 'int32',
        'risorsa_finanziaria' => null,
        'nome' => null,
        'calcolo_prima_rata' => null,
        'decorrenza_prima_rata' => null,
        'giorni_aggiuntivi' => 'int32',
        'sconto' => 'double',
        'inizio_scadenze' => 'int32',
        'periodicit' => 'int32',
        'fine_mese' => null,
        'giorni_esatti' => null,
        'rate' => 'int32',
        'note' => null
    ];

    /**
      * Array of nullable properties. Used for (de)serialization
      *
      * @var boolean[]
      */
    protected static array $openAPINullables = [
        'id' => false,
        'concurrency_token' => false,
        'modalita_pagamento_id' => true,
        'modalita_pagamento' => false,
        'spesa_id' => true,
        'spesa' => false,
        'risorsa_finanziaria_id' => true,
        'risorsa_finanziaria' => false,
        'nome' => false,
        'calcolo_prima_rata' => false,
        'decorrenza_prima_rata' => false,
        'giorni_aggiuntivi' => false,
        'sconto' => false,
        'inizio_scadenze' => false,
        'periodicit' => false,
        'fine_mese' => false,
        'giorni_esatti' => false,
        'rate' => false,
        'note' => true
    ];

    /**
      * If a nullable field gets set to null, insert it here
      *
      * @var boolean[]
      */
    protected array $openAPINullablesSetToNull = [];

    /**
     * Array of property to type mappings. Used for (de)serialization
     *
     * @return array
     */
    public static function openAPITypes()
    {
        return self::$openAPITypes;
    }

    /**
     * Array of property to format mappings. Used for (de)serialization
     *
     * @return array
     */
    public static function openAPIFormats()
    {
        return self::$openAPIFormats;
    }

    /**
     * Array of nullable properties
     *
     * @return array
     */
    protected static function openAPINullables(): array
    {
        return self::$openAPINullables;
    }

    /**
     * Array of nullable field names deliberately set to null
     *
     * @return boolean[]
     */
    private function getOpenAPINullablesSetToNull(): array
    {
        return $this->openAPINullablesSetToNull;
    }

    /**
     * Setter - Array of nullable field names deliberately set to null
     *
     * @param boolean[] $openAPINullablesSetToNull
     */
    private function setOpenAPINullablesSetToNull(array $openAPINullablesSetToNull): void
    {
        $this->openAPINullablesSetToNull = $openAPINullablesSetToNull;
    }

    /**
     * Checks if a property is nullable
     *
     * @param string $property
     * @return bool
     */
    public static function isNullable(string $property): bool
    {
        return self::openAPINullables()[$property] ?? false;
    }

    /**
     * Checks if a nullable property is set to null.
     *
     * @param string $property
     * @return bool
     */
    public function isNullableSetToNull(string $property): bool
    {
        return in_array($property, $this->getOpenAPINullablesSetToNull(), true);
    }

    /**
     * Array of attributes where the key is the local name,
     * and the value is the original name
     *
     * @var string[]
     */
    protected static $attributeMap = [
        'id' => 'id',
        'concurrency_token' => 'concurrencyToken',
        'modalita_pagamento_id' => 'modalitaPagamentoId',
        'modalita_pagamento' => 'modalitaPagamento',
        'spesa_id' => 'spesaId',
        'spesa' => 'spesa',
        'risorsa_finanziaria_id' => 'risorsaFinanziariaId',
        'risorsa_finanziaria' => 'risorsaFinanziaria',
        'nome' => 'nome',
        'calcolo_prima_rata' => 'calcoloPrimaRata',
        'decorrenza_prima_rata' => 'decorrenzaPrimaRata',
        'giorni_aggiuntivi' => 'giorniAggiuntivi',
        'sconto' => 'sconto',
        'inizio_scadenze' => 'inizioScadenze',
        'periodicit' => 'periodicità',
        'fine_mese' => 'fineMese',
        'giorni_esatti' => 'giorniEsatti',
        'rate' => 'rate',
        'note' => 'note'
    ];

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @var string[]
     */
    protected static $setters = [
        'id' => 'setId',
        'concurrency_token' => 'setConcurrencyToken',
        'modalita_pagamento_id' => 'setModalitaPagamentoId',
        'modalita_pagamento' => 'setModalitaPagamento',
        'spesa_id' => 'setSpesaId',
        'spesa' => 'setSpesa',
        'risorsa_finanziaria_id' => 'setRisorsaFinanziariaId',
        'risorsa_finanziaria' => 'setRisorsaFinanziaria',
        'nome' => 'setNome',
        'calcolo_prima_rata' => 'setCalcoloPrimaRata',
        'decorrenza_prima_rata' => 'setDecorrenzaPrimaRata',
        'giorni_aggiuntivi' => 'setGiorniAggiuntivi',
        'sconto' => 'setSconto',
        'inizio_scadenze' => 'setInizioScadenze',
        'periodicit' => 'setPeriodicit',
        'fine_mese' => 'setFineMese',
        'giorni_esatti' => 'setGiorniEsatti',
        'rate' => 'setRate',
        'note' => 'setNote'
    ];

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @var string[]
     */
    protected static $getters = [
        'id' => 'getId',
        'concurrency_token' => 'getConcurrencyToken',
        'modalita_pagamento_id' => 'getModalitaPagamentoId',
        'modalita_pagamento' => 'getModalitaPagamento',
        'spesa_id' => 'getSpesaId',
        'spesa' => 'getSpesa',
        'risorsa_finanziaria_id' => 'getRisorsaFinanziariaId',
        'risorsa_finanziaria' => 'getRisorsaFinanziaria',
        'nome' => 'getNome',
        'calcolo_prima_rata' => 'getCalcoloPrimaRata',
        'decorrenza_prima_rata' => 'getDecorrenzaPrimaRata',
        'giorni_aggiuntivi' => 'getGiorniAggiuntivi',
        'sconto' => 'getSconto',
        'inizio_scadenze' => 'getInizioScadenze',
        'periodicit' => 'getPeriodicit',
        'fine_mese' => 'getFineMese',
        'giorni_esatti' => 'getGiorniEsatti',
        'rate' => 'getRate',
        'note' => 'getNote'
    ];

    /**
     * Array of attributes where the key is the local name,
     * and the value is the original name
     *
     * @return array
     */
    public static function attributeMap()
    {
        return self::$attributeMap;
    }

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @return array
     */
    public static function setters()
    {
        return self::$setters;
    }

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @return array
     */
    public static function getters()
    {
        return self::$getters;
    }

    /**
     * The original name of the model.
     *
     * @return string
     */
    public function getModelName()
    {
        return self::$openAPIModelName;
    }

    public const CALCOLO_PRIMA_RATA_NORMALE = 'Normale';
    public const CALCOLO_PRIMA_RATA_IVA_INCLUSA = 'IvaInclusa';
    public const CALCOLO_PRIMA_RATA_SOLO_IVA = 'SoloIva';
    public const CALCOLO_PRIMA_RATA_SPESE_INCLUSE = 'SpeseIncluse';
    public const DECORRENZA_PRIMA_RATA_DATA_DOCUMENTO = 'DataDocumento';
    public const DECORRENZA_PRIMA_RATA_FINE_MESE = 'FineMese';
    public const DECORRENZA_PRIMA_RATA_DATA_INDICATA = 'DataIndicata';

    /**
     * Gets allowable values of the enum
     *
     * @return string[]
     */
    public function getCalcoloPrimaRataAllowableValues()
    {
        return [
            self::CALCOLO_PRIMA_RATA_NORMALE,
            self::CALCOLO_PRIMA_RATA_IVA_INCLUSA,
            self::CALCOLO_PRIMA_RATA_SOLO_IVA,
            self::CALCOLO_PRIMA_RATA_SPESE_INCLUSE,
        ];
    }

    /**
     * Gets allowable values of the enum
     *
     * @return string[]
     */
    public function getDecorrenzaPrimaRataAllowableValues()
    {
        return [
            self::DECORRENZA_PRIMA_RATA_DATA_DOCUMENTO,
            self::DECORRENZA_PRIMA_RATA_FINE_MESE,
            self::DECORRENZA_PRIMA_RATA_DATA_INDICATA,
        ];
    }

    /**
     * Associative array for storing property values
     *
     * @var mixed[]
     */
    protected $container = [];

    /**
     * Constructor
     *
     * @param mixed[]|null $data Associated array of property values
     *                      initializing the model
     */
    public function __construct(?array $data = null)
    {
        $this->setIfExists('id', $data ?? [], null);
        $this->setIfExists('concurrency_token', $data ?? [], null);
        $this->setIfExists('modalita_pagamento_id', $data ?? [], null);
        $this->setIfExists('modalita_pagamento', $data ?? [], null);
        $this->setIfExists('spesa_id', $data ?? [], null);
        $this->setIfExists('spesa', $data ?? [], null);
        $this->setIfExists('risorsa_finanziaria_id', $data ?? [], null);
        $this->setIfExists('risorsa_finanziaria', $data ?? [], null);
        $this->setIfExists('nome', $data ?? [], null);
        $this->setIfExists('calcolo_prima_rata', $data ?? [], null);
        $this->setIfExists('decorrenza_prima_rata', $data ?? [], null);
        $this->setIfExists('giorni_aggiuntivi', $data ?? [], null);
        $this->setIfExists('sconto', $data ?? [], null);
        $this->setIfExists('inizio_scadenze', $data ?? [], null);
        $this->setIfExists('periodicit', $data ?? [], null);
        $this->setIfExists('fine_mese', $data ?? [], null);
        $this->setIfExists('giorni_esatti', $data ?? [], null);
        $this->setIfExists('rate', $data ?? [], null);
        $this->setIfExists('note', $data ?? [], null);
    }

    /**
    * Sets $this->container[$variableName] to the given data or to the given default Value; if $variableName
    * is nullable and its value is set to null in the $fields array, then mark it as "set to null" in the
    * $this->openAPINullablesSetToNull array
    *
    * @param string $variableName
    * @param array  $fields
    * @param mixed  $defaultValue
    */
    private function setIfExists(string $variableName, array $fields, $defaultValue): void
    {
        if (self::isNullable($variableName) && array_key_exists($variableName, $fields) && is_null($fields[$variableName])) {
            $this->openAPINullablesSetToNull[] = $variableName;
        }

        $this->container[$variableName] = $fields[$variableName] ?? $defaultValue;
    }

    /**
     * Show all the invalid properties with reasons.
     *
     * @return array invalid properties with reasons
     */
    public function listInvalidProperties()
    {
        $invalidProperties = [];

        if ($this->container['nome'] === null) {
            $invalidProperties[] = "'nome' can't be null";
        }
        if ((mb_strlen($this->container['nome']) > 60)) {
            $invalidProperties[] = "invalid value for 'nome', the character length must be smaller than or equal to 60.";
        }

        if ((mb_strlen($this->container['nome']) < 0)) {
            $invalidProperties[] = "invalid value for 'nome', the character length must be bigger than or equal to 0.";
        }

        $allowedValues = $this->getCalcoloPrimaRataAllowableValues();
        if (!is_null($this->container['calcolo_prima_rata']) && !in_array($this->container['calcolo_prima_rata'], $allowedValues, true)) {
            $invalidProperties[] = sprintf(
                "invalid value '%s' for 'calcolo_prima_rata', must be one of '%s'",
                $this->container['calcolo_prima_rata'],
                implode("', '", $allowedValues)
            );
        }

        $allowedValues = $this->getDecorrenzaPrimaRataAllowableValues();
        if (!is_null($this->container['decorrenza_prima_rata']) && !in_array($this->container['decorrenza_prima_rata'], $allowedValues, true)) {
            $invalidProperties[] = sprintf(
                "invalid value '%s' for 'decorrenza_prima_rata', must be one of '%s'",
                $this->container['decorrenza_prima_rata'],
                implode("', '", $allowedValues)
            );
        }

        return $invalidProperties;
    }

    /**
     * Validate all the properties in the model
     * return true if all passed
     *
     * @return bool True if all properties are valid
     */
    public function valid()
    {
        return count($this->listInvalidProperties()) === 0;
    }


    /**
     * Gets id
     *
     * @return int|null
     */
    public function getId()
    {
        return $this->container['id'];
    }

    /**
     * Sets id
     *
     * @param int|null $id Identificativo univoco.
     *
     * @return self
     */
    public function setId($id)
    {
        if (is_null($id)) {
            throw new \InvalidArgumentException('non-nullable id cannot be null');
        }
        $this->container['id'] = $id;

        return $this;
    }

    /**
     * Gets concurrency_token
     *
     * @return int|null
     */
    public function getConcurrencyToken()
    {
        return $this->container['concurrency_token'];
    }

    /**
     * Sets concurrency_token
     *
     * @param int|null $concurrency_token Il token di concorrenza implementa il controllo di concorrenza ottimistica: a ogni operazione di aggiornamento o cancellazione il valore del token sul database viene confrontato con quello sull'entità. Se i valori coincidono, l'operazione viene eseguita; se differiscono, si assume che un altro utente abbia effettuato una scrittura nel frattempo e l'aggiornamento viene rifiutato.
     *
     * @return self
     */
    public function setConcurrencyToken($concurrency_token)
    {
        if (is_null($concurrency_token)) {
            throw new \InvalidArgumentException('non-nullable concurrency_token cannot be null');
        }
        $this->container['concurrency_token'] = $concurrency_token;

        return $this;
    }

    /**
     * Gets modalita_pagamento_id
     *
     * @return int|null
     */
    public function getModalitaPagamentoId()
    {
        return $this->container['modalita_pagamento_id'];
    }

    /**
     * Sets modalita_pagamento_id
     *
     * @param int|null $modalita_pagamento_id Identificativo univoco di `ModalitaPagamento`.
     *
     * @return self
     */
    public function setModalitaPagamentoId($modalita_pagamento_id)
    {
        if (is_null($modalita_pagamento_id)) {
            array_push($this->openAPINullablesSetToNull, 'modalita_pagamento_id');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('modalita_pagamento_id', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['modalita_pagamento_id'] = $modalita_pagamento_id;

        return $this;
    }

    /**
     * Gets modalita_pagamento
     *
     * @return \Amica\Sdk\Model\ModalitaPagamento|null
     */
    public function getModalitaPagamento()
    {
        return $this->container['modalita_pagamento'];
    }

    /**
     * Sets modalita_pagamento
     *
     * @param \Amica\Sdk\Model\ModalitaPagamento|null $modalita_pagamento modalita_pagamento
     *
     * @return self
     */
    public function setModalitaPagamento($modalita_pagamento)
    {
        if (is_null($modalita_pagamento)) {
            throw new \InvalidArgumentException('non-nullable modalita_pagamento cannot be null');
        }
        $this->container['modalita_pagamento'] = $modalita_pagamento;

        return $this;
    }

    /**
     * Gets spesa_id
     *
     * @return int|null
     */
    public function getSpesaId()
    {
        return $this->container['spesa_id'];
    }

    /**
     * Sets spesa_id
     *
     * @param int|null $spesa_id Identificativo univoco di `Spesa`.
     *
     * @return self
     */
    public function setSpesaId($spesa_id)
    {
        if (is_null($spesa_id)) {
            array_push($this->openAPINullablesSetToNull, 'spesa_id');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('spesa_id', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['spesa_id'] = $spesa_id;

        return $this;
    }

    /**
     * Gets spesa
     *
     * @return \Amica\Sdk\Model\Spesa|null
     */
    public function getSpesa()
    {
        return $this->container['spesa'];
    }

    /**
     * Sets spesa
     *
     * @param \Amica\Sdk\Model\Spesa|null $spesa spesa
     *
     * @return self
     */
    public function setSpesa($spesa)
    {
        if (is_null($spesa)) {
            throw new \InvalidArgumentException('non-nullable spesa cannot be null');
        }
        $this->container['spesa'] = $spesa;

        return $this;
    }

    /**
     * Gets risorsa_finanziaria_id
     *
     * @return int|null
     */
    public function getRisorsaFinanziariaId()
    {
        return $this->container['risorsa_finanziaria_id'];
    }

    /**
     * Sets risorsa_finanziaria_id
     *
     * @param int|null $risorsa_finanziaria_id Identificativo univoco di `RisorsaFinanziaria`.
     *
     * @return self
     */
    public function setRisorsaFinanziariaId($risorsa_finanziaria_id)
    {
        if (is_null($risorsa_finanziaria_id)) {
            array_push($this->openAPINullablesSetToNull, 'risorsa_finanziaria_id');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('risorsa_finanziaria_id', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['risorsa_finanziaria_id'] = $risorsa_finanziaria_id;

        return $this;
    }

    /**
     * Gets risorsa_finanziaria
     *
     * @return \Amica\Sdk\Model\RisorsaFinanziaria|null
     */
    public function getRisorsaFinanziaria()
    {
        return $this->container['risorsa_finanziaria'];
    }

    /**
     * Sets risorsa_finanziaria
     *
     * @param \Amica\Sdk\Model\RisorsaFinanziaria|null $risorsa_finanziaria risorsa_finanziaria
     *
     * @return self
     */
    public function setRisorsaFinanziaria($risorsa_finanziaria)
    {
        if (is_null($risorsa_finanziaria)) {
            throw new \InvalidArgumentException('non-nullable risorsa_finanziaria cannot be null');
        }
        $this->container['risorsa_finanziaria'] = $risorsa_finanziaria;

        return $this;
    }

    /**
     * Gets nome
     *
     * @return string
     */
    public function getNome()
    {
        return $this->container['nome'];
    }

    /**
     * Sets nome
     *
     * @param string $nome Nome, o descrizione.
     *
     * @return self
     */
    public function setNome($nome)
    {
        if (is_null($nome)) {
            throw new \InvalidArgumentException('non-nullable nome cannot be null');
        }
        if ((mb_strlen($nome) > 60)) {
            throw new \InvalidArgumentException('invalid length for $nome when calling Pagamento., must be smaller than or equal to 60.');
        }
        if ((mb_strlen($nome) < 0)) {
            throw new \InvalidArgumentException('invalid length for $nome when calling Pagamento., must be bigger than or equal to 0.');
        }

        $this->container['nome'] = $nome;

        return $this;
    }

    /**
     * Gets calcolo_prima_rata
     *
     * @return string|null
     */
    public function getCalcoloPrimaRata()
    {
        return $this->container['calcolo_prima_rata'];
    }

    /**
     * Sets calcolo_prima_rata
     *
     * @param string|null $calcolo_prima_rata Se e come l'IVA e le spese devono essere considerate nel calcolo della prima rata.
     *
     * @return self
     */
    public function setCalcoloPrimaRata($calcolo_prima_rata)
    {
        if (is_null($calcolo_prima_rata)) {
            throw new \InvalidArgumentException('non-nullable calcolo_prima_rata cannot be null');
        }
        $allowedValues = $this->getCalcoloPrimaRataAllowableValues();
        if (!in_array($calcolo_prima_rata, $allowedValues, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    "Invalid value '%s' for 'calcolo_prima_rata', must be one of '%s'",
                    $calcolo_prima_rata,
                    implode("', '", $allowedValues)
                )
            );
        }
        $this->container['calcolo_prima_rata'] = $calcolo_prima_rata;

        return $this;
    }

    /**
     * Gets decorrenza_prima_rata
     *
     * @return string|null
     */
    public function getDecorrenzaPrimaRata()
    {
        return $this->container['decorrenza_prima_rata'];
    }

    /**
     * Sets decorrenza_prima_rata
     *
     * @param string|null $decorrenza_prima_rata Da quando decorre il pagamento della prima rata.
     *
     * @return self
     */
    public function setDecorrenzaPrimaRata($decorrenza_prima_rata)
    {
        if (is_null($decorrenza_prima_rata)) {
            throw new \InvalidArgumentException('non-nullable decorrenza_prima_rata cannot be null');
        }
        $allowedValues = $this->getDecorrenzaPrimaRataAllowableValues();
        if (!in_array($decorrenza_prima_rata, $allowedValues, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    "Invalid value '%s' for 'decorrenza_prima_rata', must be one of '%s'",
                    $decorrenza_prima_rata,
                    implode("', '", $allowedValues)
                )
            );
        }
        $this->container['decorrenza_prima_rata'] = $decorrenza_prima_rata;

        return $this;
    }

    /**
     * Gets giorni_aggiuntivi
     *
     * @return int|null
     */
    public function getGiorniAggiuntivi()
    {
        return $this->container['giorni_aggiuntivi'];
    }

    /**
     * Sets giorni_aggiuntivi
     *
     * @param int|null $giorni_aggiuntivi Giorni extra da aggiungere ad ogni scadenza.
     *
     * @return self
     */
    public function setGiorniAggiuntivi($giorni_aggiuntivi)
    {
        if (is_null($giorni_aggiuntivi)) {
            throw new \InvalidArgumentException('non-nullable giorni_aggiuntivi cannot be null');
        }
        $this->container['giorni_aggiuntivi'] = $giorni_aggiuntivi;

        return $this;
    }

    /**
     * Gets sconto
     *
     * @return float|null
     */
    public function getSconto()
    {
        return $this->container['sconto'];
    }

    /**
     * Sets sconto
     *
     * @param float|null $sconto Sconto riconosciuto per l'utilizzo del pagamento (percentuale).
     *
     * @return self
     */
    public function setSconto($sconto)
    {
        if (is_null($sconto)) {
            throw new \InvalidArgumentException('non-nullable sconto cannot be null');
        }
        $this->container['sconto'] = $sconto;

        return $this;
    }

    /**
     * Gets inizio_scadenze
     *
     * @return int|null
     */
    public function getInizioScadenze()
    {
        return $this->container['inizio_scadenze'];
    }

    /**
     * Sets inizio_scadenze
     *
     * @param int|null $inizio_scadenze Periodicità della prima rata. Per le successive, impostare `Periodicità`.
     *
     * @return self
     */
    public function setInizioScadenze($inizio_scadenze)
    {
        if (is_null($inizio_scadenze)) {
            throw new \InvalidArgumentException('non-nullable inizio_scadenze cannot be null');
        }
        $this->container['inizio_scadenze'] = $inizio_scadenze;

        return $this;
    }

    /**
     * Gets periodicit
     *
     * @return int|null
     */
    public function getPeriodicit()
    {
        return $this->container['periodicit'];
    }

    /**
     * Sets periodicit
     *
     * @param int|null $periodicit Periodicità delle rate successive alla prima. Per la prima rata, impostare `InizioScadenze`. Default impostato a 30.
     *
     * @return self
     */
    public function setPeriodicit($periodicit)
    {
        if (is_null($periodicit)) {
            throw new \InvalidArgumentException('non-nullable periodicit cannot be null');
        }
        $this->container['periodicit'] = $periodicit;

        return $this;
    }

    /**
     * Gets fine_mese
     *
     * @return bool|null
     */
    public function getFineMese()
    {
        return $this->container['fine_mese'];
    }

    /**
     * Sets fine_mese
     *
     * @param bool|null $fine_mese Indica se le scadenze devono essere riportate a fine mese.
     *
     * @return self
     */
    public function setFineMese($fine_mese)
    {
        if (is_null($fine_mese)) {
            throw new \InvalidArgumentException('non-nullable fine_mese cannot be null');
        }
        $this->container['fine_mese'] = $fine_mese;

        return $this;
    }

    /**
     * Gets giorni_esatti
     *
     * @return bool|null
     */
    public function getGiorniEsatti()
    {
        return $this->container['giorni_esatti'];
    }

    /**
     * Sets giorni_esatti
     *
     * @param bool|null $giorni_esatti Indica se il pagamento è utilizzato nel caso di 'Art. 62 prodotti alimentari (giorni esatti)'.
     *
     * @return self
     */
    public function setGiorniEsatti($giorni_esatti)
    {
        if (is_null($giorni_esatti)) {
            throw new \InvalidArgumentException('non-nullable giorni_esatti cannot be null');
        }
        $this->container['giorni_esatti'] = $giorni_esatti;

        return $this;
    }

    /**
     * Gets rate
     *
     * @return int|null
     */
    public function getRate()
    {
        return $this->container['rate'];
    }

    /**
     * Sets rate
     *
     * @param int|null $rate Numero di rate.
     *
     * @return self
     */
    public function setRate($rate)
    {
        if (is_null($rate)) {
            throw new \InvalidArgumentException('non-nullable rate cannot be null');
        }
        $this->container['rate'] = $rate;

        return $this;
    }

    /**
     * Gets note
     *
     * @return string|null
     */
    public function getNote()
    {
        return $this->container['note'];
    }

    /**
     * Sets note
     *
     * @param string|null $note Note.
     *
     * @return self
     */
    public function setNote($note)
    {
        if (is_null($note)) {
            array_push($this->openAPINullablesSetToNull, 'note');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('note', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['note'] = $note;

        return $this;
    }
    /**
     * Returns true if offset exists. False otherwise.
     *
     * @param integer $offset Offset
     *
     * @return boolean
     */
    public function offsetExists($offset): bool
    {
        return isset($this->container[$offset]);
    }

    /**
     * Gets offset.
     *
     * @param integer $offset Offset
     *
     * @return mixed|null
     */
    #[\ReturnTypeWillChange]
    public function offsetGet($offset)
    {
        return $this->container[$offset] ?? null;
    }

    /**
     * Sets value based on offset.
     *
     * @param int|null $offset Offset
     * @param mixed    $value  Value to be set
     *
     * @return void
     */
    public function offsetSet($offset, $value): void
    {
        if (is_null($offset)) {
            $this->container[] = $value;
        } else {
            $this->container[$offset] = $value;
        }
    }

    /**
     * Unsets offset.
     *
     * @param integer $offset Offset
     *
     * @return void
     */
    public function offsetUnset($offset): void
    {
        unset($this->container[$offset]);
    }

    /**
     * Serializes the object to a value that can be serialized natively by json_encode().
     * @link https://www.php.net/manual/en/jsonserializable.jsonserialize.php
     *
     * @return mixed Returns data which can be serialized by json_encode(), which is a value
     * of any type other than a resource.
     */
    #[\ReturnTypeWillChange]
    public function jsonSerialize()
    {
       return ObjectSerializer::sanitizeForSerialization($this);
    }

    /**
     * Gets the string presentation of the object
     *
     * @return string
     */
    public function __toString()
    {
        return json_encode(
            ObjectSerializer::sanitizeForSerialization($this),
            JSON_PRETTY_PRINT
        );
    }

    /**
     * Gets a header-safe presentation of the object
     *
     * @return string
     */
    public function toHeaderValue()
    {
        return json_encode(ObjectSerializer::sanitizeForSerialization($this));
    }
}


