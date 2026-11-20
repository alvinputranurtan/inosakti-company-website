<?php
declare(strict_types=1);

$pageTitle = 'Belanja | InoSakti - Engineering & Technology Solutions';
include __DIR__ . '/../../inc/header.php';

$db = @new mysqli(
    (string) ($dbConfig['host'] ?? 'localhost'),
    (string) ($dbConfig['user'] ?? ''),
    (string) ($dbConfig['pass'] ?? ''),
    (string) ($dbConfig['name'] ?? ''),
    (int) ($dbConfig['port'] ?? 3306)
);

$dbError = null;
if ($db->connect_errno) {
    $dbError = 'Database tidak bisa diakses saat ini.';
} else {
    inosakti_init_db_connection($db);
}

function shop_table_exists(mysqli $db, string $name): bool
{
    $stmt = $db->prepare("SELECT COUNT(*) AS cnt FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('s', $name);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ((int) ($row['cnt'] ?? 0)) > 0;
}

function shop_column_exists(mysqli $db, string $table, string $column): bool
{
    $stmt = $db->prepare("SELECT COUNT(*) AS cnt FROM information_schema.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?");
    if (!$stmt) {
        return false;
    }
    $stmt->bind_param('ss', $table, $column);
    $stmt->execute();
    $row = $stmt->get_result()->fetch_assoc();
    $stmt->close();
    return ((int) ($row['cnt'] ?? 0)) > 0;
}

function shop_parse_image_paths(string $imagePath): array
{
    $items = preg_split('/[|,]/', $imagePath) ?: [];
    $paths = [];
    foreach ($items as $item) {
        $item = trim((string) $item);
        if ($item === '') {
            continue;
        }
        $paths[] = $item;
    }
    return array_values(array_unique($paths));
}

$products = [];
$categories = [];
$pagination = ['page' => 1, 'total_pages' => 1, 'total_items' => 0, 'per_page' => 10];
$filters = [
    'category' => (string) ($_GET['category'] ?? 'all'),
    'sort' => (string) ($_GET['sort'] ?? 'newest'),
    'order' => (string) ($_GET['order'] ?? 'desc'),
    'q' => trim((string) ($_GET['q'] ?? '')),
];

if ($dbError === null) {
    $hasProducts = shop_table_exists($db, 'products');
    $hasProductCategories = shop_table_exists($db, 'product_categories');
    $hasCategoryId = shop_column_exists($db, 'products', 'category_id');
    $hasImagePath = shop_column_exists($db, 'products', 'image_path');
    $hasFullDescription = shop_column_exists($db, 'products', 'full_description');

    if (!$hasProducts) {
        $dbError = 'Tabel products belum tersedia.';
    } else {
        if ($hasProductCategories) {
            $catSql = "SELECT slug, name FROM product_categories WHERE is_active = 1 ORDER BY name ASC";
            $catRes = $db->query($catSql);
            if ($catRes) {
                $categories = $catRes->fetch_all(MYSQLI_ASSOC);
            }
        }

        $page = max(1, (int) ($_GET['page'] ?? 1));
        $perPage = 10;
        $offset = ($page - 1) * $perPage;

        $allowedSort = [
            'newest' => 'p.created_at',
            'price_low' => 'p.price',
            'price_high' => 'p.price',
            'name' => 'p.name',
            'stock' => 'p.stock',
        ];
        $sortKey = array_key_exists($filters['sort'], $allowedSort) ? $filters['sort'] : 'newest';
        $orderBy = $allowedSort[$sortKey];
        $direction = strtolower($filters['order']) === 'asc' ? 'ASC' : 'DESC';
        if ($sortKey === 'price_low') {
            $direction = 'ASC';
        } elseif ($sortKey === 'price_high') {
            $direction = 'DESC';
        }

        $where = ["p.is_active = 1"];
        $params = [];
        $types = '';

        if ($filters['q'] !== '') {
            if ($hasFullDescription) {
                $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.full_description LIKE ? OR p.sku LIKE ?)";
            } else {
                $where[] = "(p.name LIKE ? OR p.description LIKE ? OR p.sku LIKE ?)";
            }
            $kw = '%' . $filters['q'] . '%';
            $params[] = $kw;
            $params[] = $kw;
            $params[] = $kw;
            if ($hasFullDescription) {
                $params[] = $kw;
                $types .= 'ssss';
            } else {
                $types .= 'sss';
            }
        }

        if ($filters['category'] !== 'all' && $hasProductCategories && $hasCategoryId) {
            $where[] = "pc.slug = ?";
            $params[] = $filters['category'];
            $types .= 's';
        }

        $whereSql = implode(' AND ', $where);

        $countSql = "SELECT COUNT(*) AS total
                     FROM products p" .
                    ($hasProductCategories && $hasCategoryId ? " LEFT JOIN product_categories pc ON pc.id = p.category_id" : "") .
                    " WHERE {$whereSql}";
        $stmtCount = $db->prepare($countSql);
        if ($stmtCount) {
            if ($types !== '') {
                $stmtCount->bind_param($types, ...$params);
            }
            $stmtCount->execute();
            $countRow = $stmtCount->get_result()->fetch_assoc();
            $totalItems = (int) ($countRow['total'] ?? 0);
            $stmtCount->close();
        } else {
            $totalItems = 0;
        }

        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        if ($page > $totalPages) {
            $page = $totalPages;
            $offset = ($page - 1) * $perPage;
        }
        $pagination = ['page' => $page, 'total_pages' => $totalPages, 'total_items' => $totalItems, 'per_page' => $perPage];

        $selectCategory = $hasProductCategories && $hasCategoryId ? "COALESCE(pc.name, 'Uncategorized') AS category_name, COALESCE(pc.slug, 'uncategorized') AS category_slug," : "'Uncategorized' AS category_name, 'uncategorized' AS category_slug,";
        $selectImage = $hasImagePath ? "p.image_path," : "NULL AS image_path,";
        $selectFullDescription = $hasFullDescription ? "COALESCE(p.full_description, '') AS full_description," : "'' AS full_description,";
        $dataSql = "SELECT p.id, p.sku, p.slug, p.name, p.description, {$selectFullDescription} p.price, p.stock, {$selectCategory} {$selectImage} p.created_at
                    FROM products p" .
                   ($hasProductCategories && $hasCategoryId ? " LEFT JOIN product_categories pc ON pc.id = p.category_id" : "") .
                   " WHERE {$whereSql}
                    ORDER BY CASE WHEN p.price > 0 THEN 0 ELSE 1 END ASC, {$orderBy} {$direction}
                    LIMIT ? OFFSET ?";
        $stmtData = $db->prepare($dataSql);
        if ($stmtData) {
            $paramsData = $params;
            $typesData = $types . 'ii';
            $paramsData[] = $perPage;
            $paramsData[] = $offset;
            $stmtData->bind_param($typesData, ...$paramsData);
            $stmtData->execute();
            $result = $stmtData->get_result();
            $products = $result ? $result->fetch_all(MYSQLI_ASSOC) : [];
            $stmtData->close();
        } else {
            $dbError = 'Gagal mengambil data produk.';
        }
    }
}
?>

