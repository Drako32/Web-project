<?php
declare(strict_types=1);

require_once __DIR__ . '/../services/ApiException.php';
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../services/DestinationService.php';
require_once __DIR__ . '/../services/GuideService.php';
require_once __DIR__ . '/../services/FavoriteService.php';
require_once __DIR__ . '/../services/ReviewService.php';
require_once __DIR__ . '/../services/BookingService.php';
require_once __DIR__ . '/../services/WeatherService.php';
require_once __DIR__ . '/../middleware/AuthenticationMiddleware.php';
require_once __DIR__ . '/../middleware/AuthorizationMiddleware.php';
require_once __DIR__ . '/../middleware/RequestLoggingMiddleware.php';
require_once __DIR__ . '/../middleware/ErrorHandlingMiddleware.php';

$config = require __DIR__ . '/../config/config.php';
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, PATCH, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Authorization, Content-Type, Accept');
header('Content-Type: application/json; charset=utf-8');
if (($_SERVER['REQUEST_METHOD'] ?? '') === 'OPTIONS') { http_response_code(204); exit; }
logApiRequest();

function apiRespond(int $status, array $payload): void
{
    // Encode once and calculate Content-Length in BYTES. Backend PHP files
    // must not emit whitespace before their opening PHP tag.
    if (ob_get_level() > 0 && ob_get_length() > 0) {
        ob_clean();
    }
    try {
        $json = json_encode(
            $payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE | JSON_THROW_ON_ERROR
        );
    } catch (JsonException $e) {
        logApiError($e);
        $status = 500;
        $json = '{"success":false,"error":"The server could not encode its response."}';
    }

    $response = Flight::response();
    $response->content_length = false;
    $response->status($status)
        ->header('Content-Type', 'application/json; charset=utf-8')
        ->header('Content-Length', (string) strlen($json))
        ->header('Cache-Control', 'no-store')
        ->write($json, true);
}
function apiInput(): array
{
    $raw = file_get_contents('php://input');
    if ($raw === false || trim($raw) === '') return [];
    $data = json_decode($raw, true);
    if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) throw new ApiException('Request body must contain a valid JSON object.', 400);
    return $data;
}
function apiHandle(callable $callback): void
{
    try { $callback(); }
    catch (ApiException $e) { apiRespond($e->getStatusCode(), ['success'=>false,'error'=>$e->getMessage()]); }
    catch (PDOException $e) {
        logApiError($e);
        $status = $e->getCode() === '23000' ? 400 : 500;
        apiRespond($status, ['success'=>false,'error'=>$status === 400 ? 'The operation conflicts with an existing record or database constraint.' : 'A database error occurred.']);
    }
    catch (Throwable $e) { logApiError($e); apiRespond(500, ['success'=>false,'error'=>'An unexpected server error occurred.']); }
}
function currentApiUser(array $config): array { return authenticateRequest($config); }
function ensureUserOwnsRecord($service, int $id, array $user, string $ownerField='user_id'): array
{
    $record = $service->getById($id);
    if (($user['role'] ?? 'user') !== 'admin' && (int)($record[$ownerField] ?? 0) !== (int)$user['sub']) {
        throw new ApiException('You can only access your own records.', 403);
    }
    return $record;
}

// Add role to existing Milestone 2 databases without deleting or recreating any data.
try {
    $pdo = Database::connect();
    $column = $pdo->query("SHOW COLUMNS FROM users LIKE 'role'")->fetch();
    if (!$column) $pdo->exec("ALTER TABLE users ADD COLUMN role VARCHAR(20) NOT NULL DEFAULT 'user'");
} catch (Throwable $e) { logApiError($e); }

Flight::route('GET /api/v1/health', fn() => apiRespond(200, ['success'=>true,'message'=>'TravelExplore API is running.','version'=>'1.0.0']));

Flight::route('POST /api/v1/auth/register', function () {
    apiHandle(function () {
        $data = apiInput();
        $service = new UserService();
        $user = $service->create($data);
        apiRespond(201, ['success'=>true,'message'=>'Account created. You can now log in.','data'=>$user]);
    });
});
Flight::route('POST /api/v1/auth/login', function () use ($config) {
    apiHandle(function () use ($config) {
        $data = apiInput();
        $user = (new UserService())->authenticate(
            (string)($data['email'] ?? ''),
            (string)($data['password'] ?? '')
        );
        $token = (new JwtService((string)$config['jwt_secret']))->issue($user);
        apiRespond(200, ['success'=>true,'token'=>$token,'token_type'=>'Bearer','expires_in'=>28800,'user'=>$user]);
    });
});
Flight::route('GET /api/v1/auth/me', function () use ($config) {
    apiHandle(function () use ($config) {
        $claims = currentApiUser($config);
        $user = (new UserService())->getById((int)$claims['sub']);
        apiRespond(200, ['success'=>true,'data'=>$user]);
    });
});

