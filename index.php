<?php
declare(strict_types=1);

require_once __DIR__ . '/backend/database/session.php';

// ---- Edit your content here ----
$site = [
    'name'    => 'NOOMA Kitchen+Bar',
    'phone'   => '0917 801 2949',
    'tel'     => '+639178012949',
    'address' => 'Lacson St, Bacolod, 6100 Negros Occidental',
    'plus'    => 'MXJ4+X6C',
    'opens'   => '11:00 AM Daily',
    'price'   => '₱500–1,000',
    'rating'  => '4.4',
    'reviews' => 50,
    'maps'    => 'https://www.google.com/maps/search/?api=1&query=NOOMA+Kitchen+Bar+Lacson+St+Bacolod',
];

// [name, description, tag]
$menu = [
    ['Beef Pares',    'Slow-braised savory beef paired with aromatic garlic rice and rich broth—a reviewer-approved must-try.', 'Must-try'],
    ['Crispy Shrimp', 'Golden, delicate crunch tossed in house signature seasoning. Highlighted on our kitchen menu.',             'Highlight'],
    ['Tuna Kinilaw',  'Fresh catch cured in bright citrus, ginger, and local chilies. Frequently mentioned by guests.',         'Guest favorite'],
    ['Kare-Kare',     'Velvety roasted peanut stew crafted in the classic Filipino tradition, served with house bagoong.',     'Guest favorite'],
    ['Salad',         'Crisp seasonal greens dressed in a light, refreshing house vinaigrette.',                                'Highlight'],
    ['Cocktails',     'Handcrafted evening pours—our balanced Amaretto Sour remains a perennial guest pick.',                  'Guest favorite'],
];

