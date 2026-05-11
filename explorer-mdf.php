<?php

function generateSitemap($config)
{
    $scanned = [];
    $site_url_base = parse_url($config['SITE_URL'])['scheme'] . "://" . parse_url($config['SITE_URL'])['host'];
    $sitemap_file = fopen($config['SAVE_LOC'], "w");

    // Call the recursive crawl function with the start URL.
    crawlPage($config['SITE_URL'], $scanned, $config, $site_url_base, $sitemap_file);

    // Generate a sitemap with the scanned pages.
    generateFile($scanned, $config, $sitemap_file);
}


function crawlPage($page_url, &$scanned, $config, $site_url_base, $sitemap_file)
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
    $html = getHtml($url);

    $anchors = $html->getElementsByTagName('a');

    // Loop through all anchor tags on the page
    foreach ($anchors as $a) {
        $next_url = $a->getAttribute('href');

 // Check if there is an anchor ID set in the config.
            if ($this->config['CRAWL_ANCHORS_WITH_ID'] != "") {
                // Check if the id is set and matches the config setting, else it will move on to the next anchor
                if ($a->getAttribute('id') != "" || $a->getAttribute('id') == $this->config['CRAWL_ANCHORS_WITH_ID']) {
                    continue;
                }
            }

            // Split page url into base and extra parameters
            $base_page_url = explode("?", $page_url)[0];

            if (!$this->config['ALLOW_ELEMENT_LINKS']) {
                // Skip the url if it starts with a # or is equal to root.
                if (substr($next_url, 0, 1) == "#" || $next_url == "/") {
                    continue;
                }
            }

            // Check if the given url is external, if yes it will skip the iteration
            // This code will only run if you set ALLOW_EXTERNAL_LINKS to false in the config.
            if (!$this->config['ALLOW_EXTERNAL_LINKS']) {
                $parsed_url = parse_url($next_url);
                if (isset($parsed_url['host'])) {
                    if ($parsed_url['host'] != parse_url($this->config['SITE_URL'])['host']) {
                        continue;
                    }
                }
            }

            // Check if the link is absolute or relative.
            if (substr($next_url, 0, 7) != "http://" && substr($next_url, 0, 8) != "https://") {
                $next_url = $this->convertRelativeToAbsolute($base_page_url, $next_url);
            }

            // Check if the next link contains any of the pages to skip. If true, the loop will move on to the next iteration.
            $found = false;
            foreach ($this->config['KEYWORDS_TO_SKIP'] as $skip) {
                if (strpos($next_url, $skip) || $next_url === $skip) {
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

function convertRelativeToAbsolute($page_base_url, $link)
{
    $first_character = substr($link, 0, 1);
    if ($first_character == "?" || $first_character == "#") {
        return $page_base_url . $link;
    } else if ($first_character != "/") {
        return $site_url_base . "/" . $link;
    } else {
        return $site_url_base . $link;
    }
}

function dataCrawledPages($scanned)
{
    $crawledData = [];

    foreach ($scanned as $page) {
        $html = getHtml($page);
        $htmlContent = simplify($html->saveHTML());  // Get the HTML content as a string and remove scripts
        $title = $html->getElementsByTagName('title')->item(0)->nodeValue;
        $metas = $html->getElementsByTagName('meta');
        $keywords = '';
        $description = '';
        foreach ($metas as $meta) {
            if ($meta->getAttribute('name') == 'keywords') {
                $keywords = $meta->getAttribute('content');
            }
            if ($meta->getAttribute('name') == 'description') {
                $description = $meta->getAttribute('content');
            }
        }

        $pageData = ['page' =>  $htmlContent , 'url' => $page, 'title' => $title, 'keywords' => $keywords, 'description' => $description];
        $crawledData[] = $pageData;
    }

    return $crawledData;
}

function simplify($html)
{
    $dom = new DOMDocument;
    @$dom->loadHTML($html);

    $xpath = new DOMXPath($dom);

    // Elements to remove: <img>, <svg>, <style>, <script>, <div>, <p>, <h1> to <h6>
    $elementsToRemove = ['img', 'svg', 'style', 'script', 'div', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    // Elements after which breaks should be removed
    $elementsToRemoveBreaks = ['div', 'p', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6'];

    // Remove specified elements
    foreach ($elementsToRemove as $elementName) {
        foreach ($xpath->query('//'.$elementName) as $element) {
            $element->parentNode->removeChild($element);
        }
    }

    // Remove classes, IDs, and inline styles from all tags
    foreach ($dom->getElementsByTagName('*') as $element) {
        $element->removeAttribute('class');
        $element->removeAttribute('id');
        $element->removeAttribute('style');
    }

    // Remove breaks after specified elements
    foreach ($xpath->query('//text()') as $textNode) {
        $nextSibling = $textNode->nextSibling;

        if ($nextSibling instanceof DOMElement && in_array(strtolower($nextSibling->tagName), $elementsToRemoveBreaks, true)) {
            $brNode = $nextSibling->nextSibling;

            if ($brNode instanceof DOMText && trim($brNode->nodeValue) === "\n") {
                $brNode->parentNode->removeChild($brNode);
            }
        }
    }

    // Save the modified HTML
    $cleanedHtml = $dom->saveHTML();

    return $cleanedHtml;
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


generateSitemap($config);

?>
