<?php

// Optional: these custom AI helpers are not required for the proxy to function.
// If they are missing on the server, we simply disable the related features.
$__optionalLibs = [
    __DIR__ . '/../lib/Summarizer.class.php',
    __DIR__ . '/../lib/Paraphraser.class.php',
    __DIR__ . '/../lib/answer.php',
];
foreach ($__optionalLibs as $__lib) {
    if (file_exists($__lib)) {
        require_once $__lib;
    }
}

use Proxy\Event\ProxyEvent;
use Proxy\Plugin\AbstractPlugin;

class UrlFormPlugin extends AbstractPlugin
{
    
    private $paraphraser;
    private $summarizer;
    private $question;
    private $aiEnabled = false;

    public function __construct() {
        if (class_exists('Paraphraser') && class_exists('Summarizer') && function_exists('answer')) {
            $this->paraphraser = new Paraphraser();
            $this->summarizer = new Summarizer();
            $this->aiEnabled = true;
        }
    }
    
    
    private function answerit($question) {
        return answer($question);
    }
    
    
    public function onCompleted(ProxyEvent $event)
    {
        
        

        $request = $event['request'];
        $response = $event['response'];

        $url = $request->getUri();

        // we attach url_form only if this is a html response
        if (!is_html($response->headers->get('content-type'))) {
            return;
        }

        // this path would be relative to index.php that included it?
        // $url_form = render_template("./templates/url_form.php", array(
         //    'url' => $url
         //));
         

        $output = $response->getContent();

        if ($this->aiEnabled) {
            // this 3 line alone works like summarizer
            $summarized = $this->summarizer->filterBadWords($output);
            $summarized = $this->summarizer->filterSentences($summarized);
            $summarized = $this->summarizer->filterAbbreviations($summarized);

            if (!empty(trim($summarized))) {
                $sentences = preg_split('/(?<=[.?!])\s+(?=[a-z])/i', $summarized); // Split text
                $command = "Make this sentence more formal: ";
                $modifiedSentences = array_map(function ($sentence) {
                    return $this->answerit($command . $sentence);
                }, $sentences);

                foreach ($sentences as $index => $sentence) {
                    $sentence = str_replace('.', '', $sentence);
                    $modifiedSentence = $modifiedSentences[$index] ?? '';
                    if ($modifiedSentence === '') {
                        continue;
                    }
                    $output = preg_replace(
                        "/($sentence)/i",
                        '<span style="color:red"><s>' . $sentence . '</s></span> <span style="color:green;">(' . $modifiedSentence . ')</span>',
                        $output
                    );
                }
            }
        }
        
        $dom = new DOMDocument;
        @$dom->loadHTML($output);
        $titleNode = $dom->getElementsByTagName('title')->item(0);
        $title = $titleNode ? $titleNode->nodeValue : '';
        $metas = $dom->getElementsByTagName('meta');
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
        
                // this path would be relative to index.php that included it?
        $url_form = render_template("./templates/url_form.php", array(
            'url' => $url,
            'title' => $title,
            'keywords' => $keywords,
            'description' => $description,
        ));

        // Inject the toolbar without mutating the target page layout/CSS.
        // Prefer inserting right after <body>, fall back to prefix.
        $count = 0;
        $output = preg_replace('@<body[^>]*>@i', '$0' . PHP_EOL . $url_form, $output, 1, $count);
        if ($count === 0) {
            $output = $url_form . $output;
        }
            
      
        
        // does the html page contain <body> tag, if so insert our form right after <body> tag starts
        // $output = preg_replace('@<body.*?// >@is', '$0' . PHP_EOL . $url_form, $output, 1, $count);

        // <body> tag was not found, just put the form at the top of the page
        //if ($count == 0) {
            //$output = $url_form . $output;
        //}

        $response->setContent($output);
    }
}