<div class="h-16"></div>
<div class="glass-effect border-b border-slate-100 dark:border-slate-800 sticky top-16 z-40">
  <div class="container mx-auto px-2 sm:px-6 py-2.5">
    <form method="get" class="flex flex-nowrap items-end gap-2 sm:gap-4 overflow-x-auto pb-1 text-xs font-bold text-slate-600 dark:text-slate-400">
      <div class="flex flex-col gap-1 shrink-0">
        <label class="hidden sm:block">Kategori</label>
        <select name="category" aria-label="Kategori" onchange="this.form.submit()" class="filter-dropdown min-w-[132px] sm:min-w-[170px] appearance-none focus:ring-1 focus:ring-primary outline-none">
          <option value="all" <?= $filters['category'] === 'all' ? 'selected' : '' ?>>Semua Produk</option>
          <?php foreach ($categories as $cat): ?>
            <option value="<?= htmlspecialchars((string) $cat['slug']) ?>" <?= $filters['category'] === (string) $cat['slug'] ? 'selected' : '' ?>>
              <?= htmlspecialchars((string) $cat['name']) ?>
            </option>
          <?php endforeach; ?>
        </select>
      </div>

      <div class="flex flex-col gap-1 shrink-0">
        <label class="hidden sm:block">Urutkan</label>
        <select name="sort" aria-label="Urutkan" onchange="this.form.submit()" class="filter-dropdown min-w-[112px] sm:min-w-[150px] appearance-none focus:ring-1 focus:ring-primary outline-none">
          <option value="newest" <?= $filters['sort'] === 'newest' ? 'selected' : '' ?>>Terbaru</option>
          <option value="price_low" <?= $filters['sort'] === 'price_low' ? 'selected' : '' ?>>Termurah</option>
          <option value="price_high" <?= $filters['sort'] === 'price_high' ? 'selected' : '' ?>>Termahal</option>
          <option value="name" <?= $filters['sort'] === 'name' ? 'selected' : '' ?>>Nama</option>
          <option value="stock" <?= $filters['sort'] === 'stock' ? 'selected' : '' ?>>Stok</option>
        </select>
      </div>

      <div class="flex flex-col gap-1 shrink-0">
        <label class="hidden sm:block">Urutan</label>
        <select name="order" aria-label="Urutan" onchange="this.form.submit()" class="filter-dropdown min-w-[96px] sm:min-w-[120px] appearance-none focus:ring-1 focus:ring-primary outline-none">
          <option value="desc" <?= $filters['order'] === 'desc' ? 'selected' : '' ?>>Desc</option>
          <option value="asc" <?= $filters['order'] === 'asc' ? 'selected' : '' ?>>Asc</option>
        </select>
      </div>

      <div class="flex flex-col gap-1 min-w-[180px] flex-grow lg:max-w-xs sm:ml-auto">
        <label class="hidden sm:block">Pencarian</label>
        <div class="relative">
          <input name="q" value="<?= htmlspecialchars($filters['q']) ?>" class="w-full bg-white/70 dark:bg-slate-800/70 backdrop-blur-md border border-white/60 dark:border-slate-600/70 rounded-lg px-4 py-2 pl-9 text-xs focus:ring-1 focus:ring-primary outline-none" placeholder="Cari item...">
          <span class="material-symbols-outlined absolute left-2.5 top-1/2 -translate-y-1/2 text-slate-400 text-sm">search</span>
        </div>
      </div>
      <input type="hidden" name="page" value="1">
    </form>
  </div>