// [category, [[item, description, price], ...]]
$fullMenu = [
    ['Soups & Salads', [
        ['Nooma Salad', 'Mesclun greens, apple, candied nuts, balsamic dressing', '₱280'],
        ['Classic Caesar Salad', 'Romaine, parmesan, croutons, Caesar dressing', '₱280'],
        ['Pumpkin Soup', 'Cream of pumpkin, ginger, lemongrass', '₱180'],
        ['Shrimp Bisque Soup', 'Classic shrimp bisque', '₱180'],
    ]],
    ['Appetizers', [
        ['Tuna Kinilaw', 'Tuna, leche de tigre, chili, ginger, calamansi', '₱320'],
        ['Gambas al Ajillo', 'Shrimps, garlic, chili, olive oil', '₱490'],
        ['Pritong Isda', 'Nipis, Pinakurat aioli', '₱200'],
        ['Chicken Chicharon', 'Chicken skin', '₱200'],
        ['Sisig Pockets', 'Pork head, liver aioli', '₱280'],
        ['Dinakdakan', 'Pork belly, binakurat, kalamansi, mayonnaise', '₱380'],
        ['Crispy Pork Dumplings', 'Crispy pork and shrimp', '₱280'],
        ['Adobo Croquettes', 'Adobo pork, béchamel', '₱240'],
        ['Crab Croquettes', 'Blue crab croquettes, bisque', '₱320'],
        ['Crispy Shrimp', 'Shrimp, sinamak gastrique, lumpia wrapper', '₱290'],
        ['Salpicao', 'Beef tenderloin, garlic, chili', '₱550'],
    ]],
    ['Sud-an Karne · From the Land', [
        ['Bagnet Kare-Kare', 'Crispy pork belly, peanut sauce, vegetables', '₱395'],
        ['Bagnet Pinakbet', 'Classic pinakbet, lechon kawali', '₱395'],
        ['Humbakakun', 'Butakahan-style pork humba; egg', '₱380'],
        ['KFC (Kakabaki Chicken Fritto)', 'Twiced cooked chicken, potatoes, gravy', '₱330'],
        ['Lambkareta', 'Lambshank, kaldereta olives, carrot, potato', '₱950'],
        ['Beef Pares', 'USDA beef belly, star anise, sous vide egg, grilled bok choy', '₱395'],
        ['Pata Karahay', 'Slow-cooked and fried boneless crispy pata', '₱850'],
        ['Kansi Corned Beef', 'Homemade corned beef, batuan, langka; good for 2–3 pax', '₱990'],
        ['Lechon Baka', 'Marinated US ribeye, steak fried rice, eggplant puree', '₱1,500'],
        ['Ribeye', 'Approx. 500g USDA ribeye, chimichurri, grilled vegetables', '₱2,800'],
    ]],
    ['Sud-an Dagat · From the Sea', [
        ['Pan Seared Pompano', 'Pompano, leek butter sauce', '₱520'],
        ['Salmon', 'Pan-seared salmon, potato confit, balsamic vinegar', '₱545'],
        ['Seafood Kare-Kare', 'Scallops, shrimp, squid, kare-kare sauce', '₱340'],
        ['Salmon Sinigang Risotto', 'Salmon, risotto, batuan', '₱650'],
        ['Sinigang Isda', 'Grilled marinated blue marlin', '₱450'],
    ]],
    ['Merienda', [
        ['Chicken Inasal Tacos', 'Tortilla, Inasal, pickles, atsute aioli', '₱290'],
        ['Sinuglaw Tostada', 'Tostadas, kinilaw, grilled pork', '₱320'],
        ['Choriburger', 'Bilbao chorizo patty, sour dough pandesal, homemade fries', '₱280'],
        ['Pancit Habhab', 'Pancit canton, lechon kawali, fried egg', '₱280'],
        ['Nooma Palabok', 'Black ink pasta, shrimp sauce, egg', '₱340'],
    ]],
    ['Postre · Desserts', [
        ['Turon at Ube', 'Banana, ube, langka', '₱280'],
        ['Torrija', 'Soaked brioche, candied peanuts, vanilla', '₱250'],
        ['Maruya', 'Banana fritters, vanilla ice cream, caramel', '₱180'],
        ['Chocolate Ganache', 'Dark chocolate, mango puree, Marie', '₱250'],
    ]],
    ['Sides', [
        ['Plain Rice', '', '₱60'],
        ['Garlic Rice', '', '₱65'],
        ['Fried Potatoes', '', '₱100'],
        ['Bread', '', '₱50'],
    ]],
    ['Beverages', [
        ['Bottled Water', '', '₱50'],
        ['Soda', 'Coke, Coke Zero, Royal, Sprite, Root Beer', '₱95'],
        ['Coolers', 'Cucumber Mint, Fresh Lemonade, Dragonfruit (seasonal), Lemongrass', '₱160'],
        ['Fresh Calamansi / Root Beer Float', '', '₱160'],
        ['Fruit Shake', 'Mango, melon, watermelon', '₱160'],
        ['Mocktails', 'Tropical Fruity, Pom Almond Fizz, Triple Peach Fizz', '₱220'],
    ]],
    ['Signature Cocktails', [
        ['Popcorn Sour', 'Jameson Irish whiskey, caramel popcorn syrup, citrus, foam, candied popcorn', '₱300'],
        ['Peachy Pepperita', 'Olmeca reposado, Cointreau, peach syrup, citrus, sweet bell pepper, pink salt, dehydrated orange', '₱300'],
        ['Salted Guava Spritz', 'Beefeater gin, aperol, pink guava juice, pinch of salt, citrus, tonic water, green peel, mint sprig', '₱300'],
        ['Passion Fruit Pillar', 'Vodka, passion fruit syrup, butterfly pea tea, mint leaves', '₱300'],
        ['Sunset Petals', 'Vodka, strawberry syrup, flamed orange syrup, rose syrup, soda water', '₱300'],
        ['Lychee Martini', 'Vodka, lychee syrup, lemon syrup, soda water', '₱300'],
        ['Frozen Strawberry Margarita', 'Olmeca, sticky strawberry syrup, triple sec, strawberry fruit', '₱350'],
    ]],
    ['Coffee', [
        ['Espresso', '', '₱115 hot'],
        ['Americano', '', '₱125 hot · ₱180 iced'],
        ['Cafe Latte', '', '₱165 hot · ₱180 iced'],
        ['Cappuccino', '', '₱165 hot · ₱225 iced'],
        ['Irish Cream Latte', '', '₱180 hot · ₱225 iced'],
        ['Macadamia Latte', '', '₱180 hot · ₱225 iced'],
        ['Vanilla Latte', '', '₱180 hot · ₱225 iced'],
        ['Spanish Latte', '', '₱180 hot · ₱225 iced'],
    ]],
    ['Non-Coffee', [
        ['Hot Choco', '', '₱180'],
        ['Tea', 'Chamomile, Green Tea with Jasmine, Earl Gray, Lemon & Ginger, English Breakfast, Peppermint', '₱95'],
    ]],
    ['Classic Cocktails', [
        ['Gin Basil Smash', 'Gin, citrus, syrup, basil, sprite', '₱300'],
        ['Paloma', 'Tequila reposado, grapefruit, agave, citrus, sparkling water', '₱300'],
        ['Whiskey Sour', 'Bourbon, syrup, citrus, bitters, dehydrated lemon', '₱300'],
        ['Jungle Bird', 'Dark rum, campari, syrup, citrus, pineapple juice, dehydrated pineapple', '₱300'],
        ['Cold Rush', 'Blended scotch, honey, citrus, lemon twist', '₱300'],
        ['Amaretto Sour', 'Amaretto diSaronno, citrus, bitters, foam, dehydrated lemon', '₱300'],
        ['Old Fashioned', 'Bourbon, sugar, syrup, bitters, orange twist', '₱300'],
        ['Negroni', 'Gin, campari, sweet vermouth, orange twist', '₱350'],
        ['Whiskey Highball', 'Blended scotch, soda water, lemon twist', '₱250'],
        ['GN’T', 'Gin, tonic water, garnish', '₱250'],
    ]],
    ['Tequila', [
        ['1800 Anejo', '', '₱7,800 bottle'],
        ['1800 Cristalino', '', '₱8,200 bottle'],
        ['1800 Reposado', '', '₱260 shot · ₱5,300 bottle'],
        ['1800 Silver', '', '₱230 shot · ₱4,800 bottle'],
        ['Casa Noble Crystal', '', '₱7,800 bottle'],
        ['Casadores Reposado', '', '₱3,500 bottle'],
        ['Clase Azul', '', '₱24,800 bottle'],
        ['Don Julio Reposado', '', '₱8,500 bottle'],
        ['Jose Cuervo Gold 700ml', '', '₱150 shot · ₱2,400 bottle'],
        ['Jose Cuervo Tradicional 700ml', '', '₱180 shot · ₱3,500 bottle'],
        ['Olmeca', '', '₱2,000 bottle'],
        ['Patron Reposado', '', '₱8,800 bottle'],
        ['Patron Silver', '', '₱330 shot · ₱7,700 bottle'],
        ['Patron El Alto', '', '₱24,500 bottle'],
        ['Patron El Cielo', '', '₱19,800 bottle'],
    ]],
    ['Whiskey / Scotch', [
        ['Balvenie 12', '', '₱10,800 bottle'],
        ['Bruichladdich', '', '₱11,500 bottle'],
        ['Bulleit Bourbon 1L', '', '₱4,500 bottle'],
        ['Caol Ila 12', '', '₱10,500 bottle'],
        ['Chivas 18', '', '₱7,000 bottle'],
        ['Glenfiddich 12 700ml', '', '₱390 shot · ₱6,500 bottle'],
        ['Glenfiddich 15 700ml', '', '₱9,500 bottle'],
        ['Glenlivet Founders 700ml', '', '₱5,800 bottle'],
        ['Jack Daniel Tennessee 1L', '', '₱160 shot · ₱3,500 bottle'],
        ['Jameson 1L', '', '₱2,400 bottle'],
        ['J.W. Black 1L', '', '₱180 shot · ₱2,800 bottle'],
        ['J.W. Black 700ml', '', '₱2,400 bottle'],
        ['J.W. Double Black 1L', '', '₱270 shot · ₱4,200 bottle'],
        ['J.W. Gold Label 1L', '', '₱350 shot · ₱6,800 bottle'],
        ['Macallan 12 Double Cask 700ml', '', '₱12,500 bottle'],
        ['Macallan 12 Sherry Oak 700ml', '', '₱14,500 bottle'],
        ['Monkey Shoulder 700ml', '', '₱4,800 bottle'],
        ['Dewars 12', '', '₱1,400 bottle'],
        ['Royale Salute', '', '₱14,500 bottle'],
        ['Dewars White Label', '', '₱2,400 bottle'],
        ['Singleton 12 700ml', '', '₱330 shot · ₱4,200 bottle'],
        ['Singleton 15 700ml', '', '₱8,000 bottle'],
        ['Tenjaku Pure Malt', '', '₱5,700 bottle'],
        ['Tenjaku Whiskey', '', '₱3,700 bottle'],
    ]],
    ['Vodka', [
        ['Absolut Kurant 700ml', '', '₱2,500 bottle'],
        ['Absolut Blue 1L', '', '₱130 shot · ₱3,200 bottle'],
        ['Belvedere 700ml', '', '₱5,400 bottle'],
        ['Ciroc 750ml', '', '₱6,800 bottle'],
        ['Grey Goose 750ml', '', '₱290 shot · ₱5,800 bottle'],
    ]],
    ['Beer', [
        ['Desperados', '', '₱130'],
        ['Corona', '', '₱200'],
        ['Heineken', '', '₱130'],
        ['Heineken Silver', '', '₱130'],
        ['SMB Light', '', '₱110'],
        ['SMB Pale Pilsen', '', '₱110'],
        ['Stella', '', '₱250'],
        ['Super Dry', '', '₱200'],
        ['All Malt', '', '₱200'],
        ['Cerveza Blanca', '', '₱200'],
        ['Cerveza Negra', '', '₱200'],
    ]],
    ['Soda / Tonic Water', [
        ['Soda Water', '', '₱120'],
        ['Tonic Water', '', '₱120'],
    ]],
    ['Gin', [
        ['Bombay Sapphire', '', '₱200 shot · ₱2,700 bottle'],
        ['Tanqueray London Dry', '', '₱180 shot · ₱2,400 bottle'],
        ['Hendrick’s', '', '₱5,500 bottle'],
    ]],
    ['Rhum', [
        ['Bacardi Gold', '', '₱1,480 bottle'],
        ['Bacardi Superior', '', '₱1,480 bottle'],
    ]],
    ['Wine List', [
        ['Conqueror Merlot', 'Red wine', '₱340 glass · ₱1,100 bottle'],
        ['Cote Mas Syrah Grenache', 'Red wine', '₱380 glass · ₱1,400 bottle'],
        ['El Bicho Syra Grenache', 'Red wine', '₱2,950 bottle'],
        ['Finca Malbec Merlot', 'Red wine', '₱2,100 bottle'],
        ['Saldo Zinfandel', 'Red wine', '₱6,750 bottle'],
        ['Mondain', 'Red wine', '₱450 glass · ₱1,750 bottle'],
        ['Bread and Butter', 'Red wine', '₱3,500 bottle'],
        ['Conquesta Chardonnay', 'White wine', '₱1,100 bottle'],
        ['Cote Mas Sauvignon Blanc', 'White wine', '₱1,400 bottle'],
        ['Marius', 'White wine', '₱1,100 bottle'],
        ['Belinno Prosecco', 'Sparkling', '₱1,800 bottle'],
    ]],
];

