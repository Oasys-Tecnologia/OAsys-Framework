<?php

namespace Framework\Core;

use Framework\Auth\Autenticator;
use Framework\Core\Router\OrderFactory;
use Framework\Core\Router\OrderProcessing;
use Framework\Infrastructure\DB\Persistence\Storage\PdoStorage;
use Framework\Infrastructure\ENV\EnvUtils;
use Framework\Infrastructure\Exceptions\IException;
use Framework\Interface\Domain\Log\ErrorLog;
use Framework\Interface\Domain\Log\RouteLog;
use Framework\Interface\Domain\Router\Order;
use Framework\Interface\Domain\Router\Rota;
use Framework\Interface\Domain\Usuario\Usuario;
use Framework\Interface\Infrastructure\Persistence\Core\RotaRepository;
use Framework\Interface\Infrastructure\Persistence\Sistema\Log\ErrorLogRepository;
use Framework\Interface\Infrastructure\Persistence\Sistema\Log\RouteLogRepository;
use Framework\Interface\Infrastructure\Persistence\Sistema\Usuario\UsuarioRepository;

/**
 * Classe principal.
 * Gerencia as requisições/retornos e a conexão com o banco de dados.
 *
 * @since 16/03/2025
 * @author Iago Oliveira <prog.iago.oliveira@gmail.com>
 */
class Main
{
    private static $dBConfig;
    private static EnvUtils $env;
    private static \PDO $connection;
    private static PdoStorage $pdoStorage;

    private static ?string $route;
    private static ?Rota $rota = null;
    private static Order $order;
    private static ?int $usuarioId;
    private static ?bool $usuarioAdmin = null;
    private static ?string $tenant;

    public function __construct($route, RotaRepository $oRotaMapper, $path_info = null)
    {
        self::$route = $route;
        $this->initialCall($route, $oRotaMapper, $path_info);
    }

    public function initialCall($route, RotaRepository $oRotaMapper, $path_info = null) {
        if (isset($path_info)) {
            $path = parse_url($_SERVER["REQUEST_URI"], PHP_URL_PATH);
            $path_limpo = ltrim($path, '/');
            $stripped_path = explode('/', $path_limpo);

            if (isset($stripped_path[0], $stripped_path[1]) && $stripped_path[0] == 'api') {
                $midleware = new ApiMidleware($stripped_path[1]);

                if (isset($stripped_path[2])) {
                    $midleware->call($_SERVER['REQUEST_METHOD'], $stripped_path[2], $stripped_path);
                    return;
                }
            }

            self::setNotFoundException('INVALID PATH');
        }

        self::$rota = $oRotaMapper->findByRoute(self::$route);
        $this->execute(new OrderFactory(self::$rota), $route);
    }

    protected function setUsuarioId($usuarioId)
    {
        self::$usuarioId = $usuarioId;
        self::$usuarioAdmin = null;
    }

    /** Se o usuário logado é o admin da Oasys (Usuario::EMAIL_ADMIN). */
    public static function isUsuarioAdmin(): bool
    {
        $usuarioId = self::$usuarioId ?? null;
        if (!$usuarioId) {
            return false;
        }

        if (self::$usuarioAdmin === null) {
            /** @var Usuario|null $usuario */
            $usuario = (new UsuarioRepository(self::getConnection()))->findBy('id', $usuarioId);
            self::$usuarioAdmin = (bool) $usuario?->isAdmin();
        }

        return self::$usuarioAdmin;
    }

    public static function getUsuarioId()
    {
        return self::$usuarioId;
    }

    public static function getRota(): ?Rota
    {
        return self::$rota;
    }

    public static function setTenant(string $tenant)
    {
        self::$tenant = $tenant;
    }

    public static function getTenant()
    {
        if (isset($_SESSION['cliente'])) {
            return $_SESSION['cliente'];
        }

        if (isset(self::$tenant)) {
            return self::$tenant;
        }

        return null;
    }


    public static function setBdConfig($aBDConfig)
    {
        if (!self::$dBConfig) {
            self::$dBConfig = $aBDConfig;
            return;
        }

        throw new \BadMethodCallException("Não é possível sobrescrever as configurações de banco de dados!");
    }

    public static function setEnvClass(EnvUtils $envClass) {
        self::$env = $envClass;
    }

    /**
     * Verifica se a rota passada por parâmetro é igual a rota requisitada.
     * @param $route
     * @return bool
     */
    public static function isRoute($route)
    {
        if (isset(self::$route)) {
            return self::$route == $route;
        }

        return false;
    }


    /**
     * Retorna o pedido gerado a partir da rota requisitada.
     * @return Order
     */
    public static function getOrder()
    {
        return self::$order;
    }

