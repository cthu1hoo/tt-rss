<?php
class Af_Comics_DumbingOfAge extends Af_ComicFilter {

    function supported() {
        return array("Dumbing of Age");
    }

    function process(&$article) {
        if (str_contains($article["link"], "dumbingofage.com")) {
                [$res, $fetch_result] = UrlFetcher::fetch([
                    'url' => $article['link'],
                    'useragent' => 'Mozilla/5.0 (Windows NT 6.1; WOW64; rv:50.0) Gecko/20100101 Firefox/50.0',
                ]);

                if (!$res && $fetch_result->errorContent)
                    $res = $fetch_result->errorContent;

                $doc = new DOMDocument();

                if ($res && $doc->loadHTML($res)) {
                    $xpath = new DOMXPath($doc);
                    $comic = $xpath->query('//div[@id="comic-1"]')->item(0);
                    if ($comic) {
                        $article["content"] = $doc->saveHTML($comic) . $article["content"];
                    }
                }

            return true;
        }

        return false;
    }
}
