<?php
error_reporting(E_ALL & ~E_DEPRECATED & ~E_STRICT);

require_once dirname(__DIR__) . '/src/ZipkinTracer.php';

$zipkinEndpoint = getenv('ZIPKIN_ENDPOINT');
if ($zipkinEndpoint === false || $zipkinEndpoint === '') {
    $zipkinEndpoint = 'http://jaeger:9411';
}

$tracer = new ZipkinTracer('php56-demo', $zipkinEndpoint);

register_shutdown_function(function () use ($tracer) {
    $tracer->flush();
});

$root = $tracer->startSpan('index_request', array(
    'http.method' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET',
    'http.path' => isset($_SERVER['REQUEST_URI']) ? $_SERVER['REQUEST_URI'] : '/',
    'component' => 'php56',
));

$dbSpan = $tracer->startSpan('db_query', array('db.type' => 'mysql'));
usleep(50000);
$tracer->endSpan($dbSpan, array('db.statement' => 'SELECT 1'));

$httpSpan = $tracer->startSpan('http_call', array('peer.service' => 'api'));
usleep(30000);
$tracer->endSpan($httpSpan, array('http.status_code' => '200'));

$tracer->endSpan($root, array('http.status_code' => '200'));

header('Content-Type: application/json');
echo json_encode(array(
    'status' => 'ok',
    'message' => 'Trace sent to Jaeger via Zipkin API',
    'php_version' => PHP_VERSION,
    'trace_id' => $tracer->getTraceId(),
));
