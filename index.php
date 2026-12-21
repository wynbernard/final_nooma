<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/database/session.php';
require __DIR__ . '/content.php'; // defines $site, $menu, $fullMenu, $reviews

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function slugify(string $v): string
{
    return trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($v)), '-');
}

function menuImage(string $name): ?string
{
    $imageSlugs = [
        'Crispy Pork Dumplings' => 'pork-dumplings',
        'Nooma Salad' => 'salad',
    ];
    $slug = $imageSlugs[$name] ?? slugify($name);
    foreach (['frontend/public/assets', 'frontend/public/images'] as $directory) {
        foreach (['webp', 'jpg', 'jpeg', 'png'] as $extension) {
            $path = "{$directory}/{$slug}.{$extension}";
            if (is_file(__DIR__ . '/' . str_replace('/', DIRECTORY_SEPARATOR, $path))) {
                return url('/' . $path);
            }
        }
    }
    return null;
}

// Price for highlight cards, looked up from the full menu
function menuPrice(array $fullMenu, string $name): ?string
{
    $alias = ['Kare-Kare' => 'Bagnet Kare-Kare', 'Salad' => 'Nooma Salad', 'Cocktails' => 'Amaretto Sour'];
    $key = $alias[$name] ?? $name;
    foreach ($fullMenu as [, $items]) {
        foreach ($items as [$n, , $p]) {
            if (strcasecmp($n, $key) === 0) return $p;
        }
    }
    return null;
}

function renderCategory(string $category, array $items): void
{
    ?>
    <section id="<?= e(slugify($category)) ?>" class="scroll-mt-28 rounded-3xl border border-white/10 bg-white/[0.025] p-6 sm:p-7">
        <h3 class="border-b border-white/10 pb-4 font-serif text-2xl font-semibold text-gold"><?= e($category) ?></h3>
        <ul class="divide-y divide-white/[0.07]">
            <?php foreach ($items as [$name, $description, $price]): ?>
                <li class="py-3.5 last:pb-0">
                    <div class="flex items-baseline">
                        <p class="font-medium text-white"><?= e($name) ?></p>
                        <span class="leader" aria-hidden="true"></span>
                        <span class="shrink-0 text-right text-sm font-semibold text-gold"><?= e($price) ?></span>
                    </div>
                    <?php if ($description !== ''): ?>
                        <p class="mt-1 max-w-[34ch] text-xs leading-relaxed text-slate-400"><?= e($description) ?></p>
                    <?php endif; ?>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <?php
}

