<?php
namespace Php\AnalyzeContent;

use Goutte\Client;
use Symfony\Component\DomCrawler\Crawler;

class Scraper {
    private $client;

    public function __construct() {
        $this->client = new Client();
    }

    public function getArticleLinks(string $url, int $limit = 5): array {
        $crawler = $this->client->request('GET', $url);

        $links = $crawler->filter('a[href]')->each(function (Crawler $node) {
            $href = $node->attr('href');

            if ($href && str_contains($href, '/tekno/read/')) {
                if (!preg_match('#^https?://#', $href)) {
                    $href = 'https://www.liputan6.com' . $href;
                }
                return $href;
            }
            return null;
        });

        $links = array_filter($links);
        $links = array_values(array_unique($links));

        shuffle($links);
        return array_slice($links, 0, $limit);
    }

    // Scarping function
    public function scrapeArticle(string $url): array {
        $crawler = $this->client->request('GET', $url);

        // look for title
        $title = '';
        try {
            $title = trim($crawler->filter('h1')->first()->text());
        } catch (\Exception $e) {
            $metaTitle = $crawler->filter('meta[property="og:title"]')->first();
            $title = $metaTitle->count() ? trim($metaTitle->attr('content')) : '';
        }

        // look for date
        $date = '';
        try {
            $metaDate = $crawler->filter('meta[property="article:published_time"]')->first();
            if ($metaDate->count()) {
                $date = $metaDate->attr('content');
            } else {
                $date = trim($crawler->filter('time')->first()->attr('datetime') ?? '');
            }
        } catch (\Exception $e) {
            $date = '';
        }

       // look for content
        $possibleSelectors = [
            'div.read__content',
            'div.article-content',
            'div.detail_text',
            'div.text_detail',
            'article'
        ];

        $contentHtml = '';

        foreach ($possibleSelectors as $sel) {
            try {
                $node = $crawler->filter($sel);
                if ($node->count()) {
                    $contentHtml = '';
                    $node->each(function (Crawler $n) use (&$contentHtml) {
                        $contentHtml .= $n->html();
                    });
                    break;
                }
            } catch (\Exception $e) {}
        }

        if (empty(trim($contentHtml))) {
            try {
                $ps = $crawler->filter('p')->each(function (Crawler $p) {
                    return $p->html();
                });
                $contentHtml = implode("\n", $ps);
            } catch (\Exception $e) {
                $contentHtml = '';
            }
        }

        $contentHtml = preg_replace(
            '#<div class="read-page-box read-page-box-top".*?</div></div></div>#si',
            '',
            $contentHtml
        );

        $contentHtml = preg_replace(
            '/Diterbitkan\s+\d{1,2}\s+\w+\s+\d{4},\s*\d{1,2}:\d{2}\s*WIB/iu',
            '',
            $contentHtml
        );

        $contentHtml = preg_replace(
            '#<div class="read-page--header--description".*?</div>#si',
            '',
            $contentHtml
        );

        // remove ads
        $contentHtml = preg_replace('#<script[^>]*>.*?</script>#si', '', $contentHtml);
        $contentHtml = preg_replace('#<style[^>]*>.*?</style>#si', '', $contentHtml);
        $contentHtml = preg_replace('#<(div|section)[^>]*(ads|ad|advertisement|sponsored)[^>]*>.*?</\1>#si', '', $contentHtml);

        $contentText = trim(
            html_entity_decode(strip_tags($contentHtml), ENT_QUOTES | ENT_HTML5, 'UTF-8')
        );

        $contentText = preg_replace('/\s+/u', ' ', $contentText);

        // remove title inside preview
        if (!empty($title)) {
            $pattern = '/^' . preg_quote($title, '/') . '\s*/iu';
            $contentText = preg_replace($pattern, '', $contentText);
        }

        return [
            'title' => $title,
            'date' => $date,
            'content' => $contentText,
            'source' => $url
        ];
    }
}