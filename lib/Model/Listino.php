<?php
/**
 * Listino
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
 * Listino Class Doc Comment
 *
 * @category Class
 * @description Listino.
 * @package  Amica\Sdk
 * @author   OpenAPI Generator team
 * @link     https://openapi-generator.tech
 * @implements \ArrayAccess<string, mixed>
 */
class Listino implements ModelInterface, ArrayAccess, \JsonSerializable
{
    public const DISCRIMINATOR = null;

    /**
      * The original name of the model.
      *
      * @var string
      */
    protected static $openAPIModelName = 'Listino';

    /**
      * Array of property to type mappings. Used for (de)serialization
      *
      * @var string[]
      */
    protected static $openAPITypes = [
        'id' => 'int',
        'concurrency_token' => 'int',
        'fornitore_id' => 'int',
        'fornitore' => '\Amica\Sdk\Model\Anagrafica',
        'valuta_id' => 'int',
        'valuta' => '\Amica\Sdk\Model\Valuta',
        'nome' => 'string',
        'iva_inclusa' => 'bool',
        'ricarico' => 'float',
        'data_creazione' => '\DateTime',
        'valido_dal' => '\DateTime',
        'valido_al' => '\DateTime',
        'tipo_listino' => 'string',
        'calcolo_prezzi' => 'string',
        'note' => 'string',
        'righe' => '\Amica\Sdk\Model\Prezzo[]'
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
        'fornitore_id' => 'int32',
        'fornitore' => null,
        'valuta_id' => 'int32',
        'valuta' => null,
        'nome' => null,
        'iva_inclusa' => null,
        'ricarico' => 'double',
        'data_creazione' => 'date-time',
        'valido_dal' => 'date-time',
        'valido_al' => 'date-time',
        'tipo_listino' => null,
        'calcolo_prezzi' => null,
        'note' => null,
        'righe' => null
    ];

    /**
      * Array of nullable properties. Used for (de)serialization
      *
      * @var boolean[]
      */
    protected static array $openAPINullables = [
        'id' => false,
        'concurrency_token' => false,
        'fornitore_id' => true,
        'fornitore' => false,
        'valuta_id' => true,
        'valuta' => false,
        'nome' => false,
        'iva_inclusa' => false,
        'ricarico' => false,
        'data_creazione' => true,
        'valido_dal' => true,
        'valido_al' => true,
        'tipo_listino' => false,
        'calcolo_prezzi' => false,
        'note' => true,
        'righe' => true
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
        'fornitore_id' => 'fornitoreId',
        'fornitore' => 'fornitore',
        'valuta_id' => 'valutaId',
        'valuta' => 'valuta',
        'nome' => 'nome',
        'iva_inclusa' => 'ivaInclusa',
        'ricarico' => 'ricarico',
        'data_creazione' => 'dataCreazione',
        'valido_dal' => 'validoDal',
        'valido_al' => 'validoAl',
        'tipo_listino' => 'tipoListino',
        'calcolo_prezzi' => 'calcoloPrezzi',
        'note' => 'note',
        'righe' => 'righe'
    ];

    /**
     * Array of attributes to setter functions (for deserialization of responses)
     *
     * @var string[]
     */
    protected static $setters = [
        'id' => 'setId',
        'concurrency_token' => 'setConcurrencyToken',
        'fornitore_id' => 'setFornitoreId',
        'fornitore' => 'setFornitore',
        'valuta_id' => 'setValutaId',
        'valuta' => 'setValuta',
        'nome' => 'setNome',
        'iva_inclusa' => 'setIvaInclusa',
        'ricarico' => 'setRicarico',
        'data_creazione' => 'setDataCreazione',
        'valido_dal' => 'setValidoDal',
        'valido_al' => 'setValidoAl',
        'tipo_listino' => 'setTipoListino',
        'calcolo_prezzi' => 'setCalcoloPrezzi',
        'note' => 'setNote',
        'righe' => 'setRighe'
    ];

