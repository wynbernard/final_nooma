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
    $slug = slugify($name);
    foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
        $path = "frontend/public/images/{$slug}.{$ext}";
        if (is_file(__DIR__ . '/' . str_replace('/', DIRECTORY_SEPARATOR, $path))) {
            return $path;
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
    <section class="grain relative overflow-hidden border-b border-white/[0.06]">
        <img src="frontend/public/assets/chill-vibe.jpg" alt="" aria-hidden="true" class="pointer-events-none absolute inset-0 hidden h-full w-full object-cover object-center lg:block">
        <div class="pointer-events-none absolute inset-0 hidden lg:block" style="background-image: linear-gradient(rgba(5,11,26,0.62), rgba(5,11,26,0.55));"></div>
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(50%_50%_at_85%_15%,rgba(232,176,74,0.12),transparent),radial-gradient(45%_45%_at_5%_95%,rgba(30,58,138,0.18),transparent)]"></div>
        <div aria-hidden="true" class="pointer-events-none absolute inset-0 lg:hidden" style="background-image: linear-gradient(rgba(5,11,26,0.62), rgba(5,11,26,0.78) 65%), url('frontend/public/assets/chill-vibe.jpg'); background-size: 100% 100%, 100% auto; background-position: center, center 6rem; background-repeat: no-repeat;"></div>

        <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-5 pb-20 pt-28 sm:px-8 sm:pb-28 sm:pt-36 lg:grid-cols-[1.15fr_0.85fr] lg:gap-16 lg:pt-44">
            <div class="text-center lg:text-left">
                <p class="rise rise-1 inline-flex items-center gap-2.5 rounded-full border border-gold/30 bg-gold/10 px-4 py-1.5 text-xs font-semibold text-gold">
                    <span class="relative flex h-2 w-2">
                        <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-gold opacity-70"></span>
                        <span class="relative inline-flex h-2 w-2 rounded-full bg-gold"></span>
                    </span>
                    Open daily from 11 AM · Lacson St, Bacolod
                </p>

                <h1 class="rise rise-2 mt-7 flex flex-col items-center gap-5 sm:flex-row sm:gap-6 lg:items-center">
                    <span class="relative shrink-0">
                        <span class="absolute -inset-2 rounded-full bg-gradient-to-tr from-gold/50 via-gold/10 to-transparent blur-md" aria-hidden="true"></span>
                        <img src="frontend/public/assets/image.png" alt="" aria-hidden="true" class="relative h-24 w-24 rounded-full border border-gold/40 bg-navy-900 object-cover p-1 shadow-2xl sm:h-28 sm:w-28">
                    </span>
                    <span class="flex flex-col items-center sm:items-start">
                        <span class="sr-only"><?= e($site['name']) ?></span>
                        <span aria-hidden="true" class="font-serif text-6xl font-bold leading-none tracking-[0.14em] text-white drop-shadow-[0_2px_24px_rgba(232,176,74,0.35)] sm:text-7xl lg:text-8xl">NOOMA</span>
                        <span aria-hidden="true" class="mt-2 flex items-center gap-3">
                            <span class="h-px w-8 bg-gold/70"></span>
                            <span class="rounded-full bg-white px-5 py-1 font-serif text-2xl font-semibold italic text-[#0b2a6f] shadow-lg shadow-black/30 sm:text-3xl">Kitchen + Bar</span>
                        </span>
                    </span>
                </h1>
                <p class="rise rise-3 mt-6 font-serif text-2xl italic text-slate-100 sm:text-3xl">Filipino comfort, poured after dark.</p>

                <p class="rise rise-3 mx-auto mt-6 max-w-xl text-base leading-relaxed text-slate-300 sm:text-lg lg:mx-0">
                    Beef pares and crispy shrimp for lunch. Amaretto sours and late-night DJ sets once the lights go down.
                </p>

                <div class="rise rise-4 mt-9 flex flex-col items-center gap-3.5 sm:flex-row sm:justify-center lg:justify-start">
                    <a href="tel:<?= e($site['tel']) ?>" class="<?= $btnGold ?>">Reserve a table</a>
                    <a href="#full-menu" class="<?= $btnGhost ?>">Browse the menu</a>
                </div>

                <div class="rise rise-4 mt-8 flex items-center justify-center gap-4 lg:justify-start">
                    <p class="text-center text-xs leading-snug text-slate-400 lg:text-left">
                        <span class="text-gold" aria-hidden="true">★★★★★</span>
                        <span class="font-semibold text-white"><?= e($site['rating']) ?></span> on Google<br>
                        from <?= (int) $site['reviews'] ?> guest reviews
                    </p>
                </div>
            </div>

            <aside aria-label="At a glance" class="rise rise-4 relative rounded-3xl border border-white/15 bg-navy-950/75 p-7 shadow-2xl shadow-black/50 backdrop-blur-xl sm:p-9">
                <div class="flex items-center justify-between border-b border-white/10 pb-6">
                    <div>
                        <p class="text-sm font-semibold tracking-wide text-gold">Guest rating</p>
                        <p class="mt-1 text-xs text-slate-400">From Google reviews</p>
                    </div>
                    <div class="flex items-baseline gap-2.5 text-right">
                        <span class="font-serif text-5xl font-bold tracking-tight text-white"><?= e($site['rating']) ?></span>
                        <div>
                            <div class="text-xs tracking-widest text-gold" aria-hidden="true">★★★★★</div>
                            <p class="mt-0.5 text-[11px] text-slate-400"><?= (int) $site['reviews'] ?> reviews</p>
                        </div>
                    </div>
                </div>

                <dl class="mt-2 divide-y divide-white/[0.07] text-sm">
                    <div class="flex items-center justify-between gap-4 py-4">
                        <dt class="text-slate-500">Average spend</dt>
                        <dd class="font-medium text-white"><?= e($site['price']) ?> <span class="text-slate-400">/ guest</span></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-4">
                        <dt class="text-slate-500">Dining options</dt>
                        <dd class="font-medium text-white">Dine-in · Takeout</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-4">
                        <dt class="text-slate-500">Hours</dt>
                        <dd class="font-medium text-white">Opens <?= e($site['opens']) ?></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 pt-4">
                        <dt class="text-slate-500">Neighborhood</dt>
                        <dd class="font-medium text-white">Lacson St, Bacolod</dd>
                    </div>
                </dl>
            </aside>
        </div>
    </section>

    <!-- Menu Highlights -->
    <section id="menu" class="mx-auto max-w-6xl scroll-mt-28 px-5 py-20 sm:px-8 sm:py-28">
        <div class="flex flex-col justify-between gap-4 md:flex-row md:items-end">
            <div>
                <p class="<?= $eyebrow ?>"><span class="h-px w-6 bg-gold/60"></span>Curated selection</p>
                <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">Menu highlights</h2>
            </div>
            <p class="max-w-md text-sm leading-relaxed text-slate-400 sm:text-base">
                A focused repertoire of house classics and evening pours. Ask our servers about tonight’s off-menu specials.
            </p>
        </div>

        <div class="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($menu as $i => [$name, $desc, $tag]):
                $img = menuImage($name);
                $price = menuPrice($fullMenu, $name);
                $featured = $i === 0; ?>
                <article class="group flex flex-col overflow-hidden rounded-3xl border border-white/10 bg-white/[0.025] transition duration-500 hover:border-gold/40 hover:shadow-2xl hover:shadow-black/50 <?= $featured ? 'sm:col-span-2' : '' ?>">
                    <div class="relative overflow-hidden bg-gradient-to-br from-navy-900 via-navy-950 to-black <?= $featured ? 'aspect-[16/9]' : 'aspect-[4/3]' ?>">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="<?= e($name) ?>" width="800" height="600" loading="lazy"
                                 class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-105">
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-navy-950/80 via-transparent to-transparent"></div>
                        <?php else: ?>
                            <div class="relative flex h-full w-full items-center justify-center">
                                <div class="absolute inset-4 rounded-2xl border border-white/[0.06]"></div>
                                <span class="font-serif text-7xl italic text-gold/70"><?= e(mb_substr($name, 0, 1)) ?></span>
                            </div>
                        <?php endif; ?>

                        <span class="absolute left-4 top-4 rounded-full border border-white/15 bg-navy-950/85 px-3.5 py-1 text-[11px] font-semibold text-gold backdrop-blur-md"><?= e($tag) ?></span>
                        <?php if ($price): ?>
                            <span class="absolute bottom-4 right-4 rounded-full bg-gold px-4 py-1.5 text-sm font-bold text-navy-950 shadow-lg"><?= e($price) ?></span>
                        <?php endif; ?>
                    </div>

                    <div class="p-6 sm:p-7">
                        <h3 class="font-serif font-semibold text-white transition group-hover:text-gold <?= $featured ? 'text-3xl' : 'text-2xl' ?>"><?= e($name) ?></h3>
                        <p class="mt-2.5 text-sm leading-relaxed text-slate-400"><?= e($desc) ?></p>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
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