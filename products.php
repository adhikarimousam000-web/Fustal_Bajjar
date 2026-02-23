<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once "config/db.php";
include "includes/header.php";

/* ---------------------------
  Category Filter (safe)
---------------------------- */
$cat = trim($_GET["cat"] ?? "");
$cat = preg_replace("/[^a-zA-Z0-9 _-]/", "", $cat);

/* ---------------------------
  (OPTIONAL) Soft delete support
  If you DON'T have is_active column, set this to false.
---------------------------- */
$USE_IS_ACTIVE = false; // change to true only if you have is_active column

$where  = $USE_IS_ACTIVE ? "WHERE is_active=1" : "WHERE 1";
$params = [];
$types  = "";

if ($cat !== "") {
  $where .= " AND category = ?";
  $params[] = $cat;
  $types .= "s";
}

/* ---------------------------
  Fetch Categories (dynamic chips)
---------------------------- */
$catSql = $USE_IS_ACTIVE
  ? "SELECT DISTINCT category FROM products WHERE is_active=1 AND category<>'' ORDER BY category ASC"
  : "SELECT DISTINCT category FROM products WHERE category<>'' ORDER BY category ASC";

$catResult = $conn->query($catSql);
$categories = [];
if ($catResult) {
  while ($row = $catResult->fetch_assoc()) {
    $categories[] = $row["category"];
  }
}

/* ---------------------------
  Fetch Products
---------------------------- */
$sql = "SELECT *, (price - discount) AS final_price
        FROM products
        $where
        ORDER BY id DESC";

$stmt = $conn->prepare($sql);
if (!$stmt) {
  die("<p style='color:red;text-align:center;'>Prepare failed: " . htmlspecialchars($conn->error) . "</p>");
}