    /**
     * Reaiza o processamento da rota por meio de um pedido (Order).
     * @param OrderFactory $factory - Fábrica de pedido, instância o pedido de acordo com a rota.
     * @param $route - Rota requisitada.
     * @return void
     */
    private function execute(OrderFactory $factory, $route): void
    {
        try {
            self::$order = $factory->make();
            $oProcessing = new OrderProcessing();
            if (Autenticator::verifyToken()) {
                if (isset($_SESSION['usuario'])) {
                    if ($usuarioId = $_SESSION['usuario']) {
                        $this->setUsuarioId($usuarioId);
                    }

                    // Libera a trava do arquivo de sessão: sem isso, uma requisição lenta bloqueia todas
                    // as outras do mesmo usuário. Escrita em $_SESSION daqui em diante é descartada —
                    // quem precisar escrever chama Main::reabrirSessao() (ver ADR 0003 do ERP).
                    session_write_close();
                    // Reabrir depois (Main::reabrirSessao) não pode reenviar cookie/cache headers: falharia
                    // se já houve saída. O cookie já foi enviado no session_start() do index.php.
                    ini_set('session.use_cookies', '0');
                    ini_set('session.cache_limiter', '');

                    $oProcessing->process(self::$order);
                    $this->registrarRouteLog();
                    return;
                }
            }

            if (isset($_SESSION['oasys-token']) || $route) {
                unset($_SESSION['oasys-token']);
                $this->setUnauthorizedReturn();
            }

            $factory->setRota(new Rota('sys_login', 'Core', 'LoginController', 'login', 'Login'));
            $oProcessing->process($factory->make());
        } catch (\Throwable $t) {
            if ($t instanceof IException) {
                $this->registrarRouteLog();
                $this->setExceptionReturn($t->getMessage());
                return;
            }

            $this->registrarRouteLog();
            $this->registrarErrorLog($t);

            if (self::isAmbienteDesenvolvimento() || self::isUsuarioAdminSemFalhar()) {
                $this->setExceptionReturn('Erro:' . $t->getMessage() . ' Arquivo: '  . $t->getFile() . 'Linha: ' . $t->getLine());
                return;
            }

            $this->setExceptionReturn('Houve um erro ao executar a ação, tente novamente mais tarde, ou contate o suporte.');
        }
    }

    /** No tratamento de erro a própria consulta ao banco pode falhar (ex.: conexão caiu): aí não mostra o detalhe. */
    private static function isUsuarioAdminSemFalhar(): bool
    {
        try {
            return self::isUsuarioAdmin();
        } catch (\Throwable) {
            return false;
        }
    }

    /**
     * Reabre a sessão para escrita depois do session_write_close() feito antes da rota autenticada.
     * Feche de novo com session_write_close() se a requisição ainda for demorar.
     */
    public static function reabrirSessao(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }

    private function registrarRouteLog(): void
    {
        if (!self::$usuarioId) {
            return;
        }

        try {
            $duracaoMs = isset($_SERVER['REQUEST_TIME_FLOAT'])
                ? (int) round((microtime(true) - $_SERVER['REQUEST_TIME_FLOAT']) * 1000)
                : null;
            $routeLog = new RouteLog(self::$usuarioId, self::$rota?->getId(), $duracaoMs);
            (new RouteLogRepository(self::getConnection()))->save($routeLog);
        } catch (\Throwable) {
        }
    }

    private function registrarErrorLog(\Throwable $t): void
    {
        try {
            $arquivo = $t->getFile() . ':' . $t->getLine();
            $errorLog = new ErrorLog(
                self::$usuarioId ?? null,
                self::$rota?->getId(),
                $arquivo,
                $t->getMessage(),
                $t->getTraceAsString()
            );
            (new ErrorLogRepository(self::getConnection()))->save($errorLog);
        } catch (\Throwable) {
        }
    }

    public static function isAmbienteDesenvolvimento() {
        return self::$env->getAmbiente() == 'DEV';
    }

    public static function isAmbienteProducao() {
        return self::$env->getAmbiente() == 'PROD';
    }

    public static function getEnv(string $name)
    {
        $method = 'get' . ucfirst($name);
        return self::$env->{$method}();
    }

    /**
     * Define o retorno caso o processamento da rota seja interrompido por falha na autenticação.
     * @return void
     */
    private function setUnauthorizedReturn()
    {
        http_response_code('401');
        header('Content-Type: application/json');
        header("HTTP/1.1 401 Unauthorized");
        exit();
    }

    /**
     * Define o retorno caso ocorra uma exceção no processamento da rota.
     * @param $sMessage
     * @return void
     */
    private function setExceptionReturn($sMessage)
    {
        http_response_code('400');
        header('Content-Type: application/json');
        header("HTTP/1.1 400 Bad Request");
        exit($sMessage);
    }

    /**
     * Define o retorno caso o path requisitado não esteja disponível.
     * @param $sMessage
     * @return void
     */
    public static function setNotFoundException($sMessage)
    {
        http_response_code('404');
        header("HTTP/1.1 404 Not Found");
        exit($sMessage);
    }

    public static function switchConnection($dbConfig)
    {
        self::$dBConfig = $dbConfig;
        self::$connection = new \PDO(self::$dBConfig['dsn'], self::$dBConfig['user'], self::$dBConfig['password']);
        self::$pdoStorage = new PdoStorage(self::getConnection());
    }

    /**
     * Retorna a instância do PDO conectado ao banco de dados.
     * @return \PDO
     */
    public static function getConnection()
    {
        if (!isset(self::$connection)) {
            self::$connection = new \PDO(self::$dBConfig['dsn'], self::$dBConfig['user'], self::$dBConfig['password']);
        }

        return self::$connection;
    }

    /**
     * Rwtorna a conexão com a storage gerenciada pelo PDO (PHP DATA OBJECT).
     * @return PdoStorage
     */
    public static function getPdoStorage()
    {
        if (!isset(self::$pdoStorage)) {
            self::$pdoStorage = new PdoStorage(self::getConnection());
        }

        return self::$pdoStorage;
    }
}
