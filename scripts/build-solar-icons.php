<?php

/*
 * Régénère les icônes du site à partir du jeu officiel Solar (480 Design, CC BY 4.0), dans un seul style :
 *   - resources/icons/solar.json : les icônes de <x-icon name="…" /> ;
 *   - public/css/solar-icons.css : les classes Font Awesome (fa-…) redessinées avec les mêmes icônes.
 *
 * Source officielle : paquet npm @iconify-json/solar (https://github.com/iconify/icon-sets).
 *   curl -L https://cdn.jsdelivr.net/npm/@iconify-json/solar@1.2.2/icons.json -o solar-icons.json
 *   php scripts/build-solar-icons.php solar-icons.json [linear|bold-duotone|outline|…]
 *
 * Style par défaut : linear (trait fin, une couleur). La correspondance FA -> Solar est dans
 * resources/icons/fa-to-solar.php.
 */

$source = $argv[1] ?? null;
$style = $argv[2] ?? 'linear';
if (! $source || ! is_file($source)) {
    fwrite(STDERR, "Usage : php scripts/build-solar-icons.php <icons.json de @iconify-json/solar> [style]\n");
    exit(1);
}

$set = json_decode((string) file_get_contents($source), true);
if (($set['prefix'] ?? null) !== 'solar') {
    fwrite(STDERR, "Ce fichier n'est pas le jeu Solar d'Iconify.\n");
    exit(1);
}

// Noms de <x-icon> qui diffèrent du jeu officiel (« car » n'existe pas dans Solar : une roue la remplace).
$aliases = ['magnifier' => 'magnifer', 'plane' => 'plain', 'car' => 'wheel'];
$body = fn (string $name) => $set['icons'][($aliases[$name] ?? $name).'-'.$style]['body'] ?? null;

$siteJson = __DIR__.'/../resources/icons/solar.json';
$siteNames = array_filter(array_keys(json_decode((string) file_get_contents($siteJson), true) ?: []), fn ($k) => $k[0] !== '_');
$map = require __DIR__.'/../resources/icons/fa-to-solar.php';

$missing = [];
foreach (array_unique(array_merge($siteNames, array_values($map))) as $name) {
    if ($body($name) === null) {
        $missing[] = $name;
    }
}
if ($missing) {
    fwrite(STDERR, "Icônes introuvables en style « $style » :\n  ".implode("\n  ", $missing)."\n");
    exit(1);
}

$license = "Solar Icon Set — 480 Design — CC BY 4.0 (https://creativecommons.org/licenses/by/4.0/) — style $style, via Iconify";

// 1. <x-icon>
$icons = ['_license' => $license, '_size' => 24];
foreach ($siteNames as $name) {
    $icons[$name] = $body($name);
}
file_put_contents($siteJson, json_encode($icons, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)."\n");

// 2. Classes Font Awesome, regroupées par icône Solar : une seule image par icône.
$groups = [];
foreach ($map as $fa => $solar) {
    $groups[$solar][] = $fa;
}

$uri = function (string $body): string {
    $svg = '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24">'.$body.'</svg>';
    $svg = str_replace('"', "'", $svg);

    return 'url("data:image/svg+xml,'.strtr(rawurlencode($svg), ['%20' => ' ', '%27' => "'", '%3D' => '=', '%3A' => ':', '%2F' => '/', '%2C' => ',']).'")';
};

$selector = fn (string $suffix) => implode(",\n", array_map(fn ($fa) => ":is(.fa,.fas,.far,.fa-solid,.fa-regular).fa-$fa$suffix", array_keys($map)));

$css = "/* Généré par scripts/build-solar-icons.php — ne pas modifier à la main.\n"
    ." * Icônes : $license.\n"
    ." * Les logos de marques (fab) restent ceux de Font Awesome. */\n\n";

// Le glyphe de la police est remplacé par l'icône Solar, peinte en currentColor.
$css .= $selector('::before')." {\n"
    ."  content: \"\";\n"
    ."  display: inline-block;\n"
    ."  width: 1.15em;\n"
    ."  height: 1.15em;\n"
    ."  vertical-align: -.2em;\n"
    ."  background-color: currentColor;\n"
    ."  -webkit-mask: var(--solar-icon) center / contain no-repeat;\n"
    ."  mask: var(--solar-icon) center / contain no-repeat;\n"
    ."}\n\n";

ksort($groups);
foreach ($groups as $solar => $fas) {
    $css .= implode(',', array_map(fn ($fa) => ".fa-$fa", $fas)).' { --solar-icon: '.$uri($body($solar))."; }\n";
}

file_put_contents(__DIR__.'/../public/css/solar-icons.css', $css);
echo "Style $style : ".count($siteNames).' icônes <x-icon>, '.count($map).' classes FA -> '.count($groups).' icônes Solar, CSS '.round(strlen($css) / 1024)." Ko\n";
