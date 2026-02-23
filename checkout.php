<?php ob_start(); ?>
<?php
require_once "config/db.php";
require_once "includes/user_auth.php";
// include "includes/header.php";

$uid = $_SESSION["user_id"];
$msg = "";

/* =========================================================
   eSewa CONFIG (EDIT THESE)
   ========================================================= */
$ESEWA_ENV = "uat"; // "uat" (testing) or "prod" (live)
$ESEWA_PRODUCT_CODE = "EPAYTEST";             // your merchant product/service code
$ESEWA_SECRET_KEY   = "8gBm/:&EnhH.1/q";      // replace with your real key in prod

$ESEWA_FORM_URL = ($ESEWA_ENV === "prod")
  ? "https://epay.esewa.com.np/api/epay/main/v2/form"
  : "https://rc-epay.esewa.com.np/api/epay/main/v2/form";

$ESEWA_STATUS_URL = ($ESEWA_ENV === "prod")
  ? "https://epay.esewa.com.np/api/epay/transaction/status/"
  : "https://uat.esewa.com.np/api/epay/transaction/status/";

/* Helpers */
function esewa_signature($total_amount, $transaction_uuid, $product_code, $secret_key){
  $message = "total_amount={$total_amount},transaction_uuid={$transaction_uuid},product_code={$product_code}";
  $hash = hash_hmac("sha256", $message, $secret_key, true);
  return base64_encode($hash);
}
function http_get_json($url){
  $ctx = stream_context_create(["http" => ["timeout" => 10]]);
  $raw = @file_get_contents($url, false, $ctx);
  if($raw === false) return null;
  $j = json_decode($raw, true);
  return is_array($j) ? $j : null;
}

/* =========================================================
   LOAD CART
   ========================================================= */
$sql = "
SELECT c.id as cart_id, c.qty, c.size,
       p.id as product_id, p.name,
       (p.price - p.discount) as price,
       p.stock
FROM cart c
JOIN products p ON p.id = c.product_id
WHERE c.user_id=?
";
$stmt = $conn->prepare($sql);
$stmt->bind_param("i",$uid);
$stmt->execute();
$cartItems = $stmt->get_result();

if($cartItems->num_rows == 0){
  echo "<p>Your cart is empty.</p>";
  include "includes/footer.php";
  exit;
}

$items = [];
$subtotal = 0;
while($row = $cartItems->fetch_assoc()){
  $items[] = $row;
  $subtotal += $row["price"] * $row["qty"];
}

$delivery = 100;
$total = $subtotal + $delivery;

/* =========================================================
   eSewa CALLBACK HANDLER (SUCCESS/FAIL) - SAME FILE
   ========================================================= */
