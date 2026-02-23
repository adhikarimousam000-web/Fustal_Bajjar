<?php
require_once "config/db.php";
include "includes/header.php";

$id = (int)($_GET["id"] ?? 0);

$stmt = $conn->prepare("SELECT *, (price-discount) AS final_price FROM products WHERE id=?");
$stmt->bind_param("i",$id);
$stmt->execute();
$p = $stmt->get_result()->fetch_assoc();

if(!$p){
  echo "<div class='wrap'><div class='alert error'>Product not found ❌</div></div>";
  include "includes/footer.php";
  exit;
}

$msg = "";

// Prepare sizes array from DB (CSV like "39,40,41")
$sizesCsv = trim($p["sizes"] ?? "");
$sizes = array_values(array_filter(array_map("trim", explode(",", $sizesCsv))));

// Add to cart
if($_SERVER["REQUEST_METHOD"] === "POST"){
  if(!isset($_SESSION["user_id"])){
    header("Location: login.php");
    exit;
  }

  $uid = (int)$_SESSION["user_id"];
  $size = trim($_POST["size"] ?? "");
  $qty = max(1, (int)($_POST["qty"] ?? 1));

  // validate size
  if ($size === "" || (!empty($sizes) && !in_array($size, $sizes, true))) {
    $msg = "<div class='alert error'>Please select a valid size.</div>";
  } else {
    // if same product+size exists -> update qty
    $check = $conn->prepare("SELECT id, qty FROM cart WHERE user_id=? AND product_id=? AND size=?");
    $check->bind_param("iis",$uid,$id,$size);
    $check->execute();
    $existing = $check->get_result()->fetch_assoc();

    if($existing){
      $newQty = (int)$existing["qty"] + $qty;
      $up = $conn->prepare("UPDATE cart SET qty=? WHERE id=?");
      $up->bind_param("ii",$newQty,$existing["id"]);
      $up->execute();
    } else {
      $ins = $conn->prepare("INSERT INTO cart(user_id,product_id,qty,size) VALUES(?,?,?,?)");
      $ins->bind_param("iiis",$uid,$id,$qty,$size);
      $ins->execute();
    }

    $msg = "<div class='alert ok'>Added to cart ✅ <a class='link' href='cart.php'>Go to Cart</a></div>";
  }
}

// image path
$img = (!empty($p["image"]) && $p["image"] !== "no-image.png") ? "uploads/" . $p["image"] : "";
$final = (float)$p["final_price"];
if($final < 0) $final = 0;


// Modified query to get only 4 products for the homepage
$result = $conn->query("SELECT *, (price - discount) AS final_price FROM products ORDER BY id DESC LIMIT 10");

?>

<style>
  .wrap{max-width:1050px;margin:auto;padding:16px;}
  .alert{padding:10px 12px;border-radius:12px;border:1px solid #e5e7eb;margin:12px 0;}
  .alert.ok{background:#ecfdf5;border-color:#bbf7d0;color:#065f46;}
  .alert.error{background:#fff1f2;border-color:#fecdd3;color:#9f1239;}
  .link{color:#0b63ce;font-weight:800;text-decoration:none}
  .link:hover{text-decoration:underline}

  .grid{display:grid;grid-template-columns:1.1fr .9fr;gap:16px;align-items:start;}
  .card{background:#fff;border:1px solid #e5e7eb;border-radius:16px;padding:14px;}
  .imgBox{border-radius:16px;overflow:hidden;border:1px solid #e5e7eb;background:#f8fafc;}
  .imgBox img{width:100%;height:420px;object-fit:cover;display:block;}
  .noimg{height:420px;display:flex;align-items:center;justify-content:center;color:#94a3b8;}
  .title{margin:0;font-size:26px;line-height:1.2}
  .muted{color:#6b7280;font-size:13px}
  .price{font-size:20px;font-weight:900;margin-top:8px}
  .old{color:#9ca3af;text-decoration:line-through;margin-left:8px;font-weight:600}
  .pill{display:inline-block;padding:5px 10px;border:1px solid #e5e7eb;border-radius:999px;font-size:12px;background:#fff;margin-top:8px}
  .row{display:grid;grid-template-columns:1fr 1fr;gap:10px;margin-top:12px;}
  .input{width:100%;padding:11px;border:1px solid #e5e7eb;border-radius:12px;box-sizing:border-box;}
  .btn{width:100%;padding:12px;border:none;border-radius:12px;background:#111827;color:#fff;font-weight:900;cursor:pointer;margin-top:10px}
  .btn:hover{opacity:.92}
  .desc{white-space:pre-wrap;line-height:1.55;color:#111827}

  @media(max-width:900px){.grid{grid-template-columns:1fr}.imgBox img,.noimg{height:320px}}
</style>

<div class="wrap">

  <?= $msg ?>

  <div class="grid">
    <!-- LEFT: IMAGE -->
    <div class="card">
      <div class="imgBox">
        <?php if($img): ?>
          <img src="<?= htmlspecialchars($img) ?>" alt="product image">
        <?php else: ?>
          <div class="noimg">No Image</div>
        <?php endif; ?>
      </div>
    </div>

    <!-- RIGHT: DETAILS + CART -->
    <div class="card">
      <h2 class="title"><?= htmlspecialchars($p["name"]) ?></h2>
      <div class="muted">Category: <b><?= htmlspecialchars($p["category"]) ?></b></div>

      <div class="price">
        Rs <?= number_format($final, 0) ?>
        <?php if((float)$p["discount"] > 0): ?>
          <span class="old">Rs <?= number_format((float)$p["price"], 0) ?></span>
        <?php endif; ?>
      </div>

      <div class="pill">Stock: <?= (int)$p["stock"] ?></div>

      <div style="margin-top:12px;">
        <div class="muted" style="margin-bottom:6px;">Description</div>
        <div class="desc"><?= htmlspecialchars($p["description"] ?? "") ?></div>
      </div>

      <form method="POST" style="margin-top:14px;">
        <div class="row">
          <div>
            <label class="muted">Select Size</label>
            <?php if(count($sizes) > 0): ?>
              <select class="input" name="size" required>
                <option value="">-- Choose size --</option>
                <?php foreach($sizes as $s): ?>
                  <option value="<?= htmlspecialchars($s) ?>"><?= htmlspecialchars($s) ?></option>
                <?php endforeach; ?>
              </select>
            <?php else: ?>
              <!-- fallback if no sizes saved -->
              <input class="input" name="size" placeholder="Size (ex: 40 or M)" required>
            <?php endif; ?>
          </div>

          <div>
            <label class="muted">Quantity</label>
            <input class="input" type="number" name="qty" value="1" min="1" required>
          </div>
        </div>

        <button class="btn" type="submit">Add to Cart</button>
        <div class="muted" style="margin-top:8px;">Cash on Delivery available.</div>
      </form>

    </div>
  </div>
</div>

<?php include "includes/footer.php"; ?>