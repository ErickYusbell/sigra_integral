<?php
/**
 * OdooClient - Cliente XML-RPC para Odoo 20+
 *
 * Este cliente usa XML-RPC (endpoints /xmlrpc/2/common y /xmlrpc/2/object).
 *
 * IMPORTANTE sobre Odoo 20:
 * Los dominios con condiciones (ej. [["state","=","installed"]]) fallan al
 * deserializarse devolviendo "Domain() invalid item in domain: ...".
 * Por eso se usa busqueda SIN dominio (dominio vacio) y se filtra en PHP.
 */

class OdooClient {
    private array $cfg;
    private ?int $uid = null;

    /** Cache de mapas sigra_id => odoo_id por modelo+campo. */
    private array $sigraCache = [];

    public function __construct(array $cfg) {
        $this->cfg = $cfg;
    }

    /**
     * Verificar que la configuracion minima este presente.
     */
    public function isConfigured(): bool {
        foreach (['url', 'db', 'user', 'password'] as $k) {
            if (empty($this->cfg[$k])) {
                return false;
            }
        }
        return true;
    }

    public function getUid(): ?int {
        return $this->uid;
    }

    /**
     * Autenticar contra /xmlrpc/2/common (metodo 'authenticate').
     * Devuelve el uid del usuario.
     */
    public function authenticate(): int {
        // Odoo 20 exige un 4o parametro user_agent_env (struct).
        $xml = $this->buildXml('authenticate', [
            $this->cfg['db'],
            $this->cfg['user'],
            $this->cfg['password'],
            ['interactive' => false],
        ]);

        $response = $this->post('/xmlrpc/2/common', $xml);
        if ($response === null) {
            throw new Exception('Sin respuesta del servidor Odoo en /xmlrpc/2/common');
        }

        $decoded = $this->parse($response);
        if (!is_int($decoded) || $decoded <= 0) {
            throw new Exception('Autenticacion Odoo fallida (usuario/clave/base incorrectos)');
        }

        $this->uid = $decoded;
        return $decoded;
    }

    /**
     * Ejecutar un metodo de modelo via execute_kw en /xmlrpc/2/object.
     */
    public function execute_kw(string $model, string $method, array $args = [], array $kwargs = []): mixed {
        if ($this->uid === null) {
            $this->authenticate();
        }

        $xml = $this->buildXml('execute_kw', [
            $this->cfg['db'],
            $this->uid,
            $this->cfg['password'],
            $model,
            $method,
            $args,
            $kwargs,
        ]);

        $response = $this->post('/xmlrpc/2/object', $xml);
        if ($response === null) {
            return null;
        }

        return $this->parse($response);
    }

