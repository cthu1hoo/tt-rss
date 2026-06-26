<?php
class FeedItem_RSS extends FeedItem_Common {
    function get_id(): string {
        $id = $this->elem->getElementsByTagName("guid")->item(0);

        if ($id) {
            return trim(self::decode_entities($id->nodeValue));
        } else {
            return $this->get_link();
        }
    }

    /**
     * @return int|false a timestamp on success, false otherwise
     */
    function get_date(): false|int {
        $pubDate = $this->elem->getElementsByTagName("pubDate")->item(0);

        if ($pubDate) {
            return strtotime(self::decode_entities($pubDate->nodeValue));
        }

        $date = $this->xpath->query("dc:date", $this->elem)->item(0);

        if ($date) {
            return strtotime(self::decode_entities($date->nodeValue));
        }

        // consistent with strtotime failing to parse
        return false;
    }

    function get_link(): string {
        $links = $this->xpath->query("atom:link", $this->elem);

        /** @var DOMElement $link */
        foreach ($links as $link) {
            if ($link->hasAttribute("href") &&
                (!$link->hasAttribute("rel")
                    || $link->getAttribute("rel") == "alternate"
                    || $link->getAttribute("rel") == "standout")) {

                return UrlHelper::validate(trim($link->getAttribute("href")));
            }
        }

        /** @var DOMElement|null */
        $link = $this->elem->getElementsByTagName("guid")->item(0);

        if ($link && $link->hasAttributes() && $link->getAttribute("isPermaLink") == "true") {
            return UrlHelper::validate(trim(self::decode_entities($link->nodeValue)));
        }

        $link = $this->elem->getElementsByTagName("link")->item(0);

        if ($link) {
            return UrlHelper::validate(trim(self::decode_entities($link->nodeValue)));
        }

        return '';
    }

    function get_title(): string {
        $title = $this->xpath->query("title", $this->elem)->item(0);

        if ($title) {
            return trim(self::decode_entities($title->nodeValue));
        }

        // if the document has a default namespace then querying for
        // title would fail because of reasons so let's try the old way
        $title = $this->elem->getElementsByTagName("title")->item(0);

        if ($title) {
            return trim(self::decode_entities($title->nodeValue));
        }

        return '';
    }

    function get_content(): string {
        /** @var DOMElement|null */
        $contentA = $this->xpath->query("content:encoded", $this->elem)->item(0);

        /** @var DOMElement|null */
        $contentB = $this->elem->getElementsByTagName("description")->item(0);

        if ($contentA && $contentB) {
            $resultA = $this->subtree_or_text($contentA);
            $resultB = $this->subtree_or_text($contentB);

            return mb_strlen((string)$resultA) > mb_strlen((string)$resultB) ? (string)$resultA : (string)$resultB;
        }

        if ($contentA) {
            return (string) $this->subtree_or_text($contentA);
        }

        if ($contentB) {
            return (string) $this->subtree_or_text($contentB);
        }

        return '';
    }

    function get_description(): string {
        $summary = $this->elem->getElementsByTagName("description")->item(0);

        if ($summary) {
            return self::decode_entities($summary->nodeValue);
        }

        return '';
    }

    /**
     * @return array<int, string>
     */
    function get_categories(): array {
        $categories = $this->elem->getElementsByTagName("category");
        $cats = [];

        foreach ($categories as $cat) {
            $cats[] = self::decode_entities($cat->nodeValue);
        }

        $categories = $this->xpath->query("dc:subject", $this->elem);

        foreach ($categories as $cat) {
            $cats[] = self::decode_entities($cat->nodeValue);
        }

        return $this->normalize_categories($cats);
    }

    /**
     * @return array<int, FeedEnclosure>
     */
    function get_enclosures(): array {
        $enclosures = $this->elem->getElementsByTagName("enclosure");

        $encs = array();

        foreach ($enclosures as $enclosure) {
            $enc = new FeedEnclosure();
            $enc->type = $enclosure->getAttribute('type');
            $enc->link = $enclosure->getAttribute('url');
            $enc->length = $enclosure->getAttribute('length');
            $enc->height = $enclosure->getAttribute('height');
            $enc->width = $enclosure->getAttribute('width');

            $encs[] = $enc;
        }

        $encs = [...$encs, ...parent::get_enclosures()];

        return $encs;
    }

    function get_language(): string {
        $languages = $this->doc->getElementsByTagName('language');

        if (count($languages) == 0) {
            return "";
        }

        return self::decode_entities($languages[0]->textContent);
    }
}
