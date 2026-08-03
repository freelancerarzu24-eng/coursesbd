<?php
namespace Classes;

class ArticleExtractor {
    /**
     * Fetch webpage HTML content and extract metadata and article main text safely
     */
    public static function extract(string $url): array {
        $url = trim($url);
        if (!filter_var($url, FILTER_VALIDATE_URL)) {
            return [
                'success' => false,
                'error' => 'Invalid article URL provided.'
            ];
        }

        $html = self::fetchUrlContent($url);
        if (!$html) {
            return [
                'success' => false,
                'error' => 'Unable to fetch the article webpage content.'
            ];
        }

        // Prevent libxml internal errors from spilling out
        libxml_use_internal_errors(true);
        $doc = new \DOMDocument();
        $doc->loadHTML('<?xml encoding="utf-8" ?>' . $html);
        libxml_clear_errors();

        $xpath = new \DOMXPath($doc);

        // 1. Extract metadata
        $title = self::getXpathValue($xpath, '//meta[@property="og:title"]/@content')
            ?: self::getXpathValue($xpath, '//meta[@name="twitter:title"]/@content')
            ?: self::getXpathValue($xpath, '//title')
            ?: 'Untitled Article';

        $description = self::getXpathValue($xpath, '//meta[@property="og:description"]/@content')
            ?: self::getXpathValue($xpath, '//meta[@name="twitter:description"]/@content')
            ?: self::getXpathValue($xpath, '//meta[@name="description"]/@content')
            ?: 'No description metadata available.';

        $featured_image = self::getXpathValue($xpath, '//meta[@property="og:image"]/@content')
            ?: self::getXpathValue($xpath, '//meta[@name="twitter:image"]/@content')
            ?: '';

        // 2. Extract main body article content
        $mainContent = '';

        // Remove ads, navigation, header, footer, script, and styling tags
        $nodesToRemove = $xpath->query('//script | //style | //nav | //header | //footer | //iframe | //noscript | //aside | //div[contains(@class, "ad")] | //div[contains(@id, "ad")] | //div[contains(@class, "navigation")]');
        foreach ($nodesToRemove as $node) {
            $node->parentNode->removeChild($node);
        }

        // Search for article body holders
        $bodyCandidates = $xpath->query('//article | //main | //div[contains(@class, "post-content")] | //div[contains(@class, "entry-content")] | //div[contains(@class, "article-body")]');
        if ($bodyCandidates->length > 0) {
            foreach ($bodyCandidates as $candidate) {
                $mainContent .= $candidate->nodeValue . " ";
            }
        } else {
            // Fallback to all body paragraph nodes
            $paragraphs = $xpath->query('//body//p');
            foreach ($paragraphs as $p) {
                $mainContent .= $p->nodeValue . " ";
            }
        }

        // Clean up excessive spacing
        $mainContent = preg_replace('/\s+/', ' ', trim($mainContent));
        if (strlen($mainContent) > 4000) {
            $mainContent = substr($mainContent, 0, 4000) . '...';
        }

        // 3. Auto-detect language (Bangla vs English detection fallback)
        $lang = 'en';
        if (preg_match('/[\x{0980}-\x{09FF}]/u', $title . ' ' . $mainContent)) {
            $lang = 'bn';
        }

        return [
            'success' => true,
            'title' => trim($title),
            'description' => trim($description),
            'featured_image' => trim($featured_image),
            'content' => $mainContent ?: $description,
            'language' => $lang
        ];
    }

    private static function fetchUrlContent(string $url): string|bool {
        $ch = curl_init();
        curl_setopt($ch, CURLOPT_URL, $url);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_FOLLOWLOCATION, true);
        curl_setopt($ch, CURLOPT_MAXREDIRS, 5);
        curl_setopt($ch, CURLOPT_TIMEOUT, 15);
        curl_setopt($ch, CURLOPT_USERAGENT, 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/91.0.4472.124 Safari/537.36');
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $result = curl_exec($ch);
        curl_close($ch);
        return $result;
    }

    private static function getXpathValue(\DOMXPath $xpath, string $query): string {
        $nodes = $xpath->query($query);
        if ($nodes->length > 0) {
            return trim($nodes->item(0)->nodeValue);
        }
        return '';
    }
}