function registerCrudRoutes(string $resource, string $serviceClass, array $config): void
{
    $make = static fn() => new $serviceClass();
    Flight::route("GET /api/v1/{$resource}", function () use ($make,$resource,$config) {
        apiHandle(function () use ($make,$resource,$config) {
            $user=in_array($resource,['destinations','guides'],true) ? null : currentApiUser($config);
            if ($resource==='users') requireRole($user,['admin']);
            $service=$make(); $rows=$service->getAll();
            if ($user !== null && ($user['role']??'user')!=='admin' && in_array($resource,['favorites','reviews','bookings'],true)) {
                $rows=array_values(array_filter($rows,fn($r)=>(int)($r['user_id']??0)===(int)$user['sub']));
            }
            apiRespond(200,['success'=>true,'data'=>$rows]);
        });
    });
    Flight::route("GET /api/v1/{$resource}/@id:[0-9]+", function($id) use($make,$resource,$config) {
        apiHandle(function() use($id,$make,$resource,$config) {
            $user=in_array($resource,['destinations','guides'],true) ? null : currentApiUser($config); if($resource==='users') requireRole($user,['admin']);
            $service=$make(); $record=$service->getById((int)$id);
            if ($user !== null && ($user['role']??'user')!=='admin' && in_array($resource,['favorites','reviews','bookings'],true) && (int)($record['user_id']??0)!==(int)$user['sub']) throw new ApiException('You can only access your own records.',403);
            apiRespond(200,['success'=>true,'data'=>$record]);
        });
    });
    Flight::route("POST /api/v1/{$resource}", function() use($make,$resource,$config) {
        apiHandle(function() use($make,$resource,$config) {
            $user=currentApiUser($config); $data=apiInput();
            if (($user['role']??'user')!=='admin') {
                if (!in_array($resource,['favorites','reviews','bookings'],true)) requireRole($user,['admin']);
                $data['user_id']=(int)$user['sub'];
            }
            $created=$make()->create($data); apiRespond(201,['success'=>true,'data'=>$created]);
        });
    });
    foreach (['PUT','PATCH'] as $method) {
        Flight::route("$method /api/v1/{$resource}/@id:[0-9]+", function($id) use($make,$resource,$config) {
            apiHandle(function() use($id,$make,$resource,$config) {
                $user=currentApiUser($config); $service=$make();
                if (($user['role']??'user')!=='admin') {
                    if (!in_array($resource,['favorites','reviews','bookings'],true)) requireRole($user,['admin']);
                    ensureUserOwnsRecord($service,(int)$id,$user);
                }
                $data=apiInput(); if (($user['role']??'user')!=='admin') unset($data['user_id']);
                apiRespond(200,['success'=>true,'data'=>$service->update((int)$id,$data)]);
            });
        });
    }
    Flight::route("DELETE /api/v1/{$resource}/@id:[0-9]+", function($id) use($make,$resource,$config) {
        apiHandle(function() use($id,$make,$resource,$config) {
            $user=currentApiUser($config); $service=$make();
            if (($user['role']??'user')!=='admin') {
                if (!in_array($resource,['favorites','reviews','bookings'],true)) requireRole($user,['admin']);
                ensureUserOwnsRecord($service,(int)$id,$user);
            }
            $service->delete((int)$id); apiRespond(200,['success'=>true,'message'=>'Record deleted successfully.']);
        });
    });
}
foreach (['users'=>UserService::class,'destinations'=>DestinationService::class,'guides'=>GuideService::class,'favorites'=>FavoriteService::class,'reviews'=>ReviewService::class,'bookings'=>BookingService::class] as $resource=>$class) registerCrudRoutes($resource,$class,$config);

Flight::route('GET /api/v1/weather', function() use($config) {
    apiHandle(function() use($config) {
        $weather=(new WeatherService($config))->getCurrentWeather((string)($_GET['city']??''));
        apiRespond(200,['success'=>true,'data'=>$weather]);
    });
});
Flight::route('GET /openapi.yaml', function() {
    $path=__DIR__.'/../public/openapi.yaml';
    if(!is_file($path)) $path=__DIR__.'/../docs/openapi.yaml';
    if(!is_file($path)){Flight::response()->status(404)->write('OpenAPI document not found.',true);return;}
    $yaml = (string) file_get_contents($path);
    $response = Flight::response();
    $response->content_length = false;
    $response->header('Content-Type', 'application/yaml; charset=utf-8')
        ->header('Content-Length', (string) strlen($yaml))
        ->header('Cache-Control', 'no-store')
        ->write($yaml, true);
});
Flight::route('GET /swagger', fn()=>Flight::redirect('/swagger.html',302));
Flight::route('/*', fn()=>apiRespond(404,['success'=>false,'error'=>'API route not found.']));