</div>

<div id="productCountStatus" class="container mx-auto px-2 sm:px-6 py-2 text-xs sm:text-sm text-slate-500">
  Menampilkan <span id="productLoadedCount"><?= (int) count($products) ?></span> dari <?= (int) $pagination['total_items'] ?> produk.
</div>

<main class="container mx-auto px-2 sm:px-6 pb-12">
  <?php if ($dbError !== null): ?>
    <div class="rounded-xl border border-red-200 bg-red-50 text-red-700 px-4 py-3 text-sm">
      <?= htmlspecialchars($dbError) ?>
    </div>
  <?php elseif (!$products): ?>
    <div class="rounded-xl border border-slate-200 bg-white text-slate-600 px-5 py-10 text-center">
      Produk tidak ditemukan. Ubah filter atau tambahkan produk dari CMS.
    </div>
  <?php else: ?>
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-2 sm:gap-4" id="product-grid">
      <?php
      $fallbackImages = [
          $basePath . '/assets/content/shop/images/produk_1.png',
          $basePath . '/assets/content/shop/images/produk_2.png',
          $basePath . '/assets/content/shop/images/produk_3.png',
          $basePath . '/assets/content/shop/images/produk_4.png',
          $basePath . '/assets/content/shop/images/produk_5.png',
          $basePath . '/assets/content/shop/images/produk_6.png',
      ];
      foreach ($products as $idx => $p):
          $img = trim((string) ($p['image_path'] ?? ''));
          $imagePathList = shop_parse_image_paths($img);
          $imageUrls = [];
          foreach ($imagePathList as $it) {
              $imageUrls[] = str_starts_with($it, 'http') ? $it : $basePath . '/' . ltrim($it, '/');
          }
          if (!$imageUrls) {
              $imageUrls[] = $fallbackImages[$idx % count($fallbackImages)];
          }
          $imageUrl = (string) $imageUrls[0];
          $shortDesc = trim((string) ($p['description'] ?? '')) !== '' ? (string) $p['description'] : 'Produk teknologi InoSakti.';
          $fullDesc = trim((string) ($p['full_description'] ?? ''));
          if ($fullDesc === '') {
              $fullDesc = $shortDesc;
          }
          $canPurchase = (float) $p['price'] > 0 && (int) $p['stock'] > 0;
          $priceLabel = (float) $p['price'] > 0
              ? 'Rp' . number_format((float) $p['price'], 0, ',', '.')
              : 'Hubungi kami';
      ?>
      <article class="product-card group">
        <div class="relative aspect-square bg-white overflow-hidden border-b border-slate-100 dark:border-slate-700">
          <span class="category-badge"><?= htmlspecialchars((string) $p['category_name']) ?></span>
          <img loading="lazy" alt="<?= htmlspecialchars((string) $p['name']) ?>" class="w-full h-full object-contain bg-white" src="<?= htmlspecialchars($imageUrl) ?>">
        </div>
        <div class="p-2 sm:p-3">
          <h3 class="font-semibold text-[11px] sm:text-sm leading-4 sm:leading-5 mb-1 line-clamp-2 min-h-8 sm:min-h-10"><?= htmlspecialchars((string) $p['name']) ?></h3>
          <div class="text-sm sm:text-base font-extrabold text-primary mb-2">
            <?= htmlspecialchars($priceLabel) ?>
          </div>
          <div class="flex gap-1.5 h-8">
            <button
              type="button"
              class="flex-grow border border-primary text-primary hover:bg-primary hover:text-white text-[10px] sm:text-[11px] font-bold rounded-md transition-colors btn-product-detail"
              data-name="<?= htmlspecialchars((string) $p['name']) ?>"
              data-price="<?= htmlspecialchars($priceLabel) ?>"
              data-stock="<?= (int) $p['stock'] ?>"
              data-category="<?= htmlspecialchars((string) $p['category_name']) ?>"
              data-short-description="<?= htmlspecialchars($shortDesc) ?>"
              data-full-description="<?= htmlspecialchars($fullDesc) ?>"
              data-image="<?= htmlspecialchars($imageUrl) ?>"
              data-images="<?= htmlspecialchars((string) json_encode($imageUrls), ENT_QUOTES, 'UTF-8') ?>"
            >
              Detail
            </button>
            <?php if ($canPurchase): ?>
              <button type="button" data-product-id="<?= (int) $p['id'] ?>" class="btn-add-cart w-8 shrink-0 bg-primary hover:bg-blue-800 text-white rounded-md flex items-center justify-center transition-colors" aria-label="Tambah ke keranjang">
                <span class="material-symbols-outlined text-base">shopping_cart</span>
              </button>
            <?php else: ?>
              <button type="button" disabled class="w-8 shrink-0 bg-slate-200 text-slate-400 rounded-md flex items-center justify-center cursor-not-allowed" aria-label="Produk belum dapat dibeli" title="Harga belum tersedia atau stok habis">
                <span class="material-symbols-outlined text-base">shopping_cart</span>
              </button>
            <?php endif; ?>
          </div>
        </div>
      </article>
      <?php endforeach; ?>
    </div>

    <div
      id="productLoadSentinel"
      class="min-h-20 flex items-center justify-center text-sm text-slate-500"
      data-current-page="<?= (int) $pagination['page'] ?>"
      data-total-pages="<?= (int) $pagination['total_pages'] ?>"
      data-total-items="<?= (int) $pagination['total_items'] ?>"
    >
      <?php if ((int) $pagination['total_pages'] > 1): ?>
        <span id="productLoadMessage">Scroll untuk memuat produk berikutnya…</span>
      <?php else: ?>
        <span id="productLoadMessage">Semua produk sudah ditampilkan.</span>
      <?php endif; ?>
    </div>
  <?php endif; ?>
