<?php
class Af_Comics_Explosm extends Af_ComicFilter {

    function supported() {
        return array("Cyanide and Happiness");
    }

    function process(&$article) {

        if (str_contains($article["link"], "explosm.net/comics")) {

                $doc = new DOMDocument();

                [$html, $fetch_result] = @UrlFetcher::fetch(['url' => $article['link']]);
                if ($html && @$doc->loadHTML($html)) {
                    $xpath = new DOMXPath($doc);
                    $basenode = $xpath->query('//div[contains(@class, "MainComic__ComicImage")]//img')->item(0);

                    if ($basenode) {
                        $article["content"] = $doc->saveHTML($basenode);
                    }
                }

            return true;
        }

        return false;
    }
}
