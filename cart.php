<?php
require_once "config/db.php";
require_once "includes/user_auth.php";

$uid = $_SESSION["user_id"];
$msg = "";

// ✅ Remove item (must happen BEFORE header output)
if(isset($_GET["remove"])){
  $cid = (int)$_GET["remove"];
  $stmt = $conn->prepare("DELETE FROM cart WHERE id=? AND user_id=?");
  $stmt->bind_param("ii",$cid,$uid);
  $stmt->execute();
  header("Location: cart.php");
  exit;
}

// ✅ Update quantities (also safe before header output)
if($_SERVER["REQUEST_METHOD"] === "POST" && isset($_POST["update_cart"])){
  foreach($_POST["qty"] as $cartId => $qty){
    $cartId = (int)$cartId;
    $qty = max(1, (int)$qty);

    $stmt = $conn->prepare("UPDATE cart SET qty=? WHERE id=? AND user_id=?");
    $stmt->bind_param("iii",$qty,$cartId,$uid);
    $stmt->execute();
  }
  $msg = "<div class='success-message'>✓ Cart updated successfully</div>";
}

$sql = "
SELECT c.id as cart_id, c.qty, c.size,
       p.id as product_id, p.name, p.image,
       (p.price - p.discount) as price
FROM cart c
JOIN products p ON p.id = c.product_id
WHERE c.user_id=?
ORDER BY c.id DESC
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i",$uid);
$stmt->execute();
$items = $stmt->get_result();

$subtotal = 0;

// ✅ NOW include header (after redirects are done)
include "includes/header.php";
?>

<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Shopping Cart</title>
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

  <style>
    /* ✅ keep your UI code here (same as before) */
    body{
      font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
      background:
        radial-gradient(1100px 560px at 10% 10%, rgba(37,99,235,.18), transparent 60%),
        radial-gradient(900px 520px at 90% 0%, rgba(109,40,217,.16), transparent 55%),
        #f4f7fb;
      color:#0f172a;
    }
    .cart-wrap{max-width:1200px;margin:0 auto;padding:28px 16px 60px;}
    .success-message{
      margin: 14px 0;
      border-radius: 16px;
      padding: 12px 14px;
      background: rgba(22,163,74,.10);
      border: 1px solid rgba(22,163,74,.20);
      color: #065f46;
      font-weight: 900;
    }
    /* (You can paste your full professional CSS here) */
  </style>
</head>

<body>
  <div class="cart-wrap">

    <?= $msg ?>

    <?php if($items->num_rows == 0): ?>
      <div style="padding:30px;background:#fff;border-radius:18px;border:1px solid #e5e7eb;text-align:center;">
        <div style="font-size:40px;margin-bottom:10px;color:#64748b;"><i class="fa-solid fa-bag-shopping"></i></div>
        <h3 style="font-weight:1000;margin-bottom:6px;">Your cart is empty</h3>
        <p style="color:#64748b;font-weight:800;margin-bottom:16px;">Add products to continue.</p>
        <a href="products.php" style="display:inline-flex;gap:10px;align-items:center;padding:12px 16px;border-radius:16px;background:linear-gradient(135deg,#2563eb,#6d28d9);color:#fff;text-decoration:none;font-weight:1000;">
          <i class="fa-solid fa-bolt"></i> Shop Now
        </a>
      </div>

    <?php else: ?>

      <form method="POST">
        <table style="width:100%;border-collapse:collapse;background:#fff;border-radius:18px;overflow:hidden;border:1px solid #e5e7eb;">
          <thead>
            <tr style="background:#f8fafc;">
              <th style="padding:14px;text-align:left;">Product</th>
              <th style="padding:14px;text-align:left;">Size</th>
              <th style="padding:14px;text-align:left;">Price</th>
              <th style="padding:14px;text-align:left;">Qty</th>
              <th style="padding:14px;text-align:left;">Total</th>
              <th style="padding:14px;text-align:right;"></th>
            </tr>
          </thead>
          <tbody>
            <?php while($it = $items->fetch_assoc()):
              $line = $it["price"] * $it["qty"];
              $subtotal += $line;
            ?>
              <tr>
                <td style="padding:14px;">
                  <a href="product.php?id=<?= $it["product_id"] ?>" style="font-weight:1000;color:#0f172a;text-decoration:none;">
                    <?= htmlspecialchars($it["name"]) ?>
                  </a>
                </td>
                <td style="padding:14px;"><?= htmlspecialchars($it["size"]) ?></td>
                <td style="padding:14px;">Rs <?= number_format($it["price"],0) ?></td>
                <td style="padding:14px;">
                  <input type="number" name="qty[<?= $it["cart_id"] ?>]" value="<?= (int)$it["qty"] ?>" min="1" required>
                </td>
                <td style="padding:14px;">Rs <?= number_format($line,0) ?></td>
                <td style="padding:14px;text-align:right;">
                  <!-- ✅ Remove button works -->
                  <a href="cart.php?remove=<?= $it["cart_id"] ?>"
                     onclick="return confirm('Remove this item from your cart?')"
                     style="display:inline-flex;align-items:center;justify-content:center;width:42px;height:42px;border-radius:14px;border:1px solid rgba(239,68,68,.25);background:rgba(239,68,68,.10);color:#b91c1c;text-decoration:none;">
                    <i class="fa-solid fa-xmark"></i>
                  </a>
                </td>
              </tr>
            <?php endwhile; ?>
          </tbody>
        </table>

        <div style="margin-top:12px;text-align:right;">
          <button type="submit" name="update_cart"
                  style="padding:12px 16px;border-radius:16px;background:#0f172a;color:#fff;border:1px solid #0f172a;font-weight:1000;cursor:pointer;">
            <i class="fa-solid fa-arrows-rotate"></i> Update Cart
          </button>
        </div>
      </form>

      <?php
        $delivery = 100;
        $total = $subtotal + $delivery;
      ?>

      <div style="margin-top:16px;padding:16px;background:#fff;border-radius:18px;border:1px solid #e5e7eb;">
        <div style="display:aflex;justify-content:space-between;font-weight:900;">
          <span>Total</span>
          <span>Rs <?= number_format($total,0) ?></span>
        </div>
        <a href="checkout.php"
           style="margin-top:12px;display:flex;justify-content:center;gap:10px;align-items:center;padding:14px;border-radius:18px;background:linear-gradient(135deg,#2563eb,#6d28d9);color:#fff;text-decoration:none;font-weight:1000;">
          <i class="fa-solid fa-lock"></i> Proceed to Checkout
        </a>
      </div>

    <?php endif; ?>

  </div>

  <?php include "includes/footer.php"; ?>
</body>
</html>