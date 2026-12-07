<?php

// Executed inside php-wasm. main.js writes /app/TreeWalker.php, /app/input.json
// and (for walker) /app/callback.php before running this script.

set_error_handler(function ($severity, $message, $file, $line) {
    throw new ErrorException($message, 0, $severity, $file, $line);
});

function respond(array $payload)
{
    echo json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PARTIAL_OUTPUT_ON_ERROR);
}

try {
    require '/app/TreeWalker.php';

    $in = json_decode(file_get_contents('/app/input.json'), true, 512, JSON_THROW_ON_ERROR);

    $treeWalker = new TreeWalker([
        'debug' => (bool) $in['debug'],
        'returntype' => $in['returntype'],
    ]);

    // Structures are passed as JSON strings, which TreeWalker accepts natively.
    $struct1 = $in['struct1'];
    $struct2 = $in['struct2'];
    $path = $in['path'];
    $value = $in['value'];
    $slash = (bool) $in['slashtoobject'];

    switch ($in['method']) {
        case 'getdiff':
            $result = $treeWalker->getdiff($struct1, $struct2, $slash);
            break;
        case 'structMerge':
            $result = $treeWalker->structMerge($struct1, $struct2, $slash);
            break;
        case 'walker':
            $callback = require '/app/callback.php';
            $result = $treeWalker->walker($struct1, $callback);
            break;
        case 'createDynamicallyObjects':
            $result = $treeWalker->createDynamicallyObjects($struct1, $path);
            break;
        case 'getDynamicallyValue':
            $result = $treeWalker->getDynamicallyValue($struct1, $path);
            break;
        case 'setDynamicallyValue':
            $result = $treeWalker->setDynamicallyValue($struct1, $path, $value);
            break;
        default:
            throw new InvalidArgumentException('Unknown method: ' . $in['method']);
    }

    respond([
        'ok' => true,
        'phpType' => is_object($result) ? get_class($result) : gettype($result),
        'output' => is_string($result) ? $result : print_r($result, true),
        'php' => PHP_VERSION,
    ]);
} catch (Throwable $e) {
    respond([
        'ok' => false,
        'error' => get_class($e) . ': ' . $e->getMessage(),
        'php' => PHP_VERSION,
    ]);
}
