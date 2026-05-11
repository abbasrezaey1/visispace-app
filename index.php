<?php

use Proxy\Config;
use Proxy\Http\Request;
use Proxy\Proxy;
require("vendor/autoload.php");
define('PROXY_START', microtime(true));

function is_https_request(): bool
{
    if (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') {
        return true;
    }
    if (($_SERVER['SERVER_PORT'] ?? null) == 443) {
        return true;
    }
    $xfp = $_SERVER['HTTP_X_FORWARDED_PROTO'] ?? null;
    if (is_string($xfp) && stripos($xfp, 'https') !== false) {
        return true;
    }
    $cfv = $_SERVER['HTTP_CF_VISITOR'] ?? null; // Cloudflare: {"scheme":"https"}
    if (is_string($cfv) && stripos($cfv, '"scheme":"https"') !== false) {
        return true;
    }
    return false;
}

// Enforce HTTPS for the main site (skip for localhost/dev).
if (!is_https_request()) {
    $host = $_SERVER['HTTP_HOST'] ?? '';
    if ($host !== '' && $host !== 'localhost' && $host !== '127.0.0.1') {
        $uri = $_SERVER['REQUEST_URI'] ?? '/';
        header('HTTP/1.1 301 Moved Permanently');
        header('Location: https://' . $host . $uri);
        exit;
    }
}

function debug_enabled(): bool
{
    return isset($_GET['debug']) && ($_GET['debug'] === '1' || $_GET['debug'] === 'true');
}

function debug_dump($data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    echo json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
    exit;
}

function debug_log(string $message, array $context = []): void
{
    $payload = [
        'ts' => date('c'),
        'msg' => $message,
        'ctx' => $context,
    ];
    @file_put_contents(__DIR__ . '/debug.log', json_encode($payload, JSON_UNESCAPED_SLASHES) . PHP_EOL, FILE_APPEND);
}