$reviews = [
    ['KT A',       'The Beef Pares is a must-try!'],
    ['Kuhh',       'Crispy Shrimp & Amaretto Sour was delicious.'],
    ['Ela Melits', 'The interior space is nice and aesthetically pleasing.'],
];

function e(string $v): string { return htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

function menuImage(string $name): ?string
{
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower($name)), '-');
    foreach (['webp', 'jpg', 'jpeg', 'png'] as $ext) {
        $path = "frontend/public/images/{$slug}.{$ext}";
        if (is_file(__DIR__ . '/' . str_replace('/', DIRECTORY_SEPARATOR, $path))) {
            return $path;
        }
    }
    return null;
}

$btnGold  = 'inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-full bg-gold px-8 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-navy-950 shadow-lg shadow-gold/15 transition duration-300 hover:-translate-y-0.5 hover:bg-amber-300';
$btnGhost = 'inline-flex w-full sm:w-auto items-center justify-center gap-2 rounded-full border border-white/20 bg-white/[0.02] px-8 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-white backdrop-blur-sm transition duration-300 hover:-translate-y-0.5 hover:border-gold/70 hover:text-gold';
$eyebrow  = 'inline-flex items-center gap-3 text-[11px] font-semibold uppercase tracking-[0.28em] text-gold';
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
</head>
<body class="overflow-x-hidden bg-navy-950 font-sans text-slate-300 antialiased selection:bg-gold/30 selection:text-white">

