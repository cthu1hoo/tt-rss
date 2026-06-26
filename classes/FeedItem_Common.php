<?php
abstract class FeedItem_Common extends FeedItem {

    /**
     * Decode HTML/XML entities in content extracted from feed XML.
     *
     * DOMDocument automatically decodes standard XML entities (&amp;, &lt;, etc.)
     * when reading nodeValue, but numeric character references inside CDATA sections
     * (e.g. &#8220;Parcel Expert&#8221;) are preserved as literal text.
     */
    protected static function decode_entities(string $value): string {
        return html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8');
    }

    protected readonly DOMElement $elem;
    protected readonly DOMDocument $doc;
    protected readonly DOMXPath $xpath;

    function __construct(DOMElement $elem, DOMDocument $doc, DOMXPath $xpath) {
        $this->elem = $elem;
        $this->doc = $doc;
        $this->xpath = $xpath;

        try {
            $source = $elem->getElementsByTagName("source")->item(0);

            // we don't need <source> element
            if ($source)
                $elem->removeChild($source);
        } catch (DOMException $e) {
            //
        }
    }

    function get_element(): DOMElement {
        return $this->elem;
    }

    function get_author(): string {
        /** @var DOMElement|null */
        $author = $this->elem->getElementsByTagName("author")->item(0);

        if ($author) {
            $name = $author->getElementsByTagName("name")->item(0);

            if ($name) return self::decode_entities($name->nodeValue);

            $email = $author->getElementsByTagName("email")->item(0);

            if ($email) return self::decode_entities($email->nodeValue);

            if ($author->nodeValue)
                return self::decode_entities($author->nodeValue);
        }

        $author_elems = $this->xpath->query("dc:creator", $this->elem);
        $authors = [];

        foreach ($author_elems as $author) {
            $authors[] = self::decode_entities($author->nodeValue);
        }

        return implode(", ", $authors);
    }

    function get_comments_url(): string {
        //RSS only. Use a query here to avoid namespace clashes (e.g. with slash).
        //might give a wrong result if a default namespace was declared (possible with XPath 2.0)
        $com_url = $this->xpath->query("comments", $this->elem)->item(0);

        if ($com_url)
            return UrlHelper::validate(self::decode_entities($com_url->nodeValue));

        //Atom Threading Extension (RFC 4685) stuff. Could be used in RSS feeds, so it's in common.
        //'text/html' for type is too restrictive?
        $com_url = $this->xpath->query("atom:link[@rel='replies' and contains(@type,'text/html')]/@href", $this->elem)->item(0);

        if ($com_url)
            return UrlHelper::validate(self::decode_entities($com_url->nodeValue));

        return '';
    }

    function get_comments_count(): int {
        //also query for ATE stuff here
        $query = "slash:comments|thread:total|atom:link[@rel='replies']/@thread:count";
        $comments = $this->xpath->query($query, $this->elem)->item(0);

        if ($comments && is_numeric(self::decode_entities($comments->nodeValue))) {
            return (int) self::decode_entities($comments->nodeValue);
        }

        return 0;
    }

    /**
     * this is common for both Atom and RSS types and deals with various 'media:' elements
     *
     * @see https://www.rssboard.org/media-rss
     * @return array<int, FeedEnclosure>
     */
    function get_enclosures(): array {
        $encs = [];

        $enclosures = $this->xpath->query("media:content", $this->elem);

        /** @var DOMElement $enclosure */
        foreach ($enclosures as $enclosure) {
            $enc = new FeedEnclosure();
            $enc->type = $enclosure->getAttribute('type');
            $enc->link = $enclosure->getAttribute('url');
            $enc->length = $enclosure->getAttribute('length');
            $enc->height = $enclosure->getAttribute('height');
            $enc->width = $enclosure->getAttribute('width');

            $medium = $enclosure->getAttribute("medium");
            if (!$enc->type && $medium) {
                $enc->type = strtolower("$medium/generic");
            }

            $desc = $this->xpath->query("media:description", $enclosure)->item(0);
            if ($desc) $enc->title = self::decode_entities($desc->nodeValue);

            $encs[] = $enc;
        }

        $enclosures = $this->xpath->query("media:group", $this->elem);

        foreach ($enclosures as $enclosure) {
            /** @var DOMElement|null */
            $content = $this->xpath->query("media:content", $enclosure)->item(0);

            if ($content) {
                $enc = new FeedEnclosure();
                $enc->type = $content->getAttribute('type');
                $enc->link = $content->getAttribute('url');
                $enc->length = $content->getAttribute('length');
                $enc->height = $content->getAttribute('height');
                $enc->width = $content->getAttribute('width');

                $medium = $content->getAttribute("medium");
                if (!$enc->type && $medium) {
                    $enc->type = strtolower("$medium/generic");
                }

                $desc = $this->xpath->query("media:description", $content)->item(0);
                if ($desc) {
                    $enc->title = self::decode_entities($desc->nodeValue);
                } else {
                    $desc = $this->xpath->query("media:description", $enclosure)->item(0);
                    if ($desc) $enc->title = self::decode_entities($desc->nodeValue);
                }

                $encs[] = $enc;
            }
        }

        $enclosures = $this->xpath->query("(.|media:content|media:group|media:group/media:content)/media:thumbnail", $this->elem);

        /** @var DOMElement $enclosure */
        foreach ($enclosures as $enclosure) {
            $enc = new FeedEnclosure();
            $enc->type = 'image/generic';
            $enc->link = $enclosure->getAttribute('url');
            $enc->height = $enclosure->getAttribute('height');
            $enc->width = $enclosure->getAttribute('width');

            $encs[] = $enc;
        }

        return $encs;
    }

    function count_children(DOMElement $node): int {
        return $node->getElementsByTagName("*")->length;
    }

    /**
     * Extract raw text from a DOM node (nodeValue or c14n for HTML content).
     */
    protected function get_text_content(DOMElement $node): string|false {
        if ($this->count_children($node) == 0) {
            return $node->nodeValue;
        } else {
            return $node->c14n();
        }
    }

    /**
     * @return false|string false on failure, otherwise string contents (entities decoded)
     */
    function subtree_or_text(DOMElement $node): false|string {
        $text = $this->get_text_content($node);
        if ($text === false) {
            return false;
        }
        return self::decode_entities($text);
    }

    /**
     * @param array<int, string> $cats
     *
     * @return array<int, string>
     */
    static function normalize_categories(array $cats): array {

        $tmp = [];

        foreach ($cats as $rawcat) {
            $tmp = [...$tmp, ...explode(",", $rawcat)];
        }

        $tmp = array_map(function($srccat) {
            $cat = trim(mb_strtolower($srccat));

            // we don't support numeric tags
            if (is_numeric($cat))
                $cat = 't:' . $cat;

            $cat = preg_replace('/[,\'\"]/', "", $cat);

            if (mb_strlen($cat) > 250)
                $cat = mb_substr($cat, 0, 250);

            return $cat;
        }, $tmp);

        // remove empty values
        $tmp = array_filter($tmp, 'strlen');

        asort($tmp);

        return array_unique($tmp);
    }
}
