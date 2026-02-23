<?php
require_once "config/db.php";
require_once "includes/user_auth.php";
include "includes/header.php";

$uid = (int)$_SESSION["user_id"];

// CSRF token
if (empty($_SESSION["csrf_token"])) {
  $_SESSION["csrf_token"] = bin2hex(random_bytes(16));
}
$csrf = $_SESSION["csrf_token"];

$success_msg = "";
$error_msg = "";

/**
 * Cancel Order (only pending/processing)
 * - sets orders.status = cancelled
 * - removes items of that order from user's cart
 */
if ($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["cancel_order"])) {
  $order_id = isset($_POST["order_id"]) ? (int)$_POST["order_id"] : 0;
  $token = $_POST["csrf_token"] ?? "";

  if (!$order_id || !$token || !hash_equals($_SESSION["csrf_token"], $token)) {
    $error_msg = "Invalid request. Please refresh and try again.";
  } else {

    // Check if order belongs to this user + cancellable
    $check = $conn->prepare("SELECT status FROM orders WHERE id=? AND user_id=? LIMIT 1");
    $check->bind_param("ii", $order_id, $uid);
    $check->execute();
    $res = $check->get_result();
    $row = $res->fetch_assoc();

    if (!$row) {
      $error_msg = "Order not found.";
    } else {
      $currentStatus = strtolower(trim($row["status"]));

      if (!in_array($currentStatus, ["pending", "processing"])) {
        $error_msg = "This order cannot be cancelled now.";
      } else {

        // Begin transaction
        $conn->begin_transaction();

        try {
          // Update status to cancelled
          $up = $conn->prepare("UPDATE orders SET status='cancelled' WHERE id=? AND user_id=?");
          $up->bind_param("ii", $order_id, $uid);
          $up->execute();

          // Remove ordered products from user's cart (if exists)
          // cart table assumed: cart(user_id, product_id)
          $del = $conn->prepare("
            DELETE c FROM cart c
            JOIN order_items oi ON oi.product_id = c.product_id
            WHERE c.user_id=? AND oi.order_id=?
          ");
          $del->bind_param("ii", $uid, $order_id);
          $del->execute();

          $conn->commit();
          $success_msg = "Order #{$order_id} cancelled successfully ✅";

        } catch (Exception $e) {
          $conn->rollback();
          $error_msg = "Failed to cancel. Try again.";
        }
      }
    }
  }
}

// Fetch orders
$stmt = $conn->prepare("SELECT * FROM orders WHERE user_id=? ORDER BY id DESC");
$stmt->bind_param("i", $uid);
$stmt->execute();
$orders = $stmt->get_result();
?>

<style>
/* =========================
   PRO ECOMMERCE UI (Orders)
   ========================= */
:root{
  --bg:#f6f8fc;
  --card: rgba(255,255,255,.92);
  --cardSolid:#ffffff;

  --text:#0f172a;
  --muted:#64748b;
  --line:#e5e7eb;

  --brand:#2563eb;
  --brand2:#6d28d9;

  --shadow: 0 18px 55px rgba(2,6,23,.08);
  --shadow2: 0 12px 30px rgba(2,6,23,.10);

  --radius2: 24px;
  --max: 1180px;
}
*{ box-sizing:border-box; }
body{
  background:
    radial-gradient(1200px 500px at 15% -10%, rgba(37,99,235,.14), transparent 55%),
    radial-gradient(900px 380px at 90% 0%, rgba(109,40,217,.10), transparent 45%),
    var(--bg) !important;
  color: var(--text);
}
.wrap{
  max-width: var(--max);
  margin: 26px auto;
  padding: 0 16px 28px;
  animation: in .25s ease both;
}
@keyframes in{from{opacity:0;transform:translateY(8px)}to{opacity:1;transform:translateY(0)}}
.head{
  display:flex;
  align-items:flex-end;
  justify-content:space-between;
  gap: 14px;
  margin-bottom: 16px;
}
.title{
  display:flex;
  align-items:center;
  gap: 12px;
}
.title .ic{
  width:52px;height:52px;border-radius: 18px;
  display:flex;align-items:center;justify-content:center;
  background: linear-gradient(135deg, rgba(37,99,235,.16), rgba(109,40,217,.12));
  border: 1px solid rgba(37,99,235,.18);
  color: var(--brand);
  box-shadow: 0 14px 28px rgba(2,6,23,.08);
  font-size: 22px;
}
h2{ margin:0; font-size: 24px; font-weight: 1000; letter-spacing: -.4px; color: var(--text); }
.sub{ margin-top: 4px; color: var(--muted); font-weight: 800; font-size: 13.5px; }

.alert{
  margin: 0 0 14px;
  padding: 12px 14px;
  border-radius: 14px;
  font-weight: 900;
  display:flex;
  align-items:center;
  gap: 10px;
  box-shadow: 0 10px 24px rgba(2,6,23,.06);
}
.alert.success{ background: rgba(22,163,74,.10); border: 1px solid rgba(22,163,74,.22); color:#166534; }
.alert.error{ background: rgba(239,68,68,.10); border: 1px solid rgba(239,68,68,.22); color:#7f1d1d; }

.empty{
  background: var(--card);
  border: 1px solid rgba(226,232,240,.98);
  border-radius: var(--radius2);
  padding: 56px 18px;
  text-align:center;
  box-shadow: var(--shadow2);
}
.empty .big{
  width: 78px; height: 78px; border-radius: 26px;
  margin: 0 auto 14px;
  display:flex; align-items:center; justify-content:center;
  background: linear-gradient(135deg, rgba(37,99,235,.16), rgba(109,40,217,.12));
  border: 1px solid rgba(37,99,235,.18);
  font-size: 30px;
}
.empty h3{ margin: 0 0 8px; color: var(--text); font-weight: 1000; letter-spacing: -.2px; }
.empty p{ margin: 0; color: var(--muted); font-weight: 800; }
.btns{ display:flex; gap: 12px; justify-content:center; flex-wrap: wrap; margin-top: 16px; }
.btn{
  display:inline-flex; align-items:center; justify-content:center; gap: 10px;
  padding: 12px 16px; border-radius: 14px; text-decoration:none;
  font-weight: 1000; border: 1px solid rgba(226,232,240,.95);
  transition: transform .15s ease, box-shadow .15s ease, background .15s ease;
  min-width: 200px;
}
.btn-primary{
  background: linear-gradient(135deg, var(--brand), var(--brand2));
  color: #fff; border-color: transparent;
  box-shadow: 0 16px 35px rgba(37,99,235,.18);
}
.btn-primary:hover{ transform: translateY(-2px); box-shadow: 0 20px 45px rgba(37,99,235,.22); }
.btn-ghost{ background: rgba(255,255,255,.95); color: var(--text); }
.btn-ghost:hover{ transform: translateY(-2px); box-shadow: var(--shadow2); }

.list{ display:grid; gap: 14px; }

.order{
  background: var(--card);
  border: 1px solid rgba(226,232,240,.98);
  border-radius: var(--radius2);
  overflow:hidden;
  box-shadow: var(--shadow);
}
.order-top{
  padding: 14px 16px;
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap: 12px;
  border-bottom: 1px solid rgba(226,232,240,.92);
  background: linear-gradient(180deg, #ffffff, #f8fafc);
}
.left{ display:flex; flex-direction:column; gap: 3px; }
.left .oid{ font-weight: 1000; color: var(--text); font-size: 15px; }
.left .date{ font-size: 12.5px; color: var(--muted); font-weight: 850; }

.badge{
  display:inline-flex; align-items:center; gap: 8px;
  padding: 8px 12px; border-radius: 999px;
  font-size: 12px; font-weight: 1000;
  border: 1px solid transparent;
  text-transform: capitalize; letter-spacing: .2px; white-space: nowrap;
}
.badge::before{ content:""; width:8px; height:8px; border-radius:999px; background: currentColor; opacity:.9; }
.badge.pending{ background: rgba(245,158,11,.12); color:#92400e; border-color: rgba(245,158,11,.20); }
.badge.processing{ background: rgba(14,165,233,.12); color:#075985; border-color: rgba(14,165,233,.20); }
.badge.shipped{ background: rgba(99,102,241,.12); color:#3730a3; border-color: rgba(99,102,241,.20); }
.badge.delivered{ background: rgba(22,163,74,.12); color:#166534; border-color: rgba(22,163,74,.20); }
.badge.cancelled{ background: rgba(239,68,68,.12); color:#7f1d1d; border-color: rgba(239,68,68,.20); }

.order-mid{
  padding: 16px;
  display:grid;
  grid-template-columns: 1.6fr .7fr;
  gap: 14px;
}
.side{ display:grid; gap: 14px; }

.box{
  background: var(--cardSolid);
  border: 1px solid rgba(226,232,240,.98);
  border-radius: 16px;
  padding: 14px;
}
.k{
  font-size: 11.5px;
  color: var(--muted);
  font-weight: 900;
  text-transform: uppercase;
  letter-spacing: .7px;
  margin-bottom: 7px;
}
.v{ font-size: 15px; font-weight: 1000; color: var(--text); }
.money{ font-size: 18px; letter-spacing: -.2px; }
.money small{ color: var(--muted); font-weight: 900; margin-left: 6px; font-size: 12px; }

.paypill{
  display:inline-flex; align-items:center;
  padding: 7px 11px; border-radius: 999px;
  background: rgba(15,23,42,.06);
  border: 1px solid rgba(15,23,42,.10);
  font-size: 12px; font-weight: 1000;
  color: #0f172a;
}

.discount{ color:#166534; }
.discount small{ color: var(--muted); font-weight: 900; margin-left: 6px; font-size: 12px; }

.items{ display:flex; flex-direction:column; gap: 10px; margin-top: 10px; }
.item{
  display:flex; align-items:center; gap: 12px;
  padding: 11px 12px;
  border-radius: 16px;
  border: 1px solid rgba(226,232,240,.92);
  background: #fff;
  transition: transform .12s ease, box-shadow .12s ease;
}
.item:hover{ transform: translateY(-1px); box-shadow: 0 14px 26px rgba(2,6,23,.08); }
.item img{
  width: 64px; height: 64px;
  border-radius: 14px; object-fit: cover;
  border: 1px solid rgba(226,232,240,1);
}
.item .name{ font-weight: 1000; color: var(--text); line-height: 1.2; }
.item .meta{ margin-top: 4px; font-size: 12px; color: var(--muted); font-weight: 850; }
.item .qty{
  margin-left:auto;
  font-weight: 1000;
  color: #0f172a;
  background: rgba(37,99,235,.08);
  border: 1px solid rgba(37,99,235,.14);
  padding: 7px 11px;
  border-radius: 999px;
  font-size: 12px;
  white-space: nowrap;
}

.order-bottom{
  padding: 13px 16px 16px;
  border-top: 1px solid rgba(226,232,240,.92);
  display:flex;
  align-items:center;
  justify-content:space-between;
  gap: 12px;
}
.smallnote{ font-size: 12.5px; color: var(--muted); font-weight: 850; }

.btn-cancel{
  display:inline-flex; align-items:center; justify-content:center; gap: 8px;
  padding: 10px 14px;
  border-radius: 14px;
  border: 1px solid rgba(239,68,68,.28);
  background: rgba(239,68,68,.10);
  color: #7f1d1d;
  font-weight: 1000;
  cursor:pointer;
  transition: transform .15s ease, box-shadow .15s ease, opacity .15s ease, background .15s ease;
}
.btn-cancel:hover{ transform: translateY(-1px); box-shadow: 0 14px 28px rgba(239,68,68,.12); background: rgba(239,68,68,.13); }
.btn-cancel:disabled{ opacity: .45; cursor:not-allowed; transform:none; box-shadow:none; }

@media(max-width: 980px){
  .order-mid{ grid-template-columns: 1fr; }
  .side{ grid-template-columns: 1fr 1fr; }
}
@media(max-width: 720px){
  h2{ font-size: 22px; }
  .side{ grid-template-columns: 1fr; }
  .order-bottom{ flex-direction: column; align-items: stretch; }
  .btn-cancel{ width:100%; }
}
</style>

<div class="wrap">

  <?php if ($success_msg): ?>
    <div class="alert success">✅ <?= htmlspecialchars($success_msg) ?></div>
  <?php endif; ?>

  <?php if ($error_msg): ?>
    <div class="alert error">⚠️ <?= htmlspecialchars($error_msg) ?></div>
  <?php endif; ?>

  <?php if(isset($_GET["success"])): ?>
    <div class="alert success">✅ Order placed successfully</div>
  <?php endif; ?>

  <div class="head">
    <div class="title">
      <div class="ic">🧾</div>
      <div>
        <h2>My Orders</h2>
        <div class="sub">See what you ordered, quantities, and track the status</div>
      </div>
    </div>
  </div>

  <?php if($orders->num_rows == 0): ?>
    <div class="empty">
      <div class="big">📦</div>
      <h3>No orders found</h3>
      <p>Start shopping and your orders will appear here.</p>

      <div class="btns">
        <a class="btn btn-primary" href="products.php">🛍️ Shop Now</a>
        <a class="btn btn-ghost" href="index.php">🏠 Go to Home</a>
      </div>
    </div>

  <?php else: ?>
    <div class="list">
      <?php while($o = $orders->fetch_assoc()):
        $oid = (int)$o["id"];
        $status = strtolower(trim($o["status"]));

        $badgeClass = "pending";
        if($status === "processing") $badgeClass = "processing";
        else if($status === "shipped") $badgeClass = "shipped";
        else if($status === "delivered") $badgeClass = "delivered";
        else if($status === "cancelled") $badgeClass = "cancelled";

        $dateText = $o["created_at"];
        $ts = strtotime($o["created_at"]);
        if($ts) $dateText = date("M d, Y • h:i A", $ts);

        // IMPORTANT:
        // Discount must be EXACTLY like index.php (admin-set discount on products).
        // Assumption: products.discount is percentage (0-100).
        // Discounted price = price - (price * discount/100)

        $it = $conn->prepare("
          SELECT oi.qty, p.name, p.image, p.price, p.discount
          FROM order_items oi
          JOIN products p ON p.id = oi.product_id
          WHERE oi.order_id = ?
        ");
        $it->bind_param("i", $oid);
        $it->execute();
        $items = $it->get_result();

        // Read items once into array and calculate totals using product discount
        $itemsArr = [];
        $subtotal = 0;        // total without discount
        $discountAmount = 0;  // total discount
        $finalTotal = 0;      // total after discount

        while($tmp = $items->fetch_assoc()){
          $itemsArr[] = $tmp;

          $qty = (int)$tmp["qty"];
          $price = (float)$tmp["price"];
          $disc = (float)$tmp["discount"]; // % discount from admin

          $lineSubtotal = $price * $qty;
          $lineDiscount = 0;

          if($disc > 0){
            $lineDiscount = ($price * ($disc/100)) * $qty;  // EXACT percent discount
          }

          $subtotal += $lineSubtotal;
          $discountAmount += $lineDiscount;
        }

        $finalTotal = max(0, $subtotal - $discountAmount);

        $canCancel = in_array($status, ["pending","processing"]);
      ?>
        <div class="order">

          <div class="order-top">
            <div class="left">
              <div class="oid">Order #<?= $oid ?></div>
              <div class="date"><?= htmlspecialchars($dateText) ?></div>
            </div>
            <span class="badge <?= $badgeClass ?>"><?= htmlspecialchars($o["status"]) ?></span>
          </div>

          <div class="order-mid">

            <div class="box">
              <div class="k">Products</div>
              <div class="items">
                <?php if(count($itemsArr) == 0): ?>
                  <div class="meta">No items found for this order.</div>
                <?php else: ?>
                  <?php foreach($itemsArr as $p):
                    $imgPath = "";
                    if(!empty($p["image"]) && file_exists("uploads/" . $p["image"])) {
                      $imgPath = "uploads/" . $p["image"];
                    } else {
                      $imgPath = "assets/no-image.png";
                    }

                    $price = (float)$p["price"];
                    $disc  = (float)$p["discount"];
                    $finalPrice = $price;
                    if($disc > 0){
                      $finalPrice = $price - ($price * ($disc/100)); // same as index.php
                    }
                  ?>
                    <div class="item">
                      <img src="<?= htmlspecialchars($imgPath) ?>" alt="product">
                      <div>
                        <div class="name"><?= htmlspecialchars($p["name"]) ?></div>
                        <div class="meta">
                          <?php if($disc > 0): ?>
                            <span style="text-decoration:line-through; opacity:.75;">Rs <?= number_format($price,0) ?></span>
                            &nbsp;•&nbsp;
                            <strong>Rs <?= number_format($finalPrice,0) ?></strong>
                            &nbsp;•&nbsp; <?= $disc ?>% OFF
                          <?php else: ?>
                            <strong>Rs <?= number_format($price,0) ?></strong>
                          <?php endif; ?>
                        </div>
                      </div>
                      <div class="qty">Qty: <?= (int)$p["qty"] ?></div>
                    </div>
                  <?php endforeach; ?>
                <?php endif; ?>
              </div>
            </div>

            <div class="side">
              <div class="box">
                <div class="k">Subtotal</div>
                <div class="v money">Rs <?= number_format($subtotal, 0) ?> <small>NPR</small></div>
              </div>

              <div class="box">
                <div class="k">Discount</div>
                <div class="v money discount">- Rs <?= number_format($discountAmount, 0) ?> <small>NPR</small></div>
              </div>

              <div class="box">
                <div class="k">Total</div>
                <div class="v money">Rs <?= number_format($finalTotal, 0) ?> <small>NPR</small></div>
              </div>

              <div class="box">
                <div class="k">Payment</div>
                <div class="v">
                  <span class="paypill"><?= htmlspecialchars(ucfirst($o["payment_method"])) ?></span>
                </div>
              </div>
            </div>

          </div>

          <div class="order-bottom">
            <div class="smallnote">
              <?php if($canCancel): ?>
                You can cancel this order while it is Pending/Processing.
              <?php else: ?>
                Cancellation is not available for this status.
              <?php endif; ?>
            </div>

            <form method="POST" onsubmit="return confirm('Cancel Order #<?= $oid ?>?');" style="margin:0;">
              <input type="hidden" name="order_id" value="<?= $oid ?>">
              <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($csrf) ?>">
              <button class="btn-cancel" type="submit" name="cancel_order" <?= $canCancel ? "" : "disabled" ?>>
                ❌ Cancel Order
              </button>
            </form>
          </div>

        </div>
      <?php endwhile; ?>
    </div>
  <?php endif; ?>

</div>