if(isset($_GET["esewa"]) && ($_GET["esewa"] === "success" || $_GET["esewa"] === "failure")){
  $esewaMode = $_GET["esewa"];

  $dataB64 = $_GET["data"] ?? "";
  $decoded = null;

  if($dataB64 !== ""){
    $json = base64_decode($dataB64, true);
    if($json !== false){
      $decoded = json_decode($json, true);
    }
  }

  $txn_uuid = is_array($decoded) ? ($decoded["transaction_uuid"] ?? "") : "";
  $status   = is_array($decoded) ? ($decoded["status"] ?? "") : "";
  $txn_code = is_array($decoded) ? ($decoded["transaction_code"] ?? "") : "";
  $t_amount = is_array($decoded) ? ($decoded["total_amount"] ?? "") : "";

  if($txn_uuid !== "" && strpos($txn_uuid, "ORDER-") === 0){
    $order_id = (int)str_replace("ORDER-","",$txn_uuid);

    if($esewaMode === "success"){
      $checkUrl = $ESEWA_STATUS_URL . "?product_code=" . urlencode($ESEWA_PRODUCT_CODE)
                . "&total_amount=" . urlencode($t_amount)
                . "&transaction_uuid=" . urlencode($txn_uuid);

      $verify = http_get_json($checkUrl);

      $ok = false;
      if(is_array($verify) && isset($verify["status"])){
        if(strtoupper($verify["status"]) === "COMPLETE") $ok = true;
      } else {
        if(strtoupper($status) === "COMPLETE") $ok = true;
      }

      if($ok){
        $oi = $conn->prepare("
          SELECT oi.product_id, oi.qty, p.stock
          FROM order_items oi
          JOIN products p ON p.id = oi.product_id
          WHERE oi.order_id=?
        ");
        $oi->bind_param("i",$order_id);
        $oi->execute();
        $oiRes = $oi->get_result();

        $conn->begin_transaction();
        try{
          while($r = $oiRes->fetch_assoc()){
            $pid = (int)$r["product_id"];
            $qty = (int)$r["qty"];
            $stk = (int)$r["stock"];
            if($qty > $stk){
              throw new Exception("Not enough stock while confirming payment.");
            }
            $newStock = $stk - $qty;
            $st = $conn->prepare("UPDATE products SET stock=? WHERE id=?");
            $st->bind_param("ii",$newStock,$pid);
            $st->execute();
          }

          $clr = $conn->prepare("DELETE FROM cart WHERE user_id=?");
          $clr->bind_param("i",$uid);
          $clr->execute();

          $up = $conn->prepare("UPDATE orders SET status='Paid', payment_method='ESEWA' WHERE id=? AND user_id=?");
          $up->bind_param("ii",$order_id,$uid);
          $up->execute();

          $conn->commit();
          header("Location: orders.php?success=1");
          exit;
        }catch(Exception $e){
          $conn->rollback();
          $msg = "<p style='color:red;'>Payment verified but finalizing failed: " . htmlspecialchars($e->getMessage()) . "</p>";
        }
      } else {
        $up = $conn->prepare("UPDATE orders SET status='Payment Pending' WHERE id=? AND user_id=?");
        $up->bind_param("ii",$order_id,$uid);
        $up->execute();
        $msg = "<p style='color:red;'>Payment not verified yet. If amount was deducted, contact support with Txn: ".htmlspecialchars($txn_code)."</p>";
      }
    } else {
      $up = $conn->prepare("UPDATE orders SET status='Payment Failed' WHERE id=? AND user_id=?");
      $up->bind_param("ii",$order_id,$uid);
      $up->execute();
      $msg = "<p style='color:red;'>Payment cancelled/failed. Your cart is unchanged.</p>";
    }
  } else {
    $msg = "<p style='color:red;'>Unable to read eSewa response. Please try again.</p>";
  }
}

/* =========================================================
   PLACE ORDER (COD OR ESEWA) + UPLOAD PAYMENT SCREENSHOT
   ========================================================= */
if($_SERVER["REQUEST_METHOD"] === "POST" && !isset($_POST["__esewa_redirect_form__"])){

  $phone = trim($_POST["phone"] ?? "");
  $city  = trim($_POST["city"] ?? "");
  $address = trim($_POST["address"] ?? "");
  $payment_method = strtoupper(trim($_POST["payment_method"] ?? "COD")); // COD or ESEWA

  // ---- Upload handling (for eSewa proof)
  $proofPath = "";
  $needProof = ($payment_method === "ESEWA");

  if($needProof){
    if(!isset($_FILES["payment_proof"]) || ($_FILES["payment_proof"]["error"] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_OK){
      $msg = "<p style='color:red;'>Please upload your eSewa payment screenshot.</p>";
    } else {
      $f = $_FILES["payment_proof"];
      $maxBytes = 3 * 1024 * 1024; // 3MB
      if($f["size"] > $maxBytes){
        $msg = "<p style='color:red;'>Screenshot is too large. Max 3MB allowed.</p>";
      } else {
        $ext = strtolower(pathinfo($f["name"], PATHINFO_EXTENSION));
        $allowed = ["jpg","jpeg","png","webp"];
        if(!in_array($ext, $allowed, true)){
          $msg = "<p style='color:red;'>Invalid file type. Upload JPG/PNG/WEBP only.</p>";
        } else {
          // Save in /uploads/payment_proofs/
          $dir = __DIR__ . "/uploads/payment_proofs";
          if(!is_dir($dir)) @mkdir($dir, 0777, true);

          $safeName = "proof_u{$uid}_" . date("Ymd_His") . "_" . bin2hex(random_bytes(4)) . "." . $ext;
          $dest = $dir . "/" . $safeName;

          if(!move_uploaded_file($f["tmp_name"], $dest)){
            $msg = "<p style='color:red;'>Failed to upload screenshot. Try again.</p>";
          } else {
            // store relative path (so you can show in admin easily)
            $proofPath = "uploads/payment_proofs/" . $safeName;
          }
        }
      }
    }
  }

  if($phone=="" || $city=="" || $address==""){
    $msg = "<p style='color:red;'>Phone, city and address are required</p>";
  }

  if($msg === ""){

    $conn->begin_transaction();

    try {
      // Update user info
      $up = $conn->prepare("UPDATE users SET phone=?, address=? WHERE id=?");
      $up->bind_param("ssi",$phone,$address,$uid);
      $up->execute();

      // Check stock
      foreach($items as $it){
        if($it["qty"] > $it["stock"]){
          throw new Exception("Not enough stock for: " . $it["name"]);
        }
      }

      if($payment_method === "ESEWA"){
        // IMPORTANT: requires orders.payment_proof column
        $order = $conn->prepare("INSERT INTO orders(user_id,total,delivery_charge,payment_method,status,payment_proof)
                                 VALUES(?,?,?,'ESEWA','Pending Payment',?)");
        $order->bind_param("idds",$uid,$total,$delivery,$proofPath);
        $order->execute();
        $order_id = $conn->insert_id;

        foreach($items as $it){
          $oi = $conn->prepare("INSERT INTO order_items(order_id,product_id,qty,price,size)
                                VALUES(?,?,?,?,?)");
          $oi->bind_param("iiids",$order_id,$it["product_id"],$it["qty"],$it["price"],$it["size"]);
          $oi->execute();
        }

        $conn->commit();

        // Auto redirect to eSewa
        $amount = (string)$subtotal;
        $tax_amount = "0";
        $product_service_charge = "0";
        $product_delivery_charge = (string)$delivery;
        $total_amount = (string)$total;

        $transaction_uuid = "ORDER-" . $order_id;

        $success_url = (isset($_SERVER["HTTPS"]) ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"]
                    . rtrim(dirname($_SERVER["PHP_SELF"]), "/\\") . "/checkout.php?esewa=success";
        $failure_url = (isset($_SERVER["HTTPS"]) ? "https" : "http") . "://" . $_SERVER["HTTP_HOST"]
                    . rtrim(dirname($_SERVER["PHP_SELF"]), "/\\") . "/checkout.php?esewa=failure";

        $signed_field_names = "total_amount,transaction_uuid,product_code";
        $signature = esewa_signature($total_amount, $transaction_uuid, $ESEWA_PRODUCT_CODE, $ESEWA_SECRET_KEY);
        ?>
        <!doctype html>
        <html>
        <head>
          <meta charset="utf-8">
          <title>Redirecting to eSewa...</title>
          <style>
            body{font-family:system-ui,Arial;background:#f6f8fc;display:grid;place-items:center;height:100vh;margin:0;}
            .box{background:#fff;border:1px solid #e5e7eb;border-radius:18px;padding:18px 16px;max-width:460px;text-align:center;box-shadow:0 18px 50px rgba(2,6,23,.08);}
            .muted{color:#64748b;font-size:14px;margin:10px 0 0;line-height:1.5;}
            .ok{display:inline-flex;gap:8px;align-items:center;margin-top:10px;font-weight:800;color:#16a34a;}
          </style>
        </head>
        <body>
          <div class="box">
            <h3 style="margin:0;">Redirecting to eSewa…</h3>
            <p class="muted">We saved your payment screenshot for admin verification.</p>
            <div class="ok">✓ Proof Uploaded</div>

            <form id="esewaForm" action="<?= htmlspecialchars($ESEWA_FORM_URL) ?>" method="POST">
              <input type="hidden" name="amount" value="<?= htmlspecialchars($amount) ?>">
              <input type="hidden" name="tax_amount" value="<?= htmlspecialchars($tax_amount) ?>">
              <input type="hidden" name="total_amount" value="<?= htmlspecialchars($total_amount) ?>">
              <input type="hidden" name="transaction_uuid" value="<?= htmlspecialchars($transaction_uuid) ?>">
              <input type="hidden" name="product_code" value="<?= htmlspecialchars($ESEWA_PRODUCT_CODE) ?>">
              <input type="hidden" name="product_service_charge" value="<?= htmlspecialchars($product_service_charge) ?>">
              <input type="hidden" name="product_delivery_charge" value="<?= htmlspecialchars($product_delivery_charge) ?>">
              <input type="hidden" name="success_url" value="<?= htmlspecialchars($success_url) ?>">
              <input type="hidden" name="failure_url" value="<?= htmlspecialchars($failure_url) ?>">
              <input type="hidden" name="signed_field_names" value="<?= htmlspecialchars($signed_field_names) ?>">
              <input type="hidden" name="signature" value="<?= htmlspecialchars($signature) ?>">
              <input type="hidden" name="__esewa_redirect_form__" value="1">
              <noscript>
                <button type="submit" style="padding:10px 14px;border:0;border-radius:12px;background:#2563eb;color:#fff;font-weight:800;cursor:pointer;">
                  Continue to eSewa
                </button>
              </noscript>
            </form>
          </div>
          <script>document.getElementById("esewaForm").submit();</script>
        </body>
        </html>
        <?php
        exit;

      } else {
        // COD
        $order = $conn->prepare("INSERT INTO orders(user_id,total,delivery_charge,payment_method,status)
                                 VALUES(?,?,?,'COD','Pending')");
        $order->bind_param("idd",$uid,$total,$delivery);
        $order->execute();
        $order_id = $conn->insert_id;

        foreach($items as $it){
          $oi = $conn->prepare("INSERT INTO order_items(order_id,product_id,qty,price,size)
                                VALUES(?,?,?,?,?)");
          $oi->bind_param("iiids",$order_id,$it["product_id"],$it["qty"],$it["price"],$it["size"]);
          $oi->execute();

          $newStock = $it["stock"] - $it["qty"];
          $st = $conn->prepare("UPDATE products SET stock=? WHERE id=?");
          $st->bind_param("ii",$newStock,$it["product_id"]);
          $st->execute();
        }

        $clr = $conn->prepare("DELETE FROM cart WHERE user_id=?");
        $clr->bind_param("i",$uid);
        $clr->execute();

        $conn->commit();

        header("Location: orders.php?success=1");
        exit;
      }

    } catch (Exception $e) {
      $conn->rollback();
      $msg = "<p style='color:red;'>Checkout failed: " . htmlspecialchars($e->getMessage()) . "</p>";
    }
  }
}
?>

<!-- ======= UI (LOGOS ADDED) ======= -->
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">

<style>
  :root{
    --bg:#f6f8fc;
    --card:#ffffff;
    --text:#0f172a;
    --muted:#64748b;
    --line:#e5e7eb;

    --brand:#2563eb;
    --brand2:#6d28d9;
    --ok:#16a34a;

    --shadow: 0 18px 50px rgba(2,6,23,.09);
    --radius:18px;
  }

  body{
    background:
      radial-gradient(1100px 600px at 15% -10%, rgba(37,99,235,.12), transparent 60%),
      radial-gradient(900px 500px at 85% -15%, rgba(109,40,217,.12), transparent 60%),
      radial-gradient(900px 500px at 20% 120%, rgba(22,163,74,.10), transparent 55%),
      var(--bg) !important;
    color: var(--text);
    font-family: Inter, system-ui, -apple-system, Segoe UI, Roboto, Arial, sans-serif;
  }

  .checkout-wrap{max-width:1120px;margin:0 auto;padding:24px 14px 44px;}
  .checkout-head{
    display:flex;justify-content:space-between;align-items:flex-end;gap:14px;flex-wrap:wrap;
    margin: 6px 0 18px;
  }
  .title{margin:0;font-size:30px;letter-spacing:-.02em;}
  .sub{margin:6px 0 0;color:var(--muted);font-size:14px;line-height:1.5;}

  .badge{
    display:inline-flex;align-items:center;gap:8px;
    background: rgba(37,99,235,.10);
    color: var(--brand);
    border:1px solid rgba(37,99,235,.18);
    padding:10px 12px;border-radius:999px;
    font-weight:700;font-size:13px;
  }
  .dot{width:10px;height:10px;border-radius:999px;background:var(--ok);box-shadow:0 0 0 4px rgba(22,163,74,.15);}

  .grid{display:grid;grid-template-columns: 1.05fr .95fr;gap:16px;}
  @media(max-width: 960px){.grid{grid-template-columns:1fr;}}

  .card{
    background:var(--card);
    border:1px solid var(--line);
    border-radius: var(--radius);
    box-shadow: var(--shadow);
    padding:16px;
  }

  .card h3{margin:0 0 12px;font-size:16px;letter-spacing:-.01em;}

  .row{display:flex;justify-content:space-between;align-items:center;padding:10px 0;border-bottom:1px dashed var(--line);gap:10px;}
  .row:last-child{border-bottom:none;}
  .k{color:var(--muted);font-size:13px;}
  .v{font-weight:700;}
  .total{
    margin-top:10px;padding:12px;border-radius:14px;
    background: linear-gradient(90deg, rgba(37,99,235,.10), rgba(109,40,217,.10));
    border:1px solid rgba(37,99,235,.18);
    display:flex;justify-content:space-between;align-items:center;
  }
  .total .k{color:var(--text);font-weight:800;}
  .total .v{font-size:18px;}

  .mini{display:grid;gap:10px;margin-top:12px;}
  .list{display:flex;flex-direction:column;gap:10px;margin-top:8px;max-height: 270px; overflow:auto; padding-right:6px;}
  .item{
    display:flex;justify-content:space-between;align-items:flex-start;gap:12px;
    padding:12px;border-radius:14px;border:1px solid var(--line);background: #fbfdff;
  }
  .item .name{font-weight:800;font-size:14px;margin:0 0 4px;}
  .item .meta{color:var(--muted);font-size:12px;margin:0;line-height:1.45;}
  .pill{
    display:inline-flex;align-items:center;gap:6px;
    padding:6px 10px;border-radius:999px;border:1px solid var(--line);
    background:#fff;font-size:12px;font-weight:700;color:var(--text);white-space:nowrap;
  }

  .pay-grid{display:grid;grid-template-columns:1fr 1fr;gap:12px;margin-bottom:12px;}
  @media(max-width: 700px){.pay-grid{grid-template-columns:1fr;}}
  .pay-card{
    border:1px solid var(--line);
    background:#fbfdff;
    border-radius:16px;
    padding:12px;
    display:flex;
    gap:12px;
    align-items:flex-start;
    cursor:pointer;
    transition:.15s;
    position:relative;
  }
  .pay-card:hover{transform:translateY(-1px);}
  .pay-card.active{
    border-color: rgba(37,99,235,.45);
    box-shadow:0 0 0 4px rgba(37,99,235,.10);
    background:#fff;
  }

  /* Icon container */
  .pay-ic{
    width:52px;height:52px;border-radius:16px;
    display:grid;place-items:center;
    background: linear-gradient(135deg, rgba(37,99,235,.14), rgba(109,40,217,.14));
    border: 1px solid rgba(37,99,235,.18);
    flex:0 0 auto;
    overflow:hidden;
  }
  .pay-ic img{width:30px;height:30px;object-fit:contain;}
  .pay-ic svg{width:30px;height:30px;display:block;}

  .pay-meta strong{display:block;font-size:13px;}
  .pay-meta span{display:block;color:var(--muted);font-size:12px;margin-top:2px;line-height:1.35;}
  .pay-radio{position:absolute;top:12px;right:12px;}
  .pay-radio input{transform:scale(1.1);}

  .form-grid{display:grid;grid-template-columns: 1fr 1fr;gap:12px;}
  @media(max-width: 560px){.form-grid{grid-template-columns:1fr;}}

  .input{
    width:100%;
    border:1px solid var(--line);
    border-radius: 14px;
    padding: 12px 12px;
    outline:none;
    font-size:14px;
    background:#fff;
    transition:.15s;
  }
  .input:focus{
    border-color: rgba(37,99,235,.45);
    box-shadow: 0 0 0 4px rgba(37,99,235,.12);
  }
  .label{font-size:13px;color:var(--muted);margin:0 0 6px;font-weight:600;}

  .btn{
    width:100%;
    border:none;
    border-radius: 14px;
    padding: 12px 14px;
    cursor:pointer;
    font-weight:900;
    letter-spacing:.01em;
    background: linear-gradient(90deg, var(--brand), var(--brand2));
    color:#fff;
    box-shadow: 0 16px 30px rgba(37,99,235,.18);
    transition: transform .15s, filter .15s;
  }
  .btn:hover{transform: translateY(-1px);filter: brightness(1.02);}
  .btn:active{transform: translateY(0px);}

  .note{
    margin-top:10px;
    padding:12px;
    border-radius:14px;
    background: #fff7ed;
    border:1px solid #fed7aa;
    color:#7c2d12;
    font-size:13px;
    line-height:1.45;
  }

  .msg-wrap{margin: 10px 0 14px;}
  .msg-wrap p{margin:0;}

  .esewa-box{
    display:none;
    margin-top:12px;
    border:1px solid var(--line);
    border-radius:16px;
    overflow:hidden;
    background:#fff;
  }
  .esewa-box.show{display:block;}
  .esewa-top{
    padding:12px;
    border-bottom:1px solid var(--line);
    display:flex;justify-content:space-between;align-items:center;gap:10px;flex-wrap:wrap;
    background: linear-gradient(90deg, rgba(22,163,74,.10), rgba(37,99,235,.08));
  }
  .brandpill{
    display:inline-flex;align-items:center;gap:8px;
    padding:7px 10px;border-radius:999px;
    border:1px solid rgba(22,163,74,.25);
    background: rgba(22,163,74,.08);
    color: var(--ok);
    font-weight:900;font-size:12px;
  }
  .esewa-img{
    padding:12px;
    display:flex;
    gap:12px;
    align-items:center;
  }
  .esewa-img img{
    width:180px;height:180px;object-fit:contain;
    border:1px solid var(--line);
    border-radius:16px;
    background:#fff;
    padding:10px;
  }
  .muted{color:var(--muted);font-size:13px;line-height:1.5;margin:0;}

  .upload{
    margin-top:12px;
    border:1px solid var(--line);
    border-radius:16px;
    background:#fff;
    padding:12px;
  }
  .upload .hint{color:var(--muted);font-size:12px;line-height:1.45;margin:6px 0 0;}
  .file{
    width:100%;
    border:1px dashed rgba(37,99,235,.35);
    background: rgba(37,99,235,.05);
    padding:12px;
    border-radius:14px;
    cursor:pointer;
  }
  .preview{
    margin-top:10px;
    display:none;
    gap:10px;
    align-items:center;
  }
  .preview.show{display:flex;}
  .preview img{
    width:68px;height:68px;object-fit:cover;border-radius:14px;border:1px solid var(--line);
    background:#fff;
  }
  .preview .ok{
    color:var(--ok);font-weight:900;font-size:13px;
  }
</style>

<div class="checkout-wrap">
  <div class="checkout-head">
    <div>
      <h2 class="title">Checkout</h2>
      <p class="sub">Choose payment method, add delivery details, and confirm your order.</p>
    </div>
    <div class="badge"><span class="dot"></span> Secure Checkout</div>
  </div>

  <div class="msg-wrap"><?= $msg ?></div>

  <div class="grid">

    <!-- LEFT -->
    <div class="card">
      <h3>Shipping & Payment</h3>

      <form method="POST" id="checkoutForm" enctype="multipart/form-data">
        <!-- Payment method options -->
        <div class="pay-grid">
          <label class="pay-card active" id="cardCOD">
            <div class="pay-ic" aria-hidden="true">
              <!-- CASH LOGO (SVG) -->
              <svg viewBox="0 0 24 24" fill="none">
                <path d="M4 7.5C4 6.12 5.12 5 6.5 5h11C19.88 5 21 6.12 21 7.5v9c0 1.38-1.12 2.5-2.5 2.5h-11C5.12 19 4 17.88 4 16.5v-9Z" stroke="#2563eb" stroke-width="1.8"/>
                <path d="M7 9.5h10" stroke="#6d28d9" stroke-width="1.8" stroke-linecap="round"/>
                <path d="M7 14.5h6" stroke="#6d28d9" stroke-width="1.8" stroke-linecap="round"/>
                <path d="M14.2 16.7c1.55-1.22 2.55-2.88 2.55-4.7 0-1.83-1-3.48-2.55-4.7" stroke="#2563eb" stroke-width="1.8" stroke-linecap="round"/>
              </svg>
            </div>
            <div class="pay-meta">
              <strong>Cash on Delivery</strong>
              <span>Pay when the package arrives</span>
            </div>
            <div class="pay-radio">
              <input type="radio" name="payment_method" value="COD" checked>
            </div>
          </label>

          <label class="pay-card" id="cardESEWA">
            <div class="pay-ic" aria-hidden="true">
              <!-- eSewa LOGO -->
              <img src="assets/images/esewa.png" alt="eSewa">
            </div>
            <div class="pay-meta">
              <strong>eSewa (Online)</strong>
              <span>Upload screenshot for admin verification</span>
            </div>
            <div class="pay-radio">
              <input type="radio" name="payment_method" value="ESEWA">
            </div>
          </label>
        </div>

        <!-- eSewa Image shown when selected -->
        <div class="esewa-box" id="esewaBox">
          <div class="esewa-top">
            <span class="brandpill">eSewa • Payment</span>
            <span class="pill">Payable: Rs <?= (int)$total ?></span>
          </div>
          <div class="esewa-img">
            <img src="assets/images/qrcode.png" alt="eSewa QR / Logo">
            <div>
              <p class="muted" style="margin:0 0 6px;">
                After you pay, upload the payment screenshot below. Admin will verify it from the Orders panel.
              </p>
              <p class="muted" style="margin:0;">
                Supported: JPG/PNG/WEBP • Max: 3MB
              </p>
            </div>
          </div>
        </div>

        <div class="form-grid" style="margin-top:12px;">
          <div>
            <p class="label">Phone Number</p>
            <input class="input" name="phone" placeholder="98XXXXXXXX" required>
          </div>
          <div>
            <p class="label">City / Area</p>
            <input class="input" name="city" placeholder="Kathmandu, Pokhara, Butwal..." required>
          </div>
        </div>

        <div style="margin-top:12px;">
          <p class="label">Full Address</p>
          <textarea class="input" name="address" placeholder="Ward, Street, Landmark, City" style="height:96px;" required></textarea>
        </div>

        <!-- Upload proof (below address) -->
        <div class="upload" id="uploadWrap" style="display:none;">
          <p class="label" style="margin:0 0 8px;">Upload Payment Screenshot (Required for eSewa)</p>
          <input class="file" type="file" name="payment_proof" id="paymentProof" accept=".jpg,.jpeg,.png,.webp">
          <p class="hint">Tip: Upload a clear screenshot where amount + transaction details are visible.</p>

          <div class="preview" id="preview">
            <img id="previewImg" src="" alt="Preview">
            <div>
              <div class="ok">✓ Screenshot selected</div>
              <div class="muted" id="fileName" style="font-size:12px;"></div>
            </div>
          </div>
        </div>

        <div class="note" id="noteCOD">
          <strong>COD Note:</strong> Stock will be reduced immediately and your order status will be <b>Pending</b>.
        </div>

        <div class="note" id="noteESEWA" style="display:none;background:#ecfeff;border-color:#a5f3fc;color:#155e75;">
          <strong>eSewa Note:</strong> Order will be saved as <b>Pending Payment</b>. Admin will verify your screenshot in the Orders panel.
        </div>

        <button class="btn" id="payBtn" type="submit" style="margin-top:12px;">Place Order (COD)</button>
      </form>
    </div>

    <!-- RIGHT -->
    <div class="card">
      <h3>Order Summary</h3>

      <div class="row">
        <div class="k">Subtotal</div>
        <div class="v">Rs <?= (int)$subtotal ?></div>
      </div>
      <div class="row">
        <div class="k">Delivery</div>
        <div class="v">Rs <?= (int)$delivery ?></div>
      </div>

      <div class="total">
        <div class="k">Total</div>
        <div class="v">Rs <?= (int)$total ?></div>
      </div>

      <div class="mini">
        <div class="row" style="border-bottom:none;padding-bottom:0;">
          <div class="k">Items in Cart</div>
          <div class="v"><?= count($items) ?></div>
        </div>

        <div class="list">
          <?php foreach($items as $it): ?>
            <div class="item">
              <div>
                <p class="name"><?= htmlspecialchars($it["name"]) ?></p>
                <p class="meta">
                  Size: <b><?= htmlspecialchars($it["size"]) ?></b> • Qty: <b><?= (int)$it["qty"] ?></b>
                </p>
              </div>
              <div class="pill">
                Rs <?= (int)$it["price"] ?> × <?= (int)$it["qty"] ?>
              </div>
            </div>
          <?php endforeach; ?>
        </div>

        <div class="note" style="background:#f0fdf4;border-color:#bbf7d0;color:#14532d;">
          You’ll see the order in “My Orders” after checkout.
        </div>
      </div>
    </div>

  </div>
</div>

<script>
  const cardCOD = document.getElementById("cardCOD");
  const cardESEWA = document.getElementById("cardESEWA");
  const esewaBox = document.getElementById("esewaBox");
  const uploadWrap = document.getElementById("uploadWrap");
  const payBtn = document.getElementById("payBtn");
  const noteCOD = document.getElementById("noteCOD");
  const noteESEWA = document.getElementById("noteESEWA");
  const paymentProof = document.getElementById("paymentProof");

  const preview = document.getElementById("preview");
  const previewImg = document.getElementById("previewImg");
  const fileName = document.getElementById("fileName");

  function setMethod(method){
    if(method === "ESEWA"){
      cardESEWA.classList.add("active");
      cardCOD.classList.remove("active");
      esewaBox.classList.add("show");
      uploadWrap.style.display = "block";
      payBtn.textContent = "Pay with eSewa";
      noteCOD.style.display = "none";
      noteESEWA.style.display = "block";
      paymentProof.required = true;
    }else{
      cardCOD.classList.add("active");
      cardESEWA.classList.remove("active");
      esewaBox.classList.remove("show");
      uploadWrap.style.display = "none";
      payBtn.textContent = "Place Order (COD)";
      noteCOD.style.display = "block";
      noteESEWA.style.display = "none";

      paymentProof.required = false;
      paymentProof.value = "";
      preview.classList.remove("show");
      previewImg.src = "";
      fileName.textContent = "";
    }
  }

  document.querySelectorAll('input[name="payment_method"]').forEach(r => {
    r.addEventListener("change", () => setMethod(r.value));
  });

  paymentProof.addEventListener("change", (e) => {
    const f = e.target.files && e.target.files[0];
    if(!f){
      preview.classList.remove("show");
      return;
    }
    fileName.textContent = f.name;
    const url = URL.createObjectURL(f);
    previewImg.src = url;
    preview.classList.add("show");
  });

  setMethod("COD");
</script>

<?php include "includes/footer.php"; ?>