    /**
     * Array of attributes to getter functions (for serialization of requests)
     *
     * @var string[]
     */
    protected static $getters = [
        'id' => 'getId',
        'concurrency_token' => 'getConcurrencyToken',
        'fornitore_id' => 'getFornitoreId',
        'fornitore' => 'getFornitore',
        'valuta_id' => 'getValutaId',
        'valuta' => 'getValuta',
        'nome' => 'getNome',
        'iva_inclusa' => 'getIvaInclusa',
        'ricarico' => 'getRicarico',
        'data_creazione' => 'getDataCreazione',
        'valido_dal' => 'getValidoDal',
        'valido_al' => 'getValidoAl',
        'tipo_listino' => 'getTipoListino',
        'calcolo_prezzi' => 'getCalcoloPrezzi',
        'note' => 'getNote',
        'righe' => 'getRighe'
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

    public const TIPO_LISTINO_VENDITE = 'Vendite';
    public const TIPO_LISTINO_ACQUISTI = 'Acquisti';
    public const CALCOLO_PREZZI_MANUALE = 'Manuale';
    public const CALCOLO_PREZZI_COSTO_ULTIMO_PER_LISTINO = 'CostoUltimoPerListino';
    public const CALCOLO_PREZZI_COSTO_ULTIMO_PER_ARTICOLO = 'CostoUltimoPerArticolo';
    public const CALCOLO_PREZZI_COSTO_MEDIO_PER_LISTINO = 'CostoMedioPerListino';
    public const CALCOLO_PREZZI_COSTO_MEDIO_PER_ARTICOLO = 'CostoMedioPerArticolo';

    /**
     * Gets allowable values of the enum
     *
     * @return string[]
     */
    public function getTipoListinoAllowableValues()
    {
        return [
            self::TIPO_LISTINO_VENDITE,
            self::TIPO_LISTINO_ACQUISTI,
        ];
    }

    /**
     * Gets allowable values of the enum
     *
     * @return string[]
     */
    public function getCalcoloPrezziAllowableValues()
    {
        return [
            self::CALCOLO_PREZZI_MANUALE,
            self::CALCOLO_PREZZI_COSTO_ULTIMO_PER_LISTINO,
            self::CALCOLO_PREZZI_COSTO_ULTIMO_PER_ARTICOLO,
            self::CALCOLO_PREZZI_COSTO_MEDIO_PER_LISTINO,
            self::CALCOLO_PREZZI_COSTO_MEDIO_PER_ARTICOLO,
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
        $this->setIfExists('fornitore_id', $data ?? [], null);
        $this->setIfExists('fornitore', $data ?? [], null);
        $this->setIfExists('valuta_id', $data ?? [], null);
        $this->setIfExists('valuta', $data ?? [], null);
        $this->setIfExists('nome', $data ?? [], null);
        $this->setIfExists('iva_inclusa', $data ?? [], null);
        $this->setIfExists('ricarico', $data ?? [], null);
        $this->setIfExists('data_creazione', $data ?? [], null);
        $this->setIfExists('valido_dal', $data ?? [], null);
        $this->setIfExists('valido_al', $data ?? [], null);
        $this->setIfExists('tipo_listino', $data ?? [], null);
        $this->setIfExists('calcolo_prezzi', $data ?? [], null);
        $this->setIfExists('note', $data ?? [], null);
        $this->setIfExists('righe', $data ?? [], null);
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
        if ((mb_strlen($this->container['nome']) > 40)) {
            $invalidProperties[] = "invalid value for 'nome', the character length must be smaller than or equal to 40.";
        }

        if ((mb_strlen($this->container['nome']) < 0)) {
            $invalidProperties[] = "invalid value for 'nome', the character length must be bigger than or equal to 0.";
        }

        $allowedValues = $this->getTipoListinoAllowableValues();
        if (!is_null($this->container['tipo_listino']) && !in_array($this->container['tipo_listino'], $allowedValues, true)) {
            $invalidProperties[] = sprintf(
                "invalid value '%s' for 'tipo_listino', must be one of '%s'",
                $this->container['tipo_listino'],
                implode("', '", $allowedValues)
            );
        }

        $allowedValues = $this->getCalcoloPrezziAllowableValues();
        if (!is_null($this->container['calcolo_prezzi']) && !in_array($this->container['calcolo_prezzi'], $allowedValues, true)) {
            $invalidProperties[] = sprintf(
                "invalid value '%s' for 'calcolo_prezzi', must be one of '%s'",
                $this->container['calcolo_prezzi'],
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
     * Gets fornitore_id
     *
     * @return int|null
     */
    public function getFornitoreId()
    {
        return $this->container['fornitore_id'];
    }

    /**
     * Sets fornitore_id
     *
     * @param int|null $fornitore_id Identificativo univoco di `Anagrafica` (fornitore).
     *
     * @return self
     */
    public function setFornitoreId($fornitore_id)
    {
        if (is_null($fornitore_id)) {
            array_push($this->openAPINullablesSetToNull, 'fornitore_id');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('fornitore_id', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['fornitore_id'] = $fornitore_id;

        return $this;
    }

    /**
     * Gets fornitore
     *
     * @return \Amica\Sdk\Model\Anagrafica|null
     */
    public function getFornitore()
    {
        return $this->container['fornitore'];
    }

    /**
     * Sets fornitore
     *
     * @param \Amica\Sdk\Model\Anagrafica|null $fornitore fornitore
     *
     * @return self
     */
    public function setFornitore($fornitore)
    {
        if (is_null($fornitore)) {
            throw new \InvalidArgumentException('non-nullable fornitore cannot be null');
        }
        $this->container['fornitore'] = $fornitore;

        return $this;
    }

    /**
     * Gets valuta_id
     *
     * @return int|null
     */
    public function getValutaId()
    {
        return $this->container['valuta_id'];
    }

    /**
     * Sets valuta_id
     *
     * @param int|null $valuta_id Identificativo univoco di `Valuta` (valuta).
     *
     * @return self
     */
    public function setValutaId($valuta_id)
    {
        if (is_null($valuta_id)) {
            array_push($this->openAPINullablesSetToNull, 'valuta_id');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('valuta_id', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['valuta_id'] = $valuta_id;

        return $this;
    }

    /**
     * Gets valuta
     *
     * @return \Amica\Sdk\Model\Valuta|null
     */
    public function getValuta()
    {
        return $this->container['valuta'];
    }

    /**
     * Sets valuta
     *
     * @param \Amica\Sdk\Model\Valuta|null $valuta valuta
     *
     * @return self
     */
    public function setValuta($valuta)
    {
        if (is_null($valuta)) {
            throw new \InvalidArgumentException('non-nullable valuta cannot be null');
        }
        $this->container['valuta'] = $valuta;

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
     * @param string $nome Nome del listino.
     *
     * @return self
     */
    public function setNome($nome)
    {
        if (is_null($nome)) {
            throw new \InvalidArgumentException('non-nullable nome cannot be null');
        }
        if ((mb_strlen($nome) > 40)) {
            throw new \InvalidArgumentException('invalid length for $nome when calling Listino., must be smaller than or equal to 40.');
        }
        if ((mb_strlen($nome) < 0)) {
            throw new \InvalidArgumentException('invalid length for $nome when calling Listino., must be bigger than or equal to 0.');
        }

        $this->container['nome'] = $nome;

        return $this;
    }

    /**
     * Gets iva_inclusa
     *
     * @return bool|null
     */
    public function getIvaInclusa()
    {
        return $this->container['iva_inclusa'];
    }

    /**
     * Sets iva_inclusa
     *
     * @param bool|null $iva_inclusa Indica se i prezzi base sono IVA inclusa oppure no.
     *
     * @return self
     */
    public function setIvaInclusa($iva_inclusa)
    {
        if (is_null($iva_inclusa)) {
            throw new \InvalidArgumentException('non-nullable iva_inclusa cannot be null');
        }
        $this->container['iva_inclusa'] = $iva_inclusa;

        return $this;
    }

    /**
     * Gets ricarico
     *
     * @return float|null
     */
    public function getRicarico()
    {
        return $this->container['ricarico'];
    }

    /**
     * Sets ricarico
     *
     * @param float|null $ricarico Ricarico da applicare ai prezzi base di tutte le righe del listino.
     *
     * @return self
     */
    public function setRicarico($ricarico)
    {
        if (is_null($ricarico)) {
            throw new \InvalidArgumentException('non-nullable ricarico cannot be null');
        }
        $this->container['ricarico'] = $ricarico;

        return $this;
    }

    /**
     * Gets data_creazione
     *
     * @return \DateTime|null
     */
    public function getDataCreazione()
    {
        return $this->container['data_creazione'];
    }

    /**
     * Sets data_creazione
     *
     * @param \DateTime|null $data_creazione Data di creazione.
     *
     * @return self
     */
    public function setDataCreazione($data_creazione)
    {
        if (is_null($data_creazione)) {
            array_push($this->openAPINullablesSetToNull, 'data_creazione');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('data_creazione', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['data_creazione'] = $data_creazione;

        return $this;
    }

    /**
     * Gets valido_dal
     *
     * @return \DateTime|null
     */
    public function getValidoDal()
    {
        return $this->container['valido_dal'];
    }

    /**
     * Sets valido_dal
     *
     * @param \DateTime|null $valido_dal Inizio validità del listino.
     *
     * @return self
     */
    public function setValidoDal($valido_dal)
    {
        if (is_null($valido_dal)) {
            array_push($this->openAPINullablesSetToNull, 'valido_dal');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('valido_dal', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['valido_dal'] = $valido_dal;

        return $this;
    }

    /**
     * Gets valido_al
     *
     * @return \DateTime|null
     */
    public function getValidoAl()
    {
        return $this->container['valido_al'];
    }

    /**
     * Sets valido_al
     *
     * @param \DateTime|null $valido_al Fine validità del listino.
     *
     * @return self
     */
    public function setValidoAl($valido_al)
    {
        if (is_null($valido_al)) {
            array_push($this->openAPINullablesSetToNull, 'valido_al');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('valido_al', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['valido_al'] = $valido_al;

        return $this;
    }

    /**
     * Gets tipo_listino
     *
     * @return string|null
     */
    public function getTipoListino()
    {
        return $this->container['tipo_listino'];
    }

    /**
     * Sets tipo_listino
     *
     * @param string|null $tipo_listino Tipo di listino.
     *
     * @return self
     */
    public function setTipoListino($tipo_listino)
    {
        if (is_null($tipo_listino)) {
            throw new \InvalidArgumentException('non-nullable tipo_listino cannot be null');
        }
        $allowedValues = $this->getTipoListinoAllowableValues();
        if (!in_array($tipo_listino, $allowedValues, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    "Invalid value '%s' for 'tipo_listino', must be one of '%s'",
                    $tipo_listino,
                    implode("', '", $allowedValues)
                )
            );
        }
        $this->container['tipo_listino'] = $tipo_listino;

        return $this;
    }

    /**
     * Gets calcolo_prezzi
     *
     * @return string|null
     */
    public function getCalcoloPrezzi()
    {
        return $this->container['calcolo_prezzi'];
    }

    /**
     * Sets calcolo_prezzi
     *
     * @param string|null $calcolo_prezzi Modalità di calcolo dei prezzi del listino.
     *
     * @return self
     */
    public function setCalcoloPrezzi($calcolo_prezzi)
    {
        if (is_null($calcolo_prezzi)) {
            throw new \InvalidArgumentException('non-nullable calcolo_prezzi cannot be null');
        }
        $allowedValues = $this->getCalcoloPrezziAllowableValues();
        if (!in_array($calcolo_prezzi, $allowedValues, true)) {
            throw new \InvalidArgumentException(
                sprintf(
                    "Invalid value '%s' for 'calcolo_prezzi', must be one of '%s'",
                    $calcolo_prezzi,
                    implode("', '", $allowedValues)
                )
            );
        }
        $this->container['calcolo_prezzi'] = $calcolo_prezzi;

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
     * Gets righe
     *
     * @return \Amica\Sdk\Model\Prezzo[]|null
     */
    public function getRighe()
    {
        return $this->container['righe'];
    }

    /**
     * Sets righe
     *
     * @param \Amica\Sdk\Model\Prezzo[]|null $righe Righe del listino.
     *
     * @return self
     */
    public function setRighe($righe)
    {
        if (is_null($righe)) {
            array_push($this->openAPINullablesSetToNull, 'righe');
        } else {
            $nullablesSetToNull = $this->getOpenAPINullablesSetToNull();
            $index = array_search('righe', $nullablesSetToNull);
            if ($index !== FALSE) {
                unset($nullablesSetToNull[$index]);
                $this->setOpenAPINullablesSetToNull($nullablesSetToNull);
            }
        }
        $this->container['righe'] = $righe;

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