function getSiteMap($url = null)
{

    // start the session
    session_start();

    // load config...
    Config::load('./config.php');

    // custom config file to be written to by a bash script or something
    if (file_exists('./custom_config.php')) {
        Config::load('./custom_config.php');
    }

    // Provide a safe default base URL when not configured.
    // We intentionally default to the script URL (index.php) instead of directory "/",
    // because some servers return HTTP 300 for directory index negotiation on "/?q=...".
    if (!Config::get('app_url')) {
        $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || (($_SERVER['SERVER_PORT'] ?? null) == 443);
        $scheme = $isHttps ? 'https' : 'http';
        $host = $_SERVER['HTTP_HOST'] ?? 'localhost';
        $script = $_SERVER['SCRIPT_NAME'] ?? '/index.php';
        if ($script === '' || $script === '/') {
            $script = '/index.php';
        }
        Config::set('app_url', "{$scheme}://{$host}{$script}");
    }

    if (!Config::get('app_key')) {
        die("app_key inside config.php cannot be empty!");
    }

    if (!function_exists('curl_version')) {
        die("cURL extension is not loaded!");
    }

    // If probe mode is requested, don't exit here — we want to run until after encryption_key is set.
    $probeMode = debug_enabled() && isset($_GET['probe']) && ($_GET['probe'] === '1' || $_GET['probe'] === 'true');

    if (debug_enabled() && !$probeMode) {
        debug_dump([
            'ok' => true,
            'where' => 'after_config_load',
            'php' => [
                'version' => PHP_VERSION,
                'sapi' => PHP_SAPI,
            ],
            'server' => [
                'host' => $_SERVER['HTTP_HOST'] ?? null,
                'uri' => $_SERVER['REQUEST_URI'] ?? null,
                'method' => $_SERVER['REQUEST_METHOD'] ?? null,
                'https' => $_SERVER['HTTPS'] ?? null,
                'remote_addr' => $_SERVER['REMOTE_ADDR'] ?? null,
            ],
            'get' => $_GET,
            'post_keys' => array_keys($_POST ?? []),
            'config' => [
                'url_mode' => Config::get('url_mode'),
                'index_redirect_set' => (bool) Config::get('index_redirect'),
                'error_redirect_set' => (bool) Config::get('error_redirect'),
                'plugins_count' => is_array(Config::get('plugins')) ? count(Config::get('plugins')) : null,
            ],
            'custom_config_exists' => file_exists('./custom_config.php'),
        ]);
    }

    // how are our URLs be generated from this point? this must be set here so the proxify_url function below can make use of it
    if (Config::get('url_mode') == 2) {
        Config::set('encryption_key', md5(Config::get('app_key') . $_SERVER['REMOTE_ADDR']));
    } elseif (Config::get('url_mode') == 3) {
        Config::set('encryption_key', md5(Config::get('app_key') . session_id()));
    }

    // Optional debug probe that also runs AFTER encryption_key is set.
    // Usage:
    // - /index.php?debug=1&probe=1
    // - /index.php?debug=1&probe=1&test_url=https://example.com
    if ($probeMode) {
        $testUrl = isset($_GET['test_url']) ? trim((string) $_GET['test_url']) : '';
        $proxified = null;
        $addedHttp = null;
        if ($testUrl !== '') {
            $addedHttp = add_http($testUrl);
            $proxified = proxify_url($addedHttp);
        }

        debug_dump([
            'ok' => true,
            'where' => 'after_encryption_key',
            'url_mode' => Config::get('url_mode'),
            'encryption_key_set' => (bool) Config::get('encryption_key'),
            'app_url_config' => Config::get('app_url'),
            'test_url' => $testUrl !== '' ? $testUrl : null,
            'test_url_added_http' => $addedHttp,
            'test_url_proxified' => $proxified,
            'note' => 'If test_url_proxified looks wrong, app_url / rewrite / base path are likely misconfigured.',
        ]);
    }

    // very important!!! otherwise requests are queued while waiting for session file to be unlocked
    session_write_close();

    $result = [
        'headers' => [],
        'output' => '',
    ];

    // form submit in progress...
    if (!empty($url)) {
        $url = add_http($url);

        $result['headers'][] = "HTTP/1.1 302 Found";
        $result['headers'][] = 'Location: ' . proxify_url($url);

    } elseif (!isset($_GET['q'])) {

        // must be at homepage - should we redirect somewhere else?
        if (Config::get('index_redirect')) {

            // redirect to...
            $result['headers'][] = "HTTP/1.1 302 Found";
            $result['headers'][] = "Location: " . Config::get('index_redirect');

        } else {
            $result['output'] = render_template("./templates/main.php", array('version' => Proxy::VERSION));
        }

    } else {
        // decode q parameter to get the real URL
        $url = url_decrypt($_GET['q']);

        $proxy = new Proxy();

        // load plugins
        foreach (Config::get('plugins', array()) as $plugin) {

            $plugin_class = $plugin . 'Plugin';

            if (file_exists('./plugins/' . $plugin_class . '.php')) {

                // use user plugin from /plugins/
                require_once('./plugins/' . $plugin_class . '.php');

            } elseif (class_exists('\\Proxy\\Plugin\\' . $plugin_class)) {

                // does the native plugin from php-proxy package with such name exist?
                $plugin_class = '\\Proxy\\Plugin\\' . $plugin_class;
            }

            // otherwise plugin_class better be loaded already through composer.json and match namespace exactly \\Vendor\\Plugin\\SuperPlugin
            // $proxy->getEventDispatcher()->addSubscriber(new $plugin_class());

            $proxy->addSubscriber(new $plugin_class());
        }

        try {

            // request sent to index.php
            $request = Request::createFromGlobals();

            // remove all GET parameters such as ?q=
            $request->get->clear();

            // forward it to some other URL
            $response = $proxy->forward($request, $url);

            // if that was a streaming response, then everything was already sent and script will be killed before it even reaches this line
            $result['output'] = $response->send();

        } catch (Exception $ex) {
            debug_log('proxy_forward_exception', [
                'message' => $ex->getMessage(),
                'url' => $url,
                'trace_head' => substr($ex->getTraceAsString(), 0, 2000),
            ]);

            // if the site is on server2.proxy.com then you may wish to redirect it back to proxy.com
            if (Config::get("error_redirect")) {

                $url = render_string(Config::get("error_redirect"), array(
                    'error_msg' => rawurlencode($ex->getMessage())
                ));

                // Cannot modify header information - headers already sent
                $result['headers'][] = "HTTP/1.1 302 Found";
                $result['headers'][] = "Location: {$url}";

            } else {

                $result['output'] = render_template("./templates/main.php", array(
                    'url' => $url,
                    'error_msg' => $ex->getMessage(),
                    'version' => Proxy::VERSION
                ));

            }
        }
    }
        // Send headers
    foreach (($result['headers'] ?? []) as $header) {
        header($header);
    }

    if (debug_enabled()) {
        debug_dump([
            'ok' => true,
            'where' => 'before_output',
            'headers_to_send' => $result['headers'] ?? [],
            'output_len' => isset($result['output']) ? strlen((string) $result['output']) : null,
        ]);
    }

 $web_html = $result['output'];
//$config = include("config-new.php");
//$config['SITE_URL'] = $url;
//generateSitemap($config, $web_html);

return $web_html;

}


