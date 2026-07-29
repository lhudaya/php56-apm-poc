<?php

/**
 * Zero-dependency Zipkin v2 tracer for PHP 5.6+
 * Sends spans via HTTP POST to Jaeger Zipkin collector (:9411)
 */
class ZipkinTracer
{
    private $serviceName;
    private $endpoint;
    private $spans = array();
    private $traceId;
    private $activeSpanId;
    private $spanStack = array();

    public function __construct($serviceName, $endpoint)
    {
        $this->serviceName = $serviceName;
        $this->endpoint = rtrim($endpoint, '/') . '/api/v2/spans';
        $this->traceId = $this->randomHex(32);
    }

    /**
     * @param string $name
     * @param array  $tags
     * @return string spanId
     */
    public function startSpan($name, $tags = array())
    {
        $spanId = $this->randomHex(16);
        $parentId = $this->activeSpanId;

        $span = array(
            'id' => $spanId,
            'traceId' => $this->traceId,
            'name' => $name,
            'timestamp' => $this->nowMicros(),
            'localEndpoint' => array('serviceName' => $this->serviceName),
            'tags' => $tags,
            '_start' => microtime(true),
        );

        if ($parentId !== null) {
            $span['parentId'] = $parentId;
        }

        $this->spanStack[] = $this->activeSpanId;
        $this->activeSpanId = $spanId;
        $this->spans[] = $span;

        return $spanId;
    }

    /**
     * @param string $spanId
     * @param array  $tags
     */
    public function endSpan($spanId, $tags = array())
    {
        foreach ($this->spans as $idx => $span) {
            if ($span['id'] === $spanId) {
                $duration = (int) round((microtime(true) - $span['_start']) * 1000000);
                $this->spans[$idx]['duration'] = $duration;
                unset($this->spans[$idx]['_start']);

                if (!empty($tags)) {
                    $this->spans[$idx]['tags'] = array_merge($span['tags'], $tags);
                }
                break;
            }
        }

        if (!empty($this->spanStack)) {
            $this->activeSpanId = array_pop($this->spanStack);
        } else {
            $this->activeSpanId = null;
        }
    }

    /**
     * @param string $spanId
     * @param string $key
     * @param string $value
     */
    public function addTag($spanId, $key, $value)
    {
        foreach ($this->spans as $idx => $span) {
            if ($span['id'] === $spanId) {
                $this->spans[$idx]['tags'][$key] = (string) $value;
                break;
            }
        }
    }

    /**
     * @return bool
     */
    public function flush()
    {
        if (empty($this->spans)) {
            return true;
        }

        $payload = array();
        foreach ($this->spans as $span) {
            if (!isset($span['duration'])) {
                continue;
            }
            $clean = $span;
            unset($clean['_start']);
            $payload[] = $clean;
        }

        if (empty($payload)) {
            return false;
        }

        return $this->post(json_encode($payload));
    }

    /**
     * @return string
     */
    public function getTraceId()
    {
        return $this->traceId;
    }

    private function post($json)
    {
        if (function_exists('curl_init')) {
            $ch = curl_init($this->endpoint);
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, $json);
            curl_setopt($ch, CURLOPT_HTTPHEADER, array(
                'Content-Type: application/json',
                'Content-Length: ' . strlen($json),
            ));
            curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
            curl_setopt($ch, CURLOPT_TIMEOUT, 2);
            curl_setopt($ch, CURLOPT_CONNECTTIMEOUT, 2);
            curl_exec($ch);
            $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);
            return ($code >= 200 && $code < 300);
        }

        $ctx = stream_context_create(array(
            'http' => array(
                'method' => 'POST',
                'header' => "Content-Type: application/json\r\n",
                'content' => $json,
                'timeout' => 2,
                'ignore_errors' => true,
            ),
        ));

        $result = @file_get_contents($this->endpoint, false, $ctx);
        return $result !== false;
    }

    private function nowMicros()
    {
        return (int) round(microtime(true) * 1000000);
    }

    private function randomHex($length)
    {
        $bytes = '';
        for ($i = 0; $i < $length / 2; $i++) {
            $bytes .= chr(mt_rand(0, 255));
        }
        return bin2hex($bytes);
    }
}