if ($types !== "") {
  $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$result = $stmt->get_result();
?>

<style>
  :root{
    --bg:#f5f7fb;
    --card:#fff;
    --text:#0f172a;
    --muted:#64748b;
    --line:#e5e7eb;

    --brand:#2563eb;
    --brand2:#6d28d9;
    --good:#16a34a;
    --bad:#dc2626;
    --hot:#f43f5e;
    --shadow: 0 18px 50px rgba(2,6,23,.08);
  }
  body{background:var(--bg) !important;}

  .wrap{max-width:1200px;margin:0 auto;padding:28px 16px;}
  .top{
    display:flex;justify-content:space-between;align-items:flex-end;
    gap:12px;flex-wrap:wrap;margin-bottom:14px;
  }
  .title{
    margin:0;font-size:26px;font-weight:900;color:var(--text);letter-spacing:.2px;
  }
  .subtitle{color:var(--muted);font-size:13px;margin-top:4px}
  .count{
    color:var(--muted);font-size:13px;background:#fff;border:1px solid var(--line);
    padding:8px 12px;border-radius:999px;
  }

  /* Chips */
  .chips{display:flex;gap:8px;flex-wrap:wrap;margin:16px 0 20px}
  .chip{
    padding:9px 14px;border-radius:999px;border:1px solid var(--line);
    text-decoration:none;color:var(--text);background:#fff;
    font-weight:800;font-size:13px;transition:.2s;
  }
  .chip:hover{transform:translateY(-2px);box-shadow:0 8px 20px rgba(2,6,23,.08);border-color:rgba(37,99,235,.25)}
  .chip.active{
    background:linear-gradient(135deg,var(--brand),var(--brand2));
    border-color:transparent;color:#fff;
  }

  /* Grid */
  .grid{display:grid;gap:18px;grid-template-columns:repeat(4,minmax(0,1fr))}
  @media(max-width:1000px){.grid{grid-template-columns:repeat(2,1fr)}}
  @media(max-width:520px){.grid{grid-template-columns:1fr}}

  /* Card */
  .card{
    background:var(--card);
    border:1px solid var(--line);
    border-radius:18px;
    overflow:hidden;
    box-shadow:0 6px 18px rgba(2,6,23,.05);
    transition:.25s;
    position:relative;
  }
  .card:hover{transform:translateY(-6px);box-shadow:var(--shadow);border-color:transparent}

  /* Discount badge */
  .badge{
    position:absolute;top:12px;left:12px;z-index:2;
    background:linear-gradient(135deg,#ff416c,#ff4b2b);
    color:#fff;font-weight:900;font-size:12px;
    padding:6px 10px;border-radius:999px;
    box-shadow:0 10px 20px rgba(255,75,43,.25);
  }

  /* Image */
  .imgbox{position:relative;padding-top:100%;background:#f1f5f9;overflow:hidden}
  .imgbox img{
    position:absolute;inset:0;width:100%;height:100%;object-fit:cover;
    transition:transform .45s ease;
  }
  .card:hover .imgbox img{transform:scale(1.06)}
  .noimg{
    position:absolute;inset:0;display:flex;align-items:center;justify-content:center;
    color:var(--muted);font-weight:700;font-size:13px;
    background:linear-gradient(135deg,#f5f7fa,#e4e8eb);
  }

  /* Content */
  .body{padding:14px 14px 16px}
  .name{
    font-size:15px;font-weight:900;color:var(--text);
    line-height:1.35;margin:2px 0 6px;
    display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;
    min-height:40px;
  }
  .meta{display:flex;gap:8px;flex-wrap:wrap;align-items:center;color:var(--muted);font-size:12px}
  .meta .dot{opacity:.6}

  .priceRow{display:flex;justify-content:space-between;align-items:center;margin-top:10px;gap:10px}
  .price{
    font-size:18px;font-weight:1000;color:var(--text);
  }
  .old{
    color:#94a3b8;text-decoration:line-through;font-size:12px;font-weight:800;margin-left:6px
  }

  .stock{
    margin-top:10px;font-size:12px;font-weight:900;
    display:flex;align-items:center;gap:7px;color:var(--muted);
  }
  .pill{
    width:8px;height:8px;border-radius:999px;background:var(--good);
    box-shadow:0 0 0 4px rgba(22,163,74,.12);
  }
  .low .pill{background:var(--bad);box-shadow:0 0 0 4px rgba(220,38,38,.12)}
  .low span{color:var(--bad)}

  .btn{
    margin-top:12px;
    display:flex;align-items:center;justify-content:center;
    width:100%;
    padding:11px 12px;border-radius:14px;
    text-decoration:none;font-weight:1000;font-size:13px;
    color:#fff;
    background:linear-gradient(135deg,var(--brand),var(--brand2));
    transition:.2s;
  }
  .btn:hover{transform:translateY(-2px);filter:brightness(.96)}
  .empty{
    text-align:center;padding:60px 20px;border-radius:18px;
    background:linear-gradient(135deg,#f5f7fa,#e4e8eb);
    color:var(--muted);
  }
</style>

<div class="wrap">

  <div class="top">
    <div>
      <h2 class="title"><?= $cat ? htmlspecialchars($cat) : "All Products" ?></h2>
      <div class="subtitle">
        <?= $cat ? "Showing only products in: ".htmlspecialchars($cat) : "Browse everything in the store" ?>
      </div>
    </div>
    <div class="count">
      <?= $result ? (int)$result->num_rows : 0 ?> items
    </div>
  </div>

  <!-- Filter chips (dynamic) -->
  <div class="chips">
    <a class="chip <?= $cat==="" ? "active" : "" ?>" href="products.php">All</a>
    <?php foreach($categories as $c): ?>
      <a class="chip <?= $cat===$c ? "active" : "" ?>" href="products.php?cat=<?= urlencode($c) ?>">
        <?= htmlspecialchars($c) ?>
      </a>
    <?php endforeach; ?>
  </div>

  <?php if(!$result): ?>
    <p style="color:red;text-align:center;">Query error: <?= htmlspecialchars($conn->error) ?></p>

  <?php elseif($result->num_rows == 0): ?>
    <div class="empty">
      <p style="font-size:18px;font-weight:900;margin-bottom:10px;">No products found.</p>
      <p style="margin-bottom:18px;">Try selecting another category.</p>
      <a class="btn" style="max-width:220px;margin:0 auto;" href="products.php">Back to All</a>
    </div>

  <?php else: ?>
    <div class="grid">
      <?php while($p = $result->fetch_assoc()): ?>
        <?php
          $price = (float)$p["price"];
          $discount = (float)$p["discount"];
          $final = (float)$p["final_price"];
          if ($final < 0) $final = 0;

          $stock = (int)$p["stock"];
          $isLow = $stock < 5;

          $discount_percent = ($price > 0 && $discount > 0) ? round(($discount / $price) * 100) : 0;

          $img = "";
          if (!empty($p["image"]) && $p["image"] !== "no-image.png" && file_exists("uploads/" . $p["image"])) {
            $img = "uploads/" . $p["image"];
          }
        ?>

        <div class="card">
          <?php if($discount_percent > 0): ?>
            <div class="badge">-<?= (int)$discount_percent ?>%</div>
          <?php endif; ?>

          <div class="imgbox">
            <?php if($img): ?>
              <img src="<?= htmlspecialchars($img) ?>" alt="<?= htmlspecialchars($p["name"]) ?>" loading="lazy">
            <?php else: ?>
              <div class="noimg">📷 No Image</div>
            <?php endif; ?>
          </div>

          <div class="body">
            <div class="name"><?= htmlspecialchars($p["name"]) ?></div>

            <div class="meta">
              <span><?= htmlspecialchars($p["category"]) ?></span>
              <span class="dot">•</span>
              <span>ID: <?= (int)$p["id"] ?></span>
            </div>

            <div class="priceRow">
              <div class="price">
                Rs <?= number_format($final, 0) ?>
                <?php if($discount > 0): ?>
                  <span class="old">Rs <?= number_format($price, 0) ?></span>
                <?php endif; ?>
              </div>
            </div>

            <div class="stock <?= $isLow ? "low" : "" ?>">
              <div class="pill"></div>
              <span><?= $isLow ? "Low stock" : "In stock" ?></span>
              <span style="margin-left:auto;"><?= $stock ?> units</span>
            </div>

            <a class="btn" href="product.php?id=<?= (int)$p["id"] ?>">View Details</a>
          </div>
        </div>

      <?php endwhile; ?>
    </div>
  <?php endif; ?>

</div>

<?php include "includes/footer.php"; ?>