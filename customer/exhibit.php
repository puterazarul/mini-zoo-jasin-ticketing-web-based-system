<?php
if (file_exists(__DIR__ . '/config.php')) {
    require_once __DIR__ . '/config.php';
}

$animals = [
    [
        'name'  => 'Capybara',
        'group' => 'MAMMAL',
        'desc'  => 'Friendly, social semi-aquatic giant that loves lounging in shallow water and hand-feeding.',
        'img'   => 'assets/image/zoo-bg.jpg',
    ],
    [
        'name'  => 'Pygmy Goat',
        'group' => 'MAMMAL',
        'desc'  => 'Playful petting-zone favorite that enjoys bottle-feeding and fresh leafy greens from visitors.',
        'img'   => 'https://images.unsplash.com/photo-1524024973431-2ad916746881?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'name'  => 'African Pygmy Hedgehog',
        'group' => 'MAMMAL',
        'desc'  => 'Small, gentle nocturnal mammal featured in our supervised indoor petting corner.',
        'img'   => 'https://images.unsplash.com/photo-1584553421349-3557471bed79?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'name'  => 'Horse & Pony',
        'group' => 'MAMMAL',
        'desc'  => 'Calm, well-trained paddock horses ready for guided rides for both children and adults.',
        'img'   => 'https://images.unsplash.com/photo-1553284965-83fd3e82fa5a?auto=format&fit=crop&w=700&q=80',
    ],
    [
        'name'  => 'Malayan Tapir',
        'group' => 'MAMMAL',
        'desc'  => 'Iconic black-and-white forest mammal native to Peninsular Malaysia, known for its flexible snout.',
        'img'   => 'https://commons.wikimedia.org/wiki/Special:FilePath/Tapirus_indicus_(Tapir_de_Malaisie)_-_450.jpg?width=640',
    ],
    [
        'name'  => 'Malayan Sun Bear',
        'group' => 'MAMMAL',
        'desc'  => 'The world’s smallest bear species, recognized by the golden crescent patch on its chest.',
        'img'   => 'https://commons.wikimedia.org/wiki/Special:FilePath/Sun_bear_(Helarctos_malayanus).jpg?width=640',
    ],
    [
        'name'  => 'Lesser Mousedeer (Kancil)',
        'group' => 'MAMMAL',
        'desc'  => 'Tiny, agile hoofed forest mammal famous in Melaka heritage and folklore.',
        'img'   => 'https://commons.wikimedia.org/wiki/Special:FilePath/Tragulus_kanchil_85946254.jpg?width=640',
    ],
    [
        'name'  => 'Rhinoceros Hornbill',
        'group' => 'BIRD',
        'desc'  => 'Malaysia’s national bird (Burung Kenyalang), prized for its bright orange-red casque.',
        'img'   => 'https://commons.wikimedia.org/wiki/Special:FilePath/Buceros_rhinoceros_-Chester_Zoo-8a.jpg?width=640',
    ],
    [
        'name'  => 'Malayan Box Turtle',
        'group' => 'REPTILE',
        'desc'  => 'Semi-aquatic freshwater turtle native to Malaysian ponds, streams, and marshes.',
        'img'   => 'https://commons.wikimedia.org/wiki/Special:FilePath/Cuora_amboinensis_amboinensis.jpg?width=640',
    ],
    [
        'name'  => 'Asian Arowana (Ikan Kelisa)',
        'group' => 'FISH',
        'desc'  => 'Metallic-scaled freshwater river fish native to Peninsular Malaysia and Sarawak.',
        'img'   => 'https://commons.wikimedia.org/wiki/Special:FilePath/Scleropages_Formosus.jpg?width=640',
    ],
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Exhibit - Jasin Mini Zoo</title>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Anton&family=Oswald:wght@600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="style.css">
<style>
  * { box-sizing: border-box; }
  body {
    margin: 0;
    font-family: 'Plus Jakarta Sans', sans-serif;
    background: #f5f7ec;
    color: #162210;
    overflow-x: hidden;
    overflow-y: auto !important;
  }

  /* Shared Pill Navbar Styling */
  .jmz-nav-wrap { padding: 16px 24px 0; position: relative; z-index: 30; }
  .jmz-navbar {
    max-width: 980px; margin: 0 auto; background: #ffffff;
    border-radius: 999px; padding: 7px 12px 7px 22px;
    border: 1.5px solid #cbd5c0;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.08);
  }
  .jmz-brand img { height: 40px; }
  .jmz-links { gap: 20px; }
  .jmz-links a {
    font-family: 'Plus Jakarta Sans', sans-serif; font-size: 12.5px;
    font-weight: 800; letter-spacing: 0.3px; color: #1c2418;
  }
  .jmz-links a.active { color: #65a30d; }
  .jmz-book-btn {
    background: #b5f324; border: 1.5px solid #659900; border-radius: 999px;
    padding: 8px 20px; font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 12px; font-weight: 800; letter-spacing: 0.4px; color: #142103;
  }

  .exhibit-container {
    max-width: 1060px;
    margin: 0 auto;
    padding: 28px 24px 64px;
  }
  .exhibit-heading {
    font-family: 'Oswald', sans-serif;
    font-size: clamp(34px, 4.5vw, 46px);
    font-weight: 700;
    color: #3d352e;
    text-align: center;
    margin: 0 0 24px;
    letter-spacing: 0.8px;
  }

  /* Filter & Search Row */
  .filter-bar {
    display: flex;
    align-items: center;
    gap: 20px;
    margin-bottom: 26px;
    flex-wrap: wrap;
  }
  .filter-select {
    min-width: 220px;
    padding: 10px 14px;
    background: #ffffff;
    border: 1.5px solid #6b7280;
    border-radius: 8px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 15px;
    font-weight: 600;
    color: #374151;
    cursor: pointer;
  }
  .search-box {
    position: relative;
    min-width: 240px;
  }
  .search-box input {
    width: 100%;
    padding: 10px 38px 10px 14px;
    background: #ffffff;
    border: 1.5px solid #6b7280;
    border-radius: 4px;
    font-family: 'Plus Jakarta Sans', sans-serif;
    font-size: 15px;
    color: #1f2937;
  }
  .search-box svg {
    position: absolute;
    right: 11px;
    top: 50%;
    transform: translateY(-50%);
    width: 18px;
    height: 18px;
    stroke: #1f2937;
    pointer-events: none;
  }

  /* 4-Column Animal Cards Grid */
  .animals-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 20px;
  }
  .animal-card {
    position: relative;
    height: 315px;
    border-radius: 14px;
    overflow: hidden;
    box-shadow: 0 10px 24px rgba(24, 39, 14, 0.14);
    background: #1f2d16;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
  }
  .animal-card:hover {
    transform: translateY(-5px);
    box-shadow: 0 16px 30px rgba(24, 39, 14, 0.2);
  }
  .animal-card img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
  }
  .animal-card:hover img {
    transform: scale(1.05);
  }
  .group-badge {
    position: absolute;
    top: 12px;
    left: 12px;
    background: rgba(110, 118, 178, 0.92);
    color: #ffffff;
    font-family: 'Oswald', sans-serif;
    font-size: 11px;
    font-weight: 700;
    letter-spacing: 0.7px;
    padding: 4px 10px;
    border-radius: 6px;
    z-index: 4;
    text-transform: uppercase;
  }
  .group-badge.FISH { background: rgba(14, 116, 144, 0.92); }
  .group-badge.BIRD { background: rgba(180, 83, 9, 0.92); }
  .group-badge.REPTILE { background: rgba(63, 98, 18, 0.92); }

  .animal-caption {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0) 50%, rgba(12, 20, 6, 0.88) 100%);
    display: flex;
    flex-direction: column;
    justify-content: flex-end;
    padding: 16px;
    color: #ffffff;
  }
  .animal-caption h3 {
    font-family: 'Oswald', sans-serif;
    font-size: 20px;
    margin: 0 0 3px;
    letter-spacing: 0.4px;
  }
  .animal-caption p {
    font-size: 11.5px;
    line-height: 1.4;
    color: #e2ebd9;
    margin: 0;
  }
  .no-results {
    display: none;
    text-align: center;
    padding: 36px 16px;
    color: #55634d;
    font-weight: 700;
  }

  @media (max-width: 920px) {
    .animals-grid { grid-template-columns: repeat(2, 1fr); }
  }
  @media (max-width: 540px) {
    .animals-grid { grid-template-columns: 1fr; }
  }