<!-- Subtle Top Ambient Glow -->
<div class="pointer-events-none fixed inset-x-0 top-0 z-0 h-[520px] bg-[radial-gradient(55%_60%_at_50%_-10%,rgba(232,176,74,0.10),transparent)]"></div>

<!-- Navigation -->
<header class="fixed inset-x-0 top-4 z-40 px-4 sm:top-6">
    <div class="mx-auto flex max-w-4xl items-center justify-between gap-2 rounded-full border border-white/10 bg-navy-950/80 px-3 py-2 shadow-2xl shadow-black/60 backdrop-blur-xl sm:gap-4">
        <a href="#top" aria-label="<?= e($site['name']) ?>" class="flex h-10 w-24 shrink-0 items-center justify-center overflow-hidden rounded-full px-2 transition opacity-95 hover:opacity-100 sm:w-32">
            <img src="frontend/public/assets/image.png" alt="<?= e($site['name']) ?>" class="h-full w-full object-contain">
        </a>

        <nav aria-label="Main" class="hidden items-center gap-8 text-xs font-medium uppercase tracking-[0.2em] text-slate-300 lg:flex">
            <a href="#menu" class="py-1 transition hover:text-gold">Menu</a>
            <a href="#full-menu" class="py-1 transition hover:text-gold">Full Menu</a>
            <a href="#vibe" class="py-1 transition hover:text-gold">Atmosphere</a>
            <a href="#reviews" class="py-1 transition hover:text-gold">Reviews</a>
            <a href="#visit" class="py-1 transition hover:text-gold">Visit</a>
             <button type="button" data-open-login class="rounded-2xl px-4 py-3 text-left font-medium text-gold hover:bg-white/10">Log in</button>
        </nav>

        <div class="flex items-center gap-2">
            <a href="tel:<?= e($site['tel']) ?>" class="whitespace-nowrap rounded-full border border-gold/40 bg-gold/10 px-2 py-2 text-xs font-semibold uppercase tracking-[0.15em] text-gold transition duration-300 hover:bg-gold hover:text-navy-950 sm:px-5">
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

    <!-- Mobile Dropdown -->
    <div id="mobile-menu" class="mx-auto mt-2.5 hidden max-w-4xl rounded-3xl border border-white/10 bg-navy-900/95 p-4 shadow-2xl shadow-black/70 backdrop-blur-xl lg:hidden">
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
    <!-- Hero Section -->
    <section class="relative overflow-hidden border-b border-white/[0.06]">
        <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(50%_50%_at_85%_15%,rgba(232,176,74,0.12),transparent),radial-gradient(45%_45%_at_5%_95%,rgba(30,58,138,0.18),transparent)]"></div>

        <div class="relative mx-auto grid max-w-6xl items-center gap-12 px-5 pb-20 pt-28 sm:px-8 sm:pb-28 sm:pt-36 lg:grid-cols-[1.15fr_0.85fr] lg:gap-16 lg:pt-44">
            <div class="text-center lg:text-left">
                <p class="<?= $eyebrow ?> justify-center lg:justify-start">
                    <span class="h-px w-6 bg-gold/60"></span>
                    Kitchen &amp; Cocktail Bar · Bacolod
                </p>

                <!-- Framed Brand Crest + Editorial Title -->
                <div class="mt-7 flex flex-col items-center gap-6 sm:flex-row lg:items-center">
                    <div class="relative shrink-0">
                        <div class="absolute -inset-1.5 rounded-full bg-gradient-to-tr from-gold/40 via-gold/10 to-transparent blur-sm"></div>
                        <img
                            src="frontend/public/assets/image.png"
                            alt="<?= e($site['name']) ?> Emblem"
                            class="relative h-28 w-28 rounded-full border border-gold/30 bg-navy-900 object-cover p-1 shadow-2xl sm:h-32 sm:w-32"
                        />
                    </div>
                    <div>
                        <h1 class="font-serif text-4xl font-bold tracking-tight text-white sm:text-5xl lg:text-[3.35rem] lg:leading-[1.08]">
                            NOOMA<br>
                            <span class="font-normal italic text-gold">Kitchen + Bar</span>
                        </h1>
                    </div>
                </div>

                <p class="mx-auto mt-7 max-w-xl text-base leading-relaxed text-slate-400 sm:text-lg lg:mx-0">
                    Honest Filipino comfort food crafted with care, an intimate dining room by day, and a spirited cocktail lounge once evening settles over Lacson Street.
                </p>

                <div class="mt-9 flex flex-col items-center gap-3.5 sm:flex-row sm:justify-center lg:justify-start">
                    <a href="tel:<?= e($site['tel']) ?>" class="<?= $btnGold ?>">
                        <span>Reserve a Table</span>
                    </a>
                    <a href="<?= e($site['maps']) ?>" target="_blank" rel="noopener noreferrer" class="<?= $btnGhost ?>">
                        <span>Get Directions</span>
                    </a>
                </div>
            </div>

            <!-- At a Glance Concierge Card -->
            <aside aria-label="At a glance" class="relative rounded-3xl border border-white/10 bg-gradient-to-b from-white/[0.06] to-white/[0.02] p-7 shadow-2xl shadow-black/50 backdrop-blur-md sm:p-9">
                <div class="flex items-center justify-between border-b border-white/10 pb-6">
                    <div>
                        <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-gold">Guest Rating</p>
                        <p class="mt-1 text-xs text-slate-400">Verified Google Reviews</p>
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
                        <dt class="text-xs uppercase tracking-[0.18em] text-slate-500">Average Spend</dt>
                        <dd class="font-medium text-white"><?= e($site['price']) ?> <span class="text-slate-400">/ guest</span></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-4">
                        <dt class="text-xs uppercase tracking-[0.18em] text-slate-500">Dining Options</dt>
                        <dd class="font-medium text-white">Dine-in · Takeout</dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 py-4">
                        <dt class="text-xs uppercase tracking-[0.18em] text-slate-500">Hours</dt>
                        <dd class="font-medium text-white">Opens <?= e($site['opens']) ?></dd>
                    </div>
                    <div class="flex items-center justify-between gap-4 pt-4">
                        <dt class="text-xs uppercase tracking-[0.18em] text-slate-500">Neighborhood</dt>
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
                <p class="<?= $eyebrow ?>">
                    <span class="h-px w-6 bg-gold/60"></span>
                    Curated Selection
                </p>
                <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">Menu Highlights</h2>
            </div>
            <p class="max-w-md text-sm leading-relaxed text-slate-400 sm:text-base">
                A focused repertoire of house classics and evening pours. Ask our servers about tonight’s off-menu specials.
            </p>
        </div>

        <div class="mt-12 grid gap-7 sm:grid-cols-2 lg:grid-cols-3">
            <?php foreach ($menu as [$name, $desc, $tag]): $img = menuImage($name); ?>
                <article class="group flex flex-col overflow-hidden rounded-3xl border border-white/10 bg-white/[0.025] transition duration-500 hover:-translate-y-1.5 hover:border-gold/40 hover:bg-white/[0.04] hover:shadow-2xl hover:shadow-black/50">
                    <div class="relative aspect-[4/3] overflow-hidden bg-gradient-to-br from-navy-900 via-navy-950 to-black">
                        <?php if ($img): ?>
                            <img src="<?= e($img) ?>" alt="<?= e($name) ?>" width="800" height="600" loading="lazy"
                                 class="h-full w-full object-cover transition duration-700 ease-out group-hover:scale-105">
                            <div class="pointer-events-none absolute inset-0 bg-gradient-to-t from-navy-950/70 via-transparent to-transparent"></div>
                        <?php else: ?>
                            <!-- Editorial Monogram Frame for Upcoming Photos -->
                            <div class="relative flex h-full w-full flex-col items-center justify-center p-6 text-center">
                                <div class="absolute inset-4 rounded-2xl border border-white/[0.06]"></div>
                                <div class="flex h-16 w-16 items-center justify-center rounded-full border border-gold/30 bg-gold/[0.06]">
                                    <span class="font-serif text-3xl italic text-gold"><?= e(mb_substr($name, 0, 1)) ?></span>
                                </div>
                                <span class="mt-3 text-[10px] font-medium uppercase tracking-[0.28em] text-slate-500">Kitchen Preview</span>
                            </div>
                        <?php endif; ?>

                        <span class="absolute left-4 top-4 rounded-full border border-white/15 bg-navy-950/85 px-3.5 py-1 text-[10px] font-semibold uppercase tracking-[0.18em] text-gold backdrop-blur-md">
                            <?= e($tag) ?>
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col justify-between p-6 sm:p-7">
                        <div>
                            <div class="flex items-center justify-between gap-2">
                                <h3 class="font-serif text-2xl font-semibold text-white transition group-hover:text-gold"><?= e($name) ?></h3>
                            </div>
                            <p class="mt-2.5 text-sm leading-relaxed text-slate-400"><?= e($desc) ?></p>
                        </div>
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
                    <p class="<?= $eyebrow ?>">
                        <span class="h-px w-6 bg-gold/60"></span>
                        Food &amp; Drinks
                    </p>
                    <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">Browse Our Menu</h2>
                </div>
                <p class="max-w-md text-sm leading-relaxed text-slate-400 sm:text-base">
                    Explore a selection of kitchen favorites. Open the full menu for all dishes, drinks, and bar selections. Prices are in Philippine pesos.
                </p>
            </div>

            <div class="mt-12 grid items-start gap-5 md:grid-cols-2">
                <?php foreach (array_slice($fullMenu, 0, 4) as [$category, $items]): ?>
                    <section class="rounded-3xl border border-white/10 bg-white/[0.025] p-6 sm:p-7">
                        <h3 class="border-b border-white/10 pb-4 font-serif text-2xl font-semibold text-gold"><?= e($category) ?></h3>
                        <ul class="divide-y divide-white/[0.07]">
                            <?php foreach ($items as [$name, $description, $price]): ?>
                                <li class="flex items-start justify-between gap-4 py-4 last:pb-0">
                                    <div class="min-w-0">
                                        <p class="font-medium text-white"><?= e($name) ?></p>
                                        <?php if ($description !== ''): ?>
                                            <p class="mt-1 text-xs leading-relaxed text-slate-400"><?= e($description) ?></p>
                                        <?php endif; ?>
                                    </div>
                                    <span class="shrink-0 text-right text-sm font-medium text-gold"><?= e($price) ?></span>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </section>
                <?php endforeach; ?>

            </div>

            <details class="group mt-8">
                <summary class="mx-auto flex w-fit cursor-pointer list-none items-center justify-center gap-3 rounded-full border border-gold/40 bg-gold/10 px-7 py-3.5 text-xs font-semibold uppercase tracking-[0.18em] text-gold transition duration-300 hover:-translate-y-0.5 hover:bg-gold hover:text-navy-950 focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-gold focus-visible:ring-offset-2 focus-visible:ring-offset-navy-950">
                    <span class="group-open:hidden">See the Full Menu</span>
                    <span class="hidden group-open:inline">Show Less</span>
                    <svg class="h-4 w-4 transition-transform duration-300 group-open:rotate-180" viewBox="0 0 20 20" fill="none" aria-hidden="true">
                        <path d="m5 7.5 5 5 5-5" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"></path>
                    </svg>
                </summary>
                <div class="mt-8 grid items-start gap-5 md:grid-cols-2">
                    <?php foreach (array_slice($fullMenu, 4) as [$category, $items]): ?>
                        <section class="rounded-3xl border border-white/10 bg-white/[0.025] p-6 sm:p-7">
                            <h3 class="border-b border-white/10 pb-4 font-serif text-2xl font-semibold text-gold"><?= e($category) ?></h3>
                            <ul class="divide-y divide-white/[0.07]">
                                <?php foreach ($items as [$name, $description, $price]): ?>
                                    <li class="flex items-start justify-between gap-4 py-4 last:pb-0">
                                        <div class="min-w-0">
                                            <p class="font-medium text-white"><?= e($name) ?></p>
                                            <?php if ($description !== ''): ?>
                                                <p class="mt-1 text-xs leading-relaxed text-slate-400"><?= e($description) ?></p>
                                            <?php endif; ?>
                                        </div>
                                        <span class="shrink-0 text-right text-sm font-medium text-gold"><?= e($price) ?></span>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </section>
                    <?php endforeach; ?>
                </div>
            </details>
        </div>
    </section>

    <!-- Atmosphere / Vibe -->
    <section id="vibe" class="scroll-mt-28 border-y border-white/[0.08] bg-navy-900/40">
        <div class="mx-auto max-w-6xl px-5 py-20 sm:px-8 sm:py-28">
            <div class="max-w-2xl">
                <p class="<?= $eyebrow ?>">
                    <span class="h-px w-6 bg-gold/60"></span>
                    The Atmosphere
                </p>
                <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">Two moods, one address</h2>
                <p class="mt-4 text-base leading-relaxed text-slate-400">
                    Guests love our warm, thoughtfully styled interior. Around 9:30 PM, the lights dim and the energy shifts—bringing handcrafted cocktails, welcoming bartenders, and curated music. Because the room is intimate, we recommend reserving ahead for peak hours.
                </p>
            </div>

            <div class="mt-12 grid gap-6 md:grid-cols-2">
                <!-- Day Card -->
                <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-amber-300/[0.09] via-navy-950/80 to-navy-950 p-8 sm:p-10">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.25em] text-gold">Daytime · From 11:00 AM</span>
                        <span class="h-2 w-2 rounded-full bg-amber-300/80"></span>
                    </div>
                    <h3 class="mt-5 font-serif text-3xl font-semibold text-white">Cozy, unhurried dining</h3>
                    <p class="mt-3 text-sm leading-relaxed text-slate-400 sm:text-base">
                        Sunlit lunches and relaxed family dinners with attentive table service and hearty Filipino favorites.
                    </p>
                </div>

                <!-- Night Card -->
                <div class="relative overflow-hidden rounded-3xl border border-white/10 bg-gradient-to-br from-indigo-500/[0.14] via-navy-950/80 to-navy-950 p-8 sm:p-10">
                    <div class="flex items-center justify-between">
                        <span class="text-[11px] font-semibold uppercase tracking-[0.25em] text-gold">Evening · From ~9:30 PM</span>
                        <span class="h-2 w-2 rounded-full bg-indigo-400/80"></span>
                    </div>
                    <h3 class="mt-5 font-serif text-3xl font-semibold text-white">Craft bar &amp; late-night music</h3>
                    <p class="mt-3 text-sm leading-relaxed text-slate-400 sm:text-base">
                        Signature cocktails, live DJ sets, and a vibrant late-night crowd in an intimate lounge setting.
                    </p>
                </div>
            </div>
        </div>
    </section>

    <!-- Guest Reviews -->
    <section id="reviews" class="mx-auto max-w-6xl scroll-mt-28 px-5 py-20 sm:px-8 sm:py-28">
        <div class="flex flex-col justify-between gap-6 border-b border-white/10 pb-8 md:flex-row md:items-end">
            <div>
                <p class="<?= $eyebrow ?>">
                    <span class="h-px w-6 bg-gold/60"></span>
                    Testimonials
                </p>
                <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-5xl">What guests say</h2>
            </div>
            <div class="flex items-center gap-3 rounded-2xl border border-white/10 bg-white/[0.03] px-5 py-3">
                <span class="font-serif text-3xl font-bold text-white"><?= e($site['rating']) ?></span>
                <div class="text-xs">
                    <div class="tracking-widest text-gold">★★★★★</div>
                    <p class="text-slate-400">Based on <?= (int) $site['reviews'] ?> Google reviews</p>
                </div>
            </div>
        </div>

        <div class="mt-10 grid gap-6 md:grid-cols-3">
            <?php foreach ($reviews as [$who, $text]): ?>
                <figure class="flex flex-col justify-between rounded-3xl border border-white/10 bg-gradient-to-b from-white/[0.04] to-transparent p-7 sm:p-8">
                    <div>
                        <div class="flex items-center justify-between">
                            <div class="text-xs tracking-widest text-gold" aria-label="5 out of 5 stars">★★★★★</div>
                            <span class="font-serif text-4xl leading-none text-gold/25" aria-hidden="true">”</span>
                        </div>
                        <blockquote class="mt-4 font-serif text-xl leading-relaxed text-slate-100">
                            “<?= e($text) ?>”
                        </blockquote>
                    </div>
                    <figcaption class="mt-8 flex items-center gap-3 border-t border-white/[0.07] pt-4 text-xs uppercase tracking-[0.18em] text-slate-400">
                        <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gold/15 font-sans font-bold text-gold">
                            <?= e(mb_substr($who, 0, 1)) ?>
                        </span>
                        <div>
                            <span class="font-semibold text-slate-200"><?= e($who) ?></span>
                            <span class="block text-[10px] tracking-wider text-slate-500">Google Reviewer</span>
                        </div>
                    </figcaption>
                </figure>
            <?php endforeach; ?>
        </div>
    </section>

    <!-- Visit & Reservations -->
    <section id="visit" class="scroll-mt-28 px-5 pb-20 sm:px-8 sm:pb-28">
        <div class="mx-auto grid max-w-6xl overflow-hidden rounded-3xl border border-white/15 bg-navy-900/60 shadow-2xl shadow-black/60 backdrop-blur-md md:grid-cols-2">
            <!-- Left Details -->
            <div class="border-b border-white/10 p-8 sm:p-11 md:border-b-0 md:border-r lg:p-14">
                <p class="<?= $eyebrow ?>">
                    <span class="h-px w-6 bg-gold/60"></span>
                    Visit Us
                </p>
                <h2 class="mt-3 font-serif text-3xl font-bold text-white sm:text-4xl">Find our table</h2>

                <dl class="mt-8 divide-y divide-white/10 text-sm">
                    <div class="py-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500">Address</dt>
                        <dd class="mt-1.5 text-base text-white">
                            <?= e($site['address']) ?>
                            <span class="mt-0.5 block text-xs text-slate-400">Plus Code: <?= e($site['plus']) ?></span>
                        </dd>
                    </div>
                    <div class="py-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500">Operating Hours</dt>
                        <dd class="mt-1.5 text-base text-white">Opens <?= e($site['opens']) ?></dd>
                    </div>
                    <div class="pt-4">
                        <dt class="text-[11px] font-semibold uppercase tracking-[0.22em] text-slate-500">Direct Line</dt>
                        <dd class="mt-1.5">
                            <a class="text-base font-medium text-gold underline decoration-gold/40 underline-offset-4 transition hover:text-amber-300" href="tel:<?= e($site['tel']) ?>">
                                <?= e($site['phone']) ?>
                            </a>
                        </dd>
                    </div>
                </dl>
            </div>

            <!-- Reservations & Map -->
            <div class="relative flex flex-col justify-center bg-gradient-to-br from-gold/[0.08] via-navy-950/90 to-navy-950 p-8 sm:p-11 lg:p-14">
                <p class="text-[11px] font-semibold uppercase tracking-[0.25em] text-gold">Reservations &amp; Takeout</p>
                <h3 class="mt-3 font-serif text-3xl font-bold text-white sm:text-4xl">Join us tonight</h3>
                <p class="mt-4 text-sm leading-relaxed text-slate-300 sm:text-base">
                    Whether you're stopping in for afternoon comfort food or late-night drinks with friends, give us a quick call and we'll have your table ready.
                </p>
                <div class="mt-7">
                    <a href="tel:<?= e($site['tel']) ?>" class="<?= $btnGold ?>">Call <?= e($site['phone']) ?></a>
                </div>
                <div class="mt-7 overflow-hidden rounded-2xl border border-white/10 shadow-xl shadow-black/30">
                    <iframe
                        src="<?= e($mapEmbed) ?>"
                        title="<?= e($site['name']) ?> location map"
                        class="h-56 w-full border-0 sm:h-64"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                </div>
            </div>
        </div>
    </section>
</main>

<!-- Footer -->
<footer class="border-t border-white/10 bg-navy-950/90">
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

<?php require __DIR__ . '/frontend/Login/LogInModal.php'; ?>
<script>
(function () {
    var btn = document.getElementById('menu-toggle'), menu = document.getElementById('mobile-menu');
    if (!btn || !menu) return;
    function set(open) {
        menu.classList.toggle('hidden', !open);
        btn.setAttribute('aria-expanded', String(open));
        btn.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
    }
    btn.addEventListener('click', function () { set(menu.classList.contains('hidden')); });
    menu.addEventListener('click', function (e) { if (e.target.closest('a')) set(false); });
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') set(false); });
})();
</script>
</body>
</html>