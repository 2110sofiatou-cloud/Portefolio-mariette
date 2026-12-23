<?php
/* Nettoyage du texte des articles.
   Le HTML reçu est reconstruit à partir d'une liste de balises autorisées :
   scripts, styles et attributs inconnus ne sont jamais enregistrés. */
declare(strict_types=1);

const HTML_RENAME = ['b' => 'strong', 'i' => 'em', 'div' => 'p', 'h1' => 'h2', 'h4' => 'h3', 'h5' => 'h3', 'h6' => 'h3'];
const HTML_ALLOWED = ['p', 'h2', 'h3', 'strong', 'em', 'ul', 'ol', 'li', 'a', 'blockquote', 'br', 'figure', 'figcaption', 'img'];
const HTML_DROP = ['script', 'style', 'template', 'iframe', 'object', 'embed', 'svg', 'math', 'noscript', 'head', 'title', 'textarea', 'select'];
const HTML_BLOCKS = ['p', 'h2', 'h3', 'ul', 'ol', 'blockquote', 'figure'];

function clean_html(string $html): string
{
    if (trim($html) === '') {
        return '';
    }
    $src = new DOMDocument();
    $previous = libxml_use_internal_errors(true);
    $src->loadHTML('<?xml encoding="utf-8"?><html><body>' . $html . '</body></html>', LIBXML_NONET);
    libxml_clear_errors();
    libxml_use_internal_errors($previous);

    $out = new DOMDocument('1.0', 'UTF-8');
    $root = $out->appendChild($out->createElement('div'));
    $body = $src->getElementsByTagName('body')->item(0);
    if ($body) {
        clean_children($body, $root, $out);
    }
    wrap_loose_text($root, $out);

    $result = '';
    foreach ($root->childNodes as $node) {
        $result .= $out->saveHTML($node) . "\n";
    }
    return trim($result);
}

function clean_children(DOMNode $from, DOMNode $to, DOMDocument $out): void
{
    foreach ($from->childNodes as $node) {
        if ($node instanceof DOMText) {
            $to->appendChild($out->createTextNode(str_replace("\u{200B}", '', $node->data)));
            continue;
        }
        if (!$node instanceof DOMElement) {
            continue;
        }
        $tag = strtolower($node->nodeName);
        if (in_array($tag, HTML_DROP, true)) {
            continue;
        }
        $tag = HTML_RENAME[$tag] ?? $tag;

        if ($tag === 'img') {
            $path = image_path($node->getAttribute('src'));
            if ($path !== '') {
                $img = $out->createElement('img');
                $img->setAttribute('src', $path);
                $img->setAttribute('alt', mb_substr(trim($node->getAttribute('alt')), 0, 200));
                $img->setAttribute('loading', 'lazy');
                $to->appendChild($img);
            }
            continue;
        }
        if (!in_array($tag, HTML_ALLOWED, true)) {
            clean_children($node, $to, $out); // balise inconnue : seul son texte est gardé
            continue;
        }
        $el = $out->createElement($tag);
        if ($tag === 'a') {
            $href = safe_link($node->getAttribute('href'));
            if ($href === '') {
                clean_children($node, $to, $out);
                continue;
            }
            $el->setAttribute('href', $href);
            if (preg_match('~^https?:~i', $href)) {
                $el->setAttribute('rel', 'noopener');
            }
        }
        clean_children($node, $el, $out);
        $empty = trim($el->textContent, " \t\r\n\u{00A0}") === '' && $el->getElementsByTagName('img')->length === 0;
        if ($tag !== 'br' && $empty) {
            if (in_array($tag, ['strong', 'em', 'a'], true) && $el->textContent !== '') {
                $to->appendChild($out->createTextNode(' ')); // garde l'espace entre deux mots
            }
            continue;
        }
        $to->appendChild($el);
    }
}

/* Le texte posé hors de tout paragraphe est placé dans un <p> */
function wrap_loose_text(DOMElement $root, DOMDocument $out): void
{
    $p = null;
    foreach (iterator_to_array($root->childNodes) as $node) {
        if ($node instanceof DOMElement && in_array($node->nodeName, HTML_BLOCKS, true)) {
            $p = null;
            continue;
        }
        $blank = ($node instanceof DOMText && trim($node->data) === '') || $node->nodeName === 'br';
        if ($p === null && $blank) {
            $root->removeChild($node);
            continue;
        }
        if ($p === null) {
            $p = $out->createElement('p');
            $root->insertBefore($p, $node);
        }
        $p->appendChild($node);
    }
}

function safe_link(string $href): string
{
    $href = trim($href);
    if (preg_match('~^(https?://[^\s]+|mailto:[^\s]+|tel:[+\d\s().-]+)$~i', $href)) {
        return $href;
    }
    return '';
}

/* Texte enregistré → HTML affichable depuis un sous-dossier ($base = « ../ » dans l'administration) */
function body_html(string $body, string $base = ''): string
{
    return str_replace('src="uploads/blog/', 'src="' . e($base) . 'uploads/blog/', $body);
}
