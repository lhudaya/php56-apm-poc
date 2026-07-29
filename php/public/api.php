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

$root = $tracer->startSpan('api_request', array(
    'http.method' => isset($_SERVER['REQUEST_METHOD']) ? $_SERVER['REQUEST_METHOD'] : 'GET',
    'http.path' => '/api.php',
    'component' => 'php56',
));

$processSpan = $tracer->startSpan('process_data');
usleep(80000);
$tracer->endSpan($processSpan, array('items.processed' => '42'));

$tracer->endSpan($root, array('http.status_code' => '200'));

header('Content-Type: application/json');
echo json_encode(array(
    'status' => 'ok',
    'data' => array('items' => 42),
    'trace_id' => $tracer->getTraceId(),
));
