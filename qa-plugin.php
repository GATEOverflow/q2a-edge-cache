<?php
/*
	Plugin Name: Edge Cache
	Plugin URI: https://github.com/GATEOverflow/q2a-edge-cache
	Plugin Description: Lets a CDN (Cloudflare) cache pages for logged-out visitors: no session/key cookies on their page views and a shared-cache header on pages that are the same for everyone
	Plugin Version: 0.1
	Plugin Author: GATE Overflow
	Plugin License: GPLv2
	Plugin Minimum Question2Answer Version: 1.8
*/

if (!defined('QA_VERSION')) {
	header('Location: ../../');
	exit;
}

// Active only when the file ENABLED exists here, or for a request sending the secret in TEST_TOKEN
// as header X-Edge-Cache-Test (to try it on the live server without affecting visitors)
$qa_edge_cache_token = is_file(__DIR__ . '/TEST_TOKEN') ? trim((string) file_get_contents(__DIR__ . '/TEST_TOKEN')) : '';
if (is_file(__DIR__ . '/ENABLED')
	|| ($qa_edge_cache_token !== '' && hash_equals($qa_edge_cache_token, (string) ($_SERVER['HTTP_X_EDGE_CACHE_TEST'] ?? '')))) {
	require_once __DIR__ . '/qa-edge-cache-functions.php';
	qa_register_plugin_overrides('qa-edge-cache-overrides.php', 'Edge Cache Overrides');
	qa_register_plugin_layer('qa-edge-cache-layer.php', 'Edge Cache Layer');
}