    /**
     * Enviar XML por POST al endpoint indicado.
     */
    private function post(string $endpoint, string $xml): ?string {
        $url = rtrim($this->cfg['url'], '/') . $endpoint;

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST           => true,
            CURLOPT_HTTPHEADER     => ['Content-Type: text/xml'],
            CURLOPT_POSTFIELDS     => $xml,
            CURLOPT_TIMEOUT        => (int)($this->cfg['timeout'] ?? 30),
        ]);

        $response = curl_exec($ch);
        $httpCode = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $error    = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            throw new Exception('Error de conexion con Odoo: ' . $error);
        }
        if ($httpCode !== 200) {
            return null;
        }

        return $response;
    }

    /**
     * Construir el documento XML de la peticion.
     */
    private function buildXml(string $methodName, array $args): string {
        $params = '';
        foreach ($args as $arg) {
            $params .= '<param><value>' . $this->encode($arg) . '</value></param>' . "\n";
        }

        return '<?xml version="1.0"?>' . "\n"
             . '<methodCall>' . "\n"
             . '<methodName>' . $methodName . '</methodName>' . "\n"
             . '<params>' . "\n" . $params . '</params>' . "\n"
             . '</methodCall>' . "\n";
    }

    /**
     * Codificar un valor PHP a XML-RPC.
     */
    private function encode(mixed $value): string {
        if ($value === null || $value === false && !is_bool($value)) {
            return '<nil/>';
        }
        if (is_bool($value)) {
            return $value ? '<boolean>1</boolean>' : '<boolean>0</boolean>';
        }
        if (is_int($value)) {
            return '<int>' . $value . '</int>';
        }
        if (is_float($value)) {
            return '<double>' . $value . '</double>';
        }
        if (is_string($value)) {
            return '<string>' . htmlspecialchars($value, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</string>';
        }
        if (is_array($value)) {
            if (count($value) === 0) {
                return '<array><data></data></array>';
            }

            $keys = array_keys($value);
            $isList = (reset($keys) === 0 && $keys === range(0, count($value) - 1));

            if ($isList) {
                $data = '';
                foreach ($value as $item) {
                    $data .= '<value>' . $this->encode($item) . '</value>';
                }
                return '<array><data>' . $data . '</data></array>';
            }

            $members = '';
            foreach ($value as $key => $val) {
                $members .= '<member>'
                          . '<name>' . htmlspecialchars((string)$key, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</name>'
                          . '<value>' . $this->encode($val) . '</value>'
                          . '</member>';
            }
            return '<struct>' . $members . '</struct>';
        }

        return '<string>' . htmlspecialchars((string)$value, ENT_XML1 | ENT_COMPAT, 'UTF-8') . '</string>';
    }

    /**
     * Parsear la respuesta XML de Odoo.
     */
    private function parse(string $response): mixed {
        $xml = @simplexml_load_string($response, 'SimpleXMLElement', LIBXML_NOCDATA);
        if ($xml === false) {
            throw new Exception('Respuesta XML invalida de Odoo');
        }

        // Fault de Odoo
        if (isset($xml->fault)) {
            $fault  = $this->decode($xml->fault->value);
            $code   = $fault['faultCode']   ?? '?';
            $string = $fault['faultString'] ?? 'desconocido';
            throw new Exception("Odoo fault $code: $string");
        }

        if (!isset($xml->params->param->value)) {
            return null;
        }

        return $this->decode($xml->params->param->value);
    }

    /**
     * Decodificar un nodo <value> de XML-RPC a un valor PHP.
     */
    private function decode(SimpleXMLElement $valueNode): mixed {
        // <value> envuelve exactamente un tipo: <int>, <string>, <array>, <struct>,...
        $children = $valueNode->children();
        if (count($children) === 0) {
            return (string)$valueNode;
        }

        $node = $children[0];
        $name = $node->getName();

        switch ($name) {
            case 'int':
            case 'i4':
                return (int)(string)$node;

            case 'boolean':
                return trim((string)$node) === '1';

            case 'double':
                return (float)(string)$node;

            case 'string':
                return (string)$node;

            case 'nil':
                return null;

            case 'array':
                return $this->decodeArray($node);

            case 'struct':
                return $this->decodeStruct($node);
        }

        return (string)$node;
    }

    /**
     * <array><data><value>...</value>...</data></array>
     */
    private function decodeArray(SimpleXMLElement $arrayNode): array {
        $result = [];
        if (!isset($arrayNode->data)) {
            return $result;
        }
        foreach ($arrayNode->data->value as $valueNode) {
            $result[] = $this->decode($valueNode);
        }
        return $result;
    }

    /**
     * <struct><member><name>k</name><value>v</value></member>...</struct>
     */
    private function decodeStruct(SimpleXMLElement $structNode): array {
        $result = [];
        foreach ($structNode->member as $member) {
            $key = (string)$member->name;
            $result[$key] = isset($member->value) ? $this->decode($member->value) : null;
        }
        return $result;
    }

    // ------------------------------------------------------------------
    // Helpers de alto nivel
    // ------------------------------------------------------------------

    /**
     * Leer registros por ID.
     */
    public function read(string $model, int|array $ids, array $fields = []): array {
        $ids = is_int($ids) ? [$ids] : array_values($ids);
        $res = $this->execute_kw($model, 'read', $ids, ['fields' => $fields]);
        return is_array($res) ? $res : [];
    }

    /**
     * Obtener registros SIN dominio (workaround del bug de dominios en Odoo 20).
     */
    public function searchAll(string $model, array $fields = [], int $limit = 1000): array {
        $res = $this->execute_kw($model, 'search_read', [[]], [
            'fields' => $fields,
            'limit'  => $limit,
        ]);
        return is_array($res) ? $res : [];
    }

    /**
     * Crear un registro.
     */
    public function create(string $model, array $values): int {
        $res = $this->execute_kw($model, 'create', [$values]);
        return is_int($res) ? $res : 0;
    }

    /**
     * Actualizar un registro.
     */
    public function write(string $model, int $id, array $values): bool {
        return (bool)$this->execute_kw($model, 'write', [[$id], $values]);
    }

    /**
     * Insertar o actualizar un registro de SIGRA en Odoo.
     *
     * Odoo 20 falla al deserializar dominios con condiciones, por eso el
     * mapeo se resuelve en PHP con una sola lectura por modelo (cacheada).
     *
     * @return int id del registro en Odoo
     */
    public function upsertBySigra(string $model, string $sigraField, mixed $sigraId, array $values): int {
        $cacheKey = $model . '|' . $sigraField;

        if (!isset($this->sigraCache[$cacheKey])) {
            $rows = $this->searchAll($model, ['id', $sigraField], 5000);
            $map = [];
            foreach ($rows as $row) {
                if (!isset($row[$sigraField])) {
                    continue;
                }
                $map[(string)$row[$sigraField]] = (int)$row['id'];
            }
            $this->sigraCache[$cacheKey] = $map;
        }

        $key = (string)$sigraId;

        if (isset($this->sigraCache[$cacheKey][$key])) {
            $id = $this->sigraCache[$cacheKey][$key];
            $this->write($model, $id, $values);
            return $id;
        }

        $values[$sigraField] = is_numeric($sigraId) ? (int)$sigraId : $sigraId;
        $id = $this->create($model, $values);
        if ($id > 0) {
            $this->sigraCache[$cacheKey][$key] = $id;
        }
        return $id;
    }
}