</main>

<div id="productDetailModal" class="fixed inset-0 bg-black/50 hidden items-center justify-center z-50 p-3 sm:p-4">
  <div class="bg-white dark:bg-slate-900 rounded-2xl max-w-xl w-full max-h-[calc(100vh-1.5rem)] sm:max-h-[calc(100vh-2rem)] overflow-hidden border border-slate-200 dark:border-slate-700 flex flex-col">
    <div class="p-4 border-b border-slate-200 dark:border-slate-700 flex items-center justify-between shrink-0">
      <h3 class="font-bold text-lg">Detail Produk</h3>
      <button id="btnCloseProductModal" class="p-2 rounded-lg hover:bg-slate-100 dark:hover:bg-slate-800">
        <span class="material-symbols-outlined">close</span>
      </button>
    </div>
    <div class="p-4 sm:p-5 space-y-3 overflow-y-auto">
      <img id="modalProductImage" src="" alt="Product" class="w-full max-h-[42vh] object-contain rounded-xl bg-white border border-slate-200">
      <div id="modalProductThumbs" class="grid grid-cols-4 sm:grid-cols-6 gap-2"></div>
      <div class="text-xs font-bold uppercase tracking-wider text-slate-500" id="modalProductCategory"></div>
      <h4 class="font-extrabold text-xl" id="modalProductName"></h4>
      <div class="text-primary font-bold" id="modalProductPrice"></div>
      <div class="text-sm text-slate-500">Stok: <span id="modalProductStock"></span></div>
      <div>
        <div class="text-[11px] uppercase tracking-wider font-bold text-slate-500 mb-1">Deskripsi Lengkap</div>
        <p class="text-sm text-slate-600 dark:text-slate-300 leading-relaxed whitespace-pre-line" id="modalProductFullDesc"></p>
      </div>
    </div>
  </div>