</style>
</head>
<body>

<?php include 'partials_nav.php'; ?>

<div class="exhibit-container">
  <h1 class="exhibit-heading">EXHIBIT</h1>

  <div class="filter-bar">
    <select id="groupFilter" class="filter-select" aria-label="Animal group">
      <option value="">Animal group</option>
      <option value="MAMMAL">Mammal</option>
      <option value="BIRD">Bird</option>
      <option value="REPTILE">Reptile</option>
      <option value="FISH">Fish</option>
    </select>

    <div class="search-box">
      <input type="text" id="nameSearch" placeholder="Animal name" aria-label="Animal name">
      <svg viewBox="0 0 24 24" fill="none" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="11" cy="11" r="8"></circle>
        <line x1="21" y1="21" x2="16.65" y2="16.65"></line>
      </svg>
    </div>
  </div>

  <div class="animals-grid" id="animalsGrid">
    <?php foreach ($animals as $a): ?>
      <div class="animal-card"
           data-group="<?= htmlspecialchars($a['group']) ?>"
           data-name="<?= htmlspecialchars(strtolower($a['name'])) ?>">
        <span class="group-badge <?= htmlspecialchars($a['group']) ?>"><?= htmlspecialchars($a['group']) ?></span>
        <img src="<?= htmlspecialchars($a['img']) ?>"
             onerror="this.src='assets/image/zoo-bg.jpg'"
             alt="<?= htmlspecialchars($a['name']) ?>">
        <div class="animal-caption">
          <h3><?= htmlspecialchars($a['name']) ?></h3>
          <p><?= htmlspecialchars($a['desc']) ?></p>
        </div>
      </div>
    <?php endforeach; ?>
  </div>

  <div class="no-results" id="noResults">No animals matched your filter. Try clearing the search box.</div>
</div>

<script>
const groupFilter = document.getElementById('groupFilter');
const nameSearch  = document.getElementById('nameSearch');
const cards       = document.querySelectorAll('.animal-card');
const noResults   = document.getElementById('noResults');

function filterExhibits() {
  const selectedGroup = groupFilter.value.trim().toUpperCase();
  const query         = nameSearch.value.trim().toLowerCase();
  let visibleCount    = 0;

  cards.forEach(card => {
    const cardGroup = card.dataset.group;
    const cardName  = card.dataset.name;
    const matchGroup = !selectedGroup || cardGroup === selectedGroup;
    const matchName  = !query || cardName.includes(query);

    if (matchGroup && matchName) {
      card.style.display = '';
      visibleCount++;
    } else {
      card.style.display = 'none';
    }
  });

  noResults.style.display = visibleCount === 0 ? 'block' : 'none';
}

groupFilter.addEventListener('change', filterExhibits);
nameSearch.addEventListener('input', filterExhibits);
</script>

</body>
</html>