$btnGold  = 'inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-full bg-gold px-8 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-navy-950 shadow-lg shadow-gold/15 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white';
$btnGhost = 'inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-full border border-white/20 bg-white/[0.02] px-8 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-white backdrop-blur-sm transition duration-300 hover:-translate-y-0.5 hover:border-gold/70 hover:text-gold focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold';
$eyebrow  = 'inline-flex items-center gap-3 text-sm font-semibold tracking-wide text-gold';
$mapEmbed = 'https://maps.google.com/maps?q=' . rawurlencode($site['name'] . ' ' . $site['address']) . '&output=embed';
?>
<!DOCTYPE html>
<html lang="en" class="scroll-smooth">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#050b1a">
    <title>NOOMA Kitchen + Bar | Bacolod City</title>
    <link rel="icon" type="image/png" sizes="512x512" href="<?= e(url('/frontend/public/assets/favicon.png')) ?>">
    <meta name="description" content="<?= e($site['name']) ?> in Bacolod: dine-in and takeout, beef pares, crispy shrimp, cocktails. <?= e($site['price']) ?> per person.">
    <?php require __DIR__ . '/frontend/links/tailwind.php'; ?>
    <style>
        @keyframes rise { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: none; } }
        .rise { opacity: 0; animation: rise .8s cubic-bezier(.2,.7,.2,1) forwards; }
        .rise-1 { animation-delay: .05s; } .rise-2 { animation-delay: .18s; }
        .rise-3 { animation-delay: .32s; } .rise-4 { animation-delay: .46s; }

        .leader { flex: 1; min-width: 1rem; margin: 0 .6rem; transform: translateY(-.3em);
                  border-bottom: 1px dotted rgba(232,176,74,.35); }

        .grain::after { content: ""; position: absolute; inset: 0; pointer-events: none; opacity: .06;
            background-image: url("data:image/svg+xml;utf8,<svg xmlns='http://www.w3.org/2000/svg' width='160' height='160'><filter id='n'><feTurbulence type='fractalNoise' baseFrequency='.9' numOctaves='2'/></filter><rect width='100%' height='100%' filter='url(%23n)'/></svg>"); }

        .pill { white-space: nowrap; border: 1px solid rgba(255,255,255,.12); border-radius: 9999px;
                padding: .5rem 1rem; font-size: .75rem; font-weight: 600; color: #cbd5e1; transition: .25s; }
        .pill:hover, .pill:focus-visible { border-color: rgba(232,176,74,.7); color: #e8b04a; outline: none; }
        .no-scrollbar { scrollbar-width: none; } .no-scrollbar::-webkit-scrollbar { display: none; }

        @media (prefers-reduced-motion: reduce) {
            .rise { animation: none; opacity: 1; }
            html { scroll-behavior: auto; }
        }
    </style>
</head>
<body class="overflow-x-hidden bg-navy-950 font-sans text-slate-300 antialiased selection:bg-gold/30 selection:text-white">

<div class="pointer-events-none fixed inset-x-0 top-0 z-0 h-[520px] bg-[radial-gradient(55%_60%_at_50%_-10%,rgba(232,176,74,0.10),transparent)]"></div>

<!-- Navigation -->
<header class="fixed inset-x-0 top-4 z-40 px-4 sm:top-6">
    <div class="mx-auto flex max-w-6xl items-center justify-between gap-2 rounded-full border border-white/10 bg-navy-950/85 px-3 py-2 shadow-2xl shadow-black/60 backdrop-blur-xl sm:gap-4">
        <a href="#top" aria-label="<?= e($site['name']) ?>" class="flex h-10 w-24 shrink-0 items-center justify-center overflow-hidden rounded-full px-2 opacity-95 transition hover:opacity-100 sm:w-32">
            <img src="frontend/public/assets/image.png" alt="<?= e($site['name']) ?>" class="h-full w-full object-contain">
        </a>

        <nav aria-label="Main" class="hidden items-center gap-4 whitespace-nowrap text-xs font-medium uppercase tracking-[0.2em] text-slate-300 lg:flex xl:gap-8">
            <a href="#menu" class="py-1 transition hover:text-gold">Menu</a>
            <a href="#full-menu" class="py-1 transition hover:text-gold">Full Menu</a>
            <a href="#vibe" class="py-1 transition hover:text-gold">Atmosphere</a>
            <a href="#reviews" class="py-1 transition hover:text-gold">Reviews</a>
            <a href="#visit" class="py-1 transition hover:text-gold">Visit</a>
            <button type="button" data-open-login class="py-1 uppercase tracking-[0.2em] text-gold transition hover:text-amber-300">Log in</button>
        </nav>

        <div class="flex items-center gap-2">
            <a href="tel:<?= e($site['tel']) ?>" class="whitespace-nowrap rounded-full border border-gold/40 bg-gold/10 px-3 py-2 text-xs font-semibold uppercase tracking-[0.15em] text-gold transition duration-300 hover:bg-gold hover:text-navy-950 sm:px-5">
                <span class="sm:hidden">Reserve</span>
                <span class="hidden sm:inline"><?= e($site['phone']) ?></span>
            </a>
            <button id="menu-toggle" type="button" aria-expanded="false" aria-controls="mobile-menu" aria-label="Open menu" class="flex h-10 w-10 items-center justify-center rounded-full border border-white/15 bg-white/[0.03] text-white transition hover:border-gold/50 lg:hidden">
                <span class="flex flex-col gap-1.5" aria-hidden="true">
                    <span class="block h-[1.5px] w-4 bg-white"></span>
                    <span class="block h-[1.5px] w-4 bg-white"></span>
                </span>
            </button>
        </div>
    </div>

    <div id="mobile-menu" class="mx-auto mt-2.5 hidden max-w-6xl rounded-3xl border border-white/10 bg-navy-900/95 p-4 shadow-2xl shadow-black/70 backdrop-blur-xl lg:hidden">
        <nav aria-label="Mobile" class="flex flex-col divide-y divide-white/5 text-xs font-semibold uppercase tracking-[0.2em]">
            <a href="#menu" class="px-4 py-3.5 text-slate-200 transition hover:text-gold">Menu Highlights</a>
            <a href="#full-menu" class="px-4 py-3.5 text-slate-200 transition hover:text-gold">Full Menu</a>
            <a href="#vibe" class="px-4 py-3.5 text-slate-200 transition hover:text-gold">Day &amp; Night Vibe</a>
            <a href="#reviews" class="px-4 py-3.5 text-slate-200 transition hover:text-gold">Guest Reviews</a>
            <a href="#visit" class="px-4 py-3.5 text-slate-200 transition hover:text-gold">Location &amp; Hours</a>
            <button type="button" data-open-login class="px-4 py-3.5 text-left text-gold transition hover:text-amber-300">Log in</button>
        </nav>
    </div>
</header>

<main id="top" class="relative z-10">
    <!-- Hero -->
    <?php
$menuByCategory = array_column($fullMenu, 1, 0);
$landItems = null;
foreach ($menuByCategory as $category => $items) {
    if (strpos($category, 'From the Land') !== false) {
        $landItems = $items;
        break;
    }
}
if ($landItems === null) {
    throw new RuntimeException('The From the Land menu category is missing.');
}
$foodCards = function (array $items, string $tag): array {
    return array_map(function (array $item) use ($tag): array {
        return ['name' => $item[0], 'description' => $item[1], 'tag' => $tag, 'price' => $item[2]];
    }, $items);
};
$meriendaCards = $foodCards($menuByCategory['Merienda'], 'Merienda');
$dumplingCards = [];
foreach ($menuByCategory['Appetizers'] as $appetizer) {
    if ($appetizer[0] === 'Sisig Pockets') {
        array_unshift($meriendaCards, $foodCards([$appetizer], 'Appetizer')[0]);
    } elseif ($appetizer[0] === 'Crispy Pork Dumplings') {
        $dumplingCards = $foodCards([$appetizer], 'Appetizer');
    }
}
$carousels = [
    ['key' => 'drinks', 'eyebrow' => 'Coolers & refreshments', 'title' => 'Beverages & mocktails', 'items' => $foodCards($menuByCategory['Beverages'], 'Drinks')],
    ['key' => 'salad', 'eyebrow' => 'Soups & salads', 'title' => 'Fresh favorites', 'items' => $foodCards($menuByCategory['Soups & Salads'], 'Soups & salads')],
    ['key' => 'merienda', 'eyebrow' => 'Merienda', 'title' => 'Merienda favorites', 'items' => $meriendaCards],
    ['key' => 'dumplings', 'eyebrow' => 'Appetizer', 'title' => 'Crispy Pork Dumplings', 'items' => $dumplingCards],
    ['key' => 'mains', 'eyebrow' => 'From the land', 'title' => 'Hearty favorites', 'items' => $foodCards($landItems, 'Mains')],
];
?>
    <section id="hero" class="grain relative overflow-hidden border-b border-white/[0.06] pt-24 lg:aspect-[3/2] lg:pt-0">
        <style>
            #hero .hero-zoom{transform-origin:0 0;transition:transform .75s cubic-bezier(.22,.8,.2,1);will-change:transform}
            #hero.is-zoomed #heroCard{display:none}
            @media (min-width:1024px){#hero.is-zoomed #heroCard{display:block;opacity:0}#hero.is-zoomed #heroCard aside{pointer-events:none}}
            .zoom-panel{display:none;width:calc(100% - 40px);max-width:40rem;margin:24px auto 32px;padding:22px 20px 18px;border:1px solid rgba(255,255,255,.12);border-radius:24px;background:rgba(8,16,36,.9);-webkit-backdrop-filter:blur(16px);backdrop-filter:blur(16px);box-shadow:0 25px 50px rgba(0,0,0,.45)}
            #hero.is-zoomed .zoom-panel.is-active{display:block}
            .dp-head{display:flex;align-items:flex-start;justify-content:space-between;gap:12px}
            .dp-eyebrow{display:flex;align-items:center;gap:10px;font-size:11px;font-weight:600;letter-spacing:.3em;text-transform:uppercase}
            .dp-eyebrow::before{content:"";width:24px;height:1px;background:currentColor}
            .dp-title{margin-top:8px;font-size:28px;line-height:1.1;font-weight:700}
            .dp-close{flex:none;width:36px;height:36px;border:1px solid rgba(255,255,255,.18);border-radius:50%;background:rgba(255,255,255,.04);color:#fff;font-size:13px;line-height:1;cursor:pointer}
            .dp-track{display:flex;gap:14px;margin:18px 0 0;padding:0;list-style:none;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;overscroll-behavior-x:contain}
            .dp-track::-webkit-scrollbar{display:none}
            .dp-card{flex:0 0 78%;scroll-snap-align:start;overflow:hidden;border:1px solid rgba(255,255,255,.1);border-radius:18px;background:rgba(255,255,255,.04)}
            .dp-img{position:relative;aspect-ratio:4/3;background:linear-gradient(135deg,#14264a,#060c1c)}
            .dp-img img{display:block;width:100%;height:100%;object-fit:cover}
            .dp-letter{position:absolute;inset:0;display:flex;align-items:center;justify-content:center;font-family:Georgia,serif;font-size:64px;font-style:italic;opacity:.75}
            .dp-tag{position:absolute;left:10px;top:10px;padding:4px 10px;border:1px solid rgba(255,255,255,.15);border-radius:999px;background:rgba(8,16,36,.85);font-size:10px;font-weight:600}
            .dp-price{position:absolute;right:10px;bottom:10px;padding:5px 12px;border-radius:999px;font-size:12px;font-weight:700;box-shadow:0 6px 16px rgba(0,0,0,.4)}
            .dp-body{padding:14px 16px 16px}
            .dp-name{font-size:18px;font-weight:600;line-height:1.2}
            .dp-desc{display:-webkit-box;margin-top:6px;overflow:hidden;font-size:12.5px;line-height:1.55;-webkit-line-clamp:3;-webkit-box-orient:vertical}
            .dp-ctrl{display:flex;align-items:center;justify-content:space-between;margin-top:16px}
            .dp-arrows{display:flex;gap:8px}
            .dp-arrow{width:38px;height:38px;border:1px solid rgba(255,255,255,.18);border-radius:50%;background:rgba(255,255,255,.04);color:#fff;font-size:15px;line-height:1;cursor:pointer}
            .dp-arrow:disabled{opacity:.3;cursor:default}
            .dp-dots{display:flex;align-items:center;gap:6px}
            .dp-dot{width:7px;height:7px;padding:0;border:0;border-radius:4px;background:rgba(255,255,255,.25);cursor:pointer}
            .dp-dot[aria-current="true"]{width:20px;background:#d4af37}
            @media (min-width:640px){.dp-card{flex-basis:calc(50% - 7px)}}
            @media (min-width:1024px){
                .zoom-panel{display:block;position:absolute;right:5%;top:50%;width:min(34rem,46vw);max-width:none;margin:0;opacity:0;visibility:hidden;transform:translateY(-50%) translateX(24px);transition:opacity .35s,transform .35s,visibility 0s .35s}
                .zoom-panel.is-active{opacity:1;visibility:visible;transform:translateY(-50%);transition:opacity .35s,transform .35s,visibility 0s}
            }
            .fx-box{position:absolute;left:calc(var(--l)*100%);top:calc(var(--t)*100%);width:calc(var(--w)*100%);height:calc(var(--h)*100%);pointer-events:none}
            .zoom-hot{pointer-events:auto;cursor:zoom-in;background:transparent;border:0;padding:0;-webkit-tap-highlight-color:transparent}
            .zoom-hot:focus-visible{outline:2px solid #d4af37;outline-offset:3px}
        </style>
        <!-- Photo: full image, no cropping (3:2 matches the photo's own ratio) -->
        <div id="heroPhoto" class="relative aspect-[3/2] w-full overflow-hidden lg:absolute lg:inset-0 lg:aspect-auto">
            <div id="zoomLayer" class="hero-zoom absolute inset-0">
                <img src="frontend/public/assets/landing.jpg" alt="Nooma dishes served at the table" class="absolute inset-0 h-full w-full object-cover object-center">
                <div class="absolute inset-0 bg-gradient-to-r from-navy-950/35 via-transparent to-transparent"></div>

                <button id="breadBowlBtn" type="button" class="fx-box zoom-hot" style="--l:.17;--t:.30;--w:.17;--h:.20" data-carousel="mains" data-focus-x=".255" data-focus-y=".40" data-zoom-width=".17" data-zoom-height=".20" aria-label="Zoom in on the bread bowl" aria-controls="mainsPanel" aria-expanded="false"></button>
                <button id="cocktailGlassBtn" type="button" class="fx-box zoom-hot" style="--l:.37;--t:.11;--w:.10;--h:.28" data-carousel="drinks" data-focus-x=".42" data-focus-y=".25" data-zoom-width=".10" data-zoom-height=".28" aria-label="Zoom in on the cocktail glass" aria-controls="drinksPanel" aria-expanded="false"></button>
                <button id="chipsBowlBtn" type="button" class="fx-box zoom-hot" style="--l:.47;--t:.17;--w:.20;--h:.20" data-carousel="merienda" data-focus-x=".57" data-focus-y=".27" data-zoom-width=".20" data-zoom-height=".20" aria-label="Zoom in on the chips bowl" aria-controls="meriendaPanel" aria-expanded="false"></button>
                <button id="soupBowlBtn" type="button" class="fx-box zoom-hot" style="--l:.33;--t:.36;--w:.20;--h:.18" data-carousel="salad" data-focus-x=".43" data-focus-y=".45" data-zoom-width=".20" data-zoom-height=".18" aria-label="Zoom in on the blue soup bowl" aria-controls="saladPanel" aria-expanded="false"></button>
                <button id="saladBowlBtn" type="button" class="fx-box zoom-hot" style="--l:.57;--t:.32;--w:.20;--h:.19" data-carousel="salad" data-focus-x=".67" data-focus-y=".415" data-zoom-width=".20" data-zoom-height=".19" aria-label="Zoom in on the salad bowl" aria-controls="saladPanel" aria-expanded="false"></button>
                <button id="friedPlateBtn" type="button" class="fx-box zoom-hot" style="--l:.04;--t:.45;--w:.22;--h:.20" data-carousel="merienda" data-focus-x=".15" data-focus-y=".55" data-zoom-width=".22" data-zoom-height=".20" aria-label="Zoom in on the fried dish" aria-controls="meriendaPanel" aria-expanded="false"></button>
                <button id="croquettesBtn" type="button" class="fx-box zoom-hot" style="--l:.27;--t:.51;--w:.15;--h:.15" data-carousel="merienda" data-focus-x=".345" data-focus-y=".585" data-zoom-width=".15" data-zoom-height=".15" aria-label="Zoom in on the croquettes" aria-controls="meriendaPanel" aria-expanded="false"></button>
                <button id="porkDumplingsBtn" type="button" class="fx-box zoom-hot" style="--l:.43;--t:.49;--w:.23;--h:.20" data-carousel="dumplings" data-focus-x=".545" data-focus-y=".59" data-zoom-width=".23" data-zoom-height=".20" aria-label="Zoom in on the pork dumplings" aria-controls="dumplingsPanel" aria-expanded="false"></button>
                <button id="friesBowlBtn" type="button" class="fx-box zoom-hot" style="--l:.75;--t:.45;--w:.24;--h:.23" data-carousel="merienda" data-focus-x=".87" data-focus-y=".565" data-zoom-width=".24" data-zoom-height=".23" aria-label="Zoom in on the fries bowl" aria-controls="meriendaPanel" aria-expanded="false"></button>
                <button id="tacosPlateBtn" type="button" class="fx-box zoom-hot" style="--l:.18;--t:.64;--w:.47;--h:.28" data-carousel="mains" data-focus-x=".415" data-focus-y=".78" data-zoom-width=".47" data-zoom-height=".28" aria-label="Zoom in on the taco platter" aria-controls="mainsPanel" aria-expanded="false"></button>
                <button id="juiceGlassBtn" type="button" class="fx-box zoom-hot" style="--l:.69;--t:.56;--w:.11;--h:.25" data-carousel="drinks" data-focus-x=".745" data-focus-y=".685" data-zoom-width=".11" data-zoom-height=".25" aria-label="Zoom in on the juice glass" aria-controls="drinksPanel" aria-expanded="false"></button>
            </div>
        </div>

        <!-- Card: below the photo on small screens, over the dark booth area on lg+ -->
        <div id="heroCard" class="relative mx-auto max-w-6xl px-5 py-6 sm:px-8 lg:pointer-events-none lg:absolute lg:inset-x-0 lg:top-0 lg:py-0 lg:pt-24">
            <aside aria-label="At a glance" class="rise rise-2 pointer-events-auto w-full px-6 py-7 sm:px-8 lg:max-w-[360px]">
                <div class="pb-6">
                    <div class="flex items-center gap-3">
                        <span class="h-px w-8 bg-gold" aria-hidden="true"></span>
                        <p class="text-[11px] font-medium uppercase tracking-[0.3em] text-gold drop-shadow-[0_1px_6px_rgba(0,0,0,0.8)]">Kitchen &amp; Bar</p>
                    </div>
                    <h1 class="mt-4 bg-gradient-to-b from-[#f5e3a1] via-gold to-[#a8842a] bg-clip-text font-serif text-6xl font-bold leading-none tracking-[0.08em] text-transparent drop-shadow-[0_4px_18px_rgba(0,0,0,0.65)]">Nooma</h1>
                    <p class="mt-4 flex items-center gap-2 text-xs tracking-wide text-slate-200 drop-shadow-[0_1px_6px_rgba(0,0,0,0.8)]">
                        <svg class="h-3.5 w-3.5 shrink-0 text-gold" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                            <path fill-rule="evenodd" d="M10 18s6-5.2 6-10a6 6 0 10-12 0c0 4.8 6 10 6 10zm0-7.5a2.5 2.5 0 100-5 2.5 2.5 0 000 5z" clip-rule="evenodd"/>
                        </svg>
                        Lacson Street, Bacolod City
                    </p>
                </div>

                <a href="tel:<?= e($site['tel']) ?>" class="mt-1 inline-flex w-full items-center justify-center rounded-full border border-gold/50 bg-gold px-5 py-3 text-xs font-semibold uppercase tracking-[0.18em] text-navy-950 shadow-lg shadow-gold/20 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-300 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-white">
                    Reserve a table
                </a>
            </aside>
        </div>

        <?php foreach ($carousels as $carousel): ?>
            <aside id="<?= e($carousel['key']) ?>Panel" class="zoom-panel" data-carousel-panel="<?= e($carousel['key']) ?>" aria-label="<?= e($carousel['title']) ?>">
                <div class="dp-head">
                    <div>
                        <p class="dp-eyebrow text-gold"><?= e($carousel['eyebrow']) ?></p>
                        <h2 class="dp-title font-serif text-white"><?= e($carousel['title']) ?></h2>
                    </div>
                    <button type="button" class="dp-close" data-close-carousel aria-label="Close and return to the photo">&#10005;</button>
                </div>
                <ul id="<?= e($carousel['key']) ?>Track" class="dp-track" role="list" tabindex="0" aria-roledescription="carousel" aria-label="<?= e($carousel['title']) ?>">
                    <?php foreach ($carousel['items'] as $i => $item):
                        $img = menuImage($item['name']); ?>
                        <li class="dp-card" role="group" aria-roledescription="slide" aria-label="<?= $i + 1 ?> of <?= count($carousel['items']) ?>">
                            <div class="dp-img">
                                <?php if ($img): ?>
                                    <img src="<?= e($img) ?>" alt="<?= e($item['name']) ?>" width="320" height="240" loading="lazy">
                                <?php else: ?>
                                    <span class="dp-letter text-gold" aria-hidden="true"><?= e(mb_substr($item['name'], 0, 1)) ?></span>
                                <?php endif; ?>
                                <span class="dp-tag text-gold"><?= e($item['tag']) ?></span>
                                <?php if ($item['price'] !== null && $item['price'] !== ''): ?>
                                    <span class="dp-price bg-gold text-navy-950"><?= e($item['price']) ?></span>
                                <?php endif; ?>
                            </div>
                            <div class="dp-body">
                                <h3 class="dp-name font-serif text-white"><?= e($item['name']) ?></h3>
                                <p class="dp-desc text-slate-400"><?= e($item['description']) ?></p>
                            </div>
                        </li>
                    <?php endforeach; ?>
                </ul>
                <div class="dp-ctrl">
                    <div class="dp-dots" aria-hidden="true"></div>
                    <div class="dp-arrows">
                        <button type="button" class="dp-arrow" data-carousel-prev aria-label="Previous item">&#8592;</button>
                        <button type="button" class="dp-arrow" data-carousel-next aria-label="Next item">&#8594;</button>
                    </div>
                </div>
            </aside>
        <?php endforeach; ?>

        <script>
        (function () {
            var hero = document.getElementById('hero');
            var wrap = document.getElementById('heroPhoto');
            var layer = document.getElementById('zoomLayer');
            var wide = window.matchMedia('(min-width: 1024px)');
            var calm = window.matchMedia('(prefers-reduced-motion: reduce)');
            var panels = [].slice.call(document.querySelectorAll('.zoom-panel'));
            var carousels = {};
            var activeCarousel = null;
            var activeButton = null;
            var zoomed = false;

            function initCarousel(panel) {
                var track = panel.querySelector('.dp-track');
                var prev = panel.querySelector('[data-carousel-prev]');
                var next = panel.querySelector('[data-carousel-next]');
                var dotsBox = panel.querySelector('.dp-dots');
                var cards = [].slice.call(track.children);
                var dots = [];
                var raf = 0;

                function step() {
                    return cards.length > 1 ? cards[1].offsetLeft - cards[0].offsetLeft : track.clientWidth;
                }
                function maxIndex() {
                    var width = step();
                    return width > 0 ? Math.max(0, Math.round((track.scrollWidth - track.clientWidth) / width)) : 0;
                }
                function current() {
                    var width = step();
                    return width > 0 ? Math.min(maxIndex(), Math.round(track.scrollLeft / width)) : 0;
                }
                function goTo(index) {
                    var last = maxIndex();
                    var width = step();
                    if (width > 0) {
                        index = Math.max(0, Math.min(last, index));
                        track.scrollTo({ left: index * width, behavior: calm.matches ? 'auto' : 'smooth' });
                    }
                }
                function sync() {
                    var index = current(), last = maxIndex();
                    dots.forEach(function (dot, i) { dot.setAttribute('aria-current', i === index ? 'true' : 'false'); });
                    prev.disabled = index <= 0;
                    next.disabled = index >= last;
                }
                function buildDots() {
                    dotsBox.innerHTML = '';
                    dots = [];
                    for (var i = 0; i <= maxIndex(); i++) {
                        (function (index) {
                            var dot = document.createElement('button');
                            dot.type = 'button';
                            dot.className = 'dp-dot';
                            dot.setAttribute('aria-label', 'Show items from ' + (index + 1));
                            dot.addEventListener('click', function () { goTo(index); });
                            dotsBox.appendChild(dot);
                            dots.push(dot);
                        })(i);
                    }
                    dotsBox.style.display = dots.length > 1 ? '' : 'none';
                }
                function reset() {
                    track.scrollTo({ left: 0, behavior: 'auto' });
                    buildDots();
                    sync();
                }

                track.addEventListener('scroll', function () {
                    cancelAnimationFrame(raf);
                    raf = requestAnimationFrame(sync);
                }, { passive: true });
                track.addEventListener('keydown', function (event) {
                    if (event.key === 'ArrowRight') { event.preventDefault(); goTo(current() + 1); }
                    if (event.key === 'ArrowLeft') { event.preventDefault(); goTo(current() - 1); }
                });
                prev.addEventListener('click', function () { goTo(current() - 1); });
                next.addEventListener('click', function () { goTo(current() + 1); });
                panel.querySelector('[data-close-carousel]').addEventListener('click', function () {
                    if (zoomed) zoomOut();
                });

                return { panel: panel, reset: reset };
            }

            panels.forEach(function (panel) {
                carousels[panel.dataset.carouselPanel] = initCarousel(panel);
            });

            function zoomIn(target) {
                var carousel = carousels[target.dataset.carousel];
                if (!carousel) throw new Error('No carousel is configured for ' + target.id);

                var width = wrap.offsetWidth, height = wrap.offsetHeight;
                var rect = wrap.getBoundingClientRect();
                var visibleTop = Math.max(0, 100 - rect.top);
                var visibleBottom = Math.min(height, window.innerHeight - rect.top);
                var visibleHeight = Math.max(160, visibleBottom - visibleTop);
                var visibleWidth = Math.min(width, window.innerWidth);
                var centerY = (visibleTop + visibleBottom) / 2;
                var focusX = parseFloat(target.dataset.focusX);
                var focusY = parseFloat(target.dataset.focusY);
                var targetWidth = parseFloat(target.dataset.zoomWidth);
                var targetHeight = parseFloat(target.dataset.zoomHeight);
                var minScale = 1.3;
                var scale = Math.max(minScale, Math.min(4, 0.46 * visibleWidth / (targetWidth * width), 0.74 * visibleHeight / (targetHeight * height)));
                var panelOnLeft = focusX > 0.5;
                var targetX = wide.matches ? (panelOnLeft ? 0.73 : 0.25) : 0.5;
                var tx = Math.min(0, Math.max(width - scale * width, targetX * width - scale * focusX * width));
                var ty = Math.min(0, Math.max(height - scale * height, centerY - scale * focusY * height));

                layer.style.transform = 'translate(' + tx + 'px,' + ty + 'px) scale(' + scale + ')';
                hero.classList.add('is-zoomed');
                panels.forEach(function (panel) {
                    panel.classList.toggle('is-active', panel === carousel.panel);
                });
                activeCarousel = carousel;
                if (activeButton && activeButton !== target) {
                    activeButton.setAttribute('aria-expanded', 'false');
                }
                activeButton = target;
                activeButton.setAttribute('aria-expanded', 'true');
                zoomed = true;

                if (wide.matches) {
                    carousel.panel.style.left = panelOnLeft ? '5%' : 'auto';
                    carousel.panel.style.right = panelOnLeft ? 'auto' : '5%';
                    var panelHeight = carousel.panel.offsetHeight;
                    var minTop = 100 - rect.top + panelHeight / 2 + 12;
                    var maxTop = height - panelHeight / 2 - 12;
                    carousel.panel.style.top = Math.max(minTop, Math.min(maxTop, centerY)) + 'px';
                } else {
                    carousel.panel.style.left = '';
                    carousel.panel.style.right = '';
                    carousel.panel.style.top = '';
                }
                carousel.reset();
            }

            function zoomOut() {
                layer.style.transform = '';
                hero.classList.remove('is-zoomed');
                if (activeCarousel) {
                    activeCarousel.panel.classList.remove('is-active');
                    activeCarousel.panel.style.top = '';
                    activeCarousel.panel.style.left = '';
                    activeCarousel.panel.style.right = '';
                }
                if (activeButton) activeButton.setAttribute('aria-expanded', 'false');
                activeCarousel = null;
                activeButton = null;
                zoomed = false;
            }

            wrap.addEventListener('click', function (event) {
                var target = event.target.closest('.zoom-hot');
                if (target) {
                    if (zoomed && target === activeButton) {
                        zoomOut();
                    } else {
                        zoomIn(target);
                    }
                    return;
                }
                if (zoomed) {
                    zoomOut();
                }
            });
            document.addEventListener('keydown', function (event) {
                if (event.key === 'Escape' && zoomed) zoomOut();
            });
            window.addEventListener('resize', function () {
                if (zoomed) zoomOut();
            });
        })();
        </script>
    </section>

    <!-- Full Menu -->
    <section id="full-menu" class="scroll-mt-28 border-y border-white/[0.08] bg-navy-900/35">
        <div class="mx-auto max-w-6xl px-5 py-20 sm:px-8 sm:py-28">
            <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
                <div>
                    <p class="<?= $eyebrow ?>"><span class="h-px w-6 bg-gold/60"></span>Food &amp; drinks</p>
                    <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">Browse our menu</h2>
                </div>
                <p class="max-w-md text-sm leading-relaxed text-slate-400 sm:text-base">
                    Kitchen favorites first. Open the full menu for every dish, drink, and bar selection. Prices are in Philippine pesos.
                </p>
            </div>

            <nav aria-label="Menu categories" class="no-scrollbar -mx-5 mt-10 flex gap-2 overflow-x-auto px-5 sm:mx-0 sm:flex-wrap sm:px-0">
                <?php foreach ($fullMenu as [$category]): ?>
                    <a href="#<?= e(slugify($category)) ?>" data-cat class="pill"><?= e($category) ?></a>
                <?php endforeach; ?>
            </nav>

            <div class="mt-8 grid items-start gap-5 md:grid-cols-2">
                <?php foreach (array_slice($fullMenu, 0, 4) as [$category, $items]) renderCategory($category, $items); ?>
            </div>

            <details class="group mt-8">
                <summary class="mx-auto flex w-fit cursor-pointer list-none items-center justify-center gap-3 rounded-full border border-gold/40 bg-gold/10 px-7 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-gold transition duration-300 hover:-translate-y-0.5 hover:bg-gold hover:text-navy-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2 focus-visible:ring-offset-navy-950">
                    <span class="group-open:hidden">See the full menu</span>
                    <span class="hidden group-open:inline">Show less</span>
                    <svg class="h-4 w-4 transition-transform duration-300 group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </summary>
                <div class="mt-8 grid items-start gap-5 md:grid-cols-2">
                    <?php foreach (array_slice($fullMenu, 4) as [$category, $items]) renderCategory($category, $items); ?>
                </div>
            </details>
        </div>
    </section>

    <!-- Atmosphere -->
    <section id="vibe" class="mx-auto max-w-6xl scroll-mt-28 px-5 py-20 sm:px-8 sm:py-28">
        <div class="max-w-2xl">
            <p class="<?= $eyebrow ?>"><span class="h-px w-6 bg-gold/60"></span>The atmosphere</p>
            <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">Two moods, one address</h2>
            <p class="mt-4 text-base leading-relaxed text-slate-400">
                Guests love our warm, thoughtfully styled interior. Around 9:30 PM, the lights dim and the energy shifts, bringing handcrafted cocktails, welcoming bartenders, and curated music. The room is intimate, so we recommend reserving ahead for peak hours.
            </p>
        </div>

        <div class="mt-12 grid gap-6 md:grid-cols-2">
            <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-amber-300/[0.09] via-navy-950/80 to-navy-950 p-8 sm:p-10">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-gold">Daytime · from 11:00 AM</span>
                    <span class="h-2 w-2 rounded-full bg-amber-300/80"></span>
                </div>
                <h3 class="mt-5 font-serif text-3xl font-semibold text-white">Cozy, unhurried dining</h3>
                <p class="mt-3 text-sm leading-relaxed text-slate-400 sm:text-base">
                    Sunlit lunches and relaxed family dinners with attentive table service and hearty Filipino favorites.
                </p>
            </div>

            <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-indigo-500/[0.14] via-navy-950/80 to-navy-950 p-8 sm:p-10">
                <div class="flex items-center justify-between">
                    <span class="text-sm font-semibold text-gold">Evening · from about 9:30 PM</span>
                    <span class="h-2 w-2 rounded-full bg-indigo-400/80"></span>
                </div>
                <h3 class="mt-5 font-serif text-3xl font-semibold text-white">Craft bar &amp; late-night music</h3>
                <p class="mt-3 text-sm leading-relaxed text-slate-400 sm:text-base">
                    Signature cocktails, live DJ sets, and a vibrant late-night crowd in an intimate lounge setting.
                </p>
            </div>
        </div>
    </section>

    <!-- Reviews -->
    <section id="reviews" class="border-y border-white/[0.08] bg-navy-900/35">
        <div class="mx-auto max-w-6xl scroll-mt-28 px-5 py-20 sm:px-8 sm:py-28">
            <div class="flex flex-col justify-between gap-6 border-b border-white/10 pb-8 md:flex-row md:items-end">
                <div>
                    <p class="<?= $eyebrow ?>"><span class="h-px w-6 bg-gold/60"></span>Testimonials</p>
                    <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">What guests say</h2>
                </div>
                <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.03] px-5 py-3">
                    <span class="font-serif text-3xl font-bold text-white"><?= e($site['rating']) ?></span>
                    <div class="text-xs">
                        <div class="tracking-widest text-gold" aria-hidden="true">★★★★★</div>
                        <p class="text-slate-400">Based on <?= (int) $site['reviews'] ?> Google reviews</p>
                    </div>
                </div>
            </div>

            <div class="mt-10 grid gap-6 md:grid-cols-3">
                <?php foreach ($reviews as [$who, $text]): ?>
                    <figure class="flex flex-col justify-between rounded-3xl border border-white/10 bg-gradient-to-b from-white/[0.04] to-transparent p-7 sm:p-8">
                        <div>
                            <div class="flex items-center justify-between">
                                <div class="text-xs tracking-widest text-gold" role="img" aria-label="5 out of 5 stars">★★★★★</div>
                                <span class="font-serif text-4xl leading-none text-gold/25" aria-hidden="true">”</span>
                            </div>
                            <blockquote class="mt-4 font-serif text-xl leading-relaxed text-slate-100">“<?= e($text) ?>”</blockquote>
                        </div>
                        <figcaption class="mt-8 flex items-center gap-3 border-t border-white/[0.07] pt-4 text-xs text-slate-400">
                            <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gold/15 font-sans font-bold text-gold"><?= e(mb_substr($who, 0, 1)) ?></span>
                            <div>
                                <span class="font-semibold text-slate-200"><?= e($who) ?></span>
                                <span class="block text-[11px] text-slate-500">Google reviewer</span>
                            </div>
                        </figcaption>
                    </figure>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <!-- Visit & Reservations -->
    <section id="visit" class="scroll-mt-28 px-5 py-20 sm:px-8 sm:py-28">
        <div class="mx-auto grid max-w-6xl overflow-hidden rounded-3xl border border-white/15 bg-navy-900/60 shadow-2xl shadow-black/60 backdrop-blur-md md:grid-cols-2">
            <div class="border-b border-white/10 p-8 sm:p-11 md:border-b-0 md:border-r lg:p-14">
                <p class="<?= $eyebrow ?>"><span class="h-px w-6 bg-gold/60"></span>Visit us</p>
                <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-4xl">Find our table</h2>

                <dl class="mt-8 divide-y divide-white/10 text-sm">
                    <div class="py-4">
                        <dt class="text-xs font-semibold text-slate-500">Address</dt>
                        <dd class="mt-1.5 text-base text-white">
                            <?= e($site['address']) ?>
                            <span class="mt-0.5 block text-xs text-slate-400">Plus Code: <?= e($site['plus']) ?></span>
                        </dd>
                    </div>
                    <div class="py-4">
                        <dt class="text-xs font-semibold text-slate-500">Hours</dt>
                        <dd class="mt-1.5 text-base text-white">Opens <?= e($site['opens']) ?></dd>
                    </div>
                    <div class="pt-4">
                        <dt class="text-xs font-semibold text-slate-500">Phone</dt>
                        <dd class="mt-1.5">
                            <a class="text-base font-medium text-gold underline decoration-gold/40 underline-offset-4 transition hover:text-amber-300" href="tel:<?= e($site['tel']) ?>"><?= e($site['phone']) ?></a>
                        </dd>
                    </div>
                </dl>
            </div>

            <div class="relative flex flex-col justify-center bg-gradient-to-br from-gold/[0.08] via-navy-950/90 to-navy-950 p-8 sm:p-11 lg:p-14">
                <p class="text-sm font-semibold tracking-wide text-gold">Reservations &amp; takeout</p>
                <h3 class="mt-3 font-serif text-3xl font-bold text-white sm:text-4xl">Join us tonight</h3>
                <p class="mt-4 text-sm leading-relaxed text-slate-300 sm:text-base">
                    Whether you're stopping in for afternoon comfort food or late-night drinks with friends, give us a quick call and we'll have your table ready.
                </p>
                <div class="mt-7 flex flex-col gap-3 sm:flex-row">
                    <a href="tel:<?= e($site['tel']) ?>" class="<?= $btnGold ?>">Call <?= e($site['phone']) ?></a>
                    <a href="<?= e($site['maps']) ?>" target="_blank" rel="noopener noreferrer" class="<?= $btnGhost ?>">Get directions</a>
                </div>
                <div class="mt-7 overflow-hidden rounded-2xl border border-white/10 shadow-xl shadow-black/30">
                    <iframe src="<?= e($mapEmbed) ?>" title="<?= e($site['name']) ?> location map" class="h-56 w-full border-0 sm:h-64"
                            loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Footer -->
<footer class="border-t border-white/10 bg-navy-950/90 pb-24 lg:pb-0">
    <div class="mx-auto flex max-w-6xl flex-col items-center justify-between gap-4 px-5 py-10 text-center text-xs tracking-wider text-slate-500 sm:px-8 md:flex-row md:text-left">
        <div class="flex items-center gap-3">
            <span class="font-serif text-lg font-semibold tracking-normal text-white"><?= e($site['name']) ?></span>
            <span class="hidden text-white/20 md:inline">|</span>
            <span class="hidden md:inline"><?= e($site['address']) ?></span>
        </div>
        <p class="md:hidden"><?= e($site['address']) ?></p>
        <p>© <?= date('Y') ?> <?= e($site['name']) ?>. All rights reserved.</p>
    </div>
</footer>

<!-- Mobile action bar -->
<div class="fixed inset-x-3 bottom-3 z-40 flex gap-2 rounded-full border border-white/15 bg-navy-950/90 p-1.5 shadow-2xl shadow-black/70 backdrop-blur-xl lg:hidden">
    <a href="tel:<?= e($site['tel']) ?>" class="flex-1 rounded-full bg-gold py-3 text-center text-xs font-bold uppercase tracking-wider text-navy-950">Call to reserve</a>
    <a href="<?= e($site['maps']) ?>" target="_blank" rel="noopener noreferrer" class="flex-1 rounded-full border border-white/15 py-3 text-center text-xs font-semibold uppercase tracking-wider text-white">Directions</a>
</div>

<?php require __DIR__ . '/frontend/Login/LogInModal.php'; ?>
<script>
(function () {
    var btn = document.getElementById('menu-toggle'), menu = document.getElementById('mobile-menu');
    if (btn && menu) {
        var set = function (open) {
            menu.classList.toggle('hidden', !open);
            btn.setAttribute('aria-expanded', String(open));
            btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        };
        btn.addEventListener('click', function () { set(menu.classList.contains('hidden')); });
        menu.addEventListener('click', function (e) { if (e.target.closest('a, button')) set(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
    }

    // Category pills: open the collapsed menu first, then scroll to the section
    document.querySelectorAll('[data-cat]').forEach(function (a) {
        a.addEventListener('click', function (ev) {
            var target = document.querySelector(a.getAttribute('href'));
            if (!target) return;
            var details = target.closest('details');
            if (details && !details.open) details.open = true;
            ev.preventDefault();
            target.scrollIntoView({ behavior: 'smooth', block: 'start' });
        });
    });
})();
</script>
</body>
</html>