</div>

<?php
$shopCartCsrfJson = json_encode(cart_csrf_token(), JSON_UNESCAPED_SLASHES);
$extraScripts = <<<HTML
<script>
document.addEventListener('DOMContentLoaded', function () {
  const modal = document.getElementById('productDetailModal');
  const closeBtn = document.getElementById('btnCloseProductModal');
  const elName = document.getElementById('modalProductName');
  const elPrice = document.getElementById('modalProductPrice');
  const elStock = document.getElementById('modalProductStock');
  const elCategory = document.getElementById('modalProductCategory');
  const elFullDesc = document.getElementById('modalProductFullDesc');
  const elImage = document.getElementById('modalProductImage');
  const elThumbs = document.getElementById('modalProductThumbs');
  const productGrid = document.getElementById('product-grid');
  const loadSentinel = document.getElementById('productLoadSentinel');
  const loadMessage = document.getElementById('productLoadMessage');
  const loadedCount = document.getElementById('productLoadedCount');
  const cartCsrf = {$shopCartCsrfJson};

  const showCartToast = function (message, ok = true) {
    let toast = document.getElementById('shopCartToast');
    if (!toast) { toast = document.createElement('div'); toast.id = 'shopCartToast'; toast.className = 'fixed bottom-5 left-1/2 -translate-x-1/2 z-[70] px-4 py-2.5 rounded-lg text-sm font-bold text-white shadow-lg transition-opacity'; document.body.appendChild(toast); }
    toast.classList.toggle('bg-emerald-600', ok); toast.classList.toggle('bg-red-600', !ok); toast.textContent = message; toast.style.opacity = '1'; clearTimeout(toast._timer); toast._timer = setTimeout(() => { toast.style.opacity = '0'; }, 2200);
  };

  function renderThumbs(images) {
    if (!elThumbs) return;
    elThumbs.innerHTML = '';
    images.forEach((src, idx) => {
      const btn = document.createElement('button');
      btn.type = 'button';
      btn.className = 'rounded-md border border-slate-200 bg-white p-0.5 overflow-hidden';
      const img = document.createElement('img');
      img.src = src;
      img.alt = 'thumb-' + idx;
      img.className = 'w-full aspect-square object-contain';
      btn.appendChild(img);
      btn.addEventListener('click', function () {
        elImage.src = src;
      });
      elThumbs.appendChild(btn);
    });
  }

	  productGrid?.addEventListener('click', function (event) {
      const addButton = event.target.closest('.btn-add-cart');
      if (addButton) {
        addButton.disabled = true;
        fetch('{$basePath}/pages/products/cart-action', { method: 'POST', headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json', 'Content-Type': 'application/x-www-form-urlencoded' }, body: new URLSearchParams({ action: 'add', product_id: addButton.dataset.productId || '0', qty: '1', csrf_token: cartCsrf }) })
          .then(async (response) => ({ response, data: await response.json() }))
          .then(({ response, data }) => { if (!response.ok || !data.ok) throw new Error(data.message || 'Gagal menambah produk.'); const badge = document.getElementById('headerCartCount'); if (badge) { badge.textContent = String(data.cart_count); badge.classList.toggle('hidden', data.cart_count < 1); } showCartToast(data.message, true); })
          .catch((error) => showCartToast(error.message, false))
          .finally(() => { addButton.disabled = false; });
        return;
      }
      const button = event.target.closest('.btn-product-detail');
      if (!button) return;
      elName.textContent = button.dataset.name || '';
      elPrice.textContent = button.dataset.price || '';
      elStock.textContent = button.dataset.stock || '0';
      elCategory.textContent = button.dataset.category || '';
      const shortDesc = button.dataset.shortDescription || '';
      const fullDesc = button.dataset.fullDescription || shortDesc;
      elFullDesc.textContent = fullDesc;
      elImage.src = button.dataset.image || '';
      let images = [];
      try {
        const parsed = JSON.parse(button.dataset.images || '[]');
        if (Array.isArray(parsed)) images = parsed.filter(Boolean);
      } catch (e) {}
      if (!images.length && button.dataset.image) images = [button.dataset.image];
	      renderThumbs(images);
	      modal.classList.remove('hidden');
	      modal.classList.add('flex');
	      document.body.classList.add('overflow-hidden');
	  });

  if (productGrid && loadSentinel) {
    let currentPage = Number(loadSentinel.dataset.currentPage || 1);
    const totalPages = Number(loadSentinel.dataset.totalPages || 1);
    const totalItems = Number(loadSentinel.dataset.totalItems || 0);
    let loading = false;

    const updateLoadedCount = function () {
      const count = productGrid.querySelectorAll(':scope > article').length;
      if (loadedCount) loadedCount.textContent = String(count);
      return count;
    };

    const loadNextPage = async function () {
      if (loading || currentPage >= totalPages) return;
      loading = true;
      if (loadMessage) loadMessage.textContent = 'Memuat produk…';
      try {
        const url = new URL(window.location.href);
        url.searchParams.set('page', String(currentPage + 1));
        url.searchParams.set('infinite', '1');
        const response = await fetch(url.toString(), { headers: { 'X-Requested-With': 'XMLHttpRequest' } });
        if (!response.ok) throw new Error('HTTP ' + response.status);
        const html = await response.text();
        const documentNext = new DOMParser().parseFromString(html, 'text/html');
        const nextCards = Array.from(documentNext.querySelectorAll('#product-grid > article'));
        if (!nextCards.length) throw new Error('Tidak ada kartu produk pada batch berikutnya.');
        nextCards.forEach((card) => productGrid.appendChild(card));
        currentPage += 1;
        loadSentinel.dataset.currentPage = String(currentPage);
        const count = updateLoadedCount();
        if (loadMessage) {
          loadMessage.textContent = currentPage >= totalPages || count >= totalItems
            ? 'Semua produk sudah ditampilkan.'
            : 'Scroll untuk memuat produk berikutnya…';
        }
      } catch (error) {
        if (loadMessage) loadMessage.textContent = 'Gagal memuat. Scroll lagi untuk mencoba ulang.';
        console.error('Infinite product load failed:', error);
      } finally {
        loading = false;
        const sentinelTop = loadSentinel.getBoundingClientRect().top;
        if (currentPage < totalPages && sentinelTop <= window.innerHeight + 900) {
          window.setTimeout(loadNextPage, 80);
        }
      }
    };

    const observer = new IntersectionObserver((entries) => {
      if (entries.some((entry) => entry.isIntersecting)) loadNextPage();
    }, { rootMargin: '900px 0px' });
    observer.observe(loadSentinel);
  }
	
	  function closeModal() {
	    modal.classList.add('hidden');
	    modal.classList.remove('flex');
	    document.body.classList.remove('overflow-hidden');
	  }

  closeBtn?.addEventListener('click', closeModal);
  modal?.addEventListener('click', function (e) {
    if (e.target === modal) closeModal();
  });
});
</script>
HTML;
include __DIR__ . '/../../inc/footer.php';
exit;