function generateSitemap($config, $web_html)
{
    $scanned = [];
    $site_url_base = parse_url($config['SITE_URL'])['scheme'] . "://" . parse_url($config['SITE_URL'])['host'];
    $sitemap_file = fopen($config['SAVE_LOC'], "w");

    // Call the recursive crawl function with the start URL.
    crawlPage($config['SITE_URL'], $scanned, $config, $site_url_base, $sitemap_file, $web_html);

    // Generate a sitemap with the scanned pages.
    generateFile($scanned, $config, $sitemap_file);
}


function crawlPage($page_url, &$scanned, $config, $site_url_base, $sitemap_file, $web_html)
{
    $url = filter_var($page_url, FILTER_SANITIZE_URL);

    // Check if the URL is invalid or if the page is already scanned;
    if (in_array($url, $scanned) || !filter_var($page_url, FILTER_VALIDATE_URL)) {
        return;
    }

    // Add the page URL to the scanned array
    array_push($scanned, $page_url);

    // Increment the counter
    $crawledPagesCount = count($scanned);

    // Check if the maximum limit is reached
    if ($crawledPagesCount >= $config['MAX_PAGES']) {
        return;
    }

    // Get the HTML content from the page
    $dom = new DOMDocument();
    @$dom->loadHTML($web_html);  // Use the original HTML content

    $anchors = $dom->getElementsByTagName('a');

    // Loop through all anchor tags on the page
    foreach ($anchors as $a) {
        $next_url = $a->getAttribute('href');

        // Check if there is an anchor ID set in the config.
        if ($config['CRAWL_ANCHORS_WITH_ID'] != "") {
            // Check if the id is set and matches the config setting, else it will move on to the next anchor
            if ($a->getAttribute('id') != "" || $a->getAttribute('id') == $config['CRAWL_ANCHORS_WITH_ID']) {
                continue;
            }
        }

        // Split page url into base and extra parameters
        $base_page_url = explode("?", $page_url)[0];

        if (!$config['ALLOW_ELEMENT_LINKS']) {
            // Skip the url if it starts with a # or is equal to root.
            if (substr($next_url, 0, 1) == "#" || $next_url == "/") {
                continue;
            }
        }

        // Check if the given url is external, if yes it will skip the iteration
        // This code will only run if you set ALLOW_EXTERNAL_LINKS to false in the config.
        if (!$config['ALLOW_EXTERNAL_LINKS']) {
            $parsed_url = parse_url($next_url);
            if (isset($parsed_url['host'])) {
                if ($parsed_url['host'] != parse_url($config['SITE_URL'])['host']) {
                    continue;
                }
            }
        }

        // Check if the link is absolute or relative.
        if (filter_var($next_url, FILTER_VALIDATE_URL)) {
            // The URL is already absolute
            $next_url_absolute = $next_url;
        } else {
            // Convert relative to absolute
            $next_url_absolute = convertRelativeToAbsolute($base_page_url, $next_url, $site_url_base);
        }

        // Check if the next link contains any of the pages to skip. If true, the loop will move on to the next iteration.
        $found = false;
        foreach ($config['KEYWORDS_TO_SKIP'] as $skip) {
            if (strpos($next_url_absolute, $skip) !== false) {
                $found = true;
            }
        }


        // Check if the maximum limit is reached after each iteration
        $crawledPagesCount = count($scanned);
        if ($crawledPagesCount >= $config['MAX_PAGES']) {
            return;
        }
    }
}

function convertRelativeToAbsolute($page_base_url, $link, $site_url_base)
{
    $first_character = substr($link, 0, 1);
    if ($first_character == "?" || $first_character == "#") {
        return $page_base_url . $link;
    } elseif ($first_character != "/") {
        return $site_url_base . "/" . $link;
    } else {
        return $site_url_base . $link;
    }
}



function generateFile($pages, $config, $sitemap_file)
{
    $xml = '<?xml version="1.0" encoding="UTF-8"?>
    <urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
    <!-- ' . count($pages) . ' total pages-->
    <!-- PHP-sitemap-generator by https://github.com/tristangoossens -->';

    // Print the amount of pages
    foreach ($pages as $page) {
        $xml .= "<url><loc>" . $page . "</loc>
        <lastmod>" . $config['LAST_UPDATED'] . "</lastmod>
        <changefreq>" . $config['CHANGE_FREQUENCY'] . "</changefreq>
        <priority>" . $config['PRIORITY'] . "</priority></url>";
    }

    $xml .= "</urlset>";
    $xml = str_replace('&', '&amp;', $xml);

    // Format string to XML
    $dom = new DOMDocument;
    $dom->preserveWhiteSpace = FALSE;
    $dom->loadXML($xml);
    $dom->formatOutput = TRUE;

    // Write XML to file and close it
    fwrite($sitemap_file, $dom->saveXML());
    fclose($sitemap_file);
}




echo getSiteMap($_POST['url'] ?? null);
